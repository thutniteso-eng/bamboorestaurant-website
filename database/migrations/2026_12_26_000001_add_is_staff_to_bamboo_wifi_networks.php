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
        if (!Schema::hasTable('bamboo_wifi_networks')) {
            return;
        }

        if (!Schema::hasColumn('bamboo_wifi_networks', 'is_staff')) {
            Schema::table('bamboo_wifi_networks', function (Blueprint $table): void {
                $table->boolean('is_staff')->default(false)->after('is_active');
            });
        }

        DB::table('bamboo_wifi_networks')
            ->where(function ($q): void {
                $q->whereRaw("LOWER(COALESCE(name, '')) LIKE ?", ['%staff%'])
                    ->orWhereRaw("LOWER(COALESCE(ssid, '')) LIKE ?", ['%staff%'])
                    ->orWhereRaw("LOWER(COALESCE(location, '')) LIKE ?", ['%staff%'])
                    ->orWhereRaw("LOWER(COALESCE(name, '')) LIKE ?", ['%nội bộ%'])
                    ->orWhereRaw("LOWER(COALESCE(ssid, '')) LIKE ?", ['%nội bộ%'])
                    ->orWhereRaw("LOWER(COALESCE(location, '')) LIKE ?", ['%nội bộ%']);
            })
            ->update(['is_staff' => 1]);
    }

    public function down(): void
    {
        if (Schema::hasTable('bamboo_wifi_networks') && Schema::hasColumn('bamboo_wifi_networks', 'is_staff')) {
            Schema::table('bamboo_wifi_networks', function (Blueprint $table): void {
                $table->dropColumn('is_staff');
            });
        }
    }
};
