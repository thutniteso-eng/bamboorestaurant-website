@extends('bamboo.admin.layouts.master')

@section('content')
    @php
        $tokenSuffix = !empty($staffToken) ? ('?token=' . urlencode((string) $staffToken)) : '';
    @endphp
    <!-- MOBILE-FIRST APP LAUNCHER (Hiển thị lưới 15 mục quản trị ngay đầu trang trên Điện thoại) -->
    <div class="cms-card p-3 mb-3 d-lg-none border border-warning">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold text-dark small"><i class="fa-solid fa-table-cells-large text-warning me-1"></i>CHỌN NHANH MỤC QUẢN TRỊ (15 MÀN HÌNH):</span>
            <span class="badge bg-dark text-warning">Mobile-First</span>
        </div>
        <div class="row g-2">
            @foreach($screensMeta ?? [] as $sKey => $sMeta)
                @if($sKey !== 'dashboard')
                    <div class="col-6">
                        <a href="{{ $sMeta['url'] . $tokenSuffix }}" class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light text-decoration-none text-dark h-100 shadow-sm">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 30px; height: 30px; background: #10281A; color: {{ $sMeta['color'] }};">
                                <i class="fa-solid {{ $sMeta['icon'] }}" style="font-size: 13px;"></i>
                            </span>
                            <span class="fw-bold" style="font-size: 11.5px; line-height: 1.25;">{{ $sMeta['short_title'] }}</span>
                        </a>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card p-3 h-100 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small fw-semibold">Doanh Thu Thật</span>
                    <span class="badge bg-success-subtle text-success border border-success">Chính thức</span>
                </div>
                <div class="fs-4 fw-bold text-success mt-1">{{ number_format($stats['today_revenue'], 0, ',', '.') }} ₫</div>
                <small class="text-muted"><i class="fa-solid fa-receipt me-1"></i>{{ $stats['today_orders'] }} đơn hôm nay</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card p-3 h-100 border-start border-4 border-warning bg-warning-subtle bg-opacity-25">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small fw-semibold">Dữ Liệu Test / Demo</span>
                    <span class="badge bg-warning text-dark">Tách riêng</span>
                </div>
                <div class="fs-4 fw-bold text-secondary mt-1">{{ number_format($stats['today_test_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                <small class="text-muted"><i class="fa-solid fa-vial me-1"></i>{{ $stats['today_test_orders'] ?? 0 }} đơn test hôm nay</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card p-3 h-100">
                <div class="text-muted small fw-semibold">Bàn đang có khách</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ $stats['occupied_tables'] }} / {{ $stats['total_tables'] ?? count($tables) }} Bàn</div>
                <small class="text-muted">Trong Nhà ({{ $stats['indoor_tables'] ?? $tables->where('zone_code', 'indoor')->count() }}) • Bãi Cát ({{ $stats['beach_tables'] ?? $tables->where('zone_code', 'beach')->count() }})</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card p-3 h-100">
                <div class="text-muted small fw-semibold">Đặt bàn chờ xác nhận</div>
                <div class="fs-4 fw-bold text-warning-emphasis mt-1">{{ $stats['pending_reservations'] }} phiếu</div>
                <small class="text-muted">Hôm nay: {{ $stats['today_reservations'] }} lượt đặt</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card p-3 h-100">
                <div class="text-muted small fw-semibold">Thực đơn hiện có</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $stats['total_dishes'] }} món</div>
                <small class="text-muted">{{ count($categories) }} nhóm thực đơn</small>
            </div>
        </div>
        <div class="col-12 col-md-8 col-xl-2">
            <div class="kpi-card p-3 h-100 d-flex flex-column justify-content-between bg-dark text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-warning text-dark fw-bold"><i class="fa-solid fa-file-invoice-dollar me-1"></i>HÓA ĐƠN</span>
                    <span class="small text-white-50">{{ count($paidBills ?? []) }} HĐ</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-warning mt-2 w-100 fw-bold" onclick="switchCmsTab('#tab-revenue')">
                    <i class="fa-solid fa-arrow-right me-1"></i> Quản Lý Doanh Thu
                </button>
            </div>
        </div>
    </div>

