@extends('bamboo.admin.layouts.master')

@section('content')
@php
    $isDailyView = ($reportSubView ?? 'monthly') === 'daily';
@endphp
<div class="portal-card p-2 mb-3 bg-white border d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm fw-bold expense-report-subtab-btn {{ !$isDailyView ? 'btn-dark' : 'btn-outline-dark' }}" data-report-tab="monthly-report" onclick="switchPortalTab('monthly-report')">
            <i class="fa-solid fa-chart-pie text-warning me-1"></i> 1. Báo Cáo Tổng Hợp Tháng & Gộp Khoản Chi Trùng Lặp
        </button>
        <button type="button" class="btn btn-sm fw-bold expense-report-subtab-btn {{ $isDailyView ? 'btn-dark' : 'btn-outline-dark' }}" data-report-tab="daily-report" onclick="switchPortalTab('daily-report')">
            <i class="fa-solid fa-calendar-day text-info me-1"></i> 2. Báo Cáo Chi Tiết Từng Ngày
        </button>
    </div>
    <a href="/admin/bamboo/expenses/voice{{ !empty($staffToken) ? '?token=' . urlencode($staffToken) : '' }}" class="btn btn-sm btn-warning fw-bold text-dark">
        <i class="fa-solid fa-microphone-lines me-1"></i> + Nhập Chi Phí Mới
    </a>
