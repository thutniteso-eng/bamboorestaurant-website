<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#10281A">
    <link rel="manifest" href="/manifest.json">
    <title>{{ $currentScreen['title'] ?? 'Quản Trị Hệ Thống' }} — Bamboo Restaurant Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --cms-sidebar: #10281A;
            --cms-gold: #D4A359;
            --cms-green: #2D6A3E;
            --cms-green-dark: #1B432C;
            --cms-red: #9E2A2B;
            --cms-bg: #F3F7F4;
            --bamboo-dark: #10281A;
            --bamboo-green: #1B432C;
            --bamboo-emerald: #2D6A3E;
            --bamboo-gold: #D4A359;
            --bamboo-red: #9E2A2B;
            --bamboo-bg: #F3F7F4;
        }
        html, body {
            font-family: 'Be Vietnam Pro', sans-serif;
            background: var(--cms-bg);
            color: #18291E;
            min-height: 100vh;
            margin: 0;
            max-width: 100vw;
            overflow-x: hidden;
        }
        /* Layout Khung Quản Trị 2 Cột (Sidebar Trái + Vùng Làm Việc Phải) */
        .admin-shell {
            display: flex;
            min-height: 100vh;
            max-width: 100vw;
        }
        .admin-sidebar-desktop {
            width: 244px;
            flex-shrink: 0;
            background: linear-gradient(180deg, #10281A 0%, #153321 100%);
            color: #fff;
            border-right: 2px solid rgba(212, 163, 89, 0.35);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1035;
            display: flex;
            flex-direction: column;
        }
        @media (min-width: 992px) and (max-height: 800px) {
            .admin-sidebar-desktop .sidebar-brand {
                padding-top: 0.35rem !important;
                padding-bottom: 0.35rem !important;
            }
            .admin-sidebar-desktop .sidebar-nav-scroll {
                padding-top: 0.35rem !important;
                padding-bottom: 0.35rem !important;
            }
            .admin-sidebar-desktop .sidebar-group-block {
                margin-bottom: 0.35rem !important;
            }
            .admin-sidebar-desktop .sidebar-nav-item {
                padding: 3px 7px !important;
            }
        }
        .admin-sidebar-desktop::-webkit-scrollbar {
            width: 5px;
        }
        .admin-sidebar-desktop::-webkit-scrollbar-thumb {
            background: rgba(212, 163, 89, 0.35);
            border-radius: 4px;
        }
        .sidebar-nav-item {
            color: rgba(255, 255, 255, 0.82);
            font-weight: 500;
            transition: all 0.15s ease;
            border: 1px solid transparent;
        }
        .sidebar-nav-item:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }
        .sidebar-nav-item.active {
            background: linear-gradient(135deg, #D4A359 0%, #DFB36B 100%);
            color: #10281A !important;
            font-weight: 800;
            border-color: #FDE68A;
            box-shadow: 0 4px 12px rgba(212, 163, 89, 0.28);
        }
        .admin-content-area {
            flex-grow: 1;
            min-width: 0;
            max-width: 100%;
            display: flex;
            flex-direction: column;
        }
        .admin-main-workspace {
            flex-grow: 1;
            padding: 1rem 1.15rem 4.5rem 1.15rem;
            min-width: 0;
            max-width: 100%;
        }

        /* =====================================================================
           CHỐNG TRÀN BẢNG TRÊN DESKTOP (>= 992px): HIỂN THỊ ĐỦ 100% CỘT & NÚT BẤM
        ====================================================================== */
        @media (min-width: 992px) {
            .admin-main-workspace .table-responsive {
                overflow-x: visible !important;
            }
            .admin-main-workspace table {
                width: 100% !important;
                max-width: 100% !important;
                table-layout: auto;
            }
            .admin-main-workspace table th,
            .admin-main-workspace table td {
                min-width: 0 !important;
                padding: 0.45rem 0.45rem !important;
                font-size: 12.5px;
                overflow-wrap: anywhere;
                word-break: break-word;
                vertical-align: middle;
            }
            .admin-main-workspace table .badge {
                white-space: normal !important;
                text-align: left;
                line-height: 1.3;
                word-break: break-word;
            }
            .admin-main-workspace table .text-truncate {
                max-width: 180px !important;
                white-space: normal !important;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
        }

        /* =====================================================================
           CHUẨN MOBILE-FIRST (<= 991.98px): TỰ ĐỘNG CHUYỂN MỌI BẢNG THÀNH THẺ CARD
           KHÔNG BAO GIỜ PHẢI KÉO THANH TRƯỢT NGANG ĐỂ BẤM NÚT HÀNH ĐỘNG
        ====================================================================== */
        @media (max-width: 991.98px) {
            .admin-main-workspace {
                padding: 0.65rem 0.55rem 5.5rem 0.55rem;
            }
            .cms-card, .portal-card {
                padding: 0.85rem !important;
                border-radius: 14px !important;
            }
            .admin-main-workspace code,
            .admin-main-workspace a,
            .admin-main-workspace .badge {
                white-space: normal !important;
                word-break: break-word !important;
                overflow-wrap: anywhere !important;
                text-align: left;
            }
            .admin-main-workspace input[style*="width"],
            .admin-main-workspace select[style*="width"] {
                width: 100% !important;
                max-width: 100% !important;
            }
            .admin-main-workspace .d-flex {
                flex-wrap: wrap !important;
            }
            .admin-main-workspace .table-responsive {
                overflow-x: visible !important;
                border: none !important;
            }
            .admin-main-workspace table,
            .admin-main-workspace table tbody,
            .admin-main-workspace table tfoot,
            .admin-main-workspace table tr,
            .admin-main-workspace table td,
            .admin-main-workspace table th {
                display: block !important;
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .admin-main-workspace table thead {
                display: none !important;
            }
            .admin-main-workspace table tbody tr {
                background: #ffffff !important;
                border: 1.5px solid #cbd5e1 !important;
                border-radius: 14px !important;
                margin-bottom: 0.75rem !important;
                padding: 0.65rem 0.75rem !important;
                box-shadow: 0 3px 10px rgba(0, 0, 0, 0.04) !important;
            }
            .admin-main-workspace table tfoot tr {
                background: #FEF3C7 !important;
                color: #18291E !important;
                border: 1.5px solid #F59E0B !important;
                border-radius: 14px !important;
                margin-top: 0.5rem !important;
                padding: 0.65rem 0.75rem !important;
            }
            .admin-main-workspace table tbody td,
            .admin-main-workspace table tfoot td {
                border: none !important;
                border-bottom: 1px dashed #e2e8f0 !important;
                padding: 0.42rem 0 !important;
                text-align: left !important;
                display: flex !important;
                flex-wrap: wrap !important;
                justify-content: space-between !important;
                align-items: center !important;
                gap: 0.35rem !important;
            }
            .admin-main-workspace table tbody td:last-child,
            .admin-main-workspace table tfoot td:last-child {
                border-bottom: none !important;
                padding-top: 0.55rem !important;
            }
            .admin-main-workspace table tbody td[data-label]::before,
            .admin-main-workspace table tfoot td[data-label]::before {
                content: attr(data-label);
                font-weight: 700;
                font-size: 11px;
                color: #475569;
                text-transform: uppercase;
                letter-spacing: 0.25px;
                margin-right: 0.5rem;
                flex-shrink: 0;
            }
            .admin-main-workspace table .text-truncate {
                max-width: 100% !important;
                white-space: normal !important;
            }
            .admin-main-workspace table .btn-group {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 4px !important;
                width: 100% !important;
            }
            .admin-main-workspace table .btn-group > .btn,
            .admin-main-workspace table .btn-group > .btn-group {
                flex: 1 1 auto !important;
                border-radius: 8px !important;
            }
        }

        /* Cards & Components */
        .kpi-card, .kpi-box {
            background: #fff;
            border-radius: 16px;
            padding: 1rem;
            border: 1px solid rgba(212, 163, 89, 0.35);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            height: 100%;
        }
        .cms-card, .portal-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid rgba(16, 40, 26, 0.08);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04);
        }
        .cms-lang-pills .nav-link {
            color: #264230;
            font-weight: 600;
            border-radius: 10px;
            padding: 0.5rem 0.85rem;
            font-size: 0.88rem;
            border: 1px solid rgba(0,0,0,0.08);
            background: #fff;
            transition: all 0.15s;
        }
        .cms-lang-pills .nav-link:hover {
            background: #E6F2E9;
            color: #1B432C;
        }
        .cms-lang-pills .nav-link.active {
            background: #1B432C;
            color: #fff;
            border-color: #D4A359;
            box-shadow: 0 4px 12px rgba(27, 67, 44, 0.25);
        }
        .dish-thumb, .dish-avatar {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            object-fit: cover;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            padding: 2px;
        }
        /* Nút Micro lớn Mobile-first */
        .voice-hero-box {
            background: linear-gradient(145deg, #10281A 0%, #1D452D 100%);
            border-radius: 22px;
            border: 2px solid var(--bamboo-gold);
            color: #fff;
            padding: 1.5rem 1.25rem;
            position: relative;
            overflow: hidden;
        }
        .mic-giant-btn {
            width: 112px;
            height: 112px;
            border-radius: 50%;
            border: 4px solid #FDE68A;
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            color: #fff;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 28px rgba(220, 38, 38, 0.45);
            transition: all 0.2s ease;
            cursor: pointer;
            user-select: none;
        }
        .mic-giant-btn:hover, .mic-giant-btn:active {
            transform: scale(1.04);
        }
        .mic-giant-btn.listening {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            border-color: #fff;
            animation: micPulse 1.3s infinite;
        }
        .mic-giant-btn.processing {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }
        @keyframes micPulse {
            0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.75); }
            70% { box-shadow: 0 0 0 24px rgba(245, 158, 11, 0); }
            100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }
        .preview-item-card {
            border-radius: 14px;
            border: 1.5px solid #CBD5E1;
            background: #fff;
            padding: 0.9rem;
            transition: all 0.15s;
        }
        .preview-item-card.needs-review {
            border-color: #F59E0B;
            background: #FFFBEB;
        }
        .preview-item-card.verified {
            border-left: 5px solid #16A34A;
        }
        .rank-badge {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 12.5px;
        }
        .rank-1 { background: linear-gradient(135deg, #F59E0B, #B45309); color: #fff; }
        .rank-2 { background: linear-gradient(135deg, #94A3B8, #475569); color: #fff; }
        .rank-3 { background: linear-gradient(135deg, #D97706, #78350F); color: #fff; }
        .rank-other { background: #E2E8F0; color: #334155; }
        /* Mobile Bottom Bar */
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #10281A;
            border-top: 2px solid var(--bamboo-gold);
            display: flex;
            justify-content: space-around;
            padding: 6px 4px;
            z-index: 1030;
            box-shadow: 0 -4px 18px rgba(0,0,0,0.18);
        }
        .mobile-bottom-nav a, .mobile-bottom-nav button {
            background: transparent;
            border: none;
            color: rgba(255,255,255,0.72);
            font-size: 11px;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            padding: 6px 6px;
            border-radius: 10px;
            flex: 1;
            text-decoration: none;
        }
        .mobile-bottom-nav a.active, .mobile-bottom-nav button.active {
            color: #10281A;
            background: var(--bamboo-gold);
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="admin-shell">
    <!-- 1. Desktop Left Sidebar (Luôn hiển thị rõ 15 mục theo 4 nhóm trên màn hình lớn) -->
    <aside class="admin-sidebar-desktop d-none d-lg-block">
        @include('bamboo.admin.partials.sidebar')
    </aside>

    <!-- 2. Mobile Offcanvas Sidebar (Menu trượt trên điện thoại / máy tính bảng) -->
    <div class="offcanvas offcanvas-start text-white d-lg-none" tabindex="-1" id="bambooAdminMobileSidebar" style="width: 285px; background: #10281A;">
        <div class="offcanvas-header py-2 border-bottom border-secondary">
            <h6 class="offcanvas-title text-warning fw-bold mb-0">DANH MỤC QUẢN TRỊ (15 MỤC)</h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0">
            @include('bamboo.admin.partials.sidebar')
        </div>
    </div>

    <!-- 3. Vùng Nội Dung Chuyên Biệt Cho Từng Màn Hình -->
    <div class="admin-content-area">
        @include('bamboo.admin.partials.topbar')

        <main class="admin-main-workspace">
            @yield('content')
        </main>
    </div>
</div>

@php
    $tokenSuffix = !empty($staffToken) ? ('?token=' . urlencode((string) $staffToken)) : '';
@endphp
<!-- Thanh điều hướng nhanh đáy màn hình trên Điện thoại -->
<nav class="mobile-bottom-nav d-lg-none">
    <a href="/admin/bamboo{{ $tokenSuffix }}" class="{{ ($activeScreen ?? '') === 'dashboard' ? 'active' : '' }}">
        <i class="fa-solid fa-chart-pie fs-6"></i>
        <span>Tổng Quan</span>
    </a>
    <a href="/admin/bamboo/expenses{{ $tokenSuffix }}" class="{{ in_array($activeScreen ?? '', ['expenses', 'expenses-voice', 'expenses-reports', 'expenses-catalog'], true) ? 'active' : '' }}">
        <i class="fa-solid fa-wallet fs-6"></i>
        <span>Chi Phí</span>
    </a>
    <a href="/admin/bamboo/reservations{{ $tokenSuffix }}" class="{{ ($activeScreen ?? '') === 'reservations' ? 'active' : '' }}">
        <i class="fa-solid fa-calendar-check fs-6"></i>
        <span>Đặt Bàn</span>
    </a>
    <a href="/admin/bamboo/sales{{ $tokenSuffix }}" class="{{ in_array($activeScreen ?? '', ['sales', 'revenue', 'best-selling'], true) ? 'active' : '' }}">
        <i class="fa-solid fa-chart-line fs-6"></i>
        <span>Bán Hàng</span>
    </a>
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar">
        <i class="fa-solid fa-bars fs-6 text-warning"></i>
        <span class="text-warning">15 Mục</span>
    </button>
</nav>

<!-- Modals của màn hình hiện tại -->
@yield('modals')

<!-- Toast thông báo chuẩn cho cả CMS & Portal -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1099;">
    <div id="cmsToast" class="toast align-items-center text-bg-dark border-warning border-2" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="cmsToastMsg">Đã lưu thay đổi thành công!</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
    <div id="portalToast" class="toast align-items-center text-bg-dark border-0 rounded-3 shadow mt-2" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="portalToastMsg">Thông báo</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    /**
     * Tự động gán thuộc tính data-label cho tất cả ô <td> dựa trên tiêu đề <th>
     * giúp giao diện Mobile Card hiển thị rõ tên cột cho cả bảng tĩnh và bảng render bằng JS.
     */
    function applyMobileTableCardLabels() {
        document.querySelectorAll('.admin-main-workspace table').forEach(table => {
            const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.innerText.trim());
            if (headers.length === 0) return;
            table.querySelectorAll('tbody tr, tfoot tr').forEach(tr => {
                Array.from(tr.children).forEach((td, idx) => {
                    if (td.tagName === 'TD' && headers[idx] && !td.hasAttribute('data-label')) {
                        td.setAttribute('data-label', headers[idx]);
                    }
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        applyMobileTableCardLabels();
        const workspace = document.querySelector('.admin-main-workspace');
        if (workspace && typeof MutationObserver !== 'undefined') {
            const obs = new MutationObserver(() => applyMobileTableCardLabels());
            obs.observe(workspace, { childList: true, subtree: true });
        }
    });
</script>
@yield('scripts')
</body>
</html>
