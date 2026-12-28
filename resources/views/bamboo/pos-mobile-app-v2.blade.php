<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Bamboo POS v2 • Phú Quốc</title>
    <meta name="theme-color" content="#1C2B2F">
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
                } else if (localStorage.getItem('bamboo_pos_ui') !== 'v2') {
                    document.cookie = 'bamboo_pos_ui=v1;path=/;max-age=31536000;SameSite=Lax';
                    location.replace(location.pathname + location.search);
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #F7F4EE;
            --surface: #FFFFFF;
            --surface-alt: #EFECE5;
            --header: #1C2B2F;
            --header-sub: #C9D6D8;
            --ink: #1C2B2F;
            --muted: #5B6B70;
            --hint: #8C8579;
            --border: #DCD6CB;
            --divider: #E6E1D8;
            --teal: #0E7C86;
            --teal-dark: #095A61;
            --teal-tint: #E3F2F3;
            --amber: #E08A1E;
            --amber-bg: #FFF4E0;
            --amber-ink: #6B3A00;
            --amber-warn: #8A4B00;
            --amber-border: #F3D29B;
            --red: #B42318;
            --red-bg: #FDECEA;
            --red-border: #F4B7B0;
            --green: #1B7F3B;
            --green-ink: #1B6B34;
            --gold: #B39200;
        }
        [data-theme="dark"] {
            --bg: #131B1E;
            --surface: #1D282C;
            --surface-alt: #263338;
            --header: #0E1517;
            --ink: #F2F4F3;
            --muted: #A9B8BC;
            --hint: #8A9A9E;
            --border: #334349;
            --divider: #2A383D;
            --teal-tint: #143B40;
            --amber-bg: #362511;
            --amber-ink: #FFD9A0;
            --red-bg: #3A1A18;
            --red-border: #7C2B24;
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0; padding: 0; width: 100%; height: 100%;
            background: var(--bg); color: var(--ink);
            font-family: 'Be Vietnam Pro', system-ui, -apple-system, sans-serif;
            overflow-x: hidden; user-select: none; -webkit-user-select: none;
        }
        input, textarea, select { user-select: text; -webkit-user-select: text; font-family: inherit; }
        button { font-family: inherit; cursor: pointer; border: none; background: none; color: inherit; padding: 0; }
        .d-none { display: none !important; }

        .v2-shell {
            width: 100%; max-width: 480px; height: 100dvh; margin: 0 auto;
            display: flex; flex-direction: column; overflow: hidden; background: var(--bg);
            position: relative;
        }

        /* Login PIN Gate */
        .pin-gate {
            position: fixed; inset: 0; z-index: 900; background: #1C2B2F;
            display: flex; align-items: center; justify-content: center; padding: 16px;
            overflow-y: auto;
        }
        .pin-card {
            width: 100%; max-width: 370px; background: #F7F4EE; color: #1C2B2F;
            border-radius: 22px; padding: 20px 16px; display: flex; flex-direction: column; gap: 14px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
        }
        .pin-role-row { display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none; padding-bottom: 2px; }
        .pin-role-row::-webkit-scrollbar { display: none; }
        .pin-role-chip {
            flex: none; min-height: 44px; padding: 0 12px; border-radius: 22px;
            background: #FFFFFF; border: 1px solid #DCD6CB; font-size: 13px; font-weight: 600;
            display: inline-flex; align-items: center; white-space: nowrap;
        }
        .pin-role-chip.active { background: #1C2B2F; color: #FFFFFF; border-color: #1C2B2F; }
        .pin-dots { display: flex; justify-content: center; gap: 14px; margin: 4px 0; }
        .pin-dot { width: 16px; height: 16px; border-radius: 50%; border: 2px solid #0E7C86; transition: all .15s; }
        .pin-dot.filled { background: #0E7C86; transform: scale(1.1); }
        .pin-pad { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .pin-key {
            height: 54px; border-radius: 14px; background: #FFFFFF; border: 1px solid #DCD6CB;
            font-size: 20px; font-weight: 700; color: #1C2B2F; display: flex; align-items: center; justify-content: center;
        }
        .pin-key:active { background: #E3F2F3; }
        .pin-key.clear { color: #B42318; background: #FDECEA; border-color: #F4B7B0; }
        .pin-key.back { color: #5B6B70; background: #EFECE5; }
        .pin-err { background: #FDECEA; border: 1px solid #F4B7B0; color: #B42318; border-radius: 10px; padding: 8px 12px; font-size: 13px; text-align: center; }

        /* Header 56px */
        .v2-header {
            flex: none; height: 56px; padding: 0 12px; background: var(--header); color: #FFFFFF;
            display: flex; align-items: center; gap: 10px;
        }
        .v2-header-main { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; }
        .v2-header-title { font-size: 17px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.25; }
        .v2-header-sub { font-size: 12px; color: var(--header-sub); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.25; }
        .dot-ok { color: #7FD39A; }
        .dot-bad { color: #FF7B72; font-weight: 700; }
        .v2-bell-btn {
            width: 44px; height: 44px; border-radius: 12px; background: #2C3E43; color: #FFFFFF;
            display: flex; align-items: center; justify-content: center; position: relative; flex: none;
        }
        .v2-bell-badge {
            position: absolute; top: 4px; right: 4px; min-width: 18px; height: 18px; padding: 0 4px;
            border-radius: 9px; background: var(--red); color: #FFFFFF; font-size: 11px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }

        /* Alert Strip */
        .v2-alert-wrap { flex: none; padding: 8px 12px 0; display: flex; flex-direction: column; gap: 6px; }
        .v2-alert-row {
            background: var(--red-bg); border: 1px solid var(--red-border); border-radius: 12px;
            min-height: 48px; padding: 4px 6px 4px 12px; display: flex; align-items: center; gap: 8px;
        }
        .v2-alert-row.qr-order { background: var(--teal-tint); border-color: var(--teal); }
        .v2-alert-text { flex: 1 1 auto; min-width: 0; font-size: 13.5px; line-height: 1.3; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .v2-alert-ack {
            flex: none; min-height: 44px; padding: 0 12px; border-radius: 10px;
            background: var(--red); color: #FFFFFF; font-size: 13px; font-weight: 700;
            display: flex; align-items: center; justify-content: center; white-space: nowrap;
        }
        .v2-alert-row.qr-order .v2-alert-ack { background: var(--teal); }
        .v2-alert-more {
            flex: none; min-height: 44px; padding: 0 10px; border-radius: 10px;
            background: var(--surface); border: 1px solid var(--border); font-size: 13px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }

        /* KPI 3 cards */
        .v2-kpi-grid {
            flex: none; padding: 10px 12px 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(90px, 1fr)); gap: 8px;
        }
        .v2-kpi-card {
            background: var(--surface); border-radius: 12px; padding: 8px 10px;
            display: flex; flex-direction: column; min-width: 0;
        }
        .v2-kpi-val { font-size: 17px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .v2-kpi-lbl { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* Single-row Chip Strips */
        .v2-chips-row {
            flex: none; padding: 8px 12px; display: flex; gap: 6px;
            overflow-x: auto; flex-wrap: nowrap; scrollbar-width: none;
        }
        .v2-chips-row::-webkit-scrollbar { display: none; }
        .v2-chip {
            flex: none; min-height: 44px; padding: 0 12px; border-radius: 22px;
            background: var(--surface); border: 1px solid var(--border); color: var(--ink);
            font-size: 13px; font-weight: 500; white-space: nowrap;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .v2-chip.active { background: #1C2B2F; border-color: #1C2B2F; color: #FFFFFF; font-weight: 600; }
        .v2-chip.teal-outline { background: var(--teal-tint); border-color: var(--teal); color: var(--teal-dark); font-weight: 600; }
        .v2-chip.teal-outline.active { background: var(--teal); border-color: var(--teal); color: #FFFFFF; }

        /* Scrollable main region */
        .v2-scroll { flex: 1 1 auto; overflow-y: auto; overflow-x: hidden; padding: 0 10px 12px; }

        /* 4-column Table Grid */
        .v2-table-grid {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
            grid-auto-rows: minmax(78px, auto); gap: 6px;
        }
        .v2-tbl {
            min-height: 78px; border-radius: 12px; background: var(--surface); border: 1px solid var(--border);
            padding: 6px 5px; display: flex; flex-direction: column; justify-content: space-between;
            text-align: left; position: relative; min-width: 0;
        }
        .v2-tbl-name { font-size: 17px; font-weight: 700; line-height: 1.15; }
        .v2-tbl-sub { font-size: 10px; letter-spacing: -0.03em; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .v2-tbl.is-open { background: var(--teal); border-color: var(--teal); color: #FFFFFF; }
        .v2-tbl.is-billed { background: var(--amber-bg); border: 2px solid var(--amber); color: var(--amber-ink); padding: 5px 4px; }
        .v2-tbl.is-reserved { background: var(--surface); border: 2px dashed var(--teal); padding: 5px 4px; }
        .v2-tbl.is-reserved .v2-tbl-sub { color: var(--teal-dark); }
        .v2-tbl.is-cleaning { background: var(--surface-alt); border-color: var(--border); color: var(--muted); }
        .v2-tbl.is-overdue { border: 3px solid var(--gold); padding: 4px 3px; }
        .v2-tbl-call {
            position: absolute; top: -6px; right: -6px; width: 22px; height: 22px;
            border-radius: 11px; background: var(--red); border: 2px solid var(--bg);
            color: #FFFFFF; font-size: 12px; font-weight: 700;
            display: flex; align-items: center; justify-content: center; pointer-events: none;
        }
        .v2-legend {
            padding: 8px 0 4px; display: flex; gap: 10px; flex-wrap: wrap;
            font-size: 11px; color: var(--muted);
        }

        /* Bottom Nav 64px (4 tabs) */
        .v2-bnav {
            flex: none; height: 64px; background: var(--surface); border-top: 1px solid var(--divider);
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .v2-bnav-btn {
            min-height: 44px; display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 2px; font-size: 12px; font-weight: 500; color: var(--muted); position: relative;
        }
        .v2-bnav-btn.active { color: var(--teal); font-weight: 700; }
        .v2-bnav-badge {
            position: absolute; top: 6px; right: calc(50% - 22px); min-width: 17px; height: 17px; padding: 0 4px;
            border-radius: 9px; background: var(--red); color: #FFFFFF; font-size: 10px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }

        /* Order Screen */
        .v2-order-screen {
            position: absolute; inset: 0; z-index: 200; background: var(--bg);
            display: flex; flex-direction: column; overflow: hidden;
        }
        .v2-icon-btn {
            width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;
            color: #FFFFFF; flex: none;
        }
        .v2-pill-header-btn {
            flex: none; white-space: nowrap; min-height: 44px; padding: 0 12px; border-radius: 10px;
            border: 1px solid #F3D29B; color: #FFD9A0; font-size: 14px; font-weight: 600;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .v2-search-row { flex: none; padding: 8px 12px 0; display: flex; gap: 8px; }
        .v2-search-box {
            flex: 1 1 auto; min-width: 0; height: 44px; border-radius: 12px;
            background: var(--surface); border: 1px solid var(--border);
            display: flex; align-items: center; gap: 6px; padding: 0 4px 0 10px;
        }
        .v2-search-box input {
            flex: 1 1 auto; min-width: 0; border: none; outline: none; background: transparent;
            color: var(--ink); font-size: 14px;
        }
        .v2-voice-btn {
            width: 44px; height: 44px; flex: none; display: flex; align-items: center; justify-content: center;
            color: var(--teal);
        }
        .v2-custom-dish-btn {
            flex: none; min-height: 44px; padding: 0 12px; border-radius: 12px;
            background: var(--surface); border: 1px solid var(--border); font-size: 13px; font-weight: 600;
            display: inline-flex; align-items: center; white-space: nowrap;
        }
        .v2-tabs {
            flex: none; padding: 6px 12px 0; display: flex; gap: 4px; border-bottom: 1px solid var(--divider);
        }
        .v2-tab {
            min-height: 44px; padding: 0 14px; font-size: 15px; font-weight: 500; color: var(--muted);
            border-bottom: 3px solid transparent; display: inline-flex; align-items: center;
        }
        .v2-tab.active { color: var(--teal); border-bottom-color: var(--teal); font-weight: 700; }

        /* Menu Items */
        .v2-menu-list { display: flex; flex-direction: column; gap: 6px; padding-bottom: 12px; }
        .v2-dish {
            background: var(--surface); border-radius: 12px; border: 1px solid transparent;
            min-height: 56px; padding: 6px 6px 6px 12px; display: flex; align-items: center; gap: 8px;
        }
        .v2-dish.in-cart { border: 2px solid var(--teal); padding: 5px 5px 5px 11px; }
        .v2-dish.is-sold-out { opacity: 0.5; }
        .v2-dish-info { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; }
        .v2-dish-name { font-size: 15px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .v2-dish-sub { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .v2-dish.is-sold-out .v2-dish-sub { color: var(--red); }
        .v2-add-btn {
            width: 44px; height: 44px; border-radius: 12px; background: var(--teal-tint); color: var(--teal-dark);
            font-size: 24px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex: none;
        }
        .v2-stepper { display: flex; align-items: center; gap: 4px; flex: none; }
        .v2-step-btn {
            width: 40px; height: 44px; border-radius: 10px; background: var(--surface-alt); color: var(--ink);
            font-size: 20px; font-weight: 700; display: flex; align-items: center; justify-content: center;
        }
        .v2-step-btn.plus { background: var(--teal); color: #FFFFFF; }
        .v2-step-qty { width: 24px; text-align: center; font-size: 16px; font-weight: 700; }

        /* Sticky Cart Bar */
        .v2-cart-bar {
            flex: none; padding: 10px 12px 14px; background: var(--surface); border-top: 1px solid var(--divider);
            display: flex; align-items: center; gap: 10px; box-shadow: 0 -4px 16px rgba(28,43,47,0.08);
        }
        .v2-cart-meta { flex: 1 1 auto; min-width: 0; text-align: left; min-height: 44px; display: flex; flex-direction: column; justify-content: center; }
        .v2-cart-cta {
            flex: none; height: 52px; padding: 0 18px; border-radius: 14px;
            background: var(--teal); color: #FFFFFF; font-size: 16px; font-weight: 700;
            display: inline-flex; align-items: center; justify-content: center; white-space: nowrap;
        }

        /* Ordered Rounds */
        .v2-round-card {
            background: var(--surface); border-radius: 14px; padding: 10px 12px; margin-bottom: 10px;
            display: flex; flex-direction: column; gap: 8px; border: 1px solid transparent;
        }
        .v2-round-card.is-delayed { border: 2px solid var(--amber-border); }
        .v2-round-hdr { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
        .v2-round-item {
            min-height: 44px; padding: 4px 2px; border-radius: 8px;
            display: flex; justify-content: space-between; align-items: center; gap: 8px;
            font-size: 14px; text-align: left; width: 100%;
        }
        .v2-round-item:active { background: var(--surface-alt); }
        .v2-btn-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .v2-btn-outline {
            min-height: 44px; padding: 0 10px; border-radius: 12px; border: 1px solid var(--border);
            background: var(--surface); font-size: 13.5px; font-weight: 600;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .v2-btn-primary {
            min-height: 44px; padding: 0 14px; border-radius: 12px; background: var(--teal); color: #FFFFFF;
            font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;
        }
        .v2-btn-primary.tall { height: 52px; border-radius: 14px; font-size: 16px; }
        .v2-btn-primary.xl { height: 56px; border-radius: 14px; font-size: 17px; }
        .v2-btn-green {
            height: 52px; border-radius: 14px; background: var(--green); color: #FFFFFF;
            font-size: 15px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;
        }
        .v2-btn-danger {
            min-height: 48px; padding: 0 14px; border-radius: 12px; background: var(--red); color: #FFFFFF;
            font-size: 15px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;
        }
        .v2-btn-disabled { background: #DCD6CB !important; color: #8C8579 !important; cursor: not-allowed; }
        .ag-btn-noprint {
            width: 100%; height: 58px; border-radius: 14px; background: #0E7C86; color: #FFFFFF;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1px;
            font-size: 16px; font-weight: 700; line-height: 1.2; flex: none;
        }
        .ag-btn-noprint .sub { font-size: 12px; font-weight: 400; opacity: 0.9; }
        .ag-btn-print-row { display: flex; gap: 8px; align-items: center; flex: none; }
        .ag-btn-print-outline {
            flex: 1 1 auto; height: 48px; border-radius: 14px; background: #FFFFFF;
            border: 1.5px solid #0E7C86; color: #0E7C86; font-size: 15px; font-weight: 700;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .ag-btn-print-outline.is-disabled { border-color: #DCD6CB; color: #8C8579; opacity: 0.55; cursor: not-allowed; }
        .ag-lang-select {
            height: 48px; min-width: 78px; padding: 0 10px; border-radius: 14px;
            border: 1.5px solid #DCD6CB; background: #FFFFFF; color: #1C2B2F;
            font-size: 14px; font-weight: 700; text-align: center; outline: none; flex: none;
        }
        .ag-closed-bar {
            position: fixed; left: 12px; right: 12px; bottom: 76px; z-index: 940;
            max-width: 456px; margin: 0 auto; background: #1C2B2F; color: #FFFFFF;
            border-radius: 14px; padding: 10px 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.28);
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
        }
        .ag-closed-bar-btn {
            flex: none; height: 44px; padding: 0 14px; border-radius: 10px;
            border: 1.5px solid #F3D29B; background: transparent; color: #F3D29B;
            font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;
        }
        .ag-closed-bar-btn:disabled { opacity: 0.55; cursor: not-allowed; }

        /* Bottom Sheet Modal System */
        .v2-backdrop {
            position: fixed; inset: 0; z-index: 600; background: rgba(28,43,47,0.52);
            display: flex; align-items: flex-end; justify-content: center;
        }
        .v2-sheet {
            width: 100%; max-width: 480px; max-height: 92dvh; overflow-y: auto;
            background: var(--bg); color: var(--ink); border-radius: 20px 20px 0 0;
            padding: 10px 16px 20px; display: flex; flex-direction: column; gap: 14px;
            box-shadow: 0 -8px 30px rgba(0,0,0,0.22);
        }
        .v2-grabber { width: 40px; height: 4px; border-radius: 2px; background: #C9C2B5; align-self: center; flex: none; }
        .v2-res-card {
            background: var(--teal-tint); border: 1px solid var(--teal); border-radius: 14px;
            padding: 12px 14px; display: flex; flex-direction: column; gap: 8px;
        }
        .v2-guest-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
        .v2-guest-btn {
            height: 52px; border-radius: 12px; border: 1px solid var(--border); background: var(--surface);
            font-size: 18px; font-weight: 700; display: flex; align-items: center; justify-content: center;
        }
        .v2-guest-btn.active { border: 2px solid var(--teal); background: var(--teal-tint); color: var(--teal-dark); }
        .v2-input {
            width: 100%; min-height: 44px; border-radius: 12px; border: 1px solid var(--border);
            background: var(--surface); color: var(--ink); padding: 8px 12px; font-size: 14px; outline: none;
        }

        /* AG-P037 In bill / Thu tien styles */
        .ag-lang-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
        .ag-lang-btn {
            height: 46px; border-radius: 12px; background: var(--surface); border: 1px solid var(--border);
            font-size: 14px; font-weight: 700; display: flex; align-items: center; justify-content: center;
        }
        .ag-lang-btn.active { background: var(--teal); border-color: var(--teal); color: #FFFFFF; }
        .ag-pay-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .ag-pay-btn {
            min-height: 70px; border-radius: 14px; background: var(--surface); border: 1px solid var(--border);
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
            font-size: 13px; font-weight: 600; padding: 6px;
        }
        .ag-pay-btn.active { border: 2px solid var(--teal); background: var(--teal-tint); color: var(--teal-dark); font-weight: 700; }
        .ag-cash-pill {
            min-height: 44px; padding: 0 12px; border-radius: 10px; background: var(--surface-alt);
            border: 1px solid var(--border); font-size: 13px; font-weight: 600;
        }
        .ag-cash-pill.active { background: var(--teal-tint); border-color: var(--teal); color: var(--teal-dark); }

        /* Action rows in ... sheet & More tab */
        .v2-card { background: var(--surface); border-radius: 14px; padding: 12px 14px; border: 1px solid var(--divider); }
        .v2-action-row {
            width: 100%; min-height: 52px; padding: 10px 14px; border-radius: 14px;
            background: var(--surface); border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            font-size: 15px; font-weight: 600; text-align: left;
        }
        .v2-action-row.danger { color: var(--red); border-color: var(--red-border); background: var(--red-bg); }
        .v2-toast {
            position: fixed; left: 50%; bottom: 82px; transform: translateX(-50%); z-index: 950;
            background: #1C2B2F; color: #FFFFFF; padding: 10px 16px; border-radius: 12px;
            font-size: 13.5px; font-weight: 600; box-shadow: 0 8px 24px rgba(0,0,0,0.25); max-width: 92vw;
        }
        /* AG-P057 Quick Services */
        .v2-qs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .v2-qs-tile {
            min-height: 78px; border-radius: 14px; border: 1px solid var(--border); background: #FFFFFF;
            padding: 10px 12px; display: flex; flex-direction: column; justify-content: space-between;
            text-align: left; cursor: pointer; gap: 6px;
        }
        .v2-qs-tile.selected { border: 1.5px solid var(--teal); background: #EDF6F6; }
        .v2-qs-tile-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; }
        .v2-qs-tile-name { font-size: 14.5px; font-weight: 700; color: var(--ink); line-height: 1.25; }
        .v2-qs-tile-price { font-size: 13px; color: var(--muted); white-space: nowrap; }
        .v2-qs-other-btn {
            width: 100%; min-height: 46px; border-radius: 14px; border: 1.5px dashed var(--teal);
            background: transparent; color: var(--teal); font-size: 14.5px; font-weight: 700; cursor: pointer;
        }
        .v2-qs-switch { position: relative; display: inline-block; width: 46px; height: 26px; flex-shrink: 0; }
        .v2-qs-switch input { opacity: 0; width: 0; height: 0; }
        .v2-qs-slider {
            position: absolute; inset: 0; background: #D0CCC3; border-radius: 999px; transition: .2s; cursor: pointer;
        }
        .v2-qs-slider:before {
            content: ""; position: absolute; height: 20px; width: 20px; left: 3px; bottom: 3px;
            background: #fff; border-radius: 50%; transition: .2s;
        }
        .v2-qs-switch input:checked + .v2-qs-slider { background: var(--teal); }
        .v2-qs-switch input:checked + .v2-qs-slider:before { transform: translateX(20px); }
    </style>
</head>
<body>

    <!-- FULLSCREEN SECURITY LOGIN GATE -->
    <div id="loginGate" class="pin-gate">
        <div class="pin-card">
            <div style="text-align: center;">
                <div style="font-size: 18px; font-weight: 700; color: #1C2B2F;">Bamboo POS v2</div>
                <div style="font-size: 12px; color: #5B6B70;">Nhập mã PIN 4 số cá nhân để vào ca</div>
            </div>

            <div class="pin-role-row" id="v2LoginStaffChips">
                <button type="button" class="pin-role-chip active" onclick="v2SelectLoginRole(0, 'Tự động theo PIN', this)">Tự động</button>
                <button type="button" class="pin-role-chip" onclick="v2SelectLoginRole(1, 'Quản lý', this)">Quản lý</button>
                <button type="button" class="pin-role-chip" onclick="v2SelectLoginRole(2, 'Thu ngân', this)">Thu ngân</button>
                <button type="button" class="pin-role-chip" onclick="v2SelectLoginRole(3, 'Phục vụ 1', this)">Phục vụ 1</button>
                <button type="button" class="pin-role-chip" onclick="v2SelectLoginRole(4, 'Phục vụ 2', this)">Phục vụ 2</button>
                <button type="button" class="pin-role-chip" onclick="v2SelectLoginRole(5, 'Bếp & Bar', this)">Bếp &amp; Bar</button>
            </div>
            <div id="v2LoginRoleLabel" style="text-align: center; font-size: 12px; font-weight: 600; color: #0E7C86;">Tự động theo PIN</div>

            <div class="pin-dots">
                <div class="pin-dot" id="v2Dot0"></div>
                <div class="pin-dot" id="v2Dot1"></div>
                <div class="pin-dot" id="v2Dot2"></div>
                <div class="pin-dot" id="v2Dot3"></div>
            </div>

            <div id="v2LoginError" class="pin-err d-none"></div>

            <div class="pin-pad">
                <button type="button" class="pin-key" onclick="v2TapPin('1')">1</button>
                <button type="button" class="pin-key" onclick="v2TapPin('2')">2</button>
                <button type="button" class="pin-key" onclick="v2TapPin('3')">3</button>
                <button type="button" class="pin-key" onclick="v2TapPin('4')">4</button>
                <button type="button" class="pin-key" onclick="v2TapPin('5')">5</button>
                <button type="button" class="pin-key" onclick="v2TapPin('6')">6</button>
                <button type="button" class="pin-key" onclick="v2TapPin('7')">7</button>
                <button type="button" class="pin-key" onclick="v2TapPin('8')">8</button>
                <button type="button" class="pin-key" onclick="v2TapPin('9')">9</button>
                <button type="button" class="pin-key clear" onclick="v2ClearPin()">Xóa</button>
                <button type="button" class="pin-key" onclick="v2TapPin('0')">0</button>
                <button type="button" class="pin-key back" onclick="v2BackspacePin()">⌫</button>
            </div>

            <div class="v2-btn-row-2">
                <button type="button" class="v2-btn-outline" onclick="v2TestSpeaker()">🔊 Thử loa</button>
                <button type="button" class="v2-btn-outline" id="btnV2BackToOldPin" onclick="v2SwitchPosUi('v1')">Quay lại POS cũ</button>
            </div>
        </div>
    </div>

    <!-- MAIN AUTHENTICATED APP SHELL -->
    <div id="appShell" class="v2-shell d-none">
        <!-- HEADER 56px -->
        <header class="v2-header">
            <div class="v2-header-main">
                <div class="v2-header-title" id="v2HeaderTitle">Bamboo · Ca tối</div>
                <div class="v2-header-sub" id="v2HeaderSub">● Online · ● Máy in OK · --</div>
            </div>
            <button type="button" class="v2-bell-btn" id="v2BellBtn" onclick="v2OpenSheet('notificationsSheet')" aria-label="Thông báo">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M10 21h4"></path></svg>
                <span class="v2-bell-badge d-none" id="v2BellCount">0</span>
            </button>
        </header>

        <!-- TAB 1: BÀN -->
        <div id="v2-view-tables" style="flex: 1 1 auto; display: flex; flex-direction: column; overflow: hidden;">
            <div id="v2AlertWrap" class="v2-alert-wrap d-none"></div>

            <div class="v2-kpi-grid">
                <div class="v2-kpi-card"><b class="v2-kpi-val" id="v2KpiOcc">0/30</b><div class="v2-kpi-lbl">bàn có khách</div></div>
                <div class="v2-kpi-card d-none" id="v2KpiFloorCard"><b class="v2-kpi-val" id="v2KpiFloor">0 đ</b><div class="v2-kpi-lbl">đang tạm tính</div></div>
                <div class="v2-kpi-card"><b class="v2-kpi-val" id="v2KpiRes">0</b><div class="v2-kpi-lbl">đặt trước tối nay</div></div>
            </div>

            <nav class="v2-chips-row" id="v2ZoneChips"></nav>

            <div class="v2-scroll">
                <div class="v2-table-grid" id="v2TableGrid"></div>
                <div class="v2-legend">
                    <span><span style="color:#0E7C86">■</span> có khách</span>
                    <span><span style="color:#E08A1E">■</span> đã in tạm tính</span>
                    <span>┅ đặt trước</span>
                    <span><span style="color:#B39200">▢</span> mở lâu</span>
                    <span><span style="color:#B42318">●</span> đang gọi</span>
                </div>
            </div>
            <div id="v2QuickSvcMapBar" style="padding: 8px 14px 10px; background: var(--bg); border-top: 1px solid rgba(0,0,0,0.04);">
                <button type="button" onclick="v2OpenQuickServices(null)" style="width: 100%; height: 48px; border-radius: 14px; border: 1.5px solid var(--teal); background: #EDF6F6; color: var(--teal); font-size: 15.5px; font-weight: 700; display: flex; align-items: center; justify-content: center; cursor: pointer;">+ Dịch vụ nhanh</button>
            </div>
        </div>

        <!-- TAB 2: BẾP / BAR (KDS) -->
        <div id="v2-view-kds" class="d-none" style="flex: 1 1 auto; display: flex; flex-direction: column; overflow: hidden;">
            <nav class="v2-chips-row">
                <button type="button" class="v2-chip active" onclick="v2FilterKds('all', this)">Tất cả trạm</button>
                <button type="button" class="v2-chip" onclick="v2FilterKds('kitchen', this)">Bếp nóng</button>
                <button type="button" class="v2-chip" onclick="v2FilterKds('bar', this)">Quầy Bar</button>
            </nav>
            <div class="v2-scroll" id="v2KdsContainer"></div>
        </div>

        <!-- TAB 3: ĐẶT BÀN -->
        <div id="v2-view-reservations" class="d-none" style="flex: 1 1 auto; display: flex; flex-direction: column; overflow: hidden;">
            <div style="padding: 10px 12px 0; display: flex; gap: 8px; align-items: center;">
                <input type="text" class="v2-input" id="v2ResSearchInput" placeholder="Tìm tên, SĐT, mã đặt bàn..." oninput="v2RenderReservations()">
                <button type="button" class="v2-btn-primary" onclick="v2SyncNow()" style="flex: none;">Làm mới</button>
            </div>
            <nav class="v2-chips-row" id="v2ResChips">
                <button type="button" class="v2-chip active" onclick="v2FilterRes('upcoming', this)">Hôm nay &amp; sắp tới</button>
                <button type="button" class="v2-chip" onclick="v2FilterRes('pending', this)">Chờ xếp bàn</button>
                <button type="button" class="v2-chip" onclick="v2FilterRes('confirmed', this)">Đã xếp bàn</button>
                <button type="button" class="v2-chip" onclick="v2FilterRes('all', this)">Tất cả</button>
            </nav>
            <div class="v2-scroll" id="v2ReservationsList"></div>
        </div>

        <!-- TAB 4: THÊM -->
        <div id="v2-view-more" class="d-none" style="flex: 1 1 auto; overflow-y: auto; padding: 12px;">
            <div class="v2-card" style="margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <div>
                    <div style="font-size: 16px; font-weight: 700;" id="v2MoreStaffName">--</div>
                    <div style="font-size: 12px; color: var(--muted);" id="v2MoreStaffRole">--</div>
                </div>
                <button type="button" class="v2-btn-primary" id="v2ShiftBtn" onclick="v2ToggleShift()">Vào Ca</button>
            </div>

            <div style="display: flex; flex-direction: column; gap: 8px;">
                <button type="button" class="v2-action-row d-none" id="v2MoreReportsBtn" onclick="v2OpenDailyReport()">
                    <span>Báo cáo ca &amp; doanh thu hôm nay</span><span>›</span>
                </button>
                <button type="button" class="v2-action-row" onclick="v2OpenPinSwitch()">
                    <span>Đổi nhân viên (nhập PIN)</span><span>›</span>
                </button>
                <button type="button" class="v2-action-row" onclick="v2OpenSettingsSheet()">
                    <span>Cài đặt máy in, khổ giấy &amp; loa</span><span>›</span>
                </button>
                <a class="v2-action-row d-none" id="v2MoreDashboardLink" href="/admin/bamboo" style="text-decoration: none; color: inherit;">
                    <span>Dashboard Chủ Quán</span><span>›</span>
                </a>
                <button type="button" class="v2-action-row" onclick="v2ToggleTheme()">
                    <span>Giao diện Sáng / Tối</span><span id="v2ThemeStateLbl">Sáng</span>
                </button>
                <button type="button" class="v2-action-row" onclick="v2TestSpeaker()">
                    <span>Thử loa thông báo</span><span>🔊</span>
                </button>
                <button type="button" class="v2-action-row" id="btnV2SwitchBackOld" onclick="v2SwitchPosUi('v1')" style="border-color: var(--teal); color: var(--teal-dark);">
                    <span>Quay lại POS cũ</span><span>↺</span>
                </button>
                <button type="button" class="v2-action-row danger" onclick="v2Logout()">
                    <span>Đăng xuất</span><span>⎋</span>
                </button>
            </div>
        </div>

        <!-- BOTTOM NAV 64px -->
        <nav class="v2-bnav">
            <button type="button" class="v2-bnav-btn active" data-tab="tables" onclick="v2SwitchTab('tables')">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>
                <span>Bàn</span>
            </button>
            <button type="button" class="v2-bnav-btn" data-tab="kds" onclick="v2SwitchTab('kds')">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 13h18M5 13v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4M7 9V7a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"></path></svg>
                <span>Bếp / Bar</span>
            </button>
            <button type="button" class="v2-bnav-btn" data-tab="reservations" onclick="v2SwitchTab('reservations')">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>
                <span>Đặt bàn</span>
                <span class="v2-bnav-badge d-none" id="v2NavResBadge">0</span>
            </button>
            <button type="button" class="v2-bnav-btn" data-tab="more" onclick="v2SwitchTab('more')">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="5" cy="12" r="1.5"></circle><circle cx="12" cy="12" r="1.5"></circle><circle cx="19" cy="12" r="1.5"></circle></svg>
                <span>Thêm</span>
            </button>
        </nav>

        <!-- ORDER / ORDERED SCREEN (MOCKUP 3 & 4) -->
        <div id="v2OrderScreen" class="v2-order-screen d-none">
            <header class="v2-header" style="padding: 0 8px; gap: 6px;">
                <button type="button" class="v2-icon-btn" onclick="v2CloseOrderScreen()" aria-label="Quay lại">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"><path d="M15 6l-6 6 6 6"></path></svg>
                </button>
                <div class="v2-header-main" onclick="v2OpenGuestCountSheet()" style="cursor: pointer;">
                    <div class="v2-header-title" id="v2OrdTitle">Bàn -- · --</div>
                    <div class="v2-header-sub" id="v2OrdSub">-- khách ✎ · --:-- · 0 đ</div>
                </div>
                <button type="button" class="v2-pill-header-btn" id="v2OrdInBillBtn" onclick="v2OpenPrintBillSheet()">In tạm tính</button>
                <button type="button" class="v2-icon-btn" id="v2OrdMoreBtn" onclick="v2OpenSheet('moreActionsSheet')" aria-label="Thao tác bàn" style="font-size: 22px; font-weight: 700;">⋯</button>
            </header>

            <div class="v2-search-row" id="v2OrderSearchRow">
                <div class="v2-search-box">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8C8579" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
                    <input type="text" id="v2MenuSearchInput" placeholder="Tìm món · gõ tắt" oninput="v2RenderMenuItems()">
                    <button type="button" class="v2-voice-btn" onclick="v2OpenVoiceSheet()" aria-label="Gọi món bằng giọng nói">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3"></path></svg>
                    </button>
                </div>
                <button type="button" class="v2-custom-dish-btn" onclick="v2OpenCustomDishSheet()">+ Món ngoài</button>
            </div>

            <div class="v2-tabs">
                <button type="button" class="v2-tab active" id="v2TabMenu" onclick="v2SwitchOrderTab('menu')">Thực đơn</button>
                <button type="button" class="v2-tab" id="v2TabOrdered" onclick="v2SwitchOrderTab('ordered')">Đã gọi · 0 món</button>
            </div>

            <!-- Subtab 1: Menu -->
            <div id="v2OrderSubMenu" style="flex: 1 1 auto; display: flex; flex-direction: column; overflow: hidden;">
                <nav class="v2-chips-row" id="v2CatChips"></nav>
                <div class="v2-scroll">
                    <div class="v2-menu-list" id="v2MenuList"></div>
                </div>
                <div id="v2StickyCartBar" class="v2-cart-bar d-none">
                    <button type="button" class="v2-cart-meta" onclick="v2OpenCartSheet()">
                        <b style="font-size: 15px;" id="v2CartSummaryTitle">0 món mới · 0 đ</b>
                        <span style="font-size: 12px; color: var(--muted);" id="v2CartSummarySub">chạm để xem / ghi chú</span>
                    </button>
                    <button type="button" class="v2-cart-cta" id="v2CartSendBtn" onclick="v2SubmitCartOrder()">Gửi · --</button>
                </div>
            </div>

            <!-- Subtab 2: Ordered & Reprint -->
            <div id="v2OrderSubOrdered" class="d-none" style="flex: 1 1 auto; display: flex; flex-direction: column; overflow: hidden;">
                <div class="v2-scroll" style="padding-top: 10px;" id="v2OrderedContainer"></div>
                <div class="v2-cart-bar" style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 10px 12px 14px;">
                    <button type="button" class="v2-btn-outline" style="height: 52px; border-radius: 14px; font-size: 15px; font-weight: 700;" onclick="v2SwitchOrderTab('menu')">+ Gọi thêm</button>
                    <button type="button" class="v2-btn-green" onclick="v2OpenCheckoutSheet()">Thu tiền</button>
                </div>
            </div>
        </div>
    </div>

    <!-- SHEETS (BACKDROPS) -->

    <!-- 1. Open Table Sheet (Mockup 2) -->
    <div id="openTableSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'openTableSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
                <h2 style="margin: 0; font-size: 26px; font-weight: 700;" id="v2OpenTblHeading">Mở bàn --</h2>
                <span style="font-size: 14px; color: var(--muted);" id="v2OpenTblZone">--</span>
            </div>

            <div id="v2OpenResMatchCard" class="v2-res-card d-none">
                <div style="font-size: 14px; line-height: 1.4;" id="v2OpenResMatchText"></div>
                <div class="v2-btn-row-2">
                    <button type="button" class="v2-btn-primary" id="v2BtnMatchResYes" onclick="v2ConfirmMatchedRes()">Đúng khách này</button>
                    <button type="button" class="v2-btn-outline" id="v2BtnMatchResNo" onclick="v2DismissMatchedRes()">Khách khác</button>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 8px;">
                <div style="font-size: 15px; font-weight: 600;">Số khách</div>
                <div class="v2-guest-grid" id="v2OpenGuestGrid">
                    <button type="button" class="v2-guest-btn" data-g="1" onclick="v2PickOpenGuests(1)">1</button>
                    <button type="button" class="v2-guest-btn" data-g="2" onclick="v2PickOpenGuests(2)">2</button>
                    <button type="button" class="v2-guest-btn" data-g="3" onclick="v2PickOpenGuests(3)">3</button>
                    <button type="button" class="v2-guest-btn" data-g="4" onclick="v2PickOpenGuests(4)">4</button>
                    <button type="button" class="v2-guest-btn" data-g="5" onclick="v2PickOpenGuests(5)">5</button>
                    <button type="button" class="v2-guest-btn" data-g="6" onclick="v2PickOpenGuests(6)">6</button>
                    <button type="button" class="v2-guest-btn" data-g="8" onclick="v2PickOpenGuests(8)">8</button>
                    <button type="button" class="v2-guest-btn" data-g="other" style="font-size: 15px; font-weight: 600;" onclick="v2ToggleOtherGuestStepper()">Khác…</button>
                </div>
                <div id="v2OpenOtherGuestRow" class="d-none" style="display: flex; align-items: center; justify-content: space-between; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 6px 12px;">
                    <span style="font-size: 14px; font-weight: 600;">Nhập số khách</span>
                    <div class="v2-stepper">
                        <button type="button" class="v2-step-btn" onclick="v2StepOtherGuests(-1)">−</button>
                        <b class="v2-step-qty" id="v2OpenOtherGuestVal" style="width: 34px;">7</b>
                        <button type="button" class="v2-step-btn plus" onclick="v2StepOtherGuests(1)">+</button>
                    </div>
                </div>
                <div style="font-size: 12px; color: var(--muted);">Không chọn cũng mở được (tính 2 khách) — chọn đúng số giúp báo cáo TB/khách chính xác.</div>
            </div>

            <input type="text" class="v2-input" id="v2OpenTblNote" placeholder="Ghi chú bàn (sinh nhật, ghế em bé…)">

            <div id="v2CleaningBanner" class="v2-card d-none" style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <span style="font-size: 13px; color: var(--muted);">Bàn đang ở trạng thái dọn dẹp</span>
                <button type="button" class="v2-btn-outline" onclick="v2MarkTableCleaned()">Đã dọn xong</button>
            </div>

            <button type="button" class="v2-btn-primary xl" id="v2OpenAndOrderBtn" onclick="v2ConfirmOpenTable(true)">Mở bàn &amp; gọi món</button>
            <button type="button" class="v2-btn-outline" id="v2OpenOnlyBtn" onclick="v2ConfirmOpenTable(false)" style="border: none; background: transparent; color: var(--muted);">Chỉ mở bàn, gọi món sau</button>
        </div>
    </div>

    <!-- 2. Cart Drawer Sheet (State 7) -->
    <div id="cartSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'cartSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 19px; font-weight: 700;" id="v2CartSheetTitle">Giỏ món mới</h3>
                <button type="button" class="v2-btn-outline" onclick="v2ClearCart()" style="color: var(--red); border-color: var(--red-border);">Xóa giỏ</button>
            </div>
            <div id="v2CartItemsContainer" style="display: flex; flex-direction: column; gap: 10px;"></div>
            <input type="text" class="v2-input" id="v2CartRoundNote" placeholder="Ghi chú chung cả lượt (VD: làm gấp, ra cùng lúc...)">
            <button type="button" class="v2-btn-primary tall" id="v2CartSheetSendBtn" onclick="v2SubmitCartOrder(true)">Gửi bếp / bar</button>
            <button type="button" class="v2-btn-outline" id="v2CartSheetNoPrintBtn" onclick="v2SubmitCartOrder(false)" style="height: 48px; border-radius: 14px; border: 1.5px solid var(--teal); color: var(--teal); font-size: 15px; font-weight: 700;">Ghi vào bàn, không in phiếu</button>
        </div>
    </div>

    <!-- 3. Weight / Market-Price Sheet -->
    <div id="weightPriceSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'weightPriceSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;" id="v2WeightDishName">Nhập giá món</h3>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label style="font-size: 13px; font-weight: 600;">Trọng lượng / quy cách (tùy chọn)</label>
                <input type="text" class="v2-input" id="v2WeightNoteInput" placeholder="VD: 600g, 1.2kg">
            </div>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label style="font-size: 13px; font-weight: 600;">Đơn giá (đ) *</label>
                <input type="number" inputmode="numeric" class="v2-input" id="v2WeightPriceInput" placeholder="VD: 660000">
            </div>
            <button type="button" class="v2-btn-primary tall" onclick="v2ConfirmWeightItem()">Thêm vào giỏ</button>
        </div>
    </div>

    <!-- 4. Custom Dish Sheet (AG-P037 station selector) -->
    <div id="customDishSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'customDishSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;">+ Thêm món ngoài / dịch vụ</h3>
            <input type="text" class="v2-input" id="v2CustomDishName" placeholder="Tên món hoặc dịch vụ...">
            <div class="v2-btn-row-2">
                <input type="number" inputmode="numeric" class="v2-input" id="v2CustomDishPrice" placeholder="Đơn giá (đ)">
                <input type="number" inputmode="numeric" class="v2-input" id="v2CustomDishQty" value="1" min="1" placeholder="Số lượng">
            </div>
            <div>
                <div style="font-size: 13px; font-weight: 600; margin-bottom: 6px;">Nơi nhận phiếu</div>
                <div class="ag-pay-grid" id="v2CustomStationGrid">
                    <button type="button" class="v2-chip active" data-st="kitchen" onclick="v2PickCustomStation('kitchen')">Bếp</button>
                    <button type="button" class="v2-chip" data-st="bar" onclick="v2PickCustomStation('bar')">Bar</button>
                    <button type="button" class="v2-chip" data-st="none" onclick="v2PickCustomStation('none')">Dịch vụ</button>
                </div>
            </div>
            <input type="text" class="v2-input" id="v2CustomDishNote" placeholder="Ghi chú (tùy chọn)">
            <button type="button" class="v2-btn-primary tall" onclick="v2SubmitCustomDish()">Thêm vào bàn</button>
        </div>
    </div>

    <!-- 5. AI Voice Order Sheet -->
    <div id="voiceOrderSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'voiceOrderSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Gọi món bằng giọng nói AI</h3>
            <div style="display: flex; gap: 8px;">
                <input type="text" class="v2-input" id="v2VoiceInput" placeholder="Đọc hoặc nhập câu gọi món...">
                <button type="button" class="v2-btn-primary" onclick="v2StartSpeechInput()">🎙</button>
            </div>
            <button type="button" class="v2-btn-outline" onclick="v2ParseVoiceText()">Phân tích món</button>
            <div id="v2VoicePreview" style="font-size: 13px; color: var(--muted);"></div>
            <button type="button" class="v2-btn-primary tall d-none" id="v2VoiceAddBtn" onclick="v2AddVoiceParsedToCart()">Thêm vào giỏ</button>
        </div>
    </div>

    <!-- 6. Item Qty / Cancel Item Sheet (State 9 - reason optional Q4 B) -->
    <div id="cancelItemSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'cancelItemSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div>
                <h3 style="margin: 0; font-size: 18px; font-weight: 700;" id="v2CancelItemTitle">--</h3>
                <div style="font-size: 13px; color: var(--muted);" id="v2CancelItemMeta">--</div>
            </div>

            <div class="v2-card" style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                <div>
                    <div style="font-size: 14px; font-weight: 700;">Đổi số lượng</div>
                    <div style="font-size: 12px; color: var(--muted);">Cập nhật lại số lượng dòng này</div>
                </div>
                <div class="v2-stepper">
                    <button type="button" class="v2-step-btn" onclick="v2StepEditItemQty(-1)">−</button>
                    <b class="v2-step-qty" id="v2EditItemQtyVal">1</b>
                    <button type="button" class="v2-step-btn plus" onclick="v2StepEditItemQty(1)">+</button>
                </div>
            </div>
            <button type="button" class="v2-btn-primary" onclick="v2SaveItemQtyChange()">Lưu số lượng mới</button>

            <div style="border-top: 1px solid var(--divider); padding-top: 10px; display: flex; flex-direction: column; gap: 8px;">
                <div style="font-size: 14px; font-weight: 700; color: var(--red);">Hoặc huỷ món (bắn phiếu huỷ nếu món bếp/bar)</div>
                <div class="v2-chips-row" style="padding: 0;" id="v2CancelReasonChips">
                    <button type="button" class="v2-chip" onclick="v2PickCancelReason('Khách đổi ý', this)">Khách đổi ý</button>
                    <button type="button" class="v2-chip" onclick="v2PickCancelReason('Bấm nhầm / chọn sai bàn', this)">Bấm nhầm bàn</button>
                    <button type="button" class="v2-chip" onclick="v2PickCancelReason('Hết nguyên liệu', this)">Hết món</button>
                </div>
                <input type="text" class="v2-input" id="v2CancelReasonInput" placeholder="Lý do huỷ (có thể bỏ qua)...">
                <button type="button" class="v2-btn-danger" id="v2ConfirmCancelItemBtn" onclick="v2ConfirmCancelItem()">Huỷ món này</button>
            </div>
        </div>
    </div>

    <!-- 7. Menu ... (Chuyển, Gộp, Tách bill, Giảm giá, Đổi khách, Huỷ bàn - State 10) -->
    <div id="moreActionsSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'moreActionsSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 19px; font-weight: 700;" id="v2MoreActHeading">Thao tác bàn --</h3>
            <button type="button" class="v2-action-row" onclick="v2OpenTransferSheet()"><span>Chuyển bàn</span><span>›</span></button>
            <button type="button" class="v2-action-row" onclick="v2OpenMergeSheet()"><span>Gộp bàn</span><span>›</span></button>
            <button type="button" class="v2-action-row" onclick="v2OpenSplitSheet()"><span>Tách bill (theo món / chia đều)</span><span>›</span></button>
            <button type="button" class="v2-action-row" onclick="v2OpenDiscountSheet()"><span>Giảm giá</span><span id="v2DiscountPermBadge" style="font-size:12px; color:var(--muted);">›</span></button>
            <button type="button" class="v2-action-row" onclick="v2OpenGuestCountSheet()"><span>Đổi số khách</span><span>›</span></button>
            <button type="button" class="v2-action-row danger" onclick="v2OpenCancelTableSheet()"><span>Huỷ bàn</span><span>✕</span></button>
        </div>
    </div>

    <!-- 8. Transfer Table Sheet (State 11) -->
    <div id="transferSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'transferSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;" id="v2TransferTitle">Chuyển bàn</h3>
            <div style="font-size: 13px; color: var(--muted);">Chọn bàn trống (hoặc bàn đang có khách để gộp sang):</div>
            <div class="v2-table-grid" id="v2TransferGrid"></div>
            <button type="button" class="v2-btn-primary tall v2-btn-disabled" id="v2ConfirmTransferBtn" disabled onclick="v2ConfirmTransfer()">Chọn bàn đích để chuyển</button>
        </div>
    </div>

    <!-- 9. Merge Tables Sheet -->
    <div id="mergeSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'mergeSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;" id="v2MergeTitle">Gộp thêm bàn khác vào bàn này</h3>
            <div id="v2MergeList" style="display: flex; flex-direction: column; gap: 8px;"></div>
            <button type="button" class="v2-btn-primary tall v2-btn-disabled" id="v2ConfirmMergeBtn" disabled onclick="v2ConfirmMerge()">Gộp các bàn đã chọn</button>
        </div>
    </div>

    <!-- 10. Split Bill Sheet (Items / Equal + Mark Part Paid - State 12) -->
    <div id="splitSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'splitSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;" id="v2SplitTitle">Tách bill</h3>
            <div class="v2-tabs" style="padding: 0;">
                <button type="button" class="v2-tab active" id="v2SplitTabItems" onclick="v2SwitchSplitTab('items')">Tách theo món</button>
                <button type="button" class="v2-tab" id="v2SplitTabEqual" onclick="v2SwitchSplitTab('equal')">Chia đều</button>
            </div>

            <div id="v2SplitItemsPane" style="display: flex; flex-direction: column; gap: 10px;">
                <div id="v2SplitItemsList" style="display: flex; flex-direction: column; gap: 8px;"></div>
                <div>
                    <div style="font-size: 13px; font-weight: 600; margin-bottom: 6px;">Tách sang</div>
                    <select class="v2-input" id="v2SplitTargetSelect"></select>
                </div>
                <button type="button" class="v2-btn-primary tall" id="v2ConfirmSplitItemsBtn" onclick="v2ConfirmSplitByItems()">Xác nhận tách món (0 đ)</button>
            </div>

            <div id="v2SplitEqualPane" class="d-none" style="display: flex; flex-direction: column; gap: 10px;">
                <div class="v2-card" style="display: flex; align-items: center; justify-content: space-between;">
                    <span style="font-size: 14px; font-weight: 600;">Số phần chia đều</span>
                    <div class="v2-stepper">
                        <button type="button" class="v2-step-btn" onclick="v2StepEqualSplit(-1)">−</button>
                        <b class="v2-step-qty" id="v2EqualSplitCountVal">2</b>
                        <button type="button" class="v2-step-btn plus" onclick="v2StepEqualSplit(1)">+</button>
                    </div>
                </div>
                <button type="button" class="v2-btn-primary tall" onclick="v2ConfirmSplitEqually()">Tạo bảng chia đều</button>
                <div id="v2EqualSplitPartsBox" style="display: flex; flex-direction: column; gap: 8px;"></div>
            </div>
        </div>
    </div>

    <!-- 11. Discount Sheet (Manager only or Manager PIN) -->
    <div id="discountSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'discountSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Giảm giá</h3>
            <div class="v2-chips-row" style="padding: 0;">
                <button type="button" class="v2-chip" onclick="v2QuickDisc('percent', 10)">10%</button>
                <button type="button" class="v2-chip" onclick="v2QuickDisc('percent', 15)">15%</button>
                <button type="button" class="v2-chip" onclick="v2QuickDisc('percent', 20)">20%</button>
                <button type="button" class="v2-chip" onclick="v2QuickDisc('amount', 0)">Xóa giảm</button>
            </div>
            <div class="v2-btn-row-2">
                <select class="v2-input" id="v2DiscType"><option value="percent">Theo %</option><option value="amount">Theo số tiền (đ)</option></select>
                <input type="number" inputmode="numeric" class="v2-input" id="v2DiscVal" placeholder="VD: 10">
            </div>
            <div id="v2ManagerPinWrap" class="d-none">
                <div style="font-size: 12.5px; color: var(--amber-warn); margin-bottom: 4px;">Cần mã PIN Quản lý để xác nhận giảm giá:</div>
                <input type="password" inputmode="numeric" maxlength="6" class="v2-input" id="v2ManagerPinInput" placeholder="Nhập PIN Quản lý...">
            </div>
            <button type="button" class="v2-btn-primary tall" onclick="v2ApplyDiscountSubmit()">Áp dụng giảm giá</button>
        </div>
    </div>

    <!-- 12. Guest Count Edit Sheet -->
    <div id="guestCountSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'guestCountSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Cập nhật số khách</h3>
            <div class="v2-guest-grid">
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(1)">1</button>
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(2)">2</button>
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(3)">3</button>
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(4)">4</button>
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(5)">5</button>
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(6)">6</button>
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(8)">8</button>
                <button type="button" class="v2-guest-btn" onclick="v2SaveGuestCount(10)">10</button>
            </div>
            <div style="display: flex; gap: 8px;">
                <input type="number" inputmode="numeric" class="v2-input" id="v2CustomGuestInput" placeholder="Số khác...">
                <button type="button" class="v2-btn-primary" onclick="v2SaveGuestCount(Number(document.getElementById('v2CustomGuestInput').value)||2)">Lưu</button>
            </div>
        </div>
    </div>

    <!-- 13. Cancel Table Sheet -->
    <div id="cancelTableSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'cancelTableSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700; color: var(--red);">Huỷ toàn bộ bàn</h3>
            <div class="v2-chips-row" style="padding: 0;">
                <button type="button" class="v2-chip" onclick="document.getElementById('v2CancelTblReason').value='Khách bỏ về'">Khách bỏ về</button>
                <button type="button" class="v2-chip" onclick="document.getElementById('v2CancelTblReason').value='Mở nhầm bàn'">Mở nhầm bàn</button>
            </div>
            <input type="text" class="v2-input" id="v2CancelTblReason" placeholder="Lý do huỷ bàn (tùy chọn)...">
            <button type="button" class="v2-btn-danger" onclick="v2ConfirmCancelTable()">Xác nhận huỷ bàn</button>
        </div>
    </div>

    <!-- 14. In Bill Sheet (AG-P037) -->
    <div id="printBillSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'printBillSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                <div>
                    <div id="v2PrintBillMeta" style="font-size: 13px; color: var(--muted);">Bàn --</div>
                    <h3 style="margin: 2px 0 0; font-size: 20px; font-weight: 700;">In tạm tính</h3>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 12px; color: var(--muted);">Tổng thanh toán</div>
                    <div id="v2PrintBillTotal" style="font-size: 22px; font-weight: 700; color: var(--teal);">0 đ</div>
                </div>
            </div>
            <div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                    <span style="font-size: 15px; font-weight: 600;">Ngôn ngữ bill</span>
                    <span id="v2PrintBillSourceNote" style="font-size: 12px; color: var(--muted);"></span>
                </div>
                <div class="ag-lang-grid" id="v2PrintBillLangGrid">
                    <button type="button" class="ag-lang-btn" data-lang="vi" onclick="v2PickPrintLang('vi')">VI</button>
                    <button type="button" class="ag-lang-btn" data-lang="en" onclick="v2PickPrintLang('en')">EN</button>
                    <button type="button" class="ag-lang-btn" data-lang="ru" onclick="v2PickPrintLang('ru')">RU</button>
                    <button type="button" class="ag-lang-btn" data-lang="de" onclick="v2PickPrintLang('de')">DE</button>
                    <button type="button" class="ag-lang-btn" data-lang="fr" onclick="v2PickPrintLang('fr')">FR</button>
                    <button type="button" class="ag-lang-btn" data-lang="ja" onclick="v2PickPrintLang('ja')">JA</button>
                    <button type="button" class="ag-lang-btn" data-lang="ko" onclick="v2PickPrintLang('ko')">KO</button>
                    <button type="button" class="ag-lang-btn" data-lang="zh" onclick="v2PickPrintLang('zh')">ZH</button>
                </div>
            </div>
            <div>
                <div style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">Khách trả bằng <span style="color: var(--red);">*</span></div>
                <div class="ag-pay-grid" id="v2PrintBillPayGrid">
                    <button type="button" class="ag-pay-btn" data-method="cod" onclick="v2PickPrintPay('cod')"><span>💵</span><span>Tiền mặt</span></button>
                    <button type="button" class="ag-pay-btn" data-method="card" onclick="v2PickPrintPay('card')"><span>💳</span><span>Thẻ</span></button>
                    <button type="button" class="ag-pay-btn" data-method="bank_qr" onclick="v2PickPrintPay('bank_qr')"><span>📱</span><span>Chuyển khoản</span></button>
                </div>
                <div style="font-size: 12px; color: var(--amber-warn); margin-top: 6px;">Chọn 1 cách trả để in tạm tính. Chuyển khoản: phiếu tạm tính in kèm mã VietQR đúng số tiền.</div>
            </div>
            <button type="button" class="v2-btn-primary tall v2-btn-disabled" id="v2BtnConfirmPrintBill" disabled onclick="v2ConfirmPrintBill()">In tạm tính</button>
        </div>
    </div>

    <!-- 15. Checkout / Thu tiền Sheet (AG-P037) -->
    <div id="checkoutSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'checkoutSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                <div>
                    <div id="v2ChkMeta" style="font-size: 13px; color: var(--muted);">Bàn --</div>
                    <h3 style="margin: 2px 0 0; font-size: 20px; font-weight: 700;">Thu tiền &amp; đóng bàn</h3>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 12px; color: var(--muted);">Phải thu</div>
                    <div id="v2ChkTotal" style="font-size: 22px; font-weight: 700; color: var(--teal);">0 đ</div>
                </div>
            </div>
            <div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                    <span style="font-size: 15px; font-weight: 600;">Khách trả bằng</span>
                    <span id="v2ChkSubnote" style="font-size: 12px; color: var(--muted);"></span>
                </div>
                <div class="ag-pay-grid" id="v2ChkPayGrid">
                    <button type="button" class="ag-pay-btn" data-method="cod" onclick="v2PickChkPay('cod')"><span>💵</span><span>Tiền mặt</span></button>
                    <button type="button" class="ag-pay-btn" data-method="card" onclick="v2PickChkPay('card')"><span>💳</span><span>Thẻ</span></button>
                    <button type="button" class="ag-pay-btn" data-method="bank_qr" onclick="v2PickChkPay('bank_qr')"><span>📱</span><span>Chuyển khoản</span></button>
                </div>
            </div>
            <div id="v2ChkCashBox" class="v2-card d-none" style="display: flex; flex-direction: column; gap: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                    <span style="font-size: 14px;">Khách đưa</span>
                    <input type="number" inputmode="numeric" class="v2-input" id="v2ChkCashInput" style="max-width: 160px; text-align: right; font-weight: 700;" oninput="v2CalcChange()">
                </div>
                <div id="v2ChkCashSugg" style="display: flex; gap: 6px; flex-wrap: wrap;"></div>
                <div style="display: flex; justify-content: space-between; font-size: 15px;">
                    <span>Trả lại khách</span>
                    <b id="v2ChkChange" style="color: var(--green);">0 đ</b>
                </div>
            </div>
            <div id="v2ChkQrBox" class="v2-card d-none" style="display: flex; flex-direction: column; gap: 8px;">
                <div style="font-size: 14px; font-weight: 600;">Đã thấy tiền vào tài khoản?</div>
                <div id="v2ChkQrMemo" style="font-size: 13px; color: var(--muted);"></div>
                <img id="v2ChkQrImg" src="" alt="VietQR" style="max-height: 180px; width: auto; align-self: center; border-radius: 10px; border: 1px solid var(--border);">
            </div>
            <div id="v2ChkCardBox" class="v2-card d-none">
                <div style="font-size: 14px; font-weight: 600;">Đã quẹt thẻ thành công trên máy POS?</div>
                <div style="font-size: 13px; color: var(--muted); margin-top: 4px;">Xác nhận giao dịch thành công trước khi đóng bàn.</div>
            </div>
            <button type="button" class="ag-btn-noprint v2-btn-disabled" id="v2BtnConfirmChk" disabled onclick="v2ConfirmCheckout(false)">
                <span>Đã thu tiền · Đóng bàn</span>
                <span class="sub">không in bill</span>
            </button>
            <div class="ag-btn-print-row">
                <button type="button" class="ag-btn-print-outline is-disabled" id="v2BtnConfirmChkPrint" disabled onclick="v2ConfirmCheckout(true)">Đóng bàn &amp; in bill</button>
                <select class="ag-lang-select" id="v2ChkLangSelect" aria-label="Ngôn ngữ bill">
                    <option value="vi">VI</option>
                    <option value="en">EN</option>
                    <option value="ru">RU</option>
                    <option value="de">DE</option>
                    <option value="fr">FR</option>
                    <option value="ja">JA</option>
                    <option value="ko">KO</option>
                    <option value="zh">ZH</option>
                </select>
            </div>
        </div>
    </div>

    <!-- 18. Quick Services Sheet (AG-P057) -->
    <div id="quickServicesSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'quickServicesSheet')">
        <div class="v2-sheet" style="max-height: 90vh;">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
                <h3 style="margin: 0; font-size: 20px; font-weight: 700;">Dịch vụ nhanh</h3>
                <span style="font-size: 13px; color: var(--muted);">không in bếp / bar</span>
            </div>
            <div class="v2-qs-grid" id="v2QsGrid" style="max-height: 44vh; overflow-y: auto;"></div>
            <div id="v2QsAskPriceBox" class="v2-card d-none" style="display: flex; flex-direction: column; gap: 8px; border-color: var(--teal); background: #F7FAFA;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <b id="v2QsAskPriceTitle" style="font-size: 14px;">Nhập giá</b>
                    <button type="button" style="border: none; background: transparent; color: var(--muted); font-size: 13px; cursor: pointer;" onclick="v2QsCloseAskPrice()">Huỷ</button>
                </div>
                <div style="display: flex; gap: 8px;">
                    <input type="number" inputmode="numeric" min="1000" step="1000" class="v2-input" id="v2QsAskPriceInput" placeholder="Ví dụ: 250000" style="flex: 1;">
                    <button type="button" class="v2-btn-primary" style="width: auto; padding: 0 18px; min-height: 44px;" onclick="v2QsConfirmAskPrice()">Chọn</button>
                </div>
            </div>
            <button type="button" class="v2-qs-other-btn" onclick="v2QsOpenOtherSheet()">+ Dịch vụ khác</button>
            <div style="display: flex; justify-content: space-between; align-items: baseline; padding-top: 2px;">
                <span id="v2QsCountText" style="font-size: 14px; color: var(--muted);">0 dịch vụ</span>
                <b id="v2QsTotalText" style="font-size: 20px; font-weight: 800;">0 ₫</b>
            </div>
            <div id="v2QsActions" style="display: flex; flex-direction: column; gap: 8px;"></div>
        </div>
    </div>

    <!-- 19. Quick Service Other Sheet (AG-P057) -->
    <div id="quickServiceOtherSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'quickServiceOtherSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 20px; font-weight: 700;">Dịch vụ khác</h3>
            <div>
                <div style="font-size: 13.5px; font-weight: 600; margin-bottom: 6px;">Tên dịch vụ</div>
                <input type="text" class="v2-input" id="v2QsOtherName" maxlength="100" placeholder="VD: Gửi xe máy, Thuê loa...">
            </div>
            <div style="display: grid; grid-template-columns: 1fr auto; gap: 10px; align-items: end;">
                <div>
                    <div style="font-size: 13.5px; font-weight: 600; margin-bottom: 6px;">Giá (₫)</div>
                    <input type="number" inputmode="numeric" min="1000" step="1000" class="v2-input" id="v2QsOtherPrice" placeholder="10000">
                </div>
                <div>
                    <div style="font-size: 13.5px; font-weight: 600; margin-bottom: 6px;">Số lượng</div>
                    <div class="v2-stepper" style="height: 46px; padding: 0 6px; border: 1px solid var(--border); border-radius: 12px; background: #fff;">
                        <button type="button" class="v2-step-btn" onclick="v2QsStepOtherQty(-1)">−</button>
                        <b class="v2-step-qty" id="v2QsOtherQtyVal" style="width: 28px;">1</b>
                        <button type="button" class="v2-step-btn plus" onclick="v2QsStepOtherQty(1)">+</button>
                    </div>
                </div>
            </div>
            <div class="v2-card" style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <div>
                    <div style="font-size: 14px; font-weight: 700;">Lưu thành ô bấm sẵn</div>
                    <div style="font-size: 12px; color: var(--muted);">Lần sau chỉ cần chạm, khỏi gõ lại</div>
                </div>
                <label class="v2-qs-switch">
                    <input type="checkbox" id="v2QsOtherSaveTile">
                    <span class="v2-qs-slider"></span>
                </label>
            </div>
            <button type="button" class="v2-btn-primary tall" id="v2QsOtherAddBtn" onclick="v2QsAddOtherItem()">Thêm vào danh sách</button>
        </div>
    </div>

    <!-- 20. Quick Service Pick Table Sheet (AG-P057) -->
    <div id="quickServiceTableSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'quickServiceTableSheet')">
        <div class="v2-sheet" style="max-height: 85vh;">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
                <h3 style="margin: 0; font-size: 20px; font-weight: 700;">Cộng vào bàn nào?</h3>
                <span id="v2QsOpenTablesCount" style="font-size: 13px; color: var(--muted);">0 bàn đang mở</span>
            </div>
            <div id="v2QsPickTblSummary" class="v2-card" style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; font-size: 13.5px; font-weight: 600;"></div>
            <div class="v2-qs-grid" id="v2QsOpenTablesGrid" style="max-height: 40vh; overflow-y: auto;"></div>
            <button type="button" class="v2-btn-primary tall is-disabled" id="v2QsConfirmTableBtn" disabled onclick="v2QsSubmitToTable()">Chọn bàn để cộng</button>
        </div>
    </div>

    <!-- 21. Quick Service Walk-in Pay Sheet (AG-P057) -->
    <div id="quickServicePaySheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'quickServicePaySheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 8px;">
                <div style="min-width: 0;">
                    <div id="v2QsPayItemsSub" style="font-size: 12.5px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Khách lẻ</div>
                    <h3 style="margin: 0; font-size: 21px; font-weight: 800;">Thu tiền dịch vụ</h3>
                </div>
                <div style="text-align: right; flex-shrink: 0;">
                    <div style="font-size: 12px; color: var(--muted);">Phải thu</div>
                    <div id="v2QsPayTotal" style="font-size: 22px; font-weight: 800; color: var(--teal);">0 ₫</div>
                </div>
            </div>
            <div>
                <div style="font-size: 14px; font-weight: 700; margin-bottom: 8px;">Khách trả bằng</div>
                <div class="ag-pay-grid" id="v2QsPayMethods">
                    <button type="button" class="ag-pay-btn" data-m="cash" onclick="v2QsSelectPayMethod('cash')">Tiền mặt</button>
                    <button type="button" class="ag-pay-btn" data-m="card" onclick="v2QsSelectPayMethod('card')">Thẻ</button>
                    <button type="button" class="ag-pay-btn" data-m="bank_qr" onclick="v2QsSelectPayMethod('bank_qr')">Chuyển khoản</button>
                </div>
            </div>
            <div id="v2QsCashBox" class="v2-card d-none" style="display: flex; flex-direction: column; gap: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                    <span style="font-size: 14px; font-weight: 600;">Khách đưa</span>
                    <input type="number" inputmode="numeric" class="v2-input" id="v2QsCashInput" oninput="v2QsCalcChange()" style="width: 140px; text-align: right; font-weight: 700;">
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 14px; color: var(--muted);">Trả lại khách</span>
                    <b id="v2QsChangeDue" style="font-size: 16px; color: #16A34A;">0 ₫</b>
                </div>
            </div>
            <button type="button" class="v2-btn-primary tall is-disabled" id="v2QsPayNoPrintBtn" disabled onclick="v2QsSubmitWalkIn(false)" style="display: flex; flex-direction: column; line-height: 1.2;">
                <span>Đã thu tiền</span>
                <span style="font-size: 12px; font-weight: 500; opacity: 0.85;">không in bill</span>
            </button>
            <button type="button" class="ag-btn-print-outline is-disabled" id="v2QsPayPrintBtn" disabled onclick="v2QsSubmitWalkIn(true)">Đã thu &amp; in bill</button>
        </div>
    </div>

    <div id="v2ClosedNoPrintBar" class="ag-closed-bar d-none" role="status" aria-live="polite">
        <div style="min-width: 0; flex: 1 1 auto;">
            <div id="v2ClosedBarTitle" style="font-size: 14px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Đã đóng bàn</div>
            <div id="v2ClosedBarSub" style="font-size: 12px; color: #C5D1D4; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"></div>
        </div>
        <button type="button" class="ag-closed-bar-btn" id="v2ClosedBarPrintBtn" onclick="v2ReprintClosedBill()">In bill</button>
    </div>

    <!-- 16. Notifications List Sheet -->
    <div id="notificationsSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'notificationsSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Thông báo đang chờ</h3>
                <button type="button" class="v2-btn-outline" onclick="v2CloseSheet('notificationsSheet')">Đóng</button>
            </div>
            <div id="v2NotifList" style="display: flex; flex-direction: column; gap: 8px;"></div>
        </div>
    </div>

    <!-- 17. Print Fallback Sheet (when LAN relay > 12s) -->
    <div id="printFallbackSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'printFallbackSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <h3 style="margin: 0; font-size: 18px; font-weight: 700;" id="v2FallbackTitle">In dự phòng</h3>
            <div style="font-size: 13.5px; color: var(--muted); line-height: 1.45;">Máy in LAN chưa phản hồi sau 12 giây (máy in có thể đang mất kết nối). Lệnh vẫn giữ trong hàng đợi để tự in lại, hoặc chọn in dự phòng:</div>
            <a id="v2FallbackRawbt" href="#" class="v2-btn-primary tall" style="text-decoration: none;">In qua app RawBT (Sunmi / Android)</a>
            <button type="button" class="v2-btn-outline" id="v2FallbackBrowserBtn">In bằng trình duyệt (80mm)</button>
            <button type="button" class="v2-btn-outline" onclick="v2CloseSheet('printFallbackSheet')">Đóng</button>
        </div>
    </div>

    <!-- 18. Settings / Daily Report / Pin Switch Sheets -->
    <div id="infoSheet" class="v2-backdrop d-none" onclick="v2CloseSheetIfBg(event, 'infoSheet')">
        <div class="v2-sheet">
            <div class="v2-grabber"></div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 18px; font-weight: 700;" id="v2InfoSheetTitle">--</h3>
                <button type="button" class="v2-btn-outline" onclick="v2CloseSheet('infoSheet')">Đóng</button>
            </div>
            <div id="v2InfoSheetBody" style="display: flex; flex-direction: column; gap: 10px;"></div>
        </div>
    </div>

    <div id="v2Toast" class="v2-toast d-none"></div>

    <script>
        const BOOT = @json($bootstrapData);
        const API_BASE = '/bamboo/api/v1/mobile';
        const TOKEN_KEY = 'bamboo_pos_token';
        const THEME_KEY = 'bamboo_pos_v2_theme';
        const CACHE_KEY = 'bamboo_pos_v2_boot_cache';

        const state = {
            token: localStorage.getItem(TOKEN_KEY) || '',
            staff: BOOT.staff || null,
            tables: BOOT.tables || [],
            categories: BOOT.categories || [],
            menus: BOOT.menus || [],
            popularIds: BOOT.popular_menu_ids || [],
            printers: BOOT.printers || [],
            reservations: BOOT.reservations || [],
            quickModifiers: BOOT.quick_modifiers || { kitchen: [], bar: [] },
            vietqr: BOOT.vietqr || {},
            printerHealth: BOOT.printer_health || { relay_ok: false, label: 'Máy in mất kết nối' },
            kpi: {
                occupied_tables: 0,
                total_tables: (BOOT.tables || []).length || 30,
                open_floor_total: 0,
                tonight_reservations_count: BOOT.tonight_reservations_count || 0,
                pending_reservations_count: BOOT.reservations_pending_count || 0,
            },
            serviceCalls: [],
            qrOrderAlerts: [],
            kdsNotifications: [],
            dismissedQrOrderIds: new Set(),
            activeOrders: [],
            maxOrderId: 0,
            maxResId: BOOT.since_reservation_id || 0,
            knownCallIds: new Set(),
            zoneFilter: 'all',
            tab: 'tables',
            kdsFilter: 'all',
            resFilter: 'upcoming',
            activeTable: null,
            activeCatId: 'popular',
            cart: [],
            orderSubTab: 'menu',
            openSheetTbl: null,
            openGuestCount: null,
            matchedResId: null,
            matchedResLang: null,
            openOtherGuestCount: 7,
            pendingWeightDish: null,
            customStation: 'kitchen',
            voiceParsed: [],
            editItemTarget: null,
            editItemQty: 1,
            transferTargetId: null,
            mergeSourceIds: new Set(),
            splitQtyMap: {},
            equalSplitCount: 2,
            printLang: 'vi',
            printPayMethod: null,
            chkPayMethod: null,
            paperWidth: localStorage.getItem('bamboo_v2_paper') || '80mm',
            loginPin: '',
            loginUserId: 0,
            pollTimer: null,
            isFetching: false,
            lastQrAlertId: 0,
            audioCtx: null,
        };

        document.addEventListener('DOMContentLoaded', () => {
            if (localStorage.getItem(THEME_KEY) === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
                const lbl = document.getElementById('v2ThemeStateLbl');
                if (lbl) lbl.textContent = 'Tối';
            }

            if (BOOT.authenticated && state.staff) {
                v2EnterApp();
                return;
            }
            if (state.token) {
                try {
                    const cached = JSON.parse(localStorage.getItem(CACHE_KEY) || 'null');
                    if (cached && cached.staff) {
                        v2ApplyBootstrap(cached, false);
                        v2EnterApp();
                    }
                } catch (e) {}
                v2FetchBootstrap();
            }
        });

        window.v2SwitchPosUi = function (ver) {
            const target = ver === 'v2' ? 'v2' : 'v1';
            localStorage.setItem('bamboo_pos_ui', target);
            document.cookie = 'bamboo_pos_ui=' + target + ';path=/;max-age=31536000;SameSite=Lax';
            const url = new URL(location.href);
            url.searchParams.delete('ui');
            location.assign(url.pathname + url.search);
        };

        function v2Toast(msg) {
            const el = document.getElementById('v2Toast');
            el.textContent = msg;
            el.classList.remove('d-none');
            clearTimeout(el._t);
            el._t = setTimeout(() => el.classList.add('d-none'), 3000);
        }

        function v2Esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
        }

        function v2MoneyFull(v) {
            return Math.round(Number(v || 0)).toLocaleString('vi-VN') + ' đ';
        }

        function v2MoneyShort(v, oneDecWhenClean = false) {
            const n = Math.round(Number(v || 0));
            if (n <= 0) return '0 đ';
            if (n >= 1000000) {
                const tr = (n / 1000000);
                let s = tr.toFixed(2).replace('.', ',');
                if (oneDecWhenClean && s.endsWith('0')) s = s.slice(0, -1);
                if (oneDecWhenClean && s.endsWith(',0')) s = s.slice(0, -2);
                return s + ' tr';
            }
            if (n >= 1000) return Math.round(n / 1000) + ' k';
            return n + ' đ';
        }

        function v2FormatDur(mins) {
            const m = Math.max(1, Math.round(Number(mins || 0)));
            if (m < 60) return m + '′';
            return Math.floor(m / 60) + 'g' + String(m % 60).padStart(2, '0') + '′';
        }

        function v2ShiftNameByTime() {
            const h = new Date().getHours();
            if (h < 11) return 'Ca sáng';
            if (h < 16) return 'Ca trưa';
            return 'Ca tối';
        }

        function v2RoleShort(role) {
            if (role === 'manager') return 'QL';
            if (role === 'cashier') return 'TN';
            if (role === 'kitchen') return 'Bếp';
            return 'NV';
        }

        async function v2Api(path, method = 'GET', body = null) {
            const headers = { Accept: 'application/json', 'Content-Type': 'application/json' };
            if (state.token) {
                headers['X-Bamboo-Token'] = state.token;
            }
            const res = await fetch(API_BASE + path, {
                method,
                headers,
                body: body ? JSON.stringify(body) : null,
            });
            const data = await res.json().catch(() => ({ ok: false, message: 'Lỗi phản hồi máy chủ' }));
            if (res.status === 401 && path !== '/auth/login') {
                v2HandleUnauthorized();
            }
            return { status: res.status, data };
        }

        function v2HandleUnauthorized() {
            localStorage.removeItem(TOKEN_KEY);
            localStorage.removeItem(CACHE_KEY);
            state.token = '';
            state.staff = null;
            clearInterval(state.pollTimer);
            document.getElementById('appShell').classList.add('d-none');
            document.getElementById('loginGate').classList.remove('d-none');
        }

        /* PIN LOGIN */
        function v2SelectLoginRole(uid, lbl, btn) {
            state.loginUserId = uid;
            document.getElementById('v2LoginRoleLabel').textContent = lbl;
            document.querySelectorAll('#v2LoginStaffChips .pin-role-chip').forEach(c => c.classList.remove('active'));
            if (btn) btn.classList.add('active');
            v2ClearPin();
        }
        function v2TapPin(d) {
            if (state.loginPin.length >= 4) return;
            state.loginPin += d;
            v2RenderPinDots();
            if (state.loginPin.length === 4) v2SubmitPin();
        }
        function v2BackspacePin() {
            state.loginPin = state.loginPin.slice(0, -1);
            v2RenderPinDots();
        }
        function v2ClearPin() {
            state.loginPin = '';
            v2RenderPinDots();
            document.getElementById('v2LoginError').classList.add('d-none');
        }
        function v2RenderPinDots() {
            for (let i = 0; i < 4; i++) {
                document.getElementById('v2Dot' + i)?.classList.toggle('filled', i < state.loginPin.length);
            }
        }
        async function v2SubmitPin() {
            const payload = { mode: 'pin', pin_code: state.loginPin };
            if (state.loginUserId > 0) payload.user_id = state.loginUserId;
            const { data } = await v2Api('/auth/login', 'POST', payload);
            if (!data.ok) {
                const err = document.getElementById('v2LoginError');
                err.textContent = data.message || 'PIN không đúng';
                err.classList.remove('d-none');
                state.loginPin = '';
                v2RenderPinDots();
                return;
            }
            state.token = data.token;
            state.staff = data.staff;
            localStorage.setItem(TOKEN_KEY, state.token);
            v2ClearPin();
            await v2FetchBootstrap();
            v2EnterApp();
        }

        async function v2FetchBootstrap() {
            const { status, data } = await v2Api('/bootstrap');
            if (status === 200 && data.ok) {
                v2ApplyBootstrap(data, true);
                if (!document.getElementById('appShell').classList.contains('d-none')) {
                    v2RenderAll();
                } else {
                    v2EnterApp();
                }
            }
        }

        function v2ApplyBootstrap(data, saveCache = true) {
            if (data.staff) state.staff = data.staff;
            if (Array.isArray(data.tables)) state.tables = data.tables;
            if (Array.isArray(data.categories)) state.categories = data.categories;
            if (Array.isArray(data.menus)) state.menus = data.menus;
            if (Array.isArray(data.popular_menu_ids)) state.popularIds = data.popular_menu_ids;
            if (Array.isArray(data.printers)) state.printers = data.printers;
            if (Array.isArray(data.reservations)) state.reservations = data.reservations;
            if (data.quick_modifiers) state.quickModifiers = data.quick_modifiers;
            if (data.vietqr) state.vietqr = data.vietqr;
            if (data.printer_health) state.printerHealth = data.printer_health;
            if (typeof data.tonight_reservations_count === 'number') {
                state.kpi.tonight_reservations_count = data.tonight_reservations_count;
            }
            if (saveCache) {
                try { localStorage.setItem(CACHE_KEY, JSON.stringify(data)); } catch (e) {}
            }
        }

        function v2EnterApp() {
            document.getElementById('loginGate').classList.add('d-none');
            document.getElementById('appShell').classList.remove('d-none');
            v2RenderAll();
            v2SyncNow();
            clearInterval(state.pollTimer);
            state.pollTimer = setInterval(v2SyncNow, 2500);

            const qTbl = Number(new URLSearchParams(location.search).get('table_id') || 0);
            if (qTbl > 0) {
                const found = state.tables.find(t => Number(t.id) === qTbl);
                if (found) v2TapTable(found.id);
            }
        }

        async function v2SyncNow() {
            if (!state.token || state.isFetching) return;
            state.isFetching = true;
            try {
                const { status, data } = await v2Api(`/sync-delta?since_order_id=${state.maxOrderId}&since_reservation_id=${state.maxResId}&paper_width=${state.paperWidth}`);
                if (status === 200 && data.ok) {
                    if (Array.isArray(data.tables)) state.tables = data.tables;
                    if (Array.isArray(data.active_orders)) state.activeOrders = data.active_orders;
                    if (Array.isArray(data.pending_reservations)) state.reservations = data.pending_reservations;
                    if (Array.isArray(data.service_calls)) state.serviceCalls = data.service_calls;
                    if (Array.isArray(data.kds_ready_notifications)) state.kdsNotifications = data.kds_ready_notifications;
                    if (data.printer_health) state.printerHealth = data.printer_health;
                    if (Array.isArray(data.popular_menu_ids)) state.popularIds = data.popular_menu_ids;
                    if (Array.isArray(data.sold_out_ids)) {
                        const sSet = new Set(data.sold_out_ids);
                        state.menus.forEach(m => { m.is_sold_out = sSet.has(Number(m.menu_id)); });
                    }
                    if (data.kpi) state.kpi = data.kpi;
                    if (data.max_order_id) state.maxOrderId = Math.max(state.maxOrderId, Number(data.max_order_id));
                    if (data.max_reservation_id) state.maxResId = Math.max(state.maxResId, Number(data.max_reservation_id));

                    // Detect new QR orders or new service calls for audio chime + alert strip
                    const newQr = (data.new_orders || []).filter(o => (o.order_source || '') === 'qr' && !state.dismissedQrOrderIds.has(Number(o.order_id)));
                    if (newQr.length > 0) {
                        newQr.forEach(o => {
                            if (!state.qrOrderAlerts.some(x => Number(x.order_id) === Number(o.order_id))) {
                                state.qrOrderAlerts.unshift(o);
                            }
                        });
                        v2PlayChime(`Có đơn quét mã QR mới tại ${newQr[0].table_name || 'bàn'}`);
                    }
                    const freshCalls = state.serviceCalls.filter(c => !state.knownCallIds.has(Number(c.id)));
                    if (freshCalls.length > 0) {
                        freshCalls.forEach(c => state.knownCallIds.add(Number(c.id)));
                        v2PlayChime(`${freshCalls[0].table_name || 'Bàn'} đang gọi phục vụ`);
                    }

                    if (state.activeTable) {
                        const refreshed = state.tables.find(t => Number(t.id) === Number(state.activeTable.id));
                        if (refreshed) state.activeTable = refreshed;
                    }
                    v2RenderAll();
                }
            } finally {
                state.isFetching = false;
            }
        }

        function v2PlayChime(speechText = '') {
            try {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (AC) {
                    if (!state.audioCtx) state.audioCtx = new AC();
                    if (state.audioCtx.state === 'suspended') state.audioCtx.resume();
                    const osc = state.audioCtx.createOscillator();
                    const g = state.audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880, state.audioCtx.currentTime);
                    g.gain.setValueAtTime(0.08, state.audioCtx.currentTime);
                    osc.connect(g); g.connect(state.audioCtx.destination);
                    osc.start(); osc.stop(state.audioCtx.currentTime + 0.16);
                }
                if (speechText && 'speechSynthesis' in window) {
                    const u = new SpeechSynthesisUtterance(speechText);
                    u.lang = 'vi-VN';
                    window.speechSynthesis.speak(u);
                }
            } catch (e) {}
        }

        function v2TestSpeaker() {
            v2PlayChime('Loa thông báo Bamboo POS đã sẵn sàng');
            v2Toast('Đã phát âm thử loa thông báo');
        }

        /* RENDER EVERYTHING */
        function v2RenderAll() {
            v2RenderHeader();
            v2RenderAlerts();
            v2RenderKpiAndChips();
            v2RenderTableGrid();
            v2RenderKds();
            v2RenderReservations();
            v2RenderMoreTab();
            if (state.activeTable && !document.getElementById('v2OrderScreen').classList.contains('d-none')) {
                v2RenderOrderHeader();
                v2RenderCategoryChips();
                v2RenderMenuItems();
                v2RenderOrderedRounds();
                v2RenderCartBar();
            }
        }

        function v2RenderHeader() {
            const st = state.staff || {};
            const shortRole = v2RoleShort(st.pos_role);
            document.getElementById('v2HeaderTitle').textContent = `Bamboo · ${v2ShiftNameByTime()}`;
            const pOk = Boolean(state.printerHealth?.relay_ok);
            const pDot = pOk ? '<span class="dot-ok">●</span> Máy in OK' : '<span class="dot-bad">● Máy in mất kết nối</span>';
            document.getElementById('v2HeaderSub').innerHTML = `<span class="dot-ok">●</span> Online · ${pDot} · ${v2Esc(st.name || 'Nhân viên')} (${shortRole})`;

            const totalNotif = v2GetAllNotifications().length;
            const bellBadge = document.getElementById('v2BellCount');
            bellBadge.textContent = String(totalNotif);
            bellBadge.classList.toggle('d-none', totalNotif <= 0);
        }

        function v2GetAllNotifications() {
            const out = [];
            state.serviceCalls.forEach(c => {
                out.push({
                    kind: 'call',
                    id: c.id,
                    table_id: c.dining_table_id,
                    title: `${c.table_name || 'Bàn #' + c.dining_table_id} gọi`,
                    desc: c.message || c.call_type || 'yêu cầu phục vụ',
                    mins: 1,
                });
            });
            state.qrOrderAlerts.filter(o => !state.dismissedQrOrderIds.has(Number(o.order_id))).forEach(o => {
                out.push({
                    kind: 'qr_order',
                    id: o.order_id,
                    table_id: o.dining_table_id,
                    title: `${o.table_name || 'Bàn'} đặt QR mới`,
                    desc: `${o.total_items || 1} món · ${v2MoneyShort(o.order_total)}`,
                    mins: 0,
                });
            });
            const pendRes = state.reservations.filter(r => r.is_pending_unassigned);
            pendRes.forEach(r => {
                out.push({
                    kind: 'res',
                    id: r.id,
                    title: `Đặt bàn mới ${r.reservation_time || ''}`,
                    desc: `${r.customer_name || 'Khách'} · ${r.guest_count || 2} khách`,
                    mins: 0,
                });
            });
            state.kdsNotifications.forEach(k => {
                out.push({
                    kind: 'kds',
                    id: k.id,
                    title: `Bếp báo xong · ${k.table_name || ''}`,
                    desc: k.message || 'Món đã sẵn sàng',
                    mins: 0,
                });
            });
            return out;
        }

        function v2RenderAlerts() {
            const wrap = document.getElementById('v2AlertWrap');
            const items = v2GetAllNotifications();
            if (items.length === 0) {
                wrap.innerHTML = '';
                wrap.classList.add('d-none');
                return;
            }
            wrap.classList.remove('d-none');
            const visible = items.slice(0, 2);
            const extra = items.length - visible.length;
            wrap.innerHTML = visible.map((a, idx) => {
                const isQr = a.kind === 'qr_order';
                const extraBtn = (idx === 0 && extra > 0)
                    ? `<button type="button" class="v2-alert-more" onclick="v2OpenSheet('notificationsSheet')">+${extra}</button>`
                    : '';
                return `
                    <div class="v2-alert-row ${isQr ? 'qr-order' : ''}">
                        <div class="v2-alert-text">
                            <b style="color:${isQr ? '#095A61' : '#B42318'}">${v2Esc(a.title)}</b> · ${v2Esc(a.desc)}
                            ${a.mins > 0 ? `<span style="color:#5B6B70">· ${a.mins} phút</span>` : ''}
                        </div>
                        ${extraBtn}
                        <button type="button" class="v2-alert-ack" onclick="v2AckAlert('${a.kind}', ${Number(a.id)}, ${Number(a.table_id || 0)})">Đã nhận</button>
                    </div>
                `;
            }).join('');
        }

        async function v2AckAlert(kind, id, tableId) {
            if (kind === 'call') {
                await v2Api('/tables/action', 'POST', { action: 'acknowledge_call', call_id: id, table_id: tableId });
                state.serviceCalls = state.serviceCalls.filter(c => Number(c.id) !== Number(id));
            } else if (kind === 'qr_order') {
                state.dismissedQrOrderIds.add(Number(id));
                state.qrOrderAlerts = state.qrOrderAlerts.filter(o => Number(o.order_id) !== Number(id));
            } else if (kind === 'kds') {
                await v2Api('/tables/action', 'POST', { action: 'kds_ack_notification', notification_id: id });
                state.kdsNotifications = state.kdsNotifications.filter(k => Number(k.id) !== Number(id));
            } else if (kind === 'res') {
                v2CloseSheet('notificationsSheet');
                v2SwitchTab('reservations');
                return;
            }
            v2RenderAll();
            v2SyncNow();
        }

        function v2CanViewRevenue() {
            return Number(state.staff?.super_user || 0) === 1;
        }
        function v2RenderKpiAndChips() {
            const occTables = state.tables.filter(t => t.session !== null);
            const floorSum = occTables.reduce((s, t) => s + Number(t.session?.total_amount || 0), 0);
            document.getElementById('v2KpiOcc').textContent = `${occTables.length}/${state.tables.length || 30}`;
            document.getElementById('v2KpiFloor').textContent = v2MoneyShort(floorSum, true);
            document.getElementById('v2KpiFloorCard').classList.toggle('d-none', !v2CanViewRevenue());
            document.getElementById('v2KpiRes').textContent = String(state.kpi.tonight_reservations_count ?? 0);

            const resBadge = document.getElementById('v2NavResBadge');
            const pendCnt = Number(state.kpi.pending_reservations_count || 0);
            resBadge.textContent = String(pendCnt);
            resBadge.classList.toggle('d-none', pendCnt <= 0);

            const zones = [];
            const seenZ = new Set();
            state.tables.forEach(t => {
                const zc = String(t.zone_code || 'main');
                if (!seenZ.has(zc)) {
                    seenZ.add(zc);
                    const zName = t.zone_name || (zc === 'beach' ? 'Bãi cát' : 'Nhà tre');
                    zones.push({ code: zc, name: zName, count: state.tables.filter(x => String(x.zone_code || 'main') === zc).length });
                }
            });

            const chipHtml = [
                `<button type="button" class="v2-chip ${state.zoneFilter === 'all' ? 'active' : ''}" onclick="v2SetZone('all')">Tất cả ${state.tables.length}</button>`,
                ...zones.map(z => `<button type="button" class="v2-chip ${state.zoneFilter === z.code ? 'active' : ''}" onclick="v2SetZone('${v2Esc(z.code)}')">${v2Esc(z.name)} ${z.count}</button>`),
                `<button type="button" class="v2-chip teal-outline ${state.zoneFilter === 'occupied' ? 'active' : ''}" onclick="v2SetZone('occupied')">Có khách ${occTables.length}</button>`
            ].join('');
            document.getElementById('v2ZoneChips').innerHTML = chipHtml;
        }

        function v2SetZone(z) {
            state.zoneFilter = z;
            v2RenderKpiAndChips();
            v2RenderTableGrid();
        }

        function v2RenderTableGrid() {
            const callByTable = new Set(state.serviceCalls.map(c => Number(c.dining_table_id)));
            let list = state.tables;
            if (state.zoneFilter === 'occupied') {
                list = list.filter(t => t.session !== null);
            } else if (state.zoneFilter !== 'all') {
                list = list.filter(t => String(t.zone_code || 'main') === state.zoneFilter);
            }

            const shortName = (n) => String(n || '').replace(/^Bàn\s+/i, '').trim();

            document.getElementById('v2TableGrid').innerHTML = list.map(t => {
                const sess = t.session;
                const isCalling = callByTable.has(Number(t.id));
                const callDot = isCalling ? `<span class="v2-tbl-call">!</span>` : '';
                let cls = 'v2-tbl';
                let sub = '';

                if (sess) {
                    const billed = Boolean(sess.bill_printed || sess.status === 'billing');
                    cls += billed ? ' is-billed' : ' is-open';
                    if (!billed && sess.is_overdue_150) cls += ' is-overdue';
                    const amt = v2MoneyShort(sess.total_amount);
                    sub = billed
                        ? `Đã in tạm tính<br><b>${amt}</b>`
                        : `${sess.guest_count || 2} khách · ${v2FormatDur(sess.minutes_seated || t.minutes_seated || 1)}<br><b>${amt}</b>`;
                } else if (t.matched_reservation) {
                    cls += ' is-reserved';
                    const mr = t.matched_reservation;
                    sub = `Đặt ${v2Esc(mr.time_hm)}<br>${v2Esc(mr.short_name)} · ${mr.guest_count}`;
                } else if (t.status === 'cleaning') {
                    cls += ' is-cleaning';
                    sub = `Đang dọn`;
                }

                return `<button type="button" class="${cls}" data-table-id="${t.id}" onclick="v2TapTable(${t.id})">
                    <b class="v2-tbl-name">${v2Esc(shortName(t.name))}</b>
                    ${sub ? `<span class="v2-tbl-sub">${sub}</span>` : ''}
                    ${callDot}
                </button>`;
            }).join('');
        }

        function v2TapTable(tableId) {
            const tbl = state.tables.find(t => Number(t.id) === Number(tableId));
            if (!tbl) return;
            if (tbl.session) {
                v2OpenOrderScreen(tbl);
            } else {
                v2OpenTableSheet(tbl);
            }
        }

        /* MỞ BÀN (MOCKUP 2) */
        function v2OpenTableSheet(tbl) {
            state.openSheetTbl = tbl;
            state.openGuestCount = null;
            state.matchedResId = null;
            state.matchedResLang = null;

            const tLabel = String(tbl.name || '').replace(/^Bàn\s+/i, '');
            document.getElementById('v2OpenTblHeading').textContent = `Mở bàn ${tLabel}`;
            document.getElementById('v2OpenTblZone').textContent = tbl.zone_name || '';
            document.getElementById('v2OpenTblNote').value = '';
            document.getElementById('v2OpenAndOrderBtn').textContent = `Mở bàn ${tLabel} & gọi món`;
            document.getElementById('v2CleaningBanner').classList.toggle('d-none', tbl.status !== 'cleaning');
            document.getElementById('v2OpenOtherGuestRow').classList.add('d-none');

            const mr = tbl.matched_reservation;
            const matchCard = document.getElementById('v2OpenResMatchCard');
            if (mr) {
                let txt = `<b>Bàn này có đặt trước ${v2Esc(mr.time_hm)}</b><br>${v2Esc(mr.customer_name)} · ${mr.guest_count} khách`;
                if (mr.adults > 0 || mr.kids > 0) txt += ` (${mr.adults} NL · ${mr.kids} TE)`;
                txt += ` · ${String(mr.locale || 'vi').toUpperCase()}`;
                if (Number(mr.preorder_total || 0) > 0) txt += ` · đặt món ${v2MoneyFull(mr.preorder_total)}`;
                document.getElementById('v2OpenResMatchText').innerHTML = txt;
                matchCard.classList.remove('d-none');
            } else {
                matchCard.classList.add('d-none');
            }

            document.querySelectorAll('#v2OpenGuestGrid .v2-guest-btn').forEach(b => b.classList.remove('active'));
            v2OpenSheet('openTableSheet');
        }

        function v2ConfirmMatchedRes() {
            const mr = state.openSheetTbl?.matched_reservation;
            if (!mr) return;
            state.matchedResId = mr.id;
            state.matchedResLang = mr.locale || 'vi';
            v2PickOpenGuests(Number(mr.guest_count || 2));
            v2Toast(`Đã khớp khách đặt ${mr.customer_name}`);
        }

        function v2DismissMatchedRes() {
            state.matchedResId = null;
            state.matchedResLang = null;
            document.getElementById('v2OpenResMatchCard').classList.add('d-none');
        }

        function v2PickOpenGuests(n) {
            state.openGuestCount = n;
            document.getElementById('v2OpenOtherGuestRow').classList.add('d-none');
            document.querySelectorAll('#v2OpenGuestGrid .v2-guest-btn').forEach(b => {
                b.classList.toggle('active', Number(b.dataset.g) === Number(n));
            });
        }

        function v2ToggleOtherGuestStepper() {
            document.getElementById('v2OpenOtherGuestRow').classList.remove('d-none');
            state.openGuestCount = state.openOtherGuestCount;
            document.querySelectorAll('#v2OpenGuestGrid .v2-guest-btn').forEach(b => {
                b.classList.toggle('active', b.dataset.g === 'other');
            });
        }

        function v2StepOtherGuests(delta) {
            state.openOtherGuestCount = Math.max(1, Math.min(50, state.openOtherGuestCount + delta));
            document.getElementById('v2OpenOtherGuestVal').textContent = String(state.openOtherGuestCount);
            state.openGuestCount = state.openOtherGuestCount;
        }

        async function v2MarkTableCleaned() {
            if (!state.openSheetTbl) return;
            const { data } = await v2Api('/tables/action', 'POST', { action: 'mark_table_cleaned', table_id: state.openSheetTbl.id });
            if (data.ok) {
                document.getElementById('v2CleaningBanner').classList.add('d-none');
                v2Toast('Đã đánh dấu dọn xong');
                await v2SyncNow();
            }
        }

        async function v2ConfirmOpenTable(enterOrderAfter) {
            const tbl = state.openSheetTbl;
            if (!tbl) return;
            const payload = {
                action: 'open_table',
                table_id: tbl.id,
                guest_count: state.openGuestCount || 2,
                note: document.getElementById('v2OpenTblNote').value.trim(),
            };
            if (state.matchedResId) payload.reservation_id = state.matchedResId;

            const { data } = await v2Api('/tables/action', 'POST', payload);
            if (!data.ok) {
                v2Toast(data.message || 'Không mở được bàn');
                return;
            }
            v2CloseSheet('openTableSheet');
            await v2SyncNow();
            if (enterOrderAfter) {
                const refreshed = state.tables.find(t => Number(t.id) === Number(tbl.id));
                if (refreshed) v2OpenOrderScreen(refreshed);
            } else {
                v2Toast(`Đã mở ${tbl.name}`);
            }
        }

        /* ORDER SCREEN (MOCKUP 3 & 4) */
        function v2OpenOrderScreen(tbl) {
            state.activeTable = tbl;
            state.cart = [];
            state.activeCatId = 'popular';
            document.getElementById('v2MenuSearchInput').value = '';
            document.getElementById('v2OrderScreen').classList.remove('d-none');
            v2SwitchOrderTab('menu');
            v2RenderOrderHeader();
            v2RenderCategoryChips();
            v2RenderMenuItems();
            v2RenderOrderedRounds();
            v2RenderCartBar();
        }

        function v2CloseOrderScreen() {
            document.getElementById('v2OrderScreen').classList.add('d-none');
            state.activeTable = null;
            state.cart = [];
            v2RenderAll();
        }

        function v2SwitchOrderTab(sub) {
            state.orderSubTab = sub;
            const isMenu = sub === 'menu';
            document.getElementById('v2TabMenu').classList.toggle('active', isMenu);
            document.getElementById('v2TabOrdered').classList.toggle('active', !isMenu);
            document.getElementById('v2OrderSubMenu').classList.toggle('d-none', !isMenu);
            document.getElementById('v2OrderSubOrdered').classList.toggle('d-none', isMenu);
            document.getElementById('v2OrderSearchRow').classList.toggle('d-none', !isMenu);
            if (!isMenu) v2RenderOrderedRounds();
        }

        function v2RenderOrderHeader() {
            const tbl = state.activeTable;
            if (!tbl) return;
            const sess = tbl.session || {};
            const sentQty = (sess.items || []).reduce((s, i) => s + Number(i.qty || 0), 0);
            document.getElementById('v2OrdTitle').textContent = `${tbl.name} · ${tbl.zone_name || ''}`;
            document.getElementById('v2OrdSub').textContent = `${sess.guest_count || 2} khách ✎ · ${sess.opened_at_time || '--:--'} · ${v2MoneyFull(sess.total_amount || 0)}`;
            document.getElementById('v2TabOrdered').textContent = `Đã gọi · ${sentQty} món`;
            const tShort = String(tbl.name || '').replace(/^Bàn\s+/i, '');
            document.getElementById('v2CartSendBtn').textContent = `Gửi · ${tShort}`;
        }

        function v2RenderCategoryChips() {
            const counts = {};
            state.menus.forEach(m => { counts[m.category_id] = (counts[m.category_id] || 0) + 1; });
            const canCreate = state.staff?.permissions?.can_create_order !== false;
            const chips = [
                canCreate ? `<button type="button" class="v2-chip" style="border-color: var(--teal); color: var(--teal); font-weight: 700;" onclick="v2OpenQuickServices(state.activeTable?.id || null)">Dịch vụ nhanh</button>` : '',
                `<button type="button" class="v2-chip ${state.activeCatId === 'popular' ? 'active' : ''}" onclick="v2PickCategory('popular')">Hay gọi</button>`,
                ...state.categories.filter(c => counts[c.category_id] > 0).map(c =>
                    `<button type="button" class="v2-chip ${Number(state.activeCatId) === Number(c.category_id) ? 'active' : ''}" onclick="v2PickCategory(${c.category_id})">${v2Esc(c.name_vi || c.name)} ${counts[c.category_id]}</button>`
                ),
            ].filter(Boolean);
            document.getElementById('v2CatChips').innerHTML = chips.join('');
        }

        function v2PickCategory(id) {
            state.activeCatId = id;
            v2RenderCategoryChips();
            v2RenderMenuItems();
        }

        function v2CartQtyForMenu(menuId) {
            return state.cart.filter(c => Number(c.menu_id) === Number(menuId)).reduce((s, c) => s + c.qty, 0);
        }

        function v2RenderMenuItems() {
            const rawQ = document.getElementById('v2MenuSearchInput').value.trim().toLowerCase();
            const q = rawQ.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
            let list = state.menus;
            if (rawQ !== '') {
                list = list.filter(m => (m.search_text || '').includes(q) || (m.name_vi || '').toLowerCase().includes(rawQ) || (m.name_en || '').toLowerCase().includes(rawQ));
            } else if (state.activeCatId === 'popular') {
                const popSet = new Set(state.popularIds.map(Number));
                const byId = new Map(state.menus.map(m => [Number(m.menu_id), m]));
                const ordered = state.popularIds.map(id => byId.get(Number(id))).filter(Boolean);
                list = ordered.length > 0 ? ordered : state.menus.slice(0, 12);
            } else {
                list = list.filter(m => Number(m.category_id) === Number(state.activeCatId));
            }

            document.getElementById('v2MenuList').innerHTML = list.map(m => {
                const soldOut = Boolean(m.is_sold_out);
                const qty = v2CartQtyForMenu(m.menu_id);
                const isMarket = Boolean(m.is_market_price || Number(m.price || 0) <= 0);
                const stTag = m.printer_station === 'bar' ? ' · Bar' : (m.printer_station === 'none' ? ' · Dịch vụ' : '');
                let subLine = '';
                if (soldOut) {
                    subLine = 'Hết món hôm nay';
                } else if (isMarket) {
                    const cleanEn = String(m.name_en || 'Market price').replace(/\s*\((?:depend\s+on\s+price|thời\s*giá)\)/ig, '').trim();
                    subLine = `${v2Esc(cleanEn)} · thời giá`;
                } else {
                    subLine = `${Math.round(Number(m.price)).toLocaleString('vi-VN')}${stTag}`;
                }

                let ctrlHtml = '';
                if (!soldOut) {
                    if (qty > 0 && !isMarket) {
                        ctrlHtml = `<div class="v2-stepper">
                            <button type="button" class="v2-step-btn" onclick="v2AdjustMenuCart(${m.menu_id}, -1)">−</button>
                            <b class="v2-step-qty">${qty}</b>
                            <button type="button" class="v2-step-btn plus" onclick="v2AdjustMenuCart(${m.menu_id}, 1)">+</button>
                        </div>`;
                    } else if (isMarket) {
                        ctrlHtml = `<span style="font-size:13.5px; font-weight:600; color:#8A4B00; margin-right:2px;">nhập giá</span>
                            <button type="button" class="v2-add-btn" onclick="v2OpenWeightSheet(${m.menu_id})">+</button>`;
                    } else {
                        ctrlHtml = `<button type="button" class="v2-add-btn" onclick="v2AdjustMenuCart(${m.menu_id}, 1)">+</button>`;
                    }
                }

                return `<div class="v2-dish ${qty > 0 ? 'in-cart' : ''} ${soldOut ? 'is-sold-out' : ''}">
                    <div class="v2-dish-info">
                        <b class="v2-dish-name">${v2Esc(m.name_vi)}</b>
                        <span class="v2-dish-sub">${subLine}</span>
                    </div>
                    ${ctrlHtml}
                </div>`;
            }).join('') || '<div class="v2-card" style="text-align:center; color:var(--muted);">Không có món phù hợp</div>';
        }

        function v2AdjustMenuCart(menuId, delta) {
            const m = state.menus.find(x => Number(x.menu_id) === Number(menuId));
            if (!m || m.is_sold_out) return;
            const idx = state.cart.findIndex(c => Number(c.menu_id) === Number(menuId) && !c.is_market);
            if (idx === -1 && delta > 0) {
                state.cart.push({
                    menu_id: Number(m.menu_id),
                    name: m.name_vi,
                    price: Number(m.price),
                    qty: 1,
                    station: m.printer_station || 'kitchen',
                    note: '',
                    is_market: false,
                });
            } else if (idx !== -1) {
                state.cart[idx].qty += delta;
                if (state.cart[idx].qty <= 0) state.cart.splice(idx, 1);
            }
            v2RenderMenuItems();
            v2RenderCartBar();
        }

        function v2OpenWeightSheet(menuId) {
            const m = state.menus.find(x => Number(x.menu_id) === Number(menuId));
            if (!m) return;
            state.pendingWeightDish = m;
            document.getElementById('v2WeightDishName').textContent = m.name_vi;
            document.getElementById('v2WeightNoteInput').value = '';
            document.getElementById('v2WeightPriceInput').value = '';
            v2OpenSheet('weightPriceSheet');
        }

        function v2ConfirmWeightItem() {
            const m = state.pendingWeightDish;
            const price = Number(document.getElementById('v2WeightPriceInput').value || 0);
            const note = document.getElementById('v2WeightNoteInput').value.trim();
            if (!m || price <= 0) {
                v2Toast('Vui lòng nhập giá hợp lệ');
                return;
            }
            state.cart.push({
                menu_id: Number(m.menu_id),
                name: note ? `${m.name_vi} (${note})` : m.name_vi,
                price,
                custom_price: price,
                qty: 1,
                station: m.printer_station || 'kitchen',
                note,
                is_market: true,
            });
            v2CloseSheet('weightPriceSheet');
            v2RenderMenuItems();
            v2RenderCartBar();
        }

        function v2RenderCartBar() {
            const bar = document.getElementById('v2StickyCartBar');
            if (state.cart.length === 0) {
                bar.classList.add('d-none');
                return;
            }
            bar.classList.remove('d-none');
            let totalQty = 0, totalAmt = 0, kQty = 0, bQty = 0, sQty = 0;
            state.cart.forEach(c => {
                totalQty += c.qty;
                totalAmt += c.price * c.qty;
                if (c.station === 'bar') bQty += c.qty;
                else if (c.station === 'none') sQty += c.qty;
                else kQty += c.qty;
            });
            const parts = [];
            if (kQty > 0) parts.push(`Bếp ${kQty}`);
            if (bQty > 0) parts.push(`Bar ${bQty}`);
            if (sQty > 0) parts.push(`Dịch vụ ${sQty}`);
            document.getElementById('v2CartSummaryTitle').textContent = `${totalQty} món mới · ${v2MoneyFull(totalAmt)}`;
            document.getElementById('v2CartSummarySub').textContent = `${parts.join(' · ')} · chạm để xem / ghi chú`;
        }

        function v2OpenCartSheet() {
            const tLabel = state.activeTable?.name || '';
            document.getElementById('v2CartSheetTitle').textContent = `Giỏ món mới · ${tLabel}`;
            v2RenderCartSheetItems();
            v2OpenSheet('cartSheet');
        }

        function v2RenderCartSheetItems() {
            const box = document.getElementById('v2CartItemsContainer');
            if (state.cart.length === 0) {
                v2CloseSheet('cartSheet');
                return;
            }
            const totalAmt = state.cart.reduce((s, c) => s + c.price * c.qty, 0);
            document.getElementById('v2CartSheetSendBtn').textContent = `Gửi · ${String(state.activeTable?.name || '').replace(/^Bàn\s+/i, '')} (${v2MoneyFull(totalAmt)})`;

            box.innerHTML = state.cart.map((c, idx) => {
                const mods = (c.station === 'bar' ? state.quickModifiers.bar : state.quickModifiers.kitchen) || [];
                const modHtml = mods.slice(0, 4).map(m =>
                    `<button type="button" class="v2-chip" style="min-height:38px; font-size:12px;" onclick="v2AppendCartNote(${idx}, '${v2Esc(m)}')">${v2Esc(m)}</button>`
                ).join('');
                return `<div class="v2-card" style="display:flex; flex-direction:column; gap:8px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <div style="min-width:0; flex:1 1 auto;">
                            <b style="font-size:14.5px;">${v2Esc(c.name)}</b>
                            <div style="font-size:12px; color:var(--muted);">${v2MoneyFull(c.price * c.qty)}</div>
                        </div>
                        <div class="v2-stepper">
                            <button type="button" class="v2-step-btn" onclick="v2StepCartIdx(${idx}, -1)">−</button>
                            <b class="v2-step-qty">${c.qty}</b>
                            <button type="button" class="v2-step-btn plus" onclick="v2StepCartIdx(${idx}, 1)">+</button>
                        </div>
                    </div>
                    <input type="text" class="v2-input" value="${v2Esc(c.note)}" placeholder="Ghi chú món (ít cay, không hành...)" oninput="v2SetCartNote(${idx}, this.value)">
                    ${modHtml ? `<div class="v2-chips-row" style="padding:0;">${modHtml}</div>` : ''}
                </div>`;
            }).join('');
        }

        function v2StepCartIdx(idx, d) {
            if (!state.cart[idx]) return;
            state.cart[idx].qty += d;
            if (state.cart[idx].qty <= 0) state.cart.splice(idx, 1);
            v2RenderMenuItems();
            v2RenderCartBar();
            v2RenderCartSheetItems();
        }
        function v2SetCartNote(idx, val) {
            if (state.cart[idx]) state.cart[idx].note = val;
        }
        function v2AppendCartNote(idx, tag) {
            if (!state.cart[idx]) return;
            const cur = state.cart[idx].note ? state.cart[idx].note + ', ' : '';
            if (!cur.includes(tag)) state.cart[idx].note = cur + tag;
            v2RenderCartSheetItems();
        }
        function v2ClearCart() {
            state.cart = [];
            v2CloseSheet('cartSheet');
            v2RenderMenuItems();
            v2RenderCartBar();
        }

        async function v2SubmitCartOrder(printTicket = true) {
            if (!state.activeTable || state.cart.length === 0 || state.cartSubmitting) return;
            const count = state.cart.reduce((s, c) => s + c.qty, 0);
            const tName = state.activeTable.name;
            const uuid = 'v2-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
            const payload = {
                table_id: state.activeTable.id,
                guest_count: state.activeTable.session?.guest_count || 2,
                client_order_uuid: uuid,
                note: document.getElementById('v2CartRoundNote')?.value.trim() || '',
                paper_width: state.paperWidth,
                print_ticket: !!printTicket,
                items: state.cart.map(c => ({
                    menu_id: c.menu_id,
                    qty: c.qty,
                    note: c.note || '',
                    custom_price: c.is_market ? c.price : undefined,
                })),
            };
            state.cartSubmitting = true;
            const b1 = document.getElementById('v2CartSheetSendBtn');
            const b2 = document.getElementById('v2CartSheetNoPrintBtn');
            const b3 = document.getElementById('v2CartSendBtn');
            if (b1) b1.disabled = true;
            if (b2) b2.disabled = true;
            if (b3) b3.disabled = true;
            try {
                const { data } = await v2Api('/orders/place', 'POST', payload);
                if (!data.ok) {
                    v2Toast(data.message || 'Lỗi gửi món');
                    return;
                }
                state.cart = [];
                if (document.getElementById('v2CartRoundNote')) document.getElementById('v2CartRoundNote').value = '';
                v2CloseSheet('cartSheet');
                v2Toast(printTicket ? `Đã gửi ${tName} · ${count} món` : (data.message || `Đã ghi món vào ${tName}, không in phiếu`));
                await v2SyncNow();
                v2SwitchOrderTab('ordered');
                if (printTicket && Array.isArray(data.jobs) && data.jobs.length > 0) {
                    v2MonitorPrintJobs(data.jobs.map(j => Number(j.id)), data.jobs[0], `Phiếu chế biến (${tName})`);
                }
            } finally {
                state.cartSubmitting = false;
                if (b1) b1.disabled = false;
                if (b2) b2.disabled = false;
                if (b3) b3.disabled = false;
            }
        }

        function v2MonitorPrintJobs(jobIds, primaryJob, title) {
            if (!jobIds.length || !primaryJob) return;
            setTimeout(async () => {
                const { data } = await v2Api(`/print-jobs/status?ids=${jobIds.join(',')}`);
                if (data && data.ok && !data.all_printed) {
                    document.getElementById('v2FallbackTitle').textContent = title;
                    document.getElementById('v2FallbackRawbt').href = primaryJob.rawbt_url || '#';
                    document.getElementById('v2FallbackBrowserBtn').onclick = () => {
                        if (primaryJob.print_url) window.open(primaryJob.print_url, '_blank');
                    };
                    v2OpenSheet('printFallbackSheet');
                }
            }, 12000);
        }

        /* ĐÃ GỌI & IN LẠI (MOCKUP 4) */
        function v2RenderOrderedRounds() {
            const box = document.getElementById('v2OrderedContainer');
            const sess = state.activeTable?.session;
            if (!sess) { box.innerHTML = ''; return; }
            const rounds = sess.orders_rounds || [];
            if (rounds.length === 0) {
                box.innerHTML = '<div class="v2-card" style="text-align:center; color:var(--muted);">Bàn chưa gọi món nào</div>';
                return;
            }

            let html = rounds.map(r => {
                const kSt = r.print_status?.kitchen;
                const bSt = r.print_status?.bar;
                const kDelayed = kSt && kSt.is_delayed;
                const bDelayed = bSt && bSt.is_delayed;
                const isDelayed = Boolean(kDelayed || bDelayed);

                const statusParts = [];
                if (r.no_print_ticket) {
                    statusParts.push('<span style="color:var(--muted); font-weight:600;">Không in phiếu</span>');
                }
                if (kSt) {
                    statusParts.push(kSt.status === 'printed'
                        ? `<span style="color:var(--green-ink); font-weight:600;">✓ Bếp đã in ${v2Esc(kSt.time_hm)}</span>`
                        : `<span style="color:var(--amber-warn); font-weight:600;">⚠ Bếp chưa in (${kSt.pending_minutes} phút)</span>`);
                }
                if (bSt) {
                    statusParts.push(bSt.status === 'printed'
                        ? `<span style="color:var(--green-ink); font-weight:600;">✓ Bar đã in ${v2Esc(bSt.time_hm)}</span>`
                        : `<span style="color:var(--amber-warn); font-weight:600;">⚠ Bar chưa in (${bSt.pending_minutes} phút)</span>`);
                }

                const itemsHtml = r.items.map(it => {
                    const labelStyle = it.is_service ? 'color:var(--muted);' : '';
                    const suffix = it.is_service ? ' · dịch vụ' : '';
                    const noteStr = it.note ? ` <small style="color:var(--muted);">(${v2Esc(it.note)})</small>` : '';
                    const payloadStr = v2Esc(JSON.stringify(it));
                    return `<button type="button" class="v2-round-item" data-item="${payloadStr}"
                        onpointerdown="v2StartItemHold(this)" onpointerup="v2CancelItemHold()" onpointercancel="v2CancelItemHold()"
                        onclick="v2OpenItemCancelFromEl(this)">
                        <span style="min-width:0; flex:1 1 auto; ${labelStyle}">${v2Esc(it.name)} ×${it.qty}${suffix}${noteStr}</span>
                        <span style="flex:none; font-weight:500; ${labelStyle}">${Math.round(Number(it.subtotal)).toLocaleString('vi-VN')}</span>
                    </button>`;
                }).join('');

                let reprintBtns = '';
                if (r.no_print_ticket) {
                    reprintBtns = `<button type="button" class="v2-btn-outline" onclick="v2ReprintOrderStation(${r.order_id}, 'all_stations')">In phiếu bếp / bar</button>`;
                } else if (kDelayed) {
                    reprintBtns = `<button type="button" class="v2-btn-primary" onclick="v2ReprintOrderStation(${r.order_id}, 'kitchen')">In lại phiếu bếp ngay</button>`;
                } else if (bDelayed) {
                    reprintBtns = `<button type="button" class="v2-btn-primary" onclick="v2ReprintOrderStation(${r.order_id}, 'bar')">In lại phiếu bar ngay</button>`;
                } else if (r.has_kitchen || r.has_bar) {
                    reprintBtns = `<div class="v2-btn-row-2">
                        ${r.has_kitchen ? `<button type="button" class="v2-btn-outline" onclick="v2ReprintOrderStation(${r.order_id}, 'kitchen')">In lại phiếu bếp</button>` : '<div></div>'}
                        ${r.has_bar ? `<button type="button" class="v2-btn-outline" onclick="v2ReprintOrderStation(${r.order_id}, 'bar')">In lại phiếu bar</button>` : '<div></div>'}
                    </div>`;
                }

                return `<div class="v2-round-card ${isDelayed ? 'is-delayed' : ''}">
                    <div class="v2-round-hdr">
                        <b style="font-size:14px;">Đợt ${r.round_number} · ${v2Esc(r.time_hm)}</b>
                        <div style="font-size:12px;">${statusParts.join(' · ')}</div>
                    </div>
                    ${itemsHtml}
                    ${reprintBtns}
                </div>`;
            }).join('');

            const sentQty = (sess.items || []).reduce((s, i) => s + Number(i.qty || 0), 0);
            const discAmt = Number(sess.discount_amount || 0);
            html += `<div style="font-size:12px; color:var(--muted); line-height:1.5; padding:0 4px 10px;">
                Chạm hoặc giữ một món để <b>huỷ món</b> (chọn lý do nhanh, có thể bỏ qua) hoặc <b>đổi số lượng</b>. Phiếu huỷ tự in xuống bếp/bar, trừ món dịch vụ.
            </div>
            <div class="v2-card" style="display:flex; flex-direction:column; gap:6px; font-size:14px;">
                <div style="display:flex; justify-content:space-between;"><span style="color:var(--muted);">Tạm tính ${sentQty} món</span><b>${v2MoneyFull(sess.subtotal)}</b></div>
                <div style="display:flex; justify-content:space-between;"><span style="color:var(--muted);">Giảm giá</span><span>${discAmt > 0 ? '-' + v2MoneyFull(discAmt) : '—'}</span></div>
                ${discAmt > 0 ? `<div style="display:flex; justify-content:space-between; border-top:1px solid var(--divider); padding-top:6px;"><b>Tổng thanh toán</b><b style="color:var(--teal);">${v2MoneyFull(sess.total_amount)}</b></div>` : ''}
            </div>`;
            box.innerHTML = html;
        }

        async function v2ReprintOrderStation(orderId, station) {
            const { data } = await v2Api('/print-jobs/reprint', 'POST', {
                type: station,
                order_id: orderId,
                paper_width: state.paperWidth,
            });
            if (data.ok) {
                v2Toast(station === 'all_stations'
                    ? 'Đã gửi lệnh in phiếu bếp / bar'
                    : `Đã gửi lệnh in lại phiếu ${station === 'bar' ? 'bar' : 'bếp'}`);
                await v2SyncNow();
            } else {
                v2Toast(data.message || 'Lỗi in lại');
            }
        }

        let holdTimer = null;
        function v2StartItemHold(el) {
            clearTimeout(holdTimer);
            holdTimer = setTimeout(() => v2OpenItemCancelFromEl(el), 420);
        }
        function v2CancelItemHold() { clearTimeout(holdTimer); }
        function v2OpenItemCancelFromEl(el) {
            try {
                const it = JSON.parse(el.getAttribute('data-item'));
                state.editItemTarget = it;
                state.editItemQty = Number(it.qty || 1);
                document.getElementById('v2CancelItemTitle').textContent = it.name;
                document.getElementById('v2CancelItemMeta').textContent = `${it.qty} phần · ${v2MoneyFull(it.price)}/phần`;
                document.getElementById('v2EditItemQtyVal').textContent = String(state.editItemQty);
                document.getElementById('v2CancelReasonInput').value = '';
                document.querySelectorAll('#v2CancelReasonChips .v2-chip').forEach(c => c.classList.remove('active'));
                v2OpenSheet('cancelItemSheet');
            } catch (e) {}
        }
        function v2StepEditItemQty(d) {
            state.editItemQty = Math.max(1, state.editItemQty + d);
            document.getElementById('v2EditItemQtyVal').textContent = String(state.editItemQty);
        }
        async function v2SaveItemQtyChange() {
            if (!state.editItemTarget) return;
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'update_item_qty',
                order_menu_id: state.editItemTarget.order_menu_id,
                qty: state.editItemQty,
            });
            if (data.ok) {
                v2CloseSheet('cancelItemSheet');
                v2Toast('Đã cập nhật số lượng món');
                await v2SyncNow();
            } else {
                v2Toast(data.message || 'Không cập nhật được');
            }
        }
        function v2PickCancelReason(txt, btn) {
            document.getElementById('v2CancelReasonInput').value = txt;
            document.querySelectorAll('#v2CancelReasonChips .v2-chip').forEach(c => c.classList.remove('active'));
            if (btn) btn.classList.add('active');
        }
        async function v2ConfirmCancelItem() {
            if (!state.editItemTarget || !state.activeTable) return;
            const reason = document.getElementById('v2CancelReasonInput').value.trim();
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'cancel_item',
                table_id: state.activeTable.id,
                order_menu_id: state.editItemTarget.order_menu_id,
                cancel_qty: state.editItemTarget.qty,
                cancel_reason: reason || 'Nhân viên huỷ',
                cancelled_by: state.staff?.name || 'Nhân viên POS',
            });
            if (data.ok) {
                v2CloseSheet('cancelItemSheet');
                v2Toast('Đã huỷ món');
                await v2SyncNow();
            } else {
                v2Toast(data.message || 'Lỗi huỷ món');
            }
        }

        /* MENU ... ACTIONS (§D) */
        function v2OpenTransferSheet() {
            v2CloseSheet('moreActionsSheet');
            const srcId = Number(state.activeTable?.id || 0);
            state.transferTargetId = null;
            document.getElementById('v2TransferTitle').textContent = `Chuyển từ ${state.activeTable?.name || ''}`;
            const others = state.tables.filter(t => Number(t.id) !== srcId);
            document.getElementById('v2TransferGrid').innerHTML = others.map(t => {
                const occ = Boolean(t.session);
                const lbl = String(t.name || '').replace(/^Bàn\s+/i, '');
                return `<button type="button" class="v2-tbl ${occ ? 'is-open' : ''}" data-tid="${t.id}" onclick="v2PickTransferTarget(${t.id}, '${v2Esc(t.name)}', this)">
                    <b class="v2-tbl-name">${v2Esc(lbl)}</b>
                    <span class="v2-tbl-sub">${occ ? 'Có khách' : 'Trống'}</span>
                </button>`;
            }).join('');
            const btn = document.getElementById('v2ConfirmTransferBtn');
            btn.disabled = true; btn.classList.add('v2-btn-disabled'); btn.textContent = 'Chọn bàn đích để chuyển';
            v2OpenSheet('transferSheet');
        }
        function v2PickTransferTarget(tid, name, el) {
            state.transferTargetId = tid;
            document.querySelectorAll('#v2TransferGrid .v2-tbl').forEach(b => b.style.outline = '');
            if (el) el.style.outline = '3px solid #1C2B2F';
            const btn = document.getElementById('v2ConfirmTransferBtn');
            btn.disabled = false; btn.classList.remove('v2-btn-disabled');
            btn.textContent = `Xác nhận chuyển sang ${name}`;
        }
        async function v2ConfirmTransfer() {
            if (!state.activeTable || !state.transferTargetId) return;
            const targetId = state.transferTargetId;
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'transfer_table',
                table_id: state.activeTable.id,
                target_table_id: targetId,
            });
            if (data.ok) {
                v2CloseSheet('transferSheet');
                await v2SyncNow();
                const moved = state.tables.find(t => Number(t.id) === Number(targetId));
                if (moved) v2OpenOrderScreen(moved);
                v2Toast(data.message || 'Đã chuyển bàn');
            } else {
                v2Toast(data.message || 'Không chuyển được bàn');
            }
        }

        function v2OpenMergeSheet() {
            v2CloseSheet('moreActionsSheet');
            const srcId = Number(state.activeTable?.id || 0);
            state.mergeSourceIds = new Set();
            const occOthers = state.tables.filter(t => t.session && Number(t.id) !== srcId);
            document.getElementById('v2MergeList').innerHTML = occOthers.map(t =>
                `<button type="button" class="v2-action-row" onclick="v2ToggleMergeSource(${t.id}, this)">
                    <span>${v2Esc(t.name)} · ${t.session.guest_count} khách · ${v2MoneyFull(t.session.total_amount)}</span>
                    <span class="v2-merge-mark">○</span>
                </button>`
            ).join('') || '<div class="v2-card" style="color:var(--muted); text-align:center;">Không có bàn khác đang có khách để gộp</div>';
            v2OpenSheet('mergeSheet');
        }
        function v2ToggleMergeSource(tid, btn) {
            if (state.mergeSourceIds.has(tid)) state.mergeSourceIds.delete(tid);
            else state.mergeSourceIds.add(tid);
            btn.querySelector('.v2-merge-mark').textContent = state.mergeSourceIds.has(tid) ? '✓ Đã chọn' : '○';
            btn.style.borderColor = state.mergeSourceIds.has(tid) ? 'var(--teal)' : 'var(--border)';
            const cBtn = document.getElementById('v2ConfirmMergeBtn');
            cBtn.disabled = state.mergeSourceIds.size === 0;
            cBtn.classList.toggle('v2-btn-disabled', state.mergeSourceIds.size === 0);
        }
        async function v2ConfirmMerge() {
            if (!state.activeTable || state.mergeSourceIds.size === 0) return;
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'merge_tables',
                target_table_id: state.activeTable.id,
                source_table_ids: Array.from(state.mergeSourceIds),
            });
            if (data.ok) {
                v2CloseSheet('mergeSheet');
                v2Toast(data.message || 'Đã gộp bàn');
                await v2SyncNow();
            } else {
                v2Toast(data.message || 'Lỗi gộp bàn');
            }
        }

        function v2OpenSplitSheet() {
            v2CloseSheet('moreActionsSheet');
            const sess = state.activeTable?.session;
            if (!sess) return;
            state.splitQtyMap = {};
            state.equalSplitCount = 2;
            document.getElementById('v2SplitTitle').textContent = `Tách bill · ${state.activeTable.name}`;
            v2SwitchSplitTab('items');
            v2RenderSplitItems();
            v2RenderSplitEqualParts();
            v2OpenSheet('splitSheet');
        }
        function v2SwitchSplitTab(t) {
            const isItems = t === 'items';
            document.getElementById('v2SplitTabItems').classList.toggle('active', isItems);
            document.getElementById('v2SplitTabEqual').classList.toggle('active', !isItems);
            document.getElementById('v2SplitItemsPane').classList.toggle('d-none', !isItems);
            document.getElementById('v2SplitEqualPane').classList.toggle('d-none', isItems);
        }
        function v2RenderSplitItems() {
            const items = (state.activeTable?.session?.items || []).filter(i => Number(i.menu_id) > 0);
            let splitSum = 0;
            document.getElementById('v2SplitItemsList').innerHTML = items.map(it => {
                const sq = Number(state.splitQtyMap[it.menu_id] || 0);
                splitSum += sq * Number(it.price || 0);
                return `<div class="v2-card" style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                    <div style="min-width:0; flex:1 1 auto;">
                        <b style="font-size:14px;">${v2Esc(it.name)}</b>
                        <div style="font-size:12px; color:var(--muted);">Tối đa ${it.qty} · ${v2MoneyFull(it.price)}</div>
                    </div>
                    <div class="v2-stepper">
                        <button type="button" class="v2-step-btn" onclick="v2StepSplitItem(${it.menu_id}, ${it.qty}, -1)">−</button>
                        <b class="v2-step-qty">${sq}</b>
                        <button type="button" class="v2-step-btn plus" onclick="v2StepSplitItem(${it.menu_id}, ${it.qty}, 1)">+</button>
                    </div>
                </div>`;
            }).join('') || '<div class="v2-card" style="color:var(--muted);">Không có món cố định để tách</div>';

            const freeTables = state.tables.filter(t => !t.session);
            document.getElementById('v2SplitTargetSelect').innerHTML =
                `<option value="0">Tạo bill phụ tại chỗ (${v2Esc(state.activeTable?.name)})</option>` +
                freeTables.map(t => `<option value="${t.id}">Tách sang ${v2Esc(t.name)}</option>`).join('');
            document.getElementById('v2ConfirmSplitItemsBtn').textContent = `Xác nhận tách món (${v2MoneyFull(splitSum)})`;
        }
        function v2StepSplitItem(mid, maxQ, d) {
            const cur = Number(state.splitQtyMap[mid] || 0);
            state.splitQtyMap[mid] = Math.max(0, Math.min(maxQ, cur + d));
            v2RenderSplitItems();
        }
        async function v2ConfirmSplitByItems() {
            const splitItems = Object.entries(state.splitQtyMap)
                .filter(([, q]) => q > 0)
                .map(([mid, q]) => ({ menu_id: Number(mid), qty: q }));
            if (splitItems.length === 0) {
                v2Toast('Chọn ít nhất 1 món cần tách');
                return;
            }
            const targetId = Number(document.getElementById('v2SplitTargetSelect').value || 0);
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'split_bill_by_items',
                source_table_id: state.activeTable.id,
                target_table_id: targetId,
                split_items: splitItems,
            });
            if (data.ok) {
                v2CloseSheet('splitSheet');
                v2Toast(data.message || 'Đã tách món thành công');
                await v2SyncNow();
            } else {
                v2Toast(data.message || 'Lỗi tách món');
            }
        }
        function v2StepEqualSplit(d) {
            state.equalSplitCount = Math.max(2, Math.min(10, state.equalSplitCount + d));
            document.getElementById('v2EqualSplitCountVal').textContent = String(state.equalSplitCount);
        }
        async function v2ConfirmSplitEqually() {
            if (!state.activeTable) return;
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'split_bill_equally',
                table_id: state.activeTable.id,
                split_count: state.equalSplitCount,
            });
            if (data.ok) {
                v2Toast(data.message || 'Đã chia đều bill');
                await v2SyncNow();
                v2RenderSplitEqualParts();
            } else {
                v2Toast(data.message || 'Lỗi chia đều');
            }
        }
        function v2RenderSplitEqualParts() {
            const sd = state.activeTable?.session?.split_data;
            const box = document.getElementById('v2EqualSplitPartsBox');
            if (!sd || !Array.isArray(sd.parts)) { box.innerHTML = ''; return; }
            box.innerHTML = sd.parts.map(p =>
                `<div class="v2-card" style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                    <div><b>Phần ${p.part_number}: ${v2Esc(p.formatted_amount)}</b><div style="font-size:12px; color:var(--muted);">${p.is_paid ? '✓ Đã thu (' + v2Esc(p.paid_method || 'cash') + ')' : 'Chưa thu'}</div></div>
                    ${p.is_paid ? '' : `<button type="button" class="v2-btn-primary" onclick="v2MarkSplitPartPaid(${p.part_number})">Thu phần ${p.part_number}</button>`}
                </div>`
            ).join('');
        }
        async function v2MarkSplitPartPaid(partNo) {
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'mark_split_part_paid',
                table_id: state.activeTable.id,
                part_number: partNo,
                payment_method: 'cash',
            });
            if (data.ok) {
                v2Toast(data.message || `Đã thu phần ${partNo}`);
                await v2SyncNow();
                v2RenderSplitEqualParts();
            }
        }

        function v2OpenDiscountSheet() {
            v2CloseSheet('moreActionsSheet');
            const isMgr = (state.staff?.pos_role === 'manager') || Number(state.staff?.super_user || 0) === 1;
            document.getElementById('v2ManagerPinWrap').classList.toggle('d-none', isMgr);
            document.getElementById('v2ManagerPinInput').value = '';
            v2OpenSheet('discountSheet');
        }
        function v2QuickDisc(type, val) {
            document.getElementById('v2DiscType').value = type;
            document.getElementById('v2DiscVal').value = val;
        }
        async function v2ApplyDiscountSubmit() {
            if (!state.activeTable) return;
            const { status, data } = await v2Api('/tables/action', 'POST', {
                action: 'apply_discount',
                table_id: state.activeTable.id,
                discount_type: document.getElementById('v2DiscType').value,
                discount_value: Number(document.getElementById('v2DiscVal').value || 0),
                manager_pin: document.getElementById('v2ManagerPinInput').value.trim(),
            });
            if (data.ok) {
                v2CloseSheet('discountSheet');
                v2Toast('Đã áp dụng giảm giá');
                await v2SyncNow();
            } else {
                if (status === 403 && data.requires_manager_pin) {
                    document.getElementById('v2ManagerPinWrap').classList.remove('d-none');
                }
                v2Toast(data.message || 'Cần quyền Quản lý');
            }
        }

        function v2OpenGuestCountSheet() {
            v2CloseSheet('moreActionsSheet');
            v2OpenSheet('guestCountSheet');
        }
        async function v2SaveGuestCount(n) {
            if (!state.activeTable) return;
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'update_guest_count',
                table_id: state.activeTable.id,
                guest_count: Math.max(1, n),
            });
            if (data.ok) {
                v2CloseSheet('guestCountSheet');
                v2Toast('Đã cập nhật số khách');
                await v2SyncNow();
            }
        }

        function v2OpenCancelTableSheet() {
            v2CloseSheet('moreActionsSheet');
            document.getElementById('v2CancelTblReason').value = '';
            v2OpenSheet('cancelTableSheet');
        }
        async function v2ConfirmCancelTable() {
            if (!state.activeTable) return;
            const reason = document.getElementById('v2CancelTblReason').value.trim() || 'Nhân viên huỷ bàn';
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'cancel_table',
                table_id: state.activeTable.id,
                reason,
            });
            if (data.ok) {
                v2CloseSheet('cancelTableSheet');
                v2CloseOrderScreen();
                v2Toast(data.message || 'Đã huỷ bàn');
                await v2SyncNow();
            } else {
                v2Toast(data.message || 'Không huỷ được bàn');
            }
        }

        /* CUSTOM DISH & VOICE */
        function v2OpenCustomDishSheet() {
            document.getElementById('v2CustomDishName').value = '';
            document.getElementById('v2CustomDishPrice').value = '';
            document.getElementById('v2CustomDishQty').value = '1';
            document.getElementById('v2CustomDishNote').value = '';
            v2PickCustomStation('kitchen');
            v2OpenSheet('customDishSheet');
        }
        function v2PickCustomStation(st) {
            state.customStation = st;
            document.querySelectorAll('#v2CustomStationGrid .v2-chip').forEach(b => {
                b.classList.toggle('active', b.dataset.st === st);
            });
        }
        async function v2SubmitCustomDish() {
            if (!state.activeTable) return;
            const name = document.getElementById('v2CustomDishName').value.trim();
            const price = Number(document.getElementById('v2CustomDishPrice').value || 0);
            const qty = Math.max(1, Number(document.getElementById('v2CustomDishQty').value || 1));
            const note = document.getElementById('v2CustomDishNote').value.trim();
            if (!name || price <= 0) {
                v2Toast('Nhập tên món và giá hợp lệ');
                return;
            }
            const { data } = await v2Api('/tables/action', 'POST', {
                action: 'add_custom_item',
                table_id: state.activeTable.id,
                name,
                price,
                qty,
                station: state.customStation,
                station_manual: true,
                note,
            });
            if (data.ok) {
                v2CloseSheet('customDishSheet');
                v2Toast('Đã thêm món ngoài');
                await v2SyncNow();
                v2SwitchOrderTab('ordered');
            } else {
                v2Toast(data.message || 'Lỗi thêm món ngoài');
            }
        }

        function v2OpenVoiceSheet() {
            document.getElementById('v2VoiceInput').value = '';
            document.getElementById('v2VoicePreview').textContent = '';
            document.getElementById('v2VoiceAddBtn').classList.add('d-none');
            state.voiceParsed = [];
            v2OpenSheet('voiceOrderSheet');
        }
        function v2StartSpeechInput() {
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SR) { v2Toast('Trình duyệt không hỗ trợ micro'); return; }
            const r = new SR();
            r.lang = 'vi-VN';
            r.onresult = (ev) => {
                document.getElementById('v2VoiceInput').value = ev.results[0][0].transcript;
                v2ParseVoiceText();
            };
            r.start();
        }
        async function v2ParseVoiceText() {
            const transcript = document.getElementById('v2VoiceInput').value.trim();
            if (!transcript) return;
            const res = await fetch('/bamboo/api/pos/voice-parse', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ transcript }),
            }).then(r => r.json()).catch(() => ({ ok: false }));
            if (res.ok && Array.isArray(res.items) && res.items.length > 0) {
                state.voiceParsed = res.items;
                document.getElementById('v2VoicePreview').innerHTML = res.items.map(i => `• ${v2Esc(i.name)} ×${i.qty}`).join('<br>');
                document.getElementById('v2VoiceAddBtn').classList.remove('d-none');
            } else {
                document.getElementById('v2VoicePreview').textContent = res.message || 'Chưa nhận diện được món.';
            }
        }
        function v2AddVoiceParsedToCart() {
            state.voiceParsed.forEach(it => {
                for (let i = 0; i < (it.qty || 1); i++) v2AdjustMenuCart(it.menu_id, 1);
            });
            v2CloseSheet('voiceOrderSheet');
            v2Toast('Đã thêm món vào giỏ');
        }

        /* IN BILL & THU TIỀN (AG-P037) */
        function v2OpenBillOrCheckout() {
            const sess = state.activeTable?.session;
            if (!sess) return;
            if (sess.bill_printed) v2OpenCheckoutSheet();
            else v2OpenPrintBillSheet();
        }
        function v2OpenPrintBillSheet() {
            const tbl = state.activeTable;
            const sess = tbl?.session;
            if (!sess?.id) { v2Toast('Bàn chưa có hóa đơn'); return; }
            document.getElementById('v2PrintBillMeta').textContent = `${tbl.name} · ${tbl.zone_name || ''} · ${sess.guest_count || 2} khách`;
            document.getElementById('v2PrintBillTotal').textContent = v2MoneyFull(sess.total_amount);
            document.getElementById('v2PrintBillSourceNote').textContent = sess.resolved_bill_source ? `theo đặt bàn #${sess.resolved_bill_source}` : '';
            v2PickPrintLang(sess.resolved_bill_lang || sess.bill_lang || 'vi');
            v2PickPrintPay(null);
            v2OpenSheet('printBillSheet');
        }
        function v2PickPrintLang(lang) {
            state.printLang = lang || 'vi';
            document.querySelectorAll('#v2PrintBillLangGrid .ag-lang-btn').forEach(b => b.classList.toggle('active', b.dataset.lang === state.printLang));
        }
        function v2PickPrintPay(m) {
            state.printPayMethod = m || null;
            document.querySelectorAll('#v2PrintBillPayGrid .ag-pay-btn').forEach(b => b.classList.toggle('active', state.printPayMethod !== null && b.dataset.method === state.printPayMethod));
            const cta = document.getElementById('v2BtnConfirmPrintBill');
            cta.disabled = state.printPayMethod === null;
            cta.classList.toggle('v2-btn-disabled', state.printPayMethod === null);
        }
        async function v2ConfirmPrintBill() {
            const sess = state.activeTable?.session;
            if (!sess?.id || !state.printPayMethod) return;
            const { data } = await v2Api('/print-jobs/reprint', 'POST', {
                type: 'receipt',
                session_id: sess.id,
                paper_width: state.paperWidth,
                lang: state.printLang,
                payment_method: state.printPayMethod,
            });
            if (data.ok) {
                v2CloseSheet('printBillSheet');
                v2Toast('Đã gửi lệnh in tạm tính');
                await v2SyncNow();
                if (data.job?.id) v2MonitorPrintJobs([Number(data.job.id)], data.job, `In tạm tính ${state.activeTable.name}`);
            } else {
                v2Toast(data.message || 'Không in được tạm tính');
            }
        }

        function v2OpenCheckoutSheet() {
            const tbl = state.activeTable;
            const sess = tbl?.session;
            if (!sess) return;
            const lang = sess.resolved_bill_lang || sess.bill_lang || 'vi';
            const printedMethod = (sess.bill_printed && sess.payment_method) ? sess.payment_method : null;
            document.getElementById('v2ChkMeta').textContent = printedMethod
                ? `${tbl.name} · đã in tạm tính ${sess.bill_printed_at_hm || ''} (${lang.toUpperCase()})`
                : `${tbl.name} · chưa in tạm tính`;
            document.getElementById('v2ChkTotal').textContent = v2MoneyFull(sess.total_amount);
            document.getElementById('v2ChkSubnote').textContent = printedMethod ? 'đã chọn khi in tạm tính · đổi được' : 'chọn cách trả để đóng bàn';
            const langSel = document.getElementById('v2ChkLangSelect');
            if (langSel) langSel.value = lang;
            document.getElementById('v2ChkQrMemo').textContent = `Nội dung CK: ${sess.vietqr_memo || ''}`;
            document.getElementById('v2ChkQrImg').src = sess.vietqr_url || '';

            const amt = Math.round(Number(sess.total_amount || 0));
            const cands = [amt, Math.ceil((amt + 1) / 100000) * 100000, Math.ceil((amt + 1) / 500000) * 500000].filter((v, i, a) => v > 0 && a.indexOf(v) === i).slice(0, 3);
            document.getElementById('v2ChkCashSugg').innerHTML = cands.map(v =>
                `<button type="button" class="ag-cash-pill" onclick="v2SetChkCash(${v})">${v === amt ? 'Đưa đủ' : v.toLocaleString('vi-VN')}</button>`
            ).join('');
            v2SetChkCash(amt);
            v2PickChkPay(printedMethod);
            v2OpenSheet('checkoutSheet');
        }
        function v2PickChkPay(m) {
            state.chkPayMethod = m || null;
            document.querySelectorAll('#v2ChkPayGrid .ag-pay-btn').forEach(b => b.classList.toggle('active', state.chkPayMethod !== null && b.dataset.method === state.chkPayMethod));
            document.getElementById('v2ChkCashBox').classList.toggle('d-none', state.chkPayMethod !== 'cod');
            document.getElementById('v2ChkQrBox').classList.toggle('d-none', state.chkPayMethod !== 'bank_qr');
            document.getElementById('v2ChkCardBox').classList.toggle('d-none', state.chkPayMethod !== 'card');
            const cta = document.getElementById('v2BtnConfirmChk');
            const ctaPrint = document.getElementById('v2BtnConfirmChkPrint');
            const disabled = state.chkPayMethod === null || !!state.chkSubmitting;
            cta.disabled = disabled;
            cta.classList.toggle('v2-btn-disabled', disabled);
            if (ctaPrint) {
                ctaPrint.disabled = disabled;
                ctaPrint.classList.toggle('is-disabled', disabled);
            }
        }
        function v2SetChkCash(v) {
            document.getElementById('v2ChkCashInput').value = v;
            v2CalcChange();
        }
        function v2CalcChange() {
            const tot = Number(state.activeTable?.session?.total_amount || 0);
            const got = Number(document.getElementById('v2ChkCashInput').value || 0);
            document.getElementById('v2ChkChange').textContent = v2MoneyFull(Math.max(0, got - tot));
        }
        let v2ClosedBarTimer = null;
        let v2LastClosedBar = null;
        function v2ShowClosedNoPrintBar(info) {
            v2LastClosedBar = info;
            if (v2ClosedBarTimer) { clearTimeout(v2ClosedBarTimer); v2ClosedBarTimer = null; }
            const bar = document.getElementById('v2ClosedNoPrintBar');
            const btn = document.getElementById('v2ClosedBarPrintBtn');
            if (!bar || !btn) return;
            const methodLabelMap = { cod: 'tiền mặt', card: 'thẻ', bank_qr: 'chuyển khoản' };
            const methodLabel = methodLabelMap[info.payment_method] || info.payment_method;
            document.getElementById('v2ClosedBarTitle').textContent = info.walk_in ? 'Đã thu dịch vụ · Khách lẻ' : `Đã đóng bàn ${info.table_name}`;
            document.getElementById('v2ClosedBarSub').textContent = `${v2MoneyFull(info.amount)} · ${methodLabel} · không in`;
            btn.disabled = false;
            btn.textContent = 'In bill';
            bar.classList.remove('d-none');
            v2ClosedBarTimer = setTimeout(() => {
                bar.classList.add('d-none');
            }, 10000);
        }
        async function v2ReprintClosedBill() {
            const info = v2LastClosedBar;
            const btn = document.getElementById('v2ClosedBarPrintBtn');
            if (!info || !info.session_id || btn?.disabled) return;
            btn.disabled = true;
            btn.textContent = 'Đang in...';
            try {
                const { data } = await v2Api('/print-jobs/reprint', 'POST', {
                    type: 'receipt',
                    session_id: info.session_id,
                    paper_width: state.paperWidth,
                    lang: info.lang || 'vi',
                });
                if (data.ok) {
                    btn.textContent = 'Đã gửi in';
                    v2Toast(info.walk_in ? 'Đã gửi lệnh in bill Khách lẻ' : `Đã gửi lệnh in bill bàn ${info.table_name}`);
                    if (v2ClosedBarTimer) { clearTimeout(v2ClosedBarTimer); }
                    v2ClosedBarTimer = setTimeout(() => {
                        document.getElementById('v2ClosedNoPrintBar')?.classList.add('d-none');
                    }, 3500);
                } else {
                    btn.disabled = false;
                    btn.textContent = 'In bill';
                    v2Toast(data.message || 'Không in được bill');
                }
            } catch (e) {
                btn.disabled = false;
                btn.textContent = 'In bill';
                v2Toast('Lỗi gửi lệnh in bill');
            }
        }
        async function v2ConfirmCheckout(andPrint = false) {
            if (!state.activeTable || !state.chkPayMethod || state.chkSubmitting) return;
            const tblName = state.activeTable.name;
            const sess = state.activeTable.session;
            const chosenMethod = state.chkPayMethod;
            const chosenLang = document.getElementById('v2ChkLangSelect')?.value || sess?.resolved_bill_lang || sess?.bill_lang || 'vi';
            state.chkSubmitting = true;
            v2PickChkPay(state.chkPayMethod);
            try {
                const { data } = await v2Api('/tables/action', 'POST', {
                    action: 'checkout',
                    table_id: state.activeTable.id,
                    payment_method: chosenMethod,
                    cash_received: Number(document.getElementById('v2ChkCashInput').value || sess?.total_amount || 0),
                    paper_width: state.paperWidth,
                    lang: chosenLang,
                    print_receipt: !!andPrint,
                });
                if (data.ok) {
                    v2CloseSheet('checkoutSheet');
                    v2CloseOrderScreen();
                    if (andPrint) {
                        v2Toast('Đã thu tiền & gửi lệnh in bill');
                    } else {
                        v2ShowClosedNoPrintBar({
                            table_name: String(tblName || '').replace(/^Bàn\s+/i, ''),
                            session_id: data.session_id || sess?.id,
                            amount: Number(sess?.total_amount || 0),
                            payment_method: chosenMethod,
                            lang: chosenLang,
                        });
                    }
                    await v2SyncNow();
                } else {
                    v2Toast(data.message || 'Lỗi thu tiền');
                }
            } finally {
                state.chkSubmitting = false;
                v2PickChkPay(state.chkPayMethod);
            }
        }

        /* TABS: KDS, ĐẶT BÀN, THÊM */
        function v2SwitchTab(t) {
            state.tab = t;
            ['tables', 'kds', 'reservations', 'more'].forEach(k => {
                document.getElementById('v2-view-' + k).classList.toggle('d-none', k !== t);
            });
            document.querySelectorAll('.v2-bnav-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === t));
        }

        function v2FilterKds(f, btn) {
            state.kdsFilter = f;
            btn?.parentElement?.querySelectorAll('.v2-chip').forEach(c => c.classList.remove('active'));
            btn?.classList.add('active');
            v2RenderKds();
        }
        function v2RenderKds() {
            const box = document.getElementById('v2KdsContainer');
            const labelMap = { pending: 'Chờ làm', cooking: 'Đang làm', ready: 'Đã xong', served: 'Đã ra món' };
            const orders = state.activeOrders.filter(o => o.pos_status !== 'cancelled');
            const cards = orders.map(o => {
                const items = (o.items || []).filter(it => {
                    if (it.printer_station === 'none') return false;
                    if (state.kdsFilter === 'all') return true;
                    return (it.printer_station || 'kitchen') === state.kdsFilter;
                });
                if (items.length === 0) return '';
                const nextStatus = o.pos_status === 'new' || o.pos_status === 'pending' ? 'cooking' : (o.pos_status === 'cooking' ? 'ready' : 'served');
                const nextLabel = nextStatus === 'cooking' ? 'Bắt đầu làm' : (nextStatus === 'ready' ? 'Báo đã xong' : 'Đã ra món');
                return `<div class="v2-round-card">
                    <div class="v2-round-hdr"><b>${v2Esc(o.table_name || 'Bàn')} · Đợt ${o.round_number}</b><span style="font-size:12px; color:var(--teal); font-weight:600;">${v2Esc(o.pos_status_label || o.pos_status)}</span></div>
                    ${items.map(it => `<div style="display:flex; justify-content:space-between; font-size:14px;"><span>${it.qty}× ${v2Esc(it.name)}</span><span style="color:var(--muted);">${v2Esc(it.item_status_label || labelMap[it.item_status] || 'Chờ làm')}</span></div>`).join('')}
                    <button type="button" class="v2-btn-primary" onclick="v2BumpKdsOrder(${o.order_id}, '${nextStatus}')">${nextLabel}</button>
                </div>`;
            }).filter(Boolean);
            box.innerHTML = cards.join('') || '<div class="v2-card" style="text-align:center; color:var(--muted);">Chưa có phiếu đang chờ ở trạm này</div>';
        }
        async function v2BumpKdsOrder(oid, st) {
            const { data } = await v2Api('/orders/status', 'POST', { order_id: oid, status: st });
            if (data.ok) { v2Toast('Đã cập nhật trạng thái bếp/bar'); await v2SyncNow(); }
        }

        function v2FilterRes(f, btn) {
            state.resFilter = f;
            document.querySelectorAll('#v2ResChips .v2-chip').forEach(c => c.classList.remove('active'));
            btn?.classList.add('active');
            v2RenderReservations();
        }
        function v2RenderReservations() {
            const q = (document.getElementById('v2ResSearchInput')?.value || '').trim().toLowerCase();
            let list = state.reservations;
            if (state.resFilter === 'upcoming') list = list.filter(r => !r.is_past && !['cancelled', 'no_show', 'completed'].includes(r.status));
            else if (state.resFilter === 'pending') list = list.filter(r => r.is_pending_unassigned);
            else if (state.resFilter === 'confirmed') list = list.filter(r => r.is_assigned && !r.is_past);
            if (q) list = list.filter(r => (r.customer_name || '').toLowerCase().includes(q) || (r.customer_phone || '').includes(q) || (r.reservation_code || '').toLowerCase().includes(q));

            document.getElementById('v2ReservationsList').innerHTML = list.map(r => `
                <div class="v2-card" style="margin-bottom:8px; display:flex; flex-direction:column; gap:6px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <b style="font-size:15px;">${v2Esc(r.customer_name)}</b>
                        <span style="font-size:12px; font-weight:600; color:var(--teal);">${v2Esc(r.status_label)}</span>
                    </div>
                    <div style="font-size:13px; color:var(--muted);">${v2Esc(r.reservation_time)} (${v2Esc(r.reservation_date)}) · ${r.guest_count} khách · ${r.table_name ? v2Esc(r.table_name) : 'Chưa xếp bàn'}</div>
                    <div class="v2-btn-row-2">
                        ${r.whatsapp?.wa_url ? `<a class="v2-btn-outline" href="${v2Esc(r.whatsapp.wa_url)}" target="_blank" style="text-decoration:none; color:var(--green);">WhatsApp</a>` : '<div></div>'}
                        ${r.assigned_table_id ? `<button type="button" class="v2-btn-primary" onclick="v2TapTable(${r.assigned_table_id})">Mở ${v2Esc(r.table_name || 'bàn')}</button>` : `<button type="button" class="v2-btn-outline" onclick="v2AssignResQuick(${r.id})">Xếp bàn</button>`}
                    </div>
                </div>
            `).join('') || '<div class="v2-card" style="text-align:center; color:var(--muted);">Không có đặt bàn phù hợp</div>';
        }
        async function v2AssignResQuick(resId) {
            const free = state.tables.filter(t => !t.session);
            if (free.length === 0) { v2Toast('Không còn bàn trống'); return; }
            document.getElementById('v2InfoSheetTitle').textContent = 'Chọn bàn xếp cho khách đặt';
            document.getElementById('v2InfoSheetBody').innerHTML = `<div class="v2-table-grid">${free.map(t =>
                `<button type="button" class="v2-tbl" onclick="v2DoAssignRes(${resId}, ${t.id})"><b class="v2-tbl-name">${v2Esc(String(t.name).replace(/^Bàn\s+/i,''))}</b><span class="v2-tbl-sub">${v2Esc(t.zone_name || '')}</span></button>`
            ).join('')}</div>`;
            v2OpenSheet('infoSheet');
        }
        async function v2DoAssignRes(resId, tid) {
            const { data } = await v2Api('/reservations/action', 'POST', { action: 'assign_table', reservation_id: resId, table_id: tid });
            if (data.ok) { v2CloseSheet('infoSheet'); v2Toast('Đã xếp bàn thành công'); await v2SyncNow(); }
        }

        function v2RenderMoreTab() {
            const st = state.staff || {};
            document.getElementById('v2MoreStaffName').textContent = st.name || 'Nhân viên';
            document.getElementById('v2MoreStaffRole').textContent = st.role_label || '';
            const isMgr = st.pos_role === 'manager' || Number(st.super_user || 0) === 1;
            document.getElementById('v2MoreDashboardLink').classList.toggle('d-none', !isMgr);
            document.getElementById('v2MoreReportsBtn').classList.toggle('d-none', !v2CanViewRevenue());
            document.getElementById('v2ShiftBtn').textContent = st.active_shift ? 'Ra Ca' : 'Vào Ca';
        }
        async function v2ToggleShift() {
            const isOpen = Boolean(state.staff?.active_shift);
            const { data } = await v2Api('/staff/shift', 'POST', { action: isOpen ? 'check_out' : 'check_in' });
            if (data.ok) { v2Toast(data.message || 'Đã cập nhật ca làm việc'); await v2FetchBootstrap(); }
            else v2Toast(data.message || 'Không cập nhật được ca');
        }
        async function v2OpenDailyReport() {
            const { data } = await v2Api('/reports/daily');
            document.getElementById('v2InfoSheetTitle').textContent = 'Báo cáo hôm nay';
            if (data.ok) {
                document.getElementById('v2InfoSheetBody').innerHTML = `
                    <div class="v2-card"><b>Doanh thu đã thu:</b> ${v2MoneyFull(data.summary?.total_revenue || data.total_revenue || 0)}</div>
                    <div class="v2-card"><b>Số hóa đơn:</b> ${data.summary?.total_bills ?? data.total_bills ?? 0}</div>
                `;
            } else {
                document.getElementById('v2InfoSheetBody').innerHTML = `<div class="v2-card">${v2Esc(data.message || 'Chỉ tài khoản Chủ quán mới xem được doanh thu')}</div>`;
            }
            v2OpenSheet('infoSheet');
        }
        function v2OpenPinSwitch() {
            clearInterval(state.pollTimer);
            document.getElementById('appShell').classList.add('d-none');
            document.getElementById('loginGate').classList.remove('d-none');
            v2ClearPin();
        }
        function v2OpenSettingsSheet() {
            document.getElementById('v2InfoSheetTitle').textContent = 'Cài đặt máy & máy in';
            document.getElementById('v2InfoSheetBody').innerHTML = `
                <div class="v2-card">
                    <div style="font-weight:600; margin-bottom:6px;">Khổ giấy in mặc định</div>
                    <div class="v2-btn-row-2">
                        <button type="button" class="v2-chip ${state.paperWidth === '80mm' ? 'active' : ''}" onclick="v2SetPaper('80mm')">80mm</button>
                        <button type="button" class="v2-chip ${state.paperWidth === '58mm' ? 'active' : ''}" onclick="v2SetPaper('58mm')">58mm</button>
                    </div>
                </div>
                <div class="v2-card"><b>Trạng thái dịch vụ in:</b> ${v2Esc(state.printerHealth?.label || '--')}</div>
            `;
            v2OpenSheet('infoSheet');
        }
        function v2SetPaper(w) {
            state.paperWidth = w;
            localStorage.setItem('bamboo_v2_paper', w);
            v2CloseSheet('infoSheet');
            v2Toast(`Đã chọn khổ giấy ${w}`);
        }
        function v2ToggleTheme() {
            const cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            if (cur === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
            else document.documentElement.removeAttribute('data-theme');
            localStorage.setItem(THEME_KEY, cur);
            document.getElementById('v2ThemeStateLbl').textContent = cur === 'dark' ? 'Tối' : 'Sáng';
        }
        function v2Logout() { v2HandleUnauthorized(); }

        /* SHEET HELPERS */
        function v2OpenSheet(id) {
            if (id === 'notificationsSheet') v2RenderNotificationsSheet();
            if (id === 'moreActionsSheet') {
                document.getElementById('v2MoreActHeading').textContent = `Thao tác ${state.activeTable?.name || 'bàn'}`;
                const isMgr = (state.staff?.pos_role === 'manager') || Number(state.staff?.super_user || 0) === 1;
                document.getElementById('v2DiscountPermBadge').textContent = isMgr ? '›' : 'PIN Quản lý ›';
            }
            document.getElementById(id)?.classList.remove('d-none');
        }
        function v2CloseSheet(id) { document.getElementById(id)?.classList.add('d-none'); }
        function v2CloseSheetIfBg(ev, id) { if (ev.target && ev.target.id === id) v2CloseSheet(id); }

        function v2RenderNotificationsSheet() {
            const items = v2GetAllNotifications();
            document.getElementById('v2NotifList').innerHTML = items.map(a =>
                `<div class="v2-alert-row ${a.kind === 'qr_order' ? 'qr-order' : ''}">
                    <div class="v2-alert-text" style="white-space:normal;"><b>${v2Esc(a.title)}</b> · ${v2Esc(a.desc)}</div>
                    <button type="button" class="v2-alert-ack" onclick="v2AckAlert('${a.kind}', ${Number(a.id)}, ${Number(a.table_id || 0)})">Đã nhận</button>
                </div>`
            ).join('') || '<div class="v2-card" style="text-align:center; color:var(--muted);">Không có thông báo mới</div>';
        }

        /* =========================================================
           AG-P057 QUICK SERVICES (PHONE v2)
        ========================================================= */
        const qsState = {
            tiles: [],
            cart: [], // { key, quick_service_id, name, price, qty }
            contextTableId: null,
            selectedTableId: null,
            payMethod: null,
            clientRef: '',
            submitting: false,
            askTileId: null,
            otherQty: 1,
        };

        function v2MakeUuid() {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
            return 'qs-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
        }

        async function v2QsFetch(path, method = 'GET', body = null) {
            const opts = {
                method,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    ...(state.token ? { 'X-Bamboo-Token': state.token } : {}),
                },
                credentials: 'same-origin',
            };
            if (body) opts.body = JSON.stringify(body);
            const lost = 'Mất mạng, chưa chắc đã ghi. Bấm lại đúng nút vừa rồi, sẽ không bị ghi hai lần';
            try {
                const res = await fetch(path, opts);
                const data = await res.json().catch(() => ({ ok: false, message: lost }));
                return { ok: res.ok, status: res.status, data };
            } catch (e) {
                return { ok: false, status: 0, data: { ok: false, message: method === 'GET' ? 'Mất mạng, chưa tải được dịch vụ' : lost } };
            }
        }

        async function v2OpenQuickServices(tableId) {
            const ctxTable = tableId ? state.tables.find(t => Number(t.id) === Number(tableId)) : null;
            qsState.contextTableId = ctxTable?.session ? Number(tableId) : null;
            qsState.cart = [];
            qsState.selectedTableId = qsState.contextTableId;
            qsState.payMethod = null;
            qsState.clientRef = v2MakeUuid();
            qsState.askTileId = null;
            document.getElementById('v2QsAskPriceBox')?.classList.add('d-none');
            v2OpenSheet('quickServicesSheet');
            document.getElementById('v2QsGrid').innerHTML = '<div style="grid-column:span 2; text-align:center; padding:18px; color:var(--muted);">Đang tải...</div>';
            const { data } = await v2QsFetch('/bamboo/api/pos/quick-services');
            if (!data?.ok) v2Toast(data?.message || 'Chưa tải được dịch vụ');
            qsState.tiles = Array.isArray(data?.items) ? data.items : [];
            v2QsRenderTiles();
        }

        function v2QsTotalQty() { return qsState.cart.reduce((s, c) => s + Number(c.qty || 0), 0); }
        function v2QsTotalAmount() { return qsState.cart.reduce((s, c) => s + Number(c.price || 0) * Number(c.qty || 0), 0); }
        function v2QsSummaryText() {
            return qsState.cart.map(c => `${c.name} ×${c.qty}`).join(', ');
        }

        function v2QsRenderTiles() {
            const grid = document.getElementById('v2QsGrid');
            const html = [];
            qsState.tiles.forEach(t => {
                const key = 'tile-' + t.id;
                const item = qsState.cart.find(c => c.key === key);
                const qty = item ? item.qty : 0;
                const priceTxt = item
                    ? Number(item.price).toLocaleString('vi-VN')
                    : (t.ask_price ? 'nhập giá' : Number(t.price).toLocaleString('vi-VN'));
                if (qty > 0) {
                    html.push(`
                        <div class="v2-qs-tile selected">
                            <div class="v2-qs-tile-top">
                                <span class="v2-qs-tile-name">${v2Esc(t.name)}</span>
                                <span class="v2-qs-tile-price">${priceTxt}</span>
                            </div>
                            <div class="v2-stepper" style="justify-content: space-between; width: 100%;">
                                <button type="button" class="v2-step-btn" onclick="v2QsStepItem('${key}', -1)">−</button>
                                <b class="v2-step-qty">${qty}</b>
                                <button type="button" class="v2-step-btn plus" onclick="v2QsStepItem('${key}', 1)">+</button>
                            </div>
                        </div>
                    `);
                } else {
                    html.push(`
                        <button type="button" class="v2-qs-tile" onclick="v2QsTapTile(${t.id})">
                            <div class="v2-qs-tile-name">${v2Esc(t.name)}</div>
                            <div class="v2-qs-tile-price">${priceTxt}</div>
                        </button>
                    `);
                }
            });
            // Custom one-off items added in this sheet
            qsState.cart.filter(c => !c.quick_service_id).forEach(c => {
                html.push(`
                    <div class="v2-qs-tile selected">
                        <div class="v2-qs-tile-top">
                            <span class="v2-qs-tile-name">${v2Esc(c.name)}</span>
                            <span class="v2-qs-tile-price">${Number(c.price).toLocaleString('vi-VN')}</span>
                        </div>
                        <div class="v2-stepper" style="justify-content: space-between; width: 100%;">
                            <button type="button" class="v2-step-btn" onclick="v2QsStepItem('${c.key}', -1)">−</button>
                            <b class="v2-step-qty">${c.qty}</b>
                            <button type="button" class="v2-step-btn plus" onclick="v2QsStepItem('${c.key}', 1)">+</button>
                        </div>
                    </div>
                `);
            });
            grid.innerHTML = html.join('') || '<div style="grid-column:span 2; text-align:center; padding:18px; color:var(--muted);">Chưa có dịch vụ nào</div>';

            const cnt = v2QsTotalQty();
            const tot = v2QsTotalAmount();
            document.getElementById('v2QsCountText').textContent = `${cnt} dịch vụ`;
            document.getElementById('v2QsTotalText').textContent = v2MoneyFull(tot);

            const canCheckout = state.staff?.permissions?.can_checkout_bill !== false;
            const disabledAttr = cnt === 0 ? 'disabled' : '';
            const disabledCls = cnt === 0 ? 'is-disabled' : '';
            const actEl = document.getElementById('v2QsActions');

            if (qsState.contextTableId) {
                const tbl = state.tables.find(x => Number(x.id) === Number(qsState.contextTableId));
                const tblName = tbl ? tbl.name : 'bàn';
                actEl.innerHTML = `
                    <button type="button" class="v2-btn-primary tall ${disabledCls}" ${disabledAttr} onclick="v2QsSubmitDirectToContextTable()">Cộng vào ${v2Esc(tblName)}</button>
                    ${canCheckout ? `<button type="button" class="v2-btn-outline ${disabledCls}" ${disabledAttr} style="height:46px; border-radius:14px; font-weight:700;" onclick="v2QsOpenPaySheet()">Thu riêng · khách lẻ</button>` : ''}
                `;
            } else {
                actEl.innerHTML = `
                    ${canCheckout ? `<button type="button" class="v2-btn-primary tall ${disabledCls}" ${disabledAttr} onclick="v2QsOpenPaySheet()">Thu riêng · khách lẻ</button>` : ''}
                    <button type="button" class="v2-btn-outline ${disabledCls}" ${disabledAttr} style="height:46px; border-radius:14px; font-weight:700;" onclick="v2QsOpenPickTableSheet()">Cộng vào bàn...</button>
                `;
            }
        }

        function v2QsTapTile(tileId) {
            const tile = qsState.tiles.find(t => Number(t.id) === Number(tileId));
            if (!tile) return;
            if (tile.ask_price) {
                qsState.askTileId = tile.id;
                document.getElementById('v2QsAskPriceTitle').textContent = `Nhập giá: ${tile.name}`;
                const inp = document.getElementById('v2QsAskPriceInput');
                inp.value = '';
                document.getElementById('v2QsAskPriceBox').classList.remove('d-none');
                setTimeout(() => inp.focus(), 50);
                return;
            }
            qsState.cart.push({
                key: 'tile-' + tile.id,
                quick_service_id: tile.id,
                name: tile.name,
                price: Number(tile.price),
                qty: 1,
            });
            v2QsRenderTiles();
        }

        function v2QsCloseAskPrice() {
            qsState.askTileId = null;
            document.getElementById('v2QsAskPriceBox').classList.add('d-none');
        }

        function v2QsConfirmAskPrice() {
            const tile = qsState.tiles.find(t => Number(t.id) === Number(qsState.askTileId));
            const price = Number(document.getElementById('v2QsAskPriceInput').value || 0);
            if (!tile || price <= 0) {
                v2Toast('Vui lòng nhập giá lớn hơn 0');
                return;
            }
            qsState.cart.push({
                key: 'tile-' + tile.id,
                quick_service_id: tile.id,
                name: tile.name,
                price,
                qty: 1,
            });
            v2QsCloseAskPrice();
            v2QsRenderTiles();
        }

        function v2QsStepItem(key, delta) {
            const idx = qsState.cart.findIndex(c => c.key === key);
            if (idx < 0) return;
            qsState.cart[idx].qty = Math.min(99, qsState.cart[idx].qty + delta);
            if (qsState.cart[idx].qty <= 0) qsState.cart.splice(idx, 1);
            v2QsRenderTiles();
        }

        function v2QsOpenOtherSheet() {
            document.getElementById('v2QsOtherName').value = '';
            document.getElementById('v2QsOtherPrice').value = '';
            document.getElementById('v2QsOtherSaveTile').checked = false;
            qsState.otherQty = 1;
            document.getElementById('v2QsOtherQtyVal').textContent = '1';
            v2OpenSheet('quickServiceOtherSheet');
        }

        function v2QsStepOtherQty(delta) {
            qsState.otherQty = Math.max(1, Math.min(99, qsState.otherQty + delta));
            document.getElementById('v2QsOtherQtyVal').textContent = String(qsState.otherQty);
        }

        async function v2QsAddOtherItem() {
            const name = document.getElementById('v2QsOtherName').value.trim();
            const price = Number(document.getElementById('v2QsOtherPrice').value || 0);
            const saveTile = document.getElementById('v2QsOtherSaveTile').checked;
            if (!name || price <= 0) {
                v2Toast('Vui lòng nhập tên và giá lớn hơn 0');
                return;
            }
            let qsId = null;
            if (saveTile) {
                const { data } = await v2QsFetch('/bamboo/api/pos/quick-services/save', 'POST', { name, price });
                if (!data?.ok) {
                    v2Toast(data?.message || 'Chưa lưu được ô bấm sẵn');
                } else if (data.reused) {
                    // Ô trùng tên có thể đang có giá khác hoặc đang tắt: vẫn bán đúng giá nhân viên vừa nhập.
                    v2Toast('Đã có ô tên này, lần này bán theo giá vừa nhập');
                } else if (data.tile) {
                    qsId = data.tile.id;
                    if (!qsState.tiles.find(t => Number(t.id) === Number(qsId))) {
                        qsState.tiles.push({ ...data.tile, ask_price: false });
                    }
                }
            }
            if (qsId) {
                const existing = qsState.cart.find(c => Number(c.quick_service_id) === Number(qsId));
                if (existing) existing.qty = Math.min(99, existing.qty + qsState.otherQty);
                else qsState.cart.push({ key: 'tile-' + qsId, quick_service_id: qsId, name, price, qty: qsState.otherQty });
            } else {
                qsState.cart.push({
                    key: 'custom-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6),
                    quick_service_id: null,
                    name,
                    price,
                    qty: qsState.otherQty,
                });
            }
            v2CloseSheet('quickServiceOtherSheet');
            v2QsRenderTiles();
        }

        function v2QsOpenPickTableSheet() {
            const openTables = state.tables.filter(t => t.session && ['open', 'billing'].includes(t.session.status));
            document.getElementById('v2QsOpenTablesCount').textContent = `${openTables.length} bàn đang mở`;
            document.getElementById('v2QsPickTblSummary').innerHTML = `<span>${v2Esc(v2QsSummaryText())}</span><b>${v2MoneyFull(v2QsTotalAmount())}</b>`;
            qsState.selectedTableId = openTables.length === 1 ? Number(openTables[0].id) : null;
            v2QsRenderOpenTablesGrid(openTables);
            v2OpenSheet('quickServiceTableSheet');
        }

        function v2QsRenderOpenTablesGrid(openTables) {
            const grid = document.getElementById('v2QsOpenTablesGrid');
            grid.innerHTML = openTables.map(t => {
                const sel = Number(qsState.selectedTableId) === Number(t.id);
                return `
                    <button type="button" class="v2-qs-tile ${sel ? 'selected' : ''}" onclick="v2QsPickOpenTable(${t.id})">
                        <div class="v2-qs-tile-name">${v2Esc(t.name)}</div>
                        <div class="v2-qs-tile-price">${Number(t.session?.guest_count || 2)} khách · ${Number(t.session?.total_amount || 0).toLocaleString('vi-VN')}</div>
                    </button>
                `;
            }).join('') || '<div style="grid-column:span 2; text-align:center; padding:18px; color:var(--muted);">Không có bàn nào đang mở</div>';

            const btn = document.getElementById('v2QsConfirmTableBtn');
            const selTbl = openTables.find(t => Number(t.id) === Number(qsState.selectedTableId));
            if (selTbl) {
                btn.disabled = false;
                btn.classList.remove('is-disabled');
                btn.textContent = `Cộng ${v2MoneyFull(v2QsTotalAmount())} vào ${selTbl.name}`;
            } else {
                btn.disabled = true;
                btn.classList.add('is-disabled');
                btn.textContent = 'Chọn bàn để cộng';
            }
        }

        function v2QsPickOpenTable(tableId) {
            qsState.selectedTableId = Number(tableId);
            const openTables = state.tables.filter(t => t.session && ['open', 'billing'].includes(t.session.status));
            v2QsRenderOpenTablesGrid(openTables);
        }

        async function v2QsSubmitDirectToContextTable() {
            qsState.selectedTableId = qsState.contextTableId;
            await v2QsSubmitToTable();
        }

        async function v2QsSubmitToTable() {
            if (qsState.submitting || !qsState.selectedTableId || qsState.cart.length === 0) return;
            qsState.submitting = true;
            try {
                const items = qsState.cart.map(c => c.quick_service_id
                    ? { quick_service_id: c.quick_service_id, qty: c.qty, price: c.price }
                    : { name: c.name, price: c.price, qty: c.qty });
                const { ok, data } = await v2QsFetch('/bamboo/api/pos/quick-services/sell', 'POST', {
                    target: 'table',
                    table_id: qsState.selectedTableId,
                    client_ref: qsState.clientRef,
                    expected_total: v2QsTotalAmount(),
                    items,
                });
                if (!ok || !data?.ok) {
                    v2Toast(data?.message || 'Không cộng được vào bàn');
                    return;
                }
                v2CloseSheet('quickServiceTableSheet');
                v2CloseSheet('quickServicesSheet');
                v2Toast(data.proforma_printed ? 'Bàn đã in tạm tính, nhớ in lại' : (data.message || 'Đã cộng vào bàn!'));
                await v2SyncNow();
                if (qsState.contextTableId) v2SwitchOrderTab('ordered');
            } finally {
                qsState.submitting = false;
            }
        }

        function v2QsOpenPaySheet() {
            qsState.payMethod = null;
            document.getElementById('v2QsPayItemsSub').textContent = `Khách lẻ · ${v2QsSummaryText()}`;
            document.getElementById('v2QsPayTotal').textContent = v2MoneyFull(v2QsTotalAmount());
            document.querySelectorAll('#v2QsPayMethods .ag-pay-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('v2QsCashBox').classList.add('d-none');
            document.getElementById('v2QsCashInput').value = '';
            document.getElementById('v2QsChangeDue').textContent = '0 ₫';
            ['v2QsPayNoPrintBtn', 'v2QsPayPrintBtn'].forEach(id => {
                const b = document.getElementById(id);
                b.disabled = true;
                b.classList.add('is-disabled');
            });
            v2OpenSheet('quickServicePaySheet');
        }

        function v2QsSelectPayMethod(m) {
            qsState.payMethod = m;
            document.querySelectorAll('#v2QsPayMethods .ag-pay-btn').forEach(b => {
                b.classList.toggle('active', b.getAttribute('data-m') === m);
            });
            const cashBox = document.getElementById('v2QsCashBox');
            if (m === 'cash') {
                cashBox.classList.remove('d-none');
                document.getElementById('v2QsCashInput').value = String(Math.round(v2QsTotalAmount()));
                v2QsCalcChange();
            } else {
                cashBox.classList.add('d-none');
            }
            ['v2QsPayNoPrintBtn', 'v2QsPayPrintBtn'].forEach(id => {
                const b = document.getElementById(id);
                b.disabled = false;
                b.classList.remove('is-disabled');
            });
        }

        function v2QsCalcChange() {
            const tot = v2QsTotalAmount();
            const got = Number(document.getElementById('v2QsCashInput').value || 0);
            document.getElementById('v2QsChangeDue').textContent = v2MoneyFull(Math.max(0, got - tot));
        }

        async function v2QsSubmitWalkIn(printReceipt) {
            if (qsState.submitting || !qsState.payMethod || qsState.cart.length === 0) return;
            qsState.submitting = true;
            try {
                const items = qsState.cart.map(c => c.quick_service_id
                    ? { quick_service_id: c.quick_service_id, qty: c.qty, price: c.price }
                    : { name: c.name, price: c.price, qty: c.qty });
                const cashVal = qsState.payMethod === 'cash' ? Number(document.getElementById('v2QsCashInput').value || v2QsTotalAmount()) : null;
                const { ok, data } = await v2QsFetch('/bamboo/api/pos/quick-services/sell', 'POST', {
                    target: 'walk_in',
                    payment_method: qsState.payMethod,
                    cash_received: cashVal,
                    print_receipt: !!printReceipt,
                    lang: 'vi',
                    client_ref: qsState.clientRef,
                    expected_total: v2QsTotalAmount(),
                    items,
                });
                if (!ok || !data?.ok) {
                    v2Toast(data?.message || 'Thu tiền dịch vụ thất bại');
                    return;
                }
                v2CloseSheet('quickServicePaySheet');
                v2CloseSheet('quickServicesSheet');
                if (!printReceipt && data.session_id) {
                    v2ShowClosedNoPrintBar({
                        session_id: data.session_id,
                        table_name: 'Khách lẻ',
                        walk_in: true,
                        amount: data.total_amount,
                        payment_method: qsState.payMethod === 'cash' ? 'cod' : qsState.payMethod,
                        lang: 'vi',
                    });
                } else {
                    v2Toast(data.message || 'Đã thu & gửi in bill Khách lẻ!');
                }
                v2SyncNow();
            } finally {
                qsState.submitting = false;
            }
        }
    </script>
</body>
</html>
