<script>
    const CMS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const SERVER_STAFF_TOKEN = @json($staffToken ?? '');
    if (SERVER_STAFF_TOKEN) {
        try { localStorage.setItem('bamboo_pos_token', SERVER_STAFF_TOKEN); } catch(e) {}
    }

    let currentContactPhone = '';
    let currentContactData = {};

    function formatCmsMoney(val) {
        return Number(val || 0).toLocaleString('vi-VN') + ' ₫';
    }

    function showCmsToast(msg) {
        const bodyEl = document.getElementById('cmsToastBody') || document.getElementById('portalToastMsg');
        if (bodyEl) bodyEl.innerText = msg;
        const toastEl = document.getElementById('cmsToast') || document.getElementById('portalToast');
        if (toastEl && typeof bootstrap !== 'undefined') {
            bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3200 }).show();
        }
    }

    function normalizeCmsPaymentMethod(pm) {
        const v = String(pm || '').trim().toLowerCase();
        if (['bamboo_bank', 'bank_qr', 'bank', 'transfer', 'bank_transfer', 'vietqr', 'qr'].includes(v)) {
            return 'bamboo_bank';
        }
        if (['bamboo_card', 'card', 'pos_card', 'credit_card'].includes(v)) {
            return 'bamboo_card';
        }
        return 'cod';
    }

    function openCustomerContactModal(name, phone, resData = null) {
        currentContactPhone = (phone || '').trim();
        const r = resData || {};
        currentContactData = {
            name: name || r.customer_name || 'Quý Khách',
            phone: currentContactPhone,
            code: r.reservation_code || 'BB-RESERVE',
            guests: r.guest_count || 2,
            date: r.reservation_date || 'Hôm nay',
            time: r.reservation_time || '17:30',
            zone: r.preferred_zone === 'beach' ? 'Khu Bãi Cát Ven Biển' : (r.preferred_zone === 'indoor' ? 'Khu Trong Nhà' : 'Khu vực bất kỳ'),
            depositAmount: parseFloat(r.deposit_amount || 200000)
        };

        if (document.getElementById('contactCustomerName')) {
            document.getElementById('contactCustomerName').innerText = currentContactData.name;
        }
        if (document.getElementById('contactCustomerPhone')) {
            document.getElementById('contactCustomerPhone').innerText = currentContactPhone || '(Chưa có số)';
        }
        if (document.getElementById('contactCustomerBookingCode')) {
            document.getElementById('contactCustomerBookingCode').innerText = 'Phiếu: #' + currentContactData.code;
        }
        if (document.getElementById('contactLinkPhone')) {
            document.getElementById('contactLinkPhone').href = 'tel:' + currentContactPhone;
        }

        // Build pre-composed templates
        const tplDeposit = `Dạ Bamboo Restaurant (Bãi biển Ông Lang, Phú Quốc) kính chào Anh/Chị ${currentContactData.name}! Nhà hàng xin trân trọng xác nhận đã nhận khoản đặt cọc giữ bàn ${formatCmsMoney(currentContactData.depositAmount)} cho bàn tiệc ${currentContactData.guests} khách vào lúc ${currentContactData.time} ngày ${currentContactData.date} (Mã bàn: #${currentContactData.code}). Khoản cọc này được cấn trừ 100% vào hóa đơn dùng bữa. 📍 Vị trí & Chỉ đường Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline hỗ trợ: 0989 259 626. Kính chúc Quý khách một buổi chiều hoàng hôn tuyệt đẹp!`;

        const tplReminder = `Dạ Bamboo Restaurant kính chào Anh/Chị ${currentContactData.name}! Bàn tiệc của Anh/Chị vào lúc ${currentContactData.time} hôm nay tại Bamboo Restaurant (Bãi biển Ông Lang) đã được chuẩn bị sẵn sàng. Kính mời Anh/Chị ghé sớm để ngắm trọn vẹn hoàng hôn biển đẹp nhất nhé ạ! 📍 Chỉ đường: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline: 0989 259 626.`;

        const tplLocation = `Dạ Bamboo Restaurant xin gửi Anh/Chị định vị và hướng dẫn đường đi: Nhà hàng tọa lạc ngay lối xuống bãi biển Dinh Bà, Ông Lang, Phú Quốc. Xe taxi, ô tô 4-16 chỗ vào tận nơi có bãi đỗ xe rộng rãi. 📍 Link Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline hỗ trợ: 0989 259 626.`;

        const tplEnglish = `Dear ${currentContactData.name}, Bamboo Restaurant (Ong Lang Beach, Phu Quoc) warmly confirms your table reservation #${currentContactData.code} for ${currentContactData.guests} guests on ${currentContactData.date} at ${currentContactData.time}. Your reservation deposit of ${formatCmsMoney(currentContactData.depositAmount)} has been received and will be 100% deducted from your dining bill. 📍 Location & Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline/WhatsApp: +84 989 259 626. We look forward to welcoming you!`;

        if (document.getElementById('cmsTplPreviewDeposit')) document.getElementById('cmsTplPreviewDeposit').innerText = tplDeposit;
        if (document.getElementById('cmsTplPreviewReminder')) document.getElementById('cmsTplPreviewReminder').innerText = tplReminder;
        if (document.getElementById('cmsTplPreviewLocation')) document.getElementById('cmsTplPreviewLocation').innerText = tplLocation;
        if (document.getElementById('cmsTplPreviewEnglish')) document.getElementById('cmsTplPreviewEnglish').innerText = tplEnglish;

        new bootstrap.Modal(document.getElementById('customerContactModal')).show();
    }

    function sendCmsContactTemplate(type, channel) {
        let msg = '';
        if (type === 'deposit') msg = document.getElementById('cmsTplPreviewDeposit')?.innerText;
        else if (type === 'reminder') msg = document.getElementById('cmsTplPreviewReminder')?.innerText;
        else if (type === 'location') msg = document.getElementById('cmsTplPreviewLocation')?.innerText;
        else if (type === 'english') msg = document.getElementById('cmsTplPreviewEnglish')?.innerText;

        if (!msg) return;

        const digitsOnly = currentContactPhone.replace(/[^0-9]/g, '');
        let intlPhone = digitsOnly;
        if (intlPhone.startsWith('0')) intlPhone = '84' + intlPhone.substring(1);

        let zaloPhone = digitsOnly;
        if (zaloPhone.startsWith('84') && zaloPhone.length >= 11) zaloPhone = '0' + zaloPhone.substring(2);

        if (channel === 'whatsapp') {
            const url = `https://wa.me/${intlPhone}?text=${encodeURIComponent(msg)}`;
            window.open(url, '_blank');
        } else if (channel === 'zalo') {
            navigator.clipboard?.writeText(msg).then(() => {
                showCmsToast('📋 Đã sao chép tin nhắn! Đang mở Zalo của khách... Hãy nhấn Dán (Ctrl+V) để gửi.');
            });
            const url = `https://zalo.me/${zaloPhone}`;
            window.open(url, '_blank');
        }
    }

    function copyCustomerPhone() {
        if (!currentContactPhone) return;
        navigator.clipboard?.writeText(currentContactPhone).then(() => {
            showCmsToast('📋 Đã sao chép số điện thoại: ' + currentContactPhone);
        });
    }

    async function setupThirtyTables() {
        if (!confirm('Hệ thống sẽ cập nhật cấu hình 30 bàn (10 bàn Trong Nhà và 20 bàn Ngoài Bãi Cát). Bạn có chắc chắn muốn thực hiện?')) return;
        showCmsToast('⏳ Đang cập nhật hệ thống 30 bàn...');
        try {
            const res = await callCmsApi({ action: 'setup_thirty_tables' });
            if (res.ok) {
                showCmsToast('✅ ' + res.message);
                setTimeout(() => reloadCurrentCmsTab('qr'), 500);
            } else {
                alert(res.message || 'Lỗi khi cấu hình 30 bàn');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    async function setupThirtyTablesStandard() {
        return setupThirtyTables();
    }

    async function regenerateAllQrTokens() {
        if (!confirm('Bạn có chắc chắn muốn làm mới mã bảo mật QR cho toàn bộ 30 bàn?\n\nLưu ý: Sau khi làm mới, bạn nên in lại bảng mã QR mới cho các bàn.')) return;
        showCmsToast('⏳ Đang làm mới mã bảo mật QR cho toàn bộ 30 bàn...');
        try {
            const res = await callCmsApi({ action: 'regenerate_qr_tokens' });
            if (res.ok) {
                showCmsToast('🔑 ' + (res.message || 'Đã làm mới mã bảo mật QR thành công!'));
                setTimeout(() => reloadCurrentCmsTab('qr'), 500);
            } else {
                alert(res.message || 'Lỗi khi làm mới mã QR');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

        const BAMBOO_SCREEN_ROUTES = {
        'overview': '/admin/bamboo',
        'dashboard': '/admin/bamboo',
        'revenue': '/admin/bamboo/revenue',
        'bestselling': '/admin/bamboo/best-selling',
        'best-selling': '/admin/bamboo/best-selling',
        'expenses': '/admin/bamboo/expenses/voice',
        'expenses-voice': '/admin/bamboo/expenses/voice',
        'expenses-reports': '/admin/bamboo/expenses/reports',
        'expenses-catalog': '/admin/bamboo/expenses/catalog',
        'menu': '/admin/bamboo/menu',
        'reservations': '/admin/bamboo/reservations',
        'qr': '/admin/bamboo/tables-qr',
        'tables-qr': '/admin/bamboo/tables-qr',
        'customers': '/admin/bamboo/customers',
        'cms': '/admin/bamboo/website-cms',
        'website-cms': '/admin/bamboo/website-cms',
        'happyhour': '/admin/bamboo/happy-hour',
        'happy-hour': '/admin/bamboo/happy-hour',
        'gallery': '/admin/bamboo/gallery',
        'printers': '/admin/bamboo/printers',
        'wifi': '/admin/bamboo/wifi'
    };

    function reloadCurrentCmsTab(preferredTab = null) {
        const currentUrl = new URL(window.location.href);
        const token = currentUrl.searchParams.get('token') || localStorage.getItem('bamboo_pos_token') || (typeof SERVER_STAFF_TOKEN !== 'undefined' ? SERVER_STAFF_TOKEN : '');
        if (preferredTab) {
            const cleanKey = String(preferredTab).replace('#tab-', '').trim();
            const targetPath = BAMBOO_SCREEN_ROUTES[cleanKey];
            if (targetPath) {
                window.location.href = targetPath + (token ? ('?token=' + encodeURIComponent(token)) : '');
                return;
            }
        }
        if (token && !currentUrl.searchParams.has('token')) {
            currentUrl.searchParams.set('token', token);
            window.location.href = currentUrl.toString();
            return;
        }
        window.location.reload();
    }

    function switchCmsTab(targetSelector) {
        const cleanKey = String(targetSelector || '').replace('#tab-', '').trim();
        const targetPath = BAMBOO_SCREEN_ROUTES[cleanKey] || '/admin/bamboo';
        const currentUrl = new URL(window.location.href);
        const token = currentUrl.searchParams.get('token') || localStorage.getItem('bamboo_pos_token') || (typeof SERVER_STAFF_TOKEN !== 'undefined' ? SERVER_STAFF_TOKEN : '');
        window.location.href = targetPath + (token ? ('?token=' + encodeURIComponent(token)) : '');
    }

    async function callCmsApi(payload) {
        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('token') || localStorage.getItem('bamboo_pos_token') || SERVER_STAFF_TOKEN || '';
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CMS_CSRF
        };
        if (token) {
            headers['X-Bamboo-Token'] = token;
            headers['Authorization'] = 'Bearer ' + token;
            if (typeof payload === 'object' && payload !== null && !payload.token) {
                payload.token = token;
            }
        }
        const endpoint = token ? `/bamboo/api/cms/action?token=${encodeURIComponent(token)}` : '/bamboo/api/cms/action';
        const res = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify(payload)
        });
        return await res.json();
    }

    const VIETNAM_BANK_MAP = {
        'vietinbank': 'ICB', 'viettinbank': 'ICB', 'icb': 'ICB', 'ctg': 'ICB', 'vietin': 'ICB', 'viettin': 'ICB',
        'vietcombank': 'VCB', 'vcb': 'VCB', 'vietcom': 'VCB',
        'bidv': 'BIDV', 'vba': 'VBA', 'agribank': 'VBA', 'agri': 'VBA',
        'mbbank': 'MB', 'mb': 'MB',
        'techcombank': 'TCB', 'tcb': 'TCB', 'techcom': 'TCB',
        'acb': 'ACB', 'vpbank': 'VPB', 'vpb': 'VPB',
        'tpbank': 'TPB', 'tpb': 'TPB',
        'sacombank': 'STB', 'stb': 'STB', 'sacom': 'STB',
        'hdbank': 'HDB', 'hdb': 'HDB',
        'vib': 'VIB', 'shb': 'SHB', 'eximbank': 'EIB', 'eib': 'EIB',
        'msb': 'MSB', 'seabank': 'SEAB', 'ocb': 'OCB', 'lpbank': 'LPB', 'lpb': 'LPB'
    };

    function normalizeBankCodeJs(raw) {
        if (!raw) return 'ICB';
        const cleaned = raw.toLowerCase().replace(/[^a-z0-9]/g, '');
        return VIETNAM_BANK_MAP[cleaned] || cleaned.toUpperCase();
    }

    function updateVietQrPreview() {
        const bankEl = document.getElementById('cmsBankShortName');
        const accEl = document.getElementById('cmsBankAccount');
        const holderEl = document.getElementById('cmsBankHolder');
        const imgEl = document.getElementById('cmsVietQrPreviewImg');
        const statusEl = document.getElementById('cmsVietQrStatusBadge');
        const textInfoEl = document.getElementById('cmsVietQrInfoText');
        if (!bankEl || !accEl || !imgEl) return;

        const bankCode = normalizeBankCodeJs(bankEl.value);
        const rawAcc = accEl.value.replace(/[^a-zA-Z0-9]/g, '');
        const acc = rawAcc || '106877259008';
        const holder = ((holderEl ? holderEl.value : '') || 'TA NGOC THU').trim().toUpperCase();

        const sampleAmount = 150000;
        const addInfo = encodeURIComponent('BAMBOO BAN 1');
        const encHolder = encodeURIComponent(holder);
        const qrUrl = `https://img.vietqr.io/image/${bankCode}-${acc}-compact2.png?amount=${sampleAmount}&addInfo=${addInfo}&accountName=${encHolder}`;

        imgEl.src = qrUrl;
        imgEl.onload = () => {
            if (statusEl) {
                statusEl.className = 'badge bg-success-subtle text-success border border-success-subtle px-2 py-1';
                statusEl.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i>Mã QR hợp lệ (200 OK)';
            }
        };
        imgEl.onerror = () => {
            if (statusEl) {
                statusEl.className = 'badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1';
                statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i>Lỗi mã ngân hàng hoặc số tài khoản!';
            }
        };
        if (textInfoEl) {
            textInfoEl.innerHTML = `<strong>${bankCode}</strong> • STK: <strong>${acc}</strong> • Chủ TK: <strong>${holder}</strong>`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateVietQrPreview();

        // Restore active tab from URL param or sessionStorage if present
        const currentUrl = new URL(window.location.href);
        const tabParam = currentUrl.searchParams.get('tab') || sessionStorage.getItem('bamboo_active_cms_tab');
        if (tabParam) {
            const tabBtn = document.querySelector(`#bambooCmsTab button[data-bs-target="#tab-${tabParam}"]`);
            if (tabBtn && !tabBtn.classList.contains('active')) {
                const tabInstance = bootstrap.Tab.getOrCreateInstance(tabBtn);
                tabInstance.show();
            }
        }

        // Listen for tab switch to update URL and sessionStorage silently
        document.querySelectorAll('#bambooCmsTab button[data-bs-toggle="pill"]').forEach(btn => {
            btn.addEventListener('shown.bs.tab', (e) => {
                const target = e.target.getAttribute('data-bs-target') || '';
                const tabKey = target.replace('#tab-', '');
                if (tabKey) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tabKey);
                    const token = url.searchParams.get('token') || localStorage.getItem('bamboo_pos_token') || (typeof SERVER_STAFF_TOKEN !== 'undefined' ? SERVER_STAFF_TOKEN : '');
                    if (token && !url.searchParams.has('token')) {
                        url.searchParams.set('token', token);
                    }
                    window.history.replaceState({ tab: tabKey }, '', url.toString());
                    sessionStorage.setItem('bamboo_active_cms_tab', tabKey);
                }
            });
        });
    });

    async function saveCmsSettings() {
        const settings = {};
        document.querySelectorAll('.cms-setting-input').forEach(el => {
            settings[el.getAttribute('data-key')] = el.value;
        });
        const data = await callCmsApi({ action: 'save_cms_settings', settings });
        if (data.ok) {
            showCmsToast('✅ ' + data.message);
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình CMS');
        }
    }

    let currentDishStockFilter = 'all';

    function filterDishStockStatus(status) {
        currentDishStockFilter = status;
        const btnAll = document.getElementById('btnFilterDishAll');
        const btnAvail = document.getElementById('btnFilterDishAvailable');
        const btnSold = document.getElementById('btnFilterDishSoldOut');

        [btnAll, btnAvail, btnSold].forEach(btn => {
            if (!btn) return;
            btn.classList.remove('active');
            if (btn === btnAll) {
                btn.className = 'btn btn-sm fw-bold dish-filter-btn ' + (status === 'all' ? 'btn-dark active' : 'btn-outline-dark');
            } else if (btn === btnAvail) {
                btn.className = 'btn btn-sm fw-bold dish-filter-btn ' + (status === 'available' ? 'btn-success text-white active' : 'btn-outline-success');
            } else if (btn === btnSold) {
                btn.className = 'btn btn-sm fw-bold dish-filter-btn ' + (status === 'soldout' ? 'btn-danger text-white active' : 'btn-outline-danger');
            }
        });

        applyCmsMenuFilters();
    }

    function applyCmsMenuFilters() {
        const searchInput = document.getElementById('cmsMenuSearch');
        const term = (searchInput?.value || '').toLowerCase().trim();

        document.querySelectorAll('.cms-menu-row').forEach(row => {
            const hay = (row.getAttribute('data-search') || '').toLowerCase();
            const isSold = row.getAttribute('data-sold-out') === '1';

            const matchSearch = !term || hay.includes(term);
            let matchStatus = true;
            if (currentDishStockFilter === 'available') matchStatus = !isSold;
            if (currentDishStockFilter === 'soldout') matchStatus = isSold;

            row.classList.toggle('d-none', !(matchSearch && matchStatus));
        });
    }

    function updateDishCounters() {
        const rows = document.querySelectorAll('.cms-menu-row');
        let total = rows.length;
        let sold = 0;
        rows.forEach(r => {
            if (r.getAttribute('data-sold-out') === '1') sold++;
        });
        const avail = total - sold;

        const countAll = document.getElementById('countDishAll');
        const countAvail = document.getElementById('countDishAvailable');
        const countSold = document.getElementById('countDishSoldOut');
        if (countAll) countAll.innerText = total;
        if (countAvail) countAvail.innerText = avail;
        if (countSold) countSold.innerText = sold;
    }

    function filterCmsMenuTable(q) {
        applyCmsMenuFilters();
    }

    async function savePosQuickModifiersAndWaitConfig() {
        const settings = {
            quick_modifiers_kitchen: (document.getElementById('cmsQuickModKitchen')?.value || '').trim(),
            quick_modifiers_bar: (document.getElementById('cmsQuickModBar')?.value || '').trim(),
            wait_warning_minutes: String(Math.max(3, parseInt(document.getElementById('cmsWaitWarnMinutes')?.value || '15', 10))),
            wait_overdue_minutes: String(Math.max(5, parseInt(document.getElementById('cmsWaitOverdueMinutes')?.value || '25', 10))),
        };
        const data = await callCmsApi({ action: 'save_cms_settings', settings });
        if (data.ok) {
            showCmsToast('✅ Đã lưu Bộ Nút Ghi Chú Bếp/Bar 1-Chạm & Ngưỡng Cảnh Báo Thời Gian Chờ Món!');
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình');
        }
    }

    function openDishEditorModal(dish) {
        document.getElementById('dishEditorModalTitle').innerText = dish
            ? 'Chỉnh Sửa Chi Tiết: ' + (dish.menu_name_vi || dish.menu_name)
            : 'Thêm Món Ăn / Đồ Uống Mới';
        document.getElementById('editMenuId').value = dish ? dish.menu_id : '';
        document.getElementById('editNameVi').value = dish ? (dish.menu_name_vi || dish.menu_name) : '';
        document.getElementById('editNameEn').value = dish ? (dish.menu_name || dish.menu_name_vi || '') : '';
        const catSelect = document.getElementById('editCategoryId');
        if (catSelect) {
            const targetCat = dish && dish.category_id ? String(dish.category_id) : (catSelect.options[0]?.value || '1');
            catSelect.value = targetCat;
            if (!catSelect.value && catSelect.options.length > 0) {
                catSelect.selectedIndex = 0;
            }
        }
        document.getElementById('editPrice').value = dish ? Math.round(dish.menu_price) : 95000;
        document.getElementById('editStation').value = dish ? (dish.printer_station || 'kitchen') : 'kitchen';
        document.getElementById('editPrepTime').value = dish ? (dish.prep_time_minutes || 15) : 15;
        document.getElementById('editServingVi').value = dish ? (dish.serving_size_vi || '1 phần tiêu chuẩn') : '1 phần tiêu chuẩn';
        document.getElementById('editServingEn').value = dish ? (dish.serving_size_en || '1 standard serving') : '1 standard serving';
        document.getElementById('editTagVi').value = dish ? (dish.highlight_tag_vi || '') : 'Đặc sản Bamboo';
        document.getElementById('editTagEn').value = dish ? (dish.highlight_tag_en || '') : 'Bamboo Specialty';
        if (document.getElementById('editShorthandAliases')) {
            document.getElementById('editShorthandAliases').value = dish ? (dish.shorthand_aliases || '') : '';
        }
        document.getElementById('editDescVi').value = dish ? (dish.menu_description_vi || '') : '';
        document.getElementById('editDescEn').value = dish ? (dish.menu_description || '') : '';
        document.getElementById('editIngVi').value = dish ? (dish.ingredients_vi || '') : '';
        document.getElementById('editIngEn').value = dish ? (dish.ingredients_en || '') : '';
        const imgUrl = dish ? (dish.image_url || '/images/bamboo/bamboo-logo.png') : '/images/bamboo/bamboo-logo.png';
        document.getElementById('editImageUrl').value = imgUrl;
        document.getElementById('editDishImagePreview').src = imgUrl;
        const fileInput = document.getElementById('editDishFileInput');
        if (fileInput) fileInput.value = '';
        document.getElementById('editIsSoldOut').value = (dish && dish.is_sold_out) ? '1' : '0';
        document.getElementById('editStatus').value = dish ? (dish.menu_status ? '1' : '0') : '1';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('dishEditorModal')).show();
    }

    async function uploadDishPhotoFromModal(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const menuId = document.getElementById('editMenuId').value;
        const dishName = document.getElementById('editNameVi').value || document.getElementById('editNameEn').value;

        const loader = document.getElementById('editDishImageLoading');
        if (loader) loader.classList.remove('d-none');
        showCmsToast('⏳ Đang tải ảnh món ăn lên máy chủ...');

        try {
            const base64DataUrl = await readFileAsDataUrl(file);
            const res = await callCmsApi({
                action: 'upload_dish_image',
                menu_id: menuId ? parseInt(menuId) : 0,
                dish_name: dishName,
                filename: file.name,
                image_base64: base64DataUrl
            });

            if (res.ok && res.image_url) {
                document.getElementById('editImageUrl').value = res.image_url;
                document.getElementById('editDishImagePreview').src = res.image_url;
                if (menuId) {
                    const tableThumb = document.getElementById('dish-thumb-' + menuId);
                    if (tableThumb) tableThumb.src = res.image_url + '?t=' + Date.now();
                }
                showCmsToast('📸 Đã tải ảnh lên thành công! Nhấn "Lưu Thông Tin Món Ăn" để hoàn tất.');
            } else {
                alert(res.message || 'Lỗi khi tải ảnh món ăn');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh: ' + (e.message || e));
        } finally {
            if (loader) loader.classList.add('d-none');
            input.value = '';
        }
    }

    async function quickUploadDishImage(input, menuId, dishName) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        showCmsToast('⏳ Đang tải ảnh mới cho món "' + dishName + '"...');
        try {
            const base64DataUrl = await readFileAsDataUrl(file);
            const res = await callCmsApi({
                action: 'upload_dish_image',
                menu_id: menuId,
                dish_name: dishName,
                filename: file.name,
                image_base64: base64DataUrl
            });

            if (res.ok && res.image_url) {
                const thumb = document.getElementById('dish-thumb-' + menuId);
                if (thumb) thumb.src = res.image_url + '?t=' + Date.now();
                showCmsToast('✅ Đã cập nhật ảnh món "' + dishName + '" thành công!');
            } else {
                alert(res.message || 'Lỗi khi cập nhật ảnh món');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh: ' + (e.message || e));
        } finally {
            input.value = '';
        }
    }

    async function saveDishDetails() {
        const menuId = document.getElementById('editMenuId').value;
        const rawNameVi = (document.getElementById('editNameVi')?.value || '').trim();
        const rawNameEn = (document.getElementById('editNameEn')?.value || '').trim();

        if (!rawNameVi && !rawNameEn) {
            alert('Vui lòng nhập Tên món ăn / đồ uống trước khi bấm Lưu!');
            document.getElementById('editNameVi')?.focus();
            return;
        }

        const finalNameVi = rawNameVi || rawNameEn;
        const finalNameEn = rawNameEn || rawNameVi;
        document.getElementById('editNameVi').value = finalNameVi;
        document.getElementById('editNameEn').value = finalNameEn;

        const saveBtn = document.querySelector('#dishEditorModal button[onclick*="saveDishDetails"]');
        const origHtml = saveBtn ? saveBtn.innerHTML : '';
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang lưu...';
        }

        const payload = {
            action: menuId ? 'save_menu_item' : 'create_menu_item',
            menu_id: menuId ? parseInt(menuId, 10) : null,
            menu_name_vi: finalNameVi,
            menu_name: finalNameEn,
            category_id: parseInt(document.getElementById('editCategoryId')?.value || '1', 10) || 1,
            menu_price: parseFloat(document.getElementById('editPrice')?.value) || 0,
            printer_station: document.getElementById('editStation')?.value || 'kitchen',
            prep_time_minutes: parseInt(document.getElementById('editPrepTime')?.value, 10) || 15,
            serving_size_vi: document.getElementById('editServingVi')?.value || '',
            serving_size_en: document.getElementById('editServingEn')?.value || '',
            highlight_tag_vi: document.getElementById('editTagVi')?.value || '',
            highlight_tag_en: document.getElementById('editTagEn')?.value || '',
            shorthand_aliases: document.getElementById('editShorthandAliases') ? document.getElementById('editShorthandAliases').value : '',
            menu_description_vi: document.getElementById('editDescVi')?.value || '',
            menu_description: document.getElementById('editDescEn')?.value || '',
            ingredients_vi: document.getElementById('editIngVi')?.value || '',
            ingredients_en: document.getElementById('editIngEn')?.value || '',
            image_url: document.getElementById('editImageUrl')?.value || '/images/bamboo/bamboo-logo.png',
            is_sold_out: document.getElementById('editIsSoldOut')?.value === '1' ? 1 : 0,
            menu_status: document.getElementById('editStatus')?.value === '1' ? 1 : 0
        };

        try {
            const data = await callCmsApi(payload);
            if (data && data.ok) {
                showCmsToast('✅ ' + (data.message || 'Đã lưu thông tin món ăn thành công!'));
                const modalEl = document.getElementById('dishEditorModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
                setTimeout(() => reloadCurrentCmsTab('menu'), 500);
            } else {
                alert((data && data.message) || 'Lỗi khi lưu món ăn');
            }
        } catch (err) {
            alert('Lỗi kết nối khi lưu món ăn: ' + (err.message || err));
        } finally {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = origHtml;
            }
        }
    }

    function escapeHtmlSafe(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderReservationActionFeedback(resId, data) {
        const banner = document.getElementById('res-action-banner');
        const wa = data.whatsapp || null;

        if (data.email_status) {
            const box = document.getElementById('res-email-box-' + resId);
            if (box) {
                box.innerHTML = `<div class="p-1 rounded bg-info-subtle text-dark border" style="font-size: 11px; line-height: 1.3; word-break: break-word;"><i class="fa-solid fa-envelope-circle-check text-success me-1"></i>${escapeHtmlSafe(data.email_status)}</div>`;
            }
        }

        if (wa) {
            const wrap = document.getElementById('res-wa-btn-wrap-' + resId);
            if (wrap) {
                if (wa.valid && wa.url) {
                    wrap.innerHTML = `<a href="${escapeHtmlSafe(wa.url)}" target="_blank" rel="noopener" onclick="openWhatsAppConfirm(${resId})" class="btn btn-success fw-bold d-inline-flex align-items-center px-3" style="min-height: 44px; background:#25D366; border-color:#1EBE5D;"><i class="fa-brands fa-whatsapp me-1 fs-5"></i>Gửi xác nhận qua WhatsApp</a>`;
                } else {
                    wrap.innerHTML = `<span class="badge bg-light text-danger border border-danger py-2 px-2">Số điện thoại không hợp lệ cho WhatsApp</span>`;
                }
            }
        }

        if (banner) {
            const isEmailErr = Boolean(data.email_attempted && !data.email_ok);
            const cls = isEmailErr ? 'alert-warning border-warning' : 'alert-success border-success';
            const noticeText = data.email_notice ? data.email_notice : (data.message || 'Đã cập nhật trạng thái đặt bàn.');
            const waBannerAction = (wa && wa.valid && wa.url && data.status === 'confirmed')
                ? `<a href="${escapeHtmlSafe(wa.url)}" target="_blank" rel="noopener" onclick="openWhatsAppConfirm(${resId})" class="btn btn-success fw-bold d-inline-flex align-items-center px-3" style="min-height: 44px; background:#25D366; border-color:#1EBE5D;"><i class="fa-brands fa-whatsapp me-1 fs-5"></i>Gửi xác nhận qua WhatsApp</a>`
                : (wa && !wa.valid && data.status === 'confirmed'
                    ? `<span class="badge bg-light text-danger border border-danger py-2 px-2">Số điện thoại không hợp lệ cho WhatsApp</span>`
                    : '');

            banner.className = `alert ${cls} border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 shadow-sm`;
            banner.innerHTML = `
                <div class="fw-bold">
                    <i class="fa-solid ${isEmailErr ? 'fa-triangle-exclamation text-warning' : 'fa-circle-check text-success'} me-1"></i>
                    ${escapeHtmlSafe(noticeText)}
                </div>
                <div class="d-flex align-items-center gap-2">
                    ${waBannerAction}
                    <button type="button" class="btn-close" onclick="this.closest('#res-action-banner').classList.add('d-none')" aria-label="Close"></button>
                </div>`;
        }
    }

    async function updateReservationRow(resId) {
        const status = document.getElementById('res-status-' + resId).value;
        const tableId = document.getElementById('res-table-' + resId).value;
        const data = await callCmsApi({
            action: 'update_reservation',
            reservation_id: resId,
            status: status,
            assigned_table_id: tableId ? parseInt(tableId) : null
        });
        if (data.ok) {
            renderReservationActionFeedback(resId, data);
            showCmsToast((data.email_attempted && !data.email_ok ? '⚠️ ' : '✅ ') + data.message);
        } else {
            alert(data.message || 'Không thể lưu trạng thái phiếu đặt bàn.');
        }
    }

    async function sendConfirmationEmailRow(resId) {
        const tableEl = document.getElementById('res-table-' + resId);
        const tableId = tableEl && tableEl.value ? parseInt(tableEl.value) : null;
        showCmsToast('⏳ Đang gửi lại email xác nhận...');
        const data = await callCmsApi({
            action: 'send_confirmation_email',
            reservation_id: resId,
            assigned_table_id: tableId
        });
        if (data.ok) {
            const statusEl = document.getElementById('res-status-' + resId);
            if (statusEl) statusEl.value = 'confirmed';
            renderReservationActionFeedback(resId, data);
            showCmsToast((data.email_ok ? '📨 ' : '⚠️ ') + (data.email_notice || data.message));
        } else {
            alert(data.message || 'Không gửi được email xác nhận');
        }
    }

    async function openWhatsAppConfirm(resId) {
        try {
            const data = await callCmsApi({
                action: 'log_whatsapp_opened',
                reservation_id: resId
            });
            if (data && data.ok && data.whatsapp_opened_label) {
                const badge = document.getElementById('res-wa-badge-' + resId);
                if (badge) {
                    badge.classList.remove('d-none');
                    const span = badge.querySelector('.wa-opened-text');
                    if (span) span.textContent = data.whatsapp_opened_label;
                }
                showCmsToast('💬 ' + data.whatsapp_opened_label);
            }
        } catch (e) {
            // Non-blocking audit log
        }
    }

    async function deleteReservationRow(resId, name, code) {
        if (!confirm(`Bạn có chắc chắn muốn XÓA VĨNH VIỄN phiếu đặt bàn #${code} của khách "${name}" không?\n\nLưu ý: Dữ liệu bị xóa sẽ không thể phục hồi.`)) {
            return;
        }
        try {
            const data = await callCmsApi({
                action: 'delete_reservation',
                reservation_id: resId
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                document.querySelectorAll('.reservation-row-' + resId).forEach(el => {
                    el.style.transition = 'all 0.3s ease';
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 300);
                });
            } else {
                alert(data.message || 'Không thể xóa phiếu đặt bàn.');
            }
        } catch (e) {
            alert('Lỗi kết nối khi xóa phiếu đặt bàn: ' + e.message);
        }
    }

    async function deleteTestReservations() {
        if (!confirm('Bạn có chắc muốn DỌN DẸP TOÀN BỘ các phiếu đặt bàn thử nghiệm (chứa từ khóa "test", "demo", khách mẫu) và các phiếu đã hủy không?')) {
            return;
        }
        const data = await callCmsApi({
            action: 'delete_test_reservations'
        });
        if (data.ok) {
            showCmsToast('🗑️ ' + data.message);
            setTimeout(() => reloadCurrentCmsTab('reservations'), 600);
        } else {
            alert(data.message || 'Lỗi khi dọn dẹp các phiếu đặt bàn test.');
        }
    }

    async function regenerateTableQrToken(tableId) {
        if (!confirm('Bạn có chắc muốn tạo Mã Token QR mới cho bàn này? Mã QR in cũ sẽ không còn hiệu lực.')) return;
        const data = await callCmsApi({
            action: 'regenerate_qr_token',
            table_id: tableId
        });
        if (data.ok) {
            document.getElementById('token-code-' + tableId).innerText = data.new_token;
            showCmsToast('🔒 ' + data.message);
        }
    }

    function openPrinterEditorModal(prt) {
        document.getElementById('printerEditorModalTitle').innerText = prt
            ? 'Cấu Hình Máy In: ' + prt.name
            : 'Thêm Máy In Nhiệt Mới (Bếp / Bar / Thu Ngân)';
        document.getElementById('prtId').value = prt ? prt.id : '';
        document.getElementById('prtName').value = prt ? prt.name : '';
        document.getElementById('prtStation').value = prt ? prt.station : 'kitchen';
        document.getElementById('prtConnType').value = prt ? prt.connection_type : 'lan';
        document.getElementById('prtIp').value = prt ? (prt.ip_address || '') : '192.168.1.205';
        document.getElementById('prtPort').value = prt ? (prt.port || 9100) : 9100;
        document.getElementById('prtPaperWidth').value = prt ? (prt.paper_width || '80mm') : '80mm';
        document.getElementById('prtCopies').value = prt ? (prt.copies || 1) : 1;
        document.getElementById('prtAutoPrint').value = prt ? (prt.auto_print ? '1' : '0') : '1';
        document.getElementById('prtLocationNote').value = prt ? (prt.location_note || '') : '';
        document.getElementById('prtCategoriesSummary').value = prt ? (prt.categories_summary || '') : '';
        document.getElementById('prtFontFamily').value = prt ? (prt.font_family || 'arial') : 'arial';
        document.getElementById('prtFontSize').value = prt ? (prt.font_size || 'standard') : 'standard';
        document.getElementById('prtDefaultLang').value = prt ? (prt.default_language || 'vi') : 'vi';
        document.getElementById('prtFooterNote').value = prt ? (prt.footer_note || '') : '';
        document.getElementById('prtIsDefault').checked = prt ? Boolean(prt.is_default) : true;
        document.getElementById('prtIsEnabled').checked = prt ? Boolean(prt.is_enabled) : true;

        new bootstrap.Modal(document.getElementById('printerEditorModal')).show();
    }

    async function saveGlobalPrinterSettings() {
        const payload = {
            action: 'save_global_printer_settings',
            printer_font_family: document.getElementById('globalPrinterFont')?.value || 'arial',
            printer_font_size: document.getElementById('globalPrinterSize')?.value || 'standard',
            printer_paper_width: document.getElementById('globalPrinterPaper')?.value || '80mm',
            printer_default_lang: document.getElementById('globalPrinterLang')?.value || 'vi'
        };
        const data = await callCmsApi(payload);
        if (data.ok) {
            showCmsToast('⚙️ ' + (data.message || 'Đã lưu cấu hình in toàn cục thành công!'));
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình in');
        }
    }

    async function savePrinterConfig() {
        const prtId = document.getElementById('prtId').value;
        const payload = {
            action: 'save_printer',
            printer_id: prtId ? parseInt(prtId) : 0,
            name: document.getElementById('prtName').value,
            station: document.getElementById('prtStation').value,
            connection_type: document.getElementById('prtConnType').value,
            ip_address: document.getElementById('prtIp').value,
            port: parseInt(document.getElementById('prtPort').value) || 9100,
            paper_width: document.getElementById('prtPaperWidth').value,
            copies: parseInt(document.getElementById('prtCopies').value) || 1,
            auto_print: document.getElementById('prtAutoPrint').value === '1',
            location_note: document.getElementById('prtLocationNote').value,
            categories_summary: document.getElementById('prtCategoriesSummary').value,
            font_family: document.getElementById('prtFontFamily').value,
            font_size: document.getElementById('prtFontSize').value,
            default_language: document.getElementById('prtDefaultLang').value,
            footer_note: document.getElementById('prtFooterNote').value,
            is_default: document.getElementById('prtIsDefault').checked,
            is_enabled: document.getElementById('prtIsEnabled').checked
        };

        const data = await callCmsApi(payload);
        if (data.ok) {
            showCmsToast('🖨️ ' + data.message);
            bootstrap.Modal.getInstance(document.getElementById('printerEditorModal'))?.hide();
            setTimeout(() => reloadCurrentCmsTab('printers'), 600);
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình máy in');
        }
    }

    async function deletePrinterConfig(printerId) {
        if (!confirm('Bạn có chắc muốn xóa máy in này khỏi danh sách?')) return;
        const data = await callCmsApi({
            action: 'delete_printer',
            printer_id: printerId
        });
        if (data.ok) {
            showCmsToast('🗑️ ' + data.message);
            const row = document.getElementById('printer-row-' + printerId);
            if (row) {
                row.style.transition = 'all 0.3s ease';
                row.style.opacity = '0';
                setTimeout(() => row.remove(), 300);
            }
        }
    }

    async function testPrinterTicket(printerId) {
        showCmsToast('⏳ Đang tạo phiếu in thử...');
        const data = await callCmsApi({
            action: 'test_printer',
            printer_id: printerId
        });
        if (data.ok) {
            if (data.print_url) {
                const w = window.open(data.print_url, '_blank');
                showCmsToast('🖨️ ' + (data.message || 'Đã phát lệnh in thử!'));
            } else {
                showCmsToast('🖨️ ' + (data.message || 'Đã gửi lệnh in thử thành công!'));
            }
        } else {
            alert(data.message || 'Không thể tạo phiếu in thử');
        }
    }

    async function saveNotifyEmailQuick() {
        const email = document.getElementById('quickNotifyEmailInput')?.value?.trim() || 'thutniteso@gmail.com';
        const data = await callCmsApi({
            action: 'save_cms_settings',
            settings: { reservation_notify_email: email }
        });
        if (data.ok) {
            showCmsToast('📧 Đã cập nhật email nhận thông báo đặt bàn: ' + email);
        }
    }

    async function sendTestReservationEmail() {
        const email = document.getElementById('quickNotifyEmailInput')?.value?.trim() || 'thutniteso@gmail.com';
        const data = await callCmsApi({
            action: 'send_test_email',
            email: email
        });
        if (data.ok) {
            showCmsToast('📨 ' + data.message);
        } else {
            alert(data.message || 'Lỗi khi gửi email thử nghiệm');
        }
    }

    function fillPresetSmtp(type) {
        if (type === 'gmail') {
            document.getElementById('smtpHostInput').value = 'smtp.gmail.com';
            document.getElementById('smtpPortInput').value = '587';
            document.getElementById('smtpEncInput').value = 'tls';
            document.getElementById('smtpUserInput').value = 'bamboorestaurant.vn@gmail.com';
            document.getElementById('smtpPassInput').value = 'nvhkojzecpzvnouh';
            document.getElementById('smtpPassInput').focus();
        } else {
            document.getElementById('smtpHostInput').value = 'localhost';
            document.getElementById('smtpPortInput').value = '587';
            document.getElementById('smtpEncInput').value = 'tls';
            document.getElementById('smtpUserInput').value = 'booking@bamboorestaurant.vn';
            document.getElementById('smtpPassInput').value = 'Bamboo@Mail2026!';
        }
    }

    async function saveSmtpSettings() {
        const email = document.getElementById('quickNotifyEmailInput')?.value?.trim() || 'bamboorestaurant.vn@gmail.com';
        const settings = {
            reservation_notify_email: email,
            smtp_host: document.getElementById('smtpHostInput')?.value?.trim() || 'smtp.gmail.com',
            smtp_port: document.getElementById('smtpPortInput')?.value?.trim() || '587',
            smtp_encryption: document.getElementById('smtpEncInput')?.value || 'tls',
            smtp_username: document.getElementById('smtpUserInput')?.value?.trim() || 'bamboorestaurant.vn@gmail.com',
            smtp_password: document.getElementById('smtpPassInput')?.value?.trim() || 'nvhkojzecpzvnouh'
        };
        const data = await callCmsApi({
            action: 'save_cms_settings',
            settings: settings
        });
        if (data.ok) {
            showCmsToast('✅ Đã lưu cấu hình SMTP & Email nhận thông báo!');
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình SMTP');
        }
    }

    async function resendReservationEmail(reserveId) {
        showCmsToast('⏳ Đang gửi lại email thông báo cho đơn #' + reserveId + '...');
        const data = await callCmsApi({
            action: 'resend_reservation_email',
            reservation_id: reserveId
        });
        if (data.ok) {
            showCmsToast('📨 ' + data.message);
        } else {
            alert(data.message || 'Không thể gửi lại email thông báo');
        }
    }

    // ==========================================
    // CUSTOMER THANK YOU EMAIL SYSTEM
    // ==========================================
    const thankYouSnippets = {
        vi: {
            badge: '🇻🇳 Tiếng Việt',
            subject: '🎋 Lời Cảm Ơn Chân Thành từ Bamboo Restaurant Phú Quốc - Rất Hân Hạnh Được Phục Vụ Quý Khách!',
            body: 'Kính gửi Quý khách, toàn thể ban quản lý và đội ngũ nhân viên Bamboo Restaurant xin gửi lời cảm ơn chân thành và sâu sắc nhất tới Quý khách vì đã ghé thăm và dùng bữa tại nhà hàng...'
        },
        en: {
            badge: '🇬🇧 English',
            subject: '🎋 Warm Thanks from Bamboo Restaurant Phu Quoc - It Was a Pleasure Hosting You!',
            body: 'Dear Valued Guest, on behalf of the entire team and management at Bamboo Restaurant Phu Quoc, we would like to express our heartfelt gratitude for dining with us today...'
        },
        ru: {
            badge: '🇷🇺 Русский',
            subject: '🎋 Искренняя благодарность от Bamboo Restaurant Phu Quoc - Рады были видеть вас!',
            body: 'Здравствуйте, уважаемый гость! Команда и руководство Bamboo Restaurant Phu Quoc искренне благодарят вас за визит и за то, что провели этот вечер с нами...'
        },
        de: {
            badge: '🇩🇪 Deutsch',
            subject: '🎋 Herzlichen Dank vom Bamboo Restaurant Phu Quoc - Schön, dass Sie unser Gast waren!',
            body: 'Sehr geehrte(r) Gast, das gesamte Team des Bamboo Restaurant Phu Quoc bedankt sich ganz herzlich für Ihren Besuch und Ihr Vertrauen...'
        },
        ja: {
            badge: '🇯🇵 日本語',
            subject: '🎋 Bamboo Restaurant Phu Quoc より心よりの感謝を込めて - ご来店誠にありがとうございました',
            body: 'お客様、この度はバンブーレストラン・フーコックにご来店いただき、誠にありがとうございました。当店自慢の炭火焼きシーフードと夕日をお楽しみいただけましたでしょうか...'
        },
        ko: {
            badge: '🇰🇷 한국어',
            subject: '🎋 푸꾸옥 밤부 레스토랑에서 드리는 감사의 인사 - 찾아주셔서 진심으로 감사드립니다!',
            body: '고객님, 푸꾸옥 밤부 레스토랑을 찾아주시고 저희와 함께 소중한 식사 시간을 보내주셔서 진심으로 감사드립니다. 신선한 장작구이 해산물과 함께 행복한 시간 되셨기를 바랍니다...'
        },
        fr: {
            badge: '🇫🇷 Français',
            subject: '🎋 Remerciements chaleureux de Bamboo Restaurant Phu Quoc - Ce fut un plaisir de vous accueillir !',
            body: 'Cher(e) Client(e), toute l’équipe et la direction du Bamboo Restaurant Phu Quoc tiennent à vous remercier rất chaleureusement pour votre visite d’aujourd’hui...'
        }
    };

    function detectCustomerLocaleFromPhone(phone) {
        if (!phone) return 'en';
        const clean = phone.replace(/[^\d+]/g, '');
        if (clean.startsWith('+7') || clean.startsWith('89') || clean.startsWith('007')) return 'ru';
        if (clean.startsWith('+49') || clean.startsWith('0049')) return 'de';
        if (clean.startsWith('+81') || clean.startsWith('0081')) return 'ja';
        if (clean.startsWith('+82') || clean.startsWith('0082')) return 'ko';
        if (clean.startsWith('+33') || clean.startsWith('0033')) return 'fr';
        if (clean.startsWith('+84') || (clean.startsWith('0') && clean.length === 10)) return 'vi';
        return 'en';
    }

    function openThankYouModal(res) {
        if (!res) return;
        document.getElementById('thankYouReservationId').value = res.id;
        document.getElementById('thankYouCustomerName').innerText = res.customer_name || 'Khách hàng';
        document.getElementById('thankYouCustomerPhone').innerText = res.customer_phone || 'Chưa có SĐT';
        document.getElementById('thankYouResCode').innerText = '#' + (res.reservation_code || 'BB-00000');
        document.getElementById('thankYouDateTime').innerText = (res.reservation_time || '') + ' ngày ' + (res.reservation_date || '');
        document.getElementById('thankYouCustomerEmail').value = res.customer_email || '';

        // Determine default language
        let defaultLocale = res.locale;
        if (!defaultLocale || !thankYouSnippets[defaultLocale]) {
            defaultLocale = detectCustomerLocaleFromPhone(res.customer_phone);
        }
        document.getElementById('thankYouLocaleSelect').value = defaultLocale;
        renderThankYouPreview();

        new bootstrap.Modal(document.getElementById('thankYouModal')).show();
    }

    function renderThankYouPreview() {
        const loc = document.getElementById('thankYouLocaleSelect').value || 'vi';
        const snip = thankYouSnippets[loc] || thankYouSnippets.en;
        document.getElementById('thankYouLangBadge').innerText = snip.badge;
        document.getElementById('thankYouSubjectPreview').innerText = snip.subject;
        document.getElementById('thankYouBodyPreview').innerText = snip.body;
    }

    async function submitSendThankYouEmail() {
        const resId = document.getElementById('thankYouReservationId').value;
        const email = document.getElementById('thankYouCustomerEmail').value.trim();
        const locale = document.getElementById('thankYouLocaleSelect').value;

        if (!email || !email.includes('@')) {
            alert('Vui lòng nhập địa chỉ email hợp lệ của khách hàng để gửi thư cảm ơn!');
            document.getElementById('thankYouCustomerEmail').focus();
            return;
        }

        const btn = document.getElementById('btnSubmitThankYou');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang gửi email...';

        try {
            const res = await callCmsApi({
                action: 'send_thank_you_email',
                reservation_id: resId,
                customer_email: email,
                locale: locale
            });

            if (res.ok) {
                showCmsToast('❤️ ' + (res.message || 'Đã gửi thư cảm ơn thành công!'));
                const modalEl = document.getElementById('thankYouModal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
            } else {
                alert('❌ ' + (res.message || 'Gửi thư cảm ơn không thành công!'));
            }
        } catch (err) {
            alert('❌ Có lỗi kết nối khi gửi thư cảm ơn: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    // ==========================================
    // GALLERY PHOTO MANAGEMENT
    // ==========================================
    function readFileAsDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    async function uploadFileToServer(file) {
        const base64DataUrl = await readFileAsDataUrl(file);
        return await callCmsApi({
            action: 'upload_gallery_image',
            filename: file.name,
            image_base64: base64DataUrl
        });
    }

    async function uploadPhotoForCard(input) {
        if (!input.files || !input.files[0]) return;
        const card = input.closest('.cms-gallery-item-col');
        showCmsToast('⏳ Đang tải ảnh lên máy chủ...');
        try {
            const res = await uploadFileToServer(input.files[0]);
            if (res.ok && res.image_url) {
                card.querySelector('.gal-input-url').value = res.image_url;
                card.querySelector('.gallery-preview-img').src = res.image_url;
                showCmsToast('📸 Đã tải ảnh lên! Nhấn "Lưu Thư Viện Ảnh" để hoàn tất.');
            } else {
                alert(res.message || 'Lỗi tải ảnh lên');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh lên');
        }
    }

    async function handleNewGalleryFileUpload(input) {
        if (!input.files || !input.files[0]) return;
        showCmsToast('⏳ Đang tải ảnh mới lên máy chủ...');
        try {
            const res = await uploadFileToServer(input.files[0]);
            if (res.ok && res.image_url) {
                addEmptyGalleryCard(res.image_url);
                await saveGalleryItems();
            } else {
                alert(res.message || 'Lỗi tải ảnh lên');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh lên');
        }
        input.value = '';
    }

    function addEmptyGalleryCard(defaultUrl = '/images/bamboo/hero-bg.jpg') {
        const grid = document.getElementById('cmsGalleryGrid');
        const col = document.createElement('div');
        col.className = 'col-md-6 col-xl-4 cms-gallery-item-col';
        col.innerHTML = `
            <div class="border rounded-4 p-3 bg-light-subtle h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="position-relative rounded-3 overflow-hidden mb-2 bg-dark" style="height: 185px;">
                        <img src="${defaultUrl}" class="w-100 h-100 gallery-preview-img" style="object-fit: cover;" onerror="this.src='/images/bamboo/hero-bg.jpg'">
                        <label class="badge bg-dark bg-opacity-75 text-warning position-absolute bottom-0 end-0 m-2 px-2 py-1" style="cursor: pointer;">
                            <i class="fa-solid fa-camera me-1"></i> Đổi ảnh
                            <input type="file" accept="image/*" class="d-none" onchange="uploadPhotoForCard(this)">
                        </label>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Đường dẫn ảnh (\`image_url\`)</label>
                        <input type="text" class="form-control form-control-sm gal-input-url" value="${defaultUrl}" oninput="this.closest('.cms-gallery-item-col').querySelector('.gallery-preview-img').src = this.value">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Anh - Mặc định)</label>
                            <input type="text" class="form-control form-control-sm gal-input-tag-en" value="🎋 Bamboo Space">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Việt)</label>
                            <input type="text" class="form-control form-control-sm gal-input-tag-vi" value="🎋 Không gian Bamboo">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Anh - Mặc định)</label>
                        <input type="text" class="form-control form-control-sm gal-input-title-en" value="Bamboo Restaurant Space at Ong Lang Beach">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Việt)</label>
                        <input type="text" class="form-control form-control-sm gal-input-title-vi" value="Không gian thực tế tại Bamboo Restaurant Ông Lang">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Anh)</label>
                        <textarea class="form-control form-control-sm gal-input-desc-en" rows="2">Authentic bamboo architecture & seaside dining at Dinh Ba, Ong Lang, Phu Quoc.</textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Việt)</label>
                        <textarea class="form-control form-control-sm gal-input-desc-vi" rows="2">Kiến trúc tre tự nhiên ấm cúng & bàn ăn bãi biển tại Dinh Bà, Ông Lang, Phú Quốc.</textarea>
                    </div>
                </div>
                <div class="text-end pt-2 border-top">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.cms-gallery-item-col').remove()">
                        <i class="fa-solid fa-trash me-1"></i> Xóa ảnh này
                    </button>
                </div>
            </div>
        `;
        grid.prepend(col);
    }

    async function saveGalleryItems() {
        const cards = document.querySelectorAll('#cmsGalleryGrid .cms-gallery-item-col');
        const items = [];
        cards.forEach((card, idx) => {
            items.push({
                id: 'gal-' + (idx + 1),
                image_url: card.querySelector('.gal-input-url')?.value?.trim() || '/images/bamboo/hero-bg.jpg',
                tag_en: card.querySelector('.gal-input-tag-en')?.value?.trim() || '🎋 Bamboo Space',
                tag_vi: card.querySelector('.gal-input-tag-vi')?.value?.trim() || '🎋 Không gian Bamboo',
                title_en: card.querySelector('.gal-input-title-en')?.value?.trim() || 'Bamboo Restaurant',
                title_vi: card.querySelector('.gal-input-title-vi')?.value?.trim() || 'Nhà Hàng Bamboo',
                desc_en: card.querySelector('.gal-input-desc-en')?.value?.trim() || '',
                desc_vi: card.querySelector('.gal-input-desc-vi')?.value?.trim() || ''
            });
        });

        const data = await callCmsApi({
            action: 'save_gallery_items',
            items: items
        });
        if (data.ok) {
            showCmsToast('📸 ' + data.message);
        } else {
            alert(data.message || 'Lỗi khi lưu danh sách hình ảnh');
        }
    }

    // ==========================================
    // REVENUE & BILLING MANAGEMENT JAVASCRIPT
    // ==========================================

    let currentBillFilterType = 'all';
    let currentRevenueMonthFilter = 'all';

    function filterRevenueByMonth(monthKey, clickedBtn = null) {
        currentRevenueMonthFilter = monthKey || 'all';
        document.querySelectorAll('#revenueMonthFilterGroup .rev-month-pill').forEach(btn => {
            const m = btn.getAttribute('data-month');
            const isAct = (m === currentRevenueMonthFilter);
            if (m === 'all') {
                btn.className = 'btn rev-month-pill fw-semibold ' + (isAct ? 'btn-dark active' : 'btn-outline-dark');
            } else {
                btn.className = 'btn rev-month-pill ' + (isAct ? 'btn-primary active fw-bold' : 'btn-outline-primary fw-semibold');
            }
        });
        const s = document.getElementById('dailyRevStartDate');
        const e = document.getElementById('dailyRevEndDate');
        if (s) s.value = '';
        if (e) e.value = '';

        filterDailyRevenueTable();
        applyBillFilters();

        const noteEl = document.getElementById('dailyRevActiveScopeNote');
        if (noteEl) {
            if (currentRevenueMonthFilter === 'all') {
                noteEl.innerHTML = 'Đang hiển thị <strong>Tất cả các tháng</strong> (cộng dồn toàn bộ ngày bán).';
            } else {
                const parts = currentRevenueMonthFilter.split('-');
                noteEl.innerHTML = `Đang xem riêng doanh thu <strong>Tháng ${parts[1]}/${parts[0]}</strong> (không gộp tháng khác).`;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const grp = document.getElementById('revenueMonthFilterGroup');
        if (grp) {
            const defMonth = grp.getAttribute('data-default-month') || 'all';
            filterRevenueByMonth(defMonth);
        }
    });

    function filterPaidBills(type, btn) {
        currentBillFilterType = type;
        if (btn) {
            document.querySelectorAll('#billTypeFilters button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }
        applyBillFilters();
    }

    function applyBillFilters() {
        const payFilter = document.getElementById('billPaymentFilter')?.value || 'all';
        const searchKw = (document.getElementById('billSearchInput')?.value || '').trim().toLowerCase();
        const dateFilter = document.getElementById('billDateFilter')?.value || '';
        const rows = document.querySelectorAll('#paidBillsTable .bill-row');

        let visibleCount = 0;
        rows.forEach(row => {
            const isTest = row.getAttribute('data-is-test') === '1';
            const payMethod = row.getAttribute('data-payment');
            const rowDate = row.getAttribute('data-date') || '';
            const searchData = (row.getAttribute('data-search') || '').toLowerCase();

            let matchType = true;
            if (currentBillFilterType === 'real' && isTest) matchType = false;
            if (currentBillFilterType === 'test' && !isTest) matchType = false;

            let matchPay = true;
            if (payFilter !== 'all' && normalizeCmsPaymentMethod(payMethod) !== normalizeCmsPaymentMethod(payFilter)) matchPay = false;

            let matchDate = true;
            if (dateFilter !== '' && rowDate !== dateFilter) matchDate = false;
            else if (dateFilter === '' && currentRevenueMonthFilter && currentRevenueMonthFilter !== 'all') {
                const rowMonth = row.getAttribute('data-month') || rowDate.substring(0, 7);
                if (rowMonth !== currentRevenueMonthFilter) matchDate = false;
            }

            let matchSearch = true;
            if (searchKw !== '' && !searchData.includes(searchKw)) matchSearch = false;

            if (matchType && matchPay && matchDate && matchSearch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noRow = document.getElementById('noBillsRow');
        if (noRow) {
            noRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    function clearBillDateFilter() {
        const dateInp = document.getElementById('billDateFilter');
        if (dateInp) dateInp.value = '';
        applyBillFilters();
    }

    function filterBillsBySpecificDate(dateStr) {
        const dateInp = document.getElementById('billDateFilter');
        if (dateInp) {
            dateInp.value = dateStr;
        }
        applyBillFilters();
        showCmsToast('📅 Đang xem các hóa đơn ngày ' + dateStr);
        document.getElementById('paidBillsTable')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function filterDailyRevenueTable() {
        const start = document.getElementById('dailyRevStartDate')?.value || '';
        const end = document.getElementById('dailyRevEndDate')?.value || '';
        const rows = document.querySelectorAll('#dailyRevenueBreakdownTable .daily-rev-row');
        
        let visibleCount = 0;
        let sumOrders = 0;
        let sumGuests = 0;
        let sumCash = 0;
        let sumBank = 0;
        let sumCard = 0;
        let sumRev = 0;

        rows.forEach(row => {
            const rowDate = row.getAttribute('data-date') || '';
            const rowMonth = row.getAttribute('data-month') || rowDate.substring(0, 7);
            let show = true;
            if (currentRevenueMonthFilter && currentRevenueMonthFilter !== 'all' && !start && !end) {
                if (rowMonth !== currentRevenueMonthFilter) show = false;
            }
            if (start && rowDate < start) show = false;
            if (end && rowDate > end) show = false;
            row.style.display = show ? '' : 'none';
            if (show) {
                visibleCount++;
                sumOrders += parseInt(row.getAttribute('data-orders') || '0', 10);
                sumGuests += parseInt(row.getAttribute('data-guests') || '0', 10);
                sumCash += parseFloat(row.getAttribute('data-cash') || '0');
                sumBank += parseFloat(row.getAttribute('data-bank') || '0');
                sumCard += parseFloat(row.getAttribute('data-card') || '0');
                sumRev += parseFloat(row.getAttribute('data-rev') || '0');
            }
        });

        const fmt = (n) => Math.round(n || 0).toLocaleString('vi-VN') + ' ₫';
        const elOrders = document.getElementById('sumDailyRealOrders');
        const elGuests = document.getElementById('sumDailyGuests');
        const elCash = document.getElementById('sumDailyCash');
        const elBank = document.getElementById('sumDailyBank');
        const elCard = document.getElementById('sumDailyCard');
        const elRev = document.getElementById('sumDailyTotalRev');
        const elAvgBill = document.getElementById('sumDailyAvgBill');
        const elAvgGuest = document.getElementById('sumDailyAvgGuest');

        if (elOrders) elOrders.innerText = sumOrders + ' đơn';
        if (elGuests) elGuests.innerText = sumGuests + ' khách';
        if (elCash) elCash.innerText = fmt(sumCash);
        if (elBank) elBank.innerText = fmt(sumBank);
        if (elCard) elCard.innerText = fmt(sumCard);
        if (elRev) elRev.innerText = fmt(sumRev);
        if (elAvgBill) elAvgBill.innerText = sumOrders > 0 ? fmt(sumRev / sumOrders) : '0 ₫';
        if (elAvgGuest) elAvgGuest.innerText = sumGuests > 0 ? fmt(sumRev / sumGuests) : '0 ₫';
    }

    function resetDailyRevDateFilter() {
        const s = document.getElementById('dailyRevStartDate');
        const e = document.getElementById('dailyRevEndDate');
        if (s) s.value = '';
        if (e) e.value = '';
        filterRevenueByMonth('all');
    }

    async function toggleBillTest(sessionId) {
        showCmsToast('⏳ Đang cập nhật trạng thái hóa đơn...');
        try {
            const data = await callCmsApi({
                action: 'toggle_session_test_mode',
                session_id: sessionId
            });
            if (data.ok) {
                showCmsToast(data.message);
                setTimeout(() => reloadCurrentCmsTab('revenue'), 500);
            } else {
                alert(data.message || 'Lỗi khi chuyển trạng thái hóa đơn');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function openBillDetailsModal(sessionId) {
        const modal = new bootstrap.Modal(document.getElementById('billDetailsModal'));
        const body = document.getElementById('billDetailsModalBody');
        const menu = document.getElementById('billDetailsReprintMenu');

        body.innerHTML = `
            <div class="text-center py-4 text-muted">
                <div class="spinner-border text-warning mb-2" role="status"></div>
                <div>Đang tải chi tiết hóa đơn #${sessionId}...</div>
            </div>`;
        menu.innerHTML = '';
        modal.show();

        try {
            const res = await callCmsApi({
                action: 'get_session_details',
                session_id: sessionId
            });
            if (!res.ok || !res.session) {
                body.innerHTML = `<div class="alert alert-danger">${res.message || 'Không tìm thấy dữ liệu hóa đơn'}</div>`;
                return;
            }

            const s = res.session;
            const items = res.items || [];
            const isTest = parseInt(s.is_test) === 1;

            let itemsTableHtml = '';
            if (items.length > 0) {
                itemsTableHtml = `
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tên món ăn</th>
                                <th class="text-center" style="width: 70px;">SL</th>
                                <th class="text-end" style="width: 120px;">Đơn giá</th>
                                <th class="text-end" style="width: 140px;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map(it => `
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">${it.name}</div>
                                        ${it.comment ? `<small class="text-secondary fst-italic">${it.comment}</small>` : ''}
                                    </td>
                                    <td class="text-center fw-bold">${it.qty}</td>
                                    <td class="text-end">${Number(it.price).toLocaleString('vi-VN')} ₫</td>
                                    <td class="text-end fw-bold text-success">${Number(it.subtotal).toLocaleString('vi-VN')} ₫</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                `;
            } else {
                itemsTableHtml = '<div class="alert alert-light text-center">Không có chi tiết từng món.</div>';
            }

            body.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">HÓA ĐƠN #${s.session_code}</h5>
                        <div class="small text-muted">Bàn: <strong class="text-danger">${s.table_name || 'Bàn'}</strong> (${s.zone_name || 'Trong nhà'})</div>
                    </div>
                    <div>
                        ${isTest
                            ? '<span class="badge bg-warning text-dark fs-6 py-2 px-3 border border-warning"><i class="fa-solid fa-vial me-1"></i>DỮ LIỆU TEST</span>'
                            : '<span class="badge bg-success fs-6 py-2 px-3"><i class="fa-solid fa-circle-check me-1"></i>ĐƠN CHÍNH THỨC</span>'
                        }
                    </div>
                </div>

                <div class="row g-2 mb-3 small">
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Giờ mở bàn:</span>
                            <strong>${s.opened_at ? s.opened_at.substring(11, 16) : '--:--'}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Giờ thanh toán:</span>
                            <strong>${s.closed_at ? s.closed_at.substring(11, 16) : '--:--'}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Phương thức TT:</span>
                            <strong>${normalizeCmsPaymentMethod(s.payment_method) === 'bamboo_bank' ? '🏦 VietQR / CK' : (normalizeCmsPaymentMethod(s.payment_method) === 'bamboo_card' ? '💳 Quẹt thẻ' : '💵 Tiền mặt')}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Tổng cộng:</span>
                            <strong class="text-success fs-6">${Number(s.total_amount).toLocaleString('vi-VN')} ₫</strong>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold mb-2"><i class="fa-solid fa-list-check me-1 text-warning"></i>Danh Sách Món Đã Dùng</h6>
                ${itemsTableHtml}

                <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Tiền giảm giá: <strong class="text-danger">-${Number(s.discount_amount || 0).toLocaleString('vi-VN')} ₫</strong></div>
                        ${s.notes ? `<div class="small text-secondary fst-italic">Ghi chú: ${s.notes}</div>` : ''}
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Thực thu:</div>
                        <div class="fs-4 fw-bold text-success">${Number(s.total_amount).toLocaleString('vi-VN')} ₫</div>
                    </div>
                </div>
            `;

            menu.innerHTML = `
                <li><a class="dropdown-item" href="${res.reprint_url_vi}&paper=80mm" target="_blank">🇻🇳 Tiếng Việt (Mặc định 80mm)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_en}&paper=80mm" target="_blank">🇬🇧 English</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_ru}&paper=80mm" target="_blank">🇷🇺 Русский (Nga)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_de}&paper=80mm" target="_blank">🇩🇪 Deutsch (Đức)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_fr}&paper=80mm" target="_blank">🇫🇷 Français (Pháp)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_ja}&paper=80mm" target="_blank">🇯🇵 日本語 (Nhật)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_ko}&paper=80mm" target="_blank">🇰🇷 한국어 (Hàn)</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-secondary small" href="${res.reprint_url_vi}&paper=58mm" target="_blank">🖨️ Khổ in 58mm (Máy cầm tay Sunmi)</a></li>
            `;

        } catch (e) {
            body.innerHTML = `<div class="alert alert-danger">Lỗi kết nối máy chủ: ${e.message}</div>`;
        }
    }

    function openEditBillModal(sessionId, sessionCode, payMethod, totalAmount, discountAmount, isTest, notes) {
        document.getElementById('editBillSessionId').value = sessionId;
        document.getElementById('editBillCode').value = '#' + sessionCode;
        document.getElementById('editBillPaymentMethod').value = normalizeCmsPaymentMethod(payMethod);
        document.getElementById('editBillTotalAmount').value = totalAmount || 0;
        document.getElementById('editBillDiscountAmount').value = discountAmount || 0;
        document.getElementById('editBillNotes').value = notes || '';
        document.getElementById('editBillIsTest').checked = parseInt(isTest) === 1;

        new bootstrap.Modal(document.getElementById('editBillModal')).show();
    }

    async function submitEditBill() {
        const sessionId = document.getElementById('editBillSessionId').value;
        const payMethod = document.getElementById('editBillPaymentMethod').value;
        const total = parseFloat(document.getElementById('editBillTotalAmount').value) || 0;
        const discount = parseFloat(document.getElementById('editBillDiscountAmount').value) || 0;
        const notes = document.getElementById('editBillNotes').value;
        const isTest = document.getElementById('editBillIsTest').checked ? 1 : 0;

        showCmsToast('⏳ Đang lưu thông tin hóa đơn...');
        try {
            const data = await callCmsApi({
                action: 'update_session',
                session_id: sessionId,
                payment_method: payMethod,
                total_amount: total,
                discount_amount: discount,
                notes: notes,
                is_test: isTest
            });
            if (data.ok) {
                showCmsToast('✅ ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('editBillModal'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('revenue'), 500);
            } else {
                alert(data.message || 'Lỗi khi cập nhật hóa đơn');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function deleteBill(sessionId, sessionCode, isTest) {
        const confirmMsg = isTest
            ? `Bạn có chắc muốn xóa vĩnh viễn hóa đơn TEST #${sessionCode} này không?`
            : `CẢNH BÁO: Hóa đơn #${sessionCode} là HÓA ĐƠN THỰC TẾ!\nNếu xóa, doanh thu của nhà hàng sẽ bị trừ đi số tiền tương ứng.\n\nBạn có chắc chắn muốn xóa không?`;

        if (!confirm(confirmMsg)) return;

        showCmsToast('⏳ Đang xóa hóa đơn...');
        try {
            const data = await callCmsApi({
                action: 'delete_session',
                session_id: sessionId
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                const row = document.getElementById('bill-row-' + sessionId);
                if (row) {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                }
            } else {
                alert(data.message || 'Lỗi khi xóa hóa đơn');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function bulkDeleteTestBills() {
        if (!confirm('Bạn có chắc chắn muốn XÓA SẠCH TẤT CẢ các hóa đơn Test/Thử nghiệm trong hệ thống?\nThao tác này sẽ làm sạch hoàn toàn dữ liệu và không ảnh hưởng đến doanh thu thật.')) {
            return;
        }

        showCmsToast('⏳ Đang dọn sạch các hóa đơn test...');
        try {
            const data = await callCmsApi({
                action: 'bulk_delete_test_sessions'
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                setTimeout(() => reloadCurrentCmsTab('revenue'), 600);
            } else {
                alert(data.message || 'Lỗi khi xóa hóa đơn test');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function markAllCurrentAsTest() {
        if (!confirm('BẠN CÓ CHẮC MUỐN ĐÁNH DẤU TẤT CẢ CÁC ĐƠN HIỆN CÓ LÀ DỮ LIỆU TEST?\n\n• Toàn bộ hóa đơn cũ sẽ được chuyển sang nhóm "Dữ liệu Test".\n• Doanh thu thực tế của nhà hàng sẽ được đưa về 0 ₫ chuẩn xác để bắt đầu kinh doanh thật.\n• Các hóa đơn cũ vẫn được lưu trong tab Test và có thể xem/in lại khi cần.')) {
            return;
        }

        showCmsToast('⏳ Đang đánh dấu các đơn cũ thành test...');
        try {
            const data = await callCmsApi({
                action: 'mark_all_current_as_test'
            });
            if (data.ok) {
                showCmsToast('🏷️ ' + data.message);
                setTimeout(() => reloadCurrentCmsTab('revenue'), 600);
            } else {
                alert(data.message || 'Lỗi khi đánh dấu');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }


    // ==========================================
    // VIP CUSTOMERS & LOYALTY JAVASCRIPT
    // ==========================================

    function filterCustomersTable() {
        const tier = document.getElementById('filterCustomerTier')?.value || 'all';
        const kw = (document.getElementById('searchCustomerInput')?.value || '').trim().toLowerCase();
        const rows = document.querySelectorAll('#customersTable .customer-row');

        rows.forEach(r => {
            const rowTier = r.getAttribute('data-tier');
            const rowSearch = (r.getAttribute('data-search') || '').toLowerCase();

            let matchTier = true;
            if (tier !== 'all' && rowTier !== tier) matchTier = false;

            let matchSearch = true;
            if (kw !== '' && !rowSearch.includes(kw)) matchSearch = false;

            r.style.display = (matchTier && matchSearch) ? '' : 'none';
        });
    }

    function openCustomerModal() {
        document.getElementById('custModalId').value = '0';
        document.getElementById('custModalPhone').value = '';
        document.getElementById('custModalName').value = '';
        document.getElementById('custModalEmail').value = '';
        document.getElementById('custModalTier').value = 'silver';
        document.getElementById('custModalDiscountRate').value = '5';
        document.getElementById('custModalPoints').value = '0';
        document.getElementById('custModalTotalSpent').value = '0';
        document.getElementById('custModalNotes').value = '';
        document.getElementById('customerEditModalTitle').innerHTML = '<i class="fa-solid fa-user-plus me-2 text-warning"></i>Thêm Mới Thành Viên VIP';

        new bootstrap.Modal(document.getElementById('customerEditModal')).show();
    }

    function editCustomer(c) {
        document.getElementById('custModalId').value = c.id;
        document.getElementById('custModalPhone').value = c.phone || '';
        document.getElementById('custModalName').value = c.name || '';
        document.getElementById('custModalEmail').value = c.email || '';
        document.getElementById('custModalTier').value = c.tier || 'silver';
        document.getElementById('custModalDiscountRate').value = c.discount_rate || 5;
        document.getElementById('custModalPoints').value = c.points || 0;
        document.getElementById('custModalTotalSpent').value = c.total_spent || 0;
        document.getElementById('custModalNotes').value = c.notes || '';
        document.getElementById('customerEditModalTitle').innerHTML = '<i class="fa-solid fa-user-pen me-2 text-warning"></i>Chỉnh Sửa Thành Viên VIP: ' + c.name;

        new bootstrap.Modal(document.getElementById('customerEditModal')).show();
    }

    function autoFillTierDiscount(tier) {
        const rates = { 'bronze': 0, 'silver': 5, 'gold': 10, 'diamond': 15 };
        document.getElementById('custModalDiscountRate').value = rates[tier] !== undefined ? rates[tier] : 5;
    }

    async function submitCustomerModal() {
        const id = document.getElementById('custModalId').value;
        const phone = document.getElementById('custModalPhone').value.trim();
        const name = document.getElementById('custModalName').value.trim();
        const email = document.getElementById('custModalEmail').value.trim();
        const tier = document.getElementById('custModalTier').value;
        const rate = document.getElementById('custModalDiscountRate').value;
        const points = document.getElementById('custModalPoints').value;
        const spent = document.getElementById('custModalTotalSpent').value;
        const notes = document.getElementById('custModalNotes').value.trim();

        if (!phone || !name) {
            alert('Vui lòng nhập họ tên và số điện thoại!');
            return;
        }

        showCmsToast('⏳ Đang lưu hồ sơ thành viên VIP...');
        try {
            const data = await callCmsApi({
                action: 'save_customer',
                id: id,
                phone: phone,
                name: name,
                email: email,
                tier: tier,
                discount_rate: rate,
                points: points,
                total_spent: spent,
                notes: notes
            });

            if (data.ok) {
                showCmsToast('✅ ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('customerEditModal'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('customers'), 500);
            } else {
                alert(data.message || 'Lỗi lưu khách hàng');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function deleteCustomer(id, name) {
        if (!confirm(`Bạn có chắc chắn muốn xóa thành viên VIP "${name}" không?`)) return;

        showCmsToast('⏳ Đang xóa...');
        try {
            const data = await callCmsApi({
                action: 'delete_customer',
                id: id
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                document.getElementById('customer-row-' + id)?.remove();
            } else {
                alert(data.message || 'Lỗi khi xóa');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function sendZReportNow() {
        const token = prompt('Nhập Telegram Bot Token (hoặc để trống nếu đã lưu trong hệ thống):');
        const chatId = prompt('Nhập Telegram Chat ID người nhận:');

        showCmsToast('⏳ Đang tổng hợp báo cáo tài chính & gửi Telegram...');
        try {
            const data = await callCmsApi({
                action: 'send_zreport_now',
                bot_token: token,
                chat_id: chatId
            });
            if (data.ok) {
                alert('✅ THÀNH CÔNG!\n\n' + data.message);
                showCmsToast('🚀 ' + data.message);
            } else {
                alert('❌ Thất bại: ' + (data.message || 'Lỗi gửi Telegram'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function deployVietnameseCore() {
        if (!confirm('BẠN CÓ CHẮC MUỐN KÍCH HOẠT VIỆT HÓA TASTYIGNITER CORE?\n\nToàn bộ giao diện quản trị hệ thống Core (/admin) sẽ được áp dụng bộ dịch tiếng Việt chuẩn xác.')) return;

        showCmsToast('⏳ Đang thiết lập ngôn ngữ Tiếng Việt cho TastyIgniter Core...');
        try {
            const data = await callCmsApi({
                action: 'deploy_vietnamese_core'
            });
            if (data.ok) {
                alert('✅ ' + data.message);
                showCmsToast('🇻🇳 ' + data.message);
            } else {
                alert(data.message || 'Lỗi kích hoạt');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    // ==========================================
    // SUNSET HAPPY HOUR & DEPOSIT CONTROLS
    // ==========================================
    function setHhRate(rate) {
        const inp = document.getElementById('hhRateInput');
        if (inp) {
            inp.value = rate;
            updateHhPreview();
        }
    }

    function updateHhPreview() {
        const rate = document.getElementById('hhRateInput')?.value || '15';
        const start = document.getElementById('hhStartInput')?.value || '16:30';
        const end = document.getElementById('hhEndInput')?.value || '18:00';
        const title = document.getElementById('hhTitleViInput')?.value || 'Giờ Vàng Hoàng Hôn Biển Ông Lang';

        if (document.getElementById('hhRateBadge')) document.getElementById('hhRateBadge').innerText = '-' + rate + '%';
        if (document.getElementById('prevHhHours')) document.getElementById('prevHhHours').innerText = start + ' – ' + end + ' Hàng Ngày';
        if (document.getElementById('prevHhRateSpan')) document.getElementById('prevHhRateSpan').innerText = rate + '%';
        if (document.getElementById('prevHhRateSpan2')) document.getElementById('prevHhRateSpan2').innerText = rate + '%';
        if (document.getElementById('prevHhTitle')) document.getElementById('prevHhTitle').innerHTML = title + ' — Giảm Ngay <span class="text-warning">' + rate + '%</span>';
    }

    async function toggleCmsDishSoldOut(menuId, isSoldOut, dishName) {
        try {
            const res = await callCmsApi({
                action: 'toggle_dish_sold_out',
                menu_id: menuId,
                is_sold_out: isSoldOut
            });
            if (res.ok) {
                showCmsToast('✅ ' + res.message);
                const row = document.getElementById('dish-row-' + menuId);
                if (row) {
                    row.setAttribute('data-sold-out', isSoldOut ? '1' : '0');
                }
                const cell = document.getElementById('dish-soldout-cell-' + menuId);
                if (cell) {
                    const safeName = dishName.replace(/'/g, "\\'");
                    if (isSoldOut) {
                        cell.innerHTML = `
                            <button type="button" class="btn btn-sm btn-danger fw-bold text-nowrap rounded-pill px-3 shadow-sm" onclick="toggleCmsDishSoldOut(${menuId}, 0, '${safeName}')" title="Nhấp để mở bán lại món này">
                                <i class="fa-solid fa-circle-xmark me-1"></i> Tạm Hết Món
                            </button>
                        `;
                    } else {
                        cell.innerHTML = `
                            <button type="button" class="btn btn-sm btn-outline-success fw-bold text-nowrap rounded-pill px-3" onclick="toggleCmsDishSoldOut(${menuId}, 1, '${safeName}')" title="Nhấp để báo tạm hết món">
                                <i class="fa-solid fa-circle-check text-success me-1"></i> Còn Món (Đang Bán)
                            </button>
                        `;
                    }
                }
                updateDishCounters();
                applyCmsMenuFilters();
            } else {
                alert(res.message || 'Lỗi khi cập nhật trạng thái món');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    async function confirmReservationDeposit(resId, customerName, resCode) {
        if (!confirm(`Xác nhận khách "${customerName}" (#${resCode}) đã thanh toán tiền cọc thành công?`)) return;

        try {
            const res = await callCmsApi({
                action: 'confirm_reservation_deposit',
                reservation_id: resId
            });
            if (res.ok) {
                showCmsToast('✅ ' + res.message);
                document.querySelectorAll('.reservation-deposit-cell-' + resId).forEach(cell => {
                    cell.innerHTML = `
                        <span class="badge bg-success-subtle text-success border border-success fw-bold p-1 d-block mb-1">
                            <i class="fa-solid fa-check-circle me-1"></i> Đã Cọc
                        </span>
                        <small class="text-muted" style="font-size: 10px;">Vừa xác nhận cọc</small>
                    `;
                });
                document.querySelectorAll('.btn-confirm-deposit-' + resId).forEach(btn => btn.remove());
            } else {
                alert(res.message || 'Lỗi khi xác nhận cọc');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }


    // ==========================================
    // TAB 7: TABLE QR MANAGEMENT JAVASCRIPT
    // ==========================================
    function filterTableCards(zone, btn) {
        document.querySelectorAll('#tab-qr .btn-group .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const cards = document.querySelectorAll('.table-card-item');
        cards.forEach(c => {
            if (zone === 'all' || c.getAttribute('data-zone') === zone) {
                c.style.display = '';
            } else {
                c.style.display = 'none';
            }
        });
    }

    function searchTableCards() {
        const q = (document.getElementById('searchTableQrInput')?.value || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.table-card-item');
        cards.forEach(c => {
            const data = (c.getAttribute('data-search') || '').toLowerCase();
            if (!q || data.includes(q)) {
                c.style.display = '';
            } else {
                c.style.display = 'none';
            }
        });
    }

    function onTableZoneChange(zone) {
        const znInput = document.getElementById('editTableZoneName');
        if (znInput) {
            znInput.value = zone === 'indoor' ? 'Trong Nhà' : 'Bãi Cát';
        }
    }

    function generateRandomTableToken() {
        const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        let res = '';
        for (let i = 0; i < 12; i++) {
            res += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('editTableQrToken').value = res;
    }

    function openEditTableQrModal(table) {
        document.getElementById('editTableId').value = table.id;
        document.getElementById('editTableName').value = table.name || '';
        document.getElementById('editTableCode').value = table.table_code || '';
        document.getElementById('editTableZoneCode').value = table.zone_code || 'beach';
        document.getElementById('editTableZoneName').value = table.zone_name || (table.zone_code === 'indoor' ? 'Trong Nhà' : 'Bãi Cát');
        document.getElementById('editTableMinCap').value = table.min_capacity || 2;
        document.getElementById('editTableMaxCap').value = table.max_capacity || 6;
        document.getElementById('editTableQrToken').value = table.qr_token || '';
        document.getElementById('editTableIsEnabled').checked = !!parseInt(table.is_enabled);

        new bootstrap.Modal(document.getElementById('modalEditTableQr')).show();
    }

    async function submitEditTableQr() {
        const id = document.getElementById('editTableId').value;
        const name = document.getElementById('editTableName').value.trim();
        const code = document.getElementById('editTableCode').value.trim().toLowerCase();
        const zoneCode = document.getElementById('editTableZoneCode').value;
        const zoneName = document.getElementById('editTableZoneName').value.trim();
        const minCap = document.getElementById('editTableMinCap').value;
        const maxCap = document.getElementById('editTableMaxCap').value;
        const qrToken = document.getElementById('editTableQrToken').value.trim();
        const isEnabled = document.getElementById('editTableIsEnabled').checked ? 1 : 0;

        if (!name || !code) {
            alert('Vui lòng nhập Tên bàn và Mã bàn!');
            return;
        }

        try {
            const data = await callCmsApi({
                action: 'update_table_qr_info',
                table_id: id,
                name: name,
                table_code: code,
                zone_code: zoneCode,
                zone_name: zoneName,
                min_capacity: minCap,
                max_capacity: maxCap,
                qr_token: qrToken,
                is_enabled: isEnabled
            });
            if (data && data.ok) {
                showCmsToast(data.message || 'Đã lưu thông tin bàn thành công!');
                bootstrap.Modal.getInstance(document.getElementById('modalEditTableQr'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('qr'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể lưu bàn'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    function openAddTableQrModal() {
        document.getElementById('addTableName').value = '';
        document.getElementById('addTableCode').value = '';
        document.getElementById('addTableZoneCode').value = 'beach';
        document.getElementById('addTableMaxCap').value = 6;
        new bootstrap.Modal(document.getElementById('modalAddTableQr')).show();
    }

    async function submitAddTableQr() {
        const name = document.getElementById('addTableName').value.trim();
        const code = document.getElementById('addTableCode').value.trim().toLowerCase();
        const zoneCode = document.getElementById('addTableZoneCode').value;
        const maxCap = document.getElementById('addTableMaxCap').value;

        if (!name) {
            alert('Vui lòng nhập Tên bàn mới!');
            return;
        }

        try {
            const data = await callCmsApi({
                action: 'add_table',
                name: name,
                table_code: code,
                zone_code: zoneCode,
                zone_name: zoneCode === 'indoor' ? 'Trong Nhà' : 'Bãi Cát',
                max_capacity: maxCap
            });
            if (data && data.ok) {
                showCmsToast(data.message || 'Đã tạo bàn mới thành công!');
                bootstrap.Modal.getInstance(document.getElementById('modalAddTableQr'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('qr'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể tạo bàn mới'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function deleteTableQr(id, name) {
        if (!confirm(`Bạn có chắc chắn muốn xóa "${name}" khỏi hệ thống?`)) return;
        try {
            const data = await callCmsApi({ action: 'delete_table', table_id: id });
            if (data && data.ok) {
                showCmsToast(data.message);
                setTimeout(() => reloadCurrentCmsTab('qr'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể xóa bàn'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function toggleTableEnabledStatus(id, checkbox) {
        const isEnabled = checkbox.checked ? 1 : 0;
        try {
            const data = await callCmsApi({ action: 'toggle_table_enabled', table_id: id, is_enabled: isEnabled });
            if (data && data.ok) {
                showCmsToast(data.message);
            } else {
                checkbox.checked = !isEnabled;
                alert('Lỗi: ' + (data?.message || 'Không thể đổi trạng thái'));
            }
        } catch (e) {
            checkbox.checked = !isEnabled;
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    function openSingleTableQrPrint(name, code, token, zone) {
        const qrUrl = window.location.origin + '/t/' + code + '?token=' + token;
        const printWindow = window.open('', '_blank', 'width=500,height=650');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>In Thẻ QR ${name} - Bamboo Restaurant</title>
                <style>
                    body { font-family: 'Segoe UI', system-ui, sans-serif; text-align: center; margin: 30px; background: #FFFDF9; color: #1A1614; }
                    .standee { border: 3px solid #2D5A27; border-radius: 20px; padding: 30px 20px; max-width: 360px; margin: 0 auto; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
                    .logo { font-size: 24px; font-weight: 900; color: #2D5A27; letter-spacing: 2px; }
                    .sub { font-size: 13px; color: #D4A359; font-weight: bold; margin-bottom: 20px; }
                    .table-name { font-size: 32px; font-weight: 900; color: #DC2626; margin: 15px 0 5px; }
                    .zone { display: inline-block; background: #2D5A27; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 12px; margin-bottom: 15px; }
                    .qr-img { width: 220px; height: 220px; border: 2px solid #D4A359; border-radius: 12px; padding: 6px; }
                    .instruction { font-size: 14px; font-weight: bold; margin-top: 15px; color: #1A1614; }
                    .url { font-size: 11px; color: #666; margin-top: 8px; word-break: break-all; }
                    @media print { .no-print { display: none !important; } }
                </style>
            </head>
            <body>
                <div class="no-print" style="margin-bottom: 20px;">
                    <button onclick="window.print()" style="padding: 10px 24px; background: #2D5A27; color: #fff; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 16px;">🖨️ In Thẻ Bàn Này</button>
                </div>
                <div class="standee">
                    <div class="logo">BAMBOO RESTAURANT</div>
                    <div class="sub">PHÚ QUỐC ISLAND</div>
                    <div class="table-name">${name}</div>
                    <div class="zone">${zone}</div>
                    <div><img class="qr-img" src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(qrUrl)}"></div>
                    <div class="instruction">Quét Mã QR Bằng Camera Điện Thoại<br>Để Xem Thực Đơn & Đặt Món</div>
                    <div class="url">${qrUrl}</div>
                </div>
            </body>
            </html>
        `);
        printWindow.document.close();
    }

    // ==========================================
    // TAB 10: WI-FI INTERNET QR JAVASCRIPT
    // ==========================================
    function updateWifiQrPreviewInModal() {
        const ssid = document.getElementById('wifiNetSsid')?.value.trim() || 'Bamboo_Guest';
        const pass = document.getElementById('wifiNetPassword')?.value || '';
        let sec = (document.getElementById('wifiNetSecurity')?.value || 'WPA').toUpperCase();
        if (sec !== 'WPA' && sec !== 'WEP' && sec !== 'NOPASS') sec = 'WPA';

        const cleanSsid = ssid.replace(/([\\;,:"])/g, '\\$1');
        let str = '';
        if (sec === 'NOPASS' || !pass) {
            str = `WIFI:T:nopass;S:${cleanSsid};;`;
        } else {
            const cleanPass = pass.replace(/([\\;,:"])/g, '\\$1');
            str = `WIFI:T:${sec};S:${cleanSsid};P:${cleanPass};;`;
        }

        const previewEl = document.getElementById('wifiModalQrStringPreview');
        if (previewEl) previewEl.textContent = str;

        const imgEl = document.getElementById('wifiModalQrPreviewImg');
        if (imgEl) {
            imgEl.src = `https://api.qrserver.com/v1/create-qr-code/?size=280x280&ecc=M&margin=1&data=${encodeURIComponent(str)}`;
        }
    }

    function generateRandomWifiPass() {
        const chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        let res = 'bamboo';
        for (let i = 0; i < 4; i++) {
            res += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('wifiNetPassword').value = res;
        updateWifiQrPreviewInModal();
    }

    function openAddWifiModal() {
        document.getElementById('wifiNetId').value = 0;
        document.getElementById('modalWifiTitle').innerHTML = '<i class="fa-solid fa-wifi me-2"></i>Thêm Mạng Wi-Fi / Modem Mới';
        document.getElementById('wifiNetName').value = '';
        document.getElementById('wifiNetSsid').value = 'Bamboo Restaurant_Guest';
        document.getElementById('wifiNetPassword').value = 'bamboo6868';
        document.getElementById('wifiNetSecurity').value = 'WPA';
        document.getElementById('wifiNetLocation').value = 'Khu Vực Bãi Cát';
        document.getElementById('wifiNetNotes').value = 'Băng tần 5GHz tốc độ cao dành cho khách hàng';
        document.getElementById('wifiNetIsActive').checked = true;

        updateWifiQrPreviewInModal();
        new bootstrap.Modal(document.getElementById('modalWifiNetwork')).show();
    }

    function openEditWifiModal(net) {
        document.getElementById('wifiNetId').value = net.id;
        document.getElementById('modalWifiTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Sửa Thông Tin & Đổi Mật Khẩu Wi-Fi: ' + net.ssid;
        document.getElementById('wifiNetName').value = net.name || '';
        document.getElementById('wifiNetSsid').value = net.ssid || '';
        document.getElementById('wifiNetPassword').value = net.password || '';
        document.getElementById('wifiNetSecurity').value = net.security_type || 'WPA';
        document.getElementById('wifiNetLocation').value = net.location || '';
        document.getElementById('wifiNetNotes').value = net.notes || '';
        document.getElementById('wifiNetIsActive').checked = !!parseInt(net.is_active);

        updateWifiQrPreviewInModal();
        new bootstrap.Modal(document.getElementById('modalWifiNetwork')).show();
    }

    async function submitWifiNetworkForm() {
        const id = document.getElementById('wifiNetId').value;
        const name = document.getElementById('wifiNetName').value.trim();
        const ssid = document.getElementById('wifiNetSsid').value.trim();
        const password = document.getElementById('wifiNetPassword').value;
        const security = document.getElementById('wifiNetSecurity').value;
        const location = document.getElementById('wifiNetLocation').value.trim();
        const notes = document.getElementById('wifiNetNotes').value.trim();
        const isActive = document.getElementById('wifiNetIsActive').checked ? 1 : 0;

        if (!name || !ssid) {
            alert('Vui lòng nhập Tên vị trí và Tên Wi-Fi (SSID)!');
            return;
        }

        try {
            const data = await callCmsApi({
                action: 'save_wifi_network',
                id: id,
                name: name,
                ssid: ssid,
                password: password,
                security_type: security,
                location: location,
                notes: notes,
                is_active: isActive
            });
            if (data && data.ok) {
                showCmsToast(data.message);
                bootstrap.Modal.getInstance(document.getElementById('modalWifiNetwork'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('wifi'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể lưu mạng Wi-Fi'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function deleteWifiNetwork(id, ssid) {
        if (!confirm(`Bạn có chắc chắn muốn xóa mạng Wi-Fi "${ssid}" khỏi hệ thống?`)) return;
        try {
            const data = await callCmsApi({ action: 'delete_wifi_network', id: id });
            if (data && data.ok) {
                showCmsToast(data.message);
                setTimeout(() => reloadCurrentCmsTab('wifi'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể xóa'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function toggleWifiActiveStatus(id, checkbox) {
        const isActive = checkbox.checked ? 1 : 0;
        try {
            const data = await callCmsApi({ action: 'toggle_wifi_active', id: id, is_active: isActive });
            if (data && data.ok) {
                showCmsToast(data.message);
            } else {
                checkbox.checked = !isActive;
                alert('Lỗi: ' + (data?.message || 'Không thể đổi trạng thái'));
            }
        } catch (e) {
            checkbox.checked = !isActive;
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<i class="fa-regular fa-eye-slash"></i>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<i class="fa-regular fa-eye"></i>';
        }
    }

    function copyWifiText(text, label) {
        navigator.clipboard.writeText(text).then(() => {
            showCmsToast(`Đã sao chép ${label}: ${text}`);
        }).catch(() => {
            prompt(`Sao chép ${label}:`, text);
        });
    }

</script>
</body>
