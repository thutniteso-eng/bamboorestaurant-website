<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8">
    
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bamboo CMS & Quản Trị Hệ Thống — Bamboo Restaurant Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --cms-sidebar: #10281A;
            --cms-gold: #D4A359;
            --cms-green: #2D6A3E;
            --cms-green-dark: #1B432C;
            --cms-red: #9E2A2B;
            --cms-bg: #F3F8F4;
        }
        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            background: var(--cms-bg);
            color: #18291E;
        }
        .cms-header {
            background: linear-gradient(90deg, #10281A 0%, #1B432C 55%, #13301F 100%);
            border-bottom: 3px solid var(--cms-gold);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1030;
        }
        .cms-nav-pills .nav-link {
            color: #264230;
            font-weight: 600;
            border-radius: 12px;
            padding: 0.65rem 1.05rem;
            border: 1px solid transparent;
            transition: all 0.15s;
        }
        .cms-nav-pills .nav-link:hover {
            background: #E6F2E9;
        }
        .cms-nav-pills .nav-link.active {
            background: linear-gradient(135deg, var(--cms-green) 0%, var(--cms-green-dark) 100%);
            color: #fff;
            border-color: var(--cms-gold);
            box-shadow: 0 6px 16px rgba(45, 106, 62, 0.28);
        }
        .cms-lang-pills .nav-link {
            color: #264230;
            font-weight: 600;
            border-radius: 10px;
            padding: 0.5rem 0.85rem;
            font-size: 0.88rem;
            border: 1px solid rgba(0,0,0,0.08);
            background: #fff;
            transition: all 0.15s;
        }
        .cms-lang-pills .nav-link:hover {
            background: #E6F2E9;
            color: #1B432C;
        }
        .cms-lang-pills .nav-link.active {
            background: #1B432C;
            color: #fff;
            border-color: #D4A359;
            box-shadow: 0 4px 12px rgba(27, 67, 44, 0.25);
        }
        .kpi-card {
            background: #fff;
            border-radius: 16px;
            border: 1px solid rgba(212, 163, 89, 0.35);
            box-shadow: 0 6px 18px rgba(0,0,0,0.04);
        }
        .cms-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid rgba(0,0,0,0.08);
            box-shadow: 0 8px 22px rgba(0,0,0,0.04);
        }
        .dish-thumb {
            width: 56px;
            height: 56px;
            border-radius: 10px;
            object-fit: contain;
            background: #fff;
            border: 1px solid #e2e8f0;
            padding: 2px;
        }
    </style>
</head>
<body>

<!-- Top Admin Header -->
<header class="cms-header py-2 px-3">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-3">
            <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo" style="height: 40px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="mb-0 fw-bold text-warning" style="font-family: 'Playfair Display', serif;">BAMBOO CMS & QUẢN TRỊ NHÀ HÀNG</h5>
                    <span class="badge bg-success">Phú Quốc • 1 Cơ Sở</span>
                </div>
                <small class="text-white-50">Quản trị nội dung Website, Thực đơn chi tiết, Đặt bàn giữ chỗ & Phân quyền QR {{ count($tables) }} Bàn</small>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="/" target="_blank" class="btn btn-sm btn-outline-light">
                <i class="fa-solid fa-globe me-1"></i> Xem Website Khách Hàng
            </a>
            <a href="/pos" class="btn btn-sm btn-warning fw-bold text-dark">
                <i class="fa-solid fa-cash-register me-1"></i> Mở Máy POS ({{ count($tables) }} Bàn)
            </a>
            <a href="/pos-app" class="btn btn-sm btn-success fw-bold text-white">
                <i class="fa-solid fa-mobile-screen-button me-1"></i> App Sunmi / Mobile
            </a>
            <a href="/pos/kds" class="btn btn-sm btn-danger fw-bold">
                <i class="fa-solid fa-fire-burner me-1"></i> Màn Hình Bếp & Bar (KDS)
            </a>
            <a href="/qr-tables" class="btn btn-sm btn-success fw-bold">
                <i class="fa-solid fa-qrcode me-1"></i> In {{ count($tables) }} Mã QR Bàn
            </a>
            <a href="/admin/expenses-voice{{ !empty($staffToken) ? '?token=' . $staffToken : '' }}" class="btn btn-sm btn-info fw-bold text-dark">
                <i class="fa-solid fa-microphone-lines me-1"></i> Chi Phí Giọng Nói
            </a>
            <a href="/admin/best-selling{{ !empty($staffToken) ? '?token=' . $staffToken : '' }}" class="btn btn-sm btn-warning fw-bold text-dark">
                <i class="fa-solid fa-fire text-danger me-1"></i> Món Bán Chạy
            </a>
            <a href="/admin/dashboard" class="btn btn-sm btn-outline-warning">
                <i class="fa-solid fa-gauge-high me-1"></i> TastyIgniter Core Admin
            </a>
        </div>
    </div>
</header>

