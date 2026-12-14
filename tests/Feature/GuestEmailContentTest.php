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

class GuestEmailContentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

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

        // Mirror production CMS config where festive deposits are currently disabled (enabled=false)
        // and CMS holds official FACTS address & 09:00-23:00 opening hours.
        DB::table('bamboo_cms_settings')->upsert([
            [
                'key' => 'deposit_events_json',
                'value' => json_encode([[
                    'name' => 'Giáng Sinh & Năm mới 2026',
                    'dates' => ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01'],
                    'time_start' => '17:00',
                    'time_end' => '22:00',
                    'amount_per_adult' => 500000,
                    'free_kids_under_age' => 12,
                    'enabled' => false,
                ]], JSON_UNESCAPED_UNICODE),
            ],
            [
                'key' => 'open_hours_vi',
                'value' => '9:00 – 23:00 (Mở cửa hàng ngày)',
            ],
            [
                'key' => 'open_hours_en',
                'value' => '9:00 AM – 11:00 PM (Open Daily)',
            ],
            [
                'key' => 'open_hours_ru',
                'value' => '9:00 – 23:00 (Ежедневно)',
            ],
            [
                'key' => 'restaurant_address_vi',
                'value' => 'Tổ 5, Khu phố Ông Lang, Cửa Dương, Đặc khu Phú Quốc, tỉnh An Giang (khu vực Dinh Bà – Bãi biển Ông Lang)',
            ],
            [
                'key' => 'restaurant_address_en',
                'value' => 'Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province, Vietnam (Dinh Ba – Ong Lang Beach area)',
            ],
            [
                'key' => 'restaurant_address_ru',
                'value' => 'Группа 5, квартал Онг Ланг, Куа Зыонг, особая зона Фукуок, провинция Анзянг, Вьетнам (район Динь Ба – пляж Онг Ланг)',
            ],
        ], ['key'], ['value']);
    }

    public function test_regular_day_all_8_locales_use_request_received_copy_facts_and_localized_dates(): void
    {
        $ctrl = app(BambooSystemController::class);
        $ref = new \ReflectionClass($ctrl);
        $mHtml = $ref->getMethod('buildCustomerReservationEmailHtml');
        $mHtml->setAccessible(true);
        $mText = $ref->getMethod('buildCustomerReservationEmailPlainText');
        $mText->setAccessible(true);

        $data = [
            'reservation_code' => 'BB-REG01',
            'customer_name' => 'Alice Tester',
            'customer_phone' => '+84 901 234 567',
            'reservation_date' => '2026-12-24',
            'reservation_time' => '12:00', // Daytime regular booking (outside 17:00-22:00 festive dinner)
            'guest_count' => 2,
            'preferred_zone_label' => 'Beach Area',
            'special_request' => 'Quiet table near the trees',
        ];

        $expectedDates = [
            'vi' => 'Thứ Năm, 24/12/2026',
            'en' => 'Thursday, 24 Dec 2026',
            'ru' => 'Четверг, 24.12.2026',
            'de' => 'Donnerstag, 24.12.2026',
            'fr' => 'Jeudi, 24 déc. 2026',
            'ja' => '2026年12月24日（木）',
            'ko' => '2026년 12월 24일 (목)',
            'zh' => '2026年12月24日（周四）',
        ];

        $expectedBadges = [
            'vi' => '📩 ĐÃ NHẬN YÊU CẦU – NHÂN VIÊN SẼ XÁC NHẬN TRONG 2 GIỜ',
            'en' => "📩 REQUEST RECEIVED – WE'LL CONFIRM WITHIN 2 HOURS",
            'ru' => '📩 ЗАПРОС ПОЛУЧЕН – ПОДТВЕРДИМ В ТЕЧЕНИЕ 2 ЧАСОВ',
            'de' => '📩 ANFRAGE ERHALTEN – BESTÄTIGUNG INNERHALB VON 2 STUNDEN',
            'fr' => '📩 DEMANDE REÇUE – CONFIRMATION SOUS 2 HEURES',
            'ja' => '📩 リクエスト受付済み – 2時間以内に確認のご連絡をいたします',
            'ko' => '📩 요청 접수 완료 – 2시간 이내에 확정 안내드리겠습니다',
            'zh' => '📩 已收到申请 – 我们将在2小时内联系确认',
        ];

        foreach ($expectedDates as $locale => $expectedDate) {
            $subject = $ctrl->buildCustomerReservationEmailSubject($data, $locale);
            $this->assertStringContainsString('#BB-REG01', $subject);
            $this->assertStringNotContainsString('2026-12-24', $subject);
            $this->assertStringNotContainsString('Confirmed', $subject);
            $this->assertStringNotContainsString('Xác nhận', $subject);

            $html = (string) $mHtml->invoke($ctrl, $data, $locale);
            $text = (string) $mText->invoke($ctrl, $data, $locale);

            $this->assertStringContainsString($expectedDate, $html, "Missing localized date in HTML for {$locale}");
            $this->assertStringContainsString($expectedDate, $text, "Missing localized date in Text for {$locale}");
            $this->assertStringContainsString($expectedBadges[$locale], $html, "Missing badge in HTML for {$locale}");
            $this->assertStringContainsString($expectedBadges[$locale], $text, "Missing badge in Text for {$locale}");

            // Must NEVER contain old wrong hours, old Kien Giang address, raw ISO date, or "Confirmed" wording
            $this->assertStringNotContainsString('10:00', $html);
            $this->assertStringNotContainsString('10:00', $text);
            $this->assertStringNotContainsString('10h00', $html);
            $this->assertStringNotContainsString('Kiên Giang', $html);
            $this->assertStringNotContainsString('Kien Giang', $html);
            $this->assertStringNotContainsString('Kiên Giang', $text);
            $this->assertStringNotContainsString('Kien Giang', $text);
            $this->assertStringNotContainsString('2026-12-24', $html);
            $this->assertStringNotContainsString('2026-12-24', $text);
            $this->assertStringNotContainsString('TABLE RESERVATION CONFIRMED', $html);
            $this->assertStringNotContainsString('XÁC NHẬN ĐẶT BÀN THÀNH CÔNG', $html);
            $this->assertStringNotContainsString('15–20', $html);
            $this->assertStringNotContainsString('15 – 20', $html);
            $this->assertStringNotContainsString('15〜20', $html);
            $this->assertStringNotContainsString('15~20', $html);
            $this->assertStringNotContainsString('15 à 20', $html);
            $this->assertStringNotContainsString('15–20', $text);
            $this->assertStringNotContainsString('15 – 20', $text);
            $this->assertStringNotContainsString('15 à 20', $text);
            $this->assertStringNotContainsString('Estimated total is for reference only', $html);
            $this->assertStringNotContainsString('Chi tiết đặt trước', $html);
        }
    }

    public function test_festive_with_guest_summary_escapes_html_caps_1000_hides_internal_note_and_keeps_staff_note(): void
    {
        $ctrl = app(BambooSystemController::class);
        $ref = new \ReflectionClass($ctrl);
        $mHtml = $ref->getMethod('buildCustomerReservationEmailHtml');
        $mHtml->setAccessible(true);
        $mText = $ref->getMethod('buildCustomerReservationEmailPlainText');
        $mText->setAccessible(true);
        $mStaff = $ref->getMethod('buildStaffReservationEmailHtml');
        $mStaff->setAccessible(true);

        $longSummary = "Set 1: Grilled Snapper <script>alert(1)</script>\n"
            . "Romantic Table Decor (490,000₫)\n"
            . str_repeat('Item line ', 120);

        $internalNote = "[LỄ HỘI] Tối Giáng Sinh 24/12\n"
            . "NL: 2 · TE (<12t): 1\n"
            . "Món đặt trước: Cá hồng nướng củi × 1\n"
            . "Ngôn ngữ khách: en\n"
            . "Ghi chú khách: Corner table for anniversary";

        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => 'John Festive',
            'phone' => '+44 7700 900077',
            'date' => '2026-12-24',
            'time' => '18:30',
            'guests' => 3,
            'adults' => 2,
            'kids' => 1,
            'area' => 'sand',
            'note' => $internalNote,
            'guest_summary' => $longSummary,
            'lang' => 'en',
        ]);

        $res->assertStatus(200)->assertJson(['ok' => true, 'deposit_required' => false]);

        $row = DB::table('bamboo_reservations')->first();
        $this->assertStringContainsString('[LỄ HỘI]', (string) $row->notes);

        $emailData = [
            'reservation_code' => $row->reservation_code,
            'customer_name' => 'John Festive',
            'customer_phone' => '+44 7700 900077',
            'reservation_date' => '2026-12-24',
            'reservation_time' => '18:30',
            'guest_count' => 3,
            'preferred_zone_label' => 'Sunset Beach Sand Area (Tables 11 – 30)',
            'special_request' => $internalNote,
            'guest_summary' => $longSummary,
        ];

        $html = (string) $mHtml->invoke($ctrl, $emailData, 'en');
        $text = (string) $mText->invoke($ctrl, $emailData, 'en');

        // Pre-order block renders escaped HTML with <br />, capped at <= 1000 chars
        $this->assertStringContainsString('Pre-order Details', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('Romantic Table Decor (490,000₫)<br', $html);
        $this->assertStringContainsString('…', $html);

        // Only "Ghi chú khách" appears in Special Request; internal POS note never leaks
        $this->assertStringContainsString('Corner table for anniversary', $html);
        $this->assertStringContainsString('Corner table for anniversary', $text);
        $this->assertStringNotContainsString('[LỄ HỘI]', $html);
        $this->assertStringNotContainsString('NL: 2', $html);
        $this->assertStringNotContainsString('Ngôn ngữ khách', $html);
        $this->assertStringNotContainsString('Cá hồng nướng củi', $html);
        $this->assertStringNotContainsString('Cá hồng nướng củi', $text);

        // Festive estimation disclaimer appears
        $this->assertStringContainsString('Estimated total is for reference only', $html);
        $this->assertStringContainsString('Estimated total is for reference only', $text);

        // Staff email still receives full raw internal note untouched
        $staffHtml = (string) $mStaff->invoke($ctrl, $emailData);
        $this->assertStringContainsString('Cá hồng nướng củi', $staffHtml);
        $this->assertStringContainsString('[LỄ HỘI]', $staffHtml);
    }

    public function test_festive_without_guest_summary_strips_internal_lines_and_keeps_est_note(): void
    {
        $ctrl = app(BambooSystemController::class);
        $ref = new \ReflectionClass($ctrl);
        $mHtml = $ref->getMethod('buildCustomerReservationEmailHtml');
        $mHtml->setAccessible(true);
        $mText = $ref->getMethod('buildCustomerReservationEmailPlainText');
        $mText->setAccessible(true);

        $legacyNote = "[LỄ HỘI – CHỜ CỌC] Tối Giao thừa 31/12\n"
            . "NL: 2 · TE (<12t): 0 · Cọc: 1.000.000đ\n"
            . "Set: chưa chọn\n"
            . "Ngôn ngữ khách: ru\n"
            . "Ghi chú khách: Столик ближе к морю, без острого";

        $emailData = [
            'reservation_code' => 'BB-OMBSS',
            'customer_name' => 'Ivan Petrov',
            'customer_phone' => '+7 912 345 6789',
            'reservation_date' => '2026-12-31',
            'reservation_time' => '19:30',
            'guest_count' => 2,
            'preferred_zone_label' => 'Песчаный пляж на закате (Столы 11 – 30)',
            'special_request' => $legacyNote,
        ];

        $html = (string) $mHtml->invoke($ctrl, $emailData, 'ru');
        $text = (string) $mText->invoke($ctrl, $emailData, 'ru');

        $this->assertStringContainsString('Четверг, 31.12.2026', $html);
        $this->assertStringContainsString('Столик ближе к морю, без острого', $html);
        $this->assertStringContainsString('Столик ближе к морю, без острого', $text);
        $this->assertStringNotContainsString('[LỄ HỘI', $html);
        $this->assertStringNotContainsString('NL: 2', $html);
        $this->assertStringNotContainsString('TE (<12t)', $html);
        $this->assertStringNotContainsString('Ngôn ngữ khách', $html);
        $this->assertStringNotContainsString('Set: chưa chọn', $html);
        $this->assertStringNotContainsString('Ghi chú khách:', $html);
        $this->assertStringContainsString('Предварительная сумма указана только для справки', $html);
        $this->assertStringContainsString('Предварительная сумма указана только для справки', $text);
    }

    public function test_reads_custom_address_and_hours_from_cms_settings(): void
    {
        DB::table('bamboo_cms_settings')->where('key', 'open_hours_en')->update([
            'value' => '09:00 – 23:00 (Daily Custom CMS)',
        ]);
        DB::table('bamboo_cms_settings')->where('key', 'restaurant_address_en')->update([
            'value' => 'Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province (Custom CMS)',
        ]);

        $ctrl = app(BambooSystemController::class);
        $ref = new \ReflectionClass($ctrl);
        $mHtml = $ref->getMethod('buildCustomerReservationEmailHtml');
        $mHtml->setAccessible(true);

        $html = (string) $mHtml->invoke($ctrl, [
            'reservation_code' => 'BB-CMS01',
            'customer_name' => 'CMS Check',
            'customer_phone' => '+84 989 259 626',
            'reservation_date' => '2026-12-18',
            'reservation_time' => '18:00',
            'guest_count' => 2,
        ], 'en');

        $this->assertStringContainsString('09:00 – 23:00 (Daily Custom CMS)', $html);
        $this->assertStringContainsString('Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province (Custom CMS)', $html);
    }
}
