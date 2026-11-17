<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bamboo_reservations')) {
            Schema::table('bamboo_reservations', function (Blueprint $table) {
                if (!Schema::hasColumn('bamboo_reservations', 'locale')) {
                    $table->string('locale', 10)->default('en')->after('notes');
                }
                if (!Schema::hasColumn('bamboo_reservations', 'thank_you_sent_at')) {
                    $table->timestamp('thank_you_sent_at')->nullable()->after('email_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bamboo_reservations')) {
            Schema::table('bamboo_reservations', function (Blueprint $table) {
                if (Schema::hasColumn('bamboo_reservations', 'locale')) {
                    $table->dropColumn('locale');
                }
                if (Schema::hasColumn('bamboo_reservations', 'thank_you_sent_at')) {
                    $table->dropColumn('thank_you_sent_at');
                }
            });
        }
    }
};
