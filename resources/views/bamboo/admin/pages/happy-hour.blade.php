@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-sun text-warning me-2"></i>Quản Lý Khuyến Mãi Giờ Vàng Hoàng Hôn & Cọc Bàn Bãi Cát
                        </h4>
                        <small class="text-muted">Cấu hình mức chiết khấu giảm giá, khung giờ hoàng hôn, phạm vi áp dụng và chính sách đặt cọc giữ bàn Bãi Cát Ông Lang.</small>
                    </div>
                    <div>
                        <button type="button" class="btn btn-warning btn-lg fw-bold text-dark shadow-sm" onclick="saveCmsSettings()">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thay Đổi Giờ Vàng & Cọc Bàn
                        </button>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- LEFT COLUMN: HAPPY HOUR SETTINGS -->
                    <div class="col-lg-7">
                        <!-- 1. HAPPY HOUR CONFIGURATION -->
                        <div class="p-3 p-md-4 rounded-4 border shadow-sm mb-4" style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-color: #F59E0B !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold text-dark mb-0">
                                    <i class="fa-solid fa-percent text-warning me-2"></i>1. Khuyến Mãi Giờ Vàng Hoàng Hôn (Sunset Happy Hour)
                                </h5>
                                <span class="badge {{ ($cms['happy_hour_enabled'] ?? '1') === '1' ? 'bg-success' : 'bg-secondary' }} px-3 py-2 fs-6">
                                    {{ ($cms['happy_hour_enabled'] ?? '1') === '1' ? '✅ ĐANG BẬT' : '⏸️ ĐANG TẮT' }}
                                </span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Trạng Thái Kích Hoạt</label>
                                    <select class="form-select form-select-sm cms-setting-input" data-key="happy_hour_enabled" id="hhEnabledSelect" onchange="updateHhPreview()">
                                        <option value="1" {{ ($cms['happy_hour_enabled'] ?? '1') === '1' ? 'selected' : '' }}>🟢 Bật (Tự động kích hoạt theo khung giờ)</option>
                                        <option value="0" {{ ($cms['happy_hour_enabled'] ?? '1') === '0' ? 'selected' : '' }}>🔴 Tắt khuyến mãi</option>
                                    </select>
                                    <small class="text-muted" style="font-size: 11px;">Khi bật, hệ thống tự động hiển thị banner và áp dụng giảm giá đúng giờ.</small>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Phạm Vi Món Áp Dụng</label>
                                    <select class="form-select form-select-sm cms-setting-input" data-key="happy_hour_target" id="hhTargetSelect">
                                        <option value="drinks" {{ ($cms['happy_hour_target'] ?? 'drinks') === 'drinks' ? 'selected' : '' }}>🍹 Toàn bộ Đồ Uống & Cocktail (Khuyên dùng)</option>
                                        <option value="all" {{ ($cms['happy_hour_target'] ?? '') === 'all' ? 'selected' : '' }}>🍽️ Toàn bộ Menu (Cả Món Ăn & Đồ Uống)</option>
                                        <option value="food" {{ ($cms['happy_hour_target'] ?? '') === 'food' ? 'selected' : '' }}>🦞 Chỉ Món Ăn Hải Sản</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Giờ Bắt Đầu (Khung Hoàng Hôn)</label>
                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_start" id="hhStartInput" value="{{ $cms['happy_hour_start'] ?? '16:30' }}" placeholder="16:30" oninput="updateHhPreview()">
                                    <div class="d-flex gap-1 mt-1">
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="document.getElementById('hhStartInput').value='16:00'; updateHhPreview();">16:00</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="document.getElementById('hhStartInput').value='16:30'; updateHhPreview();">16:30</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="document.getElementById('hhStartInput').value='17:00'; updateHhPreview();">17:00</button>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Giờ Kết Thúc</label>
                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_end" id="hhEndInput" value="{{ $cms['happy_hour_end'] ?? '18:00' }}" placeholder="18:00" oninput="updateHhPreview()">
                                    <div class="d-flex gap-1 mt-1">
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="document.getElementById('hhEndInput').value='18:00'; updateHhPreview();">18:00</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="document.getElementById('hhEndInput').value='18:30'; updateHhPreview();">18:30</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="document.getElementById('hhEndInput').value='19:00'; updateHhPreview();">19:00</button>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label small fw-bold d-flex justify-content-between">
                                        <span>Mức Chiết Khấu / Giảm Giá (%)</span>
                                        <span class="badge bg-danger fs-6" id="hhRateBadge">-{{ $cms['happy_hour_discount_rate'] ?? 15 }}%</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="number" class="form-control cms-setting-input" data-key="happy_hour_discount_rate" id="hhRateInput" value="{{ $cms['happy_hour_discount_rate'] ?? 15 }}" min="1" max="50" oninput="updateHhPreview()">
                                        <span class="input-group-text fw-bold">%</span>
                                    </div>
                                    <div class="d-flex gap-2 mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="setHhRate(10)">-10%</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="setHhRate(15)">-15% (Chuẩn)</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="setHhRate(20)">-20%</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="setHhRate(25)">-25%</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="setHhRate(30)">-30%</button>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label small fw-bold">Tiêu Đề Khuyến Mãi (Tiếng Việt)</label>
                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_title" id="hhTitleViInput" value="{{ $cms['happy_hour_title'] ?? 'Giờ Vàng Hoàng Hôn Biển Ông Lang' }}" oninput="updateHhPreview()">
                                </div>

                                <div class="col-12">
                                    <label class="form-label small fw-bold">Tiêu Đề Khuyến Mãi (English)</label>
                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_title_en" id="hhTitleEnInput" value="{{ $cms['happy_hour_title_en'] ?? 'Ong Lang Beach Sunset Happy Hour' }}" oninput="updateHhPreview()">
                                </div>
                            </div>
                        </div>

                        <!-- 2. SUNSET BEACH DEPOSIT LOCK CONFIGURATION -->
                        <div class="p-3 p-md-4 rounded-4 border shadow-sm" style="background: #F0FDF4; border-color: #86EFAC !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold text-dark mb-0">
                                    <i class="fa-solid fa-umbrella-beach text-success me-2"></i>2. Quản Lý Đặt Cọc Bàn Hoàng Hôn (Sunset Beach Deposit Lock)
                                </h5>
                                <span class="badge {{ ($cms['deposit_enabled'] ?? '1') === '1' ? 'bg-success' : 'bg-secondary' }} px-3 py-2 fs-6">
                                    {{ ($cms['deposit_enabled'] ?? '1') === '1' ? '✅ ĐANG BẬT CỌC' : '⏸️ TẮT CỌC' }}
                                </span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Chính Sách Yêu Cầu Đặt Cọc</label>
                                    <select class="form-select form-select-sm cms-setting-input" data-key="deposit_enabled">
                                        <option value="1" {{ ($cms['deposit_enabled'] ?? '1') === '1' ? 'selected' : '' }}>🟢 Bật yêu cầu đặt cọc giữ bàn</option>
                                        <option value="0" {{ ($cms['deposit_enabled'] ?? '1') === '0' ? 'selected' : '' }}>🔴 Tắt (Miễn cọc 100%)</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Số Tiền Đặt Cọc / Lượt Đặt</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" class="form-control cms-setting-input" data-key="deposit_amount" value="{{ $cms['deposit_amount'] ?? 200000 }}" step="50000">
                                        <span class="input-group-text fw-bold">VNĐ</span>
                                    </div>
                                    <small class="text-muted" style="font-size: 11px;">Hoàn trừ 100% vào hóa đơn dùng bữa khi khách tới nhận bàn.</small>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Khu Vực & Khung Giờ Áp Dụng Cọc</label>
                                    <select class="form-select form-select-sm cms-setting-input" data-key="deposit_policy_mode">
                                        <option value="beach_sunset" {{ ($cms['deposit_policy_mode'] ?? 'beach_sunset') === 'beach_sunset' ? 'selected' : '' }}>🏖️ Chỉ Khu Bãi Cát (Bàn 11-30) trong giờ hoàng hôn (Khuyên dùng)</option>
                                        <option value="beach_only" {{ ($cms['deposit_policy_mode'] ?? '') === 'beach_only' ? 'selected' : '' }}>🏖️ Tất cả bàn Khu Bãi Cát (Cả ngày)</option>
                                        <option value="all" {{ ($cms['deposit_policy_mode'] ?? '') === 'all' ? 'selected' : '' }}>🏛️ Áp dụng toàn bộ nhà hàng</option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Giờ Bắt Đầu Cọc</label>
                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="deposit_sunset_start" value="{{ $cms['deposit_sunset_start'] ?? '16:30' }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Giờ Kết Thúc Cọc</label>
                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="deposit_sunset_end" value="{{ $cms['deposit_sunset_end'] ?? '19:30' }}">
                                </div>
                            </div>

                            <div class="mt-3 p-3 rounded-3 bg-white border border-success d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-bold text-dark small"><i class="fa-solid fa-language text-primary me-1"></i> Quản Trị Nội Dung Đa Ngôn Ngữ Cho Popup Đặt Bàn:</div>
                                    <div class="text-muted" style="font-size: 11px;">Tùy chỉnh tiêu đề popup, lý do yêu cầu cọc minh bạch, hoàn trừ 100% bằng 7 ngôn ngữ (VI, EN, RU, DE, JA, KO, FR).</div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-success fw-bold text-nowrap" onclick="switchCmsTab('#tab-content')">
                                    <i class="fa-solid fa-pen-to-square me-1"></i> Sửa Bản Dịch Popup
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: LIVE INTERACTIVE PREVIEWS -->
                    <div class="col-lg-5">
                        <div class="sticky-top" style="top: 80px;">
                            <div class="p-3 rounded-4 border bg-dark text-white shadow-sm mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-warning mb-0">
                                        <i class="fa-solid fa-eye me-1"></i> Xem Trước Banner Giờ Vàng (Khách Nhìn Thấy)
                                    </h6>
                                    <span class="badge bg-secondary" style="font-size: 10px;">Trực quan</span>
                                </div>
                                <div class="small text-muted mb-3">Khách vào website hoặc quét mã QR bàn sẽ nhìn thấy đúng như dưới đây:</div>

                                <!-- PREVIEW CARD -->
                                <div class="rounded-4 p-3 position-relative overflow-hidden" style="background: linear-gradient(135deg, #3A1005 0%, #7C2D12 45%, #C2410C 100%); border: 1.5px solid rgba(245, 158, 11, 0.6);">
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge px-2 py-1 rounded-pill" style="background: rgba(254, 243, 199, 0.2); color: #FEF3C7; font-size: 0.72rem;">
                                            🌅 PHÚ QUỐC SUNSET SPECIAL
                                        </span>
                                        <span class="badge px-2 py-1 rounded-pill bg-black bg-opacity-50 text-warning" style="font-size: 0.72rem;" id="prevHhHours">
                                            {{ $cms['happy_hour_start'] ?? '16:30' }} – {{ $cms['happy_hour_end'] ?? '18:00' }} Hàng Ngày
                                        </span>
                                    </div>
                                    <h5 class="fw-bold text-white mb-1" id="prevHhTitle">
                                        {{ $cms['happy_hour_title'] ?? 'Giờ Vàng Hoàng Hôn Biển Ông Lang' }} — Giảm Ngay <span class="text-warning" id="prevHhRateSpan">{{ $cms['happy_hour_discount_rate'] ?? 15 }}%</span>
                                    </h5>
                                    <p class="text-white-50 small mb-2" style="font-size: 11px;">
                                        Thưởng thức khoảnh khắc hoàng hôn rực rỡ nhất Phú Quốc trên bờ cát mềm. Giảm ngay <span class="text-warning fw-bold" id="prevHhRateSpan2">{{ $cms['happy_hour_discount_rate'] ?? 15 }}%</span> đồ uống & cocktail.
                                    </p>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm fw-bold px-3 py-1 rounded-pill text-dark" style="background: linear-gradient(135deg, #FDE68A 0%, #F59E0B 100%); font-size: 11px;">
                                            🍹 Xem Menu Đồ Uống & Bar
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-3 p-3 rounded-3 bg-black bg-opacity-40 border border-secondary border-opacity-50 small">
                                    <div class="text-warning fw-bold mb-1"><i class="fa-solid fa-circle-info me-1"></i> Cách Hoạt Động Của Hệ Thống:</div>
                                    <ul class="mb-0 ps-3 text-white-50" style="font-size: 11px;">
                                        <li>Khi trong khung giờ hoàng hôn, banner tự động bật nhãn <strong>ĐANG DIỄN RA • ÁP DỤNG NGAY</strong> (nhấp nháy đỏ).</li>
                                        <li>Khi khách đặt bàn Khu Bãi Cát khung giờ hoàng hôn, hệ thống tự động yêu cầu cọc và hiển thị mã VietQR.</li>
                                        <li>Mọi thay đổi mức chiết khấu sẽ lập tức cập nhật trên cả Website, Điện thoại khách và Máy in hóa đơn.</li>
                                    </ul>
                                </div>
                            </div>

                            <button type="button" class="btn btn-success btn-lg w-100 fw-bold shadow" onclick="saveCmsSettings()">
                                <i class="fa-solid fa-floppy-disk me-2"></i> LƯU THAY ĐỔI CẤU HÌNH NGAY
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>


@endsection

@section('modals')

@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
