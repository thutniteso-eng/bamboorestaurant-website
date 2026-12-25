<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Bamboo\BambooSystemController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventDepositTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-12-19 10:00:00', 'Asia/Ho_Chi_Minh'));

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        // Prevent actual SMTP calls during tests
        Mail::fake();
        RateLimiter::clear('public_reservation_api:127.0.0.1');

        Schema::dropIfExists('bamboo_reservations');
        Schema::dropIfExists('bamboo_cms_settings');

        Schema::create('bamboo_cms_settings', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });

        Schema::create('bamboo_reservations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('reservation_code', 32);
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->integer('guest_count')->default(2);
            $table->date('reservation_date');
            $table->string('reservation_time', 10);
            $table->string('preferred_zone', 20)->default('beach');
            $table->unsignedInteger('assigned_table_id')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending');
            $table->tinyInteger('deposit_required')->default(0);
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->string('deposit_status', 20)->default('exempt');
            $table->timestamp('deposit_paid_at')->nullable();
            $table->text('deposit_vietqr_url')->nullable();
            $table->string('locale', 10)->nullable();
            $table->string('email_notified_to')->nullable();
            $table->timestamp('email_notified_at')->nullable();
            $table->string('email_status')->nullable();
            $table->timestamps();
        });

        $migration = require base_path('database/migrations/2026_12_08_000001_add_event_deposit_columns_to_bamboo_reservations.php');
        $migration->up();
    }

    public function test_case_1_regular_day_sand_1800_requires_no_deposit(): void
    {
        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => 'AG025 Regular Day',
            'phone' => '0901234567',
            'date' => '2026-12-15',
            'time' => '18:00',
            'guests' => 2,
            'adults' => 2,
            'kids' => 0,
            'area' => 'sand',
            'lang' => 'vi',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'deposit_required' => false,
                'deposit_amount' => 0,
                'deposit_reason' => null,
            ]);

        $row = DB::table('bamboo_reservations')->first();
        $this->assertSame(0, (int) $row->deposit_required);
        $this->assertSame(0.0, (float) $row->deposit_amount);
        $this->assertSame('exempt', $row->deposit_status);
        $this->assertNull($row->deposit_reason);
    }

    public function test_case_2_dec_31_sand_1800_adults_3_kids_1_requires_1500000_deposit_and_correct_vietqr(): void
    {
        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => 'AG025 NYE Family',
            'phone' => '0901234568',
            'email' => 'guest@testing.invalid',
            'date' => '2026-12-31',
            'time' => '18:00',
            'guests' => 4,
            'adults' => 3,
            'kids' => 1,
            'area' => 'sand',
            'lang' => 'vi',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'deposit_required' => true,
                'deposit_amount' => 1500000,
                'deposit_unit_amount' => 500000,
                'deposit_reason' => 'Giáng Sinh & Năm mới 2026',
                'reservation' => [
                    'guests' => 4,
                    'adults' => 3,
                    'kids' => 1,
                    'deposit_required' => true,
                    'deposit_amount' => 1500000,
                ],
            ]);

        $vietQr = (string) $res->json('deposit_vietqr_url');
        $this->assertStringContainsString('amount=1500000', $vietQr);

        $row = DB::table('bamboo_reservations')->first();
        $this->assertSame(1, (int) $row->deposit_required);
        $this->assertSame(1500000.0, (float) $row->deposit_amount);
        $this->assertSame(500000.0, (float) $row->deposit_unit_amount);
        $this->assertSame(3, (int) $row->adults);
        $this->assertSame(1, (int) $row->kids);
        $this->assertSame('Giáng Sinh & Năm mới 2026', $row->deposit_reason);
        $this->assertSame('pending', $row->deposit_status);

        // Verify email templates (customer VI/EN & staff) contain exact deposit text & VietQR
        $ctrl = app(BambooSystemController::class);
        $ref = new \ReflectionClass($ctrl);
        $emailData = [
            'reservation_code' => $row->reservation_code,
            'customer_name' => 'AG025 NYE Family',
            'customer_phone' => '0901234568',
            'customer_email' => 'guest@testing.invalid',
            'reservation_date' => '2026-12-31',
            'reservation_time' => '18:00',
            'guest_count' => 4,
            'adults' => 3,
            'kids' => 1,
            'preferred_zone_label' => 'Khu Bãi Cát',
            'deposit_required' => 1,
            'deposit_amount' => 1500000,
            'deposit_unit_amount' => 500000,
            'deposit_reason' => 'Giáng Sinh & Năm mới 2026',
            'free_kids_under_age' => 12,
            'deposit_vietqr_url' => $vietQr,
        ];

        $mCustHtml = $ref->getMethod('buildCustomerReservationEmailHtml');
        $mCustHtml->setAccessible(true);
        $viHtml = (string) $mCustHtml->invoke($ctrl, $emailData, 'vi');
        $this->assertStringContainsString('CHƯA xác nhận cho tới khi nhận cọc 1.500.000đ', $viHtml);
        $this->assertStringContainsString('amount=1500000', $viHtml);

        $enHtml = (string) $mCustHtml->invoke($ctrl, $emailData, 'fr'); // non-VI falls back to EN
        $this->assertStringContainsString('NOT confirmed until the deposit of 1.500.000đ is received', $enHtml);
        $this->assertStringContainsString('amount=1500000', $enHtml);

        $mStaffHtml = $ref->getMethod('buildStaffReservationEmailHtml');
        $mStaffHtml->setAccessible(true);
        $staffHtml = (string) $mStaffHtml->invoke($ctrl, $emailData);
        $this->assertStringContainsString('Chờ cọc: 1.500.000đ (3 NL × 500.000đ', $staffHtml);
        $this->assertStringContainsString('Giáng Sinh &amp; Năm mới 2026', $staffHtml);
    }

    public function test_case_3_dec_24_hall_2000_adults_2_requires_1000000_deposit(): void
    {
        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => 'AG025 Xmas Hall',
            'phone' => '0901234569',
            'date' => '2026-12-24',
            'time' => '20:00',
            'guests' => 2,
            'adults' => 2,
            'area' => 'hall',
            'lang' => 'en',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'deposit_required' => true,
                'deposit_amount' => 1000000,
                'deposit_reason' => 'Giáng Sinh & Năm mới 2026',
            ]);
        $this->assertStringContainsString('amount=1000000', (string) $res->json('deposit_vietqr_url'));
    }

    public function test_case_4_omitting_adults_and_kids_defaults_adults_to_guests(): void
    {
        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => 'AG025 Legacy Form',
            'phone' => '0901234570',
            'date' => '2026-12-25',
            'time' => '19:00',
            'guests' => 3,
            'area' => 'sand',
            'lang' => 'en',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'deposit_required' => true,
                'deposit_amount' => 1500000,
                'reservation' => [
                    'guests' => 3,
                    'adults' => 3,
                    'kids' => 0,
                ],
            ]);
    }

    public function test_case_5_adults_plus_kids_not_equal_guests_returns_422(): void
    {
        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => 'AG025 Mismatch',
            'phone' => '0901234571',
            'date' => '2026-12-31',
            'time' => '18:00',
            'guests' => 4,
            'adults' => 2,
            'kids' => 1,
            'area' => 'sand',
            'lang' => 'vi',
        ]);

        $res->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    protected function tearDown(): void
    {
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }
}
