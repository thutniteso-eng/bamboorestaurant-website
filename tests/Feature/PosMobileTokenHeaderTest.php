<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\BambooStaffTokenService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosMobileTokenHeaderTest extends TestCase
{
    private string $issuedToken = '';

    protected function setUp(): void
    {
        parent::setUp();

        // Force isolated in-memory SQLite database (never touch staging/production DB).
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::dropIfExists('bamboo_device_tokens');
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
            $table->string('pos_pin_hash')->nullable();
            $table->string('avatar_color')->default('#2D6A3E');
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('super_user')->default(0);
            $table->text('permissions_json')->nullable();
            $table->string('api_token')->nullable();
            $table->timestamp('last_login')->nullable();
        });

        Schema::create('bamboo_staff_tokens', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('last_used_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_device_tokens', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('label', 120);
            $table->string('token_hash', 64)->unique();
            $table->string('scope', 50)->default('print_relay')->index();
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->string('last_user_agent', 255)->nullable();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();
        });

        DB::table('admin_users')->insert([
            'user_id' => 101,
            'username' => 'test_waiter',
            'name' => 'TEST Waiter',
            'email' => 'test_waiter@testing.invalid',
            'pos_role' => 'waiter',
            'status' => 1,
            'super_user' => 0,
        ]);

        $this->issuedToken = BambooStaffTokenService::issueToken(101, '127.0.0.1');
    }

    public function test_auth_me_succeeds_with_x_bamboo_token_header(): void
    {
        $response = $this->withHeaders([
            'X-Bamboo-Token' => $this->issuedToken,
            'Accept' => 'application/json',
        ])->get('/bamboo/api/v1/mobile/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'staff' => [
                    'user_id' => 101,
                    'username' => 'test_waiter',
                    'pos_role' => 'waiter',
                ],
            ]);
    }

    public function test_auth_me_succeeds_with_x_bamboo_token_alongside_basic_auth_header(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('reviewer:dummy'),
            'X-Bamboo-Token' => $this->issuedToken,
            'Accept' => 'application/json',
        ])->get('/bamboo/api/v1/mobile/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'staff' => [
                    'user_id' => 101,
                    'username' => 'test_waiter',
                ],
            ]);
    }

    public function test_auth_me_returns_401_without_token(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->get('/bamboo/api/v1/mobile/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'ok' => false,
            ]);
    }

    public function test_auth_me_returns_401_with_invalid_x_bamboo_token(): void
    {
        $response = $this->withHeaders([
            'X-Bamboo-Token' => 'invalid-token-value',
            'Accept' => 'application/json',
        ])->get('/bamboo/api/v1/mobile/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'ok' => false,
            ]);
    }
}
