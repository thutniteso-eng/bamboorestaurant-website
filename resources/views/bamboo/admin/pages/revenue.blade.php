@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <!-- Header Toolbar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-file-invoice-dollar text-warning me-2"></i>Quản Lý Doanh Thu & Hóa Đơn Đã Thanh Toán
                        </h4>
                        <div class="text-muted small">
                            Hệ thống tự động tách riêng <strong>Doanh Thu Thực Tế</strong> và <strong>Dữ Liệu Test / Thử Nghiệm</strong>. Cho phép sửa thông tin thanh toán, xóa hóa đơn test, và in lại hóa đơn theo 7 ngôn ngữ.
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-warning fw-bold text-dark" onclick="markAllCurrentAsTest()">
                            <i class="fa-solid fa-tag me-1"></i> Đánh Dấu Hóa Đơn Cũ Là TEST
                        </button>
                        <button type="button" class="btn btn-outline-danger fw-semibold" onclick="bulkDeleteTestBills()">
                            <i class="fa-solid fa-trash-can me-1"></i> Xóa Sạch Hóa Đơn Test
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="reloadCurrentCmsTab('revenue')">
                            <i class="fa-solid fa-rotate me-1"></i> Tải Lại
                        </button>
                    </div>
                </div>

                <!-- Financial Metric Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6 col-xl-3">
                        <div class="p-3 rounded-4 bg-success bg-opacity-10 border border-success h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-success">DOANH THU THỰC HÔM NAY</span>
                                <span class="badge bg-success">Chính Thức</span>
                            </div>
                            <div class="fs-3 fw-bold text-success mt-2">{{ number_format($stats['today_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                            <div class="small text-muted mt-1"><i class="fa-solid fa-circle-check me-1 text-success"></i>{{ $stats['today_orders'] ?? 0 }} đơn khách hàng thực tế</div>
                            <div class="mt-2 pt-2 border-top border-success border-opacity-25 d-flex flex-wrap gap-1" style="font-size: 11px;">
                                <span class="badge bg-white text-dark border">💵 TM: {{ number_format($stats['today_cash'] ?? 0, 0, ',', '.') }} ₫</span>
                                <span class="badge bg-white text-primary border">🏦 CK: {{ number_format($stats['today_bank'] ?? 0, 0, ',', '.') }} ₫</span>
                                <span class="badge bg-white text-dark border">💳 Thẻ: {{ number_format($stats['today_card'] ?? 0, 0, ',', '.') }} ₫</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="p-3 rounded-4 bg-primary bg-opacity-10 border border-primary h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-primary">DOANH THU {{ mb_strtoupper($stats['current_month_label'] ?? 'THÁNG NÀY', 'UTF-8') }}</span>
                                <span class="badge bg-primary">{{ $stats['current_month_orders'] ?? 0 }} Đơn</span>
                            </div>
                            <div class="fs-3 fw-bold text-primary mt-2">{{ number_format($stats['current_month_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                            <div class="small text-muted mt-1"><i class="fa-solid fa-calendar-check me-1 text-primary"></i>{{ $stats['current_month_days'] ?? 0 }} ngày trong tháng hiện tại (tách riêng)</div>
                            <div class="mt-2 pt-2 border-top border-primary border-opacity-25 d-flex flex-wrap gap-1" style="font-size: 11px;">
                                <span class="badge bg-white text-dark border">💵 {{ number_format($stats['current_month_cash'] ?? 0, 0, ',', '.') }} ₫</span>
                                <span class="badge bg-white text-primary border">🏦 {{ number_format($stats['current_month_bank'] ?? 0, 0, ',', '.') }} ₫</span>
                                <span class="badge bg-white text-dark border">💳 {{ number_format($stats['current_month_card'] ?? 0, 0, ',', '.') }} ₫</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="p-3 rounded-4 bg-light border border-dark border-opacity-25 h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-dark">TỔNG LŨY KẾ TOÀN THỜI GIAN</span>
                                <span class="badge bg-dark">{{ $stats['all_real_orders'] ?? 0 }} Đơn</span>
                            </div>
                            <div class="fs-3 fw-bold text-dark mt-2">{{ number_format($stats['all_real_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                            <div class="small text-muted mt-1">Tổng cộng {{ count($monthlyRevenueStats ?? []) }} tháng (Khớp 100% bảng dưới)</div>
                            <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-1" style="font-size: 11px;">
                                <span class="badge bg-success-subtle text-success border border-success-subtle">💵 {{ number_format($stats['all_real_cash'] ?? 0, 0, ',', '.') }} ₫</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">🏦 {{ number_format($stats['all_real_bank'] ?? 0, 0, ',', '.') }} ₫</span>
                                <span class="badge bg-dark-subtle text-dark border border-dark-subtle">💳 {{ number_format($stats['all_real_card'] ?? 0, 0, ',', '.') }} ₫</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="p-3 rounded-4 bg-warning bg-opacity-10 border border-warning h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-dark">DỮ LIỆU TEST / THỬ NGHIỆM</span>
                                <span class="badge bg-warning text-dark">Tách Riêng</span>
                            </div>
                            <div class="fs-4 fw-bold text-danger mt-2">{{ number_format($stats['all_test_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                            <div class="small text-muted mt-1">
                                Hôm nay: <strong>{{ number_format($stats['today_test_revenue'] ?? 0, 0, ',', '.') }} ₫</strong> ({{ $stats['today_test_orders'] ?? 0 }} đơn) • Tổng: {{ $stats['all_test_orders'] ?? 0 }} đơn test
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MONTHLY REVENUE SUMMARY TABLE (TÁCH RIÊNG DOANH THU TỪNG THÁNG) -->
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #F4F9FF; border: 1.5px solid #BFDBFE !important;">
                    <div class="card-header bg-primary bg-opacity-10 border-bottom border-primary border-opacity-25 py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="fw-bold mb-1 text-dark">
                                <i class="fa-solid fa-calendar-days text-primary me-2"></i>Bảng Tổng Hợp Doanh Thu Theo Từng Tháng (Tách Riêng)
                            </h5>
                            <small class="text-muted">
                                Tách bạch hoàn toàn doanh thu từng tháng. Bấm <strong>"Xem tháng này"</strong> để lọc nhanh bảng ngày và hóa đơn bên dưới theo đúng tháng đó.
                            </small>
                        </div>
                        <span class="badge bg-primary px-3 py-2 fw-semibold">
                            {{ count($monthlyRevenueStats ?? []) }} tháng ghi nhận
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="monthlyRevenueSummaryTable">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-3">Tháng</th>
                                        <th class="text-center">Số Ngày</th>
                                        <th class="text-center">Đơn Thật</th>
                                        <th class="text-center">Số Khách</th>
                                        <th class="text-end">💵 Tiền Mặt</th>
                                        <th class="text-end">🏦 VietQR</th>
                                        <th class="text-end">💳 Quẹt Thẻ</th>
                                        <th class="text-end bg-primary bg-opacity-10 text-primary fw-bold">TỔNG DOANH THU THÁNG</th>
                                        <th class="text-end">TB / Ngày</th>
                                        <th class="text-center">Thao Tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($monthlyRevenueStats ?? [] as $m)
                                        <tr class="monthly-rev-row" data-month="{{ $m->month_key }}">
                                            <td class="ps-3">
                                                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                                    <span>{{ $m->month_label }}</span>
                                                    @if($m->month_key === ($currentMonthKey ?? ''))
                                                        <span class="badge bg-primary" style="font-size: 0.65rem;">Tháng hiện tại</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-center fw-semibold">{{ $m->days_count }} ngày</td>
                                            <td class="text-center">
                                                <span class="badge bg-dark-subtle text-dark border px-2 py-1">{{ $m->real_orders_count }} đơn</span>
                                            </td>
                                            <td class="text-center text-secondary fw-semibold">{{ $m->total_guests ?: '--' }}</td>
                                            <td class="text-end fw-semibold text-dark">{{ number_format($m->real_cash, 0, ',', '.') }} ₫</td>
                                            <td class="text-end fw-semibold text-primary">{{ number_format($m->real_bank, 0, ',', '.') }} ₫</td>
                                            <td class="text-end fw-semibold text-dark">{{ number_format($m->real_card, 0, ',', '.') }} ₫</td>
                                            <td class="text-end bg-primary bg-opacity-10">
                                                <div class="fs-6 fw-bold text-primary">{{ number_format($m->real_revenue, 0, ',', '.') }} ₫</div>
                                            </td>
                                            <td class="text-end">
                                                <small class="text-muted">{{ number_format($m->avg_day, 0, ',', '.') }} ₫</small>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-outline-primary fw-bold px-2 py-1" onclick="filterRevenueByMonth('{{ $m->month_key }}')">
                                                    <i class="fa-solid fa-filter me-1"></i>Xem tháng này
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="text-center py-3 text-muted">Chưa có dữ liệu doanh thu theo tháng.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- DAILY REVENUE BREAKDOWN TABLE (DOANH THU TỔNG HỢP THEO TỪNG NGÀY CHO QUẢN TRỊ) -->
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #FFFDF9; border: 1.5px solid #FDE68A !important;">
                    <div class="card-header bg-warning bg-opacity-10 border-bottom border-warning border-opacity-25 py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h5 class="fw-bold mb-1 text-dark">
                                <i class="fa-solid fa-chart-line text-warning me-2"></i>Bảng Thống Kê Doanh Thu Chi Tiết Theo Ngày
                            </h5>
                            <small class="text-muted" id="dailyRevActiveScopeNote">
                                Đang lọc theo tháng. Bấm nút tháng hoặc "Tất cả" để chuyển đổi nhanh.
                            </small>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="btn-group btn-group-sm" role="group" id="revenueMonthFilterGroup" data-default-month="{{ $currentMonthKey ?? '' }}">
                                @foreach($monthlyRevenueStats ?? [] as $m)
                                    <button type="button"
                                        class="btn rev-month-pill {{ $m->month_key === ($currentMonthKey ?? '') ? 'btn-primary active fw-bold' : 'btn-outline-primary fw-semibold' }}"
                                        data-month="{{ $m->month_key }}"
                                        onclick="filterRevenueByMonth('{{ $m->month_key }}', this)">
                                        {{ $m->month_label }}
                                    </button>
                                @endforeach
                                <button type="button" class="btn rev-month-pill btn-outline-dark fw-semibold" data-month="all" onclick="filterRevenueByMonth('all', this)">
                                    Tất cả ({{ count($dailyRevenueStats ?? []) }} ngày)
                                </button>
                            </div>
                            <div class="input-group input-group-sm" style="max-width: 300px;">
                                <span class="input-group-text bg-white"><i class="fa-regular fa-calendar text-muted"></i></span>
                                <input type="date" id="dailyRevStartDate" class="form-control" onchange="filterDailyRevenueTable()" title="Từ ngày">
                                <span class="input-group-text bg-white">-</span>
                                <input type="date" id="dailyRevEndDate" class="form-control" onchange="filterDailyRevenueTable()" title="Đến ngày">
                                <button class="btn btn-outline-secondary" type="button" onclick="resetDailyRevDateFilter()" title="Xem tất cả">Xóa lọc</button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="dailyRevenueBreakdownTable">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-3">Ngày Bán</th>
                                        <th class="text-center">Đơn Thật</th>
                                        <th class="text-center">Số Khách</th>
                                        <th class="text-end">💵 Tiền Mặt</th>
                                        <th class="text-end">🏦 VietQR</th>
                                        <th class="text-end">💳 Quẹt Thẻ</th>
                                        <th class="text-end bg-success bg-opacity-10 text-success fw-bold">TỔNG DOANH THU</th>
                                        <th class="text-end">TB / Đơn</th>
                                        <th class="text-end">TB / Khách</th>
                                        <th class="text-center">Chi Tiết</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $totRealOrders = 0;
                                        $totGuests = 0;
                                        $totCash = 0;
                                        $totBank = 0;
                                        $totCard = 0;
                                        $totRealRev = 0;
                                    @endphp
                                    @forelse($dailyRevenueStats as $day)
                                        @php
                                            $totRealOrders += $day->real_orders_count;
                                            $totGuests += $day->total_guests;
                                            $totCash += $day->real_cash;
                                            $totBank += $day->real_bank;
                                            $totCard += $day->real_card;
                                            $totRealRev += $day->real_revenue;
                                            $dayTimestamp = strtotime($day->report_date);
                                            $dayOfWeekNum = date('N', $dayTimestamp);
                                            $dayOfWeekNames = [
                                                1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư',
                                                4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ Nhật'
                                            ];
                                            $dayOfWeekVi = $dayOfWeekNames[$dayOfWeekNum] ?? '';
                                            $isToday = ($day->report_date === now()->timezone('Asia/Ho_Chi_Minh')->toDateString());
                                        @endphp
                                        <tr class="daily-rev-row"
                                            data-date="{{ $day->report_date }}"
                                            data-month="{{ substr((string) $day->report_date, 0, 7) }}"
                                            data-orders="{{ $day->real_orders_count }}"
                                            data-guests="{{ $day->total_guests }}"
                                            data-cash="{{ $day->real_cash }}"
                                            data-bank="{{ $day->real_bank }}"
                                            data-card="{{ $day->real_card }}"
                                            data-rev="{{ $day->real_revenue }}">
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                                    <span>{{ date('d/m/Y', $dayTimestamp) }}</span>
                                                    @if($isToday)
                                                        <span class="badge bg-success" style="font-size: 0.65rem;">Hôm nay</span>
                                                    @endif
                                                </div>
                                                <small class="text-muted">{{ $dayOfWeekVi }}</small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-dark-subtle text-dark border px-2 py-1 fs-6">
                                                    {{ $day->real_orders_count }} đơn
                                                </span>
                                                @if($day->test_orders_count > 0)
                                                    <div><small class="text-muted" title="{{ number_format($day->test_revenue, 0, ',', '.') }} ₫">(+{{ $day->test_orders_count }} test)</small></div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="fw-semibold text-secondary">
                                                    <i class="fa-solid fa-users me-1 text-muted"></i>{{ $day->total_guests ?: '--' }}
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="fw-semibold text-dark">{{ number_format($day->real_cash, 0, ',', '.') }} ₫</div>
                                            </td>
                                            <td class="text-end">
                                                <div class="fw-semibold text-primary">{{ number_format($day->real_bank, 0, ',', '.') }} ₫</div>
                                            </td>
                                            <td class="text-end">
                                                <div class="fw-semibold text-dark">{{ number_format($day->real_card, 0, ',', '.') }} ₫</div>
                                            </td>
                                            <td class="text-end bg-success bg-opacity-10">
                                                <div class="fs-6 fw-bold text-success">{{ number_format($day->real_revenue, 0, ',', '.') }} ₫</div>
                                            </td>
                                            <td class="text-end">
                                                <small class="text-muted">{{ number_format($day->avg_bill, 0, ',', '.') }} ₫</small>
                                            </td>
                                            <td class="text-end">
                                                <small class="text-muted">{{ $day->avg_guest > 0 ? number_format($day->avg_guest, 0, ',', '.') . ' ₫' : '--' }}</small>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-outline-primary fw-semibold px-2 py-1" onclick="filterBillsBySpecificDate('{{ $day->report_date }}')" title="Lọc xem chi tiết từng hóa đơn ngày này ở bảng dưới">
                                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Xem đơn
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="text-center py-4 text-muted">
                                                <i class="fa-solid fa-receipt fs-2 mb-2 d-block text-secondary opacity-50"></i>
                                                Chưa có dữ liệu doanh thu đóng bàn nào được ghi nhận.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if(count($dailyRevenueStats ?? []) > 0)
                                    <tfoot class="table-dark fw-bold border-top border-warning">
                                        <tr id="dailyRevSummaryRow">
                                            <td class="ps-4">TỔNG CỘNG</td>
                                            <td class="text-center" id="sumDailyRealOrders">{{ $totRealOrders }} đơn</td>
                                            <td class="text-center" id="sumDailyGuests">{{ $totGuests }} khách</td>
                                            <td class="text-end" id="sumDailyCash">{{ number_format($totCash, 0, ',', '.') }} ₫</td>
                                            <td class="text-end" id="sumDailyBank">{{ number_format($totBank, 0, ',', '.') }} ₫</td>
                                            <td class="text-end" id="sumDailyCard">{{ number_format($totCard, 0, ',', '.') }} ₫</td>
                                            <td class="text-end text-warning fs-6" id="sumDailyTotalRev">{{ number_format($totRealRev, 0, ',', '.') }} ₫</td>
                                            <td class="text-end" id="sumDailyAvgBill">{{ $totRealOrders > 0 ? number_format($totRealRev / $totRealOrders, 0, ',', '.') . ' ₫' : '0 ₫' }}</td>
                                            <td class="text-end" id="sumDailyAvgGuest">{{ $totGuests > 0 ? number_format($totRealRev / $totGuests, 0, ',', '.') . ' ₫' : '0 ₫' }}</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Filter & Search Toolbar for Invoices -->
                <div class="bg-light p-3 rounded-4 border mb-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3">
                            <div class="btn-group w-100" role="group" id="billTypeFilters">
                                <button type="button" class="btn btn-sm btn-dark active" onclick="filterPaidBills('all', this)">
                                    Tất cả ({{ count($paidBills ?? []) }})
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="filterPaidBills('real', this)">
                                    🟢 Thật ({{ $paidBills->where('is_test', 0)->count() }})
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-warning text-dark" onclick="filterPaidBills('test', this)">
                                    🟡 Test ({{ $paidBills->where('is_test', 1)->count() }})
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select id="billPaymentFilter" class="form-select form-select-sm" onchange="applyBillFilters()">
                                <option value="all">Phương thức: Tất cả</option>
                                <option value="cod">💵 Tiền mặt</option>
                                <option value="bamboo_bank">🏦 VietQR</option>
                                <option value="bamboo_card">💳 Quẹt thẻ</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white" title="Lọc theo ngày thanh toán"><i class="fa-regular fa-calendar text-muted"></i></span>
                                <input type="date" id="billDateFilter" class="form-control" onchange="applyBillFilters()" title="Lọc hóa đơn theo ngày">
                                <button class="btn btn-outline-secondary" type="button" onclick="clearBillDateFilter()" title="Xóa lọc ngày">✕</button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" id="billSearchInput" class="form-control" placeholder="Tìm mã HĐ, tên bàn, khu vực, món..." oninput="applyBillFilters()">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Invoices Table -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 border" id="paidBillsTable">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 10%;">Mã HĐ</th>
                                <th style="width: 12%;">Bàn / Khu Vực</th>
                                <th style="width: 13%;">Thời Gian</th>
                                <th style="width: 24%;">Chi Tiết Món Ăn</th>
                                <th style="width: 11%;" class="text-end">Tổng Tiền</th>
                                <th style="width: 9%;" class="text-center">Thanh Toán</th>
                                <th style="width: 8%;" class="text-center">Phân Loại</th>
                                <th style="width: 13%;" class="text-end">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paidBills as $b)
                                @php
                                    $isTest = (int) ($b->is_test ?? 0);
                                    $rawPm = strtolower(trim((string) ($b->payment_method ?? 'cod')));
                                    $payLabel = '💵 Tiền mặt';
                                    $payClass = 'bg-success';
                                    $normalizedPm = 'cod';
                                    if (in_array($rawPm, ['bamboo_bank', 'bank_qr', 'bank', 'transfer', 'bank_transfer', 'vietqr', 'qr'], true)) {
                                        $payLabel = '🏦 VietQR / CK';
                                        $payClass = 'bg-primary';
                                        $normalizedPm = 'bamboo_bank';
                                    } elseif (in_array($rawPm, ['bamboo_card', 'card', 'pos_card', 'credit_card'], true)) {
                                        $payLabel = '💳 Quẹt Thẻ';
                                        $payClass = 'bg-dark';
                                        $normalizedPm = 'bamboo_card';
                                    }
                                @endphp
                                <tr class="bill-row" id="bill-row-{{ $b->id }}"
                                    data-is-test="{{ $isTest }}"
                                    data-payment="{{ $normalizedPm }}"
                                    data-month="{{ $b->closed_at ? date('Y-m', strtotime($b->closed_at)) : '' }}"
                                    data-date="{{ $b->closed_at ? date('Y-m-d', strtotime($b->closed_at)) : '' }}"
                                    data-search="{{ strtolower(($b->session_code ?? '') . ' ' . ($b->table_name ?? '') . ' ' . ($b->zone_name ?? '') . ' ' . ($b->items_summary ?? '') . ' ' . ($b->notes ?? '')) }}">
                                    <td>
                                        <div class="fw-bold text-dark">#{{ $b->session_code }}</div>
                                        <small class="text-muted">ID: {{ $b->id }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-danger">{{ $b->table_name ?? 'Bàn' }}</div>
                                        <span class="badge {{ ($b->zone_code ?? '') === 'beach' ? 'bg-warning text-dark' : 'bg-success' }}">
                                            {{ $b->zone_name ?? 'Trong nhà' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <i class="fa-regular fa-clock me-1 text-muted"></i>{{ $b->closed_at ? date('H:i d/m/Y', strtotime($b->closed_at)) : '--:--' }}
                                        </div>
                                        <small class="text-muted">Thời lượng: {{ $b->minutes_seated ?? 0 }} phút</small>
                                    </td>
                                    <td>
                                        <div class="small fw-bold text-dark mb-1">
                                            <i class="fa-solid fa-utensils me-1 text-warning"></i>{{ $b->items_count }} món đã dùng:
                                        </div>
                                        <div class="small text-muted text-truncate" style="max-width: 320px;" title="{{ $b->items_summary }}">
                                            {{ $b->items_summary ?: 'Không có dữ liệu món' }}
                                        </div>
                                        @if(!empty($b->notes))
                                            <small class="text-secondary fst-italic d-block mt-1"><i class="fa-regular fa-note-sticky me-1"></i>{{ $b->notes }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="fs-6 fw-bold {{ $isTest ? 'text-secondary text-decoration-line-through-none' : 'text-success' }}">
                                            {{ number_format($b->total_amount, 0, ',', '.') }} ₫
                                        </div>
                                        @if(($b->discount_amount ?? 0) > 0)
                                            <small class="text-danger d-block">-{{ number_format($b->discount_amount, 0, ',', '.') }} ₫</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $payClass }} px-2 py-1">
                                            {{ $payLabel }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div id="badge-test-container-{{ $b->id }}">
                                            @if($isTest)
                                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold py-1 px-2 border-warning"
                                                        title="Hóa đơn Test. Nhấn để chuyển thành Hóa Đơn Thật"
                                                        onclick="toggleBillTest({{ $b->id }})">
                                                    <i class="fa-solid fa-vial me-1"></i>TEST
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-sm btn-success fw-bold py-1 px-2"
                                                        title="Hóa đơn Thật. Nhấn để chuyển thành Hóa Đơn Test"
                                                        onclick="toggleBillTest({{ $b->id }})">
                                                    <i class="fa-solid fa-circle-check me-1"></i>THẬT
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <!-- View Details -->
                                            <button type="button" class="btn btn-outline-dark" title="Xem chi tiết hóa đơn" onclick="openBillDetailsModal({{ $b->id }})">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>

                                            <!-- Reprint in 7 Languages -->
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" title="In lại hóa đơn thanh toán (Chọn ngôn ngữ)">
                                                    <i class="fa-solid fa-print me-1"></i> In Lại
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow">
                                                    <li><h6 class="dropdown-header text-uppercase small fw-bold">Chọn ngôn ngữ in phiếu</h6></li>
                                                    <li><a class="dropdown-item" href="/pos/print/receipt/{{ $b->id }}?lang=vi&paper=80mm" target="_blank">🇻🇳 Tiếng Việt (Mặc định)</a></li>
                                                    <li><a class="dropdown-item" href="/pos/print/receipt/{{ $b->id }}?lang=en&paper=80mm" target="_blank">🇬🇧 English</a></li>
                                                    <li><a class="dropdown-item" href="/pos/print/receipt/{{ $b->id }}?lang=ru&paper=80mm" target="_blank">🇷🇺 Русский (Nga)</a></li>
                                                    <li><a class="dropdown-item" href="/pos/print/receipt/{{ $b->id }}?lang=de&paper=80mm" target="_blank">🇩🇪 Deutsch (Đức)</a></li>
                                                    <li><a class="dropdown-item" href="/pos/print/receipt/{{ $b->id }}?lang=fr&paper=80mm" target="_blank">🇫🇷 Français (Pháp)</a></li>
                                                    <li><a class="dropdown-item" href="/pos/print/receipt/{{ $b->id }}?lang=ja&paper=80mm" target="_blank">🇯🇵 日本語 (Nhật)</a></li>
                                                    <li><a class="dropdown-item" href="/pos/print/receipt/{{ $b->id }}?lang=ko&paper=80mm" target="_blank">🇰🇷 한국어 (Hàn)</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-secondary small" href="/pos/print/receipt/{{ $b->id }}?lang=vi&paper=58mm" target="_blank"><i class="fa-solid fa-mobile-screen me-1"></i> Khổ nhỏ 58mm (Sunmi)</a></li>
                                                </ul>
                                            </div>

                                            <!-- Edit Bill -->
                                            <button type="button" class="btn btn-outline-secondary" title="Sửa thông tin hóa đơn" onclick="openEditBillModal({{ $b->id }}, '{{ $b->session_code }}', '{{ $b->payment_method ?? 'cod' }}', {{ (float)$b->total_amount }}, {{ (float)($b->discount_amount ?? 0) }}, {{ $isTest }}, '{{ addslashes($b->notes ?? '') }}')">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>

                                            <!-- Delete Bill -->
                                            <button type="button" class="btn btn-outline-danger" title="Xóa hóa đơn này" onclick="deleteBill({{ $b->id }}, '{{ $b->session_code }}', {{ $isTest }})">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr id="noBillsRow">
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-receipt fs-1 d-block mb-3 text-secondary opacity-50"></i>
                                        Chưa có hóa đơn thanh toán nào trong hệ thống.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


@endsection

@section('modals')
<!-- BILL DETAILS POPUP MODAL -->

<div class="modal fade" id="billDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning" id="billDetailsModalTitle">
                    <i class="fa-solid fa-file-invoice me-2"></i>Chi Tiết Hóa Đơn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="billDetailsModalBody">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border text-warning mb-2" role="status"></div>
                    <div>Đang tải chi tiết hóa đơn...</div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <div class="dropdown">
                        <button class="btn btn-success dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-print me-1"></i> In Lại Hóa Đơn (7 Ngôn Ngữ)
                        </button>
                        <ul class="dropdown-menu shadow" id="billDetailsReprintMenu">
                            <!-- Populated dynamically -->
                        </ul>
                    </div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
</div>
</div>


<div class="modal fade" id="editBillModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning">
                    <i class="fa-solid fa-pen-to-square me-2"></i>Chỉnh Sửa Thông Tin Hóa Đơn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="editBillSessionId">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Mã Hóa Đơn</label>
                    <input type="text" id="editBillCode" class="form-control bg-light" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Phương Thức Thanh Toán</label>
                    <select id="editBillPaymentMethod" class="form-select">
                        <option value="cod">💵 Tiền mặt (Cash)</option>
                        <option value="bamboo_bank">🏦 Chuyển khoản (VietQR)</option>
                        <option value="bamboo_card">💳 Quẹt thẻ (Card POS)</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Tổng Tiền (VNĐ)</label>
                        <input type="number" id="editBillTotalAmount" class="form-control" min="0" step="1000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Tiền Giảm Giá (VNĐ)</label>
                        <input type="number" id="editBillDiscountAmount" class="form-control" min="0" step="1000" value="0">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Ghi Chú Hóa Đơn</label>
                    <textarea id="editBillNotes" class="form-control" rows="2" placeholder="Ghi chú kế toán, lý do chỉnh sửa..."></textarea>
                </div>
                <div class="p-3 rounded-3 bg-warning bg-opacity-10 border border-warning mb-2">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="editBillIsTest">
                        <label class="form-check-label fw-bold text-dark" for="editBillIsTest">
                            Đây là Dữ Liệu Test / Chạy Thử (Tách khỏi doanh thu thực tế)
                        </label>
                    </div>
                    <small class="text-muted d-block mt-1">
                        Khi bật mục này, số tiền của hóa đơn sẽ không được tính vào két tiền & doanh thu chính thức của nhà hàng.
                    </small>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-warning fw-bold text-dark" onclick="submitEditBill()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thay Đổi
                </button>
            </div>
        </div>
    </div>
</div>


@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
