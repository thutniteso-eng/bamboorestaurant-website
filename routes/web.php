<?php

use App\Http\Controllers\Bamboo\BambooAdminScreensController;
use App\Http\Controllers\Bamboo\BambooManagementModulesController;
use App\Http\Controllers\Bamboo\BambooMobilePosApiController;
use App\Http\Controllers\Bamboo\BambooSystemController;
use App\Http\Controllers\Bamboo\OwnerDashboardController;
use App\Http\Middleware\BambooStaffAuth;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Bamboo Restaurant Phu Quoc Routes
|--------------------------------------------------------------------------
| 1. Public Brand Website (GET /) - Menu, Dish Details, Map, Reservation
| 2. Verified Table QR Ordering (GET /t/{tableCode}?token=...)
| 3. Staff & Admin Protected Routes (POS, KDS, QR Studio, Bamboo CMS)
|--------------------------------------------------------------------------
*/

// 1. Public Brand Website (Outside visitors)
Route::get('/', [BambooSystemController::class, 'publicHome'])->name('bamboo.home');

// 2. Table QR Code entry links (e.g. /t/ban-01?token=... or /qr/ban-01?token=...)
Route::get('/t/{tableCode}', [BambooSystemController::class, 'enterTableQr'])->name('bamboo.qr.short');
Route::get('/qr/{tableCode}', [BambooSystemController::class, 'enterTableQr'])->name('bamboo.qr.table');

// 3. Staff & Admin Protected Routes (Requires TastyIgniter Admin Login)
Route::middleware([BambooStaffAuth::class])->group(function () {
    // 15 Dedicated Admin Screens (Separated 1 Screen per Section with Left Sidebar)
    Route::get('/admin/bamboo', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'dashboard'))->name('bamboo.admin.dashboard');
    Route::get('/admin/bamboo/dashboard-data', [OwnerDashboardController::class, 'data'])->name('bamboo.admin.dashboard.data');
    Route::get('/admin/bamboo/sales', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'sales'))->name('bamboo.admin.sales');
    Route::get('/admin/bamboo/revenue', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'revenue'))->name('bamboo.admin.revenue');
    Route::get('/admin/bamboo/best-selling', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'best-selling'))->name('bamboo.admin.bestselling.screen');
    Route::get('/admin/bamboo/expenses', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'expenses'))->name('bamboo.admin.expenses');
    Route::get('/admin/bamboo/expenses/voice', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'expenses-voice'))->name('bamboo.admin.expenses.voice.screen');
    Route::get('/admin/bamboo/expenses/reports', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'expenses-reports'))->name('bamboo.admin.expenses.reports.screen');
    Route::get('/admin/bamboo/expenses/catalog', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'expenses-catalog'))->name('bamboo.admin.expenses.catalog.screen');
    Route::get('/admin/bamboo/menu-printers', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'menu-printers'))->name('bamboo.admin.menu-printers');
