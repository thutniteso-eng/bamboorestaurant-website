<?php

declare(strict_types=1);

namespace Tests\Feature;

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

class DeletedInvoicesTest extends TestCase
{
    private const OWNER_TOKEN = 'p056_owner_tok';
    private const CASHIER_TOKEN = 'p056_cashier_tok';
    private const WAITER_TOKEN = 'p056_waiter_tok';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('mail.default', 'log');
        DB::purge('sqlite');
        Cache::flush();
        Carbon::setTestNow(Carbon::create(2026, 12, 27, 10, 0, 0, 'Asia/Ho_Chi_Minh'));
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
            'bamboo_expense_logs',
            'bamboo_expenses',
            'bamboo_expense_categories',
            'bamboo_zreports',
            'bamboo_printers',
            'order_totals',
            'order_menus',
            'orders',
            'bamboo_table_sessions',
            'dining_tables',
            'bamboo_cms_settings',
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
            $table->string('pos_role', 32)->default('manager');
            $table->unsignedInteger('user_role_id')->default(1);
            $table->tinyInteger('super_user')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->string('api_token', 120)->nullable();
            $table->timestamp('api_token_expires_at')->nullable();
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
            $table->string('notes', 255)->nullable();
            $table->string('bill_lang', 10)->nullable();
            $table->tinyInteger('is_test')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('table_session_id')->nullable();
            $table->string('first_name', 100)->nullable();
            $table->string('comment', 255)->nullable();
            $table->string('payment', 30)->nullable();
            $table->string('order_type', 30)->default('dinein');
            $table->unsignedInteger('status_id')->default(1);
            $table->tinyInteger('is_test')->default(0);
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
            $table->tinyInteger('is_cancelled')->default(0);
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('order_totals', function (Blueprint $table): void {
            $table->increments('order_total_id');
            $table->unsignedInteger('order_id');
            $table->string('code', 50);
            $table->decimal('value', 15, 2)->default(0);
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 30)->default('kitchen');
            $table->string('job_type', 50)->nullable();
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

        Schema::create('bamboo_payment_corrections', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('session_id');
            $table->string('from_method', 30)->nullable();
            $table->string('to_method', 30)->nullable();
            $table->unsignedInteger('admin_user_id')->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_expense_categories', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('color', 20)->nullable();
            $table->text('keywords_hint')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('bamboo_expenses', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('expense_code', 40)->nullable();
            $table->date('expense_date')->nullable();
            $table->unsignedInteger('category_id')->nullable();
            $table->string('item_name', 200);
            $table->decimal('quantity', 10, 2)->default(1);
            $table->string('unit', 30)->default('kg');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('vendor_name', 150)->nullable();
            $table->string('payment_method', 30)->default('cash');
            $table->text('note')->nullable();
            $table->string('receipt_image_url', 255)->nullable();
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->string('created_by_name', 100)->nullable();
            $table->unsignedInteger('updated_by_user_id')->nullable();
            $table->string('updated_by_name', 100)->nullable();
            $table->tinyInteger('is_deleted')->default(0);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_expense_logs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('expense_id');
            $table->string('action', 30);
            $table->text('old_values_json')->nullable();
            $table->text('new_values_json')->nullable();
            $table->string('reason', 255)->nullable();
            $table->unsignedInteger('performed_by_user_id')->nullable();
            $table->string('performed_by_name', 100)->nullable();
            $table->string('ip_address', 50)->nullable();
            $table->timestamps();
        });
    }

