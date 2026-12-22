@extends('bamboo.admin.layouts.master')

@section('content')
@php
    $mpMenus = \Illuminate\Support\Facades\DB::table('menus')->orderBy('menu_id')->get();
    $mpCategories = \Illuminate\Support\Facades\Schema::hasTable('categories')
        ? \Illuminate\Support\Facades\DB::table('categories')->orderBy('category_id')->get()
        : collect();
    $mpPrinters = \Illuminate\Support\Facades\Schema::hasTable('bamboo_printers')
        ? \Illuminate\Support\Facades\DB::table('bamboo_printers')->orderBy('id')->get()
        : collect();
    $mpJobs = \Illuminate\Support\Facades\Schema::hasTable('bamboo_print_jobs')
        ? \Illuminate\Support\Facades\DB::table('bamboo_print_jobs')->orderByDesc('id')->limit(30)->get()
        : collect();
    $mpRelayLastSeen = \Illuminate\Support\Facades\Cache::get('bamboo_print_relay_last_seen_at');
@endphp
<style>
.mp-wrap { max-width: 1280px; margin: 0 auto; padding-bottom: 84px; font-family: 'Be Vietnam Pro', system-ui, sans-serif; }
.mp-tabs { display: flex; gap: 8px; background: #fff; padding: 8px; border-radius: 14px; border: 1px solid #E5E7EB; margin-bottom: 12px; }
.mp-tab { flex: 1; min-height: 44px; border: 0; border-radius: 10px; font-weight: 700; font-size: 14px; background: transparent; color: #4B5563; cursor: pointer; }
.mp-tab.active { background: #0E7C86; color: #fff; }
.mp-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 14px; padding: 14px; margin-bottom: 12px; }
.mp-search { width: 100%; min-height: 44px; border: 1px solid #D1D5DB; border-radius: 10px; padding: 8px 12px; font-size: 14px; }
.mp-chips { display: flex; gap: 8px; overflow-x: auto; padding: 10px 0 4px; -webkit-overflow-scrolling: touch; }
.mp-chip { flex: 0 0 auto; min-height: 44px; padding: 8px 14px; border-radius: 999px; border: 1px solid #D1D5DB; background: #fff; font-size: 13px; font-weight: 600; color: #374151; cursor: pointer; white-space: nowrap; }
.mp-chip.active { background: #0E7C86; border-color: #0E7C86; color: #fff; }
.mp-chip.soldout.active { background: #DC2626; border-color: #DC2626; color: #fff; }
.mp-soldout-box { background: #FEF2F2; border: 1px solid #FECACA; border-radius: 14px; padding: 12px; margin-bottom: 12px; }
.mp-dish-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 0; border-bottom: 1px solid #F3F4F6; }
.mp-dish-row:last-child { border-bottom: 0; }
.mp-btn { min-height: 44px; padding: 8px 14px; border-radius: 10px; border: 1px solid #D1D5DB; background: #fff; font-weight: 600; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
.mp-btn-primary { background: #0E7C86; border-color: #0E7C86; color: #fff; }
.mp-btn-danger { background: #DC2626; border-color: #DC2626; color: #fff; }
.mp-btn-ok { background: #ECFDF5; border-color: #10B981; color: #065F46; }
.mp-btn-off { background: #FEF2F2; border-color: #EF4444; color: #991B1B; }
.mp-grid-2col { display: grid; grid-template-columns: 1fr; gap: 16px; }
@media (min-width: 992px) {
    .mp-grid-2col { grid-template-columns: 1.15fr 0.85fr; align-items: start; }
}
.mp-sheet-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 1050; display: flex; align-items: flex-end; justify-content: center; }
.mp-sheet { background: #fff; width: 100%; max-width: 560px; max-height: 90vh; border-radius: 18px 18px 0 0; display: flex; flex-direction: column; overflow: hidden; }
.mp-sheet-head { padding: 14px 16px; border-bottom: 1px solid #E5E7EB; display: flex; justify-content: space-between; align-items: center; font-weight: 700; font-size: 16px; }
.mp-sheet-body { padding: 14px 16px; overflow-y: auto; flex: 1; }
.mp-sheet-foot { padding: 12px 16px; border-top: 1px solid #E5E7EB; background: #fff; display: flex; gap: 8px; }
.mp-field { margin-bottom: 10px; }
.mp-field label { display: block; font-size: 12.5px; font-weight: 600; color: #374151; margin-bottom: 4px; }
.mp-field input, .mp-field select, .mp-field textarea { width: 100%; min-height: 44px; border: 1px solid #D1D5DB; border-radius: 10px; padding: 8px 10px; font-size: 14px; }
.d-none { display: none !important; }
</style>

<div class="mp-wrap">
    <div class="mp-tabs">
        <button type="button" class="mp-tab active" id="tabBtnMon" onclick="mpSwitchTab('mon')">Món ăn</button>
        <button type="button" class="mp-tab" id="tabBtnMayIn" onclick="mpSwitchTab('mayin')">Máy in</button>
    </div>

    <!-- TAB 1: MON AN -->
    <div id="tabMon">
        <div class="mp-grid-2col">
            <div>
                <div class="mp-card">
                    <div style="display:flex; gap:8px; align-items:center;">
                        <input type="text" id="mpSearchInput" class="mp-search" placeholder="Tìm món (tên Việt/Anh hoặc mã gõ tắt)..." oninput="mpRenderDishes()">
                        <button type="button" class="mp-btn mp-btn-primary" onclick="mpOpenDishEditor(null)">+ Thêm món</button>
                    </div>
                    <div class="mp-chips" id="mpCatChips"></div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:8px;">
                        <button type="button" class="mp-btn" onclick="mpOpenQuickNotes()">Ghi chú nhanh &amp; cảnh báo chờ</button>
                    </div>
                </div>

                <div id="mpSoldOutBox" class="mp-soldout-box d-none"></div>
                <div id="mpDishList" class="mp-card"></div>
            </div>

            <!-- Desktop right-hand editor panel -->
            <div id="mpDesktopEditorWrap" class="mp-card d-none d-lg-block">
                <div style="font-weight:700; font-size:15px; margin-bottom:10px;">Chọn một món bên trái để sửa nhanh</div>
            </div>
        </div>
    </div>

    <!-- TAB 2: MAY IN -->
    <div id="tabMayIn" class="d-none">
        <div id="mpUnprintedBox" class="mp-soldout-box d-none"></div>

        <div class="mp-card" style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
            <div>
                <div style="font-weight:700; font-size:14px;">Dịch vụ in (Print Relay)</div>
                <div id="mpRelayStatusText" style="font-size:13px; color:#6B7280;">Đang kiểm tra...</div>
            </div>
            <button type="button" class="mp-btn mp-btn-primary" onclick="mpOpenPrinterEditor(null)">+ Thêm máy in</button>
        </div>

        <div class="mp-card">
            <div style="font-weight:700; font-size:14px; margin-bottom:6px;">Nơi in từng loại phiếu (chỉ đọc)</div>
            <div id="mpRoutingSummary" style="font-size:13px; color:#374151;"></div>
        </div>

        <div id="mpPrintersList" class="mp-card"></div>
        <div id="mpRecentJobsList" class="mp-card"></div>
    </div>
</div>

<!-- Dish Editor Sheet -->
<div id="mpDishSheet" class="mp-sheet-backdrop d-none" onclick="if(event.target===this) mpCloseDishSheet()">
    <div class="mp-sheet">
        <div class="mp-sheet-head">
            <span id="mpDishSheetTitle">Sửa món</span>
            <button type="button" class="mp-btn" onclick="mpCloseDishSheet()">✕</button>
        </div>
        <div class="mp-sheet-body" id="mpDishFormBody"></div>
        <div class="mp-sheet-foot">
            <button type="button" class="mp-btn" style="flex:1;" onclick="mpCloseDishSheet()">Đóng</button>
            <button type="button" class="mp-btn mp-btn-primary" style="flex:2;" onclick="mpSaveDish()">Lưu món</button>
        </div>
    </div>
</div>

<!-- Quick Notes Sheet -->
<div id="mpQuickNotesSheet" class="mp-sheet-backdrop d-none" onclick="if(event.target===this) mpCloseQuickNotes()">
    <div class="mp-sheet">
        <div class="mp-sheet-head">
            <span>Ghi chú nhanh &amp; cảnh báo chờ</span>
            <button type="button" class="mp-btn" onclick="mpCloseQuickNotes()">✕</button>
        </div>
        <div class="mp-sheet-body">
            <div class="mp-field"><label>Ghi chú món bếp (phân cách dấu phẩy)</label><textarea id="mpQnKitchen" rows="2"></textarea></div>
            <div class="mp-field"><label>Ghi chú đồ uống (phân cách dấu phẩy)</label><textarea id="mpQnBar" rows="2"></textarea></div>
            <div class="mp-field"><label>Số phút báo bàn chờ lâu</label><input type="number" id="mpQnWaitMin" min="1" max="120"></div>
        </div>
        <div class="mp-sheet-foot">
            <button type="button" class="mp-btn" style="flex:1;" onclick="mpCloseQuickNotes()">Đóng</button>
            <button type="button" class="mp-btn mp-btn-primary" style="flex:2;" onclick="mpSaveQuickNotes()">Lưu cài đặt</button>
        </div>
    </div>
</div>

<!-- Printer Editor Sheet -->
<div id="mpPrinterSheet" class="mp-sheet-backdrop d-none" onclick="if(event.target===this) mpClosePrinterSheet()">
    <div class="mp-sheet">
        <div class="mp-sheet-head">
            <span id="mpPrinterSheetTitle">Sửa máy in</span>
            <button type="button" class="mp-btn" onclick="mpClosePrinterSheet()">✕</button>
        </div>
        <div class="mp-sheet-body" id="mpPrinterFormBody"></div>
        <div class="mp-sheet-foot">
            <button type="button" class="mp-btn mp-btn-danger d-none" id="mpDeletePrinterBtn" onclick="mpDeletePrinter()">Xoá</button>
            <button type="button" class="mp-btn" style="flex:1;" onclick="mpClosePrinterSheet()">Đóng</button>
            <button type="button" class="mp-btn mp-btn-primary" style="flex:2;" onclick="mpSavePrinter()">Lưu máy in</button>
        </div>
    </div>
</div>

<script>
const MP_STATE = {
    tab: 'mon',
    menus: @json($mpMenus),
    categories: @json($mpCategories),
    printers: @json($mpPrinters),
    jobs: @json($mpJobs),
    relayLastSeen: @json($mpRelayLastSeen),
    activeCat: 'all',
    onlySoldOut: false,
    editingDish: null,
    editingPrinter: null,
    cms: @json($cms ?? [])
};

function mpEsc(s) {
    return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function mpNorm(s) {
    return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase();
}

function mpSwitchTab(tab) {
    MP_STATE.tab = tab;
    document.getElementById('tabBtnMon').classList.toggle('active', tab === 'mon');
    document.getElementById('tabBtnMayIn').classList.toggle('active', tab === 'mayin');
    document.getElementById('tabMon').classList.toggle('d-none', tab !== 'mon');
    document.getElementById('tabMayIn').classList.toggle('d-none', tab !== 'mayin');
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url);
}

async function mpApi(payload) {
    const res = await fetch('/admin/bamboo-cms/action', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        body: JSON.stringify(payload),
    });
    const data = await res.json().catch(() => ({ ok: false, message: 'Lỗi kết nối máy chủ' }));
    if (!res.ok || !data.ok) {
        alert(data.message || 'Thao tác thất bại');
    }
    return data;
}

async function mpLoadAll() {
    mpRenderCats();
    mpRenderDishes();
    mpRenderPrinters();
}

function mpRenderCats() {
    const soldOutCount = MP_STATE.menus.filter(m => Number(m.is_sold_out) === 1).length;
    let html = `<button type="button" class="mp-chip ${MP_STATE.activeCat === 'all' && !MP_STATE.onlySoldOut ? 'active' : ''}" onclick="MP_STATE.activeCat='all';MP_STATE.onlySoldOut=false;mpRenderCats();mpRenderDishes();">Tất cả (${MP_STATE.menus.length})</button>`;
    html += `<button type="button" class="mp-chip soldout ${MP_STATE.onlySoldOut ? 'active' : ''}" onclick="MP_STATE.onlySoldOut=!MP_STATE.onlySoldOut;mpRenderCats();mpRenderDishes();">Đang hết (${soldOutCount})</button>`;
    for (const c of MP_STATE.categories) {
        html += `<button type="button" class="mp-chip ${String(MP_STATE.activeCat) === String(c.category_id) && !MP_STATE.onlySoldOut ? 'active' : ''}" onclick="MP_STATE.activeCat='${c.category_id}';MP_STATE.onlySoldOut=false;mpRenderCats();mpRenderDishes();">${c.name}</button>`;
    }
    document.getElementById('mpCatChips').innerHTML = html;
}

function mpRenderDishes() {
    const q = mpNorm(document.getElementById('mpSearchInput').value);
    const soldOutItems = MP_STATE.menus.filter(m => Number(m.is_sold_out) === 1);
    const soBox = document.getElementById('mpSoldOutBox');
    if (soldOutItems.length >= 1) {
        soBox.classList.remove('d-none');
        soBox.innerHTML = `<div style="font-weight:700;color:#991B1B;margin-bottom:6px;">Đang báo hết ${soldOutItems.length} món</div>` +
            soldOutItems.map(m => `<div class="mp-dish-row"><div><b>${m.menu_name_vi || m.menu_name}</b>${m.sold_out_at ? ` <small style="color:#6B7280;">từ ${String(m.sold_out_at).slice(11,16)}</small>` : ''}</div><button type="button" class="mp-btn mp-btn-ok" onclick="mpToggleSoldOut(${m.menu_id}, 0)">Mở bán lại</button></div>`).join('');
    } else {
        soBox.classList.add('d-none');
    }

    const filtered = MP_STATE.menus.filter(m => {
        if (MP_STATE.onlySoldOut && Number(m.is_sold_out) !== 1) return false;
        if (!MP_STATE.onlySoldOut && MP_STATE.activeCat !== 'all' && String(m.category_id) !== String(MP_STATE.activeCat)) return false;
        if (q) {
            const hay = mpNorm((m.menu_name_vi || '') + ' ' + (m.menu_name || '') + ' ' + (m.shorthand_aliases || ''));
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    document.getElementById('mpDishList').innerHTML = filtered.length
        ? filtered.map(m => {
            const isOut = Number(m.is_sold_out) === 1;
            return `<div class="mp-dish-row">
                <div style="flex:1;cursor:pointer;" onclick="mpOpenDishEditor(${m.menu_id})">
                    <div style="font-weight:700;">${m.menu_name_vi || m.menu_name}</div>
                    <div style="font-size:12.5px;color:#6B7280;">${Number(m.menu_price || 0).toLocaleString('vi-VN')} đ</div>
                </div>
                <button type="button" class="mp-btn ${isOut ? 'mp-btn-off' : 'mp-btn-ok'}" onclick="mpToggleSoldOut(${m.menu_id}, ${isOut ? 0 : 1})">${isOut ? 'Hết' : 'Còn'}</button>
            </div>`;
        }).join('')
        : '<div style="color:#6B7280;text-align:center;padding:16px;">Không tìm thấy món phù hợp.</div>';
}

async function mpToggleSoldOut(menuId, val) {
    await mpApi({ action: 'toggle_dish_sold_out', menu_id: menuId, is_sold_out: val });
    await mpLoadAll();
}

function mpOpenDishEditor(menuId) {
    const m = menuId ? MP_STATE.menus.find(x => Number(x.menu_id) === Number(menuId)) : { menu_id: 0, menu_name_vi: '', menu_name: '', menu_price: 0, category_id: MP_STATE.categories[0]?.category_id || 1, print_station: 'kitchen', menu_status: 1, is_sold_out: 0 };
    MP_STATE.editingDish = m;
    document.getElementById('mpDishSheetTitle').textContent = m.menu_id ? 'Sửa món' : 'Thêm món mới';
    document.getElementById('mpDishFormBody').innerHTML = `
        <div class="mp-field"><label>Tên tiếng Việt</label><input id="fMenuNameVi" value="${m.menu_name_vi || ''}"></div>
        <div class="mp-field"><label>Tên tiếng Anh</label><input id="fMenuName" value="${m.menu_name || ''}"></div>
        <div class="mp-field"><label>Giá bán (đ)</label><input type="number" id="fMenuPrice" value="${Number(m.menu_price || 0)}"></div>
        <div class="mp-field"><label>Danh mục</label><select id="fMenuCat">${MP_STATE.categories.map(c => `<option value="${c.category_id}" ${String(c.category_id)===String(m.category_id)?'selected':''}>${c.name}</option>`).join('')}</select></div>
        <div class="mp-field"><label>Phiếu in</label><select id="fMenuStation"><option value="kitchen" ${(m.printer_station||m.print_station)==='kitchen'?'selected':''}>Bếp</option><option value="bar" ${(m.printer_station||m.print_station)==='bar'?'selected':''}>Bar</option><option value="none" ${(m.printer_station||m.print_station)==='none'?'selected':''}>Không in</option></select></div>
        <details style="margin-top:8px;"><summary style="font-weight:600;cursor:pointer;">Mô tả, nguyên liệu, ghi chú thêm</summary>
            <div class="mp-field" style="margin-top:8px;"><label>Mô tả (VI)</label><textarea id="fDescVi">${mpEsc(m.menu_description_vi || '')}</textarea></div>
            <div class="mp-field"><label>Mô tả (EN)</label><textarea id="fDescEn">${mpEsc(m.menu_description || '')}</textarea></div>
            <div class="mp-field"><label>Nguyên liệu (VI)</label><input id="fIngVi" value="${mpEsc(m.ingredients_vi || '')}"></div>
            <div class="mp-field"><label>Nguyên liệu (EN)</label><input id="fIngEn" value="${mpEsc(m.ingredients_en || '')}"></div>
            <div class="mp-field"><label>Khẩu phần / Thời gian chế biến (phút)</label><input id="fPrepMin" type="number" value="${m.prep_time_minutes || 15}"></div>
            <div class="mp-field"><label>Mã gõ tắt</label><input id="fShorthand" value="${mpEsc(m.shorthand_aliases || '')}"></div>
        </details>
        <div style="font-size:12px;color:#6B7280;margin-top:8px;">Lưu ý: thay đổi trên website sẽ áp dụng ở lần cập nhật tiếp theo.</div>
    `;
    document.getElementById('mpDishSheet').classList.remove('d-none');
}
function mpCloseDishSheet() { document.getElementById('mpDishSheet').classList.add('d-none'); }

async function mpSaveDish() {
    const m = MP_STATE.editingDish || {};
    const payload = {
        action: m.menu_id ? 'save_menu_item' : 'create_menu_item',
        menu_id: m.menu_id || 0,
        menu_name_vi: document.getElementById('fMenuNameVi').value,
        menu_name: document.getElementById('fMenuName').value,
        menu_price: document.getElementById('fMenuPrice').value,
        category_id: document.getElementById('fMenuCat').value,
        printer_station: document.getElementById('fMenuStation').value,
        menu_description_vi: document.getElementById('fDescVi').value,
        menu_description: document.getElementById('fDescEn').value,
        ingredients_vi: document.getElementById('fIngVi').value,
        ingredients_en: document.getElementById('fIngEn').value,
        serving_size: m.serving_size || '',
        prep_time_minutes: document.getElementById('fPrepMin').value,
        shorthand_aliases: document.getElementById('fShorthand').value,
        dietary_tags: m.dietary_tags || '',
        is_sold_out: m.is_sold_out ?? 0,
        menu_status: m.menu_status ?? 1,
    };
    const r = await mpApi(payload);
    if (r && r.ok) {
        mpCloseDishSheet();
        window.location.reload();
    }
}

function mpOpenQuickNotes() { document.getElementById('mpQuickNotesSheet').classList.remove('d-none'); }
function mpCloseQuickNotes() { document.getElementById('mpQuickNotesSheet').classList.add('d-none'); }
async function mpSaveQuickNotes() {
    const r = await mpApi({
        action: 'save_cms_settings',
        settings: {
            quick_modifiers_kitchen: document.getElementById('mpQnKitchen').value,
            quick_modifiers_bar: document.getElementById('mpQnBar').value,
            wait_warning_minutes: document.getElementById('mpQnWaitMin').value,
        }
    });
    if (r && r.ok) mpCloseQuickNotes();
}

function mpRenderPrinters() {
    const relayEl = document.getElementById('mpRelayStatusText');
    relayEl.innerHTML = MP_STATE.relayLastSeen ? `<span style="color:#059669;font-weight:700;">● Đang kết nối (${MP_STATE.relayLastSeen})</span>` : `<span style="color:#DC2626;font-weight:700;">● Dịch vụ in mất tín hiệu</span>`;

    const routing = MP_STATE.printers.map(p => `${p.name} (${p.station || 'all'})`).join(' · ') || 'Chưa có máy in';
    document.getElementById('mpRoutingSummary').textContent = routing;

    document.getElementById('mpPrintersList').innerHTML = MP_STATE.printers.length
        ? MP_STATE.printers.map(p => `<div class="mp-dish-row"><div><b>${p.name}</b> <small style="color:#6B7280;">${p.ip_address || ''}:${p.port || 9100}</small></div><button type="button" class="mp-btn" onclick="mpOpenPrinterEditor(${p.id})">Sửa</button></div>`).join('')
        : '<div style="color:#6B7280;">Chưa có máy in nào.</div>';
}

function mpOpenPrinterEditor(id) {
    const p = id ? MP_STATE.printers.find(x => Number(x.id) === Number(id)) : { id: 0, name: '', ip_address: '192.168.1.199', port: 9100, station: 'kitchen', paper_width: '80mm', is_enabled: 1 };
    MP_STATE.editingPrinter = p;
    document.getElementById('mpPrinterSheetTitle').textContent = p.id ? 'Sửa máy in' : 'Thêm máy in';
    document.getElementById('mpDeletePrinterBtn').classList.toggle('d-none', !p.id);
    document.getElementById('mpPrinterFormBody').innerHTML = `
        <div class="mp-field"><label>Tên máy in</label><input id="fPrName" value="${p.name || ''}"></div>
        <div class="mp-field"><label>Địa chỉ IP</label><input id="fPrIp" value="${p.ip_address || ''}"></div>
        <div class="mp-field"><label>Cổng (Port)</label><input type="number" id="fPrPort" value="${p.port || 9100}"></div>
        <div class="mp-field"><label>Trạm</label><select id="fPrStation"><option value="kitchen" ${p.station==='kitchen'?'selected':''}>Bếp</option><option value="bar" ${p.station==='bar'?'selected':''}>Bar</option><option value="cashier" ${p.station==='cashier'?'selected':''}>Thu ngân</option></select></div>
    `;
    document.getElementById('mpPrinterSheet').classList.remove('d-none');
}
function mpClosePrinterSheet() { document.getElementById('mpPrinterSheet').classList.add('d-none'); }
async function mpSavePrinter() {
    const p = MP_STATE.editingPrinter || {};
    const r = await mpApi({
        action: 'save_printer',
        printer_id: p.id || 0,
        name: document.getElementById('fPrName').value,
        ip_address: document.getElementById('fPrIp').value,
        port: document.getElementById('fPrPort').value,
        station: document.getElementById('fPrStation').value,
        paper_width: p.paper_width || '80mm',
        copies: p.copies || 1,
        auto_print: p.auto_print ?? 1,
        is_enabled: p.is_enabled ?? 1,
    });
    if (r && r.ok) {
        mpClosePrinterSheet();
        window.location.reload();
    }
}
async function mpDeletePrinter() {
    const p = MP_STATE.editingPrinter;
    if (!p || !confirm('Bạn có chắc muốn xoá máy in này?')) return;
    const r = await mpApi({ action: 'delete_printer', printer_id: p.id });
    if (r && r.ok) {
        mpClosePrinterSheet();
        window.location.reload();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const tab = new URLSearchParams(window.location.search).get('tab');
    if (tab === 'mayin') mpSwitchTab('mayin');
    mpLoadAll();
});
</script>
@endsection
