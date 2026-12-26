<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WifiQrPrintAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::dropIfExists('admin_users');
        Schema::dropIfExists('admin_user_roles');
        Schema::dropIfExists('bamboo_cms_settings');
        Schema::dropIfExists('bamboo_wifi_networks');

        Schema::create('admin_user_roles', function (Blueprint $table): void {
            $table->increments('user_role_id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
        });
        DB::table('admin_user_roles')->insert([
            'user_role_id' => 1,
            'name' => 'Manager',
            'code' => 'manager',
        ]);

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->unsignedInteger('user_role_id')->default(1);
            $table->string('pos_role')->nullable();
            $table->tinyInteger('super_user')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->string('api_token', 128)->nullable();
            $table->timestamp('api_token_expires_at')->nullable();
            $table->timestamps();
        });

        DB::table('admin_users')->insert([
            'user_id' => 1,
            'name' => 'Manager',
            'username' => 'admin',
            'password' => Hash::make('secret'),
            'user_role_id' => 1,
            'pos_role' => 'manager',
            'super_user' => 1,
            'status' => 1,
            'api_token' => 'mgr-token-wq03',
            'api_token_expires_at' => now()->addHours(16),
        ]);

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_wifi_networks', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('ssid');
            $table->string('password')->nullable();
            $table->string('security_type')->default('WPA');
            $table->string('location')->nullable();
            $table->tinyInteger('is_hidden')->default(0);
            $table->tinyInteger('is_active')->default(1);
            $table->integer('display_order')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        DB::table('bamboo_wifi_networks')->insert([
            'id' => 1,
            'name' => 'Staff Wi-Fi',
            'ssid' => 'Bamboo_Staff_Test',
            'password' => 'FakeTestWifiPass123',
            'security_type' => 'WPA',
            'is_active' => 1,
            'display_order' => 1,
        ]);
    }

    public function test_wifi_qr_print_requires_staff_sign_in(): void
    {
        foreach (['/wifi-qr-print', '/wifi-qr-print/1', '/admin/wifi-qr-print'] as $path) {
            $res = $this->get($path);
            $content = (string) $res->getContent();
            $this->assertNotSame(200, $res->getStatusCode(), "Expected {$path} to not return 200 when signed out");
            $this->assertStringNotContainsString('WIFI:', $content, "Expected {$path} body to not leak WIFI: when signed out");
            $this->assertStringNotContainsString('WIFI:', rawurldecode($content), "Expected {$path} decoded body to not leak WIFI: when signed out");
        }

        foreach (['/wifi-qr-print', '/wifi-qr-print/1', '/admin/wifi-qr-print'] as $path) {
            $res = $this->withHeader('X-Bamboo-Token', 'mgr-token-wq03')->get($path);
            $res->assertStatus(200);
            $html = (string) $res->getContent();
            $hasPayload = str_contains(rawurldecode($html), 'WIFI:')
                || (preg_match('/data-wifi-payload="([^"]+)"/', $html, $m) === 1 && str_contains((string) base64_decode($m[1], true), 'WIFI:'));
            $this->assertTrue($hasPayload, "Expected {$path} to include Wi-Fi QR payload when signed in");
        }
    }
}