</div>
    <div id="pane-monthly-report" class="portal-pane {{ ($reportSubView ?? 'monthly') !== 'daily' ? '' : 'd-none' }}">
        <div class="portal-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-chart-pie text-warning me-2"></i>Báo Cáo Tổng Hợp Chi Phí Tháng & Nhận Diện Trùng Lặp</h5>
                    <small class="text-muted">Tự động gộp các mặt hàng nhập nhiều lần trong tháng (Số lần nhập, Tổng SL, Giá nhập TB, Lịch sử nhập) & So sánh tháng trước</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light fw-semibold">Tháng:</span>
                        <input type="month" id="monthlyReportMonthFilter" class="form-control fw-bold" value="{{ $currentMonth }}" onchange="loadMonthlyExpenseReport()">
                    </div>
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light">Hoặc từ:</span>
                        <input type="date" id="monthlyCustomStart" class="form-control">
                        <span class="input-group-text bg-light">đến</span>
                        <input type="date" id="monthlyCustomEnd" class="form-control">
                        <button type="button" class="btn btn-outline-primary fw-semibold" onclick="loadMonthlyExpenseReport(true)">Lọc</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="exportExpenseReportFile('monthly', 'xls')">
                        <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Tháng (.xls)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="exportExpenseReportFile('monthly', 'csv')">
                        CSV
                    </button>
                </div>
            </div>
        </div>

        <!-- KPI Tháng & So sánh tháng trước -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-danger">
                    <div class="text-muted small fw-semibold" id="monthlyKpiPeriodLabel">TỔNG CHI PHÍ THÁNG</div>
                    <div class="fs-4 fw-bold text-danger mt-1" id="monthlyKpiTotalSpent">0 VNĐ</div>
                    <small class="text-success fw-semibold" id="monthlyKpiReconcileBadge"><i class="fa-solid fa-check-double me-1"></i>Khớp 100% giao dịch gốc</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-info">
                    <div class="text-muted small fw-semibold">SO VỚI KỲ TRƯỚC</div>
                    <div class="fs-5 fw-bold mt-1" id="monthlyKpiDiffText">--</div>
                    <small class="text-muted" id="monthlyKpiPrevTotalSub">Kỳ trước: 0 VNĐ</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-primary">
                    <div class="text-muted small fw-semibold">TỔNG SỐ LẦN NHẬP & MẶT HÀNG</div>
                    <div class="fs-4 fw-bold text-primary mt-1" id="monthlyKpiTxCount">0 giao dịch</div>
                    <small class="text-muted" id="monthlyKpiItemsSub">0 mặt hàng chuẩn hóa</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-warning">
                    <div class="text-muted small fw-semibold">CẢNH BÁO TĂNG BẤT THƯỜNG</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1" id="monthlyKpiAnomaliesCount">0 cảnh báo</div>
                    <small class="text-muted" id="monthlyKpiAvgDaySub">TB: 0 ₫/ngày</small>
                </div>
            </div>
        </div>

        <!-- Danh sách Khoản chi tăng bất thường (Nếu có) -->
        <div id="monthlyAnomaliesBanner" class="mb-3 d-none"></div>

        <!-- BẢNG TRỌNG TÂM MỤC 4.5 & 4.7: TỔNG HỢP THEO MẶT HÀNG CHUẨN HÓA (GỘP CÁC LẦN NHẬP TRÙNG LẶP) -->
        <div class="portal-card p-3 mb-3 border border-2 border-success border-opacity-25">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-success">
                        <i class="fa-solid fa-boxes-stacked me-2"></i>Tổng Hợp Khoản Chi Theo Mặt Hàng Chuẩn Hóa (Đã Gộp Trùng Lặp)
                    </h5>
                    <small class="text-muted">
                        Ví dụ: Nhập Bia Tiger 5 lần trong tháng sẽ tự động cộng tổng số thùng, tổng chi phí, tính giá nhập trung bình/thùng và xem lại lịch sử 5 lần nhập. Không gộp nhầm Tiger với Heineken hay Larue.
                    </small>
                </div>
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" id="monthlyItemSearchInput" class="form-control" placeholder="Tìm tên mặt hàng (Tiger, Tôm, Đá...)" oninput="filterMonthlyItemsTable()">
                </div>
            </div>
            <div class="table-responsive" id="monthlyAggregatedItemsTableWrapper"></div>
        </div>

        <!-- Biểu đồ & Tổng hợp Danh mục tháng -->
        <div class="row g-3 mb-3">
            <div class="col-lg-5">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-layer-group text-primary me-1"></i>Tổng Chi Theo Từng Danh Mục</h6>
                    <div id="monthlyByCategoryTableWrapper"></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-chart-column text-success me-1"></i>Biểu Đồ Chi Phí Theo Ngày Trong Tháng</h6>
                    <div style="height: 290px;">
                        <canvas id="monthlyDailyExpenseChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lịch sử giao dịch chi tiết trong tháng -->
        <div class="portal-card p-3">
            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-list-ol text-secondary me-1"></i>Lịch Sử Giao Dịch Gốc Chi Tiết Trong Kỳ (Đối Chiếu Kế Toán)</h6>
            <div class="table-responsive" id="monthlyTransactionsTableWrapper"></div>
        </div>
    </div>

    <div id="pane-daily-report" class="portal-pane {{ ($reportSubView ?? 'monthly') === 'daily' ? '' : 'd-none' }}">
        <div class="portal-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-calendar-day text-primary me-2"></i>Báo Cáo Chi Tiêu Hàng Ngày</h5>
                    <small class="text-muted">Tổng hợp chi tiết theo danh mục, mặt hàng, khoản chi lớn và từng giao dịch trong ngày</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light fw-semibold">Ngày:</span>
                        <input type="date" id="dailyReportDateFilter" class="form-control fw-bold" value="{{ $today }}" onchange="loadDailyExpenseReport(this.value)">
                        <button type="button" class="btn btn-primary fw-bold" onclick="loadDailyExpenseReport(document.getElementById('dailyReportDateFilter').value)">
                            <i class="fa-solid fa-rotate"></i>
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="exportExpenseReportFile('daily', 'xls')">
                        <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Ngày
                    </button>
                </div>
            </div>

            <!-- Chọn nhanh các ngày gần đây có phát sinh chi phí -->
            <div id="recentExpenseDaysChips" class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top"></div>
        </div>

        <!-- KPI Ngày -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-danger">
                    <div class="text-muted small fw-semibold">TỔNG TIỀN CHI TRONG NGÀY</div>
                    <div class="fs-4 fw-bold text-danger mt-1" id="dailyKpiTotalSpent">0 VNĐ</div>
                    <small class="text-muted" id="dailyKpiDateSub">{{ date('d/m/Y', strtotime($today)) }}</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-primary">
                    <div class="text-muted small fw-semibold">SỐ LƯỢNG GIAO DỊCH</div>
                    <div class="fs-4 fw-bold text-primary mt-1" id="dailyKpiTxCount">0 khoản</div>
                    <small class="text-muted" id="dailyKpiSourceSub">🎙️ 0 giọng nói • ⌨️ 0 bàn phím</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-success">
                    <div class="text-muted small fw-semibold">NHÓM DANH MỤC & MẶT HÀNG</div>
                    <div class="fs-4 fw-bold text-success mt-1" id="dailyKpiCatItemCount">0 danh mục</div>
                    <small class="text-muted" id="dailyKpiDistinctItemsSub">0 mặt hàng</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-warning">
                    <div class="text-muted small fw-semibold">PHƯƠNG THỨC THANH TOÁN</div>
                    <div class="fw-bold text-dark mt-1" id="dailyKpiCashAmount">💵 Tiền mặt: 0 ₫</div>
                    <small class="text-primary fw-semibold" id="dailyKpiBankAmount">🏦 Chuyển khoản: 0 ₫</small>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <!-- Chi phí theo Danh mục trong ngày -->
            <div class="col-lg-4">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-tags text-success me-1"></i>Chi Phí Theo Danh Mục</h6>
                    <div id="dailyByCategoryContainer"></div>
                </div>
            </div>
            <!-- Chi phí theo Mặt hàng trong ngày -->
            <div class="col-lg-4">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-box text-primary me-1"></i>Chi Phí Theo Mặt Hàng</h6>
                    <div id="dailyByItemContainer"></div>
                </div>
            </div>
            <!-- Các khoản chi lớn trong ngày -->
            <div class="col-lg-4">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-ranking-star text-danger me-1"></i>Các Khoản Chi Lớn Trong Ngày</h6>
                    <div id="dailyMajorExpensesContainer"></div>
                </div>
            </div>
        </div>

        <!-- Bảng chi tiết từng giao dịch trong ngày -->
        <div class="portal-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-table-list text-warning me-1"></i>Chi Tiết Từng Giao Dịch Chi Tiêu</h6>
                <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="switchPortalTab('voice-expense')">
                    <i class="fa-solid fa-microphone me-1"></i> + Nhập Thêm Khoản Chi
                </button>
            </div>
            <div class="table-responsive" id="dailyTransactionsTableWrapper"></div>
        </div>
    </div>

