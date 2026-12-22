<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('menus') && !Schema::hasColumn('menus', 'sold_out_at')) {
            Schema::table('menus', function (Blueprint $table): void {
                $table->timestamp('sold_out_at')->nullable()->after('is_sold_out');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menus') && Schema::hasColumn('menus', 'sold_out_at')) {
            Schema::table('menus', function (Blueprint $table): void {
                $table->dropColumn('sold_out_at');
            });
        }
    }
};
