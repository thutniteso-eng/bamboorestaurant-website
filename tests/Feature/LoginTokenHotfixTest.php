<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginTokenHotfixTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        Cache::flush();

        Schema::dropIfExists('admin_users');
        Schema::dropIfExists('admin_user_roles');
        Schema::dropIfExists('dining_tables');
        Schema::dropIfExists('bamboo_table_sessions');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('bamboo_printers');

        Schema::create('admin_user_roles', function (Blueprint $table): void {
            $table->increments('user_role_id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
        });
        DB::table('admin_user_roles')->insert([
            ['user_role_id' => 1, 'name' => 'Waiter', 'code' => 'waiter'],
            ['user_role_id' => 2, 'name' => 'Kitchen', 'code' => 'kitchen'],
        ]);

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->string('pos_role')->nullable();
            $table->string('avatar_color')->nullable();
            $table->text('permissions_json')->nullable();
            $table->string('password')->nullable();
            $table->string('pin_code', 20)->nullable();
            $table->unsignedInteger('user_role_id')->default(1);
            $table->tinyInteger('super_user')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->string('api_token', 128)->nullable();
            $table->timestamp('api_token_expires_at')->nullable();
            $table->integer('pin_failed_attempts')->default(0);
            $table->timestamp('pin_locked_until')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
        });

        DB::table('admin_users')->insert([
            [
                'user_id' => 3,
                'name' => 'Phuc Vu 1',
                'username' => 'phucvu1',
                'password' => Hash::make('secret'),
                'pin_code' => '9815',
                'user_role_id' => 1,
                'super_user' => 0,
                'status' => 1,
                'api_token' => null,
                'api_token_expires_at' => null,
            ],
            [
                'user_id' => 6,
                'name' => 'Relay Printer',
                'username' => 'relay_printer',
                'password' => null,
                'pin_code' => null,
                'user_role_id' => 2,
                'super_user' => 0,
                'status' => 1,
                'api_token' => 'relay-static-token-123',
                'api_token_expires_at' => null,
            ],
        ]);

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
        });
        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('status')->default('open');
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
        });
        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->tinyInteger('is_enabled')->default(0);
        });
    }

    public function test_two_logins_reuse_token_and_keep_expiry(): void
    {
        $r1 = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'username' => 'phucvu1',
            'pin_code' => '9815',
        ])->assertStatus(200);

        $tok1 = $r1->json('token');
        $exp1 = $r1->json('expires_at');
        $this->assertNotEmpty($tok1);
        $this->assertNotEmpty($exp1);

        $r2 = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'username' => 'phucvu1',
            'pin_code' => '9815',
        ])->assertStatus(200);

        $this->assertSame($tok1, $r2->json('token'));
        $this->assertSame($exp1, $r2->json('expires_at'));

        $this->withHeaders(['X-Bamboo-Token' => $tok1])
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(200);
    }

    public function test_less_than_2h_left_or_expired_issues_new_token(): void
    {
        DB::table('admin_users')->where('user_id', 3)->update([
            'api_token' => 'old-expiring-token',
            'api_token_expires_at' => now()->addMinutes(90),
        ]);

        $r = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'username' => 'phucvu1',
            'pin_code' => '9815',
        ])->assertStatus(200);

        $this->assertNotSame('old-expiring-token', $r->json('token'));
    }

    public function test_pin_only_20_wrong_attempts_locks_pin_only_but_named_login_works(): void
    {
        for ($i = 1; $i <= 19; $i++) {
            $this->postJson('/bamboo/api/v1/mobile/auth/login', [
                'mode' => 'pin',
                'pin_code' => '0000',
            ])->assertStatus(401);
        }

        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'pin_code' => '0000',
        ])->assertStatus(423);

        // Named login still works
        $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'username' => 'phucvu1',
            'pin_code' => '9815',
        ])->assertStatus(200);
    }

    public function test_relay_token_unchanged(): void
    {
        $u = DB::table('admin_users')->where('user_id', 6)->first();
        $this->assertSame('relay-static-token-123', $u->api_token);
        $this->assertNull($u->api_token_expires_at);
    }

    public function test_pin_change_or_disable_invalidates_old_token(): void
    {
        DB::table('admin_users')->insert([
            'user_id' => 1,
            'name' => 'Manager',
            'username' => 'admin',
            'password' => Hash::make('secret'),
            'pin_code' => '8907',
            'user_role_id' => 1,
            'super_user' => 1,
            'status' => 1,
            'api_token' => 'mgr-token-123',
            'api_token_expires_at' => now()->addHours(16),
        ]);

        $r1 = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'username' => 'phucvu1',
            'pin_code' => '9815',
        ])->assertStatus(200);
        $tok = $r1->json('token');

        // Real staff/save endpoint changing PIN
        $this->withHeaders(['X-Bamboo-Token' => 'mgr-token-123'])
            ->postJson('/bamboo/api/v1/mobile/staff/save', [
                'user_id' => 3,
                'name' => 'Phuc Vu 1',
                'username' => 'phucvu1',
                'pos_role' => 'waiter',
                'pin_code' => '1234',
                'status' => 1,
            ])->assertStatus(200);

        $this->withHeaders(['X-Bamboo-Token' => $tok])
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(401);

        // Log in again with new PIN, then disable via real staff/toggle-status
        $r2 = $this->postJson('/bamboo/api/v1/mobile/auth/login', [
            'mode' => 'pin',
            'username' => 'phucvu1',
            'pin_code' => '1234',
        ])->assertStatus(200);
        $tok2 = $r2->json('token');

        $this->withHeaders(['X-Bamboo-Token' => 'mgr-token-123'])
            ->postJson('/bamboo/api/v1/mobile/staff/toggle-status', [
                'user_id' => 3,
            ])->assertStatus(200);

        $this->withHeaders(['X-Bamboo-Token' => $tok2])
            ->getJson('/bamboo/api/v1/mobile/auth/me')
            ->assertStatus(401);
    }
}
