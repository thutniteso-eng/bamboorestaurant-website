<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Bamboo\BambooSystemController;
use App\Services\Bamboo\EventDepositService;
use App\Services\Bamboo\OwnerDashboardService;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        DB::purge('sqlite');
        Cache::flush();
        Carbon::setTestNow();
        AdminAuth::logout();

        $this->createTestSchema();
        $this->seedBaseCatalog();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        AdminAuth::logout();
        parent::tearDown();
    }

    protected function createTestSchema(): void
    {
        foreach ([
            'bamboo_print_jobs',
            'bamboo_void_logs',
            'bamboo_expenses',
            'bamboo_reservations',
            'order_menus',
            'orders',
            'bamboo_table_sessions',
            'dining_tables',
            'menu_categories',
            'categories',
            'menus',
            'bamboo_printers',
            'bamboo_zreports',
            'bamboo_customers',
            'bamboo_wifi_networks',
            'bamboo_waitlist',
            'bamboo_service_calls',
            'bamboo_cms_settings',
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
            $table->string('pos_role', 32)->default('waiter');
            $table->tinyInteger('super_user')->default(0);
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
            $table->string('zone_code', 32)->default('indoor');
            $table->string('zone_name', 64)->default('Nhà tre');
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
            $table->string('session_code', 64);
            $table->string('status', 32)->default('open');
            $table->tinyInteger('is_test')->default(0);
            $table->unsignedInteger('guest_count')->default(2);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('payment_method', 32)->nullable();
            $table->string('payment_status', 32)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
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
            $table->unsignedInteger('round_number')->default(1);
            $table->time('order_time')->default('12:00:00');
            $table->date('order_date')->default('2026-12-15');
            $table->decimal('order_total', 15, 4)->default(0);
            $table->integer('status_id')->default(5);
            $table->tinyInteger('is_test')->default(0);
            $table->string('pos_status', 32)->default('completed');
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
            $table->string('item_status', 32)->default('served');
            $table->string('printer_station', 32)->default('kitchen');
            $table->tinyInteger('is_cancelled')->default(0);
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

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('reservation_code', 32)->unique();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 40);
            $table->string('customer_email', 120)->nullable();
            $table->integer('guest_count')->default(2);
            $table->integer('adults')->nullable();
            $table->integer('kids')->default(0);
            $table->date('reservation_date');
            $table->string('reservation_time', 16);
            $table->string('preferred_zone', 32)->default('indoor');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->text('notes')->nullable();
            $table->longText('preorder_json')->nullable();
            $table->string('locale', 10)->default('en');
            $table->string('status', 32)->default('pending');
            $table->tinyInteger('deposit_required')->default(0);
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->string('deposit_status', 20)->default('exempt');
            $table->timestamp('confirmation_email_sent_at')->nullable();
            $table->timestamp('whatsapp_opened_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 32)->default('kitchen');
            $table->string('job_type', 32)->default('kitchen_ticket');
            $table->text('payload')->default('{}');
            $table->string('status', 32)->default('pending');
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station', 32)->default('kitchen');
            $table->tinyInteger('is_enabled')->default(1);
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
            $table->text('payload_json')->nullable();
            $table->tinyInteger('sent_to_telegram')->default(1);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_customers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('phone')->unique();
            $table->decimal('total_spent', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('bamboo_wifi_networks', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('ssid')->default('Bamboo');
            $table->integer('display_order')->default(1);
        });

        Schema::create('bamboo_waitlist', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('status')->default('waiting');
            $table->timestamps();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    protected function seedBaseCatalog(): void
    {
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Owner User',
                'email' => 'owner@bamboo.test',
                'username' => 'owner',
                'api_token' => 'owner-token-123',
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
            ],
            [
                'user_id' => 2,
                'name' => 'Manager Staff',
                'email' => 'mgr@bamboo.test',
                'username' => 'mgr',
                'api_token' => 'mgr-token-456',
                'pos_role' => 'manager',
                'super_user' => 0,
                'status' => 1,
            ],
            [
                'user_id' => 3,
                'name' => 'Waiter Staff',
                'email' => 'waiter@bamboo.test',
                'username' => 'waiter',
                'api_token' => 'waiter-token-789',
                'pos_role' => 'waiter',
                'super_user' => 0,
                'status' => 1,
            ],
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 1, 'name' => 'Bàn A1', 'table_code' => 'A1', 'zone_code' => 'indoor', 'zone_name' => 'Trong nhà'],
            ['id' => 12, 'name' => 'Bàn B2', 'table_code' => 'B2', 'zone_code' => 'beach', 'zone_name' => 'Bãi cát'],
        ]);

        DB::table('categories')->insert([
            ['category_id' => 1, 'name' => 'Seafood', 'name_vi' => 'Hải sản', 'printer_station' => 'kitchen'],
            ['category_id' => 5, 'name' => 'Cocktails & Beer', 'name_vi' => 'Đồ uống', 'printer_station' => 'bar'],
        ]);

        DB::table('menus')->insert([
            ['menu_id' => 18, 'menu_name' => 'Grilled Lobster (500g)', 'menu_name_vi' => 'Tôm Hùm (500g)', 'menu_price' => 950000, 'printer_station' => 'kitchen'],
            ['menu_id' => 20, 'menu_name' => 'Saigon Beer', 'menu_name_vi' => 'Bia Saigon', 'menu_price' => 40000, 'printer_station' => 'bar'],
        ]);

        DB::table('menu_categories')->insert([
            ['menu_id' => 18, 'category_id' => 1],
            ['menu_id' => 20, 'category_id' => 5],
        ]);

        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'deposit_events_json', 'value' => EventDepositService::defaultEventsJson()],
            ['key' => 'telegram_bot_token', 'value' => 'test-bot-token'],
            ['key' => 'telegram_chat_id', 'value' => '123456789'],
        ]);
    }

    public function test_shared_payment_groups_and_read_path_bug_fixes(): void
    {
        // 1. Reproduce AG-P034 2026-12-05 pattern: dailyReports previously missed bamboo_card (1,210,000) & lacked is_test=0
        DB::table('bamboo_table_sessions')->insert([
            ['dining_table_id' => 1, 'session_code' => 'D05-1', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 2, 'total_amount' => 15280000, 'payment_method' => 'cod', 'payment_status' => 'paid', 'opened_at' => '2026-12-05 12:00:00', 'closed_at' => '2026-12-05 14:00:00'],
            ['dining_table_id' => 12, 'session_code' => 'D05-2', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 4, 'total_amount' => 4610000, 'payment_method' => 'card', 'payment_status' => 'paid', 'opened_at' => '2026-12-05 17:00:00', 'closed_at' => '2026-12-05 18:30:00'],
            ['dining_table_id' => 12, 'session_code' => 'D05-3', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 2, 'total_amount' => 1350000, 'payment_method' => 'bank_qr', 'payment_status' => 'paid', 'opened_at' => '2026-12-05 18:00:00', 'closed_at' => '2026-12-05 19:30:00'],
            ['dining_table_id' => 1, 'session_code' => 'D05-4', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 2, 'total_amount' => 1210000, 'payment_method' => 'bamboo_card', 'payment_status' => 'paid', 'opened_at' => '2026-12-05 19:00:00', 'closed_at' => '2026-12-05 20:10:00'],
            ['dining_table_id' => 1, 'session_code' => 'D05-TEST', 'status' => 'closed', 'is_test' => 1, 'guest_count' => 2, 'total_amount' => 999000, 'payment_method' => 'cod', 'payment_status' => 'paid', 'opened_at' => '2026-12-05 20:00:00', 'closed_at' => '2026-12-05 20:30:00'],
        ]);

        // Revenue is owner-only: a manager role without super_user is refused.
        $this->withHeaders(['X-Bamboo-Token' => 'mgr-token-456'])
            ->getJson('/bamboo/api/v1/mobile/reports/daily?date=2026-12-05')
            ->assertStatus(403);

        $res = $this->withHeaders(['X-Bamboo-Token' => 'owner-token-123'])
            ->getJson('/bamboo/api/v1/mobile/reports/daily?date=2026-12-05');

        $res->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'date' => '2026-12-05',
                'summary' => [
                    'total_revenue' => 22450000,
                    'cash_revenue' => 15280000,
                    'vietqr_revenue' => 1350000,
                    'card_revenue' => 5820000,
                    'other_revenue' => 0,
                    'closed_bills_count' => 4,
                ],
            ]);

        // 2. Fix BambooSystemController UTC shift & card/bank_qr/other drops
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 11, 30, 0, 'Asia/Ho_Chi_Minh'));
        DB::table('bamboo_table_sessions')->insert([
            // Yesterday evening 19:30 (MUST NOT leak into today!)
            ['dining_table_id' => 1, 'session_code' => 'YEST-EVE', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 2, 'total_amount' => 8270000, 'payment_method' => 'cod', 'payment_status' => 'paid', 'opened_at' => '2026-12-14 18:00:00', 'closed_at' => '2026-12-14 19:30:00'],
            // Today sessions across cod, card, bank_qr, and unknown 'vnpay' ("other")
            ['dining_table_id' => 1, 'session_code' => 'T-COD', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 2, 'total_amount' => 1000000, 'payment_method' => 'cod', 'payment_status' => 'paid', 'opened_at' => '2026-12-15 09:30:00', 'closed_at' => '2026-12-15 10:15:00'],
            ['dining_table_id' => 12, 'session_code' => 'T-CARD', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 2, 'total_amount' => 1200000, 'payment_method' => 'card', 'payment_status' => 'paid', 'opened_at' => '2026-12-15 10:00:00', 'closed_at' => '2026-12-15 10:45:00'],
            ['dining_table_id' => 12, 'session_code' => 'T-QR', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 2, 'total_amount' => 500000, 'payment_method' => 'bank_qr', 'payment_status' => 'paid', 'opened_at' => '2026-12-15 10:30:00', 'closed_at' => '2026-12-15 11:00:00'],
            ['dining_table_id' => 1, 'session_code' => 'T-OTHER', 'status' => 'closed', 'is_test' => 0, 'guest_count' => 1, 'total_amount' => 300000, 'payment_method' => 'vnpay', 'payment_status' => 'paid', 'opened_at' => '2026-12-15 11:00:00', 'closed_at' => '2026-12-15 11:20:00'],
        ]);

        $sys = app(BambooSystemController::class);
        $zData = $sys->buildZReportData();
        $this->assertEquals(3000000.0, $zData['real_revenue']);
        $this->assertEquals(1000000.0, $zData['cash_revenue']);
        $this->assertEquals(500000.0, $zData['bank_revenue']);
        $this->assertEquals(1200000.0, $zData['card_revenue']);
        $this->assertEquals(300000.0, $zData['other_revenue']);
        $this->assertSame(4, $zData['real_bills_count']);

        $cmsView = $sys->adminCmsDashboard(request());
        $stats = $cmsView->getData()['stats'];
        $this->assertEquals(3000000.0, $stats['today_revenue']);
        $this->assertEquals(1000000.0, $stats['today_cash']);
        $this->assertEquals(500000.0, $stats['today_bank']);
        $this->assertEquals(1200000.0, $stats['today_card']);
        $this->assertEquals(300000.0, $stats['today_other']);
    }

    public function test_today_kpis_same_weekday_comparison_and_test_exclusion(): void
    {
        $now = Carbon::create(2026, 12, 15, 14, 30, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);

        // Today closed real sessions (total = 2,000,000; 2 bills; 4 guests) + 1 test session (ignored) + 1 open table
        $s1 = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1, 'session_code' => 'TD-1', 'status' => 'closed', 'is_test' => 0,
            'guest_count' => 2, 'total_amount' => 600000, 'payment_method' => 'cod', 'payment_status' => 'paid',
            'opened_at' => '2026-12-15 10:00:00', 'closed_at' => '2026-12-15 10:45:00',
        ]);
        $s2 = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 12, 'session_code' => 'TD-2', 'status' => 'closed', 'is_test' => 0,
            'guest_count' => 2, 'total_amount' => 1400000, 'payment_method' => 'card', 'payment_status' => 'paid',
            'opened_at' => '2026-12-15 12:30:00', 'closed_at' => '2026-12-15 13:45:00',
        ]);
        $sTest = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1, 'session_code' => 'TD-TEST', 'status' => 'closed', 'is_test' => 1,
            'guest_count' => 5, 'total_amount' => 9999000, 'payment_method' => 'cod', 'payment_status' => 'paid',
            'opened_at' => '2026-12-15 11:00:00', 'closed_at' => '2026-12-15 11:30:00',
        ]);
        DB::table('bamboo_table_sessions')->insert([
            'dining_table_id' => 12, 'session_code' => 'TD-OPEN', 'status' => 'open', 'is_test' => 0,
            'guest_count' => 3, 'total_amount' => 350000, 'payment_method' => 'cod', 'payment_status' => 'pending',
            'opened_at' => '2026-12-15 13:50:00', 'closed_at' => null,
        ]);

        // Same weekday last week (2026-12-08): 1 session <= 14:30 (1,000,000), 1 session at 20:00 (5,000,000)
        DB::table('bamboo_table_sessions')->insert([
            [
                'dining_table_id' => 1, 'session_code' => 'LW-AM', 'status' => 'closed', 'is_test' => 0,
                'guest_count' => 2, 'total_amount' => 1000000, 'payment_method' => 'cod', 'payment_status' => 'paid',
                'opened_at' => '2026-12-08 11:00:00', 'closed_at' => '2026-12-08 11:45:00',
            ],
            [
                'dining_table_id' => 12, 'session_code' => 'LW-PM', 'status' => 'closed', 'is_test' => 0,
                'guest_count' => 4, 'total_amount' => 5000000, 'payment_method' => 'bank_qr', 'payment_status' => 'paid',
                'opened_at' => '2026-12-08 19:00:00', 'closed_at' => '2026-12-08 20:15:00',
            ],
        ]);

        // Orders & items for top 5 today (real vs cancelled vs test)
        $o1 = DB::table('orders')->insertGetId([
            'dining_table_id' => 12, 'table_session_id' => $s2, 'is_test' => 0,
            'created_at' => '2026-12-15 12:35:00', 'updated_at' => '2026-12-15 12:35:00',
        ]);
        $oTest = DB::table('orders')->insertGetId([
            'dining_table_id' => 1, 'table_session_id' => $sTest, 'is_test' => 1,
            'created_at' => '2026-12-15 11:05:00', 'updated_at' => '2026-12-15 11:05:00',
        ]);
        DB::table('order_menus')->insert([
            ['order_id' => $o1, 'menu_id' => 18, 'name' => 'Tôm Hùm (500g)', 'quantity' => 1, 'price' => 950000, 'subtotal' => 950000, 'is_cancelled' => 0],
            ['order_id' => $o1, 'menu_id' => 20, 'name' => 'Bia Saigon', 'quantity' => 5, 'price' => 40000, 'subtotal' => 200000, 'is_cancelled' => 0],
            ['order_id' => $o1, 'menu_id' => 20, 'name' => 'Bia Saigon', 'quantity' => 10, 'price' => 40000, 'subtotal' => 400000, 'is_cancelled' => 1],
            ['order_id' => $oTest, 'menu_id' => 18, 'name' => 'Test Lobster', 'quantity' => 5, 'price' => 950000, 'subtotal' => 4750000, 'is_cancelled' => 0],
        ]);

        // Expenses & Voids
        DB::table('bamboo_expenses')->insert([
            ['expense_code' => 'EX-1', 'expense_date' => '2026-12-15', 'item_name' => 'Hải sản tươi', 'total_amount' => 400000, 'is_deleted' => 0],
            ['expense_code' => 'EX-2', 'expense_date' => '2026-12-10', 'item_name' => 'Gas bếp', 'total_amount' => 600000, 'is_deleted' => 0],
        ]);
        DB::table('bamboo_void_logs')->insert([
            ['table_session_id' => $s1, 'item_name' => 'Cơm chiên', 'amount_cancelled' => 120000, 'created_at' => '2026-12-15 10:20:00'],
            ['table_session_id' => $s2, 'item_name' => 'Mực nướng', 'amount_cancelled' => 200000, 'created_at' => '2026-12-15 13:00:00'],
            ['table_session_id' => $sTest, 'item_name' => 'Test Void', 'amount_cancelled' => 999000, 'created_at' => '2026-12-15 11:10:00'],
        ]);

        $service = app(OwnerDashboardService::class);
        $data = $service->getTabData('today', $now, false);

        $this->assertTrue($data['ok']);
        $this->assertSame([], $data['alerts']);

        // Same weekday last week up to 14:30 = 1,000,000 (excludes 20:15 5,000,000) -> +100.0%
        $this->assertEquals(2000000.0, $data['cards']['paid_today']['value']);
        $this->assertEquals(1000000.0, $data['cards']['paid_today']['last_week_value']);
        $this->assertSame(100.0, $data['cards']['paid_today']['delta_pct']);

        $this->assertSame(1, $data['cards']['open_tables']['count']);
        $this->assertEquals(350000.0, $data['cards']['open_tables']['provisional_revenue']);
        $this->assertSame(4, $data['cards']['guests_today']['count']);
        $this->assertEquals(1000000.0, $data['cards']['avg_per_bill']['value']);
        $this->assertEquals(500000.0, $data['cards']['avg_per_guest']['value']);

        // Net cashflow (Thu - Chi): today 2,000,000 - 400,000 = 1,600,000; month (2,000,000 + 6,000,000) - 1,000,000 = 7,000,000
        $this->assertEquals(1600000.0, $data['cards']['net_cashflow']['today_net']);
        $this->assertEquals(7000000.0, $data['cards']['net_cashflow']['month_net']);

        // Voids today excludes test void
        $this->assertSame(2, $data['cards']['voids_today']['count']);
        $this->assertEquals(320000.0, $data['cards']['voids_today']['amount']);

        // Hourly hour 20 carries full last-week bar (5,000,000) while today is 0
        $h20 = collect($data['hourly_revenue'])->firstWhere('hour', 20);
        $this->assertEquals(0.0, $h20['today']);
        $this->assertEquals(5000000.0, $h20['last_week']);

        // Area mix: Bãi cát = 1,400,000 (70%), Nhà tre = 600,000 (30%)
        $beach = collect($data['area_mix'])->firstWhere('key', 'beach');
        $this->assertEquals(70.0, $beach['pct']);

        // Top items excludes cancelled & test
        $this->assertCount(2, $data['top_items']);
        $this->assertSame('Tôm Hùm (500g)', $data['top_items'][0]['name']);
        $this->assertSame('food', $data['top_items'][0]['type']);
        $this->assertSame(1, $data['top_items'][0]['qty']);
        $this->assertSame('drink', $data['top_items'][1]['type']);
        $this->assertSame(5, $data['top_items'][1]['qty']);
    }

    public function test_alerts_each_on_and_off(): void
    {
        $now = Carbon::create(2026, 12, 15, 16, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);
        $service = app(OwnerDashboardService::class);

        // Baseline: healthy -> alerts off
        $this->assertSame([], $service->buildAlerts($now));

        // 1. Print delay ON (pending 4 min old)
        DB::table('bamboo_print_jobs')->insert([
            'status' => 'pending',
            'created_at' => '2026-12-15 15:56:00',
            'updated_at' => '2026-12-15 15:56:00',
        ]);
        // 2. Open table > 150 min ON (165 min -> 2 giờ 45 phút, 450.000 đ) + test session > 150 min ignored
        DB::table('bamboo_table_sessions')->insert([
            ['dining_table_id' => 12, 'session_code' => 'LONG-1', 'status' => 'open', 'is_test' => 0, 'total_amount' => 450000, 'payment_status' => 'pending', 'opened_at' => '2026-12-15 13:15:00'],
            ['dining_table_id' => 1, 'session_code' => 'LONG-TEST', 'status' => 'open', 'is_test' => 1, 'total_amount' => 999000, 'payment_status' => 'pending', 'opened_at' => '2026-12-15 10:00:00'],
        ]);
        // 3 & 4. Pending booking > 2 h ago (#RES-LATE) AND a separate tonight pending (< 2 h, #RES-NIGHT) (+ test ignored)
        DB::table('bamboo_reservations')->insert([
            [
                'reservation_code' => 'RES-LATE', 'customer_name' => 'Anna', 'customer_phone' => '0901112222',
                'customer_email' => 'anna@guest.de', 'guest_count' => 2, 'reservation_date' => '2026-12-15',
                'reservation_time' => '19:00', 'status' => 'pending', 'created_at' => '2026-12-15 13:00:00',
            ],
            [
                'reservation_code' => 'RES-NIGHT', 'customer_name' => 'Minh', 'customer_phone' => '0901114444',
                'customer_email' => 'minh@guest.vn', 'guest_count' => 4, 'reservation_date' => '2026-12-15',
                'reservation_time' => '19:30', 'status' => 'pending', 'created_at' => '2026-12-15 15:10:00',
            ],
            [
                'reservation_code' => 'RES-TEST', 'customer_name' => 'TEST CLAUDE', 'customer_phone' => '0901113333',
                'customer_email' => 'thutniteso@gmail.com', 'guest_count' => 2, 'reservation_date' => '2026-12-15',
                'reservation_time' => '20:00', 'status' => 'pending', 'created_at' => '2026-12-15 12:00:00',
            ],
        ]);

        $alerts = $service->buildAlerts($now);
        $types = array_column($alerts, 'type');

        $this->assertContains('print_delay', $types);
        $this->assertContains('open_table_too_long', $types);
        $this->assertContains('booking_not_confirmed', $types);
        $this->assertContains('tonight_not_confirmed', $types);

        $printAlert = collect($alerts)->firstWhere('type', 'print_delay');
        $this->assertSame('red', $printAlert['severity']);
        $this->assertStringContainsString('Máy in chưa nhận phiếu 4 phút', $printAlert['message']);

        $tableAlert = collect($alerts)->firstWhere('type', 'open_table_too_long');
        $this->assertStringContainsString('Bàn B2 (2 giờ 45 phút · 450.000 đ)', $tableAlert['message']);
        $this->assertStringNotContainsString('Bàn A1', $tableAlert['message']);

        // R2 de-duplication: #RES-LATE is only in booking_not_confirmed, NOT duplicated in tonight_not_confirmed
        $bookAlert = collect($alerts)->firstWhere('type', 'booking_not_confirmed');
        $this->assertStringContainsString('#RES-LATE', $bookAlert['message']);
        $this->assertStringContainsString('tối nay 19:00', $bookAlert['message']);
        $this->assertStringNotContainsString('#RES-NIGHT', $bookAlert['message']);
        $this->assertStringNotContainsString('#RES-TEST', $bookAlert['message']);

        $tonightAlert = collect($alerts)->firstWhere('type', 'tonight_not_confirmed');
        $this->assertStringContainsString('#RES-NIGHT', $tonightAlert['message']);
        $this->assertStringNotContainsString('#RES-LATE', $tonightAlert['message']);
    }

    public function test_bookings_tab_grouping_festive_preorder_and_test_exclusion(): void
    {
        $now = Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);

        DB::table('bamboo_reservations')->insert([
            [
                'reservation_code' => 'BB-FEST1',
                'customer_name' => 'Lukas Weber',
                'customer_phone' => '+49 170 1234567',
                'customer_email' => 'lukas@guest.de',
                'guest_count' => 3,
                'adults' => 2,
                'kids' => 1,
                'reservation_date' => '2026-12-24',
                'reservation_time' => '18:30',
                'preferred_zone' => 'beach',
                'assigned_table_id' => 12,
                'status' => 'confirmed',
                'deposit_required' => 1,
                'deposit_amount' => 1000000,
                'deposit_status' => 'pending',
                'preorder_json' => json_encode([
                    'items' => [['id' => 18, 'name_vi' => 'Tôm Hùm (500g)', 'qty' => 1, 'unit_price' => 950000]],
                    'decor' => ['enabled' => true, 'price' => 490000],
                    'total' => 1440000,
                ]),
                'confirmation_email_sent_at' => '2026-12-20 09:30:00',
                'whatsapp_opened_at' => '2026-12-20 09:35:00',
                'created_at' => '2026-12-20 09:00:00',
            ],
            [
                'reservation_code' => 'BB-REG1',
                'customer_name' => 'Minh Trần',
                'customer_phone' => '0901234567',
                'customer_email' => 'minh@guest.vn',
                'guest_count' => 2,
                'adults' => 2,
                'kids' => 0,
                'reservation_date' => '2026-12-20',
                'reservation_time' => '19:00',
                'preferred_zone' => 'indoor',
                'assigned_table_id' => null,
                'status' => 'pending',
                'deposit_required' => 0,
                'deposit_amount' => 0,
                'deposit_status' => 'exempt',
                'preorder_json' => null,
                'confirmation_email_sent_at' => null,
                'whatsapp_opened_at' => null,
                'created_at' => '2026-12-20 08:30:00',
            ],
            [
                'reservation_code' => 'BB-TEST9',
                'customer_name' => 'TEST CLAUDE',
                'customer_phone' => '0000999888',
                'customer_email' => 'thutniteso@gmail.com',
                'guest_count' => 4,
                'adults' => 4,
                'kids' => 0,
                'reservation_date' => '2026-12-24',
                'reservation_time' => '19:00',
                'preferred_zone' => 'beach',
                'assigned_table_id' => null,
                'status' => 'pending',
                'deposit_required' => 1,
                'deposit_amount' => 2000000,
                'deposit_status' => 'pending',
                'preorder_json' => null,
                'confirmation_email_sent_at' => null,
                'whatsapp_opened_at' => null,
                'created_at' => '2026-12-20 09:00:00',
            ],
        ]);

        $res = app(OwnerDashboardService::class)->getTabData('bookings', $now, false);

        $this->assertTrue($res['ok']);
        $this->assertSame(2, $res['summary']['total_bookings']);
        $this->assertSame(1, $res['summary']['pending_bookings']);

        // Festive evening 2026-12-24 excludes BB-TEST9
        $this->assertCount(1, $res['festive_evenings']);
        $fest = $res['festive_evenings'][0];
        $this->assertSame('2026-12-24', $fest['date']);
        $this->assertSame(3, $fest['total_guests']);
        $this->assertSame(2, $fest['adults']);
        $this->assertSame(1, $fest['kids']);
        $this->assertSame(1, $fest['preorder_count']);
        $this->assertEquals(1440000.0, $fest['preorder_total']);

        $festDay = collect($res['days'])->firstWhere('date', '2026-12-24');
        $bFest = $festDay['bookings'][0];
        $this->assertSame('Lukas', $bFest['first_name']);
        $this->assertTrue($bFest['is_festive']);
        $this->assertTrue($bFest['has_preorder']);
        $this->assertTrue($bFest['has_decor']);
        $this->assertSame('https://wa.me/491701234567', $bFest['whatsapp_url']);
        $this->assertSame('2026-12-20 09:30:00', $bFest['confirmation_email_sent_at']);
    }

    public function test_access_control_super_user_200_vs_non_super_user_403_and_query_budget(): void
    {
        // 1. Unauthenticated JSON & browser requests -> 403
        $this->getJson('/admin/bamboo/dashboard-data?tab=today')->assertStatus(403);
        $this->get('/admin/bamboo/dashboard-data?tab=today')->assertStatus(403);

        // 2. Token auth ONLY (even owner's api_token, without admin-password session) -> 403
        $this->withHeaders(['X-Bamboo-Token' => 'owner-token-123'])
            ->getJson('/admin/bamboo/dashboard-data?tab=today')
            ->assertStatus(403);

        // 3. Logged-in admin user with super_user = 0 -> 403
        $nonSuper = new User();
        $nonSuper->user_id = 2;
        $nonSuper->name = 'Manager Staff';
        $nonSuper->username = 'mgr';
        $nonSuper->super_user = 0;
        $nonSuper->status = 1;
        AdminAuth::login($nonSuper);

        $this->getJson('/admin/bamboo/dashboard-data?tab=today')->assertStatus(403);
        AdminAuth::logout();

        // 4. Logged-in admin user with super_user = 1 -> 200 & <= 10 SQL queries per tab
        $superUser = new User();
        $superUser->user_id = 1;
        $superUser->name = 'Owner User';
        $superUser->username = 'owner';
        $superUser->super_user = 1;
        $superUser->status = 1;
        AdminAuth::login($superUser);

        Cache::flush();
        DB::enableQueryLog();
        $rToday = $this->getJson('/admin/bamboo/dashboard-data?tab=today&fresh=1');
        $todayQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $rToday->assertStatus(200)->assertJson(['ok' => true, 'tab' => 'today']);
        $this->assertLessThanOrEqual(10, $todayQueries, "today tab executed {$todayQueries} queries (limit 10)");

        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $rBookings = $this->getJson('/admin/bamboo/dashboard-data?tab=bookings&fresh=1');
        $bookingsQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $rBookings->assertStatus(200)->assertJson(['ok' => true, 'tab' => 'bookings']);
        $this->assertLessThanOrEqual(10, $bookingsQueries, "bookings tab executed {$bookingsQueries} queries (limit 10)");

        // 5. /admin/bamboo HTML renders Phase 2 UI only for super_user=1, fallback for super_user=0
        $this->get('/admin/bamboo')->assertStatus(200)
            ->assertSee('Bảng điều hành Bamboo')
            ->assertSee('/admin/bamboo/dashboard-data')
            ->assertSee('Món')
            ->assertSee('· bản 2')
            ->assertSee('ownerPrinterStatusCard');

        // 6. R7 /admin/bamboo/reservations renders data-reservation-code + filter handler
        $this->get('/admin/bamboo/reservations?code=BB-123')->assertStatus(200)
            ->assertSee('filterReservationsByCode')
            ->assertSee('resCodeFilterBanner');

        AdminAuth::login($nonSuper);
        $this->get('/admin/bamboo')->assertStatus(200)
            ->assertSee('yêu cầu quyền Chủ quán')
            ->assertDontSee('id="tabOwnerToday"', false);
    }

    public function test_r3_stuck_sessions_excluded_red_alert_r1_printer_and_r2_max3_cap(): void
    {
        $now = Carbon::create(2026, 12, 15, 23, 15, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);
        $service = app(OwnerDashboardService::class);

        // Stuck prior-day open session (opened 18/11 -> must be EXCLUDED from open_tables & daily summary!)
        // Same-day >12h open session (opened 09:30 -> >12h before 23:15 -> ALSO stuck!)
        // Active open session today (opened 22:00 -> counts!)
        DB::table('bamboo_table_sessions')->insert([
            [
                'dining_table_id' => 1, 'session_code' => 'STUCK-OLD', 'status' => 'open', 'is_test' => 0,
                'total_amount' => 5000000, 'payment_status' => 'pending', 'opened_at' => '2026-11-18 19:00:00',
            ],
            [
                'dining_table_id' => 12, 'session_code' => 'STUCK-12H', 'status' => 'open', 'is_test' => 0,
                'total_amount' => 1200000, 'payment_status' => 'pending', 'opened_at' => '2026-12-15 09:30:00',
            ],
            [
                'dining_table_id' => 12, 'session_code' => 'ACT-1', 'status' => 'open', 'is_test' => 0,
                'total_amount' => 600000, 'payment_status' => 'pending', 'opened_at' => '2026-12-15 22:00:00',
            ],
        ]);

        // Healthy print jobs today -> R1 green summary with max delay in seconds
        DB::table('bamboo_print_jobs')->insert([
            ['status' => 'completed', 'created_at' => '2026-12-15 19:00:00', 'printed_at' => '2026-12-15 19:00:03'],
            ['status' => 'completed', 'created_at' => '2026-12-15 19:05:00', 'printed_at' => '2026-12-15 19:05:09'],
        ]);

        // 5 overdue pending reservations -> max 3 shown + "+2 đơn khác", and NONE duplicated in tonight_not_confirmed
        for ($i = 1; $i <= 5; $i++) {
            DB::table('bamboo_reservations')->insert([
                'reservation_code' => "OVER-{$i}",
                'customer_name' => "Guest {$i}",
                'customer_phone' => "090200000{$i}",
                'guest_count' => 2,
                'reservation_date' => '2026-12-15',
                'reservation_time' => '23:30',
                'status' => 'pending',
                'created_at' => '2026-12-15 19:00:00',
            ]);
        }

        $todayData = $service->buildTodayTab($now);

        // R3 exclusion: only ACT-1 counts (1 table, 600,000 đ)
        $this->assertSame(1, $todayData['cards']['open_tables']['count']);
        $this->assertEquals(600000.0, $todayData['cards']['open_tables']['provisional_revenue']);
        $this->assertSame('so với T3 trước', $todayData['comparison_short']);

        // R1 printer healthy
        $this->assertTrue($todayData['printer_status']['ok']);
        $this->assertSame('Máy in bình thường · 2 phiếu hôm nay, chậm nhất 9 giây', $todayData['printer_status']['label']);

        // Alerts: red stuck_sessions + amber booking_not_confirmed capping at 3 (+2 đơn khác), no tonight duplicate, no open_table_too_long!
        $alerts = collect($todayData['alerts']);
        $this->assertNull($alerts->firstWhere('type', 'open_table_too_long'));
        $this->assertNull($alerts->firstWhere('type', 'tonight_not_confirmed'));

        $stuckAlert = $alerts->firstWhere('type', 'stuck_sessions');
        $this->assertNotNull($stuckAlert);
        $this->assertSame('red', $stuckAlert['severity']);
        $this->assertStringContainsString('2 bàn treo từ ngày trước', $stuckAlert['title']);
        $this->assertStringContainsString('A1 từ 18/11', $stuckAlert['title']);
        $this->assertStringContainsString('đóng hoặc huỷ trong POS', $stuckAlert['title']);

        $bookAlert = $alerts->firstWhere('type', 'booking_not_confirmed');
        $this->assertNotNull($bookAlert);
        $this->assertStringContainsString('+2 đơn khác', $bookAlert['detail']);
        $this->assertStringContainsString('chờ 4 giờ 15 phút', $bookAlert['detail']);

        // 23:15 summary respects active count = 1 ("Còn 1 bàn đang mở")
        $summary = $service->buildDailySummary($now);
        $this->assertStringContainsString('Tính đến 23:15 · Còn 1 bàn đang mở', $summary['message']);
    }

    public function test_owner_daily_summary_artisan_dry_run(): void
    {
        Http::fake();
        $now = Carbon::create(2026, 12, 15, 23, 15, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);

        $sessId = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1, 'session_code' => 'NIGHT-1', 'status' => 'closed', 'is_test' => 0,
            'guest_count' => 3, 'total_amount' => 1500000, 'payment_method' => 'bamboo_card', 'payment_status' => 'paid',
            'opened_at' => '2026-12-15 19:00:00', 'closed_at' => '2026-12-15 20:30:00',
        ]);
        DB::table('bamboo_table_sessions')->insert([
            'dining_table_id' => 12, 'session_code' => 'NIGHT-OPEN', 'status' => 'open', 'is_test' => 0,
            'guest_count' => 2, 'total_amount' => 450000, 'payment_method' => 'cod', 'payment_status' => 'pending',
            'opened_at' => '2026-12-15 22:00:00', 'closed_at' => null,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'dining_table_id' => 1, 'table_session_id' => $sessId, 'is_test' => 0,
            'created_at' => '2026-12-15 19:05:00', 'updated_at' => '2026-12-15 19:05:00',
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $orderId, 'menu_id' => 18, 'name' => 'Tôm Hùm (500g)', 'quantity' => 1, 'price' => 950000, 'subtotal' => 950000, 'is_cancelled' => 0,
        ]);
        DB::table('bamboo_print_jobs')->insert([
            ['status' => 'completed', 'created_at' => '2026-12-15 19:05:00', 'printed_at' => '2026-12-15 19:05:03'],
            ['status' => 'completed', 'created_at' => '2026-12-15 19:10:00', 'printed_at' => '2026-12-15 19:11:00'],
        ]);
        DB::table('bamboo_reservations')->insert([
            ['reservation_code' => 'TM-1', 'customer_name' => 'Lan', 'customer_phone' => '0901111111', 'guest_count' => 4, 'reservation_date' => '2026-12-16', 'reservation_time' => '18:00', 'status' => 'pending'],
            ['reservation_code' => 'TM-2', 'customer_name' => 'John', 'customer_phone' => '0902222222', 'guest_count' => 2, 'reservation_date' => '2026-12-16', 'reservation_time' => '19:00', 'status' => 'confirmed'],
            ['reservation_code' => 'TM-TEST', 'customer_name' => 'TEST USER', 'customer_phone' => '0903333333', 'guest_count' => 2, 'reservation_date' => '2026-12-16', 'reservation_time' => '20:00', 'status' => 'pending'],
        ]);

        $exitCode = Artisan::call('bamboo:owner-daily-summary', ['--dry-run' => true]);
        $out = Artisan::output();

        $this->assertSame(0, $exitCode);
        Http::assertNothingSent();
        $this->assertStringContainsString('Tính đến 23:15 · Còn 1 bàn đang mở', $out);
        $this->assertStringContainsString('1.500.000 đ', $out);
        $this->assertStringContainsString('Thẻ 1.500.000 đ', $out);
        $this->assertStringContainsString('Tôm Hùm (500g)', $out);
        $this->assertStringContainsString('1/2 phiếu', $out);
        $this->assertStringContainsString('2 đơn · 6 khách · 1 đơn chưa xác nhận', $out);
    }
}
