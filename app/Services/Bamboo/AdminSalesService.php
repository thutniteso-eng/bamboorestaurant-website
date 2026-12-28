<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

use App\Http\Controllers\Bamboo\BambooSystemController;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

if (!class_exists(OwnerDashboardService::class) && is_file(__DIR__ . '/OwnerDashboardService.php')) {
    require_once __DIR__ . '/OwnerDashboardService.php';
}
if (!class_exists(BambooPrintService::class) && is_file(__DIR__ . '/BambooPrintService.php')) {
    require_once __DIR__ . '/BambooPrintService.php';
}
if (!class_exists(BambooBestSellingService::class) && is_file(__DIR__ . '/BambooBestSellingService.php')) {
    require_once __DIR__ . '/BambooBestSellingService.php';
}

class AdminSalesService
{
    public function __construct(
        protected BambooPrintService $printService,
        protected BambooBestSellingService $bestSellingService
    ) {}

    public function ensurePaymentCorrectionsTable(): void
    {
        if (!Schema::hasTable('bamboo_payment_corrections')) {
            Schema::create('bamboo_payment_corrections', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('session_id')->index();
                $table->string('from_method', 32);
                $table->string('to_method', 32);
                $table->unsignedBigInteger('admin_user_id')->nullable()->index();
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    /**
     * Resolve exact current period + matching prior period in Asia/Ho_Chi_Minh.
     *
     * @return array<string, mixed>
     */
    public function resolvePeriod(string $preset = 'this_month', ?string $startDate = null, ?string $endDate = null, ?CarbonInterface $now = null): array
    {
        $nowVn = OwnerDashboardService::nowVn($now);
        $today = $nowVn->toDateString();
        $p = strtolower(trim($preset));
        if ($p === 'last_7_days') {
            $p = '7d';
        }

        if ($p === 'today') {
            $start = $nowVn->copy()->startOfDay();
            $end = $nowVn->copy()->endOfDay();
            $pStart = $nowVn->copy()->subDay()->startOfDay();
            $pEnd = $nowVn->copy()->subDay()->endOfDay();
            $shortRange = $start->format('j/n');
            $compareLabel = 'hôm qua (' . $pStart->format('j/n') . ')';
            $chipLabel = 'Hôm nay';
        } elseif ($p === 'yesterday') {
            $y = $nowVn->copy()->subDay();
            $start = $y->copy()->startOfDay();
            $end = $y->copy()->endOfDay();
            $pStart = $y->copy()->subDay()->startOfDay();
            $pEnd = $y->copy()->subDay()->endOfDay();
            $shortRange = $start->format('j/n');
            $compareLabel = $pStart->format('j/n');
            $chipLabel = 'Hôm qua';
        } elseif ($p === '7d') {
            $start = $nowVn->copy()->subDays(6)->startOfDay();
            $end = $nowVn->copy()->endOfDay();
            $pStart = $nowVn->copy()->subDays(13)->startOfDay();
            $pEnd = $nowVn->copy()->subDays(7)->endOfDay();
            $shortRange = $start->format('j/n') . '–' . $end->format('j/n');
            $compareLabel = $pStart->format('j/n') . '–' . $pEnd->format('j/n');
            $chipLabel = '7 ngày';
        } elseif ($p === 'last_month') {
            $lm = $nowVn->copy()->subMonthNoOverflow();
            $pm = $lm->copy()->subMonthNoOverflow();
            $start = $lm->copy()->startOfMonth()->startOfDay();
            $end = $lm->copy()->endOfMonth()->endOfDay();
            $pStart = $pm->copy()->startOfMonth()->startOfDay();
            $pEnd = $pm->copy()->endOfMonth()->endOfDay();
            $shortRange = 'tháng ' . $lm->format('n/Y');
            $compareLabel = 'tháng ' . $pm->format('n/Y');
            $chipLabel = 'Tháng trước';
        } elseif ($p === 'custom' && $startDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $sC = Carbon::parse($startDate, 'Asia/Ho_Chi_Minh')->startOfDay();
            $eC = ($endDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate))
                ? Carbon::parse($endDate, 'Asia/Ho_Chi_Minh')->endOfDay()
                : $sC->copy()->endOfDay();
            if ($eC->lt($sC)) {
                $tmp = $sC->copy()->startOfDay();
                $sC = $eC->copy()->startOfDay();
                $eC = $tmp->endOfDay();
            }
            $days = max(1, (int) $sC->copy()->startOfDay()->diffInDays($eC->copy()->startOfDay()) + 1);
            $pEnd = $sC->copy()->subDay()->endOfDay();
            $pStart = $pEnd->copy()->subDays($days - 1)->startOfDay();
            $start = $sC;
            $end = $eC;
            $shortRange = $days === 1 ? $sC->format('j/n') : ($sC->format('j/n') . '–' . $eC->format('j/n'));
            $compareLabel = $days === 1 ? $pStart->format('j/n') : ($pStart->format('j/n') . '–' . $pEnd->format('j/n'));
            $chipLabel = $days === 1 ? $sC->format('d/m/Y') : ($sC->format('d/m') . ' – ' . $eC->format('d/m'));
        } else {
            $p = 'this_month';
            $start = $nowVn->copy()->startOfMonth()->startOfDay();
            $end = $nowVn->copy()->endOfDay(); // Same-period up to today so 1–17/12 compares against 1–17/11
            $pm = $nowVn->copy()->subMonthNoOverflow();
            $pDay = min($nowVn->day, $pm->daysInMonth);
            $pStart = $pm->copy()->startOfMonth()->startOfDay();
            $pEnd = $pm->copy()->startOfMonth()->day($pDay)->endOfDay();
            $shortRange = $start->format('j') . '–' . $nowVn->format('j/n');
            $compareLabel = $pStart->format('j') . '–' . $pEnd->format('j/n');
            $chipLabel = 'Tháng này';
        }

        return [
            'preset' => $p,
            'chip_label' => $chipLabel,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'start_dt' => $start->format('Y-m-d H:i:s'),
            'end_dt' => $end->format('Y-m-d H:i:s'),
            'prev_start_date' => $pStart->toDateString(),
            'prev_end_date' => $pEnd->toDateString(),
            'prev_start_dt' => $pStart->format('Y-m-d H:i:s'),
            'prev_end_dt' => $pEnd->format('Y-m-d H:i:s'),
            'short_range' => $shortRange,
            'compare_label' => $compareLabel,
            'today_vn' => $today,
            'show_cash_default_note' => $start->toDateString() < '2026-12-17',
        ];
    }

    /**
     * Build Tab 1: Tổng quan ("Bán hàng").
     * Numbers strictly use the same closed-session (`status='closed'`, `is_test=0`, `closed_at` VN)
     * and payment-group / area helpers as OwnerDashboardService.
     *
     * @return array<string, mixed>
     */
    public function getOverview(string $preset = 'this_month', ?string $startDate = null, ?string $endDate = null, ?CarbonInterface $now = null): array
    {
        $period = $this->resolvePeriod($preset, $startDate, $endDate, $now);
        $nowVn = OwnerDashboardService::nowVn($now);

        $rows = DB::table('bamboo_table_sessions as s')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 's.dining_table_id')
            ->where('s.status', 'closed')
            ->where('s.is_test', 0)
            ->where(function ($q) use ($period): void {
                $q->whereBetween('s.closed_at', [$period['start_dt'], $period['end_dt']])
                    ->orWhereBetween('s.closed_at', [$period['prev_start_dt'], $period['prev_end_dt']]);
            })
            ->select([
                's.id',
                's.total_amount',
                's.discount_amount',
                's.guest_count',
                's.payment_method',
                's.closed_at',
                'dt.table_code',
                'dt.zone_code',
                'dt.zone_name',
            ])
            ->get();

        $curSessions = [];
        $prevSessions = [];
        $dailyBuckets = [];
        $isSingleDay = $period['start_date'] === $period['end_date'];
        $hourlyBuckets = [];
        if ($isSingleDay) {
            for ($h = 9; $h <= 23; $h++) {
                $hourlyBuckets[$h] = [
                    'hour' => $h,
                    'label' => (string) $h,
                    'short_label' => sprintf('%02dh', $h),
                    'display_label' => sprintf('%02d:00–%02d:59', $h, $h),
                    'date' => $period['start_date'],
                    'revenue' => 0.0,
                    'bills_count' => 0,
                    'is_highest' => false,
                ];
            }
        }

        $cursor = Carbon::parse($period['start_date'], 'Asia/Ho_Chi_Minh');
        $endDay = Carbon::parse($period['end_date'], 'Asia/Ho_Chi_Minh');
        while ($cursor->lte($endDay)) {
            $dStr = $cursor->toDateString();
            $dailyBuckets[$dStr] = [
                'date' => $dStr,
                'short_label' => $cursor->format('j/n'),
                'display_date' => $cursor->format('d/m/Y'),
                'revenue' => 0.0,
                'bills_count' => 0,
                'cash' => 0.0,
                'card' => 0.0,
                'bank_qr' => 0.0,
                'other' => 0.0,
                'is_highest' => false,
            ];
            $cursor->addDay();
        }

        $areaTotals = [
            'beach' => ['key' => 'beach', 'label' => 'Bãi cát', 'revenue' => 0.0, 'bills_count' => 0],
            'indoor' => ['key' => 'indoor', 'label' => 'Nhà tre', 'revenue' => 0.0, 'bills_count' => 0],
            'walk_in' => ['key' => 'walk_in', 'label' => 'Khách lẻ', 'revenue' => 0.0, 'bills_count' => 0],
            'other' => ['key' => 'other', 'label' => 'Khác', 'revenue' => 0.0, 'bills_count' => 0],
        ];

        foreach ($rows as $r) {
            $cAt = (string) ($r->closed_at ?? '');
            if ($cAt === '') {
                continue;
            }
            $amt = (float) ($r->total_amount ?? 0);
            if ($cAt >= $period['start_dt'] && $cAt <= $period['end_dt']) {
                $curSessions[] = $r;
                $dKey = substr($cAt, 0, 10);
                $pGrp = OwnerDashboardService::normalizePaymentGroup($r->payment_method ?? null);
                if (isset($dailyBuckets[$dKey])) {
                    $dailyBuckets[$dKey]['revenue'] += $amt;
                    $dailyBuckets[$dKey]['bills_count']++;
                    $dailyBuckets[$dKey][$pGrp] += $amt;
                }
                if ($isSingleDay) {
                    $hInt = (int) substr($cAt, 11, 2);
                    if ($hInt < 9) {
                        $hInt = 9;
                    } elseif ($hInt > 23) {
                        $hInt = 23;
                    }
                    $hourlyBuckets[$hInt]['revenue'] += $amt;
                    $hourlyBuckets[$hInt]['bills_count']++;
                }
                $isWalkIn = strtoupper((string) ($r->table_code ?? '')) === 'KHACHLE';
                $aKey = $isWalkIn
                    ? 'walk_in'
                    : OwnerDashboardService::normalizeAreaKey($r->zone_code ?? null, $r->zone_name ?? null);
                $areaTotals[$aKey]['revenue'] += $amt;
                $areaTotals[$aKey]['bills_count']++;
            } elseif ($cAt >= $period['prev_start_dt'] && $cAt <= $period['prev_end_dt']) {
                $prevSessions[] = $r;
            }
        }

        $curMetrics = $this->summarizeMetrics($curSessions);
        $prevMetrics = $this->summarizeMetrics($prevSessions);
        $paymentSummary = OwnerDashboardService::summarizeSessionsByPaymentGroup($curSessions);

        $paid = round($curMetrics['paid'], 0);
        $prevPaid = round($prevMetrics['paid'], 0);
        $billsCount = $curMetrics['bills_count'];
        $avgBill = round($curMetrics['avg_per_bill'], 0);
        $prevAvgBill = round($prevMetrics['avg_per_bill'], 0);

        $expenseTotal = $this->sumExpensesBetween($period['start_date'], $period['end_date']);
        $voidStats = $this->summarizeVoidsBetween($period['start_dt'], $period['end_dt']);

        // Mark highest revenue day
        $maxDayRev = 0.0;
        $highestDay = null;
        foreach ($dailyBuckets as $dStr => $b) {
            if ($b['revenue'] > $maxDayRev) {
                $maxDayRev = $b['revenue'];
                $highestDay = $dStr;
            }
        }
        if ($highestDay !== null && isset($dailyBuckets[$highestDay])) {
            $dailyBuckets[$highestDay]['is_highest'] = true;
        }

        // Mark highest revenue hour when single-day period is selected (09..23)
        $highestHour = null;
        if ($isSingleDay) {
            $maxHourRev = 0.0;
            foreach ($hourlyBuckets as $hInt => $hb) {
                if ($hb['revenue'] > $maxHourRev) {
                    $maxHourRev = $hb['revenue'];
                    $highestHour = $hInt;
                }
            }
            if ($highestHour !== null && isset($hourlyBuckets[$highestHour])) {
                $hourlyBuckets[$highestHour]['is_highest'] = true;
            }
        }

        $paymentMix = [];
        foreach (['cash', 'card', 'bank_qr', 'other'] as $pk) {
            $amt = (float) ($paymentSummary[$pk] ?? 0);
            $cnt = (int) ($paymentSummary[$pk . '_count'] ?? 0);
            if ($pk === 'other' && $amt <= 0 && $cnt === 0) {
                continue;
            }
            $paymentMix[] = [
                'key' => $pk,
                'label' => $pk === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($pk),
                'full_label' => OwnerDashboardService::paymentGroupLabel($pk),
                'amount' => round($amt, 0),
                'count' => $cnt,
                'percent' => $paid > 0 ? (int) round(($amt / $paid) * 100) : 0,
            ];
        }

        $areaMix = [];
        foreach (['beach', 'indoor', 'walk_in', 'other'] as $ak) {
            $amt = (float) $areaTotals[$ak]['revenue'];
            $cnt = (int) $areaTotals[$ak]['bills_count'];
            if (in_array($ak, ['walk_in', 'other'], true) && $amt <= 0 && $cnt === 0) {
                continue;
            }
            $areaMix[] = [
                'key' => $ak,
                'label' => $areaTotals[$ak]['label'],
                'revenue' => round($amt, 0),
                'bills_count' => $cnt,
                'percent' => $paid > 0 ? (int) round(($amt / $paid) * 100) : 0,
            ];
        }

        $zPreview = $this->buildTodayZReportSnapshot($nowVn);

        return [
            'ok' => true,
            'period' => $period,
            'cards' => [
                'paid' => [
                    'value' => $paid,
                    'prev_value' => $prevPaid,
                    'delta_pct' => OwnerDashboardService::calcDeltaPct($paid, $prevPaid),
                    'short_range' => $period['short_range'],
                    'compare_label' => $period['compare_label'],
                ],
                'bills' => [
                    'count' => $billsCount,
                    'avg_per_bill' => $avgBill,
                    'prev_avg_per_bill' => $prevAvgBill,
                    'avg_delta_pct' => OwnerDashboardService::calcDeltaPct($avgBill, $prevAvgBill),
                ],
                'net_cashflow' => [
                    'revenue' => $paid,
                    'expense' => round($expenseTotal, 0),
                    'net' => round($paid - $expenseTotal, 0),
                ],
                'voids' => [
                    'count' => $voidStats['count'],
                    'amount' => round($voidStats['amount'], 0),
                    'mistake_count' => $voidStats['mistake_count'],
                    'mistake_pct' => $voidStats['mistake_pct'],
                ],
            ],
            'is_single_day' => $isSingleDay,
            'daily_bars' => array_values($dailyBuckets),
            'highest_day' => $highestDay !== null ? $dailyBuckets[$highestDay] : null,
            'hourly_bars' => array_values($hourlyBuckets),
            'highest_hour' => $highestHour !== null ? $hourlyBuckets[$highestHour] : null,
            'payment_mix' => $paymentMix,
            'area_mix' => $areaMix,
            'zreport_preview' => $zPreview,
        ];
    }

    /**
     * Build Tab 2: Danh sách hoá đơn.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getBills(array $filters = []): array
    {
        $preset = (string) ($filters['preset'] ?? 'today');
        $startDate = !empty($filters['start_date']) ? (string) $filters['start_date'] : null;
        $endDate = !empty($filters['end_date']) ? (string) $filters['end_date'] : null;
        $search = trim((string) ($filters['q'] ?? ''));
        $paymentFilter = strtolower(trim((string) ($filters['payment'] ?? 'all')));
        $testMode = strtolower(trim((string) ($filters['test_mode'] ?? 'real'))); // 'real' | 'test' | 'all'

        $period = $this->resolvePeriod($preset, $startDate, $endDate);

        $q = DB::table('bamboo_table_sessions as s')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 's.dining_table_id')
            ->where('s.status', 'closed')
            ->whereBetween('s.closed_at', [$period['start_dt'], $period['end_dt']])
            ->select([
                's.id',
                's.session_code',
                's.dining_table_id',
                's.guest_count',
                's.subtotal',
                's.discount_amount',
                's.total_amount',
                's.payment_method',
                's.is_test',
                's.bill_lang',
                's.opened_at',
                's.closed_at',
                'dt.name as table_name',
                'dt.table_code',
                'dt.zone_name',
            ])
            ->orderByDesc('s.closed_at')
            ->orderByDesc('s.id');

        if ($testMode === 'real') {
            $q->where('s.is_test', 0);
        } elseif ($testMode === 'test') {
            $q->where('s.is_test', 1);
        }

        $allRows = $q->get();
        $filtered = [];
        $totalAmount = 0.0;
        $realCount = 0;
        $testCount = 0;

        foreach ($allRows as $row) {
            if ((int) ($row->is_test ?? 0) === 1) {
                $testCount++;
            } else {
                $realCount++;
            }

            $pGroup = OwnerDashboardService::normalizePaymentGroup($row->payment_method ?? null);
            if ($paymentFilter !== '' && $paymentFilter !== 'all' && $pGroup !== $paymentFilter) {
                continue;
            }

            $tableName = (string) ($row->table_name ?: ($row->table_code ?: ('Bàn #' . $row->dining_table_id)));
            $code = (string) ($row->session_code ?? '');
            $amt = (float) ($row->total_amount ?? 0);

            if ($search !== '') {
                $sLower = mb_strtolower($search, 'UTF-8');
                $digitsSearch = preg_replace('/\D+/', '', $search) ?? '';
                $amtStr = (string) ((int) round($amt));
                $hit = str_contains(mb_strtolower($tableName, 'UTF-8'), $sLower)
                    || str_contains(mb_strtolower($code, 'UTF-8'), $sLower)
                    || ($digitsSearch !== '' && str_contains($amtStr, $digitsSearch));
                if (!$hit) {
                    continue;
                }
            }

            $closedTs = !empty($row->closed_at) ? strtotime((string) $row->closed_at) : false;
            $openedTs = !empty($row->opened_at) ? strtotime((string) $row->opened_at) : false;
            $totalAmount += $amt;

            $filtered[] = [
                'id' => (int) $row->id,
                'session_code' => $code,
                'table_name' => $tableName,
                'zone_name' => (string) ($row->zone_name ?? ''),
                'guest_count' => max(1, (int) ($row->guest_count ?? 1)),
                'payment_group' => $pGroup,
                'payment_label' => $pGroup === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($pGroup),
                'payment_method_raw' => (string) ($row->payment_method ?? ''),
                'subtotal' => (float) ($row->subtotal ?? $amt),
                'discount_amount' => (float) ($row->discount_amount ?? 0),
                'total_amount' => round($amt, 0),
                'is_test' => (int) ($row->is_test ?? 0) === 1,
                'bill_lang' => (string) ($row->bill_lang ?: 'vi'),
                'time_display' => $closedTs ? date('H:i', $closedTs) : '--:--',
                'date_display' => $closedTs ? date('d/m', $closedTs) : '',
                'opened_display' => $openedTs ? date('H:i', $openedTs) : '--:--',
                'closed_at' => (string) ($row->closed_at ?? ''),
            ];
        }

        $deletedCount = 0;
        if (Schema::hasTable('bamboo_void_logs')) {
            $deletedCount = (int) DB::table('bamboo_void_logs')
                ->where('item_name', 'like', '[HUỶ BILL]%')
                ->whereBetween('created_at', [$period['start_dt'], $period['end_dt']])
                ->count();
        }

        return [
            'ok' => true,
            'period' => $period,
            'summary' => [
                'count' => count($filtered),
                'total_amount' => round($totalAmount, 0),
                'real_count' => $realCount,
                'test_count' => $testCount,
                'deleted_count' => $deletedCount,
                'active_count' => $this->countActiveBills($period),
            ],
            'bills' => $filtered,
        ];
    }

    /**
     * Get single bill detail sheet payload.
     *
     * @return array<string, mixed>|null
     */
    public function getBillDetail(int $sessionId): ?array
    {
        $session = DB::table('bamboo_table_sessions as s')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 's.dining_table_id')
            ->where('s.id', $sessionId)
            ->select(['s.*', 'dt.name as table_name', 'dt.table_code', 'dt.zone_name'])
            ->first();

        if (!$session) {
            return null;
        }

        $orders = DB::table('orders')->where('table_session_id', $sessionId)->orderBy('order_id')->get();
        $orderIds = $orders->pluck('order_id')->all();

        $items = [];
        if (!empty($orderIds)) {
            $hasCancelled = Schema::hasColumn('order_menus', 'is_cancelled');
            $omQ = DB::table('order_menus')
                ->whereIn('order_id', $orderIds)
                ->orderBy('order_menu_id');
            if ($hasCancelled) {
                $omQ->where(function ($w): void {
                    $w->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
                });
            }
            foreach ($omQ->get() as $om) {
                $qty = max(1, (int) $om->quantity);
                $sub = (float) ($om->subtotal ?? ($qty * (float) $om->price));
                $items[] = [
                    'order_menu_id' => (int) $om->order_menu_id,
                    'menu_id' => (int) ($om->menu_id ?? 0),
                    'name' => BambooPrintService::cleanVietnameseDishName((string) $om->name),
                    'quantity' => $qty,
                    'unit_price' => (float) ($om->price ?? 0),
                    'subtotal' => round($sub, 0),
                    'comment' => (string) ($om->comment ?? ''),
                ];
            }
        }

        $corrections = [];
        if (Schema::hasTable('bamboo_payment_corrections')) {
            $corrRows = DB::table('bamboo_payment_corrections as c')
                ->leftJoin('admin_users as u', 'u.user_id', '=', 'c.admin_user_id')
                ->where('c.session_id', $sessionId)
                ->orderByDesc('c.id')
                ->select(['c.*', 'u.name as admin_name', 'u.username as admin_username'])
                ->get();
            foreach ($corrRows as $cr) {
                $fromGrp = OwnerDashboardService::normalizePaymentGroup($cr->from_method);
                $toGrp = OwnerDashboardService::normalizePaymentGroup($cr->to_method);
                $corrections[] = [
                    'id' => (int) $cr->id,
                    'from_method' => $cr->from_method,
                    'from_label' => $fromGrp === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($fromGrp),
                    'to_method' => $cr->to_method,
                    'to_label' => $toGrp === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($toGrp),
                    'admin_name' => $cr->admin_name ?: ($cr->admin_username ?: 'Quản trị viên'),
                    'reason' => $cr->reason ?: '',
                    'created_at' => (string) $cr->created_at,
                ];
            }
        }

        $printHistory = [];
        if (Schema::hasTable('bamboo_print_jobs') && !empty($orderIds)) {
            $pjRows = DB::table('bamboo_print_jobs')
                ->whereIn('order_id', $orderIds)
                ->orderByDesc('id')
                ->limit(25)
                ->get(['id', 'station', 'job_type', 'paper_width', 'status', 'created_at', 'printed_at']);
            foreach ($pjRows as $pj) {
                $printHistory[] = [
                    'id' => (int) $pj->id,
                    'station' => (string) $pj->station,
                    'job_type' => (string) ($pj->job_type ?? 'station_ticket'),
                    'paper_width' => (string) ($pj->paper_width ?? '80mm'),
                    'status' => (string) $pj->status,
                    'created_at' => (string) $pj->created_at,
                    'printed_at' => (string) ($pj->printed_at ?? ''),
                ];
            }
        }
        if (Schema::hasTable('bamboo_print_jobs')) {
            $receiptJobs = DB::table('bamboo_print_jobs')
                ->where('dining_table_id', $session->dining_table_id)
                ->where('station', 'cashier')
                ->when(!empty($session->opened_at), fn ($q) => $q->where('created_at', '>=', $session->opened_at))
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'station', 'job_type', 'paper_width', 'status', 'created_at', 'printed_at']);
            $existingIds = array_column($printHistory, 'id');
            foreach ($receiptJobs as $pj) {
                if (in_array((int) $pj->id, $existingIds, true)) {
                    continue;
                }
                $printHistory[] = [
                    'id' => (int) $pj->id,
                    'station' => (string) $pj->station,
                    'job_type' => (string) ($pj->job_type ?? 'customer_receipt'),
                    'paper_width' => (string) ($pj->paper_width ?? '80mm'),
                    'status' => (string) $pj->status,
                    'created_at' => (string) $pj->created_at,
                    'printed_at' => (string) ($pj->printed_at ?? ''),
                ];
            }
        }

        $pGroup = OwnerDashboardService::normalizePaymentGroup($session->payment_method ?? null);
        $closedTs = !empty($session->closed_at) ? strtotime((string) $session->closed_at) : false;
        $openedTs = !empty($session->opened_at) ? strtotime((string) $session->opened_at) : false;

        $testEvent = null;
        if (Schema::hasTable('bamboo_bill_events')) {
            $ev = DB::table('bamboo_bill_events')
                ->where('session_id', $sessionId)
                ->whereIn('action', ['marked_test', 'marked_real'])
                ->orderByDesc('id')
                ->first();
            if ($ev) {
                $evCarbon = !empty($ev->created_at) ? Carbon::parse((string) $ev->created_at)->timezone('Asia/Ho_Chi_Minh') : null;
                $evTime = $evCarbon ? $evCarbon->format('H:i') : '--:--';
                $evDate = $evCarbon ? $evCarbon->format('d/m') : '';
                $evName = trim((string) ($ev->performed_by_name ?? ''));
                $testEvent = [
                    'action' => (string) $ev->action,
                    'performed_by_name' => $evName,
                    'time_display' => $evTime,
                    'date_display' => $evDate,
                    'label' => $ev->action === 'marked_test'
                        ? ('Đơn thử · ' . ($evName !== '' ? $evName : 'không rõ ai đánh dấu') . ($evDate !== '' ? " · {$evTime} · {$evDate}" : ''))
                        : ('Đơn thật · ' . ($evName !== '' ? $evName : 'không rõ') . ($evDate !== '' ? " · {$evTime} · {$evDate}" : '')),
                ];
            }
        }
        $testLabel = null;
        if ((int) ($session->is_test ?? 0) === 1) {
            $testLabel = ($testEvent && $testEvent['action'] === 'marked_test')
                ? $testEvent['label']
                : 'Đơn thử · không rõ ai đánh dấu';
        }

        return [
            'ok' => true,
            'bill' => [
                'id' => (int) $session->id,
                'session_code' => (string) $session->session_code,
                'table_name' => (string) ($session->table_name ?: ($session->table_code ?: ('Bàn #' . $session->dining_table_id))),
                'zone_name' => (string) ($session->zone_name ?? ''),
                'guest_count' => max(1, (int) ($session->guest_count ?? 1)),
                'status' => (string) $session->status,
                'is_test' => (int) ($session->is_test ?? 0) === 1,
                'test_event' => $testEvent,
                'test_label' => $testLabel,
                'bill_lang' => strtolower(trim((string) ($session->bill_lang ?: 'vi'))),
                'payment_group' => $pGroup,
                'payment_label' => $pGroup === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($pGroup),
                'payment_method_raw' => (string) ($session->payment_method ?? ''),
                'subtotal' => (float) ($session->subtotal ?? $session->total_amount ?? 0),
                'discount_amount' => (float) ($session->discount_amount ?? 0),
                'total_amount' => (float) ($session->total_amount ?? 0),
                'time_display' => $closedTs ? date('H:i', $closedTs) : '--:--',
                'opened_display' => $openedTs ? date('H:i', $openedTs) : '--:--',
                'date_display' => $closedTs ? date('d/m/Y', $closedTs) : '',
                'items' => $items,
                'payment_corrections' => $corrections,
                'print_history' => $printHistory,
            ],
        ];
    }

    /**
     * Correct payment method on a closed bill & log immutable audit row.
     *
     * @return array<string, mixed>
     */
    public function correctPaymentMethod(int $sessionId, string $toMethod, int $adminUserId, ?string $reason = null): array
    {
        $this->ensurePaymentCorrectionsTable();

        $normalizedTarget = OwnerDashboardService::normalizePaymentGroup($toMethod);
        if (!in_array($normalizedTarget, ['cash', 'card', 'bank_qr'], true)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Phương thức thanh toán không hợp lệ (chọn Tiền mặt, Thẻ hoặc CK / QR).'];
        }

        $session = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
        if (!$session) {
            return ['ok' => false, 'status' => 404, 'message' => 'Không tìm thấy hoá đơn!'];
        }

        $currentGroup = OwnerDashboardService::normalizePaymentGroup($session->payment_method ?? null);
        $fromRaw = (string) ($session->payment_method ?: $currentGroup);

        if ($currentGroup === $normalizedTarget && $session->payment_method === $normalizedTarget) {
            return ['ok' => false, 'status' => 422, 'message' => 'Cách trả đã đúng phương thức này rồi.'];
        }

        $cleanReason = $reason !== null ? trim(mb_substr($reason, 0, 250)) : null;
        if ($cleanReason === '') {
            $cleanReason = null;
        }
        $nowVn = OwnerDashboardService::nowVn()->format('Y-m-d H:i:s');

        $corrId = DB::transaction(function () use ($sessionId, $fromRaw, $normalizedTarget, $adminUserId, $cleanReason, $nowVn): int {
            DB::table('bamboo_table_sessions')->where('id', $sessionId)->update([
                'payment_method' => $normalizedTarget,
                'updated_at' => now(),
            ]);
            if (Schema::hasTable('orders')) {
                DB::table('orders')->where('table_session_id', $sessionId)->update([
                    'payment' => $normalizedTarget,
                ]);
            }

            return (int) DB::table('bamboo_payment_corrections')->insertGetId([
                'session_id' => $sessionId,
                'from_method' => mb_substr($fromRaw, 0, 32),
                'to_method' => $normalizedTarget,
                'admin_user_id' => $adminUserId > 0 ? $adminUserId : null,
                'reason' => $cleanReason,
                'created_at' => $nowVn,
            ]);
        });

        $label = $normalizedTarget === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($normalizedTarget);

        return [
            'ok' => true,
            'correction_id' => $corrId,
            'session_id' => $sessionId,
            'from_method' => $fromRaw,
            'to_method' => $normalizedTarget,
            'to_label' => $label,
            'message' => "Đã sửa cách trả #{$session->session_code} sang {$label} và lưu nhật ký kiểm toán.",
        ];
    }

    /**
     * Queue 80mm receipt reprint via relay in chosen guest language (no token in URL).
     *
     * @return array<string, mixed>
     */
    public function reprintBill(int $sessionId, string $lang = 'vi', string $paperWidth = '80mm'): array
    {
        $session = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
        if (!$session) {
            return ['ok' => false, 'status' => 404, 'message' => 'Không tìm thấy hoá đơn!'];
        }
        $validLangs = ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'];
        $langClean = in_array(strtolower(trim($lang)), $validLangs, true) ? strtolower(trim($lang)) : 'vi';
        $paper = $paperWidth === '58mm' ? '58mm' : '80mm';

        $jobId = $this->printService->queueCustomerReceiptJob($sessionId, $paper, $langClean);

        return [
            'ok' => true,
            'job_id' => $jobId,
            'lang' => $langClean,
            'paper_width' => $paper,
            'preview_url' => BambooPrintService::buildSignedPrintUrl('receipt', $sessionId, ['lang' => $langClean, 'paper' => $paper]),
            'message' => $jobId
                ? "Đã gửi lệnh in lại hoá đơn ({$langClean}, {$paper}) tới máy in (#{$jobId})."
                : "Đã tạo bản xem in lại hoá đơn ({$langClean}, {$paper}).",
        ];
    }

    /**
     * Toggle is_test flag on a closed bill & linked orders.
     *
     * @return array<string, mixed>
     */
    public function toggleTestBill(int $sessionId, ?bool $targetIsTest = null, ?object $adminUser = null): array
    {
        $session = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
        if (!$session) {
            return ['ok' => false, 'status' => 404, 'message' => 'Không tìm thấy hoá đơn!'];
        }

        $prev = (int) ($session->is_test ?? 0);
        $next = $targetIsTest !== null ? ($targetIsTest ? 1 : 0) : ($prev === 1 ? 0 : 1);

        DB::transaction(function () use ($sessionId, $prev, $next, $adminUser): void {
            DB::table('bamboo_table_sessions')->where('id', $sessionId)->update([
                'is_test' => $next,
                'updated_at' => now(),
            ]);
            if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'is_test')) {
                DB::table('orders')->where('table_session_id', $sessionId)->update([
                    'is_test' => $next,
                ]);
            }
            if ($next !== $prev) {
                $this->recordBillTestEvent($sessionId, $next === 1, $adminUser);
            }
        });

        return [
            'ok' => true,
            'session_id' => $sessionId,
            'is_test' => $next === 1,
            'message' => $next === 1
                ? "Đã đánh dấu #{$session->session_code} là đơn thử (loại khỏi doanh thu thật)."
                : "Đã chuyển #{$session->session_code} về đơn doanh thu thật.",
        ];
    }

    public function recordBillTestEvent(int $sessionId, bool $isTest, ?object $staffUser = null): void
    {
        if (!Schema::hasTable('bamboo_bill_events')) {
            return;
        }
        $name = trim((string) ($staffUser->staff_name ?? ($staffUser->name ?? ($staffUser->username ?? 'Admin'))));
        if ($name === '') {
            $name = 'Admin';
        }
        $userId = isset($staffUser->user_id) ? (int) $staffUser->user_id : (isset($staffUser->id) ? (int) $staffUser->id : null);
        DB::table('bamboo_bill_events')->insert([
            'session_id' => $sessionId,
            'action' => $isTest ? 'marked_test' : 'marked_real',
            'performed_by_name' => mb_substr($name, 0, 120, 'UTF-8'),
            'performed_by_user_id' => $userId,
            'created_at' => now(),
        ]);
    }

    /**
     * Void / cancel a closed bill (Owner only, reason required, uses void log path).
     *
     * @return array<string, mixed>
     */
    public function voidClosedBill(int $sessionId, string $reason, object $adminUser): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            return ['ok' => false, 'status' => 422, 'message' => 'Vui lòng nhập lý do huỷ bill.'];
        }

        $session = DB::table('bamboo_table_sessions as s')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 's.dining_table_id')
            ->where('s.id', $sessionId)
            ->select(['s.*', 'dt.name as table_name'])
            ->first();

        if (!$session) {
            return ['ok' => false, 'status' => 404, 'message' => 'Không tìm thấy hoá đơn!'];
        }
        if ((string) $session->status === 'cancelled') {
            return ['ok' => false, 'status' => 422, 'message' => 'Hoá đơn này đã bị huỷ trước đó.'];
        }
        if ((string) $session->status !== 'closed') {
            return ['ok' => false, 'status' => 422, 'message' => 'Bàn đang mở, hãy dùng Huỷ bàn trên POS'];
        }

        $staffName = (string) ($adminUser->name ?? $adminUser->username ?? 'Chủ quán');
        $tableName = (string) ($session->table_name ?: ('Bàn #' . $session->dining_table_id));

        DB::transaction(function () use ($sessionId, $session, $cleanReason, $staffName, $tableName): void {
            DB::table('bamboo_table_sessions')->where('id', $sessionId)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

            $orderIds = DB::table('orders')->where('table_session_id', $sessionId)->pluck('order_id');
            if ($orderIds->isNotEmpty()) {
                DB::table('orders')->whereIn('order_id', $orderIds)->update(['status_id' => 7]);
                $omUpdate = ['is_cancelled' => 1];
                if (Schema::hasColumn('order_menus', 'cancel_reason')) {
                    $omUpdate['cancel_reason'] = $cleanReason;
                    $omUpdate['cancelled_at'] = now();
                    $omUpdate['cancelled_by'] = $staffName;
                }
                DB::table('order_menus')
                    ->whereIn('order_id', $orderIds)
                    ->where(function ($q): void {
                        $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
                    })
                    ->update($omUpdate);
            }

            if (Schema::hasTable('bamboo_void_logs')) {
                DB::table('bamboo_void_logs')->insert([
                    'table_session_id' => $sessionId,
                    'dining_table_id' => $session->dining_table_id,
                    'table_name' => $tableName,
                    'item_name' => '[HUỶ BILL] ' . $tableName . ' · #' . $session->session_code,
                    'qty_cancelled' => 1,
                    'unit_price' => (float) ($session->total_amount ?? 0),
                    'amount_cancelled' => (float) ($session->total_amount ?? 0),
                    'printer_station' => 'cashier',
                    'cancel_reason' => $cleanReason,
                    'cancelled_by' => $staffName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return [
            'ok' => true,
            'session_id' => $sessionId,
            'message' => "Đã huỷ hoá đơn #{$session->session_code} ({$tableName}) và ghi nhật ký kiểm toán.",
        ];
    }

    /**
     * Build live today Z-Report snapshot (shared by Overview "Chốt ca hôm nay" sheet & print job).
     *
     * @return array<string, mixed>
     */
    public function buildTodayZReportSnapshot(?CarbonInterface $now = null): array
    {
        $nowVn = OwnerDashboardService::nowVn($now);
        $todayStart = $nowVn->toDateString() . ' 00:00:00';
        $todayEnd = $nowVn->toDateString() . ' 23:59:59';

        $closedToday = DB::table('bamboo_table_sessions')
            ->where('status', 'closed')
            ->whereBetween('closed_at', [$todayStart, $todayEnd])
            ->get();

        $realClosed = $closedToday->where('is_test', 0);
        $testClosed = $closedToday->where('is_test', 1);
        $paySummary = OwnerDashboardService::summarizeSessionsByPaymentGroup($realClosed);

        $openTables = DB::table('bamboo_table_sessions')
            ->whereIn('status', ['open', 'billing'])
            ->where('is_test', 0)
            ->get(['id', 'total_amount']);

        $voids = $this->summarizeVoidsBetween($todayStart, $todayEnd);

        $recentZ = Schema::hasTable('bamboo_zreports')
            ? DB::table('bamboo_zreports')->orderByDesc('id')->limit(5)->get()->map(fn ($r) => [
                'id' => (int) $r->id,
                'report_date' => (string) $r->report_date,
                'real_revenue' => (float) $r->real_revenue,
                'real_bills_count' => (int) $r->real_bills_count,
                'created_at' => (string) ($r->created_at ?? ''),
            ])->all()
            : [];

        return [
            'report_date' => $nowVn->format('d/m/Y'),
            'report_date_iso' => $nowVn->toDateString(),
            'report_time' => $nowVn->format('H:i'),
            'real_revenue' => round($paySummary['total'], 0),
            'test_revenue' => round((float) $testClosed->sum('total_amount'), 0),
            'real_bills_count' => $realClosed->count(),
            'test_bills_count' => $testClosed->count(),
            'cash_revenue' => round($paySummary['cash'], 0),
            'card_revenue' => round($paySummary['card'], 0),
            'bank_revenue' => round($paySummary['bank_qr'], 0),
            'other_revenue' => round($paySummary['other'], 0),
            'discount_total' => round((float) $realClosed->sum('discount_amount'), 0),
            'voids_count' => $voids['count'],
            'voids_amount' => round($voids['amount'], 0),
            'open_tables_count' => $openTables->count(),
            'open_tables_amount' => round((float) $openTables->sum('total_amount'), 0),
            'recent_zreports' => $recentZ,
        ];
    }

    /**
     * Execute "Chốt ca hôm nay": save bamboo_zreports row + queue 80mm thermal job via relay (no Telegram).
     *
     * @return array<string, mixed>
     */
    public function closeZReportToday(BambooSystemController $systemController, ?object $adminUser = null): array
    {
        $nowVn = OwnerDashboardService::nowVn();
        $snap = $this->buildTodayZReportSnapshot($nowVn);
        $baseData = $systemController->buildZReportData();
        $closedBy = (string) ($adminUser->name ?? $adminUser->username ?? 'Chủ quán');

        $payload = array_merge($baseData, [
            'is_zreport' => true,
            'is_receipt' => false,
            'voids_count' => $snap['voids_count'],
            'voids_amount' => $snap['voids_amount'],
            'open_tables_count' => $snap['open_tables_count'],
            'open_tables_amount' => $snap['open_tables_amount'],
            'other_revenue' => $snap['other_revenue'],
            'closed_by' => $closedBy,
        ]);

        $zreportId = null;
        if (Schema::hasTable('bamboo_zreports')) {
            $zreportId = (int) DB::table('bamboo_zreports')->insertGetId([
                'report_date' => $snap['report_date_iso'],
                'real_revenue' => $snap['real_revenue'],
                'test_revenue' => $snap['test_revenue'],
                'real_bills_count' => $snap['real_bills_count'],
                'test_bills_count' => $snap['test_bills_count'],
                'cash_amount' => $snap['cash_revenue'],
                'bank_amount' => $snap['bank_revenue'],
                'card_amount' => $snap['card_revenue'],
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'sent_to_telegram' => 0,
                'sent_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $cashierPrinter = $this->printService->getStationPrinter('cashier');
        $jobId = $this->printService->createPrintJob(
            orderId: null,
            diningTableId: null,
            station: 'cashier',
            paperWidth: '80mm',
            payload: $payload,
            connectionType: 'relay',
            printerTarget: $cashierPrinter->ip_address ?? null,
            printerId: $cashierPrinter ? (int) $cashierPrinter->id : null,
            printerName: $cashierPrinter->name ?? 'Thu ngân (80mm)',
            copies: 1,
            jobType: 'z_report'
        );

        return [
            'ok' => true,
            'zreport_id' => $zreportId,
            'print_job_id' => $jobId,
            'snapshot' => $snap,
            'message' => "Đã lưu chốt ca hôm nay (#{$zreportId}) và gửi phiếu Z-Report 80mm tới máy in (#{$jobId}).",
        ];
    }

    /**
     * @param  array<int, object>  $sessions
     * @return array{paid: float, bills_count: int, guests: int, avg_per_bill: float}
     */
    protected function summarizeMetrics(array $sessions): array
    {
        $paid = 0.0;
        $tablePaid = 0.0;
        $guests = 0;
        $cnt = 0;
        foreach ($sessions as $s) {
            $amt = (float) ($s->total_amount ?? 0);
            $paid += $amt;
            if (strtoupper((string) ($s->table_code ?? '')) === 'KHACHLE') {
                continue;
            }
            $tablePaid += $amt;
            $guests += max(0, (int) ($s->guest_count ?? 0));
            $cnt++;
        }

        return [
            'paid' => $paid,
            'bills_count' => $cnt,
            'guests' => $guests,
            'avg_per_bill' => $cnt > 0 ? $tablePaid / $cnt : 0.0,
        ];
    }

    protected function sumExpensesBetween(string $startDate, string $endDate): float
    {
        if (!Schema::hasTable('bamboo_expenses')) {
            return 0.0;
        }
        try {
            return (float) DB::table('bamboo_expenses')
                ->where('is_deleted', 0)
                ->whereBetween('expense_date', [$startDate, $endDate])
                ->sum('total_amount');
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    /**
     * @return array{count: int, amount: float, mistake_count: int, mistake_pct: int}
     */
    protected function summarizeVoidsBetween(string $startDt, string $endDt): array
    {
        if (!Schema::hasTable('bamboo_void_logs')) {
            return ['count' => 0, 'amount' => 0.0, 'mistake_count' => 0, 'mistake_pct' => 0];
        }
        try {
            $rows = DB::table('bamboo_void_logs as v')
                ->leftJoin('bamboo_table_sessions as s', 's.id', '=', 'v.table_session_id')
                ->whereBetween('v.created_at', [$startDt, $endDt])
                ->where(function ($q): void {
                    $q->where('s.is_test', 0)->orWhereNull('s.is_test');
                })
                ->get(['v.amount_cancelled', 'v.cancel_reason']);

            $cnt = $rows->count();
            $amt = 0.0;
            $mistake = 0;
            foreach ($rows as $r) {
                $amt += (float) ($r->amount_cancelled ?? 0);
                $reason = mb_strtolower((string) ($r->cancel_reason ?? ''), 'UTF-8');
                if (str_contains($reason, 'nhầm') || str_contains($reason, 'sai bàn')) {
                    $mistake++;
                }
            }

            return [
                'count' => $cnt,
                'amount' => $amt,
                'mistake_count' => $mistake,
                'mistake_pct' => $cnt > 0 ? (int) round(($mistake / $cnt) * 100) : 0,
            ];
        } catch (\Throwable $e) {
            return ['count' => 0, 'amount' => 0.0, 'mistake_count' => 0, 'mistake_pct' => 0];
        }
    }

    public function buildExcelHtml(array $overview, array $bills): string
    {
        $period = $overview['period'] ?? [];
        $cards = $overview['cards'] ?? [];
        $paid = number_format((float) ($cards['paid']['value'] ?? 0), 0, ',', '.');
        $exp = number_format((float) ($cards['net_cashflow']['expense'] ?? 0), 0, ',', '.');
        $net = number_format((float) ($cards['net_cashflow']['net'] ?? 0), 0, ',', '.');

        $rowsHtml = '';
        foreach ($bills['bills'] ?? [] as $b) {
            $rowsHtml .= '<tr>'
                . '<td>' . htmlspecialchars((string) $b['session_code']) . '</td>'
                . '<td>' . htmlspecialchars((string) $b['date_display'] . ' ' . $b['time_display']) . '</td>'
                . '<td>' . htmlspecialchars((string) $b['table_name']) . '</td>'
                . '<td style="text-align:center;">' . (int) $b['guest_count'] . '</td>'
                . '<td>' . htmlspecialchars((string) $b['payment_label']) . '</td>'
                . '<td style="text-align:right;">' . number_format((float) $b['discount_amount'], 0, ',', '.') . '</td>'
                . '<td style="text-align:right;font-weight:bold;">' . number_format((float) $b['total_amount'], 0, ',', '.') . '</td>'
                . '</tr>';
        }

        return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">'
            . '<head><meta charset="utf-8"></head><body>'
            . '<h2>BAMBOO RESTAURANT — BÁO CÁO BÁN HÀNG (' . htmlspecialchars((string) ($period['short_range'] ?? '')) . ')</h2>'
            . '<p>Đã thu: <b>' . $paid . ' đ</b> | Số bàn thanh toán: <b>' . (int) ($cards['bills']['count'] ?? 0) . '</b> | Chi đã nhập: <b>' . $exp . ' đ</b> | Thu - Chi: <b>' . $net . ' đ</b></p>'
            . '<table border="1" cellspacing="0" cellpadding="6">'
            . '<thead><tr style="background:#0F2A1D;color:#fff;"><th>Mã bill</th><th>Thời gian</th><th>Bàn</th><th>Khách</th><th>Cách trả</th><th>Giảm giá</th><th>Thực thu (đ)</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '</table></body></html>';
    }

    private const VOIDS_PER_PAGE = 100;

    /**
     * Normalize staff name from bamboo_void_logs.cancelled_by into person filter bucket.
     *
     * @return array{key: string, label: string, is_generic: bool}
     */
    public static function normalizeVoidPerson(?string $raw): array
    {
        $clean = trim((string) $raw);
        $lower = mb_strtolower($clean, 'UTF-8');
        $genericValues = [
            '',
            '-',
            'nhân viên phục vụ',
            'nhân viên',
            'nhân viên pos',
            'bamboo restaurant',
            'staff',
            'pos',
            'hệ thống',
            'system',
            'admin',
            'unknown',
            'không rõ',
        ];
        if ($clean === '' || in_array($lower, $genericValues, true)) {
            return ['key' => '__generic__', 'label' => 'Tên chung', 'is_generic' => true];
        }

        return ['key' => $lower, 'label' => $clean, 'is_generic' => false];
    }

    /**
     * Classify cancel_reason into one of the 7 standard reason groups.
     *
     * @return array{key: string, label: string, display: string}
     */
    public static function classifyVoidReason(?string $raw): array
    {
        $clean = trim((string) $raw);
        $lower = mb_strtolower($clean, 'UTF-8');

        // First match wins, so the order below matters.
        if (in_array($lower, ['', '-', 'nhân viên huỷ', 'nhân viên hủy', 'không ghi', 'không ghi lý do', 'không có lý do'], true)) {
            return ['key' => 'khong_ghi', 'label' => 'Không ghi lý do', 'display' => 'Không ghi lý do'];
        }
        $has = fn (string ...$needles): bool => collect($needles)->contains(fn (string $n): bool => str_contains($lower, $n));
        if (str_starts_with($lower, 'giảm số lượng') || str_starts_with($lower, 'xoá món') || str_starts_with($lower, 'xóa món')) {
            return ['key' => 'giam_so_luong', 'label' => 'Giảm số lượng', 'display' => $clean];
        }
        if ($has('nhầm', 'sai bàn', 'trùng phiên', 'tính sai')) {
            return ['key' => 'bam_nham', 'label' => 'Bấm nhầm', 'display' => $clean];
        }
        if ($has('hết món', 'hết hàng') || ($has('hết') && $has('nguyên liệu'))) {
            return ['key' => 'het_mon', 'label' => 'Hết món', 'display' => $clean];
        }
        if ($has('đổi ý')) {
            return ['key' => 'khach_doi_y', 'label' => 'Khách đổi ý', 'display' => $clean];
        }
        if ($has('bỏ về', 'khách về', 'rời đi')) {
            return ['key' => 'khach_ve', 'label' => 'Khách về', 'display' => $clean];
        }

        return ['key' => 'ly_do_khac', 'label' => 'Lý do khác', 'display' => $clean];
    }

    /**
     * Query cancelled items & cancelled tables/bills for the "Đã huỷ" tab.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getVoids(array $filters = [], ?CarbonInterface $now = null): array
    {
        $preset = (string) ($filters['preset'] ?? '7d');
        $startDate = !empty($filters['start_date']) ? (string) $filters['start_date'] : null;
        $endDate = !empty($filters['end_date']) ? (string) $filters['end_date'] : null;
        $type = ($filters['type'] ?? 'item') === 'table' ? 'table' : 'item';
        $personFilter = trim((string) ($filters['person'] ?? 'all'));
        if ($personFilter === '') {
            $personFilter = 'all';
        }
        $reasonFilter = trim((string) ($filters['reason'] ?? 'all'));
        if ($reasonFilter === '') {
            $reasonFilter = 'all';
        }

        $period = $this->resolvePeriod($preset, $startDate, $endDate, $now);
        $nowVn = OwnerDashboardService::nowVn($now);
        $todayIso = $nowVn->toDateString();
        $yesterdayIso = $nowVn->copy()->subDay()->toDateString();

        $emptyResult = [
            'period' => $period,
            'type' => $type,
            'page' => 1,
            'has_more' => false,
            'counts' => ['items' => 0, 'tables' => 0],
            'summary' => [
                'count' => 0,
                'amount' => 0.0,
                'all_count' => 0,
                'all_amount' => 0.0,
                'has_pre_cutoff' => $period['start_date'] < '2026-12-26',
            ],
            'by_person' => [],
            'by_reason' => [],
            'rows' => [],
        ];

        if (!Schema::hasTable('bamboo_void_logs')) {
            return $emptyResult;
        }

        $rawRows = DB::table('bamboo_void_logs as v')
            ->leftJoin('bamboo_table_sessions as s', 's.id', '=', 'v.table_session_id')
            ->whereBetween('v.created_at', [$period['start_dt'], $period['end_dt']])
            ->where(function ($q): void {
                $q->where('s.is_test', 0)->orWhereNull('s.is_test');
            })
            ->orderByDesc('v.created_at')
            ->orderByDesc('v.id')
            ->get([
                'v.id',
                'v.order_id',
                'v.table_session_id',
                'v.dining_table_id',
                'v.table_name',
                'v.menu_id',
                'v.item_name',
                'v.qty_cancelled',
                'v.unit_price',
                'v.amount_cancelled',
                'v.printer_station',
                'v.cancel_reason',
                'v.cancelled_by',
                'v.created_at',
                's.session_code',
            ]);

        $tableVoids = $rawRows->filter(fn ($r): bool => self::isTableVoid((string) ($r->item_name ?? '')));
        $itemsBySession = $this->cancelledItemsBySession($tableVoids->pluck('table_session_id')->filter()->all());

        $weekdayNames = [
            0 => 'Chủ Nhật',
            1 => 'Thứ Hai',
            2 => 'Thứ Ba',
            3 => 'Thứ Tư',
            4 => 'Thứ Năm',
            5 => 'Thứ Sáu',
            6 => 'Thứ Bảy',
        ];

        $itemRows = [];
        $tableRows = [];
        $allAmount = 0.0;

        foreach ($rawRows as $r) {
            $itemName = trim((string) ($r->item_name ?? ''));
            $isClosedBill = str_starts_with($itemName, '[HUỶ BILL]');
            $rowType = self::isTableVoid($itemName) ? 'table' : 'item';

            $person = self::normalizeVoidPerson($r->cancelled_by ?? null);
            $reason = self::classifyVoidReason($r->cancel_reason ?? null);
            $amount = (float) ($r->amount_cancelled ?? 0);
            $allAmount += $amount;

            $createdAtStr = (string) ($r->created_at ?? '');
            try {
                $dt = Carbon::parse($createdAtStr, 'Asia/Ho_Chi_Minh');
            } catch (\Throwable $e) {
                $dt = $nowVn->copy();
            }
            $dateIso = $dt->toDateString();
            if ($dateIso === $todayIso) {
                $dayHeading = 'Hôm nay · ' . $dt->format('d/m');
            } elseif ($dateIso === $yesterdayIso) {
                $dayHeading = 'Hôm qua · ' . $dt->format('d/m');
            } else {
                $dayHeading = ($weekdayNames[(int) $dt->dayOfWeek] ?? $dt->format('d/m')) . ' · ' . $dt->format('d/m');
            }

            $rawTableName = trim((string) ($r->table_name ?? ''));
            $displayTable = $rawTableName !== ''
                ? (str_starts_with(mb_strtolower($rawTableName, 'UTF-8'), 'bàn ') || mb_strtolower($rawTableName, 'UTF-8') === 'khách lẻ' ? $rawTableName : 'Bàn ' . $rawTableName)
                : '—';

            $sessId = $r->table_session_id ? (int) $r->table_session_id : null;
            $dishesCount = $rowType === 'table' && $sessId
                ? count($this->itemsCancelledWithTable($r, $itemsBySession[$sessId] ?? []))
                : 0;

            $entry = [
                'id' => (int) $r->id,
                'type' => $rowType,
                'is_closed_bill' => $isClosedBill,
                'table_session_id' => $sessId,
                'session_code' => (string) ($r->session_code ?? ''),
                'table_name' => $displayTable,
                'item_name' => $itemName,
                'qty_cancelled' => (int) ($r->qty_cancelled ?? 1),
                'amount_cancelled' => round($amount, 0),
                'dishes_count' => $dishesCount,
                'person_key' => $person['key'],
                'person_label' => $person['label'],
                'person_is_generic' => $person['is_generic'],
                'reason_key' => $reason['key'],
                'reason_label' => $reason['label'],
                'reason_display' => $reason['display'],
                'time_display' => $dt->format('H:i'),
                'date_short' => $dt->format('d/m'),
                'date_iso' => $dateIso,
                'day_heading' => $dayHeading,
            ];

            if ($rowType === 'table') {
                $tableRows[] = $entry;
            } else {
                $itemRows[] = $entry;
            }
        }

        $activeRows = $type === 'table' ? $tableRows : $itemRows;

        $personAgg = [];
        $reasonAgg = [];
        foreach ($activeRows as $row) {
            $pk = $row['person_key'];
            if (!isset($personAgg[$pk])) {
                $personAgg[$pk] = [
                    'key' => $pk,
                    'label' => $row['person_label'],
                    'is_generic' => $row['person_is_generic'],
                    'count' => 0,
                    'amount' => 0.0,
                ];
            }
            $personAgg[$pk]['count']++;
            $personAgg[$pk]['amount'] += $row['amount_cancelled'];

            $rk = $row['reason_key'];
            if (!isset($reasonAgg[$rk])) {
                $reasonAgg[$rk] = [
                    'key' => $rk,
                    'label' => $row['reason_label'],
                    'count' => 0,
                    'amount' => 0.0,
                ];
            }
            $reasonAgg[$rk]['count']++;
            $reasonAgg[$rk]['amount'] += $row['amount_cancelled'];
        }

        $byPerson = array_values($personAgg);
        usort($byPerson, function (array $a, array $b): int {
            if ($a['is_generic'] !== $b['is_generic']) {
                return $a['is_generic'] ? 1 : -1;
            }
            if ($b['count'] !== $a['count']) {
                return $b['count'] <=> $a['count'];
            }
            return $b['amount'] <=> $a['amount'];
        });

        $byReason = array_values($reasonAgg);
        usort($byReason, function (array $a, array $b): int {
            if ($b['count'] !== $a['count']) {
                return $b['count'] <=> $a['count'];
            }
            return $b['amount'] <=> $a['amount'];
        });

        $filteredRows = array_values(array_filter($activeRows, function (array $row) use ($personFilter, $reasonFilter): bool {
            if ($personFilter !== 'all') {
                $pfLower = mb_strtolower($personFilter, 'UTF-8');
                if ($row['person_key'] !== $personFilter && $row['person_key'] !== $pfLower && mb_strtolower($row['person_label'], 'UTF-8') !== $pfLower) {
                    return false;
                }
            }
            if ($reasonFilter !== 'all') {
                $rfLower = mb_strtolower($reasonFilter, 'UTF-8');
                if ($row['reason_key'] !== $reasonFilter && mb_strtolower($row['reason_label'], 'UTF-8') !== $rfLower) {
                    return false;
                }
            }
            return true;
        }));

        $filteredAmount = 0.0;
        foreach ($filteredRows as $fr) {
            $filteredAmount += $fr['amount_cancelled'];
        }

        // Totals above cover the whole period; only the list is paged. Excel asks for every row.
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageRows = !empty($filters['all_rows'])
            ? $filteredRows
            : array_slice($filteredRows, ($page - 1) * self::VOIDS_PER_PAGE, self::VOIDS_PER_PAGE);

        return [
            'period' => $period,
            'type' => $type,
            'page' => $page,
            'has_more' => empty($filters['all_rows']) && count($filteredRows) > $page * self::VOIDS_PER_PAGE,
            'counts' => [
                'items' => count($itemRows),
                'tables' => count($tableRows),
            ],
            'summary' => [
                'count' => count($filteredRows),
                'amount' => round($filteredAmount, 0),
                'all_count' => $rawRows->count(),
                'all_amount' => round($allAmount, 0),
                'has_pre_cutoff' => $period['start_date'] < '2026-12-26',
            ],
            'by_person' => $byPerson,
            'by_reason' => $byReason,
            'rows' => $pageRows,
        ];
    }

    private static function isTableVoid(string $itemName): bool
    {
        return str_starts_with($itemName, '[TOÀN BỘ BÀN]') || str_starts_with($itemName, '[HUỶ BILL]');
    }

    /**
     * @param  array<int, int|string>  $sessionIds
     * @return array<int, array<int, object>>
     */
    private function cancelledItemsBySession(array $sessionIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $sessionIds))));
        $bySession = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = DB::table('order_menus as om')
                ->join('orders as o', 'o.order_id', '=', 'om.order_id')
                ->whereIn('o.table_session_id', $chunk)
                ->where('om.is_cancelled', 1)
                ->orderBy('om.order_menu_id')
                ->get(['o.table_session_id', 'om.name', 'om.quantity', 'om.price', 'om.cancelled_by', 'om.cancel_reason', 'om.cancelled_at']);
            foreach ($rows as $row) {
                $bySession[(int) $row->table_session_id][] = $row;
            }
        }

        return $bySession;
    }

    /**
     * Items cancelled together with the table: same person, same reason, within 5 seconds of the log row.
     * Items cancelled one by one earlier have their own log rows and are not counted again.
     *
     * @param  array<int, object>  $items
     * @return array<int, object>
     */
    private function itemsCancelledWithTable(object $void, array $items): array
    {
        $loggedAt = strtotime((string) ($void->created_at ?? ''));

        return array_values(array_filter($items, fn (object $it): bool => (string) $it->cancelled_by === (string) $void->cancelled_by
            && (string) $it->cancel_reason === (string) $void->cancel_reason
            && $loggedAt !== false
            && abs($loggedAt - (int) strtotime((string) $it->cancelled_at)) <= 5));
    }

    /**
     * Get detail of a cancelled table/bill row for the bottom sheet.
     *
     * @return array<string, mixed>
     */
    public function getVoidDetail(int $voidId): array
    {
        if (!Schema::hasTable('bamboo_void_logs')) {
            return ['ok' => false, 'message' => 'Không tìm thấy bản ghi huỷ!'];
        }

        $row = DB::table('bamboo_void_logs as v')
            ->leftJoin('bamboo_table_sessions as s', 's.id', '=', 'v.table_session_id')
            ->where('v.id', $voidId)
            ->first([
                'v.*',
                's.session_code',
                's.opened_at as session_opened_at',
                's.closed_at as session_closed_at',
                's.payment_method as session_payment_method',
                's.guest_count as session_guest_count',
            ]);

        if (!$row) {
            return ['ok' => false, 'message' => 'Không tìm thấy bản ghi huỷ!'];
        }

        $person = self::normalizeVoidPerson($row->cancelled_by ?? null);
        $reason = self::classifyVoidReason($row->cancel_reason ?? null);
        $rawTableName = trim((string) ($row->table_name ?? ''));
        $displayTable = $rawTableName !== ''
            ? (str_starts_with(mb_strtolower($rawTableName, 'UTF-8'), 'bàn ') ? $rawTableName : 'Bàn ' . $rawTableName)
            : '—';

        try {
            $cancelledDt = Carbon::parse((string) $row->created_at, 'Asia/Ho_Chi_Minh');
            $cancelledDisplay = $cancelledDt->format('H:i · d/m');
        } catch (\Throwable $e) {
            $cancelledDisplay = '';
        }

        $openedDisplay = null;
        if (!empty($row->session_opened_at)) {
            try {
                $openedDt = Carbon::parse((string) $row->session_opened_at, 'Asia/Ho_Chi_Minh');
                $guests = (int) ($row->session_guest_count ?? 0);
                $openedDisplay = $openedDt->format('H:i') . ($guests > 0 ? ' · ' . $guests . ' khách' : '');
            } catch (\Throwable $e) {
                $openedDisplay = null;
            }
        }

        $items = [];
        $itemsTotal = 0.0;
        $sessId = (int) ($row->table_session_id ?? 0);
        foreach ($this->itemsCancelledWithTable($row, $this->cancelledItemsBySession([$sessId])[$sessId] ?? []) as $mr) {
            $qty = (int) ($mr->quantity ?? 1);
            $sub = (float) ($mr->price ?? 0) * $qty; // subtotal is set to 0 when a table is cancelled
            $itemsTotal += $sub;
            $items[] = ['name' => (string) ($mr->name ?? ''), 'quantity' => $qty, 'subtotal' => round($sub, 0)];
        }
        $amount = round((float) ($row->amount_cancelled ?? 0), 0);
        $discount = $items !== [] ? max(0, round($itemsTotal, 0) - $amount) : 0;

        $itemName = (string) ($row->item_name ?? '');

        $paidDisplay = '';
        if (!empty($row->session_closed_at)) {
            try {
                $paidDisplay = Carbon::parse((string) $row->session_closed_at, 'Asia/Ho_Chi_Minh')->format('H:i · d/m');
            } catch (\Throwable $e) {
                $paidDisplay = '';
            }
        }
        $payGroup = OwnerDashboardService::normalizePaymentGroup($row->session_payment_method ?? null);
        $payLabel = $payGroup === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($payGroup);

        return [
            'ok' => true,
            'void' => [
                'id' => (int) $row->id,
                'table_name' => $displayTable,
                'session_code' => (string) ($row->session_code ?? ''),
                'is_closed_bill' => str_starts_with($itemName, '[HUỶ BILL]'),
                'person_label' => $person['label'],
                'reason_display' => $reason['display'],
                'cancelled_at_display' => $cancelledDisplay,
                'opened_at_display' => $openedDisplay,
                'paid_at_display' => $paidDisplay,
                'payment_label' => $payLabel,
                'guest_count' => max(1, (int) ($row->session_guest_count ?? 1)),
                'amount_cancelled' => $amount,
                'discount' => $discount,
                'items' => $items,
                'items_note' => $items !== [] ? '' : ($amount > 0 || $sessId === 0
                    ? 'Không còn chi tiết món'
                    : 'Chưa có món trên bàn lúc huỷ'),
            ],
        ];
    }

    public function buildVoidsExcelHtml(array $voids): string
    {
        $period = $voids['period'] ?? [];
        $summary = $voids['summary'] ?? [];
        $typeLabel = ($voids['type'] ?? 'item') === 'table' ? 'Bàn & bill' : 'Món';
        $totalAmt = number_format((float) ($summary['amount'] ?? 0), 0, ',', '.');

        $rowsHtml = '';
        foreach ($voids['rows'] ?? [] as $r) {
            $desc = $r['type'] === 'table'
                ? ($r['table_name'] . ($r['is_closed_bill'] ? ' (Bill đã thu)' : ''))
                : $r['item_name'];
            $rowsHtml .= '<tr>'
                . '<td>' . htmlspecialchars((string) ($r['time_display'] . ' ' . $r['date_short'])) . '</td>'
                . '<td>' . htmlspecialchars($typeLabel) . '</td>'
                . '<td>' . htmlspecialchars((string) $desc) . '</td>'
                . '<td style="text-align:center;">' . (int) ($r['qty_cancelled'] ?? 1) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['table_name'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['person_label'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['reason_display'] ?? '')) . '</td>'
                . '<td style="text-align:right;font-weight:bold;">' . number_format((float) ($r['amount_cancelled'] ?? 0), 0, ',', '.') . '</td>'
                . '</tr>';
        }

        return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">'
            . '<head><meta charset="utf-8"></head><body>'
            . '<h2>BAMBOO RESTAURANT — BÁO CÁO ĐÃ HUỶ (' . htmlspecialchars((string) ($period['short_range'] ?? '')) . ')</h2>'
            . '<p>Loại: <b>' . htmlspecialchars($typeLabel) . '</b> | Số lượt: <b>' . (int) ($summary['count'] ?? 0) . '</b> | Tổng đã huỷ: <b>' . $totalAmt . ' đ</b></p>'
            . '<table border="1" cellspacing="0" cellpadding="6">'
            . '<thead><tr style="background:#0F2A1D;color:#fff;"><th>Thời gian</th><th>Loại</th><th>Món / Bàn</th><th>SL</th><th>Bàn</th><th>Người huỷ</th><th>Lý do</th><th>Số tiền (đ)</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '</table></body></html>';
    }

    /**
     * Deleted closed bills ("Hoá đơn > Đã xoá") filtered by deletion timestamp.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getDeletedBills(array $filters = [], ?CarbonInterface $now = null): array
    {
        $preset = (string) ($filters['preset'] ?? 'this_month');
        $startDate = !empty($filters['start_date']) ? (string) $filters['start_date'] : null;
        $endDate = !empty($filters['end_date']) ? (string) $filters['end_date'] : null;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(10000, (int) ($filters['per_page'] ?? 100)));

        $period = $this->resolvePeriod($preset, $startDate, $endDate, $now);

        $activeCount = $this->countActiveBills($period);

        if (!Schema::hasTable('bamboo_void_logs')) {
            return [
                'ok' => true,
                'period' => $period,
                'counts' => ['active' => $activeCount, 'deleted' => 0],
                'summary' => ['count' => 0, 'total_amount' => 0.0],
                'page' => $page,
                'per_page' => $perPage,
                'has_more' => false,
                'rows' => [],
            ];
        }

        $baseQuery = DB::table('bamboo_void_logs as v')
            ->leftJoin('bamboo_table_sessions as s', 's.id', '=', 'v.table_session_id')
            ->where('v.item_name', 'like', '[HUỶ BILL]%')
            ->whereBetween('v.created_at', [$period['start_dt'], $period['end_dt']]);

        $totalCount = (int) (clone $baseQuery)->count();
        $totalAmount = (float) (clone $baseQuery)->sum('v.amount_cancelled');

        $rows = (clone $baseQuery)
            ->orderByDesc('v.created_at')
            ->orderByDesc('v.id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get([
                'v.id',
                'v.table_session_id',
                'v.table_name',
                'v.amount_cancelled',
                'v.cancel_reason',
                'v.cancelled_by',
                'v.created_at',
                's.session_code',
                's.guest_count',
                's.is_test',
                's.payment_method',
                's.closed_at',
            ]);

        $mapped = [];
        foreach ($rows as $r) {
            $person = self::normalizeVoidPerson($r->cancelled_by ?? null);
            $reason = self::classifyVoidReason($r->cancel_reason ?? null);
            $rawTable = trim((string) ($r->table_name ?? ''));
            $displayTable = $rawTable !== ''
                ? (str_starts_with(mb_strtolower($rawTable, 'UTF-8'), 'bàn ') || mb_strtolower($rawTable, 'UTF-8') === 'khách lẻ' ? $rawTable : 'Bàn ' . $rawTable)
                : '—';

            try {
                $dt = Carbon::parse((string) $r->created_at, 'Asia/Ho_Chi_Minh');
            } catch (\Throwable $e) {
                $dt = OwnerDashboardService::nowVn($now);
            }

            $payGroup = OwnerDashboardService::normalizePaymentGroup($r->payment_method ?? null);
            $payLabel = $payGroup === 'bank_qr' ? 'CK / QR' : OwnerDashboardService::paymentGroupLabel($payGroup);

            $mapped[] = [
                'id' => (int) $r->id,
                'table_session_id' => $r->table_session_id ? (int) $r->table_session_id : null,
                'session_code' => (string) ($r->session_code ?? ''),
                'table_name' => $displayTable,
                'guest_count' => max(1, (int) ($r->guest_count ?? 1)),
                'is_test' => (int) ($r->is_test ?? 0) === 1,
                'person_label' => $person['label'],
                'reason_display' => $reason['display'],
                'amount_cancelled' => round((float) ($r->amount_cancelled ?? 0), 0),
                'payment_label' => $payLabel,
                'time_display' => $dt->format('H:i'),
                'date_short' => $dt->format('d/m'),
                'day_heading' => 'Xoá ngày ' . $dt->format('d/m'),
            ];
        }

        return [
            'ok' => true,
            'period' => $period,
            'counts' => [
                'active' => $activeCount,
                'deleted' => $totalCount,
            ],
            'summary' => [
                'count' => $totalCount,
                'total_amount' => round($totalAmount, 0),
            ],
            'page' => $page,
            'per_page' => $perPage,
            'has_more' => ($page * $perPage) < $totalCount,
            'rows' => $mapped,
        ];
    }

    /**
     * Real paid bills of a period, whatever search or payment filter is on.
     *
     * @param array<string, mixed> $period
     */
    private function countActiveBills(array $period): int
    {
        return (int) DB::table('bamboo_table_sessions')
            ->where('status', 'closed')
            ->where('is_test', 0)
            ->whereBetween('closed_at', [$period['start_dt'], $period['end_dt']])
            ->count();
    }

    public function buildDeletedBillsExcelHtml(array $data): string
    {
        $period = $data['period'] ?? [];
        $summary = $data['summary'] ?? [];
        $totalAmt = number_format((float) ($summary['total_amount'] ?? 0), 0, ',', '.');

        $rowsHtml = '';
        foreach ($data['rows'] ?? [] as $r) {
            $tag = !empty($r['is_test']) ? ' (Đơn thử)' : '';
            $rowsHtml .= '<tr>'
                . '<td>' . htmlspecialchars((string) ($r['time_display'] . ' ' . $r['date_short'])) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['session_code'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['table_name'] . ' · ' . $r['guest_count'] . ' khách' . $tag)) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['person_label'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['reason_display'] ?? '')) . '</td>'
                . '<td style="text-align:right;font-weight:bold;">' . number_format((float) ($r['amount_cancelled'] ?? 0), 0, ',', '.') . '</td>'
                . '</tr>';
        }

        return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">'
            . '<head><meta charset="utf-8"></head><body>'
            . '<h2>BAMBOO RESTAURANT — HOÁ ĐƠN ĐÃ XOÁ (' . htmlspecialchars((string) ($period['short_range'] ?? '')) . ')</h2>'
            . '<p>Số hoá đơn đã xoá: <b>' . (int) ($summary['count'] ?? 0) . '</b> | Tổng số tiền: <b>' . $totalAmt . ' đ</b></p>'
            . '<table border="1" cellspacing="0" cellpadding="6">'
            . '<thead><tr style="background:#0F2A1D;color:#fff;"><th>Xoá lúc</th><th>Mã bill</th><th>Hoá đơn</th><th>Người xoá</th><th>Lý do</th><th>Số tiền (đ)</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '</table></body></html>';
    }
}
