@extends('bamboo.admin.layouts.master')

@section('content')
    @php
        $canViewOwnerDashboard = !empty($isOwnerSuperUser);
    @endphp

    <style>
        .owner-dash-shell {
            font-family: 'Be Vietnam Pro', sans-serif;
            background: #F7F4EE;
            color: #18221D;
            margin: -1rem -1.15rem -4.5rem -1.15rem;
            padding: 0.65rem 0.9rem 5.25rem 0.9rem;
            min-height: calc(100vh - 58px);
            max-width: 100vw;
            overflow-x: hidden;
        }
        @media (min-width: 992px) {
            .owner-dash-shell {
                padding: 1.35rem 1.65rem 3rem 1.65rem;
            }
        }
        .owner-dash-container {
            max-width: 1280px;
            margin: 0 auto;
        }
        .od-card {
            background: #FFFFFF;
            border: 1px solid #E7E1D6;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(24, 34, 29, 0.04);
        }
        .od-num {
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }
        .od-kpi-money {
            font-size: clamp(1.12rem, 4.4vw, 1.45rem);
            line-height: 1.2;
            white-space: nowrap;
        }
        .od-mix-row {
            display: flex;
            flex-wrap: nowrap !important;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .od-mix-label {
            display: flex;
            flex-wrap: nowrap !important;
            align-items: center;
            gap: 6px;
            min-width: 0;
        }
        .od-mix-name {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .od-btn-refresh {
            min-height: 44px;
            min-width: 44px;
            border-radius: 12px;
            background: #FFFFFF;
            border: 1px solid #DDD6C8;
            color: #0E7C86;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0 14px;
            transition: all 0.15s ease;
        }
        .od-btn-refresh:hover {
            background: #F0F9FA;
            border-color: #0E7C86;
        }
        .od-tabs-row {
            display: flex;
            align-items: center;
            gap: 8px;
            overflow-x: auto;
            scrollbar-width: none;
            padding-bottom: 2px;
        }
        .od-tabs-row::-webkit-scrollbar {
            display: none;
        }
        .od-chip-tab {
            min-height: 44px;
            padding: 8px 16px;
            border-radius: 999px;
            border: 1px solid #DFD9CD;
            background: #FFFFFF;
            color: #49544E;
            font-weight: 700;
            font-size: 13.5px;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .od-chip-tab.active {
            background: #0E7C86;
            border-color: #0E7C86;
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(14, 124, 134, 0.22);
        }
        .od-chip-tab:disabled {
            background: #EFECE5;
            border-color: #E3DEC9;
            color: #8E897D;
            cursor: not-allowed;
            opacity: 0.85;
        }
        .od-chip-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            background: #FFF4E0;
            color: #8A4B00;
        }
        .od-chip-tab.active .od-chip-badge {
            background: rgba(255, 255, 255, 0.22);
            color: #FFFFFF;
        }
        .od-alert-red {
            background: #FEE4E2;
            border: 1px solid #FECDCA;
            color: #B42318;
            border-radius: 14px;
        }
        .od-alert-amber {
            background: #FFF4E0;
            border: 1px solid #FDE68A;
            color: #8A4B00;
            border-radius: 14px;
        }
        .od-delta-up {
            background: #ECFDF3;
            color: #1B7F3B;
            font-weight: 700;
            font-size: 11.5px;
            padding: 2px 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        .od-delta-down {
            background: #FEE4E2;
            color: #B42318;
            font-weight: 700;
            font-size: 11.5px;
            padding: 2px 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        .od-delta-flat {
            background: #F2EFE8;
            color: #5C6560;
            font-weight: 600;
            font-size: 11.5px;
            padding: 2px 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
        }
        .od-stacked-track {
            height: 12px;
            border-radius: 999px;
            background: #EFECE5;
            overflow: hidden;
            display: flex;
        }
        .od-booking-card {
            cursor: pointer;
            transition: transform 0.12s ease, border-color 0.15s ease;
        }
        .od-booking-card:hover {
            border-color: #0E7C86;
            transform: translateY(-1px);
        }
        .od-status-pending {
            background: #FFF4E0;
            color: #8A4B00;
            border: 1px solid #FDE68A;
        }
        .od-status-confirmed {
            background: #ECFDF3;
            color: #1B7F3B;
            border: 1px solid #ABEFC6;
        }
        .od-status-cancelled {
            background: #F2F4F7;
            color: #475467;
            border: 1px solid #EAECF0;
        }
        .od-action-btn {
            min-height: 44px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 13.5px;
            white-space: nowrap;
            padding: 0 6px;
            min-width: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            text-decoration: none;
        }
    </style>

    <div class="owner-dash-shell" id="ownerDashboardRoot" data-endpoint="/admin/bamboo/dashboard-data">
        <div class="owner-dash-container">
            @if(!$canViewOwnerDashboard)
                <div class="od-card p-4 mb-3" style="border-color: #FDE68A; background: #FFF4E0; color: #8A4B00;">
                    <div class="d-flex align-items-start gap-3">
                        <i class="fa-solid fa-lock fs-4 mt-1"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Bảng điều hành Chủ quán yêu cầu quyền Chủ quán (super_user)</h6>
                            <p class="mb-2 small">Phiên hiện tại không phải phiên đăng nhập bằng mật khẩu quản trị có quyền Chủ quán (`super_user = 1`), nên các số liệu tài chính và nút phân tích được ẩn để bảo mật.</p>
                            <a href="{{ admin_url('login') }}" class="btn btn-sm fw-bold text-white" style="background: #0E7C86;">Đăng nhập Chủ quán</a>
                        </div>
                    </div>
                </div>

                <!-- Mobile launcher fallback for non-owner staff -->
                <div class="od-card p-3 d-lg-none">
                    <div class="fw-bold text-dark small mb-2"><i class="fa-solid fa-table-cells-large text-warning me-1"></i>CHỌN NHANH MỤC QUẢN TRỊ</div>
                    <div class="row g-2">
                        @foreach($screensMeta ?? [] as $sKey => $sMeta)
                            @if($sKey !== 'dashboard')
                                <div class="col-6">
                                    <a href="{{ $sMeta['url'] }}" class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light text-decoration-none text-dark h-100">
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
            @else
                <!-- 1. Header Strip (Desktop only; mobile <992px uses single-row topbar for R4) -->
                <div class="d-none d-lg-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h4 class="fw-bold mb-0" style="color: #14221B; font-size: 1.25rem;">Bảng điều hành Bamboo</h4>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span class="d-inline-block rounded-circle" style="width: 8px; height: 8px; background: #1B7F3B;"></span>
                            <small class="fw-semibold" style="color: #5B645F;" id="odUpdatedLabel">Cập nhật lúc --:-- · tự làm mới mỗi phút</small>
                        </div>
                    </div>
                    <button type="button" class="od-btn-refresh" id="odRefreshBtn" onclick="refreshOwnerDashboard(true)">
                        <i class="fa-solid fa-rotate-right" id="odRefreshIcon"></i>
                        <span>Làm mới</span>
                    </button>
                </div>

                <!-- 2. Tab Chips (Hôm nay, Đặt bàn, Món · bản 2, Vận hành · bản 2) -->
                <div class="od-tabs-row mb-2" role="tablist">
                    <button type="button" class="od-chip-tab active" id="odTabBtnToday" onclick="switchOwnerTab('today')">
                        <i class="fa-solid fa-chart-line"></i>
                        <span>Hôm nay</span>
                    </button>
                    <button type="button" class="od-chip-tab" id="odTabBtnBookings" onclick="switchOwnerTab('bookings')">
                        <i class="fa-solid fa-calendar-check"></i>
                        <span>Đặt bàn</span>
                        <span class="od-chip-badge d-none" id="odPendingBookingsChip">0 chờ</span>
                        <span class="od-chip-badge d-none" style="background:#FEE2E2;color:#991B1B;" id="odNoShowBookingsChip">0 không đến</span>
                    </button>
                    <button type="button" class="od-chip-tab" disabled aria-disabled="true" title="Sắp ra mắt ở bản 2">
                        <span>Món</span>
                        <small class="opacity-75">· bản 2</small>
                    </button>
                    <button type="button" class="od-chip-tab" disabled aria-disabled="true" title="Sắp ra mắt ở bản 2">
                        <span>Vận hành</span>
                        <small class="opacity-75">· bản 2</small>
                    </button>
                </div>

                <!-- 3. Alerts Bar (R2: right under tabs, above KPIs; hidden when empty) -->
                @if(!empty($lockedPinUsers) && count($lockedPinUsers) > 0)
                    <div class="p-2 px-3 rounded-3 border border-warning bg-warning-subtle mb-2 d-flex flex-wrap align-items-center justify-content-between gap-2" id="odLockedPinAlert">
                        <div class="small fw-semibold text-dark">
                            <i class="fa-solid fa-lock text-danger me-1"></i>
                            {{ count($lockedPinUsers) }} tài khoản đang bị khóa PIN:
                            @foreach($lockedPinUsers as $lu)
                                <span class="badge bg-white text-dark border ms-1">#{{ $lu['user_id'] }} {{ $lu['name'] }} ({{ $lu['pos_role'] ?: 'staff' }})</span>
                            @endforeach
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($lockedPinUsers as $lu)
                                <button type="button" class="btn btn-xs btn-danger fw-bold py-1 px-2" style="font-size:12px;" onclick="unlockDashboardStaffPin({{ (int) $lu['user_id'] }}, this)">
                                    <i class="fa-solid fa-unlock me-1"></i> Mở PIN #{{ $lu['user_id'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <script>
                        async function unlockDashboardStaffPin(userId, btnEl) {
                            if (btnEl) btnEl.disabled = true;
                            try {
                                const res = await fetch(`/bamboo/api/staff/${userId}/unlock-pin`, {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                                    },
                                    body: '{}'
                                });
                                const data = await res.json().catch(() => ({}));
                                if (res.ok && data.ok) {
                                    window.location.reload();
                                } else {
                                    alert(data.message || 'Không thể mở khóa PIN.');
                                    if (btnEl) btnEl.disabled = false;
                                }
                            } catch (e) {
                                alert('Lỗi kết nối: ' + e.message);
                                if (btnEl) btnEl.disabled = false;
                            }
                        }
                    </script>
                @endif
                <div id="ownerAlertsBar" class="d-none mb-2 flex-column" style="gap: 6px;"></div>

                <!-- Error banner -->
                <div id="ownerDashError" class="od-alert-red p-3 mb-2 d-none small fw-semibold"></div>

                <!-- 4. TAB: HÔM NAY -->
                <section id="tabOwnerToday">
                    <!-- 4 Main KPI Cards (R5 mockup: Đã thu | Đang mở bàn | Bàn đã thanh toán | Thu - Chi hôm nay) -->
                    <div class="row g-2 g-md-3 mb-2">
                        <div class="col-6 col-xl-3">
                            <div class="od-card p-2 p-md-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-1 mb-1" style="flex-wrap: nowrap !important;">
                                    <span class="small fw-semibold" style="color: #5C6560;">Đã thu</span>
                                    <span id="odPaidDelta" class="od-delta-flat flex-shrink-0">—</span>
                                </div>
                                <div class="fw-bold od-num od-kpi-money" style="color: #0E7C86;" id="odPaidValue">0 ₫</div>
                                <div class="small mt-1 text-truncate" style="color: #5C6560; font-size: 11.5px;" id="odPaidSub">so với tuần trước</div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="od-card p-2 p-md-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                                    <span class="small fw-semibold" style="color: #5C6560;">Đang mở bàn</span>
                                </div>
                                <div class="fs-4 fw-bold od-num text-dark" id="odOpenCount">0 bàn</div>
                                <div class="small mt-1 od-num" style="color: #5C6560; font-size: 11.5px;" id="odOpenSub">Tạm tính 0 ₫</div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="od-card p-2 p-md-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-1 mb-1" style="flex-wrap: nowrap !important;">
                                    <span class="small fw-semibold" style="color: #5C6560;">Bàn đã thanh toán</span>
                                    <span id="odAvgBillDelta" class="od-delta-flat flex-shrink-0">—</span>
                                </div>
                                <div class="fs-4 fw-bold od-num text-dark" id="odPaidBillsCount">0 bàn</div>
                                <div class="small mt-1 od-num text-truncate" style="color: #5C6560; font-size: 11.5px;" id="odAvgBillSub">TB/bàn 0 ₫</div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <a href="/admin/bamboo/expenses/reports" class="od-card p-2 p-md-3 h-100 d-block text-decoration-none text-dark">
                                <div class="d-flex justify-content-between align-items-center gap-1 mb-1" style="flex-wrap: nowrap !important;">
                                    <span class="small fw-semibold" style="color: #0E7C86;">Thu – Chi hôm nay</span>
                                    <i class="fa-solid fa-chevron-right" style="font-size: 11px; color: #77807A;"></i>
                                </div>
                                <div class="fw-bold od-num od-kpi-money" id="odNetToday" style="color: #1B7F3B;">0 ₫</div>
                                <div class="small mt-1 od-num" style="color: #5C6560; font-size: 11.5px; line-height: 1.3; word-break: break-word;" id="odNetTodayDetail">Thu 0 − Chi 0</div>
                                <div class="od-num" style="color: #77807A; font-size: 10.5px; line-height: 1.3; word-break: break-word;" id="odNetMonth">Tháng này: 0 ₫</div>
                            </a>
                        </div>
                    </div>

                    <!-- Grey Guest Reference Line (R5) -->
                    <div class="mb-2 px-1 od-num" style="color: #77807A; font-size: 11.5px;" id="odGuestsRefLine">
                        0 khách · TB/khách 0 ₫ (tham khảo — nhiều bàn để mặc định 2 khách)
                    </div>

                    <!-- Món bị huỷ hôm nay (compact strip; Thu-Chi is Card #4 above so no duplication) -->
                    <div class="od-card px-3 py-2 mb-3">
                        <div class="od-mix-row">
                            <div class="od-mix-label">
                                <span class="small fw-bold" style="color: #8A4B00;"><i class="fa-solid fa-ban me-1"></i>Món bị huỷ hôm nay</span>
                                <span class="badge rounded-pill d-none d-sm-inline-block" style="background: #FFF4E0; color: #8A4B00; font-size: 10.5px;">Nhật ký POS</span>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 flex-shrink-0 od-num" style="flex-wrap: nowrap !important;">
                                <span class="fw-bold" id="odVoidsCount" style="color: #B42318;">0 lượt</span>
                                <span class="small fw-semibold" id="odVoidsAmount" style="color: #5C6560;">0 ₫</span>
                            </div>
                        </div>
                    </div>

                    <!-- Hourly Revenue Chart -->
                    <div class="od-card p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <h6 class="fw-bold mb-0">Doanh thu theo giờ (09:00 – 23:00)</h6>
                                <small style="color: #77807A; font-size: 12px;" id="odComparisonCaption">Cột: hôm nay · Đường đứt: cùng thứ tuần trước</small>
                            </div>
                        </div>
                        <div style="position: relative; height: 220px; width: 100%;">
                            <canvas id="odHourlyChart"></canvas>
                        </div>
                    </div>

                    <!-- Payment Mix & Area Mix -->
                    <div class="row g-2 g-md-3 mb-3">
                        <div class="col-12 col-lg-6">
                            <div class="od-card p-3 h-100">
                                <h6 class="fw-bold mb-2">Kênh thanh toán</h6>
                                <div class="od-stacked-track mb-3" id="odPaymentTrack"></div>
                                <div class="d-flex flex-column gap-2 small" id="odPaymentLegend"></div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="od-card p-3 h-100">
                                <h6 class="fw-bold mb-2">Khu vực phục vụ</h6>
                                <div class="od-stacked-track mb-3" id="odAreaTrack"></div>
                                <div class="d-flex flex-column gap-2 small" id="odAreaLegend"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Top 5 Items Today -->
                    <div class="od-card p-3 mb-3">
                        <h6 class="fw-bold mb-2">Top 5 món hôm nay</h6>
                        <div id="odTopItemsList" class="d-flex flex-column gap-2"></div>
                        <div id="odServicesTodayLine" class="small fw-semibold mt-2 pt-2 border-top od-num" style="color: #5C6560;">Dịch vụ hôm nay: 0 lượt · 0 ₫</div>
                    </div>

                    <!-- R1 Printer Status Card -->
                    <div class="od-card p-3" id="ownerPrinterStatusCard">
                        <div class="od-mix-row">
                            <div class="od-mix-label">
                                <span id="odPrinterDot" class="rounded-circle d-inline-block flex-shrink-0" style="width: 10px; height: 10px; background: #1B7F3B;"></span>
                                <span class="small fw-semibold text-dark" id="odPrinterText">Máy in bình thường · Đang kiểm tra...</span>
                            </div>
                            <i class="fa-solid fa-print text-muted flex-shrink-0"></i>
                        </div>
                    </div>
                </section>

                <!-- 5. TAB: ĐẶT BÀN -->
                <section id="tabOwnerBookings" class="d-none">
                    <!-- Festive Evenings Header Cards -->
                    <div id="odFestiveBannerList" class="d-flex flex-column gap-2 mb-3"></div>

                    <!-- Grouped Bookings by Date -->
                    <div id="odBookingsDayList" class="d-flex flex-column gap-3"></div>
                </section>
            @endif
        </div>
    </div>
@endsection

@section('modals')
    <!-- Booking Detail Sheet Modal -->
    <div class="modal fade" id="ownerBookingDetailModal" tabindex="-1" aria-hidden="true" style="z-index: 1095;">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden; font-family: 'Be Vietnam Pro', sans-serif;">
                <div class="modal-header text-white py-3" style="background: #0E7C86;">
                    <div>
                        <div class="small opacity-75" id="odModalCode">#BB-00000</div>
                        <h5 class="modal-title fw-bold mb-0" id="odModalGuestName">Khách hàng</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3" style="background: #F7F4EE;">
                    <div class="od-card p-3 mb-2">
                        <div class="row g-2 small">
                            <div class="col-6">
                                <div class="text-muted">Thời gian</div>
                                <div class="fw-bold text-dark" id="odModalDateTime">—</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Số khách</div>
                                <div class="fw-bold text-dark" id="odModalGuests">—</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Khu vực & Bàn</div>
                                <div class="fw-bold text-dark" id="odModalAreaTable">—</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Trạng thái</div>
                                <div id="odModalStatus">—</div>
                            </div>
                        </div>
                    </div>

                    <div class="od-card p-3 mb-2 small" id="odModalCommsCard">
                        <div class="fw-bold mb-1" style="color: #0E7C86;">Trạng thái xác nhận & Nhắn khách</div>
                        <div id="odModalCommsBody" class="text-muted">—</div>
                    </div>

                    <div class="od-card p-3 mb-2 small d-none" id="odModalPreorderCard">
                        <div class="fw-bold mb-1 text-dark">Món đặt trước & Trang trí</div>
                        <div id="odModalPreorderBody"></div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top p-3 d-grid gap-2" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                    <a href="#" id="odModalBtnCall" class="od-action-btn text-white" style="background: #14221B;">
                        <i class="fa-solid fa-phone"></i><span>Gọi</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" id="odModalBtnWa" class="od-action-btn text-white" style="background: #1B7F3B;">
                        <i class="fa-brands fa-whatsapp"></i><span>WhatsApp</span>
                    </a>
                    <a href="#" id="odModalBtnAdmin" class="od-action-btn text-white" style="background: #0E7C86;">
                        <i class="fa-solid fa-up-right-from-square"></i><span>Mở Admin</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
@if($canViewOwnerDashboard)
<script>
(() => {
    const root = document.getElementById('ownerDashboardRoot');
    if (!root) return;

    const endpoint = root.dataset.endpoint || '/admin/bamboo/dashboard-data';
    let currentTab = 'today';
    let hourlyChartInstance = null;
    let bookingsCacheById = {};
    let autoRefreshTimer = null;

    const fmtVnd = (n) => `${new Intl.NumberFormat('vi-VN').format(Math.round(Number(n || 0)))} ₫`;
    const esc = (s) => String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    function renderDeltaBadge(deltaPct) {
        if (deltaPct === null || deltaPct === undefined) {
            return { cls: 'od-delta-flat', text: 'Mới' };
        }
        const num = Number(deltaPct);
        const absFmt = Math.abs(num).toLocaleString('vi-VN', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
        if (num > 0) return { cls: 'od-delta-up', text: `▲ +${absFmt}%` };
        if (num < 0) return { cls: 'od-delta-down', text: `▼ -${absFmt}%` };
        return { cls: 'od-delta-flat', text: '0,0%' };
    }

    function applyDeltaEl(elId, deltaPct) {
        const el = document.getElementById(elId);
        if (!el) return;
        const d = renderDeltaBadge(deltaPct);
        el.className = d.cls;
        el.textContent = d.text;
    }

    function renderAlerts(alerts) {
        const bar = document.getElementById('ownerAlertsBar');
        if (!bar) return;
        if (!Array.isArray(alerts) || alerts.length === 0) {
            bar.classList.add('d-none');
            bar.classList.remove('d-flex');
            bar.innerHTML = '';
            return;
        }
        bar.classList.remove('d-none');
        bar.classList.add('d-flex');
        bar.innerHTML = alerts.map(a => {
            const isRed = a.severity === 'red';
            const cls = isRed ? 'od-alert-red' : 'od-alert-amber';
            const icon = isRed ? 'fa-triangle-exclamation' : 'fa-circle-exclamation';
            const title = a.title || a.message || '';
            const detail = a.detail || '';
            return `<div class="${cls} px-3 py-2 d-flex align-items-start gap-2" style="flex-wrap: nowrap !important;">
                <i class="fa-solid ${icon} flex-shrink-0" style="margin-top: 3px; font-size: 13px;"></i>
                <div class="min-w-0">
                    <div class="fw-bold" style="font-size: 12.5px; line-height: 1.3;">${esc(title)}</div>
                    ${detail ? `<div class="fw-normal" style="font-size: 12px; line-height: 1.3; opacity: 0.92; margin-top: 2px;">${esc(detail)}</div>` : ''}
                </div>
            </div>`;
        }).join('');
    }

    function renderStackedMix(trackId, legendId, items, palette, valueKey, extraSuffixFn, shortLabelMap = null) {
        const track = document.getElementById(trackId);
        const legend = document.getElementById(legendId);
        if (!track || !legend) return;

        const nonZero = (items || []).filter(i => Number(i[valueKey] || 0) > 0);
        if (nonZero.length === 0) {
            track.innerHTML = '<div style="width:100%; background:#EFECE5;"></div>';
        } else {
            track.innerHTML = nonZero.map(i => {
                const color = palette[i.key] || '#94A3B8';
                return `<div style="width:${Math.max(2, Number(i.pct || 0))}%; background:${color};" title="${esc(i.label)}: ${i.pct}%"></div>`;
            }).join('');
        }

        legend.innerHTML = (items || []).map(i => {
            const color = palette[i.key] || '#94A3B8';
            const val = fmtVnd(i[valueKey]);
            const labelText = (shortLabelMap && shortLabelMap[i.key]) ? shortLabelMap[i.key] : i.label;
            const extra = extraSuffixFn ? extraSuffixFn(i) : '';
            return `<div class="od-mix-row">
                <div class="od-mix-label">
                    <span class="rounded-circle d-inline-block flex-shrink-0" style="width:9px; height:9px; background:${color};"></span>
                    <span class="fw-semibold text-dark od-mix-name">${esc(labelText)}</span>
                    ${extra ? `<span class="text-muted flex-shrink-0" style="font-size:11.5px;">${esc(extra)}</span>` : ''}
                </div>
                <div class="fw-bold od-num text-dark flex-shrink-0" style="white-space: nowrap;">${val} <span class="text-muted fw-normal">(${Number(i.pct || 0).toLocaleString('vi-VN')}%)</span></div>
            </div>`;
        }).join('');
    }

    function renderHourlyChart(hourly) {
        const canvas = document.getElementById('odHourlyChart');
        if (!canvas || typeof Chart === 'undefined') return;

        const labels = (hourly || []).map(h => h.label);
        const todayVals = (hourly || []).map(h => Number(h.today || 0));
        const lastWeekVals = (hourly || []).map(h => Number(h.last_week || 0));

        if (hourlyChartInstance) {
            hourlyChartInstance.destroy();
        }
        hourlyChartInstance = new Chart(canvas.getContext('2d'), {
            data: {
                labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Hôm nay',
                        data: todayVals,
                        backgroundColor: '#0E7C86',
                        borderRadius: 6,
                        maxBarThickness: 22,
                    },
                    {
                        type: 'line',
                        label: 'Cùng thứ tuần trước',
                        data: lastWeekVals,
                        borderColor: '#94A3B8',
                        borderWidth: 2,
                        borderDash: [5, 4],
                        pointRadius: 2,
                        tension: 0.25,
                        fill: false,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { family: 'Be Vietnam Pro', size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${fmtVnd(ctx.parsed.y)}`
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F0ECE3' },
                        ticks: {
                            font: { size: 10 },
                            callback: (val) => val >= 1000000 ? `${(val / 1000000).toFixed(1).replace('.0', '')}tr` : (val >= 1000 ? `${Math.round(val / 1000)}k` : val)
                        }
                    }
                }
            }
        });
    }

    function renderTodayTab(data) {
        const cards = data.cards || {};
        const paid = cards.paid_today || {};
        const open = cards.open_tables || {};
        const guests = cards.guests_today || {};
        const avgBill = cards.avg_per_bill || {};
        const avgGuest = cards.avg_per_guest || {};
        const net = cards.net_cashflow || {};
        const voids = cards.voids_today || {};
        const shortComp = data.comparison_short || 'so với tuần trước';

        document.getElementById('odPaidValue').textContent = fmtVnd(paid.value);
        document.getElementById('odPaidSub').textContent = shortComp;
        applyDeltaEl('odPaidDelta', paid.delta_pct);

        document.getElementById('odOpenCount').textContent = `${open.count || 0} bàn`;
        document.getElementById('odOpenSub').textContent = `Tạm tính ${fmtVnd(open.provisional_revenue)}`;

        document.getElementById('odPaidBillsCount').textContent = `${paid.bills_count || 0} bàn`;
        document.getElementById('odAvgBillSub').textContent = `TB/bàn ${fmtVnd(avgBill.value)}`;
        applyDeltaEl('odAvgBillDelta', avgBill.delta_pct);

        const netTodayEl = document.getElementById('odNetToday');
        const netTodayVal = Number(net.today_net || 0);
        netTodayEl.textContent = (netTodayVal >= 0 ? '+' : '') + fmtVnd(netTodayVal);
        netTodayEl.style.color = netTodayVal >= 0 ? '#1B7F3B' : '#B42318';
        document.getElementById('odNetTodayDetail').textContent = `Thu ${new Intl.NumberFormat('vi-VN').format(Math.round(Number(net.today_revenue || 0)))} − Chi ${new Intl.NumberFormat('vi-VN').format(Math.round(Number(net.today_expense || 0)))}`;
        document.getElementById('odNetMonth').textContent = `Tháng này: ${fmtVnd(net.month_net)}`;

        document.getElementById('odGuestsRefLine').textContent = `${guests.count || 0} khách · TB/khách ${fmtVnd(avgGuest.value)} (tham khảo — nhiều bàn để mặc định 2 khách)`;

        document.getElementById('odVoidsCount').textContent = `${voids.count || 0} lượt`;
        document.getElementById('odVoidsAmount').textContent = fmtVnd(voids.amount);

        document.getElementById('odComparisonCaption').textContent = `Cột: hôm nay · Đường đứt: ${shortComp}`;

        renderHourlyChart(data.hourly_revenue || []);
        renderStackedMix(
            'odPaymentTrack',
            'odPaymentLegend',
            data.payment_mix || [],
            { cash: '#1B7F3B', card: '#0E7C86', bank_qr: '#D97706', other: '#64748B' },
            'amount',
            (i) => `(${i.count || 0} đơn)`,
            { bank_qr: 'CK / QR' }
        );
        renderStackedMix(
            'odAreaTrack',
            'odAreaLegend',
            data.area_mix || [],
            { indoor: '#0E7C86', beach: '#E09F3E', walk_in: '#7C5CBF', other: '#64748B' },
            'revenue',
            (i) => `(${i.bills_count || 0} ${i.key === 'walk_in' ? 'hoá đơn' : 'bàn'})`
        );

        const topList = document.getElementById('odTopItemsList');
        const items = data.top_items || [];
        if (items.length === 0) {
            topList.innerHTML = '<div class="small text-muted py-2">Chưa có món nào được ghi nhận hôm nay.</div>';
        } else {
            topList.innerHTML = items.map((it, idx) => {
                const typeLabel = it.type === 'drink' ? 'Đồ uống' : (it.type === 'service' ? 'Dịch vụ' : 'Món ăn');
                return `<div class="od-mix-row py-2 ${idx < items.length - 1 ? 'border-bottom' : ''}">
                    <div class="od-mix-label">
                        <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:24px; height:24px; background:#EFECE5; color:#18221D;">${idx + 1}</span>
                        <div class="min-w-0">
                            <div class="fw-semibold text-dark text-truncate">${esc(it.name)}</div>
                            <small class="text-muted" style="font-size:11.5px;">${typeLabel} · ${it.qty} phần</small>
                        </div>
                    </div>
                    <div class="fw-bold od-num text-dark flex-shrink-0 ms-2" style="white-space: nowrap;">${fmtVnd(it.revenue)}</div>
                </div>`;
            }).join('');
        }

        const svc = data.services_today || {};
        const svcLine = document.getElementById('odServicesTodayLine');
        if (svcLine) {
            svcLine.textContent = `Dịch vụ hôm nay: ${Number(svc.count || 0)} lượt · ${fmtVnd(svc.revenue || 0)}`;
        }

        const prn = data.printer_status || {};
        const prnCard = document.getElementById('ownerPrinterStatusCard');
        const prnDot = document.getElementById('odPrinterDot');
        const prnText = document.getElementById('odPrinterText');
        if (prnCard && prnDot && prnText) {
            const isHealthy = prn.ok !== false;
            const isRed = !isHealthy && prn.severity === 'red';
            prnCard.className = isHealthy ? 'od-card p-3' : (isRed ? 'od-alert-red p-3' : 'od-alert-amber p-3');
            prnDot.style.background = isHealthy ? '#1B7F3B' : (isRed ? '#B42318' : '#8A4B00');
            prnText.style.color = isHealthy ? '#18221D' : (isRed ? '#B42318' : '#8A4B00');
            prnText.textContent = prn.label || 'Máy in bình thường · 0 phiếu hôm nay';
        }
    }

    function formatDateHeader(dateStr) {
        const parts = String(dateStr || '').split('-');
        if (parts.length !== 3) return dateStr;
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

    function renderBookingsTab(data) {
        bookingsCacheById = {};
        const pendingChip = document.getElementById('odPendingBookingsChip');
        const pendingTotal = Number((data.summary || {}).pending_bookings || 0);
        if (pendingChip) {
            pendingChip.textContent = `${pendingTotal} chờ`;
            pendingChip.classList.toggle('d-none', pendingTotal <= 0);
        }
        const noShowChip = document.getElementById('odNoShowBookingsChip');
        const noShowTotal = Number((data.summary || {}).no_show_bookings || 0);
        if (noShowChip) {
            noShowChip.textContent = `${noShowTotal} không đến`;
            noShowChip.classList.toggle('d-none', noShowTotal <= 0);
        }

        const festiveList = document.getElementById('odFestiveBannerList');
        const festives = data.festive_evenings || [];
        if (festives.length === 0) {
            festiveList.innerHTML = '';
        } else {
            festiveList.innerHTML = festives.map(f => `<div class="od-card p-3" style="border-left: 4px solid #0E7C86; background: #F0F9FA;">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                    <span class="fw-bold" style="color: #0E7C86;">🎄 ${esc(f.event_name)} (${formatDateHeader(f.date)})</span>
                    <span class="badge bg-white text-dark border">${f.bookings_count} đơn</span>
                </div>
                <div class="small mt-1 fw-semibold text-dark">
                    Tổng ${f.total_guests} khách (${f.adults} người lớn, ${f.kids} trẻ em) · Đặt món trước: ${f.preorder_count} đơn (${fmtVnd(f.preorder_total)})
                </div>
            </div>`).join('');
        }

        const dayList = document.getElementById('odBookingsDayList');
        const days = data.days || [];
        if (days.length === 0) {
            dayList.innerHTML = '<div class="od-card p-4 text-center text-muted small">Không có lịch đặt bàn trong 7 ngày tới.</div>';
            return;
        }

        dayList.innerHTML = days.map(day => {
            const bookingsHtml = (day.bookings || []).map(b => {
                bookingsCacheById[b.id] = b;
                const statusCls = b.status === 'confirmed'
                    ? 'od-status-confirmed'
                    : (b.status === 'cancelled' || b.status === 'no_show' ? 'od-status-cancelled' : 'od-status-pending');
                let ageBadge = '';
                if (b.status === 'pending' && b.age_minutes !== null && b.age_minutes !== undefined) {
                    const hrs = Math.floor(b.age_minutes / 60);
                    const mins = b.age_minutes % 60;
                    ageBadge = `<span class="text-muted ms-1" style="font-size:11px;">(${hrs > 0 ? hrs + 'h' : ''}${mins}p)</span>`;
                }
                const sourceChip = b.source_label ? `<span class="badge bg-light text-secondary border">${esc(b.source_label)}</span>` : '';
                const tableChip = b.assigned_table ? `<span class="badge bg-light text-dark border">${esc(b.assigned_table)}</span>` : '';
                const festiveChip = b.is_festive ? `<span class="badge" style="background:#FFF4E0; color:#8A4B00;">Lễ hội</span>` : '';
                const preorderChip = b.has_preorder ? `<span class="badge" style="background:#E6F4F5; color:#0E7C86;">Đặt món ${fmtVnd(b.preorder_total)}</span>` : '';
                const decorChip = b.has_decor ? `<span class="badge bg-light text-dark border">Trang trí</span>` : '';

                return `<div class="od-card od-booking-card p-3" onclick="openOwnerBookingDetail(${b.id})">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold od-num" style="color:#0E7C86;">${esc(b.time)}</span>
                            <span class="fw-bold text-dark">${esc(b.first_name)}</span>
                            <span class="small text-muted">#${esc(b.code)}</span>
                        </div>
                        <div class="flex-shrink-0 text-end">
                            <span class="badge rounded-pill ${statusCls}">${esc(b.status_label)}</span>${ageBadge}
                        </div>
                    </div>
                    <div class="small mt-1 text-dark">
                        <strong>${b.guests} khách</strong> (${b.adults} NL, ${b.kids} TE) · ${esc(b.area_label)}
                    </div>
                    <div class="d-flex flex-wrap gap-1 mt-2">
                        ${sourceChip}${tableChip}${festiveChip}${preorderChip}${decorChip}
                    </div>
                </div>`;
            }).join('');

            return `<div>
                <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                    <span class="fw-bold small text-uppercase" style="color: #5C6560;">Ngày ${formatDateHeader(day.date)}</span>
                    ${day.is_festive_date ? `<span class="badge" style="background:#FFF4E0; color:#8A4B00;">${esc(day.festive_name || 'Ngày lễ hội')}</span>` : ''}
                </div>
                <div class="d-flex flex-column gap-2">${bookingsHtml}</div>
            </div>`;
        }).join('');
    }

    window.openOwnerBookingDetail = function (bookingId) {
        const b = bookingsCacheById[bookingId];
        if (!b) return;

        document.getElementById('odModalCode').textContent = `#${b.code}`;
        document.getElementById('odModalGuestName').textContent = b.customer_name || b.first_name;
        document.getElementById('odModalDateTime').textContent = `${b.time} · ${formatDateHeader(b.date)}`;
        document.getElementById('odModalGuests').textContent = `${b.guests} khách (${b.adults} người lớn, ${b.kids} trẻ em)`;
        document.getElementById('odModalAreaTable').textContent = `${b.area_label}${b.assigned_table ? ' · ' + b.assigned_table : ' (chưa gán bàn)'}`;

        const stCls = b.status === 'confirmed' ? 'od-status-confirmed' : ((b.status === 'cancelled' || b.status === 'no_show') ? 'od-status-cancelled' : 'od-status-pending');
        document.getElementById('odModalStatus').innerHTML = `<span class="badge rounded-pill ${stCls}">${esc(b.status_label)}</span>`;

        function fmtDdMmHm(rawTs) {
            const m = String(rawTs || '').match(/^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}:\d{2})/);
            if (m) return `${m[3]}/${m[2]} ${m[4]}`;
            return String(rawTs || '');
        }
        function depositStatusVi(status) {
            const s = String(status || '').toLowerCase();
            if (s === 'pending' || s === 'waiting') return 'chờ chuyển';
            if (s === 'paid' || s === 'confirmed') return 'đã nhận';
            if (s === 'refunded') return 'đã hoàn';
            if (s === 'cancelled') return 'đã huỷ';
            if (s === 'exempt') return 'miễn cọc';
            return status || 'chờ chuyển';
        }

        const comms = [];
        comms.push(b.confirmation_email_sent_at ? `Email xác nhận đã gửi: ${esc(fmtDdMmHm(b.confirmation_email_sent_at))}` : 'Email xác nhận bàn: chưa gửi');
        comms.push(b.whatsapp_opened_at ? `Đã mở WhatsApp: ${esc(fmtDdMmHm(b.whatsapp_opened_at))}` : 'WhatsApp: chưa mở từ POS/Admin');
        if (b.deposit_required) {
            comms.push(`Cọc sự kiện: ${fmtVnd(b.deposit_amount)} (${esc(depositStatusVi(b.deposit_status))})`);
        }
        document.getElementById('odModalCommsBody').innerHTML = comms.map(c => `<div>• ${c}</div>`).join('');

        const preCard = document.getElementById('odModalPreorderCard');
        const preBody = document.getElementById('odModalPreorderBody');
        if (b.has_preorder || b.has_decor) {
            preCard.classList.remove('d-none');
            const itemsHtml = (b.preorder_items || []).map(it =>
                `<div class="d-flex justify-content-between"><span>${esc(it.name)} × ${it.qty}</span><span class="od-num fw-semibold">${it.unit_price ? fmtVnd(it.unit_price * it.qty) : 'Thời giá'}</span></div>`
            ).join('');
            const decorHtml = b.has_decor ? '<div class="mt-1 text-success fw-semibold">• Có trang trí bàn lãng mạn</div>' : '';
            const totHtml = `<div class="border-top mt-2 pt-2 d-flex justify-content-between fw-bold"><span>Tổng tạm tính:</span><span class="od-num">${fmtVnd(b.preorder_total)}</span></div>`;
            preBody.innerHTML = itemsHtml + decorHtml + totHtml;
        } else {
            preCard.classList.add('d-none');
            preBody.innerHTML = '';
        }

        const btnCall = document.getElementById('odModalBtnCall');
        btnCall.href = b.tel_url || '#';
        btnCall.classList.toggle('disabled', !b.tel_url);

        const btnWa = document.getElementById('odModalBtnWa');
        btnWa.href = b.whatsapp_url || '#';
        btnWa.classList.toggle('d-none', !b.whatsapp_url);

        document.getElementById('odModalBtnAdmin').href = b.admin_url || '/admin/bamboo/reservations';

        const modalEl = document.getElementById('ownerBookingDetailModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    };

    window.switchOwnerTab = function (tab) {
        currentTab = tab === 'bookings' ? 'bookings' : 'today';
        document.getElementById('odTabBtnToday').classList.toggle('active', currentTab === 'today');
        document.getElementById('odTabBtnBookings').classList.toggle('active', currentTab === 'bookings');
        document.getElementById('tabOwnerToday').classList.toggle('d-none', currentTab !== 'today');
        document.getElementById('tabOwnerBookings').classList.toggle('d-none', currentTab !== 'bookings');
        refreshOwnerDashboard(false);
    };

    window.refreshOwnerDashboard = async function (forceFresh = false) {
        const icon = document.getElementById('odRefreshIcon');
        const iconMob = document.getElementById('odRefreshIconMobile');
        const errBox = document.getElementById('ownerDashError');
        if (icon) icon.classList.add('fa-spin');
        if (iconMob) iconMob.classList.add('fa-spin');
        if (errBox) errBox.classList.add('d-none');

        try {
            const url = `${endpoint}?tab=${encodeURIComponent(currentTab)}${forceFresh ? '&fresh=1' : ''}`;
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                throw new Error(json.message || `HTTP ${res.status}`);
            }

            const updLine = `Cập nhật lúc ${json.updated_at || '--:--'} · tự làm mới mỗi phút`;
            const desktopLbl = document.getElementById('odUpdatedLabel');
            const mobLbl = document.getElementById('odUpdatedMobileLine');
            if (desktopLbl) desktopLbl.textContent = updLine;
            if (mobLbl) mobLbl.textContent = updLine;

            renderAlerts(json.alerts || []);

            if (currentTab === 'today') {
                renderTodayTab(json);
            } else {
                renderBookingsTab(json);
            }
        } catch (err) {
            if (errBox) {
                errBox.textContent = `Không tải được dữ liệu: ${err.message}`;
                errBox.classList.remove('d-none');
            }
        } finally {
            if (icon) icon.classList.remove('fa-spin');
            if (iconMob) iconMob.classList.remove('fa-spin');
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        refreshOwnerDashboard(false);
        autoRefreshTimer = setInterval(() => refreshOwnerDashboard(false), 60000);
    });
})();
</script>
@endif
@endsection
