<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

if (!class_exists(BambooBestSellingService::class) && is_file(__DIR__ . '/BambooBestSellingService.php')) {
    require_once __DIR__ . '/BambooBestSellingService.php';
}
if (!class_exists(EventDepositService::class) && is_file(__DIR__ . '/EventDepositService.php')) {
    require_once __DIR__ . '/EventDepositService.php';
}

class OwnerDashboardService
{
    public const PAYMENT_CASH_CODES = ['cod', 'cash'];
    public const PAYMENT_CARD_CODES = ['card', 'bamboo_card'];
    public const PAYMENT_BANK_QR_CODES = ['bank_qr', 'bamboo_bank', 'transfer'];

    public const OPEN_TABLE_ALERT_MINUTES = 150;
    public const BOOKING_CONFIRM_ALERT_MINUTES = 120;
    public const PRINT_PENDING_ALERT_MINUTES = 2;
    public const PRINT_STALL_ALERT_MINUTES = 10;

    public function __construct(
        protected BambooBestSellingService $bestSellingService
    ) {}

    /**
     * Current wall-clock time in Vietnam (Asia/Ho_Chi_Minh).
     * Production DB timestamps (opened_at, closed_at, created_at) are stored in VN time.
     */
    public static function nowVn(?CarbonInterface $now = null): Carbon
    {
        if ($now !== null) {
            return Carbon::instance($now)->setTimezone('Asia/Ho_Chi_Minh');
        }

        return Carbon::now('Asia/Ho_Chi_Minh');
    }

    public static function todayVnDateString(?CarbonInterface $now = null): string
    {
        return self::nowVn($now)->toDateString();
    }

    public static function todayVnStartString(?CarbonInterface $now = null): string
    {
        return self::todayVnDateString($now) . ' 00:00:00';
    }

    /**
     * Real closed table session revenue (excluding is_test = 1) matching Owner Dashboard truth.
     */
    public static function getRealClosedRevenueBetween(string $startDate, string $endDate): float
    {
        if (!Schema::hasTable('bamboo_table_sessions')) {
            return 0.0;
        }
        $start = Carbon::parse($startDate, 'Asia/Ho_Chi_Minh')->startOfDay()->format('Y-m-d H:i:s');
        $end = Carbon::parse($endDate, 'Asia/Ho_Chi_Minh')->endOfDay()->format('Y-m-d H:i:s');

        return (float) DB::table('bamboo_table_sessions')
            ->where('status', 'closed')
            ->where('is_test', 0)
            ->whereBetween('closed_at', [$start, $end])
            ->sum('total_amount');
    }

    /**
     * Map raw POS / CMS payment_method codes into 4 canonical dashboard groups.
     * Unknown / empty values go to 'other' ("Khác") so revenue is never dropped.
     */
    public static function normalizePaymentGroup(?string $method): string
    {
        $code = strtolower(trim((string) $method));
        if (in_array($code, self::PAYMENT_CASH_CODES, true)) {
            return 'cash';
        }
        if (in_array($code, self::PAYMENT_CARD_CODES, true)) {
            return 'card';
        }
        if (in_array($code, self::PAYMENT_BANK_QR_CODES, true)) {
            return 'bank_qr';
        }

        return 'other';
    }

    public static function paymentGroupLabel(string $group): string
    {
        return match ($group) {
            'cash' => 'Tiền mặt',
            'card' => 'Thẻ',
            'bank_qr' => 'Chuyển khoản / QR',
            default => 'Khác',
        };
    }

    /**
     * Aggregate closed session revenues and bill counts by normalized payment group.
     *
     * @param  iterable<object>  $sessions
     * @return array{
     *   cash: float, cash_count: int,
     *   card: float, card_count: int,
     *   bank_qr: float, bank_qr_count: int,
     *   other: float, other_count: int,
     *   total: float, bills_count: int
     * }
     */
    public static function summarizeSessionsByPaymentGroup(iterable $sessions): array
    {
        $summary = [
            'cash' => 0.0,
            'cash_count' => 0,
            'card' => 0.0,
            'card_count' => 0,
            'bank_qr' => 0.0,
            'bank_qr_count' => 0,
            'other' => 0.0,
            'other_count' => 0,
            'total' => 0.0,
            'bills_count' => 0,
        ];

        foreach ($sessions as $session) {
            $group = self::normalizePaymentGroup($session->payment_method ?? null);
            $amount = (float) ($session->total_amount ?? 0);
            $summary[$group] += $amount;
            $summary[$group . '_count']++;
            $summary['total'] += $amount;
            $summary['bills_count']++;
        }

        return $summary;
    }

    public static function normalizeAreaKey(?string $zoneCode, ?string $zoneName = null): string
    {
        $raw = mb_strtolower(trim((string) ($zoneCode ?: $zoneName)), 'UTF-8');
        if ($raw === '') {
            return 'other';
        }
        if (str_contains($raw, 'indoor') || str_contains($raw, 'nhà') || str_contains($raw, 'trong') || str_contains($raw, 'tre')) {
            return 'indoor';
        }
        if (str_contains($raw, 'beach') || str_contains($raw, 'sand') || str_contains($raw, 'bãi') || str_contains($raw, 'cát') || str_contains($raw, 'biển')) {
            return 'beach';
        }

        return 'other';
    }

    /**
     * Recognize test reservations using AG-P034 rules (never shown in dashboard metrics).
     */
    public static function isTestReservation(object $reservation): bool
    {
        $name = mb_strtolower((string) ($reservation->customer_name ?? ''), 'UTF-8');
        $email = mb_strtolower((string) ($reservation->customer_email ?? ''), 'UTF-8');
        $phoneDigits = preg_replace('/\D+/', '', (string) ($reservation->customer_phone ?? '')) ?? '';

        return str_contains($name, 'test')
            || str_contains($name, 'claude')
            || str_contains($email, 'thutniteso')
            || str_contains($email, '@example')
            || str_contains($email, 'test')
            || str_starts_with($phoneDigits, '0000');
    }

