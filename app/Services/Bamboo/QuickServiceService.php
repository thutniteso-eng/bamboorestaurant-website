<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class QuickServiceService
{
    public function __construct(
        protected BambooPrintService $printService
    ) {
    }

    /**
     * List enabled quick services for POS (live name & price for menu-linked rows; hidden/sold-out omitted).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPosQuickServices(): array
    {
        if (!Schema::hasTable('bamboo_quick_services')) {
            return [];
        }

        $rows = DB::table('bamboo_quick_services')
            ->where('is_enabled', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $menuIds = $rows->pluck('menu_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $menusById = !empty($menuIds) && Schema::hasTable('menus')
            ? DB::table('menus')->whereIn('menu_id', $menuIds)->get()->keyBy('menu_id')
            : collect();

        $out = [];
        foreach ($rows as $row) {
            $menuId = $row->menu_id !== null ? (int) $row->menu_id : null;
            if ($menuId !== null) {
                $m = $menusById->get($menuId);
                if (!$m || (int) ($m->menu_status ?? 0) !== 1 || !empty($m->is_sold_out)) {
                    continue;
                }
                $name = trim((string) ($m->menu_name_vi ?: $m->menu_name ?: $row->name));
                $livePrice = (float) ($m->menu_price ?? 0);
                $price = $livePrice > 0 ? $livePrice : null;
            } else {
                $name = trim((string) $row->name);
                $price = $row->price !== null ? (float) $row->price : null;
            }

            $out[] = [
                'id' => (int) $row->id,
                'menu_id' => $menuId,
                'name' => $name,
                'price' => $price,
                'ask_price' => $price === null,
                'sort_order' => (int) $row->sort_order,
                'is_enabled' => true,
            ];
        }

        return $out;
    }

    /**
     * List all quick services for Admin "Thực đơn & Máy in > Dịch vụ nhanh".
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAdminQuickServices(): array
    {
        if (!Schema::hasTable('bamboo_quick_services')) {
            return [];
        }

        $rows = DB::table('bamboo_quick_services')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $menuIds = $rows->pluck('menu_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $menusById = !empty($menuIds) && Schema::hasTable('menus')
            ? DB::table('menus')->whereIn('menu_id', $menuIds)->get()->keyBy('menu_id')
            : collect();

        $out = [];
        foreach ($rows as $row) {
            $menuId = $row->menu_id !== null ? (int) $row->menu_id : null;
            $menu = $menuId !== null ? $menusById->get($menuId) : null;
            $name = $menu
                ? trim((string) ($menu->menu_name_vi ?: $menu->menu_name ?: $row->name))
                : trim((string) $row->name);
            $price = $menu
                ? ((float) ($menu->menu_price ?? 0) > 0 ? (float) $menu->menu_price : null)
                : ($row->price !== null ? (float) $row->price : null);

            if ($menuId !== null) {
                $sourceLabel = 'trong thực đơn';
            } elseif (!empty($row->created_by_name)) {
                $dateStr = !empty($row->created_at) ? date('d/m', strtotime((string) $row->created_at)) : '';
                $sourceLabel = trim((string) $row->created_by_name) . ' thêm' . ($dateStr !== '' ? ' · ' . $dateStr : '');
            } else {
                $sourceLabel = 'chỉ nhân viên thấy';
            }

            $out[] = [
                'id' => (int) $row->id,
                'menu_id' => $menuId,
                'name' => $name,
                'price' => $price,
                'ask_price' => $price === null,
                'is_enabled' => (int) $row->is_enabled === 1,
                'sort_order' => (int) $row->sort_order,
                'created_by_name' => $row->created_by_name,
                'source_label' => $sourceLabel,
                'is_menu_linked' => $menuId !== null,
                'menu_status' => $menu ? (int) ($menu->menu_status ?? 0) : null,
                'is_sold_out' => $menu ? !empty($menu->is_sold_out) : false,
            ];
        }

        return $out;
    }

    /**
     * Save or reuse a quick service tile ("Lưu thành ô bấm sẵn" or Admin add/edit).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function saveTile(array $data, ?string $staffName = null): array
    {
        if (!Schema::hasTable('bamboo_quick_services')) {
            return ['ok' => false, 'status' => 500, 'message' => 'Bảng dịch vụ nhanh chưa được khởi tạo.'];
        }

        $id = (int) ($data['id'] ?? 0);
        $now = now();

        if ($id > 0) {
            $existing = DB::table('bamboo_quick_services')->where('id', $id)->first();
            if (!$existing) {
                return ['ok' => false, 'status' => 404, 'message' => 'Không tìm thấy ô dịch vụ!'];
            }

            $upd = ['updated_at' => $now];
            if (array_key_exists('is_enabled', $data)) {
                $upd['is_enabled'] = !empty($data['is_enabled']) ? 1 : 0;
            }
            if (array_key_exists('sort_order', $data)) {
                $upd['sort_order'] = (int) $data['sort_order'];
            }

            if ($existing->menu_id === null) {
                if (array_key_exists('name', $data)) {
                    $name = trim((string) $data['name']);
                    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
                        return ['ok' => false, 'status' => 422, 'message' => 'Tên dịch vụ phải từ 1 đến 100 ký tự.'];
                    }
                    $dup = DB::table('bamboo_quick_services')
                        ->where('id', '!=', $id)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($name, 'UTF-8')])
                        ->exists();
                    if ($dup) {
                        return ['ok' => false, 'status' => 422, 'message' => 'Tên dịch vụ này đã tồn tại.'];
                    }
                    $upd['name'] = $name;
                }

                if (array_key_exists('ask_price', $data) || array_key_exists('price', $data)) {
                    $askPrice = !empty($data['ask_price']) || $data['price'] === null || $data['price'] === '';
                    if ($askPrice) {
                        $upd['price'] = null;
                    } else {
                        $priceVal = (float) $data['price'];
                        if ($priceVal <= 0) {
                            return ['ok' => false, 'status' => 422, 'message' => 'Giá dịch vụ phải lớn hơn 0.'];
                        }
                        $upd['price'] = $priceVal;
                    }
                }
            }

            DB::table('bamboo_quick_services')->where('id', $id)->update($upd);
            $fresh = DB::table('bamboo_quick_services')->where('id', $id)->first();

            return [
                'ok' => true,
                'status' => 200,
                'reused' => false,
                'tile' => $this->formatTileRow($fresh),
            ];
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            return ['ok' => false, 'status' => 422, 'message' => 'Tên dịch vụ phải từ 1 đến 100 ký tự.'];
        }

        $askPrice = !empty($data['ask_price']) || !isset($data['price']) || $data['price'] === '' || $data['price'] === null;
        $priceVal = null;
        if (!$askPrice) {
            $priceVal = (float) $data['price'];
            if ($priceVal <= 0) {
                return ['ok' => false, 'status' => 422, 'message' => 'Giá dịch vụ phải lớn hơn 0.'];
            }
        }

        // Reuse existing row on case-insensitive name match
        $existingByName = DB::table('bamboo_quick_services')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name, 'UTF-8')])
            ->first();
        if ($existingByName) {
            return [
                'ok' => true,
                'status' => 200,
                'reused' => true,
                'tile' => $this->formatTileRow($existingByName),
            ];
        }

        $maxOrder = (int) DB::table('bamboo_quick_services')->max('sort_order');
        $newId = DB::table('bamboo_quick_services')->insertGetId([
            'menu_id' => null,
            'name' => $name,
            'price' => $priceVal,
            'is_enabled' => !array_key_exists('is_enabled', $data) || !empty($data['is_enabled']) ? 1 : 0,
            'sort_order' => $maxOrder + 10,
            'created_by_name' => $staffName ? mb_substr(trim($staffName), 0, 120, 'UTF-8') : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $created = DB::table('bamboo_quick_services')->where('id', $newId)->first();

        return [
            'ok' => true,
            'status' => 200,
            'reused' => false,
            'tile' => $this->formatTileRow($created),
        ];
    }

    /**
     * Reorder quick services in Admin.
     *
     * @param  array<int, int|string>  $ids
     * @return array<string, mixed>
     */
    public function reorderTiles(array $ids): array
    {
        $order = 10;
        DB::transaction(function () use ($ids, &$order): void {
            foreach ($ids as $rawId) {
                $id = (int) $rawId;
                if ($id <= 0) {
                    continue;
                }
                DB::table('bamboo_quick_services')->where('id', $id)->update([
                    'sort_order' => $order,
                    'updated_at' => now(),
                ]);
                $order += 10;
            }
        });

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Sell quick services to an open table or as a walk-in ("Khách lẻ").
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $perms
     * @return array<string, mixed>
     */
    public function sell(array $payload, object $staff, array $perms): array
    {
        try {
            return $this->performSell($payload, $staff, $perms);
        } catch (QueryException $e) {
            // Two requests with the same client_ref at the same moment: the unique key rolls the second one back.
            // Running it again finds the stored result of the first one.
            $clientRef = trim((string) ($payload['client_ref'] ?? ''));
            if ($clientRef === '' || !DB::table('bamboo_quick_service_refs')->where('client_ref', $clientRef)->exists()) {
                throw $e;
            }

            return $this->performSell($payload, $staff, $perms);
        }
    }

    /**
     * Answer for a client_ref that was already used. A different target or amount means the staff changed the sale
     * after a lost answer: never report the new sale as done.
     *
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    protected function replayResult(array $stored, string $target, int $tableId, ?float $expectedTotal): array
    {
        $sameTarget = ($stored['target'] ?? '') === $target
            && ($target !== 'table' || (int) ($stored['table_id'] ?? 0) === $tableId);
        $soldTotal = isset($stored['sale_total']) ? (float) $stored['sale_total'] : null;
        $sameTotal = $expectedTotal === null || $soldTotal === null || abs($soldTotal - $expectedTotal) < 1;

        if (!$sameTarget || !$sameTotal) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'Lần bấm trước đã được ghi: ' . ($stored['table_name'] ?? '')
                    . ($soldTotal !== null ? ', ' . number_format($soldTotal, 0, ',', '.') . ' đ' : '')
                    . '. Đóng hộp này, kiểm tra lại rồi mới bán thêm.',
            ];
        }

        $stored['idempotent_replay'] = true;

        return $stored;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $perms
     * @return array<string, mixed>
     */
    protected function performSell(array $payload, object $staff, array $perms): array
    {
        if (empty($perms['can_create_order'])) {
            return ['ok' => false, 'status' => 403, 'message' => 'Bạn không có quyền bán dịch vụ nhanh.'];
        }

        $target = trim((string) ($payload['target'] ?? ''));
        if (!in_array($target, ['table', 'walk_in'], true)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Hình thức thu không hợp lệ.'];
        }

        if ($target === 'walk_in' && empty($perms['can_checkout_bill'])) {
            return ['ok' => false, 'status' => 403, 'message' => 'Bạn không có quyền thu tiền khách lẻ.'];
        }

        $requestTableId = (int) ($payload['table_id'] ?? 0);
        $expectedTotal = is_numeric($payload['expected_total'] ?? null) ? (float) $payload['expected_total'] : null;

        $clientRef = trim((string) ($payload['client_ref'] ?? ''));
        if (mb_strlen($clientRef, 'UTF-8') > 80) {
            return ['ok' => false, 'status' => 422, 'message' => 'Mã giao dịch không hợp lệ.'];
        }

        if ($clientRef !== '' && Schema::hasTable('bamboo_quick_service_refs')) {
            $existingRef = DB::table('bamboo_quick_service_refs')->where('client_ref', $clientRef)->first();
            if ($existingRef) {
                $decoded = json_decode((string) $existingRef->result_json, true);
                if (is_array($decoded)) {
                    return $this->replayResult($decoded, $target, $requestTableId, $expectedTotal);
                }
            }
        }

        $rawItems = $payload['items'] ?? null;
        if (!is_array($rawItems) || count($rawItems) === 0) {
            return ['ok' => false, 'status' => 422, 'message' => 'Vui lòng chọn ít nhất 1 dịch vụ.'];
        }
        if (count($rawItems) > 20) {
            return ['ok' => false, 'status' => 422, 'message' => 'Tối đa 20 dòng dịch vụ mỗi lần.'];
        }

        $resolvedLines = [];
        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                return ['ok' => false, 'status' => 422, 'message' => 'Dữ liệu dòng dịch vụ không hợp lệ.'];
            }
            $qty = (int) ($item['qty'] ?? 0);
            if ($qty < 1 || $qty > 99) {
                return ['ok' => false, 'status' => 422, 'message' => 'Số lượng phải từ 1 đến 99.'];
            }

            $qsId = isset($item['quick_service_id']) ? (int) $item['quick_service_id'] : 0;
            if ($qsId > 0) {
                $tile = DB::table('bamboo_quick_services')->where('id', $qsId)->where('is_enabled', 1)->first();
                if (!$tile) {
                    return ['ok' => false, 'status' => 422, 'message' => 'Dịch vụ không tồn tại hoặc đã tắt.'];
                }

                if ($tile->menu_id !== null) {
                    $menu = DB::table('menus')->where('menu_id', $tile->menu_id)->first();
                    if (!$menu || (int) ($menu->menu_status ?? 0) !== 1 || !empty($menu->is_sold_out)) {
                        return ['ok' => false, 'status' => 422, 'message' => 'Món dịch vụ hiện không khả dụng.'];
                    }
                    $name = trim((string) ($menu->menu_name_vi ?: $menu->menu_name ?: $tile->name));
                    $livePrice = (float) ($menu->menu_price ?? 0);
                    if ($livePrice > 0) {
                        $price = $livePrice;
                    } else {
                        $price = (float) ($item['price'] ?? 0);
                        if ($price <= 0) {
                            return ['ok' => false, 'status' => 422, 'message' => 'Vui lòng nhập giá lớn hơn 0 cho ' . $name . '.'];
                        }
                    }
                    $menuId = (int) $tile->menu_id;
                    $isCustom = 0;
                } else {
                    $name = trim((string) $tile->name);
                    if ($tile->price !== null) {
                        // Fixed price read strictly on server; ignore client-sent price
                        $price = (float) $tile->price;
                    } else {
                        $price = (float) ($item['price'] ?? 0);
                        if ($price <= 0) {
                            return ['ok' => false, 'status' => 422, 'message' => 'Vui lòng nhập giá lớn hơn 0 cho ' . $name . '.'];
                        }
                    }
                    $menuId = 0;
                    $isCustom = 1;
                }
            } else {
                $name = trim((string) ($item['name'] ?? ''));
                if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
                    return ['ok' => false, 'status' => 422, 'message' => 'Tên dịch vụ phải từ 1 đến 100 ký tự.'];
                }
                $price = (float) ($item['price'] ?? 0);
                if ($price <= 0) {
                    return ['ok' => false, 'status' => 422, 'message' => 'Giá dịch vụ phải lớn hơn 0.'];
                }
                $menuId = 0;
                $isCustom = 1;
            }

            $resolvedLines[] = [
                'menu_id' => $menuId,
                'name' => mb_substr($name, 0, 100, 'UTF-8'),
                'price' => $price,
                'qty' => $qty,
                'subtotal' => $price * $qty,
                'is_custom' => $isCustom,
            ];
        }

        $staffName = trim((string) ($staff->staff_name ?? ($staff->name ?? 'Nhân viên')));
        $totalAmount = array_reduce($resolvedLines, fn ($acc, $l) => $acc + $l['subtotal'], 0.0);

        if ($expectedTotal !== null && abs($expectedTotal - $totalAmount) >= 1) {
            return ['ok' => false, 'status' => 409, 'message' => 'Giá vừa được đổi trong Admin. Đóng hộp này rồi mở lại để lấy giá mới.'];
        }

        if ($target === 'table') {
            $tableId = $requestTableId;
            if ($tableId <= 0) {
                return ['ok' => false, 'status' => 422, 'message' => 'Vui lòng chọn bàn.'];
            }
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if (!$table || strtoupper((string) ($table->table_code ?? '')) === 'KHACHLE') {
                return ['ok' => false, 'status' => 422, 'message' => 'Bàn không hợp lệ.'];
            }

            $txResult = DB::transaction(function () use ($tableId, $table, $resolvedLines, $totalAmount, $target, $expectedTotal, $clientRef): array {
                if ($clientRef !== '' && Schema::hasTable('bamboo_quick_service_refs')) {
                    $replay = DB::table('bamboo_quick_service_refs')->where('client_ref', $clientRef)->lockForUpdate()->first();
                    if ($replay) {
                        $decoded = json_decode((string) $replay->result_json, true);
                        if (is_array($decoded)) {
                            return $this->replayResult($decoded, $target, $tableId, $expectedTotal);
                        }
                    }
                }

                $session = DB::table('bamboo_table_sessions')
                    ->where('dining_table_id', $tableId)
                    ->whereIn('status', ['open', 'billing'])
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if (!$session) {
                    return ['ok' => false, 'status' => 422, 'message' => 'Bàn này đã đóng'];
                }

                $order = DB::table('orders')
                    ->where('table_session_id', $session->id)
                    ->orderByDesc('order_id')
                    ->first();

                $orderId = $order ? (int) $order->order_id : null;
                if (!$orderId) {
                    $orderData = [
                        'table_session_id' => $session->id,
                        'dining_table_id' => $tableId,
                        'order_date' => now()->toDateString(),
                        'order_time' => now()->toTimeString(),
                        'round_number' => max(1, (int) ($session->total_rounds ?? 1)),
                        'order_type' => 'dine_in',
                        'order_total' => 0,
                        'status_id' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('orders', 'order_source')) {
                        $orderData['order_source'] = 'pos';
                    }
                    $orderId = (int) DB::table('orders')->insertGetId($orderData);
                }

                foreach ($resolvedLines as $line) {
                    $itemData = [
                        'order_id' => $orderId,
                        'menu_id' => $line['menu_id'],
                        'name' => $line['name'],
                        'quantity' => $line['qty'],
                        'price' => $line['price'],
                        'subtotal' => $line['subtotal'],
                        'is_custom' => $line['is_custom'],
                        'printer_station' => 'none',
                    ];
                    if (Schema::hasColumn('order_menus', 'is_cancelled')) {
                        $itemData['is_cancelled'] = 0;
                    }
                    DB::table('order_menus')->insert($itemData);
                }

                $allOrderIds = DB::table('orders')->where('table_session_id', $session->id)->pluck('order_id');
                $newSubtotal = (float) DB::table('order_menus')
                    ->whereIn('order_id', $allOrderIds)
                    ->where(function ($q): void {
                        $q->where('is_cancelled', 0)->orWhereNull('is_cancelled');
                    })
                    ->sum('subtotal');
                $discount = (float) ($session->discount_amount ?? 0);
                $newTotal = max(0.0, $newSubtotal - $discount);

                DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                    'subtotal' => $newSubtotal,
                    'total_amount' => $newTotal,
                    'updated_at' => now(),
                ]);

                $proformaPrinted = ((string) ($session->status ?? '')) === 'billing';
                if (!$proformaPrinted && Schema::hasTable('bamboo_print_jobs')) {
                    $proformaPrinted = DB::table('bamboo_print_jobs')
                        ->where('dining_table_id', $tableId)
                        ->where('station', 'cashier')
                        ->where('job_type', 'proforma')
                        ->when(!empty($session->opened_at), fn ($q) => $q->where('created_at', '>=', $session->opened_at))
                        ->exists();
                }

                $res = [
                    'ok' => true,
                    'status' => 200,
                    'target' => 'table',
                    'session_id' => (int) $session->id,
                    'table_id' => $tableId,
                    'table_name' => (string) $table->name,
                    'sale_total' => $totalAmount,
                    'subtotal' => $newSubtotal,
                    'total_amount' => $newTotal,
                    'proforma_printed' => $proformaPrinted,
                    'message' => $proformaPrinted
                        ? 'Đã cộng dịch vụ vào ' . $table->name . '. Bàn đã in tạm tính, nhớ in lại'
                        : 'Đã cộng dịch vụ vào ' . $table->name . '!',
                ];

                if ($clientRef !== '' && Schema::hasTable('bamboo_quick_service_refs')) {
                    DB::table('bamboo_quick_service_refs')->insert([
                        'client_ref' => $clientRef,
                        'session_id' => (int) $session->id,
                        'result_json' => json_encode($res, JSON_UNESCAPED_UNICODE),
                        'created_at' => now(),
                    ]);
                }

                return $res;
            });

            return $txResult;
        }

        // target === 'walk_in'
        $rawMethod = strtolower(trim((string) ($payload['payment_method'] ?? '')));
        if ($rawMethod === '' || !in_array($rawMethod, ['cash', 'cod', 'card', 'bank_qr', 'transfer', 'vietqr', 'momo', 'other'], true)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Vui lòng chọn phương thức thanh toán.'];
        }
        $paymentMethod = match ($rawMethod) {
            'transfer', 'vietqr' => 'bank_qr',
            'cash' => 'cod', // same code as the table checkout
            default => $rawMethod,
        };
        $cashReceived = (isset($payload['cash_received']) && $payload['cash_received'] !== null && $payload['cash_received'] !== '')
            ? ((float) $payload['cash_received'] ?: $totalAmount)
            : $totalAmount;
        $printReceipt = !empty($payload['print_receipt']);
        $lang = strtolower(trim((string) ($payload['lang'] ?? 'vi')));
        if (!in_array($lang, ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'], true)) {
            $lang = 'vi';
        }

        $khachLeTable = DB::table('dining_tables')->where('table_code', 'KHACHLE')->first();
        if (!$khachLeTable) {
            return ['ok' => false, 'status' => 500, 'message' => 'Chưa có bàn Khách lẻ (KHACHLE) trong hệ thống.'];
        }

        $txResult = DB::transaction(function () use (
            $khachLeTable,
            $resolvedLines,
            $totalAmount,
            $paymentMethod,
            $cashReceived,
            $printReceipt,
            $lang,
            $staffName,
            $target,
            $expectedTotal,
            $clientRef
        ): array {
            if ($clientRef !== '' && Schema::hasTable('bamboo_quick_service_refs')) {
                $replay = DB::table('bamboo_quick_service_refs')->where('client_ref', $clientRef)->lockForUpdate()->first();
                if ($replay) {
                    $decoded = json_decode((string) $replay->result_json, true);
                    if (is_array($decoded)) {
                        return $this->replayResult($decoded, $target, 0, $expectedTotal);
                    }
                }
            }

            $now = now();
            $sessionCode = 'DV-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            $sessData = [
                'dining_table_id' => (int) $khachLeTable->id,
                'session_code' => $sessionCode,
                'status' => 'closed',
                'guest_count' => 1,
                'subtotal' => $totalAmount,
                'discount_amount' => 0,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'opened_at' => $now,
                'closed_at' => $now,
                'notes' => 'Dịch vụ · ' . $staffName,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $optionalSessCols = [
                'payment_status' => 'paid',
                'cash_received' => $paymentMethod === 'cod' ? $cashReceived : $totalAmount,
                'change_due' => $paymentMethod === 'cod' ? max(0.0, $cashReceived - $totalAmount) : 0,
                'change_amount' => $paymentMethod === 'cod' ? max(0.0, $cashReceived - $totalAmount) : 0,
                'bill_lang' => $lang,
                'is_test' => 0,
                'total_rounds' => 1,
            ];
            foreach ($optionalSessCols as $col => $val) {
                if (Schema::hasColumn('bamboo_table_sessions', $col)) {
                    $sessData[$col] = $val;
                }
            }

            $sessionId = (int) DB::table('bamboo_table_sessions')->insertGetId($sessData);

            $orderData = [
                'table_session_id' => $sessionId,
                'dining_table_id' => (int) $khachLeTable->id,
                'order_date' => $now->toDateString(),
                'order_time' => $now->toTimeString(),
                'round_number' => 1,
                'order_type' => 'dine_in',
                'order_total' => $totalAmount,
                'status_id' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('orders', 'order_source')) {
                $orderData['order_source'] = 'pos';
            }
            if (Schema::hasColumn('orders', 'is_test')) {
                $orderData['is_test'] = 0;
            }
            $orderId = (int) DB::table('orders')->insertGetId($orderData);

            foreach ($resolvedLines as $line) {
                $itemData = [
                    'order_id' => $orderId,
                    'menu_id' => $line['menu_id'],
                    'name' => $line['name'],
                    'quantity' => $line['qty'],
                    'price' => $line['price'],
                    'subtotal' => $line['subtotal'],
                    'is_custom' => $line['is_custom'],
                    'printer_station' => 'none',
                ];
                if (Schema::hasColumn('order_menus', 'is_cancelled')) {
                    $itemData['is_cancelled'] = 0;
                }
                DB::table('order_menus')->insert($itemData);
            }

            $receiptJobId = null;
            if ($printReceipt) {
                $receiptJobId = $this->printService->queueCustomerReceiptJob($sessionId, '80mm', $lang);
            }

            $res = [
                'ok' => true,
                'status' => 200,
                'target' => 'walk_in',
                'session_id' => $sessionId,
                'session_code' => $sessionCode,
                'table_name' => 'Khách lẻ',
                'sale_total' => $totalAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'receipt_job_id' => $receiptJobId,
                'message' => 'Đã thu ' . number_format($totalAmount, 0, ',', '.') . ' đ (Khách lẻ)!',
            ];

            if ($clientRef !== '' && Schema::hasTable('bamboo_quick_service_refs')) {
                DB::table('bamboo_quick_service_refs')->insert([
                    'client_ref' => $clientRef,
                    'session_id' => $sessionId,
                    'result_json' => json_encode($res, JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                ]);
            }

            return $res;
        });

        return $txResult;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatTileRow(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'menu_id' => $row->menu_id !== null ? (int) $row->menu_id : null,
            'name' => (string) $row->name,
            'price' => $row->price !== null ? (float) $row->price : null,
            'ask_price' => $row->price === null,
            'is_enabled' => (int) $row->is_enabled === 1,
            'sort_order' => (int) $row->sort_order,
            'created_by_name' => $row->created_by_name,
        ];
    }
}
