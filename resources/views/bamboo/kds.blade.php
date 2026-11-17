<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Màn Hình Bếp & Quầy Bar (KDS + Auto-Print Relay) — Bamboo Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            background: #111827;
            color: #F9FAFB;
            min-height: 100vh;
        }
        .kds-ticket {
            background: #1F2937;
            border-radius: 14px;
            border: 2px solid #374151;
            overflow: hidden;
            transition: all 0.2s ease-in-out;
        }
        .kds-ticket:hover {
            border-color: #6B7280;
            box-shadow: 0 8px 24px rgba(0,0,0,0.35);
        }
        .kds-ticket.pending {
            border-color: #F59E0B;
            box-shadow: 0 0 15px rgba(245, 158, 11, 0.2);
        }
        .kds-ticket.completed {
            border-color: #10B981;
            opacity: 0.9;
        }
        .kds-ticket.wait-warning {
            border-color: #EA580C !important;
            box-shadow: 0 0 18px rgba(234, 88, 12, 0.45);
        }
        .kds-ticket.wait-overdue {
            border-color: #EF4444 !important;
            border-width: 3px !important;
            animation: kdsOverduePulse 1s infinite !important;
        }
        @keyframes kdsOverduePulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.85); }
            50% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        }
        .kds-header-kitchen {
            background: linear-gradient(135deg, #9E2A2B 0%, #7F1D1D 100%);
            color: #fff;
            padding: 10px 14px;
        }
        .kds-header-bar {
            background: linear-gradient(135deg, #1E3A8A 0%, #172554 100%);
            color: #fff;
            padding: 10px 14px;
        }
        .status-chip {
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-trash-quick {
            opacity: 0.8;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .btn-trash-quick:hover {
            opacity: 1;
            transform: scale(1.15);
        }
    </style>
</head>
<body>

<header class="bg-black py-2 px-3 border-bottom border-warning border-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex align-items-center gap-2">
        <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo" style="height: 38px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
        <div>
            <h5 class="mb-0 fw-bold text-warning">TRẠM ĐIỀU PHỐI BẾP NÓNG & QUẦY BAR (KDS & PRINT HUB)</h5>
            <small class="text-white-50">Tự động tách phiếu theo vị trí bàn (Trong Nhà & Bãi Cát) • Khổ giấy 80mm / 58mm</small>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <!-- QUICK CLEANUP DROPDOWN -->
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-danger dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-trash-can me-1"></i> Dọn Dẹp Phiếu
            </button>
            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow border-secondary">
                <li><h6 class="dropdown-header text-uppercase text-secondary fw-bold" style="font-size: 11px;">Tùy chọn xóa phiếu</h6></li>
                <li>
                    <a class="dropdown-item text-warning" href="javascript:void(0)" onclick="clearKdsTickets('test')">
                        <i class="fa-solid fa-flask text-warning me-2"></i> Xóa các phiếu Test / Thử nghiệm
                    </a>
                </li>
                <li>
                    <a class="dropdown-item text-info" href="javascript:void(0)" onclick="clearKdsTickets('printed')">
                        <i class="fa-solid fa-check-double text-info me-2"></i> Xóa các phiếu Đã in / Đã hoàn thành
                    </a>
                </li>
                <li><hr class="dropdown-divider border-secondary"></li>
                <li>
                    <a class="dropdown-item text-danger fw-bold" href="javascript:void(0)" onclick="clearKdsTickets('all')">
                        <i class="fa-solid fa-trash-can text-danger me-2"></i> Xóa TOÀN BỘ phiếu KDS
                    </a>
                </li>
            </ul>
        </div>

        <!-- Hạng mục 3: Âm thanh thông báo phân luồng Bếp Nóng & Quầy Bar -->
        <button type="button" class="btn btn-sm btn-outline-warning" id="kdsSoundBtn" onclick="toggleKdsSound()" title="Bật / Tắt âm báo khi có món mới">
            <i class="fa-solid fa-volume-high me-1" id="kdsSoundIcon"></i> <span id="kdsSoundLabel">Chuông: BẬT</span>
        </button>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="playKitchenChime()" title="Nghe thử tiếng chuông Bếp Nóng">
            <i class="fa-solid fa-bell me-1"></i> Chuông Bếp
        </button>
        <button type="button" class="btn btn-sm btn-outline-info" onclick="playBarBell()" title="Nghe thử tiếng chuông Quầy Bar">
            <i class="fa-solid fa-martini-glass-citrus me-1"></i> Chuông Bar
        </button>

        <!-- Hạng mục 1: Báo Hết Món Nhanh (86) Trên KDS -->
        <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="openKdsSoldOutModal()" title="Bếp / Bar báo hết món tức thì">
            <i class="fa-solid fa-ban me-1"></i> Báo Hết Món (86) <span id="kdsSoldOutBadge" class="badge bg-danger ms-1">0</span>
        </button>

        <button type="button" class="btn btn-sm btn-outline-light" onclick="pollKds()" title="Làm mới dữ liệu ngay lập tức">
            <i class="fa-solid fa-rotate me-1" id="refreshIcon"></i> Làm mới
        </button>
        <a href="/admin/bamboo-cms" class="btn btn-sm btn-outline-warning fw-bold">
            <i class="fa-solid fa-sliders me-1"></i> Quản Trị CMS
        </a>
        <a href="/pos" class="btn btn-sm btn-warning fw-bold">
            <i class="fa-solid fa-cash-register me-1"></i> Sơ Đồ Bàn (POS)
        </a>
        <a href="/" class="btn btn-sm btn-outline-light">
            <i class="fa-solid fa-globe me-1"></i> Trang Chủ
        </a>
    </div>
</header>

<!-- STATUS FILTER BAR -->
<div class="bg-dark bg-opacity-50 border-bottom border-secondary py-2 px-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small text-secondary fw-semibold me-1"><i class="fa-solid fa-filter me-1"></i>Xem phiếu:</span>
            <button type="button" class="btn btn-sm btn-light fw-bold status-chip active" id="chipFilterActive" onclick="setKdsFilter('active', this)">
                🔥 Đang chế biến / Chờ bưng (<span id="activeFilterCount">0</span>)
            </button>
            <button type="button" class="btn btn-sm btn-outline-warning fw-semibold status-chip" id="chipFilterPending" onclick="setKdsFilter('pending', this)">
                ⏳ Chờ xử lý / Mới (<span id="pendingFilterCount">0</span>)
            </button>
            <button type="button" class="btn btn-sm btn-outline-success fw-semibold status-chip" id="chipFilterReady" onclick="setKdsFilter('ready', this)">
                ✅ Báo món xong (<span id="readyFilterCount">0</span>)
            </button>
            <button type="button" class="btn btn-sm btn-outline-info fw-semibold status-chip" id="chipFilterServed" onclick="setKdsFilter('served', this)">
                🍽️ Đã lên bàn (<span id="servedFilterCount">0</span>)
            </button>
        </div>
        <div class="small text-secondary d-flex align-items-center gap-2">
            <span class="text-success"><i class="fa-solid fa-circle fa-2xs me-1"></i>Tự động cập nhật trực tiếp</span>
            <span class="text-white-50">| Lần cuối: <strong id="lastPollTime" class="text-white">--:--:--</strong></span>
        </div>
    </div>
</div>

<div class="container-fluid py-3">
    <div class="row g-3">
        <!-- COLUMN 1: KITCHEN TICKETS (STARTERS & SEAFOOD) -->
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center bg-danger bg-opacity-25 border border-danger rounded-3 p-2 px-3 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="mb-0 fw-bold text-warning"><i class="fa-solid fa-fire-burner me-2 text-danger"></i>TRẠM BẾP NÓNG (Khai Vị & Hải Sản)</h5>
                    <span class="badge bg-danger" id="kitchenCountBadge">0 phiếu</span>
                </div>
                <button type="button" class="btn btn-xs btn-outline-danger text-white py-1 px-2 fw-semibold" onclick="clearKdsTickets('kitchen')" title="Xóa toàn bộ phiếu trạm Bếp">
                    <i class="fa-solid fa-broom me-1"></i> Dọn trạm Bếp
                </button>
            </div>
            <div class="row g-3" id="kitchenTicketsGrid"></div>
        </div>

        <!-- COLUMN 2: BAR TICKETS (DRINKS & JUICE) -->
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center bg-success bg-opacity-25 border border-success rounded-3 p-2 px-3 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="mb-0 fw-bold text-info"><i class="fa-solid fa-martini-glass-citrus me-2 text-success"></i>QUẦY PHA CHẾ & ĐỒ UỐNG (Bia, Nước Ngọt & Nước Ép)</h5>
                    <span class="badge bg-success" id="barCountBadge">0 phiếu</span>
                </div>
                <button type="button" class="btn btn-xs btn-outline-success text-white py-1 px-2 fw-semibold" onclick="clearKdsTickets('bar')" title="Xóa toàn bộ phiếu quầy Bar">
                    <i class="fa-solid fa-broom me-1"></i> Dọn quầy Bar
                </button>
            </div>
            <div class="row g-3" id="barTicketsGrid"></div>
        </div>
    </div>
</div>

<!-- TOAST NOTIFICATION CONTAINER -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 2000;">
    <div id="kdsToast" class="toast align-items-center text-bg-dark border-warning border-2" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="kdsToastMsg">
                Đã xử lý!
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const KDS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let currentFilter = 'active'; // 'active', 'pending', 'ready', 'served'
    let rawJobsCache = [];

    function showKdsToast(msg, isSuccess = true) {
        const toastEl = document.getElementById('kdsToast');
        const msgEl = document.getElementById('kdsToastMsg');
        msgEl.innerHTML = msg;
        toastEl.className = 'toast align-items-center text-bg-dark border-2 ' + (isSuccess ? 'border-success' : 'border-danger');
        const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
        toast.show();
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function callPosApi(payload) {
        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('token') || localStorage.getItem('bamboo_pos_token') || '';
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': KDS_CSRF
        };
        if (token) {
            headers['X-Bamboo-Token'] = token;
            headers['Authorization'] = 'Bearer ' + token;
        }
        const endpoint = token ? `/bamboo/api/pos/action?token=${encodeURIComponent(token)}` : '/bamboo/api/pos/action';
        const res = await fetch(endpoint, {
            method: 'POST',
            headers: headers,
            body: JSON.stringify(payload)
        });
        return await res.json();
    }

    async function pollKds() {
        const icon = document.getElementById('refreshIcon');
        if (icon) icon.classList.add('fa-spin');
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const token = urlParams.get('token') || localStorage.getItem('bamboo_pos_token') || '';
            const endpoint = token ? `/bamboo/api/pos/poll?token=${encodeURIComponent(token)}` : '/bamboo/api/pos/poll';
            const headers = { 'Accept': 'application/json' };
            if (token) headers['X-Bamboo-Token'] = token;

            const res = await fetch(endpoint, { headers });
            const data = await res.json();
            if (!data.ok) return;

            // Hạng mục 3: Phát hiện phiếu mới để phát chuông Bếp Nóng hoặc Quầy Bar
            const newRawJobs = data.recent_print_jobs || [];
            if (hasInitialKdsPolled && kdsSoundEnabled) {
                const prevPendingIds = new Set(rawJobsCache.filter(j => j.status === 'pending').map(j => j.id));
                let hasNewKitchen = false;
                let hasNewBar = false;

                newRawJobs.filter(j => j.status === 'pending').forEach(j => {
                    if (!prevPendingIds.has(j.id)) {
                        if (j.station === 'kitchen') hasNewKitchen = true;
                        if (j.station === 'bar') hasNewBar = true;
                    }
                });

                if (hasNewKitchen) playKitchenChime();
                if (hasNewBar) playBarBell();
            }
            hasInitialKdsPolled = true;

            rawJobsCache = newRawJobs;

            // Hạng mục 1: Cập nhật danh sách món và số lượng món hết hàng
            allDishesCache = data.all_dishes || [];
            soldOutMenuIds = new Set(data.sold_out_ids || []);
            const soBadge = document.getElementById('kdsSoldOutBadge');
            if (soBadge) soBadge.innerText = soldOutMenuIds.size;

            // Update badge counts
            const activeCount = rawJobsCache.filter(j => j.status !== 'served').length;
            const pendingCount = rawJobsCache.filter(j => j.status === 'pending').length;
            const readyCount = rawJobsCache.filter(j => (j.status === 'ready' || j.status === 'completed') && j.status !== 'served').length;
            const servedCount = rawJobsCache.filter(j => j.status === 'served').length;

            const elActive = document.getElementById('activeFilterCount');
            const elPending = document.getElementById('pendingFilterCount');
            const elReady = document.getElementById('readyFilterCount');
            const elServed = document.getElementById('servedFilterCount');
            if (elActive) elActive.innerText = activeCount;
            if (elPending) elPending.innerText = pendingCount;
            if (elReady) elReady.innerText = readyCount;
            if (elServed) elServed.innerText = servedCount;
            document.getElementById('lastPollTime').innerText = data.timestamp || new Date().toLocaleTimeString('vi-VN');

            renderKdsViews();
        } catch (e) {
            console.error('KDS Poll Error:', e);
        } finally {
            if (icon) icon.classList.remove('fa-spin');
        }
    }

    function setKdsFilter(filter, btn) {
        currentFilter = filter;
        document.querySelectorAll('.status-chip').forEach(b => {
            b.classList.remove('active', 'btn-light');
            if (b.id === 'chipFilterActive') b.classList.add('btn-outline-light');
            if (b.id === 'chipFilterPending') b.classList.add('btn-outline-warning');
            if (b.id === 'chipFilterReady') b.classList.add('btn-outline-success');
            if (b.id === 'chipFilterServed') b.classList.add('btn-outline-info');
        });
        btn.classList.add('active', 'btn-light');
        renderKdsViews();
    }

    function renderKdsViews() {
        let filtered = rawJobsCache;
        if (currentFilter === 'active') {
            filtered = rawJobsCache.filter(j => j.status !== 'served');
        } else if (currentFilter === 'pending') {
            filtered = rawJobsCache.filter(j => j.status === 'pending');
        } else if (currentFilter === 'ready') {
            filtered = rawJobsCache.filter(j => (j.status === 'ready' || j.status === 'completed') && j.status !== 'served');
        } else if (currentFilter === 'served') {
            filtered = rawJobsCache.filter(j => j.status === 'served');
        }

        const kitchenJobs = filtered.filter(j => j.station === 'kitchen');
        const barJobs = filtered.filter(j => j.station === 'bar');

        document.getElementById('kitchenCountBadge').innerText = kitchenJobs.length + ' phiếu';
        document.getElementById('barCountBadge').innerText = barJobs.length + ' phiếu';

        document.getElementById('kitchenTicketsGrid').innerHTML = renderStationCards(kitchenJobs, 'kitchen');
        document.getElementById('barTicketsGrid').innerHTML = renderStationCards(barJobs, 'bar');
    }

    function renderStationCards(jobs, station) {
        if (jobs.length === 0) {
            return `
                <div class="col-12">
                    <div class="text-center text-secondary py-5 border border-secondary border-dashed rounded-3">
                        <i class="fa-solid fa-clipboard-check fa-2x mb-2 opacity-50"></i>
                        <div>Chưa có phiếu order nào tại trạm này</div>
                    </div>
                </div>`;
        }
        return jobs.map(j => {
            const p = j.payload || {};
            const tableName = p.table_name || 'MANG VỀ';
            const isPending = j.status === 'pending';
            const isCompleted = j.status === 'completed';
            const isVoidTicket = (j.job_type === 'void_station_ticket') || !!p.is_void_ticket;
            const isTest = (p.table_name && (p.table_name.toLowerCase().includes('test') || p.table_name.toLowerCase().includes('demo')))
                || (p.order_note && (p.order_note.toLowerCase().includes('test') || p.order_note.toLowerCase().includes('demo')));

            const itemsHtml = (p.items || []).map(it => {
                const isCancelled = isVoidTicket || !!it.is_cancelled;
                return `
                    <div class="d-flex justify-content-between align-items-start border-bottom border-secondary border-opacity-50 py-1">
                        <div>
                            ${isCancelled ? `
                                <div class="fw-bold fs-6 text-danger text-decoration-line-through d-flex align-items-baseline gap-2">
                                    <span class="flex-grow-1"><s>${escapeHtml(it.name_vi || it.name)} - ${it.qty}</s></span>
                                    <span class="badge bg-danger ms-1" style="font-size:10px;">❌ ĐÃ HỦY</span>
                                </div>
                                <div class="text-danger small mt-1 fw-bold">
                                    🛑 DỪNG CHẾ BIẾN! ${p.cancel_reason || it.cancel_reason ? `(Lý do: ${escapeHtml(p.cancel_reason || it.cancel_reason)})` : ''}
                                </div>
                            ` : `
                                <div class="fw-bold fs-6 text-white d-flex align-items-baseline gap-2">
                                    <span class="flex-grow-1">${escapeHtml(it.name_vi || it.name)}</span>
                                    <span class="badge bg-warning text-dark px-2 py-1 fw-bold" style="font-size: 14px;">${it.qty}</span>
                                    ${it.is_custom ? '<span class="badge bg-info text-dark" style="font-size:10px;">Món ngoài</span>' : ''}
                                </div>
                                ${it.note ? `<div class="badge bg-warning text-dark mt-1">* Ghi chú: ${escapeHtml(it.note)}</div>` : ''}
                            `}
                        </div>
                    </div>
                `;
            }).join('');

            const waitLevel = p.wait_level || 'normal';
            const waitingMins = p.waiting_minutes || 0;
            const tableOpenedDisplay = p.table_opened_at_display || p.created_at_display || '';
            const orderConfirmedDisplay = p.order_confirmed_at_display || p.created_at_display || '';
            let waitTicketClass = '';
            let waitBadgeHtml = '';
            if (!isCompleted && j.status !== 'served') {
                if (waitLevel === 'overdue') {
                    waitTicketClass = ' wait-overdue';
                    waitBadgeHtml = `<span class="badge bg-danger text-white border border-light"><i class="fa-solid fa-triangle-exclamation fa-beat me-1"></i>🚨 QUÁ HẠN ${waitingMins} PHÚT</span>`;
                } else if (waitLevel === 'warning') {
                    waitTicketClass = ' wait-warning';
                    waitBadgeHtml = `<span class="badge bg-warning text-dark">⚠️ Chờ ${waitingMins} phút</span>`;
                }
            }

            return `
                <div class="col-md-6" id="kds-card-${j.id}">
                    <div class="kds-ticket ${isVoidTicket ? 'border-danger border-3 shadow-lg' : (isPending ? 'pending' : (isCompleted ? 'completed' : ''))}${waitTicketClass}">
                        <div class="${isVoidTicket ? 'bg-danger text-white' : (station === 'bar' ? 'kds-header-bar' : 'kds-header-kitchen')} d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold fs-5 d-flex flex-wrap align-items-center gap-1">
                                    <span>${escapeHtml(tableName)}</span>
                                    ${waitBadgeHtml}
                                    ${isVoidTicket ? '<span class="badge bg-black text-danger fw-extrabold border border-danger">❌ BÁO HỦY MÓN</span>' : ''}
                                    ${isTest ? '<span class="badge bg-warning text-dark" style="font-size:10px;">🧪 TEST</span>' : ''}
                                </div>
                                <small class="${isVoidTicket ? 'text-white' : 'text-warning'} fw-semibold">Khu vực: ${escapeHtml(p.zone_name || 'Online')} • ${p.guest_count ? `👥 ${p.guest_count} khách • ` : ''}Lượt #${p.round_number || 1}</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge ${isVoidTicket ? 'bg-dark text-danger border border-danger' : (j.status === 'served' ? 'bg-info text-dark' : (j.status === 'ready' ? 'bg-success text-white' : (j.status === 'cooking' ? 'bg-warning text-dark' : (isPending ? 'bg-warning text-dark' : 'bg-secondary'))))}">
                                    ${isVoidTicket ? '🛑 DỪNG LÀM' : (j.status === 'served' ? 'ĐÃ LÊN BÀN' : (j.status === 'ready' ? 'MÓN XONG' : (j.status === 'cooking' ? 'ĐANG NẤU' : (isPending ? 'MỚI' : 'ĐÃ IN'))))}
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2 border-0 text-white btn-trash-quick" onclick="deletePrintTicket(${j.id}, '${escapeHtml(tableName)} (Đơn #${p.order_id || j.id})')" title="Xóa phiếu này">
                                    <i class="fa-solid fa-trash-can text-danger"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="p-2 mb-2 rounded bg-black bg-opacity-50 border ${waitLevel === 'overdue' ? 'border-danger' : (waitLevel === 'warning' ? 'border-warning' : 'border-secondary')} small">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-white-50">🕒 Giờ khách vào bàn:</span>
                                    <strong class="text-warning">${escapeHtml(tableOpenedDisplay)}</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-white-50">✅ Giờ xác nhận order:</span>
                                    <strong class="text-info">${escapeHtml(orderConfirmedDisplay)}</strong>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small text-info mb-1">
                                <span><i class="fa-solid fa-print me-1"></i>${escapeHtml(p.printer_name || (station === 'bar' ? 'Máy In Quầy Bar #1' : 'Máy In Bếp Nóng #1'))}</span>
                                <span class="badge bg-secondary">${escapeHtml(p.printer_target || j.paper_width || '80mm')}</span>
                            </div>
                            <div class="small text-secondary mb-2">Mã phiếu #${j.id} • Đơn #${p.order_id || 'N/A'}</div>
                            <div class="mb-3">${itemsHtml}</div>
                            
                            <!-- INTERACTIVE TOUCH BUMP BAR (BÁO MÓN XONG TỨC THÌ) -->
                            <div class="p-2 rounded bg-black bg-opacity-40 mb-2 border border-secondary border-opacity-50">
                                <div class="small fw-bold text-warning mb-1"><i class="fa-solid fa-bell fa-shake me-1"></i>ĐIỀU PHỐI BẾP & BAR (BUMP BAR):</div>
                                <div class="btn-group w-100" role="group">
                                    <button type="button" class="btn btn-sm ${j.status === 'cooking' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning'}" onclick="bumpTicketStatus(${j.id}, 'cooking')" title="Báo cho Thu Ngân & Phục vụ biết Bếp/Bar đang chế biến">
                                        🔥 Đang Nấu
                                    </button>
                                    <button type="button" class="btn btn-sm ${j.status === 'ready' ? 'btn-success text-white fw-bold py-2' : 'btn-outline-success py-2'}" onclick="bumpTicketStatus(${j.id}, 'ready')" title="Báo món đã xong: Phát chuông & thông báo POS">
                                        ✅ BÁO MÓN XONG
                                    </button>
                                    <button type="button" class="btn btn-sm ${j.status === 'served' ? 'btn-info fw-bold' : 'btn-outline-info'}" onclick="bumpTicketStatus(${j.id}, 'served')" title="Đã lên bàn: Ẩn order ngay lập tức khỏi Bếp & Bar">
                                        🍽️ Đã Lên Bàn
                                    </button>
                                </div>
                                ${j.status === 'served' ? `
                                    <div class="mt-2 text-center d-flex justify-content-between align-items-center bg-info bg-opacity-10 border border-info border-opacity-50 rounded p-1 px-2">
                                        <span class="text-info fw-bold small"><i class="fa-solid fa-check-double me-1"></i>Đã phục vụ lên bàn</span>
                                        <button type="button" class="btn btn-xs btn-outline-warning fw-bold py-0" onclick="bumpTicketStatus(${j.id}, 'cooking')" title="Đưa order quay lại bếp nấu tiếp">
                                            ↩️ Trả về bếp
                                        </button>
                                    </div>
                                ` : ''}
                            </div>
                            
                            <!-- ACTION BUTTONS TOOLBAR -->
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold flex-grow-1 shadow-sm" onclick="reprintKdsTicket(${j.id}, '${escapeHtml(tableName)}', '${j.paper_width || '80mm'}')" title="In lại phiếu chế biến ra máy in nhiệt">
                                    <i class="fa-solid fa-print me-1"></i> IN LẠI PHIẾU (${j.paper_width || '80mm'})
                                </button>
                                <div class="btn-group btn-group-sm">
                                    <a href="${j.print_url_80}&autoprint=1" target="_blank" class="btn btn-outline-light py-1 px-2" title="In khổ 80mm">80mm</a>
                                    <a href="${j.print_url_58}&autoprint=1" target="_blank" class="btn btn-outline-light py-1 px-2" title="In khổ 58mm">58mm</a>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="deletePrintTicket(${j.id}, '${escapeHtml(tableName)} (Đơn #${p.order_id || j.id})')" title="Xóa vĩnh viễn phiếu này">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    // Reprint Ticket to Thermal Printer
    async function reprintKdsTicket(jobId, tableName, paper = '80mm') {
        showKdsToast('🖨️ Đang kích hoạt in lại phiếu #' + jobId + '...');
        try {
            const res = await callPosApi({
                action: 'reprint_print_job',
                job_id: jobId,
                paper: paper
            });
            if (res.ok) {
                showKdsToast('🖨️ ' + (res.message || 'Đã gửi lệnh in lại tới máy in LAN (192.168.1.199)!'), true);
                await pollKds();
            } else {
                alert(res.message || 'Không thể in lại phiếu');
            }
        } catch (e) {
            alert('Lỗi kết nối khi in lại phiếu: ' + e.message);
        }
    }

    // Bump Ticket Status (Cooking / Ready / Served)
    async function bumpTicketStatus(jobId, status) {
        if (status === 'served' && currentFilter !== 'served') {
            const el = document.getElementById('kds-card-' + jobId);
            if (el) {
                el.style.transition = 'all 0.35s cubic-bezier(0.4, 0, 0.2, 1)';
                el.style.opacity = '0';
                el.style.transform = 'scale(0.85)';
            }
            showKdsToast('🍽️ Đã lên bàn — Đang ẩn order khỏi màn hình Bếp & Bar...', true);
            const target = rawJobsCache.find(j => j.id === jobId);
            if (target) {
                target.status = 'served';
                setTimeout(() => {
                    renderKdsViews();
                }, 300);
            }
        } else {
            showKdsToast('⏳ Đang cập nhật trạng thái trạm...');
        }

        try {
            const res = await callPosApi({
                action: 'kds_bump_job',
                job_id: jobId,
                status: status
            });
            if (res.ok) {
                if (status === 'served') {
                    showKdsToast('🍽️ ' + (res.message || 'Món đã lên bàn! Đã ẩn khỏi màn hình Bếp & Bar.'), true);
                } else {
                    showKdsToast('🔔 ' + (res.message || 'Đã cập nhật trạng thái món!'), true);
                }
                await pollKds();
            } else {
                alert(res.message || 'Lỗi cập nhật trạm');
                await pollKds();
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
            await pollKds();
        }
    }

    // Single Ticket Deletion
    async function deletePrintTicket(jobId, label) {
        if (!confirm(`Bạn có chắc chắn muốn XÓA VĨNH VIỄN phiếu order "${label}" khỏi màn hình Bếp / Quầy Bar không?`)) {
            return;
        }

        // Optimistic UI removal
        const card = document.getElementById(`kds-card-${jobId}`);
        if (card) card.style.opacity = '0.3';

        try {
            const res = await callPosApi({
                action: 'delete_print_job',
                job_id: jobId,
                delete_order: true
            });

            if (res.ok) {
                showKdsToast('🗑️ ' + (res.message || 'Đã xóa phiếu order thành công!'));
                rawJobsCache = rawJobsCache.filter(j => j.id !== jobId);
                renderKdsViews();
            } else {
                alert(res.message || 'Lỗi khi xóa phiếu order');
                pollKds();
            }
        } catch (e) {
            alert('Lỗi kết nối khi xóa phiếu: ' + e.message);
            pollKds();
        }
    }

    // Mark Ticket as Done
    async function completePrintTicket(jobId) {
        try {
            const res = await callPosApi({
                action: 'complete_print_job',
                job_id: jobId
            });

            if (res.ok) {
                showKdsToast('✅ ' + (res.message || 'Đã đánh dấu hoàn thành món!'));
                pollKds();
            } else {
                alert(res.message || 'Lỗi khi cập nhật trạng thái phiếu');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    // Bulk Tickets Cleanup
    async function clearKdsTickets(mode) {
        let confirmMsg = '';
        let stationParam = 'all';

        if (mode === 'test') {
            confirmMsg = 'Bạn có chắc chắn muốn XÓA TẤT CẢ các phiếu TEST / THỬ NGHIỆM khỏi màn hình KDS không?';
        } else if (mode === 'printed') {
            confirmMsg = 'Bạn có chắc muốn XÓA TẤT CẢ các phiếu ĐÃ IN / ĐÃ HOÀN THÀNH khỏi màn hình KDS?';
        } else if (mode === 'kitchen') {
            confirmMsg = 'Bạn có chắc muốn XÓA TOÀN BỘ phiếu tại TRẠM BẾP NÓNG?';
            stationParam = 'kitchen';
        } else if (mode === 'bar') {
            confirmMsg = 'Bạn có chắc muốn XÓA TOÀN BỘ phiếu tại QUẦY PHA CHẾ & BAR?';
            stationParam = 'bar';
        } else if (mode === 'all') {
            confirmMsg = '⚠️ CẢNH BÁO: Thao tác này sẽ XÓA TOÀN BỘ tất cả phiếu order hiện có trên màn hình KDS!\nBạn có chắc chắn muốn thực hiện không?';
        }

        if (!confirm(confirmMsg)) return;

        try {
            const res = await callPosApi({
                action: 'clear_print_jobs',
                mode: mode,
                station: stationParam,
                delete_order: mode === 'test'
            });

            if (res.ok) {
                showKdsToast('🧹 ' + (res.message || 'Đã dọn dẹp phiếu thành công!'));
                pollKds();
            } else {
                alert(res.message || 'Lỗi khi dọn dẹp phiếu');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    // ==============================================================
    // HẠNG MỤC 3: PHÂN BIỆT ÂM THANH BẾP NÓNG & QUẦY BAR (WEB AUDIO)
    // ==============================================================
    let audioCtx = null;
    let kdsSoundEnabled = localStorage.getItem('kds_sound_enabled') !== '0';
    let allDishesCache = [];
    let soldOutMenuIds = new Set();
    let hasInitialKdsPolled = false;

    function updateSoundButtonUi() {
        const btn = document.getElementById('kdsSoundBtn');
        const label = document.getElementById('kdsSoundLabel');
        const icon = document.getElementById('kdsSoundIcon');
        if (!btn || !label || !icon) return;

        if (kdsSoundEnabled) {
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-outline-warning');
            icon.className = 'fa-solid fa-volume-high me-1';
            label.innerText = 'Chuông: BẬT';
        } else {
            btn.classList.remove('btn-outline-warning');
            btn.classList.add('btn-outline-secondary');
            icon.className = 'fa-solid fa-volume-xmark me-1';
            label.innerText = 'Chuông: TẮT';
        }
    }

    function toggleKdsSound() {
        kdsSoundEnabled = !kdsSoundEnabled;
        localStorage.setItem('kds_sound_enabled', kdsSoundEnabled ? '1' : '0');
        updateSoundButtonUi();
        if (kdsSoundEnabled) {
            playKitchenChime();
            showKdsToast('🔔 Âm thanh chuông báo KDS đã BẬT!');
        } else {
            showKdsToast('🔇 Âm thanh chuông báo KDS đã TẮT.');
        }
    }

    function getAudioContext() {
        if (!audioCtx) {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
        return audioCtx;
    }

    // 1. Chuông Bếp Nóng: Chuông trầm vang dứt khoát (Gong 440Hz -> 330Hz)
    function playKitchenChime() {
        if (!kdsSoundEnabled) return;
        try {
            const ctx = getAudioContext();
            const now = ctx.currentTime;

            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'triangle';
            osc1.frequency.setValueAtTime(440, now);
            osc1.frequency.exponentialRampToValueAtTime(330, now + 0.9);
            gain1.gain.setValueAtTime(0.4, now);
            gain1.gain.exponentialRampToValueAtTime(0.001, now + 1.0);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start(now);
            osc1.stop(now + 1.0);

            const osc2 = ctx.createOscillator();
            const gain2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(220, now);
            gain2.gain.setValueAtTime(0.3, now);
            gain2.gain.exponentialRampToValueAtTime(0.001, now + 1.2);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(now);
            osc2.stop(now + 1.2);
        } catch (e) {
            console.warn('Audio chime error:', e);
        }
    }

    // 2. Chuông Quầy Bar: Tiếng chuông pha chế đồ uống thanh cao (Ding-Ding 1046Hz -> 1318Hz)
    function playBarBell() {
        if (!kdsSoundEnabled) return;
        try {
            const ctx = getAudioContext();
            const now = ctx.currentTime;

            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(1046.5, now);
            gain1.gain.setValueAtTime(0.35, now);
            gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.45);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start(now);
            osc1.stop(now + 0.45);

            const osc2 = ctx.createOscillator();
            const gain2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(1318.5, now + 0.12);
            gain2.gain.setValueAtTime(0.001, now);
            gain2.gain.setValueAtTime(0.4, now + 0.12);
            gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.7);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(now + 0.12);
            osc2.stop(now + 0.7);
        } catch (e) {
            console.warn('Audio bell error:', e);
        }
    }

    // ==============================================================
    // HẠNG MỤC 1: BÁO HẾT MÓN NHANH TẠI BẾP & BAR (86 MODAL)
    // ==============================================================
    function openKdsSoldOutModal() {
        renderKdsSoldOutTable();
        new bootstrap.Modal(document.getElementById('kdsSoldOutModal')).show();
    }

    function filterKdsSoldOutList() {
        renderKdsSoldOutTable();
    }

    function renderKdsSoldOutTable() {
        const query = (document.getElementById('kdsSoldOutSearch')?.value || '').toLowerCase().trim();
        const station = document.getElementById('kdsSoldOutStationFilter')?.value || 'all';
        const tbody = document.getElementById('kdsSoldOutTbody');
        if (!tbody) return;

        let filtered = allDishesCache;
        if (station === 'kitchen') filtered = filtered.filter(d => (d.printer_station || 'kitchen') === 'kitchen');
        else if (station === 'bar') filtered = filtered.filter(d => (d.printer_station || 'kitchen') === 'bar');
        else if (station === 'sold_out_only') filtered = filtered.filter(d => soldOutMenuIds.has(d.menu_id) || Boolean(d.is_sold_out));

        if (query) {
            filtered = filtered.filter(d => {
                const hay = ((d.menu_name_vi || '') + ' ' + (d.menu_name || '')).toLowerCase();
                return hay.includes(query);
            });
        }

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-3">Không tìm thấy món phù hợp</td></tr>`;
            return;
        }

        tbody.innerHTML = filtered.map(d => {
            const isSoldOut = soldOutMenuIds.has(d.menu_id) || Boolean(d.is_sold_out);
            const stBadge = d.printer_station === 'bar'
                ? '<span class="badge bg-success-subtle text-success">🍹 Bar</span>'
                : '<span class="badge bg-danger-subtle text-danger">🔥 Bếp</span>';
            const priceStr = (Number(d.menu_price) || 0).toLocaleString('vi-VN') + ' ₫';

            return `
                <tr>
                    <td>
                        <div class="fw-bold ${isSoldOut ? 'text-decoration-line-through text-muted' : 'text-white'}">${escapeHtml(d.menu_name_vi || d.menu_name)}</div>
                        <div class="small text-white-50 fst-italic">${escapeHtml(d.menu_name)}</div>
                    </td>
                    <td>${stBadge}</td>
                    <td class="text-warning">${priceStr}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm ${isSoldOut ? 'btn-danger' : 'btn-outline-success'} fw-bold" onclick="toggleKdsDishSoldOut(${d.menu_id}, ${isSoldOut ? 0 : 1}, '${escapeHtml(d.menu_name_vi || d.menu_name)}')">
                            ${isSoldOut ? '<i class="fa-solid fa-ban me-1"></i> ĐÃ HẾT (86)' : '<i class="fa-solid fa-check me-1"></i> Còn Món'}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function toggleKdsDishSoldOut(menuId, isSoldOut, dishName) {
        try {
            const res = await callPosApi({
                action: 'toggle_dish_sold_out',
                menu_id: menuId,
                is_sold_out: isSoldOut
            });
            if (res.ok) {
                showKdsToast('✅ ' + res.message);
                if (isSoldOut) soldOutMenuIds.add(menuId);
                else soldOutMenuIds.delete(menuId);

                // Update dish cache
                const d = allDishesCache.find(x => x.menu_id === menuId);
                if (d) d.is_sold_out = isSoldOut;

                const soBadge = document.getElementById('kdsSoldOutBadge');
                if (soBadge) soBadge.innerText = soldOutMenuIds.size;
                renderKdsSoldOutTable();
            } else {
                alert(res.message || 'Lỗi khi cập nhật trạng thái món');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateSoundButtonUi();
        pollKds();
        setInterval(pollKds, 3000);
    });
</script>

<!-- KDS FAST-TOGGLE SOLD OUT MODAL (86) -->
<div class="modal fade" id="kdsSoldOutModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-dark text-white border border-secondary">
            <div class="modal-header border-secondary bg-black bg-opacity-50">
                <h5 class="modal-title text-warning"><i class="fa-solid fa-ban me-2 text-danger"></i>Trạm Điều Phối Hết Món Nhanh (86 / Out of Stock)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-7">
                        <input type="text" id="kdsSoldOutSearch" class="form-control form-control-sm bg-black text-white border-secondary" placeholder="Tìm kiếm món ăn / đồ uống..." oninput="filterKdsSoldOutList()">
                    </div>
                    <div class="col-md-5">
                        <select id="kdsSoldOutStationFilter" class="form-select form-select-sm bg-black text-white border-secondary" onchange="filterKdsSoldOutList()">
                            <option value="all">Tất Cả Các Trạm</option>
                            <option value="kitchen">🔥 Bếp Nóng (Kitchen)</option>
                            <option value="bar">🍹 Quầy Bar & Đồ Uống (Bar)</option>
                            <option value="sold_out_only">⚠️ Chỉ Xem Món Đang Hết Hàng</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                    <table class="table table-dark table-hover align-middle small mb-0">
                        <thead class="table-secondary text-dark sticky-top">
                            <tr>
                                <th>Tên Món Ăn / Thức Uống</th>
                                <th>Trạm</th>
                                <th>Giá Bán</th>
                                <th class="text-end">Trạng Thái Kho Món</th>
                            </tr>
                        </thead>
                        <tbody id="kdsSoldOutTbody">
                            <!-- Populated dynamically from all_dishes -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-secondary bg-black bg-opacity-50">
                <small class="text-white-50 me-auto">Bấm chuyển đổi trạng thái: Website, QR Table và POS sẽ cập nhật tức thì.</small>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>
</body>
</html>
