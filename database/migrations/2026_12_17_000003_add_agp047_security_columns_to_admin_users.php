<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_users')) {
            return;
        }

        Schema::table('admin_users', function (Blueprint $table): void {
            if (!Schema::hasColumn('admin_users', 'api_token_expires_at')) {
                $table->timestamp('api_token_expires_at')->nullable()->after('api_token');
            }
            if (!Schema::hasColumn('admin_users', 'pin_failed_attempts')) {
                $table->unsignedSmallInteger('pin_failed_attempts')->default(0)->after('pin_code');
            }
            if (!Schema::hasColumn('admin_users', 'pin_locked_until')) {
                $table->timestamp('pin_locked_until')->nullable()->after('pin_failed_attempts');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('admin_users')) {
            return;
        }

        Schema::table('admin_users', function (Blueprint $table): void {
            foreach (['pin_locked_until', 'pin_failed_attempts', 'api_token_expires_at'] as $col) {
                if (Schema::hasColumn('admin_users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
