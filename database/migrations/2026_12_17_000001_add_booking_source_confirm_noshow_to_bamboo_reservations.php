<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('bamboo_reservations')) {
            return;
        }

        Schema::table('bamboo_reservations', function (Blueprint $table): void {
            if (!Schema::hasColumn('bamboo_reservations', 'source')) {
                $table->string('source', 20)->nullable()->default('website')->after('status');
            }
            if (!Schema::hasColumn('bamboo_reservations', 'confirmed_at')) {
                $table->dateTime('confirmed_at')->nullable()->after('source');
            }
            if (!Schema::hasColumn('bamboo_reservations', 'confirmed_by')) {
                $table->integer('confirmed_by')->nullable()->after('confirmed_at');
            }
            if (!Schema::hasColumn('bamboo_reservations', 'no_show_at')) {
                $table->dateTime('no_show_at')->nullable()->after('confirmed_by');
            }
        });

        DB::table('bamboo_reservations')
            ->where(function ($q): void {
                $q->whereNull('source')->orWhere('source', '');
            })
            ->update(['source' => 'website']);
    }

    public function down(): void
    {
        if (!Schema::hasTable('bamboo_reservations')) {
            return;
        }

        $cols = array_values(array_filter(
            ['no_show_at', 'confirmed_by', 'confirmed_at', 'source'],
            static fn (string $c): bool => Schema::hasColumn('bamboo_reservations', $c)
        ));

        if ($cols !== []) {
            Schema::table('bamboo_reservations', function (Blueprint $table) use ($cols): void {
                $table->dropColumn($cols);
            });
        }
    }
};
