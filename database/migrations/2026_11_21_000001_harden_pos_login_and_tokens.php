<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admin_users') && !Schema::hasColumn('admin_users', 'pos_pin_hash')) {
            Schema::table('admin_users', function (Blueprint $table): void {
                $table->string('pos_pin_hash', 255)->nullable()->after('pin_code');
            });
        }

        // Hash every existing plaintext PIN into pos_pin_hash, then empty pin_code (do not drop column).
        if (Schema::hasTable('admin_users') && Schema::hasColumn('admin_users', 'pin_code') && Schema::hasColumn('admin_users', 'pos_pin_hash')) {
            $usersWithPin = DB::table('admin_users')
                ->whereNotNull('pin_code')
                ->where('pin_code', '!=', '')
                ->select('user_id', 'pin_code', 'pos_pin_hash')
                ->get();

            foreach ($usersWithPin as $u) {
                $plainPin = trim((string) $u->pin_code);
                if ($plainPin !== '') {
                    DB::table('admin_users')
                        ->where('user_id', $u->user_id)
                        ->update([
                            'pos_pin_hash' => Hash::make($plainPin),
                            'pin_code' => null,
                        ]);
                }
            }
        }

        // Invalidate all legacy non-expiring api_token values.
        if (Schema::hasTable('admin_users') && Schema::hasColumn('admin_users', 'api_token')) {
            DB::table('admin_users')
                ->whereNotNull('api_token')
                ->update(['api_token' => null]);
        }

        // Create hashed, expiring staff session tokens table.
        if (!Schema::hasTable('bamboo_staff_tokens')) {
            Schema::create('bamboo_staff_tokens', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at')->index();
                $table->timestamp('last_used_at')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }

        // Create failed login audit table.
        if (!Schema::hasTable('bamboo_login_attempts')) {
            Schema::create('bamboo_login_attempts', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('ip_address', 45)->index();
                $table->string('mode', 20)->default('pin');
                $table->string('reason', 64);
                $table->timestamp('attempted_at')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bamboo_login_attempts');
        Schema::dropIfExists('bamboo_staff_tokens');

        if (Schema::hasTable('admin_users') && Schema::hasColumn('admin_users', 'pos_pin_hash')) {
            Schema::table('admin_users', function (Blueprint $table): void {
                $table->dropColumn('pos_pin_hash');
            });
        }
    }
};