    public static function normalizePhoneForWhatsApp(?string $rawPhone): ?string
    {
        $trimmed = trim((string) $rawPhone);
        if ($trimmed === '') {
            return null;
        }
        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ($digits === '') {
            return null;
        }
        if (!$hasPlus && str_starts_with($digits, '0')) {
            $digits = '84' . substr($digits, 1);
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        $len = strlen($digits);
        if ($len < 8 || $len > 15 || str_starts_with($digits, '0')) {
            return null;
        }

        return $digits;
    }

    /**
     * Entry point for GET /admin/bamboo/dashboard-data?tab=today|bookings
     * Cached for 60 s via Cache::remember to keep queries lightweight.
     *
     * @return array<string, mixed>
     */
    public function getTabData(string $tab = 'today', ?CarbonInterface $now = null, bool $useCache = true): array
    {
        $cleanTab = $tab === 'bookings' ? 'bookings' : 'today';
        $nowVn = self::nowVn($now);
        $cacheKey = sprintf('bamboo_owner_dashboard_%s_%s', $cleanTab, $nowVn->format('YmdHi'));

        $builder = fn (): array => $cleanTab === 'bookings'
            ? $this->buildBookingsTab($nowVn)
            : $this->buildTodayTab($nowVn);

        if (!$useCache) {
            return $builder();
        }

        return Cache::remember($cacheKey, 60, $builder);
    }

    /**
     * Build Tab "Hôm nay" payload (<= 10 SQL queries total).
     *
     * @return array<string, mixed>
     */
    public function buildTodayTab(?CarbonInterface $now = null): array
    {
        $nowVn = self::nowVn($now);
        $today = $nowVn->toDateString();
        $todayStart = $today . ' 00:00:00';
        $todayCutoff = $nowVn->format('Y-m-d H:i:s');
        $todayEnd = $today . ' 23:59:59';

        $lastWeekDate = $nowVn->copy()->subDays(7)->toDateString();
        $lastWeekStart = $lastWeekDate . ' 00:00:00';
        $lastWeekCutoff = $lastWeekDate . ' ' . $nowVn->format('H:i:s');
        $lastWeekEnd = $lastWeekDate . ' 23:59:59';
        $monthStart = $nowVn->copy()->startOfMonth()->format('Y-m-d 00:00:00');
        $monthStartDate = $nowVn->copy()->startOfMonth()->toDateString();

        // Query 1: All real closed sessions for today AND same weekday last week
        $closedWindowRows = DB::table('bamboo_table_sessions as s')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 's.dining_table_id')
            ->where('s.status', 'closed')
            ->where('s.is_test', 0)
            ->where(function ($q) use ($todayStart, $todayEnd, $lastWeekStart, $lastWeekEnd): void {
                $q->whereBetween('s.closed_at', [$todayStart, $todayEnd])
                    ->orWhereBetween('s.closed_at', [$lastWeekStart, $lastWeekEnd]);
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

        $todayClosed = [];
        $lastWeekSameTimeClosed = [];
        $hourlyToday = array_fill_keys(range(9, 23), 0.0);
        $hourlyLastWeek = array_fill_keys(range(9, 23), 0.0);
        $areaTotals = [
            'indoor' => ['key' => 'indoor', 'label' => 'Nhà tre', 'revenue' => 0.0, 'bills_count' => 0],
            'beach' => ['key' => 'beach', 'label' => 'Bãi cát', 'revenue' => 0.0, 'bills_count' => 0],
            'walk_in' => ['key' => 'walk_in', 'label' => 'Khách lẻ', 'revenue' => 0.0, 'bills_count' => 0],
            'other' => ['key' => 'other', 'label' => 'Khác', 'revenue' => 0.0, 'bills_count' => 0],
        ];

        foreach ($closedWindowRows as $row) {
            $closedAt = (string) ($row->closed_at ?? '');
            if ($closedAt === '') {
                continue;
            }
            $datePart = substr($closedAt, 0, 10);
            $hour = (int) substr($closedAt, 11, 2);
            $amount = (float) ($row->total_amount ?? 0);

            if ($datePart === $today) {
                $todayClosed[] = $row;
                if ($hour >= 9 && $hour <= 23) {
                    $hourlyToday[$hour] += $amount;
                }
                $isWalkIn = strtoupper((string) ($row->table_code ?? '')) === 'KHACHLE';
                $areaKey = $isWalkIn
                    ? 'walk_in'
                    : self::normalizeAreaKey($row->zone_code ?? null, $row->zone_name ?? null);
                $areaTotals[$areaKey]['revenue'] += $amount;
                $areaTotals[$areaKey]['bills_count']++;
            } elseif ($datePart === $lastWeekDate) {
                if ($hour >= 9 && $hour <= 23) {
                    $hourlyLastWeek[$hour] += $amount;
                }
                if ($closedAt <= $lastWeekCutoff) {
                    $lastWeekSameTimeClosed[] = $row;
                }
            }
        }

        $todayStats = $this->computeClosedMetrics($todayClosed);
        $lastWeekStats = $this->computeClosedMetrics($lastWeekSameTimeClosed);

        // Query 2: Month-to-date paid revenue
        $paidMonth = (float) DB::table('bamboo_table_sessions')
            ->where('status', 'closed')
            ->where('is_test', 0)
            ->whereBetween('closed_at', [$monthStart, $todayEnd])
            ->sum('total_amount');

        // Query 3: Active open sessions vs stuck prior-day sessions (R3)
        $allOpenSessions = DB::table('bamboo_table_sessions as s')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 's.dining_table_id')
            ->whereIn('s.status', ['open', 'billing'])
            ->where('s.is_test', 0)
            ->select([
                's.id',
                's.dining_table_id',
                's.total_amount',
                's.guest_count',
                's.opened_at',
                's.payment_status',
                'dt.name as table_name',
                'dt.table_code',
            ])
            ->get();

        $splitSessions = $this->splitOpenAndStuckSessions($allOpenSessions, $nowVn);
        $openSessions = $splitSessions['active'];
        $stuckSessions = $splitSessions['stuck'];

        $openRevenue = (float) $openSessions->sum(fn ($s) => (float) ($s->total_amount ?? 0));
        $openCount = $openSessions->count();

        // Query 4: Historical open tables at same time last week (only sessions opened <= 12 h before cutoff)
        $lastWeekActiveFloor = $nowVn->copy()->subDays(7)->subHours(12)->format('Y-m-d H:i:s');
        $openLastWeekCount = (int) DB::table('bamboo_table_sessions')
            ->where('is_test', 0)
            ->where('status', '!=', 'cancelled')
            ->where('opened_at', '<=', $lastWeekCutoff)
            ->where('opened_at', '>=', $lastWeekActiveFloor)
            ->where(function ($q) use ($lastWeekCutoff): void {
                $q->whereNull('closed_at')
                    ->orWhere('closed_at', '>', $lastWeekCutoff);
            })
            ->count();

        // Query 5: Top 5 dishes/drinks today + separate service items summary (excluding cancelled & test sessions)
        $topAndServices = $this->fetchDayTopAndServices($todayStart, $todayEnd, 5);
        $topItems = $topAndServices['top_items'];
        $servicesToday = $topAndServices['services_today'];

        // Query 6: Expenses today and this month (bamboo_expenses)
        $expenses = $this->fetchExpenseTotals($today, $monthStartDate);

        // Query 7: Today's voids (count + value from bamboo_void_logs)
        $voidsToday = $this->fetchVoidTotals($todayStart, $todayCutoff);

        // Query 8: Print health (shared across printer status card & red alert -> stays <= 10 queries)
        $printHealth = $this->inspectPrintHealth($nowVn);

        // Query 9 (+ reuse openSessions, stuckSessions, printHealth): Alerts bar
        $alerts = $this->buildAlerts($nowVn, $openSessions, $stuckSessions, $printHealth);

        $paymentSummary = self::summarizeSessionsByPaymentGroup($todayClosed);
        $paymentMix = $this->formatPaymentMix($paymentSummary);
        $areaMix = $this->formatAreaMix($areaTotals, $todayStats['paid']);

        $hourlySeries = [];
        for ($h = 9; $h <= 23; $h++) {
            $hourlySeries[] = [
                'hour' => $h,
                'label' => sprintf('%02d:00', $h),
                'today' => round($hourlyToday[$h], 0),
                'last_week' => round($hourlyLastWeek[$h], 0),
            ];
        }

        return [
            'ok' => true,
            'tab' => 'today',
            'updated_at' => $nowVn->format('H:i'),
            'date' => $today,
            'comparison_label' => 'so với cùng thứ tuần trước tới ' . $nowVn->format('H:i'),
            'comparison_short' => 'so với ' . $this->vietnameseWeekdayShort($nowVn) . ' trước',
            'alerts' => $alerts,
            'printer_status' => $printHealth['printer_status'],
            'cards' => [
                'paid_today' => [
                    'value' => round($todayStats['paid'], 0),
                    'bills_count' => $todayStats['bills_count'],
                    'last_week_value' => round($lastWeekStats['paid'], 0),
                    'delta_pct' => self::calcDeltaPct($todayStats['paid'], $lastWeekStats['paid']),
                ],
                'open_tables' => [
                    'count' => $openCount,
                    'provisional_revenue' => round($openRevenue, 0),
                    'last_week_count' => $openLastWeekCount,
                    'delta_pct' => self::calcDeltaPct((float) $openCount, (float) $openLastWeekCount),
                ],
                'guests_today' => [
                    'count' => $todayStats['guests'],
                    'last_week_count' => $lastWeekStats['guests'],
                    'delta_pct' => self::calcDeltaPct((float) $todayStats['guests'], (float) $lastWeekStats['guests']),
                    'note' => 'tham khảo (60,6% bill giữ mặc định 2 khách)',
                ],
                'avg_per_bill' => [
                    'value' => round($todayStats['avg_per_bill'], 0),
                    'last_week_value' => round($lastWeekStats['avg_per_bill'], 0),
                    'delta_pct' => self::calcDeltaPct($todayStats['avg_per_bill'], $lastWeekStats['avg_per_bill']),
                ],
                'avg_per_guest' => [
                    'value' => round($todayStats['avg_per_guest'], 0),
                    'last_week_value' => round($lastWeekStats['avg_per_guest'], 0),
                    'delta_pct' => self::calcDeltaPct($todayStats['avg_per_guest'], $lastWeekStats['avg_per_guest']),
                    'label' => 'TB/khách (tham khảo)',
                ],
                'net_cashflow' => [
                    'today_revenue' => round($todayStats['paid'], 0),
                    'today_expense' => round($expenses['today'], 0),
                    'today_net' => round($todayStats['paid'] - $expenses['today'], 0),
                    'month_revenue' => round($paidMonth, 0),
                    'month_expense' => round($expenses['month'], 0),
                    'month_net' => round($paidMonth - $expenses['month'], 0),
                    'note' => 'theo chi phí đã nhập',
                    'link' => '/admin/bamboo/expenses/reports',
                ],
                'voids_today' => [
                    'count' => $voidsToday['count'],
                    'amount' => round($voidsToday['amount'], 0),
                ],
            ],
            'hourly_revenue' => $hourlySeries,
            'payment_mix' => $paymentMix,
            'area_mix' => $areaMix,
            'top_items' => $topItems,
            'services_today' => $servicesToday,
        ];
    }

    /**
     * Build Tab "Đặt bàn" payload (today + next 7 days, <= 10 SQL queries).
     *
     * @return array<string, mixed>
     */
    public function buildBookingsTab(?CarbonInterface $now = null): array
    {
        $nowVn = self::nowVn($now);
        $today = $nowVn->toDateString();
        $endDate = $nowVn->copy()->addDays(7)->toDateString();

        $hasSourceCol = Schema::hasColumn('bamboo_reservations', 'source');
        $hasNoShowCol = Schema::hasColumn('bamboo_reservations', 'no_show_at');
        $selectCols = [
            'r.id',
            'r.reservation_code',
            'r.customer_name',
            'r.customer_phone',
            'r.customer_email',
            'r.guest_count',
            'r.adults',
            'r.kids',
            'r.reservation_date',
            'r.reservation_time',
            'r.preferred_zone',
            'r.assigned_table_id',
            'r.status',
            'r.preorder_json',
            'r.deposit_required',
            'r.deposit_amount',
            'r.deposit_status',
            'r.confirmation_email_sent_at',
            'r.whatsapp_opened_at',
            'r.created_at',
            'dt.name as table_name',
            'dt.table_code',
        ];
        if ($hasSourceCol) {
            $selectCols[] = 'r.source';
        }
        if ($hasNoShowCol) {
            $selectCols[] = 'r.no_show_at';
        }

        // Query 1: Reservations in today .. +7 days
        $rows = DB::table('bamboo_reservations as r')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 'r.assigned_table_id')
            ->whereBetween('r.reservation_date', [$today, $endDate])
            ->orderBy('r.reservation_date')
            ->orderBy('r.reservation_time')
            ->orderBy('r.id')
            ->select($selectCols)
            ->get();

        // Query 2: Deposit events configuration
        $rawEventsJson = DB::table('bamboo_cms_settings')
            ->where('key', 'deposit_events_json')
            ->value('value');
        $events = EventDepositService::parseEvents(is_string($rawEventsJson) ? $rawEventsJson : null);
        $festiveDatesMap = $this->indexFestiveDates($events);

        $groupedByDate = [];
        $festiveSummaries = [];
        $totalCount = 0;
        $pendingCount = 0;
        $noShowCount = 0;

        foreach ($rows as $r) {
            if (self::isTestReservation($r)) {
                continue;
            }

            $totalCount++;
            if ((string) $r->status === 'pending') {
                $pendingCount++;
            } elseif ((string) $r->status === 'no_show') {
                $noShowCount++;
            }

            $date = (string) $r->reservation_date;
            $time = substr((string) ($r->reservation_time ?? '18:00'), 0, 5);
            $guests = max(1, (int) ($r->guest_count ?? 1));
            $adults = $r->adults !== null ? max(0, (int) $r->adults) : $guests;
            $kids = max(0, (int) ($r->kids ?? 0));

            $preorderInfo = $this->parsePreorderSummary($r->preorder_json ?? null);
            $eventRule = $this->matchFestiveEventForDate($festiveDatesMap, $date, $time);
            $isFestive = $eventRule !== null || ((int) ($r->deposit_required ?? 0) === 1);

            $ageMinutes = null;
            if ((string) $r->status === 'pending' && !empty($r->created_at)) {
                $ageMinutes = max(0, (int) floor(($nowVn->timestamp - self::parseVnTimestamp((string) $r->created_at)) / 60));
            }

            $rawPhone = trim((string) ($r->customer_phone ?? ''));
            $waDigits = self::normalizePhoneForWhatsApp($rawPhone);
            $telDigits = preg_replace('/[^\d+]/', '', $rawPhone) ?? '';

            $item = [
                'id' => (int) $r->id,
                'code' => (string) $r->reservation_code,
                'first_name' => self::extractFirstName((string) ($r->customer_name ?? '')),
                'customer_name' => (string) ($r->customer_name ?? ''),
                'date' => $date,
                'time' => $time,
                'guests' => $guests,
                'adults' => $adults,
                'kids' => $kids,
                'area' => (string) ($r->preferred_zone ?? 'indoor'),
                'area_label' => ($r->preferred_zone ?? '') === 'beach' ? 'Bãi cát' : 'Nhà tre',
                'assigned_table' => $r->table_name ?: ($r->table_code ?: null),
                'status' => (string) $r->status,
                'status_label' => self::reservationStatusLabel((string) $r->status),
                'source' => (string) ($r->source ?? 'website'),
                'source_label' => AdminReservationService::sourceLabel($r->source ?? 'website'),
                'age_minutes' => $ageMinutes,
                'is_festive' => $isFestive,
                'festive_name' => $eventRule['name'] ?? ($isFestive ? 'Sự kiện' : null),
                'has_preorder' => $preorderInfo['has_preorder'],
                'preorder_total' => $preorderInfo['total'],
                'preorder_items_count' => $preorderInfo['items_count'],
                'preorder_items' => $preorderInfo['items'],
                'has_decor' => $preorderInfo['has_decor'],
                'deposit_required' => (int) ($r->deposit_required ?? 0) === 1,
                'deposit_amount' => (float) ($r->deposit_amount ?? 0),
                'deposit_status' => (string) ($r->deposit_status ?? 'exempt'),
                'confirmation_email_sent_at' => $r->confirmation_email_sent_at,
                'whatsapp_opened_at' => $r->whatsapp_opened_at,
                'tel_url' => $telDigits !== '' ? ('tel:' . $telDigits) : null,
                'whatsapp_url' => $waDigits !== null ? ('https://wa.me/' . $waDigits) : null,
                'admin_url' => '/admin/bamboo/reservations?code=' . urlencode((string) $r->reservation_code),
            ];

            if (!isset($groupedByDate[$date])) {
                $groupedByDate[$date] = [
                    'date' => $date,
                    'is_festive_date' => isset($festiveDatesMap[$date]),
                    'festive_name' => $festiveDatesMap[$date]['name'] ?? null,
                    'bookings' => [],
                ];
            }
            $groupedByDate[$date]['bookings'][] = $item;

            if ($isFestive && !in_array((string) $r->status, ['cancelled', 'no_show'], true)) {
                if (!isset($festiveSummaries[$date])) {
                    $festiveSummaries[$date] = [
                        'date' => $date,
                        'event_name' => $eventRule['name'] ?? ($festiveDatesMap[$date]['name'] ?? 'Tối lễ hội'),
                        'bookings_count' => 0,
                        'total_guests' => 0,
                        'adults' => 0,
                        'kids' => 0,
                        'preorder_count' => 0,
                        'preorder_total' => 0.0,
                    ];
                }
                $festiveSummaries[$date]['bookings_count']++;
                $festiveSummaries[$date]['total_guests'] += $guests;
                $festiveSummaries[$date]['adults'] += $adults;
                $festiveSummaries[$date]['kids'] += $kids;
                if ($preorderInfo['has_preorder']) {
                    $festiveSummaries[$date]['preorder_count']++;
                    $festiveSummaries[$date]['preorder_total'] += $preorderInfo['total'];
                }
            }
        }

        // Alerts bar (reuses standalone query helper so total queries stay <= 6)
        $alerts = $this->buildAlerts($nowVn, null);

        return [
            'ok' => true,
            'tab' => 'bookings',
            'updated_at' => $nowVn->format('H:i'),
            'window' => ['from' => $today, 'to' => $endDate],
            'alerts' => $alerts,
            'summary' => [
                'total_bookings' => $totalCount,
                'pending_bookings' => $pendingCount,
                'no_show_bookings' => $noShowCount,
            ],
            'festive_evenings' => array_values($festiveSummaries),
            'days' => array_values($groupedByDate),
        ];
    }

