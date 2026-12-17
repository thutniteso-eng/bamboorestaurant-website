@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-danger">
                            <i class="fa-solid fa-language me-2"></i>Quản Trị Nội Dung Website Đa Ngôn Ngữ (CMS)
                        </h4>
                        <small class="text-muted">Chỉnh sửa toàn diện nội dung hiển thị trên website trang chủ cho 7 ngôn ngữ: Tiếng Việt, Tiếng Anh, Tiếng Nga, Tiếng Đức, Tiếng Nhật, Tiếng Hàn, Tiếng Pháp.</small>
                    </div>
                    <button type="button" class="btn btn-danger btn-lg fw-bold shadow-sm" onclick="saveCmsSettings()">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Lưu Toàn Bộ Nội Dung Website (7 Ngôn Ngữ)
                    </button>
                </div>

                @php
                    $cmsLangs = [
                        'vi' => ['name' => 'Tiếng Việt', 'flag' => '🇻🇳', 'code' => 'vi', 'sub' => 'Nội dung tiếng Việt mặc định'],
                        'en' => ['name' => 'English', 'flag' => '🇬🇧', 'code' => 'en', 'sub' => 'Tiếng Anh chuẩn quốc tế'],
                        'ru' => ['name' => 'Русский (Nga)', 'flag' => '🇷🇺', 'code' => 'ru', 'sub' => 'Tiếng Nga cho du khách'],
                        'de' => ['name' => 'Deutsch (Đức)', 'flag' => '🇩🇪', 'code' => 'de', 'sub' => 'Tiếng Đức cho du khách'],
                        'ja' => ['name' => '日本語 (Nhật)', 'flag' => '🇯🇵', 'code' => 'ja', 'sub' => 'Tiếng Nhật cho du khách'],
                        'ko' => ['name' => '한국어 (Hàn)', 'flag' => '🇰🇷', 'code' => 'ko', 'sub' => 'Tiếng Hàn cho du khách'],
                        'fr' => ['name' => 'Français (Pháp)', 'flag' => '🇫🇷', 'code' => 'fr', 'sub' => 'Tiếng Pháp cho du khách'],
                    ];
                @endphp

                <!-- Language Tabs Navigation -->
                <ul class="nav nav-pills cms-lang-pills gap-2 mb-4 bg-light p-2 rounded-3 border" id="cmsLangTabs" role="tablist">
                    @foreach($cmsLangs as $code => $meta)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $code === 'vi' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#cms-lang-{{ $code }}" type="button" role="tab">
                                <span class="me-1">{{ $meta['flag'] }}</span> {{ $meta['name'] }}
                            </button>
                        </li>
                    @endforeach
                    <li class="nav-item ms-auto" role="presentation">
                        <button class="nav-link bg-dark text-white border-warning" data-bs-toggle="pill" data-bs-target="#cms-lang-common" type="button" role="tab">
                            <i class="fa-solid fa-gear me-1 text-warning"></i> Cài Đặt Chung & Kỹ Thuật
                        </button>
                    </li>
                </ul>

                <form id="cmsSettingsForm">
                    <div class="tab-content" id="cmsLangTabsContent">
                        @foreach($cmsLangs as $code => $meta)
                            <div class="tab-pane fade {{ $code === 'vi' ? 'show active' : '' }}" id="cms-lang-{{ $code }}" role="tabpanel">
                                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3 py-2 px-3 rounded-3">
                                    <span class="fw-bold text-dark">
                                        <span class="fs-5 me-1">{{ $meta['flag'] }}</span> {{ $meta['name'] }} ({{ strtoupper($code) }}) — <small class="text-muted fw-normal">{{ $meta['sub'] }}</small>
                                    </span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="fa-solid fa-check me-1"></i>Đồng bộ trực tiếp Website ({{ strtoupper($code) }})
                                    </span>
                                </div>

                                <!-- 1. Hero Section -->
                                <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                    <h6 class="fw-bold text-danger mb-3">
                                        <i class="fa-solid fa-flag me-1"></i> 1. Banner Chính Trang Chủ (Hero Section - {{ $meta['name'] }})
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">Nhãn phụ trên cùng (Hero Badge - {{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="hero_badge_{{ $code }}" value="{{ $cms['hero_badge_' . $code] ?? '' }}" placeholder="Ví dụ: DINH BÀ, BÃI BIỂN ÔNG LANG • PHÚ QUỐC">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Tiêu đề lớn Trang Chủ (Hero Title - {{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="hero_title_{{ $code }}">{{ $cms['hero_title_' . $code] ?? '' }}</textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Mô tả ngắn dưới tiêu đề (Hero Subtitle - {{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="hero_subtitle_{{ $code }}">{{ $cms['hero_subtitle_' . $code] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. Story & Dining Zones -->
                                <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                    <h6 class="fw-bold text-danger mb-3">
                                        <i class="fa-solid fa-utensils me-1"></i> 2. Câu Chuyện Nhà Hàng & 2 Không Gian Trải Nghiệm (Story & Zones - {{ $meta['name'] }})
                                    </h6>
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold mb-1">Tiêu đề câu chuyện ẩm thực (Story Title - {{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="story_title_{{ $code }}" value="{{ $cms['story_title_' . $code] ?? '' }}">
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label small fw-bold mb-1">Nội dung giới thiệu nhà hàng & hải sản nướng củi (Story Content - {{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="story_content_{{ $code }}">{{ $cms['story_content_' . $code] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="p-3 bg-white rounded-3 border">
                                                <div class="fw-bold text-success mb-2"><i class="fa-solid fa-house me-1"></i>Khu Vực Trong Nhà (10 Bàn)</div>
                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold mb-1">Tiêu đề Khu Trong Nhà ({{ strtoupper($code) }})</label>
                                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="zone_indoor_title_{{ $code }}" value="{{ $cms['zone_indoor_title_' . $code] ?? ($cms['indoor_title_' . $code] ?? '') }}">
                                                </div>
                                                <div>
                                                    <label class="form-label small fw-bold mb-1">Mô tả Khu Trong Nhà ({{ strtoupper($code) }})</label>
                                                    <textarea class="form-control form-control-sm cms-setting-input" rows="3" data-key="zone_indoor_desc_{{ $code }}">{{ $cms['zone_indoor_desc_' . $code] ?? ($cms['indoor_desc_' . $code] ?? '') }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 bg-white rounded-3 border">
                                                <div class="fw-bold text-warning-emphasis mb-2"><i class="fa-solid fa-umbrella-beach me-1"></i>Khu Vực Bãi Cát Biển (20 Bàn)</div>
                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold mb-1">Tiêu đề Khu Bãi Cát ({{ strtoupper($code) }})</label>
                                                    <input type="text" class="form-control form-control-sm cms-setting-input" data-key="zone_beach_title_{{ $code }}" value="{{ $cms['zone_beach_title_' . $code] ?? ($cms['beach_title_' . $code] ?? '') }}">
                                                </div>
                                                <div>
                                                    <label class="form-label small fw-bold mb-1">Mô tả Khu Bãi Cát ({{ strtoupper($code) }})</label>
                                                    <textarea class="form-control form-control-sm cms-setting-input" rows="3" data-key="zone_beach_desc_{{ $code }}">{{ $cms['zone_beach_desc_' . $code] ?? ($cms['beach_desc_' . $code] ?? '') }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. Location, Directions & Hours -->
                                <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                    <h6 class="fw-bold text-danger mb-3">
                                        <i class="fa-solid fa-location-dot me-1"></i> 3. Địa Chỉ, Chỉ Đường & Giờ Mở Cửa ({{ $meta['name'] }})
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Địa chỉ hiển thị trên Website (Address - {{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="restaurant_address_{{ $code }}" value="{{ $cms['restaurant_address_' . $code] ?? ($cms['address_' . $code] ?? '') }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Giờ mở cửa hiển thị (Opening Hours - {{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="open_hours_{{ $code }}" value="{{ $cms['open_hours_' . $code] ?? '' }}" placeholder="Ví dụ: 10:00 – 23:00 (Mở cửa hàng ngày)">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">Hướng dẫn đường đi chi tiết (Landmark Directions - {{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="landmark_directions_{{ $code }}">{{ $cms['landmark_directions_' . $code] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- 4. Reservation Policy -->
                                <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                    <h6 class="fw-bold text-danger mb-3">
                                        <i class="fa-solid fa-calendar-check me-1"></i> 4. Chính Sách Đặt Bàn Giữ Chỗ (Reservation Policy - {{ $meta['name'] }})
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">Ghi chú chính sách đặt bàn (Reservation Note - {{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="reservation_note_{{ $code }}">{{ $cms['reservation_note_' . $code] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- 5. Sunset Happy Hour & Beach Deposit Modal Content -->
                                <div class="mb-2 p-3 rounded-4 border bg-light-subtle" style="border-left: 4px solid #F59E0B !important;">
                                    <h6 class="fw-bold text-dark mb-3">
                                        <i class="fa-solid fa-umbrella-beach text-warning me-2"></i> 5. Nội Dung Popup Đặt Bàn Giờ Vàng & Đặt Cọc Hoàng Hôn (Sunset Beach Modal - {{ $meta['name'] }})
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Huy hiệu đầu Popup (Badge - {{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="sunset_modal_badge_{{ $code }}" value="{{ $cms['sunset_modal_badge_' . $code] ?? '' }}" placeholder="VD: 🌅 PHÚ QUỐC SUNSET BEACH VIP...">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Tiêu đề Popup Đặt Bàn Giờ Vàng (Title - {{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="sunset_modal_title_{{ $code }}" value="{{ $cms['sunset_modal_title_' . $code] ?? '' }}" placeholder="VD: Đặt Bàn Bãi Cát Ven Biển — Ngắm Hoàng Hôn...">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">Tiêu đề mục "Vì sao cần đặt cọc giữ chỗ?" ({{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="sunset_reason_title_{{ $code }}" value="{{ $cms['sunset_reason_title_' . $code] ?? '' }}" placeholder="VD: Vì sao khung giờ Hoàng Hôn Bãi Biển cần đặt cọc giữ chỗ?">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">Lý do 1: Vị trí bãi biển đắc địa giới hạn 20 bàn ({{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="sunset_reason_1_{{ $code }}">{{ $cms['sunset_reason_1_' . $code] ?? '' }}</textarea>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">Lý do 2: Cam kết chắc chắn 100% có bàn đẹp đón khách ({{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="sunset_reason_2_{{ $code }}">{{ $cms['sunset_reason_2_' . $code] ?? '' }}</textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Cam kết hoàn trừ 100% vào hóa đơn dùng bữa ({{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="sunset_reason_deduct_{{ $code }}">{{ $cms['sunset_reason_deduct_' . $code] ?? '' }}</textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold mb-1">Ghi chú miễn cọc cho khu trong nhà hoặc giờ khác ({{ strtoupper($code) }})</label>
                                            <textarea class="form-control form-control-sm cms-setting-input" rows="2" data-key="sunset_reason_free_note_{{ $code }}">{{ $cms['sunset_reason_free_note_' . $code] ?? '' }}</textarea>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">Chữ trên nút Gửi Đặt Bàn & Nhận Mã Cọc (Button Text - {{ strtoupper($code) }})</label>
                                            <input type="text" class="form-control form-control-sm cms-setting-input" data-key="sunset_btn_submit_{{ $code }}" value="{{ $cms['sunset_btn_submit_' . $code] ?? '' }}" placeholder="VD: XÁC NHẬN ĐẶT BÀN HOÀNG HÔN & NHẬN MÃ CHUYỂN CỌC">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <!-- COMMON & SYSTEM SETTINGS TAB -->
                        <div class="tab-pane fade" id="cms-lang-common" role="tabpanel">
                            <div class="alert alert-warning border d-flex justify-content-between align-items-center mb-3 py-2 px-3 rounded-3">
                                <span class="fw-bold text-dark">
                                    <i class="fa-solid fa-sliders me-1 text-danger"></i> Cấu Hình Chung & Hệ Thống Kỹ Thuật (Áp dụng cho mọi ngôn ngữ)
                                </span>
                                <small class="text-muted">Các thông số dùng chung như Số điện thoại, Bản đồ, Wi-Fi, Tài khoản ngân hàng...</small>
                            </div>

                            <!-- 1. Contact & Social -->
                            <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-phone me-1"></i> 1. Thông Tin Liên Hệ & Mạng Xã Hội</h6>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Số điện thoại Hotline</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="restaurant_phone" value="{{ $cms['restaurant_phone'] ?? '+84 989 259 626' }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Số WhatsApp quốc tế</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="restaurant_whatsapp" value="{{ $cms['restaurant_whatsapp'] ?? '+84 989 259 626' }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Link Zalo tư vấn</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="zalo_link" value="{{ $cms['zalo_link'] ?? 'https://zalo.me/0989259626' }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Email liên hệ nhà hàng</label>
                                        <input type="email" class="form-control form-control-sm cms-setting-input" data-key="restaurant_email" value="{{ $cms['restaurant_email'] ?? 'bamboorestaurant.vn@gmail.com' }}">
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Google Maps -->
                            <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-map-location-dot me-1"></i> 2. Bản Đồ Google Maps (Dinh Bà, Ông Lang)</h6>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label small fw-bold mb-1">Link nhúng bản đồ Google Maps (Iframe src)</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="google_maps_embed_url" value="{{ $cms['google_maps_embed_url'] ?? '' }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold mb-1">Link nút Mở Google Maps Chỉ Đường</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="google_maps_directions_url" value="{{ $cms['google_maps_directions_url'] ?? '' }}">
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Wi-Fi & Notification -->
                            <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-wifi me-1"></i> 3. Wi-Fi Quán & Thông Báo Lễ Tân</h6>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Tên mạng Wi-Fi (SSID)</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="wifi_ssid" value="{{ $cms['wifi_ssid'] ?? 'Bamboo Restaurant Guest' }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Mật khẩu Wi-Fi tại quán</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="wifi_password" value="{{ $cms['wifi_password'] ?? '' }}" placeholder="Chưa cấu hình mật khẩu Wi-Fi">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Email quản lý nhận thông báo đặt bàn mới</label>
                                        <input type="email" class="form-control form-control-sm cms-setting-input" data-key="reservation_notify_email" value="{{ $cms['reservation_notify_email'] ?? 'bamboorestaurant.vn@gmail.com' }}">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. VietQR Payment -->
                            <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold text-danger mb-0"><i class="fa-solid fa-qrcode me-2"></i> 4. Tài Khoản Ngân Hàng Nhận Chuyển Khoản (VietQR)</h6>
                                    <span id="cmsVietQrStatusBadge" class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="fa-solid fa-circle-check me-1"></i>Mã QR hợp lệ
                                    </span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Mã ngân hàng VietQR <span class="text-danger">*</span></label>
                                        <input type="text" list="vietnamBanksDatalist" class="form-control form-control-sm cms-setting-input" id="cmsBankShortName" data-key="bank_short_name" value="{{ $cms['bank_short_name'] ?? 'ICB' }}" oninput="updateVietQrPreview()" placeholder="VD: ICB, VietinBank, VCB...">
                                        <datalist id="vietnamBanksDatalist">
                                            <option value="ICB">VietinBank (Ngân hàng Công Thương Việt Nam)</option>
                                            <option value="VCB">Vietcombank (Ngân hàng Ngoại Thương)</option>
                                            <option value="BIDV">BIDV (Đầu Tư và Phát Triển)</option>
                                            <option value="VBA">Agribank (Nông Nghiệp và PTNT)</option>
                                            <option value="MB">MBBank (Ngân hàng Quân Đội)</option>
                                            <option value="TCB">Techcombank (Kỹ Thương)</option>
                                            <option value="ACB">ACB (Á Châu)</option>
                                            <option value="VPB">VPBank (Việt Nam Thịnh Vượng)</option>
                                            <option value="TPB">TPBank (Tiên Phong)</option>
                                            <option value="STB">Sacombank (Sài Gòn Thương Tín)</option>
                                            <option value="HDB">HDBank (Phát Triển TP.HCM)</option>
                                            <option value="VIB">VIB (Quốc Tế)</option>
                                            <option value="SHB">SHB (Sài Gòn - Hà Nội)</option>
                                            <option value="EIB">Eximbank (Xuất Nhập Khẩu)</option>
                                            <option value="MSB">MSB (Hàng Hải)</option>
                                            <option value="SEAB">SeABank (Đông Nam Á)</option>
                                            <option value="OCB">OCB (Phương Đông)</option>
                                            <option value="LPB">LPBank (Lộc Phát / Bưu Điện Liên Việt)</option>
                                        </datalist>
                                        <div class="form-text text-muted" style="font-size: 11px;">Tự động chuẩn hóa (VD: Viettinbank -> ICB, MBBank -> MB).</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Số tài khoản nhận tiền <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" id="cmsBankAccount" data-key="bank_account" value="{{ $cms['bank_account'] ?? '106877259008' }}" oninput="updateVietQrPreview()" placeholder="Nhập số tài khoản ngân hàng">
                                        <div class="form-text text-muted" style="font-size: 11px;">Tự động loại bỏ dấu cách và ký tự lạ.</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Tên chủ tài khoản (In hoa không dấu) <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" id="cmsBankHolder" data-key="bank_holder" value="{{ $cms['bank_holder'] ?? 'TA NGOC THU' }}" oninput="updateVietQrPreview()" placeholder="VD: TA NGOC THU">
                                        <div class="form-text text-muted" style="font-size: 11px;">Hiển thị trên mã VietQR của POS và Bill in nhiệt.</div>
                                    </div>
                                </div>

                                <!-- Live VietQR Preview Box -->
                                <div class="mt-3 p-3 bg-white rounded-3 border d-flex flex-wrap align-items-center gap-3">
                                    <img id="cmsVietQrPreviewImg" src="" alt="Mã VietQR Xem Trước" class="rounded border p-1 bg-white" style="width: 130px; height: 130px; object-fit: contain;">
                                    <div class="flex-grow-1">
                                        <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-eye text-primary me-1"></i>Xem trước trực tiếp mã VietQR</div>
                                        <div id="cmsVietQrInfoText" class="small text-muted mb-2">Đang tải mã QR...</div>
                                        <small class="d-block text-secondary mb-2" style="font-size: 12px; line-height: 1.4;">
                                            Mã này sẽ hiển thị trực tiếp khi khách thanh toán tại bàn trên máy POS Thu ngân, App POS di động của nhân viên và in trên Phiếu tạm tính / Hóa đơn thanh toán.
                                        </small>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="updateVietQrPreview()">
                                            <i class="fa-solid fa-arrows-rotate me-1"></i>Cập nhật ảnh xem trước
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. AUTOMATED Z-REPORT BOT (TELEGRAM & ZALO) -->
                            <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold text-dark mb-0">
                                        <i class="fa-brands fa-telegram text-primary me-2"></i> 5. Bot Báo Cáo Doanh Thu Cuối Ngày (Z-Report Bot)
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-primary fw-bold" onclick="sendZReportNow()">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Gửi Thử Báo Cáo Z-Report Qua Telegram
                                    </button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label small fw-bold mb-1">Telegram Bot Token</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="telegram_bot_token" value="{{ $cms['telegram_bot_token'] ?? '' }}" placeholder="VD: 7123456789:AAH... (Từ @BotFather)">
                                        <small class="text-muted" style="font-size: 11px;">Token của Telegram Bot quản trị nhà hàng.</small>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Telegram Chat ID Người Nhận</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="telegram_chat_id" value="{{ $cms['telegram_chat_id'] ?? '' }}" placeholder="VD: -100123456789 hoặc ID cá nhân">
                                        <small class="text-muted" style="font-size: 11px;">Chat ID nhóm quản lý hoặc tài khoản chủ nhà hàng.</small>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Giờ Chốt Ca Tự Động</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="zreport_auto_time" value="{{ $cms['zreport_auto_time'] ?? '23:30' }}" placeholder="23:30">
                                        <small class="text-muted" style="font-size: 11px;">Tự động gửi báo cáo mỗi tối lúc 23:30.</small>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. SUNSET HAPPY HOUR AUTOMATION -->
                            <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                <h6 class="fw-bold text-dark mb-3">
                                    <i class="fa-solid fa-sun text-warning me-2"></i> 6. Khuyến Mãi Giờ Vàng Hoàng Hôn (Sunset Happy Hour)
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Kích Hoạt Giờ Vàng</label>
                                        <select class="form-select form-select-sm cms-setting-input" data-key="happy_hour_enabled">
                                            <option value="1" {{ ($cms['happy_hour_enabled'] ?? '1') === '1' ? 'selected' : '' }}>Bật (Tự động theo giờ)</option>
                                            <option value="0" {{ ($cms['happy_hour_enabled'] ?? '1') === '0' ? 'selected' : '' }}>Tắt</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Giờ Bắt Đầu (Khung Hoàng Hôn)</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_start" value="{{ $cms['happy_hour_start'] ?? '16:30' }}" placeholder="16:30">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Giờ Kết Thúc</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_end" value="{{ $cms['happy_hour_end'] ?? '18:00' }}" placeholder="18:00">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Mức Giảm Giá (%)</label>
                                        <input type="number" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_discount_rate" value="{{ $cms['happy_hour_discount_rate'] ?? 15 }}" min="1" max="50">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold mb-1">Tiêu Đề Banner Giờ Vàng (Hiển thị trên Menu QR của khách)</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="happy_hour_title" value="{{ $cms['happy_hour_title'] ?? 'Giờ Vàng Hoàng Hôn Biển Ông Lang (Giảm 15% Đồ Uống)' }}">
                                    </div>
                                </div>
                            </div>

                            <!-- 7. E-INVOICE VAT SETTINGS & TASTYIGNITER CORE LOCALIZATION -->
                            <div class="mb-4 p-3 rounded-4 border bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold text-dark mb-0">
                                        <i class="fa-solid fa-file-invoice text-success me-2"></i> 7. Cấu Hình Hóa Đơn Điện Tử VAT & Việt Hóa Core
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-outline-success fw-bold" onclick="deployVietnameseCore()">
                                        <i class="fa-solid fa-flag me-1"></i> 🇻🇳 Kích Hoạt Việt Hóa TastyIgniter Core
                                    </button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold mb-1">Tên Đơn Vị Xuất Hóa Đơn (Công Ty)</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="einvoice_company_name" value="{{ $cms['einvoice_company_name'] ?? 'CÔNG TY TNHH NHÀ HÀNG BAMBOO PHÚ QUỐC' }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Mã Số Thuế (MST)</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="einvoice_tax_number" value="{{ $cms['einvoice_tax_number'] ?? '1702283945' }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">Thuế Suất VAT Mặc Định (%)</label>
                                        <input type="number" class="form-control form-control-sm cms-setting-input" data-key="einvoice_vat_rate" value="{{ $cms['einvoice_vat_rate'] ?? 8 }}" min="0" max="20">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold mb-1">Địa Chỉ Đăng Ký Thuế Của Doanh Nghiệp</label>
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="einvoice_address" value="{{ $cms['einvoice_address'] ?? 'Dinh Bà, Bãi biển Ông Lang, Xã Cửa Dương, TP. Phú Quốc, Kiên Giang' }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="text-end mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-success btn-lg fw-bold shadow-sm" onclick="saveCmsSettings()">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Lưu Toàn Bộ Nội Dung Website (7 Ngôn Ngữ)
                    </button>
                </div>

                @if(!empty($lockedPinUsers) && count($lockedPinUsers) > 0)
                    <div class="mt-4 p-3 rounded-4 border border-warning bg-warning-subtle" id="pinLockoutAdminBox">
                        <h6 class="fw-bold text-dark mb-2">
                            <i class="fa-solid fa-lock text-danger me-1"></i> Tài khoản đang bị khóa PIN tạm thời ({{ count($lockedPinUsers) }})
                        </h6>
                        <div class="d-flex flex-column gap-2">
                            @foreach($lockedPinUsers as $lu)
                                <div class="d-flex justify-content-between align-items-center bg-white rounded-3 px-3 py-2 border">
                                    <div>
                                        <span class="fw-bold text-dark">#{{ $lu['user_id'] }} · {{ $lu['name'] }}</span>
                                        <span class="badge bg-secondary ms-1">{{ $lu['pos_role'] ?: 'staff' }}</span>
                                        <small class="text-muted ms-2">Mở lại tự động lúc {{ $lu['pin_locked_until'] }}</small>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-danger fw-bold" onclick="unlockStaffPinFromAdmin({{ (int) $lu['user_id'] }}, this)">
                                        <i class="fa-solid fa-unlock me-1"></i> Mở khóa PIN
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- TAB: SUNSET HAPPY HOUR & SUNSET BEACH DEPOSIT DEDICATED STATION -->

@endsection

@section('modals')

@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
