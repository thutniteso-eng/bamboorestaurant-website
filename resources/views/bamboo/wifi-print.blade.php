<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>In Thẻ QR Wi-Fi — Bamboo Restaurant Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <script src="/js/qrcode-generator.min.js"></script>
    <style>
        body { font-family: 'Be Vietnam Pro', system-ui, sans-serif; background: #F7F4EE; color: #1C2B2F; margin: 0; }
        .no-print-bar { background: #1C2B2F; color: #fff; padding: 12px 18px; }
        .wifi-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; max-width: 820px; margin: 20px auto; padding: 0 14px 40px; }
        @media (max-width: 640px) { .wifi-grid { grid-template-columns: 1fr; } }
        .wifi-card-tent {
            background: #fff;
            border: 1px solid #DCD6CB;
            border-radius: 22px;
            padding: 24px 18px;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .wifi-card-logo { height: 48px; width: auto; object-fit: contain; margin-bottom: 10px; }
        .wifi-card-title { font-size: 28px; font-weight: 800; color: #1C2B2F; line-height: 1.15; margin: 0 0 4px; }
        .wifi-card-area { font-size: 13px; color: #5B6B70; margin-bottom: 12px; }
        .wifi-qr-box { width: 196px; height: 196px; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; }
        .wifi-qr-box svg { width: 196px; height: 196px; display: block; }
        .wifi-line-vi { font-size: 15px; font-weight: 700; color: #1C2B2F; margin-bottom: 4px; }
        .wifi-line-en { font-size: 13px; color: #5B6B70; }
        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .wifi-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 10mm !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .wifi-card-tent {
                height: 130mm;
                border: 1.5px solid #DCD6CB !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .wifi-card-tent:nth-child(4n) {
                page-break-after: always;
                break-after: page;
            }
        }
    </style>
</head>
<body>

<div class="no-print-bar no-print">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="/admin/bamboo/website-qr?tab=wifi" class="btn btn-sm btn-outline-light">
                <i class="fa-solid fa-arrow-left me-1"></i> Website &amp; QR
            </a>
            <span class="fw-bold">In Thẻ QR Wi-Fi (Không in mật khẩu · 4 thẻ/trang A4)</span>
        </div>
        <button type="button" class="btn btn-sm btn-success fw-bold" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> In ngay
        </button>
    </div>
</div>

<div class="wifi-grid">
    @forelse($networks as $net)
        @php
            $ssid = (string) ($net->ssid ?? '');
            $password = (string) ($net->password ?? '');
            $sec = strtoupper((string) ($net->security_type ?: 'WPA'));
            if (!in_array($sec, ['WPA', 'WEP', 'NOPASS'], true)) {
                $sec = 'WPA';
            }
            $cleanSsid = addcslashes($ssid, "\\;,:\"");
            if ($sec === 'NOPASS' || $password === '') {
                $wifiPayload = "WIFI:T:nopass;S:{$cleanSsid};;";
            } else {
                $cleanPass = addcslashes($password, "\\;,:\"");
                $wifiPayload = "WIFI:T:{$sec};S:{$cleanSsid};P:{$cleanPass};;";
            }
        @endphp
        <div class="wifi-card-tent" data-wifi-payload="{{ base64_encode($wifiPayload) }}">
            <img src="/images/bamboo/bamboo-logo.png" alt="Bamboo Restaurant" class="wifi-card-logo">
            <h2 class="wifi-card-title">Wi-Fi</h2>
            <div class="wifi-card-area">{{ $net->name }}</div>
            <div class="wifi-qr-box" data-wifi-qr></div>
            <div class="wifi-line-vi">Quét để vào Wi-Fi</div>
            <div class="wifi-line-en">Scan to join, no password to type</div>
        </div>
    @empty
        <div class="text-center py-5">
            <p class="text-muted">Chưa có mạng Wi-Fi cho khách nào đang bật.</p>
            <a href="/admin/bamboo/website-qr?tab=wifi" class="btn btn-dark btn-sm">Quay lại cài đặt Wi-Fi</a>
        </div>
    @endforelse
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.wifi-card-tent').forEach(function (card) {
            var b64 = card.getAttribute('data-wifi-payload') || '';
            var box = card.querySelector('[data-wifi-qr]');
            if (b64 && box) {
                var binary = atob(b64);
                var bytes = new Uint8Array(binary.length);
                for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
                var payload = new TextDecoder().decode(bytes);
                var qr = qrcode(0, 'M');
                qr.addData(payload);
                qr.make();
                box.innerHTML = qr.createSvgTag({ scalable: true, margin: 1 });
            }
        });
    });
</script>
</body>
</html>