    /**
     * Build the Vietnamese nightly owner summary message & structured data for Telegram (23:15).
     *
     * @return array{message: string, data: array<string, mixed>}
     */
    public function buildDailySummary(?CarbonInterface $now = null): array
    {
        $nowVn = self::nowVn($now);
        $today = $nowVn->toDateString();
        $tomorrow = $nowVn->copy()->addDay()->toDateString();

        $todayData = $this->buildTodayTab($nowVn);
        $cards = $todayData['cards'];
        $paid = $cards['paid_today'];
        $guests = $cards['guests_today'];
        $avgBill = $cards['avg_per_bill'];
        $avgGuest = $cards['avg_per_guest'];
        $net = $cards['net_cashflow'];
        $voids = $cards['voids_today'];

        $deltaStr = $paid['delta_pct'] === null
            ? 'Mới (tuần trước 0 đ)'
            : (($paid['delta_pct'] >= 0 ? '▲ +' : '▼ ') . number_format(abs($paid['delta_pct']), 1) . '% so với thứ ' . $this->vietnameseWeekday($nowVn) . ' tuần trước');

        $payByKey = [];
        foreach ($todayData['payment_mix'] as $pm) {
            $payByKey[$pm['key']] = (float) $pm['amount'];
        }

        // Printing health today (> 30 s or still unprinted)
        $printJobsToday = DB::table('bamboo_print_jobs')
            ->whereBetween('created_at', [$today . ' 00:00:00', $today . ' 23:59:59'])
            ->select(['status', 'created_at', 'printed_at'])
            ->get();

        $latePrintCount = 0;
        foreach ($printJobsToday as $job) {
            if (!empty($job->printed_at) && !empty($job->created_at)) {
                $delay = self::parseVnTimestamp((string) $job->printed_at) - self::parseVnTimestamp((string) $job->created_at);
                if ($delay > 30) {
                    $latePrintCount++;
                }
            } elseif ((string) $job->status !== 'completed') {
                $latePrintCount++;
            }
        }

        // Today's no_show count & Tomorrow's reservations (excluding test data, cancelled, no_show)
        $todayNoShow = 0;
        if (Schema::hasTable('bamboo_reservations')) {
            $todayNoShowRows = DB::table('bamboo_reservations')
                ->where('reservation_date', $today)
                ->where('status', 'no_show')
                ->get(['customer_name', 'customer_phone', 'customer_email']);
            foreach ($todayNoShowRows as $nr) {
                if (!self::isTestReservation($nr)) {
                    $todayNoShow++;
                }
            }
        }

        $tomorrowRows = DB::table('bamboo_reservations')
            ->where('reservation_date', $tomorrow)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get();
        $tomorrowCount = 0;
        $tomorrowGuests = 0;
        $tomorrowPending = 0;
        foreach ($tomorrowRows as $r) {
            if (self::isTestReservation($r)) {
                continue;
            }
            $tomorrowCount++;
            $tomorrowGuests += max(1, (int) ($r->guest_count ?? 1));
            if ((string) $r->status === 'pending') {
                $tomorrowPending++;
            }
        }

        $topLines = [];
        foreach ($todayData['top_items'] as $idx => $item) {
            $rank = $idx + 1;
            $topLines[] = sprintf(
                '%d. %s — %d phần (%s đ)',
                $rank,
                $item['name'],
                $item['qty'],
                number_format((float) $item['revenue'], 0, ',', '.')
            );
        }
        if ($topLines === []) {
            $topLines[] = 'Chưa có món phát sinh hôm nay.';
        }

        $svcCount = (int) ($todayData['services_today']['count'] ?? 0);
        $svcRevenue = (float) ($todayData['services_today']['revenue'] ?? 0.0);

        $fmt = static fn (float $v): string => number_format($v, 0, ',', '.') . ' đ';
        $openCount = (int) ($cards['open_tables']['count'] ?? 0);
        $cutoffLine = '⏱️ Tính đến ' . $nowVn->format('H:i');
        if ($openCount > 0) {
            $cutoffLine .= ' · Còn ' . $openCount . ' bàn đang mở';
        }

        $lines = [
            '🎋 BAMBOO — TỔNG KẾT CHỦ QUÁN ' . $nowVn->format('d/m/Y') . ' (' . $nowVn->format('H:i') . ')',
            $cutoffLine,
            '━━━━━━━━━━━━━━━━━━━━━━',
            '💰 Đã thu: ' . $fmt((float) $paid['value']) . ' (' . $deltaStr . ')',
            '🪑 Số bàn đã thanh toán: ' . (int) $paid['bills_count'] . ' bàn · TB/bàn: ' . $fmt((float) $avgBill['value']),
            '👥 Số khách: ' . (int) $guests['count'] . ' khách · TB/khách: ' . $fmt((float) $avgGuest['value']) . ' (tham khảo)',
            '📊 Thu – Chi hôm nay: ' . $fmt((float) $net['today_net']) . ' (Thu ' . $fmt((float) $net['today_revenue']) . ' − Chi ' . $fmt((float) $net['today_expense']) . ', theo chi phí đã nhập)',
            '💳 Kênh thanh toán: Tiền mặt ' . $fmt($payByKey['cash'] ?? 0.0) . ' · Thẻ ' . $fmt($payByKey['card'] ?? 0.0) . ' · VietQR ' . $fmt($payByKey['bank_qr'] ?? 0.0)
                . (($payByKey['other'] ?? 0.0) > 0 ? ' · Khác ' . $fmt($payByKey['other']) : ''),
            '🗑️ Món bị huỷ hôm nay: ' . (int) $voids['count'] . ' lượt (' . $fmt((float) $voids['amount']) . ')',
            '🖨️ Phiếu in trễ (>30s / chưa in): ' . $latePrintCount . '/' . $printJobsToday->count() . ' phiếu',
            '━━━━━━━━━━━━━━━━━━━━━━',
            '🔥 Top 5 món hôm nay:',
            ...$topLines,
            '🏖️ Dịch vụ hôm nay: ' . $svcCount . ' lượt · ' . $fmt($svcRevenue),
            '━━━━━━━━━━━━━━━━━━━━━━',
            '📅 Đặt bàn ngày mai (' . Carbon::parse($tomorrow, 'Asia/Ho_Chi_Minh')->format('d/m') . '): '
                . $tomorrowCount . ' đơn · ' . $tomorrowGuests . ' khách · ' . $tomorrowPending . ' đơn chưa xác nhận'
                . ' · Hôm nay không đến: ' . $todayNoShow . ' đơn',
        ];

        return [
            'message' => implode("\n", $lines),
            'data' => [
                'date' => $today,
                'paid_today' => $paid['value'],
                'bills_count' => $paid['bills_count'],
                'guests_count' => $guests['count'],
                'avg_per_bill' => $avgBill['value'],
                'avg_per_guest' => $avgGuest['value'],
                'delta_pct' => $paid['delta_pct'],
                'payment_mix' => $payByKey,
                'net_today' => $net['today_net'],
                'voids_count' => $voids['count'],
                'voids_amount' => $voids['amount'],
                'late_print_count' => $latePrintCount,
                'print_total_today' => $printJobsToday->count(),
                'tomorrow_bookings' => $tomorrowCount,
                'tomorrow_guests' => $tomorrowGuests,
                'tomorrow_pending' => $tomorrowPending,
                'no_show_today' => $todayNoShow,
                'top_items' => $todayData['top_items'],
            ],
        ];
    }

