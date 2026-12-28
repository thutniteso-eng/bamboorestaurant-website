<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bamboo;

if (!class_exists(\App\Services\Bamboo\BambooExpenseService::class) && is_file(app_path('Services/Bamboo/BambooExpenseService.php'))) {
    require_once app_path('Services/Bamboo/BambooExpenseService.php');
}
if (!class_exists(\App\Services\Bamboo\BambooBestSellingService::class) && is_file(app_path('Services/Bamboo/BambooBestSellingService.php'))) {
    require_once app_path('Services/Bamboo/BambooBestSellingService.php');
}
if (!class_exists(\App\Services\Bamboo\AdminReservationService::class) && is_file(app_path('Services/Bamboo/AdminReservationService.php'))) {
    require_once app_path('Services/Bamboo/AdminReservationService.php');
}
if (!class_exists(\App\Services\Bamboo\AdminSalesService::class) && is_file(app_path('Services/Bamboo/AdminSalesService.php'))) {
    require_once app_path('Services/Bamboo/AdminSalesService.php');
}

use App\Http\Controllers\Controller;
use App\Services\Bamboo\AdminReservationService;
use App\Services\Bamboo\AdminSalesService;
use App\Services\Bamboo\BambooBestSellingService;
use App\Services\Bamboo\BambooExpenseService;
use App\Services\Bamboo\RevenueAccess;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BambooAdminScreensController extends Controller
{
    public function __construct(
        protected BambooSystemController $systemController,
        protected BambooExpenseService $expenseService,
        protected BambooBestSellingService $bestSellingService
    ) {}

    /**
     * Danh mục 15 màn hình quản trị độc lập được chia theo 4 nhóm nghiệp vụ.
     */
    public static function getScreensMeta(): array
    {
        return [
            'dashboard' => [
                'group' => 'group_1',
                'group_title' => '1. Tổng Quan & Doanh Thu',
                'title' => 'Bảng Điều Khiển Tổng Quan',
                'short_title' => '1. Tổng Quan Hôm Nay',
                'subtitle' => 'Tóm tắt chỉ số KPI trong ngày, đặt bàn mới chờ xác nhận & lối tắt điều hành nhanh',
                'icon' => 'fa-chart-pie',
                'color' => '#D4A359',
                'url' => '/admin/bamboo',
                'view' => 'bamboo.admin.pages.dashboard',
                'type' => 'cms',
            ],
            'sales' => [
                'group' => 'group_1',
                'group_title' => '1. Tổng Quan & Doanh Thu',
                'title' => 'Bán Hàng — Tổng Quan · Hoá Đơn · Món Bán Chạy',
                'short_title' => '2. Bán Hàng',
                'subtitle' => 'Tổng quan doanh thu thực thu, danh sách hoá đơn (sửa cách trả / in lại / chốt ca) & món bán chạy',
                'icon' => 'fa-chart-line',
                'color' => '#0E7C86',
                'url' => '/admin/bamboo/sales',
                'view' => 'bamboo.admin.pages.sales',
                'type' => 'portal',
            ],
            'expenses' => [
                'group' => 'group_2',
                'group_title' => '2. Quản Lý Chi Phí & Kho',
                'title' => 'Chi Phí & Kho',
                'short_title' => '4. Chi Phí & Kho',
                'subtitle' => 'Nhập chi phí giọng nói / bàn phím, báo cáo thu – chi & danh mục mặt hàng chuẩn hóa',
                'icon' => 'fa-wallet',
                'color' => '#0E7C86',
                'url' => '/admin/bamboo/expenses',
                'view' => 'bamboo.admin.pages.expenses',
                'type' => 'portal',
            ],
            'menu-printers' => [
                'group' => 'group_3',
                'group_title' => '3. Vận Hành & Thực Đơn',
                'title' => 'Thực đơn & Máy in',
                'short_title' => 'Thực đơn & Máy in',
                'subtitle' => 'Quản lý món ăn, báo hết/còn món, ghi chú nhanh, máy in nhiệt Bếp/Bar/Thu ngân & hàng đợi in',
                'icon' => 'fa-utensils',
                'color' => '#10B981',
                'url' => '/admin/bamboo/menu-printers',
                'view' => 'bamboo.admin.pages.menu-printers',
                'type' => 'cms',
            ],
            'reservations' => [
                'group' => 'group_3',
                'group_title' => '3. Vận Hành & Thực Đơn',
                'title' => 'Quản Lý Đặt Bàn, Tiền Cọc & Email Khách Hàng',
                'short_title' => '8. Đặt Bàn & Email Khách',
                'subtitle' => 'Theo dõi phiếu đặt bàn giữ chỗ, xác nhận tiền cọc, liên hệ Zalo/WhatsApp & gửi email xác nhận / cảm ơn đa ngôn ngữ',
                'icon' => 'fa-calendar-check',
                'color' => '#EC4899',
                'url' => '/admin/bamboo/reservations',
                'view' => 'bamboo.admin.pages.reservations',
                'type' => 'cms',
            ],
            'customers' => [
                'group' => 'group_3',
                'group_title' => '3. Vận Hành & Thực Đơn',
                'title' => 'Khách Hàng VIP & Điểm Thưởng',
                'short_title' => '10. Khách Hàng VIP (CRM)',
                'subtitle' => 'Quản lý danh sách hội viên thân thiết, hạng thẻ (Member / Silver / Gold / Diamond), chiết khấu tự động & tích điểm',
                'icon' => 'fa-crown',
                'color' => '#EAB308',
                'url' => '/admin/bamboo/customers',
                'view' => 'bamboo.admin.pages.customers',
                'type' => 'cms',
            ],
            'website-qr' => [
                'group' => 'group_4',
                'group_title' => '4. Cấu Hình Website & Thiết Bị',
                'title' => 'Website & QR',
                'short_title' => 'Website & QR',
                'subtitle' => 'Quản lý bàn & mã QR, Wi-Fi, ảnh trang QR tại bàn và thông tin quán',
                'icon' => 'fa-qrcode',
                'color' => '#0E7C86',
                'url' => '/admin/bamboo/website-qr',
                'view' => 'bamboo.admin.pages.website-qr',
                'type' => 'cms',
            ],
        ];
    }

    /**
     * Ánh xạ các tham số ?tab=... cũ sang mã màn hình độc lập mới.
     */
    public static function mapLegacyTabToScreen(string $tab): string
    {
        $map = [
            'overview' => 'dashboard',
            'dashboard' => 'dashboard',
            'cms' => 'website-qr',
            'website-cms' => 'website-qr',
            'happyhour' => 'menu-printers',
            'happy-hour' => 'menu-printers',
            'gallery' => 'website-qr',
            'menu' => 'menu-printers',
            'menu-printers' => 'menu-printers',
            'reservations' => 'reservations',
            'printers' => 'menu-printers',
            'qr' => 'website-qr',
            'tables-qr' => 'website-qr',
            'revenue' => 'revenue',
            'customers' => 'customers',
            'wifi' => 'website-qr',
            'expenses' => 'expenses',
            'voice-expense' => 'expenses-voice',
            'expenses-voice' => 'expenses-voice',
            'daily-report' => 'expenses-reports',
            'monthly-report' => 'expenses-reports',
            'expenses-reports' => 'expenses-reports',
            'catalog' => 'expenses-catalog',
            'expenses-catalog' => 'expenses-catalog',
            'bestselling' => 'best-selling',
            'best-selling' => 'best-selling',
        ];

        return $map[strtolower(trim($tab))] ?? 'dashboard';
    }

    /**
     * Điểm vào cho route cũ /admin/bamboo-cms (có hoặc không có ?tab=...).
     */
    public function handleLegacyCmsRoute(Request $request)
    {
        $tab = strtolower(trim((string) $request->query('tab', '')));
        $wqTabMap = [
            'qr' => 'ban',
            'tables-qr' => 'ban',
            'wifi' => 'wifi',
            'gallery' => 'anh',
            'cms' => 'quan',
            'website-cms' => 'quan',
        ];
        if (isset($wqTabMap[$tab]) && (string) $request->query('v', '') !== 'old') {
            return redirect()->to('/admin/bamboo/website-qr?tab=' . $wqTabMap[$tab]);
        }
        $screen = $tab !== '' ? self::mapLegacyTabToScreen($tab) : 'dashboard';
        return $this->renderScreen($request, $screen);
    }

    /**
     * Điểm vào cho route cũ /admin/expenses-voice hoặc /admin/bamboo-management.
     */
    public function handleLegacyPortalRoute(Request $request)
    {
        $tab = (string) $request->query('tab', 'voice-expense');
        $screen = self::mapLegacyTabToScreen($tab);
        if ($tab === 'monthly-report') {
            $request->merge(['report_view' => 'monthly']);
        } elseif ($tab === 'daily-report') {
            $request->merge(['report_view' => 'daily']);
        }
        return $this->renderScreen($request, $screen);
    }

    /**
     * Render một màn hình quản trị độc lập (1 trong 15 màn hình).
     */
    public function renderScreen(Request $request, string $screenKey = 'dashboard')
    {
        if ($request->boolean('refresh_cache')) {
            try {
                \Illuminate\Support\Facades\Artisan::call('view:clear');
                \Illuminate\Support\Facades\Artisan::call('route:clear');
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
            } catch (\Throwable $e) {}
        }

        $legacyTabMap = [
            'expenses-voice' => '/admin/bamboo/expenses?tab=nhap',
            'expenses-reports' => '/admin/bamboo/expenses?tab=baocao',
            'expenses-catalog' => '/admin/bamboo/expenses?tab=mathang',
            'revenue' => '/admin/bamboo/sales?tab=tongquan',
            'best-selling' => '/admin/bamboo/sales?tab=monban',
            'menu' => '/admin/bamboo/menu-printers?tab=mon',
            'printers' => '/admin/bamboo/menu-printers?tab=mayin',
            'happy-hour' => '/admin/bamboo/menu-printers?tab=mon',
            'tables-qr' => '/admin/bamboo/website-qr?tab=ban',
            'wifi' => '/admin/bamboo/website-qr?tab=wifi',
            'gallery' => '/admin/bamboo/website-qr?tab=anh',
            'website-cms' => '/admin/bamboo/website-qr?tab=quan',
        ];
        if (isset($legacyTabMap[$screenKey]) && ($screenKey === 'happy-hour' || (string) $request->query('v', '') !== 'old')) {
            $baseUrlParts = parse_url($legacyTabMap[$screenKey]);
            parse_str($baseUrlParts['query'] ?? '', $qs);
            foreach (['date', 'month', 'view', 'preset', 'start_date', 'end_date', 'payment', 'q'] as $passKey) {
                $val = $request->query($passKey);
                if ($val !== null && $val !== '') {
                    $qs[$passKey] = $val;
                }
            }
            return redirect()->to(($baseUrlParts['path'] ?? '/admin/bamboo/sales') . '?' . http_build_query($qs));
        }

        $screens = self::getScreensMeta();
        $legacyMeta = [
            'menu' => [
                'group' => 'group_3',
                'group_title' => '3. Vận Hành & Thực Đơn',
                'title' => 'Quản Lý Thực Đơn & Chi Tiết Món Ăn',
                'short_title' => 'Thực đơn & Máy in',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-utensils',
                'color' => '#10B981',
                'url' => '/admin/bamboo/menu?v=old',
                'view' => 'bamboo.admin.pages.menu',
                'type' => 'cms',
            ],
            'printers' => [
                'group' => 'group_4',
                'group_title' => '4. Cấu Hình Website & Thiết Bị',
                'title' => 'Quản Lý Máy In (Bếp / Bar / Thu Ngân) & Hàng Đợi In',
                'short_title' => 'Thực đơn & Máy in',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-print',
                'color' => '#EC4899',
                'url' => '/admin/bamboo/printers?v=old',
                'view' => 'bamboo.admin.pages.printers',
                'type' => 'cms',
            ],
            'revenue' => [
                'group' => 'group_1',
                'group_title' => '1. Tổng Quan & Doanh Thu',
                'title' => 'Quản Lý Doanh Thu, Hóa Đơn & Chốt Ca (Z-Report)',
                'short_title' => '2. Bán Hàng',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-file-invoice-dollar',
                'color' => '#16A34A',
                'url' => '/admin/bamboo/revenue?v=old',
                'view' => 'bamboo.admin.pages.revenue',
                'type' => 'cms',
            ],
            'best-selling' => [
                'group' => 'group_1',
                'group_title' => '1. Tổng Quan & Doanh Thu',
                'title' => 'Thống Kê Đồ Ăn & Đồ Uống Bán Chạy Nhất',
                'short_title' => '2. Bán Hàng',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-fire',
                'color' => '#DC2626',
                'url' => '/admin/bamboo/best-selling?v=old',
                'view' => 'bamboo.admin.pages.best-selling',
                'type' => 'portal',
            ],
            'expenses-voice' => [
                'group' => 'group_2',
                'group_title' => '2. Quản Lý Chi Phí & Kho',
                'title' => 'Nhập Chi Phí Hàng Ngày (Giọng Nói & Bàn Phím)',
                'short_title' => '4. Chi Phí & Kho',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-microphone-lines',
                'color' => '#F59E0B',
                'url' => '/admin/bamboo/expenses/voice?v=old',
                'view' => 'bamboo.admin.pages.expenses-voice',
                'type' => 'portal',
            ],
            'expenses-reports' => [
                'group' => 'group_2',
                'group_title' => '2. Quản Lý Chi Phí & Kho',
                'title' => 'Báo Cáo Chi Phí Ngày & Tổng Hợp Tháng',
                'short_title' => '4. Chi Phí & Kho',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-chart-column',
                'color' => '#0EA5E9',
                'url' => '/admin/bamboo/expenses/reports?v=old',
                'view' => 'bamboo.admin.pages.expenses-reports',
                'type' => 'portal',
            ],
            'expenses-catalog' => [
                'group' => 'group_2',
                'group_title' => '2. Quản Lý Chi Phí & Kho',
                'title' => 'Danh Mục Chi Phí, Từ Điển Mặt Hàng & Lịch Sử Kiểm Toán',
                'short_title' => '4. Chi Phí & Kho',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-boxes-packing',
                'color' => '#8B5CF6',
                'url' => '/admin/bamboo/expenses/catalog?v=old',
                'view' => 'bamboo.admin.pages.expenses-catalog',
                'type' => 'portal',
            ],
            'tables-qr' => [
                'group' => 'group_4',
                'group_title' => '4. Cấu Hình Website & Thiết Bị',
                'title' => 'Sơ Đồ Bàn & Bảo Mật Mã QR Đặt Món',
                'short_title' => 'Website & QR',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-qrcode',
                'color' => '#F97316',
                'url' => '/admin/bamboo/tables-qr?v=old',
                'view' => 'bamboo.admin.pages.tables-qr',
                'type' => 'cms',
            ],
            'website-cms' => [
                'group' => 'group_4',
                'group_title' => '4. Cấu Hình Website & Thiết Bị',
                'title' => 'Quản Trị Nội Dung Website Đa Ngôn Ngữ (7 Thứ Tiếng)',
                'short_title' => 'Website & QR',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-globe',
                'color' => '#3B82F6',
                'url' => '/admin/bamboo/website-cms?v=old',
                'view' => 'bamboo.admin.pages.website-cms',
                'type' => 'cms',
            ],
            'gallery' => [
                'group' => 'group_4',
                'group_title' => '4. Cấu Hình Website & Thiết Bị',
                'title' => 'Thư Viện Hình Ảnh Không Gian Nhà Hàng',
                'short_title' => 'Website & QR',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-images',
                'color' => '#6366F1',
                'url' => '/admin/bamboo/gallery?v=old',
                'view' => 'bamboo.admin.pages.gallery',
                'type' => 'cms',
            ],
            'wifi' => [
                'group' => 'group_4',
                'group_title' => '4. Cấu Hình Website & Thiết Bị',
                'title' => 'Quản Lý Hệ Thống Wi-Fi & In Mã QR Wi-Fi',
                'short_title' => 'Website & QR',
                'subtitle' => 'Phiên bản cũ (?v=old)',
                'icon' => 'fa-wifi',
                'color' => '#14B8A6',
                'url' => '/admin/bamboo/wifi?v=old',
                'view' => 'bamboo.admin.pages.wifi',
                'type' => 'cms',
            ],
        ];
        if (!isset($screens[$screenKey]) && !isset($legacyMeta[$screenKey])) {
            $screenKey = self::mapLegacyTabToScreen($screenKey);
        }
        $currentScreen = $screens[$screenKey] ?? $legacyMeta[$screenKey] ?? $screens['dashboard'];

        // Xác thực nhân viên/quản trị theo session (tuyệt đối không rò rỉ staffToken ra URL/HTML)
        $staffUser = AdminAuth::getUser();
        if (!$staffUser && Schema::hasColumn('admin_users', 'api_token')) {
            $reqToken = (string) (
                $request->header('X-Bamboo-Token')
                ?: $request->bearerToken()
                ?: $request->query('token')
                ?: $request->cookie('bamboo_pos_token')
                ?: ''
            );
            if ($reqToken !== '') {
                $matched = DB::table('admin_users')->where('api_token', $reqToken)->where('status', 1)->first();
                if ($matched) {
                    $notExpired = !Schema::hasColumn('admin_users', 'api_token_expires_at')
                        || empty($matched->api_token_expires_at)
                        || !\Carbon\Carbon::parse((string) $matched->api_token_expires_at)->isPast();
                    if ($notExpired) {
                        $staffUser = $matched;
                    }
                }
            }
        }

        $revenueScreens = ['sales', 'revenue', 'best-selling'];
        $canViewRevenue = RevenueAccess::canView($staffUser);
        if (!$canViewRevenue && in_array($screenKey, $revenueScreens, true)) {
            // The dashboard shows the "owner only" notice and no figures.
            return redirect()->to('/admin/bamboo');
        }

        // Nhóm danh sách màn hình cho Sidebar
        $sidebarGroups = [];
        foreach ($screens as $key => $meta) {
            if (!$canViewRevenue && in_array($key, $revenueScreens, true)) {
                continue;
            }
            $gKey = $meta['group'];
            if (!isset($sidebarGroups[$gKey])) {
                $sidebarGroups[$gKey] = [
                    'title' => $meta['group_title'],
                    'items' => [],
                ];
            }
            $sidebarGroups[$gKey]['items'][$key] = $meta;
        }

        $today = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
        $currentMonth = now()->timezone('Asia/Ho_Chi_Minh')->format('Y-m');

        $isOwnerSuperUser = AdminAuth::check() && (
            (int) (AdminAuth::getUser()?->super_user ?? 0) === 1
            || (AdminAuth::getUser() && method_exists(AdminAuth::getUser(), 'isSuperUser') && AdminAuth::getUser()->isSuperUser())
        );

        $lockedPinUsers = [];
        if ($isOwnerSuperUser && Schema::hasTable('admin_users') && Schema::hasColumn('admin_users', 'pin_locked_until')) {
            $lockedPinUsers = DB::table('admin_users')
                ->where('status', 1)
                ->whereNotNull('pin_locked_until')
                ->where('pin_locked_until', '>', now())
                ->orderBy('user_id')
                ->get(['user_id', 'name', 'pos_role', 'pin_failed_attempts', 'pin_locked_until'])
                ->map(fn ($u): array => [
                    'user_id' => (int) $u->user_id,
                    'name' => (string) $u->name,
                    'pos_role' => (string) ($u->pos_role ?? 'staff'),
                    'pin_failed_attempts' => (int) ($u->pin_failed_attempts ?? 0),
                    'pin_locked_until' => (string) $u->pin_locked_until,
                ])
                ->all();
        }

        // Chuẩn bị dữ liệu cơ sở (chỉ tải dữ liệu cần thiết cho màn hình hiện tại)
        $viewData = [
            'activeScreen' => $screenKey,
            'currentScreen' => $currentScreen,
            'screensMeta' => $screens,
            'sidebarGroups' => $sidebarGroups,
            'staffUser' => $staffUser,
            'staff' => $staffUser,
            'staffToken' => '',
            'isOwnerSuperUser' => $isOwnerSuperUser,
            'canViewRevenue' => $canViewRevenue,
            'lockedPinUsers' => $lockedPinUsers,
            'today' => $today,
            'currentMonth' => $currentMonth,
            'reportSubView' => $request->query('report_view', $request->query('view', 'monthly')),
        ];

        if ($currentScreen['type'] === 'portal') {
            $this->expenseService->ensureExpenseSchema();
            $viewData['expenseCategories'] = $this->expenseService->getActiveCategories();
            $viewData['canonicalItems'] = $this->expenseService->getCanonicalItemsList();
            $viewData['menuCategories'] = Schema::hasTable('categories')
                ? DB::table('categories')->where('status', 1)->orderBy('priority')->get()
                : collect();

            if ($screenKey === 'sales') {
                $salesService = app(AdminSalesService::class);
                $salesService->ensurePaymentCorrectionsTable();
                $requestedTab = strtolower(trim((string) $request->query('tab', 'tongquan')));
                $activeSalesTab = in_array($requestedTab, ['tongquan', 'hoadon', 'monban', 'dahuy'], true) ? $requestedTab : 'tongquan';
                $ovPreset = (string) $request->query('preset', 'this_month');
                $ovStart = $request->query('start_date') ? (string) $request->query('start_date') : null;
                $ovEnd = $request->query('end_date') ? (string) $request->query('end_date') : null;
                $billPreset = (string) ($request->query('bill_preset') ?: ($request->query('date') ? 'custom' : ($activeSalesTab === 'hoadon' && $request->query('preset') ? $request->query('preset') : 'today')));
                $billDate = $request->query('date') ? (string) $request->query('date') : null;
                $viewData['activeSalesTab'] = $activeSalesTab;
                $viewData['initialSalesOverview'] = $salesService->getOverview($ovPreset, $ovStart, $ovEnd);
                $viewData['initialSalesBills'] = $salesService->getBills([
                    'preset' => $billDate ? 'custom' : $billPreset,
                    'start_date' => $billDate ?: $ovStart,
                    'end_date' => $billDate ?: $ovEnd,
                    'payment' => (string) $request->query('payment', 'all'),
                    'q' => (string) $request->query('q', ''),
                ]);
                $viewData['initialBestSelling'] = $this->bestSellingService->getBestSellingReport([
                    'preset' => $ovPreset ?: 'this_month',
                    'start_date' => $ovStart,
                    'end_date' => $ovEnd,
                    'sort' => (string) $request->query('sort', 'revenue'),
                    'limit' => 50,
                ]);
                $viewData['initialDailyReport'] = ['summary' => [], 'transactions' => []];
                $viewData['initialMonthlyReport'] = ['summary' => [], 'by_item' => [], 'by_category' => [], 'transactions' => [], 'by_day' => []];
            } elseif ($screenKey === 'expenses') {
                $requestedTab = strtolower(trim((string) $request->query('tab', 'nhap')));
                $activeExpenseTab = in_array($requestedTab, ['nhap', 'baocao', 'mathang', 'daxoa'], true) ? $requestedTab : 'nhap';
                $selectedDate = ($request->query('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')))
                    ? (string) $request->query('date')
                    : $today;
                $selectedMonth = ($request->query('month') && preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')))
                    ? (string) $request->query('month')
                    : $currentMonth;
                $selectedPreset = $request->query('preset') ? trim((string) $request->query('preset')) : null;
                $viewData['activeExpenseTab'] = $activeExpenseTab;
                $viewData['selectedExpenseDate'] = $selectedDate;
                $viewData['initialDailyReport'] = $this->expenseService->getDailyReport($selectedDate);
                $viewData['initialMonthlyReport'] = $this->expenseService->getMonthlyReport($selectedMonth, null, null, $selectedPreset);
                $viewData['lastPricesMap'] = $this->expenseService->getLastUnitPricesLookup($selectedDate);
                $viewData['initialExpenseLogs'] = $this->expenseService->getExpenseLogs(null, 50);
                $viewData['initialBestSelling'] = ['summary' => [], 'food_section' => ['items' => []], 'drink_section' => ['items' => []]];
            } elseif ($screenKey === 'expenses-voice') {
                $viewData['initialDailyReport'] = $this->expenseService->getDailyReport($today);
                $viewData['initialMonthlyReport'] = ['summary' => [], 'by_item' => [], 'by_category' => [], 'transactions' => [], 'by_day' => []];
                $viewData['initialBestSelling'] = ['summary' => [], 'food_section' => ['items' => []], 'drink_section' => ['items' => []]];
            } elseif ($screenKey === 'expenses-reports') {
                $viewData['initialDailyReport'] = $this->expenseService->getDailyReport($today);
                $viewData['initialMonthlyReport'] = $this->expenseService->getMonthlyReport($currentMonth);
                $viewData['initialBestSelling'] = ['summary' => [], 'food_section' => ['items' => []], 'drink_section' => ['items' => []]];
            } elseif ($screenKey === 'best-selling') {
                $viewData['initialBestSelling'] = $this->bestSellingService->getBestSellingReport([
                    'preset' => 'this_month',
                    'limit' => 35,
                ]);
                $viewData['initialDailyReport'] = ['summary' => [], 'transactions' => []];
                $viewData['initialMonthlyReport'] = ['summary' => [], 'by_item' => [], 'by_category' => [], 'transactions' => [], 'by_day' => []];
            } else {
                // expenses-catalog
                $viewData['initialDailyReport'] = ['summary' => [], 'transactions' => []];
                $viewData['initialMonthlyReport'] = ['summary' => [], 'by_item' => [], 'by_category' => [], 'transactions' => [], 'by_day' => []];
                $viewData['initialBestSelling'] = ['summary' => [], 'food_section' => ['items' => []], 'drink_section' => ['items' => []]];
            }
        } else {
            // Tải dữ liệu cho các màn hình CMS từ BambooSystemController::adminCmsDashboard
            $cmsView = $this->systemController->adminCmsDashboard($request);
            $cmsData = $cmsView->getData();
            if (!$canViewRevenue) {
                foreach (['paidBills', 'dailyRevenueStats', 'zreports'] as $revenueKey) {
                    $cmsData[$revenueKey] = collect();
                }
                $cmsData['stats'] = array_intersect_key((array) ($cmsData['stats'] ?? []), array_flip([
                    'occupied_tables', 'pending_reservations', 'today_reservations', 'total_dishes',
                    'total_printers', 'total_tables', 'indoor_tables', 'beach_tables',
                ]));
            }
            $viewData = array_merge($cmsData, $viewData);

            if ($screenKey === 'reservations') {
                if ((string) $request->query('v', '') === 'old') {
                    return view('bamboo.admin.pages.reservations-old', $viewData);
                }
                $resService = app(AdminReservationService::class);
                $viewData['bookingPayload'] = $resService->buildAdminBookingsPayload(
                    $this->systemController,
                    is_array($viewData['cms'] ?? null) ? $viewData['cms'] : [],
                    $request->query('date'),
                    (string) $request->query('q', ''),
                    (string) $request->query('status', 'all')
                );
                $viewData['initialView'] = (string) $request->query('view', 'list');
                $viewData['initialCode'] = (string) $request->query('code', '');
            } elseif ($screenKey === 'website-qr') {
                $viewData['activeTableSessionIds'] = Schema::hasTable('bamboo_table_sessions')
                    ? DB::table('bamboo_table_sessions')
                        ->whereIn('status', ['open', 'billing'])
                        ->pluck('dining_table_id')
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->values()
                        ->all()
                    : [];
                $viewData['initialTab'] = (string) $request->query('tab', 'ban');
            }
        }

        if (!$canViewRevenue) {
            foreach (['initialDailyReport', 'initialMonthlyReport'] as $reportKey) {
                if (is_array($viewData[$reportKey] ?? null)) {
                    $viewData[$reportKey] = RevenueAccess::withoutIncome($viewData[$reportKey]);
                }
            }
        }

        return view($currentScreen['view'], $viewData);
    }
}
