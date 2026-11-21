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

        // Accept staff token strictly from X-Bamboo-Token header (never URL ?token=).
        if (BambooStaffTokenService::resolveUserIdFromRequest($request) !== null) {
            return $next($request);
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