    /**
     * Evaluate operational alerts; returns [] when healthy so UI bar stays hidden.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildAlerts(
        Carbon $nowVn,
        ?iterable $preloadedActiveOpenSessions = null,
        ?iterable $preloadedStuckSessions = null,
        ?array $preloadedPrintHealth = null
    ): array {
        $alerts = [];
        $today = $nowVn->toDateString();
        $nowTime = $nowVn->format('H:i');

        // 1. Print delay (> 2 min pending or > 10 min since last printed while pending)
        $printHealth = $preloadedPrintHealth ?? $this->inspectPrintHealth($nowVn);
        if (!empty($printHealth['alert'])) {
            $alerts[] = $printHealth['alert'];
        }

        // 2 & R3. Split open sessions into today active vs stuck from prior days / > 12h
        if ($preloadedActiveOpenSessions !== null && $preloadedStuckSessions !== null) {
            $activeSessions = collect($preloadedActiveOpenSessions);
            $stuckSessions = collect($preloadedStuckSessions);
        } else {
            $allOpen = $preloadedActiveOpenSessions ?? DB::table('bamboo_table_sessions as s')
                ->leftJoin('dining_tables as dt', 'dt.id', '=', 's.dining_table_id')
                ->whereIn('s.status', ['open', 'billing'])
                ->where('s.is_test', 0)
                ->select(['s.id', 's.total_amount', 's.opened_at', 's.payment_status', 'dt.name as table_name', 'dt.table_code'])
                ->get();
            $split = $this->splitOpenAndStuckSessions($allOpen, $nowVn);
            $activeSessions = $split['active'];
            $stuckSessions = $split['stuck'];
        }

        // 2a. Separate red alert for stuck sessions (prior day / > 12 h)
        if ($stuckSessions->isNotEmpty()) {
            $stuckParts = [];
            foreach ($stuckSessions as $sess) {
                $label = $sess->table_name ?: ($sess->table_code ?: ('Bàn #' . $sess->id));
                $shortTable = trim((string) preg_replace('/^Bàn\s+/iu', '', (string) $label)) ?: (string) $label;
                $openedDt = !empty($sess->opened_at)
                    ? Carbon::parse((string) $sess->opened_at, 'Asia/Ho_Chi_Minh')->format('d/m')
                    : '--/--';
                $stuckParts[] = "{$shortTable} từ {$openedDt}";
            }
            $stuckCount = $stuckSessions->count();
            $shownStuck = implode(', ', array_slice($stuckParts, 0, 3));
            $extraStuck = $stuckCount > 3 ? (' +' . ($stuckCount - 3) . ' bàn khác') : '';
            $title = "{$stuckCount} bàn treo từ ngày trước ({$shownStuck}{$extraStuck}) — đóng hoặc huỷ trong POS";
            $alerts[] = [
                'type' => 'stuck_sessions',
                'severity' => 'red',
                'title' => $title,
                'detail' => 'Không tính vào bàn đang mở hôm nay',
                'message' => $title,
                'count' => $stuckCount,
                'tables' => $stuckParts,
            ];
        }

        // 2b. Today's open table > 150 min without payment (skip sessions that contain a service item)
        $candidateOverdue = [];
        foreach ($activeSessions as $sess) {
            if ((string) ($sess->payment_status ?? '') === 'paid' || empty($sess->opened_at)) {
                continue;
            }
            $minsOpen = (int) floor(($nowVn->timestamp - self::parseVnTimestamp((string) $sess->opened_at)) / 60);
            if ($minsOpen > self::OPEN_TABLE_ALERT_MINUTES) {
                $candidateOverdue[] = ['sess' => $sess, 'mins' => $minsOpen];
            }
        }
        $serviceSessionIds = [];
        if ($candidateOverdue !== []) {
            $candIds = array_map(static fn ($c) => (int) $c['sess']->id, $candidateOverdue);
            $candItems = DB::table('order_menus as om')
                ->join('orders as o', 'o.order_id', '=', 'om.order_id')
                ->leftJoin('menus as m', 'm.menu_id', '=', 'om.menu_id')
                ->leftJoin('menu_categories as mc', 'mc.menu_id', '=', 'om.menu_id')
                ->leftJoin('categories as c', 'c.category_id', '=', 'mc.category_id')
                ->whereIn('o.table_session_id', $candIds)
                ->where(function ($q): void {
                    $q->where('om.is_cancelled', 0)->orWhereNull('om.is_cancelled');
                })
                ->select([
                    'o.table_session_id',
                    'om.name',
                    'om.printer_station as item_station',
                    'm.printer_station as menu_station',
                    'c.category_id',
                    'c.name as category_name',
                    'c.printer_station as category_station',
                ])
                ->get();
            foreach ($candItems as $ci) {
                $st = BambooPrintService::resolvePrinterStation(
                    (object) ['printer_station' => $ci->menu_station],
                    (object) ['printer_station' => $ci->category_station],
                    !empty($ci->item_station) ? (object) ['printer_station' => $ci->item_station] : null
                );
                $cls = $this->bestSellingService->classifyFoodOrDrink(
                    (string) ($ci->name ?? ''),
                    $ci->category_name ?? null,
                    $st,
                    $ci->category_id ? (int) $ci->category_id : null
                );
                if ($cls === 'service' || BambooPrintService::isNonPrintableStation($st)) {
                    $serviceSessionIds[(int) $ci->table_session_id] = true;
                }
            }
        }
        $overdueTables = [];
        foreach ($candidateOverdue as $cand) {
            $sess = $cand['sess'];
            if (isset($serviceSessionIds[(int) $sess->id])) {
                continue;
            }
            $label = $sess->table_name ?: ($sess->table_code ?: ('Bàn #' . $sess->id));
            $durStr = self::formatHumanDuration($cand['mins']);
            $amtStr = number_format((float) ($sess->total_amount ?? 0), 0, ',', '.') . ' đ';
            $overdueTables[] = "{$label} ({$durStr} · {$amtStr})";
        }
        if ($overdueTables !== []) {
            $shownTables = implode(', ', array_slice($overdueTables, 0, 3));
            $extraTables = count($overdueTables) > 3 ? (' +' . (count($overdueTables) - 3) . ' bàn khác') : '';
            $title = 'Bàn mở quá 150 phút chưa thanh toán';
            $detail = $shownTables . $extraTables;
            $alerts[] = [
                'type' => 'open_table_too_long',
                'severity' => 'amber',
                'title' => $title,
                'detail' => $detail,
                'message' => $title . ': ' . $detail,
                'tables' => $overdueTables,
            ];
        }

        // 3 & 4. Pending reservations (created > 2 h ago OR scheduled today from now onward; NO duplicates!)
        $pendingBookings = DB::table('bamboo_reservations')
            ->where('status', 'pending')
            ->where('reservation_date', '>=', $today)
            ->orderBy('reservation_date')
            ->orderBy('reservation_time')
            ->select(['reservation_code', 'customer_name', 'customer_phone', 'customer_email', 'reservation_date', 'reservation_time', 'created_at'])
            ->get();

        $overdueBookings = [];
        $tonightBookings = [];
        foreach ($pendingBookings as $resv) {
            if (self::isTestReservation($resv)) {
                continue;
            }
            $code = (string) $resv->reservation_code;
            $rDate = (string) ($resv->reservation_date ?? '');
            $rTime = substr((string) ($resv->reservation_time ?? ''), 0, 5);
            $whenLabel = $rDate === $today
                ? (($rTime >= '17:00' ? 'tối nay' : 'hôm nay') . " {$rTime}")
                : ($rTime . ' ' . Carbon::parse($rDate, 'Asia/Ho_Chi_Minh')->format('d/m'));

            $listedInOverdue = false;
            if (!empty($resv->created_at)) {
                $ageMin = (int) floor(($nowVn->timestamp - self::parseVnTimestamp((string) $resv->created_at)) / 60);
                if ($ageMin > self::BOOKING_CONFIRM_ALERT_MINUTES) {
                    $overdueBookings[] = "#{$code} ({$whenLabel}, chờ " . self::formatHumanDuration($ageMin) . ')';
                    $listedInOverdue = true;
                }
            }

            if (!$listedInOverdue && $rDate === $today && $rTime >= $nowTime) {
                $tonightBookings[] = "#{$code} ({$whenLabel})";
            }
        }

        if ($overdueBookings !== []) {
            $shownOverdue = implode(', ', array_slice($overdueBookings, 0, 3));
            $extraOverdue = count($overdueBookings) > 3 ? (' +' . (count($overdueBookings) - 3) . ' đơn khác') : '';
            $title = 'Đặt bàn chờ xác nhận quá 2 giờ';
            $detail = $shownOverdue . $extraOverdue;
            $alerts[] = [
                'type' => 'booking_not_confirmed',
                'severity' => 'amber',
                'title' => $title,
                'detail' => $detail,
                'message' => $title . ': ' . $detail,
                'codes' => $overdueBookings,
            ];
        }

        if ($tonightBookings !== []) {
            $shownTonight = implode(', ', array_slice($tonightBookings, 0, 3));
            $extraTonight = count($tonightBookings) > 3 ? (' +' . (count($tonightBookings) - 3) . ' đơn khác') : '';
            $title = 'Đặt bàn hôm nay chưa xác nhận';
            $detail = $shownTonight . $extraTonight;
            $alerts[] = [
                'type' => 'tonight_not_confirmed',
                'severity' => 'amber',
                'title' => $title,
                'detail' => $detail,
                'message' => $title . ': ' . $detail,
                'codes' => $tonightBookings,
            ];
        }

        return $alerts;
    }

    /**
     * Single-query print pipeline health inspector feeding both the red alert and footer printer card (R1).
     *
     * @return array{alert: ?array<string, mixed>, printer_status: array<string, mixed>}
     */
    protected function inspectPrintHealth(Carbon $nowVn): array
    {
        $todayStart = $nowVn->toDateString() . ' 00:00:00';
        $jobs = DB::table('bamboo_print_jobs')
            ->where(function ($q) use ($todayStart): void {
                $q->where('created_at', '>=', $todayStart)
                    ->orWhereIn('status', ['pending', 'printing']);
            })
            ->select(['status', 'created_at', 'printed_at'])
            ->get();

        $pendingCnt = 0;
        $oldestPendingTs = null;
        $lastPrintedTs = null;
        $todayCount = 0;
        $maxDelaySeconds = null;

        foreach ($jobs as $job) {
            $createdAt = (string) ($job->created_at ?? '');
            $printedAt = (string) ($job->printed_at ?? '');
            $status = (string) ($job->status ?? '');

            $isToday = $createdAt !== '' && $createdAt >= $todayStart;
            if ($isToday) {
                $todayCount++;
                if ($printedAt !== '') {
                    $delaySec = max(0, self::parseVnTimestamp($printedAt) - self::parseVnTimestamp($createdAt));
                    $maxDelaySeconds = $maxDelaySeconds === null ? $delaySec : max($maxDelaySeconds, $delaySec);
                }
            }

            if ($printedAt !== '') {
                $pTs = self::parseVnTimestamp($printedAt);
                $lastPrintedTs = $lastPrintedTs === null ? $pTs : max($lastPrintedTs, $pTs);
            }

            if (in_array($status, ['pending', 'printing'], true)) {
                $pendingCnt++;
                if ($createdAt !== '') {
                    $cTs = self::parseVnTimestamp($createdAt);
                    $oldestPendingTs = $oldestPendingTs === null ? $cTs : min($oldestPendingTs, $cTs);
                }
            }
        }

        $alert = null;
        if ($pendingCnt > 0 && $oldestPendingTs !== null) {
            $oldestMin = max(0, (int) floor(($nowVn->timestamp - $oldestPendingTs) / 60));
            $stallMin = $lastPrintedTs !== null
                ? max(0, (int) floor(($nowVn->timestamp - $lastPrintedTs) / 60))
                : $oldestMin;

            if ($oldestMin > self::PRINT_PENDING_ALERT_MINUTES || $stallMin > self::PRINT_STALL_ALERT_MINUTES) {
                $displayMin = max($oldestMin, $stallMin > self::PRINT_STALL_ALERT_MINUTES ? $stallMin : $oldestMin);
                $durStr = self::formatHumanDuration($displayMin);
                $title = "Máy in chưa nhận phiếu {$durStr}";
                $detail = "Kiểm tra laptop / dịch vụ in ({$pendingCnt} phiếu chờ)";
                $alert = [
                    'type' => 'print_delay',
                    'severity' => 'red',
                    'title' => $title,
                    'detail' => $detail,
                    'message' => "{$title} — {$detail}",
                    'pending_count' => $pendingCnt,
                    'minutes' => $displayMin,
                ];
            }
        }

        if ($alert !== null) {
            $label = "{$alert['title']} · {$todayCount} phiếu hôm nay";
            $printerStatus = [
                'ok' => false,
                'severity' => 'red',
                'today_count' => $todayCount,
                'max_delay_seconds' => $maxDelaySeconds,
                'pending_count' => $pendingCnt,
                'label' => $label,
            ];
        } else {
            $label = $maxDelaySeconds !== null
                ? "Máy in bình thường · {$todayCount} phiếu hôm nay, chậm nhất {$maxDelaySeconds} giây"
                : "Máy in bình thường · {$todayCount} phiếu hôm nay";
            $printerStatus = [
                'ok' => true,
                'severity' => 'green',
                'today_count' => $todayCount,
                'max_delay_seconds' => $maxDelaySeconds,
                'pending_count' => $pendingCnt,
                'label' => $label,
            ];
        }

        return [
            'alert' => $alert,
            'printer_status' => $printerStatus,
        ];
    }

