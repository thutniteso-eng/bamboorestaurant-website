<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bamboo\BambooPrintService;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityPackTest extends TestCase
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

    public function test_signed_print_urls_validate_signature_and_block_invalid_or_expired_links(): void
    {
        $signedReceipt = BambooPrintService::buildSignedPrintUrl('receipt', 10, ['lang' => 'en']);
        $this->assertStringContainsString('signature=', $signedReceipt);
        $this->assertStringContainsString('expires=', $signedReceipt);
        $this->assertStringNotContainsString('token=', $signedReceipt);

        $this->get($signedReceipt)->assertOk();
        $this->get($signedReceipt . '&autoprint=1')->assertOk();

        // Tampered or unsigned print link must return 403
        $this->get('/pos/print/receipt/10?lang=en')->assertStatus(403);
        $this->get(str_replace('lang=en', 'lang=vi', $signedReceipt))->assertStatus(403);

        // Expired signed URL returns 403
        Carbon::setTestNow(now()->addMinutes(12));
        $this->get($signedReceipt)->assertStatus(403);

        // Grace period (7 days): valid non-expired bookmarked ?token= link still works while active
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 16, 10, 0, 'Asia/Ho_Chi_Minh'));
        $this->get('/pos/print/receipt/10?lang=en&token=waiter-token-initial')->assertOk();
        $this->get('/pos/print/job/50?token=waiter-token-initial')->assertOk();
    }

    public function test_r2_list_print_urls_stay_valid_past_11_min_and_r4_sync_delta_signs_at_fetch_time(): void
    {
        // Staff phone / POS browser WITHOUT AdminAuth session loads closed-bills & pending-jobs lists
        $poll = $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->getJson('/bamboo/api/pos/poll');
        $poll->assertOk()->assertJsonPath('ok', true);

        $listReceiptUrl = (string) $poll->json('closed_sessions_today.0.print_receipt_url');
        $listEnUrl = (string) $poll->json('closed_sessions_today.0.reprint_urls.en');
        $listJobUrl = (string) $poll->json('pending_print_jobs.0.print_url_80');
        $this->assertStringContainsString('signature=', $listReceiptUrl);
        $this->assertStringContainsString('signature=', $listEnUrl);
        $this->assertStringContainsString('signature=', $listJobUrl);

        $details = $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->postJson('/bamboo/api/cms/action', ['action' => 'get_session_details', 'session_id' => 10]);
        $details->assertOk();
        $detailRuUrl = (string) $details->json('reprint_url_ru');

        // Advance +11 min: immediate 10-min URL expires (403), while 16h list/detail links still work (200)
        $immediate10mUrl = BambooPrintService::buildSignedPrintUrl('receipt', 10, ['lang' => 'vi'], 10);
        Carbon::setTestNow(now()->addMinutes(11));

        // Simulate un-headered browser print tab navigation (only URL signature authorizes it)
        $this->flushHeaders();
        $this->get($immediate10mUrl)->assertStatus(403);
        $this->get($listReceiptUrl)->assertOk();
        $this->get($listEnUrl . '&autoprint=1')->assertOk();
        $this->get($listJobUrl)->assertOk();
        $this->get($detailRuUrl)->assertOk();

        // R4: Job created while relay was stopped 15 min gets freshly signed 10-min URL when relay polls sync-delta
        Carbon::setTestNow(now()->addMinutes(4)); // total +15 min since job #50 created
        $syncRes = $this->withHeader('Authorization', 'Bearer relay-token-persistent')
            ->getJson('/bamboo/api/v1/mobile/sync-delta');
        $syncRes->assertOk();
        $fetchedPrintUrl = (string) $syncRes->json('pending_print_jobs.0.print_url');
        $this->assertStringContainsString('signature=', $fetchedPrintUrl);
        $this->assertStringNotContainsString('token=', $fetchedPrintUrl);
        $this->flushHeaders();
        $this->get($fetchedPrintUrl)->assertOk();

        // Advance past 16h: list links expire too (403)
        Carbon::setTestNow(now()->addHours(17));
        $this->get($listReceiptUrl)->assertStatus(403);
    }

    public function test_r1_migration_backfills_legacy_non_relay_tokens_and_rejects_null_non_relay_expiry(): void
    {
        // Simulate pre-AG-P047 accounts having active api_token but api_token_expires_at = null
        DB::table('admin_users')->whereIn('user_id', [1, 2, 3, 6])->update([
            'api_token_expires_at' => null,
        ]);

        // Unmigrated non-relay user with null expiry is rejected by runtime helper once column exists
        $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(401);

        // Run migration 2026_12_17_000003 up() (idempotent backfill rule for release)
        $migration = require base_path('database/migrations/2026_12_17_000003_add_agp047_security_columns_to_admin_users.php');
        $migration->up();

        // Non-relay users get +16h expiry; relay stays NULL (valid forever)
        $waiterExp = DB::table('admin_users')->where('user_id', 3)->value('api_token_expires_at');
        $ownerExp = DB::table('admin_users')->where('user_id', 1)->value('api_token_expires_at');
        $relayExp = DB::table('admin_users')->where('user_id', 6)->value('api_token_expires_at');
        $this->assertNotNull($ownerExp);
        $this->assertNotNull($waiterExp);
        $this->assertNull($relayExp);

        // No one is logged out right after release (valid during 16h window)
        $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertOk();

        // After 16h, migrated legacy staff token expires -> 401; relay continues 200
        Carbon::setTestNow(now()->addHours(17));
        $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer relay-token-persistent')
            ->getJson('/bamboo/api/v1/mobile/sync-delta')
            ->assertOk();
    }

    public function test_print_jobs_and_voice_parse_require_staff_authentication(): void
    {
        $this->postJson('/bamboo/api/v1/mobile/print-jobs/claim', ['job_id' => 50])
            ->assertStatus(401);

        $this->postJson('/bamboo/api/v1/mobile/print-jobs/ack', ['job_ids' => [50]])
            ->assertStatus(401);

        $this->postJson('/bamboo/api/v1/mobile/orders/voice-parse', ['transcript' => 'hai bia'])
            ->assertStatus(401);

        $this->postJson('/bamboo/api/pos/voice-parse', ['transcript' => 'hai bia'])
            ->assertStatus(401);

        // Valid staff token succeeds cleanly
        $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->postJson('/bamboo/api/v1/mobile/print-jobs/claim', ['job_id' => 50, 'device_id' => 'PHPUnit-Relay'])
            ->assertOk()
            ->assertJson(['ok' => true, 'job_id' => 50]);

        $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->postJson('/bamboo/api/v1/mobile/print-jobs/ack', ['job_ids' => [50], 'device_id' => 'PHPUnit-Relay'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->withHeader('X-Bamboo-Token', 'waiter-token-initial')
            ->postJson('/bamboo/api/v1/mobile/orders/voice-parse', ['transcript' => '1 nước suối'])
            ->assertOk();
    }

    public function test_token_expiry_16h_and_exempt_lowest_role_relay_account(): void
    {
        // Login as waiter issues 16h expiration
        $loginRes = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 3,
            'pin_code' => '9104',
        ]);
        $loginRes->assertOk()->assertJsonPath('ok', true);
        $newToken = (string) $loginRes->json('token');
        $this->assertNotEmpty($newToken);
        $this->assertNotEmpty($loginRes->json('staff.api_token_expires_at'));

        $this->withHeader('X-Bamboo-Token', $newToken)
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertOk();

        // Advance past 16 hours -> regular staff token expires -> 401
        Carbon::setTestNow(now()->addHours(17));

        $this->withHeader('X-Bamboo-Token', $newToken)
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(401);

        $this->withHeader('X-Bamboo-Token', $newToken)
            ->postJson('/bamboo/api/v1/mobile/print-jobs/claim', ['job_id' => 50])
            ->assertStatus(401);

        // Web middleware BambooStaffAuth also rejects expired token
        $this->withHeader('X-Bamboo-Token', $newToken)
            ->postJson('/bamboo/api/pos/voice-parse', ['transcript' => 'test'])
            ->assertStatus(401);

        // Relay account (print_relay / lowest role) has no expiry and keeps working even 30 days later
        Carbon::setTestNow(now()->addDays(30));
        $relayLogin = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 6,
            'pin_code' => '6259',
        ]);
        $relayLogin->assertOk();
        $this->assertNull($relayLogin->json('staff.api_token_expires_at'));
        $relayToken = (string) $relayLogin->json('token');

        $this->withHeader('X-Bamboo-Token', $relayToken)
            ->getJson('/bamboo/api/v1/mobile/sync-delta')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_pin_lockout_10_attempts_per_account_and_owner_unlock(): void
    {
        for ($i = 1; $i <= 9; $i++) {
            $this->postJson('/bamboo/api/v1/mobile/auth/login', [
                'mode' => 'pin',
                'user_id' => 3,
                'pin_code' => '0000',
            ])->assertStatus(401);
        }

        // 10th wrong attempt locks waiter account (user_id=3) for 5 minutes (HTTP 423)
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 3,
            'pin_code' => '0000',
        ])->assertStatus(423);

        // Even with the right PIN, waiter #3 stays locked within 5 min
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 3,
            'pin_code' => '9104',
        ])->assertStatus(423);

        // Account-level lock ONLY: Cashier #2 still logs in normally!
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 2,
            'pin_code' => '8391',
        ])->assertOk()->assertJsonPath('ok', true);

        // Waiter cannot unlock self via mobile unlock endpoint -> 403
        $this->withHeader('X-Bamboo-Token', 'cashier-token-initial')
            ->postJson('/bamboo/api/v1/mobile/staff/unlock-pin', ['target_user_id' => 3])
            ->assertStatus(403);

        // Owner views dashboard & website-cms while account #3 is locked -> sees unlock banner cleanly (200)
        $adminUser = User::where('user_id', 1)->first();
        AdminAuth::login($adminUser);

        $this->get('/admin/bamboo')
            ->assertOk()
            ->assertSee('Mở PIN #3', false);

        $this->get('/admin/bamboo/website-cms?v=old')
            ->assertOk()
            ->assertSee('pinLockoutAdminBox', false)
            ->assertSee('Mở khóa PIN', false);

        $this->postJson('/bamboo/api/staff/3/unlock-pin')
            ->assertOk()
            ->assertJson(['ok' => true, 'user_id' => 3]);

        // After unlock, waiter #3 can log in again immediately
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 3,
            'pin_code' => '9104',
        ])->assertOk()->assertJsonPath('ok', true);
    }

    public function test_wifi_password_loaded_from_cms_setting_and_no_hardcoded_secrets_or_staff_token_urls(): void
    {
        $adminUser = User::where('user_id', 1)->first();
        AdminAuth::login($adminUser);

        // Admin CMS (?v=old) does not leak hardcoded bamboophuquoc or staff ?token= links
        $cmsHtml = $this->get('/admin/bamboo/website-cms?v=old')->assertOk()->getContent();
        $this->assertStringContainsString('CmsWifi999', $cmsHtml);
        $this->assertStringNotContainsString('bamboophuquoc', $cmsHtml);
        $this->assertStringNotContainsString('bamboo6868', $cmsHtml);
        $this->assertStringNotContainsString('owner-token-initial', $cmsHtml);
        $this->assertStringNotContainsString('waiter-token-initial', $cmsHtml);
        $this->assertStringNotContainsString('SERVER_STAFF_TOKEN', $cmsHtml);
        $this->assertSame(0, preg_match('/href=["\'][^"\']*\?token=/i', $cmsHtml), 'Admin CMS href links must not carry ?token=');

        // Table QR Studio never puts plain-text wifi password or hardcoded bamboophuquoc in HTML (AG-WQ02 S7)
        $qrHtml = $this->get('/qr-tables')->assertOk()->getContent();
        $this->assertStringNotContainsString('CmsWifi999', $qrHtml);
        $this->assertStringNotContainsString('bamboophuquoc', $qrHtml);

        // Admin dashboard renders zero staff ?token= links
        $dashHtml = $this->get('/admin/bamboo')->assertOk()->getContent();
        $this->assertStringNotContainsString('owner-token-initial', $dashHtml);
        $this->assertSame(0, preg_match('/href=["\'][^"\']*\?token=/i', $dashHtml), 'Admin dashboard href links must not carry ?token=');

        // Source-level checks across modified views and seed migration
        $filesToCheckClean = [
            base_path('resources/views/bamboo/qr-studio.blade.php'),
            base_path('resources/views/bamboo/admin/pages/website-cms.blade.php'),
            base_path('resources/views/bamboo/admin/pages/wifi.blade.php'),
            base_path('resources/views/bamboo/admin-cms.blade.php'),
            base_path('resources/views/bamboo/admin/layouts/master.blade.php'),
            base_path('resources/views/bamboo/admin/partials/sidebar.blade.php'),
            base_path('resources/views/bamboo/admin/partials/topbar.blade.php'),
            base_path('resources/views/bamboo/admin/partials/cms-scripts.blade.php'),
            base_path('resources/views/bamboo/admin/partials/portal-scripts.blade.php'),
            base_path('resources/views/bamboo/pos.blade.php'),
            base_path('resources/views/bamboo/pos-mobile-app.blade.php'),
            base_path('resources/views/bamboo/kds.blade.php'),
            base_path('database/migrations/2026_10_22_000004_setup_bamboo_mobile_pos_and_staff_management.php'),
        ];

        foreach ($filesToCheckClean as $path) {
            $content = (string) file_get_contents($path);
            $this->assertStringNotContainsString('bamboophuquoc', $content, "Hardcoded wifi leak in {$path}");
            $this->assertStringNotContainsString('bamboo6868', $content, "Hardcoded wifi leak in {$path}");
            $this->assertStringNotContainsString('Bamboo@123', $content, "Hardcoded default password in {$path}");
            $this->assertStringNotContainsString("=> '1111'", $content, "Hardcoded PIN 1111 in {$path}");
            $this->assertStringNotContainsString("=> '2222'", $content, "Hardcoded PIN 2222 in {$path}");
        }
    }
}
