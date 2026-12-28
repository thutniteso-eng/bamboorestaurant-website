<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bamboo;

use App\Http\Controllers\Controller;
use App\Services\Bamboo\BambooPrintService;
use App\Services\Bamboo\OwnerDashboardService;
use App\Services\Bamboo\RevenueAccess;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BambooMobilePosApiController extends Controller
{
    public function __construct(
        protected BambooPrintService $printService,
        protected BambooSystemController $systemController
    ) {}

    /**
     * Lowest-privilege print relay accounts stay non-expiring; all staff tokens expire after 16 hours.
     */
    public static function isRelayStaffUser(object $user): bool
    {
        $uname = strtolower(trim((string) ($user->username ?? '')));
        $relayUname = strtolower(trim((string) env('BAMBOO_RELAY_USERNAME', 'print_relay')));
        if ($uname !== '' && in_array($uname, array_filter([$relayUname, 'print_relay', 'relay_printer', 'bamboo_relay']), true)) {
            return true;
        }

        return (string) ($user->pos_role ?? '') === 'kitchen'
            && (int) ($user->super_user ?? 0) === 0
            && str_contains($uname, 'relay');
    }

    /**
     * Shared expiry check across POS Mobile API, web staff middleware, and print controller.
     * Non-relay staff tokens must carry a non-expired api_token_expires_at once the column exists.
     */
    public static function hasValidStaffTokenExpiry(object $user): bool
    {
        if (!Schema::hasColumn('admin_users', 'api_token_expires_at')) {
            return true;
        }

        if (self::isRelayStaffUser($user)) {
            return true;
        }

        if (empty($user->api_token_expires_at)) {
            return false;
        }

        try {
            return !Carbon::parse((string) $user->api_token_expires_at)->isPast();
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function isRelayAccount(object $user): bool
    {
        return self::isRelayStaffUser($user);
    }

    public function resolveAuthenticatedStaff(Request $request): ?object
    {
        return $this->resolveStaffUser($request);
    }

    /**
     * Resolve authenticated staff user from Bearer token, X-Bamboo-Token header, or Web AdminAuth session.
     * Rejects expired staff tokens (>16h); relay lowest-role account has no expiry.
     */
    protected function resolveStaffUser(Request $request): ?object
    {
        $token = $request->bearerToken()
            ?: $request->header('X-Bamboo-Token')
            ?: $request->input('api_token');

        if (!empty($token) && Schema::hasColumn('admin_users', 'api_token')) {
            $user = DB::table('admin_users')
                ->where('api_token', $token)
                ->where('status', 1)
                ->first();
            if ($user) {
                if (!self::hasValidStaffTokenExpiry($user)) {
                    return null;
                }

                return $this->hydrateStaffUser($user, true);
            }
        }

        if (AdminAuth::check()) {
            $adminId = AdminAuth::getId();
            $user = DB::table('admin_users')
                ->where('user_id', $adminId ?: 1)
                ->first();
            if ($user && (int) $user->status === 1) {
                return $this->hydrateStaffUser($user, true);
            }
        }

        return null;
    }

    /**
     * Format staff user object with role label, permissions map, and current open shift.
     * Mask sensitive credentials (pin_code, api_token) unless explicitly authorized ($exposeSensitive = true).
     */
    protected function hydrateStaffUser(object $user, bool $exposeSensitive = false): object
    {
        $role = $user->pos_role ?? ($user->super_user ? 'manager' : 'waiter');
        $defaultPermissions = $this->getDefaultPermissionsForRole($role);
        $customPermissions = !empty($user->permissions_json)
            ? (json_decode((string) $user->permissions_json, true) ?: [])
            : [];

        $permissions = array_merge($defaultPermissions, $customPermissions);
        if ((int) ($user->super_user ?? 0) === 1 || $role === 'manager') {
            foreach ($permissions as $k => $_) {
                $permissions[$k] = true;
            }
        }

        $activeShift = Schema::hasTable('bamboo_staff_shifts')
            ? DB::table('bamboo_staff_shifts')
                ->where('user_id', $user->user_id)
                ->where('status', 'open')
                ->orderByDesc('id')
                ->first()
            : null;
        if ($activeShift && !RevenueAccess::canView($user)) {
            unset($activeShift->revenue_collected, $activeShift->closing_cash);
        }

        $pinLockedUntil = property_exists($user, 'pin_locked_until') ? $user->pin_locked_until : null;
        $isPinLocked = false;
        if (!empty($pinLockedUntil)) {
            try {
                $isPinLocked = Carbon::parse((string) $pinLockedUntil)->isFuture();
            } catch (\Throwable $e) {
                $isPinLocked = false;
            }
        }

        return (object) [
            'user_id' => (int) $user->user_id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'telephone' => $user->telephone ?? '',
            'pos_role' => $role,
            'role_label' => $this->getRoleLabel($role),
            'pin_code' => $exposeSensitive ? ($user->pin_code ?? '') : (!empty($user->pin_code) ? '****' : ''),
            'avatar_color' => $user->avatar_color ?? '#2D6A3E',
            'status' => (int) $user->status,
            'super_user' => (int) ($user->super_user ?? 0),
            'api_token' => $exposeSensitive ? ($user->api_token ?? '') : '',
            'api_token_expires_at' => property_exists($user, 'api_token_expires_at') ? $user->api_token_expires_at : null,
            'pin_failed_attempts' => property_exists($user, 'pin_failed_attempts') ? (int) ($user->pin_failed_attempts ?? 0) : 0,
            'pin_locked_until' => $pinLockedUntil,
            'is_pin_locked' => $isPinLocked,
            'permissions' => $permissions,
            'last_login' => $user->last_login,
            'active_shift' => $activeShift,
        ];
    }

    public function getRoleLabel(string $role): string
    {
        return match ($role) {
            'manager' => 'Quản lý (Manager)',
            'cashier' => 'Thu ngân (Cashier)',
            'kitchen' => 'Bếp & Bar (Kitchen/Bar)',
            default => 'Phục vụ (Waiter)',
        };
    }

    public function getDefaultPermissionsForRole(string $role): array
    {
        return match ($role) {
            'manager' => [
                'can_view_tables' => true,
                'can_create_order' => true,
                'can_edit_qty' => true,
                'can_delete_sent_item' => true,
                'can_apply_discount' => true,
                'can_transfer_table' => true,
                'can_split_bill' => true,
                'can_checkout_bill' => true,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => true,
                'can_manage_staff' => true,
                'can_manage_printers' => true,
            ],
            'cashier' => [
                'can_view_tables' => true,
                'can_create_order' => true,
                'can_edit_qty' => true,
                'can_delete_sent_item' => true,
                'can_apply_discount' => true,
                'can_transfer_table' => true,
                'can_split_bill' => true,
                'can_checkout_bill' => true,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => true,
                'can_manage_staff' => false,
                'can_manage_printers' => true,
            ],
            'kitchen' => [
                'can_view_tables' => true,
                'can_create_order' => false,
                'can_edit_qty' => false,
                'can_delete_sent_item' => false,
                'can_apply_discount' => false,
                'can_transfer_table' => true,
                'can_split_bill' => true,
                'can_checkout_bill' => false,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => false,
                'can_manage_staff' => false,
                'can_manage_printers' => false,
            ],
            default => [
                // Waiter: Flexible mode enabled (Waiter can checkout & print bill on handheld Sunmi at table)
                'can_view_tables' => true,
                'can_create_order' => true,
                'can_edit_qty' => true,
                'can_delete_sent_item' => false,
                'can_apply_discount' => false,
                'can_transfer_table' => true,
                'can_split_bill' => true,
                'can_checkout_bill' => true,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => false,
                'can_manage_staff' => false,
                'can_manage_printers' => false,
            ],
        };
    }

    /**
     * GET /bamboo/api/v1/mobile/auth/staff-directory
     * Returns active staff cards for ITESO-style Quick PIN switch screen on Sunmi POS.
     */
    public function staffDirectory(): JsonResponse
    {
        $staffs = DB::table('admin_users')
            ->where('status', 1)
            ->orderBy('user_id')
            ->get()
            ->map(fn($u) => [
                'user_id' => (int) $u->user_id,
                'name' => $u->name,
                'pos_role' => $u->pos_role ?? ($u->super_user ? 'manager' : 'waiter'),
                'role_label' => $this->getRoleLabel($u->pos_role ?? ($u->super_user ? 'manager' : 'waiter')),
                'avatar_color' => $u->avatar_color ?? '#2D6A3E',
                'has_pin' => !empty($u->pin_code),
            ]);

        return response()->json([
            'ok' => true,
            'staffs' => $staffs,
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/auth/login
     * Supports login with (username + password) OR (pin_code + optional user_id/username).
     */
    public function login(Request $request): JsonResponse
    {
        $loginMode = $request->input('mode', 'password'); // 'password' or 'pin'
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');
        $pinCode = trim((string) $request->input('pin_code', ''));
        $userId = (int) $request->input('user_id', 0);

        $hasLockCols = Schema::hasColumn('admin_users', 'pin_failed_attempts')
            && Schema::hasColumn('admin_users', 'pin_locked_until');

        $user = null;

        if ($loginMode === 'pin' || (!empty($pinCode) && empty($password))) {
            $candidate = null;
            if ($userId > 0) {
                $candidate = DB::table('admin_users')->where('user_id', $userId)->first();
            } elseif ($username !== '') {
                $candidate = DB::table('admin_users')->where('username', $username)->first();
            }

            if ($candidate) {
                if ($hasLockCols && !empty($candidate->pin_locked_until)) {
                    try {
                        $lockedUntil = Carbon::parse((string) $candidate->pin_locked_until);
                        if ($lockedUntil->isFuture()) {
                            return response()->json([
                                'ok' => false,
                                'locked' => true,
                                'locked_until' => $lockedUntil->toIso8601String(),
                                'message' => 'Tài khoản này tạm khóa 5 phút do nhập sai PIN 10 lần. Quản lý có thể mở khóa trong Admin.',
                            ], 423);
                        }
                    } catch (\Throwable $e) {
                    }
                }

                if ($pinCode !== '' && hash_equals((string) ($candidate->pin_code ?? ''), $pinCode)) {
                    $user = $candidate;
                } else {
                    if ($hasLockCols) {
                        $attempts = ((int) ($candidate->pin_failed_attempts ?? 0)) + 1;
                        if (!empty($candidate->pin_locked_until) && Carbon::parse((string) $candidate->pin_locked_until)->isPast()) {
                            $attempts = 1;
                        }
                        if ($attempts >= 10) {
                            $until = now()->addMinutes(5);
                            DB::table('admin_users')->where('user_id', $candidate->user_id)->update([
                                'pin_failed_attempts' => $attempts,
                                'pin_locked_until' => $until,
                                'updated_at' => now(),
                            ]);

                            return response()->json([
                                'ok' => false,
                                'locked' => true,
                                'locked_until' => $until->toIso8601String(),
                                'message' => 'Nhập sai PIN 10 lần — tài khoản này bị khóa 5 phút!',
                            ], 423);
                        }

                        DB::table('admin_users')->where('user_id', $candidate->user_id)->update([
                            'pin_failed_attempts' => $attempts,
                            'pin_locked_until' => null,
                            'updated_at' => now(),
                        ]);
                        $remaining = max(0, 10 - $attempts);

                        return response()->json([
                            'ok' => false,
                            'attempts_remaining' => $remaining,
                            'message' => "Mã PIN không chính xác! Còn {$remaining} lần thử.",
                        ], 401);
                    }

                    return response()->json([
                        'ok' => false,
                        'message' => 'Mã PIN không chính xác! Vui lòng kiểm tra lại.',
                    ], 401);
                }
            } else {
                $pinOnlyLockedUntil = \Illuminate\Support\Facades\Cache::get('bamboo_pin_only_locked_until');
                if ($pinOnlyLockedUntil) {
                    try {
                        $lockedCarbon = Carbon::parse((string) $pinOnlyLockedUntil);
                        if ($lockedCarbon->isFuture()) {
                            return response()->json([
                                'ok' => false,
                                'locked' => true,
                                'locked_until' => $lockedCarbon->toIso8601String(),
                                'message' => 'Chế độ đăng nhập chỉ bằng PIN tạm khóa 5 phút do nhập sai 20 lần. Vui lòng chọn tên nhân viên để đăng nhập.',
                            ], 423);
                        }
                    } catch (\Throwable $e) {
                    }
                }

                $user = $pinCode !== ''
                    ? DB::table('admin_users')->where('pin_code', $pinCode)->first()
                    : null;

                if ($user && $hasLockCols && !empty($user->pin_locked_until)) {
                    try {
                        $lockedUntil = Carbon::parse((string) $user->pin_locked_until);
                        if ($lockedUntil->isFuture()) {
                            return response()->json([
                                'ok' => false,
                                'locked' => true,
                                'locked_until' => $lockedUntil->toIso8601String(),
                                'message' => 'Tài khoản này tạm khóa 5 phút do nhập sai PIN nhiều lần.',
                            ], 423);
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }

            if (!$user) {
                if ($userId <= 0 && $username === '') {
                    $attempts = (int) \Illuminate\Support\Facades\Cache::get('bamboo_pin_only_failed_attempts', 0) + 1;
                    \Illuminate\Support\Facades\Cache::put('bamboo_pin_only_failed_attempts', $attempts, now()->addMinutes(5));
                    if ($attempts >= 20) {
                        $until = now()->addMinutes(5);
                        \Illuminate\Support\Facades\Cache::put('bamboo_pin_only_locked_until', $until->toIso8601String(), $until);
                        return response()->json([
                            'ok' => false,
                            'locked' => true,
                            'locked_until' => $until->toIso8601String(),
                            'message' => 'Chế độ đăng nhập chỉ bằng PIN tạm khóa 5 phút do nhập sai 20 lần. Vui lòng chọn tên nhân viên để đăng nhập.',
                        ], 423);
                    }
                }
                return response()->json([
                    'ok' => false,
                    'message' => 'Mã PIN không chính xác! Vui lòng kiểm tra lại.',
                ], 401);
            }
        } else {
            $user = DB::table('admin_users')
                ->where(function ($q) use ($username) {
                    $q->where('username', $username)->orWhere('email', $username);
                })
                ->first();

            if (!$user || !Hash::check($password, $user->password)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Tên đăng nhập hoặc mật khẩu không đúng!',
                ], 401);
            }
        }

        if ((int) $user->status !== 1) {
            return response()->json([
                'ok' => false,
                'message' => 'Tài khoản nhân viên này đang bị khóa. Vui lòng liên hệ Quản lý!',
            ], 403);
        }

        $isRelay = $this->isRelayAccount($user);
        $hasValidReusableToken = false;
        if (!$isRelay && !empty($user->api_token) && $this->hasValidStaffTokenExpiry($user)) {
            try {
                if (Carbon::parse((string) $user->api_token_expires_at)->gte(now()->addHours(2))) {
                    $hasValidReusableToken = true;
                }
            } catch (\Throwable $e) {
                $hasValidReusableToken = false;
            }
        }

        if ($isRelay && !empty($user->api_token)) {
            $apiToken = (string) $user->api_token;
            $expiresAt = null;
        } elseif ($hasValidReusableToken) {
            $apiToken = (string) $user->api_token;
            $expiresAt = Carbon::parse((string) $user->api_token_expires_at);
        } else {
            $apiToken = hash('sha256', 'bamboo-pos-' . $user->user_id . '-' . Str::random(32));
            $expiresAt = $isRelay ? null : now()->addHours(16);
        }

        $upd = [
            'api_token' => $apiToken,
            'last_login' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('admin_users', 'api_token_expires_at')) {
            $upd['api_token_expires_at'] = $expiresAt;
        }
        if ($hasLockCols) {
            $upd['pin_failed_attempts'] = 0;
            $upd['pin_locked_until'] = null;
        }

        DB::table('admin_users')->where('user_id', $user->user_id)->update($upd);

        $user->api_token = $apiToken;
        if (Schema::hasColumn('admin_users', 'api_token_expires_at')) {
            $user->api_token_expires_at = $expiresAt;
        }
        if ($hasLockCols) {
            $user->pin_failed_attempts = 0;
            $user->pin_locked_until = null;
        }
        $hydrated = $this->hydrateStaffUser($user);

        return response()->json([
            'ok' => true,
            'message' => 'Đăng nhập thành công! Xin chào ' . $hydrated->name,
            'token' => $apiToken,
            'expires_at' => $expiresAt ? $expiresAt->toIso8601String() : null,
            'staff' => $hydrated,
        ]);
    }

    /**
     * GET /bamboo/api/v1/mobile/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Chưa đăng nhập hoặc phiên đã hết hạn'], 401);
        }

        return response()->json([
            'ok' => true,
            'staff' => $staff,
        ]);
    }

    /**
     * Get complete bootstrap payload (categories, menus, 50 tables, printers, settings).
     */
    public function getBootstrapData(?object $staff = null): array
    {
        $cms = $this->systemController->getCmsSettings();

        $catViMap = [
            'appetizer & meat' => 'Khai vị & Thịt',
            'appetizer' => 'Khai vị',
            'seafood' => 'Hải sản',
            'rice' => 'Cơm',
            'noodle' => 'Mì & Miến',
            'noodles' => 'Mì & Miến',
            'hotpot' => 'Lẩu',
            'soup' => 'Canh & Súp',
            'vegetable' => 'Rau',
            'vegetables' => 'Rau',
            'salad' => 'Gỏi & Salad',
            'coffee' => 'Cà phê',
            'smoothie & juice' => 'Sinh tố & Nước ép',
            'beer & wine' => 'Bia & Rượu',
            'cocktail' => 'Cocktail',
            'drink' => 'Đồ uống',
            'drinks' => 'Đồ uống',
            'dessert' => 'Tráng miệng',
            'dịch vụ khác' => 'Dịch vụ khác',
            'other services' => 'Dịch vụ khác',
        ];
        $categories = DB::table('categories')
            ->where('status', 1)
            ->orderBy('priority')
            ->get()
            ->map(function ($c) use ($catViMap) {
                $rawName = trim((string) ($c->name ?? ''));
                $dbVi = isset($c->name_vi) ? trim((string) $c->name_vi) : '';
                if ($dbVi === '' || strtolower($dbVi) === strtolower($rawName)) {
                    $dbVi = $catViMap[strtolower($rawName)] ?? $rawName;
                }
                $c->name_vi = $dbVi;
                return $c;
            });

        $menus = DB::table('menus')
            ->join('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id')
            ->select('menus.*', 'menu_categories.category_id', 'categories.printer_station as category_station')
            ->where('menus.menu_status', 1)
            ->orderBy('menus.menu_priority')
            ->get()
            ->map(function ($m) {
                $cleanVi = BambooPrintService::cleanVietnameseDishName((string) ($m->menu_name_vi ?: $m->menu_name));
                $cleanEn = BambooPrintService::cleanEnglishDishName((string) $m->menu_name);
                $aliases = trim((string) ($m->shorthand_aliases ?? ''));
                if ($aliases === '') {
                    $aliases = $this->systemController->generateDefaultShorthand($cleanVi);
                }
                return [
                    'menu_id' => (int) $m->menu_id,
                    'category_id' => (int) $m->category_id,
                    'name_vi' => $cleanVi,
                    'name_en' => $cleanEn,
                    'shorthand_aliases' => $aliases,
                    'search_text' => strtolower($this->printService->stripVietnameseAccents($cleanVi . ' ' . $cleanEn . ' ' . $aliases)),
                    'price' => (float) $m->menu_price,
                    'is_market_price' => ((float) $m->menu_price) <= 0,
                    'is_sold_out' => !empty($m->is_sold_out),
                    'printer_station' => BambooPrintService::resolvePrinterStation($m, (object) ['printer_station' => $m->category_station ?? null]),
                    'prep_time_minutes' => (int) ($m->prep_time_minutes ?? 15),
                    'serving_size_vi' => $m->serving_size_vi ?? '1 phần',
                    'ingredients_vi' => $m->ingredients_vi ?? '',
                    'description_vi' => $m->menu_description_vi ?: $m->menu_description,
                    'image_url' => !empty($m->image_url) ? url($m->image_url) : url('/images/bamboo/bamboo-logo.png'),
                ];
            });

        // Internal printers: always expose so staff can select target printer
        $this->ensureDefaultPrintersSeeded();
        $printers = Schema::hasTable('bamboo_printers')
            ? DB::table('bamboo_printers')->orderBy('station')->orderBy('id')->get()
            : collect();

        // 30 Tables: provide floor plan definition and active sessions so UI renders immediately
        $openSessions = DB::table('bamboo_table_sessions')
            ->whereIn('status', ['open', 'billing'])
            ->get()
            ->keyBy('dining_table_id');

        $sessionIds = $openSessions->pluck('id')->all();
        $ordersBySession = collect();

        if (!empty($sessionIds)) {
            $orders = DB::table('orders')
                ->whereIn('table_session_id', $sessionIds)
                ->orderBy('order_id')
                ->get();

            $orderIds = $orders->pluck('order_id')->all();
            $orderItems = !empty($orderIds)
                ? DB::table('order_menus')->whereIn('order_id', $orderIds)->get()->groupBy('order_id')
                : collect();

            foreach ($orders as $order) {
                $order->items = $orderItems->get($order->order_id, collect())->values();
            }

            $ordersBySession = $orders->groupBy('table_session_id');
        }

        $resContext = $this->getTodayReservationContext();
        $tableResMap = $resContext['table_map'];
        $printJobsByOrderStation = $this->batchLoadLatestPrintJobsByOrder($ordersBySession->flatten(1)->pluck('order_id')->all());
        $receiptJobsByTable = $this->batchLoadReceiptJobsByTable($openSessions->keys()->all());

        $tables = DB::table('dining_tables')
            ->where('is_enabled', 1)
            ->orderBy('priority')
            ->get()
            ->map(function ($t) use ($staff, $openSessions, $ordersBySession, $cms, $tableResMap, $printJobsByOrderStation, $receiptJobsByTable) {
                $sess = $openSessions->get($t->id);
                $orders = $sess ? $ordersBySession->get($sess->id, collect())->values() : collect();

                $mergedItems = [];
                $cancelledItems = [];
                $latestOrderStatus = 'completed';
                foreach ($orders as $o) {
                    $oPosStatus = $o->pos_status ?? $this->mapStatusIdToPosStatus((int) $o->status_id);
                    $latestOrderStatus = $oPosStatus;
                    foreach ($o->items as $it) {
                        if (!empty($it->is_cancelled)) {
                            $cancelledItems[] = [
                                'order_menu_id' => (int) $it->order_menu_id,
                                'order_id' => (int) $o->order_id,
                                'menu_id' => (int) $it->menu_id,
                                'name' => $it->name,
                                'qty' => (int) $it->quantity,
                                'price' => (float) $it->price,
                                'subtotal' => (float) $it->subtotal,
                                'cancel_reason' => $it->cancel_reason ?? 'Khách đổi ý',
                                'cancelled_at' => $it->cancelled_at,
                            ];
                            continue;
                        }

                        $mId = (int) $it->menu_id;
                        $groupKey = $mId > 0 ? ('m_' . $mId) : ('custom_' . md5(mb_strtolower(trim($it->name), 'UTF-8')));
                        $cNote = trim((string) ($it->comment ?? ''));
                        if (!isset($mergedItems[$groupKey])) {
                            $mergedItems[$groupKey] = [
                                'order_menu_id' => (int) $it->order_menu_id,
                                'order_id' => (int) $o->order_id,
                                'round_number' => (int) ($o->round_number ?? 1),
                                'order_source' => $o->order_source ?? 'pos',
                                'order_pos_status' => $oPosStatus,
                                'menu_id' => $mId,
                                'is_custom' => !empty($it->is_custom) || $mId === 0,
                                'name' => $it->name,
                                'qty' => (int) $it->quantity,
                                'price' => (float) $it->price,
                                'subtotal' => (float) $it->subtotal,
                                'note' => $cNote,
                                'item_status' => $it->item_status ?? 'pending',
                                'printer_station' => $it->printer_station ?? 'kitchen',
                                'rounds' => [(int) ($o->round_number ?? 1)],
                            ];
                        } else {
                            $mergedItems[$groupKey]['qty'] += (int) $it->quantity;
                            $mergedItems[$groupKey]['subtotal'] += (float) $it->subtotal;
                            $rNum = (int) ($o->round_number ?? 1);
                            if (!in_array($rNum, $mergedItems[$groupKey]['rounds'], true)) {
                                $mergedItems[$groupKey]['rounds'][] = $rNum;
                            }
                            if ($cNote !== '' && !str_contains($mergedItems[$groupKey]['note'], $cNote)) {
                                $mergedItems[$groupKey]['note'] = $mergedItems[$groupKey]['note']
                                    ? ($mergedItems[$groupKey]['note'] . '; ' . $cNote)
                                    : $cNote;
                            }
                        }
                    }
                }
                $flatItems = array_values($mergedItems);

                $status = $sess ? 'occupied' : ($t->current_status ?: 'available');
                if ($status === 'cleaning') {
                    $lastSess = DB::table('bamboo_table_sessions')
                        ->where('dining_table_id', $t->id)
                        ->orderByDesc('id')
                        ->first();
                    $cleanDt = ($lastSess && !empty($lastSess->cleaning_started_at))
                        ? self::parseDbTimestamp((string) $lastSess->cleaning_started_at)
                        : null;
                    $cleanSecs = $cleanDt ? (now()->timestamp - $cleanDt->timestamp) : 999;
                    if ($cleanSecs >= 120) {
                        DB::table('dining_tables')->where('id', $t->id)->update([
                            'current_status' => 'available',
                            'updated_at' => now(),
                        ]);
                        $status = 'available';
                    }
                }
                $v2Meta = $sess
                    ? $this->buildSessionRoundsAndMeta(
                        $sess,
                        $orders,
                        $printJobsByOrderStation,
                        $receiptJobsByTable->get($t->id, collect())
                    )
                    : null;

                return [
                    'id' => (int) $t->id,
                    'name' => $t->name,
                    'table_code' => $t->table_code,
                    'qr_token' => $staff ? $t->qr_token : '',
                    'zone_code' => $t->zone_code,
                    'zone_name' => $t->zone_name,
                    'status' => $status,
                    'matched_reservation' => !$sess ? ($tableResMap[$t->id] ?? null) : null,
                    'latest_order_status' => $sess ? $latestOrderStatus : null,
                    'session' => $sess ? [
                        'id' => (int) $sess->id,
                        'session_code' => $sess->session_code,
                        'status' => $sess->status,
                        'guest_count' => (int) $sess->guest_count,
                        'total_rounds' => (int) $sess->total_rounds,
                        'subtotal' => (float) $sess->subtotal,
                        'discount_amount' => (float) $sess->discount_amount,
                        'total_amount' => (float) $sess->total_amount,
                        'opened_at' => $sess->opened_at,
                        'opened_at_time' => ($openDt = !empty($sess->opened_at) ? self::parseDbTimestamp((string) $sess->opened_at) : null)
                            ? $openDt->copy()->timezone('Asia/Ho_Chi_Minh')->format('H:i')
                            : '',
                        'minutes_seated' => $v2Meta['minutes_seated'],
                        'is_overdue_150' => $v2Meta['is_overdue_150'],
                        'bill_printed' => $v2Meta['bill_printed'],
                        'split_data' => $v2Meta['split_data'],
                        'orders_rounds' => $v2Meta['orders_rounds'],
                        'bill_lang' => $sess->bill_lang ?? null,
                        'resolved_bill_lang' => ($billCtx = BambooSystemController::resolveSessionBillContext($sess))['lang'],
                        'resolved_bill_source' => $billCtx['reservation_code'],
                        'bill_printed_at_hm' => $billCtx['printed_at_hm'],
                        'payment_method' => BambooSystemController::normalizePosPaymentMethod($sess->payment_method ?? null),
                        'vietqr_memo' => 'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) $t->table_code)),
                        'items' => $flatItems,
                        'cancelled_items' => $cancelledItems,
                        'vietqr_url' => BambooPrintService::generateVietQrUrl(
                            (float) $sess->total_amount,
                            'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) $t->table_code)),
                            $cms
                        ),
                    ] : null,
                ];
            });

        $printerHealth = $this->getPrinterHealth();

        return [
            'ok' => true,
            'server_time' => now()->timezone('Asia/Ho_Chi_Minh')->toIso8601String(),
            'staff' => $staff,
            'printer_health' => $printerHealth,
            'popular_menu_ids' => $this->getPopularMenuIds14Days(),
            'tonight_reservations_count' => $resContext['tonight_count'],
            'restaurant' => [
                'name' => 'Bamboo Restaurant Phú Quốc',
                'address' => $cms['address_vi'] ?? 'Dinh Ba, Ông Lang, Phú Quốc, Kiên Giang',
                'phone' => $cms['phone'] ?? '+84 989 259 626',
                'whatsapp' => $cms['whatsapp'] ?? '+84 989 259 626',
                'zalo' => $cms['zalo'] ?? '+84 989 259 626',
                'zalo_link' => $cms['zalo_link'] ?? 'https://zalo.me/0989259626',
                'wifi_ssid' => $cms['wifi_ssid'] ?? 'Bamboo Restaurant Guest',
                'wifi_pass' => $cms['wifi_pass'] ?? ($cms['wifi_password'] ?? ''),
            ],
            'vietqr' => [
                'bank_short_name' => BambooPrintService::normalizeBankCode($cms['bank_short_name'] ?? 'ICB'),
                'bank_account' => preg_replace('/[^a-zA-Z0-9]/', '', (string) ($cms['bank_account'] ?? '106877259008')),
                'bank_holder' => $cms['bank_holder'] ?? 'TA NGOC THU',
            ],
            'realtime_config' => [
                'mode' => $cms['realtime_mode'] ?? 'delta_sync', // delta_sync, pusher, firebase
                'poll_interval_ms' => 2000,
                'pusher_app_key' => $cms['pusher_app_key'] ?? '',
                'pusher_cluster' => $cms['pusher_cluster'] ?? 'ap1',
            ],
            'categories' => $categories,
            'menus' => $menus,
            'printers' => $printers,
            'tables' => $tables,
            'quick_modifiers' => [
                'kitchen' => array_values(array_filter(array_map('trim', explode(',', (string) ($cms['quick_modifiers_kitchen'] ?? 'Ít cay, Không cay, Không hành, Không tỏi, Nướng kỹ, Chín kỹ, Làm gấp / Ra trước, Để sốt riêng'))))),
                'bar' => array_values(array_filter(array_map('trim', explode(',', (string) ($cms['quick_modifiers_bar'] ?? 'Ướp lạnh sâu, Ít đá, Không đá, Đá để riêng, Ít ngọt, Không đường, Thêm chanh'))))),
            ],
            'wait_thresholds' => [
                'warning_minutes' => max(1, (int) ($cms['wait_warning_minutes'] ?? 15)),
                'overdue_minutes' => max(2, (int) ($cms['wait_overdue_minutes'] ?? 25)),
            ],
            'reservations' => ($this->getFormattedReservations()['list'] ?? collect())->values()->all(),
            'app_version' => $this->getAppVersionManifest(),
        ];
    }

    /**
     * Unified reservations provider with smart status transition, date boundaries & actionable counts.
     */
    public function getFormattedReservations(): array
    {
        if (!Schema::hasTable('bamboo_reservations')) {
            return ['list' => collect(), 'pending_count' => 0, 'max_id' => 0];
        }

        $today = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();

        // 1. Auto-complete past active reservations whose dates have elapsed (date < today)
        try {
            DB::table('bamboo_reservations')
                ->where('reservation_date', '<', $today)
                ->whereIn('status', ['pending', 'confirmed'])
                ->update([
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);
        } catch (\Throwable $e) {}

        // Query reservations: Today & Future first, followed by recent history
        $rows = DB::table('bamboo_reservations')
            ->orderByRaw("CASE WHEN reservation_date >= '{$today}' THEN 0 ELSE 1 END")
            ->orderBy('reservation_date', 'asc')
            ->orderBy('reservation_time', 'asc')
            ->limit(60)
            ->get();

        $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
        $list = $rows->map(function ($r) use ($today, $sysController) {
            $rDate = $r->reservation_date;
            $isPast = ($rDate < $today);
            $hasTable = !empty($r->assigned_table_id);
            $rawStatus = (string) $r->status;

            // If past date and not cancelled, it has already passed
            $status = ($isPast && in_array($rawStatus, ['pending', 'confirmed', 'seated'], true))
                ? 'completed'
                : $rawStatus;

            // Only upcoming/today, not assigned yet, and pending status count as actionable pending
            $isPendingUnassigned = (!$isPast && !$hasTable && $status === 'pending');

            $statusLabel = match ($status) {
                'pending' => $hasTable ? 'Đã xếp bàn' : 'Chờ xếp bàn',
                'confirmed' => $hasTable ? 'Đã xếp bàn' : 'Đã xác nhận',
                'seated' => 'Đang dùng bữa',
                'completed' => $isPast ? "Đã xong ({$rDate})" : 'Đã hoàn tất / Dùng xong',
                'cancelled' => 'Đã hủy',
                'no_show' => 'Không đến',
                default => $status,
            };

            $wa = $sysController->buildReservationWhatsAppConfirmPayload($r);

            return [
                'id' => (int) $r->id,
                'reservation_id' => (int) $r->id,
                'reservation_code' => $r->reservation_code,
                'guest_name' => $r->customer_name,
                'customer_name' => $r->customer_name,
                'telephone' => $r->customer_phone,
                'customer_phone' => $r->customer_phone,
                'email' => $r->customer_email,
                'customer_email' => $r->customer_email,
                'locale' => $wa['locale'],
                'guest_num' => (int) $r->guest_count,
                'guest_count' => (int) $r->guest_count,
                'adults' => (int) ($r->adults ?? $r->guest_count),
                'kids' => (int) ($r->kids ?? 0),
                'reserve_date' => $rDate,
                'reservation_date' => $rDate,
                'reserve_time' => substr((string) $r->reservation_time, 0, 5),
                'reserve_time_format' => substr((string) $r->reservation_time, 0, 5),
                'reservation_time' => substr((string) $r->reservation_time, 0, 5),
                'preferred_zone' => $r->preferred_zone,
                'preferred_zone_label' => $r->preferred_zone === 'beach' ? 'Bãi Cát (Bàn 11-30)' : 'Trong Nhà (Bàn 01-10)',
                'assigned_table_id' => $hasTable ? (int) $r->assigned_table_id : null,
                'table_name' => $hasTable ? ('Bàn ' . str_pad((string) $r->assigned_table_id, 2, '0', STR_PAD_LEFT)) : null,
                'status' => $status,
                'status_label' => $statusLabel,
                'is_past' => $isPast,
                'is_assigned' => $hasTable,
                'is_pending_unassigned' => $isPendingUnassigned,
                'deposit_required' => (int) ($r->deposit_required ?? 0),
                'deposit_amount' => (float) ($r->deposit_amount ?? 0),
                'deposit_unit_amount' => (float) ($r->deposit_unit_amount ?? 0),
                'deposit_reason' => $r->deposit_reason ?? null,
                'deposit_status' => (string) ($r->deposit_status ?? 'exempt'),
                'deposit_vietqr_url' => $r->deposit_vietqr_url ?? null,
                'email_status' => $r->email_status ?? null,
                'confirmation_email_sent_at' => $r->confirmation_email_sent_at ?? null,
                'whatsapp_opened_at' => $r->whatsapp_opened_at ?? null,
                'whatsapp_opened_label' => $wa['opened_label'] ?? null,
                'whatsapp' => $wa,
                'comment' => $r->notes ?? '',
                'notes' => $r->notes ?? '',
                'created_at' => $r->created_at,
            ];
        });

        // Actionable pending count: Only upcoming/today reservations with NO table assigned yet
        $pendingCount = $list->where('is_pending_unassigned', true)->count();
        $maxId = (int) ($rows->max('id') ?? 0);

        return [
            'list' => $list,
            'pending_count' => $pendingCount,
            'max_id' => $maxId,
        ];
    }

    /**
     * GET /bamboo/api/v1/mobile/bootstrap
     * Downloads complete Menu, Categories, 50 Tables, Printers & Settings for Offline SQLite/Hive cache.
     */
    public function bootstrap(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);
        $data = $this->getBootstrapData($staff);
        return response()->json($data);
    }

    /**
     * GET /bamboo/api/v1/mobile/sync-delta
     * High-speed 2-second real-time delta sync for 50 tables, active orders, QR alerts, and Sunmi Auto-Print jobs.
     */
    public function syncDelta(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);
        $this->recordRelayHeartbeatIfApplicable($request, $staff);

        $cms = $this->systemController->getCmsSettings();
        $bankConfig = [
            'bank_short_name' => BambooPrintService::normalizeBankCode($cms['bank_short_name'] ?? 'ICB'),
            'account_no' => preg_replace('/[^a-zA-Z0-9]/', '', (string) ($cms['bank_account'] ?? '106877259008')),
            'account_name' => $cms['bank_holder'] ?? 'TA NGOC THU',
        ];

        $sinceOrderId = (int) $request->query('since_order_id', 0);
        $sinceJobId = (int) $request->query('since_job_id', 0);
        $paperWidth = $request->query('paper_width', '80mm') === '58mm' ? '58mm' : '80mm';

        // 1. Load 50 Tables + Active Sessions
        $tables = DB::table('dining_tables')
            ->where('is_enabled', 1)
            ->orderBy('priority')
            ->get();

        $openSessions = DB::table('bamboo_table_sessions')
            ->whereIn('status', ['open', 'billing'])
            ->get()
            ->keyBy('dining_table_id');

        $sessionIds = $openSessions->pluck('id')->all();
        $ordersBySession = collect();

        if (!empty($sessionIds)) {
            $orders = DB::table('orders')
                ->whereIn('table_session_id', $sessionIds)
                ->orderBy('order_id')
                ->get();

            $orderIds = $orders->pluck('order_id')->all();
            $orderItems = !empty($orderIds)
                ? DB::table('order_menus')->whereIn('order_id', $orderIds)->get()->groupBy('order_id')
                : collect();

            foreach ($orders as $order) {
                $order->items = $orderItems->get($order->order_id, collect())->values();
            }

            $ordersBySession = $orders->groupBy('table_session_id');
        }

        $waitWarnMins = max(1, (int) ($cms['wait_warning_minutes'] ?? 15));
        $waitOverdueMins = max($waitWarnMins + 1, (int) ($cms['wait_overdue_minutes'] ?? 25));

        $resContext = $this->getTodayReservationContext();
        $tableResMap = $resContext['table_map'];
        $printJobsByOrderStation = $this->batchLoadLatestPrintJobsByOrder($ordersBySession->flatten(1)->pluck('order_id')->all());
        $receiptJobsByTable = $this->batchLoadReceiptJobsByTable($openSessions->keys()->all());

        $tablesPayload = $tables->map(function ($t) use ($openSessions, $ordersBySession, $bankConfig, $waitWarnMins, $waitOverdueMins, $tableResMap, $printJobsByOrderStation, $receiptJobsByTable) {
            $sess = $openSessions->get($t->id);
            $orders = $sess ? $ordersBySession->get($sess->id, collect())->values() : collect();

            $mergedItems = [];
            $cancelledItems = [];
            $latestOrderStatus = 'completed';
            $lastOrderCreatedAt = null;
            $lastOrderTimeStr = null;
            foreach ($orders as $o) {
                $oPosStatus = $o->pos_status ?? $this->mapStatusIdToPosStatus((int) $o->status_id);
                $latestOrderStatus = $oPosStatus;
                $oCreated = !empty($o->created_at) ? (string) $o->created_at : null;
                $oTimeStr = !empty($o->order_time) ? substr((string) $o->order_time, 0, 8) : null;
                if ($oCreated) {
                    $lastOrderCreatedAt = $oCreated;
                }
                if ($oTimeStr) {
                    $lastOrderTimeStr = $oTimeStr;
                }
                $itemConfirmedTime = $oTimeStr ?: ($oCreated ? date('H:i:s', strtotime($oCreated)) : '');

                foreach ($o->items as $it) {
                    if (!empty($it->is_cancelled)) {
                        $cancelledItems[] = [
                            'order_menu_id' => (int) $it->order_menu_id,
                            'order_id' => (int) $o->order_id,
                            'menu_id' => (int) $it->menu_id,
                            'name' => $it->name,
                            'qty' => (int) $it->quantity,
                            'price' => (float) $it->price,
                            'subtotal' => (float) $it->subtotal,
                            'cancel_reason' => $it->cancel_reason ?? 'Khách đổi ý',
                            'cancelled_at' => $it->cancelled_at,
                        ];
                        continue;
                    }

                    $mId = (int) $it->menu_id;
                    $groupKey = $mId > 0 ? ('m_' . $mId) : ('custom_' . md5(mb_strtolower(trim($it->name), 'UTF-8')));
                    $cNote = trim((string) ($it->comment ?? ''));
                    if (!isset($mergedItems[$groupKey])) {
                        $mergedItems[$groupKey] = [
                            'order_menu_id' => (int) $it->order_menu_id,
                            'order_id' => (int) $o->order_id,
                            'round_number' => (int) ($o->round_number ?? 1),
                            'confirmed_at_time' => $itemConfirmedTime,
                            'order_source' => $o->order_source ?? 'pos',
                            'order_pos_status' => $oPosStatus,
                            'menu_id' => $mId,
                            'is_custom' => !empty($it->is_custom) || $mId === 0,
                            'name' => $it->name,
                            'qty' => (int) $it->quantity,
                            'price' => (float) $it->price,
                            'subtotal' => (float) $it->subtotal,
                            'note' => $cNote,
                            'item_status' => $it->item_status ?? 'pending',
                            'printer_station' => $it->printer_station ?? 'kitchen',
                            'rounds' => [(int) ($o->round_number ?? 1)],
                        ];
                    } else {
                        // Increase quantity when same dish is ordered in subsequent rounds
                        $mergedItems[$groupKey]['qty'] += (int) $it->quantity;
                        $mergedItems[$groupKey]['subtotal'] += (float) $it->subtotal;
                        if ($itemConfirmedTime) {
                            $mergedItems[$groupKey]['confirmed_at_time'] = $itemConfirmedTime;
                        }
                        $rNum = (int) ($o->round_number ?? 1);
                        if (!in_array($rNum, $mergedItems[$groupKey]['rounds'], true)) {
                            $mergedItems[$groupKey]['rounds'][] = $rNum;
                        }
                        if ($cNote !== '' && !str_contains($mergedItems[$groupKey]['note'], $cNote)) {
                            $mergedItems[$groupKey]['note'] = $mergedItems[$groupKey]['note']
                                ? ($mergedItems[$groupKey]['note'] . '; ' . $cNote)
                                : $cNote;
                        }
                    }
                }
            }
            $flatItems = array_values($mergedItems);

            $status = $t->current_status ?: 'available';
            if ($sess && $status === 'available') {
                $status = 'occupied';
            }
            if (!$sess && $status === 'occupied') {
                $status = 'available';
            }

            $openDt = ($sess && !empty($sess->opened_at)) ? self::parseDbTimestamp((string) $sess->opened_at) : null;
            $minutesSeated = $openDt
                ? max(1, (int) round((now()->timestamp - $openDt->timestamp) / 60))
                : 0;

            $openedAtDisplay = '';
            $openedAtTime = '';
            if ($openDt) {
                $dtOpen = $openDt->copy()->timezone('Asia/Ho_Chi_Minh');
                $openedAtDisplay = $dtOpen->format('H:i (d/m/Y)');
                $openedAtTime = $dtOpen->format('H:i');
            }

            $lastOrderConfirmedDisplay = '';
            $lastOrderConfirmedTime = $lastOrderTimeStr ?: '';
            if ($lastOrderCreatedAt && ($ordDt = self::parseDbTimestamp((string) $lastOrderCreatedAt))) {
                $dtOrd = $ordDt->copy()->timezone('Asia/Ho_Chi_Minh');
                $lastOrderConfirmedDisplay = $dtOrd->format('H:i:s (d/m/Y)');
                if (!$lastOrderConfirmedTime) {
                    $lastOrderConfirmedTime = $dtOrd->format('H:i:s');
                }
            } elseif ($openedAtDisplay) {
                $lastOrderConfirmedDisplay = $openedAtDisplay;
                $lastOrderConfirmedTime = $openedAtTime;
            }

            $waitLevel = 'normal';
            if ($sess && $status !== 'available' && $status !== 'cleaning') {
                if ($minutesSeated >= $waitOverdueMins) {
                    $waitLevel = 'overdue';
                } elseif ($minutesSeated >= $waitWarnMins) {
                    $waitLevel = 'warning';
                }
            }

            $v2Meta = $sess
                ? $this->buildSessionRoundsAndMeta(
                    $sess,
                    $orders,
                    $printJobsByOrderStation,
                    $receiptJobsByTable->get($t->id, collect())
                )
                : null;

            return [
                'id' => (int) $t->id,
                'name' => $t->name,
                'table_code' => $t->table_code,
                'qr_token' => $t->qr_token,
                'zone_code' => $t->zone_code,
                'zone_name' => $t->zone_name,
                'status' => $status,
                'matched_reservation' => !$sess ? ($tableResMap[$t->id] ?? null) : null,
                'minutes_seated' => $minutesSeated,
                'wait_level' => $waitLevel,
                'latest_order_status' => $sess ? $latestOrderStatus : null,
                'session' => $sess ? [
                    'id' => (int) $sess->id,
                    'session_code' => $sess->session_code,
                    'status' => $sess->status,
                    'guest_count' => (int) $sess->guest_count,
                    'total_rounds' => (int) $sess->total_rounds,
                    'subtotal' => (float) $sess->subtotal,
                    'discount_amount' => (float) $sess->discount_amount,
                    'total_amount' => (float) $sess->total_amount,
                    'opened_at' => $sess->opened_at,
                    'opened_at_display' => $openedAtDisplay,
                    'opened_at_time' => $openedAtTime,
                    'last_order_confirmed_at' => $lastOrderConfirmedDisplay,
                    'last_order_time' => $lastOrderConfirmedTime,
                    'minutes_seated' => $minutesSeated,
                    'wait_level' => $waitLevel,
                    'is_overdue_150' => $v2Meta['is_overdue_150'],
                    'bill_printed' => $v2Meta['bill_printed'],
                    'split_data' => $v2Meta['split_data'],
                    'orders_rounds' => $v2Meta['orders_rounds'],
                    'bill_lang' => $sess->bill_lang ?? null,
                    'resolved_bill_lang' => ($billCtx = BambooSystemController::resolveSessionBillContext($sess))['lang'],
                    'resolved_bill_source' => $billCtx['reservation_code'],
                    'bill_printed_at_hm' => $billCtx['printed_at_hm'],
                    'payment_method' => BambooSystemController::normalizePosPaymentMethod($sess->payment_method ?? null),
                    'vietqr_memo' => 'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) $t->table_code)),
                    'items' => $flatItems,
                    'cancelled_items' => $cancelledItems,
                    'orders_summary' => $orders->map(fn($o) => [
                        'order_id' => (int) $o->order_id,
                        'round_number' => (int) ($o->round_number ?? 1),
                        'order_source' => $o->order_source ?? 'pos',
                        'pos_status' => $o->pos_status ?? $this->mapStatusIdToPosStatus((int) $o->status_id),
                        'status_id' => (int) $o->status_id,
                        'order_time' => $o->order_time,
                        'order_total' => (float) $o->order_total,
                        'comment' => $o->comment,
                    ])->values(),
                    'vietqr_url' => BambooPrintService::generateVietQrUrl(
                        (float) $sess->total_amount,
                        'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) $t->table_code)),
                        $bankConfig
                    ),
                ] : null,
            ];
        });

        // 2. Today's Active Orders for KDS & Order Status Pipeline
        $today = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
        $todayOrdersRaw = DB::table('orders')
            ->leftJoin('dining_tables', 'orders.dining_table_id', '=', 'dining_tables.id')
            ->select(
                'orders.*',
                'dining_tables.name as table_name',
                'dining_tables.zone_name as table_zone_name',
                'dining_tables.zone_code as table_zone_code'
            )
            ->where('orders.order_date', $today)
            ->orderByDesc('orders.order_id')
            ->limit(60)
            ->get();

        $todayOrderIds = $todayOrdersRaw->pluck('order_id')->all();
        $todayItemsByOrder = !empty($todayOrderIds)
            ? DB::table('order_menus')->whereIn('order_id', $todayOrderIds)->get()->groupBy('order_id')
            : collect();

        $activeOrders = $todayOrdersRaw->map(function ($o) use ($todayItemsByOrder) {
            $posStatus = $o->pos_status ?? $this->mapStatusIdToPosStatus((int) $o->status_id);
            $items = $todayItemsByOrder->get($o->order_id, collect())->map(fn($it) => [
                'order_menu_id' => (int) $it->order_menu_id,
                'menu_id' => (int) $it->menu_id,
                'name' => BambooPrintService::cleanVietnameseDishName((string) $it->name),
                'qty' => (int) $it->quantity,
                'price' => (float) $it->price,
                'subtotal' => (float) $it->subtotal,
                'note' => $it->comment ?? '',
                'item_status' => $it->item_status ?? 'pending',
                'item_status_label' => self::translateKdsItemStatus((string) ($it->item_status ?? 'pending')),
                'printer_station' => $it->printer_station ?? 'kitchen',
            ])->values();

            return [
                'order_id' => (int) $o->order_id,
                'dining_table_id' => $o->dining_table_id ? (int) $o->dining_table_id : null,
                'table_session_id' => $o->table_session_id ? (int) $o->table_session_id : null,
                'table_name' => $o->table_name ?: $o->first_name,
                'zone_name' => $o->table_zone_name ?: '',
                'round_number' => (int) ($o->round_number ?? 1),
                'order_source' => $o->order_source ?? 'pos',
                'pos_status' => $posStatus,
                'pos_status_label' => $this->getPosStatusLabel($posStatus),
                'status_id' => (int) $o->status_id,
                'total_items' => (int) $o->total_items,
                'order_total' => (float) $o->order_total,
                'payment' => $o->payment,
                'comment' => $o->comment,
                'staff_name' => $o->staff_name ?? '',
                'order_time' => $o->order_time,
                'order_date' => $o->order_date,
                'items' => $items,
            ];
        });

        // 3. New Orders since $sinceOrderId (for Real-time Sound + Vibration Alert)
        $maxOrderId = (int) ($todayOrdersRaw->max('order_id') ?? 0);
        $newOrders = $sinceOrderId > 0
            ? $activeOrders->filter(fn($o) => $o['order_id'] > $sinceOrderId)->values()
            : collect();

        // 4. Pending & Confirmed Table Reservations (From Website & Online Guests)
        $sinceReservationId = (int) $request->query('since_reservation_id', 0);
        $resBundle = $this->getFormattedReservations();
        $pendingReservations = $resBundle['list'];
        $pendingReservationsCount = (int) $resBundle['pending_count'];
        $maxReservationId = (int) $resBundle['max_id'];

        $newReservations = $sinceReservationId > 0
            ? $pendingReservations->filter(fn($r) => $r['id'] > $sinceReservationId && $r['is_pending_unassigned'])->values()
            : collect();

        // 5. Pending Table Service Calls (QR Bell)
        $serviceCalls = DB::table('bamboo_service_calls')
            ->join('dining_tables', 'bamboo_service_calls.dining_table_id', '=', 'dining_tables.id')
            ->select(
                'bamboo_service_calls.*',
                'dining_tables.name as table_name',
                'dining_tables.zone_name'
            )
            ->where('bamboo_service_calls.status', 'pending')
            ->orderByDesc('bamboo_service_calls.id')
            ->get();

        // 6. Pending Print Jobs for Auto-Print (Kitchen Ticket, Bar Ticket, Customer Receipt)
        $printJobsQuery = DB::table('bamboo_print_jobs')
            ->where('status', 'pending')
            ->orderBy('id');

        if ($sinceJobId > 0) {
            $printJobsQuery->where('id', '>', $sinceJobId);
        }

        $pendingPrintJobs = $printJobsQuery->limit(15)->get()->map(function ($job) use ($paperWidth) {
            $payload = json_decode((string) $job->payload, true) ?: [];
            $jobPaper = $job->paper_width ?: $paperWidth;
            $escPosBinary = $this->printService->buildEscPosBinary($payload, $jobPaper);

            return [
                'id' => (int) $job->id,
                'order_id' => $job->order_id ? (int) $job->order_id : null,
                'dining_table_id' => $job->dining_table_id ? (int) $job->dining_table_id : null,
                'station' => $job->station,
                'job_type' => $job->job_type ?? ($job->station === 'cashier' ? 'customer_receipt' : ($job->station === 'bar' ? 'bar_ticket' : 'kitchen_ticket')),
                'printer_name' => $job->printer_name ?? '',
                'connection_type' => $job->connection_type ?? 'lan',
                'printer_target' => $job->printer_target ?? '',
                'paper_width' => $jobPaper,
                'copies' => (int) ($job->copies ?? 1),
                'payload' => $payload,
                'escpos_base64' => base64_encode($escPosBinary),
                'rawbt_url' => 'rawbt:base64,' . base64_encode($escPosBinary),
                'print_url' => BambooPrintService::buildSignedPrintUrl('job', (int) $job->id, ['paper' => $jobPaper]),
                'created_at' => $job->created_at,
            ];
        });

        $maxJobId = (int) (DB::table('bamboo_print_jobs')->max('id') ?? 0);

        // 7. KDS Ready Notifications (Món xong từ Bếp & Bar)
        $kdsReadyNotifications = Schema::hasTable('bamboo_kds_notifications')
            ? DB::table('bamboo_kds_notifications')
                ->where('is_acknowledged', 0)
                ->orderByDesc('id')
                ->limit(10)
                ->get()
            : collect();

        // 8. Quick Daily KPI Summary
        $paidToday = (float) DB::table('bamboo_table_sessions')
            ->where('status', 'closed')
            ->whereDate('closed_at', $today)
            ->sum('total_amount');

        $openFloorTotal = (float) $openSessions->sum('total_amount');
        $printerHealth = $this->getPrinterHealth();
        $soldOutIds = Schema::hasColumn('menus', 'is_sold_out')
            ? DB::table('menus')->where('is_sold_out', 1)->pluck('menu_id')->map(fn ($id) => (int) $id)->values()->all()
            : [];

        return response()->json([
            'ok' => true,
            'server_time' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s'),
            'max_order_id' => $maxOrderId,
            'max_reservation_id' => $maxReservationId,
            'max_job_id' => $maxJobId,
            'printer_health' => $printerHealth,
            'popular_menu_ids' => $this->getPopularMenuIds14Days(),
            'sold_out_ids' => $soldOutIds,
            'kpi' => [
                'occupied_tables' => $openSessions->count(),
                'total_tables' => $tables->count(),
                'open_floor_total' => RevenueAccess::canView($staff) ? $openFloorTotal : null,
                'paid_today_total' => RevenueAccess::canView($staff) ? $paidToday : null,
                'pending_reservations_count' => $pendingReservationsCount,
                'tonight_reservations_count' => $resContext['tonight_count'],
                'pending_calls_count' => $serviceCalls->count(),
                'pending_print_jobs_count' => $pendingPrintJobs->count(),
            ],
            'tables' => $tablesPayload,
            'active_orders' => $activeOrders,
            'new_orders' => $newOrders,
            'max_order_id' => $maxOrderId,
            'pending_reservations' => $pendingReservations,
            'new_reservations' => $newReservations,
            'max_reservation_id' => $maxReservationId,
            'service_calls' => $serviceCalls,
            'pending_print_jobs' => $pendingPrintJobs,
            'kds_ready_notifications' => $kdsReadyNotifications,
            'app_version' => $this->getAppVersionManifest(),
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/orders/place
     * Places a new order or appends a round to a table session (supports Offline Sync UUID deduplication).
     */
    public function placeOrder(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Vui lòng đăng nhập'], 401);
        }

        // Check Offline UUID deduplication first
        $clientOrderUuid = trim((string) $request->input('client_order_uuid', ''));
        if (!empty($clientOrderUuid) && Schema::hasColumn('orders', 'client_order_uuid')) {
            $existingOrder = DB::table('orders')->where('client_order_uuid', $clientOrderUuid)->first();
            if ($existingOrder) {
                return response()->json([
                    'ok' => true,
                    'deduplicated' => true,
                    'order_id' => (int) $existingOrder->order_id,
                    'table_session_id' => (int) $existingOrder->table_session_id,
                    'message' => 'Đơn ngoại tuyến đã được đồng bộ trước đó (chống trùng lặp).',
                ]);
            }
        }

        $tableId = (int) $request->input('table_id', 0);
        $table = DB::table('dining_tables')->where('id', $tableId)->first();
        if (!$table) {
            return response()->json(['ok' => false, 'message' => 'Vui lòng chọn bàn hợp lệ!'], 422);
        }

        $rawItems = $request->input('items', []);
        if (empty($rawItems) || !is_array($rawItems)) {
            return response()->json(['ok' => false, 'message' => 'Giỏ hàng đang trống!'], 422);
        }

        $orderNote = trim((string) $request->input('note', ''));
        $paperWidth = $request->input('paper_width', '80mm') === '58mm' ? '58mm' : '80mm';
        $targetPrinter = $request->input('target_printer', 'all');

        $menuIds = collect($rawItems)->pluck('menu_id')->map(fn($id) => (int) $id)->all();
        $dbMenus = DB::table('menus')
            ->leftJoin('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id')
            ->select('menus.*', 'categories.printer_station as category_station')
            ->whereIn('menus.menu_id', $menuIds)
            ->get()
            ->keyBy('menu_id');

        $preparedItems = [];
        $orderTotal = 0.0;
        $totalQty = 0;

        foreach ($rawItems as $row) {
            $mId = (int) ($row['menu_id'] ?? 0);
            $qty = max(1, (int) ($row['qty'] ?? 1));
            $itemNote = trim((string) ($row['note'] ?? ''));

            $menuRow = $dbMenus->get($mId);
            if (!$menuRow) {
                continue;
            }

            $price = (float) $menuRow->menu_price;
            if ($price <= 0) {
                $customPrice = (float) ($row['custom_price'] ?? $row['price'] ?? 0);
                if ($customPrice > 0) {
                    $price = $customPrice;
                }
            }
            $subtotal = $price * $qty;
            $orderTotal += $subtotal;
            $totalQty += $qty;

            $preparedItems[] = [
                'menu_id' => $mId,
                'name' => $menuRow->menu_name_vi ?: $menuRow->menu_name,
                'name_vi' => $menuRow->menu_name_vi ?: $menuRow->menu_name,
                'name_en' => $menuRow->menu_name,
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $subtotal,
                'note' => $itemNote,
                'printer_station' => BambooPrintService::resolvePrinterStation($menuRow, (object) ['printer_station' => $menuRow->category_station ?? null]),
            ];
        }

        if (empty($preparedItems)) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy món ăn hợp lệ!'], 422);
        }

        return DB::transaction(function () use (
            $table,
            $staff,
            $preparedItems,
            $orderTotal,
            $totalQty,
            $orderNote,
            $paperWidth,
            $clientOrderUuid,
            $targetPrinter,
            $request
        ) {
            $activeSession = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $table->id)
                ->whereIn('status', ['open', 'billing'])
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if (!$activeSession) {
                $roundNumber = 1;
                $tableSessionId = DB::table('bamboo_table_sessions')->insertGetId([
                    'dining_table_id' => $table->id,
                    'session_code' => 'TB' . str_pad((string) $table->id, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(5)),
                    'status' => 'open',
                    'guest_count' => max(1, (int) $request->input('guest_count', 2)),
                    'total_rounds' => 1,
                    'subtotal' => $orderTotal,
                    'discount_amount' => 0,
                    'total_amount' => $orderTotal,
                    'payment_method' => 'cod',
                    'payment_status' => 'unpaid',
                    'notes' => $orderNote ?: null,
                    'opened_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $tableSessionId = $activeSession->id;
                $roundNumber = ((int) $activeSession->total_rounds) + 1;
                $newSubtotal = ((float) $activeSession->subtotal) + $orderTotal;
                $discount = (float) $activeSession->discount_amount;
                $newTotal = max(0, $newSubtotal - $discount);

                $updateData = [
                    'total_rounds' => $roundNumber,
                    'subtotal' => $newSubtotal,
                    'total_amount' => $newTotal,
                    'updated_at' => now(),
                ];
                if ($request->has('guest_count') && (int) $request->input('guest_count') > 0) {
                    $updateData['guest_count'] = (int) $request->input('guest_count');
                }

                DB::table('bamboo_table_sessions')
                    ->where('id', $activeSession->id)
                    ->update($updateData);
            }

            DB::table('dining_tables')->where('id', $table->id)->update([
                'current_status' => 'occupied',
                'updated_at' => now(),
            ]);

            $commentSummary = "[{$table->name} - {$table->zone_name} | Lượt #{$roundNumber} | NV: {$staff->name}] " . $orderNote;

            $orderInsert = [
                'customer_id' => null,
                'first_name' => $table->name . ' (' . $table->zone_name . ')',
                'last_name' => $staff->name,
                'email' => 'bamboorestaurant@gmail.com',
                'telephone' => '+84 989 259 626',
                'location_id' => 1,
                'dining_table_id' => $table->id,
                'table_session_id' => $tableSessionId,
                'address_id' => null,
                'cart' => json_encode($preparedItems, JSON_UNESCAPED_UNICODE),
                'total_items' => $totalQty,
                'comment' => trim($commentSummary),
                'payment' => 'cod',
                'order_type' => 'dinein',
                'order_source' => 'pos',
                'round_number' => $roundNumber,
                'order_time' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s'),
                'order_date' => now()->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d'),
                'order_total' => $orderTotal,
                'status_id' => 3, // Đang chế biến
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'invoice_prefix' => 'BB-POS-',
                'invoice_date' => now(),
                'hash' => md5(uniqid('bamboo-pos-', true)),
                'processed' => 1,
                'order_time_is_asap' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('orders', 'client_order_uuid') && !empty($clientOrderUuid)) {
                $orderInsert['client_order_uuid'] = $clientOrderUuid;
            }
            if (Schema::hasColumn('orders', 'pos_status')) {
                $orderInsert['pos_status'] = 'cooking';
            }
            if (Schema::hasColumn('orders', 'staff_user_id')) {
                $orderInsert['staff_user_id'] = $staff->user_id;
                $orderInsert['staff_name'] = $staff->name;
            }

            $orderId = DB::table('orders')->insertGetId($orderInsert);

            foreach ($preparedItems as $item) {
                $omInsert = [
                    'order_id' => $orderId,
                    'menu_id' => $item['menu_id'],
                    'name' => $item['name_vi'] . ' / ' . $item['name_en'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                    'option_values' => null,
                    'comment' => $item['note'] ?: null,
                ];
                if (Schema::hasColumn('order_menus', 'item_status')) {
                    $omInsert['item_status'] = 'cooking';
                    $omInsert['printer_station'] = $item['printer_station'];
                }
                DB::table('order_menus')->insert($omInsert);
            }

            DB::table('order_totals')->insert([
                [
                    'order_id' => $orderId,
                    'code' => 'subtotal',
                    'title' => 'Tạm tính / Subtotal',
                    'value' => $orderTotal,
                    'priority' => 1,
                    'is_summable' => 0,
                ],
                [
                    'order_id' => $orderId,
                    'code' => 'total',
                    'title' => 'Tổng cộng / Total',
                    'value' => $orderTotal,
                    'priority' => 99,
                    'is_summable' => 0,
                ],
            ]);

            // Update active staff shift order count
            if ($staff->active_shift) {
                DB::table('bamboo_staff_shifts')
                    ->where('id', $staff->active_shift->id)
                    ->increment('orders_handled');
            }

            $currentGuestCount = (int) ($request->input('guest_count') ?: ($activeSession ? $activeSession->guest_count : 2));

            $shouldPrint = $request->has('print_ticket') ? $request->boolean('print_ticket') : true;

            // Route Kitchen & Bar Auto-Print Jobs (Respecting Selected Target Printer)
            $printJobIds = $shouldPrint
                ? $this->printService->routeOrderPrintJobs(
                    orderId: $orderId,
                    diningTableId: (int) $table->id,
                    tableLabel: $table->name,
                    zoneName: $table->zone_name,
                    roundNumber: $roundNumber,
                    items: $preparedItems,
                    orderSource: 'pos',
                    orderNote: $orderNote,
                    paperWidth: $paperWidth,
                    targetPrinter: $targetPrinter,
                    guestCount: $currentGuestCount
                )
                : [];

            $createdJobs = !empty($printJobIds)
                ? DB::table('bamboo_print_jobs')->whereIn('id', $printJobIds)->get()->map(function ($job) use ($paperWidth) {
                    $payload = json_decode((string) $job->payload, true) ?: [];
                    $jobPaper = $job->paper_width ?: $paperWidth;
                    $escPosBinary = $this->printService->buildEscPosBinary($payload, $jobPaper);

                    return [
                        'id' => (int) $job->id,
                        'station' => $job->station,
                        'job_type' => $job->job_type ?? ($job->station === 'bar' ? 'bar_ticket' : 'kitchen_ticket'),
                        'printer_name' => $job->printer_name ?? '',
                        'printer_target' => $job->printer_target ?? '',
                        'paper_width' => $jobPaper,
                        'payload' => $payload,
                        'escpos_base64' => base64_encode($escPosBinary),
                        'rawbt_url' => 'rawbt:base64,' . base64_encode($escPosBinary),
                        'print_url' => BambooPrintService::buildSignedPrintUrl('job', (int) $job->id, ['paper' => $jobPaper]),
                    ];
                })
                : collect();

            $msg = $shouldPrint
                ? "Đã in phiếu Lượt #{$roundNumber} ({$table->name}) và chuyển lệnh tới Bếp & Quầy Bar thành công!"
                : "Đã ghi món vào {$table->name}, không in phiếu";

            return response()->json([
                'ok' => true,
                'order_id' => $orderId,
                'table_session_id' => $tableSessionId,
                'round_number' => $roundNumber,
                'table_name' => $table->name,
                'zone_name' => $table->zone_name,
                'order_total' => $orderTotal,
                'print_jobs' => $createdJobs,
                'message' => $msg,
            ]);
        });
    }

    /**
     * POST /bamboo/api/v1/mobile/orders/update-status
     * Updates order status across the 4-stage pipeline:
     * pending_confirm (Chờ xác nhận) -> cooking (Đang chế biến) -> ready (Sẵn sàng phục vụ) -> completed (Đã hoàn thành / Thanh toán)
     */
    public function updateOrderStatus(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);

        $orderId = (int) $request->input('order_id', 0);
        $posStatus = trim((string) $request->input('pos_status', 'cooking'));
        $orderMenuId = (int) $request->input('order_menu_id', 0);

        if ($orderMenuId > 0 && Schema::hasColumn('order_menus', 'item_status')) {
            $itemStatus = $request->input('item_status', 'ready');
            DB::table('order_menus')->where('order_menu_id', $orderMenuId)->update([
                'item_status' => $itemStatus,
            ]);
            return response()->json([
                'ok' => true,
                'message' => 'Đã cập nhật trạng thái món ăn!',
            ]);
        }

        $order = DB::table('orders')->where('order_id', $orderId)->first();
        if (!$order) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy đơn hàng!'], 404);
        }

        $statusId = match ($posStatus) {
            'pending_confirm' => 1,
            'cooking' => 3,
            'ready' => 4,
            'completed' => 5,
            default => 3,
        };

        $updateData = [
            'status_id' => $statusId,
            'status_updated_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('orders', 'pos_status')) {
            $updateData['pos_status'] = $posStatus;
        }
        DB::table('orders')->where('order_id', $orderId)->update($updateData);

        if (Schema::hasColumn('order_menus', 'item_status')) {
            $mappedItemStatus = match ($posStatus) {
                'pending_confirm' => 'pending',
                'cooking' => 'cooking',
                'ready' => 'ready',
                'completed' => 'served',
                default => 'cooking',
            };
            DB::table('order_menus')->where('order_id', $orderId)->update([
                'item_status' => $mappedItemStatus,
            ]);
        }

        // Update table visual status if order was QR attention and now confirmed/cooking
        if ($order->dining_table_id && in_array($posStatus, ['cooking', 'ready'], true)) {
            DB::table('dining_tables')
                ->where('id', $order->dining_table_id)
                ->where('current_status', 'attention')
                ->update(['current_status' => 'occupied', 'updated_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'order_id' => $orderId,
            'pos_status' => $posStatus,
            'pos_status_label' => $this->getPosStatusLabel($posStatus),
            'message' => 'Đã chuyển trạng thái đơn #' . $orderId . ' sang: ' . $this->getPosStatusLabel($posStatus),
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/tables/action
     * Delegates table operations (open, qty adjust, remove item, discount, transfer/merge, checkout + auto receipt print).
     */
    public function tableAction(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);

        $action = $request->input('action');
        $tableId = (int) $request->input('table_id', 0);
        $perms = $staff->permissions;
        $isPrivileged = in_array($staff->pos_role, ['manager', 'cashier'], true);

        // Staff acknowledges a customer service call (Bấm Xác nhận với khách hàng)
        if ($action === 'acknowledge_call') {
            try {
                $callId = (int) $request->input('call_id', 0);
                $callQuery = DB::table('bamboo_service_calls');
                if ($callId > 0) {
                    $callQuery->where('id', $callId);
                } elseif ($tableId > 0) {
                    $callQuery->where('dining_table_id', $tableId)->where('status', 'pending');
                } else {
                    return response()->json(['ok' => false, 'message' => 'Thiếu thông tin bàn hoặc cuộc gọi!'], 422);
                }

                $call = $callQuery->first();
                if ($call) {
                    DB::table('bamboo_service_calls')->where('id', $call->id)->update([
                        'status' => 'completed',
                        'resolved_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $hasOtherPending = DB::table('bamboo_service_calls')
                        ->where('dining_table_id', $call->dining_table_id)
                        ->where('status', 'pending')
                        ->exists();

                    if (!$hasOtherPending) {
                        $hasOpenSess = DB::table('bamboo_table_sessions')
                            ->where('dining_table_id', $call->dining_table_id)
                            ->whereIn('status', ['open', 'billing'])
                            ->exists();

                        DB::table('dining_tables')->where('id', $call->dining_table_id)->update([
                            'current_status' => $hasOpenSess ? 'occupied' : 'available',
                            'updated_at' => now(),
                        ]);
                    }
                }

                return response()->json([
                    'ok' => true,
                    'message' => 'Đã xác nhận tiếp nhận yêu cầu của khách hàng thành công!',
                    'call_id' => $call ? $call->id : $callId,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('acknowledge_call error: ' . $e->getMessage());
                return response()->json([
                    'ok' => false,
                    'message' => 'Lỗi xử lý xác nhận: ' . $e->getMessage()
                ], 500);
            }
        }

        // Cho phép nhân viên phục vụ hủy món / thêm món tùy biến
        if (in_array($action, ['cancel_item', 'add_custom_item'], true)) {
            return $this->systemController->handlePosTableAction($request);
        }

        // TÍNH NĂNG GỘP BÀN, CHUYỂN BÀN, TÁCH BILL: Mọi vai trò nhân sự đều có quyền thực hiện
        if (in_array($action, ['transfer_table', 'merge_tables', 'split_bill_by_items', 'split_bill_equally', 'reset_split_bill', 'split_and_pay_items', 'mark_split_part_paid', 'clear_attention'], true)) {
            return $this->systemController->handlePosTableAction($request);
        }

        // XÁC NHẬN / TẮT THÔNG BÁO BÁO MÓN XONG TỪ KDS
        if ($action === 'kds_ack_notification') {
            return $this->systemController->handlePosTableAction($request);
        }

        if ($action === 'apply_happy_hour') {
            return response()->json(['ok' => false, 'message' => 'Giờ vàng đã ngừng áp dụng.'], 422);
        }

        if ($action === 'apply_discount') {
            $isManager = ($staff->pos_role === 'manager') || ((int) ($staff->super_user ?? 0) === 1);
            if (!$isManager) {
                $mgrPin = trim((string) $request->input('manager_pin', ''));
                $mgrOk = false;
                if ($mgrPin !== '') {
                    $mgrUser = DB::table('admin_users')
                        ->where('pin_code', $mgrPin)
                        ->where('status', 1)
                        ->where(function ($q) {
                            $q->where('pos_role', 'manager')->orWhere('super_user', 1);
                        })
                        ->first();
                    $mgrOk = $mgrUser !== null;
                }
                if (!$mgrOk) {
                    return response()->json([
                        'ok' => false,
                        'requires_manager_pin' => true,
                        'message' => 'Chỉ Quản lý mới được giảm giá! Vui lòng nhập PIN Quản lý.',
                    ], 403);
                }
            }
            return $this->systemController->handlePosTableAction($request);
        }
        if ($action === 'checkout' && empty($perms['can_checkout_bill'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền thanh toán hóa đơn!'], 403);
        }

        // HẠNG MỤC: MỞ BÀN TRƯỚC KHI GỌI MÓN (GUEST SEATED)
        if ($action === 'open_table') {
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if (!$table) {
                return response()->json(['ok' => false, 'message' => 'Bàn không tồn tại!'], 404);
            }

            $reservationId = (int) $request->input('reservation_id', 0);
            $matchedRes = ($reservationId > 0 && Schema::hasTable('bamboo_reservations'))
                ? DB::table('bamboo_reservations')->where('id', $reservationId)->first()
                : null;

            $guestCount = $request->filled('guest_count')
                ? max(1, (int) $request->input('guest_count', 2))
                : ($matchedRes && (int) ($matchedRes->guest_count ?? 0) > 0 ? (int) $matchedRes->guest_count : 2);
            $note = trim((string) $request->input('note', ''));

            $resBillLang = null;
            if ($matchedRes) {
                $loc = strtolower(trim((string) ($matchedRes->locale ?? '')));
                if (in_array($loc, ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'], true)) {
                    $resBillLang = $loc;
                }
            }

            $activeSession = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$activeSession) {
                $insertSession = [
                    'dining_table_id' => $tableId,
                    'session_code' => 'TB' . str_pad((string) $tableId, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(5)),
                    'status' => 'open',
                    'guest_count' => $guestCount,
                    'total_rounds' => 0,
                    'subtotal' => 0,
                    'discount_amount' => 0,
                    'total_amount' => 0,
                    'payment_method' => 'cod',
                    'payment_status' => 'unpaid',
                    'notes' => $note ?: null,
                    'opened_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($resBillLang !== null && Schema::hasColumn('bamboo_table_sessions', 'bill_lang')) {
                    $insertSession['bill_lang'] = $resBillLang;
                }
                $sessionId = DB::table('bamboo_table_sessions')->insertGetId($insertSession);
            } else {
                $sessionId = $activeSession->id;
                $updSession = [
                    'guest_count' => $guestCount,
                    'notes' => $note ?: $activeSession->notes,
                    'updated_at' => now(),
                ];
                if ($resBillLang !== null && empty($activeSession->bill_lang) && Schema::hasColumn('bamboo_table_sessions', 'bill_lang')) {
                    $updSession['bill_lang'] = $resBillLang;
                }
                DB::table('bamboo_table_sessions')
                    ->where('id', $sessionId)
                    ->update($updSession);
            }

            if ($matchedRes) {
                DB::table('bamboo_reservations')
                    ->where('id', $matchedRes->id)
                    ->update([
                        'assigned_table_id' => $tableId,
                        'status' => 'seated',
                        'updated_at' => now(),
                    ]);
            }

            DB::table('dining_tables')->where('id', $tableId)->update([
                'current_status' => 'occupied',
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'table_id' => $tableId,
                'session_id' => $sessionId,
                'guest_count' => $guestCount,
                'reservation_id' => $matchedRes ? (int) $matchedRes->id : null,
                'bill_lang' => $resBillLang,
                'message' => "Đã mở {$table->name} thành công cho {$guestCount} khách!",
            ]);
        }

        if ($action === 'update_guest_count') {
            $guestCount = max(1, (int) $request->input('guest_count', 2));
            DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->update([
                    'guest_count' => $guestCount,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'ok' => true,
                'guest_count' => $guestCount,
                'message' => 'Đã cập nhật số khách thành công!',
            ]);
        }

        // Báo dọn xong bàn -> chuyển về available
        if ($action === 'mark_table_cleaned') {
            DB::table('dining_tables')->where('id', $tableId)->update([
                'current_status' => 'available',
                'updated_at' => now(),
            ]);
            DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereNotNull('cleaning_started_at')
                ->update(['cleaning_started_at' => null]);

            return response()->json([
                'ok' => true,
                'table_id' => $tableId,
                'status' => 'available',
                'message' => 'Đã xác nhận dọn dẹp xong! Bàn sẵn sàng đón khách mới.',
            ]);
        }

        // HỦY / ĐÓNG BÀN ĐANG MỞ (DO NHẬP SAI, LỖI, KHÁCH VỀ...)
        if (in_array($action, ['cancel_table', 'void_table', 'close_error_table'], true)) {
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if (!$table) {
                return response()->json(['ok' => false, 'message' => 'Bàn không tồn tại!'], 404);
            }

            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Bàn này hiện không có phiên mở để hủy!'], 422);
            }

            $reason = trim((string) ($request->input('reason') ?: 'Nhân viên nhập sai / khách hủy bàn'));
            $staffName = $staff->name ?? 'Nhân viên phục vụ';

            return DB::transaction(function () use ($table, $tableId, $session, $reason, $staffName) {
                $orderIds = DB::table('orders')->where('table_session_id', $session->id)->pluck('order_id')->all();

                if (!empty($orderIds)) {
                    DB::table('order_menus')
                        ->whereIn('order_id', $orderIds)
                        ->where(function ($q) {
                            $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
                        })
                        ->update([
                            'is_cancelled' => 1,
                            'cancel_reason' => $reason,
                            'cancelled_at' => now(),
                            'cancelled_by' => $staffName,
                            'subtotal' => 0,
                        ]);

                    DB::table('orders')->whereIn('order_id', $orderIds)->update([
                        'status_id' => 7, // Canceled
                        'updated_at' => now(),
                    ]);
                }

                DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                    'status' => 'cancelled',
                    'notes' => ($session->notes ? $session->notes . ' | ' : '') . "ĐÃ HỦY BÀN: {$reason} (bởi {$staffName})",
                    'closed_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('dining_tables')->where('id', $tableId)->update([
                    'current_status' => 'available',
                    'updated_at' => now(),
                ]);

                DB::table('bamboo_service_calls')
                    ->where('dining_table_id', $tableId)
                    ->where('status', 'pending')
                    ->update(['status' => 'completed', 'resolved_at' => now(), 'updated_at' => now()]);

                DB::table('bamboo_print_jobs')
                    ->where('dining_table_id', $tableId)
                    ->where('status', 'pending')
                    ->update(['status' => 'completed', 'updated_at' => now()]);

                try {
                    DB::table('bamboo_void_logs')->insert([
                        'table_session_id' => $session->id,
                        'dining_table_id' => $tableId,
                        'table_name' => $table->name,
                        'item_name' => "[TOÀN BỘ BÀN] " . $table->name,
                        'qty_cancelled' => 1,
                        'unit_price' => (float) $session->total_amount,
                        'amount_cancelled' => (float) $session->total_amount,
                        'printer_station' => 'kitchen',
                        'cancel_reason' => $reason,
                        'cancelled_by' => $staffName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Throwable $e) {}

                return response()->json([
                    'ok' => true,
                    'message' => "Đã hủy bàn {$table->name} thành công. Bàn đã chuyển về trạng thái Trống!",
                    'table_id' => $tableId,
                    'status' => 'available',
                ]);
            });
        }

        // Khách yêu cầu tính tiền -> bàn chuyển sang "Chờ thanh toán" (màu vàng)
        if ($action === 'request_bill') {
            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();
            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Bàn này chưa có hóa đơn!'], 422);
            }
            DB::table('bamboo_table_sessions')->where('id', $session->id)->update(['status' => 'billing', 'updated_at' => now()]);
            DB::table('dining_tables')->where('id', $tableId)->update(['current_status' => 'billing', 'updated_at' => now()]);

            return response()->json(['ok' => true, 'session_id' => $session->id, 'message' => 'Đã chuyển bàn sang trạng thái Chờ thanh toán']);
        }

        if ($action === 'update_item_qty') {
            $orderMenuId = (int) $request->input('order_menu_id', 0);
            $newQty = (int) $request->input('qty', 1);
            $newNote = $request->input('note');

            if ($newQty <= 0 && !$staff->permissions['can_delete_sent_item'] && $staff->pos_role !== 'manager' && $staff->pos_role !== 'cashier') {
                return response()->json(['ok' => false, 'message' => 'Chỉ Thu ngân hoặc Quản lý mới được xóa món đã gửi bếp!'], 403);
            }

            // The change and its log row are saved together, so a quantity can never drop without a trace.
            // The row is locked: a double tap logs once.
            [$item, $order, $voidSlip] = DB::transaction(function () use ($orderMenuId, $newQty, $newNote, $tableId, $staff): array {
                $item = DB::table('order_menus')->where('order_menu_id', $orderMenuId)->lockForUpdate()->first();
                if (!$item || !empty($item->is_cancelled)) {
                    return [null, null, null];
                }
                $order = DB::table('orders')->where('order_id', $item->order_id)->first();
                $oldQty = (int) ($item->quantity ?? 0);
                $keptQty = max(0, $newQty);
                $voidSlip = null;

                if ($keptQty < $oldQty) {
                    $rowTableId = (int) ($order->dining_table_id ?? 0) ?: $tableId;
                    $tableRow = DB::table('dining_tables')->where('id', $rowTableId)->first();
                    $menuId = (int) ($item->menu_id ?? 0);
                    $menuRow = $menuId > 0 ? DB::table('menus')->where('menu_id', $menuId)->first() : null;
                    $catRow = $menuId > 0
                        ? DB::table('menu_categories')
                            ->join('categories', 'menu_categories.category_id', '=', 'categories.category_id')
                            ->where('menu_categories.menu_id', $menuId)
                            ->select('categories.printer_station')
                            ->first()
                        : null;
                    $voidSlip = [
                        'diningTableId' => $rowTableId,
                        'tableName' => $tableRow?->name ?: ('Bàn #' . $rowTableId),
                        'zoneName' => $tableRow?->zone_name ?: 'Sảnh',
                        'itemName' => (string) ($item->name ?? ''),
                        'qtyCancelled' => $oldQty - $keptQty,
                        'unitPrice' => (float) ($item->price ?? 0),
                        'station' => BambooPrintService::resolvePrinterStation($menuRow, $catRow, $item),
                        'reason' => $keptQty === 0 ? "Xoá món ({$oldQty} → 0)" : "Giảm số lượng {$oldQty} → {$keptQty}",
                        'cancelledBy' => (string) ($staff->name ?? 'Nhân viên phục vụ'),
                        'orderId' => (int) $item->order_id,
                    ];
                    DB::table('bamboo_void_logs')->insert([
                        'order_id' => $item->order_id,
                        'table_session_id' => $order->table_session_id ?? null,
                        'dining_table_id' => $rowTableId,
                        'table_name' => $voidSlip['tableName'],
                        'menu_id' => $item->menu_id ?? null,
                        'item_name' => $voidSlip['itemName'],
                        'qty_cancelled' => $voidSlip['qtyCancelled'],
                        'unit_price' => $voidSlip['unitPrice'],
                        'amount_cancelled' => $voidSlip['unitPrice'] * $voidSlip['qtyCancelled'],
                        'printer_station' => $voidSlip['station'],
                        'cancel_reason' => $voidSlip['reason'],
                        'cancelled_by' => $voidSlip['cancelledBy'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($newQty <= 0) {
                    DB::table('order_menus')->where('order_menu_id', $orderMenuId)->delete();
                } else {
                    $upd = [
                        'quantity' => $newQty,
                        'subtotal' => ((float) $item->price) * $newQty,
                    ];
                    if ($newNote !== null) {
                        $upd['comment'] = trim((string) $newNote) ?: null;
                    }
                    DB::table('order_menus')->where('order_menu_id', $orderMenuId)->update($upd);
                }

                return [$item, $order, $voidSlip];
            });
            if (!$item) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy dòng món ăn, hoặc món đã huỷ!'], 404);
            }

            // Void slip only for kitchen / bar items whose round was printed. A printer problem must not undo the change.
            if ($voidSlip
                && !BambooPrintService::isNonPrintableStation($voidSlip['station'])
                && isset(BambooPrintService::ticketedOrderIds([$voidSlip['orderId']])[$voidSlip['orderId']])) {
                try {
                    $this->printService->queueVoidStationTicketJob(...$voidSlip);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            if ($order && $order->table_session_id) {
                $this->recalculateSessionTotals((int) $order->table_session_id);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Đã cập nhật số lượng / ghi chú món!',
            ]);
        }

        if ($action === 'checkout') {
            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            $res = $this->systemController->handlePosTableAction($request);
            $resData = $res->getData(true);

            if (($resData['ok'] ?? false) && $session) {
                // Update staff shift revenue
                if ($staff->active_shift) {
                    DB::table('bamboo_staff_shifts')
                        ->where('id', $staff->active_shift->id)
                        ->increment('revenue_collected', (float) $session->total_amount);
                }

                // Return the auto-generated receipt print job with ESC/POS base64 for Sunmi SDK
                $receiptJobId = $resData['receipt_job_id'] ?? null;
                if ($receiptJobId) {
                    $job = DB::table('bamboo_print_jobs')->where('id', $receiptJobId)->first();
                    if ($job) {
                        $payload = json_decode((string) $job->payload, true) ?: [];
                        $paperWidth = $job->paper_width ?: '80mm';
                        $escPosBinary = $this->printService->buildEscPosBinary($payload, $paperWidth);
                        $langParam = $payload['lang'] ?? $request->input('lang', 'vi');
                        $resData['receipt_job'] = [
                            'id' => (int) $job->id,
                            'station' => 'cashier',
                            'job_type' => 'customer_receipt',
                            'paper_width' => $paperWidth,
                            'payload' => $payload,
                            'escpos_base64' => base64_encode($escPosBinary),
                            'rawbt_url' => 'rawbt:base64,' . base64_encode($escPosBinary),
                            'print_url' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $session->id, ['paper' => $paperWidth, 'lang' => $langParam]),
                        ];
                    }
                }
            }

            return response()->json($resData, $res->getStatusCode());
        }

        return $this->systemController->handlePosTableAction($request);
    }

    protected function recalculateSessionTotals(int $sessionId): void
    {
        $sessOrders = DB::table('orders')->where('table_session_id', $sessionId)->pluck('order_id');
        $newSubtotal = (float) DB::table('order_menus')->whereIn('order_id', $sessOrders)->sum('subtotal');
        $sess = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
        $disc = $sess ? (float) $sess->discount_amount : 0;

        DB::table('bamboo_table_sessions')->where('id', $sessionId)->update([
            'subtotal' => $newSubtotal,
            'total_amount' => max(0, $newSubtotal - $disc),
            'updated_at' => now(),
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/print-jobs/claim
     * Atomically claims a pending job so only ONE device (Sunmi / Android) auto-prints it.
     */
    public function claimPrintJob(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);
        $this->recordRelayHeartbeatIfApplicable($request, $staff);

        $jobId = (int) $request->input('job_id', 0);
        $deviceId = substr(trim((string) $request->input('device_id', 'POS')), 0, 110);

        $upd = ['status' => 'printing', 'updated_at' => now()];
        if (Schema::hasColumn('bamboo_print_jobs', 'claimed_by_device')) {
            $upd['claimed_by_device'] = $deviceId;
        }

        // Release jobs stuck in "printing" for more than 2 minutes (device crashed / lost connection)
        DB::table('bamboo_print_jobs')
            ->where('status', 'printing')
            ->where('updated_at', '<', now()->subMinutes(2))
            ->update(['status' => 'pending']);

        $affected = DB::table('bamboo_print_jobs')
            ->where('id', $jobId)
            ->where('status', 'pending')
            ->update($upd);

        return response()->json(['ok' => $affected === 1, 'job_id' => $jobId]);
    }

    /**
     * POST /bamboo/api/v1/mobile/print-jobs/ack
     * Marks one or more print jobs as printed by a Sunmi POS / Android device so they don't auto-print twice.
     */
    public function acknowledgePrintJobs(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);
        $this->recordRelayHeartbeatIfApplicable($request, $staff);

        $jobIds = (array) $request->input('job_ids', []);
        if ($request->has('job_id')) {
            $jobIds[] = (int) $request->input('job_id');
        }
        $deviceId = trim((string) $request->input('device_id', 'Sunmi-POS'));

        if (!empty($jobIds)) {
            $upd = [
                'status' => 'printed',
                'printed_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('bamboo_print_jobs', 'claimed_by_device')) {
                $upd['claimed_by_device'] = $deviceId;
            }
            DB::table('bamboo_print_jobs')->whereIn('id', $jobIds)->update($upd);
        }

        return response()->json([
            'ok' => true,
            'acknowledged' => $jobIds,
        ]);
    }

    /**
     * GET /bamboo/api/v1/mobile/print-jobs/status?ids=1,2,3
     * Lets the phone confirm that the LAN relay has physically printed its jobs
     * (instead of opening the browser print dialog).
     */
    public function printJobsStatus(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);
        $this->recordRelayHeartbeatIfApplicable($request, $staff);

        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))), fn($v) => $v > 0));
        if (empty($ids)) {
            return response()->json(['ok' => false, 'message' => 'Thiếu mã lệnh in', 'jobs' => []], 422);
        }
        $ids = array_slice($ids, 0, 30);

        $cols = ['id', 'station', 'status', 'printed_at', 'updated_at'];
        if (Schema::hasColumn('bamboo_print_jobs', 'claimed_by_device')) {
            $cols[] = 'claimed_by_device';
        }

        $jobs = DB::table('bamboo_print_jobs')->whereIn('id', $ids)->get($cols)->map(fn($j) => [
            'id' => (int) $j->id,
            'station' => $j->station,
            'status' => $j->status,
            'printed_at' => $j->printed_at,
            'device' => $j->claimed_by_device ?? null,
        ])->values();

        return response()->json([
            'ok' => true,
            'all_printed' => $jobs->count() === count($ids) && $jobs->every(fn($j) => in_array($j['status'], ['printed', 'completed'], true)),
            'jobs' => $jobs,
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/print-jobs/reprint
     * Manual reprint for Kitchen Ticket, Bar Ticket, or Customer Receipt (by session_id or order_id).
     */
    public function manualReprint(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);

        $type = $request->input('type', 'receipt'); // 'receipt', 'kitchen', 'bar', 'all_stations'
        $sessionId = (int) $request->input('session_id', 0);
        $orderId = (int) $request->input('order_id', 0);
        $paperWidth = $request->input('paper_width', '80mm') === '58mm' ? '58mm' : '80mm';

        $validLangs = ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'];
        $rawLang = strtolower(trim((string) ($request->input('lang') ?? '')));
        $lang = in_array($rawLang, $validLangs, true) ? $rawLang : null;

        if ($type === 'receipt' && $sessionId > 0) {
            $sessionRow = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
            $lang = $lang ?? BambooSystemController::resolveSessionBillLang($sessionRow);
            $paymentMethod = BambooSystemController::normalizePosPaymentMethod($request->input('payment_method'));
            if ($sessionRow) {
                $sessUpd = ['updated_at' => now()];
                if (Schema::hasColumn('bamboo_table_sessions', 'bill_lang')) {
                    $sessUpd['bill_lang'] = $lang;
                }
                if ($paymentMethod !== null) {
                    $sessUpd['payment_method'] = $paymentMethod;
                }
                if (count($sessUpd) > 1) {
                    DB::table('bamboo_table_sessions')->where('id', $sessionId)->update($sessUpd);
                }
            }

            $jobId = $this->printService->queueCustomerReceiptJob($sessionId, $paperWidth, $lang);
            $job = DB::table('bamboo_print_jobs')->where('id', $jobId)->first();
            $payload = $job ? (json_decode((string) $job->payload, true) ?: []) : [];
            $escPosBinary = $this->printService->buildEscPosBinary($payload, $paperWidth);

            return response()->json([
                'ok' => true,
                'bill_lang' => $lang,
                'bill_printed_at_hm' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i'),
                'payment_method' => $paymentMethod ?? BambooSystemController::normalizePosPaymentMethod($sessionRow->payment_method ?? null),
                'message' => 'Đã phát lệnh in lại Hóa đơn khách hàng!',
                'job' => [
                    'id' => $jobId,
                    'station' => 'cashier',
                    'job_type' => 'customer_receipt',
                    'paper_width' => $paperWidth,
                    'payload' => $payload,
                    'escpos_base64' => base64_encode($escPosBinary),
                    'rawbt_url' => 'rawbt:base64,' . base64_encode($escPosBinary),
                    'print_url' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['paper' => $paperWidth, 'lang' => $lang]),
                ],
            ]);
        }
        $lang = $lang ?? 'vi';

        if ($orderId <= 0 && $sessionId > 0) {
            $orderId = (int) DB::table('orders')
                ->where('table_session_id', $sessionId)
                ->orderByDesc('order_id')
                ->value('order_id');
        }

        $order = DB::table('orders')->where('order_id', $orderId)->first();
        if (!$order) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy đơn hàng cần in lại!'], 404);
        }

        $table = DB::table('dining_tables')->where('id', $order->dining_table_id)->first();
        $items = DB::table('order_menus')
            ->where('order_id', $order->order_id)
            ->where(function ($q) {
                $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
            })
            ->get()
            ->map(function ($it) {
                $mId = (int) $it->menu_id;
                $cleanVi = $this->printService->translateDishName($mId, (string) $it->name, 'vi');
                $menuRow = $mId > 0 ? DB::table('menus')->where('menu_id', $mId)->first() : null;
                $catRow = $mId > 0
                    ? DB::table('menu_categories')
                        ->join('categories', 'menu_categories.category_id', '=', 'categories.category_id')
                        ->where('menu_categories.menu_id', $mId)
                        ->select('categories.printer_station')
                        ->first()
                    : null;
                return [
                    'menu_id' => $mId,
                    'name_vi' => $cleanVi,
                    'name' => $cleanVi,
                    'qty' => (int) $it->quantity,
                    'price' => (float) $it->price,
                    'subtotal' => (float) $it->subtotal,
                    'note' => $it->comment ?? '',
                    'printer_station' => BambooPrintService::resolvePrinterStation($menuRow, $catRow, $it),
                ];
            })->all();

        $targetStation = in_array($type, ['kitchen', 'bar'], true) ? $type : 'all';
        $hasEarlierJob = BambooPrintService::ticketedOrderIds([(int) $order->order_id]) !== [];
        // orders.comment starts with "[Bàn - khu | Lượt # | NV: tên]"; the ticket prints those facts elsewhere.
        $firstTicketNote = trim((string) preg_replace('/^\[[^\]]*\]\s*/u', '', (string) ($order->comment ?? '')));

        $jobIds = $this->printService->routeOrderPrintJobs(
            orderId: (int) $order->order_id,
            diningTableId: $order->dining_table_id ? (int) $order->dining_table_id : null,
            tableLabel: ($table?->name ?? $order->first_name) . ($hasEarlierJob ? ' (IN LẠI)' : ''),
            zoneName: $table?->zone_name ?? '',
            roundNumber: (int) ($order->round_number ?? 1),
            items: $items,
            orderSource: $hasEarlierJob ? 'reprint' : 'pos',
            orderNote: $hasEarlierJob ? ('PHIẾU IN LẠI THEO YÊU CẦU (' . $staff->name . ')') : $firstTicketNote,
            paperWidth: $paperWidth,
            targetPrinter: $targetStation
        );

        $jobs = DB::table('bamboo_print_jobs')->whereIn('id', $jobIds)->get()->map(function ($job) use ($paperWidth) {
            $payload = json_decode((string) $job->payload, true) ?: [];
            $jobPaper = $job->paper_width ?: $paperWidth;
            $escPosBinary = $this->printService->buildEscPosBinary($payload, $jobPaper);

            return [
                'id' => (int) $job->id,
                'station' => $job->station,
                'job_type' => $job->job_type ?? 'kitchen_ticket',
                'paper_width' => $jobPaper,
                'payload' => $payload,
                'escpos_base64' => base64_encode($escPosBinary),
                'rawbt_url' => 'rawbt:base64,' . base64_encode($escPosBinary),
                'print_url' => BambooPrintService::buildSignedPrintUrl('job', (int) $job->id, ['paper' => $jobPaper]),
            ];
        });

        return response()->json([
            'ok' => true,
            'message' => 'Đã phát lệnh in lại phiếu chế biến Bếp / Quầy Bar!',
            'jobs' => $jobs,
        ]);
    }

    /**
     * GET /bamboo/api/v1/mobile/staff/list
     * Returns all staff members, roles, detailed permissions, and today's shift history.
     * Strictly restricted to Manager role or staff with can_manage_staff permission.
     */
    public function staffList(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff || (!$staff->permissions['can_manage_staff'] && $staff->pos_role !== 'manager')) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Chỉ Quản lý mới có quyền xem danh sách và phân quyền nhân viên!',
            ], 403);
        }

        $users = DB::table('admin_users')
            ->orderBy('user_id')
            ->get()
            ->map(fn($u) => $this->hydrateStaffUser($u, true));

        $shifts = Schema::hasTable('bamboo_staff_shifts')
            ? DB::table('bamboo_staff_shifts')
                ->orderByDesc('id')
                ->limit(40)
                ->get()
            : collect();
        if (!RevenueAccess::canView($staff)) {
            $shifts->each(function ($shift): void {
                unset($shift->revenue_collected, $shift->closing_cash);
            });
        }

        return response()->json([
            'ok' => true,
            'staffs' => $users,
            'shifts' => $shifts,
            'role_templates' => [
                'manager' => $this->getDefaultPermissionsForRole('manager'),
                'cashier' => $this->getDefaultPermissionsForRole('cashier'),
                'waiter' => $this->getDefaultPermissionsForRole('waiter'),
                'kitchen' => $this->getDefaultPermissionsForRole('kitchen'),
            ],
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/staff/save
     * Creates or updates a staff member, their role (waiter, cashier, kitchen, manager), PIN, and detailed permissions.
     */
    public function saveStaff(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff || (!$staff->permissions['can_manage_staff'] && $staff->pos_role !== 'manager')) {
            return response()->json([
                'ok' => false,
                'message' => 'Chỉ Quản lý mới có quyền thêm hoặc chỉnh sửa tài khoản nhân viên!',
            ], 403);
        }

        $targetUserId = (int) $request->input('user_id', 0);
        $name = trim((string) $request->input('name', ''));
        $username = trim((string) $request->input('username', ''));
        $telephone = trim((string) $request->input('telephone', ''));
        $email = trim((string) $request->input('email', '')) ?: ($username . '@bamboorestaurant.vn');
        $posRole = in_array($request->input('pos_role'), ['manager', 'cashier', 'waiter', 'kitchen'], true)
            ? $request->input('pos_role')
            : 'waiter';
        $pinCode = trim((string) $request->input('pin_code', ''));
        $password = (string) $request->input('password', '');
        $avatarColor = trim((string) $request->input('avatar_color', '#2D6A3E'));
        $status = (int) $request->input('status', 1);

        if (empty($name) || empty($username)) {
            return response()->json([
                'ok' => false,
                'message' => 'Vui lòng nhập đầy đủ Họ tên và Tên đăng nhập của nhân viên!',
            ], 422);
        }

        // Check duplicate username
        $dupUser = DB::table('admin_users')
            ->where('username', $username)
            ->when($targetUserId > 0, fn($q) => $q->where('user_id', '!=', $targetUserId))
            ->first();
        if ($dupUser) {
            return response()->json([
                'ok' => false,
                'message' => "Tên đăng nhập '{$username}' đã tồn tại!",
            ], 422);
        }

        // Check duplicate PIN if provided
        if (!empty($pinCode)) {
            $dupPin = DB::table('admin_users')
                ->where('pin_code', $pinCode)
                ->when($targetUserId > 0, fn($q) => $q->where('user_id', '!=', $targetUserId))
                ->first();
            if ($dupPin) {
                return response()->json([
                    'ok' => false,
                    'message' => "Mã PIN '{$pinCode}' đang được dùng bởi {$dupPin->name}. Vui lòng chọn mã PIN khác!",
                ], 422);
            }
        }

        $permissions = $request->input('permissions');
        if (!is_array($permissions)) {
            $permissions = $this->getDefaultPermissionsForRole($posRole);
        }

        $userRoleId = match ($posRole) {
            'manager' => 1,
            'cashier' => 2,
            default => 3,
        };

        $data = [
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'telephone' => $telephone,
            'user_role_id' => $userRoleId,
            'pos_role' => $posRole,
            'pin_code' => $pinCode ?: null,
            'avatar_color' => $avatarColor,
            'status' => $status,
            'permissions_json' => json_encode($permissions, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ];

        if (!empty($password)) {
            $data['password'] = Hash::make($password);
        }

        if ($targetUserId > 0) {
            $existingUser = DB::table('admin_users')->where('user_id', $targetUserId)->first();
            $isRelayTarget = $existingUser && $this->isRelayAccount($existingUser);
            if ($isRelayTarget && (int) $status === 0) {
                return response()->json(['ok' => false, 'message' => 'Tài khoản này dùng để in phiếu, không thể khoá.'], 422);
            }
            if ($isRelayTarget) {
                $data['username'] = $existingUser->username;
                $data['pos_role'] = $existingUser->pos_role;
                $data['user_role_id'] = $existingUser->user_role_id;
            }
            $pinChanged = $existingUser && (string) ($existingUser->pin_code ?? '') !== (string) ($data['pin_code'] ?? '');
            $pwdChanged = !empty($password);
            $disabled = (int) $status === 0;
            if (!$isRelayTarget && ($pinChanged || $pwdChanged || $disabled)) {
                $data['api_token'] = null;
                if (Schema::hasColumn('admin_users', 'api_token_expires_at')) {
                    $data['api_token_expires_at'] = null;
                }
            }
            DB::table('admin_users')->where('user_id', $targetUserId)->update($data);
            $savedId = $targetUserId;
            $msg = "Đã cập nhật hồ sơ & phân quyền nhân viên {$name}!";
        } else {
            if (empty($password)) {
                $data['password'] = Hash::make(env('DEFAULT_STAFF_PASSWORD', ''));
            }
            $data['sale_permission'] = 1;
            $data['super_user'] = $posRole === 'manager' ? 1 : 0;
            $data['is_activated'] = 1;
            $data['activated_at'] = now();
            $data['api_token'] = hash('sha256', 'bamboo-staff-' . $username . '-' . Str::random(24));
            $data['created_at'] = now();
            $savedId = DB::table('admin_users')->insertGetId($data);
            $msg = "Đã thêm nhân viên mới: {$name} ({$this->getRoleLabel($posRole)})!";
        }

        $updatedUser = DB::table('admin_users')->where('user_id', $savedId)->first();

        return response()->json([
            'ok' => true,
            'message' => $msg,
            'staff' => $this->hydrateStaffUser($updatedUser),
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/staff/toggle-status
     * Locks or unlocks a staff account immediately.
     */
    public function toggleStaffStatus(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff || (!$staff->permissions['can_manage_staff'] && $staff->pos_role !== 'manager')) {
            return response()->json(['ok' => false, 'message' => 'Chỉ Quản lý mới được khóa/mở khóa nhân viên!'], 403);
        }

        $targetUserId = (int) $request->input('user_id', 0);
        if ($targetUserId === 1) {
            return response()->json(['ok' => false, 'message' => 'Không thể khóa tài khoản Quản trị viên gốc!'], 422);
        }

        $target = DB::table('admin_users')->where('user_id', $targetUserId)->first();
        if (!$target) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy nhân viên!'], 404);
        }
        if ($this->isRelayAccount($target)) {
            return response()->json(['ok' => false, 'message' => 'Tài khoản này dùng để in phiếu, không thể khoá.'], 422);
        }

        $newStatus = ((int) $target->status === 1) ? 0 : 1;
        $toggleUpd = [
            'status' => $newStatus,
            'api_token' => $newStatus === 0 ? null : hash('sha256', 'bamboo-staff-' . Str::random(24)),
            'updated_at' => now(),
        ];
        if ($newStatus === 0 && Schema::hasColumn('admin_users', 'api_token_expires_at')) {
            $toggleUpd['api_token_expires_at'] = null;
        }
        DB::table('admin_users')->where('user_id', $targetUserId)->update($toggleUpd);

        return response()->json([
            'ok' => true,
            'new_status' => $newStatus,
            'message' => $newStatus === 1
                ? "Đã mở khóa tài khoản nhân viên {$target->name}!"
                : "Đã khóa tài khoản nhân viên {$target->name}!",
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/staff/unlock-pin
     * Allows Manager/Owner to clear temporary PIN lockout on any account (including own Owner account via Admin).
     */
    public function unlockStaffPin(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff || (!$staff->permissions['can_manage_staff'] && $staff->pos_role !== 'manager' && (int) ($staff->super_user ?? 0) !== 1)) {
            return response()->json(['ok' => false, 'message' => 'Chỉ Quản lý / Chủ quán mới được mở khóa PIN!'], 403);
        }

        $targetUserId = (int) $request->input('user_id', 0);
        $target = DB::table('admin_users')->where('user_id', $targetUserId)->first();
        if (!$target) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy tài khoản!'], 404);
        }

        $upd = ['updated_at' => now()];
        if (Schema::hasColumn('admin_users', 'pin_failed_attempts')) {
            $upd['pin_failed_attempts'] = 0;
        }
        if (Schema::hasColumn('admin_users', 'pin_locked_until')) {
            $upd['pin_locked_until'] = null;
        }
        DB::table('admin_users')->where('user_id', $targetUserId)->update($upd);

        return response()->json([
            'ok' => true,
            'user_id' => $targetUserId,
            'message' => "Đã mở khóa nhập PIN cho {$target->name}!",
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/staff/shift
     * Check-in or Check-out work shift for staff.
     */
    public function handleShift(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);

        $action = $request->input('action', 'check_in'); // 'check_in' or 'check_out'
        $targetUserId = (int) ($request->input('user_id') ?: $staff->user_id);
        $targetUser = DB::table('admin_users')->where('user_id', $targetUserId)->first();
        if (!$targetUser) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy nhân viên!'], 404);
        }

        if ($action === 'check_in') {
            $existingOpen = DB::table('bamboo_staff_shifts')
                ->where('user_id', $targetUserId)
                ->where('status', 'open')
                ->first();

            if ($existingOpen) {
                if (!RevenueAccess::canView($staff)) {
                    unset($existingOpen->revenue_collected, $existingOpen->closing_cash);
                }
                return response()->json([
                    'ok' => true,
                    'shift' => $existingOpen,
                    'message' => "{$targetUser->name} đang trong ca làm việc!",
                ]);
            }

            $shiftId = DB::table('bamboo_staff_shifts')->insertGetId([
                'user_id' => $targetUserId,
                'staff_name' => $targetUser->name,
                'pos_role' => $targetUser->pos_role ?? 'waiter',
                'shift_date' => now()->timezone('Asia/Ho_Chi_Minh')->toDateString(),
                'check_in_at' => now(),
                'opening_cash' => max(0, (float) $request->input('opening_cash', 0)),
                'device_info' => substr((string) $request->input('device_info', 'Sunmi / Android POS'), 0, 140),
                'note' => trim((string) $request->input('note', '')),
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $shift = DB::table('bamboo_staff_shifts')->where('id', $shiftId)->first();
            if ($shift && !RevenueAccess::canView($staff)) {
                unset($shift->revenue_collected, $shift->closing_cash);
            }

            return response()->json([
                'ok' => true,
                'shift' => $shift,
                'message' => "Đã Check-in vào ca thành công cho {$targetUser->name}!",
            ]);
        }

        // Check-out
        $openShift = DB::table('bamboo_staff_shifts')
            ->where('user_id', $targetUserId)
            ->where('status', 'open')
            ->orderByDesc('id')
            ->first();

        if (!$openShift) {
            return response()->json([
                'ok' => false,
                'message' => 'Nhân viên này hiện chưa có ca làm việc nào đang mở!',
            ], 422);
        }

        $closingCash = $request->input('closing_cash') !== null
            ? max(0, (float) $request->input('closing_cash'))
            : ((float) $openShift->opening_cash + (float) $openShift->revenue_collected);

        DB::table('bamboo_staff_shifts')->where('id', $openShift->id)->update([
            'check_out_at' => now(),
            'closing_cash' => $closingCash,
            'note' => trim((string) ($request->input('note') ?: $openShift->note)),
            'status' => 'closed',
            'updated_at' => now(),
        ]);

        $closedShift = DB::table('bamboo_staff_shifts')->where('id', $openShift->id)->first();
        if ($closedShift && !RevenueAccess::canView($staff)) {
            unset($closedShift->revenue_collected, $closedShift->closing_cash);
        }

        return response()->json([
            'ok' => true,
            'shift' => $closedShift,
            'message' => "Đã Check-out kết thúc ca làm việc của {$targetUser->name}!",
        ]);
    }

    /**
     * GET /bamboo/api/v1/mobile/reports/daily
     * Daily order history, revenue breakdown (Cash / VietQR / Card), and top-selling dishes.
     */
    public function dailyReports(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Vui lòng đăng nhập'], 401);
        }

        if (!RevenueAccess::canView($staff)) {
            return response()->json([
                'ok' => false,
                'message' => RevenueAccess::DENIED_MESSAGE,
            ], 403);
        }

        $date = $request->query('date') ?: now()->timezone('Asia/Ho_Chi_Minh')->toDateString();

        $closedSessions = DB::table('bamboo_table_sessions')
            ->leftJoin('dining_tables', 'bamboo_table_sessions.dining_table_id', '=', 'dining_tables.id')
            ->select(
                'bamboo_table_sessions.*',
                'dining_tables.name as table_name',
                'dining_tables.zone_name'
            )
            ->where('bamboo_table_sessions.status', 'closed')
            ->where('bamboo_table_sessions.is_test', 0)
            ->whereDate('bamboo_table_sessions.closed_at', $date)
            ->orderByDesc('bamboo_table_sessions.closed_at')
            ->get();

        $openSessions = DB::table('bamboo_table_sessions')
            ->whereIn('status', ['open', 'billing'])
            ->where('is_test', 0)
            ->get();

        $paymentSummary = OwnerDashboardService::summarizeSessionsByPaymentGroup($closedSessions);
        $cashTotal = $paymentSummary['cash'];
        $qrTotal = $paymentSummary['bank_qr'];
        $cardTotal = $paymentSummary['card'];
        $otherTotal = $paymentSummary['other'];
        $totalRevenue = $paymentSummary['total'];

        // Top selling dishes on selected date
        $todayOrderIds = DB::table('orders')
            ->where('order_date', $date)
            ->pluck('order_id')
            ->all();

        $topItems = !empty($todayOrderIds)
            ? DB::table('order_menus')
                ->select(
                    'menu_id',
                    'name',
                    DB::raw('SUM(quantity) as total_qty'),
                    DB::raw('SUM(subtotal) as total_revenue')
                )
                ->whereIn('order_id', $todayOrderIds)
                ->groupBy('menu_id', 'name')
                ->orderByDesc('total_qty')
                ->limit(15)
                ->get()
            : collect();

        $ordersHistory = DB::table('orders')
            ->leftJoin('dining_tables', 'orders.dining_table_id', '=', 'dining_tables.id')
            ->select(
                'orders.*',
                'dining_tables.name as table_name',
                'dining_tables.zone_name'
            )
            ->where('orders.order_date', $date)
            ->orderByDesc('orders.order_id')
            ->limit(100)
            ->get();

        return response()->json([
            'ok' => true,
            'date' => $date,
            'summary' => [
                'total_revenue' => $totalRevenue,
                'cash_revenue' => $cashTotal,
                'vietqr_revenue' => $qrTotal,
                'card_revenue' => $cardTotal,
                'other_revenue' => $otherTotal,
                'closed_bills_count' => $closedSessions->count(),
                'open_tables_count' => $openSessions->count(),
                'open_floor_revenue' => (float) $openSessions->sum('total_amount'),
                'total_orders_count' => $ordersHistory->count(),
            ],
            'top_items' => $topItems,
            'closed_sessions' => $closedSessions,
            'orders_history' => $ordersHistory,
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/settings/save
     * Updates VietQR bank config, printer IP/paper settings, or realtime Pusher/Firebase config directly from POS App.
     */
    public function savePosSettings(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Vui lòng đăng nhập'], 401);
        }

        if ($staff->pos_role !== 'manager' && empty($staff->permissions['can_manage_printers'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Chỉ Quản lý mới có quyền thay đổi cài đặt hệ thống!',
            ], 403);
        }

        if (!empty($request->input('settings')) && $staff->pos_role !== 'manager') {
            return response()->json([
                'ok' => false,
                'message' => 'Truy cập bị từ chối: Chỉ Quản lý mới được phép thay đổi tài khoản ngân hàng và cài đặt chung!',
            ], 403);
        }

        $settings = $request->input('settings', []);
        if (is_array($settings)) {
            foreach ($settings as $key => $val) {
                $valStr = (string) $val;
                if ($key === 'bank_short_name') {
                    $valStr = BambooPrintService::normalizeBankCode($valStr);
                } elseif ($key === 'bank_account') {
                    $valStr = preg_replace('/[^a-zA-Z0-9]/', '', $valStr);
                }
                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $valStr, 'group' => 'pos_app', 'updated_at' => now()]
                );
            }
        }

        if ($request->has('printer') && is_array($request->input('printer'))) {
            $p = $request->input('printer');
            $pId = (int) ($p['id'] ?? 0);
            if ($pId > 0) {
                DB::table('bamboo_printers')->where('id', $pId)->update([
                    'ip_address' => trim((string) ($p['ip_address'] ?? '')),
                    'port' => max(1, (int) ($p['port'] ?? 9100)),
                    'paper_width' => ($p['paper_width'] ?? '80mm') === '58mm' ? '58mm' : '80mm',
                    'auto_print' => !empty($p['auto_print']) ? 1 : 0,
                    'updated_at' => now(),
                ]);
            }
        }

        return response()->json([
            'ok' => true,
            'message' => 'Đã lưu cấu hình máy POS & VietQR thành công!',
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/reservations/action
     * Confirms, cancels, or assigns a table to a reservation from POS App.
     */
    public function reservationAction(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);

        $resId = (int) $request->input('reservation_id', 0);
        $action = $request->input('action', 'confirm');
        $tableId = (int) $request->input('table_id', 0);

        $reservation = DB::table('bamboo_reservations')->where('id', $resId)->first();
        if (!$reservation) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu đặt bàn này!'], 404);
        }

        if ($action === 'confirm_deposit') {
            DB::table('bamboo_reservations')->where('id', $resId)->update([
                'deposit_status' => 'paid',
                'deposit_paid_at' => now(),
                'updated_at' => now(),
            ]);
            $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
            $res = $sysController->processReservationStatusUpdate(
                $resId,
                'confirmed',
                $reservation->assigned_table_id ? (int) $reservation->assigned_table_id : null,
                false
            );
            $res['message'] = 'Đã xác nhận đã nhận tiền cọc cho khách ' . $reservation->customer_name
                . (!empty($res['email_notice']) ? ' — ' . $res['email_notice'] : '');
            $code = (int) ($res['status_code'] ?? 200);
            unset($res['status_code']);
            return response()->json($res, $code);
        }

        if ($action === 'confirm') {
            $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
            $res = $sysController->processReservationStatusUpdate(
                $resId,
                'confirmed',
                $reservation->assigned_table_id ? (int) $reservation->assigned_table_id : null,
                false
            );
            $res['message'] = 'Đã xác nhận đặt bàn thành công cho khách ' . $reservation->customer_name
                . (!empty($res['email_notice']) ? ' — ' . $res['email_notice'] : '');
            $code = (int) ($res['status_code'] ?? 200);
            unset($res['status_code']);
            return response()->json($res, $code);
        }

        if ($action === 'send_confirmation_email') {
            $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
            $res = $sysController->processReservationStatusUpdate(
                $resId,
                'confirmed',
                $reservation->assigned_table_id ? (int) $reservation->assigned_table_id : null,
                true
            );
            $code = (int) ($res['status_code'] ?? 200);
            unset($res['status_code']);
            return response()->json($res, $code);
        }

        if ($action === 'log_whatsapp_opened') {
            $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
            $res = $sysController->markReservationWhatsAppOpened($resId);
            if (!$res) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu đặt bàn này!'], 404);
            }
            return response()->json($res);
        }

        if ($action === 'no_show') {
            $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
            $res = $sysController->processReservationStatusUpdate($resId, 'no_show', null, false);
            $res['message'] = 'Đã đánh dấu khách không đến cho phiếu #' . ($reservation->reservation_code ?? $resId);
            $code = (int) ($res['status_code'] ?? 200);
            unset($res['status_code']);
            return response()->json($res, $code);
        }

        if ($action === 'complete') {
            DB::table('bamboo_reservations')->where('id', $resId)->update([
                'status' => 'completed',
                'updated_at' => now(),
            ]);
            return response()->json([
                'ok' => true,
                'message' => 'Đã đánh dấu khách ' . $reservation->customer_name . ' đã dùng bữa xong!',
            ]);
        }

        if ($action === 'send_thank_you') {
            $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
            $targetEmail = trim((string) ($request->input('customer_email') ?: ($reservation->customer_email ?? '')));
            if (empty($targetEmail) || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng cung cấp email hợp lệ của khách để gửi thư cảm ơn!'], 422);
            }

            $locale = trim((string) $request->input('locale', ''));
            if (!in_array($locale, ['vi', 'en', 'ru', 'de', 'ja', 'ko', 'fr'], true)) {
                $locale = !empty($reservation->locale) ? $reservation->locale : $sysController->detectCustomerLocale($reservation->customer_phone ?? '', $reservation->notes ?? '');
            }

            $zoneLabel = ($reservation->preferred_zone ?? 'beach') === 'beach' ? 'Khu Bãi Cát Ngoài Trời' : 'Khu Trong Nhà Nhà Tre';
            $resData = [
                'reservation_code' => $reservation->reservation_code,
                'customer_name' => $reservation->customer_name,
                'customer_phone' => $reservation->customer_phone,
                'customer_email' => $targetEmail,
                'reservation_date' => $reservation->reservation_date,
                'reservation_time' => $reservation->reservation_time,
                'guest_count' => $reservation->guest_count,
                'preferred_zone_label' => $zoneLabel,
                'special_request' => $reservation->notes ?? '',
                'locale' => $locale,
            ];

            $sendRes = $sysController->sendCustomerThankYouEmail($targetEmail, $resData, $locale);
            if (!$sendRes['ok']) {
                return response()->json(['ok' => false, 'message' => 'Gửi email cảm ơn thất bại: ' . ($sendRes['error'] ?? 'Lỗi máy chủ gửi email')], 500);
            }

            $updateData = [
                'status' => 'completed',
                'customer_email' => $targetEmail,
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('bamboo_reservations', 'locale')) {
                $updateData['locale'] = $locale;
            }
            if (Schema::hasColumn('bamboo_reservations', 'thank_you_sent_at')) {
                $updateData['thank_you_sent_at'] = now();
            }
            DB::table('bamboo_reservations')->where('id', $resId)->update($updateData);

            return response()->json([
                'ok' => true,
                'message' => 'Đã gửi thư cảm ơn thành công đến khách ' . $reservation->customer_name . ' (' . $targetEmail . ')!',
            ]);
        }

        if ($action === 'cancel') {
            DB::table('bamboo_reservations')->where('id', $resId)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
            return response()->json(['ok' => true, 'message' => 'Đã hủy phiếu đặt bàn #' . $reservation->reservation_code]);
        }

        if ($action === 'delete') {
            if (Schema::hasTable('reservations') && !empty($reservation->reservation_code)) {
                DB::table('reservations')->where('comment', 'LIKE', '%' . $reservation->reservation_code . '%')->delete();
            }
            DB::table('bamboo_reservations')->where('id', $resId)->delete();
            return response()->json([
                'ok' => true,
                'message' => 'Đã xóa vĩnh viễn phiếu đặt bàn #' . $reservation->reservation_code,
            ]);
        }

        if ($action === 'assign_table' && $tableId > 0) {
            $sysController = app(\App\Http\Controllers\Bamboo\BambooSystemController::class);
            $res = $sysController->processReservationStatusUpdate($resId, 'confirmed', $tableId, false);
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            $res['message'] = 'Đã xếp khách ' . $reservation->customer_name . ' vào ' . ($table ? $table->name : 'Bàn #' . $tableId)
                . (!empty($res['email_notice']) ? ' — ' . $res['email_notice'] : '');
            $code = (int) ($res['status_code'] ?? 200);
            unset($res['status_code']);
            return response()->json($res, $code);
        }

        return response()->json(['ok' => false, 'message' => 'Hành động không hợp lệ'], 422);
    }

    protected function mapStatusIdToPosStatus(int $statusId): string
    {
        return match ($statusId) {
            1 => 'pending_confirm',
            3 => 'cooking',
            4 => 'ready',
            5 => 'completed',
            default => 'pending_confirm',
        };
    }

    protected function getPosStatusLabel(string $posStatus): string
    {
        return match ($posStatus) {
            'pending_confirm' => 'Chờ xác nhận',
            'cooking' => 'Đang chế biến',
            'ready' => 'Sẵn sàng phục vụ',
            'completed' => 'Đã hoàn thành / Thanh toán',
            default => 'Chờ xác nhận',
        };
    }

    /**
     * Get the authoritative Mobile App & POS Web Version Manifest.
     */
    public function getAppVersionManifest(): array
    {
        return [
            'version_code' => 3,
            'version_name' => '2.2.0',
            'min_required_version_code' => 2,
            'release_date' => '2026-10-27',
            'download_url' => url('/download/bamboo-pos.apk'),
            'force_update' => false,
            'web_version' => '2.2.0',
            'release_notes' => "1. Chuẩn hóa sơ đồ 30 bàn (10 bàn Trong Nhà & 20 bàn Bãi Cát Biển).\n2. Quản trị viên có quyền xóa các phiếu đặt bàn thử nghiệm (Test).\n3. Tối ưu giao diện điện thoại: nút bấm hiển thị chuẩn, không bị tràn hay xuống dòng vô lý.\n4. Tích hợp liên hệ nhanh qua Zalo & WhatsApp.\n5. Tự động kiểm tra và cập nhật ứng dụng khi hệ thống có phiên bản mới.",
        ];
    }

    /**
     * GET /bamboo/api/v1/mobile/app/check-update
     * Checks if client app needs updating or has a newer version available.
     */
    public function checkAppUpdate(Request $request): JsonResponse
    {
        $manifest = $this->getAppVersionManifest();
        $clientVersionCode = (int) $request->query('version_code', 1);
        $clientVersionName = (string) $request->query('version_name', '1.0.0');

        $hasUpdate = $clientVersionCode < $manifest['version_code'];
        $forceUpdate = $clientVersionCode < $manifest['min_required_version_code'];

        return response()->json([
            'ok' => true,
            'has_update' => $hasUpdate,
            'force_update' => $forceUpdate,
            'client_version_code' => $clientVersionCode,
            'client_version_name' => $clientVersionName,
            'app_version' => $manifest,
        ]);
    }

    /**
     * GET /bamboo/api/v1/mobile/printers/list
     * Returns all configured printers for all zones.
     */
    public function printersList(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);

        $this->ensureDefaultPrintersSeeded();
        $printers = Schema::hasTable('bamboo_printers')
            ? DB::table('bamboo_printers')->orderBy('id')->get()
            : collect();

        return response()->json([
            'ok' => true,
            'printers' => $printers,
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/printers/save
     * Adds or updates a specialized printer.
     */
    public function savePrinter(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff || !in_array($staff->pos_role, ['manager', 'admin', 'cashier'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền quản lý máy in'], 403);
        }

        $printerId = (int) $request->input('printer_id', 0);
        $name = trim((string) $request->input('name', ''));
        if (empty($name)) {
            return response()->json(['ok' => false, 'message' => 'Vui lòng nhập tên máy in!'], 422);
        }

        $station = trim((string) $request->input('station', 'kitchen'));
        $connectionType = trim((string) $request->input('connection_type', 'lan'));
        $ipAddress = trim((string) $request->input('ip_address', ''));
        $port = max(1, (int) $request->input('port', 9100));
        $paperWidth = $request->input('paper_width', '80mm') === '58mm' ? '58mm' : '80mm';
        $copies = max(1, min(5, (int) $request->input('copies', 1)));
        $autoPrint = $request->boolean('auto_print', true) ? 1 : 0;
        $isEnabled = $request->boolean('is_enabled', true) ? 1 : 0;
        $locationNote = trim((string) $request->input('location_note', ''));
        $categoriesSummary = trim((string) $request->input('categories_summary', ''));

        $data = [
            'name' => $name,
            'station' => $station,
            'connection_type' => $connectionType,
            'ip_address' => $ipAddress,
            'port' => $port,
            'paper_width' => $paperWidth,
            'copies' => $copies,
            'auto_print' => $autoPrint,
            'is_enabled' => $isEnabled,
            'categories_summary' => $categoriesSummary,
            'location_note' => $locationNote,
            'last_status' => 'Đã cấu hình (' . ($connectionType === 'lan' ? "LAN {$ipAddress}:{$port}" : $connectionType) . ')',
            'updated_at' => now(),
        ];

        if ($printerId > 0) {
            DB::table('bamboo_printers')->where('id', $printerId)->update($data);
            $msg = 'Đã cập nhật cấu hình máy in!';
        } else {
            $data['created_at'] = now();
            $printerId = DB::table('bamboo_printers')->insertGetId($data);
            $msg = 'Đã thêm máy in mới thành công!';
        }

        return response()->json([
            'ok' => true,
            'printer_id' => $printerId,
            'message' => $msg,
            'printers' => DB::table('bamboo_printers')->orderBy('id')->get(),
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/printers/delete
     */
    public function deletePrinter(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff || !in_array($staff->pos_role, ['manager', 'admin'])) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền xóa máy in'], 403);
        }

        $printerId = (int) $request->input('printer_id', 0);
        if ($printerId <= 0) {
            return response()->json(['ok' => false, 'message' => 'Mã máy in không hợp lệ'], 422);
        }

        DB::table('bamboo_printers')->where('id', $printerId)->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Đã xóa máy in thành công!',
            'printers' => DB::table('bamboo_printers')->orderBy('id')->get(),
        ]);
    }

    /**
     * POST /bamboo/api/v1/mobile/printers/test
     */
    public function testPrinter(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        $request->attributes->set('bamboo_staff_user', $staff);

        $printerId = (int) $request->input('printer_id', 0);
        $res = $this->printService->createTestPrintJob($printerId);

        return response()->json($res);
    }

    private function ensureDefaultPrintersSeeded(): void
    {
        if (Schema::hasTable('bamboo_printers') && DB::table('bamboo_printers')->count() === 0) {
            DB::table('bamboo_printers')->insert([
                [
                    'name' => 'Máy In Bếp Nóng #1 (Khai Vị & Hải Sản)',
                    'station' => 'kitchen',
                    'connection_type' => 'lan',
                    'ip_address' => '192.168.1.201',
                    'port' => 9100,
                    'paper_width' => '80mm',
                    'copies' => 1,
                    'auto_print' => 1,
                    'is_default' => 1,
                    'is_enabled' => 1,
                    'categories_summary' => 'Khai vị, Hải sản, Cơm, Mì, Rau',
                    'location_note' => 'Khu bếp chính xào nấu',
                    'last_status' => 'Sẵn sàng (LAN 80mm)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Máy In Quầy Bar #1 (Đồ Uống & Pha Chế)',
                    'station' => 'bar',
                    'connection_type' => 'lan',
                    'ip_address' => '192.168.1.202',
                    'port' => 9100,
                    'paper_width' => '58mm',
                    'copies' => 1,
                    'auto_print' => 1,
                    'is_default' => 1,
                    'is_enabled' => 1,
                    'categories_summary' => 'Cà phê, Sinh tố, Nước ép, Bia, Cocktail, Rượu',
                    'location_note' => 'Quầy Bar pha chế đồ uống',
                    'last_status' => 'Sẵn sàng (LAN 58mm)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Máy In Thu Ngân Quầy Chính',
                    'station' => 'cashier',
                    'connection_type' => 'lan',
                    'ip_address' => '192.168.1.200',
                    'port' => 9100,
                    'paper_width' => '80mm',
                    'copies' => 1,
                    'auto_print' => 1,
                    'is_default' => 1,
                    'is_enabled' => 1,
                    'categories_summary' => 'In hóa đơn thanh toán khách hàng',
                    'location_note' => 'Bàn thu ngân quầy trước',
                    'last_status' => 'Sẵn sàng (LAN 80mm)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Máy In Cầm Tay Sunmi V2',
                    'station' => 'pos',
                    'connection_type' => 'sunmi',
                    'ip_address' => null,
                    'port' => 9100,
                    'paper_width' => '58mm',
                    'copies' => 1,
                    'auto_print' => 1,
                    'is_default' => 0,
                    'is_enabled' => 1,
                    'categories_summary' => 'In trực tiếp từ máy POS Sunmi cầm tay',
                    'location_note' => 'Thiết bị Sunmi di động',
                    'last_status' => 'Tích hợp phần cứng',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    /**
     * GET /pos-app
     * Renders the ITESO Internal POS Mobile / Sunmi App + APK Download Center.
     */
    public function renderPosMobileApp(Request $request)
    {
        $uiQuery = strtolower(trim((string) $request->query('ui', '')));
        $uiCookie = strtolower(trim((string) ($request->cookie('bamboo_pos_ui') ?? ($_COOKIE['bamboo_pos_ui'] ?? ''))));
        $useV2 = $uiQuery === 'v2' || ($uiQuery !== 'v1' && $uiCookie === 'v2');
        $viewName = $useV2 ? 'bamboo.pos-mobile-app-v2' : 'bamboo.pos-mobile-app';

        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            $bootstrapData = [
                'authenticated' => false,
                'tables' => [],
                'menus' => [],
                'categories' => [],
                'printers' => [],
                'popular_menu_ids' => [],
                'reservations' => [],
                'reservations_pending_count' => 0,
                'tonight_reservations_count' => 0,
                'since_reservation_id' => 0,
                'vietqr' => [],
                'printer_health' => $this->getPrinterHealth(),
                'quick_modifiers' => ['kitchen' => [], 'bar' => []],
                'wait_thresholds' => ['warning_minutes' => 15, 'overdue_minutes' => 30],
            ];
            return view($viewName, compact('bootstrapData'));
        }

        $bootstrapData = $this->getBootstrapData($staff);
        $bootstrapData['authenticated'] = true;
        return view($viewName, compact('bootstrapData'));
    }

    public static function translateKdsItemStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'cooking' => 'Đang làm',
            'ready' => 'Đã xong',
            'served' => 'Đã ra món',
            default => 'Chờ làm',
        };
    }

    /**
     * Parse a DB timestamp string using PHP's runtime timezone (matching Laravel's now() after
     * TastyIgniter calls date_default_timezone_set('Asia/Ho_Chi_Minh') while config('app.timezone') remains UTC).
     */
    protected static function parseDbTimestamp(?string $ts): ?Carbon
    {
        if ($ts === null || trim($ts) === '') {
            return null;
        }
        try {
            return Carbon::parse($ts, date_default_timezone_get() ?: 'Asia/Ho_Chi_Minh');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function recordRelayHeartbeatIfApplicable(Request $request, ?object $staff): void
    {
        if (!$staff) {
            return;
        }
        $ua = (string) ($request->userAgent() ?? '');
        if (
            ($staff->username ?? '') === 'relay_printer'
            || stripos($ua, 'BambooLanPrintRelay') !== false
            || $request->boolean('relay_heartbeat')
        ) {
            Cache::put('bamboo_print_relay_last_seen_at', now()->timestamp, 600);
        }
    }

    public function getPrinterHealth(): array
    {
        $lastSeen = Cache::get('bamboo_print_relay_last_seen_at');
        $secs = $lastSeen !== null ? max(0, now()->timestamp - (int) $lastSeen) : null;
        $relayOk = $secs !== null && $secs < 60;

        return [
            'relay_ok' => $relayOk,
            'last_seen_seconds' => $secs,
            'label' => $relayOk ? 'Máy in OK' : 'Máy in mất kết nối',
        ];
    }

    public function getPopularMenuIds14Days(): array
    {
        return Cache::remember('bamboo_pos_popular_menu_ids_14d', 300, function (): array {
            if (!Schema::hasTable('order_menus') || !Schema::hasTable('orders')) {
                return [];
            }
            try {
                $since = now()->timezone('Asia/Ho_Chi_Minh')->subDays(14)->toDateString();
                $q = DB::table('order_menus as om')
                    ->join('orders as o', 'o.order_id', '=', 'om.order_id')
                    ->where('om.menu_id', '>', 0);

                if (Schema::hasColumn('orders', 'order_date')) {
                    $q->where('o.order_date', '>=', $since);
                } else {
                    $q->where('o.created_at', '>=', now()->subDays(14));
                }
                if (Schema::hasColumn('order_menus', 'is_cancelled')) {
                    $q->where(function ($w) {
                        $w->where('om.is_cancelled', 0)->orWhereNull('om.is_cancelled');
                    });
                }

                return $q->groupBy('om.menu_id')
                    ->orderByDesc(DB::raw('SUM(om.quantity)'))
                    ->limit(12)
                    ->pluck('om.menu_id')
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    protected function getTodayReservationContext(): array
    {
        $tableMap = [];
        $tonightCount = 0;

        if (!Schema::hasTable('bamboo_reservations')) {
            return ['table_map' => $tableMap, 'tonight_count' => 0];
        }

        try {
            $nowVn = now()->timezone('Asia/Ho_Chi_Minh');
            $today = $nowVn->toDateString();
            $hasPreorder = Schema::hasColumn('bamboo_reservations', 'preorder_json');

            $cols = [
                'id', 'reservation_code', 'customer_name', 'guest_count',
                'reservation_date', 'reservation_time', 'status', 'assigned_table_id',
            ];
            foreach (['adults', 'kids', 'locale', 'notes'] as $optCol) {
                if (Schema::hasColumn('bamboo_reservations', $optCol)) {
                    $cols[] = $optCol;
                }
            }
            if ($hasPreorder) {
                $cols[] = 'preorder_json';
            }

            $rows = DB::table('bamboo_reservations')
                ->where('reservation_date', $today)
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderBy('reservation_time')
                ->orderBy('id')
                ->get($cols);

            foreach ($rows as $r) {
                $timeStr = substr((string) ($r->reservation_time ?? '00:00:00'), 0, 8);
                if (strlen($timeStr) === 5) {
                    $timeStr .= ':00';
                }
                try {
                    $resVn = Carbon::parse("{$r->reservation_date} {$timeStr}", 'Asia/Ho_Chi_Minh');
                } catch (\Throwable $e) {
                    continue;
                }

                $diffFromResSec = $nowVn->timestamp - $resVn->timestamp;
                // Tonight/still-to-arrive count: reservations whose time hasn't passed by >30 min
                if ($diffFromResSec <= 1800) {
                    $tonightCount++;
                }

                // C5 match rule: confirmed booking assigned to table within [-2 h, +30 min]
                $assignedId = (int) ($r->assigned_table_id ?? 0);
                if (
                    $r->status === 'confirmed'
                    && $assignedId > 0
                    && $diffFromResSec >= -7200
                    && $diffFromResSec <= 1800
                    && !isset($tableMap[$assignedId])
                ) {
                    $rawName = trim((string) ($r->customer_name ?? 'Khách'));
                    $parts = preg_split('/\s+/u', $rawName) ?: [$rawName];
                    // Use given name: Western first word unless multi-word VN (heuristic: keep first <=12 chars cleanly)
                    $shortName = mb_substr($parts[0], 0, 12, 'UTF-8');

                    $preorderTotal = 0.0;
                    $preorderCount = 0;
                    if ($hasPreorder && !empty($r->preorder_json)) {
                        $pj = json_decode((string) $r->preorder_json, true);
                        if (is_array($pj)) {
                            $preorderTotal = (float) ($pj['total'] ?? $pj['subtotal'] ?? 0);
                            $preorderCount = is_array($pj['items'] ?? null) ? count($pj['items']) : 0;
                        }
                    }

                    $loc = strtolower(trim((string) ($r->locale ?? 'vi'))) ?: 'vi';

                    $tableMap[$assignedId] = [
                        'id' => (int) $r->id,
                        'reservation_code' => (string) ($r->reservation_code ?? ''),
                        'customer_name' => $rawName,
                        'short_name' => $shortName,
                        'time_hm' => substr($timeStr, 0, 5),
                        'guest_count' => (int) $r->guest_count,
                        'adults' => (int) ($r->adults ?? $r->guest_count),
                        'kids' => (int) ($r->kids ?? 0),
                        'locale' => $loc,
                        'notes' => (string) ($r->notes ?? ''),
                        'preorder_total' => $preorderTotal,
                        'preorder_items_count' => $preorderCount,
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        return [
            'table_map' => $tableMap,
            'tonight_count' => $tonightCount,
        ];
    }

    protected function batchLoadLatestPrintJobsByOrder(array $orderIds): array
    {
        $map = [];
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), fn ($id) => $id > 0)));
        if (empty($orderIds) || !Schema::hasTable('bamboo_print_jobs')) {
            return $map;
        }

        $jobs = DB::table('bamboo_print_jobs')
            ->whereIn('order_id', $orderIds)
            ->whereIn('station', ['kitchen', 'bar'])
            ->when(Schema::hasColumn('bamboo_print_jobs', 'job_type'), function ($q): void {
                $q->where(function ($w): void {
                    $w->whereNull('job_type')->orWhere('job_type', '!=', 'void_station_ticket');
                });
            })
            ->orderBy('id')
            ->get(['id', 'order_id', 'station', 'status', 'created_at', 'printed_at']);

        foreach ($jobs as $j) {
            $map[(int) $j->order_id][(string) $j->station] = $j;
        }

        return $map;
    }

    protected function batchLoadReceiptJobsByTable(array $tableIds): Collection
    {
        $tableIds = array_values(array_unique(array_filter(array_map('intval', $tableIds), fn ($id) => $id > 0)));
        if (empty($tableIds) || !Schema::hasTable('bamboo_print_jobs')) {
            return collect();
        }

        return DB::table('bamboo_print_jobs')
            ->whereIn('dining_table_id', $tableIds)
            ->where('job_type', 'customer_receipt')
            ->orderByDesc('id')
            ->get(['id', 'dining_table_id', 'created_at'])
            ->groupBy('dining_table_id');
    }

    protected function buildSessionRoundsAndMeta(
        object $sess,
        Collection $orders,
        array $printJobsByOrderStation,
        Collection $receiptJobsForTable
    ): array {
        $nowTs = now()->timestamp;
        $openDt = !empty($sess->opened_at) ? self::parseDbTimestamp((string) $sess->opened_at) : null;
        $minutesSeated = $openDt
            ? max(1, (int) round(($nowTs - $openDt->timestamp) / 60))
            : 0;

        $hasServiceItem = false;
        $ordersRounds = [];

        foreach ($orders->sortByDesc('order_id')->values() as $o) {
            $roundItems = [];
            $hasKitchen = false;
            $hasBar = false;

            foreach ($o->items as $it) {
                if (!empty($it->is_cancelled)) {
                    continue;
                }
                $st = strtolower(trim((string) ($it->printer_station ?? 'kitchen')));
                $isSvc = BambooPrintService::isNonPrintableStation($st)
                    || BambooPrintService::isServiceKeywordMatch((string) ($it->name ?? ''));
                if ($isSvc) {
                    $hasServiceItem = true;
                } elseif ($st === 'bar') {
                    $hasBar = true;
                } else {
                    $hasKitchen = true;
                }

                $roundItems[] = [
                    'order_menu_id' => (int) $it->order_menu_id,
                    'menu_id' => (int) $it->menu_id,
                    'name' => BambooPrintService::cleanVietnameseDishName((string) $it->name),
                    'qty' => (int) $it->quantity,
                    'price' => (float) $it->price,
                    'subtotal' => (float) $it->subtotal,
                    'note' => trim((string) ($it->comment ?? '')),
                    'printer_station' => $st,
                    'is_service' => $isSvc,
                    'item_status' => $it->item_status ?? 'pending',
                    'item_status_label' => self::translateKdsItemStatus((string) ($it->item_status ?? 'pending')),
                ];
            }

            if (empty($roundItems)) {
                continue;
            }

            $printStatus = [];
            foreach (['kitchen' => $hasKitchen, 'bar' => $hasBar] as $stKey => $needed) {
                if (!$needed) {
                    continue;
                }
                $job = $printJobsByOrderStation[(int) $o->order_id][$stKey] ?? null;
                if (!$job) {
                    continue;
                }
                $jSt = strtolower((string) ($job->status ?? 'pending'));
                if (in_array($jSt, ['printed', 'completed', 'cooking', 'ready', 'served'], true)) {
                    $tsRef = !empty($job->printed_at) ? (string) $job->printed_at : (string) $job->created_at;
                    $refDt = $tsRef !== '' ? self::parseDbTimestamp($tsRef) : null;
                    $hm = $refDt ? $refDt->copy()->timezone('Asia/Ho_Chi_Minh')->format('H:i') : '';
                    $printStatus[$stKey] = [
                        'job_id' => (int) $job->id,
                        'status' => 'printed',
                        'time_hm' => $hm,
                        'pending_minutes' => 0,
                        'is_delayed' => false,
                    ];
                } else {
                    $jobDt = !empty($job->created_at) ? self::parseDbTimestamp((string) $job->created_at) : null;
                    $createdTs = $jobDt ? $jobDt->timestamp : $nowTs;
                    $pendMins = max(0, (int) floor(($nowTs - $createdTs) / 60));
                    $printStatus[$stKey] = [
                        'job_id' => (int) $job->id,
                        'status' => $jSt,
                        'time_hm' => null,
                        'pending_minutes' => $pendMins,
                        'is_delayed' => $pendMins > 2 || $jSt === 'failed',
                    ];
                }
            }

            $ordDt = !empty($o->created_at) ? self::parseDbTimestamp((string) $o->created_at) : null;
            $timeHm = $ordDt
                ? $ordDt->copy()->timezone('Asia/Ho_Chi_Minh')->format('H:i')
                : (!empty($o->order_time) ? substr((string) $o->order_time, 0, 5) : '');

            $noPrintTicket = ($hasKitchen || $hasBar)
                && ($o->order_source ?? 'pos') === 'pos'
                && empty($printJobsByOrderStation[(int) $o->order_id]);

            $ordersRounds[] = [
                'order_id' => (int) $o->order_id,
                'round_number' => (int) ($o->round_number ?? 1),
                'time_hm' => $timeHm,
                'order_source' => $o->order_source ?? 'pos',
                'has_kitchen' => $hasKitchen,
                'has_bar' => $hasBar,
                'no_print_ticket' => $noPrintTicket,
                'print_status' => $printStatus,
                'items' => $roundItems,
            ];
        }

        $matchedReceipt = $receiptJobsForTable->first(function ($j) use ($sess) {
            return empty($sess->opened_at) || (string) $j->created_at >= (string) $sess->opened_at;
        });
        $billPrinted = (($sess->status ?? '') === 'billing') || ($matchedReceipt !== null);

        $isOverdue150 = $minutesSeated > OwnerDashboardService::OPEN_TABLE_ALERT_MINUTES
            && (($sess->payment_status ?? '') !== 'paid')
            && !$hasServiceItem;

        $splitData = !empty($sess->split_data) ? json_decode((string) $sess->split_data, true) : null;

        return [
            'minutes_seated' => $minutesSeated,
            'bill_printed' => $billPrinted,
            'is_overdue_150' => $isOverdue150,
            'split_data' => is_array($splitData) ? $splitData : null,
            'orders_rounds' => $ordersRounds,
        ];
    }
}
