@extends('bamboo.admin.layouts.master')

@section('content')
@php
    $activeSalesTab = $activeSalesTab ?? 'tongquan';
@endphp
<style>
    :root {
        --sls-bg: #F6F3EC;
        --sls-card: #FFFFFF;
        --sls-teal: #0E7C86;
        --sls-teal-soft: #E6F4F5;
        --sls-amber: #D97706;
        --sls-amber-soft: #FEF3C7;
        --sls-red: #B91C1C;
        --sls-red-soft: #FEE2E2;
        --sls-green: #15803D;
        --sls-green-soft: #DCFCE7;
        --sls-ink: #14221B;
        --sls-muted: #5B6660;
        --sls-border: #E5E0D5;
        --sls-chip: #F1ECE2;
    }

    .sls-page {
        background: var(--sls-bg);
        color: var(--sls-ink);
        min-height: 100vh;
        margin: -0.65rem -0.55rem 0 -0.55rem;
        padding: 12px 14px 96px 14px;
        font-family: 'Be Vietnam Pro', sans-serif;
    }
    @media (min-width: 992px) {
        .sls-page {
            margin: 0;
            padding: 16px 20px 40px 20px;
            border-radius: 16px;
        }
    }

    /* Header matching 1_AdminSalesOverview_390 */
    .sls-header {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
    }
    .sls-header-left {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .sls-menu-btn {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #FFFFFF;
        border: 1.5px solid var(--sls-border);
        color: var(--sls-ink);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 18px;
    }
    .sls-eyebrow {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        color: var(--sls-teal);
        text-transform: uppercase;
        line-height: 1.2;
    }
    .sls-title {
        font-size: 20px;
        font-weight: 800;
        color: var(--sls-ink);
        line-height: 1.15;
        margin: 0;
    }
    .sls-excel-btn {
        min-height: 44px;
        padding: 0 14px;
        border-radius: 12px;
        background: #FFFFFF;
        border: 1.5px solid var(--sls-border);
        color: var(--sls-ink);
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* Underline tabs */
    .sls-tabs {
        display: flex !important;
        flex-wrap: nowrap !important;
        gap: 20px;
        border-bottom: 1.5px solid var(--sls-border);
        margin-bottom: 12px;
    }
    .sls-tab-btn {
        background: transparent;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 10px 2px 9px 2px;
        min-height: 44px;
        font-size: 14px;
        font-weight: 600;
        color: var(--sls-muted);
        white-space: nowrap;
        cursor: pointer;
    }
    .sls-tab-btn.active {
        color: var(--sls-teal);
        font-weight: 800;
        border-bottom-color: var(--sls-teal);
    }

    /* Period chips strip */
    .sls-chips-row {
        display: flex !important;
        flex-wrap: nowrap !important;
        gap: 8px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 4px;
        margin-bottom: 10px;
        scrollbar-width: none;
    }
    .sls-chips-row::-webkit-scrollbar { display: none; }
    .sls-chip {
        min-height: 44px;
        padding: 0 15px;
        border-radius: 999px;
        border: 1.5px solid var(--sls-border);
        background: #FFFFFF;
        color: var(--sls-ink);
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .sls-chip.active {
        background: #14221B;
        border-color: #14221B;
        color: #FFFFFF;
    }
    .sls-chip-dashed {
        border-style: dashed;
        color: var(--sls-muted);
        background: transparent;
    }
    .sls-chip-dashed.active {
        border-style: solid;
        background: #14221B;
        color: #FFFFFF;
    }

    /* Custom VN date picker box (VN select dropdowns, no native date input) */
    .sls-date-picker-box {
        background: #FFFFFF;
        border: 1.5px solid var(--sls-border);
        border-radius: 14px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .sls-vn-date-group {
        display: grid;
        grid-template-columns: 1fr 1fr 1.25fr;
        gap: 6px;
    }

    /* Single-chevron clean native select (never duplicate chevron) */
    .sls-select {
        background-color: #FFFFFF !important;
        background-image: none !important;
        border: 1.5px solid var(--sls-border);
        border-radius: 12px;
        min-height: 44px;
        height: 44px;
        padding: 0 10px !important;
        font-size: 13px;
        font-weight: 700;
        color: var(--sls-ink);
        width: auto;
        min-width: 0;
        box-sizing: border-box;
    }

    /* KPI 2x2 Grid */
    .sls-kpi-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    .sls-card {
        background: var(--sls-card);
        border: 1px solid var(--sls-border);
        border-radius: 16px;
        padding: 13px 14px;
        box-shadow: 0 2px 6px rgba(20, 34, 27, 0.03);
    }
    .sls-kpi-label {
        font-size: 12px;
        color: var(--sls-muted);
        font-weight: 600;
        margin-bottom: 4px;
    }
    .sls-kpi-val {
        font-size: 19px;
        font-weight: 800;
        line-height: 1.15;
        color: var(--sls-ink);
        margin-bottom: 4px;
        word-break: break-word;
    }
    @media (min-width: 420px) {
        .sls-kpi-val { font-size: 20px; }
    }
    .sls-kpi-sub {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--sls-muted);
        line-height: 1.25;
    }
    .sls-up { color: var(--sls-green); }
    .sls-down { color: var(--sls-red); }
    .sls-green { color: var(--sls-green); }
    .sls-red { color: var(--sls-red); }

    /* Desktop 2-col layout */
    .sls-overview-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }
    @media (min-width: 992px) {
        .sls-overview-layout {
            grid-template-columns: 1.15fr 0.85fr;
            align-items: start;
        }
    }

    /* Daily Bars Chart */
    .sls-card-head {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: baseline;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .sls-card-title {
        font-size: 15px;
        font-weight: 800;
        color: var(--sls-ink);
        margin: 0;
    }
    .sls-card-hint {
        font-size: 11.5px;
        color: var(--sls-muted);
        white-space: nowrap;
    }
    .sls-bars-wrap {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: flex-end;
        gap: 4px;
        height: 142px;
        padding-top: 8px;
        overflow-x: auto;
        scrollbar-width: none;
    }
    .sls-bars-wrap::-webkit-scrollbar { display: none; }
    .sls-bar-col {
        flex: 1 1 0;
        min-width: 14px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: center;
        background: transparent;
        border: none;
        padding: 0;
        cursor: pointer;
    }
    .sls-bar-fill {
        width: 100%;
        min-height: 4px;
        border-radius: 5px 5px 2px 2px;
        background: var(--sls-teal);
        transition: opacity 0.15s;
    }
    .sls-bar-fill.highest {
        background: var(--sls-amber);
    }
    .sls-bar-col:hover .sls-bar-fill { opacity: 0.82; }
    .sls-bars-axis {
        display: flex !important;
        flex-wrap: nowrap !important;
        justify-content: space-between;
        font-size: 11.5px;
        color: var(--sls-muted);
        font-weight: 600;
        margin-top: 6px;
    }

    /* Payment & Area stacked bars */
    .sls-stack-bar {
        display: flex !important;
        flex-wrap: nowrap !important;
        height: 12px;
        border-radius: 999px;
        overflow: hidden;
        background: #EDE9DF;
        margin: 8px 0 10px 0;
    }
    .sls-stack-seg { height: 100%; }
    .sls-mix-row {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 0;
        font-size: 13px;
    }
    .sls-mix-left {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        gap: 7px;
        min-width: 0;
    }
    .sls-swatch {
        width: 11px;
        height: 11px;
        border-radius: 3px;
        flex-shrink: 0;
    }
    .sls-amber-note {
        background: #FEF3C7;
        border: 1px solid #FDE68A;
        border-radius: 10px;
        padding: 9px 11px;
        font-size: 12px;
        line-height: 1.4;
        color: #78350F;
        margin: 10px 0 12px 0;
    }
    .sls-divider {
        border-top: 1px solid var(--sls-border);
        margin: 12px 0;
    }

    /* Bottom action pair */
    .sls-cta-pair {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 12px;
    }
    .sls-btn-primary {
        min-height: 48px;
        border-radius: 14px;
        border: none;
        background: var(--sls-teal);
        color: #FFFFFF;
        font-size: 14px;
        font-weight: 800;
        padding: 0 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .sls-btn-secondary {
        min-height: 48px;
        border-radius: 14px;
        border: 1.5px solid var(--sls-border);
        background: #FFFFFF;
        color: var(--sls-ink);
        font-size: 14px;
        font-weight: 800;
        padding: 0 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    /* Bills Tab */
    .sls-filter-bar {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 8px;
        margin-bottom: 10px;
    }
    .sls-search-input {
        min-height: 44px;
        border-radius: 12px;
        border: 1.5px solid var(--sls-border);
        background: #FFFFFF;
        padding: 0 12px;
        font-size: 13.5px;
        font-weight: 500;
        color: var(--sls-ink);
        width: 100%;
    }
    .sls-summary-line {
        display: flex !important;
        flex-wrap: nowrap !important;
        justify-content: space-between;
        align-items: center;
        padding: 4px 2px 8px 2px;
        font-size: 13px;
        color: var(--sls-muted);
        font-weight: 700;
    }
    .sls-bill-row {
        display: grid !important;
        grid-template-columns: 40px minmax(0, 1fr) auto auto;
        align-items: center;
        gap: 6px;
        width: 100%;
        background: transparent;
        border: none;
        border-bottom: 1px solid #EFECE4;
        padding: 12px 2px;
        min-height: 54px;
        text-align: left;
        cursor: pointer;
    }
    .sls-bill-row:last-child { border-bottom: none; }
    .sls-bill-info {
        min-width: 0;
        overflow: hidden;
    }
    .sls-bill-time {
        font-size: 12.5px;
        color: var(--sls-muted);
        font-weight: 600;
        white-space: nowrap;
    }
    .sls-bill-title {
        font-size: 13.5px;
        font-weight: 800;
        color: var(--sls-ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sls-pay-pill {
        font-size: 11.5px;
        font-weight: 800;
        padding: 4px 9px;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .sls-pay-pill.cash { background: #DCFCE7; color: #166534; }
    .sls-pay-pill.card { background: #FEF3C7; color: #92400E; }
    .sls-pay-pill.bank_qr { background: #E0F2FE; color: #075985; }
    .sls-pay-pill.other { background: #F1F5F9; color: #334155; }
    .sls-bill-amt {
        font-size: 14.5px;
        font-weight: 800;
        color: var(--sls-ink);
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Best Selling Segmented Control & Rows */
    .sls-seg-box {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        background: #FFFFFF;
        border: 1.5px solid var(--sls-border);
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 12px;
    }
    .sls-seg-btn {
        min-height: 44px;
        border: none;
        border-right: 1px solid var(--sls-border);
        background: transparent;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--sls-muted);
        cursor: pointer;
    }
    .sls-seg-btn:last-child { border-right: none; }
    .sls-seg-btn.active {
        background: var(--sls-teal);
        color: #FFFFFF;
    }
    .sls-sort-row {
        display: flex !important;
        flex-wrap: nowrap !important;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
        font-size: 13px;
    }
    .sls-sort-btn {
        background: transparent;
        border: none;
        padding: 4px 6px;
        min-height: 44px;
        font-size: 13px;
        font-weight: 700;
        color: var(--sls-muted);
        cursor: pointer;
    }
    .sls-sort-btn.active { color: var(--sls-teal); font-weight: 800; }

    .sls-item-row {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 100%;
        background: transparent;
        border: none;
        border-bottom: 1px solid #EFECE4;
        padding: 11px 0;
        min-height: 54px;
        text-align: left;
        cursor: pointer;
    }
    .sls-item-row:last-child { border-bottom: none; }
    .sls-rank-badge {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--sls-chip);
        color: var(--sls-muted);
        font-size: 12.5px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .sls-rank-badge.top3 {
        background: var(--sls-teal-soft);
        color: var(--sls-teal);
    }
    .sls-item-main { flex: 1; min-width: 0; }
    .sls-item-name {
        font-size: 14px;
        font-weight: 800;
        color: var(--sls-ink);
        line-height: 1.25;
    }
    .sls-item-sub {
        font-size: 12px;
        color: var(--sls-muted);
        font-weight: 600;
        margin-top: 2px;
    }
    .sls-less-card {
        background: #FDF4DC;
        border: 1px solid #F4DFAC;
        border-radius: 16px;
        padding: 13px 14px;
        margin-top: 12px;
    }
    .sls-less-title {
        font-size: 14px;
        font-weight: 800;
        color: #78350F;
        margin-bottom: 6px;
    }
    .sls-less-row {
        font-size: 13px;
        color: #78350F;
        padding: 3px 0;
        font-weight: 500;
    }

    /* Bottom Sheet Modals (opaque, above bottom nav, max 88vh) */
    .sls-sheet-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.52);
        z-index: 1060;
        display: none;
        align-items: flex-end;
        justify-content: center;
    }
    .sls-sheet-backdrop.open { display: flex; }
    .sls-sheet {
        width: 100%;
        max-width: 540px;
        max-height: 88vh;
        background: #FFFFFF !important;
        color: #14221B;
        border-radius: 22px 22px 0 0;
        box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.22);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    @media (min-width: 992px) {
        .sls-sheet-backdrop { align-items: center; }
        .sls-sheet { border-radius: 20px; max-height: 85vh; }
    }
    .sls-sheet-handle {
        width: 42px;
        height: 4px;
        border-radius: 999px;
        background: #CBD5E1;
        margin: 10px auto 4px auto;
        flex-shrink: 0;
    }
    .sls-sheet-head {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        justify-content: space-between;
        padding: 8px 16px 10px 16px;
        border-bottom: 1px solid var(--sls-border);
        flex-shrink: 0;
    }
    .sls-sheet-body {
        padding: 12px 16px 20px 16px;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }
    .sls-close-x {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #F1ECE2;
        border: none;
        color: #14221B;
        font-size: 18px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .sls-bill-line {
        display: flex !important;
        flex-wrap: nowrap !important;
        justify-content: space-between;
        gap: 8px;
        padding: 5px 0;
        font-size: 14px;
    }
    .sls-pay-opt-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin: 8px 0 12px 0;
    }
    .sls-pay-opt {
        min-height: 46px;
        border-radius: 12px;
        border: 1.5px solid var(--sls-border);
        background: #FFFFFF;
        color: var(--sls-ink);
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
    }
    .sls-pay-opt.active {
        border-color: var(--sls-teal);
        background: #F0F9FA;
        color: var(--sls-teal);
    }
    .sls-lang-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
        margin-top: 8px;
    }
    .sls-lang-btn {
        min-height: 44px;
        border-radius: 10px;
        border: 1.5px solid var(--sls-border);
        background: #FFFFFF;
        color: var(--sls-ink);
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
    }
    .sls-lang-btn.active {
        background: var(--sls-teal);
        border-color: var(--sls-teal);
        color: #FFFFFF;
    }

    /* Đã huỷ tab */
    .sls-kpi-clickable {
        cursor: pointer;
        text-align: left;
        width: 100%;
        transition: border-color .15s ease, transform .12s ease;
    }
    .sls-kpi-clickable:hover {
        border-color: var(--sls-teal);
    }
    .sls-void-seg {
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: #EDE8DD;
        border-radius: 14px;
        padding: 4px;
        gap: 4px;
    }
    .sls-void-seg-btn {
        min-height: 44px;
        border-radius: 11px;
        border: 0;
        background: transparent;
        font-size: 14px;
        font-weight: 600;
        color: #5B6B70;
        cursor: pointer;
        padding: 0 10px;
    }
    .sls-void-seg-btn.active {
        background: #FFFFFF;
        color: #1C2B2F;
        font-weight: 700;
        box-shadow: 0 1px 3px rgba(28, 43, 47, 0.08);
    }
    .sls-chip.teal-active {
        background: #E3F2F3;
        border: 2px solid #0E7C86;
        color: #095A61;
    }
    .sls-void-controls {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 12px;
    }
    @media (min-width: 992px) {
        .sls-void-controls {
            flex-direction: row;
            align-items: center;
            gap: 12px;
        }
        .sls-void-seg-wrap {
            width: 340px;
            flex: none;
        }
        #vdPersonChips {
            display: none !important;
        }
    }
    #vdSummary, #vdSummary b {
        white-space: nowrap;
    }
    .sls-void-layout {
        display: grid;
        grid-template-columns: 1fr 320px;
        gap: 16px;
        align-items: start;
    }
    .sls-void-day-title {
        font-size: 13px;
        font-weight: 700;
        margin: 12px 0 6px;
        color: #1C2B2F;
    }
    .sls-void-list-card {
        background: #FFFFFF;
        border: 1px solid var(--sls-border);
        border-radius: 16px;
        padding: 2px 14px;
    }
    .sls-void-row {
        display: flex;
        gap: 10px;
        align-items: center;
        min-height: 62px;
        border: 0;
        border-bottom: 1px solid #EFEAE1;
        background: transparent;
        width: 100%;
        text-align: left;
        padding: 8px 0;
    }
    .sls-void-row:last-child {
        border-bottom: 0;
    }
    .sls-void-row.is-clickable {
        cursor: pointer;
    }
    .sls-void-tm {
        width: 44px;
        font-size: 13px;
        font-weight: 700;
        color: #1C2B2F;
        flex: none;
    }
    .sls-void-mid {
        flex: 1;
        min-width: 0;
    }
    .sls-void-name {
        font-size: 14px;
        font-weight: 700;
        color: #1C2B2F;
    }
    .sls-void-meta {
        font-size: 12px;
        color: #5B6B70;
        margin-top: 2px;
    }
    .sls-void-amt {
        font-size: 14px;
        font-weight: 700;
        color: #1C2B2F;
        white-space: nowrap;
    }
    .sls-void-badge {
        display: inline-block;
        padding: 1px 8px;
        border-radius: 9px;
        background: #FFF4E0;
        color: #8A4B00;
        font-size: 11px;
        font-weight: 600;
        margin-left: 6px;
        vertical-align: middle;
    }
    .sls-void-note {
        font-size: 12px;
        line-height: 1.45;
        color: #78350F;
        background: #FEF3C7;
        border-radius: 10px;
        padding: 9px 11px;
        margin-top: 12px;
    }
    .sls-void-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }
    .sls-void-table th {
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #5B6B70;
        padding: 12px 10px;
        border-bottom: 1px solid #E6E1D8;
    }
    .sls-void-table td {
        padding: 14px 10px;
        border-bottom: 1px solid #EFEAE1;
        color: #1C2B2F;
        vertical-align: middle;
    }
    .sls-void-table tr:last-child td {
        border-bottom: 0;
    }
    .sls-void-table tr.is-clickable {
        cursor: pointer;
    }
    .sls-void-table tr.is-clickable:hover td {
        background: #FAF8F4;
    }
    .sls-void-bar-track {
        height: 8px;
        border-radius: 4px;
        background: #EDE8DD;
        overflow: hidden;
    }
    .sls-void-bar-fill {
        display: block;
        height: 8px;
        background: #0E7C86;
        border-radius: 4px;
    }
</style>

<div class="sls-page" id="slsRoot">
    <!-- Top Header -->
    <div class="sls-header">
        <div class="sls-header-left">
            <button type="button" class="sls-menu-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar" aria-label="Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div>
                <div class="sls-eyebrow">BÁN HÀNG</div>
                <h1 class="sls-title">Doanh thu</h1>
            </div>
        </div>
        <button type="button" class="sls-excel-btn" id="slsExportBtn" onclick="slsExportExcel()">Xuất Excel</button>
    </div>

    <!-- Navigation Tabs -->
    <div class="sls-tabs" role="tablist">
        <button type="button" class="sls-tab-btn {{ $activeSalesTab === 'tongquan' ? 'active' : '' }}" data-tab="tongquan" onclick="slsSwitchTab('tongquan')">Tổng quan</button>
        <button type="button" class="sls-tab-btn {{ $activeSalesTab === 'hoadon' ? 'active' : '' }}" data-tab="hoadon" onclick="slsSwitchTab('hoadon')">Hoá đơn</button>
        <button type="button" class="sls-tab-btn {{ $activeSalesTab === 'monban' ? 'active' : '' }}" data-tab="monban" onclick="slsSwitchTab('monban')">Món bán chạy</button>
        <button type="button" class="sls-tab-btn {{ $activeSalesTab === 'dahuy' ? 'active' : '' }}" data-tab="dahuy" onclick="slsSwitchTab('dahuy')">Đã huỷ</button>
    </div>

    <!-- ==================== TAB 1: TỔNG QUAN ==================== -->
    <section id="paneTongquan" class="{{ $activeSalesTab === 'tongquan' ? '' : 'd-none' }}">
        <div class="sls-chips-row" id="ovChipsRow">
            <button type="button" class="sls-chip" data-preset="today" onclick="slsSetOverviewPeriod('today')">Hôm nay</button>
            <button type="button" class="sls-chip" data-preset="yesterday" onclick="slsSetOverviewPeriod('yesterday')">Hôm qua</button>
            <button type="button" class="sls-chip" data-preset="7d" onclick="slsSetOverviewPeriod('7d')">7 ngày</button>
            <button type="button" class="sls-chip active" data-preset="this_month" onclick="slsSetOverviewPeriod('this_month')">Tháng này</button>
            <button type="button" class="sls-chip" data-preset="last_month" onclick="slsSetOverviewPeriod('last_month')">Tháng trước</button>
            <button type="button" class="sls-chip sls-chip-dashed" data-preset="custom" onclick="slsToggleDateBox('ov')">Chọn ngày</button>
        </div>
        <div id="ovDateBox" class="sls-date-picker-box d-none"></div>

        <div class="sls-overview-layout">
            <div>
                <div class="sls-kpi-grid" id="ovKpiGrid"></div>

                <div class="sls-card mb-3">
                    <div class="sls-card-head">
                        <h2 class="sls-card-title" id="ovChartTitle">Doanh thu theo ngày</h2>
                        <span class="sls-card-hint" id="ovChartHint">triệu đ · chạm cột để xem bill</span>
                    </div>
                    <div class="sls-bars-wrap" id="ovDailyBars"></div>
                    <div class="sls-bars-axis" id="ovDailyAxis"></div>
                </div>
            </div>

            <div>
                <div class="sls-card">
                    <h2 class="sls-card-title" style="margin-bottom:4px;">Cách thanh toán</h2>
                    <div class="sls-stack-bar" id="ovPayBar"></div>
                    <div id="ovPayRows"></div>
                    <div class="sls-amber-note d-none" id="ovCashDefaultNote">
                        Trước 17/12 máy chọn sẵn "Tiền mặt" — tỷ lệ tiền mặt các ngày cũ có thể cao hơn thực tế.
                    </div>

                    <div class="sls-divider"></div>

                    <h2 class="sls-card-title" style="margin-bottom:4px;">Khu vực</h2>
                    <div class="sls-stack-bar" id="ovAreaBar"></div>
                    <div id="ovAreaSummary" class="d-flex justify-content-between" style="font-size:13px;font-weight:700;"></div>
                </div>

                <div class="sls-cta-pair">
                    <button type="button" class="sls-btn-primary" id="btnOpenZReport" onclick="slsOpenZReportSheet()">Chốt ca hôm nay</button>
                    <button type="button" class="sls-btn-secondary" id="btnOpenDaysList" onclick="slsOpenDaysSheet()">Xem từng ngày</button>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== TAB 2: HOÁ ĐƠN ==================== -->
    <section id="paneHoadon" class="{{ $activeSalesTab === 'hoadon' ? '' : 'd-none' }}">
        <div class="sls-chips-row" id="billChipsRow">
            <button type="button" class="sls-chip active" data-preset="today" onclick="slsSetBillPeriod('today')">Hôm nay</button>
            <button type="button" class="sls-chip" data-preset="yesterday" onclick="slsSetBillPeriod('yesterday')">Hôm qua</button>
            <button type="button" class="sls-chip" data-preset="7d" onclick="slsSetBillPeriod('7d')">7 ngày</button>
            <button type="button" class="sls-chip" data-preset="this_month" onclick="slsSetBillPeriod('this_month')">Tháng này</button>
            <button type="button" class="sls-chip sls-chip-dashed" data-preset="custom" onclick="slsToggleDateBox('bill')">Chọn ngày</button>
        </div>
        <div id="billDateBox" class="sls-date-picker-box d-none"></div>

        <div class="mb-2" style="max-width:340px;">
            <div class="sls-void-seg">
                <button type="button" class="sls-void-seg-btn active" id="billSubActiveBtn" onclick="slsSetBillSub('active')">Đang có · 0</button>
                <button type="button" class="sls-void-seg-btn" id="billSubDeletedBtn" onclick="slsSetBillSub('deleted')">Đã xoá · 0</button>
            </div>
        </div>

        <div id="billActivePane">
            <div class="sls-filter-bar">
                <input type="text" class="sls-search-input" id="billSearchInput" placeholder="Tìm bàn, mã bill, số tiền" oninput="slsDebounceBills()">
                <select class="sls-select" id="billPaymentSelect" onchange="slsLoadBills()">
                    <option value="all">Tất cả cách trả</option>
                    <option value="cash">Tiền mặt</option>
                    <option value="card">Thẻ</option>
                    <option value="bank_qr">CK / QR</option>
                </select>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2" style="gap:8px;flex-wrap:nowrap;">
                <div class="sls-summary-line flex-grow-1 mb-0 pb-0">
                    <span id="billCountLabel">Hôm nay · 0 bill</span>
                    <strong id="billTotalLabel" style="color:#14221B;">0 đ</strong>
                </div>
                <select class="sls-select" id="billTestFilterSelect" onchange="slsLoadBills()" style="min-height:44px;height:44px;font-size:12.5px;">
                    <option value="real">Đơn thật</option>
                    <option value="test">Đơn test</option>
                    <option value="all">Tất cả</option>
                </select>
            </div>

            <div class="sls-card" id="billsListCard" style="padding:4px 14px;"></div>
        </div>

        <div id="billDeletedPane" class="d-none">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span id="billDelSummaryLabel" style="font-size:13px;color:#5B6B70;">Tháng này · 0 hoá đơn đã xoá</span>
                <strong id="billDelTotalLabel" style="font-size:16px;color:#1C2B2F;">0 ₫</strong>
            </div>
            <div id="billsDeletedList"></div>
            <div class="sls-void-note">
                Hoá đơn đã xoá không tính vào doanh thu và không xoá được khỏi danh sách này.
            </div>
        </div>
    </section>

    <!-- ==================== TAB 3: MÓN BÁN CHẠY ==================== -->
    <section id="paneMonban" class="{{ $activeSalesTab === 'monban' ? '' : 'd-none' }}">
        <div class="sls-chips-row" id="bsChipsRow">
            <button type="button" class="sls-chip" data-preset="today" onclick="slsSetBestPeriod('today')">Hôm nay</button>
            <button type="button" class="sls-chip" data-preset="yesterday" onclick="slsSetBestPeriod('yesterday')">Hôm qua</button>
            <button type="button" class="sls-chip" data-preset="7d" onclick="slsSetBestPeriod('7d')">7 ngày</button>
            <button type="button" class="sls-chip active" data-preset="this_month" onclick="slsSetBestPeriod('this_month')">Tháng này</button>
            <button type="button" class="sls-chip" data-preset="last_month" onclick="slsSetBestPeriod('last_month')">Tháng trước</button>
            <button type="button" class="sls-chip sls-chip-dashed" data-preset="custom" onclick="slsToggleDateBox('bs')">Chọn ngày</button>
        </div>
        <div id="bsDateBox" class="sls-date-picker-box d-none"></div>

        <div class="sls-seg-box" id="bsGroupSeg">
            <button type="button" class="sls-seg-btn active" data-group="food" onclick="slsSetBestGroup('food')">Đồ ăn</button>
            <button type="button" class="sls-seg-btn" data-group="drink" onclick="slsSetBestGroup('drink')">Đồ uống</button>
            <button type="button" class="sls-seg-btn" data-group="service" onclick="slsSetBestGroup('service')">Dịch vụ</button>
        </div>

        <div class="sls-card">
            <div class="sls-sort-row">
                <span style="color:var(--sls-muted);font-weight:700;">Xếp theo</span>
                <div>
                    <button type="button" class="sls-sort-btn active" id="bsSortRevBtn" onclick="slsSetBestSort('revenue')">Doanh thu</button>
                    <span style="color:#CBD5E1;">·</span>
                    <button type="button" class="sls-sort-btn" id="bsSortQtyBtn" onclick="slsSetBestSort('qty')">Số phần</button>
                </div>
            </div>
            <div id="bsItemsList"></div>
        </div>

        <div class="sls-less-card" id="bsLessSoldBox">
            <div class="sls-less-title">Ít bán — cân nhắc bỏ hoặc đẩy bán</div>
            <div id="bsLessSoldList"></div>
        </div>

        <div class="sls-card mt-3" style="font-size:13px;color:var(--sls-muted);">
            Chạm một món để xem <strong style="color:var(--sls-ink);">lịch sử bán theo ngày</strong> và <strong style="color:var(--sls-ink);">giờ bán nhiều</strong>. Không tính món huỷ và đơn thử.
        </div>
    </section>

    <!-- ==================== TAB 4: ĐÃ HUỶ ==================== -->
    <section id="paneDahuy" class="{{ $activeSalesTab === 'dahuy' ? '' : 'd-none' }}">
        <div class="sls-chips-row" id="vdChipsRow">
            <button type="button" class="sls-chip" data-preset="today" onclick="slsSetVoidPeriod('today')">Hôm nay</button>
            <button type="button" class="sls-chip" data-preset="yesterday" onclick="slsSetVoidPeriod('yesterday')">Hôm qua</button>
            <button type="button" class="sls-chip active" data-preset="7d" onclick="slsSetVoidPeriod('7d')">7 ngày</button>
            <button type="button" class="sls-chip" data-preset="this_month" onclick="slsSetVoidPeriod('this_month')">Tháng này</button>
            <button type="button" class="sls-chip" data-preset="last_month" onclick="slsSetVoidPeriod('last_month')">Tháng trước</button>
            <button type="button" class="sls-chip sls-chip-dashed" data-preset="custom" onclick="slsToggleDateBox('vd')">Chọn ngày</button>
        </div>
        <div id="vdDateBox" class="sls-date-picker-box d-none"></div>

        <div class="sls-void-controls">
            <div class="sls-void-seg-wrap">
                <div class="sls-void-seg">
                    <button type="button" class="sls-void-seg-btn active" id="vdTypeItemBtn" onclick="slsSetVoidType('item')">Món · 0</button>
                    <button type="button" class="sls-void-seg-btn" id="vdTypeTableBtn" onclick="slsSetVoidType('table')">Bàn &amp; bill · 0</button>
                </div>
            </div>

            <div class="sls-chips-row d-lg-none mb-0" id="vdPersonChips" onclick="slsVoidChipClick(event)"></div>

            <div class="d-flex align-items-center justify-content-between gap-2 flex-grow-1">
                <div class="d-flex align-items-center gap-2">
                    <select class="sls-select d-none d-lg-inline-flex" id="vdPersonSelect" onchange="slsSetVoidPerson(this.value)" aria-label="Người huỷ">
                        <option value="all">Mọi người huỷ</option>
                    </select>
                    <select class="sls-select" id="vdReasonSelect" onchange="slsSetVoidReason(this.value)" aria-label="Lý do huỷ">
                        <option value="all">Mọi lý do</option>
                        <option value="khach_doi_y">Khách đổi ý</option>
                        <option value="het_mon">Hết món</option>
                        <option value="bam_nham">Bấm nhầm</option>
                        <option value="khach_ve">Khách về</option>
                        <option value="giam_so_luong">Giảm số lượng</option>
                        <option value="ly_do_khac">Lý do khác</option>
                        <option value="khong_ghi">Không ghi lý do</option>
                    </select>
                </div>
                <div id="vdSummary" class="text-end" style="font-size:13px;color:#5B6B70;line-height:1.25;"></div>
            </div>
        </div>

        <div id="vdContent"></div>
        <div id="vdPreCutoffNote" class="sls-void-note d-none">
            Trước 26/12, máy chỉ ghi tên chung như “Nhân viên phục vụ” nên không biết đúng ai đã huỷ.
        </div>
    </section>
</div>
@endsection

@section('modals')
<!-- Bottom Sheet 1: Chi tiết hoá đơn + Sửa cách trả + In lại + Thêm -->
<div class="sls-sheet-backdrop" id="salesBillSheet" onclick="if(event.target===this)slsCloseSheet('salesBillSheet')">
    <div class="sls-sheet">
        <div class="sls-sheet-handle"></div>
        <div class="sls-sheet-head">
            <div style="min-width:0;">
                <div class="fw-bold" style="font-size:18px;" id="billSheetTitle">Bàn --</div>
                <div style="font-size:12.5px;color:#5B6660;font-weight:600;" id="billSheetSub">#--</div>
            </div>
            <button type="button" class="sls-close-x" onclick="slsCloseSheet('salesBillSheet')" aria-label="Đóng">×</button>
        </div>
        <div class="sls-sheet-body" id="billSheetBody"></div>
    </div>
</div>

<!-- Bottom Sheet 2: Lịch sử 1 món theo ngày & giờ -->
<div class="sls-sheet-backdrop" id="salesDishSheet" onclick="if(event.target===this)slsCloseSheet('salesDishSheet')">
    <div class="sls-sheet">
        <div class="sls-sheet-handle"></div>
        <div class="sls-sheet-head">
            <div style="min-width:0;">
                <div class="fw-bold text-truncate" style="font-size:17px;" id="dishSheetTitle">Món ăn</div>
                <div style="font-size:12px;color:#5B6660;font-weight:600;" id="dishSheetSub">--</div>
            </div>
            <button type="button" class="sls-close-x" onclick="slsCloseSheet('salesDishSheet')" aria-label="Đóng">×</button>
        </div>
        <div class="sls-sheet-body" id="dishSheetBody"></div>
    </div>
</div>

<!-- Bottom Sheet 3: Chốt ca hôm nay (Z-Report 80mm, không Telegram) -->
<div class="sls-sheet-backdrop" id="salesZReportSheet" onclick="if(event.target===this)slsCloseSheet('salesZReportSheet')">
    <div class="sls-sheet">
        <div class="sls-sheet-handle"></div>
        <div class="sls-sheet-head">
            <div>
                <div class="fw-bold" style="font-size:17px;">Chốt ca hôm nay (Z-Report)</div>
                <div style="font-size:12px;color:#5B6660;font-weight:600;">In khổ 80mm qua máy in quầy · lưu lịch sử Z-Report</div>
            </div>
            <button type="button" class="sls-close-x" onclick="slsCloseSheet('salesZReportSheet')" aria-label="Đóng">×</button>
        </div>
        <div class="sls-sheet-body" id="zReportSheetBody"></div>
    </div>
</div>

<!-- Bottom Sheet 4: Xem từng ngày -->
<div class="sls-sheet-backdrop" id="salesDaysSheet" onclick="if(event.target===this)slsCloseSheet('salesDaysSheet')">
    <div class="sls-sheet">
        <div class="sls-sheet-handle"></div>
        <div class="sls-sheet-head">
            <div>
                <div class="fw-bold" style="font-size:17px;">Doanh thu từng ngày</div>
                <div style="font-size:12px;color:#5B6660;font-weight:600;">Chạm một ngày để xem danh sách bill ngày đó</div>
            </div>
            <button type="button" class="sls-close-x" onclick="slsCloseSheet('salesDaysSheet')" aria-label="Đóng">×</button>
        </div>
        <div class="sls-sheet-body" id="daysSheetBody"></div>
    </div>
</div>

<!-- Bottom Sheet 5: Chi tiết bàn / bill đã huỷ -->
<div class="sls-sheet-backdrop" id="salesVoidSheet" onclick="if(event.target===this)slsCloseSheet('salesVoidSheet')">
    <div class="sls-sheet">
        <div class="sls-sheet-handle"></div>
        <div class="sls-sheet-head">
            <div style="min-width:0;">
                <div class="fw-bold" style="font-size:19px;" id="voidSheetTitle">Bàn đã huỷ</div>
                <div style="font-size:12px;color:#5B6B70;font-weight:600;" id="voidSheetSub">#--</div>
            </div>
            <button type="button" class="sls-close-x" onclick="slsCloseSheet('salesVoidSheet')" aria-label="Đóng">×</button>
        </div>
        <div class="sls-sheet-body" id="voidSheetBody"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const SLS_IS_OWNER = @json(!empty($isOwnerSuperUser));
const SLS_TODAY = @json($today ?? date('Y-m-d'));
let SLS_TAB = @json($activeSalesTab ?? 'tongquan');
let SLS_OV_STATE = { preset: 'this_month', start_date: '', end_date: '' };
let SLS_BILL_STATE = { preset: 'today', start_date: '', end_date: '' };
let SLS_BILL_SUB = 'active';
let SLS_DEL_BILLS_DATA = null;
let SLS_DEL_BILLS_PAGE = 1;
let SLS_DEL_BILLS_SEQ = 0;
let SLS_BS_STATE = { preset: 'this_month', start_date: '', end_date: '', group: 'food', sort: 'revenue' };
let SLS_VD_STATE = { preset: '7d', start_date: '', end_date: '', type: 'item', person: 'all', reason: 'all' };
let SLS_VD_DATA = null;
let SLS_VD_REQ = 0;

let SLS_OV_DATA = @json($initialSalesOverview ?? []);
let SLS_BILL_DATA = @json($initialSalesBills ?? []);
let SLS_BS_DATA = @json($initialBestSelling ?? []);
let SLS_CURRENT_BILL = null;
let SLS_BILL_ITEMS_EXPANDED = false;
let SLS_BILL_SEARCH_TIMER = null;

function slsApiHeaders(isJson = true) {
    const h = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    };
    if (isJson) h['Content-Type'] = 'application/json';
    return h;
}

function slsFmtFull(n) {
    return Math.round(Number(n || 0)).toLocaleString('vi-VN') + ' đ';
}

function slsFmtDot(n) {
    return Math.round(Number(n || 0)).toLocaleString('vi-VN');
}

function slsFmtCompact(n) {
    const v = Number(n || 0);
    const abs = Math.abs(v);
    if (abs >= 1000000) {
        const m = (v / 1000000).toFixed(1).replace('.', ',');
        return m + ' tr';
    }
    return Math.round(v).toLocaleString('vi-VN') + ' đ';
}

function slsEsc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function slsToast(msg, type = 'success') {
    if (typeof showPortalToast === 'function') {
        showPortalToast(msg, type);
    } else {
        alert(msg);
    }
}

function slsSwitchTab(tabId) {
    SLS_TAB = tabId;
    document.querySelectorAll('.sls-tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === tabId));
    document.getElementById('paneTongquan').classList.toggle('d-none', tabId !== 'tongquan');
    document.getElementById('paneHoadon').classList.toggle('d-none', tabId !== 'hoadon');
    document.getElementById('paneMonban').classList.toggle('d-none', tabId !== 'monban');
    document.getElementById('paneDahuy').classList.toggle('d-none', tabId !== 'dahuy');

    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabId);
    window.history.replaceState({}, '', url.pathname + '?' + url.searchParams.toString());

    if (tabId === 'tongquan') slsRenderOverview();
    if (tabId === 'hoadon') slsRenderBills();
    if (tabId === 'monban') slsRenderBestSelling();
    if (tabId === 'dahuy') slsEnsureVoidsLoaded();
}

function slsExportExcel() {
    const st = SLS_TAB === 'hoadon' ? SLS_BILL_STATE : (SLS_TAB === 'monban' ? SLS_BS_STATE : (SLS_TAB === 'dahuy' ? SLS_VD_STATE : SLS_OV_STATE));
    const p = new URLSearchParams({
        preset: st.preset || (SLS_TAB === 'dahuy' ? '7d' : 'this_month'),
        start_date: st.start_date || '',
        end_date: st.end_date || ''
    });
    if (SLS_TAB === 'hoadon' && SLS_BILL_SUB === 'deleted') {
        p.set('tab', 'hoadon');
        p.set('sub', 'daxoa');
    } else if (SLS_TAB === 'dahuy') {
        p.set('tab', 'dahuy');
        p.set('type', SLS_VD_STATE.type || 'item');
        p.set('person', SLS_VD_STATE.person || 'all');
        p.set('reason', SLS_VD_STATE.reason || 'all');
    }
    window.open('/bamboo/api/sales/export?' + p.toString(), '_blank');
}

function slsMarkActiveChip(rowId, preset) {
    document.querySelectorAll(`#${rowId} .sls-chip`).forEach(c => {
        c.classList.toggle('active', c.dataset.preset === preset);
    });
}

/* ==================== VN DATE SELECT PICKERS (no native date input) ==================== */
function slsBuildVnDateSelectHtml(prefix, isoDate) {
    const parts = (isoDate || SLS_TODAY).split('-');
    const y = parseInt(parts[0], 10) || 2026;
    const m = parseInt(parts[1], 10) || 12;
    const d = parseInt(parts[2], 10) || 1;
    let dOpts = '', mOpts = '', yOpts = '';
    for (let i = 1; i <= 31; i++) dOpts += `<option value="${i}" ${i===d?'selected':''}>${String(i).padStart(2,'0')}</option>`;
    for (let i = 1; i <= 12; i++) mOpts += `<option value="${i}" ${i===m?'selected':''}>Th${i}</option>`;
    for (let yr = 2025; yr <= 2027; yr++) yOpts += `<option value="${yr}" ${yr===y?'selected':''}>${yr}</option>`;
    return `<div class="sls-vn-date-group">
        <select id="${prefix}D" class="sls-select">${dOpts}</select>
        <select id="${prefix}M" class="sls-select">${mOpts}</select>
        <select id="${prefix}Y" class="sls-select">${yOpts}</select>
    </div>`;
}

function slsReadVnDateSelect(prefix) {
    const d = String(document.getElementById(prefix + 'D')?.value || 1).padStart(2, '0');
    const m = String(document.getElementById(prefix + 'M')?.value || 1).padStart(2, '0');
    const y = String(document.getElementById(prefix + 'Y')?.value || 2026);
    return `${y}-${m}-${d}`;
}

function slsToggleDateBox(scope) {
    const boxId = scope === 'ov' ? 'ovDateBox' : (scope === 'bill' ? 'billDateBox' : (scope === 'vd' ? 'vdDateBox' : 'bsDateBox'));
    const box = document.getElementById(boxId);
    if (!box) return;
    const isHidden = box.classList.contains('d-none');
    if (!isHidden) {
        box.classList.add('d-none');
        return;
    }
    const st = scope === 'ov' ? SLS_OV_STATE : (scope === 'bill' ? SLS_BILL_STATE : (scope === 'vd' ? SLS_VD_STATE : SLS_BS_STATE));
    const sVal = st.start_date || SLS_TODAY;
    const eVal = st.end_date || SLS_TODAY;
    box.innerHTML = `
        <div class="mb-2">
            <div style="font-size:12px;font-weight:700;color:#5B6660;margin-bottom:4px;">Từ ngày</div>
            ${slsBuildVnDateSelectHtml(scope + 'From', sVal)}
        </div>
        <div class="mb-2">
            <div style="font-size:12px;font-weight:700;color:#5B6660;margin-bottom:4px;">Đến ngày</div>
            ${slsBuildVnDateSelectHtml(scope + 'To', eVal)}
        </div>
        <button type="button" class="sls-btn-primary w-100" style="min-height:44px;" onclick="slsApplyCustomDates('${scope}')">Áp dụng khoảng ngày</button>
    `;
    box.classList.remove('d-none');
}

function slsApplyCustomDates(scope) {
    const s = slsReadVnDateSelect(scope + 'From');
    const e = slsReadVnDateSelect(scope + 'To');
    if (scope === 'ov') {
        SLS_OV_STATE = { preset: 'custom', start_date: s, end_date: e };
        document.getElementById('ovDateBox').classList.add('d-none');
        slsMarkActiveChip('ovChipsRow', 'custom');
        slsLoadOverview();
    } else if (scope === 'bill') {
        SLS_BILL_STATE = { preset: 'custom', start_date: s, end_date: e };
        document.getElementById('billDateBox').classList.add('d-none');
        slsMarkActiveChip('billChipsRow', 'custom');
        slsLoadBills();
    } else if (scope === 'vd') {
        SLS_VD_STATE.preset = 'custom';
        SLS_VD_STATE.start_date = s;
        SLS_VD_STATE.end_date = e;
        SLS_VD_STATE.person = 'all';
        document.getElementById('vdDateBox').classList.add('d-none');
        slsMarkActiveChip('vdChipsRow', 'custom');
        slsLoadVoids();
    } else {
        SLS_BS_STATE.preset = 'custom';
        SLS_BS_STATE.start_date = s;
        SLS_BS_STATE.end_date = e;
        document.getElementById('bsDateBox').classList.add('d-none');
        slsMarkActiveChip('bsChipsRow', 'custom');
        slsLoadBestSelling();
    }
}

/* ==================== TAB 1: TỔNG QUAN ==================== */
async function slsSetOverviewPeriod(preset) {
    SLS_OV_STATE.preset = preset;
    if (preset !== 'custom') {
        SLS_OV_STATE.start_date = '';
        SLS_OV_STATE.end_date = '';
        document.getElementById('ovDateBox')?.classList.add('d-none');
    }
    slsMarkActiveChip('ovChipsRow', preset);
    await slsLoadOverview();
}

async function slsLoadOverview() {
    const p = new URLSearchParams({
        preset: SLS_OV_STATE.preset,
        start_date: SLS_OV_STATE.start_date || '',
        end_date: SLS_OV_STATE.end_date || ''
    });
    const res = await fetch('/bamboo/api/sales/overview?' + p.toString(), { headers: slsApiHeaders(false) });
    if (res.ok) {
        SLS_OV_DATA = await res.json();
        slsRenderOverview();
    }
}

function slsDeltaHtml(delta, suffix) {
    if (delta === null || delta === undefined) {
        return `<span style="color:#5B6660;">— so với ${slsEsc(suffix)}</span>`;
    }
    if (delta >= 0) {
        return `<span class="sls-up">▲ ${Math.abs(delta).toString().replace('.', ',')}% so với ${slsEsc(suffix)}</span>`;
    }
    return `<span class="sls-down">▼ ${Math.abs(delta).toString().replace('.', ',')}% so với ${slsEsc(suffix)}</span>`;
}

function slsRenderOverview() {
    const d = SLS_OV_DATA;
    if (!d || !d.cards) return;
    const c = d.cards;
    const period = d.period || {};

    const netVal = Number(c.net_cashflow?.net || 0);
    const netSign = netVal > 0 ? '+' : '';
    const netCls = netVal >= 0 ? 'sls-green' : 'sls-red';

    const avgDeltaStr = (c.bills?.avg_delta_pct !== null && c.bills?.avg_delta_pct !== undefined)
        ? (c.bills.avg_delta_pct >= 0
            ? `<span class="sls-up">▲ ${Math.abs(c.bills.avg_delta_pct)}%</span>`
            : `<span class="sls-down">▼ ${Math.abs(c.bills.avg_delta_pct)}%</span>`)
        : '';

    document.getElementById('ovKpiGrid').innerHTML = `
        <div class="sls-card">
            <div class="sls-kpi-label">Đã thu ${slsEsc(c.paid?.short_range || '')}</div>
            <div class="sls-kpi-val">${slsFmtFull(c.paid?.value || 0)}</div>
            <div class="sls-kpi-sub">${slsDeltaHtml(c.paid?.delta_pct, c.paid?.compare_label || '')}</div>
        </div>
        <div class="sls-card">
            <div class="sls-kpi-label">Bàn đã thanh toán</div>
            <div class="sls-kpi-val">${Number(c.bills?.count || 0)}</div>
            <div class="sls-kpi-sub">TB/bàn ${slsFmtFull(c.bills?.avg_per_bill || 0)} ${avgDeltaStr}</div>
        </div>
        <div class="sls-card">
            <div class="sls-kpi-label">Thu – Chi (đã nhập)</div>
            <div class="sls-kpi-val ${netCls}">${netSign}${slsFmtCompact(netVal)}</div>
            <div class="sls-kpi-sub">chi ${slsFmtCompact(c.net_cashflow?.expense || 0)}</div>
        </div>
        <button type="button" class="sls-card sls-kpi-clickable" onclick="slsJumpToVoids()">
            <div class="sls-kpi-label">Đã huỷ</div>
            <div class="sls-kpi-val sls-red">${Number(c.voids?.count || 0)} lượt</div>
            <div class="sls-kpi-sub">${Number(c.voids?.mistake_pct || 0)}% bấm nhầm / sai bàn · chạm xem</div>
        </button>
    `;

    // R2: Single-day period ("Hôm nay" / "Hôm qua") shows hourly revenue 09..23 instead of 1 giant daily bar
    const isSingleDay = !!d.is_single_day && Array.isArray(d.hourly_bars) && d.hourly_bars.length > 0;
    const chartTitleEl = document.getElementById('ovChartTitle');
    if (isSingleDay) {
        if (chartTitleEl) chartTitleEl.innerText = 'Doanh thu theo giờ';
        const hBars = d.hourly_bars || [];
        const maxHRev = Math.max(1, ...hBars.map(b => Number(b.revenue || 0)));
        document.getElementById('ovDailyBars').innerHTML = hBars.map(b => {
            const rev = Number(b.revenue || 0);
            const hPct = rev > 0 ? Math.max(12, Math.round((rev / maxHRev) * 100)) : 4;
            return `<button type="button" class="sls-bar-col" data-date="${slsEsc(b.date)}" data-hour="${slsEsc(b.hour)}" title="${slsEsc(b.display_label)}: ${slsFmtFull(rev)} (${b.bills_count} bill)" onclick="slsJumpToDayBills('${slsEsc(b.date)}')">
                <div class="sls-bar-fill ${b.is_highest ? 'highest' : ''}" style="height:${hPct}%;"></div>
                <div style="font-size:9.5px;color:#5B6660;margin-top:3px;line-height:1;">${slsEsc(b.label)}</div>
            </button>`;
        }).join('');

        const hh = d.highest_hour;
        const hiLbl = (hh && Number(hh.revenue) > 0) ? `${hh.short_label} · cao nhất ${slsFmtCompact(hh.revenue)}` : 'Chưa phát sinh doanh thu';
        document.getElementById('ovDailyAxis').innerHTML = `<span>09:00</span><span>${slsEsc(hiLbl)}</span><span>23:00</span>`;
    } else {
        if (chartTitleEl) chartTitleEl.innerText = 'Doanh thu theo ngày';
        const bars = d.daily_bars || [];
        const maxRev = Math.max(1, ...bars.map(b => Number(b.revenue || 0)));
        document.getElementById('ovDailyBars').innerHTML = bars.map(b => {
            const rev = Number(b.revenue || 0);
            const hPct = rev > 0 ? Math.max(12, Math.round((rev / maxRev) * 100)) : 4;
            return `<button type="button" class="sls-bar-col" data-date="${slsEsc(b.date)}" title="${slsEsc(b.display_date)}: ${slsFmtFull(rev)}" onclick="slsJumpToDayBills('${slsEsc(b.date)}')">
                <div class="sls-bar-fill ${b.is_highest ? 'highest' : ''}" style="height:${hPct}%;"></div>
            </button>`;
        }).join('');

        const firstLbl = bars.length ? bars[0].short_label : '';
        const lastLbl = bars.length ? bars[bars.length - 1].short_label : '';
        const hi = d.highest_day;
        const hiLbl = (hi && Number(hi.revenue) > 0) ? `${hi.short_label} · cao nhất ${slsFmtCompact(hi.revenue)}` : 'Chưa phát sinh doanh thu';
        document.getElementById('ovDailyAxis').innerHTML = `<span>${slsEsc(firstLbl)}</span><span>${slsEsc(hiLbl)}</span><span>${slsEsc(lastLbl)}</span>`;
    }

    // Payment mix
    const pMix = d.payment_mix || [];
    const pColors = { cash: '#0E7C86', card: '#D97706', bank_qr: '#14221B', other: '#64748B' };
    document.getElementById('ovPayBar').innerHTML = pMix.map(pm => {
        const w = Math.max(pm.percent, pm.amount > 0 ? 3 : 0);
        return `<div class="sls-stack-seg" style="width:${w}%;background:${pColors[pm.key] || '#64748B'};"></div>`;
    }).join('');
    document.getElementById('ovPayRows').innerHTML = pMix.map(pm => `
        <div class="sls-mix-row">
            <div class="sls-mix-left">
                <span class="sls-swatch" style="background:${pColors[pm.key] || '#64748B'};"></span>
                <span>${slsEsc(pm.label)} · ${pm.count} bill</span>
            </div>
            <strong>${slsFmtCompact(pm.amount)} · ${pm.percent}%</strong>
        </div>
    `).join('') || '<div class="text-muted small py-1">Chưa có giao dịch trong kỳ.</div>';

    document.getElementById('ovCashDefaultNote').classList.toggle('d-none', !period.show_cash_default_note);

    // Area mix
    const aMix = d.area_mix || [];
    const aColors = { beach: '#0E7C86', indoor: '#C8B89A', other: '#94A3B8' };
    document.getElementById('ovAreaBar').innerHTML = aMix.map(am => {
        const w = Math.max(am.percent, am.revenue > 0 ? 3 : 0);
        return `<div class="sls-stack-seg" style="width:${w}%;background:${aColors[am.key] || '#94A3B8'};"></div>`;
    }).join('');
    document.getElementById('ovAreaSummary').innerHTML = aMix.map(am =>
        `<span>${slsEsc(am.label)} ${slsFmtCompact(am.revenue)} · ${am.percent}%</span>`
    ).join('') || '<span class="text-muted">Chưa có dữ liệu khu vực</span>';
}

function slsJumpToDayBills(isoDate) {
    SLS_BILL_STATE = { preset: 'custom', start_date: isoDate, end_date: isoDate };
    slsMarkActiveChip('billChipsRow', 'custom');
    slsSwitchTab('hoadon');
    slsLoadBills();
}

function slsOpenZReportSheet() {
    const z = SLS_OV_DATA?.zreport_preview || {};
    const recentHtml = (z.recent_zreports || []).map(rz => `
        <div class="d-flex justify-content-between py-1" style="font-size:12.5px;border-bottom:1px dashed #E5E0D5;">
            <span>#${rz.id} · ${slsEsc(rz.report_date)} (${rz.real_bills_count} bill)</span>
            <strong>${slsFmtFull(rz.real_revenue)}</strong>
        </div>
    `).join('');

    document.getElementById('zReportSheetBody').innerHTML = `
        <div class="mb-3" style="background:#F6F3EC;border-radius:14px;padding:12px;">
            <div class="d-flex justify-content-between mb-1"><span>Ngày chốt</span><strong>${slsEsc(z.report_date || '')} (${slsEsc(z.report_time || '')})</strong></div>
            <div class="d-flex justify-content-between mb-1"><span>Đã thu thực tế (${Number(z.real_bills_count || 0)} bill)</span><strong style="color:#0E7C86;">${slsFmtFull(z.real_revenue || 0)}</strong></div>
            <div class="d-flex justify-content-between mb-1"><span>Tiền mặt</span><strong>${slsFmtFull(z.cash_revenue || 0)}</strong></div>
            <div class="d-flex justify-content-between mb-1"><span>Quẹt thẻ POS</span><strong>${slsFmtFull(z.card_revenue || 0)}</strong></div>
            <div class="d-flex justify-content-between mb-1"><span>Chuyển khoản / QR</span><strong>${slsFmtFull(z.bank_revenue || 0)}</strong></div>
            <div class="d-flex justify-content-between mb-1"><span>Giảm giá / VIP</span><strong>-${slsFmtFull(z.discount_total || 0)}</strong></div>
            <div class="d-flex justify-content-between mb-1"><span>Món bị huỷ hôm nay</span><strong>${Number(z.voids_count || 0)} lượt (${slsFmtFull(z.voids_amount || 0)})</strong></div>
            <div class="d-flex justify-content-between mb-1"><span>Bàn đang mở hiện tại</span><strong>${Number(z.open_tables_count || 0)} bàn (${slsFmtFull(z.open_tables_amount || 0)})</strong></div>
            <div class="d-flex justify-content-between"><span>Đơn test (tách riêng)</span><strong>${Number(z.test_bills_count || 0)} bill</strong></div>
        </div>
        <button type="button" class="sls-btn-primary w-100 mb-3" id="btnConfirmZReport" onclick="slsSubmitZReport()">Xác nhận chốt ca & in 80mm</button>
        ${recentHtml ? '<div class="fw-bold mb-1" style="font-size:13px;">Lịch sử chốt ca gần đây</div>' + recentHtml : ''}
    `;
    slsOpenSheet('salesZReportSheet');
}

async function slsSubmitZReport() {
    const btn = document.getElementById('btnConfirmZReport');
    if (btn) { btn.disabled = true; btn.innerText = 'Đang gửi lệnh in 80mm...'; }
    try {
        const res = await fetch('/bamboo/api/sales/zreport/close', {
            method: 'POST',
            headers: slsApiHeaders(true),
            body: JSON.stringify({})
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            slsToast(data.message || 'Lỗi chốt ca!', 'error');
            return;
        }
        slsToast(data.message || 'Đã chốt ca & gửi in 80mm!');
        slsCloseSheet('salesZReportSheet');
        await slsLoadOverview();
    } finally {
        if (btn) { btn.disabled = false; btn.innerText = 'Xác nhận chốt ca & in 80mm'; }
    }
}

function slsOpenDaysSheet() {
    const bars = [...(SLS_OV_DATA?.daily_bars || [])].reverse();
    document.getElementById('daysSheetBody').innerHTML = bars.map(b => `
        <button type="button" class="sls-bill-row" onclick="slsCloseSheet('salesDaysSheet'); slsJumpToDayBills('${slsEsc(b.date)}');">
            <div>
                <div class="fw-bold" style="font-size:14px;">${slsEsc(b.display_date)}</div>
                <div style="font-size:12px;color:#5B6660;">${b.bills_count} bill</div>
            </div>
            <div class="sls-bill-amt">${slsFmtFull(b.revenue)} <span style="color:#94A3B8;">›</span></div>
        </button>
    `).join('') || '<div class="text-muted py-3 text-center">Chưa có dữ liệu.</div>';
    slsOpenSheet('salesDaysSheet');
}

/* ==================== TAB 2: HOÁ ĐƠN ==================== */
async function slsSetBillPeriod(preset) {
    SLS_BILL_STATE.preset = preset;
    if (preset !== 'custom') {
        SLS_BILL_STATE.start_date = '';
        SLS_BILL_STATE.end_date = '';
        document.getElementById('billDateBox')?.classList.add('d-none');
    }
    slsMarkActiveChip('billChipsRow', preset);
    await slsLoadBills();
}

function slsDebounceBills() {
    clearTimeout(SLS_BILL_SEARCH_TIMER);
    SLS_BILL_SEARCH_TIMER = setTimeout(() => slsLoadBills(), 250);
}

async function slsSetBillSub(sub) {
    SLS_BILL_SUB = sub === 'deleted' ? 'deleted' : 'active';
    document.getElementById('billSubActiveBtn')?.classList.toggle('active', SLS_BILL_SUB === 'active');
    document.getElementById('billSubDeletedBtn')?.classList.toggle('active', SLS_BILL_SUB === 'deleted');
    document.getElementById('billActivePane')?.classList.toggle('d-none', SLS_BILL_SUB !== 'active');
    document.getElementById('billDeletedPane')?.classList.toggle('d-none', SLS_BILL_SUB !== 'deleted');
    if (SLS_BILL_SUB === 'deleted') {
        SLS_DEL_BILLS_PAGE = 1;
        await slsLoadDeletedBills(false);
    } else {
        await slsLoadBills(); // the period may have changed while "Đã xoá" was open
    }
}

async function slsLoadBills() {
    if (SLS_BILL_SUB === 'deleted') {
        SLS_DEL_BILLS_PAGE = 1;
        await slsLoadDeletedBills(false);
        return;
    }
    const p = new URLSearchParams({
        preset: SLS_BILL_STATE.preset,
        start_date: SLS_BILL_STATE.start_date || '',
        end_date: SLS_BILL_STATE.end_date || '',
        q: document.getElementById('billSearchInput')?.value || '',
        payment: document.getElementById('billPaymentSelect')?.value || 'all',
        test_mode: document.getElementById('billTestFilterSelect')?.value || 'real'
    });
    const res = await fetch('/bamboo/api/sales/bills?' + p.toString(), { headers: slsApiHeaders(false) });
    if (res.ok) {
        SLS_BILL_DATA = await res.json();
        slsRenderBills();
    }
}

function slsRenderBills() {
    const d = SLS_BILL_DATA || {};
    const period = d.period || {};
    const sum = d.summary || {};
    const bills = d.bills || [];

    const activeBtn = document.getElementById('billSubActiveBtn');
    const delBtn = document.getElementById('billSubDeletedBtn');
    if (activeBtn) activeBtn.textContent = `Đang có · ${Number(sum.active_count ?? sum.count ?? 0)}`;
    if (delBtn && sum.deleted_count !== undefined) delBtn.textContent = `Đã xoá · ${Number(sum.deleted_count || 0)}`;

    const periodTitle = period.preset === 'custom' && period.start_date === period.end_date
        ? (bills[0]?.date_display ? ('Ngày ' + bills[0].date_display) : period.chip_label)
        : (period.chip_label || 'Hôm nay');

    document.getElementById('billCountLabel').innerText = `${periodTitle} · ${Number(sum.count || 0)} bill`;
    document.getElementById('billTotalLabel').innerText = slsFmtFull(sum.total_amount || 0);

    if (!bills.length) {
        document.getElementById('billsListCard').innerHTML = '<div class="text-center text-muted py-4" style="font-size:13.5px;">Không có hoá đơn phù hợp bộ lọc.</div>';
        return;
    }

    document.getElementById('billsListCard').innerHTML = bills.map(b => `
        <button type="button" class="sls-bill-row" data-session-id="${b.id}" onclick="slsOpenBillDetail(${b.id})">
            <span class="sls-bill-time">${slsEsc(b.time_display)}</span>
            <div class="sls-bill-info">
                <div class="sls-bill-title">${slsEsc(b.table_name)} · ${b.guest_count} khách ${b.is_test ? `<span class="badge bg-warning text-dark">${slsEsc(b.test_label || 'Đơn thử · không rõ ai đánh dấu')}</span>` : ''}</div>
                <div style="font-size:11px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">#${slsEsc(b.session_code)}${period.preset !== 'today' && period.preset !== 'yesterday' ? ' · ' + slsEsc(b.date_display) : ''}</div>
            </div>
            <span class="sls-pay-pill ${slsEsc(b.payment_group)}">${slsEsc(b.payment_label)}</span>
            <span class="sls-bill-amt">${slsFmtDot(b.total_amount)} <span style="color:#94A3B8;">›</span></span>
        </button>
    `).join('');
}

async function slsLoadDeletedBills(append = false) {
    const seq = ++SLS_DEL_BILLS_SEQ;
    const listEl = document.getElementById('billsDeletedList');
    if (!append && listEl) {
        listEl.innerHTML = '<div class="sls-card text-center py-4 text-muted">Đang tải hoá đơn đã xoá...</div>';
    }
    const p = new URLSearchParams({
        preset: SLS_BILL_STATE.preset || 'this_month',
        start_date: SLS_BILL_STATE.start_date || '',
        end_date: SLS_BILL_STATE.end_date || '',
        page: String(SLS_DEL_BILLS_PAGE)
    });
    try {
        const res = await fetch('/bamboo/api/sales/deleted-bills?' + p.toString(), { headers: slsApiHeaders(false) });
        if (seq !== SLS_DEL_BILLS_SEQ) return;
        if (!res.ok) {
            if (listEl) listEl.innerHTML = `<div class="sls-card text-danger py-3">Không tải được hoá đơn đã xoá (HTTP ${res.status}).</div>`;
            return;
        }
        const json = await res.json();
        if (seq !== SLS_DEL_BILLS_SEQ) return;
        if (append && SLS_DEL_BILLS_DATA && Array.isArray(SLS_DEL_BILLS_DATA.rows)) {
            json.rows = SLS_DEL_BILLS_DATA.rows.concat(json.rows || []);
        }
        SLS_DEL_BILLS_DATA = json;
        slsRenderDeletedBills();
    } catch (e) {
        if (seq === SLS_DEL_BILLS_SEQ && listEl) {
            listEl.innerHTML = '<div class="sls-card text-danger py-3">Lỗi kết nối khi tải hoá đơn đã xoá.</div>';
        }
    }
}

function slsRenderDeletedBills() {
    const d = SLS_DEL_BILLS_DATA || {};
    const counts = d.counts || { active: 0, deleted: 0 };
    const sum = d.summary || { count: 0, total_amount: 0 };
    const rows = Array.isArray(d.rows) ? d.rows : [];
    const activeBtn = document.getElementById('billSubActiveBtn');
    const delBtn = document.getElementById('billSubDeletedBtn');
    if (activeBtn) activeBtn.textContent = `Đang có · ${Number(counts.active || 0)}`;
    if (delBtn) delBtn.textContent = `Đã xoá · ${Number(counts.deleted || 0)}`;

    const periodLbl = d.period?.chip_label || d.period?.label || 'Tháng này';
    const sumEl = document.getElementById('billDelSummaryLabel');
    const totEl = document.getElementById('billDelTotalLabel');
    if (sumEl) sumEl.textContent = `${periodLbl} · ${Number(sum.count || 0)} hoá đơn đã xoá`;
    if (totEl) totEl.textContent = `${slsFmtVoidAmt(sum.total_amount)} ₫`;

    const listEl = document.getElementById('billsDeletedList');
    if (!listEl) return;
    if (rows.length === 0) {
        listEl.innerHTML = '<div class="sls-card text-center py-4" style="color:#5B6B70;font-weight:600;">Không có hoá đơn đã xoá nào trong khoảng thời gian này</div>';
        return;
    }

    const groups = [];
    const gmap = {};
    rows.forEach(r => {
        const k = r.day_heading || r.date_short || '';
        if (!gmap[k]) { gmap[k] = { heading: k, items: [] }; groups.push(gmap[k]); }
        gmap[k].items.push(r);
    });

    const mobileHtml = `<div class="d-lg-none">` + groups.map(g => {
        const itemsHtml = g.items.map(r => {
            const tag = r.is_test ? `<span class="sls-void-badge">Đơn thử</span>` : '';
            return `<button type="button" class="sls-void-row is-clickable" data-void-id="${Number(r.id)}" onclick="slsOpenVoidDetail(${Number(r.id)})">
                <span class="sls-void-tm">${slsEsc(r.time_display)}</span>
                <div class="sls-void-mid">
                    <div class="sls-void-name">${slsEsc(r.table_name)} · ${Number(r.guest_count || 1)} khách${tag}</div>
                    <div class="sls-void-meta">${slsEsc(r.person_label)} · ${slsEsc(r.reason_display)}</div>
                </div>
                <span class="sls-void-amt">${slsFmtVoidAmt(r.amount_cancelled)} ›</span>
            </button>`;
        }).join('');
        return `<div><div class="sls-void-day-title">${slsEsc(g.heading)}</div><div class="sls-void-list-card">${itemsHtml}</div></div>`;
    }).join('') + `</div>`;

    const tableRows = rows.map(r => {
        const tag = r.is_test ? `<span class="sls-void-badge">Đơn thử</span>` : '';
        return `<tr class="is-clickable" data-void-id="${Number(r.id)}" onclick="slsOpenVoidDetail(${Number(r.id)})">
            <td><b>${slsEsc(r.time_display)}</b> <span style="color:#5B6B70;">${slsEsc(r.date_short)}</span></td>
            <td><b>${slsEsc(r.table_name)} · ${Number(r.guest_count || 1)} khách</b>${tag}</td>
            <td>${slsEsc(r.person_label)}</td>
            <td>${slsEsc(r.reason_display)}</td>
            <td class="text-end"><b>${slsFmtVoidAmt(r.amount_cancelled)}</b> ›</td>
        </tr>`;
    }).join('');

    const desktopHtml = `<div class="d-none d-lg-block sls-card" style="padding:4px 10px;overflow-x:auto;">
        <table class="sls-void-table">
            <tr><th>Xoá lúc</th><th>Hoá đơn</th><th>Người xoá</th><th>Lý do</th><th class="text-end">Số tiền</th></tr>
            ${tableRows}
        </table>
    </div>`;

    const moreHtml = d.has_more
        ? `<div class="mt-2"><button type="button" class="btn btn-light w-100 fw-bold" style="min-height:44px;border-radius:12px;border:1px solid #DCD6CB;background:#fff;" onclick="SLS_DEL_BILLS_PAGE++; slsLoadDeletedBills(true);">Xem thêm</button></div>`
        : '';

    listEl.innerHTML = mobileHtml + desktopHtml + moreHtml;
}

async function slsOpenBillDetail(sessionId) {
    SLS_BILL_ITEMS_EXPANDED = false;
    const res = await fetch(`/bamboo/api/sales/bills/${sessionId}`, { headers: slsApiHeaders(false) });
    if (!res.ok) {
        slsToast('Không tải được chi tiết hoá đơn!', 'error');
        return;
    }
    const data = await res.json();
    SLS_CURRENT_BILL = data.bill;
    slsRenderBillSheet();
    slsOpenSheet('salesBillSheet');
}

function slsRenderBillSheet() {
    const b = SLS_CURRENT_BILL;
    if (!b) return;
    document.getElementById('billSheetTitle').innerText = `${b.table_name} · ${b.time_display}`;
    document.getElementById('billSheetSub').innerText = `#${b.session_code} · mở ${b.opened_display}`;

    const items = b.items || [];
    let itemsHtml = '';
    if (!SLS_BILL_ITEMS_EXPANDED && items.length > 4) {
        const shown = items.slice(0, 3);
        const rest = items.slice(3);
        const restSum = rest.reduce((s, x) => s + Number(x.subtotal || 0), 0);
        itemsHtml = shown.map(it => `
            <div class="sls-bill-line">
                <span>${slsEsc(it.name)} ×${it.quantity}</span>
                <span>${slsFmtDot(it.subtotal)}</span>
            </div>
        `).join('') + `
            <button type="button" class="sls-bill-line w-100 bg-transparent border-0 text-start" style="color:#5B6660;cursor:pointer;min-height:44px;align-items:center;" onclick="SLS_BILL_ITEMS_EXPANDED=true; slsRenderBillSheet();">
                <span>+ ${rest.length} món khác</span>
                <span>${slsFmtDot(restSum)}</span>
            </button>
        `;
    } else {
        itemsHtml = items.map(it => `
            <div class="sls-bill-line">
                <span>${slsEsc(it.name)} ×${it.quantity}</span>
                <span>${slsFmtDot(it.subtotal)}</span>
            </div>
        `).join('') || '<div class="text-muted small py-1">Không có dòng món nào.</div>';
    }

    const discHtml = Number(b.discount_amount || 0) > 0
        ? `<div class="sls-bill-line" style="color:#B91C1C;"><span>Giảm giá</span><span>-${slsFmtDot(b.discount_amount)}</span></div>`
        : '';

    const payOpts = [
        { key: 'cash', label: 'Tiền mặt' },
        { key: 'card', label: 'Thẻ' },
        { key: 'bank_qr', label: 'CK / QR' }
    ];
    const payButtonsHtml = payOpts.map(opt => {
        const isAct = b.payment_group === opt.key;
        return `<button type="button" class="sls-pay-opt ${isAct ? 'active' : ''}" data-pay="${opt.key}" onclick="slsPromptPayChange('${opt.key}', '${opt.label}')">
            ${opt.label}${isAct ? ' ✓' : ''}
        </button>`;
    }).join('');

    const curLang = (b.bill_lang || 'vi').toUpperCase();
    const corrs = b.payment_corrections || [];
    const corrBadge = corrs.length > 0
        ? `<div class="mt-2 p-2 rounded-3" style="background:#F0F9FA;font-size:12px;">
            <strong>Đã sửa cách trả gần nhất:</strong> ${slsEsc(corrs[0].from_label)} → ${slsEsc(corrs[0].to_label)} bởi ${slsEsc(corrs[0].admin_name)} (${slsEsc(corrs[0].created_at)})
           </div>`
        : '';

    const langs = [
        {c:'vi', l:'VI'}, {c:'en', l:'EN'}, {c:'ru', l:'RU'}, {c:'de', l:'DE'},
        {c:'fr', l:'FR'}, {c:'ja', l:'JA'}, {c:'ko', l:'KO'}, {c:'zh', l:'ZH'}
    ];

    const printHistHtml = (b.print_history || []).map(pj => `
        <div class="d-flex justify-content-between py-1" style="font-size:12px;border-bottom:1px dashed #E5E0D5;">
            <span>#${pj.id} · ${slsEsc(pj.job_type)} (${slsEsc(pj.paper_width)})</span>
            <span>${slsEsc(pj.status)} · ${slsEsc(pj.created_at)}</span>
        </div>
    `).join('') || '<div class="text-muted small">Chưa có lịch sử in.</div>';

    const testLineHtml = b.is_test
        ? `<div class="mb-2 px-2 py-1 rounded-3" style="background:#FEF3C7;border:1px solid #FDE68A;color:#92400E;font-size:12.5px;font-weight:700;">${slsEsc(b.test_label || 'Đơn thử · không rõ ai đánh dấu')}</div>`
        : '';

    document.getElementById('billSheetBody').innerHTML = `
        ${testLineHtml}
        <div class="pb-2 mb-2" style="border-bottom:1px solid #E5E0D5;">
            ${itemsHtml}
            ${discHtml}
        </div>
        <div class="d-flex justify-content-between align-items-center fw-bold mb-3" style="font-size:16px;">
            <span>Thực thu</span>
            <span>${slsFmtFull(b.total_amount)}</span>
        </div>

        <div style="font-size:12.5px;color:#5B6660;font-weight:700;">Cách trả (sửa nếu nhân viên chọn nhầm — có ghi lại)</div>
        <div class="sls-pay-opt-grid">${payButtonsHtml}</div>
        <div id="slsPayConfirmBox" class="d-none p-2 mb-2 rounded-3" style="background:#FEF3C7;border:1px solid #FDE68A;"></div>
        ${corrBadge}

        <div class="sls-cta-pair mt-2">
            <button type="button" class="sls-btn-primary" id="btnBillReprint" onclick="document.getElementById('slsReprintLangBox').classList.toggle('d-none')">
                In lại hoá đơn · ${curLang} ▼
            </button>
            <button type="button" class="sls-btn-secondary" id="btnBillMore" onclick="document.getElementById('slsBillMoreBox').classList.toggle('d-none')">
                Thêm ⋯
            </button>
        </div>
        <div class="text-center mt-2" style="font-size:11.5px;color:#5B6660;">
            "Thêm ⋯": đánh dấu đơn thử · xem lịch sử in · huỷ bill (chỉ chủ, có lý do)
        </div>

        <div id="slsReprintLangBox" class="d-none mt-3 p-3 rounded-3" style="background:#F6F3EC;">
            <div class="fw-bold mb-1" style="font-size:13px;">Chọn ngôn ngữ in lại (80mm qua máy in quầy)</div>
            <div class="sls-lang-grid">
                ${langs.map(lg => `<button type="button" class="sls-lang-btn ${(b.bill_lang||'vi')===lg.c?'active':''}" onclick="slsDoReprint('${lg.c}')">${lg.l}</button>`).join('')}
            </div>
        </div>

        <div id="slsBillMoreBox" class="d-none mt-3 p-3 rounded-3" style="background:#F6F3EC;">
            <div class="d-flex flex-column gap-2">
                <button type="button" class="sls-btn-secondary w-100" onclick="slsToggleBillTest()">
                    ${b.is_test ? 'Bỏ đánh dấu đơn thử (tính doanh thu thật)' : 'Đánh dấu đơn thử (loại khỏi doanh thu)'}
                </button>
                <div class="p-2 rounded-3 bg-white border">
                    <div class="fw-bold mb-1" style="font-size:12.5px;">Lịch sử in & sửa cách trả</div>
                    ${printHistHtml}
                </div>
                ${SLS_IS_OWNER ? `
                <div class="p-2 rounded-3 bg-white border border-danger">
                    <div class="fw-bold text-danger mb-1" style="font-size:12.5px;">Xoá hoá đơn (vẫn lưu lại · chỉ Chủ quán)</div>
                    <input type="text" class="sls-search-input mb-2" id="slsVoidReasonInput" placeholder="Nhập lý do xoá hoá đơn...">
                    <button type="button" class="btn btn-danger w-100 fw-bold" style="min-height:44px;border-radius:10px;" onclick="slsDoVoidBill()">Xoá hoá đơn (vẫn lưu lại)</button>
                </div>` : ''}
            </div>
        </div>
    `;
}

function slsPromptPayChange(toKey, toLabel) {
    const b = SLS_CURRENT_BILL;
    if (!b || b.payment_group === toKey) return;
    const box = document.getElementById('slsPayConfirmBox');
    box.innerHTML = `
        <div class="fw-bold mb-1" style="font-size:13px;color:#78350F;">Xác nhận đổi cách trả từ "${slsEsc(b.payment_label)}" sang "${slsEsc(toLabel)}"?</div>
        <input type="text" class="sls-search-input mb-2" id="slsPayReasonInput" placeholder="Ghi chú lý do (không bắt buộc)">
        <div class="d-flex gap-2">
            <button type="button" class="sls-btn-primary flex-grow-1" style="min-height:44px;" onclick="slsConfirmPayChange('${toKey}')">Xác nhận sửa</button>
            <button type="button" class="sls-btn-secondary" style="min-height:44px;" onclick="document.getElementById('slsPayConfirmBox').classList.add('d-none')">Huỷ</button>
        </div>
    `;
    box.classList.remove('d-none');
}

async function slsConfirmPayChange(toMethod) {
    const b = SLS_CURRENT_BILL;
    if (!b) return;
    const reason = document.getElementById('slsPayReasonInput')?.value || '';
    const res = await fetch(`/bamboo/api/sales/bills/${b.id}/payment-method`, {
        method: 'POST',
        headers: slsApiHeaders(true),
        body: JSON.stringify({ to_method: toMethod, reason })
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
        slsToast(data.message || 'Không thể sửa cách trả!', 'error');
        return;
    }
    slsToast(data.message || 'Đã cập nhật cách trả!');
    await Promise.all([slsOpenBillDetail(b.id), slsLoadBills(), slsLoadOverview()]);
}

async function slsDoReprint(lang) {
    const b = SLS_CURRENT_BILL;
    if (!b) return;
    const res = await fetch(`/bamboo/api/sales/bills/${b.id}/reprint`, {
        method: 'POST',
        headers: slsApiHeaders(true),
        body: JSON.stringify({ lang, paper_width: '80mm' })
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
        slsToast(data.message || 'Lỗi in lại!', 'error');
        return;
    }
    slsToast(data.message || 'Đã gửi lệnh in lại!');
    await slsOpenBillDetail(b.id);
}

async function slsToggleBillTest() {
    const b = SLS_CURRENT_BILL;
    if (!b) return;
    const res = await fetch(`/bamboo/api/sales/bills/${b.id}/toggle-test`, {
        method: 'POST',
        headers: slsApiHeaders(true),
        body: JSON.stringify({})
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
        slsToast(data.message || 'Lỗi cập nhật đơn thử!', 'error');
        return;
    }
    slsToast(data.message);
    await Promise.all([slsOpenBillDetail(b.id), slsLoadBills(), slsLoadOverview()]);
}

async function slsDoVoidBill() {
    const b = SLS_CURRENT_BILL;
    if (!b) return;
    const reason = (document.getElementById('slsVoidReasonInput')?.value || '').trim();
    if (!reason) {
        slsToast('Vui lòng nhập lý do huỷ bill.', 'warning');
        return;
    }
    const res = await fetch(`/bamboo/api/sales/bills/${b.id}/void`, {
        method: 'POST',
        headers: slsApiHeaders(true),
        body: JSON.stringify({ reason })
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
        slsToast(data.message || 'Không thể huỷ bill!', 'error');
        return;
    }
    slsToast(data.message);
    slsCloseSheet('salesBillSheet');
    await Promise.all([slsLoadBills(), slsLoadOverview(), slsLoadBestSelling()]);
}

/* ==================== TAB 3: MÓN BÁN CHẠY ==================== */
async function slsSetBestPeriod(preset) {
    SLS_BS_STATE.preset = preset;
    if (preset !== 'custom') {
        SLS_BS_STATE.start_date = '';
        SLS_BS_STATE.end_date = '';
        document.getElementById('bsDateBox')?.classList.add('d-none');
    }
    slsMarkActiveChip('bsChipsRow', preset);
    await slsLoadBestSelling();
}

function slsSetBestGroup(group) {
    SLS_BS_STATE.group = group;
    document.querySelectorAll('#bsGroupSeg .sls-seg-btn').forEach(b => b.classList.toggle('active', b.dataset.group === group));
    slsRenderBestSelling();
}

async function slsSetBestSort(sort) {
    SLS_BS_STATE.sort = sort;
    document.getElementById('bsSortRevBtn').classList.toggle('active', sort === 'revenue');
    document.getElementById('bsSortQtyBtn').classList.toggle('active', sort === 'qty');
    await slsLoadBestSelling();
}

async function slsLoadBestSelling() {
    const p = new URLSearchParams({
        preset: SLS_BS_STATE.preset,
        start_date: SLS_BS_STATE.start_date || '',
        end_date: SLS_BS_STATE.end_date || '',
        sort: SLS_BS_STATE.sort || 'revenue',
        limit: 50
    });
    const res = await fetch('/bamboo/api/reports/best-selling?' + p.toString(), { headers: slsApiHeaders(false) });
    if (res.ok) {
        SLS_BS_DATA = await res.json();
        slsRenderBestSelling();
    }
}

function slsRenderBestSelling() {
    const d = SLS_BS_DATA || {};
    const secKey = SLS_BS_STATE.group === 'drink' ? 'drink_section' : (SLS_BS_STATE.group === 'service' ? 'service_section' : 'food_section');
    const sec = d[secKey] || { items: [], less_sold: [] };
    const cmpLabel = d.filter?.compare_label || 'kỳ trước';
    const items = (sec.items || []).filter(it => Number(it.total_qty || 0) > 0).slice(0, 35);
    const allOrShown = items.length ? items : (sec.items || []).slice(0, 10);

    document.getElementById('bsItemsList').innerHTML = allOrShown.map(it => {
        const isTop3 = Number(it.rank || 99) <= 3;
        const delta = it.qty_delta_pct;
        const deltaHtml = (delta === null || delta === undefined)
            ? `— so với ${slsEsc(cmpLabel)}`
            : (delta >= 0
                ? `<span class="sls-up">▲ ${Math.abs(delta).toString().replace('.', ',')}%</span> so với ${slsEsc(cmpLabel)}`
                : `<span class="sls-down">▼ ${Math.abs(delta).toString().replace('.', ',')}%</span> so với ${slsEsc(cmpLabel)}`);
        const revDisplay = Number(it.gross_revenue || 0) >= 1000000 ? slsFmtCompact(it.gross_revenue) : slsFmtFull(it.gross_revenue);

        return `<button type="button" class="sls-item-row" onclick="slsOpenDishHistory('${slsEsc(it.dish_key)}', '${slsEsc(it.dish_name)}')">
            <span class="sls-rank-badge ${isTop3 ? 'top3' : ''}">${it.rank}</span>
            <div class="sls-item-main">
                <div class="sls-item-name">${slsEsc(it.dish_name)}</div>
                <div class="sls-item-sub">${Number(it.total_qty || 0)} phần · ${deltaHtml}</div>
            </div>
            <div class="sls-bill-amt">${revDisplay} <span style="color:#94A3B8;">›</span></div>
        </button>`;
    }).join('') || '<div class="text-muted text-center py-3">Chưa có món phát sinh trong kỳ.</div>';

    const shownKeys = new Set(allOrShown.map(it => it.dish_key));
    const lessSold = (sec.less_sold || []).filter(ls => !shownKeys.has(ls.dish_key)).slice(0, 5);
    document.getElementById('bsLessSoldBox').classList.toggle('d-none', lessSold.length === 0);
    document.getElementById('bsLessSoldList').innerHTML = lessSold.map(ls => `
        <div class="sls-less-row">${slsEsc(ls.dish_name)} · ${Number(ls.total_qty || 0)} phần</div>
    `).join('');
}

async function slsOpenDishHistory(dishKey, dishName) {
    document.getElementById('dishSheetTitle').innerText = dishName || 'Chi tiết món';
    document.getElementById('dishSheetSub').innerText = 'Đang tải...';
    document.getElementById('dishSheetBody').innerHTML = '<div class="text-center py-4 text-muted">Đang tải lịch sử...</div>';
    slsOpenSheet('salesDishSheet');

    const p = new URLSearchParams({
        dish_key: dishKey,
        dish_name: dishName,
        preset: SLS_BS_STATE.preset,
        start_date: SLS_BS_STATE.start_date || '',
        end_date: SLS_BS_STATE.end_date || ''
    });
    const res = await fetch('/bamboo/api/reports/best-selling/history?' + p.toString(), { headers: slsApiHeaders(false) });
    if (!res.ok) {
        document.getElementById('dishSheetBody').innerHTML = '<div class="text-danger py-3">Không tải được lịch sử bán món (HTTP ' + res.status + ').</div>';
        return;
    }
    const data = await res.json();
    document.getElementById('dishSheetTitle').innerText = data.dish_name || dishName;
    document.getElementById('dishSheetSub').innerText = `${data.period_label || ''} · ${data.total_qty || 0} phần · ${slsFmtFull(data.total_revenue || 0)}`;

    const hours = data.by_hour || [];
    const maxH = Math.max(1, ...hours.map(h => Number(h.total_qty || 0)));
    const hourBarsHtml = hours.map(h => {
        const qty = Number(h.total_qty || 0);
        const pct = qty > 0 ? Math.max(14, Math.round((qty / maxH) * 100)) : 4;
        return `<div class="sls-bar-col" title="${h.label}: ${qty} phần">
            <div style="font-size:10px;font-weight:700;color:#5B6660;">${qty > 0 ? qty : ''}</div>
            <div class="sls-bar-fill ${qty > 0 && qty === maxH ? 'highest' : ''}" style="height:${pct}%;"></div>
            <div style="font-size:9.5px;color:#5B6660;margin-top:2px;">${h.hour}</div>
        </div>`;
    }).join('');

    const daysHtml = (data.by_date || []).slice().reverse().map(dy => `
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #EFECE4;font-size:13.5px;">
            <span class="fw-bold">${slsEsc(dy.date_display)} · ${dy.total_qty} phần</span>
            <strong>${slsFmtFull(dy.total_revenue)}</strong>
        </div>
    `).join('') || '<div class="text-muted small py-2">Chưa phát sinh đơn trong kỳ này.</div>';

    document.getElementById('dishSheetBody').innerHTML = `
        <div class="fw-bold mb-1" style="font-size:13.5px;">Phân bổ theo giờ bán</div>
        <div class="sls-bars-wrap mb-3" style="height:110px;">${hourBarsHtml}</div>
        <div class="fw-bold mb-1" style="font-size:13.5px;">Lịch sử theo ngày</div>
        <div>${daysHtml}</div>
    `;
}

function slsOpenSheet(id) {
    document.getElementById(id)?.classList.add('open');
}
function slsCloseSheet(id) {
    document.getElementById(id)?.classList.remove('open');
}

document.addEventListener('DOMContentLoaded', () => {
    slsSwitchTab(SLS_TAB);
});

/* ==================== TAB 4: ĐÃ HUỶ ==================== */
function slsJumpToVoids() {
    SLS_VD_STATE.preset = SLS_OV_STATE.preset || 'this_month';
    SLS_VD_STATE.start_date = SLS_OV_STATE.start_date || '';
    SLS_VD_STATE.end_date = SLS_OV_STATE.end_date || '';
    SLS_VD_STATE.person = 'all';
    SLS_VD_STATE.reason = 'all';
    SLS_VD_DATA = null;
    slsMarkActiveChip('vdChipsRow', SLS_VD_STATE.preset);
    slsSwitchTab('dahuy');
}

function slsEnsureVoidsLoaded() {
    if (SLS_VD_DATA !== null) {
        slsRenderVoids();
        return;
    }
    slsLoadVoids();
}

function slsSetVoidPeriod(preset) {
    SLS_VD_STATE.preset = preset;
    SLS_VD_STATE.start_date = '';
    SLS_VD_STATE.end_date = '';
    SLS_VD_STATE.person = 'all';
    document.getElementById('vdDateBox')?.classList.add('d-none');
    slsMarkActiveChip('vdChipsRow', preset);
    slsLoadVoids();
}

function slsSetVoidType(type) {
    SLS_VD_STATE.type = type === 'table' ? 'table' : 'item';
    SLS_VD_STATE.person = 'all';
    slsLoadVoids();
}

function slsSetVoidPerson(personKey) {
    SLS_VD_STATE.person = personKey || 'all';
    slsLoadVoids();
}

// Names are typed by hand, so they stay in data-person and never inside inline script.
function slsVoidChipClick(ev) {
    const chip = ev.target.closest('[data-person]');
    if (chip) slsSetVoidPerson(chip.dataset.person);
}

function slsSetVoidReason(reasonKey) {
    SLS_VD_STATE.reason = reasonKey || 'all';
    slsLoadVoids();
}

async function slsLoadVoids(more = false) {
    const req = ++SLS_VD_REQ; // a slow older answer must not replace a newer one
    const contentEl = document.getElementById('vdContent');
    const page = more ? Number(SLS_VD_DATA?.page || 1) + 1 : 1;
    document.getElementById('vdTypeItemBtn').classList.toggle('active', SLS_VD_STATE.type !== 'table');
    document.getElementById('vdTypeTableBtn').classList.toggle('active', SLS_VD_STATE.type === 'table');
    if (SLS_VD_DATA) contentEl.style.opacity = '.5';
    else contentEl.innerHTML = '<div class="sls-card text-center py-4 text-muted">Đang tải dữ liệu đã huỷ...</div>';

    const p = new URLSearchParams({
        preset: SLS_VD_STATE.preset || '7d',
        start_date: SLS_VD_STATE.start_date || '',
        end_date: SLS_VD_STATE.end_date || '',
        type: SLS_VD_STATE.type || 'item',
        person: SLS_VD_STATE.person || 'all',
        reason: SLS_VD_STATE.reason || 'all',
        page: String(page)
    });
    let data = null;
    let error = 'Lỗi kết nối khi tải dữ liệu đã huỷ.';
    try {
        const res = await fetch('/bamboo/api/sales/voids?' + p.toString(), { headers: slsApiHeaders(false) });
        if (res.ok) data = (await res.json()).data || {};
        else error = `Không tải được dữ liệu đã huỷ (HTTP ${res.status}).`;
    } catch (e) {}
    if (req !== SLS_VD_REQ) return;

    contentEl.style.opacity = '';
    if (!data) {
        SLS_VD_DATA = null;
        contentEl.innerHTML = `<div class="sls-card text-danger py-3">${slsEsc(error)}</div>`;
        return;
    }
    if (more && SLS_VD_DATA) data.rows = [...(SLS_VD_DATA.rows || []), ...(data.rows || [])];
    SLS_VD_DATA = data;
    slsRenderVoids();
}

function slsFmtVoidAmt(n) {
    return Math.round(Number(n || 0)).toLocaleString('vi-VN');
}

function slsRenderVoids() {
    const contentEl = document.getElementById('vdContent');
    if (!contentEl) return;

    const itemBtn = document.getElementById('vdTypeItemBtn');
    const tableBtn = document.getElementById('vdTypeTableBtn');
    if (itemBtn) itemBtn.classList.toggle('active', SLS_VD_STATE.type !== 'table');
    if (tableBtn) tableBtn.classList.toggle('active', SLS_VD_STATE.type === 'table');

    const d = SLS_VD_DATA || {};
    const counts = d.counts || { items: 0, tables: 0 };
    if (itemBtn) itemBtn.textContent = `Món · ${Number(counts.items || 0)}`;
    if (tableBtn) tableBtn.textContent = `Bàn & bill · ${Number(counts.tables || 0)}`;

    const byPerson = Array.isArray(d.by_person) ? d.by_person : [];
    const totalTypeCount = SLS_VD_STATE.type === 'table' ? Number(counts.tables || 0) : Number(counts.items || 0);

    const chipsEl = document.getElementById('vdPersonChips');
    if (chipsEl) {
        const chipsHtml = [
            `<button type="button" class="sls-chip ${SLS_VD_STATE.person === 'all' ? 'teal-active' : ''}" data-person="all">Mọi người · ${totalTypeCount}</button>`,
            ...byPerson.map(p => `<button type="button" class="sls-chip ${SLS_VD_STATE.person === p.key ? 'teal-active' : ''}" data-person="${slsEsc(p.key)}">${slsEsc(p.label)} · ${Number(p.count || 0)}</button>`)
        ].join('');
        chipsEl.innerHTML = chipsHtml;
    }

    const personSelect = document.getElementById('vdPersonSelect');
    if (personSelect) {
        const opts = [
            `<option value="all">Mọi người huỷ</option>`,
            ...byPerson.map(p => `<option value="${slsEsc(p.key)}" ${SLS_VD_STATE.person === p.key ? 'selected' : ''}>${slsEsc(p.label)} (${Number(p.count || 0)})</option>`)
        ].join('');
        personSelect.innerHTML = opts;
    }

    const reasonSelect = document.getElementById('vdReasonSelect');
    if (reasonSelect && reasonSelect.value !== (SLS_VD_STATE.reason || 'all')) {
        reasonSelect.value = SLS_VD_STATE.reason || 'all';
    }

    const summary = d.summary || { count: 0, amount: 0, has_pre_cutoff: false };
    const periodLabel = d.period?.label || '7 ngày';
    const summaryEl = document.getElementById('vdSummary');
    if (summaryEl) {
        summaryEl.innerHTML = `${slsEsc(periodLabel)} · ${Number(summary.count || 0)} lượt<br><b style="font-size:17px;color:#1C2B2F;">${slsFmtVoidAmt(summary.amount)} ₫</b>`;
    }

    const noteEl = document.getElementById('vdPreCutoffNote');
    if (noteEl) {
        noteEl.classList.toggle('d-none', !summary.has_pre_cutoff);
    }

    const rows = Array.isArray(d.rows) ? d.rows : [];
    if (rows.length === 0) {
        contentEl.innerHTML = `<div class="sls-card text-center py-4" style="color:#5B6B70;font-weight:600;">Không có lượt huỷ nào trong khoảng này.</div>`;
        return;
    }

    // Mobile grouped by day
    const groups = [];
    const groupMap = {};
    rows.forEach(r => {
        const key = r.day_heading || r.date_short || '';
        if (!groupMap[key]) {
            groupMap[key] = { heading: key, items: [] };
            groups.push(groupMap[key]);
        }
        groupMap[key].items.push(r);
    });

    const mobileHtml = `<div class="d-lg-none">` + groups.map(g => {
        const itemsHtml = g.items.map(r => {
            if (r.type === 'table') {
                const badge = r.is_closed_bill ? `<span class="sls-void-badge">Bill đã thu</span>` : '';
                const dishTxt = Number(r.dishes_count || 0) > 0 ? `${Number(r.dishes_count)} món` : 'chưa có món';
                return `<button type="button" class="sls-void-row is-clickable" onclick="slsOpenVoidDetail(${Number(r.id)})">
                    <span class="sls-void-tm">${slsEsc(r.time_display)}</span>
                    <div class="sls-void-mid">
                        <div class="sls-void-name">${slsEsc(r.table_name)}${badge}</div>
                        <div class="sls-void-meta">${slsEsc(r.person_label)} · ${slsEsc(r.reason_display)} · ${slsEsc(dishTxt)}</div>
                    </div>
                    <span class="sls-void-amt">${slsFmtVoidAmt(r.amount_cancelled)} ›</span>
                </button>`;
            }
            return `<div class="sls-void-row">
                <span class="sls-void-tm">${slsEsc(r.time_display)}</span>
                <div class="sls-void-mid">
                    <div class="sls-void-name">${slsEsc(r.item_name)} ×${Number(r.qty_cancelled || 1)}</div>
                    <div class="sls-void-meta">${slsEsc(r.table_name)} · ${slsEsc(r.person_label)} · ${slsEsc(r.reason_display)}</div>
                </div>
                <span class="sls-void-amt">${slsFmtVoidAmt(r.amount_cancelled)}</span>
            </div>`;
        }).join('');
        return `<div><div class="sls-void-day-title">${slsEsc(g.heading)}</div><div class="sls-void-list-card">${itemsHtml}</div></div>`;
    }).join('') + `</div>`;

    // Desktop 2-column layout
    const isTableType = SLS_VD_STATE.type === 'table';
    const tableHead = isTableType
        ? `<tr><th>Lúc</th><th>Bàn</th><th>Số món</th><th>Người huỷ</th><th>Lý do</th><th class="text-end">Số tiền</th></tr>`
        : `<tr><th>Lúc</th><th>Món</th><th>Bàn</th><th>Người huỷ</th><th>Lý do</th><th class="text-end">Số tiền</th></tr>`;

    const tableRowsHtml = rows.map(r => {
        if (isTableType) {
            const badge = r.is_closed_bill ? `<span class="sls-void-badge">Bill đã thu</span>` : '';
            const dishTxt = Number(r.dishes_count || 0) > 0 ? `${Number(r.dishes_count)} món` : 'chưa có món';
            return `<tr class="is-clickable" onclick="slsOpenVoidDetail(${Number(r.id)})">
                <td><b>${slsEsc(r.time_display)}</b> <span style="color:#5B6B70;">${slsEsc(r.date_short)}</span></td>
                <td><b>${slsEsc(r.table_name)}</b>${badge}</td>
                <td>${slsEsc(dishTxt)}</td>
                <td>${slsEsc(r.person_label)}</td>
                <td>${slsEsc(r.reason_display)}</td>
                <td class="text-end"><b>${slsFmtVoidAmt(r.amount_cancelled)}</b> ›</td>
            </tr>`;
        }
        return `<tr>
            <td><b>${slsEsc(r.time_display)}</b> <span style="color:#5B6B70;">${slsEsc(r.date_short)}</span></td>
            <td><b>${slsEsc(r.item_name)} ×${Number(r.qty_cancelled || 1)}</b></td>
            <td>${slsEsc(r.table_name)}</td>
            <td>${slsEsc(r.person_label)}</td>
            <td>${slsEsc(r.reason_display)}</td>
            <td class="text-end"><b>${slsFmtVoidAmt(r.amount_cancelled)}</b></td>
        </tr>`;
    }).join('');

    const maxPersonCnt = Math.max(1, ...byPerson.map(p => Number(p.count || 0)));
    const byPersonHtml = byPerson.map(p => {
        const pct = Math.max(8, Math.round((Number(p.count || 0) / maxPersonCnt) * 100));
        return `<div style="margin-top:12px;">
            <div class="d-flex justify-content-between" style="font-size:14px;margin-bottom:5px;">
                <span>${slsEsc(p.label)}</span>
                <span><b>${Number(p.count || 0)}</b> <span style="color:#5B6B70;">· ${slsFmtVoidAmt(p.amount)} ₫</span></span>
            </div>
            <div class="sls-void-bar-track"><i class="sls-void-bar-fill" style="width:${pct}%;"></i></div>
        </div>`;
    }).join('') || '<div class="text-muted small mt-2">Chưa có dữ liệu</div>';

    const byReason = Array.isArray(d.by_reason) ? d.by_reason : [];
    const maxReasonCnt = Math.max(1, ...byReason.map(r => Number(r.count || 0)));
    const byReasonHtml = byReason.map(r => {
        const pct = Math.max(8, Math.round((Number(r.count || 0) / maxReasonCnt) * 100));
        return `<div style="margin-top:12px;">
            <div class="d-flex justify-content-between" style="font-size:14px;margin-bottom:5px;">
                <span>${slsEsc(r.label)}</span>
                <span><b>${Number(r.count || 0)}</b> <span style="color:#5B6B70;">· ${slsFmtVoidAmt(r.amount)} ₫</span></span>
            </div>
            <div class="sls-void-bar-track"><i class="sls-void-bar-fill" style="width:${pct}%;"></i></div>
        </div>`;
    }).join('') || '<div class="text-muted small mt-2">Chưa có dữ liệu</div>';

    const desktopHtml = `<div class="d-none d-lg-grid sls-void-layout">
        <div class="sls-card" style="padding:4px 10px;overflow-x:auto;">
            <table class="sls-void-table">${tableHead}${tableRowsHtml}</table>
        </div>
        <div class="d-flex flex-column gap-3">
            <div class="sls-card" style="padding:14px 16px 18px;">
                <b style="font-size:14px;">Theo người huỷ</b>
                ${byPersonHtml}
            </div>
            <div class="sls-card" style="padding:14px 16px 18px;">
                <b style="font-size:14px;">Theo lý do</b>
                ${byReasonHtml}
            </div>
        </div>
    </div>`;

    const moreHtml = d.has_more
        ? `<button type="button" class="btn btn-light w-100 fw-bold mt-3" style="min-height:48px;border-radius:12px;border:1px solid #DCD6CB;background:#fff;" onclick="slsLoadVoids(true)">Xem thêm</button>`
        : '';
    contentEl.innerHTML = mobileHtml + desktopHtml + moreHtml;
}

async function slsOpenVoidDetail(voidId) {
    document.getElementById('voidSheetTitle').innerText = 'Đang tải...';
    document.getElementById('voidSheetSub').innerText = '';
    document.getElementById('voidSheetBody').innerHTML = '<div class="text-center py-4 text-muted">Đang tải chi tiết...</div>';
    slsOpenSheet('salesVoidSheet');

    const res = await fetch(`/bamboo/api/sales/voids/${voidId}`, { headers: slsApiHeaders(false) });
    if (!res.ok) {
        document.getElementById('voidSheetBody').innerHTML = `<div class="text-danger py-3">Không tải được chi tiết (HTTP ${res.status}).</div>`;
        return;
    }
    const json = await res.json();
    const v = json.void || {};
    document.getElementById('voidSheetTitle').innerText = v.is_closed_bill ? `${v.table_name || 'Bàn'} · đã xoá` : `${v.table_name || 'Bàn'} đã huỷ`;
    document.getElementById('voidSheetSub').innerText = v.session_code ? `#${v.session_code}` : '';

    const openedRow = v.opened_at_display
        ? `<div class="d-flex justify-content-between py-2" style="font-size:14px;"><span style="color:#5B6B70;">Mở bàn</span><b>${slsEsc(v.opened_at_display)}</b></div>`
        : '';

    const items = Array.isArray(v.items) ? v.items : [];
    const itemsHtml = items.length > 0
        ? items.map(it => `<div class="d-flex justify-content-between py-1" style="font-size:14px;"><span>${slsEsc(it.name)} ×${Number(it.quantity || 1)}</span><span>${slsFmtVoidAmt(it.subtotal)}</span></div>`).join('')
        : `<div class="py-2" style="font-size:13.5px;color:#5B6B70;">${slsEsc(v.items_note || '')}</div>`;
    const discountHtml = Number(v.discount || 0) > 0
        ? `<div class="d-flex justify-content-between py-1" style="font-size:14px;"><span style="color:#5B6B70;">Giảm giá</span><span>−${slsFmtVoidAmt(v.discount)}</span></div>`
        : '';

    if (v.is_closed_bill) {
        document.getElementById('voidSheetBody').innerHTML = `
            <div class="sls-card mb-3" style="padding:6px 14px;background:#FDECEC;border-color:#FECACA;color:#991B1B;">
                <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span>Người xoá</span><b>${slsEsc(v.person_label || '')}</b></div>
                <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span>Xoá lúc</span><b>${slsEsc(v.cancelled_at_display || '')}</b></div>
                <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span>Lý do</span><b>${slsEsc(v.reason_display || '')}</b></div>
            </div>
            <div class="sls-card mb-3" style="padding:6px 14px;">
                <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span style="color:#5B6B70;">Thanh toán lúc</span><b>${slsEsc(v.paid_at_display || '')}</b></div>
                <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span style="color:#5B6B70;">Cách trả</span><b>${slsEsc(v.payment_label || '')}</b></div>
                <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span style="color:#5B6B70;">Khách</span><b>${Number(v.guest_count || 1)}</b></div>
            </div>
            <div class="sls-void-day-title" style="margin-top:0;">Món trong hoá đơn</div>
            <div class="sls-card mb-3" style="padding:8px 14px;">
                ${itemsHtml}
                ${discountHtml}
                <div class="d-flex justify-content-between" style="font-size:14px;border-top:1px solid #EFEAE1;padding:10px 0 4px;margin-top:6px;">
                    <b>Thực thu trước khi xoá</b>
                    <b>${slsFmtVoidAmt(v.amount_cancelled)} ₫</b>
                </div>
            </div>
            <button type="button" class="btn btn-light w-100 fw-bold" style="min-height:48px;border-radius:12px;border:1px solid #DCD6CB;background:#fff;" onclick="slsCloseSheet('salesVoidSheet')">Đóng</button>
        `;
        return;
    }

    document.getElementById('voidSheetBody').innerHTML = `
        <div class="sls-card mb-3" style="padding:6px 14px;">
            <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span style="color:#5B6B70;">Người huỷ</span><b>${slsEsc(v.person_label || '')}</b></div>
            <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span style="color:#5B6B70;">Lý do</span><b>${slsEsc(v.reason_display || '')}</b></div>
            <div class="d-flex justify-content-between py-2" style="font-size:14px;"><span style="color:#5B6B70;">Huỷ lúc</span><b>${slsEsc(v.cancelled_at_display || '')}</b></div>
            ${openedRow}
        </div>
        <div class="sls-void-day-title" style="margin-top:0;">Món trên bàn lúc huỷ</div>
        <div class="sls-card mb-3" style="padding:8px 14px;">
            ${itemsHtml}
            ${discountHtml}
            <div class="d-flex justify-content-between" style="font-size:14px;border-top:1px solid #EFEAE1;padding:10px 0 4px;margin-top:6px;">
                <b>Tổng đã huỷ</b>
                <b>${slsFmtVoidAmt(v.amount_cancelled)} ₫</b>
            </div>
        </div>
        <button type="button" class="btn btn-light w-100 fw-bold" style="min-height:48px;border-radius:12px;border:1px solid #DCD6CB;background:#fff;" onclick="slsCloseSheet('salesVoidSheet')">Đóng</button>
    `;
}
</script>
@endsection
