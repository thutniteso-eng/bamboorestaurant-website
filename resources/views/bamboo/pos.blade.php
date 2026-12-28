<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#141824">
    <link rel="manifest" href="/manifest.json">
    <title>POS Quản Lý {{ count($allTables ?? []) }} Bàn (ITESO) — Bamboo Restaurant Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --pos-bg: #EEF2F6;
            --pos-header: #0F172A;
            --pos-primary: #0066CC;
            --pos-occupied: #D97706;
            --pos-attention: #DC2626;
            --pos-available: #FFFFFF;
            --pos-indoor: #15803D;
            --pos-beach: #B45309;
        }
        body {
            font-family: 'Be Vietnam Pro', -apple-system, sans-serif;
            background: var(--pos-bg);
            color: #1E293B;
            overflow-x: hidden;
        }
        .pos-topbar {
            background: var(--pos-header);
            color: #fff;
            padding: 0.55rem 1rem;
            border-bottom: 2px solid #D4A359;
            position: sticky;
            top: 0;
            z-index: 1030;
        }
        /* Table Cards (ITESO F&B Style) */
        .pos-table-card {
            border-radius: 12px;
            border: 2px solid #CBD5E1;
            background: var(--pos-available);
            padding: 10px 8px;
            cursor: pointer;
            transition: all 0.15s ease;
            position: relative;
            min-height: 92px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            user-select: none;
        }
        .pos-table-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.12);
        }
        .pos-table-card.selected {
            outline: 3px solid #0066CC;
            outline-offset: 1px;
        }
        .pos-table-card.status-occupied {
            background: #FFFBEB;
            border-color: #F59E0B;
        }
        /* AG-P037 Approved Sheet Tokens on Desktop /pos Modals */
        .ag-desk-sheet {
            background: #F7F4EE;
            padding: 20px;
            font-family: 'Be Vietnam Pro', system-ui, sans-serif;
            color: #1C2B2F;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .ag-desk-lang-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }
        .ag-desk-lang-btn {
            height: 44px;
            border-radius: 12px;
            border: 1px solid #DCD6CB;
            background: #FFFFFF;
            color: #1C2B2F;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .ag-desk-lang-btn.active {
            border-color: #0E7C86;
            background: #0E7C86;
            color: #FFFFFF;
        }
        .ag-desk-pay-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .ag-desk-pay-tall {
            height: 76px;
            border-radius: 14px;
            border: 1px solid #DCD6CB;
            background: #FFFFFF;
            color: #1C2B2F;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .ag-desk-pay-short {
            height: 64px;
            border-radius: 14px;
            border: 1px solid #DCD6CB;
            background: #FFFFFF;
            color: #1C2B2F;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .ag-desk-pay-tall.active,
        .ag-desk-pay-short.active {
            border: 2px solid #0E7C86;
            background: #E3F2F3;
            color: #095A61;
            font-weight: 700;
        }
        .ag-desk-cta {
            width: 100%;
            height: 52px;
            border-radius: 14px;
            border: none;
            font-size: 16px;
            font-weight: 700;
            background: #0E7C86;
            color: #FFFFFF;
            cursor: pointer;
        }
        .ag-desk-cta:disabled,
        .ag-desk-cta.is-disabled {
            background: #E6E1D8;
            color: #8C8579;
            cursor: not-allowed;
        }
        .ag-desk-cash-pill {
            height: 36px;
            padding: 0 12px;
            border-radius: 18px;
            border: 1px solid #DCD6CB;
            background: #FFFFFF;
            color: #1C2B2F;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }
        .ag-desk-cash-pill.active {
            border-color: #0E7C86;
            background: #E3F2F3;
            color: #095A61;
            font-weight: 600;
        }
        .pos-table-card.status-cleaning {
            background: #F1F5F9;
            border-color: #64748B;
            border-style: dashed;
        }
        .pos-table-card.status-attention {
            background: #FEF2F2;
            border-color: #EF4444;
            animation: pulseAlert 1.2s infinite;
        }
        .pos-table-card.wait-warning {
            background: #FFF7ED !important;
            border: 2.5px solid #EA580C !important;
            box-shadow: 0 0 0 2px rgba(234, 88, 12, 0.2);
        }
        .pos-table-card.wait-overdue {
            background: #FEF2F2 !important;
            border: 2.5px solid #DC2626 !important;
            animation: pulseOverdueAlarm 1s infinite !important;
        }
        @keyframes pulseOverdueAlarm {
            0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.75); background-color: #FEF2F2; }
            50% { box-shadow: 0 0 0 8px rgba(220, 38, 38, 0); background-color: #FEE2E2; }
        }
        .quick-mod-chip {
            font-size: 0.7rem;
            padding: 2px 7px;
            border-radius: 99px;
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            color: #334155;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.12s;
            user-select: none;
        }
        .quick-mod-chip:hover {
            border-color: #64748B;
            background: #E2E8F0;
        }
        .quick-mod-chip.active-kitchen {
            background: #DC2626;
            color: #FFFFFF;
            border-color: #B91C1C;
        }
        .quick-mod-chip.active-bar {
            background: #0284C7;
            color: #FFFFFF;
            border-color: #0369A1;
        }
        @keyframes pulseAlert {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.55); }
            50% { box-shadow: 0 0 0 7px rgba(239, 68, 68, 0); }
        }
        .pos-menu-tile.is-sold-out {
            opacity: 0.45;
            filter: grayscale(85%);
            background: #FEF2F2 !important;
            border-color: #F87171 !important;
            cursor: not-allowed;
        }
        .zone-dot {
            font-size: 0.65rem;
            padding: 1px 6px;
            border-radius: 99px;
            font-weight: 700;
        }
        .zone-dot.indoor { background: #DCFCE7; color: #166534; }
        .zone-dot.beach { background: #FEF3C7; color: #92400E; }

        /* Quick Menu Item Tile in POS */
        .pos-menu-tile {
            background: #fff;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 8px;
            cursor: pointer;
            transition: all 0.12s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .pos-menu-tile:hover {
            border-color: #0066CC;
            background: #F8FAFC;
        }
        .pos-menu-tile:active {
            transform: scale(0.97);
        }
        .pos-menu-tile img {
            width: 52px;
            height: 52px;
            border-radius: 8px;
            object-fit: contain;
            background: #fff;
            border: 1px solid #E2E8F0;
            padding: 2px;
            flex-shrink: 0;
        }
        .pos-right-panel {
            background: #fff;
            border-left: 1px solid #CBD5E1;
            min-height: calc(100vh - 58px);
        }
        @media (max-width: 991.98px) {
            .pos-right-panel {
                border-left: none;
                min-height: auto;
            }
        }
    </style>
</head>
<body>

<!-- URGENT REALTIME NOTIFICATION POPUP (CONTINUOUS REPEAT UNTIL STAFF ACKNOWLEDGES) -->
<div id="posUrgentAlertOverlay" class="d-none position-fixed top-0 start-0 w-100 p-3 shadow-lg" style="z-index: 999999; background: #dc2626; color: #fff; animation: pulse-attention 1s infinite;">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="fs-1" id="posUrgentIcon">📢</span>
            <div>
                <h5 class="fw-extrabold mb-0" id="posUrgentTitle">KHÁCH ĐANG GỌI PHỤC VỤ!</h5>
                <div class="small opacity-90" id="posUrgentDesc">Bàn 05 đang gọi nhân viên phục vụ</div>
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button class="btn btn-warning btn-lg fw-extrabold text-dark shadow px-4 py-2" id="posUrgentActionBtn" onclick="posAcknowledgeUrgentAlert()">
                <i class="fa-solid fa-check-double me-2"></i>👉 XÁC NHẬN VỚI KHÁCH HÀNG
            </button>
            <button class="btn btn-outline-light" onclick="posDismissUrgentAlert()" title="Tắt chuông">
                <i class="fa-solid fa-bell-slash"></i>
            </button>
        </div>
    </div>
</div>

<!-- POS Topbar -->
<header class="pos-topbar d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex align-items-center gap-2">
        <a href="/" class="text-decoration-none d-flex align-items-center gap-2">
            <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo" style="height: 34px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
            <div class="lh-1">
                <div class="fw-bold text-warning" style="font-size: 0.95rem;">BAMBOO POS</div>
                <small class="text-white-50" style="font-size: 0.68rem;">{{ count($allTables ?? []) }} BÀN • ÔNG LANG, PHÚ QUỐC</small>
            </div>
        </a>
        <span class="badge bg-success ms-2" id="posNetworkBadge"><i class="fa-solid fa-wifi me-1"></i>Online</span>
        <span class="badge bg-secondary ms-1" id="posStaffBadge"><i class="fa-solid fa-user-shield me-1"></i><span id="posStaffName">Đã Đăng Nhập</span></span>
        <span class="badge bg-warning text-dark d-none" id="posOfflineQueueBadge">0 đơn chờ đồng bộ</span>
    </div>

    <!-- Live KPI Strip -->
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="px-2 py-1 rounded bg-dark border border-secondary small">
            Đang ngồi: <strong class="text-warning" id="statOccupied">0</strong>/{{ count($allTables ?? []) }} bàn
        </div>
        <div class="px-2 py-1 rounded bg-dark border border-secondary small d-none" id="posOpenRevBox">
            Tạm tính trên bàn: <strong class="text-info" id="statOpenRev">0 ₫</strong>
        </div>
        <button type="button" class="btn btn-sm btn-outline-warning d-none js-revenue-only" data-bs-toggle="modal" data-bs-target="#revenueReportModal" title="Báo cáo doanh thu & Lịch sử hóa đơn">
            <i class="fa-solid fa-chart-pie me-1"></i> Doanh thu: <strong id="statClosedRev">0 ₫</strong>
        </button>
        <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#revenueReportModal" title="In lại hóa đơn thanh toán (7 thứ tiếng)">
            <i class="fa-solid fa-receipt me-1"></i> Hóa Đơn Hôm Nay
        </button>

        <button type="button" class="btn btn-sm btn-outline-info position-relative" data-bs-toggle="modal" data-bs-target="#reservationsListModal" id="btnPosReservations">
            <i class="fa-solid fa-calendar-check me-1"></i> Đặt bàn
            <span class="badge rounded-pill bg-danger ms-1" id="statPendingResCount">0</span>
        </button>

        <button type="button" class="btn btn-sm btn-outline-primary position-relative" data-bs-toggle="modal" data-bs-target="#posWaitlistModal" title="Quản lý khách chờ bàn (Waitlist)">
            <i class="fa-solid fa-users me-1"></i> Chờ Bàn
            <span class="badge rounded-pill bg-primary ms-1" id="statWaitlistCount">0</span>
        </button>

        <button type="button" class="btn btn-sm btn-outline-danger position-relative" data-bs-toggle="modal" data-bs-target="#posSoldOutModal" title="Cập nhật tình trạng Còn món / Báo hết món">
            <i class="fa-solid fa-bell-slash me-1"></i> Báo Hết Món
            <span class="badge rounded-pill bg-danger ms-1" id="statSoldOutCount">0</span>
        </button>

        <!-- Paper Size & Auto Print Relay Toggle -->
        <select id="posPaperWidth" class="form-select form-select-sm bg-dark text-white border-secondary d-none d-md-inline-block" style="width: auto;" onchange="localStorage.setItem('bamboo_paper_width', this.value)">
            <option value="80mm">Khổ in 80mm</option>
            <option value="58mm">Khổ in 58mm (Sunmi)</option>
        </select>

        <button type="button" class="btn btn-sm btn-outline-light d-none d-md-inline-block" id="btnAutoPrintRelay" onclick="toggleAutoPrintRelay()" title="Khi bật trên Laptop thu ngân, đơn khách đặt từ QR hoặc iPhone sẽ tự động bật lệnh in Bếp/Bar">
            <i class="fa-solid fa-print me-1"></i> Auto-In: <span id="autoPrintStatusText">TẮT</span>
        </button>

        <button type="button" class="btn btn-sm btn-outline-warning" onclick="testPosSpeaker()" title="Thử loa thông báo tiếng Việt & Rung">
            <i class="fa-solid fa-volume-high me-1"></i> 🔊 Thử Loa
        </button>

        <button type="button" class="btn btn-sm btn-danger fw-bold" onclick="lockPosScreen()" title="Khóa màn hình để bảo vệ dữ liệu POS">
            <i class="fa-solid fa-lock me-1"></i> Khóa POS
        </button>

        <a href="/pos-app" class="btn btn-sm btn-success fw-bold text-white d-none d-lg-inline-block" title="Mở ứng dụng POS tối ưu cho điện thoại Android & máy POS Sunmi">
            <i class="fa-solid fa-mobile-screen-button me-1"></i> App POS
        </a>
        <a href="/pos/kds" class="btn btn-sm btn-outline-danger fw-semibold d-none d-lg-inline-block">
            <i class="fa-solid fa-fire-burner me-1"></i> Bếp/Bar
        </a>
        <a href="/qr-tables" class="btn btn-sm btn-outline-info d-none d-xl-inline-block">
            <i class="fa-solid fa-qrcode me-1"></i> {{ count($allTables ?? []) }} QR
        </a>
        <a href="/admin/bamboo-cms" class="btn btn-sm btn-warning fw-bold text-dark d-none d-sm-inline-block">
            <i class="fa-solid fa-sliders me-1"></i> CMS
        </a>
    </div>
</header>

<!-- Mobile View Switcher (For iPhone / Android / Sunmi Handheld) -->
<div class="d-lg-none bg-white border-bottom p-2 sticky-top" style="top: 52px; z-index: 1020;">
    <div class="btn-group w-100" role="group">
        <button type="button" class="btn btn-primary fw-bold" id="mobTabTables" onclick="switchMobilePosTab('tables')">
            <i class="fa-solid fa-table-cells-large me-1"></i> 1. Sơ Đồ Bàn ({{ count($allTables ?? []) }})
        </button>
        <button type="button" class="btn btn-outline-primary fw-bold" id="mobTabOrder" onclick="switchMobilePosTab('order')">
            <i class="fa-solid fa-receipt me-1"></i> 2. Gọi Món (<span id="mobSelectedTableName">Chưa chọn</span>)
        </button>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <!-- LEFT COLUMN: TABLE MAP & SERVICE ALERTS -->
        <div class="col-lg-7 py-3" id="posLeftTablesCol">
            <!-- Pending Service Calls Alert Box -->
            <div id="serviceCallsContainer" class="mb-3 d-none"></div>

            <!-- KDS Kitchen Ready Alert Banner (Bếp & Bar Báo Món Xong) -->
            <div id="posKdsReadyContainer" class="mb-3 d-none"></div>

            <!-- CẢNH BÁO & BÁO ĐỘNG BÀN KHÁCH CHỜ LÂU QUÁ THỜI GIAN -->
            <div id="posWaitOverdueBanner" class="mb-3 d-none"></div>

            <!-- Zone Filter Bar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="btn-group btn-group-sm flex-wrap" role="group">
                    <button type="button" class="btn btn-dark active fw-semibold" onclick="setPosZoneFilter('all', this)">
                        Tất cả ({{ count($allTables ?? []) }})
                    </button>
                    <button type="button" class="btn btn-outline-success fw-semibold" onclick="setPosZoneFilter('indoor', this)">
                        🏠 Trong Nhà ({{ $allTables->where('zone_code', 'indoor')->count() }})
                    </button>
                    <button type="button" class="btn btn-outline-warning text-dark fw-semibold" onclick="setPosZoneFilter('beach', this)">
                        🏖️ Bãi Cát ({{ $allTables->where('zone_code', 'beach')->count() }})
                    </button>
                    <button type="button" class="btn btn-outline-danger fw-semibold" onclick="setPosZoneFilter('occupied', this)">
                        🔥 Đang có khách / QR mới
                    </button>
                    <button type="button" class="btn btn-outline-secondary fw-semibold" onclick="setPosZoneFilter('cleaning', this)">
                        🧹 Đang dọn (<span id="statCleaningCount">0</span>)
                    </button>
                </div>

                <div class="d-flex align-items-center gap-2 small flex-wrap">
                    <span><span class="badge bg-light text-dark border">Trống</span></span>
                    <span><span class="badge bg-warning text-dark">Đang ngồi</span></span>
                    <span><span class="badge bg-secondary">🧹 Đang dọn</span></span>
                    <span><span class="badge bg-danger">Mới gọi QR / Gọi TT</span></span>
                    <button type="button" class="btn btn-sm fw-bold text-nowrap ms-2" style="border: 1.5px solid #0E7C86; background: #EDF6F6; color: #0E7C86;" onclick="openPosQuickServicesModal()">+ Dịch vụ nhanh</button>
                </div>
            </div>

            <!-- 50 Tables Grid -->
            <div class="row g-2" id="posTablesGrid">
                @foreach($allTables as $t)
                    <div class="col-4 col-sm-3 col-md-2 pos-table-col" data-table-id="{{ $t->id }}" data-zone="{{ $t->zone_code }}">
                        <div class="pos-table-card" id="pos-table-card-{{ $t->id }}" onclick="selectPosTable({{ $t->id }})">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold" style="font-size: 0.92rem;">{{ $t->name }}</span>
                                <span class="zone-dot {{ $t->zone_code }}">
                                    {{ $t->zone_code === 'beach' ? 'Bãi Cát' : 'T.Nhà' }}
                                </span>
                            </div>
                            <div class="my-1 small text-muted" id="pos-table-meta-{{ $t->id }}">Trống</div>
                            <div class="fw-bold text-end" style="font-size: 0.85rem; color: #B45309;" id="pos-table-total-{{ $t->id }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- RIGHT COLUMN: ACTIVE TABLE ORDERING, TRANSFER & CHECKOUT -->
        <div class="col-lg-5 pos-right-panel py-3 d-none d-lg-block" id="posRightOrderCol">
            <!-- Selected Table Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="fw-bold mb-0 text-primary" id="activePosTableTitle">Chọn 1 bàn bên trái</h5>
                        <span class="badge bg-secondary" id="activePosTableZone">---</span>
                    </div>
                    <small class="text-muted" id="activePosSessionMeta">Chạm vào bàn bất kỳ (Bàn 01 – 50) để gọi món hoặc thanh toán</small>
                </div>
                <div class="d-flex flex-wrap gap-1" id="activeTableTools">
                    <button type="button" class="btn btn-sm btn-outline-info fw-bold" onclick="openSplitBillModal()" title="Tách hóa đơn theo món hoặc chia đều">
                        <i class="fa-solid fa-scissors me-1"></i>Tách Bill
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning fw-bold text-dark" onclick="openMergeTablesModal()" title="Ghép nhiều bàn lại với nhau">
                        <i class="fa-solid fa-link me-1"></i>Ghép Bàn
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="openTransferTableModal()" title="Chuyển bàn sang vị trí khác">
                        <i class="fa-solid fa-right-left me-1"></i>Chuyển Bàn
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="openCancelTableModal()" title="Hủy / Đóng bàn do nhập sai, lỗi, khách về">
                        <i class="fa-solid fa-ban me-1"></i>Hủy Bàn
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success" onclick="acknowledgeTableAttention()" title="Xác nhận đã phục vụ bàn này">
                        <i class="fa-solid fa-check"></i>
                    </button>
                </div>
            </div>

            <!-- Sub-tabs inside Right Panel: [1. Hóa đơn bàn hiện tại] | [2. + Thêm món nhanh (26 món)] -->
            <ul class="nav nav-pills nav-fill mb-3 bg-light p-1 rounded-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold py-1" id="tabBillBtn" data-bs-toggle="pill" data-bs-target="#paneTableBill" type="button">
                        🧾 Món Đã Gọi (<span id="billItemsCountBadge">0</span>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-1" id="tabQuickMenuBtn" data-bs-toggle="pill" data-bs-target="#paneQuickMenu" type="button">
                        🍽️ Chọn Món Cho Bàn (<span id="draftItemsCountBadge">0</span>)
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- PANE 1: CURRENT TABLE BILL & CHECKOUT -->
                <div class="tab-pane fade show active" id="paneTableBill" role="tabpanel">
                    <div id="posBillItemsContainer" class="border rounded-3 p-2 mb-3 bg-light" style="max-height: 340px; overflow-y: auto;">
                        <div class="text-center text-muted py-4">Bàn đang trống. Vui lòng chọn món tại tab <strong>"🍽️ Chọn Món Cho Bàn"</strong>.</div>
                    </div>

                    <!-- VIP Customer Loyalty & Happy Hour Strip -->
                    <div class="mb-2 p-2 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="fw-bold text-dark"><i class="fa-solid fa-crown text-warning me-1"></i>Khách Hàng VIP (SĐT):</small>
                            <span id="posVipBadge" class="badge bg-secondary d-none">VIP</span>
                        </div>
                        <div class="input-group input-group-sm">
                            <input type="text" id="posVipPhoneInput" class="form-control" placeholder="Nhập SĐT khách (VD: 0901234567)..." onkeydown="if(event.key==='Enter') searchPosCustomer()">
                            <button class="btn btn-warning text-dark fw-bold" type="button" onclick="searchPosCustomer()"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </div>
                        <div id="posVipInfoBox" class="small mt-1 d-none"></div>
                    </div>

                    <!-- Totals & Discount Box -->
                    <div class="border rounded-3 p-3 bg-white shadow-sm mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Tạm tính:</span>
                            <span class="fw-semibold" id="posBillSubtotal">0 ₫</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small mb-2">
                            <span class="text-muted">Giảm giá:</span>
                            <div class="d-flex align-items-center gap-1">
                                <span class="text-success fw-semibold" id="posBillDiscount">-0 ₫</span>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="promptPosDiscount()">Sửa</button>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center border-top pt-2">
                            <span class="fw-bold">KHÁCH CẦN TRẢ:</span>
                            <span class="fs-4 fw-bold text-danger" id="posBillTotal">0 ₫</span>
                        </div>
                    </div>

                    <!-- Receipt Language Selector -->
                    <div class="d-flex align-items-center justify-content-between mb-2 p-1 px-2 bg-light rounded border">
                        <span class="small fw-bold text-muted"><i class="fa-solid fa-globe text-primary me-1"></i>Ngôn ngữ hóa đơn:</span>
                        <select class="form-select form-select-sm w-auto fw-bold text-dark border-primary py-1" id="posReceiptLang" onchange="syncReceiptLang(this.value)">
                            <option value="vi">🇻🇳 Tiếng Việt</option>
                            <option value="en">🇬🇧 English</option>
                            <option value="ru">🇷🇺 Русский</option>
                            <option value="de">🇩🇪 Deutsch</option>
                            <option value="fr">🇫🇷 Français</option>
                            <option value="ja">🇯🇵 日本語</option>
                            <option value="ko">🇰🇷 한국어</option>
                            <option value="zh">🇨🇳 中文</option>
                        </select>
                    </div>

                    <!-- Action Buttons (Print Proforma & Checkout) -->
                    <div class="row g-2">
                        <div class="col-5">
                            <button type="button" class="btn btn-outline-dark w-100 fw-semibold py-2" onclick="printCurrentTableProforma()">
                                <i class="fa-solid fa-print me-1"></i> In Tạm Tính
                            </button>
                        </div>
                        <div class="col-7">
                            <button type="button" class="btn btn-success w-100 fw-bold py-2" onclick="openCheckoutModal()">
                                <i class="fa-solid fa-hand-holding-dollar me-1"></i> THANH TOÁN (F9)
                            </button>
                        </div>
                    </div>
                </div>

                <!-- PANE 2: QUICK MENU SELECTION FOR STAFF (LAPTOP / IPHONE / SUNMI) -->
                <div class="tab-pane fade" id="paneQuickMenu" role="tabpanel">
                    <!-- Category filter pills: Hiển thị đầy đủ toàn bộ các tab danh mục (flex-wrap) trên nhiều hàng để nhân viên dễ chọn nhanh -->
                    <div class="d-flex flex-wrap gap-1 pb-2 mb-2" id="posCategoryTabsContainer">
                        <button type="button" class="btn btn-sm btn-dark active py-1 px-2 fw-bold" onclick="filterPosMenu('all', this)">Tất cả ({{ count($menus) }})</button>
                        @foreach($categories as $c)
                            <button type="button" class="btn btn-sm btn-outline-dark py-1 px-2 fw-semibold" onclick="filterPosMenu('cat-{{ $c->category_id }}', this)">
                                {{ $c->name_vi ?: $c->name }}
                            </button>
                        @endforeach
                    </div>

                    <div class="d-flex gap-1 mb-2">
                        <div class="position-relative flex-grow-1">
                            <input type="text" id="posQuickSearchInput" class="form-control form-control-sm ps-4 pe-4 fw-semibold" placeholder="🔍 Gõ tắt / Tìm nhanh (VD: chn, ddua, ca hong, bia... nhấn Enter chọn ngay)" oninput="searchPosMenu(this.value)" onkeydown="if(event.key==='Enter'){ event.preventDefault(); selectFirstMatchedPosDish(); }">
                            <i class="fa-solid fa-magnifying-glass position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 11px;"></i>
                        </div>
                        <button type="button" class="btn btn-sm btn-danger fw-bold text-nowrap shadow-sm" onclick="openPosVoiceOrderModal()" title="Gọi món nhanh bằng giọng nói tiếng Việt AI">
                            <i class="fa-solid fa-microphone-lines me-1"></i>🎙️ Giọng Nói AI
                        </button>
                        <button type="button" class="btn btn-sm btn-warning text-dark fw-bold text-nowrap shadow-sm" onclick="openCustomDishModal()">
                            <i class="fa-solid fa-plus-circle me-1"></i> Món Ngoài
                        </button>
                        <button type="button" class="btn btn-sm fw-bold text-nowrap shadow-sm" style="border: 1.5px solid #0E7C86; background: #EDF6F6; color: #0E7C86;" onclick="openPosQuickServicesModal(true)">
                            + Dịch vụ nhanh
                        </button>
                    </div>

                    <!-- Menu Grid -->
                    <div class="row g-2 mb-3" style="max-height: calc(100vh - 430px); min-height: 220px; overflow-y: auto;" id="posQuickMenuGrid">
                        @foreach($menus as $m)
                            <div class="col-6 pos-menu-col" data-cat="cat-{{ $m->category_id }}" data-name="{{ strtolower(($m->menu_name_vi ?? '') . ' ' . $m->menu_name . ' ' . ($m->shorthand_aliases ?? '')) }}" data-shorthand="{{ strtolower($m->shorthand_aliases ?? '') }}" data-menu-id="{{ $m->menu_id }}" data-station="{{ $m->printer_station ?: 'kitchen' }}">
                                <div class="pos-menu-tile {{ !empty($m->is_sold_out) ? 'is-sold-out' : '' }}" id="posMenuTile-{{ $m->menu_id }}" onclick="addPosDraftItem({{ $m->menu_id }}, {{ json_encode($m->menu_name_vi ?: $m->menu_name) }}, {{ (float)$m->menu_price }})">
                                    <img src="{{ $m->image_url ?: '/images/bamboo/bamboo-logo.png' }}" alt="{{ $m->menu_name }}" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-bold small text-truncate">{{ $m->menu_name_vi ?: $m->menu_name }}</div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-danger fw-bold" style="font-size: 0.78rem;">{{ number_format((float)$m->menu_price, 0, ',', '.') }} ₫</span>
                                            @if(!empty($m->shorthand_aliases))
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.6rem;" title="Mã gõ tắt: {{ $m->shorthand_aliases }}">⌨️ {{ explode(',', $m->shorthand_aliases)[0] }}</span>
                                            @endif
                                            <span class="badge bg-danger sold-out-badge {{ empty($m->is_sold_out) ? 'd-none' : '' }}" style="font-size: 0.65rem;">HẾT MÓN</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Draft Items to Send to Kitchen/Bar -->
                    <div class="border rounded-3 p-2 bg-light mb-2">
                        <div class="small fw-bold text-uppercase text-muted mb-1">Món vừa chọn thêm cho bàn này:</div>
                        <div id="posDraftItemsList" class="small text-muted">Chạm vào món ở trên để thêm</div>
                        <input type="text" id="posDraftNote" class="form-control form-control-sm mt-2" placeholder="Ghi chú bếp/bar (VD: ít cay, không đá...)">
                    </div>

                    <!-- FOOD & DRINK PAIRING / SMART UPSELLING ON POS -->
                    <div id="posAiUpsellBar" class="p-2 mb-2 rounded-3" style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border: 1.5px dashed #D97706;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="fw-bold text-dark"><i class="fa-solid fa-wand-magic-sparkles text-warning me-1"></i><span id="posAiUpsellTitle">Có thể bạn quan tâm:</span></small>
                            <span class="badge bg-warning text-dark" style="font-size: 0.62rem;">GỢI Ý</span>
                        </div>
                        <div id="posAiUpsellChips" class="d-flex gap-1 overflow-x-auto pb-1" style="scrollbar-width: thin;"></div>
                    </div>

                    <!-- Target Printer Selector (Requirement 3) -->
                    <div class="p-2 mb-2 rounded bg-light border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="fw-bold text-dark"><i class="fa-solid fa-print text-success me-1"></i>Xuất phiếu tới máy in:</small>
                            <span class="badge bg-success" id="posDraftPrinterBadge">Tất cả (Tự động)</span>
                        </div>
                        <select class="form-select form-select-sm" id="posDraftTargetPrinter" onchange="updatePosDraftPrinterBadge(this.value)">
                            <option value="all">🖨️ Tất cả máy in (Tự động: Bếp & Quầy Bar)</option>
                            <option value="kitchen">🍳 Chỉ máy in Bếp Nóng</option>
                            <option value="bar">🍹 Chỉ máy in Quầy Bar</option>
                            @if(isset($printers) && count($printers) > 0)
                                @foreach($printers as $p)
                                    <option value="{{ $p->id }}">🖨️ {{ $p->name }} ({{ strtoupper($p->station) }} - {{ $p->paper_width }})</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <button type="button" class="btn btn-success w-100 fw-bold py-2 shadow-sm" id="btnPosPrintDraftOrder" onclick="submitPosDraftOrder(true)">
                        <i class="fa-solid fa-print me-1"></i> IN PHIẾU (GỬI BẾP &amp; BAR)
                    </button>
                    <button type="button" class="btn btn-outline-success w-100 fw-bold py-2 mt-2" id="btnPosNoPrintDraftOrder" onclick="submitPosDraftOrder(false)" style="border-radius: 10px; border-color: #198754; color: #198754; background: #FFFFFF;">
                        Ghi vào bàn, không in phiếu
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- PRINT BILL MODAL ON DESKTOP /pos (AG-P037 §C) -->
<div class="modal fade" id="posPrintBillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="ag-desk-sheet">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                    <div>
                        <div id="deskPrintBillMeta" style="font-size: 13px; color: #5B6B70;">Bàn -- · -- · 2 khách</div>
                        <h5 style="margin: 2px 0 0; font-size: 20px; font-weight: 700;">In bill</h5>
                    </div>
                    <div class="d-flex align-items-start gap-2">
                        <div style="text-align: right;">
                            <div style="font-size: 12px; color: #5B6B70;">Tổng thanh toán</div>
                            <div id="deskPrintBillTotal" style="font-size: 22px; font-weight: 700; color: #0E7C86;">0 ₫</div>
                        </div>
                        <button type="button" class="btn-close mt-1" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: baseline;">
                        <div style="font-size: 15px; font-weight: 600;">Ngôn ngữ bill</div>
                        <span id="deskPrintBillSource" style="font-size: 12px; color: #5B6B70;"></span>
                    </div>
                    <div class="ag-desk-lang-grid" id="deskPrintBillLangGrid">
                        <button type="button" class="ag-desk-lang-btn" data-lang="vi" onclick="selectDeskPrintBillLang('vi')">VI</button>
                        <button type="button" class="ag-desk-lang-btn" data-lang="en" onclick="selectDeskPrintBillLang('en')">EN</button>
                        <button type="button" class="ag-desk-lang-btn" data-lang="ru" onclick="selectDeskPrintBillLang('ru')">RU</button>
                        <button type="button" class="ag-desk-lang-btn" data-lang="de" onclick="selectDeskPrintBillLang('de')">DE</button>
                        <button type="button" class="ag-desk-lang-btn" data-lang="fr" onclick="selectDeskPrintBillLang('fr')">FR</button>
                        <button type="button" class="ag-desk-lang-btn" data-lang="ja" onclick="selectDeskPrintBillLang('ja')">JA</button>
                        <button type="button" class="ag-desk-lang-btn" data-lang="ko" onclick="selectDeskPrintBillLang('ko')">KO</button>
                        <button type="button" class="ag-desk-lang-btn" data-lang="zh" onclick="selectDeskPrintBillLang('zh')">ZH</button>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="font-size: 15px; font-weight: 600;">Khách trả bằng <span style="color: #B42318;">*</span></div>
                    <div class="ag-desk-pay-grid" id="deskPrintBillPayGrid">
                        <button type="button" class="ag-desk-pay-tall" data-method="cod" onclick="selectDeskPrintBillMethod('cod')">
                            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1B7F3B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2.5"></circle></svg>
                            <span>Tiền mặt</span>
                        </button>
                        <button type="button" class="ag-desk-pay-tall" data-method="card" onclick="selectDeskPrintBillMethod('card')">
                            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1C2B2F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20"></path></svg>
                            <span>Thẻ</span>
                        </button>
                        <button type="button" class="ag-desk-pay-tall" data-method="bank_qr" onclick="selectDeskPrintBillMethod('bank_qr')">
                            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0E7C86" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4"></path></svg>
                            <span>Chuyển khoản</span>
                        </button>
                    </div>
                    <div style="font-size: 12px; color: #8A4B00;">Chọn 1 cách trả để in bill. Chuyển khoản: bill in kèm mã VietQR đúng số tiền.</div>
                </div>

                <button type="button" class="ag-desk-cta is-disabled" id="btnConfirmDeskPrintBill" disabled onclick="confirmDeskPrintBill()">In bill</button>
                <div style="font-size: 12px; color: #5B6B70; text-align: center;">Nút sáng lên khi đã chọn cách trả · ngôn ngữ và cách trả được nhớ cho bàn này</div>
            </div>
        </div>
    </div>
</div>

<!-- CHECKOUT MODAL (AG-P037 §D: pre-select printed method OR none until selected) -->
<div class="modal fade" id="posCheckoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="ag-desk-sheet">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                    <div>
                        <div id="checkoutModalTableName" style="font-size: 13px; color: #5B6B70;">Bàn -- · chưa in tạm tính</div>
                        <h5 style="margin: 2px 0 0; font-size: 20px; font-weight: 700;">Thu tiền &amp; đóng bàn</h5>
                    </div>
                    <div class="d-flex align-items-start gap-2">
                        <div style="text-align: right;">
                            <div style="font-size: 12px; color: #5B6B70;">Phải thu</div>
                            <div id="checkoutModalTotal" style="font-size: 22px; font-weight: 700; color: #0E7C86;">0 ₫</div>
                        </div>
                        <button type="button" class="btn-close mt-1" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                </div>

                <div id="checkoutDepositDeductionBox" class="p-2 bg-warning bg-opacity-10 border border-warning rounded d-none" style="font-size: 12.5px;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark"><i class="fa-solid fa-shield-halved me-1 text-warning"></i> Đã cọc giữ bàn:</span>
                        <span class="fw-bold text-success" id="checkoutDepositDeductionAmount">-0 ₫</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: baseline;">
                        <span style="font-size: 15px; font-weight: 600;">Khách trả bằng</span>
                        <span id="deskCheckoutPaySubnote" style="font-size: 12px; color: #5B6B70;">chọn cách trả để đóng bàn</span>
                    </div>
                    <div class="ag-desk-pay-grid" id="deskCheckoutPayGrid">
                        <button type="button" class="ag-desk-pay-short" data-method="cod" onclick="selectDeskCheckoutMethod('cod')">
                            <span class="ag-desk-check d-none"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#095A61" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"></path></svg></span>
                            <span>Tiền mặt</span>
                        </button>
                        <button type="button" class="ag-desk-pay-short" data-method="card" onclick="selectDeskCheckoutMethod('card')">
                            <span class="ag-desk-check d-none"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#095A61" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"></path></svg></span>
                            <span>Thẻ</span>
                        </button>
                        <button type="button" class="ag-desk-pay-short" data-method="bank_qr" onclick="selectDeskCheckoutMethod('bank_qr')">
                            <span class="ag-desk-check d-none"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#095A61" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"></path></svg></span>
                            <span>Chuyển khoản</span>
                        </button>
                    </div>
                </div>

                <!-- Box 1: Cash -->
                <div id="cashCalcBox" class="d-none" style="background: #FFFFFF; border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 10px; border: 1px solid #DCD6CB;">
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 14px;">
                        <span>Khách đưa</span>
                        <input type="number" id="cashReceivedInput" class="form-control form-control-sm text-end fw-bold" style="max-width: 170px; font-size: 15px; border-color: #DCD6CB;" oninput="calcPosChangeDue()">
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;" id="deskCashQuickPills"></div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 15px; padding-top: 6px; border-top: 1px solid #EFECE5;">
                        <span>Trả lại khách</span>
                        <span id="cashChangeDueDisplay" style="color: #1B7F3B; font-weight: 700;">0 ₫</span>
                    </div>
                </div>

                <!-- Box 2: Bank QR -->
                <div id="vietQrBox" class="d-none" style="background: #FFFFFF; border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 8px; border: 1px solid #DCD6CB;">
                    <div style="font-size: 14px; font-weight: 600;">Đã thấy tiền vào tài khoản?</div>
                    <div style="font-size: 13px; color: #5B6B70; line-height: 1.45;">Nội dung chuyển khoản: <b id="deskCheckoutQrMemo" style="color: #1C2B2F;">BAMBOO --</b>. Kiểm tra app ngân hàng trước khi đóng bàn.</div>
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="color: #0E7C86; font-size: 12px; font-weight: 600;" onclick="document.getElementById('deskQrCollapse').classList.toggle('d-none')">Hiện mã VietQR</button>
                        <span id="checkoutVietQrHolder" style="font-size: 11px; color: #5B6B70;"></span>
                    </div>
                    <div id="deskQrCollapse" class="d-none text-center pt-1">
                        <img id="checkoutVietQrImg" src="" alt="VietQR" style="max-width: 190px;" class="img-fluid border rounded p-1 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold w-100" id="btnSimulateBankWebhook" onclick="simulatePosBankWebhook()">⚡ Giả lập Webhook VietQR (Test)</button>
                    </div>
                </div>

                <!-- Box 3: Card -->
                <div id="deskCardBox" class="d-none" style="background: #FFFFFF; border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 6px; border: 1px solid #DCD6CB;">
                    <div style="font-size: 14px; font-weight: 600;">Đã quẹt thẻ thành công trên máy POS?</div>
                    <div style="font-size: 13px; color: #5B6B70; line-height: 1.45;">Kiểm tra máy POS ngân hàng đã báo thành công trước khi đóng bàn.</div>
                </div>

                <!-- Compact Options Row: Split Bill + VAT E-Invoice + Receipt Language -->
                <div style="display: flex; flex-direction: column; gap: 8px; padding-top: 4px; border-top: 1px dashed #DCD6CB;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="chkPosEInvoice" onchange="togglePosEInvoiceFields()">
                            <label class="form-check-label small fw-semibold" for="chkPosEInvoice">🏢 Xuất HĐĐT VAT</label>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 12px;" onclick="bootstrap.Modal.getInstance(document.getElementById('posCheckoutModal'))?.hide(); openSplitBillModal();">✂️ Tách Bill</button>
                        </div>
                    </div>
                    <div id="posEInvoiceFields" class="d-none p-2 bg-white rounded border">
                        <div class="mb-2"><input type="text" id="posEinvoiceCompany" class="form-control form-control-sm" placeholder="Tên đơn vị / Công ty *"></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="text" id="posEinvoiceTaxId" class="form-control form-control-sm" placeholder="Mã số thuế (MST) *"></div>
                            <div class="col-6"><input type="email" id="posEinvoiceEmail" class="form-control form-control-sm" placeholder="Email nhận HĐĐT *"></div>
                        </div>
                        <input type="text" id="posEinvoiceAddress" class="form-control form-control-sm" placeholder="Địa chỉ công ty">
                    </div>
                </div>

                <button type="button" class="ag-desk-cta is-disabled" id="btnConfirmDesktopCheckout" disabled onclick="confirmPosCheckout(false)" style="height: 58px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1px; line-height: 1.2;">
                    <span>Đã thu tiền · Đóng bàn</span>
                    <span style="font-size: 12px; font-weight: 400; opacity: 0.9;">không in bill</span>
                </button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary flex-grow-1 fw-bold" id="btnConfirmDesktopCheckoutPrint" disabled onclick="confirmPosCheckout(true)" style="height: 48px; border-radius: 14px; border: 1.5px solid #0E7C86; color: #0E7C86; background: #FFFFFF;">Đóng bàn &amp; in bill</button>
                    <select class="form-select form-select-sm w-auto fw-bold" id="posCheckoutReceiptLang" onchange="syncReceiptLang(this.value)" style="height: 48px; min-width: 78px; border-radius: 14px; border: 1.5px solid #DCD6CB; font-size: 14px;">
                        <option value="vi">VI</option><option value="en">EN</option><option value="ru">RU</option><option value="de">DE</option>
                        <option value="fr">FR</option><option value="ja">JA</option><option value="ko">KO</option><option value="zh">ZH</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TRANSFER TABLE MODAL -->
<div class="modal fade" id="transferTableModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning">🔄 Chuyển Bàn Sang Vị Trí Khác</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Chọn bàn đích để chuyển khách và hóa đơn sang vị trí mới:
                </p>
                <select id="targetTransferTableSelect" class="form-select">
                    <optgroup label="🏠 Khu Trong Nhà (10 Bàn: 01 – 10)">
                        @foreach($allTables->where('zone_code', 'indoor') as $t)
                            <option value="{{ $t->id }}">{{ $t->name }} — Trong Nhà</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="🏖️ Khu Bãi Cát (20 Bàn: 11 – 30)">
                        @foreach($allTables->where('zone_code', 'beach') as $t)
                            <option value="{{ $t->id }}">{{ $t->name }} — Bãi Cát</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary fw-bold" onclick="submitTransferTable()">Xác Nhận Chuyển Bàn</button>
            </div>
        </div>
    </div>
</div>

<!-- CANCEL / CLOSE TABLE MODAL (Nhập sai, lỗi, khách hủy) -->
<div class="modal fade" id="posCancelTableModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg rounded-4 border-0">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-ban me-2"></i>Hủy / Đóng Bàn — <span id="cancelTableModalTitle">Bàn</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger border-0 rounded-3 small mb-3">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    <strong>Cảnh báo quan trọng:</strong> Thao tác này sẽ đóng phiên bàn, hủy toàn bộ món chưa thanh toán trên bàn này và chuyển bàn về trạng thái <strong>Trống</strong>.
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">Lý do hủy bàn <span class="text-danger">*</span></label>
                    <select class="form-select form-select-sm mb-2" id="cancelTableReasonPreset" onchange="toggleCustomCancelReason(this.value)">
                        <option value="Nhân viên bấm nhầm số bàn">Nhân viên chọn nhầm số bàn</option>
                        <option value="Khách đổi ý không ngồi / Khách về">Khách đổi ý không ngồi / Khách về</option>
                        <option value="Lỗi tạo trùng phiên bàn">Lỗi tạo trùng phiên bàn</option>
                        <option value="Khách tự ý chuyển bàn khác">Khách tự ý chuyển bàn khác</option>
                        <option value="other">Lý do khác (Nhập chi tiết bên dưới)...</option>
                    </select>
                    <textarea class="form-control form-control-sm" id="cancelTableCustomReason" rows="2" placeholder="Ghi chú chi tiết lý do hủy bàn..."></textarea>
                </div>
                
                <div class="p-3 bg-light rounded-3 border">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Số món sẽ hủy:</span>
                        <strong id="cancelTableItemsCount" class="text-dark">0 món</strong>
                    </div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Tổng tiền hủy:</span>
                        <strong id="cancelTableTotalAmount" class="text-danger">0 ₫</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Không, Quay lại</button>
                <button type="button" class="btn btn-danger fw-bold px-4" id="btnConfirmCancelTable" onclick="confirmCancelTable()">
                    <i class="fa-solid fa-ban me-1"></i> XÁC NHẬN HỦY BÀN
                </button>
            </div>
        </div>
    </div>
</div>

<!-- SMART MERGE TABLES MODAL -->
<div class="modal fade" id="mergeTablesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning"><i class="fa-solid fa-link me-2"></i>Ghép Bàn Thông Minh (Gộp Nhiều Bill)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info border-0 rounded-3 mb-3 small">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    <strong>Bàn chính nhận gộp:</strong> <span class="fw-bold text-dark fs-6" id="mergeTargetTableLabel">---</span>.
                    Tất cả các món và hóa đơn của các bàn được chọn dưới đây sẽ được gộp chung vào bàn chính này. Bàn phụ sau khi gộp sẽ trở về trạng thái trống.
                </div>

                <h6 class="fw-bold text-dark mb-2">Chọn các bàn đang có khách cần ghép vào bàn chính:</h6>
                <div class="table-responsive border rounded-3 mb-3" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 45px;" class="text-center">Chọn</th>
                                <th>Bàn</th>
                                <th>Khu Vực</th>
                                <th>Số Món</th>
                                <th class="text-end">Tạm Tính</th>
                            </tr>
                        </thead>
                        <tbody id="mergeSourceTablesList">
                            <!-- populated by JS -->
                        </tbody>
                    </table>
                </div>

                <div class="card bg-light border-0 p-3 rounded-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted">Số bàn sẽ ghép:</span>
                        <strong id="mergeSelectedCount" class="text-primary">0 bàn</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted">Tổng tiền các bàn phụ:</span>
                        <strong id="mergeSourcesTotal" class="text-dark">0 ₫</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="fw-bold text-dark fs-6">Dự kiến tổng bill sau khi ghép:</span>
                        <strong id="mergeEstGrandTotal" class="text-danger fs-5">0 ₫</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy Bỏ</button>
                <button type="button" class="btn btn-warning fw-bold text-dark px-4" onclick="submitMergeTables()">
                    <i class="fa-solid fa-link me-1"></i> XÁC NHẬN GHÉP BÀN
                </button>
            </div>
        </div>
    </div>
</div>

<!-- SMART SPLIT BILL MODAL -->
<div class="modal fade" id="splitBillModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning"><i class="fa-solid fa-scissors me-2"></i>Tách Hóa Đơn Thông Minh — <span id="splitModalTableTitle">Bàn</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Nav tabs for Split Mode -->
                <ul class="nav nav-tabs nav-fill mb-3" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-bold py-2" id="tabSplitItemsBtn" data-bs-toggle="tab" data-bs-target="#tabSplitItems" type="button">
                            <i class="fa-solid fa-utensils me-1 text-primary"></i> 1. Tách Theo Món Ăn (Split By Items)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-bold py-2" id="tabSplitEqualBtn" data-bs-toggle="tab" data-bs-target="#tabSplitEqual" type="button">
                            <i class="fa-solid fa-users me-1 text-success"></i> 2. Chia Đều Hóa Đơn (Equal Split)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB 1: SPLIT BY ITEMS -->
                    <div class="tab-pane fade show active" id="tabSplitItems">
                        <div class="row g-3">
                            <div class="col-lg-7">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list-check me-1 text-primary"></i> Danh sách món của bàn:</h6>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="selectAllSplitItems(true)">Chọn hết</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="selectAllSplitItems(false)">Bỏ chọn</button>
                                    </div>
                                </div>
                                <div class="table-responsive border rounded-3" style="max-height: 360px; overflow-y: auto;">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th>Món Ăn</th>
                                                <th class="text-center" style="width: 75px;">Hiện Có</th>
                                                <th class="text-end" style="width: 100px;">Đơn Giá</th>
                                                <th class="text-center" style="width: 150px;">Số Lượng Tách</th>
                                                <th class="text-end" style="width: 110px;">Thành Tiền</th>
                                            </tr>
                                        </thead>
                                        <tbody id="splitItemsTableBody">
                                            <!-- dynamic by JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="card border-0 bg-light p-3 rounded-4 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-location-arrow me-1 text-warning"></i> Phương thức tách món:</h6>
                                        <div class="mb-3">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="splitDestType" id="splitDestPayNow" value="pay_now" checked onchange="toggleSplitDestOptions()">
                                                <label class="form-check-label fw-bold text-success" for="splitDestPayNow">
                                                    ⚡ Thu tiền & In hóa đơn riêng ngay (Khách về sớm)
                                                </label>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="splitDestType" id="splitDestOtherTable" value="table" onchange="toggleSplitDestOptions()">
                                                <label class="form-check-label fw-bold text-dark" for="splitDestOtherTable">
                                                    🪑 Chuyển món sang bàn khác (Khách đổi bàn)
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="splitDestType" id="splitDestSubBill" value="sub_bill" onchange="toggleSplitDestOptions()">
                                                <label class="form-check-label fw-bold text-muted small" for="splitDestSubBill">
                                                    🧾 Tạo phiếu phụ tại bàn (thanh toán sau)
                                                </label>
                                            </div>
                                        </div>

                                        <div id="splitPayNowMethodWrap" class="mb-3 p-2 bg-white rounded-3 border">
                                            <label class="form-label small fw-bold mb-1"><i class="fa-solid fa-wallet text-success me-1"></i>Hình thức thanh toán cho phần tách:</label>
                                            <div class="d-flex gap-2">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="splitPayMethod" id="splitPayCash" value="cod" checked>
                                                    <label class="form-check-label small fw-semibold" for="splitPayCash">Tiền mặt</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="splitPayMethod" id="splitPayBank" value="bamboo_bank">
                                                    <label class="form-check-label small fw-semibold" for="splitPayBank">VietQR</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="splitPayMethod" id="splitPayCard" value="bamboo_card">
                                                    <label class="form-check-label small fw-semibold" for="splitPayCard">Thẻ POS</label>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="splitTargetTableWrap" class="mb-3" style="display: none;">
                                            <label class="form-label small fw-bold">Chọn bàn nhận món:</label>
                                            <select id="splitTargetTableSelect" class="form-select form-select-sm">
                                                <!-- populated by JS -->
                                            </select>
                                        </div>

                                        <div class="p-3 bg-white rounded-3 shadow-sm mb-3">
                                            <div class="d-flex justify-content-between text-muted small mb-1">
                                                <span>Bill gốc còn lại:</span>
                                                <strong id="splitRemainingSrcSubtotal" class="text-dark fs-6">0 ₫</strong>
                                            </div>
                                            <div class="d-flex justify-content-between text-muted small mb-2">
                                                <span>Phần món tách ra:</span>
                                                <strong id="splitNewBillSubtotal" class="text-success fs-6">0 ₫</strong>
                                            </div>
                                            <div class="d-flex justify-content-between border-top pt-2">
                                                <span class="fw-bold text-dark">Tổng cộng hai bill:</span>
                                                <strong id="splitTotalCheck" class="text-primary fs-6">0 ₫</strong>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" class="btn btn-success btn-lg fw-bold w-100 shadow-sm" id="splitSubmitBtn" onclick="submitSplitByItems()">
                                        <i class="fa-solid fa-receipt me-1"></i> XÁC NHẬN TÁCH & THANH TOÁN
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: EQUAL SPLIT -->
                    <div class="tab-pane fade" id="tabSplitEqual">
                        <div class="row g-3">
                            <div class="col-lg-5">
                                <div class="card border-0 bg-light p-3 rounded-4">
                                    <div class="text-center p-3 bg-white rounded-3 shadow-sm mb-3">
                                        <span class="text-muted small text-uppercase">Tổng tiền hóa đơn cần chia:</span>
                                        <div class="h2 fw-bold text-danger mb-0" id="splitEqualTotalDisplay">0 ₫</div>
                                    </div>

                                    <label class="form-label fw-bold text-dark mb-2">Số khách muốn chia đều:</label>
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <button type="button" class="btn btn-outline-primary fw-bold flex-grow-1" onclick="selectSplitCount(2)">2 Người</button>
                                        <button type="button" class="btn btn-outline-primary fw-bold flex-grow-1" onclick="selectSplitCount(3)">3 Người</button>
                                        <button type="button" class="btn btn-outline-primary fw-bold flex-grow-1" onclick="selectSplitCount(4)">4 Người</button>
                                        <button type="button" class="btn btn-outline-primary fw-bold flex-grow-1" onclick="selectSplitCount(5)">5 Người</button>
                                    </div>
                                    <div class="input-group input-group-sm mb-3">
                                        <span class="input-group-text bg-white">Hoặc số người khác:</span>
                                        <input type="number" id="splitCountCustomInput" class="form-control text-center fw-bold" min="2" max="20" value="2">
                                        <button type="button" class="btn btn-primary fw-bold px-3" onclick="selectSplitCount(parseInt(document.getElementById('splitCountCustomInput').value))">Áp dụng</button>
                                    </div>

                                    <div class="alert alert-warning border-0 small mb-0">
                                        <i class="fa-solid fa-qrcode text-warning me-1"></i>
                                        Hệ thống sẽ tự động tạo mã VietQR riêng và phiếu in tạm tính riêng cho từng người trong nhóm.
                                    </div>

                                    <button type="button" class="btn btn-sm btn-outline-danger w-100 mt-3" onclick="resetSplitBill()">
                                        <i class="fa-solid fa-rotate-left me-1"></i> Hủy Chia Bill (Trở Lại Bill Chung)
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-receipt me-1 text-success"></i> Danh sách các phần thanh toán (<span id="splitPartsCountBadge">0</span> phần):</h6>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" id="splitPerPersonBadge">--- / người</span>
                                </div>

                                <div class="d-flex flex-column gap-2" id="splitPartsListContainer" style="max-height: 420px; overflow-y: auto;">
                                    <!-- populated dynamically -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- DAILY REVENUE REPORT & PAID BILLS MODAL -->
<div class="modal fade" id="revenueReportModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="modal-title text-warning mb-0"><i class="fa-solid fa-file-invoice-dollar me-2"></i><span id="posBillsModalTitle">Hóa Đơn Hôm Nay</span></h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3 d-none js-revenue-only">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-success">DOANH THU THỰC TẾ (HÔM NAY)</span>
                                <span class="badge bg-success" id="repBillsCount">0 HĐ thật</span>
                            </div>
                            <div class="fs-3 fw-bold text-success mt-2" id="repTotalClosed">0 ₫</div>
                            <div class="small text-muted mt-1">Đã cộng vào két tiền chính thức của nhà hàng</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-warning bg-opacity-10 border border-warning h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-dark">DỮ LIỆU TEST / DEMO (HÔM NAY)</span>
                                <span class="badge bg-warning text-dark" id="repTestBillsCount">0 HĐ test</span>
                            </div>
                            <div class="fs-3 fw-bold text-secondary mt-2" id="repTestClosed">0 ₫</div>
                            <div class="small text-muted mt-1">Tách riêng, không tính vào doanh thu thực tế</div>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3 d-none js-revenue-only">
                    <div class="col-4">
                        <div class="p-2 border rounded-3 text-center bg-light">
                            <small class="text-muted d-block">💵 Tiền mặt</small>
                            <strong class="text-success" id="repCashRev">0 ₫</strong>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 border rounded-3 text-center bg-light">
                            <small class="text-muted d-block">🏦 VietQR</small>
                            <strong class="text-primary" id="repBankRev">0 ₫</strong>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 border rounded-3 text-center bg-light">
                            <small class="text-muted d-block">💳 Quẹt thẻ</small>
                            <strong class="text-dark" id="repCardRev">0 ₫</strong>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-clock-rotate-left me-1 text-warning"></i>Hóa Đơn Đã Thanh Toán Hôm Nay & In Lại</h6>
                    <a href="/admin/bamboo-cms?tab=revenue" target="_blank" class="btn btn-sm btn-outline-warning fw-bold text-dark d-none js-revenue-only">
                        <i class="fa-solid fa-sliders me-1"></i> Quản Lý & Sửa HĐ Trong CMS
                    </a>
                </div>

                <div class="table-responsive" style="max-height: 340px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Mã HĐ / Bàn</th>
                                <th>Thời Gian</th>
                                <th>Thanh Toán</th>
                                <th class="text-end d-none js-revenue-only">Số Tiền</th>
                                <th class="text-center d-none js-revenue-only">Loại</th>
                                <th class="text-end">In Lại (7 Ngôn Ngữ)</th>
                            </tr>
                        </thead>
                        <tbody id="posClosedBillsList">
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Chưa có hóa đơn nào thanh toán hôm nay.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- CUSTOMER CONTACT & AUTOMATED MESSAGING MODAL (ZALO / WHATSAPP / CALL) -->
<div class="modal fade" id="customerContactModal" tabindex="-1" aria-hidden="true" style="z-index: 1095;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-warning" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold text-warning mb-0">
                    <i class="fa-solid fa-comments me-2"></i> Gửi Tin Nhắn Tự Động & Liên Hệ Khách (Zalo / WhatsApp)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 bg-light">
                <!-- Customer Quick Strip -->
                <div class="d-flex flex-wrap justify-content-between align-items-center bg-white p-3 rounded-3 border mb-3 shadow-sm">
                    <div>
                        <div class="fs-5 fw-bold text-dark" id="contactCustomerName">Khách Hàng</div>
                        <div class="fs-6 fw-bold text-primary font-monospace" id="contactCustomerPhone">+84 989 259 626</div>
                        <small class="text-muted" id="contactCustomerBookingCode">Phiếu: #BB-00000</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="#" id="contactLinkPhone" class="btn btn-sm btn-dark fw-bold">
                            <i class="fa-solid fa-phone me-1"></i> Gọi Điện
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="copyCustomerPhone()">
                            <i class="fa-regular fa-copy me-1"></i> Copy SĐT
                        </button>
                    </div>
                </div>

                <!-- PRE-COMPOSED AUTOMATED MESSAGES (1-CLICK SEND) -->
                <h6 class="fw-bold text-dark mb-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-warning me-1"></i> Chọn Mẫu Tin Nhắn Soạn Sẵn (Tự động điền Tên, Cọc, Giờ & Định vị):
                </h6>

                <!-- Template 1: Deposit Received Confirmation -->
                <div class="card border-0 shadow-sm mb-2 rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> 1. Xác Nhận Đã Nhận Tiền Cọc Giữ Bàn</span>
                            <small class="text-muted">Gửi sau khi thu ngân xác nhận nhận cọc</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="tplPreviewDeposit">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-3" onclick="sendContactTemplate('deposit', 'sms')">
                                <i class="fa-solid fa-message me-1"></i> SMS
                            </button>
                            <button type="button" class="btn btn-sm text-white fw-bold px-3" style="background: #0068FF;" onclick="sendContactTemplate('deposit', 'zalo')">
                                <i class="fa-solid fa-comment-dots me-1"></i> Gửi Qua Zalo
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendContactTemplate('deposit', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Gửi Qua WhatsApp
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Template 2: Sunset Arrival Reminder -->
                <div class="card border-0 shadow-sm mb-2 rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-bell me-1"></i> 2. Nhắc Giờ Bàn Đón Hoàng Hôn</span>
                            <small class="text-muted">Gửi trước 30-60 phút đón khách</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="tplPreviewReminder">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-3" onclick="sendContactTemplate('reminder', 'sms')">
                                <i class="fa-solid fa-message me-1"></i> SMS
                            </button>
                            <button type="button" class="btn btn-sm text-white fw-bold px-3" style="background: #0068FF;" onclick="sendContactTemplate('reminder', 'zalo')">
                                <i class="fa-solid fa-comment-dots me-1"></i> Gửi Qua Zalo
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendContactTemplate('reminder', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Gửi Qua WhatsApp
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Template 3: Location & Google Maps Directions -->
                <div class="card border-0 shadow-sm mb-2 rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-primary"><i class="fa-solid fa-location-dot me-1"></i> 3. Chỉ Đường Google Maps (Dinh Bà Ông Lang)</span>
                            <small class="text-muted">Gửi vị trí khi khách hỏi đường</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="tplPreviewLocation">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm text-white fw-bold px-3" style="background: #0068FF;" onclick="sendContactTemplate('location', 'zalo')">
                                <i class="fa-solid fa-comment-dots me-1"></i> Gửi Qua Zalo
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendContactTemplate('location', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Gửi Qua WhatsApp
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Template 4: English Sunset Booking Confirmation -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-dark"><i class="fa-solid fa-globe me-1"></i> 4. English Sunset Beach Reservation Confirmation</span>
                            <small class="text-muted">For Foreign / International Tourists</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="tplPreviewEnglish">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendContactTemplate('english', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Send via WhatsApp
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- RESERVATIONS MANAGEMENT MODAL -->
<div class="modal fade" id="reservationsListModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-warning" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title text-warning fw-bold">
                    <i class="fa-solid fa-calendar-check me-2"></i> Khách Đặt Bàn Giữ Chỗ (<span id="resModalListCount">0</span>)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 bg-light">
                <div class="alert alert-info py-2 px-3 small mb-3 border-0">
                    <i class="fa-solid fa-circle-info text-primary me-1"></i> Chạm trực tiếp vào <strong>Số điện thoại</strong> khách hàng để chọn nhắn tin nhanh qua <strong>Zalo</strong> hoặc <strong>WhatsApp</strong>.
                </div>
                <div id="reservationsListBody" class="d-grid gap-2">
                    <div class="text-center py-4 text-muted">Đang tải danh sách đặt bàn...</div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- POS WAITLIST MANAGEMENT MODAL -->
<div class="modal fade" id="posWaitlistModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-primary" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title text-warning fw-bold">
                    <i class="fa-solid fa-users me-2"></i> Danh Sách Khách Đang Chờ Xếp Bàn (Waitlist)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 bg-light">
                <!-- Add New Waiting Guest Box -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-user-plus text-primary me-1"></i> Tiếp nhận khách chờ mới:</h6>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1">Tên khách hàng *</label>
                                <input type="text" id="wlGuestName" class="form-control form-control-sm" placeholder="VD: Anh Minh">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1">Số điện thoại</label>
                                <input type="text" id="wlGuestPhone" class="form-control form-control-sm" placeholder="090...">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">Số khách</label>
                                <input type="number" id="wlGuestCount" class="form-control form-control-sm" value="2" min="1">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">Khu vực</label>
                                <select id="wlPreferredZone" class="form-select form-select-sm">
                                    <option value="any">Tùy chọn</option>
                                    <option value="indoor">Trong nhà</option>
                                    <option value="beach">Bãi cát</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-sm btn-primary w-100 fw-bold" onclick="addPosWaitlistParty()">
                                    <i class="fa-solid fa-plus me-1"></i> Thêm Chờ
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Active Waitlist Table -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Khách hàng</th>
                                        <th>SĐT</th>
                                        <th>Số khách</th>
                                        <th>Khu vực</th>
                                        <th>Chờ từ</th>
                                        <th class="text-end pe-3">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="posWaitlistTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Hiện không có khách nào đang chờ bàn.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- POS SOLD OUT (86) MANAGEMENT MODAL -->
<div class="modal fade" id="posSoldOutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-danger" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title text-warning fw-bold">
                    <i class="fa-solid fa-bell-slash text-danger me-2"></i> Báo Hết Món / Mở Bán Lại Nhanh — Bếp & Bar
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 bg-light">
                <div class="alert alert-warning py-2 px-3 small mb-3 border-0">
                    <i class="fa-solid fa-circle-info text-primary me-1"></i> Khi bật <strong>Tạm Hết Món</strong>, món này sẽ ngay lập tức được hiển thị thông báo hết món trên Website & Mã QR tại bàn, ngăn khách gọi món và bếp không bị quá tải.
                </div>
                <div class="mb-3">
                    <input type="text" id="posSoldOutFilterInput" class="form-control form-control-sm" placeholder="🔍 Tìm kiếm món ăn để cập nhật tình trạng nhanh..." oninput="filterPosSoldOutModal(this.value)">
                </div>
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="ps-3">Món ăn / Đồ uống</th>
                                        <th>Danh mục</th>
                                        <th>Giá bán</th>
                                        <th>Trạng thái</th>
                                        <th class="text-end pe-3">Gạt công tắc</th>
                                    </tr>
                                </thead>
                                <tbody id="posSoldOutTableBody">
                                    <tr><td colspan="5" class="text-center py-4 text-muted">Đang tải danh sách món...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL HỦY MÓN ĐÃ GỬI BẾP/BAR -->
<div class="modal fade" id="posCancelItemModal" tabindex="-1" aria-hidden="true" style="z-index: 1090;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white py-2">
                <h5 class="modal-title fw-bold" style="font-size: 1.05rem;">
                    <i class="fa-solid fa-ban me-2"></i> Xác Nhận Hủy Món — Báo Bếp/Bar
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="cancelOrderMenuId">
                <input type="hidden" id="cancelDishMaxQty">

                <div class="alert alert-danger bg-danger-subtle border-danger text-danger py-2 px-3 small mb-3">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <strong>Lưu ý:</strong> Khi xác nhận hủy món, hệ thống sẽ <strong>tự động in Phiếu Báo Hủy (Gạch ngang món)</strong> tới máy in Bếp/Bar để dừng chế biến ngay lập tức và trừ tiền trên hóa đơn.
                </div>

                <div class="bg-light p-2 rounded-3 border mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="small text-muted">Món cần hủy:</span>
                            <div class="fw-bold fs-6 text-dark" id="cancelDishName">---</div>
                        </div>
                        <div class="text-end">
                            <span class="small text-muted">Đang có:</span>
                            <div class="fw-bold fs-6 text-danger" id="cancelDishQtyText">1x</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3" id="cancelQtyRow">
                    <label class="form-label small fw-bold">Số lượng muốn hủy:</label>
                    <input type="number" id="cancelDishQtyInput" class="form-control fw-bold fs-5 text-center text-danger" min="1" value="1">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Lý do hủy món *:</label>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 cancel-reason-chip" onclick="setCancelReason('Khách đổi ý / Đổi món khác')">Khách đổi ý</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 cancel-reason-chip" onclick="setCancelReason('Bếp/Bar làm quá lâu')">Bếp làm lâu</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 cancel-reason-chip" onclick="setCancelReason('Hết nguyên liệu đột xuất')">Hết nguyên liệu</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 cancel-reason-chip" onclick="setCancelReason('Nhân viên vào nhầm bàn')">Vào nhầm bàn</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 cancel-reason-chip" onclick="setCancelReason('Món bị lỗi / Khách trả lại')">Món lỗi / Trả lại</button>
                    </div>
                    <input type="text" id="cancelDishReasonInput" class="form-control form-control-sm" placeholder="Nhập lý do chi tiết..." value="Khách đổi ý / Đổi món khác">
                </div>
            </div>
            <div class="modal-footer py-2 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-danger fw-bold shadow-sm" id="btnConfirmCancelItem" onclick="submitCancelOrderItem()">
                    <i class="fa-solid fa-trash-can me-1"></i> Xác Nhận Hủy & Báo Bếp/Bar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL THÊM MÓN NGOÀI MENU / TÙY BIẾN -->
<div class="modal fade" id="posCustomItemModal" tabindex="-1" aria-hidden="true" style="z-index: 1090;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-warning" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-warning text-dark py-2">
                <h5 class="modal-title fw-bold" style="font-size: 1.05rem;">
                    <i class="fa-solid fa-plus-circle me-2"></i> Thêm Món Ngoài Menu / Tùy Biến
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="alert alert-warning py-2 px-3 small mb-3 border-0">
                    <i class="fa-solid fa-circle-info text-warning me-1"></i> Dùng cho các món chế biến riêng theo yêu cầu của khách (nấu cháo em bé, hải sản khách mang vào, phụ thu mở rượu vang, cocktail mix riêng...). Món sẽ tự động được thêm vào bill và in lệnh tới Bếp/Bar.
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Tên món / Đồ uống / Phụ phí theo yêu cầu *:</label>
                    <input type="text" id="customDishName" class="form-control" placeholder="VD: Nấu cháo thịt bằm cho bé, Massage chân, Thuê SUP..." oninput="autoDetectDeskCustomStation(this.value)" required>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Đơn giá thỏa thuận (VNĐ) *:</label>
                        <input type="number" id="customDishPrice" class="form-control fw-bold text-danger" placeholder="50000" min="0" step="5000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Số lượng:</label>
                        <input type="number" id="customDishQty" class="form-control fw-bold text-center" min="1" value="1">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Nơi chế biến / Trạm in *:</label>
                    <select id="customDishStation" class="form-select fw-semibold" onchange="deskCustomStationManual = true">
                        <option value="kitchen">🔥 Bếp Nóng (Kitchen)</option>
                        <option value="bar">🍹 Quầy Bar & Đồ Uống (Bar)</option>
                        <option value="none">🏖️ Dịch vụ / Phụ thu (Không in bếp/bar)</option>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Ghi chú dặn dò Bếp / Bar:</label>
                    <textarea id="customDishNote" class="form-control form-control-sm" rows="2" placeholder="VD: Không nêm hạt tiêu, nấu nhừ cho em bé, ít đá..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-warning fw-bold text-dark shadow-sm" onclick="submitCustomDish()">
                    <i class="fa-solid fa-paper-plane me-1"></i> Thêm Vào Bàn & Bắn Lệnh In
                </button>
            </div>
        </div>
    </div>
</div>

<!-- POS SECURITY PIN / PASSWORD LOCK OVERLAY -->
<div id="posSecurityLockOverlay" class="position-fixed top-0 start-0 w-100 h-100 d-none" style="z-index: 99999; background: rgba(10, 24, 16, 0.96); backdrop-filter: blur(8px);">
    <div class="d-flex flex-column justify-content-center align-items-center h-100 p-3">
        <div class="card border-warning shadow-lg text-white" style="width: 100%; max-width: 400px; background: #132A1C; border-radius: 20px;">
            <div class="card-body p-4 text-center">
                <img src="/images/bamboo/bamboo-logo.png" alt="Bamboo" class="mb-2" style="max-height: 48px; background: white; padding: 4px 10px; border-radius: 10px;">
                <h5 class="fw-bold text-warning mb-1">MỞ KHÓA MÁY POS</h5>
                <p class="small text-white-50 mb-3">Nhập mã PIN hoặc Mật khẩu nhân viên để mở máy</p>

                <!-- PIN Mode -->
                <div id="posLockPinMode">
                    <div class="d-flex justify-content-center gap-3 mb-3">
                        <div class="rounded-circle border border-warning" id="pinDot1" style="width: 18px; height: 18px; background: transparent;"></div>
                        <div class="rounded-circle border border-warning" id="pinDot2" style="width: 18px; height: 18px; background: transparent;"></div>
                        <div class="rounded-circle border border-warning" id="pinDot3" style="width: 18px; height: 18px; background: transparent;"></div>
                        <div class="rounded-circle border border-warning" id="pinDot4" style="width: 18px; height: 18px; background: transparent;"></div>
                    </div>

                    <div id="posLockAlert" class="alert alert-danger py-1 px-2 small d-none mb-2"></div>

                    <!-- Numpad -->
                    <div class="row g-2 mb-3">
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('1')">1</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('2')">2</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('3')">3</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('4')">4</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('5')">5</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('6')">6</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('7')">7</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('8')">8</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('9')">9</button></div>
                        <div class="col-4"><button type="button" class="btn btn-secondary w-100 fs-6 fw-bold py-2" onclick="posPinClear()">Xóa</button></div>
                        <div class="col-4"><button type="button" class="btn btn-outline-light w-100 fs-4 fw-bold py-2" onclick="posPinPress('0')">0</button></div>
                        <div class="col-4"><button type="button" class="btn btn-danger w-100 fs-6 fw-bold py-2" onclick="posPinBackspace()"><i class="fa-solid fa-delete-left"></i></button></div>
                    </div>

                    <div class="text-white-50 small my-3">
                        <i class="fa-solid fa-shield-halved me-1 text-warning"></i>Bảo mật nội bộ: Nhập mã PIN cá nhân 4 số để mở máy POS
                    </div>

                    <a href="javascript:void(0)" class="text-warning small text-decoration-none" onclick="togglePosLockMode(true)">
                        <i class="fa-solid fa-key me-1"></i> Đăng nhập bằng Mật khẩu Admin
                    </a>
                </div>

                <!-- Password Mode -->
                <div id="posLockPassMode" class="d-none text-start">
                    <div class="mb-2">
                        <label class="form-label small text-white-50">Tài khoản nhân viên</label>
                        <input type="text" id="posLockUsername" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Tên đăng nhập">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-white-50">Mật khẩu</label>
                        <input type="password" id="posLockPassword" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Mật khẩu">
                    </div>
                    <button type="button" class="btn btn-warning w-100 fw-bold mb-2" onclick="submitPosPasswordLogin()">Đăng Nhập POS</button>
                    <div class="text-center">
                        <a href="javascript:void(0)" class="text-white-50 small text-decoration-none" onclick="togglePosLockMode(false)">
                            <i class="fa-solid fa-arrow-left me-1"></i> Quay lại nhập mã PIN
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const POS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    function getPosCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || POS_CSRF || '';
    }

    function getPosStaffToken() {
        return localStorage.getItem('bamboo_pos_token') || localStorage.getItem('bamboo_staff_token') || '';
    }

    // Standardized API Helper for all POS actions
    async function callPosApi(payload) {
        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('token') || localStorage.getItem('bamboo_pos_token') || (typeof currentUser !== 'undefined' && currentUser ? currentUser.token : '') || '';
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': getPosCsrfToken()
        };
        if (token) {
            headers['X-Bamboo-Token'] = token;
            headers['Authorization'] = 'Bearer ' + token;
        }
        const endpoint = '/bamboo/api/pos/action';
        const res = await fetch(endpoint, {
            method: 'POST',
            headers: headers,
            body: JSON.stringify(payload)
        });
        return await res.json();
    }
    let posState = { tables: [], stats: {}, pending_calls: [], pending_print_jobs: [] };
    let selectedTableId = 1;
    let activeZoneFilter = 'all';
    let posDraftItems = [];
    let autoPrintRelay = localStorage.getItem('bamboo_auto_print_relay') !== '0';
    let printedJobIds = JSON.parse(sessionStorage.getItem('bamboo_printed_jobs') || '[]');
    let lastKnownAttentionCount = 0;
    let posKnownCallIds = new Set();
    let isPosInitialized = false;
    let lastKnownResCount = 0;

    // --- POS SECURITY PIN / PASSWORD LOCK LOGIC ---
    let enteredPin = '';
    let inactivityTimer = null;

    function resetInactivityTimer() {
        if (inactivityTimer) clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(() => {
            lockPosScreen();
        }, 15 * 60 * 1000); // Tự động khóa sau 15 phút không thao tác
    }
    ['mousemove', 'keydown', 'touchstart', 'click'].forEach(evt => {
        window.addEventListener(evt, resetInactivityTimer, { passive: true });
    });

    function checkPosLockState() {
        const isUnlocked = sessionStorage.getItem('bamboo_pos_pin_unlocked') === 'true';
        const overlay = document.getElementById('posSecurityLockOverlay');
        if (!isUnlocked) {
            overlay.classList.remove('d-none');
            posPinClear();
        } else {
            overlay.classList.add('d-none');
            const savedStaff = JSON.parse(sessionStorage.getItem('bamboo_pos_staff_info') || '{}');
            if (savedStaff.name) {
                document.getElementById('posStaffName').innerText = savedStaff.name + ' (' + (savedStaff.pos_role || 'Staff') + ')';
            }
        }
    }

    function lockPosScreen() {
        sessionStorage.removeItem('bamboo_pos_pin_unlocked');
        checkPosLockState();
    }

    function togglePosLockMode(isPassword) {
        document.getElementById('posLockPinMode').classList.toggle('d-none', isPassword);
        document.getElementById('posLockPassMode').classList.toggle('d-none', !isPassword);
        document.getElementById('posLockAlert').classList.add('d-none');
    }

    function updatePinDots() {
        for (let i = 1; i <= 4; i++) {
            const dot = document.getElementById('pinDot' + i);
            if (i <= enteredPin.length) {
                dot.style.background = '#F59E0B';
            } else {
                dot.style.background = 'transparent';
            }
        }
    }

    function posPinPress(digit) {
        if (enteredPin.length >= 4) return;
        enteredPin += digit;
        updatePinDots();
        if (enteredPin.length === 4) {
            submitPosPinLogin(enteredPin);
        }
    }

    function posPinClear() {
        enteredPin = '';
        updatePinDots();
        document.getElementById('posLockAlert').classList.add('d-none');
    }

    function posPinBackspace() {
        if (enteredPin.length > 0) {
            enteredPin = enteredPin.slice(0, -1);
            updatePinDots();
        }
    }

    function posQuickLoginPin(pin) {
        enteredPin = pin;
        updatePinDots();
        submitPosPinLogin(pin);
    }

    async function submitPosPinLogin(pin) {
        const alertBox = document.getElementById('posLockAlert');
        alertBox.classList.add('d-none');
        try {
            const res = await fetch('/bamboo/api/v1/mobile/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ mode: 'pin', pin_code: pin })
            });
            const data = await res.json();
            if (data.ok && data.token) {
                sessionStorage.setItem('bamboo_pos_pin_unlocked', 'true');
                sessionStorage.setItem('bamboo_pos_staff_info', JSON.stringify(data.staff || {}));
                localStorage.setItem('bamboo_pos_token', data.token);
                document.cookie = 'bamboo_pos_token=' + data.token + '; path=/; max-age=86400';
                checkPosLockState();
                fetchPosState();
            } else {
                alertBox.innerText = data.message || 'Mã PIN không đúng, vui lòng thử lại!';
                alertBox.classList.remove('d-none');
                setTimeout(posPinClear, 800);
            }
        } catch (e) {
            alertBox.innerText = 'Không kết nối được máy chủ!';
            alertBox.classList.remove('d-none');
            setTimeout(posPinClear, 800);
        }
    }

    async function submitPosPasswordLogin() {
        const u = document.getElementById('posLockUsername').value.trim();
        const p = document.getElementById('posLockPassword').value.trim();
        const alertBox = document.getElementById('posLockAlert');
        if (!u || !p) {
            alert('Vui lòng nhập tên đăng nhập và mật khẩu!');
            return;
        }
        try {
            const res = await fetch('/bamboo/api/v1/mobile/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ mode: 'password', username: u, password: p })
            });
            const data = await res.json();
            if (data.ok && data.token) {
                sessionStorage.setItem('bamboo_pos_pin_unlocked', 'true');
                sessionStorage.setItem('bamboo_pos_staff_info', JSON.stringify(data.staff || {}));
                localStorage.setItem('bamboo_pos_token', data.token);
                document.cookie = 'bamboo_pos_token=' + data.token + '; path=/; max-age=86400';
                checkPosLockState();
                fetchPosState();
            } else {
                alert(data.message || 'Sai thông tin tài khoản!');
            }
        } catch (e) {
            alert('Không kết nối được máy chủ!');
        }
    }

    // --- CUSTOMER CONTACT & AUTOMATED MESSAGING MODAL (ZALO / WHATSAPP / CALL) ---
    let currentCustomerPhoneRaw = '';
    let currentContactData = {
        name: 'Quý Khách',
        phone: '',
        code: 'BB-00000',
        guests: 2,
        date: 'Hôm nay',
        time: '17:30',
        zone: 'Khu Bãi Cát Ven Biển',
        depositAmount: 200000
    };

    function openCustomerContactModal(name, phone, resData = null) {
        currentCustomerPhoneRaw = (phone || '').trim();
        const r = resData || {};
        currentContactData = {
            name: name || r.customer_name || 'Quý Khách',
            phone: currentCustomerPhoneRaw,
            code: r.reservation_code || 'BB-RESERVE',
            guests: r.guest_count || 2,
            date: r.reservation_date || 'Hôm nay',
            time: r.reservation_time || '17:30',
            zone: r.preferred_zone_label || (r.preferred_zone === 'beach' ? 'Khu Bãi Cát Ven Biển' : 'Khu Trong Nhà'),
            depositAmount: parseFloat(r.deposit_amount || 200000)
        };

        document.getElementById('contactCustomerName').innerText = currentContactData.name;
        document.getElementById('contactCustomerPhone').innerText = currentCustomerPhoneRaw || '(Chưa có số)';
        document.getElementById('contactCustomerBookingCode').innerText = 'Phiếu: #' + currentContactData.code;

        document.getElementById('contactLinkPhone').href = 'tel:' + currentCustomerPhoneRaw;

        // Build pre-composed templates
        const tplDeposit = `Dạ Bamboo Restaurant (Bãi biển Ông Lang, Phú Quốc) kính chào Anh/Chị ${currentContactData.name}! Nhà hàng xin trân trọng xác nhận đã nhận khoản đặt cọc giữ bàn ${formatVnd(currentContactData.depositAmount)} cho bàn tiệc ${currentContactData.guests} khách vào lúc ${currentContactData.time} ngày ${currentContactData.date} (Mã bàn: #${currentContactData.code}). Khoản cọc này được cấn trừ 100% vào hóa đơn dùng bữa. 📍 Vị trí & Chỉ đường Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline hỗ trợ: 0989 259 626. Kính chúc Quý khách một buổi chiều hoàng hôn tuyệt đẹp!`;

        const tplReminder = `Dạ Bamboo Restaurant kính chào Anh/Chị ${currentContactData.name}! Bàn tiệc của Anh/Chị vào lúc ${currentContactData.time} hôm nay tại Bamboo Restaurant (Bãi biển Ông Lang) đã được chuẩn bị sẵn sàng. Kính mời Anh/Chị ghé sớm để ngắm trọn vẹn hoàng hôn biển đẹp nhất nhé ạ! 📍 Chỉ đường: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline: 0989 259 626.`;

        const tplLocation = `Dạ Bamboo Restaurant xin gửi Anh/Chị định vị và hướng dẫn đường đi: Nhà hàng tọa lạc ngay lối xuống bãi biển Dinh Bà, Ông Lang, Phú Quốc. Xe taxi, ô tô 4-16 chỗ vào tận nơi có bãi đỗ xe rộng rãi. 📍 Link Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline hỗ trợ: 0989 259 626.`;

        const tplEnglish = `Dear ${currentContactData.name}, Bamboo Restaurant (Ong Lang Beach, Phu Quoc) warmly confirms your table reservation #${currentContactData.code} for ${currentContactData.guests} guests on ${currentContactData.date} at ${currentContactData.time}. Your reservation deposit of ${formatVnd(currentContactData.depositAmount)} has been received and will be 100% deducted from your dining bill. 📍 Location & Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline/WhatsApp: +84 989 259 626. We look forward to welcoming you!`;

        document.getElementById('tplPreviewDeposit').innerText = tplDeposit;
        document.getElementById('tplPreviewReminder').innerText = tplReminder;
        document.getElementById('tplPreviewLocation').innerText = tplLocation;
        document.getElementById('tplPreviewEnglish').innerText = tplEnglish;

        new bootstrap.Modal(document.getElementById('customerContactModal')).show();
    }

    function sendContactTemplate(type, channel) {
        let msg = '';
        if (type === 'deposit') msg = document.getElementById('tplPreviewDeposit')?.innerText;
        else if (type === 'reminder') msg = document.getElementById('tplPreviewReminder')?.innerText;
        else if (type === 'location') msg = document.getElementById('tplPreviewLocation')?.innerText;
        else if (type === 'english') msg = document.getElementById('tplPreviewEnglish')?.innerText;

        if (!msg) return;

        const digitsOnly = currentCustomerPhoneRaw.replace(/[^0-9]/g, '');
        let intlPhone = digitsOnly;
        if (intlPhone.startsWith('0')) intlPhone = '84' + intlPhone.substring(1);

        let zaloPhone = digitsOnly;
        if (zaloPhone.startsWith('84') && zaloPhone.length >= 11) zaloPhone = '0' + zaloPhone.substring(2);

        if (channel === 'whatsapp') {
            const url = `https://wa.me/${intlPhone}?text=${encodeURIComponent(msg)}`;
            window.open(url, '_blank');
        } else if (channel === 'zalo') {
            navigator.clipboard?.writeText(msg).then(() => {
                showToast('📋 Đã sao chép tin nhắn! Đang mở Zalo của khách... Hãy nhấn Dán (Ctrl+V) để gửi.', 4000);
            });
            const url = `https://zalo.me/${zaloPhone}`;
            window.open(url, '_blank');
        } else if (channel === 'sms') {
            const url = `sms:${digitsOnly}?body=${encodeURIComponent(msg)}`;
            window.open(url, '_blank');
        }
    }

    function copyCustomerPhone() {
        if (!currentCustomerPhoneRaw) return;
        navigator.clipboard?.writeText(currentCustomerPhoneRaw).then(() => {
            showToast('📞 Đã sao chép số điện thoại: ' + currentCustomerPhoneRaw);
        });
    }

    // --- RENDER PENDING RESERVATIONS IN MODAL ---
            // Lightweight Global Toast Notification
        function showToast(msg, duration = 3000) {
            if (!msg) return;
            let container = document.getElementById('bambooToastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'bambooToastContainer';
                container.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:99999;display:flex;flex-direction:column;gap:8px;pointer-events:none;max-width:90vw;width:360px;';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.className = 'shadow-lg text-white px-3 py-2 rounded-3 fw-semibold small d-flex align-items-center justify-content-between gap-2';
            toast.style.cssText = 'background:rgba(19,42,28,0.95);border:1px solid #D4A359;box-shadow:0 8px 24px rgba(0,0,0,0.3);pointer-events:auto;';
            toast.innerHTML = `<span>${msg}</span><button type="button" class="btn-close btn-close-white btn-sm" onclick="this.parentElement.remove()" style="font-size:10px;"></button>`;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transition = 'opacity 0.4s ease';
                setTimeout(() => toast.remove(), 400);
            }, duration);
        }

    function openContactForReservation(resId) {
        const list = posState.pending_reservations || [];
        const r = list.find(x => x.id === resId) || {};
        openCustomerContactModal(r.customer_name, r.customer_phone, r);
    }

    function renderPendingReservations(resList) {
        const unassignedCount = resList ? resList.filter(r => r.is_pending_unassigned || (r.status === 'pending' && !r.assigned_table_id && !r.is_past)).length : 0;
        const totalCount = resList ? resList.length : 0;
        const badgeEl = document.getElementById('statPendingResCount');
        if (badgeEl) {
            badgeEl.innerText = unassignedCount;
            badgeEl.className = unassignedCount > 0 ? 'badge rounded-pill bg-danger ms-1' : 'badge rounded-pill bg-secondary ms-1';
        }
        const modalCountEl = document.getElementById('resModalListCount');
        if (modalCountEl) modalCountEl.innerText = unassignedCount;

        const body = document.getElementById('reservationsListBody');
        if (!resList || resList.length === 0) {
            body.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-regular fa-calendar-check fa-2x mb-2 d-block text-secondary"></i>Hiện không có khách đặt bàn nào đang chờ.</div>';
            return;
        }

        body.innerHTML = resList.map(r => {
            const cleanPhone = (r.customer_phone || '').replace(/'/g, "\\'");
            const cleanName = (r.customer_name || '').replace(/'/g, "\\'");
            let depositBadge = '';
            let depositAction = '';
            if (parseInt(r.deposit_required) === 1) {
                const depAdults = parseInt(r.adults || r.guest_count || 1);
                const depUnit = parseFloat(r.deposit_unit_amount || 0);
                const depDetail = depUnit > 0 ? ` (${depAdults} NL × ${formatVnd(depUnit)})` : '';
                const eventTag = r.deposit_reason ? `<span class="badge bg-info text-dark ms-1">🎉 ${r.deposit_reason}</span>` : '';
                if (r.deposit_status === 'paid' || r.deposit_status === 'confirmed') {
                    depositBadge = `<span class="badge bg-success ms-1"><i class="fa-solid fa-check me-1"></i>Đã cọc: ${formatVnd(r.deposit_amount)}${depDetail}</span>${eventTag}`;
                } else {
                    depositBadge = `<span class="badge bg-warning text-dark ms-1"><i class="fa-solid fa-clock me-1"></i>Chờ cọc: ${formatVnd(r.deposit_amount)}${depDetail}</span>${eventTag}`;
                    depositAction = `<button type="button" class="btn btn-sm btn-outline-success fw-bold" onclick="confirmResDepositFromPos(${r.id}, '${cleanName}')"><i class="fa-solid fa-money-bill-check me-1"></i>Xác Nhận Nhận Cọc</button>`;
                }
            }
            return `
                <div class="card border-0 shadow-sm mb-2" style="border-left: 4px solid var(--bamboo-gold) !important;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div>
                                <span class="badge bg-danger">#${r.reservation_code}</span>
                                ${depositBadge}
                            </div>
                            <span class="small text-muted"><i class="fa-regular fa-clock me-1"></i>${r.reservation_time} ngày ${r.reservation_date}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong class="fs-6 text-dark">${r.customer_name}</strong>
                                <span class="badge bg-secondary ms-1">${r.guest_count} khách</span>
                                <span class="badge bg-success ms-1">${r.preferred_zone_label || (r.preferred_zone === 'beach' ? 'Bãi Cát (11-30)' : 'Trong Nhà (01-10)')}</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="openContactForReservation(${r.id})" title="Click để chọn nhắn Zalo hoặc WhatsApp">
                                <i class="fa-solid fa-phone me-1"></i> ${r.customer_phone}
                            </button>
                        </div>
                        ${r.notes ? `<div class="small text-secondary fst-italic mb-1"><i class="fa-regular fa-comment-dots me-1"></i>"${r.notes}"</div>` : ''}
                        <div class="d-flex flex-wrap justify-content-end gap-1 mt-2 pt-2 border-top">
                            ${depositAction}
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteReservationFromPos(${r.id}, '${cleanName}', '${r.reservation_code}')" title="Xóa phiếu đặt bàn">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                            <a href="${r.sms_url || ('sms:' + (r.customer_phone || '').replace(/[^0-9]/g, ''))}" class="btn btn-sm btn-outline-dark fw-bold px-2" title="Gửi tin nhắn SMS trực tiếp">
                                <i class="fa-solid fa-message me-1"></i> SMS
                            </a>
                            <a href="${r.zalo_url || ('https://zalo.me/' + (r.customer_phone || '').replace(/[^0-9]/g, ''))}" target="_blank" class="btn btn-sm text-white fw-bold px-2" style="background:#0068FF;" title="Nhắn qua Zalo">
                                <i class="fa-solid fa-comment-dots me-1"></i> Zalo
                            </a>
                            <a href="${r.whatsapp_url || ('https://wa.me/' + (r.customer_phone || '').replace(/[^0-9]/g, ''))}" target="_blank" class="btn btn-sm btn-success fw-bold px-2" title="Nhắn qua WhatsApp">
                                <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="openContactForReservation(${r.id})">
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Mẫu Tin
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function confirmResDepositFromPos(resId, name) {
        if (!confirm(`Xác nhận khách "${name}" đã chuyển khoản đặt cọc giữ bàn hoàng hôn thành công?`)) return;
        try {
            const data = await callPosApi({
                action: 'confirm_reservation_deposit',
                reservation_id: resId
            });
            if (data.ok) {
                showToast('✅ ' + data.message);
                fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi xác nhận tiền cọc');
            }
        } catch (e) {
            alert('Lỗi kết nối khi xác nhận cọc');
        }
    }

    async function deleteReservationFromPos(resId, name, code) {
        if (!confirm(`Bạn có chắc chắn muốn xóa vĩnh viễn phiếu đặt bàn #${code} của khách "${name}" không?`)) return;
        try {
            const data = await callPosApi({
                action: 'delete_reservation',
                reservation_id: resId
            });
            if (data.ok) {
                showToast('🗑️ ' + data.message);
                fetchPosState(true);
            } else {
                alert(data.message || 'Không thể xóa phiếu đặt bàn');
            }
        } catch (e) {
            alert('Lỗi kết nối khi xóa phiếu đặt bàn: ' + e.message);
        }
    }

    function formatVnd(n) {
        return new Intl.NumberFormat('vi-VN').format(Math.round(n || 0)) + ' ₫';
    }

    // Helper to format table name into natural spoken Vietnamese: "Bàn số 1", "Bàn số 15"
    function formatVoiceTableName(rawName) {
        if (!rawName) return 'Bàn số 1';
        const m = String(rawName).match(/\d+/);
        if (m) {
            const num = parseInt(m[0], 10);
            return 'Bàn số ' + num;
        }
        return String(rawName).trim();
    }

    // --- STUDIO VIETNAMESE TTS & LOUDSPEAKER AUDIO ENGINE (DESKTOP / LAPTOP / TABLET) ---
    let posUrgentInterval = null;
    let posPendingAlertAction = null;
    let posAudioUnlocked = false;
    let posViVoice = null;
    let posTtsAudio = null;

    function getPosTtsAudio() {
        if (!posTtsAudio) {
            posTtsAudio = new Audio();
            posTtsAudio.preload = 'auto';
        }
        return posTtsAudio;
    }

    function findPosViVoice() {
        if (!('speechSynthesis' in window)) return null;
        const voices = window.speechSynthesis.getVoices();
        const preferred = ['Google tiếng Việt', 'Vietnamese', 'vi-VN', 'vi_VN', 'Linh', 'An'];
        for (const pref of preferred) {
            const found = voices.find(v => (v.name && v.name.includes(pref)) || (v.lang && v.lang.replace('_', '-').toLowerCase() === pref.toLowerCase()));
            if (found) return found;
        }
        return voices.find(v => v.lang && (v.lang.startsWith('vi') || v.lang === 'vi-VN')) || null;
    }

    if ('speechSynthesis' in window) {
        window.speechSynthesis.onvoiceschanged = () => {
            posViVoice = findPosViVoice();
        };
        posViVoice = findPosViVoice();
    }

    function unlockPosAudio() {
        if (posAudioUnlocked) return;
        posAudioUnlocked = true;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            if (ctx.state === 'suspended') ctx.resume();
        } catch (e) {}

        try {
            const a = getPosTtsAudio();
            a.src = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA';
            const p = a.play();
            if (p !== undefined) p.then(() => a.pause()).catch(() => {});
        } catch (e) {}

        if ('speechSynthesis' in window) {
            posViVoice = findPosViVoice();
        }
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
    }
    window.addEventListener('click', unlockPosAudio, { once: true });
    window.addEventListener('touchstart', unlockPosAudio, { once: true });

    function sendPosNativeNotification(title, body) {
        try {
            if ('Notification' in window && Notification.permission === 'granted') {
                const n = new Notification(title, {
                    body: body,
                    icon: '/images/bamboo/bamboo-logo.png',
                    vibrate: [600, 250, 600, 250, 800],
                    tag: 'bamboo-urgent-alert',
                    requireInteraction: true,
                    renotify: true
                });
                n.onclick = function() {
                    window.focus();
                    posAcknowledgeUrgentAlert();
                    n.close();
                };
            }
        } catch (e) {}
    }

    function playPosAlertChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            if (ctx.state === 'suspended') ctx.resume();
            [587.33, 880, 1174.66].forEach((freq, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(0.22, ctx.currentTime + idx * 0.14);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.14 + 0.32);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + idx * 0.14);
                osc.stop(ctx.currentTime + idx * 0.14 + 0.33);
            });
        } catch (e) {}
    }

    // Primary Voice Engine: Server-side studio Vietnamese MP3 stream (/bamboo/api/tts)
    function playVietnameseVoice(text, onEnded) {
        if (!text) return;
        stopVietnameseVoice();

        const url = '/bamboo/api/tts?text=' + encodeURIComponent(text);
        const audio = new Audio(url);
        audio.volume = 1.0;

        let endedFired = false;
        audio.onended = () => {
            if (!endedFired && typeof onEnded === 'function') {
                endedFired = true;
                onEnded();
            }
        };

        audio.onerror = (e) => {
            console.warn('HTML5 Audio TTS error, falling back to Web SpeechSynthesis:', e);
            fallbackSpeakVietnamese(text);
            if (!endedFired && typeof onEnded === 'function') {
                endedFired = true;
                onEnded();
            }
        };

        try {
            const p = audio.play();
            if (p !== undefined) {
                p.catch(err => {
                    console.warn('Audio play error, falling back to SpeechSynthesis:', err);
                    fallbackSpeakVietnamese(text);
                });
            }
        } catch (err) {
            fallbackSpeakVietnamese(text);
        }
    }

    // Secondary fallback: Browser SpeechSynthesis (STRICT: ONLY if genuine Vietnamese voice exists)
    function fallbackSpeakVietnamese(text) {
        if (!('speechSynthesis' in window) || !text) return;
        const voice = posViVoice || findPosViVoice();
        // NEVER speak Vietnamese with an English voice on Windows/Desktop!
        if (!voice || !voice.lang || !voice.lang.toLowerCase().startsWith('vi')) {
            playPosAlertChime();
            return;
        }
        try {
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'vi-VN';
            utterance.rate = 0.86;
            utterance.pitch = 1.0;
            utterance.volume = 1.0;
            utterance.voice = voice;
            window.speechSynthesis.speak(utterance);
        } catch (e) {
            console.warn('SpeechSynthesis error:', e);
        }
    }

    function stopVietnameseVoice() {
        if (posTtsAudio) {
            try {
                posTtsAudio.pause();
                posTtsAudio.currentTime = 0;
            } catch (e) {}
        }
        if ('speechSynthesis' in window) {
            try { window.speechSynthesis.cancel(); } catch (e) {}
        }
    }

    function testPosSpeaker() {
        unlockPosAudio();
        playPosAlertChime();
        setTimeout(() => {
            playVietnameseVoice('Bàn số 1 có khách gọi', () => {
                alert('Loa thông báo tiếng Việt hoạt động tốt!');
            });
        }, 350);
        if (navigator.vibrate) {
            navigator.vibrate([300, 150, 300]);
        }
    }

    // Trigger urgent alert with recursive repeat cycle until staff clicks XÁC NHẬN VỚI KHÁCH HÀNG
    let posAlertLoopActive = false;
    let posAlertLoopTimeout = null;

    function triggerPosUrgentNotification(data) {
        // data: { type: 'call'|'reservation'|'order', title: '', desc: '', speech: '', action: fn }
        const overlay = document.getElementById('posUrgentAlertOverlay');
        if (!overlay) return;

        if (data.type === 'call') {
            overlay.style.background = '#dc2626';
            document.getElementById('posUrgentIcon').innerText = '📢';
        } else if (data.type === 'reservation') {
            overlay.style.background = '#0284c7';
            document.getElementById('posUrgentIcon').innerText = '📅';
        } else {
            overlay.style.background = '#d97706';
            document.getElementById('posUrgentIcon').innerText = '🔔';
        }

        document.getElementById('posUrgentTitle').innerText = data.title;
        document.getElementById('posUrgentDesc').innerText = data.desc;
        posPendingAlertAction = data.action || null;
        overlay.classList.remove('d-none');

        posAlertLoopActive = true;
        if (posAlertLoopTimeout) {
            clearTimeout(posAlertLoopTimeout);
            posAlertLoopTimeout = null;
        }

        const executeCycle = () => {
            if (!posAlertLoopActive) return;

            playPosAlertChime();
            if (navigator.vibrate) {
                navigator.vibrate([600, 250, 600, 250, 800]);
            }
            sendPosNativeNotification(data.title, data.desc);

            if (data.speech) {
                setTimeout(() => {
                    if (!posAlertLoopActive) return;
                    playVietnameseVoice(data.speech, () => {
                        // Voice playback ended without cutoff, wait 2.2s before next cycle
                        if (posAlertLoopActive) {
                            posAlertLoopTimeout = setTimeout(executeCycle, 2200);
                        }
                    });
                }, 300);
            } else {
                if (posAlertLoopActive) {
                    posAlertLoopTimeout = setTimeout(executeCycle, 3500);
                }
            }
        };

        executeCycle();
    }

    function posAcknowledgeUrgentAlert() {
        posDismissUrgentAlert();
        if (typeof posPendingAlertAction === 'function') {
            try { posPendingAlertAction(); } catch (e) {}
        }
        posPendingAlertAction = null;
    }

    function posDismissUrgentAlert() {
        posAlertLoopActive = false;
        if (posAlertLoopTimeout) {
            clearTimeout(posAlertLoopTimeout);
            posAlertLoopTimeout = null;
        }
        if (posUrgentInterval) {
            clearInterval(posUrgentInterval);
            posUrgentInterval = null;
        }
        stopVietnameseVoice();
        const overlay = document.getElementById('posUrgentAlertOverlay');
        if (overlay) overlay.classList.add('d-none');
    }

    function toggleAutoPrintRelay() {
        autoPrintRelay = !autoPrintRelay;
        localStorage.setItem('bamboo_auto_print_relay', autoPrintRelay ? '1' : '0');
        updateAutoPrintButtonUI();
    }

    function updateAutoPrintButtonUI() {
        const btn = document.getElementById('btnAutoPrintRelay');
        const txt = document.getElementById('autoPrintStatusText');
        if (!btn || !txt) return;
        txt.innerText = autoPrintRelay ? 'BẬT' : 'TẮT';
        btn.className = autoPrintRelay ? 'btn btn-sm btn-success fw-bold' : 'btn btn-sm btn-outline-light';
    }

    let isPosSyncInProgress = false;
    let lastPosSyncTimestamp = 0;
    let posKnownReservationIds = new Set();
    let posKnownReminderIds = new Set();
    let isFirstPosResSyncDone = false;

    async function fetchPosState(force = false) {
        if (isPosSyncInProgress && !force) {
            if (Date.now() - lastPosSyncTimestamp > 8000) {
                isPosSyncInProgress = false;
            } else {
                return;
            }
        }
        isPosSyncInProgress = true;
        lastPosSyncTimestamp = Date.now();

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 7000); // 7s network timeout

        try {
            const token = localStorage.getItem('bamboo_pos_token') || '';
            const headers = {
                'Accept': 'application/json',
                'Cache-Control': 'no-cache, no-store, must-revalidate',
                'Pragma': 'no-cache'
            };
            if (token) {
                headers['X-Bamboo-Token'] = token;
            }

            const res = await fetch('/bamboo/api/pos/poll?_t=' + Date.now(), {
                headers: headers,
                cache: 'no-store',
                signal: controller.signal
            });
            clearTimeout(timeoutId);
            const data = await res.json();
            if (!data.ok) return;

            document.getElementById('posNetworkBadge').className = 'badge bg-success ms-2';
            document.getElementById('posNetworkBadge').innerHTML = '<i class="fa-solid fa-wifi me-1"></i>Online (' + data.timestamp + ')';

            // 1. Phục vụ bàn: Loa phát tiếng trực tiếp khi khách tại bàn bấm chuông (Lặp lại liên tục đến khi tiếp nhận)
            if (data.pending_calls && data.pending_calls.length > 0) {
                const newCalls = data.pending_calls.filter(c => !posKnownCallIds.has(c.id));
                if (newCalls.length > 0 && isPosInitialized) {
                    const c = newCalls[0];
                    const tableVoice = formatVoiceTableName(c.table_name);
                    let callDesc = '';
                    let speechMsg = '';

                    if (c.call_type === 'bill') {
                        callDesc = `Khách ${c.table_name} yêu cầu thanh toán hóa đơn`;
                        speechMsg = `${tableVoice} khách gọi thanh toán`;
                    } else if (c.call_type === 'ice_utensils') {
                        callDesc = `Khách ${c.table_name} gọi thêm đá và chén đũa`;
                        speechMsg = `${tableVoice} khách gọi thêm đá và chén đũa`;
                    } else {
                        callDesc = `Khách ${c.table_name} đang gọi nhân viên phục vụ`;
                        speechMsg = `${tableVoice} có khách gọi`;
                    }

                    triggerPosUrgentNotification({
                        type: 'call',
                        title: `📢 ${tableVoice.toUpperCase()} ĐANG GỌI!`,
                        desc: callDesc,
                        speech: speechMsg,
                        action: () => {
                            if (c.table_id) selectTable(c.table_id);
                        }
                    });
                }
                data.pending_calls.forEach(c => posKnownCallIds.add(c.id));
            }

            // 2. Đặt bàn: Loa phát tiếng khi có khách đặt bàn trước từ website (Lặp lại liên tục đến khi tiếp nhận)
            if (data.pending_reservations && data.pending_reservations.length > 0) {
                if (!isFirstPosResSyncDone) {
                    data.pending_reservations.forEach(r => posKnownReservationIds.add(r.id));
                    isFirstPosResSyncDone = true;
                } else {
                    const brandNewRes = data.pending_reservations.filter(r => !posKnownReservationIds.has(r.id) && r.status === 'pending');
                    if (brandNewRes.length > 0) {
                        const latestRes = brandNewRes[0];
                        const gName = latestRes.customer_name || 'Quý Khách';
                        const gNum = latestRes.guest_count || 2;
                        brandNewRes.forEach(r => posKnownReservationIds.add(r.id));
                        const resSpeech = `Có khách đặt bàn mới từ website, khách ${gName}, ${gNum} người`;

                        triggerPosUrgentNotification({
                            type: 'reservation',
                            title: '📅 CÓ KHÁCH ĐẶT BÀN MỚI TỪ WEBSITE!',
                            desc: `Khách ${gName} • ${gNum} người • Giờ: ${latestRes.reservation_time || 'Hôm nay'} (${latestRes.reservation_date || ''})`,
                            speech: resSpeech,
                            action: () => {
                                const modalEl = document.getElementById('reservationsListModal');
                                if (modalEl) new bootstrap.Modal(modalEl).show();
                            }
                        });
                    }
                }
            }

            // 2b. Nhắc hẹn tự động: Chuông + Loa báo khi còn 30 phút nữa khách đến
            if (data.upcoming_reminders && data.upcoming_reminders.length > 0) {
                const newReminders = data.upcoming_reminders.filter(r => !posKnownReminderIds.has(r.id));
                if (newReminders.length > 0 && isPosInitialized) {
                    const r = newReminders[0];
                    newReminders.forEach(x => posKnownReminderIds.add(x.id));
                    const remSpeech = `Nhắc hẹn: Khách ${r.customer_name} đặt bàn lúc ${r.reservation_time}, còn khoảng 30 phút nữa khách đến, vui lòng kiểm tra chuẩn bị bàn!`;
                    triggerPosUrgentNotification({
                        type: 'reminder',
                        title: '⏰ NHẮC HẸN: KHÁCH ĐẶT BÀN SẮP ĐẾN TRONG 30 PHÚT!',
                        desc: `Khách ${r.customer_name} (${r.customer_phone}) • ${r.guest_count} người • Giờ: ${r.reservation_time} • ${r.preferred_zone_label || 'Bãi Cát'}`,
                        speech: remSpeech,
                        action: () => {
                            openContactForReservation(r.id);
                        }
                    });
                }
            }

            // 3. Gọi món: Chuông báo + loa khi có đơn gọi món mới
            const newAttentionCount = (data.stats?.attention_count || 0);
            if (newAttentionCount > lastKnownAttentionCount && isPosInitialized) {
                const latestTable = (data.tables || []).find(t => t.session && t.session.items && t.session.items.length > 0);
                const tableVoice = latestTable ? formatVoiceTableName(latestTable.name) : 'Bàn số 1';
                triggerPosUrgentNotification({
                    type: 'order',
                    title: '🔔 CÓ ĐƠN GỌI MÓN MỚI CẦN XỬ LÝ!',
                    desc: 'Bàn vừa gửi thêm món mới vào hệ thống!',
                    speech: `${tableVoice} có đơn gọi món mới`,
                    action: () => {}
                });
            }
            lastKnownAttentionCount = newAttentionCount;
            isPosInitialized = true;

            posState = data;
            renderPosStats();
            renderPosServiceCalls();
            renderPosTablesGrid();
            renderSelectedTableDetails();
            handleAutoPrintJobs(data.pending_print_jobs || []);
            renderPendingReservations(data.pending_reservations || []);
        } catch (err) {
            clearTimeout(timeoutId);
            document.getElementById('posNetworkBadge').className = 'badge bg-danger ms-2';
            document.getElementById('posNetworkBadge').innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i>Offline Mode';
        } finally {
            clearTimeout(timeoutId);
            isPosSyncInProgress = false;
        }
    }

    function renderPosStats() {
        const s = posState.stats || {};
        const canViewRevenue = s.can_view_revenue === true;
        document.querySelectorAll('.js-revenue-only').forEach(el => el.classList.toggle('d-none', !canViewRevenue));
        document.getElementById('posOpenRevBox').classList.toggle('d-md-block', canViewRevenue);
        document.getElementById('posBillsModalTitle').innerText = canViewRevenue ? 'Báo Cáo Doanh Thu & Lịch Sử Hóa Đơn' : 'Hóa Đơn Hôm Nay';

        renderPosKdsAlerts();
        document.getElementById('statOccupied').innerText = s.occupied_count || 0;
        document.getElementById('statOpenRev').innerText = formatVnd(s.open_revenue || 0);
        document.getElementById('statClosedRev').innerText = formatVnd(s.closed_revenue_today || 0);

        if (document.getElementById('statCleaningCount')) {
            document.getElementById('statCleaningCount').innerText = s.cleaning_count || 0;
        }
        if (document.getElementById('statWaitlistCount')) {
            document.getElementById('statWaitlistCount').innerText = s.waitlist_count || 0;
        }
        if (document.getElementById('statSoldOutCount')) {
            document.getElementById('statSoldOutCount').innerText = (posState.sold_out_ids || []).length;
        }

        // Dynamically sync sold out status on menu tiles
        if (posState.sold_out_ids) {
            document.querySelectorAll('.pos-menu-col').forEach(col => {
                const mId = parseInt(col.getAttribute('data-menu-id'));
                const isOut = posState.sold_out_ids.includes(mId);
                const tile = col.querySelector('.pos-menu-tile');
                const badge = col.querySelector('.sold-out-badge');
                if (tile) tile.classList.toggle('is-sold-out', isOut);
                if (badge) badge.classList.toggle('d-none', !isOut);
            });
        }

        renderWaitlistModal();
        renderPosSoldOutModal();

        document.getElementById('repTotalClosed').innerText = formatVnd(s.closed_revenue_today || 0);
        document.getElementById('repBillsCount').innerText = (s.closed_bills_today || 0) + ' HĐ thật';
        if (document.getElementById('repTestClosed')) {
            document.getElementById('repTestClosed').innerText = formatVnd(s.test_revenue_today || 0);
        }
        if (document.getElementById('repTestBillsCount')) {
            document.getElementById('repTestBillsCount').innerText = (s.test_bills_today || 0) + ' HĐ test';
        }
        document.getElementById('repCashRev').innerText = formatVnd(s.cash_revenue_today || 0);
        document.getElementById('repBankRev').innerText = formatVnd(s.bank_revenue_today || 0);
        document.getElementById('repCardRev').innerText = formatVnd(s.card_revenue_today || 0);

        renderPosClosedBills();
    }

    function renderPosClosedBills() {
        const list = document.getElementById('posClosedBillsList');
        if (!list) return;

        const bills = posState.closed_sessions_today || [];
        if (bills.length === 0) {
            list.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Chưa có hóa đơn nào thanh toán hôm nay.</td></tr>';
            return;
        }

        const paper = localStorage.getItem('bamboo_paper_width') || '80mm';
        const canViewRevenue = posState.stats?.can_view_revenue === true;

        list.innerHTML = bills.map(b => {
            const isTest = parseInt(b.is_test) === 1;
            let payBadge = '<span class="badge bg-success">Tiền mặt</span>';
            if (b.payment_method === 'bamboo_bank' || b.payment_method === 'bank_qr') payBadge = '<span class="badge bg-primary">VietQR</span>';
            else if (b.payment_method === 'bamboo_card' || b.payment_method === 'card') payBadge = '<span class="badge bg-dark">Thẻ</span>';

            return `
                <tr>
                    <td>
                        <div class="fw-bold text-dark">#${b.session_code}</div>
                        <small class="text-danger fw-semibold">${b.table_name || 'Bàn'}</small>
                    </td>
                    <td>
                        <small class="text-muted">${b.closed_at || '--:--'}</small>
                    </td>
                    <td>${payBadge}</td>
                    ${canViewRevenue ? `<td class="text-end">
                        <strong class="${isTest ? 'text-secondary' : 'text-success'}">${formatVnd(b.total_amount)}</strong>
                    </td>
                    <td class="text-center">
                        ${isTest 
                            ? `<button type="button" class="btn btn-sm btn-outline-warning text-dark py-0 px-2 fw-bold" onclick="togglePosBillTest(${b.id})" title="Nhấn để đổi thành Đơn Thật">TEST</button>`
                            : `<button type="button" class="btn btn-sm btn-outline-success py-0 px-2 fw-bold" onclick="togglePosBillTest(${b.id})" title="Nhấn để đổi thành Đơn Test">THẬT</button>`
                        }
                    </td>` : ''}
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-sm btn-primary py-0 px-2 fw-bold" onclick="executeBambooPrint('${b.print_receipt_url || `/pos/print/receipt/${b.id}?lang=vi&paper=${paper}`}', 'Hóa đơn #${b.id}')" title="In ngay bản Tiếng Việt">
                                <i class="fa-solid fa-print me-1"></i> In Ngay
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle dropdown-toggle-split py-0 px-1" data-bs-toggle="dropdown" title="In lại với ngôn ngữ khác">
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li><h6 class="dropdown-header small fw-bold">CHỌN NGÔN NGỮ IN</h6></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.vi ? `${b.reprint_urls.vi}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=vi&paper=${paper}&autoprint=1`}" target="_blank">🇻🇳 Tiếng Việt</a></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.en ? `${b.reprint_urls.en}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=en&paper=${paper}&autoprint=1`}" target="_blank">🇬🇧 English</a></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.ru ? `${b.reprint_urls.ru}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=ru&paper=${paper}&autoprint=1`}" target="_blank">🇷🇺 Русский (Nga)</a></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.ko ? `${b.reprint_urls.ko}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=ko&paper=${paper}&autoprint=1`}" target="_blank">🇰🇷 한국어 (Hàn)</a></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.ja ? `${b.reprint_urls.ja}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=ja&paper=${paper}&autoprint=1`}" target="_blank">🇯🇵 日本語 (Nhật)</a></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.zh ? `${b.reprint_urls.zh}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=zh&paper=${paper}&autoprint=1`}" target="_blank">🇨🇳 中文 (Trung)</a></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.de ? `${b.reprint_urls.de}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=de&paper=${paper}&autoprint=1`}" target="_blank">🇩🇪 Deutsch (Đức)</a></li>
                                <li><a class="dropdown-item" href="${b.reprint_urls?.fr ? `${b.reprint_urls.fr}&autoprint=1` : `/pos/print/receipt/${b.id}?lang=fr&paper=${paper}&autoprint=1`}" target="_blank">🇫🇷 Français (Pháp)</a></li>
                            </ul>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function togglePosBillTest(sessionId) {
        try {
            const token = localStorage.getItem('bamboo_pos_token') || '';
            const res = await fetch('/bamboo/api/cms/action', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Bamboo-Token': token,
                    'Authorization': 'Bearer ' + token
                },
                body: JSON.stringify({
                    action: 'toggle_session_test_mode',
                    session_id: sessionId
                })
            });
            const data = await res.json();
            if (data.ok) {
                showToast(data.message);
                pollStateImmediately();
            } else {
                alert(data.message || 'Lỗi cập nhật');
            }
        } catch (e) {
            alert('Lỗi kết nối');
        }
    }

    function renderPosServiceCalls() {
        const box = document.getElementById('serviceCallsContainer');
        const calls = posState.pending_calls || [];
        if (calls.length === 0) {
            box.classList.add('d-none');
            box.innerHTML = '';
            return;
        }
        box.classList.remove('d-none');
        box.innerHTML = calls.map(c => `
            <div class="alert alert-danger d-flex justify-content-between align-items-center py-2 px-3 mb-2 shadow-sm">
                <div>
                    <i class="fa-solid fa-bell fa-shake me-2"></i>
                    <strong>${c.table_name} (${c.zone_name}):</strong> ${c.message}
                </div>
                <button type="button" class="btn btn-sm btn-dark fw-semibold" onclick="ackServiceCall(${c.id})">
                    ✓ Đã xử lý
                </button>
            </div>
        `).join('');
    }

    let posNotifiedOverdueTables = new Set();

    function renderPosTablesGrid() {
        const overdueTables = [];
        const warningTables = [];
        const warnMins = posState.wait_thresholds?.warning_minutes || 15;
        const overdueMins = posState.wait_thresholds?.overdue_minutes || 25;

        (posState.tables || []).forEach(t => {
            const card = document.getElementById('pos-table-card-' + t.id);
            const meta = document.getElementById('pos-table-meta-' + t.id);
            const total = document.getElementById('pos-table-total-' + t.id);
            const col = card?.closest('.pos-table-col');
            if (!card) return;

            const waitLevel = t.wait_level || (t.session ? t.session.wait_level : 'normal') || 'normal';
            let waitClass = '';
            if (t.session && waitLevel === 'overdue') {
                waitClass = ' wait-overdue';
                overdueTables.push(t);
            } else if (t.session && waitLevel === 'warning') {
                waitClass = ' wait-warning';
                warningTables.push(t);
            }

            card.className = 'pos-table-card status-' + t.status + waitClass + (t.id === selectedTableId ? ' selected' : '');

            if (t.session) {
                let waitBadgeHtml = `<span class="text-muted">${t.session.minutes_seated}p</span>`;
                if (waitLevel === 'overdue') {
                    waitBadgeHtml = `<span class="badge bg-danger text-white px-1 py-0" style="font-size:0.66rem;">🚨 QUÁ HẠN ${t.session.minutes_seated}p</span>`;
                } else if (waitLevel === 'warning') {
                    waitBadgeHtml = `<span class="badge bg-warning text-dark px-1 py-0" style="font-size:0.66rem;">⚠️ Chờ ${t.session.minutes_seated}p</span>`;
                }
                const openedShort = t.session.opened_at_time || '--:--';
                const confirmedShort = t.session.last_order_time || openedShort;
                meta.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-dark fw-bold" style="font-size:0.76rem;">${t.session.items.length} món</span>
                        ${waitBadgeHtml}
                    </div>
                    <div class="text-secondary mt-1" style="font-size:0.66rem; line-height:1.15;">
                        <div>🕒 Vào: <strong class="text-dark">${openedShort}</strong></div>
                        <div>✅ Order: <strong class="text-primary">${confirmedShort}</strong></div>
                    </div>
                `;
                total.innerText = formatVnd(t.session.total_amount);
            } else if (t.status === 'cleaning') {
                const mins = t.minutes_cleaning || 1;
                meta.innerHTML = `<span class="text-secondary fw-bold">🧹 Đang dọn (${mins}p)</span>`;
                total.innerHTML = `<button type="button" class="btn btn-xs btn-outline-success py-0 px-1 fw-bold" style="font-size:0.72rem;" onclick="event.stopPropagation(); markTableCleaned(${t.id})">🧹 Xong</button>`;
            } else if (t.status === 'attention') {
                meta.innerHTML = `<span class="text-danger fw-bold">🔔 Khách gọi</span>`;
                total.innerText = '';
            } else {
                meta.innerText = 'Trống';
                total.innerText = '';
            }

            if (col) {
                let show = true;
                if (activeZoneFilter === 'indoor') show = t.zone_code === 'indoor';
                else if (activeZoneFilter === 'beach') show = t.zone_code === 'beach';
                else if (activeZoneFilter === 'occupied') show = (t.status !== 'available' || !!t.session);
                else if (activeZoneFilter === 'cleaning') show = (t.status === 'cleaning');
                col.classList.toggle('d-none', !show);
            }
        });

        // Render Overdue / Warning Banner at top of Floor Map
        const bannerEl = document.getElementById('posWaitOverdueBanner');
        if (bannerEl) {
            if (overdueTables.length === 0 && warningTables.length === 0) {
                bannerEl.classList.add('d-none');
                bannerEl.innerHTML = '';
            } else {
                bannerEl.classList.remove('d-none');
                const allAlertTables = [...overdueTables, ...warningTables];
                bannerEl.innerHTML = `
                    <div class="p-2 px-3 rounded-3 shadow-sm border ${overdueTables.length > 0 ? 'bg-danger bg-opacity-10 border-danger' : 'bg-warning bg-opacity-10 border-warning'}">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <div class="fw-bold ${overdueTables.length > 0 ? 'text-danger' : 'text-warning-emphasis'}" style="font-size: 0.86rem;">
                                ${overdueTables.length > 0
                                    ? `<i class="fa-solid fa-triangle-exclamation fa-beat me-1"></i>🚨 BÁO ĐỘNG ĐỎ: Có ${overdueTables.length} bàn khách chờ quá ${overdueMins} phút!`
                                    : `<i class="fa-solid fa-clock me-1"></i>⚠️ CẢNH BÁO CAM: Có ${warningTables.length} bàn khách chờ trên ${warnMins} phút`
                                }
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Ngưỡng cảnh báo: Cam ≥ ${warnMins}p • Đỏ ≥ ${overdueMins}p (Chỉnh tại CMS)</small>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            ${allAlertTables.map(tb => {
                                const isRed = (tb.wait_level === 'overdue' || tb.session?.wait_level === 'overdue');
                                return `
                                    <button type="button" class="btn btn-xs ${isRed ? 'btn-danger' : 'btn-warning text-dark'} fw-bold py-1 px-2 shadow-xs" style="font-size: 0.74rem;" onclick="selectPosTable(${tb.id})">
                                        ${isRed ? '🚨' : '⚠️'} ${tb.name}: Chờ ${tb.session?.minutes_seated || 0}p (Vào ${tb.session?.opened_at_time || '--:--'} • Order ${tb.session?.last_order_time || '--:--'})
                                    </button>
                                `;
                            }).join('')}
                        </div>
                    </div>
                `;

                // Sound chime once when a table newly enters overdue state
                overdueTables.forEach(tb => {
                    const key = `${tb.id}_${tb.session?.id || 0}`;
                    if (!posNotifiedOverdueTables.has(key) && isPosInitialized) {
                        posNotifiedOverdueTables.add(key);
                        playPosAlertChime();
                    }
                });
            }
        }
    }

    function setPosZoneFilter(filter, btn) {
        activeZoneFilter = filter;
        btn.parentElement.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        renderPosTablesGrid();
    }

    function syncReceiptLang(val) {
        if (!val) return;
        localStorage.setItem('bamboo_receipt_lang', val);
        const sel1 = document.getElementById('posReceiptLang');
        const sel2 = document.getElementById('posCheckoutReceiptLang');
        if (sel1 && sel1.value !== val) sel1.value = val;
        if (sel2 && sel2.value !== val) sel2.value = val;
    }

    function selectPosTable(tableId) {
        const isTableChanged = (selectedTableId !== tableId);
        selectedTableId = tableId;
        renderPosTablesGrid();
        renderSelectedTableDetails(isTableChanged);
        if (window.innerWidth < 992) {
            switchMobilePosTab('order');
        }
    }

    function switchMobilePosTab(tab) {
        const left = document.getElementById('posLeftTablesCol');
        const right = document.getElementById('posRightOrderCol');
        const btnTables = document.getElementById('mobTabTables');
        const btnOrder = document.getElementById('mobTabOrder');

        if (tab === 'order') {
            left.classList.add('d-none');
            right.classList.remove('d-none');
            btnOrder.className = 'btn btn-primary fw-bold';
            btnTables.className = 'btn btn-outline-primary fw-bold';
        } else {
            right.classList.add('d-none');
            left.classList.remove('d-none');
            btnTables.className = 'btn btn-primary fw-bold';
            btnOrder.className = 'btn btn-outline-primary fw-bold';
        }
    }

    function renderSelectedTableDetails(isTableSwitched = false) {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t) return;

        document.getElementById('activePosTableTitle').innerText = t.name;
        document.getElementById('mobSelectedTableName').innerText = t.name;
        const zoneBadge = document.getElementById('activePosTableZone');
        zoneBadge.innerText = t.zone_name;
        zoneBadge.className = 'badge ' + (t.zone_code === 'beach' ? 'bg-warning text-dark' : 'bg-success');

        const sess = t.session;
        const container = document.getElementById('posBillItemsContainer');
        const tabBillBtn = document.getElementById('tabBillBtn');
        const tabQuickMenuBtn = document.getElementById('tabQuickMenuBtn');
        const hasItems = !!(sess && sess.items && sess.items.length > 0);
        const draftCount = posDraftItems.reduce((s, x) => s + x.qty, 0);

        if (t.status === 'cleaning') {
            document.getElementById('activePosSessionMeta').innerText = `Bàn đang dọn dẹp (${t.minutes_cleaning || 1} phút)`;
            container.innerHTML = `
                <div class="text-center py-4 px-3 bg-light rounded-3 border">
                    <div class="fs-1 mb-2">🧹</div>
                    <h6 class="fw-bold text-dark mb-1">Bàn này vừa thanh toán & đang dọn dẹp</h6>
                    <p class="text-muted small mb-3">Đã bắt đầu dọn: <strong>${t.minutes_cleaning || 1} phút trước</strong></p>
                    <div class="d-flex flex-column gap-2 mx-auto" style="max-width: 340px;">
                        <button type="button" class="btn btn-success fw-bold py-2 shadow-sm" onclick="markTableCleaned(${t.id})">
                            <i class="fa-solid fa-check-double me-1"></i> ĐÃ DỌN DẸP XONG (SẴN SÀNG ĐÓN KHÁCH)
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" onclick="markTableCleaned(${t.id})">
                            <i class="fa-solid fa-utensils me-1"></i> Bỏ qua & Chọn món cho khách ngay
                        </button>
                    </div>
                </div>
            `;
            document.getElementById('posBillSubtotal').innerText = '0 ₫';
            document.getElementById('posBillDiscount').innerText = '-0 ₫';
            document.getElementById('posBillTotal').innerText = '0 ₫';
            return;
        }

        if (!hasItems) {
            // Requirement 1: Table has NO items yet -> Allow staff to choose dishes immediately!
            if (tabBillBtn) {
                tabBillBtn.innerHTML = `🧾 Chưa có món (<span id="billItemsCountBadge">0</span>)`;
            }
            if (tabQuickMenuBtn) {
                tabQuickMenuBtn.innerHTML = `🍽️ Chọn Món Cho Bàn (<span id="draftItemsCountBadge">${draftCount}</span>)`;
            }
            if (isTableSwitched && tabQuickMenuBtn) {
                const tabTrigger = new bootstrap.Tab(tabQuickMenuBtn);
                tabTrigger.show();
            }

            document.getElementById('activePosSessionMeta').innerText = 'Bàn chưa gọi món — Sẵn sàng chọn món trực tiếp';
            container.innerHTML = `<div class="text-center text-muted py-4">Bàn chưa có món. Bạn đang ở tab <strong>"🍽️ Chọn Món Cho Bàn"</strong> để bắt đầu order.</div>`;
            document.getElementById('posBillSubtotal').innerText = '0 ₫';
            document.getElementById('posBillDiscount').innerText = '-0 ₫';
            document.getElementById('posBillTotal').innerText = '0 ₫';
            return;
        }

        // Requirement 1: Table ALREADY has items -> "Gọi thêm món chỉ sử dụng khi bàn ăn đó đã có món ăn rồi"
        if (tabBillBtn) {
            tabBillBtn.innerHTML = `🧾 Món Đã Gọi (<span id="billItemsCountBadge">${sess.items.length}</span>)`;
        }
        if (tabQuickMenuBtn) {
            tabQuickMenuBtn.innerHTML = `➕ Gọi Thêm Món (<span id="draftItemsCountBadge">${draftCount}</span>)`;
        }
        if (isTableSwitched && tabBillBtn) {
            const tabTrigger = new bootstrap.Tab(tabBillBtn);
            tabTrigger.show();
        }

        if (isTableSwitched) {
            syncReceiptLang(sess.resolved_bill_lang || sess.bill_lang || 'vi');
        }
        document.getElementById('activePosSessionMeta').innerText = `Mã HĐ: ${sess.session_code} • ${sess.total_rounds} lượt gọi • Vào: ${sess.opened_at_time || '--:--'} • Xác nhận order: ${sess.last_order_time || '--:--'}`;
        document.getElementById('posBillSubtotal').innerText = formatVnd(sess.subtotal);
        document.getElementById('posBillDiscount').innerText = '-' + formatVnd(sess.discount_amount);
        document.getElementById('posBillTotal').innerText = formatVnd(sess.total_amount);

        // Hộp Thông Tin Thời Gian Khách Vào Bàn & Giờ Xác Nhận Order + Cảnh Báo Thời Gian Chờ
        const waitLevel = sess.wait_level || t.wait_level || 'normal';
        let waitBoxStyle = 'background:#F0FDF4; border:1.5px solid #22C55E;';
        let waitStatusBadge = `<span class="badge bg-success">⏱️ Đang phục vụ (${sess.minutes_seated || 0} phút)</span>`;
        if (waitLevel === 'overdue') {
            waitBoxStyle = 'background:#FEF2F2; border:2px solid #DC2626;';
            waitStatusBadge = `<span class="badge bg-danger"><i class="fa-solid fa-triangle-exclamation fa-beat me-1"></i>🚨 BÁO ĐỘNG CHỜ LÂU (${sess.minutes_seated || 0} phút)</span>`;
        } else if (waitLevel === 'warning') {
            waitBoxStyle = 'background:#FFF7ED; border:2px solid #EA580C;';
            waitStatusBadge = `<span class="badge bg-warning text-dark">⚠️ CẢNH BÁO CHỜ (${sess.minutes_seated || 0} phút)</span>`;
        }

        const sessionTimeHeaderHtml = `
            <div class="p-2 mb-2 rounded-3 shadow-xs" style="${waitBoxStyle}">
                <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom border-secondary border-opacity-25">
                    <span class="fw-bold small text-dark"><i class="fa-regular fa-clock text-primary me-1"></i>THỜI GIAN PHỤC VỤ BÀN (${sess.guest_count || 2} khách)</span>
                    ${waitStatusBadge}
                </div>
                <div class="row g-1 small">
                    <div class="col-6">
                        <div class="text-muted" style="font-size:0.7rem;">🕒 Giờ khách vào bàn:</div>
                        <div class="fw-bold text-dark" style="font-size:0.78rem;">${sess.opened_at_display || sess.opened_at || '--:--'}</div>
                    </div>
                    <div class="col-6 border-start ps-2">
                        <div class="text-muted" style="font-size:0.7rem;">✅ Giờ xác nhận order:</div>
                        <div class="fw-bold text-primary" style="font-size:0.78rem;">${sess.last_order_confirmed_at || sess.opened_at_display || '--:--'}</div>
                    </div>
                </div>
            </div>
        `;

        const activeItemsHtml = (sess.items || []).map(it => {
            const safeName = (it.name || '').replace(/'/g, "\\'");
            const itemConfirmedTime = it.confirmed_at_time || sess.last_order_time || sess.opened_at_time || '';
            return `
                <div class="d-flex justify-content-between align-items-center bg-white border rounded p-2 mb-1 shadow-sm">
                    <div class="pe-2">
                        <div class="fw-bold small text-dark">
                            ${it.qty}x ${it.name}
                            ${it.is_custom ? '<span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">Món ngoài menu</span>' : ''}
                            ${it.printer_station ? `<span class="badge ${it.printer_station === 'bar' ? 'bg-info text-dark' : (['none','service','no_print'].includes(it.printer_station) ? 'bg-warning text-dark' : 'bg-secondary')} ms-1" style="font-size:0.6rem;">${it.printer_station === 'bar' ? 'BAR' : (['none','service','no_print'].includes(it.printer_station) ? 'DỊCH VỤ' : 'BẾP')}</span>` : ''}
                        </div>
                        ${it.note ? `<div class="text-danger fw-semibold" style="font-size:0.74rem;">* Ghi chú: ${it.note}</div>` : ''}
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                            <span class="badge bg-light text-secondary border" style="font-size:0.65rem;">Lượt #${it.round_number || 1}</span>
                            ${it.no_print_ticket
                                ? `<span class="badge bg-secondary-subtle text-secondary border" style="font-size:0.65rem;">Không in phiếu</span>
                                   <button type="button" class="btn btn-outline-secondary py-0 px-2 fw-semibold" style="font-size:0.68rem;" onclick="reprintDesktopOrderTickets(${it.no_print_order_id || it.order_id})">In phiếu bếp / bar</button>`
                                : (itemConfirmedTime ? `<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle" style="font-size:0.65rem;">✅ Xác nhận: ${itemConfirmedTime}</span>` : '')}
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold small text-dark">${formatVnd(it.subtotal)}</span>
                        <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 fw-semibold" onclick="openCancelItemModal(${it.order_menu_id}, '${safeName}', ${it.qty}, ${it.price})" title="Hủy món & gửi phiếu báo Bếp/Bar">
                            <i class="fa-solid fa-trash me-1"></i>Hủy
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        let cancelledBoxHtml = '';
        if (sess.cancelled_items && sess.cancelled_items.length > 0) {
            cancelledBoxHtml = `
                <div class="mt-2 pt-2 border-top">
                    <div class="text-end">
                        <button type="button" class="btn btn-link btn-xs text-danger text-decoration-none py-0 px-1 fw-semibold" style="font-size: 0.72rem;" onclick="document.getElementById('posCancelledItemsBox').classList.toggle('d-none')">
                            <i class="fa-solid fa-clock-rotate-left me-1"></i>Xem món đã hủy (${sess.cancelled_items.length})
                        </button>
                    </div>
                    <div id="posCancelledItemsBox" class="d-none mt-2 p-2 bg-light border border-danger-subtle rounded-3">
                        <div class="text-danger fw-bold small mb-2 d-flex align-items-center">
                            <i class="fa-solid fa-ban me-1"></i> Nhật Ký Món Đã Hủy Bếp/Bar (${sess.cancelled_items.length}):
                        </div>
                        ${sess.cancelled_items.map(it => `
                            <div class="d-flex justify-content-between align-items-center bg-white border border-danger border-opacity-25 rounded p-2 mb-1" style="opacity: 0.9;">
                                <div>
                                    <div class="fw-bold small text-danger text-decoration-line-through">
                                        <s>${it.qty}x ${it.name}</s>
                                    </div>
                                    ${it.cancel_reason ? `<div class="text-muted fw-semibold" style="font-size:0.7rem;">Lý do: <em>${it.cancel_reason}</em></div>` : ''}
                                    <span class="badge bg-danger text-white mt-1" style="font-size:0.6rem;">❌ ĐÃ HỦY CHẾ BIẾN</span>
                                    ${it.cancelled_at ? `<span class="text-muted ms-1" style="font-size:0.65rem;">${it.cancelled_at}</span>` : ''}
                                </div>
                                <div class="text-end">
                                    <span class="small text-muted text-decoration-line-through">${formatVnd(it.subtotal)}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        if (typeof renderPosAiUpsellChips === 'function') renderPosAiUpsellChips();
        container.innerHTML = sessionTimeHeaderHtml + activeItemsHtml + cancelledBoxHtml;
    }

    // Staff Quick Ordering inside POS
    function filterPosMenu(cat, btn) {
        btn.parentElement.querySelectorAll('.btn').forEach(b => b.classList.remove('active', 'btn-dark'));
        btn.classList.add('active', 'btn-dark');
        document.querySelectorAll('.pos-menu-col').forEach(col => {
            col.classList.toggle('d-none', cat !== 'all' && col.getAttribute('data-cat') !== cat);
        });
    }

    function removeVietnameseTonesJs(str) {
        return String(str || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'D')
            .toLowerCase();
    }

    function searchPosMenu(q) {
        const clean = q.trim().toLowerCase();
        const cleanAscii = removeVietnameseTonesJs(clean);
        document.querySelectorAll('.pos-menu-col').forEach(col => {
            const hay = col.getAttribute('data-name') || '';
            const hayAscii = removeVietnameseTonesJs(hay);
            const matched = !clean || hay.includes(clean) || hayAscii.includes(cleanAscii);
            col.classList.toggle('d-none', !matched);
        });
    }

    function selectFirstMatchedPosDish() {
        const visibleCols = Array.from(document.querySelectorAll('.pos-menu-col:not(.d-none)'));
        if (visibleCols.length > 0) {
            const tile = visibleCols[0].querySelector('.pos-menu-tile');
            if (tile) {
                tile.click();
                const input = document.getElementById('posQuickSearchInput');
                if (input) {
                    input.value = '';
                    searchPosMenu('');
                }
            }
        }
    }

    function addPosDraftItem(menuId, nameVi, price) {
        if (posState.sold_out_ids && posState.sold_out_ids.includes(menuId)) {
            showToast('⚠️ Món này hiện đã hết hàng (86) hôm nay!');
            return;
        }
        const ex = posDraftItems.find(x => x.menu_id === menuId);
        if (ex) ex.qty += 1;
        else posDraftItems.push({ menu_id: menuId, name_vi: nameVi, price: price, qty: 1, note: '' });
        renderPosDraftItems();
    }

    function changePosDraftQty(menuId, delta) {
        const idx = posDraftItems.findIndex(x => x.menu_id === menuId);
        if (idx === -1) return;
        posDraftItems[idx].qty += delta;
        if (posDraftItems[idx].qty <= 0) posDraftItems.splice(idx, 1);
        renderPosDraftItems();
    }

    function togglePosDraftQuickModifier(menuId, modText) {
        const item = posDraftItems.find(x => Number(x.menu_id) === Number(menuId));
        if (!item) return;
        const currentParts = (item.note || '')
            .split(',')
            .map(s => s.trim())
            .filter(Boolean);
        const existingIdx = currentParts.findIndex(p => p.toLowerCase() === modText.toLowerCase());
        if (existingIdx >= 0) {
            currentParts.splice(existingIdx, 1);
        } else {
            currentParts.push(modText);
        }
        item.note = currentParts.join(', ');
        renderPosDraftItems();
    }

    function updatePosDraftItemNoteInput(menuId, val) {
        const item = posDraftItems.find(x => Number(x.menu_id) === Number(menuId));
        if (!item) return;
        item.note = val.trim();
    }

    @php
        $defaultKitchenMods = array_values(array_filter(array_map('trim', explode(',', $cms['quick_modifiers_kitchen'] ?? 'Ít cay, Không cay, Không hành, Không tỏi, Nướng kỹ, Chín kỹ, Làm gấp / Ra trước, Để sốt riêng'))));
        $defaultBarMods = array_values(array_filter(array_map('trim', explode(',', $cms['quick_modifiers_bar'] ?? 'Ướp lạnh sâu, Ít đá, Không đá, Đá để riêng, Ít ngọt, Không đường, Thêm chanh'))));
    @endphp
    const DEFAULT_KITCHEN_MODS = @json($defaultKitchenMods);
    const DEFAULT_BAR_MODS = @json($defaultBarMods);

    function renderPosDraftItems() {
        const count = posDraftItems.reduce((s, x) => s + x.qty, 0);
        const draftCountBadge = document.getElementById('draftItemsCountBadge');
        if (draftCountBadge) draftCountBadge.innerText = count;
        if (typeof renderPosAiUpsellChips === 'function') renderPosAiUpsellChips();
        const box = document.getElementById('posDraftItemsList');
        if (posDraftItems.length === 0) {
            box.innerHTML = 'Chạm vào món ở trên hoặc gõ tắt (VD: chn, ddua) để thêm món';
            return;
        }

        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        const existingItems = t?.session?.items || [];
        const kitchenMods = posState.quick_modifiers?.kitchen || DEFAULT_KITCHEN_MODS;
        const barMods = posState.quick_modifiers?.bar || DEFAULT_BAR_MODS;

        box.innerHTML = posDraftItems.map(it => {
            const alreadyInBill = existingItems.find(x => x.menu_id === it.menu_id);
            const extraBadge = alreadyInBill 
                ? `<span class="badge bg-warning text-dark py-0 ms-1" style="font-size:0.68rem;" title="Đã có ${alreadyInBill.qty} phần trên bàn — sẽ cộng dồn số lượng">Đã có ${alreadyInBill.qty}x (Cộng dồn)</span>` 
                : '';

            const catItem = (typeof POS_ALL_CATALOG !== 'undefined' ? POS_ALL_CATALOG : []).find(c => Number(c.menu_id) === Number(it.menu_id));
            const isBar = (catItem && catItem.station === 'bar');
            const modsList = isBar ? barMods : kitchenMods;
            const currentNotesLower = (it.note || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean);

            const chipsHtml = modsList.map(mod => {
                const isSelected = currentNotesLower.includes(mod.toLowerCase());
                const activeClass = isSelected ? (isBar ? 'active-bar' : 'active-kitchen') : '';
                const safeMod = mod.replace(/'/g, "\\'");
                return `<span class="quick-mod-chip ${activeClass}" onclick="togglePosDraftQuickModifier(${it.menu_id}, '${safeMod}')">${isSelected ? '✓ ' : '+ '}${mod}</span>`;
            }).join('');

            return `
            <div class="bg-white border rounded p-2 mb-2 shadow-xs">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div>
                        <span class="fw-bold text-dark">${it.name_vi}</span>
                        <span class="badge ${isBar ? 'bg-info text-dark' : 'bg-danger-subtle text-danger'} ms-1" style="font-size:0.62rem;">${isBar ? '🍹 BAR' : '🔥 BẾP'}</span>
                        ${extraBadge}
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <span class="text-danger fw-bold me-1">${formatVnd(it.price * it.qty)}</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="changePosDraftQty(${it.menu_id}, -1)">-</button>
                        <strong class="px-1">${it.qty}</strong>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="changePosDraftQty(${it.menu_id}, 1)">+</button>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-1">
                    ${chipsHtml}
                </div>
                <input type="text" class="form-control form-control-sm py-0 px-2" style="font-size:0.74rem; height:24px;"
                    placeholder="Ghi chú riêng cho món ${it.name_vi}..."
                    value="${(it.note || '').replace(/"/g, '&quot;')}"
                    oninput="updatePosDraftItemNoteInput(${it.menu_id}, this.value)">
            </div>`;
        }).join('');
    }

    function updatePosDraftPrinterBadge(val) {
        const badge = document.getElementById('posDraftPrinterBadge');
        if (!badge) return;
        if (val === 'all') {
            badge.className = 'badge bg-success';
            badge.innerText = 'Tất cả (Tự động)';
        } else if (val === 'kitchen') {
            badge.className = 'badge bg-danger';
            badge.innerText = 'Chỉ Bếp Nóng';
        } else if (val === 'bar') {
            badge.className = 'badge bg-info text-dark';
            badge.innerText = 'Chỉ Quầy Bar';
        } else {
            const select = document.getElementById('posDraftTargetPrinter');
            const selText = select ? select.options[select.selectedIndex]?.text : 'Máy in riêng';
            badge.className = 'badge bg-primary';
            badge.innerText = selText.replace(/🖨️\s*/, '').substring(0, 18);
        }
    }

    async function reprintDesktopOrderTickets(orderId) {
        if (!orderId) return;
        const paper = document.getElementById('posPaperWidth')?.value || '80mm';
        const posCsrfToken = typeof getPosCsrfToken === 'function' ? getPosCsrfToken() : (typeof POS_CSRF !== 'undefined' ? POS_CSRF : '');
        const token = getPosStaffToken();
        const res = await fetch('/bamboo/api/v1/mobile/print-jobs/reprint', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...(token ? { 'X-Bamboo-Token': token } : {}),
                'X-CSRF-TOKEN': posCsrfToken,
            },
            body: JSON.stringify({
                type: 'all_stations',
                order_id: orderId,
                paper_width: paper,
            })
        });
        const data = await res.json().catch(() => ({}));
        if (data.ok) {
            showToast(data.message || 'Đã phát lệnh in phiếu Bếp / Quầy Bar!');
            await fetchPosState(true);
        } else {
            alert(data.message || 'Không in được phiếu bếp / bar');
        }
    }

    async function submitPosDraftOrder(printTicket = true) {
        if (window._posDraftBusy) return;
        if (!selectedTableId || posDraftItems.length === 0) {
            alert('Vui lòng chọn món cần gọi thêm cho bàn!');
            return;
        }
        const paper = document.getElementById('posPaperWidth')?.value || '80mm';
        const targetPrinter = document.getElementById('posDraftTargetPrinter')?.value || 'all';
        const token = getPosStaffToken();
        const payload = {
            order_type: 'dinein',
            order_source: 'pos',
            table_id: selectedTableId,
            order_note: document.getElementById('posDraftNote')?.value || '',
            paper_width: paper,
            target_printer: targetPrinter,
            print_ticket: !!printTicket,
            items: posDraftItems
        };
        if (token) payload.token = token;

        window._posDraftBusy = true;
        const btnPrint = document.getElementById('btnPosPrintDraftOrder');
        const btnNoPrint = document.getElementById('btnPosNoPrintDraftOrder');
        if (btnPrint) btnPrint.disabled = true;
        if (btnNoPrint) btnNoPrint.disabled = true;

        try {
            const headers = {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': POS_CSRF
            };
            if (token) {
                headers['X-Bamboo-Token'] = token;
            }
            const res = await fetch('/bamboo/api/order/place', {
                method: 'POST',
                headers: headers,
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.ok) {
                posDraftItems = [];
                document.getElementById('posDraftNote').value = '';
                renderPosDraftItems();
                document.getElementById('tabBillBtn')?.click();

                // Lệnh in đã vào hàng đợi máy chủ -> LAN Relay in thẳng ra máy in (không bật hộp thoại in trình duyệt)
                if (data.print_job_ids && data.print_job_ids.length > 0) {
                    showToast(`🖨️ Đã gửi ${data.print_job_ids.length} phiếu tới máy in Bếp & Quầy Bar (#${data.print_job_ids.join(', #')})`);
                } else {
                    showToast(data.message || 'Đã ghi món vào bàn!');
                }
                await fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi khi in phiếu');
            }
        } catch (err) {
            // Queue offline if internet drops
            const q = JSON.parse(localStorage.getItem('bamboo_offline_orders') || '[]');
            q.push(payload);
            localStorage.setItem('bamboo_offline_orders', JSON.stringify(q));
            posDraftItems = [];
            renderPosDraftItems();
            alert('Đang mất mạng: Đã lưu đơn vào hàng đợi Offline của máy POS!');
        } finally {
            window._posDraftBusy = false;
            if (btnPrint) btnPrint.disabled = false;
            if (btnNoPrint) btnNoPrint.disabled = false;
        }
    }

    async function ackServiceCall(callId) {
        await fetch('/bamboo/api/pos/action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': POS_CSRF },
            body: JSON.stringify({ action: 'acknowledge_call', call_id: callId })
        });
        fetchPosState();
    }

    async function acknowledgeTableAttention() {
        if (!selectedTableId) return;
        await fetch('/bamboo/api/pos/action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': POS_CSRF },
            body: JSON.stringify({ action: 'clear_attention', table_id: selectedTableId })
        });
        fetchPosState();
    }

    function openCancelItemModal(orderMenuId, dishName, currentQty, unitPrice) {
        document.getElementById('cancelOrderMenuId').value = orderMenuId;
        document.getElementById('cancelDishMaxQty').value = currentQty;
        document.getElementById('cancelDishName').innerText = dishName;
        document.getElementById('cancelDishQtyText').innerText = currentQty + 'x';

        const qtyInput = document.getElementById('cancelDishQtyInput');
        qtyInput.value = currentQty;
        qtyInput.max = currentQty;
        qtyInput.min = 1;

        document.getElementById('cancelDishReasonInput').value = 'Khách đổi ý / Đổi món khác';

        const modal = new bootstrap.Modal(document.getElementById('posCancelItemModal'));
        modal.show();
    }

    function setCancelReason(reason) {
        document.getElementById('cancelDishReasonInput').value = reason;
    }

    async function submitCancelOrderItem() {
        const orderMenuId = document.getElementById('cancelOrderMenuId').value;
        const maxQty = parseInt(document.getElementById('cancelDishMaxQty').value) || 1;
        const qty = parseInt(document.getElementById('cancelDishQtyInput').value) || 1;
        const reason = (document.getElementById('cancelDishReasonInput').value || '').trim();

        if (!reason) {
            alert('Vui lòng chọn hoặc nhập lý do hủy món để Bếp/Bar và Quản lý nắm rõ!');
            return;
        }

        if (qty <= 0 || qty > maxQty) {
            alert('Số lượng hủy không hợp lệ (từ 1 đến ' + maxQty + ')!');
            return;
        }

        const btn = document.getElementById('btnConfirmCancelItem');
        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang hủy & in phiếu...';

        try {
            const res = await fetch('/bamboo/api/pos/action', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': POS_CSRF },
                body: JSON.stringify({
                    action: 'cancel_item',
                    table_id: selectedTableId,
                    order_menu_id: orderMenuId,
                    qty: qty,
                    reason: reason
                })
            });
            const data = await res.json();
            if (data.ok) {
                showToast('✅ ' + (data.message || 'Đã hủy món và gửi lệnh in dừng chế biến tới Bếp/Bar!'));
                const modalEl = document.getElementById('posCancelItemModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
                fetchPosState();
            } else {
                alert('Lỗi: ' + (data.message || 'Không thể hủy món!'));
            }
        } catch (err) {
            alert('Lỗi kết nối khi hủy món: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = origText;
        }
    }

    let deskCustomStationManual = false;
    function isServiceKeywordName(raw) {
        if (!raw) return false;
        return /(?:^|[^\p{L}])(?:ghế|sunbed|sup|massage|khăn)(?:$|[^\p{L}])/iu.test(raw);
    }
    function autoDetectDeskCustomStation(val) {
        if (deskCustomStationManual) return;
        const sel = document.getElementById('customDishStation');
        if (!sel) return;
        sel.value = isServiceKeywordName(val) ? 'none' : 'kitchen';
    }

    function openCustomDishModal() {
        if (!selectedTableId) {
            alert('Vui lòng chọn bàn ăn trước khi thêm món!');
            return;
        }
        deskCustomStationManual = false;
        document.getElementById('customDishName').value = '';
        document.getElementById('customDishPrice').value = '';
        document.getElementById('customDishQty').value = '1';
        document.getElementById('customDishStation').value = 'kitchen';
        document.getElementById('customDishNote').value = '';

        const modal = new bootstrap.Modal(document.getElementById('posCustomItemModal'));
        modal.show();
    }

    async function submitCustomDish() {
        if (!selectedTableId) {
            alert('Vui lòng chọn bàn ăn trước!');
            return;
        }
        const name = (document.getElementById('customDishName').value || '').trim();
        const price = parseFloat(document.getElementById('customDishPrice').value) || 0;
        const qty = parseInt(document.getElementById('customDishQty').value) || 1;
        const station = document.getElementById('customDishStation').value || 'kitchen';
        const note = (document.getElementById('customDishNote').value || '').trim();

        if (!name) {
            alert('Vui lòng nhập tên món / đồ uống hoặc phụ thu ngoài menu!');
            return;
        }
        if (price < 0) {
            alert('Đơn giá không được âm!');
            return;
        }

        try {
            const res = await fetch('/bamboo/api/pos/action', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': POS_CSRF },
                body: JSON.stringify({
                    action: 'add_custom_item',
                    table_id: selectedTableId,
                    name: name,
                    price: price,
                    qty: qty,
                    station: station,
                    station_manual: Boolean(deskCustomStationManual),
                    note: note
                })
            });
            const data = await res.json();
            if (data.ok) {
                showToast('✅ ' + (data.message || 'Đã thêm món ngoài menu và in phiếu chế biến!'));
                const modalEl = document.getElementById('posCustomItemModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
                fetchPosState();
            } else {
                alert('Lỗi: ' + (data.message || 'Không thể thêm món ngoài menu!'));
            }
        } catch (err) {
            alert('Lỗi kết nối: ' + err.message);
        }
    }

    async function removePosOrderItem(orderMenuId) {
        openCancelItemModal(orderMenuId, 'Món ăn', 1, 0);
    }

    async function promptPosDiscount() {
        const val = prompt('Nhập mức giảm giá (Nhập số <= 100 để giảm theo %, hoặc nhập số tiền VNĐ như 50000):', '0');
        if (val === null) return;
        const num = parseFloat(val) || 0;
        const type = num <= 100 ? 'percent' : 'amount';
        await fetch('/bamboo/api/pos/action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': POS_CSRF },
            body: JSON.stringify({
                action: 'apply_discount',
                table_id: selectedTableId,
                discount_type: type,
                discount_value: num
            })
        });
        fetchPosState();
    }

    function openTransferTableModal() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) {
            alert('Bàn này chưa có hóa đơn mở để chuyển/gộp!');
            return;
        }
        new bootstrap.Modal(document.getElementById('transferTableModal')).show();
    }

    async function submitTransferTable() {
        const targetId = parseInt(document.getElementById('targetTransferTableSelect').value);
        const res = await fetch('/bamboo/api/pos/action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': POS_CSRF },
            body: JSON.stringify({
                action: 'transfer_table',
                table_id: selectedTableId,
                target_table_id: targetId
            })
        });
        const data = await res.json();
        if (data.ok) {
            bootstrap.Modal.getInstance(document.getElementById('transferTableModal'))?.hide();
            selectedTableId = targetId;
            fetchPosState();
        } else {
            alert(data.message || 'Lỗi chuyển bàn');
        }
    }

    // ==========================================
    // SMART MERGE TABLES JAVASCRIPT
    // ==========================================
    function openMergeTablesModal() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t) {
            alert('Vui lòng chọn bàn chính nhận gộp trước!');
            return;
        }
        document.getElementById('mergeTargetTableLabel').innerText = `${t.name} (${t.zone_name})`;

        const otherOccupied = (posState.tables || []).filter(x => x.id !== selectedTableId && x.session);
        const listBody = document.getElementById('mergeSourceTablesList');
        if (otherOccupied.length === 0) {
            listBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">Không có bàn nào khác đang có khách để ghép vào ${t.name}.</td></tr>`;
            document.getElementById('mergeSelectedCount').innerText = '0 bàn';
            document.getElementById('mergeSourcesTotal').innerText = '0 ₫';
            document.getElementById('mergeEstGrandTotal').innerText = (t.session ? formatVnd(t.session.total_amount) : '0 ₫');
        } else {
            listBody.innerHTML = otherOccupied.map(ot => {
                const s = ot.session;
                const itemsCount = (s.items || []).reduce((acc, it) => acc + (it.qty || 1), 0);
                return `
                    <tr>
                        <td class="text-center">
                            <input class="form-check-input merge-source-cb" type="checkbox" value="${ot.id}" data-total="${s.total_amount || 0}" onchange="recalcMergeTotals()">
                        </td>
                        <td><strong class="text-dark">${ot.name}</strong></td>
                        <td><span class="badge bg-secondary-subtle text-secondary">${ot.zone_name}</span></td>
                        <td><span class="badge bg-info-subtle text-info">${itemsCount} món</span></td>
                        <td class="text-end fw-bold text-dark">${formatVnd(s.total_amount || 0)}</td>
                    </tr>
                `;
            }).join('');
            recalcMergeTotals();
        }

        new bootstrap.Modal(document.getElementById('mergeTablesModal')).show();
    }

    function recalcMergeTotals() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        const curTotal = (t && t.session) ? (t.session.total_amount || 0) : 0;
        let selectedCount = 0;
        let sourcesTotal = 0;

        document.querySelectorAll('.merge-source-cb:checked').forEach(cb => {
            selectedCount++;
            sourcesTotal += parseFloat(cb.getAttribute('data-total') || 0);
        });

        document.getElementById('mergeSelectedCount').innerText = `${selectedCount} bàn`;
        document.getElementById('mergeSourcesTotal').innerText = formatVnd(sourcesTotal);
        document.getElementById('mergeEstGrandTotal').innerText = formatVnd(curTotal + sourcesTotal);
    }

    async function submitMergeTables() {
        const checkedCbs = Array.from(document.querySelectorAll('.merge-source-cb:checked'));
        if (checkedCbs.length === 0) {
            alert('Vui lòng chọn ít nhất một bàn phụ để ghép vào bàn chính!');
            return;
        }
        const sourceIds = checkedCbs.map(cb => parseInt(cb.value));

        if (!confirm(`Xác nhận ghép ${sourceIds.length} bàn vào bàn chính? Tất cả món sẽ được gộp chung vào 1 hóa đơn.`)) {
            return;
        }

        try {
            const res = await fetch('/bamboo/api/pos/action', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': POS_CSRF },
                body: JSON.stringify({
                    action: 'merge_tables',
                    target_table_id: selectedTableId,
                    source_table_ids: sourceIds
                })
            });
            const data = await res.json();
            if (data.ok) {
                bootstrap.Modal.getInstance(document.getElementById('mergeTablesModal'))?.hide();
                alert(data.message || 'Đã ghép bàn thành công!');
                fetchPosState();
            } else {
                alert(data.message || 'Lỗi ghép bàn!');
            }
        } catch (e) {
            alert('Lỗi kết nối khi ghép bàn: ' + e.message);
        }
    }

    // ==========================================
    // CANCEL / CLOSE TABLE JAVASCRIPT
    // ==========================================
    function openCancelTableModal() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) {
            alert('Bàn này đang trống, không có phiên mở để hủy!');
            return;
        }
        document.getElementById('cancelTableModalTitle').innerText = `${t.name} (${t.zone_name})`;
        const itemsCount = (t.session.items || []).reduce((acc, it) => acc + (it.qty || 1), 0);
        document.getElementById('cancelTableItemsCount').innerText = `${itemsCount} món`;
        document.getElementById('cancelTableTotalAmount').innerText = formatVnd(t.session.total_amount || 0);
        document.getElementById('cancelTableReasonPreset').value = 'Nhân viên bấm nhầm số bàn';
        document.getElementById('cancelTableCustomReason').value = '';
        new bootstrap.Modal(document.getElementById('posCancelTableModal')).show();
    }

    function toggleCustomCancelReason(val) {
        const txt = document.getElementById('cancelTableCustomReason');
        if (val === 'other') {
            txt.focus();
        }
    }

    async function confirmCancelTable() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) return;
        
        const preset = document.getElementById('cancelTableReasonPreset').value;
        const custom = document.getElementById('cancelTableCustomReason').value.trim();
        const reason = (preset === 'other' || custom) ? (custom || preset) : preset;
        
        if (!confirm(`Bạn có chắc chắn muốn HỦY TOÀN BỘ BÀN ${t.name}? Bàn sẽ trở về trạng thái trống!`)) {
            return;
        }

        const btn = document.getElementById('btnConfirmCancelTable');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang hủy bàn...';

        try {
            const token = getPosStaffToken();
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getPosCsrfToken()
            };
            if (token) {
                headers['Authorization'] = 'Bearer ' + token;
                headers['X-Bamboo-Token'] = token;
            }
            const res = await fetch('/bamboo/api/pos/action', {
                method: 'POST',
                headers: headers,
                body: JSON.stringify({
                    action: 'cancel_table',
                    table_id: selectedTableId,
                    reason: reason
                })
            });
            const data = await res.json();
            if (data.ok) {
                bootstrap.Modal.getInstance(document.getElementById('posCancelTableModal'))?.hide();
                showToast('✅ ' + (data.message || `Đã hủy bàn ${t.name} thành công!`));
                fetchPosState();
            } else {
                alert(data.message || 'Lỗi khi hủy bàn');
            }
        } catch (err) {
            alert('Lỗi kết nối: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-ban me-1"></i> XÁC NHẬN HỦY BÀN';
        }
    }

    // ==========================================
    // SMART SPLIT BILL JAVASCRIPT
    // ==========================================
    let currentSplitTable = null;
    let splitItemQuantities = {};

    function openSplitBillModal() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) {
            alert('Bàn này chưa có hóa đơn mở để tách!');
            return;
        }
        currentSplitTable = t;
        splitItemQuantities = {};

        document.getElementById('splitModalTableTitle').innerText = `${t.name} (${t.zone_name})`;

        renderSplitItemsList();
        populateSplitTargetTables();
        toggleSplitDestOptions();

        document.getElementById('splitEqualTotalDisplay').innerText = formatVnd(t.session.total_amount);
        const existingSplit = t.session.split_data;
        if (existingSplit && existingSplit.parts && existingSplit.parts.length > 0) {
            renderEqualSplitParts(existingSplit.parts.length, existingSplit.parts);
        } else {
            selectSplitCount(2);
        }

        new bootstrap.Modal(document.getElementById('splitBillModal')).show();
    }

    function renderSplitItemsList() {
        const items = currentSplitTable?.session?.items || [];
        const tbody = document.getElementById('splitItemsTableBody');
        if (items.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">Bàn chưa có món ăn nào để tách!</td></tr>`;
            updateSplitCalculations();
            return;
        }

        tbody.innerHTML = items.map(it => {
            const mId = it.menu_id;
            const maxQty = it.qty || 1;
            const curSplit = splitItemQuantities[mId] || 0;
            const price = it.price || 0;
            const splitSub = curSplit * price;

            return `
                <tr>
                    <td>
                        <strong class="text-dark">${it.name}</strong>
                        ${it.note ? `<div class="small text-muted fst-italic">${it.note}</div>` : ''}
                    </td>
                    <td class="text-center"><span class="badge bg-secondary-subtle text-secondary fs-6">${maxQty}</span></td>
                    <td class="text-end text-muted small">${formatVnd(price)}</td>
                    <td class="text-center">
                        <div class="input-group input-group-sm justify-content-center" style="max-width: 130px; margin: 0 auto;">
                            <button type="button" class="btn btn-outline-secondary" onclick="adjustSplitItemQty(${mId}, -1, ${maxQty})">-</button>
                            <input type="text" class="form-control text-center fw-bold split-qty-input" id="splitQty_${mId}" value="${curSplit}" readonly>
                            <button type="button" class="btn btn-outline-primary" onclick="adjustSplitItemQty(${mId}, 1, ${maxQty})">+</button>
                        </div>
                    </td>
                    <td class="text-end fw-bold text-success" id="splitItemSub_${mId}">${formatVnd(splitSub)}</td>
                </tr>
            `;
        }).join('');

        updateSplitCalculations();
    }

    function adjustSplitItemQty(menuId, delta, maxQty) {
        let cur = splitItemQuantities[menuId] || 0;
        cur = Math.max(0, Math.min(maxQty, cur + delta));
        splitItemQuantities[menuId] = cur;

        const input = document.getElementById(`splitQty_${menuId}`);
        if (input) input.value = cur;

        const item = (currentSplitTable?.session?.items || []).find(x => x.menu_id === menuId);
        if (item) {
            const subEl = document.getElementById(`splitItemSub_${menuId}`);
            if (subEl) subEl.innerText = formatVnd(cur * (item.price || 0));
        }

        updateSplitCalculations();
    }

    function updateSplitCalculations() {
        const items = currentSplitTable?.session?.items || [];
        let newBillSub = 0;
        let origTotal = currentSplitTable?.session?.subtotal || 0;

        items.forEach(it => {
            const splitQty = splitItemQuantities[it.menu_id] || 0;
            newBillSub += splitQty * (it.price || 0);
        });

        const remainingSrcSub = Math.max(0, origTotal - newBillSub);

        document.getElementById('splitNewBillSubtotal').innerText = formatVnd(newBillSub);
        document.getElementById('splitRemainingSrcSubtotal').innerText = formatVnd(remainingSrcSub);
        document.getElementById('splitTotalCheck').innerText = formatVnd(origTotal);
    }

    function toggleSplitDestOptions() {
        const isTable = document.getElementById('splitDestOtherTable')?.checked;
        const isPayNow = document.getElementById('splitDestPayNow')?.checked;
        const wrapTable = document.getElementById('splitTargetTableWrap');
        const wrapPayNow = document.getElementById('splitPayNowMethodWrap');
        const submitBtn = document.getElementById('splitSubmitBtn');

        if (wrapTable) wrapTable.style.display = isTable ? 'block' : 'none';
        if (wrapPayNow) wrapPayNow.style.display = isPayNow ? 'block' : 'none';

        if (submitBtn) {
            if (isPayNow) {
                submitBtn.innerHTML = '<i class="fa-solid fa-receipt me-1"></i> THU TIỀN VÀ IN HÓA ĐƠN TÁCH NGAY';
                submitBtn.className = 'btn btn-success btn-lg fw-bold w-100 shadow-sm';
            } else if (isTable) {
                submitBtn.innerHTML = '<i class="fa-solid fa-right-left me-1"></i> CHUYỂN MÓN SANG BÀN ĐÃ CHỌN';
                submitBtn.className = 'btn btn-warning btn-lg fw-bold text-dark w-100 shadow-sm';
            } else {
                submitBtn.innerHTML = '<i class="fa-solid fa-scissors me-1"></i> TẠO PHIẾU PHỤ TẠI BÀN';
                submitBtn.className = 'btn btn-primary btn-lg fw-bold w-100 shadow-sm';
            }
        }
    }

    function selectAllSplitItems(select) {
        const items = currentSplitTable?.session?.items || [];
        items.forEach(it => {
            splitItemQuantities[it.menu_id] = select ? (it.qty || 1) : 0;
            const input = document.getElementById(`splitQty_${it.menu_id}`);
            if (input) input.value = splitItemQuantities[it.menu_id];
            const subEl = document.getElementById(`splitItemSub_${it.menu_id}`);
            if (subEl) subEl.innerText = formatVnd(splitItemQuantities[it.menu_id] * (it.price || 0));
        });
        updateSplitCalculations();
    }

    async function resetSplitBill() {
        if (!confirm('Bạn có chắc chắn muốn HỦY CHIA BILL và khôi phục về hóa đơn đơn nhất của bàn?')) return;
        try {
            const data = await callPosApi({
                action: 'reset_split_bill',
                table_id: selectedTableId
            });
            if (data.ok) {
                showToast('🔄 ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('splitBillModal'))?.hide();
                fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi khi hủy chia bill');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    function populateSplitTargetTables() {
        const select = document.getElementById('splitTargetTableSelect');
        const availableTables = (posState.tables || []).filter(x => x.id !== selectedTableId && x.status === 'available');
        if (availableTables.length === 0) {
            select.innerHTML = `<option value="0">Không có bàn trống khác (Vui lòng chọn Tạo hóa đơn phụ)</option>`;
        } else {
            select.innerHTML = availableTables.map(t => `<option value="${t.id}">${t.name} (${t.zone_name})</option>`).join('');
        }
    }

    async function submitSplitByItems() {
        const itemsToSplit = [];
        for (const [mId, qty] of Object.entries(splitItemQuantities)) {
            if (qty > 0) {
                itemsToSplit.push({ menu_id: parseInt(mId), qty: qty });
            }
        }

        if (itemsToSplit.length === 0) {
            alert('Vui lòng chọn số lượng ít nhất một món muốn tách ra!');
            return;
        }

        const isPayNow = document.getElementById('splitDestPayNow')?.checked;
        const isTable = document.getElementById('splitDestOtherTable')?.checked;

        if (isPayNow) {
            const payMethod = document.querySelector('input[name="splitPayMethod"]:checked')?.value || 'cod';
            if (!confirm(`Xác nhận thu tiền và in hóa đơn riêng cho các món đã chọn?`)) return;

            try {
                const data = await callPosApi({
                    action: 'split_and_pay_items',
                    source_table_id: selectedTableId,
                    split_items: itemsToSplit,
                    payment_method: payMethod
                });
                if (data.ok) {
                    bootstrap.Modal.getInstance(document.getElementById('splitBillModal'))?.hide();
                    showToast('✅ ' + data.message + ' — Đã gửi lệnh in tới máy in LAN (192.168.1.199)!');
                    fetchPosState(true);
                } else {
                    alert(data.message || 'Lỗi thanh toán tách!');
                }
            } catch (e) {
                alert('Lỗi kết nối khi thanh toán tách: ' + e.message);
            }
            return;
        }

        const targetTableId = isTable ? parseInt(document.getElementById('splitTargetTableSelect').value) : 0;
        if (isTable && (!targetTableId || targetTableId === 0)) {
            alert('Vui lòng chọn bàn nhận món!');
            return;
        }

        try {
            const data = await callPosApi({
                action: 'split_bill_by_items',
                source_table_id: selectedTableId,
                target_table_id: targetTableId,
                split_items: itemsToSplit
            });
            if (data.ok) {
                bootstrap.Modal.getInstance(document.getElementById('splitBillModal'))?.hide();
                showToast('✂️ ' + (data.message || 'Đã tách món thành công!'));
                fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi tách bill!');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tách bill: ' + e.message);
        }
    }

    async function selectSplitCount(count) {
        count = parseInt(count) || 2;
        if (count < 2) count = 2;
        document.getElementById('splitCountCustomInput').value = count;

        try {
            const data = await callPosApi({
                action: 'split_bill_equally',
                table_id: selectedTableId,
                split_count: count
            });
            if (data.ok && data.split_data) {
                renderEqualSplitParts(count, data.split_data.parts);
            }
        } catch (e) {
            console.error('Error generating equal split:', e);
        }
    }

    function renderEqualSplitParts(count, parts) {
        document.getElementById('splitPartsCountBadge').innerText = count;
        const container = document.getElementById('splitPartsListContainer');
        if (!parts || parts.length === 0) {
            container.innerHTML = `<div class="text-center text-muted py-4">Chưa có phần chia nào.</div>`;
            return;
        }

        const paidParts = parts.filter(p => !!p.is_paid);
        const paidCount = paidParts.length;
        const totalAmount = parts.reduce((sum, p) => sum + (parseFloat(p.amount) || 0), 0);
        const paidAmount = paidParts.reduce((sum, p) => sum + (parseFloat(p.amount) || 0), 0);
        const percent = totalAmount > 0 ? Math.round((paidAmount / totalAmount) * 100) : 0;

        document.getElementById('splitPerPersonBadge').innerText = `${parts[0].formatted_amount} / người`;

        const sessId = currentSplitTable?.session?.id;
        const lang = document.getElementById('posReceiptLang')?.value || 'vi';

        let headerHtml = `
            <div class="p-2 mb-2 bg-light rounded-3 border">
                <div class="d-flex justify-content-between small fw-bold mb-1">
                    <span>Tiến độ thanh toán:</span>
                    <span class="${paidCount === count ? 'text-success' : 'text-primary'}">${paidCount}/${count} người (${formatVnd(paidAmount)} / ${formatVnd(totalAmount)})</span>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar ${paidCount === count ? 'bg-success' : 'bg-primary'}" role="progressbar" style="width: ${percent}%;"></div>
                </div>
            </div>
        `;

        if (paidCount === count) {
            headerHtml += `
                <div class="alert alert-success border-2 shadow-sm d-flex justify-content-between align-items-center p-3 mb-2">
                    <div>
                        <div class="fw-bold fs-6"><i class="fa-solid fa-circle-check text-success me-2"></i>TẤT CẢ CÁC PHẦN ĐÃ THANH TOÁN ĐỦ!</div>
                        <small class="text-muted">Tổng ${count} phần đã thu tiền xong. Bấm để đóng bàn.</small>
                    </div>
                    <button type="button" class="btn btn-success fw-bold px-3 shadow-sm" onclick="bootstrap.Modal.getInstance(document.getElementById('splitBillModal'))?.hide(); openPosCheckoutModal();">
                        <i class="fa-solid fa-flag-checkered me-1"></i> ĐÓNG BÀN
                    </button>
                </div>
            `;
        }

        const partsListHtml = parts.map(p => {
            const isPaid = !!p.is_paid;
            return `
                <div class="card p-3 border ${isPaid ? 'border-success bg-success-subtle' : 'border-secondary-subtle bg-white'} rounded-3 shadow-sm mb-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge ${isPaid ? 'bg-success' : 'bg-dark'} fs-6">Phần ${p.part_number}/${count}</span>
                                <strong class="fs-5 ${isPaid ? 'text-success text-decoration-line-through' : 'text-danger'}">${p.formatted_amount}</strong>
                                ${isPaid ? `<span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Đã thanh toán (${p.paid_method || 'TM'})</span>` : `<span class="badge bg-warning text-dark">Chờ thanh toán</span>`}
                            </div>
                            <small class="text-muted">Nội dung CK: <code>${p.memo}</code></small>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="showSplitQrModal('${p.vietqr_url}', 'Phần ${p.part_number}', '${p.formatted_amount}', '${p.memo}')" title="Hiển thị mã VietQR phần này">
                                <i class="fa-solid fa-qrcode me-1"></i>VietQR
                            </button>
                            <a href="/pos/print/receipt/${sessId}?split_part=${p.part_number}&lang=${lang}&autoprint=1" target="_blank" class="btn btn-sm btn-outline-secondary" title="In phiếu tạm tính cho khách này">
                                <i class="fa-solid fa-print me-1"></i>In Phiếu
                            </a>
                            ${!isPaid ? `
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-success fw-bold" onclick="markSplitPaid(${p.part_number}, 'cash')"><i class="fa-solid fa-money-bill me-1"></i>Tiền mặt</button>
                                    <button type="button" class="btn btn-info text-white fw-bold" onclick="markSplitPaid(${p.part_number}, 'bank')"><i class="fa-solid fa-building-columns me-1"></i>CK</button>
                                    <button type="button" class="btn btn-warning fw-bold text-dark" onclick="markSplitPaid(${p.part_number}, 'card')"><i class="fa-solid fa-credit-card me-1"></i>Thẻ</button>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        container.innerHTML = headerHtml + partsListHtml;
    }

    async function markSplitPaid(partNumber, method) {
        try {
            const data = await callPosApi({
                action: 'mark_split_part_paid',
                table_id: selectedTableId,
                part_number: partNumber,
                payment_method: method
            });
            if (data.ok && data.split_data) {
                renderEqualSplitParts(data.split_data.split_count, data.split_data.parts);
                if (data.all_parts_paid) {
                    showToast('🎉 ' + data.message);
                }
            }
        } catch (e) {
            alert('Lỗi cập nhật thanh toán phần: ' + e.message);
        }
    }

    function showSplitQrModal(qrUrl, partLabel, amountFormatted, memo) {
        const modalHtml = `
            <div class="modal fade" id="splitQrPopupModal" tabindex="-1">
                <div class="modal-dialog modal-sm modal-dialog-centered">
                    <div class="modal-content shadow-lg text-center p-3 rounded-4">
                        <div class="modal-header border-0 pb-0 justify-content-end">
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body pt-0">
                            <h5 class="fw-bold text-dark mb-1">${partLabel}</h5>
                            <div class="h3 fw-bold text-danger mb-2">${amountFormatted}</div>
                            <img src="${qrUrl}" alt="VietQR" class="img-fluid rounded-3 border p-1 shadow-sm mb-2" style="max-height: 260px;">
                            <div class="small text-muted">Quét bằng ứng dụng ngân hàng bất kỳ</div>
                            <div class="small fw-bold text-dark mt-1">Nội dung: ${memo}</div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        const existing = document.getElementById('splitQrPopupModal');
        if (existing) existing.remove();
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        const modal = new bootstrap.Modal(document.getElementById('splitQrPopupModal'));
        modal.show();
    }

    // Universal Print Engine for Web POS (Laptop / Desktop / Chrome / Edge)
    function executeBambooPrint(rawUrl, title = 'Phiếu In') {
        if (!rawUrl) return;
        let url = rawUrl;
        if (!url.includes('autoprint=')) {
            url += (url.includes('?') ? '&' : '?') + 'autoprint=1';
        }

        // Method 1: Dedicated print popup window (guarantees browser print dialog fires synchronously and reliably)
        let printWin = null;
        try {
            printWin = window.open(url, 'bambooPrintWindow', 'width=460,height=760,menubar=no,toolbar=no,location=no,status=no,resizable=yes,scrollbars=yes');
            if (printWin) {
                printWin.focus();
            }
        } catch (e) {
            console.warn('Popup print window error:', e);
        }

        // Method 2: Hidden iframe silent/seamless print (fallback for Chrome kiosk printing)
        try {
            let iframe = document.getElementById('bambooPrintIframe');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'bambooPrintIframe';
                iframe.style.position = 'fixed';
                iframe.style.right = '0';
                iframe.style.bottom = '0';
                iframe.style.width = '1px';
                iframe.style.height = '1px';
                iframe.style.opacity = '0.01';
                iframe.style.border = '0';
                iframe.style.zIndex = '-9999';
                document.body.appendChild(iframe);
            }
            iframe.src = url;
        } catch (e) {
            console.warn('Iframe print error:', e);
        }

        // Display interactive toast with 1-click fallback button
        showToast(`
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span>🖨️ <strong>Đang in ${title}...</strong></span>
                <a href="${url}" target="_blank" class="btn btn-sm btn-light text-dark fw-bold px-2 py-1 shadow-sm" style="font-size:11px; text-decoration:none;">
                    <i class="fa-solid fa-print me-1"></i>Bấm để In
                </a>
            </div>
        `, 6000);
    }

    let deskPrintBillLang = 'vi';
    let deskPrintBillMethod = null;
    let deskCheckoutMethod = null;

    function buildDeskCashSuggestions(totalAmt) {
        const amt = Math.max(0, Math.round(Number(totalAmt || 0)));
        const out = [amt];
        if (amt <= 0) return out;
        const step100 = Math.ceil((amt + 1) / 100000) * 100000;
        const step500 = Math.ceil((amt + 1) / 500000) * 500000;
        const step1000 = Math.ceil((amt + 1) / 1000000) * 1000000;
        for (const cand of [step100, step500, step1000, step1000 + 500000]) {
            if (cand > amt && !out.includes(cand)) out.push(cand);
            if (out.length >= 4) break;
        }
        return out;
    }

    function printCurrentTableProforma() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) {
            alert('Bàn chưa có hóa đơn tạm tính!');
            return;
        }
        const sess = t.session;
        document.getElementById('deskPrintBillMeta').innerText = `${t.name} · ${t.zone_name || 'Nhà Hàng'} · ${sess.guest_count || 2} khách`;
        document.getElementById('deskPrintBillTotal').innerText = formatVnd(sess.total_amount);
        document.getElementById('deskPrintBillSource').innerText = sess.resolved_bill_source ? `theo đặt bàn #${sess.resolved_bill_source}` : '';

        selectDeskPrintBillLang(sess.resolved_bill_lang || sess.bill_lang || 'vi');
        selectDeskPrintBillMethod(null);
        new bootstrap.Modal(document.getElementById('posPrintBillModal')).show();
    }

    function selectDeskPrintBillLang(lang) {
        deskPrintBillLang = lang || 'vi';
        document.querySelectorAll('#deskPrintBillLangGrid .ag-desk-lang-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.lang === deskPrintBillLang);
        });
        syncReceiptLang(deskPrintBillLang);
    }

    function selectDeskPrintBillMethod(method) {
        deskPrintBillMethod = method || null;
        document.querySelectorAll('#deskPrintBillPayGrid .ag-desk-pay-tall').forEach(btn => {
            btn.classList.toggle('active', deskPrintBillMethod !== null && btn.dataset.method === deskPrintBillMethod);
        });
        const cta = document.getElementById('btnConfirmDeskPrintBill');
        if (cta) {
            const ok = deskPrintBillMethod !== null;
            cta.disabled = !ok;
            cta.classList.toggle('is-disabled', !ok);
        }
    }

    async function confirmDeskPrintBill() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session || !deskPrintBillMethod) return;
        const paper = document.getElementById('posPaperWidth')?.value || '80mm';
        const curLang = deskPrintBillLang || 'vi';
        showToast('⏳ Đang chuẩn bị in bill ' + t.name + '...');

        let printWin = null;
        try {
            printWin = window.open('about:blank', 'bambooPrintWindow', 'width=460,height=760,menubar=no,toolbar=no,location=no,status=no,resizable=yes,scrollbars=yes');
        } catch (e) {}

        try {
            const token = getPosStaffToken();
            const res = await fetch('/bamboo/api/pos/action', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(token ? { 'X-Bamboo-Token': token } : {}),
                    'X-CSRF-TOKEN': getPosCsrfToken(),
                },
                body: JSON.stringify({
                    action: 'print_proforma',
                    table_id: selectedTableId,
                    paper_width: paper,
                    lang: curLang,
                    payment_method: deskPrintBillMethod
                })
            });
            const data = await res.json();
            if (data.ok) {
                t.session.bill_lang = data.bill_lang || curLang;
                t.session.resolved_bill_lang = t.session.bill_lang;
                t.session.payment_method = data.payment_method || deskPrintBillMethod;
                t.session.bill_printed_at_hm = data.bill_printed_at_hm || new Date().toTimeString().slice(0, 5);
                bootstrap.Modal.getInstance(document.getElementById('posPrintBillModal'))?.hide();
                const printUrl = data.receipt_url || `/pos/print/receipt/${t.session.id}?paper=${paper}&lang=${curLang}`;
                if (printWin && !printWin.closed) {
                    printWin.location.href = printUrl + (printUrl.includes('?') ? '&' : '?') + 'autoprint=1';
                } else {
                    executeBambooPrint(printUrl, `In Bill ${t.name}`);
                }
                fetchPosState(true);
            } else {
                if (printWin && !printWin.closed) printWin.close();
                alert(data.message || 'Lỗi gửi lệnh in');
            }
        } catch (e) {
            if (printWin && !printWin.closed) printWin.close();
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    function openCheckoutModal() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) {
            alert('Bàn hiện tại chưa có hóa đơn cần thanh toán!');
            return;
        }
        const sess = t.session;
        const billLang = sess.resolved_bill_lang || sess.bill_lang || 'vi';
        const printedMethod = (sess.bill_printed_at_hm && sess.payment_method) ? sess.payment_method : null;

        document.getElementById('checkoutModalTableName').innerText = printedMethod
            ? `${t.name} · đã in tạm tính ${sess.bill_printed_at_hm} (${billLang.toUpperCase()})`
            : `${t.name} · chưa in tạm tính`;
        document.getElementById('checkoutModalTotal').innerText = formatVnd(sess.total_amount);
        document.getElementById('deskCheckoutPaySubnote').innerText = printedMethod
            ? 'đã chọn khi in tạm tính · đổi được'
            : 'chọn cách trả để đóng bàn';

        const memo = sess.vietqr_memo || ('BAMBOO ' + (t.table_code || 'BAN').toUpperCase().replace(/-/g, ' '));
        document.getElementById('deskCheckoutQrMemo').innerText = memo;
        document.getElementById('checkoutVietQrImg').src = sess.vietqr_url || '';
        if (document.getElementById('checkoutVietQrHolder')) {
            const bBank = sess.vietqr_bank || 'ICB';
            const bAcc = sess.vietqr_account || '106877259008';
            const bHold = sess.vietqr_holder || 'TA NGOC THU';
            document.getElementById('checkoutVietQrHolder').innerText = `${bBank} · ${bAcc} (${bHold})`;
        }

        const pills = buildDeskCashSuggestions(sess.total_amount);
        document.getElementById('deskCashQuickPills').innerHTML = pills.map(v => `
            <button type="button" class="ag-desk-cash-pill" data-val="${v}" onclick="setQuickCash(${v})">${v === Math.round(sess.total_amount) ? 'Đưa đủ' : Number(v).toLocaleString('vi-VN')}</button>
        `).join('');

        setQuickCash(Math.round(sess.total_amount));
        syncReceiptLang(billLang);

        const deposit = parseFloat(sess.deposit_amount || 0);
        const depBox = document.getElementById('checkoutDepositDeductionBox');
        if (depBox) {
            if (deposit > 0) {
                depBox.classList.remove('d-none');
                document.getElementById('checkoutDepositDeductionAmount').innerText = '-' + formatVnd(deposit);
            } else {
                depBox.classList.add('d-none');
            }
        }

        document.getElementById('deskQrCollapse')?.classList.add('d-none');
        selectDeskCheckoutMethod(printedMethod);
        new bootstrap.Modal(document.getElementById('posCheckoutModal')).show();
    }

    function selectDeskCheckoutMethod(method) {
        deskCheckoutMethod = method || null;
        document.querySelectorAll('#deskCheckoutPayGrid .ag-desk-pay-short').forEach(btn => {
            const isSel = deskCheckoutMethod !== null && btn.dataset.method === deskCheckoutMethod;
            btn.classList.toggle('active', isSel);
            btn.querySelector('.ag-desk-check')?.classList.toggle('d-none', !isSel);
        });
        document.getElementById('cashCalcBox').classList.toggle('d-none', deskCheckoutMethod !== 'cod');
        document.getElementById('vietQrBox').classList.toggle('d-none', deskCheckoutMethod !== 'bank_qr');
        document.getElementById('deskCardBox').classList.toggle('d-none', deskCheckoutMethod !== 'card');

        const cta = document.getElementById('btnConfirmDesktopCheckout');
        const ctaPrint = document.getElementById('btnConfirmDesktopCheckoutPrint');
        const ok = deskCheckoutMethod !== null && !window._posCheckoutBusy;
        if (cta) {
            cta.disabled = !ok;
            cta.classList.toggle('is-disabled', !ok);
        }
        if (ctaPrint) {
            ctaPrint.disabled = !ok;
            ctaPrint.style.opacity = ok ? '1' : '0.45';
        }
    }

    function setQuickCash(val) {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) return;
        const amount = val === 'exact' ? t.session.total_amount : val;
        const rounded = Math.round(amount);
        document.getElementById('cashReceivedInput').value = rounded;
        document.querySelectorAll('#deskCashQuickPills .ag-desk-cash-pill').forEach(btn => {
            btn.classList.toggle('active', Number(btn.dataset.val) === rounded);
        });
        calcPosChangeDue();
    }

    function calcPosChangeDue() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) return;
        const cash = parseFloat(document.getElementById('cashReceivedInput').value) || 0;
        const change = Math.max(0, cash - t.session.total_amount);
        document.getElementById('cashChangeDueDisplay').innerText = formatVnd(change);
    }

    async function confirmPosCheckout(andPrint) {
        if (!deskCheckoutMethod || window._posCheckoutBusy) return;
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        const sess = t?.session;
        const cashReceived = parseFloat(document.getElementById('cashReceivedInput').value) || Number(sess?.total_amount || 0);
        const paper = document.getElementById('posPaperWidth')?.value || '80mm';
        const lang = document.getElementById('posCheckoutReceiptLang')?.value || sess?.resolved_bill_lang || sess?.bill_lang || 'vi';

        window._posCheckoutBusy = true;
        selectDeskCheckoutMethod(deskCheckoutMethod);
        try {
            const isEinvoice = document.getElementById('chkPosEInvoice')?.checked || false;
            const posCsrfToken = typeof getPosCsrfToken === 'function' ? getPosCsrfToken() : (typeof POS_CSRF !== 'undefined' ? POS_CSRF : '');
            const token = getPosStaffToken();
            const res = await fetch('/bamboo/api/pos/action', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(token ? { 'X-Bamboo-Token': token } : {}),
                    'X-CSRF-TOKEN': posCsrfToken,
                },
                body: JSON.stringify({
                    action: 'checkout',
                    table_id: selectedTableId,
                    payment_method: deskCheckoutMethod,
                    cash_received: cashReceived,
                    paper_width: paper,
                    lang: lang,
                    print_receipt: !!andPrint,
                    einvoice_required: isEinvoice,
                    tax_company_name: isEinvoice ? (document.getElementById('posEinvoiceCompany')?.value || '') : '',
                    tax_id_number: isEinvoice ? (document.getElementById('posEinvoiceTaxId')?.value || '') : '',
                    tax_company_email: isEinvoice ? (document.getElementById('posEinvoiceEmail')?.value || '') : '',
                    tax_company_address: isEinvoice ? (document.getElementById('posEinvoiceAddress')?.value || '') : ''
                })
            });
            const data = await res.json();
            if (data.ok) {
                bootstrap.Modal.getInstance(document.getElementById('posCheckoutModal'))?.hide();
                if (andPrint) {
                    const curLang = lang || 'vi';
                    const printUrl = data.receipt_url || `/pos/print/receipt/${data.session_id || selectedTableId}?paper=${paper}&lang=${curLang}`;
                    executeBambooPrint(printUrl, 'Hóa Đơn Thanh Toán');
                }
                fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi thanh toán');
            }
        } finally {
            window._posCheckoutBusy = false;
            selectDeskCheckoutMethod(deskCheckoutMethod);
        }
    }

    // Auto-In trên Laptop chỉ là DỰ PHÒNG: LAN Relay luôn được ưu tiên in trước.
    // Chỉ mở lệnh in trình duyệt khi job vẫn "pending" sau 15 giây kể từ lúc thấy lần đầu (Relay không chạy).
    const jobFirstSeenAt = {};
    const RELAY_GRACE_MS = 15000;

    function handleAutoPrintJobs(jobs) {
        if (!autoPrintRelay || !Array.isArray(jobs) || jobs.length === 0) return;
        const paper = document.getElementById('posPaperWidth')?.value || '80mm';
        const token = getPosStaffToken();
        const now = Date.now();

        jobs.forEach(job => {
            const jId = Number(job.id);
            if (printedJobIds.includes(jId)) return;
            if (!jobFirstSeenAt[jId]) { jobFirstSeenAt[jId] = now; return; }
            if (now - jobFirstSeenAt[jId] < RELAY_GRACE_MS) return;

            printedJobIds.push(jId);
            sessionStorage.setItem('bamboo_printed_jobs', JSON.stringify(printedJobIds));

            const jobUrl = job.print_url_80 || `/pos/print/job/${jId}?paper=${paper}&autoprint=1`;
            executeBambooPrint(jobUrl, `Phiếu ${job.station || 'Bếp/Bar'} (#${jId}) — in dự phòng`);

            // Mark job as printed via API so other stations don't re-print
            fetch('/bamboo/api/pos/action', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getPosCsrfToken() },
                body: JSON.stringify({ action: 'complete_print_job', job_id: jId })
            }).catch(console.error);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedPaper = localStorage.getItem('bamboo_paper_width');
        if (savedPaper) document.getElementById('posPaperWidth').value = savedPaper;
        const savedLang = localStorage.getItem('bamboo_receipt_lang') || 'vi';
        syncReceiptLang(savedLang);
        updateAutoPrintButtonUI();
        checkPosLockState();
        resetInactivityTimer();
        fetchPosState(true);
        setInterval(() => fetchPosState(false), 3000);

        // Mobile Lifecycle Wakeup: Instant refresh when user unlocks phone or switches back to tab
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                console.log('Mobile tab resumed -> immediate fetchPosState');
                fetchPosState(true);
            }
        });
        window.addEventListener('focus', () => fetchPosState(true));
        window.addEventListener('pageshow', () => fetchPosState(true));
        window.addEventListener('online', () => {
            showToast('📶 Đã kết nối mạng lại!');
            fetchPosState(true);
        });
    });

    // ==========================================
    // VIP LOYALTY & HAPPY HOUR & KDS NOTIFICATIONS JS
    // ==========================================

    async function searchPosCustomer() {
        const phone = (document.getElementById('posVipPhoneInput')?.value || '').trim();
        if (!phone) {
            alert('Vui lòng nhập số điện thoại khách hàng!');
            return;
        }

        const infoBox = document.getElementById('posVipInfoBox');
        infoBox.className = 'small mt-1 text-muted';
        infoBox.innerHTML = '⏳ Đang tra cứu thành viên...';
        infoBox.classList.remove('d-none');

        try {
            const data = await callPosApi({
                action: 'search_customer_pos',
                query: phone
            });

            if (data.ok && data.customers && data.customers.length > 0) {
                const c = data.customers[0];
                const tierNames = { 'bronze': 'Đồng (0%)', 'silver': 'Bạc (5%)', 'gold': 'Vàng (10%)', 'diamond': 'Kim Cương (15%)' };
                const tierName = tierNames[c.tier] || (c.tier + ' (' + c.discount_rate + '%)');

                infoBox.className = 'small mt-1 text-success fw-bold p-2 bg-success bg-opacity-10 rounded border border-success';
                infoBox.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div>⭐ <strong>${c.name}</strong> • ${tierName}</div>
                            <small class="text-muted">Đã đến: ${c.visits_count} lần • Điểm: ${c.points}</small>
                        </div>
                        <button type="button" class="btn btn-xs btn-success fw-bold py-1 px-2" onclick="assignCustomerToActiveTable(${c.id})">
                            Áp Dụng -${c.discount_rate}%
                        </button>
                    </div>
                `;
            } else {
                infoBox.className = 'small mt-1 text-warning fw-semibold';
                infoBox.innerHTML = `Chưa có thông tin thành viên với SĐT ${phone}.`;
            }
        } catch (e) {
            infoBox.innerHTML = 'Lỗi tra cứu';
        }
    }

    async function assignCustomerToActiveTable(customerId) {
        if (!activeTableId) {
            alert('Vui lòng chọn một bàn đang mở!');
            return;
        }

        try {
            const data = await callPosApi({
                action: 'assign_customer_to_table',
                table_id: activeTableId,
                customer_id: customerId
            });

            if (data.ok) {
                showToast(data.message);
                pollStateImmediately();
            } else {
                alert(data.message || 'Lỗi áp dụng VIP');
            }
        } catch (e) {
            alert('Lỗi kết nối');
        }
    }

    function togglePosEInvoiceFields() {
        const chk = document.getElementById('chkPosEInvoice');
        const box = document.getElementById('posEInvoiceFields');
        if (chk && box) {
            box.classList.toggle('d-none', !chk.checked);
        }
    }

    let posKnownKdsAlertIds = new Set();

    function pollStateImmediately() {
        fetchPosState(true);
    }

    function playKitchenChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const now = ctx.currentTime;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(440, now);
            osc.frequency.exponentialRampToValueAtTime(330, now + 0.35);
            gain.gain.setValueAtTime(0.3, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.6);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now);
            osc.stop(now + 0.65);
        } catch (e) {}
    }

    function playBarBell() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const now = ctx.currentTime;
            [0, 0.12].forEach((offset, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'triangle';
                const freq = idx === 0 ? 1046.5 : 1318.5;
                osc.frequency.setValueAtTime(freq, now + offset);
                gain.gain.setValueAtTime(0.25, now + offset);
                gain.gain.exponentialRampToValueAtTime(0.001, now + offset + 0.4);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + offset);
                osc.stop(now + offset + 0.45);
            });
        } catch (e) {}
    }

    function renderPosKdsAlerts() {
        const box = document.getElementById('posKdsReadyContainer');
        if (!box) return;

        const alerts = posState.kds_ready_notifications || [];
        if (alerts.length === 0) {
            box.classList.add('d-none');
            box.innerHTML = '';
            return;
        }

        alerts.forEach(a => {
            if (!posKnownKdsAlertIds.has(a.id)) {
                posKnownKdsAlertIds.add(a.id);
                if (isPosInitialized) {
                    const msg = (a.message || '').toLowerCase();
                    if (a.station === 'bank_qr' || msg.includes('ting ting') || msg.includes('vietqr')) {
                        playPosAlertChime();
                        playVietnameseVoice(`${a.table_name} đã thanh toán chuyển khoản VietQR thành công ${a.item_summary || ''}`);
                    } else if (msg.includes('bar') || msg.includes('nước') || msg.includes('bia') || msg.includes('cocktail')) {
                        playBarBell();
                    } else {
                        playKitchenChime();
                    }
                }
            }
        });

        box.classList.remove('d-none');
        box.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge bg-success fs-6"><i class="fa-solid fa-bell me-1"></i> Thông Báo Thời Gian Thực: Bếp / Bar / VietQR (${alerts.length})</span>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 fw-bold" onclick="ackAllKdsNotifications()" title="Tắt tất cả thông báo">
                    <i class="fa-solid fa-check-double me-1"></i> Tắt tất cả (${alerts.length})
                </button>
            </div>
            ${alerts.map(a => {
                const isBankQr = a.station === 'bank_qr' || (a.message || '').includes('VietQR');
                return `
                <div class="alert ${isBankQr ? 'alert-primary border-primary' : 'alert-success border-success'} d-flex justify-content-between align-items-center py-2 px-3 mb-2 shadow border-2 animate__animated animate__pulse" id="posKdsAlert_${a.id}">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fs-4">${isBankQr ? '💸' : '🍽️'}</span>
                        <div>
                            <strong class="fs-6 text-dark">${a.table_name}:</strong>
                            <span class="${isBankQr ? 'text-primary' : 'text-success'} fw-bold ms-1">${a.message}</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-sm ${isBankQr ? 'btn-primary' : 'btn-success'} fw-bold" onclick="ackKdsNotification(${a.id})">
                            <i class="fa-solid fa-check me-1"></i> ${isBankQr ? 'Đã Nhận Tiền' : 'Đã Bưng Món'}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary px-2" onclick="ackKdsNotification(${a.id})" title="Tắt thông báo này">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
                `;
            }).join('')}
        `;
    }

    async function ackKdsNotification(notifId) {
        try {
            // Optimistic removal: Xóa ngay lập tức khỏi bộ nhớ client để biến mất tức thì
            if (posState && Array.isArray(posState.kds_ready_notifications)) {
                posState.kds_ready_notifications = posState.kds_ready_notifications.filter(a => a.id !== notifId);
                renderPosKdsAlerts();
            }
            await callPosApi({
                action: 'kds_ack_notification',
                notification_id: notifId
            });
            pollStateImmediately();
        } catch (e) {
            console.error('Lỗi khi tắt thông báo KDS:', e);
        }
    }

    async function ackAllKdsNotifications() {
        try {
            // Optimistic removal: Xóa toàn bộ thông báo ngay lập tức
            if (posState && Array.isArray(posState.kds_ready_notifications)) {
                posState.kds_ready_notifications = [];
                renderPosKdsAlerts();
            }
            await callPosApi({
                action: 'kds_ack_notification',
                ack_all: true
            });
            pollStateImmediately();
        } catch (e) {
            console.error('Lỗi khi tắt tất cả thông báo KDS:', e);
        }
    }

    // ==========================================
    // TABLE CLEANING (TURNOVER) ACTIONS
    // ==========================================
    async function markTableCleaned(tableId) {
        try {
            // Cập nhật ngay lập tức bộ nhớ client để thông báo biến mất ngay!
            const t = (appState.tables || []).find(item => Number(item.id) === Number(tableId));
            if (t) {
                t.status = 'available';
                t.minutes_cleaning = 0;
            }
            renderTableGrid();

            if (selectedTableId == tableId) {
                renderSelectedTableDetails(true);
                // Chuyển ngay sang tab "Chọn Món Cho Bàn" để nhân viên thao tác order ngay
                const tabQuickMenuBtn = document.getElementById('tabQuickMenuBtn');
                if (tabQuickMenuBtn) {
                    const tabTrigger = new bootstrap.Tab(tabQuickMenuBtn);
                    tabTrigger.show();
                }
            }

            const data = await callPosApi({
                action: 'mark_table_cleaned',
                table_id: tableId
            });
            if (data.ok) {
                showToast('✅ ' + (data.message || 'Bàn đã dọn dẹp sạch sẽ, sẵn sàng đón khách!'));
                if (data.suggested_guest || data.waitlist_suggestion) {
                    const ws = data.suggested_guest || data.waitlist_suggestion;
                    setTimeout(() => {
                        if (confirm(`Bàn ${tableId} đã dọn xong!\nCó khách chờ: ${ws.customer_name} (${ws.guest_count} khách, SĐT: ${ws.phone || '---'}).\nXếp khách này vào Bàn ${tableId} ngay?`)) {
                            seatWaitlistGuest(ws.id, tableId);
                        }
                    }, 300);
                }
                fetchPosState(false);
            } else {
                alert(data.message || 'Lỗi khi cập nhật bàn');
            }
        } catch (e) {
            console.error('Lỗi markTableCleaned:', e);
        }
    }

    // ==========================================
    // WAITLIST MANAGEMENT JS
    // ==========================================
    async function addPosWaitlistParty() {
        const name = (document.getElementById('wlGuestName')?.value || '').trim();
        const phone = (document.getElementById('wlGuestPhone')?.value || '').trim();
        const count = parseInt(document.getElementById('wlGuestCount')?.value || '2');
        const zone = document.getElementById('wlPreferredZone')?.value || 'any';
        if (!name) {
            alert('Vui lòng nhập tên khách hàng chờ!');
            return;
        }
        try {
            const data = await callPosApi({
                action: 'add_waitlist',
                customer_name: name,
                customer_phone: phone,
                guest_count: count,
                preferred_zone: zone
            });
            if (data.ok) {
                showToast('✅ Đã thêm vào danh sách khách chờ!');
                document.getElementById('wlGuestName').value = '';
                document.getElementById('wlGuestPhone').value = '';
                fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi khi thêm khách chờ');
            }
        } catch (e) {
            alert('Lỗi kết nối khi thêm khách chờ');
        }
    }

    async function seatWaitlistGuest(waitlistId, tableId = null) {
        if (!tableId) {
            const promptVal = prompt('Nhập số bàn xếp cho khách:', selectedTableId || '1');
            if (!promptVal) return;
            tableId = parseInt(promptVal);
        }
        try {
            const data = await callPosApi({
                action: 'seat_waitlist',
                waitlist_id: waitlistId,
                table_id: tableId
            });
            if (data.ok) {
                showToast(data.message || 'Đã xếp bàn thành công!');
                bootstrap.Modal.getInstance(document.getElementById('posWaitlistModal'))?.hide();
                selectedTableId = tableId;
                fetchPosState(true);
            } else {
                alert(data.message || 'Không thể xếp bàn');
            }
        } catch (e) {
            alert('Lỗi kết nối khi xếp bàn');
        }
    }

    async function cancelWaitlistParty(waitlistId) {
        if (!confirm('Bạn có chắc chắn muốn xóa lượt khách chờ này?')) return;
        try {
            const data = await callPosApi({
                action: 'cancel_waitlist',
                waitlist_id: waitlistId
            });
            if (data.ok) {
                showToast('🗑️ Đã hủy lượt khách chờ');
                fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi khi hủy khách chờ');
            }
        } catch (e) {
            alert('Lỗi kết nối khi hủy');
        }
    }

    function renderWaitlistModal() {
        const body = document.getElementById('posWaitlistTableBody');
        if (!body) return;
        const list = posState.active_waitlist || [];
        if (list.length === 0) {
            body.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Hiện không có khách nào đang chờ bàn.</td></tr>';
            return;
        }
        body.innerHTML = list.map(w => {
            const zoneMap = { 'indoor': 'Trong nhà', 'beach': 'Bãi cát', 'any': 'Tùy chọn' };
            return `
                <tr>
                    <td class="ps-3 fw-bold text-dark">${w.customer_name}</td>
                    <td>${w.customer_phone || '---'}</td>
                    <td><span class="badge bg-secondary">${w.guest_count} khách</span></td>
                    <td><span class="badge bg-light text-dark border">${zoneMap[w.preferred_zone] || w.preferred_zone}</span></td>
                    <td class="small text-muted">${w.created_at || 'Vừa xong'}</td>
                    <td class="text-end pe-3">
                        <button type="button" class="btn btn-sm btn-success fw-bold py-0 px-2 me-1" onclick="seatWaitlistGuest(${w.id})">
                            <i class="fa-solid fa-chair me-1"></i> Xếp Bàn
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="cancelWaitlistParty(${w.id})">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    // ==========================================
    // SOLD OUT (86) MANAGEMENT JS
    // ==========================================
    async function togglePosDishSoldOut(menuId, dishName) {
        try {
            const data = await callPosApi({
                action: 'toggle_dish_sold_out',
                menu_id: menuId
            });
            if (data.ok) {
                showToast(data.message || 'Đã cập nhật trạng thái món');
                fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi cập nhật');
            }
        } catch (e) {
            alert('Lỗi kết nối khi cập nhật trạng thái món');
        }
    }

    function renderPosSoldOutModal() {
        const body = document.getElementById('posSoldOutTableBody');
        if (!body) return;
        const dishes = posState.all_dishes || [];
        if (dishes.length === 0) {
            body.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">Không tìm thấy món ăn nào.</td></tr>';
            return;
        }
        body.innerHTML = dishes.map(d => {
            const isOut = parseInt(d.is_sold_out) === 1;
            const cleanName = (d.name_vi || d.name || '').replace(/'/g, "\\'");
            return `
                <tr class="dish-soldout-row" data-name="${(d.name_vi + ' ' + d.name).toLowerCase()}">
                    <td class="ps-3">
                        <div class="fw-bold ${isOut ? 'text-decoration-line-through text-danger' : 'text-dark'}">${d.name_vi || d.name}</div>
                        <small class="text-muted">${d.name || ''}</small>
                    </td>
                    <td><span class="badge bg-light text-dark border">${d.category_name || 'Món ăn'}</span></td>
                    <td class="fw-semibold text-secondary">${formatVnd(d.price)}</td>
                    <td>
                        ${isOut 
                            ? `<span class="badge bg-danger">HẾT MÓN (86)</span>` 
                            : `<span class="badge bg-success">Còn món</span>`
                        }
                    </td>
                    <td class="text-end pe-3">
                        <button type="button" class="btn btn-sm ${isOut ? 'btn-success' : 'btn-danger'} fw-bold py-1 px-3" onclick="togglePosDishSoldOut(${d.id}, '${cleanName}')">
                            ${isOut ? 'Mở Bán Lại' : 'BÁO HẾT (86)'}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function filterPosSoldOutModal(q) {
        const clean = q.trim().toLowerCase();
        document.querySelectorAll('.dish-soldout-row').forEach(row => {
            const name = row.getAttribute('data-name') || '';
            row.classList.toggle('d-none', clean.length > 0 && !name.includes(clean));
        });
    }

    // =========================================================================
    // PHƯƠNG ÁN 1, 3, 6: VIETQR WEBHOOK SOUNDBOX, AI PAIRING UPSELL & VOICE AI
    // =========================================================================
    @php
        $posAllCatalogData = $menus->map(function($m) {
            return [
                'menu_id' => intval($m->menu_id),
                'name_vi' => $m->menu_name_vi ?: $m->menu_name,
                'name_en' => $m->menu_name,
                'price' => floatval($m->menu_price),
                'station' => $m->printer_station ?: 'kitchen',
                'image_url' => $m->image_url ?: '/images/bamboo/bamboo-logo.png',
                'is_sold_out' => !empty($m->is_sold_out),
            ];
        })->values();
    @endphp
    const POS_ALL_CATALOG = @json($posAllCatalogData);

    function renderPosAiUpsellChips() {
        const chipsBox = document.getElementById('posAiUpsellChips');
        const titleEl = document.getElementById('posAiUpsellTitle');
        if (!chipsBox) return;

        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        const sentIds = (t?.session?.items || []).map(x => Number(x.menu_id));
        const draftIds = posDraftItems.map(x => Number(x.menu_id));
        const allChosen = new Set([...sentIds, ...draftIds]);

        const available = (POS_ALL_CATALOG || []).filter(m => !m.is_sold_out && !['none', 'service', 'no_print'].includes(m.station) && !allChosen.has(Number(m.menu_id)));
        const hasDrink = [...(t?.session?.items || []), ...posDraftItems].some(i => {
            const catItem = (POS_ALL_CATALOG || []).find(c => Number(c.menu_id) === Number(i.menu_id));
            return (i.printer_station === 'bar' || catItem?.station === 'bar');
        });

        let picks = [];
        if (allChosen.size > 0 && !hasDrink) {
            const drinks = available.filter(m => m.station === 'bar');
            const sides = available.filter(m => m.station !== 'bar' && m.station !== 'none');
            picks = [...drinks.slice(0, 3), ...sides.slice(0, 1)];
            if (titleEl) titleEl.innerText = '🍹 Bàn chưa gọi nước! Có thể bạn quan tâm:';
        } else {
            const drinks = available.filter(m => m.station === 'bar');
            const foods = available.filter(m => m.station !== 'bar' && m.station !== 'none');
            picks = [...drinks.slice(0, 2), ...foods.slice(0, 2)];
            if (titleEl) titleEl.innerText = 'Có thể bạn quan tâm:';
        }

        chipsBox.innerHTML = picks.slice(0, 4).map(p => {
            const safeName = (p.name_vi || '').replace(/'/g, "\\'");
            return `
                <button type="button" class="btn btn-xs btn-white bg-white border border-warning shadow-xs text-dark fw-semibold text-nowrap py-1 px-2 d-flex align-items-center gap-1"
                    style="font-size: 0.74rem; border-radius: 8px;"
                    onclick="addPosDraftItem(${p.menu_id}, '${safeName}', ${p.price})">
                    <span class="badge bg-warning text-dark p-1">+</span>
                    <span>${p.name_vi}</span>
                    <span class="text-danger fw-bold">(${formatVnd(p.price)})</span>
                </button>
            `;
        }).join('');
    }
    setTimeout(renderPosAiUpsellChips, 400);

    // PHƯƠNG ÁN 1: Simulate / Trigger Real-time VietQR Bank Transfer Webhook
    async function simulatePosBankWebhook() {
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        if (!t || !t.session) {
            alert('Vui lòng chọn một bàn đang có hóa đơn mở để giả lập thanh toán chuyển khoản VietQR!');
            return;
        }
        const btn = document.getElementById('btnSimulateBankWebhook');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang nhận tín hiệu Webhook Ngân Hàng...';
        }

        try {
            const paper = document.getElementById('posPaperWidth')?.value || '80mm';
            const lang = document.getElementById('posCheckoutReceiptLang')?.value || 'vi';
            const token = getPosStaffToken();
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
            if (token) {
                headers['X-Bamboo-Token'] = token;
            }

            const res = await fetch('/bamboo/api/webhook/bank-transfer', {
                method: 'POST',
                headers: headers,
                body: JSON.stringify({
                    table_id: t.id,
                    session_id: t.session.id,
                    content: `BAMBOO ${t.table_code.toUpperCase().replace('-', ' ')}`,
                    amount: t.session.total_amount,
                    paper_width: paper,
                    lang: lang
                })
            });
            const data = await res.json();
            if (data.ok) {
                bootstrap.Modal.getInstance(document.getElementById('posCheckoutModal'))?.hide();
                playPosAlertChime();
                if (data.tts_text) {
                    setTimeout(() => playVietnameseVoice(data.tts_text), 300);
                }
                showToast(data.message || '💸 Đã nhận chuyển khoản VietQR thành công!', 5000);
                await fetchPosState(true);
            } else {
                alert(data.message || 'Lỗi xử lý Webhook VietQR');
            }
        } catch (err) {
            alert('Lỗi kết nối Webhook: ' + err.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    // PHƯƠNG ÁN 6: Voice-to-Order AI (Gọi Món Bằng Giọng Nói Tiếng Việt)
    let posVoiceParsedItems = [];
    let posSpeechRecognizer = null;
    let isPosVoiceListening = false;

    function openPosVoiceOrderModal() {
        if (!selectedTableId) {
            // Auto-select Table 01 if none selected
            selectedTableId = 1;
            renderPosTablesGrid();
            renderSelectedTableDetails(true);
        }
        const t = (posState.tables || []).find(x => x.id === selectedTableId);
        const tblNameEl = document.getElementById('voiceOrderModalTableName');
        if (tblNameEl) tblNameEl.innerText = t ? `${t.name} (${t.zone_name})` : `Bàn #${selectedTableId}`;

        posVoiceParsedItems = [];
        const inputEl = document.getElementById('posVoiceTranscriptInput');
        if (inputEl) inputEl.value = '';
        renderPosVoiceParsedPreview();
        new bootstrap.Modal(document.getElementById('posVoiceOrderModal')).show();
    }

    function togglePosSpeechRecognition() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        const statusEl = document.getElementById('posVoiceMicStatus');
        const btnMic = document.getElementById('btnPosToggleMic');

        if (!SpeechRecognition) {
            if (statusEl) statusEl.innerText = 'Trình duyệt không có micro vật lý — Hãy bấm chọn mẫu câu giọng nói bên dưới hoặc nhập trực tiếp!';
            return;
        }

        if (isPosVoiceListening && posSpeechRecognizer) {
            posSpeechRecognizer.stop();
            return;
        }

        posSpeechRecognizer = new SpeechRecognition();
        posSpeechRecognizer.lang = 'vi-VN';
        posSpeechRecognizer.continuous = false;
        posSpeechRecognizer.interimResults = true;

        posSpeechRecognizer.onstart = () => {
            isPosVoiceListening = true;
            if (btnMic) btnMic.classList.replace('btn-danger', 'btn-warning');
            if (statusEl) statusEl.innerText = '🎙️ Đang lắng nghe... Hãy đọc tên món & số lượng (VD: "Một cá hồng nướng ít cay, hai dừa tươi")';
        };

        posSpeechRecognizer.onresult = (event) => {
            let transcript = '';
            for (let i = event.resultIndex; i < event.results.length; i++) {
                transcript += event.results[i][0].transcript;
            }
            const inputEl = document.getElementById('posVoiceTranscriptInput');
            if (inputEl) inputEl.value = transcript;
        };

        posSpeechRecognizer.onend = () => {
            isPosVoiceListening = false;
            if (btnMic) btnMic.classList.replace('btn-warning', 'btn-danger');
            if (statusEl) statusEl.innerText = 'Đã thu âm xong. Đang phân tích món ăn bằng AI...';
            const inputEl = document.getElementById('posVoiceTranscriptInput');
            if (inputEl && inputEl.value.trim() !== '') {
                parsePosVoiceTranscript(inputEl.value.trim());
            }
        };

        posSpeechRecognizer.onerror = () => {
            isPosVoiceListening = false;
            if (btnMic) btnMic.classList.replace('btn-warning', 'btn-danger');
            if (statusEl) statusEl.innerText = 'Không nhận được tín hiệu Micro. Hãy nhấn chọn các mẫu câu giọng nói thử nghiệm bên dưới!';
        };

        posSpeechRecognizer.start();
    }

    function usePosVoiceSample(sampleText) {
        const inputEl = document.getElementById('posVoiceTranscriptInput');
        if (inputEl) inputEl.value = sampleText;
        parsePosVoiceTranscript(sampleText);
    }

    async function parsePosVoiceTranscript(text = null) {
        const inputEl = document.getElementById('posVoiceTranscriptInput');
        const transcript = (text !== null ? text : (inputEl ? inputEl.value : '')).trim();
        if (!transcript) {
            alert('Vui lòng nói hoặc chọn một câu mẫu gọi món!');
            return;
        }

        const statusEl = document.getElementById('posVoiceMicStatus');
        if (statusEl) statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-primary me-1"></i> AI đang bóc tách số lượng, tên món và ghi chú Bếp/Bar...';

        try {
            const res = await fetch('/bamboo/api/pos/voice-parse', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ transcript: transcript })
            });
            const data = await res.json();
            if (data.ok) {
                posVoiceParsedItems = data.items || [];
                if (statusEl) {
                    statusEl.innerHTML = `<span class="text-success fw-bold"><i class="fa-solid fa-circle-check me-1"></i>${data.message}</span>`;
                }
                renderPosVoiceParsedPreview();
            } else {
                if (statusEl) statusEl.innerText = data.message || 'Chưa nhận diện được món ăn.';
            }
        } catch (err) {
            if (statusEl) statusEl.innerText = 'Lỗi kết nối AI Parser: ' + err.message;
        }
    }

    function renderPosVoiceParsedPreview() {
        const tbody = document.getElementById('posVoiceParsedTableBody');
        const totalEl = document.getElementById('posVoiceParsedTotal');
        const btnAdd = document.getElementById('btnConfirmVoiceAddToDraft');
        if (!tbody) return;

        if (!posVoiceParsedItems || posVoiceParsedItems.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Chưa có món nào được bóc tách. Hãy bấm vào một <strong>Mẫu câu giọng nói</strong> ở trên để trải nghiệm ngay!</td></tr>';
            if (totalEl) totalEl.innerText = '0 ₫';
            if (btnAdd) btnAdd.disabled = true;
            return;
        }

        let sum = 0;
        tbody.innerHTML = posVoiceParsedItems.map((it, idx) => {
            const sub = (it.price || 0) * (it.qty || 1);
            sum += sub;
            const stBadge = it.printer_station === 'bar'
                ? '<span class="badge bg-info text-dark">BAR</span>'
                : '<span class="badge bg-danger">BẾP</span>';
            return `
                <tr>
                    <td class="text-center fw-bold fs-6 text-primary">${String(it.qty).padStart(2, '0')}</td>
                    <td>
                        <div class="fw-bold text-dark">${it.name_vi} ${stBadge}</div>
                        <small class="text-muted">${it.name_en || ''}</small>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm" value="${it.note || ''}" placeholder="Ghi chú..."
                            onchange="posVoiceParsedItems[${idx}].note = this.value">
                    </td>
                    <td class="text-end fw-bold text-danger">${formatVnd(sub)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="posVoiceParsedItems.splice(${idx}, 1); renderPosVoiceParsedPreview();">✕</button>
                    </td>
                </tr>
            `;
        }).join('');

        if (totalEl) totalEl.innerText = formatVnd(sum);
        if (btnAdd) btnAdd.disabled = false;
    }

    function confirmPosVoiceAddToDraft() {
        if (!posVoiceParsedItems || posVoiceParsedItems.length === 0) return;
        const notesCollected = [];
        posVoiceParsedItems.forEach(it => {
            const ex = posDraftItems.find(x => Number(x.menu_id) === Number(it.menu_id));
            if (ex) {
                ex.qty += Number(it.qty || 1);
                if (it.note && !ex.note.includes(it.note)) {
                    ex.note = ex.note ? (ex.note + ', ' + it.note) : it.note;
                }
            } else {
                posDraftItems.push({
                    menu_id: Number(it.menu_id),
                    name_vi: it.name_vi,
                    price: Number(it.price),
                    qty: Number(it.qty || 1),
                    note: it.note || ''
                });
            }
            if (it.note) {
                notesCollected.push(`${it.name_vi}: ${it.note}`);
            }
        });

        if (notesCollected.length > 0) {
            const draftNoteEl = document.getElementById('posDraftNote');
            if (draftNoteEl) {
                draftNoteEl.value = draftNoteEl.value
                    ? (draftNoteEl.value + ' | ' + notesCollected.join('; '))
                    : notesCollected.join('; ');
            }
        }

        renderPosDraftItems();
        bootstrap.Modal.getInstance(document.getElementById('posVoiceOrderModal'))?.hide();
        const tabQuickMenuBtn = document.getElementById('tabQuickMenuBtn');
        if (tabQuickMenuBtn) new bootstrap.Tab(tabQuickMenuBtn).show();
        showToast(`🎙️ Đã thêm ${posVoiceParsedItems.length} món từ Giọng Nói AI vào danh sách chờ in phiếu!`);
    }

</script>

<!-- PHƯƠNG ÁN 6: VOICE-TO-ORDER AI MODAL ON DESKTOP POS -->
<div class="modal fade" id="posVoiceOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white py-3" style="background: linear-gradient(135deg, #10281A 0%, #1B432C 100%);">
                <div>
                    <h5 class="modal-title fw-bold text-warning mb-0">
                        <i class="fa-solid fa-microphone-lines me-2"></i>🎙️ Gọi Món Bằng Giọng Nói AI — <span id="voiceOrderModalTableName">Bàn 01</span>
                    </h5>
                    <small class="text-white-50">Tự động nhận diện số lượng, tên món tiếng Việt và bóc tách ghi chú Bếp/Bar</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Microphone & Transcript Box -->
                <div class="d-flex flex-column flex-md-row align-items-stretch gap-3 mb-3">
                    <button type="button" id="btnPosToggleMic" class="btn btn-danger fw-bold px-4 py-3 rounded-4 shadow-sm d-flex flex-column align-items-center justify-content-center" style="min-width: 150px;" onclick="togglePosSpeechRecognition()">
                        <i class="fa-solid fa-microphone fa-2x mb-1"></i>
                        <span>BẤM ĐỂ NÓI</span>
                        <small style="font-size: 0.68rem;" class="opacity-75">(Tiếng Việt vi-VN)</small>
                    </button>
                    <div class="flex-grow-1 d-flex flex-column justify-content-between">
                        <label class="form-label small fw-bold text-dark mb-1">Nội dung giọng nói thu được (có thể sửa trực tiếp):</label>
                        <div class="input-group">
                            <input type="text" id="posVoiceTranscriptInput" class="form-control fw-semibold" placeholder="VD: Một cá hồng nướng củi ít cay, hai dừa tươi, một nem rán Hà Nội..." onkeydown="if(event.key==='Enter') parsePosVoiceTranscript()">
                            <button type="button" class="btn btn-primary fw-bold" onclick="parsePosVoiceTranscript()">
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> AI Phân Tích
                            </button>
                        </div>
                        <div id="posVoiceMicStatus" class="small text-muted mt-1">
                            💡 Nhấn nút Micro để nói hoặc chọn nhanh 1 mẫu câu thử nghiệm thực tế bên dưới:
                        </div>
                    </div>
                </div>

                <!-- Quick Demo Voice Samples -->
                <div class="mb-3 p-2 rounded-3 bg-light border">
                    <div class="small fw-bold text-secondary mb-1"><i class="fa-solid fa-bolt text-warning me-1"></i>Thử nhanh bằng mẫu câu giọng nói thực tế (1-Click Demo):</div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-xs btn-outline-dark fw-semibold py-1 px-2" style="font-size: 0.75rem;"
                            onclick="usePosVoiceSample('Một cá hồng nướng củi ít cay, hai dừa tươi Phú Quốc, một nem rán Hà Nội')">
                            🎙️ Mẫu 1: "Một cá hồng nướng củi ít cay, hai dừa tươi, một nem rán Hà Nội"
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-dark fw-semibold py-1 px-2" style="font-size: 0.75rem;"
                            onclick="usePosVoiceSample('Hai tôm biển nướng củi, một mực xào, bốn bia Saigon ướp lạnh')">
                            🎙️ Mẫu 2: "Hai tôm biển nướng củi, một mực xào, bốn bia Saigon ướp lạnh"
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-dark fw-semibold py-1 px-2" style="font-size: 0.75rem;"
                            onclick="usePosVoiceSample('Một thịt ba chỉ nướng, một ức gà chiên bơ không hành, hai nước cam tươi ít đá')">
                            🎙️ Mẫu 3: "Một thịt ba chỉ nướng, một ức gà chiên bơ không hành, hai nước cam ít đá"
                        </button>
                    </div>
                </div>

                <!-- Parsed Items Preview Table -->
                <div class="table-responsive border rounded-3 mb-2" style="max-height: 260px;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 60px;">SL</th>
                                <th>Món Ăn AI Nhận Diện</th>
                                <th style="width: 210px;">Ghi Chú Tách Tự Động</th>
                                <th class="text-end" style="width: 120px;">Thành Tiền</th>
                                <th class="text-center" style="width: 45px;">Xóa</th>
                            </tr>
                        </thead>
                        <tbody id="posVoiceParsedTableBody">
                            <tr><td colspan="5" class="text-center text-muted py-4">Chưa có món nào được bóc tách.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center px-2">
                    <span class="text-muted small">Kiểm tra lại danh sách trước khi đưa vào giỏ gọi món của bàn</span>
                    <div class="fs-5 fw-bold text-danger">Tổng tạm tính: <span id="posVoiceParsedTotal">0 ₫</span></div>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" id="btnConfirmVoiceAddToDraft" class="btn btn-success btn-lg fw-bold px-4" onclick="confirmPosVoiceAddToDraft()" disabled>
                    <i class="fa-solid fa-cart-plus me-1"></i> THÊM TẤT CẢ VÀO GIỎ GỌI MÓN
                </button>
            </div>
        </div>
    </div>
</div>

<!-- AG-P057 Desktop Quick Services Modal -->
<div class="modal fade" id="posQuickServicesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header border-0 pb-1 px-4 pt-3" style="background: #fff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Dịch vụ nhanh</h5>
                    <small class="text-muted">không in bếp / bar</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body px-4 pb-4 pt-2" style="background: #fff;">
                <div class="row g-3">
                    <div class="col-md-7">
                        <div class="row g-2" id="posQsTilesGrid"></div>
                        <div id="posQsAskBox" class="mt-2 p-2 rounded border d-none" style="border-color: #0E7C86 !important; background: #F4FAFA;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="small" id="posQsAskTitle">Nhập giá</strong>
                                <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="posQsCloseAsk()">Huỷ</button>
                            </div>
                            <div class="input-group input-group-sm">
                                <input type="number" min="1000" step="1000" class="form-control" id="posQsAskInput" placeholder="Nhập giá (đ)" onkeydown="if(event.key==='Enter'){ event.preventDefault(); posQsConfirmAsk(); }">
                                <button type="button" class="btn text-white fw-bold" style="background: #0E7C86;" onclick="posQsConfirmAsk()">Chọn</button>
                            </div>
                        </div>
                        <button type="button" class="btn w-100 mt-2 fw-bold" style="min-height: 44px; border: 1.5px dashed #0E7C86; color: #0E7C86; border-radius: 12px;" onclick="posQsToggleOtherBox()">+ Dịch vụ khác</button>
                        <div id="posQsOtherBox" class="mt-2 p-3 rounded border d-none" style="background: #FBF9F5;">
                            <div class="fw-bold small mb-2">Dịch vụ khác</div>
                            <div class="mb-2">
                                <input type="text" class="form-control form-control-sm" id="posQsOtherName" maxlength="100" placeholder="Tên dịch vụ (VD: Gửi xe máy)" onkeydown="if(event.key==='Enter'){ event.preventDefault(); }">
                            </div>
                            <div class="row g-2 align-items-center mb-2">
                                <div class="col-7">
                                    <input type="number" min="1000" step="1000" class="form-control form-control-sm" id="posQsOtherPrice" placeholder="Giá (đ)" onkeydown="if(event.key==='Enter'){ event.preventDefault(); }">
                                </div>
                                <div class="col-5">
                                    <div class="input-group input-group-sm">
                                        <button type="button" class="btn btn-outline-secondary" onclick="posQsStepOtherQty(-1)">−</button>
                                        <input type="text" class="form-control text-center fw-bold" id="posQsOtherQty" value="1" readonly>
                                        <button type="button" class="btn btn-outline-secondary" onclick="posQsStepOtherQty(1)">+</button>
                                    </div>
                                </div>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="posQsOtherSaveTile">
                                <label class="form-check-label small" for="posQsOtherSaveTile">Lưu thành ô bấm sẵn (lần sau chỉ cần chạm)</label>
                            </div>
                            <button type="button" class="btn btn-sm text-white fw-bold w-100" style="min-height: 40px; background: #0E7C86;" onclick="posQsAddOther()">Thêm vào danh sách</button>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="p-3 rounded-4 h-100 d-flex flex-column justify-content-between" style="background: #F6F2EA; border: 1px solid #EAE4D8;">
                            <div id="posQsCartList" style="min-height: 150px; max-height: 240px; overflow-y: auto;">
                                <div class="text-muted small text-center py-4">Chưa chọn dịch vụ nào</div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between align-items-baseline border-top pt-2 mb-2">
                                    <span class="text-muted small">Phải thu</span>
                                    <strong class="fs-5" id="posQsTotalLabel">0 đ</strong>
                                </div>

                                <!-- Step 1: Choose action -->
                                <div id="posQsMainActions" class="d-grid gap-2">
                                    <button type="button" id="posQsBtnWalkIn" class="btn text-white fw-bold" style="min-height: 44px; background: #0E7C86; border-radius: 12px;" disabled onclick="posQsShowWalkInPay()">Thu riêng · khách lẻ</button>
                                    <button type="button" id="posQsBtnTable" class="btn btn-outline-dark fw-bold" style="min-height: 44px; border-radius: 12px; background: #fff;" disabled onclick="posQsShowTablePicker()">Cộng vào bàn...</button>
                                </div>

                                <!-- Step 2a: Walk-in payment -->
                                <div id="posQsWalkInPanel" class="d-none mt-2 pt-2 border-top">
                                    <div class="small fw-bold mb-1">Khách trả bằng</div>
                                    <div class="btn-group btn-group-sm w-100 mb-2" role="group">
                                        <button type="button" class="btn btn-outline-dark pos-qs-pay-opt" data-m="cash" onclick="posQsSelectPay('cash')">Tiền mặt</button>
                                        <button type="button" class="btn btn-outline-dark pos-qs-pay-opt" data-m="card" onclick="posQsSelectPay('card')">Thẻ</button>
                                        <button type="button" class="btn btn-outline-dark pos-qs-pay-opt" data-m="bank_qr" onclick="posQsSelectPay('bank_qr')">Chuyển khoản</button>
                                    </div>
                                    <div id="posQsCashWrap" class="d-none mb-2">
                                        <input type="number" min="0" step="1000" class="form-control form-control-sm" id="posQsCashInput" placeholder="Khách đưa" oninput="posQsUpdateChange()" onkeydown="if(event.key==='Enter'){ event.preventDefault(); }">
                                        <div class="small text-success fw-bold mt-1">Trả lại: <span id="posQsChangeOut">0 đ</span></div>
                                    </div>
                                    <div class="d-grid gap-1">
                                        <button type="button" id="posQsPayNoPrint" class="btn text-white fw-bold" style="min-height: 44px; background: #0E7C86;" disabled onclick="posQsSubmitWalkIn(false)">Đã thu tiền (không in bill)</button>
                                        <button type="button" id="posQsPayPrint" class="btn btn-outline-dark fw-bold" style="min-height: 44px; background: #fff;" disabled onclick="posQsSubmitWalkIn(true)">Đã thu &amp; in bill</button>
                                        <button type="button" class="btn btn-sm btn-link text-muted" onclick="posQsResetSubPanels()">← Quay lại</button>
                                    </div>
                                </div>

                                <!-- Step 2b: Pick open table -->
                                <div id="posQsTablePanel" class="d-none mt-2 pt-2 border-top">
                                    <div class="small fw-bold mb-1">Chọn bàn đang mở</div>
                                    <select class="form-select form-select-sm mb-2" id="posQsTableSelect" onchange="posQsSyncTableBtn()"></select>
                                    <div class="d-grid gap-1">
                                        <button type="button" id="posQsConfirmTblBtn" class="btn text-white fw-bold" style="min-height: 44px; background: #0E7C86;" onclick="posQsSubmitTable()">Cộng vào bàn</button>
                                        <button type="button" class="btn btn-sm btn-link text-muted" onclick="posQsResetSubPanels()">← Quay lại</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const posQs = {
        tiles: [],
        cart: [],
        payMethod: null,
        clientRef: '',
        submitting: false,
        askTileId: null,
        otherQty: 1,
    };

    function fmtVnd(n) { return Number(n || 0).toLocaleString('vi-VN'); }
    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function makeRef() {
        return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : ('qs-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9));
    }

    function posQsTotal() { return posQs.cart.reduce((sum, c) => sum + c.price * c.qty, 0); }

    // Same sign-in as the other /pos calls: staff token first, web session otherwise.
    async function posQsFetch(path, body) {
        const token = getPosStaffToken();
        const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getPosCsrfToken() };
        if (token) headers['X-Bamboo-Token'] = token;
        const lost = 'Mất mạng, chưa chắc đã ghi. Bấm lại đúng nút vừa rồi, sẽ không bị ghi hai lần.';
        try {
            const res = await fetch(path, { method: body ? 'POST' : 'GET', credentials: 'same-origin', headers, body: body ? JSON.stringify(body) : undefined });
            const data = await res.json().catch(() => ({ ok: false, message: lost }));
            return { ...data, ok: res.ok && !!data.ok };
        } catch (e) {
            return { ok: false, message: body ? lost : 'Mất mạng, chưa tải được dịch vụ.' };
        }
    }

    window.openPosQuickServicesModal = async function(fromTable = false) {
        posQs.fromTable = fromTable;
        posQs.cart = [];
        posQs.payMethod = null;
        posQs.clientRef = makeRef();
        posQs.askTileId = null;
        posQs.otherQty = 1;
        document.getElementById('posQsAskBox')?.classList.add('d-none');
        document.getElementById('posQsOtherBox')?.classList.add('d-none');
        posQsResetSubPanels();
        const modalEl = document.getElementById('posQuickServicesModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        posQsRender();
        const data = await posQsFetch('/bamboo/api/pos/quick-services');
        if (!data.ok) alert(data.message || 'Chưa tải được dịch vụ.');
        posQs.tiles = Array.isArray(data.items) ? data.items : [];
        posQsRender();
    };

    function posQsRender() {
        const grid = document.getElementById('posQsTilesGrid');
        const html = posQs.tiles.map(t => {
            const key = 'tile-' + t.id;
            const c = posQs.cart.find(x => x.key === key);
            const qty = c ? c.qty : 0;
            const priceTxt = c ? fmtVnd(c.price) : (t.ask_price ? 'nhập giá' : fmtVnd(t.price));
            if (qty > 0) {
                return `<div class="col-6"><div class="p-2 rounded-3 h-100" style="border: 1.5px solid #0E7C86; background: #EDF6F6;">
                    <div class="d-flex justify-content-between gap-1 mb-2"><strong class="small">${esc(t.name)}</strong><span class="small text-muted">${priceTxt}</span></div>
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-sm btn-light border" style="min-width:36px;min-height:36px;" onclick="posQsStep('${key}',-1)">−</button>
                        <strong>${qty}</strong>
                        <button type="button" class="btn btn-sm btn-light border" style="min-width:36px;min-height:36px;" onclick="posQsStep('${key}',1)">+</button>
                    </div>
                </div></div>`;
            }
            return `<div class="col-6"><button type="button" class="btn btn-light border text-start w-100 p-2 rounded-3 h-100" style="min-height:70px; background:#fff;" onclick="posQsTap(${t.id})">
                <div class="fw-bold small">${esc(t.name)}</div>
                <div class="small text-muted mt-1">${priceTxt}</div>
            </button></div>`;
        });
        grid.innerHTML = html.join('') || '<div class="col-12 text-center text-muted py-3">Chưa có dịch vụ nào</div>';

        const listEl = document.getElementById('posQsCartList');
        if (posQs.cart.length === 0) {
            listEl.innerHTML = '<div class="text-muted small text-center py-4">Chưa chọn dịch vụ nào</div>';
        } else {
            listEl.innerHTML = posQs.cart.map(c => `
                <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-light">
                    <div class="small"><strong>${esc(c.name)}</strong> ×${c.qty}</div>
                    <div class="small fw-bold">${fmtVnd(c.price * c.qty)}</div>
                </div>
            `).join('');
        }
        const tot = posQs.cart.reduce((s, c) => s + c.price * c.qty, 0);
        document.getElementById('posQsTotalLabel').textContent = fmtVnd(tot) + ' đ';
        document.getElementById('posQsBtnWalkIn').disabled = posQs.cart.length === 0;
        document.getElementById('posQsBtnTable').disabled = posQs.cart.length === 0;
    }

    window.posQsTap = function(id) {
        const t = posQs.tiles.find(x => Number(x.id) === Number(id));
        if (!t) return;
        if (t.ask_price) {
            posQs.askTileId = t.id;
            document.getElementById('posQsAskTitle').textContent = 'Nhập giá: ' + t.name;
            const inp = document.getElementById('posQsAskInput');
            inp.value = '';
            document.getElementById('posQsAskBox').classList.remove('d-none');
            setTimeout(() => inp.focus(), 50);
            return;
        }
        posQs.cart.push({ key: 'tile-' + t.id, quick_service_id: t.id, name: t.name, price: Number(t.price), qty: 1 });
        posQsRender();
    };

    window.posQsCloseAsk = function() {
        posQs.askTileId = null;
        document.getElementById('posQsAskBox').classList.add('d-none');
    };

    window.posQsConfirmAsk = function() {
        const t = posQs.tiles.find(x => Number(x.id) === Number(posQs.askTileId));
        const price = Number(document.getElementById('posQsAskInput').value || 0);
        if (!t || price <= 0) return alert('Vui lòng nhập giá lớn hơn 0.');
        posQs.cart.push({ key: 'tile-' + t.id, quick_service_id: t.id, name: t.name, price, qty: 1 });
        posQsCloseAsk();
        posQsRender();
    };

    window.posQsStep = function(key, delta) {
        const idx = posQs.cart.findIndex(x => x.key === key);
        if (idx < 0) return;
        posQs.cart[idx].qty = Math.min(99, posQs.cart[idx].qty + delta);
        if (posQs.cart[idx].qty <= 0) posQs.cart.splice(idx, 1);
        posQsRender();
    };

    window.posQsToggleOtherBox = function() {
        document.getElementById('posQsOtherName').value = '';
        document.getElementById('posQsOtherPrice').value = '';
        document.getElementById('posQsOtherSaveTile').checked = false;
        posQs.otherQty = 1;
        document.getElementById('posQsOtherQty').value = '1';
        document.getElementById('posQsOtherBox').classList.toggle('d-none');
    };

    window.posQsStepOtherQty = function(d) {
        posQs.otherQty = Math.max(1, Math.min(99, posQs.otherQty + d));
        document.getElementById('posQsOtherQty').value = String(posQs.otherQty);
    };

    window.posQsAddOther = async function() {
        const name = document.getElementById('posQsOtherName').value.trim();
        const price = Number(document.getElementById('posQsOtherPrice').value || 0);
        const saveTile = document.getElementById('posQsOtherSaveTile').checked;
        if (!name || price <= 0) return alert('Vui lòng nhập tên và giá lớn hơn 0.');
        let qsId = null;
        if (saveTile) {
            const d = await posQsFetch('/bamboo/api/pos/quick-services/save', { name, price });
            if (!d.ok) {
                alert(d.message || 'Chưa lưu được ô bấm sẵn.');
            } else if (d.reused) {
                // Ô trùng tên có thể đang có giá khác hoặc đang tắt: vẫn bán đúng giá nhân viên vừa nhập.
                alert('Đã có ô tên này. Lần này bán theo giá vừa nhập.');
            } else if (d.tile) {
                qsId = d.tile.id;
                if (!posQs.tiles.find(x => Number(x.id) === Number(qsId))) posQs.tiles.push({ ...d.tile, ask_price: false });
            }
        }
        if (qsId) {
            const ex = posQs.cart.find(x => Number(x.quick_service_id) === Number(qsId));
            if (ex) ex.qty = Math.min(99, ex.qty + posQs.otherQty);
            else posQs.cart.push({ key: 'tile-' + qsId, quick_service_id: qsId, name, price, qty: posQs.otherQty });
        } else {
            posQs.cart.push({ key: 'custom-' + Date.now(), quick_service_id: null, name, price, qty: posQs.otherQty });
        }
        document.getElementById('posQsOtherBox').classList.add('d-none');
        posQsRender();
    };

    window.posQsResetSubPanels = function() {
        document.getElementById('posQsMainActions')?.classList.remove('d-none');
        document.getElementById('posQsWalkInPanel')?.classList.add('d-none');
        document.getElementById('posQsTablePanel')?.classList.add('d-none');
    };

    window.posQsShowWalkInPay = function() {
        posQs.payMethod = null;
        document.querySelectorAll('.pos-qs-pay-opt').forEach(b => b.classList.remove('active', 'btn-dark', 'text-white'));
        document.getElementById('posQsCashWrap').classList.add('d-none');
        document.getElementById('posQsPayNoPrint').disabled = true;
        document.getElementById('posQsPayPrint').disabled = true;
        document.getElementById('posQsMainActions').classList.add('d-none');
        document.getElementById('posQsWalkInPanel').classList.remove('d-none');
    };

    window.posQsSelectPay = function(m) {
        posQs.payMethod = m;
        document.querySelectorAll('.pos-qs-pay-opt').forEach(b => {
            const active = b.getAttribute('data-m') === m;
            b.classList.toggle('active', active);
            b.classList.toggle('btn-dark', active);
            b.classList.toggle('text-white', active);
        });
        const tot = posQs.cart.reduce((s, c) => s + c.price * c.qty, 0);
        if (m === 'cash') {
            document.getElementById('posQsCashWrap').classList.remove('d-none');
            document.getElementById('posQsCashInput').value = String(Math.round(tot));
            posQsUpdateChange();
        } else {
            document.getElementById('posQsCashWrap').classList.add('d-none');
        }
        document.getElementById('posQsPayNoPrint').disabled = false;
        document.getElementById('posQsPayPrint').disabled = false;
    };

    window.posQsUpdateChange = function() {
        const tot = posQs.cart.reduce((s, c) => s + c.price * c.qty, 0);
        const got = Number(document.getElementById('posQsCashInput').value || 0);
        document.getElementById('posQsChangeOut').textContent = fmtVnd(Math.max(0, got - tot)) + ' đ';
    };

    window.posQsShowTablePicker = function() {
        const sel = document.getElementById('posQsTableSelect');
        const openTables = (posState.tables || []).filter(t => t.session);
        const preferred = posQs.fromTable ? openTables.find(t => Number(t.id) === Number(selectedTableId)) : (openTables.length === 1 ? openTables[0] : null);
        sel.innerHTML = openTables.length === 0
            ? '<option value="">Không có bàn đang mở</option>'
            : '<option value="">Chọn bàn</option>' + openTables.map(t => `<option value="${Number(t.id)}">${esc(t.name)} · ${fmtVnd(t.session.total_amount)}</option>`).join('');
        sel.value = preferred ? String(preferred.id) : '';
        posQsSyncTableBtn();
        document.getElementById('posQsMainActions').classList.add('d-none');
        document.getElementById('posQsTablePanel').classList.remove('d-none');
    };

    window.posQsSyncTableBtn = function() {
        const sel = document.getElementById('posQsTableSelect');
        const t = (posState.tables || []).find(x => String(x.id) === sel.value);
        const btn = document.getElementById('posQsConfirmTblBtn');
        btn.disabled = !t;
        btn.textContent = t ? `Cộng ${fmtVnd(posQsTotal())} đ vào ${t.name}` : 'Chọn bàn để cộng';
    };

    window.posQsSubmitTable = async function() {
        if (posQs.submitting) return;
        const tableId = Number(document.getElementById('posQsTableSelect').value || 0);
        if (!tableId || posQs.cart.length === 0) return;
        posQs.submitting = true;
        try {
            const items = posQs.cart.map(c => c.quick_service_id
                ? { quick_service_id: c.quick_service_id, qty: c.qty, price: c.price }
                : { name: c.name, price: c.price, qty: c.qty });
            const data = await posQsFetch('/bamboo/api/pos/quick-services/sell', { target: 'table', table_id: tableId, client_ref: posQs.clientRef, expected_total: posQsTotal(), items });
            if (!data.ok) return alert(data.message || 'Không cộng được vào bàn');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('posQuickServicesModal')).hide();
            fetchPosState(true);
            if (data.proforma_printed) alert('Bàn đã in tạm tính, nhớ in lại');
        } finally {
            posQs.submitting = false;
        }
    };

    window.posQsSubmitWalkIn = async function(printReceipt) {
        if (posQs.submitting || !posQs.payMethod || posQs.cart.length === 0) return;
        posQs.submitting = true;
        try {
            const items = posQs.cart.map(c => c.quick_service_id
                ? { quick_service_id: c.quick_service_id, qty: c.qty, price: c.price }
                : { name: c.name, price: c.price, qty: c.qty });
            const cashVal = posQs.payMethod === 'cash' ? (Number(document.getElementById('posQsCashInput').value) || null) : null;
            const data = await posQsFetch('/bamboo/api/pos/quick-services/sell', {
                target: 'walk_in',
                payment_method: posQs.payMethod,
                cash_received: cashVal,
                print_receipt: !!printReceipt,
                lang: 'vi',
                client_ref: posQs.clientRef,
                expected_total: posQsTotal(),
                items,
            });
            if (!data.ok) return alert(data.message || 'Thu tiền thất bại');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('posQuickServicesModal')).hide();
            fetchPosState(true);
            posQsShowDoneBar(data, !!printReceipt);
        } finally {
            posQs.submitting = false;
        }
    };

    let doneTimer = null;
    let doneSessionId = null;
    function posQsShowDoneBar(data, printed) {
        const methods = { cod: 'tiền mặt', cash: 'tiền mặt', card: 'thẻ', bank_qr: 'chuyển khoản' };
        doneSessionId = data.session_id;
        document.getElementById('posQsDoneSub').textContent = `${fmtVnd(data.total_amount)} đ · ${methods[data.payment_method] || data.payment_method} · ${printed ? 'đang in bill' : 'không in'}`;
        const btn = document.getElementById('posQsDonePrint');
        btn.classList.toggle('d-none', printed);
        btn.disabled = false;
        btn.textContent = 'In bill';
        document.getElementById('posQsDoneBar').classList.remove('d-none');
        clearTimeout(doneTimer);
        doneTimer = setTimeout(() => document.getElementById('posQsDoneBar').classList.add('d-none'), 10000);
    }

    window.posQsPrintDone = async function() {
        const btn = document.getElementById('posQsDonePrint');
        if (!doneSessionId || btn.disabled) return;
        btn.disabled = true;
        btn.textContent = 'Đang in...';
        const data = await posQsFetch('/bamboo/api/v1/mobile/print-jobs/reprint', {
            type: 'receipt', session_id: doneSessionId, lang: 'vi',
            paper_width: document.getElementById('posPaperWidth')?.value || '80mm',
        });
        btn.textContent = data.ok ? 'Đã gửi in' : 'In bill';
        btn.disabled = data.ok;
        if (!data.ok) alert(data.message || 'Không in được bill');
    };
})();
</script>
<div id="posQsDoneBar" class="d-none" role="status" style="position: fixed; left: 24px; bottom: 24px; z-index: 1080; display: flex; align-items: center; gap: 20px; padding: 12px 16px; border-radius: 14px; background: #1B2A2E; color: #fff; box-shadow: 0 8px 24px rgba(0,0,0,.25);">
    <div><div class="fw-bold">Đã thu dịch vụ · Khách lẻ</div><div class="small" id="posQsDoneSub"></div></div>
    <button type="button" id="posQsDonePrint" class="btn fw-bold" style="min-height: 44px; border: 1.5px solid #F3D29B; color: #F3D29B;" onclick="posQsPrintDone()">In bill</button>
</div>
</body>
</html>
