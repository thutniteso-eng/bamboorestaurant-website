<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bamboo\AdminSalesService;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminCancelledReviewTest extends TestCase
{
    private const MGR_TOKEN = 'p054_mgr_token_001';
    private const WAITER_TOKEN = 'p054_waiter_token_002';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('mail.default', 'log');
        DB::purge('sqlite');
        Cache::flush();
        Carbon::setTestNow(Carbon::create(2026, 12, 26, 20, 30, 0, 'Asia/Ho_Chi_Minh'));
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
            'bamboo_staff_shifts',
            'bamboo_expenses',
            'bamboo_expense_categories',
            'bamboo_zreports',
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
            $table->string('name')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('pin_code', 10)->nullable();
            $table->string('pos_role', 32)->default('manager');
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

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name', 50);
            $table->string('table_code', 30)->nullable();
            $table->string('zone_code', 30)->nullable();
            $table->string('zone_name', 50)->nullable();
            $table->string('current_status', 30)->default('available');
            $table->timestamps();
        });

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('session_code', 40)->nullable();
            $table->string('status', 20)->default('open');
            $table->integer('guest_count')->default(2);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('payment_method', 30)->nullable();
            $table->string('bill_lang', 10)->nullable();
            $table->tinyInteger('is_test')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('order_type', 30)->default('dinein');
            $table->date('order_date')->nullable();
            $table->string('order_time', 20)->nullable();
            $table->unsignedInteger('status_id')->default(1);
            $table->decimal('order_total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('order_menus', function (Blueprint $table): void {
            $table->increments('order_menu_id');
            $table->unsignedInteger('order_id');
            $table->unsignedInteger('menu_id')->default(0);
            $table->string('name', 200);
            $table->integer('quantity')->default(1);
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->string('printer_station', 30)->nullable();
            $table->text('comment')->nullable();
            $table->tinyInteger('is_cancelled')->default(0);
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name', 200);
            $table->string('menu_name_vi', 200)->nullable();
            $table->decimal('menu_price', 15, 2)->default(0);
            $table->tinyInteger('menu_status')->default(1);
            $table->string('image_url', 255)->nullable();
            $table->integer('menu_priority')->default(0);
            $table->string('printer_station', 30)->nullable();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name', 100);
            $table->string('name_vi', 100)->nullable();
            $table->string('printer_station', 30)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->integer('priority')->default(0);
        });

        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->unsignedInteger('menu_id');
            $table->unsignedInteger('category_id');
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('station', 30)->default('kitchen');
            $table->string('connection_type', 20)->default('lan');
            $table->string('ip_address', 50)->nullable();
            $table->integer('port')->default(9100);
            $table->string('paper_width', 10)->default('80mm');
            $table->integer('copies')->default(1);
            $table->tinyInteger('is_active')->default(1);
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 30)->default('kitchen');
            $table->string('job_type', 50)->nullable();
            $table->unsignedInteger('printer_id')->nullable();
            $table->string('printer_name', 100)->nullable();
            $table->string('printer_target', 100)->nullable();
            $table->string('connection_type', 20)->default('lan');
            $table->string('paper_width', 10)->default('80mm');
            $table->integer('copies')->default(1);
            $table->integer('attempts')->default(0);
            $table->text('payload')->nullable();
            $table->string('status', 30)->default('pending');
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

        Schema::create('bamboo_staff_shifts', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('status', 20)->default('open');
            $table->decimal('revenue_collected', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('bamboo_payment_corrections', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('table_session_id');
            $table->string('from_method', 30)->nullable();
            $table->string('to_method', 30)->nullable();
            $table->unsignedInteger('admin_user_id')->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_expenses', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('expense_date')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('bamboo_zreports', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('report_date')->nullable();
            $table->decimal('real_revenue', 15, 2)->default(0);
            $table->integer('real_bills_count')->default(0);
            $table->timestamps();
        });
    }

    private function seedFixtures(): void
    {
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Quản lý Lan',
                'username' => 'lan_mgr',
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
                'api_token' => self::MGR_TOKEN,
                'api_token_expires_at' => now()->addDays(7),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 2,
                'name' => 'Phục vụ Huy',
                'username' => 'huy_waiter',
                'pos_role' => 'waiter',
                'super_user' => 0,
                'status' => 1,
                'api_token' => self::WAITER_TOKEN,
                'api_token_expires_at' => now()->addDays(7),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 5, 'name' => 'B5', 'zone_code' => 'B', 'zone_name' => 'Khu B', 'current_status' => 'occupied'],
            ['id' => 7, 'name' => 'B7', 'zone_code' => 'B', 'zone_name' => 'Khu B', 'current_status' => 'occupied'],
            ['id' => 14, 'name' => 'B14', 'zone_code' => 'B', 'zone_name' => 'Khu B', 'current_status' => 'available'],
        ]);

        DB::table('menus')->insert([
            ['menu_id' => 101, 'menu_name' => 'Cá hồng nướng', 'menu_price' => 320000, 'printer_station' => 'kitchen'],
            ['menu_id' => 102, 'menu_name' => 'Bia Sài Gòn', 'menu_price' => 30000, 'printer_station' => 'bar'],
            ['menu_id' => 103, 'menu_name' => 'Khăn lạnh', 'menu_price' => 5000, 'printer_station' => 'none'],
        ]);

        DB::table('bamboo_table_sessions')->insert([
            [
                'id' => 50,
                'dining_table_id' => 5,
                'session_code' => 'TB05-7KQ2M',
                'status' => 'cancelled',
                'guest_count' => 3,
                'subtotal' => 640000,
                'total_amount' => 640000,
                'is_test' => 0,
                'opened_at' => '2026-12-26 18:24:00',
                'closed_at' => '2026-12-26 19:10:00',
            ],
            [
                'id' => 51,
                'dining_table_id' => 7,
                'session_code' => 'TB07-OPEN1',
                'status' => 'open',
                'guest_count' => 4,
                'subtotal' => 700000,
                'total_amount' => 700000,
                'is_test' => 0,
                'opened_at' => '2026-12-26 19:00:00',
                'closed_at' => null,
            ],
            [
                'id' => 52,
                'dining_table_id' => 14,
                'session_code' => 'TB14-TEST1',
                'status' => 'cancelled',
                'guest_count' => 2,
                'subtotal' => 500000,
                'total_amount' => 500000,
                'is_test' => 1,
                'opened_at' => '2026-12-26 17:00:00',
                'closed_at' => '2026-12-26 17:15:00',
            ],
        ]);

        DB::table('orders')->insert([
            ['order_id' => 500, 'table_session_id' => 50, 'order_type' => 'dinein', 'status_id' => 1],
            ['order_id' => 510, 'table_session_id' => 51, 'order_type' => 'dinein', 'status_id' => 1],
            ['order_id' => 511, 'table_session_id' => 51, 'order_type' => 'dinein', 'status_id' => 1],
        ]);

        DB::table('order_menus')->insert([
            ['order_menu_id' => 1, 'order_id' => 500, 'menu_id' => 101, 'name' => 'Cá hồng nướng', 'quantity' => 2, 'price' => 320000, 'subtotal' => 640000],
            ['order_menu_id' => 2, 'order_id' => 510, 'menu_id' => 101, 'name' => 'Cá hồng nướng', 'quantity' => 4, 'price' => 320000, 'subtotal' => 1280000],
            ['order_menu_id' => 3, 'order_id' => 511, 'menu_id' => 102, 'name' => 'Bia Sài Gòn', 'quantity' => 6, 'price' => 30000, 'subtotal' => 180000],
            ['order_menu_id' => 4, 'order_id' => 510, 'menu_id' => 103, 'name' => 'Khăn lạnh', 'quantity' => 4, 'price' => 5000, 'subtotal' => 20000],
        ]);

        // Same state as cancel_table leaves behind: items flagged, subtotal 0
        DB::table('order_menus')->where('order_menu_id', 1)->update([
            'is_cancelled' => 1, 'subtotal' => 0, 'cancelled_by' => 'Lan', 'cancel_reason' => 'Khách bỏ về', 'cancelled_at' => '2026-12-26 19:10:00',
        ]);
        DB::table('order_menus')->insert([
            'order_menu_id' => 5, 'order_id' => 500, 'menu_id' => 102, 'name' => 'Bia Sài Gòn', 'quantity' => 3, 'price' => 30000, 'subtotal' => 0,
            'is_cancelled' => 1, 'cancelled_by' => 'Lan', 'cancel_reason' => 'Khách đổi ý', 'cancelled_at' => '2026-12-26 18:50:00',
        ]);

        // Order 510 has a kitchen ticket; Order 511 was saved without a ticket (AG-P055)
        DB::table('bamboo_print_jobs')->insert([
            [
                'id' => 1,
                'order_id' => 510,
                'dining_table_id' => 7,
                'station' => 'kitchen',
                'job_type' => 'kitchen_ticket',
                'status' => 'completed',
                'created_at' => '2026-12-26 19:01:00',
            ],
        ]);

        DB::table('bamboo_void_logs')->insert([
            [
                'id' => 1,
                'table_session_id' => 51,
                'dining_table_id' => 7,
                'table_name' => 'B7',
                'item_name' => 'Cá hồng nướng',
                'qty_cancelled' => 1,
                'unit_price' => 320000,
                'amount_cancelled' => 320000,
                'cancel_reason' => 'Khách đổi ý',
                'cancelled_by' => 'Lan',
                'created_at' => '2026-12-26 20:12:00',
            ],
            [
                'id' => 2,
                'table_session_id' => 51,
                'dining_table_id' => 7,
                'table_name' => 'B7',
                'item_name' => 'Đậu hũ hành',
                'qty_cancelled' => 1,
                'unit_price' => 80000,
                'amount_cancelled' => 80000,
                'cancel_reason' => 'Bếp làm lâu',
                'cancelled_by' => 'Nhân viên phục vụ',
                'created_at' => '2026-12-24 20:40:00',
            ],
            [
                'id' => 3,
                'table_session_id' => 50,
                'dining_table_id' => 5,
                'table_name' => 'B5',
                'item_name' => '[TOÀN BỘ BÀN] B5',
                'qty_cancelled' => 1,
                'unit_price' => 640000,
                'amount_cancelled' => 640000,
                'cancel_reason' => 'Khách bỏ về',
                'cancelled_by' => 'Lan',
                'created_at' => '2026-12-26 19:10:00',
            ],
            [
                'id' => 4,
                'table_session_id' => 52,
                'dining_table_id' => 14,
                'table_name' => 'B14',
                'item_name' => '[TOÀN BỘ BÀN] B14',
                'qty_cancelled' => 1,
                'unit_price' => 500000,
                'amount_cancelled' => 500000,
                'cancel_reason' => 'Đơn thử',
                'cancelled_by' => 'Lan',
                'created_at' => '2026-12-26 17:15:00',
            ],
        ]);
    }

    public function test_voids_api_separates_items_and_tables_excludes_test_and_filters_person_and_reason(): void
    {
        $res = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->getJson('/bamboo/api/sales/voids?preset=7d&type=item');

        $res->assertStatus(200)->assertJson(['ok' => true]);
        $data = $res->json('data');

        $this->assertSame(2, $data['counts']['items']);
        $this->assertSame(1, $data['counts']['tables']); // is_test=1 session excluded
        $this->assertSame(2, $data['summary']['count']);
        $this->assertEquals(400000, $data['summary']['amount']);
        $this->assertTrue($data['summary']['has_pre_cutoff']);

        // Generic staff normalized to __generic__ / "Tên chung"
        $gen = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->getJson('/bamboo/api/sales/voids?preset=7d&type=item&person=__generic__');
        $gen->assertStatus(200);
        $this->assertCount(1, $gen->json('data.rows'));
        $this->assertSame('Tên chung', $gen->json('data.rows.0.person_label'));
        $this->assertSame('ly_do_khac', $gen->json('data.rows.0.reason_key'));

        // Reason filter
        $doiY = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->getJson('/bamboo/api/sales/voids?preset=7d&type=item&reason=khach_doi_y');
        $doiY->assertStatus(200);
        $this->assertCount(1, $doiY->json('data.rows'));
        $this->assertSame('Cá hồng nướng', $doiY->json('data.rows.0.item_name'));
    }

    public function test_void_detail_and_export_and_overview_parity(): void
    {
        $detail = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->getJson('/bamboo/api/sales/voids/3');
        $detail->assertStatus(200)->assertJson([
            'ok' => true,
            'void' => [
                'table_name' => 'Bàn B5',
                'session_code' => 'TB05-7KQ2M',
                'person_label' => 'Lan',
            ],
        ]);
        // Only what was cancelled with the table; the beer cancelled 20 minutes earlier has its own row.
        $this->assertSame(['Cá hồng nướng'], array_column($detail->json('void.items'), 'name'));
        $this->assertEquals(640000, $detail->json('void.items.0.subtotal'));
        $this->assertEquals(0, $detail->json('void.discount'));

        $missing = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->getJson('/bamboo/api/sales/voids/99999');
        $missing->assertStatus(404);

        $exp = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->get('/bamboo/api/sales/export?tab=dahuy&preset=7d&type=item');
        $exp->assertStatus(200);
        $this->assertStringContainsString('Cá hồng nướng', $exp->getContent());

        /** @var AdminSalesService $svc */
        $svc = app(AdminSalesService::class);
        $ov = $svc->getOverview('this_month');
        $vd = $svc->getVoids(['preset' => 'this_month', 'type' => 'item']);
        $this->assertSame($ov['cards']['voids']['count'], $vd['summary']['all_count']);
        $this->assertEquals($ov['cards']['voids']['amount'], $vd['summary']['all_amount']);
    }

    public function test_voids_endpoints_return_403_without_can_view_reports(): void
    {
        $this->withHeaders(['X-Bamboo-Token' => self::WAITER_TOKEN])
            ->getJson('/bamboo/api/sales/voids?preset=7d')
            ->assertStatus(403);

        $this->withHeaders(['X-Bamboo-Token' => self::WAITER_TOKEN])
            ->getJson('/bamboo/api/sales/voids/3')
            ->assertStatus(403);

        $this->withHeaders(['X-Bamboo-Token' => self::WAITER_TOKEN])
            ->get('/bamboo/api/sales/export?tab=dahuy&preset=7d')
            ->assertStatus(403);
    }

    public function test_update_item_qty_logs_void_and_only_prints_slip_for_ticketed_printable_items(): void
    {
        // 1) Ticketed kitchen item (order_menu_id=2, order_id=510, qty 4 -> 2) => 1 void log + 1 void slip
        $res1 = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'table_id' => 7,
                'action' => 'update_item_qty',
                'order_menu_id' => 2,
                'qty' => 2,
            ]);
        $res1->assertStatus(200)->assertJson(['ok' => true]);

        $log1 = DB::table('bamboo_void_logs')->where('order_id', 510)->where('menu_id', 101)->orderByDesc('id')->first();
        $this->assertNotNull($log1);
        $this->assertSame(2, (int) $log1->qty_cancelled);
        $this->assertEquals(640000, (float) $log1->amount_cancelled);
        $this->assertSame('Giảm số lượng 4 → 2', $log1->cancel_reason);
        $this->assertSame('Quản lý Lan', $log1->cancelled_by);

        $slip1 = DB::table('bamboo_print_jobs')
            ->where('order_id', 510)
            ->where('job_type', 'void_station_ticket')
            ->count();
        $this->assertSame(1, $slip1);

        // 2) Unprinted round (order_menu_id=3, order_id=511, qty 6 -> 4) => 1 void log + 0 void slips!
        $res2 = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'table_id' => 7,
                'action' => 'update_item_qty',
                'order_menu_id' => 3,
                'qty' => 4,
            ]);
        $res2->assertStatus(200)->assertJson(['ok' => true]);

        $log2 = DB::table('bamboo_void_logs')->where('order_id', 511)->where('menu_id', 102)->orderByDesc('id')->first();
        $this->assertNotNull($log2);
        $this->assertSame(2, (int) $log2->qty_cancelled);
        $this->assertSame('Giảm số lượng 6 → 4', $log2->cancel_reason);

        $slip2 = DB::table('bamboo_print_jobs')
            ->where('order_id', 511)
            ->where('job_type', 'void_station_ticket')
            ->count();
        $this->assertSame(0, $slip2);

        // 3) Service item (order_menu_id=4, station=none, qty 4 -> 1) => 1 void log + 0 void slips
        $res3 = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'table_id' => 7,
                'action' => 'update_item_qty',
                'order_menu_id' => 4,
                'qty' => 1,
            ]);
        $res3->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame(1, DB::table('bamboo_print_jobs')->where('job_type', 'void_station_ticket')->count());

        // 4) Increase qty (order_menu_id=2, qty 2 -> 5) => no new void log
        $beforeCnt = DB::table('bamboo_void_logs')->count();
        $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'table_id' => 7,
                'action' => 'update_item_qty',
                'order_menu_id' => 2,
                'qty' => 5,
            ])->assertStatus(200);
        $this->assertSame($beforeCnt, DB::table('bamboo_void_logs')->count());
    }

    public function test_sales_blade_supports_dahuy_tab_and_escapes_xss(): void
    {
        DB::table('bamboo_void_logs')->insert([
            'table_session_id' => 51,
            'dining_table_id' => 7,
            'table_name' => 'B7',
            'item_name' => '<script>alert(1)</script>',
            'qty_cancelled' => 1,
            'unit_price' => 10000,
            'amount_cancelled' => 10000,
            'cancel_reason' => '<b>test</b>',
            'cancelled_by' => '<img src=x>',
            'created_at' => '2026-12-26 20:20:00',
        ]);

        $exp = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->get('/bamboo/api/sales/export?tab=dahuy&preset=7d&type=item');
        $exp->assertStatus(200);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $exp->getContent());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $exp->getContent());

        // Also check sales view renders ?tab=dahuy with active tab button and slsEsc
        $adminUser = \Igniter\User\Models\User::find(1);
        $this->assertNotNull($adminUser);
        AdminAuth::login($adminUser);
        $page = $this->get('/admin/bamboo/sales?tab=dahuy');
        $page->assertStatus(200);
        $page->assertSee('data-tab="dahuy"', false);
        $page->assertSee('slsEsc(', false);
    }

    public function test_person_and_reason_groups_follow_the_ticket(): void
    {
        foreach (['Nhân viên phục vụ', 'Nhân viên', 'Nhân viên POS', 'Bamboo Restaurant', '', null] as $name) {
            $this->assertSame('Tên chung', AdminSalesService::normalizeVoidPerson($name)['label'], (string) $name);
        }
        $this->assertSame('Lan', AdminSalesService::normalizeVoidPerson('Lan')['label']);

        foreach ([
            'Giảm số lượng 6 → 4' => 'giam_so_luong',
            'Xoá món (2 → 0)' => 'giam_so_luong',
            'Khách giảm 1 ly vì say' => 'ly_do_khac',
            'Trùng phiên' => 'bam_nham',
            'Bấm nhầm bàn' => 'bam_nham',
            'Hết nguyên liệu' => 'het_mon',
            'Khách đổi ý / Đổi món khác' => 'khach_doi_y',
            'Khách bỏ về' => 'khach_ve',
            'Nhân viên huỷ' => 'khong_ghi',
            '' => 'khong_ghi',
            'Bếp làm lâu' => 'ly_do_khac',
        ] as $reason => $key) {
            $this->assertSame($key, AdminSalesService::classifyVoidReason($reason)['key'], $reason);
        }
    }

    public function test_table_detail_shows_discount_and_missing_items(): void
    {
        DB::table('bamboo_void_logs')->where('id', 3)->update(['amount_cancelled' => 600000]);
        $svc = app(AdminSalesService::class);
        $this->assertEquals(40000, $svc->getVoidDetail(3)['void']['discount']);
        $this->assertSame(1, $svc->getVoids(['preset' => '7d', 'type' => 'table'])['rows'][0]['dishes_count']);

        DB::table('bamboo_void_logs')->where('id', 3)->update(['table_session_id' => null]);
        $old = $svc->getVoidDetail(3)['void'];
        $this->assertSame([], $old['items']);
        $this->assertSame('Không còn chi tiết món', $old['items_note']);
    }

    public function test_long_list_is_paged_but_totals_and_excel_cover_everything(): void
    {
        for ($i = 0; $i < 105; $i++) {
            DB::table('bamboo_void_logs')->insert([
                'table_session_id' => 51, 'dining_table_id' => 7, 'table_name' => 'B7', 'item_name' => 'Nước dừa', 'qty_cancelled' => 1,
                'unit_price' => 1000, 'amount_cancelled' => 1000, 'cancel_reason' => 'Hết món', 'cancelled_by' => 'Lan', 'created_at' => '2026-12-26 12:00:00',
            ]);
        }
        $svc = app(AdminSalesService::class);
        $p1 = $svc->getVoids(['preset' => 'today', 'type' => 'item', 'reason' => 'het_mon']);
        $p2 = $svc->getVoids(['preset' => 'today', 'type' => 'item', 'reason' => 'het_mon', 'page' => 2]);
        $this->assertSame([100, true, 105], [count($p1['rows']), $p1['has_more'], $p1['summary']['count']]);
        $this->assertSame([5, false, 105], [count($p2['rows']), $p2['has_more'], $p2['summary']['count']]);
        $this->assertEquals(105000, $p1['summary']['amount']);
        $xls = $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])->get('/bamboo/api/sales/export?tab=dahuy&preset=today&type=item&reason=het_mon');
        $this->assertSame(105, substr_count($xls->getContent(), 'Nước dừa'));
    }

    public function test_deleting_an_item_is_logged_and_nothing_changes_when_the_log_fails(): void
    {
        $send = fn (array $body) => $this->withHeaders(['X-Bamboo-Token' => self::MGR_TOKEN])
            ->postJson('/bamboo/api/v1/mobile/tables/action', $body + ['table_id' => 7, 'action' => 'update_item_qty', 'cancelled_by' => 'Người khác']);

        $send(['order_menu_id' => 2, 'qty' => 0])->assertStatus(200);
        $log = DB::table('bamboo_void_logs')->orderByDesc('id')->first();
        $this->assertSame(['Xoá món (4 → 0)', 4, 'Quản lý Lan'], [$log->cancel_reason, (int) $log->qty_cancelled, $log->cancelled_by]);
        $this->assertFalse(DB::table('order_menus')->where('order_menu_id', 2)->exists());

        $send(['order_menu_id' => 1, 'qty' => 1])->assertStatus(404); // already cancelled with its table

        Schema::drop('bamboo_void_logs');
        $send(['order_menu_id' => 3, 'qty' => 1])->assertStatus(500);
        $this->assertSame(6, (int) DB::table('order_menus')->where('order_menu_id', 3)->value('quantity'));
    }
}