    /**
     * Separate active today open sessions from stuck sessions opened before today 00:00 VN or > 12h ago (R3).
     *
     * @return array{active: \Illuminate\Support\Collection<int, object>, stuck: \Illuminate\Support\Collection<int, object>}
     */
    protected function splitOpenAndStuckSessions(iterable $openSessions, Carbon $nowVn): array
    {
        $todayStart = $nowVn->toDateString() . ' 00:00:00';
        $twelveHoursAgo = $nowVn->copy()->subHours(12)->format('Y-m-d H:i:s');

        $active = [];
        $stuck = [];
        foreach ($openSessions as $sess) {
            $openedAt = (string) ($sess->opened_at ?? '');
            if ($openedAt !== '' && ($openedAt < $todayStart || $openedAt < $twelveHoursAgo)) {
                $stuck[] = $sess;
            } else {
                $active[] = $sess;
            }
        }

        return [
            'active' => collect($active),
            'stuck' => collect($stuck),
        ];
    }

    public static function formatHumanDuration(int $minutes): string
    {
        if ($minutes >= 1440) {
            $days = intdiv($minutes, 1440);
            return "{$days} ngày";
        }
        if ($minutes >= 60) {
            $hours = intdiv($minutes, 60);
            $rem = $minutes % 60;
            return $rem > 0 ? "{$hours} giờ {$rem} phút" : "{$hours} giờ";
        }

        return max(1, $minutes) . ' phút';
    }