Route::get('/admin/bamboo/menu', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'menu'))->name('bamboo.admin.menu');
    Route::get('/admin/bamboo/reservations', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'reservations'))->name('bamboo.admin.reservations');
    Route::get('/admin/bamboo/website-qr', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'website-qr'))->name('bamboo.admin.website.qr');
    Route::get('/admin/bamboo/tables-qr', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'tables-qr'))->name('bamboo.admin.tables.qr');
    Route::get('/admin/bamboo/customers', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'customers'))->name('bamboo.admin.customers');
    Route::get('/admin/bamboo/website-cms', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'website-cms'))->name('bamboo.admin.website.cms');
    Route::get('/admin/bamboo/happy-hour', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'happy-hour'))->name('bamboo.admin.happy.hour');
    Route::get('/admin/bamboo/gallery', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'gallery'))->name('bamboo.admin.gallery');
    Route::get('/admin/bamboo/printers', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'printers'))->name('bamboo.admin.printers');
    Route::get('/admin/bamboo/wifi', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'wifi'))->name('bamboo.admin.wifi');

    // Backward-compatible legacy routes (Automatically resolve ?tab=... to its dedicated screen)
    Route::get('/admin/bamboo-cms', [BambooAdminScreensController::class, 'handleLegacyCmsRoute'])->name('bamboo.admin.cms');
    Route::post('/admin/bamboo-cms/action', [BambooSystemController::class, 'saveAdminCmsAction'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.admin.cms.action');

    // 50-Table QR Code Printable Studio
    Route::get('/qr-tables', [BambooSystemController::class, 'qrTableStudio'])->name('bamboo.qr.studio');
    Route::get('/admin/qr-tables', [BambooSystemController::class, 'qrTableStudio'])->name('bamboo.admin.qr.studio');

    // Wi-Fi QR Code Standee & Tent Card Studio (Admin portal)
    Route::get('/wifi-qr-print/{id?}', [BambooSystemController::class, 'renderWifiQrPrint'])->name('bamboo.wifi.print');
    Route::get('/admin/wifi-qr-print/{id?}', [BambooSystemController::class, 'renderWifiQrPrint'])->name('bamboo.admin.wifi.print');

    // ITESO POS & Table Map (Supports Laptop, iPhone, Android, Sunmi POS)
    Route::get('/pos', [BambooSystemController::class, 'posDashboard'])->name('bamboo.pos');
    Route::get('/admin/pos', [BambooSystemController::class, 'posDashboard'])->name('bamboo.admin.pos');

    // Kitchen & Bar Display System (KDS) + Auto-Print Relay Hub
    Route::get('/pos/kds', [BambooSystemController::class, 'kdsDashboard'])->name('bamboo.kds');
    Route::get('/kds', [BambooSystemController::class, 'kdsDashboard'])->name('bamboo.kds.short');

    // Module B (Daily Expense Management - Voice Input) & Module A (Best-Selling Dishes) legacy aliases
    Route::get('/admin/expenses-voice', [BambooAdminScreensController::class, 'handleLegacyPortalRoute'])->name('bamboo.admin.expenses.voice');
    Route::get('/admin/bamboo-management', [BambooAdminScreensController::class, 'handleLegacyPortalRoute'])->name('bamboo.admin.management');
    Route::get('/admin/best-selling', fn(\Illuminate\Http\Request $r) => app(BambooAdminScreensController::class)->renderScreen($r, 'best-selling'))->name('bamboo.admin.best.selling');
    Route::get('/pos/expenses', [BambooAdminScreensController::class, 'handleLegacyPortalRoute'])->name('bamboo.pos.expenses');
});

// Thermal Ticket & Receipt Printer View (Validates 10-min signed URL OR authenticated staff/AdminAuth)
Route::middleware(['web'])
    ->get('/pos/print/{type}/{id}', [BambooSystemController::class, 'renderThermalPrint'])
    ->name('bamboo.print');

// Electronic VAT Tax Invoice Public Lookup (Circular 78 & Decree 123)
Route::get('/pos/einvoice/{code}', [BambooSystemController::class, 'renderEInvoice'])->name('bamboo.einvoice');

