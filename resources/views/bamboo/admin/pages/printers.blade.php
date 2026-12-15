@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-0"><i class="fa-solid fa-print text-danger me-2"></i>Quản Lý Máy In & Phân Luồng Trạm In (Bếp Nóng / Quầy Bar / Thu Ngân)</h4>
                        <small class="text-muted">Cấu hình rõ ràng máy in nào đặt tại Bếp Nóng, máy in nào đặt tại Quầy Bar, máy in nào dùng cho Thu Ngân & máy POS cầm tay Sunmi.</small>
                    </div>
                    <button type="button" class="btn btn-danger fw-bold" onclick="openPrinterEditorModal(null)">
                        <i class="fa-solid fa-plus me-1"></i> Thêm Máy In Mới
                    </button>
                </div>

                <!-- Global Printer & Receipt Settings Card -->
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #F8FAFC; border: 1.5px solid #E2E8F0 !important;">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">
                                    <i class="fa-solid fa-sliders text-primary me-2"></i>Cấu Hình In Ấn Toàn Cục (Font Chữ, Kích Thước, Khổ Giấy & Ngôn Ngữ)
                                </h5>
                                <small class="text-muted">Áp dụng mặc định cho tất cả hóa đơn tạm tính, bill thanh toán và phiếu in trạm khi máy in không có cấu hình riêng.</small>
                            </div>
                            <button type="button" class="btn btn-primary fw-bold px-3" onclick="saveGlobalPrinterSettings()">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Cấu Hình Toàn Cục
                            </button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Font Chữ Mặc Định</label>
                                <select id="globalPrinterFont" class="form-select fw-semibold">
                                    <option value="arial" {{ ($cmsSettings['printer_font_family'] ?? 'arial') === 'arial' ? 'selected' : '' }}>Arial (Tiêu chuẩn không chân)</option>
                                    <option value="times" {{ ($cmsSettings['printer_font_family'] ?? '') === 'times' ? 'selected' : '' }}>Times New Roman (Có chân, sang trọng)</option>
                                    <option value="roboto" {{ ($cmsSettings['printer_font_family'] ?? '') === 'roboto' ? 'selected' : '' }}>Roboto (Hiện đại, nét mảnh)</option>
                                    <option value="monospace" {{ ($cmsSettings['printer_font_family'] ?? '') === 'monospace' ? 'selected' : '' }}>Courier New (Monospace, chuẩn POS)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Cỡ Chữ / Tỉ Lệ Thu Phóng</label>
                                <select id="globalPrinterSize" class="form-select fw-semibold">
                                    <option value="compact" {{ ($cmsSettings['printer_font_size'] ?? '') === 'compact' ? 'selected' : '' }}>Nhỏ gọn 90% (Tiết kiệm giấy bill dài)</option>
                                    <option value="standard" {{ ($cmsSettings['printer_font_size'] ?? 'standard') === 'standard' ? 'selected' : '' }}>Tiêu chuẩn 100% (Khuyên dùng)</option>
                                    <option value="large" {{ ($cmsSettings['printer_font_size'] ?? '') === 'large' ? 'selected' : '' }}>Lớn 110% (Chữ to, dễ đọc)</option>
                                    <option value="extralarge" {{ ($cmsSettings['printer_font_size'] ?? '') === 'extralarge' ? 'selected' : '' }}>Rất lớn 125% (Rõ ràng ban đêm/người lớn tuổi)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Khổ Giấy Nhiệt Mặc Định</label>
                                <select id="globalPrinterPaper" class="form-select fw-semibold">
                                    <option value="80mm" {{ ($cmsSettings['printer_paper_width'] ?? '80mm') === '80mm' ? 'selected' : '' }}>Khổ lớn 80mm (Chuẩn Nhà hàng/Thu ngân)</option>
                                    <option value="58mm" {{ ($cmsSettings['printer_paper_width'] ?? '') === '58mm' ? 'selected' : '' }}>Khổ nhỏ 58mm (Cầm tay Sunmi/Mini)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Ngôn Ngữ Bill Mặc Định</label>
                                <select id="globalPrinterLang" class="form-select fw-semibold">
                                    <option value="vi" {{ ($cmsSettings['printer_default_lang'] ?? 'vi') === 'vi' ? 'selected' : '' }}>🇻🇳 Tiếng Việt</option>
                                    <option value="en" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'en' ? 'selected' : '' }}>🇬🇧 English (Tiếng Anh)</option>
                                    <option value="ru" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'ru' ? 'selected' : '' }}>🇷🇺 Русский (Tiếng Nga)</option>
                                    <option value="ko" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'ko' ? 'selected' : '' }}>🇰🇷 한국어 (Tiếng Hàn)</option>
                                    <option value="ja" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'ja' ? 'selected' : '' }}>🇯🇵 日本語 (Tiếng Nhật)</option>
                                    <option value="zh" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'zh' ? 'selected' : '' }}>🇨🇳 中文 (Tiếng Trung)</option>
                                    <option value="de" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'de' ? 'selected' : '' }}>🇩🇪 Deutsch (Tiếng Đức)</option>
                                    <option value="fr" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'fr' ? 'selected' : '' }}>🇫🇷 Français (Tiếng Pháp)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Visual Station Routing Summary Cards -->
                @php
                    $kitchenPrinterActive = ($printers ?? collect())->where('station', 'kitchen')->where('is_enabled', 1)->sortByDesc('is_default')->first();
                    $barPrinterActive     = ($printers ?? collect())->where('station', 'bar')->where('is_enabled', 1)->sortByDesc('is_default')->first();
                    $cashierPrinterActive = ($printers ?? collect())->where('station', 'cashier')->where('is_enabled', 1)->sortByDesc('is_default')->first();
                @endphp
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border-2 border h-100" style="background: #FFF5F5; border-color: #FCA5A5 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-danger px-3 py-1">🔥 TRẠM 1: BẾP NÓNG (KITCHEN)</span>
                                <span class="badge bg-dark">Tự động tách phiếu</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">
                                {{ $kitchenPrinterActive->name ?? 'Chưa gán máy in Bếp' }}
                            </h6>
                            <div class="small text-muted mb-2">
                                <strong>Món tự động in tại đây:</strong> Nhóm <em>Món Khai Vị (Starters)</em> & <em>Hải Sản Phú Quốc (Seafood)</em>.
                            </div>
                            @if($kitchenPrinterActive)
                                <div class="small bg-white p-2 rounded border">
                                    <div><i class="fa-solid fa-network-wired text-danger me-1"></i> Kết nối: <strong>{{ strtoupper($kitchenPrinterActive->connection_type) }}</strong> ({{ $kitchenPrinterActive->ip_address ? $kitchenPrinterActive->ip_address.':'.$kitchenPrinterActive->port : 'USB/Trình duyệt' }})</div>
                                    <div><i class="fa-solid fa-scroll text-secondary me-1"></i> Khổ giấy: <strong>{{ $kitchenPrinterActive->paper_width }}</strong> • Số liên: <strong>{{ $kitchenPrinterActive->copies }} liên</strong></div>
                                    <div class="text-muted mt-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $kitchenPrinterActive->location_note }}</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border-2 border h-100" style="background: #F0FDF4; border-color: #86EFAC !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-success px-3 py-1">🍹 TRẠM 2: QUẦY BAR & PHA CHẾ</span>
                                <span class="badge bg-dark">Tự động tách phiếu</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">
                                {{ $barPrinterActive->name ?? 'Chưa gán máy in Quầy Bar' }}
                            </h6>
                            <div class="small text-muted mb-2">
                                <strong>Món tự động in tại đây:</strong> Nhóm <em>Đồ Uống & Bia (Drinks)</em> & <em>Nước Ép Trái Cây (Fresh Juice)</em>.
                            </div>
                            @if($barPrinterActive)
                                <div class="small bg-white p-2 rounded border">
                                    <div><i class="fa-solid fa-network-wired text-success me-1"></i> Kết nối: <strong>{{ strtoupper($barPrinterActive->connection_type) }}</strong> ({{ $barPrinterActive->ip_address ? $barPrinterActive->ip_address.':'.$barPrinterActive->port : 'USB/Trình duyệt' }})</div>
                                    <div><i class="fa-solid fa-scroll text-secondary me-1"></i> Khổ giấy: <strong>{{ $barPrinterActive->paper_width }}</strong> • Số liên: <strong>{{ $barPrinterActive->copies }} liên</strong></div>
                                    <div class="text-muted mt-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $barPrinterActive->location_note }}</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border-2 border h-100" style="background: #EFF6FF; border-color: #93C5FD !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary px-3 py-1">🧾 TRẠM 3: QUẦY THU NGÂN & POS</span>
                                <span class="badge bg-dark">In Bill & VietQR</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">
                                {{ $cashierPrinterActive->name ?? 'Chưa gán máy in Thu Ngân' }}
                            </h6>
                            <div class="small text-muted mb-2">
                                <strong>Phiếu in tại đây:</strong> <em>Phiếu tạm tính kiểm món</em> & <em>Hóa đơn thanh toán chính thức (có mã VietQR)</em>.
                            </div>
                            @if($cashierPrinterActive)
                                <div class="small bg-white p-2 rounded border">
                                    <div><i class="fa-solid fa-network-wired text-primary me-1"></i> Kết nối: <strong>{{ strtoupper($cashierPrinterActive->connection_type) }}</strong> ({{ $cashierPrinterActive->ip_address ? $cashierPrinterActive->ip_address.':'.$cashierPrinterActive->port : 'USB/Trình duyệt' }})</div>
                                    <div><i class="fa-solid fa-scroll text-secondary me-1"></i> Khổ giấy: <strong>{{ $cashierPrinterActive->paper_width }}</strong> • Số liên: <strong>{{ $cashierPrinterActive->copies }} liên</strong></div>
                                    <div class="text-muted mt-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $cashierPrinterActive->location_note }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Detailed Printers Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle small">
                        <thead class="table-dark">
                            <tr>
                                <th>Tên Máy In</th>
                                <th>Trạm Phụ Trách (Bếp / Bar / Thu Ngân)</th>
                                <th>Kiểu Kết Nối & Địa Chỉ IP</th>
                                <th>Khổ Giấy & Số Liên</th>
                                <th>Vị Trí Lắp Đặt & Trạng Thái</th>
                                <th class="text-end">Thao Tác & In Thử</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($printers ?? [] as $prt)
                                <tr id="printer-row-{{ $prt->id }}">
                                    <td>
                                        <div class="fw-bold fs-6 text-dark">{{ $prt->name }}</div>
                                        @if($prt->is_default)
                                            <span class="badge bg-warning text-dark">⭐ Máy in chính của trạm</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($prt->station === 'kitchen')
                                            <span class="badge bg-danger px-2 py-1">🔥 Bếp Nóng (Kitchen)</span>
                                        @elseif($prt->station === 'bar')
                                            <span class="badge bg-success px-2 py-1">🍹 Quầy Bar & Đồ Uống</span>
                                        @else
                                            <span class="badge bg-primary px-2 py-1">🧾 Thu Ngân / Hóa Đơn POS</span>
                                        @endif
                                        <div class="text-muted mt-1" style="font-size: 0.75rem;">{{ $prt->categories_summary }}</div>
                                    </td>
                                    <td>
                                        @if($prt->connection_type === 'lan')
                                            <div class="fw-bold text-primary"><i class="fa-solid fa-wifi me-1"></i>Mạng LAN / Wi-Fi (ESC/POS)</div>
                                            <div>IP: <code>{{ $prt->ip_address ?: 'Chưa nhập IP' }}:{{ $prt->port ?: 9100 }}</code></div>
                                        @elseif($prt->connection_type === 'bluetooth_rawbt')
                                            <div class="fw-bold text-success"><i class="fa-brands fa-android me-1"></i>Máy POS Sunmi / Bluetooth (RawBT)</div>
                                            <div class="text-muted">In 1 chạm từ Android/Sunmi</div>
                                        @else
                                            <div class="fw-bold text-dark"><i class="fa-brands fa-usb me-1"></i>Cáp USB / In qua Trình Duyệt</div>
                                            <div>{{ $prt->ip_address ? 'IP phụ: '.$prt->ip_address : 'Kết nối trực tiếp máy tính' }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1 mb-1">
                                            <span class="badge bg-dark">{{ $prt->paper_width }}</span>
                                            <span class="badge bg-secondary">{{ strtoupper($prt->font_family ?? 'ARIAL') }}</span>
                                            <span class="badge bg-info text-dark">{{ strtoupper($prt->font_size ?? 'STANDARD') }}</span>
                                        </div>
                                        <div class="mt-1">Số liên: <strong>{{ $prt->copies }} liên/lần</strong> • Ngôn ngữ: <strong>{{ strtoupper($prt->default_language ?? 'VI') }}</strong></div>
                                        <div class="text-muted">{{ $prt->auto_print ? '⚡ Tự động in: BẬT' : 'Thủ công' }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><i class="fa-solid fa-location-dot text-danger me-1"></i>{{ $prt->location_note ?: 'Chưa ghi chú vị trí' }}</div>
                                        <div class="mt-1">
                                            @if($prt->is_enabled)
                                                <span class="badge bg-success-subtle text-success border">● Đang hoạt động</span>
                                            @else
                                                <span class="badge bg-secondary">○ Đang tạm tắt</span>
                                            @endif
                                            @if($prt->last_status)
                                                <small class="text-muted d-block mt-1">{{ $prt->last_status }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex flex-wrap gap-1 justify-content-end">
                                            <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="testPrinterTicket({{ $prt->id }})">
                                                <i class="fa-solid fa-print me-1"></i> In Thử
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick='openPrinterEditorModal(@json($prt))'>
                                                <i class="fa-solid fa-pen me-1"></i> Sửa
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePrinterConfig({{ $prt->id }})">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Chưa có máy in nào được cấu hình.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


@endsection

@section('modals')
<!-- PRINTER EDITOR MODAL -->

<div class="modal fade" id="printerEditorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning" id="printerEditorModalTitle">Cấu Hình Máy In Nhiệt (Bếp / Bar / Thu Ngân)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="prtId">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Tên máy in (Hiển thị trên phiếu & màn hình quản lý) *</label>
                        <input type="text" id="prtName" class="form-control" required placeholder="VD: Máy In Bếp Nóng #1 (Khai Vị & Hải Sản)">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Phân công cho Trạm nào? *</label>
                        <select id="prtStation" class="form-select fw-bold">
                            <option value="kitchen">🔥 Trạm Bếp Nóng (In món Khai Vị & Hải Sản)</option>
                            <option value="bar">🍹 Trạm Quầy Bar (In Bia, Nước Ngọt & Nước Ép)</option>
                            <option value="cashier">🧾 Trạm Thu Ngân / POS (In Phiếu Tạm Tính & Hóa Đơn)</option>
                        </select>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Phương thức kết nối máy in</label>
                        <select id="prtConnType" class="form-select">
                            <option value="lan">🌐 Mạng LAN / Wi-Fi (In qua địa chỉ IP:9100)</option>
                            <option value="usb_browser">💻 Cáp USB / In trực tiếp qua Trình duyệt máy tính</option>
                            <option value="bluetooth_rawbt">📱 Máy POS cầm tay Sunmi / Bluetooth Android (RawBT)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Địa chỉ IP máy in LAN/Wi-Fi</label>
                        <input type="text" id="prtIp" class="form-control" placeholder="VD: 192.168.1.201">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Cổng (Port ESC/POS)</label>
                        <input type="number" id="prtPort" class="form-control" value="9100">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Khổ giấy in nhiệt</label>
                        <select id="prtPaperWidth" class="form-select">
                            <option value="80mm">Khổ lớn 80mm (Chuẩn Bếp / Bar / Thu Ngân)</option>
                            <option value="58mm">Khổ nhỏ 58mm (Máy cầm tay Sunmi / Mini)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Số liên in ra mỗi lần</label>
                        <select id="prtCopies" class="form-select">
                            <option value="1">1 liên</option>
                            <option value="2">2 liên (1 liên lưu bếp + 1 liên kẹp mâm)</option>
                            <option value="3">3 liên</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Chế độ in tự động</label>
                        <select id="prtAutoPrint" class="form-select">
                            <option value="1">⚡ Tự động in ngay khi khách gọi món</option>
                            <option value="0">🖐️ Bấm nút in thủ công</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Vị trí đặt máy in tại nhà hàng</label>
                        <input type="text" id="prtLocationNote" class="form-control" placeholder="VD: Đặt tại kệ Bếp Nóng khu Trong Nhà">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Ghi chú nhóm món phụ trách</label>
                        <input type="text" id="prtCategoriesSummary" class="form-control" placeholder="VD: Món Khai Vị (Starters), Hải Sản Phú Quốc (Seafood)">
                    </div>

                    <!-- Font Family, Size, Language & Footer Note Configuration -->
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Font chữ in nhiệt</label>
                        <select id="prtFontFamily" class="form-select">
                            <option value="arial">Arial (Chuẩn, nét rõ)</option>
                            <option value="times">Times New Roman (Có chân)</option>
                            <option value="roboto">Roboto (Nét thanh hiện đại)</option>
                            <option value="monospace">Courier New (Monospace chuẩn POS)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Cỡ chữ / Tỉ lệ thu phóng</label>
                        <select id="prtFontSize" class="form-select">
                            <option value="compact">Nhỏ gọn 90%</option>
                            <option value="standard">Tiêu chuẩn 100%</option>
                            <option value="large">Lớn 110% (Dễ đọc)</option>
                            <option value="extralarge">Rất lớn 125%</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Ngôn ngữ in mặc định</label>
                        <select id="prtDefaultLang" class="form-select">
                            <option value="vi">🇻🇳 Tiếng Việt</option>
                            <option value="en">🇬🇧 English</option>
                            <option value="ru">🇷🇺 Русский</option>
                            <option value="ko">🇰🇷 한국어</option>
                            <option value="ja">🇯🇵 日本語</option>
                            <option value="zh">🇨🇳 中文</option>
                            <option value="de">🇩🇪 Deutsch</option>
                            <option value="fr">🇫🇷 Français</option>
                            <option value="dynamic">🔄 Theo ngôn ngữ thu ngân chọn</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-bold">Ghi chú chân trang in (Lời cảm ơn / Hotline CSKH)</label>
                        <input type="text" id="prtFooterNote" class="form-control" placeholder="VD: Hotline CSKH: 0989 259 626 • Rất hân hạnh được đón tiếp Quý khách!">
                    </div>

                    <div class="col-md-6">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="prtIsDefault" checked>
                            <label class="form-check-label small fw-bold" for="prtIsDefault">
                                Đặt làm máy in chính mặc định của trạm này
                            </label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="prtIsEnabled" checked>
                            <label class="form-check-label small fw-bold" for="prtIsEnabled">
                                Đang bật hoạt động
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-danger fw-bold" onclick="savePrinterConfig()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Cấu Hình Máy In
                </button>
            </div>
        </div>
    </div>
</div>

<!-- CUSTOMER CONTACT & AUTOMATED MESSAGING MODAL (ZALO / WHATSAPP / CALL) -->


@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
