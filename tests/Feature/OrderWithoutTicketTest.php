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

class OrderWithoutTicketTest extends TestCase
{
    private const MGR_TOKEN = 'p055_mgr_token_001';
    private const QR_TOKEN = 'p055_qr_token_19';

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
            'bamboo_print_jobs',
            'bamboo_void_logs',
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
            $table->string('name_vi')->nullable();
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
            $table->string('zone_name')->default('Bãi Cát');
            $table->string('zone_code', 32)->nullable();
            $table->string('table_code', 32)->nullable();
            $table->integer('capacity')->default(4);
            $table->boolean('is_enabled')->default(true);
            $table->integer('priority')->default(0);
            $table->string('qr_token', 64)->nullable();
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
            $table->integer('total_rounds')->default(0);
            $table->tinyInteger('is_test')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cleaning_started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('customer_id')->nullable();
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->unsignedInteger('address_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->integer('location_id')->default(1);
            $table->longText('cart')->nullable();
            $table->date('order_date')->nullable();
            $table->time('order_time')->nullable();
            $table->tinyInteger('order_time_is_asap')->default(1);
            $table->integer('round_number')->default(1);
            $table->string('order_type', 20)->default('dine_in');
            $table->string('order_source', 20)->default('pos');
            $table->integer('total_items')->default(0);
            $table->text('comment')->nullable();
            $table->decimal('order_total', 12, 2)->default(0);
            $table->string('payment', 30)->nullable();
            $table->integer('status_id')->default(1);
            $table->string('pos_status', 30)->default('new');
            $table->string('invoice_prefix', 30)->nullable();
            $table->timestamp('invoice_date')->nullable();
            $table->string('hash', 64)->nullable();
            $table->integer('processed')->default(1);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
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
            $table->text('option_values')->nullable();
            $table->string('comment')->nullable();
            $table->tinyInteger('is_custom')->default(0);
            $table->string('printer_station', 32)->default('kitchen'); // same default as production
            $table->string('item_status', 32)->default('pending');
            $table->tinyInteger('is_cancelled')->default(0);
            $table->string('cancel_reason')->nullable();
            $table->string('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });

        Schema::create('order_totals', function (Blueprint $table): void {
            $table->increments('order_total_id');
            $table->unsignedInteger('order_id');
            $table->string('code', 30);
            $table->string('title');
            $table->decimal('value', 12, 2)->default(0);
            $table->integer('priority')->default(1);
            $table->tinyInteger('is_summable')->default(0);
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
            $table->string('printer_name')->nullable();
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

        Schema::create('bamboo_staff_shifts', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('status', 20)->default('open');
            $table->integer('orders_handled')->default(0);
            $table->decimal('revenue_collected', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    private function seedData(): void
    {
        $exp = Carbon::now()->addHours(16);
        DB::table('admin_users')->insert([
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
        ]);

        DB::table('bamboo_printers')->insert([
            ['id' => 1, 'name' => 'Bếp', 'station' => 'kitchen', 'is_enabled' => 1, 'is_default' => 1],
            ['id' => 2, 'name' => 'Bar', 'station' => 'bar', 'is_enabled' => 1, 'is_default' => 0],
        ]);

        DB::table('categories')->insert([
            ['category_id' => 1, 'name' => 'Hải sản', 'printer_station' => 'kitchen', 'status' => 1],
            ['category_id' => 2, 'name' => 'Đồ uống', 'printer_station' => 'bar', 'status' => 1],
        ]);
        DB::table('menus')->insert([
            ['menu_id' => 15, 'menu_name' => 'Fried Fries', 'menu_name_vi' => 'Khoai tây chiên', 'menu_price' => 70000, 'printer_station' => 'kitchen'],
            ['menu_id' => 25, 'menu_name' => 'Coconut', 'menu_name_vi' => 'Nước dừa', 'menu_price' => 50000, 'printer_station' => 'bar'],
        ]);
        DB::table('menu_categories')->insert([
            ['menu_id' => 15, 'category_id' => 1],
            ['menu_id' => 25, 'category_id' => 2],
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 19, 'name' => 'B19', 'zone_name' => 'Bãi Cát', 'qr_token' => self::QR_TOKEN, 'current_status' => 'available', 'sort_order' => 19],
            ['id' => 20, 'name' => 'B20', 'zone_name' => 'Bãi Cát', 'qr_token' => 'qr_20', 'current_status' => 'available', 'sort_order' => 20],
        ]);
    }

    public function test_desktop_and_mobile_place_order_print_ticket_variants_and_guest_qr_always_prints(): void
    {
        // Desktop: missing print_ticket => 2 jobs (kitchen + bar)
        $d1 = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/order/place', [
                'order_source' => 'pos',
                'table_id' => 19,
                'items' => [['menu_id' => 15, 'qty' => 1], ['menu_id' => 25, 'qty' => 2]],
            ]);
        $d1->assertStatus(200)->assertJson(['ok' => true, 'round_number' => 1]);
        $this->assertCount(2, $d1->json('print_job_ids'));
        $this->assertSame(2, DB::table('bamboo_print_jobs')->where('order_id', $d1->json('order_id'))->count());

        // Desktop: print_ticket = false => 0 jobs, message 'Đã ghi món vào B19, không in phiếu'
        $d2 = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/order/place', [
                'order_source' => 'pos',
                'table_id' => 19,
                'print_ticket' => false,
                'items' => [['menu_id' => 15, 'qty' => 1], ['menu_id' => 25, 'qty' => 1]],
            ]);
        $d2->assertStatus(200)->assertJson([
            'ok' => true,
            'round_number' => 2,
            'print_job_ids' => [],
            'message' => 'Đã ghi món vào B19, không in phiếu',
        ]);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->where('order_id', $d2->json('order_id'))->count());

        // Mobile API: print_ticket = true => 2 jobs; print_ticket = false => 0 jobs
        $m1 = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/orders/place', [
                'table_id' => 20,
                'print_ticket' => true,
                'items' => [['menu_id' => 15, 'qty' => 1], ['menu_id' => 25, 'qty' => 1]],
            ]);
        $m1->assertStatus(200)->assertJson(['ok' => true, 'round_number' => 1]);
        $this->assertCount(2, $m1->json('print_jobs'));

        $m2 = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/orders/place', [
                'table_id' => 20,
                'print_ticket' => false,
                'items' => [['menu_id' => 15, 'qty' => 2]],
            ]);
        $m2->assertStatus(200)->assertJson([
            'ok' => true,
            'round_number' => 2,
            'print_jobs' => [],
            'message' => 'Đã ghi món vào B20, không in phiếu',
        ]);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->where('order_id', $m2->json('order_id'))->count());

        // Verify session totals on B19: (70k + 100k) + (70k + 50k) = 290k
        $sess19 = DB::table('bamboo_table_sessions')->where('dining_table_id', 19)->first();
        $this->assertEquals(290000, (float) $sess19->total_amount);

        // Guest QR with print_ticket: false => still prints!
        $qr = $this->withHeaders(['Authorization' => '', 'X-Bamboo-Token' => ''])
            ->postJson('/bamboo/api/order/place', [
                'order_source' => 'qr',
                'table_id' => 19,
                'qr_token' => self::QR_TOKEN,
                'print_ticket' => false,
                'items' => [['menu_id' => 15, 'qty' => 1]],
            ]);
        $qr->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertCount(1, $qr->json('print_job_ids'));
        $this->assertSame(1, DB::table('bamboo_print_jobs')->where('order_id', $qr->json('order_id'))->count());
    }

    public function test_print_later_unprinted_round_omits_in_lai_and_cancelled_items_then_second_print_adds_in_lai(): void
    {
        $m = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/orders/place', [
                'table_id' => 19,
                'print_ticket' => false,
                'items' => [['menu_id' => 15, 'qty' => 1], ['menu_id' => 25, 'qty' => 2]],
            ]);
        $orderId = (int) $m->json('order_id');
        $this->assertSame(0, DB::table('bamboo_print_jobs')->where('order_id', $orderId)->count());

        // Cancel Khoai tây chiên (menu_id 15) before printing later
        $omId15 = (int) DB::table('order_menus')->where('order_id', $orderId)->where('menu_id', 15)->value('order_menu_id');
        $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'cancel_item',
                'table_id' => 19,
                'order_menu_id' => $omId15,
                'cancel_qty' => 1,
            ])->assertStatus(200);

        // First print later => only Bar job (cancelled kitchen item omitted), NO 'IN LẠI'
        $p1 = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/print-jobs/reprint', [
                'type' => 'all_stations',
                'order_id' => $orderId,
            ]);
        $p1->assertStatus(200)->assertJson(['ok' => true]);
        $jobs1 = $p1->json('jobs');
        $this->assertCount(1, $jobs1);
        $this->assertSame('bar', $jobs1[0]['station']);
        $this->assertStringNotContainsString('IN LẠI', (string) ($jobs1[0]['payload']['table_name'] ?? ''));

        // Second print => HAS 'IN LẠI'
        $p2 = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/print-jobs/reprint', [
                'type' => 'all_stations',
                'order_id' => $orderId,
            ]);
        $p2->assertStatus(200)->assertJson(['ok' => true]);
        $jobs2 = $p2->json('jobs');
        $this->assertCount(1, $jobs2);
        $this->assertStringContainsString('IN LẠI', (string) ($jobs2[0]['payload']['table_name'] ?? ''));
    }

    public function test_cancel_item_on_unprinted_printed_and_mixed_rounds(): void
    {
        // Table 19: Round 1 unprinted (2x Khoai), cancel 1x => 0 void slips + 1 void_log
        $rUnprinted = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/orders/place', [
                'table_id' => 19,
                'print_ticket' => false,
                'items' => [['menu_id' => 15, 'qty' => 2]],
            ]);
        $omUnprinted = (int) DB::table('order_menus')->where('order_id', $rUnprinted->json('order_id'))->value('order_menu_id');

        $cUnprinted = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'cancel_item',
                'table_id' => 19,
                'order_menu_id' => $omUnprinted,
                'cancel_qty' => 1,
            ]);
        $cUnprinted->assertStatus(200)->assertJson(['ok' => true, 'void_job_id' => null]);
        $this->assertSame(1, DB::table('bamboo_void_logs')->where('dining_table_id', 19)->count());

        // Table 20: Round 1 printed (2x Khoai) + Round 2 unprinted (1x Khoai)
        $rPrinted = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/orders/place', [
                'table_id' => 20,
                'print_ticket' => true,
                'items' => [['menu_id' => 15, 'qty' => 2]],
            ]);
        $rMixedUnprinted = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/orders/place', [
                'table_id' => 20,
                'print_ticket' => false,
                'items' => [['menu_id' => 15, 'qty' => 1]],
            ]);
        $omMixed = (int) DB::table('order_menus')->where('order_id', $rMixedUnprinted->json('order_id'))->value('order_menu_id');

        // Cancel all 3x across mixed rounds => void slip must only have qty_cancelled = 2 (printed round qty)
        $cMixed = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'cancel_item',
                'table_id' => 20,
                'order_menu_id' => $omMixed,
                'cancel_qty' => 3,
            ]);
        $cMixed->assertStatus(200)->assertJson(['ok' => true, 'qty_cancelled' => 3]);
        $voidJobId = (int) $cMixed->json('void_job_id');
        $this->assertGreaterThan(0, $voidJobId);
        $voidPayload = json_decode((string) DB::table('bamboo_print_jobs')->where('id', $voidJobId)->value('payload'), true);
        $this->assertSame(2, (int) ($voidPayload['qty_cancelled'] ?? 0));
    }

    /** @param array<int, array<string, int>> $items */
    private function placeDesktop(int $tableId, array $items, bool $print, string $note = ''): int
    {
        $res = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])->postJson('/bamboo/api/order/place', [
            'order_source' => 'pos', 'table_id' => $tableId, 'print_ticket' => $print, 'order_note' => $note, 'items' => $items,
        ]);
        $res->assertStatus(200)->assertJson(['ok' => true]);

        return (int) $res->json('order_id');
    }

    /** @return array<string, array<string, mixed>> */
    private function polledItems(int $tableId): array
    {
        if (!Schema::hasTable('bamboo_service_calls')) {
            Schema::create('bamboo_service_calls', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('dining_table_id');
                $table->unsignedBigInteger('table_session_id')->nullable();
                $table->string('call_type', 32)->default('waiter');
                $table->string('message')->nullable();
                $table->string('status', 32)->default('pending');
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }
        $res = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])->getJson('/bamboo/api/pos/poll');
        $res->assertStatus(200);
        $table = collect($res->json('tables'))->firstWhere('id', $tableId);

        return collect($table['session']['items'] ?? [])->keyBy('name')->all();
    }

    public function test_desktop_round_keeps_real_station_when_printed_later(): void
    {
        DB::table('categories')->insert(['category_id' => 9, 'name' => 'Dịch vụ', 'printer_station' => 'none', 'status' => 1]);
        DB::table('menus')->insert(['menu_id' => 90, 'menu_name' => 'Rental', 'menu_name_vi' => 'Thuê đồ', 'menu_price' => 100000, 'printer_station' => 'none']);
        DB::table('menu_categories')->insert(['menu_id' => 90, 'category_id' => 9]);

        $orderId = $this->placeDesktop(19, [['menu_id' => 25, 'qty' => 2], ['menu_id' => 90, 'qty' => 1]], false, 'ít đá');
        $this->assertSame('bar', DB::table('order_menus')->where(['order_id' => $orderId, 'menu_id' => 25])->value('printer_station'));
        $this->assertSame('none', DB::table('order_menus')->where(['order_id' => $orderId, 'menu_id' => 90])->value('printer_station'));

        $items = $this->polledItems(19);
        $this->assertTrue($items['Nước dừa / Coconut']['no_print_ticket']);
        $this->assertFalse($items['Thuê đồ / Rental']['no_print_ticket']);

        $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/print-jobs/reprint', ['type' => 'all_stations', 'order_id' => $orderId])
            ->assertStatus(200);
        $jobs = DB::table('bamboo_print_jobs')->where('order_id', $orderId)->get();
        $this->assertSame(['bar'], $jobs->pluck('station')->all());
        $payload = json_decode((string) $jobs[0]->payload, true);
        $this->assertSame('ít đá', $payload['order_note'] ?? null);
        $this->assertFalse($this->polledItems(19)['Nước dừa / Coconut']['no_print_ticket']);
    }

    public function test_printed_custom_item_does_not_hide_unprinted_round(): void
    {
        $orderId = $this->placeDesktop(19, [['menu_id' => 15, 'qty' => 1]], false);
        $res = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'add_custom_item', 'table_id' => 19, 'name' => 'Cơm chiên riêng', 'price' => 60000, 'qty' => 1, 'station' => 'kitchen',
            ]);
        $res->assertStatus(200)->assertJson(['ok' => true]);

        $custom = DB::table('order_menus')->where('order_menu_id', $res->json('order_menu_id'))->first();
        $this->assertNotSame($orderId, (int) $custom->order_id);
        $this->assertSame(2, (int) DB::table('orders')->where('order_id', $custom->order_id)->value('round_number'));
        $this->assertSame(0, DB::table('bamboo_print_jobs')->where('order_id', $orderId)->count());
        $this->assertEquals(130000, (float) DB::table('bamboo_table_sessions')->where('dining_table_id', 19)->value('total_amount'));

        $items = $this->polledItems(19);
        $this->assertTrue($items['Khoai tây chiên / Fried Fries']['no_print_ticket']);
        $this->assertFalse($items['Cơm chiên riêng']['no_print_ticket']);

        // A second printed custom item joins the printed round.
        $again = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'add_custom_item', 'table_id' => 19, 'name' => 'Canh riêng', 'price' => 10000, 'qty' => 1, 'station' => 'kitchen',
            ]);
        $this->assertSame((int) $custom->order_id, (int) DB::table('order_menus')->where('order_menu_id', $again->json('order_menu_id'))->value('order_id'));
    }

    public function test_void_slip_does_not_mark_unprinted_round_as_printed(): void
    {
        $this->placeDesktop(20, [['menu_id' => 15, 'qty' => 2]], true);
        $unprinted = $this->placeDesktop(20, [['menu_id' => 15, 'qty' => 1], ['menu_id' => 25, 'qty' => 1]], false);
        $omId = (int) DB::table('order_menus')->where(['order_id' => $unprinted, 'menu_id' => 15])->value('order_menu_id');

        $void = $this->withHeaders(['Authorization' => 'Bearer ' . self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'cancel_item', 'table_id' => 20, 'order_menu_id' => $omId, 'cancel_qty' => 3,
            ]);
        $this->assertGreaterThan(0, (int) $void->json('void_job_id'));

        $this->assertTrue($this->polledItems(20)['Nước dừa / Coconut']['no_print_ticket']);
    }
}
