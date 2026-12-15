<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bamboo_table_sessions') && !Schema::hasColumn('bamboo_table_sessions', 'bill_lang')) {
            Schema::table('bamboo_table_sessions', function (Blueprint $table): void {
                $table->string('bill_lang', 10)->nullable()->after('payment_method');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bamboo_table_sessions') && Schema::hasColumn('bamboo_table_sessions', 'bill_lang')) {
            Schema::table('bamboo_table_sessions', function (Blueprint $table): void {
                $table->dropColumn('bill_lang');
            });
        }
    }
};
