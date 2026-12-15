<?php

namespace App\Providers;

use App\Http\Controllers\Bamboo\BambooSystemController;
use Igniter\Admin\Classes\MainMenuItem;
use Igniter\Admin\Classes\Navigation;
use Igniter\Admin\Facades\AdminMenu;
use Igniter\Main\Events\ThemeGetActiveEvent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if (!class_exists(\App\Http\Controllers\Bamboo\BambooManagementModulesController::class) && is_file(app_path('Http/Controllers/Bamboo/BambooManagementModulesController.php'))) {
            require_once app_path('Http/Controllers/Bamboo/BambooManagementModulesController.php');
        }
        if (!class_exists(\App\Http\Controllers\Bamboo\BambooAdminScreensController::class) && is_file(app_path('Http/Controllers/Bamboo/BambooAdminScreensController.php'))) {
            require_once app_path('Http/Controllers/Bamboo/BambooAdminScreensController.php');
        }
        if (!class_exists(\App\Services\Bamboo\OwnerDashboardService::class) && is_file(app_path('Services/Bamboo/OwnerDashboardService.php'))) {
            require_once app_path('Services/Bamboo/OwnerDashboardService.php');
        }
        if (!class_exists(\App\Http\Controllers\Bamboo\OwnerDashboardController::class) && is_file(app_path('Http/Controllers/Bamboo/OwnerDashboardController.php'))) {
            require_once app_path('Http/Controllers/Bamboo/OwnerDashboardController.php');
        }
        if (!class_exists(\App\Console\Commands\OwnerDailySummaryCommand::class) && is_file(app_path('Console/Commands/OwnerDailySummaryCommand.php'))) {
            require_once app_path('Console/Commands/OwnerDailySummaryCommand.php');
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Event::listen(ThemeGetActiveEvent::class, fn() => 'bamboo-phuquoc');

        View::composer('bamboo.storefront', function ($view) {
            if (!$view->offsetExists('categories')) {
                $data = app(BambooSystemController::class)->getStorefrontData('public');
                $view->with($data);
            }
        });

        // Register Bamboo CMS & POS Navigation directly inside TastyIgniter Admin (/admin)
        AdminMenu::registerCallback(function (Navigation $manager) {
            $manager->registerMainItems([
                MainMenuItem::link('bamboo_cms_top')
                    ->icon('fa-sliders')
                    ->priority(5)
                    ->attributes([
                        'class' => 'nav-link front-end fw-bold text-warning',
                        'title' => 'Bamboo CMS & Quản Trị',
                        'href' => url('/admin/bamboo-cms'),
                    ]),
                MainMenuItem::link('bamboo_pos_top')
                    ->icon('fa-cash-register')
                    ->priority(6)
                    ->attributes([
                        'class' => 'nav-link front-end fw-bold text-info',
                        'title' => 'Mở POS 50 Bàn',
                        'href' => url('/pos'),
                        'target' => '_blank',
                    ]),
            ]);

            $manager->registerNavItems([
                'bamboo_system' => [
                    'priority' => 1,
                    'class' => 'bamboo_system',
                    'icon' => 'fa-utensils',
                    'title' => '🏮 Bamboo CMS & POS',
                    'child' => [
                        'bamboo_cms_overview' => [
                            'priority' => 1,
                            'class' => 'bamboo_cms_overview',
                            'href' => url('/admin/bamboo'),
                            'title' => '1. Tổng Quan Hôm Nay',
                        ],
                        'bamboo_cms_revenue' => [
                            'priority' => 2,
                            'class' => 'bamboo_cms_revenue',
                            'href' => url('/admin/bamboo/revenue'),
                            'title' => '2. Doanh Thu & Hóa Đơn',
                        ],
                        'bamboo_best_selling' => [
                            'priority' => 3,
                            'class' => 'bamboo_best_selling',
                            'href' => url('/admin/bamboo/best-selling'),
                            'title' => '3. 🔥 Món Ăn & Đồ Uống Bán Chạy',
                        ],
                        'bamboo_daily_expenses' => [
                            'priority' => 4,
                            'class' => 'bamboo_daily_expenses',
                            'href' => url('/admin/bamboo/expenses/voice'),
                            'title' => '4. 🎙️ Nhập Chi Phí Giọng Nói',
                        ],
                        'bamboo_expenses_reports' => [
                            'priority' => 5,
                            'class' => 'bamboo_expenses_reports',
                            'href' => url('/admin/bamboo/expenses/reports'),
                            'title' => '5. 📊 Báo Cáo Chi Phí Ngày/Tháng',
                        ],
                        'bamboo_cms_menu' => [
                            'priority' => 6,
                            'class' => 'bamboo_cms_menu',
                            'href' => url('/admin/bamboo/menu'),
                            'title' => '7. Thực Đơn & Chi Tiết Món',
                        ],
                        'bamboo_cms_reservations' => [
                            'priority' => 7,
                            'class' => 'bamboo_cms_reservations',
                            'href' => url('/admin/bamboo/reservations'),
                            'title' => '8. Đặt Bàn & Email Khách',
                        ],
                        'bamboo_cms_website' => [
                            'priority' => 8,
                            'class' => 'bamboo_cms_website',
                            'href' => url('/admin/bamboo/website-cms'),
                            'title' => '11. Nội Dung Website (7 Ngôn Ngữ)',
                        ],
                        'bamboo_cms_printers' => [
                            'priority' => 9,
                            'class' => 'bamboo_cms_printers',
                            'href' => url('/admin/bamboo/printers'),
                            'title' => '14. Quản Lý Máy In (Bếp/Bar)',
                        ],
                        'bamboo_pos_app' => [
                            'priority' => 10,
                            'class' => 'bamboo_pos_app',
                            'href' => url('/pos'),
                            'title' => 'Máy POS Thu Ngân',
                        ],
                        'bamboo_kds_app' => [
                            'priority' => 11,
                            'class' => 'bamboo_kds_app',
                            'href' => url('/pos/kds'),
                            'title' => 'Màn Hình Bếp & Bar (KDS)',
                        ],
                    ],
                ],
            ]);
        });

        $this->app->booted(function () {
            Route::middleware('web')->get('/', [BambooSystemController::class, 'publicHome'])->name('bamboo.home.override');
        });
    }
}
