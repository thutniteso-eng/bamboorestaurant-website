<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>In Thẻ QR Bàn — Bamboo Restaurant Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <script src="/js/qrcode-generator.min.js"></script>
    <style>
        body { font-family: 'Be Vietnam Pro', system-ui, sans-serif; background: #F7F4EE; color: #1C2B2F; margin: 0; }
        .no-print-bar { background: #1C2B2F; color: #fff; padding: 12px 18px; }
        .qr-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; max-width: 820px; margin: 20px auto; padding: 0 14px 40px; }
        @media (max-width: 640px) { .qr-grid { grid-template-columns: 1fr; } }
        .qr-card-tent {
            background: #fff;
            border: 1px solid #DCD6CB;
            border-radius: 22px;
            padding: 24px 18px;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .qr-card-logo { height: 48px; width: auto; object-fit: contain; margin-bottom: 10px; }
        .qr-card-title { font-size: 28px; font-weight: 800; color: #1C2B2F; line-height: 1.15; margin: 0 0 14px; }
        .qr-box { width: 196px; height: 196px; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; }
        .qr-box svg, .qr-box img { width: 196px; height: 196px; display: block; }
        .qr-line-vi { font-size: 15px; font-weight: 700; color: #1C2B2F; margin-bottom: 4px; }
        .qr-line-en { font-size: 13px; color: #5B6B70; }
        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .qr-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 10mm !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .qr-card-tent {
                height: 130mm;
                border: 1.5px solid #DCD6CB !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .qr-card-tent:nth-child(4n) {
                page-break-after: always;
                break-after: page;
            }
        }
    </style>
</head>
<body>

@php
    $selectedIdsParam = trim((string) request()->query('tables', ''));
    $selectedIds = $selectedIdsParam !== ''
        ? array_values(array_filter(array_map('intval', explode(',', $selectedIdsParam))))
        : [];
    $selectedZone = trim((string) request()->query('zone', 'all'));
    $filteredTables = collect($tables ?? [])->filter(function ($t) use ($selectedIds, $selectedZone) {
        if (!empty($selectedIds) && !in_array((int) $t->id, $selectedIds, true)) {
            return false;
        }
        if ($selectedZone === 'indoor' || $selectedZone === 'beach') {
            return ($t->zone_code ?? '') === $selectedZone;
        }
        return true;
    })->values();
@endphp

<div class="no-print-bar no-print">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="/admin/bamboo/website-qr?tab=ban" class="btn btn-sm btn-outline-light">
                <i class="fa-solid fa-arrow-left me-1"></i> Website &amp; QR
            </a>
            <span class="fw-bold">In Thẻ QR Bàn ({{ count($filteredTables) }} bàn · 4 thẻ/trang A4)</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" id="qrBaseDomain" class="form-control form-control-sm" style="width: 240px;" value="{{ rtrim(url('/'), '/') }}" onchange="renderAllQrCodes()" aria-label="Tên miền đích">
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-light {{ $selectedZone === 'all' ? 'active' : '' }}" onclick="filterQrZone('all', this)">Tất cả</button>
                <button type="button" class="btn btn-outline-light {{ $selectedZone === 'indoor' ? 'active' : '' }}" onclick="filterQrZone('indoor', this)">Trong nhà</button>
                <button type="button" class="btn btn-outline-light {{ $selectedZone === 'beach' ? 'active' : '' }}" onclick="filterQrZone('beach', this)">Bãi cát</button>
            </div>
            <button type="button" class="btn btn-sm btn-success fw-bold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> In ngay
            </button>
        </div>
    </div>
</div>

<div class="qr-grid" id="qrCardsContainer">
    @foreach($filteredTables as $t)
        @php
            $targetPath = '/t/' . $t->table_code . '?token=' . ($t->qr_token ?? '');
        @endphp
        <div class="qr-card-tent" data-zone="{{ $t->zone_code }}" data-path="{{ $targetPath }}">
            <img src="/images/bamboo/bamboo-logo.png" alt="Bamboo Restaurant" class="qr-card-logo">
            <h2 class="qr-card-title">{{ $t->name }}</h2>
            <div class="qr-box" data-qr-box></div>
            <div class="qr-line-vi">Quét để xem menu và gọi món</div>
            <div class="qr-line-en">Scan for menu &amp; ordering</div>
        </div>
    @endforeach
</div>

<script>
    function makeQrSvg(text) {
        var qr = qrcode(0, 'M');
        qr.addData(text);
        qr.make();
        return qr.createSvgTag({ scalable: true, margin: 1 });
    }

    function renderAllQrCodes() {
        var base = (document.getElementById('qrBaseDomain').value || window.location.origin).replace(/\/+$/, '');
        document.querySelectorAll('.qr-card-tent').forEach(function (card) {
            var path = card.getAttribute('data-path') || '';
            var box = card.querySelector('[data-qr-box]');
            if (box && path) {
                box.innerHTML = makeQrSvg(base + path);
            }
        });
    }

    function filterQrZone(zone, btn) {
        btn.parentElement.querySelectorAll('.btn').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        document.querySelectorAll('.qr-card-tent').forEach(function (card) {
            var match = zone === 'all' || card.getAttribute('data-zone') === zone;
            card.classList.toggle('d-none', !match);
        });
    }

    document.addEventListener('DOMContentLoaded', renderAllQrCodes);
</script>
</body>
</html>
