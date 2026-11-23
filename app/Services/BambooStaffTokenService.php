<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class BambooStaffTokenService
{
    public const TOKEN_TTL_HOURS = 16;
    public const USER_MAX_ATTEMPTS = 5;
    public const DECAY_SECONDS = 300; // 5 minutes (Owner decision 2026-11-22)
    public const PAGE_COOKIE_NAME = 'bamboo_pos_token';

    public static function userLockKey(int $userId): string
    {
        return "pos_login_user:{$userId}";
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

    public static function recordFailedAttempt(?int $userId, string $ip, string $mode, string $reason, bool $applyUserLock = true): void
    {
        if ($applyUserLock && $userId !== null && $userId > 0) {
            RateLimiter::hit(self::userLockKey($userId), self::DECAY_SECONDS);
        }

        try {
            DB::table('bamboo_login_attempts')->insert([
                'user_id' => ($userId !== null && $userId > 0) ? $userId : null,
                'ip_address' => substr($ip, 0, 45),
                'mode' => substr($mode, 0, 20),
                'reason' => substr($reason, 0, 64),
                'attempted_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Do not fail login response if audit table is unavailable in a minimal test.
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

    public static function makePageCookie(string $plainToken): SymfonyCookie
    {
        return Cookie::make(
            self::PAGE_COOKIE_NAME,
            $plainToken,
            self::TOKEN_TTL_HOURS * 60,
            '/',
            null,
            true,   // Secure
            true,   // HttpOnly
            false,
            'strict' // SameSite=Strict
        );
    }

    public static function forgetPageCookie(): SymfonyCookie
    {
        return Cookie::forget(self::PAGE_COOKIE_NAME, '/');
    }

    /**
     * Resolve active staff user_id from a plaintext token (hash + expiry + status=1).
     */
    public static function resolveUserIdFromPlainToken(string $plainToken): ?int
    {
        $token = trim($plainToken);
        if ($token === '') {
            return null;
        }

        $hash = self::hashToken($token);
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

    /**
     * Resolve active staff user_id strictly from X-Bamboo-Token header (never URL ?token= or Bearer).
     */
    public static function resolveUserIdFromRequest(Request $request): ?int
    {
        $plainToken = trim((string) $request->header('X-Bamboo-Token', ''));
        return self::resolveUserIdFromPlainToken($plainToken);
    }

    /**
     * R1: Resolve active staff user_id from the HttpOnly page cookie (GET page routes ONLY).
     */
    public static function resolveUserIdFromPageCookie(Request $request): ?int
    {
        $plainToken = trim((string) $request->cookie(self::PAGE_COOKIE_NAME, ''));
        return self::resolveUserIdFromPlainToken($plainToken);
    }

    public static function revokeToken(?string $plainToken): bool
    {
        $token = trim((string) $plainToken);
        if ($token === '') {
            return false;
        }

        return DB::table('bamboo_staff_tokens')
            ->where('token_hash', self::hashToken($token))
            ->delete() > 0;
    }

    public static function revokeAllForUser(int $userId): void
    {
        DB::table('bamboo_staff_tokens')->where('user_id', $userId)->delete();
    }

    /**
     * R3b: Extract a candidate device token from either Authorization: Bearer or X-Bamboo-Token.
     */
    public static function extractDeviceTokenFromRequest(Request $request): string
    {
        $bearer = trim((string) ($request->bearerToken() ?? ''));
        if ($bearer !== '') {
            return $bearer;
        }
        return trim((string) $request->header('X-Bamboo-Token', ''));
    }

    /**
     * R3b/R3c: Resolve an active, non-revoked device token matching the required scope
     * and update last_used_at, last_ip, last_user_agent.
     */
    public static function resolveDeviceToken(Request $request, string $requiredScope = 'print_relay'): ?object
    {
        $plain = self::extractDeviceTokenFromRequest($request);
        if ($plain === '') {
            return null;
        }

        try {
            $row = DB::table('bamboo_device_tokens')
                ->where('token_hash', self::hashToken($plain))
                ->where('scope', $requiredScope)
                ->whereNull('revoked_at')
                ->first();
        } catch (\Throwable $e) {
            return null;
        }

        if (!$row) {
            return null;
        }

        DB::table('bamboo_device_tokens')
            ->where('id', $row->id)
            ->update([
                'last_used_at' => now(),
                'last_ip' => substr((string) ($request->ip() ?: ''), 0, 45),
                'last_user_agent' => substr((string) ($request->userAgent() ?: ''), 0, 255),
                'updated_at' => now(),
            ]);

        return $row;
    }

    /**
     * R3b: Check whether the request presents a valid (non-revoked) device token of any scope.
     * Used to return HTTP 403 when a valid device token is used on a non-relay endpoint.
     */
    public static function hasActiveDeviceToken(Request $request): bool
    {
        $plain = self::extractDeviceTokenFromRequest($request);
        if ($plain === '') {
            return false;
        }

        try {
            return DB::table('bamboo_device_tokens')
                ->where('token_hash', self::hashToken($plain))
                ->whereNull('revoked_at')
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * R3c: Issue a new device token (stores SHA-256 hash only; returns plaintext once).
     */
    public static function issueDeviceToken(string $label, string $scope = 'print_relay'): array
    {
        $plain = bin2hex(random_bytes(32));
        $now = now();
        $id = DB::table('bamboo_device_tokens')->insertGetId([
            'label' => substr(trim($label) ?: 'relay-device', 0, 120),
            'token_hash' => self::hashToken($plain),
            'scope' => substr($scope, 0, 40),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'id' => (int) $id,
            'label' => trim($label) ?: 'relay-device',
            'scope' => $scope,
            'plain_token' => $plain,
        ];
    }

    public static function revokeDeviceToken(int $id): bool
    {
        return DB::table('bamboo_device_tokens')
            ->where('id', $id)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }
}
