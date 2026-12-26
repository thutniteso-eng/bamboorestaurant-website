<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminWebsiteQrTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        foreach ([
            'admin_users',
            'admin_user_roles',
            'bamboo_cms_settings',
            'bamboo_wifi_networks',
            'dining_tables',
            'bamboo_table_sessions',
            'bamboo_reservations',
            'categories',
            'menus',
            'menu_categories',
            'bamboo_printers',
            'bamboo_print_jobs',
            'orders',
            'order_menus',
            'bamboo_customers',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->unsignedInteger('table_session_id')->nullable();
            $table->timestamps();
        });
        Schema::create('order_menus', function (Blueprint $table): void {
            $table->increments('order_menu_id');
            $table->unsignedInteger('order_id');
            $table->string('name')->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('subtotal', 12, 2)->default(0);
        });
        Schema::create('bamboo_customers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->decimal('total_spent', 12, 2)->default(0);
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name')->nullable();
            $table->string('name_vi')->nullable();
            $table->string('printer_station', 20)->default('kitchen');
            $table->integer('priority')->default(0);
            $table->tinyInteger('status')->default(1);
        });
        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name')->nullable();
            $table->string('menu_name_vi')->nullable();
            $table->decimal('menu_price', 12, 2)->default(0);
            $table->integer('menu_priority')->default(0);
            $table->tinyInteger('menu_status')->default(1);
        });
        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->unsignedInteger('menu_id');
            $table->unsignedInteger('category_id');
        });
        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->tinyInteger('is_enabled')->default(1);
        });
        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('station')->default('kitchen');
            $table->string('status')->default('printed');
            $table->text('payload')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_user_roles', function (Blueprint $table): void {
            $table->increments('user_role_id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
        });
        DB::table('admin_user_roles')->insert(['user_role_id' => 1, 'name' => 'Manager', 'code' => 'manager']);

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
            $table->integer('pin_failed_attempts')->default(0);
            $table->timestamp('pin_locked_until')->nullable();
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
            'api_token' => 'mgr-token-wq02',
            'api_token_expires_at' => now()->addHours(16),
        ]);

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });
        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'bank_short_name', 'value' => 'ICB'],
            ['key' => 'bank_account', 'value' => '998877665544'],
            ['key' => 'bank_holder', 'value' => 'TA NGOC THU'],
            ['key' => 'telegram_bot_token', 'value' => 'SECRET-TG-TOKEN-999'],
            ['key' => 'telegram_chat_id', 'value' => '-100999888777'],
            ['key' => 'hero_title_vi', 'value' => 'Keep Hero Title'],
            ['key' => 'wifi_ssid', 'value' => 'OldGuest'],
            ['key' => 'wifi_password', 'value' => 'OldPass'],
        ]);

        Schema::create('bamboo_wifi_networks', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('ssid');
            $table->string('password')->nullable();
            $table->string('security_type')->default('WPA');
            $table->string('location')->nullable();
            $table->tinyInteger('is_hidden')->default(0);
            $table->tinyInteger('is_active')->default(1);
            $table->boolean('is_staff')->default(false);
            $table->integer('display_order')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        DB::table('bamboo_wifi_networks')->insert([
            [
                'id' => 1,
                'name' => 'Guest Beach',
                'ssid' => 'Bamboo_Guest_5G',
                'password' => 'SECRET-GUEST-WIFI-111',
                'security_type' => 'WPA',
                'is_active' => 1,
                'is_staff' => 0,
                'display_order' => 1,
            ],
            [
                'id' => 2,
                'name' => 'Staff POS',
                'ssid' => 'Bamboo_Staff_POS',
                'password' => 'SECRET-STAFF-WIFI-222',
                'security_type' => 'WPA',
                'is_active' => 1,
                'is_staff' => 1,
                'display_order' => 2,
            ],
        ]);

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_area_id')->default(1);
            $table->unsignedInteger('dining_section_id')->default(1);
            $table->string('name');
            $table->string('table_code')->unique();
            $table->string('qr_token', 64);
            $table->string('zone_code')->default('beach');
            $table->string('zone_name')->default('Bãi Cát');
            $table->string('current_status')->default('available');
            $table->string('shape')->default('round');
            $table->integer('min_capacity')->default(2);
            $table->integer('max_capacity')->default(4);
            $table->integer('extra_capacity')->default(2);
            $table->tinyInteger('is_combo')->default(0);
            $table->tinyInteger('is_enabled')->default(1);
            $table->integer('priority')->default(1);
            $table->timestamps();
        });
        DB::table('dining_tables')->insert([
            [
                'id' => 1,
                'name' => 'A1',
                'table_code' => 'ban-01',
                'qr_token' => 'tok-a1-orig',
                'zone_code' => 'indoor',
                'zone_name' => 'Trong Nhà',
                'max_capacity' => 4,
                'is_enabled' => 1,
                'priority' => 1,
            ],
            [
                'id' => 2,
                'name' => 'B1',
                'table_code' => 'ban-11',
                'qr_token' => 'tok-b1-orig',
                'zone_code' => 'beach',
                'zone_name' => 'Bãi Cát',
                'max_capacity' => 4,
                'is_enabled' => 1,
                'priority' => 2,
            ],
            [
                'id' => 3,
                'name' => 'B2',
                'table_code' => 'ban-12',
                'qr_token' => 'tok-b2-orig',
                'zone_code' => 'beach',
                'zone_name' => 'Bãi Cát',
                'max_capacity' => 4,
                'is_enabled' => 1,
                'priority' => 3,
            ],
        ]);

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('status')->default('open');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->tinyInteger('is_test')->default(0);
            $table->integer('guest_count')->default(2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        DB::table('bamboo_table_sessions')->insert([
            ['id' => 1, 'dining_table_id' => 1, 'status' => 'open'],
            ['id' => 2, 'dining_table_id' => 2, 'status' => 'closed'],
        ]);

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->string('reservation_date');
            $table->string('status')->default('confirmed');
            $table->timestamps();
        });
    }

    public function test_signed_out_has_no_access(): void
    {
        foreach ([
            '/admin/bamboo/website-qr',
            '/admin/bamboo/tables-qr',
            '/admin/bamboo/wifi',
            '/admin/bamboo/gallery',
            '/admin/bamboo/website-cms',
            '/qr-tables',
            '/wifi-qr-print',
            '/admin/wifi-qr-print',
        ] as $url) {
            $this->assertNotSame(200, $this->get($url)->getStatusCode(), "Expected {$url} to block signed-out access");
        }
        $this->assertNotSame(200, $this->postJson('/admin/bamboo-cms/action', ['action' => 'reveal_wifi_password', 'id' => 1])->getStatusCode());
    }

    public function test_legacy_routes_redirect_and_v_old_works(): void
    {
        $h = ['X-Bamboo-Token' => 'mgr-token-wq02'];
        $this->withHeaders($h)->get('/admin/bamboo/tables-qr')->assertRedirect('/admin/bamboo/website-qr?tab=ban');
        $this->withHeaders($h)->get('/admin/bamboo/wifi')->assertRedirect('/admin/bamboo/website-qr?tab=wifi');
        $this->withHeaders($h)->get('/admin/bamboo/gallery')->assertRedirect('/admin/bamboo/website-qr?tab=anh');
        $this->withHeaders($h)->get('/admin/bamboo/website-cms')->assertRedirect('/admin/bamboo/website-qr?tab=quan');

        $this->withHeaders($h)->get('/admin/bamboo/tables-qr?v=old')->assertStatus(200);
        $this->withHeaders($h)->get('/admin/bamboo/wifi?v=old')->assertStatus(200);
    }

    public function test_no_secrets_and_no_external_qr_in_html(): void
    {
        $h = ['X-Bamboo-Token' => 'mgr-token-wq02'];
        foreach (['ban', 'wifi', 'anh', 'quan'] as $tab) {
            $res = $this->withHeaders($h)->get('/admin/bamboo/website-qr?tab=' . $tab);
            $res->assertStatus(200)
                ->assertDontSee('SECRET-GUEST-WIFI-111')
                ->assertDontSee('SECRET-STAFF-WIFI-222')
                ->assertDontSee('998877665544')
                ->assertDontSee('SECRET-TG-TOKEN-999')
                ->assertDontSee('-100999888777')
                ->assertDontSee('api.qrserver.com');
        }
    }

    public function test_open_bill_table_cannot_be_turned_off_or_deleted_and_rename_keeps_code(): void
    {
        $h = ['X-Bamboo-Token' => 'mgr-token-wq02'];

        // Open session on table 1 -> toggle off & update off & delete all return 422
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'toggle_table_enabled',
            'table_id' => 1,
            'is_enabled' => 0,
        ])->assertStatus(422);

        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'update_table_qr_info',
            'table_id' => 1,
            'name' => 'A1 VIP',
            'zone_code' => 'indoor',
            'max_capacity' => 6,
            'is_enabled' => 0,
        ])->assertStatus(422);

        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'delete_table',
            'table_id' => 1,
        ])->assertStatus(422);

        // Past closed session on table 2 -> delete refused with history message
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'delete_table',
            'table_id' => 2,
        ])->assertStatus(422)->assertJsonFragment(['message' => 'Bàn đã có lịch sử, hãy tắt bàn thay vì xoá.']);

        // Table 3 has no history -> can delete
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'delete_table',
            'table_id' => 3,
        ])->assertStatus(200);

        // Renaming table 2 keeps table_code and qr_token even if spoofed in payload
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'update_table_qr_info',
            'table_id' => 2,
            'name' => 'B1 Đổi Tên',
            'table_code' => 'hacked-code',
            'qr_token' => 'hacked-tok',
            'zone_code' => 'beach',
            'max_capacity' => 6,
            'is_enabled' => 1,
        ])->assertStatus(200);

        $t2 = DB::table('dining_tables')->where('id', 2)->first();
        $this->assertSame('B1 Đổi Tên', $t2->name);
        $this->assertSame('ban-11', $t2->table_code);
        $this->assertSame('tok-b1-orig', $t2->qr_token);

        // setup_thirty_tables returns 410
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'setup_thirty_tables',
        ])->assertStatus(410);

        // add_tables_batch creates A2, A3
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'add_tables_batch',
            'zone_code' => 'indoor',
            'max_capacity' => 4,
            'count' => 2,
        ])->assertStatus(200);
        $this->assertTrue(DB::table('dining_tables')->where('name', 'Bàn A2')->exists());
        $this->assertTrue(DB::table('dining_tables')->where('name', 'Bàn A3')->exists());
    }

    public function test_staff_wifi_never_on_print_pages_and_guest_syncs_cms(): void
    {
        $h = ['X-Bamboo-Token' => 'mgr-token-wq02'];

        $this->withHeaders($h)->get('/wifi-qr-print')
            ->assertStatus(200)
            ->assertDontSee('Bamboo_Staff_POS')
            ->assertDontSee('SECRET-STAFF-WIFI-222')
            ->assertDontSee('api.qrserver.com');

        $this->withHeaders($h)->get('/admin/wifi-qr-print')
            ->assertStatus(200)
            ->assertDontSee('Bamboo_Staff_POS')
            ->assertDontSee('SECRET-STAFF-WIFI-222');

        // Direct ID for staff network -> 404
        $this->withHeaders($h)->get('/wifi-qr-print/2')->assertStatus(404);
        $this->withHeaders($h)->get('/admin/wifi-qr-print/2')->assertStatus(404);

        // /qr-tables has no password in text and no api.qrserver.com
        $this->withHeaders($h)->get('/qr-tables')
            ->assertStatus(200)
            ->assertDontSee('SECRET-GUEST-WIFI-111')
            ->assertDontSee('SECRET-STAFF-WIFI-222')
            ->assertDontSee('api.qrserver.com');

        // Reveal password via POST
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'reveal_wifi_password',
            'id' => 1,
        ])->assertStatus(200)->assertJson(['ok' => true, 'password' => 'SECRET-GUEST-WIFI-111']);

        // Save guest wifi syncs wifi_ssid & wifi_password
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_wifi_network',
            'id' => 1,
            'name' => 'Guest Beach',
            'ssid' => 'Bamboo_Guest_New',
            'password' => 'NewGuestPass99',
            'security_type' => 'WPA',
            'is_staff' => 0,
            'is_active' => 1,
        ])->assertStatus(200);

        $this->assertSame('Bamboo_Guest_New', DB::table('bamboo_cms_settings')->where('key', 'wifi_ssid')->value('value'));
        $this->assertSame('NewGuestPass99', DB::table('bamboo_cms_settings')->where('key', 'wifi_password')->value('value'));
    }

    public function test_saving_one_section_preserves_other_cms_keys_and_gallery_validates_image(): void
    {
        $h = ['X-Bamboo-Token' => 'mgr-token-wq02'];

        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_cms_settings',
            'settings' => [
                'restaurant_phone' => '+84 989 000 111',
            ],
        ])->assertStatus(200);

        $this->assertSame('+84 989 000 111', DB::table('bamboo_cms_settings')->where('key', 'restaurant_phone')->value('value'));
        $this->assertSame('Keep Hero Title', DB::table('bamboo_cms_settings')->where('key', 'hero_title_vi')->value('value'));
        $this->assertSame('998877665544', DB::table('bamboo_cms_settings')->where('key', 'bank_account')->value('value'));

        // Reject non-image / fake png
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'upload_gallery_image',
            'filename' => 'evil.png',
            'image_base64' => 'data:image/png;base64,' . base64_encode(str_repeat('not-an-image', 20)),
        ])->assertStatus(422);

        // Reject gif
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'upload_gallery_image',
            'filename' => 'anim.gif',
            'image_base64' => 'data:image/gif;base64,R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==',
        ])->assertStatus(422);

        // R4: PNG bytes with a .webp name must be stored as .png (from real image type)
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FAAhKDveksOjmAAAAAElFTkSuQmCC', true);
        $r4 = $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'upload_gallery_image',
            'filename' => 'safari-photo.webp',
            'image_base64' => 'data:image/png;base64,' . base64_encode($pngBinary),
        ])->assertStatus(200);
        $r4Url = (string) $r4->json('image_url');
        $this->assertStringEndsWith('.png', $r4Url);
        @unlink(public_path(ltrim($r4Url, '/')));
    }

    public function test_review1_r1_r2_r3_r6_protections(): void
    {
        $h = ['X-Bamboo-Token' => 'mgr-token-wq02'];

        // R1: empty bank_account / bank_short_name / bank_holder -> 422, nothing saved
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_cms_settings',
            'settings' => [
                'bank_short_name' => 'VCB',
                'bank_account' => '',
                'bank_holder' => 'TEST',
            ],
        ])->assertStatus(422);
        $this->assertSame('ICB', DB::table('bamboo_cms_settings')->where('key', 'bank_short_name')->value('value'));
        $this->assertSame('998877665544', DB::table('bamboo_cms_settings')->where('key', 'bank_account')->value('value'));

        // R2: Wi-Fi edit without location, notes, display_order, is_hidden keeps existing values
        DB::table('bamboo_wifi_networks')->where('id', 1)->update([
            'location' => 'Khu Bãi Cát VIP',
            'notes' => 'Ghi chú quan trọng',
            'display_order' => 5,
            'is_hidden' => 1,
        ]);
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_wifi_network',
            'id' => 1,
            'name' => 'Guest Beach Renamed',
            'ssid' => 'Bamboo_Guest_5G',
            'password' => '',
            'keep_password' => true,
            'security_type' => 'WPA',
            'is_staff' => 0,
            'is_active' => 1,
        ])->assertStatus(200);
        $w1 = DB::table('bamboo_wifi_networks')->where('id', 1)->first();
        $this->assertSame('Khu Bãi Cát VIP', $w1->location);
        $this->assertSame('Ghi chú quan trọng', $w1->notes);
        $this->assertSame(5, (int) $w1->display_order);
        $this->assertSame(1, (int) $w1->is_hidden);

        // R3: Telegram saving only one field keeps the other; disconnect clears both
        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_cms_settings',
            'settings' => [
                'telegram_bot_token' => 'NEW-TG-TOKEN-123',
                'telegram_chat_id' => '',
            ],
        ])->assertStatus(200);
        $this->assertSame('NEW-TG-TOKEN-123', DB::table('bamboo_cms_settings')->where('key', 'telegram_bot_token')->value('value'));
        $this->assertSame('-100999888777', DB::table('bamboo_cms_settings')->where('key', 'telegram_chat_id')->value('value'));

        $this->withHeaders($h)->postJson('/admin/bamboo-cms/action', [
            'action' => 'disconnect_telegram',
        ])->assertStatus(200);
        $this->assertSame('', DB::table('bamboo_cms_settings')->where('key', 'telegram_bot_token')->value('value'));
        $this->assertSame('', DB::table('bamboo_cms_settings')->where('key', 'telegram_chat_id')->value('value'));

        // R6: turned-off table prints when requested by id (?tables=3)
        DB::table('dining_tables')->where('id', 3)->update(['is_enabled' => 0]);
        $this->withHeaders($h)->get('/qr-tables?tables=3')
            ->assertStatus(200)
            ->assertSee('B2');
    }
}
