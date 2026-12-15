@php
    $tokenSuffix = !empty($staffToken) ? ('?token=' . urlencode((string) $staffToken)) : '';
@endphp
<div class="sidebar-brand d-flex align-items-center gap-2 px-3 py-2 border-bottom" style="border-color: rgba(212,163,89,0.28) !important;">
    <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo" style="height: 30px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
    <div class="overflow-hidden">
        <div class="fw-bold text-warning text-truncate" style="font-family: 'Playfair Display', serif; font-size: 14px; letter-spacing: 0.3px; line-height: 1.2;">
            BAMBOO ADMIN
        </div>
        <small class="text-white-50 d-block text-truncate" style="font-size: 10.5px; line-height: 1.2;">
            👤 {{ $staffUser->name ?? ($staff->name ?? 'Quản trị viên') }}
        </small>
    </div>
</div>

<div class="sidebar-nav-scroll px-2 py-2">
    @foreach($sidebarGroups as $gKey => $group)
        <div class="sidebar-group-block mb-2">
            <div class="sidebar-group-heading px-2 text-uppercase fw-bold" style="font-size: 9.5px; color: #D4A359; letter-spacing: 0.5px; margin-bottom: 3px;">
                {{ $group['title'] }}
            </div>
            <div class="d-flex flex-column" style="gap: 2px;">
                @foreach($group['items'] as $sKey => $item)
                    @php
                        $isActive = ($activeScreen ?? 'dashboard') === $sKey;
                        $href = $item['url'] . $tokenSuffix;
                    @endphp
                    <a href="{{ $href }}" class="sidebar-nav-item d-flex align-items-center gap-2 rounded-2 text-decoration-none {{ $isActive ? 'active' : '' }}" style="padding: 4.5px 8px;">
                        <span class="sidebar-item-icon d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 21px; height: 21px; background: {{ $isActive ? 'rgba(16,40,26,0.18)' : 'rgba(255,255,255,0.08)' }}; color: {{ $isActive ? '#10281A' : $item['color'] }};">
                            <i class="fa-solid {{ $item['icon'] }}" style="font-size: 11.5px;"></i>
                        </span>
                        <span class="text-truncate flex-grow-1" style="font-size: 12px; line-height: 1.25;">{{ $item['short_title'] }}</span>
                        @if($sKey === 'reservations' && !empty($stats['pending_reservations']))
                            <span class="badge rounded-pill bg-danger" style="font-size: 9.5px; padding: 2px 5px;">{{ $stats['pending_reservations'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="mt-2 pt-2 border-top px-1" style="border-color: rgba(255,255,255,0.12) !important;">
        <div class="sidebar-group-heading px-1 text-uppercase fw-bold" style="font-size: 9px; color: rgba(255,255,255,0.48); margin-bottom: 4px;">
            CÔNG CỤ IN & HỆ THỐNG
        </div>
        <div class="d-flex gap-1">
            <a href="/qr-tables{{ $tokenSuffix }}" target="_blank" class="sidebar-nav-item flex-fill d-flex align-items-center justify-content-center gap-1 py-1 px-1 rounded-2 text-decoration-none" title="In Bảng Mã QR Bàn" style="background: rgba(255,255,255,0.05);">
                <i class="fa-solid fa-qrcode text-warning" style="font-size: 11px;"></i>
                <span style="font-size: 11px;">QR Bàn</span>
            </a>
            <a href="/admin/wifi-qr-print{{ $tokenSuffix }}" target="_blank" class="sidebar-nav-item flex-fill d-flex align-items-center justify-content-center gap-1 py-1 px-1 rounded-2 text-decoration-none" title="In Standee QR Wi-Fi" style="background: rgba(255,255,255,0.05);">
                <i class="fa-solid fa-wifi text-info" style="font-size: 11px;"></i>
                <span style="font-size: 11px;">QR Wi-Fi</span>
            </a>
            <a href="/admin/dashboard" class="sidebar-nav-item flex-fill d-flex align-items-center justify-content-center gap-1 py-1 px-1 rounded-2 text-decoration-none" title="TastyIgniter Core" style="background: rgba(255,255,255,0.05);">
                <i class="fa-solid fa-gauge-high text-white-50" style="font-size: 11px;"></i>
                <span style="font-size: 11px;">TI Core</span>
            </a>
        </div>
    </div>
</div>
