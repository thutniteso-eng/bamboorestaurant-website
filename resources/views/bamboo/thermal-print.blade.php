<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>In Phiếu Nhiệt ({{ $paperWidth }}) — Bamboo Restaurant Phú Quốc</title>
    @php
        $fontChoice = strtolower(request('font', $fontChoice ?? 'arial'));
        $fontFamily = match($fontChoice) {
            'times', 'times new roman' => "'Times New Roman', Times, serif",
            'roboto' => "'Roboto', 'Segoe UI', Arial, sans-serif",
            'monospace', 'courier' => "'Courier New', Courier, monospace",
            default => "'Arial', 'Segoe UI', Tahoma, system-ui, -apple-system, sans-serif",
        };

        $sizeChoice = strtolower(request('size', $sizeChoice ?? 'standard'));
        $baseFontSize = match($sizeChoice) {
            'compact' => ($paperWidth === '58mm' ? '10px' : '11px'),
            'large' => ($paperWidth === '58mm' ? '12px' : '14px'),
            'extralarge' => ($paperWidth === '58mm' ? '13px' : '15.5px'),
            default => ($paperWidth === '58mm' ? '11px' : '12.5px'),
        };
        $titleFontSize = match($sizeChoice) {
            'compact' => ($paperWidth === '58mm' ? '13px' : '16px'),
            'large' => ($paperWidth === '58mm' ? '16px' : '20px'),
            'extralarge' => ($paperWidth === '58mm' ? '18px' : '22px'),
            default => ($paperWidth === '58mm' ? '15px' : '18px'),
        };
    @endphp
    <style>
        @page {
            size: {{ $paperWidth }} auto;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: {!! $fontFamily !!};
            background: #e9ecef;
            margin: 0;
            padding: 16px 0;
            color: #000;
            -webkit-font-smoothing: antialiased;
        }
        .print-toolbar {
            max-width: 540px;
            margin: 0 auto 14px;
            background: #1A1614;
            color: #fff;
            padding: 10px 14px;
            border-radius: 10px;
            font-family: 'Arial', sans-serif;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: space-between;
            align-items: center;
        }
        .print-toolbar a, .print-toolbar button, .print-toolbar select {
            text-decoration: none;
            border: none;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-print-now { background: #D4A359; color: #1A1614; }
        .btn-rawbt { background: #2D5A27; color: #fff; }
        .btn-size { background: #333; color: #fff; }
        .btn-size.active { background: #9E2A2B; color: #fff; }

        .ticket-sheet {
            font-family: {!! $fontFamily !!};
            width: {{ $paperWidth === '58mm' ? '58mm' : '80mm' }};
            box-sizing: border-box;
            margin: 0 auto;
            background: #fff;
            padding: {{ $paperWidth === '58mm' ? '3mm' : '4.5mm' }};
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            font-size: {{ $baseFontSize }};
            line-height: 1.38;
            color: #000;
            font-weight: 700;
        }
        .t-center { text-align: center; }
        .t-right { text-align: right; }
        .t-bold { font-weight: 900; color: #000; }
        .t-title {
            font-size: {{ $titleFontSize }};
            font-weight: 900;
            text-transform: uppercase;
            margin: 3px 0;
            color: #000;
        }
        .t-table-box {
            border: 2px solid #000;
            padding: 5px 4px;
            margin: 5px 0;
            text-align: center;
            font-size: {{ $paperWidth === '58mm' ? '15px' : '18px' }};
            font-weight: 900;
            color: #000;
        }
        .t-divider {
            border-top: 1.5px dashed #000;
            margin: 6px 0;
        }
        .t-double-divider {
            border-top: 2.5px solid #000;
            margin: 6px 0;
        }
        table.t-items {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            color: #000;
        }
        table.t-items th, table.t-items td {
            padding: 5px 2px;
            vertical-align: top;
            color: #000;
            font-weight: 800;
        }
        table.t-items th {
            white-space: nowrap;
        }
        table.t-items td:first-child {
            word-break: break-word;
            overflow-wrap: anywhere;
            padding-right: 4px;
        }
        .station-ticket-item {
            font-size: {{ $paperWidth === '58mm' ? '13.5px' : '15.5px' }};
            font-weight: 800;
            padding: 5px 0;
            border-bottom: 1.5px dashed #000;
            color: #000;
        }
        .vietqr-print-box {
            text-align: center;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px dashed #000;
        }
        .vietqr-print-box img {
            width: {{ $paperWidth === '58mm' ? '140px' : '180px' }};
            height: auto;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .print-toolbar { display: none !important; }
            .ticket-sheet { box-shadow: none; margin: 0; width: 100%; }
        }
    </style>
</head>
<body>

<div class="print-toolbar">
    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
        <!-- Paper Width -->
        <a href="{{ request()->fullUrlWithQuery(['paper' => '80mm']) }}" class="btn-size {{ $paperWidth === '80mm' ? 'active' : '' }}">80mm</a>
        <a href="{{ request()->fullUrlWithQuery(['paper' => '58mm']) }}" class="btn-size {{ $paperWidth === '58mm' ? 'active' : '' }}">58mm</a>

        <!-- Font Family Selector -->
        <select class="btn-size" style="padding: 5px 8px; cursor: pointer; outline: none; background: #262626; color: #fff; border: 1px solid #444;" onchange="updateQueryParam('font', this.value)">
            <option value="arial" {{ $fontChoice === 'arial' ? 'selected' : '' }}>Font: Arial</option>
            <option value="times" {{ ($fontChoice === 'times' || $fontChoice === 'times new roman') ? 'selected' : '' }}>Font: Times New Roman</option>
            <option value="roboto" {{ $fontChoice === 'roboto' ? 'selected' : '' }}>Font: Roboto</option>
            <option value="monospace" {{ ($fontChoice === 'monospace' || $fontChoice === 'courier') ? 'selected' : '' }}>Font: Courier (Mono)</option>
        </select>

        <!-- Font Size Scale Selector -->
        <select class="btn-size" style="padding: 5px 8px; cursor: pointer; outline: none; background: #262626; color: #fff; border: 1px solid #444;" onchange="updateQueryParam('size', this.value)">
            <option value="compact" {{ $sizeChoice === 'compact' ? 'selected' : '' }}>Cỡ: Nhỏ (90%)</option>
            <option value="standard" {{ $sizeChoice === 'standard' ? 'selected' : '' }}>Cỡ: Chuẩn (100%)</option>
            <option value="large" {{ $sizeChoice === 'large' ? 'selected' : '' }}>Cỡ: Lớn (110%)</option>
            <option value="extralarge" {{ $sizeChoice === 'extralarge' ? 'selected' : '' }}>Cỡ: Rất lớn (125%)</option>
        </select>

        @if($mode === 'receipt' && !empty($receiptI18nAll))
            <!-- Language Selector for Multi-National Guests -->
            <select class="btn-size" style="padding: 5px 8px; cursor: pointer; outline: none; background: #262626; color: #fff; border: 1px solid #444;" onchange="updateQueryParam('lang', this.value)">
                @foreach($receiptI18nAll as $lCode => $lMeta)
                    <option value="{{ $lCode }}" {{ ($lang ?? 'vi') === $lCode ? 'selected' : '' }}>
                        {{ $lMeta['flag'] }} {{ $lMeta['lang_name'] }}
                    </option>
                @endforeach
            </select>
        @endif
    </div>
    <div style="display: flex; gap: 6px;">
        <button type="button" class="btn-print-now" onclick="doPrintNow()">🖨️ In Ngay (USB/LAN)</button>
        <a href="{{ $rawBtUrl }}" class="btn-rawbt">📱 In RawBT / Sunmi</a>
    </div>
</div>

<div class="print-toolbar" style="margin-top: -6px; margin-bottom: 12px; padding: 6px;">
    <button type="button" onclick="doPrintNow()" style="width: 100%; font-size: 14px; padding: 10px; background: #2E7D32; color: #fff; border-radius: 8px; font-weight: bold; cursor: pointer; border: none; box-shadow: 0 3px 8px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; gap: 8px;">
        <span style="font-size: 18px;">🖨️</span> BẤM VÀO ĐÂY ĐỂ IN PHIẾU NGAY (BẢN IN {{ $paperWidth }})
    </button>
</div>

<script>
function updateQueryParam(key, val) {
    const url = new URL(window.location.href);
    url.searchParams.set(key, val);
    window.location.href = url.toString();
}
</script>

<div class="ticket-sheet">
    @if($mode === 'void_ticket' || !empty($payload['is_void_ticket']))
        <!-- PHIẾU BÁO HỦY MÓN - BẾP NÓNG / QUẦY BAR (MÓN BỊ HỦY BỊ GẠCH NGANG) -->
        <div style="background: #000; color: #fff; padding: 6px 4px; text-align: center; border-radius: 4px; margin-bottom: 8px;">
            <div style="font-size: {{ $paperWidth === '58mm' ? '15px' : '18px' }}; font-weight: 900; letter-spacing: 0.5px;">
                ❌ {{ mb_strtoupper($payload['station_label'] ?? (($payload['station'] ?? 'kitchen') === 'bar' ? 'BÁO HỦY ĐỒ UỐNG (BAR)' : 'BÁO HỦY MÓN (BẾP)'), 'UTF-8') }}
            </div>
        </div>

        <div class="t-table-box" style="margin: 0 0 6px 0; padding: 6px 2px; font-size: {{ $paperWidth === '58mm' ? '18px' : '22px' }}; letter-spacing: 0.5px; border: 2px dashed #000;">
            {{ mb_strtoupper($payload['table_name'] ?? 'BÀN', 'UTF-8') }}
            @if(!empty($payload['zone_name']))
                <span style="font-size: {{ $paperWidth === '58mm' ? '11px' : '13px' }}; font-weight: normal; display: block; margin-top: 2px;">
                    Khu: {{ mb_convert_case($payload['zone_name'], MB_CASE_TITLE, 'UTF-8') }}
                </span>
            @endif
        </div>

        <div style="font-size: 12px; margin-bottom: 6px; border-bottom: 1px solid #000; padding-bottom: 4px;">
            <div>Thời gian hủy: <strong>{{ $payload['created_at_display'] ?? now()->format('H:i:s d/m/Y') }}</strong></div>
            <div>Nhân viên báo hủy: <strong>{{ $payload['cancelled_by'] ?? 'Nhân viên phục vụ' }}</strong></div>
        </div>

        <!-- MÓN BỊ HỦY ĐƯỢC GẠCH NGANG RÕ RÀNG -->
        <div style="padding: 10px 4px; background: #fff5f5; border: 2px solid #000; border-radius: 4px; margin-bottom: 8px;">
            <div style="font-size: 12px; font-weight: bold; color: #b00; margin-bottom: 4px;">
                ⚠️ MÓN ĐÃ HỦY (DỪNG CHẾ BIẾN NGAY):
            </div>
            @php
                $qtyVoid = (int) ($payload['qty_cancelled'] ?? 1);
                $qtyVoidFormatted = sprintf('%02d', $qtyVoid);
                $rawVoidName = $payload['item_name'] ?? 'Món ăn';
                if (str_contains($rawVoidName, ' / ')) {
                    $parts = explode(' / ', $rawVoidName, 2);
                    $rawVoidName = trim($parts[0]);
                }
                $cleanVoidName = mb_convert_case($rawVoidName, MB_CASE_TITLE, 'UTF-8');
            @endphp
            <div style="font-size: {{ $paperWidth === '58mm' ? '16px' : '19px' }}; font-weight: 900; line-height: 1.25; text-decoration: line-through; text-decoration-thickness: 3px; color: #000;">
                <s>{{ $cleanVoidName }} - {{ $qtyVoidFormatted }}</s>
            </div>
            @if(!empty($payload['cancel_reason']))
                <div style="margin-top: 6px; font-size: 13px; font-weight: bold; color: #000;">
                    👉 Lý do hủy: <span style="background: #ffeb3b; padding: 1px 6px;">{{ $payload['cancel_reason'] }}</span>
                </div>
            @endif
        </div>

        <div class="t-double-divider" style="margin: 8px 0 4px 0;"></div>
        <div class="t-center" style="font-size: 12px; font-weight: 900;">
            *** ĐẦU BẾP / PHA CHẾ DỪNG NẤU MÓN NÀY ***
        </div>
    @elseif($mode === 'station_ticket')
        <!-- PHIẾU CHẾ BIẾN BẾP NÓNG / QUẦY BAR (100% TIẾNG VIỆT - CỠ CHỮ TRUNG BÌNH RÕ RÀNG - SỐ LƯỢNG CỤ THỂ 01, 02...) -->
        @php
            $rawStationLabel = (string) ($payload['station_label'] ?? $payload['title'] ?? 'PHIẾU CHẾ BIẾN');
            $cleanStationLabel = preg_replace('/\s*\((KITCHEN TICKET|BAR TICKET|KITCHEN|BAR)\)/i', '', $rawStationLabel);
            $cleanStationLabel = trim((string) $cleanStationLabel) ?: 'PHIẾU CHẾ BIẾN';
            $viOverrides = [
                'Coconut with Rum' => 'Dừa Tươi Pha Rượu Rum',
                'Whisky Coconut Coffee' => 'Cà Phê Dừa Pha Whisky',
                'Bailey Coconut Coffee' => 'Cà Phê Dừa Pha Baileys',
                'Coca-Cola / Sprite / Soda' => 'Nước Ngọt Coca / Sprite / Soda',
            ];
        @endphp
        <div class="t-table-box" style="margin: 0 0 6px 0; padding: 5px 4px; font-size: {{ $paperWidth === '58mm' ? '15.5px' : '18px' }}; letter-spacing: 0.3px;">
            {{ mb_strtoupper($payload['table_name'] ?? 'BÀN', 'UTF-8') }}
            @if(!empty($payload['zone_name']))
                <span style="font-size: {{ $paperWidth === '58mm' ? '11.5px' : '13px' }}; font-weight: 800; display: block; margin-top: 2px; color: #000;">
                    Khu vực: {{ mb_convert_case($payload['zone_name'], MB_CASE_TITLE, 'UTF-8') }}
                </span>
            @endif
        </div>

        <div style="display: flex; justify-content: space-between; align-items: baseline; font-weight: 900; font-size: {{ $paperWidth === '58mm' ? '12.5px' : '14px' }}; margin-bottom: 3px; color: #000;">
            <span>{{ mb_strtoupper($cleanStationLabel, 'UTF-8') }}</span>
            <span style="font-size: {{ $paperWidth === '58mm' ? '11.5px' : '12.5px' }}; font-weight: 800; color: #000;">
                Lượt gọi #{{ $payload['round_number'] ?? 1 }}
            </span>
        </div>
        <div style="border: 1.5px solid #000; border-radius: 4px; padding: 4px 6px; margin: 3px 0 5px 0; font-size: {{ $paperWidth === '58mm' ? '11.5px' : '12.5px' }}; font-weight: 800; color: #000; line-height: 1.4;">
            <div>🕒 Giờ khách vào bàn: <strong style="font-weight: 900;">{{ $payload['table_opened_at_display'] ?? ($payload['created_at_display'] ?? now()->timezone('Asia/Ho_Chi_Minh')->format('H:i (d/m/Y)')) }}</strong></div>
            <div>✅ Giờ xác nhận order: <strong style="font-weight: 900;">{{ $payload['order_confirmed_at_display'] ?? ($payload['created_at_display'] ?? now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s (d/m/Y)')) }}</strong></div>
            @if(!empty($payload['guest_count']))
                <div>👥 Số lượng khách: <strong style="font-weight: 900;">{{ str_pad((string)$payload['guest_count'], 2, '0', STR_PAD_LEFT) }} NGƯỜI</strong></div>
            @endif
        </div>
        <div class="t-double-divider" style="margin: 4px 0 6px 0;"></div>

        <!-- DANH SÁCH MÓN CẦN CHẾ BIẾN / PHA CHẾ (100% TIẾNG VIỆT, CỠ CHỮ TRUNG BÌNH RÕ NÉT, SỐ LƯỢNG 01, 02...) -->
        <div style="margin-bottom: 6px;">
            @foreach($payload['items'] ?? [] as $item)
                @php
                    $qty = (int) ($item['qty'] ?? $item['quantity'] ?? 1);
                    $qtyFormatted = sprintf('%02d', $qty);
                    $rawName = (string) ($item['name_vi'] ?? $item['name'] ?? 'Món');
                    if (str_contains($rawName, ' / ')) {
                        $parts = explode(' / ', $rawName, 2);
                        $rawName = trim($parts[0]);
                    }
                    if (isset($viOverrides[$rawName])) {
                        $rawName = $viOverrides[$rawName];
                    }
                    $cleanName = mb_convert_case($rawName, MB_CASE_TITLE, 'UTF-8');
                @endphp
                <div style="padding: 5px 0; border-bottom: 1.5px dashed #000;">
                    <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 6px;">
                        <span style="font-size: {{ $paperWidth === '58mm' ? '14px' : '16px' }}; font-weight: 900; line-height: 1.35; flex: 1; color: #000;">
                            {{ $cleanName }}
                        </span>
                        <span style="font-size: {{ $paperWidth === '58mm' ? '16px' : '18.5px' }}; font-weight: 900; color: #000; white-space: nowrap;">
                            - {{ $qtyFormatted }}
                        </span>
                    </div>
                    @if(!empty($item['note']))
                        <div style="margin-top: 3px; margin-left: 2px; font-size: 12px; font-weight: 800; border: 1.5px solid #000; color: #000; padding: 1px 6px; border-radius: 3px; display: inline-block;">
                            👉 Ghi chú: {{ $item['note'] }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if(!empty($payload['order_note']))
            <div style="margin-top: 6px; padding: 5px; border: 1.5px solid #000; font-size: 12.5px; font-weight: 900; color: #000;">
                ⚠️ Ghi chú chung: {{ $payload['order_note'] }}
            </div>
        @endif

        <div class="t-double-divider" style="margin: 8px 0 4px 0;"></div>
        <div class="t-center" style="font-size: 11.5px; font-weight: 900; color: #000;">
            *** CHẾ BIẾN NGAY • ĐẢM BẢO CHẤT LƯỢNG ***
        </div>
    @else
        <!-- CUSTOMER RECEIPT / PROFORMA BILL (CHỮ ĐẬM RÕ RÀNG, BỎ CÁC DÒNG THỪA, NỔI BẬT TỔNG CỘNG) -->
        @php
            $t = $txt ?? \App\Services\Bamboo\BambooPrintService::getReceiptI18nAll()['vi'];
            $tableLoc = \App\Services\Bamboo\BambooPrintService::localizeReceiptTableAndZone($table, $lang ?? 'vi');
            $dispTable = $payload['table_name'] ?? $tableLoc['table_display'];
            $dispZone = $payload['zone_name'] ?? $tableLoc['zone_display'];
            $calcSubtotal = isset($subtotalAmount)
                ? (float) $subtotalAmount
                : (float) ($session->subtotal ?: ($session->total_amount + $session->discount_amount));
        @endphp

        <div class="t-center" style="color: #000;">
            <div style="font-size: 17px; font-weight: 900; letter-spacing: 0.5px; color: #000;">BAMBOO RESTAURANT</div>
            <div style="font-size: 11.5px; font-weight: 800; color: #000;">{{ $t['address'] }}</div>
            <div class="t-divider"></div>
            <div class="t-title" style="font-size: {{ $paperWidth === '58mm' ? '16px' : '19px' }}; font-weight: 900; color: #000;">
                {{ $session->status === 'closed' ? $t['title_closed'] : $t['title_open'] }}
            </div>
            <div style="font-size: {{ $paperWidth === '58mm' ? '14.5px' : '16.5px' }}; font-weight: 900; color: #000; margin-top: 2px;">
                {{ mb_strtoupper($dispTable, 'UTF-8') }} @if(!empty($dispZone))({{ $dispZone }})@endif
            </div>
        </div>

        <div class="t-divider"></div>
        <div style="font-weight: 800; color: #000; font-size: {{ $paperWidth === '58mm' ? '11.5px' : '12.5px' }}; line-height: 1.4;">
            <div>{{ $t['bill_code'] }}: <strong style="font-weight: 900;">{{ $session->session_code }}</strong></div>
            <div>{{ $t['time_in'] }}: <strong style="font-weight: 900;">{{ $tableOpenedAtDisplay ?? ($session->opened_at ? \Carbon\Carbon::parse((string)$session->opened_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') : '---') }}</strong></div>
            <div>{{ $t['time_order'] ?? 'Giờ xác nhận order' }}: <strong style="font-weight: 900;">{{ $orderConfirmedAtDisplay ?? ($session->opened_at ? \Carbon\Carbon::parse((string)$session->opened_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y') : '---') }}</strong></div>
            <div>{{ $t['time_print'] }}: <strong style="font-weight: 900;">{{ now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</strong></div>
            @if(!empty($session->guest_count))
                <div>{{ $t['guests_label'] ?? 'Số khách' }}: <strong style="font-weight: 900;">{{ $session->guest_count }} {{ $t['guests_unit'] ?? 'người' }}</strong></div>
            @endif
        </div>
        <div class="t-double-divider"></div>

        <table class="t-items">
            <thead>
                <tr style="border-bottom: 2px solid #000; font-size: {{ $paperWidth === '58mm' ? '10.5px' : '11.5px' }}; text-transform: uppercase; color: #000;">
                    <th style="text-align:left; width: 44%; padding-bottom: 4px; font-weight: 900; color: #000;">{{ $t['col_item'] }}</th>
                    <th style="text-align:center; width: 11%; padding-bottom: 4px; font-weight: 900; color: #000;">{{ $t['col_qty'] }}</th>
                    <th style="text-align:right; width: 21%; padding-bottom: 4px; font-weight: 900; color: #000;">{{ $t['col_price'] ?? 'Đơn giá' }}</th>
                    <th style="text-align:right; width: 24%; padding-bottom: 4px; font-weight: 900; color: #000;">{{ $t['col_amount'] }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $it)
                    @php
                        $itemRawName = (string) ($it->display_name ?? $it->name ?? '');
                        if (($lang ?? 'vi') === 'vi' && str_contains($itemRawName, ' / ')) {
                            $parts = explode(' / ', $itemRawName, 2);
                            $itemRawName = trim($parts[0]);
                        }
                        $isCustomItem = !empty($it->is_custom) || (int) ($it->menu_id ?? 0) === 0;
                        $formattedItemName = $isCustomItem
                            ? $itemRawName
                            : (
                                ($itemRawName === mb_strtoupper($itemRawName, 'UTF-8') && preg_match('/[A-Z]/', $itemRawName))
                                    ? mb_convert_case($itemRawName, MB_CASE_TITLE, 'UTF-8')
                                    : $itemRawName
                            );
                    @endphp
                    <tr style="border-bottom: 1px dashed #000;">
                        <td style="padding: 5px 4px 5px 0; vertical-align: top; color: #000;">
                            <div style="font-weight: 800; font-size: {{ $paperWidth === '58mm' ? '12px' : '13.5px' }}; color: #000;">
                                {{ $formattedItemName }}
                            </div>
                        </td>
                        <td class="t-center" style="font-weight: 900; font-size: {{ $paperWidth === '58mm' ? '12px' : '13.5px' }}; color: #000; padding: 5px 1px; vertical-align: top; white-space: nowrap;">{{ $it->quantity }}</td>
                        <td class="t-right" style="font-weight: 800; font-size: {{ $paperWidth === '58mm' ? '11.5px' : '13px' }}; color: #000; padding: 5px 1px; vertical-align: top; white-space: nowrap;">{{ number_format((float)$it->price, 0, ',', '.') }}</td>
                        <td class="t-right" style="font-weight: 900; font-size: {{ $paperWidth === '58mm' ? '12px' : '13.5px' }}; color: #000; padding: 5px 0 5px 1px; vertical-align: top; white-space: nowrap;">{{ number_format((float)$it->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="t-divider"></div>
        <div style="display:flex; justify-content:space-between; font-weight: 800; font-size: {{ $paperWidth === '58mm' ? '12px' : '13.5px' }}; color: #000; margin-top: 2px;">
            <span>{{ $t['subtotal'] }}</span>
            <span style="white-space: nowrap;">{{ number_format($calcSubtotal, 0, ',', '.') }}&nbsp;₫</span>
        </div>

        @if((float)$session->discount_amount > 0)
            <div style="display:flex; justify-content:space-between; font-weight: 800; font-size: {{ $paperWidth === '58mm' ? '12.5px' : '14px' }}; color: #000; margin-top: 2px;">
                <span>{{ $t['discount'] }}</span>
                <span style="white-space: nowrap;">-{{ number_format((float)$session->discount_amount, 0, ',', '.') }}&nbsp;₫</span>
            </div>
        @endif

        <!-- TỔNG SỐ TIỀN KHÁCH PHẢI THANH TOÁN: ĐẬM MÀU, CỰC KỲ RÕ RÀNG NỔI BẬT -->
        <div style="display:flex; justify-content:space-between; align-items:center; gap: 6px; font-size: {{ $paperWidth === '58mm' ? '15.5px' : '18.5px' }}; font-weight: 900; color: #000; margin-top: 6px; padding: 7px 0; border-top: 2.5px solid #000; border-bottom: 2.5px solid #000;">
            <span>{{ $t['total'] }}</span>
            <span style="font-size: {{ $paperWidth === '58mm' ? '16.5px' : '19.5px' }}; font-weight: 900; color: #000; white-space: nowrap;">{{ number_format((float)$session->total_amount, 0, ',', '.') }}&nbsp;₫</span>
        </div>

        @if(isset($splitPart) && $splitPart > 0 && isset($splitPartAmount))
            <div style="background: #000; color: #fff; padding: 6px; margin: 8px 0 4px 0; text-align: center; border-radius: 4px;">
                <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;">{{ $t['split_part_label'] ?? 'PHIẾU CHIA ĐỀU — PHẦN' }} ({{ $splitPart }}/{{ $splitTotalParts }})</div>
                <div style="font-size: 18px; font-weight: 900; color: #FDE68A;">{{ number_format((float)$splitPartAmount, 0, ',', '.') }}&nbsp;₫</div>
            </div>
        @endif

        <div class="vietqr-print-box" style="border-top: none; margin-top: 6px; padding-top: 2px;">
            <div class="t-bold" style="font-size: 11.5px; font-weight: 900; color: #000; margin-bottom: 4px;">{{ $t['qr_prompt'] }}</div>
            <img src="{{ $vietQrUrl }}" alt="VietQR" onerror="this.onerror=null; this.src='https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=4&data={{ urlencode($vietQrEmv ?? '') }}';">
            <div class="t-bold" style="font-size: 11.5px; font-weight: 900; color: #000; margin-top: 4px;">{{ $bankShortName ?? 'ICB' }}: {{ $bankAccount ?? '106877259008' }}</div>
            <div style="font-size: 11px; font-weight: 800; color: #000;">{{ $t['account_holder'] }} {{ $bankHolder ?? 'TA NGOC THU' }}</div>
        </div>

        <div class="t-divider"></div>

        <!-- GOOGLE MAPS & TRIPADVISOR 5-STAR REVIEW BOOSTER -->
        <div class="t-center" style="margin: 6px 0; padding: 5px; border: 1.5px dashed #000; border-radius: 4px; color: #000;">
            <div style="font-size: 11px; font-weight: 900; color: #000; letter-spacing: 0.3px;">{{ $t['review_title'] ?? '⭐ ĐÁNH GIÁ 5 SAO GOOGLE MAPS & TRIPADVISOR' }}</div>
            <div style="font-size: 9.5px; font-weight: 700; margin: 3px 0; line-height: 1.3; color: #000;">
                {{ $t['review_body'] ?? 'Quý khách hài lòng với bữa ăn & dịch vụ hôm nay? Kính mời Quý khách quét mã QR để chia sẻ đánh giá 5 sao trên Google Maps & TripAdvisor!' }}
            </div>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&margin=0&data=https%3A%2F%2Fmaps.app.goo.gl%2FRZxp8UF62TWE6ovq9" alt="Review QR" style="width: 80px; height: 80px; margin: 3px auto; display: block;">
            <div style="font-size: 8.5px; font-weight: 800; color: #000; margin-top: 1px;">
                {{ $t['review_footer'] ?? '★ ★ ★ ★ ★ • Thank you for dining at Bamboo Restaurant!' }}
            </div>
        </div>

        @if(!empty($printerFooterNote))
            <div class="t-divider"></div>
            <div class="t-center" style="font-size: 11.5px; font-weight: 800; color: #000; font-style: italic;">
                {{ $printerFooterNote }}
            </div>
        @endif

        <div class="t-divider"></div>
        <div class="t-center" style="color: #000;">
            <div style="font-size: 13.5px; font-weight: 900; color: #000;">{{ $t['thank_you'] }}</div>
            <div style="font-size: 11.5px; font-weight: 800; color: #000; margin-top: 2px;">{{ $t['tagline'] }}</div>
        </div>
    @endif
</div>

<script>
    function doPrintNow() {
        try {
            window.focus();
            window.print();
        } catch(e) {
            console.error('Print trigger failed:', e);
        }
    }
    @if(request()->query('autoprint') === '1')
    if (document.readyState === 'complete') {
        setTimeout(doPrintNow, 300);
    } else {
        window.addEventListener('load', () => setTimeout(doPrintNow, 300));
    }
    @endif
</script>
</body>
</html>
