@php
    $isOwnerDashScreen = ($activeScreen ?? '') === 'dashboard';
    $isNewReservationsScreen = ($activeScreen ?? '') === 'reservations' && request()->query('v') !== 'old';
    $isNewExpensesScreen = ($activeScreen ?? '') === 'expenses' && request()->query('v') !== 'old';
    $isNewSalesScreen = ($activeScreen ?? '') === 'sales' && request()->query('v') !== 'old';
    $isNewMenuPrintersScreen = ($activeScreen ?? '') === 'menu-printers';
    $isNewWebsiteQrScreen = ($activeScreen ?? '') === 'website-qr';
    $vnTodayDm = now()->timezone('Asia/Ho_Chi_Minh')->format('d/m');
@endphp
<header class="admin-topbar bg-white border-bottom px-2 px-lg-4 py-2 sticky-top shadow-sm {{ ($isNewReservationsScreen || $isNewExpensesScreen || $isNewSalesScreen || $isNewMenuPrintersScreen || $isNewWebsiteQrScreen) ? 'd-none d-lg-block' : '' }}" style="{{ $isOwnerDashScreen ? 'background:#FFFFFF !important;' : '' }}">
    @if($isOwnerDashScreen)
        {{-- R4: Compact single-row mobile header (<992px) saving vertical space so KPIs fit above fold --}}
        <div class="d-flex d-lg-none align-items-center justify-content-between gap-2" style="flex-wrap: nowrap !important;">
            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1" style="flex-wrap: nowrap !important;">
                <button type="button" class="btn btn-dark border-warning text-warning d-inline-flex align-items-center justify-content-center flex-shrink-0 p-0" style="width:44px; height:44px; border-radius:12px;" data-bs-toggle="offcanvas" data-bs-target="#bambooAdminMobileSidebar" aria-label="Menu 15 mục">
                    <i class="fa-solid fa-bars fs-6"></i>
                </button>
                <div class="min-w-0">
                    <div class="fw-bold text-dark text-truncate" style="font-size:15px; line-height:1.2; color:#14221B !important;">
                        Bamboo <span class="fw-semibold" style="color:#0E7C86;">· {{ $vnTodayDm }}</span>
                    </div>
                    <div class="text-truncate" id="odUpdatedMobileLine" style="font-size:11px; color:#5B645F; line-height:1.25;">
                        Cập nhật lúc --:-- · tự làm mới mỗi phút
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0" style="flex-wrap: nowrap !important;">
                <a href="/pos" class="btn btn-warning text-dark fw-bold d-inline-flex align-items-center justify-content-center p-0 shadow-sm" style="width:44px; height:44px; border-radius:12px;" title="Mở POS" aria-label="Mở POS">
                    <i class="fa-solid fa-cash-register fs-6"></i>
                </a>
                @if(!empty($isOwnerSuperUser))
                    <button type="button" id="odRefreshBtnMobile" onclick="if(typeof refreshOwnerDashboard==='function') refreshOwnerDashboard(true);" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center p-0" style="width:44px; height:44px; border-radius:12px; border-color:#DDD6C8; color:#0E7C86; background:#FFFFFF;" title="Làm mới dữ liệu" aria-label="Làm mới">
                        <i class="fa-solid fa-rotate-right fs-6" id="odRefreshIconMobile"></i>
                    </button>
                @endif
            </div>
        </div>
    @endif

    <div class="{{ $isOwnerDashScreen ? 'd-none d-lg-flex' : 'd-flex' }} flex-wrap {{ ($isNewReservationsScreen || $isNewExpensesScreen || $isNewSalesScreen || $isNewMenuPrintersScreen || $isNewWebsiteQrScreen) ? 'justify-content-end' : 'justify-content-between' }} align-items-center gap-2">
        @unless($isNewReservationsScreen || $isNewExpensesScreen || $isNewSalesScreen || $isNewMenuPrintersScreen || $isNewWebsiteQrScreen)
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
        @endunless

        <!-- Cụm nút mở nhanh màn hình vận hành (Gọn gàng, tách biệt) -->
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span id="offlineOutboxBadge" class="badge bg-warning text-dark d-none" style="cursor:pointer;" onclick="if(typeof syncOfflineExpenseOutbox==='function') syncOfflineExpenseOutbox();">
                <i class="fa-solid fa-cloud-arrow-up me-1"></i> <span id="offlineOutboxCount">0</span> đơn chờ mạng
            </span>

            <a href="/pos" class="btn btn-sm btn-warning fw-bold text-dark shadow-sm">
                <i class="fa-solid fa-cash-register me-1"></i> Mở POS
            </a>
            <a href="/pos-app" class="btn btn-sm btn-outline-success fw-bold d-none d-sm-inline-block">
                <i class="fa-solid fa-mobile-screen-button me-1"></i> Mobile POS
            </a>
            <a href="/pos/kds" class="btn btn-sm btn-outline-danger fw-bold d-none d-md-inline-block">
                <i class="fa-solid fa-fire-burner me-1"></i> Bếp & Bar (KDS)
            </a>
            <a href="/" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold d-none d-xl-inline-block">
                <i class="fa-solid fa-globe me-1"></i> Xem Website
            </a>
        </div>
    </div>
</header>
