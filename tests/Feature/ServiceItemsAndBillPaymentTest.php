<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Bamboo\BambooSystemController;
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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ServiceItemsAndBillPaymentTest extends TestCase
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
            'bamboo_service_calls',
            'bamboo_waitlist',
            'bamboo_customers',
            'bamboo_wifi_networks',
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
            $table->string('session_code', 64);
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
            $table->unsignedInteger('round_number')->default(1);
            $table->time('order_time')->default('12:00:00');
            $table->date('order_date')->default('2026-12-15');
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
            $table->string('preferred_zone', 32)->default('beach');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->text('notes')->nullable();
            $table->longText('preorder_json')->nullable();
            $table->string('locale', 10)->default('en');
            $table->string('status', 32)->default('confirmed');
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
            $table->string('job_type', 32)->default('station_ticket');
            $table->string('paper_width', 16)->default('80mm');
            $table->string('connection_type', 32)->default('lan');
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

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station', 32)->default('kitchen');
            $table->string('connection_type', 32)->default('lan');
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

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('status', 32)->default('pending');
            $table->timestamp('resolved_at')->nullable();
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
            $table->timestamps();
        });
    }

    protected function seedBaseCatalog(): void
    {
        DB::table('admin_users')->insert([
            'user_id' => 1,
            'name' => 'Owner Admin',
            'email' => 'owner@bamboorestaurant.vn',
            'username' => 'admin',
            'pos_role' => 'manager',
            'super_user' => 1,
            'status' => 1,
        ]);

        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'bank_short_name', 'value' => 'ICB', 'group' => 'payment'],
            ['key' => 'bank_account', 'value' => '106877259008', 'group' => 'payment'],
            ['key' => 'bank_holder', 'value' => 'TA NGOC THU', 'group' => 'payment'],
        ]);

        DB::table('dining_tables')->insert([
            'id' => 1,
            'name' => 'Bàn C1',
            'table_code' => 'C1',
            'zone_code' => 'beach',
            'zone_name' => 'Bãi Cát',
            'current_status' => 'occupied',
        ]);

        DB::table('categories')->insert([
            ['category_id' => 1, 'name' => 'Grilled Seafood', 'name_vi' => 'Hải Sản Nướng', 'printer_station' => 'kitchen', 'status' => 1],
            ['category_id' => 2, 'name' => 'Cocktails', 'name_vi' => 'Đồ Uống', 'printer_station' => 'bar', 'status' => 1],
            ['category_id' => 3, 'name' => 'Beach Services', 'name_vi' => 'Dịch vụ bãi biển', 'printer_station' => 'none', 'status' => 1],
        ]);

        // Menu 18: Grilled Lobster (real menu_id 18)
        // Menu 83: Beach Umbrella (menu has legacy printer_station='kitchen' but category 3 has printer_station='none')
        // Menu 89: Coconut with Rum (real menu_id 89, bar)
        DB::table('menus')->insert([
            ['menu_id' => 18, 'menu_name' => 'Lobster (Depend On Price)', 'menu_name_vi' => 'Tôm Hùm / Lobster', 'menu_price' => 950000, 'printer_station' => 'kitchen', 'menu_status' => 1],
            ['menu_id' => 83, 'menu_name' => 'Beach Sunbed & Umbrella', 'menu_name_vi' => 'Thuê Ghế & Dù Bãi Biển', 'menu_price' => 100000, 'printer_station' => 'kitchen', 'menu_status' => 1],
            ['menu_id' => 89, 'menu_name' => 'Coconut with Rum', 'menu_name_vi' => 'Coconut with Rum', 'menu_price' => 120000, 'printer_station' => 'bar', 'menu_status' => 1],
        ]);

        DB::table('menu_categories')->insert([
            ['menu_id' => 18, 'category_id' => 1],
            ['menu_id' => 83, 'category_id' => 3],
            ['menu_id' => 89, 'category_id' => 2],
        ]);
    }

    protected function actingAsManager(): void
    {
        $user = new User();
        $user->user_id = 1;
        $user->name = 'Owner Admin';
        $user->super_user = 1;
        $user->exists = true;
        AdminAuth::login($user);
    }

    public function test_resolve_printer_station_prioritizes_category_none_over_legacy_menu_kitchen(): void
    {
        // Legacy menu row still says 'kitchen', but category says 'none' -> must resolve to 'none'
        $menu = (object) ['printer_station' => 'kitchen'];
        $cat = (object) ['printer_station' => 'none'];
        $this->assertSame('none', BambooPrintService::resolvePrinterStation($menu, $cat));
        $this->assertTrue(BambooPrintService::isNonPrintableStation('none'));
        $this->assertTrue(BambooPrintService::isNonPrintableStation('service'));
        $this->assertTrue(BambooPrintService::isNonPrintableStation('no_print'));
        $this->assertFalse(BambooPrintService::isNonPrintableStation('kitchen'));

        // Order item snapshot wins if explicitly set
        $item = (object) ['printer_station' => 'bar'];
        $this->assertSame('bar', BambooPrintService::resolvePrinterStation($menu, (object) ['printer_station' => 'kitchen'], $item));

        // Normal food item in kitchen category
        $this->assertSame('kitchen', BambooPrintService::resolvePrinterStation((object) ['printer_station' => null], (object) ['printer_station' => 'kitchen']));
    }

    public function test_service_items_never_queue_station_or_void_print_jobs_and_log_voids(): void
    {
        $this->actingAsManager();
        $printService = app(BambooPrintService::class);

        // 1. routeOrderPrintJobs skips service ('none') item, queues kitchen ticket only for food
        $jobs = $printService->routeOrderPrintJobs(
            orderId: 501,
            diningTableId: 1,
            tableLabel: 'Bàn C1',
            zoneName: 'Bãi Cát',
            roundNumber: 1,
            items: [
                ['menu_id' => 83, 'name_vi' => 'Thuê Ghế & Dù Bãi Biển', 'qty' => 2, 'price' => 100000, 'subtotal' => 200000, 'printer_station' => 'none'],
            ]
        );
        $this->assertSame([], $jobs);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->count());

        // 2. add_custom_item with station='none' inserts order_menu & updates total, creates 0 print jobs
        $sessionId = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1,
            'session_code' => 'SS-SVC-01',
            'status' => 'open',
            'guest_count' => 2,
            'subtotal' => 200000,
            'total_amount' => 200000,
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'dining_table_id' => 1,
            'table_session_id' => $sessionId,
            'order_date' => '2026-12-15',
            'order_time' => '12:00:00',
            'order_total' => 200000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $svcLineId = DB::table('order_menus')->insertGetId([
            'order_id' => $orderId,
            'menu_id' => 83,
            'name' => 'Thuê Ghế & Dù Bãi Biển',
            'quantity' => 2,
            'price' => 100000,
            'subtotal' => 200000,
            'printer_station' => 'kitchen', // Simulate stale snapshot; category 3 has 'none' -> must STILL not void-print!
        ]);

        $customRes = $this->postJson('/bamboo/api/pos/action', [
            'action' => 'add_custom_item',
            'table_id' => 1,
            'name' => 'Khăn tắm thêm 1.2kg',
            'price' => 50000,
            'qty' => 1,
            'station' => 'none',
        ]);
        $customRes->assertOk()->assertJson(['ok' => true, 'station' => 'none', 'print_job_id' => null]);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->count());

        // 3. cancel_item on service item writes bamboo_void_logs AND queues 0 void print jobs
        $cancelRes = $this->postJson('/bamboo/api/pos/action', [
            'action' => 'cancel_item',
            'table_id' => 1,
            'order_menu_id' => $svcLineId,
            'qty' => 1,
            'reason' => 'Khách trả ghế sớm',
        ]);
        $cancelRes->assertOk()->assertJson(['ok' => true, 'void_job_id' => null]);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->count());
        $this->assertSame(1, DB::table('bamboo_void_logs')->count());
    }

    public function test_dashboard_and_alert_logic_separates_services_and_skips_service_tables_over_150m(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 16, 0, 0, 'Asia/Ho_Chi_Minh'));

        // Session 1 (closed today): food + service + drink
        $closedSess = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1,
            'session_code' => 'SS-DAY-01',
            'status' => 'closed',
            'subtotal' => 1170000,
            'total_amount' => 1170000,
            'payment_method' => 'cod',
            'opened_at' => '2026-12-15 11:00:00',
            'closed_at' => '2026-12-15 12:30:00',
            'created_at' => '2026-12-15 11:00:00',
            'updated_at' => '2026-12-15 12:30:00',
        ]);
        $closedOrd = DB::table('orders')->insertGetId([
            'dining_table_id' => 1,
            'table_session_id' => $closedSess,
            'order_date' => '2026-12-15',
            'order_time' => '11:05:00',
            'order_total' => 1170000,
            'status_id' => 5,
            'created_at' => '2026-12-15 11:05:00',
            'updated_at' => '2026-12-15 12:30:00',
        ]);
        DB::table('order_menus')->insert([
            ['order_id' => $closedOrd, 'menu_id' => 18, 'name' => 'Tôm Hùm / Lobster', 'quantity' => 1, 'price' => 950000, 'subtotal' => 950000, 'printer_station' => 'kitchen'],
            ['order_id' => $closedOrd, 'menu_id' => 83, 'name' => 'Thuê Ghế & Dù Bãi Biển', 'quantity' => 1, 'price' => 100000, 'subtotal' => 100000, 'printer_station' => 'none'],
            ['order_id' => $closedOrd, 'menu_id' => 89, 'name' => 'Coconut with Rum', 'quantity' => 1, 'price' => 120000, 'subtotal' => 120000, 'printer_station' => 'bar'],
        ]);

        // Session 2 (open 185 minutes) on table 1 WITH service item -> must NOT fire >150m alert!
        $svcOpenSess = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1,
            'session_code' => 'SS-SVC-OPEN',
            'status' => 'open',
            'total_amount' => 100000,
            'opened_at' => '2026-12-15 12:55:00',
            'created_at' => '2026-12-15 12:55:00',
            'updated_at' => '2026-12-15 12:55:00',
        ]);
        $svcOpenOrd = DB::table('orders')->insertGetId([
            'dining_table_id' => 1,
            'table_session_id' => $svcOpenSess,
            'order_date' => '2026-12-15',
            'order_time' => '13:00:00',
            'order_total' => 100000,
            'status_id' => 1,
            'created_at' => '2026-12-15 13:00:00',
            'updated_at' => '2026-12-15 13:00:00',
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $svcOpenOrd,
            'menu_id' => 83,
            'name' => 'Thuê Ghế & Dù Bãi Biển',
            'quantity' => 1,
            'price' => 100000,
            'subtotal' => 100000,
            'printer_station' => 'none',
        ]);

        // Table 2: open 185 minutes WITHOUT any service item -> MUST fire >150m alert!
        DB::table('dining_tables')->insert([
            'id' => 2,
            'name' => 'Bàn B2',
            'table_code' => 'B2',
            'zone_code' => 'indoor',
            'zone_name' => 'Nhà Tre',
            'current_status' => 'occupied',
        ]);
        $foodOpenSess = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 2,
            'session_code' => 'SS-FOOD-OPEN',
            'status' => 'open',
            'total_amount' => 950000,
            'opened_at' => '2026-12-15 12:55:00',
            'created_at' => '2026-12-15 12:55:00',
            'updated_at' => '2026-12-15 12:55:00',
        ]);
        $foodOpenOrd = DB::table('orders')->insertGetId([
            'dining_table_id' => 2,
            'table_session_id' => $foodOpenSess,
            'order_date' => '2026-12-15',
            'order_time' => '13:00:00',
            'order_total' => 950000,
            'status_id' => 1,
            'created_at' => '2026-12-15 13:00:00',
            'updated_at' => '2026-12-15 13:00:00',
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $foodOpenOrd,
            'menu_id' => 18,
            'name' => 'Tôm Hùm',
            'quantity' => 1,
            'price' => 950000,
            'subtotal' => 950000,
            'printer_station' => 'kitchen',
        ]);

        $svc = app(OwnerDashboardService::class);
        $todayTab = $svc->buildTodayTab();

        $topNames = array_column($todayTab['top_items'], 'name');
        $this->assertNotContains('Thuê Ghế & Dù Bãi Biển', $topNames);
        $this->assertContains('Tôm Hùm', $topNames);
        $this->assertContains('Dừa Tươi Pha Rượu Rum', $topNames);
        $this->assertSame(2, $todayTab['services_today']['count']);
        $this->assertEquals(200000.0, $todayTab['services_today']['revenue']);

        $alertMessages = implode(' | ', array_column($svc->buildAlerts(Carbon::now('Asia/Ho_Chi_Minh')), 'message'));
        $this->assertStringNotContainsString('Bàn C1', $alertMessages);
        $this->assertStringContainsString('Bàn B2', $alertMessages);

        $tgSummary = $svc->buildDailySummary(Carbon::create(2026, 12, 15, 16, 0, 0, 'Asia/Ho_Chi_Minh'));
        $tgText = $tgSummary['message'] ?? '';
        $this->assertStringContainsString('Dịch vụ hôm nay: 2 lượt · 200.000 đ', $tgText);
        $this->assertStringNotContainsString('Thuê Ghế & Dù Bãi Biển', $tgText);

        $best = app(BambooBestSellingService::class)->getBestSellingReport([
            'preset' => 'custom',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-15',
        ]);
        $bestDishes = array_merge(
            array_column($best['food_section']['items'], 'dish_name'),
            array_column($best['drink_section']['items'], 'dish_name')
        );
        $this->assertNotContains('Thuê Ghế & Dù Bãi Biển', $bestDishes);
        $this->assertContains('Tôm Hùm', $bestDishes);
        $this->assertContains('Dừa Tươi Pha Rượu Rum', $bestDishes);
    }

    public function test_bill_lang_defaults_from_reservation_locale_and_checkout_logs_warning_when_method_missing(): void
    {
        $this->actingAsManager();
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 19, 0, 0, 'Asia/Ho_Chi_Minh'));

        DB::table('bamboo_reservations')->insert([
            'reservation_code' => 'BB-RU01',
            'customer_name' => 'Ivan',
            'customer_phone' => '+79991112233',
            'reservation_date' => '2026-12-15',
            'reservation_time' => '19:00',
            'assigned_table_id' => 1,
            'locale' => 'ru',
            'status' => 'seated',
        ]);

        $sessionId = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1,
            'session_code' => 'SS-RU-01',
            'status' => 'open',
            'subtotal' => 950000,
            'total_amount' => 950000,
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'dining_table_id' => 1,
            'table_session_id' => $sessionId,
            'order_date' => '2026-12-15',
            'order_time' => '19:00:00',
            'order_total' => 950000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $orderId,
            'menu_id' => 18,
            'name' => 'Tôm Hùm Nướng (500g)',
            'quantity' => 1,
            'price' => 950000,
            'subtotal' => 950000,
            'printer_station' => 'kitchen',
        ]);

        // Before print_proforma: reservation_code='BB-RU01', lang='ru', printed_at_hm=null
        $preCtx = BambooSystemController::resolveSessionBillContext(
            DB::table('bamboo_table_sessions')->where('id', $sessionId)->first()
        );
        $this->assertSame('ru', $preCtx['lang']);
        $this->assertSame('BB-RU01', $preCtx['reservation_code']);
        $this->assertNull($preCtx['printed_at_hm']);

        // print_proforma without lang -> auto-resolves 'ru' from reservation locale + saves bill_lang='ru' and payment_method='bank_qr'
        $proRes = $this->postJson('/bamboo/api/pos/action', [
            'action' => 'print_proforma',
            'table_id' => 1,
            'payment_method' => 'bank_qr',
        ]);
        $proRes->assertOk()->assertJson(['ok' => true, 'bill_lang' => 'ru', 'payment_method' => 'bank_qr', 'bill_printed_at_hm' => '19:00']);
        $saved = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
        $this->assertSame('ru', $saved->bill_lang);
        $this->assertSame('bank_qr', $saved->payment_method);

        $postCtx = BambooSystemController::resolveSessionBillContext($saved);
        $this->assertSame('19:00', $postCtx['printed_at_hm']);

        // Check C & D UI contracts in both POS views: 8 languages incl zh, no default 'cod' checked on print/unprinted checkout
        $mobHtml = (string) file_get_contents(resource_path('views/bamboo/pos-mobile-app.blade.php'));
        $this->assertStringContainsString('id="printBillModal"', $mobHtml);
        $this->assertStringContainsString('data-lang="zh"', $mobHtml);
        $this->assertStringContainsString('id="btnConfirmPrintBill" disabled', $mobHtml);
        $this->assertStringContainsString('id="btnConfirmMobileCheckout" disabled', $mobHtml);
        $this->assertStringNotContainsString('id="payCash" checked', $mobHtml);

        $deskHtml = (string) file_get_contents(resource_path('views/bamboo/pos.blade.php'));
        $this->assertStringContainsString('id="posPrintBillModal"', $deskHtml);
        $this->assertStringContainsString('data-lang="zh"', $deskHtml);
        $this->assertStringContainsString('id="btnConfirmDeskPrintBill" disabled', $deskHtml);
        $this->assertStringContainsString('id="btnConfirmDesktopCheckout" disabled', $deskHtml);
        $this->assertStringNotContainsString('id="payCash" value="cod" checked', $deskHtml);

        // checkout WITHOUT payment_method -> logs Log::warning AND inherits session payment_method ('bank_qr')
        Log::spy();
        $chkRes = $this->postJson('/bamboo/api/pos/action', [
            'action' => 'checkout',
            'table_id' => 1,
        ]);
        $chkRes->assertOk()->assertJson(['ok' => true]);
        Log::shouldHaveReceived('warning')->once();
        $after = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
        $this->assertSame('closed', $after->status);
        $this->assertSame('bank_qr', $after->payment_method);
        $this->assertSame('ru', $after->bill_lang);

        // checkout with legacy bamboo_card normalizes to card
        $sess2 = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1,
            'session_code' => 'SS-CARD-02',
            'status' => 'open',
            'total_amount' => 120000,
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $chk2 = $this->postJson('/bamboo/api/pos/action', [
            'action' => 'checkout',
            'table_id' => 1,
            'payment_method' => 'bamboo_card',
            'lang' => 'zh',
        ]);
        $chk2->assertOk()->assertJson(['ok' => true]);
        $after2 = DB::table('bamboo_table_sessions')->where('id', $sess2)->first();
        $this->assertSame('card', $after2->payment_method);
        $this->assertSame('zh', $after2->bill_lang);
    }

    public function test_i18n_json_covers_all_77_menus_and_receipt_renders_8_languages_without_vi_leaks(): void
    {
        $path = storage_path('app/bamboo_dishes_i18n.json');
        $this->assertFileExists($path);
        $json = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($json);
        $this->assertGreaterThanOrEqual(77, count($json));

        foreach ($json as $menuId => $entry) {
            $this->assertArrayHasKey('source_vi', $entry, "Missing source_vi for menu {$menuId}");
            foreach (['en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'] as $lang) {
                $this->assertNotEmpty($entry[$lang]['name'] ?? '', "Missing {$lang} name for menu {$menuId}");
            }
        }

        $printService = app(BambooPrintService::class);
        // Verify source_vi mismatch guard falls back to cleaned EN instead of wrong stale translation
        DB::table('menus')->insert([
            'menu_id' => 9999,
            'menu_name' => 'Brand New Grilled Squid (Depend On Price)',
            'menu_name_vi' => 'Mực Nướng Mới',
            'menu_price' => 200000,
            'menu_status' => 1,
        ]);
        // Override DB menu 18 temporarily with mismatched name -> must NOT return stale Lobster Russian name
        DB::table('menus')->where('menu_id', 18)->update([
            'menu_name' => 'Changed Fish Dish (Depend On Price)',
            'menu_name_vi' => 'Món Cá Mới Đổi',
        ]);
        $this->assertSame('Changed Fish Dish', $printService->translateDishName(18, 'Món Cá Mới Đổi', 'ru'));
        DB::table('menus')->where('menu_id', 18)->update([
            'menu_name' => 'Lobster (Depend On Price)',
            'menu_name_vi' => 'Tôm Hùm / Lobster',
        ]);

        // Render customer bill HTML across all 8 languages including custom weight item "1.2kg"
        $sessionId = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1,
            'session_code' => 'SS-8LANG-01',
            'status' => 'billing',
            'guest_count' => 3,
            'subtotal' => 2350000,
            'discount_amount' => 100000,
            'total_amount' => 2250000,
            'opened_at' => '2026-12-15 18:30:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'dining_table_id' => 1,
            'table_session_id' => $sessionId,
            'order_date' => '2026-12-15',
            'order_time' => '18:35:00',
            'order_total' => 2350000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_menus')->insert([
            ['order_id' => $orderId, 'menu_id' => 18, 'name' => 'Tôm Hùm', 'quantity' => 1, 'price' => 950000, 'subtotal' => 950000, 'is_custom' => 0, 'printer_station' => 'kitchen'],
            ['order_id' => $orderId, 'menu_id' => 0, 'name' => 'Grouper 1.2kg', 'quantity' => 1, 'price' => 1400000, 'subtotal' => 1400000, 'is_custom' => 1, 'printer_station' => 'kitchen'],
        ]);

        $this->actingAsManager();
        foreach (['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'] as $lang) {
            $resp = $this->get("/pos/print/receipt/{$sessionId}?paper=80mm&lang={$lang}");
            $resp->assertOk();
            $html = $resp->getContent();
            $this->assertStringContainsString('Grouper 1.2kg', $html);
            $this->assertStringNotContainsString('Grouper 1.2Kg', $html);
            if ($lang === 'ru') {
                $this->assertStringContainsString('Лобстер', $html);
            }
            if ($lang !== 'vi') {
                $this->assertStringNotContainsString('Số khách:', $html);
                $this->assertStringNotContainsString('ĐÁNH GIÁ 5 SAO', $html);
                $this->assertStringNotContainsString('Bãi Cát', $html);
            }
        }
    }

    public function test_q6a_service_catalog_migration_translations_and_whole_word_autodetect(): void
    {
        $this->actingAsManager();

        // Seed existing category "Dịch vụ khác" (id=11) with legacy kitchen station & menu_id 68
        DB::table('categories')->insert([
            'category_id' => 11,
            'name' => 'Dịch vụ khác',
            'name_vi' => null,
            'printer_station' => 'kitchen',
            'status' => 1,
        ]);
        DB::table('menus')->insert([
            'menu_id' => 68,
            'menu_name' => 'Sunbed',
            'menu_name_vi' => 'Ghế tắm nắng',
            'menu_price' => 100000,
            'printer_station' => 'kitchen',
            'menu_status' => 1,
        ]);
        DB::table('menu_categories')->insert(['menu_id' => 68, 'category_id' => 11]);

        $migration = require database_path('migrations/2026_12_16_000001_seed_service_items_and_none_station.php');
        $migration->up();

        $cat11 = DB::table('categories')->where('category_id', 11)->first();
        $this->assertSame('none', $cat11->printer_station);

        $m68 = DB::table('menus')->where('menu_id', 68)->first();
        $this->assertSame('Ghế tắm nắng có nệm', $m68->menu_name_vi);
        $this->assertSame('Sunbed with mattress', $m68->menu_name);
        $this->assertEquals(100000.0, (float) $m68->menu_price);
        $this->assertSame('none', $m68->printer_station);

        $expectedNew = [
            'Ghế tắm nắng không nệm' => ['en' => 'Sunbed without mattress', 'price' => 50000.0],
            'Thuê SUP' => ['en' => 'SUP rental', 'price' => 100000.0],
            'Khăn tắm' => ['en' => 'Towel', 'price' => 20000.0],
        ];
        $printService = app(BambooPrintService::class);

        foreach ($expectedNew as $vi => $meta) {
            $row = DB::table('menus')->where('menu_name_vi', $vi)->first();
            $this->assertNotNull($row, "Missing service item {$vi}");
            $this->assertSame($meta['en'], $row->menu_name);
            $this->assertEquals($meta['price'], (float) $row->menu_price);
            $this->assertSame('none', $row->printer_station);

            foreach (['en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'] as $lg) {
                $tr = $printService->translateDishName((int) $row->menu_id, $vi, $lg);
                $this->assertNotEmpty($tr);
                if ($lg !== 'en') {
                    $this->assertNotSame($meta['en'], $tr, "Service {$vi} leaked English in {$lg}");
                }
            }
        }
        $this->assertSame('Шезлонг с матрасом', $printService->translateDishName(68, 'Ghế tắm nắng có nệm', 'ru'));

        // Whole-word keyword checks: Nem rán & Súp cua must NOT trigger service auto-detect
        $this->assertTrue(BambooPrintService::isServiceKeywordMatch('Massage toàn thân 60p'));
        $this->assertTrue(BambooPrintService::isServiceKeywordMatch('Thuê SUP 2 giờ'));
        $this->assertTrue(BambooPrintService::isServiceKeywordMatch('Khăn tắm'));
        $this->assertTrue(BambooPrintService::isServiceKeywordMatch('Ghế tắm nắng không nệm'));
        $this->assertFalse(BambooPrintService::isServiceKeywordMatch('Nem rán Hà Nội'));
        $this->assertFalse(BambooPrintService::isServiceKeywordMatch('Chả nem hải sản'));
        $this->assertFalse(BambooPrintService::isServiceKeywordMatch('Súp cua biển'));

        $bestSvc = app(BambooBestSellingService::class);
        $this->assertSame('food', $bestSvc->classifyFoodOrDrink('Nem rán Hà Nội', 'Khai vị', 'kitchen'));
        $this->assertSame('food', $bestSvc->classifyFoodOrDrink('Súp cua', 'Khai vị', 'kitchen'));
        $this->assertSame('service', $bestSvc->classifyFoodOrDrink('Massage chân', 'Món theo yêu cầu', 'kitchen'));

        // Custom item endpoint: "Massage chân" auto-detects 'none' (0 print jobs), "Nem rán" stays 'kitchen' (1 print job)
        DB::table('bamboo_table_sessions')->insert([
            'id' => 88,
            'dining_table_id' => 1,
            'session_code' => 'SS-MSG-01',
            'status' => 'open',
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $rMsg = $this->postJson('/bamboo/api/pos/action', [
            'action' => 'add_custom_item',
            'table_id' => 1,
            'name' => 'Massage chân 45p',
            'price' => 250000,
            'qty' => 1,
        ]);
        $rMsg->assertOk()->assertJson(['ok' => true, 'station' => 'none', 'print_job_id' => null]);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->count());

        $rNem = $this->postJson('/bamboo/api/pos/action', [
            'action' => 'add_custom_item',
            'table_id' => 1,
            'name' => 'Nem rán Hà Nội',
            'price' => 120000,
            'qty' => 1,
        ]);
        $rNem->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(1, DB::table('bamboo_print_jobs')->count());
        $this->assertSame('kitchen', DB::table('bamboo_print_jobs')->first()->station);
    }

    public function test_q7b_raster_escpos_for_ru_ja_ko_zh_and_english_fallback(): void
    {
        $printService = app(BambooPrintService::class);
        $basePayload = [
            'is_receipt' => true,
            'session_code' => 'SS-RST-01',
            'order_id' => 909,
            'table_id' => 1,
            'round_number' => 1,
            'guest_count' => 4,
            'subtotal' => 1170000,
            'discount_amount' => 0,
            'total_amount' => 1170000,
            'bank_short_name' => 'ICB',
            'bank_account' => '106877259008',
            'bank_holder' => 'TA NGOC THU',
            'table_opened_at_display' => '08:30 16/12/2026',
            'order_confirmed_at_display' => '08:31:00 16/12/2026',
            'created_at_display' => '08:45:00 16/12/2026',
        ];

        // 1. Text-mode languages stay fast text (never contain GS v 0 header)
        foreach (['vi', 'en', 'de', 'fr'] as $tLang) {
            $p = array_merge($basePayload, [
                'lang' => $tLang,
                'title' => 'PROFORMA INVOICE',
                'table_name' => 'Table C1',
                'zone_name' => 'Beachfront',
                'items' => [['menu_id' => 18, 'name_vi' => 'Lobster', 'qty' => 1, 'price' => 950000, 'subtotal' => 950000]],
            ]);
            $bin = $printService->buildEscPosBinary($p, '80mm');
            $this->assertStringNotContainsString("\x1D\x76\x30\x00", $bin, "{$tLang} should stay text mode");
        }

        // 2. Raster-mode languages emit GS v 0 (576 dots = 72 bytes = \x48\x00) when system/Windows fonts exist, plus readable PNG
        $sampleByLang = [
            'ru' => ['title' => 'ПРЕДВАРИТЕЛЬНЫЙ СЧЁТ', 'table' => 'Стол C1', 'zone' => 'Пляж', 'dish' => 'Лобстер'],
            'ja' => ['title' => 'お勘定票（仮計算）', 'table' => 'テーブル C1', 'zone' => 'ビーチ席', 'dish' => 'ロブスター'],
            'ko' => ['title' => '주문 내역서 (임시 계산서)', 'table' => '테이블 C1', 'zone' => '해변석', 'dish' => '랍스터'],
            'zh' => ['title' => '消费明细预订单', 'table' => '桌号 C1', 'zone' => '沙滩区', 'dish' => '龙虾'],
        ];
        foreach ($sampleByLang as $rLang => $meta) {
            $p = array_merge($basePayload, [
                'lang' => $rLang,
                'title' => $meta['title'],
                'table_name' => $meta['table'],
                'zone_name' => $meta['zone'],
                'items' => [
                    ['menu_id' => 18, 'name_vi' => $meta['dish'], 'qty' => 1, 'price' => 950000, 'subtotal' => 950000],
                    ['menu_id' => 68, 'name_vi' => 'Sunbed with mattress', 'qty' => 1, 'price' => 100000, 'subtotal' => 100000],
                ],
            ]);
            $fonts = BambooPrintService::resolveRasterFontPair($rLang);
            $bin = $printService->buildEscPosBinary($p, '80mm');
            if ($fonts !== null && function_exists('imagettftext')) {
                $this->assertStringContainsString("\x1D\x76\x30\x00\x48\x00", $bin, "{$rLang} must emit 576-dot GS v 0 header");
                $this->assertGreaterThan(5000, strlen($bin));
                $png = $printService->renderRasterReceiptPng($p, '80mm');
                $this->assertNotNull($png);
                $this->assertStringStartsWith("\x89PNG", (string) $png);
                $info = getimagesizefromstring((string) $png);
                $this->assertSame(576, $info[0]);
            }
        }

        // 3. Explicit check of fail-safe English fallback payload helper
        $fb = $printService->buildEnglishFallbackPayload(array_merge($basePayload, [
            'lang' => 'ja',
            'title' => 'お勘定票（仮計算）',
            'table_name' => 'テーブル C1',
            'zone_name' => 'ビーチ席',
            'items' => [['menu_id' => 18, 'name_vi' => 'ロブスター', 'qty' => 1, 'price' => 950000, 'subtotal' => 950000]],
        ]));
        $this->assertSame('en', $fb['lang']);
        $this->assertSame('PROFORMA INVOICE', $fb['title']);
        $this->assertSame('Table C1', $fb['table_name']);
        $this->assertSame('Beachfront', $fb['zone_name']);
        $this->assertSame('Lobster', $fb['items'][0]['name_vi']);
    }
}
