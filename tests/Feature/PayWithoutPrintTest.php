<?php

declare(strict_types=1);

namespace Tests\Feature;

use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PayWithoutPrintTest extends TestCase
{
    private const MGR_TOKEN = 'p053_mgr_token_001';
    private const WAITER_TOKEN = 'p053_waiter_token_002';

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

        $this->createSchema();
        $this->seedData();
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
            'bamboo_service_calls',
            'bamboo_print_jobs',
            'bamboo_void_logs',
            'bamboo_reservations',
            'bamboo_staff_shifts',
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
        ] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('name')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('pin_code', 10)->nullable();
            $table->string('pos_role', 30)->nullable();
            $table->unsignedInteger('user_role_id')->default(1);
            $table->tinyInteger('super_user')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->string('api_token', 120)->nullable();
            $table->timestamp('api_token_expires_at')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('pin_locked_until')->nullable();
            $table->integer('pin_failed_attempts')->default(0);
            $table->timestamps();
        });

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name');
            $table->string('printer_station', 20)->default('kitchen');
            $table->tinyInteger('status')->default(1);
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->decimal('menu_price', 12, 2)->default(0);
            $table->tinyInteger('menu_status')->default(1);
            $table->tinyInteger('is_sold_out')->default(0);
            $table->string('printer_station', 20)->nullable();
        });

        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->unsignedInteger('menu_id');
            $table->unsignedInteger('category_id');
        });

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('zone_name')->default('Trong Nhà');
            $table->string('current_status', 30)->default('available');
            $table->integer('min_capacity')->default(2);
            $table->integer('max_capacity')->default(4);
            $table->integer('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('session_code', 40)->nullable();
            $table->string('status', 20)->default('open');
            $table->integer('guest_count')->default(2);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_status', 20)->default('unpaid');
            $table->decimal('cash_received', 12, 2)->default(0);
            $table->decimal('change_due', 12, 2)->default(0);
            $table->string('bill_lang', 10)->nullable();
            $table->integer('total_rounds')->default(1);
            $table->tinyInteger('is_test')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cleaning_started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->date('order_date')->nullable();
            $table->time('order_time')->nullable();
            $table->integer('round_number')->default(1);
            $table->string('order_type', 20)->default('dine_in');
            $table->decimal('order_total', 12, 2)->default(0);
            $table->string('payment', 30)->nullable();
            $table->integer('status_id')->default(1);
            $table->string('pos_status', 30)->default('new');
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
            $table->string('comment')->nullable();
            $table->tinyInteger('is_custom')->default(0);
            $table->string('printer_station', 20)->default('kitchen');
            $table->tinyInteger('is_cancelled')->default(0);
            $table->string('cancel_reason')->nullable();
            $table->string('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station', 20)->default('kitchen');
            $table->string('ip_address', 50)->default('192.168.1.199');
            $table->integer('port')->default(9100);
            $table->string('paper_width', 10)->default('80mm');
            $table->integer('copies')->default(1);
            $table->tinyInteger('is_enabled')->default(1);
            $table->tinyInteger('is_default')->default(1);
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 20)->default('kitchen');
            $table->string('job_type', 40)->default('kitchen_ticket');
            $table->string('paper_width', 10)->default('80mm');
            $table->string('connection_type', 20)->nullable();
            $table->string('printer_target', 100)->nullable();
            $table->string('status', 20)->default('pending');
            $table->longText('payload')->nullable();
            $table->integer('attempts')->default(0);
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_void_logs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('table_name')->nullable();
            $table->unsignedInteger('menu_id')->nullable();
            $table->string('item_name');
            $table->integer('qty_cancelled')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('amount_cancelled', 12, 2)->default(0);
            $table->string('printer_station', 20)->nullable();
            $table->string('cancel_reason')->nullable();
            $table->string('cancelled_by')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('status', 20)->default('pending');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->string('status', 20)->default('seated');
            $table->date('reservation_date')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_staff_shifts', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('status', 20)->default('open');
            $table->decimal('revenue_collected', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    private function seedData(): void
    {
        $exp = Carbon::now()->addHours(16);
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Quản Lý Lan',
                'username' => 'mgr_lan',
                'email' => 'lan@bamboo.local',
                'pin_code' => '1122',
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
                'api_token' => self::MGR_TOKEN,
                'api_token_expires_at' => $exp,
            ],
            [
                'user_id' => 2,
                'name' => 'Phục Vụ Minh',
                'username' => 'waiter_minh',
                'email' => 'minh@bamboo.local',
                'pin_code' => '3344',
                'pos_role' => 'waiter',
                'super_user' => 0,
                'status' => 1,
                'api_token' => self::WAITER_TOKEN,
                'api_token_expires_at' => $exp,
            ],
        ]);

        DB::table('bamboo_printers')->insert([
            ['id' => 1, 'name' => 'Bếp', 'station' => 'kitchen', 'is_enabled' => 1, 'is_default' => 1],
            ['id' => 2, 'name' => 'Bar', 'station' => 'bar', 'is_enabled' => 1, 'is_default' => 0],
            ['id' => 3, 'name' => 'Thu Ngân', 'station' => 'cashier', 'is_enabled' => 1, 'is_default' => 0],
        ]);

        DB::table('categories')->insert([
            ['category_id' => 1, 'name' => 'Hải sản', 'printer_station' => 'kitchen', 'status' => 1],
        ]);
        DB::table('menus')->insert([
            ['menu_id' => 15, 'menu_name' => 'Grilled Shrimp', 'menu_name_vi' => 'Tôm Nướng', 'menu_price' => 200000, 'printer_station' => 'kitchen'],
        ]);
        DB::table('menu_categories')->insert([
            ['menu_id' => 15, 'category_id' => 1],
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 19, 'name' => 'B19', 'zone_name' => 'Bãi Cát', 'current_status' => 'occupied', 'sort_order' => 19],
            ['id' => 20, 'name' => 'B20', 'zone_name' => 'Bãi Cát', 'current_status' => 'occupied', 'sort_order' => 20],
            ['id' => 21, 'name' => 'B21', 'zone_name' => 'Bãi Cát', 'current_status' => 'occupied', 'sort_order' => 21],
        ]);
    }

    private function seedOpenTable(int $tableId, int $sessionId, int $orderId, int $orderMenuId): void
    {
        DB::table('bamboo_table_sessions')->insert([
            'id' => $sessionId,
            'dining_table_id' => $tableId,
            'session_code' => 'SS-TEST-' . $sessionId,
            'status' => 'open',
            'guest_count' => 2,
            'subtotal' => 200000,
            'discount_amount' => 0,
            'total_amount' => 200000,
            'payment_status' => 'unpaid',
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('orders')->insert([
            'order_id' => $orderId,
            'table_session_id' => $sessionId,
            'dining_table_id' => $tableId,
            'order_date' => now()->toDateString(),
            'order_time' => now()->toTimeString(),
            'round_number' => 1,
            'order_type' => 'dine_in',
            'order_total' => 200000,
            'status_id' => 1,
            'pos_status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_menus')->insert([
            'order_menu_id' => $orderMenuId,
            'order_id' => $orderId,
            'menu_id' => 15,
            'name' => 'Tôm Nướng',
            'quantity' => 1,
            'price' => 200000,
            'subtotal' => 200000,
            'printer_station' => 'kitchen',
            'is_cancelled' => 0,
        ]);
    }

    public function test_checkout_print_receipt_variants_and_reprint_closed_session(): void
    {
        $this->seedOpenTable(19, 101, 201, 301);
        $this->seedOpenTable(20, 102, 202, 302);
        $this->seedOpenTable(21, 103, 203, 303);
        DB::table('bamboo_print_jobs')->insert([
            'order_id' => 201,
            'dining_table_id' => 19,
            'station' => 'kitchen',
            'job_type' => 'kitchen_ticket',
            'status' => 'printed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1) Missing print_receipt => 1 job (backward compat)
        $r1 = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'checkout',
                'table_id' => 19,
                'payment_method' => 'cod',
                'cash_received' => 200000,
                'lang' => 'vi',
            ]);
        $r1->assertStatus(200)->assertJson(['ok' => true, 'session_id' => 101]);
        $this->assertNotNull($r1->json('receipt_job_id'));
        $this->assertNotEmpty($r1->json('receipt_url'));
        $this->assertSame(1, DB::table('bamboo_print_jobs')->where('job_type', 'customer_receipt')->where('dining_table_id', 19)->count());

        // 2) print_receipt: true => 1 job
        $r2 = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'checkout',
                'table_id' => 20,
                'payment_method' => 'card',
                'lang' => 'en',
                'print_receipt' => true,
            ]);
        $r2->assertStatus(200)->assertJson(['ok' => true, 'session_id' => 102]);
        $this->assertNotNull($r2->json('receipt_job_id'));
        $this->assertSame(1, DB::table('bamboo_print_jobs')->where('job_type', 'customer_receipt')->where('dining_table_id', 20)->count());

        // 3) print_receipt: false => 0 jobs, receipt_job_id null, session closed/paid/cleaning
        $r3 = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'checkout',
                'table_id' => 21,
                'payment_method' => 'bank_qr',
                'lang' => 'fr',
                'print_receipt' => false,
            ]);
        $r3->assertStatus(200)->assertJson(['ok' => true, 'session_id' => 103, 'receipt_job_id' => null]);
        $this->assertNotEmpty($r3->json('receipt_url'));
        $this->assertSame(0, DB::table('bamboo_print_jobs')->where('job_type', 'customer_receipt')->where('dining_table_id', 21)->count());

        foreach ([101 => ['cod', 19, 201], 102 => ['card', 20, 202], 103 => ['bank_qr', 21, 203]] as $sid => [$pm, $tid, $oid]) {
            $sess = DB::table('bamboo_table_sessions')->where('id', $sid)->first();
            $this->assertSame('closed', $sess->status);
            $this->assertSame('paid', $sess->payment_status);
            $this->assertSame($pm, $sess->payment_method);
            $this->assertEquals(200000, (float) $sess->total_amount);

            $ord = DB::table('orders')->where('order_id', $oid)->first();
            $this->assertSame(5, (int) $ord->status_id);
            $this->assertSame('completed', $ord->pos_status);

            $tbl = DB::table('dining_tables')->where('id', $tid)->first();
            $this->assertSame('cleaning', $tbl->current_status);
        }

        // 4) Reprint closed session 103 without payment_method => 1 job & payment_method unchanged
        $rep = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/print-jobs/reprint', [
                'type' => 'receipt',
                'session_id' => 103,
                'paper_width' => '80mm',
                'lang' => 'fr',
            ]);
        $rep->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame(1, DB::table('bamboo_print_jobs')->where('job_type', 'customer_receipt')->where('dining_table_id', 21)->count());
        $this->assertSame('bank_qr', DB::table('bamboo_table_sessions')->where('id', 103)->value('payment_method'));
    }

    public function test_add_custom_item_station_and_printer_station_fallback(): void
    {
        $this->seedOpenTable(19, 101, 201, 301);

        // printer_station = bar (no station)
        $rBar = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'add_custom_item',
                'table_id' => 19,
                'name' => 'Sinh tố xoài',
                'price' => 85000,
                'qty' => 1,
                'printer_station' => 'bar',
            ]);
        $rBar->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame('bar', DB::table('order_menus')->where('order_menu_id', $rBar->json('order_menu_id'))->value('printer_station'));
        $this->assertSame('bar', DB::table('bamboo_print_jobs')->where('id', $rBar->json('print_job_id'))->value('station'));

        // printer_station = none (no station)
        $rNone = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'add_custom_item',
                'table_id' => 19,
                'name' => 'Phí mở rượu',
                'price' => 150000,
                'qty' => 1,
                'printer_station' => 'none',
            ]);
        $rNone->assertStatus(200)->assertJson(['ok' => true, 'station' => 'none', 'print_job_id' => null]);

        // printer_station = kitchen (no station)
        $rKit = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'add_custom_item',
                'table_id' => 19,
                'name' => 'Cá nướng theo thời giá',
                'price' => 350000,
                'qty' => 1,
                'printer_station' => 'kitchen',
            ]);
        $rKit->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame('kitchen', DB::table('order_menus')->where('order_menu_id', $rKit->json('order_menu_id'))->value('printer_station'));
        $this->assertSame('kitchen', DB::table('bamboo_print_jobs')->where('id', $rKit->json('print_job_id'))->value('station'));

        // station + station_manual: true overrides service keyword match
        $rManual = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'add_custom_item',
                'table_id' => 19,
                'name' => 'Ghế tắm nắng đặc biệt',
                'price' => 100000,
                'qty' => 1,
                'station' => 'kitchen',
                'station_manual' => true,
            ]);
        $rManual->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame('kitchen', DB::table('order_menus')->where('order_menu_id', $rManual->json('order_menu_id'))->value('printer_station'));
    }

    public function test_cancel_item_and_cancel_table_use_authenticated_staff_name_ignoring_client_spoof(): void
    {
        $this->seedOpenTable(19, 101, 201, 301);
        $this->seedOpenTable(20, 102, 202, 302);
        $this->seedOpenTable(21, 103, 203, 303);
        DB::table('bamboo_print_jobs')->insert([
            'order_id' => 201,
            'dining_table_id' => 19,
            'station' => 'kitchen',
            'job_type' => 'kitchen_ticket',
            'status' => 'printed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Mobile cancel_item: waiter token => 'Phục Vụ Minh', ignoring spoofed cancelled_by
        $mCancel = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'cancel_item',
                'table_id' => 19,
                'order_menu_id' => 301,
                'cancel_qty' => 1,
                'cancel_reason' => 'Khách đổi món',
                'cancelled_by' => 'Fake Staff Name',
            ]);
        $mCancel->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame('Phục Vụ Minh', DB::table('order_menus')->where('order_menu_id', 301)->value('cancelled_by'));
        $this->assertSame('Phục Vụ Minh', DB::table('bamboo_void_logs')->where('table_session_id', 101)->value('cancelled_by'));
        $voidPayload = json_decode((string) DB::table('bamboo_print_jobs')->where('id', $mCancel->json('void_job_id'))->value('payload'), true);
        $this->assertSame('Phục Vụ Minh', $voidPayload['cancelled_by'] ?? null);

        // Desktop /bamboo/api/pos/action cancel_item with X-Bamboo-Token (manager) => 'Quản Lý Lan'
        $dCancel = $this->withHeaders(['Authorization' => '', 'X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/pos/action', [
                'action' => 'cancel_item',
                'table_id' => 20,
                'order_menu_id' => 302,
                'cancel_qty' => 1,
                'cancelled_by' => 'Spoofed Desktop Name',
            ]);
        $dCancel->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame('Quản Lý Lan', DB::table('order_menus')->where('order_menu_id', 302)->value('cancelled_by'));
        $this->assertSame('Quản Lý Lan', DB::table('bamboo_void_logs')->where('table_session_id', 102)->value('cancelled_by'));

        // Desktop /bamboo/api/pos/action cancel_table with X-Bamboo-Token => 'Quản Lý Lan', ignoring staff_name
        $dTable = $this->withHeaders(['Authorization' => '', 'X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/pos/action', [
                'action' => 'cancel_table',
                'table_id' => 21,
                'reason' => 'Nhập nhầm bàn',
                'staff_name' => 'Spoofed Table Staff',
            ]);
        $dTable->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame('Quản Lý Lan', DB::table('order_menus')->where('order_menu_id', 303)->value('cancelled_by'));
        $this->assertSame('Quản Lý Lan', DB::table('bamboo_void_logs')->where('table_session_id', 103)->value('cancelled_by'));
        $this->assertStringContainsString('bởi Quản Lý Lan', (string) DB::table('bamboo_table_sessions')->where('id', 103)->value('notes'));
    }
}
