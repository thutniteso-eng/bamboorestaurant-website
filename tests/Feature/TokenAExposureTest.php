<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TokenAExposureTest extends TestCase
{
    private const STAFF_MANAGER_TOK = 'tok_mgr_test_alpha_111111';
    private const STAFF_CASHIER_TOK = 'tok_cashier_test_beta_222222';
    private const RELAY_TOK = 'tok_relay_test_gamma_333333';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        $this->createSchema();
        $this->seedData();
    }

    protected function createSchema(): void
    {
        foreach ([
            'bamboo_kds_notifications',
            'bamboo_reservations',
            'bamboo_print_jobs',
            'bamboo_service_calls',
            'order_menus',
            'orders',
            'bamboo_table_sessions',
            'dining_tables',
            'bamboo_printers',
            'bamboo_staff_shifts',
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
            $table->string('name');
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('pin_code', 32)->nullable();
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
            $table->timestamps();
        });

        Schema::create('bamboo_staff_shifts', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('user_id');
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station')->default('kitchen');
            $table->string('connection_type')->default('lan');
            $table->string('ip_address')->nullable();
            $table->integer('port')->default(9100);
            $table->string('paper_width')->default('80mm');
            $table->integer('copies')->default(1);
            $table->tinyInteger('auto_print')->default(0);
            $table->tinyInteger('is_default')->default(0);
            $table->tinyInteger('is_enabled')->default(0);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name');
            $table->string('name_vi')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->integer('priority')->default(1);
            $table->string('printer_station')->nullable();
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->decimal('menu_price', 12, 2)->default(0);
            $table->tinyInteger('menu_status')->default(1);
            $table->integer('menu_priority')->default(1);
            $table->string('printer_station')->nullable()->default('kitchen');
            $table->tinyInteger('is_sold_out')->default(0);
        });

        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->integer('menu_id');
            $table->integer('category_id');
        });

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('table_code')->unique();
            $table->string('name');
            $table->string('zone_code')->default('beach');
            $table->string('zone_name')->default('Bãi Cát');
            $table->integer('capacity')->default(4);
            $table->integer('priority')->default(1);
            $table->string('current_status')->default('occupied');
            $table->string('qr_token')->default('qr_test_tok');
            $table->tinyInteger('is_enabled')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('session_code');
            $table->integer('dining_table_id');
            $table->integer('guest_count')->default(2);
            $table->integer('total_rounds')->default(1);
            $table->decimal('vip_discount_rate', 5, 2)->default(0);
            $table->string('status')->default('open');
            $table->string('payment_status')->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->decimal('subtotal', 12, 2)->default(100000);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(100000);
            $table->decimal('cash_received', 12, 2)->nullable();
            $table->decimal('change_due', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->tinyInteger('is_test')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cleaning_started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->integer('location_id')->default(1);
            $table->string('order_type')->default('dinein');
            $table->decimal('order_total', 12, 2)->default(100000);
            $table->date('order_date')->nullable();
            $table->time('order_time')->nullable();
            $table->integer('status_id')->default(1);
            $table->string('pos_status')->default('pending');
            $table->string('payment')->nullable();
            $table->integer('total_items')->default(1);
            $table->text('comment')->nullable();
            $table->integer('dining_table_id')->nullable();
            $table->integer('table_session_id')->nullable();
            $table->string('order_source')->default('pos');
            $table->string('client_order_uuid')->nullable();
            $table->integer('staff_user_id')->nullable();
            $table->string('staff_name')->nullable();
            $table->integer('round_number')->default(1);
            $table->timestamps();
        });

        Schema::create('order_menus', function (Blueprint $table): void {
            $table->increments('order_menu_id');
            $table->integer('order_id');
            $table->integer('menu_id')->default(1);
            $table->string('name');
            $table->integer('quantity')->default(1);
            $table->decimal('price', 12, 2)->default(100000);
            $table->decimal('subtotal', 12, 2)->default(100000);
            $table->string('printer_station')->default('kitchen');
            $table->tinyInteger('is_cancelled')->default(0);
            $table->text('option_values')->nullable();
            $table->text('comment')->nullable();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('dining_table_id');
            $table->string('status')->default('pending');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('dining_table_id')->nullable();
            $table->integer('order_id')->nullable();
            $table->string('station')->default('kitchen');
            $table->string('job_type')->default('station_ticket');
            $table->string('paper_width')->default('80mm');
            $table->string('connection_type')->nullable();
            $table->string('printer_target')->nullable();
            $table->integer('copies')->default(1);
            $table->text('payload')->nullable();
            $table->string('status')->default('pending');
            $table->integer('attempts')->default(0);
            $table->string('claimed_by_device')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('reservation_code')->nullable();
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('locale')->default('en');
            $table->integer('guest_count')->default(2);
            $table->date('reservation_date')->nullable();
            $table->time('reservation_time')->nullable();
            $table->string('preferred_zone')->default('beach');
            $table->integer('assigned_table_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('bamboo_kds_notifications', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('table_session_id')->nullable();
            $table->integer('dining_table_id')->nullable();
            $table->string('table_name')->nullable();
            $table->string('station')->nullable();
            $table->string('item_summary')->nullable();
            $table->string('message')->nullable();
            $table->string('status')->default('ready');
            $table->tinyInteger('is_acknowledged')->default(0);
            $table->timestamps();
        });
    }

    protected function seedData(): void
    {
        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'name' => 'Manager',
                'username' => 'manager',
                'api_token' => self::STAFF_MANAGER_TOK,
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
            ],
            [
                'user_id' => 2,
                'name' => 'Cashier',
                'username' => 'cashier',
                'api_token' => self::STAFF_CASHIER_TOK,
                'pos_role' => 'cashier',
                'super_user' => 0,
                'status' => 1,
            ],
            [
                'user_id' => 9,
                'name' => 'Relay máy in',
                'username' => 'print_relay',
                'api_token' => self::RELAY_TOK,
                'pos_role' => 'kitchen',
                'super_user' => 0,
                'status' => 1,
            ],
        ]);

        DB::table('dining_tables')->insert([
            'id' => 1,
            'table_code' => 'ban-01',
            'name' => 'Bàn 01',
            'zone_code' => 'beach',
            'zone_name' => 'Bãi Cát',
            'capacity' => 4,
            'priority' => 1,
            'current_status' => 'occupied',
            'qr_token' => 'qr_b01',
            'is_enabled' => 1,
        ]);

        DB::table('bamboo_reservations')->insert([
            'id' => 1,
            'reservation_code' => 'BB-PRIVTEST',
            'customer_name' => 'Private Guest Name',
            'customer_phone' => '0999888777',
            'customer_email' => 'guest@example.com',
            'reservation_date' => now()->toDateString(),
            'reservation_time' => '18:00:00',
            'status' => 'pending',
        ]);

        DB::table('categories')->insert([
            'category_id' => 1,
            'name' => 'Seafood',
            'name_vi' => 'Hải sản',
            'status' => 1,
            'priority' => 1,
            'printer_station' => 'kitchen',
        ]);

        DB::table('menus')->insert([
            'menu_id' => 10,
            'menu_name' => 'Grilled Squid',
            'menu_name_vi' => 'Mực Nướng',
            'menu_price' => 220000,
            'menu_status' => 1,
            'printer_station' => 'kitchen',
        ]);
        DB::table('menu_categories')->insert(['menu_id' => 10, 'category_id' => 1]);

        DB::table('bamboo_table_sessions')->insert([
            'id' => 1,
            'session_code' => 'BB-01',
            'dining_table_id' => 1,
            'guest_count' => 2,
            'status' => 'open',
            'subtotal' => 220000,
            'total_amount' => 220000,
            'opened_at' => now()->subMinutes(20),
        ]);

        DB::table('orders')->insert([
            'order_id' => 1,
            'order_type' => 'dinein',
            'order_total' => 220000,
            'dining_table_id' => 1,
            'table_session_id' => 1,
            'order_source' => 'pos',
        ]);

        DB::table('order_menus')->insert([
            'order_menu_id' => 1,
            'order_id' => 1,
            'menu_id' => 10,
            'name' => 'Mực Nướng',
            'quantity' => 1,
            'price' => 220000,
            'subtotal' => 220000,
            'printer_station' => 'kitchen',
        ]);
    }

    public function test_pos_app_unauthenticated_html_contains_no_tokens_or_operational_data(): void
    {
        $res = $this->get('/pos-app');
        $res->assertStatus(200);

        $html = $res->getContent();
        $this->assertStringContainsString('id="loginGate"', $html);
        $this->assertStringNotContainsString(self::STAFF_MANAGER_TOK, $html);
        $this->assertStringNotContainsString(self::STAFF_CASHIER_TOK, $html);
        $this->assertStringNotContainsString(self::RELAY_TOK, $html);
        $this->assertStringNotContainsString('5649f6063e', $html);
        $this->assertStringNotContainsString('Private Guest Name', $html);
        $this->assertStringNotContainsString('0999888777', $html);
    }

    public function test_unauthenticated_staff_and_relay_endpoints_fail_closed(): void
    {
        $this->getJson('/bamboo/api/v1/mobile/sync-delta')->assertStatus(401);
        $this->getJson('/bamboo/api/v1/mobile/bootstrap')->assertStatus(401);
        $this->postJson('/bamboo/api/v1/mobile/orders/place', ['table_id' => 1, 'items' => [['menu_id' => 10, 'qty' => 1]]])->assertStatus(401);
        $this->postJson('/bamboo/api/v1/mobile/print-jobs/claim', ['job_id' => 1])->assertStatus(401);
        $this->postJson('/bamboo/api/v1/mobile/print-jobs/ack', ['job_ids' => [1]])->assertStatus(401);
        $this->getJson('/bamboo/api/v1/mobile/print-jobs/status?ids=1')->assertStatus(401);
        $this->getJson('/bamboo/api/v1/mobile/printers/list')->assertStatus(401);
        $this->postJson('/bamboo/api/order/place', ['table_id' => 1, 'order_source' => 'pos', 'items' => [['menu_id' => 10, 'qty' => 1]]])->assertStatus(401);
        $this->postJson('/bamboo/api/pos/action', ['action' => 'print_proforma', 'table_id' => 1])->assertStatus(403);

        // Old hardcoded Token A (when rotated/not in DB) must be rejected with 401
        $legacyTokenA = implode('', ['5649f6063e4f4de264df22da16e61a15', '438bcb05391f7392575d7a6f2b97ca3a']);
        $this->withHeader('Authorization', 'Bearer ' . $legacyTokenA)
            ->getJson('/bamboo/api/v1/mobile/sync-delta')
            ->assertStatus(401);
        $this->withHeader('X-Bamboo-Token', $legacyTokenA)
            ->postJson('/bamboo/api/order/place', ['table_id' => 1, 'order_source' => 'pos', 'items' => [['menu_id' => 10, 'qty' => 1]]])
            ->assertStatus(401);
    }

    public function test_print_urls_use_requesting_staff_own_token_and_relay_lowest_role_works(): void
    {
        // Cashier uses own token -> receipt_url is short-lived signed URL with zero staff tokens
        $proforma = $this->withHeader('X-Bamboo-Token', self::STAFF_CASHIER_TOK)
            ->postJson('/bamboo/api/pos/action', ['action' => 'print_proforma', 'table_id' => 1, 'paper_width' => '80mm', 'lang' => 'vi']);
        $proforma->assertStatus(200)->assertJson(['ok' => true]);
        $receiptUrl = (string) $proforma->json('receipt_url');
        $this->assertStringContainsString('signature=', $receiptUrl);
        $this->assertStringContainsString('expires=', $receiptUrl);
        $this->assertStringNotContainsString(self::STAFF_CASHIER_TOK, $receiptUrl);
        $this->assertStringNotContainsString(self::STAFF_MANAGER_TOK, $receiptUrl);
        $this->get($receiptUrl)->assertStatus(200);

        $reprint = $this->withHeader('Authorization', 'Bearer ' . self::STAFF_CASHIER_TOK)
            ->postJson('/bamboo/api/v1/mobile/print-jobs/reprint', ['type' => 'receipt', 'session_id' => 1]);
        $reprint->assertStatus(200)->assertJson(['ok' => true]);
        $printUrl = (string) $reprint->json('job.print_url');
        $this->assertStringContainsString('signature=', $printUrl);
        $this->assertStringContainsString('expires=', $printUrl);
        $this->assertStringNotContainsString(self::STAFF_CASHIER_TOK, $printUrl);
        $this->assertStringNotContainsString(self::STAFF_MANAGER_TOK, $printUrl);
        $jobId = (int) $reprint->json('job.id');

        // Dedicated Relay máy in (lowest role: kitchen, super_user=0) can sync-delta & ack jobs, cannot save staff/printers
        $this->withHeader('Authorization', 'Bearer ' . self::RELAY_TOK)
            ->getJson('/bamboo/api/v1/mobile/sync-delta')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $this->withHeader('Authorization', 'Bearer ' . self::RELAY_TOK)
            ->postJson('/bamboo/api/v1/mobile/print-jobs/ack', ['job_ids' => [$jobId], 'device_id' => 'LAN-Relay'])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $this->withHeader('Authorization', 'Bearer ' . self::RELAY_TOK)
            ->postJson('/bamboo/api/v1/mobile/printers/save', ['name' => 'Rogue'])
            ->assertStatus(403);
    }

    public function test_no_hardcoded_legacy_token_literal_remains_in_source(): void
    {
        $needle = implode('', ['5649f6063e4f4de264df22da16e61a15', '438bcb05391f7392575d7a6f2b97ca3a']);
        foreach (['app', 'resources', 'routes', 'config'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir)));
            foreach ($it as $file) {
                if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
                    $this->assertStringNotContainsString(
                        $needle,
                        file_get_contents($file->getPathname()),
                        'Found legacy Token A in ' . $file->getPathname()
                    );
                }
            }
        }
    }
}
