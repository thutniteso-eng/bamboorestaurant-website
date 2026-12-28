<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bamboo;

use App\Http\Controllers\Controller;
use App\Services\Bamboo\QuickServiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickServiceController extends Controller
{
    public function __construct(
        protected QuickServiceService $quickService,
        protected BambooMobilePosApiController $mobilePosController
    ) {
    }

    public function posList(Request $request): JsonResponse
    {
        $auth = $this->resolveStaffAndPermissions($request);
        if (!$auth) {
            return response()->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }

        return response()->json([
            'ok' => true,
            'items' => $this->quickService->listPosQuickServices(),
        ]);
    }

    public function posSell(Request $request): JsonResponse
    {
        $auth = $this->resolveStaffAndPermissions($request);
        if (!$auth) {
            return response()->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }

        $res = $this->quickService->sell($request->all(), $auth['staff'], $auth['perms']);
        $status = (int) ($res['status'] ?? ($res['ok'] ? 200 : 422));
        unset($res['status']);

        return response()->json($res, $status);
    }

    public function posSaveTile(Request $request): JsonResponse
    {
        $auth = $this->resolveStaffAndPermissions($request);
        if (!$auth) {
            return response()->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }
        if (empty($auth['perms']['can_create_order'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền lưu dịch vụ nhanh.'], 403);
        }

        $staffName = trim((string) ($auth['staff']->staff_name ?? ($auth['staff']->name ?? 'Nhân viên')));
        $res = $this->quickService->saveTile([
            'name' => $request->input('name'),
            'price' => $request->input('price'),
            'ask_price' => $request->boolean('ask_price'),
        ], $staffName);
        $status = (int) ($res['status'] ?? ($res['ok'] ? 200 : 422));
        unset($res['status']);

        return response()->json($res, $status);
    }

    public function adminList(Request $request): JsonResponse
    {
        $auth = $this->resolveStaffAndPermissions($request);
        if (!$auth) {
            return response()->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }
        if (empty($auth['perms']['can_manage_menu']) && empty($auth['perms']['can_view_reports'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền quản lý dịch vụ nhanh.'], 403);
        }

        return response()->json([
            'ok' => true,
            'items' => $this->quickService->listAdminQuickServices(),
        ]);
    }

    public function adminSave(Request $request): JsonResponse
    {
        $auth = $this->resolveStaffAndPermissions($request);
        if (!$auth) {
            return response()->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }
        if (empty($auth['perms']['can_manage_menu']) && empty($auth['perms']['can_view_reports'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền quản lý dịch vụ nhanh.'], 403);
        }

        $staffName = trim((string) ($auth['staff']->staff_name ?? ($auth['staff']->name ?? 'Admin')));
        $res = $this->quickService->saveTile($request->all(), $staffName);
        $status = (int) ($res['status'] ?? ($res['ok'] ? 200 : 422));
        unset($res['status']);

        return response()->json($res, $status);
    }

    public function adminReorder(Request $request): JsonResponse
    {
        $auth = $this->resolveStaffAndPermissions($request);
        if (!$auth) {
            return response()->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }
        if (empty($auth['perms']['can_manage_menu']) && empty($auth['perms']['can_view_reports'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền sắp xếp dịch vụ nhanh.'], 403);
        }

        $ids = $request->input('ids', []);
        if (!is_array($ids)) {
            return response()->json(['ok' => false, 'message' => 'Danh sách thứ tự không hợp lệ.'], 422);
        }

        $res = $this->quickService->reorderTiles($ids);
        return response()->json($res, 200);
    }

    /**
     * Resolve either Bearer-token staff (POS v2) or session-authenticated AdminAuth user (/pos & Admin).
     *
     * @return array{staff: object, perms: array<string, mixed>}|null
     */
    protected function resolveStaffAndPermissions(Request $request): ?array
    {
        $staff = $this->mobilePosController->resolveAuthenticatedStaff($request);
        if (!$staff) {
            return null;
        }

        $perms = (array) ($staff->permissions ?? []);
        $role = strtolower(trim((string) ($staff->pos_role ?? '')));
        $isSuper = (int) ($staff->super_user ?? 0) === 1;
        if (!array_key_exists('can_manage_menu', $perms)) {
            $perms['can_manage_menu'] = $isSuper || $role === 'manager';
        }

        return [
            'staff' => $staff,
            'perms' => $perms,
        ];
    }
}
