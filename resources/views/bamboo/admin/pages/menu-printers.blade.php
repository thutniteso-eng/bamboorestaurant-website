@extends('bamboo.admin.layouts.master')

@section('content')
@php
    // Chỉ đưa ra HTML đúng những cột màn hình này dùng. KHÔNG in nguyên $cms (có mật khẩu SMTP, token Telegram).
    $mpTs = static fn ($v) => empty($v) ? null : \Illuminate\Support\Carbon::parse($v)->timestamp;

    $mpMenus = collect($menus ?? [])->map(fn ($m) => [
        'menu_id' => (int) $m->menu_id,
        'menu_name_vi' => (string) ($m->menu_name_vi ?? ''),
        'menu_name' => (string) ($m->menu_name ?? ''),
        'menu_price' => (float) ($m->menu_price ?? 0),
        'category_id' => $m->category_id ?? null,
        'printer_station' => (string) ($m->printer_station ?? 'kitchen'),
        'is_sold_out' => (int) ($m->is_sold_out ?? 0),
        'sold_out_ts' => $mpTs($m->sold_out_at ?? null),
        'menu_status' => (int) ($m->menu_status ?? 1),
        'image_url' => (string) ($m->image_url ?? ''),
        'menu_description_vi' => (string) ($m->menu_description_vi ?? ''),
        'menu_description' => (string) ($m->menu_description ?? ''),
        'ingredients_vi' => (string) ($m->ingredients_vi ?? ''),
        'ingredients_en' => (string) ($m->ingredients_en ?? ''),
        'serving_size_vi' => (string) ($m->serving_size_vi ?? ''),
        'serving_size_en' => (string) ($m->serving_size_en ?? ''),
        'highlight_tag_vi' => (string) ($m->highlight_tag_vi ?? ''),
        'highlight_tag_en' => (string) ($m->highlight_tag_en ?? ''),
        'shorthand_aliases' => (string) ($m->shorthand_aliases ?? ''),
        'prep_time_minutes' => (int) ($m->prep_time_minutes ?? 15),
    ])->values();

    $mpCategories = collect($categories ?? [])->map(fn ($c) => [
        'category_id' => (int) $c->category_id,
        'name' => (string) (trim((string) ($c->name_vi ?? '')) ?: ($c->name ?? '')),
    ])->values();

    $mpPrinters = collect($printers ?? [])->map(fn ($p) => [
        'id' => (int) $p->id,
        'name' => (string) ($p->name ?? ''),
        'station' => (string) ($p->station ?? 'kitchen'),
        'connection_type' => (string) ($p->connection_type ?? 'lan'),
        'ip_address' => (string) ($p->ip_address ?? ''),
        'port' => (int) ($p->port ?? 9100),
        'paper_width' => (string) ($p->paper_width ?? '80mm'),
        'copies' => (int) ($p->copies ?? 1),
        'auto_print' => (bool) ($p->auto_print ?? true),
        'is_default' => (bool) ($p->is_default ?? false),
        'is_enabled' => (bool) ($p->is_enabled ?? true),
        'font_family' => (string) ($p->font_family ?? 'arial'),
        'font_size' => (string) ($p->font_size ?? 'standard'),
        'default_language' => (string) ($p->default_language ?? 'vi'),
        'footer_note' => (string) ($p->footer_note ?? ''),
        'location_note' => (string) ($p->location_note ?? ''),
        'categories_summary' => (string) ($p->categories_summary ?? ''),
    ])->values();

    $mpCms = [];
    foreach ([
        'quick_modifiers_kitchen' => '', 'quick_modifiers_bar' => '',
        'wait_warning_minutes' => '15', 'wait_overdue_minutes' => '25',
        'printer_font_family' => 'arial', 'printer_font_size' => 'standard',
        'printer_paper_width' => '80mm', 'printer_default_lang' => 'vi',
    ] as $mpKey => $mpDefault) {
        $mpCms[$mpKey] = (string) ($cms[$mpKey] ?? $mpDefault);
    }

    // Phiếu in: 30 phiếu mới nhất + phiếu chưa in quá 2 phút trong 24 giờ qua. Chỉ lấy tên bàn và số món trong payload.
    $mpJobRow = static function ($j) use ($mpTs) {
        $pl = json_decode((string) ($j->payload ?? ''), true) ?: [];
        return [
            'id' => (int) $j->id,
            'station' => (string) $j->station,
            'status' => (string) $j->status,
            'ts' => $mpTs($j->created_at),
            'table' => (string) ($pl['table_name'] ?? ''),
            'items' => is_array($pl['items'] ?? null) ? count($pl['items']) : 0,
        ];
    };
    $mpJobs = collect();
    $mpWaiting = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('bamboo_print_jobs')) {
        $mpCols = ['id', 'station', 'status', 'payload', 'created_at'];
        $mpJobs = \Illuminate\Support\Facades\DB::table('bamboo_print_jobs')
            ->orderByDesc('id')->limit(30)->get($mpCols)->map($mpJobRow)->values();
        $mpWaiting = \Illuminate\Support\Facades\DB::table('bamboo_print_jobs')
            ->whereIn('status', ['pending', 'failed'])
            ->where('created_at', '>=', now()->subDay())
            ->where('created_at', '<=', now()->subMinutes(2))
            ->orderByDesc('id')->limit(50)->get($mpCols)->map($mpJobRow)->values();
    }
    $mpRelaySeen = \Illuminate\Support\Facades\Cache::get('bamboo_print_relay_last_seen_at');

    $mpJson = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
    $mpData = ['menus' => $mpMenus, 'categories' => $mpCategories, 'printers' => $mpPrinters, 'cms' => $mpCms];
    $mpLive = ['now' => now()->timestamp, 'relay' => $mpRelaySeen ? (int) $mpRelaySeen : null, 'jobs' => $mpJobs, 'waiting' => $mpWaiting];
