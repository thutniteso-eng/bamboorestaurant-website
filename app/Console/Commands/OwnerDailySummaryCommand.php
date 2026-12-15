<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Controllers\Bamboo\BambooSystemController;
use App\Services\Bamboo\OwnerDashboardService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

if (!class_exists(OwnerDashboardService::class) && is_file(app_path('Services/Bamboo/OwnerDashboardService.php'))) {
    require_once app_path('Services/Bamboo/OwnerDashboardService.php');
}

class OwnerDailySummaryCommand extends Command
{
    protected $signature = 'bamboo:owner-daily-summary {--dry-run : In nội dung tin nhắn ra màn hình thay vì gửi Telegram}';

    protected $description = 'Gửi tổng kết doanh thu, vận hành & đặt bàn ngày mai cho Chủ quán lúc 23:15 qua Telegram';

    public function __construct(
        protected OwnerDashboardService $dashboardService,
        protected BambooSystemController $systemController
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $summary = $this->dashboardService->buildDailySummary();
        $message = $summary['message'];

        if ($this->option('dry-run')) {
            $this->line($message);
            return self::SUCCESS;
        }

        // Reuse the exact Telegram Bot Token & Chat ID configured for sendTelegramZReport
        $cms = $this->systemController->getCmsSettings();
        $botToken = trim((string) ($cms['telegram_bot_token'] ?? ''));
        $chatId = trim((string) ($cms['telegram_chat_id'] ?? ''));

        if ($botToken === '' || $chatId === '') {
            $this->error('Chưa cấu hình telegram_bot_token / telegram_chat_id trong Bamboo CMS.');
            return self::FAILURE;
        }

        $res = Http::timeout(15)->asForm()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
        ]);

        if (!$res->successful() || empty($res->json('ok'))) {
            $this->error('Gửi Telegram thất bại: HTTP ' . $res->status());
            return self::FAILURE;
        }

        $this->info('Đã gửi tổng kết Chủ quán qua Telegram thành công.');
        return self::SUCCESS;
    }
}
