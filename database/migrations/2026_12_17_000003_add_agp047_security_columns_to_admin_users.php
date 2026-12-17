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

        // R1: Bound pre-existing non-relay staff tokens to release time + 16h so none remain valid indefinitely.
        // Relay account (lowest-role username containing 'relay') stays NULL (non-expiring).
        $relayUname = strtolower(trim((string) env('BAMBOO_RELAY_USERNAME', 'print_relay')));
        DB::table('admin_users')
            ->whereNotNull('api_token')
            ->where('api_token', '!=', '')
            ->whereNull('api_token_expires_at')
            ->where(function ($q) use ($relayUname): void {
                $q->whereNull('username')
                    ->orWhere(function ($q2) use ($relayUname): void {
                        $q2->whereRaw("LOWER(username) NOT LIKE '%relay%'");
                        if ($relayUname !== '') {
                            $q2->whereRaw('LOWER(username) != ?', [$relayUname]);
                        }
                    });
            })
            ->update([
                'api_token_expires_at' => now()->addHours(16),
                'updated_at' => now(),
            ]);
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
