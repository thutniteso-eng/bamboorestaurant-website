<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BambooBestSellingService
{
    /**
     * Xác định khoảng thời gian lọc báo cáo theo múi giờ Asia/Ho_Chi_Minh.
     */
    public function resolveDateRange(string $preset = 'this_month', ?string $startDate = null, ?string $endDate = null): array
    {
        $now = now()->timezone('Asia/Ho_Chi_Minh');
        if ($preset === '7d') {
            $preset = 'last_7_days';
        }

        $range = match ($preset) {
            'today' => [
                'preset' => 'today',
                'label' => 'Hôm nay (' . $now->format('d/m/Y') . ')',
                'start_date' => $now->toDateString(),
                'end_date' => $now->toDateString(),
                'prev_start_date' => $now->copy()->subDay()->toDateString(),
                'prev_end_date' => $now->copy()->subDay()->toDateString(),
                'compare_label' => 'hôm qua',
            ],
            'yesterday' => [
                'preset' => 'yesterday',
                'label' => 'Hôm qua (' . $now->copy()->subDay()->format('d/m/Y') . ')',
                'start_date' => $now->copy()->subDay()->toDateString(),
                'end_date' => $now->copy()->subDay()->toDateString(),
                'prev_start_date' => $now->copy()->subDays(2)->toDateString(),
                'prev_end_date' => $now->copy()->subDays(2)->toDateString(),
                'compare_label' => 'hôm trước',
            ],
            'last_7_days' => [
                'preset' => 'last_7_days',
                'label' => '7 ngày gần nhất (' . $now->copy()->subDays(6)->format('d/m') . ' – ' . $now->format('d/m/Y') . ')',
                'start_date' => $now->copy()->subDays(6)->toDateString(),
                'end_date' => $now->toDateString(),
                'prev_start_date' => $now->copy()->subDays(13)->toDateString(),
                'prev_end_date' => $now->copy()->subDays(7)->toDateString(),
                'compare_label' => '7 ngày trước',
            ],
            'this_month' => (function () use ($now): array {
                $mStart = $now->copy()->startOfMonth();
                $prevMonth = $now->copy()->subMonthNoOverflow();
                $prevStart = $prevMonth->copy()->startOfMonth();
                $prevEndDay = min($now->day, $prevMonth->daysInMonth);
                $prevEnd = $prevMonth->copy()->startOfMonth()->day($prevEndDay);

                return [
                    'preset' => 'this_month',
                    'label' => 'Tháng hiện tại (Tháng ' . $now->format('m/Y') . ')',
                    'start_date' => $mStart->toDateString(),
                    'end_date' => $now->toDateString(),
                    'prev_start_date' => $prevStart->toDateString(),
                    'prev_end_date' => $prevEnd->toDateString(),
                    'compare_label' => 'tháng trước',
                ];
            })(),
            'last_month' => (function () use ($now): array {
                $lm = $now->copy()->subMonthNoOverflow();
                $prev = $lm->copy()->subMonthNoOverflow();

                return [
                    'preset' => 'last_month',
                    'label' => 'Tháng trước (Tháng ' . $lm->format('m/Y') . ')',
                    'start_date' => $lm->copy()->startOfMonth()->toDateString(),
                    'end_date' => $lm->copy()->endOfMonth()->toDateString(),
                    'prev_start_date' => $prev->copy()->startOfMonth()->toDateString(),
                    'prev_end_date' => $prev->copy()->endOfMonth()->toDateString(),
                    'compare_label' => 'tháng ' . $prev->format('m'),
                ];
            })(),
            'this_year' => [
                'preset' => 'this_year',
                'label' => 'Năm hiện tại (' . $now->format('Y') . ')',
                'start_date' => $now->copy()->startOfYear()->toDateString(),
                'end_date' => $now->toDateString(),
                'prev_start_date' => $now->copy()->subYear()->startOfYear()->toDateString(),
                'prev_end_date' => $now->copy()->subYear()->toDateString(),
                'compare_label' => 'năm trước',
            ],
            'custom' => (function () use ($now, $startDate, $endDate): array {
                $s = $startDate ?: $now->copy()->startOfMonth()->toDateString();
                $e = $endDate ?: $now->toDateString();
                if ($e < $s) {
                    [$s, $e] = [$e, $s];
                }
                $days = max(1, (int) \Carbon\Carbon::parse($s, 'Asia/Ho_Chi_Minh')->diffInDays(\Carbon\Carbon::parse($e, 'Asia/Ho_Chi_Minh')) + 1);
                $pEnd = \Carbon\Carbon::parse($s, 'Asia/Ho_Chi_Minh')->subDay();
                $pStart = $pEnd->copy()->subDays($days - 1);

                return [
                    'preset' => 'custom',
                    'label' => 'Tùy chọn (' . date('d/m/Y', strtotime($s)) . ' – ' . date('d/m/Y', strtotime($e)) . ')',
                    'start_date' => $s,
                    'end_date' => $e,
                    'prev_start_date' => $pStart->toDateString(),
                    'prev_end_date' => $pEnd->toDateString(),
                    'compare_label' => "{$days} ngày trước",
                ];
            })(),
            default => [
                'preset' => 'all_time',
                'label' => 'Toàn thời gian',
                'start_date' => '2020-01-01',
                'end_date' => $now->copy()->endOfYear()->toDateString(),
                'prev_start_date' => null,
                'prev_end_date' => null,
                'compare_label' => 'kỳ trước',
            ],
        };

        return $range;
    }

    /**
     * Xây dựng Query cơ sở lấy các dòng order_menus thuộc các đơn hàng ĐÃ BÁN THÀNH CÔNG THỰC TẾ.
     */
    protected function buildValidOrderItemsQuery(string $startDate, string $endDate, ?int $categoryId = null, ?string $station = null)
    {
        $hasOrderIsTest = Schema::hasColumn('orders', 'is_test');
        $hasSessionTable = Schema::hasTable('bamboo_table_sessions');
        $hasSessionIsTest = $hasSessionTable && Schema::hasColumn('bamboo_table_sessions', 'is_test');
        $hasItemCancelled = Schema::hasColumn('order_menus', 'is_cancelled');

        $query = DB::table('order_menus')
            ->join('orders', 'order_menus.order_id', '=', 'orders.order_id')
            ->leftJoin('menus', 'order_menus.menu_id', '=', 'menus.menu_id')
            ->leftJoin('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id');

        if ($hasSessionTable) {
            $query->join('bamboo_table_sessions', 'orders.table_session_id', '=', 'bamboo_table_sessions.id');
        }

        $query->where(function ($q) use ($startDate, $endDate, $hasSessionTable) {
            if ($hasSessionTable) {
                $q->whereNotNull('bamboo_table_sessions.closed_at')
                    ->whereDate('bamboo_table_sessions.closed_at', '>=', $startDate)
                    ->whereDate('bamboo_table_sessions.closed_at', '<=', $endDate);
            } else {
                $q->whereBetween('orders.order_date', [$startDate, $endDate]);
            }
        });

        $query->where('orders.status_id', '!=', 7);

        if ($hasOrderIsTest) {
            $query->where(function ($q) {
                $q->whereNull('orders.is_test')->orWhere('orders.is_test', 0);
            });
        }

        if ($hasSessionTable) {
            $query->where('bamboo_table_sessions.status', 'closed');
            if ($hasSessionIsTest) {
                $query->where(function ($t) {
                    $t->whereNull('bamboo_table_sessions.is_test')->orWhere('bamboo_table_sessions.is_test', 0);
                });
            }
        } else {
            $query->where('orders.status_id', 5);
        }

        $query->where('order_menus.quantity', '>', 0);
        if ($hasItemCancelled) {
            $query->where(function ($q) {
                $q->whereNull('order_menus.is_cancelled')->orWhere('order_menus.is_cancelled', 0);
            });
        }

        if ($categoryId !== null && $categoryId > 0) {
            $query->where('menu_categories.category_id', $categoryId);
        }

        if ($station !== null && in_array($station, ['kitchen', 'bar'], true)) {
            $query->where(function ($q) use ($station) {
                $q->where('menus.printer_station', $station)
                    ->orWhere('categories.printer_station', $station);
            });
        }

        return $query;
    }

    /**
     * Phân loại chính xác một món thuộc ĐỒ ĂN ('food'), ĐỒ UỐNG ('drink'), hay DỊCH VỤ BÃI BIỂN ('service').
     */
    public function classifyFoodOrDrink(?string $dishName, ?string $categoryName, ?string $station, ?int $categoryId = null): string
    {
        $lowerName = mb_strtolower(trim((string) $dishName), 'UTF-8');
        $lowerCat = mb_strtolower(trim((string) $categoryName), 'UTF-8');

        // 1. Loại trừ các dịch vụ bãi biển không phải đồ ăn / đồ uống (VD: Ghế tắm nắng, Thuê SUP, Khăn tắm, Massage, hoặc trạm 'none')
        if (
            BambooPrintService::isNonPrintableStation($station) ||
            str_contains($lowerCat, 'dịch vụ') ||
            BambooPrintService::isServiceKeywordMatch((string) $dishName)
        ) {
            return 'service';
        }

        // 2. Nếu thuộc nhóm danh mục Đồ uống (Categories 5,6,7,8,9,10 hoặc printer_station = 'bar')
        if (in_array($categoryId, [5, 6, 7, 8, 9, 10], true) || $station === 'bar') {
            return 'drink';
        }

        if (preg_match('/(bia|nước ngọt|cà phê|sinh tố|nước ép|trà|cocktail|rượu|vang|drink|coffee|juice|smoothie|beer|wine)/iu', $lowerCat)) {
            return 'drink';
        }

        // 3. Kiểm tra theo tên món (cho cả các món custom menu_id = 0 như "Bia heniken", "Coca with rum")
        if (preg_match('/\b(bia|tiger|heineken|heniken|saigon|sài gòn|bivina|larue|coca|pepsi|7up|soda|tonic|nước suối|dừa tươi|nước ép|nước chanh|trà|cà phê|cafe|sinh tố|cocktail|mojito|margarita|colada|vang|rượu|wine|rum|whisky|gin)\b/iu', $lowerName)) {
            return 'drink';
        }

        return 'food';
    }

    /**
     * THỐNG KÊ MÓN ĂN & ĐỒ UỐNG BÁN CHẠY (MODULE A)
     * Liệt kê rõ 2 mục độc lập:
     * 1. MỤC ĐỒ ĂN (food_items): Xếp hạng toàn bộ 33+ món ăn từ cao xuống thấp (mặc định hiển thị ít nhất 30–35+ loại).
     * 2. MỤC ĐỒ UỐNG (drink_items): Xếp hạng toàn bộ 34+ loại đồ uống từ cao xuống thấp (mặc định hiển thị ít nhất 30–35+ loại).
     */
    public function getBestSellingReport(array $filters = []): array
    {
        $preset = (string) ($filters['preset'] ?? 'this_month');
        $startDate = !empty($filters['start_date']) ? (string) $filters['start_date'] : null;
        $endDate = !empty($filters['end_date']) ? (string) $filters['end_date'] : null;
        // Mặc định hiển thị tối thiểu 35 món mỗi mục (Đồ ăn >= 30 loại, Đồ uống >= 30 loại)
        $limit = isset($filters['limit']) ? (int) $filters['limit'] : 35;
        $sortBy = strtolower(trim((string) ($filters['sort'] ?? 'qty'))) === 'revenue' ? 'revenue' : 'qty';
        $categoryId = !empty($filters['category_id']) ? (int) $filters['category_id'] : null;
        $station = !empty($filters['station']) ? (string) $filters['station'] : null;

        $range = $this->resolveDateRange($preset, $startDate, $endDate);
        $hasMenuSoldOut = Schema::hasColumn('menus', 'is_sold_out');

        // 1. Nạp toàn bộ danh mục món ăn, đồ uống & dịch vụ trong bảng `menus`
        $allMenusQuery = DB::table('menus')
            ->leftJoin('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id')
            ->select([
                'menus.menu_id',
                'menus.menu_name',
                'menus.menu_name_vi',
                'menus.menu_price',
                'menus.menu_status',
                $hasMenuSoldOut ? 'menus.is_sold_out' : DB::raw('0 as is_sold_out'),
                'menus.image_url',
                'menus.printer_station as menu_station',
                'categories.category_id',
                'categories.name as category_name_en',
                'categories.name_vi as category_name_vi',
                'categories.printer_station as category_station',
            ]);

        if ($categoryId !== null && $categoryId > 0) {
            $allMenusQuery->where('menu_categories.category_id', $categoryId);
        }

        $catalogMenus = $allMenusQuery->orderBy('menus.menu_priority')->get();

        $grouped = [];

        // Khởi tạo khung dữ liệu từ thực đơn gốc (Food, Drink, Service tách biệt)
        foreach ($catalogMenus as $m) {
            $mId = (int) $m->menu_id;
            $dishKey = 'menu_' . $mId;
            if (isset($grouped[$dishKey])) {
                continue;
            }
            $nameVi = BambooPrintService::cleanVietnameseDishName((string) ($m->menu_name_vi ?: $m->menu_name));
            $catName = $m->category_name_vi ?: ($m->category_name_en ?: 'Thực đơn');
            $st = BambooPrintService::resolvePrinterStation(
                (object) ['printer_station' => $m->menu_station],
                (object) ['printer_station' => $m->category_station],
                null
            );
            $catId = $m->category_id ? (int) $m->category_id : null;

            $itemGroup = $this->classifyFoodOrDrink($nameVi, $catName, $st, $catId);

            $dishStatus = 'active';
            $dishStatusLabel = 'Đang kinh doanh';
            if ((int) ($m->menu_status ?? 1) !== 1) {
                $dishStatus = 'discontinued';
                $dishStatusLabel = 'Ngừng kinh doanh';
            } elseif (!empty($m->is_sold_out)) {
                $dishStatus = 'sold_out';
                $dishStatusLabel = 'Tạm hết món';
            }

            $groupLabel = match ($itemGroup) {
                'drink' => 'Đồ Uống',
                'service' => 'Dịch Vụ',
                default => 'Đồ Ăn',
            };
            $stationLabel = match ($itemGroup) {
                'drink' => 'Quầy Bar (Đồ Uống)',
                'service' => 'Dịch Vụ (Không In Bếp/Bar)',
                default => 'Bếp Nóng (Đồ Ăn)',
            };

            $grouped[$dishKey] = [
                'dish_key' => $dishKey,
                'menu_id' => $mId,
                'item_group' => $itemGroup, // 'food', 'drink', hoặc 'service'
                'item_group_label' => $groupLabel,
                'dish_name' => $nameVi,
                'dish_name_en' => $m->menu_name ?: '',
                'category_id' => $catId,
                'category_name' => $catName,
                'station' => $itemGroup === 'drink' ? 'bar' : ($itemGroup === 'service' ? 'none' : 'kitchen'),
                'station_label' => $stationLabel,
                'image_url' => !empty($m->image_url) ? $m->image_url : '/images/bamboo/bamboo-logo.png',
                'dish_status' => $dishStatus,
                'dish_status_label' => $dishStatusLabel,
                'current_price' => (float) $m->menu_price,
                'min_sold_price' => (float) $m->menu_price,
                'max_sold_price' => (float) $m->menu_price,
                'total_qty' => 0,
                'prev_qty' => 0,
                'qty_delta_pct' => null,
                'orders_count_map' => [],
                'gross_revenue' => 0.0,
                'net_revenue' => 0.0,
                'discount_allocated' => 0.0,
            ];
        }

        // 2. Truy vấn dữ liệu bán hàng thực tế trong kỳ
        $selectColumns = [
            'order_menus.order_menu_id',
            'order_menus.order_id',
            'order_menus.menu_id',
            'order_menus.name as snapshot_name',
            'order_menus.quantity',
            'order_menus.price as sold_unit_price',
            'order_menus.subtotal as item_subtotal',
            'orders.order_date',
            'orders.order_time',
            'orders.table_session_id',
            'orders.dining_table_id',
            'menus.menu_id as current_menu_id',
            'menus.menu_name as current_name_en',
            'menus.menu_name_vi as current_name_vi',
            'menus.menu_price as current_menu_price',
            'menus.menu_status as current_menu_status',
            $hasMenuSoldOut ? 'menus.is_sold_out as current_is_sold_out' : DB::raw('0 as current_is_sold_out'),
            'menus.image_url as current_image_url',
            'menus.printer_station as current_station',
            'order_menus.printer_station as item_station',
            'categories.category_id',
            'categories.name as category_name_en',
            'categories.name_vi as category_name_vi',
            'categories.printer_station as category_station',
            'bamboo_table_sessions.subtotal as session_subtotal',
            'bamboo_table_sessions.discount_amount as session_discount',
            'bamboo_table_sessions.total_amount as session_total',
            'bamboo_table_sessions.closed_at as session_closed_at',
        ];

        $rawRows = $this->buildValidOrderItemsQuery($range['start_date'], $range['end_date'], $categoryId, $station)
            ->select($selectColumns)
            ->get();

        $distinctOrders = [];
        $seenOrderMenuIds = [];
        $dailyTrendMap = [];

        foreach ($rawRows as $row) {
            $omId = (int) ($row->order_menu_id ?? 0);
            if ($omId > 0 && isset($seenOrderMenuIds[$omId])) {
                continue;
            }
            if ($omId > 0) {
                $seenOrderMenuIds[$omId] = true;
            }

            $menuId = (int) ($row->menu_id ?? 0);
            $snapshotNameClean = BambooPrintService::cleanVietnameseDishName($this->extractCleanVietnameseDishName((string) $row->snapshot_name));
            $catName = $row->category_name_vi ?: ($row->category_name_en ?: ($menuId === 0 ? 'Món theo yêu cầu' : 'Chưa phân nhóm'));
            $st = BambooPrintService::resolvePrinterStation(
                (object) ['printer_station' => $row->current_station],
                (object) ['printer_station' => $row->category_station],
                !empty($row->item_station) ? (object) ['printer_station' => $row->item_station] : null
            );
            $catId = $row->category_id ? (int) $row->category_id : null;

            $itemGroup = $this->classifyFoodOrDrink($snapshotNameClean, $catName, $st, $catId);

            $dishKey = $menuId > 0
                ? ('menu_' . $menuId)
                : ('custom_' . md5(mb_strtolower(trim($snapshotNameClean), 'UTF-8')));

            $qty = (int) $row->quantity;
            $grossSub = (float) $row->item_subtotal;
            if ($grossSub <= 0 && $qty > 0 && (float) $row->sold_unit_price > 0) {
                $grossSub = $qty * (float) $row->sold_unit_price;
            }

            $sessSub = (float) ($row->session_subtotal ?? 0);
            $sessTot = (float) ($row->session_total ?? 0);
            $sessDisc = (float) ($row->session_discount ?? 0);

            if ($sessSub > 0 && $sessDisc > 0) {
                $ratio = max(0.0, min(1.0, $sessTot / $sessSub));
                $netSub = round($grossSub * $ratio, 0);
            } else {
                $netSub = $grossSub;
            }

            if ($itemGroup !== 'service') {
                $distinctOrders[$row->order_id] = true;

                $saleDate = !empty($row->session_closed_at)
                    ? date('Y-m-d', strtotime((string) $row->session_closed_at))
                    : (string) $row->order_date;

                if (!isset($dailyTrendMap[$saleDate])) {
                    $dailyTrendMap[$saleDate] = [
                        'date' => $saleDate,
                        'total_qty' => 0,
                        'food_qty' => 0,
                        'drink_qty' => 0,
                        'gross_revenue' => 0.0,
                        'net_revenue' => 0.0,
                    ];
                }
                $dailyTrendMap[$saleDate]['total_qty'] += $qty;
                if ($itemGroup === 'drink') {
                    $dailyTrendMap[$saleDate]['drink_qty'] += $qty;
                } else {
                    $dailyTrendMap[$saleDate]['food_qty'] += $qty;
                }
                $dailyTrendMap[$saleDate]['gross_revenue'] += $grossSub;
                $dailyTrendMap[$saleDate]['net_revenue'] += $netSub;
            }

            if (!isset($grouped[$dishKey])) {
                $existsInMenu = !empty($row->current_menu_id);
                $isActiveMenu = $existsInMenu && ((int) ($row->current_menu_status ?? 1) === 1);

                $rawDisplay = $existsInMenu
                    ? ($row->current_name_vi ?: $row->current_name_en ?: $snapshotNameClean)
                    : $snapshotNameClean;
                $displayNameVi = BambooPrintService::cleanVietnameseDishName((string) $rawDisplay);
                $displayNameEn = $existsInMenu ? ($row->current_name_en ?: '') : '';

                $dishStatus = 'active';
                $dishStatusLabel = 'Đang kinh doanh';
                if ($menuId === 0) {
                    $dishStatus = 'custom';
                    $dishStatusLabel = 'Món ngoài thực đơn';
                } elseif (!$existsInMenu) {
                    $dishStatus = 'deleted';
                    $dishStatusLabel = 'Đã xóa khỏi thực đơn';
                } elseif (!$isActiveMenu) {
                    $dishStatus = 'discontinued';
                    $dishStatusLabel = 'Ngừng kinh doanh';
                } elseif (!empty($row->current_is_sold_out)) {
                    $dishStatus = 'sold_out';
                    $dishStatusLabel = 'Tạm hết món';
                }

                $currentPrice = $existsInMenu && (float) $row->current_menu_price > 0
                    ? (float) $row->current_menu_price
                    : (float) $row->sold_unit_price;

                $groupLabel = match ($itemGroup) {
                    'drink' => 'Đồ Uống',
                    'service' => 'Dịch Vụ',
                    default => 'Đồ Ăn',
                };
                $stationLabel = match ($itemGroup) {
                    'drink' => 'Quầy Bar (Đồ Uống)',
                    'service' => 'Dịch Vụ (Không In Bếp/Bar)',
                    default => 'Bếp Nóng (Đồ Ăn)',
                };

                $grouped[$dishKey] = [
                    'dish_key' => $dishKey,
                    'menu_id' => $menuId,
                    'item_group' => $itemGroup,
                    'item_group_label' => $groupLabel,
                    'dish_name' => $displayNameVi,
                    'dish_name_en' => $displayNameEn,
                    'category_id' => $catId,
                    'category_name' => $catName,
                    'station' => $itemGroup === 'drink' ? 'bar' : ($itemGroup === 'service' ? 'none' : 'kitchen'),
                    'station_label' => $stationLabel,
                    'image_url' => !empty($row->current_image_url) ? $row->current_image_url : '/images/bamboo/bamboo-logo.png',
                    'dish_status' => $dishStatus,
                    'dish_status_label' => $dishStatusLabel,
                    'current_price' => $currentPrice,
                    'min_sold_price' => (float) $row->sold_unit_price,
                    'max_sold_price' => (float) $row->sold_unit_price,
                    'total_qty' => 0,
                    'prev_qty' => 0,
                    'qty_delta_pct' => null,
                    'orders_count_map' => [],
                    'gross_revenue' => 0.0,
                    'net_revenue' => 0.0,
                    'discount_allocated' => 0.0,
                ];
            }

            if ($grouped[$dishKey]['total_qty'] === 0) {
                $grouped[$dishKey]['min_sold_price'] = (float) $row->sold_unit_price;
                $grouped[$dishKey]['max_sold_price'] = (float) $row->sold_unit_price;
            } else {
                $grouped[$dishKey]['min_sold_price'] = min($grouped[$dishKey]['min_sold_price'], (float) $row->sold_unit_price);
                $grouped[$dishKey]['max_sold_price'] = max($grouped[$dishKey]['max_sold_price'], (float) $row->sold_unit_price);
            }

            $grouped[$dishKey]['total_qty'] += $qty;
            $grouped[$dishKey]['orders_count_map'][$row->order_id] = true;
            $grouped[$dishKey]['gross_revenue'] += $grossSub;
            $grouped[$dishKey]['net_revenue'] += $netSub;
            $grouped[$dishKey]['discount_allocated'] += max(0.0, $grossSub - $netSub);
        }

        // 2b. Số lượng bán kỳ trước tương ứng để tính ▲▼ so với kỳ trước
        $prevQtyMap = [];
        if (!empty($range['prev_start_date']) && !empty($range['prev_end_date'])) {
            $prevRows = $this->buildValidOrderItemsQuery($range['prev_start_date'], $range['prev_end_date'], $categoryId, $station)
                ->select(['order_menus.order_menu_id', 'order_menus.menu_id', 'order_menus.name as snapshot_name', 'order_menus.quantity'])
                ->get();
            $seenPrev = [];
            foreach ($prevRows as $pr) {
                $omId = (int) ($pr->order_menu_id ?? 0);
                if ($omId > 0 && isset($seenPrev[$omId])) {
                    continue;
                }
                if ($omId > 0) {
                    $seenPrev[$omId] = true;
                }
                $mId = (int) ($pr->menu_id ?? 0);
                $snapClean = BambooPrintService::cleanVietnameseDishName($this->extractCleanVietnameseDishName((string) $pr->snapshot_name));
                $pk = $mId > 0 ? ('menu_' . $mId) : ('custom_' . md5(mb_strtolower(trim($snapClean), 'UTF-8')));
                $prevQtyMap[$pk] = ($prevQtyMap[$pk] ?? 0) + (int) $pr->quantity;
            }
        }
        foreach ($grouped as $dk => &$itemRef) {
            $pq = (int) ($prevQtyMap[$dk] ?? 0);
            $cq = (int) $itemRef['total_qty'];
            $itemRef['prev_qty'] = $pq;
            if ($pq > 0) {
                $itemRef['qty_delta_pct'] = round((($cq - $pq) / $pq) * 100, 1);
            } elseif ($cq > 0) {
                $itemRef['qty_delta_pct'] = null;
            }
        }
        unset($itemRef);

        // 3. Tách riêng thành 3 danh sách: ĐỒ ĂN (food), ĐỒ UỐNG (drink), DỊCH VỤ (service)
        $allValues = collect(array_values($grouped));

        $foodRanked = $this->rankAndFormatGroup($allValues->where('item_group', 'food')->values(), $limit, $sortBy);
        $drinkRanked = $this->rankAndFormatGroup($allValues->where('item_group', 'drink')->values(), $limit, $sortBy);
        $serviceRanked = $this->rankAndFormatGroup($allValues->where('item_group', 'service')->values(), $limit, $sortBy);

        // Bảng gộp chung (không bao gồm service để giữ tương thích)
        $combinedRanked = $this->rankAndFormatGroup($allValues->where('item_group', '!=', 'service')->values(), $limit > 0 ? $limit * 2 : 0, $sortBy);

        ksort($dailyTrendMap);

        return [
            'ok' => true,
            'filter' => [
                'preset' => $range['preset'],
                'label' => $range['label'],
                'compare_label' => $range['compare_label'] ?? 'kỳ trước',
                'start_date' => $range['start_date'],
                'end_date' => $range['end_date'],
                'prev_start_date' => $range['prev_start_date'] ?? null,
                'prev_end_date' => $range['prev_end_date'] ?? null,
                'limit' => $limit,
                'sort' => $sortBy,
                'category_id' => $categoryId,
                'station' => $station,
            ],
            'summary' => [
                'total_dishes_sold_types' => $combinedRanked['total_types_count'],
                'Displayed_count' => count($foodRanked['items']) + count($drinkRanked['items']),
                'total_quantity_sold' => $foodRanked['summary']['total_qty'] + $drinkRanked['summary']['total_qty'],
                'total_orders_count' => count($distinctOrders),
                'gross_revenue' => $foodRanked['summary']['gross_revenue'] + $drinkRanked['summary']['gross_revenue'],
                'gross_revenue_formatted' => number_format($foodRanked['summary']['gross_revenue'] + $drinkRanked['summary']['gross_revenue'], 0, ',', '.') . ' VNĐ',
                'net_revenue' => $foodRanked['summary']['net_revenue'] + $drinkRanked['summary']['net_revenue'],
                'net_revenue_formatted' => number_format($foodRanked['summary']['net_revenue'] + $drinkRanked['summary']['net_revenue'], 0, ',', '.') . ' VNĐ',
                'total_discount_allocated' => $foodRanked['summary']['discount_allocated'] + $drinkRanked['summary']['discount_allocated'],
                'total_discount_formatted' => number_format($foodRanked['summary']['discount_allocated'] + $drinkRanked['summary']['discount_allocated'], 0, ',', '.') . ' VNĐ',
                'top_1_dish' => $combinedRanked['summary']['top_1_dish'],
                'top_1_food' => $foodRanked['summary']['top_1_dish'],
                'top_1_drink' => $drinkRanked['summary']['top_1_dish'],
                'service_qty' => $serviceRanked['summary']['total_qty'],
                'service_revenue' => $serviceRanked['summary']['gross_revenue'],
            ],
            'food_section' => $foodRanked,
            'drink_section' => $drinkRanked,
            'service_section' => $serviceRanked,
            'chart_data' => [
                'food_top_labels' => collect($foodRanked['items'])->take(15)->pluck('dish_name')->all(),
                'food_top_quantities' => collect($foodRanked['items'])->take(15)->pluck('total_qty')->all(),
                'drink_top_labels' => collect($drinkRanked['items'])->take(15)->pluck('dish_name')->all(),
                'drink_top_quantities' => collect($drinkRanked['items'])->take(15)->pluck('total_qty')->all(),
                'daily_trend' => array_values($dailyTrendMap),
            ],
            'items' => $combinedRanked['items'],
        ];
    }

    /**
     * Sắp xếp từ cao xuống thấp và tính tỷ trọng % nội bộ + danh sách "Ít bán" cho từng nhóm.
     */
    protected function rankAndFormatGroup($groupCollection, int $limit, string $sortBy = 'qty'): array
    {
        $groupGrossRevenue = (float) $groupCollection->sum('gross_revenue');
        $groupNetRevenue = (float) $groupCollection->sum('net_revenue');
        $groupTotalQty = (int) $groupCollection->sum('total_qty');
        $groupDiscount = (float) $groupCollection->sum('discount_allocated');

        $sorted = $groupCollection
            ->sort(function ($a, $b) use ($sortBy) {
                if ($sortBy === 'revenue') {
                    if (abs($b['gross_revenue'] - $a['gross_revenue']) > 0.01) {
                        return $b['gross_revenue'] <=> $a['gross_revenue'];
                    }
                    if ($b['total_qty'] !== $a['total_qty']) {
                        return $b['total_qty'] <=> $a['total_qty'];
                    }
                } else {
                    if ($b['total_qty'] !== $a['total_qty']) {
                        return $b['total_qty'] <=> $a['total_qty'];
                    }
                    if ($b['gross_revenue'] !== $a['gross_revenue']) {
                        return $b['gross_revenue'] <=> $a['gross_revenue'];
                    }
                }
                return strcmp((string) $a['dish_name'], (string) $b['dish_name']);
            })
            ->values()
            ->map(function ($item, $index) use ($groupGrossRevenue, $groupTotalQty) {
                $ordersCount = isset($item['orders_count_map']) ? count($item['orders_count_map']) : ($item['orders_count'] ?? 0);
                unset($item['orders_count_map']);

                $avgSellingPrice = $item['total_qty'] > 0 ? round($item['gross_revenue'] / $item['total_qty'], 0) : $item['current_price'];
                $revShare = $groupGrossRevenue > 0 ? round(($item['gross_revenue'] / $groupGrossRevenue) * 100, 2) : 0.0;
                $qtyShare = $groupTotalQty > 0 ? round(($item['total_qty'] / $groupTotalQty) * 100, 2) : 0.0;

                $item['rank'] = $index + 1;
                $item['orders_count'] = $ordersCount;
                $item['avg_selling_price'] = $avgSellingPrice;
                $item['price_changed'] = $item['total_qty'] > 0 && abs($item['min_sold_price'] - $item['max_sold_price']) > 1;
                $item['current_price_formatted'] = number_format((float) $item['current_price'], 0, ',', '.') . ' ₫';
                $item['avg_selling_price_formatted'] = number_format((float) $avgSellingPrice, 0, ',', '.') . ' ₫';
                $item['gross_revenue_formatted'] = number_format((float) $item['gross_revenue'], 0, ',', '.') . ' VNĐ';
                $item['net_revenue_formatted'] = number_format((float) $item['net_revenue'], 0, ',', '.') . ' VNĐ';
                $item['discount_allocated_formatted'] = number_format((float) $item['discount_allocated'], 0, ',', '.') . ' ₫';
                $item['revenue_share_percent'] = $revShare;
                $item['qty_share_percent'] = $qtyShare;

                return $item;
            });

        // Đảm bảo mỗi mục luôn có ít nhất 30 loại nếu người dùng chọn limit >= 30 hoặc mặc định
        $effectiveLimit = ($limit > 0 && $limit < 30) ? 30 : $limit;
        $displayed = ($effectiveLimit > 0) ? $sorted->take($effectiveLimit)->values()->all() : $sorted->values()->all();

        // R1: "Ít bán": món đang kinh doanh (active) thuộc đúng nhóm, KHÔNG nằm trong danh sách top phía trên,
        // bao gồm cả món bán 0 phần trong kỳ; tối đa 5 món; ẩn khung nếu nhóm có <= 6 món active.
        $activePool = $sorted->filter(fn ($it) => ($it['dish_status'] ?? 'active') === 'active' && ($it['menu_id'] ?? 0) > 0);
        if ($activePool->count() <= 6) {
            $lessSold = [];
        } else {
            $soldDisplayed = collect($displayed)->filter(fn ($it) => (int) ($it['total_qty'] ?? 0) > 0)->values();
            $topShownKeys = ($soldDisplayed->isNotEmpty() ? $soldDisplayed->take(35) : collect($displayed)->take(10))
                ->pluck('dish_key')
                ->all();
            $lessSold = $activePool
                ->reject(fn ($it) => in_array($it['dish_key'], $topShownKeys, true))
                ->sort(function ($a, $b) {
                    if ((int) $a['total_qty'] !== (int) $b['total_qty']) {
                        return (int) $a['total_qty'] <=> (int) $b['total_qty'];
                    }
                    if (abs((float) $a['gross_revenue'] - (float) $b['gross_revenue']) > 0.01) {
                        return (float) $a['gross_revenue'] <=> (float) $b['gross_revenue'];
                    }
                    return strcmp((string) $a['dish_name'], (string) $b['dish_name']);
                })
                ->take(5)
                ->values()
                ->all();
        }

        return [
            'total_types_count' => $sorted->count(),
            'displayed_count' => count($displayed),
            'summary' => [
                'total_qty' => $groupTotalQty,
                'total_quantity_sold' => $groupTotalQty,
                'gross_revenue' => $groupGrossRevenue,
                'gross_revenue_formatted' => number_format($groupGrossRevenue, 0, ',', '.') . ' VNĐ',
                'net_revenue' => $groupNetRevenue,
                'net_revenue_formatted' => number_format($groupNetRevenue, 0, ',', '.') . ' VNĐ',
                'discount_allocated' => $groupDiscount,
                'discount_formatted' => number_format($groupDiscount, 0, ',', '.') . ' VNĐ',
                'top_1_dish' => $sorted->first(),
                'top_1_item' => $sorted->first(),
            ],
            'items' => $displayed,
            'less_sold' => $lessSold,
        ];
    }

    /**
     * Xem chi tiết lịch sử bán của từng món ăn / đồ uống.
     */
    public function getDishSalesHistory(string $dishKeyOrMenuId, array $filters = []): array
    {
        $preset = (string) ($filters['preset'] ?? 'this_month');
        $startDate = !empty($filters['start_date']) ? (string) $filters['start_date'] : null;
        $endDate = !empty($filters['end_date']) ? (string) $filters['end_date'] : null;
        $range = $this->resolveDateRange($preset, $startDate, $endDate);

        $query = $this->buildValidOrderItemsQuery($range['start_date'], $range['end_date']);

        if (is_numeric($dishKeyOrMenuId) && (int) $dishKeyOrMenuId > 0) {
            $query->where('order_menus.menu_id', (int) $dishKeyOrMenuId);
        } elseif (str_starts_with($dishKeyOrMenuId, 'menu_')) {
            $mId = (int) substr($dishKeyOrMenuId, 5);
            $query->where('order_menus.menu_id', $mId);
        } elseif (!empty($filters['dish_name'])) {
            $query->where('order_menus.name', 'LIKE', '%' . trim((string) $filters['dish_name']) . '%');
        }

        $rows = $query
            ->leftJoin('dining_tables', 'orders.dining_table_id', '=', 'dining_tables.id')
            ->select([
                'order_menus.order_menu_id',
                'order_menus.order_id',
                'order_menus.menu_id',
                'order_menus.name as snapshot_name',
                'order_menus.quantity',
                'order_menus.price as sold_unit_price',
                'order_menus.subtotal as item_subtotal',
                'order_menus.comment as item_note',
                'orders.order_date',
                'orders.order_time',
                'orders.round_number',
                'orders.order_source',
                'orders.staff_name',
                'dining_tables.name as table_name',
                'dining_tables.zone_name',
                'bamboo_table_sessions.session_code',
                'bamboo_table_sessions.payment_method',
                'bamboo_table_sessions.closed_at',
                'menus.menu_name_vi',
                'menus.menu_name',
                'menus.menu_price as current_price',
                'menus.image_url',
            ])
            ->orderByDesc('orders.order_date')
            ->orderByDesc('orders.order_time')
            ->orderByDesc('order_menus.order_menu_id')
            ->limit(200)
            ->get();

        $first = $rows->first();
        $dishName = $first
            ? BambooPrintService::cleanVietnameseDishName((string) ($first->menu_name_vi ?: $this->extractCleanVietnameseDishName((string) $first->snapshot_name)))
            : ($filters['dish_name'] ?? 'Món ăn / Đồ uống');

        $seenOm = [];
        $hourlyBuckets = [];
        for ($h = 9; $h <= 23; $h++) {
            $hourlyBuckets[$h] = ['hour' => $h, 'label' => sprintf('%02d:00', $h), 'total_qty' => 0, 'total_revenue' => 0.0];
        }

        $historyList = $rows->filter(function ($r) use (&$seenOm) {
            $omId = (int) ($r->order_menu_id ?? 0);
            if ($omId > 0 && isset($seenOm[$omId])) {
                return false;
            }
            if ($omId > 0) {
                $seenOm[$omId] = true;
            }
            return true;
        })->map(function ($r) use (&$hourlyBuckets) {
            $saleDate = !empty($r->closed_at) ? date('d/m/Y H:i', strtotime((string) $r->closed_at)) : (date('d/m/Y', strtotime((string) $r->order_date)) . ' ' . substr((string) $r->order_time, 0, 5));
            $hourInt = !empty($r->order_time)
                ? (int) substr((string) $r->order_time, 0, 2)
                : (!empty($r->closed_at) ? (int) date('H', strtotime((string) $r->closed_at)) : 12);
            if ($hourInt < 9) {
                $hourInt = 9;
            } elseif ($hourInt > 23) {
                $hourInt = 23;
            }
            $hourlyBuckets[$hourInt]['total_qty'] += (int) $r->quantity;
            $hourlyBuckets[$hourInt]['total_revenue'] += (float) $r->item_subtotal;

            return [
                'order_menu_id' => (int) $r->order_menu_id,
                'order_id' => (int) $r->order_id,
                'session_code' => $r->session_code ?: ('ORD-' . $r->order_id),
                'table_name' => $r->table_name ?: 'Khách lẻ / Mang về',
                'zone_name' => $r->zone_name ?: '',
                'round_number' => (int) ($r->round_number ?? 1),
                'sale_datetime' => $saleDate,
                'sale_date' => !empty($r->closed_at) ? date('Y-m-d', strtotime((string) $r->closed_at)) : $r->order_date,
                'sale_hour' => $hourInt,
                'quantity' => (int) $r->quantity,
                'unit_price' => (float) $r->sold_unit_price,
                'unit_price_formatted' => number_format((float) $r->sold_unit_price, 0, ',', '.') . ' ₫',
                'subtotal' => (float) $r->item_subtotal,
                'subtotal_formatted' => number_format((float) $r->item_subtotal, 0, ',', '.') . ' VNĐ',
                'staff_name' => $r->staff_name ?: 'Thu ngân',
                'note' => $r->item_note ?: '',
            ];
        })->values()->all();

        $byDate = collect($historyList)->groupBy('sale_date')->map(fn ($g, $d) => [
            'date' => $d,
            'date_display' => date('d/m/Y', strtotime((string) $d)),
            'total_qty' => (int) $g->sum('quantity'),
            'total_revenue' => (float) $g->sum('subtotal'),
        ])->sortKeys()->values()->all();

        return [
            'ok' => true,
            'dish_name' => $dishName,
            'period_label' => $range['label'],
            'total_qty' => (int) collect($historyList)->sum('quantity'),
            'total_revenue' => (float) collect($historyList)->sum('subtotal'),
            'total_revenue_formatted' => number_format((float) collect($historyList)->sum('subtotal'), 0, ',', '.') . ' VNĐ',
            'records_count' => count($historyList),
            'by_date' => $byDate,
            'by_hour' => array_values($hourlyBuckets),
            'history' => $historyList,
        ];
    }

    protected function extractCleanVietnameseDishName(string $snapshotName): string
    {
        if (str_contains($snapshotName, ' / ')) {
            $parts = explode(' / ', $snapshotName);
            return trim($parts[0]);
        }
        return trim($snapshotName);
    }
}
