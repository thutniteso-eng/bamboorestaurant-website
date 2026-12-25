<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminMenuPrintersTest extends TestCase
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
        Schema::dropIfExists('categories');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('menu_categories');
        Schema::dropIfExists('bamboo_printers');
        Schema::dropIfExists('bamboo_print_jobs');
        Schema::dropIfExists('dining_tables');
        Schema::dropIfExists('bamboo_table_sessions');

        Schema::create('admin_user_roles', function (Blueprint $table): void {
            $table->increments('user_role_id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
        });
        DB::table('admin_user_roles')->insert([
            ['user_role_id' => 1, 'name' => 'Manager', 'code' => 'manager'],
            ['user_role_id' => 2, 'name' => 'Kitchen', 'code' => 'kitchen'],
        ]);

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->string('password')->nullable();
            $table->string('pin_code', 20)->nullable();
            $table->unsignedInteger('user_role_id')->default(1);
            $table->string('pos_role')->nullable();
            $table->string('avatar_color')->nullable();
            $table->text('permissions_json')->nullable();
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
                'user_id' => 1,
                'name' => 'Manager',
                'username' => 'admin',
                'password' => Hash::make('secret'),
                'pin_code' => '8907',
                'user_role_id' => 1,
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
                'api_token' => 'mgr-token-agp052',
                'api_token_expires_at' => now()->addHours(16),
            ],
            [
                'user_id' => 6,
                'name' => 'Relay Printer',
                'username' => 'relay_printer',
                'password' => null,
                'pin_code' => null,
                'user_role_id' => 2,
                'pos_role' => 'kitchen',
                'super_user' => 0,
                'status' => 1,
                'api_token' => 'relay-token-agp052',
                'api_token_expires_at' => null,
            ],
        ]);

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });
        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'smtp_password', 'value' => 'FAKE-SMTP-SECRET-999'],
            ['key' => 'telegram_bot_token', 'value' => 'FAKE-TG-TOKEN-888'],
            ['key' => 'quick_modifiers_kitchen', 'value' => 'Ít cay, Không hành'],
            ['key' => 'quick_modifiers_bar', 'value' => 'Ít đá, Ít đường'],
            ['key' => 'wait_warning_minutes', 'value' => '15'],
            ['key' => 'wait_overdue_minutes', 'value' => '25'],
        ]);

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name');
            $table->string('name_vi')->nullable();
            $table->string('printer_station', 20)->default('kitchen');
            $table->integer('priority')->default(0);
            $table->tinyInteger('status')->default(1);
        });
        DB::table('categories')->insert([
            ['category_id' => 1, 'name' => 'Seafood', 'name_vi' => 'Hải sản', 'priority' => 1, 'status' => 1],
            ['category_id' => 2, 'name' => 'Drinks', 'name_vi' => 'Đồ uống', 'priority' => 2, 'status' => 1],
        ]);

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->string('shorthand_aliases')->nullable();
            $table->decimal('menu_price', 12, 2)->default(0);
            $table->string('printer_station', 20)->default('kitchen');
            $table->tinyInteger('is_sold_out')->default(0);
            $table->timestamp('sold_out_at')->nullable();
            $table->tinyInteger('menu_status')->default(1);
            $table->text('menu_description_vi')->nullable();
            $table->text('menu_description')->nullable();
            $table->text('ingredients_vi')->nullable();
            $table->text('ingredients_en')->nullable();
            $table->integer('prep_time_minutes')->default(15);
            $table->string('serving_size_vi')->nullable();
            $table->string('serving_size_en')->nullable();
            $table->string('highlight_tag_vi')->nullable();
            $table->string('highlight_tag_en')->nullable();
            $table->string('image_url')->nullable();
            $table->integer('menu_priority')->default(0);
            $table->timestamps();
        });
        DB::table('menus')->insert([
            'menu_id' => 10,
            'menu_name' => 'Coconut Cocktail',
            'menu_name_vi' => 'Cocktail Dừa',
            'shorthand_aliases' => 'dua, cocktail',
            'menu_price' => 150000,
            'printer_station' => 'bar',
            'is_sold_out' => 0,
            'menu_status' => 1,
            'menu_description_vi' => 'Mô tả VI',
            'menu_description' => 'Desc EN',
            'ingredients_vi' => 'Dừa tươi, Rum',
            'ingredients_en' => 'Coconut, Rum',
            'prep_time_minutes' => 10,
            'serving_size_vi' => '1 ly',
            'serving_size_en' => '1 glass',
            'highlight_tag_vi' => 'Món mới',
            'highlight_tag_en' => 'New',
        ]);

        Schema::create('menu_categories', function (Blueprint $table): void {
            $table->unsignedInteger('menu_id');
            $table->unsignedInteger('category_id');
        });
        DB::table('menu_categories')->insert(['menu_id' => 10, 'category_id' => 2]);

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('connection_type')->default('lan');
            $table->string('ip_address')->nullable();
            $table->integer('port')->default(9100);
            $table->string('station')->default('kitchen');
            $table->string('paper_width')->default('80mm');
            $table->integer('copies')->default(1);
            $table->tinyInteger('auto_print')->default(1);
            $table->string('font_family')->default('a');
            $table->string('font_size')->default('normal');
            $table->string('default_language')->default('vi');
            $table->string('footer_note')->nullable();
            $table->string('location_note')->nullable();
            $table->string('categories_summary')->nullable();
            $table->tinyInteger('is_default')->default(0);
            $table->tinyInteger('is_enabled')->default(1);
            $table->string('last_status')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamps();
        });
        DB::table('bamboo_printers')->insert([
            'id' => 1,
            'name' => 'Bar Printer',
            'connection_type' => 'lan',
            'ip_address' => '192.168.1.201',
            'port' => 9101,
            'station' => 'bar',
            'paper_width' => '58mm',
            'copies' => 2,
            'auto_print' => 0,
            'font_family' => 'roboto',
            'font_size' => 'large',
            'default_language' => 'en',
            'footer_note' => 'Cheers',
            'location_note' => 'Quầy Bar',
            'categories_summary' => 'Đồ uống',
            'is_default' => 0,
            'is_enabled' => 1,
        ]);

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->string('station')->nullable();
            $table->text('payload')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::dropIfExists('bamboo_reservations');
        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('reservation_code')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('zone_name')->nullable();
            $table->string('zone_code')->nullable();
        });
        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id')->default(1);
            $table->string('status')->default('open');
            $table->decimal('subtotal', 12, 2)->default(500000);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(500000);
            $table->timestamp('closed_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->tinyInteger('is_test')->default(0);
            $table->integer('guest_count')->default(2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        DB::table('bamboo_table_sessions')->insert([
            'id' => 1,
            'dining_table_id' => 1,
            'status' => 'open',
            'subtotal' => 500000,
            'discount_amount' => 0,
            'total_amount' => 500000,
        ]);
    }

    public function test_page_200_redirects_and_no_secrets_leaked(): void
    {
        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/menu-printers?tab=mon')
            ->assertStatus(200)
            ->assertDontSee('FAKE-SMTP-SECRET-999')
            ->assertDontSee('FAKE-TG-TOKEN-888')
            ->assertDontSee('serving_size:')
            ->assertDontSee('dietary_tags');

        DB::table('menus')->where('menu_id', 10)->update(['menu_name_vi' => 'Món </script><script>alert(1)</script>']);
        $resXss = $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/menu-printers?tab=mon')
            ->assertStatus(200);
        $this->assertStringNotContainsString('</script><script>alert(1)</script>', $resXss->getContent());

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/menu-printers?tab=mayin')
            ->assertStatus(200);

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/menu')
            ->assertRedirect('/admin/bamboo/menu-printers?tab=mon');

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/printers')
            ->assertRedirect('/admin/bamboo/menu-printers?tab=mayin');

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/happy-hour')
            ->assertRedirect('/admin/bamboo/menu-printers?tab=mon');

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/menu?v=old')
            ->assertStatus(200);

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->get('/admin/bamboo/printers?v=old')
            ->assertStatus(200);
    }

    public function test_printer_edit_name_preserves_all_other_fields_and_row_count(): void
    {
        $beforeCount = DB::table('bamboo_printers')->count();
        $before = (array) DB::table('bamboo_printers')->where('id', 1)->first();

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->postJson('/admin/bamboo-cms/action', [
                'action' => 'save_printer',
                'printer_id' => 1,
                'name' => 'Bar Printer Renamed',
                'connection_type' => 'lan',
                'ip_address' => '192.168.1.201',
                'port' => 9101,
                'station' => 'bar',
                'paper_width' => '58mm',
                'copies' => 2,
                'auto_print' => 0,
                'font_family' => 'roboto',
                'font_size' => 'large',
                'default_language' => 'en',
                'footer_note' => 'Cheers',
                'location_note' => 'Quầy Bar',
                'categories_summary' => 'Đồ uống',
                'is_default' => 0,
                'is_enabled' => 1,
            ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertSame($beforeCount, DB::table('bamboo_printers')->count());
        $after = (array) DB::table('bamboo_printers')->where('id', 1)->first();
        $this->assertSame('Bar Printer Renamed', $after['name']);
        foreach (['connection_type','ip_address','port','station','paper_width','copies','auto_print','font_family','font_size','default_language','footer_note','location_note','categories_summary','is_default','is_enabled'] as $col) {
            $this->assertSame($before[$col], $after[$col], "Column {$col} changed unexpectedly");
        }
    }

    public function test_price_only_save_preserves_all_fields_and_sold_out_state(): void
    {
        DB::table('menus')->where('menu_id', 10)->update(['is_sold_out' => 1]);
        $before = (array) DB::table('menus')->where('menu_id', 10)->first();
        $beforeCat = DB::table('menu_categories')->where('menu_id', 10)->value('category_id');

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->postJson('/admin/bamboo-cms/action', [
                'action' => 'save_menu_item',
                'menu_id' => 10,
                'menu_name_vi' => 'Cocktail Dừa',
                'menu_name' => 'Coconut Cocktail',
                'menu_price' => 180000,
                'category_id' => 2,
                'printer_station' => 'bar',
                'menu_description_vi' => 'Mô tả VI',
                'menu_description' => 'Desc EN',
                'ingredients_vi' => 'Dừa tươi, Rum',
                'ingredients_en' => 'Coconut, Rum',
                'serving_size_vi' => '1 ly',
                'serving_size_en' => '1 glass',
                'prep_time_minutes' => 10,
                'shorthand_aliases' => 'dua, cocktail',
                'highlight_tag_vi' => 'Món mới',
                'highlight_tag_en' => 'New',
                'menu_status' => 1,
            ])->assertStatus(200)->assertJson(['ok' => true]);

        $after = (array) DB::table('menus')->where('menu_id', 10)->first();
        $afterCat = DB::table('menu_categories')->where('menu_id', 10)->value('category_id');
        $this->assertEquals(180000, (float) $after['menu_price']);
        $this->assertSame($beforeCat, $afterCat);
        foreach ($before as $col => $val) {
            if (in_array($col, ['menu_price', 'updated_at'], true)) {
                continue;
            }
            $this->assertSame($val, $after[$col], "Column {$col} changed unexpectedly");
        }
    }

    public function test_relay_account_protected_in_save_and_toggle(): void
    {
        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->postJson('/bamboo/api/v1/mobile/staff/save', [
                'user_id' => 6,
                'name' => 'Relay Renamed',
                'username' => 'hacked_name',
                'pos_role' => 'manager',
                'pin_code' => '1234',
                'status' => 1,
            ])->assertStatus(200);

        $u = DB::table('admin_users')->where('user_id', 6)->first();
        $this->assertSame('relay_printer', $u->username);
        $this->assertSame('kitchen', $u->pos_role);
        $this->assertSame('relay-token-agp052', $u->api_token);

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->postJson('/bamboo/api/v1/mobile/staff/toggle-status', ['user_id' => 6])
            ->assertStatus(422);
    }

    public function test_apply_happy_hour_returns_422_and_leaves_session_unchanged(): void
    {
        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->postJson('/bamboo/api/v1/mobile/tables/action', [
                'action' => 'apply_happy_hour',
                'table_id' => 1,
            ])->assertStatus(422);

        $this->withHeader('X-Bamboo-Token', 'mgr-token-agp052')
            ->postJson('/bamboo/api/pos/action', [
                'action' => 'apply_happy_hour',
                'table_id' => 1,
            ])->assertStatus(422);

        $sess = DB::table('bamboo_table_sessions')->where('id', 1)->first();
        $this->assertEquals(0, (float) $sess->discount_amount);
        $this->assertEquals(500000, (float) $sess->total_amount);
    }
}
