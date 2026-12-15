@php
    $tokenSuffix = !empty($staffToken) ? ('?token=' . urlencode((string) $staffToken)) : '';
@endphp
<header class="admin-topbar bg-white border-bottom px-3 px-lg-4 py-2 sticky-top shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <!-- Nút mở Sidebar trên Mobile / Tablet -->
            <button type="button" class="btn btn-sm btn-dark d-lg-none px-2 py-1 fw-bold text-warning border-warning" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar">
                <i class="fa-solid fa-bars me-1"></i>15 Mục
            </button>

            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width: 38px; height: 38px; background: #10281A; color: {{ $currentScreen['color'] ?? '#D4A359' }};">
                    <i class="fa-solid {{ $currentScreen['icon'] ?? 'fa-sliders' }} fs-5"></i>
                </span>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border d-none d-sm-inline-block" style="font-size: 11px;">
                            {{ $currentScreen['group_title'] ?? 'Quản trị' }}
                        </span>
                        <h5 class="mb-0 fw-bold text-dark" style="font-size: 1.05rem;">
                            {{ $currentScreen['title'] ?? 'Quản Trị Nhà Hàng Bamboo' }}
                        </h5>
                    </div>
                    <small class="text-muted d-none d-md-block" style="font-size: 12px;">
                        {{ $currentScreen['subtitle'] ?? '' }}
                    </small>
                </div>
            </div>
        </div>

        <!-- Cụm nút mở nhanh màn hình vận hành (Gọn gàng, tách biệt) -->
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span id="offlineOutboxBadge" class="badge bg-warning text-dark d-none" style="cursor:pointer;" onclick="if(typeof syncOfflineExpenseOutbox==='function') syncOfflineExpenseOutbox();">
                <i class="fa-solid fa-cloud-arrow-up me-1"></i> <span id="offlineOutboxCount">0</span> đơn chờ mạng
            </span>

            <a href="/pos{{ $tokenSuffix }}" class="btn btn-sm btn-warning fw-bold text-dark shadow-sm">
                <i class="fa-solid fa-cash-register me-1"></i> Mở POS
            </a>
            <a href="/pos-app{{ $tokenSuffix }}" class="btn btn-sm btn-outline-success fw-bold d-none d-sm-inline-block">
                <i class="fa-solid fa-mobile-screen-button me-1"></i> Mobile POS
            </a>
            <a href="/pos/kds{{ $tokenSuffix }}" class="btn btn-sm btn-outline-danger fw-bold d-none d-md-inline-block">
                <i class="fa-solid fa-fire-burner me-1"></i> Bếp & Bar (KDS)
            </a>
            <a href="/" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold d-none d-xl-inline-block">
                <i class="fa-solid fa-globe me-1"></i> Xem Website
            </a>
        </div>
    </div>
</header>
