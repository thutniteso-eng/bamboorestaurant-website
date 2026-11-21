<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\BambooStaffTokenService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosLoginSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Force isolated in-memory SQLite database.
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        // Clear any rate limits from previous tests.
        RateLimiter::clear(BambooStaffTokenService::userLockKey(1));
        RateLimiter::clear(BambooStaffTokenService::userLockKey(2));
        RateLimiter::clear(BambooStaffTokenService::ipLockKey('127.0.0.1'));
        RateLimiter::clear(BambooStaffTokenService::ipLockKey('10.0.0.99'));

        Schema::dropIfExists('bamboo_login_attempts');
        Schema::dropIfExists('bamboo_staff_tokens');
        Schema::dropIfExists('admin_users');

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('username')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('telephone')->nullable();
            $table->string('pos_role')->default('waiter');
            $table->string('pin_code')->nullable();
            $table->string('password')->nullable();
            $table->string('avatar_color')->default('#2D6A3E');
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('super_user')->default(0);
            $table->text('permissions_json')->nullable();
            $table->string('api_token')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
        });

        DB::table('admin_users')->insert([
            [
                'user_id' => 1,
                'username' => 'mgr_test',
                'name' => 'TEST Manager',
                'email' => 'mgr@testing.invalid',
                'pos_role' => 'manager',
                'pin_code' => '1111',
                'password' => Hash::make('secret-pass-123456'),
                'status' => 1,
                'super_user' => 1,
                'api_token' => 'legacy-plain-token-1',
            ],
            [
                'user_id' => 2,
                'username' => 'waiter_test',
                'name' => 'TEST Waiter',
                'email' => 'waiter@testing.invalid',
                'pos_role' => 'waiter',
                'pin_code' => '2222',
                'password' => Hash::make('secret-pass-654321'),
                'status' => 1,
                'super_user' => 0,
                'api_token' => 'legacy-plain-token-2',
            ],
        ]);

        // Run the AG-015 migration directly on the in-memory DB.
        $migration = require base_path('database/migrations/2026_11_21_000001_harden_pos_login_and_tokens.php');
        $migration->up();
    }

    public function test_migration_hashes_existing_pins_empties_plain_pin_and_invalidates_legacy_tokens(): void
    {
        $mgr = DB::table('admin_users')->where('user_id', 1)->first();
        $this->assertNull($mgr->pin_code);
        $this->assertNull($mgr->api_token);
        $this->assertNotEmpty($mgr->pos_pin_hash);
        $this->assertTrue(Hash::check('1111', $mgr->pos_pin_hash));

        // Legacy api_token must no longer authenticate.
        $this->withHeaders([
            'X-Bamboo-Token' => 'legacy-plain-token-1',
            'Accept' => 'application/json',
        ])->get('/bamboo/api/v1/mobile/auth/me')->assertStatus(401);

        // Plain pin_code alone (without pos_pin_hash) must NOT allow login.
        DB::table('admin_users')->where('user_id', 2)->update([
            'pin_code' => '9999',
            'pos_pin_hash' => null,
        ]);
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 2,
            'pin_code' => '9999',
        ])->assertStatus(401);
    }

    public function test_pin_login_requires_user_id_and_succeeds_with_correct_user_and_pin(): void
    {
        // PIN without user_id -> 422
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'pin_code' => '1111',
        ])->assertStatus(422);

        // Correct user_id + PIN -> 200 + token stored as SHA-256 hash only
        $res = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 1,
            'pin_code' => '1111',
        ]);
        $res->assertStatus(200)->assertJson(['ok' => true]);
        $token = (string) $res->json('token');
        $this->assertNotEmpty($token);

        $row = DB::table('bamboo_staff_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->first();
        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row->user_id);
    }

    public function test_rate_limit_locks_user_after_5_wrong_pins_without_affecting_other_user_and_manager_can_unlock(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/bamboo/api/v1/mobile/auth/login', [
                'mode' => 'pin',
                'user_id' => 2,
                'pin_code' => '0000',
            ])->assertStatus(401);
        }

        // 6th attempt -> 429 with Vietnamese wait message
        $locked = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 2,
            'pin_code' => '2222',
        ]);
        $locked->assertStatus(429);
        $this->assertStringContainsString('phút', (string) $locked->json('message'));

        // Failed attempts logged in bamboo_login_attempts
        $this->assertSame(5, DB::table('bamboo_login_attempts')->where('user_id', 2)->count());

        // Other user (user_id=1) is unaffected -> 200
        $mgrRes = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 1,
            'pin_code' => '1111',
        ])->assertStatus(200);
        $mgrToken = (string) $mgrRes->json('token');

        // Manager unlocks user_id=2
        $this->withHeaders(['X-Bamboo-Token' => $mgrToken])
            ->postJson('/bamboo/api/v1/mobile/staff/unlock-pin', ['user_id' => 2])
            ->assertStatus(200);

        // user_id=2 can log in again -> 200
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 2,
            'pin_code' => '2222',
        ])->assertStatus(200);
    }

    public function test_ip_rate_limit_blocks_after_20_failed_logins(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            // Use non-existent user_ids so per-user lock doesn't trigger before IP lock
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
                ->postJson('/bamboo/api/v1/mobile/auth/login', [
                    'mode' => 'pin',
                    'user_id' => 1000 + $i,
                    'pin_code' => '0000',
                ])->assertStatus(401);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->postJson('/bamboo/api/v1/mobile/auth/login', [
                'mode' => 'pin',
                'user_id' => 1,
                'pin_code' => '1111',
            ])->assertStatus(429);
    }

    public function test_token_header_expiry_logout_and_query_param_rejection(): void
    {
        $login = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'user_id' => 2,
            'pin_code' => '2222',
        ])->assertStatus(200);
        $token = (string) $login->json('token');

        // Valid X-Bamboo-Token -> 200
        $this->withHeaders(['X-Bamboo-Token' => $token, 'Accept' => 'application/json'])
            ->get('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(200);

        // ?token= in URL must be rejected -> 401 (flush previous X-Bamboo-Token header first)
        $this->flushHeaders()
            ->withHeaders(['Accept' => 'application/json'])
            ->get('/bamboo/api/v1/mobile/auth/me?token=' . urlencode($token))
            ->assertStatus(401);

        // Logout deletes token -> subsequent request 401
        $this->withHeaders(['X-Bamboo-Token' => $token])
            ->postJson('/bamboo/api/v1/mobile/auth/logout')
            ->assertStatus(200);

        $this->withHeaders(['X-Bamboo-Token' => $token, 'Accept' => 'application/json'])
            ->get('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(401);

        // Expired token (>16h) -> 401
        $expiredToken = BambooStaffTokenService::issueToken(2, '127.0.0.1');
        DB::table('bamboo_staff_tokens')
            ->where('token_hash', hash('sha256', $expiredToken))
            ->update(['expires_at' => now()->subMinute()]);

        $this->withHeaders(['X-Bamboo-Token' => $expiredToken, 'Accept' => 'application/json'])
            ->get('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(401);
    }

    public function test_staff_directory_excludes_username_and_has_pin(): void
    {
        $res = $this->getJson('/bamboo/api/v1/mobile/auth/staff-directory');
        $res->assertStatus(200)->assertJson(['ok' => true]);

        $staffs = $res->json('staffs');
        $this->assertCount(2, $staffs);
        foreach ($staffs as $s) {
            $this->assertArrayHasKey('user_id', $s);
            $this->assertArrayHasKey('name', $s);
            $this->assertArrayHasKey('role_label', $s);
            $this->assertArrayHasKey('avatar_color', $s);
            $this->assertArrayNotHasKey('username', $s);
            $this->assertArrayNotHasKey('has_pin', $s);
        }
    }

    public function test_voice_parse_requires_staff_login(): void
    {
        // Unauthenticated -> 401
        $this->postJson('/bamboo/api/pos/voice-parse', ['transcript' => 'hai dua tuoi'])
            ->assertStatus(401);

        // Authenticated with X-Bamboo-Token passes auth (empty transcript -> 422, not 401/403)
        $token = BambooStaffTokenService::issueToken(2, '127.0.0.1');
        $this->withHeaders(['X-Bamboo-Token' => $token])
            ->postJson('/bamboo/api/pos/voice-parse', ['transcript' => ''])
            ->assertStatus(422);
    }

    public function test_bank_webhook_disabled_by_default_and_requires_valid_secret_when_configured(): void
    {
        // Disabled by default when BANK_WEBHOOK_SECRET is empty -> 404
        Config::set('services.bamboo.bank_webhook_secret', '');
        $this->postJson('/bamboo/api/webhook/bank-transfer', ['amount' => 100000])
            ->assertStatus(404);

        // Configured secret: missing or wrong header -> 401
        Config::set('services.bamboo.bank_webhook_secret', 'test-webhook-secret-ag015');
        $this->postJson('/bamboo/api/webhook/bank-transfer', ['amount' => 100000])
            ->assertStatus(401);

        $this->withHeaders(['X-Webhook-Secret' => 'wrong-secret'])
            ->postJson('/bamboo/api/webhook/bank-transfer', ['amount' => 100000])
            ->assertStatus(401);

        // Seed minimal tables so valid webhook secret returns HTTP 200
        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('table_code')->nullable();
            $table->string('status')->default('occupied');
            $table->string('current_status')->default('occupied');
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('session_code');
            $table->string('status')->default('open');
            $table->integer('guest_count')->default(2);
            $table->integer('total_rounds')->default(1);
            $table->decimal('subtotal', 12, 2)->default(100000);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('discount_reason')->nullable();
            $table->decimal('total_amount', 12, 2)->default(100000);
            $table->string('payment_method')->nullable();
            $table->string('payment_status')->nullable();
            $table->decimal('cash_received', 12, 2)->default(0);
            $table->decimal('change_due', 12, 2)->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cleaning_started_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('table_session_id')->nullable();
            $table->string('payment')->nullable();
            $table->unsignedInteger('status_id')->default(1);
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('bamboo_orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('table_session_id');
            $table->string('status')->default('confirmed');
            $table->string('payment_method')->nullable();
            $table->string('payment_status')->default('unpaid');
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('order_menus', function (Blueprint $table): void {
            $table->increments('order_menu_id');
            $table->unsignedInteger('order_id')->nullable();
            $table->tinyInteger('is_cancelled')->nullable();
        });
        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('status')->default('pending');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->unsignedInteger('printer_id')->nullable();
            $table->string('printer_name')->nullable();
            $table->string('printer_target')->nullable();
            $table->string('connection_type')->nullable();
            $table->string('station')->nullable();
            $table->string('job_type')->nullable();
            $table->string('paper_width')->nullable();
            $table->integer('copies')->default(1);
            $table->integer('attempts')->default(0);
            $table->text('payload')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('role')->nullable();
            $table->tinyInteger('is_enabled')->default(0);
            $table->tinyInteger('auto_print')->default(0);
        });
        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });

        DB::table('dining_tables')->insert([
            'id' => 1,
            'name' => 'Bàn 01',
            'table_code' => 'ban-01',
            'status' => 'occupied',
        ]);
        DB::table('bamboo_table_sessions')->insert([
            'id' => 10,
            'dining_table_id' => 1,
            'session_code' => 'TB01-TEST1',
            'status' => 'open',
            'total_amount' => 100000,
        ]);

        $this->withHeaders(['X-Webhook-Secret' => 'test-webhook-secret-ag015'])
            ->postJson('/bamboo/api/webhook/bank-transfer', [
                'session_id' => 10,
                'amount' => 100000,
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'webhook_matched' => true]);
    }
}
