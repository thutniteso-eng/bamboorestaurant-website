<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

if (!class_exists(OwnerDashboardService::class) && is_file(__DIR__ . '/OwnerDashboardService.php')) {
    require_once __DIR__ . '/OwnerDashboardService.php';
}

class BambooExpenseService
{
    /**
     * Danh sách các thương hiệu / dòng sản phẩm (Brand Tokens) cần bảo vệ tuyệt đối.
     * Lưu ý: Các dòng khác nhau của cùng một hãng (VD: Sài Gòn Đỏ vs Sài Gòn Xanh vs Sài Gòn Special;
     * Tiger Nâu vs Tiger Bạc; Heineken Xanh vs Heineken Bạc) PHẢI có mã brand_token riêng biệt
     * để hệ thống nhận diện là các sản phẩm khác nhau nhưng cùng nằm trong danh mục Đồ uống!
     */
    protected array $protectedBrands = [
        'saigon_do' => ['bia sài gòn đỏ', 'bia saigon do', 'sài gòn đỏ', 'saigon do', 'sài gòn export', 'saigon export'],
        'saigon_xanh' => ['bia sài gòn xanh', 'bia saigon xanh', 'sài gòn xanh', 'saigon xanh', 'sài gòn lager', 'saigon lager'],
        'saigon_special' => ['bia sài gòn special', 'bia saigon special', 'sài gòn special', 'saigon special', 'bia sài gòn lùn', 'sài gòn lùn', 'saigon lun'],
        'saigon_chill' => ['bia sài gòn chill', 'sài gòn chill', 'saigon chill'],
        'saigon' => ['bia sài gòn', 'bia saigon'],
        'bivina' => ['bia bivina', 'bivina', 'thùng bivina', 'thung bivina'],
        'tiger_bac' => ['bia tiger bạc', 'bia tiger bac', 'tiger bạc', 'tiger bac', 'tiger crystal', 'bia tiger crystal'],
        'tiger' => ['bia tiger', 'tiger', 'tiger nâu', 'tiger nau', 'thùng tiger', 'thung tiger'],
        'heineken_bac' => ['bia heineken bạc', 'heineken bạc', 'heineken bac', 'heineken silver', 'bia ken bạc', 'ken bạc', 'ken bac'],
        'heineken' => ['bia heineken', 'heineken', 'bia ken', 'thùng ken', 'thung ken', 'ken xanh'],
        'larue_bac' => ['bia larue bạc', 'larue bạc', 'larue bac', 'larue smooth', 'larue special'],
        'larue' => ['bia larue', 'larue', 'bia la rue', 'la rue', 'thùng larue'],
        'budweiser' => ['budweiser', 'bia budweiser', 'bia bud'],
        'corona' => ['corona', 'bia corona'],
        'blanc_1664' => ['1664', 'blanc 1664', 'bia 1664'],
        'huda' => ['bia huda', 'huda'],
        'bia_333' => ['bia 333', '333'],
        'sapporo' => ['bia sapporo', 'sapporo'],
        'coca' => ['coca', 'coca cola', 'coca-cola', 'nước ngọt coca'],
        'pepsi' => ['pepsi', 'nước ngọt pepsi'],
        '7up' => ['7up', '7-up', 'seven up'],
        'redbull' => ['bò húc', 'bo huc', 'redbull', 'red bull'],
        'aquafina' => ['aquafina', 'nước suối aquafina'],
        'lavie' => ['lavie', 'la vie', 'nước khoáng lavie'],
    ];

    /**
     * Đảm bảo 4 bảng chi phí và dữ liệu danh mục gốc luôn tồn tại (Zero-Downtime Safe Guard).
     */
    public function ensureExpenseSchema(): void
    {
        try {
            if (!Schema::hasTable('bamboo_expense_categories')) {
                Schema::create('bamboo_expense_categories', function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->string('code', 64)->unique();
                    $table->string('name', 120);
                    $table->string('icon', 64)->default('fa-receipt');
                    $table->string('color', 24)->default('#2D6A3E');
                    $table->text('keywords_hint')->nullable();
                    $table->integer('sort_order')->default(10);
                    $table->boolean('is_system')->default(false);
                    $table->boolean('is_active')->default(true)->index();
                    $table->unsignedBigInteger('merged_into_id')->nullable()->index();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('bamboo_expense_items')) {
                Schema::create('bamboo_expense_items', function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->string('canonical_name', 150);
                    $table->string('normalized_key', 150)->unique();
                    $table->unsignedBigInteger('default_category_id')->nullable()->index();
                    $table->string('default_unit', 50)->default('khoản');
                    $table->string('brand_token', 64)->nullable()->index();
                    $table->json('aliases_json')->nullable();
                    $table->decimal('last_unit_price', 15, 2)->default(0);
                    $table->decimal('avg_unit_price', 15, 2)->default(0);
                    $table->unsignedInteger('usage_count')->default(0);
                    $table->boolean('is_verified')->default(true);
                    $table->unsignedBigInteger('merged_into_item_id')->nullable()->index();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('bamboo_expenses')) {
                Schema::create('bamboo_expenses', function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->string('expense_code', 40)->unique();
                    $table->string('client_expense_uuid', 80)->nullable()->unique();
                    $table->date('expense_date')->index();
                    $table->time('expense_time')->nullable();
                    $table->unsignedBigInteger('category_id')->index();
                    $table->unsignedBigInteger('canonical_item_id')->nullable()->index();
                    $table->string('raw_item_name', 180);
                    $table->string('item_name', 180)->index();
                    $table->decimal('quantity', 12, 3)->default(1);
                    $table->string('unit', 50)->default('khoản');
                    $table->decimal('unit_price', 15, 2)->default(0);
                    $table->decimal('total_amount', 15, 2)->default(0)->index();
                    $table->string('vendor_name', 150)->nullable();
                    $table->string('payment_method', 32)->default('cash')->index();
                    $table->string('input_source', 24)->default('voice')->index();
                    $table->text('raw_transcript')->nullable();
                    $table->string('confidence_status', 24)->default('verified');
                    $table->string('receipt_image_url', 255)->nullable();
                    $table->text('notes')->nullable();
                    $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
                    $table->string('created_by_name', 120)->nullable();
                    $table->unsignedBigInteger('updated_by_user_id')->nullable();
                    $table->string('updated_by_name', 120)->nullable();
                    $table->boolean('is_deleted')->default(false)->index();
                    $table->timestamp('deleted_at')->nullable();
                    $table->timestamps();

                    $table->index(['expense_date', 'is_deleted']);
                    $table->index(['category_id', 'expense_date', 'is_deleted']);
                    $table->index(['canonical_item_id', 'expense_date', 'is_deleted']);
                });
            }

            if (!Schema::hasTable('bamboo_expense_logs')) {
                Schema::create('bamboo_expense_logs', function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->unsignedBigInteger('expense_id')->nullable()->index();
                    $table->string('action', 40)->index();
                    $table->json('old_values_json')->nullable();
                    $table->json('new_values_json')->nullable();
                    $table->string('reason', 255)->nullable();
                    $table->unsignedBigInteger('performed_by_user_id')->nullable()->index();
                    $table->string('performed_by_name', 120)->nullable();
                    $table->string('ip_address', 45)->nullable();
                    $table->timestamps();
                });
            }

            if (DB::table('bamboo_expense_categories')->count() === 0) {
                $this->seedDefaultCategoriesAndItems();
            } else {
                $this->seedDefaultCanonicalItemsOnly();
            }
        } catch (\Throwable $e) {
            // Silent guard
        }
    }

