<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bảng danh mục chi phí (bamboo_expense_categories)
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

        // 2. Bảng mặt hàng chi phí chuẩn hóa (bamboo_expense_items)
        // Giúp phân biệt rõ Tiger, Heineken, Larue... và tự học từ lịch sử nhập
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

        // 3. Bảng giao dịch chi phí hàng ngày (bamboo_expenses)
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
                $table->string('payment_method', 32)->default('cash')->index(); // cash, bank_transfer, card, debt
                $table->string('input_source', 24)->default('voice')->index(); // voice, keyboard
                $table->text('raw_transcript')->nullable();
                $table->string('confidence_status', 24)->default('verified'); // verified, needs_review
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

        // 4. Bảng lưu lịch sử thay đổi / kiểm toán chi phí (bamboo_expense_logs)
        if (!Schema::hasTable('bamboo_expense_logs')) {
            Schema::create('bamboo_expense_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('expense_id')->nullable()->index();
                $table->string('action', 40)->index(); // created, updated, deleted, restored, item_merged, category_merged
                $table->json('old_values_json')->nullable();
                $table->json('new_values_json')->nullable();
                $table->string('reason', 255)->nullable();
                $table->unsignedBigInteger('performed_by_user_id')->nullable()->index();
                $table->string('performed_by_name', 120)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }

        // Seed 12 danh mục chi phí ban đầu nếu bảng đang trống
        if (DB::table('bamboo_expense_categories')->count() === 0) {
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
                    'keywords_hint' => 'bia, tiger, heineken, ken, larue, saigon, sài gòn, budweiser, corona, blanc, 1664, nước ngọt, coca, pepsi, 7up, sprite, soda, tonic, bò húc, redbull, nước suối, aquafina, lavie, rượu, vang, сиrop, trà, cà phê',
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
                    'keywords_hint' => 'điện, tiền điện, nước, tiền nước, nước sinh hoạt, internet, wifi, viễn thông, rác, phí vệ sinh',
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
                    'keywords_hint' => 'nhân công, lương, ứng lương, phụ bếp, rửa chén, tạp vụ, phục vụ thời vụ, công nhật, thưởng, ca gãy, bảo vệ',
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
                    'keywords_hint' => 'khăn giấy, giấy ăn, giấy vệ sinh, khăn lạnh, tăm, đũa, muỗng, ống hút, hộp xốp, túi nilon, bọc thực phẩm, giấy bạc, nước rửa chén, nước lau sàn, xà bông, cọ nồi, bao tay, giấy in, cuộn giấy in bill',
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
                    'keywords_hint' => 'sửa, sửa chữa, bảo trì, thay bóng đèn, đèn lồng, sửa điện, sửa ống nước, sửa tủ lạnh, tủ đông, máy lạnh, quạt, bàn ghế, mái tre, sơn, vật liệu',
                    'sort_order' => 10,
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'operations',
                    'name' => 'Chi phí vận hành',
                    'icon' => 'fa-Store',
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
        }

        // Seed danh mục mặt hàng chuẩn hóa ban đầu để phân biệt rõ các thương hiệu bia & nguyên liệu chính
        if (DB::table('bamboo_expense_items')->count() === 0) {
            $catMap = DB::table('bamboo_expense_categories')->pluck('id', 'code')->all();
            $now = now();

            $seedItems = [
                [
                    'canonical_name' => 'Bia Tiger',
                    'normalized_key' => 'bia_tiger',
                    'default_category_id' => $catMap['beer_drinks'] ?? 4,
                    'default_unit' => 'thùng',
                    'brand_token' => 'tiger',
                    'aliases_json' => json_encode(['bia tiger', 'tiger', 'tiger nâu', 'thùng tiger', 'bia tiger lon'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 350000,
                    'avg_unit_price' => 350000,
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
                [
                    'canonical_name' => 'Bia Tiger Bạc (Crystal)',
                    'normalized_key' => 'bia_tiger_bac',
                    'default_category_id' => $catMap['beer_drinks'] ?? 4,
                    'default_unit' => 'thùng',
                    'brand_token' => 'tiger_bac',
                    'aliases_json' => json_encode(['bia tiger bạc', 'tiger bạc', 'tiger crystal', 'bia tiger crystal'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 385000,
                    'avg_unit_price' => 385000,
                    'usage_count' => 1,
                    'is_verified' => true,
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
                    'usage_count' => 1,
                    'is_verified' => true,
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
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
                [
                    'canonical_name' => 'Bia Sài Gòn',
                    'normalized_key' => 'bia_saigon',
                    'default_category_id' => $catMap['beer_drinks'] ?? 4,
                    'default_unit' => 'thùng',
                    'brand_token' => 'saigon',
                    'aliases_json' => json_encode(['bia sài gòn', 'bia saigon', 'sài gòn special', 'saigon special', 'bia sài gòn xanh'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 320000,
                    'avg_unit_price' => 320000,
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
                [
                    'canonical_name' => 'Nước ngọt Coca-Cola',
                    'normalized_key' => 'nuoc_ngot_coca',
                    'default_category_id' => $catMap['beer_drinks'] ?? 4,
                    'default_unit' => 'thùng',
                    'brand_token' => 'coca',
                    'aliases_json' => json_encode(['coca', 'coca cola', 'nước ngọt coca', 'thùng coca'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 210000,
                    'avg_unit_price' => 210000,
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
                [
                    'canonical_name' => 'Nước đá',
                    'normalized_key' => 'nuoc_da',
                    'default_category_id' => $catMap['ice'] ?? 5,
                    'default_unit' => 'khoản',
                    'brand_token' => null,
                    'aliases_json' => json_encode(['đá', 'nước đá', 'đá viên', 'đá bi', 'đá uống bia', 'tiền đá'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 100000,
                    'avg_unit_price' => 100000,
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
                [
                    'canonical_name' => 'Rau củ',
                    'normalized_key' => 'rau_cu',
                    'default_category_id' => $catMap['vegetables'] ?? 3,
                    'default_unit' => 'khoản',
                    'brand_token' => null,
                    'aliases_json' => json_encode(['rau', 'rau củ', 'rau củ quả', 'rau sống', 'tiền rau'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 250000,
                    'avg_unit_price' => 250000,
                    'usage_count' => 1,
                    'is_verified' => true,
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
                    'usage_count' => 1,
                    'is_verified' => true,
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
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
                [
                    'canonical_name' => 'Cá hồng biển',
                    'normalized_key' => 'ca_hong_bien',
                    'default_category_id' => $catMap['seafood'] ?? 1,
                    'default_unit' => 'kg',
                    'brand_token' => null,
                    'aliases_json' => json_encode(['cá hồng', 'cá hồng biển'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 190000,
                    'avg_unit_price' => 190000,
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
                [
                    'canonical_name' => 'Than củi nướng',
                    'normalized_key' => 'than_cui_nuong',
                    'default_category_id' => $catMap['gas_fuel'] ?? 6,
                    'default_unit' => 'bao',
                    'brand_token' => null,
                    'aliases_json' => json_encode(['than', 'than củi', 'than hoa', 'củi nướng'], JSON_UNESCAPED_UNICODE),
                    'last_unit_price' => 150000,
                    'avg_unit_price' => 150000,
                    'usage_count' => 1,
                    'is_verified' => true,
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
                    'usage_count' => 1,
                    'is_verified' => true,
                ],
            ];

            foreach ($seedItems as &$item) {
                $item['created_at'] = $now;
                $item['updated_at'] = $now;
            }
            unset($item);

            DB::table('bamboo_expense_items')->insert($seedItems);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bamboo_expense_logs');
        Schema::dropIfExists('bamboo_expenses');
        Schema::dropIfExists('bamboo_expense_items');
        Schema::dropIfExists('bamboo_expense_categories');
    }
};
