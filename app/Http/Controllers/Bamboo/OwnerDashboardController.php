<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bamboo;

use App\Http\Controllers\Controller;
use App\Services\Bamboo\OwnerDashboardService;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

if (!class_exists(OwnerDashboardService::class) && is_file(app_path('Services/Bamboo/OwnerDashboardService.php'))) {
    require_once app_path('Services/Bamboo/OwnerDashboardService.php');
}

class OwnerDashboardController extends Controller
{
    public function __construct(
        protected OwnerDashboardService $dashboardService
    ) {}

    /**
     * Read-only JSON API for Owner Dashboard v1 (?tab=today|bookings).
     * Accessible ONLY by an admin-password session with super_user = 1.
     */
    public function data(Request $request): JsonResponse
    {
        if (!AdminAuth::check()) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Cần đăng nhập quản trị bằng mật khẩu.',
            ], 403);
        }

        $user = AdminAuth::getUser();
        $isSuperUser = $user !== null && (
            (int) ($user->super_user ?? 0) === 1
            || (method_exists($user, 'isSuperUser') && $user->isSuperUser())
        );

        if (!$isSuperUser) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Chỉ Chủ quán (super_user) mới có quyền xem Dashboard.',
            ], 403);
        }

        $tab = strtolower(trim((string) $request->query('tab', 'today')));
        if (!in_array($tab, ['today', 'bookings'], true)) {
            $tab = 'today';
        }

        $useCache = !$request->boolean('fresh');
        $payload = $this->dashboardService->getTabData($tab, null, $useCache);

        return response()->json($payload, 200);
    }
}
