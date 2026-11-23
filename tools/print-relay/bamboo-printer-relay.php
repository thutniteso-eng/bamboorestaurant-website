<?php
/**
 * BAMBOO RESTAURANT - LAN AUTO-PRINT RELAY SERVICE (STANDALONE DAEMON)
 *
 * Bridges cloud POS (https://bamboorestaurant.vn) to local LAN Thermal Printer
 * Target: 192.168.1.199:9100 (ESC/POS 80mm/58mm)
 *
 * Operates independently of Antigravity or any IDE.
 * Runs silently in the background via Windows Startup / Registry Run / WScript.
 *
 * Source imported from owner's laptop (AG-019) with inline secret moved to
 * gitignored config.php (see config.example.php).
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

$rootDir = __DIR__;
$logDir = $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}

$logFile = $logDir . DIRECTORY_SEPARATOR . 'bamboo-printer-relay.log';
$lockFile = $logDir . DIRECTORY_SEPARATOR . 'bamboo-printer-relay.lock';
$pidFile = $logDir . DIRECTORY_SEPARATOR . 'bamboo-printer-relay.pid';

/**
 * Thread-safe logging to both console (if available) and log file
 */
function relayLog(string $msg, string $logFile): void {
    $timestamp = date('Y-m-d H:i:s');
    $line = "[$timestamp] $msg\n";
    echo $line;

    // Auto-rotate if log exceeds 5MB
    if (file_exists($logFile) && filesize($logFile) > 5 * 1024 * 1024) {
        @rename($logFile, $logFile . '.old');
    }

    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

// 1. Single Instance Protection using flock
$lockFp = @fopen($lockFile, 'c+');
if (!$lockFp || !@flock($lockFp, LOCK_EX | LOCK_NB)) {
    relayLog("⚠️ Đã có một tiến trình Bamboo Printer Relay đang chạy. Tiến trình mới tự động dừng để tránh in trùng lặp.", $logFile);
    exit(0);
}

// Write current process PID
$myPid = getmypid();
@file_put_contents($pidFile, (string)$myPid);

// Clean up lock and pid on normal shutdown
register_shutdown_function(function() use ($lockFp, $pidFile, $logFile) {
    relayLog("🛑 Dịch vụ in LAN đang dừng...", $logFile);
    if ($lockFp) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
    if (file_exists($pidFile)) {
        @unlink($pidFile);
    }
});

$configPath = $rootDir . DIRECTORY_SEPARATOR . 'config.php';
$config = file_exists($configPath) ? (array) require $configPath : [];
$config = array_merge([
    'cloud_url' => getenv('BAMBOO_RELAY_CLOUD_URL') ?: 'https://bamboorestaurant.vn',
    'staff_token' => getenv('BAMBOO_RELAY_TOKEN') ?: '',
    'default_printer_ip' => getenv('BAMBOO_RELAY_PRINTER_IP') ?: '192.168.1.199',
    'default_printer_port' => (int) (getenv('BAMBOO_RELAY_PRINTER_PORT') ?: 9100),
    'poll_interval_seconds' => (float) (getenv('BAMBOO_RELAY_POLL_INTERVAL') ?: 1.5),
    'paper_width' => getenv('BAMBOO_RELAY_PAPER_WIDTH') ?: '80mm',
    'device_id' => getenv('BAMBOO_RELAY_DEVICE_ID') ?: 'LAN-Relay-192.168.1.199',
], $config);

if (empty($config['staff_token']) || $config['staff_token'] === 'REPLACE_WITH_PRINT_RELAY_TOKEN') {
    relayLog("❌ Thiếu staff_token. Copy config.example.php thành config.php và điền token thiết bị in.", $logFile);
    exit(1);
}

relayLog("====================================================================", $logFile);
relayLog("   BAMBOO RESTAURANT — DỊCH VỤ TỰ ĐỘNG IN LAN (AUTO-PRINT RELAY)", $logFile);
relayLog("====================================================================", $logFile);
relayLog(" * Tiến trình PID: " . $myPid, $logFile);
relayLog(" * Cloud Server  : " . $config['cloud_url'], $logFile);
relayLog(" * Máy in LAN    : " . $config['default_printer_ip'] . ":" . $config['default_printer_port'], $logFile);
relayLog(" * Khổ giấy      : " . $config['paper_width'], $logFile);
relayLog(" * Trạng thái    : Đang lắng nghe lệnh in từ Mobile & PC Web...", $logFile);
relayLog("====================================================================", $logFile);

$consecutiveErrors = 0;
$printedJobIds = [];
$lastHeartbeat = time();

while (true) {
    try {
        // Periodic heartbeat log every 120 seconds if idle
        if (time() - $lastHeartbeat >= 120) {
            $lastHeartbeat = time();
            relayLog("💓 [HEARTBEAT] Dịch vụ in đang hoạt động tốt. Sẵn sàng nhận lệnh in.", $logFile);
        }

        $syncUrl = $config['cloud_url'] . '/bamboo/api/v1/mobile/sync-delta?paper_width=' . urlencode($config['paper_width']);
        $ch = curl_init($syncUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $config['staff_token'],
                'Accept: application/json',
                'User-Agent: BambooLanPrintRelay/2.0',
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 6,
        ]);

        $rawResponse = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($rawResponse === false || $httpCode !== 200) {
            $consecutiveErrors++;
            if ($consecutiveErrors % 20 === 1) {
                relayLog("⚠️ Kết nối máy chủ (" . ($curlError ?: "HTTP $httpCode") . ") — Đang thử lại...", $logFile);
            }
            usleep((int)($config['poll_interval_seconds'] * 1000000));
            continue;
        }

        $consecutiveErrors = 0;
        $data = json_decode($rawResponse, true);
        $pendingJobs = $data['pending_print_jobs'] ?? [];

        if (!empty($pendingJobs)) {
            foreach ($pendingJobs as $job) {
                $jobId = (int) ($job['id'] ?? 0);
                if ($jobId <= 0 || isset($printedJobIds[$jobId])) {
                    continue;
                }

                // Determine target IP:Port
                $targetStr = trim((string) ($job['printer_target'] ?? ''));
                $targetIp = $config['default_printer_ip'];
                $targetPort = $config['default_printer_port'];

                if (!empty($targetStr) && str_contains($targetStr, '.')) {
                    $parts = explode(':', $targetStr);
                    if (filter_var(trim($parts[0]), FILTER_VALIDATE_IP)) {
                        $targetIp = trim($parts[0]);
                        $targetPort = isset($parts[1]) ? (int) $parts[1] : 9100;
                    }
                }

                // Decode ESC/POS binary payload
                $escPosBase64 = $job['escpos_base64'] ?? '';
                $binary = base64_decode((string) $escPosBase64);

                if (empty($binary)) {
                    relayLog("⚠️ Job #{$jobId} rỗng, bỏ qua.", $logFile);
                    continue;
                }

                $copies = max(1, (int) ($job['copies'] ?? 1));
                $station = $job['station'] ?? 'kitchen';
                $title = $job['payload']['title'] ?? ($station === 'cashier' ? 'Hóa đơn' : 'Phiếu Order');
                $table = $job['payload']['table_name'] ?? 'Bàn';

                relayLog("🚀 Đang gửi Job #{$jobId} [{$title} - {$table}] tới {$targetIp}:{$targetPort} ({$copies} liên)...", $logFile);

                // Open socket to physical printer (timeout 3.5s)
                $fp = @fsockopen($targetIp, $targetPort, $errno, $errstr, 3.5);
                if (!$fp) {
                    relayLog("❌ Không thể kết nối tới máy in {$targetIp}:{$targetPort}: {$errstr} ({$errno}). Giữ lại trong hàng đợi để thử lại.", $logFile);
                    continue;
                }

                for ($i = 0; $i < $copies; $i++) {
                    fwrite($fp, $binary);
                }
                fflush($fp);
                fclose($fp);

                $printedJobIds[$jobId] = time();
                if (count($printedJobIds) > 1000) {
                    $printedJobIds = array_slice($printedJobIds, -500, null, true);
                }

                relayLog("✅ In thành công Job #{$jobId} [{$title} - {$table}] trên máy in {$targetIp}:{$targetPort}!", $logFile);

                // Acknowledge print job with cloud server
                $ackCh = curl_init($config['cloud_url'] . '/bamboo/api/v1/mobile/print-jobs/ack');
                curl_setopt_array($ackCh, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode([
                        'job_ids' => [$jobId],
                        'device_id' => $config['device_id'],
                    ]),
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $config['staff_token'],
                        'Content-Type: application/json',
                        'Accept: application/json',
                    ],
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_TIMEOUT => 5,
                ]);
                $ackRes = curl_exec($ackCh);
                curl_close($ackCh);
            }
        }
    } catch (\Throwable $e) {
        relayLog("❌ Lỗi ngoại lệ trong vòng lặp in: " . $e->getMessage(), $logFile);
    }

    usleep((int)($config['poll_interval_seconds'] * 1000000));
}
