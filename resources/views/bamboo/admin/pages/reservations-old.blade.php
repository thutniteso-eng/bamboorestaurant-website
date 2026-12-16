@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-0"><i class="fa-solid fa-calendar-check text-success me-2"></i>Quản Lý Đặt Bàn Giữ Chỗ & Cấu Hình Gửi Email Tự Động</h4>
                        <small class="text-muted">Mỗi khi khách đặt bàn trên trang chủ, hệ thống sẽ tự động gửi thông báo về email quản trị.</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 bg-light p-2 rounded-3 border">
                        <span class="small fw-bold text-dark"><i class="fa-solid fa-envelope text-success me-1"></i>Email nhận thông báo:</span>
                        <input type="email" id="quickNotifyEmailInput" class="form-control form-control-sm fw-bold" style="width: 250px;" value="{{ $cms['reservation_notify_email'] ?? 'bamboorestaurant.vn@gmail.com' }}">
                        <button type="button" class="btn btn-sm btn-success fw-semibold" onclick="saveNotifyEmailQuick()">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Email
                        </button>
                        <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="sendTestReservationEmail()">
                            <i class="fa-solid fa-paper-plane me-1"></i> Gửi Email Test Ngay
                        </button>
                    </div>
                </div>

                <!-- SMTP Email Server Configuration Panel -->
                <div class="p-3 rounded-4 border mb-4" style="background: #F2F9F4; border-color: rgba(45, 106, 62, 0.35) !important;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="fw-bold text-success">
                            <i class="fa-solid fa-server me-1"></i> Cấu Hình Máy Chủ Gửi Thư (SMTP) — Đảm Bảo 100% Vào Hộp Thư Đến Gmail
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-xs btn-outline-success btn-sm" onclick="fillPresetSmtp('hosting')">
                                Dùng Email Tên Miền (`booking@bamboorestaurant.vn`)
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-primary btn-sm" onclick="fillPresetSmtp('gmail')">
                                Dùng Gmail SMTP (`smtp.gmail.com`)
                            </button>
                        </div>
                    </div>
                    <div class="row g-2 align-items-end small">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Máy chủ SMTP (`smtp_host`)</label>
                            <input type="text" id="smtpHostInput" class="form-control form-control-sm" value="{{ $cms['smtp_host'] ?? 'smtp.gmail.com' }}" placeholder="smtp.gmail.com">
                        </div>
                        <div class="col-md-1">
                            <label class="form-label fw-semibold mb-1">Port</label>
                            <input type="number" id="smtpPortInput" class="form-control form-control-sm" value="{{ $cms['smtp_port'] ?? '587' }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Tài khoản gửi (`smtp_username`)</label>
                            <input type="text" id="smtpUserInput" class="form-control form-control-sm" value="{{ $cms['smtp_username'] ?? 'bamboorestaurant.vn@gmail.com' }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold mb-1">Mật khẩu / App Password</label>
                            <input type="password" id="smtpPassInput" class="form-control form-control-sm" value="" placeholder="{{ !empty($cms['smtp_password']) ? 'Đã lưu (để trống nếu giữ nguyên)' : '' }}">
                        </div>
                        <div class="col-md-1">
                            <label class="form-label fw-semibold mb-1">Mã hóa</label>
                            <select id="smtpEncInput" class="form-select form-select-sm">
                                <option value="tls" {{ ($cms['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                                <option value="ssl" {{ ($cms['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' }}>SSL</option>
                                <option value="none" {{ ($cms['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' }}>Không</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-sm btn-success w-100 fw-bold" onclick="saveSmtpSettings()">
                                <i class="fa-solid fa-check me-1"></i> Lưu Cấu Hình SMTP
                            </button>
                        </div>
                    </div>
                    <div class="text-muted mt-2" style="font-size: 0.78rem;">
                        💡 <strong>Mẹo:</strong> Mặc định hệ thống đã kích hoạt sẵn hộp thư tên miền <code>booking@bamboorestaurant.vn</code> (có chứng thực DKIM & SPF trên cPanel). Nếu quý khách muốn gửi trực tiếp qua Gmail cá nhân để vào thẳng Hộp thư chính 100%, chỉ cần bấm nút <em>"Dùng Gmail SMTP"</em> và điền 16 ký tự <strong>Mật khẩu ứng dụng (Google App Password)</strong>.
                    </div>
                </div>

                @php
                    $todayVn = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
                    $upcomingReservations = $reservations
                        ->filter(fn($r) => (string) ($r->reservation_date ?? '') >= $todayVn)
                        ->sortBy(fn($r) => (string) ($r->reservation_date ?? '') . ' ' . (string) ($r->reservation_time ?? ''))
                        ->values();
                    $pastReservations = $reservations
                        ->filter(fn($r) => (string) ($r->reservation_date ?? '') < $todayVn)
                        ->sortByDesc(fn($r) => (string) ($r->reservation_date ?? '') . ' ' . (string) ($r->reservation_time ?? ''))
                        ->values();
                @endphp

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <ul class="nav nav-pills gap-2" id="reservationSplitTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold border border-success" id="btn-tab-upcoming-res" data-bs-toggle="pill" data-bs-target="#pane-upcoming-res" type="button" role="tab">
                                <i class="fa-solid fa-calendar-day me-1"></i> Khách Đặt Sắp Tới & Hôm Nay
                                <span class="badge bg-warning text-dark ms-1">{{ $upcomingReservations->count() }}</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold border border-secondary text-dark bg-light" id="btn-tab-past-res" data-bs-toggle="pill" data-bs-target="#pane-past-res" type="button" role="tab">
                                <i class="fa-solid fa-clock-rotate-left me-1"></i> Lịch Sử Đặt Bàn Quá Khứ
                                <span class="badge bg-secondary ms-1">{{ $pastReservations->count() }}</span>
                            </button>
                        </li>
                    </ul>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="input-group input-group-sm" style="width: auto; min-width: 220px;">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="resCodeSearchInput" class="form-control" placeholder="Tìm mã (vd: BB-123)..." oninput="filterReservationsByCode(this.value)">
                            <button type="button" id="resCodeClearBtn" class="btn btn-outline-secondary d-none" onclick="clearReservationCodeFilter()" title="Hiển thị tất cả">
                                <i class="fa-solid fa-xmark"></i> Tất cả
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" onclick="deleteTestReservations()">
                            <i class="fa-solid fa-trash-arrow-up me-1"></i> Xóa Phiếu Đặt Bàn Thử Nghiệm (Test)
                        </button>
                    </div>
                </div>
                <div id="resCodeFilterBanner" class="alert alert-info border-info py-2 px-3 small mb-3 d-none d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span id="resCodeFilterText" class="fw-semibold"></span>
                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold py-0 px-2" onclick="clearReservationCodeFilter()">Hiển thị tất cả phiếu</button>
                </div>

                <div class="tab-content" id="reservationSplitTabContent">
                    <div class="tab-pane fade show active" id="pane-upcoming-res" role="tabpanel">
                        <div class="alert alert-success bg-success bg-opacity-10 border-success border-opacity-25 py-2 px-3 small mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span>
                                <i class="fa-solid fa-circle-info text-success me-1"></i>
                                Hiển thị các phiếu đặt bàn từ <strong>hôm nay ({{ date('d/m/Y', strtotime($todayVn)) }})</strong> trở về sau, sắp xếp theo giờ hẹn gần nhất để chủ nhà hàng dễ dàng xếp bàn.
                            </span>
                            <span class="fw-bold text-success">{{ $upcomingReservations->count() }} phiếu sắp tới</span>
                        </div>
                        @include('bamboo.admin.partials.reservation-table', [
                            'rows' => $upcomingReservations,
                            'todayVn' => $todayVn,
                            'tables' => $tables,
                            'emptyText' => 'Hiện chưa có khách nào đặt bàn cho hôm nay và các ngày sắp tới.',
                        ])
                    </div>

                    <div class="tab-pane fade" id="pane-past-res" role="tabpanel">
                        <div class="alert alert-secondary bg-light border py-2 px-3 small mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span>
                                <i class="fa-solid fa-box-archive text-secondary me-1"></i>
                                Lưu trữ các phiếu đặt bàn của <strong>những ngày đã qua</strong> (trước ngày {{ date('d/m/Y', strtotime($todayVn)) }}) để đối soát hoặc gửi thư cảm ơn khách hàng.
                            </span>
                            <span class="fw-bold text-secondary">{{ $pastReservations->count() }} phiếu quá khứ</span>
                        </div>
                        @include('bamboo.admin.partials.reservation-table', [
                            'rows' => $pastReservations,
                            'todayVn' => $todayVn,
                            'tables' => $tables,
                            'emptyText' => 'Chưa có lịch sử đặt bàn nào trong quá khứ.',
                        ])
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
    <style>
        tr.res-code-highlight {
            outline: 3px solid #0E7C86 !important;
            outline-offset: -2px;
            background-color: #E6F4F5 !important;
            box-shadow: 0 0 0 4px rgba(14, 124, 134, 0.16);
        }
        tr.res-code-highlight td {
            background-color: #E6F4F5 !important;
        }
    </style>
    <script>
        (function () {
            function normalizeCodeQuery(raw) {
                return String(raw || '').trim().replace(/^#+/, '').toUpperCase();
            }

            window.filterReservationsByCode = function (rawQuery, exactAndScroll) {
                const q = normalizeCodeQuery(rawQuery);
                const input = document.getElementById('resCodeSearchInput');
                const clearBtn = document.getElementById('resCodeClearBtn');
                const banner = document.getElementById('resCodeFilterBanner');
                const bannerText = document.getElementById('resCodeFilterText');

                if (input && input.value !== String(rawQuery || '').trim().replace(/^#+/, '')) {
                    input.value = q;
                }
                if (clearBtn) clearBtn.classList.toggle('d-none', q === '');

                const allRows = Array.from(document.querySelectorAll('tr[data-reservation-code]'));
                allRows.forEach(tr => tr.classList.remove('res-code-highlight'));

                if (!q) {
                    allRows.forEach(tr => tr.classList.remove('d-none'));
                    if (banner) {
                        banner.classList.add('d-none');
                        banner.classList.remove('d-flex');
                    }
                    return;
                }

                let firstMatch = null;
                let matchCount = 0;
                allRows.forEach(tr => {
                    const rowCode = normalizeCodeQuery(tr.getAttribute('data-reservation-code'));
                    const matched = exactAndScroll ? (rowCode === q || rowCode.includes(q)) : rowCode.includes(q);
                    tr.classList.toggle('d-none', !matched);
                    if (matched) {
                        matchCount++;
                        tr.classList.add('res-code-highlight');
                        if (!firstMatch) firstMatch = tr;
                    }
                });

                if (banner && bannerText) {
                    banner.classList.remove('d-none');
                    banner.classList.add('d-flex');
                    bannerText.textContent = matchCount > 0
                        ? `Đang lọc mã #${q} (${matchCount} phiếu phù hợp)`
                        : `Không tìm thấy phiếu nào có mã #${q}`;
                }

                if (firstMatch) {
                    const pastPane = document.getElementById('pane-past-res');
                    const inPast = pastPane && pastPane.contains(firstMatch);
                    const tabBtn = document.getElementById(inPast ? 'btn-tab-past-res' : 'btn-tab-upcoming-res');
                    if (tabBtn && typeof bootstrap !== 'undefined') {
                        bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                    }
                    if (exactAndScroll) {
                        setTimeout(() => {
                            firstMatch.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 180);
                    }
                }
            };

            window.clearReservationCodeFilter = function () {
                const input = document.getElementById('resCodeSearchInput');
                if (input) input.value = '';
                window.filterReservationsByCode('', false);
                try {
                    const url = new URL(window.location.href);
                    if (url.searchParams.has('code')) {
                        url.searchParams.delete('code');
                        window.history.replaceState({}, '', url.toString());
                    }
                } catch (_) {}
            };

            document.addEventListener('DOMContentLoaded', () => {
                try {
                    const params = new URLSearchParams(window.location.search);
                    const codeParam = params.get('code');
                    if (codeParam) {
                        window.filterReservationsByCode(codeParam, true);
                    }
                } catch (_) {}
            });
        })();
    </script>
@endsection
