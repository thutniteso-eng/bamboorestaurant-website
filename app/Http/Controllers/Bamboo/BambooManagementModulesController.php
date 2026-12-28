<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bamboo;

if (!class_exists(\App\Services\Bamboo\BambooExpenseService::class) && is_file(app_path('Services/Bamboo/BambooExpenseService.php'))) {
    require_once app_path('Services/Bamboo/BambooExpenseService.php');
}
if (!class_exists(\App\Services\Bamboo\BambooBestSellingService::class) && is_file(app_path('Services/Bamboo/BambooBestSellingService.php'))) {
    require_once app_path('Services/Bamboo/BambooBestSellingService.php');
}
if (!class_exists(\App\Services\Bamboo\AdminSalesService::class) && is_file(app_path('Services/Bamboo/AdminSalesService.php'))) {
    require_once app_path('Services/Bamboo/AdminSalesService.php');
}

use App\Http\Controllers\Controller;
use App\Services\Bamboo\AdminSalesService;
use App\Services\Bamboo\BambooBestSellingService;
use App\Services\Bamboo\BambooExpenseService;
use App\Services\Bamboo\RevenueAccess;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BambooManagementModulesController extends Controller
{
    public function __construct(
        protected BambooExpenseService $expenseService,
        protected BambooBestSellingService $bestSellingService
    ) {}

    /**
     * Xác thực người dùng từ TastyIgniter Admin Session hoặc Staff Token (api_token).
     */
    protected function resolveAuthorizedStaff(Request $request): ?object
    {
        if (AdminAuth::check()) {
            $adminId = AdminAuth::getId();
            $user = DB::table('admin_users')->where('user_id', $adminId ?: 1)->first();
            if ($user && (int) $user->status === 1) {
                return $this->hydrateStaffPermissions($user);
            }
        }

        $token = $request->bearerToken()
            ?: $request->header('X-Bamboo-Token')
            ?: $request->input('token')
            ?: $request->query('token')
            ?: $request->input('staff_token')
            ?: $request->query('staff_token')
            ?: $request->cookie('bamboo_pos_token');

        if (!empty($token) && Schema::hasColumn('admin_users', 'api_token')) {
            $user = DB::table('admin_users')
                ->where('api_token', $token)
                ->where('status', 1)
                ->first();
            if ($user) {
                return $this->hydrateStaffPermissions($user);
            }
        }

        return null;
    }

    protected function expenseReportFor(?object $staff, array $report): array
    {
        return RevenueAccess::canView($staff) ? $report : RevenueAccess::withoutIncome($report);
    }

    protected function hydrateStaffPermissions(object $user): object
    {
        $role = $user->pos_role ?? ($user->super_user ? 'manager' : 'waiter');
        $isManager = ((int) ($user->super_user ?? 0) === 1) || $role === 'manager';

        $customPerms = !empty($user->permissions_json)
            ? (json_decode((string) $user->permissions_json, true) ?: [])
            : [];

        $permissions = array_merge([
            'can_view_reports' => $isManager || $role === 'cashier',
            'can_manage_expenses' => $isManager || $role === 'cashier',
            'can_delete_expenses' => $isManager,
            'can_manage_expense_categories' => $isManager,
        ], $customPerms);

        if ($isManager) {
            foreach ($permissions as $k => $_) {
                $permissions[$k] = true;
            }
        }

        return (object) [
            'user_id' => (int) $user->user_id,
            'username' => $user->username,
            'name' => $user->name ?: 'Quản lý Bamboo',
            'pos_role' => $role,
            'super_user' => (int) ($user->super_user ?? 0),
            'api_token' => $user->api_token ?? '',
            'permissions' => $permissions,
        ];
    }

    /**
     * Render Giao diện Mobile-first Quản lý Chi phí bằng Giọng nói & Thống kê Món bán chạy.
     * URL: /admin/expenses-voice, /admin/bamboo-management, /pos/expenses
     */
    public function renderManagementPortal(Request $request)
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

        $this->expenseService->ensureExpenseSchema();

        $staff = $this->resolveAuthorizedStaff($request);
        $activeTab = (string) $request->query('tab', 'voice-expense'); // voice-expense, daily-report, monthly-report, best-selling, catalog

        $today = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
        $currentMonth = now()->timezone('Asia/Ho_Chi_Minh')->format('Y-m');

        $categories = $this->expenseService->getActiveCategories();
        $canonicalItems = $this->expenseService->getCanonicalItemsList();
        $dailyReport = $this->expenseService->getDailyReport($today);
        $monthlyReport = $this->expenseService->getMonthlyReport($currentMonth);
        $bestSelling = $this->bestSellingService->getBestSellingReport([
            'preset' => 'this_month',
            'limit' => 35,
        ]);

        $menuCategories = Schema::hasTable('categories')
            ? DB::table('categories')->where('status', 1)->orderBy('priority')->get()
            : collect();

        return view('bamboo.management-portal', [
            'staff' => $staff,
            'staffToken' => $staff ? $staff->api_token : '',
            'activeTab' => $activeTab,
            'today' => $today,
            'currentMonth' => $currentMonth,
            'expenseCategories' => $categories,
            'canonicalItems' => $canonicalItems,
            'initialDailyReport' => $dailyReport,
            'initialMonthlyReport' => $monthlyReport,
            'initialBestSelling' => $bestSelling,
            'menuCategories' => $menuCategories,
        ]);
    }

    /**
     * POST /bamboo/api/expenses/voice-parse
     * Phân tích câu nói tiếng Việt (1 hoặc nhiều khoản chi liên tiếp) thành các bản ghi nháp.
     */
    public function parseVoiceExpenses(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_manage_expenses'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Tài khoản của bạn không có quyền nhập chi phí!',
            ], 403);
        }

        $transcript = trim((string) $request->input('transcript', ''));
        $defaultDate = $request->input('expense_date')
            ? trim((string) $request->input('expense_date'))
            : now()->timezone('Asia/Ho_Chi_Minh')->toDateString();

        $result = $this->expenseService->parseVoiceTranscript($transcript, $defaultDate);
        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    /**
     * POST /bamboo/api/expenses/batch-store
     * Lưu 1 hoặc nhiều khoản chi phí (có chống trùng lặp client_expense_uuid & ghi Audit Log).
     */
    public function storeExpensesBatch(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_manage_expenses'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Bạn không có quyền lưu chi phí!',
            ], 403);
        }

        $items = $request->input('items', []);
        if (!is_array($items) || empty($items)) {
            // Cho phép gửi 1 khoản chi đơn lẻ
            if ($request->has('item_name')) {
                $items = [$request->all()];
            } else {
                return response()->json([
                    'ok' => false,
                    'message' => 'Danh sách khoản chi trống! Vui lòng nói hoặc nhập ít nhất 1 khoản chi.',
                ], 422);
            }
        }

        try {
            $res = $this->expenseService->storeExpensesBatch($items, $staff, $request->ip());
            $targetDate = !empty($items[0]['expense_date'])
                ? date('Y-m-d', strtotime((string) $items[0]['expense_date']))
                : now()->timezone('Asia/Ho_Chi_Minh')->toDateString();

            return response()->json([
                'ok' => true,
                'saved_count' => $res['saved_count'],
                'deduplicated_count' => $res['deduplicated_count'],
                'saved_records' => $res['saved_records'],
                'daily_report' => $this->expenseReportFor($staff, $this->expenseService->getDailyReport($targetDate)),
                'canonical_items' => $this->expenseService->getCanonicalItemsList(),
                'last_prices_map' => $this->expenseService->getLastUnitPricesLookup($targetDate),
                'message' => $res['saved_count'] > 0
                    ? "Đã lưu thành công {$res['saved_count']} khoản chi vào nhật ký ngày " . date('d/m/Y', strtotime($targetDate)) . "!"
                    : "Các khoản chi này đã được đồng bộ trước đó (chống ghi trùng).",
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Lỗi lưu chi phí: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /bamboo/api/expenses/upload-receipt
     * Tải ảnh hóa đơn / chứng từ đính kèm khoản chi (từ Camera điện thoại).
     */
    public function uploadReceiptImage(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_manage_expenses'])) {
            return response()->json(['ok' => false, 'message' => 'Không có quyền tải ảnh chứng từ!'], 403);
        }

        $dataUrl = (string) $request->input('image_base64', '');
        $ext = 'jpg';
        $binary = null;

        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $ext = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $binary = file_get_contents($file->getRealPath());
        } elseif (preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $matches)) {
            $ext = strtolower($matches[1]);
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $rawBase64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
            $binary = base64_decode($rawBase64);
        }

        if ($binary === false || $binary === null || strlen($binary) < 64) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu ảnh hóa đơn không hợp lệ!'], 422);
        }

        $dir = public_path('images/bamboo/expenses');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $fileName = 'receipt-' . date('Ymd-His') . '-' . strtolower(Str::random(5)) . '.' . $ext;
        file_put_contents($dir . '/' . $fileName, $binary);

        return response()->json([
            'ok' => true,
            'receipt_image_url' => '/images/bamboo/expenses/' . $fileName,
            'message' => 'Đã tải ảnh hóa đơn chứng từ lên thành công!',
        ]);
    }

    /**
     * POST /bamboo/api/expenses/{id}/update
     */
    public function updateExpense(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_manage_expenses'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền chỉnh sửa chi phí!'], 403);
        }

        $res = $this->expenseService->updateExpense($id, $request->all(), $staff, $request->ip());
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /**
     * POST /bamboo/api/expenses/{id}/delete
     */
    public function deleteExpense(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_delete_expenses'])) {
            return response()->json(['ok' => false, 'message' => 'Chỉ Quản lý mới có quyền xóa bản ghi chi phí!'], 403);
        }

        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            return response()->json(['ok' => false, 'message' => 'Vui lòng nhập lý do xoá phiếu chi!'], 422);
        }

        $res = $this->expenseService->deleteExpense($id, $reason, $staff, $request->ip());
        return response()->json($res, $res['ok'] ? 200 : (int) ($res['status'] ?? 422));
    }

    /**
     * GET /bamboo/api/expenses/deleted
     */
    public function getDeletedExpenses(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_view_reports'])) {
            return response()->json(['ok' => false, 'message' => 'Không có quyền xem danh sách chi phí đã xoá!'], 403);
        }

        $data = $this->expenseService->getDeletedExpenses([
            'preset' => (string) $request->query('preset', 'this_month'),
            'start_date' => $request->query('start_date') ? (string) $request->query('start_date') : null,
            'end_date' => $request->query('end_date') ? (string) $request->query('end_date') : null,
            'person' => (string) $request->query('person', 'all'),
        ]);

        return response()->json($data);
    }

    /**
     * GET /bamboo/api/expenses/daily-report
     */
    public function getDailyExpenseReport(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_view_reports'])) {
            return response()->json(['ok' => false, 'message' => 'Không có quyền xem báo cáo chi phí!'], 403);
        }

        $date = $request->query('date') ? trim((string) $request->query('date')) : null;
        return response()->json($this->expenseReportFor($staff, $this->expenseService->getDailyReport($date)));
    }

    /**
     * GET /bamboo/api/expenses/monthly-report
     */
    public function getMonthlyExpenseReport(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_view_reports'])) {
            return response()->json(['ok' => false, 'message' => 'Không có quyền xem báo cáo tháng!'], 403);
        }

        $month = $request->query('month') ? trim((string) $request->query('month')) : null;
        $startDate = $request->query('start_date') ? trim((string) $request->query('start_date')) : null;
        $endDate = $request->query('end_date') ? trim((string) $request->query('end_date')) : null;
        $preset = $request->query('preset') ? trim((string) $request->query('preset')) : null;

        return response()->json($this->expenseReportFor($staff, $this->expenseService->getMonthlyReport($month, $startDate, $endDate, $preset)));
    }

    /**
     * GET /bamboo/api/expenses/logs
     */
    public function getExpenseAuditLogs(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_view_reports'])) {
            return response()->json(['ok' => false, 'message' => 'Không có quyền xem lịch sử chỉnh sửa!'], 403);
        }

        $expenseId = $request->query('expense_id') ? (int) $request->query('expense_id') : null;
        return response()->json([
            'ok' => true,
            'logs' => $this->expenseService->getExpenseLogs($expenseId, 100),
        ]);
    }

    /**
     * POST /bamboo/api/expenses/categories/action
     */
    public function handleCategoryAction(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_manage_expense_categories'])) {
            return response()->json(['ok' => false, 'message' => 'Chỉ Quản lý mới có quyền thay đổi danh mục chi phí!'], 403);
        }

        $action = trim((string) $request->input('action', 'save'));
        $res = $this->expenseService->handleCategoryAction($action, $request->all(), $staff);
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /**
     * POST /bamboo/api/expenses/items/action
     */
    public function handleCanonicalItemAction(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_manage_expense_categories'])) {
            return response()->json(['ok' => false, 'message' => 'Chỉ Quản lý mới có quyền gộp hoặc sửa mặt hàng chuẩn hóa!'], 403);
        }

        $action = trim((string) $request->input('action', 'save'));
        $res = $this->expenseService->handleCanonicalItemAction($action, $request->all(), $staff);
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /**
     * GET /bamboo/api/expenses/export
     * Xuất báo cáo Chi phí Ngày hoặc Tháng ra file Excel (.xls chuẩn SpreadsheetML hoặc .csv UTF-8 BOM).
     */
    public function exportExpenseReport(Request $request): Response
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || empty($staff->permissions['can_view_reports'])) {
            abort(403, 'Bạn không có quyền xuất báo cáo chi phí.');
        }

        $type = (string) $request->query('type', 'monthly'); // 'daily' or 'monthly'
        $format = (string) $request->query('format', 'xls'); // 'xls' or 'csv'

        if ($type === 'deleted') {
            $data = $this->expenseService->getDeletedExpenses([
                'preset' => (string) $request->query('preset', 'this_month'),
                'start_date' => $request->query('start_date') ? (string) $request->query('start_date') : null,
                'end_date' => $request->query('end_date') ? (string) $request->query('end_date') : null,
                'person' => (string) $request->query('person', 'all'),
            ]);
            $html = $this->expenseService->buildDeletedExpensesExcelHtml($data);
            $fname = 'bamboo_chi_phi_da_xoa_' . date('Ymd_His') . '.xls';
            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $fname . '"',
                'Cache-Control' => 'max-age=0',
            ]);
        }

        if ($type === 'daily') {
            $date = (string) ($request->query('date') ?: now()->timezone('Asia/Ho_Chi_Minh')->toDateString());
            $rep = $this->expenseService->getDailyReport($date);
            $filename = "Bao-Cao-Chi-Phi-Ngay-{$date}." . ($format === 'csv' ? 'csv' : 'xls');
            return $this->streamExpenseExcelResponse($rep, 'daily', $format, $filename);
        }

        $month = $request->query('month') ? (string) $request->query('month') : null;
        $startDate = $request->query('start_date') ? (string) $request->query('start_date') : null;
        $endDate = $request->query('end_date') ? (string) $request->query('end_date') : null;
        $preset = $request->query('preset') ? trim((string) $request->query('preset')) : null;
        $rep = $this->expenseService->getMonthlyReport($month, $startDate, $endDate, $preset);
        $slugPeriod = $startDate && $endDate ? "{$startDate}_{$endDate}" : ($preset ?: ($rep['month'] ?? date('Y-m')));
        $filename = "Bao-Cao-Chi-Phi-Thang-{$slugPeriod}." . ($format === 'csv' ? 'csv' : 'xls');

        return $this->streamExpenseExcelResponse($rep, 'monthly', $format, $filename);
    }

    /**
     * MODULE A: GET /bamboo/api/reports/best-selling
     * Thống kê các món ăn bán chạy nhất tại Bamboo Restaurant.
     */
    public function getBestSellingDishes(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem thống kê món bán chạy!'], 403);
        }

        $data = $this->bestSellingService->getBestSellingReport([
            'preset' => $request->query('preset', 'this_month'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'limit' => $request->query('limit', 35),
            'sort' => $request->query('sort', 'qty'),
            'category_id' => $request->query('category_id'),
            'station' => $request->query('station'),
        ]);

        return response()->json($data);
    }

    /**
     * MODULE A: GET /bamboo/api/reports/best-selling/history
     * Xem chi tiết lịch sử bán của từng món ăn.
     */
    public function getBestSellingDishHistory(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem lịch sử bán món!'], 403);
        }

        $dishKey = (string) ($request->query('dish_key') ?: $request->query('menu_id', '0'));
        $data = $this->bestSellingService->getDishSalesHistory($dishKey, [
            'preset' => $request->query('preset', 'this_month'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'dish_name' => $request->query('dish_name'),
        ]);

        return response()->json($data);
    }

    /**
     * MODULE A: GET /bamboo/api/reports/best-selling/export
     * Xuất báo cáo Món bán chạy ra file Excel (.xls / .csv).
     */
    public function exportBestSellingDishes(Request $request): Response
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            abort(403, 'Bạn không có quyền xuất báo cáo món bán chạy.');
        }

        $format = (string) $request->query('format', 'xls');
        $rep = $this->bestSellingService->getBestSellingReport([
            'preset' => $request->query('preset', 'this_month'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'limit' => $request->query('limit', 0),
            'category_id' => $request->query('category_id'),
            'station' => $request->query('station'),
        ]);

        $filename = 'Top-Mon-Ban-Chay-Bamboo-' . ($rep['filter']['start_date'] ?? date('Y-m-d')) . '_' . ($rep['filter']['end_date'] ?? date('Y-m-d')) . '.' . ($format === 'csv' ? 'csv' : 'xls');

        $foodItems = $rep['food_section']['items'] ?? [];
        $drinkItems = $rep['drink_section']['items'] ?? [];

        if ($format === 'csv') {
            $lines = [];
            $lines[] = ['BAMBOO RESTAURANT PHÚ QUỐC - BÁO CÁO MÓN ĂN & ĐỒ UỐNG BÁN CHẠY'];
            $lines[] = ['Kỳ báo cáo:', $rep['filter']['label']];
            $lines[] = ['Tổng số lượng bán:', $rep['summary']['total_quantity_sold'], 'Tổng doanh thu niêm yết:', $rep['summary']['gross_revenue'], 'Doanh thu thực thu (sau KM):', $rep['summary']['net_revenue']];
            $lines[] = [];
            $lines[] = ['I. MỤC 1: ĐỒ ĂN BÁN CHẠY NHẤT (FOOD)'];
            $lines[] = ['Hạng', 'Mã Món', 'Tên Món Ăn', 'Danh Mục', 'Trạm', 'Trạng Thái Hiện Tại', 'Giá Bán (VNĐ)', 'Tổng SL Bán', 'Doanh Thu Niêm Yết (VNĐ)', 'Doanh Thu Thực Thu Sau KM (VNĐ)', 'Tỷ Trọng Trong Mục Đồ Ăn (%)'];

            foreach ($foodItems as $it) {
                $lines[] = [
                    $it['rank'],
                    $it['menu_id'] ?: 'CUSTOM',
                    $it['dish_name'],
                    $it['category_name'],
                    $it['station_label'],
                    $it['dish_status_label'],
                    $it['current_price'],
                    $it['total_qty'],
                    $it['gross_revenue'],
                    $it['net_revenue'],
                    ($it['section_revenue_share_percent'] ?? $it['revenue_share_percent']) . '%',
                ];
            }
            $lines[] = ['TỔNG MỤC ĐỒ ĂN', '', '', '', '', '', '', $rep['food_section']['summary']['total_quantity_sold'] ?? 0, $rep['food_section']['summary']['gross_revenue'] ?? 0, $rep['food_section']['summary']['net_revenue'] ?? 0, '100%'];
            $lines[] = [];
            $lines[] = ['II. MỤC 2: ĐỒ UỐNG BÁN CHẠY NHẤT (DRINKS)'];
            $lines[] = ['Hạng', 'Mã Đồ Uống', 'Tên Đồ Uống', 'Danh Mục', 'Trạm', 'Trạng Thái Hiện Tại', 'Giá Bán (VNĐ)', 'Tổng SL Bán', 'Doanh Thu Niêm Yết (VNĐ)', 'Doanh Thu Thực Thu Sau KM (VNĐ)', 'Tỷ Trọng Trong Mục Đồ Uống (%)'];

            foreach ($drinkItems as $it) {
                $lines[] = [
                    $it['rank'],
                    $it['menu_id'] ?: 'CUSTOM',
                    $it['dish_name'],
                    $it['category_name'],
                    $it['station_label'],
                    $it['dish_status_label'],
                    $it['current_price'],
                    $it['total_qty'],
                    $it['gross_revenue'],
                    $it['net_revenue'],
                    ($it['section_revenue_share_percent'] ?? $it['revenue_share_percent']) . '%',
                ];
            }
            $lines[] = ['TỔNG MỤC ĐỒ UỐNG', '', '', '', '', '', '', $rep['drink_section']['summary']['total_quantity_sold'] ?? 0, $rep['drink_section']['summary']['gross_revenue'] ?? 0, $rep['drink_section']['summary']['net_revenue'] ?? 0, '100%'];

            return $this->buildUtf8CsvResponse($lines, $filename);
        }

        // Xuất bảng Excel HTML (.xls) chuẩn mở trực tiếp trên Microsoft Excel & Google Sheets
        $buildRowsHtml = function (array $items): string {
            $htmlRows = '';
            foreach ($items as $it) {
                $htmlRows .= '<tr>'
                    . '<td style="text-align:center;font-weight:bold;">' . $it['rank'] . '</td>'
                    . '<td>' . htmlspecialchars((string) $it['dish_name']) . '</td>'
                    . '<td>' . htmlspecialchars((string) $it['category_name']) . '</td>'
                    . '<td>' . htmlspecialchars((string) $it['dish_status_label']) . '</td>'
                    . '<td style="text-align:right;">' . number_format((float) $it['current_price'], 0, ',', '.') . '</td>'
                    . '<td style="text-align:center;font-weight:bold;">' . (int) $it['total_qty'] . '</td>'
                    . '<td style="text-align:right;font-weight:bold;color:#166534;">' . number_format((float) $it['gross_revenue'], 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;">' . number_format((float) $it['net_revenue'], 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;">' . ($it['section_revenue_share_percent'] ?? $it['revenue_share_percent']) . '%</td>'
                    . '</tr>';
            }
            return $htmlRows;
        };

        $foodRowsHtml = $buildRowsHtml($foodItems);
        $drinkRowsHtml = $buildRowsHtml($drinkItems);

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">'
            . '<head><meta charset="UTF-8"></head><body>'
            . '<h2>BAMBOO RESTAURANT PHÚ QUỐC — THỐNG KÊ ĐỒ ĂN & ĐỒ UỐNG BÁN CHẠY</h2>'
            . '<p><b>Kỳ thống kê:</b> ' . htmlspecialchars((string) $rep['filter']['label']) . ' | <b>Tổng số lượng bán:</b> ' . (int) $rep['summary']['total_quantity_sold'] . ' | <b>Tổng doanh thu:</b> ' . htmlspecialchars((string) $rep['summary']['gross_revenue_formatted']) . '</p>'
            . '<h3>I. MỤC 1: ĐỒ ĂN BÁN CHẠY NHẤT (FOOD — ' . count($foodItems) . ' MÓN)</h3>'
            . '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">'
            . '<thead style="background:#1B432C;color:#ffffff;font-weight:bold;">'
            . '<tr><th>Hạng</th><th>Tên Món Ăn</th><th>Danh Mục</th><th>Trạng Thái</th><th>Giá Bán (VNĐ)</th><th>Tổng SL Bán</th><th>Doanh Thu Niêm Yết (VNĐ)</th><th>Doanh Thu Thực Thu (VNĐ)</th><th>Tỷ Trọng Mục Đồ Ăn (%)</th></tr>'
            . '</thead><tbody>' . $foodRowsHtml . '</tbody>'
            . '<tfoot style="background:#FEF3C7;font-weight:bold;">'
            . '<tr><td colspan="5">TỔNG MỤC ĐỒ ĂN</td><td style="text-align:center;">' . (int) ($rep['food_section']['summary']['total_quantity_sold'] ?? 0) . '</td><td style="text-align:right;">' . number_format((float) ($rep['food_section']['summary']['gross_revenue'] ?? 0), 0, ',', '.') . '</td><td style="text-align:right;">' . number_format((float) ($rep['food_section']['summary']['net_revenue'] ?? 0), 0, ',', '.') . '</td><td style="text-align:right;">100%</td></tr>'
            . '</tfoot></table><br>'
            . '<h3>II. MỤC 2: ĐỒ UỐNG BÁN CHẠY NHẤT (DRINKS — ' . count($drinkItems) . ' LOẠI)</h3>'
            . '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">'
            . '<thead style="background:#0F172A;color:#ffffff;font-weight:bold;">'
            . '<tr><th>Hạng</th><th>Tên Đồ Uống</th><th>Danh Mục</th><th>Trạng Thái</th><th>Giá Bán (VNĐ)</th><th>Tổng SL Bán</th><th>Doanh Thu Niêm Yết (VNĐ)</th><th>Doanh Thu Thực Thu (VNĐ)</th><th>Tỷ Trọng Mục Đồ Uống (%)</th></tr>'
            . '</thead><tbody>' . $drinkRowsHtml . '</tbody>'
            . '<tfoot style="background:#FEF3C7;font-weight:bold;">'
            . '<tr><td colspan="5">TỔNG MỤC ĐỒ UỐNG</td><td style="text-align:center;">' . (int) ($rep['drink_section']['summary']['total_quantity_sold'] ?? 0) . '</td><td style="text-align:right;">' . number_format((float) ($rep['drink_section']['summary']['gross_revenue'] ?? 0), 0, ',', '.') . '</td><td style="text-align:right;">' . number_format((float) ($rep['drink_section']['summary']['net_revenue'] ?? 0), 0, ',', '.') . '</td><td style="text-align:right;">100%</td></tr>'
            . '</tfoot></table></body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    protected function streamExpenseExcelResponse(array $rep, string $type, string $format, string $filename): Response
    {
        if ($format === 'csv') {
            $lines = [];
            $lines[] = ['BAMBOO RESTAURANT PHÚ QUỐC - BÁO CÁO CHI PHÍ ' . ($type === 'daily' ? 'HÀNG NGÀY' : 'TỔNG HỢP THÁNG')];
            $lines[] = ['Kỳ báo cáo:', $type === 'daily' ? $rep['date_display'] : $rep['period_label']];
            $lines[] = ['Tổng chi phí:', $rep['summary']['total_spent'], 'Số giao dịch:', $rep['summary']['transactions_count']];
            $lines[] = [];

            if ($type === 'monthly') {
                $lines[] = ['I. TỔNG HỢP THEO MẶT HÀNG CHUẨN HÓA (ĐÃ GỘP TRÙNG LẶP)'];
                $lines[] = ['STT', 'Mặt Hàng Chuẩn Hóa', 'Danh Mục', 'Số Lần Nhập', 'Tổng Số Lượng', 'Đơn Vị', 'Giá Nhập Trung Bình (VNĐ)', 'Tổng Chi Phí (VNĐ)', 'Tỷ Trọng (%)'];
                foreach ($rep['by_item'] as $idx => $it) {
                    $lines[] = [
                        $idx + 1,
                        $it['item_name'],
                        $it['category_name'],
                        $it['purchase_count'],
                        $it['total_quantity'],
                        $it['unit'],
                        $it['avg_unit_price'],
                        $it['total_amount'],
                        $it['share_percent'] . '%',
                    ];
                }
                $lines[] = [];
            }

            $lines[] = ['II. TỔNG HỢP THEO DANH MỤC CHI PHÍ'];
            $lines[] = ['Danh Mục', 'Số Giao Dịch', 'Tổng Chi Phí (VNĐ)', 'Tỷ Trọng (%)'];
            foreach ($rep['by_category'] as $cat) {
                $lines[] = [
                    $cat['category_name'],
                    $cat['transactions_count'],
                    $cat['total_amount'],
                    $cat['share_percent'] . '%',
                ];
            }
            $lines[] = [];

            $lines[] = ['III. LỊCH SỬ GIAO DỊCH GỐC CHI TIẾT'];
            $lines[] = ['Mã Phiếu', 'Ngày', 'Giờ', 'Tên Hàng Hóa', 'Danh Mục', 'Số Lượng', 'Đơn Vị', 'Đơn Giá (VNĐ)', 'Tổng Tiền (VNĐ)', 'Thanh Toán', 'Nguồn Nhập', 'Người Tạo', 'Ghi Chú'];
            foreach ($rep['transactions'] as $tx) {
                $lines[] = [
                    $tx['expense_code'],
                    $tx['expense_date_display'],
                    $tx['expense_time'],
                    $tx['item_name'],
                    $tx['category_name'],
                    $tx['quantity'],
                    $tx['unit'],
                    $tx['unit_price'],
                    $tx['total_amount'],
                    $tx['payment_method_label'],
                    $tx['input_source'] === 'voice' ? 'Giọng nói' : 'Bàn phím',
                    $tx['created_by_name'],
                    $tx['notes'],
                ];
            }

            return $this->buildUtf8CsvResponse($lines, $filename);
        }

        // Định dạng Excel (.xls) gồm 3 bảng rõ ràng: Tổng hợp Mặt hàng, Tổng hợp Danh mục, Giao dịch gốc
        $periodTitle = $type === 'daily' ? ('Ngày ' . $rep['date_display']) : $rep['period_label'];

        $itemRowsHtml = '';
        foreach ($rep['by_item'] as $idx => $it) {
            $itemRowsHtml .= '<tr>'
                . '<td style="text-align:center;">' . ($idx + 1) . '</td>'
                . '<td style="font-weight:bold;">' . htmlspecialchars((string) $it['item_name']) . '</td>'
                . '<td>' . htmlspecialchars((string) $it['category_name']) . '</td>'
                . '<td style="text-align:center;">' . (int) $it['purchase_count'] . ' lần</td>'
                . '<td style="text-align:center;font-weight:bold;">' . htmlspecialchars((string) $it['total_quantity_formatted']) . '</td>'
                . '<td style="text-align:right;">' . number_format((float) $it['avg_unit_price'], 0, ',', '.') . '</td>'
                . '<td style="text-align:right;font-weight:bold;color:#9E2A2B;">' . number_format((float) $it['total_amount'], 0, ',', '.') . '</td>'
                . '<td style="text-align:right;">' . $it['share_percent'] . '%</td>'
                . '</tr>';
        }

        $catRowsHtml = '';
        foreach ($rep['by_category'] as $cat) {
            $catRowsHtml .= '<tr>'
                . '<td style="font-weight:bold;">' . htmlspecialchars((string) $cat['category_name']) . '</td>'
                . '<td style="text-align:center;">' . (int) $cat['transactions_count'] . '</td>'
                . '<td style="text-align:right;font-weight:bold;">' . number_format((float) $cat['total_amount'], 0, ',', '.') . '</td>'
                . '<td style="text-align:right;">' . $cat['share_percent'] . '%</td>'
                . '</tr>';
        }

        $txRowsHtml = '';
        foreach ($rep['transactions'] as $tx) {
            $txRowsHtml .= '<tr>'
                . '<td>' . htmlspecialchars((string) $tx['expense_code']) . '</td>'
                . '<td>' . htmlspecialchars((string) $tx['expense_date_display']) . ' ' . htmlspecialchars((string) $tx['expense_time']) . '</td>'
                . '<td style="font-weight:bold;">' . htmlspecialchars((string) $tx['item_name']) . '</td>'
                . '<td>' . htmlspecialchars((string) $tx['category_name']) . '</td>'
                . '<td style="text-align:center;">' . htmlspecialchars((string) $tx['quantity_formatted']) . '</td>'
                . '<td style="text-align:center;">' . htmlspecialchars((string) $tx['unit']) . '</td>'
                . '<td style="text-align:right;">' . number_format((float) $tx['unit_price'], 0, ',', '.') . '</td>'
                . '<td style="text-align:right;font-weight:bold;">' . number_format((float) $tx['total_amount'], 0, ',', '.') . '</td>'
                . '<td>' . htmlspecialchars((string) $tx['payment_method_label']) . '</td>'
                . '<td>' . ($tx['input_source'] === 'voice' ? 'Giọng nói' : 'Bàn phím') . '</td>'
                . '<td>' . htmlspecialchars((string) ($tx['notes'] ?? '')) . '</td>'
                . '</tr>';
        }

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">'
            . '<head><meta charset="UTF-8"></head><body>'
            . '<h2>BAMBOO RESTAURANT PHÚ QUỐC — BÁO CÁO CHI PHÍ (' . htmlspecialchars((string) $periodTitle) . ')</h2>'
            . '<p><b>Tổng chi phí:</b> ' . htmlspecialchars((string) $rep['summary']['total_spent_formatted']) . ' | <b>Tổng số giao dịch:</b> ' . (int) $rep['summary']['transactions_count'] . '</p>'
            . '<h3>1. TỔNG HỢP THEO MẶT HÀNG CHUẨN HÓA (GỘP KHOẢN CHI TRÙNG LẶP)</h3>'
            . '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">'
            . '<thead style="background:#1B432C;color:#ffffff;font-weight:bold;">'
            . '<tr><th>STT</th><th>Mặt Hàng Chuẩn Hóa</th><th>Danh Mục</th><th>Số Lần Nhập</th><th>Tổng Số Lượng</th><th>Giá Nhập TB (VNĐ)</th><th>Tổng Chi Phí (VNĐ)</th><th>Tỷ Trọng</th></tr>'
            . '</thead><tbody>' . $itemRowsHtml . '</tbody>'
            . '<tfoot style="background:#FEF3C7;font-weight:bold;"><tr><td colspan="6">TỔNG CỘNG ĐỐI CHIẾU</td><td style="text-align:right;">' . number_format((float) $rep['summary']['total_spent'], 0, ',', '.') . '</td><td style="text-align:right;">100%</td></tr></tfoot>'
            . '</table><br>'
            . '<h3>2. TỔNG HỢP THEO DANH MỤC CHI PHÍ</h3>'
            . '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">'
            . '<thead style="background:#10281A;color:#ffffff;font-weight:bold;">'
            . '<tr><th>Danh Mục Chi Phí</th><th>Số Giao Dịch</th><th>Tổng Chi Phí (VNĐ)</th><th>Tỷ Trọng</th></tr>'
            . '</thead><tbody>' . $catRowsHtml . '</tbody></table><br>'
            . '<h3>3. CHI TIẾT GIAO DỊCH GỐC</h3>'
            . '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">'
            . '<thead style="background:#334155;color:#ffffff;font-weight:bold;">'
            . '<tr><th>Mã Phiếu</th><th>Ngày & Giờ</th><th>Tên Hàng Hóa</th><th>Danh Mục</th><th>Số Lượng</th><th>Đơn Vị</th><th>Đơn Giá (VNĐ)</th><th>Tổng Tiền (VNĐ)</th><th>Thanh Toán</th><th>Nguồn Nhập</th><th>Ghi Chú</th></tr>'
            . '</thead><tbody>' . $txRowsHtml . '</tbody></table>'
            . '</body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    protected function buildUtf8CsvResponse(array $lines, string $filename): Response
    {
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM để mở trực tiếp trên Excel không lỗi font tiếng Việt
        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($lines as $line) {
            fputcsv($handle, $line);
        }
        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        return response((string) $csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    // =========================================================================
    // MODULE C (AG-P046): ADMIN "BÁN HÀNG" (TỔNG QUAN · HOÁ ĐƠN · CHỐT CA)
    // =========================================================================

    public function getSalesOverview(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem báo cáo bán hàng!'], 403);
        }

        $salesService = app(AdminSalesService::class);
        $data = $salesService->getOverview(
            (string) $request->query('preset', 'this_month'),
            $request->query('start_date') ? (string) $request->query('start_date') : null,
            $request->query('end_date') ? (string) $request->query('end_date') : null
        );

        return response()->json($data);
    }

    public function getSalesBills(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem danh sách hoá đơn!'], 403);
        }

        $salesService = app(AdminSalesService::class);
        $data = $salesService->getBills([
            'preset' => (string) $request->query('preset', 'today'),
            'start_date' => $request->query('start_date') ? (string) $request->query('start_date') : null,
            'end_date' => $request->query('end_date') ? (string) $request->query('end_date') : null,
            'q' => (string) $request->query('q', ''),
            'payment' => (string) $request->query('payment', 'all'),
            'test_mode' => (string) $request->query('test_mode', 'real'),
        ]);

        return response()->json($data);
    }

    public function getSalesBillDetail(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem chi tiết hoá đơn!'], 403);
        }

        $salesService = app(AdminSalesService::class);
        $res = $salesService->getBillDetail($id);
        if (!$res) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy hoá đơn!'], 404);
        }

        return response()->json($res);
    }

    public function correctSalesBillPayment(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền sửa cách trả!'], 403);
        }

        $toMethod = trim((string) $request->input('to_method', $request->input('payment_method', '')));
        $reason = $request->input('reason') !== null ? (string) $request->input('reason') : null;

        $salesService = app(AdminSalesService::class);
        $res = $salesService->correctPaymentMethod($id, $toMethod, (int) $staff->user_id, $reason);

        return response()->json($res, (int) ($res['status'] ?? ($res['ok'] ? 200 : 422)));
    }

    public function reprintSalesBill(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền in lại hoá đơn!'], 403);
        }

        $lang = (string) $request->input('lang', 'vi');
        $paper = (string) $request->input('paper_width', '80mm');

        $salesService = app(AdminSalesService::class);
        $res = $salesService->reprintBill($id, $lang, $paper);

        return response()->json($res, (int) ($res['status'] ?? ($res['ok'] ? 200 : 404)));
    }

    public function toggleSalesBillTest(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền đánh dấu đơn thử!'], 403);
        }

        $isTest = $request->has('is_test') ? $request->boolean('is_test') : null;
        $salesService = app(AdminSalesService::class);
        $res = $salesService->toggleTestBill($id, $isTest, $staff);

        return response()->json($res, (int) ($res['status'] ?? ($res['ok'] ? 200 : 404)));
    }

    public function voidSalesBill(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        $isOwner = $staff && ((int) ($staff->super_user ?? 0) === 1 || (AdminAuth::getUser() && method_exists(AdminAuth::getUser(), 'isSuperUser') && AdminAuth::getUser()->isSuperUser()));
        if (!$isOwner) {
            return response()->json(['ok' => false, 'message' => 'Chỉ tài khoản Chủ quán mới được huỷ bill đã thu!'], 403);
        }

        $reason = trim((string) $request->input('reason', ''));
        $salesService = app(AdminSalesService::class);
        $res = $salesService->voidClosedBill($id, $reason, $staff);

        return response()->json($res, (int) ($res['status'] ?? ($res['ok'] ? 200 : 422)));
    }

    public function closeSalesZReport(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền chốt ca!'], 403);
        }

        $salesService = app(AdminSalesService::class);
        $sysCtrl = app(BambooSystemController::class);
        $res = $salesService->closeZReportToday($sysCtrl, $staff);

        return response()->json($res, 200);
    }

    public function exportSalesReport(Request $request): Response
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            abort(403, 'Bạn không có quyền xuất báo cáo bán hàng.');
        }

        $preset = (string) $request->query('preset', 'this_month');
        $start = $request->query('start_date') ? (string) $request->query('start_date') : null;
        $end = $request->query('end_date') ? (string) $request->query('end_date') : null;
        $tab = strtolower(trim((string) $request->query('tab', '')));
        $sub = strtolower(trim((string) $request->query('sub', '')));

        $salesService = app(AdminSalesService::class);
        if ($tab === 'dahuy') {
            $voids = $salesService->getVoids([
                'preset' => $preset ?: '7d',
                'start_date' => $start,
                'end_date' => $end,
                'type' => (string) $request->query('type', 'item'),
                'person' => (string) $request->query('person', 'all'),
                'reason' => (string) $request->query('reason', 'all'),
                'all_rows' => true,
            ]);
            $html = $salesService->buildVoidsExcelHtml($voids);
            $fname = 'bamboo_da_huy_' . date('Ymd_His') . '.xls';
        } elseif ($tab === 'hoadon' && $sub === 'daxoa') {
            $deleted = $salesService->getDeletedBills([
                'preset' => $preset ?: 'this_month',
                'start_date' => $start,
                'end_date' => $end,
                'page' => 1,
                'per_page' => 10000,
            ]);
            $html = $salesService->buildDeletedBillsExcelHtml($deleted);
            $fname = 'bamboo_hoa_don_da_xoa_' . date('Ymd_His') . '.xls';
        } else {
            $overview = $salesService->getOverview($preset, $start, $end);
            $bills = $salesService->getBills(['preset' => $preset, 'start_date' => $start, 'end_date' => $end]);
            $html = $salesService->buildExcelHtml($overview, $bills);
            $fname = 'bamboo_ban_hang_' . date('Ymd_His') . '.xls';
        }

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fname . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function getSalesVoids(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem dữ liệu đã huỷ!'], 403);
        }

        $salesService = app(AdminSalesService::class);
        $data = $salesService->getVoids([
            'preset' => (string) $request->query('preset', '7d'),
            'start_date' => $request->query('start_date') ? (string) $request->query('start_date') : null,
            'end_date' => $request->query('end_date') ? (string) $request->query('end_date') : null,
            'type' => (string) $request->query('type', 'item'),
            'person' => (string) $request->query('person', 'all'),
            'reason' => (string) $request->query('reason', 'all'),
            'page' => (int) $request->query('page', 1),
        ]);

        return response()->json(['ok' => true, 'data' => $data]);
    }

    public function getSalesDeletedBills(Request $request): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem hoá đơn đã xoá!'], 403);
        }

        $salesService = app(AdminSalesService::class);
        $data = $salesService->getDeletedBills([
            'preset' => (string) $request->query('preset', 'this_month'),
            'start_date' => $request->query('start_date') ? (string) $request->query('start_date') : null,
            'end_date' => $request->query('end_date') ? (string) $request->query('end_date') : null,
            'page' => (int) $request->query('page', 1),
            'per_page' => (int) $request->query('per_page', 100),
        ]);

        return response()->json($data);
    }

    public function getSalesVoidDetail(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        if (!$staff || !RevenueAccess::canView($staff)) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xem chi tiết huỷ!'], 403);
        }

        $salesService = app(AdminSalesService::class);
        $res = $salesService->getVoidDetail($id);

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 404);
    }

    /**
     * POST /bamboo/api/staff/{id}/unlock-pin
     * Clears 5-minute PIN lockout on a staff or owner account from Admin panel.
     */
    public function unlockStaffPin(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveAuthorizedStaff($request);
        $isOwner = $staff && (
            (int) ($staff->super_user ?? 0) === 1
            || (AdminAuth::getUser() && method_exists(AdminAuth::getUser(), 'isSuperUser') && AdminAuth::getUser()->isSuperUser())
            || !empty($staff->permissions['can_manage_staff'])
        );
        if (!$isOwner) {
            return response()->json(['ok' => false, 'message' => 'Chỉ Chủ quán / Quản lý mới được mở khóa PIN!'], 403);
        }

        $target = DB::table('admin_users')->where('user_id', $id)->first();
        if (!$target) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy tài khoản!'], 404);
        }

        $upd = ['updated_at' => now()];
        if (Schema::hasColumn('admin_users', 'pin_failed_attempts')) {
            $upd['pin_failed_attempts'] = 0;
        }
        if (Schema::hasColumn('admin_users', 'pin_locked_until')) {
            $upd['pin_locked_until'] = null;
        }
        DB::table('admin_users')->where('user_id', $id)->update($upd);

        return response()->json([
            'ok' => true,
            'user_id' => $id,
            'message' => "Đã mở khóa PIN cho tài khoản {$target->name}!",
        ]);
    }
}
