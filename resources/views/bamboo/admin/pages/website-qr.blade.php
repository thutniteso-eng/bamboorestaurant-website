@extends('bamboo.admin.layouts.master')

@section('content')
@php
    $wqActiveIds = collect($activeTableSessionIds ?? [])->map(fn ($id) => (int) $id)->all();

    $wqTables = collect($tables ?? [])->map(fn ($t) => [
        'id' => (int) $t->id,
        'name' => (string) ($t->name ?? ''),
        'table_code' => (string) ($t->table_code ?? ''),
        'qr_token' => (string) ($t->qr_token ?? ''),
        'zone_code' => (($t->zone_code ?? '') === 'indoor') ? 'indoor' : 'beach',
        'zone_name' => (string) ($t->zone_name ?? ((($t->zone_code ?? '') === 'indoor') ? 'Trong nhà' : 'Bãi cát')),
        'min_capacity' => (int) ($t->min_capacity ?? 2),
        'max_capacity' => (int) ($t->max_capacity ?? 4),
        'is_enabled' => (int) ($t->is_enabled ?? 1),
        'has_active_session' => in_array((int) $t->id, $wqActiveIds, true),
    ])->values();

    // NEVER serialize wifi password into HTML!
    $wqWifis = collect($wifiNetworks ?? [])->map(fn ($w) => [
        'id' => (int) $w->id,
        'name' => (string) ($w->name ?? ''),
        'ssid' => (string) ($w->ssid ?? ''),
        'security_type' => strtoupper((string) ($w->security_type ?? 'WPA')),
        'location' => (string) ($w->location ?? ''),
        'is_active' => (int) ($w->is_active ?? 1),
        'is_staff' => (int) ($w->is_staff ?? 0),
        'notes' => (string) ($w->notes ?? ''),
    ])->values();

    $wqGallery = collect($galleryItems ?? [])->map(fn ($g, $i) => [
        'id' => (string) ($g['id'] ?? ('gal-' . ($i + 1))),
        'image_url' => (string) ($g['image_url'] ?? '/images/bamboo/hero-bg.jpg'),
        'tag_en' => (string) ($g['tag_en'] ?? 'Bamboo Space'),
        'tag_vi' => (string) ($g['tag_vi'] ?? 'Không gian Bamboo'),
        'title_en' => (string) ($g['title_en'] ?? ''),
        'title_vi' => (string) ($g['title_vi'] ?? ''),
        'desc_en' => (string) ($g['desc_en'] ?? ''),
        'desc_vi' => (string) ($g['desc_vi'] ?? ''),
    ])->values();

    $rawBankAcc = preg_replace('/[^a-zA-Z0-9]/', '', (string) ($cms['bank_account'] ?? ''));
    $bankMasked = strlen($rawBankAcc) >= 4 ? ('•••• ' . substr($rawBankAcc, -4)) : '••••';
    $tgConnected = trim((string) ($cms['telegram_bot_token'] ?? '')) !== ''
        && trim((string) ($cms['telegram_chat_id'] ?? '')) !== '';

    // NEVER serialize bank_account, telegram_bot_token, telegram_chat_id, or wifi_password into HTML!
    $wqShop = [
        'restaurant_phone' => (string) ($cms['restaurant_phone'] ?? '+84 989 259 626'),
        'restaurant_whatsapp' => (string) ($cms['restaurant_whatsapp'] ?? '+84 989 259 626'),
        'zalo_link' => (string) ($cms['zalo_link'] ?? 'https://zalo.me/0989259626'),
        'restaurant_email' => (string) ($cms['restaurant_email'] ?? 'bamboorestaurant.vn@gmail.com'),
        'google_maps_directions_url' => (string) ($cms['google_maps_directions_url'] ?? ''),
        'bank_short_name' => (string) ($cms['bank_short_name'] ?? 'ICB'),
        'bank_holder' => (string) ($cms['bank_holder'] ?? 'TA NGOC THU'),
        'bank_account_masked' => $bankMasked,
        'telegram_connected' => $tgConnected,
    ];

    $wqLockedPins = !empty($isOwnerSuperUser) ? collect($lockedPinUsers ?? [])->values()->all() : [];
    $wqSitePlaces = \App\Http\Controllers\Bamboo\BambooSystemController::sitePhotoPlaces();
    $wqSitePhotos = app(\App\Http\Controllers\Bamboo\BambooSystemController::class)->getSitePhotos($cms)['active'];
    $wqInitialTab = in_array(($initialTab ?? 'ban'), ['ban', 'wifi', 'anh', 'quan'], true) ? $initialTab : 'ban';
    $wqJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
@endphp

<script src="/js/qrcode-generator.min.js"></script>