    /**
     * @param  array<int, object>  $sessions
     * @return array{paid: float, bills_count: int, guests: int, avg_per_bill: float, avg_per_guest: float}
     */
    protected function computeClosedMetrics(array $sessions): array
    {
        $paid = 0.0;
        $tablePaid = 0.0;
        $guests = 0;
        $count = 0;
        foreach ($sessions as $s) {
            $amt = (float) ($s->total_amount ?? 0);
            $paid += $amt;
            if (strtoupper((string) ($s->table_code ?? '')) === 'KHACHLE') {
                continue;
            }
            $tablePaid += $amt;
            $guests += max(0, (int) ($s->guest_count ?? 0));
            $count++;
        }

        return [
            'paid' => $paid,
            'bills_count' => $count,
            'guests' => $guests,
            'avg_per_bill' => $count > 0 ? $tablePaid / $count : 0.0,
            'avg_per_guest' => $guests > 0 ? $tablePaid / $guests : 0.0,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchTopItemsForDay(string $dayStart, string $dayEnd, int $limit = 5): array
    {
        return $this->fetchDayTopAndServices($dayStart, $dayEnd, $limit)['top_items'];
    }

    /**
     * @return array{top_items: array<int, array<string, mixed>>, services_today: array{count: int, revenue: float}}
     */
    protected function fetchDayTopAndServices(string $dayStart, string $dayEnd, int $limit = 5): array
    {
        $rows = DB::table('order_menus as om')
            ->join('orders as o', 'o.order_id', '=', 'om.order_id')
            ->leftJoin('bamboo_table_sessions as s', 's.id', '=', 'o.table_session_id')
            ->leftJoin('menus as m', 'm.menu_id', '=', 'om.menu_id')
            ->leftJoin('menu_categories as mc', 'mc.menu_id', '=', 'om.menu_id')
            ->leftJoin('categories as c', 'c.category_id', '=', 'mc.category_id')
            ->whereBetween('o.created_at', [$dayStart, $dayEnd])
            ->where(function ($q): void {
                $q->where('o.is_test', 0)->orWhereNull('o.is_test');
            })
            ->where(function ($q): void {
                $q->where('s.is_test', 0)->orWhereNull('s.is_test');
            })
            ->where(function ($q): void {
                $q->where('om.is_cancelled', 0)->orWhereNull('om.is_cancelled');
            })
            ->select([
                'om.order_menu_id',
                'om.menu_id',
                'om.name',
                'om.quantity',
                'om.subtotal',
                'om.printer_station as item_station',
                'm.menu_name_vi',
                'm.printer_station as menu_station',
                'c.category_id',
                'c.name as category_name',
                'c.printer_station as category_station',
            ])
            ->get();

        $seenOrderMenu = [];
        $grouped = [];
        $servicesCount = 0;
        $servicesRevenue = 0.0;
        foreach ($rows as $r) {
            if (isset($seenOrderMenu[$r->order_menu_id])) {
                continue;
            }
            $seenOrderMenu[$r->order_menu_id] = true;

            $rawName = trim((string) ($r->menu_name_vi ?: ($r->name ?? 'Món khác')));
            $name = BambooPrintService::cleanVietnameseDishName($rawName);
            $effectiveStation = BambooPrintService::resolvePrinterStation(
                (object) ['printer_station' => $r->menu_station],
                (object) ['printer_station' => $r->category_station],
                !empty($r->item_station) ? (object) ['printer_station' => $r->item_station] : null
            );
            $categoryType = $this->bestSellingService->classifyFoodOrDrink(
                $name,
                $r->category_name ?? null,
                $effectiveStation,
                $r->category_id ? (int) $r->category_id : null
            );

            $qty = max(0, (int) ($r->quantity ?? 0));
            $sub = (float) ($r->subtotal ?? 0);

            if ($categoryType === 'service' || BambooPrintService::isNonPrintableStation($effectiveStation)) {
                $servicesCount += $qty;
                $servicesRevenue += $sub;
                continue;
            }

            $key = ((int) $r->menu_id > 0) ? ('id_' . (int) $r->menu_id) : ('name_' . mb_strtolower($name, 'UTF-8'));

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'menu_id' => (int) ($r->menu_id ?? 0),
                    'name' => $name,
                    'type' => $categoryType,
                    'qty' => 0,
                    'revenue' => 0.0,
                ];
            }
            $grouped[$key]['qty'] += $qty;
            $grouped[$key]['revenue'] += $sub;
        }

        usort($grouped, static function (array $a, array $b): int {
            $revCmp = $b['revenue'] <=> $a['revenue'];
            return $revCmp !== 0 ? $revCmp : ($b['qty'] <=> $a['qty']);
        });

        return [
            'top_items' => array_slice(array_values($grouped), 0, $limit),
            'services_today' => [
                'count' => $servicesCount,
                'revenue' => round($servicesRevenue, 0),
            ],
        ];
    }

