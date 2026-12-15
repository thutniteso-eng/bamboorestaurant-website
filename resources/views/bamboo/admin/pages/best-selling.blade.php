@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
        <div class="portal-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-fire text-danger me-2"></i>Thống Kê Xếp Hạng Đồ Ăn & Đồ Uống Bán Chạy Nhất (Tách Riêng 2 Mục)
                    </h5>
                    <small class="text-muted">
                        Tách biệt hoàn toàn <strong>Mục 1: Đồ Ăn (≥ 33 món)</strong> và <strong>Mục 2: Đồ Uống (≥ 34 loại)</strong> • Dữ liệu đơn hàng hoàn tất thực tế, loại trừ đơn hủy & món hủy.
                    </small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark border align-self-center py-2 px-3" id="bsPeriodLabelBadge">--</span>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="exportBestSellingFile('xls')">
                        <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel 2 Mục (.xls)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="exportBestSellingFile('csv')">
                        CSV
                    </button>
                </div>
            </div>

            <!-- Bộ lọc 7 mốc thời gian + Top 35/50/All + Danh mục -->
            <div class="row g-2 align-items-end bg-light p-2 rounded-3 border">
                <div class="col-12 col-lg-5">
                    <label class="small fw-bold text-muted mb-1 d-block">Khoảng thời gian thống kê:</label>
                    <div class="d-flex flex-wrap gap-1" id="bestSellingPresetBtns">
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="today" onclick="selectBestSellingPreset('today')">Hôm nay</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="yesterday" onclick="selectBestSellingPreset('yesterday')">Hôm qua</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="last_7_days" onclick="selectBestSellingPreset('last_7_days')">7 ngày gần nhất</button>
                        <button type="button" class="btn btn-xs btn-dark active py-1 px-2" data-preset="this_month" onclick="selectBestSellingPreset('this_month')">Tháng hiện tại</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="last_month" onclick="selectBestSellingPreset('last_month')">Tháng trước</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="this_year" onclick="selectBestSellingPreset('this_year')">Năm hiện tại</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="all_time" onclick="selectBestSellingPreset('all_time')">Toàn bộ</button>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="small fw-bold text-muted mb-1">Từ ngày:</label>
                    <input type="date" id="bsStartDate" class="form-control form-control-sm" onchange="selectBestSellingPreset('custom')">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="small fw-bold text-muted mb-1">Đến ngày:</label>
                    <input type="date" id="bsEndDate" class="form-control form-control-sm" onchange="selectBestSellingPreset('custom')">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="small fw-bold text-muted mb-1">Số loại mỗi mục:</label>
                    <select id="bsLimitSelect" class="form-select form-select-sm fw-bold" onchange="loadBestSellingReport()">
                        <option value="35" selected>Top 35 mỗi mục (≥ 30 loại)</option>
                        <option value="50">Top 50 mỗi mục</option>
                        <option value="0">Toàn bộ danh mục</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-1">
                    <label class="small fw-bold text-muted mb-1">Nhóm:</label>
                    <select id="bsCategorySelect" class="form-select form-select-sm" onchange="loadBestSellingReport()">
                        <option value="">Tất cả</option>
                        @foreach($menuCategories as $mc)
                            <option value="{{ $mc->category_id }}">{{ $mc->name_vi ?: $mc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- KPI Tổng quan chung -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-success">
                    <div class="text-muted small fw-semibold">TỔNG SỐ LƯỢNG BÁN (ĐỒ ĂN + UỐNG)</div>
                    <div class="fs-4 fw-bold text-success mt-1" id="bsKpiTotalQty">0 phần</div>
                    <small class="text-muted" id="bsKpiOrdersCount">Trên 0 đơn hoàn tất</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-primary">
                    <div class="text-muted small fw-semibold">TỔNG DOANH THU MÓN (NIÊM YẾT)</div>
                    <div class="fs-4 fw-bold text-primary mt-1" id="bsKpiGrossRevenue">0 VNĐ</div>
                    <small class="text-muted" id="bsKpiNetRevenueSub">Thực thu sau KM: <strong id="bsKpiNetRevenue">0 VNĐ</strong> (<span id="bsKpiDiscountSub">0 ₫</span>)</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-danger">
                    <div class="text-muted small fw-semibold">🍲 QUÁN QUÂN ĐỒ ĂN (#1 FOOD)</div>
                    <div class="fs-6 fw-bold text-danger mt-1 text-truncate" id="bsKpiTop1FoodName">--</div>
                    <small class="text-muted" id="bsKpiTop1FoodSub">0 phần • 0 VNĐ</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-info">
                    <div class="text-muted small fw-semibold">🍹 QUÁN QUÂN ĐỒ UỐNG (#1 DRINK)</div>
                    <div class="fs-6 fw-bold text-primary mt-1 text-truncate" id="bsKpiTop1DrinkName">--</div>
                    <small class="text-muted" id="bsKpiTop1DrinkSub">0 phần • 0 VNĐ</small>
                </div>
            </div>
        </div>

        <!-- Biểu đồ trực quan: Tách riêng Biểu đồ Đồ Ăn & Biểu đồ Đồ Uống -->
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="portal-card p-3 h-100 border-top border-3 border-success">
                    <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-bowl-food me-1"></i>Biểu Đồ Top 15 Đồ Ăn Bán Chạy Nhất (Số Lượng Bán)</h6>
                    <div style="height: 280px;">
                        <canvas id="bestSellingFoodBarChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="portal-card p-3 h-100 border-top border-3 border-primary">
                    <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-martini-glass-citrus me-1"></i>Biểu Đồ Top 15 Đồ Uống Bán Chạy Nhất (Số Lượng Bán)</h6>
                    <div style="height: 280px;">
                        <canvas id="bestSellingDrinkBarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             MỤC 1: BẢNG XẾP HẠNG ĐỒ ĂN BÁN CHẠY NHẤT (FOOD SECTION — ≥ 30 LOẠI)
        ========================================================================== -->
        <div class="portal-card p-3 mb-4 border border-2 border-success border-opacity-50" id="bsFoodSectionCard">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                <div>
                    <h5 class="fw-bold mb-0 text-success">
                        <i class="fa-solid fa-utensils me-2"></i>MỤC 1: BẢNG XẾP HẠNG ĐỒ ĂN BÁN CHẠY NHẤT (<span id="bsFoodCountBadge">33</span> MÓN)
                    </h5>
                    <small class="text-muted">Bao gồm Khai vị, Món chính, Lẩu & Nướng, Tráng miệng (Không gộp lẫn Đồ uống) • Bấm <strong>"Lịch sử bán"</strong> để xem chi tiết từng hóa đơn.</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fs-6">
                        Tổng SL Đồ Ăn: <strong id="bsFoodSummaryQty">0</strong> phần
                    </span>
                    <span class="badge bg-warning-subtle text-dark border border-warning px-3 py-2 fs-6">
                        Doanh thu Đồ Ăn: <strong id="bsFoodSummaryRev">0 VNĐ</strong>
                    </span>
                </div>
            </div>
            <div class="table-responsive" id="bestSellingFoodTableWrapper"></div>
        </div>

        <!-- =========================================================================
             MỤC 2: BẢNG XẾP HẠNG ĐỒ UỐNG BÁN CHẠY NHẤT (DRINK SECTION — ≥ 30 LOẠI)
        ========================================================================== -->
        <div class="portal-card p-3 border border-2 border-primary border-opacity-50" id="bsDrinkSectionCard">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                <div>
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-beer-mug-empty me-2"></i>MỤC 2: BẢNG XẾP HẠNG ĐỒ UỐNG BÁN CHẠY NHẤT (<span id="bsDrinkCountBadge">34</span> LOẠI)
                    </h5>
                    <small class="text-muted">Bao gồm Bia, Rượu, Cocktail, Sinh tố, Nước ép, Nước ngọt, Cà phê, Trà (Tách riêng khỏi Đồ ăn) • Bấm <strong>"Lịch sử bán"</strong> để xem chi tiết từng hóa đơn.</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary px-3 py-2 fs-6">
                        Tổng SL Đồ Uống: <strong id="bsDrinkSummaryQty">0</strong> phần
                    </span>
                    <span class="badge bg-info-subtle text-dark border border-info px-3 py-2 fs-6">
                        Doanh thu Đồ Uống: <strong id="bsDrinkSummaryRev">0 VNĐ</strong>
                    </span>
                </div>
            </div>
            <div class="table-responsive" id="bestSellingDrinkTableWrapper"></div>
        </div>

@endsection

@section('modals')
<!-- MODAL 3: XEM CHI TIẾT LỊCH SỬ BÁN CỦA TỪNG MÓN ĂN (MODULE A - MỤC 3.6) -->
<div class="modal fade" id="dishSalesHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #1B432C;">
                <h6 class="modal-title fw-bold text-warning" id="dishSalesHistoryModalTitle">Chi Tiết Lịch Sử Bán Món Ăn</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="dishSalesHistoryModalBody"></div>
        </div>
    </div>
</div>


@endsection

@section('scripts')
    @include('bamboo.admin.partials.portal-scripts')
@endsection
