<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\BambooStaffTokenService;
use Closure;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\Request;

class BambooStaffAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (AdminAuth::check()) {
            return $next($request);
        }

        // R1: Accept temporary signed URL ONLY for GET /pos/print/{type}/{id} (bamboo.print).
        if ($request->isMethod('GET') && $request->routeIs('bamboo.print') && $request->hasValidSignatureWhileIgnoring(['autoprint'])) {
            return $next($request);
        }

        // Accept staff token strictly from X-Bamboo-Token header (never URL ?token= or Bearer).
        if (BambooStaffTokenService::resolveUserIdFromRequest($request) !== null) {
            return $next($request);
        }

        // R1: Accept HttpOnly page cookie ONLY for GET web page routes (never /bamboo/api/* or POST).
        if (
            $request->isMethod('GET')
            && !$request->is('bamboo/api/*')
            && BambooStaffTokenService::resolveUserIdFromPageCookie($request) !== null
        ) {
            return $next($request);
        }

        // R3b: Active device tokens (scope=print_relay) are forbidden outside relay endpoints -> 403.
        if (BambooStaffTokenService::hasActiveDeviceToken($request)) {
            return response()->json([
                'ok' => false,
                'message' => 'Token thiết bị chỉ được phép dùng cho luồng in (print_relay).',
            ], 403);
        }

        if ($request->expectsJson() || $request->is('bamboo/api/*') || $request->is('admin/bamboo-cms/action')) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Chức năng này chỉ dành cho Nhân viên & Quản trị viên đã đăng nhập.',
            ], 401);
        }

        return redirect()->guest(admin_url('login'));
    }
}