<div class="container-fluid py-4 px-lg-4">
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

    <!-- Navigation Tabs -->
    @php
        $activeTab = request()->query('tab', 'overview');
    @endphp
    <ul class="nav nav-pills cms-nav-pills gap-2 mb-4 bg-white p-2 rounded-4 shadow-sm" id="bambooCmsTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'overview' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-overview" type="button">
                <i class="fa-solid fa-chart-pie me-1"></i> 1. Tổng Quan & Đặt Bàn Mới
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'cms' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-cms" type="button">
                <i class="fa-solid fa-pen-to-square me-1"></i> 2. Quản Trị Nội Dung Website (CMS)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'happyhour' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-happyhour" type="button" style="background: linear-gradient(135deg, #78350F 0%, #B45309 100%); color: #FEF3C7; border: 1px solid #F59E0B;">
                <i class="fa-solid fa-sun text-warning me-1"></i> 🌅 Giờ Vàng (Happy Hour -{{ $cms['happy_hour_discount_rate'] ?? 15 }}%)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'gallery' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-gallery" type="button">
                <i class="fa-solid fa-images me-1"></i> 3. Hình Ảnh Nhà Hàng ({{ count($galleryItems ?? []) }} ảnh)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'menu' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-menu" type="button">
                <i class="fa-solid fa-utensils me-1"></i> 4. Quản Lý Thực Đơn ({{ count($menus) }} món)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'reservations' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-reservations" type="button">
                <i class="fa-solid fa-calendar-check me-1"></i> 5. Đặt Bàn & Email ({{ count($reservations) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'printers' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-printers" type="button">
                <i class="fa-solid fa-print me-1"></i> 6. Quản Lý Máy In (Bếp / Bar / Thu Ngân)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'qr' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-qr" type="button">
                <i class="fa-solid fa-qrcode me-1"></i> 7. Quản Lý & Bảo Mật {{ count($tables) }} Mã QR Bàn
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'wifi' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-wifi" type="button" style="background: linear-gradient(135deg, #0F766E 0%, #0D9488 100%); color: #CCFBF1; border: 1px solid #14B8A6;">
                <i class="fa-solid fa-wifi me-1 text-info"></i> 📶 10. Quản Lý Mã QR Wi-Fi Internet ({{ count($wifiNetworks ?? []) }} Modem)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'revenue' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-revenue" type="button">
                <i class="fa-solid fa-file-invoice-dollar me-1 text-warning"></i> 8. Quản Lý Doanh Thu & Hóa Đơn ({{ count($paidBills ?? []) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'customers' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-customers" type="button">
                <i class="fa-solid fa-crown me-1 text-warning"></i> 9. Khách Hàng VIP & Điểm Thưởng ({{ count($customers ?? []) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'expenses' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-expenses" type="button" style="background: linear-gradient(135deg, #10281A 0%, #2D6A3E 100%); color: #FEF08A; border: 1.5px solid #D4A359;">
                <i class="fa-solid fa-microphone-lines me-1 text-warning"></i> 🎙️ 11. Nhật Ký Chi Phí Hàng Ngày (Giọng Nói)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'bestselling' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-bestselling" type="button" style="background: linear-gradient(135deg, #7F1D1D 0%, #9E2A2B 100%); color: #FEF3C7; border: 1.5px solid #F59E0B;">
                <i class="fa-solid fa-fire me-1 text-warning"></i> 🔥 12. Thống Kê Món Ăn Bán Chạy (Best-Selling)
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: OVERVIEW -->
        <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }}" id="tab-overview">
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

                        <div id="res-action-banner" class="d-none mb-3"></div>
                <div class="table-responsive">
                            <table class="table table-hover align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Mã Phiếu</th>
                                        <th>Khách Hàng</th>
                                        <th>Ngày & Giờ Hẹn</th>
                                        <th>Số Khách & Khu Vực</th>
                                        <th>Tiền Cọc</th>
                                        <th>Trạng Thái</th>
                                        <th class="text-end">Thao Tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($reservations->take(10) as $r)
                                        <tr class="reservation-row-{{ $r->id }}">
                                            <td class="fw-bold text-danger">{{ $r->reservation_code }}</td>
                                            <td>
                                                <div class="fw-bold">{{ $r->customer_name }}</div>
                                                <a href="javascript:void(0)" onclick='openCustomerContactModal({{ json_encode($r->customer_name) }}, "{{ $r->customer_phone }}", @json($r))' class="btn btn-xs btn-outline-primary fw-bold text-decoration-none py-0 px-2" title="Bấm để chọn gửi tin nhắn Zalo hoặc WhatsApp"><i class="fa-solid fa-phone me-1"></i>{{ $r->customer_phone }}</a>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $r->reservation_time }}</div>
                                                <div class="text-muted">{{ $r->reservation_date }}</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-dark">{{ $r->guest_count }} khách</span>
                                                <span class="badge {{ $r->preferred_zone === 'beach' ? 'bg-warning text-dark' : 'bg-success' }}">
                                                    {{ $r->preferred_zone === 'beach' ? '🏖️ Bãi Cát' : ($r->preferred_zone === 'indoor' ? '🏠 Trong Nhà' : 'Bất kỳ') }}
                                                </span>
                                                @if($r->special_request)
                                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">💬 {{ $r->special_request }}</div>
                                                @endif
                                            </td>
                                            <td class="reservation-deposit-cell-{{ $r->id }}">
                                                @if(!empty($r->deposit_required))
                                                    @php
                                                        $depAdults = (int) ($r->adults ?? $r->guest_count ?? 1);
                                                        $depUnit = (float) ($r->deposit_unit_amount ?? 0);
                                                        $depDetail = $depUnit > 0 ? " ({$depAdults} NL × " . number_format($depUnit, 0, ',', '.') . "đ)" : '';
                                                    @endphp
                                                    @if(($r->deposit_status ?? '') === 'paid')
                                                        <span class="badge bg-success-subtle text-success border border-success fw-bold p-1 d-block mb-1">
                                                            <i class="fa-solid fa-check-circle me-1"></i> Đã cọc: {{ number_format((float)$r->deposit_amount, 0, ',', '.') }}đ{{ $depDetail }}
                                                        </span>
                                                        @if(!empty($r->deposit_reason))
                                                            <small class="d-block text-primary fw-semibold" style="font-size: 10px;">🎉 {{ $r->deposit_reason }}</small>
                                                        @endif
                                                        <small class="text-muted" style="font-size: 10px;">{{ $r->deposit_paid_at ? date('H:i d/m', strtotime((string)$r->deposit_paid_at)) : 'Đã thanh toán' }}</small>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning fw-bold p-1 d-block mb-1">
                                                            <i class="fa-solid fa-clock me-1"></i> Chờ cọc: {{ number_format((float)$r->deposit_amount, 0, ',', '.') }}đ{{ $depDetail }}
                                                        </span>
                                                        @if(!empty($r->deposit_reason))
                                                            <small class="d-block text-primary fw-semibold mb-1" style="font-size: 10px;">🎉 {{ $r->deposit_reason }}</small>
                                                        @endif
                                                        <button type="button" class="btn btn-sm btn-success py-0 px-2 fw-bold text-nowrap btn-confirm-deposit-{{ $r->id }}" style="font-size: 11px;" onclick="confirmReservationDeposit({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                                            <i class="fa-solid fa-check me-1"></i> Xác Nhận Cọc
                                                        </button>
                                                    @endif
                                                @else
                                                    <span class="badge bg-light text-muted border">Miễn cọc</span>
                                                @endif
                                            </td>
                                            <td>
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
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    @if(!empty($r->deposit_required) && ($r->deposit_status ?? '') !== 'paid')
                                                        <button type="button" class="btn btn-sm btn-success py-0 px-2 fw-bold btn-confirm-deposit-{{ $r->id }}" title="Xác nhận đã nhận tiền cọc" onclick="confirmReservationDeposit({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                                            <i class="fa-solid fa-check"></i>
                                                        </button>
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" title="Xóa vĩnh viễn phiếu đặt bàn này" onclick="deleteReservationRow({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">Chưa có phiếu đặt bàn giữ chỗ nào.</td>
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

        <!-- TAB 2: WEBSITE CMS EDITOR -->
        <div class="tab-pane fade {{ $activeTab === 'cms' ? 'show active' : '' }}" id="tab-cms">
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
                                        <input type="text" class="form-control form-control-sm cms-setting-input" data-key="wifi_password" value="{{ $cms['wifi_password'] ?? '' }}" placeholder="Để trống nếu không đổi">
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
            </div>
        </div>

        <!-- TAB: SUNSET HAPPY HOUR & SUNSET BEACH DEPOSIT DEDICATED STATION -->
        <div class="tab-pane fade {{ $activeTab === 'happyhour' ? 'show active' : '' }}" id="tab-happyhour">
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

                        <!-- 2. EVENT DEPOSIT CONFIGURATION (AG-025) -->
                        <div class="p-3 p-md-4 rounded-4 border shadow-sm" style="background: #F0FDF4; border-color: #86EFAC !important;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <h5 class="fw-bold text-dark mb-0">
                                    <i class="fa-solid fa-calendar-check text-success me-2"></i>2. Chính Sách Cọc Theo Sự Kiện (Event Deposit)
                                </h5>
                                <span class="badge bg-success px-3 py-2">
                                    ✅ Ngày thường KHÔNG cọc
                                </span>
                            </div>
                            <p class="small text-muted mb-3">
                                Ngày thường miễn cọc 100% ở mọi khu vực. Chỉ các ngày &amp; khung giờ thuộc danh sách sự kiện đang bật dưới đây mới yêu cầu cọc theo số <strong>người lớn</strong> (trẻ em dưới số tuổi quy định miễn cọc).
                            </p>

                            <input type="hidden" class="cms-setting-input" data-key="deposit_enabled" value="0">
                            <textarea class="d-none cms-setting-input" id="depositEventsJsonInput" data-key="deposit_events_json">{{ $cms['deposit_events_json'] ?? \App\Services\Bamboo\EventDepositService::defaultEventsJson() }}</textarea>

                            <div id="eventDepositList" class="d-flex flex-column gap-2 mb-3"></div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success fw-bold" onclick="addDepositEventRow()">
                                    <i class="fa-solid fa-plus me-1"></i> Thêm Sự Kiện Cọc
                                </button>
                                <small class="text-muted">Nhấn nút <strong>Lưu Tất Cả Cài Đặt</strong> sau khi chỉnh sửa để áp dụng ngay.</small>
                            </div>
                        </div>

                        <script>
                        (function() {
                            const hiddenEl = document.getElementById('depositEventsJsonInput');
                            const listEl = document.getElementById('eventDepositList');
                            if (!hiddenEl || !listEl) return;

                            let events = [];
                            try {
                                const parsed = JSON.parse(hiddenEl.value || '[]');
                                if (Array.isArray(parsed)) events = parsed;
                            } catch (e) {
                                events = [];
                            }

                            function syncHidden() {
                                hiddenEl.value = JSON.stringify(events);
                            }

                            function renderEvents() {
                                if (!events.length) {
                                    listEl.innerHTML = '<div class="alert alert-light border small text-muted mb-0">Chưa có sự kiện nào — mọi ngày đều miễn cọc 100%.</div>';
                                    syncHidden();
                                    return;
                                }
                                listEl.innerHTML = events.map((ev, idx) => `
                                    <div class="card border shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" ${ev.enabled !== false ? 'checked' : ''} onchange="updateDepositEventField(${idx}, 'enabled', this.checked)">
                                                    <label class="form-check-label small fw-bold">${ev.enabled !== false ? 'Đang bật' : 'Đang tắt'}</label>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeDepositEventRow(${idx})">
                                                    <i class="fa-solid fa-trash-can me-1"></i>Xóa
                                                </button>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-bold mb-1">Tên sự kiện</label>
                                                    <input type="text" class="form-control form-control-sm" value="${String(ev.name || '').replace(/"/g, '&quot;')}" oninput="updateDepositEventField(${idx}, 'name', this.value)">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-bold mb-1">Cọc / người lớn (VNĐ)</label>
                                                    <input type="number" class="form-control form-control-sm" step="50000" min="0" value="${Number(ev.amount_per_adult || 0)}" oninput="updateDepositEventField(${idx}, 'amount_per_adult', Number(this.value || 0))">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-bold mb-1">Trẻ em miễn dưới (tuổi)</label>
                                                    <input type="number" class="form-control form-control-sm" min="0" max="18" value="${Number(ev.free_kids_under_age ?? 12)}" oninput="updateDepositEventField(${idx}, 'free_kids_under_age', Number(this.value || 0))">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-bold mb-1">Các ngày áp dụng (YYYY-MM-DD, cách nhau dấu phẩy)</label>
                                                    <input type="text" class="form-control form-control-sm font-monospace" value="${Array.isArray(ev.dates) ? ev.dates.join(', ') : ''}" oninput="updateDepositEventDates(${idx}, this.value)">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-bold mb-1">Từ giờ (HH:MM)</label>
                                                    <input type="text" class="form-control form-control-sm" value="${String(ev.time_start || '17:00').replace(/"/g, '&quot;')}" oninput="updateDepositEventField(${idx}, 'time_start', this.value)">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-bold mb-1">Đến giờ (HH:MM)</label>
                                                    <input type="text" class="form-control form-control-sm" value="${String(ev.time_end || '22:00').replace(/"/g, '&quot;')}" oninput="updateDepositEventField(${idx}, 'time_end', this.value)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                `).join('');
                                syncHidden();
                            }

                            window.updateDepositEventField = function(idx, key, val) {
                                if (!events[idx]) return;
                                events[idx][key] = val;
                                if (key === 'enabled') renderEvents(); else syncHidden();
                            };
                            window.updateDepositEventDates = function(idx, val) {
                                if (!events[idx]) return;
                                events[idx].dates = String(val || '').split(/[\s,;]+/).map(s => s.trim()).filter(Boolean);
                                syncHidden();
                            };
                            window.addDepositEventRow = function() {
                                events.push({
                                    name: 'Sự kiện mới',
                                    dates: [],
                                    time_start: '17:00',
                                    time_end: '22:00',
                                    amount_per_adult: 500000,
                                    free_kids_under_age: 12,
                                    enabled: true
                                });
                                renderEvents();
                            };
                            window.removeDepositEventRow = function(idx) {
                                events.splice(idx, 1);
                                renderEvents();
                            };

                            renderEvents();
                        })();
                        </script>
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

        <!-- TAB 3: RESTAURANT PHOTO GALLERY MANAGER -->
        <div class="tab-pane fade {{ $activeTab === 'gallery' ? 'show active' : '' }}" id="tab-gallery">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-0"><i class="fa-solid fa-images text-success me-2"></i>Quản Lý Hình Ảnh Thực Tế Nhà Hàng (Tránh Khách Hàng Nhầm Lẫn)</h4>
                        <small class="text-muted">Đăng tải hình ảnh thực tế Mặt tiền Bamboo, Khu Nhà Tre Đèn Lồng, Khu Bãi Cát Ông Lang & Bếp Nướng Củi lên trang chủ (`/`).</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <label class="btn btn-outline-success fw-bold mb-0" style="cursor: pointer;">
                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Tải Ảnh Từ Máy Tính / Điện Thoại
                            <input type="file" id="galleryUploadFileInput" accept="image/*" class="d-none" onchange="handleNewGalleryFileUpload(this)">
                        </label>
                        <button type="button" class="btn btn-outline-dark fw-bold" onclick="addEmptyGalleryCard()">
                            <i class="fa-solid fa-plus me-1"></i> Thêm Khung Ảnh Bằng Link
                        </button>
                        <button type="button" class="btn btn-success fw-bold" onclick="saveGalleryItems()">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thư Viện Ảnh
                        </button>
                    </div>
                </div>

                <div class="row g-3" id="cmsGalleryGrid">
                    @foreach($galleryItems ?? [] as $idx => $gItem)
                        <div class="col-md-6 col-xl-4 cms-gallery-item-col">
                            <div class="border rounded-4 p-3 bg-light-subtle h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="position-relative rounded-3 overflow-hidden mb-2 bg-dark" style="height: 185px;">
                                        <img src="{{ $gItem['image_url'] ?? '/images/bamboo/hero-bg.jpg' }}" class="w-100 h-100 gallery-preview-img" style="object-fit: cover;" onerror="this.src='/images/bamboo/hero-bg.jpg'">
                                        <label class="badge bg-dark bg-opacity-75 text-warning position-absolute bottom-0 end-0 m-2 px-2 py-1" style="cursor: pointer;">
                                            <i class="fa-solid fa-camera me-1"></i> Đổi ảnh
                                            <input type="file" accept="image/*" class="d-none" onchange="uploadPhotoForCard(this)">
                                        </label>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Đường dẫn ảnh (`image_url`)</label>
                                        <input type="text" class="form-control form-control-sm gal-input-url" value="{{ $gItem['image_url'] ?? '' }}" oninput="this.closest('.cms-gallery-item-col').querySelector('.gallery-preview-img').src = this.value">
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Anh - Mặc định)</label>
                                            <input type="text" class="form-control form-control-sm gal-input-tag-en" value="{{ $gItem['tag_en'] ?? '🎋 Bamboo Space' }}">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Việt)</label>
                                            <input type="text" class="form-control form-control-sm gal-input-tag-vi" value="{{ $gItem['tag_vi'] ?? '🎋 Không gian Bamboo' }}">
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Anh - Mặc định)</label>
                                        <input type="text" class="form-control form-control-sm gal-input-title-en" value="{{ $gItem['title_en'] ?? '' }}">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Việt)</label>
                                        <input type="text" class="form-control form-control-sm gal-input-title-vi" value="{{ $gItem['title_vi'] ?? '' }}">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Anh)</label>
                                        <textarea class="form-control form-control-sm gal-input-desc-en" rows="2">{{ $gItem['desc_en'] ?? '' }}</textarea>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Việt)</label>
                                        <textarea class="form-control form-control-sm gal-input-desc-vi" rows="2">{{ $gItem['desc_vi'] ?? '' }}</textarea>
                                    </div>
                                </div>
                                <div class="text-end pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.cms-gallery-item-col').remove()">
                                        <i class="fa-solid fa-trash me-1"></i> Xóa ảnh này
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="text-end mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-success btn-lg fw-bold" onclick="saveGalleryItems()">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Lưu Toàn Bộ Hình Ảnh Không Gian Nhà Hàng
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB 4: RICH MENU & DISH DETAILS MANAGER -->
        <div class="tab-pane fade {{ $activeTab === 'menu' ? 'show active' : '' }}" id="tab-menu">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h4 class="fw-bold mb-0"><i class="fa-solid fa-utensils text-danger me-2"></i>Quản Lý Thực Đơn & Tình Trạng Món Ăn</h4>
                        <small class="text-muted">Chỉnh sửa tên song ngữ, giá bán, mã gõ tắt tốc ký, trạm in Bếp/Bar, thành phần nguyên liệu và cập nhật Còn món / Tạm hết món trực tiếp 1-chạm.</small>
                    </div>
                    <div class="d-flex gap-2">
                        <input type="text" id="cmsMenuSearch" class="form-control" placeholder="Tìm tên món hoặc mã gõ tắt..." oninput="applyCmsMenuFilters()">
                        <button type="button" class="btn btn-danger fw-bold text-nowrap" onclick="openDishEditorModal(null)">
                            <i class="fa-solid fa-plus me-1"></i> Thêm Món Mới
                        </button>
                    </div>
                </div>

                <!-- PANEL QUẢN TRỊ GHI CHÚ BẾP/BAR 1-CHẠM, TỐC KÝ & CẢNH BÁO THỜI GIAN CHỜ MÓN -->
                <div class="p-3 mb-3 rounded-4 border shadow-sm" style="background: linear-gradient(135deg, #fffbeb 0%, #fff7ed 100%); border-color: #fdba74 !important;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom border-warning-subtle">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="fa-solid fa-bolt text-danger me-1"></i>Cấu Hình Ghi Chú Bếp/Bar 1-Chạm, Gõ Tắt Tốc Ký & Cảnh Báo Khách Chờ Lâu (POS & KDS)
                            </h6>
                            <small class="text-muted">Quản trị viên tùy chỉnh các thẻ ghi chú nhanh hiển thị dưới từng món trên POS/Mobile và ngưỡng thời gian đổi màu báo động bàn chờ lâu.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-danger fw-bold px-3 shadow-sm" onclick="savePosQuickModifiersAndWaitConfig()">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Cấu Hình Ghi Chú & Cảnh Báo Chờ
                        </button>
                    </div>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-danger mb-1">
                                🔥 Bộ Nút Ghi Chú 1-Chạm Trạm Bếp Nóng <span class="text-muted fw-normal">(Cách nhau bằng dấu phẩy)</span>
                            </label>
                            <input type="text" id="cmsQuickModKitchen" class="form-control form-control-sm fw-semibold"
                                value="{{ $cms['quick_modifiers_kitchen'] ?? 'Ít cay, Không cay, Không hành, Không tỏi, Nướng kỹ, Chín kỹ, Làm gấp / Ra trước, Để sốt riêng' }}"
                                placeholder="VD: Ít cay, Không cay, Không hành, Không tỏi, Nướng kỹ, Làm gấp">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-success mb-1">
                                🍹 Bộ Nút Ghi Chú 1-Chạm Trạm Quầy Bar <span class="text-muted fw-normal">(Cách nhau bằng dấu phẩy)</span>
                            </label>
                            <input type="text" id="cmsQuickModBar" class="form-control form-control-sm fw-semibold"
                                value="{{ $cms['quick_modifiers_bar'] ?? 'Ướp lạnh sâu, Ít đá, Không đá, Đá để riêng, Ít ngọt, Không đường, Thêm chanh' }}"
                                placeholder="VD: Ướp lạnh sâu, Ít đá, Không đá, Ít ngọt">
                        </div>
                        <div class="col-6 col-md-1">
                            <label class="form-label small fw-bold text-warning-emphasis mb-1" title="Bàn mở quá số phút này sẽ đổi sang màu Cam cảnh báo">
                                ⚠️ Cảnh báo (Phút)
                            </label>
                            <input type="number" id="cmsWaitWarnMinutes" class="form-control form-control-sm fw-bold text-center border-warning"
                                min="3" max="180" value="{{ $cms['wait_warning_minutes'] ?? 15 }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold text-danger mb-1" title="Bàn mở quá số phút này sẽ nhấp nháy Đỏ báo động khẩn cấp">
                                🚨 Báo động Đỏ (Phút)
                            </label>
                            <input type="number" id="cmsWaitOverdueMinutes" class="form-control form-control-sm fw-bold text-center border-danger text-danger"
                                min="5" max="240" value="{{ $cms['wait_overdue_minutes'] ?? 25 }}">
                        </div>
                    </div>
                </div>

                <!-- BỘ LỌC NHANH TÌNH TRẠNG CÒN MÓN / HẾT MÓN -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-2 bg-light rounded-3 border">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="small fw-bold text-secondary me-1"><i class="fa-solid fa-filter me-1"></i>Xem theo tình trạng:</span>
                        <button type="button" class="btn btn-sm btn-dark fw-bold dish-filter-btn active" id="btnFilterDishAll" onclick="filterDishStockStatus('all')">
                            Tất cả món (<span id="countDishAll">{{ count($menus) }}</span>)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success fw-bold dish-filter-btn" id="btnFilterDishAvailable" onclick="filterDishStockStatus('available')">
                            🟢 Đang phục vụ / Còn món (<span id="countDishAvailable">{{ $menus->where('is_sold_out', 0)->count() }}</span>)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold dish-filter-btn" id="btnFilterDishSoldOut" onclick="filterDishStockStatus('soldout')">
                            🔴 Tạm hết món (<span id="countDishSoldOut">{{ $menus->where('is_sold_out', 1)->count() }}</span>)
                        </button>
                    </div>
                    <div class="small text-muted fst-italic">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>Nhấp trực tiếp nút trạng thái của từng món để chuyển đổi Còn món / Tạm hết ngay lập tức.
                    </div>
                </div>

                <div id="res-action-banner" class="d-none mb-3"></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small" id="cmsMenuTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Ảnh</th>
                                <th>Tên Món (VI / EN)</th>
                                <th>Nhóm & Trạm In</th>
                                <th>Giá Bán</th>
                                <th>Thành Phần Nguyên Liệu & Khẩu Phần</th>
                                <th>Tình Trạng Phục Vụ</th>
                                <th class="text-end">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($menus as $m)
                                @php
                                    $catObj = $categories->firstWhere('category_id', $m->category_id);
                                @endphp
                                <tr class="cms-menu-row" id="dish-row-{{ $m->menu_id }}" data-sold-out="{{ !empty($m->is_sold_out) ? '1' : '0' }}" data-search="{{ strtolower(($m->menu_name_vi ?? '') . ' ' . $m->menu_name . ' ' . ($m->ingredients_vi ?? '') . ' ' . ($m->shorthand_aliases ?? '')) }}">
                                    <td>
                                        <div class="position-relative d-inline-block">
                                            <img src="{{ $m->image_url ?: '/images/bamboo/bamboo-logo.png' }}" id="dish-thumb-{{ $m->menu_id }}" class="dish-thumb" alt="{{ $m->menu_name }}" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                                            <label class="badge bg-dark bg-opacity-75 text-warning position-absolute bottom-0 end-0 m-0 px-1 py-1 rounded-circle shadow-sm" style="cursor: pointer; transform: translate(30%, 30%); font-size: 11px;" title="Tải ảnh mới nhanh cho món này">
                                                <i class="fa-solid fa-camera"></i>
                                                <input type="file" accept="image/*" class="d-none" onchange="quickUploadDishImage(this, {{ $m->menu_id }}, '{{ addslashes($m->menu_name_vi ?: $m->menu_name) }}')">
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark fs-6">{{ $m->menu_name_vi ?: $m->menu_name }}</div>
                                        <div class="text-muted fst-italic">{{ $m->menu_name }}</div>
                                        @if(!empty($m->shorthand_aliases))
                                            <div class="mt-1">
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" title="Mã gõ tắt tốc ký & Từ khóa đồng âm tìm kiếm nhanh trên POS">
                                                    <i class="fa-solid fa-keyboard me-1"></i>Gõ tắt: {{ $m->shorthand_aliases }}
                                                </span>
                                            </div>
                                        @endif
                                        @if($m->highlight_tag_vi)
                                            <span class="badge bg-warning-subtle text-dark border mt-1">{{ $m->highlight_tag_vi }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $catObj->name_vi ?? 'Khác' }}</div>
                                        @if(($m->printer_station ?: ($catObj->printer_station ?? 'kitchen')) === 'bar')
                                            <span class="badge bg-success-subtle text-success">🍹 Quầy Bar</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger">🔥 Bếp Nóng</span>
                                        @endif
                                    </td>
                                    <td class="fw-bold text-danger fs-6">
                                        {{ number_format((float)$m->menu_price, 0, ',', '.') }} ₫
                                    </td>
                                    <td style="max-width: 360px;">
                                        <div class="text-dark mb-1"><strong>Nguyên liệu:</strong> {{ $m->ingredients_vi ?: 'Chưa cập nhật' }}</div>
                                        <div class="text-muted">
                                            <i class="fa-regular fa-clock me-1"></i>{{ $m->prep_time_minutes ?: 15 }} phút •
                                            <i class="fa-solid fa-utensils ms-2 me-1"></i>{{ $m->serving_size_vi ?: '1 phần' }}
                                        </div>
                                    </td>
                                    <td id="dish-soldout-cell-{{ $m->menu_id }}">
                                        @if(!empty($m->is_sold_out))
                                            <button type="button" class="btn btn-sm btn-danger fw-bold text-nowrap rounded-pill px-3 shadow-sm" onclick="toggleCmsDishSoldOut({{ $m->menu_id }}, 0, '{{ addslashes($m->menu_name_vi ?: $m->menu_name) }}')" title="Nhấp để mở bán lại món này">
                                                <i class="fa-solid fa-circle-xmark me-1"></i> Tạm Hết Món
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-success fw-bold text-nowrap rounded-pill px-3" onclick="toggleCmsDishSoldOut({{ $m->menu_id }}, 1, '{{ addslashes($m->menu_name_vi ?: $m->menu_name) }}')" title="Nhấp để báo tạm hết món">
                                                <i class="fa-solid fa-circle-check text-success me-1"></i> Còn Món (Đang Bán)
                                            </button>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick='openDishEditorModal(@json($m))'>
                                            <i class="fa-solid fa-pen me-1"></i> Sửa Chi Tiết
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 5: TABLE RESERVATIONS MANAGER & EMAIL NOTIFICATION -->
        <div class="tab-pane fade {{ $activeTab === 'reservations' ? 'show active' : '' }}" id="tab-reservations">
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
                            <input type="password" id="smtpPassInput" class="form-control form-control-sm" value="" placeholder="Để trống nếu không đổi">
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

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div class="fw-bold text-dark fs-6">
                        <i class="fa-solid fa-list-check me-1 text-success"></i> Danh Sách Phiếu Đặt Bàn Giữ Chỗ ({{ count($reservations) }})
                    </div>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" onclick="deleteTestReservations()">
                            <i class="fa-solid fa-trash-arrow-up me-1"></i> Xóa Phiếu Đặt Bàn Thử Nghiệm (Test)
                        </button>
                    </div>
                </div>

                <div id="res-action-banner" class="d-none mb-3"></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle small">
                        <thead class="table-dark">
                            <tr>
                                <th>Mã Đặt Bàn</th>
                                <th>Thông Tin Khách</th>
                                <th>Ngày & Giờ Đến</th>
                                <th>Số Khách & Khu Vực</th>
                                <th>Ghi Chú & Trạng Thái Email</th>
                                <th>Xếp Vào Bàn (30 Bàn)</th>
                                <th>Trạng Thái</th>
                                <th>Tiền Cọc (Hoàng Hôn)</th>
                                <th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reservations as $r)
                                <tr class="reservation-row-{{ $r->id }}">
                                    <td class="fw-bold text-danger">{{ $r->reservation_code }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $r->customer_name }}</div>
                                        <div><a href="javascript:void(0)" onclick='openCustomerContactModal("{{ addslashes($r->customer_name) }}", "{{ $r->customer_phone }}", @json($r))' class="btn btn-sm btn-outline-primary fw-bold text-decoration-none py-1 px-2" title="Bấm để chọn gửi tin nhắn Zalo hoặc WhatsApp"><i class="fa-solid fa-phone me-1"></i>{{ $r->customer_phone }}</a></div>
                                        @if($r->customer_email)
                                            <div class="text-muted">{{ $r->customer_email }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold fs-6 text-primary">{{ $r->reservation_time }}</div>
                                        <div>{{ $r->reservation_date }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ $r->guest_count }} người</div>
                                        <span class="badge {{ $r->preferred_zone === 'beach' ? 'bg-warning text-dark' : 'bg-success' }}">
                                            {{ $r->preferred_zone === 'beach' ? '🏖️ Khu Bãi Cát' : ($r->preferred_zone === 'indoor' ? '🏠 Khu Trong Nhà' : 'Khu vực bất kỳ') }}
                                        </span>
                                    </td>
                                    <td style="max-width: 280px;">
                                        <div>{{ $r->special_request ?: '—' }}</div>
                                        <div id="res-email-box-{{ $r->id }}" class="mt-1">
                                            @if(!empty($r->email_notified_to) || !empty($r->email_status))
                                                <span class="badge bg-info-subtle text-dark border text-wrap text-start">
                                                    <i class="fa-solid fa-envelope-circle-check text-success me-1"></i>{{ $r->email_notified_to ? $r->email_notified_to . ' (' . ($r->email_status ?? 'sent') . ')' : $r->email_status }}
                                                </span>
                                            @endif
                                        </div>
                                        <div id="res-wa-badge-{{ $r->id }}" class="mt-1 {{ empty($r->whatsapp_opened_label) ? 'd-none' : '' }}">
                                            <span class="badge bg-success-subtle text-success border border-success" style="font-size: 11px;">
                                                <i class="fa-brands fa-whatsapp me-1"></i><span class="wa-opened-text">{{ $r->whatsapp_opened_label ?? '' }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <select id="res-table-{{ $r->id }}" class="form-select form-select-sm">
                                            <option value="">-- Chưa gán bàn --</option>
                                            <optgroup label="🏠 Khu Trong Nhà (Bàn 01-10)">
                                                @foreach($tables->where('zone_code', 'indoor') as $t)
                                                    <option value="{{ $t->id }}" {{ $r->assigned_table_id == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                                @endforeach
                                            </optgroup>
                                            <optgroup label="🏖️ Khu Bãi Cát (Bàn 11-30)">
                                                @foreach($tables->where('zone_code', 'beach') as $t)
                                                    <option value="{{ $t->id }}" {{ $r->assigned_table_id == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        </select>
                                    </td>
                                    <td>
                                        <select id="res-status-{{ $r->id }}" class="form-select form-select-sm fw-bold">
                                            <option value="pending" {{ $r->status === 'pending' ? 'selected' : '' }}>⏳ Chờ xác nhận</option>
                                            <option value="confirmed" {{ $r->status === 'confirmed' ? 'selected' : '' }}>✅ Đã giữ bàn</option>
                                            <option value="seated" {{ $r->status === 'seated' ? 'selected' : '' }}>🍽️ Khách đã vào bàn</option>
                                            <option value="completed" {{ $r->status === 'completed' ? 'selected' : '' }}>🌟 Đã dùng bữa xong</option>
                                            <option value="cancelled" {{ $r->status === 'cancelled' ? 'selected' : '' }}>❌ Đã hủy</option>
                                        </select>
                                        @if(!empty($r->thank_you_sent_at))
                                            <div class="mt-1">
                                                <span class="badge bg-success-subtle text-success border border-success" title="Đã gửi thư cảm ơn lúc {{ $r->thank_you_sent_at }}">
                                                    <i class="fa-solid fa-envelope-circle-check me-1"></i>Đã cảm ơn ({{ strtoupper($r->locale ?? 'VI') }})
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="reservation-deposit-cell-{{ $r->id }}">
                                        @if(!empty($r->deposit_required))
                                            @php
                                                $depAdults = (int) ($r->adults ?? $r->guest_count ?? 1);
                                                $depUnit = (float) ($r->deposit_unit_amount ?? 0);
                                                $depDetail = $depUnit > 0 ? " ({$depAdults} NL × " . number_format($depUnit, 0, ',', '.') . "đ)" : '';
                                            @endphp
                                            @if(($r->deposit_status ?? '') === 'paid')
                                                <span class="badge bg-success-subtle text-success border border-success fw-bold p-1 d-block mb-1">
                                                    <i class="fa-solid fa-check-circle me-1"></i> Đã cọc: {{ number_format((float)$r->deposit_amount, 0, ',', '.') }}đ{{ $depDetail }}
                                                </span>
                                                @if(!empty($r->deposit_reason))
                                                    <small class="d-block text-primary fw-semibold" style="font-size: 10px;">🎉 {{ $r->deposit_reason }}</small>
                                                @endif
                                                <small class="text-muted" style="font-size: 10px;">{{ $r->deposit_paid_at ? date('H:i d/m', strtotime((string)$r->deposit_paid_at)) : 'Đã thanh toán' }}</small>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning fw-bold p-1 d-block mb-1">
                                                    <i class="fa-solid fa-clock me-1"></i> Chờ cọc: {{ number_format((float)$r->deposit_amount, 0, ',', '.') }}đ{{ $depDetail }}
                                                </span>
                                                @if(!empty($r->deposit_reason))
                                                    <small class="d-block text-primary fw-semibold mb-1" style="font-size: 10px;">🎉 {{ $r->deposit_reason }}</small>
                                                @endif
                                                <button type="button" class="btn btn-sm btn-success py-0 px-2 fw-bold text-nowrap btn-confirm-deposit-{{ $r->id }}" style="font-size: 11px;" onclick="confirmReservationDeposit({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                                    <i class="fa-solid fa-check me-1"></i> Xác Nhận Cọc
                                                </button>
                                            @endif
                                        @else
                                            <span class="badge bg-light text-muted border">Miễn cọc</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $wa = is_array($r->whatsapp ?? null) ? $r->whatsapp : ['valid' => false, 'url' => null, 'error' => 'Số điện thoại không hợp lệ cho WhatsApp'];
                                        @endphp
                                        <div class="d-flex gap-1 flex-wrap align-items-center">
                                            <button type="button" class="btn btn-sm btn-success fw-bold" style="min-height: 44px;" onclick="updateReservationRow({{ $r->id }})" title="Lưu trạng thái và bàn">
                                                Lưu
                                            </button>
                                            <span id="res-wa-btn-wrap-{{ $r->id }}" class="d-inline-flex align-items-center">
                                                @if(!empty($wa['valid']) && !empty($wa['url']))
                                                    <a href="{{ $wa['url'] }}" target="_blank" rel="noopener" onclick="openWhatsAppConfirm({{ $r->id }})" class="btn btn-success fw-bold d-inline-flex align-items-center px-3" style="min-height: 44px; background:#25D366; border-color:#1EBE5D;" title="Mở WhatsApp với tin xác nhận soạn sẵn theo ngôn ngữ khách">
                                                        <i class="fa-brands fa-whatsapp me-1 fs-5"></i>Gửi xác nhận qua WhatsApp
                                                    </a>
                                                @else
                                                    <span class="badge bg-light text-danger border border-danger py-2 px-2">Số điện thoại không hợp lệ cho WhatsApp</span>
                                                @endif
                                            </span>
                                            @if(!empty($r->customer_email))
                                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" style="min-height: 44px;" title="Gửi lại email xác nhận đặt bàn tới {{ $r->customer_email }}" onclick="sendConfirmationEmailRow({{ $r->id }})">
                                                    <i class="fa-solid fa-envelope-circle-check me-1"></i>Gửi lại email xác nhận
                                                </button>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-info text-white fw-bold" onclick='openCustomerContactModal({{ json_encode($r->customer_name) }}, "{{ $r->customer_phone }}", @json($r))' title="Gửi tin nhắn Zalo / WhatsApp tự động">
                                                <i class="fa-solid fa-comment-dots me-1"></i>Nhắn tin
                                            </button>
                                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold" onclick='openThankYouModal(@json($r))' title="Gửi thư cảm ơn khách hàng bằng ngôn ngữ của họ">
                                                <i class="fa-solid fa-heart text-danger me-1"></i>Cảm ơn
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-primary" title="Gửi lại Email thông báo ban đầu cho phiếu này" onclick="resendReservationEmail({{ $r->id }})">
                                                <i class="fa-solid fa-paper-plane"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Xóa vĩnh viễn phiếu đặt bàn này" onclick="deleteReservationRow({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Chưa có khách đặt bàn trước.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 5: PRINTER MANAGEMENT (KITCHEN, BAR, CASHIER) -->
        <div class="tab-pane fade {{ $activeTab === 'printers' ? 'show active' : '' }}" id="tab-printers">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-0"><i class="fa-solid fa-print text-danger me-2"></i>Quản Lý Máy In & Phân Luồng Trạm In (Bếp Nóng / Quầy Bar / Thu Ngân)</h4>
                        <small class="text-muted">Cấu hình rõ ràng máy in nào đặt tại Bếp Nóng, máy in nào đặt tại Quầy Bar, máy in nào dùng cho Thu Ngân & máy POS cầm tay Sunmi.</small>
                    </div>
                    <button type="button" class="btn btn-danger fw-bold" onclick="openPrinterEditorModal(null)">
                        <i class="fa-solid fa-plus me-1"></i> Thêm Máy In Mới
                    </button>
                </div>

                <!-- Global Printer & Receipt Settings Card -->
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #F8FAFC; border: 1.5px solid #E2E8F0 !important;">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">
                                    <i class="fa-solid fa-sliders text-primary me-2"></i>Cấu Hình In Ấn Toàn Cục (Font Chữ, Kích Thước, Khổ Giấy & Ngôn Ngữ)
                                </h5>
                                <small class="text-muted">Áp dụng mặc định cho tất cả hóa đơn tạm tính, bill thanh toán và phiếu in trạm khi máy in không có cấu hình riêng.</small>
                            </div>
                            <button type="button" class="btn btn-primary fw-bold px-3" onclick="saveGlobalPrinterSettings()">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Cấu Hình Toàn Cục
                            </button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Font Chữ Mặc Định</label>
                                <select id="globalPrinterFont" class="form-select fw-semibold">
                                    <option value="arial" {{ ($cmsSettings['printer_font_family'] ?? 'arial') === 'arial' ? 'selected' : '' }}>Arial (Tiêu chuẩn không chân)</option>
                                    <option value="times" {{ ($cmsSettings['printer_font_family'] ?? '') === 'times' ? 'selected' : '' }}>Times New Roman (Có chân, sang trọng)</option>
                                    <option value="roboto" {{ ($cmsSettings['printer_font_family'] ?? '') === 'roboto' ? 'selected' : '' }}>Roboto (Hiện đại, nét mảnh)</option>
                                    <option value="monospace" {{ ($cmsSettings['printer_font_family'] ?? '') === 'monospace' ? 'selected' : '' }}>Courier New (Monospace, chuẩn POS)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Cỡ Chữ / Tỉ Lệ Thu Phóng</label>
                                <select id="globalPrinterSize" class="form-select fw-semibold">
                                    <option value="compact" {{ ($cmsSettings['printer_font_size'] ?? '') === 'compact' ? 'selected' : '' }}>Nhỏ gọn 90% (Tiết kiệm giấy bill dài)</option>
                                    <option value="standard" {{ ($cmsSettings['printer_font_size'] ?? 'standard') === 'standard' ? 'selected' : '' }}>Tiêu chuẩn 100% (Khuyên dùng)</option>
                                    <option value="large" {{ ($cmsSettings['printer_font_size'] ?? '') === 'large' ? 'selected' : '' }}>Lớn 110% (Chữ to, dễ đọc)</option>
                                    <option value="extralarge" {{ ($cmsSettings['printer_font_size'] ?? '') === 'extralarge' ? 'selected' : '' }}>Rất lớn 125% (Rõ ràng ban đêm/người lớn tuổi)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Khổ Giấy Nhiệt Mặc Định</label>
                                <select id="globalPrinterPaper" class="form-select fw-semibold">
                                    <option value="80mm" {{ ($cmsSettings['printer_paper_width'] ?? '80mm') === '80mm' ? 'selected' : '' }}>Khổ lớn 80mm (Chuẩn Nhà hàng/Thu ngân)</option>
                                    <option value="58mm" {{ ($cmsSettings['printer_paper_width'] ?? '') === '58mm' ? 'selected' : '' }}>Khổ nhỏ 58mm (Cầm tay Sunmi/Mini)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Ngôn Ngữ Bill Mặc Định</label>
                                <select id="globalPrinterLang" class="form-select fw-semibold">
                                    <option value="vi" {{ ($cmsSettings['printer_default_lang'] ?? 'vi') === 'vi' ? 'selected' : '' }}>🇻🇳 Tiếng Việt</option>
                                    <option value="en" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'en' ? 'selected' : '' }}>🇬🇧 English (Tiếng Anh)</option>
                                    <option value="ru" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'ru' ? 'selected' : '' }}>🇷🇺 Русский (Tiếng Nga)</option>
                                    <option value="ko" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'ko' ? 'selected' : '' }}>🇰🇷 한국어 (Tiếng Hàn)</option>
                                    <option value="ja" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'ja' ? 'selected' : '' }}>🇯🇵 日本語 (Tiếng Nhật)</option>
                                    <option value="zh" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'zh' ? 'selected' : '' }}>🇨🇳 中文 (Tiếng Trung)</option>
                                    <option value="de" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'de' ? 'selected' : '' }}>🇩🇪 Deutsch (Tiếng Đức)</option>
                                    <option value="fr" {{ ($cmsSettings['printer_default_lang'] ?? '') === 'fr' ? 'selected' : '' }}>🇫🇷 Français (Tiếng Pháp)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Visual Station Routing Summary Cards -->
                @php
                    $kitchenPrinterActive = ($printers ?? collect())->where('station', 'kitchen')->where('is_enabled', 1)->sortByDesc('is_default')->first();
                    $barPrinterActive     = ($printers ?? collect())->where('station', 'bar')->where('is_enabled', 1)->sortByDesc('is_default')->first();
                    $cashierPrinterActive = ($printers ?? collect())->where('station', 'cashier')->where('is_enabled', 1)->sortByDesc('is_default')->first();
                @endphp
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border-2 border h-100" style="background: #FFF5F5; border-color: #FCA5A5 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-danger px-3 py-1">🔥 TRẠM 1: BẾP NÓNG (KITCHEN)</span>
                                <span class="badge bg-dark">Tự động tách phiếu</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">
                                {{ $kitchenPrinterActive->name ?? 'Chưa gán máy in Bếp' }}
                            </h6>
                            <div class="small text-muted mb-2">
                                <strong>Món tự động in tại đây:</strong> Nhóm <em>Món Khai Vị (Starters)</em> & <em>Hải Sản Phú Quốc (Seafood)</em>.
                            </div>
                            @if($kitchenPrinterActive)
                                <div class="small bg-white p-2 rounded border">
                                    <div><i class="fa-solid fa-network-wired text-danger me-1"></i> Kết nối: <strong>{{ strtoupper($kitchenPrinterActive->connection_type) }}</strong> ({{ $kitchenPrinterActive->ip_address ? $kitchenPrinterActive->ip_address.':'.$kitchenPrinterActive->port : 'USB/Trình duyệt' }})</div>
                                    <div><i class="fa-solid fa-scroll text-secondary me-1"></i> Khổ giấy: <strong>{{ $kitchenPrinterActive->paper_width }}</strong> • Số liên: <strong>{{ $kitchenPrinterActive->copies }} liên</strong></div>
                                    <div class="text-muted mt-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $kitchenPrinterActive->location_note }}</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border-2 border h-100" style="background: #F0FDF4; border-color: #86EFAC !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-success px-3 py-1">🍹 TRẠM 2: QUẦY BAR & PHA CHẾ</span>
                                <span class="badge bg-dark">Tự động tách phiếu</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">
                                {{ $barPrinterActive->name ?? 'Chưa gán máy in Quầy Bar' }}
                            </h6>
                            <div class="small text-muted mb-2">
                                <strong>Món tự động in tại đây:</strong> Nhóm <em>Đồ Uống & Bia (Drinks)</em> & <em>Nước Ép Trái Cây (Fresh Juice)</em>.
                            </div>
                            @if($barPrinterActive)
                                <div class="small bg-white p-2 rounded border">
                                    <div><i class="fa-solid fa-network-wired text-success me-1"></i> Kết nối: <strong>{{ strtoupper($barPrinterActive->connection_type) }}</strong> ({{ $barPrinterActive->ip_address ? $barPrinterActive->ip_address.':'.$barPrinterActive->port : 'USB/Trình duyệt' }})</div>
                                    <div><i class="fa-solid fa-scroll text-secondary me-1"></i> Khổ giấy: <strong>{{ $barPrinterActive->paper_width }}</strong> • Số liên: <strong>{{ $barPrinterActive->copies }} liên</strong></div>
                                    <div class="text-muted mt-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $barPrinterActive->location_note }}</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border-2 border h-100" style="background: #EFF6FF; border-color: #93C5FD !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary px-3 py-1">🧾 TRẠM 3: QUẦY THU NGÂN & POS</span>
                                <span class="badge bg-dark">In Bill & VietQR</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">
                                {{ $cashierPrinterActive->name ?? 'Chưa gán máy in Thu Ngân' }}
                            </h6>
                            <div class="small text-muted mb-2">
                                <strong>Phiếu in tại đây:</strong> <em>Phiếu tạm tính kiểm món</em> & <em>Hóa đơn thanh toán chính thức (có mã VietQR)</em>.
                            </div>
                            @if($cashierPrinterActive)
                                <div class="small bg-white p-2 rounded border">
                                    <div><i class="fa-solid fa-network-wired text-primary me-1"></i> Kết nối: <strong>{{ strtoupper($cashierPrinterActive->connection_type) }}</strong> ({{ $cashierPrinterActive->ip_address ? $cashierPrinterActive->ip_address.':'.$cashierPrinterActive->port : 'USB/Trình duyệt' }})</div>
                                    <div><i class="fa-solid fa-scroll text-secondary me-1"></i> Khổ giấy: <strong>{{ $cashierPrinterActive->paper_width }}</strong> • Số liên: <strong>{{ $cashierPrinterActive->copies }} liên</strong></div>
                                    <div class="text-muted mt-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $cashierPrinterActive->location_note }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Detailed Printers Table -->
                <div id="res-action-banner" class="d-none mb-3"></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle small">
                        <thead class="table-dark">
                            <tr>
                                <th>Tên Máy In</th>
                                <th>Trạm Phụ Trách (Bếp / Bar / Thu Ngân)</th>
                                <th>Kiểu Kết Nối & Địa Chỉ IP</th>
                                <th>Khổ Giấy & Số Liên</th>
                                <th>Vị Trí Lắp Đặt & Trạng Thái</th>
                                <th class="text-end">Thao Tác & In Thử</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($printers ?? [] as $prt)
                                <tr id="printer-row-{{ $prt->id }}">
                                    <td>
                                        <div class="fw-bold fs-6 text-dark">{{ $prt->name }}</div>
                                        @if($prt->is_default)
                                            <span class="badge bg-warning text-dark">⭐ Máy in chính của trạm</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($prt->station === 'kitchen')
                                            <span class="badge bg-danger px-2 py-1">🔥 Bếp Nóng (Kitchen)</span>
                                        @elseif($prt->station === 'bar')
                                            <span class="badge bg-success px-2 py-1">🍹 Quầy Bar & Đồ Uống</span>
                                        @else
                                            <span class="badge bg-primary px-2 py-1">🧾 Thu Ngân / Hóa Đơn POS</span>
                                        @endif
                                        <div class="text-muted mt-1" style="font-size: 0.75rem;">{{ $prt->categories_summary }}</div>
                                    </td>
                                    <td>
                                        @if($prt->connection_type === 'lan')
                                            <div class="fw-bold text-primary"><i class="fa-solid fa-wifi me-1"></i>Mạng LAN / Wi-Fi (ESC/POS)</div>
                                            <div>IP: <code>{{ $prt->ip_address ?: 'Chưa nhập IP' }}:{{ $prt->port ?: 9100 }}</code></div>
                                        @elseif($prt->connection_type === 'bluetooth_rawbt')
                                            <div class="fw-bold text-success"><i class="fa-brands fa-android me-1"></i>Máy POS Sunmi / Bluetooth (RawBT)</div>
                                            <div class="text-muted">In 1 chạm từ Android/Sunmi</div>
                                        @else
                                            <div class="fw-bold text-dark"><i class="fa-brands fa-usb me-1"></i>Cáp USB / In qua Trình Duyệt</div>
                                            <div>{{ $prt->ip_address ? 'IP phụ: '.$prt->ip_address : 'Kết nối trực tiếp máy tính' }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1 mb-1">
                                            <span class="badge bg-dark">{{ $prt->paper_width }}</span>
                                            <span class="badge bg-secondary">{{ strtoupper($prt->font_family ?? 'ARIAL') }}</span>
                                            <span class="badge bg-info text-dark">{{ strtoupper($prt->font_size ?? 'STANDARD') }}</span>
                                        </div>
                                        <div class="mt-1">Số liên: <strong>{{ $prt->copies }} liên/lần</strong> • Ngôn ngữ: <strong>{{ strtoupper($prt->default_language ?? 'VI') }}</strong></div>
                                        <div class="text-muted">{{ $prt->auto_print ? '⚡ Tự động in: BẬT' : 'Thủ công' }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><i class="fa-solid fa-location-dot text-danger me-1"></i>{{ $prt->location_note ?: 'Chưa ghi chú vị trí' }}</div>
                                        <div class="mt-1">
                                            @if($prt->is_enabled)
                                                <span class="badge bg-success-subtle text-success border">● Đang hoạt động</span>
                                            @else
                                                <span class="badge bg-secondary">○ Đang tạm tắt</span>
                                            @endif
                                            @if($prt->last_status)
                                                <small class="text-muted d-block mt-1">{{ $prt->last_status }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex flex-wrap gap-1 justify-content-end">
                                            <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="testPrinterTicket({{ $prt->id }})">
                                                <i class="fa-solid fa-print me-1"></i> In Thử
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick='openPrinterEditorModal(@json($prt))'>
                                                <i class="fa-solid fa-pen me-1"></i> Sửa
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePrinterConfig({{ $prt->id }})">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Chưa có máy in nào được cấu hình.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

                <!-- TAB 7: TABLE QR MANAGEMENT & SECURITY STUDIO -->
        <div class="tab-pane fade {{ $activeTab === 'qr' ? 'show active' : '' }}" id="tab-qr">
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

        <!-- TAB 8: REVENUE & PAID INVOICES MANAGEMENT -->
        <div class="tab-pane fade {{ $activeTab === 'revenue' ? 'show active' : '' }}" id="tab-revenue">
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
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="p-3 rounded-4 bg-warning bg-opacity-10 border border-warning h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-dark">DỮ LIỆU TEST HÔM NAY</span>
                                <span class="badge bg-warning text-dark">Thử Nghiệm</span>
                            </div>
                            <div class="fs-3 fw-bold text-secondary mt-2">{{ number_format($stats['today_test_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                            <div class="small text-muted mt-1"><i class="fa-solid fa-vial me-1 text-warning"></i>{{ $stats['today_test_orders'] ?? 0 }} đơn test (không cộng vào doanh thu)</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="p-3 rounded-4 bg-light border h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-muted">TỔNG DOANH THU THỰC TẾ</span>
                                <span class="badge bg-dark">Lũy Kế</span>
                            </div>
                            <div class="fs-4 fw-bold text-dark mt-2">{{ number_format($stats['all_real_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                            <div class="small text-muted mt-1">Toàn bộ doanh thu khách thật từ trước đến nay</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="p-3 rounded-4 bg-light border h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-muted">TỔNG DỮ LIỆU TEST CẦN DỌN</span>
                                <span class="badge bg-secondary">Bộ Nhớ Tạm</span>
                            </div>
                            <div class="fs-4 fw-bold text-danger mt-2">{{ number_format($stats['all_test_revenue'] ?? 0, 0, ',', '.') }} ₫</div>
                            <div class="small text-muted mt-1">Có thể bấm "Xóa Sạch Hóa Đơn Test" bất kỳ lúc nào</div>
                        </div>
                    </div>
                </div>

                <!-- DAILY REVENUE BREAKDOWN TABLE (DOANH THU TỔNG HỢP THEO TỪNG NGÀY CHO QUẢN TRỊ) -->
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #FFFDF9; border: 1.5px solid #FDE68A !important;">
                    <div class="card-header bg-warning bg-opacity-10 border-bottom border-warning border-opacity-25 py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h5 class="fw-bold mb-1 text-dark">
                                <i class="fa-solid fa-chart-line text-warning me-2"></i>Bảng Thống Kê Doanh Thu Tổng Hợp Theo Từng Ngày
                            </h5>
                            <small class="text-muted">
                                Thông số chi tiết rõ ràng từng ngày: Phân loại theo Tiền mặt, VietQR, Quẹt thẻ POS, số khách và mức chi tiêu trung bình/đơn.
                            </small>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fw-semibold">
                                <i class="fa-solid fa-calendar-days me-1"></i> {{ count($dailyRevenueStats ?? []) }} ngày ghi nhận
                            </span>
                            <div class="input-group input-group-sm" style="max-width: 320px;">
                                <span class="input-group-text bg-white"><i class="fa-regular fa-calendar text-muted"></i></span>
                                <input type="date" id="dailyRevStartDate" class="form-control" onchange="filterDailyRevenueTable()" title="Từ ngày">
                                <span class="input-group-text bg-white">-</span>
                                <input type="date" id="dailyRevEndDate" class="form-control" onchange="filterDailyRevenueTable()" title="Đến ngày">
                                <button class="btn btn-outline-secondary" type="button" onclick="resetDailyRevDateFilter()" title="Xem tất cả">Tất cả</button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="res-action-banner" class="d-none mb-3"></div>
                <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="dailyRevenueBreakdownTable">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4" style="min-width: 140px;">Ngày Bán Hàng</th>
                                        <th class="text-center" style="min-width: 90px;">Đơn Thật</th>
                                        <th class="text-center" style="min-width: 90px;">Số Khách</th>
                                        <th class="text-end" style="min-width: 120px;">💵 Tiền Mặt</th>
                                        <th class="text-end" style="min-width: 130px;">🏦 VietQR / CK</th>
                                        <th class="text-end" style="min-width: 120px;">💳 Quẹt Thẻ</th>
                                        <th class="text-end bg-success bg-opacity-10 text-success fw-bold" style="min-width: 150px;">TỔNG DOANH THU</th>
                                        <th class="text-end" style="min-width: 110px;">TB / Đơn</th>
                                        <th class="text-end" style="min-width: 110px;">TB / Khách</th>
                                        <th class="text-center" style="min-width: 130px;">Chi Tiết</th>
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
                                        <tr class="daily-rev-row" data-date="{{ $day->report_date }}">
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
                <div id="res-action-banner" class="d-none mb-3"></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 border" id="paidBillsTable">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 100px;">Mã HĐ</th>
                                <th style="width: 150px;">Bàn / Khu Vực</th>
                                <th style="width: 170px;">Thời Gian</th>
                                <th>Chi Tiết Món Ăn</th>
                                <th style="width: 140px;" class="text-end">Tổng Tiền</th>
                                <th style="width: 130px;" class="text-center">Thanh Toán</th>
                                <th style="width: 130px;" class="text-center">Phân Loại</th>
                                <th style="width: 190px;" class="text-end">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paidBills as $b)
                                @php
                                    $isTest = (int) ($b->is_test ?? 0);
                                    $payLabel = 'Tiền mặt';
                                    $payClass = 'bg-success';
                                    if ($b->payment_method === 'bamboo_bank') {
                                        $payLabel = 'VietQR';
                                        $payClass = 'bg-primary';
                                    } elseif ($b->payment_method === 'bamboo_card') {
                                        $payLabel = 'Quẹt Thẻ';
                                        $payClass = 'bg-dark';
                                    }
                                @endphp
                                <tr class="bill-row" id="bill-row-{{ $b->id }}"
                                    data-is-test="{{ $isTest }}"
                                    data-payment="{{ $b->payment_method ?? 'cod' }}"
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

        <!-- TAB 9: VIP CUSTOMERS & LOYALTY CLUB -->
        <div class="tab-pane fade {{ $activeTab === 'customers' ? 'show active' : '' }}" id="tab-customers">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-crown text-warning me-2"></i>Câu Lạc Bộ Khách Hàng VIP & Điểm Thưởng (Loyalty Club)
                        </h4>
                        <div class="text-muted small">
                            Tự động nhận diện khách quen khi nhập Số Điện Thoại trên POS, tích lũy điểm thưởng và tự động áp dụng chiết khấu VIP (5% - 15%).
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-warning fw-bold text-dark" onclick="openCustomerModal()">
                            <i class="fa-solid fa-user-plus me-1"></i> + Thêm Thành Viên VIP
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="reloadCurrentCmsTab('customers')">
                            <i class="fa-solid fa-rotate me-1"></i> Tải Lại
                        </button>
                    </div>
                </div>

                <!-- VIP KPI Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-light border h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-muted">TỔNG THÀNH VIÊN VIP</span>
                                <span class="badge bg-dark">{{ count($customers ?? []) }} Khách</span>
                            </div>
                            <div class="fs-3 fw-bold text-dark mt-2">{{ count($customers ?? []) }}</div>
                            <small class="text-muted"><i class="fa-solid fa-users me-1"></i>Hồ sơ khách quen</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-primary bg-opacity-10 border border-primary h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-primary">💎 KIM CƯƠNG (DIAMOND)</span>
                                <span class="badge bg-primary">Giảm 15%</span>
                            </div>
                            <div class="fs-3 fw-bold text-primary mt-2">{{ $customers->where('tier', 'diamond')->count() }}</div>
                            <small class="text-muted">Chi tiêu > 30.000.000 ₫</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-warning bg-opacity-10 border border-warning h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-dark">🥇 HẠNG VÀNG (GOLD)</span>
                                <span class="badge bg-warning text-dark">Giảm 10%</span>
                            </div>
                            <div class="fs-3 fw-bold text-warning-emphasis mt-2">{{ $customers->where('tier', 'gold')->count() }}</div>
                            <small class="text-muted">Chi tiêu > 15.000.000 ₫</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-secondary bg-opacity-10 border border-secondary h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-secondary">🥈 HẠNG BẠC (SILVER)</span>
                                <span class="badge bg-secondary">Giảm 5%</span>
                            </div>
                            <div class="fs-3 fw-bold text-secondary mt-2">{{ $customers->where('tier', 'silver')->count() }}</div>
                            <small class="text-muted">Chi tiêu > 5.000.000 ₫</small>
                        </div>
                    </div>
                </div>

                <!-- Customer Search Filter -->
                <div class="bg-light p-3 rounded-4 border mb-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <select id="filterCustomerTier" class="form-select form-select-sm" onchange="filterCustomersTable()">
                                <option value="all">Tất cả hạng thành viên</option>
                                <option value="diamond">💎 Kim Cương (Giảm 15%)</option>
                                <option value="gold">🥇 Vàng (Giảm 10%)</option>
                                <option value="silver">🥈 Bạc (Giảm 5%)</option>
                                <option value="bronze">🥉 Đồng (0%)</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" id="searchCustomerInput" class="form-control" placeholder="Tìm theo số điện thoại, tên khách hàng, email, ghi chú..." oninput="filterCustomersTable()">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customers Table -->
                <div id="res-action-banner" class="d-none mb-3"></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 border" id="customersTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Thành Viên</th>
                                <th>Số Điện Thoại</th>
                                <th class="text-center">Hạng Thẻ VIP</th>
                                <th class="text-center">Chiết Khấu</th>
                                <th class="text-center">Điểm Thưởng</th>
                                <th class="text-end">Tổng Chi Tiêu</th>
                                <th class="text-center">Số Lần Đến</th>
                                <th>Ghi Chú Khẩu Vị</th>
                                <th class="text-end" style="width: 120px;">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($customers as $c)
                                @php
                                    $tierBadge = 'bg-secondary';
                                    $tierName = 'Bạc (Silver)';
                                    if ($c->tier === 'diamond') {
                                        $tierBadge = 'bg-primary';
                                        $tierName = '💎 Kim Cương';
                                    } elseif ($c->tier === 'gold') {
                                        $tierBadge = 'bg-warning text-dark';
                                        $tierName = '🥇 Hạng Vàng';
                                    } elseif ($c->tier === 'bronze') {
                                        $tierBadge = 'bg-dark';
                                        $tierName = '🥉 Hạng Đồng';
                                    }
                                @endphp
                                <tr class="customer-row" id="customer-row-{{ $c->id }}"
                                    data-tier="{{ $c->tier }}"
                                    data-search="{{ strtolower(($c->name ?? '') . ' ' . ($c->phone ?? '') . ' ' . ($c->email ?? '') . ' ' . ($c->notes ?? '')) }}">
                                    <td>
                                        <div class="fw-bold text-dark">{{ $c->name }}</div>
                                        <small class="text-muted">{{ $c->email ?: 'Chưa cập nhật email' }}</small>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-primary font-monospace">{{ $c->phone }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $tierBadge }} px-2 py-1">{{ $tierName }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success fw-bold px-2 py-1">
                                            -{{ $c->discount_rate }}%
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold text-warning-emphasis">
                                        <i class="fa-solid fa-coins me-1 text-warning"></i>{{ number_format($c->points) }}
                                    </td>
                                    <td class="text-end fw-bold text-success">
                                        {{ number_format($c->total_spent, 0, ',', '.') }} ₫
                                    </td>
                                    <td class="text-center fw-semibold">
                                        {{ $c->visits_count }} lần
                                    </td>
                                    <td>
                                        <small class="text-secondary fst-italic">{{ $c->notes ?: 'Khách quen nhà hàng' }}</small>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary" onclick="editCustomer({{ json_encode($c) }})" title="Sửa thông tin">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" onclick="deleteCustomer({{ $c->id }}, '{{ addslashes($c->name) }}')" title="Xóa khách hàng">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-crown fs-1 d-block mb-3 text-warning opacity-50"></i>
                                        Chưa có thành viên VIP nào. Bấm nút "+ Thêm Thành Viên VIP" để bắt đầu!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 10: WI-FI INTERNET QR MANAGEMENT (MULTI-MODEM) -->
        <div class="tab-pane fade {{ $activeTab === 'wifi' ? 'show active' : '' }}" id="tab-wifi">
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

        <!-- TAB 11: DAILY EXPENSE MANAGEMENT (VOICE INPUT & MONTHLY AGGREGATION) -->
        <div class="tab-pane fade {{ $activeTab === 'expenses' ? 'show active' : '' }}" id="tab-expenses">
            <div class="cms-card p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-microphone-lines text-danger me-2"></i>Module Quản Lý Chi Phí Hàng Ngày Bằng Giọng Nói & Tổng Hợp Tháng
                        </h5>
                        <small class="text-muted">Tích hợp trực tiếp trên Admin Dashboard & Tối ưu giao diện toàn màn hình cho Điện thoại</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="/admin/expenses-voice?tab=voice-expense{{ !empty($staffToken) ? '&token=' . $staffToken : '' }}" target="_blank" class="btn btn-sm btn-success fw-bold">
                            <i class="fa-solid fa-mobile-screen-button me-1"></i> Mở Giao Diện Điện Thoại Toàn Màn Hình
                        </a>
                        <a href="/bamboo/api/expenses/export?type=monthly&format=xls{{ !empty($staffToken) ? '&token=' . $staffToken : '' }}" target="_blank" class="btn btn-sm btn-outline-success fw-bold">
                            <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Chi Phí Tháng
                        </a>
                    </div>
                </div>
                <iframe id="iframeExpensesModule" src="/admin/expenses-voice?tab=voice-expense&embed=1{{ !empty($staffToken) ? '&token=' . $staffToken : '' }}" style="width: 100%; min-height: 920px; border: none; border-radius: 14px;" allow="microphone *"></iframe>
            </div>
        </div>

        <!-- TAB 12: BEST-SELLING DISHES ANALYTICS -->
        <div class="tab-pane fade {{ $activeTab === 'bestselling' ? 'show active' : '' }}" id="tab-bestselling">
            <div class="cms-card p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-fire text-danger me-2"></i>Module Thống Kê Xếp Hạng Món Ăn Bán Chạy Nhất (Best-Selling Dishes)
                        </h5>
                        <small class="text-muted">Xếp hạng theo số lượng bán thực tế từ cao xuống thấp, doanh thu, tỷ trọng %, biểu đồ tiêu thụ & lịch sử bán từng món</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="/admin/best-selling{{ !empty($staffToken) ? '?token=' . $staffToken : '' }}" target="_blank" class="btn btn-sm btn-warning fw-bold text-dark">
                            <i class="fa-solid fa-up-right-from-square me-1"></i> Mở Chế Độ Toàn Màn Hình
                        </a>
                        <a href="/bamboo/api/reports/best-selling/export?preset=this_month&format=xls{{ !empty($staffToken) ? '&token=' . $staffToken : '' }}" target="_blank" class="btn btn-sm btn-success fw-bold">
                            <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Món Bán Chạy
                        </a>
                    </div>
                </div>
                <iframe id="iframeBestSellingModule" src="/admin/expenses-voice?tab=best-selling&embed=1{{ !empty($staffToken) ? '&token=' . $staffToken : '' }}" style="width: 100%; min-height: 920px; border: none; border-radius: 14px;"></iframe>
            </div>
        </div>
    </div><!-- /tab-content -->
</div><!-- /container-fluid -->

<!-- ========================================= -->
<!-- ALL POPUP MODALS (STANDALONE AT ROOT DOM) -->
<!-- ========================================= -->

<!-- CUSTOMER EDIT MODAL -->
<div class="modal fade" id="customerEditModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning" id="customerEditModalTitle">
                    <i class="fa-solid fa-crown me-2"></i>Thành Viên Khách Hàng VIP
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="custModalId" value="0">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Số Điện Thoại *</label>
                        <input type="text" id="custModalPhone" class="form-control" placeholder="VD: 0901234567" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Họ Và Tên *</label>
                        <input type="text" id="custModalName" class="form-control" placeholder="VD: Nguyễn Văn Tuấn" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Địa Chỉ Email</label>
                    <input type="email" id="custModalEmail" class="form-control" placeholder="VD: tuan.nguyen@gmail.com">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Hạng Thẻ VIP</label>
                        <select id="custModalTier" class="form-select" onchange="autoFillTierDiscount(this.value)">
                            <option value="silver">🥈 Hạng Bạc (Silver - Giảm 5%)</option>
                            <option value="gold">🥇 Hạng Vàng (Gold - Giảm 10%)</option>
                            <option value="diamond">💎 Kim Cương (Diamond - Giảm 15%)</option>
                            <option value="bronze">🥉 Hạng Đồng (Bronze - 0%)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tỷ Lệ Giảm Giá VIP (%)</label>
                        <input type="number" id="custModalDiscountRate" class="form-control" min="0" max="50" value="5">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Điểm Tích Lũy</label>
                        <input type="number" id="custModalPoints" class="form-control" min="0" value="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tổng Chi Tiêu Ban Đầu (VNĐ)</label>
                        <input type="number" id="custModalTotalSpent" class="form-control" min="0" step="100000" value="0">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Ghi Chú Khẩu Vị / Sở Thích</label>
                    <textarea id="custModalNotes" class="form-control" rows="2" placeholder="VD: Thích ngồi bàn 15 bãi biển, uống vang trắng..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-warning fw-bold text-dark" onclick="submitCustomerModal()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thông Tin VIP
                </button>
            </div>
        </div>
    </div>
</div>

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

<!-- DISH EDITOR MODAL -->

<div class="modal fade" id="dishEditorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning" id="dishEditorModalTitle">Chỉnh Sửa Thông Tin Chi Tiết Món Ăn</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editMenuId">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tên món Tiếng Việt *</label>
                        <input type="text" id="editNameVi" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tên món Tiếng Anh (English Name) *</label>
                        <input type="text" id="editNameEn" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Danh mục thực đơn</label>
                        <select id="editCategoryId" class="form-select">
                            @foreach($categories as $c)
                                <option value="{{ $c->category_id }}">{{ $c->name_vi }} ({{ $c->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Giá bán (VNĐ) *</label>
                        <input type="number" id="editPrice" class="form-control" min="0" step="1000" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Trạm in tự động (Bếp / Bar)</label>
                        <select id="editStation" class="form-select">
                            <option value="kitchen">🔥 Bếp Nóng (Kitchen)</option>
                            <option value="bar">🍹 Quầy Bar & Đồ Uống (Bar)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Thời gian chế biến (Phút)</label>
                        <input type="number" id="editPrepTime" class="form-control" value="15">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Khẩu phần (Tiếng Việt)</label>
                        <input type="text" id="editServingVi" class="form-control" placeholder="VD: 1 phần (2 - 3 người)">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Khẩu phần (Tiếng Anh)</label>
                        <input type="text" id="editServingEn" class="form-control" placeholder="e.g. 1 platter (Serves 2 - 3)">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Nhãn nổi bật (Tiếng Việt)</label>
                        <input type="text" id="editTagVi" class="form-control" placeholder="VD: 🔥 Đặc Sản Nướng Củi Phú Quốc">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Nhãn nổi bật (Tiếng Anh)</label>
                        <input type="text" id="editTagEn" class="form-control" placeholder="e.g. 🔥 Woodfire Island Specialty">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold text-primary">
                            <i class="fa-solid fa-keyboard me-1"></i>Mã Gõ Tắt Tốc Ký & Từ Khóa Đồng Âm (Cách nhau dấu phẩy - Dùng cho Tìm nhanh & Gọi món giọng nói)
                        </label>
                        <input type="text" id="editShorthandAliases" class="form-control border-primary-subtle bg-info bg-opacity-10 fw-semibold"
                            placeholder="VD: chn, ca hong, ca hong nuong, ca nuong (Nhân viên gõ 'chn' hoặc nói 'cá hồng' sẽ ra ngay món này)">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Mô tả hương vị (Tiếng Việt)</label>
                        <textarea id="editDescVi" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Mô tả hương vị (Tiếng Anh)</label>
                        <textarea id="editDescEn" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Thành phần nguyên liệu chính (Tiếng Việt, cách nhau dấu phẩy)</label>
                        <textarea id="editIngVi" class="form-control" rows="2" placeholder="VD: Tôm sú biển Phú Quốc, bơ tỏi, sả ớt, muối tiêu chanh..."></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Thành phần nguyên liệu chính (Tiếng Anh)</label>
                        <textarea id="editIngEn" class="form-control" rows="2" placeholder="e.g. Phu Quoc sea prawns, garlic butter, lime pepper salt..."></textarea>
                    </div>

                    <div class="col-12">
                        <div class="border rounded-3 p-3 bg-light-subtle">
                            <label class="form-label small fw-bold text-dark d-flex align-items-center justify-content-between mb-2">
                                <span><i class="fa-solid fa-image text-danger me-1"></i> Hình ảnh món ăn</span>
                                <span class="badge bg-secondary-subtle text-dark">Hỗ trợ JPG, PNG, WEBP từ điện thoại / máy tính</span>
                            </label>
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="position-relative border rounded-3 overflow-hidden bg-white shadow-sm flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 100px; height: 100px; background: #f8fafc;">
                                    <img id="editDishImagePreview" src="/images/bamboo/bamboo-logo.png" class="w-100 h-100" style="object-fit: contain; padding: 2px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                                    <div id="editDishImageLoading" class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 text-white d-none flex-column align-items-center justify-content-center small">
                                        <i class="fa-solid fa-spinner fa-spin mb-1"></i>
                                        <span style="font-size: 11px;">Đang tải...</span>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <label class="btn btn-sm btn-outline-danger fw-semibold" style="cursor: pointer;">
                                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Tải ảnh từ máy / điện thoại
                                            <input type="file" id="editDishFileInput" accept="image/*" class="d-none" onchange="uploadDishPhotoFromModal(this)">
                                        </label>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('editImageUrl').value='/images/bamboo/bamboo-logo.png'; document.getElementById('editDishImagePreview').src='/images/bamboo/bamboo-logo.png';">
                                            <i class="fa-solid fa-rotate-left me-1"></i> Dùng logo mặc định
                                        </button>
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white text-muted">URL</span>
                                        <input type="text" id="editImageUrl" class="form-control" placeholder="/images/bamboo/menus/mon-an.jpg" oninput="document.getElementById('editDishImagePreview').src = this.value">
                                    </div>
                                    <div class="form-text small text-muted mt-1">
                                        Chọn ảnh từ điện thoại/máy tính để tải lên máy chủ hoặc dán trực tiếp đường dẫn ảnh.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tình trạng phục vụ (Còn món / Tạm hết) *</label>
                        <select id="editIsSoldOut" class="form-select fw-semibold">
                            <option value="0">🟢 Còn Món (Khách có thể đặt & gọi món)</option>
                            <option value="1">🔴 Tạm Hết Món (Báo hết nguyên liệu)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Trạng thái hiển thị menu</label>
                        <select id="editStatus" class="form-select">
                            <option value="1">✅ Hiển thị (Mở trên Menu & POS)</option>
                            <option value="0">⏸️ Tạm ẩn khỏi thực đơn</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-danger fw-bold" onclick="saveDishDetails()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thông Tin Món Ăn
                </button>
            </div>
        </div>
    </div>
</div>

<!-- PRINTER EDITOR MODAL -->

<div class="modal fade" id="printerEditorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning" id="printerEditorModalTitle">Cấu Hình Máy In Nhiệt (Bếp / Bar / Thu Ngân)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="prtId">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Tên máy in (Hiển thị trên phiếu & màn hình quản lý) *</label>
                        <input type="text" id="prtName" class="form-control" required placeholder="VD: Máy In Bếp Nóng #1 (Khai Vị & Hải Sản)">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Phân công cho Trạm nào? *</label>
                        <select id="prtStation" class="form-select fw-bold">
                            <option value="kitchen">🔥 Trạm Bếp Nóng (In món Khai Vị & Hải Sản)</option>
                            <option value="bar">🍹 Trạm Quầy Bar (In Bia, Nước Ngọt & Nước Ép)</option>
                            <option value="cashier">🧾 Trạm Thu Ngân / POS (In Phiếu Tạm Tính & Hóa Đơn)</option>
                        </select>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Phương thức kết nối máy in</label>
                        <select id="prtConnType" class="form-select">
                            <option value="lan">🌐 Mạng LAN / Wi-Fi (In qua địa chỉ IP:9100)</option>
                            <option value="usb_browser">💻 Cáp USB / In trực tiếp qua Trình duyệt máy tính</option>
                            <option value="bluetooth_rawbt">📱 Máy POS cầm tay Sunmi / Bluetooth Android (RawBT)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Địa chỉ IP máy in LAN/Wi-Fi</label>
                        <input type="text" id="prtIp" class="form-control" placeholder="VD: 192.168.1.201">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Cổng (Port ESC/POS)</label>
                        <input type="number" id="prtPort" class="form-control" value="9100">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Khổ giấy in nhiệt</label>
                        <select id="prtPaperWidth" class="form-select">
                            <option value="80mm">Khổ lớn 80mm (Chuẩn Bếp / Bar / Thu Ngân)</option>
                            <option value="58mm">Khổ nhỏ 58mm (Máy cầm tay Sunmi / Mini)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Số liên in ra mỗi lần</label>
                        <select id="prtCopies" class="form-select">
                            <option value="1">1 liên</option>
                            <option value="2">2 liên (1 liên lưu bếp + 1 liên kẹp mâm)</option>
                            <option value="3">3 liên</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Chế độ in tự động</label>
                        <select id="prtAutoPrint" class="form-select">
                            <option value="1">⚡ Tự động in ngay khi khách gọi món</option>
                            <option value="0">🖐️ Bấm nút in thủ công</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Vị trí đặt máy in tại nhà hàng</label>
                        <input type="text" id="prtLocationNote" class="form-control" placeholder="VD: Đặt tại kệ Bếp Nóng khu Trong Nhà">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Ghi chú nhóm món phụ trách</label>
                        <input type="text" id="prtCategoriesSummary" class="form-control" placeholder="VD: Món Khai Vị (Starters), Hải Sản Phú Quốc (Seafood)">
                    </div>

                    <!-- Font Family, Size, Language & Footer Note Configuration -->
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Font chữ in nhiệt</label>
                        <select id="prtFontFamily" class="form-select">
                            <option value="arial">Arial (Chuẩn, nét rõ)</option>
                            <option value="times">Times New Roman (Có chân)</option>
                            <option value="roboto">Roboto (Nét thanh hiện đại)</option>
                            <option value="monospace">Courier New (Monospace chuẩn POS)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Cỡ chữ / Tỉ lệ thu phóng</label>
                        <select id="prtFontSize" class="form-select">
                            <option value="compact">Nhỏ gọn 90%</option>
                            <option value="standard">Tiêu chuẩn 100%</option>
                            <option value="large">Lớn 110% (Dễ đọc)</option>
                            <option value="extralarge">Rất lớn 125%</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Ngôn ngữ in mặc định</label>
                        <select id="prtDefaultLang" class="form-select">
                            <option value="vi">🇻🇳 Tiếng Việt</option>
                            <option value="en">🇬🇧 English</option>
                            <option value="ru">🇷🇺 Русский</option>
                            <option value="ko">🇰🇷 한국어</option>
                            <option value="ja">🇯🇵 日本語</option>
                            <option value="zh">🇨🇳 中文</option>
                            <option value="de">🇩🇪 Deutsch</option>
                            <option value="fr">🇫🇷 Français</option>
                            <option value="dynamic">🔄 Theo ngôn ngữ thu ngân chọn</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-bold">Ghi chú chân trang in (Lời cảm ơn / Hotline CSKH)</label>
                        <input type="text" id="prtFooterNote" class="form-control" placeholder="VD: Hotline CSKH: 0989 259 626 • Rất hân hạnh được đón tiếp Quý khách!">
                    </div>

                    <div class="col-md-6">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="prtIsDefault" checked>
                            <label class="form-check-label small fw-bold" for="prtIsDefault">
                                Đặt làm máy in chính mặc định của trạm này
                            </label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="prtIsEnabled" checked>
                            <label class="form-check-label small fw-bold" for="prtIsEnabled">
                                Đang bật hoạt động
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-danger fw-bold" onclick="savePrinterConfig()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Cấu Hình Máy In
                </button>
            </div>
        </div>
    </div>
</div>

<!-- CUSTOMER CONTACT & AUTOMATED MESSAGING MODAL (ZALO / WHATSAPP / CALL) -->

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
    </div><!-- Toast -->
<div class="position-fixed top-0 end-0 p-3" style="z-index: 1090;">
    <div id="cmsToast" class="toast align-items-center text-bg-dark border-warning border-2" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="cmsToastMsg">Đã lưu!</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const CMS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const SERVER_STAFF_TOKEN = @json($staffToken ?? '');
    if (SERVER_STAFF_TOKEN) {
        try { localStorage.setItem('bamboo_pos_token', SERVER_STAFF_TOKEN); } catch(e) {}
    }

    let currentContactPhone = '';
    let currentContactData = {};

    function formatCmsMoney(val) {
        return Number(val || 0).toLocaleString('vi-VN') + ' ₫';
    }

    function openCustomerContactModal(name, phone, resData = null) {
        currentContactPhone = (phone || '').trim();
        const r = resData || {};
        currentContactData = {
            name: name || r.customer_name || 'Quý Khách',
            phone: currentContactPhone,
            code: r.reservation_code || 'BB-RESERVE',
            guests: r.guest_count || 2,
            date: r.reservation_date || 'Hôm nay',
            time: r.reservation_time || '17:30',
            zone: r.preferred_zone === 'beach' ? 'Khu Bãi Cát Ven Biển' : (r.preferred_zone === 'indoor' ? 'Khu Trong Nhà' : 'Khu vực bất kỳ'),
            depositAmount: parseFloat(r.deposit_amount || 200000)
        };

        if (document.getElementById('contactCustomerName')) {
            document.getElementById('contactCustomerName').innerText = currentContactData.name;
        }
        if (document.getElementById('contactCustomerPhone')) {
            document.getElementById('contactCustomerPhone').innerText = currentContactPhone || '(Chưa có số)';
        }
        if (document.getElementById('contactCustomerBookingCode')) {
            document.getElementById('contactCustomerBookingCode').innerText = 'Phiếu: #' + currentContactData.code;
        }
        if (document.getElementById('contactLinkPhone')) {
            document.getElementById('contactLinkPhone').href = 'tel:' + currentContactPhone;
        }

        // Build pre-composed templates
        const tplDeposit = `Dạ Bamboo Restaurant (Bãi biển Ông Lang, Phú Quốc) kính chào Anh/Chị ${currentContactData.name}! Nhà hàng xin trân trọng xác nhận đã nhận khoản đặt cọc giữ bàn ${formatCmsMoney(currentContactData.depositAmount)} cho bàn tiệc ${currentContactData.guests} khách vào lúc ${currentContactData.time} ngày ${currentContactData.date} (Mã bàn: #${currentContactData.code}). Khoản cọc này được cấn trừ 100% vào hóa đơn dùng bữa. 📍 Vị trí & Chỉ đường Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline hỗ trợ: 0989 259 626. Kính chúc Quý khách một buổi chiều hoàng hôn tuyệt đẹp!`;

        const tplReminder = `Dạ Bamboo Restaurant kính chào Anh/Chị ${currentContactData.name}! Bàn tiệc của Anh/Chị vào lúc ${currentContactData.time} hôm nay tại Bamboo Restaurant (Bãi biển Ông Lang) đã được chuẩn bị sẵn sàng. Kính mời Anh/Chị ghé sớm để ngắm trọn vẹn hoàng hôn biển đẹp nhất nhé ạ! 📍 Chỉ đường: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline: 0989 259 626.`;

        const tplLocation = `Dạ Bamboo Restaurant xin gửi Anh/Chị định vị và hướng dẫn đường đi: Nhà hàng tọa lạc ngay lối xuống bãi biển Dinh Bà, Ông Lang, Phú Quốc. Xe taxi, ô tô 4-16 chỗ vào tận nơi có bãi đỗ xe rộng rãi. 📍 Link Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline hỗ trợ: 0989 259 626.`;

        const tplEnglish = `Dear ${currentContactData.name}, Bamboo Restaurant (Ong Lang Beach, Phu Quoc) warmly confirms your table reservation #${currentContactData.code} for ${currentContactData.guests} guests on ${currentContactData.date} at ${currentContactData.time}. Your reservation deposit of ${formatCmsMoney(currentContactData.depositAmount)} has been received and will be 100% deducted from your dining bill. 📍 Location & Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline/WhatsApp: +84 989 259 626. We look forward to welcoming you!`;

        if (document.getElementById('cmsTplPreviewDeposit')) document.getElementById('cmsTplPreviewDeposit').innerText = tplDeposit;
        if (document.getElementById('cmsTplPreviewReminder')) document.getElementById('cmsTplPreviewReminder').innerText = tplReminder;
        if (document.getElementById('cmsTplPreviewLocation')) document.getElementById('cmsTplPreviewLocation').innerText = tplLocation;
        if (document.getElementById('cmsTplPreviewEnglish')) document.getElementById('cmsTplPreviewEnglish').innerText = tplEnglish;

        new bootstrap.Modal(document.getElementById('customerContactModal')).show();
    }

    function sendCmsContactTemplate(type, channel) {
        let msg = '';
        if (type === 'deposit') msg = document.getElementById('cmsTplPreviewDeposit')?.innerText;
        else if (type === 'reminder') msg = document.getElementById('cmsTplPreviewReminder')?.innerText;
        else if (type === 'location') msg = document.getElementById('cmsTplPreviewLocation')?.innerText;
        else if (type === 'english') msg = document.getElementById('cmsTplPreviewEnglish')?.innerText;

        if (!msg) return;

        const digitsOnly = currentContactPhone.replace(/[^0-9]/g, '');
        let intlPhone = digitsOnly;
        if (intlPhone.startsWith('0')) intlPhone = '84' + intlPhone.substring(1);

        let zaloPhone = digitsOnly;
        if (zaloPhone.startsWith('84') && zaloPhone.length >= 11) zaloPhone = '0' + zaloPhone.substring(2);

        if (channel === 'whatsapp') {
            const url = `https://wa.me/${intlPhone}?text=${encodeURIComponent(msg)}`;
            window.open(url, '_blank');
        } else if (channel === 'zalo') {
            navigator.clipboard?.writeText(msg).then(() => {
                showCmsToast('📋 Đã sao chép tin nhắn! Đang mở Zalo của khách... Hãy nhấn Dán (Ctrl+V) để gửi.');
            });
            const url = `https://zalo.me/${zaloPhone}`;
            window.open(url, '_blank');
        }
    }

    function copyCustomerPhone() {
        if (!currentContactPhone) return;
        navigator.clipboard?.writeText(currentContactPhone).then(() => {
            showCmsToast('📋 Đã sao chép số điện thoại: ' + currentContactPhone);
        });
    }

    async function setupThirtyTables() {
        if (!confirm('Hệ thống sẽ cập nhật cấu hình 30 bàn (10 bàn Trong Nhà và 20 bàn Ngoài Bãi Cát). Bạn có chắc chắn muốn thực hiện?')) return;
        showCmsToast('⏳ Đang cập nhật hệ thống 30 bàn...');
        try {
            const res = await callCmsApi({ action: 'setup_thirty_tables' });
            if (res.ok) {
                alert(res.message);
                reloadCurrentCmsTab('qr');
            } else {
                alert(res.message || 'Lỗi khi cấu hình 30 bàn');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    function reloadCurrentCmsTab(preferredTab = null) {
        const url = new URL(window.location.href);
        let tabKey = preferredTab;
        if (!tabKey) {
            const activeBtn = document.querySelector('#bambooCmsTab button.active');
            if (activeBtn) {
                tabKey = (activeBtn.getAttribute('data-bs-target') || '').replace('#tab-', '');
            }
        }
        if (!tabKey) {
            tabKey = sessionStorage.getItem('bamboo_active_cms_tab') || 'overview';
        }
        if (tabKey) {
            url.searchParams.set('tab', tabKey);
        }

        const token = url.searchParams.get('token') || localStorage.getItem('bamboo_pos_token') || (typeof SERVER_STAFF_TOKEN !== 'undefined' ? SERVER_STAFF_TOKEN : '');
        if (token) {
            url.searchParams.set('token', token);
        }
        window.location.href = url.toString();
    }

    function showCmsToast(msg) {
        document.getElementById('cmsToastMsg').innerText = msg;
        new bootstrap.Toast(document.getElementById('cmsToast'), { delay: 3500 }).show();
    }

    function switchCmsTab(targetSelector) {
        const btn = document.querySelector(`[data-bs-target="${targetSelector}"]`);
        if (btn) {
            new bootstrap.Tab(btn).show();
            const tabKey = targetSelector.replace('#tab-', '');
            if (tabKey) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabKey);
                window.history.replaceState({ tab: tabKey }, '', url.toString());
                sessionStorage.setItem('bamboo_active_cms_tab', tabKey);
            }
        }
    }

    async function callCmsApi(payload) {
        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('token') || localStorage.getItem('bamboo_pos_token') || SERVER_STAFF_TOKEN || '';
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CMS_CSRF
        };
        if (token) {
            headers['X-Bamboo-Token'] = token;
            headers['Authorization'] = 'Bearer ' + token;
            if (typeof payload === 'object' && payload !== null && !payload.token) {
                payload.token = token;
            }
        }
        const endpoint = token ? `/bamboo/api/cms/action?token=${encodeURIComponent(token)}` : '/bamboo/api/cms/action';
        const res = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify(payload)
        });
        return await res.json();
    }

    const VIETNAM_BANK_MAP = {
        'vietinbank': 'ICB', 'viettinbank': 'ICB', 'icb': 'ICB', 'ctg': 'ICB', 'vietin': 'ICB', 'viettin': 'ICB',
        'vietcombank': 'VCB', 'vcb': 'VCB', 'vietcom': 'VCB',
        'bidv': 'BIDV', 'vba': 'VBA', 'agribank': 'VBA', 'agri': 'VBA',
        'mbbank': 'MB', 'mb': 'MB',
        'techcombank': 'TCB', 'tcb': 'TCB', 'techcom': 'TCB',
        'acb': 'ACB', 'vpbank': 'VPB', 'vpb': 'VPB',
        'tpbank': 'TPB', 'tpb': 'TPB',
        'sacombank': 'STB', 'stb': 'STB', 'sacom': 'STB',
        'hdbank': 'HDB', 'hdb': 'HDB',
        'vib': 'VIB', 'shb': 'SHB', 'eximbank': 'EIB', 'eib': 'EIB',
        'msb': 'MSB', 'seabank': 'SEAB', 'ocb': 'OCB', 'lpbank': 'LPB', 'lpb': 'LPB'
    };

    function normalizeBankCodeJs(raw) {
        if (!raw) return 'ICB';
        const cleaned = raw.toLowerCase().replace(/[^a-z0-9]/g, '');
        return VIETNAM_BANK_MAP[cleaned] || cleaned.toUpperCase();
    }

    function updateVietQrPreview() {
        const bankEl = document.getElementById('cmsBankShortName');
        const accEl = document.getElementById('cmsBankAccount');
        const holderEl = document.getElementById('cmsBankHolder');
        const imgEl = document.getElementById('cmsVietQrPreviewImg');
        const statusEl = document.getElementById('cmsVietQrStatusBadge');
        const textInfoEl = document.getElementById('cmsVietQrInfoText');
        if (!bankEl || !accEl || !imgEl) return;

        const bankCode = normalizeBankCodeJs(bankEl.value);
        const rawAcc = accEl.value.replace(/[^a-zA-Z0-9]/g, '');
        const acc = rawAcc || '106877259008';
        const holder = ((holderEl ? holderEl.value : '') || 'TA NGOC THU').trim().toUpperCase();

        const sampleAmount = 150000;
        const addInfo = encodeURIComponent('BAMBOO BAN 1');
        const encHolder = encodeURIComponent(holder);
        const qrUrl = `https://img.vietqr.io/image/${bankCode}-${acc}-compact2.png?amount=${sampleAmount}&addInfo=${addInfo}&accountName=${encHolder}`;

        imgEl.src = qrUrl;
        imgEl.onload = () => {
            if (statusEl) {
                statusEl.className = 'badge bg-success-subtle text-success border border-success-subtle px-2 py-1';
                statusEl.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i>Mã QR hợp lệ (200 OK)';
            }
        };
        imgEl.onerror = () => {
            if (statusEl) {
                statusEl.className = 'badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1';
                statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i>Lỗi mã ngân hàng hoặc số tài khoản!';
            }
        };
        if (textInfoEl) {
            textInfoEl.innerHTML = `<strong>${bankCode}</strong> • STK: <strong>${acc}</strong> • Chủ TK: <strong>${holder}</strong>`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateVietQrPreview();

        // Restore active tab from URL param or sessionStorage if present
        const currentUrl = new URL(window.location.href);
        const tabParam = currentUrl.searchParams.get('tab') || sessionStorage.getItem('bamboo_active_cms_tab');
        if (tabParam) {
            const tabBtn = document.querySelector(`#bambooCmsTab button[data-bs-target="#tab-${tabParam}"]`);
            if (tabBtn && !tabBtn.classList.contains('active')) {
                const tabInstance = bootstrap.Tab.getOrCreateInstance(tabBtn);
                tabInstance.show();
            }
        }

        // Listen for tab switch to update URL and sessionStorage silently
        document.querySelectorAll('#bambooCmsTab button[data-bs-toggle="pill"]').forEach(btn => {
            btn.addEventListener('shown.bs.tab', (e) => {
                const target = e.target.getAttribute('data-bs-target') || '';
                const tabKey = target.replace('#tab-', '');
                if (tabKey) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tabKey);
                    const token = url.searchParams.get('token') || localStorage.getItem('bamboo_pos_token') || (typeof SERVER_STAFF_TOKEN !== 'undefined' ? SERVER_STAFF_TOKEN : '');
                    if (token && !url.searchParams.has('token')) {
                        url.searchParams.set('token', token);
                    }
                    window.history.replaceState({ tab: tabKey }, '', url.toString());
                    sessionStorage.setItem('bamboo_active_cms_tab', tabKey);
                }
            });
        });
    });

    async function saveCmsSettings() {
        const settings = {};
        document.querySelectorAll('.cms-setting-input').forEach(el => {
            settings[el.getAttribute('data-key')] = el.value;
        });
        const data = await callCmsApi({ action: 'save_cms_settings', settings });
        if (data.ok) {
            showCmsToast('✅ ' + data.message);
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình CMS');
        }
    }

    let currentDishStockFilter = 'all';

    function filterDishStockStatus(status) {
        currentDishStockFilter = status;
        const btnAll = document.getElementById('btnFilterDishAll');
        const btnAvail = document.getElementById('btnFilterDishAvailable');
        const btnSold = document.getElementById('btnFilterDishSoldOut');

        [btnAll, btnAvail, btnSold].forEach(btn => {
            if (!btn) return;
            btn.classList.remove('active');
            if (btn === btnAll) {
                btn.className = 'btn btn-sm fw-bold dish-filter-btn ' + (status === 'all' ? 'btn-dark active' : 'btn-outline-dark');
            } else if (btn === btnAvail) {
                btn.className = 'btn btn-sm fw-bold dish-filter-btn ' + (status === 'available' ? 'btn-success text-white active' : 'btn-outline-success');
            } else if (btn === btnSold) {
                btn.className = 'btn btn-sm fw-bold dish-filter-btn ' + (status === 'soldout' ? 'btn-danger text-white active' : 'btn-outline-danger');
            }
        });

        applyCmsMenuFilters();
    }

    function applyCmsMenuFilters() {
        const searchInput = document.getElementById('cmsMenuSearch');
        const term = (searchInput?.value || '').toLowerCase().trim();

        document.querySelectorAll('.cms-menu-row').forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            const isSold = row.getAttribute('data-sold-out') === '1';

            const matchSearch = !term || hay.includes(term);
            let matchStatus = true;
            if (currentDishStockFilter === 'available') matchStatus = !isSold;
            if (currentDishStockFilter === 'soldout') matchStatus = isSold;

            row.classList.toggle('d-none', !(matchSearch && matchStatus));
        });
    }

    function updateDishCounters() {
        const rows = document.querySelectorAll('.cms-menu-row');
        let total = rows.length;
        let sold = 0;
        rows.forEach(r => {
            if (r.getAttribute('data-sold-out') === '1') sold++;
        });
        const avail = total - sold;

        const countAll = document.getElementById('countDishAll');
        const countAvail = document.getElementById('countDishAvailable');
        const countSold = document.getElementById('countDishSoldOut');
        if (countAll) countAll.innerText = total;
        if (countAvail) countAvail.innerText = avail;
        if (countSold) countSold.innerText = sold;
    }

    function filterCmsMenuTable(q) {
        applyCmsMenuFilters();
    }

    async function savePosQuickModifiersAndWaitConfig() {
        const settings = {
            quick_modifiers_kitchen: (document.getElementById('cmsQuickModKitchen')?.value || '').trim(),
            quick_modifiers_bar: (document.getElementById('cmsQuickModBar')?.value || '').trim(),
            wait_warning_minutes: String(Math.max(3, parseInt(document.getElementById('cmsWaitWarnMinutes')?.value || '15', 10))),
            wait_overdue_minutes: String(Math.max(5, parseInt(document.getElementById('cmsWaitOverdueMinutes')?.value || '25', 10))),
        };
        const data = await callCmsApi({ action: 'save_cms_settings', settings });
        if (data.ok) {
            showCmsToast('✅ Đã lưu Bộ Nút Ghi Chú Bếp/Bar 1-Chạm & Ngưỡng Cảnh Báo Thời Gian Chờ Món!');
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình');
        }
    }

    function openDishEditorModal(dish) {
        document.getElementById('dishEditorModalTitle').innerText = dish
            ? 'Chỉnh Sửa Chi Tiết: ' + (dish.menu_name_vi || dish.menu_name)
            : 'Thêm Món Ăn / Đồ Uống Mới';
        document.getElementById('editMenuId').value = dish ? dish.menu_id : '';
        document.getElementById('editNameVi').value = dish ? (dish.menu_name_vi || dish.menu_name) : '';
        document.getElementById('editNameEn').value = dish ? (dish.menu_name || '') : '';
        document.getElementById('editCategoryId').value = dish ? dish.category_id : '2';
        document.getElementById('editPrice').value = dish ? Math.round(dish.menu_price) : 95000;
        document.getElementById('editStation').value = dish ? (dish.printer_station || 'kitchen') : 'kitchen';
        document.getElementById('editPrepTime').value = dish ? (dish.prep_time_minutes || 15) : 15;
        document.getElementById('editServingVi').value = dish ? (dish.serving_size_vi || '1 phần tiêu chuẩn') : '1 phần tiêu chuẩn';
        document.getElementById('editServingEn').value = dish ? (dish.serving_size_en || '1 standard serving') : '1 standard serving';
        document.getElementById('editTagVi').value = dish ? (dish.highlight_tag_vi || '') : 'Đặc sản Bamboo';
        document.getElementById('editTagEn').value = dish ? (dish.highlight_tag_en || '') : 'Bamboo Specialty';
        if (document.getElementById('editShorthandAliases')) {
            document.getElementById('editShorthandAliases').value = dish ? (dish.shorthand_aliases || '') : '';
        }
        document.getElementById('editDescVi').value = dish ? (dish.menu_description_vi || '') : '';
        document.getElementById('editDescEn').value = dish ? (dish.menu_description || '') : '';
        document.getElementById('editIngVi').value = dish ? (dish.ingredients_vi || '') : '';
        document.getElementById('editIngEn').value = dish ? (dish.ingredients_en || '') : '';
        const imgUrl = dish ? (dish.image_url || '/images/bamboo/bamboo-logo.png') : '/images/bamboo/bamboo-logo.png';
        document.getElementById('editImageUrl').value = imgUrl;
        document.getElementById('editDishImagePreview').src = imgUrl;
        const fileInput = document.getElementById('editDishFileInput');
        if (fileInput) fileInput.value = '';
        document.getElementById('editIsSoldOut').value = (dish && dish.is_sold_out) ? '1' : '0';
        document.getElementById('editStatus').value = dish ? (dish.menu_status ? '1' : '0') : '1';

        new bootstrap.Modal(document.getElementById('dishEditorModal')).show();
    }

    async function uploadDishPhotoFromModal(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const menuId = document.getElementById('editMenuId').value;
        const dishName = document.getElementById('editNameVi').value || document.getElementById('editNameEn').value;

        const loader = document.getElementById('editDishImageLoading');
        if (loader) loader.classList.remove('d-none');
        showCmsToast('⏳ Đang tải ảnh món ăn lên máy chủ...');

        try {
            const base64DataUrl = await readFileAsDataUrl(file);
            const res = await callCmsApi({
                action: 'upload_dish_image',
                menu_id: menuId ? parseInt(menuId) : 0,
                dish_name: dishName,
                filename: file.name,
                image_base64: base64DataUrl
            });

            if (res.ok && res.image_url) {
                document.getElementById('editImageUrl').value = res.image_url;
                document.getElementById('editDishImagePreview').src = res.image_url;
                if (menuId) {
                    const tableThumb = document.getElementById('dish-thumb-' + menuId);
                    if (tableThumb) tableThumb.src = res.image_url + '?t=' + Date.now();
                }
                showCmsToast('📸 Đã tải ảnh lên thành công! Nhấn "Lưu Thông Tin Món Ăn" để hoàn tất.');
            } else {
                alert(res.message || 'Lỗi khi tải ảnh món ăn');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh: ' + (e.message || e));
        } finally {
            if (loader) loader.classList.add('d-none');
            input.value = '';
        }
    }

    async function quickUploadDishImage(input, menuId, dishName) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        showCmsToast('⏳ Đang tải ảnh mới cho món "' + dishName + '"...');
        try {
            const base64DataUrl = await readFileAsDataUrl(file);
            const res = await callCmsApi({
                action: 'upload_dish_image',
                menu_id: menuId,
                dish_name: dishName,
                filename: file.name,
                image_base64: base64DataUrl
            });

            if (res.ok && res.image_url) {
                const thumb = document.getElementById('dish-thumb-' + menuId);
                if (thumb) thumb.src = res.image_url + '?t=' + Date.now();
                showCmsToast('✅ Đã cập nhật ảnh món "' + dishName + '" thành công!');
            } else {
                alert(res.message || 'Lỗi khi cập nhật ảnh món');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh: ' + (e.message || e));
        } finally {
            input.value = '';
        }
    }

    async function saveDishDetails() {
        const menuId = document.getElementById('editMenuId').value;
        const payload = {
            action: menuId ? 'save_menu_item' : 'create_menu_item',
            menu_id: menuId ? parseInt(menuId) : null,
            menu_name_vi: document.getElementById('editNameVi').value,
            menu_name: document.getElementById('editNameEn').value,
            category_id: parseInt(document.getElementById('editCategoryId').value),
            menu_price: parseFloat(document.getElementById('editPrice').value) || 0,
            printer_station: document.getElementById('editStation').value,
            prep_time_minutes: parseInt(document.getElementById('editPrepTime').value) || 15,
            serving_size_vi: document.getElementById('editServingVi').value,
            serving_size_en: document.getElementById('editServingEn').value,
            highlight_tag_vi: document.getElementById('editTagVi').value,
            highlight_tag_en: document.getElementById('editTagEn').value,
            shorthand_aliases: document.getElementById('editShorthandAliases') ? document.getElementById('editShorthandAliases').value : '',
            menu_description_vi: document.getElementById('editDescVi').value,
            menu_description: document.getElementById('editDescEn').value,
            ingredients_vi: document.getElementById('editIngVi').value,
            ingredients_en: document.getElementById('editIngEn').value,
            image_url: document.getElementById('editImageUrl').value,
            is_sold_out: document.getElementById('editIsSoldOut').value === '1' ? 1 : 0,
            menu_status: document.getElementById('editStatus').value === '1' ? 1 : 0
        };

        const data = await callCmsApi(payload);
        if (data.ok) {
            showCmsToast('✅ ' + data.message);
            bootstrap.Modal.getInstance(document.getElementById('dishEditorModal'))?.hide();
            setTimeout(() => reloadCurrentCmsTab('menu'), 600);
        } else {
            alert(data.message || 'Lỗi khi lưu món ăn');
        }
    }

    function escapeHtmlSafe(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderReservationActionFeedback(resId, data) {
        const banner = document.getElementById('res-action-banner');
        const wa = data.whatsapp || null;

        if (data.email_status) {
            const box = document.getElementById('res-email-box-' + resId);
            if (box) {
                box.innerHTML = `<span class="badge bg-info-subtle text-dark border text-wrap text-start"><i class="fa-solid fa-envelope-circle-check text-success me-1"></i>${escapeHtmlSafe(data.email_status)}</span>`;
            }
        }

        if (wa) {
            const wrap = document.getElementById('res-wa-btn-wrap-' + resId);
            if (wrap) {
                if (wa.valid && wa.url) {
                    wrap.innerHTML = `<a href="${escapeHtmlSafe(wa.url)}" target="_blank" rel="noopener" onclick="openWhatsAppConfirm(${resId})" class="btn btn-success fw-bold d-inline-flex align-items-center px-3" style="min-height: 44px; background:#25D366; border-color:#1EBE5D;"><i class="fa-brands fa-whatsapp me-1 fs-5"></i>Gửi xác nhận qua WhatsApp</a>`;
                } else {
                    wrap.innerHTML = `<span class="badge bg-light text-danger border border-danger py-2 px-2">Số điện thoại không hợp lệ cho WhatsApp</span>`;
                }
            }
        }

        if (banner) {
            const isEmailErr = Boolean(data.email_attempted && !data.email_ok);
            const cls = isEmailErr ? 'alert-warning border-warning' : 'alert-success border-success';
            const noticeText = data.email_notice ? data.email_notice : (data.message || 'Đã cập nhật trạng thái đặt bàn.');
            const waBannerAction = (wa && wa.valid && wa.url && data.status === 'confirmed')
                ? `<a href="${escapeHtmlSafe(wa.url)}" target="_blank" rel="noopener" onclick="openWhatsAppConfirm(${resId})" class="btn btn-success fw-bold d-inline-flex align-items-center px-3" style="min-height: 44px; background:#25D366; border-color:#1EBE5D;"><i class="fa-brands fa-whatsapp me-1 fs-5"></i>Gửi xác nhận qua WhatsApp</a>`
                : (wa && !wa.valid && data.status === 'confirmed'
                    ? `<span class="badge bg-light text-danger border border-danger py-2 px-2">Số điện thoại không hợp lệ cho WhatsApp</span>`
                    : '');

            banner.className = `alert ${cls} border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 shadow-sm`;
            banner.innerHTML = `
                <div class="fw-bold">
                    <i class="fa-solid ${isEmailErr ? 'fa-triangle-exclamation text-warning' : 'fa-circle-check text-success'} me-1"></i>
                    ${escapeHtmlSafe(noticeText)}
                </div>
                <div class="d-flex align-items-center gap-2">
                    ${waBannerAction}
                    <button type="button" class="btn-close" onclick="this.closest('#res-action-banner').classList.add('d-none')" aria-label="Close"></button>
                </div>`;
        }
    }

    async function updateReservationRow(resId) {
        const status = document.getElementById('res-status-' + resId).value;
        const tableId = document.getElementById('res-table-' + resId).value;
        const data = await callCmsApi({
            action: 'update_reservation',
            reservation_id: resId,
            status: status,
            assigned_table_id: tableId ? parseInt(tableId) : null
        });
        if (data.ok) {
            renderReservationActionFeedback(resId, data);
            showCmsToast((data.email_attempted && !data.email_ok ? '⚠️ ' : '✅ ') + data.message);
        } else {
            alert(data.message || 'Không thể lưu trạng thái phiếu đặt bàn.');
        }
    }

    async function sendConfirmationEmailRow(resId) {
        const tableEl = document.getElementById('res-table-' + resId);
        const tableId = tableEl && tableEl.value ? parseInt(tableEl.value) : null;
        showCmsToast('⏳ Đang gửi lại email xác nhận...');
        const data = await callCmsApi({
            action: 'send_confirmation_email',
            reservation_id: resId,
            assigned_table_id: tableId
        });
        if (data.ok) {
            const statusEl = document.getElementById('res-status-' + resId);
            if (statusEl) statusEl.value = 'confirmed';
            renderReservationActionFeedback(resId, data);
            showCmsToast((data.email_ok ? '📨 ' : '⚠️ ') + (data.email_notice || data.message));
        } else {
            alert(data.message || 'Không gửi được email xác nhận');
        }
    }

    async function openWhatsAppConfirm(resId) {
        try {
            const data = await callCmsApi({
                action: 'log_whatsapp_opened',
                reservation_id: resId
            });
            if (data && data.ok && data.whatsapp_opened_label) {
                const badge = document.getElementById('res-wa-badge-' + resId);
                if (badge) {
                    badge.classList.remove('d-none');
                    const span = badge.querySelector('.wa-opened-text');
                    if (span) span.textContent = data.whatsapp_opened_label;
                }
                showCmsToast('💬 ' + data.whatsapp_opened_label);
            }
        } catch (e) {
            // Non-blocking audit log
        }
    }

    async function deleteReservationRow(resId, name, code) {
        if (!confirm(`Bạn có chắc chắn muốn XÓA VĨNH VIỄN phiếu đặt bàn #${code} của khách "${name}" không?\n\nLưu ý: Dữ liệu bị xóa sẽ không thể phục hồi.`)) {
            return;
        }
        try {
            const data = await callCmsApi({
                action: 'delete_reservation',
                reservation_id: resId
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                document.querySelectorAll('.reservation-row-' + resId).forEach(el => {
                    el.style.transition = 'all 0.3s ease';
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 300);
                });
            } else {
                alert(data.message || 'Không thể xóa phiếu đặt bàn.');
            }
        } catch (e) {
            alert('Lỗi kết nối khi xóa phiếu đặt bàn: ' + e.message);
        }
    }

    async function deleteTestReservations() {
        if (!confirm('Bạn có chắc muốn DỌN DẸP TOÀN BỘ các phiếu đặt bàn thử nghiệm (chứa từ khóa "test", "demo", khách mẫu) và các phiếu đã hủy không?')) {
            return;
        }
        const data = await callCmsApi({
            action: 'delete_test_reservations'
        });
        if (data.ok) {
            showCmsToast('🗑️ ' + data.message);
            setTimeout(() => reloadCurrentCmsTab('reservations'), 600);
        } else {
            alert(data.message || 'Lỗi khi dọn dẹp các phiếu đặt bàn test.');
        }
    }

    async function regenerateTableQrToken(tableId) {
        if (!confirm('Bạn có chắc muốn tạo Mã Token QR mới cho bàn này? Mã QR in cũ sẽ không còn hiệu lực.')) return;
        const data = await callCmsApi({
            action: 'regenerate_qr_token',
            table_id: tableId
        });
        if (data.ok) {
            document.getElementById('token-code-' + tableId).innerText = data.new_token;
            showCmsToast('🔒 ' + data.message);
        }
    }

    function openPrinterEditorModal(prt) {
        document.getElementById('printerEditorModalTitle').innerText = prt
            ? 'Cấu Hình Máy In: ' + prt.name
            : 'Thêm Máy In Nhiệt Mới (Bếp / Bar / Thu Ngân)';
        document.getElementById('prtId').value = prt ? prt.id : '';
        document.getElementById('prtName').value = prt ? prt.name : '';
        document.getElementById('prtStation').value = prt ? prt.station : 'kitchen';
        document.getElementById('prtConnType').value = prt ? prt.connection_type : 'lan';
        document.getElementById('prtIp').value = prt ? (prt.ip_address || '') : '192.168.1.205';
        document.getElementById('prtPort').value = prt ? (prt.port || 9100) : 9100;
        document.getElementById('prtPaperWidth').value = prt ? (prt.paper_width || '80mm') : '80mm';
        document.getElementById('prtCopies').value = prt ? (prt.copies || 1) : 1;
        document.getElementById('prtAutoPrint').value = prt ? (prt.auto_print ? '1' : '0') : '1';
        document.getElementById('prtLocationNote').value = prt ? (prt.location_note || '') : '';
        document.getElementById('prtCategoriesSummary').value = prt ? (prt.categories_summary || '') : '';
        document.getElementById('prtFontFamily').value = prt ? (prt.font_family || 'arial') : 'arial';
        document.getElementById('prtFontSize').value = prt ? (prt.font_size || 'standard') : 'standard';
        document.getElementById('prtDefaultLang').value = prt ? (prt.default_language || 'vi') : 'vi';
        document.getElementById('prtFooterNote').value = prt ? (prt.footer_note || '') : '';
        document.getElementById('prtIsDefault').checked = prt ? Boolean(prt.is_default) : true;
        document.getElementById('prtIsEnabled').checked = prt ? Boolean(prt.is_enabled) : true;

        new bootstrap.Modal(document.getElementById('printerEditorModal')).show();
    }

    async function saveGlobalPrinterSettings() {
        const payload = {
            action: 'save_global_printer_settings',
            printer_font_family: document.getElementById('globalPrinterFont')?.value || 'arial',
            printer_font_size: document.getElementById('globalPrinterSize')?.value || 'standard',
            printer_paper_width: document.getElementById('globalPrinterPaper')?.value || '80mm',
            printer_default_lang: document.getElementById('globalPrinterLang')?.value || 'vi'
        };
        const data = await callCmsApi(payload);
        if (data.ok) {
            showCmsToast('⚙️ ' + (data.message || 'Đã lưu cấu hình in toàn cục thành công!'));
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình in');
        }
    }

    async function savePrinterConfig() {
        const prtId = document.getElementById('prtId').value;
        const payload = {
            action: 'save_printer',
            printer_id: prtId ? parseInt(prtId) : 0,
            name: document.getElementById('prtName').value,
            station: document.getElementById('prtStation').value,
            connection_type: document.getElementById('prtConnType').value,
            ip_address: document.getElementById('prtIp').value,
            port: parseInt(document.getElementById('prtPort').value) || 9100,
            paper_width: document.getElementById('prtPaperWidth').value,
            copies: parseInt(document.getElementById('prtCopies').value) || 1,
            auto_print: document.getElementById('prtAutoPrint').value === '1',
            location_note: document.getElementById('prtLocationNote').value,
            categories_summary: document.getElementById('prtCategoriesSummary').value,
            font_family: document.getElementById('prtFontFamily').value,
            font_size: document.getElementById('prtFontSize').value,
            default_language: document.getElementById('prtDefaultLang').value,
            footer_note: document.getElementById('prtFooterNote').value,
            is_default: document.getElementById('prtIsDefault').checked,
            is_enabled: document.getElementById('prtIsEnabled').checked
        };

        const data = await callCmsApi(payload);
        if (data.ok) {
            showCmsToast('🖨️ ' + data.message);
            bootstrap.Modal.getInstance(document.getElementById('printerEditorModal'))?.hide();
            setTimeout(() => reloadCurrentCmsTab('printers'), 600);
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình máy in');
        }
    }

    async function deletePrinterConfig(printerId) {
        if (!confirm('Bạn có chắc muốn xóa máy in này khỏi danh sách?')) return;
        const data = await callCmsApi({
            action: 'delete_printer',
            printer_id: printerId
        });
        if (data.ok) {
            showCmsToast('🗑️ ' + data.message);
            const row = document.getElementById('printer-row-' + printerId);
            if (row) {
                row.style.transition = 'all 0.3s ease';
                row.style.opacity = '0';
                setTimeout(() => row.remove(), 300);
            }
        }
    }

    async function testPrinterTicket(printerId) {
        showCmsToast('⏳ Đang tạo phiếu in thử...');
        const data = await callCmsApi({
            action: 'test_printer',
            printer_id: printerId
        });
        if (data.ok) {
            if (data.print_url) {
                const w = window.open(data.print_url, '_blank');
                showCmsToast('🖨️ ' + (data.message || 'Đã phát lệnh in thử!'));
            } else {
                showCmsToast('🖨️ ' + (data.message || 'Đã gửi lệnh in thử thành công!'));
            }
        } else {
            alert(data.message || 'Không thể tạo phiếu in thử');
        }
    }

    async function saveNotifyEmailQuick() {
        const email = document.getElementById('quickNotifyEmailInput')?.value?.trim() || 'thutniteso@gmail.com';
        const data = await callCmsApi({
            action: 'save_cms_settings',
            settings: { reservation_notify_email: email }
        });
        if (data.ok) {
            showCmsToast('📧 Đã cập nhật email nhận thông báo đặt bàn: ' + email);
        }
    }

    async function sendTestReservationEmail() {
        const email = document.getElementById('quickNotifyEmailInput')?.value?.trim() || 'thutniteso@gmail.com';
        const data = await callCmsApi({
            action: 'send_test_email',
            email: email
        });
        if (data.ok) {
            showCmsToast('📨 ' + data.message);
        } else {
            alert(data.message || 'Lỗi khi gửi email thử nghiệm');
        }
    }

    function fillPresetSmtp(type) {
        if (type === 'gmail') {
            document.getElementById('smtpHostInput').value = 'smtp.gmail.com';
            document.getElementById('smtpPortInput').value = '587';
            document.getElementById('smtpEncInput').value = 'tls';
            document.getElementById('smtpUserInput').value = 'bamboorestaurant.vn@gmail.com';
            document.getElementById('smtpPassInput').value = '';
            document.getElementById('smtpPassInput').focus();
        } else {
            document.getElementById('smtpHostInput').value = 'localhost';
            document.getElementById('smtpPortInput').value = '587';
            document.getElementById('smtpEncInput').value = 'tls';
            document.getElementById('smtpUserInput').value = 'booking@bamboorestaurant.vn';
            document.getElementById('smtpPassInput').value = '';
        }
    }

    async function saveSmtpSettings() {
        const email = document.getElementById('quickNotifyEmailInput')?.value?.trim() || 'bamboorestaurant.vn@gmail.com';
        const settings = {
            reservation_notify_email: email,
            smtp_host: document.getElementById('smtpHostInput')?.value?.trim() || 'smtp.gmail.com',
            smtp_port: document.getElementById('smtpPortInput')?.value?.trim() || '587',
            smtp_encryption: document.getElementById('smtpEncInput')?.value || 'tls',
            smtp_username: document.getElementById('smtpUserInput')?.value?.trim() || 'bamboorestaurant.vn@gmail.com',
            smtp_password: document.getElementById('smtpPassInput')?.value?.trim() || ''
        };
        const data = await callCmsApi({
            action: 'save_cms_settings',
            settings: settings
        });
        if (data.ok) {
            showCmsToast('✅ Đã lưu cấu hình SMTP & Email nhận thông báo!');
        } else {
            alert(data.message || 'Lỗi khi lưu cấu hình SMTP');
        }
    }

    async function resendReservationEmail(reserveId) {
        showCmsToast('⏳ Đang gửi lại email thông báo cho đơn #' + reserveId + '...');
        const data = await callCmsApi({
            action: 'resend_reservation_email',
            reservation_id: reserveId
        });
        if (data.ok) {
            showCmsToast('📨 ' + data.message);
        } else {
            alert(data.message || 'Không thể gửi lại email thông báo');
        }
    }

    // ==========================================
    // CUSTOMER THANK YOU EMAIL SYSTEM
    // ==========================================
    const thankYouSnippets = {
        vi: {
            badge: '🇻🇳 Tiếng Việt',
            subject: '🎋 Lời Cảm Ơn Chân Thành từ Bamboo Restaurant Phú Quốc - Rất Hân Hạnh Được Phục Vụ Quý Khách!',
            body: 'Kính gửi Quý khách, toàn thể ban quản lý và đội ngũ nhân viên Bamboo Restaurant xin gửi lời cảm ơn chân thành và sâu sắc nhất tới Quý khách vì đã ghé thăm và dùng bữa tại nhà hàng...'
        },
        en: {
            badge: '🇬🇧 English',
            subject: '🎋 Warm Thanks from Bamboo Restaurant Phu Quoc - It Was a Pleasure Hosting You!',
            body: 'Dear Valued Guest, on behalf of the entire team and management at Bamboo Restaurant Phu Quoc, we would like to express our heartfelt gratitude for dining with us today...'
        },
        ru: {
            badge: '🇷🇺 Русский',
            subject: '🎋 Искренняя благодарность от Bamboo Restaurant Phu Quoc - Рады были видеть вас!',
            body: 'Здравствуйте, уважаемый гость! Команда и руководство Bamboo Restaurant Phu Quoc искренне благодарят вас за визит и за то, что провели этот вечер с нами...'
        },
        de: {
            badge: '🇩🇪 Deutsch',
            subject: '🎋 Herzlichen Dank vom Bamboo Restaurant Phu Quoc - Schön, dass Sie unser Gast waren!',
            body: 'Sehr geehrte(r) Gast, das gesamte Team des Bamboo Restaurant Phu Quoc bedankt sich ganz herzlich für Ihren Besuch und Ihr Vertrauen...'
        },
        ja: {
            badge: '🇯🇵 日本語',
            subject: '🎋 Bamboo Restaurant Phu Quoc より心よりの感謝を込めて - ご来店誠にありがとうございました',
            body: 'お客様、この度はバンブーレストラン・フーコックにご来店いただき、誠にありがとうございました。当店自慢の炭火焼きシーフードと夕日をお楽しみいただけましたでしょうか...'
        },
        ko: {
            badge: '🇰🇷 한국어',
            subject: '🎋 푸꾸옥 밤부 레스토랑에서 드리는 감사의 인사 - 찾아주셔서 진심으로 감사드립니다!',
            body: '고객님, 푸꾸옥 밤부 레스토랑을 찾아주시고 저희와 함께 소중한 식사 시간을 보내주셔서 진심으로 감사드립니다. 신선한 장작구이 해산물과 함께 행복한 시간 되셨기를 바랍니다...'
        },
        fr: {
            badge: '🇫🇷 Français',
            subject: '🎋 Remerciements chaleureux de Bamboo Restaurant Phu Quoc - Ce fut un plaisir de vous accueillir !',
            body: 'Cher(e) Client(e), toute l’équipe et la direction du Bamboo Restaurant Phu Quoc tiennent à vous remercier rất chaleureusement pour votre visite d’aujourd’hui...'
        }
    };

    function detectCustomerLocaleFromPhone(phone) {
        if (!phone) return 'en';
        const clean = phone.replace(/[^\d+]/g, '');
        if (clean.startsWith('+7') || clean.startsWith('89') || clean.startsWith('007')) return 'ru';
        if (clean.startsWith('+49') || clean.startsWith('0049')) return 'de';
        if (clean.startsWith('+81') || clean.startsWith('0081')) return 'ja';
        if (clean.startsWith('+82') || clean.startsWith('0082')) return 'ko';
        if (clean.startsWith('+33') || clean.startsWith('0033')) return 'fr';
        if (clean.startsWith('+84') || (clean.startsWith('0') && clean.length === 10)) return 'vi';
        return 'en';
    }

    function openThankYouModal(res) {
        if (!res) return;
        document.getElementById('thankYouReservationId').value = res.id;
        document.getElementById('thankYouCustomerName').innerText = res.customer_name || 'Khách hàng';
        document.getElementById('thankYouCustomerPhone').innerText = res.customer_phone || 'Chưa có SĐT';
        document.getElementById('thankYouResCode').innerText = '#' + (res.reservation_code || 'BB-00000');
        document.getElementById('thankYouDateTime').innerText = (res.reservation_time || '') + ' ngày ' + (res.reservation_date || '');
        document.getElementById('thankYouCustomerEmail').value = res.customer_email || '';

        // Determine default language
        let defaultLocale = res.locale;
        if (!defaultLocale || !thankYouSnippets[defaultLocale]) {
            defaultLocale = detectCustomerLocaleFromPhone(res.customer_phone);
        }
        document.getElementById('thankYouLocaleSelect').value = defaultLocale;
        renderThankYouPreview();

        new bootstrap.Modal(document.getElementById('thankYouModal')).show();
    }

    function renderThankYouPreview() {
        const loc = document.getElementById('thankYouLocaleSelect').value || 'vi';
        const snip = thankYouSnippets[loc] || thankYouSnippets.en;
        document.getElementById('thankYouLangBadge').innerText = snip.badge;
        document.getElementById('thankYouSubjectPreview').innerText = snip.subject;
        document.getElementById('thankYouBodyPreview').innerText = snip.body;
    }

    async function submitSendThankYouEmail() {
        const resId = document.getElementById('thankYouReservationId').value;
        const email = document.getElementById('thankYouCustomerEmail').value.trim();
        const locale = document.getElementById('thankYouLocaleSelect').value;

        if (!email || !email.includes('@')) {
            alert('Vui lòng nhập địa chỉ email hợp lệ của khách hàng để gửi thư cảm ơn!');
            document.getElementById('thankYouCustomerEmail').focus();
            return;
        }

        const btn = document.getElementById('btnSubmitThankYou');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang gửi email...';

        try {
            const res = await callCmsApi({
                action: 'send_thank_you_email',
                reservation_id: resId,
                customer_email: email,
                locale: locale
            });

            if (res.ok) {
                showCmsToast('❤️ ' + (res.message || 'Đã gửi thư cảm ơn thành công!'));
                const modalEl = document.getElementById('thankYouModal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
            } else {
                alert('❌ ' + (res.message || 'Gửi thư cảm ơn không thành công!'));
            }
        } catch (err) {
            alert('❌ Có lỗi kết nối khi gửi thư cảm ơn: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    // ==========================================
    // GALLERY PHOTO MANAGEMENT
    // ==========================================
    function readFileAsDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    async function uploadFileToServer(file) {
        const base64DataUrl = await readFileAsDataUrl(file);
        return await callCmsApi({
            action: 'upload_gallery_image',
            filename: file.name,
            image_base64: base64DataUrl
        });
    }

    async function uploadPhotoForCard(input) {
        if (!input.files || !input.files[0]) return;
        const card = input.closest('.cms-gallery-item-col');
        showCmsToast('⏳ Đang tải ảnh lên máy chủ...');
        try {
            const res = await uploadFileToServer(input.files[0]);
            if (res.ok && res.image_url) {
                card.querySelector('.gal-input-url').value = res.image_url;
                card.querySelector('.gallery-preview-img').src = res.image_url;
                showCmsToast('📸 Đã tải ảnh lên! Nhấn "Lưu Thư Viện Ảnh" để hoàn tất.');
            } else {
                alert(res.message || 'Lỗi tải ảnh lên');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh lên');
        }
    }

    async function handleNewGalleryFileUpload(input) {
        if (!input.files || !input.files[0]) return;
        showCmsToast('⏳ Đang tải ảnh mới lên máy chủ...');
        try {
            const res = await uploadFileToServer(input.files[0]);
            if (res.ok && res.image_url) {
                addEmptyGalleryCard(res.image_url);
                await saveGalleryItems();
            } else {
                alert(res.message || 'Lỗi tải ảnh lên');
            }
        } catch (e) {
            alert('Lỗi kết nối khi tải ảnh lên');
        }
        input.value = '';
    }

    function addEmptyGalleryCard(defaultUrl = '/images/bamboo/hero-bg.jpg') {
        const grid = document.getElementById('cmsGalleryGrid');
        const col = document.createElement('div');
        col.className = 'col-md-6 col-xl-4 cms-gallery-item-col';
        col.innerHTML = `
            <div class="border rounded-4 p-3 bg-light-subtle h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="position-relative rounded-3 overflow-hidden mb-2 bg-dark" style="height: 185px;">
                        <img src="${defaultUrl}" class="w-100 h-100 gallery-preview-img" style="object-fit: cover;" onerror="this.src='/images/bamboo/hero-bg.jpg'">
                        <label class="badge bg-dark bg-opacity-75 text-warning position-absolute bottom-0 end-0 m-2 px-2 py-1" style="cursor: pointer;">
                            <i class="fa-solid fa-camera me-1"></i> Đổi ảnh
                            <input type="file" accept="image/*" class="d-none" onchange="uploadPhotoForCard(this)">
                        </label>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Đường dẫn ảnh (\`image_url\`)</label>
                        <input type="text" class="form-control form-control-sm gal-input-url" value="${defaultUrl}" oninput="this.closest('.cms-gallery-item-col').querySelector('.gallery-preview-img').src = this.value">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Anh - Mặc định)</label>
                            <input type="text" class="form-control form-control-sm gal-input-tag-en" value="🎋 Bamboo Space">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Việt)</label>
                            <input type="text" class="form-control form-control-sm gal-input-tag-vi" value="🎋 Không gian Bamboo">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Anh - Mặc định)</label>
                        <input type="text" class="form-control form-control-sm gal-input-title-en" value="Bamboo Restaurant Space at Ong Lang Beach">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Việt)</label>
                        <input type="text" class="form-control form-control-sm gal-input-title-vi" value="Không gian thực tế tại Bamboo Restaurant Ông Lang">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Anh)</label>
                        <textarea class="form-control form-control-sm gal-input-desc-en" rows="2">Authentic bamboo architecture & seaside dining at Dinh Ba, Ong Lang, Phu Quoc.</textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Việt)</label>
                        <textarea class="form-control form-control-sm gal-input-desc-vi" rows="2">Kiến trúc tre tự nhiên ấm cúng & bàn ăn bãi biển tại Dinh Bà, Ông Lang, Phú Quốc.</textarea>
                    </div>
                </div>
                <div class="text-end pt-2 border-top">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.cms-gallery-item-col').remove()">
                        <i class="fa-solid fa-trash me-1"></i> Xóa ảnh này
                    </button>
                </div>
            </div>
        `;
        grid.prepend(col);
    }

    async function saveGalleryItems() {
        const cards = document.querySelectorAll('#cmsGalleryGrid .cms-gallery-item-col');
        const items = [];
        cards.forEach((card, idx) => {
            items.push({
                id: 'gal-' + (idx + 1),
                image_url: card.querySelector('.gal-input-url')?.value?.trim() || '/images/bamboo/hero-bg.jpg',
                tag_en: card.querySelector('.gal-input-tag-en')?.value?.trim() || '🎋 Bamboo Space',
                tag_vi: card.querySelector('.gal-input-tag-vi')?.value?.trim() || '🎋 Không gian Bamboo',
                title_en: card.querySelector('.gal-input-title-en')?.value?.trim() || 'Bamboo Restaurant',
                title_vi: card.querySelector('.gal-input-title-vi')?.value?.trim() || 'Nhà Hàng Bamboo',
                desc_en: card.querySelector('.gal-input-desc-en')?.value?.trim() || '',
                desc_vi: card.querySelector('.gal-input-desc-vi')?.value?.trim() || ''
            });
        });

        const data = await callCmsApi({
            action: 'save_gallery_items',
            items: items
        });
        if (data.ok) {
            showCmsToast('📸 ' + data.message);
        } else {
            alert(data.message || 'Lỗi khi lưu danh sách hình ảnh');
        }
    }

    // ==========================================
    // REVENUE & BILLING MANAGEMENT JAVASCRIPT
    // ==========================================

    let currentBillFilterType = 'all';

    function filterPaidBills(type, btn) {
        currentBillFilterType = type;
        if (btn) {
            document.querySelectorAll('#billTypeFilters button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }
        applyBillFilters();
    }

    function applyBillFilters() {
        const payFilter = document.getElementById('billPaymentFilter')?.value || 'all';
        const searchKw = (document.getElementById('billSearchInput')?.value || '').trim().toLowerCase();
        const dateFilter = document.getElementById('billDateFilter')?.value || '';
        const rows = document.querySelectorAll('#paidBillsTable .bill-row');

        let visibleCount = 0;
        rows.forEach(row => {
            const isTest = row.getAttribute('data-is-test') === '1';
            const payMethod = row.getAttribute('data-payment');
            const rowDate = row.getAttribute('data-date') || '';
            const searchData = row.getAttribute('data-search') || '';

            let matchType = true;
            if (currentBillFilterType === 'real' && isTest) matchType = false;
            if (currentBillFilterType === 'test' && !isTest) matchType = false;

            let matchPay = true;
            if (payFilter !== 'all' && payMethod !== payFilter) matchPay = false;

            let matchDate = true;
            if (dateFilter !== '' && rowDate !== dateFilter) matchDate = false;

            let matchSearch = true;
            if (searchKw !== '' && !searchData.includes(searchKw)) matchSearch = false;

            if (matchType && matchPay && matchDate && matchSearch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noRow = document.getElementById('noBillsRow');
        if (noRow) {
            noRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    function clearBillDateFilter() {
        const dateInp = document.getElementById('billDateFilter');
        if (dateInp) dateInp.value = '';
        applyBillFilters();
    }

    function filterBillsBySpecificDate(dateStr) {
        const dateInp = document.getElementById('billDateFilter');
        if (dateInp) {
            dateInp.value = dateStr;
        }
        applyBillFilters();
        showCmsToast('📅 Đang xem các hóa đơn ngày ' + dateStr);
        document.getElementById('paidBillsTable')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function filterDailyRevenueTable() {
        const start = document.getElementById('dailyRevStartDate')?.value || '';
        const end = document.getElementById('dailyRevEndDate')?.value || '';
        const rows = document.querySelectorAll('#dailyRevenueBreakdownTable .daily-rev-row');
        
        let visibleCount = 0;
        rows.forEach(row => {
            const rowDate = row.getAttribute('data-date') || '';
            let show = true;
            if (start && rowDate < start) show = false;
            if (end && rowDate > end) show = false;
            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });
    }

    function resetDailyRevDateFilter() {
        const s = document.getElementById('dailyRevStartDate');
        const e = document.getElementById('dailyRevEndDate');
        if (s) s.value = '';
        if (e) e.value = '';
        filterDailyRevenueTable();
    }

    async function toggleBillTest(sessionId) {
        showCmsToast('⏳ Đang cập nhật trạng thái hóa đơn...');
        try {
            const data = await callCmsApi({
                action: 'toggle_session_test_mode',
                session_id: sessionId
            });
            if (data.ok) {
                showCmsToast(data.message);
                setTimeout(() => reloadCurrentCmsTab('revenue'), 500);
            } else {
                alert(data.message || 'Lỗi khi chuyển trạng thái hóa đơn');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function openBillDetailsModal(sessionId) {
        const modal = new bootstrap.Modal(document.getElementById('billDetailsModal'));
        const body = document.getElementById('billDetailsModalBody');
        const menu = document.getElementById('billDetailsReprintMenu');

        body.innerHTML = `
            <div class="text-center py-4 text-muted">
                <div class="spinner-border text-warning mb-2" role="status"></div>
                <div>Đang tải chi tiết hóa đơn #${sessionId}...</div>
            </div>`;
        menu.innerHTML = '';
        modal.show();

        try {
            const res = await callCmsApi({
                action: 'get_session_details',
                session_id: sessionId
            });
            if (!res.ok || !res.session) {
                body.innerHTML = `<div class="alert alert-danger">${res.message || 'Không tìm thấy dữ liệu hóa đơn'}</div>`;
                return;
            }

            const s = res.session;
            const items = res.items || [];
            const isTest = parseInt(s.is_test) === 1;

            let itemsTableHtml = '';
            if (items.length > 0) {
                itemsTableHtml = `
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tên món ăn</th>
                                <th class="text-center" style="width: 70px;">SL</th>
                                <th class="text-end" style="width: 120px;">Đơn giá</th>
                                <th class="text-end" style="width: 140px;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map(it => `
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">${it.name}</div>
                                        ${it.comment ? `<small class="text-secondary fst-italic">${it.comment}</small>` : ''}
                                    </td>
                                    <td class="text-center fw-bold">${it.qty}</td>
                                    <td class="text-end">${Number(it.price).toLocaleString('vi-VN')} ₫</td>
                                    <td class="text-end fw-bold text-success">${Number(it.subtotal).toLocaleString('vi-VN')} ₫</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                `;
            } else {
                itemsTableHtml = '<div class="alert alert-light text-center">Không có chi tiết từng món.</div>';
            }

            body.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">HÓA ĐƠN #${s.session_code}</h5>
                        <div class="small text-muted">Bàn: <strong class="text-danger">${s.table_name || 'Bàn'}</strong> (${s.zone_name || 'Trong nhà'})</div>
                    </div>
                    <div>
                        ${isTest
                            ? '<span class="badge bg-warning text-dark fs-6 py-2 px-3 border border-warning"><i class="fa-solid fa-vial me-1"></i>DỮ LIỆU TEST</span>'
                            : '<span class="badge bg-success fs-6 py-2 px-3"><i class="fa-solid fa-circle-check me-1"></i>ĐƠN CHÍNH THỨC</span>'
                        }
                    </div>
                </div>

                <div class="row g-2 mb-3 small">
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Giờ mở bàn:</span>
                            <strong>${s.opened_at ? s.opened_at.substring(11, 16) : '--:--'}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Giờ thanh toán:</span>
                            <strong>${s.closed_at ? s.closed_at.substring(11, 16) : '--:--'}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Phương thức TT:</span>
                            <strong>${s.payment_method === 'bamboo_bank' ? '🏦 VietQR' : (s.payment_method === 'bamboo_card' ? '💳 Thẻ' : '💵 Tiền mặt')}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted d-block">Tổng cộng:</span>
                            <strong class="text-success fs-6">${Number(s.total_amount).toLocaleString('vi-VN')} ₫</strong>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold mb-2"><i class="fa-solid fa-list-check me-1 text-warning"></i>Danh Sách Món Đã Dùng</h6>
                ${itemsTableHtml}

                <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Tiền giảm giá: <strong class="text-danger">-${Number(s.discount_amount || 0).toLocaleString('vi-VN')} ₫</strong></div>
                        ${s.notes ? `<div class="small text-secondary fst-italic">Ghi chú: ${s.notes}</div>` : ''}
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Thực thu:</div>
                        <div class="fs-4 fw-bold text-success">${Number(s.total_amount).toLocaleString('vi-VN')} ₫</div>
                    </div>
                </div>
            `;

            menu.innerHTML = `
                <li><a class="dropdown-item" href="${res.reprint_url_vi}&paper=80mm" target="_blank">🇻🇳 Tiếng Việt (Mặc định 80mm)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_en}&paper=80mm" target="_blank">🇬🇧 English</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_ru}&paper=80mm" target="_blank">🇷🇺 Русский (Nga)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_de}&paper=80mm" target="_blank">🇩🇪 Deutsch (Đức)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_fr}&paper=80mm" target="_blank">🇫🇷 Français (Pháp)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_ja}&paper=80mm" target="_blank">🇯🇵 日本語 (Nhật)</a></li>
                <li><a class="dropdown-item" href="${res.reprint_url_ko}&paper=80mm" target="_blank">🇰🇷 한국어 (Hàn)</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-secondary small" href="${res.reprint_url_vi}&paper=58mm" target="_blank">🖨️ Khổ in 58mm (Máy cầm tay Sunmi)</a></li>
            `;

        } catch (e) {
            body.innerHTML = `<div class="alert alert-danger">Lỗi kết nối máy chủ: ${e.message}</div>`;
        }
    }

    function openEditBillModal(sessionId, sessionCode, payMethod, totalAmount, discountAmount, isTest, notes) {
        document.getElementById('editBillSessionId').value = sessionId;
        document.getElementById('editBillCode').value = '#' + sessionCode;
        document.getElementById('editBillPaymentMethod').value = payMethod || 'cod';
        document.getElementById('editBillTotalAmount').value = totalAmount || 0;
        document.getElementById('editBillDiscountAmount').value = discountAmount || 0;
        document.getElementById('editBillNotes').value = notes || '';
        document.getElementById('editBillIsTest').checked = parseInt(isTest) === 1;

        new bootstrap.Modal(document.getElementById('editBillModal')).show();
    }

    async function submitEditBill() {
        const sessionId = document.getElementById('editBillSessionId').value;
        const payMethod = document.getElementById('editBillPaymentMethod').value;
        const total = parseFloat(document.getElementById('editBillTotalAmount').value) || 0;
        const discount = parseFloat(document.getElementById('editBillDiscountAmount').value) || 0;
        const notes = document.getElementById('editBillNotes').value;
        const isTest = document.getElementById('editBillIsTest').checked ? 1 : 0;

        showCmsToast('⏳ Đang lưu thông tin hóa đơn...');
        try {
            const data = await callCmsApi({
                action: 'update_session',
                session_id: sessionId,
                payment_method: payMethod,
                total_amount: total,
                discount_amount: discount,
                notes: notes,
                is_test: isTest
            });
            if (data.ok) {
                showCmsToast('✅ ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('editBillModal'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('revenue'), 500);
            } else {
                alert(data.message || 'Lỗi khi cập nhật hóa đơn');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function deleteBill(sessionId, sessionCode, isTest) {
        const confirmMsg = isTest
            ? `Bạn có chắc muốn xóa vĩnh viễn hóa đơn TEST #${sessionCode} này không?`
            : `CẢNH BÁO: Hóa đơn #${sessionCode} là HÓA ĐƠN THỰC TẾ!\nNếu xóa, doanh thu của nhà hàng sẽ bị trừ đi số tiền tương ứng.\n\nBạn có chắc chắn muốn xóa không?`;

        if (!confirm(confirmMsg)) return;

        showCmsToast('⏳ Đang xóa hóa đơn...');
        try {
            const data = await callCmsApi({
                action: 'delete_session',
                session_id: sessionId
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                const row = document.getElementById('bill-row-' + sessionId);
                if (row) {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                }
            } else {
                alert(data.message || 'Lỗi khi xóa hóa đơn');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function bulkDeleteTestBills() {
        if (!confirm('Bạn có chắc chắn muốn XÓA SẠCH TẤT CẢ các hóa đơn Test/Thử nghiệm trong hệ thống?\nThao tác này sẽ làm sạch hoàn toàn dữ liệu và không ảnh hưởng đến doanh thu thật.')) {
            return;
        }

        showCmsToast('⏳ Đang dọn sạch các hóa đơn test...');
        try {
            const data = await callCmsApi({
                action: 'bulk_delete_test_sessions'
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                setTimeout(() => reloadCurrentCmsTab('revenue'), 600);
            } else {
                alert(data.message || 'Lỗi khi xóa hóa đơn test');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function markAllCurrentAsTest() {
        if (!confirm('BẠN CÓ CHẮC MUỐN ĐÁNH DẤU TẤT CẢ CÁC ĐƠN HIỆN CÓ LÀ DỮ LIỆU TEST?\n\n• Toàn bộ hóa đơn cũ sẽ được chuyển sang nhóm "Dữ liệu Test".\n• Doanh thu thực tế của nhà hàng sẽ được đưa về 0 ₫ chuẩn xác để bắt đầu kinh doanh thật.\n• Các hóa đơn cũ vẫn được lưu trong tab Test và có thể xem/in lại khi cần.')) {
            return;
        }

        showCmsToast('⏳ Đang đánh dấu các đơn cũ thành test...');
        try {
            const data = await callCmsApi({
                action: 'mark_all_current_as_test'
            });
            if (data.ok) {
                showCmsToast('🏷️ ' + data.message);
                setTimeout(() => reloadCurrentCmsTab('revenue'), 600);
            } else {
                alert(data.message || 'Lỗi khi đánh dấu');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }


    // ==========================================
    // VIP CUSTOMERS & LOYALTY JAVASCRIPT
    // ==========================================

    function filterCustomersTable() {
        const tier = document.getElementById('filterCustomerTier')?.value || 'all';
        const kw = (document.getElementById('searchCustomerInput')?.value || '').trim().toLowerCase();
        const rows = document.querySelectorAll('#customersTable .customer-row');

        rows.forEach(r => {
            const rowTier = r.getAttribute('data-tier');
            const rowSearch = r.getAttribute('data-search') || '';

            let matchTier = true;
            if (tier !== 'all' && rowTier !== tier) matchTier = false;

            let matchSearch = true;
            if (kw !== '' && !rowSearch.includes(kw)) matchSearch = false;

            r.style.display = (matchTier && matchSearch) ? '' : 'none';
        });
    }

    function openCustomerModal() {
        document.getElementById('custModalId').value = '0';
        document.getElementById('custModalPhone').value = '';
        document.getElementById('custModalName').value = '';
        document.getElementById('custModalEmail').value = '';
        document.getElementById('custModalTier').value = 'silver';
        document.getElementById('custModalDiscountRate').value = '5';
        document.getElementById('custModalPoints').value = '0';
        document.getElementById('custModalTotalSpent').value = '0';
        document.getElementById('custModalNotes').value = '';
        document.getElementById('customerEditModalTitle').innerHTML = '<i class="fa-solid fa-user-plus me-2 text-warning"></i>Thêm Mới Thành Viên VIP';

        new bootstrap.Modal(document.getElementById('customerEditModal')).show();
    }

    function editCustomer(c) {
        document.getElementById('custModalId').value = c.id;
        document.getElementById('custModalPhone').value = c.phone || '';
        document.getElementById('custModalName').value = c.name || '';
        document.getElementById('custModalEmail').value = c.email || '';
        document.getElementById('custModalTier').value = c.tier || 'silver';
        document.getElementById('custModalDiscountRate').value = c.discount_rate || 5;
        document.getElementById('custModalPoints').value = c.points || 0;
        document.getElementById('custModalTotalSpent').value = c.total_spent || 0;
        document.getElementById('custModalNotes').value = c.notes || '';
        document.getElementById('customerEditModalTitle').innerHTML = '<i class="fa-solid fa-user-pen me-2 text-warning"></i>Chỉnh Sửa Thành Viên VIP: ' + c.name;

        new bootstrap.Modal(document.getElementById('customerEditModal')).show();
    }

    function autoFillTierDiscount(tier) {
        const rates = { 'bronze': 0, 'silver': 5, 'gold': 10, 'diamond': 15 };
        document.getElementById('custModalDiscountRate').value = rates[tier] !== undefined ? rates[tier] : 5;
    }

    async function submitCustomerModal() {
        const id = document.getElementById('custModalId').value;
        const phone = document.getElementById('custModalPhone').value.trim();
        const name = document.getElementById('custModalName').value.trim();
        const email = document.getElementById('custModalEmail').value.trim();
        const tier = document.getElementById('custModalTier').value;
        const rate = document.getElementById('custModalDiscountRate').value;
        const points = document.getElementById('custModalPoints').value;
        const spent = document.getElementById('custModalTotalSpent').value;
        const notes = document.getElementById('custModalNotes').value.trim();

        if (!phone || !name) {
            alert('Vui lòng nhập họ tên và số điện thoại!');
            return;
        }

        showCmsToast('⏳ Đang lưu hồ sơ thành viên VIP...');
        try {
            const data = await callCmsApi({
                action: 'save_customer',
                id: id,
                phone: phone,
                name: name,
                email: email,
                tier: tier,
                discount_rate: rate,
                points: points,
                total_spent: spent,
                notes: notes
            });

            if (data.ok) {
                showCmsToast('✅ ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('customerEditModal'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('customers'), 500);
            } else {
                alert(data.message || 'Lỗi lưu khách hàng');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function deleteCustomer(id, name) {
        if (!confirm(`Bạn có chắc chắn muốn xóa thành viên VIP "${name}" không?`)) return;

        showCmsToast('⏳ Đang xóa...');
        try {
            const data = await callCmsApi({
                action: 'delete_customer',
                id: id
            });
            if (data.ok) {
                showCmsToast('🗑️ ' + data.message);
                document.getElementById('customer-row-' + id)?.remove();
            } else {
                alert(data.message || 'Lỗi khi xóa');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function sendZReportNow() {
        const token = prompt('Nhập Telegram Bot Token (hoặc để trống nếu đã lưu trong hệ thống):');
        const chatId = prompt('Nhập Telegram Chat ID người nhận:');

        showCmsToast('⏳ Đang tổng hợp báo cáo tài chính & gửi Telegram...');
        try {
            const data = await callCmsApi({
                action: 'send_zreport_now',
                bot_token: token,
                chat_id: chatId
            });
            if (data.ok) {
                alert('✅ THÀNH CÔNG!\n\n' + data.message);
                showCmsToast('🚀 ' + data.message);
            } else {
                alert('❌ Thất bại: ' + (data.message || 'Lỗi gửi Telegram'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    async function deployVietnameseCore() {
        if (!confirm('BẠN CÓ CHẮC MUỐN KÍCH HOẠT VIỆT HÓA TASTYIGNITER CORE?\n\nToàn bộ giao diện quản trị hệ thống Core (/admin) sẽ được áp dụng bộ dịch tiếng Việt chuẩn xác.')) return;

        showCmsToast('⏳ Đang thiết lập ngôn ngữ Tiếng Việt cho TastyIgniter Core...');
        try {
            const data = await callCmsApi({
                action: 'deploy_vietnamese_core'
            });
            if (data.ok) {
                alert('✅ ' + data.message);
                showCmsToast('🇻🇳 ' + data.message);
            } else {
                alert(data.message || 'Lỗi kích hoạt');
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ');
        }
    }

    // ==========================================
    // SUNSET HAPPY HOUR & DEPOSIT CONTROLS
    // ==========================================
    function setHhRate(rate) {
        const inp = document.getElementById('hhRateInput');
        if (inp) {
            inp.value = rate;
            updateHhPreview();
        }
    }

    function updateHhPreview() {
        const rate = document.getElementById('hhRateInput')?.value || '15';
        const start = document.getElementById('hhStartInput')?.value || '16:30';
        const end = document.getElementById('hhEndInput')?.value || '18:00';
        const title = document.getElementById('hhTitleViInput')?.value || 'Giờ Vàng Hoàng Hôn Biển Ông Lang';

        if (document.getElementById('hhRateBadge')) document.getElementById('hhRateBadge').innerText = '-' + rate + '%';
        if (document.getElementById('prevHhHours')) document.getElementById('prevHhHours').innerText = start + ' – ' + end + ' Hàng Ngày';
        if (document.getElementById('prevHhRateSpan')) document.getElementById('prevHhRateSpan').innerText = rate + '%';
        if (document.getElementById('prevHhRateSpan2')) document.getElementById('prevHhRateSpan2').innerText = rate + '%';
        if (document.getElementById('prevHhTitle')) document.getElementById('prevHhTitle').innerHTML = title + ' — Giảm Ngay <span class="text-warning">' + rate + '%</span>';
    }

    async function toggleCmsDishSoldOut(menuId, isSoldOut, dishName) {
        try {
            const res = await callCmsApi({
                action: 'toggle_dish_sold_out',
                menu_id: menuId,
                is_sold_out: isSoldOut
            });
            if (res.ok) {
                showCmsToast('✅ ' + res.message);
                const row = document.getElementById('dish-row-' + menuId);
                if (row) {
                    row.setAttribute('data-sold-out', isSoldOut ? '1' : '0');
                }
                const cell = document.getElementById('dish-soldout-cell-' + menuId);
                if (cell) {
                    const safeName = dishName.replace(/'/g, "\\'");
                    if (isSoldOut) {
                        cell.innerHTML = `
                            <button type="button" class="btn btn-sm btn-danger fw-bold text-nowrap rounded-pill px-3 shadow-sm" onclick="toggleCmsDishSoldOut(${menuId}, 0, '${safeName}')" title="Nhấp để mở bán lại món này">
                                <i class="fa-solid fa-circle-xmark me-1"></i> Tạm Hết Món
                            </button>
                        `;
                    } else {
                        cell.innerHTML = `
                            <button type="button" class="btn btn-sm btn-outline-success fw-bold text-nowrap rounded-pill px-3" onclick="toggleCmsDishSoldOut(${menuId}, 1, '${safeName}')" title="Nhấp để báo tạm hết món">
                                <i class="fa-solid fa-circle-check text-success me-1"></i> Còn Món (Đang Bán)
                            </button>
                        `;
                    }
                }
                updateDishCounters();
                applyCmsMenuFilters();
            } else {
                alert(res.message || 'Lỗi khi cập nhật trạng thái món');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    async function confirmReservationDeposit(resId, customerName, resCode) {
        if (!confirm(`Xác nhận khách "${customerName}" (#${resCode}) đã thanh toán tiền cọc thành công?`)) return;

        try {
            const res = await callCmsApi({
                action: 'confirm_reservation_deposit',
                reservation_id: resId
            });
            if (res.ok) {
                showCmsToast('✅ ' + res.message);
                document.querySelectorAll('.reservation-deposit-cell-' + resId).forEach(cell => {
                    cell.innerHTML = `
                        <span class="badge bg-success-subtle text-success border border-success fw-bold p-1 d-block mb-1">
                            <i class="fa-solid fa-check-circle me-1"></i> Đã Cọc
                        </span>
                        <small class="text-muted" style="font-size: 10px;">Vừa xác nhận cọc</small>
                    `;
                });
                document.querySelectorAll('.btn-confirm-deposit-' + resId).forEach(btn => btn.remove());
            } else {
                alert(res.message || 'Lỗi khi xác nhận cọc');
            }
        } catch (e) {
            alert('Lỗi kết nối: ' + e.message);
        }
    }


    // ==========================================
    // TAB 7: TABLE QR MANAGEMENT JAVASCRIPT
    // ==========================================
    function filterTableCards(zone, btn) {
        document.querySelectorAll('#tab-qr .btn-group .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const cards = document.querySelectorAll('.table-card-item');
        cards.forEach(c => {
            if (zone === 'all' || c.getAttribute('data-zone') === zone) {
                c.style.display = '';
            } else {
                c.style.display = 'none';
            }
        });
    }

    function searchTableCards() {
        const q = (document.getElementById('searchTableQrInput')?.value || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.table-card-item');
        cards.forEach(c => {
            const data = (c.getAttribute('data-search') || '').toLowerCase();
            if (!q || data.includes(q)) {
                c.style.display = '';
            } else {
                c.style.display = 'none';
            }
        });
    }

    function onTableZoneChange(zone) {
        const znInput = document.getElementById('editTableZoneName');
        if (znInput) {
            znInput.value = zone === 'indoor' ? 'Trong Nhà' : 'Bãi Cát';
        }
    }

    function generateRandomTableToken() {
        const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        let res = '';
        for (let i = 0; i < 12; i++) {
            res += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('editTableQrToken').value = res;
    }

    function openEditTableQrModal(table) {
        document.getElementById('editTableId').value = table.id;
        document.getElementById('editTableName').value = table.name || '';
        document.getElementById('editTableCode').value = table.table_code || '';
        document.getElementById('editTableZoneCode').value = table.zone_code || 'beach';
        document.getElementById('editTableZoneName').value = table.zone_name || (table.zone_code === 'indoor' ? 'Trong Nhà' : 'Bãi Cát');
        document.getElementById('editTableMinCap').value = table.min_capacity || 2;
        document.getElementById('editTableMaxCap').value = table.max_capacity || 6;
        document.getElementById('editTableQrToken').value = table.qr_token || '';
        document.getElementById('editTableIsEnabled').checked = !!parseInt(table.is_enabled);

        new bootstrap.Modal(document.getElementById('modalEditTableQr')).show();
    }

    async function submitEditTableQr() {
        const id = document.getElementById('editTableId').value;
        const name = document.getElementById('editTableName').value.trim();
        const code = document.getElementById('editTableCode').value.trim().toLowerCase();
        const zoneCode = document.getElementById('editTableZoneCode').value;
        const zoneName = document.getElementById('editTableZoneName').value.trim();
        const minCap = document.getElementById('editTableMinCap').value;
        const maxCap = document.getElementById('editTableMaxCap').value;
        const qrToken = document.getElementById('editTableQrToken').value.trim();
        const isEnabled = document.getElementById('editTableIsEnabled').checked ? 1 : 0;

        if (!name || !code) {
            alert('Vui lòng nhập Tên bàn và Mã bàn!');
            return;
        }

        try {
            const data = await callCmsApi({
                action: 'update_table_qr_info',
                table_id: id,
                name: name,
                table_code: code,
                zone_code: zoneCode,
                zone_name: zoneName,
                min_capacity: minCap,
                max_capacity: maxCap,
                qr_token: qrToken,
                is_enabled: isEnabled
            });
            if (data && data.ok) {
                showCmsToast(data.message || 'Đã lưu thông tin bàn thành công!');
                bootstrap.Modal.getInstance(document.getElementById('modalEditTableQr'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('qr'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể lưu bàn'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    function openAddTableQrModal() {
        document.getElementById('addTableName').value = '';
        document.getElementById('addTableCode').value = '';
        document.getElementById('addTableZoneCode').value = 'beach';
        document.getElementById('addTableMaxCap').value = 6;
        new bootstrap.Modal(document.getElementById('modalAddTableQr')).show();
    }

    async function submitAddTableQr() {
        const name = document.getElementById('addTableName').value.trim();
        const code = document.getElementById('addTableCode').value.trim().toLowerCase();
        const zoneCode = document.getElementById('addTableZoneCode').value;
        const maxCap = document.getElementById('addTableMaxCap').value;

        if (!name) {
            alert('Vui lòng nhập Tên bàn mới!');
            return;
        }

        try {
            const data = await callCmsApi({
                action: 'add_table',
                name: name,
                table_code: code,
                zone_code: zoneCode,
                zone_name: zoneCode === 'indoor' ? 'Trong Nhà' : 'Bãi Cát',
                max_capacity: maxCap
            });
            if (data && data.ok) {
                showCmsToast(data.message || 'Đã tạo bàn mới thành công!');
                bootstrap.Modal.getInstance(document.getElementById('modalAddTableQr'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('qr'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể tạo bàn mới'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function deleteTableQr(id, name) {
        if (!confirm(`Bạn có chắc chắn muốn xóa "${name}" khỏi hệ thống?`)) return;
        try {
            const data = await callCmsApi({ action: 'delete_table', table_id: id });
            if (data && data.ok) {
                showCmsToast(data.message);
                setTimeout(() => reloadCurrentCmsTab('qr'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể xóa bàn'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function toggleTableEnabledStatus(id, checkbox) {
        const isEnabled = checkbox.checked ? 1 : 0;
        try {
            const data = await callCmsApi({ action: 'toggle_table_enabled', table_id: id, is_enabled: isEnabled });
            if (data && data.ok) {
                showCmsToast(data.message);
            } else {
                checkbox.checked = !isEnabled;
                alert('Lỗi: ' + (data?.message || 'Không thể đổi trạng thái'));
            }
        } catch (e) {
            checkbox.checked = !isEnabled;
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    function openSingleTableQrPrint(name, code, token, zone) {
        const qrUrl = window.location.origin + '/t/' + code + '?token=' + token;
        const printWindow = window.open('', '_blank', 'width=500,height=650');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>In Thẻ QR ${name} - Bamboo Restaurant</title>
                <style>
                    body { font-family: 'Segoe UI', system-ui, sans-serif; text-align: center; margin: 30px; background: #FFFDF9; color: #1A1614; }
                    .standee { border: 3px solid #2D5A27; border-radius: 20px; padding: 30px 20px; max-width: 360px; margin: 0 auto; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
                    .logo { font-size: 24px; font-weight: 900; color: #2D5A27; letter-spacing: 2px; }
                    .sub { font-size: 13px; color: #D4A359; font-weight: bold; margin-bottom: 20px; }
                    .table-name { font-size: 32px; font-weight: 900; color: #DC2626; margin: 15px 0 5px; }
                    .zone { display: inline-block; background: #2D5A27; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 12px; margin-bottom: 15px; }
                    .qr-img { width: 220px; height: 220px; border: 2px solid #D4A359; border-radius: 12px; padding: 6px; }
                    .instruction { font-size: 14px; font-weight: bold; margin-top: 15px; color: #1A1614; }
                    .url { font-size: 11px; color: #666; margin-top: 8px; word-break: break-all; }
                    @media print { .no-print { display: none !important; } }
                </style>
            </head>
            <body>
                <div class="no-print" style="margin-bottom: 20px;">
                    <button onclick="window.print()" style="padding: 10px 24px; background: #2D5A27; color: #fff; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 16px;">🖨️ In Thẻ Bàn Này</button>
                </div>
                <div class="standee">
                    <div class="logo">BAMBOO RESTAURANT</div>
                    <div class="sub">PHÚ QUỐC ISLAND</div>
                    <div class="table-name">${name}</div>
                    <div class="zone">${zone}</div>
                    <div><img class="qr-img" src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(qrUrl)}"></div>
                    <div class="instruction">Quét Mã QR Bằng Camera Điện Thoại<br>Để Xem Thực Đơn & Đặt Món</div>
                    <div class="url">${qrUrl}</div>
                </div>
            </body>
            </html>
        `);
        printWindow.document.close();
    }

    // ==========================================
    // TAB 10: WI-FI INTERNET QR JAVASCRIPT
    // ==========================================
    function updateWifiQrPreviewInModal() {
        const ssid = document.getElementById('wifiNetSsid')?.value.trim() || 'Bamboo_Guest';
        const pass = document.getElementById('wifiNetPassword')?.value || '';
        let sec = (document.getElementById('wifiNetSecurity')?.value || 'WPA').toUpperCase();
        if (sec !== 'WPA' && sec !== 'WEP' && sec !== 'NOPASS') sec = 'WPA';

        const cleanSsid = ssid.replace(/([\\;,:"])/g, '\\$1');
        let str = '';
        if (sec === 'NOPASS' || !pass) {
            str = `WIFI:T:nopass;S:${cleanSsid};;`;
        } else {
            const cleanPass = pass.replace(/([\\;,:"])/g, '\\$1');
            str = `WIFI:T:${sec};S:${cleanSsid};P:${cleanPass};;`;
        }

        const previewEl = document.getElementById('wifiModalQrStringPreview');
        if (previewEl) previewEl.textContent = str;

        const imgEl = document.getElementById('wifiModalQrPreviewImg');
        if (imgEl) {
            imgEl.src = `https://api.qrserver.com/v1/create-qr-code/?size=280x280&ecc=M&margin=1&data=${encodeURIComponent(str)}`;
        }
    }

    function generateRandomWifiPass() {
        const chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        let res = 'bamboo';
        for (let i = 0; i < 4; i++) {
            res += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('wifiNetPassword').value = res;
        updateWifiQrPreviewInModal();
    }

    function openAddWifiModal() {
        document.getElementById('wifiNetId').value = 0;
        document.getElementById('modalWifiTitle').innerHTML = '<i class="fa-solid fa-wifi me-2"></i>Thêm Mạng Wi-Fi / Modem Mới';
        document.getElementById('wifiNetName').value = '';
        document.getElementById('wifiNetSsid').value = 'Bamboo Restaurant_Guest';
        document.getElementById('wifiNetPassword').value = 'bamboo6868';
        document.getElementById('wifiNetSecurity').value = 'WPA';
        document.getElementById('wifiNetLocation').value = 'Khu Vực Bãi Cát';
        document.getElementById('wifiNetNotes').value = 'Băng tần 5GHz tốc độ cao dành cho khách hàng';
        document.getElementById('wifiNetIsActive').checked = true;

        updateWifiQrPreviewInModal();
        new bootstrap.Modal(document.getElementById('modalWifiNetwork')).show();
    }

    function openEditWifiModal(net) {
        document.getElementById('wifiNetId').value = net.id;
        document.getElementById('modalWifiTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Sửa Thông Tin & Đổi Mật Khẩu Wi-Fi: ' + net.ssid;
        document.getElementById('wifiNetName').value = net.name || '';
        document.getElementById('wifiNetSsid').value = net.ssid || '';
        document.getElementById('wifiNetPassword').value = net.password || '';
        document.getElementById('wifiNetSecurity').value = net.security_type || 'WPA';
        document.getElementById('wifiNetLocation').value = net.location || '';
        document.getElementById('wifiNetNotes').value = net.notes || '';
        document.getElementById('wifiNetIsActive').checked = !!parseInt(net.is_active);

        updateWifiQrPreviewInModal();
        new bootstrap.Modal(document.getElementById('modalWifiNetwork')).show();
    }

    async function submitWifiNetworkForm() {
        const id = document.getElementById('wifiNetId').value;
        const name = document.getElementById('wifiNetName').value.trim();
        const ssid = document.getElementById('wifiNetSsid').value.trim();
        const password = document.getElementById('wifiNetPassword').value;
        const security = document.getElementById('wifiNetSecurity').value;
        const location = document.getElementById('wifiNetLocation').value.trim();
        const notes = document.getElementById('wifiNetNotes').value.trim();
        const isActive = document.getElementById('wifiNetIsActive').checked ? 1 : 0;

        if (!name || !ssid) {
            alert('Vui lòng nhập Tên vị trí và Tên Wi-Fi (SSID)!');
            return;
        }

        try {
            const data = await callCmsApi({
                action: 'save_wifi_network',
                id: id,
                name: name,
                ssid: ssid,
                password: password,
                security_type: security,
                location: location,
                notes: notes,
                is_active: isActive
            });
            if (data && data.ok) {
                showCmsToast(data.message);
                bootstrap.Modal.getInstance(document.getElementById('modalWifiNetwork'))?.hide();
                setTimeout(() => reloadCurrentCmsTab('wifi'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể lưu mạng Wi-Fi'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function deleteWifiNetwork(id, ssid) {
        if (!confirm(`Bạn có chắc chắn muốn xóa mạng Wi-Fi "${ssid}" khỏi hệ thống?`)) return;
        try {
            const data = await callCmsApi({ action: 'delete_wifi_network', id: id });
            if (data && data.ok) {
                showCmsToast(data.message);
                setTimeout(() => reloadCurrentCmsTab('wifi'), 600);
            } else {
                alert('Lỗi: ' + (data?.message || 'Không thể xóa'));
            }
        } catch (e) {
            alert('Lỗi kết nối máy chủ: ' + e.message);
        }
    }

    async function toggleWifiActiveStatus(id, checkbox) {
        const isActive = checkbox.checked ? 1 : 0;
        try {
            const data = await callCmsApi({ action: 'toggle_wifi_active', id: id, is_active: isActive });
            if (data && data.ok) {
                showCmsToast(data.message);
            } else {
                checkbox.checked = !isActive;
                alert('Lỗi: ' + (data?.message || 'Không thể đổi trạng thái'));
            }
        } catch (e) {
            checkbox.checked = !isActive;
            alert('Lỗi kết nối: ' + e.message);
        }
    }

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<i class="fa-regular fa-eye-slash"></i>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<i class="fa-regular fa-eye"></i>';
        }
    }

    function copyWifiText(text, label) {
        navigator.clipboard.writeText(text).then(() => {
            showCmsToast(`Đã sao chép ${label}: ${text}`);
        }).catch(() => {
            prompt(`Sao chép ${label}:`, text);
        });
    }

</script>
</body>
</html>
