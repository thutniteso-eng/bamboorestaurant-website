<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

use App\Http\Controllers\Bamboo\BambooMobilePosApiController;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single rule for "who may see revenue": only the owner account (super_user = 1).
 * pos_role and permissions_json never grant it.
 */
class RevenueAccess
{
    public const DENIED_MESSAGE = 'Chỉ tài khoản Chủ quán mới được xem doanh thu!';

    public static function canView(?object $user): bool
    {
        return $user !== null && (int) ($user->super_user ?? 0) === 1;
    }

    /**
     * On a shared till the person who entered the PIN (token header) counts first,
     * even when an owner admin session is still open in the same browser.
     */
    public static function requestCanView(Request $request): bool
    {
        $viewer = self::staffByToken((string) ($request->header('X-Bamboo-Token') ?: $request->bearerToken() ?: ''));
        if ($viewer === null && AdminAuth::check()) {
            $viewer = AdminAuth::getUser();
        }
        $viewer ??= $request->attributes->get('bamboo_staff_user');

        return self::canView(is_object($viewer) ? $viewer : null);
    }

    /** Remove income figures from an expense report; spending figures stay. */
    public static function withoutIncome(array $report): array
    {
        if (is_array($report['summary'] ?? null)) {
            unset($report['summary']['revenue_real'], $report['summary']['net_thu_chi']);
        }

        return $report;
    }

    private static function staffByToken(string $token): ?object
    {
        if ($token === '' || !Schema::hasColumn('admin_users', 'api_token')) {
            return null;
        }
        $user = DB::table('admin_users')->where('api_token', $token)->where('status', 1)->first();

        return $user && BambooMobilePosApiController::hasValidStaffTokenExpiry($user) ? $user : null;
    }
}
