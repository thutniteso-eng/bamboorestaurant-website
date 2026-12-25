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
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-12-19 10:00:00', 'Asia/Ho_Chi_Minh'));

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Mail::fake();
        RateLimiter::clear('public_reservation_api:127.0.0.1');

        Schema::dropIfExists('menus');
        Schema::dropIfExists('bamboo_reservations');
        Schema::dropIfExists('bamboo_cms_settings');

        Schema::create('menus', function (Blueprint $table): void {
            $table->increments('menu_id');
            $table->string('menu_name');
            $table->string('menu_name_vi')->nullable();
            $table->decimal('menu_price', 12, 2)->default(0);
            $table->tinyInteger('menu_status')->default(1);
        });

        DB::table('menus')->insert([
            ['menu_id' => 15, 'menu_name' => 'Grilled Shrimp with Garlic Butter', 'menu_name_vi' => 'Tôm Nướng Bơ Tỏi', 'menu_price' => 200000, 'menu_status' => 1],
            ['menu_id' => 16, 'menu_name' => 'Woodfire Grilled Snapper', 'menu_name_vi' => 'Cá Hồng Nướng Than', 'menu_price' => 320000, 'menu_status' => 1],
            ['menu_id' => 18, 'menu_name' => 'Lobster (500g)', 'menu_name_vi' => 'Tôm Hùm (500g)', 'menu_price' => 950000, 'menu_status' => 1],
            ['menu_id' => 19, 'menu_name' => 'Seafood Fried Rice', 'menu_name_vi' => 'Cơm Rang Hải Sản', 'menu_price' => 160000, 'menu_status' => 1],
            ['menu_id' => 11, 'menu_name' => 'Steamed Sea Crab <script>xss</script>', 'menu_name_vi' => 'Cua biển hấp bia (1kg)', 'menu_price' => 0, 'menu_status' => 1],
        ]);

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

        $m1 = require base_path('database/migrations/2026_12_08_000001_add_event_deposit_columns_to_bamboo_reservations.php');
        $m1->up();
        $m2 = require base_path('database/migrations/2026_12_15_000001_add_preorder_json_to_bamboo_reservations.php');
        $m2->up();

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
            ['key' => 'open_hours_vi', 'value' => '9:00 – 23:00 (Mở cửa hàng ngày)'],
            ['key' => 'open_hours_en', 'value' => '9:00 AM – 11:00 PM (Open Daily)'],
            ['key' => 'open_hours_ru', 'value' => '9:00 – 23:00 (Ежедневно)'],
            ['key' => 'restaurant_address_vi', 'value' => 'Tổ 5, Khu phố Ông Lang, Cửa Dương, Đặc khu Phú Quốc, tỉnh An Giang (khu vực Dinh Bà – Bãi biển Ông Lang)'],
            ['key' => 'restaurant_address_en', 'value' => 'Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province, Vietnam (Dinh Ba – Ong Lang Beach area)'],
            ['key' => 'restaurant_address_ru', 'value' => 'Группа 5, квартал Онг Ланг, Куа Зыонг, особая зона Фукуок, провинция Анзянг, Вьетнам (район Динь Ба – пляж Онг Ланг)'],
        ], ['key'], ['value']);
    }

    public function test_regular_day_all_8_locales_have_pure_language_no_valued_guest_no_15_20_and_proper_caps(): void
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
            'reservation_time' => '12:00', // Daytime: not festive 17:00-22:00
            'guest_count' => 2,
            'preferred_zone' => 'beach',
            'special_request' => '',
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

        $expectedGreetings = [
            'vi' => 'Kính gửi Quý khách',
            'en' => 'Dear',
            'ru' => 'Уважаемый(ая) Alice Tester,',
            'de' => 'Sehr geehrte(r) Alice Tester,',
            'fr' => 'Bonjour Alice Tester,',
            'ja' => 'Alice Tester 様',
            'ko' => 'Alice Tester 고객님께,',
            'zh' => '尊敬的 Alice Tester 贵宾：',
        ];

        $expectedEmptyNotes = [
            'vi' => 'Không có',
            'en' => 'None',
            'ru' => 'Нет',
            'de' => 'Keine',
            'fr' => 'Aucune',
            'ja' => '特になし',
            'ko' => '없음',
            'zh' => '无',
        ];

        foreach ($expectedDates as $locale => $expectedDate) {
            $subject = $ctrl->buildCustomerReservationEmailSubject($data, $locale);
            $html = (string) $mHtml->invoke($ctrl, $data, $locale);
            $text = (string) $mText->invoke($ctrl, $data, $locale);

            $this->assertStringContainsString('#BB-REG01', $subject);
            $this->assertStringContainsString($expectedDate, $html, "Missing localized date in HTML for {$locale}");
            $this->assertStringContainsString($expectedDate, $text, "Missing localized date in Text for {$locale}");
            $this->assertStringContainsString($expectedGreetings[$locale], $text, "Missing greeting in Text for {$locale}");
            $this->assertStringContainsString($expectedEmptyNotes[$locale], $html);
            $this->assertStringContainsString($expectedEmptyNotes[$locale], $text);

            // Round 2 rules: no Valued Guest, no Booking Code mixed label in non-en, no 15-20 hold, no wrong hours/address
            $this->assertStringNotContainsString('Valued Guest', $html);
            $this->assertStringNotContainsString('Valued Guest', $text);
            if ($locale !== 'en') {
                $this->assertStringNotContainsString('Booking Code', $html);
                $this->assertStringNotContainsString('Booking Code', $text);
            }
            $this->assertStringNotContainsString('15–20', $html);
            $this->assertStringNotContainsString('15 – 20', $html);
            $this->assertStringNotContainsString('15–20', $text);
            $this->assertStringNotContainsString('10:00', $html);
            $this->assertStringNotContainsString('10h00', $html);
            $this->assertStringNotContainsString('Kiên Giang', $html);
            $this->assertStringNotContainsString('Kien Giang', $html);
            $this->assertStringNotContainsString('2026-12-24', $html);
            $this->assertStringNotContainsString('PHú QUốC', $text);
            $this->assertStringNotContainsString('Pre-order Items', $html);
            $this->assertStringNotContainsString('Món đặt trước', $html);
            // Round 3: booking code appears in top highlight card, NOT duplicated as a row inside Reservation Details table
            $this->assertSame(1, substr_count($text, '#BB-REG01'), "Duplicate #BB-REG01 found in Plain Text for {$locale}");
            $this->assertStringNotContainsString('Mã đặt bàn:', $html);
            $this->assertStringNotContainsString('Booking Code:', $html);
        }

        // VI uppercase fix + JA spelling check
        $viText = (string) $mText->invoke($ctrl, $data, 'vi');
        $this->assertStringContainsString('BAMBOO RESTAURANT PHÚ QUỐC - ĐÃ NHẬN YÊU CẦU ĐẶT BÀN', $viText);
        $jaSubj = $ctrl->buildCustomerReservationEmailSubject($data, 'ja');
        $this->assertStringContainsString('ご予約リクエストを受け付けました', $jaSubj);
        $this->assertStringNotContainsString('受付ました', $jaSubj);

        // Unsupported locale must cleanly fall back to English (no mixed labels)
        $esHtml = (string) $mHtml->invoke($ctrl, $data, 'es');
        $this->assertStringContainsString('BOOKING REQUEST RECEIVED', $esHtml);
    }

    public function test_structured_preorder_guest_summary_and_staff_round2_features(): void
    {
        $ctrl = app(BambooSystemController::class);
        $ref = new \ReflectionClass($ctrl);
        $mHtml = $ref->getMethod('buildCustomerReservationEmailHtml');
        $mHtml->setAccessible(true);
        $mText = $ref->getMethod('buildCustomerReservationEmailPlainText');
        $mText->setAccessible(true);
        $mStaff = $ref->getMethod('buildStaffReservationEmailHtml');
        $mStaff->setAccessible(true);

        $preorder = [
            'evening' => 'Giáng Sinh 24/12',
            'adults' => 2,
            'kids' => 1,
            'items' => [
                // Deliberately spoof client name_vi, unit_price, decor price, and total to assert DB authoritative override
                ['id' => 18, 'name_vi' => 'FAKE HACKED NAME', 'name' => '랍스터 (500g)', 'qty' => 1, 'unit_price' => 1],
                // Omit 'name' on id=16 so non-VI guest falls back to DB English menu_name ('Woodfire Grilled Snapper')
                ['id' => 16, 'qty' => 2, 'unit_price' => 5],
                // DB menu_price = 0 => ONLY DB zero price renders Market Price ('시가' / 'Thời giá')
                ['id' => 11, 'name' => 'Steamed Sea Crab <script>xss</script>', 'qty' => 1, 'unit_price' => 999999],
            ],
            'decor' => ['enabled' => true, 'price' => 1],
            'total' => 1,
        ];

        $internalNote = "[LỄ HỘI] Tối Giáng Sinh 24/12\n"
            . "NL: 2 · TE (<12t): 1\n"
            . "Món: Tôm Hùm (500g) × 1; Cá Hồng Nướng Than × 2; Cua biển hấp bia × 1\n"
            . "Ngôn ngữ khách: ko\n"
            . "Ghi chú khách: 견과류 알레르기 있음, 아기 의자 부탁드립니다 <script>alert(1)</script>";

        $longGuestSummary = "• 랍스터 (500g) × 1 — 950,000동\n"
            . "• Woodfire Grilled Snapper × 2 — 640,000동\n"
            . "• Steamed Sea Crab × 1 — 시가\n"
            . "• Romantic Decor — 490,000동\n"
            . str_repeat('extra ', 200);

        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => '김민수',
            'phone' => '+82 10 9876 5432',
            'date' => '2026-12-24',
            'time' => '18:30',
            'guests' => 3,
            'adults' => 2,
            'kids' => 1,
            'area' => 'sand',
            'note' => $internalNote,
            'guest_summary' => $longGuestSummary,
            'preorder' => $preorder,
            'lang' => 'ko',
        ]);

        $res->assertStatus(200)->assertJson(['ok' => true, 'deposit_required' => false]);

        $row = DB::table('bamboo_reservations')->first();
        $this->assertNotNull($row->preorder_json, 'preorder_json must be saved on bamboo_reservations');
        $savedPre = json_decode((string) $row->preorder_json, true);
        // Server must override spoofed prices & total: 950,000*1 + 320,000*2 + 490,000 = 2,080,000
        $this->assertSame(950000, $savedPre['items'][0]['unit_price']);
        $this->assertSame('Tôm Hùm (500g)', $savedPre['items'][0]['name_vi']);
        $this->assertSame(320000, $savedPre['items'][1]['unit_price']);
        $this->assertSame('Woodfire Grilled Snapper', $savedPre['items'][1]['name_en']);
        $this->assertNull($savedPre['items'][2]['unit_price']);
        $this->assertSame(2080000, $savedPre['total']);
        $this->assertTrue($savedPre['decor']['enabled']);
        $this->assertSame(490000, $savedPre['decor']['price']);

        $emailData = [
            'reservation_code' => $row->reservation_code,
            'customer_name' => '김민수',
            'customer_phone' => '+82 10 9876 5432',
            'customer_email' => 'minsu@example.com',
            'reservation_date' => '2026-12-24',
            'reservation_time' => '18:30',
            'guest_count' => 3,
            'adults' => 2,
            'kids' => 1,
            'preferred_zone' => 'beach',
            'special_request' => $internalNote,
            'guest_summary' => $longGuestSummary,
            'preorder' => $savedPre,
            'adults_explicit' => true,
            'locale' => 'ko',
        ];

        // Guest KO email checks
        $koHtml = (string) $mHtml->invoke($ctrl, $emailData, 'ko');
        $koText = (string) $mText->invoke($ctrl, $emailData, 'ko');

        $this->assertSame(1, substr_count($koText, '#' . $row->reservation_code));
        $this->assertStringNotContainsString('FAKE HACKED NAME', $koHtml);
        $this->assertStringContainsString('크리스마스 이브 12/24 (17:00–22:00)', $koHtml);
        $this->assertStringContainsString('3명 (성인 2, 어린이 1)', $koHtml);
        $this->assertStringContainsString('랍스터 (500g)', $koHtml);
        $this->assertStringContainsString('950,000동', $koHtml);
        $this->assertStringContainsString('Woodfire Grilled Snapper', $koHtml);
        $this->assertStringContainsString('640,000동', $koHtml);
        $this->assertStringContainsString('Steamed Sea Crab &lt;script&gt;xss&lt;/script&gt;', $koHtml);
        $this->assertStringNotContainsString('<script>xss</script>', $koHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $koHtml);
        $this->assertStringContainsString('시가', $koHtml);
        $this->assertStringContainsString('2,080,000동', $koHtml);
        $this->assertStringContainsString('로맨틱 테이블 데코레이션', $koHtml);
        $this->assertStringNotContainsString('Tôm Hùm (500g)', $koHtml);
        $this->assertStringNotContainsString('Cá Hồng Nướng Than', $koHtml);
        $this->assertStringNotContainsString('[LỄ HỘI]', $koHtml);
        $this->assertStringContainsString('2,080,000동', $koText);
        $this->assertStringContainsString('크리스마스 이브 12/24 (17:00–22:00)', $koText);

        // Staff Vietnamese email + Subject checks (B.1 - B.6 + Round 3 DB Vietnamese names & prices)
        $staffSubj = $ctrl->buildStaffReservationEmailSubject($emailData);
        $this->assertStringContainsString('[ĐẶT BÀN MỚI] LỄ HỘI · #' . $row->reservation_code, $staffSubj);
        $this->assertStringContainsString('18:30 T5 24/12', $staffSubj);
        $this->assertStringContainsString('3 khách', $staffSubj);
        $this->assertStringContainsString('Bãi cát', $staffSubj);
        $this->assertStringContainsString('CÓ ĐẶT MÓN', $staffSubj);
        $this->assertStringContainsString('CÓ TRANG TRÍ', $staffSubj);

        $staffHtml = (string) $mStaff->invoke($ctrl, $emailData);
        $this->assertStringNotContainsString('FAKE HACKED NAME', $staffHtml);
        $this->assertStringContainsString('Gọi/nhắn khách xác nhận trong 2 giờ (9:00–21:00) – khách dùng ngôn ngữ:', $staffHtml);
        $this->assertStringContainsString('Tiếng Hàn', $staffHtml);
        $this->assertStringContainsString('Tôm Hùm (500g)', $staffHtml);
        $this->assertStringContainsString('950.000 đ', $staffHtml);
        $this->assertStringContainsString('Cá Hồng Nướng Than', $staffHtml);
        $this->assertStringContainsString('640.000 đ', $staffHtml);
        $this->assertStringContainsString('Cua biển hấp bia (1kg)', $staffHtml);
        $this->assertStringContainsString('Cần báo giá cho khách', $staffHtml);
        $this->assertStringContainsString('Trang trí bàn lãng mạn', $staffHtml);
        $this->assertStringContainsString('2.080.000 đ (+ món thời giá)', $staffHtml);
        $this->assertStringContainsString('⚠ DỊ ỨNG', $staffHtml);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $staffHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $staffHtml);
        $this->assertStringContainsString('Ghế trẻ em', $staffHtml);
        $this->assertStringContainsString('Báo giá món thời giá cho khách khi gọi xác nhận', $staffHtml);

        // When non-zero priced items only are ordered (no id=11), NO market-price wording appears in guest OR staff email
        $fixedData = $emailData;
        $fixedData['preorder'] = [
            'items' => [
                ['id' => 18, 'name' => 'Homard (500 g)', 'qty' => 1],
                ['id' => 16, 'qty' => 1], // missing name -> DB English fallback 'Woodfire Grilled Snapper'
            ],
            'decor' => true,
        ];
        $frFixedHtml = (string) $mHtml->invoke($ctrl, $fixedData, 'fr');
        $this->assertStringContainsString('Homard (500 g)', $frFixedHtml);
        $this->assertStringContainsString('Woodfire Grilled Snapper', $frFixedHtml);
        $this->assertStringContainsString('1 760 000 ₫', $frFixedHtml);
        $this->assertStringNotContainsString('Prix du marché', $frFixedHtml);
        $this->assertStringNotContainsString('Market price', $frFixedHtml);
        $this->assertStringNotContainsString('Thời giá', $frFixedHtml);

        // VI guest email also formats VND with space before 'đ'
        $viFixedHtml = (string) $mHtml->invoke($ctrl, $fixedData, 'vi');
        $this->assertStringContainsString('950.000 đ', $viFixedHtml);
        $this->assertStringContainsString('320.000 đ', $viFixedHtml);
        $this->assertStringContainsString('490.000 đ', $viFixedHtml);
        $this->assertStringContainsString('1.760.000 đ', $viFixedHtml);
    }

    public function test_missing_preorder_and_guest_summary_still_works_and_falls_back_gracefully(): void
    {
        // Even if preorder_json column is dropped (simulating pre-migration safety), booking & email must succeed
        Schema::table('bamboo_reservations', function (Blueprint $table): void {
            $table->dropColumn('preorder_json');
        });

        $legacyNote = "[LỄ HỘI] Tối Giao thừa 31/12\n"
            . "NL: 2 · TE (<12t): 1\n"
            . "Món: Tôm hùm 500g × 1 — 950.000đ; Mực thời giá × 1; Trang trí bàn lãng mạn\n"
            . "Ngôn ngữ khách: ru\n"
            . "Ghi chú khách: Аллергия на арахис, детский стул";

        $res = $this->postJson('/api/public/v1/reservation', [
            'name' => 'Ольга',
            'phone' => '+7 916 555 0101',
            'date' => '2026-12-31',
            'time' => '19:30',
            'guests' => 3,
            'adults' => 2,
            'kids' => 1,
            'area' => 'hall',
            'note' => $legacyNote,
            'lang' => 'ru',
        ]);

        $res->assertStatus(200)->assertJson(['ok' => true]);

        $ctrl = app(BambooSystemController::class);
        $ref = new \ReflectionClass($ctrl);
        $mHtml = $ref->getMethod('buildCustomerReservationEmailHtml');
        $mHtml->setAccessible(true);
        $mStaff = $ref->getMethod('buildStaffReservationEmailHtml');
        $mStaff->setAccessible(true);

        $data = [
            'reservation_code' => (string) $res->json('code'),
            'customer_name' => 'Ольга',
            'customer_phone' => '+7 916 555 0101',
            'reservation_date' => '2026-12-31',
            'reservation_time' => '19:30',
            'guest_count' => 3,
            'adults' => 2,
            'kids' => 1,
            'preferred_zone' => 'indoor',
            'special_request' => $legacyNote,
            'adults_explicit' => true,
            'locale' => 'ru',
        ];

        $ruHtml = (string) $mHtml->invoke($ctrl, $data, 'ru');
        $this->assertStringContainsString('Четверг, 31.12.2026', $ruHtml);
        $this->assertStringContainsString('3 гостя (2 взр., 1 дет.)', $ruHtml);
        $this->assertStringContainsString('Аллергия на арахис, детский стул', $ruHtml);
        $this->assertStringNotContainsString('[LỄ HỘI]', $ruHtml);
        $this->assertStringNotContainsString('NL: 2', $ruHtml);
        $this->assertStringNotContainsString('Tôm hùm 500g', $ruHtml);

        $staffSubj = $ctrl->buildStaffReservationEmailSubject($data);
        $this->assertStringContainsString('LỄ HỘI', $staffSubj);
        $this->assertStringContainsString('Trong nhà', $staffSubj);
        $this->assertStringContainsString('CÓ ĐẶT MÓN', $staffSubj);
        $this->assertStringContainsString('CÓ TRANG TRÍ', $staffSubj);

        $staffHtml = (string) $mStaff->invoke($ctrl, $data);
        $this->assertStringContainsString('Tiếng Nga', $staffHtml);
        $this->assertStringContainsString('⚠ DỊ ỨNG', $staffHtml);
        $this->assertStringContainsString('Ghế trẻ em', $staffHtml);
        $this->assertStringContainsString('Báo giá món thời giá cho khách', $staffHtml);

        preg_match_all("/href=['\"](tel:[^'\"]+)['\"]/i", $staffHtml, $staffTels);
        $this->assertNotEmpty($staffTels[1]);
        foreach ($staffTels[1] as $t) {
            $this->assertMatchesRegularExpression('/^tel:\+?[0-9]+$/', $t, "Staff tel invalid: {$t}");
        }
    }

    public function test_ag_p049_festive_fixes_all_8_locales_and_dates(): void
    {
        $ctrl = app(BambooSystemController::class);
        $mHtml = new \ReflectionMethod($ctrl, 'buildCustomerReservationEmailHtml');
        $mHtml->setAccessible(true);
        $mPlain = new \ReflectionMethod($ctrl, 'buildCustomerReservationEmailPlainText');
        $mPlain->setAccessible(true);

        $decorExpect = [
            'vi' => 'Trang trí bàn lãng mạn (nến, khăn trải bàn, hoa hồng tươi)',
            'en' => 'Romantic table decoration (candles, tablecloth, fresh roses)',
            'fr' => 'Décoration romantique de table (bougies, nappe, roses fraîches)',
            'de' => 'Romantische Tischdekoration (Kerzen, Tischdecke, frische Rosen)',
            'ru' => 'Романтическое оформление стола (свечи, скатерть, свежие розы)',
            'ko' => '로맨틱 테이블 데코레이션 (캔들, 테이블보, 생화 장미)',
            'ja' => 'ロマンチックテーブル装飾（キャンドル・テーブルクロス・生花のバラ）',
            'zh' => '浪漫餐桌布置（蜡烛、桌布、鲜玫瑰）',
        ];
        $lateNoteMarker = [
            'vi' => 'Nếu Quý khách đến trễ hoặc cần hủy bàn',
            'en' => 'If you are running late or need to cancel',
            'fr' => 'Si vous êtes en retard ou devez annuler',
            'de' => 'Falls Sie sich verspäten oder absagen müssen',
            'ru' => 'Если вы опаздываете или хотите отменить бронь',
            'ko' => '늦으시거나 예약을 취소하셔야 하는 경우',
            'ja' => 'ご到着が遅れる場合やご予約をキャンセルされる場合',
            'zh' => '如您将迟到或需要取消预订',
        ];

        $festiveDates = ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01'];
        $normalDates = ['2026-12-23', '2026-12-27', '2027-01-02'];

        foreach (array_keys($decorExpect) as $loc) {
            foreach (['received', 'confirmed'] as $kind) {
                $baseData = [
                    'reservation_code' => 'BB-P049',
                    'customer_name' => 'Alexey',
                    'customer_phone' => '+7 (916) 555-01-99',
                    'customer_email' => 'test@example.com',
                    'reservation_date' => '2026-12-24',
                    'reservation_time' => '18:30',
                    'guest_count' => 2,
                    'adults' => 2,
                    'kids' => 0,
                    'preferred_zone' => 'beach',
                    'locale' => $loc,
                    'email_kind' => $kind,
                    'preorder' => [
                        'items' => [['menu_id' => 18, 'name' => 'Lobster (500g)', 'qty' => 1, 'unit_price' => 950000]],
                        'decor' => true,
                        'decor_price' => 490000,
                        'total' => 1440000,
                    ],
                ];

                $html = (string) $mHtml->invoke($ctrl, $baseData, $loc);
                $plain = (string) $mPlain->invoke($ctrl, $baseData, $loc);

                $this->assertStringContainsString('background-color: #132A1C;', $html, "{$loc}/{$kind} missing Outlook header bg");
                $this->assertStringContainsString($decorExpect[$loc], $html, "{$loc}/{$kind} decor HTML");
                $this->assertStringContainsString($decorExpect[$loc], $plain, "{$loc}/{$kind} decor plain");
                $this->assertStringContainsString("href='tel:+79165550199'", $html, "{$loc}/{$kind} guest tel href");

                preg_match_all("/href=['\"](tel:[^'\"]+)['\"]/i", $html, $telMatches);
                $this->assertNotEmpty($telMatches[1], "{$loc}/{$kind} should have tel links");
                foreach ($telMatches[1] as $telLink) {
                    $this->assertMatchesRegularExpression('/^tel:\+?[0-9]+$/', $telLink, "{$loc}/{$kind} invalid tel: {$telLink}");
                }

                if ($loc === 'ru') {
                    $this->assertStringContainsString('МОРЕПРОДУКТЫ НА ДРОВЯНОМ ГРИЛЕ', $html);
                    $this->assertStringNotContainsString('НА УГЛЯХ', $html);
                } elseif ($loc === 'ja') {
                    $this->assertStringContainsString('薪火焼きシーフード', $html);
                    $this->assertStringNotContainsString('炭火焼き海鮮', $html);
                    $this->assertStringContainsString('特別ディナー', $html);
                    $this->assertStringNotContainsString('フェスティブ営業', $html);
                    $this->assertStringNotContainsString('フェスティブディナー', $html);
                } elseif ($loc === 'ko') {
                    $this->assertStringContainsString('장작구이 해산물', $html);
                    $this->assertStringNotContainsString('숯불', $html);
                    $this->assertStringContainsString('특별 디너', $html);
                    $this->assertStringNotContainsString('페스티브 이브닝', $html);
                    $this->assertStringNotContainsString('페스티브 디너', $html);
                } elseif ($loc === 'zh') {
                    $this->assertStringContainsString('柴火烤海鲜', $html);
                    $this->assertStringNotContainsString('柴火炭烤', $html);
                    $this->assertStringContainsString('Cua Duong', $html);
                    $this->assertStringNotContainsString('门阳', $html);
                } elseif ($loc === 'fr') {
                    $this->assertStringContainsString('&nbsp;:', $html);
                    $this->assertStringContainsString("\u{00A0}:", $plain);
                }

                foreach ($festiveDates as $fDate) {
                    $d = $baseData;
                    $d['reservation_date'] = $fDate;
                    $fHtml = (string) $mHtml->invoke($ctrl, $d, $loc);
                    $fPlain = (string) $mPlain->invoke($ctrl, $d, $loc);
                    $this->assertStringContainsString($lateNoteMarker[$loc], $fHtml, "{$loc}/{$kind}/{$fDate} missing late note HTML");
                    $this->assertStringContainsString($lateNoteMarker[$loc], $fPlain, "{$loc}/{$kind}/{$fDate} missing late note plain");
                }

                foreach ($normalDates as $nDate) {
                    $d = $baseData;
                    $d['reservation_date'] = $nDate;
                    $nHtml = (string) $mHtml->invoke($ctrl, $d, $loc);
                    $nPlain = (string) $mPlain->invoke($ctrl, $d, $loc);
                    $this->assertStringNotContainsString($lateNoteMarker[$loc], $nHtml, "{$loc}/{$kind}/{$nDate} unexpected late note HTML");
                    $this->assertStringNotContainsString($lateNoteMarker[$loc], $nPlain, "{$loc}/{$kind}/{$nDate} unexpected late note plain");
                }
            }
        }
    }

    protected function tearDown(): void
    {
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }
}