@endphp
<style>
.mp { --ink:#1C2B2F; --mut:#5B6B70; --teal:#0E7C86; --line:#EFEAE1; --bd:#DCD6CB; font-family:'Be Vietnam Pro',system-ui,sans-serif; color:var(--ink); }
.mp *, .mp *::before { box-sizing:border-box; }
.mp button { font-family:inherit; color:inherit; cursor:pointer; }
.mp button:disabled { opacity:.55; cursor:default; }
.mp button:focus-visible, .mp input:focus-visible, .mp select:focus-visible, .mp textarea:focus-visible { outline:3px solid #8CCBD1; outline-offset:1px; }
.mp [hidden] { display:none !important; }
.mp-page { background:#F7F4EE; min-height:100vh; margin:-.65rem -.55rem 0; padding:0 0 96px; }
.mp-head { padding:12px 16px 0; display:flex; align-items:center; gap:10px; }
.mp-head-t { flex:1 1 auto; min-width:0; }
.mp-eyebrow { font-size:12px; font-weight:600; color:var(--teal); letter-spacing:.04em; }
.mp h1 { margin:0; font-size:20px; font-weight:700; line-height:1.25; }
.mp h2 { margin:0; font-size:18px; font-weight:700; }
.mp-btn { min-height:44px; padding:0 14px; border-radius:12px; border:1px solid var(--bd); background:#fff; font-weight:600; font-size:14px; white-space:nowrap; display:flex; align-items:center; justify-content:center; gap:6px; flex:none; }
.mp .mp-btn-teal { background:var(--teal); border-color:var(--teal); color:#fff; }
.mp .mp-btn-red { color:#B42318; border-color:#F0B8B2; }
.mp .mp-pri { min-height:52px; padding:0 16px; border-radius:14px; border:0; background:var(--teal); color:#fff; font-weight:700; font-size:16px; display:flex; align-items:center; justify-content:center; flex:1 1 auto; }
.mp-menu-btn { width:44px; padding:0; }
.mp-tabs { padding:0 16px; display:flex; border-bottom:1px solid #E6E1D8; }
.mp .mp-tab { min-height:44px; padding:0 14px; border:0; background:transparent; font-size:15px; color:var(--mut); border-bottom:3px solid transparent; }
.mp .mp-tab[aria-selected="true"] { font-weight:700; color:var(--teal); border-bottom-color:var(--teal); }
.mp-cols { padding:12px 16px 24px; }
.mp-stack { display:flex; flex-direction:column; gap:12px; min-width:0; }
.mp-stack-2 { margin-top:12px; }
.mp-search { width:100%; height:48px; border-radius:12px; border:1px solid var(--bd); background:#fff; padding:0 14px; font:400 16px 'Be Vietnam Pro',system-ui,sans-serif; color:var(--ink); }
.mp-chips { display:flex; gap:8px; overflow-x:auto; margin:0 -16px; padding:2px 16px; scrollbar-width:none; }
.mp-chips::-webkit-scrollbar { display:none; }
.mp-chip { flex:none; min-height:44px; padding:0 14px; border-radius:22px; border:1px solid var(--bd); background:#fff; font-size:13px; font-weight:500; white-space:nowrap; }
.mp .mp-chip[aria-pressed="true"] { background:var(--ink); border-color:var(--ink); color:#fff; font-weight:600; }
.mp-card { background:#fff; border-radius:16px; padding:4px 14px; }
.mp-card-h { display:flex; justify-content:space-between; align-items:center; gap:10px; min-height:40px; font-size:13px; color:var(--mut); border-bottom:1px solid var(--line); }
.mp-card-h b { color:var(--ink); }
.mp-out { background:#FFF4E0; border:1px solid #F3D29B; border-radius:16px; padding:10px 14px; color:#6B3A00; font-size:13px; line-height:1.45; }
.mp-out-row { display:flex; align-items:center; gap:10px; }
.mp-out-row + .mp-out-row { margin-top:8px; }
.mp-out-row > div { flex:1 1 auto; min-width:0; }
.mp-out b { font-size:14px; }
.mp-out .mp-btn { color:var(--ink); }
.mp-dish { display:flex; align-items:center; gap:10px; min-height:68px; padding:6px 0; border-bottom:1px solid var(--line); }
.mp-dish:last-child { border-bottom:0; }
.mp-dish.sel { background:#E3F2F3; border-radius:12px; padding:6px 8px; border-bottom-color:transparent; }
.mp-dish-open { flex:1 1 auto; min-width:0; min-height:56px; padding:0; border:0; background:transparent; text-align:left; display:flex; align-items:center; gap:10px; }
.mp-dish-open img { width:56px; height:56px; object-fit:cover; border-radius:10px; flex:none; background:var(--line); }
.mp-dish-open > span { min-width:0; }
.mp-dish-n { display:block; font-size:14px; font-weight:600; line-height:1.35; overflow-wrap:anywhere; }
.mp-dish-p { display:block; font-size:13px; color:var(--mut); margin-top:2px; }
.mp-dish-p b { color:var(--ink); }
.mp-stock { flex:none; width:64px; min-height:44px; border-radius:12px; font-size:14px; font-weight:700; }
.mp .mp-stock.on { background:#E6F4EA; color:#17672F; border:1px solid #B9DEC4; }
.mp .mp-stock.off { background:#B42318; color:#fff; border:1px solid #B42318; }
.mp-row { width:100%; min-height:52px; padding:6px 0; border:0; border-bottom:1px solid var(--line); background:transparent; font-size:14px; text-align:left; display:flex; justify-content:space-between; align-items:center; gap:10px; }
.mp-row.last { border-bottom:0; }
.mp-row > span:first-child { min-width:0; }
.mp-row b { font-weight:600; }
.mp-row small { display:block; font-size:12px; color:var(--mut); line-height:1.4; }
.mp-row > span:last-child { color:var(--mut); text-align:right; overflow-wrap:anywhere; }
.mp-empty { text-align:center; color:var(--mut); font-size:14px; padding:20px 8px; }
.mp-f { display:flex; flex-direction:column; gap:6px; min-width:0; }
.mp-f > label, .mp-f > .mp-l { font-size:13px; color:var(--mut); }
.mp-f input, .mp-f select, .mp-f textarea { width:100%; height:48px; border-radius:12px; border:1px solid var(--bd); background:#fff; padding:0 12px; font:400 16px 'Be Vietnam Pro',system-ui,sans-serif; color:var(--ink); }
.mp-f select { font-weight:600; font-size:14px; }
.mp-f textarea { height:88px; padding:10px 12px; resize:vertical; }
.mp-f input.strong { font-weight:700; }
.mp-g2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
.mp-g21 { display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr); gap:10px; }
.mp-seg { display:grid; grid-auto-flow:column; grid-auto-columns:minmax(0,1fr); gap:8px; }
.mp .mp-seg button { min-height:44px; border-radius:12px; font-size:14px; padding:0 6px; border:1px solid var(--bd); background:#fff; font-weight:500; }
.mp .mp-seg button[aria-pressed="true"] { border:2px solid var(--teal); background:#E3F2F3; color:#095A61; font-weight:700; }
.mp-photo { display:flex; gap:12px; align-items:center; }
.mp-photo img { width:112px; height:84px; object-fit:cover; border-radius:12px; flex:none; background:var(--line); }
.mp-photo > div { flex:1 1 auto; min-width:0; }
.mp-photo .mp-btn { width:100%; }
.mp-more { padding:2px 0 14px; display:flex; flex-direction:column; gap:12px; border-bottom:1px solid var(--line); }
.mp-more.last { border-bottom:0; }
.mp-note { background:#FFF4E0; border:1px solid #F3D29B; border-radius:12px; padding:10px 12px; font-size:13px; line-height:1.5; color:#6B3A00; }
.mp-err { background:#FDECEA; border:1px solid #F0B8B2; border-radius:12px; padding:10px 12px; font-size:14px; line-height:1.45; color:#7A1A12; }
.mp-form { display:flex; flex-direction:column; gap:14px; }
.mp-sw { min-height:52px; display:flex; align-items:center; justify-content:space-between; gap:10px; font-size:14px; border-bottom:1px solid var(--line); }
.mp-sw.last { border-bottom:0; }
.mp-sw b { font-weight:600; }
.mp-sw button { width:60px; height:44px; padding:6px 2px; border:0; background:transparent; flex:none; }
.mp-sw button > span { display:flex; align-items:center; width:56px; height:32px; padding:3px; border-radius:16px; background:#8B8579; }
.mp-sw button > span::before { content:''; width:26px; height:26px; border-radius:13px; background:#fff; }
.mp-sw button[aria-checked="true"] > span { background:#1B7F3B; justify-content:flex-end; }
.mp-tags { display:flex; flex-wrap:wrap; gap:8px; }
.mp .mp-tag { min-height:44px; padding:0 14px; border-radius:22px; border:1px solid var(--bd); background:#fff; font-size:14px; font-weight:500; }
.mp .mp-tag.add { border-style:dashed; color:var(--teal); font-weight:600; }
.mp-tag i { font-style:normal; color:var(--mut); margin-left:4px; }
.mp-tags input { height:44px; width:170px; border-radius:22px; border:2px solid var(--teal); padding:0 14px; font:500 16px 'Be Vietnam Pro',system-ui,sans-serif; }
.mp-alert { background:#FDECEA; border:1px solid #F0B8B2; border-radius:16px; padding:12px 14px; display:flex; flex-direction:column; gap:10px; font-size:13px; line-height:1.45; color:#7A1A12; }
.mp-alert b { font-size:15px; }
.mp .mp-alert .mp-pri { background:#B42318; }
.mp-relay { display:flex; align-items:center; gap:10px; padding:12px 14px; }
.mp-relay b { font-size:14px; display:block; }
.mp-relay small { font-size:13px; color:var(--mut); }
.mp-dot { width:10px; height:10px; border-radius:5px; background:#1B7F3B; flex:none; }
.mp-dot.bad { background:#B42318; }
.mp-prn { padding:12px 14px; }
.mp-prn-h { display:flex; align-items:center; gap:10px; }
.mp-prn-h > div { flex:1 1 auto; min-width:0; }
.mp-prn-h b { font-size:16px; overflow-wrap:anywhere; }
.mp-prn-h small { display:block; font-size:13px; color:var(--mut); overflow-wrap:anywhere; }
.mp-route { min-height:48px; display:flex; align-items:center; justify-content:space-between; gap:10px; font-size:14px; border-bottom:1px solid var(--line); }
.mp-route:last-child { border-bottom:0; }
.mp-route b { font-weight:600; }
.mp-route span { color:var(--mut); text-align:right; }
.mp-job { display:flex; align-items:center; gap:10px; min-height:56px; border-bottom:1px solid var(--line); }
.mp-job:last-child { border-bottom:0; }
.mp-job time { font-size:14px; font-weight:600; min-width:44px; }
.mp-job > div { flex:1 1 auto; min-width:0; }
.mp-job b { font-size:14px; font-weight:600; }
.mp-job small { display:block; font-size:12px; color:var(--mut); }
.mp-job .ok { font-size:13px; color:#17672F; font-weight:600; }
.mp-job .wait { font-size:13px; color:var(--mut); font-weight:600; }
.mp-link { min-height:44px; border:0; background:transparent; padding:0; font-size:13px; font-weight:600; }
.mp .mp-link { color:var(--teal); }
.mp-panel { display:none; }
.mp-only-d { display:none; }
.mp-dim { position:fixed; inset:0; z-index:1060; background:rgba(28,43,47,.5); display:flex; align-items:flex-end; justify-content:center; }
.mp-sheet { width:100%; max-width:560px; max-height:calc(100dvh - 40px); background:#F7F4EE; border-radius:20px 20px 0 0; display:flex; flex-direction:column; overflow:hidden; }
.mp-grab { width:40px; height:4px; border-radius:2px; background:#C9C2B5; margin:10px auto 0; flex:none; }
.mp-sheet-h { display:flex; align-items:center; gap:10px; padding:12px 16px; flex:none; }
.mp-sheet-h > div { flex:1 1 auto; min-width:0; }
.mp-sheet-h h2 { font-size:20px; }
.mp-sheet-h small { display:block; font-size:13px; color:var(--mut); }
.mp-sheet-b { overflow-y:auto; -webkit-overflow-scrolling:touch; padding:2px 16px 16px; flex:1 1 auto; min-height:0; }
.mp-foot { border-top:1px solid #E6E1D8; background:#fff; padding:12px 16px calc(16px + env(safe-area-inset-bottom)); display:flex; gap:10px; flex:none; }
.mp-foot .mp-btn { min-height:52px; padding:0 20px; }
.mp-toast { position:fixed; left:50%; bottom:92px; transform:translateX(-50%); z-index:1070; width:max-content; max-width:min(92vw,460px); pointer-events:none; background:#14301F; color:#fff; border-radius:12px; padding:12px 16px; font-size:14px; line-height:1.4; box-shadow:0 6px 20px rgba(0,0,0,.25); }
.mp-toast.bad { background:#B42318; }
@media (min-width:992px) {
    .mp-page { margin:0; border-radius:16px; padding-bottom:32px; }
    .mp-head { padding:16px 24px 8px; }
    .mp h1 { font-size:24px; }
    .mp-tabs { margin:0 24px; padding:0; }
    .mp-only-m { display:none !important; }
    .mp-only-d { display:flex; }
    .mp-cols { padding:16px 24px 32px; display:grid; grid-template-columns:minmax(0,1.32fr) minmax(0,1fr); gap:20px; align-items:start; }
    .mp-chips { flex-wrap:wrap; overflow:visible; margin:0; padding:0; }
    .mp-panel { display:flex; flex-direction:column; background:#F1ECE2; border:1px solid #E0D9CB; border-radius:20px; overflow:hidden; position:sticky; top:72px; max-height:max(440px, calc(100vh - 224px)); }
    .mp-panel-h { padding:18px 18px 12px; }
    .mp-panel-b { overflow-y:auto; padding:2px 18px 14px; min-height:0; }
    .mp-panel .mp-foot { background:transparent; padding:12px 18px 18px; }
    .mp-stack-2 { margin-top:0; }
    .mp-dim { align-items:center; }
    .mp-sheet { border-radius:20px; max-height:calc(100vh - 64px); }
    .mp-grab { display:none; }
    .mp-toast { bottom:28px; }
}
</style>

<div class="mp mp-page" id="mpRoot">
    <header class="mp-head">
        <button type="button" class="mp-btn mp-menu-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar" aria-label="Mở menu Admin">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <div class="mp-head-t">
            <div class="mp-eyebrow">THỰC ĐƠN &amp; MÁY IN</div>
            <h1 id="mpTitle">Món ăn</h1>
        </div>
        <button type="button" class="mp-btn mp-only-d" data-act="notes" data-tabonly="mon">Ghi chú nhanh &amp; cảnh báo chờ</button>
        <button type="button" class="mp-btn mp-btn-teal" data-act="dish-new" data-tabonly="mon">+ Thêm món</button>
        <button type="button" class="mp-btn mp-btn-teal" data-act="qs-new" data-tabonly="dichvu" hidden>+ Thêm</button>
        <button type="button" class="mp-btn" data-act="prn-new" data-tabonly="mayin" hidden>+ Thêm máy</button>
    </header>
    <nav class="mp-tabs" role="tablist" aria-label="Mục con">
        <button type="button" class="mp-tab" role="tab" aria-selected="true" data-act="tab" data-v="mon">Món ăn</button>
        <button type="button" class="mp-tab" role="tab" aria-selected="false" data-act="tab" data-v="dichvu">Dịch vụ nhanh</button>
        <button type="button" class="mp-tab" role="tab" aria-selected="false" data-act="tab" data-v="mayin">Máy in</button>
    </nav>

    <div class="mp-cols" id="mpTabMon">
        <div class="mp-stack">
            <input id="mpSearch" class="mp-search" type="search" autocomplete="off" aria-label="Tìm món" placeholder="Tìm tên món hoặc mã gõ tắt">
            <div class="mp-chips" id="mpChips"></div>
            <div id="mpOut" class="mp-out" hidden></div>
            <div id="mpDishes" class="mp-stack"></div>
            <section class="mp-card mp-only-m">
                <button type="button" class="mp-row last" data-act="notes"><span><b>Ghi chú nhanh &amp; cảnh báo chờ</b><small>Nút "Ít cay", "Ít đá"… trên POS và số phút báo bàn chờ lâu</small></span><span>Mở ›</span></button>
            </section>
        </div>
        <section class="mp-panel" id="mpPanel" aria-label="Sửa món"></section>
    </div>

    <div class="mp-cols" id="mpTabDichvu" hidden>
        <div class="mp-stack">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                <div style="font-size:14px; font-weight:700; color:var(--ink);">Ô bấm sẵn trên POS</div>
                <button type="button" class="mp-btn" id="mpQsSortBtn" data-act="qs-sort">Sắp xếp</button>
            </div>
            <section class="mp-card" id="mpQsList" style="padding: 4px 14px;"></section>
            <div style="background:#FDF3D7; border:1px solid #F3D29B; border-radius:16px; padding:12px 14px; color:#6B4A00; font-size:13px; line-height:1.45;">
                Chạm một dòng để sửa tên và giá. Tắt nút thì ô ẩn khỏi POS, hoá đơn cũ giữ nguyên. Ô “chỉ nhân viên thấy” không hiện trên thực đơn của khách.
            </div>
        </div>
    </div>

    <div class="mp-cols" id="mpTabMayin" hidden>
        <div class="mp-stack">
            <div id="mpAlert" class="mp-alert" hidden></div>
            <section id="mpRelay" class="mp-card mp-relay"></section>
            <div id="mpPrinters" class="mp-stack"></div>
        </div>
        <div class="mp-stack mp-stack-2">
            <section id="mpJobs" class="mp-card"></section>
            <section class="mp-card">
                <button type="button" class="mp-row last" data-act="global"><span><b>Cài đặt chung khi in</b><small>Phông chữ, cỡ chữ, khổ giấy, ngôn ngữ hoá đơn</small></span><span id="mpGlobalSum"></span></button>
            </section>
        </div>
    </div>
</div>
@endsection

@section('modals')
<div class="mp" id="mpSheetHost"></div>
<div class="mp" id="mpToastHost" aria-live="polite"></div>
@endsection

@section('scripts')
<script type="application/json" id="mpData">{!! json_encode($mpData, $mpJson) !!}</script>
<script type="application/json" id="mpLive">{!! json_encode($mpLive, $mpJson) !!}</script>
<script>
(() => {
    'use strict';
    const $ = (id) => document.getElementById(id);
    const S = JSON.parse($('mpData').textContent);
    let live = JSON.parse($('mpLive').textContent);
    let liveAt = Date.now();
    const LOGO = '/images/bamboo/bamboo-logo.png';
    const desktop = window.matchMedia('(min-width: 992px)');
    const ui = { tab: 'mon', cat: 'all', allJobs: false };
    let ed = null; // sheet hoặc khung đang mở: { kind, draft, orig, ... }

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const norm = (s) => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase().trim();
    const money = (n) => Math.round(Number(n) || 0).toLocaleString('vi-VN');
    const dishName = (m) => m.menu_name_vi || m.menu_name;
    const serverNow = () => live.now + Math.round((Date.now() - liveAt) / 1000);
    const vn = (ts, opt) => new Intl.DateTimeFormat('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh', ...opt }).format(new Date(ts * 1000));
    const hhmm = (ts) => vn(ts, { hour: '2-digit', minute: '2-digit', hour12: false });
    const dayKey = (ts) => vn(ts, { year: 'numeric', month: '2-digit', day: '2-digit' });
    const dayText = (ts) => {
        const now = serverNow();
        if (dayKey(ts) === dayKey(now)) return hhmm(ts);
        if (dayKey(ts) === dayKey(now - 86400)) return hhmm(ts) + ' hôm qua';
        return hhmm(ts) + ' ngày ' + vn(ts, { day: '2-digit', month: '2-digit' });
    };
    const ago = (sec) => sec < 60 ? `${Math.max(0, sec)} giây` : sec < 3600 ? `${Math.floor(sec / 60)} phút` : `${Math.floor(sec / 3600)} giờ`;

    let toastTimer;
    function toast(msg, bad) {
        $('mpToastHost').innerHTML = `<div class="mp-toast ${bad ? 'bad' : ''}">${esc(msg)}</div>`;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { $('mpToastHost').innerHTML = ''; }, bad ? 6000 : 3000);
    }

    async function post(url, body) {
        let res, data;
        try {
            res = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify(body),
            });
        } catch (e) {
            throw new Error('Mất kết nối, chưa lưu được. Kiểm tra mạng rồi thử lại.');
        }
        try { data = await res.json(); } catch (e) { data = null; }
        if (!res.ok || !data || !data.ok) {
            throw new Error((data && data.message) || `Máy chủ báo lỗi (${res.status}). Thử lại hoặc đăng nhập lại.`);
        }
        return data;
    }
    const cmsApi = (body) => post('/admin/bamboo-cms/action', body);
    const posApi = (body) => post('/bamboo/api/pos/action', body);

    /** Khoá nút trong lúc chạy để không bấm được 2 lần. */
    async function busy(btn, fn) {
        if (btn.disabled) return;
        btn.disabled = true;
        try { await fn(); } finally { btn.disabled = false; }
    }

    // ---------- Mảnh giao diện dùng chung ----------
    const field = (label, key, val, attr = '', cls = '') => `<div class="mp-f"><label for="mp_${key}">${label}</label><input id="mp_${key}" data-k="${key}" class="${cls}" value="${esc(val)}" ${attr}></div>`;
    const area = (label, key, val) => `<div class="mp-f"><label for="mp_${key}">${label}</label><textarea id="mp_${key}" data-k="${key}">${esc(val)}</textarea></div>`;
    const select = (label, key, val, opts) => `<div class="mp-f"><label for="mp_${key}">${label}</label><select id="mp_${key}" data-k="${key}">${opts.map(([v, t]) => `<option value="${esc(v)}" ${String(v) === String(val ?? '') ? 'selected' : ''}>${esc(t)}</option>`).join('')}</select></div>`;
    const seg = (label, key, val, opts) => `<div class="mp-f"><div class="mp-l">${label}</div><div class="mp-seg" role="group" aria-label="${label}" data-seg="${key}">${opts.map(([v, t]) => `<button type="button" data-act="seg" data-k="${key}" data-v="${esc(v)}" aria-pressed="${String(v) === String(val)}">${t}</button>`).join('')}</div></div>`;
    const toggle = (label, key, on, last) => `<div class="mp-sw ${last ? 'last' : ''}"><b>${label}</b><button type="button" role="switch" data-act="switch" data-k="${key}" aria-checked="${!!on}" aria-label="${label}"><span></span></button></div>`;
    const more = (id, title, sum, inner, last) => `<button type="button" class="mp-row ${last ? 'last' : ''}" data-act="more" data-v="${id}" aria-expanded="false"><span><b>${title}</b></span><span>${sum} ›</span></button><div class="mp-more ${last ? 'last' : ''}" id="mpMore_${id}" hidden>${inner}</div>`;

    const FONTS = [['arial', 'Arial'], ['times', 'Times New Roman'], ['roboto', 'Roboto'], ['monospace', 'Courier New']];
    const SIZES = [['compact', '90%'], ['standard', '100%'], ['large', '110%'], ['extralarge', '125%']];
    const LANGS = [['vi', 'Tiếng Việt'], ['en', 'Tiếng Anh'], ['ru', 'Tiếng Nga'], ['ko', 'Tiếng Hàn'], ['ja', 'Tiếng Nhật'], ['zh', 'Tiếng Trung'], ['de', 'Tiếng Đức'], ['fr', 'Tiếng Pháp']];
    const textOf = (list, v) => (list.find((x) => x[0] === v) || [v, v])[1];
    const STATION = { kitchen: 'Bếp', bar: 'Bar', none: 'Không in', service: 'Không in', no_print: 'Không in' };

    // ---------- Tab Món ăn ----------
    function renderChips() {
        const out = S.menus.filter((m) => m.is_sold_out).length;
        if (ui.cat === 'out' && !out) ui.cat = 'all';
        const chip = (v, t) => `<button type="button" class="mp-chip" data-act="cat" data-v="${esc(v)}" aria-pressed="${String(ui.cat) === String(v)}">${esc(t)}</button>`;
        $('mpChips').innerHTML = chip('all', 'Tất cả')
            + S.categories.filter((c) => S.menus.some((m) => String(m.category_id) === String(c.category_id))).map((c) => chip(c.category_id, c.name)).join('')
            + (out ? chip('out', `Đang hết ${out}`) : '');
    }

    function renderOut() {
        const out = S.menus.filter((m) => m.is_sold_out);
        $('mpOut').hidden = !out.length;
        const since = (m) => m.sold_out_ts ? ` · từ ${dayText(m.sold_out_ts)}` : '';
        const btn = (m) => `<button type="button" class="mp-btn" data-act="stock" data-id="${m.menu_id}" data-v="0" aria-label="Mở bán lại ${esc(dishName(m))}">Mở bán lại</button>`;
        $('mpOut').innerHTML = out.length === 1
            ? `<div class="mp-out-row"><div><b>Đang báo hết 1 món</b><br>${esc(dishName(out[0]))}${since(out[0])}</div>${btn(out[0])}</div>`
            : `<div class="mp-out-row"><b>Đang báo hết ${out.length} món</b></div>` + out.map((m) => `<div class="mp-out-row"><div>${esc(dishName(m))}${since(m)}</div>${btn(m)}</div>`).join('');
    }

    function dishRow(m) {
        const sel = desktop.matches && ed?.kind === 'dish' && ed.orig.menu_id === m.menu_id;
        const name = dishName(m);
        return `<div class="mp-dish ${sel ? 'sel' : ''}"><button type="button" class="mp-dish-open" data-act="dish" data-id="${m.menu_id}"><img src="${esc(m.image_url || LOGO)}" alt="" loading="lazy" data-fallback><span><span class="mp-dish-n">${esc(name)}</span><span class="mp-dish-p"><b>${money(m.menu_price)} đ</b> · ${esc(STATION[m.printer_station] || m.printer_station)}${m.menu_status ? '' : ' · Tạm ẩn'}</span></span></button><button type="button" class="mp-stock ${m.is_sold_out ? 'off' : 'on'}" data-act="stock" data-id="${m.menu_id}" data-v="${m.is_sold_out ? 0 : 1}" aria-label="${esc(name)}: ${m.is_sold_out ? 'đang hết, bấm để mở bán lại' : 'đang còn, bấm để báo hết'}">${m.is_sold_out ? 'Hết' : 'Còn'}</button></div>`;
    }

    function renderDishes() {
        const q = norm($('mpSearch').value);
        const list = S.menus.filter((m) => {
            if (ui.cat === 'out') { if (!m.is_sold_out) return false; }
            else if (ui.cat !== 'all' && String(m.category_id) !== String(ui.cat)) return false;
            return !q || norm(`${m.menu_name_vi} ${m.menu_name} ${m.shorthand_aliases}`).includes(q);
        });
        const known = new Set(S.categories.map((c) => String(c.category_id)));
        const groups = S.categories.map((c) => [c.name, list.filter((m) => String(m.category_id) === String(c.category_id))]);
        groups.push(['Chưa có danh mục', list.filter((m) => !known.has(String(m.category_id)))]);
        const html = groups.filter((g) => g[1].length).map(([name, ms]) => `<section class="mp-card"><div class="mp-card-h"><b>${esc(name)}</b><span>${ms.length} món</span></div>${ms.map(dishRow).join('')}</section>`).join('');
        $('mpDishes').innerHTML = html || '<div class="mp-card mp-empty">Không tìm thấy món nào. Thử tên ngắn hơn hoặc chọn "Tất cả".</div>';
    }
    const renderMon = () => { renderChips(); renderOut(); renderDishes(); };

    async function setStock(id, val) {
        const data = await cmsApi({ action: 'toggle_dish_sold_out', menu_id: id, is_sold_out: val });
        const m = S.menus.find((x) => x.menu_id === id);
        m.is_sold_out = Number(data.is_sold_out ?? val) ? 1 : 0;
        m.sold_out_ts = m.is_sold_out ? serverNow() : null;
        if (ed?.kind === 'dish' && ed.draft.menu_id === id && !ed.stockTouched) {
            ed.draft.is_sold_out = m.is_sold_out;
            press('is_sold_out', m.is_sold_out);
        }
        renderMon();
        toast(m.is_sold_out ? `Đã báo hết: ${dishName(m)}` : `Đã mở bán lại: ${dishName(m)}`);
    }

    // ---------- Khung sửa (sheet trên điện thoại, khung phải trên máy tính cho món ăn) ----------
    const inPanel = () => desktop.matches && ed?.kind === 'dish' && ui.tab === 'mon';

    function paintEditor() {
        $('mpSheetHost').innerHTML = '';
        $('mpPanel').innerHTML = '';
        document.body.style.overflow = '';
        if (!ed) {
            $('mpPanel').innerHTML = '<div class="mp-panel-h"><h2>Sửa món</h2></div><div class="mp-panel-b mp-empty">Chọn một món bên trái để sửa.</div>';
            return;
        }
        const body = `<div class="mp-form" id="mpForm">${FORMS[ed.kind].body(ed.draft)}<div class="mp-err" id="mpErr" role="alert" hidden></div></div>`;
        const foot = `<div class="mp-foot">${FORMS[ed.kind].foot || ''}<button type="button" class="mp-pri" data-act="save">${FORMS[ed.kind].save}</button></div>`;
        if (inPanel()) {
            $('mpPanel').innerHTML = `<div class="mp-panel-h"><h2>${esc(ed.title)}</h2></div><div class="mp-panel-b">${body}</div>${foot}`;
            return;
        }
        $('mpPanel').innerHTML = '<div class="mp-panel-h"><h2>Sửa món</h2></div><div class="mp-panel-b mp-empty">Chọn một món bên trái để sửa.</div>';
        document.body.style.overflow = 'hidden';
        $('mpSheetHost').innerHTML = `<div class="mp-dim" data-act="dim"><div class="mp-sheet" role="dialog" aria-modal="true" aria-label="${esc(ed.title)}"><div class="mp-grab"></div><header class="mp-sheet-h"><div><h2>${esc(ed.title)}</h2><small>${esc(ed.sub || '')}</small></div><button type="button" class="mp-btn" data-act="close">Đóng</button></header><div class="mp-sheet-b">${body}</div>${foot}</div></div>`;
    }

    const dirty = () => ed && (JSON.stringify(ed.draft) !== JSON.stringify(ed.start) || ed.stockTouched);
    const canLeave = () => !dirty() || window.confirm('Bỏ những thay đổi chưa lưu?');
    function openEditor(next) {
        if (!canLeave()) return;
        ed = next;
        ed.start = JSON.parse(JSON.stringify(ed.draft));
        paintEditor();
        if (ui.tab === 'mon') renderDishes();
    }
    function closeEditor(force) {
        if (!force && !canLeave()) return;
        ed = null;
        paintEditor();
        renderDishes();
    }
    function showErr(msg) {
        const box = $('mpErr');
        if (!box) { toast(msg, true); return; }
        box.textContent = msg;
        box.hidden = false;
        box.scrollIntoView({ block: 'nearest' });
    }
    const press = (key, val) => document.querySelectorAll(`[data-seg="${key}"] button`).forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.v === String(val))));

    // ---------- Sửa / thêm món ----------
    function openDish(id) {
        const m = S.menus.find((x) => x.menu_id === id);
        const cat = S.categories.find((c) => String(c.category_id) === String(m.category_id));
        openEditor({ kind: 'dish', title: 'Sửa món', sub: cat?.name, orig: m, draft: { ...m, menu_price: Math.round(m.menu_price) }, stockTouched: false });
    }
    function newDish() {
        const orig = { menu_id: 0, menu_name_vi: '', menu_name: '', menu_price: '', category_id: /^\d+$/.test(String(ui.cat)) ? Number(ui.cat) : '', printer_station: 'kitchen', is_sold_out: 0, menu_status: 1, image_url: '', menu_description_vi: '', menu_description: '', ingredients_vi: '', ingredients_en: '', serving_size_vi: '', serving_size_en: '', highlight_tag_vi: '', highlight_tag_en: '', shorthand_aliases: '', prep_time_minutes: 15 };
        openEditor({ kind: 'dish', title: 'Thêm món', sub: 'Món mới hiện ngay trên POS sau khi lưu', orig, draft: { ...orig }, stockTouched: false });
    }

    function dishForm(d) {
        const cats = S.categories.map((c) => [c.category_id, c.name]);
        if (!cats.some((c) => String(c[0]) === String(d.category_id ?? ''))) cats.unshift(['', 'Chọn danh mục']);
        const st = STATION[d.printer_station] === 'Không in' ? 'none' : d.printer_station;
        return `<div class="mp-photo"><img id="mpPhoto" src="${esc(d.image_url || LOGO)}" alt="Ảnh món" data-fallback><div><button type="button" class="mp-btn" data-act="photo">Đổi ảnh</button><input type="file" id="mpFile" accept="image/*" hidden></div></div>`
            + field('Tên tiếng Việt', 'menu_name_vi', d.menu_name_vi)
            + field('Tên tiếng Anh', 'menu_name', d.menu_name)
            + `<div class="mp-g2">${field('Giá bán (đ)', 'menu_price', d.menu_price === '' ? '' : money(d.menu_price), 'inputmode="numeric" autocomplete="off"', 'strong')}${select('Danh mục', 'category_id', d.category_id, cats)}</div>`
            + seg('Phiếu in ở đâu', 'printer_station', st, [['kitchen', 'Bếp'], ['bar', 'Bar'], ['none', 'Không in']])
            + seg('Hôm nay', 'is_sold_out', d.is_sold_out, [[0, 'Còn món'], [1, 'Hết món']])
            + seg('Trên thực đơn', 'menu_status', d.menu_status, [[1, 'Đang hiện'], [0, 'Tạm ẩn']])
            + '<section class="mp-card" style="padding:2px 14px">'
            + more('desc', 'Mô tả, nguyên liệu, khẩu phần', 'Việt · Anh', area('Mô tả tiếng Việt', 'menu_description_vi', d.menu_description_vi) + area('Mô tả tiếng Anh', 'menu_description', d.menu_description) + area('Nguyên liệu tiếng Việt', 'ingredients_vi', d.ingredients_vi) + area('Nguyên liệu tiếng Anh', 'ingredients_en', d.ingredients_en) + `<div class="mp-g2">${field('Khẩu phần (Việt)', 'serving_size_vi', d.serving_size_vi)}${field('Khẩu phần (Anh)', 'serving_size_en', d.serving_size_en)}</div>`)
            + more('code', 'Mã gõ tắt &amp; thời gian làm', `${esc(d.prep_time_minutes)} phút`, field('Mã gõ tắt trên POS', 'shorthand_aliases', d.shorthand_aliases) + field('Thời gian làm (phút)', 'prep_time_minutes', d.prep_time_minutes, 'type="number" inputmode="numeric" min="1" max="180"'))
            + more('tag', 'Nhãn nổi bật', esc(d.highlight_tag_vi || 'Không có'), `<div class="mp-g2">${field('Nhãn tiếng Việt', 'highlight_tag_vi', d.highlight_tag_vi)}${field('Nhãn tiếng Anh', 'highlight_tag_en', d.highlight_tag_en)}</div>`, true)
            + '</section><div class="mp-note">Lưu xong, POS đổi ngay. Tên, giá và ảnh trên website chỉ đổi sau lần cập nhật website kế tiếp.</div>';
    }

    async function saveDish() {
        const d = ed.draft;
        if (!d.menu_name_vi.trim()) throw new Error('Nhập tên tiếng Việt của món.');
        if (d.menu_price === '') throw new Error('Nhập giá bán.');
        if (!d.category_id) throw new Error('Chọn danh mục cho món.');
        if (!(Number(d.prep_time_minutes) >= 1)) throw new Error('Thời gian làm phải từ 1 phút.');
        // Máy chủ ghi rỗng cho mọi trường không gửi, nên luôn gửi đủ. Riêng is_sold_out chỉ gửi khi người dùng vừa đổi.
        const body = { action: d.menu_id ? 'save_menu_item' : 'create_menu_item' };
        for (const k of ['menu_id', 'menu_name_vi', 'menu_name', 'category_id', 'menu_price', 'printer_station', 'prep_time_minutes', 'serving_size_vi', 'serving_size_en', 'highlight_tag_vi', 'highlight_tag_en', 'shorthand_aliases', 'menu_description_vi', 'menu_description', 'ingredients_vi', 'ingredients_en', 'image_url', 'menu_status']) body[k] = d[k];
        if (ed.stockTouched || !d.menu_id) body.is_sold_out = d.is_sold_out;
        await cmsApi(body);
        if (!d.menu_id) { reload('Đã thêm món.'); return; }
        const m = ed.orig;
        const wasOut = m.is_sold_out;
        Object.assign(m, d);
        if (m.is_sold_out !== wasOut) m.sold_out_ts = m.is_sold_out ? serverNow() : null;
        const stay = inPanel();
        ed = null;
        if (stay) openDish(m.menu_id); else paintEditor();
        renderMon();
        if (ui.tab === 'dichvu') renderDichvu();
        toast(`Đã lưu ${dishName(m)}`);
    }

    /** Thu nhỏ ảnh điện thoại trước khi gửi. menu_id = 0 để ảnh chỉ gắn vào món khi bấm "Lưu món". */
    async function changePhoto(file) {
        const url = URL.createObjectURL(file);
        const target = ed;
        try {
            const im = new Image();
            im.src = url;
            try { await im.decode(); } catch (e) { throw new Error('Không đọc được ảnh này. Hãy chọn ảnh JPG hoặc PNG.'); }
            const k = Math.min(1, 1600 / Math.max(im.naturalWidth, im.naturalHeight));
            const cv = document.createElement('canvas');
            cv.width = Math.round(im.naturalWidth * k);
            cv.height = Math.round(im.naturalHeight * k);
            const ctx = cv.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, cv.width, cv.height);
            ctx.drawImage(im, 0, 0, cv.width, cv.height);
            const r = await cmsApi({ action: 'upload_dish_image', menu_id: 0, dish_name: target.draft.menu_name_vi || target.draft.menu_name, filename: 'mon.jpg', image_base64: cv.toDataURL('image/jpeg', 0.86) });
            target.draft.image_url = r.image_url;
            if (ed === target) $('mpPhoto').src = r.image_url;
            toast('Đã tải ảnh. Bấm "Lưu món" để dùng ảnh này.');
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    // ---------- Ghi chú nhanh ----------
    const splitTags = (s) => String(s || '').split(',').map((x) => x.trim()).filter(Boolean);
    function openNotes() {
        openEditor({ kind: 'notes', title: 'Ghi chú nhanh', sub: 'Nút 1 chạm dưới mỗi món trên POS', orig: {}, draft: { kitchen: splitTags(S.cms.quick_modifiers_kitchen), bar: splitTags(S.cms.quick_modifiers_bar), warn: S.cms.wait_warning_minutes, over: S.cms.wait_overdue_minutes } });
    }
    const tagList = (key, list) => list.map((t, i) => `<button type="button" class="mp-tag" data-act="tag-del" data-k="${key}" data-v="${i}" aria-label="Bỏ ${esc(t)}">${esc(t)}<i aria-hidden="true">×</i></button>`).join('') + `<button type="button" class="mp-tag add" data-act="tag-add" data-k="${key}">+ Thêm</button>`;
    const drawTags = (key) => { $('mpTags_' + key).innerHTML = tagList(key, ed.draft[key]); };
    function notesForm(d) {
        const box = (label, key) => `<div class="mp-f"><div class="mp-l">${label}</div><div class="mp-tags" id="mpTags_${key}">${tagList(key, d[key])}</div></div>`;
        return box('Món bếp', 'kitchen') + box('Đồ uống', 'bar')
            + `<section class="mp-card" style="padding:14px;display:flex;flex-direction:column;gap:10px"><b style="font-size:14px">Báo bàn chờ lâu (phút)</b><div class="mp-g2">${field('Đổi sang màu cam', 'warn', d.warn, 'type="number" inputmode="numeric" min="3" max="180"', 'strong')}${field('Đổi sang màu đỏ', 'over', d.over, 'type="number" inputmode="numeric" min="3" max="180"', 'strong')}</div></section>`;
    }
    function commitTag(input) {
        const key = input.dataset.tag;
        const add = splitTags(input.value).filter((t) => !ed.draft[key].some((x) => norm(x) === norm(t)));
        ed.draft[key].push(...add);
        drawTags(key);
        return add.length > 0;
    }
    async function saveNotes() {
        document.querySelectorAll('#mpForm input[data-tag]').forEach(commitTag);
        const d = ed.draft;
        const warn = Number(d.warn), over = Number(d.over);
        if (!Number.isInteger(warn) || !Number.isInteger(over) || warn < 3 || over > 180) throw new Error('Số phút phải là số nguyên từ 3 đến 180.');
        if (over <= warn) throw new Error('Số phút màu đỏ phải lớn hơn số phút màu cam.');
        const settings = { quick_modifiers_kitchen: d.kitchen.join(', '), quick_modifiers_bar: d.bar.join(', '), wait_warning_minutes: String(warn), wait_overdue_minutes: String(over) };
        await cmsApi({ action: 'save_cms_settings', settings });
        Object.assign(S.cms, settings);
        closeEditor(true);
        toast('Đã lưu ghi chú nhanh. POS dùng ngay khi tải lại.');
    }

    // ---------- Tab Máy in ----------
    /** Cùng quy tắc với BambooPrintService::getStationPrinter, chỉ để hiển thị. */
    function printerFor(station) {
        const on = S.printers.filter((p) => p.is_enabled).sort((a, b) => (b.is_default - a.is_default) || (a.id - b.id));
        return on.find((p) => p.station === station) || on[0] || null;
    }
    const CONN = { usb_browser: 'USB', bluetooth_rawbt: 'Bluetooth' };
    const prnSub = (p) => [p.connection_type === 'lan' ? p.ip_address : (CONN[p.connection_type] || p.connection_type), `giấy ${parseInt(p.paper_width, 10)} mm`, p.is_enabled ? (p.auto_print ? 'tự động in' : 'in bằng tay') : 'đang tắt'].filter(Boolean).join(' · ');
    const JOB = { kitchen: 'phiếu bếp', bar: 'phiếu bar', receipt: 'hoá đơn', cashier: 'hoá đơn', proforma: 'phiếu tạm tính' };
    const jobTable = (j) => !j.table ? `Phiếu #${j.id}` : /^(bàn|mang|table|khách)/i.test(j.table) ? j.table : `Bàn ${j.table}`;
    const jobName = (j) => `${jobTable(j)} · ${JOB[j.station] || 'phiếu ' + j.station}`;

    function renderRelay() {
        const age = live.relay ? serverNow() - live.relay : null;
        const ok = age !== null && age <= 60;
        $('mpRelay').innerHTML = `<span class="mp-dot ${ok ? '' : 'bad'}"></span><div><b>${ok ? 'Dịch vụ in đang chạy' : 'Dịch vụ in mất tín hiệu'}</b><small>${ok ? `Laptop quán · tín hiệu ${ago(age)} trước` : (age === null ? 'Hơn 10 phút chưa có tín hiệu.' : `Tín hiệu cuối ${ago(age)} trước.`) + ' Kiểm tra laptop quán và mạng.'}</small></div>`;
    }
    function renderJobs() {
        const w = live.waiting;
        $('mpAlert').hidden = !w.length;
        if (w.length) {
            const oldest = Math.min(...w.map((j) => j.ts));
            const kinds = new Set(w.map((j) => JOB[j.station] || 'phiếu'));
            const kind = kinds.size === 1 ? [...kinds][0] : 'phiếu';
            $('mpAlert').innerHTML = `<div><b>${w.length} ${esc(kind)} chưa in, ${ago(serverNow() - oldest)}</b><br>${w.slice(0, 3).map((j) => `${esc(jobTable(j))} · ${hhmm(j.ts)}${j.items ? ` · ${j.items} món` : ''}`).join('<br>')}${w.length > 3 ? `<br>và ${w.length - 3} phiếu khác` : ''}</div><button type="button" class="mp-pri" data-act="reprint-all">In lại ngay</button>`;
        }
        const list = ui.allJobs ? live.jobs : live.jobs.slice(0, 5);
        const state = (j) => j.status === 'printed' ? '<span class="ok">Đã in</span>'
            : j.status === 'pending' && serverNow() - j.ts <= 120 ? '<span class="wait">Đang gửi</span>'
            : `<button type="button" class="mp-btn" data-act="reprint" data-id="${j.id}" aria-label="In lại ${esc(jobName(j))}">In lại</button>`;
        const sub = (j) => [j.status === 'failed' ? 'In lỗi' : j.status === 'pending' && serverNow() - j.ts > 120 ? 'Chưa in' : '', j.items ? `${j.items} món` : '', dayKey(j.ts) === dayKey(serverNow()) ? '' : vn(j.ts, { day: '2-digit', month: '2-digit' })].filter(Boolean).join(' · ');
        $('mpJobs').innerHTML = `<div class="mp-card-h" style="min-height:44px"><b style="font-size:14px">Phiếu gần đây</b>${live.jobs.length > 5 ? `<button type="button" class="mp-link" data-act="jobs-all">${ui.allJobs ? 'Thu gọn' : 'Xem tất cả'}</button>` : ''}</div>`
            + (list.length ? list.map((j) => `<div class="mp-job"><time>${hhmm(j.ts)}</time><div><b>${esc(jobName(j))}</b><small>${esc(sub(j))}</small></div>${state(j)}</div>`).join('') : '<div class="mp-empty">Chưa có phiếu nào.</div>');
    }
    function renderPrinters() {
        const card = (p) => `<section class="mp-card mp-prn"><div class="mp-prn-h"><div><b>${esc(p.name)}</b><small>${esc(prnSub(p))}</small></div><button type="button" class="mp-btn" data-act="prn-test" data-id="${p.id}">In thử</button><button type="button" class="mp-btn" data-act="prn" data-id="${p.id}">Sửa</button></div></section>`;
        const name = (st) => esc(printerFor(st)?.name || (S.printers.length ? 'Chưa bật máy in nào' : 'Chưa có máy in'));
        const routes = `<section class="mp-card">${[['Phiếu bếp', 'kitchen'], ['Phiếu bar', 'bar'], ['Hoá đơn khách', 'cashier']].map(([t, st]) => `<div class="mp-route"><b>${t}</b><span>${name(st)}</span></div>`).join('')}</section>`;
        $('mpPrinters').innerHTML = (S.printers.map(card).join('') || '<section class="mp-card mp-empty">Chưa có máy in. Bấm "+ Thêm máy".</section>') + routes;
        $('mpGlobalSum').textContent = `${textOf(FONTS, S.cms.printer_font_family)} · ${textOf(SIZES, S.cms.printer_font_size)} ›`;
    }
    const renderMayin = () => { renderRelay(); renderJobs(); renderPrinters(); };

    /** Đọc lại phiếu và tín hiệu dịch vụ in từ chính trang này, không cần thêm đường dẫn mới trên máy chủ. */
    async function refreshLive() {
        const res = await fetch('/admin/bamboo/menu-printers?tab=mayin', { credentials: 'same-origin', headers: { Accept: 'text/html' } });
        if (!res.ok) return;
        const node = new DOMParser().parseFromString(await res.text(), 'text/html').getElementById('mpLive');
        if (!node) return;
        live = JSON.parse(node.textContent);
        liveAt = Date.now();
        renderRelay();
        renderJobs();
    }
    setInterval(() => { if (ui.tab === 'mayin' && !document.hidden) refreshLive().catch(() => {}); }, 20000);
    setInterval(() => { if (ui.tab === 'mayin' && !document.hidden) renderRelay(); }, 5000);

    async function reprint(ids) {
        let ok = 0;
        for (const id of ids) { await posApi({ action: 'reprint_print_job', job_id: id }); ok++; }
        toast(`Đã gửi lại ${ok} phiếu. Phiếu ra khi dịch vụ in đang chạy.`);
        await refreshLive().catch(() => {});
    }

    // ---------- Sửa / thêm máy in ----------
    function openPrinter(id) {
        const orig = S.printers.find((p) => p.id === id) || { id: 0, name: '', station: 'kitchen', connection_type: 'lan', ip_address: '', port: 9100, paper_width: '80mm', copies: 1, auto_print: true, is_default: !S.printers.length, is_enabled: true, font_family: 'arial', font_size: 'standard', default_language: 'vi', footer_note: '', location_note: '', categories_summary: '' };
        openEditor({ kind: 'printer', title: orig.id ? 'Sửa máy in' : 'Thêm máy in', sub: orig.name, orig, draft: { ...orig } });
    }
    function printerForm(p) {
        const copies = [1, 2, 3].concat(p.copies > 3 ? [p.copies] : []).map((n) => [n, n]);
        return field('Tên máy in', 'name', p.name)
            + seg('Cách kết nối', 'connection_type', p.connection_type, [['lan', 'Wi-Fi / LAN'], ['usb_browser', 'USB'], ['bluetooth_rawbt', 'Bluetooth']])
            + `<div class="mp-g21" id="mpLan" ${p.connection_type === 'lan' ? '' : 'hidden'}>${field('Địa chỉ IP', 'ip_address', p.ip_address, 'inputmode="decimal" autocomplete="off"')}${field('Cổng', 'port', p.port, 'type="number" inputmode="numeric" min="1" max="65535"')}</div>`
            + seg('Khổ giấy', 'paper_width', p.paper_width, [['80mm', '80 mm'], ['58mm', '58 mm']])
            + seg('Số liên mỗi lần', 'copies', p.copies, copies)
            + `<section class="mp-card">${toggle('Tự in khi có món mới', 'auto_print', p.auto_print)}${toggle('Đang dùng máy này', 'is_enabled', p.is_enabled, true)}</section>`
            + '<section class="mp-card" style="padding:2px 14px">'
            + more('prn', 'Thêm', 'Mở', seg('Máy này in phiếu của', 'station', p.station, [['kitchen', 'Bếp'], ['bar', 'Bar'], ['cashier', 'Thu ngân']])
                + toggle('Máy mặc định', 'is_default', p.is_default, true)
                + field('Vị trí đặt máy', 'location_note', p.location_note)
                + field('Chữ cuối phiếu', 'footer_note', p.footer_note)
                + `<div class="mp-g2">${select('Phông chữ', 'font_family', p.font_family, FONTS)}${select('Cỡ chữ', 'font_size', p.font_size, SIZES)}</div>`
                + select('Ngôn ngữ phiếu', 'default_language', p.default_language, [...LANGS, ['dynamic', 'Theo ngôn ngữ thu ngân chọn']])
                + (p.id ? '<button type="button" class="mp-btn mp-btn-red" data-act="prn-del">Xoá máy in này</button>' : ''), true)
            + '</section>';
    }
    async function savePrinter() {
        const p = ed.draft;
        if (!p.name.trim()) throw new Error('Nhập tên máy in.');
        if (p.connection_type === 'lan' && !/^(\d{1,3}\.){3}\d{1,3}$/.test(p.ip_address.trim())) throw new Error('Địa chỉ IP chưa đúng, ví dụ 192.168.1.199.');
        if (!(Number(p.port) >= 1 && Number(p.port) <= 65535)) throw new Error('Cổng chưa đúng, thường là 9100.');
        if (ed.orig.is_enabled && !p.is_enabled && !S.printers.some((x) => x.id !== p.id && x.is_enabled)) throw new Error('Đây là máy in duy nhất đang dùng, tắt đi thì phiếu không in được.');
        const { id, ...rest } = p;
        // Đổi bếp/bar/thu ngân thì để máy chủ tự ghi lại phần tóm tắt danh mục của trạm mới.
        if (p.station !== ed.orig.station) rest.categories_summary = '';
        await cmsApi({ action: 'save_printer', printer_id: id, ...rest, port: Number(p.port), copies: Number(p.copies) });
        reload('Đã lưu máy in.');
    }
    async function testPrinter(id) {
        const r = await cmsApi({ action: 'test_printer', printer_id: id });
        toast(r.message || 'Đã gửi phiếu in thử.');
        await refreshLive().catch(() => {});
    }

    // ---------- Cài đặt chung khi in ----------
    function openGlobal() {
        openEditor({ kind: 'global', title: 'Cài đặt chung khi in', sub: 'Dùng cho phiếu và hoá đơn in ra', orig: {}, draft: { font: S.cms.printer_font_family, size: S.cms.printer_font_size, paper: S.cms.printer_paper_width, lang: S.cms.printer_default_lang } });
    }
    const globalForm = (d) => select('Phông chữ', 'font', d.font, FONTS) + seg('Cỡ chữ', 'size', d.size, SIZES) + seg('Khổ giấy', 'paper', d.paper, [['80mm', '80 mm'], ['58mm', '58 mm']]) + select('Ngôn ngữ hoá đơn', 'lang', d.lang, LANGS);
    async function saveGlobal() {
        const d = ed.draft;
        const v = { printer_font_family: d.font, printer_font_size: d.size, printer_paper_width: d.paper, printer_default_lang: d.lang };
        await cmsApi({ action: 'save_global_printer_settings', ...v });
        Object.assign(S.cms, v);
        closeEditor(true);
        renderPrinters();
        toast('Đã lưu cài đặt chung khi in.');
    }

    const FORMS = {
        dish: { body: dishForm, save: 'Lưu món', run: saveDish },
        notes: { body: notesForm, save: 'Lưu', run: saveNotes },
        printer: { body: printerForm, save: 'Lưu máy in', run: savePrinter },
        global: { body: globalForm, save: 'Lưu', run: saveGlobal },
    };

    // ---------- Điều hướng & sự kiện ----------
    function reload(msg) {
        ed = null;
        try { sessionStorage.setItem('mpToast', msg); } catch (e) {}
        window.location.reload();
    }
    function setTab(tab) {
        if (ed && !canLeave()) return;
        ed = null;
        ui.tab = tab;
        $('mpTitle').textContent = tab === 'mon' ? 'Món ăn' : (tab === 'dichvu' ? 'Dịch vụ nhanh' : 'Máy in');
        $('mpTabMon').hidden = tab !== 'mon';
        $('mpTabDichvu').hidden = tab !== 'dichvu';
        $('mpTabMayin').hidden = tab !== 'mayin';
        document.querySelectorAll('#mpRoot [data-tabonly]').forEach((b) => { b.hidden = b.dataset.tabonly !== tab; });
        document.querySelectorAll('#mpRoot .mp-tab').forEach((b) => b.setAttribute('aria-selected', String(b.dataset.v === tab)));
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
        paintEditor();
        if (tab === 'mon') renderMon();
        else if (tab === 'dichvu') renderDichvu();
        else renderMayin();
    }

    const ACT = {
        tab: (b) => { if (b.dataset.v !== ui.tab) setTab(b.dataset.v); },
        cat: (b) => { ui.cat = b.dataset.v; renderChips(); renderDishes(); },
        stock: (b) => busy(b, () => setStock(Number(b.dataset.id), Number(b.dataset.v))),
        dish: (b) => openDish(Number(b.dataset.id)),
        'dish-new': newDish,
        'qs-new': () => openQsSheet(null),
        'qs-open': (b) => qsOpenRow(Number(b.dataset.id)),
        'qs-toggle': (b) => qsToggleRow(Number(b.dataset.id), b.dataset.next === '1'),
        'qs-sort': () => { qsSorting = !qsSorting; $('mpQsSortBtn').textContent = qsSorting ? 'Xong' : 'Sắp xếp'; paintDichvu(); },
        'qs-up': (b) => qsMoveRow(Number(b.dataset.id), -1),
        'qs-down': (b) => qsMoveRow(Number(b.dataset.id), 1),
        notes: openNotes,
        photo: () => $('mpFile').click(),
        prn: (b) => openPrinter(Number(b.dataset.id)),
        'prn-new': () => openPrinter(0),
        'prn-test': (b) => busy(b, () => testPrinter(Number(b.dataset.id))),
        'prn-del': (b) => {
            if (!window.confirm(`Xoá máy in "${ed.orig.name}"? Không khôi phục lại được.`)) return;
            return busy(b, async () => { await cmsApi({ action: 'delete_printer', printer_id: ed.orig.id }); reload('Đã xoá máy in.'); });
        },
        global: openGlobal,
        reprint: (b) => busy(b, () => reprint([Number(b.dataset.id)])),
        'reprint-all': (b) => busy(b, () => reprint(live.waiting.map((j) => j.id))),
        'jobs-all': () => { ui.allJobs = !ui.allJobs; renderJobs(); },
        close: () => closeEditor(),
        dim: (b, e) => { if (e.target === b) closeEditor(); },
        save: (b) => busy(b, async () => { $('mpErr').hidden = true; await FORMS[ed.kind].run(); }),
        seg: (b) => {
            const k = b.dataset.k;
            const v = typeof ed.start[k] === 'number' ? Number(b.dataset.v) : b.dataset.v;
            ed.draft[k] = v;
            if (k === 'is_sold_out') ed.stockTouched = true;
            if (k === 'connection_type') $('mpLan').hidden = v !== 'lan';
            press(k, v);
        },
        switch: (b) => { const on = b.getAttribute('aria-checked') !== 'true'; b.setAttribute('aria-checked', String(on)); ed.draft[b.dataset.k] = on; },
        more: (b) => { const box = $('mpMore_' + b.dataset.v); box.hidden = !box.hidden; b.setAttribute('aria-expanded', String(!box.hidden)); },
        'tag-del': (b) => { ed.draft[b.dataset.k].splice(Number(b.dataset.v), 1); drawTags(b.dataset.k); },
        'tag-add': (b) => {
            const input = document.createElement('input');
            input.dataset.tag = b.dataset.k;
            input.maxLength = 40;
            input.setAttribute('aria-label', 'Ghi chú mới');
            b.replaceWith(input);
            input.focus();
        },
    };

    document.addEventListener('click', async (e) => {
        const b = e.target.closest('.mp [data-act]');
        if (!b) return;
        try { await ACT[b.dataset.act](b, e); } catch (err) { if (ed && b.closest('#mpSheetHost, #mpPanel')) showErr(err.message); else toast(err.message, true); }
    });
    document.addEventListener('input', (e) => {
        const t = e.target;
        if (t.id === 'mpSearch') { renderDishes(); return; }
        if (!ed || !t.dataset?.k || !t.closest('#mpForm')) return;
        if (t.dataset.k === 'menu_price') {
            const digits = t.value.replace(/\D/g, '').slice(0, 9);
            ed.draft.menu_price = digits === '' ? '' : Number(digits);
            t.value = digits === '' ? '' : money(digits);
            return;
        }
        ed.draft[t.dataset.k] = typeof ed.start[t.dataset.k] === 'number' && t.value !== '' ? Number(t.value) : t.value;
    });
    document.addEventListener('change', (e) => {
        if (e.target.id !== 'mpFile' || !e.target.files[0]) return;
        const file = e.target.files[0];
        e.target.value = '';
        busy(document.querySelector('[data-act="photo"]'), () => changePhoto(file)).catch((err) => showErr(err.message));
    });
    document.addEventListener('keydown', (e) => {
        if (e.target.dataset?.tag) {
            if (e.key === 'Enter') { e.preventDefault(); const k = e.target.dataset.tag; if (commitTag(e.target)) document.querySelector(`[data-act="tag-add"][data-k="${k}"]`).click(); return; }
            if (e.key === 'Escape') { e.stopPropagation(); drawTags(e.target.dataset.tag); return; }
        }
        if (e.key === 'Escape' && ed && !inPanel()) closeEditor();
    });
    document.addEventListener('focusout', (e) => { if (e.target.dataset?.tag && ed && e.target.isConnected) commitTag(e.target); });
    // Ảnh hỏng thì hiện logo (sự kiện error không nổi bọt nên bắt ở pha capture).
    document.addEventListener('error', (e) => { const i = e.target; if (i.dataset && 'fallback' in i.dataset) { delete i.dataset.fallback; i.src = LOGO; } }, true);
    desktop.addEventListener('change', () => { paintEditor(); renderDishes(); });
    window.addEventListener('beforeunload', (e) => { if (dirty()) e.preventDefault(); });

    const initTabParam = new URLSearchParams(window.location.search).get('tab');
    setTab(initTabParam === 'mayin' ? 'mayin' : (initTabParam === 'dichvu' ? 'dichvu' : 'mon'));

    // ---------- AG-P057 Dịch vụ nhanh ----------
    let qsAdminItems = [];
    let qsSorting = false;
    async function renderDichvu() {
        const host = $('mpQsList');
        if (!host) return;
        host.innerHTML = '<div class="mp-empty">Đang tải...</div>';
        try {
            const res = await fetch('/bamboo/api/admin/quick-services', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const d = await res.json();
            if (!res.ok || !d.ok) throw new Error(d.message || '');
            qsAdminItems = Array.isArray(d.items) ? d.items : [];
            paintDichvu();
        } catch (e) {
            host.innerHTML = '<div class="mp-empty">Không tải được danh sách dịch vụ</div>';
        }
    }
    function paintDichvu() {
        const host = $('mpQsList');
        if (!host) return;
        if (!qsAdminItems.length) {
            host.innerHTML = '<div class="mp-empty">Chưa có dịch vụ nhanh nào</div>';
            return;
        }
        host.innerHTML = qsAdminItems.map((it, idx) => {
            const priceLabel = it.ask_price ? 'nhập giá' : Number(it.price || 0).toLocaleString('vi-VN');
            const bgOn = it.is_enabled ? '#0E7C86' : '#C9C4BA';
            const knobLeft = it.is_enabled ? '22px' : '2px';
            return `<div class="mp-row ${idx === qsAdminItems.length - 1 ? 'last' : ''}" style="min-height:60px; align-items:center; gap:8px;">
                <button type="button" data-act="qs-open" data-id="${it.id}" style="flex:1 1 auto; min-width:0; border:0; background:transparent; text-align:left; padding:6px 0; cursor:pointer;">
                    <b style="display:block; font-size:15px; color:var(--ink);">${esc(it.name)}</b>
                    <small style="display:block; font-size:12.5px; color:var(--mut);">${esc(it.source_label || '')}</small>
                </button>
                ${qsSorting ? `<button type="button" class="mp-btn" data-act="qs-up" data-id="${it.id}" aria-label="Đưa ${esc(it.name)} lên" ${idx === 0 ? 'disabled' : ''} style="width:44px; height:44px; padding:0; flex:none;">▲</button>
                <button type="button" class="mp-btn" data-act="qs-down" data-id="${it.id}" aria-label="Đưa ${esc(it.name)} xuống" ${idx === qsAdminItems.length - 1 ? 'disabled' : ''} style="width:44px; height:44px; padding:0; flex:none;">▼</button>` : `
                <span style="font-size:14.5px; font-weight:700; color:${it.ask_price ? 'var(--mut)' : 'var(--ink)'}; white-space:nowrap;">${priceLabel}</span>
                <button type="button" role="switch" aria-checked="${it.is_enabled}" data-act="qs-toggle" data-id="${it.id}" data-next="${it.is_enabled ? '0' : '1'}" aria-label="Hiện ${esc(it.name)} trên POS" style="width:52px; height:44px; padding:0 3px; border:0; background:transparent; flex:none; cursor:pointer;">
                    <span style="display:block; position:relative; width:46px; height:26px; border-radius:999px; background:${bgOn};"><span style="position:absolute; top:2px; left:${knobLeft}; width:22px; height:22px; border-radius:50%; background:#fff;"></span></span>
                </button>`}
            </div>`;
        }).join('');
    }
    function qsOpenRow(id) {
        const it = qsAdminItems.find((x) => Number(x.id) === Number(id));
        if (!it) return;
        if (it.is_menu_linked && it.menu_id) {
            openDish(it.menu_id);
            return;
        }
        openQsSheet(it);
    }
    async function qsToggleRow(id, nextEnabled) {
        const res = await fetch('/bamboo/api/admin/quick-services/save', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ id, is_enabled: nextEnabled }),
        });
        if (!res.ok) { toast('Chưa lưu được, thử lại', true); return; }
        toast(nextEnabled ? 'Đã bật dịch vụ' : 'Đã ẩn dịch vụ khỏi POS');
        renderDichvu();
    }
    async function qsMoveRow(id, dir) {
        const idx = qsAdminItems.findIndex((x) => Number(x.id) === Number(id));
        if (idx < 0) return;
        const swapIdx = idx + dir;
        if (swapIdx < 0 || swapIdx >= qsAdminItems.length) return;
        const copy = [...qsAdminItems];
        const tmp = copy[idx];
        copy[idx] = copy[swapIdx];
        copy[swapIdx] = tmp;
        qsAdminItems = copy;
        paintDichvu();
        const res = await fetch('/bamboo/api/admin/quick-services/reorder', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ ids: copy.map((x) => x.id) }),
        });
        if (!res.ok) { toast('Chưa lưu được thứ tự, thử lại', true); renderDichvu(); }
    }
    function openQsSheet(item) {
        const host = $('mpSheetHost');
        const isEdit = !!item;
        const askInit = item ? item.ask_price : false;
        host.innerHTML = `<div style="position:fixed;inset:0;background:rgba(16,28,30,.45);z-index:1060;display:flex;align-items:flex-end;justify-content:center;" id="mpQsBackdrop">
            <div style="background:#fff;width:100%;max-width:460px;border-radius:20px 20px 0 0;padding:18px 16px 24px;display:flex;flex-direction:column;gap:12px;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <h2 style="margin:0;font-size:18px;">${isEdit ? 'Sửa dịch vụ nhanh' : 'Thêm dịch vụ nhanh'}</h2>
                    <button type="button" class="mp-btn" id="mpQsCloseBtn">Đóng</button>
                </div>
                <div class="mp-f">
                    <label>Tên dịch vụ</label>
                    <input type="text" id="mpQsName" maxlength="100" value="${esc(item?.name || '')}" placeholder="VD: Gửi xe máy">
                </div>
                <div class="mp-f">
                    <label>Giá (₫)</label>
                    <input type="number" id="mpQsPrice" min="1000" step="1000" value="${item && item.price ? item.price : ''}" ${askInit ? 'disabled' : ''} placeholder="10000">
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;min-height:44px;cursor:pointer;">
                    <input type="checkbox" id="mpQsAsk" ${askInit ? 'checked' : ''} style="width:20px;height:20px;">
                    Hỏi giá khi bán (nhập giá trên POS)
                </label>
                <button type="button" class="mp-pri" id="mpQsSaveBtn">Lưu</button>
            </div>
        </div>`;
        $('mpQsCloseBtn').onclick = () => { host.innerHTML = ''; };
        $('mpQsBackdrop').onclick = (e) => { if (e.target.id === 'mpQsBackdrop') host.innerHTML = ''; };
        $('mpQsAsk').onchange = (e) => { $('mpQsPrice').disabled = e.target.checked; if (e.target.checked) $('mpQsPrice').value = ''; };
        $('mpQsSaveBtn').onclick = async () => {
            const name = $('mpQsName').value.trim();
            const ask = $('mpQsAsk').checked;
            const price = ask ? null : Number($('mpQsPrice').value || 0);
            if (!name || (!ask && price <= 0)) { showErr('Vui lòng nhập tên và giá hợp lệ'); return; }
            const res = await fetch('/bamboo/api/admin/quick-services/save', {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ id: item?.id || 0, name, price, ask_price: ask }),
            });
            const d = await res.json().catch(() => ({}));
            if (!res.ok || !d.ok) { showErr(d.message || 'Lưu thất bại'); return; }
            host.innerHTML = '';
            toast('Đã lưu dịch vụ nhanh');
            renderDichvu();
        };
    }
    if (ui.tab === 'mon' && desktop.matches && S.menus.length) {
        const first = S.categories.map((c) => S.menus.find((m) => String(m.category_id) === String(c.category_id))).find(Boolean) || S.menus[0];
        openDish(first.menu_id);
    }
    try { const t = sessionStorage.getItem('mpToast'); if (t) { sessionStorage.removeItem('mpToast'); toast(t); } } catch (e) {}
})();
</script>
@endsection
