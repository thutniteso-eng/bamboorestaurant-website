<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosMobileTokenHeaderTest extends TestCase
{
    private const TEST_TOKEN = 'test-pos-mobile-token-ag012-00000000000000000000000000000001';

    protected function setUp(): void
    {
        parent::setUp();

        // Force isolated in-memory SQLite database (never touch staging/production DB).
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::dropIfExists('admin_users');
        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('username')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('telephone')->nullable();
            $table->string('pos_role')->default('waiter');
            $table->string('pin_code')->nullable();
            $table->string('avatar_color')->default('#2D6A3E');
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('super_user')->default(0);
            $table->text('permissions_json')->nullable();
            $table->string('api_token')->nullable();
            $table->timestamp('last_login')->nullable();
        });

        DB::table('admin_users')->insert([
            'user_id' => 101,
            'username' => 'test_waiter',
            'name' => 'TEST Waiter',
            'email' => 'test_waiter@testing.invalid',
            'pos_role' => 'waiter',
            'status' => 1,
            'super_user' => 0,
            'api_token' => self::TEST_TOKEN,
        ]);
    }

    public function test_auth_me_succeeds_with_x_bamboo_token_header(): void
    {
        $response = $this->withHeaders([
            'X-Bamboo-Token' => self::TEST_TOKEN,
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
            'X-Bamboo-Token' => self::TEST_TOKEN,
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
