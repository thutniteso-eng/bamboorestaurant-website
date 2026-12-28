<?php

declare(strict_types=1);

namespace Tests\Feature;

use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RevenueOwnerOnlyTest extends TestCase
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
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 16, 10, 0, 'Asia/Ho_Chi_Minh'));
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
            'bamboo_kds_notifications',
            'bamboo_staff_shifts',
            'bamboo_print_jobs',
            'bamboo_printers',
            'bamboo_cms_settings',
            'bamboo_wifi_networks',
            'bamboo_service_calls',
            'bamboo_reservations',
            'bamboo_waitlist',
            'bamboo_customers',
            'bamboo_expense_categories',
            'bamboo_expenses',
            'bamboo_zreports',
            'bamboo_void_logs',
            'order_totals',
            'order_menus',
            'orders',
            'bamboo_table_sessions',
            'dining_tables',
            'menu_categories',
            'categories',
            'menus',
            'admin_users',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('username')->nullable();
            $table->string('telephone')->nullable();
            $table->string('password')->nullable();
            $table->string('pin_code', 16)->nullable();
            $table->unsignedInteger('pin_failed_attempts')->default(0);
            $table->timestamp('pin_locked_until')->nullable();
            $table->string('api_token', 120)->nullable();
            $table->timestamp('api_token_expires_at')->nullable();
            $table->string('pos_role', 32)->default('waiter');
            $table->string('avatar_color', 20)->nullable();
            $table->text('permissions_json')->nullable();
            $table->tinyInteger('super_user')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('is_activated')->default(1);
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

        Schema::create('bamboo_wifi_networks', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('ssid');
            $table->string('password')->nullable();
            $table->string('security_type', 20)->default('WPA');
            $table->tinyInteger('is_active')->default(1);
            $table->integer('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_area_id')->default(1);
            $table->string('name');
            $table->string('table_code', 32)->nullable();
            $table->string('qr_token', 64)->nullable();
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
            $table->string('bill_lang', 10)->nullable();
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
            $table->string('order_type')->default('dine_in');
            $table->string('order_source', 32)->default('pos');
            $table->string('staff_name', 120)->nullable();
            $table->unsignedInteger('round_number')->default(1);
            $table->time('order_time')->default('16:00:00');
            $table->date('order_date')->default('2026-12-17');
            $table->decimal('order_total', 15, 4)->default(0);
            $table->integer('total_items')->default(1);
            $table->string('payment')->nullable();
            $table->text('comment')->nullable();
            $table->integer('status_id')->default(1);
            $table->tinyInteger('is_test')->default(0);
            $table->string('pos_status', 32)->default('confirmed');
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
            $table->string('item_status', 32)->default('preparing');
            $table->string('printer_station', 32)->default('kitchen');
            $table->tinyInteger('is_cancelled')->default(0);
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station', 32)->default('cashier');
            $table->string('connection_type', 32)->default('usb');
            $table->string('paper_width', 16)->default('80mm');
            $table->integer('copies')->default(1);
            $table->tinyInteger('is_default')->default(1);
            $table->tinyInteger('is_enabled')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id')->default(1);
            $table->string('call_type', 40)->default('waiter');
            $table->text('message')->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('reservation_code', 32)->default('BB-RES');
            $table->string('customer_name')->default('Guest');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('locale', 10)->default('vi');
            $table->integer('guest_count')->default(2);
            $table->integer('adults')->default(2);
            $table->integer('kids')->default(0);
            $table->string('reservation_date', 20)->default('2026-12-17');
            $table->string('reservation_time', 20)->default('18:00');
            $table->string('preferred_zone', 32)->default('indoor');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->text('preorder_json')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_kds_notifications', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamps();
        });

        Schema::create('bamboo_staff_shifts', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('status', 20)->default('open');
            $table->decimal('revenue_collected', 12, 2)->default(0);
            $table->timestamps();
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

        Schema::create('bamboo_zreports', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('report_date');
            $table->decimal('real_revenue', 15, 2)->default(0);
            $table->tinyInteger('sent_to_telegram')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_void_logs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 32)->default('kitchen');
            $table->string('job_type', 32)->default('kitchen_ticket');
            $table->string('paper_width', 16)->default('80mm');
            $table->string('connection_type', 32)->default('usb');
            $table->string('printer_name', 120)->nullable();
            $table->integer('copies')->default(1);
            $table->text('payload')->default('{}');
            $table->string('status', 32)->default('pending');
            $table->string('claimed_by_device', 120)->nullable();
            $table->integer('attempts')->default(0);
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });
    }

    private function seedFixtures(): void
    {
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Owner Manager',
                'username' => 'owner_test',
                'email' => 'owner@example.com',
                'password' => Hash::make('OwnerSecret!123'),
                'pin_code' => '7482',
                'api_token' => 'owner-token-initial',
                'api_token_expires_at' => now()->addHours(16),
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
                'is_activated' => 1,
                'permissions_json' => json_encode(['can_manage_staff' => true, 'can_checkout' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 2,
                'name' => 'Cashier One',
                'username' => 'cashier_test',
                'email' => 'cashier@example.com',
                'password' => Hash::make('CashierSecret!123'),
                'pin_code' => '8391',
                'api_token' => 'cashier-token-initial',
                'api_token_expires_at' => now()->addHours(16),
                'pos_role' => 'cashier',
                'super_user' => 0,
                'status' => 1,
                'is_activated' => 1,
                'permissions_json' => json_encode(['can_checkout' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 3,
                'name' => 'Waiter One',
                'username' => 'waiter_test',
                'email' => 'waiter@example.com',
                'password' => Hash::make('WaiterSecret!123'),
                'pin_code' => '9104',
                'api_token' => 'waiter-token-initial',
                'api_token_expires_at' => now()->addHours(16),
                'pos_role' => 'waiter',
                'super_user' => 0,
                'status' => 1,
                'is_activated' => 1,
                'permissions_json' => json_encode(['can_order' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 6,
                'name' => 'Printer Relay',
                'username' => 'print_relay',
                'email' => 'relay@example.com',
                'password' => Hash::make('RelaySecret!123'),
                'pin_code' => '6259',
                'api_token' => 'relay-token-persistent',
                'api_token_expires_at' => null,
                'pos_role' => 'kitchen',
                'super_user' => 0,
                'status' => 1,
                'is_activated' => 1,
                'permissions_json' => json_encode(['can_manage_kds' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'wifi_ssid', 'value' => 'Bamboo_Guest_Test', 'group' => 'general'],
            ['key' => 'wifi_password', 'value' => 'CmsWifi999', 'group' => 'general'],
        ]);

        DB::table('dining_tables')->insert([
            'id' => 1,
            'name' => 'Bàn C1',
            'table_code' => 'C1',
            'qr_token' => 'guest-qr-c1-only',
            'zone_code' => 'beach',
            'zone_name' => 'Bãi Cát',
            'current_status' => 'occupied',
            'is_enabled' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('bamboo_table_sessions')->insert([
            'id' => 10,
            'dining_table_id' => 1,
            'session_code' => 'BB-SEC-010',
            'status' => 'closed',
            'guest_count' => 2,
            'subtotal' => 250000,
            'total_amount' => 250000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'bill_lang' => 'en',
            'opened_at' => now()->subHour(),
            'closed_at' => now()->subMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('orders')->insert([
            'order_id' => 20,
            'dining_table_id' => 1,
            'table_session_id' => 10,
            'order_total' => 250000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_menus')->insert([
            'order_id' => 20,
            'menu_id' => 1,
            'name' => 'Tôm nướng mọi',
            'quantity' => 1,
            'price' => 250000,
            'subtotal' => 250000,
            'printer_station' => 'kitchen',
        ]);

        DB::table('bamboo_print_jobs')->insert([
            'id' => 50,
            'order_id' => 20,
            'dining_table_id' => 1,
            'station' => 'kitchen',
            'job_type' => 'kitchen_ticket',
            'paper_width' => '80mm',
            'payload' => json_encode([
                'table_name' => 'Bàn C1',
                'station' => 'kitchen',
                'items' => [['name' => 'Tôm nướng mọi', 'quantity' => 1]],
            ]),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function asStaff(string $role): self
    {
        return $this->withHeaders(['X-Bamboo-Token' => $role . '-token-initial']);
    }

    private function ownerAdminSession(): void
    {
        $owner = new User();
        $owner->user_id = 1;
        $owner->name = 'Owner Manager';
        $owner->super_user = 1;
        $owner->status = 1;
        AdminAuth::setUser($owner);
    }

    public static function staffRoles(): array
    {
        return ['waiter' => ['waiter'], 'cashier' => ['cashier'], 'manager role without super_user' => ['cashier', 'manager']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('staffRoles')]
    public function test_staff_never_receive_revenue(string $token, ?string $posRole = null): void
    {
        // Neither the role nor a stored permission may open revenue.
        DB::table('admin_users')->where('api_token', $token . '-token-initial')->update(array_filter([
            'pos_role' => $posRole,
            'permissions_json' => json_encode(['can_view_reports' => true, 'can_view_revenue' => true]),
        ]));
        DB::table('bamboo_print_jobs')->insert([
            'station' => 'cashier', 'job_type' => 'z_report', 'status' => 'printed',
            'payload' => json_encode(['is_zreport' => true, 'real_revenue' => 987654]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $poll = $this->asStaff($token)->getJson('/bamboo/api/pos/poll')->assertOk();
        $this->assertFalse($poll->json('stats.can_view_revenue'));
        foreach (array_keys($poll->json('stats')) as $key) {
            $this->assertTrue($key === 'can_view_revenue' || !str_contains($key, 'revenue'), $key);
        }
        $this->assertSame(1, $poll->json('stats.closed_bills_today'));
        // The bill stays available for reprinting, without its amount.
        $bill = $poll->json('closed_sessions_today.0');
        $this->assertSame('BB-SEC-010', $bill['session_code']);
        $this->assertNotEmpty($bill['reprint_urls']['vi']);
        $this->assertArrayNotHasKey('total_amount', $bill);
        $this->assertStringNotContainsString('987654', json_encode($poll->json('recent_print_jobs')));

        $sync = $this->asStaff($token)->getJson('/bamboo/api/v1/mobile/sync-delta')->assertOk();
        $this->assertNull($sync->json('kpi.paid_today_total'));
        $this->assertNull($sync->json('kpi.open_floor_total'));

        $this->asStaff($token)->getJson('/bamboo/api/v1/mobile/reports/daily')->assertStatus(403);
        foreach (['sales/overview', 'sales/bills', 'sales/bills/10', 'sales/voids', 'sales/deleted-bills', 'sales/export',
            'reports/best-selling', 'reports/best-selling/history', 'reports/best-selling/export'] as $path) {
            $this->asStaff($token)->getJson('/bamboo/api/' . $path)->assertStatus(403);
        }
        $this->asStaff($token)->postJson('/bamboo/api/sales/zreport/close')->assertStatus(403);
        foreach (['get_zreport_preview', 'send_zreport_now'] as $action) {
            $this->asStaff($token)->postJson('/bamboo/api/cms/action', ['action' => $action])->assertStatus(403);
        }
        foreach (['/admin/bamboo/sales', '/admin/bamboo/revenue?v=old', '/admin/bamboo/best-selling?v=old', '/admin/bamboo-cms?tab=revenue&v=old'] as $url) {
            $this->asStaff($token)->get($url)->assertRedirect('/admin/bamboo');
        }
    }

    public function test_owner_still_receives_revenue(): void
    {
        $poll = $this->asStaff('owner')->getJson('/bamboo/api/pos/poll')->assertOk();
        $this->assertTrue($poll->json('stats.can_view_revenue'));
        $this->assertEquals(250000, $poll->json('stats.closed_revenue_today'));
        $this->assertEquals(250000, $poll->json('closed_sessions_today.0.total_amount'));

        $sync = $this->asStaff('owner')->getJson('/bamboo/api/v1/mobile/sync-delta')->assertOk();
        $this->assertEquals(250000, $sync->json('kpi.paid_today_total'));
    }

    public function test_pin_user_counts_before_an_owner_admin_session_left_open_on_the_till(): void
    {
        $this->ownerAdminSession();
        $this->getJson('/bamboo/api/pos/poll')->assertOk()->assertJsonPath('stats.can_view_revenue', true);

        $this->ownerAdminSession();
        $this->asStaff('waiter')->getJson('/bamboo/api/pos/poll')->assertOk()->assertJsonPath('stats.can_view_revenue', false);

        // An expired token falls back to the admin session.
        DB::table('admin_users')->where('user_id', 3)->update(['api_token_expires_at' => now()->subHour()]);
        $this->ownerAdminSession();
        $this->asStaff('waiter')->getJson('/bamboo/api/pos/poll')->assertOk()->assertJsonPath('stats.can_view_revenue', true);
    }

    public function test_shift_answers_hide_collected_money_from_staff(): void
    {
        DB::table('bamboo_staff_shifts')->insert(['user_id' => 3, 'status' => 'open', 'revenue_collected' => 777000, 'created_at' => now(), 'updated_at' => now()]);

        $me = $this->asStaff('waiter')->getJson('/bamboo/api/v1/mobile/auth/me')->assertOk();
        $this->assertStringNotContainsString('777000', $me->getContent());
        $shift = $this->asStaff('waiter')->postJson('/bamboo/api/v1/mobile/staff/shift', ['action' => 'check_in'])->assertOk();
        $this->assertStringNotContainsString('777000', $shift->getContent());
    }
}