@endsection

@section('modals')
<!-- MODAL 1: CHỈNH SỬA KHOẢN CHI ĐÃ LƯU -->
<div class="modal fade" id="editSavedExpenseModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #1B432C;">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>Chỉnh Sửa Khoản Chi Phí</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editExpId">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="small fw-bold">Ngày chi:</label>
                        <input type="date" id="editExpDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold">Danh mục chi phí:</label>
                        <select id="editExpCategory" class="form-select form-select-sm"></select>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold">Tên hàng hóa / dịch vụ:</label>
                        <input type="text" id="editExpItemName" class="form-control form-control-sm fw-bold">
                    </div>
                    <div class="col-4">
                        <label class="small fw-bold">Số lượng:</label>
                        <input type="number" step="0.01" id="editExpQty" class="form-control form-control-sm" oninput="recalcEditModalAmounts('qty')">
                    </div>
                    <div class="col-4">
                        <label class="small fw-bold">Đơn vị tính:</label>
                        <input type="text" id="editExpUnit" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="small fw-bold">Đơn giá (VNĐ):</label>
                        <input type="number" step="100" id="editExpUnitPrice" class="form-control form-control-sm" oninput="recalcEditModalAmounts('unit_price')">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold text-danger">Tổng tiền (VNĐ):</label>
                        <input type="number" step="100" id="editExpTotalAmount" class="form-control form-control-sm fw-bold text-danger" oninput="recalcEditModalAmounts('total')">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold">Thanh toán:</label>
                        <select id="editExpPaymentMethod" class="form-select form-select-sm">
                            <option value="cash">💵 Tiền mặt</option>
                            <option value="bank_transfer">🏦 Chuyển khoản</option>
                            <option value="card">💳 Quẹt thẻ</option>
                            <option value="debt">📒 Công nợ / Ghi sổ</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold">Nhà cung cấp / Người nhận tiền:</label>
                        <input type="text" id="editExpVendor" class="form-control form-control-sm" placeholder="VD: Đại lý bia Hùng, Vựa hải sản Ông Lang...">
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold">Ghi chú & Lý do chỉnh sửa:</label>
                        <input type="text" id="editExpNotes" class="form-control form-control-sm" placeholder="Ghi chú thêm...">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="saveEditedExpense()">
                    <i class="fa-solid fa-check me-1"></i> Lưu Thay Đổi
                </button>
            </div>
        </div>
    </div>
</div>


<!-- MODAL 2: XEM CHI TIẾT LỊCH SỬ NHẬP CỦA 1 MẶT HÀNG TRONG THÁNG (MỤC 4.5) -->
<div class="modal fade" id="itemMonthlyHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #10281A;">
                <h6 class="modal-title fw-bold text-warning" id="itemHistoryModalTitle">Lịch Sử Nhập Hàng Trong Tháng</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="itemHistoryModalBody"></div>
        </div>
    </div>
</div>


@endsection

@section('scripts')
    @include('bamboo.admin.partials.portal-scripts')
@endsection
