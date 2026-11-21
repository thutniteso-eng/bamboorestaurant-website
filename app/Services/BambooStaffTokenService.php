<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

class BambooStaffTokenService
{
    public const TOKEN_TTL_HOURS = 16;
    public const USER_MAX_ATTEMPTS = 5;
    public const IP_MAX_ATTEMPTS = 20;
    public const DECAY_SECONDS = 900; // 15 minutes

    public static function userLockKey(int $userId): string
    {
        return "pos_login_user:{$userId}";
    }

    public static function ipLockKey(string $ip): string
    {
        return "pos_login_ip:{$ip}";
    }

    public static function clearUserLock(int $userId): void
    {
        RateLimiter::clear(self::userLockKey($userId));
    }

    public static function isUserLocked(int $userId): bool
    {
        return RateLimiter::tooManyAttempts(self::userLockKey($userId), self::USER_MAX_ATTEMPTS);
    }

    public static function userLockRemainingMinutes(int $userId): int
    {
        $seconds = RateLimiter::availableIn(self::userLockKey($userId));
        return (int) max(1, ceil($seconds / 60));
    }

    public static function isIpLocked(string $ip): bool
    {
        return RateLimiter::tooManyAttempts(self::ipLockKey($ip), self::IP_MAX_ATTEMPTS);
    }

    public static function ipLockRemainingMinutes(string $ip): int
    {
        $seconds = RateLimiter::availableIn(self::ipLockKey($ip));
        return (int) max(1, ceil($seconds / 60));
    }

    public static function recordFailedAttempt(?int $userId, string $ip, string $mode, string $reason): void
    {
        if ($userId !== null && $userId > 0) {
            RateLimiter::hit(self::userLockKey($userId), self::DECAY_SECONDS);
        }
        RateLimiter::hit(self::ipLockKey($ip), self::DECAY_SECONDS);

        if (Schema::hasTable('bamboo_login_attempts')) {
            DB::table('bamboo_login_attempts')->insert([
                'user_id' => ($userId !== null && $userId > 0) ? $userId : null,
                'ip_address' => substr($ip, 0, 45),
                'mode' => substr($mode, 0, 20),
                'reason' => substr($reason, 0, 64),
                'attempted_at' => now(),
            ]);
        }
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function issueToken(int $userId, ?string $ip = null): string
    {
        $plainToken = bin2hex(random_bytes(32));
        $hash = self::hashToken($plainToken);
        $now = now();

        DB::table('bamboo_staff_tokens')->insert([
            'user_id' => $userId,
            'token_hash' => $hash,
            'expires_at' => $now->copy()->addHours(self::TOKEN_TTL_HOURS),
            'last_used_at' => $now,
            'ip_address' => $ip ? substr($ip, 0, 45) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $plainToken;
    }

    /**
     * Resolve active staff user_id strictly from X-Bamboo-Token header (never from URL ?token=).
     */
    public static function resolveUserIdFromRequest(Request $request): ?int
    {
        $plainToken = trim((string) $request->header('X-Bamboo-Token', ''));
        if ($plainToken === '') {
            return null;
        }

        if (!Schema::hasTable('bamboo_staff_tokens')) {
            return null;
        }

        $hash = self::hashToken($plainToken);
        $record = DB::table('bamboo_staff_tokens')
            ->where('token_hash', $hash)
            ->first();

        if (!$record) {
            return null;
        }

        if (strtotime((string) $record->expires_at) <= time()) {
            DB::table('bamboo_staff_tokens')->where('id', $record->id)->delete();
            return null;
        }

        $isActive = DB::table('admin_users')
            ->where('user_id', $record->user_id)
            ->where('status', 1)
            ->exists();

        if (!$isActive) {
            return null;
        }

        DB::table('bamboo_staff_tokens')
            ->where('id', $record->id)
            ->update(['last_used_at' => now()]);

        return (int) $record->user_id;
    }

    public static function revokeToken(?string $plainToken): bool
    {
        $token = trim((string) $plainToken);
        if ($token === '' || !Schema::hasTable('bamboo_staff_tokens')) {
            return false;
        }

        return DB::table('bamboo_staff_tokens')
            ->where('token_hash', self::hashToken($token))
            ->delete() > 0;
    }

    public static function revokeAllForUser(int $userId): void
    {
        if (Schema::hasTable('bamboo_staff_tokens')) {
            DB::table('bamboo_staff_tokens')->where('user_id', $userId)->delete();
        }
    }
}
