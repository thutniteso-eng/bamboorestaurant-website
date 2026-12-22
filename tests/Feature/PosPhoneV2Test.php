<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Bamboo\BambooMobilePosApiController;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosPhoneV2Test extends TestCase
{
    private const MGR_TOKEN = 'mgr_v2_test_token_001';
    private const WAITER_TOKEN = 'waiter_v2_test_token_002';
    private const CASHIER_TOKEN = 'cashier_v2_test_token_003';
    private const RELAY_TOKEN = 'relay_v2_test_token_004';
    private const MGR_PIN = '9911';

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
        $this->seedData();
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
            'bamboo_kds_notifications',
            'bamboo_service_calls',
            'bamboo_print_jobs',
            'bamboo_void_logs',
            'bamboo_reservations',
            'bamboo_staff_shifts',
            'bamboo_printers',
            'order_totals',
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
            $table->string('pin_code', 20)->nullable();
            $table->string('api_token', 120)->nullable();
            $table->string('pos_role', 32)->default('waiter');
            $table->string('avatar_color', 20)->nullable();
            $table->text('permissions_json')->nullable();
            $table->tinyInteger('super_user')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_staff_shifts', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('status', 20)->default('open');
            $table->decimal('revenue_collected', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station', 30)->default('kitchen');
            $table->string('connection_type', 20)->default('lan');
            $table->string('ip_address', 64)->nullable();
            $table->integer('port')->default(9100);
            $table->string('paper_width', 10)->default('80mm');
            $table->integer('copies')->default(1);
            $table->tinyInteger('auto_print')->default(1);
            $table->tinyInteger('is_default')->default(0);
            $table->tinyInteger('is_enabled')->default(0);
            $table->string('categories_summary')->nullable();
            $table->string('location_note')->nullable();
            $table->string('last_status')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name');
            $table->string('printer_station', 20)->default('kitchen');
            $table->integer('priority')->default(1);
            $table->tinyInteger('status')->default(1);
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->text('menu_description')->nullable();
            $table->text('menu_description_vi')->nullable();
            $table->string('shorthand_aliases')->nullable();
            $table->decimal('menu_price', 12, 2)->default(0);
            $table->string('printer_station', 20)->default('kitchen');
            $table->integer('menu_priority')->default(1);
            $table->tinyInteger('menu_status')->default(1);
            $table->tinyInteger('is_sold_out')->default(0);
            $table->timestamps();
        });

        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->unsignedInteger('menu_id');
            $table->unsignedInteger('category_id');
        });

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('table_code');
            $table->string('qr_token')->nullable();
            $table->string('zone_code', 32)->default('indoor');
            $table->string('zone_name', 64)->default('Nhà tre');
            $table->string('current_status', 32)->default('available');
            $table->integer('priority')->default(1);
            $table->tinyInteger('is_enabled')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('session_code', 64);
            $table->string('status', 32)->default('open');
            $table->integer('guest_count')->default(2);
            $table->integer('total_rounds')->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('payment_method', 32)->default('cod');
            $table->string('payment_status', 32)->default('unpaid');
            $table->string('bill_lang', 12)->nullable();
            $table->text('notes')->nullable();
            $table->text('tax_company_email')->nullable();
            $table->text('split_data')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cleaning_started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('customer_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->integer('location_id')->default(1);
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('address_id')->nullable();
            $table->text('cart')->nullable();
            $table->string('order_type', 32)->default('dine-in');
            $table->string('order_source', 32)->default('pos');
            $table->string('pos_status', 32)->default('new');
            $table->string('staff_name')->nullable();
            $table->integer('round_number')->default(1);
            $table->integer('total_items')->default(0);
            $table->decimal('order_total', 12, 2)->default(0);
            $table->string('payment')->nullable();
            $table->tinyInteger('order_time_is_asap')->default(1);
            $table->string('order_date', 20)->nullable();
            $table->string('order_time', 20)->nullable();
            $table->integer('status_id')->default(1);
            $table->string('ip_address', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('invoice_prefix', 32)->nullable();
            $table->string('invoice_date', 32)->nullable();
            $table->string('hash', 64)->nullable();
            $table->tinyInteger('processed')->default(0);
            $table->text('comment')->nullable();
            $table->string('client_order_uuid', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('order_menus', function (Blueprint $table): void {
            $table->increments('order_menu_id');
            $table->unsignedInteger('order_id');
            $table->unsignedInteger('menu_id')->default(0);
            $table->string('name');
            $table->integer('quantity')->default(1);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->text('comment')->nullable();
            $table->string('printer_station', 20)->default('kitchen');
            $table->string('item_status', 20)->default('pending');
            $table->text('option_values')->nullable();
            $table->tinyInteger('is_custom')->default(0);
            $table->tinyInteger('is_cancelled')->default(0);
            $table->string('cancel_reason')->nullable();
            $table->string('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });

        Schema::create('order_totals', function (Blueprint $table): void {
            $table->increments('order_total_id');
            $table->unsignedInteger('order_id');
            $table->string('code', 64);
            $table->string('title');
            $table->decimal('value', 12, 2)->default(0);
            $table->integer('priority')->default(0);
            $table->tinyInteger('is_summable')->default(0);
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 30)->default('kitchen');
            $table->string('job_type', 40)->default('kitchen_ticket');
            $table->string('printer_name')->nullable();
            $table->string('connection_type', 20)->default('lan');
            $table->string('printer_target')->nullable();
            $table->string('paper_width', 10)->default('80mm');
            $table->integer('copies')->default(1);
            $table->text('payload')->nullable();
            $table->string('status', 30)->default('pending');
            $table->integer('attempts')->default(0);
            $table->string('claimed_by_device')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('reservation_code', 32);
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('locale', 10)->default('vi');
            $table->integer('guest_count')->default(2);
            $table->integer('adults')->default(2);
            $table->integer('kids')->default(0);
            $table->string('reservation_date', 20);
            $table->string('reservation_time', 20);
            $table->string('preferred_zone', 32)->default('indoor');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->string('status', 32)->default('confirmed');
            $table->text('preorder_json')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('call_type', 40)->default('general');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_void_logs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('table_name')->nullable();
            $table->string('item_name');
            $table->integer('qty_cancelled')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('amount_cancelled', 12, 2)->default(0);
            $table->string('printer_station', 20)->default('kitchen');
            $table->string('cancel_reason')->nullable();
            $table->string('cancelled_by')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_kds_notifications', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('table_name')->nullable();
            $table->string('message')->nullable();
            $table->tinyInteger('is_acknowledged')->default(0);
            $table->timestamps();
        });
    }

    protected function seedData(): void
    {
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Quản lý Bamboo',
                'username' => 'mgr',
                'pin_code' => self::MGR_PIN,
                'api_token' => self::MGR_TOKEN,
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
            ],
            [
                'user_id' => 2,
                'name' => 'Thu Phục vụ',
                'username' => 'waiter1',
                'pin_code' => '3311',
                'api_token' => self::WAITER_TOKEN,
                'pos_role' => 'waiter',
                'super_user' => 0,
                'status' => 1,
            ],
            [
                'user_id' => 3,
                'name' => 'Thu ngân 1',
                'username' => 'cashier1',
                'pin_code' => '2211',
                'api_token' => self::CASHIER_TOKEN,
                'pos_role' => 'cashier',
                'super_user' => 0,
                'status' => 1,
            ],
            [
                'user_id' => 4,
                'name' => 'Relay Printer',
                'username' => 'relay_printer',
                'pin_code' => null,
                'api_token' => self::RELAY_TOKEN,
                'pos_role' => 'kitchen',
                'super_user' => 0,
                'status' => 1,
            ],
        ]);

        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'happy_hour_discount_rate', 'value' => '15'],
        ]);

        DB::table('categories')->insert([
            ['category_id' => 1, 'name' => 'Hải sản', 'printer_station' => 'kitchen', 'priority' => 1, 'status' => 1],
            ['category_id' => 2, 'name' => 'Bia & Nước', 'printer_station' => 'bar', 'priority' => 2, 'status' => 1],
            ['category_id' => 11, 'name' => 'Dịch vụ khác', 'printer_station' => 'none', 'priority' => 11, 'status' => 1],
        ]);

        DB::table('menus')->insert([
            ['menu_id' => 10, 'menu_name' => 'Grilled Squid', 'menu_name_vi' => 'Mực nướng muối ớt', 'menu_price' => 220000, 'printer_station' => 'kitchen', 'menu_status' => 1, 'is_sold_out' => 0],
            ['menu_id' => 11, 'menu_name' => 'Saigon Beer', 'menu_name_vi' => 'Bia Sài Gòn đỏ', 'menu_price' => 30000, 'printer_station' => 'bar', 'menu_status' => 1, 'is_sold_out' => 0],
            ['menu_id' => 12, 'menu_name' => 'Lobster Weight', 'menu_name_vi' => 'Tôm hùm (theo cân)', 'menu_price' => 0, 'printer_station' => 'kitchen', 'menu_status' => 1, 'is_sold_out' => 0],
            ['menu_id' => 13, 'menu_name' => 'Sunbed', 'menu_name_vi' => 'Ghế tắm nắng có nệm', 'menu_price' => 100000, 'printer_station' => 'none', 'menu_status' => 1, 'is_sold_out' => 0],
            ['menu_id' => 14, 'menu_name' => 'Steamed Crab', 'menu_name_vi' => 'Ghẹ hấp', 'menu_price' => 450000, 'printer_station' => 'kitchen', 'menu_status' => 1, 'is_sold_out' => 1],
        ]);

        DB::table('menu_categories')->insert([
            ['menu_id' => 10, 'category_id' => 1],
            ['menu_id' => 11, 'category_id' => 2],
            ['menu_id' => 12, 'category_id' => 1],
            ['menu_id' => 13, 'category_id' => 11],
            ['menu_id' => 14, 'category_id' => 1],
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 1, 'name' => 'Bàn A1', 'table_code' => 'a1', 'zone_code' => 'indoor', 'zone_name' => 'Nhà tre', 'priority' => 1, 'is_enabled' => 1],
            ['id' => 2, 'name' => 'Bàn A2', 'table_code' => 'a2', 'zone_code' => 'indoor', 'zone_name' => 'Nhà tre', 'priority' => 2, 'is_enabled' => 1],
            ['id' => 3, 'name' => 'Bàn A3', 'table_code' => 'a3', 'zone_code' => 'indoor', 'zone_name' => 'Nhà tre', 'priority' => 3, 'is_enabled' => 1],
            ['id' => 4, 'name' => 'Bàn A4', 'table_code' => 'a4', 'zone_code' => 'indoor', 'zone_name' => 'Nhà tre', 'priority' => 4, 'is_enabled' => 1],
        ]);
    }

    public function test_per_device_switch_defaults_to_v1_and_opts_in_via_query_or_cookie(): void
    {
        // Default /pos-app stays v1 (untouched default until 05/01)
        $resDefault = $this->get('/pos-app');
        $resDefault->assertStatus(200);
        $htmlV1 = $resDefault->getContent();
        $this->assertStringContainsString('id="loginGate"', $htmlV1);
        $this->assertStringContainsString('id="btnSwitchToPosV2Pin"', $htmlV1);
        $this->assertStringNotContainsString(self::MGR_TOKEN, $htmlV1);

        // Query ?ui=v2 opts into v2
        $resV2Query = $this->get('/pos-app?ui=v2');
        $resV2Query->assertStatus(200);
        $htmlV2 = $resV2Query->getContent();
        $this->assertStringContainsString('Bamboo POS v2', $htmlV2);
        $this->assertStringContainsString('id="loginGate"', $htmlV2);
        $this->assertStringContainsString('id="btnV2BackToOldPin"', $htmlV2);
        $this->assertStringNotContainsString("headers['Authorization']", $htmlV2);
        $this->assertStringNotContainsString(self::MGR_TOKEN, $htmlV2);

        // Cookie bamboo_pos_ui=v2 serves v2 directly without query param
        $resV2Cookie = $this->withUnencryptedCookie('bamboo_pos_ui', 'v2')->get('/pos-app');
        $resV2Cookie->assertStatus(200);
        $this->assertStringContainsString('Bamboo POS v2', $resV2Cookie->getContent());

        // Switching back with ?ui=v1 overrides v2 cookie cleanly
        $resBack = $this->withUnencryptedCookie('bamboo_pos_ui', 'v2')->get('/pos-app?ui=v1');
        $resBack->assertStatus(200);
        $this->assertStringContainsString('id="btnSwitchToPosV2Pin"', $resBack->getContent());
    }

    public function test_reservation_match_on_open_links_booking_and_bill_lang_only_when_confirmed_within_window(): void
    {
        $nowVn = Carbon::create(2026, 12, 17, 18, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($nowVn->copy()->setTimezone('UTC'));
        $today = $nowVn->toDateString();

        // Within window (+1h ahead = within -2h..+30m) -> SHOULD MATCH table 1
        $resMatchId = DB::table('bamboo_reservations')->insertGetId([
            'reservation_code' => 'BB-MATCH',
            'customer_name' => 'Anna Ivanova',
            'locale' => 'ru',
            'guest_count' => 4,
            'adults' => 3,
            'kids' => 1,
            'reservation_date' => $today,
            'reservation_time' => '19:00:00',
            'assigned_table_id' => 1,
            'status' => 'confirmed',
            'preorder_json' => json_encode(['total' => 1270000, 'items' => [['menu_id' => 10]]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Too far in future (+3h ahead) -> should NOT match table 2, still counts toward tonight_reservations_count
        DB::table('bamboo_reservations')->insert([
            'reservation_code' => 'BB-LATE',
            'customer_name' => 'Future Guest',
            'locale' => 'en',
            'guest_count' => 2,
            'reservation_date' => $today,
            'reservation_time' => '21:15:00',
            'assigned_table_id' => 2,
            'status' => 'confirmed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sync = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->getJson('/bamboo/api/v1/mobile/sync-delta');
        $sync->assertStatus(200)->assertJsonPath('kpi.tonight_reservations_count', 2);

        $tables = collect($sync->json('tables'))->keyBy('id');
        $this->assertNotNull($tables[1]['matched_reservation']);
        $this->assertSame($resMatchId, $tables[1]['matched_reservation']['id']);
        $this->assertSame('ru', $tables[1]['matched_reservation']['locale']);
        $this->assertEquals(1270000, $tables[1]['matched_reservation']['preorder_total']);
        $this->assertNull($tables[2]['matched_reservation']);

        // Waiter confirms "Đúng khách này" -> open_table with reservation_id
        $openRes = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'open_table',
                'table_id' => 1,
                'reservation_id' => $resMatchId,
            ]);
        $openRes->assertStatus(200)->assertJson([
            'ok' => true,
            'guest_count' => 4,
            'bill_lang' => 'ru',
        ]);

        $this->assertDatabaseHas('bamboo_reservations', ['id' => $resMatchId, 'status' => 'seated']);
        $this->assertDatabaseHas('bamboo_table_sessions', ['dining_table_id' => 1, 'guest_count' => 4, 'bill_lang' => 'ru']);

        // Opening table 2 without guests or reservation defaults to 2 guests (owner Q4 B)
        $openEmpty = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'open_table',
                'table_id' => 2,
            ]);
        $openEmpty->assertStatus(200)->assertJson(['ok' => true, 'guest_count' => 2]);
    }

    public function test_hay_goi_returns_top_ordered_dishes_of_last_14_days_excluding_cancelled_and_old(): void
    {
        $nowVn = Carbon::create(2026, 12, 17, 12, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($nowVn->copy()->setTimezone('UTC'));

        $oRecent = DB::table('orders')->insertGetId([
            'order_date' => '2026-12-10',
            'order_total' => 500000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $oOld = DB::table('orders')->insertGetId([
            'order_date' => '2026-11-15',
            'order_total' => 900000,
            'created_at' => now()->subDays(32),
            'updated_at' => now()->subDays(32),
        ]);

        DB::table('order_menus')->insert([
            ['order_id' => $oRecent, 'menu_id' => 11, 'name' => 'Bia SG', 'quantity' => 15, 'price' => 30000, 'subtotal' => 450000, 'is_cancelled' => 0],
            ['order_id' => $oRecent, 'menu_id' => 10, 'name' => 'Mực', 'quantity' => 4, 'price' => 220000, 'subtotal' => 880000, 'is_cancelled' => 0],
            // Cancelled should be excluded
            ['order_id' => $oRecent, 'menu_id' => 13, 'name' => 'Ghế', 'quantity' => 99, 'price' => 100000, 'subtotal' => 9900000, 'is_cancelled' => 1],
            // Older than 14 days should be excluded
            ['order_id' => $oOld, 'menu_id' => 14, 'name' => 'Ghẹ', 'quantity' => 80, 'price' => 450000, 'subtotal' => 36000000, 'is_cancelled' => 0],
        ]);

        $boot = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->getJson('/bamboo/api/v1/mobile/bootstrap');
        $boot->assertStatus(200);
        $this->assertSame([11, 10], $boot->json('popular_menu_ids'));
    }

    public function test_print_status_per_round_relay_heartbeat_bill_printed_and_150m_overdue_rules(): void
    {
        $nowUtc = Carbon::create(2026, 12, 17, 12, 0, 0, 'UTC');
        Carbon::setTestNow($nowUtc);

        // Create session opened 160m ago on table 1 (food only -> is_overdue_150=true)
        $sess1 = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1,
            'session_code' => 'TB01-A',
            'status' => 'open',
            'guest_count' => 3,
            'total_rounds' => 2,
            'subtotal' => 250000,
            'discount_amount' => 0,
            'total_amount' => 250000,
            'payment_method' => 'cod', // Even with default cod, bill_printed MUST be false until customer_receipt exists!
            'payment_status' => 'unpaid',
            'opened_at' => $nowUtc->copy()->subMinutes(160),
            'created_at' => $nowUtc->copy()->subMinutes(160),
            'updated_at' => $nowUtc,
        ]);

        // Round 1 (pending kitchen > 2 min = 4m ago)
        $ord1 = DB::table('orders')->insertGetId([
            'dining_table_id' => 1,
            'table_session_id' => $sess1,
            'round_number' => 1,
            'order_date' => '2026-12-17',
            'order_time' => '18:56:00',
            'pos_status' => 'cooking',
            'order_total' => 220000,
            'created_at' => $nowUtc->copy()->subMinutes(4),
            'updated_at' => $nowUtc,
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $ord1, 'menu_id' => 10, 'name' => 'Mực nướng', 'quantity' => 1,
            'price' => 220000, 'subtotal' => 220000, 'printer_station' => 'kitchen', 'item_status' => 'cooking',
        ]);
        DB::table('bamboo_print_jobs')->insert([
            'order_id' => $ord1, 'dining_table_id' => 1, 'station' => 'kitchen', 'job_type' => 'kitchen_ticket',
            'status' => 'pending', 'created_at' => $nowUtc->copy()->subMinutes(4), 'updated_at' => $nowUtc->copy()->subMinutes(4),
        ]);

        // Round 2 (bar printed)
        $ord2 = DB::table('orders')->insertGetId([
            'dining_table_id' => 1,
            'table_session_id' => $sess1,
            'round_number' => 2,
            'order_date' => '2026-12-17',
            'order_time' => '18:59:00',
            'pos_status' => 'completed',
            'order_total' => 30000,
            'created_at' => $nowUtc->copy()->subMinute(),
            'updated_at' => $nowUtc,
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $ord2, 'menu_id' => 11, 'name' => 'Bia SG', 'quantity' => 1,
            'price' => 30000, 'subtotal' => 30000, 'printer_station' => 'bar', 'item_status' => 'served',
        ]);
        DB::table('bamboo_print_jobs')->insert([
            'order_id' => $ord2, 'dining_table_id' => 1, 'station' => 'bar', 'job_type' => 'bar_ticket',
            'status' => 'printed', 'printed_at' => $nowUtc->copy()->subMinute(), 'created_at' => $nowUtc->copy()->subMinute(), 'updated_at' => $nowUtc,
        ]);

        // Table 2 opened 160m ago WITH service item -> is_overdue_150 MUST be false
        $sess2 = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 2,
            'session_code' => 'TB02-S',
            'status' => 'open',
            'guest_count' => 2,
            'total_rounds' => 1,
            'subtotal' => 100000,
            'total_amount' => 100000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'opened_at' => $nowUtc->copy()->subMinutes(160),
            'created_at' => $nowUtc->copy()->subMinutes(160),
            'updated_at' => $nowUtc,
        ]);
        $ordSvc = DB::table('orders')->insertGetId([
            'dining_table_id' => 2,
            'table_session_id' => $sess2,
            'round_number' => 1,
            'order_date' => '2026-12-17',
            'order_total' => 100000,
            'created_at' => $nowUtc->copy()->subMinutes(160),
            'updated_at' => $nowUtc,
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $ordSvc, 'menu_id' => 13, 'name' => 'Ghế tắm nắng có nệm', 'quantity' => 1,
            'price' => 100000, 'subtotal' => 100000, 'printer_station' => 'none',
        ]);

        // Before relay ping -> relay_ok is false
        $syncBefore = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->getJson('/bamboo/api/v1/mobile/sync-delta');
        $syncBefore->assertStatus(200)
            ->assertJsonPath('printer_health.relay_ok', false)
            ->assertJsonPath('printer_health.label', 'Máy in mất kết nối');

        // Relay pings sync-delta -> relay_ok turns true
        $this->withHeader('X-Bamboo-Token', self::RELAY_TOKEN)
            ->getJson('/bamboo/api/v1/mobile/sync-delta')
            ->assertStatus(200);

        $syncAfter = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->getJson('/bamboo/api/v1/mobile/sync-delta');
        $syncAfter->assertStatus(200)
            ->assertJsonPath('printer_health.relay_ok', true)
            ->assertJsonPath('printer_health.label', 'Máy in OK');

        $tbls = collect($syncAfter->json('tables'))->keyBy('id');
        $this->assertFalse($tbls[1]['session']['bill_printed']);
        $this->assertTrue($tbls[1]['session']['is_overdue_150']);
        $this->assertFalse($tbls[2]['session']['is_overdue_150']);

        $rounds1 = $tbls[1]['session']['orders_rounds'];
        $this->assertSame($ord2, $rounds1[0]['order_id']); // newest first
        $this->assertSame('printed', $rounds1[0]['print_status']['bar']['status']);
        $this->assertSame($ord1, $rounds1[1]['order_id']);
        $this->assertSame('pending', $rounds1[1]['print_status']['kitchen']['status']);
        $this->assertTrue($rounds1[1]['print_status']['kitchen']['is_delayed']);
        $this->assertGreaterThanOrEqual(4, $rounds1[1]['print_status']['kitchen']['pending_minutes']);

        // Check KDS translation
        $activeOrders = collect($syncAfter->json('active_orders'))->keyBy('order_id');
        $this->assertSame('Đang làm', $activeOrders[$ord1]['items'][0]['item_status_label']);
        $this->assertSame('Đã ra món', $activeOrders[$ord2]['items'][0]['item_status_label']);

        // Queue customer receipt -> bill_printed flips true
        DB::table('bamboo_print_jobs')->insert([
            'dining_table_id' => 1, 'station' => 'cashier', 'job_type' => 'customer_receipt',
            'status' => 'pending', 'created_at' => $nowUtc->copy()->addSeconds(5), 'updated_at' => $nowUtc,
        ]);
        $syncBilled = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)->getJson('/bamboo/api/v1/mobile/sync-delta');
        $this->assertTrue(collect($syncBilled->json('tables'))->keyBy('id')[1]['session']['bill_printed']);
    }

    public function test_more_menu_actions_permissions_and_market_price_order(): void
    {
        // Open table 1 and place market-price dish (660.000 đ) + regular dish
        $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', ['action' => 'open_table', 'table_id' => 1, 'guest_count' => 2])
            ->assertStatus(200);

        $place = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/orders/place', [
                'table_id' => 1,
                'items' => [
                    ['menu_id' => 12, 'qty' => 1, 'custom_price' => 660000, 'note' => '600g'],
                    ['menu_id' => 10, 'qty' => 1, 'custom_price' => 1000], // fixed price dish must ignore client tamper
                ],
            ]);
        $place->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertEquals(880000, (float) DB::table('bamboo_table_sessions')->where('dining_table_id', 1)->value('total_amount'));

        // Waiter and Cashier CANNOT apply_discount or apply_happy_hour without Manager PIN
        $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'apply_discount', 'table_id' => 1, 'discount_type' => 'percent', 'discount_value' => 10,
            ])->assertStatus(403)->assertJson(['ok' => false, 'requires_manager_pin' => true]);

        $this->withHeader('X-Bamboo-Token', self::CASHIER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'apply_happy_hour', 'table_id' => 1,
            ])->assertStatus(422)->assertJson(['ok' => false, 'message' => 'Giờ vàng đã ngừng áp dụng.']);

        // Waiter WITH valid Manager PIN succeeds without logging waiter out
        $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'apply_discount', 'table_id' => 1, 'discount_type' => 'percent', 'discount_value' => 10, 'manager_pin' => self::MGR_PIN,
            ])->assertStatus(200)->assertJson(['ok' => true, 'discount_amount' => 88000, 'total_amount' => 792000]);

        // Waiter CAN split_bill_equally and mark_split_part_paid
        $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'split_bill_equally', 'table_id' => 1, 'split_count' => 2,
            ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'mark_split_part_paid', 'table_id' => 1, 'part_number' => 1, 'payment_method' => 'cash',
            ])->assertStatus(200)->assertJson(['ok' => true]);

        // Waiter CAN transfer_table 1 -> 3
        $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'transfer_table', 'table_id' => 1, 'target_table_id' => 3,
            ])->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseHas('bamboo_table_sessions', ['dining_table_id' => 3, 'status' => 'open']);
    }

    public function test_db_utc_timestamps_stay_accurate_when_php_runtime_tz_is_asia_ho_chi_minh(): void
    {
        $prevPhpTz = date_default_timezone_get();
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        try {
            $nowApp = now();
            // Table 1 open 45m -> must NOT trigger 150m overdue; must stay ~45m
            $sessId = DB::table('bamboo_table_sessions')->insertGetId([
                'dining_table_id' => 1,
                'session_code' => 'SS-TZ1',
                'status' => 'open',
                'guest_count' => 4,
                'total_rounds' => 1,
                'subtotal' => 220000,
                'total_amount' => 220000,
                'opened_at' => $nowApp->copy()->subMinutes(45),
                'created_at' => $nowApp->copy()->subMinutes(45),
                'updated_at' => $nowApp,
            ]);
            DB::table('dining_tables')->where('id', 1)->update(['current_status' => 'occupied']);

            $ordId = DB::table('orders')->insertGetId([
                'first_name' => 'Bàn A1', 'last_name' => 'TZ', 'location_id' => 1,
                'dining_table_id' => 1, 'table_session_id' => $sessId, 'round_number' => 1,
                'total_items' => 1, 'order_total' => 220000, 'order_source' => 'pos',
                'order_date' => now('Asia/Ho_Chi_Minh')->toDateString(),
                'order_time' => now('Asia/Ho_Chi_Minh')->subMinutes(5)->format('H:i:s'),
                'created_at' => $nowApp->copy()->subMinutes(5), 'updated_at' => $nowApp,
            ]);
            DB::table('order_menus')->insert([
                'order_id' => $ordId, 'menu_id' => 10, 'name' => 'Mực nướng',
                'quantity' => 1, 'price' => 220000, 'subtotal' => 220000, 'printer_station' => 'kitchen',
            ]);
            DB::table('bamboo_print_jobs')->insert([
                'order_id' => $ordId, 'dining_table_id' => 1, 'station' => 'kitchen',
                'job_type' => 'kitchen_ticket', 'status' => 'pending',
                'created_at' => $nowApp->copy()->subMinutes(5), 'updated_at' => $nowApp,
            ]);

            // Table 2 cleaning 15s -> must NOT auto-clear to available
            DB::table('bamboo_table_sessions')->insert([
                'dining_table_id' => 2, 'session_code' => 'SS-TZ2', 'status' => 'closed',
                'guest_count' => 2, 'opened_at' => $nowApp->copy()->subMinutes(30),
                'closed_at' => $nowApp->copy()->subSeconds(15),
                'cleaning_started_at' => $nowApp->copy()->subSeconds(15),
                'created_at' => $nowApp->copy()->subMinutes(30), 'updated_at' => $nowApp,
            ]);
            DB::table('dining_tables')->where('id', 2)->update(['current_status' => 'cleaning']);

            $sync = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
                ->getJson('/bamboo/api/v1/mobile/sync-delta')
                ->assertStatus(200);
            $byId = collect($sync->json('tables'))->keyBy('id');

            $t1 = $byId[1];
            $this->assertFalse($t1['session']['is_overdue_150']);
            $this->assertGreaterThanOrEqual(44, $t1['session']['minutes_seated']);
            $this->assertLessThanOrEqual(46, $t1['session']['minutes_seated']);
            $pend = $t1['session']['orders_rounds'][0]['print_status']['kitchen']['pending_minutes'];
            $this->assertLessThanOrEqual(6, $pend);
            $this->assertSame('cleaning', $byId[2]['status']);
        } finally {
            date_default_timezone_set($prevPhpTz);
        }
    }

    public function test_review_r1_r3_vn_category_names_clean_item_names_and_kds_vi_only(): void
    {
        // Seed English category + bilingual KDS item + (Depend on Price) menu item
        DB::table('categories')->insert([
            'category_id' => 20, 'name' => 'Seafood', 'printer_station' => 'kitchen', 'priority' => 20, 'status' => 1,
        ]);
        DB::table('menus')->insert([
            'menu_id' => 20, 'menu_name' => 'Lobster (Depend on Price)', 'menu_name_vi' => 'Tôm Hùm',
            'menu_price' => 0, 'printer_station' => 'kitchen', 'menu_status' => 1, 'is_sold_out' => 0,
        ]);
        DB::table('menu_categories')->insert(['menu_id' => 20, 'category_id' => 20]);

        $boot = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->getJson('/bamboo/api/v1/mobile/bootstrap')
            ->assertStatus(200);

        $cat20 = collect($boot->json('categories'))->firstWhere('category_id', 20);
        $this->assertSame('Hải sản', $cat20['name_vi']);

        $menu20 = collect($boot->json('menus'))->firstWhere('menu_id', 20);
        $this->assertSame('Lobster', $menu20['name_en']);
        $this->assertStringNotContainsString('Depend on Price', $menu20['name_en']);

        // Bilingual KDS order row -> Vietnamese only (cut at ' / ')
        $sessId = DB::table('bamboo_table_sessions')->insertGetId([
            'dining_table_id' => 1, 'session_code' => 'SS-R2', 'status' => 'open', 'guest_count' => 2,
            'opened_at' => now()->subMinutes(10), 'created_at' => now()->subMinutes(10), 'updated_at' => now(),
        ]);
        $ordId = DB::table('orders')->insertGetId([
            'first_name' => 'Bàn A1', 'last_name' => 'R2', 'location_id' => 1, 'dining_table_id' => 1,
            'table_session_id' => $sessId, 'round_number' => 1, 'total_items' => 1, 'order_total' => 120000,
            'order_source' => 'pos', 'order_date' => now('Asia/Ho_Chi_Minh')->toDateString(),
            'order_time' => now('Asia/Ho_Chi_Minh')->format('H:i:s'),
        ]);
        DB::table('order_menus')->insert([
            'order_id' => $ordId, 'menu_id' => 10, 'name' => 'Nem Rán Hà Nội / Fried Spring Roll Hanoi',
            'quantity' => 1, 'price' => 120000, 'subtotal' => 120000, 'printer_station' => 'kitchen',
        ]);

        $sync = $this->withHeader('X-Bamboo-Token', self::WAITER_TOKEN)
            ->getJson('/bamboo/api/v1/mobile/sync-delta')
            ->assertStatus(200);

        $kdsOrd = collect($sync->json('active_orders'))->firstWhere('order_id', $ordId);
        $this->assertSame('Nem Rán Hà Nội', $kdsOrd['items'][0]['name']);
        $t1 = collect($sync->json('tables'))->firstWhere('id', 1);
        $this->assertSame('Nem Rán Hà Nội', $t1['session']['orders_rounds'][0]['items'][0]['name']);

        // Confirm v2 blade uses name_vi and "Có khách" transfer label
        $htmlV2 = $this->get('/pos-app?ui=v2')->assertStatus(200)->getContent();
        $this->assertStringContainsString('c.name_vi || c.name', $htmlV2);
        $this->assertStringContainsString("occ ? 'Có khách' : 'Trống'", $htmlV2);
    }
}