    /**
     * @return array{today: float, month: float}
     */
    protected function fetchExpenseTotals(string $today, string $monthStartDate): array
    {
        try {
            $row = DB::table('bamboo_expenses')
                ->where('is_deleted', 0)
                ->whereBetween('expense_date', [$monthStartDate, $today])
                ->selectRaw('
                    COALESCE(SUM(CASE WHEN expense_date = ? THEN total_amount ELSE 0 END), 0) as exp_today,
                    COALESCE(SUM(total_amount), 0) as exp_month
                ', [$today])
                ->first();

            return [
                'today' => (float) ($row->exp_today ?? 0),
                'month' => (float) ($row->exp_month ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['today' => 0.0, 'month' => 0.0];
        }
    }

    /**
     * @return array{count: int, amount: float}
     */
    protected function fetchVoidTotals(string $todayStart, string $todayCutoff): array
    {
        try {
            $row = DB::table('bamboo_void_logs as v')
                ->leftJoin('bamboo_table_sessions as s', 's.id', '=', 'v.table_session_id')
                ->whereBetween('v.created_at', [$todayStart, $todayCutoff])
                ->where(function ($q): void {
                    $q->where('s.is_test', 0)->orWhereNull('s.is_test');
                })
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(v.amount_cancelled), 0) as amt')
                ->first();

            return [
                'count' => (int) ($row->cnt ?? 0),
                'amount' => (float) ($row->amt ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['count' => 0, 'amount' => 0.0];
        }
    }

    /**
     * @param  array{cash: float, cash_count: int, card: float, card_count: int, bank_qr: float, bank_qr_count: int, other: float, other_count: int, total: float, bills_count: int}  $summary
     * @return array<int, array<string, mixed>>
     */
    protected function formatPaymentMix(array $summary): array
    {
        $total = $summary['total'];
        $rows = [];
        foreach (['cash', 'card', 'bank_qr', 'other'] as $key) {
            $amt = $summary[$key];
            if ($key === 'other' && $amt <= 0 && $summary['other_count'] === 0) {
                continue;
            }
            $rows[] = [
                'key' => $key,
                'label' => self::paymentGroupLabel($key),
                'amount' => round($amt, 0),
                'count' => $summary[$key . '_count'],
                'pct' => $total > 0 ? round(($amt / $total) * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, array{key: string, label: string, revenue: float, bills_count: int}>  $areaTotals
     * @return array<int, array<string, mixed>>
     */
    protected function formatAreaMix(array $areaTotals, float $totalPaid): array
    {
        $rows = [];
        foreach (['indoor', 'beach', 'walk_in', 'other'] as $key) {
            $entry = $areaTotals[$key];
            if (in_array($key, ['walk_in', 'other'], true) && $entry['revenue'] <= 0 && $entry['bills_count'] === 0) {
                continue;
            }
            $rows[] = [
                'key' => $entry['key'],
                'label' => $entry['label'],
                'revenue' => round($entry['revenue'], 0),
                'bills_count' => $entry['bills_count'],
                'pct' => $totalPaid > 0 ? round(($entry['revenue'] / $totalPaid) * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }

    public static function calcDeltaPct(float $current, float $previous): ?float
    {
        if ($previous > 0) {
            return round((($current - $previous) / $previous) * 100, 1);
        }
        if ($current == 0.0) {
            return 0.0;
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $events
     * @return array<string, array<string, mixed>>
     */
    protected function indexFestiveDates(array $events): array
    {
        $map = [];
        foreach ($events as $ev) {
            if (empty($ev['enabled'])) {
                continue;
            }
            foreach ($ev['dates'] ?? [] as $d) {
                $map[(string) $d] = $ev;
            }
        }

        return $map;
    }

    /**
     * @param  array<string, array<string, mixed>>  $festiveDatesMap
     * @return array<string, mixed>|null
     */
    protected function matchFestiveEventForDate(array $festiveDatesMap, string $date, string $time): ?array
    {
        if (!isset($festiveDatesMap[$date])) {
            return null;
        }
        $ev = $festiveDatesMap[$date];
        $start = (string) ($ev['time_start'] ?? '17:00');
        $end = (string) ($ev['time_end'] ?? '22:00');
        if ($time >= $start && $time <= $end) {
            return $ev;
        }

        return null;
    }

    /**
     * @return array{has_preorder: bool, total: float, items_count: int, items: array<int, array<string, mixed>>, has_decor: bool}
     */
    protected function parsePreorderSummary(mixed $rawJson): array
    {
        $empty = [
            'has_preorder' => false,
            'total' => 0.0,
            'items_count' => 0,
            'items' => [],
            'has_decor' => false,
        ];
        if (!is_string($rawJson) || trim($rawJson) === '') {
            return $empty;
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return $empty;
        }

        $items = [];
        $itemsCount = 0;
        foreach ((array) ($decoded['items'] ?? []) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $qty = max(1, (int) ($it['qty'] ?? 1));
            $itemsCount += $qty;
            $items[] = [
                'name' => (string) ($it['name_vi'] ?? ($it['name'] ?? ($it['name_en'] ?? 'Món đặt trước'))),
                'qty' => $qty,
                'unit_price' => isset($it['unit_price']) && is_numeric($it['unit_price']) ? (float) $it['unit_price'] : null,
            ];
        }

        $decor = $decoded['decor'] ?? false;
        $hasDecor = is_array($decor) ? !empty($decor['enabled']) : (bool) $decor;
        $total = (float) ($decoded['total'] ?? ($decoded['total_amount'] ?? 0));

        return [
            'has_preorder' => $items !== [] || $hasDecor || $total > 0,
            'total' => $total,
            'items_count' => $itemsCount,
            'items' => $items,
            'has_decor' => $hasDecor,
        ];
    }

    protected static function extractFirstName(string $fullName): string
    {
        $trimmed = trim($fullName);
        if ($trimmed === '') {
            return 'Khách';
        }
        $parts = preg_split('/\s+/u', $trimmed) ?: [$trimmed];

        return (string) ($parts[0] ?? $trimmed);
    }

    protected static function reservationStatusLabel(string $status): string
    {
        return match ($status) {
            'confirmed' => 'đã xác nhận',
            'seated' => 'đã đến',
            'cancelled' => 'huỷ',
            'no_show' => 'không đến',
            'completed' => 'hoàn tất',
            default => 'chờ xác nhận',
        };
    }

    protected static function parseVnTimestamp(string $value): int
    {
        return Carbon::parse($value, 'Asia/Ho_Chi_Minh')->timestamp;
    }

    protected function vietnameseWeekday(Carbon $dt): string
    {
        return match ($dt->dayOfWeekIso) {
            1 => 'Hai',
            2 => 'Ba',
            3 => 'Tư',
            4 => 'Năm',
            5 => 'Sáu',
            6 => 'Bảy',
            default => 'Chủ nhật',
        };
    }

    protected function vietnameseWeekdayShort(Carbon $dt): string
    {
        return match ($dt->dayOfWeekIso) {
            1 => 'T2',
            2 => 'T3',
            3 => 'T4',
            4 => 'T5',
            5 => 'T6',
            6 => 'T7',
            default => 'CN',
        };
    }
}
