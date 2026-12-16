<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bamboo\AdminReservationService;
use App\Services\Bamboo\EventDepositService;
use App\Services\Bamboo\OwnerDashboardService;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminBookingsRedesignTest extends TestCase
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
        Carbon::setTestNow();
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
            'bamboo_print_jobs',
            'bamboo_void_logs',
            'bamboo_expenses',
            'bamboo_reservations',
            'order_menus',
            'orders',
            'bamboo_table_sessions',
            'dining_tables',
            'menu_categories',
            'categories',
            'menus',
            'bamboo_printers',
            'bamboo_zreports',
            'bamboo_customers',
            'bamboo_wifi_networks',
            'bamboo_waitlist',
            'bamboo_service_calls',
            'bamboo_cms_settings',
            'bamboo_events',
            'admin_users',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('api_token', 120)->nullable();
            $table->string('pos_role', 32)->default('manager');
            $table->tinyInteger('super_user')->default(1);
            $table->tinyInteger('status')->default(1);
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

        Schema::create('bamboo_events', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('title')->nullable();
            $table->string('event_date')->nullable();
            $table->string('status', 20)->default('draft');
            $table->tinyInteger('is_featured')->default(0);
            $table->timestamps();
        });

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_area_id')->default(1);
            $table->string('name');
            $table->string('table_code', 32)->nullable();
            $table->string('zone_code', 32)->default('indoor');
            $table->string('zone_name', 64)->default('Nhà tre');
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
            $table->string('session_code', 64);
            $table->string('status', 32)->default('open');
            $table->tinyInteger('is_test')->default(0);
            $table->unsignedInteger('guest_count')->default(2);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('payment_method', 32)->nullable();
            $table->string('payment_status', 32)->default('pending');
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
            $table->string('last_name')->default('');
            $table->string('email')->default('');
            $table->string('telephone')->default('');
            $table->integer('location_id')->default(1);
            $table->text('cart')->default('[]');
            $table->integer('total_items')->default(0);
            $table->string('payment')->default('cod');
            $table->string('order_type')->default('dine_in');
            $table->string('order_source', 32)->default('pos');
            $table->unsignedInteger('round_number')->default(1);
            $table->time('order_time')->default('12:00:00');
            $table->date('order_date')->default('2026-12-17');
            $table->decimal('order_total', 15, 4)->default(0);
            $table->integer('status_id')->default(5);
            $table->tinyInteger('is_test')->default(0);
            $table->string('pos_status', 32)->default('completed');
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->decimal('menu_price', 15, 4)->default(0);
            $table->tinyInteger('menu_status')->default(1);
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
            $table->string('item_status', 32)->default('served');
            $table->string('printer_station', 32)->default('kitchen');
            $table->tinyInteger('is_cancelled')->default(0);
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

        Schema::create('bamboo_void_logs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('table_session_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('table_name', 50)->nullable();
            $table->unsignedInteger('menu_id')->nullable();
            $table->string('item_name', 200);
            $table->integer('qty_cancelled')->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('amount_cancelled', 15, 2)->default(0);
            $table->string('printer_station', 50)->default('kitchen');
            $table->string('cancel_reason', 255)->nullable();
            $table->string('cancelled_by', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('reservation_code', 32)->unique();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 40);
            $table->string('customer_email', 120)->nullable();
            $table->integer('guest_count')->default(2);
            $table->integer('adults')->nullable();
            $table->integer('kids')->default(0);
            $table->date('reservation_date');
            $table->string('reservation_time', 16);
            $table->string('preferred_zone', 32)->default('indoor');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->text('notes')->nullable();
            $table->longText('preorder_json')->nullable();
            $table->string('locale', 10)->default('en');
            $table->string('status', 32)->default('pending');
            $table->tinyInteger('deposit_required')->default(0);
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->decimal('deposit_unit_amount', 12, 2)->default(0);
            $table->string('deposit_reason', 255)->nullable();
            $table->string('deposit_status', 20)->default('exempt');
            $table->text('deposit_vietqr_url')->nullable();
            $table->timestamp('email_notified_at')->nullable();
            $table->timestamp('confirmation_email_sent_at')->nullable();
            $table->timestamp('whatsapp_opened_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_print_jobs', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('station', 32)->default('kitchen');
            $table->string('job_type', 32)->default('kitchen_ticket');
            $table->text('payload')->default('{}');
            $table->string('status', 32)->default('pending');
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_printers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('station', 32)->default('kitchen');
            $table->tinyInteger('is_enabled')->default(1);
            $table->timestamps();
        });

        Schema::create('bamboo_zreports', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('report_date');
            $table->decimal('real_revenue', 15, 2)->default(0);
            $table->decimal('test_revenue', 15, 2)->default(0);
            $table->integer('real_bills_count')->default(0);
            $table->integer('test_bills_count')->default(0);
            $table->decimal('cash_amount', 15, 2)->default(0);
            $table->decimal('bank_amount', 15, 2)->default(0);
            $table->decimal('card_amount', 15, 2)->default(0);
            $table->text('payload_json')->nullable();
            $table->tinyInteger('sent_to_telegram')->default(1);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_customers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('email')->nullable();
            $table->string('preferred_locale', 10)->nullable();
            $table->string('tier', 20)->nullable();
            $table->integer('total_visits')->default(0);
            $table->decimal('total_spent', 15, 2)->default(0);
            $table->timestamp('last_visit_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_wifi_networks', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('ssid')->default('Bamboo');
            $table->integer('display_order')->default(1);
        });

        Schema::create('bamboo_waitlist', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('status')->default('waiting');
            $table->timestamps();
        });

        Schema::create('bamboo_service_calls', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    private function seedFixtures(): void
    {
        DB::table('admin_users')->insert([
            'user_id' => 1,
            'name' => 'Owner Admin',
            'email' => 'owner@bamboo.test',
            'username' => 'owner',
            'api_token' => 'mgr-token-agp039',
            'pos_role' => 'manager',
            'super_user' => 1,
            'status' => 1,
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 1, 'name' => 'Bàn C1', 'table_code' => 'C1', 'zone_code' => 'beach', 'zone_name' => 'Bãi cát', 'min_capacity' => 2, 'max_capacity' => 6, 'priority' => 1, 'is_enabled' => 1],
            ['id' => 2, 'name' => 'Bàn C2', 'table_code' => 'C2', 'zone_code' => 'beach', 'zone_name' => 'Bãi cát', 'min_capacity' => 2, 'max_capacity' => 4, 'priority' => 2, 'is_enabled' => 1],
            ['id' => 3, 'name' => 'Bàn A3', 'table_code' => 'A3', 'zone_code' => 'indoor', 'zone_name' => 'Nhà tre', 'min_capacity' => 2, 'max_capacity' => 6, 'priority' => 3, 'is_enabled' => 1],
        ]);

        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'deposit_events_json', 'value' => EventDepositService::defaultEventsJson()],
            ['key' => 'reservation_notify_email', 'value' => 'staff@bamboo.test'],
            ['key' => 'smtp_password', 'value' => 'secret-already-saved'],
        ]);
    }

    private function runMigrationUp(): void
    {
        $migration = require database_path('migrations/2026_12_17_000001_add_booking_source_confirm_noshow_to_bamboo_reservations.php');
        $migration->up();
    }

    private function loginOwner(): void
    {
        $user = User::find(1);
        $this->assertNotNull($user);
        AdminAuth::login($user);
    }

    public function test_migration_adds_and_rolls_back_columns_and_backfills_source(): void
    {
        DB::table('bamboo_reservations')->insert([
            'reservation_code' => 'BB-OLD1',
            'customer_name' => 'Old Website Guest',
            'customer_phone' => '0901234567',
            'guest_count' => 2,
            'reservation_date' => '2026-12-17',
            'reservation_time' => '18:00',
            'status' => 'confirmed',
        ]);

        $this->runMigrationUp();

        $this->assertTrue(Schema::hasColumns('bamboo_reservations', ['source', 'confirmed_at', 'confirmed_by', 'no_show_at']));
        $row = DB::table('bamboo_reservations')->where('reservation_code', 'BB-OLD1')->first();
        $this->assertSame('website', $row->source);

        $migration = require database_path('migrations/2026_12_17_000001_add_booking_source_confirm_noshow_to_bamboo_reservations.php');
        $migration->down();

        $this->assertFalse(Schema::hasColumn('bamboo_reservations', 'source'));
        $this->assertFalse(Schema::hasColumn('bamboo_reservations', 'confirmed_at'));
        $this->assertFalse(Schema::hasColumn('bamboo_reservations', 'confirmed_by'));
        $this->assertFalse(Schema::hasColumn('bamboo_reservations', 'no_show_at'));
    }

    public function test_manual_booking_creation_lookup_free_tables_and_event_deposit(): void
    {
        $this->runMigrationUp();
        $this->loginOwner();
        Mail::fake();

        Carbon::setTestNow(Carbon::create(2026, 12, 17, 15, 0, 0, 'Asia/Ho_Chi_Minh'));

        // Seed previous guest booking + customer + overlapping booking + live open session
        DB::table('bamboo_reservations')->insert([
            'reservation_code' => 'BB-PREV1',
            'customer_name' => 'Minh Đức',
            'customer_phone' => '+84905123456',
            'customer_email' => 'duc@example.com',
            'guest_count' => 4,
            'adults' => 4,
            'kids' => 0,
            'reservation_date' => '2026-11-28',
            'reservation_time' => '18:30',
            'preferred_zone' => 'beach_sunset',
            'assigned_table_id' => 1,
            'locale' => 'vi',
            'status' => 'completed',
            'source' => 'phone',
        ]);
        DB::table('bamboo_reservations')->insert([
            'reservation_code' => 'BB-CONFLICT',
            'customer_name' => 'Conflict Guest',
            'customer_phone' => '0919998887',
            'guest_count' => 2,
            'reservation_date' => '2026-12-17',
            'reservation_time' => '18:00',
            'preferred_zone' => 'beach_sunset',
            'assigned_table_id' => 1,
            'status' => 'confirmed',
            'source' => 'website',
        ]);

        // Table 3 currently open in today's POS -> busy for today's slot!
        DB::table('bamboo_table_sessions')->insert([
            'dining_table_id' => 3,
            'session_code' => 'OPEN-A3',
            'status' => 'open',
            'is_test' => 0,
            'opened_at' => '2026-12-17 14:30:00',
        ]);

        // 1. Lookup guest by domestic 0-prefix phone finds +84905123456
        $lookup = $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_lookup_guest',
            'phone' => '0905 123 456',
        ]);
        $lookup->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'guest' => [
                    'found' => true,
                    'visits_count' => 1,
                    'last_visit_ddmm' => '28/11',
                    'customer_name' => 'Minh Đức',
                    'locale' => 'vi',
                ],
            ]);

        // 2. Free tables at 18:30 today: Table 1 conflicts (±120m w/ 18:00), Table 3 open POS -> only Table 2 free!
        $tablesRes = $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_free_tables',
            'date' => '2026-12-17',
            'time' => '18:30',
        ]);
        $tablesRes->assertStatus(200)->assertJson(['ok' => true]);
        $freeIds = array_column($tablesRes->json('tables'), 'id');
        $this->assertContains(2, $freeIds);
        $this->assertNotContains(1, $freeIds);
        $this->assertNotContains(3, $freeIds);

        // 3. Create manual booking for regular date -> confirmed immediately, deposit_required=0, confirmed_by=1
        $createRegular = $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_create_manual',
            'source' => 'whatsapp',
            'customer_name' => 'Minh Đức',
            'phone_country_code' => '+84',
            'customer_phone' => '0905123456',
            'locale' => 'vi',
            'reservation_date' => '2026-12-17',
            'reservation_time' => '18:30',
            'adults' => 2,
            'kids' => 1,
            'preferred_zone' => 'beach_sunset',
            'assigned_table_id' => 2,
            'notes' => 'Bàn sát mép nước',
        ]);
        $createRegular->assertStatus(200)->assertJson([
            'ok' => true,
            'booking' => [
                'source' => 'whatsapp',
                'status' => 'confirmed',
                'adults' => 2,
                'kids' => 1,
                'guests' => 3,
                'deposit_required' => false,
                'table_short' => 'C2',
            ],
        ]);
        $regRow = DB::table('bamboo_reservations')->where('id', $createRegular->json('booking.id'))->first();
        $this->assertSame('whatsapp', $regRow->source);
        $this->assertSame(1, (int) $regRow->confirmed_by);
        $this->assertNotNull($regRow->confirmed_at);

        // 4. Festive night NYE (2026-12-31 19:00, 2 adults + 1 kid) -> AG-025 deposit = 1,000,000 đ pending!
        $eval = $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_eval_deposit',
            'date' => '2026-12-31',
            'time' => '19:00',
            'adults' => 2,
        ]);
        $eval->assertStatus(200)->assertJson([
            'ok' => true,
            'deposit' => [
                'deposit_required' => true,
                'deposit_amount' => 1000000,
            ],
        ]);

        $createNye = $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_create_manual',
            'source' => 'phone',
            'customer_name' => 'Thomas Weber',
            'phone_country_code' => '+49',
            'customer_phone' => '15112345678',
            'locale' => 'de',
            'reservation_date' => '2026-12-31',
            'reservation_time' => '19:00',
            'adults' => 2,
            'kids' => 1,
            'preferred_zone' => 'beach_sunset',
        ]);
        $createNye->assertStatus(200)->assertJson([
            'ok' => true,
            'booking' => [
                'source' => 'phone',
                'status' => 'confirmed',
                'deposit_required' => true,
                'deposit_amount' => 1000000,
                'deposit_status' => 'pending',
                'primary_action' => ['key' => 'confirm_deposit'],
            ],
        ]);
    }

    public function test_primary_button_state_machine_no_show_cancel_and_owner_dashboard_sync(): void
    {
        $this->runMigrationUp();
        $this->loginOwner();
        $now = Carbon::create(2026, 12, 17, 17, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);

        // State 1: pending -> confirm_wa
        $pendingObj = (object) [
            'id' => 10, 'status' => 'pending', 'reservation_date' => '2026-12-17', 'reservation_time' => '18:30',
            'deposit_required' => 0, 'deposit_amount' => 0, 'deposit_status' => 'exempt',
            'assigned_table_id' => 0, 'preferred_zone' => 'indoor',
        ];
        $this->assertSame('confirm_wa', AdminReservationService::resolvePrimaryAction($pendingObj, $now, null)['key']);

        // State 2: confirmed + deposit pending -> confirm_deposit
        $depositObj = (object) [
            'id' => 11, 'status' => 'confirmed', 'reservation_date' => '2026-12-31', 'reservation_time' => '19:00',
            'deposit_required' => 1, 'deposit_amount' => 1000000, 'deposit_status' => 'pending',
            'assigned_table_id' => 2, 'preferred_zone' => 'beach_sunset',
        ];
        $this->assertSame('confirm_deposit', AdminReservationService::resolvePrimaryAction($depositObj, $now, 'C2')['key']);

        // State 3a: confirmed + NO table (even within/before 30 min) -> assign_table "Gán bàn" (R1)
        $noTableObj = (object) [
            'id' => 119, 'status' => 'confirmed', 'reservation_date' => '2026-12-17', 'reservation_time' => '18:15',
            'deposit_required' => 0, 'deposit_amount' => 0, 'deposit_status' => 'exempt',
            'assigned_table_id' => 0, 'preferred_zone' => 'indoor',
        ];
        $actNoTbl = AdminReservationService::resolvePrimaryAction($noTableObj, $now, null);
        $this->assertSame('assign_table', $actNoTbl['key']);
        $this->assertSame('Gán bàn', $actNoTbl['card_label']);

        // State 3b: confirmed + table assigned, MORE than 30 min early -> never "Khách đã đến" (R1)
        $earlyObj = (object) [
            'id' => 120, 'status' => 'confirmed', 'reservation_date' => '2026-12-17', 'reservation_time' => '19:30',
            'deposit_required' => 0, 'deposit_amount' => 0, 'deposit_status' => 'exempt',
            'assigned_table_id' => 2, 'preferred_zone' => 'beach',
        ];
        $actEarly = AdminReservationService::resolvePrimaryAction($earlyObj, $now, 'C2');
        $this->assertSame('none', $actEarly['key']);
        $this->assertSame('', $actEarly['card_label']);

        // State 3c: confirmed (no deposit pending, table assigned, arriving within 30 min) -> mark_seated with table code & POS URL
        $confirmedObj = (object) [
            'id' => 12, 'status' => 'confirmed', 'reservation_date' => '2026-12-17', 'reservation_time' => '17:20',
            'deposit_required' => 0, 'deposit_amount' => 0, 'deposit_status' => 'exempt',
            'assigned_table_id' => 2, 'preferred_zone' => 'beach_sunset',
        ];
        $act3 = AdminReservationService::resolvePrimaryAction($confirmedObj, $now, 'C2');
        $this->assertSame('mark_seated', $act3['key']);
        $this->assertStringContainsString('mở C2 trên POS', $act3['detail_label']);
        $this->assertSame('/pos-app?table_id=2', $act3['pos_url']);

        // State 4: seated -> send_thank_you
        $seatedObj = (object) [
            'id' => 13, 'status' => 'seated', 'reservation_date' => '2026-12-17', 'reservation_time' => '18:00',
            'deposit_required' => 0, 'deposit_amount' => 0, 'deposit_status' => 'exempt',
            'assigned_table_id' => 2, 'preferred_zone' => 'beach_sunset',
        ];
        $this->assertSame('send_thank_you', AdminReservationService::resolvePrimaryAction($seatedObj, $now, 'C2')['key']);

        // Insert DB records for Admin no-show, POS Mobile API no-show, Cancel with reason, & OwnerDashboard sync
        $id1 = DB::table('bamboo_reservations')->insertGetId([
            'reservation_code' => 'BB-NS1',
            'customer_name' => 'NoShow Admin',
            'customer_phone' => '0901112222',
            'guest_count' => 2,
            'reservation_date' => '2026-12-17',
            'reservation_time' => '17:30',
            'status' => 'confirmed',
            'source' => 'zalo',
        ]);
        $id2 = DB::table('bamboo_reservations')->insertGetId([
            'reservation_code' => 'BB-NS2',
            'customer_name' => 'NoShow Mobile',
            'customer_phone' => '0901113333',
            'guest_count' => 2,
            'reservation_date' => '2026-12-18',
            'reservation_time' => '18:00',
            'status' => 'confirmed',
            'source' => 'walkin',
        ]);

        // Mark BB-NS1 no_show via Admin action
        $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_mark_no_show',
            'reservation_id' => $id1,
        ])->assertStatus(200)->assertJson([
            'ok' => true,
            'booking' => ['status' => 'no_show', 'status_label' => 'Không đến'],
        ]);
        $this->assertNotNull(DB::table('bamboo_reservations')->where('id', $id1)->value('no_show_at'));

        // Mark BB-NS2 no_show via POS Mobile API (which also handles tomorrow's no-show -> excluded from tomorrow_bookings!)
        $this->withHeaders(['X-Bamboo-Token' => 'mgr-token-agp039'])
            ->postJson('/bamboo/api/v1/mobile/reservations/action', ['reservation_id' => $id2, 'action' => 'no_show'])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        // OwnerDashboardService reflects source_label + no_show_today (excludes no_show from tomorrow_bookings)
        $dash = app(OwnerDashboardService::class);
        $bookingsTab = $dash->buildBookingsTab($now);
        $this->assertSame(2, $bookingsTab['summary']['no_show_bookings']);
        $todayGroup = collect($bookingsTab['days'])->firstWhere('date', '2026-12-17');
        $first = collect($todayGroup['bookings'] ?? [])->firstWhere('id', $id1);
        $this->assertNotNull($first);
        $this->assertSame('Zalo', $first['source_label']);

        $summary = $dash->buildDailySummary($now);
        $this->assertSame(1, $summary['data']['no_show_today']);
        $this->assertSame(0, $summary['data']['tomorrow_bookings']);
        $this->assertStringContainsString('Hôm nay không đến: 1 đơn', $summary['message']);

        // Inline update + cancel with reason
        $id3 = DB::table('bamboo_reservations')->insertGetId([
            'reservation_code' => 'BB-CAN1',
            'customer_name' => 'Cancel Guest',
            'customer_phone' => '0904445555',
            'guest_count' => 2,
            'reservation_date' => '2026-12-17',
            'reservation_time' => '19:30',
            'status' => 'pending',
            'source' => 'website',
        ]);
        $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_update_fields',
            'reservation_id' => $id3,
            'adults' => 4,
            'kids' => 1,
            'assigned_table_id' => 2,
        ])->assertStatus(200)->assertJson([
            'ok' => true,
            'booking' => ['adults' => 4, 'kids' => 1, 'guests' => 5, 'table_short' => 'C2'],
        ]);

        $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'reservation_cancel_with_reason',
            'reservation_id' => $id3,
            'reason' => 'Khách đổi lịch bay',
        ])->assertStatus(200)->assertJson([
            'ok' => true,
            'booking' => ['status' => 'cancelled'],
        ]);
        $this->assertStringContainsString('Khách đổi lịch bay', (string) DB::table('bamboo_reservations')->where('id', $id3)->value('notes'));
    }

    public function test_admin_screen_routes_preserve_code_link_v_old_and_do_not_overwrite_smtp_password(): void
    {
        $this->runMigrationUp();
        $this->loginOwner();

        DB::table('bamboo_reservations')->insert([
            'reservation_code' => 'BB-LINK1',
            'customer_name' => 'Elena',
            'customer_phone' => '0907778888',
            'guest_count' => 2,
            'reservation_date' => '2026-12-17',
            'reservation_time' => '19:00',
            'status' => 'confirmed',
            'source' => 'website',
        ]);

        // New screen renders redesign, preserves ?code= compat, never exposes saved SMTP password literal
        $resp = $this->get('/admin/bamboo/reservations?code=BB-LINK1');
        $resp->assertStatus(200)
            ->assertSee('Đặt bàn mới')
            ->assertSee('filterReservationsByCode')
            ->assertSee('resCodeFilterBanner')
            ->assertDontSee('secret-already-saved')
            ->assertDontSee('nvhkojzecpzvnouh');

        // ?v=old renders preserved legacy screen
        $this->get('/admin/bamboo/reservations?v=old')
            ->assertStatus(200)
            ->assertSee('Quản Lý Đặt Bàn');

        // Saving SMTP settings with blank password preserves existing DB value
        $this->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_cms_settings',
            'settings' => [
                'reservation_notify_email' => 'booking@bamboo.test',
                'smtp_password' => '',
            ],
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertSame('secret-already-saved', DB::table('bamboo_cms_settings')->where('key', 'smtp_password')->value('value'));
        $this->assertSame('booking@bamboo.test', DB::table('bamboo_cms_settings')->where('key', 'reservation_notify_email')->value('value'));
    }
}
