<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

if (!class_exists(EventDepositService::class) && is_file(__DIR__ . '/EventDepositService.php')) {
    require_once __DIR__ . '/EventDepositService.php';
}
if (!class_exists(OwnerDashboardService::class) && is_file(__DIR__ . '/OwnerDashboardService.php')) {
    require_once __DIR__ . '/OwnerDashboardService.php';
}

use App\Http\Controllers\Bamboo\BambooSystemController;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminReservationService
{
    public const VALID_SOURCES = ['website', 'phone', 'whatsapp', 'zalo', 'walkin'];
    public const MANUAL_SOURCES = ['phone', 'whatsapp', 'zalo', 'walkin'];
    public const VALID_STATUSES = ['pending', 'confirmed', 'seated', 'completed', 'cancelled', 'no_show'];
    public const VALID_LOCALES = ['vi', 'en', 'de', 'ru', 'fr', 'ja', 'ko', 'zh'];

    public static function sourceLabel(?string $source): string
    {
        return match (strtolower(trim((string) $source))) {
            'phone' => 'Điện thoại',
            'whatsapp' => 'WhatsApp',
            'zalo' => 'Zalo',
            'walkin', 'walk-in', 'direct' => 'Trực tiếp',
            default => 'Website',
        };
    }

    public static function statusLabel(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Đã giữ bàn',
            'seated' => 'Đã đến',
            'completed' => 'Đã ăn xong',
            'cancelled' => 'Đã huỷ',
            'no_show' => 'Không đến',
            default => 'Chờ xác nhận',
        };
    }

    public static function localeLabel(?string $locale): string
    {
        return match (strtolower(trim((string) $locale))) {
            'vi' => 'Tiếng Việt',
            'en' => 'Tiếng Anh',
            'de' => 'Tiếng Đức',
            'ru' => 'Tiếng Nga',
            'fr' => 'Tiếng Pháp',
            'ja' => 'Tiếng Nhật',
            'ko' => 'Tiếng Hàn',
            'zh' => 'Tiếng Trung',
            default => 'Tiếng Anh',
        };
    }

    /**
     * Normalize any domestic or international phone to bare digit comparison keys.
     *
     * @return array{wa_digits: ?string, tail9: ?string, raw_digits: string}
     */
    public static function normalizePhoneKeys(?string $rawPhone): array
    {
        $raw = trim((string) $rawPhone);
        if ($raw === '') {
            return ['wa_digits' => null, 'tail9' => null, 'raw_digits' => ''];
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return ['wa_digits' => null, 'tail9' => null, 'raw_digits' => ''];
        }

        if (str_starts_with($digits, '00') && strlen($digits) > 4) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) >= 9 && strlen($digits) <= 11) {
            $digits = '84' . substr($digits, 1);
        }

        $waDigits = strlen($digits) >= 7 ? $digits : null;
        $tail9 = strlen($digits) >= 8 ? substr($digits, -9) : $digits;

        return [
            'wa_digits' => $waDigits,
            'tail9' => $tail9,
            'raw_digits' => $digits,
        ];
    }

    /**
     * Look up past visits for returning-guest recognition when staff types phone on manual booking.
     *
     * @return array{found: bool, visits_count: int, last_visit_ddmm: ?string, customer_name: ?string, email: ?string, locale: ?string, tier: ?string}
     */
    public function lookupGuestByPhone(string $rawPhone): array
    {
        $keys = self::normalizePhoneKeys($rawPhone);
        if ($keys['tail9'] === null || strlen($keys['tail9']) < 7) {
            return [
                'found' => false,
                'visits_count' => 0,
                'last_visit_ddmm' => null,
                'customer_name' => null,
                'email' => null,
                'locale' => null,
                'tier' => null,
            ];
        }

        $visits = 0;
        $lastDate = null;
        $bestName = null;
        $bestEmail = null;
        $bestLocale = null;
        $tier = null;

        if (Schema::hasTable('bamboo_reservations')) {
            $rows = DB::table('bamboo_reservations')
                ->where('customer_phone', '!=', '')
                ->orderByDesc('reservation_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get(['customer_name', 'customer_phone', 'customer_email', 'locale', 'status', 'reservation_date']);

            $matched = [];
            foreach ($rows as $row) {
                $rowKeys = self::normalizePhoneKeys((string) ($row->customer_phone ?? ''));
                if ($rowKeys['raw_digits'] === '') {
                    continue;
                }
                $sameExact = ($keys['wa_digits'] !== null && $rowKeys['wa_digits'] === $keys['wa_digits']);
                $sameTail = ($rowKeys['tail9'] === $keys['tail9']);
                if (!$sameExact && !$sameTail) {
                    continue;
                }
                $matched[] = $row;
            }

            foreach ($matched as $m) {
                $st = strtolower((string) ($m->status ?? ''));
                if (in_array($st, ['cancelled', 'no_show'], true)) {
                    continue;
                }
                if ($bestName === null && trim((string) ($m->customer_name ?? '')) !== '') {
                    $bestName = trim((string) $m->customer_name);
                }
                if ($bestEmail === null && trim((string) ($m->customer_email ?? '')) !== '') {
                    $bestEmail = trim((string) $m->customer_email);
                }
                if ($bestLocale === null && in_array(strtolower((string) ($m->locale ?? '')), self::VALID_LOCALES, true)) {
                    $bestLocale = strtolower((string) $m->locale);
                }
                if (in_array($st, ['seated', 'completed', 'confirmed'], true)) {
                    $visits++;
                    if ($lastDate === null && !empty($m->reservation_date)) {
                        $lastDate = (string) $m->reservation_date;
                    }
                }
            }
        }

        if (Schema::hasTable('bamboo_customers')) {
            $vipRows = DB::table('bamboo_customers')->get(['name', 'phone', 'email', 'tier', 'visits_count', 'updated_at']);
            foreach ($vipRows as $vip) {
                $vKeys = self::normalizePhoneKeys((string) ($vip->phone ?? ''));
                if ($vKeys['raw_digits'] === '') {
                    continue;
                }
                if ($vKeys['wa_digits'] === $keys['wa_digits'] || $vKeys['tail9'] === $keys['tail9']) {
                    $vipVisits = (int) ($vip->visits_count ?? 0);
                    if ($vipVisits > $visits) {
                        $visits = $vipVisits;
                    }
                    if ($bestName === null && !empty($vip->name)) {
                        $bestName = (string) $vip->name;
                    }
                    if ($bestEmail === null && !empty($vip->email)) {
                        $bestEmail = (string) $vip->email;
                    }
                    $tier = (string) ($vip->tier ?? null);
                    if ($lastDate === null && !empty($vip->updated_at)) {
                        $lastDate = substr((string) $vip->updated_at, 0, 10);
                    }
                    break;
                }
            }
        }

        $lastDdMm = null;
        if ($lastDate !== null && preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $lastDate, $m)) {
            $lastDdMm = "{$m[2]}/{$m[1]}";
        }

        return [
            'found' => $visits > 0 || $bestName !== null,
            'visits_count' => $visits,
            'last_visit_ddmm' => $lastDdMm,
            'customer_name' => $bestName,
            'email' => $bestEmail,
            'locale' => $bestLocale,
            'tier' => $tier,
        ];
    }

    /**
     * Tables free in requested zone at $date $time:
     * - not assigned to another confirmed/seated booking on $date within ±2 h (±120 min)
     * - for today, not currently occupied in POS (open/billing session)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFreeTablesForSlot(
        string $date,
        string $time,
        ?string $zone = null,
        ?int $excludeReservationId = null,
        ?CarbonInterface $now = null
    ): array {
        if (!Schema::hasTable('dining_tables')) {
            return [];
        }

        $nowVn = $now ? $now->copy()->timezone('Asia/Ho_Chi_Minh') : Carbon::now('Asia/Ho_Chi_Minh');
        $todayVn = $nowVn->toDateString();

        $tablesQ = DB::table('dining_tables')->where('table_code', '!=', 'KHACHLE')->orderBy('priority')->orderBy('id');
        if (Schema::hasColumn('dining_tables', 'is_enabled')) {
            $tablesQ->where('is_enabled', 1);
        }
        $zoneNorm = $zone === 'beach_sunset' ? 'beach' : $zone;
        if (in_array($zoneNorm, ['indoor', 'beach'], true) && Schema::hasColumn('dining_tables', 'zone_code')) {
            $tablesQ->where('zone_code', $zoneNorm);
        }
        $tables = $tablesQ->get();

        $blockedTableIds = [];
        $slotMins = self::timeToMinutes($time);

        if (Schema::hasTable('bamboo_reservations') && $date !== '') {
            $dayBookings = DB::table('bamboo_reservations')
                ->where('reservation_date', $date)
                ->whereIn('status', ['confirmed', 'seated'])
                ->whereNotNull('assigned_table_id')
                ->when($excludeReservationId !== null && $excludeReservationId > 0, fn ($q) => $q->where('id', '!=', $excludeReservationId))
                ->get(['assigned_table_id', 'reservation_time']);

            foreach ($dayBookings as $b) {
                $tId = (int) ($b->assigned_table_id ?? 0);
                if ($tId <= 0) {
                    continue;
                }
                $bMins = self::timeToMinutes((string) ($b->reservation_time ?? '18:30'));
                if (abs($slotMins - $bMins) <= 120) {
                    $blockedTableIds[$tId] = true;
                }
            }
        }

        if ($date === $todayVn && Schema::hasTable('bamboo_table_sessions')) {
            $occupiedIds = DB::table('bamboo_table_sessions')
                ->whereIn('status', ['open', 'billing'])
                ->pluck('dining_table_id')
                ->all();
            foreach ($occupiedIds as $occId) {
                $blockedTableIds[(int) $occId] = true;
            }
        }

        $free = [];
        foreach ($tables as $t) {
            $tId = (int) $t->id;
            if (isset($blockedTableIds[$tId])) {
                continue;
            }
            $code = (string) ($t->table_code ?? '');
            $name = (string) ($t->name ?? ($code ?: "Bàn {$tId}"));
            $short = self::shortTableLabel($name, $code);
            $free[] = [
                'id' => $tId,
                'name' => $name,
                'short' => $short,
                'table_code' => $code,
                'zone_code' => (string) ($t->zone_code ?? 'indoor'),
                'zone_name' => (string) ($t->zone_name ?? (($t->zone_code ?? '') === 'beach' ? 'Bãi cát' : 'Nhà tre')),
                'capacity' => (int) ($t->capacity ?? 4),
            ];
        }

        return $free;
    }

    public static function shortTableLabel(string $name, string $code = ''): string
    {
        if (preg_match('/\b([AB]\d{1,2})\b/i', $name, $m)) {
            return strtoupper($m[1]);
        }
        $clean = trim(preg_replace('/^Bàn\s+/iu', '', $name) ?? $name);
        if ($clean !== '') {
            return $clean;
        }

        return $code !== '' ? strtoupper($code) : $name;
    }

    public static function timeToMinutes(string $hhmm): int
    {
        if (preg_match('/^(\d{1,2}):(\d{2})/', trim($hhmm), $m)) {
            return ((int) $m[1] * 60) + (int) $m[2];
        }

        return 18 * 60 + 30;
    }

    public static function humanDuration(?string $createdAt, CarbonInterface $nowVn): ?string
    {
        if (empty($createdAt)) {
            return null;
        }
        try {
            $created = Carbon::parse($createdAt, 'Asia/Ho_Chi_Minh');
            $mins = max(1, (int) floor(($nowVn->timestamp - $created->timestamp) / 60));
            if ($mins < 60) {
                return "{$mins} phút";
            }
            $hrs = intdiv($mins, 60);
            $rem = $mins % 60;
            if ($hrs < 24) {
                return $rem > 0 ? "{$hrs} giờ {$rem} phút" : "{$hrs} giờ";
            }
            $days = intdiv($hrs, 24);
            $remHrs = $hrs % 24;

            return $remHrs > 0 ? "{$days} ngày {$remHrs} giờ" : "{$days} ngày";
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resolve primary green CTA for a booking card/detail sheet per §C3.
     *
     * @return array{key: string, card_label: string, detail_label: string, style: string, pos_url: ?string}
     */
    public static function resolvePrimaryAction(object $r, CarbonInterface $nowVn, ?string $tableShort = null): array
    {
        $status = strtolower((string) ($r->status ?? 'pending'));
        $depRequired = (int) ($r->deposit_required ?? 0) === 1;
        $depStatus = strtolower((string) ($r->deposit_status ?? 'exempt'));
        $assignedTableId = (int) ($r->assigned_table_id ?? 0);
        $posUrl = $assignedTableId > 0 ? ('/pos-app?table_id=' . $assignedTableId) : '/pos-app';

        if ($status === 'pending') {
            $detailLabel = ($assignedTableId > 0 && $tableShort)
                ? "Xác nhận bàn {$tableShort} + nhắn WhatsApp"
                : 'Xác nhận + nhắn WhatsApp';
            return [
                'key' => 'confirm_wa',
                'card_label' => 'Xác nhận + WhatsApp',
                'detail_label' => $detailLabel,
                'style' => 'green',
                'pos_url' => null,
            ];
        }

        if ($status === 'confirmed' && $depRequired && $depStatus !== 'paid') {
            return [
                'key' => 'confirm_deposit',
                'card_label' => 'Đã nhận cọc',
                'detail_label' => 'Đã nhận cọc',
                'style' => 'teal',
                'pos_url' => null,
            ];
        }

        if ($status === 'confirmed') {
            if ($assignedTableId <= 0) {
                return [
                    'key' => 'assign_table',
                    'card_label' => 'Gán bàn',
                    'detail_label' => 'Gán bàn',
                    'style' => 'teal',
                    'pos_url' => null,
                ];
            }

            $slotStr = trim((string) ($r->reservation_date ?? '')) . ' ' . substr((string) ($r->reservation_time ?? '18:30'), 0, 5);
            $arrivingOrDue = false;
            try {
                $slotDt = Carbon::createFromFormat('Y-m-d H:i', $slotStr, 'Asia/Ho_Chi_Minh');
                $arrivingOrDue = $nowVn->timestamp >= ($slotDt->timestamp - 1800);
            } catch (\Throwable $e) {
                $arrivingOrDue = false;
            }

            if ($arrivingOrDue) {
                return [
                    'key' => 'mark_seated',
                    'card_label' => 'Khách đã đến',
                    'detail_label' => "Khách đã đến (mở {$tableShort} trên POS)",
                    'style' => 'green',
                    'pos_url' => $posUrl,
                ];
            }

            return [
                'key' => 'none',
                'card_label' => '',
                'detail_label' => '',
                'style' => 'secondary',
                'pos_url' => null,
            ];
        }

        if (in_array($status, ['seated', 'completed'], true)) {
            return [
                'key' => 'send_thank_you',
                'card_label' => 'Gửi thư cảm ơn',
                'detail_label' => 'Gửi thư cảm ơn',
                'style' => 'green',
                'pos_url' => $status === 'seated' ? $posUrl : null,
            ];
        }

        return [
            'key' => 'none',
            'card_label' => '',
            'detail_label' => '',
            'style' => 'secondary',
            'pos_url' => null,
        ];
    }

    /**
     * Evaluate whether a booking belongs in "Cần xử lý" block (§B5).
     */
    public static function needsAction(object $r, CarbonInterface $nowVn): bool
    {
        $status = strtolower((string) ($r->status ?? 'pending'));
        if ($status === 'pending') {
            return true;
        }
        if ($status !== 'confirmed') {
            return false;
        }
        if ((int) ($r->deposit_required ?? 0) === 1 && strtolower((string) ($r->deposit_status ?? 'pending')) !== 'paid') {
            return true;
        }
        if (empty($r->assigned_table_id)) {
            try {
                $slotStr = trim((string) ($r->reservation_date ?? '')) . ' ' . substr((string) ($r->reservation_time ?? '18:30'), 0, 5);
                $slotDt = Carbon::createFromFormat('Y-m-d H:i', $slotStr, 'Asia/Ho_Chi_Minh');
                $diff = $slotDt->timestamp - $nowVn->timestamp;
                if ($diff <= 10800 && $diff >= -7200) {
                    return true;
                }
            } catch (\Throwable $e) {
            }
        }

        return false;
    }

    /**
     * Build preset message strings (Nhắn mẫu) matching existing CMS templates (§C6).
     *
     * @return array<string, string>
     */
    public static function buildQuickMessageTemplates(object $r, ?string $tableName = null): array
    {
        $name = (string) ($r->customer_name ?? 'Quý khách');
        $date = !empty($r->reservation_date) ? date('d/m/Y', strtotime((string) $r->reservation_date)) : '';
        $time = substr((string) ($r->reservation_time ?? '18:30'), 0, 5);
        $dep = number_format((float) ($r->deposit_amount ?? 0), 0, ',', '.');
        $tblSuffix = $tableName ? " ({$tableName})" : '';

        return [
            'deposit' => "Dạ chào {$name}, Bamboo Restaurant đã nhận được tiền cọc {$dep}đ giữ bàn{$tblSuffix} lúc {$time} ngày {$date}. Hẹn gặp Quý khách tại bãi biển Ông Lang ạ!",
            'reminder' => "Dạ chào {$name}, Bamboo Restaurant xin nhắc lịch đặt bàn{$tblSuffix} hôm nay lúc {$time}. Bàn của Quý khách đã sẵn sàng đón hoàng hôn Phú Quốc!",
            'location' => "Dạ chào {$name}, đây là vị trí Bamboo Restaurant (Hẻm Dinh Bà, Bãi biển Ông Lang, Phú Quốc): https://maps.app.goo.gl/RZxp8UF62TWE6ovq9",
            'english' => "Dear {$name}, thank you for booking at Bamboo Restaurant Phu Quoc! Your table{$tblSuffix} is confirmed for {$time} on {$date}. Map: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9",
        ];
    }

    /**
     * Hydrate a single bamboo_reservations row with computed UI fields, free tables, preorder & contact URLs.
     *
     * @param  Collection<int, object>|array<int, object>  $tables
     * @return array<string, mixed>
     */
    public function hydrateBooking(
        object $r,
        Collection|array $tables,
        BambooSystemController $sys,
        CarbonInterface $nowVn,
        bool $withFreeTables = false
    ): array {
        $tablesById = [];
        foreach ($tables as $t) {
            $tablesById[(int) $t->id] = $t;
        }

        $assignedId = (int) ($r->assigned_table_id ?? 0);
        $tbl = $assignedId > 0 ? ($tablesById[$assignedId] ?? null) : null;
        $tableShort = $tbl ? self::shortTableLabel((string) $tbl->name, (string) ($tbl->table_code ?? '')) : null;
        $tableName = $tbl ? (string) $tbl->name : null;

        $status = strtolower((string) ($r->status ?? 'pending'));
        $source = strtolower(trim((string) ($r->source ?? 'website'))) ?: 'website';
        $guests = max(1, (int) ($r->guest_count ?? 1));
        $adults = $r->adults !== null ? max(0, (int) $r->adults) : $guests;
        $kids = max(0, (int) ($r->kids ?? 0));
        $time = substr((string) ($r->reservation_time ?? '18:30'), 0, 5);
        $rawZone = strtolower(trim((string) ($r->preferred_zone ?? 'beach')));
        $zone = match ($rawZone) {
            'beach', 'beach_sunset' => 'beach',
            'indoor' => 'indoor',
            default => $rawZone !== '' ? $rawZone : 'beach',
        };

        $preorder = null;
        $preorderItems = [];
        $preorderTotal = 0.0;
        $hasDecor = false;
        if (!empty($r->preorder_json) && is_string($r->preorder_json)) {
            $decoded = json_decode($r->preorder_json, true);
            if (is_array($decoded)) {
                $preorder = $decoded;
                foreach ((array) ($decoded['items'] ?? []) as $it) {
                    if (!is_array($it)) {
                        continue;
                    }
                    $qty = max(1, (int) ($it['qty'] ?? 1));
                    $unitPrice = (float) ($it['unit_price'] ?? 0);
                    $preorderItems[] = [
                        'name' => (string) ($it['name_vi'] ?? $it['name'] ?? 'Món'),
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'subtotal' => $unitPrice * $qty,
                    ];
                }
                $preorderTotal = (float) ($decoded['total'] ?? ($decoded['total_amount'] ?? 0));
                $hasDecor = !empty($decoded['decor']['enabled']);
            }
        }

        $locale = strtolower(trim((string) ($r->locale ?? '')));
        if (!in_array($locale, self::VALID_LOCALES, true)) {
            $locale = $sys->detectCustomerLocale((string) ($r->customer_phone ?? ''), (string) ($r->notes ?? ''));
        }

        $waPayload = $sys->buildReservationWhatsAppConfirmPayload($r);
        $rawPhone = trim((string) ($r->customer_phone ?? ''));
        $telDigits = preg_replace('/[^\d+]/', '', $rawPhone) ?? '';
        $phoneKeys = self::normalizePhoneKeys($rawPhone);
        $waDigits = $phoneKeys['wa_digits'];

        $waitingHuman = $status === 'pending' ? self::humanDuration((string) ($r->created_at ?? ''), $nowVn) : null;
        $primaryAction = self::resolvePrimaryAction($r, $nowVn, $tableShort);
        $needsAction = self::needsAction($r, $nowVn);

        $date = (string) ($r->reservation_date ?? '');
        $dateDdMm = preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $date, $dm) ? "{$dm[2]}/{$dm[1]}" : $date;
        $todayVn = $nowVn->toDateString();
        $dayTitleSuffix = $date === $todayVn ? 'hôm nay' : $dateDdMm;

        $emailSentLabel = 'Email xác nhận: chưa gửi';
        if (!empty($r->confirmation_email_sent_at)) {
            $emailSentLabel = 'Email xác nhận đã gửi ' . Carbon::parse((string) $r->confirmation_email_sent_at, 'Asia/Ho_Chi_Minh')->format('H:i d/m');
        } elseif (!empty($r->email_notified_at)) {
            $emailSentLabel = 'Email tiếp nhận đã gửi ' . Carbon::parse((string) $r->email_notified_at, 'Asia/Ho_Chi_Minh')->format('H:i d/m');
        } elseif (empty($r->customer_email)) {
            $emailSentLabel = 'Email: khách không để lại email';
        }

        $waSentLabel = 'WhatsApp: chưa nhắn';
        if (!empty($r->whatsapp_opened_at)) {
            $waSentLabel = 'WhatsApp: đã mở ' . Carbon::parse((string) $r->whatsapp_opened_at, 'Asia/Ho_Chi_Minh')->format('H:i d/m');
        }

        $isTest = OwnerDashboardService::isTestReservation($r)
            || stripos((string) ($r->reservation_code ?? ''), 'TEST') !== false;

        $result = [
            'id' => (int) $r->id,
            'code' => (string) ($r->reservation_code ?? ''),
            'customer_name' => (string) ($r->customer_name ?? ''),
            'first_name' => trim(explode(' ', trim((string) ($r->customer_name ?? '')))[0] ?? ''),
            'customer_phone' => $rawPhone,
            'customer_email' => (string) ($r->customer_email ?? ''),
            'tel_url' => $telDigits !== '' ? ('tel:' . $telDigits) : null,
            'wa_digits' => $waDigits,
            'whatsapp_url' => $waPayload['url'] ?? null,
            'whatsapp_note' => $waPayload['notice'] ?? null,
            'locale' => $locale,
            'locale_upper' => strtoupper($locale),
            'locale_label' => self::localeLabel($locale),
            'date' => $date,
            'date_ddmm' => $dateDdMm,
            'day_title_suffix' => $dayTitleSuffix,
            'time' => $time,
            'guests' => $guests,
            'adults' => $adults,
            'kids' => $kids,
            'preferred_zone' => $zone,
            'zone_label' => $zone === 'beach' ? 'Bãi cát' : 'Nhà tre',
            'assigned_table_id' => $assignedId > 0 ? $assignedId : null,
            'table_name' => $tableName,
            'table_short' => $tableShort,
            'status' => $status,
            'status_label' => self::statusLabel($status),
            'source' => $source,
            'source_label' => self::sourceLabel($source),
            'waiting_human' => $waitingHuman,
            'deposit_required' => (int) ($r->deposit_required ?? 0) === 1,
            'deposit_amount' => (float) ($r->deposit_amount ?? 0),
            'deposit_status' => (string) ($r->deposit_status ?? 'exempt'),
            'deposit_reason' => (string) ($r->deposit_reason ?? ''),
            'has_preorder' => $preorderItems !== [] || $hasDecor || $preorderTotal > 0,
            'preorder_items' => $preorderItems,
            'preorder_total' => $preorderTotal,
            'has_decor' => $hasDecor,
            'notes' => (string) ($r->notes ?? ''),
            'email_sent_label' => $emailSentLabel,
            'whatsapp_sent_label' => $waSentLabel,
            'thank_you_sent_at' => $r->thank_you_sent_at ?? null,
            'needs_action' => $needsAction,
            'primary_action' => $primaryAction,
            'templates' => self::buildQuickMessageTemplates($r, $tableShort),
            'is_test' => $isTest,
            'created_at' => (string) ($r->created_at ?? ''),
        ];

        if ($withFreeTables) {
            $result['free_tables'] = $this->getFreeTablesForSlot($date, $time, $zone, (int) $r->id, $nowVn);
        }

        return $result;
    }

    /**
     * Build 14-day strip + active day list + past list + festive date map.
     *
     * @param  array<string, string>  $cms
     * @return array<string, mixed>
     */
    public function buildAdminBookingsPayload(
        BambooSystemController $sys,
        array $cms,
        ?string $selectedDate = null,
        string $search = '',
        string $statusFilter = 'all',
        ?CarbonInterface $now = null
    ): array {
        $nowVn = $now ? $now->copy()->timezone('Asia/Ho_Chi_Minh') : Carbon::now('Asia/Ho_Chi_Minh');
        $todayVn = $nowVn->toDateString();
        $selectedDate = ($selectedDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) ? $selectedDate : $todayVn;
        $end14 = $nowVn->copy()->addDays(13)->toDateString();

        $events = EventDepositService::parseEvents($cms['deposit_events_json'] ?? null);
        $festiveMap = [];
        foreach ($events as $ev) {
            if (empty($ev['enabled'])) {
                continue;
            }
            foreach ((array) ($ev['dates'] ?? []) as $d) {
                $festiveMap[(string) $d] = $ev;
            }
        }

        $tables = Schema::hasTable('dining_tables')
            ? DB::table('dining_tables')->where('table_code', '!=', 'KHACHLE')->orderBy('priority')->orderBy('id')->get()
            : collect();

        $allUpcomingRows = Schema::hasTable('bamboo_reservations')
            ? DB::table('bamboo_reservations')
                ->where('reservation_date', '>=', $todayVn)
                ->orderBy('reservation_date')
                ->orderBy('reservation_time')
                ->orderBy('id')
                ->get()
            : collect();

        // Count per day for 14-day strip (excluding cancelled/no_show? Show total active, or all non-cancelled — let's count all non-cancelled so staff see real load!)
        $countsByDate = [];
        foreach ($allUpcomingRows as $r) {
            $d = (string) ($r->reservation_date ?? '');
            if (!isset($countsByDate[$d])) {
                $countsByDate[$d] = 0;
            }
            if (!in_array(strtolower((string) ($r->status ?? '')), ['cancelled', 'no_show'], true)) {
                $countsByDate[$d]++;
            }
        }

        $dayStrip = [];
        for ($i = 0; $i < 14; $i++) {
            $dt = $nowVn->copy()->addDays($i);
            $dStr = $dt->toDateString();
            $weekdayMap = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
            $isFestive = isset($festiveMap[$dStr]);
            $label = $i === 0 ? 'Hôm nay' : (($isFestive ? '🎄 ' : $weekdayMap[$dt->dayOfWeekIso] . ' ') . $dt->format('d/m'));
            $dayStrip[] = [
                'date' => $dStr,
                'label' => $label,
                'count' => $countsByDate[$dStr] ?? 0,
                'is_today' => $i === 0,
                'is_festive' => $isFestive,
                'festive_name' => $festiveMap[$dStr]['name'] ?? null,
            ];
        }

        $searchNorm = mb_strtolower(trim($search), 'UTF-8');
        $searchCode = ltrim(strtoupper(trim($search)), '#');

        // When searching across all dates: pull matching rows across all dates
        if ($searchNorm !== '') {
            $matchingRows = Schema::hasTable('bamboo_reservations')
                ? DB::table('bamboo_reservations')
                    ->where(function ($q) use ($searchNorm, $searchCode): void {
                        $q->whereRaw('LOWER(customer_name) LIKE ?', ["%{$searchNorm}%"])
                            ->orWhere('customer_phone', 'LIKE', "%{$searchNorm}%")
                            ->orWhereRaw('UPPER(reservation_code) LIKE ?', ["%{$searchCode}%"]);
                    })
                    ->orderByDesc('reservation_date')
                    ->orderBy('reservation_time')
                    ->limit(100)
                    ->get()
                : collect();
            $dayBookings = $matchingRows->map(fn ($r) => $this->hydrateBooking($r, $tables, $sys, $nowVn, true))->values()->all();
        } else {
            $selectedRows = $selectedDate >= $todayVn
                ? $allUpcomingRows->where('reservation_date', $selectedDate)->values()
                : (Schema::hasTable('bamboo_reservations')
                    ? DB::table('bamboo_reservations')->where('reservation_date', $selectedDate)->orderBy('reservation_time')->orderBy('id')->get()
                    : collect());
            $dayBookings = $selectedRows->map(fn ($r) => $this->hydrateBooking($r, $tables, $sys, $nowVn, true))->values()->all();
        }

        // Compute day summary & chip counts before statusFilter
        $summaryGuests = 0;
        $summaryPending = 0;
        $summaryDepositPending = 0;
        $beachGuests = 0;
        $indoorGuests = 0;
        $chipCounts = [
            'all' => count($dayBookings),
            'pending' => 0,
            'confirmed' => 0,
            'seated' => 0,
            'cancelled_noshow' => 0,
        ];

        foreach ($dayBookings as $b) {
            $st = $b['status'];
            if (!in_array($st, ['cancelled', 'no_show'], true)) {
                $summaryGuests += (int) $b['guests'];
                if ($b['preferred_zone'] === 'beach') {
                    $beachGuests += (int) $b['guests'];
                } else {
                    $indoorGuests += (int) $b['guests'];
                }
            }
            if ($st === 'pending') {
                $summaryPending++;
                $chipCounts['pending']++;
            } elseif ($st === 'confirmed') {
                $chipCounts['confirmed']++;
                if ($b['deposit_required'] && $b['deposit_status'] !== 'paid') {
                    $summaryDepositPending++;
                }
            } elseif (in_array($st, ['seated', 'completed'], true)) {
                $chipCounts['seated']++;
            } elseif (in_array($st, ['cancelled', 'no_show'], true)) {
                $chipCounts['cancelled_noshow']++;
            }
        }

        $filteredBookings = array_values(array_filter($dayBookings, static function (array $b) use ($statusFilter): bool {
            $st = $b['status'];
            return match ($statusFilter) {
                'pending' => $st === 'pending',
                'confirmed' => $st === 'confirmed',
                'seated' => in_array($st, ['seated', 'completed'], true),
                'cancelled_noshow' => in_array($st, ['cancelled', 'no_show'], true),
                default => true,
            };
        }));

        $needsActionList = array_values(array_filter($filteredBookings, static fn (array $b): bool => !empty($b['needs_action'])));
        $timelineList = $filteredBookings;

        // Past bookings for "Lịch sử & gửi thư cảm ơn"
        $pastRows = Schema::hasTable('bamboo_reservations')
            ? DB::table('bamboo_reservations')
                ->where(function ($q) use ($todayVn): void {
                    $q->where('reservation_date', '<', $todayVn)
                        ->orWhereIn('status', ['seated', 'completed']);
                })
                ->orderByDesc('reservation_date')
                ->orderByDesc('reservation_time')
                ->limit(100)
                ->get()
            : collect();
        $pastBookings = $pastRows->map(fn ($r) => $this->hydrateBooking($r, $tables, $sys, $nowVn, false))->values()->all();

        // Format selected day header
        $selCarbon = Carbon::createFromFormat('Y-m-d', $selectedDate, 'Asia/Ho_Chi_Minh');
        $dayHeader = $selectedDate === $todayVn ? 'Hôm nay theo giờ' : ('Ngày ' . $selCarbon->format('d/m') . ' theo giờ');

        return [
            'today' => $todayVn,
            'selected_date' => $selectedDate,
            'day_header' => $dayHeader,
            'search' => $search,
            'status_filter' => $statusFilter,
            'day_strip' => $dayStrip,
            'festive_events' => $events,
            'festive_dates' => array_keys($festiveMap),
            'summary' => [
                'guests' => $summaryGuests,
                'pending' => $summaryPending,
                'deposit_pending' => $summaryDepositPending,
                'beach_guests' => $beachGuests,
                'indoor_guests' => $indoorGuests,
                'guests_label' => $selectedDate === $todayVn ? 'khách hôm nay' : 'khách ngày chọn',
            ],
            'chip_counts' => $chipCounts,
            'needs_action' => $needsActionList,
            'timeline' => $timelineList,
            'past_bookings' => $pastBookings,
            'tables' => $tables->map(fn ($t) => [
                'id' => (int) $t->id,
                'name' => (string) $t->name,
                'short' => self::shortTableLabel((string) $t->name, (string) ($t->table_code ?? '')),
                'zone_code' => (string) ($t->zone_code ?? 'indoor'),
                'zone_name' => (string) ($t->zone_name ?? ''),
                'capacity' => (int) ($t->capacity ?? 4),
            ])->values()->all(),
        ];
    }
}
