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
                            'href' => url('/admin/bamboo-cms'),
                            'title' => 'Bảng Điều Khiển & CMS',
                        ],
                        'bamboo_cms_website' => [
                            'priority' => 2,
                            'class' => 'bamboo_cms_website',
                            'href' => url('/admin/bamboo-cms?tab=cms'),
                            'title' => 'Quản Trị Website (CMS)',
                        ],
                        'bamboo_cms_menu' => [
                            'priority' => 3,
                            'class' => 'bamboo_cms_menu',
                            'href' => url('/admin/bamboo-cms?tab=menu'),
                            'title' => 'Thực Đơn & Chi Tiết Món',
                        ],
                        'bamboo_cms_reservations' => [
                            'priority' => 4,
                            'class' => 'bamboo_cms_reservations',
                            'href' => url('/admin/bamboo-cms?tab=reservations'),
                            'title' => 'Đặt Bàn Giữ Chỗ (Email)',
                        ],
                        'bamboo_cms_printers' => [
                            'priority' => 5,
                            'class' => 'bamboo_cms_printers',
                            'href' => url('/admin/bamboo-cms?tab=printers'),
                            'title' => 'Quản Lý Máy In (Bếp/Bar)',
                        ],
                        'bamboo_pos_app' => [
                            'priority' => 6,
                            'class' => 'bamboo_pos_app',
                            'href' => url('/pos'),
                            'title' => 'Máy POS 50 Bàn (KiotViet)',
                        ],
                        'bamboo_kds_app' => [
                            'priority' => 7,
                            'class' => 'bamboo_kds_app',
                            'href' => url('/pos/kds'),
                            'title' => 'Màn Hình Bếp & Bar (KDS)',
                        ],
                        'bamboo_qr_studio' => [
                            'priority' => 8,
                            'class' => 'bamboo_qr_studio',
                            'href' => url('/qr-tables'),
                            'title' => 'In & Bảo Mật 50 Mã QR Bàn',
                        ],
                        'bamboo_daily_expenses' => [
                            'priority' => 9,
                            'class' => 'bamboo_daily_expenses',
                            'href' => url('/admin/expenses-voice'),
                            'title' => '🎙️ Nhật Ký Chi Phí Giọng Nói',
                        ],
                        'bamboo_best_selling' => [
                            'priority' => 10,
                            'class' => 'bamboo_best_selling',
                            'href' => url('/admin/best-selling'),
                            'title' => '🔥 Thống Kê Món Bán Chạy',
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
