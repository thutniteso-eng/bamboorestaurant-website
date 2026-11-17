<?php

declare(strict_types=1);

namespace Database\Seeders;

use Igniter\Cart\Models\Category;
use Igniter\Cart\Models\Menu;
use Igniter\Local\Models\Location;
use Igniter\PayRegister\Models\Payment;
use Igniter\System\Models\Currency;
use Igniter\System\Models\Language;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BambooRestaurantSeeder extends Seeder
{
    public function run(): void
    {
        $this->setupDirectoriesAndLogos();
        $this->setupCurrencyAndSettings();
        $this->setupLanguages();
        $this->setupSingleLocation();
        $this->setupPayments();
        $this->setupFiftyTablesInTwoZones();
        $this->setupCategoriesAndMenus();
    }

    protected function setupDirectoriesAndLogos(): void
    {
        $imgDir = public_path('images/bamboo');
        $menuDir = public_path('images/bamboo/menus');
        if (!File::isDirectory($menuDir)) {
            File::makeDirectory($menuDir, 0775, true);
        }

        $logos = [
            'bamboo-logo.png' => 'https://bamboorestaurant.vn/wp-content/uploads/2024/08/bamboo-logo.png',
            'bamboo-logo-white.png' => 'https://bamboorestaurant.vn/wp-content/uploads/2020/12/bamboo-logotrang.png',
            'hero-bg.jpg' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/2024-11-26-610x610.jpg',
            'space-1.jpg' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/hinh-anh-co-khach-610x610.png',
            'space-2.jpg' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/2025-02-05-610x610.jpg',
        ];

        $ctx = stream_context_create([
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
            'http' => ['user_agent' => 'Mozilla/5.0', 'timeout' => 10],
        ]);

        foreach ($logos as $filename => $url) {
            $target = $imgDir . DIRECTORY_SEPARATOR . $filename;
            if (!File::exists($target)) {
                $data = @file_get_contents($url, false, $ctx);
                if ($data) {
                    File::put($target, $data);
                }
            }
        }
    }

    protected function setupCurrencyAndSettings(): void
    {
        DB::table('currencies')->update(['is_default' => 0]);

        $vnd = Currency::query()->where('currency_code', 'VND')->first();
        $vndData = [
            'country_id' => 230,
            'currency_name' => 'Việt Nam Đồng (VND)',
            'currency_code' => 'VND',
            'currency_symbol' => ' ₫',
            'currency_rate' => 1,
            'symbol_position' => 1,
            'thousand_sign' => '.',
            'decimal_sign' => ',',
            'decimal_position' => 0,
            'iso_alpha2' => 'VN',
            'iso_alpha3' => 'VNM',
            'iso_numeric' => 704,
            'currency_status' => 1,
            'is_default' => 1,
            'updated_at' => now(),
        ];

        if ($vnd) {
            $vnd->update($vndData);
            $vndId = $vnd->currency_id;
        } else {
            $vndData['created_at'] = now();
            $vndId = DB::table('currencies')->insertGetId($vndData);
        }

        DB::table('currencies')
            ->whereNotIn('currency_code', ['VND', 'USD'])
            ->update(['currency_status' => 0]);

        $settings = [
            'site_name' => 'Bamboo Restaurant',
            'site_email' => 'bamboorestaurant@gmail.com',
            'site_logo' => '/images/bamboo/bamboo-logo.png',
            'timezone' => 'Asia/Ho_Chi_Minh',
            'default_currency_code' => 'VND',
            'default_currency_id' => (string) $vndId,
            'default_language' => 'vi',
            'detect_language' => '0',
            'country_id' => '230',
            'invoice_prefix' => 'BB-PQ-',
            'guest_order' => '1',
        ];

        foreach ($settings as $item => $value) {
            DB::table('settings')->updateOrInsert(
                ['sort' => 'config', 'item' => trim($item)],
                ['value' => $value, 'serialized' => 0]
            );
        }
    }

    protected function setupLanguages(): void
    {
        Language::query()->updateOrCreate(
            ['code' => 'vi'],
            [
                'name' => 'Tiếng Việt',
                'status' => 1,
                'is_default' => 1,
            ]
        );

        Language::query()->where('code', 'en')->update([
            'name' => 'English',
            'status' => 1,
            'is_default' => 0,
        ]);
    }

    protected function setupSingleLocation(): void
    {
        $location = Location::query()->firstOrNew(['location_id' => 1]);
        $location->fill([
            'location_name' => 'Bamboo Restaurant',
            'location_email' => 'bamboorestaurant@gmail.com',
            'description' => 'Nhà hàng Ẩm thực Việt & Hải sản nướng củi tươi sống tại Dinh Bà, Bãi biển Ông Lang, Phú Quốc (Không gian Trong Nhà & Bãi Cát).',
            'location_address_1' => 'Dinh Ba, Ông Lang',
            'location_address_2' => 'Phú Quốc',
            'location_city' => 'Phú Quốc',
            'location_state' => 'Kiên Giang',
            'location_postcode' => '92500',
            'location_country_id' => 230,
            'location_telephone' => '+84 989 259 626',
            'location_lat' => 10.268600,
            'location_lng' => 103.931700,
            'location_status' => 1,
            'permalink_slug' => 'bamboo-phu-quoc',
            'is_default' => 1,
            'is_auto_lat_lng' => 0,
        ]);
        $location->save();

        if (DB::getSchemaBuilder()->hasTable('working_hours')) {
            DB::table('working_hours')->where('location_id', 1)->delete();
            foreach (['opening', 'delivery', 'collection'] as $type) {
                for ($day = 0; $day <= 6; $day++) {
                    DB::table('working_hours')->insert([
                        'location_id' => 1,
                        'weekday' => $day,
                        'type' => $type,
                        'opening_time' => '10:00:00',
                        'closing_time' => '23:00:00',
                        'status' => 1,
                    ]);
                }
            }
        }
    }

    protected function setupPayments(): void
    {
        DB::table('payments')
            ->whereIn('code', ['paypalexpress', 'authorizenetaim', 'stripe', 'mollie', 'square'])
            ->update(['status' => 0, 'is_default' => 0]);

        Payment::query()->updateOrCreate(
            ['code' => 'cod'],
            [
                'name' => 'Tiền mặt (Cash)',
                'description' => 'Thanh toán bằng tiền mặt trực tiếp tại bàn hoặc quầy thu ngân (Mặc định)',
                'class_name' => \Igniter\PayRegister\Payments\Cod::class,
                'status' => 1,
                'is_default' => 1,
                'priority' => 1,
                'data' => ['order_status' => 1],
            ]
        );

        Payment::query()->updateOrCreate(
            ['code' => 'bamboo_bank'],
            [
                'name' => 'Chuyển khoản Ngân hàng (VietQR)',
                'description' => 'Quét mã VietQR động để chuyển khoản đúng số tiền hóa đơn (0% phí)',
                'class_name' => \Igniter\PayRegister\Payments\Cod::class,
                'status' => 1,
                'is_default' => 0,
                'priority' => 2,
                'data' => [
                    'order_status' => 1,
                    'bank_bin' => '970436',
                    'bank_short_name' => 'VCB',
                    'account_no' => '0989259626',
                    'account_name' => 'BAMBOO RESTAURANT PHU QUOC',
                ],
            ]
        );

        Payment::query()->updateOrCreate(
            ['code' => 'bamboo_card'],
            [
                'name' => 'Quẹt thẻ (POS Card / Visa / Master)',
                'description' => 'Thanh toán quẹt thẻ qua máy POS ngân hàng tại nhà hàng',
                'class_name' => \Igniter\PayRegister\Payments\Cod::class,
                'status' => 1,
                'is_default' => 0,
                'priority' => 3,
                'data' => ['order_status' => 1],
            ]
        );
    }

    protected function setupFiftyTablesInTwoZones(): void
    {
        DB::table('dining_areas')->updateOrInsert(
            ['id' => 1],
            [
                'location_id' => 1,
                'name' => 'Không gian Bamboo Restaurant (50 Bàn)',
                'description' => 'Gồm 2 khu vực: Trong Nhà (Bàn 01 - 25) và Bãi Cát (Bàn 26 - 50)',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('dining_sections')->updateOrInsert(
            ['id' => 1],
            [
                'location_id' => 1,
                'name' => 'Trong Nhà (Indoor)',
                'description' => 'Khu vực bàn trong nhà ấm cúng, đèn lồng tre (Bàn 01 – Bàn 25)',
                'color' => '#2D5A27',
                'priority' => 1,
                'is_enabled' => 1,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('dining_sections')->updateOrInsert(
            ['id' => 2],
            [
                'location_id' => 1,
                'name' => 'Bãi Cát (Beachside)',
                'description' => 'Khu vực bàn ngoài bãi cát biển Ông Lang thoáng mát (Bàn 26 – Bàn 50)',
                'color' => '#D4A359',
                'priority' => 2,
                'is_enabled' => 1,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('dining_tables')->delete();

        $appKey = config('app.key', 'bamboo-phu-quoc-secret');
        $tablesToInsert = [];

        for ($i = 1; $i <= 50; $i++) {
            $numPadded = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $isIndoor = $i <= 25;
            $zoneCode = $isIndoor ? 'indoor' : 'beach';
            $zoneName = $isIndoor ? 'Trong Nhà' : 'Bãi Cát';
            $sectionId = $isIndoor ? 1 : 2;
            $tableCode = 'ban-' . $numPadded;
            $qrToken = substr(hash_hmac('sha256', 'bamboo-qr-table-' . $tableCode, $appKey), 0, 12);

            $tablesToInsert[] = [
                'id' => $i,
                'dining_area_id' => 1,
                'dining_section_id' => $sectionId,
                'parent_id' => null,
                'name' => 'Bàn ' . $numPadded,
                'table_code' => $tableCode,
                'qr_token' => $qrToken,
                'zone_code' => $zoneCode,
                'zone_name' => $zoneName,
                'current_status' => 'available',
                'shape' => $isIndoor ? 'rectangle' : 'round',
                'min_capacity' => 2,
                'max_capacity' => $isIndoor ? 6 : 8,
                'extra_capacity' => 2,
                'is_combo' => 0,
                'is_enabled' => 1,
                'nest_left' => ($i * 2) - 1,
                'nest_right' => $i * 2,
                'priority' => $i,
                'seat_layout' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('dining_tables')->insert($tablesToInsert);
    }

    protected function setupCategoriesAndMenus(): void
    {
        DB::table('menu_categories')->delete();
        DB::table('menu_item_option_values')->delete();
        DB::table('menu_item_options')->delete();
        DB::table('menu_option_values')->delete();
        DB::table('menu_options')->delete();
        DB::table('locationables')->whereIn('locationable_type', ['menus', 'categories', 'menu_options'])->delete();
        DB::table('media_attachments')->whereIn('attachment_type', ['menus', 'categories'])->delete();
        DB::table('menus')->delete();
        DB::table('categories')->delete();

        $categoriesData = [
            [
                'category_id' => 1,
                'name' => 'Starters',
                'name_vi' => 'Khai Vị',
                'description' => 'Traditional Vietnamese appetizers & charcoal-grilled starters',
                'description_vi' => 'Các món khai vị truyền thống Việt Nam & món cuốn đặc trưng',
                'permalink_slug' => 'starters',
                'printer_station' => 'kitchen',
                'priority' => 1,
                'status' => 1,
                'nest_left' => 1,
                'nest_right' => 2,
            ],
            [
                'category_id' => 2,
                'name' => 'Seafood',
                'name_vi' => 'Hải Sản Phú Quốc',
                'description' => 'Fresh daily Phu Quoc island catch, woodfire grilled or steamed to perfection',
                'description_vi' => 'Hải sản tươi sống đánh bắt trong ngày tại đảo Phú Quốc, nướng củi hoặc hấp giữ trọn vị ngọt',
                'permalink_slug' => 'seafood',
                'printer_station' => 'kitchen',
                'priority' => 2,
                'status' => 1,
                'nest_left' => 3,
                'nest_right' => 4,
            ],
            [
                'category_id' => 3,
                'name' => 'Drinks',
                'name_vi' => 'Đồ Uống & Bia',
                'description' => 'Chilled local & imported beers, soft drinks and traditional Vietnamese coffee',
                'description_vi' => 'Bia ướp lạnh, nước giải khát và cà phê phin Việt Nam truyền thống',
                'permalink_slug' => 'drinks',
                'printer_station' => 'bar',
                'priority' => 3,
                'status' => 1,
                'nest_left' => 5,
                'nest_right' => 6,
            ],
            [
                'category_id' => 4,
                'name' => 'Juice',
                'name_vi' => 'Nước Ép & Trái Cây Tươi',
                'description' => '100% fresh tropical fruit juices & smoothies from Phu Quoc island',
                'description_vi' => 'Nước dừa tươi, nước ép trái cây nhiệt đới & sinh tố nguyên chất mát lạnh bên bãi biển',
                'permalink_slug' => 'juice',
                'printer_station' => 'bar',
                'priority' => 4,
                'status' => 1,
                'nest_left' => 7,
                'nest_right' => 8,
            ],
        ];

        foreach ($categoriesData as $catRow) {
            $catRow['created_at'] = now();
            $catRow['updated_at'] = now();
            DB::table('categories')->insert($catRow);
            DB::table('locationables')->insert([
                'location_id' => 1,
                'locationable_id' => $catRow['category_id'],
                'locationable_type' => 'categories',
            ]);
        }

        // Setup 2 Option Groups (1: Chế biến Bếp / Spice, 2: Tùy chọn Đá / Ice)
        DB::table('menu_options')->insert([
            [
                'option_id' => 1,
                'option_name' => 'Khẩu vị / Preparation',
                'display_type' => 'radio',
                'priority' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'option_id' => 2,
                'option_name' => 'Tùy chọn Đá / Ice Option',
                'display_type' => 'radio',
                'priority' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('menu_option_values')->insert([
            ['option_value_id' => 1, 'option_id' => 1, 'name' => 'Vừa ăn / Standard', 'price' => 0, 'priority' => 1],
            ['option_value_id' => 2, 'option_id' => 1, 'name' => 'Ít cay / Mild Spicy', 'price' => 0, 'priority' => 2],
            ['option_value_id' => 3, 'option_id' => 1, 'name' => 'Không cay / No Chilli', 'price' => 0, 'priority' => 3],
            ['option_value_id' => 4, 'option_id' => 2, 'name' => 'Đá chung / With Ice', 'price' => 0, 'priority' => 1],
            ['option_value_id' => 5, 'option_id' => 2, 'name' => 'Đá riêng / Ice on Side', 'price' => 0, 'priority' => 2],
            ['option_value_id' => 6, 'option_id' => 2, 'name' => 'Ướp lạnh không đá / Chilled No Ice', 'price' => 0, 'priority' => 3],
        ]);

        $menusData = [
            // === STARTERS (Category 1 - Kitchen) ===
            [
                'category_id' => 1,
                'menu_name' => 'Fried Spring Roll Hanoi',
                'menu_name_vi' => 'Chả Giò Hà Nội (Nem Rán)',
                'menu_description' => 'Crispy golden Hanoi-style spring rolls served with sweet & sour fish sauce',
                'menu_description_vi' => 'Chả giò Hà Nội chiên giòn rụm dùng kèm rau sống và nước mắm chua ngọt Phú Quốc',
                'menu_price' => 100000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/2024-12-15-150x150.jpg',
                'local_file' => 'fried-spring-roll-hanoi.jpg',
            ],
            [
                'category_id' => 1,
                'menu_name' => 'Fried Pork Roll Leaf Of Lolot',
                'menu_name_vi' => 'Chả Lá Lốt Thịt Heo',
                'menu_description' => 'Fragrant minced pork wrapped in wild betel (lolot) leaves, pan-seared over charcoal',
                'menu_description_vi' => 'Thịt heo băm ướp gia vị cuốn lá lốt nướng/áp chảo dậy mùi thơm đặc trưng',
                'menu_price' => 100000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/chalalot-150x150.jpg',
                'local_file' => 'fried-pork-roll-lolot.jpg',
            ],
            [
                'category_id' => 1,
                'menu_name' => 'Grilled Pork Belly',
                'menu_name_vi' => 'Thịt Ba Chỉ Nướng Than Hoa',
                'menu_description' => 'Marinated pork belly grilled to smoky perfection with local herbs',
                'menu_description_vi' => 'Thịt ba chỉ ướp đậm đà nướng lửa than hồng, da giòn thịt mềm thơm lừng',
                'menu_price' => 120000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/cach-lam-thit-ba-chi-nuong-cuc-thom-ngon-sieu-hap-dan-817-6656177-150x150.jpg',
                'local_file' => 'grilled-pork-belly.jpg',
            ],

            // === SEAFOOD (Category 2 - Kitchen) ===
            [
                'category_id' => 2,
                'menu_name' => 'Woodfire Grilled Snapper',
                'menu_name_vi' => 'Cá Hồng Nướng Củi',
                'menu_description' => 'Grilled Snapper — Whole fresh Phu Quoc red snapper grilled over woodfire',
                'menu_description_vi' => 'Cá hồng biển Phú Quốc tươi nguyên con nướng củi thơm lừng, chấm muối ớt xanh',
                'menu_price' => 320000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/Woodfire-Grilled-Snapper-150x150.jpg',
                'local_file' => 'woodfire-grilled-snapper.jpg',
            ],
            [
                'category_id' => 2,
                'menu_name' => 'Grilled Shrimp with Garlic Butter',
                'menu_name_vi' => 'Tôm Nướng Bơ Tỏi',
                'menu_description' => 'Shrimp / Garlic / Butter — Fresh island prawns grilled with rich garlic butter',
                'menu_description_vi' => 'Tôm biển Phú Quốc tươi nướng sốt bơ tỏi béo ngậy, thơm nức mũi',
                'menu_price' => 170000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/cach-lam-tom-nuong-bo-toi-thom-ngon-beo-ngay-tai-nha-202206171518429091-150x150.jpeg',
                'local_file' => 'grilled-shrimp-garlic-butter.jpg',
            ],
            [
                'category_id' => 2,
                'menu_name' => 'Shrimp Steamed Coconut',
                'menu_name_vi' => 'Tôm Hấp Nước Dừa',
                'menu_description' => 'Shrimp / Coconut — Sweet ocean shrimp steamed in fresh young coconut water',
                'menu_description_vi' => 'Tôm tươi hấp trong trái dừa xiêm ngọt thanh tự nhiên',
                'menu_price' => 180000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/nha-hang-lemongrass-nguyen-thiep-2-normal-1159665442064-150x150.webp',
                'local_file' => 'shrimp-steamed-coconut.webp',
            ],
            [
                'category_id' => 2,
                'menu_name' => 'Steamed Shrimp',
                'menu_name_vi' => 'Tôm Hấp Bia Sả',
                'menu_description' => 'Shrimp — Fresh Phu Quoc shrimp steamed with lemongrass and beer',
                'menu_description_vi' => 'Tôm biển tươi hấp sả bia giữ trọn độ giòn ngọt nguyên bản',
                'menu_price' => 170000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/hap-tom-dung-them-bia-day-moi-la-bi-quyet-de-co-mon-tom-ngot-ngon-hinh-2-150x150.png',
                'local_file' => 'steamed-shrimp.png',
            ],
            [
                'category_id' => 2,
                'menu_name' => 'Fried Squid Butter',
                'menu_name_vi' => 'Mực Chiên Bơ Tỏi',
                'menu_description' => 'Squid / Butter — Crispy golden battered Phu Quoc squid tossed in fragrant butter',
                'menu_description_vi' => 'Mực tươi Phú Quốc tẩm bột chiên bơ vàng giòn, thơm béo',
                'menu_price' => 160000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/muc-tam-bot-chien-bo-ngon-150x150.jpg',
                'local_file' => 'fried-squid-butter.jpg',
            ],
            [
                'category_id' => 2,
                'menu_name' => 'Steamed Squid',
                'menu_name_vi' => 'Mực Hấp Gừng Hành',
                'menu_description' => 'Squid — Tender whole island squid steamed with fresh ginger & scallions',
                'menu_description_vi' => 'Mực lá Phú Quốc tươi hấp gừng hành giòn ngọt, chấm nước mắm gừng',
                'menu_price' => 160000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/cach-lam-mc-nung-mui-t-sieu-ngon-bng-ni-chien-khong-du_0195f8d0-150x150.webp',
                'local_file' => 'steamed-squid.webp',
            ],
            [
                'category_id' => 2,
                'menu_name' => 'Grilled Squid With Salt Chilli',
                'menu_name_vi' => 'Mực Nướng Muối Ớt',
                'menu_description' => 'Charcoal-grilled fresh squid marinated in Phu Quoc salt & green bird-eye chilli',
                'menu_description_vi' => 'Mực tươi ướp muối ớt nướng lửa than thơm cay kích thích vị giác',
                'menu_price' => 160000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2025/03/cach-lam-mc-nung-mui-t-sieu-ngon-bng-ni-chien-khong-du_0195f8d0-150x150.webp',
                'local_file' => 'grilled-squid-salt-chilli.webp',
            ],
            [
                'category_id' => 2,
                'menu_name' => 'Mixed Stir-Fried Squid',
                'menu_name_vi' => 'Mực Xào Thập Cẩm',
                'menu_description' => 'Squid / Vegetable — Wok-tossed fresh squid with pineapple, tomatoes, onions & celery',
                'menu_description_vi' => 'Mực tươi xào rau củ thập cẩm (dứa, cà chua, cần tây, hành tây) đậm đà',
                'menu_price' => 160000,
                'printer_station' => 'kitchen',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/3-buoc-lam-muc-xao-thap-cam-don-gian-ngon-hap-dan-tai-nha-5-150x150.jpg',
                'local_file' => 'mixed-stir-fried-squid.jpg',
            ],

            // === DRINKS (Category 3 - Bar) ===
            [
                'category_id' => 3,
                'menu_name' => 'Saigon Premium',
                'menu_name_vi' => 'Bia Sài Gòn Đỏ (Export)',
                'menu_description' => 'Ice-cold Saigon Export Lager Beer bottle (355ml)',
                'menu_description_vi' => 'Bia Sài Gòn Đỏ ướp lạnh sảng khoái',
                'menu_price' => 25000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/45928-0w470h470_Bia_Saigon_Export_Lager_Beer_From_Vietnam-150x150.jpg',
                'local_file' => 'saigon-premium.jpg',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Corona Beer',
                'menu_name_vi' => 'Bia Corona Extra',
                'menu_description' => 'Chilled Corona Extra beer served with fresh lime wedge',
                'menu_description_vi' => 'Bia Corona nhập khẩu ướp lạnh phục vụ kèm lát chanh tươi',
                'menu_price' => 40000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/Corona-150x150.webp',
                'local_file' => 'corona-beer.webp',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Cocacola',
                'menu_name_vi' => 'Nước Ngọt Coca-Cola',
                'menu_description' => 'Chilled Coca-Cola Original (320ml can) with ice & lime',
                'menu_description_vi' => 'Lon Coca-Cola 320ml ướp lạnh kèm ly đá và chanh',
                'menu_price' => 20000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/nuoc_ngot_cocacola_vi_nguyen_ban_320_ml_5545f89b5d434c548a8bff6118a3ed49-150x150.jpg',
                'local_file' => 'cocacola.jpg',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Saigon Special Beer',
                'menu_name_vi' => 'Bia Sài Gòn Special (Sài Gòn Lùn)',
                'menu_description' => 'Chilled Saigon Special green bottle (330ml)',
                'menu_description_vi' => 'Bia Sài Gòn Special chai 330ml ướp lạnh đậm vị',
                'menu_price' => 30000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/bia-sai-gon-chai-330ml-cbb686a9-d903-4035-9e5b-214db2f03026-150x150.png',
                'local_file' => 'saigon-special-beer.png',
            ],
            [
                'category_id' => 3,
                'menu_name' => '7 Up',
                'menu_name_vi' => 'Nước Ngọt 7 Up',
                'menu_description' => 'Refreshing lemon-lime 7 Up can (320ml)',
                'menu_description_vi' => 'Nước ngọt 7 Up hương chanh mát lạnh (320ml)',
                'menu_price' => 20000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/0004178_7-up-can_500-150x150.png',
                'local_file' => '7-up.png',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Soda',
                'menu_name_vi' => 'Soda Schweppes',
                'menu_description' => 'Schweppes Club Soda can (330ml)',
                'menu_description_vi' => 'Nước khoáng có ga Soda Schweppes 330ml kèm chanh/đá',
                'menu_price' => 20000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/6-lon-soda-schweppes-330ml-202401091731049056-150x150.jpg',
                'local_file' => 'soda.jpg',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Tonic',
                'menu_name_vi' => 'Nước Tonic Schweppes',
                'menu_description' => 'Schweppes Tonic Water can (330ml)',
                'menu_description_vi' => 'Nước giải khát Tonic Schweppes lon 330ml',
                'menu_price' => 20000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/soda-schweppes-tonic-330ml-2-700x467-1-150x150.jpg',
                'local_file' => 'tonic.jpg',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Water',
                'menu_name_vi' => 'Nước Suối Tinh Khiết',
                'menu_description' => 'Bottled pure mineral water (500ml)',
                'menu_description_vi' => 'Nước suối đóng chai 500ml (ướp lạnh hoặc thường)',
                'menu_price' => 10000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/10100995__nuoc_suoi_aquafina_500ml_chai_23249e397601447daa01bfa350fa66c1_1024x1024-150x150.webp',
                'local_file' => 'water.webp',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Hot Coffee',
                'menu_name_vi' => 'Cà Phê Đen (Nóng / Đá)',
                'menu_description' => 'Traditional Vietnamese drip black coffee (Hot or Iced)',
                'menu_description_vi' => 'Cà phê đen nguyên chất pha phin truyền thống (Nóng hoặc Đá)',
                'menu_price' => 30000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/do-ca-phe-den-vao-sua-nong-150x150.jpg',
                'local_file' => 'hot-coffee.jpg',
            ],
            [
                'category_id' => 3,
                'menu_name' => 'Hot Coffee with Milk',
                'menu_name_vi' => 'Cà Phê Sữa (Nóng / Đá)',
                'menu_description' => 'Vietnamese drip coffee with rich condensed milk (Hot or Iced)',
                'menu_description_vi' => 'Cà phê phin đậm đà kết hợp sữa đặc thơm béo (Nóng hoặc Đá)',
                'menu_price' => 35000,
                'printer_station' => 'bar',
                'remote_img' => 'https://bamboorestaurant.vn/wp-content/uploads/2014/07/condensed-milk-coffee-ca-phe-sua-dac-nong-20231116165619_6555e74304998-150x150.webp',
                'local_file' => 'hot-coffee-milk.webp',
            ],

            // === JUICE (Category 4 - Bar - 5 Sample Phu Quoc Tropical Drinks) ===
            [
                'category_id' => 4,
                'menu_name' => 'Fresh Phu Quoc Coconut',
                'menu_name_vi' => 'Dừa Tươi Phú Quốc Nguyên Trái',
                'menu_description' => 'Whole chilled young island coconut, naturally sweet & refreshing on the beach',
                'menu_description_vi' => 'Dừa xiêm Phú Quốc nguyên trái ướp lạnh mát ngọt tự nhiên bên bãi cát Ông Lang',
                'menu_price' => 40000,
                'printer_station' => 'bar',
                'remote_img' => null,
                'local_file' => 'fresh-coconut.png',
                'rgb' => [45, 90, 39],
            ],
            [
                'category_id' => 4,
                'menu_name' => 'Fresh Orange Juice',
                'menu_name_vi' => 'Nước Ép Cam Tươi Nguyên Chất',
                'menu_description' => 'Freshly squeezed sweet oranges rich in Vitamin C',
                'menu_description_vi' => 'Nước cam vắt tươi 100% nguyên chất giàu Vitamin C',
                'menu_price' => 45000,
                'printer_station' => 'bar',
                'remote_img' => null,
                'local_file' => 'orange-juice.png',
                'rgb' => [231, 111, 81],
            ],
            [
                'category_id' => 4,
                'menu_name' => 'Fresh Pineapple Juice',
                'menu_name_vi' => 'Nước Ép Dứa (Thơm) Tươi',
                'menu_description' => 'Cold-pressed tropical pineapple juice, sweet & tangy',
                'menu_description_vi' => 'Nước ép dứa tươi nhiệt đới thơm lừng, chua ngọt dịu mát',
                'menu_price' => 40000,
                'printer_station' => 'bar',
                'remote_img' => null,
                'local_file' => 'pineapple-juice.png',
                'rgb' => [212, 163, 89],
            ],
            [
                'category_id' => 4,
                'menu_name' => 'Fresh Watermelon Juice',
                'menu_name_vi' => 'Nước Ép Dưa Hấu Đỏ',
                'menu_description' => 'Chilled fresh watermelon juice — ultimate beachside thirst quencher',
                'menu_description_vi' => 'Nước ép dưa hấu đỏ tươi mát lạnh giải nhiệt tức thì',
                'menu_price' => 40000,
                'printer_station' => 'bar',
                'remote_img' => null,
                'local_file' => 'watermelon-juice.png',
                'rgb' => [158, 42, 43],
            ],
            [
                'category_id' => 4,
                'menu_name' => 'Phu Quoc Mango Smoothie',
                'menu_name_vi' => 'Sinh Tố Xoài Cát Chín',
                'menu_description' => 'Creamy blended ripe island mango smoothie with ice',
                'menu_description_vi' => 'Sinh tố xoài chín xay mịn thơm ngọt, sánh mịn mát lạnh',
                'menu_price' => 50000,
                'printer_station' => 'bar',
                'remote_img' => null,
                'local_file' => 'mango-smoothie.png',
                'rgb' => [244, 162, 97],
            ],
        ];

        $ctx = stream_context_create([
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
            'http' => ['user_agent' => 'Mozilla/5.0', 'timeout' => 8],
        ]);

        $menuDir = public_path('images/bamboo/menus');

        foreach ($menusData as $idx => $item) {
            $localPath = $menuDir . DIRECTORY_SEPARATOR . $item['local_file'];
            $publicUrl = '/images/bamboo/menus/' . $item['local_file'];

            if (!File::exists($localPath)) {
                $downloaded = false;
                if (!empty($item['remote_img'])) {
                    $fullUrl = str_replace('-150x150', '', $item['remote_img']);
                    $raw = @file_get_contents($fullUrl, false, $ctx);
                    if (!$raw) {
                        $raw = @file_get_contents($item['remote_img'], false, $ctx);
                    }
                    if ($raw) {
                        File::put($localPath, $raw);
                        $downloaded = true;
                    }
                }

                if (!$downloaded && function_exists('imagecreatetruecolor')) {
                    $im = imagecreatetruecolor(500, 500);
                    $rgb = $item['rgb'] ?? [158, 42, 43];
                    $bg = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
                    $gold = imagecolorallocate($im, 250, 246, 240);
                    $accent = imagecolorallocate($im, min(255, $rgb[0] + 35), min(255, $rgb[1] + 35), min(255, $rgb[2] + 35));
                    imagefilledrectangle($im, 0, 0, 500, 500, $bg);
                    imagefilledellipse($im, 250, 210, 220, 220, $accent);
                    imageellipse($im, 250, 210, 240, 240, $gold);
                    imagestring($im, 5, 135, 360, strtoupper($item['menu_name']), $gold);
                    imagestring($im, 4, 155, 395, 'BAMBOO PHU QUOC', $gold);
                    imagepng($im, $localPath);
                    imagedestroy($im);
                }
            }

            $menuId = $idx + 1;
            DB::table('menus')->insert([
                'menu_id' => $menuId,
                'menu_name' => $item['menu_name'],
                'menu_name_vi' => $item['menu_name_vi'],
                'menu_description' => $item['menu_description'],
                'menu_description_vi' => $item['menu_description_vi'],
                'menu_price' => $item['menu_price'],
                'minimum_qty' => 1,
                'menu_status' => 1,
                'printer_station' => $item['printer_station'],
                'image_url' => $publicUrl,
                'menu_priority' => $menuId,
                'order_restriction' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('menu_categories')->insert([
                'menu_id' => $menuId,
                'category_id' => $item['category_id'],
            ]);

            DB::table('locationables')->insert([
                'location_id' => 1,
                'locationable_id' => $menuId,
                'locationable_type' => 'menus',
            ]);

            // Attach image to TastyIgniter Media library so Admin thumbnails work natively
            if (File::exists($localPath)) {
                try {
                    $menuModel = Menu::find($menuId);
                    if ($menuModel) {
                        $media = $menuModel->newMediaInstance();
                        $media->addFromFile($localPath, 'thumb');
                        $media->save();
                    }
                } catch (\Throwable $e) {
                    // Fallback to image_url column if media disk fails
                }
            }
        }
    }
}
