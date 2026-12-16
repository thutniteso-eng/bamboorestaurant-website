@extends('bamboo.admin.layouts.master')

@section('content')
@php
    $payload = $bookingPayload ?? [];
    $initView = in_array(($initialView ?? 'list'), ['list', 'new', 'history', 'settings'], true) ? $initialView : 'list';
    $initCode = (string) ($initialCode ?? '');
@endphp

<style>
    .ab-shell {
        font-family: 'Be Vietnam Pro', system-ui, sans-serif;
        background: #F7F4EE;
        color: #1C2B2F;
        margin: -1rem -1.15rem 0 -1.15rem;
        min-height: 100vh;
        padding-bottom: 92px;
        max-width: 100vw;
        overflow-x: hidden;
    }
    @media (min-width: 992px) {
        .ab-shell {
            margin: -1rem -1.15rem 0 -1.15rem;
            padding: 16px 22px 40px;
        }
    }
    .ab-container {
        max-width: 1320px;
        margin: 0 auto;
    }
    .ab-header {
        padding: 12px 16px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    @media (min-width: 992px) {
        .ab-header {
            padding: 4px 0 14px;
        }
    }
    .ab-btn-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        border: 1px solid #DCD6CB;
        background: #FFFFFF;
        color: #1C2B2F;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: none;
        cursor: pointer;
    }
    .ab-btn-new {
        min-height: 44px;
        padding: 0 14px;
        border-radius: 12px;
        border: none;
        background: #0E7C86;
        color: #FFFFFF;
        font-size: 14px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex: none;
        cursor: pointer;
        white-space: nowrap;
    }
    .ab-btn-new:hover { background: #095A61; color: #FFFFFF; }

    /* Two-column layout on desktop (>=992px), single column on mobile */
    .ab-split {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
        align-items: start;
    }
    @media (min-width: 992px) {
        .ab-split {
            grid-template-columns: minmax(0, 1.12fr) 440px;
            gap: 20px;
        }
    }
    .ab-detail-desktop-wrap {
        display: none;
    }
    @media (min-width: 992px) {
        .ab-detail-desktop-wrap {
            display: block;
            position: sticky;
            top: 74px;
            background: #F7F4EE;
            border: 1px solid #DCD6CB;
            border-radius: 20px;
            padding: 16px;
            max-height: calc(100vh - 96px);
            overflow-y: auto;
        }
    }

    /* Day strip */
    .ab-day-strip {
        padding: 4px 16px 12px;
        display: flex;
        gap: 8px;
        overflow-x: auto;
        scrollbar-width: none;
    }
    .ab-day-strip::-webkit-scrollbar { display: none; }
    @media (min-width: 992px) { .ab-day-strip { padding: 4px 0 12px; } }
    .ab-day-pill {
        flex: none;
        min-width: 68px;
        height: 64px;
        padding: 0 8px;
        border-radius: 14px;
        background: #FFFFFF;
        border: 1px solid #DCD6CB;
        color: #1C2B2F;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        cursor: pointer;
    }
    .ab-day-pill .ab-dp-lbl { font-size: 12px; color: #5B6B70; white-space: nowrap; }
    .ab-day-pill .ab-dp-cnt { font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .ab-day-pill.is-festive { background: #FFF4E0; border-color: #F3D29B; }
    .ab-day-pill.is-festive .ab-dp-lbl { color: #8A4B00; }
    .ab-day-pill.is-festive .ab-dp-cnt { color: #6B3A00; }
    .ab-day-pill.active { background: #1C2B2F; border-color: #1C2B2F; color: #FFFFFF; }
    .ab-day-pill.active .ab-dp-lbl { color: rgba(255,255,255,0.85); }
    .ab-day-pill.active .ab-dp-cnt { color: #FFFFFF; }
    .ab-day-picker-pill {
        flex: none;
        min-width: 64px;
        height: 64px;
        border-radius: 14px;
        background: #FFFFFF;
        border: 1px dashed #C9C2B5;
        font-size: 12px;
        color: #5B6B70;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    .ab-day-picker-pill input[type="date"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        width: 100%;
        height: 100%;
    }

    /* Summary card */
    .ab-summary {
        margin: 0 16px 12px;
        background: #FFFFFF;
        border: 1px solid #DCD6CB;
        border-radius: 16px;
        padding: 14px;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    @media (min-width: 992px) { .ab-summary { margin: 0 0 12px; } }
    .ab-sum-num { font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.2; }
    .ab-sum-lbl { font-size: 12px; color: #5B6B70; }

    /* Search & filter pills */
    .ab-search-wrap { padding: 0 16px 10px; }
    @media (min-width: 992px) { .ab-search-wrap { padding: 0 0 10px; } }
    .ab-search-box {
        height: 44px;
        border-radius: 12px;
        border: 1px solid #DCD6CB;
        background: #FFFFFF;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0 12px;
    }
    .ab-search-box input {
        border: none;
        outline: none;
        width: 100%;
        font-size: 14px;
        background: transparent;
        color: #1C2B2F;
    }
    .ab-filter-strip {
        padding: 0 16px 12px;
        display: flex;
        gap: 8px;
        overflow-x: auto;
        scrollbar-width: none;
    }
    .ab-filter-strip::-webkit-scrollbar { display: none; }
    @media (min-width: 992px) { .ab-filter-strip { padding: 0 0 12px; } }
    .ab-filter-chip {
        flex: none;
        min-height: 44px;
        padding: 0 14px;
        border-radius: 22px;
        background: #FFFFFF;
        border: 1px solid #DCD6CB;
        font-size: 13px;
        font-weight: 500;
        color: #1C2B2F;
        display: inline-flex;
        align-items: center;
        cursor: pointer;
        white-space: nowrap;
    }
    .ab-filter-chip.is-pending-hint { background: #FFF4E0; border-color: #F3D29B; color: #6B3A00; font-weight: 600; }
    .ab-filter-chip.active { background: #1C2B2F; border-color: #1C2B2F; color: #FFFFFF; font-weight: 600; }

    /* Sections & Cards */
    .ab-section { margin: 0 16px 14px; display: flex; flex-direction: column; gap: 8px; }
    @media (min-width: 992px) { .ab-section { margin: 0 0 14px; } }
    .ab-urgent-card {
        background: #FFFFFF;
        border-radius: 14px;
        border: 2px solid #F3D29B;
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        cursor: pointer;
    }
    .ab-urgent-card.selected-card { box-shadow: 0 0 0 2px #0E7C86; }
    .ab-timeline-card {
        background: #FFFFFF;
        border: 1px solid #DCD6CB;
        border-radius: 14px;
        padding: 12px 14px;
        display: flex;
        gap: 12px;
        align-items: center;
        cursor: pointer;
        min-height: 60px;
    }
    .ab-timeline-card.selected-card { border: 2px solid #0E7C86; background: #F5FBFB; }
    .ab-badge {
        padding: 3px 9px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
    }
    .ab-btn-card-primary {
        min-height: 44px;
        border-radius: 12px;
        border: none;
        color: #FFFFFF;
        font-size: 14px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0 12px;
    }
    .ab-btn-card-sec {
        min-height: 44px;
        border-radius: 12px;
        border: 1px solid #DCD6CB;
        background: #FFFFFF;
        color: #1C2B2F;
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        cursor: pointer;
        padding: 0 12px;
    }

    /* Footer links */
    .ab-footer-links {
        padding: 6px 16px 24px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        font-size: 13px;
    }
    @media (min-width: 992px) { .ab-footer-links { padding: 8px 0 24px; } }
    .ab-link-btn {
        min-height: 44px;
        padding: 0 4px;
        border: none;
        background: transparent;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        text-decoration: none;
    }

    /* Mobile bottom sheet modal */
    .ab-sheet-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(28, 43, 47, 0.55);
        z-index: 1060;
        display: none;
        flex-direction: column;
        justify-content: flex-end;
    }
    .ab-sheet-backdrop.open { display: flex; }
    .ab-sheet-panel {
        background: #F7F4EE;
        border-radius: 20px 20px 0 0;
        padding: 10px 16px 22px;
        max-height: 92vh;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 100%;
    }

    /* Detail internals */
    .ab-info-box {
        background: #FFFFFF;
        border: 1px solid #DCD6CB;
        border-radius: 16px;
        padding: 2px 14px;
        display: flex;
        flex-direction: column;
    }
    .ab-info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        min-height: 48px;
        border-bottom: 1px solid #EFEAE1;
        font-size: 14px;
        background: transparent;
        border-left: none;
        border-right: none;
        border-top: none;
        width: 100%;
        padding: 6px 0;
        cursor: pointer;
        text-align: left;
    }
    .ab-info-row:last-child { border-bottom: none; }
    .ab-table-chip {
        min-height: 44px;
        min-width: 54px;
        padding: 0 12px;
        border-radius: 12px;
        border: 1px solid #DCD6CB;
        background: #FFFFFF;
        color: #1C2B2F;
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .ab-table-chip.active {
        border: 2px solid #0E7C86;
        background: #E3F2F3;
        color: #095A61;
        font-weight: 700;
    }
    .ab-cta-52 {
        min-height: 52px;
        border-radius: 14px;
        border: none;
        color: #FFFFFF;
        font-size: 15px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        cursor: pointer;
        padding: 8px 14px;
        text-decoration: none;
    }
    .ab-sub-screen {
        max-width: 560px;
        margin: 0 auto;
        padding-bottom: 24px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .ab-form-card {
        margin: 0 16px;
        background: #FFFFFF;
        border: 1px solid #DCD6CB;
        border-radius: 16px;
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    @media (min-width: 992px) { .ab-form-card { margin: 0; } }
    .ab-input {
        min-height: 44px;
        border-radius: 10px;
        border: 1px solid #DCD6CB;
        padding: 0 12px;
        font-size: 15px;
        color: #1C2B2F;
        background: #FFFFFF;
        width: 100%;
    }
    /* R2: Explicit flex-row never wrapped by master.blade.php @media .d-flex override */
    .ab-card-row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        gap: 12px;
        align-items: flex-start;
        width: 100%;
    }
    .ab-card-row.is-center {
        align-items: center;
    }
    .ab-card-timecol {
        flex: 0 0 52px;
        width: 52px;
    }
    .ab-card-bodycol {
        flex: 1 1 auto;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .ab-phone-row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        gap: 8px;
        align-items: stretch;
    }
    .ab-phone-cc {
        flex: 0 0 76px !important;
        width: 76px !important;
        max-width: 76px !important;
        padding: 0 6px !important;
        text-align: center;
    }
    .ab-lang-row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        gap: 6px;
        align-items: center;
    }
    .ab-lang-other {
        width: auto !important;
        min-width: 80px !important;
        max-width: 108px !important;
        flex: 1 1 auto;
        min-height: 38px !important;
        height: 38px;
        padding: 0 8px !important;
        font-size: 13px !important;
        font-weight: 600;
    }
    .ab-choice-btn {
        min-height: 44px;
        border-radius: 12px;
        border: 1px solid #DCD6CB;
        background: #FFFFFF;
        color: #1C2B2F;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0 4px;
        white-space: nowrap;
    }
    .ab-choice-btn.active {
        border: 2px solid #0E7C86;
        background: #E3F2F3;
        color: #095A61;
        font-weight: 700;
    }
    .ab-lang-pill {
        min-height: 38px;
        padding: 0 11px;
        border-radius: 10px;
        border: 1px solid #DCD6CB;
        background: #FFFFFF;
        color: #1C2B2F;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex: none;
    }
    .ab-lang-pill.active {
        background: #0E7C86;
        border-color: #0E7C86;
        color: #FFFFFF;
    }
    .ab-stepper {
        min-height: 44px;
        border-radius: 10px;
        border: 1px solid #DCD6CB;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 4px;
        font-size: 16px;
        font-weight: 700;
        background: #FFFFFF;
    }
    .ab-stepper button {
        width: 44px;
        height: 44px;
        border: none;
        background: transparent;
        color: #0E7C86;
        font-size: 18px;
        font-weight: 700;
        cursor: pointer;
    }
</style>

<div class="ab-shell" id="abRootShell">
    <div class="ab-container">
        {{-- MAIN VIEW: LIST + DESKTOP DETAIL --}}
        <div id="abViewList" class="{{ $initView === 'list' ? '' : 'd-none' }}">
            <header class="ab-header">
                <button type="button" class="ab-btn-icon d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar" aria-label="Menu">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1C2B2F" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div class="flex-grow-1 min-w-0">
                    <div style="font-size: 12px; font-weight: 600; color: #0E7C86; letter-spacing: 0.04em;">KHÁCH &amp; ĐẶT BÀN</div>
                    <h1 style="margin: 0; font-size: 20px; font-weight: 700; line-height: 1.2;">Đặt bàn</h1>
                </div>
                <button type="button" class="ab-btn-new" onclick="abOpenSubView('new')" id="abBtnNewBooking">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
                    Đặt bàn mới
                </button>
            </header>

            <div class="ab-split">
                <div class="min-w-0">
                    <nav aria-label="Chọn ngày" class="ab-day-strip" id="abDayStrip"></nav>

                    <section aria-label="Tóm tắt ngày" class="ab-summary">
                        <div class="d-flex flex-column gap-1">
                            <b class="ab-sum-num" id="abSumGuests">0</b>
                            <span class="ab-sum-lbl" id="abSumGuestsLbl">khách hôm nay</span>
                        </div>
                        <div class="d-flex flex-column gap-1">
                            <b class="ab-sum-num" style="color: #8A4B00;" id="abSumPending">0</b>
                            <span class="ab-sum-lbl">chờ xác nhận</span>
                        </div>
                        <div class="d-flex flex-column gap-1">
                            <b class="ab-sum-num" style="color: #8A4B00;" id="abSumDeposit">0</b>
                            <span class="ab-sum-lbl">cọc chưa nhận</span>
                        </div>
                    </section>

                    <div class="ab-search-wrap">
                        <div class="ab-search-box">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8C8579" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
                            <input type="text" id="abSearchInput" placeholder="Tìm tên, số điện thoại, mã đơn" oninput="abOnSearchInput(this.value)">
                            <button type="button" id="abSearchClear" class="d-none border-0 bg-transparent text-muted fw-bold" style="min-width: 36px; min-height: 36px;" onclick="abClearSearch()">✕</button>
                        </div>
                        <div id="resCodeFilterBanner" class="d-none mt-2 px-3 py-2 rounded-3 d-flex justify-content-between align-items-center gap-2" style="background: #E6F4F5; color: #0E7C86; font-size: 12px; font-weight: 600;">
                            <span id="resCodeFilterText">Đang lọc theo mã đơn</span>
                            <button type="button" class="border-0 bg-transparent fw-bold" style="color: #0E7C86; min-height: 32px;" onclick="filterReservationsByCode('')">Hiện tất cả</button>
                        </div>
                    </div>

                    <nav aria-label="Lọc" class="ab-filter-strip" id="abFilterStrip"></nav>

                    <section aria-label="Cần xử lý" class="ab-section d-none" id="abUrgentSection">
                        <h2 style="margin: 0; font-size: 14px; font-weight: 700; color: #8A4B00;">Cần xử lý</h2>
                        <div id="abUrgentList" class="d-flex flex-column gap-2"></div>
                    </section>

                    <section aria-label="Theo giờ" class="ab-section">
                        <div class="d-flex justify-content-between align-items-baseline gap-2">
                            <h2 style="margin: 0; font-size: 14px; font-weight: 700;" id="abTimelineHeading">Hôm nay theo giờ</h2>
                            <span style="font-size: 12px; color: #5B6B70;" id="abTimelineAreaSum">Bãi cát 0 · Nhà tre 0 khách</span>
                        </div>
                        <div id="abTimelineList" class="d-flex flex-column gap-2"></div>
                    </section>

                    <div class="ab-footer-links">
                        <button type="button" class="ab-link-btn" style="color: #0E7C86;" onclick="abOpenSubView('history')">Lịch sử &amp; gửi thư cảm ơn →</button>
                        <div class="d-flex align-items-center gap-3">
                            <button type="button" class="ab-link-btn" style="color: #5B6B70;" onclick="abOpenSubView('settings')">Cài đặt email →</button>
                            <a href="/admin/bamboo/reservations?v=old" class="ab-link-btn" style="color: #8C8579;">Bản cũ</a>
                        </div>
                    </div>
                </div>

                <aside class="ab-detail-desktop-wrap" id="abDesktopDetailPane" aria-label="Chi tiết đặt bàn">
                    <div class="text-center text-muted py-5 small">Chọn một đơn đặt bàn ở danh sách bên trái để xem chi tiết.</div>
                </aside>
            </div>
        </div>

        {{-- SUB-VIEW: NEW MANUAL BOOKING (§D) --}}
        <div id="abViewNew" class="ab-sub-screen {{ $initView === 'new' ? '' : 'd-none' }}">
            <header class="ab-header" style="padding-bottom: 0;">
                <button type="button" class="ab-btn-icon" onclick="abOpenSubView('list')" aria-label="Quay lại">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1C2B2F" stroke-width="2" stroke-linecap="round"><path d="M15 6l-6 6 6 6"></path></svg>
                </button>
                <h1 style="margin: 0; font-size: 20px; font-weight: 700;">Đặt bàn mới</h1>
            </header>

            <section class="px-3 px-lg-0 d-flex flex-column gap-2">
                <div style="font-size: 14px; font-weight: 600;">Khách đặt qua</div>
                <div style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px;" id="abNewSourceGrid">
                    <button type="button" class="ab-choice-btn active" data-src="phone" onclick="abSetNewSource('phone')">Điện thoại</button>
                    <button type="button" class="ab-choice-btn" data-src="whatsapp" onclick="abSetNewSource('whatsapp')">WhatsApp</button>
                    <button type="button" class="ab-choice-btn" data-src="zalo" onclick="abSetNewSource('zalo')">Zalo</button>
                    <button type="button" class="ab-choice-btn" data-src="walkin" onclick="abSetNewSource('walkin')">Trực tiếp</button>
                </div>
            </section>

            <section class="ab-form-card">
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Tên khách *</label>
                    <input type="text" class="ab-input" id="abNewName" placeholder="VD: Thomas Müller">
                </div>
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Số điện thoại *</label>
                    <div class="ab-phone-row">
                        <select class="ab-input ab-phone-cc" id="abNewPhoneCode" onchange="abSuggestLangFromCode(this.value)">
                            <option value="+84">+84</option>
                            <option value="+49">+49</option>
                            <option value="+7">+7</option>
                            <option value="+33">+33</option>
                            <option value="+82">+82</option>
                            <option value="+81">+81</option>
                            <option value="+86">+86</option>
                            <option value="+44">+44</option>
                            <option value="+1">+1</option>
                            <option value="+61">+61</option>
                        </select>
                        <input type="tel" class="ab-input" id="abNewPhone" style="min-width: 0; flex: 1 1 auto;" placeholder="901 234 567" onblur="abLookupReturningGuest()">
                    </div>
                    <div id="abReturningGuestHint" class="mt-1 d-none" style="font-size: 12px; color: #1B6B34; font-weight: 600;"></div>
                </div>
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Email (không bắt buộc — có thì gửi xác nhận)</label>
                    <input type="email" class="ab-input" id="abNewEmail" placeholder="email@…">
                </div>
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Ngôn ngữ khách</label>
                    <div class="ab-lang-row" id="abNewLangGroup">
                        <button type="button" class="ab-lang-pill active" data-lang="vi" onclick="abSetNewLang('vi')">VI</button>
                        <button type="button" class="ab-lang-pill" data-lang="en" onclick="abSetNewLang('en')">EN</button>
                        <button type="button" class="ab-lang-pill" data-lang="de" onclick="abSetNewLang('de')">DE</button>
                        <button type="button" class="ab-lang-pill" data-lang="ru" onclick="abSetNewLang('ru')">RU</button>
                        <select class="ab-input ab-lang-other" id="abNewLangOther" onchange="if(this.value) abSetNewLang(this.value)">
                            <option value="">Khác ▾</option>
                            <option value="fr">FR · Pháp</option>
                            <option value="ja">JA · Nhật</option>
                            <option value="ko">KO · Hàn</option>
                            <option value="zh">ZH · Trung</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="ab-form-card">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Ngày *</label>
                        <select class="ab-input" id="abNewDate" onchange="abRefreshNewFormDynamic()"></select>
                    </div>
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Giờ *</label>
                        <select class="ab-input" id="abNewTime" onchange="abRefreshNewFormDynamic()"></select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Người lớn *</label>
                        <div class="ab-stepper">
                            <button type="button" onclick="abStepParty('adults', -1)">−</button>
                            <span id="abNewAdultsVal">2</span>
                            <button type="button" onclick="abStepParty('adults', 1)">+</button>
                        </div>
                    </div>
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Trẻ em</label>
                        <div class="ab-stepper">
                            <button type="button" onclick="abStepParty('kids', -1)">−</button>
                            <span id="abNewKidsVal">0</span>
                            <button type="button" onclick="abStepParty('kids', 1)">+</button>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Khu vực</label>
                    <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px;" id="abNewZoneGroup">
                        <button type="button" class="ab-choice-btn active" data-zone="beach" onclick="abSetNewZone('beach')">Bãi cát</button>
                        <button type="button" class="ab-choice-btn" data-zone="indoor" onclick="abSetNewZone('indoor')">Nhà tre</button>
                        <button type="button" class="ab-choice-btn" data-zone="any" onclick="abSetNewZone('any')">Tuỳ</button>
                    </div>
                </div>
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;" id="abNewFreeTablesLabel">Gán bàn ngay (không bắt buộc) — bàn trống lúc 18:30</label>
                    <div class="d-flex gap-2 flex-wrap" id="abNewFreeTablesList"></div>
                </div>
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Ghi chú</label>
                    <textarea class="ab-input" id="abNewNotes" rows="2" style="padding: 10px 12px; min-height: 64px;" placeholder="Gần biển, có ghế em bé..."></textarea>
                </div>
            </section>

            <section id="abNewDepositBox" class="mx-3 mx-lg-0 rounded-4 p-3" style="background: #FFF4E0; border: 1px solid #F3D29B; font-size: 13px; color: #6B3A00; line-height: 1.5;">
                Nếu chọn ngày lễ (24, 25, 31/12, 01/01 17:00–22:00): hiện ô <b>tiền cọc</b> theo quy định sự kiện, mặc định "chờ chuyển".
            </section>

            <div class="px-3 px-lg-0 d-flex flex-column gap-2">
                <button type="button" class="ab-cta-52" style="background: #0E7C86;" onclick="abSubmitNewBooking(false)" id="abBtnSaveManual">Lưu · Đã giữ bàn</button>
                <button type="button" class="ab-btn-card-sec" style="min-height: 48px; width: 100%;" onclick="abSubmitNewBooking(true)" id="abBtnSaveManualWa">Lưu + nhắn WhatsApp xác nhận</button>
                <div style="font-size: 12px; color: #5B6B70; text-align: center;">Đơn nhập tay lưu thẳng là "Đã giữ bàn" vì chủ đã nói chuyện với khách</div>
            </div>
        </div>

        {{-- SUB-VIEW: HISTORY & THANK YOU (§B7) --}}
        <div id="abViewHistory" class="ab-sub-screen {{ $initView === 'history' ? '' : 'd-none' }}" style="max-width: 780px;">
            <header class="ab-header">
                <button type="button" class="ab-btn-icon" onclick="abOpenSubView('list')" aria-label="Quay lại">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1C2B2F" stroke-width="2" stroke-linecap="round"><path d="M15 6l-6 6 6 6"></path></svg>
                </button>
                <div class="flex-grow-1 min-w-0">
                    <div style="font-size: 12px; font-weight: 600; color: #0E7C86;">KHÁCH &amp; ĐẶT BÀN</div>
                    <h1 style="margin: 0; font-size: 20px; font-weight: 700;">Lịch sử &amp; gửi thư cảm ơn</h1>
                </div>
            </header>
            <div id="abHistoryList" class="ab-section"></div>
        </div>

        {{-- SUB-VIEW: EMAIL & SMTP SETTINGS (§B7) --}}
        <div id="abViewSettings" class="ab-sub-screen {{ $initView === 'settings' ? '' : 'd-none' }}" style="max-width: 720px;">
            <header class="ab-header">
                <button type="button" class="ab-btn-icon" onclick="abOpenSubView('list')" aria-label="Quay lại">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1C2B2F" stroke-width="2" stroke-linecap="round"><path d="M15 6l-6 6 6 6"></path></svg>
                </button>
                <div class="flex-grow-1 min-w-0">
                    <div style="font-size: 12px; font-weight: 600; color: #0E7C86;">KHÁCH &amp; ĐẶT BÀN</div>
                    <h1 style="margin: 0; font-size: 20px; font-weight: 700;">Cài đặt email &amp; SMTP</h1>
                </div>
            </header>

            <section class="ab-form-card">
                <div class="fw-bold" style="font-size: 15px;">Email nhận thông báo đặt bàn</div>
                <div style="font-size: 12px; color: #5B6B70;">Mỗi khi có đơn đặt bàn mới, hệ thống gửi email thông báo tới địa chỉ này.</div>
                <input type="email" id="quickNotifyEmailInput" class="ab-input" value="{{ $cms['reservation_notify_email'] ?? 'bamboorestaurant.vn@gmail.com' }}">
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="ab-btn-card-primary flex-grow-1" style="background: #0E7C86;" onclick="saveNotifyEmailQuick()">Lưu Email</button>
                    <button type="button" class="ab-btn-card-sec flex-grow-1" onclick="sendTestReservationEmail()">Gửi Email Test Ngay</button>
                </div>
            </section>

            <section class="ab-form-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="fw-bold" style="font-size: 15px;">Máy chủ gửi thư (SMTP)</div>
                    <div class="d-flex gap-2">
                        <button type="button" class="ab-btn-card-sec" style="font-size: 12px;" onclick="fillPresetSmtp('hosting')">Dùng tên miền</button>
                        <button type="button" class="ab-btn-card-sec" style="font-size: 12px;" onclick="fillPresetSmtp('gmail')">Dùng Gmail SMTP</button>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 8px;">
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Máy chủ SMTP (smtp_host)</label>
                        <input type="text" id="smtpHostInput" class="ab-input" value="{{ $cms['smtp_host'] ?? 'smtp.gmail.com' }}">
                    </div>
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Port</label>
                        <input type="number" id="smtpPortInput" class="ab-input" value="{{ $cms['smtp_port'] ?? '587' }}">
                    </div>
                </div>
                <div>
                    <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Tài khoản gửi (smtp_username)</label>
                    <input type="text" id="smtpUserInput" class="ab-input" value="{{ $cms['smtp_username'] ?? 'bamboorestaurant.vn@gmail.com' }}">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 120px; gap: 8px;">
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Mật khẩu / App Password</label>
                        <input type="password" id="smtpPassInput" class="ab-input" value="" placeholder="{{ !empty($cms['smtp_password']) ? 'Đã lưu (để trống nếu giữ nguyên)' : 'Nhập App Password' }}">
                    </div>
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; color: #5B6B70;">Mã hóa</label>
                        <select id="smtpEncInput" class="ab-input">
                            <option value="tls" {{ ($cms['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                            <option value="ssl" {{ ($cms['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' }}>SSL</option>
                            <option value="none" {{ ($cms['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' }}>Không</option>
                        </select>
                    </div>
                </div>
                <button type="button" class="ab-cta-52" style="background: #1B7F3B;" onclick="saveSmtpSettings()">Lưu Cấu Hình SMTP</button>
            </section>

            <section class="ab-form-card">
                <div class="fw-bold" style="font-size: 14px; color: #B42318;">Dữ liệu thử nghiệm</div>
                <div style="font-size: 12px; color: #5B6B70;">Xóa các phiếu đặt bàn thử nghiệm (TEST) khỏi danh sách hệ thống.</div>
                <button type="button" class="ab-btn-card-sec text-danger" style="width: 100%;" onclick="deleteTestReservations()">Xoá đơn test</button>
            </section>
        </div>
    </div>
</div>

{{-- Mobile Bottom Sheet Detail --}}
<div class="ab-sheet-backdrop" id="abMobileSheetBackdrop" onclick="if(event.target===this) abCloseMobileSheet()">
    <div class="ab-sheet-panel" id="abMobileSheetPanel"></div>
</div>
@endsection

@section('modals')
{{-- Quick Edit Field Modal (guests, area, table, datetime) --}}
<div class="modal fade" id="abInlineEditModal" tabindex="-1" aria-hidden="true" style="z-index: 1090;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: 18px; background: #F7F4EE;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold mb-0" id="abInlineEditTitle">Chỉnh sửa thông tin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" style="min-width: 44px; min-height: 44px;"></button>
            </div>
            <div class="modal-body" id="abInlineEditBody"></div>
            <div class="modal-footer border-top">
                <button type="button" class="ab-btn-card-sec" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="ab-btn-card-primary" style="background: #0E7C86;" onclick="abSaveInlineEdit()">Lưu thay đổi</button>
            </div>
        </div>
    </div>
</div>

{{-- Quick Template Message Modal (Nhắn mẫu: Deposit, Reminder, Location, English) --}}
<div class="modal fade" id="abQuickTemplateModal" tabindex="-1" aria-hidden="true" style="z-index: 1091;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0" style="border-radius: 18px; background: #F7F4EE;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold mb-0">Chọn mẫu tin nhắn soạn sẵn</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" style="min-width: 44px; min-height: 44px;"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-2" id="abQuickTemplateBody"></div>
        </div>
    </div>
</div>

{{-- More Actions ("Thêm ⋯") & Cancel Reasons Modal (§C6) --}}
<div class="modal fade" id="abMoreActionsModal" tabindex="-1" aria-hidden="true" style="z-index: 1092;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: 18px; background: #F7F4EE;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold mb-0" id="abMoreActionsTitle">Thao tác khác</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" style="min-width: 44px; min-height: 44px;"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-2" id="abMoreActionsBody"></div>
        </div>
    </div>
</div>

{{-- Existing Thank You Modal (kept intact per §B7 & §C3) --}}
<div class="modal fade" id="thankYouModal" tabindex="-1" aria-hidden="true" style="z-index: 1096;">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold text-warning mb-0">
                    <i class="fa-solid fa-heart text-danger me-2"></i>Gửi Thư Cảm Ơn Quý Khách Đã Dùng Bữa Tại Bamboo
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" style="min-width: 44px; min-height: 44px;"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="thankYouReservationId" value="">
                <div class="p-3 rounded-3 mb-3 border" style="background: #F8FAF9; border-color: #D1E7DD !important;">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <div class="small text-muted">Khách hàng:</div>
                            <div class="fw-bold fs-6 text-dark" id="thankYouCustomerName">—</div>
                            <div class="small text-muted"><i class="fa-solid fa-phone me-1 text-primary"></i><span id="thankYouCustomerPhone">—</span></div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div class="small text-muted">Mã phiếu &amp; Thời gian:</div>
                            <div class="fw-bold text-danger" id="thankYouResCode">—</div>
                            <div class="small text-dark" id="thankYouDateTime">—</div>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">Email Nhận Thư Cảm Ơn: *</label>
                    <input type="email" id="thankYouCustomerEmail" class="form-control form-control-lg fw-semibold" placeholder="nhap.email.khach@example.com">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">Ngôn Ngữ Thư Cảm Ơn: *</label>
                    <select id="thankYouLocaleSelect" class="form-select form-select-lg fw-bold" onchange="renderThankYouPreview()">
                        <option value="vi">🇻🇳 Tiếng Việt (Vietnamese)</option>
                        <option value="en">🇬🇧 English (International)</option>
                        <option value="ru">🇷🇺 Русский (Russian)</option>
                        <option value="de">🇩🇪 Deutsch (German)</option>
                        <option value="ja">🇯🇵 日本語 (Japanese)</option>
                        <option value="ko">🇰🇷 한국어 (Korean)</option>
                        <option value="fr">🇫🇷 Français (French)</option>
                    </select>
                </div>
                <div class="p-3 rounded-3 border" style="background: #FFFBEB; border-color: #FDE68A !important;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-warning text-dark fw-bold">Xem Trước Tiêu Đề &amp; Nội Dung Thư</span>
                        <small class="text-muted fw-bold" id="thankYouLangBadge">🇻🇳 Tiếng Việt</small>
                    </div>
                    <div class="fw-bold text-dark mb-1" id="thankYouSubjectPreview"></div>
                    <div class="small text-muted border-top pt-2 mt-2" id="thankYouBodyPreview"></div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="ab-btn-card-sec" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="ab-btn-card-primary" style="background: #1B7F3B;" id="btnSubmitThankYou" onclick="submitSendThankYouEmail()">Gửi Lời Cảm Ơn Ngay</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('bamboo.admin.partials.cms-scripts')
<script>
(function () {
    let abState = @json($payload);
    let abSelectedId = null;
    let abSearchTimer = null;
    let abInlineEditCtx = null;

    // Manual booking state
    const abNewForm = {
        source: 'phone',
        locale: 'vi',
        adults: 2,
        kids: 0,
        zone: 'beach',
        assigned_table_id: 0,
        date: abState.today || '',
        time: '18:30',
        freeTables: [],
        deposit: null,
    };

    const ESC = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const fmtVnd = n => new Intl.NumberFormat('vi-VN').format(Math.round(Number(n || 0))) + ' ₫';
    const fmtPlain = n => new Intl.NumberFormat('vi-VN').format(Math.round(Number(n || 0)));

    function abFormatVnDateOpt(iso) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || ''));
        if (!m) return String(iso || '');
        const dt = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]), 12, 0, 0);
        const wds = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
        const festive = new Set(['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01']);
        (abState.day_strip || []).forEach(d => { if (d.is_festive && d.date) festive.add(d.date); });
        const prefix = iso === abState.today ? 'Hôm nay' : wds[dt.getDay()];
        const star = festive.has(iso) ? ' 🎄' : '';
        return `${prefix} ${m[3]}/${m[2]}${star}`;
    }

    function abPopulateDateSelect(selectId, selectedIso) {
        const el = document.getElementById(selectId);
        if (!el) return;
        const baseStr = abState.today || new Date().toISOString().slice(0, 10);
        const [by, bm, bd] = baseStr.split('-').map(Number);
        const seen = new Set();
        const dates = [];
        if (selectedIso && /^\d{4}-\d{2}-\d{2}$/.test(selectedIso)) {
            dates.push(selectedIso);
            seen.add(selectedIso);
        }
        for (let i = 0; i < 60; i++) {
            const d = new Date(by, (bm || 1) - 1, (bd || 1) + i, 12, 0, 0);
            const iso = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            if (!seen.has(iso)) {
                seen.add(iso);
                dates.push(iso);
            }
        }
        dates.sort();
        el.innerHTML = dates.map(iso => `<option value="${iso}">${ESC(abFormatVnDateOpt(iso))}</option>`).join('');
        el.value = (selectedIso && seen.has(selectedIso)) ? selectedIso : dates[0];
    }

    function abPopulateTimeSelect(selectId, selectedTime) {
        const el = document.getElementById(selectId);
        if (!el) return;
        const cur = (selectedTime && /^\d{2}:\d{2}/.test(selectedTime)) ? selectedTime.slice(0, 5) : '18:30';
        const slots = [];
        const seen = new Set();
        for (let h = 9; h <= 22; h++) {
            for (let m = 0; m < 60; m += 15) {
                const hhmm = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
                slots.push(hhmm);
                seen.add(hhmm);
            }
        }
        if (!seen.has(cur)) slots.push(cur);
        slots.sort();
        el.innerHTML = slots.map(t => `<option value="${t}">${t}</option>`).join('');
        el.value = cur;
    }

    function allBookingsPool() {
        const map = {};
        (abState.timeline || []).forEach(b => { map[b.id] = b; });
        (abState.needs_action || []).forEach(b => { map[b.id] = b; });
        (abState.past_bookings || []).forEach(b => { map[b.id] = b; });
        return map;
    }

    function findBooking(id) {
        return allBookingsPool()[Number(id)] || null;
    }

    function statusBadgeColors(st) {
        switch (st) {
            case 'confirmed': return { bg: '#E4F3E8', fg: '#1B6B34' };
            case 'seated': return { bg: '#E3F2F3', fg: '#095A61' };
            case 'completed': return { bg: '#F0EDE7', fg: '#5B6B70' };
            case 'cancelled':
            case 'no_show': return { bg: '#FEE2E2', fg: '#B42318' };
            default: return { bg: '#FFF4E0', fg: '#8A4B00' };
        }
    }

    function renderDayStrip() {
        const el = document.getElementById('abDayStrip');
        if (!el) return;
        const sel = abState.selected_date || abState.today;
        const days = abState.day_strip || [];
        let html = days.map(d => {
            const cls = ['ab-day-pill'];
            if (d.is_festive) cls.push('is-festive');
            if (d.date === sel && !(abState.search || '').trim()) cls.push('active');
            return `<button type="button" class="${cls.join(' ')}" onclick="abSelectDate('${ESC(d.date)}')">
                <span class="ab-dp-lbl">${ESC(d.label)}</span>
                <b class="ab-dp-cnt">${Number(d.count || 0)}</b>
            </button>`;
        }).join('');
        html += `<label class="ab-day-picker-pill" title="Chọn ngày khác">
            <span>Chọn<br>ngày</span>
            <input type="date" value="${ESC(sel)}" onchange="if(this.value) abSelectDate(this.value)">
        </label>`;
        el.innerHTML = html;
    }

    function renderSummaryAndFilters() {
        const sum = abState.summary || {};
        document.getElementById('abSumGuests').textContent = Number(sum.guests || 0);
        document.getElementById('abSumGuestsLbl').textContent = sum.guests_label || 'khách hôm nay';
        document.getElementById('abSumPending').textContent = Number(sum.pending || 0);
        document.getElementById('abSumDeposit').textContent = Number(sum.deposit_pending || 0);

        const c = abState.chip_counts || {};
        const cur = abState.status_filter || 'all';
        const chips = [
            { key: 'all', label: `Tất cả ${Number(c.all || 0)}`, cls: '' },
            { key: 'pending', label: `Chờ xác nhận ${Number(c.pending || 0)}`, cls: Number(c.pending || 0) > 0 ? 'is-pending-hint' : '' },
            { key: 'confirmed', label: `Đã giữ bàn ${Number(c.confirmed || 0)}`, cls: '' },
            { key: 'seated', label: `Đã đến ${Number(c.seated || 0)}`, cls: '' },
            { key: 'cancelled_noshow', label: `Huỷ / không đến${Number(c.cancelled_noshow || 0) > 0 ? ' ' + Number(c.cancelled_noshow) : ''}`, cls: '' },
        ];
        document.getElementById('abFilterStrip').innerHTML = chips.map(ch =>
            `<button type="button" class="ab-filter-chip ${ch.cls} ${cur === ch.key ? 'active' : ''}" onclick="abSetFilter('${ch.key}')">${ESC(ch.label)}</button>`
        ).join('');
    }

    function renderUrgentBlock() {
        const sec = document.getElementById('abUrgentSection');
        const list = document.getElementById('abUrgentList');
        const items = abState.needs_action || [];
        if (items.length === 0) {
            sec.classList.add('d-none');
            list.innerHTML = '';
            return;
        }
        sec.classList.remove('d-none');
        list.innerHTML = items.map(b => {
            const p = b.primary_action || {};
            const st = b.status;
            const statusPill = st === 'pending'
                ? `<span class="ab-badge" style="background:#FFF4E0;color:#8A4B00;">Chờ xác nhận${b.waiting_human ? ' · ' + ESC(b.waiting_human) : ''}</span>`
                : `<span class="ab-badge" style="background:#E4F3E8;color:#1B6B34;">${b.table_short ? 'Đã giữ bàn ' + ESC(b.table_short) : 'Đã giữ bàn'}</span>`;
            const depPill = (b.deposit_required && b.deposit_status !== 'paid')
                ? `<span class="ab-badge" style="background:#FFF4E0;color:#8A4B00;">Cọc ${fmtPlain(b.deposit_amount)} chưa nhận</span>` : '';
            const prePill = b.has_preorder
                ? `<span class="ab-badge" style="background:#E3F2F3;color:#095A61;">Đặt món ${fmtPlain(b.preorder_total)}</span>` : '';
            const srcPill = `<span class="ab-badge" style="background:#F0EDE7;color:#5B6B70;">${ESC(b.source_label)}</span>`;
            const tblWarn = (st === 'confirmed' && !b.assigned_table_id)
                ? `<span class="ab-badge" style="background:#FEE2E2;color:#B42318;">Chưa gán bàn</span>` : '';

            const primaryBg = p.style === 'teal' ? '#0E7C86' : '#1B7F3B';
            const secBtn = (b.deposit_required && b.deposit_status !== 'paid' && b.wa_digits)
                ? `<button type="button" class="ab-btn-card-sec" onclick="event.stopPropagation(); abSendDepositReminder(${b.id})">Nhắc cọc</button>`
                : (b.tel_url ? `<a href="${ESC(b.tel_url)}" class="ab-btn-card-sec" onclick="event.stopPropagation()">Gọi</a>` : `<button type="button" class="ab-btn-card-sec" onclick="event.stopPropagation(); abOpenBooking(${b.id})">Chi tiết</button>`);

            const activeCls = Number(abSelectedId) === Number(b.id) ? 'selected-card' : '';
            return `<div class="ab-urgent-card ${activeCls}" onclick="abOpenBooking(${b.id})">
                <div class="ab-card-row">
                    <div class="ab-card-timecol"><b style="font-size:17px;">${ESC(b.time)}</b><div style="font-size:11px;color:#5B6B70;">${ESC(b.zone_label)}</div></div>
                    <div class="ab-card-bodycol">
                        <div class="d-flex justify-content-between gap-2" style="font-size:15px;"><b>${ESC(b.first_name || b.customer_name)} · ${Number(b.guests)} khách</b><span style="font-size:12px;color:#5B6B70;">${ESC(b.locale_upper)}</span></div>
                        <div class="d-flex flex-wrap gap-1">${statusPill}${depPill}${tblWarn}${prePill}${srcPill}</div>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:8px;">
                    <button type="button" class="ab-btn-card-primary" style="background:${primaryBg};" onclick="event.stopPropagation(); abRunPrimaryAction(${b.id})">${ESC(p.card_label || 'Xử lý')}</button>
                    ${secBtn}
                </div>
            </div>`;
        }).join('');
    }

    function renderTimelineList() {
        const heading = document.getElementById('abTimelineHeading');
        const areaSum = document.getElementById('abTimelineAreaSum');
        const list = document.getElementById('abTimelineList');
        const s = abState.summary || {};

        if ((abState.search || '').trim() !== '') {
            heading.textContent = `Kết quả tìm kiếm (${(abState.timeline || []).length})`;
            areaSum.textContent = 'Toàn bộ ngày';
        } else {
            heading.textContent = abState.day_header || 'Hôm nay theo giờ';
            areaSum.textContent = `Bãi cát ${Number(s.beach_guests || 0)} · Nhà tre ${Number(s.indoor_guests || 0)} khách`;
        }

        const items = abState.timeline || [];
        if (items.length === 0) {
            list.innerHTML = `<div class="bg-white rounded-4 border p-4 text-center" style="border-color:#DCD6CB !important;">
                <div class="fw-semibold text-dark mb-1">Chưa có đặt bàn nào trong danh sách này</div>
                <div class="small text-muted mb-3">Bạn có thể chọn ngày khác hoặc bấm "+ Đặt bàn mới" để nhận khách qua điện thoại / Zalo / trực tiếp.</div>
                <button type="button" class="ab-btn-new" onclick="abOpenSubView('new')">+ Đặt bàn mới</button>
            </div>`;
            return;
        }

        list.innerHTML = items.map(b => {
            const st = b.status;
            let subHtml = '';
            if (st === 'confirmed' && !b.assigned_table_id) {
                subHtml = `<span style="font-size:12px;color:#B42318;font-weight:600;">Đã giữ · chưa gán bàn</span>`;
            } else if (st === 'confirmed') {
                const decorTag = b.has_decor ? ' · Trang trí bàn' : '';
                const srcTag = b.source !== 'website' ? ` · ${ESC(b.source_label)}` : '';
                subHtml = `<span style="font-size:12px;color:#1B6B34;">Đã giữ bàn ${ESC(b.table_short)}${decorTag}${srcTag}</span>`;
            } else if (st === 'pending') {
                subHtml = `<span style="font-size:12px;color:#8A4B00;font-weight:600;">Chờ xác nhận${b.waiting_human ? ' · ' + ESC(b.waiting_human) : ''} · ${ESC(b.source_label)}</span>`;
            } else if (st === 'no_show' || st === 'cancelled') {
                subHtml = `<span style="font-size:12px;color:#B42318;font-weight:600;">${ESC(b.status_label)}${b.table_short ? ' · ' + ESC(b.table_short) : ''}</span>`;
            } else {
                subHtml = `<span style="font-size:12px;color:#095A61;font-weight:600;">${ESC(b.status_label)}${b.table_short ? ' · bàn ' + ESC(b.table_short) : ''}</span>`;
            }
            const datePrefix = (abState.search || '').trim() !== '' ? `${ESC(b.date_ddmm)} · ` : '';
            const activeCls = Number(abSelectedId) === Number(b.id) ? 'selected-card' : '';

            return `<div class="ab-timeline-card ${activeCls}" onclick="abOpenBooking(${b.id})">
                <div class="ab-card-row is-center">
                    <div class="ab-card-timecol"><b style="font-size:16px;">${ESC(b.time)}</b><div style="font-size:11px;color:#5B6B70;">${ESC(b.zone_label)}</div></div>
                    <div class="ab-card-bodycol">
                        <b style="font-size:14px;">${datePrefix}${ESC(b.first_name || b.customer_name)} · ${Number(b.guests)} khách</b>
                        ${subHtml}
                    </div>
                    <svg style="flex:none;" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8C8579" stroke-width="2" stroke-linecap="round"><path d="M9 6l6 6-6 6"></path></svg>
                </div>
            </div>`;
        }).join('');
    }

    function renderDetailHtml(b, isSheet) {
        if (!b) {
            return `<div class="text-center text-muted py-5 small">Chọn một đơn đặt bàn để xem chi tiết.</div>`;
        }
        const badgeCol = statusBadgeColors(b.status);
        const statusText = b.status === 'pending' && b.waiting_human ? `${b.status_label} · ${b.waiting_human}` : b.status_label;
        const p = b.primary_action || {};
        const ctaBg = p.style === 'teal' ? '#0E7C86' : '#1B7F3B';
        const free = b.free_tables || [];

        const freeChipsHtml = free.length > 0
            ? free.slice(0, 8).map(t => `<button type="button" class="ab-table-chip ${Number(b.assigned_table_id) === Number(t.id) ? 'active' : ''}" onclick="abQuickAssignTable(${b.id}, ${t.id})">${ESC(t.short)}</button>`).join('')
            : `<span style="font-size:12px;color:#8C8579;">Không còn bàn trống cùng khu lúc ${ESC(b.time)}</span>`;

        const preHtml = (b.has_preorder || (b.notes || '') !== '')
            ? `<section class="rounded-4 bg-white border p-3 d-flex flex-column gap-1" style="border-color:#DCD6CB !important;font-size:14px;">
                ${b.preorder_items && b.preorder_items.length > 0 ? `<b style="font-size:14px;">Đặt món trước</b>` + b.preorder_items.map(it =>
                    `<div class="d-flex justify-content-between"><span>${ESC(it.name)} ×${Number(it.qty)}</span><span>${fmtPlain(it.subtotal)}</span></div>`
                ).join('') : ''}
                ${b.has_decor ? `<div class="d-flex justify-content-between"><span>Trang trí bàn</span><span>490.000</span></div>` : ''}
                ${b.preorder_total > 0 ? `<div class="d-flex justify-content-between border-top pt-2 fw-bold"><span>Tạm tính</span><span>${fmtVnd(b.preorder_total)}</span></div>` : ''}
                ${(b.notes || '') !== '' ? `<div style="font-size:13px;color:#5B6B70;">Ghi chú khách: "${ESC(b.notes)}"</div>` : ''}
            </section>` : '';

        const depBlock = b.deposit_required
            ? `<div class="rounded-4 p-2 px-3 d-flex justify-content-between align-items-center" style="background:${b.deposit_status==='paid'?'#E4F3E8':'#FFF4E0'};border:1px solid ${b.deposit_status==='paid'?'#A7D7B5':'#F3D29B'};font-size:13px;">
                <span><b>Cọc: ${fmtVnd(b.deposit_amount)}</b> (${b.deposit_status === 'paid' ? 'Đã nhận ✓' : 'Chờ chuyển'})</span>
            </div>` : '';

        const sheetTop = isSheet
            ? `<div class="d-flex align-items-center justify-content-between">
                <div style="width:40px;"></div>
                <div style="width:40px;height:4px;border-radius:2px;background:#C9C2B5;"></div>
                <button type="button" class="border-0 bg-transparent text-dark fw-bold" style="min-width:44px;min-height:44px;" onclick="abCloseMobileSheet()">✕</button>
               </div>`
            : '';

        return `${sheetTop}
        <header class="d-flex flex-column gap-1">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <span style="padding:4px 10px;border-radius:12px;background:${badgeCol.bg};color:${badgeCol.fg};font-size:12px;font-weight:700;">${ESC(statusText)}</span>
                <span style="font-size:12px;color:#5B6B70;">#${ESC(b.code)} · ${ESC(b.source_label)}</span>
            </div>
            <h2 style="margin:0;font-size:21px;font-weight:700;">${ESC(b.customer_name)} · ${ESC(b.time)} ${ESC(b.day_title_suffix)}</h2>
            <div style="font-size:14px;color:#5B6B70;">${ESC(b.locale_label)} · ${ESC(b.customer_phone)}</div>
        </header>

        ${depBlock}

        <section class="ab-info-box">
            <button type="button" class="ab-info-row" onclick="abOpenInlineEdit(${b.id}, 'guests')">
                <span style="color:#5B6B70;">Số khách</span>
                <b>${Number(b.guests)} (${Number(b.adults)} NL · ${Number(b.kids)} TE) ›</b>
            </button>
            <button type="button" class="ab-info-row" onclick="abOpenInlineEdit(${b.id}, 'zone')">
                <span style="color:#5B6B70;">Khu vực</span>
                <b>${ESC(b.zone_label)} ›</b>
            </button>
            <button type="button" class="ab-info-row" onclick="abOpenInlineEdit(${b.id}, 'table')">
                <span style="color:#5B6B70;">Bàn</span>
                <b style="color:${b.table_short ? '#1C2B2F' : '#B42318'};">${b.table_short ? ('Bàn ' + ESC(b.table_short)) : 'Chưa gán — chọn bàn'} ›</b>
            </button>
            <button type="button" class="ab-info-row" onclick="abOpenInlineEdit(${b.id}, 'datetime')">
                <span style="color:#5B6B70;">Ngày giờ</span>
                <b>${ESC(b.date_ddmm)} · ${ESC(b.time)} ›</b>
            </button>
        </section>

        <section class="d-flex flex-column gap-2" data-free-tables-section="1">
            <div style="font-size:13px;color:#5B6B70;">Bàn ${ESC(b.zone_label.toLowerCase())} còn trống lúc ${ESC(b.time)}</div>
            <div class="d-flex gap-2 flex-wrap align-items-center">
                ${freeChipsHtml}
                <a href="/admin/bamboo/tables-qr" target="_blank" class="ab-table-chip" style="border-style:dashed;border-color:#C9C2B5;color:#5B6B70;font-size:13px;text-decoration:none;">Xem sơ đồ</a>
            </div>
        </section>

        ${preHtml}

        <section class="d-flex flex-column gap-1" style="font-size:13px;color:#5B6B70;">
            <div>✉️ ${ESC(b.email_sent_label)}</div>
            <div>💬 ${ESC(b.whatsapp_sent_label)}</div>
        </section>

        <div class="d-flex flex-column gap-2">
            ${p.key !== 'none' ? `<button type="button" class="ab-cta-52" style="background:${ctaBg};" onclick="abRunPrimaryAction(${b.id}, true)">${ESC(p.detail_label)}</button>` : ''}
            <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;">
                ${b.tel_url ? `<a href="${ESC(b.tel_url)}" class="ab-btn-card-sec">Gọi</a>` : `<button type="button" class="ab-btn-card-sec" disabled>Gọi</button>`}
                <button type="button" class="ab-btn-card-sec" onclick="abOpenQuickTemplates(${b.id})">Nhắn mẫu</button>
                <button type="button" class="ab-btn-card-sec" onclick="abOpenMoreActions(${b.id})">Thêm ⋯</button>
            </div>
        </div>`;
    }

    function renderDesktopDetail() {
        const pane = document.getElementById('abDesktopDetailPane');
        if (!pane) return;
        const b = abSelectedId ? findBooking(abSelectedId) : ((abState.needs_action || [])[0] || (abState.timeline || [])[0] || null);
        if (b && !abSelectedId) abSelectedId = b.id;
        pane.innerHTML = renderDetailHtml(b, false);
    }

    function renderHistoryList() {
        const el = document.getElementById('abHistoryList');
        if (!el) return;
        const rows = abState.past_bookings || [];
        if (rows.length === 0) {
            el.innerHTML = `<div class="bg-white rounded-4 border p-4 text-center text-muted small">Chưa có lịch sử đặt bàn quá khứ.</div>`;
            return;
        }
        el.innerHTML = rows.map(b => {
            const tyBadge = b.thank_you_sent_at ? `<span class="ab-badge" style="background:#E4F3E8;color:#1B6B34;">Đã gửi thư cảm ơn ✓</span>` : '';
            return `<div class="ab-timeline-card" style="justify-content:space-between;cursor:default;">
                <div class="d-flex gap-3 align-items-center min-w-0">
                    <div style="flex:none;width:58px;"><b style="font-size:15px;">${ESC(b.date_ddmm)}</b><div style="font-size:11px;color:#5B6B70;">${ESC(b.time)}</div></div>
                    <div class="min-w-0 d-flex flex-column gap-1">
                        <b style="font-size:14px;">${ESC(b.customer_name)} · ${Number(b.guests)} khách</b>
                        <div class="d-flex flex-wrap gap-1 align-items-center">
                            <span style="font-size:12px;color:#5B6B70;">#${ESC(b.code)} · ${ESC(b.status_label)} · ${ESC(b.source_label)}</span>
                            ${tyBadge}
                        </div>
                    </div>
                </div>
                <button type="button" class="ab-btn-card-primary flex-shrink-0" style="background:#1B7F3B;" onclick="abTriggerThankYou(${b.id})">Gửi thư cảm ơn</button>
            </div>`;
        }).join('');
    }

    function renderAll() {
        renderDayStrip();
        renderSummaryAndFilters();
        renderUrgentBlock();
        renderTimelineList();
        renderDesktopDetail();
        renderHistoryList();
        if (document.getElementById('abMobileSheetBackdrop')?.classList.contains('open') && abSelectedId) {
            const b = findBooking(abSelectedId);
            if (b) document.getElementById('abMobileSheetPanel').innerHTML = renderDetailHtml(b, true);
            else abCloseMobileSheet();
        }
    }

    async function abReloadData() {
        const res = await callCmsApi({
            action: 'reservation_list_data',
            date: abState.selected_date,
            search: abState.search || '',
            status_filter: abState.status_filter || 'all',
        });
        if (res.ok && res.data) {
            abState = res.data;
            renderAll();
        }
    }

    window.abSelectDate = function (dateStr) {
        abState.selected_date = dateStr;
        abState.search = '';
        const si = document.getElementById('abSearchInput');
        if (si) si.value = '';
        document.getElementById('abSearchClear')?.classList.add('d-none');
        abReloadData();
    };

    window.abSetFilter = function (key) {
        abState.status_filter = key;
        abReloadData();
    };

    window.abOnSearchInput = function (val) {
        abState.search = val;
        document.getElementById('abSearchClear')?.classList.toggle('d-none', val.trim() === '');
        clearTimeout(abSearchTimer);
        abSearchTimer = setTimeout(abReloadData, 220);
    };

    window.abClearSearch = function () {
        document.getElementById('abSearchInput').value = '';
        window.abOnSearchInput('');
    };

    window.abOpenBooking = function (id, opts) {
        abSelectedId = Number(id);
        const b = findBooking(id);
        if (!b) return;
        renderUrgentBlock();
        renderTimelineList();
        renderDesktopDetail();
        if (window.innerWidth < 992) {
            document.getElementById('abMobileSheetPanel').innerHTML = renderDetailHtml(b, true);
            document.getElementById('abMobileSheetBackdrop').classList.add('open');
        }
        if (opts && opts.scrollToTables) {
            setTimeout(() => {
                const container = window.innerWidth < 992
                    ? document.getElementById('abMobileSheetPanel')
                    : document.getElementById('abDesktopDetailPane');
                const sec = container?.querySelector('[data-free-tables-section]');
                if (sec) {
                    sec.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    sec.style.outline = '2px solid #0E7C86';
                    sec.style.borderRadius = '12px';
                    setTimeout(() => { sec.style.outline = ''; }, 1600);
                }
            }, 90);
        }
    };

    window.abCloseMobileSheet = function () {
        document.getElementById('abMobileSheetBackdrop').classList.remove('open');
    };

    window.abOpenSubView = function (view) {
        ['list', 'new', 'history', 'settings'].forEach(v => {
            document.getElementById('abView' + v.charAt(0).toUpperCase() + v.slice(1))?.classList.toggle('d-none', v !== view);
        });
        abCloseMobileSheet();
        window.scrollTo({ top: 0, behavior: 'instant' });
        if (view === 'new') {
            const wantDate = document.getElementById('abNewDate')?.value || abState.selected_date || abState.today;
            const wantTime = document.getElementById('abNewTime')?.value || abNewForm.time || '18:30';
            abPopulateDateSelect('abNewDate', wantDate);
            abPopulateTimeSelect('abNewTime', wantTime);
            abNewForm.date = document.getElementById('abNewDate')?.value || abState.today;
            abNewForm.time = document.getElementById('abNewTime')?.value || '18:30';
            abRefreshNewFormDynamic();
        }
    };

    window.abQuickAssignTable = async function (resId, tableId) {
        const res = await callCmsApi({
            action: 'reservation_update_fields',
            reservation_id: resId,
            assigned_table_id: tableId,
        });
        if (res.ok) {
            showCmsToast('✅ ' + res.message);
            await abReloadData();
            abOpenBooking(resId);
        } else {
            alert(res.message || 'Không thể gán bàn');
        }
    };

    window.abRunPrimaryAction = async function (resId, fromDetail) {
        const b = findBooking(resId);
        if (!b) return;
        const p = b.primary_action || {};
        if (p.key === 'assign_table') {
            abOpenBooking(resId, { scrollToTables: true });
            return;
        }
        if (p.key === 'confirm_wa') {
            const res = await callCmsApi({
                action: 'update_reservation',
                reservation_id: resId,
                status: 'confirmed',
                assigned_table_id: b.assigned_table_id || null,
                hydrate: true,
            });
            if (res.ok) {
                showCmsToast('✅ Đã xác nhận giữ bàn #' + b.code + (res.email_notice ? ' · ' + res.email_notice : ''));
                const waUrl = res.whatsapp?.url || b.whatsapp_url;
                if (waUrl) {
                    callCmsApi({ action: 'log_whatsapp_opened', reservation_id: resId });
                    window.open(waUrl, '_blank', 'noopener');
                }
                await abReloadData();
                if (abSelectedId === resId) abOpenBooking(resId);
            } else {
                alert(res.message || 'Lỗi xác nhận bàn');
            }
        } else if (p.key === 'confirm_deposit') {
            const res = await callCmsApi({ action: 'confirm_reservation_deposit', reservation_id: resId });
            if (res.ok) {
                showCmsToast('✅ ' + res.message);
                await abReloadData();
                if (abSelectedId === resId) abOpenBooking(resId);
            } else {
                alert(res.message || 'Lỗi xác nhận cọc');
            }
        } else if (p.key === 'mark_seated') {
            const res = await callCmsApi({
                action: 'update_reservation',
                reservation_id: resId,
                status: 'seated',
                hydrate: true,
            });
            if (res.ok) {
                showCmsToast('✅ Khách đã đến #' + b.code);
                await abReloadData();
                if (abSelectedId === resId) abOpenBooking(resId);
            } else {
                alert(res.message || 'Lỗi cập nhật');
            }
        } else if (p.key === 'send_thank_you') {
            abTriggerThankYou(resId);
        }
    };

    window.abSendDepositReminder = function (resId) {
        const b = findBooking(resId);
        if (!b || !b.wa_digits) return;
        const msg = `Chào ${b.customer_name}, Bamboo Restaurant Phú Quốc xin nhắc tiền cọc giữ bàn #${b.code} (${fmtVnd(b.deposit_amount)}) cho khung giờ ${b.time} ngày ${b.date_ddmm}. Cảm ơn Quý khách!`;
        callCmsApi({ action: 'log_whatsapp_opened', reservation_id: resId });
        window.open(`https://wa.me/${b.wa_digits}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener');
    };

    window.abOpenQuickTemplates = function (resId) {
        const b = findBooking(resId);
        if (!b) return;
        const t = b.templates || {};
        const defs = [
            { k: 'deposit', title: '1. Xác nhận đã nhận tiền cọc giữ bàn', color: '#1B7F3B' },
            { k: 'reminder', title: '2. Nhắc giờ bàn đón hoàng hôn', color: '#8A4B00' },
            { k: 'location', title: '3. Chỉ đường Google Maps (Ông Lang)', color: '#0E7C86' },
            { k: 'english', title: '4. English Sunset Booking Confirmation', color: '#1C2B2F' },
        ];
        document.getElementById('abQuickTemplateBody').innerHTML = defs.map(d => {
            const msg = t[d.k] || '';
            const wa = b.wa_digits ? `https://wa.me/${b.wa_digits}?text=${encodeURIComponent(msg)}` : '';
            const zlDigits = b.wa_digits && b.wa_digits.startsWith('84') ? ('0' + b.wa_digits.slice(2)) : (b.wa_digits || '');
            return `<div class="bg-white rounded-4 border p-3" style="border-color:#DCD6CB !important;">
                <div class="fw-bold mb-1" style="font-size:13px;color:${d.color};">${ESC(d.title)}</div>
                <div class="small text-muted mb-2 fst-italic">${ESC(msg)}</div>
                <div class="d-flex gap-2 justify-content-end">
                    ${zlDigits && d.k !== 'english' ? `<a href="https://zalo.me/${ESC(zlDigits)}" target="_blank" onclick="abCopyStr(${JSON.stringify(msg)})" class="ab-btn-card-sec" style="color:#0068FF;">Mở Zalo &amp; chép mẫu</a>` : ''}
                    ${wa ? `<a href="${ESC(wa)}" target="_blank" onclick="callCmsApi({action:'log_whatsapp_opened',reservation_id:${b.id}})" class="ab-btn-card-primary" style="background:#1B7F3B;text-decoration:none;">Gửi WhatsApp</a>` : ''}
                </div>
            </div>`;
        }).join('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('abQuickTemplateModal')).show();
    };

    window.abCopyStr = function (txt) {
        try { navigator.clipboard?.writeText(txt); } catch (_) {}
    };

    window.abOpenMoreActions = function (resId) {
        const b = findBooking(resId);
        if (!b) return;
        const reasons = ['Khách báo huỷ', 'Trùng đơn', 'Hết bàn', 'Không liên hệ được'];
        let html = `
            <button type="button" class="ab-btn-card-sec justify-content-start px-3" onclick="abMoreActionExec(${b.id}, 'resend')">✉️ Gửi lại email xác nhận</button>
            <button type="button" class="ab-btn-card-sec justify-content-start px-3" onclick="bootstrap.Modal.getInstance(document.getElementById('abMoreActionsModal'))?.hide(); abOpenInlineEdit(${b.id}, 'datetime')">🕒 Đổi ngày / giờ</button>
            <button type="button" class="ab-btn-card-sec justify-content-start px-3" style="color:#8A4B00;" onclick="abMoreActionExec(${b.id}, 'no_show')">⚠️ Khách không đến (No-show)</button>
            <div class="bg-white rounded-4 border p-3 mt-1" style="border-color:#DCD6CB !important;">
                <div class="fw-bold small mb-2" style="color:#B42318;">Huỷ đơn theo lý do:</div>
                <div class="d-flex flex-wrap gap-2">
                    ${reasons.map(r => `<button type="button" class="ab-choice-btn" style="color:#B42318;" onclick="abMoreActionExec(${b.id}, 'cancel', ${JSON.stringify(r)})">${ESC(r)}</button>`).join('')}
                </div>
            </div>`;
        if (b.is_test) {
            html += `<button type="button" class="ab-btn-card-sec justify-content-start px-3 text-danger mt-1" onclick="abMoreActionExec(${b.id}, 'delete_test')">🗑️ Xoá đơn thử nghiệm</button>`;
        }
        document.getElementById('abMoreActionsTitle').textContent = `Thêm thao tác — #${b.code}`;
        document.getElementById('abMoreActionsBody').innerHTML = html;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('abMoreActionsModal')).show();
    };

    window.abMoreActionExec = async function (resId, kind, reason) {
        bootstrap.Modal.getInstance(document.getElementById('abMoreActionsModal'))?.hide();
        if (kind === 'resend') {
            const res = await callCmsApi({ action: 'send_confirmation_email', reservation_id: resId });
            showCmsToast(res.ok ? '✅ ' + (res.email_notice || res.message) : '⚠️ ' + (res.message || 'Lỗi gửi email'));
        } else if (kind === 'no_show') {
            const res = await callCmsApi({ action: 'reservation_mark_no_show', reservation_id: resId });
            showCmsToast(res.ok ? '✅ ' + res.message : '⚠️ ' + res.message);
        } else if (kind === 'cancel') {
            const res = await callCmsApi({ action: 'reservation_cancel_with_reason', reservation_id: resId, reason: reason || '' });
            showCmsToast(res.ok ? '✅ ' + res.message : '⚠️ ' + res.message);
        } else if (kind === 'delete_test') {
            const res = await callCmsApi({ action: 'delete_reservation', reservation_id: resId });
            showCmsToast(res.ok ? '🗑️ ' + res.message : '⚠️ ' + res.message);
            if (abSelectedId === resId) abSelectedId = null;
        }
        await abReloadData();
        if (abSelectedId && findBooking(abSelectedId) && window.innerWidth >= 992) abOpenBooking(abSelectedId);
    };

    window.abOpenInlineEdit = function (resId, field) {
        const b = findBooking(resId);
        if (!b) return;
        abInlineEditCtx = { resId, field };
        const titleEl = document.getElementById('abInlineEditTitle');
        const bodyEl = document.getElementById('abInlineEditBody');
        if (field === 'guests') {
            titleEl.textContent = 'Chỉnh số khách';
            bodyEl.innerHTML = `<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="small text-muted d-block mb-1">Người lớn *</label><input type="number" min="1" max="100" id="abEditAdults" class="ab-input" value="${Number(b.adults)}"></div>
                <div><label class="small text-muted d-block mb-1">Trẻ em</label><input type="number" min="0" max="50" id="abEditKids" class="ab-input" value="${Number(b.kids)}"></div>
            </div>`;
        } else if (field === 'zone') {
            titleEl.textContent = 'Đổi khu vực';
            bodyEl.innerHTML = `<select id="abEditZone" class="ab-input">
                <option value="beach" ${b.preferred_zone==='beach'?'selected':''}>Bãi cát</option>
                <option value="indoor" ${b.preferred_zone==='indoor'?'selected':''}>Nhà tre</option>
            </select>`;
        } else if (field === 'table') {
            titleEl.textContent = 'Chọn bàn';
            const opts = (abState.tables || []).map(t => `<option value="${t.id}" ${Number(b.assigned_table_id)===Number(t.id)?'selected':''}>${ESC(t.name)} (${t.capacity} chỗ)</option>`).join('');
            bodyEl.innerHTML = `<select id="abEditTable" class="ab-input"><option value="0">— Chưa gán bàn —</option>${opts}</select>`;
        } else {
            titleEl.textContent = 'Đổi ngày / giờ';
            bodyEl.innerHTML = `<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="small text-muted d-block mb-1">Ngày *</label><select id="abEditDate" class="ab-input"></select></div>
                <div><label class="small text-muted d-block mb-1">Giờ *</label><select id="abEditTime" class="ab-input"></select></div>
            </div>`;
            abPopulateDateSelect('abEditDate', b.date);
            abPopulateTimeSelect('abEditTime', b.time);
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('abInlineEditModal')).show();
    };

    window.abSaveInlineEdit = async function () {
        if (!abInlineEditCtx) return;
        const { resId, field } = abInlineEditCtx;
        const body = { action: 'reservation_update_fields', reservation_id: resId };
        if (field === 'guests') {
            body.adults = Math.max(1, Number(document.getElementById('abEditAdults')?.value || 2));
            body.kids = Math.max(0, Number(document.getElementById('abEditKids')?.value || 0));
        } else if (field === 'zone') {
            body.preferred_zone = document.getElementById('abEditZone')?.value || 'beach';
        } else if (field === 'table') {
            body.assigned_table_id = Number(document.getElementById('abEditTable')?.value || 0);
        } else {
            body.reservation_date = document.getElementById('abEditDate')?.value;
            body.reservation_time = document.getElementById('abEditTime')?.value;
        }
        const res = await callCmsApi(body);
        bootstrap.Modal.getInstance(document.getElementById('abInlineEditModal'))?.hide();
        if (res.ok) {
            showCmsToast('✅ ' + res.message);
            await abReloadData();
            abOpenBooking(resId);
        } else {
            alert(res.message || 'Lỗi cập nhật');
        }
    };

    window.abTriggerThankYou = function (resId) {
        const b = findBooking(resId);
        if (!b || typeof window.openThankYouModal !== 'function') return;
        window.openThankYouModal({
            id: b.id,
            reservation_code: b.code,
            customer_name: b.customer_name,
            customer_phone: b.customer_phone,
            customer_email: b.customer_email,
            reservation_date: b.date,
            reservation_time: b.time,
            locale: b.locale === 'zh' ? 'en' : b.locale,
        });
    };

    // === NEW MANUAL BOOKING FORM (§D) ===
    window.abSetNewSource = function (src) {
        abNewForm.source = src;
        document.querySelectorAll('#abNewSourceGrid .ab-choice-btn').forEach(btn => btn.classList.toggle('active', btn.dataset.src === src));
    };

    window.abSetNewLang = function (lang) {
        abNewForm.locale = lang;
        document.querySelectorAll('#abNewLangGroup .ab-lang-pill').forEach(btn => btn.classList.toggle('active', btn.dataset.lang === lang));
        const sel = document.getElementById('abNewLangOther');
        if (sel && ['fr', 'ja', 'ko', 'zh'].includes(lang)) sel.value = lang;
        else if (sel) sel.value = '';
    };

    window.abSuggestLangFromCode = function (code) {
        const m = {'+84':'vi', '+49':'de', '+7':'ru', '+33':'fr', '+82':'ko', '+81':'ja', '+86':'zh'};
        abSetNewLang(m[code] || 'en');
    };

    window.abStepParty = function (which, delta) {
        if (which === 'adults') {
            abNewForm.adults = Math.max(1, Math.min(100, abNewForm.adults + delta));
            document.getElementById('abNewAdultsVal').textContent = abNewForm.adults;
        } else {
            abNewForm.kids = Math.max(0, Math.min(50, abNewForm.kids + delta));
            document.getElementById('abNewKidsVal').textContent = abNewForm.kids;
        }
        abEvalDepositPreview();
    };

    window.abSetNewZone = function (zone) {
        abNewForm.zone = zone;
        abNewForm.assigned_table_id = 0;
        document.querySelectorAll('#abNewZoneGroup .ab-choice-btn').forEach(btn => btn.classList.toggle('active', btn.dataset.zone === zone));
        abRefreshNewFormDynamic();
    };

    window.abSelectNewFreeTable = function (tid) {
        abNewForm.assigned_table_id = (Number(abNewForm.assigned_table_id) === Number(tid)) ? 0 : Number(tid);
        abRenderNewFreeTables();
    };

    function abRenderNewFreeTables() {
        const list = document.getElementById('abNewFreeTablesList');
        const lbl = document.getElementById('abNewFreeTablesLabel');
        if (lbl) lbl.textContent = `Gán bàn ngay (không bắt buộc) — bàn trống lúc ${abNewForm.time}`;
        const arr = abNewForm.freeTables || [];
        list.innerHTML = arr.length > 0
            ? arr.slice(0, 8).map(t => `<button type="button" class="ab-table-chip ${Number(abNewForm.assigned_table_id) === Number(t.id) ? 'active' : ''}" onclick="abSelectNewFreeTable(${t.id})">${ESC(t.short)}</button>`).join('')
            : `<span style="font-size:12px;color:#8C8579;">Không còn bàn trống lúc ${ESC(abNewForm.time)}</span>`;
    }

    async function abEvalDepositPreview() {
        const res = await callCmsApi({
            action: 'reservation_eval_deposit',
            date: abNewForm.date,
            time: abNewForm.time,
            adults: abNewForm.adults,
        });
        const box = document.getElementById('abNewDepositBox');
        if (!box) return;
        const d = res.deposit || {};
        abNewForm.deposit = d;
        if (d.deposit_required && Number(d.deposit_amount || 0) > 0) {
            box.innerHTML = `🎄 <b>Ngày lễ (${ESC(d.deposit_reason || 'Sự kiện')}):</b> Tiền cọc yêu cầu <b>${fmtVnd(d.deposit_amount)}</b> (${abNewForm.adults} NL × ${fmtPlain(d.deposit_unit_amount)} ₫${abNewForm.kids > 0 ? ', ' + abNewForm.kids + ' TE miễn' : ''}) — mặc định <b>"chờ chuyển"</b>.`;
        } else {
            box.innerHTML = `Nếu chọn ngày lễ (24, 25, 31/12, 01/01 17:00–22:00): hiện ô <b>tiền cọc</b> theo quy định sự kiện, mặc định "chờ chuyển".`;
        }
    }

    window.abRefreshNewFormDynamic = async function () {
        abNewForm.date = document.getElementById('abNewDate')?.value || abState.today;
        abNewForm.time = document.getElementById('abNewTime')?.value || '18:30';
        const res = await callCmsApi({
            action: 'reservation_free_tables',
            date: abNewForm.date,
            time: abNewForm.time,
            zone: abNewForm.zone,
        });
        if (res.ok) {
            abNewForm.freeTables = res.tables || [];
            abRenderNewFreeTables();
        }
        abEvalDepositPreview();
    };

    window.abLookupReturningGuest = async function () {
        const raw = document.getElementById('abNewPhone')?.value?.trim() || '';
        const cc = document.getElementById('abNewPhoneCode')?.value || '+84';
        const hintEl = document.getElementById('abReturningGuestHint');
        if (!raw || raw.replace(/\D+/g, '').length < 7) {
            hintEl?.classList.add('d-none');
            return;
        }
        const phoneFull = raw.startsWith('+') ? raw : `${cc} ${raw.replace(/^0+/, '')}`;
        const res = await callCmsApi({ action: 'reservation_lookup_guest', phone: phoneFull });
        const g = res.guest || {};
        if (g.found && g.visits_count > 0) {
            hintEl.textContent = `✓ Khách cũ: đã đến ${g.visits_count} lần${g.last_visit_ddmm ? ' (lần cuối ' + g.last_visit_ddmm + ')' : ''}`;
            hintEl.classList.remove('d-none');
            const nameInput = document.getElementById('abNewName');
            if (nameInput && !nameInput.value.trim() && g.customer_name) nameInput.value = g.customer_name;
            if (g.locale) abSetNewLang(g.locale);
        } else {
            hintEl?.classList.add('d-none');
        }
    };

    window.abSubmitNewBooking = async function (openWa) {
        const name = document.getElementById('abNewName')?.value?.trim() || '';
        const phone = document.getElementById('abNewPhone')?.value?.trim() || '';
        if (!name || !phone) {
            alert('Vui lòng nhập đầy đủ Tên khách và Số điện thoại!');
            return;
        }
        const res = await callCmsApi({
            action: 'reservation_create_manual',
            source: abNewForm.source,
            customer_name: name,
            phone_country_code: document.getElementById('abNewPhoneCode')?.value || '+84',
            customer_phone: phone,
            customer_email: document.getElementById('abNewEmail')?.value?.trim() || '',
            locale: abNewForm.locale,
            reservation_date: document.getElementById('abNewDate')?.value || abState.today,
            reservation_time: document.getElementById('abNewTime')?.value || '18:30',
            adults: abNewForm.adults,
            kids: abNewForm.kids,
            preferred_zone: abNewForm.zone,
            assigned_table_id: abNewForm.assigned_table_id || 0,
            notes: document.getElementById('abNewNotes')?.value?.trim() || '',
        });
        if (!res.ok) {
            alert(res.message || 'Không thể lưu đặt bàn mới');
            return;
        }
        showCmsToast('✅ ' + res.message);
        const created = res.booking;
        if (openWa && created?.whatsapp_url) {
            callCmsApi({ action: 'log_whatsapp_opened', reservation_id: created.id });
            window.open(created.whatsapp_url, '_blank', 'noopener');
        }
        // Reset form and switch back to created date
        document.getElementById('abNewName').value = '';
        document.getElementById('abNewPhone').value = '';
        document.getElementById('abNewEmail').value = '';
        document.getElementById('abNewNotes').value = '';
        document.getElementById('abReturningGuestHint')?.classList.add('d-none');
        abNewForm.assigned_table_id = 0;

        abState.selected_date = created?.date || abNewForm.date;
        abSelectedId = created?.id || null;
        abOpenSubView('list');
        await abReloadData();
        if (abSelectedId && window.innerWidth >= 992) abOpenBooking(abSelectedId);
    };

    window.filterReservationsByCode = function (rawQuery, exactAndScroll) {
        const qNorm = String(rawQuery || '').replace(/^#+/, '').trim().toUpperCase();
        const banner = document.getElementById('resCodeFilterBanner');
        const bannerTxt = document.getElementById('resCodeFilterText');
        const si = document.getElementById('abSearchInput');
        if (!qNorm) {
            if (banner) banner.classList.add('d-none');
            abClearSearch();
            return;
        }
        if (banner) {
            banner.classList.remove('d-none');
            if (bannerTxt) bannerTxt.textContent = 'Đang lọc theo mã đơn #' + qNorm;
        }
        const match = Object.values(allBookingsPool()).find(b => String(b.code || '').toUpperCase() === qNorm);
        if (match) {
            if (exactAndScroll) abOpenBooking(match.id);
        } else {
            if (si) si.value = qNorm;
            abState.search = qNorm;
            abReloadData();
        }
    };

    // Init
    document.addEventListener('DOMContentLoaded', () => {
        abPopulateDateSelect('abNewDate', abState.selected_date || abState.today);
        abPopulateTimeSelect('abNewTime', '18:30');
        renderAll();
        const codeParam = (@json($initCode) || new URLSearchParams(window.location.search).get('code') || '').trim();
        if (codeParam) {
            window.filterReservationsByCode(codeParam, true);
        }
        if (@json($initView) === 'new') {
            abOpenSubView('new');
        }
    });
})();
</script>
@endsection