// 4. APIs (Separated into Public/QR Session APIs vs Staff Protected APIs)
Route::prefix('bamboo/api')->group(function () {
    // Public Table Reservation API (No payment required, holds table)
    Route::post('/reservation/book', [BambooSystemController::class, 'bookReservation'])->name('bamboo.api.reservation.book');

    // QR Table Session Protected APIs (Controller checks verified session or staff login)
    Route::post('/table/call', [BambooSystemController::class, 'callTableService'])->name('bamboo.api.table.call');
    Route::post('/order/place', [BambooSystemController::class, 'placeOrder'])->name('bamboo.api.order.place');

    // High-Clarity Studio Vietnamese Voice Stream (Plays loud over device speaker)
    Route::get('/tts', [BambooSystemController::class, 'streamVietnameseTts'])->name('bamboo.api.tts');

    // Real-time VietQR Bank Webhook (Casso / SePay / VietinBank / Napas & POS Simulator)
    Route::post('/webhook/bank-transfer', [BambooSystemController::class, 'handleBankWebhook'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.webhook.bank');

    // AI Voice-to-Order Vietnamese NLP Parser
    Route::post('/pos/voice-parse', [BambooSystemController::class, 'parseVoiceOrder'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.pos.voice.parse');

    // Quick Services ("Dịch vụ nhanh") - supports both Bearer token (POS v2) and session cookie (/pos & Admin)
    Route::get('/pos/quick-services', [\App\Http\Controllers\Bamboo\QuickServiceController::class, 'posList'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.pos.quick_services.list');
    Route::post('/pos/quick-services/sell', [\App\Http\Controllers\Bamboo\QuickServiceController::class, 'posSell'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.pos.quick_services.sell');
    Route::post('/pos/quick-services/save', [\App\Http\Controllers\Bamboo\QuickServiceController::class, 'posSaveTile'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.pos.quick_services.save');
    Route::get('/admin/quick-services', [\App\Http\Controllers\Bamboo\QuickServiceController::class, 'adminList'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.admin.quick_services.list');
    Route::post('/admin/quick-services/save', [\App\Http\Controllers\Bamboo\QuickServiceController::class, 'adminSave'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.admin.quick_services.save');
    Route::post('/admin/quick-services/reorder', [\App\Http\Controllers\Bamboo\QuickServiceController::class, 'adminReorder'])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->name('bamboo.api.admin.quick_services.reorder');

    // Staff & Admin Protected APIs
    Route::middleware([BambooStaffAuth::class])
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->group(function () {
        Route::post('/table/select', [BambooSystemController::class, 'selectTable'])->name('bamboo.api.table.select');
        Route::get('/pos/poll', [BambooSystemController::class, 'pollPosState'])->name('bamboo.api.pos.poll');
        Route::post('/pos/action', [BambooSystemController::class, 'handlePosTableAction'])->name('bamboo.api.pos.action');
        Route::post('/cms/action', [BambooSystemController::class, 'saveAdminCmsAction'])->name('bamboo.api.cms.action');

        // Module B: Daily Expense Management APIs (Voice NLP, Batch Store, Daily/Monthly Reports, Categories, Canonical Items, Audit Logs, Excel Export)
        Route::post('/expenses/voice-parse', [BambooManagementModulesController::class, 'parseVoiceExpenses'])->name('bamboo.api.expenses.voice.parse');
        Route::post('/expenses/batch-store', [BambooManagementModulesController::class, 'storeExpensesBatch'])->name('bamboo.api.expenses.batch.store');
        Route::post('/expenses/upload-receipt', [BambooManagementModulesController::class, 'uploadReceiptImage'])->name('bamboo.api.expenses.upload.receipt');
        Route::post('/expenses/{id}/update', [BambooManagementModulesController::class, 'updateExpense'])->name('bamboo.api.expenses.update');
        Route::post('/expenses/{id}/delete', [BambooManagementModulesController::class, 'deleteExpense'])->name('bamboo.api.expenses.delete');
        Route::get('/expenses/deleted', [BambooManagementModulesController::class, 'getDeletedExpenses'])->name('bamboo.api.expenses.deleted');
        Route::get('/expenses/daily-report', [BambooManagementModulesController::class, 'getDailyExpenseReport'])->name('bamboo.api.expenses.daily.report');
        Route::get('/expenses/monthly-report', [BambooManagementModulesController::class, 'getMonthlyExpenseReport'])->name('bamboo.api.expenses.monthly.report');
        Route::get('/expenses/logs', [BambooManagementModulesController::class, 'getExpenseAuditLogs'])->name('bamboo.api.expenses.logs');
        Route::post('/expenses/categories/action', [BambooManagementModulesController::class, 'handleCategoryAction'])->name('bamboo.api.expenses.categories.action');
        Route::post('/expenses/items/action', [BambooManagementModulesController::class, 'handleCanonicalItemAction'])->name('bamboo.api.expenses.items.action');
        Route::get('/expenses/export', [BambooManagementModulesController::class, 'exportExpenseReport'])->name('bamboo.api.expenses.export');

        // Module A: Best-Selling Dishes Analytics APIs (Ranking, Filters, Dish Sales History, Excel Export)
        Route::get('/reports/best-selling', [BambooManagementModulesController::class, 'getBestSellingDishes'])->name('bamboo.api.reports.bestselling');
        Route::get('/reports/best-selling/history', [BambooManagementModulesController::class, 'getBestSellingDishHistory'])->name('bamboo.api.reports.bestselling.history');
        Route::get('/reports/best-selling/export', [BambooManagementModulesController::class, 'exportBestSellingDishes'])->name('bamboo.api.reports.bestselling.export');

        // Admin Sales ("Bán hàng" — Tổng quan · Hoá đơn · Món bán chạy · Chốt ca Z-Report)
        Route::get('/sales/overview', [BambooManagementModulesController::class, 'getSalesOverview'])->name('bamboo.api.sales.overview');
        Route::get('/sales/bills', [BambooManagementModulesController::class, 'getSalesBills'])->name('bamboo.api.sales.bills');
        Route::get('/sales/bills/{id}', [BambooManagementModulesController::class, 'getSalesBillDetail'])->name('bamboo.api.sales.bill.detail');
        Route::post('/sales/bills/{id}/payment-method', [BambooManagementModulesController::class, 'correctSalesBillPayment'])->name('bamboo.api.sales.bill.payment');
        Route::post('/sales/bills/{id}/reprint', [BambooManagementModulesController::class, 'reprintSalesBill'])->name('bamboo.api.sales.bill.reprint');
        Route::post('/sales/bills/{id}/toggle-test', [BambooManagementModulesController::class, 'toggleSalesBillTest'])->name('bamboo.api.sales.bill.test');
        Route::post('/sales/bills/{id}/void', [BambooManagementModulesController::class, 'voidSalesBill'])->name('bamboo.api.sales.bill.void');
        Route::post('/sales/zreport/close', [BambooManagementModulesController::class, 'closeSalesZReport'])->name('bamboo.api.sales.zreport.close');
        Route::get('/sales/export', [BambooManagementModulesController::class, 'exportSalesReport'])->name('bamboo.api.sales.export');
        Route::get('/sales/voids', [BambooManagementModulesController::class, 'getSalesVoids'])->name('bamboo.api.sales.voids');
        Route::get('/sales/deleted-bills', [BambooManagementModulesController::class, 'getSalesDeletedBills'])->name('bamboo.api.sales.deleted_bills');
        Route::get('/sales/voids/{id}', [BambooManagementModulesController::class, 'getSalesVoidDetail'])->name('bamboo.api.sales.void.detail');
        Route::post('/staff/{id}/unlock-pin', [BambooManagementModulesController::class, 'unlockStaffPin'])->name('bamboo.api.staff.unlock.pin');
    });

    // 5. Stateless Mobile / Sunmi POS APIs (v1) - Supports Bearer Token & PIN Login for Flutter App
    Route::prefix('v1/mobile')
        ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
        ->group(function () {
            Route::get('/auth/staff-directory', [BambooMobilePosApiController::class, 'staffDirectory']);
            Route::post('/auth/login', [BambooMobilePosApiController::class, 'login']);
            Route::get('/auth/me', [BambooMobilePosApiController::class, 'me']);

            Route::get('/bootstrap', [BambooMobilePosApiController::class, 'bootstrap']);
            Route::get('/sync-delta', [BambooMobilePosApiController::class, 'syncDelta']);

            Route::post('/orders/place', [BambooMobilePosApiController::class, 'placeOrder']);
            Route::post('/orders/voice-parse', [BambooSystemController::class, 'parseVoiceOrder']);
            Route::post('/orders/update-status', [BambooMobilePosApiController::class, 'updateOrderStatus']);
            Route::post('/tables/action', [BambooMobilePosApiController::class, 'tableAction']);

            Route::post('/print-jobs/claim', [BambooMobilePosApiController::class, 'claimPrintJob']);
            Route::post('/print-jobs/ack', [BambooMobilePosApiController::class, 'acknowledgePrintJobs']);
            Route::post('/print-jobs/reprint', [BambooMobilePosApiController::class, 'manualReprint']);
            Route::get('/print-jobs/status', [BambooMobilePosApiController::class, 'printJobsStatus']);

            // Specialized Printer Management (Add/Edit/Delete/Test)
            Route::get('/printers/list', [BambooMobilePosApiController::class, 'printersList']);
            Route::post('/printers/save', [BambooMobilePosApiController::class, 'savePrinter']);
            Route::post('/printers/delete', [BambooMobilePosApiController::class, 'deletePrinter']);
            Route::post('/printers/test', [BambooMobilePosApiController::class, 'testPrinter']);

            Route::get('/staff/list', [BambooMobilePosApiController::class, 'staffList']);
            Route::post('/staff/save', [BambooMobilePosApiController::class, 'saveStaff']);
            Route::post('/staff/toggle-status', [BambooMobilePosApiController::class, 'toggleStaffStatus']);
            Route::post('/staff/unlock-pin', [BambooMobilePosApiController::class, 'unlockStaffPin']);
            Route::post('/staff/shift', [BambooMobilePosApiController::class, 'handleShift']);

            Route::get('/reports/daily', [BambooMobilePosApiController::class, 'dailyReports']);
            Route::post('/settings/save', [BambooMobilePosApiController::class, 'savePosSettings']);
            Route::post('/reservations/action', [BambooMobilePosApiController::class, 'reservationAction']);
            Route::get('/app/check-update', [BambooMobilePosApiController::class, 'checkAppUpdate']);
        });
});

// 6. ITESO Internal POS Mobile / Sunmi Application & APK Portal (Self-contained PIN/Staff Login)
Route::get('/pos-app', [BambooMobilePosApiController::class, 'renderPosMobileApp'])->name('bamboo.pos.mobile.app');
Route::get('/admin/pos-app', [BambooMobilePosApiController::class, 'renderPosMobileApp'])->name('bamboo.admin.pos.mobile.app');

// 7. Android POS APK Direct Download Route
Route::get('/download/bamboo-pos.apk', function () {
    $apkPath = public_path('download/bamboo-pos.apk');
    if (!file_exists($apkPath)) {
        abort(404, 'File cài đặt APK đang được cập nhật, vui lòng thử lại sau giây lát!');
    }
    return response()->download($apkPath, 'bamboo-pos.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->name('bamboo.download.apk');