    private function seedFixtures(): void
    {
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Chủ quán',
                'username' => 'owner',
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
                'api_token' => self::OWNER_TOKEN,
                'api_token_expires_at' => now()->addDays(7),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 2,
                'name' => 'Thu ngân',
                'username' => 'cashier',
                'pos_role' => 'cashier',
                'super_user' => 0,
                'status' => 1,
                'api_token' => self::CASHIER_TOKEN,
                'api_token_expires_at' => now()->addDays(7),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 3,
                'name' => 'Phục vụ',
                'username' => 'waiter',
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
            ['id' => 1, 'name' => 'B9', 'table_code' => 'B9', 'zone_code' => 'B', 'zone_name' => 'Bãi Cát'],
            ['id' => 2, 'name' => 'A3', 'table_code' => 'A3', 'zone_code' => 'A', 'zone_name' => 'Nhà Tre'],
            ['id' => 3, 'name' => 'B19', 'table_code' => 'B19', 'zone_code' => 'B', 'zone_name' => 'Bãi Cát'],
        ]);

        DB::table('bamboo_table_sessions')->insert([
            [
                'id' => 10,
                'dining_table_id' => 1,
                'session_code' => 'TB09-REAL1',
                'status' => 'closed',
                'guest_count' => 4,
                'subtotal' => 1280000,
                'total_amount' => 1280000,
                'payment_method' => 'cod',
                'is_test' => 0,
                'opened_at' => '2026-12-27 08:00:00',
                'closed_at' => '2026-12-27 09:00:00',
            ],
            [
                'id' => 11,
                'dining_table_id' => 2,
                'session_code' => 'TA03-OPEN1',
                'status' => 'open',
                'guest_count' => 2,
                'subtotal' => 300000,
                'total_amount' => 300000,
                'payment_method' => null,
                'is_test' => 0,
                'opened_at' => '2026-12-27 09:30:00',
                'closed_at' => null,
            ],
            [
                'id' => 12,
                'dining_table_id' => 3,
                'session_code' => 'TB19-TEST-CLOSED',
                'status' => 'closed',
                'guest_count' => 1,
                'subtotal' => 70000,
                'total_amount' => 70000,
                'payment_method' => 'cod',
                'is_test' => 1,
                'opened_at' => '2026-12-27 08:15:00',
                'closed_at' => '2026-12-27 08:30:00',
            ],
            [
                'id' => 13,
                'dining_table_id' => 3,
                'session_code' => 'TB19-TEST-OPEN',
                'status' => 'open',
                'guest_count' => 2,
                'subtotal' => 150000,
                'total_amount' => 150000,
                'payment_method' => null,
                'is_test' => 1,
                'opened_at' => '2026-12-27 09:45:00',
                'closed_at' => null,
            ],
        ]);

        DB::table('orders')->insert([
            ['order_id' => 100, 'table_session_id' => 10, 'first_name' => 'Khách', 'comment' => '', 'order_total' => 1280000],
            ['order_id' => 101, 'table_session_id' => 11, 'first_name' => 'test guest', 'comment' => 'test note', 'order_total' => 300000],
            ['order_id' => 102, 'table_session_id' => 12, 'first_name' => 'test', 'comment' => '', 'order_total' => 70000],
        ]);

        DB::table('order_menus')->insert([
            ['order_menu_id' => 1, 'order_id' => 100, 'menu_id' => 1, 'name' => 'Tôm hùm nướng', 'quantity' => 1, 'price' => 1280000, 'subtotal' => 1280000],
            ['order_menu_id' => 2, 'order_id' => 101, 'menu_id' => 2, 'name' => 'Gỏi cuốn', 'quantity' => 2, 'price' => 150000, 'subtotal' => 300000],
            ['order_menu_id' => 3, 'order_id' => 102, 'menu_id' => 3, 'name' => 'Bia Sài Gòn', 'quantity' => 2, 'price' => 35000, 'subtotal' => 70000],
        ]);

        DB::table('order_totals')->insert([
            ['order_total_id' => 1, 'order_id' => 101, 'code' => 'total', 'value' => 300000],
        ]);

        DB::table('bamboo_print_jobs')->insert([
            ['id' => 50, 'order_id' => 101, 'dining_table_id' => 2, 'station' => 'kitchen', 'payload' => '{"note":"test ticket"}', 'status' => 'pending'],
            ['id' => 51, 'order_id' => 101, 'dining_table_id' => 2, 'station' => 'bar', 'payload' => '{"note":"test bar"}', 'status' => 'pending'],
        ]);

        DB::table('bamboo_expense_categories')->insert([
            ['id' => 1, 'name' => 'Hải sản', 'is_active' => 1],
        ]);

        DB::table('bamboo_expenses')->insert([
            [
                'id' => 1,
                'expense_code' => 'EXP-271226-AAA1',
                'expense_date' => '2026-12-27',
                'category_id' => 1,
                'item_name' => 'Tôm sú',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 250000,
                'amount' => 1250000,
                'vendor_name' => 'Chợ Dương Đông',
                'receipt_image_url' => null,
                'created_by_name' => 'Lan',
                'is_deleted' => 0,
                'deleted_at' => null,
                'created_at' => '2026-12-27 08:00:00',
            ],
            [
                'id' => 2,
                'expense_code' => 'EXP-271226-XSS1',
                'expense_date' => '2026-12-26',
                'category_id' => 1,
                'item_name' => "O'Brien <script>alert(1)</script>",
                'quantity' => 2,
                'unit' => 'kg',
                'unit_price' => 100000,
                'amount' => 200000,
                'vendor_name' => 'NCC',
                'receipt_image_url' => '/storage/test-receipt.jpg',
                'created_by_name' => 'Lan',
                'is_deleted' => 1,
                'deleted_at' => '2026-12-27 09:20:00',
                'created_at' => '2026-12-26 10:00:00',
            ],
        ]);

        DB::table('bamboo_expense_logs')->insert([
            [
                'id' => 1,
                'expense_id' => 2,
                'action' => 'deleted',
                'reason' => "Nhập trùng 'phiếu' <script>alert(2)</script>",
                'performed_by_name' => "Lan O'Brien",
                'created_at' => '2026-12-27 09:20:00',
            ],
        ]);
    }

    public function test_delete_session_requires_owner_and_reason_voids_without_erasing_and_refuses_open(): void
    {
        $cashier = User::find(2);
        AdminAuth::login($cashier);
        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'delete_session',
            'session_id' => 10,
            'reason' => 'Test',
        ])->assertStatus(403);

        $owner = User::find(1);
        AdminAuth::login($owner);

        // Missing reason -> 422
        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'delete_session',
            'session_id' => 10,
            'reason' => '   ',
        ])->assertStatus(422);

        // Open session -> 422
        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'delete_session',
            'session_id' => 11,
            'reason' => 'Muốn xoá bàn mở',
        ])->assertStatus(422)->assertJsonFragment(['message' => 'Bàn đang mở, hãy dùng Huỷ bàn trên POS']);

        /** @var AdminSalesService $svc */
        $svc = app(AdminSalesService::class);
        $revBefore = $svc->getOverview('today')['cards']['paid']['value'];
        $this->assertEquals(1280000, $revBefore);

        // Owner deletes closed bill -> kept in DB, 1 log, revenue drops
        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'delete_session',
            'session_id' => 10,
            'reason' => 'Nhập trùng hai lần',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertSame('cancelled', DB::table('bamboo_table_sessions')->where('id', 10)->value('status'));
        $this->assertSame(1, DB::table('orders')->where('table_session_id', 10)->count());
        $this->assertSame(1, DB::table('order_menus')->where('order_id', 100)->count());
        $this->assertSame(1, DB::table('bamboo_void_logs')->where('table_session_id', 10)->count());

        $revAfter = $svc->getOverview('today')['cards']['paid']['value'];
        $this->assertEquals(0, $revAfter);
    }

    public function test_bulk_delete_test_sessions_keeps_rows_and_skips_open_and_real_bills(): void
    {
        $cashier = User::find(2);
        AdminAuth::login($cashier);
        $this->postJson('/bamboo/api/cms/action', ['action' => 'bulk_delete_test_sessions'])->assertStatus(403);

        $owner = User::find(1);
        AdminAuth::login($owner);
        $this->postJson('/bamboo/api/cms/action', ['action' => 'bulk_delete_test_sessions'])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'deleted_count' => 1]);

        $this->assertSame('cancelled', DB::table('bamboo_table_sessions')->where('id', 12)->value('status'));
        $this->assertSame('Dọn đơn thử', DB::table('bamboo_void_logs')->where('table_session_id', 12)->value('cancel_reason'));
        $this->assertSame('open', DB::table('bamboo_table_sessions')->where('id', 13)->value('status'));
        $this->assertSame('closed', DB::table('bamboo_table_sessions')->where('id', 10)->value('status'));
        $this->assertSame(4, DB::table('bamboo_table_sessions')->count());
        $this->assertSame(3, DB::table('orders')->count());
    }

    public function test_delete_print_job_and_clear_print_jobs_never_delete_orders_in_both_copies(): void
    {
        $owner = User::find(1);
        AdminAuth::login($owner);

        // Copy 1: Admin action
        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'delete_print_job',
            'job_id' => 50,
            'delete_order' => true,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertNull(DB::table('bamboo_print_jobs')->where('id', 50)->first());
        $this->assertNotNull(DB::table('orders')->where('order_id', 101)->first());
        $this->assertSame(1, DB::table('order_menus')->where('order_id', 101)->count());
        $this->assertSame(1, DB::table('order_totals')->where('order_id', 101)->count());

        // Copy 2: POS action (clear_print_jobs mode=test)
        $this->postJson('/bamboo/api/pos/action', [
            'action' => 'clear_print_jobs',
            'mode' => 'test',
            'delete_order' => true,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertNull(DB::table('bamboo_print_jobs')->where('id', 51)->first());
        $this->assertNotNull(DB::table('orders')->where('order_id', 101)->first());
        $this->assertSame(1, DB::table('order_menus')->where('order_id', 101)->count());
        $this->assertSame(1, DB::table('order_totals')->where('order_id', 101)->count());
    }

    public function test_update_session_blocks_total_and_discount_changes_and_logs_payment_correction(): void
    {
        $owner = User::find(1);
        AdminAuth::login($owner);

        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'update_session',
            'session_id' => 10,
            'total_amount' => 500000,
        ])->assertStatus(422);

        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'update_session',
            'session_id' => 10,
            'discount_amount' => 100000,
        ])->assertStatus(422);

        $this->assertEquals(1280000, DB::table('bamboo_table_sessions')->where('id', 10)->value('total_amount'));

        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'update_session',
            'session_id' => 10,
            'payment_method' => 'card',
            'reason' => 'Khách quẹt thẻ',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertSame(1, DB::table('bamboo_payment_corrections')->where('session_id', 10)->count());

        // The old edit form always sends the method: the same one again only saves the note
        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'update_session',
            'session_id' => 10,
            'payment_method' => 'bamboo_card',
            'notes' => 'Khách xin hoá đơn',
        ])->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame('Khách xin hoá đơn', DB::table('bamboo_table_sessions')->where('id', 10)->value('notes'));
        $this->assertSame(1, DB::table('bamboo_payment_corrections')->where('session_id', 10)->count());
    }

    public function test_active_count_ignores_search_and_old_pages_send_a_reason(): void
    {
        $url = '/bamboo/api/sales/bills?preset=today';
        $headers = ['X-Bamboo-Token' => self::OWNER_TOKEN];
        $all = $this->withHeaders($headers)->getJson($url)->assertStatus(200)->json('summary');
        $none = $this->withHeaders($headers)->getJson($url . '&q=khongcobannay')->assertStatus(200)->json('summary');
        $this->assertGreaterThan(0, $all['active_count']);
        $this->assertSame(0, $none['count']);
        $this->assertSame($all['active_count'], $none['active_count']);

        foreach (['admin/partials/cms-scripts', 'admin-cms'] as $view) {
            $code = (string) file_get_contents(resource_path("views/bamboo/{$view}.blade.php"));
            $this->assertMatchesRegularExpression("/action: 'delete_session',\\s+session_id: sessionId,\\s+reason: reason/", $code);
            $this->assertStringNotContainsString('discount_amount: discount', $code);
        }
        // escAttr must be defined in every file that uses it
        foreach (['admin/partials/portal-scripts', 'management-portal'] as $view) {
            $code = (string) file_get_contents(resource_path("views/bamboo/{$view}.blade.php"));
            $this->assertStringContainsString('function escAttr(', $code);
            $this->assertStringNotContainsString('${esc(', $code);
        }
    }

    public function test_deleted_bills_api_and_export_and_permissions(): void
    {
        // Waiter lacks can_view_reports -> 403
        $this->withHeaders(['X-Bamboo-Token' => self::WAITER_TOKEN])
            ->getJson('/bamboo/api/sales/deleted-bills?preset=today')
            ->assertStatus(403);

        // Void closed bill 12 (closed at 08:30 today) and insert an older-closed bill voided today
        $owner = User::find(1);
        AdminAuth::login($owner);
        $this->postJson('/bamboo/api/cms/action', [
            'action' => 'delete_session',
            'session_id' => 12,
            'reason' => 'Dọn đơn thử',
        ])->assertStatus(200);

        $res = $this->withHeaders(['X-Bamboo-Token' => self::OWNER_TOKEN])
            ->getJson('/bamboo/api/sales/deleted-bills?preset=today');
        $res->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame(1, $res->json('counts.active'));
        $this->assertSame(1, $res->json('counts.deleted'));
        $this->assertTrue($res->json('rows.0.is_test'));
        $this->assertSame(1, $res->json('page'));
        $this->assertSame(100, $res->json('per_page'));
        $this->assertFalse($res->json('has_more'));

        $exp = $this->withHeaders(['X-Bamboo-Token' => self::OWNER_TOKEN])
            ->get('/bamboo/api/sales/export?tab=hoadon&sub=daxoa&preset=today');
        $exp->assertStatus(200);
        $this->assertStringContainsString('Đơn thử', $exp->getContent());
    }

    public function test_expenses_delete_requires_reason_and_deleted_tab_api_and_xss_escaping(): void
    {
        // Empty reason -> 422
        $this->withHeaders(['X-Bamboo-Token' => self::OWNER_TOKEN])
            ->postJson('/bamboo/api/expenses/1/delete', ['reason' => '   '])
            ->assertStatus(422);

        // Waiter -> 403 on deleted list
        $this->withHeaders(['X-Bamboo-Token' => self::WAITER_TOKEN])
            ->getJson('/bamboo/api/expenses/deleted?preset=this_month')
            ->assertStatus(403);

        // Deleted list includes seeded XSS + apostrophe entry
        $res = $this->withHeaders(['X-Bamboo-Token' => self::OWNER_TOKEN])
            ->getJson('/bamboo/api/expenses/deleted?preset=this_month');
        $res->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame(1, $res->json('summary.count'));
        $this->assertEquals(200000, $res->json('summary.total_amount'));
        $this->assertSame("Lan O'Brien", $res->json('rows.0.deleted_by'));
        $this->assertSame('/storage/test-receipt.jpg', $res->json('rows.0.receipt_image_url'));

        // Excel export escapes <script>
        $exp = $this->withHeaders(['X-Bamboo-Token' => self::OWNER_TOKEN])
            ->get('/bamboo/api/expenses/export?type=deleted&preset=this_month');
        $exp->assertStatus(200);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $exp->getContent());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $exp->getContent());
    }
}