<style>
.wq { --ink:#1C2B2F; --mut:#5B6B70; --teal:#0E7C86; --line:#EFEAE1; --bd:#DCD6CB; font-family:'Be Vietnam Pro',system-ui,sans-serif; color:var(--ink); }
.wq *, .wq *::before { box-sizing:border-box; }
.wq button { font-family:inherit; color:inherit; cursor:pointer; }
.wq button:disabled { opacity:.55; cursor:default; }
.wq button:focus-visible, .wq input:focus-visible, .wq select:focus-visible, .wq textarea:focus-visible { outline:3px solid #8CCBD1; outline-offset:1px; }
.wq [hidden] { display:none !important; }
.wq-page { background:#F7F4EE; min-height:100vh; margin:-.65rem -.55rem 0; padding:0 0 96px; }
.wq-head { padding:12px 16px 0; display:flex; align-items:center; gap:10px; }
.wq-head-t { flex:1 1 auto; min-width:0; }
.wq h1 { margin:0; font-size:20px; font-weight:700; line-height:1.25; }
.wq-btn { min-height:44px; padding:0 14px; border-radius:12px; border:1px solid var(--bd); background:#fff; font-weight:600; font-size:14px; white-space:nowrap; display:inline-flex; align-items:center; justify-content:center; gap:6px; flex:none; text-decoration:none; color:var(--ink); }
.wq .wq-btn-teal { background:var(--teal); border-color:var(--teal); color:#fff; }
.wq .wq-btn-red { color:#B42318; border-color:#F0B8B2; background:#fff; }
.wq .wq-pri { min-height:50px; padding:0 16px; border-radius:14px; border:0; background:var(--teal); color:#fff; font-weight:700; font-size:15px; display:flex; align-items:center; justify-content:center; width:100%; }
.wq-menu-btn { width:44px; padding:0; }
.wq-tabs { padding:0 16px; display:flex; border-bottom:1px solid #E6E1D8; overflow-x:auto; scrollbar-width:none; }
.wq-tabs::-webkit-scrollbar { display:none; }
.wq .wq-tab { min-height:44px; padding:0 14px; border:0; background:transparent; font-size:15px; color:var(--mut); border-bottom:3px solid transparent; white-space:nowrap; flex:none; }
.wq .wq-tab[aria-selected="true"] { font-weight:700; color:var(--teal); border-bottom-color:var(--teal); }
.wq-body { padding:12px 16px 24px; }
.wq-stack { display:flex; flex-direction:column; gap:12px; min-width:0; }
.wq-chips { display:flex; gap:8px; overflow-x:auto; padding:2px 0; scrollbar-width:none; }
.wq-chips::-webkit-scrollbar { display:none; }
.wq-chip { flex:none; min-height:44px; padding:0 16px; border-radius:22px; border:1px solid var(--bd); background:#fff; font-size:13px; font-weight:500; white-space:nowrap; }
.wq .wq-chip[aria-pressed="true"] { background:var(--ink); border-color:var(--ink); color:#fff; font-weight:600; }
.wq-subbar { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.wq-subbar-count { font-size:18px; font-weight:700; line-height:1.2; }
.wq-subbar-lbl { font-size:12px; color:var(--mut); }
.wq-sec-h { display:flex; justify-content:space-between; align-items:center; font-size:14px; font-weight:700; margin-top:4px; }
.wq-sec-h span { font-size:13px; font-weight:500; color:var(--mut); }
.wq-card { background:#fff; border-radius:16px; padding:4px 14px; }
.wq-note { background:#FEF3C7; border:1px solid #F3D29B; border-radius:14px; padding:10px 14px; color:#6B3A00; font-size:13px; line-height:1.45; }
.wq-badge-busy { display:inline-block; background:#FEF3C7; color:#92400E; font-size:12px; font-weight:600; padding:2px 8px; border-radius:8px; margin-left:6px; }
.wq-tbl-row { display:flex; align-items:center; gap:10px; min-height:60px; padding:8px 0; border-bottom:1px solid var(--line); }
.wq-tbl-row:last-child { border-bottom:0; }
.wq-tbl-row.off { opacity:.62; }
.wq-tbl-main { flex:1 1 auto; min-width:0; border:0; background:transparent; text-align:left; padding:4px 0; min-height:44px; }
.wq-tbl-name { font-size:15px; font-weight:700; display:flex; align-items:center; flex-wrap:wrap; }
.wq-tbl-sub { font-size:13px; color:var(--mut); margin-top:2px; }
.wq-sw { position:relative; display:inline-flex; align-items:center; justify-content:center; min-width:52px; min-height:44px; flex:none; }
.wq-sw input { position:absolute; opacity:0; width:52px; height:44px; margin:0; cursor:pointer; }
.wq-sw-track { width:48px; height:28px; border-radius:99px; background:#D5CFC4; position:relative; transition:background .15s; pointer-events:none; }
.wq-sw-track::after { content:''; position:absolute; top:3px; left:3px; width:22px; height:22px; border-radius:50%; background:#fff; box-shadow:0 1px 3px rgba(0,0,0,.2); transition:transform .15s; }
.wq-sw input:checked + .wq-sw-track { background:var(--teal); }
.wq-sw input:checked + .wq-sw-track::after { transform:translateX(20px); }

/* Desktop 2-col layout for Bàn & QR */
.wq-desk-grid { display:none; }
.wq-desk-panel { display:none; }
@media (min-width:900px) {
    .wq-mob-list { display:none; }
    .wq-ban-cols { display:grid; grid-template-columns:minmax(0,1fr) 360px; gap:16px; align-items:start; }
    .wq-desk-grid { display:flex; flex-direction:column; gap:14px; }
    .wq-tile-grid { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:10px; }
    .wq-tile { background:#fff; border:1.5px solid transparent; border-radius:14px; padding:10px 12px; text-align:left; min-height:74px; display:flex; flex-direction:column; justify-content:space-between; cursor:pointer; }
    .wq-tile.sel { border-color:var(--teal); background:#F5FBFC; }
    .wq-tile.off { opacity:.55; }
    .wq-tile-top { display:flex; justify-content:space-between; align-items:center; gap:6px; }
    .wq-tile-name { font-size:15px; font-weight:700; }
    .wq-tile-sub { font-size:12px; color:var(--mut); margin-top:4px; }
    .wq-tile-busy { font-size:11.5px; font-weight:600; color:#92400E; margin-top:4px; }
    .wq-desk-panel { display:flex; flex-direction:column; gap:12px; background:#EFEAE1; border-radius:18px; padding:16px; position:sticky; top:12px; }
}

/* Wi-Fi cards */
.wq-wifi-card { background:#fff; border-radius:16px; padding:14px; display:flex; flex-direction:column; gap:10px; }
.wq-wifi-head { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.wq-wifi-pass-row { display:flex; justify-content:space-between; align-items:center; gap:10px; min-height:44px; }
.wq-wifi-actions { display:flex; gap:8px; }
.wq-wifi-actions .wq-btn { flex:1 1 0; }
.wq .wq-link-btn { border:0; background:transparent; color:var(--teal); font-weight:700; font-size:14px; min-height:44px; padding:0 8px; }

/* Gallery grid */
.wq-gal-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:12px; }
@media (min-width:900px) { .wq-gal-grid { grid-template-columns:repeat(3, minmax(0,1fr)); } }
.wq-gal-card { background:#fff; border-radius:16px; overflow:hidden; display:flex; flex-direction:column; }
.wq-gal-img { width:100%; height:130px; object-fit:cover; background:var(--line); display:block; }
.wq-gal-body { padding:10px 12px; display:flex; flex-direction:column; gap:4px; }
.wq-gal-title { font-size:14px; font-weight:700; line-height:1.3; }
.wq-gal-foot { display:flex; justify-content:space-between; align-items:center; margin-top:4px; }
.wq-crop-wrap { position:relative; width:100%; overflow:hidden; border-radius:14px; background:#1C2B2F; touch-action:none; cursor:grab; user-select:none; }
.wq-crop-wrap:active { cursor:grabbing; }
.wq-crop-wrap img { position:absolute; left:50%; top:50%; max-width:none; pointer-events:none; transform-origin:center center; }

/* Settings rows */
.wq-row { width:100%; min-height:52px; padding:8px 0; border:0; border-bottom:1px solid var(--line); background:transparent; font-size:14px; text-align:left; display:flex; justify-content:space-between; align-items:center; gap:12px; }
.wq-row:last-child { border-bottom:0; }
.wq-row-lbl { color:var(--mut); flex:none; }
.wq-row-val { font-weight:600; text-align:right; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:65%; }

/* Sheet / Modal */
.wq-backdrop { position:fixed; inset:0; background:rgba(16,40,26,.45); z-index:1060; display:flex; align-items:flex-end; justify-content:center; }
@media (min-width:720px) { .wq-backdrop { align-items:center; padding:16px; } }
.wq-sheet { background:#fff; width:100%; max-width:460px; max-height:90vh; overflow-y:auto; border-radius:22px 22px 0 0; padding:14px 18px 22px; display:flex; flex-direction:column; gap:12px; }
@media (min-width:720px) { .wq-sheet { border-radius:20px; } }
.wq-handle { width:40px; height:4px; border-radius:99px; background:#D5CFC4; margin:0 auto 2px; }
@media (min-width:720px) { .wq-handle { display:none; } }
.wq-field label { display:block; font-size:12px; font-weight:600; color:var(--mut); margin-bottom:4px; }
.wq-input { width:100%; min-height:44px; border-radius:12px; border:1px solid var(--bd); background:#fff; padding:8px 12px; font:400 15px 'Be Vietnam Pro',system-ui,sans-serif; color:var(--ink); }
.wq-seg { display:flex; background:#F1ECE3; border-radius:12px; padding:4px; gap:4px; }
.wq-seg button { flex:1 1 0; min-height:40px; border:0; border-radius:9px; background:transparent; font-weight:600; font-size:14px; color:var(--mut); }
.wq-seg button[aria-pressed="true"] { background:#fff; color:var(--ink); box-shadow:0 1px 3px rgba(0,0,0,.08); }
.wq-qr-preview { width:96px; height:96px; flex:none; background:#fff; border-radius:12px; padding:6px; border:1px solid var(--bd); display:flex; align-items:center; justify-content:center; }
.wq-qr-preview svg { width:84px; height:84px; display:block; }
.wq-toast { position:fixed; bottom:84px; left:50%; transform:translateX(-50%); background:#1C2B2F; color:#fff; padding:10px 16px; border-radius:12px; font-size:14px; font-weight:600; z-index:1090; box-shadow:0 6px 20px rgba(0,0,0,.22); max-width:92vw; text-align:center; }
</style>

<div class="wq wq-page" id="wqRoot">
    <div class="wq-head">
        <button type="button" class="wq-btn wq-menu-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar" aria-label="Mở menu">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="wq-head-t">
            <h1>Website &amp; QR</h1>
        </div>
        <div class="d-flex align-items-center gap-2" id="wqHeadActions"></div>
    </div>

    <div class="wq-tabs" role="tablist">
        <button type="button" class="wq-tab" data-wq-tab="ban" role="tab" aria-selected="{{ $wqInitialTab === 'ban' ? 'true' : 'false' }}" onclick="wqSwitchTab('ban')">Bàn &amp; QR</button>
        <button type="button" class="wq-tab" data-wq-tab="wifi" role="tab" aria-selected="{{ $wqInitialTab === 'wifi' ? 'true' : 'false' }}" onclick="wqSwitchTab('wifi')">Wi-Fi</button>
        <button type="button" class="wq-tab" data-wq-tab="anh" role="tab" aria-selected="{{ $wqInitialTab === 'anh' ? 'true' : 'false' }}" onclick="wqSwitchTab('anh')">Ảnh</button>
        <button type="button" class="wq-tab" data-wq-tab="quan" role="tab" aria-selected="{{ $wqInitialTab === 'quan' ? 'true' : 'false' }}" onclick="wqSwitchTab('quan')">Thông tin quán</button>
    </div>

    <div class="wq-body">
        <!-- TAB 1: BÀN & QR -->
        <section id="wqPanelBan" class="wq-stack" {{ $wqInitialTab === 'ban' ? '' : 'hidden' }}></section>

        <!-- TAB 2: WI-FI -->
        <section id="wqPanelWifi" class="wq-stack" {{ $wqInitialTab === 'wifi' ? '' : 'hidden' }}></section>

        <!-- TAB 3: ẢNH -->
        <section id="wqPanelAnh" class="wq-stack" {{ $wqInitialTab === 'anh' ? '' : 'hidden' }}></section>

        <!-- TAB 4: THÔNG TIN QUÁN -->
        <section id="wqPanelQuan" class="wq-stack" {{ $wqInitialTab === 'quan' ? '' : 'hidden' }}></section>
    </div>

    <!-- Bottom Sheet / Modal Container -->
    <div id="wqBackdrop" class="wq-backdrop" hidden onclick="if(event.target===this)wqCloseSheet()">
        <div class="wq-sheet" id="wqSheet" role="dialog" aria-modal="true"></div>
    </div>

    <div id="wqToast" class="wq-toast" hidden></div>
</div>

<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const INITIAL_TAB = @json($wqInitialTab, $wqJsonFlags);

    const state = {
        tab: INITIAL_TAB,
        anhSubTab: 'website',
        zoneFilter: 'all',
        selectedTableId: null,
        sortGalleryMode: false,
        revealedWifi: {},
        revealTimers: {},
        tables: @json($wqTables, $wqJsonFlags),
        wifis: @json($wqWifis, $wqJsonFlags),
        gallery: @json($wqGallery, $wqJsonFlags),
        sitePlaces: @json($wqSitePlaces, $wqJsonFlags),
        sitePhotos: @json($wqSitePhotos, $wqJsonFlags),
        shop: @json($wqShop, $wqJsonFlags),
        lockedPins: @json($wqLockedPins, $wqJsonFlags),
    };

    if (state.tables.length > 0) {
        state.selectedTableId = state.tables[0].id;
    }

    function tableLabel(name) {
        const s = String(name ?? '').trim();
        return /^bàn\b/i.test(s) ? s : ('Bàn ' + s);
    }

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function toast(msg) {
        const el = document.getElementById('wqToast');
        el.textContent = msg;
        el.hidden = false;
        clearTimeout(el._t);
        el._t = setTimeout(() => { el.hidden = true; }, 3200);
    }

    async function api(payload) {
        const token = localStorage.getItem('bamboo_pos_token') || '';
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF,
        };
        if (token) headers['X-Bamboo-Token'] = token;
        const res = await fetch('/admin/bamboo-cms/action', {
            method: 'POST',
            credentials: 'same-origin',
            headers,
            body: JSON.stringify(payload),
        });
        const data = await res.json().catch(() => ({ ok: false, message: 'Lỗi phản hồi máy chủ' }));
        if (!res.ok || data.ok === false) {
            throw new Error(data.message || ('HTTP ' + res.status));
        }
        return data;
    }

    function makeQrSvg(text) {
        if (typeof qrcode !== 'function') return '';
        const qr = qrcode(0, 'M');
        qr.addData(text);
        qr.make();
        return qr.createSvgTag({ scalable: true, margin: 1 });
    }

    function tableQrUrl(t) {
        return window.location.origin + '/t/' + t.table_code + '?token=' + t.qr_token;
    }

    window.wqCloseSheet = function () {
        document.getElementById('wqBackdrop').hidden = true;
        document.getElementById('wqSheet').innerHTML = '';
    };

    function openSheet(html) {
        document.getElementById('wqSheet').innerHTML = '<div class="wq-handle"></div>' + html;
        document.getElementById('wqBackdrop').hidden = false;
    }

    window.wqSwitchTab = function (tab) {
        state.tab = tab;
        document.querySelectorAll('.wq-tab').forEach((b) => {
            b.setAttribute('aria-selected', b.getAttribute('data-wq-tab') === tab ? 'true' : 'false');
        });
        ['ban', 'wifi', 'anh', 'quan'].forEach((k) => {
            const p = document.getElementById('wqPanel' + k.charAt(0).toUpperCase() + k.slice(1));
            if (p) p.hidden = k !== tab;
        });
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({ tab }, '', url.toString());
        renderHeaderActions();
        renderActiveTab();
    };

    function renderHeaderActions() {
        const box = document.getElementById('wqHeadActions');
        if (state.tab === 'ban') {
            box.innerHTML = `
                <button type="button" class="wq-btn d-none d-lg-inline-flex" onclick="wqOpenMultiPrintSheet()">In QR nhiều bàn</button>
                <button type="button" class="wq-btn wq-btn-teal" onclick="wqOpenAddTablesSheet()">+ Thêm bàn</button>
            `;
        } else if (state.tab === 'wifi') {
            box.innerHTML = `<button type="button" class="wq-btn wq-btn-teal" onclick="wqOpenWifiSheet(0)">+ Mạng</button>`;
        } else if (state.tab === 'anh') {
            box.innerHTML = state.anhSubTab === 'qr'
                ? `<button type="button" class="wq-btn wq-btn-teal" onclick="wqOpenGallerySheet(-1)">+ Ảnh</button>`
                : '';
        } else {
            box.innerHTML = '';
        }
    }

    function renderActiveTab() {
        if (state.tab === 'ban') renderBanTab();
        else if (state.tab === 'wifi') renderWifiTab();
        else if (state.tab === 'anh') renderAnhTab();
        else renderQuanTab();
    }

    // ========================= TAB 1: BÀN & QR =========================
    function renderTableEditorBody(t, isSheet) {
        if (!t) return '<p class="text-muted mb-0">Chọn một bàn để sửa.</p>';
        const qrSvg = makeQrSvg(tableQrUrl(t));
        return `
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">${esc(t.name)}</h2>
                ${isSheet ? '<button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>' : ''}
            </div>
            <div class="d-flex gap-3 align-items-center">
                <div class="wq-qr-preview">${qrSvg}</div>
                <div class="d-flex flex-column gap-2 flex-grow-1">
                    <a class="wq-btn" href="/qr-tables?tables=${t.id}" target="_blank">In QR bàn này</a>
                    <a class="wq-btn" href="${esc(tableQrUrl(t))}" target="_blank">Xem như khách</a>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-7 wq-field">
                    <label>Tên bàn</label>
                    <input type="text" class="wq-input" id="wqEdTblName" value="${esc(t.name)}">
                </div>
                <div class="col-5 wq-field">
                    <label>Số khách</label>
                    <input type="number" class="wq-input" id="wqEdTblCap" min="1" max="50" value="${t.max_capacity}">
                </div>
            </div>
            <div class="wq-field">
                <label>Khu vực</label>
                <div class="wq-seg">
                    <button type="button" id="wqZoneIndoorBtn" aria-pressed="${t.zone_code === 'indoor' ? 'true' : 'false'}" onclick="wqPickEditZone('indoor')">Trong nhà</button>
                    <button type="button" id="wqZoneBeachBtn" aria-pressed="${t.zone_code === 'beach' ? 'true' : 'false'}" onclick="wqPickEditZone('beach')">Bãi cát</button>
                </div>
                <input type="hidden" id="wqEdTblZone" value="${t.zone_code}">
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div style="font-weight:700;font-size:14px;">Đang mở</div>
                    <div style="font-size:12px;color:var(--mut);">Tắt thì bàn ẩn khỏi POS, giữ lịch sử</div>
                </div>
                <label class="wq-sw">
                    <input type="checkbox" id="wqEdTblEnabled" ${t.is_enabled ? 'checked' : ''}>
                    <span class="wq-sw-track"></span>
                </label>
            </div>
            <div class="wq-note">Đổi tên bàn không làm hỏng QR đã in.</div>
            <button type="button" class="wq-pri" onclick="wqSaveTable(${t.id})">Lưu</button>
            <div class="d-flex gap-2">
                <button type="button" class="wq-btn wq-btn-red flex-fill" onclick="wqRegenTableQr(${t.id})">Tạo mã QR mới</button>
                <button type="button" class="wq-btn wq-btn-red flex-fill" onclick="wqDeleteTable(${t.id})">Xoá bàn</button>
            </div>
        `;
    }

    window.wqPickEditZone = function (z) {
        document.getElementById('wqEdTblZone').value = z;
        document.getElementById('wqZoneIndoorBtn').setAttribute('aria-pressed', z === 'indoor' ? 'true' : 'false');
        document.getElementById('wqZoneBeachBtn').setAttribute('aria-pressed', z === 'beach' ? 'true' : 'false');
    };

    function renderBanTab() {
        const panel = document.getElementById('wqPanelBan');
        const total = state.tables.length;
        const indoorAll = state.tables.filter(t => t.zone_code === 'indoor');
        const beachAll = state.tables.filter(t => t.zone_code === 'beach');
        const openCount = state.tables.filter(t => t.is_enabled).length;

        const zonesToShow = state.zoneFilter === 'all'
            ? [{ code: 'indoor', label: 'Trong nhà', items: indoorAll }, { code: 'beach', label: 'Bãi cát', items: beachAll }]
            : (state.zoneFilter === 'indoor'
                ? [{ code: 'indoor', label: 'Trong nhà', items: indoorAll }]
                : [{ code: 'beach', label: 'Bãi cát', items: beachAll }]);

        const selected = state.tables.find(t => t.id === state.selectedTableId) || state.tables[0] || null;
        if (selected) state.selectedTableId = selected.id;

        const mobSections = zonesToShow.map(z => {
            const zOpen = z.items.filter(t => t.is_enabled).length;
            const rows = z.items.map(t => `
                <div class="wq-tbl-row ${t.is_enabled ? '' : 'off'}">
                    <button type="button" class="wq-tbl-main" onclick="wqOpenTableSheet(${t.id})">
                        <div class="wq-tbl-name">
                            <span>${esc(t.name)}</span>
                            ${t.has_active_session ? '<span class="wq-badge-busy">Đang có khách</span>' : ''}
                        </div>
                        <div class="wq-tbl-sub">${t.max_capacity} khách${t.is_enabled ? '' : ' · đang tắt'}</div>
                    </button>
                    <a class="wq-btn" style="min-height:40px;padding:0 12px;" href="/qr-tables?tables=${t.id}" target="_blank">In QR</a>
                    <label class="wq-sw" title="Bật / Tắt bàn">
                        <input type="checkbox" ${t.is_enabled ? 'checked' : ''} onchange="wqToggleTable(${t.id}, this)">
                        <span class="wq-sw-track"></span>
                    </label>
                </div>
            `).join('');
            return `
                <div class="wq-sec-h">${z.label} <span>${zOpen}/${z.items.length} đang mở</span></div>
                <div class="wq-card">${rows || '<div class="py-3 text-muted small">Chưa có bàn</div>'}</div>
            `;
        }).join('');

        const deskSections = zonesToShow.map(z => {
            const zOpen = z.items.filter(t => t.is_enabled).length;
            const tiles = z.items.map(t => `
                <div class="wq-tile ${selected && selected.id === t.id ? 'sel' : ''} ${t.is_enabled ? '' : 'off'}" onclick="wqSelectDeskTable(${t.id})">
                    <div class="wq-tile-top">
                        <span class="wq-tile-name">${esc(t.name)}</span>
                        <label class="wq-sw" style="min-width:44px;min-height:32px;" onclick="event.stopPropagation()">
                            <input type="checkbox" ${t.is_enabled ? 'checked' : ''} onchange="wqToggleTable(${t.id}, this)">
                            <span class="wq-sw-track"></span>
                        </label>
                    </div>
                    <div class="wq-tile-sub">${t.max_capacity} khách${t.is_enabled ? '' : ' · đang tắt'}</div>
                    ${t.has_active_session ? '<div class="wq-tile-busy">Đang có khách</div>' : ''}
                </div>
            `).join('');
            return `
                <div class="wq-sec-h">${z.label} · ${zOpen}/${z.items.length} đang mở</div>
                <div class="wq-tile-grid">${tiles}</div>
            `;
        }).join('');

        panel.innerHTML = `
            <div class="wq-chips">
                <button type="button" class="wq-chip" aria-pressed="${state.zoneFilter === 'all'}" onclick="wqSetZoneFilter('all')">Tất cả · ${total}</button>
                <button type="button" class="wq-chip" aria-pressed="${state.zoneFilter === 'indoor'}" onclick="wqSetZoneFilter('indoor')">Trong nhà · ${indoorAll.length}</button>
                <button type="button" class="wq-chip" aria-pressed="${state.zoneFilter === 'beach'}" onclick="wqSetZoneFilter('beach')">Bãi cát · ${beachAll.length}</button>
            </div>
            <div class="wq-subbar">
                <div>
                    <div class="wq-subbar-lbl">Đang mở</div>
                    <div class="wq-subbar-count">${openCount} / ${total} bàn</div>
                </div>
                <button type="button" class="wq-btn d-lg-none" onclick="wqOpenMultiPrintSheet()">In QR nhiều bàn</button>
            </div>
            <div class="wq-mob-list wq-stack">${mobSections}</div>
            <div class="wq-ban-cols">
                <div class="wq-desk-grid">${deskSections}</div>
                <div class="wq-desk-panel">${renderTableEditorBody(selected, false)}</div>
            </div>
        `;
    }

    window.wqSetZoneFilter = function (z) { state.zoneFilter = z; renderBanTab(); };
    window.wqSelectDeskTable = function (id) { state.selectedTableId = id; renderBanTab(); };
    window.wqOpenTableSheet = function (id) {
        const t = state.tables.find(x => x.id === id);
        if (!t) return;
        openSheet('<div class="wq-stack">' + renderTableEditorBody(t, true) + '</div>');
    };

    window.wqToggleTable = async function (id, checkbox) {
        const next = checkbox.checked ? 1 : 0;
        try {
            const res = await api({ action: 'toggle_table_enabled', table_id: id, is_enabled: next });
            const t = state.tables.find(x => x.id === id);
            if (t) t.is_enabled = next;
            toast(res.message || 'Đã cập nhật');
            renderBanTab();
        } catch (e) {
            checkbox.checked = !next;
            toast(e.message);
        }
    };

    window.wqSaveTable = async function (id) {
        const name = document.getElementById('wqEdTblName').value.trim();
        const cap = parseInt(document.getElementById('wqEdTblCap').value, 10) || 4;
        const zoneCode = document.getElementById('wqEdTblZone').value;
        const isEnabled = document.getElementById('wqEdTblEnabled').checked ? 1 : 0;
        try {
            const res = await api({
                action: 'update_table_qr_info',
                table_id: id,
                name,
                zone_code: zoneCode,
                zone_name: zoneCode === 'indoor' ? 'Trong Nhà' : 'Bãi Cát',
                max_capacity: cap,
                is_enabled: isEnabled,
            });
            const t = state.tables.find(x => x.id === id);
            if (t) {
                t.name = name;
                t.max_capacity = cap;
                t.zone_code = zoneCode;
                t.zone_name = zoneCode === 'indoor' ? 'Trong Nhà' : 'Bãi Cát';
                t.is_enabled = isEnabled;
            }
            wqCloseSheet();
            renderBanTab();
            toast(res.message || 'Đã lưu bàn');
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqRegenTableQr = async function (id) {
        if (!confirm('QR đã in của bàn này sẽ không dùng được nữa. Tiếp tục?')) return;
        try {
            const res = await api({ action: 'regenerate_qr_token', table_id: id });
            const t = state.tables.find(x => x.id === id);
            if (t && res.new_token) t.qr_token = res.new_token;
            toast(res.message || 'Đã tạo mã QR mới');
            if (!document.getElementById('wqBackdrop').hidden) wqOpenTableSheet(id);
            else renderBanTab();
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqDeleteTable = async function (id) {
        const t = state.tables.find(x => x.id === id);
        if (!t) return;
        if (!confirm(`Xoá ${tableLabel(t.name)}?`)) return;
        try {
            const res = await api({ action: 'delete_table', table_id: id });
            state.tables = state.tables.filter(x => x.id !== id);
            if (state.selectedTableId === id) {
                state.selectedTableId = state.tables[0]?.id || null;
            }
            wqCloseSheet();
            renderBanTab();
            toast(res.message || 'Đã xoá bàn');
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqOpenAddTablesSheet = function () {
        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">Thêm bàn mới</h2>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <div class="wq-field">
                <label>Khu vực</label>
                <div class="wq-seg">
                    <button type="button" id="wqAddZIn" aria-pressed="false" onclick="wqPickAddZone('indoor')">Trong nhà</button>
                    <button type="button" id="wqAddZBe" aria-pressed="true" onclick="wqPickAddZone('beach')">Bãi cát</button>
                </div>
                <input type="hidden" id="wqAddZone" value="beach">
            </div>
            <div class="row g-2">
                <div class="col-6 wq-field">
                    <label>Số khách / bàn</label>
                    <input type="number" class="wq-input" id="wqAddCap" min="1" max="50" value="4">
                </div>
                <div class="col-6 wq-field">
                    <label>Số lượng (1–10)</label>
                    <input type="number" class="wq-input" id="wqAddCount" min="1" max="10" value="1">
                </div>
            </div>
            <button type="button" class="wq-pri" onclick="wqSubmitAddTables()">Tạo bàn</button>
        `);
    };

    window.wqPickAddZone = function (z) {
        document.getElementById('wqAddZone').value = z;
        document.getElementById('wqAddZIn').setAttribute('aria-pressed', z === 'indoor' ? 'true' : 'false');
        document.getElementById('wqAddZBe').setAttribute('aria-pressed', z === 'beach' ? 'true' : 'false');
    };

    window.wqSubmitAddTables = async function () {
        const zone_code = document.getElementById('wqAddZone').value;
        const max_capacity = parseInt(document.getElementById('wqAddCap').value, 10) || 4;
        const count = Math.max(1, Math.min(10, parseInt(document.getElementById('wqAddCount').value, 10) || 1));
        try {
            const res = await api({ action: 'add_tables_batch', zone_code, max_capacity, count });
            toast(res.message || 'Đã thêm bàn');
            wqCloseSheet();
            window.location.href = '/admin/bamboo/website-qr?tab=ban';
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqOpenMultiPrintSheet = function () {
        const checks = state.tables.map(t => `
            <label class="d-flex align-items-center gap-2 py-1" style="cursor:pointer;">
                <input type="checkbox" class="wq-mp-chk" value="${t.id}" ${t.is_enabled ? 'checked' : ''}>
                <span>${esc(t.name)} <small class="text-muted">(${esc(t.zone_name)}${t.is_enabled ? '' : ' · đang tắt'})</small></span>
            </label>
        `).join('');
        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">In QR nhiều bàn</h2>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="wq-btn" onclick="wqSelectPrintArea('all')">Tất cả</button>
                <button type="button" class="wq-btn" onclick="wqSelectPrintArea('indoor')">Trong nhà</button>
                <button type="button" class="wq-btn" onclick="wqSelectPrintArea('beach')">Bãi cát</button>
            </div>
            <div style="max-height:240px;overflow-y:auto;border:1px solid var(--line);border-radius:12px;padding:8px 12px;">
                ${checks}
            </div>
            <button type="button" class="wq-pri" onclick="wqGoMultiPrint()">Mở trang in (4 thẻ / A4)</button>
        `);
    };

    window.wqSelectPrintArea = function (area) {
        const chks = document.querySelectorAll('.wq-mp-chk');
        chks.forEach((c) => {
            const t = state.tables.find(x => x.id === parseInt(c.value, 10));
            c.checked = area === 'all' || (t && t.zone_code === area);
        });
    };

    window.wqGoMultiPrint = function () {
        const ids = [...document.querySelectorAll('.wq-mp-chk:checked')].map(c => c.value);
        if (ids.length === 0) { toast('Chọn ít nhất 1 bàn'); return; }
        window.open('/qr-tables?tables=' + ids.join(','), '_blank');
        wqCloseSheet();
    };

    // ========================= TAB 2: WI-FI =========================
    function renderWifiCard(w) {
        const revealed = state.revealedWifi[w.id];
        return `
            <div class="wq-wifi-card">
                <div class="wq-wifi-head">
                    <div>
                        <div style="font-size:15px;font-weight:700;">${esc(w.name)}</div>
                        <div style="font-size:13px;color:var(--mut);">${esc(w.ssid)}</div>
                    </div>
                    <label class="wq-sw">
                        <input type="checkbox" ${w.is_active ? 'checked' : ''} onchange="wqToggleWifi(${w.id}, this)">
                        <span class="wq-sw-track"></span>
                    </label>
                </div>
                <div class="wq-wifi-pass-row">
                    <div>
                        <span style="color:var(--mut);font-size:13px;">Mật khẩu</span>
                        <span style="font-weight:700;letter-spacing:${revealed !== undefined ? '0' : '2px'};margin-left:8px;">${revealed !== undefined ? esc(revealed || '(Trống)') : '••••••••'}</span>
                    </div>
                    <button type="button" class="wq-link-btn" onclick="wqRevealWifi(${w.id})">${revealed !== undefined ? 'Ẩn' : 'Hiện'}</button>
                </div>
                <div class="wq-wifi-actions">
                    ${w.is_staff ? '' : `<a class="wq-btn" href="/admin/wifi-qr-print/${w.id}" target="_blank">In thẻ QR</a>`}
                    <button type="button" class="wq-btn" onclick="wqOpenWifiSheet(${w.id})">Sửa</button>
                </div>
            </div>
        `;
    }

    function renderWifiTab() {
        const panel = document.getElementById('wqPanelWifi');
        const guests = state.wifis.filter(w => !w.is_staff);
        const staffs = state.wifis.filter(w => !!w.is_staff);
        panel.innerHTML = `
            <div class="wq-sec-h">Cho khách</div>
            ${guests.map(renderWifiCard).join('') || '<div class="wq-card py-3 text-muted small">Chưa có mạng cho khách</div>'}
            <div class="wq-sec-h mt-2">Chỉ nhân viên</div>
            ${staffs.map(renderWifiCard).join('') || '<div class="wq-card py-3 text-muted small">Chưa có mạng nhân viên</div>'}
            <div class="wq-note">Mạng nhân viên không bao giờ có trong thẻ in cho khách.</div>
        `;
    }

    window.wqRevealWifi = async function (id) {
        if (state.revealedWifi[id] !== undefined) {
            delete state.revealedWifi[id];
            clearTimeout(state.revealTimers[id]);
            renderWifiTab();
            return;
        }
        try {
            const res = await api({ action: 'reveal_wifi_password', id });
            state.revealedWifi[id] = res.password ?? '';
            renderWifiTab();
            clearTimeout(state.revealTimers[id]);
            state.revealTimers[id] = setTimeout(() => {
                delete state.revealedWifi[id];
                if (state.tab === 'wifi') renderWifiTab();
            }, 20000);
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqToggleWifi = async function (id, checkbox) {
        const next = checkbox.checked ? 1 : 0;
        try {
            const res = await api({ action: 'toggle_wifi_active', id, is_active: next });
            const w = state.wifis.find(x => x.id === id);
            if (w) w.is_active = next;
            toast(res.message || 'Đã cập nhật');
        } catch (e) {
            checkbox.checked = !next;
            toast(e.message);
        }
    };

    window.wqOpenWifiSheet = function (id) {
        const w = id > 0 ? state.wifis.find(x => x.id === id) : null;
        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">${w ? 'Sửa mạng Wi-Fi' : 'Thêm mạng Wi-Fi'}</h2>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <div class="wq-field">
                <label>Tên hiển thị</label>
                <input type="text" class="wq-input" id="wqWfName" value="${esc(w?.name || '')}" placeholder="VD: Khu bãi cát">
            </div>
            <div class="wq-field">
                <label>Tên mạng (SSID)</label>
                <input type="text" class="wq-input" id="wqWfSsid" value="${esc(w?.ssid || '')}" placeholder="VD: Bamboo Restaurant">
            </div>
            <div class="wq-field">
                <label>Mật khẩu ${w ? '(để trống nếu giữ nguyên)' : ''}</label>
                <input type="text" class="wq-input" id="wqWfPass" value="" placeholder="${w ? 'Nhập mật khẩu mới nếu cần đổi' : 'Nhập mật khẩu Wi-Fi'}">
            </div>
            <div class="wq-field">
                <label>Loại mạng</label>
                <div class="wq-seg">
                    <button type="button" id="wqWfGuestBtn" aria-pressed="${!w?.is_staff ? 'true' : 'false'}" onclick="wqPickWifiStaff(0)">Cho khách</button>
                    <button type="button" id="wqWfStaffBtn" aria-pressed="${w?.is_staff ? 'true' : 'false'}" onclick="wqPickWifiStaff(1)">Chỉ nhân viên</button>
                </div>
                <input type="hidden" id="wqWfIsStaff" value="${w?.is_staff ? 1 : 0}">
            </div>
            <div class="wq-field">
                <label>Bảo mật</label>
                <select class="wq-input" id="wqWfSec">
                    <option value="WPA" ${(w?.security_type || 'WPA') === 'WPA' ? 'selected' : ''}>WPA / WPA2 / WPA3</option>
                    <option value="WEP" ${w?.security_type === 'WEP' ? 'selected' : ''}>WEP</option>
                    <option value="NOPASS" ${w?.security_type === 'NOPASS' ? 'selected' : ''}>Không mật khẩu</option>
                </select>
            </div>
            <button type="button" class="wq-pri" onclick="wqSaveWifi(${w ? w.id : 0})">Lưu</button>
            ${w ? `<button type="button" class="wq-btn wq-btn-red" onclick="wqDeleteWifi(${w.id})">Xoá mạng</button>` : ''}
        `);
    };

    window.wqPickWifiStaff = function (v) {
        document.getElementById('wqWfIsStaff').value = v;
        document.getElementById('wqWfGuestBtn').setAttribute('aria-pressed', v === 0 ? 'true' : 'false');
        document.getElementById('wqWfStaffBtn').setAttribute('aria-pressed', v === 1 ? 'true' : 'false');
    };

    window.wqSaveWifi = async function (id) {
        const name = document.getElementById('wqWfName').value.trim();
        const ssid = document.getElementById('wqWfSsid').value.trim();
        const password = document.getElementById('wqWfPass').value;
        const is_staff = parseInt(document.getElementById('wqWfIsStaff').value, 10) || 0;
        const security_type = document.getElementById('wqWfSec').value;
        if (!name || !ssid) { toast('Nhập tên hiển thị và SSID'); return; }
        const existing = id > 0 ? state.wifis.find(x => x.id === id) : null;
        try {
            const res = await api({
                action: 'save_wifi_network',
                id,
                name,
                ssid,
                password,
                keep_password: id > 0 && password === '',
                security_type,
                is_staff,
                is_active: existing ? existing.is_active : 1,
            });
            toast(res.message || 'Đã lưu mạng Wi-Fi');
            wqCloseSheet();
            window.location.href = '/admin/bamboo/website-qr?tab=wifi';
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqDeleteWifi = async function (id) {
        if (!confirm('Xoá mạng Wi-Fi này?')) return;
        try {
            const res = await api({ action: 'delete_wifi_network', id });
            state.wifis = state.wifis.filter(x => x.id !== id);
            wqCloseSheet();
            renderWifiTab();
            toast(res.message || 'Đã xoá');
        } catch (e) {
            toast(e.message);
        }
    };

    // ========================= TAB 3: ẢNH =========================
    window.wqSwitchAnhSubTab = function (sub) {
        state.anhSubTab = sub === 'qr' ? 'qr' : 'website';
        renderHeaderActions();
        renderAnhTab();
    };

    function renderAnhTab() {
        const panel = document.getElementById('wqPanelAnh');
        const segHtml = `
            <div class="wq-seg" role="tablist" aria-label="Bộ ảnh">
                <button type="button" aria-pressed="${state.anhSubTab === 'website' ? 'true' : 'false'}" onclick="wqSwitchAnhSubTab('website')">Website chính</button>
                <button type="button" aria-pressed="${state.anhSubTab === 'qr' ? 'true' : 'false'}" onclick="wqSwitchAnhSubTab('qr')">Trang QR tại bàn</button>
            </div>
        `;

        if (state.anhSubTab === 'website') {
            const siteCards = state.sitePlaces.map((p) => {
                const active = state.sitePhotos && state.sitePhotos[p.key] ? state.sitePhotos[p.key] : null;
                const thumbUrl = active ? active.w640 : p.default_url;
                const isChanged = !!active;
                return `
                    <div class="wq-gal-card" data-site-place="${esc(p.key)}">
                        <img src="${esc(thumbUrl)}" alt="${esc(p.title_vi)}" class="wq-gal-img" onerror="this.src='${esc(p.default_url)}'">
                        <div class="wq-gal-body">
                            <div class="wq-gal-title">${esc(p.title_vi)}</div>
                            <div style="font-size:12px;color:var(--mut);">${esc(p.pages_vi)}</div>
                            <div class="wq-gal-foot">
                                <span style="font-size:12px;font-weight:600;color:${isChanged ? 'var(--teal)' : 'var(--mut)'};">${isChanged ? 'Đã đổi' : 'Ảnh gốc'}</span>
                                <button type="button" class="wq-link-btn" style="min-height:36px;" onclick="wqOpenSitePhotoSheet('${esc(p.key)}')">Đổi ảnh</button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            panel.innerHTML = `
                ${segHtml}
                <div class="wq-note">Đổi ảnh xong, website cập nhật trong khoảng 5 phút.</div>
                <div class="wq-gal-grid">${siteCards}</div>
            `;
            return;
        }

        const cards = state.gallery.map((g, idx) => `
            <div class="wq-gal-card">
                <img src="${esc(g.image_url)}" alt="${esc(g.title_vi || g.title_en)}" class="wq-gal-img" onerror="this.src='/images/bamboo/hero-bg.jpg'">
                <div class="wq-gal-body">
                    <div class="wq-gal-title">${esc(g.title_vi || g.title_en || 'Ảnh ' + (idx + 1))}</div>
                    <div class="wq-gal-foot">
                        <span style="font-size:12px;color:var(--mut);">Ảnh ${idx + 1}</span>
                        <div class="d-flex align-items-center gap-1">
                            ${state.sortGalleryMode ? `
                                <button type="button" class="wq-btn" style="min-height:36px;padding:0 8px;" ${idx === 0 ? 'disabled' : ''} onclick="wqMoveGallery(${idx}, -1)">↑</button>
                                <button type="button" class="wq-btn" style="min-height:36px;padding:0 8px;" ${idx === state.gallery.length - 1 ? 'disabled' : ''} onclick="wqMoveGallery(${idx}, 1)">↓</button>
                            ` : `<button type="button" class="wq-link-btn" style="min-height:36px;" onclick="wqOpenGallerySheet(${idx})">Sửa</button>`}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        panel.innerHTML = `
            ${segHtml}
            <div class="wq-note">Ảnh ở đây hiện cho khách quét QR tại bàn. Website chính dùng bộ ảnh riêng.</div>
            <div class="d-flex justify-content-between align-items-center">
                <span style="font-size:14px;color:var(--mut);">${state.gallery.length} ảnh</span>
                <button type="button" class="wq-link-btn" onclick="wqToggleSortGallery()">${state.sortGalleryMode ? 'Xong' : 'Sắp xếp'}</button>
            </div>
            <div class="wq-gal-grid">${cards}</div>
        `;
    }

    let cropState = null;

    function applyCropTransform() {
        if (!cropState) return;
        const imgEl = document.getElementById('wqCropImg');
        const box = document.getElementById('wqCropBox');
        if (!imgEl || !box || !imgEl.naturalWidth) return;
        const bw = box.clientWidth;
        const bh = box.clientHeight;
        const baseScale = Math.max(bw / imgEl.naturalWidth, bh / imgEl.naturalHeight);
        const scale = baseScale * cropState.zoom;
        const dispW = imgEl.naturalWidth * scale;
        const dispH = imgEl.naturalHeight * scale;
        const maxPanX = Math.max(0, (dispW - bw) / 2);
        const maxPanY = Math.max(0, (dispH - bh) / 2);
        cropState.panX = Math.max(-maxPanX, Math.min(maxPanX, cropState.panX));
        cropState.panY = Math.max(-maxPanY, Math.min(maxPanY, cropState.panY));
        imgEl.style.width = dispW + 'px';
        imgEl.style.height = dispH + 'px';
        imgEl.style.transform = `translate(calc(-50% + ${cropState.panX}px), calc(-50% + ${cropState.panY}px))`;
    }

    function computeCropSourceRect(imgEl, place) {
        const box = document.getElementById('wqCropBox');
        const bw = box ? Math.max(1, box.clientWidth) : 320;
        const bh = bw * place.aspect_h / place.aspect_w;
        const baseScale = Math.max(bw / imgEl.naturalWidth, bh / imgEl.naturalHeight);
        const scale = baseScale * (cropState ? cropState.zoom : 1);
        const panX = cropState ? cropState.panX : 0;
        const panY = cropState ? cropState.panY : 0;
        const dispW = imgEl.naturalWidth * scale;
        const dispH = imgEl.naturalHeight * scale;
        const leftPx = (bw - dispW) / 2 + panX;
        const topPx = (bh - dispH) / 2 + panY;
        const sw = Math.min(imgEl.naturalWidth, bw / scale);
        const sh = sw * place.aspect_h / place.aspect_w;
        const sx = Math.max(0, Math.min(imgEl.naturalWidth - sw, -leftPx / scale));
        const sy = Math.max(0, Math.min(imgEl.naturalHeight - sh, -topPx / scale));
        return { sx, sy, sw, sh };
    }

    function updateCropControlsAndWarning() {
        if (!cropState) return;
        const place = state.sitePlaces.find(p => p.key === cropState.key);
        const imgEl = document.getElementById('wqCropImg');
        const warnEl = document.getElementById('wqCropSmallWarn');
        const btn = document.getElementById('wqSiteSaveBtn');
        const hasExisting = !!(state.sitePhotos && state.sitePhotos[cropState.key]);
        if (btn) {
            if (cropState.hasNewFile) {
                btn.disabled = false;
                btn.textContent = 'Đưa lên website';
            } else if (hasExisting) {
                btn.disabled = false;
                btn.textContent = 'Lưu mô tả tiếng Anh';
            } else {
                btn.disabled = true;
                btn.textContent = 'Chọn ảnh mới trước';
            }
        }
        if (warnEl && place && imgEl && imgEl.naturalWidth && cropState.hasNewFile) {
            const { sw } = computeCropSourceRect(imgEl, place);
            warnEl.hidden = sw >= 1280;
        } else if (warnEl) {
            warnEl.hidden = true;
        }
    }

    function encodeSitePhotoSizes(imgEl, place) {
        const { sx, sy, sw, sh } = computeCropSourceRect(imgEl, place);
        const out = {};
        for (const w of [640, 1280, 1920]) {
            const h = Math.round(w * place.aspect_h / place.aspect_w);
            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            canvas.getContext('2d').drawImage(imgEl, sx, sy, sw, sh, 0, 0, w, h);
            let dataUrl = canvas.toDataURL('image/webp', 0.85);
            if (!dataUrl.startsWith('data:image/webp')) {
                dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            }
            out[String(w)] = dataUrl;
        }
        return out;
    }

    window.wqOpenSitePhotoSheet = function (key) {
        const place = state.sitePlaces.find(p => p.key === key);
        if (!place) return;
        const active = state.sitePhotos && state.sitePhotos[key] ? state.sitePhotos[key] : null;
        const currentUrl = active ? active.w1280 : place.default_url;
        const currentAlt = active && active.alt_en ? active.alt_en : place.default_alt_en;
        cropState = { key, panX: 0, panY: 0, zoom: 1, hasNewFile: false, dragging: false, startX: 0, startY: 0, origPanX: 0, origPanY: 0 };

        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 style="margin:0;font-size:18px;font-weight:700;">${esc(place.title_vi)}</h2>
                    <div style="font-size:12px;color:var(--mut);">${esc(place.pages_vi)} · ${esc(place.aspect_label)}</div>
                </div>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <div id="wqCropBox" class="wq-crop-wrap" style="width:min(100%, calc(260px * ${place.aspect_w} / ${place.aspect_h}));aspect-ratio:${place.aspect_w} / ${place.aspect_h};margin:0 auto;">
                <img id="wqCropImg" src="${esc(currentUrl)}" alt="${esc(place.title_vi)}" onload="wqCropImgReady()">
            </div>
            <div style="font-size:12px;color:var(--mut);text-align:center;">Kéo ảnh để chọn phần hiện trên website.</div>
            <div id="wqCropSmallWarn" class="wq-note" hidden>Ảnh hơi nhỏ, có thể bị mờ</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <label class="wq-btn" style="margin:0;">
                    Chọn ảnh khác
                    <input type="file" accept="image/jpeg,image/png,image/webp" hidden onchange="wqPickSitePhotoFile(this)">
                </label>
                <button type="button" class="wq-btn" onclick="wqResetSitePhoto('${esc(place.key)}')">Dùng lại ảnh gốc</button>
            </div>
            <div class="wq-field">
                <label>Thu phóng khung cắt</label>
                <input type="range" min="1" max="2.4" step="0.05" value="1" style="width:100%;" oninput="wqSetCropZoom(this.value)">
            </div>
            <div class="wq-field">
                <label>Mô tả ảnh bằng tiếng Anh (cho Google)</label>
                <input type="text" class="wq-input" id="wqSiteAltEn" value="${esc(currentAlt)}">
            </div>
            <button type="button" class="wq-pri" id="wqSiteSaveBtn" ${active ? '' : 'disabled'} onclick="wqSaveSitePhoto('${esc(place.key)}')">${active ? 'Lưu mô tả tiếng Anh' : 'Chọn ảnh mới trước'}</button>
        `);

        const box = document.getElementById('wqCropBox');
        const cropImgEl = document.getElementById('wqCropImg');
        if (cropImgEl && cropImgEl.complete && cropImgEl.naturalWidth) {
            wqCropImgReady();
        }
        if (box) {
            box.addEventListener('pointerdown', (e) => {
                if (!cropState) return;
                cropState.dragging = true;
                cropState.startX = e.clientX;
                cropState.startY = e.clientY;
                cropState.origPanX = cropState.panX;
                cropState.origPanY = cropState.panY;
                box.setPointerCapture(e.pointerId);
            });
            box.addEventListener('pointermove', (e) => {
                if (!cropState || !cropState.dragging) return;
                cropState.panX = cropState.origPanX + (e.clientX - cropState.startX);
                cropState.panY = cropState.origPanY + (e.clientY - cropState.startY);
                applyCropTransform();
            });
            const endDrag = () => { if (cropState) cropState.dragging = false; };
            box.addEventListener('pointerup', endDrag);
            box.addEventListener('pointercancel', endDrag);
        }
    };

    window.wqCropImgReady = function () {
        applyCropTransform();
        updateCropControlsAndWarning();
    };

    window.wqSetCropZoom = function (val) {
        if (!cropState) return;
        cropState.zoom = Math.max(1, Math.min(2.5, parseFloat(val) || 1));
        applyCropTransform();
        updateCropControlsAndWarning();
    };

    window.wqPickSitePhotoFile = function (input) {
        if (!input.files || !input.files[0]) return;
        const f = input.files[0];
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) {
            toast('Chỉ chọn ảnh JPG, PNG hoặc WebP');
            return;
        }
        const reader = new FileReader();
        reader.onerror = () => toast('Không đọc được tệp ảnh');
        reader.onload = () => {
            const imgEl = document.getElementById('wqCropImg');
            if (!imgEl || !cropState) return;
            cropState.panX = 0;
            cropState.panY = 0;
            cropState.hasNewFile = true;
            imgEl.src = reader.result;
        };
        reader.readAsDataURL(f);
    };

    window.wqSaveSitePhoto = async function (key) {
        const place = state.sitePlaces.find(p => p.key === key);
        const imgEl = document.getElementById('wqCropImg');
        const hasExisting = !!(state.sitePhotos && state.sitePhotos[key]);
        if (!place || (!cropState?.hasNewFile && !hasExisting)) {
            toast('Chọn ảnh mới trước');
            return;
        }
        const btn = document.getElementById('wqSiteSaveBtn');
        const snapshot = JSON.parse(JSON.stringify(state.sitePhotos || {}));
        if (btn) btn.disabled = true;
        try {
            const alt_en = (document.getElementById('wqSiteAltEn')?.value || '').trim() || place.default_alt_en;
            const payload = { action: 'save_site_photo', place_key: key, alt_en };
            if (cropState?.hasNewFile) {
                if (!imgEl || !imgEl.naturalWidth) {
                    toast('Ảnh chưa sẵn sàng');
                    return;
                }
                toast('Đang tạo 3 kích thước WebP & tải lên...');
                payload.images = encodeSitePhotoSizes(imgEl, place);
            } else {
                toast('Đang lưu mô tả tiếng Anh...');
            }
            const res = await api(payload);
            state.sitePhotos = state.sitePhotos || {};
            state.sitePhotos[key] = res.entry;
            wqCloseSheet();
            renderAnhTab();
            toast(res.message || 'Đã đưa ảnh mới lên website!');
        } catch (e) {
            state.sitePhotos = snapshot;
            renderAnhTab();
            toast(e.message);
        } finally {
            if (btn) btn.disabled = false;
        }
    };

    window.wqResetSitePhoto = async function (key) {
        const snapshot = JSON.parse(JSON.stringify(state.sitePhotos || {}));
        try {
            const res = await api({ action: 'reset_site_photo', place_key: key });
            if (state.sitePhotos) delete state.sitePhotos[key];
            wqCloseSheet();
            renderAnhTab();
            toast(res.message || 'Đã khôi phục ảnh gốc!');
        } catch (e) {
            state.sitePhotos = snapshot;
            renderAnhTab();
            toast(e.message);
        }
    };

    window.wqToggleSortGallery = function () {
        state.sortGalleryMode = !state.sortGalleryMode;
        renderAnhTab();
    };

    async function persistGallery() {
        await api({ action: 'save_gallery_items', items: state.gallery });
    }

    window.wqMoveGallery = async function (idx, delta) {
        const target = idx + delta;
        if (target < 0 || target >= state.gallery.length) return;
        const snapshot = state.gallery.map(x => ({ ...x }));
        const tmp = state.gallery[idx];
        state.gallery[idx] = state.gallery[target];
        state.gallery[target] = tmp;
        renderAnhTab();
        try {
            await persistGallery();
            toast('Đã lưu thứ tự ảnh');
        } catch (e) {
            state.gallery = snapshot;
            renderAnhTab();
            toast(e.message);
        }
    };

    function shrinkImageDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onerror = () => reject(new Error('Không đọc được tệp ảnh'));
            reader.onload = () => {
                const img = new Image();
                img.onerror = () => reject(new Error('Tệp không phải ảnh hợp lệ'));
                img.onload = () => {
                    const maxDim = 1600;
                    let w = img.naturalWidth || img.width;
                    let h = img.naturalHeight || img.height;
                    if (w > maxDim || h > maxDim) {
                        const scale = Math.min(maxDim / w, maxDim / h);
                        w = Math.round(w * scale);
                        h = Math.round(h * scale);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    let dataUrl = canvas.toDataURL('image/webp', 0.85);
                    let ext = 'webp';
                    if (!dataUrl.startsWith('data:image/webp')) {
                        dataUrl = canvas.toDataURL('image/jpeg', 0.85);
                        ext = 'jpg';
                    }
                    resolve({ dataUrl, ext });
                };
                img.src = reader.result;
            };
            reader.readAsDataURL(file);
        });
    }

    window.wqOpenGallerySheet = function (idx) {
        const isNew = idx < 0;
        const uniqueId = 'gal-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 6);
        const g = isNew ? {
            id: uniqueId,
            image_url: '',
            tag_en: 'Bamboo Space',
            tag_vi: 'Không gian Bamboo',
            title_en: '',
            title_vi: '',
            desc_en: '',
            desc_vi: '',
        } : state.gallery[idx];

        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">${isNew ? 'Thêm ảnh' : 'Sửa ảnh'}</h2>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <img id="wqGalPreview" src="${esc(g.image_url || '/images/bamboo/hero-bg.jpg')}" style="width:100%;height:170px;object-fit:cover;border-radius:14px;background:var(--line);${g.image_url ? '' : 'opacity:0.35;'}">
            <label class="wq-btn" style="width:100%;">
                Chọn ảnh (JPG/PNG/WebP, tự thu nhỏ ≤ 1600px)
                <input type="file" accept="image/jpeg,image/png,image/webp" hidden onchange="wqUploadGalleryFile(this)">
            </label>
            <input type="hidden" id="wqGalUrl" value="${esc(g.image_url)}">
            <input type="hidden" id="wqGalId" value="${esc(g.id)}">
            <div class="wq-field"><label>Tiêu đề (Tiếng Việt)</label><input type="text" class="wq-input" id="wqGalTitleVi" value="${esc(g.title_vi)}"></div>
            <div class="wq-field"><label>Tiêu đề (Tiếng Anh)</label><input type="text" class="wq-input" id="wqGalTitleEn" value="${esc(g.title_en)}"></div>
            <div class="wq-field"><label>Mô tả (Tiếng Việt)</label><textarea class="wq-input" rows="2" id="wqGalDescVi">${esc(g.desc_vi)}</textarea></div>
            <div class="wq-field"><label>Mô tả (Tiếng Anh)</label><textarea class="wq-input" rows="2" id="wqGalDescEn">${esc(g.desc_en)}</textarea></div>
            <button type="button" class="wq-pri" onclick="wqSaveGalleryItem(${idx})">Lưu</button>
            ${!isNew ? `<button type="button" class="wq-btn wq-btn-red" onclick="wqDeleteGalleryItem(${idx})">Xoá ảnh</button>` : ''}
        `);
    };

    window.wqUploadGalleryFile = async function (input) {
        if (!input.files || !input.files[0]) return;
        const f = input.files[0];
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) {
            toast('Chỉ chọn ảnh JPG, PNG hoặc WebP');
            return;
        }
        try {
            toast('Đang xử lý & tải ảnh...');
            const { dataUrl, ext } = await shrinkImageDataUrl(f);
            const res = await api({
                action: 'upload_gallery_image',
                filename: (f.name.replace(/\.[^.]+$/, '') || 'bamboo') + '.' + ext,
                image_base64: dataUrl,
            });
            document.getElementById('wqGalUrl').value = res.image_url;
            const prev = document.getElementById('wqGalPreview');
            prev.src = res.image_url;
            prev.style.opacity = '1';
            toast('Đã tải ảnh lên');
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqSaveGalleryItem = async function (idx) {
        const url = document.getElementById('wqGalUrl').value.trim();
        if (!url) {
            toast('Vui lòng chọn ảnh trước khi lưu');
            return;
        }
        const snapshot = state.gallery.map(x => ({ ...x }));
        const item = {
            id: document.getElementById('wqGalId').value || ('gal-' + Date.now().toString(36)),
            image_url: url,
            tag_en: idx >= 0 ? state.gallery[idx].tag_en : 'Bamboo Space',
            tag_vi: idx >= 0 ? state.gallery[idx].tag_vi : 'Không gian Bamboo',
            title_vi: document.getElementById('wqGalTitleVi').value.trim(),
            title_en: document.getElementById('wqGalTitleEn').value.trim(),
            desc_vi: document.getElementById('wqGalDescVi').value.trim(),
            desc_en: document.getElementById('wqGalDescEn').value.trim(),
        };
        if (idx >= 0) state.gallery[idx] = item;
        else state.gallery.unshift(item);
        try {
            await persistGallery();
            wqCloseSheet();
            renderAnhTab();
            toast('Đã lưu ảnh');
        } catch (e) {
            state.gallery = snapshot;
            renderAnhTab();
            toast(e.message);
        }
    };

    window.wqDeleteGalleryItem = async function (idx) {
        if (!confirm('Xoá ảnh này khỏi thư viện?')) return;
        const snapshot = state.gallery.map(x => ({ ...x }));
        state.gallery.splice(idx, 1);
        try {
            await persistGallery();
            wqCloseSheet();
            renderAnhTab();
            toast('Đã xoá ảnh');
        } catch (e) {
            state.gallery = snapshot;
            renderAnhTab();
            toast(e.message);
        }
    };

    // ========================= TAB 4: THÔNG TIN QUÁN =========================
    function renderQuanTab() {
        const panel = document.getElementById('wqPanelQuan');
        const pinHtml = state.lockedPins.length > 0 ? `
            <div class="wq-sec-h">Tài khoản đang bị khoá PIN (${state.lockedPins.length})</div>
            <div class="wq-card">
                ${state.lockedPins.map(u => `
                    <div class="wq-row">
                        <span><b>#${u.user_id} · ${esc(u.name)}</b><small class="d-block text-muted">${esc(u.pos_role || 'staff')}</small></span>
                        <button type="button" class="wq-btn wq-btn-red" onclick="wqUnlockPin(${u.user_id})">Mở khoá PIN</button>
                    </div>
                `).join('')}
            </div>
        ` : '';

        panel.innerHTML = `
            <div class="wq-sec-h">Liên hệ</div>
            <div style="font-size:12px;color:var(--mut);margin-top:-8px;">Dùng trong email gửi khách và trang QR tại bàn</div>
            <div class="wq-card">
                <button type="button" class="wq-row" onclick="wqOpenContactSheet()"><span class="wq-row-lbl">Điện thoại</span><span class="wq-row-val">${esc(state.shop.restaurant_phone)} ›</span></button>
                <button type="button" class="wq-row" onclick="wqOpenContactSheet()"><span class="wq-row-lbl">WhatsApp</span><span class="wq-row-val">${esc(state.shop.restaurant_whatsapp)} ›</span></button>
                <button type="button" class="wq-row" onclick="wqOpenContactSheet()"><span class="wq-row-lbl">Zalo</span><span class="wq-row-val">${state.shop.zalo_link ? 'Đã có liên kết' : 'Chưa có'} ›</span></button>
                <button type="button" class="wq-row" onclick="wqOpenContactSheet()"><span class="wq-row-lbl">Email</span><span class="wq-row-val">${esc(state.shop.restaurant_email)} ›</span></button>
                <button type="button" class="wq-row" onclick="wqOpenContactSheet()"><span class="wq-row-lbl">Bản đồ</span><span class="wq-row-val">${state.shop.google_maps_directions_url ? 'Đã có liên kết' : 'Chưa có'} ›</span></button>
            </div>

            <div class="wq-sec-h mt-2">Tài khoản nhận tiền</div>
            <div style="font-size:12px;color:var(--mut);margin-top:-8px;">Dùng cho mã chuyển khoản trên POS và bill</div>
            <div class="wq-card">
                <button type="button" class="wq-row" onclick="wqOpenBankSheet()"><span class="wq-row-lbl">Ngân hàng</span><span class="wq-row-val">${esc(state.shop.bank_short_name)} ›</span></button>
                <button type="button" class="wq-row" onclick="wqOpenBankSheet()"><span class="wq-row-lbl">Số tài khoản</span><span class="wq-row-val">${esc(state.shop.bank_account_masked)} ›</span></button>
                <button type="button" class="wq-row" onclick="wqOpenBankSheet()"><span class="wq-row-lbl">Chủ tài khoản</span><span class="wq-row-val">${esc(state.shop.bank_holder)} ›</span></button>
            </div>

            <div class="wq-sec-h mt-2">Báo cáo Telegram</div>
            <div class="wq-card">
                <button type="button" class="wq-row" onclick="wqOpenTelegramSheet()"><span class="wq-row-lbl">Kết nối</span><span class="wq-row-val">${state.shop.telegram_connected ? 'Đã kết nối' : 'Chưa dùng'} ›</span></button>
            </div>

            <div class="wq-note">Đổi số tài khoản sẽ hiện mã thử để kiểm tra trước khi lưu.</div>
            ${pinHtml}
        `;
    }

    window.wqOpenContactSheet = function () {
        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">Liên hệ</h2>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <div class="wq-field"><label>Điện thoại</label><input type="text" class="wq-input" id="wqCtPhone" value="${esc(state.shop.restaurant_phone)}"></div>
            <div class="wq-field"><label>WhatsApp</label><input type="text" class="wq-input" id="wqCtWa" value="${esc(state.shop.restaurant_whatsapp)}"></div>
            <div class="wq-field"><label>Link Zalo</label><input type="url" class="wq-input" id="wqCtZalo" value="${esc(state.shop.zalo_link)}"></div>
            <div class="wq-field"><label>Email</label><input type="email" class="wq-input" id="wqCtEmail" value="${esc(state.shop.restaurant_email)}"></div>
            <div class="wq-field"><label>Link Google Maps</label><input type="url" class="wq-input" id="wqCtMap" value="${esc(state.shop.google_maps_directions_url)}"></div>
            <button type="button" class="wq-pri" onclick="wqSaveContact()">Lưu liên hệ</button>
        `);
    };

    window.wqSaveContact = async function () {
        const phone = document.getElementById('wqCtPhone').value.trim();
        const wa = document.getElementById('wqCtWa').value.trim();
        const zalo = document.getElementById('wqCtZalo').value.trim();
        const email = document.getElementById('wqCtEmail').value.trim();
        const map = document.getElementById('wqCtMap').value.trim();
        if (!/^[+\d\s().-]{7,20}$/.test(phone) || !/^[+\d\s().-]{7,20}$/.test(wa)) {
            toast('Số điện thoại / WhatsApp không đúng định dạng');
            return;
        }
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            toast('Email không đúng định dạng');
            return;
        }
        if ((zalo && !/^https?:\/\//i.test(zalo)) || (map && !/^https?:\/\//i.test(map))) {
            toast('Link Zalo / Maps phải bắt đầu bằng https://');
            return;
        }
        try {
            await api({
                action: 'save_cms_settings',
                settings: {
                    restaurant_phone: phone,
                    restaurant_whatsapp: wa,
                    zalo_link: zalo,
                    restaurant_email: email,
                    google_maps_directions_url: map,
                },
            });
            Object.assign(state.shop, {
                restaurant_phone: phone,
                restaurant_whatsapp: wa,
                zalo_link: zalo,
                restaurant_email: email,
                google_maps_directions_url: map,
            });
            wqCloseSheet();
            renderQuanTab();
            toast('Đã lưu thông tin liên hệ');
        } catch (e) {
            toast(e.message);
        }
    };

    let pendingBankPreview = null;

    window.wqResetBankPreview = function () {
        pendingBankPreview = null;
        const box = document.getElementById('wqBankConfirmBox');
        const nextBtn = document.getElementById('wqBankNextBtn');
        if (box) box.hidden = true;
        if (nextBtn) nextBtn.hidden = false;
    };

    window.wqOpenBankSheet = function () {
        pendingBankPreview = null;
        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">Tài khoản nhận tiền</h2>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <div class="wq-field"><label>Mã ngân hàng (VD: ICB, VCB, MB...)</label><input type="text" class="wq-input" id="wqBkShort" value="${esc(state.shop.bank_short_name)}" oninput="wqResetBankPreview()"></div>
            <div class="wq-field"><label>Số tài khoản mới (hiện tại: ${esc(state.shop.bank_account_masked)})</label><input type="text" class="wq-input" id="wqBkAcc" value="" placeholder="Nhập số tài khoản đầy đủ" oninput="wqResetBankPreview()"></div>
            <div class="wq-field"><label>Chủ tài khoản (in hoa không dấu)</label><input type="text" class="wq-input" id="wqBkHolder" value="${esc(state.shop.bank_holder)}" oninput="wqResetBankPreview()"></div>
            <div id="wqBankConfirmBox" hidden class="wq-note">
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <div id="wqBankConfirmText"></div>
                    <img id="wqBankPreviewImg" alt="VietQR thử" style="width:120px;height:120px;object-fit:contain;border-radius:10px;background:#fff;align-self:center;">
                    <button type="button" class="wq-pri" onclick="wqConfirmSaveBank()">Xác nhận lưu tài khoản mới</button>
                </div>
            </div>
            <button type="button" class="wq-pri" id="wqBankNextBtn" onclick="wqPreviewBank()">Kiểm tra mã QR trước khi lưu</button>
        `);
    };

    window.wqPreviewBank = function () {
        const bank = document.getElementById('wqBkShort').value.trim().toUpperCase();
        const acc = document.getElementById('wqBkAcc').value.replace(/[^a-zA-Z0-9]/g, '');
        const holder = document.getElementById('wqBkHolder').value.trim().toUpperCase();
        if (!bank || !acc || !holder) {
            toast('Nhập đầy đủ ngân hàng, số tài khoản và chủ tài khoản');
            return;
        }
        pendingBankPreview = { bank, acc, holder };
        document.getElementById('wqBankConfirmText').innerHTML = `Xác nhận đổi sang: <b>${esc(bank)}</b> · STK: <b>${esc(acc)}</b> · Chủ TK: <b>${esc(holder)}</b>`;
        document.getElementById('wqBankPreviewImg').src = `https://img.vietqr.io/image/${encodeURIComponent(bank)}-${encodeURIComponent(acc)}-compact2.png?amount=10000&addInfo=TEST&accountName=${encodeURIComponent(holder)}`;
        document.getElementById('wqBankConfirmBox').hidden = false;
        document.getElementById('wqBankNextBtn').hidden = true;
    };

    window.wqConfirmSaveBank = async function () {
        if (!pendingBankPreview || !pendingBankPreview.bank || !pendingBankPreview.acc || !pendingBankPreview.holder) {
            toast('Vui lòng kiểm tra mã QR trước khi lưu');
            return;
        }
        const { bank, acc, holder } = pendingBankPreview;
        try {
            await api({
                action: 'save_cms_settings',
                settings: {
                    bank_short_name: bank,
                    bank_account: acc,
                    bank_holder: holder,
                },
            });
            state.shop.bank_short_name = bank;
            state.shop.bank_holder = holder;
            state.shop.bank_account_masked = acc.length >= 4 ? ('•••• ' + acc.slice(-4)) : '••••';
            pendingBankPreview = null;
            wqCloseSheet();
            renderQuanTab();
            toast('Đã lưu tài khoản nhận tiền');
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqOpenTelegramSheet = function () {
        openSheet(`
            <div class="d-flex justify-content-between align-items-center">
                <h2 style="margin:0;font-size:18px;font-weight:700;">Báo cáo Telegram</h2>
                <button type="button" class="wq-btn" style="min-height:36px;padding:0 10px;" onclick="wqCloseSheet()">Đóng</button>
            </div>
            <div class="wq-note">Trạng thái: <b>${state.shop.telegram_connected ? 'Đã kết nối' : 'Chưa dùng'}</b>. Giá trị cũ không hiển thị lại; để trống trường nào sẽ giữ nguyên trường đó.</div>
            <div class="wq-field"><label>Bot Token mới</label><input type="password" class="wq-input" id="wqTgToken" value="" placeholder="Nhập Bot Token mới (nếu đổi)"></div>
            <div class="wq-field"><label>Chat ID mới</label><input type="text" class="wq-input" id="wqTgChat" value="" placeholder="Nhập Chat ID mới (nếu đổi)"></div>
            <button type="button" class="wq-pri" onclick="wqSaveTelegram()">Lưu cấu hình Telegram</button>
            ${state.shop.telegram_connected ? '<button type="button" class="wq-btn wq-btn-red" onclick="wqDisconnectTelegram()">Ngắt kết nối</button>' : ''}
        `);
    };

    window.wqSaveTelegram = async function () {
        const token = document.getElementById('wqTgToken').value.trim();
        const chat = document.getElementById('wqTgChat').value.trim();
        if (token === '' && chat === '') {
            toast('Nhập ít nhất Bot Token hoặc Chat ID mới');
            return;
        }
        const settings = {};
        if (token !== '') settings.telegram_bot_token = token;
        if (chat !== '') settings.telegram_chat_id = chat;
        try {
            await api({
                action: 'save_cms_settings',
                settings,
            });
            if (token !== '' && chat !== '') {
                state.shop.telegram_connected = true;
            }
            wqCloseSheet();
            renderQuanTab();
            toast('Đã cập nhật Telegram');
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqDisconnectTelegram = async function () {
        if (!confirm('Ngắt kết nối báo cáo Telegram?')) return;
        try {
            await api({ action: 'disconnect_telegram' });
            state.shop.telegram_connected = false;
            wqCloseSheet();
            renderQuanTab();
            toast('Đã ngắt kết nối Telegram');
        } catch (e) {
            toast(e.message);
        }
    };

    window.wqUnlockPin = async function (userId) {
        try {
            const res = await fetch(`/bamboo/api/staff/${userId}/unlock-pin`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Lỗi mở khoá PIN');
            state.lockedPins = state.lockedPins.filter(u => u.user_id !== userId);
            renderQuanTab();
            toast('Đã mở khoá PIN');
        } catch (e) {
            toast(e.message);
        }
    };

    renderHeaderActions();
    renderActiveTab();
})();
</script>
@endsection
