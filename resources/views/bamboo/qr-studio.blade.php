<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>In Mã QR Bàn (Có Mã Bảo Mật) — Bamboo Restaurant Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            background: #F4EFE6;
            color: #1A1614;
        }
        .qr-card-tent {
            background: #FFFDF9;
            border: 2.5px solid #D4A359;
            border-radius: 18px;
            padding: 18px 14px;
            text-align: center;
            position: relative;
            box-shadow: 0 6px 18px rgba(0,0,0,0.06);
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .qr-card-header {
            background: #1A1614;
            color: #D4A359;
            border-radius: 12px;
            padding: 8px 10px;
            margin-bottom: 10px;
        }
        .qr-zone-badge {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 99px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .zone-indoor { background: #2D5A27; color: #fff; }
        .zone-beach { background: #D4A359; color: #1A1614; }
        .qr-img-box {
            width: 168px;
            height: 168px;
            margin: 8px auto;
            padding: 8px;
            background: #fff;
            border: 1.5px dashed #D4A359;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .qr-img-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .qr-grid-col { width: 33.333% !important; float: left; padding: 6px !important; }
            .qr-card-tent { box-shadow: none !important; border: 2px solid #000 !important; }
        }
    </style>
</head>
<body>

<div class="bg-dark text-white py-3 border-bottom border-warning border-3 no-print">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo" style="height: 42px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
            <div>
                <h4 class="mb-0 fw-bold text-warning">TRÌNH QUẢN LÝ & IN MÃ QR BÀN ({{ count($tables ?? []) }} BÀN) — BAMBOO RESTAURANT</h4>
                <small class="text-white-50">Mỗi bàn có Token bảo mật riêng • Trong Nhà ({{ $tables->where('zone_code', 'indoor')->count() }} Bàn) & Bãi Cát ({{ $tables->where('zone_code', 'beach')->count() }} Bàn)</small>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/admin/bamboo-cms" class="btn btn-sm btn-outline-warning fw-semibold"><i class="fa-solid fa-sliders me-1"></i> Bamboo CMS</a>
            <a href="/pos" class="btn btn-sm btn-warning fw-bold"><i class="fa-solid fa-cash-register me-1"></i> Mở POS ({{ count($tables ?? []) }} Bàn)</a>
            <a href="/" target="_blank" class="btn btn-sm btn-outline-light"><i class="fa-solid fa-globe me-1"></i> Trang Chủ</a>
            <button type="button" class="btn btn-sm btn-danger fw-bold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> In Tất Cả Thẻ QR Đang Hiển Thị
            </button>
        </div>
    </div>
</div>

<div class="container py-4">
    <!-- Controls Toolbar -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">Tên miền đích của mã QR (Tự động đổi giữa Local & Domain thật)</label>
                    <div class="input-group input-group-sm">
                        <input type="text" id="qrBaseDomain" class="form-control" value="{{ rtrim(url('/'), '/') }}" onchange="refreshAllQrUrls()">
                        <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('qrBaseDomain').value='https://bamboorestaurant.vn'; refreshAllQrUrls();">
                            Đặt bamboorestaurant.vn
                        </button>
                    </div>
                </div>
                <div class="col-md-7">
                    <label class="form-label small fw-bold">Lọc theo Khu vực bàn</label>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-dark active" onclick="filterQrZone('all', this)">
                            Tất cả ({{ count($tables ?? []) }} Bàn)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="filterQrZone('indoor', this)">
                            🏠 Khu Trong Nhà ({{ $tables->where('zone_code', 'indoor')->count() }} Bàn)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning text-dark" onclick="filterQrZone('beach', this)">
                            🏖️ Khu Bãi Cát ({{ $tables->where('zone_code', 'beach')->count() }} Bàn)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 50 QR Cards Grid -->
    <div class="row g-3" id="qrCardsContainer">
        @foreach($tables as $t)
            @php
                $targetPath = '/t/' . $t->table_code . '?token=' . ($t->qr_token ?? '');
                $fullUrl = rtrim(url('/'), '/') . $targetPath;
                $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=6&data=' . urlencode($fullUrl);
            @endphp
            <div class="col-6 col-md-4 col-lg-3 qr-grid-col" data-zone="{{ $t->zone_code }}">
                <div class="qr-card-tent">
                    <div class="qr-card-header">
                        <div class="fw-bold" style="font-family: 'Playfair Display', serif; font-size: 1rem;">BAMBOO RESTAURANT</div>
                        <div style="font-size: 0.68rem; color: #eee;">DINH BA • ONG LANG • PHU QUOC</div>
                    </div>

                    <div class="mb-1">
                        <span class="qr-zone-badge {{ $t->zone_code === 'beach' ? 'zone-beach' : 'zone-indoor' }}">
                            {{ $t->zone_code === 'beach' ? '🏖️ Khu Bãi Cát' : '🏠 Khu Trong Nhà' }}
                        </span>
                    </div>

                    <h3 class="fw-bold mb-1" style="font-size: 1.55rem; color: #9E2A2B;">{{ $t->name }}</h3>

                    <div class="qr-img-box">
                        <img src="{{ $qrApiUrl }}"
                             alt="QR {{ $t->name }}"
                             class="qr-code-img"
                             data-path="{{ $targetPath }}"
                             loading="lazy">
                    </div>

                    <div class="fw-bold small text-dark">QUÉT MÃ ĐỂ XEM MENU & GỌI MÓN</div>
                    <div class="text-muted" style="font-size: 0.72rem;">SCAN QR TO ORDER DIRECTLY TO YOUR TABLE</div>

                    @if(!empty($wifiSsid) || !empty($wifiPassword))
                        <div class="mt-2 pt-2 border-top small" style="font-size: 0.72rem;">
                            <i class="fa-solid fa-wifi text-success me-1"></i>
                            {{ $wifiSsid ?: 'Wi-Fi' }}@if(!empty($wifiPassword)) · MK: <strong>{{ $wifiPassword }}</strong>@endif
                        </div>
                    @endif

                    <div class="mt-2 no-print d-flex flex-column gap-1">
                        <a href="{{ $targetPath }}" target="_blank" class="btn btn-sm btn-danger w-100 fw-semibold" style="font-size: 0.76rem;">
                            <i class="fa-solid fa-qrcode me-1"></i> Mô phỏng Quét QR {{ $t->name }}
                        </a>
                        <small class="text-muted" style="font-size: 0.65rem;">Token: <code>{{ $t->qr_token }}</code></small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
    function refreshAllQrUrls() {
        const base = (document.getElementById('qrBaseDomain').value || window.location.origin).replace(/\/+$/, '');
        document.querySelectorAll('.qr-code-img').forEach(img => {
            const path = img.getAttribute('data-path');
            const fullUrl = base + path;
            img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=6&data=' + encodeURIComponent(fullUrl);
        });
    }

    function filterQrZone(zone, btn) {
        btn.parentElement.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.qr-grid-col').forEach(col => {
            col.classList.toggle('d-none', zone !== 'all' && col.getAttribute('data-zone') !== zone);
        });
    }
</script>
</body>
</html>
