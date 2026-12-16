<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('menus') || !Schema::hasTable('menu_categories')) {
            return;
        }

        $now = now();

        // 1. Ensure category "Dịch vụ khác" exists and routes strictly to station 'none'
        $svcCat = DB::table('categories')
            ->where('name', 'Dịch vụ khác')
            ->orWhere('name_vi', 'Dịch vụ khác')
            ->orderBy('category_id')
            ->first();

        if ($svcCat) {
            $svcCatId = (int) $svcCat->category_id;
            $catUpd = ['printer_station' => 'none', 'status' => 1];
            if (Schema::hasColumn('categories', 'name_vi') && empty($svcCat->name_vi)) {
                $catUpd['name_vi'] = 'Dịch vụ khác';
            }
            if (Schema::hasColumn('categories', 'updated_at')) {
                $catUpd['updated_at'] = $now;
            }
            DB::table('categories')->where('category_id', $svcCatId)->update($catUpd);
        } else {
            $catIns = [
                'name' => 'Dịch vụ khác',
                'printer_station' => 'none',
                'status' => 1,
                'priority' => 99,
            ];
            if (Schema::hasColumn('categories', 'name_vi')) {
                $catIns['name_vi'] = 'Dịch vụ khác';
            }
            if (Schema::hasColumn('categories', 'created_at')) {
                $catIns['created_at'] = $now;
            }
            if (Schema::hasColumn('categories', 'updated_at')) {
                $catIns['updated_at'] = $now;
            }
            $svcCatId = (int) DB::table('categories')->insertGetId($catIns);
        }

        // Helper to filter insert/update columns safely against actual DB schema
        $filterMenuCols = static function (array $data): array {
            $out = [];
            foreach ($data as $k => $v) {
                if (Schema::hasColumn('menus', $k)) {
                    $out[$k] = $v;
                }
            }
            return $out;
        };

        // 2. Rename menu_id 68 to "Ghế tắm nắng có nệm" (100.000 d stays unchanged), EN "Sunbed with mattress", station 'none'
        $m68 = DB::table('menus')->where('menu_id', 68)->first();
        if ($m68) {
            DB::table('menus')->where('menu_id', 68)->update($filterMenuCols([
                'menu_name' => 'Sunbed with mattress',
                'menu_name_vi' => 'Ghế tắm nắng có nệm',
                'shorthand_aliases' => 'gtn, ghe co nem, ghe tam nang, sunbed',
                'printer_station' => 'none',
                'menu_status' => 1,
                'updated_at' => $now,
            ]));
        } else {
            DB::table('menus')->insert($filterMenuCols([
                'menu_id' => 68,
                'menu_name' => 'Sunbed with mattress',
                'menu_name_vi' => 'Ghế tắm nắng có nệm',
                'shorthand_aliases' => 'gtn, ghe co nem, ghe tam nang, sunbed',
                'menu_description' => '',
                'menu_description_vi' => 'Ghế tắm nắng có nệm trên bãi biển',
                'ingredients_vi' => '',
                'ingredients_en' => '',
                'prep_time_minutes' => 0,
                'serving_size_vi' => '1 lượt',
                'serving_size_en' => '1 rental',
                'highlight_tag_vi' => '',
                'highlight_tag_en' => '',
                'menu_price' => 100000,
                'minimum_qty' => 1,
                'menu_status' => 1,
                'is_sold_out' => 0,
                'printer_station' => 'none',
                'image_url' => '/images/bamboo/bamboo-logo.png',
                'menu_priority' => 91,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
        $hasLink68 = DB::table('menu_categories')->where('menu_id', 68)->where('category_id', $svcCatId)->exists();
        if (!$hasLink68) {
            DB::table('menu_categories')->where('menu_id', 68)->delete();
            DB::table('menu_categories')->insert(['menu_id' => 68, 'category_id' => $svcCatId]);
        }

        // 3. Add 3 owner-priced service items in category "Dịch vụ khác" (station 'none')
        $newItems = [
            [
                'menu_name_vi' => 'Ghế tắm nắng không nệm',
                'menu_name' => 'Sunbed without mattress',
                'menu_price' => 50000,
                'shorthand_aliases' => 'gtnkm, ghe khong nem, sunbed',
                'menu_description_vi' => 'Ghế tắm nắng không nệm trên bãi biển',
                'menu_priority' => 92,
            ],
            [
                'menu_name_vi' => 'Thuê SUP',
                'menu_name' => 'SUP rental',
                'menu_price' => 100000,
                'shorthand_aliases' => 'sup, thue sup, cheo sup',
                'menu_description_vi' => 'Dịch vụ thuê ván chèo đứng SUP tại bãi biển Ông Lang',
                'menu_priority' => 93,
            ],
            [
                'menu_name_vi' => 'Khăn tắm',
                'menu_name' => 'Towel',
                'menu_price' => 20000,
                'shorthand_aliases' => 'khan, khan tam, towel',
                'menu_description_vi' => 'Dịch vụ khăn tắm bãi biển',
                'menu_priority' => 94,
            ],
        ];

        foreach ($newItems as $item) {
            $existing = DB::table('menus')->where('menu_name_vi', $item['menu_name_vi'])->first();
            if ($existing) {
                $menuId = (int) $existing->menu_id;
                DB::table('menus')->where('menu_id', $menuId)->update($filterMenuCols([
                    'menu_name' => $item['menu_name'],
                    'shorthand_aliases' => $item['shorthand_aliases'],
                    'printer_station' => 'none',
                    'menu_status' => 1,
                    'updated_at' => $now,
                ]));
            } else {
                $menuId = (int) DB::table('menus')->insertGetId($filterMenuCols([
                    'menu_name' => $item['menu_name'],
                    'menu_name_vi' => $item['menu_name_vi'],
                    'shorthand_aliases' => $item['shorthand_aliases'],
                    'menu_description' => '',
                    'menu_description_vi' => $item['menu_description_vi'],
                    'ingredients_vi' => '',
                    'ingredients_en' => '',
                    'prep_time_minutes' => 0,
                    'serving_size_vi' => '1 lượt',
                    'serving_size_en' => '1 rental',
                    'highlight_tag_vi' => '',
                    'highlight_tag_en' => '',
                    'menu_price' => $item['menu_price'],
                    'minimum_qty' => 1,
                    'menu_status' => 1,
                    'is_sold_out' => 0,
                    'printer_station' => 'none',
                    'image_url' => '/images/bamboo/bamboo-logo.png',
                    'menu_priority' => $item['menu_priority'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            if (!DB::table('menu_categories')->where('menu_id', $menuId)->where('category_id', $svcCatId)->exists()) {
                DB::table('menu_categories')->where('menu_id', $menuId)->delete();
                DB::table('menu_categories')->insert(['menu_id' => $menuId, 'category_id' => $svcCatId]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }
        $added = DB::table('menus')
            ->whereIn('menu_name_vi', ['Ghế tắm nắng không nệm', 'Thuê SUP', 'Khăn tắm'])
            ->pluck('menu_id')
            ->all();
        if ($added) {
            if (Schema::hasTable('menu_categories')) {
                DB::table('menu_categories')->whereIn('menu_id', $added)->delete();
            }
            DB::table('menus')->whereIn('menu_id', $added)->delete();
        }
        DB::table('menus')->where('menu_id', 68)->update([
            'menu_name' => 'Sunbed',
            'menu_name_vi' => 'Ghế tắm nắng',
            'printer_station' => 'kitchen',
        ]);
        if (Schema::hasTable('categories')) {
            DB::table('categories')->where('name', 'Dịch vụ khác')->update(['printer_station' => 'kitchen']);
        }
    }
};
