@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <!-- Header Toolbar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-wifi text-teal me-2" style="color: #0D9488;"></i>Quản Lý Mã QR Wi-Fi Internet (Nhiều Điểm Phát / Modem)
                        </h4>
                        <div class="text-muted small">
                            Khách hàng chỉ cần quét mã QR bằng camera điện thoại là máy tự động kết nối Wi-Fi ngay lập tức (không cần hỏi hay gõ mật khẩu). Quản trị viên có thể Thêm / Sửa / Xóa modem và đổi mật khẩu khi cần.
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-teal text-white fw-bold" style="background: #0D9488;" onclick="openAddWifiModal()">
                            <i class="fa-solid fa-plus me-1"></i> + Thêm Modem / Mạng Wi-Fi Mới
                        </button>
                        <a href="/wifi-qr-print" target="_blank" class="btn btn-outline-dark fw-bold">
                            <i class="fa-solid fa-print me-1"></i> In Toàn Bộ Standee Wi-Fi Để Bàn
                        </a>
                        <button type="button" class="btn btn-outline-secondary" onclick="reloadCurrentCmsTab('wifi')">
                            <i class="fa-solid fa-rotate me-1"></i> Tải Lại
                        </button>
                    </div>
                </div>

                <!-- Explanation Banner on Smart Wi-Fi QR Protocol -->
                <div class="rounded-4 p-3 mb-4" style="background: linear-gradient(135deg, #CCFBF1 0%, #E6FFFA 100%); border: 1px solid #14B8A6;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle text-white p-2 d-flex align-items-center justify-content-center" style="background: #0D9488; width: 44px; height: 44px; flex-shrink: 0;">
                            <i class="fa-solid fa-network-wired fs-5"></i>
                        </div>
                        <div class="small text-dark">
                            <div class="fw-bold fs-6 mb-1" style="color: #0F766E;">📶 Chuẩn Mã QR Kết Nối Wi-Fi Tự Động (WIFI Protocol):</div>
                            <div class="row g-2 mt-1">
                                <div class="col-md-6">
                                    <div class="p-2 rounded bg-white border">
                                        <strong>1. Trải Nghiệm Khách Hàng Tuyệt Vời:</strong>
                                        <ul class="mb-0 ps-3 mt-1 text-muted">
                                            <li>Khách mở camera trên iPhone (iOS 11+) hoặc Android (Samsung, Xiaomi, Oppo...) quét mã -> Màn hình hiện thông báo: <em>"Kết nối với mạng Wi-Fi '{SSID}'?"</em>.</li>
                                            <li>Khách chỉ cần chạm <strong>"Kết nối"</strong> là vào mạng ngay, không cần hỏi nhân viên hay bấm mật khẩu phức tạp.</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-2 rounded bg-white border">
                                        <strong>2. Quản Lý Nhiều Modem & Đổi Mật Khẩu Linh Hoạt:</strong>
                                        <ul class="mb-0 ps-3 mt-1 text-muted">
                                            <li>Hỗ trợ phân chia nhiều điểm phát: <strong>Khách Trong Nhà</strong>, <strong>Khách Bãi Biển</strong>, <strong>Quầy Bar</strong>, <strong>Nội Bộ / POS</strong>...</li>
                                            <li>Khi nhà hàng đổi mật khẩu Wi-Fi, chỉ cần bấm <strong>"Sửa"</strong> cập nhật mật khẩu mới. Hệ thống sẽ tự động cập nhật mã QR tương ứng ngay lập tức!</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Wi-Fi Modems Grid -->
                <div class="row g-3">
                    @forelse($wifiNetworks ?? [] as $net)
                        @php
                            $sec = strtoupper($net->security_type ?: 'WPA');
                            if (!in_array($sec, ['WPA', 'WEP', 'NOPASS'], true)) {
                                $sec = 'WPA';
                            }
                            $cleanSsid = addcslashes($net->ssid, "\\;,:\"");
                            if ($sec === 'NOPASS' || empty($net->password)) {
                                $wifiQrString = "WIFI:T:nopass;S:{$cleanSsid};;";
                            } else {
                                $cleanPass = addcslashes($net->password, "\\;,:\"");
                                $wifiQrString = "WIFI:T:{$sec};S:{$cleanSsid};P:{$cleanPass};;";
                            }
                            $wifiQrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&ecc=M&margin=1&data=' . rawurlencode($wifiQrString);
                        @endphp
                        <div class="col-md-6 col-xl-6">
                            <div class="card h-100 border shadow-sm rounded-4 overflow-hidden {{ $net->is_active ? 'bg-white' : 'bg-light opacity-75' }}">
                                <div class="card-header d-flex justify-content-between align-items-center py-2 px-3" style="background: #F0FDFA; border-bottom: 2px solid #0D9488;">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-wifi text-teal" style="color: #0D9488;"></i>
                                        <span class="fw-bold fs-6 text-dark">{{ $net->name }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge" style="background: #0D9488; color: #fff;">{{ $net->location ?: 'Toàn Nhà Hàng' }}</span>
                                        <div class="form-check form-switch mb-0" title="Bật / Tắt mạng Wi-Fi này">
                                            <input class="form-check-input" type="checkbox" role="switch" id="wifiSwitch{{ $net->id }}" {{ $net->is_active ? 'checked' : '' }} onchange="toggleWifiActiveStatus({{ $net->id }}, this)">
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-auto text-center">
                                            <a href="{{ $wifiQrImgUrl }}" target="_blank" title="Bấm để xem ảnh mã QR phóng to">
                                                <img src="{{ $wifiQrImgUrl }}" alt="QR Wi-Fi {{ $net->ssid }}" class="img-fluid rounded border p-2 bg-white shadow-sm" style="width: 140px; height: 140px; object-fit: contain;">
                                            </a>
                                            <div class="mt-1">
                                                <small class="text-muted fw-bold" style="font-size: 11px;"><i class="fa-solid fa-camera me-1"></i>Quét vào mạng</small>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="mb-2">
                                                <label class="small text-muted d-block mb-0">Tên mạng Wi-Fi (SSID):</label>
                                                <div class="d-flex align-items-center gap-1">
                                                    <code class="fs-6 fw-bold text-dark bg-light px-2 py-1 rounded border">{{ $net->ssid }}</code>
                                                    <button type="button" class="btn btn-sm btn-light border py-0 px-2 text-muted" title="Sao chép Tên Wi-Fi" onclick="copyWifiText('{{ addslashes($net->ssid) }}', 'Tên Wi-Fi')">
                                                        <i class="fa-regular fa-copy"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="mb-2">
                                                <label class="small text-muted d-block mb-0">Mật khẩu Wi-Fi:</label>
                                                <div class="d-flex align-items-center gap-1">
                                                    <input type="password" id="wifiPassInput{{ $net->id }}" class="form-control form-control-sm fw-bold border bg-light text-danger" value="{{ $net->password }}" readonly style="max-width: 170px;">
                                                    <button type="button" class="btn btn-sm btn-light border py-0 px-2" title="Hiện / Ẩn mật khẩu" onclick="togglePasswordVisibility('wifiPassInput{{ $net->id }}', this)">
                                                        <i class="fa-regular fa-eye"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-light border py-0 px-2 text-muted" title="Sao chép Mật khẩu" onclick="copyWifiText('{{ addslashes($net->password) }}', 'Mật khẩu')">
                                                        <i class="fa-regular fa-copy"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="small mb-1">
                                                <span class="text-muted">Bảo mật:</span>
                                                <span class="badge bg-secondary">{{ $sec === 'nopass' ? 'Không mật khẩu (Open)' : $sec }}</span>
                                                @if($net->is_hidden)
                                                    <span class="badge bg-dark ms-1">Mạng ẩn</span>
                                                @endif
                                            </div>
                                            @if($net->notes)
                                                <div class="small text-muted fst-italic">
                                                    <i class="fa-solid fa-circle-info me-1"></i>{{ $net->notes }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-teal fw-semibold" style="border-color: #0D9488; color: #0D9488;" onclick="openEditWifiModal({{ json_encode($net) }})">
                                            <i class="fa-solid fa-pen-to-square me-1"></i> Sửa & Đổi Mật Khẩu
                                        </button>
                                        <a href="/wifi-qr-print/{{ $net->id }}" target="_blank" class="btn btn-sm btn-outline-success fw-semibold">
                                            <i class="fa-solid fa-print me-1"></i> In Standee Thẻ Bàn
                                        </a>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Xóa modem Wi-Fi này" onclick="deleteWifiNetwork({{ $net->id }}, '{{ addslashes($net->ssid) }}')">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-center py-5">
                            <div class="text-muted mb-3 fs-5">Chưa có thông tin điểm phát Wi-Fi nào trong hệ thống.</div>
                            <button type="button" class="btn btn-teal text-white fw-bold" style="background: #0D9488;" onclick="openAddWifiModal()">
                                <i class="fa-solid fa-plus me-1"></i> + Thêm Modem Wi-Fi Đầu Tiên
                            </button>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

@endsection

@section('modals')
<div class="modal fade" id="modalWifiNetwork" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" style="color: #5EEAD4;" id="modalWifiTitle">
                    <i class="fa-solid fa-wifi me-2"></i>Cấu Hình Mã QR Wi-Fi Internet
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formWifiNetwork" onsubmit="event.preventDefault(); submitWifiNetworkForm();">
                    <input type="hidden" id="wifiNetId" value="0">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Tên Vị Trí / Modem: <span class="text-danger">*</span></label>
                                <input type="text" id="wifiNetName" class="form-control fw-bold" placeholder="VD: Wi-Fi Khách Bãi Biển, Wi-Fi Quầy Bar..." required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Tên Mạng Wi-Fi (SSID): <span class="text-danger">*</span></label>
                                <input type="text" id="wifiNetSsid" class="form-control fw-bold" placeholder="VD: Bamboo Restaurant_Beach 5G" oninput="updateWifiQrPreviewInModal()" required>
                                <div class="form-text text-muted">Tên chính xác như phát sóng trên Modem Wi-Fi.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Mật Khẩu Wi-Fi (Password):</label>
                                <div class="input-group">
                                    <input type="text" id="wifiNetPassword" class="form-control fw-bold font-monospace text-danger" placeholder="VD: bamboo6868" oninput="updateWifiQrPreviewInModal()">
                                    <button type="button" class="btn btn-outline-secondary" onclick="generateRandomWifiPass()">
                                        <i class="fa-solid fa-key me-1"></i> Sinh Pass
                                    </button>
                                </div>
                                <div class="form-text text-muted">Để trống nếu mạng mở không cài mật khẩu. Khi đổi pass, mã QR sẽ tự cập nhật ngay.</div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold text-dark">Chuẩn Bảo Mật:</label>
                                    <select id="wifiNetSecurity" class="form-select" onchange="updateWifiQrPreviewInModal()">
                                        <option value="WPA">WPA / WPA2 / WPA3 (Phổ biến nhất)</option>
                                        <option value="WEP">WEP</option>
                                        <option value="nopass">Không Mật Khẩu (Open)</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold text-dark">Vị Trí Đặt Modem:</label>
                                    <input type="text" id="wifiNetLocation" class="form-control" placeholder="VD: Khu Bãi Cát, Quầy Bar...">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Ghi Chú & Băng Tần:</label>
                                <textarea id="wifiNetNotes" class="form-control" rows="2" placeholder="VD: Băng tần 5GHz tốc độ cao, ưu tiên cho khách check-in..."></textarea>
                            </div>
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="wifiNetIsActive" checked>
                                    <label class="form-check-label fw-bold text-dark" for="wifiNetIsActive">
                                        Modem này đang phát sóng & phục vụ kết nối
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Live QR Code Preview Panel Inside Modal -->
                        <div class="col-md-5 text-center d-flex flex-column justify-content-center align-items-center p-3 rounded-4" style="background: #F0FDFA; border: 2px dashed #0D9488;">
                            <div class="fw-bold mb-2" style="color: #0F766E;">
                                <i class="fa-solid fa-qrcode me-1"></i> Xem Trước Mã QR Wi-Fi
                            </div>
                            <div class="p-2 bg-white rounded-3 shadow-sm border mb-2">
                                <img id="wifiModalQrPreviewImg" src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=WIFI:S:Bamboo_Guest;T:WPA;P:bamboo6868;;" alt="Wi-Fi QR Preview" style="width: 170px; height: 170px; object-fit: contain;">
                            </div>
                            <div class="small text-muted font-monospace p-1 bg-white rounded border w-100 text-truncate" id="wifiModalQrStringPreview" style="font-size: 11px;">
                                WIFI:S:Bamboo_Guest;T:WPA;P:bamboo6868;;
                            </div>
                            <div class="small text-teal mt-2" style="color: #0D9488;">
                                <i class="fa-solid fa-circle-check me-1"></i>Mã QR tự động đồng bộ thời gian thực theo SSID và Mật khẩu bạn nhập!
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-teal text-white fw-bold px-4" style="background: #0D9488;" onclick="submitWifiNetworkForm()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Cấu Hình Wi-Fi
                </button>
            </div>
        </div>

@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
