<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('bamboo_reservations')) {
            return;
        }

        Schema::table('bamboo_reservations', function (Blueprint $table): void {
            if (!Schema::hasColumn('bamboo_reservations', 'confirmation_email_sent_at')) {
                $afterCol = Schema::hasColumn('bamboo_reservations', 'email_status') ? 'email_status' : 'notes';
                $table->timestamp('confirmation_email_sent_at')->nullable()->after($afterCol);
            }
            if (!Schema::hasColumn('bamboo_reservations', 'whatsapp_opened_at')) {
                $afterCol = Schema::hasColumn('bamboo_reservations', 'confirmation_email_sent_at')
                    ? 'confirmation_email_sent_at'
                    : 'email_status';
                $table->timestamp('whatsapp_opened_at')->nullable()->after($afterCol);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('bamboo_reservations')) {
            return;
        }

        Schema::table('bamboo_reservations', function (Blueprint $table): void {
            $cols = [];
            if (Schema::hasColumn('bamboo_reservations', 'confirmation_email_sent_at')) {
                $cols[] = 'confirmation_email_sent_at';
            }
            if (Schema::hasColumn('bamboo_reservations', 'whatsapp_opened_at')) {
                $cols[] = 'whatsapp_opened_at';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
