<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head><meta charset="utf-8">
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Bamboo POS • Hệ Thống Quản Lý & Bán Hàng ITESO</title>
    <meta name="theme-color" content="#1B432C">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="icon" type="image/png" href="/images/bamboo/bamboo-logo.png">
    <script>
        (function () {
            try {
                var q = new URLSearchParams(location.search).get('ui');
                if (q === 'v1' || q === 'v2') {
                    localStorage.setItem('bamboo_pos_ui', q);
                    document.cookie = 'bamboo_pos_ui=' + q + ';path=/;max-age=31536000;SameSite=Lax';
                } else if (localStorage.getItem('bamboo_pos_ui') === 'v2') {
                    document.cookie = 'bamboo_pos_ui=v2;path=/;max-age=31536000;SameSite=Lax';
                    location.replace(location.pathname + location.search);
                }
            } catch (e) {}
        })();
        window.switchPosUi = function (ver) {
            var target = ver === 'v2' ? 'v2' : 'v1';
            try {
                localStorage.setItem('bamboo_pos_ui', target);
                document.cookie = 'bamboo_pos_ui=' + target + ';path=/;max-age=31536000;SameSite=Lax';
                var url = new URL(location.href);
                url.searchParams.delete('ui');
                location.assign(url.pathname + url.search);
            } catch (e) {
                location.assign('/pos-app?ui=' + target);
            }
        };
    </script>

    <!-- Bootstrap 5.3 & FontAwesome 6 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bamboo-primary: #2D6A3E;
            --bamboo-dark: #1B432C;
            --bamboo-deep: #10281A;
            --bamboo-gold: #D4A359;
            --status-empty: #64748B;
            --status-occupied: #2D6A3E;
            --status-attention: #DC2626;
            --status-billing: #D97706;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: var(--bs-body-bg);
            user-select: none;
            -webkit-user-select: none;
            overflow-x: hidden;
        }

        /* AG-P037 Approved Bottom-Sheet Modal (In bill & Thu tiền) */
        .ag-sheet-modal .modal-dialog {
            margin: 0 auto;
            max-width: 480px;
            min-height: 100%;
            display: flex;
            align-items: flex-end;
        }
        .ag-sheet-modal .modal-content {
            background: transparent;
            border: none;
            box-shadow: none;
            width: 100%;
        }
        .ag-sheet-box {
            background: #F7F4EE;
            border-radius: 20px 20px 0 0;
            padding: 10px 16px 20px;
            font-family: 'Be Vietnam Pro', system-ui, sans-serif;
            color: #1C2B2F;
            display: flex;
            flex-direction: column;
            gap: 14px;
            max-height: 92vh;
            overflow-y: auto;
        }
        .ag-sheet-grabber {
            width: 40px;
            height: 4px;
            border-radius: 2px;
            background: #C9C2B5;
            align-self: center;
            flex-shrink: 0;
        }
        .ag-lang-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }
        .ag-lang-btn {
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
            transition: all 0.12s ease;
        }
        .ag-lang-btn.active {
            border-color: #0E7C86;
            background: #0E7C86;
            color: #FFFFFF;
        }
        .ag-pay-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .ag-pay-btn-tall {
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
            transition: all 0.12s ease;
        }
        .ag-pay-btn-short {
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
            padding: 0 6px;
            text-align: center;
            line-height: 1.2;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .ag-pay-btn-tall.active,
        .ag-pay-btn-short.active {
            border: 2px solid #0E7C86;
            background: #E3F2F3;
            color: #095A61;
            font-weight: 700;
        }
        .ag-sheet-cta {
            width: 100%;
            height: 52px;
            border-radius: 14px;
            border: none;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0E7C86;
            color: #FFFFFF;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .ag-sheet-cta:disabled,
        .ag-sheet-cta.is-disabled {
            background: #E6E1D8;
            color: #8C8579;
            cursor: not-allowed;
        }
        .ag-cash-pill {
            height: 36px;
            padding: 0 12px;
            border-radius: 18px;
            border: 1px solid #DCD6CB;
            background: #FFFFFF;
            color: #1C2B2F;
            font-size: 13px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
        }
        .ag-cash-pill.active {
            border-color: #0E7C86;
            background: #E3F2F3;
            color: #095A61;
            font-weight: 600;
        }

        /* Top Navbar */
        .pos-navbar {
            background: linear-gradient(135deg, var(--bamboo-deep), var(--bamboo-dark));
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 1030;
        }

        /* Bottom Nav for Mobile / Sunmi V2 */
        .pos-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bs-body-bg);
            border-top: 1px solid var(--bs-border-color);
            z-index: 1025;
            display: flex;
            justify-content: space-around;
            padding: 6px 0;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.08);
        }
        .pos-bottom-nav .nav-btn {
            background: none;
            border: none;
            color: var(--bs-secondary-color);
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .pos-bottom-nav .nav-btn.active {
            color: var(--bamboo-primary);
            background: rgba(45, 106, 62, 0.12);
        }
        .pos-bottom-nav .nav-btn i {
            font-size: 18px;
            margin-bottom: 2px;
        }

        /* Table Grid */
        .table-card {
            border-radius: 14px;
            transition: transform 0.15s, box-shadow 0.15s;
            cursor: pointer;
            text-align: center;
            padding: 10px;
            position: relative;
            min-height: 96px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .table-card:active {
            transform: scale(0.96);
        }
        .table-card.available {
            border: 2px solid var(--status-empty);
            background: var(--bs-card-bg);
            color: var(--status-empty);
        }
        .table-card.occupied {
            border: none;
            background: var(--status-occupied);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(45, 106, 62, 0.35);
        }
        .table-card.attention {
            border: none;
            background: var(--status-attention);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.45);
            animation: pulse-attention 1.5s infinite;
        }
        .table-card.billing {
            border: none;
            background: var(--status-billing);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(217, 119, 6, 0.35);
        }
        .table-card.wait-warning {
            background: linear-gradient(135deg, #EA580C, #D97706) !important;
            color: #ffffff !important;
            border: 2px solid #FDE047 !important;
            box-shadow: 0 4px 14px rgba(234, 88, 12, 0.45) !important;
        }
        .table-card.wait-overdue {
            background: linear-gradient(135deg, #DC2626, #991B1B) !important;
            color: #ffffff !important;
            border: 2.5px solid #FEF08A !important;
            animation: pulse-attention 1s infinite !important;
            box-shadow: 0 0 16px rgba(220, 38, 38, 0.7) !important;
        }
        .mob-quick-mod-chip {
            font-size: 10.5px;
            padding: 2px 7px;
            border-radius: 99px;
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            color: #334155;
            cursor: pointer;
            font-weight: 600;
            user-select: none;
        }
        .mob-quick-mod-chip.active {
            background: #DC2626;
            color: #fff;
            border-color: #B91C1C;
        }

        @keyframes pulse-attention {
            0% { transform: scale(1); }
            50% { transform: scale(1.03); }
            100% { transform: scale(1); }
        }

        /* Menu Dish Card */
        .dish-card {
            border-radius: 12px;
            cursor: pointer;
            overflow: hidden;
            transition: all 0.15s;
            border: 1px solid var(--bs-border-color);
        }
        .dish-card:active {
            transform: scale(0.97);
        }
        .dish-card .dish-img {
            height: 96px;
            width: 100%;
            object-fit: contain;
            background: #F8FAFC;
            padding: 3px;
        }

        /* Offline Banner */
        .offline-bar {
            background: #D97706;
            color: #fff;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        }
        .alert-banner {
            background: #DC2626;
            color: #fff;
            padding: 10px 14px;
            font-weight: 800;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: pulse-attention 1.2s infinite;
        }

        /* PIN Pad */
        .pin-dot {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 2px solid var(--bamboo-primary);
            margin: 0 6px;
        }
        .pin-dot.filled {
            background-color: var(--bamboo-primary);
        }
        .pin-key {
            height: 54px;
            font-size: 22px;
            font-weight: 700;
            border-radius: 12px;
        }

        /* Fullscreen Security Gate */
        .login-gate {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: radial-gradient(circle at center, #1B432C 0%, #0c2114 100%);
            z-index: 999999;
            overflow-y: auto;
        }
        .login-card {
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5) !important;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .urgent-alert-bar {
            padding: 10px 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1040;
        }
        .urgent-alert-bar.order-alert {
            background: #DC2626;
            animation: pulse-attention 1s infinite;
        }
        .urgent-alert-bar.reservation-alert {
            background: #D97706;
            animation: pulse-attention 1.1s infinite;
        }
        .urgent-alert-bar.call-alert {
            background: #2563EB;
            animation: pulse-attention 1.3s infinite;
        }
    </style>
</head>
<body class="pb-5">

    <!-- FULLSCREEN SECURITY LOGIN GATE (LOCKED UNTIL AUTHENTICATED) -->
    <div id="loginGate" class="login-gate d-flex flex-column justify-content-center align-items-center p-3">
        <div class="card border-0 rounded-4 p-4 text-center login-card" style="max-width: 420px; width: 100%; background: #ffffff;">
            <div class="mb-3">
                <span class="fs-1 d-block mb-1">🎋</span>
                <h4 class="fw-extrabold text-success mb-0" style="letter-spacing: -0.5px;">BAMBOO POS</h4>
                <small class="text-muted fw-semibold">Ứng Dụng Bán Hàng & Quản Trị Nội Bộ</small>
            </div>

            <!-- Staff Role Selector (No prefilled PINs, password-free display) -->
            <div class="mb-3 text-start">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="text-muted fw-bold" style="font-size: 11px;">TÀI KHOẢN / VỊ TRÍ:</small>
                    <small id="loginSelectedStaffLabel" class="text-success fw-bold" style="font-size: 11px;"></small>
                </div>
                <div class="d-flex gap-1 overflow-x-auto pb-1" id="loginStaffChips">
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold text-nowrap login-role-chip active" onclick="selectLoginStaffRole(0, 'Tự động theo mã PIN', this)">Tự Động</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap login-role-chip" onclick="selectLoginStaffRole(1, 'Quản lý', this)">👑 Quản lý</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap login-role-chip" onclick="selectLoginStaffRole(2, 'Thu ngân', this)">💵 Thu ngân</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap login-role-chip" onclick="selectLoginStaffRole(3, 'Phục vụ 1', this)">🍽️ Phục vụ 1</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap login-role-chip" onclick="selectLoginStaffRole(4, 'Phục vụ 2', this)">🏖️ Phục vụ 2</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap login-role-chip" onclick="selectLoginStaffRole(5, 'Bếp & Bar', this)">🍳 Bếp & Bar</button>
                </div>
            </div>

            <div class="d-flex justify-content-center align-items-center mb-3">
                <div class="pin-dot" id="gateDot0"></div>
                <div class="pin-dot" id="gateDot1"></div>
                <div class="pin-dot" id="gateDot2"></div>
                <div class="pin-dot" id="gateDot3"></div>
            </div>

            <div id="loginGateError" class="alert alert-danger py-1 px-2 small mb-3 d-none"></div>

            <div class="row g-2 mb-2">
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('1')">1</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('2')">2</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('3')">3</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('4')">4</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('5')">5</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('6')">6</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('7')">7</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('8')">8</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('9')">9</button></div>
                <div class="col-4"><button class="btn btn-outline-danger w-100 pin-key" onclick="clearGatePin()">C</button></div>
                <div class="col-4"><button class="btn btn-light w-100 pin-key border" onclick="tapGatePin('0')">0</button></div>
                <div class="col-4"><button class="btn btn-outline-secondary w-100 pin-key" onclick="backspaceGatePin()">⌫</button></div>
            </div>

            <div class="text-center mt-2">
                <small class="text-muted" style="font-size: 11px;">
                    <i class="fa-solid fa-shield-halved me-1 text-success"></i>Bảo mật nội bộ: Nhập mã PIN 4 số cá nhân để tiếp tục
                </small>
            </div>

            <!-- Speaker Audio Test / Unlock button right on login screen -->
            <div class="mt-3 pt-2 border-top d-flex flex-wrap justify-content-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-bold" onclick="testOrUnlockSpeaker()">
                    <i class="fa-solid fa-volume-high me-1"></i> 🔊 BẬT & THỬ LOA THÔNG BÁO
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-bold" id="btnSwitchToPosV2Pin" onclick="switchPosUi('v2')">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Dùng POS mới (v2)
                </button>
            </div>
        </div>
    </div>

    <!-- MAIN AUTHENTICATED APP SHELL (LOCKED / HIDDEN BY DEFAULT) -->
    <div id="appShell" class="d-none">

        <!-- URGENT REAL-TIME NOTIFICATION BAR (AUDIO + SPEECH + FLASHING) -->
        <div id="urgentAlertBar" class="urgent-alert-bar d-none">
            <div class="d-flex align-items-center gap-2">
                <span class="fs-4" id="urgentAlertIcon">🔔</span>
                <div>
                    <div class="fw-bold fs-6 lh-sm" id="urgentAlertTitle">CÓ ĐƠN HÀNG MỚI!</div>
                    <small class="opacity-90 d-block" id="urgentAlertDesc">Bàn 01 vừa gọi 3 món</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button class="btn btn-warning fw-extrabold text-dark px-3 py-2 shadow" id="urgentAlertActionBtn" onclick="handleUrgentAlertAction()">
                    <i class="fa-solid fa-check-double me-1"></i>👉 XÁC NHẬN VỚI KHÁCH HÀNG
                </button>
                <button class="btn btn-sm btn-outline-light px-2 py-1" onclick="dismissUrgentAlert()" title="Tắt chuông báo">
                    <i class="fa-solid fa-bell-slash"></i>
                </button>
            </div>
        </div>

        <!-- Real-time Alert & Offline Bar -->
        <div id="offlineBar" class="offline-bar d-none">
            <i class="fa-solid fa-wifi-slash me-2"></i>Mất kết nối — Vẫn gọi món bình thường, đơn sẽ tự đồng bộ khi có mạng!
        </div>
    <div id="alertBanner" class="alert-banner d-none">
        <div>
            <i class="fa-solid fa-bell fa-shake me-2"></i>
            <span id="alertBannerText">Có đơn mới từ khách quét QR!</span>
        </div>
        <button class="btn btn-sm btn-light py-0 px-2 fw-bold" onclick="dismissAlert()">ĐÃ XEM</button>
    </div>

    <!-- Top POS Navbar -->
    <header class="pos-navbar px-3 py-2 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <span class="fs-4">🎋</span>
            <div>
                <div class="fw-bold fs-6 lh-1">Bamboo POS</div>
                <small class="text-white-50" style="font-size: 11px;">Phú Quốc • ITESO POS</small>
            </div>
            <span id="syncDot" class="badge rounded-pill bg-success ms-1" style="font-size: 8px;">● Online</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <!-- Audio & Vibration Status / Test Speaker Button -->
            <button class="btn btn-sm btn-outline-light py-1 px-2 fw-semibold" id="soundStatusBtn" onclick="testOrUnlockSpeaker()" title="Thử loa phát thanh tiếng Việt & Rung">
                <i class="fa-solid fa-volume-high text-success" id="soundStatusIcon"></i>
                <span id="soundStatusText" class="ms-1">🔊 Thử Loa</span>
            </button>

            <!-- Work Shift Button -->
            <button class="btn btn-sm btn-outline-warning text-warning py-1 px-2 fw-bold" onclick="openShiftModal()">
                <i class="fa-solid fa-clock-rotate-left me-1"></i><span id="shiftBtnText">Vào Ca</span>
            </button>

            <!-- Active Staff Profile / PIN Switch -->
            <div class="dropdown">
                <button class="btn btn-sm btn-dark bg-opacity-50 text-white rounded-pill dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" data-bs-toggle="dropdown">
                    <div id="staffAvatarCircle" class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width: 24px; height: 24px; background: #2D6A3E; font-size: 11px;">
                        Q
                    </div>
                    <span id="staffNameDisplay" class="fw-semibold small d-none d-sm-inline">Quản Lý</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><h6 class="dropdown-header" id="staffRoleHeader">Quản lý (Manager)</h6></li>
                    <li id="managerDashboardMenuLi" class="d-none"><a class="dropdown-item fw-bold" href="/admin/bamboo">📊 Dashboard</a></li>
                    <li><button class="dropdown-item" onclick="openPinLoginModal()"><i class="fa-solid fa-users me-2"></i>Đổi nhân viên (PIN)</button></li>
                    <li><button class="dropdown-item" onclick="toggleDarkMode()"><i class="fa-solid fa-moon me-2"></i>Giao diện Sáng/Tối</button></li>
                    <li><button class="dropdown-item fw-semibold text-primary" id="btnSwitchToPosV2Menu" onclick="switchPosUi('v2')"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Dùng POS mới (v2)</button></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/"><i class="fa-solid fa-globe me-2"></i>Trang chủ Website</a></li>
                    <li><button class="dropdown-item text-danger" onclick="logout()"><i class="fa-solid fa-right-from-bracket me-2"></i>Đăng xuất</button></li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Main Views Container -->
    <main class="container-fluid p-2 mb-5">
        <!-- KDS Ready Alert Banner (Bếp & Bar Báo Món Xong) -->
        <div id="mobileKdsReadyContainer" class="mb-2 d-none"></div>

        <!-- 1. VIEW SƠ ĐỒ BÀN (TABLES GRID) -->
        <section id="view-tables" class="pos-view">
            <!-- KPI Summary Bar -->
            <div class="row g-2 mb-2">
                <div class="col-4">
                    <div class="card p-2 text-center h-100">
                        <small class="text-muted" style="font-size: 11px;">Bàn có khách</small>
                        <div class="fw-bold fs-6 text-success" id="kpiOccupied">0 / 30</div>
                    </div>
                </div>
                <div class="col-4 d-none js-revenue-only">
                    <div class="card p-2 text-center h-100">
                        <small class="text-muted" style="font-size: 11px;">Tạm tính sàn</small>
                        <div class="fw-bold fs-6 text-dark" id="kpiFloorTotal">0 đ</div>
                    </div>
                </div>
                <div class="col-4 d-none js-revenue-only">
                    <div class="card p-2 text-center h-100">
                        <small class="text-muted" style="font-size: 11px;">Đã thu hôm nay</small>
                        <div class="fw-bold fs-6 text-primary" id="kpiPaidToday">0 đ</div>
                    </div>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="d-flex gap-2 overflow-x-auto pb-2">
                <button class="btn btn-sm btn-success fw-bold text-nowrap zone-chip active" onclick="setZoneFilter('all', this)">Tất cả (30)</button>
                <button class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap zone-chip" onclick="setZoneFilter('indoor', this)">🏠 Trong Nhà (10)</button>
                <button class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap zone-chip" onclick="setZoneFilter('beach', this)">🏖️ Bãi Cát (20)</button>
            </div>

            <!-- Tables Grid -->
            <div class="row g-2 row-cols-3 row-cols-sm-4 row-cols-md-6 row-cols-xl-8" id="tablesGrid">
                <!-- Dynamically rendered by JS -->
            </div>
        </section>

        <!-- 2. VIEW ĐIỀU PHỐI BẾP / BAR (KDS) -->
        <section id="view-kds" class="pos-view d-none">
            <div class="d-flex gap-2 mb-2 overflow-x-auto">
                <button class="btn btn-sm btn-dark fw-bold kds-station-chip active" onclick="setKdsStation('all', this)">Tất cả trạm</button>
                <button class="btn btn-sm btn-outline-dark fw-semibold kds-station-chip" onclick="setKdsStation('kitchen', this)">🍳 Bếp Nóng</button>
                <button class="btn btn-sm btn-outline-dark fw-semibold kds-station-chip" onclick="setKdsStation('bar', this)">🍹 Quầy Bar</button>
            </div>
            <div class="row g-2" id="kdsCardsContainer">
                <!-- Rendered dynamically -->
            </div>
        </section>

        <!-- 2.5 VIEW KHÁCH ĐẶT BÀN TRƯỚC (TỪ WEBSITE) -->
        <section id="view-reservations" class="pos-view d-none">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-success"><i class="fa-solid fa-calendar-check me-2"></i>Khách Đặt Bàn Giữ Chỗ</h5>
                    <small class="text-muted">Tự động đồng bộ thời gian thực từ bamboorestaurant.vn</small>
                </div>
                <button class="btn btn-sm btn-success fw-semibold shadow-sm" onclick="syncDeltaTick(true)">
                    <i class="fa-solid fa-rotate me-1"></i>Làm mới ngay
                </button>
            </div>

            <!-- Status Filter Chips -->
            <div class="d-flex gap-1 overflow-x-auto pb-2 mb-2" id="resFilterChipsContainer">
                <button type="button" class="btn btn-sm btn-success active fw-semibold text-nowrap res-filter-chip" onclick="setReservationFilter('today_upcoming', this)">
                    📅 Hôm Nay & Sắp Tới
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap res-filter-chip position-relative" onclick="setReservationFilter('unassigned', this)">
                    ⏳ Chờ Xếp Bàn <span class="badge bg-danger rounded-pill ms-1 d-none" id="chipCountUnassigned">0</span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap res-filter-chip" onclick="setReservationFilter('assigned', this)">
                    ✅ Đã Xếp Bàn
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap res-filter-chip" onclick="setReservationFilter('history', this)">
                    📜 Đã Xong / Lịch Sử
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap res-filter-chip" onclick="setReservationFilter('all', this)">
                    Tất Cả
                </button>
            </div>

            <div id="posResActionBanner" class="d-none mb-2"></div>

            <div id="reservationsListContainer" class="row g-2">
                <!-- Rendered dynamically -->
            </div>
        </section>

        <!-- 3. VIEW BÁO CÁO DOANH THU & TOP MÓN -->
        <section id="view-reports" class="pos-view d-none">
            <div class="card p-3 mb-3">
                <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-chart-pie me-2"></i>Doanh Thu Hôm Nay</h6>
                <div class="row g-2 text-center">
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light border">
                            <small class="text-muted">Tổng Doanh Thu</small>
                            <div class="fw-bold text-success fs-5" id="repTotalRev">0 đ</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light border">
                            <small class="text-muted">Tiền Mặt</small>
                            <div class="fw-bold text-dark fs-6" id="repCashRev">0 đ</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light border">
                            <small class="text-muted">Chuyển Khoản (VietQR)</small>
                            <div class="fw-bold text-primary fs-6" id="repQrRev">0 đ</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light border">
                            <small class="text-muted">Quẹt Thẻ</small>
                            <div class="fw-bold text-purple fs-6" id="repCardRev">0 đ</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Selling Dishes -->
            <div class="card p-3 mb-3">
                <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-fire text-danger me-2"></i>Top Món Bán Chạy Nhất</h6>
                <div class="list-group list-group-flush" id="repTopItemsList"></div>
            </div>

            <!-- Paid Bills History -->
            <div class="card p-3 mb-3">
                <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-clock-rotate-left me-2"></i>Lịch Sử Hóa Đơn Đã Thanh Toán</h6>
                <div class="list-group list-group-flush" id="repPaidBillsList"></div>
            </div>
        </section>

        <!-- 4. VIEW QUẢN LÝ NHÂN VIÊN & CA LÀM VIỆC -->
        <section id="view-staff" class="pos-view d-none">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-success mb-0"><i class="fa-solid fa-users-gear me-2"></i>Danh Sách Nhân Viên & Phân Quyền</h6>
                <button class="btn btn-sm btn-success fw-bold" onclick="openStaffModal()"><i class="fa-solid fa-plus me-1"></i>Thêm Nhân Viên</button>
            </div>
            <div class="row g-2" id="staffCardsContainer">
                <!-- Dynamically rendered -->
            </div>
        </section>

        <!-- 5. VIEW CÀI ĐẶT & MÁY IN SUNMI -->
        <section id="view-settings" class="pos-view d-none">
            <!-- DEDICATED SPECIALIZED PRINTER MANAGEMENT (Requirement 2) -->
            <div class="card p-3 mb-3 border-success shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold text-success mb-0"><i class="fa-solid fa-print me-2"></i>Quản Lý & Thêm Máy In Chuyên Biệt</h6>
                        <small class="text-muted">Cấu hình máy in theo từng khu vực (Bếp nóng, Bếp BBQ, Quầy Bar, Bãi Biển, Thu ngân...)</small>
                    </div>
                    <button class="btn btn-sm btn-success fw-bold text-nowrap" onclick="openNewPrinterModal()">
                        <i class="fa-solid fa-plus me-1"></i>Thêm Máy In
                    </button>
                </div>
                <div id="printersListCards" class="row g-2 mt-1">
                    <div class="col-12 text-center py-3 text-muted">
                        <i class="fa-solid fa-spinner fa-spin me-1"></i>Đang tải danh sách máy in...
                    </div>
                </div>
            </div>

            <div class="card p-3 mb-3">
                <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-sliders me-2"></i>Tùy Chọn In & Kết Nối Máy In</h6>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="setUseLan" checked onchange="saveLocalPrintPrefs()">
                    <label class="form-check-label fw-semibold" for="setUseLan">Tự động bắn lệnh qua mạng LAN Modem tới máy in Bếp/Bar/Thu Ngân (192.168.1.199)</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="setUseSunmi" onchange="saveLocalPrintPrefs()">
                    <label class="form-check-label" for="setUseSunmi">In bằng máy in tích hợp sẵn trên thiết bị Sunmi / RawBT</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="setAutoKitchen" checked onchange="saveLocalPrintPrefs()">
                    <label class="form-check-label" for="setAutoKitchen">Tự động gửi phiếu Bếp khi có order mới (theo số bàn)</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="setAutoBar" checked onchange="saveLocalPrintPrefs()">
                    <label class="form-check-label" for="setAutoBar">Tự động gửi phiếu Bar khi có đồ uống mới</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="setAutoReceipt" checked onchange="saveLocalPrintPrefs()">
                    <label class="form-check-label" for="setAutoReceipt">Tự động in Hóa đơn khách khi chốt Thanh toán</label>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Khổ giấy in mặc định:</label>
                    <select class="form-select form-select-sm" id="setPaperWidth" onchange="saveLocalPrintPrefs()">
                        <option value="80mm" selected>Khổ 80mm (Máy in LAN Modem 192.168.1.199 / Bếp / Thu Ngân)</option>
                        <option value="58mm">Khổ 58mm (Máy in mini cầm tay 58mm)</option>
                    </select>
                </div>
                <button class="btn btn-outline-dark btn-sm fw-bold w-100" onclick="testPrintTicket()"><i class="fa-solid fa-receipt me-1"></i>In Thử Nghiệm Phiếu Test tới Máy In LAN</button>
            </div>

            <div class="card p-3 mb-3">
                <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-qrcode me-2"></i>Tài Khoản Nhận Chuyển Khoản VietQR</h6>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small mb-1">Mã Ngân Hàng</label>
                        <input type="text" list="mobileBanksDatalist" class="form-control form-control-sm" id="cfgBankId" value="ICB" placeholder="ICB, VCB...">
                        <datalist id="mobileBanksDatalist">
                            <option value="ICB">VietinBank</option>
                            <option value="VCB">Vietcombank</option>
                            <option value="BIDV">BIDV</option>
                            <option value="VBA">Agribank</option>
                            <option value="MB">MBBank</option>
                            <option value="TCB">Techcombank</option>
                            <option value="ACB">ACB</option>
                            <option value="VPB">VPBank</option>
                            <option value="TPB">TPBank</option>
                            <option value="STB">Sacombank</option>
                            <option value="HDB">HDBank</option>
                            <option value="VIB">VIB</option>
                            <option value="SHB">SHB</option>
                            <option value="LPB">LPBank</option>
                        </datalist>
                    </div>
                    <div class="col-8">
                        <label class="form-label small mb-1">Số Tài Khoản</label>
                        <input type="text" class="form-control form-control-sm" id="cfgBankAcc" value="106877259008">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small mb-1">Tên Chủ Tài Khoản (Không dấu)</label>
                    <input type="text" class="form-control form-control-sm" id="cfgBankHolder" value="TA NGOC THU">
                </div>
                <button class="btn btn-sm btn-success fw-bold w-100" onclick="saveVietQrConfig()"><i class="fa-solid fa-floppy-disk me-1"></i>Lưu VietQR</button>
            </div>

            <!-- APK Download Box -->
            <div class="card p-3 border-success">
                <div class="d-flex align-items-center gap-3">
                    <div class="fs-1 text-success"><i class="fa-brands fa-android"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Tải Bản Cài Đặt APK Cho Sunmi & Android</h6>
                        <small class="text-muted d-block mb-2">Dành cho máy POS cầm tay Sunmi hoặc điện thoại Android nội bộ nhà hàng Bamboo.</small>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="/download/bamboo-pos.apk" class="btn btn-sm btn-success fw-bold" download="bamboo-pos.apk"><i class="fa-solid fa-download me-1"></i>Tải Trực Tiếp (bamboo-pos.apk)</a>
                            <a href="/download/bamboo-pos.apk" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="fa-solid fa-link me-1"></i>Link Dự Phòng</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Bottom Navigation Bar (Mobile / Sunmi V2) -->
    <nav class="pos-bottom-nav">
        <button class="nav-btn active" id="navBtnTables" onclick="switchNav('tables', this)">
            <i class="fa-solid fa-table-cells-large"></i><span>Phòng Bàn</span>
        </button>
        <button class="nav-btn" id="navBtnKds" onclick="switchNav('kds', this)">
            <i class="fa-solid fa-utensils"></i><span>Bếp / KDS</span>
        </button>
        <button class="nav-btn position-relative" id="navBtnReservations" onclick="switchNav('reservations', this)">
            <i class="fa-solid fa-calendar-check"></i><span>Đặt Bàn</span>
            <span class="badge bg-danger rounded-pill position-absolute top-0 end-0 m-1 d-none" id="reservationBadge">0</span>
        </button>
        <button class="nav-btn" id="navBtnReports" onclick="switchNav('reports', this)">
            <i class="fa-solid fa-chart-simple"></i><span>Báo Cáo</span>
        </button>
        <button class="nav-btn" id="navBtnStaff" onclick="switchNav('staff', this)">
            <i class="fa-solid fa-id-badge"></i><span>Nhân Viên</span>
        </button>
        <button class="nav-btn" id="navBtnSettings" onclick="switchNav('settings', this)">
            <i class="fa-solid fa-sliders"></i><span>Cài Đặt</span>
        </button>
    </nav>

    </div><!-- /#appShell -->

    <!-- OPEN TABLE MODAL (Mở bàn & Chọn số lượng khách) -->
    <div class="modal fade" id="openTableModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-gradient text-white py-3 px-4" style="background: linear-gradient(135deg, #198754 0%, #157347 100%);">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="openTableModalTitle"><i class="fa-solid fa-chair me-2"></i>MỞ BÀN MỚI</h5>
                        <small class="text-white-50" id="openTableModalZoneTitle">Bàn 01 • Khu Trong Nhà</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <label class="form-label text-muted fw-bold text-uppercase small mb-2">Số lượng khách dùng bữa</label>
                    <!-- Stepper -->
                    <div class="d-flex align-items-center justify-content-center gap-3 my-3">
                        <button type="button" class="btn btn-outline-secondary rounded-circle" style="width: 52px; height: 52px; font-size: 22px;" onclick="changeGuestCountStep(-1)"><i class="fa-solid fa-minus"></i></button>
                        <div class="px-4 py-2 bg-light rounded-4 border border-2 border-success-subtle text-center" style="min-width: 140px;">
                            <span id="openTableGuestCountNum" class="display-4 fw-bold text-success">2</span>
                            <div class="small text-muted fw-bold">Khách (Pax)</div>
                        </div>
                        <button type="button" class="btn btn-outline-success rounded-circle" style="width: 52px; height: 52px; font-size: 22px;" onclick="changeGuestCountStep(1)"><i class="fa-solid fa-plus"></i></button>
                    </div>

                    <!-- Quick Selection Chips -->
                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-3" id="openTableQuickChips">
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(1)">1 khách</button>
                        <button type="button" class="btn btn-sm btn-success fw-bold px-3 py-2 rounded-pill active" onclick="setGuestCountDisplay(2)">2 khách</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(3)">3 khách</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(4)">4 khách</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(5)">5 khách</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(6)">6 khách</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(8)">8 khách</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(10)">10 khách</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 rounded-pill" onclick="setGuestCountDisplay(12)">12+ khách</button>
                    </div>

                    <!-- Optional Note -->
                    <div class="text-start mt-3">
                        <label class="form-label small fw-bold text-muted mb-1"><i class="fa-regular fa-comment-dots me-1"></i>Ghi chú bàn (tùy chọn):</label>
                        <input type="text" class="form-control form-control-sm rounded-3" id="openTableNoteInput" placeholder="Ví dụ: Khách quen, sinh nhật, bàn ghép...">
                    </div>
                </div>
                <div class="modal-footer bg-light p-3 d-flex flex-column gap-2">
                    <button type="button" class="btn btn-success btn-lg w-100 fw-bold shadow-sm py-2" onclick="confirmOpenTableAndOrder()">
                        <i class="fa-solid fa-utensils me-2"></i>VÀO CHỌN MÓN (ORDER NGAY)
                    </button>
                    <div class="d-flex w-100 gap-2">
                        <button type="button" class="btn btn-outline-secondary w-50 py-2" data-bs-dismiss="modal">Đóng</button>
                        <button type="button" class="btn btn-outline-primary w-50 py-2 fw-semibold" onclick="confirmOpenTableOnly()">
                            <i class="fa-solid fa-clock me-1"></i>Chỉ mở bàn (Chờ gọi món)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ORDER MODAL (ITESO Fast Order) -->
    <div class="modal fade" id="orderModal" tabindex="-1">
        <div class="modal-dialog modal-fullscreen-md-down modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white py-2">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title fw-bold mb-0" id="orderModalTableTitle">Bàn 01</h5>
                            <button type="button" class="badge bg-primary text-white border-0 py-1 px-2 cursor-pointer rounded-pill" id="orderModalGuestCountBadge" onclick="promptChangeGuestCount()" title="Nhấn để đổi số khách">
                                👥 <span id="orderModalGuestCountVal">2</span> khách <i class="fa-solid fa-pencil ms-1" style="font-size: 10px;"></i>
                            </button>
                        </div>
                        <small class="text-white-50" id="orderModalZoneTitle">Khu Trong Nhà</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold py-1 px-2" onclick="openMobileCancelTableModal()" title="Hủy bàn do nhập sai, lỗi"><i class="fa-solid fa-ban me-1"></i>HỦY BÀN</button>
                        <button type="button" class="btn btn-sm btn-outline-warning fw-bold py-1 px-2" id="btnHeaderInBill" onclick="openPrintBillSheet()" title="In bill tạm tính chọn ngôn ngữ & cách trả"><i class="fa-solid fa-receipt me-1"></i>In bill</button>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                </div>
                <div class="modal-body p-0">
                    <!-- Realtime Call Alert Banner inside Order Modal with Confirmation Button -->
                    <div id="orderModalCallAlert" class="alert alert-danger d-none d-flex flex-wrap justify-content-between align-items-center py-2 px-3 m-2 mb-0 shadow-sm border border-danger">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fs-4">🔔</span>
                            <div>
                                <strong class="text-danger" id="orderModalCallText">Khách đang gọi yêu cầu phục vụ</strong>
                                <small class="d-block text-muted" id="orderModalCallTime">Vừa xong</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-success fw-bold px-3 py-1 shadow" id="btnOrderModalAck" onclick="ackCurrentTableCall()">
                            <i class="fa-solid fa-check-double me-1"></i>XÁC NHẬN VỚI KHÁCH HÀNG
                        </button>
                    </div>

                    <div class="row g-0 h-100">
                        <!-- Left Menu Picker -->
                        <div class="col-md-7 border-end d-flex flex-column" style="height: 75vh; max-height: 75vh;">
                            <!-- STICKY HEADER: Quick Search & Categories (Never obscured while scrolling) -->
                            <div class="p-2 border-bottom bg-white" style="position: sticky; top: 0; z-index: 15; flex-shrink: 0;">
                                <div class="d-flex gap-1 mb-2">
                                    <div class="position-relative flex-grow-1">
                                        <input type="text" class="form-control form-control-sm ps-4 pe-4" id="orderSearchInput" placeholder="🔍 Tìm món ăn (ca hong, muc, bia...)" oninput="filterMenuSearch(this.value)">
                                        <i class="fa-solid fa-magnifying-glass position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 11px;"></i>
                                        <button type="button" class="btn btn-sm btn-link position-absolute top-50 end-0 translate-middle-y me-1 text-muted d-none" id="orderSearchClearBtn" onclick="clearMenuSearch()" style="font-size: 13px; text-decoration: none; padding: 0 6px;">✕</button>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-danger fw-bold text-nowrap shadow-sm" onclick="openMobileVoiceOrderModal()" title="Gọi món nhanh bằng giọng nói tiếng Việt AI">
                                        <i class="fa-solid fa-microphone-lines me-1"></i>🎙️ AI Voice
                                    </button>
                                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold text-nowrap shadow-sm" onclick="openMobileCustomDishModal()">
                                        <i class="fa-solid fa-plus-circle me-1"></i>Món Ngoài
                                    </button>
                                </div>
                                <div class="d-flex flex-wrap gap-1 pb-1" id="orderCatChips"></div>
                            </div>

                            <!-- SCROLLABLE MENU GRID -->
                            <div class="p-2 overflow-y-auto flex-grow-1" id="orderMenuScrollArea">
                                <div class="row g-2 row-cols-2 row-cols-sm-3 row-cols-md-4" id="orderMenuGrid"></div>
                            </div>
                        </div>

                        <!-- Right Cart / Sent Items -->
                        <div class="col-md-5 p-3 d-flex flex-column justify-content-between" style="height: 75vh; max-height: 75vh;">
                            <div class="overflow-y-auto flex-grow-1 pe-1 mb-2">
                                <h6 class="fw-bold text-danger border-bottom pb-1 mb-2 d-flex justify-content-between align-items-center">
                                    <span>🛒 Món Mới Chọn</span>
                                    <span class="badge bg-danger rounded-pill" id="cartItemCountBadge">0</span>
                                </h6>
                                <div id="cartLinesContainer" class="mb-2">
                                    <small class="text-muted">Chưa chọn món nào</small>
                                </div>

                                <!-- SMART UPSELLING & DRINK PAIRING BAR ON MOBILE POS -->
                                <div id="mobileAiUpsellBox" class="p-2 mb-3 rounded-3" style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border: 1.5px dashed #D97706;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <small class="fw-bold text-dark" style="font-size: 11.5px;"><i class="fa-solid fa-wand-magic-sparkles text-warning me-1"></i><span id="mobileAiUpsellTitle">Có thể bạn quan tâm:</span></small>
                                        <span class="badge bg-warning text-dark" style="font-size: 9px;">GỢI Ý</span>
                                    </div>
                                    <div id="mobileAiUpsellChips" class="d-flex gap-1 overflow-x-auto pb-1" style="scrollbar-width: thin;"></div>
                                </div>

                                <h6 class="fw-bold text-dark border-bottom pb-1 mb-2 d-flex justify-content-between align-items-center">
                                    <span>📋 Món Đã In Phiếu (Bếp / Bar)</span>
                                    <span class="badge bg-secondary rounded-pill" id="sentItemCountBadge">0</span>
                                </h6>
                                <div id="sentItemsContainer" class="small mb-3">
                                    <small class="text-muted">Bàn trống</small>
                                </div>
                            </div>

                            <!-- Target Printer Selector + Action Buttons Footer -->
                            <div class="border-top pt-2 flex-shrink-0 bg-white">
                                <!-- Target Printer Selector (Requirement 3) -->
                                <div class="p-2 mb-2 rounded bg-light border">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <small class="fw-bold text-dark"><i class="fa-solid fa-print text-success me-1"></i>Xuất phiếu tới máy in:</small>
                                        <span class="badge bg-success" id="selectedPrinterBadge">Tất cả (Tự động)</span>
                                    </div>
                                    <select class="form-select form-select-sm" id="orderTargetPrinterSelect" onchange="updateTargetPrinterBadge(this.value)">
                                        <option value="all">🖨️ Tất cả máy in (Tự động: Bếp & Quầy Bar)</option>
                                        <option value="kitchen">🍳 Chỉ máy in Bếp Nóng</option>
                                        <option value="bar">🍹 Chỉ máy in Quầy Bar</option>
                                    </select>
                                </div>

                                <div class="d-flex justify-content-between fw-bold fs-5 text-success mb-2">
                                    <span>Tổng Cộng:</span>
                                    <span id="orderModalTotalDisplay">0 đ</span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-4">
                                        <button type="button" class="btn btn-outline-dark w-100 fw-bold py-2 px-1" id="btnPrintBillModalTrigger" onclick="openPrintBillSheet()" style="font-size: 13px;">
                                            <i class="fa-solid fa-receipt me-1"></i>In bill
                                        </button>
                                    </div>
                                    <div class="col-4">
                                        <button class="btn btn-warning w-100 fw-bold py-2 px-1" id="btnCheckoutModal" onclick="openCheckoutModal()" style="font-size: 13px;">
                                            <i class="fa-solid fa-credit-card me-1"></i>Thu tiền
                                        </button>
                                    </div>
                                    <div class="col-4">
                                        <button class="btn btn-success w-100 fw-bold py-2 px-1 shadow-sm" id="btnSendKitchenModal" onclick="printOrderTicket()" style="font-size: 13px;">
                                            <i class="fa-solid fa-print me-1"></i>IN PHIẾU
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- IN BILL SHEET (AG-P037 §C: 8 languages + mandatory 3 unselected payment buttons) -->
    <div class="modal fade ag-sheet-modal" id="printBillModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="ag-sheet-box">
                    <div class="ag-sheet-grabber"></div>

                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                        <div style="display: flex; flex-direction: column; gap: 2px;">
                            <div id="printBillMetaLine" style="font-size: 13px; color: #5B6B70;">Bàn -- · -- · 2 khách</div>
                            <h5 style="margin: 0; font-size: 20px; font-weight: 700; color: #1C2B2F;">In bill</h5>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 12px; color: #5B6B70;">Tổng thanh toán</div>
                            <div id="printBillTotalDisplay" style="font-size: 22px; font-weight: 700; color: #0E7C86;">0 đ</div>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 8px;">
                            <div style="font-size: 15px; font-weight: 600;">Ngôn ngữ bill</div>
                            <span id="printBillSourceNote" style="font-size: 12px; color: #5B6B70;"></span>
                        </div>
                        <div class="ag-lang-grid" id="printBillLangGrid">
                            <button type="button" class="ag-lang-btn" data-lang="vi" onclick="selectPrintBillLang('vi')">VI</button>
                            <button type="button" class="ag-lang-btn" data-lang="en" onclick="selectPrintBillLang('en')">EN</button>
                            <button type="button" class="ag-lang-btn" data-lang="ru" onclick="selectPrintBillLang('ru')">RU</button>
                            <button type="button" class="ag-lang-btn" data-lang="de" onclick="selectPrintBillLang('de')">DE</button>
                            <button type="button" class="ag-lang-btn" data-lang="fr" onclick="selectPrintBillLang('fr')">FR</button>
                            <button type="button" class="ag-lang-btn" data-lang="ja" onclick="selectPrintBillLang('ja')">JA</button>
                            <button type="button" class="ag-lang-btn" data-lang="ko" onclick="selectPrintBillLang('ko')">KO</button>
                            <button type="button" class="ag-lang-btn" data-lang="zh" onclick="selectPrintBillLang('zh')">ZH</button>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <div style="font-size: 15px; font-weight: 600;">Khách trả bằng <span style="color: #B42318;">*</span></div>
                        <div class="ag-pay-grid" id="printBillPayGrid">
                            <button type="button" class="ag-pay-btn-tall" data-method="cod" onclick="selectPrintBillPayMethod('cod')">
                                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1B7F3B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2.5"></circle></svg>
                                <span>Tiền mặt</span>
                            </button>
                            <button type="button" class="ag-pay-btn-tall" data-method="card" onclick="selectPrintBillPayMethod('card')">
                                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1C2B2F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20"></path></svg>
                                <span>Thẻ</span>
                            </button>
                            <button type="button" class="ag-pay-btn-tall" data-method="bank_qr" onclick="selectPrintBillPayMethod('bank_qr')">
                                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0E7C86" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4"></path></svg>
                                <span>Chuyển khoản</span>
                            </button>
                        </div>
                        <div style="font-size: 12px; color: #8A4B00;">Chọn 1 cách trả để in bill. Chuyển khoản: bill in kèm mã VietQR đúng số tiền.</div>
                    </div>

                    <button type="button" class="ag-sheet-cta is-disabled" id="btnConfirmPrintBill" disabled onclick="confirmPrintBill()">In bill</button>
                    <div style="font-size: 12px; color: #5B6B70; text-align: center;">Nút sáng lên khi đã chọn cách trả · ngôn ngữ và cách trả được nhớ cho bàn này</div>
                </div>
            </div>
        </div>
    </div>

    <!-- CHECKOUT / THU TIỀN & ĐÓNG BÀN SHEET (AG-P037 §D) -->
    <div class="modal fade ag-sheet-modal" id="checkoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="ag-sheet-box">
                    <div class="ag-sheet-grabber"></div>

                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                        <div style="display: flex; flex-direction: column; gap: 2px;">
                            <div id="checkoutMetaLine" style="font-size: 13px; color: #5B6B70;">Bàn -- · chưa in bill</div>
                            <h5 style="margin: 0; font-size: 20px; font-weight: 700; color: #1C2B2F;">Thu tiền &amp; đóng bàn</h5>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 12px; color: #5B6B70;">Phải thu</div>
                            <div id="checkoutAmountDisplay" style="font-size: 22px; font-weight: 700; color: #0E7C86;">0 đ</div>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 8px;">
                            <div style="font-size: 15px; font-weight: 600;">Khách trả bằng</div>
                            <span id="checkoutPaySubnote" style="font-size: 12px; color: #5B6B70;"></span>
                        </div>
                        <div class="ag-pay-grid" id="checkoutPayGrid">
                            <button type="button" class="ag-pay-btn-short" data-method="cod" onclick="togglePayMethod('cod')">
                                <span class="ag-check-icon d-none"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#095A61" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"></path></svg></span>
                                <span>Tiền mặt</span>
                            </button>
                            <button type="button" class="ag-pay-btn-short" data-method="card" onclick="togglePayMethod('card')">
                                <span class="ag-check-icon d-none"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#095A61" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"></path></svg></span>
                                <span>Thẻ</span>
                            </button>
                            <button type="button" class="ag-pay-btn-short" data-method="bank_qr" onclick="togglePayMethod('bank_qr')">
                                <span class="ag-check-icon d-none"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#095A61" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"></path></svg></span>
                                <span>Chuyển<br>khoản</span>
                            </button>
                        </div>
                    </div>

                    <!-- Box 1: Tiền mặt (chỉ hiện khi đang chọn Tiền mặt) -->
                    <div id="cashBox" class="d-none" style="background: #FFFFFF; border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 10px; border: 1px solid #DCD6CB;">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 14px;">
                            <span>Khách đưa</span>
                            <input type="number" id="cashInput" class="form-control form-control-sm text-end fw-bold" style="max-width: 160px; font-size: 15px; border-color: #DCD6CB;" placeholder="0" oninput="calcChange()">
                        </div>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;" id="cashSuggestions"></div>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 15px; padding-top: 4px; border-top: 1px solid #EFECE5;">
                            <span>Trả lại khách</span>
                            <b id="changeDisplay" style="color: #1B7F3B;">0 đ</b>
                        </div>
                    </div>

                    <!-- Box 2: Chuyển khoản (chỉ hiện khi đang chọn Chuyển khoản) -->
                    <div id="qrBox" class="d-none" style="background: #FFFFFF; border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 8px; border: 1px solid #DCD6CB;">
                        <div style="font-size: 14px; font-weight: 600; color: #1C2B2F;">Đã thấy tiền vào tài khoản?</div>
                        <div id="checkoutQrInstruction" style="font-size: 13px; color: #5B6B70; line-height: 1.45;">Nội dung chuyển khoản: <b id="checkoutQrMemoText" style="color: #1C2B2F;">BAMBOO --</b>. Kiểm tra app ngân hàng trước khi đóng bàn.</div>
                        <div class="pt-1" style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="color: #0E7C86; font-size: 12px; font-weight: 600;" onclick="document.getElementById('checkoutQrPreviewCollapse').classList.toggle('d-none')">Hiện mã VietQR</button>
                            <span id="checkoutQrBankText" style="font-size: 11px; color: #5B6B70;"></span>
                        </div>
                        <div id="checkoutQrPreviewCollapse" class="d-none text-center pt-1">
                            <img id="vietQrImg" src="" alt="VietQR" class="img-fluid rounded border mb-2" style="max-height: 180px;">
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold w-100" id="btnMobSimulateWebhook" onclick="simulateMobileBankWebhook()" style="font-size: 11.5px;">⚡ Giả lập Webhook VietQR (Test)</button>
                        </div>
                    </div>

                    <!-- Box 3: Thẻ (chỉ hiện khi đang chọn Thẻ) -->
                    <div id="cardBox" class="d-none" style="background: #FFFFFF; border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 6px; border: 1px solid #DCD6CB;">
                        <div style="font-size: 14px; font-weight: 600; color: #1C2B2F;">Đã quẹt thẻ thành công trên máy POS?</div>
                        <div style="font-size: 13px; color: #5B6B70; line-height: 1.45;">Xác nhận máy cà thẻ ngân hàng báo giao dịch thành công trước khi đóng bàn.</div>
                    </div>

                    <select class="d-none" id="mobiReceiptLang">
                        <option value="vi">vi</option><option value="en">en</option><option value="ru">ru</option><option value="de">de</option>
                        <option value="fr">fr</option><option value="ja">ja</option><option value="ko">ko</option><option value="zh">zh</option>
                    </select>

                    <button type="button" class="ag-sheet-cta is-disabled" id="btnConfirmMobileCheckout" disabled onclick="confirmCheckout()">Đã thu tiền · Đóng bàn</button>
                    <div style="font-size: 12px; color: #5B6B70; text-align: center;">Bàn chưa in bill: phải chọn cách trả ở đây, không có ô chọn sẵn</div>
                </div>
            </div>
        </div>
    </div>

    <!-- QUICK PIN LOGIN MODAL -->
    <div class="modal fade" id="pinModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold">Mở Khóa Nhanh Bằng PIN 4 Số</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-3">
                    <div class="d-flex justify-content-center mb-3">
                        <div class="pin-dot" id="dot0"></div>
                        <div class="pin-dot" id="dot1"></div>
                        <div class="pin-dot" id="dot2"></div>
                        <div class="pin-dot" id="dot3"></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('1')">1</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('2')">2</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('3')">3</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('4')">4</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('5')">5</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('6')">6</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('7')">7</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('8')">8</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('9')">9</button></div>
                        <div class="col-4"><button class="btn btn-outline-danger w-100 pin-key" onclick="clearPin()">C</button></div>
                        <div class="col-4"><button class="btn btn-light w-100 pin-key" onclick="tapPin('0')">0</button></div>
                        <div class="col-4"><button class="btn btn-outline-secondary w-100 pin-key" onclick="backspacePin()">⌫</button></div>
                    </div>
                    <div class="small text-muted mt-3 pt-2 border-top" style="font-size: 11px;">
                        <i class="fa-solid fa-shield-halved text-success me-1"></i>Vui lòng nhập mã PIN bảo mật cá nhân được cấp.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ASSIGN TABLE MODAL -->
    <div class="modal fade" id="assignTableModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-success text-white py-2">
                    <h6 class="modal-title fw-bold mb-0">Xếp Bàn Cho Khách Đặt Trước</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <input type="hidden" id="assignReservationId">
                    <div class="mb-2">
                        <small class="text-muted d-block" style="font-size: 11px;">Khách hàng:</small>
                        <strong id="assignCustomerName" class="fs-6 text-dark">-</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Chọn Bàn Phục Vụ:</label>
                        <select class="form-select form-select-sm" id="assignTableSelect">
                            <option value="">-- Chọn bàn --</option>
                        </select>
                    </div>
                    <button type="button" class="btn btn-success fw-bold w-100" onclick="submitAssignTable()">
                        <i class="fa-solid fa-check me-1"></i>Xác Nhận Xếp Bàn
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- PRINTER CONFIG MODAL (ADD / EDIT SPECIALIZED PRINTER - Requirement 2) -->
    <div class="modal fade" id="printerConfigModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white py-2">
                    <h6 class="modal-title fw-bold" id="printerConfigModalTitle"><i class="fa-solid fa-print me-2"></i>Thêm Máy In Khu Vực Mới</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <input type="hidden" id="editPrinterId" value="0">
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Tên Máy In <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="printerNameInput" placeholder="VD: Máy In Bếp Nướng BBQ, Máy In Bar Bãi Biển...">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Khu Vực Phục Vụ</label>
                            <select class="form-select form-select-sm" id="printerStationSelect">
                                <option value="kitchen">🍳 Bếp Nóng (Kitchen)</option>
                                <option value="bar">🍹 Quầy Bar & Pha Chế</option>
                                <option value="bbq">🥩 Bếp Nướng & BBQ</option>
                                <option value="beach">🏖️ Quầy Phục Vụ Bãi Biển</option>
                                <option value="cashier">💵 Quầy Thu Ngân / Hóa Đơn</option>
                                <option value="custom">⚙️ Khu vực tùy chọn</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Loại Kết Nối</label>
                            <select class="form-select form-select-sm" id="printerConnSelect" onchange="togglePrinterConnFields(this.value)">
                                <option value="lan">Mạng LAN/WiFi (IP:9100)</option>
                                <option value="sunmi">Máy In Sunmi Tích Hợp</option>
                                <option value="usb_browser">Trình duyệt / USB</option>
                                <option value="bluetooth_rawbt">Bluetooth RawBT</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2" id="printerLanFields">
                        <div class="col-8">
                            <label class="form-label small fw-bold mb-1">Địa Chỉ IP Máy In (LAN)</label>
                            <input type="text" class="form-control form-control-sm" id="printerIpInput" placeholder="192.168.1.200">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold mb-1">Cổng (Port)</label>
                            <input type="number" class="form-control form-control-sm" id="printerPortInput" value="9100">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Khổ Giấy In</label>
                            <select class="form-select form-select-sm" id="printerPaperSelect">
                                <option value="80mm">Khổ lớn 80mm (Chuẩn Bếp / Bill)</option>
                                <option value="58mm">Khổ nhỏ 58mm (Bar / Cầm tay)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Số Liên In</label>
                            <select class="form-select form-select-sm" id="printerCopiesSelect">
                                <option value="1">1 liên</option>
                                <option value="2">2 liên</option>
                                <option value="3">3 liên</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Ghi Chú Vị Trí Đặt</label>
                        <input type="text" class="form-control form-control-sm" id="printerLocationInput" placeholder="VD: Đặt tại quầy bar ngoài trời gần bàn 25...">
                    </div>
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" id="printerAutoPrintCheck" checked>
                        <label class="form-check-label small fw-semibold" for="printerAutoPrintCheck">Tự động in phiếu khi có order mới</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="printerEnabledCheck" checked>
                        <label class="form-check-label small fw-semibold" for="printerEnabledCheck">Kích hoạt sử dụng máy in này</label>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="savePrinterConfig()"><i class="fa-solid fa-floppy-disk me-1"></i>Lưu Máy In</button>
                </div>
            </div>
        </div>
    </div>

    <!-- DEDICATED MOBILE PRINT MODAL (FOOLPROOF POPUP & DIRECT ACTION) -->
    <div class="modal fade" id="mobilePrintModal" tabindex="-1" aria-hidden="true" style="z-index: 1099;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                <div class="modal-header bg-dark text-white py-3">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fa-solid fa-print text-warning me-2"></i><span id="mobilePrintModalTitle">Lệnh In Hóa Đơn / Phiếu Bếp</span>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <div class="mb-3">
                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex p-3 mb-2">
                            <i class="fa-solid fa-receipt text-success fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1" id="mobilePrintModalSub">Phiếu đã sẵn sàng để in!</h5>
                        <p class="text-muted small mb-0" id="mobilePrintModalDesc">Bấm nút bên dưới để in trực tiếp trên máy in hoặc trình duyệt:</p>
                    </div>

                    <div id="modalPrintTicketsList" class="d-grid gap-2 mb-3">
                        <!-- 1. Direct Web Print (Trình duyệt) -->
                        <a id="btnModalWebPrint" href="#" target="_blank" class="btn btn-success fw-bold py-3 shadow-sm d-flex align-items-center justify-content-center gap-2" style="font-size: 15px;">
                            <i class="fa-solid fa-print fa-lg"></i>
                            <span id="btnModalWebPrintText">BẤM VÀO ĐÂY ĐỂ IN NGAY (KHỔ 80MM)</span>
                        </a>

                        <!-- 2. Direct RawBT Print (Cho điện thoại Android / Sunmi) -->
                        <a id="btnModalRawBt" href="#" class="btn btn-outline-dark fw-bold py-2 shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                            <span>In Qua App RawBT (Android / Sunmi)</span>
                        </a>
                    </div>

                    <div class="alert alert-info py-2 px-3 small text-start mb-3 border-0 bg-light">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        <span id="mobilePrintRelayStatus">Lệnh in cũng đã được lưu lên hệ thống và tự động gửi tới máy in LAN / Quầy Thu Ngân.</span>
                    </div>

                    <button type="button" class="btn btn-light text-muted btn-sm fw-semibold w-100" data-bs-dismiss="modal">
                        <i class="fa-solid fa-check me-1"></i>Đóng cửa sổ này
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL HỦY MÓN TRÊN MOBILE POS -->
    <div class="modal fade" id="mobileCancelItemModal" tabindex="-1" aria-hidden="true" style="z-index: 1095;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-danger" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header bg-danger text-white py-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fa-solid fa-ban me-1"></i> Xác Nhận Hủy Món — Báo Bếp/Bar
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <input type="hidden" id="mobileCancelOrderMenuId">
                    <input type="hidden" id="mobileCancelDishMaxQty">

                    <div class="alert alert-danger py-2 px-3 small mb-2 border-0" style="font-size: 11px;">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Hệ thống sẽ <strong>tự động in Phiếu Báo Hủy (Gạch ngang món)</strong> đến Bếp/Bar để dừng làm ngay và trừ tiền trên hóa đơn.
                    </div>

                    <div class="bg-light p-2 rounded border mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block" style="font-size: 11px;">Món cần hủy:</small>
                                <span class="fw-bold text-dark" id="mobileCancelDishName">---</span>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block" style="font-size: 11px;">Đang gọi:</small>
                                <span class="fw-bold text-danger" id="mobileCancelDishQtyText">1x</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Số lượng hủy:</label>
                        <input type="number" id="mobileCancelDishQtyInput" class="form-control form-control-sm fw-bold text-center text-danger" min="1" value="1">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Lý do hủy món <span class="text-danger">*</span>:</label>
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 11px;" onclick="setMobileCancelReason('Khách đổi ý / Đổi món khác')">Khách đổi ý</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 11px;" onclick="setMobileCancelReason('Bếp/Bar làm quá lâu')">Bếp làm lâu</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 11px;" onclick="setMobileCancelReason('Hết nguyên liệu đột xuất')">Hết món</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 11px;" onclick="setMobileCancelReason('Nhân viên vào nhầm bàn')">Vào nhầm bàn</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 11px;" onclick="setMobileCancelReason('Món bị lỗi / Khách trả lại')">Món lỗi / Trả lại</button>
                        </div>
                        <input type="text" id="mobileCancelDishReasonInput" class="form-control form-control-sm" placeholder="Nhập lý do chi tiết..." value="Khách đổi ý / Đổi món khác">
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-sm btn-danger fw-bold" id="btnConfirmMobileCancelItem" onclick="submitMobileCancelItem()">
                        <i class="fa-solid fa-trash-can me-1"></i> Xác Nhận Hủy & Báo Bếp/Bar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL THÊM MÓN NGOÀI MENU TRÊN MOBILE POS -->
    <div class="modal fade" id="mobileCustomDishModal" tabindex="-1" aria-hidden="true" style="z-index: 1095;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-warning" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header bg-warning text-dark py-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fa-solid fa-plus-circle me-1"></i> Thêm Món Ngoài Menu / Tùy Biến
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="alert alert-warning py-1 px-2 small mb-2 border-0" style="font-size: 11px;">
                        <i class="fa-solid fa-circle-info text-warning me-1"></i> Món ngoài menu (cháo bé, rượu mang vào, chế biến theo yêu cầu...). Sẽ tự in tới Bếp/Bar và thêm vào hóa đơn bàn.
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Tên món / Phụ phí <span class="text-danger">*</span>:</label>
                        <input type="text" id="mobileCustomDishName" class="form-control form-control-sm" placeholder="VD: Nấu cháo, Massage, Thuê SUP..." oninput="autoDetectMobileCustomStation(this.value)" required>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <label class="form-label small fw-bold mb-1">Đơn giá (VNĐ) <span class="text-danger">*</span>:</label>
                            <input type="number" id="mobileCustomDishPrice" class="form-control form-control-sm fw-bold text-danger" placeholder="50000" min="0" step="5000" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold mb-1">Số lượng:</label>
                            <input type="number" id="mobileCustomDishQty" class="form-control form-control-sm fw-bold text-center" min="1" value="1">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Nơi chế biến / Trạm in:</label>
                        <select id="mobileCustomDishStation" class="form-select form-select-sm fw-semibold" onchange="mobileCustomStationManual = true">
                            <option value="kitchen">🍳 Bếp Nóng (Kitchen)</option>
                            <option value="bar">🍹 Quầy Bar & Pha Chế (Bar)</option>
                            <option value="none">🏖️ Dịch vụ / Phụ thu (Không in bếp/bar)</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Ghi chú cho Bếp / Bar:</label>
                        <textarea id="mobileCustomDishNote" class="form-control form-control-sm" rows="2" placeholder="VD: Nấu nhừ, không tiêu, ít ngọt..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" id="btnConfirmMobileCustomItem" onclick="submitMobileCustomDish()">
                        <i class="fa-solid fa-paper-plane me-1"></i> Thêm & Bắn Lệnh In
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL HỦY BÀN / ĐÓNG BÀN DO NHẬP SAI HOẶC LỖI TRÊN MOBILE POS -->
    <div class="modal fade" id="mobileCancelTableModal" tabindex="-1" aria-hidden="true" style="z-index: 1098;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-danger shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header bg-danger text-white py-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Xác Nhận HỦY BÀN / ĐÓNG BÀN
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="alert alert-danger py-2 px-3 small mb-3">
                        <strong class="d-block mb-1"><i class="fa-solid fa-ban me-1"></i> Chú ý quan trọng:</strong>
                        Thao tác này dùng khi nhân viên <strong>mở nhầm bàn, bàn bị lỗi hoặc khách rời đi không dùng bữa</strong>.
                        Toàn bộ món chưa thanh toán sẽ bị hủy và bàn được trả về trạng thái <strong>BÀN TRỐNG</strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold mb-1">Lý do hủy bàn <span class="text-danger">*</span>:</label>
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn btn-xs btn-outline-danger py-1 px-2" style="font-size: 11px;" onclick="setMobCancelReason('Nhân viên bấm nhầm / chọn sai bàn')">Bấm nhầm bàn</button>
                            <button type="button" class="btn btn-xs btn-outline-danger py-1 px-2" style="font-size: 11px;" onclick="setMobCancelReason('Khách đổi ý rời đi không dùng bữa')">Khách rời đi</button>
                            <button type="button" class="btn btn-xs btn-outline-danger py-1 px-2" style="font-size: 11px;" onclick="setMobCancelReason('Bàn bị trùng lặp dữ liệu / lỗi phần mềm')">Bàn bị lỗi / trùng</button>
                            <button type="button" class="btn btn-xs btn-outline-danger py-1 px-2" style="font-size: 11px;" onclick="setMobCancelReason('Khách chuyển sang bàn khác')">Chuyển bàn khác</button>
                        </div>
                        <input type="text" id="mobileCancelTableReasonInput" class="form-control form-control-sm" placeholder="Nhập lý do chi tiết..." value="Nhân viên bấm nhầm / chọn sai bàn">
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-sm btn-danger fw-bold" id="btnConfirmMobileCancelTable" onclick="confirmMobileCancelTable()">
                        <i class="fa-solid fa-ban me-1"></i> Xác Nhận Hủy Bàn
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Audio Chime for Orders -->
    <audio id="orderAudio" preload="auto">
        <source src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" type="audio/mpeg">
    </audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Server-injected bootstrap data
        const serverBootstrap = @json($bootstrapData ?? []);

        // Application State
        let appState = {
            token: localStorage.getItem('bamboo_pos_token') || '',
            staff: null,
            tables: (serverBootstrap && serverBootstrap.tables) || [],
            printers: (serverBootstrap && serverBootstrap.printers) || [],
            reservations: (serverBootstrap && serverBootstrap.reservations) || [],
            knownReservationIds: new Set(),
            reservationFilter: 'all',
            activeOrders: [],
            menus: (serverBootstrap && serverBootstrap.menus) || [],
            categories: (serverBootstrap && serverBootstrap.categories) || [],
            knownCallIds: new Set(),
            isFirstTickDone: false,
            activeTable: null,
            cart: [],
            activeZone: 'all',
            kdsStation: 'all',
            sinceOrderId: 0,
            sinceReservationId: 0,
            urgentAlertInterval: null,
            pendingAlertAction: null,
            kdsReadyNotifications: [],
            printPrefs: {
                useSunmi: false,
                useLan: true,
                autoKitchen: true,
                autoBar: true,
                autoReceipt: true,
                paperWidth: '80mm'
            }
        };

        let gatePin = '';
        let currentPin = '';
        let urgentAudioCtx = null;

        // Initialize App
        document.addEventListener('DOMContentLoaded', async () => {
            loadLocalPrintPrefs();

            // Render category chips and tables if pre-injected
            if (appState.categories && appState.categories.length > 0) {
                renderCatChips();
            }
            if (appState.tables && appState.tables.length > 0) {
                renderTablesGrid();
            }
            if (appState.printers && appState.printers.length > 0) {
                renderPrintersCards();
                populateTargetPrinterSelect();
            }

            // Render reservations immediately if pre-injected
            if (appState.reservations && appState.reservations.length > 0) {
                appState.reservations.forEach(r => appState.knownReservationIds.add(r.id));
                updateReservationBadges();
                renderReservationsList();
            }

            // Always verify session security first
            await checkAuth();

            // Background realtime 2s delta sync
            setInterval(() => syncDeltaTick(false), 2000);

            // Mobile Lifecycle Wakeup: Instant refresh when user unlocks phone or switches back to tab/app
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    console.log('Mobile resumed from background -> instant syncDeltaTick');
                    syncDeltaTick(true);
                }
            });
            window.addEventListener('focus', () => syncDeltaTick(true));
            window.addEventListener('pageshow', () => syncDeltaTick(true));
            window.addEventListener('online', () => {
                showToast('📶 Đã kết nối mạng lại!');
                syncDeltaTick(true);
            });
        });

        // Load Bootstrap Data (Categories, Menus, 30 Tables, Printers)
        async function loadBootstrapData() {
            try {
                if (serverBootstrap) {
                    if (serverBootstrap.tables && serverBootstrap.tables.length > 0 && appState.tables.length === 0) {
                        appState.tables = serverBootstrap.tables;
                    }
                    if (serverBootstrap.menus && serverBootstrap.menus.length > 0 && appState.menus.length === 0) {
                        appState.menus = serverBootstrap.menus;
                    }
                    if (serverBootstrap.categories && serverBootstrap.categories.length > 0 && appState.categories.length === 0) {
                        appState.categories = serverBootstrap.categories;
                    }
                    if (serverBootstrap.printers && serverBootstrap.printers.length > 0 && appState.printers.length === 0) {
                        appState.printers = serverBootstrap.printers;
                    }
                }

                if (serverBootstrap && serverBootstrap.vietqr) {
                    appState.vietqr = serverBootstrap.vietqr;
                }
                if (serverBootstrap && serverBootstrap.quick_modifiers) {
                    appState.quickModifiers = serverBootstrap.quick_modifiers;
                }
                if (serverBootstrap && serverBootstrap.wait_thresholds) {
                    appState.waitThresholds = serverBootstrap.wait_thresholds;
                }

                if (appState.token) {
                    const res = await apiCall('/bootstrap');
                    if (res && res.ok !== false) {
                        if (res.tables && res.tables.length > 0) appState.tables = res.tables;
                        if (res.menus && res.menus.length > 0) appState.menus = res.menus;
                        if (res.categories && res.categories.length > 0) appState.categories = res.categories;
                        if (res.printers && res.printers.length > 0) appState.printers = res.printers;
                        if (res.staff && !appState.staff) appState.staff = res.staff;
                        if (res.vietqr) appState.vietqr = res.vietqr;
                        if (res.quick_modifiers) appState.quickModifiers = res.quick_modifiers;
                        if (res.wait_thresholds) appState.waitThresholds = res.wait_thresholds;
                    }
                }

                if (appState.vietqr) {
                    const bId = document.getElementById('cfgBankId');
                    const bAcc = document.getElementById('cfgBankAcc');
                    const bHold = document.getElementById('cfgBankHolder');
                    if (bId && appState.vietqr.bank_short_name) bId.value = appState.vietqr.bank_short_name;
                    if (bAcc && appState.vietqr.bank_account) bAcc.value = appState.vietqr.bank_account;
                    if (bHold && appState.vietqr.bank_holder) bHold.value = appState.vietqr.bank_holder;
                }
            } catch (e) {
                console.warn('loadBootstrapData error, fallback to pre-injected data:', e);
            }
            renderCatChips();
            renderTablesGrid();
            renderPrintersCards();
            populateTargetPrinterSelect();
        }

        async function acknowledgeServiceCall(callId, tableId) {
            try {
                const res = await apiCall('/tables/action', 'POST', {
                    action: 'acknowledge_call',
                    call_id: callId || 0,
                    table_id: tableId || 0
                });
                if (callId) appState.knownCallIds.add(callId);
                return res;
            } catch (e) {
                console.warn('Acknowledge call error:', e);
            }
        }

        // Web Audio Synthesis for Zero-Latency Urgent Alerts
        function getAudioContext() {
            if (!urgentAudioCtx) {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (AudioCtx) {
                    urgentAudioCtx = new AudioCtx();
                }
            }
            if (urgentAudioCtx && urgentAudioCtx.state === 'suspended') {
                urgentAudioCtx.resume();
            }
            return urgentAudioCtx;
        }

        function playUrgentChime(type = 'order') {
            try {
                const ctx = getAudioContext();
                if (!ctx) return;
                const now = ctx.currentTime;

                if (type === 'service_call' || type === 'call') {
                    // Urgent ringing chime for guest calling staff from table
                    const callNotes = [659.25, 880.00, 659.25, 880.00];
                    callNotes.forEach((freq, idx) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'square';
                        osc.frequency.setValueAtTime(freq, now + (idx * 0.15));
                        gain.gain.setValueAtTime(0.35, now + (idx * 0.15));
                        gain.gain.exponentialRampToValueAtTime(0.001, now + (idx * 0.15) + 0.28);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + (idx * 0.15));
                        osc.stop(now + (idx * 0.15) + 0.29);
                    });
                } else if (type === 'reservation') {
                    // Ascending chime for table reservation
                    const notes = [523.25, 659.25, 783.99, 1046.50];
                    notes.forEach((freq, idx) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(freq, now + (idx * 0.12));
                        gain.gain.setValueAtTime(0.35, now + (idx * 0.12));
                        gain.gain.exponentialRampToValueAtTime(0.001, now + (idx * 0.12) + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + (idx * 0.12));
                        osc.stop(now + (idx * 0.12) + 0.36);
                    });
                } else {
                    // Attention dual-bell chord for new order
                    const chords = [587.33, 880.00, 1174.66];
                    chords.forEach((freq, idx) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, now + (idx * 0.14));
                        gain.gain.setValueAtTime(0.4, now + (idx * 0.14));
                        gain.gain.exponentialRampToValueAtTime(0.001, now + (idx * 0.14) + 0.45);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + (idx * 0.14));
                        osc.stop(now + (idx * 0.14) + 0.46);
                    });
                }
            } catch (e) {
                console.warn('Web Audio synthesis error:', e);
            }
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

        // --- STUDIO VIETNAMESE TTS & LOUDSPEAKER AUDIO ENGINE ---
        let bambooTtsAudio = null;
        let cachedViVoice = null;

        function getBambooTtsAudio() {
            if (!bambooTtsAudio) {
                bambooTtsAudio = new Audio();
                bambooTtsAudio.preload = 'auto';
            }
            return bambooTtsAudio;
        }

        function findViVoice() {
            if (!('speechSynthesis' in window)) return null;
            const voices = window.speechSynthesis.getVoices() || [];
            cachedViVoice = voices.find(v => v.lang && (v.lang === 'vi-VN' || v.lang === 'vi_VN'))
                         || voices.find(v => v.lang && v.lang.toLowerCase().startsWith('vi'))
                         || voices.find(v => (v.name || '').toLowerCase().includes('vietnam') || (v.name || '').toLowerCase().includes('tiếng việt'));
            return cachedViVoice;
        }
        if ('speechSynthesis' in window) {
            window.speechSynthesis.onvoiceschanged = () => findViVoice();
        }

        // Primary: Server-side studio Vietnamese MP3 stream (/bamboo/api/tts) played over device speaker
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

        // Secondary Fallback: Browser SpeechSynthesis (STRICT: ONLY if genuine Vietnamese voice exists)
        function fallbackSpeakVietnamese(text) {
            if (!('speechSynthesis' in window) || !text) return;
            const voice = cachedViVoice || findViVoice();
            // NEVER speak Vietnamese with an English voice on phones or computers!
            if (!voice || !voice.lang || !voice.lang.toLowerCase().startsWith('vi')) {
                playUrgentChime('call');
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
                console.warn('SpeechSynthesis fallback error:', e);
            }
        }

        function stopVietnameseVoice() {
            if (bambooTtsAudio) {
                try {
                    bambooTtsAudio.pause();
                    bambooTtsAudio.currentTime = 0;
                } catch (e) {}
            }
            if ('speechSynthesis' in window) {
                try { window.speechSynthesis.cancel(); } catch (e) {}
            }
        }

        // Test Speaker & Voice announcement with direct user tap
        function testOrUnlockSpeaker() {
            unlockAudioAndVibration();
            playUrgentChime('call');
            setTimeout(() => {
                playVietnameseVoice('Bàn số 1 có khách gọi', () => {
                    if (typeof showToast === 'function') {
                        showToast('Loa thông báo tiếng Việt hoạt động tốt!');
                    }
                });
            }, 350);
            if (navigator.vibrate) {
                navigator.vibrate([300, 150, 300]);
            }
        }

        // Native System Web Notification & Phone Vibration (Supported even when phone screen is locked)
        function requestNotificationPermission() {
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }
        }

        function sendNativeNotification(title, body, tableId) {
            try {
                if (!('Notification' in window) || Notification.permission !== 'granted') return;

                const options = {
                    body: body,
                    icon: '/images/bamboo/bamboo-logo.png',
                    badge: '/images/bamboo/bamboo-logo.png',
                    vibrate: [800, 300, 800, 300, 1000],
                    tag: 'bamboo-urgent-alert',
                    requireInteraction: true,
                    renotify: true,
                    data: { tableId: tableId },
                    actions: [
                        { action: 'ack', title: '👉 XÁC NHẬN VỚI KHÁCH HÀNG' }
                    ]
                };

                if (window.bambooSwRegistration && window.bambooSwRegistration.showNotification) {
                    window.bambooSwRegistration.showNotification(title, options);
                } else {
                    const n = new Notification(title, options);
                    n.onclick = function() {
                        window.focus();
                        handleUrgentAlertAction();
                        n.close();
                    };
                }
            } catch (e) {
                console.warn('Native notification error:', e);
            }
        }

        // Screen Wake Lock API: Keep phone screen awake during staff shift
        let wakeLockSentinel = null;
        async function requestScreenWakeLock() {
            try {
                if ('wakeLock' in navigator && !wakeLockSentinel) {
                    wakeLockSentinel = await navigator.wakeLock.request('screen');
                    wakeLockSentinel.addEventListener('release', () => {
                        wakeLockSentinel = null;
                    });
                }
            } catch (e) {}
        }
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                requestScreenWakeLock();
            }
        });

        // Register Service Worker for lock-screen notifications
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/bamboo-sw.js').then(reg => {
                window.bambooSwRegistration = reg;
            }).catch(() => {});

            navigator.serviceWorker.addEventListener('message', event => {
                if (event.data && event.data.type === 'NOTIFICATION_ACTION') {
                    handleUrgentAlertAction();
                }
            });
        }

        // Full Audio & Vibration Unlock on first user touch / tap
        let isAudioUnlocked = false;
        function unlockAudioAndVibration() {
            if (isAudioUnlocked) return;
            isAudioUnlocked = true;
            getAudioContext();
            requestScreenWakeLock();

            // Prime HTML5 Audio element with silent pulse so mobile browsers allow background playback
            try {
                const a = getBambooTtsAudio();
                a.src = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA';
                const p = a.play();
                if (p !== undefined) p.then(() => a.pause()).catch(() => {});
            } catch (e) {}

            if ('speechSynthesis' in window) {
                findViVoice();
                try {
                    const dummy = new SpeechSynthesisUtterance('');
                    window.speechSynthesis.speak(dummy);
                } catch (e) {}
            }
            if (navigator.vibrate) {
                try { navigator.vibrate(60); } catch (e) {}
            }
            requestNotificationPermission();
            const icon = document.getElementById('soundStatusIcon');
            const text = document.getElementById('soundStatusText');
            if (icon) icon.className = 'fa-solid fa-volume-high text-success';
            if (text) text.innerText = 'Loa: Sẵn sàng';
        }
        document.addEventListener('click', unlockAudioAndVibration, { passive: true });
        document.addEventListener('touchstart', unlockAudioAndVibration, { passive: true });

        // Prominent Urgent Alert Controller: Repeats Chime + Voice + Vibration UNTIL staff acknowledges
        let alertLoopActive = false;
        let alertLoopTimeout = null;

        function triggerUrgentNotification(data) {
            // data: { type: 'order'|'reservation'|'service_call', title: '', desc: '', speech: '', action: fn, tableId: ... }
            const bar = document.getElementById('urgentAlertBar');
            if (!bar) return;

            bar.classList.remove('order-alert', 'reservation-alert', 'call-alert');
            if (data.type === 'service_call' || data.type === 'call') {
                bar.classList.add('call-alert');
                document.getElementById('urgentAlertIcon').innerText = '📢';
            } else if (data.type === 'reservation') {
                bar.classList.add('reservation-alert');
                document.getElementById('urgentAlertIcon').innerText = '📅';
            } else {
                bar.classList.add('order-alert');
                document.getElementById('urgentAlertIcon').innerText = '🔔';
            }

            document.getElementById('urgentAlertTitle').innerText = data.title;
            document.getElementById('urgentAlertDesc').innerText = data.desc;
            appState.pendingAlertAction = data.action;

            bar.classList.remove('d-none');
            alertLoopActive = true;

            if (alertLoopTimeout) {
                clearTimeout(alertLoopTimeout);
                alertLoopTimeout = null;
            }

            // Recursive cycle: Play Chime -> Play Voice cleanly to end -> Wait 2.2s -> Repeat!
            // Guarantees voice is never cut off or overlapped!
            const executeCycle = () => {
                if (!alertLoopActive) return;

                playUrgentChime(data.type);
                if (navigator.vibrate) {
                    navigator.vibrate([600, 250, 600, 250, 800]);
                }
                sendNativeNotification(data.title, data.desc, data.tableId);

                if (data.speech) {
                    setTimeout(() => {
                        if (!alertLoopActive) return;
                        playVietnameseVoice(data.speech, () => {
                            if (alertLoopActive) {
                                alertLoopTimeout = setTimeout(executeCycle, 2200);
                            }
                        });
                    }, 350);
                } else {
                    if (alertLoopActive) {
                        alertLoopTimeout = setTimeout(executeCycle, 3500);
                    }
                }
            };

            executeCycle();
        }

        function dismissUrgentAlert() {
            alertLoopActive = false;
            if (alertLoopTimeout) {
                clearTimeout(alertLoopTimeout);
                alertLoopTimeout = null;
            }
            if (appState.urgentAlertInterval) {
                clearInterval(appState.urgentAlertInterval);
                appState.urgentAlertInterval = null;
            }
            stopVietnameseVoice();
            if (navigator.vibrate) {
                navigator.vibrate(0);
            }
            const bar = document.getElementById('urgentAlertBar');
            if (bar) {
                bar.classList.add('d-none');
            }
            appState.pendingAlertAction = null;
        }

        async function handleUrgentAlertAction() {
            const action = appState.pendingAlertAction;
            dismissUrgentAlert();
            if (typeof action === 'function') {
                await action();
            }
        }

        // KDS Ready Notifications Handler on Mobile POS (Supports Bếp, Bar & VietQR Bank Webhook)
        let mobKnownKdsAlertIds = new Set();
        function renderMobileKdsAlerts() {
            const box = document.getElementById('mobileKdsReadyContainer');
            if (!box) return;
            const alerts = appState.kdsReadyNotifications || [];
            if (alerts.length === 0 || appState.staff?.pos_role === 'kitchen') {
                box.classList.add('d-none');
                box.innerHTML = '';
                return;
            }

            alerts.forEach(a => {
                if (!mobKnownKdsAlertIds.has(a.id)) {
                    mobKnownKdsAlertIds.add(a.id);
                    if (appState.isFirstTickDone && (a.station === 'bank_qr' || (a.message || '').includes('VietQR'))) {
                        playUrgentChime('call');
                        playVietnameseVoice(`${a.table_name} đã thanh toán chuyển khoản VietQR thành công ${a.item_summary || ''}`);
                    }
                }
            });

            box.classList.remove('d-none');
            box.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="badge bg-success fs-6"><i class="fa-solid fa-bell me-1"></i> Thông Báo Bếp / Bar / VietQR (${alerts.length})</span>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 fw-bold" onclick="ackAllMobileKdsAlerts()" title="Tắt tất cả thông báo">
                        <i class="fa-solid fa-check-double me-1"></i> Tắt tất cả (${alerts.length})
                    </button>
                </div>
                ${alerts.map(a => {
                    const isBank = a.station === 'bank_qr' || (a.message || '').includes('VietQR');
                    return `
                    <div class="alert ${isBank ? 'alert-primary border-primary' : 'alert-success border-success'} d-flex justify-content-between align-items-center py-2 px-2 mb-2 shadow border-2 animate__animated animate__pulse">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fs-4">${isBank ? '💸' : '🍽️'}</span>
                            <div>
                                <strong class="text-dark">${a.table_name}:</strong>
                                <span class="${isBank ? 'text-primary' : 'text-success'} fw-bold ms-1" style="font-size: 13px;">${a.message}</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-sm ${isBank ? 'btn-primary' : 'btn-success'} fw-bold text-nowrap px-2 py-1" onclick="ackMobileKdsAlert(${a.id})">
                                <i class="fa-solid fa-check me-1"></i> ${isBank ? 'Đã Nhận' : 'Đã Bưng'}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-1" onclick="ackMobileKdsAlert(${a.id})" title="Tắt thông báo này">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                    `;
                }).join('')}
            `;
        }

        async function ackMobileKdsAlert(notifId) {
            try {
                if (appState.kdsReadyNotifications) {
                    appState.kdsReadyNotifications = appState.kdsReadyNotifications.filter(a => a.id !== notifId);
                    renderMobileKdsAlerts();
                }
                await apiCall('/tables/action', 'POST', {
                    action: 'kds_ack_notification',
                    notification_id: notifId
                });
            } catch (e) {
                console.warn('ackMobileKdsAlert error:', e);
            }
        }

        async function ackAllMobileKdsAlerts() {
            try {
                appState.kdsReadyNotifications = [];
                renderMobileKdsAlerts();
                await apiCall('/tables/action', 'POST', {
                    action: 'kds_ack_notification',
                    ack_all: true
                });
            } catch (e) {
                console.warn('ackAllMobileKdsAlerts error:', e);
            }
        }

        function formatVnd(val) {
            return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(Math.round(val || 0));
        }

        async function apiCall(endpoint, method = 'GET', body = null) {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 7000); // 7s network timeout for mobile network drops

            const headers = {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'Cache-Control': 'no-cache, no-store, must-revalidate',
                'Pragma': 'no-cache'
            };
            if (appState.token) {
                headers['X-Bamboo-Token'] = appState.token;
            }

            try {
                const sep = endpoint.includes('?') ? '&' : '?';
                const url = '/bamboo/api/v1/mobile' + endpoint + (method === 'GET' ? `${sep}_t=${Date.now()}` : '');
                const res = await fetch(url, {
                    method: method,
                    headers: headers,
                    body: body ? JSON.stringify(body) : null,
                    cache: 'no-store',
                    signal: controller.signal
                });
                clearTimeout(timeoutId);
                if (res.status === 401 && !endpoint.startsWith('/auth/login')) {
                    localStorage.removeItem('bamboo_pos_token');
                    appState.token = '';
                    appState.staff = null;
                    if (typeof showLoginGate === 'function') showLoginGate();
                }
                return await res.json();
            } catch (e) {
                clearTimeout(timeoutId);
                const offBar = document.getElementById('offlineBar');
                if (offBar) offBar.classList.remove('d-none');
                return { ok: false, error: e.message };
            }
        }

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

        // Active Staff Profile UI Updater
        function updateStaffUI() {
            if (!appState.staff) return;
            const nameEl = document.getElementById('staffNameDisplay');
            if (nameEl) nameEl.innerText = appState.staff.name || appState.staff.username || 'Nhân Viên';
            const roleEl = document.getElementById('staffRoleHeader');
            if (roleEl) roleEl.innerText = appState.staff.role_label || appState.staff.pos_role || 'Nhân Viên';
            const avatarEl = document.getElementById('staffAvatarCircle');
            if (avatarEl) {
                const initial = (appState.staff.name || appState.staff.username || 'B')[0].toUpperCase();
                avatarEl.innerText = initial;
                if (appState.staff.avatar_color) avatarEl.style.backgroundColor = appState.staff.avatar_color;
            }
        }

        // Fullscreen Security Gate Logic
        function showLoginGate() {
            gatePin = '';
            updateGatePinDots();
            document.getElementById('loginGateError').classList.add('d-none');
            document.getElementById('loginGate').classList.remove('d-none');
            document.getElementById('appShell').classList.add('d-none');
        }

        function hideLoginGate() {
            document.getElementById('loginGate').classList.add('d-none');
            document.getElementById('appShell').classList.remove('d-none');
        }

        function tapGatePin(digit) {
            getAudioContext();
            if (gatePin.length < 4) {
                gatePin += digit;
                updateGatePinDots();
                if (gatePin.length === 4) {
                    submitGatePinLogin();
                }
            }
        }

        function clearGatePin() {
            gatePin = '';
            updateGatePinDots();
            document.getElementById('loginGateError').classList.add('d-none');
        }

        function backspaceGatePin() {
            if (gatePin.length > 0) {
                gatePin = gatePin.substring(0, gatePin.length - 1);
                updateGatePinDots();
            }
        }

        function updateGatePinDots() {
            for (let i = 0; i < 4; i++) {
                const dot = document.getElementById('gateDot' + i);
                if (dot) dot.classList.toggle('filled', i < gatePin.length);
            }
        }

        let gateSelectedStaffId = 0;
        function selectLoginStaffRole(staffId, roleLabel, btn) {
            getAudioContext();
            gateSelectedStaffId = staffId;
            const labelEl = document.getElementById('loginSelectedStaffLabel');
            if (labelEl) labelEl.innerText = staffId > 0 ? roleLabel : '';
            document.querySelectorAll('.login-role-chip').forEach(el => {
                el.classList.remove('active', 'btn-outline-success');
                el.classList.add('btn-outline-secondary');
            });
            if (btn) {
                btn.classList.add('active', 'btn-outline-success');
                btn.classList.remove('btn-outline-secondary');
            }
            gatePin = '';
            updateGatePinDots();
        }

        async function submitGatePinLogin() {
            if (!gatePin || gatePin.length !== 4) return;
            const errEl = document.getElementById('loginGateError');
            errEl.classList.add('d-none');

            try {
                const payload = { mode: 'pin', pin_code: gatePin };
                if (gateSelectedStaffId > 0) {
                    payload.user_id = gateSelectedStaffId;
                }
                const res = await apiCall('/auth/login', 'POST', payload);
                if (res.ok && res.token) {
                    localStorage.setItem('bamboo_pos_token', res.token);
                    appState.token = res.token;
                    appState.staff = res.staff;
                    hideLoginGate();
                    updateStaffUI();
                    applyRolePermissionsToUI();
                    await loadBootstrapData();
                    syncDeltaTick();
                } else {
                    errEl.innerText = res.message || 'Mã PIN không đúng! Vui lòng thử lại.';
                    errEl.classList.remove('d-none');
                    clearGatePin();
                }
            } catch (e) {
                errEl.innerText = 'Lỗi kết nối: ' + e.message;
                errEl.classList.remove('d-none');
                clearGatePin();
            }
        }

        // Authentication & Role-Based UI Enforcer
        async function checkAuth() {
            if (!appState.token) {
                showLoginGate();
                return;
            }

            const res = await apiCall('/auth/me');
            if (res.ok && res.staff) {
                appState.staff = res.staff;
                hideLoginGate();
                updateStaffUI();
                applyRolePermissionsToUI();
                await loadBootstrapData();
            } else {
                localStorage.removeItem('bamboo_pos_token');
                appState.token = '';
                appState.staff = null;
                showLoginGate();
            }
        }

        function applyRolePermissionsToUI() {
            if (!appState.staff) return;
            const role = appState.staff.pos_role || 'waiter';

            const navTables = document.getElementById('navBtnTables');
            const navKds = document.getElementById('navBtnKds');
            const navReservations = document.getElementById('navBtnReservations');
            const navReports = document.getElementById('navBtnReports');
            const navStaff = document.getElementById('navBtnStaff');
            const navSettings = document.getElementById('navBtnSettings');

            // Reset visibility
            [navTables, navKds, navReservations, navReports, navStaff, navSettings].forEach(b => {
                if (b) b.classList.remove('d-none');
            });
            const mgrDashLi = document.getElementById('managerDashboardMenuLi');
            if (mgrDashLi) mgrDashLi.classList.toggle('d-none', role !== 'manager');
            const canViewRevenue = Number(appState.staff.super_user || 0) === 1;
            document.querySelectorAll('.js-revenue-only').forEach(el => el.classList.toggle('d-none', !canViewRevenue));

            if (role === 'kitchen') {
                // Kitchen staff only works with KDS order tickets
                if (navTables) navTables.classList.add('d-none');
                if (navReservations) navReservations.classList.add('d-none');
                if (navReports) navReports.classList.add('d-none');
                if (navStaff) navStaff.classList.add('d-none');
                if (navSettings) navSettings.classList.add('d-none');
                if (navKds) switchNav('kds', navKds);
            } else if (role === 'waiter') {
                // Waiter takes orders and guides guests to tables
                if (navReports) navReports.classList.add('d-none');
                if (navStaff) navStaff.classList.add('d-none');
                if (navSettings) navSettings.classList.add('d-none');
                if (navTables) switchNav('tables', navTables);
            } else if (role === 'cashier') {
                // Cashier does checkout, view tables, reports, settings; no staff management
                if (navStaff) navStaff.classList.add('d-none');
                if (navTables) switchNav('tables', navTables);
            } else if (role === 'manager') {
                // Manager has unrestricted access
                if (navTables) switchNav('tables', navTables);
            }
            if (navReports && !canViewRevenue) navReports.classList.add('d-none');
        }

        // Realtime 2s Delta Sync
        let isSyncInProgress = false;
        let lastSyncTimestamp = 0;

        async function syncDeltaTick(force = false) {
            if (!appState.token) return;
            if (isSyncInProgress && !force) {
                if (Date.now() - lastSyncTimestamp > 8000) {
                    isSyncInProgress = false; // reset hung sync
                } else {
                    return;
                }
            }
            isSyncInProgress = true;
            lastSyncTimestamp = Date.now();

            try {
                const res = await apiCall(`/sync-delta?since_order_id=${appState.sinceOrderId}&since_reservation_id=${appState.sinceReservationId}&paper_width=${appState.printPrefs.paperWidth}`);
                if (!res.ok) {
                    document.getElementById('offlineBar').classList.remove('d-none');
                    document.getElementById('syncDot').className = 'badge rounded-pill bg-danger ms-1';
                    document.getElementById('syncDot').innerText = '● Mất mạng';
                    isSyncInProgress = false;
                    return;
                }

                document.getElementById('offlineBar').classList.add('d-none');
                document.getElementById('syncDot').className = 'badge rounded-pill bg-success ms-1';
                document.getElementById('syncDot').innerText = '● Online (' + (res.server_time || '') + ')';

            // Auto Update Check & Automatic Refresh
            if (res.app_version && res.app_version.web_version) {
                const serverVer = res.app_version.web_version;
                const localVer = localStorage.getItem('bamboo_web_version') || '2.1.0';
                if (serverVer !== localVer) {
                    localStorage.setItem('bamboo_web_version', serverVer);
                    showToast('🚀 Hệ thống đã cập nhật phiên bản mới (' + serverVer + '). Đang làm mới dữ liệu...');
                    setTimeout(() => location.reload(), 1200);
                }
            }

            appState.tables = res.tables || [];
            appState.activeOrders = res.active_orders || [];

            // Update KPI
            if (res.kpi) {
                document.getElementById('kpiOccupied').innerText = `${res.kpi.occupied_tables} / ${res.kpi.total_tables || 30}`;
                document.getElementById('kpiFloorTotal').innerText = formatVnd(res.kpi.open_floor_total);
                document.getElementById('kpiPaidToday').innerText = formatVnd(res.kpi.paid_today_total);
            }

            // Real-time Prominent Alert on Table Calls (QR Bell from customer sitting at table)
            appState.pendingServiceCalls = res.service_calls || [];
            if (res.service_calls && res.service_calls.length > 0) {
                const unhandled = res.service_calls.filter(c => !appState.knownCallIds.has(c.id));
                if (unhandled.length > 0) {
                    const call = unhandled[0];
                    const tableVoice = formatVoiceTableName(call.table_name);
                    let callDesc = '';
                    let speechMsg = '';

                    if (call.call_type === 'bill') {
                        callDesc = `Khách ${call.table_name} yêu cầu thanh toán hóa đơn`;
                        speechMsg = `${tableVoice} khách gọi thanh toán.`;
                    } else if (call.call_type === 'ice_utensils') {
                        callDesc = `Khách ${call.table_name} xin thêm đá và chén đũa`;
                        speechMsg = `${tableVoice} khách gọi thêm đá và chén đũa.`;
                    } else {
                        callDesc = `Khách ${call.table_name} đang gọi nhân viên phục vụ`;
                        speechMsg = `${tableVoice} có khách gọi.`;
                    }
                    
                    appState.knownCallIds.add(call.id);
                    triggerUrgentNotification({
                        type: 'service_call',
                        tableId: call.dining_table_id,
                        title: `📢 ${tableVoice.toUpperCase()} ĐANG GỌI!`,
                        desc: (call.zone_name ? `Khu vực: ${call.zone_name} • ` : '') + callDesc,
                        speech: speechMsg,
                        action: async () => {
                            await acknowledgeServiceCall(call.id, call.dining_table_id);
                            showToast(`✅ Đã xác nhận tiếp nhận với ${tableVoice}!`);
                            openTableOrder(call.dining_table_id);
                        }
                    });
                }
            } else {
                appState.pendingServiceCalls = [];
            }

            // Real-time Prominent Alert on new customer reservations from website
            if (res.pending_reservations && res.pending_reservations.length > 0) {
                if (appState.knownReservationIds.size === 0) {
                    // Populate initial known IDs on first sync
                    res.pending_reservations.forEach(r => appState.knownReservationIds.add(r.id));
                } else {
                    const brandNewList = res.pending_reservations.filter(r => !appState.knownReservationIds.has(r.id) && r.status === 'pending');
                    if (brandNewList.length > 0) {
                        const r = brandNewList[0];
                        const gName = r.guest_name || 'Quý Khách';
                        const gNum = r.guest_num || 2;
                        brandNewList.forEach(r => appState.knownReservationIds.add(r.id));

                        triggerUrgentNotification({
                            type: 'reservation',
                            title: '📅 CÓ KHÁCH ĐẶT BÀN MỚI TỪ WEBSITE!',
                            desc: `Khách ${gName} • ${gNum} người • Giờ: ${r.reserve_time_format || r.reserve_time} (${r.reserve_date})`,
                            speech: `Có khách đặt bàn mới từ website, khách ${gName}, ${gNum} người`,
                            action: () => {
                                const navBtn = document.getElementById('navBtnReservations');
                                if (navBtn) switchNav('reservations', navBtn);
                            }
                        });
                    }
                }
            }
            if (res.max_reservation_id) {
                appState.sinceReservationId = Math.max(appState.sinceReservationId, res.max_reservation_id);
            }

            // Update pending reservations list & badge counter
            if (res.pending_reservations) {
                appState.reservations = res.pending_reservations;
                updateReservationBadges(res.kpi?.pending_reservations_count);
                renderReservationsList();
            }

            // Real-time Prominent Alert on new orders
            if (res.new_orders && res.new_orders.length > 0 && appState.sinceOrderId > 0) {
                const o = res.new_orders[0];
                const tableVoice = formatVoiceTableName(o.table_name);
                triggerUrgentNotification({
                    type: 'order',
                    title: '🔔 CÓ ĐƠN HÀNG MỚI!',
                    desc: `${o.table_name} vừa gọi món (Lượt #${o.round_number})`,
                    speech: `${tableVoice} có đơn gọi món mới`,
                    action: () => {
                        if (appState.staff?.pos_role === 'kitchen') {
                            const navBtn = document.getElementById('navBtnKds');
                            if (navBtn) switchNav('kds', navBtn);
                        } else {
                            openTableOrder(o.table_id);
                        }
                    }
                });
            }
            appState.sinceOrderId = res.max_order_id || appState.sinceOrderId;

            // Auto-print pending jobs
            if (res.pending_print_jobs && res.pending_print_jobs.length > 0) {
                handleAutoPrintJobs(res.pending_print_jobs);
            }

            // Sync KDS Ready Notifications
            if (res.kds_ready_notifications) {
                appState.kdsReadyNotifications = res.kds_ready_notifications;
                renderMobileKdsAlerts();
            }

            renderTablesGrid();
            renderKdsCards();
            } catch (err) {
                console.warn('syncDeltaTick error:', err);
            } finally {
                isSyncInProgress = false;
            }
        }

        function triggerOrderAlert(msg) {
            document.getElementById('alertBannerText').innerText = msg;
            document.getElementById('alertBanner').classList.remove('d-none');
            try {
                document.getElementById('orderAudio').play();
            } catch (e) {}
            if (navigator.vibrate) {
                navigator.vibrate([400, 200, 400]);
            }
        }

        function dismissAlert() {
            document.getElementById('alertBanner').classList.add('d-none');
        }

        function handleAutoPrintJobs(jobs) {
            if (!Array.isArray(jobs) || jobs.length === 0) return;
            const p = appState.printPrefs;
            const ackIds = [];

            // CRITICAL ARCHITECTURE RULE:
            // Standard mobile phones (iPhone/Android used by waiters) do NOT hijack LAN print jobs.
            // Jobs are printed directly by the LAN Relay to printer 192.168.1.199:9100.
            // Only trigger local intent if this device is specifically a Sunmi handheld terminal with hardware printer.
            const isDedicatedSunmiHardware = Boolean(window.sunmi || (p.useSunmi && window.AndroidBridge));

            jobs.forEach(job => {
                let shouldPrint = false;
                if (job.station === 'kitchen' && p.autoKitchen) shouldPrint = true;
                if (job.station === 'bar' && p.autoBar) shouldPrint = true;
                if ((job.station === 'cashier' || job.job_type === 'customer_receipt') && p.autoReceipt) shouldPrint = true;

                if (shouldPrint && isDedicatedSunmiHardware) {
                    ackIds.push(job.id);
                    if (window.sunmi && typeof window.sunmi.printEscPos === 'function') {
                        try {
                            window.sunmi.printEscPos(job.escpos_base64);
                        } catch (e) {
                            console.error('Sunmi native print error:', e);
                        }
                    }
                }
            });

            if (ackIds.length > 0) {
                apiCall('/print-jobs/ack', 'POST', { job_ids: ackIds, device_id: 'Sunmi-Handheld' });
            }
        }

        // Render Tables Grid
        function renderTablesGrid() {
            const container = document.getElementById('tablesGrid');
            if (!container) return;

            if (!appState.tables || appState.tables.length === 0) {
                container.innerHTML = `
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="fa-solid fa-chair fa-2x mb-2 text-success opacity-75"></i>
                        <p class="fw-bold mb-1">Chưa có danh sách bàn hoặc đang tải...</p>
                        <button class="btn btn-sm btn-outline-success mt-2" onclick="loadBootstrapData().then(() => renderTablesGrid())">
                            <i class="fa-solid fa-rotate me-1"></i>Tải lại danh sách bàn
                        </button>
                    </div>`;
                return;
            }

            const filtered = appState.tables.filter(t => {
                if (appState.activeZone !== 'all' && t.zone_code !== appState.activeZone) return false;
                return true;
            });

            if (filtered.length === 0) {
                container.innerHTML = `
                    <div class="col-12 text-center py-4 text-muted">
                        <i class="fa-solid fa-chair fa-2x mb-2 opacity-50"></i>
                        <p class="fw-semibold mb-0">Không có bàn nào trong khu vực này</p>
                    </div>`;
                return;
            }

            container.innerHTML = filtered.map(t => {
                const status = t.status || 'available';
                const sess = t.session;
                const totalDisplay = sess ? formatVnd(sess.total_amount) : '';
                const mins = (sess && sess.minutes_seated !== undefined && sess.minutes_seated !== null) ? sess.minutes_seated : 1;
                const rounds = (sess && sess.total_rounds !== undefined && sess.total_rounds !== null) ? sess.total_rounds : 1;
                const paxBadge = (sess && sess.guest_count) ? ` • 👥${sess.guest_count}` : '';
                const waitLevel = t.wait_level || (sess ? sess.wait_level : 'normal') || 'normal';
                let waitClass = '';
                if (sess && waitLevel === 'overdue') waitClass = 'wait-overdue';
                else if (sess && waitLevel === 'warning') waitClass = 'wait-warning';

                const openedTime = sess ? (sess.opened_at_time || '--:--') : '';
                const orderTime = sess ? (sess.last_order_time || openedTime) : '';
                const timeDisplay = sess
                    ? `${waitLevel === 'overdue' ? '🚨' : (waitLevel === 'warning' ? '⚠️' : '')}${mins}′ • Vào ${openedTime} • Order ${orderTime}`
                    : (t.zone_code === 'beach' ? '🏖️ Bãi cát' : '🏠 Nhà tre');

                const pendingCall = (appState.pendingServiceCalls || []).find(c => Number(c.dining_table_id) === Number(t.id));
                const callBadge = pendingCall ? `
                    <div class="position-absolute top-0 start-50 translate-middle-x mt-1" style="z-index: 5;">
                        <span class="badge bg-danger shadow px-2 py-1" style="font-size: 10px; animation: pulse-attention 1s infinite;">
                            <i class="fa-solid fa-bell me-1"></i>${pendingCall.call_type === 'bill' ? 'Thanh toán' : (pendingCall.call_type === 'ice_utensils' ? 'Thêm đá/chén' : 'Khách gọi')}
                        </span>
                    </div>` : '';

                return `
                    <div class="col position-relative">
                        <div class="table-card ${status} ${waitClass} ${pendingCall ? 'border border-danger border-2 shadow' : ''}" onclick="openTableOrder(${t.id})">
                            ${callBadge}
                            <span class="fs-4 fw-extrabold mb-0">${t.name.replace('Bàn ', '')}</span>
                            <small style="font-size: 9.5px; opacity: 0.92; line-height: 1.15;">${timeDisplay}</small>
                            ${sess ? `<div class="fw-bold mt-1" style="font-size: 11px;">${totalDisplay}${paxBadge}</div>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        }

        function setZoneFilter(zone, btn) {
            appState.activeZone = zone;
            document.querySelectorAll('.zone-chip').forEach(b => {
                b.className = 'btn btn-sm btn-outline-secondary fw-semibold text-nowrap zone-chip';
            });
            btn.className = 'btn btn-sm btn-success fw-bold text-nowrap zone-chip active';
            renderTablesGrid();
        }

        // Table Order Modal & Guest Count Management
        let currentModalPendingCall = null;
        let pendingOpenTable = null;
        let selectedGuestCount = 2;

        async function openTableOrder(tableId) {
            const table = appState.tables.find(t => Number(t.id) === Number(tableId));
            if (!table) return;

            if (table.status === 'cleaning') {
                if (confirm(`Bàn ${table.name} đã được dọn dẹp sạch sẽ và sẵn sàng đón khách mới?`)) {
                    table.status = 'available';
                    renderTablesGrid();
                    apiCall('/tables/action', 'POST', {
                        action: 'mark_table_cleaned',
                        table_id: table.id
                    }).catch(console.error);
                }
                return;
            }

            // Quy trình mở bàn chuẩn nhà hàng: Bàn trống (chưa có khách/chưa có phiên) -> Hiển thị pop up Mở Bàn & Chọn Số Khách trước
            if (table.status === 'available' && !table.session) {
                showOpenTableModal(table);
                return;
            }

            // Bàn đã có khách hoặc đang mở -> Vào thẳng màn hình chọn món Order
            proceedToOrderModal(table);
        }

        function showOpenTableModal(table) {
            pendingOpenTable = table;
            selectedGuestCount = table.capacity ? Math.min(table.capacity, 4) : 2;
            const titleEl = document.getElementById('openTableModalTitle');
            if (titleEl) titleEl.innerHTML = `<i class="fa-solid fa-chair me-2"></i>MỞ BÀN: ${table.name}`;
            const zoneEl = document.getElementById('openTableModalZoneTitle');
            if (zoneEl) zoneEl.innerText = `${table.zone_name || ''} • Sức chứa chuẩn: ${table.capacity || 4} khách`;
            const noteEl = document.getElementById('openTableNoteInput');
            if (noteEl) noteEl.value = '';
            setGuestCountDisplay(selectedGuestCount);

            const modalEl = document.getElementById('openTableModal');
            if (modalEl) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            }
        }

        function setGuestCountDisplay(num) {
            selectedGuestCount = Math.max(1, Math.min(99, parseInt(num, 10) || 1));
            const numEl = document.getElementById('openTableGuestCountNum');
            if (numEl) numEl.innerText = selectedGuestCount;

            const chips = document.querySelectorAll('#openTableQuickChips button');
            chips.forEach(btn => {
                const val = parseInt(btn.innerText, 10);
                if (val === selectedGuestCount) {
                    btn.classList.remove('btn-outline-primary');
                    btn.classList.add('btn-success');
                } else {
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-outline-primary');
                }
            });
        }

        function changeGuestCountStep(delta) {
            setGuestCountDisplay(selectedGuestCount + delta);
        }

        async function confirmOpenTableAndOrder() {
            if (!pendingOpenTable) return;
            const table = pendingOpenTable;
            const count = selectedGuestCount || 2;
            const note = document.getElementById('openTableNoteInput')?.value || '';

            const modalEl = document.getElementById('openTableModal');
            if (modalEl) {
                const inst = bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            }

            table.guest_count = count;
            if (!table.session) {
                table.session = {
                    guest_count: count,
                    status: 'open',
                    items: [],
                    subtotal: 0,
                    total_amount: 0
                };
            } else {
                table.session.guest_count = count;
            }

            // Ghi nhận mở bàn lên hệ thống máy chủ
            apiCall('/tables/action', 'POST', {
                action: 'open_table',
                table_id: table.id,
                guest_count: count,
                note: note
            }).catch(console.error);

            proceedToOrderModal(table);
        }

        async function confirmOpenTableOnly() {
            if (!pendingOpenTable) return;
            const table = pendingOpenTable;
            const count = selectedGuestCount || 2;
            const note = document.getElementById('openTableNoteInput')?.value || '';

            const modalEl = document.getElementById('openTableModal');
            if (modalEl) {
                const inst = bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            }

            try {
                const res = await apiCall('/tables/action', 'POST', {
                    action: 'open_table',
                    table_id: table.id,
                    guest_count: count,
                    note: note
                });

                if (res.ok) {
                    showToast(`✅ Đã mở ${table.name} thành công (${count} khách)!`);
                    table.status = 'occupied';
                    if (!table.session) table.session = {};
                    table.session.guest_count = count;
                    renderTablesGrid();
                    syncDeltaTick(true);
                } else {
                    alert(res.message || 'Không thể mở bàn');
                }
            } catch (err) {
                alert('Lỗi: ' + err.message);
            }
        }

        async function promptChangeGuestCount() {
            if (!appState.activeTable) return;
            const current = appState.activeTable.guest_count || (appState.activeTable.session ? appState.activeTable.session.guest_count : 2);
            const val = prompt(`Cập nhật số lượng khách cho ${appState.activeTable.name}:`, current);
            if (val === null) return;
            const parsed = parseInt(val, 10);
            if (isNaN(parsed) || parsed < 1) {
                alert('Số khách không hợp lệ!');
                return;
            }

            appState.activeTable.guest_count = parsed;
            if (appState.activeTable.session) {
                appState.activeTable.session.guest_count = parsed;
            }
            const countValEl = document.getElementById('orderModalGuestCountVal');
            if (countValEl) countValEl.innerText = parsed;

            await apiCall('/tables/action', 'POST', {
                action: 'update_guest_count',
                table_id: appState.activeTable.id,
                guest_count: parsed
            });
            showToast(`👥 Đã cập nhật số khách ${appState.activeTable.name}: ${parsed} người`);
            renderTablesGrid();
        }

        async function proceedToOrderModal(table) {
            appState.activeTable = table;
            appState.cart = [];

            const guestCount = table.guest_count || (table.session ? table.session.guest_count : 2);
            appState.activeTable.guest_count = guestCount;

            document.getElementById('orderModalTableTitle').innerText = table.name;
            document.getElementById('orderModalZoneTitle').innerText = table.zone_name;
            const countValEl = document.getElementById('orderModalGuestCountVal');
            if (countValEl) countValEl.innerText = guestCount;

            // Check if this table has an active pending service call
            const pendingCall = (appState.pendingServiceCalls || []).find(c => Number(c.dining_table_id) === Number(table.id));
            const callAlertEl = document.getElementById('orderModalCallAlert');
            if (pendingCall && callAlertEl) {
                currentModalPendingCall = pendingCall;
                let cTypeLabel = 'Đang gọi nhân viên hỗ trợ';
                if (pendingCall.call_type === 'bill') cTypeLabel = 'Yêu cầu thanh toán hóa đơn';
                if (pendingCall.call_type === 'ice_utensils') cTypeLabel = 'Xin thêm đá và chén đũa';

                document.getElementById('orderModalCallText').innerText = `🔔 ${table.name}: ${cTypeLabel}`;
                document.getElementById('orderModalCallTime').innerText = `Ghi nhận lúc: ${pendingCall.created_at || 'Vừa xong'}`;
                callAlertEl.classList.remove('d-none');
            } else {
                currentModalPendingCall = null;
                if (callAlertEl) callAlertEl.classList.add('d-none');
            }

            // Ensure menus and categories are populated
            if (!appState.menus || appState.menus.length === 0) {
                await loadBootstrapData();
            }

            selectedCatId = null;
            clearMenuSearch();
            renderCatChips();
            renderMenuGrid();
            renderCartUI();
            populateTargetPrinterSelect();
            new bootstrap.Modal(document.getElementById('orderModal')).show();
        }

        async function ackCurrentTableCall() {
            if (!currentModalPendingCall) return;
            const callId = currentModalPendingCall.id;
            const tableId = currentModalPendingCall.dining_table_id;
            const tableVoice = formatVoiceTableName(appState.activeTable?.name);

            // Hide the alert banner in modal
            const callAlertEl = document.getElementById('orderModalCallAlert');
            if (callAlertEl) callAlertEl.classList.add('d-none');

            // Dismiss top urgent alert bar
            dismissUrgentAlert();

            await acknowledgeServiceCall(callId, tableId);
            showToast(`✅ Đã xác nhận với ${tableVoice}! Yêu cầu của khách đã hoàn tất.`);

            // Remove call from local list and update table badges
            appState.pendingServiceCalls = (appState.pendingServiceCalls || []).filter(c => c.id !== callId);
            renderTablesGrid();
        }

        function populateTargetPrinterSelect() {
            const sel = document.getElementById('orderTargetPrinterSelect');
            if (!sel) return;
            const currentVal = sel.value || 'all';
            let html = `
                <option value="all">🖨️ Tất cả máy in (Tự động: Bếp & Quầy Bar)</option>
                <option value="kitchen">🍳 Chỉ máy in Bếp Nóng</option>
                <option value="bar">🍹 Chỉ máy in Quầy Bar</option>
            `;
            if (appState.printers && appState.printers.length > 0) {
                appState.printers.forEach(p => {
                    if (p.is_enabled) {
                        const stLabel = p.station === 'kitchen' ? 'Bếp' : (p.station === 'bar' ? 'Bar' : (p.station === 'cashier' ? 'Thu Ngân' : p.station));
                        html += `<option value="${p.id}">🖨️ ${p.name} (${stLabel} - ${p.paper_width})</option>`;
                    }
                });
            }
            sel.innerHTML = html;
            sel.value = currentVal;
            updateTargetPrinterBadge(sel.value);
        }

        function updateTargetPrinterBadge(val) {
            const badge = document.getElementById('selectedPrinterBadge');
            if (!badge) return;
            if (val === 'kitchen') {
                badge.className = 'badge bg-danger';
                badge.innerText = 'Chỉ Bếp Nóng';
            } else if (val === 'bar') {
                badge.className = 'badge bg-info text-dark';
                badge.innerText = 'Chỉ Quầy Bar';
            } else if (val === 'all') {
                badge.className = 'badge bg-success';
                badge.innerText = 'Tất cả (Tự động)';
            } else {
                badge.className = 'badge bg-primary';
                const sel = document.getElementById('orderTargetPrinterSelect');
                badge.innerText = sel ? (sel.options[sel.selectedIndex]?.text.replace('🖨️ ', '').substring(0, 18) || 'Máy in riêng') : 'Đã chọn';
            }
        }

        function renderCatChips() {
            const chips = document.getElementById('orderCatChips');
            if (!chips) return;
            const totalCount = (appState.menus || []).length;
            chips.innerHTML = `<button class="btn btn-sm ${selectedCatId === null ? 'btn-dark active' : 'btn-outline-secondary'} py-1 px-2 fw-bold" onclick="filterCat(null, this)" style="font-size: 12px;">Tất cả (${totalCount})</button>` +
                (appState.categories || []).map(c => {
                    const count = (appState.menus || []).filter(m => Number(m.category_id) === Number(c.category_id)).length;
                    const isActive = selectedCatId !== null && Number(selectedCatId) === Number(c.category_id);
                    return `<button class="btn btn-sm ${isActive ? 'btn-dark active' : 'btn-outline-secondary'} py-1 px-2 fw-semibold" onclick="filterCat(${c.category_id}, this)" style="font-size: 12px;">${c.name_vi || c.name} (${count})</button>`;
                }).join('');
        }

        let selectedCatId = null;
        function filterCat(catId, btn) {
            selectedCatId = catId !== null ? Number(catId) : null;
            document.querySelectorAll('#orderCatChips button').forEach(b => {
                b.className = 'btn btn-sm btn-outline-secondary py-1 px-2 fw-semibold';
                b.style.fontSize = '12px';
            });
            if (btn) {
                btn.className = 'btn btn-sm btn-dark py-1 px-2 active fw-bold';
                btn.style.flexShrink = '0';
                btn.style.fontSize = '12px';
            }
            const searchInput = document.getElementById('orderSearchInput');
            renderMenuGrid(searchInput ? searchInput.value : '');
        }

        function renderMenuGrid(search = '') {
            const grid = document.getElementById('orderMenuGrid');
            if (!grid) return;

            if (!appState.menus || appState.menus.length === 0) {
                grid.innerHTML = `
                    <div class="col-12 text-center text-muted py-5">
                        <i class="fa-solid fa-spinner fa-spin fa-2x mb-3 text-success"></i>
                        <div class="fw-bold">Đang tải danh sách món ăn...</div>
                        <button class="btn btn-sm btn-outline-success mt-2" onclick="loadBootstrapData().then(() => renderMenuGrid())">
                            <i class="fa-solid fa-rotate me-1"></i>Tải lại thực đơn
                        </button>
                    </div>`;
                return;
            }

            const searchLower = (search || '').trim().toLowerCase();
            const filtered = appState.menus.filter(m => {
                if (selectedCatId !== null && Number(m.category_id) !== Number(selectedCatId)) {
                    return false;
                }
                if (searchLower) {
                    const searchText = (m.search_text || (m.name_vi || '') + ' ' + (m.name_en || '')).toLowerCase();
                    if (!searchText.includes(searchLower)) return false;
                }
                return true;
            });

            if (filtered.length === 0) {
                grid.innerHTML = `
                    <div class="col-12 text-center text-muted py-5">
                        <i class="fa-solid fa-utensils fa-2x mb-2 opacity-50"></i>
                        <div>Không tìm thấy món ăn nào phù hợp!</div>
                        ${selectedCatId !== null ? '<button class="btn btn-sm btn-link text-success mt-1" onclick="filterCat(null, null); renderCatChips();">Xem tất cả món</button>' : ''}
                    </div>`;
                return;
            }

            grid.innerHTML = filtered.map(m => `
                <div class="col">
                    <div class="dish-card h-100 p-2 border rounded-3 bg-white shadow-sm d-flex flex-column justify-content-between position-relative" 
                         style="cursor:pointer; min-height: 155px; transition: all 0.15s ease;"
                         onmouseover="this.classList.add('border-success','shadow')" 
                         onmouseout="this.classList.remove('border-success','shadow')"
                         onclick="addToCart(${m.menu_id})">
                        <div>
                            <div class="position-relative mb-2">
                                <img src="${m.image_url || '/images/bamboo/bamboo-logo.png'}" 
                                     class="dish-img w-100 rounded-2" 
                                     style="height: 96px; object-fit: contain; background: #F8FAFC; padding: 3px;"
                                     onerror="this.onerror=null; this.src='/images/bamboo/bamboo-logo.png';">
                                <span class="badge bg-dark bg-opacity-75 position-absolute top-0 end-0 m-1" style="font-size: 10px;">
                                    #${m.menu_id}
                                </span>
                            </div>
                            <div class="fw-bold text-dark small text-truncate" title="${m.name_vi || m.name_en}">${m.name_vi || m.name_en}</div>
                            ${m.name_en && m.name_en !== m.name_vi ? `<div class="text-muted text-truncate" style="font-size: 11px;">${m.name_en}</div>` : ''}
                        </div>
                        <div class="d-flex align-items-center justify-content-between mt-2 pt-1 border-top">
                            <span class="text-success fw-bold small">${m.price > 0 ? formatVnd(m.price) : 'Theo Thời Giá'}</span>
                            <span class="btn btn-sm btn-success rounded-circle p-0 d-inline-flex align-items-center justify-content-center" style="width:22px; height:22px; font-size:12px;">+</span>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        function clearMenuSearch() {
            const input = document.getElementById('orderSearchInput');
            if (input) input.value = '';
            const clearBtn = document.getElementById('orderSearchClearBtn');
            if (clearBtn) clearBtn.classList.add('d-none');
            renderMenuGrid('');
        }

        function filterMenuSearch(q) {
            const clearBtn = document.getElementById('orderSearchClearBtn');
            if (clearBtn) clearBtn.classList.toggle('d-none', !q || q.length === 0);
            renderMenuGrid(q);
        }

        function addToCart(menuId) {
            const menu = appState.menus.find(m => m.menu_id === menuId);
            if (!menu) return;
            const existing = appState.cart.find(c => c.menu_id === menuId);
            if (existing) {
                existing.qty++;
            } else {
                appState.cart.push({ menu_id: menuId, name: menu.name_vi, price: menu.price, qty: 1, note: '' });
            }
            renderCartUI();
        }

        function toggleMobileCartQuickModifier(cartIdx, modText) {
            const item = appState.cart[cartIdx];
            if (!item) return;
            const currentParts = (item.note || '').split(',').map(s => s.trim()).filter(Boolean);
            const exIdx = currentParts.findIndex(p => p.toLowerCase() === modText.toLowerCase());
            if (exIdx >= 0) currentParts.splice(exIdx, 1);
            else currentParts.push(modText);
            item.note = currentParts.join(', ');
            renderCartUI();
        }

        function renderCartUI() {
            const container = document.getElementById('cartLinesContainer');
            const totalDisplay = document.getElementById('orderModalTotalDisplay');
            const sess = appState.activeTable?.session;

            const cartCount = appState.cart.reduce((s, c) => s + c.qty, 0);
            const cartBadge = document.getElementById('cartItemCountBadge');
            if (cartBadge) cartBadge.innerText = cartCount;

            const sentCount = (sess?.items || []).reduce((s, c) => s + (c.qty || c.quantity || 1), 0);
            const sentBadge = document.getElementById('sentItemCountBadge');
            if (sentBadge) sentBadge.innerText = sentCount;

            const kitchenMods = appState.quickModifiers?.kitchen || ['Ít cay', 'Không cay', 'Không hành', 'Không tỏi', 'Nướng kỹ', 'Làm gấp / Ra trước'];
            const barMods = appState.quickModifiers?.bar || ['Ướp lạnh sâu', 'Ít đá', 'Không đá', 'Đá để riêng', 'Ít ngọt', 'Không đường'];

            if (appState.cart.length === 0) {
                container.innerHTML = '<small class="text-muted">Chưa chọn món mới nào</small>';
            } else {
                const existingItems = sess?.items || [];
                container.innerHTML = appState.cart.map((c, i) => {
                    const alreadyInBill = existingItems.find(x => Number(x.menu_id) === Number(c.menu_id));
                    const badge = alreadyInBill ? `<span class="badge bg-warning text-dark ms-1" style="font-size: 10px;" title="Đã có trên bàn — sẽ cộng dồn số lượng">Đã có ${alreadyInBill.qty}x</span>` : '';
                    const menuObj = (appState.menus || []).find(m => Number(m.menu_id) === Number(c.menu_id));
                    const isBar = (menuObj && menuObj.printer_station === 'bar');
                    const isService = (menuObj && ['none', 'service', 'no_print'].includes(menuObj.printer_station));
                    const mods = isService ? [] : (isBar ? barMods : kitchenMods);
                    const curNotes = (c.note || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
                    const modChips = mods.map(mod => {
                        const isSel = curNotes.includes(mod.toLowerCase());
                        const safeMod = mod.replace(/'/g, "\\'");
                        return `<span class="mob-quick-mod-chip ${isSel ? 'active' : ''}" onclick="toggleMobileCartQuickModifier(${i}, '${safeMod}')">${isSel ? '✓ ' : '+ '}${mod}</span>`;
                    }).join('');
                    return `
                    <div class="border rounded p-2 mb-1 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div>
                                <span class="fw-bold small">${c.qty}x ${c.name}</span> ${badge}
                                <div class="text-danger fw-bold" style="font-size: 11px;">${formatVnd(c.price * c.qty)}</div>
                            </div>
                            <div class="d-flex gap-1 align-items-center">
                                <button class="btn btn-xs btn-outline-danger py-0 px-2" onclick="changeQty(${i}, -1)">-</button>
                                <span class="fw-bold px-1">${c.qty}</span>
                                <button class="btn btn-xs btn-outline-success py-0 px-2" onclick="changeQty(${i}, 1)">+</button>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mb-1">${modChips}</div>
                        ${c.note ? `<div class="text-danger fw-semibold" style="font-size: 11px;">* Ghi chú: ${c.note}</div>` : ''}
                    </div>`;
                }).join('');
            }

            const sentContainer = document.getElementById('sentItemsContainer');
            const hasActive = sess && sess.items && sess.items.length > 0;
            const hasCancelled = sess && sess.cancelled_items && sess.cancelled_items.length > 0;

            if (hasActive || hasCancelled) {
                const waitLevel = sess?.wait_level || appState.activeTable?.wait_level || 'normal';
                const timeHeaderHtml = sess ? `
                    <div class="p-2 mb-2 rounded border ${waitLevel === 'overdue' ? 'bg-danger bg-opacity-10 border-danger' : (waitLevel === 'warning' ? 'bg-warning bg-opacity-10 border-warning' : 'bg-success bg-opacity-10 border-success')}" style="font-size: 11.5px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted">🕒 Giờ khách vào bàn:</span>
                            <strong class="text-dark">${sess.opened_at_display || sess.opened_at || '--:--'}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">✅ Giờ xác nhận order:</span>
                            <strong class="text-primary">${sess.last_order_confirmed_at || sess.opened_at_display || '--:--'}</strong>
                        </div>
                    </div>
                ` : '';

                let activeHtml = '';
                if (hasActive) {
                    activeHtml = sess.items.map(it => {
                        const safeName = (it.name || '').replace(/'/g, "\\'");
                        const confirmedTime = it.confirmed_at_time || sess.last_order_time || '';
                        return `
                            <div class="d-flex justify-content-between align-items-center bg-light rounded p-2 mb-1 border shadow-xs">
                                <div class="pe-2">
                                    <div class="fw-bold text-dark" style="font-size: 13px;">
                                        ${it.qty}x ${it.name}
                                        ${it.is_custom ? '<span class="badge bg-warning text-dark ms-1" style="font-size: 10px;">Món ngoài</span>' : ''}
                                        ${it.printer_station ? `<span class="badge ${it.printer_station === 'bar' ? 'bg-info text-dark' : (['none','service','no_print'].includes(it.printer_station) ? 'bg-warning text-dark' : 'bg-secondary')} ms-1" style="font-size: 9px;">${it.printer_station === 'bar' ? 'BAR' : (['none','service','no_print'].includes(it.printer_station) ? 'DỊCH VỤ' : 'BẾP')}</span>` : ''}
                                    </div>
                                    ${it.note ? `<div class="text-danger" style="font-size: 11px;">* Ghi chú: ${it.note}</div>` : ''}
                                    <span class="badge bg-white text-secondary border" style="font-size: 10px;">Lượt #${it.round_number || 1}</span>
                                    ${confirmedTime ? `<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle ms-1" style="font-size: 10px;">✅ Xác nhận: ${confirmedTime}</span>` : ''}
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-dark small">${formatVnd(it.subtotal)}</span>
                                    <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 fw-bold" onclick="openMobileCancelItemModal(${it.order_menu_id}, '${safeName}', ${it.qty}, ${it.price})" title="Hủy món & in báo Bếp/Bar">
                                        <i class="fa-solid fa-trash me-1"></i>Hủy
                                    </button>
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    activeHtml = '<div class="text-muted small py-1"><i class="fa-solid fa-circle-check text-success me-1"></i>Không có món nào đang phục vụ</div>';
                }

                let cancelledHtml = '';
                if (hasCancelled) {
                    cancelledHtml = `
                        <div class="mt-2 text-end">
                            <button type="button" class="btn btn-link btn-xs text-danger text-decoration-none p-0" style="font-size: 11px;" onclick="const el=document.getElementById('mobCancelledItemsList'); if(el) el.classList.toggle('d-none');">
                                <i class="fa-solid fa-clock-rotate-left me-1"></i>Xem món đã hủy (${sess.cancelled_items.length})
                            </button>
                        </div>
                        <div id="mobCancelledItemsList" class="d-none mt-2 pt-2 border-top border-danger border-opacity-25">
                            <div class="text-danger fw-bold mb-1" style="font-size: 11px;"><i class="fa-solid fa-ban me-1"></i>Món Đã Hủy (${sess.cancelled_items.length}) — Đã Báo Bếp/Bar:</div>
                            ${sess.cancelled_items.map(it => `
                                <div class="d-flex justify-content-between align-items-center bg-white border border-danger border-opacity-50 rounded p-1 mb-1 text-muted" style="opacity: 0.85;">
                                    <div>
                                        <div class="fw-bold text-danger text-decoration-line-through" style="font-size: 12px;">${it.qty}x ${it.name}</div>
                                        ${it.cancel_reason ? `<div class="text-muted" style="font-size: 10px;">Lý do: <em>${it.cancel_reason}</em></div>` : ''}
                                        <span class="badge bg-danger text-white" style="font-size: 9px;">❌ ĐÃ HỦY CHẾ BIẾN</span>
                                    </div>
                                    <span class="small text-muted text-decoration-line-through">${formatVnd(it.subtotal)}</span>
                                </div>
                            `).join('')}
                        </div>
                    `;
                }

                sentContainer.innerHTML = timeHeaderHtml + activeHtml + cancelledHtml;
            } else {
                sentContainer.innerHTML = '<small class="text-muted">Bàn trống (chưa có món đã in)</small>';
            }

            const cartTotal = appState.cart.reduce((s, c) => s + (c.price * c.qty), 0);
            const sessTotal = sess ? sess.total_amount : 0;
            totalDisplay.innerText = formatVnd(cartTotal + sessTotal);
            if (typeof renderMobileAiUpsellChips === 'function') renderMobileAiUpsellChips();
        }

        function changeQty(idx, delta) {
            appState.cart[idx].qty += delta;
            if (appState.cart[idx].qty <= 0) {
                appState.cart.splice(idx, 1);
            }
            renderCartUI();
        }

        async function printOrderTicket() {
            if (!appState.activeTable) {
                alert('Vui lòng chọn bàn phục vụ!');
                return;
            }
            if (!appState.cart || appState.cart.length === 0) {
                alert('Vui lòng chọn ít nhất một món trước khi bấm In Phiếu!');
                return;
            }

            const printBtn = document.getElementById('btnSendKitchenModal');
            const originalHtml = printBtn ? printBtn.innerHTML : '';
            if (printBtn) {
                printBtn.disabled = true;
                printBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Đang In Phiếu...';
            }

            try {
                const targetPrinter = document.getElementById('orderTargetPrinterSelect')?.value || 'all';
                const guestCount = appState.activeTable.guest_count || (appState.activeTable.session ? appState.activeTable.session.guest_count : 2);
                const res = await apiCall('/orders/place', 'POST', {
                    table_id: appState.activeTable.id,
                    items: appState.cart,
                    note: '',
                    guest_count: guestCount,
                    paper_width: appState.printPrefs.paperWidth,
                    target_printer: targetPrinter
                });

                if (res.ok) {
                    // Immediately trigger hardware auto-print jobs if available
                    if (res.print_jobs && res.print_jobs.length > 0) {
                        // Sunmi có máy in tích hợp: in nội bộ (handleAutoPrintJobs tự xác nhận)
                        handleAutoPrintJobs(res.print_jobs);
                        const firstJob = res.print_jobs[0];
                        // Điện thoại thường: KHÔNG mở hộp thoại in, chỉ theo dõi LAN Relay xác nhận in thật
                        executeMobilePrint(
                            firstJob.print_url,
                            firstJob.rawbt_url,
                            null,
                            `Phiếu Chế Biến (${appState.activeTable?.name})`,
                            res.print_jobs,
                            res.print_jobs.map(j => Number(j.id))
                        );
                    } else {
                        showToast('🖨️ Đã in phiếu và chuyển lệnh tới máy in Bếp & Quầy Bar thành công!');
                    }
                    appState.cart = [];
                    const modalEl = document.getElementById('orderModal');
                    if (modalEl) {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    }
                    syncDeltaTick(true);
                } else {
                    alert(res.message || 'Lỗi khi in phiếu');
                }
            } catch (e) {
                alert('Lỗi kết nối khi gửi lệnh in phiếu: ' + e.message);
            } finally {
                if (printBtn) {
                    printBtn.disabled = false;
                    printBtn.innerHTML = originalHtml;
                }
            }
        }
        // Alias for compatibility
        const sendOrderToKitchen = printOrderTicket;

        function openMobileCancelItemModal(orderMenuId, dishName, currentQty, unitPrice) {
            document.getElementById('mobileCancelOrderMenuId').value = orderMenuId;
            document.getElementById('mobileCancelDishMaxQty').value = currentQty;
            document.getElementById('mobileCancelDishName').innerText = dishName;
            document.getElementById('mobileCancelDishQtyText').innerText = currentQty + 'x';

            const qtyInput = document.getElementById('mobileCancelDishQtyInput');
            qtyInput.value = currentQty;
            qtyInput.max = currentQty;
            qtyInput.min = 1;

            document.getElementById('mobileCancelDishReasonInput').value = 'Khách đổi ý / Đổi món khác';

            const modal = new bootstrap.Modal(document.getElementById('mobileCancelItemModal'));
            modal.show();
        }

        function setMobileCancelReason(reason) {
            document.getElementById('mobileCancelDishReasonInput').value = reason;
        }

        async function submitMobileCancelItem() {
            const orderMenuId = document.getElementById('mobileCancelOrderMenuId').value;
            const maxQty = parseInt(document.getElementById('mobileCancelDishMaxQty').value) || 1;
            const qty = parseInt(document.getElementById('mobileCancelDishQtyInput').value) || 1;
            const reason = (document.getElementById('mobileCancelDishReasonInput').value || '').trim();

            if (!reason) {
                alert('Vui lòng chọn hoặc nhập lý do hủy món để Bếp/Bar và Quản lý nắm rõ!');
                return;
            }

            if (qty <= 0 || qty > maxQty) {
                alert('Số lượng hủy không hợp lệ (từ 1 đến ' + maxQty + ')!');
                return;
            }

            const btn = document.getElementById('btnConfirmMobileCancelItem');
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang hủy & in phiếu...';

            try {
                const res = await apiCall('/tables/action', 'POST', {
                    action: 'cancel_item',
                    table_id: appState.activeTable.id,
                    order_menu_id: orderMenuId,
                    qty: qty,
                    reason: reason
                });

                if (res.ok) {
                    showToast('✅ ' + (res.message || 'Đã hủy món và gửi lệnh in dừng chế biến tới Bếp/Bar!'));
                    if (res.print_url) {
                        executeMobilePrint(res.print_url, res.rawbt_url, res.escpos_base64, `Báo Hủy Món (${appState.activeTable?.name})`);
                    }
                    const modalEl = document.getElementById('mobileCancelItemModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    syncDeltaTick(true);
                } else {
                    alert('Lỗi: ' + (res.message || 'Không thể hủy món!'));
                }
            } catch (err) {
                alert('Lỗi kết nối khi hủy món: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        }

        function openMobileCustomDishModal() {
            if (!appState.activeTable) {
                alert('Vui lòng chọn bàn ăn trước khi thêm món!');
                return;
            }
            mobileCustomStationManual = false;
            document.getElementById('mobileCustomDishName').value = '';
            document.getElementById('mobileCustomDishPrice').value = '';
            document.getElementById('mobileCustomDishQty').value = '1';
            document.getElementById('mobileCustomDishStation').value = 'kitchen';
            document.getElementById('mobileCustomDishNote').value = '';

            const modal = new bootstrap.Modal(document.getElementById('mobileCustomDishModal'));
            modal.show();
        }

        let mobileCustomStationManual = false;
        function isMobileServiceKeyword(raw) {
            if (!raw) return false;
            return /(?:^|[^\p{L}])(?:ghế|sunbed|sup|massage|khăn)(?:$|[^\p{L}])/iu.test(raw);
        }
        function autoDetectMobileCustomStation(val) {
            if (mobileCustomStationManual) return;
            const sel = document.getElementById('mobileCustomDishStation');
            if (!sel) return;
            sel.value = isMobileServiceKeyword(val) ? 'none' : 'kitchen';
        }

        async function submitMobileCustomDish() {
            if (!appState.activeTable) {
                alert('Vui lòng chọn bàn ăn trước!');
                return;
            }
            const name = (document.getElementById('mobileCustomDishName').value || '').trim();
            const price = parseFloat(document.getElementById('mobileCustomDishPrice').value) || 0;
            const qty = parseInt(document.getElementById('mobileCustomDishQty').value) || 1;
            const station = document.getElementById('mobileCustomDishStation').value || 'kitchen';
            const note = (document.getElementById('mobileCustomDishNote').value || '').trim();

            if (!name) {
                alert('Vui lòng nhập tên món / đồ uống hoặc phụ thu ngoài menu!');
                return;
            }
            if (price < 0) {
                alert('Đơn giá không được âm!');
                return;
            }

            const btn = document.getElementById('btnConfirmMobileCustomItem');
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang thêm & in...';

            try {
                const res = await apiCall('/tables/action', 'POST', {
                    action: 'add_custom_item',
                    table_id: appState.activeTable.id,
                    name: name,
                    price: price,
                    qty: qty,
                    station: station,
                    station_manual: Boolean(mobileCustomStationManual),
                    note: note
                });

                if (res.ok) {
                    showToast('✅ ' + (res.message || 'Đã thêm món ngoài menu và in phiếu chế biến!'));
                    const modalEl = document.getElementById('mobileCustomDishModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    syncDeltaTick(true);
                } else {
                    alert('Lỗi: ' + (res.message || 'Không thể thêm món ngoài menu!'));
                }
            } catch (err) {
                alert('Lỗi kết nối: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        }

        // Hủy bàn / Đóng bàn trên Mobile POS
        function openMobileCancelTableModal() {
            if (!appState.activeTable) {
                alert('Vui lòng chọn bàn cần hủy!');
                return;
            }
            const modalEl = document.getElementById('mobileCancelTableModal');
            if (modalEl) {
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.show();
            }
        }

        function setMobCancelReason(reason) {
            const input = document.getElementById('mobileCancelTableReasonInput');
            if (input) input.value = reason;
        }

        async function confirmMobileCancelTable() {
            if (!appState.activeTable?.id) return;
            const tableName = appState.activeTable.name || ('Bàn #' + appState.activeTable.id);
            const reason = (document.getElementById('mobileCancelTableReasonInput')?.value || '').trim() || 'Nhân viên hủy bàn/đóng bàn';

            if (!confirm(`Bạn có chắc chắn muốn HỦY BÀN và ĐÓNG BÀN [${tableName}]?\nToàn bộ món chưa thanh toán sẽ bị hủy và bàn trả về BÀN TRỐNG.`)) {
                return;
            }

            const btn = document.getElementById('btnConfirmMobileCancelTable');
            const origText = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang hủy bàn...';
            }

            try {
                const res = await apiCall('/tables/action', 'POST', {
                    action: 'cancel_table',
                    table_id: appState.activeTable.id,
                    reason: reason
                });

                if (res.ok) {
                    showToast('✅ ' + (res.message || 'Đã hủy bàn thành công!'));
                    bootstrap.Modal.getInstance(document.getElementById('mobileCancelTableModal'))?.hide();
                    bootstrap.Modal.getInstance(document.getElementById('orderModal'))?.hide();
                    appState.activeTable = null;
                    syncDeltaTick(true);
                } else {
                    alert('Lỗi: ' + (res.message || 'Không thể hủy bàn!'));
                }
            } catch (err) {
                alert('Lỗi kết nối: ' + err.message);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origText;
                }
            }
        }

        // Print Bill Bottom-Sheet (AG-P037 §C) & Checkout Bottom-Sheet (AG-P037 §D)
        let printBillLang = 'vi';
        let printBillMethod = null;
        let currentPayMethod = null;

        function buildQuickCashSuggestions(totalAmt) {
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

        function openPrintBillSheet() {
            const tbl = appState.activeTable;
            const sess = tbl?.session;
            if (!sess?.id) {
                alert('Bàn chưa có hóa đơn để in bill!');
                return;
            }

            const zoneLabel = tbl.zone_name || 'Nhà Hàng';
            const pax = sess.guest_count || 2;
            document.getElementById('printBillMetaLine').innerText = `${tbl.name} · ${zoneLabel} · ${pax} khách`;
            document.getElementById('printBillTotalDisplay').innerText = formatVnd(sess.total_amount);

            const defaultLang = sess.resolved_bill_lang || sess.bill_lang || 'vi';
            const resCode = sess.resolved_bill_source || '';
            document.getElementById('printBillSourceNote').innerText = resCode ? `theo đặt bàn #${resCode}` : '';

            selectPrintBillLang(defaultLang);
            selectPrintBillPayMethod(null); // NEVER pre-select a payment method when opening "In bill"

            new bootstrap.Modal(document.getElementById('printBillModal')).show();
        }

        function selectPrintBillLang(lang) {
            printBillLang = lang || 'vi';
            document.querySelectorAll('#printBillLangGrid .ag-lang-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.lang === printBillLang);
            });
            const el = document.getElementById('mobiReceiptLang');
            if (el) el.value = printBillLang;
        }

        function selectPrintBillPayMethod(method) {
            printBillMethod = method || null;
            document.querySelectorAll('#printBillPayGrid .ag-pay-btn-tall').forEach(btn => {
                btn.classList.toggle('active', printBillMethod !== null && btn.dataset.method === printBillMethod);
            });
            const cta = document.getElementById('btnConfirmPrintBill');
            if (cta) {
                const enabled = printBillMethod !== null;
                cta.disabled = !enabled;
                cta.classList.toggle('is-disabled', !enabled);
            }
        }

        async function confirmPrintBill() {
            const sess = appState.activeTable?.session;
            if (!sess?.id || !printBillMethod) return;

            const btn = document.getElementById('btnConfirmPrintBill');
            const orig = btn.innerText;
            btn.disabled = true;
            btn.innerText = 'Đang gửi lệnh in...';

            try {
                const res = await apiCall('/print-jobs/reprint', 'POST', {
                    type: 'receipt',
                    session_id: sess.id,
                    paper_width: appState.printPrefs?.paperWidth || '80mm',
                    lang: printBillLang,
                    payment_method: printBillMethod,
                });
                if (res && res.ok) {
                    sess.bill_lang = res.bill_lang || printBillLang;
                    sess.resolved_bill_lang = sess.bill_lang;
                    sess.payment_method = res.payment_method || printBillMethod;
                    sess.bill_printed_at_hm = res.bill_printed_at_hm || sess.bill_printed_at_hm || new Date().toTimeString().slice(0, 5);
                    localStorage.setItem('bamboo_receipt_lang', sess.bill_lang);

                    if (res.job) {
                        executeMobilePrint(res.job.print_url, res.job.rawbt_url, res.job.escpos_base64, `In bill ${appState.activeTable.name}`, [], res.job.id ? [Number(res.job.id)] : null);
                    }
                    bootstrap.Modal.getInstance(document.getElementById('printBillModal'))?.hide();
                    syncDeltaTick(true);
                } else {
                    alert(res?.message || 'Không thể gửi lệnh in bill');
                }
            } catch (err) {
                alert('Lỗi kết nối: ' + err.message);
            } finally {
                btn.disabled = (printBillMethod === null);
                btn.innerText = orig;
            }
        }

        function openCheckoutModal() {
            const tbl = appState.activeTable;
            const sess = tbl?.session;
            if (!sess) return;

            const billLang = sess.resolved_bill_lang || sess.bill_lang || 'vi';
            const printedMethod = (sess.bill_printed_at_hm && sess.payment_method) ? sess.payment_method : null;

            document.getElementById('checkoutMetaLine').innerText = printedMethod
                ? `${tbl.name} · bill đã in ${sess.bill_printed_at_hm} (${billLang.toUpperCase()})`
                : `${tbl.name} · chưa in bill`;
            document.getElementById('checkoutAmountDisplay').innerText = formatVnd(sess.total_amount);
            document.getElementById('checkoutPaySubnote').innerText = printedMethod
                ? 'đã chọn khi in bill · đổi được'
                : 'chọn cách trả để đóng bàn';

            const memo = sess.vietqr_memo || ('BAMBOO ' + (tbl.table_code || 'BAN').toUpperCase().replace(/-/g, ' '));
            document.getElementById('checkoutQrMemoText').innerText = memo;

            let qrUrl = sess.vietqr_url;
            if (!qrUrl && appState.vietqr) {
                const bId = appState.vietqr.bank_short_name || 'ICB';
                const bAcc = appState.vietqr.bank_account || '106877259008';
                const bHold = encodeURIComponent(appState.vietqr.bank_holder || 'TA NGOC THU');
                qrUrl = `https://img.vietqr.io/image/${bId}-${bAcc}-compact2.png?amount=${Math.round(sess.total_amount)}&addInfo=${encodeURIComponent(memo)}&accountName=${bHold}`;
            }
            document.getElementById('vietQrImg').src = qrUrl || '';

            const qrText = document.getElementById('checkoutQrBankText');
            if (qrText) {
                const vqr = appState.vietqr || {};
                const bId = vqr.bank_short_name || sess.vietqr_bank || 'ICB';
                const bAcc = vqr.bank_account || sess.vietqr_account || '106877259008';
                const bHold = vqr.bank_holder || sess.vietqr_holder || 'TA NGOC THU';
                qrText.innerText = `${bId} · ${bAcc} (${bHold})`;
            }

            const amt = Number(sess.total_amount || 0);
            const pills = buildQuickCashSuggestions(amt);
            document.getElementById('cashSuggestions').innerHTML = pills.map(v => `
                <button type="button" class="ag-cash-pill" data-val="${v}" onclick="setCashAmount(${v})">${v === Math.round(amt) ? 'Đưa đủ' : Number(v).toLocaleString('vi-VN')}</button>
            `).join('');

            const langEl = document.getElementById('mobiReceiptLang');
            if (langEl) langEl.value = billLang;

            setCashAmount(Math.round(amt));
            document.getElementById('checkoutQrPreviewCollapse')?.classList.add('d-none');

            // CRITICAL AG-P037 §D: pre-select ONLY if table already printed bill with a payment method; otherwise NONE!
            togglePayMethod(printedMethod);
            new bootstrap.Modal(document.getElementById('checkoutModal')).show();
        }

        function togglePayMethod(m) {
            currentPayMethod = m || null;
            document.querySelectorAll('#checkoutPayGrid .ag-pay-btn-short').forEach(btn => {
                const isSel = currentPayMethod !== null && btn.dataset.method === currentPayMethod;
                btn.classList.toggle('active', isSel);
                btn.querySelector('.ag-check-icon')?.classList.toggle('d-none', !isSel);
            });
            document.getElementById('cashBox').classList.toggle('d-none', currentPayMethod !== 'cod');
            document.getElementById('qrBox').classList.toggle('d-none', currentPayMethod !== 'bank_qr');
            document.getElementById('cardBox').classList.toggle('d-none', currentPayMethod !== 'card');

            const cta = document.getElementById('btnConfirmMobileCheckout');
            if (cta) {
                const enabled = currentPayMethod !== null;
                cta.disabled = !enabled;
                cta.classList.toggle('is-disabled', !enabled);
            }
        }

        function setCashAmount(v) {
            document.getElementById('cashInput').value = v;
            document.querySelectorAll('#cashSuggestions .ag-cash-pill').forEach(btn => {
                btn.classList.toggle('active', Number(btn.dataset.val) === Number(v));
            });
            calcChange();
        }

        function calcChange() {
            const amt = appState.activeTable?.session?.total_amount || 0;
            const rawVal = document.getElementById('cashInput').value;
            const cash = rawVal === '' ? amt : (parseFloat(rawVal) || 0);
            const change = Math.max(0, cash - amt);
            document.getElementById('changeDisplay').innerText = formatVnd(change);
        }

        async function confirmCheckout() {
            if (!currentPayMethod) return;
            const sess = appState.activeTable?.session;
            const lang = sess?.resolved_bill_lang || sess?.bill_lang || document.getElementById('mobiReceiptLang')?.value || 'vi';
            const res = await apiCall('/tables/action', 'POST', {
                action: 'checkout',
                table_id: appState.activeTable.id,
                payment_method: currentPayMethod,
                cash_received: parseFloat(document.getElementById('cashInput').value) || Number(sess?.total_amount || 0),
                paper_width: appState.printPrefs.paperWidth,
                lang: lang
            });

            if (res.ok) {
                const pWidth = appState.printPrefs?.paperWidth || '80mm';
                const printUrl = res.receipt_url || `/pos/print/receipt/${res.session_id || sess?.id}?paper=${pWidth}&lang=${lang}`;
                executeMobilePrint(printUrl, res.receipt_job?.rawbt_url, res.receipt_job?.escpos_base64, 'Hóa đơn thanh toán', [], res.receipt_job?.id ? [Number(res.receipt_job.id)] : null);
                bootstrap.Modal.getInstance(document.getElementById('checkoutModal'))?.hide();
                bootstrap.Modal.getInstance(document.getElementById('orderModal'))?.hide();
                syncDeltaTick();
            } else {
                alert(res.message || 'Lỗi thanh toán');
            }
        }

        // KDS Views
        function renderKdsCards() {
            const container = document.getElementById('kdsCardsContainer');
            if (!container) return;
            const orders = appState.activeOrders.filter(o => {
                if (appState.kdsStation !== 'all') {
                    return o.items.some(it => it.printer_station === appState.kdsStation);
                }
                return true;
            });

            container.innerHTML = orders.map(o => `
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                            <span class="fw-bold">${o.table_name}</span>
                            <span class="badge bg-secondary">${o.pos_status_label}</span>
                        </div>
                        <div class="card-body p-2">
                            ${o.items.map(it => `
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>${it.qty}x ${it.name}</span>
                                    <span>${it.item_status}</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="card-footer p-2 bg-transparent">
                            <button class="btn btn-sm btn-success w-100 fw-bold" onclick="advanceOrderStatus(${o.order_id}, '${o.pos_status}')">CẬP NHẬT TRẠNG THÁI</button>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        async function advanceOrderStatus(orderId, currentStatus) {
            const next = currentStatus === 'pending_confirm' ? 'cooking' : (currentStatus === 'cooking' ? 'ready' : 'completed');
            await apiCall('/orders/update-status', 'POST', { order_id: orderId, pos_status: next });
            syncDeltaTick();
        }

        function setKdsStation(st, btn) {
            appState.kdsStation = st;
            document.querySelectorAll('.kds-station-chip').forEach(b => b.className = 'btn btn-sm btn-outline-dark fw-semibold kds-station-chip');
            btn.className = 'btn btn-sm btn-dark fw-bold kds-station-chip active';
            renderKdsCards();
        }

        // Navigation Switcher
        function switchNav(viewId, btn) {
            document.querySelectorAll('.pos-view').forEach(v => v.classList.add('d-none'));
            const targetView = document.getElementById('view-' + viewId);
            if (targetView) targetView.classList.remove('d-none');
            document.querySelectorAll('.pos-bottom-nav .nav-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');

            if (viewId === 'tables') renderTablesGrid();
            if (viewId === 'reports') loadReportsData();
            if (viewId === 'staff') loadStaffData();
            if (viewId === 'reservations') renderReservationsList();
            if (viewId === 'settings') loadPrintersList();
        }

        function updateReservationBadges(serverPendingCount) {
            const todayStr = new Date().toISOString().slice(0, 10);
            const allRes = appState.reservations || [];

            // Accurate actionable pending count: Only upcoming/today reservations with NO table assigned yet
            const unassignedPending = allRes.filter(r => {
                if (r.is_pending_unassigned !== undefined) return Boolean(r.is_pending_unassigned);
                const isPast = r.reserve_date && r.reserve_date < todayStr;
                const hasTable = Boolean(r.assigned_table_id || r.table_name);
                return !isPast && !hasTable && r.status === 'pending';
            });

            const pendingCount = serverPendingCount !== undefined ? Math.max(0, Number(serverPendingCount)) : unassignedPending.length;

            // Bottom navigation badge: ONLY show red badge when there are unassigned pending guests needing action
            const badge = document.getElementById('reservationBadge');
            if (badge) {
                badge.innerText = pendingCount;
                badge.classList.toggle('d-none', pendingCount <= 0);
            }

            // Filter chip badge
            const chipBadge = document.getElementById('chipCountUnassigned');
            if (chipBadge) {
                chipBadge.innerText = pendingCount;
                chipBadge.classList.toggle('d-none', pendingCount <= 0);
            }
        }

        function setReservationFilter(filter, btn) {
            appState.reservationFilter = filter;
            document.querySelectorAll('.res-filter-chip').forEach(b => {
                b.classList.remove('btn-success', 'active');
                b.classList.add('btn-outline-secondary');
            });
            if (btn) {
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-success', 'active');
            }
            renderReservationsList();
        }

        // Online Table Reservations Manager
        function renderReservationsList() {
            const container = document.getElementById('reservationsListContainer');
            if (!container) return;

            const todayStr = new Date().toISOString().slice(0, 10);
            const allRes = appState.reservations || [];
            const filter = appState.reservationFilter || 'today_upcoming';

            const filtered = allRes.filter(r => {
                const isPast = r.is_past !== undefined ? Boolean(r.is_past) : (r.reserve_date && r.reserve_date < todayStr);
                const hasTable = Boolean(r.assigned_table_id || r.table_name);
                const isDone = isPast || r.status === 'completed' || r.status === 'seated' || r.status === 'cancelled';
                const isUnassignedPending = !isPast && !hasTable && r.status === 'pending';

                if (filter === 'today_upcoming') {
                    // Only active/upcoming reservations for today and future
                    return !isPast && r.status !== 'completed' && r.status !== 'cancelled';
                }
                if (filter === 'unassigned') {
                    return isUnassignedPending || (!isPast && !hasTable && r.status !== 'cancelled' && r.status !== 'completed');
                }
                if (filter === 'assigned') {
                    return !isPast && hasTable && r.status !== 'cancelled';
                }
                if (filter === 'history') {
                    return isDone;
                }
                return true; // 'all'
            });

            if (filtered.length === 0) {
                const emptyMsg = filter === 'unassigned'
                    ? 'Hiện không có khách nào chờ xếp bàn'
                    : (filter === 'assigned' 
                        ? 'Chưa có phiếu đặt bàn nào được xếp bàn hôm nay' 
                        : (filter === 'history' 
                            ? 'Chưa có lịch sử khách đã dùng xong' 
                            : 'Không có lượt đặt bàn nào trong mục này'));
                container.innerHTML = `
                    <div class="col-12 text-center text-muted py-5">
                        <i class="fa-solid fa-calendar-xmark fa-2x mb-2 opacity-50"></i>
                        <div class="fw-semibold">${emptyMsg}</div>
                        <button class="btn btn-sm btn-outline-success mt-3" onclick="syncDeltaTick(true)">
                            <i class="fa-solid fa-rotate me-1"></i>Làm mới dữ liệu
                        </button>
                    </div>`;
                return;
            }

            container.innerHTML = filtered.map(r => {
                const isPast = r.is_past !== undefined ? Boolean(r.is_past) : (r.reserve_date && r.reserve_date < todayStr);
                const hasTable = Boolean(r.assigned_table_id || r.table_name);
                const isCancelled = r.status === 'cancelled';
                const isCompleted = isPast || r.status === 'completed' || r.status === 'seated';

                let cardBorder = 'border-0';
                let statusBadge = '';
                let tableInfoHtml = '';

                if (isCancelled) {
                    cardBorder = 'border-0 opacity-75';
                    statusBadge = `<span class="badge bg-secondary"><i class="fa-solid fa-ban me-1"></i>Đã hủy</span>`;
                    tableInfoHtml = `<div class="text-muted"><i class="fa-solid fa-circle-xmark me-1"></i>Đã hủy lịch</div>`;
                } else if (isCompleted) {
                    cardBorder = 'border-0 bg-light';
                    statusBadge = `<span class="badge bg-secondary"><i class="fa-solid fa-check me-1"></i>${hasTable ? 'Đã dùng bữa' : 'Đã xong'}</span>`;
                    tableInfoHtml = hasTable
                        ? `<div><i class="fa-solid fa-chair me-1 text-secondary"></i>Bàn đã ngồi: <strong class="text-secondary">${r.table_name}</strong></div>`
                        : `<div class="text-muted"><i class="fa-solid fa-user-check me-1"></i>Lịch sử khách đã ghé</div>`;
                } else if (hasTable) {
                    cardBorder = 'border-start border-4 border-success shadow-sm';
                    statusBadge = `<span class="badge bg-success"><i class="fa-solid fa-chair me-1"></i>${r.table_name}</span>`;
                    tableInfoHtml = `<div><i class="fa-solid fa-chair me-1 text-success"></i>Bàn đã xếp: <strong class="text-success">${r.table_name}</strong></div>`;
                } else {
                    cardBorder = 'border-start border-4 border-warning shadow-sm';
                    statusBadge = `<span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Chờ xếp bàn</span>`;
                    tableInfoHtml = `<div class="text-danger fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Chưa xếp bàn (${r.preferred_zone_label || 'Tùy chọn'})</div>`;
                }

                let depositInfoHtml = '';
                let depositBtnHtml = '';
                if (parseInt(r.deposit_required || 0) === 1) {
                    const depAdults = parseInt(r.adults || r.guest_num || 1);
                    const depUnit = parseFloat(r.deposit_unit_amount || 0);
                    const fmtNum = (n) => Number(n || 0).toLocaleString('vi-VN') + 'đ';
                    const depDetail = depUnit > 0 ? ` (${depAdults} NL × ${fmtNum(depUnit)})` : '';
                    const evHtml = r.deposit_reason ? `<div class="text-primary fw-semibold" style="font-size:11px;">🎉 ${r.deposit_reason}</div>` : '';
                    if (r.deposit_status === 'paid' || r.deposit_status === 'confirmed') {
                        depositInfoHtml = `<div class="mt-1"><span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Đã cọc: ${fmtNum(r.deposit_amount)}${depDetail}</span>${evHtml}</div>`;
                    } else {
                        depositInfoHtml = `<div class="mt-1"><span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Chờ cọc: ${fmtNum(r.deposit_amount)}${depDetail}</span>${evHtml}</div>`;
                        if (!isCompleted && !isCancelled) {
                            depositBtnHtml = `<button class="btn btn-sm btn-outline-success fw-bold" onclick="confirmReservationAction(${r.reservation_id}, 'confirm_deposit', '${(r.guest_name || '').replace(/'/g, "\\'")}')"><i class="fa-solid fa-money-bill-check me-1"></i>Xác nhận cọc</button>`;
                        }
                    }
                }

                const escAttr = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const wa = r.whatsapp || null;
                const waBtnHtml = (wa && wa.valid && wa.url)
                    ? `<a href="${escAttr(wa.url)}" target="_blank" rel="noopener" onclick="mobileLogWhatsAppOpened(${r.reservation_id})" class="btn btn-success fw-bold w-100 d-flex align-items-center justify-content-center px-3" style="min-height: 44px; background:#25D366; border-color:#1EBE5D; font-size:13.5px;">
                            <i class="fa-brands fa-whatsapp me-2 fs-5"></i>Gửi xác nhận qua WhatsApp
                       </a>`
                    : `<div class="w-100 text-danger small fw-semibold py-1 px-2 bg-light border border-danger rounded text-center">Số điện thoại không hợp lệ cho WhatsApp</div>`;
                const emailStatusHtml = r.email_status
                    ? `<div class="mt-1 p-1 rounded bg-info-subtle text-dark border" style="font-size:11px;"><i class="fa-solid fa-envelope-circle-check text-success me-1"></i>${escAttr(r.email_status)}</div>`
                    : '';
                const waOpenedHtml = `<div id="pos-wa-badge-${r.reservation_id}" class="mt-1 ${r.whatsapp_opened_label ? '' : 'd-none'}"><span class="badge bg-success-subtle text-success border border-success" style="font-size:11px;"><i class="fa-brands fa-whatsapp me-1"></i><span class="wa-opened-text">${escAttr(r.whatsapp_opened_label || '')}</span></span></div>`;

                return `
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100 ${cardBorder}">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark">
                                            <i class="fa-solid fa-user me-1 text-success"></i>${escAttr(r.guest_name || 'Khách')}
                                        </h6>
                                        <a href="tel:${escAttr(r.telephone)}" class="text-decoration-none small text-primary fw-semibold">
                                            <i class="fa-solid fa-phone me-1"></i>${escAttr(r.telephone || 'Chưa có SĐT')}
                                        </a>
                                    </div>
                                    ${statusBadge}
                                </div>
                                <div class="small text-muted mb-2">
                                    <div><i class="fa-solid fa-clock me-1"></i>Thời gian: <strong class="text-dark">${escAttr(r.reserve_time_format || r.reserve_time)}</strong> (${escAttr(r.reserve_date)})</div>
                                    <div><i class="fa-solid fa-users me-1"></i>Số khách: <strong class="text-dark">${r.guest_num} người</strong>${r.kids > 0 ? ` (${r.adults} NL, ${r.kids} trẻ em)` : ''}</div>
                                    ${depositInfoHtml}
                                    ${tableInfoHtml}
                                    ${emailStatusHtml}
                                    ${waOpenedHtml}
                                    ${r.comment ? `<div class="mt-1 p-2 bg-light rounded text-dark fst-italic" style="font-size:11px;">"${escAttr(r.comment)}"</div>` : ''}
                                </div>
                                <div class="my-2">
                                    ${waBtnHtml}
                                </div>
                                <div class="d-flex gap-1 my-2 flex-wrap">
                                    <a href="sms:${(r.telephone || '').replace(/[^0-9]/g, '')}" class="btn btn-sm btn-outline-dark fw-bold px-2 py-1" style="font-size:11px;">
                                        <i class="fa-solid fa-message me-1"></i>SMS
                                    </a>
                                    <a href="https://zalo.me/${(r.telephone || '').replace(/[^0-9]/g, '')}" target="_blank" class="btn btn-sm text-white fw-bold px-2 py-1" style="font-size:11px; background:#0068FF;">
                                        <i class="fa-solid fa-comment-dots me-1"></i>Zalo
                                    </a>
                                    <a href="https://maps.app.goo.gl/RZxp8UF62TWE6ovq9" target="_blank" class="btn btn-sm btn-outline-primary fw-bold px-2 py-1" style="font-size:11px;">
                                        <i class="fa-solid fa-location-dot me-1"></i>Maps
                                    </a>
                                </div>
                                <div class="d-flex gap-1 mt-2 pt-2 border-top flex-wrap">
                                    ${depositBtnHtml}
                                    ${r.status === 'pending' ? `
                                        <button class="btn btn-sm btn-primary fw-bold" style="min-height: 44px;" onclick="confirmReservationAction(${r.reservation_id}, 'confirm', '${(r.guest_name || '').replace(/'/g, "\\'")}')">
                                            <i class="fa-solid fa-check-double me-1"></i>Xác nhận bàn
                                        </button>
                                    ` : ''}
                                    ${r.email ? `
                                        <button class="btn btn-sm btn-outline-success fw-bold" style="min-height: 44px;" onclick="confirmReservationAction(${r.reservation_id}, 'send_confirmation_email', '${(r.guest_name || '').replace(/'/g, "\\'")}')" title="Gửi lại email xác nhận bàn">
                                            <i class="fa-solid fa-envelope-circle-check me-1"></i>Gửi lại email
                                        </button>
                                    ` : ''}
                                    ${!isCompleted && !isCancelled ? `
                                        <button class="btn btn-sm ${hasTable ? 'btn-outline-secondary' : 'btn-success'} flex-grow-1 fw-bold" style="min-height: 44px;" onclick="openAssignTableModal(${r.reservation_id}, '${(r.guest_name || '').replace(/'/g, "\\'")}')">
                                            <i class="fa-solid fa-chair me-1"></i>${hasTable ? 'Đổi Bàn' : 'Xếp Bàn Ngay'}
                                        </button>
                                    ` : ''}
                                    ${hasTable || isCompleted ? `
                                        <button class="btn btn-sm btn-outline-warning text-dark fw-bold" onclick="mobileSendThankYou(${r.reservation_id}, '${(r.guest_name || '').replace(/'/g, "\\'")}', '${r.email || ''}')" title="Gửi thư cảm ơn khách hàng">
                                            <i class="fa-solid fa-heart text-danger me-1"></i>Cảm Ơn
                                        </button>
                                    ` : ''}
                                    ${!isCompleted && !isCancelled ? `
                                        <button class="btn btn-sm btn-outline-danger" onclick="confirmReservationAction(${r.reservation_id}, 'cancel')" title="Hủy đặt bàn">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    ` : ''}
                                    <button class="btn btn-sm btn-outline-danger" onclick="confirmReservationAction(${r.reservation_id}, 'delete', '${(r.guest_name || '').replace(/'/g, "\\'")}')" title="Xóa vĩnh viễn phiếu đặt bàn">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function showMobileResActionBanner(resId, res) {
            const banner = document.getElementById('posResActionBanner');
            if (!banner || !res) return;
            const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            const isErr = Boolean(res.email_attempted && !res.email_ok);
            const cls = isErr ? 'alert-warning border-warning' : 'alert-success border-success';
            const notice = res.email_notice ? res.email_notice : (res.message || 'Đã cập nhật.');
            const wa = res.whatsapp || null;
            const waCta = (wa && wa.valid && wa.url)
                ? `<a href="${esc(wa.url)}" target="_blank" rel="noopener" onclick="mobileLogWhatsAppOpened(${resId})" class="btn btn-success fw-bold w-100 mt-2 d-flex align-items-center justify-content-center" style="min-height: 44px; background:#25D366; border-color:#1EBE5D;"><i class="fa-brands fa-whatsapp me-2 fs-5"></i>Gửi xác nhận qua WhatsApp</a>`
                : (wa && !wa.valid ? `<div class="mt-2 small text-danger fw-semibold">Số điện thoại không hợp lệ cho WhatsApp</div>` : '');
            banner.className = `alert ${cls} border p-2 shadow-sm mb-2`;
            banner.innerHTML = `<div class="d-flex justify-content-between align-items-start gap-2"><div class="small fw-bold">${esc(notice)}</div><button type="button" class="btn-close btn-sm" onclick="this.closest('#posResActionBanner').classList.add('d-none')"></button></div>${waCta}`;
        }

        async function mobileLogWhatsAppOpened(resId) {
            try {
                const res = await apiCall('/reservations/action', 'POST', {
                    reservation_id: resId,
                    action: 'log_whatsapp_opened'
                });
                if (res && res.ok && res.whatsapp_opened_label) {
                    const badge = document.getElementById('pos-wa-badge-' + resId);
                    if (badge) {
                        badge.classList.remove('d-none');
                        const span = badge.querySelector('.wa-opened-text');
                        if (span) span.textContent = res.whatsapp_opened_label;
                    }
                    showToast('💬 ' + res.whatsapp_opened_label);
                }
            } catch (e) {}
        }

        function openAssignTableModal(resId, guestName) {
            document.getElementById('assignReservationId').value = resId;
            document.getElementById('assignCustomerName').innerText = guestName || 'Khách';
            const select = document.getElementById('assignTableSelect');
            select.innerHTML = '<option value="">-- Chọn bàn --</option>' + 
                appState.tables.map(t => `<option value="${t.id}">${t.name} (${t.zone_name}) - ${t.status === 'available' ? 'Trống' : 'Đang dùng'}</option>`).join('');
            new bootstrap.Modal(document.getElementById('assignTableModal')).show();
        }

        async function submitAssignTable() {
            const resId = document.getElementById('assignReservationId').value;
            const tableId = document.getElementById('assignTableSelect').value;
            if (!tableId) {
                alert('Vui lòng chọn một bàn!');
                return;
            }
            const res = await apiCall('/reservations/action', 'POST', {
                reservation_id: resId,
                action: 'assign_table',
                table_id: tableId
            });
            if (res.ok) {
                bootstrap.Modal.getInstance(document.getElementById('assignTableModal')).hide();
                showMobileResActionBanner(resId, res);
                syncDeltaTick();
            } else {
                alert(res.message || 'Lỗi khi xếp bàn');
            }
        }

        async function confirmReservationAction(resId, action, guestName) {
            if (action === 'confirm_deposit' && !confirm(`Xác nhận đã nhận đủ tiền cọc cho khách "${guestName || 'này'}"?`)) return;
            if (action === 'cancel' && !confirm('Bạn có chắc muốn hủy yêu cầu đặt bàn này?')) return;
            if (action === 'delete' && !confirm(`Bạn có chắc muốn XÓA VĨNH VIỄN phiếu đặt bàn của khách "${guestName || 'này'}" không?`)) return;
            const res = await apiCall('/reservations/action', 'POST', {
                reservation_id: resId,
                action: action
            });
            if (res.ok) {
                showToast(action === 'delete' ? '🗑️ ' + res.message : '✅ ' + res.message);
                if (action === 'confirm' || action === 'confirm_deposit' || action === 'send_confirmation_email') {
                    showMobileResActionBanner(resId, res);
                }
                syncDeltaTick();
            } else {
                alert(res.message || 'Thao tác không thành công');
            }
        }

        async function mobileSendThankYou(resId, name, currentEmail) {
            let email = currentEmail;
            if (!email || !email.includes('@')) {
                email = prompt(`Nhập địa chỉ email của khách "${name}" để gửi thư cảm ơn:`, currentEmail || '');
                if (!email) return;
            }
            if (!confirm(`Gửi thư cảm ơn khách "${name}" tới email: ${email}?`)) return;
            showToast('⏳ Đang gửi thư cảm ơn...');
            const res = await apiCall('/reservations/action', 'POST', {
                reservation_id: resId,
                action: 'send_thank_you',
                customer_email: email
            });
            if (res.ok) {
                showToast('💌 ' + res.message);
                syncDeltaTick();
            } else {
                alert(res.message || 'Lỗi gửi thư cảm ơn');
            }
        }

        async function loadReportsData() {
            const res = await apiCall('/reports/daily');
            if (res.ok && res.summary) {
                document.getElementById('repTotalRev').innerText = formatVnd(res.summary.total_revenue);
                document.getElementById('repCashRev').innerText = formatVnd(res.summary.cash_revenue);
                document.getElementById('repQrRev').innerText = formatVnd(res.summary.vietqr_revenue);
                document.getElementById('repCardRev').innerText = formatVnd(res.summary.card_revenue);

                document.getElementById('repTopItemsList').innerHTML = (res.top_items || []).map(it => `
                    <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <span class="fw-bold">${it.name}</span>
                        <span class="badge bg-success rounded-pill">${it.total_qty} phần</span>
                    </div>
                `).join('');
            }
        }

        async function loadStaffData() {
            const res = await apiCall('/staff/list');
            if (res.ok && res.staffs) {
                document.getElementById('staffCardsContainer').innerHTML = res.staffs.map(s => `
                    <div class="col-12 col-md-6">
                        <div class="card p-2 d-flex flex-row justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-bold mb-0">${s.name}</h6>
                                <small class="text-muted">${s.role_label} • PIN: ${s.pin_code || '---'}</small>
                            </div>
                            <span class="badge ${s.status === 1 ? 'bg-success' : 'bg-danger'}">${s.status === 1 ? 'Hoạt động' : 'Đã khóa'}</span>
                        </div>
                    </div>
                `).join('');
            }
        }

        // PIN Login Pad
        function openPinLoginModal() {
            currentPin = '';
            updatePinDots();
            new bootstrap.Modal(document.getElementById('pinModal')).show();
        }

        function tapPin(digit) {
            if (currentPin.length < 4) {
                currentPin += digit;
                updatePinDots();
                if (currentPin.length === 4) {
                    submitPinLogin();
                }
            }
        }

        function clearPin() {
            currentPin = '';
            updatePinDots();
        }

        function backspacePin() {
            if (currentPin.length > 0) {
                currentPin = currentPin.substring(0, currentPin.length - 1);
                updatePinDots();
            }
        }

        function updatePinDots() {
            for (let i = 0; i < 4; i++) {
                document.getElementById('dot' + i)?.classList.toggle('filled', i < currentPin.length);
            }
        }

        async function submitPinLogin() {
            if (!currentPin) return;
            const res = await apiCall('/auth/login', 'POST', { mode: 'pin', pin_code: currentPin });
            if (res.ok && res.token) {
                localStorage.setItem('bamboo_pos_token', res.token);
                appState.token = res.token;
                appState.staff = res.staff;
                hideLoginGate();
                updateStaffUI();
                applyRolePermissionsToUI();
                const pinModalEl = document.getElementById('pinModal');
                const modalInst = bootstrap.Modal.getInstance(pinModalEl);
                if (modalInst) modalInst.hide();
                await loadBootstrapData();
                renderCatChips();
                renderTablesGrid();
                syncDeltaTick();
            } else {
                alert(res.message || 'Mã PIN không đúng');
                clearPin();
            }
        }

        function logout() {
            dismissUrgentAlert();
            localStorage.removeItem('bamboo_pos_token');
            appState.token = '';
            appState.staff = null;
            appState.tables = [];
            appState.activeOrders = [];
            appState.reservations = [];
            showLoginGate();
        }

        // Chờ LAN Relay xác nhận đã in thật ra giấy (trạng thái job = printed)
        async function waitForRelayPrint(jobIds, timeoutMs = 12000) {
            const started = Date.now();
            let last = null;
            while (Date.now() - started < timeoutMs) {
                await new Promise(r => setTimeout(r, 1000));
                try {
                    last = await apiCall('/print-jobs/status?ids=' + jobIds.join(','));
                    if (last && last.all_printed) return { ok: true, res: last };
                } catch (e) { /* mạng chập chờn: thử lại */ }
            }
            return { ok: false, res: last };
        }

        function extractJobIdFromUrl(url) {
            const m = String(url || '').match(/\/pos\/print\/job\/(\d+)/);
            return m ? Number(m[1]) : null;
        }

        // NGUYÊN TẮC: Điện thoại KHÔNG tự mở trang in của trình duyệt (gây bật hộp thoại "Chọn máy in" trên Android
        // và "cướp" lệnh in của LAN Relay). Lệnh in đã nằm trong hàng đợi máy chủ -> Relay đẩy thẳng tới máy in LAN.
        // Điện thoại chỉ theo dõi xác nhận; chỉ khi máy in không phản hồi mới hiện phương án in dự phòng.
        async function executeMobilePrint(rawUrl, rawbtUrl, escposBase64, title = 'Phiếu In', multipleJobs = [], jobIds = null) {
            let printUrl = rawUrl || '';
            if (printUrl && !printUrl.includes('autoprint=')) {
                printUrl += (printUrl.includes('?') ? '&' : '?') + 'autoprint=1';
            }

            let ids = Array.isArray(jobIds) ? jobIds.filter(Boolean) : [];
            if (ids.length === 0 && Array.isArray(multipleJobs) && multipleJobs.length > 0) ids = multipleJobs.map(j => Number(j.id)).filter(Boolean);
            if (ids.length === 0) {
                const fromUrl = extractJobIdFromUrl(rawUrl);
                if (fromUrl) ids = [fromUrl];
            }

            // Case 1: Máy POS Sunmi có máy in tích hợp -> in nội bộ và xác nhận để Relay không in trùng
            if (window.sunmi && typeof window.sunmi.printEscPos === 'function' && escposBase64) {
                try {
                    window.sunmi.printEscPos(escposBase64);
                    if (ids.length) apiCall('/print-jobs/ack', 'POST', { job_ids: ids, device_id: 'Sunmi-Handheld' });
                    showToast(`🖨️ Đã in ${title} qua máy in Sunmi!`);
                    return;
                } catch (e) {
                    console.error('Sunmi native print error:', e);
                }
            }

            // Case 2: Có mã lệnh in trong hàng đợi -> chờ LAN Relay in thật & xác nhận
            if (ids.length > 0) {
                showToast(`⏳ Đã gửi ${title} tới máy in — đang chờ máy in xác nhận...`);
                const result = await waitForRelayPrint(ids);
                if (result.ok) {
                    showToast(`✅ Máy in đã in xong ${title} (${ids.length} phiếu)!`);
                    if (navigator.vibrate) navigator.vibrate(120);
                    return;
                }
                showPrintFallbackModal(title, printUrl, rawbtUrl, multipleJobs, token,
                    '⚠️ Máy in LAN chưa xác nhận sau 12 giây (máy tính chạy dịch vụ in đang tắt hoặc máy in mất kết nối). Lệnh in VẪN được giữ trong hàng đợi và sẽ tự in khi máy in kết nối lại. Nếu cần gấp, in dự phòng bên dưới:');
                return;
            }

            // Case 3: Không có lệnh in trong hàng đợi -> cho người dùng chủ động chọn cách in
            showPrintFallbackModal(title, printUrl, rawbtUrl, multipleJobs, token, 'Bấm nút bên dưới để in:');
        }

        function showPrintFallbackModal(title, printUrl, rawbtUrl, multipleJobs, token, descText) {
            const modalEl = document.getElementById('mobilePrintModal');
            if (!modalEl) return;
            document.getElementById('mobilePrintModalTitle').innerText = title;
            document.getElementById('mobilePrintModalSub').innerText = title;
            const descEl = document.getElementById('mobilePrintModalDesc');
            if (descEl) descEl.innerText = descText || '';
            const listEl = document.getElementById('modalPrintTicketsList');

            if (multipleJobs && multipleJobs.length > 1) {
                listEl.innerHTML = multipleJobs.map((j) => {
                    let jUrl = j.print_url || `/pos/print/job/${j.id}?paper=${j.paper_width || '80mm'}`;
                    if (!jUrl.includes('autoprint=')) jUrl += (jUrl.includes('?') ? '&' : '?') + 'autoprint=1';
                    const isBar = j.station === 'bar';
                    const icon = isBar ? '🍹' : '🍳';
                    const stName = isBar ? 'QUẦY BAR' : 'BẾP NÓNG';
                    return `
                        ${j.rawbt_url ? `<a href="${j.rawbt_url}" class="btn ${isBar ? 'btn-info text-dark' : 'btn-danger text-white'} fw-bold py-3 shadow-sm d-flex align-items-center justify-content-between px-3" style="font-size: 14px;">
                            <span>${icon} IN ${stName} QUA RAWBT (#${j.id})</span><i class="fa-solid fa-mobile-screen-button"></i>
                        </a>` : ''}
                        <a href="${jUrl}" target="_blank" class="btn btn-outline-secondary fw-semibold py-2 d-flex align-items-center justify-content-between px-3" style="font-size: 13px;">
                            <span>${icon} In ${stName} bằng trình duyệt (#${j.id})</span><i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    `;
                }).join('');
            } else {
                const paper = appState.printPrefs?.paperWidth || '80mm';
                listEl.innerHTML = `
                    ${rawbtUrl ? `
                    <a id="btnModalRawBt" href="${rawbtUrl}" class="btn btn-success fw-bold py-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        <span>In Qua App RawBT (Android / Sunmi)</span>
                    </a>` : ''}
                    ${printUrl ? `
                    <a id="btnModalWebPrint" href="${printUrl}" target="_blank" class="btn btn-outline-secondary fw-semibold py-2 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-print"></i>
                        <span id="btnModalWebPrintText">In bằng trình duyệt (khổ ${paper.toUpperCase()})</span>
                    </a>` : ''}
                `;
            }

            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }

        async function reprintCurrentTable() {
            if (!appState.activeTable?.session?.id) {
                alert('Bàn chưa có lượt gọi món nào để in lại');
                return;
            }
            const lang = localStorage.getItem('bamboo_receipt_lang') || 'vi';
            showToast('⏳ Đang chuẩn bị in lại hóa đơn...');
            const res = await apiCall('/print-jobs/reprint', 'POST', {
                type: 'receipt',
                session_id: appState.activeTable.session.id,
                paper_width: appState.printPrefs.paperWidth,
                lang: lang
            });
            if (res && res.ok && res.job) {
                executeMobilePrint(res.job.print_url, res.job.rawbt_url, res.job.escpos_base64, `Hóa đơn ${appState.activeTable.name}`, [], res.job.id ? [Number(res.job.id)] : null);
            } else {
                alert(res?.message || 'Đã gửi lệnh in');
            }
        }

        function toggleDarkMode() {
            const current = document.documentElement.getAttribute('data-bs-theme');
            document.documentElement.setAttribute('data-bs-theme', current === 'dark' ? 'light' : 'dark');
        }

        function loadLocalPrintPrefs() {
            const saved = localStorage.getItem('bamboo_print_prefs');
            if (saved) {
                appState.printPrefs = Object.assign(appState.printPrefs, JSON.parse(saved));
            }
            document.getElementById('setUseSunmi').checked = appState.printPrefs.useSunmi;
            document.getElementById('setUseLan').checked = appState.printPrefs.useLan;
            document.getElementById('setAutoKitchen').checked = appState.printPrefs.autoKitchen;
            document.getElementById('setAutoBar').checked = appState.printPrefs.autoBar;
            document.getElementById('setAutoReceipt').checked = appState.printPrefs.autoReceipt;
            document.getElementById('setPaperWidth').value = appState.printPrefs.paperWidth;
        }

        function saveLocalPrintPrefs() {
            appState.printPrefs.useSunmi = document.getElementById('setUseSunmi').checked;
            appState.printPrefs.useLan = document.getElementById('setUseLan').checked;
            appState.printPrefs.autoKitchen = document.getElementById('setAutoKitchen').checked;
            appState.printPrefs.autoBar = document.getElementById('setAutoBar').checked;
            appState.printPrefs.autoReceipt = document.getElementById('setAutoReceipt').checked;
            appState.printPrefs.paperWidth = document.getElementById('setPaperWidth').value;
            localStorage.setItem('bamboo_print_prefs', JSON.stringify(appState.printPrefs));
        }

        async function saveVietQrConfig() {
            const bId = document.getElementById('cfgBankId').value.trim();
            const bAcc = document.getElementById('cfgBankAcc').value.replace(/[^a-zA-Z0-9]/g, '');
            const bHolder = document.getElementById('cfgBankHolder').value.trim().toUpperCase();

            const res = await apiCall('/settings/save', 'POST', {
                settings: {
                    bank_short_name: bId,
                    bank_account: bAcc,
                    bank_holder: bHolder
                }
            });
            if (res && res.ok) {
                appState.vietqr = {
                    bank_short_name: bId,
                    bank_account: bAcc,
                    bank_holder: bHolder
                };
            }
            alert(res.message || 'Đã lưu');
        }

        // Specialized Printer Management Functions (Requirement 2 & 3)
        async function loadPrintersList() {
            try {
                const res = await apiCall('/printers/list');
                if (res.ok && res.printers) {
                    appState.printers = res.printers;
                    renderPrintersCards();
                    populateTargetPrinterSelect();
                }
            } catch (e) {
                console.warn('loadPrintersList error:', e);
            }
        }

        function renderPrintersCards() {
            const container = document.getElementById('printersListCards');
            if (!container) return;
            if (!appState.printers || appState.printers.length === 0) {
                container.innerHTML = '<div class="col-12 text-muted small py-2">Chưa có máy in nào được cấu hình. Nhấn "+ Thêm Máy In" để tạo mới.</div>';
                return;
            }
            container.innerHTML = appState.printers.map(p => {
                const isEnabled = !!p.is_enabled;
                const stationBadge = p.station === 'kitchen' ? 'bg-danger text-white' : (p.station === 'bar' ? 'bg-info text-dark' : (p.station === 'cashier' ? 'bg-warning text-dark' : 'bg-secondary text-white'));
                const stationText = p.station === 'kitchen' ? 'Bếp Nóng' : (p.station === 'bar' ? 'Quầy Bar' : (p.station === 'cashier' ? 'Thu Ngân' : (p.station === 'bbq' ? 'Bếp BBQ' : p.station.toUpperCase())));
                const connText = p.connection_type === 'lan' ? `LAN (${p.ip_address || '---'}:${p.port || 9100})` : (p.connection_type === 'sunmi' ? 'Sunmi Tích Hợp' : p.connection_type);

                return `
                    <div class="col-12 col-md-6">
                        <div class="p-3 border rounded-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <h6 class="fw-bold text-dark mb-0">${p.name}</h6>
                                    <span class="badge ${stationBadge}">${stationText}</span>
                                </div>
                                <div class="small text-muted mb-2">
                                    <div><i class="fa-solid fa-network-wired me-1"></i>${connText} • Khổ: <strong>${p.paper_width || '80mm'}</strong> (${p.copies || 1} liên)</div>
                                    ${p.location_note ? `<div class="text-truncate mt-1"><i class="fa-solid fa-location-dot me-1"></i>${p.location_note}</div>` : ''}
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="badge ${isEnabled ? 'bg-success' : 'bg-secondary'}">${isEnabled ? 'Đang hoạt động' : 'Tạm ngưng'}</span>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="testPrinterConfig(${p.id})"><i class="fa-solid fa-receipt me-1"></i>In thử</button>
                                    <button class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="openEditPrinterModal(${p.id})"><i class="fa-solid fa-pen-to-square"></i></button>
                                    <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="deletePrinterConfig(${p.id})"><i class="fa-solid fa-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function openNewPrinterModal() {
            document.getElementById('editPrinterId').value = 0;
            document.getElementById('printerConfigModalTitle').innerHTML = '<i class="fa-solid fa-plus me-2"></i>Thêm Máy In Khu Vực Mới';
            document.getElementById('printerNameInput').value = '';
            document.getElementById('printerStationSelect').value = 'kitchen';
            document.getElementById('printerConnSelect').value = 'lan';
            document.getElementById('printerIpInput').value = '192.168.1.';
            document.getElementById('printerPortInput').value = '9100';
            document.getElementById('printerPaperSelect').value = '80mm';
            document.getElementById('printerCopiesSelect').value = '1';
            document.getElementById('printerLocationInput').value = '';
            document.getElementById('printerAutoPrintCheck').checked = true;
            document.getElementById('printerEnabledCheck').checked = true;
            togglePrinterConnFields('lan');
            new bootstrap.Modal(document.getElementById('printerConfigModal')).show();
        }

        function openEditPrinterModal(id) {
            const p = appState.printers.find(item => Number(item.id) === Number(id));
            if (!p) return;
            document.getElementById('editPrinterId').value = p.id;
            document.getElementById('printerConfigModalTitle').innerHTML = '<i class="fa-solid fa-pen me-2"></i>Chỉnh Sửa: ' + p.name;
            document.getElementById('printerNameInput').value = p.name || '';
            document.getElementById('printerStationSelect').value = p.station || 'kitchen';
            document.getElementById('printerConnSelect').value = p.connection_type || 'lan';
            document.getElementById('printerIpInput').value = p.ip_address || '';
            document.getElementById('printerPortInput').value = p.port || 9100;
            document.getElementById('printerPaperSelect').value = p.paper_width || '80mm';
            document.getElementById('printerCopiesSelect').value = p.copies || 1;
            document.getElementById('printerLocationInput').value = p.location_note || '';
            document.getElementById('printerAutoPrintCheck').checked = !!p.auto_print;
            document.getElementById('printerEnabledCheck').checked = !!p.is_enabled;
            togglePrinterConnFields(p.connection_type || 'lan');
            new bootstrap.Modal(document.getElementById('printerConfigModal')).show();
        }

        function togglePrinterConnFields(connType) {
            const lanEl = document.getElementById('printerLanFields');
            if (lanEl) lanEl.classList.toggle('d-none', connType !== 'lan');
        }

        async function savePrinterConfig() {
            const id = Number(document.getElementById('editPrinterId').value || 0);
            const name = document.getElementById('printerNameInput').value.trim();
            if (!name) {
                alert('Vui lòng nhập tên máy in!');
                return;
            }
            const payload = {
                printer_id: id,
                name: name,
                station: document.getElementById('printerStationSelect').value,
                connection_type: document.getElementById('printerConnSelect').value,
                ip_address: document.getElementById('printerIpInput').value.trim(),
                port: Number(document.getElementById('printerPortInput').value || 9100),
                paper_width: document.getElementById('printerPaperSelect').value,
                copies: Number(document.getElementById('printerCopiesSelect').value || 1),
                location_note: document.getElementById('printerLocationInput').value.trim(),
                auto_print: document.getElementById('printerAutoPrintCheck').checked,
                is_enabled: document.getElementById('printerEnabledCheck').checked
            };
            const res = await apiCall('/printers/save', 'POST', payload);
            if (res.ok) {
                bootstrap.Modal.getInstance(document.getElementById('printerConfigModal')).hide();
                showToast('✅ ' + res.message);
                if (res.printers) {
                    appState.printers = res.printers;
                    renderPrintersCards();
                    populateTargetPrinterSelect();
                } else {
                    loadPrintersList();
                }
            } else {
                alert(res.message || 'Lỗi khi lưu máy in');
            }
        }

        async function deletePrinterConfig(id) {
            if (!confirm('Bạn có chắc chắn muốn xóa máy in này?')) return;
            const res = await apiCall('/printers/delete', 'POST', { printer_id: id });
            if (res.ok) {
                showToast('🗑️ ' + res.message);
                if (res.printers) {
                    appState.printers = res.printers;
                    renderPrintersCards();
                    populateTargetPrinterSelect();
                } else {
                    loadPrintersList();
                }
            } else {
                alert(res.message || 'Lỗi khi xóa máy in');
            }
        }

        function testPrintTicket() {
            const pId = appState.printers?.[0]?.id || 2;
            testPrinterConfig(pId);
        }

        async function testPrinterConfig(id) {
            showToast('⏳ Đang gửi lệnh in thử...');
            const res = await apiCall('/printers/test', 'POST', { printer_id: id });
            if (res.ok) {
                if (res.print_url) {
                    executeMobilePrint(res.print_url, res.rawbt_url, res.escpos_base64, 'Phiếu Test Máy In');
                } else {
                    showToast('✅ ' + (res.message || 'Đã gửi lệnh in thử thành công!'));
                }
                syncDeltaTick();
            } else {
                alert(res.message || 'Lỗi gửi lệnh in thử');
            }
        }

        // =====================================================================
        // PHƯƠNG ÁN 1, 3, 6 ON MOBILE POS: VIETQR WEBHOOK, AI UPSELL, VOICE AI
        // =====================================================================
        function renderMobileAiUpsellChips() {
            const chipsBox = document.getElementById('mobileAiUpsellChips');
            const titleEl = document.getElementById('mobileAiUpsellTitle');
            if (!chipsBox) return;

            const sessItems = appState.activeTable?.session?.items || [];
            const cartItems = appState.cart || [];
            const chosenIds = new Set([...sessItems.map(x => Number(x.menu_id)), ...cartItems.map(x => Number(x.menu_id))]);
            const available = (appState.menus || []).filter(m => !m.is_sold_out && !['none', 'service', 'no_print'].includes(m.printer_station) && !chosenIds.has(Number(m.menu_id)));

            const hasDrink = [...sessItems, ...cartItems].some(x => {
                const catItem = (appState.menus || []).find(m => Number(m.menu_id) === Number(x.menu_id));
                return (x.printer_station === 'bar' || catItem?.printer_station === 'bar');
            });

            let picks = [];
            if (chosenIds.size > 0 && !hasDrink) {
                const drinks = available.filter(m => m.printer_station === 'bar');
                const foods = available.filter(m => m.printer_station !== 'bar' && m.printer_station !== 'none');
                picks = [...drinks.slice(0, 3), ...foods.slice(0, 1)];
                if (titleEl) titleEl.innerText = '🍹 Bàn chưa có nước! Có thể bạn quan tâm:';
            } else {
                const drinks = available.filter(m => m.printer_station === 'bar');
                const foods = available.filter(m => m.printer_station !== 'bar' && m.printer_station !== 'none');
                picks = [...drinks.slice(0, 2), ...foods.slice(0, 2)];
                if (titleEl) titleEl.innerText = 'Có thể bạn quan tâm:';
            }

            chipsBox.innerHTML = picks.slice(0, 4).map(p => `
                <button type="button" class="btn btn-xs bg-white border border-warning text-dark fw-semibold text-nowrap py-1 px-2 d-flex align-items-center gap-1"
                    style="font-size: 11px; border-radius: 8px;"
                    onclick="addToCart(${p.menu_id})">
                    <span class="badge bg-warning text-dark p-1">+</span>
                    <span>${p.name_vi || p.name_en}</span>
                    <span class="text-danger fw-bold">(${formatVnd(p.price)})</span>
                </button>
            `).join('');
        }

        async function simulateMobileBankWebhook() {
            const tbl = appState.activeTable;
            if (!tbl || !tbl.session) {
                alert('Bàn chưa có hóa đơn mở để giả lập thanh toán chuyển khoản!');
                return;
            }
            const btn = document.getElementById('btnMobSimulateWebhook');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang nhận Webhook VietQR...';
            }

            try {
                const lang = document.getElementById('mobiReceiptLang')?.value || 'vi';
                const pWidth = appState.printPrefs?.paperWidth || '80mm';
                const res = await fetch('/bamboo/api/webhook/bank-transfer', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Bamboo-Token': appState.token || ''
                    },
                    body: JSON.stringify({
                        table_id: tbl.id,
                        session_id: tbl.session.id,
                        content: `BAMBOO ${(tbl.table_code || 'BAN').toUpperCase().replace('-', ' ')}`,
                        amount: tbl.session.total_amount,
                        paper_width: pWidth,
                        lang: lang
                    })
                });
                const data = await res.json();
                if (data.ok) {
                    bootstrap.Modal.getInstance(document.getElementById('checkoutModal'))?.hide();
                    bootstrap.Modal.getInstance(document.getElementById('orderModal'))?.hide();
                    playUrgentChime('call');
                    if (data.tts_text) {
                        setTimeout(() => playVietnameseVoice(data.tts_text), 300);
                    }
                    showToast(data.message || '💸 Đã nhận chuyển khoản VietQR thành công!', 5000);
                    syncDeltaTick(true);
                } else {
                    alert(data.message || 'Lỗi xử lý Webhook VietQR');
                }
            } catch (e) {
                alert('Lỗi kết nối Webhook: ' + e.message);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            }
        }

        // PHƯƠNG ÁN 6: Voice-to-Order AI on Mobile POS
        let mobVoiceParsedItems = [];
        let mobSpeechRecognizer = null;
        let isMobVoiceListening = false;

        function openMobileVoiceOrderModal() {
            const tblName = appState.activeTable ? appState.activeTable.name : 'Bàn 01';
            const titleEl = document.getElementById('mobVoiceModalTableName');
            if (titleEl) titleEl.innerText = tblName;
            mobVoiceParsedItems = [];
            const inp = document.getElementById('mobVoiceTranscriptInput');
            if (inp) inp.value = '';
            renderMobVoiceParsedPreview();
            new bootstrap.Modal(document.getElementById('mobileVoiceOrderModal')).show();
        }

        function toggleMobSpeechRecognition() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const statusEl = document.getElementById('mobVoiceMicStatus');
            const btnMic = document.getElementById('btnMobToggleMic');

            if (!SpeechRecognition) {
                if (statusEl) statusEl.innerText = 'Thiết bị không bật Micro — Hãy chọn nhanh mẫu câu bên dưới hoặc nhập trực tiếp!';
                return;
            }
            if (isMobVoiceListening && mobSpeechRecognizer) {
                mobSpeechRecognizer.stop();
                return;
            }

            mobSpeechRecognizer = new SpeechRecognition();
            mobSpeechRecognizer.lang = 'vi-VN';
            mobSpeechRecognizer.continuous = false;
            mobSpeechRecognizer.interimResults = true;

            mobSpeechRecognizer.onstart = () => {
                isMobVoiceListening = true;
                if (btnMic) btnMic.classList.replace('btn-danger', 'btn-warning');
                if (statusEl) statusEl.innerText = '🎙️ Đang lắng nghe... Hãy đọc tên món & số lượng!';
            };
            mobSpeechRecognizer.onresult = (event) => {
                let transcript = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    transcript += event.results[i][0].transcript;
                }
                const inp = document.getElementById('mobVoiceTranscriptInput');
                if (inp) inp.value = transcript;
            };
            mobSpeechRecognizer.onend = () => {
                isMobVoiceListening = false;
                if (btnMic) btnMic.classList.replace('btn-warning', 'btn-danger');
                const inp = document.getElementById('mobVoiceTranscriptInput');
                if (inp && inp.value.trim() !== '') {
                    parseMobVoiceTranscript(inp.value.trim());
                }
            };
            mobSpeechRecognizer.onerror = () => {
                isMobVoiceListening = false;
                if (btnMic) btnMic.classList.replace('btn-warning', 'btn-danger');
                if (statusEl) statusEl.innerText = 'Không nhận được Micro. Hãy chọn mẫu câu thử nghiệm bên dưới!';
            };
            mobSpeechRecognizer.start();
        }

        function useMobVoiceSample(text) {
            const inp = document.getElementById('mobVoiceTranscriptInput');
            if (inp) inp.value = text;
            parseMobVoiceTranscript(text);
        }

        async function parseMobVoiceTranscript(text = null) {
            const inp = document.getElementById('mobVoiceTranscriptInput');
            const transcript = (text !== null ? text : (inp ? inp.value : '')).trim();
            if (!transcript) return;

            const statusEl = document.getElementById('mobVoiceMicStatus');
            if (statusEl) statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-primary me-1"></i> AI đang phân tích món ăn & ghi chú...';

            try {
                const res = await fetch('/bamboo/api/pos/voice-parse', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ transcript: transcript })
                });
                const data = await res.json();
                if (data.ok) {
                    mobVoiceParsedItems = data.items || [];
                    if (statusEl) statusEl.innerHTML = `<span class="text-success fw-bold">✅ ${data.message}</span>`;
                    renderMobVoiceParsedPreview();
                } else {
                    if (statusEl) statusEl.innerText = data.message || 'Chưa nhận diện được món.';
                }
            } catch (e) {
                if (statusEl) statusEl.innerText = 'Lỗi kết nối AI: ' + e.message;
            }
        }

        function renderMobVoiceParsedPreview() {
            const box = document.getElementById('mobVoiceParsedList');
            const totalEl = document.getElementById('mobVoiceParsedTotal');
            const btnAdd = document.getElementById('btnMobVoiceConfirmAdd');
            if (!box) return;

            if (!mobVoiceParsedItems || mobVoiceParsedItems.length === 0) {
                box.innerHTML = '<div class="text-center text-muted small py-3">Chưa có món nào. Hãy nhấn vào một <strong>Mẫu câu giọng nói</strong> ở trên!</div>';
                if (totalEl) totalEl.innerText = '0 ₫';
                if (btnAdd) btnAdd.disabled = true;
                return;
            }

            let sum = 0;
            box.innerHTML = mobVoiceParsedItems.map((it, idx) => {
                const sub = (it.price || 0) * (it.qty || 1);
                sum += sub;
                return `
                    <div class="d-flex justify-content-between align-items-center bg-white border rounded-3 p-2 mb-1">
                        <div>
                            <div class="fw-bold small text-dark"><span class="badge bg-primary me-1">${String(it.qty).padStart(2, '0')}x</span> ${it.name_vi}</div>
                            ${it.note ? `<div class="text-danger fw-semibold" style="font-size: 11px;">* Ghi chú: ${it.note}</div>` : ''}
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold text-success small">${formatVnd(sub)}</span>
                            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="mobVoiceParsedItems.splice(${idx}, 1); renderMobVoiceParsedPreview();">✕</button>
                        </div>
                    </div>
                `;
            }).join('');

            if (totalEl) totalEl.innerText = formatVnd(sum);
            if (btnAdd) btnAdd.disabled = false;
        }

        function confirmMobVoiceAddToCart() {
            if (!mobVoiceParsedItems || mobVoiceParsedItems.length === 0) return;
            mobVoiceParsedItems.forEach(it => {
                const ex = appState.cart.find(c => Number(c.menu_id) === Number(it.menu_id));
                if (ex) {
                    ex.qty += Number(it.qty || 1);
                    if (it.note) ex.note = ex.note ? (ex.note + ', ' + it.note) : it.note;
                } else {
                    appState.cart.push({
                        menu_id: Number(it.menu_id),
                        name: it.name_vi,
                        price: Number(it.price),
                        qty: Number(it.qty || 1),
                        note: it.note || ''
                    });
                }
            });
            renderCartUI();
            bootstrap.Modal.getInstance(document.getElementById('mobileVoiceOrderModal'))?.hide();
            showToast(`🎙️ Đã thêm ${mobVoiceParsedItems.length} món từ Giọng Nói AI vào đơn!`);
        }
    </script>

    <!-- PHƯƠNG ÁN 6: VOICE-TO-ORDER AI MODAL ON MOBILE POS -->
    <div class="modal fade" id="mobileVoiceOrderModal" tabindex="-1" style="z-index: 1098;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header text-white py-2" style="background: linear-gradient(135deg, #10281A 0%, #1B432C 100%);">
                    <div>
                        <h6 class="modal-title fw-bold text-warning mb-0">
                            <i class="fa-solid fa-microphone-lines me-1"></i>🎙️ Gọi Món Giọng Nói AI — <span id="mobVoiceModalTableName">Bàn</span>
                        </h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="d-flex gap-2 mb-2">
                        <button type="button" id="btnMobToggleMic" class="btn btn-danger fw-bold px-3 py-2 rounded-3 d-flex flex-column align-items-center justify-content-center" onclick="toggleMobSpeechRecognition()">
                            <i class="fa-solid fa-microphone fa-lg mb-1"></i>
                            <span style="font-size: 11px;">NÓI NGAY</span>
                        </button>
                        <div class="flex-grow-1">
                            <div class="input-group input-group-sm mb-1">
                                <input type="text" id="mobVoiceTranscriptInput" class="form-control fw-semibold" placeholder="Nói hoặc nhập câu gọi món...">
                                <button type="button" class="btn btn-primary fw-bold" onclick="parseMobVoiceTranscript()">AI Tách Món</button>
                            </div>
                            <div id="mobVoiceMicStatus" class="text-muted" style="font-size: 11px;">
                                💡 Bấm nút NÓI NGAY hoặc chọn mẫu câu thử nhanh bên dưới:
                            </div>
                        </div>
                    </div>

                    <div class="p-2 rounded-3 bg-light border mb-2">
                        <div class="fw-bold text-secondary mb-1" style="font-size: 11px;">⚡ Mẫu câu giọng nói thử nhanh (1 chạm):</div>
                        <div class="d-flex flex-column gap-1">
                            <button type="button" class="btn btn-xs btn-outline-dark text-start py-1 px-2" style="font-size: 11px;"
                                onclick="useMobVoiceSample('Một cá hồng nướng củi ít cay, hai dừa tươi Phú Quốc, một nem rán Hà Nội')">
                                🎙️ "Một cá hồng nướng củi ít cay, hai dừa tươi, một nem rán Hà Nội"
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-dark text-start py-1 px-2" style="font-size: 11px;"
                                onclick="useMobVoiceSample('Hai tôm biển nướng củi, một mực xào, bốn bia Saigon ướp lạnh')">
                                🎙️ "Hai tôm biển nướng củi, một mực xào, bốn bia Saigon ướp lạnh"
                            </button>
                        </div>
                    </div>

                    <div id="mobVoiceParsedList" class="border rounded-3 p-2 bg-light mb-2" style="max-height: 200px; overflow-y: auto;"></div>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Tổng cộng món AI nhận diện:</span>
                        <strong class="fs-6 text-danger" id="mobVoiceParsedTotal">0 ₫</strong>
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" id="btnMobVoiceConfirmAdd" class="btn btn-sm btn-success fw-bold px-3" onclick="confirmMobVoiceAddToCart()" disabled>
                        <i class="fa-solid fa-cart-plus me-1"></i> THÊM VÀO ĐƠN BÀN
                    </button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