    /**
     * Khởi tạo 12 danh mục chi phí ban đầu và bộ mặt hàng gốc.
     */
    public function seedDefaultCategoriesAndItems(): void
    {
        $now = now();
        $defaultCategories = [
            [
                'code' => 'seafood',
                'name' => 'Hải sản',
                'icon' => 'fa-shrimp',
                'color' => '#0284C7',
                'keywords_hint' => 'tôm, tôm sú, tôm hùm, mực, mực ống, mực nang, cá, cá hồng, cá mú, cá bớp, ghẹ, cua, ốc, hàu, sò, nghêu, bạch tuộc, hải sản',
                'sort_order' => 1,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'meat_food',
                'name' => 'Thịt và thực phẩm',
                'icon' => 'fa-drumstick-bite',
                'color' => '#DC2626',
                'keywords_hint' => 'thịt, thịt heo, thịt lợn, ba chỉ, sườn, thịt bò, bò, gà, vịt, trứng, đậu hũ, đậu khuôn, chả, giò, xúc xích, gạo, bún, mì, phở, bánh tráng, bơ, phô mai, gia vị, dầu ăn, nước mắm, tương ớt, đường, muối, tiêu, bột ngọt, hạt nêm',
                'sort_order' => 2,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'vegetables',
                'name' => 'Rau củ quả',
                'icon' => 'fa-carrot',
                'color' => '#16A34A',
                'keywords_hint' => 'rau, rau sống, rau thơm, xà lách, rau muống, cải, hành, tỏi, ớt, sả, gừng, chanh, tắc, cà chua, dưa leo, khoai tây, cà rốt, bắp, nấm, trái cây, hoa quả, dứa, thơm, xoài, dưa hấu, dừa',
                'sort_order' => 3,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'beer_drinks',
                'name' => 'Bia và nước giải khát',
                'icon' => 'fa-beer-mug-empty',
                'color' => '#D97706',
                'keywords_hint' => 'bia, tiger, heineken, ken, larue, saigon, sài gòn, sài gòn đỏ, sài gòn xanh, bivina, budweiser, corona, blanc, 1664, nước ngọt, coca, pepsi, 7up, sprite, soda, tonic, bò húc, redbull, nước suối, aquafina, lavie, rượu, vang, siro, trà, cà phê',
                'sort_order' => 4,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'ice',
                'name' => 'Nước đá',
                'icon' => 'fa-cubes-stacked',
                'color' => '#06B6D4',
                'keywords_hint' => 'đá, nước đá, đá viên, đá bi, đá cây, đá bào, đá uống bia, đá ướp',
                'sort_order' => 5,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'gas_fuel',
                'name' => 'Gas, nhiên liệu',
                'icon' => 'fa-fire-flame-simple',
                'color' => '#EA580C',
                'keywords_hint' => 'gas, bình gas, đổi gas, than, than củi, than hoa, củi, củi nướng, cồn, xăng, dầu chạy máy',
                'sort_order' => 6,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'utilities',
                'name' => 'Điện, nước',
                'icon' => 'fa-bolt',
                'color' => '#2563EB',
                'keywords_hint' => 'điện, tiền điện, nước, tiền nước, nước sinh hoạt, internet, tiền mạng, tiền wifi, wifi, viễn thông, rác, tiền rác, phí vệ sinh',
                'sort_order' => 7,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'labor',
                'name' => 'Nhân công',
                'icon' => 'fa-users-gear',
                'color' => '#7C3AED',
                'keywords_hint' => 'nhân công, lương, tiền lương, ứng lương, phụ bếp, rửa chén, tạp vụ, phục vụ thời vụ, công nhật, thưởng, ca gãy, bảo vệ',
                'sort_order' => 8,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'consumables',
                'name' => 'Vật tư tiêu hao',
                'icon' => 'fa-box-open',
                'color' => '#0D9488',
                'keywords_hint' => 'khăn giấy, giấy ăn, giấy vệ sinh, khăn lạnh, tăm, đũa, muỗng, ống hút, hộp xốp, túi nilon, bọc thực phẩm, giấy bạc, nước rửa chén, nước lau sàn, xà bông, cọ nồi, bao tay, giấy in, máy in, tiền máy in, mực in, cuộn giấy in bill, chổi',
                'sort_order' => 9,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'maintenance',
                'name' => 'Sửa chữa, bảo trì',
                'icon' => 'fa-screwdriver-wrench',
                'color' => '#475569',
                'keywords_hint' => 'sửa, sửa chữa, bảo trì, thay bóng đèn, đèn lồng, sửa điện, sửa ống nước, sửa tủ lạnh, tủ đông, máy lạnh, quạt, bàn ghế, mái tre, sơn, vật liệu, thiết bị',
                'sort_order' => 10,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'operations',
                'name' => 'Chi phí vận hành',
                'icon' => 'fa-store',
                'color' => '#1B432C',
                'keywords_hint' => 'vận hành, vận chuyển, ship, xe ôm, gửi hàng, tàu, phà, tiếp khách, hoa, cúng, văn phòng phẩm, marketing, quảng cáo, in ấn',
                'sort_order' => 11,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'other',
                'name' => 'Chi phí khác',
                'icon' => 'fa-ellipsis',
                'color' => '#64748B',
                'keywords_hint' => 'khác, chi khác, phát sinh',
                'sort_order' => 12,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('bamboo_expense_categories')->insert($defaultCategories);
        $this->seedDefaultCanonicalItemsOnly();
    }

    /**
     * Đảm bảo các mặt hàng bia/đồ uống & nguyên liệu chuẩn (bao gồm Bia Sài Gòn Đỏ, Bia Sài Gòn Xanh, Bia Bivina...)
     * đều có sẵn bản ghi riêng biệt trong bamboo_expense_items.
     */
    public function seedDefaultCanonicalItemsOnly(): void
    {
        $catMap = DB::table('bamboo_expense_categories')->pluck('id', 'code')->all();
        $now = now();

        $seedItems = [
            [
                'canonical_name' => 'Bia Sài Gòn Đỏ',
                'normalized_key' => 'bia_saigon_do',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'saigon_do',
                'aliases_json' => json_encode(['bia sài gòn đỏ', 'sài gòn đỏ', 'saigon do', 'bia saigon do', 'thùng sài gòn đỏ'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 260000,
                'avg_unit_price' => 260000,
            ],
            [
                'canonical_name' => 'Bia Sài Gòn Xanh',
                'normalized_key' => 'bia_saigon_xanh',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'saigon_xanh',
                'aliases_json' => json_encode(['bia sài gòn xanh', 'sài gòn xanh', 'saigon xanh', 'bia saigon xanh', 'thùng sài gòn xanh'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 300000,
                'avg_unit_price' => 300000,
            ],
            [
                'canonical_name' => 'Bia Sài Gòn Special',
                'normalized_key' => 'bia_saigon_special',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'saigon_special',
                'aliases_json' => json_encode(['bia sài gòn special', 'sài gòn special', 'saigon special', 'bia sài gòn lùn'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 330000,
                'avg_unit_price' => 330000,
            ],
            [
                'canonical_name' => 'Bia Bivina',
                'normalized_key' => 'bia_bivina',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'bivina',
                'aliases_json' => json_encode(['bia bivina', 'bivina', 'thùng bivina'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 250000,
                'avg_unit_price' => 250000,
            ],
            [
                'canonical_name' => 'Bia Tiger',
                'normalized_key' => 'bia_tiger',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'tiger',
                'aliases_json' => json_encode(['bia tiger', 'tiger', 'tiger nâu', 'thùng tiger', 'bia tiger lon'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 350000,
                'avg_unit_price' => 350000,
            ],
            [
                'canonical_name' => 'Bia Tiger Bạc',
                'normalized_key' => 'bia_tiger_bac',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'tiger_bac',
                'aliases_json' => json_encode(['bia tiger bạc', 'tiger bạc', 'tiger crystal', 'bia tiger crystal'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 385000,
                'avg_unit_price' => 385000,
            ],
            [
                'canonical_name' => 'Bia Heineken',
                'normalized_key' => 'bia_heineken',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'heineken',
                'aliases_json' => json_encode(['bia heineken', 'heineken', 'bia ken', 'ken', 'thùng heineken', 'thùng ken'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 445000,
                'avg_unit_price' => 445000,
            ],
            [
                'canonical_name' => 'Bia Larue',
                'normalized_key' => 'bia_larue',
                'default_category_id' => $catMap['beer_drinks'] ?? 4,
                'default_unit' => 'thùng',
                'brand_token' => 'larue',
                'aliases_json' => json_encode(['bia larue', 'larue', 'bia la rue', 'thùng larue'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 270000,
                'avg_unit_price' => 270000,
            ],
            [
                'canonical_name' => 'Nước đá',
                'normalized_key' => 'nuoc_da',
                'default_category_id' => $catMap['ice'] ?? 5,
                'default_unit' => 'khoản',
                'brand_token' => null,
                'aliases_json' => json_encode(['đá', 'nước đá', 'đá viên', 'đá bi', 'tiền đá'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 100000,
                'avg_unit_price' => 100000,
            ],
            [
                'canonical_name' => 'Rau củ',
                'normalized_key' => 'rau_cu',
                'default_category_id' => $catMap['vegetables'] ?? 3,
                'default_unit' => 'khoản',
                'brand_token' => null,
                'aliases_json' => json_encode(['rau', 'rau củ', 'rau củ quả', 'rau sống'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 250000,
                'avg_unit_price' => 250000,
            ],
            [
                'canonical_name' => 'Tôm',
                'normalized_key' => 'tom',
                'default_category_id' => $catMap['seafood'] ?? 1,
                'default_unit' => 'kg',
                'brand_token' => null,
                'aliases_json' => json_encode(['tôm', 'tôm sú', 'tôm biển', 'tôm tươi'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 180000,
                'avg_unit_price' => 180000,
            ],
            [
                'canonical_name' => 'Mực tươi',
                'normalized_key' => 'muc_tuoi',
                'default_category_id' => $catMap['seafood'] ?? 1,
                'default_unit' => 'kg',
                'brand_token' => null,
                'aliases_json' => json_encode(['mực', 'mực tươi', 'mực ống', 'mực lá'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 220000,
                'avg_unit_price' => 220000,
            ],
            [
                'canonical_name' => 'Bình Gas',
                'normalized_key' => 'binh_gas',
                'default_category_id' => $catMap['gas_fuel'] ?? 6,
                'default_unit' => 'bình',
                'brand_token' => null,
                'aliases_json' => json_encode(['gas', 'bình gas', 'đổi gas', 'tiền gas'], JSON_UNESCAPED_UNICODE),
                'last_unit_price' => 450000,
                'avg_unit_price' => 450000,
            ],
        ];

        foreach ($seedItems as $item) {
            $exists = DB::table('bamboo_expense_items')->where('normalized_key', $item['normalized_key'])->exists();
            if (!$exists) {
                DB::table('bamboo_expense_items')->insert(array_merge($item, [
                    'usage_count' => 1,
                    'is_verified' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    /**
     * Bỏ dấu tiếng Việt để so khớp từ khóa chính xác.
     */
    public function stripAccents(string $str): string
    {
        $str = mb_strtolower($str, 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d',
        ];
        return strtr($str, $map);
    }

    /**
     * Tạo khóa chuẩn hóa duy nhất cho một tên mặt hàng.
     */
    public function makeNormalizedKey(string $name): string
    {
        $ascii = $this->stripAccents(trim($name));
        $ascii = preg_replace('/[^a-z0-9]+/', '_', $ascii);
        return trim((string) $ascii, '_');
    }

    /**
     * Phát hiện Brand Token (saigon_do, saigon_xanh, tiger, tiger_bac, heineken, larue...) từ tên mặt hàng.
     */
    public function detectBrandToken(string $text): ?string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $ascii = $this->stripAccents($lower);

        foreach ($this->protectedBrands as $brandKey => $variants) {
            foreach ($variants as $v) {
                $vAscii = $this->stripAccents($v);
                if (
                    preg_match('/(?<=^|\s)' . preg_quote($v, '/') . '(?=$|\s)/u', $lower) ||
                    preg_match('/(?<=^|\s)' . preg_quote($vAscii, '/') . '(?=$|\s)/', $ascii)
                ) {
                    return $brandKey;
                }
            }
        }

        if (preg_match('/(?<=^|\s)ken(?=$|\s)/', $ascii)) {
            return 'heineken';
        }

        return null;
    }

    /**
     * Chuẩn hóa tên mặt hàng, phân loại danh mục VÀ tự động thêm mới vào kho dữ liệu (bamboo_expense_items)
     * nếu sản phẩm/khoản chi chưa có trong kho dữ liệu (VD: "Tiền điện", "Tiền máy in", v.v.).
     */
    public function resolveItemAndCategory(string $rawItemName, ?string $spokenUnit = null, bool $autoCreateInDb = true, float $unitPrice = 0.0): array
    {
        $this->ensureExpenseSchema();

        $cleanRaw = trim((string) preg_replace('/\s+/u', ' ', $rawItemName));
        // Chỉ bỏ các động từ hành động ở đầu câu ("nhập", "mua", "lấy", "chi", "trả", "đổi", "đóng")
        // GIỮ NGUYÊN chữ "Tiền" khi người dùng nói "Tiền điện", "Tiền máy in", "Tiền nước", "Tiền rác", "Tiền mạng"!
        $cleanRaw = trim((string) preg_replace('/^(nhập|nhap|mua|lấy|lay|chi|trả|tra|đổi|doi|thuê|thue|đóng|dong|thanh\s+toán|khoản|khoan)\s+/iu', '', $cleanRaw));
        $cleanRaw = trim((string) preg_replace('/\s+(hết|het|tổng|tong|giá|gia|với|voi|tầm|tam|khoảng|khoang)$/iu', '', $cleanRaw));

        $lowerRaw = mb_strtolower($cleanRaw, 'UTF-8');
        $brandToken = $this->detectBrandToken($cleanRaw);

        $categories = DB::table('bamboo_expense_categories')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('id');

        $categoriesByCode = $categories->keyBy('code');

        // 1. Tra cứu trong bảng bamboo_expense_items (Kho dữ liệu mặt hàng chuẩn hóa)
        $allItems = DB::table('bamboo_expense_items')
            ->whereNull('merged_into_item_id')
            ->orderByDesc('usage_count')
            ->get();

        $matchedCanonical = null;

        // 1a. Nếu phát hiện thương hiệu bảo vệ (VD: saigon_do, saigon_xanh, tiger, heineken, larue...)
        if ($brandToken !== null) {
            foreach ($allItems as $item) {
                if ($item->brand_token === $brandToken) {
                    $matchedCanonical = $item;
                    break;
                }
            }
        }

        // 1b. Khớp chính xác theo normalized_key hoặc aliases_json
        $normKeyCandidate = $this->makeNormalizedKey($cleanRaw);
        if (!$matchedCanonical && $normKeyCandidate !== '') {
            foreach ($allItems as $item) {
                if (!empty($item->brand_token) && $item->brand_token !== $brandToken) {
                    continue;
                }
                if ($brandToken !== null && $item->brand_token !== $brandToken) {
                    continue;
                }

                if ($item->normalized_key === $normKeyCandidate || mb_strtolower($item->canonical_name, 'UTF-8') === $lowerRaw) {
                    $matchedCanonical = $item;
                    break;
                }

                $aliases = !empty($item->aliases_json) ? (json_decode((string) $item->aliases_json, true) ?: []) : [];
                foreach ($aliases as $alias) {
                    $aliasNorm = $this->makeNormalizedKey((string) $alias);
                    if ($aliasNorm !== '' && $aliasNorm === $normKeyCandidate) {
                        $matchedCanonical = $item;
                        break 2;
                    }
                }
            }
        }

        // 2. Định hình tên chuẩn hiển thị (Display Name) & Canonical Name
        $displayName = $this->formatProperVietnameseItemName($cleanRaw, $brandToken, $matchedCanonical);
        $canonicalName = $matchedCanonical ? $matchedCanonical->canonical_name : $displayName;

        // 3. Xác định Danh mục chi phí (Category): bảo đảm thương hiệu bia/nước giải khát luôn ưu tiên beer_drinks nếu DB lỡ gán nhầm
        $categoryId = null;
        if ($brandToken !== null && $categoriesByCode->has('beer_drinks')) {
            $categoryId = (int) $categoriesByCode->get('beer_drinks')->id;
        } elseif ($matchedCanonical && !empty($matchedCanonical->default_category_id) && $categories->has($matchedCanonical->default_category_id)) {
            $categoryId = (int) $matchedCanonical->default_category_id;
        } else {
            $categoryId = $this->classifyCategoryByKeywords($cleanRaw, $brandToken, $categories, $categoriesByCode);
        }

        $categoryObj = $categories->get($categoryId) ?? $categoriesByCode->get('other') ?? $categories->first();
        $finalCategoryId = $categoryObj ? (int) $categoryObj->id : 12;

        // 4. Xác định Đơn vị tính (Unit)
        $finalUnit = ($spokenUnit && trim($spokenUnit) !== '')
            ? mb_strtolower(trim($spokenUnit), 'UTF-8')
            : ($matchedCanonical && !empty($matchedCanonical->default_unit) ? $matchedCanonical->default_unit : 'khoản');

        // 5. NẾU SẢN PHẨM / KHOẢN CHI CHƯA CÓ TRONG KHO DỮ LIỆU -> TỰ ĐỘNG THÊM MỚI NGAY!
        $isNewlyCreated = false;
        if (!$matchedCanonical && $autoCreateInDb && $canonicalName !== '') {
            $newNormKey = $this->makeNormalizedKey($canonicalName);
            if ($newNormKey !== '') {
                $existingByKey = DB::table('bamboo_expense_items')->where('normalized_key', $newNormKey)->first();
                if ($existingByKey) {
                    $matchedCanonical = $existingByKey;
                } else {
                    $aliases = array_values(array_unique(array_filter([
                        mb_strtolower(trim($canonicalName), 'UTF-8'),
                        mb_strtolower(trim($cleanRaw), 'UTF-8'),
                    ])));
                    $newId = DB::table('bamboo_expense_items')->insertGetId([
                        'canonical_name' => $canonicalName,
                        'normalized_key' => $newNormKey,
                        'default_category_id' => $finalCategoryId,
                        'default_unit' => $finalUnit ?: 'khoản',
                        'brand_token' => $brandToken,
                        'aliases_json' => json_encode($aliases, JSON_UNESCAPED_UNICODE),
                        'last_unit_price' => max(0, $unitPrice),
                        'avg_unit_price' => max(0, $unitPrice),
                        'usage_count' => 1,
                        'is_verified' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $matchedCanonical = DB::table('bamboo_expense_items')->where('id', $newId)->first();
                    $isNewlyCreated = true;
                }
            }
        }

        return [
            'raw_item_name' => $cleanRaw,
            'item_name' => $displayName,
            'canonical_name' => $canonicalName,
            'canonical_item_id' => $matchedCanonical ? (int) $matchedCanonical->id : null,
            'normalized_key' => $matchedCanonical ? $matchedCanonical->normalized_key : $this->makeNormalizedKey($canonicalName),
            'brand_token' => $brandToken,
            'category_id' => $finalCategoryId,
            'category_name' => $categoryObj ? $categoryObj->name : 'Chi phí khác',
            'category_color' => $categoryObj ? $categoryObj->color : '#64748B',
            'category_icon' => $categoryObj ? $categoryObj->icon : 'fa-receipt',
            'unit' => $spokenUnit && trim($spokenUnit) !== '' ? mb_strtolower(trim($spokenUnit), 'UTF-8') : 'khoản',
            'historical_avg_price' => $matchedCanonical ? (float) $matchedCanonical->avg_unit_price : 0.0,
            'historical_last_price' => $matchedCanonical ? (float) $matchedCanonical->last_unit_price : 0.0,
            'is_known_item' => !$isNewlyCreated && ($matchedCanonical !== null),
            'is_newly_created_item' => $isNewlyCreated,
        ];
    }

    /**
     * Chuẩn hóa tên hiển thị mặt hàng đẹp, tự nhiên và phân biệt rõ từng loại bia/đồ uống.
     */
    protected function formatProperVietnameseItemName(string $cleanRaw, ?string $brandToken, ?object $matchedCanonical): string
    {
        if ($cleanRaw === '') {
            return '';
        }

        $brandCanonicalTitles = [
            'saigon_do' => 'Bia Sài Gòn Đỏ',
            'saigon_xanh' => 'Bia Sài Gòn Xanh',
            'saigon_special' => 'Bia Sài Gòn Special',
            'saigon_chill' => 'Bia Sài Gòn Chill',
            'saigon' => 'Bia Sài Gòn',
            'bivina' => 'Bia Bivina',
            'tiger' => 'Bia Tiger',
            'tiger_bac' => 'Bia Tiger Bạc',
            'heineken' => 'Bia Heineken',
            'heineken_bac' => 'Bia Heineken Bạc',
            'larue' => 'Bia Larue',
            'larue_bac' => 'Bia Larue Bạc',
            'budweiser' => 'Bia Budweiser',
            'corona' => 'Bia Corona',
            'blanc_1664' => 'Bia 1664 Blanc',
            'huda' => 'Bia Huda',
            'bia_333' => 'Bia 333',
            'sapporo' => 'Bia Sapporo',
            'coca' => 'Coca-Cola',
            'pepsi' => 'Pepsi',
            '7up' => '7-Up',
            'redbull' => 'Bò Húc (RedBull)',
            'aquafina' => 'Nước suối Aquafina',
            'lavie' => 'Nước khoáng LaVie',
        ];

        if ($brandToken !== null && isset($brandCanonicalTitles[$brandToken])) {
            return $brandCanonicalTitles[$brandToken];
        }

        $unaccentedMap = [
            'da' => 'Đá',
            'nuoc da' => 'Nước đá',
            'tien da' => 'Đá',
            'tiền đá' => 'Đá',
            'tom' => 'Tôm',
            'muc' => 'Mực',
            'ca hong' => 'Cá hồng',
            'ghe' => 'Ghẹ',
            'rau' => 'Rau',
            'tien rau' => 'Rau',
            'tiền rau' => 'Rau',
            'rau cu' => 'Rau củ',
            'tien dien' => 'Tiền điện',
            'tien nuoc' => 'Tiền nước',
            'tien may in' => 'Tiền máy in',
            'tien giay in' => 'Tiền giấy in',
            'tien internet' => 'Tiền internet',
            'tien wifi' => 'Tiền Wi-Fi',
            'tien rac' => 'Tiền rác',
        ];
        $lowerClean = mb_strtolower($cleanRaw, 'UTF-8');
        if (isset($unaccentedMap[$lowerClean])) {
            return $unaccentedMap[$lowerClean];
        }

        $firstChar = mb_strtoupper(mb_substr($cleanRaw, 0, 1, 'UTF-8'), 'UTF-8');
        $rest = mb_substr($cleanRaw, 1, null, 'UTF-8');

        return $firstChar . $rest;
    }

    /**
     * Phân loại tự động vào 1 trong 12 danh mục chi phí dựa trên từ khóa tiếng Việt.
     */
    public function classifyCategoryByKeywords(
        string $itemName,
        ?string $brandToken,
        $categories,
        $categoriesByCode
    ): int {
        if ($brandToken !== null) {
            $beerCat = $categoriesByCode->get('beer_drinks');
            if ($beerCat) {
                return (int) $beerCat->id;
            }
        }

        // Loại bỏ từ đơn vị nếu còn sót để phân loại dựa trên tên mặt hàng thuần (item name before unit words)
        $cleanItem = trim((string) preg_replace(
            '/(?<![\p{L}\p{N}])(?:thùng|két|lốc|lon|chai|bình|kg|ký|kí|lạng|gram|bao|can|lít|con|khoản)(?![\p{L}\p{N}])/iu',
            ' ',
            $itemName
        ));
        $cleanItem = trim((string) preg_replace('/\s+/u', ' ', $cleanItem));
        $targetStr = $cleanItem !== '' ? $cleanItem : $itemName;

        $lower = mb_strtolower(trim($targetStr), 'UTF-8');
        $ascii = $this->stripAccents($lower);

        $bestCatId = null;
        $bestScore = 0;

        // Hợp nhất toàn bộ từ khóa từ bảng categories + nhóm phụ trợ để từ khóa dài nhất / đặc hiệu nhất (whole-word) luôn thắng
        $supplementalKeywords = [
            'ice' => ['nước đá', 'đá viên', 'đá bi', 'đá cây', 'tiền đá', 'đá'],
            'utilities' => ['tiền điện', 'tiền nước', 'tiền mạng', 'tiền wifi', 'tiền rác', 'phí vệ sinh', 'internet', 'wifi', 'điện'],
            'consumables' => ['tiền máy in', 'nước rửa chén', 'giấy in', 'mực in', 'khăn giấy', 'khăn lạnh', 'ống hút', 'hộp xốp', 'túi nilon', 'máy in', 'lau sàn'],
        ];

        $candidates = [];
        foreach ($categories as $cat) {
            $catId = (int) $cat->id;
            $kws = !empty($cat->keywords_hint)
                ? array_filter(array_map('trim', explode(',', mb_strtolower((string) $cat->keywords_hint, 'UTF-8'))))
                : [];
            if (!empty($cat->code) && isset($supplementalKeywords[$cat->code])) {
                $kws = array_values(array_unique(array_merge($kws, $supplementalKeywords[$cat->code])));
            }
            $candidates[$catId] = $kws;
        }

        foreach ($candidates as $catId => $keywords) {
            foreach ($keywords as $kw) {
                $kw = trim((string) $kw);
                if ($kw === '') {
                    continue;
                }
                $kwAscii = $this->stripAccents($kw);
                $kwLen = mb_strlen($kw, 'UTF-8');
                if ($lower === $kw || $ascii === $kwAscii) {
                    $score = 1000 + $kwLen;
                } elseif (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kw, '/') . '(?![\p{L}\p{N}])/u', $lower)) {
                    $score = 500 + $kwLen;
                } elseif (mb_strlen($kwAscii, 'UTF-8') >= 4 && preg_match('/(?<![a-z0-9])' . preg_quote($kwAscii, '/') . '(?![a-z0-9])/', $ascii)) {
                    $score = 400 + strlen($kwAscii);
                } else {
                    $score = 0;
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestCatId = $catId;
                }
            }
        }

        if ($bestCatId !== null) {
            return $bestCatId;
        }

        $otherCat = $categoriesByCode->get('other') ?? $categories->last();
        return $otherCat ? (int) $otherCat->id : 12;
    }

    /**
     * BỘ PHÂN TÍCH GIỌNG NÓI TIẾNG VIỆT TỰ NHIÊN (Multi-Clause Expense Voice Parser)
     * Hỗ trợ:
     * 1. Tách theo nhịp dừng giọng nói (dấu "|", "\n", ",", ";", "-") HOẶC tự động tách ngay sau mỗi cụm số tiền
     *    kể cả khi người dùng không nói từ "mua/nhập" (VD: "Sài gòn đỏ năm trăm hai mươi nghìn Bia sài gòn xanh 1 triệu hai trăm ngàn").
     * 2. Phân biệt rõ Sài Gòn Đỏ vs Sài Gòn Xanh là 2 sản phẩm khác nhau nhưng cùng danh mục Bia và nước giải khát.
     * 3. Tự động thêm mới ngay vào kho dữ liệu (bamboo_expense_items) các sản phẩm/chi phí chưa có tên (VD: Tiền điện, Tiền máy in...).
     */
    public function parseVoiceTranscript(string $transcript, ?string $defaultDate = null): array
    {
        $this->ensureExpenseSchema();

        $rawTranscript = trim($transcript);
        $todayStr = $defaultDate ?: now()->timezone('Asia/Ho_Chi_Minh')->toDateString();

        if ($rawTranscript === '') {
            return [
                'ok' => false,
                'message' => 'Vui lòng nói hoặc nhập nội dung chi tiêu (VD: "Sài Gòn đỏ 520 nghìn, Bia Sài Gòn xanh 1 triệu 200 ngàn, Tiền điện 2 triệu").',
                'items' => [],
            ];
        }

        // 1. Nhận diện Ngày giao dịch ở đầu câu
        [$detectedDate, $detectedDateLabel, $workingText] = $this->extractDateFromTranscript($rawTranscript, $todayStr);

        // 2. Tách câu nói thành các mệnh đề khoản chi riêng biệt (Xử lý cả nhịp dừng và tách tự động sau cụm tiền tệ)
        $clauses = $this->segmentTranscriptIntoClauses($workingText);

        $parsedItems = [];
        $needsReviewCount = 0;
        $newlyRegisteredCount = 0;

        $lastPricesMap = $this->getLastUnitPricesLookup($detectedDate);

        foreach ($clauses as $clause) {
            $parsed = $this->parseSingleExpenseClause($clause, $detectedDate);
            if ($parsed === null) {
                continue;
            }
            $parsed = $this->attachPriceComparisonToParsedItem($parsed, $lastPricesMap);
            $parsed['line_index'] = count($parsedItems) + 1;
            if ($parsed['confidence_status'] === 'needs_review') {
                $needsReviewCount++;
            }
            if (!empty($parsed['is_newly_created_item'])) {
                $newlyRegisteredCount++;
            }
            $parsedItems[] = $parsed;
        }

        $totalAmount = collect($parsedItems)->sum('total_amount');

        return [
            'ok' => count($parsedItems) > 0,
            'transcript' => $rawTranscript,
            'expense_date' => $detectedDate,
            'expense_date_display' => date('d/m/Y', strtotime($detectedDate)),
            'expense_date_label' => $detectedDateLabel,
            'items_count' => count($parsedItems),
            'needs_review_count' => $needsReviewCount,
            'newly_registered_count' => $newlyRegisteredCount,
            'total_amount' => (float) $totalAmount,
            'total_amount_formatted' => number_format((float) $totalAmount, 0, ',', '.') . ' VNĐ',
            'canonical_items' => $this->getCanonicalItemsList(),
            'last_prices_map' => $lastPricesMap,
            'items' => $parsedItems,
            'message' => count($parsedItems) > 0
                ? ($needsReviewCount > 0
                    ? 'Đã tách ' . count($parsedItems) . ' khoản chi. Có ' . $needsReviewCount . ' khoản chưa rõ số tiền cần bạn kiểm tra!'
                    : 'Đã nhận diện chính xác ' . count($parsedItems) . ' khoản chi (' . number_format((float) $totalAmount, 0, ',', '.') . ' VNĐ)'
                      . ($newlyRegisteredCount > 0 ? " và tự động thêm {$newlyRegisteredCount} mặt hàng mới vào kho dữ liệu!" : '!'))
                : 'Chưa nhận diện được khoản chi nào. Vui lòng nói rõ Tên hàng hóa và Số tiền!',
        ];
    }

    protected function extractDateFromTranscript(string $text, string $defaultDate): array
    {
        $now = Carbon::parse($defaultDate, 'Asia/Ho_Chi_Minh');
        $detectedDate = $now->toDateString();
        $label = 'Hôm nay (' . $now->format('d/m/Y') . ')';
        $cleaned = $text;

        if (preg_match('/^(?:ngày\s+)?hôm\s+qua\b[,:\s-]*/iu', $cleaned, $m)) {
            $dt = $now->copy()->subDay();
            $detectedDate = $dt->toDateString();
            $label = 'Hôm qua (' . $dt->format('d/m/Y') . ')';
            $cleaned = trim(mb_substr($cleaned, mb_strlen($m[0], 'UTF-8'), null, 'UTF-8'));
        } elseif (preg_match('/^(?:ngày\s+)?hôm\s+kia\b[,:\s-]*/iu', $cleaned, $m)) {
            $dt = $now->copy()->subDays(2);
            $detectedDate = $dt->toDateString();
            $label = 'Hôm kia (' . $dt->format('d/m/Y') . ')';
            $cleaned = trim(mb_substr($cleaned, mb_strlen($m[0], 'UTF-8'), null, 'UTF-8'));
        } elseif (preg_match('/^(?:ngày\s+)?(?:hôm\s+nay|sáng\s+nay|trưa\s+nay|chiều\s+nay|tối\s+nay)\b[,:\s-]*/iu', $cleaned, $m)) {
            $detectedDate = $now->toDateString();
            $label = 'Hôm nay (' . $now->format('d/m/Y') . ')';
            $cleaned = trim(mb_substr($cleaned, mb_strlen($m[0], 'UTF-8'), null, 'UTF-8'));
        } elseif (preg_match('/^ngày\s+(\d{1,2})(?:\/|-|\s+tháng\s+)(\d{1,2})(?:(?:\/|-|\s+năm\s+)(\d{4}))?\b[,:\s-]*/iu', $cleaned, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = !empty($m[3]) ? (int) $m[3] : (int) $now->year;
            if (checkdate($month, $day, $year)) {
                $dt = Carbon::createFromDate($year, $month, $day, 'Asia/Ho_Chi_Minh');
                $detectedDate = $dt->toDateString();
                $label = 'Ngày ' . $dt->format('d/m/Y');
            }
            $cleaned = trim(mb_substr($cleaned, mb_strlen($m[0], 'UTF-8'), null, 'UTF-8'));
        }

        return [$detectedDate, $label, $cleaned];
    }

    /**
     * Tách câu nói thành từng mệnh đề khoản chi độc lập:
     * 1. Hỗ trợ nhịp dừng giọng nói ("|", xuống dòng, dấu gạch ngang " - ", chữ "dừng", dấu phẩy, chấm phẩy).
     * 2. Hỗ trợ tách tự động ngay sau mỗi biểu thức tiền tệ hoàn chỉnh kể cả khi người dùng nói liền không có từ "mua/nhập":
     *    VD: "Sài gòn đỏ năm trăm hai mươi nghìn Bia sài gòn xanh 1 triệu hai trăm ngàn Tiền điện 2 triệu"
     *    -> Tách thành 3 khoản riêng biệt!
     */
    protected function segmentTranscriptIntoClauses(string $text): array
    {
        // 1. Chuyển các ký hiệu nhịp dừng (" - dừng - ", " dừng ", " - ", "\n") thành dấu "|"
        $preSplit = preg_replace('/(?:\s+-\s*dừng\s*-\s+|\s+dừng\s+|\s+-\s+|\r?\n)/iu', ' | ', trim($text));

        // 2. Chuẩn hóa các cụm số đếm tiếng Việt sang chữ số trước khi tìm ranh giới mệnh đề
        //    VD: "năm trăm hai mươi nghìn" -> "520 nghìn", "1 triệu hai trăm ngàn" -> "1 triệu 200 ngàn"
        $normalized = $this->normalizeVietnameseNumberWordsForMoney((string) $preSplit);
        $normalized = preg_replace('/\s+/u', ' ', trim((string) $normalized));

        // 3. Tự động chèn dấu "|" ngay sau một đơn vị kết thúc tiền tệ (nghìn, ngàn, đồng, vnđ, vnd, k)
        //    nếu từ tiếp theo không phải là đơn vị tiền tệ ("đồng", "vnđ", "vnd", "rưỡi")
        $withDelimiters = preg_replace(
            '/(\b(?:nghìn|ngàn|đồng|vnđ|vnd|k)(?:\s+đồng|\s+rưỡi)?)\s+(?!(?:đồng|vnđ|vnd|đ|rưỡi|,|;|\|)\b)(?=[a-zA-ZàáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđĐ0-9])/iu',
            '$1 | ',
            (string) $normalized
        );

        // 4. Tự động chèn dấu "|" ngay sau đơn vị "triệu / củ / trăm" NẾU từ tiếp theo KHÔNG phải là số tiếp nối của cụm tiền đó
        //    (VD: "Tiền điện 2 triệu tiền máy in 300 nghìn" -> sau "2 triệu" là "tiền", không phải số nghìn/trăm -> tách!)
        //    Nhưng "Bia Sài Gòn xanh 1 triệu 200 ngàn" -> sau "1 triệu" là "200" -> KHÔNG tách!
        $withDelimiters = preg_replace(
            '/(\b\d+(?:[.,]\d+)?\s*(?:triệu|tr|củ|trăm)(?:\s+rưỡi)?)\s+(?!(?:\d|không|lẻ|linh|mười|mươi|mốt|lăm|rưỡi|trăm|nghìn|ngàn|k|đồng|vnđ|vnd|đ|,|;|\|)\b)(?=[a-zA-ZàáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđĐ])/iu',
            '$1 | ',
            (string) $withDelimiters
        );

        // 5. Tách theo dấu "|", dấu phẩy/chấm phẩy (khi đứng trước khoảng trắng hoặc cuối câu, vẫn bảo vệ số thập phân kiểu "1,5 triệu"), dấu chấm câu, hoặc từ nối
        $parts = preg_split(
            '/(?:\s*\|\s*|[,;](?=\s|$)|(?<!\d)[,;](?!\d)|(?<!\d)\.(?!\d)|\s+(?:và|với\s+lại|rồi\s+thêm|tiếp\s+theo)\s+)/iu',
            (string) $withDelimiters
        );

        $clauses = [];
        foreach ($parts as $p) {
            $clean = trim($p);
            if ($clean !== '') {
                $clauses[] = $clean;
            }
        }

        return $clauses;
    }

    protected function parseSingleExpenseClause(string $clause, string $expenseDate): ?array
    {
        $origClause = trim($clause);
        if ($origClause === '') {
            return null;
        }

        $working = $origClause;

        // 1. Trích xuất biểu thức tiền tệ
        $moneyInfo = $this->extractMoneyFromClause($working);
        $amountValue = $moneyInfo['amount'];
        $isUnitPriceMode = $moneyInfo['is_unit_price'];
        $itemPart = trim($moneyInfo['remaining_text']);

        // 2. Bỏ động từ hành động ở đầu câu ("nhập", "mua", "lấy", "chi", "trả", "đổi"), giữ nguyên "Tiền ..."
        $itemPart = trim((string) preg_replace('/^(?:nhập|nhap|mua|lấy|lay|chi|trả|tra|đổi|doi|thuê|thue|thanh\s+toán|đóng)\s+/iu', '', $itemPart));

        // 3. Trích xuất Số lượng (Quantity) và Đơn vị tính (Unit)
        [$quantity, $spokenUnit, $extractedItemName] = $this->extractQuantityAndUnit($itemPart);

        if ($extractedItemName === '' && $itemPart !== '') {
            $extractedItemName = $itemPart;
        }

        $qty = $quantity > 0 ? $quantity : 1.0;
        $unitPrice = 0.0;
        $totalAmount = 0.0;

        if ($amountValue !== null && $amountValue > 0) {
            if ($isUnitPriceMode) {
                $unitPrice = (float) $amountValue;
                $totalAmount = round($unitPrice * $qty, 0);
            } else {
                $totalAmount = (float) $amountValue;
                $unitPrice = $qty > 0 ? round($totalAmount / $qty, 2) : $totalAmount;
            }
        }

        // 4. Chuẩn hóa mặt hàng, phân loại danh mục & Tự động thêm mới vào kho dữ liệu nếu chưa có!
        $resolved = $this->resolveItemAndCategory($extractedItemName, $spokenUnit, true, $unitPrice);

        // 5. Kiểm tra độ rõ ràng
        $warnings = [];
        $confidenceStatus = 'verified';

        if ($resolved['item_name'] === '') {
            $confidenceStatus = 'needs_review';
            $warnings[] = 'Chưa rõ tên hàng hóa/khoản chi — Vui lòng nhập tên hàng hóa.';
        }

        if ($totalAmount <= 0) {
            $confidenceStatus = 'needs_review';
            $warnings[] = 'Chưa rõ số tiền — Hệ thống không tự suy đoán giá, vui lòng nhập hoặc nói bổ sung số tiền.';
        } elseif ($totalAmount < 1000) {
            $confidenceStatus = 'needs_review';
            $warnings[] = 'Số tiền nhận diện đang nhỏ hơn 1.000 VNĐ — Vui lòng kiểm tra lại đơn vị nghìn/triệu.';
        }

        return [
            'expense_date' => $expenseDate,
            'raw_segment' => $origClause,
            'raw_item_name' => $resolved['raw_item_name'],
            'item_name' => $resolved['item_name'] ?: 'Khoản chi mới',
            'canonical_name' => $resolved['canonical_name'],
            'canonical_item_id' => $resolved['canonical_item_id'],
            'normalized_key' => $resolved['normalized_key'],
            'brand_token' => $resolved['brand_token'],
            'category_id' => $resolved['category_id'],
            'category_name' => $resolved['category_name'],
            'category_color' => $resolved['category_color'],
            'category_icon' => $resolved['category_icon'],
            'quantity' => $qty,
            'quantity_formatted' => (floor($qty) == $qty) ? (string) (int) $qty : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.'),
            'unit' => $resolved['unit'],
            'unit_price' => $unitPrice,
            'unit_price_formatted' => number_format($unitPrice, 0, ',', '.') . ' VNĐ',
            'total_amount' => $totalAmount,
            'total_amount_formatted' => number_format($totalAmount, 0, ',', '.') . ' VNĐ',
            'payment_method' => 'cash',
            'vendor_name' => '',
            'notes' => '',
            'confidence_status' => $confidenceStatus,
            'warnings' => $warnings,
            'is_known_item' => $resolved['is_known_item'],
            'is_newly_created_item' => $resolved['is_newly_created_item'] ?? false,
        ];
    }

    public function extractMoneyFromClause(string $clause): array
    {
        $text = trim($clause);
        $isUnitPrice = false;

        if (preg_match('/\b(?:đơn\s+giá|giá\s+nhập|mỗi\s+(?:thùng|kg|ký|con|bình|bao))\b/iu', $text)) {
            $isUnitPrice = true;
        }

        // Bỏ chú thích trong ngoặc đơn ở đuôi tiền tệ như "nghìn (ngàn)" -> "nghìn"
        $cleanedClause = preg_replace('/\((?:ngàn|nghìn|đồng|vnđ)\)/iu', '', $text);
        $moneyNorm = $this->normalizeVietnameseNumberWordsForMoney((string) $cleanedClause);

        // Pattern 1: Có từ khóa "hết / tổng / giá / thành tiền" đứng trước biểu thức tiền
        if (preg_match('/^(.*?)\s+\b(?:hết|het|tổng\s+cộng|tổng|tong|thành\s+tiền|giá|gia|với\s+giá|là)\s+([0-9.,\s]+(?:triệu|tr|củ|trăm|nghìn|ngàn|k|đồng|vnđ|vnd|đ|rưỡi).*|[0-9]{1,3}(?:[.,][0-9]{3})+.*)$/iu', $moneyNorm, $m)) {
            $val = $this->parseVietnameseMoneyString($m[2]);
            if ($val !== null && $val > 0) {
                return [
                    'amount' => $val,
                    'is_unit_price' => $isUnitPrice,
                    'remaining_text' => trim($m[1]),
                ];
            }
        }

        // Pattern 2: Biểu thức tiền tệ có "triệu / tr / củ" ở cuối mệnh đề (VD: "Bia sài gòn xanh 1 triệu 200 ngàn")
        if (preg_match('/^(.*?)\s+(\d+(?:[.,]\d+)?\s*(?:triệu|tr|củ)(?:\s*(?:rưỡi|\d+\s*(?:trăm|nghìn|ngàn|k)?))?(?:\s*(?:đồng|vnđ|vnd|đ))?)$/iu', $moneyNorm, $m)) {
            $val = $this->parseVietnameseMoneyString($m[2]);
            if ($val !== null && $val > 0) {
                return [
                    'amount' => $val,
                    'is_unit_price' => $isUnitPrice,
                    'remaining_text' => trim($m[1]),
                ];
            }
        }

        // Pattern 3: Biểu thức tiền tệ có "trăm" ở cuối mệnh đề
        if (preg_match('/^(.*?)\s+(\d+(?:[.,]\d+)?\s*trăm(?:\s*(?:rưỡi|\d+))?\s*(?:nghìn|ngàn|k)?(?:\s*(?:đồng|vnđ|vnd|đ))?)$/iu', $moneyNorm, $m)) {
            $val = $this->parseVietnameseMoneyString($m[2]);
            if ($val !== null && $val > 0) {
                return [
                    'amount' => $val,
                    'is_unit_price' => $isUnitPrice,
                    'remaining_text' => trim($m[1]),
                ];
            }
        }

        // Pattern 4: Biểu thức tiền tệ có "nghìn / ngàn / k" ở cuối mệnh đề (VD: "Sài gòn đỏ 520 nghìn")
        if (preg_match('/^(.*?)\s+(\d+(?:[.,]\d+)?\s*(?:nghìn|ngàn|k)(?:\s*rưỡi)?(?:\s*(?:đồng|vnđ|vnd|đ))?)$/iu', $moneyNorm, $m)) {
            $val = $this->parseVietnameseMoneyString($m[2]);
            if ($val !== null && $val > 0) {
                return [
                    'amount' => $val,
                    'is_unit_price' => $isUnitPrice,
                    'remaining_text' => trim($m[1]),
                ];
            }
        }

        // Pattern 5: Số tiền có dấu chấm/phẩy phân cách hàng nghìn (VD: "520.000", "1.200.000")
        if (preg_match('/^(.*?)\s+(\d{1,3}(?:[.,]\d{3})+(?:\s*(?:đồng|vnđ|vnd|đ))?)$/iu', $moneyNorm, $m)) {
            $val = $this->parseVietnameseMoneyString($m[2]);
            if ($val !== null && $val > 0) {
                return [
                    'amount' => $val,
                    'is_unit_price' => $isUnitPrice,
                    'remaining_text' => trim($m[1]),
                ];
            }
        }

        // Pattern 6: Số nguyên >= 10000 ở cuối câu
        if (preg_match('/^(.*?)\s+(\d{5,9}(?:\s*(?:đồng|vnđ|vnd|đ))?)$/iu', $moneyNorm, $m)) {
            $val = (float) preg_replace('/[^\d]/', '', $m[2]);
            if ($val > 0) {
                return [
                    'amount' => $val,
                    'is_unit_price' => $isUnitPrice,
                    'remaining_text' => trim($m[1]),
                ];
            }
        }

        return [
            'amount' => null,
            'is_unit_price' => false,
            'remaining_text' => $text,
        ];
    }

    public function parseVietnameseMoneyString(string $moneyStr): ?float
    {
        $s = mb_strtolower(trim($moneyStr), 'UTF-8');
        $s = trim((string) preg_replace('/\b(đồng|vnđ|vnd|đ|tiền)\b/iu', '', $s));
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));

        if ($s === '') {
            return null;
        }

        if (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $s)) {
            return (float) preg_replace('/[.,]/', '', $s);
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:triệu|tr|củ)(.*)$/iu', $s, $m)) {
            $millionsPart = (float) str_replace(',', '.', $m[1]);
            $total = $millionsPart * 1000000;
            $tail = trim($m[2]);

            if ($tail !== '') {
                $tail = trim((string) preg_replace('/^(?:không\s+trăm|lẻ|linh)\s+/iu', '', $tail));
                if (preg_match('/^rưỡi\b/iu', $tail)) {
                    $total += 500000;
                } elseif (preg_match('/^(\d+)\s*(?:trăm)\s*(rưỡi|\d+)?/iu', $tail, $mt)) {
                    $hundreds = (int) $mt[1];
                    $total += $hundreds * 100000;
                    if (!empty($mt[2])) {
                        if (mb_strtolower($mt[2], 'UTF-8') === 'rưỡi') {
                            $total += 50000;
                        } else {
                            $total += ((int) $mt[2]) * 10000;
                        }
                    }
                } elseif (preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:nghìn|ngàn|k)\b/iu', $tail, $mt)) {
                    $thousands = (float) str_replace(',', '.', $mt[1]);
                    $total += $thousands * 1000;
                } elseif (preg_match('/^(\d{1,3})$/', $tail, $mt)) {
                    $digits = $mt[1];
                    if (strlen($digits) === 1) {
                        $total += ((int) $digits) * 100000;
                    } elseif (strlen($digits) === 2) {
                        $total += ((int) $digits) * 10000;
                    } else {
                        $total += ((int) $digits) * 1000;
                    }
                }
            }

            return round($total, 0);
        }

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*trăm(.*)$/iu', $s, $m)) {
            $hundreds = (float) str_replace(',', '.', $m[1]);
            $total = $hundreds * 100000;
            $tail = trim($m[2]);

            if (preg_match('/^rưỡi\b/iu', $tail)) {
                $total += 50000;
            } elseif (preg_match('/^(\d+)\s*(?:nghìn|ngàn|k)?/iu', $tail, $mt)) {
                $sub = (int) $mt[1];
                if ($sub < 10) {
                    $total += $sub * 10000;
                } else {
                    $total += $sub * 1000;
                }
            }

            return round($total, 0);
        }

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:nghìn|ngàn|k)(\s*rưỡi)?/iu', $s, $m)) {
            $numStr = $m[1];
            if (preg_match('/^\d{1,3}\.\d{3}$/', $numStr)) {
                $val = (float) str_replace('.', '', $numStr);
                return $val >= 1000 ? $val : $val * 1000;
            }
            $val = ((float) str_replace(',', '.', $numStr)) * 1000;
            if (!empty($m[2])) {
                $val += 500;
            }
            return round($val, 0);
        }

        $onlyDigits = preg_replace('/[^\d]/', '', $s);
        if ($onlyDigits !== '' && strlen($onlyDigits) >= 4) {
            return (float) $onlyDigits;
        }

        return null;
    }

    /**
     * BỘ CHUYỂN ĐỔI SỐ ĐẾM TIẾNG VIỆT ĐẦY ĐỦ:
     * Chuyển mọi cụm số đếm tiếng Việt dạng chữ (VD: "năm trăm hai mươi", "bốn trăm ba mươi lăm",
     * "một trăm linh năm", "hai trăm", "năm mươi") thành con số chính xác (520, 435, 105, 200, 50).
     * Lưu ý: Bảo vệ tên thương hiệu "Bia 333" (ba ba ba).
     */
    public function normalizeVietnameseNumberWordsForMoney(string $text): string
    {
        $digitMap = [
            'không' => 0, ' một' => 1, 'một' => 1, 'mốt' => 1,
            'hai' => 2, 'ba' => 3, 'bốn' => 4, 'tư' => 4,
            'năm' => 5, 'lăm' => 5, 'nhăm' => 5,
            'sáu' => 6, 'bảy' => 7, 'bẩy' => 7, 'tám' => 8, 'chín' => 9,
        ];

        $result = $text;

        // 1. Cụm hàng trăm đầy đủ: "<Chữ số> trăm <Chữ số> mươi <Chữ số>" (VD: "năm trăm hai mươi lăm" -> 525, "năm trăm hai mươi" -> 520)
        $wPat = 'một|hai|ba|bốn|tư|năm|sáu|bảy|bẩy|tám|chín|\d';
        $uPat = 'một|mốt|hai|ba|bốn|tư|năm|lăm|nhăm|sáu|bảy|bẩy|tám|chín|\d';

        $result = preg_replace_callback(
            '/(?<=^|\s)(' . $wPat . ')\s+trăm\s+(?:(' . $wPat . ')\s+mươi(?:\s+(' . $uPat . '))?|mười(?:\s+(' . $uPat . '))?|(?:lẻ|linh)\s+(' . $uPat . '))(?=\s|$)/iu',
            function ($m) use ($digitMap) {
                $h = is_numeric($m[1]) ? (int) $m[1] : ($digitMap[mb_strtolower($m[1], 'UTF-8')] ?? 0);
                if (!empty($m[2])) {
                    $t = is_numeric($m[2]) ? (int) $m[2] : ($digitMap[mb_strtolower($m[2], 'UTF-8')] ?? 0);
                    $u = !empty($m[3]) ? (is_numeric($m[3]) ? (int) $m[3] : ($digitMap[mb_strtolower($m[3], 'UTF-8')] ?? 0)) : 0;
                    return (string) ($h * 100 + $t * 10 + $u);
                }
                if (isset($m[4]) && $m[4] !== '') {
                    $u = is_numeric($m[4]) ? (int) $m[4] : ($digitMap[mb_strtolower($m[4], 'UTF-8')] ?? 0);
                    return (string) ($h * 100 + 10 + $u);
                }
                if (!empty($m[5])) {
                    $u = is_numeric($m[5]) ? (int) $m[5] : ($digitMap[mb_strtolower($m[5], 'UTF-8')] ?? 0);
                    return (string) ($h * 100 + $u);
                }
                return (string) ($h * 100 + 10);
            },
            (string) $result
        );

        // 2. Cụm "<Chữ số> trăm rưỡi" -> X50 (khi đứng trước nghìn/ngàn) hoặc giữ nguyên cấu trúc trăm rưỡi
        $result = preg_replace_callback(
            '/(?<=^|\s)(' . $wPat . ')\s+trăm\s+rưỡi(?=\s+(?:nghìn|ngàn|k)\b)/iu',
            function ($m) use ($digitMap) {
                $h = is_numeric($m[1]) ? (int) $m[1] : ($digitMap[mb_strtolower($m[1], 'UTF-8')] ?? 0);
                return (string) ($h * 100 + 50);
            },
            (string) $result
        );

        // 3. Cụm "<Chữ số> trăm" (VD: "hai trăm ngàn" -> "200 ngàn", "chín trăm nghìn" -> "900 nghìn")
        $result = preg_replace_callback(
            '/(?<=^|\s)(' . $wPat . ')\s+trăm(?=\s+(?:nghìn|ngàn|k|đồng|vnđ|vnd)\b)/iu',
            function ($m) use ($digitMap) {
                $h = is_numeric($m[1]) ? (int) $m[1] : ($digitMap[mb_strtolower($m[1], 'UTF-8')] ?? 0);
                return (string) ($h * 100);
            },
            (string) $result
        );

        // 4. Cụm hàng chục: "<Chữ số> mươi <Chữ số>" hoặc "mười <Chữ số>" (VD: "năm mươi nghìn" -> "50 nghìn", "hai mươi lăm nghìn" -> "25 nghìn")
        $result = preg_replace_callback(
            '/(?<=^|\s)(?:(' . $wPat . ')\s+mươi(?:\s+(' . $uPat . '))?|mười(?:\s+(' . $uPat . '))?)(?=\s|$)/iu',
            function ($m) use ($digitMap) {
                if (!empty($m[1])) {
                    $t = is_numeric($m[1]) ? (int) $m[1] : ($digitMap[mb_strtolower($m[1], 'UTF-8')] ?? 0);
                    $u = !empty($m[2]) ? (is_numeric($m[2]) ? (int) $m[2] : ($digitMap[mb_strtolower($m[2], 'UTF-8')] ?? 0)) : 0;
                    return (string) ($t * 10 + $u);
                }
                $u = !empty($m[3]) ? (is_numeric($m[3]) ? (int) $m[3] : ($digitMap[mb_strtolower($m[3], 'UTF-8')] ?? 0)) : 0;
                return (string) (10 + $u);
            },
            (string) $result
        );

        // 5. Bỏ cụm "không trăm" hoặc "lẻ/linh" giữa "triệu" và số nghìn
        $result = preg_replace('/(triệu|tr)\s+(?:không\s+trăm|lẻ|linh)\s+/iu', '$1 ', (string) $result);

        // 6. Chuyển số đơn đứng trước đơn vị tiền hoặc đơn vị đo lường
        $singleDigits = [
            'chín' => '9', 'tám' => '8', 'bảy' => '7', 'bẩy' => '7',
            'sáu' => '6', 'năm' => '5', 'bốn' => '4', 'tư' => '4',
            'ba' => '3', 'hai' => '2', 'một' => '1',
        ];
        $unitsFollowing = 'triệu|tr|củ|trăm|nghìn|ngàn|k|thùng|két|lốc|lon|chai|bình|kg|ký|kí|lạng|bó|mớ|túi|bịch|gói|hộp|khay|vỉ|quả|trái|cây|cục|bao|can|lít|xô|con|ngày|ca|công|khoản';

        foreach ($singleDigits as $word => $digit) {
            $result = preg_replace(
                '/(?<=^|\s)' . preg_quote($word, '/') . '(?=\s+(?:' . $unitsFollowing . ')\b)/iu',
                $digit,
                (string) $result
            );
        }

        // Gộp trường hợp "<Chữ số hàng trăm> <Chữ số hàng chục>" (nếu người dùng nói "500 20 nghìn") -> "520 nghìn"
        $result = preg_replace_callback(
            '/\b([1-9]00)\s+([1-9]\d)\s*(?=(?:nghìn|ngàn|k)\b)/iu',
            fn($m) => (string) ((int) $m[1] + (int) $m[2]) . ' ',
            (string) $result
        );

        return (string) $result;
    }

    protected function extractQuantityAndUnit(string $itemPart): array
    {
        $text = trim($this->normalizeVietnameseNumberWordsForMoney($itemPart));
        if ($text === '') {
            return [1.0, 'khoản', ''];
        }

        $unitsPattern = 'thùng|thung|két|ket|lốc|loc|lon|chai|bình|binh|vỏ|vo|kg|ký|kí|ki|kilogram|lạng|lang|gram|g|yến|yen|tạ|ta|bó|bo|mớ|mo|túi|tui|bịch|bich|gói|goi|hộp|hop|khay|vỉ|vi|quả|qua|trái|trai|cây|cay|cục|cuc|viên|vien|bao|can|lít|lit|xô|xo|con|phần|phan|suất|suat|ngày|ngay|ca|công|cong|tháng|thang|lần|lan|chuyến|chuyen|cuộn|cuon|xấp|xap|cái|cai|chiếc|chiec|bộ|bo|khoản|khoan';

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s+(' . $unitsPattern . ')\s+rưỡi\s+(.+)$/iu', $text, $m)) {
            $qty = ((float) str_replace(',', '.', $m[1])) + 0.5;
            $unit = $this->standardizeUnitName($m[2]);
            return [$qty, $unit, trim($m[3])];
        }

        if (preg_match('/^nửa\s+(' . $unitsPattern . ')\s+(.+)$/iu', $text, $m)) {
            $unit = $this->standardizeUnitName($m[1]);
            return [0.5, $unit, trim($m[2])];
        }

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(' . $unitsPattern . ')\b\s*(.+)$/iu', $text, $m)) {
            $qty = (float) str_replace(',', '.', $m[1]);
            $unit = $this->standardizeUnitName($m[2]);
            return [$qty, $unit, trim($m[3])];
        }

        if (preg_match('/^(.+?)\s+(\d+(?:[.,]\d+)?)\s*(' . $unitsPattern . ')$/iu', $text, $m)) {
            $qty = (float) str_replace(',', '.', $m[2]);
            $unit = $this->standardizeUnitName($m[3]);
            return [$qty, $unit, trim($m[1])];
        }

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s+(.+)$/iu', $text, $m)) {
            // Không tách số nếu là "333" hoặc "1664"
            if (!in_array($m[1], ['333', '1664', '7'], true)) {
                $qty = (float) str_replace(',', '.', $m[1]);
                return [$qty, 'khoản', trim($m[2])];
            }
        }

        return [1.0, 'khoản', $text];
    }

    public function standardizeUnitName(string $rawUnit): string
    {
        $u = mb_strtolower(trim($rawUnit), 'UTF-8');
        return match ($u) {
            'ký', 'kí', 'ki', 'kilogram', 'kg' => 'kg',
            'g', 'gram' => 'gram',
            'thung', 'thùng' => 'thùng',
            'ket', 'két' => 'két',
            'loc', 'lốc' => 'lốc',
            'binh', 'bình' => 'bình',
            'lit', 'lít' => 'lít',
            'bo', 'bó' => 'bó',
            'mo', 'mớ' => 'mớ',
            'tui', 'túi' => 'túi',
            'bich', 'bịch' => 'bịch',
            'goi', 'gói' => 'gói',
            'hop', 'hộp' => 'hộp',
            'qua', 'quả' => 'quả',
            'trai', 'trái' => 'trái',
            'cay', 'cây' => 'cây',
            'cuc', 'cục' => 'cục',
            'ngay', 'ngày' => 'ngày',
            'cong', 'công' => 'công',
            'lan', 'lần' => 'lần',
            'khoan', 'khoản' => 'khoản',
            default => $u,
        };
    }

    /**
     * Lưu hàng loạt hoặc 1 khoản chi phí (Batch Store) với cơ chế chống trùng lặp Offline UUID,
     * tự động học mặt hàng chuẩn hóa (Self-Learning) và ghi Audit Log.
     */
    public function storeExpensesBatch(array $items, ?object $staffUser = null, ?string $ipAddress = null): array
    {
        $this->ensureExpenseSchema();

        $userId = $staffUser ? (int) ($staffUser->user_id ?? 1) : 1;
        $userName = $staffUser ? (string) ($staffUser->name ?? 'Quản lý Bamboo') : 'Quản lý Bamboo';

        $savedRecords = [];
        $deduplicatedRecords = [];

        DB::transaction(function () use ($items, $userId, $userName, $ipAddress, &$savedRecords, &$deduplicatedRecords) {
            foreach ($items as $row) {
                $clientUuid = isset($row['client_expense_uuid']) ? trim((string) $row['client_expense_uuid']) : '';

                if ($clientUuid !== '') {
                    $existing = DB::table('bamboo_expenses')
                        ->where('client_expense_uuid', $clientUuid)
                        ->where('is_deleted', 0)
                        ->first();
                    if ($existing) {
                        $deduplicatedRecords[] = $existing;
                        continue;
                    }
                }

                $rawItemName = trim((string) ($row['raw_item_name'] ?? $row['item_name'] ?? ''));
                $itemName = trim((string) ($row['item_name'] ?? $rawItemName));
                if ($itemName === '') {
                    continue;
                }

                $qty = max(0.001, (float) ($row['quantity'] ?? 1));
                $unit = $this->standardizeUnitName((string) ($row['unit'] ?? 'khoản'));
                $totalAmount = max(0, (float) ($row['total_amount'] ?? 0));
                $unitPrice = isset($row['unit_price']) && (float) $row['unit_price'] > 0
                    ? (float) $row['unit_price']
                    : ($qty > 0 ? round($totalAmount / $qty, 2) : $totalAmount);

                if ($totalAmount <= 0 && $unitPrice > 0) {
                    $totalAmount = round($unitPrice * $qty, 0);
                }

                if ($totalAmount <= 0) {
                    throw new \InvalidArgumentException("Khoản chi '{$itemName}' chưa có số tiền hợp lệ. Vui lòng nhập số tiền trước khi lưu!");
                }

                $expenseDate = !empty($row['expense_date'])
                    ? date('Y-m-d', strtotime((string) $row['expense_date']))
                    : now()->timezone('Asia/Ho_Chi_Minh')->toDateString();

                $expenseTime = !empty($row['expense_time'])
                    ? substr(trim((string) $row['expense_time']), 0, 8)
                    : now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s');

                $categoryId = (int) ($row['category_id'] ?? 0);

                $canonicalItem = $this->learnOrResolveCanonicalItem(
                    itemName: $itemName,
                    rawItemName: $rawItemName,
                    categoryId: $categoryId,
                    unit: $unit,
                    unitPrice: $unitPrice,
                    explicitCanonicalId: !empty($row['canonical_item_id']) ? (int) $row['canonical_item_id'] : null
                );

                $finalCategoryId = $categoryId > 0 ? $categoryId : (int) $canonicalItem->default_category_id;
                $expenseCode = $this->generateExpenseCode($expenseDate);

                $insertData = [
                    'expense_code' => $expenseCode,
                    'client_expense_uuid' => $clientUuid !== '' ? $clientUuid : ('EXP-UUID-' . Str::uuid()->toString()),
                    'expense_date' => $expenseDate,
                    'expense_time' => $expenseTime,
                    'category_id' => $finalCategoryId,
                    'canonical_item_id' => (int) $canonicalItem->id,
                    'raw_item_name' => $rawItemName ?: $itemName,
                    'item_name' => $itemName,
                    'quantity' => $qty,
                    'unit' => $unit,
                    'unit_price' => $unitPrice,
                    'total_amount' => $totalAmount,
                    'vendor_name' => trim((string) ($row['vendor_name'] ?? '')) ?: null,
                    'payment_method' => in_array($row['payment_method'] ?? 'cash', ['cash', 'bank_transfer', 'card', 'debt'], true)
                        ? ($row['payment_method'] ?? 'cash')
                        : 'cash',
                    'input_source' => in_array($row['input_source'] ?? 'voice', ['voice', 'keyboard'], true)
                        ? ($row['input_source'] ?? 'voice')
                        : 'voice',
                    'raw_transcript' => trim((string) ($row['raw_transcript'] ?? '')) ?: null,
                    'confidence_status' => 'verified',
                    'receipt_image_url' => trim((string) ($row['receipt_image_url'] ?? '')) ?: null,
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                    'created_by_user_id' => $userId,
                    'created_by_name' => $userName,
                    'updated_by_user_id' => $userId,
                    'updated_by_name' => $userName,
                    'is_deleted' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $newId = DB::table('bamboo_expenses')->insertGetId($insertData);
                $savedRow = DB::table('bamboo_expenses')->where('id', $newId)->first();
                $savedRecords[] = $savedRow;

                DB::table('bamboo_expense_logs')->insert([
                    'expense_id' => $newId,
                    'action' => 'created',
                    'old_values_json' => null,
                    'new_values_json' => json_encode($insertData, JSON_UNESCAPED_UNICODE),
                    'reason' => 'Tạo mới từ ' . ($insertData['input_source'] === 'voice' ? 'Giọng nói' : 'Bàn phím'),
                    'performed_by_user_id' => $userId,
                    'performed_by_name' => $userName,
                    'ip_address' => $ipAddress,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return [
            'ok' => true,
            'saved_count' => count($savedRecords),
            'deduplicated_count' => count($deduplicatedRecords),
            'saved_records' => $savedRecords,
            'deduplicated_records' => $deduplicatedRecords,
        ];
    }

    public function learnOrResolveCanonicalItem(
        string $itemName,
        string $rawItemName,
        int $categoryId,
        string $unit,
        float $unitPrice,
        ?int $explicitCanonicalId = null
    ): object {
        $brandToken = $this->detectBrandToken($itemName) ?: $this->detectBrandToken($rawItemName);
        $resolved = $this->resolveItemAndCategory($itemName, $unit, true, $unitPrice);

        $targetItem = null;
        if ($explicitCanonicalId !== null && $explicitCanonicalId > 0) {
            $candidate = DB::table('bamboo_expense_items')->where('id', $explicitCanonicalId)->first();
            if ($candidate && (empty($candidate->brand_token) || $candidate->brand_token === $brandToken)) {
                $targetItem = $candidate;
            }
        }

        if (!$targetItem && !empty($resolved['canonical_item_id'])) {
            $targetItem = DB::table('bamboo_expense_items')->where('id', $resolved['canonical_item_id'])->first();
        }

        $finalCategoryId = $categoryId > 0 ? $categoryId : (int) $resolved['category_id'];

        if ($targetItem) {
            $aliases = !empty($targetItem->aliases_json) ? (json_decode((string) $targetItem->aliases_json, true) ?: []) : [];
            foreach ([$itemName, $rawItemName] as $nameVariant) {
                $cleanVar = mb_strtolower(trim($nameVariant), 'UTF-8');
                if ($cleanVar !== '' && !in_array($cleanVar, $aliases, true)) {
                    $aliases[] = $cleanVar;
                }
            }

            $oldCount = max(1, (int) $targetItem->usage_count);
            $oldAvg = (float) $targetItem->avg_unit_price;
            $newAvg = $oldAvg > 0
                ? round((($oldAvg * $oldCount) + $unitPrice) / ($oldCount + 1), 2)
                : $unitPrice;

            $upd = [
                'default_category_id' => $finalCategoryId,
                'aliases_json' => json_encode(array_values($aliases), JSON_UNESCAPED_UNICODE),
                'last_unit_price' => $unitPrice,
                'avg_unit_price' => $newAvg,
                'usage_count' => $oldCount + 1,
                'updated_at' => now(),
            ];
            if ($unit !== 'khoản' && $targetItem->default_unit === 'khoản') {
                $upd['default_unit'] = $unit;
            }

            DB::table('bamboo_expense_items')->where('id', $targetItem->id)->update($upd);
            return DB::table('bamboo_expense_items')->where('id', $targetItem->id)->first();
        }

        $canonicalName = $resolved['canonical_name'] ?: $itemName;
        $normKey = $this->makeNormalizedKey($canonicalName) ?: ('item_' . strtolower(Str::random(8)));

        $existingByKey = DB::table('bamboo_expense_items')->where('normalized_key', $normKey)->first();
        if ($existingByKey) {
            return $existingByKey;
        }

        $aliases = array_values(array_unique(array_filter([
            mb_strtolower(trim($canonicalName), 'UTF-8'),
            mb_strtolower(trim($itemName), 'UTF-8'),
            mb_strtolower(trim($rawItemName), 'UTF-8'),
        ])));

        $newItemId = DB::table('bamboo_expense_items')->insertGetId([
            'canonical_name' => $canonicalName,
            'normalized_key' => $normKey,
            'default_category_id' => $finalCategoryId,
            'default_unit' => $unit ?: 'khoản',
            'brand_token' => $brandToken,
            'aliases_json' => json_encode($aliases, JSON_UNESCAPED_UNICODE),
            'last_unit_price' => $unitPrice,
            'avg_unit_price' => $unitPrice,
            'usage_count' => 1,
            'is_verified' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('bamboo_expense_items')->where('id', $newItemId)->first();
    }

    public function updateExpense(int $expenseId, array $data, ?object $staffUser = null, ?string $ipAddress = null): array
    {
        $this->ensureExpenseSchema();

        $existing = DB::table('bamboo_expenses')->where('id', $expenseId)->first();
        if (!$existing || $existing->is_deleted) {
            return ['ok' => false, 'message' => 'Không tìm thấy khoản chi phí cần chỉnh sửa!'];
        }

        $userId = $staffUser ? (int) ($staffUser->user_id ?? 1) : 1;
        $userName = $staffUser ? (string) ($staffUser->name ?? 'Quản lý Bamboo') : 'Quản lý Bamboo';

        $itemName = trim((string) ($data['item_name'] ?? $existing->item_name));
        $qty = max(0.001, (float) ($data['quantity'] ?? $existing->quantity));
        $unit = $this->standardizeUnitName((string) ($data['unit'] ?? $existing->unit));
        $totalAmount = isset($data['total_amount']) ? max(0, (float) $data['total_amount']) : (float) $existing->total_amount;
        $unitPrice = isset($data['unit_price']) && (float) $data['unit_price'] > 0
            ? (float) $data['unit_price']
            : ($qty > 0 ? round($totalAmount / $qty, 2) : $totalAmount);

        $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : (int) $existing->category_id;
        $expenseDate = !empty($data['expense_date']) ? date('Y-m-d', strtotime((string) $data['expense_date'])) : $existing->expense_date;

        $canonicalItem = $this->learnOrResolveCanonicalItem(
            itemName: $itemName,
            rawItemName: $itemName,
            categoryId: $categoryId,
            unit: $unit,
            unitPrice: $unitPrice
        );

        $updatePayload = [
            'expense_date' => $expenseDate,
            'category_id' => $categoryId > 0 ? $categoryId : (int) $canonicalItem->default_category_id,
            'canonical_item_id' => (int) $canonicalItem->id,
            'item_name' => $itemName,
            'quantity' => $qty,
            'unit' => $unit,
            'unit_price' => $unitPrice,
            'total_amount' => $totalAmount,
            'vendor_name' => array_key_exists('vendor_name', $data) ? (trim((string) $data['vendor_name']) ?: null) : $existing->vendor_name,
            'payment_method' => $data['payment_method'] ?? $existing->payment_method,
            'notes' => array_key_exists('notes', $data) ? (trim((string) $data['notes']) ?: null) : $existing->notes,
            'receipt_image_url' => array_key_exists('receipt_image_url', $data) ? (trim((string) $data['receipt_image_url']) ?: null) : $existing->receipt_image_url,
            'updated_by_user_id' => $userId,
            'updated_by_name' => $userName,
            'updated_at' => now(),
        ];

        DB::transaction(function () use ($expenseId, $existing, $updatePayload, $data, $userId, $userName, $ipAddress) {
            DB::table('bamboo_expenses')->where('id', $expenseId)->update($updatePayload);

            DB::table('bamboo_expense_logs')->insert([
                'expense_id' => $expenseId,
                'action' => 'updated',
                'old_values_json' => json_encode($existing, JSON_UNESCAPED_UNICODE),
                'new_values_json' => json_encode($updatePayload, JSON_UNESCAPED_UNICODE),
                'reason' => trim((string) ($data['reason'] ?? 'Chỉnh sửa thông tin khoản chi')),
                'performed_by_user_id' => $userId,
                'performed_by_name' => $userName,
                'ip_address' => $ipAddress,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return [
            'ok' => true,
            'message' => "Đã cập nhật khoản chi '{$itemName}' thành công và lưu lịch sử thay đổi!",
            'expense' => DB::table('bamboo_expenses')->where('id', $expenseId)->first(),
        ];
    }

    public function deleteExpense(int $expenseId, string $reason = '', ?object $staffUser = null, ?string $ipAddress = null): array
    {
        $this->ensureExpenseSchema();

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            return ['ok' => false, 'status' => 422, 'message' => 'Vui lòng nhập lý do xoá phiếu chi!'];
        }

        $existing = DB::table('bamboo_expenses')->where('id', $expenseId)->first();
        if (!$existing || $existing->is_deleted) {
            return ['ok' => false, 'status' => 422, 'message' => 'Khoản chi không tồn tại hoặc đã bị xóa trước đó!'];
        }

        $userId = $staffUser ? (int) ($staffUser->user_id ?? 1) : 1;
        $userName = $staffUser ? (string) ($staffUser->name ?? 'Quản lý Bamboo') : 'Quản lý Bamboo';

        DB::transaction(function () use ($expenseId, $existing, $cleanReason, $userId, $userName, $ipAddress) {
            DB::table('bamboo_expenses')->where('id', $expenseId)->update([
                'is_deleted' => true,
                'deleted_at' => now(),
                'updated_by_user_id' => $userId,
                'updated_by_name' => $userName,
                'updated_at' => now(),
            ]);

            DB::table('bamboo_expense_logs')->insert([
                'expense_id' => $expenseId,
                'action' => 'deleted',
                'old_values_json' => json_encode($existing, JSON_UNESCAPED_UNICODE),
                'new_values_json' => json_encode(['is_deleted' => true, 'deleted_at' => now()->toDateTimeString()], JSON_UNESCAPED_UNICODE),
                'reason' => $cleanReason,
                'performed_by_user_id' => $userId,
                'performed_by_name' => $userName,
                'ip_address' => $ipAddress,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return [
            'ok' => true,
            'message' => "Đã xóa khoản chi #{$existing->expense_code} ({$existing->item_name}) và lưu vào lịch sử kiểm tra!",
        ];
    }

    public function handleCategoryAction(string $action, array $payload, ?object $staffUser = null): array
    {
        $this->ensureExpenseSchema();

        $userId = $staffUser ? (int) ($staffUser->user_id ?? 1) : 1;
        $userName = $staffUser ? (string) ($staffUser->name ?? 'Quản lý Bamboo') : 'Quản lý Bamboo';

        if ($action === 'save') {
            $id = (int) ($payload['id'] ?? 0);
            $name = trim((string) ($payload['name'] ?? ''));
            if ($name === '') {
                return ['ok' => false, 'message' => 'Vui lòng nhập tên danh mục chi phí!'];
            }

            $icon = trim((string) ($payload['icon'] ?? 'fa-receipt')) ?: 'fa-receipt';
            $color = trim((string) ($payload['color'] ?? '#2D6A3E')) ?: '#2D6A3E';
            $keywordsHint = trim((string) ($payload['keywords_hint'] ?? ''));
            $sortOrder = (int) ($payload['sort_order'] ?? 20);

            if ($id > 0) {
                DB::table('bamboo_expense_categories')->where('id', $id)->update([
                    'name' => $name,
                    'icon' => $icon,
                    'color' => $color,
                    'keywords_hint' => $keywordsHint,
                    'sort_order' => $sortOrder,
                    'is_active' => isset($payload['is_active']) ? (bool) $payload['is_active'] : true,
                    'updated_at' => now(),
                ]);
                return [
                    'ok' => true,
                    'message' => "Đã cập nhật danh mục '{$name}' thành công!",
                    'categories' => $this->getActiveCategories(),
                ];
            }

            $code = $this->makeNormalizedKey($name) ?: ('cat_' . strtolower(Str::random(6)));
            if (DB::table('bamboo_expense_categories')->where('code', $code)->exists()) {
                $code .= '_' . rand(10, 99);
            }

            $newId = DB::table('bamboo_expense_categories')->insertGetId([
                'code' => $code,
                'name' => $name,
                'icon' => $icon,
                'color' => $color,
                'keywords_hint' => $keywordsHint,
                'sort_order' => $sortOrder,
                'is_system' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'ok' => true,
                'id' => $newId,
                'message' => "Đã thêm danh mục chi phí '{$name}' thành công!",
                'categories' => $this->getActiveCategories(),
            ];
        }

        if ($action === 'merge') {
            $sourceCatId = (int) ($payload['source_category_id'] ?? 0);
            $targetCatId = (int) ($payload['target_category_id'] ?? 0);
            if ($sourceCatId <= 0 || $targetCatId <= 0 || $sourceCatId === $targetCatId) {
                return ['ok' => false, 'message' => 'Vui lòng chọn 2 danh mục khác nhau để gộp!'];
            }

            $sourceCat = DB::table('bamboo_expense_categories')->where('id', $sourceCatId)->first();
            $targetCat = DB::table('bamboo_expense_categories')->where('id', $targetCatId)->first();
            if (!$sourceCat || !$targetCat) {
                return ['ok' => false, 'message' => 'Danh mục không tồn tại!'];
            }

            DB::transaction(function () use ($sourceCat, $targetCat, $userId, $userName) {
                DB::table('bamboo_expenses')
                    ->where('category_id', $sourceCat->id)
                    ->update(['category_id' => $targetCat->id, 'updated_at' => now()]);

                DB::table('bamboo_expense_items')
                    ->where('default_category_id', $sourceCat->id)
                    ->update(['default_category_id' => $targetCat->id, 'updated_at' => now()]);

                $mergedKeywords = trim($targetCat->keywords_hint . ($sourceCat->keywords_hint ? ', ' . $sourceCat->keywords_hint : ''), ', ');
                DB::table('bamboo_expense_categories')->where('id', $targetCat->id)->update([
                    'keywords_hint' => $mergedKeywords,
                    'updated_at' => now(),
                ]);

                DB::table('bamboo_expense_categories')->where('id', $sourceCat->id)->update([
                    'is_active' => false,
                    'merged_into_id' => $targetCat->id,
                    'updated_at' => now(),
                ]);

                DB::table('bamboo_expense_logs')->insert([
                    'expense_id' => null,
                    'action' => 'category_merged',
                    'old_values_json' => json_encode(['source_category' => $sourceCat->name, 'id' => $sourceCat->id], JSON_UNESCAPED_UNICODE),
                    'new_values_json' => json_encode(['target_category' => $targetCat->name, 'id' => $targetCat->id], JSON_UNESCAPED_UNICODE),
                    'reason' => "Gộp danh mục '{$sourceCat->name}' vào '{$targetCat->name}'",
                    'performed_by_user_id' => $userId,
                    'performed_by_name' => $userName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return [
                'ok' => true,
                'message' => "Đã gộp danh mục '{$sourceCat->name}' vào '{$targetCat->name}' thành công!",
                'categories' => $this->getActiveCategories(),
            ];
        }

        return ['ok' => false, 'message' => 'Thao tác danh mục không hợp lệ!'];
    }

    public function handleCanonicalItemAction(string $action, array $payload, ?object $staffUser = null): array
    {
        $this->ensureExpenseSchema();

        $userId = $staffUser ? (int) ($staffUser->user_id ?? 1) : 1;
        $userName = $staffUser ? (string) ($staffUser->name ?? 'Quản lý Bamboo') : 'Quản lý Bamboo';

        if ($action === 'save') {
            $id = (int) ($payload['id'] ?? 0);
            $canonicalName = trim((string) ($payload['canonical_name'] ?? ''));
            if ($canonicalName === '') {
                return ['ok' => false, 'message' => 'Vui lòng nhập tên mặt hàng chuẩn hóa!'];
            }

            $defaultCategoryId = (int) ($payload['default_category_id'] ?? 12);
            $defaultUnit = $this->standardizeUnitName((string) ($payload['default_unit'] ?? 'khoản'));
            $aliasesRaw = $payload['aliases'] ?? '';
            $aliases = is_array($aliasesRaw)
                ? $aliasesRaw
                : array_values(array_filter(array_map('trim', explode(',', (string) $aliasesRaw))));

            $brandToken = $this->detectBrandToken($canonicalName);

            if ($id > 0) {
                DB::table('bamboo_expense_items')->where('id', $id)->update([
                    'canonical_name' => $canonicalName,
                    'default_category_id' => $defaultCategoryId,
                    'default_unit' => $defaultUnit,
                    'brand_token' => $brandToken,
                    'aliases_json' => json_encode($aliases, JSON_UNESCAPED_UNICODE),
                    'is_verified' => true,
                    'updated_at' => now(),
                ]);

                if (!empty($payload['sync_existing_expenses'])) {
                    DB::table('bamboo_expenses')
                        ->where('canonical_item_id', $id)
                        ->update(['category_id' => $defaultCategoryId, 'updated_at' => now()]);
                }

                return [
                    'ok' => true,
                    'message' => "Đã cập nhật mặt hàng chuẩn hóa '{$canonicalName}'!",
                    'items' => $this->getCanonicalItemsList(),
                ];
            }

            $normKey = $this->makeNormalizedKey($canonicalName);
            if (DB::table('bamboo_expense_items')->where('normalized_key', $normKey)->exists()) {
                return ['ok' => false, 'message' => "Mặt hàng '{$canonicalName}' đã tồn tại trong danh mục chuẩn hóa!"];
            }

            $newId = DB::table('bamboo_expense_items')->insertGetId([
                'canonical_name' => $canonicalName,
                'normalized_key' => $normKey,
                'default_category_id' => $defaultCategoryId,
                'default_unit' => $defaultUnit,
                'brand_token' => $brandToken,
                'aliases_json' => json_encode($aliases, JSON_UNESCAPED_UNICODE),
                'usage_count' => 1,
                'is_verified' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'ok' => true,
                'id' => $newId,
                'message' => "Đã thêm mặt hàng chuẩn hóa '{$canonicalName}'!",
                'items' => $this->getCanonicalItemsList(),
            ];
        }

        if ($action === 'merge') {
            $sourceItemId = (int) ($payload['source_item_id'] ?? 0);
            $targetItemId = (int) ($payload['target_item_id'] ?? 0);
            $forceConfirm = !empty($payload['force_confirm']);

            if ($sourceItemId <= 0 || $targetItemId <= 0 || $sourceItemId === $targetItemId) {
                return ['ok' => false, 'message' => 'Vui lòng chọn 2 mặt hàng khác nhau để gộp!'];
            }

            $sourceItem = DB::table('bamboo_expense_items')->where('id', $sourceItemId)->first();
            $targetItem = DB::table('bamboo_expense_items')->where('id', $targetItemId)->first();

            if (!$sourceItem || !$targetItem) {
                return ['ok' => false, 'message' => 'Không tìm thấy mặt hàng cần gộp!'];
            }

            if (
                !empty($sourceItem->brand_token) &&
                !empty($targetItem->brand_token) &&
                $sourceItem->brand_token !== $targetItem->brand_token &&
                !$forceConfirm
            ) {
                return [
                    'ok' => false,
                    'message' => "Cảnh báo: '{$sourceItem->canonical_name}' và '{$targetItem->canonical_name}' là hai sản phẩm/thương hiệu khác nhau, không nên gộp chung!",
                ];
            }

            DB::transaction(function () use ($sourceItem, $targetItem, $userId, $userName) {
                $targetAliases = !empty($targetItem->aliases_json) ? (json_decode((string) $targetItem->aliases_json, true) ?: []) : [];
                $sourceAliases = !empty($sourceItem->aliases_json) ? (json_decode((string) $sourceItem->aliases_json, true) ?: []) : [];
                $mergedAliases = array_values(array_unique(array_merge(
                    $targetAliases,
                    $sourceAliases,
                    [mb_strtolower($sourceItem->canonical_name, 'UTF-8')]
                )));

                DB::table('bamboo_expenses')
                    ->where('canonical_item_id', $sourceItem->id)
                    ->update([
                        'canonical_item_id' => $targetItem->id,
                        'updated_at' => now(),
                    ]);

                DB::table('bamboo_expense_items')->where('id', $targetItem->id)->update([
                    'aliases_json' => json_encode($mergedAliases, JSON_UNESCAPED_UNICODE),
                    'usage_count' => ((int) $targetItem->usage_count) + ((int) $sourceItem->usage_count),
                    'updated_at' => now(),
                ]);

                DB::table('bamboo_expense_items')->where('id', $sourceItem->id)->update([
                    'merged_into_item_id' => $targetItem->id,
                    'updated_at' => now(),
                ]);

                DB::table('bamboo_expense_logs')->insert([
                    'expense_id' => null,
                    'action' => 'item_merged',
                    'old_values_json' => json_encode(['source_item' => $sourceItem->canonical_name, 'id' => $sourceItem->id], JSON_UNESCAPED_UNICODE),
                    'new_values_json' => json_encode(['target_item' => $targetItem->canonical_name, 'id' => $targetItem->id], JSON_UNESCAPED_UNICODE),
                    'reason' => "Gộp mặt hàng '{$sourceItem->canonical_name}' vào '{$targetItem->canonical_name}'",
                    'performed_by_user_id' => $userId,
                    'performed_by_name' => $userName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return [
                'ok' => true,
                'message' => "Đã gộp mặt hàng '{$sourceItem->canonical_name}' vào '{$targetItem->canonical_name}' thành công!",
                'items' => $this->getCanonicalItemsList(),
            ];
        }

        return ['ok' => false, 'message' => 'Thao tác mặt hàng không hợp lệ!'];
    }

    public function getDailyReport(?string $date = null): array
    {
        $this->ensureExpenseSchema();

        $targetDate = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            ? $date
            : now()->timezone('Asia/Ho_Chi_Minh')->toDateString();

        $categories = DB::table('bamboo_expense_categories')->get()->keyBy('id');
        $canonicalItems = DB::table('bamboo_expense_items')->get()->keyBy('id');

        $rows = DB::table('bamboo_expenses')
            ->where('expense_date', $targetDate)
            ->where('is_deleted', 0)
            ->orderByDesc('expense_time')
            ->orderByDesc('id')
            ->get();

        $totalSpent = (float) $rows->sum('total_amount');
        $transactionsCount = $rows->count();

        $byCategory = $rows->groupBy('category_id')->map(function ($grp, $catId) use ($categories, $totalSpent) {
            $cat = $categories->get($catId);
            $catTotal = (float) $grp->sum('total_amount');
            return [
                'category_id' => (int) $catId,
                'category_name' => $cat ? $cat->name : 'Chi phí khác',
                'category_color' => $cat ? $cat->color : '#64748B',
                'category_icon' => $cat ? $cat->icon : 'fa-receipt',
                'transactions_count' => $grp->count(),
                'total_amount' => $catTotal,
                'total_amount_formatted' => number_format($catTotal, 0, ',', '.') . ' VNĐ',
                'share_percent' => $totalSpent > 0 ? round(($catTotal / $totalSpent) * 100, 1) : 0.0,
            ];
        })->sortByDesc('total_amount')->values()->all();

        $byItem = $rows->groupBy(fn($r) => $r->canonical_item_id ?: ('raw_' . $this->makeNormalizedKey($r->item_name)))
            ->map(function ($grp) use ($categories, $canonicalItems, $totalSpent) {
                $first = $grp->first();
                $canon = $first->canonical_item_id ? $canonicalItems->get($first->canonical_item_id) : null;
                $cat = $categories->get($first->category_id);
                $itemTotal = (float) $grp->sum('total_amount');
                $totalQty = (float) $grp->sum('quantity');
                $unit = $first->unit ?: 'khoản';

                return [
                    'canonical_item_id' => $first->canonical_item_id ? (int) $first->canonical_item_id : null,
                    'item_name' => $canon ? $canon->canonical_name : $first->item_name,
                    'category_name' => $cat ? $cat->name : 'Chi phí khác',
                    'category_color' => $cat ? $cat->color : '#64748B',
                    'purchase_count' => $grp->count(),
                    'total_quantity' => $totalQty,
                    'total_quantity_formatted' => ((floor($totalQty) == $totalQty) ? (int) $totalQty : round($totalQty, 2)) . ' ' . $unit,
                    'unit' => $unit,
                    'avg_unit_price' => $totalQty > 0 ? round($itemTotal / $totalQty, 0) : $itemTotal,
                    'total_amount' => $itemTotal,
                    'total_amount_formatted' => number_format($itemTotal, 0, ',', '.') . ' VNĐ',
                    'share_percent' => $totalSpent > 0 ? round(($itemTotal / $totalSpent) * 100, 1) : 0.0,
                ];
            })->sortByDesc('total_amount')->values()->all();

        $transactions = $rows->map(function ($r) use ($categories, $canonicalItems) {
            $cat = $categories->get($r->category_id);
            $canon = $r->canonical_item_id ? $canonicalItems->get($r->canonical_item_id) : null;
            $qty = (float) $r->quantity;
            return [
                'id' => (int) $r->id,
                'expense_code' => $r->expense_code,
                'expense_date' => $r->expense_date,
                'expense_date_display' => date('d/m/Y', strtotime((string) $r->expense_date)),
                'expense_time' => $r->expense_time ? substr((string) $r->expense_time, 0, 5) : '',
                'category_id' => (int) $r->category_id,
                'category_name' => $cat ? $cat->name : 'Chi phí khác',
                'category_color' => $cat ? $cat->color : '#64748B',
                'category_icon' => $cat ? $cat->icon : 'fa-receipt',
                'canonical_item_id' => $r->canonical_item_id ? (int) $r->canonical_item_id : null,
                'canonical_name' => $canon ? $canon->canonical_name : $r->item_name,
                'item_name' => $r->item_name,
                'raw_item_name' => $r->raw_item_name,
                'quantity' => $qty,
                'quantity_formatted' => (floor($qty) == $qty) ? (string) (int) $qty : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.'),
                'unit' => $r->unit,
                'unit_price' => (float) $r->unit_price,
                'unit_price_formatted' => number_format((float) $r->unit_price, 0, ',', '.') . ' ₫',
                'total_amount' => (float) $r->total_amount,
                'total_amount_formatted' => number_format((float) $r->total_amount, 0, ',', '.') . ' VNĐ',
                'vendor_name' => $r->vendor_name ?? '',
                'payment_method' => $r->payment_method,
                'payment_method_label' => $this->getPaymentMethodLabel((string) $r->payment_method),
                'input_source' => $r->input_source,
                'input_source_label' => $r->input_source === 'voice' ? '🎙️ Giọng nói' : '⌨️ Bàn phím',
                'raw_transcript' => $r->raw_transcript ?? '',
                'receipt_image_url' => $r->receipt_image_url ?? '',
                'notes' => $r->notes ?? '',
                'created_by_name' => $r->created_by_name ?? 'Quản lý',
                'created_at' => $r->created_at,
            ];
        })->values()->all();

        $majorExpenses = collect($transactions)->sortByDesc('total_amount')->take(5)->values()->all();

        $recentDays = DB::table('bamboo_expenses')
            ->selectRaw('expense_date, COUNT(*) as tx_count, SUM(total_amount) as day_total')
            ->where('is_deleted', 0)
            ->groupBy('expense_date')
            ->orderByDesc('expense_date')
            ->limit(14)
            ->get()
            ->map(fn($d) => [
                'date' => $d->expense_date,
                'date_display' => date('d/m/Y', strtotime((string) $d->expense_date)),
                'tx_count' => (int) $d->tx_count,
                'day_total' => (float) $d->day_total,
                'day_total_formatted' => number_format((float) $d->day_total, 0, ',', '.') . ' ₫',
            ])->values()->all();

        $monthStart = Carbon::parse($targetDate, 'Asia/Ho_Chi_Minh')->startOfMonth()->toDateString();
        $mtdSpent = (float) DB::table('bamboo_expenses')
            ->whereBetween('expense_date', [$monthStart, $targetDate])
            ->where('is_deleted', 0)
            ->sum('total_amount');
        $revenueReal = OwnerDashboardService::getRealClosedRevenueBetween($targetDate, $targetDate);

        return [
            'ok' => true,
            'date' => $targetDate,
            'date_display' => date('d/m/Y', strtotime($targetDate)),
            'summary' => [
                'total_spent' => $totalSpent,
                'total_spent_formatted' => number_format($totalSpent, 0, ',', '.') . ' VNĐ',
                'transactions_count' => $transactionsCount,
                'categories_count' => count($byCategory),
                'items_count' => count($byItem),
                'voice_count' => $rows->where('input_source', 'voice')->count(),
                'keyboard_count' => $rows->where('input_source', 'keyboard')->count(),
                'cash_total' => (float) $rows->where('payment_method', 'cash')->sum('total_amount'),
                'bank_total' => (float) $rows->where('payment_method', 'bank_transfer')->sum('total_amount'),
                'mtd_spent' => $mtdSpent,
                'mtd_month_num' => (int) date('n', strtotime($targetDate)),
                'revenue_real' => $revenueReal,
                'net_thu_chi' => $revenueReal - $totalSpent,
            ],
            'by_category' => $byCategory,
            'by_item' => $byItem,
            'major_expenses' => $majorExpenses,
            'transactions' => $transactions,
            'recent_days' => $recentDays,
        ];
    }

    public function getMonthlyReport(?string $month = null, ?string $startDate = null, ?string $endDate = null, ?string $preset = null): array
    {
        $this->ensureExpenseSchema();

        $now = now()->timezone('Asia/Ho_Chi_Minh');

        if ($preset === '7d' || $preset === 'last_7_days') {
            $periodStart = $now->copy()->subDays(6)->startOfDay();
            $periodEnd = $now->copy()->endOfDay();
            $monthKey = $now->format('Y-m');
            $periodLabel = '7 ngày (' . $periodStart->format('d/m') . '–' . $periodEnd->format('d/m') . ')';
            $prevStart = $periodStart->copy()->subDays(7)->startOfDay();
            $prevEnd = $periodStart->copy()->subDay()->endOfDay();
            $prevLabel = $prevStart->format('d/m') . '–' . $prevEnd->format('d/m');
        } elseif (!empty($startDate) && !empty($endDate)) {
            $periodStart = Carbon::parse($startDate, 'Asia/Ho_Chi_Minh')->startOfDay();
            $periodEnd = Carbon::parse($endDate, 'Asia/Ho_Chi_Minh')->endOfDay();
            $monthKey = $periodStart->format('Y-m');
            $periodLabel = 'Từ ' . $periodStart->format('d/m/Y') . ' đến ' . $periodEnd->format('d/m/Y');
            $daysDiff = max(1, (int) $periodStart->diffInDays($periodEnd) + 1);
            $prevStart = $periodStart->copy()->subDays($daysDiff);
            $prevEnd = $periodStart->copy()->subDay()->endOfDay();
            $prevLabel = $prevStart->format('d/m/Y') . ' – ' . $prevEnd->format('d/m/Y');
        } else {
            $monthKey = ($month && preg_match('/^\d{4}-\d{2}$/', $month)) ? $month : $now->format('Y-m');
            $periodStart = Carbon::createFromFormat('Y-m-d', $monthKey . '-01', 'Asia/Ho_Chi_Minh')->startOfMonth();
            $prevStart = $periodStart->copy()->subMonthNoOverflow()->startOfMonth();

            if ($monthKey === $now->format('Y-m')) {
                $dayCap = $now->day;
                $periodEnd = $now->copy()->endOfDay();
                $prevDayCap = min($dayCap, $prevStart->daysInMonth);
                $prevEnd = $prevStart->copy()->day($prevDayCap)->endOfDay();
                $periodLabel = 'Tháng ' . $periodStart->format('n') . ' (1–' . $dayCap . ')';
                $prevLabel = '1–' . $prevDayCap . '/' . $prevStart->format('n');
            } else {
                $periodEnd = $periodStart->copy()->endOfMonth();
                $prevEnd = $prevStart->copy()->endOfMonth();
                $periodLabel = 'Tháng ' . $periodStart->format('n/Y');
                $prevLabel = 'Tháng ' . $prevStart->format('n/Y');
            }
        }

        $categories = DB::table('bamboo_expense_categories')->get()->keyBy('id');
        $canonicalItems = DB::table('bamboo_expense_items')->get()->keyBy('id');
        $canonicalByNormKey = [];
        foreach ($canonicalItems as $ci) {
            if (!empty($ci->normalized_key)) {
                $canonicalByNormKey[$ci->normalized_key] = $ci;
            }
        }

        $currentRows = DB::table('bamboo_expenses')
            ->whereBetween('expense_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->where('is_deleted', 0)
            ->orderBy('expense_date', 'asc')
            ->orderBy('expense_time', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $prevRows = DB::table('bamboo_expenses')
            ->whereBetween('expense_date', [$prevStart->toDateString(), $prevEnd->toDateString()])
            ->where('is_deleted', 0)
            ->get();

        $totalSpent = (float) $currentRows->sum('total_amount');
        $prevTotalSpent = (float) $prevRows->sum('total_amount');
        $diffAmount = $totalSpent - $prevTotalSpent;
        $diffPercent = $prevTotalSpent > 0 ? round(($diffAmount / $prevTotalSpent) * 100, 1) : ($totalSpent > 0 ? 100.0 : 0.0);

        $revenueReal = OwnerDashboardService::getRealClosedRevenueBetween($periodStart->toDateString(), $periodEnd->toDateString());
        $netThuChi = $revenueReal - $totalSpent;

        $prevByCategoryMap = $prevRows->groupBy('category_id')->map(fn($g) => (float) $g->sum('total_amount'));

        $byCategory = $currentRows->groupBy('category_id')->map(function ($grp, $catId) use ($categories, $totalSpent, $prevByCategoryMap) {
            $cat = $categories->get($catId);
            $catTotal = (float) $grp->sum('total_amount');
            $prevCatTotal = (float) ($prevByCategoryMap->get($catId) ?? 0.0);
            $catDiff = $catTotal - $prevCatTotal;
            $catDiffPct = $prevCatTotal > 0 ? round(($catDiff / $prevCatTotal) * 100, 1) : ($catTotal > 0 ? 100.0 : 0.0);

            return [
                'category_id' => (int) $catId,
                'category_name' => $cat ? $cat->name : 'Chi phí khác',
                'category_color' => $cat ? $cat->color : '#64748B',
                'category_icon' => $cat ? $cat->icon : 'fa-receipt',
                'transactions_count' => $grp->count(),
                'total_amount' => $catTotal,
                'total_amount_formatted' => number_format($catTotal, 0, ',', '.') . ' VNĐ',
                'share_percent' => $totalSpent > 0 ? round(($catTotal / $totalSpent) * 100, 1) : 0.0,
                'prev_total_amount' => $prevCatTotal,
                'diff_amount' => $catDiff,
                'diff_percent' => $catDiffPct,
            ];
        })->sortByDesc('total_amount')->values()->all();

        $resolveGroupKey = function ($r) use ($canonicalByNormKey): string {
            if (!empty($r->canonical_item_id)) {
                return 'cid_' . (int) $r->canonical_item_id;
            }
            $norm = $this->makeNormalizedKey((string) ($r->item_name ?? ''));
            if ($norm !== '' && isset($canonicalByNormKey[$norm])) {
                return 'cid_' . (int) $canonicalByNormKey[$norm]->id;
            }
            return 'raw_' . $norm;
        };

        $prevByItemMap = $prevRows->groupBy($resolveGroupKey)
            ->map(fn($g) => [
                'total_amount' => (float) $g->sum('total_amount'),
                'total_qty' => (float) $g->sum('quantity'),
            ]);

        // Map historical latest price BEFORE period start (per group key + unit) to catch >5% jumps even on 1st entry in period
        $prePeriodLatest = [];
        $preRows = DB::table('bamboo_expenses')
            ->where('expense_date', '<', $periodStart->toDateString())
            ->where('is_deleted', 0)
            ->where('unit_price', '>', 0)
            ->orderByDesc('expense_date')
            ->orderByDesc('expense_time')
            ->orderByDesc('id')
            ->get(['canonical_item_id', 'item_name', 'unit', 'unit_price']);
        foreach ($preRows as $pr) {
            $gk = $resolveGroupKey($pr);
            $uk = $gk . '|' . mb_strtolower(trim((string) $pr->unit), 'UTF-8');
            if (!isset($prePeriodLatest[$uk])) {
                $prePeriodLatest[$uk] = (float) $pr->unit_price;
            }
            if (!isset($prePeriodLatest[$gk])) {
                $prePeriodLatest[$gk] = (float) $pr->unit_price;
            }
        }

        $anomalies = [];
        $priceAlerts = [];

        $byItem = $currentRows->groupBy($resolveGroupKey)
            ->map(function ($grp, $groupKey) use ($categories, $canonicalItems, $canonicalByNormKey, $totalSpent, $prevByItemMap, $prePeriodLatest, &$anomalies, &$priceAlerts) {
                $first = $grp->first();
                $canon = $first->canonical_item_id ? $canonicalItems->get($first->canonical_item_id) : null;
                if (!$canon) {
                    $norm = $this->makeNormalizedKey((string) ($first->item_name ?? ''));
                    $canon = $canonicalByNormKey[$norm] ?? null;
                }
                $cat = $categories->get($first->category_id);

                $itemName = $canon ? $canon->canonical_name : $first->item_name;
                $purchaseCount = $grp->count();
                $totalQty = (float) $grp->sum('quantity');
                $totalCost = (float) $grp->sum('total_amount');

                $primaryUnit = $canon ? $canon->default_unit : ($first->unit ?: 'khoản');
                $distinctUnits = $grp->pluck('unit')->unique()->values()->all();
                if (count($distinctUnits) === 1) {
                    $primaryUnit = $distinctUnits[0];
                }

                $avgUnitPrice = $totalQty > 0 ? round($totalCost / $totalQty, 0) : $totalCost;

                $historyEntries = $grp->map(function ($tx) use ($avgUnitPrice, $itemName, $primaryUnit, &$anomalies) {
                    $q = (float) $tx->quantity;
                    $uPrice = (float) $tx->unit_price;
                    $priceDeviationPct = ($avgUnitPrice > 0 && $tx->unit !== 'khoản')
                        ? round((($uPrice - $avgUnitPrice) / $avgUnitPrice) * 100, 1)
                        : 0.0;

                    if ($priceDeviationPct >= 15.0 && (float) $tx->total_amount >= 200000) {
                        $anomalies[] = [
                            'type' => 'unit_price_spike',
                            'severity' => 'warning',
                            'title' => "Đơn giá nhập '{$itemName}' cao bất thường ngày " . date('d/m/Y', strtotime((string) $tx->expense_date)),
                            'description' => "Đơn giá nhập: " . number_format($uPrice, 0, ',', '.') . " VNĐ/{$tx->unit} (cao hơn {$priceDeviationPct}% so với giá TB tháng là " . number_format($avgUnitPrice, 0, ',', '.') . " VNĐ/{$primaryUnit}).",
                            'expense_id' => (int) $tx->id,
                            'expense_date' => $tx->expense_date,
                            'amount' => (float) $tx->total_amount,
                        ];
                    }

                    return [
                        'id' => (int) $tx->id,
                        'expense_code' => $tx->expense_code,
                        'expense_date' => $tx->expense_date,
                        'expense_date_display' => date('d/m/Y', strtotime((string) $tx->expense_date)),
                        'day_of_month' => 'Ngày ' . date('d', strtotime((string) $tx->expense_date)),
                        'raw_item_name' => $tx->raw_item_name,
                        'item_name' => $tx->item_name,
                        'quantity' => $q,
                        'quantity_formatted' => ((floor($q) == $q) ? (int) $q : round($q, 2)) . ' ' . $tx->unit,
                        'unit' => $tx->unit,
                        'unit_price' => $uPrice,
                        'unit_price_formatted' => number_format($uPrice, 0, ',', '.') . ' VNĐ/' . $tx->unit,
                        'total_amount' => (float) $tx->total_amount,
                        'total_amount_formatted' => number_format((float) $tx->total_amount, 0, ',', '.') . ' VNĐ',
                        'vendor_name' => $tx->vendor_name ?? '',
                        'notes' => $tx->notes ?? '',
                        'price_deviation_percent' => $priceDeviationPct,
                    ];
                })->values()->all();

                // Detect latest purchase price jump > 5% vs immediately preceding purchase (in period or pre-period)
                $pricedRows = $grp->filter(fn($tx) => (float) $tx->unit_price > 0 && ($tx->unit ?? '') !== 'khoản')->values();
                $latestUnitPrice = $pricedRows->isNotEmpty() ? (float) $pricedRows->last()->unit_price : (float) $avgUnitPrice;
                $prevUnitPriceRef = null;
                if ($pricedRows->count() >= 2) {
                    $prevUnitPriceRef = (float) $pricedRows->get($pricedRows->count() - 2)->unit_price;
                } elseif ($pricedRows->isNotEmpty()) {
                    $uk = $groupKey . '|' . mb_strtolower(trim((string) $pricedRows->last()->unit), 'UTF-8');
                    $prevUnitPriceRef = $prePeriodLatest[$uk] ?? ($prePeriodLatest[$groupKey] ?? null);
                }
                $latestChangePct = ($prevUnitPriceRef !== null && $prevUnitPriceRef > 0 && $latestUnitPrice > 0)
                    ? round((($latestUnitPrice - $prevUnitPriceRef) / $prevUnitPriceRef) * 100, 1)
                    : 0.0;
                $isPriceRising = $latestChangePct > 5.0;
                if ($isPriceRising) {
                    $priceAlerts[] = [
                        'group_key' => (string) $groupKey,
                        'item_name' => $itemName,
                        'unit' => $primaryUnit,
                        'latest_unit_price' => $latestUnitPrice,
                        'prev_unit_price' => $prevUnitPriceRef,
                        'change_percent' => $latestChangePct,
                    ];
                }

                $prevInfo = $prevByItemMap->get($groupKey);
                $prevCost = $prevInfo ? (float) $prevInfo['total_amount'] : 0.0;
                $costDiff = $totalCost - $prevCost;
                $costDiffPct = $prevCost > 0 ? round(($costDiff / $prevCost) * 100, 1) : ($totalCost > 0 ? 100.0 : 0.0);

                if ($prevCost > 0 && $costDiffPct >= 25.0 && $costDiff >= 500000) {
                    $anomalies[] = [
                        'type' => 'monthly_item_surge',
                        'severity' => 'danger',
                        'title' => "Chi phí '{$itemName}' tăng đột biến +{$costDiffPct}% so với kỳ trước",
                        'description' => "Tháng này: " . number_format($totalCost, 0, ',', '.') . " VNĐ vs Kỳ trước: " . number_format($prevCost, 0, ',', '.') . " VNĐ (Tăng +" . number_format($costDiff, 0, ',', '.') . " VNĐ).",
                        'item_name' => $itemName,
                        'amount' => $totalCost,
                    ];
                }

                $qtyFormatted = ((floor($totalQty) == $totalQty) ? (int) $totalQty : round($totalQty, 2)) . ' ' . $primaryUnit;

                return [
                    'group_key' => (string) $groupKey,
                    'canonical_item_id' => $canon ? (int) $canon->id : ($first->canonical_item_id ? (int) $first->canonical_item_id : null),
                    'item_name' => $itemName,
                    'category_id' => (int) $first->category_id,
                    'category_name' => $cat ? $cat->name : 'Chi phí khác',
                    'category_color' => $cat ? $cat->color : '#64748B',
                    'category_icon' => $cat ? $cat->icon : 'fa-receipt',
                    'purchase_count' => $purchaseCount,
                    'total_quantity' => $totalQty,
                    'total_quantity_formatted' => $qtyFormatted,
                    'unit' => $primaryUnit,
                    'avg_unit_price' => $avgUnitPrice,
                    'avg_unit_price_formatted' => number_format($avgUnitPrice, 0, ',', '.') . ' VNĐ/' . $primaryUnit,
                    'latest_unit_price' => $latestUnitPrice,
                    'prev_unit_price' => $prevUnitPriceRef,
                    'price_change_percent' => $latestChangePct,
                    'is_price_rising' => $isPriceRising,
                    'min_unit_price' => (float) $grp->min('unit_price'),
                    'max_unit_price' => (float) $grp->max('unit_price'),
                    'total_amount' => $totalCost,
                    'total_amount_formatted' => number_format($totalCost, 0, ',', '.') . ' VNĐ',
                    'share_percent' => $totalSpent > 0 ? round(($totalCost / $totalSpent) * 100, 1) : 0.0,
                    'prev_total_amount' => $prevCost,
                    'diff_amount' => $costDiff,
                    'diff_percent' => $costDiffPct,
                    'summary_sentence' => $primaryUnit === 'khoản'
                        ? "{$itemName}: {$purchaseCount} lần, " . number_format($totalCost, 0, ',', '.') . " VNĐ."
                        : "{$itemName}: {$purchaseCount} lần, {$qtyFormatted}, " . number_format($totalCost, 0, ',', '.') . " VNĐ (Giá TB: " . number_format($avgUnitPrice, 0, ',', '.') . " VNĐ/{$primaryUnit}).",
                    'history' => $historyEntries,
                ];
            })->sortByDesc('total_amount')->values()->all();

        $rowsByDate = $currentRows->groupBy('expense_date');
        $byDay = [];
        $activeDaysCount = 0;
        $endDayCursor = $periodEnd->copy()->startOfDay();
        if ($endDayCursor->gt($now->copy()->startOfDay())) {
            $endDayCursor = $now->copy()->startOfDay();
        }
        $startDayCursor = $periodStart->copy()->startOfDay();
        $vnWeekdays = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
        for ($cursor = $endDayCursor->copy(); $cursor->gte($startDayCursor); $cursor->subDay()) {
            $dStr = $cursor->toDateString();
            $grp = $rowsByDate->get($dStr);
            $cnt = $grp ? $grp->count() : 0;
            $amt = $grp ? (float) $grp->sum('total_amount') : 0.0;
            if ($cnt > 0) {
                $activeDaysCount++;
            }
            $byDay[] = [
                'date' => $dStr,
                'date_display' => $cursor->format('d/m/Y'),
                'day_short' => $cursor->format('d/m'),
                'weekday_short' => $vnWeekdays[(int) $cursor->dayOfWeek] ?? '',
                'transactions_count' => $cnt,
                'total_amount' => $amt,
                'is_missing' => $cnt === 0,
            ];
        }

        $transactions = $currentRows->sortByDesc(fn($r) => $r->expense_date . ' ' . ($r->expense_time ?: '00:00:00') . ' ' . str_pad((string) $r->id, 8, '0', STR_PAD_LEFT))
            ->map(function ($r) use ($categories, $canonicalItems) {
                $cat = $categories->get($r->category_id);
                $canon = $r->canonical_item_id ? $canonicalItems->get($r->canonical_item_id) : null;
                $qty = (float) $r->quantity;
                return [
                    'id' => (int) $r->id,
                    'expense_code' => $r->expense_code,
                    'expense_date' => $r->expense_date,
                    'expense_date_display' => date('d/m/Y', strtotime((string) $r->expense_date)),
                    'expense_time' => $r->expense_time ? substr((string) $r->expense_time, 0, 5) : '',
                    'category_id' => (int) $r->category_id,
                    'category_name' => $cat ? $cat->name : 'Chi phí khác',
                    'category_color' => $cat ? $cat->color : '#64748B',
                    'canonical_item_id' => $r->canonical_item_id ? (int) $r->canonical_item_id : null,
                    'canonical_name' => $canon ? $canon->canonical_name : $r->item_name,
                    'item_name' => $r->item_name,
                    'quantity' => $qty,
                    'quantity_formatted' => (floor($qty) == $qty) ? (string) (int) $qty : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.'),
                    'unit' => $r->unit,
                    'unit_price' => (float) $r->unit_price,
                    'unit_price_formatted' => number_format((float) $r->unit_price, 0, ',', '.') . ' ₫',
                    'total_amount' => (float) $r->total_amount,
                    'total_amount_formatted' => number_format((float) $r->total_amount, 0, ',', '.') . ' VNĐ',
                    'vendor_name' => $r->vendor_name ?? '',
                    'payment_method' => $r->payment_method,
                    'payment_method_label' => $this->getPaymentMethodLabel((string) $r->payment_method),
                    'input_source' => $r->input_source,
                    'input_source_label' => $r->input_source === 'voice' ? '🎙️ Giọng nói' : '⌨️ Bàn phím',
                    'notes' => $r->notes ?? '',
                    'receipt_image_url' => $r->receipt_image_url ?? '',
                    'created_by_name' => $r->created_by_name ?? 'Quản lý',
                ];
            })->values()->all();

        $reconciledCategorySum = (float) collect($byCategory)->sum('total_amount');
        $reconciledItemSum = (float) collect($byItem)->sum('total_amount');

        return [
            'ok' => true,
            'month' => $monthKey,
            'preset' => $preset ?: 'month',
            'period_label' => $periodLabel,
            'start_date' => $periodStart->toDateString(),
            'end_date' => $periodEnd->toDateString(),
            'prev_period_label' => $prevLabel,
            'summary' => [
                'total_spent' => $totalSpent,
                'total_spent_formatted' => number_format($totalSpent, 0, ',', '.') . ' VNĐ',
                'transactions_count' => $currentRows->count(),
                'distinct_items_count' => count($byItem),
                'active_days_count' => $activeDaysCount,
                'missing_days_count' => count($byDay) - $activeDaysCount,
                'avg_per_active_day' => $activeDaysCount > 0 ? round($totalSpent / $activeDaysCount, 0) : 0.0,
                'prev_total_spent' => $prevTotalSpent,
                'prev_total_spent_formatted' => number_format($prevTotalSpent, 0, ',', '.') . ' VNĐ',
                'diff_amount' => $diffAmount,
                'diff_amount_formatted' => ($diffAmount >= 0 ? '+' : '') . number_format($diffAmount, 0, ',', '.') . ' VNĐ',
                'diff_percent' => $diffPercent,
                'revenue_real' => $revenueReal,
                'net_thu_chi' => $netThuChi,
                'anomalies_count' => count($anomalies),
                'price_alerts_count' => count($priceAlerts),
                'reconciled_exact' => (abs($totalSpent - $reconciledCategorySum) < 1) && (abs($totalSpent - $reconciledItemSum) < 1),
            ],
            'by_category' => $byCategory,
            'by_item' => $byItem,
            'by_day' => $byDay,
            'price_alerts' => $priceAlerts,
            'anomalies' => $anomalies,
            'transactions' => $transactions,
        ];
    }

    public function getLastUnitPricesLookup(?string $beforeOrOnDate = null): array
    {
        $this->ensureExpenseSchema();

        $query = DB::table('bamboo_expenses')
            ->where('is_deleted', 0)
            ->where('unit_price', '>', 0)
            ->orderByDesc('expense_date')
            ->orderByDesc('expense_time')
            ->orderByDesc('id');

        if ($beforeOrOnDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $beforeOrOnDate)) {
            $query->where('expense_date', '<=', $beforeOrOnDate);
        }

        $rows = $query->limit(500)->get(['canonical_item_id', 'item_name', 'unit', 'unit_price', 'expense_date']);
        $byCid = [];
        $byKey = [];

        foreach ($rows as $row) {
            $entry = [
                'unit_price' => (float) $row->unit_price,
                'unit' => (string) ($row->unit ?: 'khoản'),
                'date' => (string) $row->expense_date,
            ];
            if (!empty($row->canonical_item_id)) {
                $cid = (int) $row->canonical_item_id;
                if (!isset($byCid[$cid])) {
                    $byCid[$cid] = $entry;
                }
            }
            $norm = $this->makeNormalizedKey((string) ($row->item_name ?? ''));
            if ($norm !== '' && !isset($byKey[$norm])) {
                $byKey[$norm] = $entry;
            }
        }

        return ['by_cid' => $byCid, 'by_key' => $byKey];
    }

    protected function attachPriceComparisonToParsedItem(array $item, array $lookup): array
    {
        $unit = (string) ($item['unit'] ?? 'khoản');
        $uPrice = (float) ($item['unit_price'] ?? 0);
        $cid = !empty($item['canonical_item_id']) ? (int) $item['canonical_item_id'] : null;
        $normKey = (string) ($item['normalized_key'] ?? $this->makeNormalizedKey((string) ($item['item_name'] ?? '')));

        $ref = null;
        if ($cid !== null && isset($lookup['by_cid'][$cid])) {
            $ref = $lookup['by_cid'][$cid];
        } elseif ($normKey !== '' && isset($lookup['by_key'][$normKey])) {
            $ref = $lookup['by_key'][$normKey];
        }

        $lastUnitPrice = ($ref && (float) ($ref['unit_price'] ?? 0) > 0) ? (float) $ref['unit_price'] : null;
        $pct = null;
        $flag = false;
        if ($lastUnitPrice !== null && $lastUnitPrice > 0 && $uPrice > 0 && $unit !== 'khoản') {
            $pct = round((($uPrice - $lastUnitPrice) / $lastUnitPrice) * 100, 1);
            $flag = $pct > 5.0;
        }

        $item['last_unit_price'] = $lastUnitPrice;
        $item['last_purchase_date'] = $ref ? date('d/m', strtotime((string) $ref['date'])) : null;
        $item['price_change_percent'] = $pct;
        $item['price_increase_flag'] = $flag;
        $item['price_increase_label'] = $flag
            ? ('▲ ' . (floor($pct) == $pct ? (int) $pct : round($pct)) . '% so với lần trước')
            : null;

        return $item;
    }

    public function getActiveCategories(): array
    {
        $this->ensureExpenseSchema();
        return DB::table('bamboo_expense_categories')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function getCanonicalItemsList(): array
    {
        $this->ensureExpenseSchema();
        $cats = DB::table('bamboo_expense_categories')->pluck('name', 'id')->all();

        return DB::table('bamboo_expense_items')
            ->whereNull('merged_into_item_id')
            ->orderByDesc('usage_count')
            ->orderBy('canonical_name')
            ->get()
            ->map(function ($it) use ($cats) {
                $it->category_name = $cats[$it->default_category_id] ?? 'Chi phí khác';
                $it->aliases = !empty($it->aliases_json) ? (json_decode((string) $it->aliases_json, true) ?: []) : [];
                return $it;
            })
            ->all();
    }

    public function getExpenseLogs(?int $expenseId = null, int $limit = 50): array
    {
        $this->ensureExpenseSchema();
        $query = DB::table('bamboo_expense_logs')->orderByDesc('id');
        if ($expenseId !== null && $expenseId > 0) {
            $query->where('expense_id', $expenseId);
        }
        return $query->limit($limit)->get()->map(function ($log) {
            $log->old_values = !empty($log->old_values_json) ? json_decode((string) $log->old_values_json, true) : null;
            $log->new_values = !empty($log->new_values_json) ? json_decode((string) $log->new_values_json, true) : null;
            return $log;
        })->all();
    }

    protected function generateExpenseCode(string $expenseDate): string
    {
        $ymd = date('ymd', strtotime($expenseDate));
        $rand = strtoupper(Str::random(4));
        return "EXP-{$ymd}-{$rand}";
    }

    protected function getPaymentMethodLabel(string $method): string
    {
        return match ($method) {
            'bank_transfer' => 'Chuyển khoản',
            'card' => 'Thẻ',
            'debt' => 'Công nợ / Ghi sổ',
            default => 'Tiền mặt',
        };
    }

    /**
     * Deleted expense entries ("Chi phí > Đã xoá") filtered by deleted_at.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getDeletedExpenses(array $filters = []): array
    {
        $this->ensureExpenseSchema();

        $preset = (string) ($filters['preset'] ?? 'this_month');
        $startDate = !empty($filters['start_date']) ? (string) $filters['start_date'] : null;
        $endDate = !empty($filters['end_date']) ? (string) $filters['end_date'] : null;
        $personFilter = trim((string) ($filters['person'] ?? 'all'));
        if ($personFilter === '') {
            $personFilter = 'all';
        }

        $period = app(AdminSalesService::class)->resolvePeriod($preset, $startDate, $endDate);

        $rows = DB::table('bamboo_expenses as e')
            ->leftJoin('bamboo_expense_categories as c', 'c.id', '=', 'e.category_id')
            ->where('e.is_deleted', 1)
            ->whereBetween('e.deleted_at', [$period['start_dt'], $period['end_dt']])
            ->orderByDesc('e.deleted_at')
            ->orderByDesc('e.id')
            ->get([
                'e.*',
                'c.name as category_name',
            ]);

        $ids = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $deleteLogsByExp = [];
        if ($ids !== [] && Schema::hasTable('bamboo_expense_logs')) {
            $logs = DB::table('bamboo_expense_logs')
                ->whereIn('expense_id', $ids)
                ->where('action', 'deleted')
                ->orderByDesc('id')
                ->get(['expense_id', 'performed_by_name', 'reason', 'created_at']);
            foreach ($logs as $lg) {
                $eid = (int) $lg->expense_id;
                if (!isset($deleteLogsByExp[$eid])) {
                    $deleteLogsByExp[$eid] = $lg;
                }
            }
        }

        $allMapped = [];
        $personAgg = [];

        foreach ($rows as $r) {
            $eid = (int) $r->id;
            $log = $deleteLogsByExp[$eid] ?? null;
            $deletedBy = trim((string) ($log->performed_by_name ?? ''));
            if ($deletedBy === '') {
                $deletedBy = 'Không rõ';
            }
            $deleteReason = trim((string) ($log->reason ?? ''));
            if ($deleteReason === '') {
                $deleteReason = 'Không rõ';
            }
            $personKey = $deletedBy === 'Không rõ' ? '__unknown__' : mb_strtolower($deletedBy, 'UTF-8');

            try {
                $delDt = \Carbon\Carbon::parse((string) $r->deleted_at, 'Asia/Ho_Chi_Minh');
            } catch (\Throwable $e) {
                $delDt = now()->timezone('Asia/Ho_Chi_Minh');
            }
            try {
                $createdDisplay = !empty($r->created_at)
                    ? \Carbon\Carbon::parse((string) $r->created_at, 'Asia/Ho_Chi_Minh')->format('H:i · d/m/Y')
                    : '';
            } catch (\Throwable $e) {
                $createdDisplay = '';
            }

            $qty = (float) ($r->quantity ?? 1);
            $qtyStr = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
            $unit = trim((string) ($r->unit ?? ''));
            $amt = (float) ($r->total_amount ?? $r->amount ?? 0);

            if (!isset($personAgg[$personKey])) {
                $personAgg[$personKey] = [
                    'key' => $personKey,
                    'label' => $deletedBy,
                    'count' => 0,
                    'amount' => 0.0,
                ];
            }
            $personAgg[$personKey]['count']++;
            $personAgg[$personKey]['amount'] += $amt;

            $allMapped[] = [
                'id' => $eid,
                'expense_code' => (string) ($r->expense_code ?? ''),
                'expense_date' => (string) ($r->expense_date ?? ''),
                'expense_date_display' => !empty($r->expense_date) ? date('d/m/Y', strtotime((string) $r->expense_date)) : '',
                'item_name' => (string) ($r->item_name ?? ''),
                'quantity' => $qty,
                'quantity_display' => $qtyStr . ($unit !== '' ? ' ' . $unit : ''),
                'unit' => $unit,
                'unit_price' => round((float) ($r->unit_price ?? 0), 0),
                'amount' => round($amt, 0),
                'vendor_name' => (string) ($r->vendor_name ?? ''),
                'category_name' => (string) ($r->category_name ?? 'Chi phí khác'),
                'payment_method_label' => $this->getPaymentMethodLabel((string) ($r->payment_method ?? 'cash')),
                'note' => (string) ($r->note ?? ''),
                'receipt_image_url' => (string) ($r->receipt_image_url ?? ''),
                'created_by_name' => (string) ($r->created_by_name ?? 'Không rõ'),
                'created_at_display' => $createdDisplay,
                'deleted_by_key' => $personKey,
                'deleted_by' => $deletedBy,
                'deleted_at_display' => $delDt->format('H:i · d/m'),
                'delete_reason' => $deleteReason,
                'time_display' => $delDt->format('H:i'),
                'date_short' => $delDt->format('d/m'),
                'day_heading' => 'Xoá ngày ' . $delDt->format('d/m'),
            ];
        }

        $byPerson = array_values($personAgg);
        usort($byPerson, fn ($a, $b) => $b['count'] <=> $a['count']);

        $filtered = array_values(array_filter($allMapped, function (array $row) use ($personFilter): bool {
            if ($personFilter === 'all') {
                return true;
            }
            $pf = mb_strtolower($personFilter, 'UTF-8');
            return $row['deleted_by_key'] === $personFilter || $row['deleted_by_key'] === $pf || mb_strtolower($row['deleted_by'], 'UTF-8') === $pf;
        }));

        $totalAmt = 0.0;
        foreach ($filtered as $fr) {
            $totalAmt += $fr['amount'];
        }

        return [
            'ok' => true,
            'period' => $period,
            'summary' => [
                'count' => count($filtered),
                'total_amount' => round($totalAmt, 0),
                'all_count' => count($allMapped),
            ],
            'by_person' => $byPerson,
            'rows' => $filtered,
        ];
    }

    public function buildDeletedExpensesExcelHtml(array $data): string
    {
        $period = $data['period'] ?? [];
        $summary = $data['summary'] ?? [];
        $totalAmt = number_format((float) ($summary['total_amount'] ?? 0), 0, ',', '.');

        $rowsHtml = '';
        foreach ($data['rows'] ?? [] as $r) {
            $rowsHtml .= '<tr>'
                . '<td>' . htmlspecialchars((string) ($r['time_display'] . ' ' . $r['date_short'])) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['expense_code'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['item_name'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['quantity_display'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['vendor_name'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['deleted_by'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['delete_reason'] ?? '')) . '</td>'
                . '<td style="text-align:right;font-weight:bold;">' . number_format((float) ($r['amount'] ?? 0), 0, ',', '.') . '</td>'
                . '</tr>';
        }

        return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">'
            . '<head><meta charset="utf-8"></head><body>'
            . '<h2>BAMBOO RESTAURANT — CHI PHÍ ĐÃ XOÁ (' . htmlspecialchars((string) ($period['short_range'] ?? '')) . ')</h2>'
            . '<p>Số phiếu đã xoá: <b>' . (int) ($summary['count'] ?? 0) . '</b> | Tổng số tiền: <b>' . $totalAmt . ' đ</b></p>'
            . '<table border="1" cellspacing="0" cellpadding="6">'
            . '<thead><tr style="background:#0F2A1D;color:#fff;"><th>Xoá lúc</th><th>Mã phiếu</th><th>Mặt hàng</th><th>SL</th><th>Nhà cung cấp</th><th>Người xoá</th><th>Lý do</th><th>Số tiền (đ)</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '</table></body></html>';
    }
}
