<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bamboo\AdminReservationService;
use App\Services\Bamboo\AdminSalesService;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QuickServicesTest extends TestCase
{
    private const OWNER_TOKEN = 'p057_owner_tok';
    private const WAITER_TOKEN = 'p057_waiter_tok';
    private const KITCHEN_TOKEN = 'p057_kitchen_tok';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('mail.default', 'log');
        DB::purge('sqlite');
        Cache::flush();
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 10, 20, 0, 'Asia/Ho_Chi_Minh'));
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
        Schema::create('admin_users', function (Blueprint $table): void {
            $table->bigIncrements('user_id');
            $table->string('username')->unique();
            $table->string('name')->nullable();
            $table->string('staff_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('super_user')->default(false);
            $table->string('pos_role')->nullable();
            $table->text('permissions_json')->nullable();
            $table->string('api_token')->nullable();
            $table->timestamp('api_token_expires_at')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->string('pin_code')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->bigIncrements('category_id');
            $table->string('name');
            $table->string('name_vi')->nullable();
            $table->string('printer_station')->default('kitchen');
            $table->boolean('status')->default(true);
            $table->integer('priority')->default(0);
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->bigIncrements('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->text('menu_description')->nullable();
            $table->text('menu_description_vi')->nullable();
            $table->string('shorthand_aliases')->nullable();
            $table->string('image_url')->nullable();
            $table->decimal('menu_price', 12, 2)->default(0);
            $table->boolean('menu_status')->default(true);
            $table->boolean('is_sold_out')->default(false);
            $table->string('printer_station')->default('kitchen');
            $table->integer('menu_priority')->default(0);
            $table->timestamps();
        });

        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->unsignedBigInteger('menu_id');
            $table->unsignedBigInteger('category_id');
        });

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('dining_area_id')->default(1);
            $table->unsignedBigInteger('dining_section_id')->default(1);
            $table->string('name');
            $table->string('table_code')->unique();
            $table->string('qr_token')->nullable();
            $table->string('zone_code')->default('beach');
            $table->string('zone_name')->default('Bãi Cát');
            $table->string('current_status')->default('available');
            $table->string('shape')->default('round');
            $table->integer('min_capacity')->default(2);
            $table->integer('max_capacity')->default(6);
            $table->integer('extra_capacity')->default(2);
            $table->boolean('is_combo')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->integer('priority')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('dining_table_id');
            $table->string('session_code');
            $table->string('status')->default('open');
            $table->string('payment_status')->nullable();
            $table->string('payment_method')->nullable();
            $table->integer('guest_count')->default(1);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('cash_received', 12, 2)->nullable();
            $table->decimal('change_due', 12, 2)->nullable();
            $table->string('bill_lang')->default('vi');
            $table->boolean('is_test')->default(false);
            $table->integer('total_rounds')->default(1);
            $table->text('notes')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('order_id');
            $table->unsignedBigInteger('table_session_id')->nullable();
            $table->unsignedBigInteger('dining_table_id')->nullable();
            $table->date('order_date')->nullable();
            $table->time('order_time')->nullable();
            $table->integer('round_number')->default(1);
            $table->string('order_type')->default('dine_in');
            $table->decimal('order_total', 12, 2)->default(0);
            $table->integer('status_id')->default(1);
            $table->string('order_source')->nullable();
            $table->boolean('is_test')->default(false);
            $table->timestamps();
        });

        Schema::create('order_menus', function (Blueprint $table): void {
            $table->bigIncrements('order_menu_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('menu_id')->default(0);
            $table->string('name');
            $table->integer('quantity')->default(1);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_cancelled')->default(false);
            $table->string('printer_station')->default('kitchen');
            $table->text('comment')->nullable();
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('dining_table_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('station')->default('cashier');
            $table->string('job_type')->default('customer_receipt');
            $table->string('paper_width')->default('80mm');
            $table->string('connection_type')->nullable();
            $table->string('printer_target')->nullable();
            $table->string('status')->default('pending');
            $table->integer('attempts')->default(0);
            $table->longText('payload')->nullable();
            $table->longText('payload_json')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_void_logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('table_session_id')->nullable();
            $table->unsignedBigInteger('dining_table_id')->nullable();
            $table->string('table_name')->nullable();
            $table->string('item_name')->nullable();
            $table->integer('qty_cancelled')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('amount_cancelled', 12, 2)->default(0);
            $table->string('printer_station')->default('kitchen');
            $table->string('cancel_reason')->nullable();
            $table->string('cancelled_by')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_payment_corrections', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('session_id');
            $table->string('from_method')->nullable();
            $table->string('to_method');
            $table->unsignedBigInteger('admin_user_id')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('assigned_table_id')->nullable();
            $table->date('reservation_date')->nullable();
            $table->string('reservation_time')->nullable();
            $table->string('status')->default('pending');
            $table->integer('guests')->default(2);
            $table->timestamps();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('dining_table_id');
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('bamboo_expenses', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->date('expense_date');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->boolean('is_deleted')->default(false);
            $table->timestamps();
        });

        // Run AG-P057 migration
        $migration = require base_path('database/migrations/2026_12_28_000001_create_agp057_quick_services_tables.php');
        $migration->up();
    }

    private function seedFixtures(): void
    {
        $now = now();
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'username' => 'owner',
                'name' => 'Minh Quân',
                'staff_name' => 'Minh Quân',
                'status' => 1,
                'super_user' => 1,
                'pos_role' => 'manager',
                'api_token' => self::OWNER_TOKEN,
                'api_token_expires_at' => $now->copy()->addHours(12),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 2,
                'username' => 'waiter1',
                'name' => 'Lan',
                'staff_name' => 'Lan',
                'status' => 1,
                'super_user' => 0,
                'pos_role' => 'waiter',
                'api_token' => self::WAITER_TOKEN,
                'api_token_expires_at' => $now->copy()->addHours(12),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 3,
                'username' => 'kitchen1',
                'name' => 'Bếp',
                'staff_name' => 'Bếp',
                'status' => 1,
                'super_user' => 0,
                'pos_role' => 'kitchen',
                'api_token' => self::KITCHEN_TOKEN,
                'api_token_expires_at' => $now->copy()->addHours(12),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('categories')->insert([
            'category_id' => 11,
            'name' => 'Dịch vụ khác',
            'name_vi' => 'Dịch vụ khác',
            'printer_station' => 'none',
            'status' => 1,
            'priority' => 99,
        ]);

        DB::table('menus')->insert([
            [
                'menu_id' => 70,
                'menu_name' => 'SUP rental',
                'menu_name_vi' => 'Thuê SUP',
                'menu_price' => 100000,
                'menu_status' => 1,
                'is_sold_out' => 0,
                'printer_station' => 'none',
                'menu_priority' => 93,
            ],
            [
                'menu_id' => 71,
                'menu_name' => 'Hidden service',
                'menu_name_vi' => 'Dịch vụ ẩn',
                'menu_price' => 80000,
                'menu_status' => 0,
                'is_sold_out' => 0,
                'printer_station' => 'none',
                'menu_priority' => 94,
            ],
        ]);
        DB::table('menu_categories')->insert([
            ['menu_id' => 70, 'category_id' => 11],
            ['menu_id' => 71, 'category_id' => 11],
        ]);

        // Re-run migration to verify idempotency and seed menu items
        $migration = require base_path('database/migrations/2026_12_28_000001_create_agp057_quick_services_tables.php');
        $migration->up();
        $migration->up();

        DB::table('dining_tables')->insert([
            [
                'id' => 101,
                'name' => 'Bàn B1',
                'table_code' => 'B1',
                'zone_code' => 'beach',
                'zone_name' => 'Bãi Cát',
                'is_enabled' => 1,
                'priority' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 102,
                'name' => 'Bàn A1',
                'table_code' => 'A1',
                'zone_code' => 'indoor',
                'zone_name' => 'Trong Nhà',
                'is_enabled' => 1,
                'priority' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // Open session on B1
        DB::table('bamboo_table_sessions')->insert([
            'id' => 10,
            'dining_table_id' => 101,
            'session_code' => 'SS-B1-OPEN',
            'status' => 'open',
            'guest_count' => 2,
            'subtotal' => 200000,
            'discount_amount' => 0,
            'total_amount' => 200000,
            'is_test' => 0,
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('orders')->insert([
            'order_id' => 100,
            'table_session_id' => 10,
            'dining_table_id' => 101,
            'order_date' => $now->toDateString(),
            'order_time' => $now->toTimeString(),
            'round_number' => 1,
            'order_type' => 'dine_in',
            'order_total' => 200000,
            'status_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('order_menus')->insert([
            'order_id' => 100,
            'menu_id' => 0,
            'name' => 'Cơm chiên hải sản',
            'quantity' => 1,
            'price' => 200000,
            'subtotal' => 200000,
            'is_custom' => 0,
            'is_cancelled' => 0,
            'printer_station' => 'kitchen',
        ]);

        // Closed real table session on A1 for overview comparisons
        DB::table('bamboo_table_sessions')->insert([
            'id' => 11,
            'dining_table_id' => 102,
            'session_code' => 'SS-A1-CLOSED',
            'status' => 'closed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'guest_count' => 4,
            'subtotal' => 400000,
            'discount_amount' => 0,
            'total_amount' => 400000,
            'is_test' => 0,
            'opened_at' => $now->copy()->subHour(),
            'closed_at' => $now->copy()->subMinutes(10),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_migration_is_idempotent_and_khachle_hidden_everywhere(): void
    {
        $this->assertSame(1, DB::table('dining_tables')->where('table_code', 'KHACHLE')->count());
        $this->assertSame(1, DB::table('bamboo_quick_services')->where('menu_id', 70)->count());
        $this->assertSame(1, DB::table('bamboo_quick_services')->where('name', 'Massage')->count());
        $this->assertSame(1, DB::table('bamboo_quick_services')->where('name', 'Thuốc lá')->count());

        // Hidden menu (menu_status=0) is omitted from POS list
        $posRes = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->getJson('/bamboo/api/pos/quick-services');
        $posRes->assertOk();
        $names = array_column($posRes->json('items'), 'name');
        $this->assertContains('Thuê SUP', $names);
        $this->assertContains('Massage', $names);
        $this->assertNotContains('Dịch vụ ẩn', $names);

        // Bootstrap excludes KHACHLE from tables & count
        $boot = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->getJson('/bamboo/api/v1/mobile/bootstrap');
        $boot->assertOk();
        $bootCodes = array_column($boot->json('tables'), 'table_code');
        $this->assertNotContains('KHACHLE', $bootCodes);

        // AdminReservationService excludes KHACHLE
        $resTables = app(AdminReservationService::class)->getFreeTablesForSlot('2026-12-28', '18:00');
        $this->assertFalse(in_array('KHACHLE', array_column($resTables, 'table_code'), true));

        // KHACHLE cannot be enabled, renamed or deleted
        $khachLeId = (int) DB::table('dining_tables')->where('table_code', 'KHACHLE')->value('id');
        $owner = new User(['user_id' => 1, 'username' => 'owner', 'super_user' => 1, 'status' => 1]);
        AdminAuth::login($owner);

        $this->postJson('/bamboo/api/cms/action', ['action' => 'toggle_table_enabled', 'table_id' => $khachLeId, 'is_enabled' => 1])->assertStatus(422);
        $this->postJson('/bamboo/api/cms/action', ['action' => 'update_table_qr_info', 'table_id' => $khachLeId, 'name' => 'Hack'])->assertStatus(422);
        $this->postJson('/bamboo/api/cms/action', ['action' => 'delete_table', 'table_id' => $khachLeId])->assertStatus(422);
    }

    public function test_walk_in_sale_idempotency_permissions_and_receipt(): void
    {
        $supId = (int) DB::table('bamboo_quick_services')->where('menu_id', 70)->value('id');

        // Kitchen role -> 403
        $this->withHeaders(['Authorization' => 'Bearer ' . self::KITCHEN_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'walk_in',
                'payment_method' => 'cash',
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
            ])->assertStatus(403);

        // Missing payment_method -> 422
        $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'walk_in',
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
            ])->assertStatus(422);

        // Tampered fixed price ignored; no print_receipt -> 0 print jobs
        $ref = 'uuid-walkin-1';
        $res1 = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'walk_in',
                'payment_method' => 'cash',
                'cash_received' => 250000,
                'print_receipt' => false,
                'client_ref' => $ref,
                'items' => [['quick_service_id' => $supId, 'qty' => 2, 'price' => 1]],
            ]);
        $res1->assertOk()->assertJsonPath('total_amount', 200000);
        $sessId1 = (int) $res1->json('session_id');
        $sess1 = DB::table('bamboo_table_sessions')->where('id', $sessId1)->first();
        $this->assertSame('closed', $sess1->status);
        $this->assertSame('Dịch vụ · Lan', $sess1->notes);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->count());

        // Same client_ref twice -> returns first result, sells nothing twice
        $resReplay = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'walk_in',
                'payment_method' => 'cash',
                'print_receipt' => false,
                'client_ref' => $ref,
                'items' => [['quick_service_id' => $supId, 'qty' => 2]],
            ]);
        $resReplay->assertOk()->assertJsonPath('session_id', $sessId1)->assertJsonPath('idempotent_replay', true);

        // Second walk-in with print_receipt=true -> 2nd bill + 1 cashier receipt job titled Khách lẻ
        $res2 = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'walk_in',
                'payment_method' => 'bank_qr',
                'print_receipt' => true,
                'client_ref' => 'uuid-walkin-2',
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
            ]);
        $res2->assertOk();
        $this->assertNotSame($sessId1, (int) $res2->json('session_id'));
        $this->assertSame(1, DB::table('bamboo_print_jobs')->where('station', 'cashier')->where('job_type', 'customer_receipt')->count());
        $this->assertSame(0, DB::table('bamboo_print_jobs')->whereIn('station', ['kitchen', 'bar'])->count());
    }

    public function test_add_to_open_and_closed_table_and_overview_metrics(): void
    {
        $supId = (int) DB::table('bamboo_quick_services')->where('menu_id', 70)->value('id');

        // Open table B1 -> total increases, 0 station tickets
        $resOpen = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'table',
                'table_id' => 101,
                'client_ref' => 'uuid-tbl-1',
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
            ]);
        $resOpen->assertOk()->assertJsonPath('total_amount', 300000);
        $this->assertSame(0, DB::table('bamboo_print_jobs')->count());

        // Closed table A1 -> 422 "Bàn này đã đóng"
        $resClosed = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'table',
                'table_id' => 102,
                'client_ref' => 'uuid-tbl-2',
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
            ]);
        $resClosed->assertStatus(422)->assertJsonPath('message', 'Bàn này đã đóng');

        // Create a walk-in bill of 100.000 đ -> overview revenue=500.000, bills_count=1 (only A1), area_mix includes Khách lẻ
        $walkInRes = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'walk_in',
                'payment_method' => 'card',
                'print_receipt' => false,
                'client_ref' => 'uuid-walkin-overview',
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
            ]);
        $walkInRes->assertOk();
        $walkInSessId = (int) $walkInRes->json('session_id');

        $salesService = app(AdminSalesService::class);
        $overview = $salesService->getOverview('today');
        $this->assertEquals(500000.0, (float) $overview['cards']['paid']['value']);
        $this->assertSame(1, (int) $overview['cards']['bills']['count']);
        $this->assertEquals(400000.0, (float) $overview['cards']['bills']['avg_per_bill']);
        $areaKeys = array_column($overview['area_mix'], 'key');
        $this->assertContains('walk_in', $areaKeys);

        // Voiding walk-in bill keeps it in "Đã xoá"
        $owner = DB::table('admin_users')->where('user_id', 1)->first();
        $voidRes = $salesService->voidClosedBill($walkInSessId, 'Khách đổi ý', $owner);
        $this->assertTrue($voidRes['ok']);
        $deleted = $salesService->getDeletedBills(['preset' => 'today']);
        $this->assertSame(1, count($deleted['rows']));
        $this->assertSame('Khách lẻ', $deleted['rows'][0]['table_name']);
    }

    public function test_changed_sale_with_a_used_client_ref_is_refused(): void
    {
        $supId = (int) DB::table('bamboo_quick_services')->where('menu_id', 70)->value('id');
        $sell = fn (array $extra) => $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', array_merge([
                'client_ref' => 'uuid-lost-answer',
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
                'expected_total' => 100000,
            ], $extra));

        // The page shows another price than the server: nothing is sold
        $sell(['target' => 'walk_in', 'payment_method' => 'cash', 'expected_total' => 90000])->assertStatus(409);
        $this->assertSame(0, DB::table('bamboo_quick_service_refs')->count());

        $first = $sell(['target' => 'table', 'table_id' => 101])->assertOk();
        $sell(['target' => 'table', 'table_id' => 101])->assertOk()->assertJsonPath('idempotent_replay', true);

        // Same ref, but now another target or another amount: refused, never reported as done
        $sell(['target' => 'walk_in', 'payment_method' => 'cash'])->assertStatus(409);
        $sell(['target' => 'table', 'table_id' => 102])->assertStatus(409);
        $sell(['target' => 'table', 'table_id' => 101, 'expected_total' => 200000, 'items' => [['quick_service_id' => $supId, 'qty' => 2]]])->assertStatus(409);
        $this->assertSame(1, DB::table('bamboo_quick_service_refs')->count());
        $this->assertEquals($first->json('total_amount'), DB::table('bamboo_table_sessions')->where('id', $first->json('session_id'))->value('total_amount'));
    }

    public function test_walk_in_cash_uses_the_checkout_code_and_shows_in_the_owner_dashboard(): void
    {
        $supId = (int) DB::table('bamboo_quick_services')->where('menu_id', 70)->value('id');
        $res = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/sell', [
                'target' => 'walk_in', 'payment_method' => 'cash', 'cash_received' => 200000,
                'items' => [['quick_service_id' => $supId, 'qty' => 1]],
            ])->assertOk();
        $session = DB::table('bamboo_table_sessions')->where('id', $res->json('session_id'))->first();
        $this->assertSame('cod', $session->payment_method);
        $this->assertEquals(100000, $session->change_due);

        $method = new \ReflectionMethod(\App\Services\Bamboo\OwnerDashboardService::class, 'formatAreaMix');
        $entry = fn (string $key, string $label, float $revenue, int $count) => ['key' => $key, 'label' => $label, 'revenue' => $revenue, 'bills_count' => $count];
        $areas = [
            'indoor' => $entry('indoor', 'Nhà tre', 0.0, 0),
            'beach' => $entry('beach', 'Bãi cát', 0.0, 0),
            'walk_in' => $entry('walk_in', 'Khách lẻ', 100000.0, 1),
            'other' => $entry('other', 'Khác', 0.0, 0),
        ];
        $mix = $method->invoke(app(\App\Services\Bamboo\OwnerDashboardService::class), $areas, 100000.0);
        $this->assertSame(['indoor', 'beach', 'walk_in'], array_column($mix, 'key'));
    }

    public function test_save_tile_idempotency_xss_escaping_and_bill_events(): void
    {
        // Save tile with apostrophe & <script> twice (case-insensitive) -> 1 row
        $xssName = "Gửi xe 'VIP' <script>alert(1)</script>";
        $s1 = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/save', ['name' => $xssName, 'price' => 15000]);
        $s1->assertOk()->assertJsonPath('reused', false);
        $tileId = (int) $s1->json('tile.id');

        $s2 = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->postJson('/bamboo/api/pos/quick-services/save', ['name' => mb_strtolower($xssName, 'UTF-8'), 'price' => 15000]);
        $s2->assertOk()->assertJsonPath('reused', true)->assertJsonPath('tile.id', $tileId);

        // Hidden tile not returned in POS list
        $this->withHeaders(['Authorization' => 'Bearer ' . self::OWNER_TOKEN])
            ->postJson('/bamboo/api/admin/quick-services/save', ['id' => $tileId, 'is_enabled' => 0])->assertOk();
        $posList = $this->withHeaders(['Authorization' => 'Bearer ' . self::WAITER_TOKEN])
            ->getJson('/bamboo/api/pos/quick-services')->json('items');
        $this->assertFalse(in_array($tileId, array_column($posList, 'id'), true));

        // Bill events: toggleSalesBillTest, update_session, mark_all_current_as_test
        $this->withHeaders(['Authorization' => 'Bearer ' . self::OWNER_TOKEN])
            ->postJson('/bamboo/api/sales/bills/11/toggle-test', ['is_test' => true])->assertOk();
        $this->assertSame(1, DB::table('bamboo_bill_events')->where('session_id', 11)->where('action', 'marked_test')->count());

        $detail = app(AdminSalesService::class)->getBillDetail(11);
        $this->assertSame('Đơn thử · Minh Quân · 10:20 · 28/12', $detail['bill']['test_label']);

        $this->postJson('/bamboo/api/cms/action', ['action' => 'update_session', 'session_id' => 11, 'is_test' => 0])->assertOk();
        $this->assertSame(1, DB::table('bamboo_bill_events')->where('session_id', 11)->where('action', 'marked_real')->count());

        // mark_all_current_as_test: non-owner -> 403, owner -> 200 + event
        $owner = new User(['user_id' => 1, 'username' => 'owner', 'super_user' => 1, 'status' => 1]);
        AdminAuth::logout();
        $waiter = new User(['user_id' => 2, 'username' => 'waiter1', 'super_user' => 0, 'status' => 1]);
        AdminAuth::login($waiter);
        $this->postJson('/bamboo/api/cms/action', ['action' => 'mark_all_current_as_test'])->assertStatus(403);

        AdminAuth::login($owner);
        $this->postJson('/bamboo/api/cms/action', ['action' => 'mark_all_current_as_test'])->assertOk();
        $this->assertSame(2, DB::table('bamboo_bill_events')->where('session_id', 11)->where('action', 'marked_test')->count());
    }
}
