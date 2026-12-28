<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class BambooPrintService
{
    /**
     * Resolve effective printer station using one consistent rule across every POS/KDS/Report path:
     * 1. Order line snapshot printer_station if explicitly non-printable ('none'/'service'/'no_print')
     * 2. Category printer_station === 'none' (service/no-print category ALWAYS wins over menu & stale DB default 'kitchen')
     * 3. Order line snapshot printer_station if set
     * 4. Menu printer_station if set
     * 5. Category printer_station if set
     * 6. Fallback 'kitchen'
     */
    public static function resolvePrinterStation(?object $menuRow = null, ?object $categoryRow = null, ?object $itemRow = null): string
    {
        $itemSt = $itemRow ? strtolower(trim((string) ($itemRow->printer_station ?? ''))) : '';
        if (in_array($itemSt, ['none', 'service', 'no_print'], true)) {
            return 'none';
        }

        $catSt = $categoryRow ? strtolower(trim((string) ($categoryRow->printer_station ?? ($categoryRow->category_station ?? '')))) : '';
        if (in_array($catSt, ['none', 'service', 'no_print'], true)) {
            return 'none';
        }

        if ($itemSt !== '') {
            return $itemSt;
        }

        $menuSt = $menuRow ? strtolower(trim((string) ($menuRow->printer_station ?? ($menuRow->menu_station ?? '')))) : '';
        if ($menuSt !== '') {
            return in_array($menuSt, ['none', 'service', 'no_print'], true) ? 'none' : $menuSt;
        }

        if ($catSt !== '') {
            return $catSt;
        }

        return 'kitchen';
    }

    /**
     * Orders that already have a kitchen / bar ticket. Void slips do not count: they are not order tickets.
     *
     * @param  array<int, int|string>  $orderIds
     * @return array<int, true>
     */
    public static function ticketedOrderIds(array $orderIds): array
    {
        if ($orderIds === [] || !Schema::hasTable('bamboo_print_jobs')) {
            return [];
        }

        $query = DB::table('bamboo_print_jobs')
            ->whereIn('order_id', $orderIds)
            ->whereIn('station', ['kitchen', 'bar']);

        if (Schema::hasColumn('bamboo_print_jobs', 'job_type')) {
            $query->where(function ($q): void {
                $q->whereNull('job_type')->orWhere('job_type', '!=', 'void_station_ticket');
            });
        }

        return $query->distinct()->pluck('order_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }

    public const RASTER_ESC_POS_LANGS = ['ru', 'ja', 'ko', 'zh'];

    public static function isNonPrintableStation(?string $station): bool
    {
        return in_array(strtolower(trim((string) $station)), ['none', 'service', 'no_print'], true);
    }

    /**
     * Whole-word service detection for custom items and reports ("ghế", "sunbed", "sup", "massage", "khăn").
     * Strictly uses Unicode letter boundaries without accent-stripping so "Nem rán" / "Súp cua" never match.
     */
    public static function isServiceKeywordMatch(string $name): bool
    {
        $clean = trim($name);
        if ($clean === '') {
            return false;
        }
        return (bool) preg_match('/(?<!\p{L})(?:ghế|sunbed|sup|massage|khăn)(?!\p{L})/iu', $clean);
    }

    public static function cleanVietnameseDishName(string $name): string
    {
        $clean = trim($name);
        if (str_contains($clean, ' / ')) {
            $clean = trim(explode(' / ', $clean, 2)[0]);
        }
        $clean = preg_replace('/\s*\((?:depend\s+on\s+price|thời\s*giá|thoi\s*gia)\)\s*/iu', ' ', $clean);
        $clean = trim(preg_replace('/\s{2,}/u', ' ', (string) $clean));

        $viOverrides = [
            'Coconut with Rum' => 'Dừa Tươi Pha Rượu Rum',
            'Whisky Coconut Coffee' => 'Cà Phê Dừa Pha Whisky',
            'Bailey Coconut Coffee' => 'Cà Phê Dừa Pha Baileys',
            'Coca-Cola / Sprite / Soda' => 'Nước Ngọt Coca / Sprite / Soda',
        ];
        return $viOverrides[$clean] ?? $clean;
    }

    public static function cleanEnglishDishName(string $name): string
    {
        $clean = trim($name);
        if (str_contains($clean, ' / ')) {
            $parts = explode(' / ', $clean, 2);
            $clean = trim($parts[1] ?? $parts[0]);
        }
        $clean = preg_replace('/\s*\((?:depend\s+on\s+price|thời\s*giá|thoi\s*gia)\)\s*/iu', ' ', $clean);
        return trim(preg_replace('/\s{2,}/u', ' ', (string) $clean));
    }

    /**
     * Get the primary active printer configured for a station (kitchen, bar, cashier).
     */
    public function getStationPrinter(string $station): ?object
    {
        if (!Schema::hasTable('bamboo_printers')) {
            return null;
        }

        // 1. Look for a printer explicitly assigned to this station
        $printer = DB::table('bamboo_printers')
            ->where('station', $station)
            ->where('is_enabled', 1)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        // 2. If no dedicated printer for this station, fall back to any active default printer (e.g. "Máy In tổng")
        if (!$printer) {
            $printer = DB::table('bamboo_printers')
                ->where('is_enabled', 1)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();
        }

        return $printer;
    }

    /**
     * Automatically split an order into Kitchen Ticket and/or Bar Ticket print jobs
     * and route each job to the configured Kitchen Printer or Bar Printer.
     */
    public function routeOrderPrintJobs(
        int $orderId,
        ?int $diningTableId,
        string $tableLabel,
        string $zoneName,
        int $roundNumber,
        array $items,
        string $orderSource = 'qr',
        ?string $orderNote = null,
        string $paperWidth = '80mm',
        string|int|null $targetPrinter = 'all',
        ?int $guestCount = null
    ): array {
        $sess = null;
        if ($diningTableId) {
            $sess = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $diningTableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();
        }
        if ($guestCount === null && $sess) {
            $guestCount = (int) $sess->guest_count;
        }
        $guestCount = max(1, (int) ($guestCount ?: 1));

        $orderRow = $orderId > 0 ? DB::table('orders')->where('order_id', $orderId)->first() : null;
        $tableOpenedAtDisplay = ($sess && !empty($sess->opened_at))
            ? \Carbon\Carbon::parse((string) $sess->opened_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i (d/m/Y)')
            : now()->timezone('Asia/Ho_Chi_Minh')->format('H:i (d/m/Y)');
        $orderConfirmedAtDisplay = ($orderRow && !empty($orderRow->created_at))
            ? \Carbon\Carbon::parse((string) $orderRow->created_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i:s (d/m/Y)')
            : now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s (d/m/Y)');

        $target = (string) ($targetPrinter ?: 'all');
        $kitchenItems = [];
        $barItems = [];
        $printableItems = [];

        foreach ($items as $item) {
            $mId = (int) ($item['menu_id'] ?? 0);
            $rawVi = (string) ($item['name_vi'] ?? $item['name'] ?? 'Món');
            $cleanVi = $this->translateDishName($mId, $rawVi, 'vi');
            $item['name_vi'] = $cleanVi;
            $item['name'] = $cleanVi;

            $station = strtolower(trim((string) ($item['printer_station'] ?? 'kitchen')));
            if (in_array($station, ['none', 'service', 'no_print'], true)) {
                // Dịch vụ / món không cần chế biến: bỏ qua hoàn toàn việc in phiếu Bếp/Bar
                continue;
            }
            $printableItems[] = $item;
            if ($station === 'bar') {
                $barItems[] = $item;
            } else {
                $kitchenItems[] = $item;
            }
        }

        if (empty($printableItems)) {
            return [];
        }

        $createdJobs = [];

        // 1. If target is a specific printer ID
        if (is_numeric($target) && (int) $target > 0) {
            $specificPrinter = Schema::hasTable('bamboo_printers')
                ? DB::table('bamboo_printers')->where('id', (int) $target)->first()
                : null;
            if ($specificPrinter) {
                $pPaper = $specificPrinter->paper_width ?? $paperWidth;
                $pConn = $specificPrinter->connection_type ?? 'lan';
                $pTarget = !empty($specificPrinter?->ip_address)
                    ? ($specificPrinter->ip_address . ':' . ($specificPrinter->port ?: 9100))
                    : null;
                $pName = $specificPrinter->name ?? 'Máy In Chuyên Biệt';
                $pCopies = (int) ($specificPrinter->copies ?? 1);

                $createdJobs[] = $this->createPrintJob(
                    orderId: $orderId,
                    diningTableId: $diningTableId,
                    station: $specificPrinter->station ?: 'custom',
                    paperWidth: $pPaper,
                    payload: [
                        'title' => 'PHIẾU CHẾ BIẾN TỔNG HỢP',
                        'station_label' => mb_strtoupper((string) $specificPrinter->name, 'UTF-8'),
                        'printer_name' => $pName,
                        'printer_target' => $pTarget ?: 'USB / Trình duyệt',
                        'copies' => $pCopies,
                        'order_id' => $orderId,
                        'table_id' => $diningTableId,
                        'table_name' => $tableLabel,
                        'zone_name' => $zoneName,
                        'round_number' => $roundNumber,
                        'guest_count' => $guestCount,
                        'order_source' => $orderSource,
                        'order_note' => $orderNote,
                        'items' => $printableItems,
                        'table_opened_at_display' => $tableOpenedAtDisplay,
                        'order_confirmed_at_display' => $orderConfirmedAtDisplay,
                        'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
                    ],
                    connectionType: $pConn,
                    printerTarget: $pTarget,
                    printerId: (int) $specificPrinter->id,
                    printerName: $pName,
                    copies: $pCopies
                );
                return $createdJobs;
            }
        }

        // 2. Target: Only Kitchen
        if ($target === 'kitchen') {
            $itemsToSend = !empty($kitchenItems) ? $kitchenItems : $printableItems;
            $kitchenPrinter = $this->getStationPrinter('kitchen');
            $kPaper = $kitchenPrinter->paper_width ?? $paperWidth;
            $kConn = $kitchenPrinter->connection_type ?? 'lan';
            $kTarget = !empty($kitchenPrinter?->ip_address)
                ? ($kitchenPrinter->ip_address . ':' . ($kitchenPrinter->port ?: 9100))
                : null;
            $kName = $kitchenPrinter->name ?? 'Máy In Bếp Nóng #1';
            $kCopies = (int) ($kitchenPrinter->copies ?? 1);

            $createdJobs[] = $this->createPrintJob(
                orderId: $orderId,
                diningTableId: $diningTableId,
                station: 'kitchen',
                paperWidth: $kPaper,
                payload: [
                    'title' => 'PHIẾU BẾP NÓNG',
                    'station_label' => 'TRẠM BẾP NÓNG',
                    'printer_name' => $kName,
                    'printer_target' => $kTarget ?: 'USB / Trình duyệt',
                    'copies' => $kCopies,
                    'order_id' => $orderId,
                    'table_id' => $diningTableId,
                    'table_name' => $tableLabel,
                    'zone_name' => $zoneName,
                    'round_number' => $roundNumber,
                    'guest_count' => $guestCount,
                    'order_source' => $orderSource,
                    'order_note' => $orderNote,
                    'items' => $itemsToSend,
                    'table_opened_at_display' => $tableOpenedAtDisplay,
                    'order_confirmed_at_display' => $orderConfirmedAtDisplay,
                    'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
                ],
                connectionType: $kConn,
                printerTarget: $kTarget,
                printerId: $kitchenPrinter?->id ? (int) $kitchenPrinter->id : null,
                printerName: $kName,
                copies: $kCopies
            );
            return $createdJobs;
        }

        // 3. Target: Only Bar
        if ($target === 'bar') {
            $itemsToSend = !empty($barItems) ? $barItems : $printableItems;
            $barPrinter = $this->getStationPrinter('bar');
            $bPaper = $barPrinter->paper_width ?? $paperWidth;
            $bConn = $barPrinter->connection_type ?? 'lan';
            $bTarget = !empty($barPrinter?->ip_address)
                ? ($barPrinter->ip_address . ':' . ($barPrinter->port ?: 9100))
                : null;
            $bName = $barPrinter->name ?? 'Máy In Quầy Bar #1';
            $bCopies = (int) ($barPrinter->copies ?? 1);

            $createdJobs[] = $this->createPrintJob(
                orderId: $orderId,
                diningTableId: $diningTableId,
                station: 'bar',
                paperWidth: $bPaper,
                payload: [
                    'title' => 'PHIẾU QUẦY BAR',
                    'station_label' => 'TRẠM QUẦY BAR',
                    'printer_name' => $bName,
                    'printer_target' => $bTarget ?: 'USB / Trình duyệt',
                    'copies' => $bCopies,
                    'order_id' => $orderId,
                    'table_id' => $diningTableId,
                    'table_name' => $tableLabel,
                    'zone_name' => $zoneName,
                    'round_number' => $roundNumber,
                    'guest_count' => $guestCount,
                    'order_source' => $orderSource,
                    'order_note' => $orderNote,
                    'items' => $itemsToSend,
                    'table_opened_at_display' => $tableOpenedAtDisplay,
                    'order_confirmed_at_display' => $orderConfirmedAtDisplay,
                    'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
                ],
                connectionType: $bConn,
                printerTarget: $bTarget,
                printerId: $barPrinter?->id ? (int) $barPrinter->id : null,
                printerName: $bName,
                copies: $bCopies
            );
            return $createdJobs;
        }

        // 4. Default: 'all' -> auto route Kitchen and Bar
        if (!empty($kitchenItems)) {
            $kitchenPrinter = $this->getStationPrinter('kitchen');
            $kPaper = $kitchenPrinter->paper_width ?? $paperWidth;
            $kConn = $kitchenPrinter->connection_type ?? 'lan';
            $kTarget = !empty($kitchenPrinter?->ip_address)
                ? ($kitchenPrinter->ip_address . ':' . ($kitchenPrinter->port ?: 9100))
                : null;
            $kName = $kitchenPrinter->name ?? 'Máy In Bếp Nóng #1';
            $kCopies = (int) ($kitchenPrinter->copies ?? 1);

            $createdJobs[] = $this->createPrintJob(
                orderId: $orderId,
                diningTableId: $diningTableId,
                station: 'kitchen',
                paperWidth: $kPaper,
                payload: [
                    'title' => 'PHIẾU BẾP NÓNG',
                    'station_label' => 'TRẠM BẾP NÓNG',
                    'printer_name' => $kName,
                    'printer_target' => $kTarget ?: 'USB / Trình duyệt',
                    'copies' => $kCopies,
                    'order_id' => $orderId,
                    'table_id' => $diningTableId,
                    'table_name' => $tableLabel,
                    'zone_name' => $zoneName,
                    'round_number' => $roundNumber,
                    'guest_count' => $guestCount,
                    'order_source' => $orderSource,
                    'order_note' => $orderNote,
                    'items' => $kitchenItems,
                    'table_opened_at_display' => $tableOpenedAtDisplay,
                    'order_confirmed_at_display' => $orderConfirmedAtDisplay,
                    'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
                ],
                connectionType: $kConn,
                printerTarget: $kTarget,
                printerId: $kitchenPrinter?->id ? (int) $kitchenPrinter->id : null,
                printerName: $kName,
                copies: $kCopies
            );
        }

        if (!empty($barItems)) {
            $barPrinter = $this->getStationPrinter('bar');
            $bPaper = $barPrinter->paper_width ?? $paperWidth;
            $bConn = $barPrinter->connection_type ?? 'lan';
            $bTarget = !empty($barPrinter?->ip_address)
                ? ($barPrinter->ip_address . ':' . ($barPrinter->port ?: 9100))
                : null;
            $bName = $barPrinter->name ?? 'Máy In Quầy Bar #1';
            $bCopies = (int) ($barPrinter->copies ?? 1);

            $createdJobs[] = $this->createPrintJob(
                orderId: $orderId,
                diningTableId: $diningTableId,
                station: 'bar',
                paperWidth: $bPaper,
                payload: [
                    'title' => 'PHIẾU QUẦY BAR',
                    'station_label' => 'TRẠM QUẦY BAR',
                    'printer_name' => $bName,
                    'printer_target' => $bTarget ?: 'USB / Trình duyệt',
                    'copies' => $bCopies,
                    'order_id' => $orderId,
                    'table_id' => $diningTableId,
                    'table_name' => $tableLabel,
                    'zone_name' => $zoneName,
                    'round_number' => $roundNumber,
                    'guest_count' => $guestCount,
                    'order_source' => $orderSource,
                    'order_note' => $orderNote,
                    'items' => $barItems,
                    'table_opened_at_display' => $tableOpenedAtDisplay,
                    'order_confirmed_at_display' => $orderConfirmedAtDisplay,
                    'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
                ],
                connectionType: $bConn,
                printerTarget: $bTarget,
                printerId: $barPrinter?->id ? (int) $barPrinter->id : null,
                printerName: $bName,
                copies: $bCopies
            );
        }

        return $createdJobs;
    }

    public function createPrintJob(
        ?int $orderId,
        ?int $diningTableId,
        string $station,
        string $paperWidth,
        array $payload,
        string $connectionType = 'relay',
        ?string $printerTarget = null,
        ?int $printerId = null,
        ?string $printerName = null,
        int $copies = 1,
        string $jobType = 'station_ticket'
    ): int {
        if ($jobType === 'station_ticket') {
            $jobType = match ($station) {
                'bar' => 'bar_ticket',
                'cashier' => 'customer_receipt',
                default => 'kitchen_ticket',
            };
        }

        $insertData = [
            'order_id' => $orderId,
            'dining_table_id' => $diningTableId,
            'station' => $station,
            'paper_width' => $paperWidth,
            'connection_type' => $connectionType,
            'printer_target' => $printerTarget,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('bamboo_print_jobs', 'job_type')) {
            $insertData['job_type'] = $jobType;
        }

        if (Schema::hasColumn('bamboo_print_jobs', 'printer_id')) {
            $insertData['printer_id'] = $printerId;
            $insertData['printer_name'] = $printerName;
            $insertData['copies'] = $copies;
        }

        $jobId = DB::table('bamboo_print_jobs')->insertGetId($insertData);

        // If LAN IP:Port is configured for direct socket printing, attempt non-blocking socket send
        if ($connectionType === 'lan' && !empty($printerTarget)) {
            $this->trySendLanEscPos($jobId, $printerTarget, $payload, $paperWidth, $copies);
        }

        return $jobId;
    }

    /**
     * Tự động phát lệnh in PHIẾU BÁO HỦY MÓN tới Bếp hoặc Bar ngay khi nhân viên bấm hủy món.
     */
    public function queueVoidStationTicketJob(
        int $diningTableId,
        string $tableName,
        string $zoneName,
        string $itemName,
        int $qtyCancelled,
        float $unitPrice,
        string $station = 'kitchen',
        string $reason = 'Khách đổi ý',
        string $cancelledBy = 'Nhân viên phục vụ',
        ?int $orderId = null,
        string $paperWidth = '80mm'
    ): int {
        if (self::isNonPrintableStation($station)) {
            return 0;
        }
        $printer = $this->getStationPrinter($station);
        $pWidth = $printer->paper_width ?? $paperWidth;
        $conn = $printer->connection_type ?? 'lan';
        $pName = $printer->name ?? ($station === 'bar' ? 'Máy in Quầy Bar' : 'Máy in Bếp Nóng');
        $pTarget = !empty($printer?->ip_address)
            ? ($printer->ip_address . ':' . ($printer->port ?: 9100))
            : '192.168.1.199:9100';
        $copies = max(1, (int) ($printer->copies ?? 1));

        $payload = [
            'is_void_ticket' => true,
            'title' => $station === 'bar' ? 'PHIẾU BÁO HỦY ĐỒ UỐNG (QUẦY BAR)' : 'PHIẾU BÁO HỦY MÓN (BẾP NÓNG)',
            'station_label' => $station === 'bar' ? 'BÁO HỦY ĐỒ UỐNG (QUẦY BAR)' : 'BÁO HỦY MÓN (BẾP NÓNG)',
            'station' => $station,
            'printer_name' => $pName,
            'printer_target' => $pTarget,
            'table_id' => $diningTableId,
            'table_name' => $tableName,
            'zone_name' => $zoneName,
            'order_id' => $orderId,
            'item_name' => $itemName,
            'qty_cancelled' => $qtyCancelled,
            'unit_price' => $unitPrice,
            'cancel_reason' => $reason,
            'cancelled_by' => $cancelledBy,
            'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
        ];

        return $this->createPrintJob(
            orderId: $orderId,
            diningTableId: $diningTableId,
            station: $station,
            paperWidth: $pWidth,
            payload: $payload,
            connectionType: $conn,
            printerTarget: $pTarget,
            printerId: $printer?->id ? (int) $printer->id : null,
            printerName: $pName,
            copies: $copies,
            jobType: 'void_station_ticket'
        );
    }

    /**
     * Translate dish name to target language using verified menu_id + source_vi match & clean English fallback.
     */
    public function translateDishName(int $menuId, string $defaultName, string $lang = 'vi'): string
    {
        $lang = strtolower(trim($lang)) ?: 'vi';

        $dishI18nPath = storage_path('app/bamboo_dishes_i18n.json');
        if (!file_exists($dishI18nPath)) {
            $dishI18nPath = resource_path('data/bamboo_dishes_i18n.json');
        }
        $dishI18n = file_exists($dishI18nPath) ? (json_decode((string) file_get_contents($dishI18nPath), true) ?: []) : [];

        if ($menuId <= 0) {
            return trim($defaultName) !== '' ? trim($defaultName) : 'Món';
        }

        $menuRow = DB::table('menus')->where('menu_id', $menuId)->first();

        $rawVi = (string) ($menuRow?->menu_name_vi ?: $defaultName);
        $rawEn = (string) ($menuRow?->menu_name ?: $defaultName);

        $nameVi = self::cleanVietnameseDishName($rawVi);
        $nameEn = self::cleanEnglishDishName($rawEn);
        if ($nameEn === '' && str_contains($rawVi, ' / ')) {
            $nameEn = self::cleanEnglishDishName($rawVi);
        }

        if ($lang === 'vi') {
            return $nameVi ?: ($nameEn ?: $defaultName);
        }

        if ($lang === 'en') {
            return $nameEn ?: $nameVi;
        }

        $entry = $dishI18n[(string) $menuId] ?? $dishI18n[$menuId] ?? null;
        if (is_array($entry)) {
            $sourceVi = self::cleanVietnameseDishName((string) ($entry['source_vi'] ?? ''));
            $matchesMenu = ($sourceVi === '') || (mb_strtolower($sourceVi, 'UTF-8') === mb_strtolower($nameVi, 'UTF-8'));
            if ($matchesMenu) {
                $trans = $entry[$lang]['name'] ?? (is_string($entry[$lang] ?? null) ? $entry[$lang] : null);
                if (is_string($trans) && trim($trans) !== '') {
                    return trim($trans);
                }
            }
        } elseif ($nameVi !== '') {
            // Fallback lookup by exact cleaned source_vi for newly seeded / custom-ID service items
            $targetViLower = mb_strtolower($nameVi, 'UTF-8');
            foreach ($dishI18n as $cand) {
                if (!is_array($cand)) {
                    continue;
                }
                $candVi = self::cleanVietnameseDishName((string) ($cand['source_vi'] ?? ''));
                if ($candVi !== '' && mb_strtolower($candVi, 'UTF-8') === $targetViLower) {
                    $trans = $cand[$lang]['name'] ?? (is_string($cand[$lang] ?? null) ? $cand[$lang] : null);
                    if (is_string($trans) && trim($trans) !== '') {
                        return trim($trans);
                    }
                }
            }
        }

        return $nameEn ?: $nameVi;
    }

    /**
     * Localize receipt table & zone strings across all 8 receipt languages.
     *
     * @return array{table_display: string, zone_display: string}
     */
    public static function localizeReceiptTableAndZone(?object $table, string $lang = 'vi'): array
    {
        if (strtoupper(trim((string) ($table?->table_code ?? ''))) === 'KHACHLE') {
            return [
                'table_display' => 'Khách lẻ',
                'zone_display' => 'Khách lẻ',
            ];
        }

        $rawTableName = trim((string) ($table?->name ?? ''));
        $rawZoneCode = strtolower(trim((string) ($table?->zone_code ?? '')));
        $rawZoneName = trim((string) ($table?->zone_name ?? ''));

        $codeSuffix = $rawTableName;
        if (preg_match('/^(?:bàn|ban|table)\s+(.+)$/iu', $rawTableName, $m)) {
            $codeSuffix = trim($m[1]);
        } elseif ($codeSuffix === '' && !empty($table?->table_code)) {
            $codeSuffix = strtoupper(str_replace(['ban-', '-'], ['', ' '], (string) $table->table_code));
        }
        if ($codeSuffix === '') {
            $codeSuffix = '—';
        }

        $tableWord = match ($lang) {
            'en' => 'Table',
            'ru' => 'Стол',
            'de' => 'Tisch',
            'fr' => 'Table',
            'ja' => 'テーブル',
            'ko' => '테이블',
            'zh' => '桌号',
            default => 'Bàn',
        };

        $isBeach = ($rawZoneCode === 'beach') || (mb_stripos($rawZoneName, 'bãi') !== false) || (mb_stripos($rawZoneName, 'cát') !== false) || (mb_stripos($rawZoneName, 'sand') !== false);
        $isIndoor = ($rawZoneCode === 'indoor') || (mb_stripos($rawZoneName, 'nhà') !== false) || (mb_stripos($rawZoneName, 'trong') !== false) || (mb_stripos($rawZoneName, 'hall') !== false);

        if ($isBeach) {
            $zoneDisplay = match ($lang) {
                'en' => 'Beachfront',
                'ru' => 'Пляж',
                'de' => 'Strand',
                'fr' => 'Plage',
                'ja' => 'ビーチ席',
                'ko' => '해변석',
                'zh' => '沙滩区',
                default => $rawZoneName ?: 'Bãi Cát',
            };
        } elseif ($isIndoor) {
            $zoneDisplay = match ($lang) {
                'en' => 'Bamboo Hall',
                'ru' => 'В зале',
                'de' => 'Innenbereich',
                'fr' => 'Salle Bambou',
                'ja' => '店内',
                'ko' => '실내석',
                'zh' => '室内',
                default => $rawZoneName ?: 'Nhà Tre',
            };
        } else {
            $zoneDisplay = $rawZoneName;
        }

        return [
            'table_display' => trim($tableWord . ' ' . $codeSuffix),
            'zone_display' => $zoneDisplay,
        ];
    }

    /**
     * Central 8-language receipt UI labels (used by both HTML thermal view & controllers).
     *
     * @return array<string, array<string, string>>
     */
    public static function getReceiptI18nAll(): array
    {
        return [
            'vi' => [
                'lang_name' => 'Tiếng Việt', 'flag' => '🇻🇳',
                'title_closed' => 'HÓA ĐƠN THANH TOÁN', 'title_open' => 'PHIẾU TẠM TÍNH',
                'bill_code' => 'Mã HĐ', 'time_in' => 'Giờ vào', 'time_order' => 'Giờ xác nhận order', 'time_print' => 'Giờ in',
                'guests_label' => 'Số khách', 'guests_unit' => 'người',
                'col_item' => 'Món ăn / Đồ uống', 'col_qty' => 'SL', 'col_price' => 'Đơn giá', 'col_amount' => 'Thành tiền',
                'subtotal' => 'Tạm tính:', 'discount' => 'Giảm giá:', 'total' => 'TỔNG CỘNG:',
                'split_part_label' => 'PHIẾU CHIA ĐỀU — PHẦN',
                'pay_method' => 'Hình thức TT:', 'pay_cash' => 'Tiền mặt (Cash)',
                'pay_bank' => 'Chuyển khoản (VietQR)', 'pay_card' => 'Quẹt thẻ (POS Card)',
                'cash_received' => 'Khách đưa:', 'change_due' => 'Tiền thừa:',
                'qr_prompt' => 'QUÉT VIETQR ĐỂ CHUYỂN KHOẢN NHANH', 'account_holder' => 'CHỦ TK:',
                'review_title' => '⭐ ĐÁNH GIÁ 5 SAO GOOGLE MAPS & TRIPADVISOR',
                'review_body' => 'Quý khách hài lòng với bữa ăn & dịch vụ hôm nay? Kính mời Quý khách quét mã QR để chia sẻ đánh giá 5 sao trên Google Maps & TripAdvisor!',
                'review_footer' => '★ ★ ★ ★ ★ • Cảm ơn Quý khách!',
                'thank_you' => 'Cảm ơn Quý khách & Hẹn gặp lại!',
                'tagline' => 'Thank you for dining at Bamboo Phú Quốc!',
                'address' => 'Dinh Bà, Ông Lang, Phú Quốc • ĐT: +84 989 259 626',
            ],
            'en' => [
                'lang_name' => 'English', 'flag' => '🇬🇧',
                'title_closed' => 'RECEIPT / TAX INVOICE', 'title_open' => 'PROFORMA INVOICE',
                'bill_code' => 'Bill No', 'time_in' => 'Time In', 'time_order' => 'Order Confirmed', 'time_print' => 'Print Time',
                'guests_label' => 'Guests', 'guests_unit' => 'pax',
                'col_item' => 'Item / Dish', 'col_qty' => 'Qty', 'col_price' => 'Price', 'col_amount' => 'Amount',
                'subtotal' => 'Subtotal:', 'discount' => 'Discount:', 'total' => 'TOTAL:',
                'split_part_label' => 'SPLIT BILL — PART',
                'pay_method' => 'Payment Method:', 'pay_cash' => 'Cash',
                'pay_bank' => 'Bank Transfer (VietQR)', 'pay_card' => 'Credit / Debit Card',
                'cash_received' => 'Cash Received:', 'change_due' => 'Change Due:',
                'qr_prompt' => 'SCAN VIETQR FOR QUICK PAYMENT', 'account_holder' => 'BENEFICIARY:',
                'review_title' => '⭐ 5-STAR REVIEW ON GOOGLE & TRIPADVISOR',
                'review_body' => 'Enjoyed your meal & sunset today? Scan the QR code to share a 5-star review on Google Maps or TripAdvisor!',
                'review_footer' => '★ ★ ★ ★ ★ • Thank you for dining at Bamboo!',
                'thank_you' => 'Thank you for dining at Bamboo!',
                'tagline' => 'Woodfire Seafood & Sunset Dining Phú Quốc',
                'address' => 'Dinh Ba, Ong Lang Beach, Phu Quoc Island',
            ],
            'ru' => [
                'lang_name' => 'Русский', 'flag' => '🇷🇺',
                'title_closed' => 'КАССОВЫЙ ЧЕК', 'title_open' => 'ПРЕДВАРИТЕЛЬНЫЙ СЧЁТ',
                'bill_code' => 'Чек №', 'time_in' => 'Посадка', 'time_order' => 'Время заказа', 'time_print' => 'Печать',
                'guests_label' => 'Гостей', 'guests_unit' => 'чел.',
                'col_item' => 'Блюдо / Напиток', 'col_qty' => 'К-во', 'col_price' => 'Цена', 'col_amount' => 'Сумма',
                'subtotal' => 'Подытог:', 'discount' => 'Скидка:', 'total' => 'ИТОГО:',
                'split_part_label' => 'РАЗДЕЛЬНЫЙ СЧЁТ — ЧАСТЬ',
                'pay_method' => 'Способ оплаты:', 'pay_cash' => 'Наличные',
                'pay_bank' => 'Перевод (VietQR)', 'pay_card' => 'Карта (POS)',
                'cash_received' => 'Получено:', 'change_due' => 'Сдача:',
                'qr_prompt' => 'ОТСКАНИРУЙТЕ VIETQR ДЛЯ ОПЛАТЫ', 'account_holder' => 'ПОЛУЧАТЕЛЬ:',
                'review_title' => '⭐ ОЦЕНКА 5 ЗВЁЗД GOOGLE & TRIPADVISOR',
                'review_body' => 'Понравился ужин и сервис сегодня? Отсканируйте QR-код, чтобы оставить отзыв 5★ на Google Картах и TripAdvisor!',
                'review_footer' => '★ ★ ★ ★ ★ • Спасибо за ваш отзыв!',
                'thank_you' => 'Спасибо за визит! Ждём вас снова!',
                'tagline' => 'Ресторан Bamboo • Пляж Онг Ланг, Фукуок',
                'address' => 'Динь Ба, пляж Онг Ланг, остров Фукуок',
            ],
            'de' => [
                'lang_name' => 'Deutsch', 'flag' => '🇩🇪',
                'title_closed' => 'ZAHLUNGSBELEG / RECHNUNG', 'title_open' => 'ZWISCHENRECHNUNG',
                'bill_code' => 'Beleg-Nr.', 'time_in' => 'Ankunft', 'time_order' => 'Bestellt um', 'time_print' => 'Druckzeit',
                'guests_label' => 'Gäste', 'guests_unit' => 'Pers.',
                'col_item' => 'Artikel', 'col_qty' => 'Mge', 'col_price' => 'Preis', 'col_amount' => 'Betrag',
                'subtotal' => 'Zwischensumme:', 'discount' => 'Rabatt:', 'total' => 'GESAMT:',
                'split_part_label' => 'GETEILTE RECHNUNG — TEIL',
                'pay_method' => 'Zahlungsart:', 'pay_cash' => 'Barzahlung',
                'pay_bank' => 'Überweisung (VietQR)', 'pay_card' => 'Kartenzahlung (POS)',
                'cash_received' => 'Erhalten:', 'change_due' => 'Rückgeld:',
                'qr_prompt' => 'VIETQR SCANNEN ZUR SCHNELLEN ZAHLUNG', 'account_holder' => 'KONTOINHABER:',
                'review_title' => '⭐ 5-STERNE-BEWERTUNG GOOGLE & TRIPADVISOR',
                'review_body' => 'Hat Ihnen das Essen & unser Service gefallen? Scannen Sie den QR-Code für eine 5★-Bewertung auf Google Maps & TripAdvisor!',
                'review_footer' => '★ ★ ★ ★ ★ • Vielen Dank für Ihre Bewertung!',
                'thank_you' => 'Vielen Dank für Ihren Besuch im Bamboo!',
                'tagline' => 'Meeresfrüchte vom Holzfeuer & Sonnenuntergang',
                'address' => 'Dinh Ba, Ong Lang Strand, Insel Phu Quoc',
            ],
            'fr' => [
                'lang_name' => 'Français', 'flag' => '🇫🇷',
                'title_closed' => 'ADDITION / REÇU DE PAIEMENT', 'title_open' => 'NOTE PROFORMA',
                'bill_code' => 'Facture N°', 'time_in' => 'Arrivée', 'time_order' => 'Commande', 'time_print' => 'Édition',
                'guests_label' => 'Couverts', 'guests_unit' => 'pers.',
                'col_item' => 'Article / Plat', 'col_qty' => 'Qté', 'col_price' => 'P.U.', 'col_amount' => 'Montant',
                'subtotal' => 'Sous-total:', 'discount' => 'Remise:', 'total' => 'TOTAL:',
                'split_part_label' => 'ADDITION PARTAGÉE — PART',
                'pay_method' => 'Mode de règlement:', 'pay_cash' => 'Espèces',
                'pay_bank' => 'Virement (VietQR)', 'pay_card' => 'Carte bancaire (POS)',
                'cash_received' => 'Reçu:', 'change_due' => 'Rendu:',
                'qr_prompt' => 'SCANNEZ VIETQR POUR LE PAIEMENT', 'account_holder' => 'TITULAIRE:',
                'review_title' => '⭐ AVIS 5 ÉTOILES GOOGLE & TRIPADVISOR',
                'review_body' => 'Vous avez apprécié votre repas aujourd\'hui ? Scannez le QR code pour laisser 5 étoiles sur Google Maps et TripAdvisor !',
                'review_footer' => '★ ★ ★ ★ ★ • Merci de votre visite au Bamboo !',
                'thank_you' => 'Merci de votre visite et à très bientôt !',
                'tagline' => 'Fruits de mer au feu de bois • Ong Lang, Phu Quoc',
                'address' => 'Dinh Ba, Plage d\'Ong Lang, Île de Phu Quoc',
            ],
            'ja' => [
                'lang_name' => '日本語', 'flag' => '🇯🇵',
                'title_closed' => '領収書 / 会計票', 'title_open' => 'お勘定票（仮計算）',
                'bill_code' => '伝票番号', 'time_in' => '入店時刻', 'time_order' => '注文確定', 'time_print' => '印刷日時',
                'guests_label' => 'ご来店人数', 'guests_unit' => '名',
                'col_item' => '品名', 'col_qty' => '数量', 'col_price' => '単価', 'col_amount' => '金額',
                'subtotal' => '小計:', 'discount' => '割引額:', 'total' => '合計:',
                'split_part_label' => '割り勘伝票 — パート',
                'pay_method' => 'お支払方法:', 'pay_cash' => '現金',
                'pay_bank' => '銀行振込 (VietQR)', 'pay_card' => 'カード (POS)',
                'cash_received' => 'お預かり:', 'change_due' => 'お釣り:',
                'qr_prompt' => 'QRコードをスキャンして素早くお支払い', 'account_holder' => '口座名義:',
                'review_title' => '⭐ Googleマップ・TripAdvisor レビュー',
                'review_body' => '本日のお食事はいかがでしたか？QRコードをスキャンして5つ星レビューをお寄せください！',
                'review_footer' => '★ ★ ★ ★ ★ • ご来店ありがとうございます！',
                'thank_you' => 'ご来店誠にありがとうございました！',
                'tagline' => '炭火海鮮・サンセットダイニング バンブー',
                'address' => 'フーコック島 オングラン海岸ディンバー',
            ],
            'ko' => [
                'lang_name' => '한국어', 'flag' => '🇰🇷',
                'title_closed' => '결제 영수증', 'title_open' => '주문 내역서 (임시 계산서)',
                'bill_code' => '영수증 번호', 'time_in' => '입장 시간', 'time_order' => '주문 확인', 'time_print' => '발행 일시',
                'guests_label' => '인원', 'guests_unit' => '명',
                'col_item' => '메뉴명', 'col_qty' => '수량', 'col_price' => '단가', 'col_amount' => '금액',
                'subtotal' => '주문 소계:', 'discount' => '할인 금액:', 'total' => '총 결제:',
                'split_part_label' => '분할 결제 영수증 —',
                'pay_method' => '결제 수단:', 'pay_cash' => '현금',
                'pay_bank' => '계좌 이체 (VietQR)', 'pay_card' => '신용카드 (POS)',
                'cash_received' => '받은 금액:', 'change_due' => '거스름돈:',
                'qr_prompt' => '간편 계좌 이체를 위해 VietQR을 스캔하세요', 'account_holder' => '예금주:',
                'review_title' => '⭐ 구글 지도 & 트립어드바이저 5점 리뷰',
                'review_body' => '오늘 식사와 서비스가 만족스러우셨나요? QR 코드를 스캔하여 5점 리뷰를 남겨주세요!',
                'review_footer' => '★ ★ ★ ★ ★ • 방문해 주셔서 감사합니다!',
                'thank_you' => '방문해 주셔서 진심으로 감사드립니다!',
                'tagline' => '푸꾸옥 옹랑 해변 숯불 해산물 다이닝',
                'address' => '푸꾸옥 옹랑 해변 딘바',
            ],
            'zh' => [
                'lang_name' => '中文', 'flag' => '🇨🇳',
                'title_closed' => '结账单 / 发票', 'title_open' => '消费明细预订单',
                'bill_code' => '账单号', 'time_in' => '入座时间', 'time_order' => '下单确认', 'time_print' => '打印时间',
                'guests_label' => '用餐人数', 'guests_unit' => '位',
                'col_item' => '菜品 / 饮品', 'col_qty' => '数量', 'col_price' => '单价', 'col_amount' => '小计',
                'subtotal' => '菜品小计:', 'discount' => '折扣优惠:', 'total' => '实付总额:',
                'split_part_label' => 'AA分账单 — 第',
                'pay_method' => '支付方式:', 'pay_cash' => '现金',
                'pay_bank' => '银行转账 (VietQR)', 'pay_card' => '刷卡支付 (POS)',
                'cash_received' => '实收金额:', 'change_due' => '找零金额:',
                'qr_prompt' => '扫描 VietQR 二维码快速付款', 'account_holder' => '收款人:',
                'review_title' => '⭐ 欢迎在 Google Maps & TripAdvisor 给予5星好评',
                'review_body' => '满意今天的美食与服务吗？欢迎扫描二维码，分享您的五星好评！',
                'review_footer' => '★ ★ ★ ★ ★ • 感谢您的光临！',
                'thank_you' => '感谢您光临 Bamboo，期待再次为您服务！',
                'tagline' => '富国岛翁琅海滩炭烤海鲜与日落餐厅',
                'address' => '富国岛翁琅海滩丁巴区',
            ],
        ];
    }

    /**
     * Get multi-language receipt title.
     */
    public function getReceiptTitle(string $status, string $lang = 'vi'): string
    {
        $isClosed = ($status === 'closed');
        return match ($lang) {
            'en' => $isClosed ? 'RECEIPT / TAX INVOICE' : 'PROFORMA INVOICE',
            'ru' => $isClosed ? 'КАССОВЫЙ ЧЕК' : 'ПРЕДВАРИТЕЛЬНЫЙ СЧЁТ',
            'de' => $isClosed ? 'ZAHLUNGSBELEG / RECHNUNG' : 'ZWISCHENRECHNUNG',
            'fr' => $isClosed ? 'ADDITION / REÇU DE PAIEMENT' : 'NOTE PROFORMA',
            'ja' => $isClosed ? '領収書 / 会計票' : 'お勘定票（仮計算）',
            'ko' => $isClosed ? '결제 영수증' : '주문 내역서 (임시 계산서)',
            'zh' => $isClosed ? '结账单 / 发票' : '消费明细预订单',
            default => $isClosed ? 'HÓA ĐƠN THANH TOÁN' : 'PHIẾU TẠM TÍNH',
        };
    }

    /**
     * Automatically queue a Customer Receipt Print Job when a table session is checked out ("Thanh toán").
     */
    public function queueCustomerReceiptJob(int $sessionId, string $paperWidth = '80mm', string $lang = 'vi'): ?int
    {
        $session = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
        if (!$session) {
            return null;
        }

        $validLangs = ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'];
        if (!in_array($lang, $validLangs, true)) {
            $lang = 'vi';
        }

        $table = DB::table('dining_tables')->where('id', $session->dining_table_id)->first();
        $orders = DB::table('orders')->where('table_session_id', $session->id)->pluck('order_id');
        if ($orders->isEmpty()) {
            $orders = DB::table('orders')
                ->where('dining_table_id', $session->dining_table_id)
                ->orderByDesc('order_id')
                ->limit(1)
                ->pluck('order_id');
        }
        $rawItems = DB::table('order_menus')
            ->whereIn('order_id', $orders)
            ->where(function ($q) {
                $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
            })
            ->get();

        // Merge duplicate dishes across rounds into single row with accumulated quantity & subtotal
        $mergedItems = [];
        foreach ($rawItems as $it) {
            $mId = (int) $it->menu_id;
            $groupKey = $mId > 0 ? ('m_' . $mId) : ('custom_' . md5(mb_strtolower(trim($it->name), 'UTF-8')));
            $displayName = $this->translateDishName($mId, $it->name, $lang);

            if (!isset($mergedItems[$groupKey])) {
                $mergedItems[$groupKey] = [
                    'menu_id' => $mId,
                    'name_vi' => $displayName,
                    'name' => $displayName,
                    'qty' => (int) $it->quantity,
                    'price' => (float) $it->price,
                    'subtotal' => (float) $it->subtotal,
                    'note' => $it->comment ?? '',
                ];
            } else {
                $mergedItems[$groupKey]['qty'] += (int) $it->quantity;
                $mergedItems[$groupKey]['subtotal'] += (float) $it->subtotal;
                $cNote = trim((string) ($it->comment ?? ''));
                if ($cNote !== '' && !str_contains($mergedItems[$groupKey]['note'], $cNote)) {
                    $mergedItems[$groupKey]['note'] = $mergedItems[$groupKey]['note']
                        ? ($mergedItems[$groupKey]['note'] . '; ' . $cNote)
                        : $cNote;
                }
            }
        }

        $cashierPrinter = $this->getStationPrinter('cashier');
        $cPaper = $cashierPrinter->paper_width ?? $paperWidth;
        $cConn = $cashierPrinter->connection_type ?? 'bluetooth_rawbt';
        $cTarget = !empty($cashierPrinter?->ip_address)
            ? ($cashierPrinter->ip_address . ':' . ($cashierPrinter->port ?: 9100))
            : null;
        $cName = $cashierPrinter->name ?? 'Máy In Thu Ngân / Sunmi POS';
        $cCopies = (int) ($cashierPrinter->copies ?? 1);

        $cmsRows = Schema::hasTable('bamboo_cms_settings')
            ? DB::table('bamboo_cms_settings')->pluck('value', 'key')->toArray()
            : [];

        $bankCfg = [
            'bank_short_name' => $cmsRows['bank_short_name'] ?? 'ICB',
            'bank_account' => $cmsRows['bank_account'] ?? '106877259008',
            'bank_holder' => $cmsRows['bank_holder'] ?? 'TA NGOC THU',
        ];
        $qrMemo = 'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) ($table?->table_code ?? $session->session_code)));
        $vietQrUrl = self::generateVietQrUrl(
            (float) $session->total_amount,
            $qrMemo,
            $bankCfg
        );
        $vietQrEmv = self::buildEmvVietQrPayload(
            (float) $session->total_amount,
            $qrMemo,
            $bankCfg
        );

        $rawFooterNote = $cashierPrinter?->footer_note ?? ($cmsRows['printer_footer_note'] ?? null);
        $cleanFooterNote = null;
        if (!empty($rawFooterNote)) {
            // Strictly exclude any Wi-Fi details (SSID, password, wifi phrases) from customer bills
            $cleanFooterNote = preg_replace('/wifi:[^|•\n\r]+(\||\•|\-)?/i', '', (string)$rawFooterNote);
            $cleanFooterNote = preg_replace('/wi-fi:[^|•\n\r]+(\||\•|\-)?/i', '', $cleanFooterNote);
            $cleanFooterNote = preg_replace('/pass(word)?:[^|•\n\r]+(\||\•|\-)?/i', '', $cleanFooterNote);
            $cleanFooterNote = preg_replace('/\b(wifi|wi-fi)\b/i', '', $cleanFooterNote);
            $cleanFooterNote = trim($cleanFooterNote, " \t\n\r\0\x0B|•-");
        }

        $lastOrderId = $orders->last() ? (int) $orders->last() : 0;
        $lastOrderRow = $lastOrderId > 0 ? DB::table('orders')->where('order_id', $lastOrderId)->first() : null;
        $tableOpenedAtDisplay = !empty($session->opened_at)
            ? \Carbon\Carbon::parse((string) $session->opened_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y')
            : now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y');
        $orderConfirmedAtDisplay = ($lastOrderRow && !empty($lastOrderRow->created_at))
            ? \Carbon\Carbon::parse((string) $lastOrderRow->created_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y')
            : $tableOpenedAtDisplay;

        $tableLoc = self::localizeReceiptTableAndZone($table, $lang);
        $payload = [
            'is_receipt' => true,
            'lang' => $lang,
            'title' => $this->getReceiptTitle($session->status, $lang),
            'station_label' => 'QUAY THU NGAN / SUNMI POS',
            'printer_name' => $cName,
            'printer_target' => $cTarget ?: 'Sunmi / Bluetooth',
            'copies' => $cCopies,
            'session_id' => $session->id,
            'session_code' => $session->session_code,
            'order_id' => $orders->last() ?: $session->id,
            'table_id' => $session->dining_table_id,
            'table_name' => $tableLoc['table_display'],
            'zone_name' => $tableLoc['zone_display'],
            'round_number' => $session->total_rounds,
            'guest_count' => max(1, (int) ($session->guest_count ?: 1)),
            'subtotal' => (float) ($session->subtotal ?: ($session->total_amount + $session->discount_amount)),
            'discount_amount' => (float) $session->discount_amount,
            'total_amount' => (float) $session->total_amount,
            'payment_method' => $session->payment_method ?: 'cod',
            'cash_received' => (float) ($session->cash_received ?: $session->total_amount),
            'change_due' => (float) ($session->change_due ?: 0),
            'vietqr_url' => $vietQrUrl,
            'vietqr_emv' => $vietQrEmv,
            'bank_short_name' => $cmsRows['bank_short_name'] ?? 'ICB',
            'bank_account' => $cmsRows['bank_account'] ?? '106877259008',
            'bank_holder' => $cmsRows['bank_holder'] ?? 'TA NGOC THU',
            'font_family' => $cashierPrinter?->font_family ?? ($cmsRows['printer_font_family'] ?? 'arial'),
            'font_size' => $cashierPrinter?->font_size ?? ($cmsRows['printer_font_size'] ?? 'standard'),
            'footer_note' => $cleanFooterNote ?: null,
            'table_opened_at_display' => $tableOpenedAtDisplay,
            'order_confirmed_at_display' => $orderConfirmedAtDisplay,
            'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
            'items' => array_values($mergedItems),
        ];

        return $this->createPrintJob(
            orderId: $orders->last() ? (int) $orders->last() : null,
            diningTableId: (int) $session->dining_table_id,
            station: 'cashier',
            paperWidth: $cPaper,
            payload: $payload,
            connectionType: $cConn,
            printerTarget: $cTarget,
            printerId: $cashierPrinter?->id ? (int) $cashierPrinter->id : null,
            printerName: $cName,
            copies: $cCopies,
            jobType: 'customer_receipt'
        );
    }

    /**
     * Create a Test Print Ticket for a specific printer in bamboo_printers.
     */
    public function createTestPrintJob(int $printerId): array
    {
        $printer = DB::table('bamboo_printers')->where('id', $printerId)->first();
        if (!$printer) {
            return ['ok' => false, 'message' => 'Không tìm thấy máy in!'];
        }

        $stationTitle = match ($printer->station) {
            'bar' => 'PHIẾU TEST MÁY IN QUẦY BAR',
            'cashier' => 'PHIẾU TEST MÁY IN THU NGÂN',
            default => 'PHIẾU TEST MÁY IN BẾP NÓNG',
        };

        $target = !empty($printer->ip_address)
            ? ($printer->ip_address . ':' . ($printer->port ?: 9100))
            : null;

        $sampleItems = match ($printer->station) {
            'bar' => [
                ['name_vi' => 'Dừa Tươi Phú Quốc (Trái)', 'name_en' => 'Fresh Coconut', 'qty' => 2, 'note' => 'Phiếu in thử Quầy Bar'],
                ['name_vi' => 'Bia Saigon Chill', 'name_en' => 'Saigon Chill Beer', 'qty' => 4, 'note' => 'Ướp lạnh + xô đá'],
            ],
            'cashier' => [
                ['name_vi' => 'Tôm Biển Phú Quốc Nướng Củi', 'name_en' => 'Grilled Prawns', 'qty' => 1, 'note' => 'Kiểm tra khổ giấy ' . $printer->paper_width],
            ],
            default => [
                ['name_vi' => 'Tôm Biển Phú Quốc Nướng Củi', 'name_en' => 'Woodfire Grilled Sea Prawns', 'qty' => 1, 'note' => 'Phiếu in thử Bếp Nóng'],
                ['name_vi' => 'Mực Tươi Phú Quốc Nướng Muối Ớt', 'name_en' => 'Grilled Fresh Squid', 'qty' => 1, 'note' => 'Ít cay'],
            ],
        };

        $payload = [
            'title' => $stationTitle,
            'station_label' => strtoupper($printer->name),
            'printer_name' => $printer->name,
            'printer_target' => $target ?: $printer->connection_type,
            'copies' => (int) $printer->copies,
            'order_id' => 9999,
            'table_id' => 1,
            'table_name' => 'Bàn 01 (Test)',
            'zone_name' => 'Khu Trong Nhà',
            'round_number' => 1,
            'order_source' => 'test',
            'order_note' => 'Kiểm tra kết nối máy in: ' . $printer->name . ' (' . $printer->paper_width . ')',
            'items' => $sampleItems,
            'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
        ];

        $jobId = $this->createPrintJob(
            orderId: null,
            diningTableId: 1,
            station: $printer->station,
            paperWidth: $printer->paper_width,
            payload: $payload,
            connectionType: $printer->connection_type,
            printerTarget: $target,
            printerId: (int) $printer->id,
            printerName: $printer->name,
            copies: (int) $printer->copies
        );

        $lanSent = false;
        if ($printer->connection_type === 'lan' && $target) {
            $lanSent = $this->trySendLanEscPos($jobId, $target, $payload, $printer->paper_width, (int) $printer->copies);
        }

        $statusText = $lanSent
            ? "Đã gửi trực tiếp tới máy in LAN ({$target})"
            : "Đã chuyển lệnh in tới hàng đợi máy in LAN ({$target})";

        DB::table('bamboo_printers')->where('id', $printer->id)->update([
            'last_tested_at' => now(),
            'last_status' => $statusText,
            'updated_at' => now(),
        ]);

        $escBinary = $this->buildEscPosBinary($payload, $printer->paper_width);

        return [
            'ok' => true,
            'job_id' => $jobId,
            'lan_sent' => $lanSent,
            'print_url' => self::buildSignedPrintUrl('job', (int) $jobId, [
                'paper' => $printer->paper_width,
                'autoprint' => 1,
            ]),
            'rawbt_url' => 'rawbt:base64,' . base64_encode($escBinary),
            'escpos_base64' => base64_encode($escBinary),
            'message' => $statusText,
        ];
    }

    /**
     * Send Raw ESC/POS over TCP/IP (Port 9100) for LAN/Wi-Fi Thermal Printers.
     */
    public function trySendLanEscPos(int $jobId, string $printerTarget, array $payload, string $paperWidth = '80mm', int $copies = 1): bool
    {
        $parts = explode(':', $printerTarget);
        $ip = trim($parts[0]);
        $port = isset($parts[1]) ? (int) $parts[1] : 9100;

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        $fp = @fsockopen($ip, $port, $errno, $errstr, 1.2);
        if (!$fp) {
            return false;
        }

        $raw = $this->buildEscPosBinary($payload, $paperWidth);
        for ($i = 0; $i < max(1, $copies); $i++) {
            @fwrite($fp, $raw);
        }
        @fclose($fp);

        DB::table('bamboo_print_jobs')->where('id', $jobId)->update([
            'status' => 'printed',
            'printed_at' => now(),
            'attempts' => DB::raw('attempts + 1'),
            'updated_at' => now(),
        ]);

        return true;
    }

    /**
     * Build ESC/POS binary string compatible with 80mm/58mm thermal printers & RawBT (Sunmi/Android).
     * Paper bills in ru/ja/ko/zh use monochrome GS v 0 raster rendering so scripts print natively,
     * falling back automatically to English text mode if GD / fonts are unavailable.
     */
    public function buildEscPosBinary(array $payload, string $paperWidth = '80mm'): string
    {
        $isReceipt = !empty($payload['is_receipt']);
        if ($isReceipt) {
            $lang = strtolower(trim((string) ($payload['lang'] ?? 'vi')));
            if (in_array($lang, self::RASTER_ESC_POS_LANGS, true)) {
                $rasterBinary = $this->buildRasterReceiptEscPos($payload, $paperWidth);
                if ($rasterBinary !== null) {
                    return $rasterBinary;
                }
                $payload = $this->buildEnglishFallbackPayload($payload);
            }
            return $this->buildTextReceiptEscPos($payload, $paperWidth);
        }

        return $this->buildNonReceiptEscPos($payload, $paperWidth);
    }

    /**
     * Text-mode ESC/POS receipt builder (fast mode for vi, en, de, fr and fail-safe English fallback).
     */
    protected function buildTextReceiptEscPos(array $payload, string $paperWidth = '80mm'): string
    {
        $cols = $paperWidth === '58mm' ? 32 : 48;
        $divider = str_repeat('-', $cols) . "\n";
        $doubleDivider = str_repeat('=', $cols) . "\n";

        $esc = "\x1B";
        $gs = "\x1D";

        $out = $esc . "@"; // Initialize printer
        $lang = strtolower(trim((string) ($payload['lang'] ?? 'vi')));
        $escposI18n = [
            'vi' => [
                'table' => 'BAN', 'order' => 'Ma don', 'round' => 'Luot', 'time' => 'Gio', 'guests_unit' => 'khach',
                'time_in' => 'Gio khach vao ban:', 'time_order' => 'Xac nhan order:   ',
                'subtotal' => 'Tam tinh:', 'discount' => 'Giam gia:', 'total' => 'TONG CONG:',
                'pay_method' => 'Thanh toan:', 'cash' => 'Tien mat', 'bank' => 'Chuyen khoan VietQR', 'card' => 'Quet the POS',
                'cash_received' => 'Khach dua:', 'change_due' => 'Tien thua:',
                'qr_prompt' => 'QUET VIETQR DE CHUYEN KHOAN NHANH:', 'holder' => 'CHU TK:',
                'thanks1' => 'Cam on Quy Khach & Hen Gap Lai!', 'thanks2' => 'Thank you for dining at Bamboo!',
            ],
            'en' => [
                'table' => 'TABLE', 'order' => 'Order #', 'round' => 'Round', 'time' => 'Time', 'guests_unit' => 'pax',
                'time_in' => 'Time In:          ', 'time_order' => 'Order Confirmed:  ',
                'subtotal' => 'Subtotal:', 'discount' => 'Discount:', 'total' => 'TOTAL DUE:',
                'pay_method' => 'Payment:', 'cash' => 'Cash', 'bank' => 'Bank Transfer VietQR', 'card' => 'POS Card',
                'cash_received' => 'Received:', 'change_due' => 'Change Due:',
                'qr_prompt' => 'SCAN VIETQR FOR QUICK PAYMENT:', 'holder' => 'BENEFICIARY:',
                'thanks1' => 'Thank you for dining with us!', 'thanks2' => 'See you again at Bamboo Phu Quoc!',
            ],
            'ru' => [
                'table' => 'STOL', 'order' => 'Zakaz #', 'round' => 'Podacha', 'time' => 'Vremya', 'guests_unit' => 'gost.',
                'time_in' => 'Posadka:          ', 'time_order' => 'Podtverzhd. zak.: ',
                'subtotal' => 'Poditog:', 'discount' => 'Skidka:', 'total' => 'ITOGO K OPLATE:',
                'pay_method' => 'Oplata:', 'cash' => 'Nalichnye (Cash)', 'bank' => 'VietQR Perevod', 'card' => 'Karta POS',
                'cash_received' => 'Polucheno:', 'change_due' => 'Sdacha:',
                'qr_prompt' => 'OTSKANIRUYTE VIETQR DLYA OPLATY:', 'holder' => 'POLUCHATEL:',
                'thanks1' => 'Spasibo za vizit!', 'thanks2' => 'Thank you for dining at Bamboo!',
            ],
            'de' => [
                'table' => 'TISCH', 'order' => 'Bestell-Nr.', 'round' => 'Runde', 'time' => 'Uhrzeit', 'guests_unit' => 'Pers.',
                'time_in' => 'Ankunft:          ', 'time_order' => 'Bestellt um:      ',
                'subtotal' => 'Zwischensumme:', 'discount' => 'Rabatt:', 'total' => 'GESAMTBETRAG:',
                'pay_method' => 'Zahlungsart:', 'cash' => 'Barzahlung (Cash)', 'bank' => 'Bankueberweisung', 'card' => 'Kartenzahlung',
                'cash_received' => 'Erhalten:', 'change_due' => 'Rueckgeld:',
                'qr_prompt' => 'VIETQR SCANNEN ZUR ZAHLUNG:', 'holder' => 'INHABER:',
                'thanks1' => 'Vielen Dank fuer Ihren Besuch!', 'thanks2' => 'Auf Wiedersehen im Bamboo Phu Quoc!',
            ],
            'fr' => [
                'table' => 'TABLE', 'order' => 'Commande #', 'round' => 'Service', 'time' => 'Heure', 'guests_unit' => 'pers.',
                'time_in' => 'Arrivee:          ', 'time_order' => 'Commande conf.:   ',
                'subtotal' => 'Sous-total:', 'discount' => 'Remise:', 'total' => 'TOTAL A PAYER:',
                'pay_method' => 'Reglement:', 'cash' => 'Especes (Cash)', 'bank' => 'Virement VietQR', 'card' => 'Carte POS',
                'cash_received' => 'Recu:', 'change_due' => 'Rendu:',
                'qr_prompt' => 'SCANNEZ VIETQR POUR PAYER:', 'holder' => 'TITULAIRE:',
                'thanks1' => 'Merci de votre visite!', 'thanks2' => 'Au plaisir de vous revoir au Bamboo!',
            ],
        ];
        $i18n = $escposI18n[$lang] ?? $escposI18n['en'];

        $out .= $esc . "a\x01"; // Center align
        $out .= $esc . "!\x18"; // Bold + Double height
        $out .= $this->stripVietnameseAccents($payload['title'] ?? 'BAMBOO RESTAURANT') . "\n";
        $out .= $esc . "!\x08";
        $out .= "BAMBOO RESTAURANT PHU QUOC\n";
        $out .= "Dinh Ba, Ong Lang, Phu Quoc\n";
        $out .= $doubleDivider;

        $out .= $esc . "!\x18";
        $tableStr = $this->stripVietnameseAccents(($payload['table_name'] ?? 'MANG VE') . ' - ' . ($payload['zone_name'] ?? ''));
        $out .= trim($tableStr, ' -') . "\n";
        $out .= $esc . "!\x08";

        $out .= $esc . "a\x00";
        $guestNum = (int) ($payload['guest_count'] ?? 0);
        $out .= $i18n['order'] . ": #" . ($payload['order_id'] ?? '---') . " | " . $i18n['round'] . ": #" . ($payload['round_number'] ?? 1);
        if ($guestNum > 0) {
            $out .= " | " . $guestNum . " " . ($i18n['guests_unit'] ?? 'pax');
        }
        $out .= "\n";
        if (!empty($payload['table_opened_at_display'])) {
            $out .= ($i18n['time_in'] ?? 'Time In:') . " " . $payload['table_opened_at_display'] . "\n";
        }
        if (!empty($payload['order_confirmed_at_display'])) {
            $out .= ($i18n['time_order'] ?? 'Order Confirmed:') . " " . $payload['order_confirmed_at_display'] . "\n";
        }
        $out .= $i18n['time'] . ": " . ($payload['created_at_display'] ?? now()->format('H:i d/m/Y')) . "\n";
        $out .= $doubleDivider;

        foreach ($payload['items'] ?? [] as $item) {
            $qty = (int) ($item['qty'] ?? $item['quantity'] ?? 1);
            $rawName = (string) ($item['name_vi'] ?? $item['name'] ?? 'Item');
            if ($lang === 'vi' && str_contains($rawName, ' / ')) {
                $parts = explode(' / ', $rawName, 2);
                $rawName = trim($parts[0]);
            }
            $name = $this->stripVietnameseAccents($rawName);
            $price = number_format((float) ($item['price'] ?? 0), 0, ',', '.');
            $sub = number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.');
            $out .= $esc . "!\x08";
            $out .= sprintf("%02d x %s\n", $qty, $name);
            $out .= sprintf("     %s x %d = %s d\n", $price, $qty, $sub);
        }

        $out .= $doubleDivider;
        $discount = (float) ($payload['discount_amount'] ?? 0);
        $total = number_format((float) ($payload['total_amount'] ?? 0), 0, ',', '.');
        if ($discount > 0) {
            $out .= $esc . "!\x08";
            $out .= $i18n['discount'] . " -" . number_format($discount, 0, ',', '.') . " VND\n";
        }
        $out .= $esc . "!\x18";
        $out .= $i18n['total'] . " " . $total . " VND\n";
        $out .= $esc . "!\x08";
        $out .= $doubleDivider;

        $out .= $this->buildEscPosQrAndFooterCommands($payload, $i18n, $divider);
        $out .= $doubleDivider . "\n\n\n";
        $out .= $gs . "V\x41\x03";

        return $out;
    }

    /**
     * Build hardware GS ( k VietQR + text footer sequence shared with text-mode receipts.
     */
    protected function buildEscPosQrCommands(array $payload): string
    {
        $bankShort = $payload['bank_short_name'] ?? 'ICB';
        $bankAcc = $payload['bank_account'] ?? '106877259008';
        $bankHold = $payload['bank_holder'] ?? 'TA NGOC THU';
        $qrEmvPayload = $payload['vietqr_emv'] ?? self::buildEmvVietQrPayload(
            (float) ($payload['total_amount'] ?? 0),
            'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) ($payload['table_name'] ?? $payload['session_code'] ?? 'TT'))),
            [
                'bank_short_name' => $bankShort,
                'bank_account' => $bankAcc,
                'bank_holder' => $bankHold,
            ]
        );
        if (empty($qrEmvPayload)) {
            return '';
        }
        $qrLen = strlen($qrEmvPayload) + 3;
        $pL = chr($qrLen % 256);
        $pH = chr(intdiv($qrLen, 256));
        return "\x1B" . "a\x01"
            . "\x1D(k\x04\x00\x31\x41\x32\x00"
            . "\x1D(k\x03\x00\x31\x43\x06"
            . "\x1D(k\x03\x00\x31\x45\x31"
            . "\x1D(k" . $pL . $pH . "\x31\x50\x30" . $qrEmvPayload
            . "\x1D(k\x03\x00\x31\x51\x30"
            . "\x1B" . "a\x00";
    }

    protected function buildEscPosQrAndFooterCommands(array $payload, array $i18n, string $divider): string
    {
        $esc = "\x1B";
        $bankShort = $payload['bank_short_name'] ?? 'ICB';
        $bankAcc = $payload['bank_account'] ?? '106877259008';
        $bankHold = $payload['bank_holder'] ?? 'TA NGOC THU';

        $out = $esc . "a\x01";
        $out .= $esc . "!\x08";
        $out .= $i18n['qr_prompt'] . "\n";
        $out .= $this->buildEscPosQrCommands($payload);
        $out .= $esc . "a\x01";
        $out .= $esc . "!\x18";
        $out .= $bankShort . ": " . $bankAcc . "\n";
        $out .= $esc . "!\x08";
        $out .= $i18n['holder'] . " " . strtoupper($bankHold) . "\n";
        $out .= $esc . "!\x00";

        if (!empty($payload['footer_note'])) {
            $cleanFooter = preg_replace('/wifi:[^|•\n\r]+(\||\•|\-)?/i', '', (string) $payload['footer_note']);
            $cleanFooter = preg_replace('/wi-fi:[^|•\n\r]+(\||\•|\-)?/i', '', $cleanFooter);
            $cleanFooter = preg_replace('/pass(word)?:[^|•\n\r]+(\||\•|\-)?/i', '', $cleanFooter);
            $cleanFooter = preg_replace('/\b(wifi|wi-fi)\b/i', '', $cleanFooter);
            $cleanFooter = trim($cleanFooter, " \t\n\r\0\x0B|•-");
            if (!empty($cleanFooter)) {
                $out .= $divider;
                $out .= $esc . "!\x08";
                $out .= $this->stripVietnameseAccents($cleanFooter) . "\n";
            }
        }

        $out .= $divider;
        $out .= $esc . "a\x01";
        $out .= $esc . "!\x08";
        $out .= $i18n['thanks1'] . "\n";
        $out .= $i18n['thanks2'] . "\n";
        $out .= $esc . "!\x00";
        $out .= $esc . "a\x00";

        return $out;
    }

    /**
     * Resolve TrueType font paths for server (Linux DejaVu/Droid) and Windows fallback.
     *
     * @return array{regular: string, bold: string}|null
     */
    public static function resolveRasterFontPair(string $lang): ?array
    {
        $candidates = match (strtolower($lang)) {
            'ru' => [
                ['regular' => '/usr/share/fonts/dejavu/DejaVuSans.ttf', 'bold' => '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf'],
                ['regular' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf', 'bold' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf'],
                ['regular' => 'C:\\Windows\\Fonts\\arial.ttf', 'bold' => 'C:\\Windows\\Fonts\\arialbd.ttf'],
                ['regular' => 'C:\\Windows\\Fonts\\segoeui.ttf', 'bold' => 'C:\\Windows\\Fonts\\segoeuib.ttf'],
            ],
            'ja' => [
                ['regular' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf', 'bold' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf'],
                ['regular' => 'C:\\Windows\\Fonts\\YuGothR.ttc', 'bold' => 'C:\\Windows\\Fonts\\YuGothB.ttc'],
                ['regular' => 'C:\\Windows\\Fonts\\msgothic.ttc', 'bold' => 'C:\\Windows\\Fonts\\msgothic.ttc'],
            ],
            'ko' => [
                ['regular' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf', 'bold' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf'],
                ['regular' => 'C:\\Windows\\Fonts\\malgun.ttf', 'bold' => 'C:\\Windows\\Fonts\\malgunbd.ttf'],
            ],
            'zh' => [
                ['regular' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf', 'bold' => '/usr/share/fonts/google-droid/DroidSansFallback.ttf'],
                ['regular' => 'C:\\Windows\\Fonts\\msyh.ttc', 'bold' => 'C:\\Windows\\Fonts\\msyhbd.ttc'],
                ['regular' => 'C:\\Windows\\Fonts\\simsun.ttc', 'bold' => 'C:\\Windows\\Fonts\\simsun.ttc'],
            ],
            default => [],
        };

        foreach ($candidates as $pair) {
            if (is_file($pair['regular']) && is_readable($pair['regular']) && is_file($pair['bold']) && is_readable($pair['bold'])) {
                return $pair;
            }
        }

        return null;
    }

    /**
     * Render a monochrome raster PNG image (576 dots wide for 80mm / 384 dots for 58mm)
     * for ru/ja/ko/zh receipts. Returns PNG binary string or null if GD/fonts are unavailable.
     */
    public function renderRasterReceiptPng(array $payload, string $paperWidth = '80mm'): ?string
    {
        try {
            $res = $this->renderRasterSectionGdImage($payload, $paperWidth, 'full');
            if (!$res) {
                return null;
            }
            ob_start();
            imagepng($res['image']);
            $png = ob_get_clean();
            imagedestroy($res['image']);
            return is_string($png) && $png !== '' ? $png : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Build monochrome ESC/POS GS v 0 binary for ru/ja/ko/zh receipts + fast hardware GS ( k VietQR.
     */
    public function buildRasterReceiptEscPos(array $payload, string $paperWidth = '80mm'): ?string
    {
        try {
            $top = $this->renderRasterSectionGdImage($payload, $paperWidth, 'top');
            $bottom = $this->renderRasterSectionGdImage($payload, $paperWidth, 'bottom');
            if (!$top || !$bottom) {
                if ($top) {
                    imagedestroy($top['image']);
                }
                if ($bottom) {
                    imagedestroy($bottom['image']);
                }
                return null;
            }

            $topRaster = $this->gdImageToEscPosRaster($top['image'], $top['width'], $top['height']);
            $bottomRaster = $this->gdImageToEscPosRaster($bottom['image'], $bottom['width'], $bottom['height']);
            imagedestroy($top['image']);
            imagedestroy($bottom['image']);

            $out = "\x1B@";
            $out .= $topRaster;
            $out .= "\n";
            $out .= $this->buildEscPosQrCommands($payload);
            $out .= "\n";
            $out .= $bottomRaster;
            $out .= "\n\n\n";
            $out .= "\x1DV\x41\x03";

            return $out;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Fail-safe English fallback payload when raster fonts/GD are unavailable for ru/ja/ko/zh.
     */
    public function buildEnglishFallbackPayload(array $payload): array
    {
        $en = $payload;
        $en['lang'] = 'en';
        $isClosed = stripos((string) ($payload['title'] ?? ''), 'ПРОФОРМ') === false
            && stripos((string) ($payload['title'] ?? ''), '仮') === false
            && stripos((string) ($payload['title'] ?? ''), '임시') === false
            && stripos((string) ($payload['title'] ?? ''), '预定') === false
            && (($payload['title'] ?? '') === 'КАССОВЫЙ ЧЕК' || ($payload['title'] ?? '') === '領収書 / 会計票' || ($payload['title'] ?? '') === '결제 영수증' || ($payload['title'] ?? '') === '结账单 / 发票');
        $en['title'] = $isClosed ? 'RECEIPT / TAX INVOICE' : 'PROFORMA INVOICE';
        $tableObj = !empty($payload['table_id'])
            ? (object) ['name' => $payload['table_name'] ?? 'Table', 'zone_name' => $payload['zone_name'] ?? '']
            : null;
        if ($tableObj) {
            $tStr = (string) ($payload['table_name'] ?? 'Table');
            if (preg_match('/(\S+)$/u', $tStr, $m)) {
                $en['table_name'] = 'Table ' . $m[1];
            }
            $en['zone_name'] = str_contains(mb_strtolower((string) ($payload['zone_name'] ?? ''), 'UTF-8'), 'пляж')
                || str_contains((string) ($payload['zone_name'] ?? ''), 'ビーチ')
                || str_contains((string) ($payload['zone_name'] ?? ''), '해변')
                || str_contains((string) ($payload['zone_name'] ?? ''), '沙滩')
                ? 'Beachfront'
                : 'Bamboo Hall';
        }
        $enItems = [];
        foreach ($payload['items'] ?? [] as $it) {
            $mId = (int) ($it['menu_id'] ?? 0);
            $itName = $mId > 0
                ? $this->translateDishName($mId, (string) ($it['name_vi'] ?? $it['name'] ?? 'Dish'), 'en')
                : (string) ($it['name_vi'] ?? $it['name'] ?? 'Custom Item');
            $it['name_vi'] = $itName;
            $it['name'] = $itName;
            $enItems[] = $it;
        }
        $en['items'] = $enItems;
        return $en;
    }

    /**
     * Render 'top', 'bottom', or 'full' monochrome receipt image via PHP GD + FreeType (>= 24 px glyphs).
     *
     * @return array{image: \GdImage, width: int, height: int}|null
     */
    protected function renderRasterSectionGdImage(array $payload, string $paperWidth, string $section): ?array
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagettftext') || !function_exists('imagettfbbox')) {
            return null;
        }

        $lang = strtolower(trim((string) ($payload['lang'] ?? 'ru')));
        $fonts = self::resolveRasterFontPair($lang);
        if (!$fonts) {
            return null;
        }

        $width = $paperWidth === '58mm' ? 384 : 576;
        $pad = $paperWidth === '58mm' ? 8 : 12;
        $usableW = $width - ($pad * 2);
        $i18n = self::getReceiptI18nAll()[$lang] ?? self::getReceiptI18nAll()['en'];

        $fReg = $fonts['regular'];
        $fBold = $fonts['bold'];
        $fauxBold = ($fReg === $fBold);

        // Font sizes in points (at 96 DPI, 19pt ≈ 25.3 px; ensures readable >= 24 px glyphs on 80mm paper)
        $szTitle = $paperWidth === '58mm' ? 19 : 25;
        $szHeader = $paperWidth === '58mm' ? 17 : 22;
        $szTotal = $paperWidth === '58mm' ? 19 : 24;
        $szBody = $paperWidth === '58mm' ? 15 : 19;
        $szSub = $paperWidth === '58mm' ? 14 : 18;

        $wrapText = static function (string $text, string $font, int $pt, int $maxPx): array {
            $text = trim($text);
            if ($text === '') {
                return [];
            }
            $lines = [];
            $words = preg_split('/\s+/u', $text) ?: [$text];
            $cur = '';
            foreach ($words as $word) {
                $try = $cur === '' ? $word : ($cur . ' ' . $word);
                $box = imagettfbbox($pt, 0, $font, $try);
                $wPx = abs($box[2] - $box[0]);
                if ($wPx <= $maxPx) {
                    $cur = $try;
                } else {
                    if ($cur !== '') {
                        $lines[] = $cur;
                        $cur = $word;
                    } else {
                        // Break long CJK / continuous token character by character
                        $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [$word];
                        $tok = '';
                        foreach ($chars as $ch) {
                            $tryCh = $tok . $ch;
                            $cBox = imagettfbbox($pt, 0, $font, $tryCh);
                            if (abs($cBox[2] - $cBox[0]) <= $maxPx || $tok === '') {
                                $tok = $tryCh;
                            } else {
                                $lines[] = $tok;
                                $tok = $ch;
                            }
                        }
                        $cur = $tok;
                    }
                }
            }
            if ($cur !== '') {
                $lines[] = $cur;
            }
            return $lines;
        };

        $lineHeight = static fn (int $pt): int => (int) ceil($pt * 1.45) + 6;
        $textWidthPx = static function (string $text, string $font, int $pt): int {
            $b = imagettfbbox($pt, 0, $font, $text);
            return abs($b[2] - $b[0]);
        };

        $ops = [];
        $y = 12;

        if ($section === 'top' || $section === 'full') {
            foreach ($wrapText('BAMBOO RESTAURANT', $fBold, $szHeader, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fBold, 'pt' => $szHeader, 'text' => $l, 'y' => $y, 'bold' => true];
                $y += $lineHeight($szHeader);
            }
            foreach ($wrapText((string) ($i18n['address'] ?? 'Phu Quoc'), $fReg, $szSub, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fReg, 'pt' => $szSub, 'text' => $l, 'y' => $y, 'bold' => false];
                $y += $lineHeight($szSub);
            }
            $ops[] = ['type' => 'rule', 'y' => $y + 2, 'thick' => 3];
            $y += 12;

            foreach ($wrapText((string) ($payload['title'] ?? ''), $fBold, $szTitle, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fBold, 'pt' => $szTitle, 'text' => $l, 'y' => $y, 'bold' => true];
                $y += $lineHeight($szTitle);
            }
            $tblZone = trim((string) ($payload['table_name'] ?? '') . (!empty($payload['zone_name']) ? (' (' . $payload['zone_name'] . ')') : ''));
            foreach ($wrapText($tblZone, $fBold, $szHeader, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fBold, 'pt' => $szHeader, 'text' => $l, 'y' => $y, 'bold' => true];
                $y += $lineHeight($szHeader);
            }
            $ops[] = ['type' => 'rule', 'y' => $y + 2, 'thick' => 2];
            $y += 12;

            $guestNum = (int) ($payload['guest_count'] ?? 0);
            $metaLines = [
                ($i18n['bill_code'] ?? 'No') . ': ' . ($payload['session_code'] ?? ('#' . ($payload['order_id'] ?? '---'))),
                ($i18n['time_in'] ?? 'In') . ': ' . ($payload['table_opened_at_display'] ?? ''),
                ($i18n['time_order'] ?? 'Order') . ': ' . ($payload['order_confirmed_at_display'] ?? ''),
                ($i18n['time_print'] ?? 'Print') . ': ' . ($payload['created_at_display'] ?? ''),
            ];
            if ($guestNum > 0) {
                $metaLines[] = ($i18n['guests_label'] ?? 'Guests') . ': ' . $guestNum . ' ' . ($i18n['guests_unit'] ?? '');
            }
            foreach ($metaLines as $mLine) {
                foreach ($wrapText($mLine, $fReg, $szSub, $usableW) as $l) {
                    $ops[] = ['type' => 'left', 'font' => $fReg, 'pt' => $szSub, 'text' => $l, 'y' => $y, 'bold' => false];
                    $y += $lineHeight($szSub);
                }
            }
            $ops[] = ['type' => 'rule', 'y' => $y + 2, 'thick' => 3];
            $y += 12;

            $rightColW = $paperWidth === '58mm' ? 120 : 175;
            $itemLeftMaxW = $usableW - $rightColW - 10;
            foreach ($payload['items'] ?? [] as $it) {
                $qty = (int) ($it['qty'] ?? $it['quantity'] ?? 1);
                $name = (string) ($it['name_vi'] ?? $it['name'] ?? '');
                $priceStr = number_format((float) ($it['price'] ?? 0), 0, ',', '.');
                $subStr = number_format((float) ($it['subtotal'] ?? 0), 0, ',', '.');
                $wrapped = $wrapText($name, $fBold, $szBody, $itemLeftMaxW);
                foreach ($wrapped as $idx => $wLine) {
                    $ops[] = ['type' => 'left', 'font' => $fBold, 'pt' => $szBody, 'text' => $wLine, 'y' => $y, 'bold' => true];
                    if ($idx === 0) {
                        $ops[] = ['type' => 'right', 'font' => $fBold, 'pt' => $szBody, 'text' => $subStr, 'y' => $y, 'bold' => true];
                    }
                    $y += $lineHeight($szBody);
                }
                $qtyDetail = "  {$qty} × {$priceStr}";
                $ops[] = ['type' => 'left', 'font' => $fReg, 'pt' => $szSub, 'text' => $qtyDetail, 'y' => $y, 'bold' => false];
                $y += $lineHeight($szSub) + 2;
            }

            $ops[] = ['type' => 'rule', 'y' => $y + 2, 'thick' => 3];
            $y += 14;

            $subtotalAmt = (float) ($payload['subtotal'] ?? ((float) ($payload['total_amount'] ?? 0) + (float) ($payload['discount_amount'] ?? 0)));
            $discountAmt = (float) ($payload['discount_amount'] ?? 0);
            $totalAmt = (float) ($payload['total_amount'] ?? 0);

            $ops[] = ['type' => 'left', 'font' => $fReg, 'pt' => $szBody, 'text' => (string) ($i18n['subtotal'] ?? 'Subtotal:'), 'y' => $y, 'bold' => false];
            $ops[] = ['type' => 'right', 'font' => $fBold, 'pt' => $szBody, 'text' => number_format($subtotalAmt, 0, ',', '.') . ' ₫', 'y' => $y, 'bold' => true];
            $y += $lineHeight($szBody);

            if ($discountAmt > 0) {
                $ops[] = ['type' => 'left', 'font' => $fReg, 'pt' => $szBody, 'text' => (string) ($i18n['discount'] ?? 'Discount:'), 'y' => $y, 'bold' => false];
                $ops[] = ['type' => 'right', 'font' => $fBold, 'pt' => $szBody, 'text' => '-' . number_format($discountAmt, 0, ',', '.') . ' ₫', 'y' => $y, 'bold' => true];
                $y += $lineHeight($szBody);
            }

            $ops[] = ['type' => 'rule', 'y' => $y + 2, 'thick' => 3];
            $y += 12;
            $ops[] = ['type' => 'left', 'font' => $fBold, 'pt' => $szTotal, 'text' => (string) ($i18n['total'] ?? 'TOTAL:'), 'y' => $y, 'bold' => true];
            $ops[] = ['type' => 'right', 'font' => $fBold, 'pt' => $szTotal, 'text' => number_format($totalAmt, 0, ',', '.') . ' ₫', 'y' => $y, 'bold' => true];
            $y += $lineHeight($szTotal) + 4;
            $ops[] = ['type' => 'rule', 'y' => $y + 2, 'thick' => 3];
            $y += 12;

            foreach ($wrapText((string) ($i18n['qr_prompt'] ?? ''), $fBold, $szSub, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fBold, 'pt' => $szSub, 'text' => $l, 'y' => $y, 'bold' => true];
                $y += $lineHeight($szSub);
            }
        }

        if ($section === 'bottom' || $section === 'full') {
            $bankShort = (string) ($payload['bank_short_name'] ?? 'ICB');
            $bankAcc = (string) ($payload['bank_account'] ?? '106877259008');
            $bankHold = strtoupper((string) ($payload['bank_holder'] ?? 'TA NGOC THU'));
            $ops[] = ['type' => 'center', 'font' => $fBold, 'pt' => $szBody, 'text' => "{$bankShort}: {$bankAcc}", 'y' => $y, 'bold' => true];
            $y += $lineHeight($szBody);
            foreach ($wrapText(trim(($i18n['account_holder'] ?? '') . ' ' . $bankHold), $fReg, $szSub, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fReg, 'pt' => $szSub, 'text' => $l, 'y' => $y, 'bold' => false];
                $y += $lineHeight($szSub);
            }
            $ops[] = ['type' => 'rule', 'y' => $y + 2, 'thick' => 2];
            $y += 12;

            foreach ($wrapText((string) ($i18n['thank_you'] ?? ''), $fBold, $szBody, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fBold, 'pt' => $szBody, 'text' => $l, 'y' => $y, 'bold' => true];
                $y += $lineHeight($szBody);
            }
            foreach ($wrapText((string) ($i18n['tagline'] ?? ''), $fReg, $szSub, $usableW) as $l) {
                $ops[] = ['type' => 'center', 'font' => $fReg, 'pt' => $szSub, 'text' => $l, 'y' => $y, 'bold' => false];
                $y += $lineHeight($szSub);
            }
        }

        $height = max(40, $y + 12);
        $im = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        imagefilledrectangle($im, 0, 0, $width, $height, $white);

        foreach ($ops as $op) {
            if ($op['type'] === 'rule') {
                imagefilledrectangle($im, $pad, $op['y'], $width - $pad, $op['y'] + $op['thick'] - 1, $black);
                continue;
            }
            $pt = $op['pt'];
            $font = $op['font'];
            $txt = $op['text'];
            $baselineY = $op['y'] + (int) ceil($pt * 1.15);
            $wPx = $textWidthPx($txt, $font, $pt);
            $x = match ($op['type']) {
                'center' => max($pad, (int) floor(($width - $wPx) / 2)),
                'right' => max($pad, $width - $pad - $wPx),
                default => $pad,
            };
            imagettftext($im, $pt, 0, $x, $baselineY, $black, $font, $txt);
            // Faux-bold 1px horizontal double-strike for crisp 203-DPI thermal contrast on single-weight fonts
            if (!empty($op['bold']) && $fauxBold) {
                imagettftext($im, $pt, 0, $x + 1, $baselineY, $black, $font, $txt);
            }
        }

        return ['image' => $im, 'width' => $width, 'height' => $height];
    }

    /**
     * Pack a GD image into banded ESC/POS GS v 0 1-bit monochrome raster chunks (<= 320px per band).
     */
    protected function gdImageToEscPosRaster(\GdImage $im, int $width, int $height): string
    {
        $bytesPerRow = intdiv($width, 8);
        $bandMax = 320;
        $out = '';

        for ($yStart = 0; $yStart < $height; $yStart += $bandMax) {
            $bandH = min($bandMax, $height - $yStart);
            $bandBytes = '';
            for ($y = $yStart; $y < $yStart + $bandH; $y++) {
                for ($byteX = 0; $byteX < $bytesPerRow; $byteX++) {
                    $byte = 0;
                    $baseX = $byteX * 8;
                    for ($bit = 0; $bit < 8; $bit++) {
                        $rgb = imagecolorat($im, $baseX + $bit, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        $lum = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
                        if ($lum < 170) {
                            $byte |= (0x80 >> $bit);
                        }
                    }
                    $bandBytes .= chr($byte);
                }
            }
            $out .= "\x1D\x76\x30\x00"
                . chr($bytesPerRow & 0xFF)
                . chr(($bytesPerRow >> 8) & 0xFF)
                . chr($bandH & 0xFF)
                . chr(($bandH >> 8) & 0xFF)
                . $bandBytes;
        }

        return $out;
    }

    /**
     * ESC/POS builder for non-receipt tickets (void tickets and kitchen/bar station slips).
     */
    protected function buildNonReceiptEscPos(array $payload, string $paperWidth = '80mm'): string
    {
        $cols = $paperWidth === '58mm' ? 32 : 48;
        $divider = str_repeat('-', $cols) . "\n";
        $doubleDivider = str_repeat('=', $cols) . "\n";

        $esc = "\x1B";
        $gs = "\x1D";

        $out = $esc . "@"; // Initialize printer
        if (!empty($payload['is_zreport'])) {
            $fmt = static fn ($v): string => number_format((float) $v, 0, ',', '.') . ' d';
            $out .= $esc . "a\x01"; // Center
            $out .= $esc . "!\x18";
            $out .= "BAMBOO RESTAURANT PHU QUOC\n";
            $out .= "BAO CAO CHOT CA (Z-REPORT)\n";
            $out .= $esc . "!\x00";
            $out .= "Ngay: " . ($payload['report_date'] ?? '') . " | Gio chot: " . ($payload['report_time'] ?? '') . "\n";
            if (!empty($payload['closed_by'])) {
                $out .= "Nguoi chot: " . $this->stripVietnameseAccents((string) $payload['closed_by']) . "\n";
            }
            $out .= $esc . "a\x00";
            $out .= $doubleDivider;
            $out .= $esc . "!\x08";
            $out .= "DOANH THU THUC TE: " . $fmt($payload['real_revenue'] ?? 0) . "\n";
            $out .= $esc . "!\x00";
            $out .= "So hoa don chinh thuc: " . (int) ($payload['real_bills_count'] ?? 0) . " bill\n";
            $out .= "Tien giam gia / VIP:   -" . $fmt($payload['discount_total'] ?? 0) . "\n";
            $out .= $divider;
            $out .= "CHI TIET THANH TOAN:\n";
            $out .= " - Tien mat:           " . $fmt($payload['cash_revenue'] ?? 0) . "\n";
            $out .= " - Quet the POS:       " . $fmt($payload['card_revenue'] ?? 0) . "\n";
            $out .= " - Chuyen khoan / QR:  " . $fmt($payload['bank_revenue'] ?? 0) . "\n";
            if ((float) ($payload['other_revenue'] ?? 0) > 0) {
                $out .= " - Khac:               " . $fmt($payload['other_revenue']) . "\n";
            }
            $out .= $divider;
            $out .= "Mon bi huy hom nay:    " . (int) ($payload['voids_count'] ?? 0) . " luot (" . $fmt($payload['voids_amount'] ?? 0) . ")\n";
            $out .= "Ban dang mo hien tai:  " . (int) ($payload['open_tables_count'] ?? 0) . " ban (" . $fmt($payload['open_tables_amount'] ?? 0) . ")\n";
            $out .= "Don test da tach:      " . (int) ($payload['test_bills_count'] ?? 0) . " bill\n";
        } elseif (!empty($payload['is_void_ticket'])) {
            // VOID / CANCEL TICKET - BÁO HỦY MÓN BẾP / BAR (TIẾNG VIỆT RÕ RÀNG, CỠ CHỮ VỪA PHẢI)
            $out .= $esc . "a\x01"; // Center align
            $out .= $esc . "!\x18"; // Double height + Bold (cỡ chữ trung bình, rõ nét, không tràn dòng)
            $stationTitle = ($payload['station'] ?? 'kitchen') === 'bar' ? 'BAO HUY DO UONG - QUAY BAR' : 'BAO HUY MON - BEP NONG';
            $out .= "*** " . $stationTitle . " ***\n";

            $tableStr = mb_strtoupper($this->stripVietnameseAccents(($payload['table_name'] ?? 'BAN') . ' (' . ($payload['zone_name'] ?? '') . ')'), 'UTF-8');
            $out .= $esc . "!\x18";
            $out .= trim($tableStr) . "\n";
            $out .= $esc . "!\x08";

            $out .= $esc . "a\x00";
            $out .= "Thoi gian: " . ($payload['created_at_display'] ?? now()->format('H:i:s d/m/Y')) . "\n";
            $out .= "Nhan vien bao: " . $this->stripVietnameseAccents($payload['cancelled_by'] ?? 'Nhan vien phuc vu') . "\n";
            $out .= $doubleDivider;

            $itemNameRaw = $payload['item_name'] ?? 'Mon an';
            if (str_contains($itemNameRaw, ' / ')) {
                $parts = explode(' / ', $itemNameRaw, 2);
                $itemNameRaw = trim($parts[0]);
            }
            $itemName = mb_convert_case($this->stripVietnameseAccents($itemNameRaw), MB_CASE_TITLE, 'UTF-8');
            $qty = (int) ($payload['qty_cancelled'] ?? 1);
            $out .= $esc . "!\x18"; // Cỡ chữ trung bình + Đậm rõ ràng
            $out .= sprintf("-- HUY: %s - %02d --\n", $itemName, $qty);
            $out .= $esc . "!\x08";

            $out .= $divider;
            $out .= "LY DO HUY: " . $this->stripVietnameseAccents($payload['cancel_reason'] ?? 'Khach doi y') . "\n";
            $out .= $doubleDivider;
            $out .= $esc . "a\x01";
            $out .= $esc . "!\x18";
            $out .= ">> DUNG CHE BIEN MON NAY! <<\n";
            $out .= $esc . "!\x00";
            $out .= $esc . "a\x00";
        } else {
            // Station Order Ticket (Kitchen / Bar) - 100% Tiếng Việt rõ ràng, cỡ chữ trung bình, đậm nét
            $out .= $esc . "a\x01"; // Center align
            $rawTitle = (string) ($payload['station_name'] ?? ($payload['title'] ?? 'PHIEU CHE BIEN'));
            // Loại bỏ mọi cụm tiếng Anh trong ngoặc nếu có
            $rawTitle = preg_replace('/\s*\((KITCHEN TICKET|BAR TICKET|KITCHEN|BAR)\)/i', '', $rawTitle);
            $stName = mb_strtoupper($this->stripVietnameseAccents(trim($rawTitle)), 'UTF-8');
            if ($stName === '' || str_contains($stName, 'KITCHEN')) {
                $stName = 'PHIEU BEP NONG';
            } elseif (str_contains($stName, 'BAR')) {
                $stName = 'PHIEU QUAY BAR';
            }

            $out .= $esc . "!\x18"; // Cỡ chữ trung bình (Double Height + Bold), vừa vặn khổ giấy, không tràn dòng
            $out .= "*** " . $stName . " ***\n";

            $tableStr = mb_strtoupper($this->stripVietnameseAccents(($payload['table_name'] ?? 'BAN') . (!empty($payload['zone_name']) ? ' - ' . $payload['zone_name'] : '')), 'UTF-8');
            $out .= $esc . "!\x18"; // Double Height + Bold
            $out .= trim($tableStr) . "\n";
            $out .= $esc . "!\x08"; // Bold normal height

            $out .= $esc . "a\x00"; // Left align
            $guestNum = (int) ($payload['guest_count'] ?? 0);
            $out .= "Ma don: #" . ($payload['order_id'] ?? '---') . " | Luot goi: #" . ($payload['round_number'] ?? 1);
            if ($guestNum > 0) {
                $out .= " | So khach: " . sprintf('%02d', $guestNum) . " nguoi";
            }
            $out .= "\n";
            $out .= "Gio khach vao ban:  " . ($payload['table_opened_at_display'] ?? ($payload['created_at_display'] ?? now()->timezone('Asia/Ho_Chi_Minh')->format('H:i (d/m/Y)'))) . "\n";
            $out .= "Gio xac nhan order: " . ($payload['order_confirmed_at_display'] ?? ($payload['created_at_display'] ?? now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s (d/m/Y)'))) . "\n";
            $out .= $doubleDivider;

            foreach ($payload['items'] ?? [] as $item) {
                $qty = (int) ($item['qty'] ?? $item['quantity'] ?? 1);
                $mId = (int) ($item['menu_id'] ?? 0);
                $rawName = (string) ($item['name_vi'] ?? $item['name'] ?? 'Mon');
                $cleanVi = $this->translateDishName($mId, $rawName, 'vi');
                if (str_contains($cleanVi, ' / ')) {
                    $parts = explode(' / ', $cleanVi, 2);
                    $cleanVi = trim($parts[0]);
                }
                $name = mb_convert_case($this->stripVietnameseAccents($cleanVi), MB_CASE_TITLE, 'UTF-8');
                $out .= $esc . "!\x18"; // Cỡ chữ trung bình + Đậm (Double Height + Bold): rất rõ ràng, dễ đọc
                $out .= sprintf("%s - %02d\n", $name, $qty);
                $out .= $esc . "!\x08";
                if (!empty($item['note'])) {
                    $out .= "    * Ghi chu: " . $this->stripVietnameseAccents($item['note']) . "\n";
                }
            }

            if (!empty($payload['order_note'])) {
                $out .= $divider;
                $out .= $esc . "!\x08";
                $out .= "Ghi chu chung: " . $this->stripVietnameseAccents($payload['order_note']) . "\n";
            }
            $out .= $esc . "!\x00";
        }

        $out .= $doubleDivider . "\n\n\n";
        $out .= $gs . "V\x41\x03"; // Partial cut

        return $out;
    }

    /**
     * Build RawBT Android/Sunmi Intent URL for 1-tap printing on handheld Android POS.
     */
    public function buildRawBtIntentUrl(array $payload, string $paperWidth = '80mm'): string
    {
        $binary = $this->buildEscPosBinary($payload, $paperWidth);

        return 'rawbt:base64,' . base64_encode($binary);
    }

    /**
     * Map common Vietnamese bank names, shortcodes, and typos to standard Napas/VietQR codes.
     */
    public static function normalizeBankCode(string $bank): string
    {
        $cleaned = strtolower(trim($bank));
        $cleaned = (string) preg_replace('/[^a-z0-9]/', '', $cleaned);

        $map = [
            'icb' => 'ICB',
            'ctg' => 'ICB',
            'vietin' => 'ICB',
            'viettin' => 'ICB',
            'vietinbank' => 'ICB',
            'viettinbank' => 'ICB',
            'vcb' => 'VCB',
            'vietcom' => 'VCB',
            'vietcombank' => 'VCB',
            'bidv' => 'BIDV',
            'vba' => 'VBA',
            'agri' => 'VBA',
            'agribank' => 'VBA',
            'mb' => 'MB',
            'mbbank' => 'MB',
            'tcb' => 'TCB',
            'techcom' => 'TCB',
            'techcombank' => 'TCB',
            'acb' => 'ACB',
            'vpb' => 'VPB',
            'vpbank' => 'VPB',
            'tpb' => 'TPB',
            'tpbank' => 'TPB',
            'stb' => 'STB',
            'sacom' => 'STB',
            'sacombank' => 'STB',
            'hdb' => 'HDB',
            'hdbank' => 'HDB',
            'vib' => 'VIB',
            'shb' => 'SHB',
            'eib' => 'EIB',
            'exim' => 'EIB',
            'eximbank' => 'EIB',
            'msb' => 'MSB',
            'seab' => 'SEAB',
            'seabank' => 'SEAB',
            'ocb' => 'OCB',
            'lpb' => 'LPB',
            'lpbank' => 'LPB',
            'pvcb' => 'PVCB',
            'pvcombank' => 'PVCB',
            'shbvn' => 'SHBVN',
            'shinhan' => 'SHBVN',
            'shinhanbank' => 'SHBVN',
            'woo' => 'WOO',
            'woori' => 'WOO',
            'wooribank' => 'WOO',
            'nab' => 'NAB',
            'namabank' => 'NAB',
            'klb' => 'KLB',
            'kienlong' => 'KLB',
            'kienlongbank' => 'KLB',
            'cake' => 'CAKE',
            'timo' => 'TIMO',
        ];

        return $map[$cleaned] ?? strtoupper($cleaned ?: 'ICB');
    }

    /**
     * Generate Dynamic VietQR Image URL for bank transfer checkout.
     * Auto-resolves from bamboo_cms_settings if not explicitly provided,
     * sanitizes account numbers, and normalizes bank short codes.
     */
    public static function generateVietQrUrl(float|int $amount, string $description, array $bankConfig = []): string
    {
        if (empty($bankConfig['bank_account']) && empty($bankConfig['account_no'])) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('bamboo_cms_settings')) {
                    $cms = \Illuminate\Support\Facades\DB::table('bamboo_cms_settings')
                        ->whereIn('key', ['bank_short_name', 'bank_account', 'bank_holder'])
                        ->pluck('value', 'key')
                        ->toArray();
                    $bankConfig = array_merge($cms, $bankConfig);
                }
            } catch (\Throwable $e) {
                // Ignore DB error, use fallback
            }
        }

        $rawBank = $bankConfig['bank_short_name'] ?? $bankConfig['bank_code'] ?? 'ICB';
        $bankId = self::normalizeBankCode((string) $rawBank);

        $rawAccount = (string) ($bankConfig['bank_account'] ?? $bankConfig['account_no'] ?? '106877259008');
        $accountNo = preg_replace('/[^a-zA-Z0-9]/', '', $rawAccount) ?: '106877259008';

        $rawHolder = (string) ($bankConfig['bank_holder'] ?? $bankConfig['account_name'] ?? 'TA NGOC THU');
        $accountName = urlencode(strtoupper(trim($rawHolder)));

        $addInfo = urlencode($description);
        $intAmount = max(0, (int) round($amount));

        return "https://img.vietqr.io/image/{$bankId}-{$accountNo}-compact2.png?amount={$intAmount}&addInfo={$addInfo}&accountName={$accountName}";
    }

    /**
     * Map VietQR Bank Short Code to 6-digit NAPAS Bank BIN.
     */
    public static function getBankBin(string $bankCode): string
    {
        $code = self::normalizeBankCode($bankCode);
        $bins = [
            'ICB' => '970415',
            'VCB' => '970436',
            'BIDV' => '970418',
            'VBA' => '970405',
            'MB' => '970422',
            'TCB' => '970407',
            'ACB' => '970416',
            'VPB' => '970432',
            'TPB' => '970423',
            'STB' => '970403',
            'HDB' => '970437',
            'VIB' => '970441',
            'SHB' => '970443',
            'EIB' => '970431',
            'MSB' => '970426',
            'SEAB' => '970440',
            'OCB' => '970448',
            'LPB' => '970449',
            'NAB' => '970428',
            'BAB' => '970409',
            'ABB' => '970425',
            'SCB' => '970429',
            'PGB' => '970430',
            'NVB' => '970419',
        ];
        return $bins[$code] ?? (preg_match('/^\d{6}$/', $code) ? $code : '970415');
    }

    private static function emvTlv(string $tag, string $value): string
    {
        return $tag . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    public static function crc16CcittFalse(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= (ord($data[$i]) << 8);
            for ($j = 0; $j < 8; $j++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * Build standard NAPAS 247 / EMVCo VietQR payload string (scannable by all Vietnamese banking apps).
     */
    public static function buildEmvVietQrPayload(float|int $amount, string $description, array $bankConfig = []): string
    {
        if (empty($bankConfig['bank_account']) && empty($bankConfig['account_no'])) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('bamboo_cms_settings')) {
                    $cms = \Illuminate\Support\Facades\DB::table('bamboo_cms_settings')
                        ->whereIn('key', ['bank_short_name', 'bank_account', 'bank_holder'])
                        ->pluck('value', 'key')
                        ->toArray();
                    $bankConfig = array_merge($cms, $bankConfig);
                }
            } catch (\Throwable $e) {
                // Use fallback
            }
        }

        $rawBank = $bankConfig['bank_short_name'] ?? $bankConfig['bank_code'] ?? 'ICB';
        $bankBin = self::getBankBin((string) $rawBank);
        $rawAccount = (string) ($bankConfig['bank_account'] ?? $bankConfig['account_no'] ?? '106877259008');
        $accountNo = preg_replace('/[^a-zA-Z0-9]/', '', $rawAccount) ?: '106877259008';

        $cleanDesc = preg_replace('/[^a-zA-Z0-9 ]/', '', (new self())->stripVietnameseAccents($description));
        $cleanDesc = substr(trim((string) $cleanDesc), 0, 50);

        $intAmount = max(0, (int) round($amount));

        $beneficiaryInfo = self::emvTlv('00', $bankBin) . self::emvTlv('01', $accountNo);
        $merchantAccount = self::emvTlv('00', 'A000000727')
            . self::emvTlv('01', $beneficiaryInfo)
            . self::emvTlv('02', 'QRIBFTTA');

        $payload = self::emvTlv('00', '01')
            . self::emvTlv('01', $intAmount > 0 ? '12' : '11')
            . self::emvTlv('38', $merchantAccount)
            . self::emvTlv('53', '704');

        if ($intAmount > 0) {
            $payload .= self::emvTlv('54', (string) $intAmount);
        }

        $payload .= self::emvTlv('58', 'VN');

        if ($cleanDesc !== '') {
            $payload .= self::emvTlv('62', self::emvTlv('08', $cleanDesc));
        }

        $payload .= '6304';
        return $payload . self::crc16CcittFalse($payload);
    }

    public function stripVietnameseAccents(string $str): string
    {
        $accents = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
            'À'=>'A','Á'=>'A','Ạ'=>'A','Ả'=>'A','Ã'=>'A','Â'=>'A','Ầ'=>'A','Ấ'=>'A','Ậ'=>'A','Ẩ'=>'A','Ẫ'=>'A','Ă'=>'A','Ằ'=>'A','Ắ'=>'A','Ặ'=>'A','Ẳ'=>'A','Ẵ'=>'A',
            'È'=>'E','É'=>'E','Ẹ'=>'E','Ẻ'=>'E','Ẽ'=>'E','Ê'=>'E','Ề'=>'E','Ế'=>'E','Ệ'=>'E','Ể'=>'E','Ễ'=>'E',
            'Ì'=>'I','Í'=>'I','Ị'=>'I','Ỉ'=>'I','Ĩ'=>'I',
            'Ò'=>'O','Ó'=>'O','Ọ'=>'O','Ỏ'=>'O','Õ'=>'O','Ô'=>'O','Ồ'=>'O','Ố'=>'O','Ộ'=>'O','Ổ'=>'O','Ỗ'=>'O','Ơ'=>'O','Ờ'=>'O','Ớ'=>'O','Ợ'=>'O','Ở'=>'O','Ỡ'=>'O',
            'Ù'=>'U','Ú'=>'U','Ụ'=>'U','Ủ'=>'U','Ũ'=>'U','Ư'=>'U','Ừ'=>'U','Ứ'=>'U','Ự'=>'U','Ử'=>'U','Ữ'=>'U',
            'Ỳ'=>'Y','Ý'=>'Y','Ỵ'=>'Y','Ỷ'=>'Y','Ỹ'=>'Y','Đ'=>'D',
        ];

        return strtr($str, $accents);
    }

    /**
     * Build a 10-minute Laravel temporary signed URL for thermal print / receipt routes (zero ?token= in URL).
     *
     * @param  array<string, scalar>  $extraParams
     */
    public static function buildSignedPrintUrl(string $type, int $id, array $extraParams = [], int $ttlMinutes = 10): string
    {
        $params = array_merge(['type' => $type, 'id' => $id], $extraParams);

        return URL::temporarySignedRoute('bamboo.print', now()->addMinutes($ttlMinutes), $params);
    }
}
