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
        if (Schema::hasTable('bamboo_reservations')) {
            Schema::table('bamboo_reservations', function (Blueprint $table): void {
                if (!Schema::hasColumn('bamboo_reservations', 'adults')) {
                    $table->unsignedSmallInteger('adults')->nullable()->after('guest_count');
                }
                if (!Schema::hasColumn('bamboo_reservations', 'kids')) {
                    $table->unsignedSmallInteger('kids')->default(0)->after('adults');
                }
                if (!Schema::hasColumn('bamboo_reservations', 'deposit_reason')) {
                    $table->string('deposit_reason', 180)->nullable()->after('deposit_status');
                }
                if (!Schema::hasColumn('bamboo_reservations', 'deposit_unit_amount')) {
                    $table->decimal('deposit_unit_amount', 12, 2)->default(0)->after('deposit_amount');
                }
            });
        }

        // Seed default event deposit config and ensure legacy beach_sunset deposit is off
        if (Schema::hasTable('bamboo_cms_settings')) {
            $defaultEvents = json_encode([
                [
                    'name' => 'Giáng Sinh & Năm mới 2026',
                    'dates' => ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01'],
                    'time_start' => '17:00',
                    'time_end' => '22:00',
                    'amount_per_adult' => 500000,
                    'free_kids_under_age' => 12,
                    'enabled' => true,
                ],
            ], JSON_UNESCAPED_UNICODE);

            $exists = DB::table('bamboo_cms_settings')->where('key', 'deposit_events_json')->exists();
            if (!$exists) {
                DB::table('bamboo_cms_settings')->insert([
                    'key' => 'deposit_events_json',
                    'value' => $defaultEvents,
                    'group' => 'website',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('bamboo_cms_settings')->updateOrInsert(
                ['key' => 'deposit_enabled'],
                ['value' => '0', 'group' => 'website', 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bamboo_reservations')) {
            Schema::table('bamboo_reservations', function (Blueprint $table): void {
                foreach (['deposit_unit_amount', 'deposit_reason', 'kids', 'adults'] as $col) {
                    if (Schema::hasColumn('bamboo_reservations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
