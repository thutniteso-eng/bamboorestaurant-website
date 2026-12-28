<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('bamboo_quick_services')) {
            Schema::create('bamboo_quick_services', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('menu_id')->nullable()->unique();
                $table->string('name', 120);
                $table->decimal('price', 12, 2)->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->integer('sort_order')->default(0);
                $table->string('created_by_name', 120)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bamboo_quick_service_refs')) {
            Schema::create('bamboo_quick_service_refs', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('client_ref', 80)->unique();
                $table->unsignedBigInteger('session_id')->nullable()->index();
                $table->longText('result_json');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('bamboo_bill_events')) {
            Schema::create('bamboo_bill_events', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('session_id')->index();
                $table->string('action', 40);
                $table->string('performed_by_name', 120);
                $table->unsignedBigInteger('performed_by_user_id')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        $now = now();

        // Seed quick services from service category (station = 'none' or 'Dịch vụ khác')
        if (Schema::hasTable('categories') && Schema::hasTable('menus') && Schema::hasTable('menu_categories')) {
            $serviceCatIds = DB::table('categories')
                ->where('printer_station', 'none')
                ->orWhere('name', 'Dịch vụ khác')
                ->orWhere('name_vi', 'Dịch vụ khác')
                ->pluck('category_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $sortOrder = (int) DB::table('bamboo_quick_services')->max('sort_order');
            if (!empty($serviceCatIds)) {
                $serviceMenus = DB::table('menus')
                    ->join('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
                    ->whereIn('menu_categories.category_id', $serviceCatIds)
                    ->orderBy('menus.menu_priority')
                    ->orderBy('menus.menu_id')
                    ->select(['menus.menu_id', 'menus.menu_name', 'menus.menu_name_vi', 'menus.menu_price'])
                    ->get();

                $seenMenuIds = [];
                foreach ($serviceMenus as $m) {
                    $menuId = (int) $m->menu_id;
                    if (isset($seenMenuIds[$menuId])) {
                        continue;
                    }
                    $seenMenuIds[$menuId] = true;

                    $exists = DB::table('bamboo_quick_services')->where('menu_id', $menuId)->exists();
                    if ($exists) {
                        continue;
                    }

                    $sortOrder += 10;
                    $displayName = trim((string) ($m->menu_name_vi ?: $m->menu_name));
                    if ($displayName === '') {
                        $displayName = 'Dịch vụ #' . $menuId;
                    }
                    $priceVal = (float) ($m->menu_price ?? 0);

                    DB::table('bamboo_quick_services')->insert([
                        'menu_id' => $menuId,
                        'name' => mb_substr($displayName, 0, 120, 'UTF-8'),
                        'price' => $priceVal > 0 ? $priceVal : null,
                        'is_enabled' => 1,
                        'sort_order' => $sortOrder,
                        'created_by_name' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // Also seed "Massage" and "Thuốc lá" (menu_id null, price null = ask)
            foreach (['Massage', 'Thuốc lá'] as $extraName) {
                $exists = DB::table('bamboo_quick_services')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($extraName, 'UTF-8')])
                    ->exists();
                if (!$exists) {
                    $sortOrder += 10;
                    DB::table('bamboo_quick_services')->insert([
                        'menu_id' => null,
                        'name' => $extraName,
                        'price' => null,
                        'is_enabled' => 1,
                        'sort_order' => $sortOrder,
                        'created_by_name' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Seed hidden "Khách lẻ" holder row in dining_tables
        if (Schema::hasTable('dining_tables')) {
            $existingWalkIn = DB::table('dining_tables')->where('table_code', 'KHACHLE')->first();
            $walkInData = [
                'dining_area_id' => 1,
                'dining_section_id' => 1,
                'name' => 'Khách lẻ',
                'table_code' => 'KHACHLE',
                'qr_token' => 'khachle-internal',
                'zone_code' => 'walk_in',
                'zone_name' => 'Khách lẻ',
                'current_status' => 'available',
                'shape' => 'round',
                'min_capacity' => 1,
                'max_capacity' => 1,
                'extra_capacity' => 0,
                'is_combo' => 0,
                'is_enabled' => 0,
                'priority' => 9999,
                'updated_at' => $now,
            ];

            $filtered = [];
            foreach ($walkInData as $col => $val) {
                if (Schema::hasColumn('dining_tables', $col)) {
                    $filtered[$col] = $val;
                }
            }

            if ($existingWalkIn) {
                DB::table('dining_tables')->where('id', $existingWalkIn->id)->update([
                    'name' => 'Khách lẻ',
                    'is_enabled' => 0,
                    ...array_intersect_key($filtered, array_flip(['zone_code', 'zone_name', 'updated_at'])),
                ]);
            } else {
                if (Schema::hasColumn('dining_tables', 'created_at')) {
                    $filtered['created_at'] = $now;
                }
                DB::table('dining_tables')->insert($filtered);
            }
        }
    }

    public function down(): void
    {
        // Additive migration: keep data safe
    }
};
