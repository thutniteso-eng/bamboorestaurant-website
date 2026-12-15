@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <!-- Header & Explain Banner -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-qrcode text-danger me-2"></i>Quản Lý & Bảo Mật Mã QR Từng Bàn Ăn
                        </h4>
                        <div class="text-muted small">
                            Hệ thống kiểm soát {{ count($tables) }} bàn phục vụ. Mỗi bàn sở hữu mã QR riêng kèm Token bí mật giúp khách tự đặt món trên điện thoại an toàn tuyệt đối.
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary fw-bold" onclick="openAddTableQrModal()">
                            <i class="fa-solid fa-plus me-1"></i> + Thêm Bàn Mới
                        </button>
                        <button type="button" class="btn btn-outline-danger fw-bold" onclick="regenerateAllQrTokens()">
                            <i class="fa-solid fa-rotate me-1"></i> Đổi Token Toàn Bộ Bàn
                        </button>
                        <button type="button" class="btn btn-outline-warning text-dark fw-bold" onclick="setupThirtyTablesStandard()">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Setup Chuẩn 30 Bàn
                        </button>
                        <a href="/qr-tables" target="_blank" class="btn btn-success fw-bold">
                            <i class="fa-solid fa-print me-1"></i> In Toàn Bộ Standee QR Bàn
                        </a>
                    </div>
                </div>

                <!-- Explanation Box: How Table QR Works & How to Edit -->
                <div class="rounded-4 p-3 mb-4" style="background: linear-gradient(135deg, #FEF3C7 0%, #FFFBEB 100%); border: 1px solid #F59E0B;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle bg-warning text-dark p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; flex-shrink: 0;">
                            <i class="fa-solid fa-circle-info fs-5"></i>
                        </div>
                        <div class="small text-dark">
                            <div class="fw-bold fs-6 mb-1 text-danger">💡 Cơ Chế Hoạt Động & Hướng Dẫn Quản Trị Mã QR Từng Bàn:</div>
                            <div class="row g-2 mt-1">
                                <div class="col-md-6">
                                    <div class="p-2 rounded bg-white border">
                                        <strong>1. Cách Thức Hoạt Động Của Mã QR Bàn:</strong>
                                        <ul class="mb-0 ps-3 mt-1 text-muted">
                                            <li>Khách dùng camera điện thoại quét mã QR tại bàn -> Mở liên kết <code>https://bamboorestaurant.vn/t/{mã_bàn}?token={mã_token}</code>.</li>
                                            <li>Hệ thống tự động kích hoạt phiên đặt món, gắn đúng bàn ăn của khách và mở thực đơn số sang trọng.</li>
                                            <li>Chuỗi <strong>Token bí mật</strong> (HMAC-SHA256) giúp chống gian lận: Khách ở ngoài nhà hàng không thể tự ý gửi order phá bàn.</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-2 rounded bg-white border">
                                        <strong>2. Cách Quản Trị & Chỉnh Sửa Thông Tin:</strong>
                                        <ul class="mb-0 ps-3 mt-1 text-muted">
                                            <li>Bấm nút <strong>"Sửa Bàn"</strong> trên từng thẻ bàn để đổi: Tên bàn (VD: VIP 1), Mã bàn (VD: ban-vip-01), Khu vực (Trong Nhà / Bãi Cát), Sức chứa và Trạng thái.</li>
                                            <li>Bấm nút <strong>"Đổi Token"</strong> (icon xoay) để tạo ngay chuỗi bảo mật mới cho bàn đó nếu cần làm mới mã QR.</li>
                                            <li>Bấm <strong>"In Thẻ Bàn Này"</strong> để in thẻ standee tent card mini cho riêng bàn đang chọn.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Table Filter & Search Controls -->
                <div class="bg-light p-3 rounded-4 border mb-4">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <button type="button" class="btn btn-outline-dark active" onclick="filterTableCards('all', this)">Tất cả ({{ count($tables) }})</button>
                                <button type="button" class="btn btn-outline-success" onclick="filterTableCards('indoor', this)">Trong Nhà ({{ $tables->where('zone_code', 'indoor')->count() }})</button>
                                <button type="button" class="btn btn-outline-warning text-dark" onclick="filterTableCards('beach', this)">Bãi Cát ({{ $tables->where('zone_code', 'beach')->count() }})</button>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" id="searchTableQrInput" class="form-control" placeholder="Tìm theo tên bàn (Bàn 01...), mã bàn (ban-01...), token..." oninput="searchTableCards()">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grid of Table Cards -->
                <div class="row g-3" id="tableCardsGrid">
                    @foreach($tables as $t)
                        @php
                            $qrLink = url('/t/' . $t->table_code . '?token=' . $t->qr_token);
                            $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qrLink);
                            $zoneColor = $t->zone_code === 'indoor' ? '#2D5A27' : '#D4A359';
                            $zoneBadgeClass = $t->zone_code === 'indoor' ? 'bg-success' : 'bg-warning text-dark';
                        @endphp
                        <div class="col-md-6 col-xl-4 table-card-item" data-zone="{{ $t->zone_code }}" data-search="{{ mb_strtolower($t->name . ' ' . $t->table_code . ' ' . $t->qr_token . ' ' . $t->zone_name) }}">
                            <div class="card h-100 border shadow-sm rounded-4 overflow-hidden {{ $t->is_enabled ? 'bg-white' : 'bg-light opacity-75' }}">
                                <div class="card-header d-flex justify-content-between align-items-center py-2 px-3" style="background: {{ $t->zone_code === 'indoor' ? '#F0FDF4' : '#FFFBEB' }}; border-bottom: 1px solid {{ $zoneColor }}40;">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold fs-5 text-dark">{{ $t->name }}</span>
                                        <span class="badge {{ $zoneBadgeClass }}">{{ $t->zone_name }}</span>
                                    </div>
                                    <div class="form-check form-switch mb-0" title="Bật / Tắt bàn này trong hệ thống">
                                        <input class="form-check-input" type="checkbox" role="switch" id="tableSwitch{{ $t->id }}" {{ $t->is_enabled ? 'checked' : '' }} onchange="toggleTableEnabledStatus({{ $t->id }}, this)">
                                    </div>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-2 align-items-center">
                                        <div class="col-auto text-center">
                                            <a href="{{ $qrLink }}" target="_blank" title="Bấm để mở trang đặt món của bàn này">
                                                <img src="{{ $qrApiUrl }}" alt="QR {{ $t->name }}" class="img-fluid rounded border p-1 bg-white shadow-sm" style="width: 105px; height: 105px; object-fit: contain;">
                                            </a>
                                            <div class="mt-1">
                                                <small class="text-muted" style="font-size: 11px;"><i class="fa-solid fa-qrcode me-1"></i>Quét thử</small>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="small mb-1">
                                                <span class="text-muted">Mã bàn:</span>
                                                <code class="fw-bold text-dark px-1 bg-light rounded">{{ $t->table_code }}</code>
                                            </div>
                                            <div class="small mb-1">
                                                <span class="text-muted">Token bảo mật:</span>
                                                <code class="text-danger fw-bold px-1 bg-light rounded" id="token-code-{{ $t->id }}">{{ $t->qr_token }}</code>
                                            </div>
                                            <div class="small mb-1">
                                                <span class="text-muted">Sức chứa:</span>
                                                <span class="fw-semibold text-secondary">{{ $t->min_capacity ?? 2 }} - {{ $t->max_capacity ?? 6 }} người</span>
                                            </div>
                                            <div class="small mb-1 text-truncate">
                                                <span class="text-muted">Link:</span>
                                                <a href="{{ $qrLink }}" target="_blank" class="text-decoration-none text-primary" style="font-size: 11px;">
                                                    /t/{{ $t->table_code }}?token={{ $t->qr_token }}
                                                </a>
                                            </div>
                                            <div class="mt-2 d-flex flex-wrap gap-1">
                                                <button type="button" class="btn btn-sm btn-outline-danger" title="Tạo mã Token bảo mật mới cho riêng bàn này" onclick="regenerateTableQrToken({{ $t->id }})">
                                                    <i class="fa-solid fa-rotate me-1"></i> Đổi Token
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" title="In thẻ để bàn" onclick="openSingleTableQrPrint('{{ $t->name }}', '{{ $t->table_code }}', '{{ $t->qr_token }}', '{{ $t->zone_name }}')">
                                                    <i class="fa-solid fa-print"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="openEditTableQrModal({{ json_encode($t) }})">
                                            <i class="fa-solid fa-pen-to-square me-1"></i> Sửa Bàn
                                        </button>
                                        <a href="{{ $qrLink }}" target="_blank" class="btn btn-sm btn-outline-dark">
                                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Vào Menu
                                        </a>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Xóa bàn" onclick="deleteTableQr({{ $t->id }}, '{{ addslashes($t->name) }}')">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>