<div class="dedicated-screen-section">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="cms-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="fw-bold mb-0"><i class="fa-solid fa-calendar-day text-danger me-2"></i>Danh Sách Khách Đặt Bàn Giữ Chỗ Gần Nhất</h5>
                                <small class="text-muted">Khách đặt bàn từ trang chủ (không cần thanh toán trước)</small>
                            </div>
                            <button class="btn btn-sm btn-outline-danger" onclick="switchCmsTab('#tab-reservations')">Xem tất cả</button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle small mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 24%;">Mã & Khách Hàng</th>
                                        <th style="width: 15%;">Ngày & Giờ Hẹn</th>
                                        <th style="width: 29%;">Số Khách & Ghi Chú</th>
                                        <th style="width: 20%;">Cọc & Trạng Thái</th>
                                        <th class="text-end" style="width: 12%;">Thao Tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($reservations->take(10) as $r)
                                        <tr class="reservation-row-{{ $r->id }}">
                                            <td>
                                                <span class="badge bg-danger-subtle text-danger border border-danger fw-bold mb-1">{{ $r->reservation_code }}</span>
                                                <div class="fw-bold text-dark">{{ $r->customer_name }}</div>
                                                <a href="javascript:void(0)" onclick='openCustomerContactModal({{ json_encode($r->customer_name) }}, "{{ $r->customer_phone }}", @json($r))' class="btn btn-xs btn-outline-primary fw-bold text-decoration-none py-0 px-2 mt-1" title="Bấm để chọn gửi tin nhắn Zalo hoặc WhatsApp"><i class="fa-solid fa-phone me-1"></i>{{ $r->customer_phone }}</a>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-primary">{{ $r->reservation_time }}</div>
                                                <div class="text-muted">{{ $r->reservation_date }}</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-dark">{{ $r->guest_count }} khách</span>
                                                <span class="badge {{ $r->preferred_zone === 'beach' ? 'bg-warning text-dark' : 'bg-success' }}">
                                                    {{ $r->preferred_zone === 'beach' ? '🏖️ Bãi Cát' : ($r->preferred_zone === 'indoor' ? '🏠 Trong Nhà' : 'Bất kỳ') }}
                                                </span>
                                                @if($r->special_request)
                                                    <div class="text-muted mt-1" style="font-size: 0.75rem; word-break: break-word;">💬 {{ $r->special_request }}</div>
                                                @endif
                                            </td>
                                            <td class="reservation-deposit-cell-{{ $r->id }}">
                                                @if(!empty($r->deposit_required))
                                                    @if(($r->deposit_status ?? '') === 'paid')
                                                        <span class="badge bg-success-subtle text-success border border-success fw-bold p-1 d-block mb-1">
                                                            <i class="fa-solid fa-check-circle me-1"></i> Đã Cọc {{ number_format((float)$r->deposit_amount, 0, ',', '.') }} ₫
                                                        </span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning fw-bold p-1 d-block mb-1">
                                                            <i class="fa-solid fa-clock me-1"></i> Chờ Cọc {{ number_format((float)$r->deposit_amount, 0, ',', '.') }} ₫
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="badge bg-light text-muted border d-inline-block mb-1">Miễn cọc</span>
                                                @endif
                                                <div>
                                                    @if($r->status === 'pending')
                                                        <span class="badge bg-warning text-dark">Chờ xác nhận</span>
                                                    @elseif($r->status === 'confirmed')
                                                        <span class="badge bg-primary">Đã giữ bàn</span>
                                                    @elseif($r->status === 'seated')
                                                        <span class="badge bg-success">Khách đã vào bàn</span>
                                                    @elseif($r->status === 'completed')
                                                        <span class="badge bg-info-subtle text-success border border-success fw-bold">🌟 Đã dùng bữa xong</span>
                                                    @else
                                                        <span class="badge bg-secondary">Đã hủy</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    @if(!empty($r->deposit_required) && ($r->deposit_status ?? '') !== 'paid')
                                                        <button type="button" class="btn btn-sm btn-success py-1 px-2 fw-bold btn-confirm-deposit-{{ $r->id }}" title="Xác nhận đã nhận tiền cọc" onclick="confirmReservationDeposit({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                                            <i class="fa-solid fa-check"></i>
                                                        </button>
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" title="Xóa vĩnh viễn phiếu đặt bàn này" onclick="deleteReservationRow({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Chưa có phiếu đặt bàn giữ chỗ nào.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="cms-card p-4 h-100">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-compass-drafting text-warning me-2"></i>Lối Tắt Quản Trị Nhanh</h5>
                        <div class="d-grid gap-3">
                            <button type="button" class="btn btn-outline-success text-start p-3 rounded-3 border-2" onclick="switchCmsTab('#tab-expenses')">
                                <div class="fw-bold text-success"><i class="fa-solid fa-microphone-lines text-danger me-2"></i>🎙️ Nhật Ký Chi Phí Hàng Ngày Bằng Giọng Nói (Mới)</div>
                                <small class="text-muted">Nhập chi tiêu hàng ngày bằng giọng nói trên điện thoại, tự động phân loại 12 danh mục, gộp khoản chi trùng lặp & báo cáo ngày/tháng.</small>
                            </button>
                            <button type="button" class="btn btn-outline-danger text-start p-3 rounded-3 border-2" onclick="switchCmsTab('#tab-bestselling')">
                                <div class="fw-bold text-danger"><i class="fa-solid fa-fire text-warning me-2"></i>🔥 Thống Kê Xếp Hạng Món Ăn Bán Chạy (Mới)</div>
                                <small class="text-muted">Xếp hạng món ăn khách gọi nhiều nhất theo số lượng thực tế, doanh thu, tỷ trọng %, biểu đồ trực quan & xuất Excel.</small>
                            </button>
                            <button type="button" class="btn btn-outline-dark text-start p-3 rounded-3" onclick="switchCmsTab('#tab-cms')">
                                <div class="fw-bold"><i class="fa-solid fa-globe text-danger me-2"></i>Sửa Nội Dung Trang Chủ & Bản Đồ</div>
                                <small class="text-muted">Đổi tiêu đề, câu chuyện thương hiệu, link Google Maps, giờ mở cửa, mật khẩu Wi-Fi...</small>
                            </button>
                            <button type="button" class="btn btn-outline-dark text-start p-3 rounded-3" onclick="switchCmsTab('#tab-menu')">
                                <div class="fw-bold"><i class="fa-solid fa-utensils text-success me-2"></i>Cập Nhật Chi Tiết Món & Nguyên Liệu</div>
                                <small class="text-muted">Chỉnh sửa giá bán, thành phần nguyên liệu, thời gian chế biến, khẩu phần & hình ảnh...</small>
                            </button>
                            <button type="button" class="btn btn-outline-dark text-start p-3 rounded-3" onclick="switchCmsTab('#tab-printers')">
                                <div class="fw-bold"><i class="fa-solid fa-print text-danger me-2"></i>Quản Lý Máy In (Bếp Nóng / Quầy Bar / Thu Ngân)</div>
                                <small class="text-muted">Xem & cấu hình máy in nào in món Bếp, máy in nào in đồ uống Quầy Bar, máy in nào in Hóa đơn POS & bấm In Thử.</small>
                            </button>
                            <a href="/pos" class="btn btn-outline-dark text-start p-3 rounded-3 text-decoration-none">
                                <div class="fw-bold"><i class="fa-solid fa-cash-register text-primary me-2"></i>Mở Giao Diện Thu Ngân POS ({{ count($tables) }} Bàn)</div>
                                <small class="text-muted">Sơ đồ {{ count($tables) }} bàn (Trong Nhà & Bãi Cát), gộp/chuyển bàn, thanh toán tiền mặt/VietQR/Thẻ & in bill.</small>
                            </a>
                            <a href="/qr-tables" class="btn btn-outline-dark text-start p-3 rounded-3 text-decoration-none">
                                <div class="fw-bold"><i class="fa-solid fa-qrcode text-warning-emphasis me-2"></i>In Thẻ QR {{ count($tables) }} Bàn Có Mã Bảo Mật</div>
                                <small class="text-muted">In thẻ QR từng bàn để dán tại Khu Trong Nhà & Khu Bãi Cát.</small>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

@endsection

@section('modals')
<div class="modal fade" id="customerContactModal" tabindex="-1" aria-hidden="true" style="z-index: 1095;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-warning" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold text-warning mb-0">
                    <i class="fa-solid fa-comments me-2"></i> Gửi Tin Nhắn Tự Động & Liên Hệ Khách (Zalo / WhatsApp)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 bg-light">
                <!-- Customer Quick Strip -->
                <div class="d-flex flex-wrap justify-content-between align-items-center bg-white p-3 rounded-3 border mb-3 shadow-sm">
                    <div>
                        <div class="fs-5 fw-bold text-dark" id="contactCustomerName">Khách Hàng</div>
                        <div class="fs-6 fw-bold text-primary font-monospace" id="contactCustomerPhone">+84 989 259 626</div>
                        <small class="text-muted" id="contactCustomerBookingCode">Phiếu: #BB-00000</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="#" id="contactLinkPhone" class="btn btn-sm btn-dark fw-bold">
                            <i class="fa-solid fa-phone me-1"></i> Gọi Điện
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="copyCustomerPhone()">
                            <i class="fa-regular fa-copy me-1"></i> Copy SĐT
                        </button>
                    </div>
                </div>

                <!-- PRE-COMPOSED AUTOMATED MESSAGES (1-CLICK SEND) -->
                <h6 class="fw-bold text-dark mb-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-warning me-1"></i> Chọn Mẫu Tin Nhắn Soạn Sẵn (Tự động điền Tên, Cọc, Giờ & Định vị):
                </h6>

                <!-- Template 1: Deposit Received Confirmation -->
                <div class="card border-0 shadow-sm mb-2 rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> 1. Xác Nhận Đã Nhận Tiền Cọc Giữ Bàn</span>
                            <small class="text-muted">Gửi sau khi xác nhận nhận cọc</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="cmsTplPreviewDeposit">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm text-white fw-bold px-3" style="background: #0068FF;" onclick="sendCmsContactTemplate('deposit', 'zalo')">
                                <i class="fa-solid fa-comment-dots me-1"></i> Gửi Qua Zalo
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendCmsContactTemplate('deposit', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Gửi Qua WhatsApp
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Template 2: Sunset Arrival Reminder -->
                <div class="card border-0 shadow-sm mb-2 rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-bell me-1"></i> 2. Nhắc Giờ Bàn Đón Hoàng Hôn</span>
                            <small class="text-muted">Gửi trước 30-60 phút đón khách</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="cmsTplPreviewReminder">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm text-white fw-bold px-3" style="background: #0068FF;" onclick="sendCmsContactTemplate('reminder', 'zalo')">
                                <i class="fa-solid fa-comment-dots me-1"></i> Gửi Qua Zalo
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendCmsContactTemplate('reminder', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Gửi Qua WhatsApp
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Template 3: Location & Google Maps Directions -->
                <div class="card border-0 shadow-sm mb-2 rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-primary"><i class="fa-solid fa-location-dot me-1"></i> 3. Chỉ Đường Google Maps (Dinh Bà Ông Lang)</span>
                            <small class="text-muted">Gửi vị trí khi khách hỏi đường</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="cmsTplPreviewLocation">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm text-white fw-bold px-3" style="background: #0068FF;" onclick="sendCmsContactTemplate('location', 'zalo')">
                                <i class="fa-solid fa-comment-dots me-1"></i> Gửi Qua Zalo
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendCmsContactTemplate('location', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Gửi Qua WhatsApp
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Template 4: English Sunset Booking Confirmation -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-dark"><i class="fa-solid fa-globe me-1"></i> 4. English Sunset Beach Reservation Confirmation</span>
                            <small class="text-muted">For Foreign / International Tourists</small>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary mb-2 fst-italic" id="cmsTplPreviewEnglish">
                            Đang tải mẫu tin nhắn...
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="sendCmsContactTemplate('english', 'whatsapp')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Send via WhatsApp
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

        

<div class="modal fade" id="thankYouModal" tabindex="-1" aria-hidden="true" style="z-index: 1096;">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold text-warning mb-0">
                    <i class="fa-solid fa-heart text-danger me-2"></i>Gửi Thư Cảm Ơn Quý Khách Đã Dùng Bữa Tại Bamboo
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="thankYouReservationId" value="">
                
                <!-- Customer Quick Info Card -->
                <div class="p-3 rounded-3 mb-3 border" style="background: #F8FAF9; border-color: #D1E7DD !important;">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <div class="small text-muted">Khách hàng:</div>
                            <div class="fw-bold fs-6 text-dark" id="thankYouCustomerName">—</div>
                            <div class="small text-muted"><i class="fa-solid fa-phone me-1 text-primary"></i><span id="thankYouCustomerPhone">—</span></div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div class="small text-muted">Mã phiếu & Thời gian:</div>
                            <div class="fw-bold text-danger" id="thankYouResCode">—</div>
                            <div class="small text-dark" id="thankYouDateTime">—</div>
                        </div>
                    </div>
                </div>

                <!-- Recipient Email -->
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">
                        <i class="fa-solid fa-envelope me-1 text-danger"></i>Email Nhận Thư Cảm Ơn: <span class="text-danger">*</span>
                    </label>
                    <input type="email" id="thankYouCustomerEmail" class="form-control form-control-lg fw-semibold" placeholder="nhap.email.khach@example.com">
                    <div class="form-text text-muted">Hệ thống sẽ gửi thư cảm ơn kèm liên kết mời đánh giá 5 sao trên Google Maps đến địa chỉ này.</div>
                </div>

                <!-- Language Selector -->
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">
                        <i class="fa-solid fa-globe me-1 text-success"></i>Ngôn Ngữ Thư Cảm Ơn (Tự động nhận diện theo khách): <span class="text-danger">*</span>
                    </label>
                    <select id="thankYouLocaleSelect" class="form-select form-select-lg fw-bold" onchange="renderThankYouPreview()">
                        <option value="vi">🇻🇳 Tiếng Việt (Vietnamese)</option>
                        <option value="en">🇬🇧 English (International)</option>
                        <option value="ru">🇷🇺 Русский (Russian)</option>
                        <option value="de">🇩🇪 Deutsch (German)</option>
                        <option value="ja">🇯🇵 日本語 (Japanese)</option>
                        <option value="ko">🇰🇷 한국어 (Korean)</option>
                        <option value="fr">🇫🇷 Français (French)</option>
                    </select>
                </div>

                <!-- Live Preview Box -->
                <div class="p-3 rounded-3 border" style="background: #FFFBEB; border-color: #FDE68A !important;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-warning text-dark fw-bold"><i class="fa-solid fa-eye me-1"></i>Xem Trước Tiêu Đề & Nội Dung Thư</span>
                        <small class="text-muted fw-bold" id="thankYouLangBadge">🇻🇳 Tiếng Việt</small>
                    </div>
                    <div class="fw-bold text-dark mb-1" id="thankYouSubjectPreview">
                        🎋 Lời Cảm Ơn Chân Thành từ Bamboo Restaurant Phú Quốc - Rất Hân Hạnh Được Phục Vụ Quý Khách!
                    </div>
                    <div class="small text-muted border-top pt-2 mt-2" id="thankYouBodyPreview">
                        Kính gửi Quý khách, toàn thể ban quản lý và đội ngũ nhân viên Bamboo Restaurant xin gửi lời cảm ơn chân thành và sâu sắc nhất tới Quý khách...
                    </div>
                    <div class="mt-2 pt-2 border-top d-flex align-items-center gap-2 small text-success fw-bold">
                        <i class="fa-solid fa-star text-warning"></i> Nút đánh giá Google Maps: 
                        <a href="https://maps.app.goo.gl/RZxp8UF62TWE6ovq9" target="_blank" class="text-decoration-none text-primary">maps.app.goo.gl/RZxp8UF62TWE6ovq9</a>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-success fw-bold px-4" id="btnSubmitThankYou" onclick="submitSendThankYouEmail()">
                    <i class="fa-solid fa-paper-plane me-1"></i> Gửi Lời Cảm Ơn Ngay
                </button>
            </div>
        </div>
    </div>
</div>


<!-- MODAL: EDIT TABLE QR INFORMATION -->

@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
