<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bamboo\AdminSalesService;
use App\Services\Bamboo\BambooBestSellingService;
use App\Services\Bamboo\BambooPrintService;
use App\Services\Bamboo\OwnerDashboardService;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminSalesRedesignTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('mail.default', 'log');
        DB::purge('sqlite');
        Cache::flush();
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 14, 30, 0, 'Asia/Ho_Chi_Minh'));
        AdminAuth::logout();

        $this->createSchema();
        $this->seedFixtures();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        AdminAuth::logout();
        parent::tearDown();
    }

    private function createSchema(): void
    {
        foreach ([
            'bamboo_payment_corrections',
            'bamboo_print_jobs',
            'bamboo_void_logs',
            'bamboo_expenses',
            'bamboo_expense_categories',
            'bamboo_zreports',
            'bamboo_printers',
            'order_menus',
            'orders',
            'bamboo_table_sessions',
            'dining_tables',
            'menu_categories',
            'categories',
            'menus',
            'bamboo_cms_settings',
            'bamboo_reservations',
            'bamboo_service_calls',
            'bamboo_waitlist',
            'bamboo_customers',
            'bamboo_wifi_networks',
            'admin_users',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('api_token', 120)->nullable();
            $table->string('pos_role', 32)->default('manager');
            $table->tinyInteger('super_user')->default(1);
            $table->tinyInteger('status')->default(1);
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_area_id')->default(1);
            $table->string('name');
            $table->string('table_code', 32)->nullable();
            $table->string('zone_code', 32)->default('beach');
            $table->string('zone_name', 64)->default('Bãi Cát');
            $table->string('current_status', 32)->default('available');
            $table->integer('min_capacity')->default(2);
            $table->integer('max_capacity')->default(4);
            $table->integer('priority')->default(1);
            $table->tinyInteger('is_enabled')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('session_code', 64)->unique();
            $table->string('status', 32)->default('open');
            $table->tinyInteger('is_test')->default(0);
            $table->unsignedInteger('guest_count')->default(2);
            $table->unsignedInteger('total_rounds')->default(1);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('deposit_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('payment_method', 32)->nullable();
            $table->string('payment_status', 32)->default('pending');
            $table->decimal('cash_received', 15, 2)->nullable();
            $table->decimal('change_due', 15, 2)->nullable();
            $table->string('bill_lang', 10)->nullable();
            $table->text('split_data')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cleaning_started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->unsignedInteger('table_session_id')->nullable();
            $table->string('first_name')->default('Guest');
            $table->string('last_name')->default('');
            $table->string('email')->default('');
            $table->string('telephone')->default('');
            $table->integer('location_id')->default(1);
            $table->text('cart')->default('[]');
            $table->integer('total_items')->default(0);
            $table->string('payment')->default('cod');
            $table->string('order_type')->default('dine_in');
            $table->string('order_source', 32)->default('pos');
            $table->string('staff_name', 120)->nullable();
            $table->unsignedInteger('round_number')->default(1);
            $table->time('order_time')->default('12:00:00');
            $table->date('order_date')->default('2026-12-17');
            $table->decimal('order_total', 15, 4)->default(0);
            $table->integer('status_id')->default(1);
            $table->tinyInteger('is_test')->default(0);
            $table->string('pos_status', 32)->default('confirmed');
            $table->string('ip_address', 40)->default('127.0.0.1');
            $table->string('user_agent')->default('PHPUnit');
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->decimal('menu_price', 15, 4)->default(0);
            $table->tinyInteger('menu_status')->default(1);
            $table->tinyInteger('is_sold_out')->default(0);
            $table->string('image_url')->nullable();
            $table->string('printer_station', 32)->nullable();
            $table->integer('menu_priority')->default(1);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name');
            $table->string('name_vi')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->string('printer_station', 32)->default('kitchen');
            $table->integer('priority')->default(1);
            $table->timestamps();
        });

        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->unsignedInteger('menu_id');
            $table->unsignedInteger('category_id');
        });

        Schema::create('order_menus', function (Blueprint $table): void {
            $table->increments('order_menu_id');
            $table->unsignedInteger('order_id');
            $table->unsignedInteger('menu_id')->default(0);
            $table->string('name');
            $table->integer('quantity')->default(1);
            $table->decimal('price', 15, 4)->default(0);
            $table->decimal('subtotal', 15, 4)->default(0);
            $table->text('comment')->nullable();
            $table->tinyInteger('is_custom')->default(0);
            $table->string('item_status', 32)->default('served');
            $table->string('printer_station', 32)->default('kitchen');
            $table->tinyInteger('is_cancelled')->default(0);
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by', 100)->nullable();
        });

        Schema::create('bamboo_expense_categories', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name', 120);
            $table->tinyInteger('is_active')->default(1);
        });

        Schema::create('bamboo_expenses', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('expense_code', 40)->unique();
            $table->date('expense_date');
            $table->unsignedInteger('category_id')->default(1);
            $table->string('item_name', 180);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->tinyInteger('is_deleted')->default(0);
            $table->timestamps();
        });

        Schema::create('bamboo_void_logs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('table_name', 50)->nullable();
            $table->unsignedInteger('menu_id')->nullable();
            $table->string('item_name', 200);
            $table->integer('qty_cancelled')->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('amount_cancelled', 15, 2)->default(0);
            $table->string('printer_station', 50)->default('kitchen');
            $table->string('cancel_reason', 255)->nullable();
            $table->string('cancelled_by', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station', 32)->default('cashier');
            $table->string('connection_type', 32)->default('usb');
            $table->string('ip_address', 64)->nullable();
            $table->integer('port')->nullable();
            $table->string('paper_width', 16)->default('80mm');
            $table->integer('copies')->default(1);
            $table->string('font_family', 32)->nullable();
            $table->string('font_size', 32)->nullable();
            $table->text('footer_note')->nullable();
            $table->tinyInteger('is_default')->default(1);
            $table->tinyInteger('is_enabled')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 32)->default('cashier');
            $table->string('job_type', 32)->default('customer_receipt');
            $table->string('paper_width', 16)->default('80mm');
            $table->string('connection_type', 32)->default('usb');
            $table->string('printer_target', 120)->nullable();
            $table->unsignedInteger('printer_id')->nullable();
            $table->string('printer_name', 120)->nullable();
            $table->integer('copies')->default(1);
            $table->text('payload')->default('{}');
            $table->string('status', 32)->default('pending');
            $table->integer('attempts')->default(0);
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_zreports', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('report_date');
            $table->decimal('real_revenue', 15, 2)->default(0);
            $table->decimal('test_revenue', 15, 2)->default(0);
            $table->integer('real_bills_count')->default(0);
            $table->integer('test_bills_count')->default(0);
            $table->decimal('cash_amount', 15, 2)->default(0);
            $table->decimal('bank_amount', 15, 2)->default(0);
            $table->decimal('card_amount', 15, 2)->default(0);
            $table->longText('payload_json')->nullable();
            $table->tinyInteger('sent_to_telegram')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_payment_corrections', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('session_id');
            $table->string('from_method', 32);
            $table->string('to_method', 32);
            $table->unsignedInteger('admin_user_id');
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('status', 32)->default('pending');
            $table->timestamps();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('status', 32)->default('pending');
            $table->timestamps();
        });

        Schema::create('bamboo_waitlist', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('status', 32)->default('waiting');
            $table->timestamps();
        });

        Schema::create('bamboo_customers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_wifi_networks', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('ssid')->nullable();
            $table->timestamps();
        });
    }

    private function seedFixtures(): void
    {
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Owner Admin',
                'email' => 'owner@bamboorestaurant.vn',
                'username' => 'owner',
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
            ],
            [
                'user_id' => 2,
                'name' => 'Waiter Staff',
                'email' => 'waiter@bamboorestaurant.vn',
                'username' => 'waiter',
                'pos_role' => 'waiter',
                'super_user' => 0,
                'status' => 1,
            ],
        ]);

        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'bank_short_name', 'value' => 'ICB', 'group' => 'payment'],
            ['key' => 'bank_account', 'value' => '106877259008', 'group' => 'payment'],
            ['key' => 'bank_account_name', 'value' => 'BAMBOO RESTAURANT', 'group' => 'payment'],
        ]);

        DB::table('bamboo_printers')->insert([
            'id' => 1,
            'name' => 'Thu ngân 80mm',
            'station' => 'cashier',
            'connection_type' => 'usb',
            'paper_width' => '80mm',
            'copies' => 1,
            'is_default' => 1,
            'is_enabled' => 1,
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 1, 'name' => 'Bàn C1', 'table_code' => 'c1', 'zone_code' => 'beach', 'zone_name' => 'Bãi biển', 'is_enabled' => 1],
            ['id' => 2, 'name' => 'Bàn A2', 'table_code' => 'a2', 'zone_code' => 'indoor', 'zone_name' => 'Nhà tre', 'is_enabled' => 1],
        ]);

        DB::table('categories')->insert([
            ['category_id' => 1, 'name' => 'Seafood', 'name_vi' => 'Hải sản', 'status' => 1, 'printer_station' => 'kitchen', 'priority' => 1],
            ['category_id' => 2, 'name' => 'Drinks', 'name_vi' => 'Đồ uống', 'status' => 1, 'printer_station' => 'bar', 'priority' => 2],
            ['category_id' => 3, 'name' => 'Beach Services', 'name_vi' => 'Dịch vụ bãi biển', 'status' => 1, 'printer_station' => 'service', 'priority' => 9],
        ]);

        DB::table('menus')->insert([
            ['menu_id' => 11, 'menu_name' => 'Grilled Lobster', 'menu_name_vi' => 'Tôm Hùm Nướng Phô Mai', 'menu_price' => 950000, 'menu_status' => 1, 'printer_station' => 'kitchen'],
            ['menu_id' => 12, 'menu_name' => 'Tiger Beer', 'menu_name_vi' => 'Bia Tiger Lon', 'menu_price' => 45000, 'menu_status' => 1, 'printer_station' => 'bar'],
            ['menu_id' => 13, 'menu_name' => 'Sunbed Rental', 'menu_name_vi' => 'Thuê Ghế & Dù Bãi Biển', 'menu_price' => 150000, 'menu_status' => 1, 'printer_station' => 'service'],
            ['menu_id' => 14, 'menu_name' => 'Boiled Clams', 'menu_name_vi' => 'Nghêu Hấp Sả', 'menu_price' => 160000, 'menu_status' => 1, 'printer_station' => 'kitchen'],
            ['menu_id' => 21, 'menu_name' => 'Coconut Juice', 'menu_name_vi' => 'Nước Dừa Tươi', 'menu_price' => 55000, 'menu_status' => 1, 'printer_station' => 'bar'],
            ['menu_id' => 22, 'menu_name' => 'Pineapple Juice', 'menu_name_vi' => 'Nước Ép Dứa', 'menu_price' => 60000, 'menu_status' => 1, 'printer_station' => 'bar'],
            ['menu_id' => 23, 'menu_name' => 'Watermelon Juice', 'menu_name_vi' => 'Nước Ép Dưa Hấu', 'menu_price' => 60000, 'menu_status' => 1, 'printer_station' => 'bar'],
            ['menu_id' => 24, 'menu_name' => 'Lime Soda', 'menu_name_vi' => 'Soda Chanh Đường', 'menu_price' => 45000, 'menu_status' => 1, 'printer_station' => 'bar'],
            ['menu_id' => 25, 'menu_name' => 'Black Coffee', 'menu_name_vi' => 'Cà Phê Đen Đá', 'menu_price' => 40000, 'menu_status' => 1, 'printer_station' => 'bar'],
            ['menu_id' => 26, 'menu_name' => 'Passion Fruit Juice', 'menu_name_vi' => 'Nước Chanh Dây', 'menu_price' => 55000, 'menu_status' => 1, 'printer_station' => 'bar'],
            ['menu_id' => 27, 'menu_name' => 'Mineral Water', 'menu_name_vi' => 'Nước Suối Lạnh', 'menu_price' => 25000, 'menu_status' => 1, 'printer_station' => 'bar'],
        ]);

        DB::table('menu_categories')->insert([
            ['menu_id' => 11, 'category_id' => 1],
            ['menu_id' => 12, 'category_id' => 2],
            ['menu_id' => 13, 'category_id' => 3],
            ['menu_id' => 14, 'category_id' => 1],
            ['menu_id' => 21, 'category_id' => 2],
            ['menu_id' => 22, 'category_id' => 2],
            ['menu_id' => 23, 'category_id' => 2],
            ['menu_id' => 24, 'category_id' => 2],
            ['menu_id' => 25, 'category_id' => 2],
            ['menu_id' => 26, 'category_id' => 2],
            ['menu_id' => 27, 'category_id' => 2],
        ]);

        // Closed sessions across today (2026-12-17), earlier this month (2026-12-05), and same-period Nov (2026-11-10)
        // Plus one test session (is_test=1) that MUST be excluded from real revenue & best-selling.
        DB::table('bamboo_table_sessions')->insert([
            [
                'id' => 1,
                'dining_table_id' => 1,
                'session_code' => 'BILL-TODAY-CASH',
                'status' => 'closed',
                'is_test' => 0,
                'guest_count' => 4,
                'subtotal' => 950000,
                'discount_amount' => 0,
                'total_amount' => 950000,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'bill_lang' => 'vi',
                'opened_at' => '2026-12-17 11:00:00',
                'closed_at' => '2026-12-17 12:15:00',
                'created_at' => '2026-12-17 11:00:00',
            ],
            [
                'id' => 2,
                'dining_table_id' => 2,
                'session_code' => 'BILL-TODAY-CARD',
                'status' => 'closed',
                'is_test' => 0,
                'guest_count' => 2,
                'subtotal' => 240000,
                'discount_amount' => 0,
                'total_amount' => 240000,
                'payment_method' => 'card',
                'payment_status' => 'paid',
                'bill_lang' => 'en',
                'opened_at' => '2026-12-17 12:10:00',
                'closed_at' => '2026-12-17 13:20:00',
                'created_at' => '2026-12-17 12:10:00',
            ],
            [
                'id' => 3,
                'dining_table_id' => 1,
                'session_code' => 'BILL-DEC05-QR',
                'status' => 'closed',
                'is_test' => 0,
                'guest_count' => 3,
                'subtotal' => 320000,
                'discount_amount' => 0,
                'total_amount' => 320000,
                'payment_method' => 'bank_qr',
                'payment_status' => 'paid',
                'bill_lang' => 'vi',
                'opened_at' => '2026-12-05 18:00:00',
                'closed_at' => '2026-12-05 19:30:00',
                'created_at' => '2026-12-05 18:00:00',
            ],
            [
                'id' => 4,
                'dining_table_id' => 2,
                'session_code' => 'BILL-NOV10-CASH',
                'status' => 'closed',
                'is_test' => 0,
                'guest_count' => 2,
                'subtotal' => 500000,
                'discount_amount' => 0,
                'total_amount' => 500000,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'bill_lang' => 'vi',
                'opened_at' => '2026-11-10 18:00:00',
                'closed_at' => '2026-11-10 19:00:00',
                'created_at' => '2026-11-10 18:00:00',
            ],
            [
                'id' => 5,
                'dining_table_id' => 1,
                'session_code' => 'BILL-TODAY-TEST',
                'status' => 'closed',
                'is_test' => 1,
                'guest_count' => 1,
                'subtotal' => 999000,
                'discount_amount' => 0,
                'total_amount' => 999000,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'bill_lang' => 'vi',
                'opened_at' => '2026-12-17 09:00:00',
                'closed_at' => '2026-12-17 09:15:00',
                'created_at' => '2026-12-17 09:00:00',
            ],
            [
                'id' => 6,
                'dining_table_id' => 2,
                'session_code' => 'BILL-TODAY-OPEN',
                'status' => 'open',
                'is_test' => 0,
                'guest_count' => 2,
                'subtotal' => 160000,
                'discount_amount' => 0,
                'total_amount' => 160000,
                'payment_method' => null,
                'payment_status' => 'pending',
                'bill_lang' => 'vi',
                'opened_at' => '2026-12-17 14:00:00',
                'closed_at' => null,
                'created_at' => '2026-12-17 14:00:00',
            ],
        ]);

        DB::table('orders')->insert([
            ['order_id' => 1, 'dining_table_id' => 1, 'table_session_id' => 1, 'payment' => 'cash', 'order_date' => '2026-12-17', 'order_time' => '11:05:00', 'order_total' => 950000, 'is_test' => 0, 'created_at' => '2026-12-17 11:05:00'],
            ['order_id' => 2, 'dining_table_id' => 2, 'table_session_id' => 2, 'payment' => 'card', 'order_date' => '2026-12-17', 'order_time' => '12:15:00', 'order_total' => 240000, 'is_test' => 0, 'created_at' => '2026-12-17 12:15:00'],
            ['order_id' => 3, 'dining_table_id' => 1, 'table_session_id' => 3, 'payment' => 'bank_qr', 'order_date' => '2026-12-05', 'order_time' => '18:05:00', 'order_total' => 320000, 'is_test' => 0, 'created_at' => '2026-12-05 18:05:00'],
            ['order_id' => 4, 'dining_table_id' => 2, 'table_session_id' => 4, 'payment' => 'cash', 'order_date' => '2026-11-10', 'order_time' => '18:05:00', 'order_total' => 500000, 'is_test' => 0, 'created_at' => '2026-11-10 18:05:00'],
            ['order_id' => 5, 'dining_table_id' => 1, 'table_session_id' => 5, 'payment' => 'cash', 'order_date' => '2026-12-17', 'order_time' => '09:05:00', 'order_total' => 999000, 'is_test' => 1, 'created_at' => '2026-12-17 09:05:00'],
        ]);

        DB::table('order_menus')->insert([
            ['order_menu_id' => 1, 'order_id' => 1, 'menu_id' => 11, 'name' => 'Tôm Hùm Nướng Phô Mai', 'quantity' => 1, 'price' => 950000, 'subtotal' => 950000, 'printer_station' => 'kitchen', 'is_cancelled' => 0],
            ['order_menu_id' => 2, 'order_id' => 2, 'menu_id' => 12, 'name' => 'Bia Tiger Lon', 'quantity' => 2, 'price' => 45000, 'subtotal' => 90000, 'printer_station' => 'bar', 'is_cancelled' => 0],
            ['order_menu_id' => 3, 'order_id' => 2, 'menu_id' => 13, 'name' => 'Thuê Ghế & Dù Bãi Biển', 'quantity' => 1, 'price' => 150000, 'subtotal' => 150000, 'printer_station' => 'service', 'is_cancelled' => 0],
            // Cancelled item must be ignored in best-selling
            ['order_menu_id' => 4, 'order_id' => 2, 'menu_id' => 14, 'name' => 'Nghêu Hấp Sả', 'quantity' => 3, 'price' => 160000, 'subtotal' => 480000, 'printer_station' => 'kitchen', 'is_cancelled' => 1],
            ['order_menu_id' => 5, 'order_id' => 3, 'menu_id' => 14, 'name' => 'Nghêu Hấp Sả', 'quantity' => 2, 'price' => 160000, 'subtotal' => 320000, 'printer_station' => 'kitchen', 'is_cancelled' => 0],
            ['order_menu_id' => 6, 'order_id' => 4, 'menu_id' => 11, 'name' => 'Tôm Hùm Nướng Phô Mai', 'quantity' => 1, 'price' => 500000, 'subtotal' => 500000, 'printer_station' => 'kitchen', 'is_cancelled' => 0],
            // Test order item must be ignored in best-selling
            ['order_menu_id' => 7, 'order_id' => 5, 'menu_id' => 12, 'name' => 'Bia Tiger Lon', 'quantity' => 20, 'price' => 45000, 'subtotal' => 900000, 'printer_station' => 'bar', 'is_cancelled' => 0],
        ]);

        DB::table('bamboo_void_logs')->insert([
            [
                'id' => 1,
                'order_id' => 2,
                'table_session_id' => 2,
                'dining_table_id' => 2,
                'table_name' => 'Bàn A2',
                'menu_id' => 14,
                'item_name' => 'Nghêu Hấp Sả',
                'qty_cancelled' => 3,
                'unit_price' => 160000,
                'amount_cancelled' => 480000,
                'cancel_reason' => 'Khách đổi món',
                'cancelled_by' => 'Thu ngân',
                'created_at' => '2026-12-17 12:30:00',
            ],
        ]);

        DB::table('bamboo_expense_categories')->insert([
            'id' => 1,
            'name' => 'Hải sản tươi',
            'is_active' => 1,
        ]);

        DB::table('bamboo_expenses')->insert([
            'id' => 1,
            'expense_code' => 'EXP-1217-01',
            'expense_date' => '2026-12-17',
            'category_id' => 1,
            'item_name' => 'Mua tôm hùm',
            'total_amount' => 350000,
            'is_deleted' => 0,
        ]);
    }

    private function loginOwner(): void
    {
        $user = User::find(1);
        $this->assertNotNull($user);
        AdminAuth::login($user);
    }

    private function loginWaiter(): void
    {
        $user = User::find(2);
        $this->assertNotNull($user);
        AdminAuth::login($user);
    }

    public function test_overview_matches_owner_dashboard_truth_and_handles_cash_default_note(): void
    {
        $this->loginOwner();
        $ownerSvc = app(OwnerDashboardService::class);
        $salesSvc = app(AdminSalesService::class);

        // Today parity: closed real = 950,000 + 240,000 = 1,190,000 (excludes test 999,000 & open 160,000)
        $ownerToday = $ownerSvc->buildTodayTab(Carbon::create(2026, 12, 17, 14, 30, 0, 'Asia/Ho_Chi_Minh'));
        $salesTodayRes = $this->getJson('/bamboo/api/sales/overview?preset=today')->assertStatus(200)->json();
        $todayPayMap = collect($salesTodayRes['payment_mix'])->keyBy('key');

        $this->assertTrue($salesTodayRes['ok']);
        $this->assertSame((float) $ownerToday['cards']['paid_today']['value'], (float) $salesTodayRes['cards']['paid']['value']);
        $this->assertSame((int) $ownerToday['cards']['paid_today']['bills_count'], (int) $salesTodayRes['cards']['bills']['count']);
        $todayOwnerPay = collect($ownerToday['payment_mix'] ?? [])->keyBy('key');
        $this->assertSame((float) ($todayOwnerPay['cash']['amount'] ?? 0), (float) ($todayPayMap['cash']['amount'] ?? 0));
        $this->assertSame((float) ($todayOwnerPay['card']['amount'] ?? 0), (float) ($todayPayMap['card']['amount'] ?? 0));
        $this->assertSame((float) ($todayOwnerPay['bank_qr']['amount'] ?? 0), (float) ($todayPayMap['bank_qr']['amount'] ?? 0));
        $this->assertFalse($salesTodayRes['period']['show_cash_default_note']);
        $this->assertSame(1190000.0, (float) $salesTodayRes['cards']['paid']['value']);
        $this->assertSame(2, (int) $salesTodayRes['cards']['bills']['count']);

        // R2: Single-day overview switches chart to hourly revenue (09..23)
        $this->assertTrue((bool) $salesTodayRes['is_single_day']);
        $this->assertCount(15, $salesTodayRes['hourly_bars']);
        $hBars = collect($salesTodayRes['hourly_bars'])->keyBy('hour');
        $this->assertSame(950000.0, (float) ($hBars[12]['revenue'] ?? 0));
        $this->assertSame(240000.0, (float) ($hBars[13]['revenue'] ?? 0));
        $this->assertSame(12, (int) ($salesTodayRes['highest_hour']['hour'] ?? 0));

        // Month parity: 1..17/12 = 1,190,000 + 320,000 = 1,510,000; Nov 1..17 = 500,000 => delta +202.0%
        $ownerMonth = $ownerSvc->getRealClosedRevenueBetween('2026-12-01', '2026-12-17');
        $salesMonthRes = $this->getJson('/bamboo/api/sales/overview?preset=this_month')->assertStatus(200)->json();
        $this->assertFalse((bool) $salesMonthRes['is_single_day']);

        $this->assertSame((float) $ownerMonth, (float) $salesMonthRes['cards']['paid']['value']);
        $this->assertSame(3, (int) $salesMonthRes['cards']['bills']['count']);
        $this->assertTrue($salesMonthRes['period']['show_cash_default_note']);
        $this->assertSame(1510000.0, (float) $salesMonthRes['cards']['paid']['value']);
        $this->assertSame(500000.0, (float) $salesMonthRes['cards']['paid']['prev_value']);
        $this->assertEquals(202.0, $salesMonthRes['cards']['paid']['delta_pct']);
        $this->assertNotEmpty($salesMonthRes['daily_bars']);

        // Ensure service parity helper matches too
        $direct = $salesSvc->getOverview('this_month');
        $this->assertSame(1510000.0, (float) $direct['cards']['paid']['value']);
    }

    public function test_payment_correction_updates_bill_reports_and_logs_audit(): void
    {
        $this->loginOwner();

        // Correct session #1 (BILL-TODAY-CASH: 950,000 cash -> bank_qr)
        $res = $this->postJson('/bamboo/api/sales/bills/1/payment-method', [
            'to_method' => 'bank_qr',
            'reason' => 'Khách quét VietQR sau khi bấm nhầm tiền mặt',
        ]);
        $res->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertDatabaseHas('bamboo_payment_corrections', [
            'session_id' => 1,
            'from_method' => 'cash',
            'to_method' => 'bank_qr',
            'admin_user_id' => 1,
        ]);
        $this->assertDatabaseHas('bamboo_table_sessions', [
            'id' => 1,
            'payment_method' => 'bank_qr',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_id' => 1,
            'payment' => 'bank_qr',
        ]);

        // Overview today must immediately show cash=0, bank_qr=950,000, card=240,000
        $ov = $this->getJson('/bamboo/api/sales/overview?preset=today')->assertStatus(200)->json();
        $ovPay = collect($ov['payment_mix'])->keyBy('key');
        $this->assertSame(0.0, (float) ($ovPay['cash']['amount'] ?? 0));
        $this->assertSame(950000.0, (float) ($ovPay['bank_qr']['amount'] ?? 0));
        $this->assertSame(240000.0, (float) ($ovPay['card']['amount'] ?? 0));

        // Bills filter by bank_qr shows session #1
        $bills = $this->getJson('/bamboo/api/sales/bills?preset=today&payment=bank_qr')->assertStatus(200)->json();
        $this->assertCount(1, $bills['bills']);
        $this->assertSame('BILL-TODAY-CASH', $bills['bills'][0]['session_code']);

        // Reprint & Toggle-test & Void permission checks
        $reprint = $this->postJson('/bamboo/api/sales/bills/1/reprint', ['lang' => 'en'])->assertStatus(200)->json();
        $this->assertTrue($reprint['ok']);
        $this->assertStringNotContainsString('token=', (string) $reprint['preview_url']);
        $this->assertDatabaseHas('bamboo_print_jobs', [
            'order_id' => 1,
            'job_type' => 'customer_receipt',
            'paper_width' => '80mm',
        ]);

        // Toggle-test marks real bill as test and excludes from real revenue
        $this->postJson('/bamboo/api/sales/bills/2/toggle-test')->assertStatus(200)->assertJson(['ok' => true, 'is_test' => true]);
        $ovAfterToggle = $this->getJson('/bamboo/api/sales/overview?preset=today')->assertStatus(200)->json();
        $this->assertSame(950000.0, (float) $ovAfterToggle['cards']['paid']['value']);

        // Waiter cannot void bill (403); Owner can void with reason -> logs bamboo_void_logs
        $this->loginWaiter();
        $this->postJson('/bamboo/api/sales/bills/2/void', ['reason' => 'Test'])->assertStatus(403);

        $this->loginOwner();
        $this->postJson('/bamboo/api/sales/bills/2/void', ['reason' => 'Nhập nhầm đơn thử'])->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseHas('bamboo_table_sessions', ['id' => 2, 'status' => 'cancelled', 'is_test' => 1]);
        $this->assertDatabaseHas('bamboo_void_logs', ['table_session_id' => 2, 'cancel_reason' => 'Nhập nhầm đơn thử']);
    }

    public function test_zreport_close_saves_row_and_queues_80mm_print_without_telegram(): void
    {
        Http::fake();
        $this->loginOwner();

        $res = $this->postJson('/bamboo/api/sales/zreport/close')->assertStatus(200)->json();
        $this->assertTrue($res['ok']);
        $this->assertNotEmpty($res['zreport_id']);
        $this->assertNotEmpty($res['print_job_id']);

        $this->assertDatabaseHas('bamboo_zreports', [
            'id' => $res['zreport_id'],
            'report_date' => '2026-12-17',
            'real_bills_count' => 2,
            'sent_to_telegram' => 0,
        ]);

        $this->assertDatabaseHas('bamboo_print_jobs', [
            'id' => $res['print_job_id'],
            'job_type' => 'z_report',
            'paper_width' => '80mm',
        ]);

        // Verify ESC/POS builder handles is_zreport payload cleanly
        $job = DB::table('bamboo_print_jobs')->where('id', $res['print_job_id'])->first();
        $payload = json_decode((string) $job->payload, true);
        $esc = app(BambooPrintService::class)->buildEscPosBinary(is_array($payload) ? $payload : [], '80mm');
        $this->assertStringContainsString('Z-REPORT', $esc);

        // No outbound HTTP / Telegram calls made
        Http::assertNothingSent();
    }

    public function test_best_selling_separates_sections_excludes_voided_and_returns_history_200(): void
    {
        // Service check + auth check
        $this->getJson('/bamboo/api/reports/best-selling/history?menu_id=11')->assertStatus(403);

        $this->loginOwner();
        $svc = app(BambooBestSellingService::class);
        $best = $svc->getBestSellingReport(['preset' => 'this_month', 'sort' => 'qty']);

        $foodNames = array_column($best['food_section']['items'], 'dish_name');
        $drinkNames = array_column($best['drink_section']['items'], 'dish_name');
        $serviceNames = array_column($best['service_section']['items'], 'dish_name');

        // Service item must be isolated into service_section (never inside food_section or drink_section)
        $this->assertContains('Tôm Hùm Nướng Phô Mai', $foodNames);
        $this->assertContains('Nghêu Hấp Sả', $foodNames);
        $this->assertContains('Bia Tiger Lon', $drinkNames);
        $this->assertContains('Thuê Ghế & Dù Bãi Biển', $serviceNames);
        $this->assertNotContains('Thuê Ghế & Dù Bãi Biển', $foodNames);
        $this->assertNotContains('Thuê Ghế & Dù Bãi Biển', $drinkNames);

        // Voided item quantity (3 on order 2) and test item quantity (20 on order 5) must NOT be counted
        $clams = collect($best['food_section']['items'])->firstWhere('menu_id', 14);
        $beer = collect($best['drink_section']['items'])->firstWhere('menu_id', 12);
        $this->assertSame(2, (int) $clams['total_qty']);
        $this->assertSame(2, (int) $beer['total_qty']);

        // R1: "Ít bán" rules:
        // - Groups with <= 6 active items (food has 2, service has 1) hide the box ([]).
        // - Groups with > 6 active items (drink has 8 active: 1 sold + 7 zero-sale) show up to 5 lowest-selling active items NOT in top list (all 0-sale here).
        $this->assertSame([], $best['food_section']['less_sold']);
        $this->assertSame([], $best['service_section']['less_sold']);
        $drinkLess = $best['drink_section']['less_sold'];
        $this->assertCount(5, $drinkLess);
        $drinkLessIds = array_column($drinkLess, 'menu_id');
        $this->assertNotContains(12, $drinkLessIds);
        foreach ($drinkLess as $ls) {
            $this->assertSame(0, (int) $ls['total_qty']);
        }

        // History API works with session auth (200) and includes by_date + by_hour
        $hist = $this->getJson('/bamboo/api/reports/best-selling/history?menu_id=11&period=month')
            ->assertStatus(200)
            ->json();
        $this->assertTrue($hist['ok']);
        $this->assertNotEmpty($hist['by_date']);
        $this->assertArrayHasKey('by_hour', $hist);
        $this->assertCount(15, $hist['by_hour']); // hours 09..23

        // Export Excel responds 200 without token=
        $exp = $this->get('/bamboo/api/sales/export?preset=today&tab=tongquan');
        $exp->assertStatus(200);
        $this->assertStringContainsString('BAMBOO', $exp->getContent());
    }

    public function test_redirects_sidebar_merge_and_clean_html_without_date_input_or_token(): void
    {
        $this->loginOwner();

        $this->get('/admin/bamboo/revenue')->assertRedirect('/admin/bamboo/sales?tab=tongquan');
        $this->get('/admin/bamboo/best-selling')->assertRedirect('/admin/bamboo/sales?tab=monban');
        $this->get('/admin/best-selling')->assertRedirect('/admin/bamboo/sales?tab=monban');
        $this->get('/admin/bamboo/revenue?v=old')->assertStatus(200);

        $salesRes = $this->get('/admin/bamboo/sales');
        $salesRes->assertStatus(200);
        $html = $salesRes->getContent();

        $this->assertStringContainsString('2. Bán Hàng', $html);
        $this->assertStringContainsString('4. Chi Phí &amp; Kho', $html);
        $this->assertStringContainsString('.sls-page {', $html);
        $this->assertStringContainsString('function slsSwitchTab(', $html);
        $this->assertStringContainsString('Doanh thu theo giờ', $html);
        $this->assertStringContainsString("{c:'vi', l:'VI'}", $html);
        $this->assertStringNotContainsString('🇻🇳', $html);
        $this->assertStringNotContainsString('🇬🇧', $html);
        $this->assertStringNotContainsString('2. Doanh Thu &amp; Hóa Đơn', $html);
        $this->assertStringNotContainsString('3. Món Ăn &amp; Đồ Uống Bán Chạy', $html);
        $this->assertStringNotContainsString('<input type="date"', $html);
        $this->assertStringNotContainsString("'Authorization': 'Bearer", $html);
        $this->assertStringNotContainsString('Authorization: Bearer', $html);
        $this->assertStringNotContainsString('/bamboo/api/sales/export?token=', $html);
        $this->assertStringNotContainsString('bambooApiHeaders', $html);
    }
}