@endsection

@section('modals')
<div class="modal fade" id="modalEditTableQr" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning fw-bold">
                    <i class="fa-solid fa-pen-to-square me-2"></i>Chỉnh Sửa Thông Tin Bàn & Mã QR
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formEditTableQr" onsubmit="event.preventDefault(); submitEditTableQr();">
                    <input type="hidden" id="editTableId">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Tên Bàn Hiển Thị: <span class="text-danger">*</span></label>
                        <input type="text" id="editTableName" class="form-control fw-bold" placeholder="VD: Bàn 01, Bàn VIP 1..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Mã Định Danh Bàn (table_code): <span class="text-danger">*</span></label>
                        <input type="text" id="editTableCode" class="form-control text-lowercase" placeholder="VD: ban-01, ban-vip-01..." required>
                        <div class="form-text text-muted">Mã này xuất hiện trên link QR: <code>/t/{table_code}?token=...</code></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Khu Vực (Zone):</label>
                            <select id="editTableZoneCode" class="form-select" onchange="onTableZoneChange(this.value)">
                                <option value="beach">🌊 Bãi Cát Biển (Beachside)</option>
                                <option value="indoor">🎋 Trong Nhà (Indoor Dining)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Tên Khu Vực:</label>
                            <input type="text" id="editTableZoneName" class="form-control" value="Bãi Cát">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Sức Chứa Tối Thiểu:</label>
                            <input type="number" id="editTableMinCap" class="form-control" min="1" max="50" value="2">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Sức Chứa Tối Đa:</label>
                            <input type="number" id="editTableMaxCap" class="form-control" min="1" max="50" value="6">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Mã Bảo Mật Token QR (Tùy chọn):</label>
                        <div class="input-group">
                            <input type="text" id="editTableQrToken" class="form-control text-danger fw-bold font-monospace" placeholder="Tự sinh nếu để trống">
                            <button type="button" class="btn btn-outline-danger" onclick="generateRandomTableToken()" title="Sinh mã Token ngẫu nhiên mới">
                                <i class="fa-solid fa-dice me-1"></i> Sinh Token
                            </button>
                        </div>
                        <div class="form-text text-muted">Chuỗi bảo mật chống gian lận order từ bên ngoài.</div>
                    </div>
                    <div class="p-3 rounded-3 bg-light border mb-2">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="editTableIsEnabled" checked>
                            <label class="form-check-label fw-bold text-dark" for="editTableIsEnabled">
                                Bàn này đang mở phục vụ khách (Kích hoạt)
                            </label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary fw-bold px-4" onclick="submitEditTableQr()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thông Tin Bàn
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: ADD NEW TABLE QR -->

