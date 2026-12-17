<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BambooStaffAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (AdminAuth::check()) {
            return $next($request);
        }

        // Also allow verified POS Staff Bearer / X-Bamboo-Token / Cookie (legacy ?token= accepted 7d for bookmarks)
        $token = $request->bearerToken()
            ?: $request->header('X-Bamboo-Token')
            ?: $request->input('token')
            ?: $request->query('token')
            ?: $request->input('staff_token')
            ?: $request->query('staff_token')
            ?: $request->cookie('bamboo_pos_token');

        if (!empty($token) && Schema::hasColumn('admin_users', 'api_token')) {
            $staff = DB::table('admin_users')
                ->where('api_token', $token)
                ->where('status', 1)
                ->first();
            if ($staff) {
                $notExpired = !Schema::hasColumn('admin_users', 'api_token_expires_at')
                    || empty($staff->api_token_expires_at)
                    || !Carbon::parse((string) $staff->api_token_expires_at)->isPast();
                if ($notExpired) {
                    return $next($request);
                }
            }
        }

        if ($request->expectsJson() || $request->is('bamboo/api/*') || $request->is('admin/bamboo-cms/action') || $request->is('admin/bamboo/dashboard-data')) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Chức năng này chỉ dành cho Nhân viên & Quản trị viên đã đăng nhập.',
            ], 403);
        }

        return redirect()->guest(admin_url('login'));
    }
}
