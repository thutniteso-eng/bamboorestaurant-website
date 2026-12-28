@extends('bamboo.admin.layouts.master')

@section('content')
@php
    $vnToday = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
@endphp
<style>
    @import url('https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap');

    /* Neutralize default Bootstrap container padding on this mobile-first workspace */
    :root {
        --exp-bg: #F7F4EE;
        --exp-surface: #FFFFFF;
        --exp-surface-alt: #EFEAE1;
        --exp-ink: #1C2B2F;
        --exp-muted: #5B6B70;
        --exp-teal: #0E7C86;
        --exp-teal-dark: #095A61;
        --exp-teal-tint: #E3F2F3;
        --exp-green: #1B7F3B;
        --exp-green-tint: #E4F3E8;
        --exp-red: #B42318;
        --exp-red-tint: #FDECEA;
        --exp-amber: #8A4B00;
        --exp-amber-bg: #FFF4E0;
        --exp-amber-bd: #F3D29B;
        --exp-border: #DCD6CB;
        --exp-divider: #E6E1D8;
    }
    .exp-page {
        background: var(--exp-bg);
        color: var(--exp-ink);
        font-family: 'Be Vietnam Pro', system-ui, -apple-system, sans-serif;
        min-height: calc(100vh - 56px);
        padding-bottom: 92px;
        overflow-x: hidden;
    }

    .exp-shell {
        max-width: 1180px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding: 0 0 16px;
    }

    /* Header (matches AdminExpenseToday_390 & AdminExpenseReport_390) */
    .exp-header {
        padding: 12px 16px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .exp-menu-btn {
        width: 44px;
        height: 44px;
        min-width: 44px;
        min-height: 44px;
        border-radius: 12px;
        border: 1px solid var(--exp-border);
        background: var(--exp-surface);
        color: var(--exp-ink);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: none;
        cursor: pointer;
    }
    .exp-hdr-title-wrap { flex: 1 1 auto; min-width: 0; }
    .exp-hdr-eyebrow {
        font-size: 12px;
        font-weight: 600;
        color: var(--exp-teal);
        letter-spacing: 0.04em;
        line-height: 1.2;
    }
    .exp-hdr-title {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        line-height: 1.2;
        color: var(--exp-ink);
    }
    .exp-hdr-pill {
        min-height: 44px;
        padding: 0 12px;
        border-radius: 12px;
        border: 1px solid var(--exp-border);
        background: var(--exp-surface);
        color: var(--exp-ink);
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        flex: none;
        cursor: pointer;
    }

    /* Top 3 tabs */
    .exp-tabs {
        padding: 0 16px;
        display: flex;
        gap: 2px;
        border-bottom: 1px solid var(--exp-divider);
        background: transparent;
    }
    .exp-tab-btn {
        min-height: 44px;
        padding: 0 14px;
        border: none;
        border-bottom: 3px solid transparent;
        background: transparent;
        font-size: 15px;
        font-weight: 500;
        color: var(--exp-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        white-space: nowrap;
    }
    .exp-tab-btn.active {
        font-weight: 700;
        color: var(--exp-teal);
        border-bottom-color: var(--exp-teal);
    }

    /* Section paddings */
    .exp-px { padding: 0 16px; }

    /* KPI 3 cards (Tab Nhập) & 2 cards (Tab Báo cáo) */
    .exp-kpi-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .exp-kpi-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .exp-kpi-card {
        background: var(--exp-surface);
        border-radius: 14px;
        padding: 10px 12px;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 2px;
    }
    .exp-kpi-val {
        font-size: 17px;
        font-weight: 700;
        line-height: 1.25;
        color: var(--exp-ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .exp-kpi-val-lg { font-size: 20px; }
    .exp-kpi-sub {
        font-size: 11px;
        line-height: 1.3;
        color: var(--exp-muted);
    }
    .exp-kpi-lbl {
        font-size: 12px;
        color: var(--exp-muted);
        line-height: 1.25;
    }
    .exp-pos { color: var(--exp-green); }
    .exp-neg { color: var(--exp-red); }
    .exp-warn-ink { color: var(--exp-amber); }

    /* Dark Voice Block */
    .exp-voice-card {
        background: #1C2B2F;
        border-radius: 18px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        color: #FFFFFF;
    }
    .exp-mic-btn {
        width: 88px;
        height: 88px;
        min-width: 88px;
        min-height: 88px;
        border-radius: 44px;
        border: none;
        background: var(--exp-teal);
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 0 0 8px rgba(14, 124, 134, 0.25);
        cursor: pointer;
        transition: transform 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    .exp-mic-btn.is-recording {
        background: #D92D20;
        box-shadow: 0 0 0 12px rgba(217, 45, 32, 0.35);
        animation: expPulse 1.2s infinite ease-in-out;
    }
    @keyframes expPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    .exp-voice-title {
        font-size: 16px;
        font-weight: 700;
        text-align: center;
    }
    .exp-voice-ex {
        font-size: 13px;
        color: #C9D6D8;
        text-align: center;
        line-height: 1.45;
    }
    .exp-voice-input-row {
        width: 100%;
        display: flex;
        gap: 8px;
        align-items: center;
    }
    .exp-voice-input {
        flex: 1 1 auto;
        min-width: 0;
        height: 44px;
        border-radius: 12px;
        background: #2C3E43;
        border: 1px solid transparent;
        padding: 0 12px;
        font-size: 14px;
        color: #FFFFFF;
        outline: none;
    }
    .exp-voice-input::placeholder { color: #9FB3B6; }
    .exp-voice-input:focus { border-color: #38B2AC; }
    .exp-parse-btn {
        flex: none;
        min-height: 44px;
        padding: 0 14px;
        border-radius: 12px;
        border: none;
        background: var(--exp-teal);
        color: #FFFFFF;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }
    .exp-voice-status {
        width: 100%;
        border-radius: 10px;
        padding: 8px 12px;
        background: rgba(255, 255, 255, 0.1);
        font-size: 12.5px;
        color: #E2F1F3;
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .exp-voice-status.show { display: flex; }

    /* Recognized Items Card */
    .exp-rec-card {
        background: var(--exp-surface);
        border-radius: 16px;
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        border: 2px solid var(--exp-teal);
    }
    .exp-card-hdr {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 8px;
    }
    .exp-card-hdr b { font-size: 15px; font-weight: 700; }
    .exp-card-hdr span { font-size: 12px; color: var(--exp-muted); }

    .exp-row-btn {
        width: 100%;
        min-height: 48px;
        padding: 8px 0;
        border: none;
        border-bottom: 1px solid #EFEAE1;
        background: transparent;
        color: inherit;
        text-align: left;
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
    }
    .exp-row-btn:last-child { border-bottom: none; }
    .exp-row-main { flex: 1 1 auto; min-width: 0; }
    .exp-row-name { font-size: 14px; font-weight: 700; color: var(--exp-ink); display: block; }
    .exp-row-sub { font-size: 12px; color: var(--exp-muted); line-height: 1.35; }
    .exp-row-sub.is-spike { color: var(--exp-amber); font-weight: 500; }
    .exp-cat-pill {
        padding: 3px 8px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 500;
        white-space: nowrap;
        flex: none;
    }
    .exp-row-amt {
        font-size: 14px;
        font-weight: 700;
        white-space: nowrap;
        flex: none;
        color: var(--exp-ink);
    }

    .exp-rec-actions {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding-top: 2px;
    }
    @media (min-width: 480px) {
        .exp-rec-actions {
            display: grid;
            grid-template-columns: minmax(0, auto) minmax(0, 1fr);
        }
    }
    .exp-btn-outline {
        min-height: 44px;
        height: 44px;
        padding: 0 12px;
        border-radius: 12px;
        border: 1px solid var(--exp-border);
        background: var(--exp-surface);
        color: var(--exp-ink);
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        white-space: nowrap;
        min-width: 0;
    }
    .exp-btn-primary {
        width: 100%;
        min-height: 52px;
        height: auto;
        padding: 10px 14px;
        border-radius: 14px;
        border: none;
        background: var(--exp-teal);
        color: #FFFFFF;
        font-size: 15px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        white-space: normal;
        text-align: center;
        line-height: 1.25;
        min-width: 0;
        max-width: 100%;
    }
    .exp-btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }
    .exp-btn-danger-outline {
        min-height: 44px;
        padding: 0 14px;
        border-radius: 12px;
        border: 1px solid #F3B3AE;
        background: var(--exp-red-tint);
        color: var(--exp-red);
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    /* White cards & saved list */
    .exp-list-card {
        background: var(--exp-surface);
        border-radius: 16px;
        padding: 4px 14px;
    }
    .exp-card-block {
        background: var(--exp-surface);
        border-radius: 16px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    /* Report Filter Chips (>= 44px height) */
    .exp-chip-row {
        display: flex;
        gap: 6px;
        overflow-x: auto;
        flex-wrap: nowrap;
        scrollbar-width: none;
        padding-bottom: 2px;
    }
    .exp-chip-row::-webkit-scrollbar { display: none; }
    .exp-chip {
        min-height: 44px;
        height: 44px;
        padding: 0 10px;
        border-radius: 22px;
        background: var(--exp-surface);
        border: 1px solid var(--exp-border);
        color: var(--exp-ink);
        font-size: 13px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        flex: none;
        cursor: pointer;
    }
    .exp-chip.active {
        background: #1C2B2F;
        border-color: #1C2B2F;
        color: #FFFFFF;
        font-weight: 600;
    }
    .exp-chip.is-dashed {
        border-style: dashed;
        border-color: #C9C2B5;
        color: var(--exp-muted);
    }
    .exp-chip.is-dashed.active {
        border-style: solid;
        color: #FFFFFF;
    }

    /* Price alert banner */
    .exp-alert-banner {
        background: var(--exp-amber-bg);
        border: 1px solid var(--exp-amber-bd);
        border-radius: 14px;
        padding: 10px 14px;
        font-size: 14px;
        line-height: 1.45;
        color: #6B3A00;
    }

    /* Progress bars */
    .exp-bar-row { display: flex; flex-direction: column; gap: 4px; font-size: 13px; }
    .exp-bar-lbl { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
    .exp-bar-track { height: 8px; border-radius: 4px; background: var(--exp-surface-alt); overflow: hidden; }
    .exp-bar-fill { height: 8px; border-radius: 4px; background: var(--exp-teal); }

    /* Desktop 2-column grid at >=992px */
    .exp-grid-2col {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .exp-col {
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
    }
    @media (min-width: 992px) {
        .exp-page { padding-bottom: 32px; }
        .exp-header { padding: 16px 24px 0; }
        .exp-tabs { padding: 0 24px; }
        .exp-px { padding: 0 24px; }
        .exp-grid-2col {
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 16px;
            align-items: start;
        }
    }

    /* Forms & Selects (single arrow only, no native duplicate) */
    .exp-label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--exp-muted);
        margin-bottom: 4px;
    }
    .exp-input {
        width: 100%;
        min-height: 44px;
        padding: 8px 12px;
        border-radius: 12px;
        border: 1px solid var(--exp-border);
        background: #FFFFFF;
        color: var(--exp-ink);
        font-size: 14px;
        outline: none;
        box-sizing: border-box;
    }
    .exp-input:focus { border-color: var(--exp-teal); }
    .exp-select {
        width: 100%;
        min-height: 44px;
        padding: 8px 10px;
        border-radius: 12px;
        border: 1px solid var(--exp-border);
        background-color: #FFFFFF;
        color: var(--exp-ink);
        font-size: 14px;
        font-weight: 500;
        outline: none;
        box-sizing: border-box;
    }
    .exp-select:focus { border-color: var(--exp-teal); }

    /* Bottom Sheet Modal (always <= viewport height, internal scroll, above bottom nav) */
    .exp-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(16, 40, 26, 0.52);
        z-index: 2050;
        display: none;
        align-items: flex-end;
        justify-content: center;
    }
    .exp-backdrop.show { display: flex; }
    .exp-sheet {
        width: 100%;
        max-width: 520px;
        max-height: calc(100vh - 48px);
        background: var(--exp-surface);
        border-radius: 20px 20px 0 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 -8px 32px rgba(0, 0, 0, 0.18);
    }
    @media (min-width: 768px) {
        .exp-backdrop { align-items: center; padding: 16px; }
        .exp-sheet { border-radius: 20px; max-height: calc(100vh - 48px); }
    }
    .exp-sheet-handle {
        width: 40px;
        height: 4px;
        border-radius: 2px;
        background: #D6CFC2;
        margin: 10px auto 2px;
        flex: none;
    }
    .exp-sheet-hdr {
        padding: 10px 16px 12px;
        border-bottom: 1px solid var(--exp-divider);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex: none;
    }
    .exp-sheet-title { margin: 0; font-size: 16px; font-weight: 700; color: var(--exp-ink); }
    .exp-sheet-close {
        min-width: 44px;
        min-height: 44px;
        border-radius: 10px;
        border: 1px solid var(--exp-border);
        background: #FFFFFF;
        color: var(--exp-ink);
        font-size: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .exp-sheet-body {
        padding: 14px 16px;
        overflow-y: auto;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .exp-sheet-ftr {
        padding: 10px 16px 14px;
        border-top: 1px solid var(--exp-divider);
        display: flex;
        gap: 8px;
        flex: none;
        background: var(--exp-surface);
    }

    .exp-dot {
        width: 10px;
        height: 10px;
        border-radius: 5px;
        display: inline-block;
        flex: none;
    }
</style>

<div class="exp-page" id="expAppRoot">
    <div class="exp-shell">
        <!-- Header -->
        <header class="exp-header">
            <button type="button" class="exp-menu-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar" aria-label="Mở menu quản trị">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>
            <div class="exp-hdr-title-wrap">
                <div class="exp-hdr-eyebrow">CHI PHÍ &amp; KHO</div>
                <h1 class="exp-hdr-title">Chi phí</h1>
            </div>
            <button type="button" class="exp-hdr-pill" id="expHeaderActionBtn" onclick="expHandleHeaderAction()">
                <span id="expHeaderActionLabel">Hôm nay {{ date('d/m', strtotime($selectedExpenseDate ?? $vnToday)) }} ▾</span>
            </button>
        </header>

        <!-- 4-Tab Strip -->
        <nav class="exp-tabs" aria-label="Mục chi phí">
            <button type="button" class="exp-tab-btn {{ ($activeExpenseTab ?? 'nhap') === 'nhap' ? 'active' : '' }}" data-exp-tab="nhap" onclick="expSwitchTab('nhap')">Nhập</button>
            <button type="button" class="exp-tab-btn {{ ($activeExpenseTab ?? 'nhap') === 'baocao' ? 'active' : '' }}" data-exp-tab="baocao" onclick="expSwitchTab('baocao')">Báo cáo</button>
            <button type="button" class="exp-tab-btn {{ ($activeExpenseTab ?? 'nhap') === 'mathang' ? 'active' : '' }}" data-exp-tab="mathang" onclick="expSwitchTab('mathang')">Mặt hàng</button>
            <button type="button" class="exp-tab-btn {{ ($activeExpenseTab ?? 'nhap') === 'daxoa' ? 'active' : '' }}" data-exp-tab="daxoa" onclick="expSwitchTab('daxoa')">Đã xoá</button>
        </nav>

        <!-- TAB 1: NHẬP -->
        <section id="expTabNhap" class="exp-px {{ ($activeExpenseTab ?? 'nhap') === 'nhap' ? '' : 'd-none' }}" style="display:flex; flex-direction:column; gap:12px;">
            <!-- 3 KPI Cards -->
            <div class="exp-kpi-3" id="expTodayKpis"></div>

            <div class="exp-grid-2col">
                <!-- Left col (desktop): Voice block + Vừa nhận ra -->
                <div class="exp-col">
                    <!-- Dark Mic & Text Block -->
                    <div class="exp-voice-card">
                        <button type="button" class="exp-mic-btn" id="expMicBtn" onclick="expToggleVoice()" aria-label="Giữ để nói các khoản chi">
                            <svg aria-hidden="true" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round">
                                <rect x="9" y="3" width="6" height="11" rx="3"></rect>
                                <path d="M5 11a7 7 0 0 0 14 0M12 18v3"></path>
                            </svg>
                        </button>
                        <div class="exp-voice-title" id="expMicTitle">Giữ để nói các khoản chi</div>
                        <div class="exp-voice-ex" id="expMicExample">Ví dụ: "3 thùng Tiger 1 triệu 50, rau 250 nghìn, 5 ký tôm 900 nghìn"</div>
                        <div class="exp-voice-status" id="expVoiceStatusBar">
                            <span id="expVoiceStatusText">Đang nghe tiếng Việt… chạm micro để dừng</span>
                            <button type="button" class="btn btn-sm btn-light fw-bold" style="min-height:44px; padding:0 14px;" onclick="expToggleVoice()">Dừng</button>
                        </div>
                        <div class="exp-voice-input-row">
                            <input type="text" class="exp-voice-input" id="expVoiceInput" placeholder="hoặc gõ ở đây…" autocomplete="off">
                            <button type="button" class="exp-parse-btn" id="expParseBtn" onclick="expParseInput()">Phân tích</button>
                        </div>
                    </div>

                    <!-- Recognized Items Card -->
                    <div class="exp-rec-card d-none" id="expRecognizedCard">
                        <div class="exp-card-hdr">
                            <b id="expRecognizedTitle">Vừa nhận ra 0 khoản</b>
                            <span>chạm để sửa</span>
                        </div>
                        <div id="expRecognizedRows"></div>
                        <div class="exp-rec-actions">
                            <button type="button" class="exp-btn-outline" id="expAddDraftRowBtn" onclick="expOpenDraftSheet(-1)">+ Thêm dòng</button>
                            <button type="button" class="exp-btn-primary" id="expSaveBatchBtn" onclick="expSubmitBatch()">Lưu 0 khoản · 0 ₫</button>
                        </div>
                    </div>
                </div>

                <!-- Right col (desktop): Saved items today -->
                <div class="exp-col">
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <div class="exp-card-hdr">
                            <b id="expSavedHeading">Đã lưu hôm nay</b>
                            <span id="expSavedTotalMeta">0 khoản · 0 ₫</span>
                        </div>
                        <div class="exp-list-card" id="expSavedList"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: BÁO CÁO -->
        <section id="expTabBaocao" class="exp-px {{ ($activeExpenseTab ?? 'nhap') === 'baocao' ? '' : 'd-none' }}" style="display:flex; flex-direction:column; gap:12px;">
            <!-- Filter Chips Row -->
            <div class="exp-chip-row" id="expReportChips">
                <button type="button" class="exp-chip" data-preset="7d" onclick="expLoadReportPreset('7d')">7 ngày</button>
                <button type="button" class="exp-chip active" data-preset="this_month" onclick="expLoadReportPreset('this_month')">Tháng {{ (int) date('n', strtotime($vnToday)) }}</button>
                <button type="button" class="exp-chip" data-preset="prev_month" onclick="expLoadReportPreset('prev_month')">Tháng {{ (int) now()->timezone('Asia/Ho_Chi_Minh')->subMonthNoOverflow()->format('n') }}</button>
                <button type="button" class="exp-chip is-dashed" data-preset="custom" onclick="expOpenCustomRangeSheet()">Chọn ngày</button>
            </div>

            <!-- 2 KPI cards -->
            <div class="exp-kpi-2" id="expReportKpis"></div>

            <!-- Alert banner for rising items -->
            <div class="exp-alert-banner d-none" id="expReportPriceAlert"></div>

            <div class="exp-grid-2col">
                <div class="exp-col">
                    <!-- Theo nhóm -->
                    <div class="exp-card-block">
                        <b style="font-size:15px;">Theo nhóm</b>
                        <div id="expReportByCategory" style="display:flex; flex-direction:column; gap:8px;"></div>
                    </div>

                    <!-- Mặt hàng mua nhiều -->
                    <div class="exp-list-card" style="padding:4px 14px;">
                        <div class="exp-card-hdr" style="min-height:40px; align-items:center;">
                            <b>Mặt hàng mua nhiều</b>
                            <span>đã gộp trùng tên</span>
                        </div>
                        <div id="expReportByItem"></div>
                    </div>
                </div>

                <div class="exp-col">
                    <!-- Từng ngày (red missing days) -->
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <div class="exp-card-hdr">
                            <b>Từng ngày</b>
                            <span id="expReportDaysMeta"></span>
                        </div>
                        <div class="exp-list-card" id="expReportByDay"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 3: MẶT HÀNG -->
        <section id="expTabMathang" class="exp-px {{ ($activeExpenseTab ?? 'nhap') === 'mathang' ? '' : 'd-none' }}" style="display:flex; flex-direction:column; gap:12px;">
            <div class="exp-grid-2col">
                <div class="exp-col">
                    <!-- Danh mục chi phí -->
                    <div class="exp-card-block">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <div>
                                <b style="font-size:15px;">Danh mục chi phí</b>
                                <div style="font-size:12px; color:var(--exp-muted);">Chạm danh mục để sửa tên &amp; từ khoá nhận diện</div>
                            </div>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="exp-btn-outline" onclick="expOpenMergeCategorySheet()">Gộp</button>
                                <button type="button" class="exp-btn-outline" style="background:var(--exp-teal); color:#FFFFFF; border-color:var(--exp-teal);" onclick="expOpenCategorySheet(0)">+ Thêm</button>
                            </div>
                        </div>
                        <div id="expCatalogCategories"></div>
                    </div>

                    <!-- Từ điển mặt hàng chuẩn hóa -->
                    <div class="exp-card-block">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <div>
                                <b style="font-size:15px;">Từ điển mặt hàng đã học</b>
                                <div style="font-size:12px; color:var(--exp-muted);">Chuẩn hoá tên trùng &amp; phân biệt thương hiệu</div>
                            </div>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="exp-btn-outline" onclick="expOpenMergeItemSheet()">Gộp</button>
                                <button type="button" class="exp-btn-outline" style="background:var(--exp-teal-tint); color:var(--exp-teal-dark); border-color:var(--exp-teal);" onclick="expOpenCanonicalItemSheet(0)">+ Thêm</button>
                            </div>
                        </div>
                        <input type="text" class="exp-input" id="expCanonSearchInput" placeholder="Tìm nhanh mặt hàng (vd: Tôm, Tiger, Rau)…" oninput="expRenderCatalogTab()">
                        <div id="expCatalogItems"></div>
                    </div>
                </div>

                <div class="exp-col">
                    <!-- Lịch sử kiểm toán -->
                    <div class="exp-card-block">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                            <div>
                                <b style="font-size:15px;">Lịch sử thay đổi (Audit Log)</b>
                                <div style="font-size:12px; color:var(--exp-muted);">Lưu vết tạo mới, sửa, xoá và gộp</div>
                            </div>
                            <button type="button" class="exp-btn-outline" onclick="expLoadAuditLogs(true)">Tải lại</button>
                        </div>
                        <div id="expAuditLogsList"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 4: ĐÃ XOÁ -->
        <section id="expTabDaxoa" class="exp-px {{ ($activeExpenseTab ?? 'nhap') === 'daxoa' ? '' : 'd-none' }}" style="display:flex; flex-direction:column; gap:12px;">
            <div class="exp-chips-row" id="expDelChipsRow">
                <button type="button" class="exp-chip" data-preset="today" onclick="expSetDeletedPeriod('today')">Hôm nay</button>
                <button type="button" class="exp-chip" data-preset="yesterday" onclick="expSetDeletedPeriod('yesterday')">Hôm qua</button>
                <button type="button" class="exp-chip" data-preset="7d" onclick="expSetDeletedPeriod('7d')">7 ngày</button>
                <button type="button" class="exp-chip active" data-preset="this_month" onclick="expSetDeletedPeriod('this_month')">Tháng này</button>
                <button type="button" class="exp-chip" data-preset="last_month" onclick="expSetDeletedPeriod('last_month')">Tháng trước</button>
                <button type="button" class="exp-chip is-dashed" data-preset="custom" onclick="expOpenDeletedDateSheet()">Chọn ngày</button>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                <div style="font-size:13px; color:var(--exp-muted); line-height:1.3;" id="expDelSummary">
                    Tháng này · 0 phiếu đã xoá<br><b style="font-size:16px; color:var(--exp-ink);">0 ₫</b>
                </div>
                <select class="exp-select" id="expDelPersonSelect" style="width:auto; min-width:150px;" onchange="expSetDeletedPerson(this.value)" aria-label="Người xoá">
                    <option value="all">Mọi người xoá</option>
                </select>
            </div>

            <div id="expDeletedList"></div>

            <div style="font-size:12px; line-height:1.45; color:#78350F; background:#FEF3C7; border-radius:10px; padding:9px 11px;">
                Phiếu đã xoá không tính vào báo cáo chi phí. Chạm một phiếu để xem đủ nội dung và ảnh hoá đơn.
            </div>
        </section>
    </div>
</div>
@endsection

@section('modals')
<!-- Shared Bottom Sheet Modal (rendered in body root above mobile bottom nav) -->
<div class="exp-backdrop" id="expSheetBackdrop" onclick="if(event.target===this) expCloseSheet()">
    <div class="exp-sheet" id="expSheet" role="dialog" aria-modal="true" aria-labelledby="expSheetTitle">
        <div class="exp-sheet-handle"></div>
        <div class="exp-sheet-hdr">
            <h2 class="exp-sheet-title" id="expSheetTitle">Chi tiết</h2>
            <button type="button" class="exp-sheet-close" onclick="expCloseSheet()" aria-label="Đóng">✕</button>
        </div>
        <div class="exp-sheet-body" id="expSheetBody"></div>
        <div class="exp-sheet-ftr" id="expSheetFooter"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const TODAY_VN = @json($vnToday);
    const CURRENT_MONTH = @json($currentMonth ?? date('Y-m'));
    const PREV_MONTH = @json(now()->timezone('Asia/Ho_Chi_Minh')->subMonthNoOverflow()->format('Y-m'));

    let state = {
        tab: @json($activeExpenseTab ?? 'nhap'),
        selectedDate: @json($selectedExpenseDate ?? $vnToday),
        categories: @json($expenseCategories ?? []),
        canonicalItems: @json($canonicalItems ?? []),
        dailyReport: @json($initialDailyReport ?? []),
        monthlyReport: @json($initialMonthlyReport ?? []),
        lastPricesMap: @json($lastPricesMap ?? ['by_cid' => [], 'by_key' => []]),
        auditLogs: @json($initialExpenseLogs ?? []),
        draftItems: [],
        reportPreset: 'this_month',
        customRange: { start: '', end: '' },
        isRecording: false,
        recognizer: null,
        interimPrefix: '',
    };

    const VN_MONTHS = ['Tháng 1','Tháng 2','Tháng 3','Tháng 4','Tháng 5','Tháng 6','Tháng 7','Tháng 8','Tháng 9','Tháng 10','Tháng 11','Tháng 12'];

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function apiHeaders(isJson = true) {
        const h = {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        };
        if (isJson) h['Content-Type'] = 'application/json';
        return h;
    }

    async function apiFetch(url, options = {}) {
        const opts = Object.assign({ credentials: 'same-origin' }, options);
        opts.headers = Object.assign(apiHeaders(opts.method && opts.method !== 'GET'), opts.headers || {});
        const res = await fetch(url, opts);
        const data = await res.json().catch(() => ({}));
        if (!res.ok && !data.message) {
            throw new Error('HTTP ' + res.status);
        }
        return { ok: res.ok, status: res.status, data };
    }

    function toast(msg, type = 'dark') {
        const el = document.getElementById('portalToast');
        const msgEl = document.getElementById('portalToastMsg');
        if (!el || !msgEl) return;
        msgEl.textContent = msg;
        el.className = 'toast align-items-center border-0 rounded-3 shadow mt-2 ' + (type === 'error' ? 'bg-danger text-white' : (type === 'success' ? 'bg-success text-white' : 'text-bg-dark'));
        bootstrap.Toast.getOrCreateInstance(el, { delay: 3200 }).show();
    }

    function fmtNum(n) {
        return Math.round(Number(n) || 0).toLocaleString('vi-VN');
    }

    function fmtShort(n) {
        const v = Number(n) || 0;
        const abs = Math.abs(v);
        const sign = v < 0 ? '-' : '';
        if (abs >= 1000000) {
            const tr = abs / 1000000;
            const dec = tr >= 100 ? 0 : (tr >= 10 ? 1 : 2);
            const str = tr.toFixed(dec).replace(/\.?0+$/, '').replace('.', ',');
            return `${sign}${str} tr`;
        }
        if (abs >= 1000) {
            return `${sign}${Math.round(abs / 1000)}k`;
        }
        return `${fmtNum(v)} đ`;
    }

    function fmtSignedShort(n) {
        const v = Number(n) || 0;
        if (v > 0) return '+' + fmtShort(v);
        return fmtShort(v);
    }

    function fmtQtyUnit(q, unit) {
        const num = Number(q) || 0;
        const qStr = Number.isInteger(num) ? String(num) : String(Number(num.toFixed(2)));
        return `${qStr} ${unit || 'khoản'}`;
    }

    function normKey(str) {
        return String(str || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'D')
            .toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    }

    function catBadgeStyle(catName, catColor) {
        const n = normKey(catName);
        if (n.includes('hai san')) return 'background:#FDECEA; color:#B42318;';
        if (n.includes('bia') || n.includes('nuoc')) return 'background:#E3F2F3; color:#095A61;';
        if (n.includes('rau')) return 'background:#E4F3E8; color:#1B6B34;';
        if (n.includes('thit') || n.includes('thuc pham')) return 'background:#FFF4E0; color:#8A4B00;';
        return `background:#EFEAE1; color:#1C2B2F;`;
    }

    function fmtDm(ymd) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '--/--';
        const [, m, d] = ymd.split('-');
        return `${d}/${m}`;
    }

    function vnDateTitleLabel(ymd) {
        if (ymd === TODAY_VN) return `Hôm nay ${fmtDm(ymd)}`;
        const dYesterday = new Date(TODAY_VN + 'T00:00:00');
        dYesterday.setDate(dYesterday.getDate() - 1);
        const yStr = dYesterday.toISOString().slice(0, 10);
        if (ymd === yStr) return `Hôm qua ${fmtDm(ymd)}`;
        return fmtDm(ymd);
    }

    function computeItemSpike(item) {
        const unit = String(item.unit || 'khoản');
        const uPrice = Number(item.unit_price) || 0;
        if (unit === 'khoản' || uPrice <= 0) {
            return { flag: false, pct: null, label: null };
        }
        let ref = null;
        const cid = Number(item.canonical_item_id || 0);
        const k = normKey(item.item_name || '');
        if (cid > 0 && state.lastPricesMap?.by_cid?.[cid]) {
            ref = state.lastPricesMap.by_cid[cid];
        } else if (k && state.lastPricesMap?.by_key?.[k]) {
            ref = state.lastPricesMap.by_key[k];
        }
        if (!ref || !(Number(ref.unit_price) > 0)) {
            if (item.price_increase_flag && item.price_change_percent > 5) {
                return { flag: true, pct: item.price_change_percent, label: item.price_increase_label || `▲ ${Math.round(item.price_change_percent)}% so với lần trước` };
            }
            return { flag: false, pct: null, label: null };
        }
        const pct = ((uPrice - Number(ref.unit_price)) / Number(ref.unit_price)) * 100;
        const rounded = Math.round(pct * 10) / 10;
        if (rounded > 5) {
            return { flag: true, pct: rounded, label: `▲ ${Math.round(rounded)}% so với lần trước` };
        }
        return { flag: false, pct: rounded, label: null };
    }

    /* ==================== TAB & HEADER ==================== */
    function renderHeaderAction() {
        const lbl = document.getElementById('expHeaderActionLabel');
        if (!lbl) return;
        if (state.tab === 'baocao' || state.tab === 'daxoa') {
            lbl.textContent = 'Xuất Excel';
        } else {
            lbl.textContent = vnDateTitleLabel(state.selectedDate) + ' ▾';
        }
    }

    window.expHandleHeaderAction = function () {
        if (state.tab === 'baocao') {
            expOpenExportSheet();
        } else if (state.tab === 'daxoa') {
            expDownloadDeletedExport();
        } else {
            expOpenDatePickerSheet();
        }
    };

    window.expSwitchTab = function (tabName) {
        if (!['nhap', 'baocao', 'mathang', 'daxoa'].includes(tabName)) tabName = 'nhap';
        state.tab = tabName;

        document.querySelectorAll('.exp-tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.expTab === tabName);
        });
        document.getElementById('expTabNhap').classList.toggle('d-none', tabName !== 'nhap');
        document.getElementById('expTabBaocao').classList.toggle('d-none', tabName !== 'baocao');
        document.getElementById('expTabMathang').classList.toggle('d-none', tabName !== 'mathang');
        document.getElementById('expTabDaxoa').classList.toggle('d-none', tabName !== 'daxoa');

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url.toString());

        renderHeaderAction();

        if (tabName === 'baocao') {
            expRenderReportTab();
        } else if (tabName === 'mathang') {
            expRenderCatalogTab();
            expLoadAuditLogs(false);
        } else if (tabName === 'daxoa') {
            expEnsureDeletedLoaded();
        } else {
            expRenderNhapTab();
        }
    };

    /* ==================== TAB 1: NHẬP ==================== */
    function renderTodayKpis() {
        const s = state.dailyReport?.summary || {};
        const dayTotal = Number(s.total_spent || 0);
        const txCount = Number(s.transactions_count || 0);
        const mtdTotal = Number(s.mtd_spent ?? (state.monthlyReport?.summary?.total_spent || dayTotal));
        const mtdMonth = Number(s.mtd_month_num || Number(state.selectedDate.slice(5, 7)));
        const showNet = s.revenue_real !== undefined; // the server sends income to the owner only
        const net = Number(s.net_thu_chi || 0);
        const dayWord = state.selectedDate === TODAY_VN ? 'chi hôm nay' : ('chi ' + fmtDm(state.selectedDate));
        const netWord = state.selectedDate === TODAY_VN ? 'thu – chi hôm nay' : ('thu – chi ' + fmtDm(state.selectedDate));
        const netCls = net >= 0 ? 'exp-pos' : 'exp-neg';

        document.getElementById('expTodayKpis').innerHTML = `
            <div class="exp-kpi-card">
                <b class="exp-kpi-val">${esc(dayTotal > 0 ? fmtShort(dayTotal) : '0 đ')}</b>
                <div class="exp-kpi-sub">${esc(dayWord)} · ${txCount} khoản</div>
            </div>
            <div class="exp-kpi-card">
                <b class="exp-kpi-val">${esc(mtdTotal > 0 ? fmtShort(mtdTotal) : '0 đ')}</b>
                <div class="exp-kpi-sub">tháng ${mtdMonth} tới nay</div>
            </div>
            ${showNet ? `<div class="exp-kpi-card">
                <b class="exp-kpi-val ${netCls}">${esc(fmtSignedShort(net))}</b>
                <div class="exp-kpi-sub">${esc(netWord)}</div>
            </div>` : ''}
        `;
    }

    function renderRecognizedItems() {
        const card = document.getElementById('expRecognizedCard');
        const rowsEl = document.getElementById('expRecognizedRows');
        const titleEl = document.getElementById('expRecognizedTitle');
        const saveBtn = document.getElementById('expSaveBatchBtn');

        if (!state.draftItems || state.draftItems.length === 0) {
            card.classList.add('d-none');
            return;
        }
        card.classList.remove('d-none');

        let sum = 0;
        rowsEl.innerHTML = state.draftItems.map((it, idx) => {
            const total = Number(it.total_amount) || 0;
            sum += total;
            const qty = Number(it.quantity) || 1;
            const unit = it.unit || 'khoản';
            const uPrice = Number(it.unit_price) || 0;
            const spike = computeItemSpike(it);
            const cat = state.categories.find(c => Number(c.id) === Number(it.category_id));
            const catName = it.category_name || cat?.name || 'Chi phí khác';
            let subText = unit === 'khoản'
                ? fmtQtyUnit(qty, unit)
                : `${fmtQtyUnit(qty, unit)} · ${fmtNum(uPrice)}/${unit}`;
            if (spike.flag && spike.label) {
                subText += ` · ${spike.label}`;
            }

            return `
                <button type="button" class="exp-row-btn" onclick="expOpenDraftSheet(${idx})">
                    <div class="exp-row-main">
                        <b class="exp-row-name">${esc(it.item_name)}</b>
                        <div class="exp-row-sub ${spike.flag ? 'is-spike' : ''}">${esc(subText)}</div>
                    </div>
                    <span class="exp-cat-pill" style="${catBadgeStyle(catName)}">${esc(catName)}</span>
                    <b class="exp-row-amt">${esc(fmtNum(total))}</b>
                </button>
            `;
        }).join('');

        titleEl.textContent = `Vừa nhận ra ${state.draftItems.length} khoản`;
        saveBtn.textContent = `Lưu ${state.draftItems.length} khoản · ${fmtNum(sum)} ₫`;
    }

    function renderSavedList() {
        const rep = state.dailyReport || {};
        const txs = rep.transactions || [];
        const total = Number(rep.summary?.total_spent || 0);
        const heading = state.selectedDate === TODAY_VN ? 'Đã lưu hôm nay' : ('Đã lưu ngày ' + fmtDm(state.selectedDate));
        document.getElementById('expSavedHeading').textContent = heading;
        document.getElementById('expSavedTotalMeta').textContent = `${txs.length} khoản · ${fmtNum(total)} ₫`;

        const listEl = document.getElementById('expSavedList');
        if (txs.length === 0) {
            listEl.innerHTML = `<div style="padding:18px 0; text-align:center; font-size:13.5px; color:var(--exp-muted);">Chưa có khoản chi nào trong ngày này.</div>`;
            return;
        }
        listEl.innerHTML = txs.map(tx => `
            <button type="button" class="exp-row-btn" onclick="expOpenSavedTxSheet(${Number(tx.id)})">
                <div class="exp-row-main" style="font-size:14px;">
                    <span>${esc(tx.expense_time || '--:--')} · <b>${esc(tx.item_name)}</b> <span style="color:var(--exp-muted);">· ${esc(fmtQtyUnit(tx.quantity, tx.unit))}</span></span>
                </div>
                <b class="exp-row-amt">${esc(fmtNum(tx.total_amount))} ›</b>
            </button>
        `).join('');
    }

    function expRenderNhapTab() {
        renderHeaderAction();
        renderTodayKpis();
        renderRecognizedItems();
        renderSavedList();
    }

    /* Voice capture + fallback */
    window.expToggleVoice = function () {
        const micBtn = document.getElementById('expMicBtn');
        const micTitle = document.getElementById('expMicTitle');
        const bar = document.getElementById('expVoiceStatusBar');
        const barTxt = document.getElementById('expVoiceStatusText');
        const input = document.getElementById('expVoiceInput');
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;

        if (state.isRecording) {
            state.isRecording = false;
            micBtn.classList.remove('is-recording');
            micTitle.textContent = 'Giữ để nói các khoản chi';
            bar.classList.remove('show');
            if (state.recognizer) {
                try { state.recognizer.stop(); } catch (e) {}
                state.recognizer = null;
            }
            if (input.value.trim() !== '') {
                expParseInput();
            }
            return;
        }

        state.isRecording = true;
        state.interimPrefix = input.value.trim();
        micBtn.classList.add('is-recording');
        micTitle.textContent = 'Đang ghi âm… chạm để dừng';
        bar.classList.add('show');

        if (!SR) {
            barTxt.textContent = 'Đang lắng nghe… đọc trực tiếp bàn phím hoặc gõ bên dưới';
            input.focus();
            return;
        }

        barTxt.textContent = 'Đang nghe tiếng Việt… nói tên món + số tiền';
        const rec = new SR();
        rec.lang = 'vi-VN';
        rec.continuous = true;
        rec.interimResults = true;
        rec.onresult = (ev) => {
            let finalPart = '';
            let interimPart = '';
            for (let i = ev.resultIndex; i < ev.results.length; i++) {
                const tr = ev.results[i][0].transcript;
                if (ev.results[i].isFinal) finalPart += tr + ', ';
                else interimPart += tr;
            }
            if (finalPart) {
                state.interimPrefix = (state.interimPrefix ? state.interimPrefix + ', ' : '') + finalPart.trim();
            }
            input.value = (state.interimPrefix + ' ' + interimPart).trim();
        };
        rec.onerror = () => {
            barTxt.textContent = 'Chạm giữ micro hoặc gõ khoản chi vào ô bên dưới';
        };
        rec.onend = () => {
            if (state.isRecording) {
                state.isRecording = false;
                micBtn.classList.remove('is-recording');
                micTitle.textContent = 'Giữ để nói các khoản chi';
                bar.classList.remove('show');
            }
        };
        state.recognizer = rec;
        try { rec.start(); } catch (e) {}
    };

    window.expParseInput = async function () {
        const input = document.getElementById('expVoiceInput');
        const transcript = (input.value || '').trim();
        if (!transcript) {
            toast('Vui lòng nói hoặc gõ nội dung chi tiêu trước khi phân tích.', 'error');
            input.focus();
            return;
        }
        const btn = document.getElementById('expParseBtn');
        btn.disabled = true;
        btn.textContent = 'Đang tách…';
        try {
            const { ok, data } = await apiFetch('/bamboo/api/expenses/voice-parse', {
                method: 'POST',
                body: JSON.stringify({ transcript, expense_date: state.selectedDate }),
            });
            if (data.last_prices_map) state.lastPricesMap = data.last_prices_map;
            if (data.canonical_items) state.canonicalItems = data.canonical_items;
            if (ok && Array.isArray(data.items) && data.items.length > 0) {
                state.draftItems = data.items;
                if (data.expense_date && data.expense_date !== state.selectedDate) {
                    state.selectedDate = data.expense_date;
                    await expLoadDailyDate(state.selectedDate, true);
                }
                renderRecognizedItems();
                document.getElementById('expRecognizedCard')?.scrollIntoView({ block: 'nearest' });
                toast(data.message || `Đã nhận diện ${data.items.length} khoản chi.`, 'success');
            } else {
                toast(data.message || 'Chưa nhận diện được khoản chi nào.', 'error');
            }
        } catch (err) {
            toast('Lỗi kết nối khi phân tích khoản chi.', 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Phân tích';
        }
    };

    document.getElementById('expVoiceInput')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            expParseInput();
        }
    });

    /* Sheet: Edit Draft Item (-1 = add new) */
    window.expOpenDraftSheet = function (idx) {
        const isNew = idx < 0;
        const defaultCatId = Number(state.categories[0]?.id || 1);
        const it = isNew
            ? { item_name: '', quantity: 1, unit: 'kg', unit_price: 0, total_amount: 0, category_id: defaultCatId }
            : Object.assign({}, state.draftItems[idx]);

        const unitOpts = ['kg', 'thùng', 'lần', 'bình', 'bao', 'chai', 'lon', 'hộp', 'gói', 'lít', 'con', 'khoản'];
        const catOpts = state.categories.map(c =>
            `<option value="${c.id}" ${Number(c.id) === Number(it.category_id) ? 'selected' : ''}>${esc(c.name)}</option>`
        ).join('');

        document.getElementById('expSheetTitle').textContent = isNew ? 'Thêm khoản chi' : `Sửa: ${it.item_name || 'Khoản chi'}`;
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <label class="exp-label" for="shDraftName">Tên mặt hàng</label>
                <input type="text" class="exp-input" id="shDraftName" value="${esc(it.item_name)}" placeholder="VD: Tôm sú, Bia Tiger…">
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:8px;">
                <div>
                    <label class="exp-label" for="shDraftQty">Số lượng</label>
                    <input type="number" step="0.01" class="exp-input" id="shDraftQty" value="${Number(it.quantity) || 1}" oninput="expSyncDraftAmount('qty')">
                </div>
                <div>
                    <label class="exp-label" for="shDraftUnit">Đơn vị</label>
                    <select class="exp-select" id="shDraftUnit">
                        ${unitOpts.map(u => `<option value="${esc(u)}" ${u === it.unit ? 'selected' : ''}>${esc(u)}</option>`).join('')}
                    </select>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:8px;">
                <div>
                    <label class="exp-label" for="shDraftUnitPrice">Đơn giá (đ)</label>
                    <input type="number" class="exp-input" id="shDraftUnitPrice" value="${Math.round(Number(it.unit_price) || 0)}" oninput="expSyncDraftAmount('unit')">
                </div>
                <div>
                    <label class="exp-label" for="shDraftTotal">Thành tiền (đ)</label>
                    <input type="number" class="exp-input" id="shDraftTotal" value="${Math.round(Number(it.total_amount) || 0)}" oninput="expSyncDraftAmount('total')">
                </div>
            </div>
            <div>
                <label class="exp-label" for="shDraftCat">Nhóm chi phí</label>
                <select class="exp-select" id="shDraftCat">${catOpts}</select>
            </div>
            <div id="shDraftSpikeBox"></div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            ${!isNew ? `<button type="button" class="exp-btn-danger-outline" onclick="expRemoveDraftRow(${idx})">Xoá dòng</button>` : ''}
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expSaveDraftRow(${idx})">Xong</button>
        `;
        expOpenSheet();
        expRefreshDraftSpikePreview();
    };

    window.expSyncDraftAmount = function (mode) {
        const q = Math.max(0.01, parseFloat(document.getElementById('shDraftQty')?.value || '1') || 1);
        const upEl = document.getElementById('shDraftUnitPrice');
        const totEl = document.getElementById('shDraftTotal');
        if (mode === 'total') {
            const tot = parseFloat(totEl.value || '0') || 0;
            upEl.value = Math.round(tot / q);
        } else {
            const up = parseFloat(upEl.value || '0') || 0;
            totEl.value = Math.round(up * q);
        }
        expRefreshDraftSpikePreview();
    };

    function expRefreshDraftSpikePreview() {
        const box = document.getElementById('shDraftSpikeBox');
        if (!box) return;
        const name = document.getElementById('shDraftName')?.value || '';
        const unit = document.getElementById('shDraftUnit')?.value || 'kg';
        const uPrice = parseFloat(document.getElementById('shDraftUnitPrice')?.value || '0') || 0;
        const spike = computeItemSpike({ item_name: name, unit, unit_price: uPrice });
        if (spike.flag) {
            box.innerHTML = `<div class="exp-alert-banner">${esc(spike.label)}</div>`;
        } else {
            box.innerHTML = '';
        }
    }

    window.expRemoveDraftRow = function (idx) {
        state.draftItems.splice(idx, 1);
        expCloseSheet();
        renderRecognizedItems();
    };

    window.expSaveDraftRow = function (idx) {
        const name = (document.getElementById('shDraftName')?.value || '').trim();
        if (!name) { toast('Vui lòng nhập tên mặt hàng.', 'error'); return; }
        const qty = Math.max(0.01, parseFloat(document.getElementById('shDraftQty')?.value || '1') || 1);
        const unit = document.getElementById('shDraftUnit')?.value || 'khoản';
        const unitPrice = parseFloat(document.getElementById('shDraftUnitPrice')?.value || '0') || 0;
        const total = parseFloat(document.getElementById('shDraftTotal')?.value || '0') || Math.round(qty * unitPrice);
        if (total <= 0) { toast('Thành tiền phải lớn hơn 0 đ.', 'error'); return; }
        const catId = Number(document.getElementById('shDraftCat')?.value || 1);
        const catObj = state.categories.find(c => Number(c.id) === catId);

        const base = idx >= 0 ? Object.assign({}, state.draftItems[idx]) : {};
        Object.assign(base, {
            item_name: name,
            quantity: qty,
            unit,
            unit_price: qty > 0 ? Math.round(total / qty) : total,
            total_amount: Math.round(total),
            category_id: catId,
            category_name: catObj ? catObj.name : (base.category_name || 'Chi phí khác'),
            expense_date: state.selectedDate,
        });
        if (idx >= 0) state.draftItems[idx] = base;
        else state.draftItems.push(base);

        if (state.draftItems.length > 0 && document.getElementById('expRecognizedCard').classList.contains('d-none')) {
            document.getElementById('expRecognizedCard').classList.remove('d-none');
        }
        expCloseSheet();
        renderRecognizedItems();
    };

    /* Batch store */
    window.expSubmitBatch = async function () {
        if (!state.draftItems || state.draftItems.length === 0) return;
        const btn = document.getElementById('expSaveBatchBtn');
        btn.disabled = true;
        btn.textContent = 'Đang lưu…';

        const payloadItems = state.draftItems.map((it, idx) => Object.assign({}, it, {
            expense_date: state.selectedDate,
            input_source: (document.getElementById('expVoiceInput')?.value || '').trim() ? 'voice' : 'keyboard',
            raw_transcript: document.getElementById('expVoiceInput')?.value || '',
            client_expense_uuid: it.client_expense_uuid || (`exp-${Date.now()}-${idx}-${Math.random().toString(36).slice(2, 7)}`),
        }));

        try {
            const { ok, data } = await apiFetch('/bamboo/api/expenses/batch-store', {
                method: 'POST',
                body: JSON.stringify({ items: payloadItems }),
            });
            if (ok && data.ok) {
                state.draftItems = [];
                document.getElementById('expVoiceInput').value = '';
                if (data.daily_report) state.dailyReport = data.daily_report;
                if (data.canonical_items) state.canonicalItems = data.canonical_items;
                if (data.last_prices_map) state.lastPricesMap = data.last_prices_map;
                expRenderNhapTab();
                expRefreshMonthlyInBackground();
                toast(data.message || 'Đã lưu chi phí thành công!', 'success');
            } else {
                toast(data.message || 'Không lưu được khoản chi.', 'error');
            }
        } catch (err) {
            toast('Lỗi kết nối khi lưu chi phí.', 'error');
        } finally {
            btn.disabled = false;
            renderRecognizedItems();
        }
    };

    /* Sheet: Edit/Delete Saved Expense */
    window.expOpenSavedTxSheet = function (txId) {
        const tx = (state.dailyReport?.transactions || []).find(t => Number(t.id) === Number(txId));
        if (!tx) return;
        const catOpts = state.categories.map(c =>
            `<option value="${c.id}" ${Number(c.id) === Number(tx.category_id) ? 'selected' : ''}>${esc(c.name)}</option>`
        ).join('');
        const pmOpts = [
            ['cash', 'Tiền mặt'],
            ['bank_transfer', 'Chuyển khoản'],
            ['card', 'Thẻ'],
            ['debt', 'Công nợ / Ghi sổ'],
        ].map(([k, v]) => `<option value="${k}" ${k === tx.payment_method ? 'selected' : ''}>${v}</option>`).join('');

        document.getElementById('expSheetTitle').textContent = `${tx.expense_time || ''} · ${tx.item_name}`;
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <label class="exp-label" for="shTxName">Tên hàng hoá</label>
                <input type="text" class="exp-input" id="shTxName" value="${esc(tx.item_name)}">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
                <div>
                    <label class="exp-label" for="shTxQty">Số lượng</label>
                    <input type="number" step="0.01" class="exp-input" id="shTxQty" value="${Number(tx.quantity)}" oninput="expSyncTxTotal()">
                </div>
                <div>
                    <label class="exp-label" for="shTxUnit">Đơn vị</label>
                    <input type="text" class="exp-input" id="shTxUnit" value="${esc(tx.unit)}">
                </div>
                <div>
                    <label class="exp-label" for="shTxUnitPrice">Đơn giá</label>
                    <input type="number" class="exp-input" id="shTxUnitPrice" value="${Math.round(Number(tx.unit_price))}" oninput="expSyncTxTotal()">
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label class="exp-label" for="shTxTotal">Tổng tiền (đ)</label>
                    <input type="number" class="exp-input" id="shTxTotal" value="${Math.round(Number(tx.total_amount))}">
                </div>
                <div>
                    <label class="exp-label" for="shTxPm">Thanh toán</label>
                    <select class="exp-select" id="shTxPm">${pmOpts}</select>
                </div>
            </div>
            <div>
                <label class="exp-label" for="shTxCat">Nhóm</label>
                <select class="exp-select" id="shTxCat">${catOpts}</select>
            </div>
            <div>
                <label class="exp-label" for="shTxNotes">Ghi chú / Lý do sửa</label>
                <input type="text" class="exp-input" id="shTxNotes" value="${esc(tx.notes || '')}" placeholder="Nhập ghi chú nếu có…">
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-danger-outline" data-tx-id="${Number(tx.id)}" onclick="expOpenDeleteReasonSheet(Number(this.dataset.txId))">Xoá</button>
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Đóng</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expUpdateSavedTx(${Number(tx.id)})">Lưu thay đổi</button>
        `;
        expOpenSheet();
    };

    window.expSyncTxTotal = function () {
        const q = parseFloat(document.getElementById('shTxQty')?.value || '1') || 1;
        const up = parseFloat(document.getElementById('shTxUnitPrice')?.value || '0') || 0;
        if (up > 0) document.getElementById('shTxTotal').value = Math.round(q * up);
    };

    window.expUpdateSavedTx = async function (txId) {
        const payload = {
            item_name: (document.getElementById('shTxName')?.value || '').trim(),
            quantity: parseFloat(document.getElementById('shTxQty')?.value || '1') || 1,
            unit: (document.getElementById('shTxUnit')?.value || 'khoản').trim(),
            unit_price: parseFloat(document.getElementById('shTxUnitPrice')?.value || '0') || 0,
            total_amount: parseFloat(document.getElementById('shTxTotal')?.value || '0') || 0,
            payment_method: document.getElementById('shTxPm')?.value || 'cash',
            category_id: Number(document.getElementById('shTxCat')?.value || 1),
            notes: document.getElementById('shTxNotes')?.value || '',
            reason: 'Chỉnh sửa từ Admin Chi phí',
        };
        try {
            const { ok, data } = await apiFetch(`/bamboo/api/expenses/${txId}/update`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (ok && data.ok) {
                expCloseSheet();
                await expLoadDailyDate(state.selectedDate, true);
                expRenderNhapTab();
                expRefreshMonthlyInBackground();
                toast(data.message || 'Đã cập nhật khoản chi!', 'success');
            } else {
                toast(data.message || 'Không thể cập nhật.', 'error');
            }
        } catch (e) {
            toast('Lỗi kết nối khi cập nhật.', 'error');
        }
    };

    window.expOpenDeleteReasonSheet = function (txId) {
        const list = state.dailyReport?.transactions || [];
        const tx = list.find(t => Number(t.id) === Number(txId));
        if (!tx) return;

        document.getElementById('expSheetTitle').textContent = 'Xoá phiếu này?';
        const reasons = ['Nhập trùng', 'Sai số tiền', 'Hàng trả lại', 'Lý do khác'];
        const pillsHtml = reasons.map(r => `<button type="button" class="exp-chip" style="min-height:44px;" data-reason="${esc(r)}" onclick="expPickDeleteReason(this)">${esc(r)}</button>`).join('');

        document.getElementById('expSheetBody').innerHTML = `
            <div style="font-size:12px; color:var(--exp-muted); margin-top:-6px;">${esc(tx.expense_code || ('EXP-' + tx.id))}</div>
            <div class="exp-list-card" style="padding:6px 14px;">
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">${esc(tx.item_name)} · ${esc(fmtQtyUnit(tx.quantity, tx.unit))}</span><b>${esc(fmtNum(tx.total_amount))} ₫</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Người bán</span><b>${esc(tx.vendor_name || '—')}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Ngày nhập</span><b>${esc(fmtDm(tx.expense_date || state.selectedDate))}</b></div>
            </div>
            <div>
                <div style="font-size:13px; font-weight:700; margin-bottom:6px;">Vì sao xoá? (bắt buộc)</div>
                <div style="display:flex; flex-wrap:wrap; gap:8px;" id="shDelReasonPills">${pillsHtml}</div>
            </div>
            <div>
                <input type="text" class="exp-input" id="shDelReasonInput" style="min-height:48px;" placeholder="Nhập lý do xoá..." oninput="expSyncDeleteBtnState()">
            </div>
            <div style="font-size:13px; color:var(--exp-muted);">Phiếu sẽ chuyển sang mục "Đã xoá", kèm tên bạn và giờ xoá.</div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1; min-height:50px;" onclick="expCloseSheet()">Giữ lại</button>
            <button type="button" id="shDelConfirmBtn" disabled data-tx-id="${Number(tx.id)}" onclick="expSubmitDeleteTx(Number(this.dataset.txId))" style="flex:1.4; min-height:50px; border-radius:14px; border:0; background:#B91C1C; color:#fff; font-size:15px; font-weight:700; opacity:0.45; cursor:not-allowed;">Xoá phiếu</button>
        `;
        expOpenSheet();
    };

    window.expPickDeleteReason = function (btn) {
        document.querySelectorAll('#shDelReasonPills .exp-chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const inp = document.getElementById('shDelReasonInput');
        if (inp) {
            inp.value = btn.dataset.reason === 'Lý do khác' ? '' : (btn.dataset.reason || '');
            if (btn.dataset.reason === 'Lý do khác') inp.focus();
        }
        expSyncDeleteBtnState();
    };

    window.expSyncDeleteBtnState = function () {
        const val = (document.getElementById('shDelReasonInput')?.value || '').trim();
        const btn = document.getElementById('shDelConfirmBtn');
        if (!btn) return;
        const ok = val.length > 0;
        btn.disabled = !ok;
        btn.style.opacity = ok ? '1' : '0.45';
        btn.style.cursor = ok ? 'pointer' : 'not-allowed';
    };

    window.expSubmitDeleteTx = async function (txId) {
        const reason = (document.getElementById('shDelReasonInput')?.value || '').trim();
        if (!reason) {
            expSyncDeleteBtnState();
            return;
        }
        try {
            const { ok, data } = await apiFetch(`/bamboo/api/expenses/${txId}/delete`, {
                method: 'POST',
                body: JSON.stringify({ reason }),
            });
            if (ok && data.ok) {
                expCloseSheet();
                state.deletedData = null;
                await expLoadDailyDate(state.selectedDate, true);
                expRenderNhapTab();
                expRefreshMonthlyInBackground();
                toast(data.message || 'Đã xoá khoản chi!', 'success');
            } else {
                toast(data.message || 'Không thể xoá.', 'error');
            }
        } catch (e) {
            toast('Lỗi kết nối khi xoá.', 'error');
        }
    };

    /* VN Date Picker Sheet (Vietnamese selects instead of native HTML date input) */
    function buildVnDateSelects(prefix, ymd) {
        const parts = (ymd || TODAY_VN).split('-').map(Number);
        const yVal = parts[0] || Number(TODAY_VN.slice(0, 4));
        const mVal = parts[1] || Number(TODAY_VN.slice(5, 7));
        const dVal = parts[2] || Number(TODAY_VN.slice(8, 10));
        const days = Array.from({ length: 31 }, (_, i) => i + 1).map(d => `<option value="${String(d).padStart(2,'0')}" ${d===dVal?'selected':''}>${String(d).padStart(2,'0')}</option>`).join('');
        const months = Array.from({ length: 12 }, (_, i) => i + 1).map(m => `<option value="${String(m).padStart(2,'0')}" ${m===mVal?'selected':''}>Tháng ${m}</option>`).join('');
        const years = [yVal - 1, yVal, yVal + 1].map(y => `<option value="${y}" ${y===yVal?'selected':''}>${y}</option>`).join('');
        return `
            <div style="display:grid; grid-template-columns: 1fr 1.3fr 1fr; gap:8px;">
                <select class="exp-select" id="${prefix}Day" aria-label="Ngày">${days}</select>
                <select class="exp-select" id="${prefix}Month" aria-label="Tháng">${months}</select>
                <select class="exp-select" id="${prefix}Year" aria-label="Năm">${years}</select>
            </div>
        `;
    }

    function readVnDateSelects(prefix) {
        const d = document.getElementById(prefix + 'Day')?.value || '01';
        const m = document.getElementById(prefix + 'Month')?.value || '01';
        const y = document.getElementById(prefix + 'Year')?.value || '2026';
        return `${y}-${m}-${d}`;
    }

    window.expOpenDatePickerSheet = function () {
        const dYest = new Date(TODAY_VN + 'T00:00:00');
        dYest.setDate(dYest.getDate() - 1);
        const yestStr = dYest.toISOString().slice(0, 10);

        document.getElementById('expSheetTitle').textContent = 'Chọn ngày nhập chi phí';
        document.getElementById('expSheetBody').innerHTML = `
            <div style="display:flex; gap:8px;">
                <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expPickDailyDate('${TODAY_VN}')">Hôm nay (${fmtDm(TODAY_VN)})</button>
                <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expPickDailyDate('${yestStr}')">Hôm qua (${fmtDm(yestStr)})</button>
            </div>
            <div>
                <label class="exp-label">Hoặc chọn ngày cụ thể (Định dạng VN)</label>
                ${buildVnDateSelects('shPick', state.selectedDate)}
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expPickDailyDate(null)">Xem ngày này</button>
        `;
        expOpenSheet();
    };

    window.expPickDailyDate = async function (ymd) {
        const target = ymd || readVnDateSelects('shPick');
        expCloseSheet();
        await expLoadDailyDate(target, false);
        expSwitchTab('nhap');
    };

    async function expLoadDailyDate(ymd, silent) {
        state.selectedDate = ymd;
        renderHeaderAction();
        try {
            const { ok, data } = await apiFetch(`/bamboo/api/expenses/daily-report?date=${encodeURIComponent(ymd)}`);
            if (ok && data.ok) {
                state.dailyReport = data;
                if (!silent) expRenderNhapTab();
            }
        } catch (e) {
            if (!silent) toast('Không tải được dữ liệu ngày đã chọn.', 'error');
        }
    }

    async function expRefreshMonthlyInBackground() {
        try {
            let qs = '';
            if (state.reportPreset === '7d') qs = 'preset=7d';
            else if (state.reportPreset === 'prev_month') qs = `month=${encodeURIComponent(PREV_MONTH)}`;
            else if (state.reportPreset === 'custom' && state.customRange.start && state.customRange.end) {
                qs = `start_date=${encodeURIComponent(state.customRange.start)}&end_date=${encodeURIComponent(state.customRange.end)}`;
            } else qs = `month=${encodeURIComponent(CURRENT_MONTH)}`;

            const { ok, data } = await apiFetch(`/bamboo/api/expenses/monthly-report?${qs}`);
            if (ok && data.ok) {
                state.monthlyReport = data;
                if (state.tab === 'baocao') expRenderReportTab();
            }
        } catch (e) {}
    }

    /* ==================== TAB 2: BÁO CÁO ==================== */
    window.expLoadReportPreset = async function (preset) {
        state.reportPreset = preset;
        document.querySelectorAll('#expReportChips .exp-chip').forEach(c => {
            c.classList.toggle('active', c.dataset.preset === preset);
        });
        await expRefreshMonthlyInBackground();
    };

    window.expOpenCustomRangeSheet = function () {
        const rep = state.monthlyReport || {};
        const sInit = state.customRange.start || rep.start_date || TODAY_VN;
        const eInit = state.customRange.end || rep.end_date || TODAY_VN;

        document.getElementById('expSheetTitle').textContent = 'Chọn khoảng ngày báo cáo';
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <label class="exp-label">Từ ngày</label>
                ${buildVnDateSelects('shFrom', sInit)}
            </div>
            <div>
                <label class="exp-label">Đến ngày</label>
                ${buildVnDateSelects('shTo', eInit)}
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expApplyCustomRange()">Xem báo cáo</button>
        `;
        expOpenSheet();
    };

    window.expApplyCustomRange = async function () {
        const start = readVnDateSelects('shFrom');
        const end = readVnDateSelects('shTo');
        if (start > end) {
            toast('Ngày bắt đầu phải nhỏ hơn hoặc bằng ngày kết thúc.', 'error');
            return;
        }
        state.customRange = { start, end };
        state.reportPreset = 'custom';
        document.querySelectorAll('#expReportChips .exp-chip').forEach(c => {
            c.classList.toggle('active', c.dataset.preset === 'custom');
        });
        expCloseSheet();
        await expRefreshMonthlyInBackground();
    };

    function expRenderReportTab() {
        renderHeaderAction();
        const rep = state.monthlyReport || {};
        const s = rep.summary || {};

        // 2 KPI cards
        const totalSpent = Number(s.total_spent || 0);
        const diffPct = Number(s.diff_percent || 0);
        const diffArrow = diffPct > 0 ? '▲' : (diffPct < 0 ? '▼' : '·');
        const diffCls = diffPct > 0 ? 'exp-neg' : 'exp-pos';
        const prevLbl = rep.prev_period_label || 'kỳ trước';
        const diffLine = `${diffArrow} ${Math.abs(Math.round(diffPct))}% so với ${prevLbl}`;

        const revReal = Number(s.revenue_real || 0);
        const showNet = s.revenue_real !== undefined;
        const net = Number(s.net_thu_chi || 0);
        const netCls = net >= 0 ? 'exp-pos' : 'exp-neg';
        const titlePeriod = rep.period_label ? rep.period_label.replace(/^Tháng\s+/, 'tháng ') : 'kỳ này';

        document.getElementById('expReportKpis').innerHTML = `
            <div class="exp-kpi-card">
                <div class="exp-kpi-lbl">Tổng chi ${esc(titlePeriod)}</div>
                <b class="exp-kpi-val exp-kpi-val-lg">${esc(fmtNum(totalSpent))} ₫</b>
                <div class="exp-kpi-sub ${diffCls}" style="font-weight:600; font-size:12px;">${esc(diffLine)}</div>
            </div>
            ${showNet ? `<div class="exp-kpi-card">
                <div class="exp-kpi-lbl">Thu – Chi ${esc(state.reportPreset === '7d' ? '7 ngày' : titlePeriod.split('(')[0].trim())}</div>
                <b class="exp-kpi-val exp-kpi-val-lg ${netCls}">${esc(fmtSignedShort(net))}</b>
                <div class="exp-kpi-sub" style="font-size:12px;">Thu ${esc(fmtShort(revReal))} (đã thu thật)</div>
            </div>` : ''}
        `;

        // Price increase alert banner
        const alertEl = document.getElementById('expReportPriceAlert');
        const alerts = rep.price_alerts || [];
        if (alerts.length > 0) {
            const parts = alerts.slice(0, 3).map(a =>
                `${esc(a.item_name)} ${esc(fmtShort(a.latest_unit_price))}/${esc(a.unit)} (▲ ${Math.round(Number(a.change_percent || 0))}%)`
            );
            alertEl.innerHTML = `<b>${alerts.length} mặt hàng tăng giá bất thường</b><br>${parts.join(' · ')}`;
            alertEl.classList.remove('d-none');
        } else {
            alertEl.classList.add('d-none');
        }

        // Theo nhóm
        const cats = rep.by_category || [];
        const catEl = document.getElementById('expReportByCategory');
        if (cats.length === 0) {
            catEl.innerHTML = `<div style="font-size:13px; color:var(--exp-muted);">Chưa có giao dịch trong kỳ này.</div>`;
        } else {
            catEl.innerHTML = cats.map((c, idx) => {
                const isLastOther = idx >= 4 || normKey(c.category_name).includes('khac');
                const barColor = isLastOther ? '#C9B89A' : '#0E7C86';
                const pct = Math.min(100, Math.max(2, Math.round(Number(c.share_percent || 0))));
                return `
                    <div class="exp-bar-row">
                        <div class="exp-bar-lbl">
                            <span>${esc(c.category_name)}</span>
                            <b>${esc(fmtShort(c.total_amount))} · ${Math.round(Number(c.share_percent || 0))}%</b>
                        </div>
                        <div class="exp-bar-track"><div class="exp-bar-fill" style="width:${pct}%; background:${barColor};"></div></div>
                    </div>
                `;
            }).join('');
        }

        // Mặt hàng mua nhiều
        const items = rep.by_item || [];
        const itemEl = document.getElementById('expReportByItem');
        if (items.length === 0) {
            itemEl.innerHTML = `<div style="padding:14px 0; text-align:center; font-size:13px; color:var(--exp-muted);">Chưa có dữ liệu mặt hàng.</div>`;
        } else {
            itemEl.innerHTML = items.map((it, idx) => {
                const rising = Boolean(it.is_price_rising);
                const sub = it.unit === 'khoản'
                    ? `${it.purchase_count} lần`
                    : `${it.purchase_count} lần · ${it.total_quantity_formatted} · TB ${fmtNum(it.avg_unit_price)}/${it.unit}${rising ? ' ▲' : ''}`;
                return `
                    <button type="button" class="exp-row-btn" style="min-height:56px; border-top:1px solid #EFEAE1; border-bottom:none;" onclick="expOpenItemHistorySheet(${idx})">
                        <div class="exp-row-main">
                            <b class="exp-row-name">${esc(it.item_name)}</b>
                            <div class="exp-row-sub ${rising ? 'is-spike' : ''}">${esc(sub)}</div>
                        </div>
                        <b class="exp-row-amt">${esc(fmtShort(it.total_amount))} ›</b>
                    </button>
                `;
            }).join('');
        }

        // Từng ngày
        const days = rep.by_day || [];
        const missCnt = Number(s.missing_days_count || 0);
        document.getElementById('expReportDaysMeta').textContent = missCnt > 0 ? `${missCnt} ngày chưa nhập` : `${days.length} ngày`;
        const dayEl = document.getElementById('expReportByDay');
        if (days.length === 0) {
            dayEl.innerHTML = `<div style="padding:14px 0; text-align:center; font-size:13px; color:var(--exp-muted);">Không có ngày trong kỳ.</div>`;
        } else {
            dayEl.innerHTML = days.map(d => {
                const missing = Boolean(d.is_missing || Number(d.transactions_count) === 0);
                return `
                    <button type="button" class="exp-row-btn" onclick="expPickDailyDate('${esc(d.date)}')">
                        <div class="exp-row-main" style="font-size:14px;">
                            <span>${esc(d.weekday_short ? (d.weekday_short + ' ') : '')}${esc(d.day_short)} · ${Number(d.transactions_count)} khoản${missing ? ` <span style="color:var(--exp-red); font-weight:600;">· chưa nhập</span>` : ''}</span>
                        </div>
                        <b class="exp-row-amt">${esc(missing ? '0' : fmtNum(d.total_amount))} ›</b>
                    </button>
                `;
            }).join('');
        }
    }

    /* Sheet: Item price history */
    window.expOpenItemHistorySheet = function (idx) {
        const it = (state.monthlyReport?.by_item || [])[idx];
        if (!it) return;
        const hist = it.history || [];

        document.getElementById('expSheetTitle').textContent = it.item_name;
        document.getElementById('expSheetBody').innerHTML = `
            <div style="background:var(--exp-bg); border-radius:12px; padding:10px 12px; display:flex; justify-content:space-between; align-items:center; gap:8px;">
                <div>
                    <div style="font-size:12px; color:var(--exp-muted);">${it.purchase_count} lần nhập · Tổng ${esc(it.total_quantity_formatted)}</div>
                    <b style="font-size:15px;">TB ${esc(fmtNum(it.avg_unit_price))} đ/${esc(it.unit)}</b>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:12px; color:var(--exp-muted);">Tổng chi</div>
                    <b style="font-size:16px; color:var(--exp-teal);">${esc(fmtNum(it.total_amount))} ₫</b>
                </div>
            </div>
            <div style="font-size:13px; font-weight:700; color:var(--exp-ink);">Lịch sử giá từng lần mua</div>
            <div style="display:flex; flex-direction:column;">
                ${hist.length === 0 ? `<div style="font-size:13px; color:var(--exp-muted);">Chưa có lịch sử.</div>` : hist.slice().reverse().map(h => `
                    <div style="display:flex; justify-content:space-between; align-items:center; min-height:48px; padding:6px 0; border-bottom:1px solid #EFEAE1; gap:8px;">
                        <div style="min-width:0;">
                            <div style="font-size:13.5px; font-weight:600;">${esc(h.expense_date_display)} · ${esc(h.quantity_formatted)}</div>
                            <div style="font-size:12px; color:${h.price_deviation_percent > 5 ? 'var(--exp-amber)' : 'var(--exp-muted)'};">
                                Đơn giá: ${esc(fmtNum(h.unit_price))}/${esc(h.unit)}
                                ${h.price_deviation_percent > 5 ? ` · ▲ ${Math.round(h.price_deviation_percent)}% vs TB` : ''}
                            </div>
                        </div>
                        <b style="font-size:14px; white-space:nowrap;">${esc(fmtNum(h.total_amount))} ₫</b>
                    </div>
                `).join('')}
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-primary" style="flex:1; min-height:44px; height:44px;" onclick="expCloseSheet()">Đóng</button>
        `;
        expOpenSheet();
    };

    /* Sheet: Export Excel / CSV (zero ?token= in URL — uses Admin cookie session) */
    window.expOpenExportSheet = function () {
        document.getElementById('expSheetTitle').textContent = 'Xuất báo cáo chi phí';
        document.getElementById('expSheetBody').innerHTML = `
            <div style="font-size:13.5px; color:var(--exp-muted); line-height:1.45;">
                Kỳ báo cáo: <b>${esc(state.monthlyReport?.period_label || 'Hiện tại')}</b>. Chọn định dạng để tải về máy:
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expDownloadExport('csv')">Tải CSV</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expDownloadExport('xls')">Xuất Excel (.xls)</button>
        `;
        expOpenSheet();
    };

    window.expDownloadExport = function (format) {
        const params = new URLSearchParams({ type: 'monthly', format });
        if (state.reportPreset === '7d') {
            params.set('preset', '7d');
        } else if (state.reportPreset === 'prev_month') {
            params.set('month', PREV_MONTH);
        } else if (state.reportPreset === 'custom' && state.customRange.start && state.customRange.end) {
            params.set('start_date', state.customRange.start);
            params.set('end_date', state.customRange.end);
        } else {
            params.set('month', CURRENT_MONTH);
        }
        expCloseSheet();
        window.open(`/bamboo/api/expenses/export?${params.toString()}`, '_blank');
    };

    /* ==================== TAB 4: ĐÃ XOÁ ==================== */
    const delState = { preset: 'this_month', start_date: '', end_date: '', person: 'all', seq: 0 };

    window.expEnsureDeletedLoaded = function () {
        if (state.deletedData) {
            expRenderDeletedTab();
            return;
        }
        expLoadDeletedTab();
    };

    window.expSetDeletedPeriod = function (preset) {
        delState.preset = preset;
        delState.start_date = '';
        delState.end_date = '';
        delState.person = 'all';
        document.querySelectorAll('#expDelChipsRow .exp-chip').forEach(c => c.classList.toggle('active', c.dataset.preset === preset));
        expLoadDeletedTab();
    };

    window.expSetDeletedPerson = function (personKey) {
        delState.person = personKey || 'all';
        expLoadDeletedTab();
    };

    window.expOpenDeletedDateSheet = function () {
        document.getElementById('expSheetTitle').textContent = 'Chọn khoảng ngày đã xoá';
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <div class="exp-label">Từ ngày</div>
                ${buildVnDateSelects('delFrom', delState.start_date || TODAY_VN)}
            </div>
            <div>
                <div class="exp-label">Đến ngày</div>
                ${buildVnDateSelects('delTo', delState.end_date || TODAY_VN)}
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px;" onclick="expApplyDeletedCustomDates()">Áp dụng</button>
        `;
        expOpenSheet();
    };

    window.expApplyDeletedCustomDates = function () {
        const s = `${document.getElementById('delFromYear').value}-${document.getElementById('delFromMonth').value}-${document.getElementById('delFromDay').value}`;
        const e = `${document.getElementById('delToYear').value}-${document.getElementById('delToMonth').value}-${document.getElementById('delToDay').value}`;
        delState.preset = 'custom';
        delState.start_date = s;
        delState.end_date = e;
        delState.person = 'all';
        document.querySelectorAll('#expDelChipsRow .exp-chip').forEach(c => c.classList.toggle('active', c.dataset.preset === 'custom'));
        expCloseSheet();
        expLoadDeletedTab();
    };

    window.expDownloadDeletedExport = function () {
        const p = new URLSearchParams({
            type: 'deleted',
            format: 'xls',
            preset: delState.preset || 'this_month',
            start_date: delState.start_date || '',
            end_date: delState.end_date || '',
            person: delState.person || 'all',
        });
        window.open(`/bamboo/api/expenses/export?${p.toString()}`, '_blank');
    };

    async function expLoadDeletedTab() {
        const seq = ++delState.seq;
        const wrap = document.getElementById('expDeletedList');
        if (wrap) wrap.innerHTML = `<div class="exp-list-card" style="padding:24px; text-align:center; color:var(--exp-muted);">Đang tải phiếu chi đã xoá…</div>`;
        const p = new URLSearchParams({
            preset: delState.preset || 'this_month',
            start_date: delState.start_date || '',
            end_date: delState.end_date || '',
            person: delState.person || 'all',
        });
        try {
            const { ok, data } = await apiFetch(`/bamboo/api/expenses/deleted?${p.toString()}`);
            if (seq !== delState.seq) return;
            if (!ok || !data?.ok) {
                if (wrap) wrap.innerHTML = `<div class="exp-list-card" style="padding:20px; color:var(--exp-red);">Không tải được danh sách đã xoá.</div>`;
                return;
            }
            state.deletedData = data;
            expRenderDeletedTab();
        } catch (e) {
            if (seq === delState.seq && wrap) {
                wrap.innerHTML = `<div class="exp-list-card" style="padding:20px; color:var(--exp-red);">Lỗi kết nối khi tải danh sách đã xoá.</div>`;
            }
        }
    }

    function expRenderDeletedTab() {
        const d = state.deletedData || {};
        const sum = d.summary || { count: 0, total_amount: 0 };
        const rows = Array.isArray(d.rows) ? d.rows : [];
        const byPerson = Array.isArray(d.by_person) ? d.by_person : [];
        const periodLabel = d.period?.chip_label || d.period?.label || 'Tháng này';

        const sumEl = document.getElementById('expDelSummary');
        if (sumEl) {
            sumEl.innerHTML = `${esc(periodLabel)} · ${Number(sum.count || 0)} phiếu đã xoá<br><b style="font-size:16px; color:var(--exp-ink);">${esc(fmtNum(sum.total_amount))} ₫</b>`;
        }

        const sel = document.getElementById('expDelPersonSelect');
        if (sel) {
            sel.innerHTML = `<option value="all">Mọi người xoá</option>` + byPerson.map(p =>
                `<option value="${esc(p.key)}" ${delState.person === p.key ? 'selected' : ''}>${esc(p.label)} (${Number(p.count || 0)})</option>`
            ).join('');
        }

        const wrap = document.getElementById('expDeletedList');
        if (!wrap) return;
        if (rows.length === 0) {
            wrap.innerHTML = `<div class="exp-list-card" style="padding:24px; text-align:center; color:var(--exp-muted); font-weight:600;">Không có phiếu chi đã xoá nào trong khoảng thời gian này</div>`;
            return;
        }

        const groups = [];
        const gmap = {};
        rows.forEach(r => {
            const k = r.day_heading || r.date_short || '';
            if (!gmap[k]) { gmap[k] = { heading: k, items: [] }; groups.push(gmap[k]); }
            gmap[k].items.push(r);
        });

        const mobileHtml = `<div class="d-lg-none" style="display:flex; flex-direction:column; gap:12px;">` + groups.map(g => {
            const itemsHtml = g.items.map(r => `
                <button type="button" class="exp-row-btn" data-del-id="${Number(r.id)}" onclick="expOpenDeletedDetail(Number(this.dataset.delId))" style="width:100%; text-align:left; min-height:62px;">
                    <span style="width:44px; font-size:13px; font-weight:700; flex:none;">${esc(r.time_display)}</span>
                    <div style="flex:1; min-width:0;">
                        <div class="exp-row-name">${esc(r.item_name)}${r.quantity_display ? ' · ' + esc(r.quantity_display) : ''}</div>
                        <div class="exp-row-sub">${esc(r.deleted_by)} · ${esc(r.delete_reason)}</div>
                    </div>
                    <b class="exp-row-amt">${esc(fmtNum(r.amount))} ›</b>
                </button>
            `).join('');
            return `<div><div style="font-size:13px; font-weight:700; margin-bottom:6px;">${esc(g.heading)}</div><div class="exp-list-card">${itemsHtml}</div></div>`;
        }).join('') + `</div>`;

        const tRows = rows.map(r => `
            <tr style="cursor:pointer;" data-del-id="${Number(r.id)}" onclick="expOpenDeletedDetail(Number(this.dataset.delId))">
                <td style="padding:12px 10px; border-bottom:1px solid #EFEAE1;"><b>${esc(r.time_display)}</b> <span style="color:var(--exp-muted);">${esc(r.date_short)}</span></td>
                <td style="padding:12px 10px; border-bottom:1px solid #EFEAE1;"><b>${esc(r.item_name)}</b>${r.quantity_display ? ' · ' + esc(r.quantity_display) : ''}</td>
                <td style="padding:12px 10px; border-bottom:1px solid #EFEAE1;">${esc(r.deleted_by)}</td>
                <td style="padding:12px 10px; border-bottom:1px solid #EFEAE1;">${esc(r.delete_reason)}</td>
                <td style="padding:12px 10px; border-bottom:1px solid #EFEAE1; text-align:right;"><b>${esc(fmtNum(r.amount))}</b> ›</td>
            </tr>
        `).join('');

        const desktopHtml = `<div class="d-none d-lg-block exp-list-card" style="padding:4px 10px; overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:14px;">
                <thead><tr>
                    <th style="text-align:left; font-size:12px; color:var(--exp-muted); padding:10px; border-bottom:1px solid #E6E1D8;">Xoá lúc</th>
                    <th style="text-align:left; font-size:12px; color:var(--exp-muted); padding:10px; border-bottom:1px solid #E6E1D8;">Mặt hàng</th>
                    <th style="text-align:left; font-size:12px; color:var(--exp-muted); padding:10px; border-bottom:1px solid #E6E1D8;">Người xoá</th>
                    <th style="text-align:left; font-size:12px; color:var(--exp-muted); padding:10px; border-bottom:1px solid #E6E1D8;">Lý do</th>
                    <th style="text-align:right; font-size:12px; color:var(--exp-muted); padding:10px; border-bottom:1px solid #E6E1D8;">Số tiền</th>
                </tr></thead>
                <tbody>${tRows}</tbody>
            </table>
        </div>`;

        wrap.innerHTML = mobileHtml + desktopHtml;
    }

    window.expOpenDeletedDetail = function (expId) {
        const rows = state.deletedData?.rows || [];
        const r = rows.find(x => Number(x.id) === Number(expId));
        if (!r) return;

        document.getElementById('expSheetTitle').textContent = `${r.item_name} · đã xoá`;
        const imgHtml = r.receipt_image_url
            ? `<div class="exp-list-card" style="padding:10px;"><div style="font-size:12px; color:var(--exp-muted); margin-bottom:6px;">Ảnh hoá đơn</div><img src="${esc(r.receipt_image_url)}" alt="Ảnh hoá đơn" style="max-width:100%; border-radius:10px; display:block;"></div>`
            : '';

        document.getElementById('expSheetBody').innerHTML = `
            <div style="font-size:12px; color:var(--exp-muted); margin-top:-6px;">${esc(r.expense_code || ('EXP-' + r.id))}</div>
            <div class="exp-list-card" style="padding:6px 14px; background:#FDECEC; color:#991B1B; border-color:#FECACA;">
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span>Người xoá</span><b>${esc(r.deleted_by)}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span>Xoá lúc</span><b>${esc(r.deleted_at_display)}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span>Lý do</span><b>${esc(r.delete_reason)}</b></div>
            </div>
            <div class="exp-list-card" style="padding:6px 14px;">
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Số tiền</span><b>${esc(fmtNum(r.amount))} ₫</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Số lượng</span><b>${esc(r.quantity_display || '—')}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Đơn giá</span><b>${esc(fmtNum(r.unit_price))} ₫</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Nhóm</span><b>${esc(r.category_name)}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Thanh toán</span><b>${esc(r.payment_method_label)}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Nhà cung cấp</span><b>${esc(r.vendor_name || '—')}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Ngày chi</span><b>${esc(r.expense_date_display || '')}</b></div>
                <div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Người nhập</span><b>${esc(r.created_by_name)}${r.created_at_display ? ' · ' + esc(r.created_at_display) : ''}</b></div>
                ${r.note ? `<div style="display:flex; justify-content:space-between; padding:7px 0; font-size:14px;"><span style="color:var(--exp-muted);">Ghi chú</span><b>${esc(r.note)}</b></div>` : ''}
            </div>
            ${imgHtml}
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1; min-height:48px;" onclick="expCloseSheet()">Đóng</button>
        `;
        expOpenSheet();
    };

    /* ==================== TAB 3: MẶT HÀNG ==================== */
    window.expRenderCatalogTab = function () {
        const catWrap = document.getElementById('expCatalogCategories');
        if (state.categories.length === 0) {
            catWrap.innerHTML = `<div style="font-size:13px; color:var(--exp-muted);">Chưa có danh mục.</div>`;
        } else {
            catWrap.innerHTML = state.categories.map(c => `
                <button type="button" class="exp-row-btn" onclick="expOpenCategorySheet(${Number(c.id)})">
                    <span class="exp-dot" style="background:${esc(c.color || '#0E7C86')};"></span>
                    <div class="exp-row-main">
                        <b class="exp-row-name">${esc(c.name)}</b>
                        <div class="exp-row-sub">${esc(c.keywords_hint || 'Chưa đặt từ khoá tự động')}</div>
                    </div>
                    <span style="font-size:16px; color:var(--exp-muted);">›</span>
                </button>
            `).join('');
        }

        const q = normKey(document.getElementById('expCanonSearchInput')?.value || '');
        const items = state.canonicalItems.filter(it => !q || normKey(it.canonical_name + ' ' + (it.aliases || []).join(' ')).includes(q));
        const itemWrap = document.getElementById('expCatalogItems');
        if (items.length === 0) {
            itemWrap.innerHTML = `<div style="padding:12px 0; font-size:13px; color:var(--exp-muted);">Không tìm thấy mặt hàng phù hợp.</div>`;
        } else {
            itemWrap.innerHTML = items.slice(0, 40).map(it => `
                <button type="button" class="exp-row-btn" onclick="expOpenCanonicalItemSheet(${Number(it.id)})">
                    <div class="exp-row-main">
                        <b class="exp-row-name">${esc(it.canonical_name)}</b>
                        <div class="exp-row-sub">${esc(it.category_name || '')} · ${esc(it.default_unit || 'kg')} · ${esc((it.aliases || []).slice(0, 4).join(', '))}</div>
                    </div>
                    <b class="exp-row-amt">${it.avg_unit_price > 0 ? esc(fmtShort(it.avg_unit_price)) : '—'} ›</b>
                </button>
            `).join('');
        }
        renderAuditLogsList();
    };

    function renderAuditLogsList() {
        const wrap = document.getElementById('expAuditLogsList');
        if (!wrap) return;
        const logs = state.auditLogs || [];
        if (logs.length === 0) {
            wrap.innerHTML = `<div style="padding:12px 0; font-size:13px; color:var(--exp-muted);">Chưa có lịch sử chỉnh sửa nào.</div>`;
            return;
        }
        wrap.innerHTML = logs.slice(0, 20).map(l => `
            <div style="padding:8px 0; border-bottom:1px solid #EFEAE1; font-size:13px;">
                <div style="display:flex; justify-content:space-between; gap:8px;">
                    <b>${esc(l.action)}</b>
                    <span style="font-size:11.5px; color:var(--exp-muted);">${esc(l.created_at || '')}</span>
                </div>
                <div style="font-size:12.5px; color:var(--exp-muted);">${esc(l.performed_by_name || 'Quản lý')} · ${esc(l.reason || '')}</div>
            </div>
        `).join('');
    }

    window.expLoadAuditLogs = async function (showToast) {
        try {
            const { ok, data } = await apiFetch('/bamboo/api/expenses/logs');
            if (ok && data.ok) {
                state.auditLogs = data.logs || [];
                renderAuditLogsList();
                if (showToast) toast('Đã tải lại lịch sử thay đổi.', 'success');
            } else if (showToast) {
                toast(data.message || 'Không tải được audit log.', 'error');
            }
        } catch (e) {
            if (showToast) toast('Lỗi kết nối khi tải lịch sử.', 'error');
        }
    };

    /* Category Edit Sheet */
    window.expOpenCategorySheet = function (catId) {
        const cat = catId > 0 ? state.categories.find(c => Number(c.id) === Number(catId)) : null;
        document.getElementById('expSheetTitle').textContent = cat ? `Sửa danh mục: ${cat.name}` : 'Thêm danh mục chi phí';
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <label class="exp-label" for="shCatName">Tên danh mục</label>
                <input type="text" class="exp-input" id="shCatName" value="${esc(cat ? cat.name : '')}" placeholder="VD: Hải sản, Gia vị…">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label class="exp-label" for="shCatColor">Màu nhận diện</label>
                    <input type="color" class="exp-input" id="shCatColor" style="padding:4px 8px;" value="${esc(cat ? (cat.color || '#0E7C86') : '#0E7C86')}">
                </div>
                <div>
                    <label class="exp-label" for="shCatSort">Thứ tự</label>
                    <input type="number" class="exp-input" id="shCatSort" value="${cat ? Number(cat.sort_order || 10) : 15}">
                </div>
            </div>
            <div>
                <label class="exp-label" for="shCatKw">Từ khoá tự động phân loại (cách nhau dấu phẩy)</label>
                <textarea class="exp-input" id="shCatKw" rows="3" style="min-height:86px;" placeholder="tôm, mực, ghẹ, cua, cá…">${esc(cat ? (cat.keywords_hint || '') : '')}</textarea>
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expSaveCategory(${cat ? Number(cat.id) : 0})">Lưu danh mục</button>
        `;
        expOpenSheet();
    };

    window.expSaveCategory = async function (catId) {
        const payload = {
            action: 'save',
            id: catId,
            name: (document.getElementById('shCatName')?.value || '').trim(),
            color: document.getElementById('shCatColor')?.value || '#0E7C86',
            sort_order: Number(document.getElementById('shCatSort')?.value || 10),
            keywords_hint: document.getElementById('shCatKw')?.value || '',
        };
        if (!payload.name) { toast('Vui lòng nhập tên danh mục.', 'error'); return; }
        try {
            const { ok, data } = await apiFetch('/bamboo/api/expenses/categories/action', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (ok && data.ok) {
                state.categories = data.categories || state.categories;
                expCloseSheet();
                expRenderCatalogTab();
                toast(data.message || 'Đã lưu danh mục!', 'success');
            } else {
                toast(data.message || 'Không lưu được danh mục.', 'error');
            }
        } catch (e) {
            toast('Lỗi kết nối khi lưu danh mục.', 'error');
        }
    };

    window.expOpenMergeCategorySheet = function () {
        const opts = state.categories.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
        document.getElementById('expSheetTitle').textContent = 'Gộp 2 danh mục';
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <label class="exp-label" for="shMergeCatSrc">Danh mục nguồn (sẽ chuyển sang mục đích)</label>
                <select class="exp-select" id="shMergeCatSrc">${opts}</select>
            </div>
            <div>
                <label class="exp-label" for="shMergeCatDst">Danh mục đích (giữ lại)</label>
                <select class="exp-select" id="shMergeCatDst">${opts}</select>
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expSubmitMergeCategories()">Gộp danh mục</button>
        `;
        expOpenSheet();
    };

    window.expSubmitMergeCategories = async function () {
        try {
            const { ok, data } = await apiFetch('/bamboo/api/expenses/categories/action', {
                method: 'POST',
                body: JSON.stringify({
                    action: 'merge',
                    source_category_id: Number(document.getElementById('shMergeCatSrc')?.value || 0),
                    target_category_id: Number(document.getElementById('shMergeCatDst')?.value || 0),
                }),
            });
            if (ok && data.ok) {
                state.categories = data.categories || state.categories;
                expCloseSheet();
                expRenderCatalogTab();
                expLoadAuditLogs(false);
                toast(data.message || 'Đã gộp danh mục!', 'success');
            } else {
                toast(data.message || 'Không thể gộp danh mục.', 'error');
            }
        } catch (e) {
            toast('Lỗi kết nối khi gộp danh mục.', 'error');
        }
    };

    /* Canonical Item Edit & Merge Sheets */
    window.expOpenCanonicalItemSheet = function (itemId) {
        const it = itemId > 0 ? state.canonicalItems.find(x => Number(x.id) === Number(itemId)) : null;
        const catOpts = state.categories.map(c =>
            `<option value="${c.id}" ${it && Number(c.id) === Number(it.default_category_id) ? 'selected' : ''}>${esc(c.name)}</option>`
        ).join('');
        document.getElementById('expSheetTitle').textContent = it ? `Sửa mặt hàng: ${it.canonical_name}` : 'Thêm mặt hàng chuẩn hoá';
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <label class="exp-label" for="shItemName">Tên mặt hàng chuẩn</label>
                <input type="text" class="exp-input" id="shItemName" value="${esc(it ? it.canonical_name : '')}" placeholder="VD: Bia Tiger, Tôm sú">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label class="exp-label" for="shItemCat">Danh mục mặc định</label>
                    <select class="exp-select" id="shItemCat">${catOpts}</select>
                </div>
                <div>
                    <label class="exp-label" for="shItemUnit">Đơn vị mặc định</label>
                    <input type="text" class="exp-input" id="shItemUnit" value="${esc(it ? (it.default_unit || 'kg') : 'kg')}">
                </div>
            </div>
            <div>
                <label class="exp-label" for="shItemAliases">Tên gọi khác / bí danh (cách nhau dấu phẩy)</label>
                <textarea class="exp-input" id="shItemAliases" rows="2" style="min-height:68px;">${esc(it ? (it.aliases || []).join(', ') : '')}</textarea>
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expSaveCanonicalItem(${it ? Number(it.id) : 0})">Lưu mặt hàng</button>
        `;
        expOpenSheet();
    };

    window.expSaveCanonicalItem = async function (itemId) {
        const payload = {
            action: 'save',
            id: itemId,
            canonical_name: (document.getElementById('shItemName')?.value || '').trim(),
            default_category_id: Number(document.getElementById('shItemCat')?.value || 1),
            default_unit: (document.getElementById('shItemUnit')?.value || 'kg').trim(),
            aliases: document.getElementById('shItemAliases')?.value || '',
            sync_existing_expenses: true,
        };
        if (!payload.canonical_name) { toast('Vui lòng nhập tên mặt hàng.', 'error'); return; }
        try {
            const { ok, data } = await apiFetch('/bamboo/api/expenses/items/action', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (ok && data.ok) {
                state.canonicalItems = data.items || state.canonicalItems;
                expCloseSheet();
                expRenderCatalogTab();
                toast(data.message || 'Đã lưu mặt hàng!', 'success');
            } else {
                toast(data.message || 'Không lưu được mặt hàng.', 'error');
            }
        } catch (e) {
            toast('Lỗi kết nối khi lưu mặt hàng.', 'error');
        }
    };

    window.expOpenMergeItemSheet = function () {
        const opts = state.canonicalItems.map(it => `<option value="${it.id}">${esc(it.canonical_name)} (${esc(it.default_unit)})</option>`).join('');
        document.getElementById('expSheetTitle').textContent = 'Gộp 2 mặt hàng trùng';
        document.getElementById('expSheetBody').innerHTML = `
            <div>
                <label class="exp-label" for="shMergeItemSrc">Mặt hàng nguồn (sẽ gộp đi)</label>
                <select class="exp-select" id="shMergeItemSrc">${opts}</select>
            </div>
            <div>
                <label class="exp-label" for="shMergeItemDst">Mặt hàng đích (giữ lại)</label>
                <select class="exp-select" id="shMergeItemDst">${opts}</select>
            </div>
        `;
        document.getElementById('expSheetFooter').innerHTML = `
            <button type="button" class="exp-btn-outline" style="flex:1;" onclick="expCloseSheet()">Huỷ</button>
            <button type="button" class="exp-btn-primary" style="flex:2; min-height:44px; height:44px;" onclick="expSubmitMergeItems()">Gộp mặt hàng</button>
        `;
        expOpenSheet();
    };

    window.expSubmitMergeItems = async function () {
        try {
            const { ok, data } = await apiFetch('/bamboo/api/expenses/items/action', {
                method: 'POST',
                body: JSON.stringify({
                    action: 'merge',
                    source_item_id: Number(document.getElementById('shMergeItemSrc')?.value || 0),
                    target_item_id: Number(document.getElementById('shMergeItemDst')?.value || 0),
                }),
            });
            if (ok && data.ok) {
                state.canonicalItems = data.items || state.canonicalItems;
                expCloseSheet();
                expRenderCatalogTab();
                expLoadAuditLogs(false);
                expRefreshMonthlyInBackground();
                toast(data.message || 'Đã gộp mặt hàng!', 'success');
            } else {
                toast(data.message || 'Không thể gộp mặt hàng.', 'error');
            }
        } catch (e) {
            toast('Lỗi kết nối khi gộp mặt hàng.', 'error');
        }
    };

    /* Sheet open/close */
    window.expOpenSheet = function () {
        document.getElementById('expSheetBackdrop')?.classList.add('show');
    };
    window.expCloseSheet = function () {
        document.getElementById('expSheetBackdrop')?.classList.remove('show');
    };

    // Initial render
    expSwitchTab(state.tab);
})();
</script>
@endsection