<div class="modal fade" id="modalAddTableQr" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning fw-bold">
                    <i class="fa-solid fa-plus me-2"></i>Thêm Bàn Ăn Mới & Sinh Mã QR
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formAddTableQr" onsubmit="event.preventDefault(); submitAddTableQr();">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Tên Bàn Mới: <span class="text-danger">*</span></label>
                        <input type="text" id="addTableName" class="form-control fw-bold" placeholder="VD: Bàn 31, Bàn VIP Biển..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Mã Bàn (table_code, để trống sẽ tự sinh):</label>
                        <input type="text" id="addTableCode" class="form-control text-lowercase" placeholder="VD: ban-31">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Khu Vực:</label>
                            <select id="addTableZoneCode" class="form-select">
                                <option value="beach">🌊 Bãi Cát Biển</option>
                                <option value="indoor">🎋 Trong Nhà Tre</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Sức Chứa:</label>
                            <div class="input-group">
                                <input type="number" id="addTableMaxCap" class="form-control" value="6" min="1" max="50">
                                <span class="input-group-text small">người</span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary fw-bold px-4" onclick="submitAddTableQr()">
                    <i class="fa-solid fa-check me-1"></i> Tạo Bàn Ngay
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: ADD / EDIT WI-FI NETWORK -->

@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
