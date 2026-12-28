<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bamboo\BambooExpenseService;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminExpensesRedesignTest extends TestCase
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
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 9, 30, 0, 'Asia/Ho_Chi_Minh'));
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
            'bamboo_expense_logs',
            'bamboo_expenses',
            'bamboo_expense_items',
            'bamboo_expense_categories',
            'bamboo_table_sessions',
            'dining_tables',
            'categories',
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

        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('table_code', 32)->nullable();
            $table->string('zone_code', 32)->default('indoor');
            $table->string('zone_name', 64)->default('Nhà tre');
            $table->integer('is_enabled')->default(1);
        });

        Schema::create('bamboo_table_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('dining_table_id');
            $table->string('session_code', 40)->unique();
            $table->string('status', 20)->default('open');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->tinyInteger('is_test')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('category_id');
            $table->string('name');
            $table->integer('priority')->default(1);
            $table->tinyInteger('status')->default(1);
        });

        app(BambooExpenseService::class)->ensureExpenseSchema();
    }

    private function seedFixtures(): void
    {
        DB::table('admin_users')->insert([
            'user_id' => 1,
            'name' => 'Owner Admin',
            'email' => 'owner@bamboo.test',
            'username' => 'owner',
            'api_token' => 'mgr-token-agp042',
            'pos_role' => 'manager',
            'super_user' => 1,
            'status' => 1,
        ]);

        DB::table('dining_tables')->insert([
            ['id' => 1, 'name' => 'Bàn A1', 'table_code' => 'a1', 'zone_code' => 'indoor', 'zone_name' => 'Nhà tre', 'is_enabled' => 1],
        ]);
    }

    private function loginAsAdmin(): void
    {
        $user = User::find(1);
        $this->assertNotNull($user);
        AdminAuth::login($user);
    }

    public function test_tab_routing_old_url_redirects_v_old_preserved_and_single_sidebar_item(): void
    {
        $this->loginAsAdmin();

        $res = $this->get('/admin/bamboo/expenses');
        $res->assertStatus(200);
        $html = $res->getContent();
        $this->assertStringContainsString('CHI PHÍ &amp; KHO', $html);
        $this->assertStringContainsString('4. Chi Phí &amp; Kho', $html);
        $this->assertStringNotContainsString('5. Báo Cáo Chi Phí', $html);
        $this->assertStringNotContainsString('6. Danh Mục &amp; Kho', $html);
        $this->assertStringNotContainsString('<input type="date"', $html);
        $this->assertStringNotContainsString("'Authorization': 'Bearer", $html);

        // Old URLs redirect cleanly to consolidated ?tab=...
        $this->get('/admin/bamboo/expenses/voice')->assertRedirect('/admin/bamboo/expenses?tab=nhap');
        $this->get('/admin/bamboo/expenses/reports')->assertRedirect('/admin/bamboo/expenses?tab=baocao');
        $this->get('/admin/bamboo/expenses/catalog')->assertRedirect('/admin/bamboo/expenses?tab=mathang');
        $this->get('/admin/expenses-voice')->assertRedirect('/admin/bamboo/expenses?tab=nhap');

        // Old URLs remain reachable at ?v=old
        $this->get('/admin/bamboo/expenses/voice?v=old')->assertStatus(200);
        $this->get('/admin/bamboo/expenses/reports?v=old')->assertStatus(200);
        $this->get('/admin/bamboo/expenses/catalog?v=old')->assertStatus(200);
    }

    public function test_voice_parse_flags_price_increase_over_5_percent_vs_last_purchase(): void
    {
        $this->loginAsAdmin();

        // Store previous purchase of Tôm sú @ 160.000/kg and Bia Tiger @ 350.000/thùng on 2026-12-12
        $catSeafood = (int) DB::table('bamboo_expense_categories')->where('code', 'seafood')->value('id') ?: 1;
        $catDrinks = (int) DB::table('bamboo_expense_categories')->where('code', 'beer_drinks')->value('id') ?: 4;

        $this->postJson('/bamboo/api/expenses/batch-store', [
            'items' => [
                [
                    'expense_date' => '2026-12-12',
                    'item_name' => 'Tôm sú',
                    'quantity' => 4,
                    'unit' => 'kg',
                    'unit_price' => 160000,
                    'total_amount' => 640000,
                    'category_id' => $catSeafood,
                ],
                [
                    'expense_date' => '2026-12-12',
                    'item_name' => 'Bia Tiger',
                    'quantity' => 2,
                    'unit' => 'thùng',
                    'unit_price' => 350000,
                    'total_amount' => 700000,
                    'category_id' => $catDrinks,
                ],
            ],
        ])->assertStatus(200)->assertJson(['ok' => true]);

        // Now parse today: 3 items comma-separated after digits ("050, rau"), Tôm sú @ 180.000/kg (+12.5% > 5% -> FLAG) and Bia Tiger @ 350.000/thùng (0% -> NO FLAG)
        $parse = $this->postJson('/bamboo/api/expenses/voice-parse', [
            'transcript' => '3 thùng bia tiger 1 triệu 050, rau 250 nghìn, 5 kg tôm sú 900 nghìn',
            'expense_date' => '2026-12-17',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $items = collect($parse->json('items'));
        $this->assertCount(3, $items);
        $this->assertEquals(2200000, $parse->json('total_amount'));
        $shrimp = $items->first(fn ($i) => str_contains(mb_strtolower($i['item_name']), 'tôm sú'));
        $tiger = $items->first(fn ($i) => str_contains(mb_strtolower($i['item_name']), 'tiger'));
        $rau = $items->first(fn ($i) => str_contains(mb_strtolower($i['item_name']), 'rau'));

        $this->assertNotNull($rau);
        $this->assertEquals(250000, $rau['total_amount']);
        $this->assertEquals(1050000, $tiger['total_amount']);

        $this->assertNotNull($shrimp);
        $this->assertTrue($shrimp['price_increase_flag']);
        $this->assertEquals(160000, $shrimp['last_unit_price']);
        $this->assertGreaterThan(5, $shrimp['price_change_percent']);
        $this->assertStringContainsString('so với lần trước', (string) $shrimp['price_increase_label']);

        $this->assertNotNull($tiger);
        $this->assertFalse($tiger['price_increase_flag']);

        // Small increase <= 5% (167.000/kg = +4.4%) must NOT trigger warning
        $smallParse = $this->postJson('/bamboo/api/expenses/voice-parse', [
            'transcript' => '1 kg tôm sú 167 nghìn',
            'expense_date' => '2026-12-17',
        ])->assertStatus(200);
        $this->assertFalse($smallParse->json('items.0.price_increase_flag'));
    }

    public function test_category_classification_for_tiger_saigon_tom_ba_chi_da_vien(): void
    {
        $this->loginAsAdmin();

        $cases = [
            ['3 thùng tiger 1 triệu 50', 'beer_drinks'],
            ['bia sài gòn 520 nghìn', 'beer_drinks'],
            ['5 ký tôm 900 nghìn', 'seafood'],
            ['ba chỉ 250 nghìn', 'meat_food'],
            ['đá viên 100 nghìn', 'ice'],
        ];

        $catIdByCode = DB::table('bamboo_expense_categories')->pluck('id', 'code')->all();
        foreach ($cases as [$transcript, $expectedCode]) {
            $res = $this->postJson('/bamboo/api/expenses/voice-parse', [
                'transcript' => $transcript,
                'expense_date' => '2026-12-17',
            ])->assertStatus(200)->assertJson(['ok' => true]);

            $catId = (int) $res->json('items.0.category_id');
            $this->assertSame((int) $catIdByCode[$expectedCode], $catId, "Expected {$expectedCode} for '{$transcript}'");
        }
    }

    public function test_report_compares_same_period_last_month_computes_real_thu_chi_merges_items_and_marks_missing_days(): void
    {
        $this->loginAsAdmin();

        $catSeafood = (int) DB::table('bamboo_expense_categories')->where('code', 'seafood')->value('id') ?: 1;
        $catDrinks = (int) DB::table('bamboo_expense_categories')->where('code', 'beer_drinks')->value('id') ?: 4;

        // Previous month: 1–17/11 = 1.000.000 (day 10), PLUS 5.000.000 on 25/11 (AFTER day 17 — must NOT count in same-period 1–17 comparison!)
        $this->postJson('/bamboo/api/expenses/batch-store', [
            'items' => [
                ['expense_date' => '2026-11-10', 'item_name' => 'Bia Tiger', 'quantity' => 2, 'unit' => 'thùng', 'unit_price' => 350000, 'total_amount' => 700000, 'category_id' => $catDrinks],
                ['expense_date' => '2026-11-12', 'item_name' => 'Tôm sú', 'quantity' => 2, 'unit' => 'kg', 'unit_price' => 150000, 'total_amount' => 300000, 'category_id' => $catSeafood],
                ['expense_date' => '2026-11-25', 'item_name' => 'Cua biển', 'quantity' => 10, 'unit' => 'kg', 'unit_price' => 500000, 'total_amount' => 5000000, 'category_id' => $catSeafood],
            ],
        ])->assertStatus(200);

        // Current month 1–17/12: Tôm sú saved twice (15/12 @ 150k, 17/12 @ 180k -> +20% rising, 2 purchases merged); 16/12 left empty -> missing day!
        $this->postJson('/bamboo/api/expenses/batch-store', [
            'items' => [
                ['expense_date' => '2026-12-15', 'item_name' => 'Tôm sú', 'quantity' => 3, 'unit' => 'kg', 'unit_price' => 150000, 'total_amount' => 450000, 'category_id' => $catSeafood],
                ['expense_date' => '2026-12-17', 'item_name' => 'tôm sú', 'quantity' => 5, 'unit' => 'kg', 'unit_price' => 180000, 'total_amount' => 900000, 'category_id' => $catSeafood],
            ],
        ])->assertStatus(200);

        // Real closed revenue in Dec 1..17 = 6.000.000; test session 9.999.000 MUST be excluded
        DB::table('bamboo_table_sessions')->insert([
            [
                'dining_table_id' => 1, 'session_code' => 'S-REAL-1', 'status' => 'closed', 'total_amount' => 6000000,
                'is_test' => 0, 'opened_at' => '2026-12-17 08:00:00', 'closed_at' => '2026-12-17 09:00:00',
            ],
            [
                'dining_table_id' => 1, 'session_code' => 'S-TEST-1', 'status' => 'closed', 'total_amount' => 9999000,
                'is_test' => 1, 'opened_at' => '2026-12-17 08:00:00', 'closed_at' => '2026-12-17 09:00:00',
            ],
        ]);

        $rep = $this->getJson('/bamboo/api/expenses/monthly-report?month=2026-12')->assertStatus(200);
        $rep->assertJsonPath('period_label', 'Tháng 12 (1–17)');
        $rep->assertJsonPath('prev_period_label', '1–17/11');
        $this->assertEquals(1350000, $rep->json('summary.total_spent'));
        // Only 1-17/11 (1.000.000) included, not 25/11 (5.000.000) -> +35%
        $this->assertEquals(1000000, $rep->json('summary.prev_total_spent'));
        $this->assertEquals(35.0, $rep->json('summary.diff_percent'));

        // Real Thu - Chi (6.000.000 - 1.350.000 = 4.650.000)
        $this->assertEquals(6000000, $rep->json('summary.revenue_real'));
        $this->assertEquals(4650000, $rep->json('summary.net_thu_chi'));

        // Merged items by normalized name + price rising alert
        $byItem = collect($rep->json('by_item'));
        $this->assertCount(1, $byItem);
        $shrimp = $byItem->first();
        $this->assertSame(2, $shrimp['purchase_count']);
        $this->assertEquals(8, $shrimp['total_quantity']);
        $this->assertTrue($shrimp['is_price_rising']);
        $this->assertCount(1, $rep->json('price_alerts'));

        // Missing day list includes 16/12 with 0 entries & is_missing = true
        $byDay = collect($rep->json('by_day'))->keyBy('date');
        $this->assertCount(17, $byDay);
        $this->assertTrue($byDay['2026-12-16']['is_missing']);
        $this->assertSame(0, $byDay['2026-12-16']['transactions_count']);
        $this->assertFalse($byDay['2026-12-17']['is_missing']);

        // 7d preset covers 2026-12-11..2026-12-17
        $rep7 = $this->getJson('/bamboo/api/expenses/monthly-report?preset=7d')->assertStatus(200);
        $this->assertCount(7, $rep7->json('by_day'));
        $this->assertEquals(1350000, $rep7->json('summary.total_spent'));
    }

    public function test_expenses_logs_works_with_admin_session_and_fails_closed_unauthenticated(): void
    {
        // Unauthenticated fails closed (403)
        $this->getJson('/bamboo/api/expenses/logs')->assertStatus(403);

        // Authenticated via AdminAuth session (no Bearer header override) returns 200
        $this->loginAsAdmin();
        $catSeafood = (int) DB::table('bamboo_expense_categories')->where('code', 'seafood')->value('id') ?: 1;
        $this->postJson('/bamboo/api/expenses/batch-store', [
            'items' => [[
                'expense_date' => '2026-12-17',
                'item_name' => 'Mực ống',
                'quantity' => 2,
                'unit' => 'kg',
                'unit_price' => 200000,
                'total_amount' => 400000,
                'category_id' => $catSeafood,
            ]],
        ])->assertStatus(200);

        $logsRes = $this->getJson('/bamboo/api/expenses/logs')->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertNotEmpty($logsRes->json('logs'));
    }

    public function test_cashier_keeps_expense_reports_without_income_figures(): void
    {
        DB::table('admin_users')->insert([
            'user_id' => 2,
            'name' => 'Thu ngân',
            'email' => 'cashier@bamboo.test',
            'username' => 'cashier',
            'api_token' => 'cashier-token',
            'pos_role' => 'cashier',
            'super_user' => 0,
            'status' => 1,
        ]);

        foreach (['daily-report', 'monthly-report'] as $path) {
            $url = '/bamboo/api/expenses/' . $path;
            $owner = $this->withHeaders(['X-Bamboo-Token' => 'mgr-token-agp042'])->getJson($url)->assertOk()->json('summary');
            $this->assertArrayHasKey('revenue_real', $owner);
            $this->assertArrayHasKey('net_thu_chi', $owner);

            $cashier = $this->withHeaders(['X-Bamboo-Token' => 'cashier-token'])->getJson($url)->assertOk()->json('summary');
            $this->assertArrayHasKey('total_spent', $cashier);
            $this->assertArrayNotHasKey('revenue_real', $cashier);
            $this->assertArrayNotHasKey('net_thu_chi', $cashier);
        }
    }
}
