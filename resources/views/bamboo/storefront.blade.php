@php
    $mode = $mode ?? (!empty($activeTable) ? 'qr_table' : 'public');
    $isQrMode = ($mode === 'qr_table' && !empty($activeTable));
    $isStaffLoggedIn = $isStaffLoggedIn ?? false;
    $cms = $cms ?? [];

    $heroBadgeVi = $cms['hero_badge_vi'] ?? 'DINH BÀ, BÃI BIỂN ÔNG LANG • PHÚ QUỐC';
    $heroBadgeEn = $cms['hero_badge_en'] ?? 'DINH BA, ONG LANG BEACH • PHU QUOC ISLAND';
    $heroTitleVi = $cms['hero_title_vi'] ?? 'Hương Vị Biển Đảo Phú Quốc Trong Không Gian Tre & Đèn Lồng Ấm Cúng';
    $heroTitleEn = $cms['hero_title_en'] ?? 'Authentic Phu Quoc Woodfire Seafood & Warm Lantern Dining';
    $heroSubVi   = $cms['hero_subtitle_vi'] ?? 'Thưởng thức hải sản tươi sống nướng củi, món Việt truyền thống và đồ uống mát lạnh tại 2 không gian: Khu Trong Nhà ấm cúng & Khu Bãi Cát biển Ông Lang.';
    $heroSubEn   = $cms['hero_subtitle_en'] ?? 'Savor fresh woodfire-grilled island seafood, traditional Vietnamese starters, and tropical drinks across our Indoor Lantern Hall & Beachside Sand Area.';

    $storyTitleVi = $cms['story_title_vi'] ?? 'Câu Chuyện Bamboo Restaurant Ông Lang';
    $storyTitleEn = $cms['story_title_en'] ?? 'The Bamboo Restaurant Ong Lang Story';
    $storyContentVi = $cms['story_content_vi'] ?? 'Nằm ngay lối xuống bãi biển Ông Lang thơ mộng, Bamboo Restaurant mang đến trải nghiệm ẩm thực mộc mạc mà tinh tế với kiến trúc tre truyền thống, ánh đèn lồng ấm áp và nguồn hải sản đánh bắt trong ngày tại đảo ngọc Phú Quốc.';
    $storyContentEn = $cms['story_content_en'] ?? 'Nestled right by the scenic Ong Lang Beach path, Bamboo Restaurant offers a warm, authentic island dining experience featuring traditional bamboo architecture, glowing lanterns, and daily-caught Phu Quoc seafood.';

    $indoorTitleVi = $cms['zone_indoor_title_vi'] ?? 'Không Gian Nhà Tre & Đèn Lồng Ấm Cúng (Bàn 01 – 25)';
    $indoorTitleEn = $cms['zone_indoor_title_en'] ?? 'Warm Bamboo & Lantern Indoor Hall (Tables 01 – 25)';
    $indoorDescVi  = $cms['zone_indoor_desc_vi'] ?? 'Thiết kế mộc mạc đậm chất Việt Nam với mái tre tự nhiên và ánh đèn lồng ấm áp, phù hợp cho gia đình, nhóm bạn và những bữa tối thân mật.';
    $indoorDescEn  = $cms['zone_indoor_desc_en'] ?? 'Rustic Vietnamese bamboo architecture with warm lantern lighting, ideal for families and cozy dinners.';

    $beachTitleVi  = $cms['zone_beach_title_vi'] ?? 'Không Gian Bãi Cát Ngoài Trời Thoáng Đãng (Bàn 26 – 50)';
    $beachTitleEn  = $cms['zone_beach_title_en'] ?? 'Breezy Open-Air Beach Sand Area (Tables 26 – 50)';
    $beachDescVi   = $cms['zone_beach_desc_vi'] ?? 'Ngồi trực tiếp trên bãi cát mịn dưới ánh đèn dây lung linh, thưởng thức cá hồng nướng củi, mực nướng muối ớt và bia lạnh giữa gió biển Phú Quốc.';
    $beachDescEn   = $cms['zone_beach_desc_en'] ?? 'Dine right on the soft sand under string lights, enjoying woodfire grilled snapper and ice-cold beer by Ong Lang beach.';

    $phoneDisplay = $cms['restaurant_phone'] ?? '+84 989 259 626';
    $whatsappDisplay = $cms['restaurant_whatsapp'] ?? '+84 989 259 626';
    $emailDisplay = $cms['restaurant_email'] ?? 'bamboorestaurant.vn@gmail.com';
    $addrVi       = $cms['restaurant_address_vi'] ?? 'Dinh Ba, Ông Lang, Phú Quốc, Kiên Giang, Việt Nam';
    $addrEn       = $cms['restaurant_address_en'] ?? 'Dinh Ba, Ong Lang Beach, Phu Quoc Island, Kien Giang, Vietnam';
    $openHours    = $cms['opening_hours'] ?? '10:00 – 23:00 (Mỗi ngày / Daily)';
    $wifiSsid     = $cms['wifi_ssid'] ?? 'Bamboo Restaurant';
    $wifiPass     = $cms['wifi_password'] ?? '';
    $mapEmbedUrl  = $cms['google_maps_embed_url'] ?? 'https://maps.google.com/maps?q=10.2485472,103.9448954+(Bamboo+Restaurant)&hl=en&z=17&output=embed';
    $mapDirUrl    = $cms['google_maps_directions_url'] ?? 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9';
    $landmarkVi   = $cms['landmark_directions_vi'] ?? 'Cách ngã ba Ông Lang (đường Dương Đông – Cửa Cạn) khoảng 400m về phía biển Dinh Bà. Có chỗ đậu xe ô tô & xe máy rộng rãi.';
    $landmarkEn   = $cms['landmark_directions_en'] ?? 'Located 400m down the Dinh Ba beach road from Ong Lang intersection. Spacious car and motorbike parking available.';
    $resNoteVi    = $cms['reservation_note_vi'] ?? 'Đặt bàn giữ chỗ hoàn toàn miễn phí (không cần thanh toán hay đặt cọc trước). Nhà hàng sẽ giữ bàn trong vòng 30 phút tính từ giờ hẹn.';
    $resNoteEn    = $cms['reservation_note_en'] ?? 'Table reservation is 100% free (no prepayment or deposit required). We hold your table for up to 30 minutes from your selected time.';
    $galleryItems = $galleryItems ?? [];
@endphp

<style>
    :root {
        --bamboo-gold: #D4A359;
        --bamboo-gold-light: #F3DFC1;
        --bamboo-red: #9E2A2B;
        --bamboo-red-hover: #7D1F20;
        --bamboo-green: #2D6A3E;
        --bamboo-green-dark: #1B432C;
        --bamboo-green-deep: #10281A;
        --bamboo-green-leaf: #40915B;
        --bamboo-green-soft: #EBF6EE;
        --bamboo-dark: #132A1C;
        --bamboo-wood: #1E3B28;
        --bamboo-cream: #F6FAF6;
        --bamboo-card: #FFFFFF;
        --bamboo-text: #18291E;
        --bamboo-muted: #526658;
    }

    body {
        font-family: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, sans-serif;
        background-color: var(--bamboo-cream);
        color: var(--bamboo-text);
        padding-bottom: {{ $isQrMode ? '95px' : '40px' }};
    }

    .font-serif-bamboo {
        font-family: 'Playfair Display', Georgia, serif;
    }

    .bamboo-happy-hour-card {
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .bamboo-happy-hour-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 16px 36px -6px rgba(180, 83, 9, 0.45) !important;
    }
    @keyframes hhPulse {
        0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
        70% { transform: scale(1.02); box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
        100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }
    .pulse-animation {
        animation: hhPulse 2s infinite;
    }

    /* Staff-Only Admin Bar (Only rendered when Admin/Staff is logged in) */
    .staff-admin-Ribbon {
        background: linear-gradient(90deg, #0F172A 0%, #1E293B 100%);
        color: #F8FAFC;
        font-size: 0.78rem;
        border-bottom: 1px solid #334155;
    }

    /* Top Bar & Header - Bamboo Forest Green Theme */
    .bamboo-topbar {
        background: #0C1F13;
        color: rgba(255,255,255,0.9);
        font-size: 0.82rem;
        border-bottom: 1px solid rgba(82, 183, 136, 0.25);
    }

    .bamboo-navbar {
        background: linear-gradient(90deg, rgba(16, 40, 26, 0.97) 0%, rgba(27, 67, 44, 0.97) 55%, rgba(19, 48, 31, 0.97) 100%);
        backdrop-filter: blur(12px);
        border-bottom: 3px solid var(--bamboo-gold);
        position: sticky;
        top: 0;
        z-index: 1030;
        box-shadow: 0 6px 20px rgba(16, 40, 26, 0.25);
    }

    .bamboo-logo-img {
        height: 46px;
        width: auto;
        object-fit: contain;
    }

    .nav-link-bamboo {
        color: rgba(255,255,255,0.92);
        text-decoration: none;
        font-weight: 500;
        font-size: 0.9rem;
        padding: 0.38rem 0.7rem;
        border-radius: 8px;
        transition: all 0.15s;
    }
    .nav-link-bamboo:hover {
        color: var(--bamboo-gold);
        background: rgba(82, 183, 136, 0.18);
    }

    /* Bamboo Grove & Lantern Hero */
    .bamboo-hero {
        position: relative;
        background: linear-gradient(135deg, rgba(14, 36, 22, 0.91) 0%, rgba(27, 67, 44, 0.84) 55%, rgba(45, 106, 62, 0.76) 100%),
                    url('/images/bamboo/hero-bg.jpg') center/cover no-repeat;
        color: #fff;
        padding: 4.2rem 0 3.6rem;
        border-bottom: 4px solid var(--bamboo-gold);
        overflow: hidden;
    }

    .bamboo-hero.compact-qr {
        padding: 1.6rem 0 1.5rem;
    }

    .lantern-glow {
        position: absolute;
        width: 280px;
        height: 280px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(82, 183, 136, 0.28) 0%, rgba(212,163,89,0.18) 45%, rgba(212,163,89,0) 70%);
        pointer-events: none;
    }

    /* Active Table QR Banner */
    .qr-table-banner {
        background: linear-gradient(90deg, #122B1D 0%, #1E462D 50%, #122B1D 100%);
        color: #fff;
        border: 2px solid var(--bamboo-gold);
        border-radius: 16px;
        box-shadow: 0 10px 28px rgba(0,0,0,0.25);
    }

    .zone-pill-indoor {
        background: var(--bamboo-green);
        color: #fff;
    }

    .zone-pill-beach {
        background: var(--bamboo-gold);
        color: #10281A;
        font-weight: 700;
    }

    /* Sticky Category Bar */
    .category-sticky-bar {
        position: sticky;
        top: 64px;
        z-index: 1020;
        background: rgba(242, 249, 244, 0.96);
        backdrop-filter: blur(10px);
        border-bottom: 2px solid rgba(45, 106, 62, 0.25);
        padding: 0.75rem 0;
    }

    .cat-pill {
        border: 1.5px solid rgba(45, 106, 62, 0.28);
        background: #fff;
        color: var(--bamboo-green-dark);
        border-radius: 999px;
        padding: 0.5rem 1.15rem;
        font-weight: 600;
        font-size: 0.92rem;
        white-space: nowrap;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .cat-pill:hover, .cat-pill.active {
        background: linear-gradient(135deg, var(--bamboo-green) 0%, var(--bamboo-green-dark) 100%);
        border-color: var(--bamboo-gold);
        color: #fff;
        box-shadow: 0 4px 12px rgba(45, 106, 62, 0.32);
    }

    /* Menu Card */
    .bamboo-dish-card {
        background: var(--bamboo-card);
        border-radius: 16px;
        border: 1.5px solid rgba(45, 106, 62, 0.22);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        overflow: hidden;
        height: 100%;
        cursor: pointer;
        position: relative;
    }

    .bamboo-dish-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 26px rgba(27, 67, 44, 0.14);
        border-color: var(--bamboo-green);
    }

    .dish-img-wrap {
        width: 122px;
        height: 122px;
        flex-shrink: 0;
        border-radius: 12px;
        overflow: hidden;
        background: #F8FAFC;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(0, 0, 0, 0.08);
        box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.03);
    }

    .dish-img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        transition: transform 0.3s ease;
        padding: 3px;
    }

    .bamboo-dish-card:hover .dish-img-wrap img {
        transform: scale(1.04);
    }

    .dish-zoom-badge {
        position: absolute;
        bottom: 6px;
        right: 6px;
        background: rgba(16, 40, 26, 0.82);
        color: #fff;
        font-size: 0.68rem;
        padding: 2px 7px;
        border-radius: 6px;
        backdrop-filter: blur(4px);
    }

    /* Hạng mục 1: Giao diện món đã bán hết hôm nay (86 / Sold Out) */
    .bamboo-dish-card.is-sold-out {
        opacity: 0.60 !important;
        filter: grayscale(40%);
        background: #fbfbfb !important;
        border-color: #e5e7eb !important;
    }
    .bamboo-dish-card.is-sold-out .dish-price {
        color: #9ca3af !important;
    }
    .sold-out-badge-stamp {
        position: absolute;
        bottom: 4px;
        left: 4px;
        right: 4px;
        background: rgba(220, 38, 38, 0.92);
        color: #fff;
        font-size: 9px;
        font-weight: 700;
        text-align: center;
        border-radius: 4px;
        padding: 2px 0;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.25);
    }

    .station-tag {
        font-size: 0.68rem;
        padding: 2px 8px;
        border-radius: 6px;
        font-weight: 600;
        letter-spacing: 0.02em;
    }

    .station-kitchen {
        background: #FFF0ED;
        color: #9E2A2B;
        border: 1px solid rgba(158, 42, 43, 0.2);
    }

    .station-bar {
        background: #EBF6EE;
        color: #1B432C;
        border: 1px solid rgba(45, 106, 62, 0.25);
    }

    .dish-price {
        color: var(--bamboo-green-dark);
        font-weight: 800;
        font-size: 1.08rem;
    }

    .btn-bamboo-add {
        background: var(--bamboo-green);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 0.4rem 0.85rem;
        font-weight: 600;
        font-size: 0.84rem;
        transition: all 0.15s;
    }

    .btn-bamboo-add:hover {
        background: var(--bamboo-green-dark);
        color: #fff;
    }

    .btn-bamboo-detail {
        background: var(--bamboo-green-soft);
        color: var(--bamboo-green-dark);
        border: 1px solid rgba(45, 106, 62, 0.35);
        border-radius: 10px;
        padding: 0.38rem 0.75rem;
        font-weight: 600;
        font-size: 0.8rem;
        transition: all 0.15s;
    }

    .btn-bamboo-detail:hover {
        background: var(--bamboo-green);
        color: #fff;
    }

    /* Floating Bottom Order Bar (QR Table Mode Only) */
    .floating-cart-bar {
        position: fixed;
        bottom: 14px;
        left: 50%;
        transform: translateX(-50%);
        width: min(94%, 680px);
        background: linear-gradient(90deg, #10281A 0%, #1B432C 100%);
        color: #fff;
        border: 2px solid var(--bamboo-gold);
        border-radius: 18px;
        padding: 0.75rem 1.15rem;
        z-index: 1040;
        box-shadow: 0 14px 34px rgba(0, 0, 0, 0.38);
        cursor: pointer;
    }

    .space-card {
        border-radius: 18px;
        overflow: hidden;
        border: 2px solid rgba(212, 163, 89, 0.55);
        background: linear-gradient(145deg, #132E1E 0%, #1B432C 100%);
        color: #fff;
    }

    .gallery-card {
        border-radius: 18px;
        overflow: hidden;
        background: #fff;
        border: 1.5px solid rgba(45, 106, 62, 0.25);
        box-shadow: 0 8px 22px rgba(16, 40, 26, 0.08);
        transition: transform 0.22s ease, box-shadow 0.22s ease;
        cursor: pointer;
        height: 100%;
    }
    .gallery-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 16px 32px rgba(27, 67, 44, 0.18);
        border-color: var(--bamboo-green);
    }
    .gallery-img-box {
        height: 230px;
        overflow: hidden;
        position: relative;
        background: #132E1E;
    }
    .gallery-img-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s ease;
    }
    .gallery-card:hover .gallery-img-box img {
        transform: scale(1.06);
    }

    .reservation-box {
        background: linear-gradient(145deg, #112A1B 0%, #1B432C 100%);
        border: 2px solid var(--bamboo-gold);
        border-radius: 22px;
        color: #fff;
        box-shadow: 0 18px 40px rgba(16, 40, 26, 0.22);
    }

    .ingredient-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: var(--bamboo-green-soft);
        border: 1px solid rgba(45, 106, 62, 0.4);
        color: var(--bamboo-green-dark);
        border-radius: 99px;
        padding: 4px 12px;
        font-size: 0.82rem;
        font-weight: 500;
    }

    /* Mobile Responsive Optimizations (< 576px) */
    @media (max-width: 576px) {
        .bamboo-topbar {
            font-size: 0.74rem;
            padding: 3px 0;
        }
        .bamboo-topbar .container {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 4px !important;
        }
        .bamboo-topbar .topbar-contacts {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            overflow-x: auto;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding-bottom: 2px;
        }
        .bamboo-topbar .topbar-contacts::-webkit-scrollbar {
            display: none;
        }
        .bamboo-navbar {
            padding: 0.45rem 0 !important;
        }
        .bamboo-logo-img {
            height: 36px;
        }
        .bamboo-hero {
            padding: 2.2rem 0 1.8rem !important;
        }
        .bamboo-hero h1.display-5 {
            font-size: 1.75rem !important;
            line-height: 1.25 !important;
            margin-bottom: 0.75rem !important;
        }
        .bamboo-hero p.lead {
            font-size: 0.92rem !important;
            line-height: 1.45 !important;
            margin-bottom: 1.25rem !important;
        }
        .hero-action-btns {
            display: flex;
            flex-direction: column !important;
            gap: 10px !important;
            width: 100%;
        }
        .hero-action-btns .btn {
            width: 100% !important;
            padding: 0.72rem 1rem !important;
            font-size: 0.92rem !important;
            white-space: normal !important;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.3;
        }
        .category-sticky-bar {
            top: 52px;
            padding: 0.5rem 0;
        }
        .cat-pill {
            padding: 0.42rem 0.85rem;
            font-size: 0.82rem;
        }
        .reservation-box {
            padding: 1.25rem 1rem !important;
            border-radius: 16px;
        }
        .reservation-box h2 {
            font-size: 1.45rem !important;
        }
        #btnSubmitReservation {
            font-size: 0.92rem !important;
            padding: 0.75rem 0.75rem !important;
            white-space: normal;
            line-height: 1.35;
        }
        .bamboo-dish-card {
            border-radius: 14px;
        }
        .dish-img-wrap {
            width: 96px !important;
            height: 96px !important;
        }
        #reservationSuccessModal .modal-body {
            padding: 1.1rem !important;
        }
        #reservationSuccessModal #resModalCode {
            font-size: 1.55rem !important;
            letter-spacing: 2px !important;
        }
        #reservationSuccessModal .modal-header {
            padding: 1.25rem 1rem !important;
        }
        #reservationSuccessModal .modal-header h4 {
            font-size: 1.25rem !important;
        }
    }
</style>

<!-- Public Customer Contact Topbar (Default English, Secondary Vietnamese & Tourist Languages) -->
<div class="bamboo-topbar py-1">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-3 flex-wrap topbar-contacts">
            <span><i class="fa-solid fa-location-dot text-warning me-1"></i> <span data-i18n="address_val" data-en="{{ $addrEn }}" data-vi="{{ $addrVi }}">{{ $addrEn }}</span></span>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneDisplay) }}" class="text-decoration-none text-light"><i class="fa-solid fa-phone text-warning me-1"></i> {{ $phoneDisplay }}</a>
            <a href="https://zalo.me/0989259626" target="_blank" rel="noopener" class="text-decoration-none text-light"><i class="fa-solid fa-comment-dots text-info me-1"></i> Zalo</a>
            <a href="https://wa.me/84989259626" target="_blank" rel="noopener" class="text-decoration-none text-light"><i class="fa-brands fa-whatsapp text-success me-1"></i> WhatsApp</a>
            <span class="d-none d-md-inline"><i class="fa-regular fa-clock text-warning me-1"></i> {{ $openHours }}</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            @if($isQrMode)
                <span class="badge bg-success text-white px-2 py-1">
                    <i class="fa-solid fa-qrcode me-1"></i> <span data-en="Seated at: {{ $activeTable->name }} ({{ $activeTable->zone_name }})" data-vi="Đang ngồi tại: {{ $activeTable->name }} ({{ $activeTable->zone_name }})">Seated at: {{ $activeTable->name }} ({{ $activeTable->zone_name }})</span>
                </span>
            @else
                <a href="#bamboo-gallery-section" class="text-light text-decoration-none fw-semibold d-none d-sm-inline">
                    <i class="fa-solid fa-camera-retro text-warning me-1"></i> <span data-i18n="nav_gallery" data-en="Restaurant Photos" data-vi="Hình ảnh nhà hàng">Restaurant Photos</span>
                </a>
                <a href="{{ $mapDirUrl }}" target="_blank" rel="noopener" class="text-warning text-decoration-none fw-semibold">
                    <i class="fa-solid fa-map-location-dot me-1"></i> <span data-i18n="nav_directions" data-en="Google Maps Directions" data-vi="Bản đồ chỉ đường">Google Maps Directions</span>
                </a>
            @endif
        </div>
    </div>
</div>

<!-- Main Sticky Navigation (Rich Bamboo Green & Gold) -->
<nav class="bamboo-navbar py-2">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="{{ $isQrMode ? '/t/'.$activeTable->table_code.'?token='.$activeTable->qr_token : '/' }}" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo Restaurant" class="bamboo-logo-img" onerror="this.src='/images/bamboo/bamboo-logo.png'">
            <div>
                <div class="font-serif-bamboo fw-bold text-white fs-5 lh-1 d-flex align-items-center gap-1">
                    <span>🎋 BAMBOO</span>
                </div>
                <small class="text-warning" style="font-size: 0.7rem; letter-spacing: 0.12em;">ONG LANG • PHU QUOC</small>
            </div>
        </a>

        @if(!$isQrMode)
        <!-- Navigation links for Public Website Visitors (English Default) -->
        <div class="d-none d-lg-flex align-items-center gap-1">
            <a href="#bamboo-menu-section" class="nav-link-bamboo"><i class="fa-solid fa-utensils me-1 text-warning"></i><span data-i18n="nav_menu" data-en="Menu" data-vi="Thực Đơn">Menu</span></a>
            <a href="#bamboo-gallery-section" class="nav-link-bamboo"><i class="fa-solid fa-images me-1 text-warning"></i><span data-i18n="nav_gallery" data-en="Real Space Photos" data-vi="Hình Ảnh Thực Tế">Real Space Photos</span></a>
            <a href="#bamboo-story-section" class="nav-link-bamboo"><i class="fa-solid fa-seedling me-1 text-warning"></i><span data-i18n="nav_spaces" data-en="Dining Zones" data-vi="Không Gian">Dining Zones</span></a>
            <a href="#bamboo-reservation-section" class="nav-link-bamboo"><i class="fa-solid fa-calendar-check me-1 text-warning"></i><span data-i18n="nav_book" data-en="Book a Table" data-vi="Đặt Bàn Trước">Book a Table</span></a>
            <a href="#bamboo-map-section" class="nav-link-bamboo"><i class="fa-solid fa-map-location-dot me-1 text-warning"></i><span data-i18n="nav_map" data-en="Location & Map" data-vi="Bản Đồ Chỉ Đường">Location & Map</span></a>
        </div>
        @endif

        <div class="d-flex align-items-center gap-2">
            <!-- Multi-Language Switcher (EN, VI, RU, DE, JA, KO, FR, ZH) -->
            <div class="dropdown" id="bambooLangDropdownWrap">
                <button class="btn btn-sm btn-outline-warning fw-bold dropdown-toggle d-flex align-items-center gap-1 shadow-sm" type="button" id="bambooLangDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius: 8px; font-size: 0.8rem; padding: 4px 10px; background: rgba(16, 40, 26, 0.85);" title="Change Language / Đổi Ngôn Ngữ">
                    <span id="activeLangFlag" style="font-size: 1.05rem;">🇬🇧</span> <span id="activeLangCode" class="fw-bold">EN</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-warning" style="background: #10281A; font-size: 0.83rem; min-width: 175px; z-index: 1060;" aria-labelledby="bambooLangDropdownBtn">
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('en')"><span>🇬🇧</span> <strong>English</strong> (EN)</a></li>
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('vi')"><span>🇻🇳</span> <strong>Tiếng Việt</strong> (VI)</a></li>
                    <li><hr class="dropdown-divider border-secondary my-1"></li>
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('ru')"><span>🇷🇺</span> <strong>Русский</strong> (RU)</a></li>
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('de')"><span>🇩🇪</span> <strong>Deutsch</strong> (DE)</a></li>
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('ja')"><span>🇯🇵</span> <strong>日本語</strong> (JA)</a></li>
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('ko')"><span>🇰🇷</span> <strong>한국어</strong> (KO)</a></li>
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('fr')"><span>🇫🇷</span> <strong>Français</strong> (FR)</a></li>
                    <li><a class="dropdown-item text-light py-2 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="setBambooLang('zh')"><span>🇨🇳</span> <strong>中文</strong> (ZH)</a></li>
                </ul>
            </div>

            @if($isQrMode)
                <!-- Locked Table Badge for Verified QR Guests -->
                <span class="btn btn-sm btn-warning fw-bold pe-none text-dark">
                    <i class="fa-solid fa-chair me-1"></i> {{ $activeTable->name }} • {{ $activeTable->zone_name }}
                </span>
            @else
                <!-- Public Visitor CTA: Book a Table Reservation (No payment required) -->
                <a href="#bamboo-reservation-section" class="btn btn-sm btn-warning fw-bold text-dark">
                    <i class="fa-solid fa-calendar-check me-1"></i>
                    <span data-i18n="btn_book_nav" data-en="Book a Table" data-vi="Đặt Bàn Giữ Chỗ">Book a Table</span>
                </a>
            @endif
        </div>
    </div>
</nav>

<!-- Hero Banner -->
<section class="bamboo-hero {{ $isQrMode ? 'compact-qr' : '' }}">
    <div class="lantern-glow" style="top: -60px; left: 10%;"></div>
    <div class="lantern-glow" style="bottom: -80px; right: 12%;"></div>

    <div class="container position-relative">
        @php
            $hhNow = now()->timezone('Asia/Ho_Chi_Minh')->format('H:i');
            $hhStart = $cms['happy_hour_start'] ?? '16:30';
            $hhEnd = $cms['happy_hour_end'] ?? '18:00';
            $hhActive = (($cms['happy_hour_enabled'] ?? '1') === '1') && ($hhNow >= $hhStart && $hhNow <= $hhEnd);
            $hhRate = $cms['happy_hour_discount_rate'] ?? 15;
        @endphp

        @if($hhActive)
            <div class="alert alert-warning border border-warning shadow-lg my-2 py-2 px-3 rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: linear-gradient(135deg, #78350F 0%, #B45309 100%); color: #FEF3C7;">
                <div>
                    <span class="fs-5 me-1">🌅</span>
                    <strong class="text-uppercase text-warning">ĐANG TRONG GIỜ VÀNG HOÀNG HÔN ({{ $hhStart }} – {{ $hhEnd }})!</strong>
                    <span class="ms-1">Giảm ngay <strong>{{ $hhRate }}%</strong> đồ uống & cocktail tại bãi biển Ông Lang.</span>
                </div>
                @if(!$isQrMode)
                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold py-1 px-3 rounded-pill shadow-sm" onclick="openSunsetReservationModal()">
                        <i class="fa-solid fa-umbrella-beach me-1"></i> Đặt Bàn Hoàng Hôn
                    </button>
                @endif
            </div>
        @endif
        @if($isQrMode)
            <!-- VERIFIED QR TABLE MODE BANNER (Only when customer scanned QR code at the table) -->
            <div class="qr-table-banner p-3 p-md-4">
                <div class="row align-items-center g-3">
                    <div class="col-lg-7">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                            <span class="badge bg-success px-2 py-1"><i class="fa-solid fa-qrcode me-1"></i> <span data-en="TABLE QR ORDERING" data-i18n="qr_ordering_title" data-vi="ĐẶT MÓN TRỰC TIẾP TẠI BÀN">TABLE QR ORDERING</span></span>
                            <span class="badge {{ $activeTable->zone_code === 'beach' ? 'zone-pill-beach' : 'zone-pill-indoor' }} px-3 py-1">
                                <i class="fa-solid {{ $activeTable->zone_code === 'beach' ? 'fa-umbrella-beach' : 'fa-house-chimney' }} me-1"></i>
                                {{ $activeTable->zone_name }}
                            </span>
                            <span class="badge bg-dark border border-secondary text-light px-2 py-1">
                                <i class="fa-solid fa-wifi text-warning me-1"></i> Wi-Fi: <strong>{{ $wifiPass }}</strong>
                            </span>
                        </div>
                        <h1 class="font-serif-bamboo fw-bold mb-1" style="color: var(--bamboo-gold); font-size: 1.85rem;">
                            {{ $activeTable->name }} — {{ $activeTable->zone_name }}
                        </h1>
                        <p class="mb-0 small text-white-50" data-en="Tap any dish to view detailed ingredients, or tap '+ Add' to send your order directly to our Kitchen & Bar for {{ $activeTable->name }}." data-vi="Chạm vào từng món ăn để xem chi tiết thành phần, hoặc bấm '+ Chọn Món' để gửi thẳng xuống Bếp & Quầy Bar cho {{ $activeTable->name }}.">
                            Tap any dish to view detailed ingredients, or tap '+ Add' to send your order directly to our Kitchen & Bar for {{ $activeTable->name }}.
                        </p>
                    </div>
                    <div class="col-lg-5">
                        <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                            <button type="button" class="btn btn-sm btn-outline-warning fw-semibold" onclick="triggerTableServiceCall('waiter')">
                                <i class="fa-solid fa-bell me-1"></i> <span data-en="Call Waiter" data-i18n="qr_btn_waiter" data-vi="Gọi nhân viên">Call Waiter</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info fw-semibold" onclick="triggerTableServiceCall('ice_utensils')">
                                <i class="fa-solid fa-cubes-stacked me-1"></i> <span data-en="More Ice / Utensils" data-i18n="qr_btn_ice" data-vi="Thêm đá / Chén đũa">More Ice / Utensils</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-danger fw-semibold" onclick="triggerTableServiceCall('bill')">
                                <i class="fa-solid fa-file-invoice-dollar me-1"></i> <span data-en="Request Bill" data-i18n="qr_btn_bill" data-vi="Gọi thanh toán">Request Bill</span>
                            </button>
                            @if(!empty($activeSession))
                                <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#tableHistoryModal">
                                    <i class="fa-solid fa-receipt me-1"></i> Ordered ({{ number_format((float)$activeSession->total_amount, 0, ',', '.') }} ₫)
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- PUBLIC BRAND HOMEPAGE HERO (English Default + Bamboo Green Aesthetic) -->
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3" style="background: rgba(45, 106, 62, 0.45); border: 1.5px solid var(--bamboo-gold);">
                        <span class="text-warning">🎋</span>
                        <small class="fw-semibold text-warning" data-i18n="hero_badge" data-en="{{ $heroBadgeEn }}" data-vi="{{ $heroBadgeVi }}">{{ $heroBadgeEn }}</small>
                    </div>
                    <h1 class="font-serif-bamboo display-5 fw-bold mb-3" style="color: #FFF8EE;">
                        <span data-i18n="hero_title" data-en="{{ $heroTitleEn }}" data-vi="{{ $heroTitleVi }}">{{ $heroTitleEn }}</span>
                    </h1>
                    <p class="lead text-white-50 mb-4" style="max-width: 640px;" data-i18n="hero_subtitle" data-en="{{ $heroSubEn }}" data-vi="{{ $heroSubVi }}">
                        {{ $heroSubEn }}
                    </p>
                    <div class="d-flex flex-wrap gap-3 hero-action-btns">
                        <a href="#bamboo-reservation-section" class="btn btn-lg px-4 fw-bold text-dark" style="background: var(--bamboo-gold); border-radius: 12px;">
                            <i class="fa-solid fa-calendar-check me-2"></i><span data-i18n="hero_btn_book" data-en="Book a Table in Advance (Free)" data-vi="Đặt Bàn Giữ Chỗ Trước (Miễn Phí)">Book a Table in Advance (Free)</span>
                        </a>
                        <a href="#bamboo-menu-section" class="btn btn-lg px-4 fw-semibold text-white" style="background: var(--bamboo-green); border: 1.5px solid var(--bamboo-gold); border-radius: 12px;">
                            <i class="fa-solid fa-book-open me-2 text-warning"></i><span data-i18n="hero_btn_menu" data-en="Explore Full Menu" data-vi="Khám Phá Thực Đơn Chi Tiết">Explore Full Menu</span>
                        </a>
                        <a href="#bamboo-gallery-section" class="btn btn-lg btn-outline-warning px-3 fw-semibold" style="border-radius: 12px;">
                            <i class="fa-solid fa-camera-retro me-1"></i><span data-i18n="hero_btn_photos" data-en="Real Photos" data-vi="Ảnh Thực Tế">Real Photos</span>
                        </a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="p-4 rounded-4 shadow-lg" style="background: rgba(16, 40, 26, 0.90); border: 2px solid var(--bamboo-gold);">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="badge bg-success text-white fw-bold border border-warning"><i class="fa-solid fa-seedling me-1"></i><span data-i18n="hero_official_badge">OFFICIAL BAMBOO ONG LANG</span></span>
                            <span class="text-warning small fw-semibold"><i class="fa-solid fa-star"></i> 4.9/5 Phu Quoc</span>
                        </div>
                        <h4 class="font-serif-bamboo text-white mb-2">{{ $cms['restaurant_name'] ?? 'Bamboo Restaurant Phu Quoc' }}</h4>
                        <p class="small text-white-50 mb-3" data-i18n="hero_story_content" data-en="{{ $storyContentEn }}" data-vi="{{ $storyContentVi }}">
                            {{ $storyContentEn }}
                        </p>
                        <ul class="list-unstyled small text-light mb-3 d-grid gap-2 border-top border-secondary pt-3">
                            <li><i class="fa-solid fa-location-dot text-warning me-2"></i> <span data-i18n="address_val" data-en="{{ $addrEn }}" data-vi="{{ $addrVi }}">{{ $addrEn }}</span></li>
                            <li><i class="fa-solid fa-clock text-warning me-2"></i> <span data-i18n="lbl_open_hours" data-en="Opening Hours:" data-vi="Giờ mở cửa:">Opening Hours:</span> <strong data-i18n="open_daily_hours">{{ $openHours }}</strong></li>
                            <li><i class="fa-solid fa-chair text-warning me-2"></i> <span data-i18n="lbl_30_tables" data-en="30 Tables: 10 Indoor Bamboo Lantern Hall & 20 Beachside Sunset Area" data-vi="Không gian 30 bàn: 10 bàn Trong Nhà Đèn Lồng & 20 bàn Bãi Cát Ngắm Hoàng Hôn">30 Tables: 10 Indoor Bamboo Lantern Hall & 20 Beachside Sunset Area</span></li>
                            <li><i class="fa-solid fa-phone-volume text-warning me-2"></i> <span data-i18n="lbl_hotline">Hotline</span>: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneDisplay) }}" class="text-warning fw-bold text-decoration-none">{{ $phoneDisplay }}</a> • WhatsApp: <a href="https://wa.me/84989259626" target="_blank" rel="noopener" class="text-success fw-bold text-decoration-none"><i class="fa-brands fa-whatsapp"></i> {{ $whatsappDisplay }}</a></li>
                        </ul>
                        <div class="d-flex gap-2">
                            <a href="#bamboo-reservation-section" class="btn btn-sm fw-bold flex-grow-1 py-2 text-white" style="background: var(--bamboo-green); border: 1px solid var(--bamboo-gold);">
                                <i class="fa-solid fa-calendar-plus me-1"></i> <span data-i18n="btn_reserve_now" data-en="Reserve Table Now" data-vi="Đặt Bàn Giữ Chỗ Ngay">Reserve Table Now</span>
                            </a>
                            <a href="{{ $mapDirUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-warning fw-bold text-dark py-2">
                                <i class="fa-solid fa-location-arrow me-1"></i> Google Maps
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>

<!-- Sticky Category & Search Bar (Hiển thị đầy đủ toàn bộ các tab danh mục - Không giấu trên 1 hàng ngang) -->
<div class="category-sticky-bar" id="bamboo-menu-section">
    <div class="container">
        <div class="row g-2 align-items-center mb-2">
            <div class="col-md-6 col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-success"></i></span>
                    <input type="text" id="menuSearchInput" class="form-control border-start-0" placeholder="Search dishes or ingredients (e.g. snapper, prawns, squid...)" oninput="filterBambooSearch(this.value)">
                </div>
            </div>
            <div class="col-md-6 col-lg-7 text-md-end d-none d-md-block">
                <small class="text-muted fw-semibold">
                    <i class="fa-solid fa-layer-group text-success me-1"></i><span data-i18n="cat_all_hint" data-en="Tap any category to view dishes" data-vi="Chọn danh mục thực đơn bên dưới">Chọn danh mục thực đơn bên dưới</span>
                </small>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 pt-1 pb-1" id="categoryPillsWrap">
            <button type="button" class="cat-pill active" data-cat="all" onclick="filterBambooCategory('all', this)">
                🎋 <span id="catPillAllText" data-en="All ({{ count($menus) }})" data-vi="Tất cả ({{ count($menus) }})">All ({{ count($menus) }})</span>
            </button>
            <button type="button" class="cat-pill fw-bold text-nowrap" style="background: linear-gradient(135deg, #78350F 0%, #B45309 100%); color: #FEF3C7; border: 1px solid #F59E0B;" onclick="scrollToHappyHourCard()">
                🌅 <span data-i18n="cat_pill_hh" data-en="Sunset Happy Hour (-{{ $hhRate }}%)" data-vi="Giờ Vàng (-{{ $hhRate }}%)">Sunset Happy Hour (-{{ $hhRate }}%)</span>
            </button>
            @foreach($categories as $cat)
                @php
                    $catCount = $menus->where('category_id', $cat->category_id)->count();
                    $catIcon = match($cat->permalink_slug) {
                        'appetizer-meat', 'starters' => '🍗',
                        'seafood' => '🦞',
                        'rice-noodles' => '🍚',
                        'vegetables' => '🥦',
                        'coffee' => '☕',
                        'smoothies' => '🥭',
                        'juice-tea', 'juice' => '🥥',
                        'beer-drinks', 'drinks' => '🍺',
                        'cocktail' => '🍸',
                        'wine' => '🍷',
                        default => '🍽️',
                    };
                @endphp
                <button type="button" class="cat-pill" data-cat="cat-{{ $cat->category_id }}" onclick="filterBambooCategory('cat-{{ $cat->category_id }}', this)">
                    {{ $catIcon }}
                    <span class="cat-pill-text" data-cat-id="{{ $cat->category_id }}" data-en="{{ $cat->name }}" data-vi="{{ $cat->name_vi }}" data-count="{{ $catCount }}">
                        {{ $cat->name }} ({{ $catCount }})
                    </span>
                </button>
            @endforeach
        </div>
    </div>
</div>

<!-- Main Interactive Menu Section -->
<section class="py-4">
    <div class="container">
        <!-- SUNSET HAPPY HOUR LUXURY SHOWCASE CARD -->
        <div id="bambooHappyHourCard" class="bamboo-happy-hour-card mb-4 rounded-4 shadow-lg overflow-hidden position-relative" style="background: linear-gradient(135deg, #3A1005 0%, #7C2D12 45%, #C2410C 100%); border: 1.5px solid rgba(245, 158, 11, 0.6); box-shadow: 0 12px 30px -6px rgba(180, 83, 9, 0.35) !important;">
            <!-- Ambient Sunset Lantern Flare Effect -->
            <div style="position: absolute; top: -30px; right: -30px; width: 160px; height: 160px; background: radial-gradient(circle, rgba(251, 191, 36, 0.4) 0%, rgba(251, 191, 36, 0) 70%); pointer-events: none;"></div>

            <div class="p-3 p-md-4 position-relative">
                <div class="row align-items-center g-3">
                    <div class="col-lg-8">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge px-3 py-1 rounded-pill fw-bold text-uppercase" style="background: rgba(254, 243, 199, 0.2); border: 1px solid rgba(253, 230, 138, 0.6); color: #FEF3C7; font-size: 0.78rem; letter-spacing: 0.05em;">
                                <i class="fa-solid fa-sun me-1 text-warning"></i>
                                <span data-i18n="hh_badge" data-en="PHU QUOC SUNSET SPECIAL • GOLDEN HAPPY HOUR" data-vi="PHÚ QUỐC SUNSET SPECIAL • KHUNG GIỜ VÀNG HOÀNG HÔN">PHU QUOC SUNSET SPECIAL • GOLDEN HAPPY HOUR</span>
                            </span>
                            <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill small fw-bold" style="background: rgba(0, 0, 0, 0.35); color: #FDE68A; border: 1px solid rgba(255,255,255,0.15);">
                                <i class="fa-regular fa-clock text-warning"></i>
                                <span data-i18n="hh_hours_tag" data-en="Daily {{ $hhStart }} – {{ $hhEnd }}" data-vi="{{ $hhStart }} – {{ $hhEnd }} Hàng Ngày">Daily {{ $hhStart }} – {{ $hhEnd }}</span>
                            </span>
                            @if($hhActive)
                                <span class="badge bg-danger px-3 py-1 rounded-pill fw-bold text-uppercase pulse-animation">
                                    <i class="fa-solid fa-circle-dot me-1"></i>
                                    <span data-i18n="hh_live_badge" data-en="HAPPENING NOW • ACTIVE" data-vi="ĐANG DIỄN RA • ÁP DỤNG NGAY">HAPPENING NOW • ACTIVE</span>
                                </span>
                            @else
                                <span class="badge px-2 py-1 rounded-pill fw-bold text-uppercase" style="background: rgba(245, 158, 11, 0.25); color: #FCD34D; border: 1px solid rgba(245, 158, 11, 0.4);">
                                    <i class="fa-solid fa-calendar-check me-1"></i>
                                    <span data-i18n="hh_daily_badge" data-en="DAILY SUNSET SPECIAL" data-vi="ƯU ĐÃI MỖI NGÀY">DAILY SUNSET SPECIAL</span>
                                </span>
                            @endif
                        </div>

                        <h3 class="font-serif-bamboo fw-bold text-white mb-2" style="font-size: clamp(1.25rem, 2.5vw, 1.8rem); line-height: 1.3;">
                            <span class="text-warning" data-i18n="hh_title" data-en="Ong Lang Beach Sunset Happy Hour — {{ $hhRate }}% OFF" data-vi="Giờ Vàng Hoàng Hôn Biển Ông Lang — Giảm Ngay {{ $hhRate }}%">Ong Lang Beach Sunset Happy Hour — {{ $hhRate }}% OFF</span>
                        </h3>

                        <p class="mb-0 text-white-50 small" style="line-height: 1.6;" data-i18n="hh_desc" data-en="Celebrate the most breathtaking Phu Quoc sunset on the soft sand. Enjoy {{ $hhRate }}% OFF all handcrafted cocktails, cold beers, and seaside drinks." data-vi="Thưởng thức khoảnh khắc hoàng hôn rực rỡ nhất Phú Quốc trên bờ cát mềm. Giảm ngay {{ $hhRate }}% toàn bộ cocktail, bia ướp lạnh và đồ uống ngắm biển.">
                            Celebrate the most breathtaking Phu Quoc sunset on the soft sand. Enjoy {{ $hhRate }}% OFF all handcrafted cocktails, cold beers, and seaside drinks.
                        </p>
                    </div>

                    <div class="col-lg-4 text-lg-end">
                        <div class="d-flex flex-column flex-sm-row flex-lg-column gap-2 justify-content-end">
                            <button type="button" class="btn fw-bold px-3 py-2 rounded-pill shadow-sm text-dark d-flex align-items-center justify-content-center gap-2" style="background: linear-gradient(135deg, #FDE68A 0%, #F59E0B 100%); border: none;" onclick="scrollToDrinkCategories()">
                                <i class="fa-solid fa-martini-glass-citrus text-dark"></i>
                                <span data-i18n="hh_cta_drinks" data-en="View Drinks & Bar Menu" data-vi="Xem Menu Đồ Uống & Bar">View Drinks & Bar Menu</span>
                            </button>
                            @if(!$isQrMode)
                                <button type="button" class="btn btn-outline-light fw-bold px-3 py-2 rounded-pill d-flex align-items-center justify-content-center gap-2" style="border-color: rgba(254, 243, 199, 0.4);" onclick="openSunsetReservationModal()">
                                    <i class="fa-solid fa-chair text-warning"></i>
                                    <span data-i18n="hh_cta_reserve" data-en="Reserve Sunset Beach Table (VIP Deposit)" data-vi="Đặt Bàn Bãi Cát Hoàng Hôn (Có Cọc Giữ Chỗ)">Reserve Sunset Beach Table</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" style="background: #EBF6EE; border-left: 4px solid var(--bamboo-green) !important;">
            <div class="small">
                <i class="fa-solid fa-circle-info text-success me-2"></i>
                <strong data-i18n="menu_tip_title" data-en="Menu Tip:" data-vi="Mẹo xem thực đơn:">Menu Tip:</strong>
                <span data-i18n="menu_tip_desc" data-en="Tap on any dish card to view full photo, ingredients, serving size, and preparation time." data-vi="Chạm vào bất kỳ món ăn nào để xem hình ảnh lớn, thành phần nguyên liệu chi tiết, khẩu phần và thời gian chế biến.">
                    Tap on any dish card to view full photo, ingredients, serving size, and preparation time.
                </span>
            </div>
            @if(!$isQrMode)
                <a href="#bamboo-reservation-section" class="badge text-white text-decoration-none px-3 py-2" style="background: var(--bamboo-green);">
                    <i class="fa-solid fa-calendar-check me-1"></i> <span data-i18n="menu_tip_cta" data-en="Want to reserve a table? Click here" data-vi="Quý khách muốn đặt bàn trước? Bấm tại đây">Want to reserve a table? Click here</span>
                </a>
            @endif
        </div>

        @foreach($categories as $cat)
            @php
                $catMenus = $menus->where('category_id', $cat->category_id)->values();
            @endphp
            <div class="bamboo-category-block mb-5" id="section-cat-{{ $cat->category_id }}" data-cat-group="cat-{{ $cat->category_id }}">
                <div class="d-flex flex-wrap justify-content-between align-items-end border-bottom pb-2 mb-3" style="border-color: rgba(45, 106, 62, 0.35) !important;">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="font-serif-bamboo fw-bold h3 mb-0" style="color: var(--bamboo-green-dark);">
                                <span class="cat-heading-title" data-cat-id="{{ $cat->category_id }}" data-en="{{ $cat->name }}" data-vi="{{ $cat->name_vi }}">{{ $cat->name }}</span>
                                <small class="text-muted fs-6 fw-normal cat-heading-sub" data-cat-id="{{ $cat->category_id }}">/ {{ $cat->name_vi }}</small>
                            </h2>
                            @if($cat->printer_station === 'bar')
                                <span class="station-tag station-bar"><i class="fa-solid fa-martini-glass-citrus me-1"></i><span class="station-tag-label" data-station="bar" data-i18n="station_bar">Bar & Drinks</span></span>
                            @else
                                <span class="station-tag station-kitchen"><i class="fa-solid fa-fire-burner me-1"></i><span class="station-tag-label" data-station="kitchen" data-i18n="station_kitchen">Woodfire & Kitchen</span></span>
                            @endif
                        </div>
                        <p class="text-muted small mb-0 mt-1 cat-desc-text" data-cat-id="{{ $cat->category_id }}" data-en="{{ $cat->description ?: $cat->description_vi }}" data-vi="{{ $cat->description_vi ?: $cat->description }}">
                            {{ $cat->description ?: $cat->description_vi }}
                        </p>
                    </div>
                </div>

                <div class="row g-3">
                    @foreach($catMenus as $dish)
                        @php
                            $searchKeywords = strtolower(
                                $dish->menu_name . ' ' .
                                ($dish->menu_name_vi ?? '') . ' ' .
                                ($dish->menu_description ?? '') . ' ' .
                                ($dish->menu_description_vi ?? '') . ' ' .
                                ($dish->ingredients_vi ?? '') . ' ' .
                                ($dish->ingredients_en ?? '')
                            );
                            $dishPayload = [
                                'menu_id' => (int)$dish->menu_id,
                                'name_vi' => $dish->menu_name_vi ?: $dish->menu_name,
                                'name_en' => $dish->menu_name,
                                'desc_vi' => $dish->menu_description_vi ?: $dish->menu_description,
                                'desc_en' => $dish->menu_description ?: $dish->menu_description_vi,
                                'ingredients_vi' => $dish->ingredients_vi ?: 'Nguyên liệu tươi sống tuyển chọn mỗi ngày tại Phú Quốc.',
                                'ingredients_en' => $dish->ingredients_en ?: 'Freshly selected daily island ingredients in Phu Quoc.',
                                'prep_time' => (int)($dish->prep_time_minutes ?: 15),
                                'serving_vi' => $dish->serving_size_vi ?: '1 phần tiêu chuẩn',
                                'serving_en' => $dish->serving_size_en ?: '1 standard serving',
                                'tag_vi' => $dish->highlight_tag_vi ?: 'Đặc sản Bamboo',
                                'tag_en' => $dish->highlight_tag_en ?: 'Bamboo Specialty',
                                'price' => (float)$dish->menu_price,
                                'category_id' => (int)$cat->category_id,
                                'station' => $dish->printer_station ?: $cat->printer_station,
                                'cat_vi' => $cat->name_vi,
                                'cat_en' => $cat->name,
                                'image_url' => $dish->image_url ?: '/images/bamboo/bamboo-logo.png',
                                'is_sold_out' => !empty($dish->is_sold_out),
                            ];
                        @endphp
                        <div class="col-md-6 col-xl-4 bamboo-dish-col" data-search="{{ $searchKeywords }}">
                            <div class="bamboo-dish-card p-3 d-flex gap-3 align-items-center {{ !empty($dish->is_sold_out) ? 'is-sold-out' : '' }}" onclick='openDishDetailModal(@json($dishPayload))'>
                                <div class="dish-img-wrap">
                                    <img src="{{ $dish->image_url ?: '/images/bamboo/bamboo-logo.png' }}" alt="{{ $dish->menu_name }}" loading="lazy" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                                    <span class="dish-zoom-badge"><i class="fa-solid fa-magnifying-glass-plus"></i></span>
                                    @if(!empty($dish->is_sold_out))
                                        <span class="sold-out-badge-stamp text-uppercase"><i class="fa-solid fa-ban me-1"></i>Hết Món</span>
                                    @endif
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    @if(!empty($dish->is_sold_out))
                                        <div class="mb-1">
                                            <span class="badge rounded-pill bg-danger text-white" style="font-size: 0.68rem; letter-spacing: 0.3px;">
                                                <i class="fa-solid fa-ban me-1"></i>
                                                <span data-i18n="sold_out_badge" data-en="SOLD OUT TODAY" data-vi="ĐÃ BÁN HẾT HÔM NAY">SOLD OUT TODAY</span>
                                            </span>
                                        </div>
                                    @elseif(!empty($dish->highlight_tag_en) || !empty($dish->highlight_tag_vi))
                                        <div class="mb-1">
                                            <span class="badge rounded-pill dish-highlight-badge" style="background: #EBF6EE; color: #1B432C; font-size: 0.68rem; border: 1px solid rgba(45, 106, 62, 0.35);"
                                                  data-en="{{ $dish->highlight_tag_en ?: $dish->highlight_tag_vi }}" data-vi="{{ $dish->highlight_tag_vi ?: $dish->highlight_tag_en }}">
                                                {{ $dish->highlight_tag_en ?: $dish->highlight_tag_vi }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between align-items-start gap-1">
                                        <h3 class="h6 fw-bold mb-0 text-truncate dish-name-heading" data-dish-id="{{ (int)$dish->menu_id }}" title="{{ $dish->menu_name }}">
                                            <span data-en="{{ $dish->menu_name }}" data-vi="{{ $dish->menu_name_vi ?: $dish->menu_name }}">
                                                {{ $dish->menu_name }}
                                            </span>
                                        </h3>
                                    </div>
                                    <div class="text-muted small fst-italic text-truncate mb-1 dish-subname-heading" data-dish-id="{{ (int)$dish->menu_id }}" style="font-size: 0.76rem;"
                                         data-en="{{ $dish->menu_name_vi ?: $dish->menu_name }}" data-vi="{{ $dish->menu_name }}">
                                        {{ $dish->menu_name_vi ?: $dish->menu_name }}
                                    </div>
                                    <p class="text-muted small mb-2 dish-desc-text" data-dish-id="{{ (int)$dish->menu_id }}" style="font-size: 0.77rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <span data-en="{{ $dish->menu_description ?: $dish->menu_description_vi }}" data-vi="{{ $dish->menu_description_vi ?: $dish->menu_description }}">
                                            {{ $dish->menu_description ?: $dish->menu_description_vi }}
                                        </span>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mt-auto pt-1">
                                        <div class="dish-price">
                                            @if((float)$dish->menu_price > 0)
                                                {{ number_format((float)$dish->menu_price, 0, ',', '.') }} ₫
                                            @else
                                                <span data-i18n="market_price" data-en="Market Price" data-vi="Theo Thời Giá">Market Price</span>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center gap-1" onclick="event.stopPropagation();">
                                            <button type="button" class="btn-bamboo-detail" onclick='openDishDetailModal(@json($dishPayload))'>
                                                <i class="fa-regular fa-eye me-1"></i><span data-i18n="btn_details" data-en="Details" data-vi="Chi tiết">Details</span>
                                            </button>
                                            @if($isQrMode)
                                                @if(!empty($dish->is_sold_out))
                                                    <button type="button" class="btn btn-sm btn-secondary disabled" disabled style="font-size: 0.75rem; border-radius: 9999px; padding: 4px 10px; opacity: 0.7;">
                                                        <i class="fa-solid fa-ban me-1"></i><span data-i18n="btn_sold_out" data-en="Sold Out" data-vi="Đã Hết">Sold Out</span>
                                                    </button>
                                                @else
                                                    <button type="button" class="btn-bamboo-add" onclick='addToBambooCart({{ (int)$dish->menu_id }}, @json($dish->menu_name_vi ?: $dish->menu_name), @json($dish->menu_name), {{ (float)$dish->menu_price }}, @json($dish->printer_station ?: $cat->printer_station), @json($dish->image_url))'>
                                                        <i class="fa-solid fa-plus me-1"></i><span data-i18n="btn_add" data-en="Add" data-vi="Chọn">Add</span>
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>

<!-- REAL RESTAURANT PHOTO GALLERY SECTION (Prevents customer confusion with other restaurants) -->
<section class="py-5 border-top" id="bamboo-gallery-section" style="background: #E9F5EC;">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="badge px-3 py-1 mb-2 text-white fw-bold" style="background: var(--bamboo-green);">
                    <i class="fa-solid fa-camera-retro me-1"></i>
                    <span data-i18n="gal_badge" data-en="OFFICIAL RESTAURANT PHOTOS • AVOID CONFUSION" data-vi="HÌNH ẢNH THỰC TẾ NHÀ HÀNG • TRÁNH NHẦM LẪN">OFFICIAL RESTAURANT PHOTOS • AVOID CONFUSION</span>
                </span>
                <h2 class="font-serif-bamboo fw-bold mb-1" style="color: var(--bamboo-green-deep);" data-i18n="gal_title" data-en="Real Space & Atmosphere at Bamboo Restaurant (Ong Lang)" data-vi="Hình Ảnh Thực Tế Không Gian Bamboo Restaurant (Ông Lang)">
                    Real Space & Atmosphere at Bamboo Restaurant (Ong Lang)
                </h2>
                <p class="text-muted mb-0" style="max-width: 720px;" data-i18n="gal_subtitle" data-en="Take a look at our authentic bamboo facade, glowing lantern indoor hall, and beachside dining area at Dinh Ba, Ong Lang so you can easily recognize the right Bamboo Restaurant when arriving." data-vi="Hình ảnh thực tế mặt tiền kiến trúc tre, khu đèn lồng trong nhà và khu bàn bãi cát tại Dinh Bà, Ông Lang giúp quý khách nhận diện chính xác nhà hàng Bamboo khi đến nơi.">
                    Take a look at our authentic bamboo facade, glowing lantern indoor hall, and beachside dining area at Dinh Ba, Ong Lang so you can easily recognize the right Bamboo Restaurant when arriving.
                </p>
            </div>
            <a href="{{ $mapDirUrl }}" target="_blank" rel="noopener" class="btn btn-success fw-bold px-3 py-2" style="background: var(--bamboo-green);">
                <i class="fa-solid fa-location-dot text-warning me-1"></i>
                <span data-i18n="gal_map_btn" data-en="View Exact Pin on Google Maps" data-vi="Xem Đúng Vị Trí Trên Google Maps">View Exact Pin on Google Maps</span>
            </a>
        </div>

        <div class="row g-4">
            @foreach($galleryItems as $idx => $gItem)
                <div class="col-md-6 col-lg-4">
                    <div class="gallery-card d-flex flex-column" data-gallery-id="{{ $gItem['id'] ?? 'gal-'.($idx+1) }}" onclick='openGalleryLightbox(@json($gItem))'>
                        <div class="gallery-img-box">
                            <img src="{{ $gItem['image_url'] ?? '/images/bamboo/hero-bg.jpg' }}" alt="{{ $gItem['title_en'] ?? 'Bamboo Restaurant' }}" loading="lazy" onerror="this.src='/images/bamboo/hero-bg.jpg'">
                            <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 shadow-sm text-white gallery-item-tag" data-gal-id="{{ $gItem['id'] ?? 'gal-'.($idx+1) }}" style="background: rgba(16, 40, 26, 0.86); border: 1px solid var(--bamboo-gold);"
                                  data-en="{{ $gItem['tag_en'] ?? '🎋 Bamboo Space' }}" data-vi="{{ $gItem['tag_vi'] ?? '🎋 Không gian Bamboo' }}">
                                {{ $gItem['tag_en'] ?? '🎋 Bamboo Space' }}
                            </span>
                            <span class="position-absolute bottom-0 end-0 m-2 badge bg-dark bg-opacity-75 text-warning">
                                <i class="fa-solid fa-expand me-1"></i><span data-i18n="lbl_zoom" data-en="Zoom" data-vi="Phóng to">Zoom</span>
                            </span>
                        </div>
                        <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="fw-bold h6 mb-1 gallery-item-title" data-gal-id="{{ $gItem['id'] ?? 'gal-'.($idx+1) }}" style="color: var(--bamboo-green-dark);"
                                    data-en="{{ $gItem['title_en'] ?? '' }}" data-vi="{{ $gItem['title_vi'] ?? '' }}">
                                    {{ $gItem['title_en'] ?? '' }}
                                </h5>
                                <p class="small text-muted mb-0 gallery-item-desc" data-gal-id="{{ $gItem['id'] ?? 'gal-'.($idx+1) }}"
                                   data-en="{{ $gItem['desc_en'] ?? '' }}" data-vi="{{ $gItem['desc_vi'] ?? '' }}">
                                    {{ $gItem['desc_en'] ?? '' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

@if(!$isQrMode)
<!-- PUBLIC VISITORS SECTION 1: Bamboo Dining Spaces (Indoor & Beach Sand Area) -->
<section class="py-5 border-top" id="bamboo-story-section" style="background: #F2F8F3;">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge bg-warning text-dark px-3 py-1 mb-2 fw-bold" data-i18n="zones_badge">🎋 ONG LANG BEACH • PHU QUOC ISLAND</span>
            <h2 class="font-serif-bamboo fw-bold" style="color: var(--bamboo-green-deep);" data-i18n="zones_title" data-en="Two Signature Dining Zones at Bamboo Phu Quoc ({{ $totalTablesCount ?? 30 }} Tables)" data-vi="2 Khu Vực Trải Nghiệm Tại Bamboo Phú Quốc ({{ $totalTablesCount ?? 30 }} Bàn)">
                Two Signature Dining Zones at Bamboo Phu Quoc ({{ $totalTablesCount ?? 30 }} Tables)
            </h2>
            <p class="text-muted mx-auto mb-0" style="max-width: 680px;" data-i18n="hero_story_content" data-en="{{ $storyContentEn }}" data-vi="{{ $storyContentVi }}">
                {{ $storyContentEn }}
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="space-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge zone-pill-indoor px-3 py-1" data-en="🏠 INDOOR BAMBOO HALL ({{ $indoorTablesCount ?? 10 }} TABLES)" data-i18n="indoor_badge" data-vi="🏠 KHU VỰC TRONG NHÀ ({{ $indoorTablesCount ?? 10 }} BÀN)">🏠 INDOOR BAMBOO HALL ({{ $indoorTablesCount ?? 10 }} TABLES)</span>
                            <span class="text-warning small" data-en="{{ $indoorTablesCount ?? 10 }} Tables • Bamboo Lanterns" data-i18n="indoor_sub" data-vi="{{ $indoorTablesCount ?? 10 }} Bàn • Đèn Lồng Tre">{{ $indoorTablesCount ?? 10 }} Tables • Bamboo Lanterns</span>
                        </div>
                        <h4 class="font-serif-bamboo text-warning mb-2" data-i18n="indoor_title" data-en="{{ $indoorTitleEn }}" data-vi="{{ $indoorTitleVi }}">
                            {{ $indoorTitleEn }}
                        </h4>
                        <p class="small text-light opacity-75 mb-3" data-i18n="indoor_desc" data-en="{{ $indoorDescEn }}" data-vi="{{ $indoorDescVi }}">
                            {{ $indoorDescEn }}
                        </p>
                    </div>
                    <div>
                        <a href="#bamboo-reservation-section" onclick="selectPreferredZone('indoor')" class="btn btn-sm btn-outline-warning">
                            <i class="fa-solid fa-calendar-check me-1"></i> <span data-en="Book Indoor Table" data-i18n="btn_book_indoor" data-vi="Đặt Bàn Khu Trong Nhà">Book Indoor Table</span>
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="space-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge zone-pill-beach px-3 py-1" data-en="🏖️ BEACHSIDE SAND AREA ({{ $beachTablesCount ?? 20 }} TABLES)" data-i18n="beach_badge" data-vi="🏖️ KHU VỰC BÃI CÁT ({{ $beachTablesCount ?? 20 }} BÀN)">🏖️ BEACHSIDE SAND AREA ({{ $beachTablesCount ?? 20 }} TABLES)</span>
                            <span class="text-warning small" data-en="{{ $beachTablesCount ?? 20 }} Tables • Ocean Breeze" data-i18n="beach_sub" data-vi="{{ $beachTablesCount ?? 20 }} Bàn • Gió Biển Ông Lang">{{ $beachTablesCount ?? 20 }} Tables • Ocean Breeze</span>
                        </div>
                        <h4 class="font-serif-bamboo text-warning mb-2" data-i18n="beach_title" data-en="{{ $beachTitleEn }}" data-vi="{{ $beachTitleVi }}">
                            {{ $beachTitleEn }}
                        </h4>
                        <p class="small text-light opacity-75 mb-3" data-i18n="beach_desc" data-en="{{ $beachDescEn }}" data-vi="{{ $beachDescVi }}">
                            {{ $beachDescEn }}
                        </p>
                    </div>
                    <div>
                        <a href="#bamboo-reservation-section" onclick="selectPreferredZone('beach')" class="btn btn-sm btn-warning fw-semibold text-dark">
                            <i class="fa-solid fa-umbrella-beach me-1"></i> <span data-en="Book Beach Sand Table" data-i18n="btn_book_beach" data-vi="Đặt Bàn Khu Bãi Cát Biển">Book Beach Sand Table</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PUBLIC VISITORS SECTION 2: Advance Table Reservation (No Payment Required) -->
<section class="py-5 border-top" id="bamboo-reservation-section" style="background: #F6FAF6;">
    <div class="container">
        <div class="reservation-box p-4 p-lg-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5">
                    <span class="badge bg-warning text-dark fw-bold px-3 py-1 mb-2">
                        <i class="fa-solid fa-shield-heart me-1"></i> <span data-en="FREE TABLE HOLD — NO PREPAYMENT REQUIRED" data-i18n="res_free_badge" data-vi="MIỄN PHÍ GIỮ CHỖ — KHÔNG CẦN THANH TOÁN TRƯỚC">FREE TABLE HOLD — NO PREPAYMENT REQUIRED</span>
                    </span>
                    <h2 class="font-serif-bamboo fw-bold text-warning mb-3" data-i18n="res_heading" data-en="Reserve Your Table at Bamboo Phu Quoc" data-vi="Đặt Bàn Giữ Chỗ Trước Tại Bamboo">
                        Reserve Your Table at Bamboo Phu Quoc
                    </h2>
                    <p class="text-white-50 mb-3" data-i18n="res_notice_free" data-en="{{ $resNoteEn }}" data-vi="{{ $resNoteVi }}">
                        {{ $resNoteEn }}
                    </p>
                    <div class="p-3 rounded-3 mb-3" style="background: rgba(255,255,255,0.07); border: 1px solid rgba(212,163,89,0.35);">
                        <div class="fw-bold text-warning mb-2"><i class="fa-solid fa-sparkles me-1"></i> <span data-en="Benefits of reserving in advance:" data-i18n="res_benefits_title" data-vi="Quyền lợi khi đặt bàn trước:">Benefits of reserving in advance:</span></div>
                        <ul class="small text-light mb-0 ps-3 d-grid gap-1">
                            <li data-en="Priority seating at our Sunset Beach Sand Area or Indoor Bamboo Lantern Hall." data-i18n="res_benefit_1" data-vi="Ưu tiên chọn vị trí đẹp tại Khu Bãi Cát ngắm hoàng hôn Ông Lang hoặc Khu Nhà Tre Đèn Lồng.">Priority seating at our Sunset Beach Sand Area or Indoor Bamboo Lantern Hall.</li>
                            <li data-en="No deposit or online payment needed — simply leave your name and phone number." data-i18n="res_benefit_2" data-vi="Không cần đặt cọc hay thanh toán online — chỉ cần để lại tên và số điện thoại.">No deposit or online payment needed — simply leave your name and phone number.</li>
                            <li data-en="Once seated, scan the table QR code to order fresh dishes directly to your table." data-i18n="res_benefit_3" data-vi="Khi đến bàn, quý khách quét mã QR ngay trên bàn để gọi món nóng hổi.">Once seated, scan the table QR code to order fresh dishes directly to your table.</li>
                        </ul>
                    </div>
                    <div class="small text-white-50">
                        <i class="fa-solid fa-phone-volume text-warning me-1"></i> <span data-en="Large group or special event? Call/WhatsApp:" data-i18n="res_group_call" data-vi="Cần hỗ trợ đoàn đông người? Gọi ngay:">Large group or special event? Call/WhatsApp:</span> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneDisplay) }}" class="text-warning fw-bold text-decoration-none">{{ $phoneDisplay }}</a>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="bg-white text-dark p-4 rounded-4 shadow">
                        <h5 class="fw-bold mb-3" style="color: var(--bamboo-green-dark);">
                            <i class="fa-solid fa-calendar-plus text-success me-2"></i>
                            <span data-i18n="res_form_title" data-en="Table Reservation Form (No Payment Required)" data-vi="Phiếu Đặt Bàn Giữ Chỗ (Không Cần Thanh Toán)">Table Reservation Form (No Payment Required)</span>
                        </h5>

                        <div id="reservationSuccessAlert" class="alert alert-success d-none"></div>

                        <form id="bambooReservationForm" onsubmit="submitTableReservation(event)">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold" data-en="Full Name *" data-i18n="res_lbl_name" data-vi="Họ và tên quý khách *">Full Name *</label>
                                    <input type="text" id="resCustomerName" class="form-control" required placeholder="e.g. John Smith / Nguyen Van Minh">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold" data-en="Phone / WhatsApp / Zalo *" data-i18n="res_lbl_phone" data-vi="Số điện thoại liên hệ *">Phone / WhatsApp / Zalo *</label>
                                    <input type="tel" id="resCustomerPhone" class="form-control" required placeholder="e.g. +84 989 259 626">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold" data-en="Date *" data-i18n="res_lbl_date" data-vi="Ngày đến *">Date *</label>
                                    <input type="date" id="resDate" class="form-control" required value="{{ now()->timezone('Asia/Ho_Chi_Minh')->toDateString() }}" min="{{ now()->timezone('Asia/Ho_Chi_Minh')->toDateString() }}" onchange="refreshReservationTimeSlots()">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold" data-en="Arrival Time *" data-i18n="res_lbl_time" data-vi="Giờ dự kiến *">Arrival Time *</label>
                                    <select id="resTime" class="form-select" required>
                                        <option value="17:30">05:30 PM (Sunset)</option>
                                        <option value="18:00">06:00 PM (Sunset)</option>
                                        <option value="18:30" selected>06:30 PM (Dinner)</option>
                                        <option value="19:00">07:00 PM (Dinner)</option>
                                        <option value="19:30">07:30 PM (Dinner)</option>
                                        <option value="20:00">08:00 PM (Dinner)</option>
                                        <option value="20:30">08:30 PM (Dinner)</option>
                                        <option value="21:00">09:00 PM (Dinner)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold" data-en="Number of Guests *" data-i18n="res_lbl_guests" data-vi="Số lượng khách *">Number of Guests *</label>
                                    <input type="number" id="resGuests" class="form-control" required min="1" max="100" value="4">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold" data-en="Preferred Seating Zone" data-i18n="res_lbl_zone" data-vi="Khu vực muốn ngồi">Preferred Seating Zone</label>
                                    <select id="resZone" class="form-select">
                                        <option value="beach" id="optResZoneBeach">🏖️ Beachside Sand Area (Tables 11 – 30)</option>
                                        <option value="indoor" id="optResZoneIndoor">🏠 Indoor Bamboo Lantern Hall (Tables 01 – 10)</option>
                                        <option value="any" id="optResZoneAny">✨ Any Zone (Best Available Table)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold" data-en="Email (Optional)" data-i18n="res_lbl_email" data-vi="Email (Tùy chọn)">Email (Optional)</label>
                                    <input type="email" id="resEmail" class="form-control" placeholder="email@example.com">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold" data-en="Special Requests (Baby chair, beachside table, dietary notes...)" data-i18n="res_lbl_requests" data-vi="Ghi chú yêu cầu đặc biệt (Ghế trẻ em, bàn sát biển, món muốn dặn trước...)">Special Requests (Baby chair, beachside table, dietary notes...)</label>
                                    <textarea id="resSpecialRequest" class="form-control" rows="2" placeholder="e.g. Sunset table near the beach, 1 baby chair..."></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" id="btnSubmitReservation" class="btn btn-lg w-100 fw-bold text-white" style="background: var(--bamboo-green); border: 2px solid var(--bamboo-gold);">
                                        <i class="fa-solid fa-calendar-check me-2 text-warning"></i>
                                        <span data-i18n="btn_confirm_res" data-en="CONFIRM FREE TABLE RESERVATION" data-vi="XÁC NHẬN ĐẶT BÀN GIỮ CHỖ (MIỄN PHÍ)">CONFIRM FREE TABLE RESERVATION</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PUBLIC VISITORS SECTION 3: Google Maps Directions & Contact Info -->
<section class="py-5 border-top" id="bamboo-map-section" style="background: #E9F5EC;">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-5">
                <div class="bg-white p-4 rounded-4 shadow-sm h-100 d-flex flex-column justify-content-between border" style="border-color: rgba(45, 106, 62, 0.35) !important;">
                    <div>
                        <span class="badge text-white px-3 py-1 mb-2" style="background: var(--bamboo-green);"><i class="fa-solid fa-compass me-1"></i> <span data-en="OFFICIAL GOOGLE MAPS LOCATION" data-i18n="map_badge" data-vi="CHỈ ĐƯỜNG ĐẾN NHÀ HÀNG">OFFICIAL GOOGLE MAPS LOCATION</span></span>
                        <h3 class="font-serif-bamboo fw-bold mb-2" style="color: var(--bamboo-green-deep);" data-en="Location & Turn-by-Turn Directions" data-i18n="map_title" data-vi="Bản Đồ & Hướng Dẫn Đường Đi">
                            Location & Turn-by-Turn Directions
                        </h3>
                        <p class="text-muted small mb-3" data-i18n="map_landmark" data-en="{{ $landmarkEn }}" data-vi="{{ $landmarkVi }}">
                            {{ $landmarkEn }}
                        </p>

                        <div class="d-grid gap-3 mb-4">
                            <div class="d-flex gap-3 align-items-start">
                                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <div>
                                    <div class="fw-bold small" data-en="Address" data-i18n="map_addr_title" data-vi="Địa chỉ">Address</div>
                                    <div class="small text-muted" data-i18n="address_val" data-en="{{ $addrEn }}" data-vi="{{ $addrVi }}">{{ $addrEn }}</div>
                                </div>
                            </div>
                            <div class="d-flex gap-3 align-items-start">
                                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                                    <i class="fa-solid fa-phone-volume"></i>
                                </div>
                                <div>
                                    <div class="fw-bold small" data-en="Hotline / WhatsApp / Zalo" data-i18n="map_phone_title" data-vi="Điện thoại hỗ trợ chỉ đường & đặt bàn">Hotline / WhatsApp / Zalo</div>
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneDisplay) }}" class="fw-bold text-success text-decoration-none">{{ $phoneDisplay }}</a>
                                </div>
                            </div>
                            <div class="d-flex gap-3 align-items-start">
                                <div class="rounded-circle bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                                    <i class="fa-regular fa-clock"></i>
                                </div>
                                <div>
                                    <div class="fw-bold small" data-en="Opening Hours" data-i18n="map_hours_title" data-vi="Giờ mở cửa">Opening Hours</div>
                                    <div class="small text-muted" data-i18n="open_daily_hours">{{ $openHours }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="{{ $mapDirUrl }}" target="_blank" rel="noopener" class="btn fw-bold py-2 text-white" style="background: var(--bamboo-green);">
                            <i class="fa-solid fa-diamond-turn-right text-warning me-2"></i>
                            <span data-i18n="btn_open_gmaps" data-en="Open Google Maps Directions to Bamboo" data-vi="Mở Google Maps Chỉ Đường Đến Bamboo">Open Google Maps Directions to Bamboo</span>
                        </a>
                        <div class="row g-2">
                            <div class="col-4">
                                <a href="https://zalo.me/0989259626" target="_blank" rel="noopener" class="btn text-white fw-bold w-100 py-2 d-flex align-items-center justify-content-center text-truncate" style="background: #0068FF; font-size: 0.82rem; border-radius: 8px;">
                                    <i class="fa-solid fa-comment-dots me-1"></i> Zalo
                                </a>
                            </div>
                            <div class="col-4">
                                <a href="https://wa.me/84989259626" target="_blank" rel="noopener" class="btn btn-success fw-bold w-100 py-2 d-flex align-items-center justify-content-center text-truncate" style="font-size: 0.82rem; border-radius: 8px;">
                                    <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                                </a>
                            </div>
                            <div class="col-4">
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneDisplay) }}" class="btn btn-outline-success fw-bold w-100 py-2 d-flex align-items-center justify-content-center text-truncate" style="font-size: 0.82rem; border-radius: 8px;">
                                    <i class="fa-solid fa-phone me-1"></i> Hotline
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="rounded-4 overflow-hidden shadow-sm h-100 border" style="min-height: 390px; border-color: rgba(45, 106, 62, 0.45) !important;">
                    <iframe
                        src="{{ $mapEmbedUrl }}"
                        width="100%"
                        height="100%"
                        style="border:0; min-height: 390px;"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="Bamboo Restaurant Ong Lang Phu Quoc Map">
                    </iframe>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

<!-- Footer (Bamboo Forest Green & Gold) -->
<footer class="py-4 text-white" style="background: #0E2316; border-top: 3px solid var(--bamboo-gold);">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-md-7">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo" style="height: 42px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                    <div>
                        <h5 class="font-serif-bamboo mb-0 text-warning">🎋 BAMBOO RESTAURANT PHU QUOC</h5>
                        <small class="text-white-50" data-i18n="address_val" data-en="{{ $addrEn }}" data-vi="{{ $addrVi }}">{{ $addrEn }}</small>
                    </div>
                </div>
                <p class="small text-white-50 mb-0">
                    <span data-i18n="lbl_hotline">Hotline</span>: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneDisplay) }}" class="text-warning text-decoration-none">{{ $phoneDisplay }}</a> •
                    WhatsApp: <a href="https://wa.me/84989259626" target="_blank" rel="noopener" class="text-success fw-bold text-decoration-none"><i class="fa-brands fa-whatsapp me-1"></i>{{ $whatsappDisplay }}</a> •
                    Email: <a href="mailto:{{ $emailDisplay }}" class="text-warning text-decoration-none">{{ $emailDisplay }}</a> •
                    <a href="{{ $mapDirUrl }}" target="_blank" rel="noopener" class="text-warning text-decoration-none"><i class="fa-solid fa-location-dot me-1"></i>Google Maps</a>
                </p>
            </div>
            <div class="col-md-5 text-md-end">
                <div class="small text-white-50">
                    © {{ date('Y') }} Bamboo Restaurant Phu Quoc • <span data-i18n="footer_brand_sub" data-en="Woodfire Seafood & Lantern Dining at Ong Lang Beach" data-vi="Ẩm thực Hải Sản Nướng Củi & Đèn Lồng Ông Lang">Woodfire Seafood & Lantern Dining at Ong Lang Beach</span>
                    <div class="mt-1"><span data-i18n="footer_rights">All Rights Reserved.</span></div>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- DEDICATED SUNSET HAPPY HOUR RESERVATION POPUP MODAL (VIP DEPOSIT REQUIRED) -->
<div class="modal fade" id="modalSunsetReservation" tabindex="-1" aria-labelledby="sunsetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 24px;">
            <!-- Modal Header -->
            <div class="modal-header border-0 text-center flex-column position-relative text-white py-4 px-3" style="background: linear-gradient(135deg, #78350F 0%, #B45309 50%, #132A1C 100%); border-bottom: 3px solid #F59E0B;">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="bg-white p-2 rounded-3 shadow-sm mb-2 d-inline-block">
                    <img src="/images/bamboo/bamboo-logo.png" alt="Bamboo Restaurant" style="height: 44px; width: auto;">
                </div>
                <div class="badge px-3 py-1 rounded-pill mb-2 fw-bold text-uppercase" style="background: rgba(254, 243, 199, 0.25); border: 1px solid rgba(253, 230, 138, 0.6); color: #FEF3C7; font-size: 0.8rem; letter-spacing: 1px;" data-i18n="sunset_modal_badge">
                    🌅 PHÚ QUỐC SUNSET BEACH VIP • ĐẶT BÀN GIỜ VÀNG HOÀNG HÔN
                </div>
                <h4 class="modal-title fw-bold text-white mb-1" id="sunsetModalTitle" data-i18n="sunset_modal_title">
                    Đặt Bàn Bãi Cát Ven Biển — Ngắm Hoàng Hôn & Ưu Đãi Giờ Vàng
                </h4>
                <div class="small text-warning" style="font-size: 0.85rem;" data-i18n="sunset_modal_hours_sub">
                    Khung Giờ Vàng {{ $hhStart }} – {{ $hhEnd }} Hàng Ngày • Giảm Ngay {{ $hhRate }}% Đồ Uống & Cocktail
                </div>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-4 bg-light-subtle">
                <!-- VÌ SAO CẦN ĐẶT CỌC CHO KHUNG GIỜ NÀY? (LÝ DO RÕ RÀNG, MINH BẠCH) -->
                <div class="rounded-4 p-3 mb-4 shadow-sm" style="background: #FFFBEB; border: 1.5px solid #F59E0B;">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="fs-4">📢</span>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.98rem;" data-i18n="sunset_reason_title">
                            Vì sao khung giờ Hoàng Hôn Bãi Biển cần đặt cọc giữ chỗ?
                        </h6>
                    </div>
                    <div class="small text-secondary mb-2" style="line-height: 1.65;">
                        <div class="mb-1" data-i18n="sunset_reason_1">
                            🌊 <strong>Vị trí ngắm hoàng hôn đắc địa có hạn:</strong> Khu vực bàn tiệc đặt trực tiếp trên bãi cát mềm sát mép sóng biển Ông Lang chỉ có duy nhất <strong>20 bàn</strong> view trực diện biển, trong khi khung giờ chiều tà {{ $hhStart }} – 19:30 là thời điểm cao điểm và đông khách nhất đảo Phú Quốc.
                        </div>
                        <div class="mb-1" data-i18n="sunset_reason_2">
                            🛡️ <strong>Cam kết chắc chắn 100% có bàn đẹp:</strong> Khoản đặt cọc giữ chỗ <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / bàn</strong> nhằm đảm bảo nhà hàng chuẩn bị sẵn sàng vị trí bàn đẹp nhất cho quý khách đúng giờ hẹn, tránh tình trạng đặt chỗ ảo khiến thực khách đến trực tiếp không có bàn ngồi.
                        </div>
                        <div class="p-2 rounded-3 bg-success bg-opacity-10 border border-success text-success fw-bold mt-2" data-i18n="sunset_reason_deduct">
                            <i class="fa-solid fa-circle-check me-1"></i>
                            CẤN TRỪ 100% VÀO HÓA ĐƠN: Toàn bộ số tiền cọc {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ sẽ được hoàn trừ trực tiếp vào hóa đơn khi Quý khách dùng bữa tại nhà hàng!
                        </div>
                    </div>
                    <div class="small text-muted fst-italic" style="font-size: 11px;" data-i18n="sunset_reason_free_note">
                        * Lưu ý: Khách đặt bàn vào các khung giờ khác hoặc dùng bữa tại Khu Nhà Tre Đèn Lồng trong nhà vẫn hoàn toàn miễn phí không yêu cầu đặt cọc.
                    </div>
                </div>

                <!-- FORM ĐẶT BÀN HOÀNG HÔN RIÊNG BIỆT -->
                <form id="sunsetReservationForm" onsubmit="submitSunsetReservation(event)">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_name">Họ và tên Quý khách *</label>
                            <input type="text" id="sunsetCustomerName" class="form-control" required placeholder="VD: Anh Minh / Sarah Johnson" data-i18n-ph="sunset_name_ph">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_phone">Số điện thoại liên hệ (Zalo / WhatsApp) *</label>
                            <input type="tel" id="sunsetCustomerPhone" class="form-control" required placeholder="VD: 0989 259 626 / +84..." data-i18n-ph="sunset_phone_ph">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_date">Ngày dùng bữa *</label>
                            <input type="date" id="sunsetDate" class="form-control" required value="{{ now()->timezone('Asia/Ho_Chi_Minh')->toDateString() }}" min="{{ now()->timezone('Asia/Ho_Chi_Minh')->toDateString() }}" onchange="refreshSunsetTimeSlots()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_time">Giờ đón hoàng hôn *</label>
                            <select id="sunsetTime" class="form-select fw-bold text-primary" required>
                                <option value="17:30" data-i18n="sunset_t_1730" selected>17:30 (🌅 Hoàng Hôn Đẹp Nhất)</option>
                                <option value="18:00" data-i18n="sunset_t_1800">18:00 (Chạng vạng lãng mạn)</option>
                                <option value="18:30" data-i18n="sunset_t_1830">18:30 (Đèn lồng lung linh)</option>
                                <option value="19:00" data-i18n="sunset_t_1900">19:00 (Gió biển ban tối)</option>
                                <option value="19:30" data-i18n="sunset_t_1930">19:30 (Bữa tối bãi cát)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_guests">Số lượng khách *</label>
                            <input type="number" id="sunsetGuests" class="form-control" required min="1" max="50" value="2">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_zone">Khu vực bàn đặt</label>
                            <input type="text" class="form-control bg-light fw-bold text-success" value="🏖️ Khu Bàn Bãi Cát Ven Biển (Ngắm Hoàng Hôn)" readonly data-i18n-val="lbl_sunset_zone_val">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_email">Email nhận hóa đơn cọc & vé bàn</label>
                            <input type="email" id="sunsetEmail" class="form-control" placeholder="email@gmail.com (tùy chọn)" data-i18n-ph="sunset_email_ph">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-dark" data-i18n="lbl_sunset_notes">Ghi chú yêu cầu đặc biệt</label>
                            <textarea id="sunsetSpecialRequest" class="form-control" rows="2" placeholder="VD: Bàn sát mép biển, setup kỷ niệm ngày cưới, ghế trẻ em..." data-i18n-ph="sunset_notes_ph"></textarea>
                        </div>

                        <!-- Cọc giữ chỗ hiển thị minh bạch -->
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center p-3 rounded-3 bg-white border shadow-sm">
                                <div>
                                    <span class="small text-muted d-block" data-i18n="lbl_sunset_deposit_label">Khoản đặt cọc giữ chỗ:</span>
                                    <span class="fs-5 fw-bold text-danger">{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫</span>
                                    <span class="small text-muted" data-i18n="lbl_sunset_deposit_sub">/ bàn (Cấn trừ vào hóa đơn dùng bữa)</span>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-warning text-dark px-3 py-2 fw-bold" data-i18n="lbl_sunset_qr_hint">
                                        <i class="fa-solid fa-qrcode me-1"></i> Quét VietQR cọc sau khi xác nhận
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" id="btnSubmitSunsetRes" class="btn btn-lg w-100 fw-bold text-white py-3 shadow" style="background: linear-gradient(135deg, #B45309 0%, #D97706 100%); border: none; border-radius: 14px;">
                                <i class="fa-solid fa-umbrella-beach me-2"></i>
                                <span data-i18n="btn_sunset_submit">XÁC NHẬN ĐẶT BÀN HOÀNG HÔN & NHẬN MÃ CHUYỂN CỌC</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- RESERVATION SUCCESS CONFIRMATION POPUP MODAL -->
<div class="modal fade" id="reservationSuccessModal" tabindex="-1" aria-labelledby="resModalTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 20px;">
            <!-- Modal Header with Bamboo Green Gradient & Logo -->
            <div class="modal-header border-0 text-center flex-column position-relative text-white py-4 px-3" style="background: linear-gradient(135deg, #132A1C 0%, #1D432B 100%); border-bottom: 3px solid var(--bamboo-gold);">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="bg-white p-2 rounded-3 shadow-sm mb-2 d-inline-block">
                    <img src="/images/bamboo/bamboo-logo.png" alt="Bamboo Restaurant Phu Quoc" style="height: 48px; width: auto;">
                </div>
                <div class="text-warning small fw-bold text-uppercase" style="letter-spacing: 2px;">🎋 BAMBOO RESTAURANT • PHU QUOC</div>
                <h4 class="modal-title fw-bold text-white mb-1" id="resModalTitle">Table Reservation Confirmed!</h4>
                <div class="small text-white-50" id="resModalSubtitle">Woodfire Seafood & Sunset Dining at Ong Lang Beach</div>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-4 bg-light-subtle">
                <!-- Highlight Booking Code Card -->
                <div class="text-center p-3 rounded-4 mb-3 border" style="background: #FAF5EB; border-color: #D4A359 !important; border-style: dashed !important; border-width: 2px !important;">
                    <div class="text-muted small text-uppercase fw-bold" id="resModalCodeLabel" style="letter-spacing: 1.5px;">Reservation Booking Code</div>
                    <div class="fs-2 fw-bold text-danger my-1" id="resModalCode" style="letter-spacing: 3px;">#BB-00000</div>
                    <span class="badge bg-success-subtle text-success border border-success fw-bold px-3 py-1" id="resModalStatusBadge">
                        <i class="fa-solid fa-circle-check me-1"></i> CONFIRMED & RESERVED
                    </span>
                </div>

                <!-- Reservation Details Summary Table -->
                <div class="bg-white rounded-3 p-3 border mb-3 shadow-sm">
                    <div class="row g-2 small">
                        <div class="col-6 col-md-4 text-muted fw-semibold" id="resLblGuest">👤 Guest Name:</div>
                        <div class="col-6 col-md-8 fw-bold text-dark text-end text-md-start" id="resValName">—</div>

                        <div class="col-6 col-md-4 text-muted fw-semibold" id="resLblPhone">📞 Phone Number:</div>
                        <div class="col-6 col-md-8 fw-bold text-dark text-end text-md-start" id="resValPhone">—</div>

                        <div class="col-6 col-md-4 text-muted fw-semibold" id="resLblDate">📅 Dining Date:</div>
                        <div class="col-6 col-md-8 fw-bold text-success text-end text-md-start" id="resValDate">—</div>

                        <div class="col-6 col-md-4 text-muted fw-semibold" id="resLblTime">⏰ Arrival Time:</div>
                        <div class="col-6 col-md-8 fw-bold text-success text-end text-md-start" id="resValTime">—</div>

                        <div class="col-6 col-md-4 text-muted fw-semibold" id="resLblParty">👥 Party Size:</div>
                        <div class="col-6 col-md-8 fw-bold text-dark text-end text-md-start" id="resValParty">—</div>

                        <div class="col-6 col-md-4 text-muted fw-semibold" id="resLblZone">🌴 Seating Area:</div>
                        <div class="col-6 col-md-8 fw-bold text-dark text-end text-md-start" id="resValZone">—</div>

                        <div class="col-6 col-md-4 text-muted fw-semibold" id="resLblNotes">📝 Special Request:</div>
                        <div class="col-6 col-md-8 text-dark text-end text-md-start fst-italic" id="resValNotes">None</div>
                    </div>
                </div>

                <!-- SUNSET BEACH DEPOSIT BOX (Conditional when Beach Area + Sunset Hours require deposit) -->
                <div id="resModalDepositBox" class="p-3 rounded-4 mb-3 d-none" style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border: 1.5px solid #F59E0B;">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="fs-5">🌅</span>
                        <div>
                            <strong class="text-uppercase text-dark small" id="resModalDepositTitle">YÊU CẦU ĐẶT CỌC GIỮ BÀN HOÀNG HÔN (BÃI CÁT)</strong>
                            <div class="text-muted" style="font-size: 11px;">Hoàn trừ 100% vào hóa đơn dùng bữa khi Quý khách tới nhận bàn</div>
                        </div>
                    </div>
                    <div class="row align-items-center g-3">
                        <div class="col-sm-5 text-center">
                            <img id="resModalDepositQr" src="" alt="VietQR Đặt Cọc" class="img-fluid rounded-3 border border-warning shadow-sm" style="max-height: 180px;">
                            <div class="text-muted mt-1" style="font-size: 10px;">Quét mã VietQR bằng App Ngân Hàng</div>
                        </div>
                        <div class="col-sm-7 small">
                            <div class="mb-1">Số tiền cọc: <strong class="text-danger fs-6" id="resModalDepositAmount">200.000 ₫</strong></div>
                            <div class="mb-1">Ngân hàng: <strong id="resModalDepositBank">ICB (VietinBank)</strong></div>
                            <div class="mb-1">Số tài khoản: <strong class="text-primary font-monospace" id="resModalDepositAcc">106877259008</strong></div>
                            <div class="mb-1">Chủ tài khoản: <strong id="resModalDepositHolder">TA NGOC THU</strong></div>
                            <div class="p-2 rounded bg-white border small font-monospace text-break" id="resModalDepositMemo">BAMBOO COC ...</div>
                        </div>
                    </div>
                </div>

                <!-- Guest Notice Alert -->
                <div class="alert alert-success d-flex align-items-start gap-2 mb-3 py-2 px-3 small border-0" style="background: #E8F5E9; color: #1B5E20;">
                    <i class="fa-solid fa-circle-info fa-lg mt-1 flex-shrink-0 text-success"></i>
                    <div>
                        <strong id="resModalNoticeTitle">Important Note:</strong>
                        <div id="resModalNoticeText">We hold your reserved table with priority for 15 – 20 minutes from arrival time. Ong Lang Beach sunset is best between 17:15 – 18:30.</div>
                        <div id="resModalEmailNotice" class="mt-1 fw-semibold text-primary"></div>
                    </div>
                </div>

                <!-- Direct Action Buttons (Zalo, WhatsApp, Google Maps, Phone) -->
                <div class="row g-2">
                    <div class="col-6">
                        <a href="https://zalo.me/0989259626" target="_blank" rel="noopener" class="btn text-white fw-bold w-100 py-2 d-flex align-items-center justify-content-center text-truncate" style="background: #0068FF; font-size: 0.88rem; border-radius: 10px;">
                            <i class="fa-solid fa-comment-dots me-1 flex-shrink-0"></i> <span id="resModalBtnZalo">Chat Zalo</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="https://wa.me/84989259626" target="_blank" rel="noopener" class="btn btn-success fw-bold w-100 py-2 d-flex align-items-center justify-content-center text-truncate" style="font-size: 0.88rem; border-radius: 10px;">
                            <i class="fa-brands fa-whatsapp me-1 flex-shrink-0"></i> <span id="resModalBtnWhatsapp">WhatsApp</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ $mapDirUrl }}" target="_blank" rel="noopener" class="btn btn-warning fw-bold text-dark w-100 py-2 d-flex align-items-center justify-content-center text-truncate" style="font-size: 0.88rem; border-radius: 10px;">
                            <i class="fa-solid fa-diamond-turn-right me-1 flex-shrink-0"></i> <span id="resModalBtnMaps">Google Maps</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneDisplay) }}" class="btn btn-outline-dark fw-bold w-100 py-2 d-flex align-items-center justify-content-center text-truncate" style="font-size: 0.88rem; border-radius: 10px;">
                            <i class="fa-solid fa-phone me-1 flex-shrink-0"></i> <span id="resModalBtnPhone">{{ $phoneDisplay }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer justify-content-between bg-white py-2 px-4 border-top">
                <small class="text-muted" id="resModalFooterText">Bamboo Restaurant • Ong Lang Beach, Phu Quoc</small>
                <button type="button" class="btn btn-dark fw-bold px-4" data-bs-dismiss="modal" id="resModalBtnDone">Done</button>
            </div>
        </div>
    </div>
</div>

<!-- GALLERY PHOTO LIGHTBOX MODAL -->
<div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-warning border-2 overflow-hidden" style="border-radius: 20px;">
            <div class="modal-header border-secondary py-2 px-3" style="background: #10281A;">
                <span id="lightboxTag" class="badge bg-success border border-warning text-white"></span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 text-center bg-black">
                <img id="lightboxImg" src="" alt="Bamboo Restaurant Space" class="img-fluid" style="max-height: 72vh; object-fit: contain;">
            </div>
            <div class="modal-footer justify-content-between border-secondary" style="background: #10281A;">
                <div>
                    <h5 id="lightboxTitle" class="fw-bold text-warning mb-1"></h5>
                    <p id="lightboxDesc" class="small text-white-50 mb-0"></p>
                </div>
                <a href="{{ $mapDirUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-warning fw-bold text-dark">
                    <i class="fa-solid fa-location-arrow me-1"></i> Google Maps
                </a>
            </div>
        </div>
    </div>
</div>

<!-- RICH DISH DETAIL MODAL (Available to both Public Visitors & QR Table Guests) -->
<div class="modal fade" id="dishDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 overflow-hidden" style="border-radius: 20px;">
            <div class="row g-0">
                <div class="col-md-5 position-relative d-flex align-items-center justify-content-center p-3" style="min-height: 280px; background: #0E1F14 !important;">
                    <img id="detailDishImg" src="/images/bamboo/bamboo-logo.png" alt="Dish" class="w-100 h-100" style="object-fit: contain; max-height: 420px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                    <span id="detailDishTag" class="badge bg-warning text-dark fw-bold position-absolute top-0 start-0 m-3 px-3 py-2 shadow"></span>
                </div>
                <div class="col-md-7 d-flex flex-column justify-content-between p-4" style="background: #FFFDF9;">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <span id="detailDishCat" class="badge bg-secondary-subtle text-dark"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <h3 id="detailDishTitleVi" class="font-serif-bamboo fw-bold mb-0 text-dark"></h3>
                        <div id="detailDishTitleEn" class="text-muted fst-italic small mb-2"></div>

                        <div id="detailDishPrice" class="fs-4 fw-bold text-danger mb-3"></div>

                        <!-- Quick Metadata Pills -->
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="ingredient-chip">
                                <i class="fa-regular fa-clock text-success"></i>
                                <span data-en="Prep time:" data-i18n="modal_prep_lbl" data-vi="Chế biến:">Prep time:</span>
                                <strong id="detailDishPrep">15 mins</strong>
                            </span>
                            <span class="ingredient-chip">
                                <i class="fa-solid fa-utensils text-success"></i>
                                <span data-en="Serving:" data-i18n="modal_serving_lbl" data-vi="Khẩu phần:">Serving:</span>
                                <strong id="detailDishServing"></strong>
                            </span>
                        </div>

                        <div class="mb-3">
                            <div class="fw-bold small text-uppercase text-muted mb-1">
                                <i class="fa-solid fa-book-open text-warning me-1"></i>
                                <span data-en="Flavor & Preparation" data-i18n="modal_desc_lbl" data-vi="Hương vị & Cách chế biến">Flavor & Preparation</span>
                            </div>
                            <p id="detailDishDesc" class="small text-dark mb-0" style="line-height: 1.55;"></p>
                        </div>

                        <div class="mb-3 p-3 rounded-3" style="background: #EBF6EE; border: 1px solid rgba(45, 106, 62, 0.35);">
                            <div class="fw-bold small text-uppercase text-dark mb-1">
                                <i class="fa-solid fa-leaf text-success me-1"></i>
                                <span data-en="Key Ingredients" data-i18n="modal_ing_lbl" data-vi="Thành phần & Nguyên liệu chính">Key Ingredients</span>
                            </div>
                            <div id="detailDishIngredients" class="small text-dark"></div>
                        </div>

                        <!-- FOOD & DRINK PAIRING / UPSELL SUGGESTIONS IN DISH DETAIL MODAL -->
                        <div id="detailDishAiPairingBox" class="mb-3 p-3 rounded-3 d-none" style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border: 1.5px solid #F59E0B;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="fw-bold small text-dark">
                                    <i class="fa-solid fa-wand-magic-sparkles text-warning me-1"></i>
                                    <span id="detailAiPairingTitle" data-en="Chef's Pairing — Best Enjoyed With:" data-vi="Có thể bạn quan tâm:">Có thể bạn quan tâm:</span>
                                </div>
                                <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">GỢI Ý</span>
                            </div>
                            <div id="detailAiPairingList" class="d-flex flex-column gap-2"></div>
                        </div>
                    </div>

                    <div class="pt-3 border-top mt-2">
                        @if($isQrMode)
                            <div class="d-flex align-items-center gap-2">
                                <div class="input-group" style="width: 120px;">
                                    <button type="button" class="btn btn-outline-secondary" onclick="adjustDetailQty(-1)">-</button>
                                    <input type="text" id="detailDishQty" class="form-control text-center fw-bold" value="1" readonly>
                                    <button type="button" class="btn btn-outline-secondary" onclick="adjustDetailQty(1)">+</button>
                                </div>
                                <button type="button" id="btnDetailAddToCart" class="btn btn-success fw-bold flex-grow-1 py-2" style="background: var(--bamboo-green);">
                                    <i class="fa-solid fa-cart-plus me-1"></i>
                                    <span data-en="Add to Order ({{ $activeTable->name }})" data-vi="Thêm vào đơn {{ $activeTable->name }}">Add to Order ({{ $activeTable->name }})</span>
                                </button>
                            </div>
                        @else
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <small class="text-muted">
                                    <i class="fa-solid fa-qrcode text-success me-1"></i>
                                    <span data-en="Order directly by scanning the QR code at your table" data-vi="Gọi món trực tiếp khi quét QR tại bàn nhà hàng">Order directly by scanning the QR code at your table</span>
                                </small>
                                <a href="#bamboo-reservation-section" onclick="bootstrap.Modal.getInstance(document.getElementById('dishDetailModal'))?.hide();" class="btn btn-warning fw-bold text-dark btn-sm px-3 py-2">
                                    <i class="fa-solid fa-calendar-check me-1"></i>
                                    <span data-en="Book a Table to Enjoy" data-i18n="modal_btn_book_enjoy" data-vi="Đặt Bàn Trước Để Thưởng Thức">Book a Table to Enjoy</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($isQrMode)
<!-- FLOATING CART & ORDER DRAWER (ONLY RENDERED FOR VERIFIED QR TABLE MODE) -->
<div class="floating-cart-bar d-none" id="floatingCartBar" data-bs-toggle="offcanvas" data-bs-target="#bambooCartDrawer">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-warning text-dark fw-bold d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" id="floatingCartCount">0</div>
            <div>
                <div class="fw-bold" id="floatingCartTotal">0 ₫</div>
                <small class="text-warning">
                    <span data-en="Order for {{ $activeTable->name }} ({{ $activeTable->zone_name }})" data-vi="Gửi gọi món cho {{ $activeTable->name }} ({{ $activeTable->zone_name }})">Order for {{ $activeTable->name }} ({{ $activeTable->zone_name }})</span>
                </small>
            </div>
        </div>
        <button type="button" class="btn btn-warning text-dark fw-bold px-3" style="border-radius: 12px;">
            <span data-en="Review & Send Order" data-vi="Xem & Gửi Món">Review & Send Order</span> <i class="fa-solid fa-arrow-right ms-1"></i>
        </button>
    </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="bambooCartDrawer" style="width: 430px; max-width: 100vw;">
    <div class="offcanvas-header text-white" style="background: #10281A; border-bottom: 2px solid var(--bamboo-gold);">
        <div>
            <h5 class="offcanvas-title font-serif-bamboo text-warning mb-0">
                <i class="fa-solid fa-utensils me-2"></i><span data-en="Your Table Order" data-i18n="qr_drawer_title" data-vi="Đơn Gọi Món Tại Bàn">Your Table Order</span>
            </h5>
            <small class="text-white-50">
                📍 {{ $activeTable->name }} — {{ $activeTable->zone_name }}
            </small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <div class="p-2 rounded-3 mb-2 d-flex justify-content-between align-items-center" style="background: #EBF6EE; border: 1px solid var(--bamboo-green);">
            <div>
                <div class="small text-muted" data-en="Active Table:" data-i18n="qr_table_lbl" data-vi="Vị trí bàn đang phục vụ:">Active Table:</div>
                <div class="fw-bold text-dark">{{ $activeTable->name }} ({{ $activeTable->zone_name }})</div>
            </div>
            <span class="badge bg-success"><i class="fa-solid fa-lock me-1"></i>QR Verified</span>
        </div>

        <!-- Cart Items List -->
        <div class="flex-grow-1 overflow-auto border-top border-bottom py-2 my-1" id="bambooCartItemsList">
            <div class="text-center text-muted py-5">Your order cart is empty</div>
        </div>

        <!-- PHƯƠNG ÁN 3: AI SMART UPSELLING & DRINK PAIRING BAR INSIDE QR CART DRAWER -->
        <div id="bambooCartAiUpsellBox" class="p-2 rounded-3 my-1 d-none" style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border: 1.5px dashed #D97706;">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <div class="fw-bold small text-dark" style="font-size: 0.78rem;">
                    <i class="fa-solid fa-wand-magic-sparkles text-warning me-1"></i>
                    <span id="cartAiUpsellTitle">Có thể bạn quan tâm:</span>
                </div>
                <span class="badge bg-warning text-dark" style="font-size: 0.62rem;">GỢI Ý</span>
            </div>
            <div id="bambooCartAiUpsellList" class="d-flex gap-2 overflow-x-auto pb-1" style="scrollbar-width: thin;"></div>
        </div>

        <!-- General Order Note -->
        <div class="mt-2">
            <input type="text" id="bambooOrderNote" class="form-control form-control-sm" placeholder="Note for Kitchen/Bar (e.g. less spicy, no MSG, bring beer first...)">
        </div>

        <!-- Summary & Submit -->
        <div class="mt-3 pt-2 border-top">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-semibold text-muted" data-en="Round Total:" data-i18n="qr_round_total" data-vi="Tổng cộng lượt gọi này:">Round Total:</span>
                <span class="fs-4 fw-bold text-success" id="drawerCartTotal">0 ₫</span>
            </div>
            <button type="button" class="btn btn-lg w-100 fw-bold text-white" style="background: var(--bamboo-green);" id="btnSubmitBambooOrder" onclick="submitBambooOrder()">
                <i class="fa-solid fa-paper-plane me-2"></i><span data-en="SEND ORDER FOR {{ strtoupper($activeTable->name) }}" data-vi="GỬI GỌI MÓN CHO {{ strtoupper($activeTable->name) }}">SEND ORDER FOR {{ strtoupper($activeTable->name) }}</span>
            </button>
        </div>
    </div>
</div>

<!-- Active Table Order History Modal -->
@if(!empty($activeSession))
<div class="modal fade" id="tableHistoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header text-white" style="background: #10281A;">
                <h5 class="modal-title text-warning">
                    🧾 Ordered Items — {{ $activeTable->name }} ({{ $activeTable->zone_name }})
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between small text-muted mb-2">
                    <span>Session: <strong>{{ $activeSession->session_code }}</strong></span>
                    <span>Rounds: <strong>{{ $activeSession->total_rounds }}</strong></span>
                </div>
                @foreach($sessionOrders as $ord)
                    <div class="border rounded p-2 mb-2 bg-light">
                        <div class="fw-bold small text-success mb-1">Round #{{ $ord->round_number }} ({{ $ord->order_time }})</div>
                        @foreach($ord->items as $it)
                            <div class="d-flex justify-content-between small">
                                <span>{{ $it->quantity }}x {{ $it->name }}</span>
                                <span class="fw-semibold">{{ number_format((float)$it->subtotal, 0, ',', '.') }} ₫</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                    <span class="fw-bold">Table Subtotal:</span>
                    <span class="fs-5 fw-bold text-success">{{ number_format((float)$activeSession->total_amount, 0, ',', '.') }} ₫</span>
                </div>

                <!-- Google Maps & TripAdvisor Review Booster (Without Cocktail/Dessert Bribe) -->
                <div class="card border-0 rounded-3 p-3 mt-3 text-center" style="background: #F0FDF4; border: 1px dashed #22C55E !important;">
                    <div class="fw-bold text-dark small mb-1">⭐ Quý khách hài lòng với bữa ăn hôm nay?</div>
                    <div class="text-muted" style="font-size: 11px; margin-bottom: 8px;">Kính mời Quý khách dành 1 phút chia sẻ đánh giá 5 sao trên Google Maps & TripAdvisor để tiếp thêm động lực cho đội ngũ nhà hàng!</div>
                    <div class="d-flex gap-2 justify-content-center">
                        <a href="https://maps.app.goo.gl/RZxp8UF62TWE6ovq9" target="_blank" rel="noopener" class="btn btn-sm btn-primary fw-bold px-3 py-1 rounded-pill" style="font-size: 11.5px;">
                            <i class="fa-brands fa-google me-1"></i> Google Maps
                        </a>
                        <a href="https://www.tripadvisor.com/Search?q=Bamboo+Restaurant+Phu+Quoc" target="_blank" rel="noopener" class="btn btn-sm btn-success fw-bold px-3 py-1 rounded-pill" style="font-size: 11.5px;">
                            <i class="fa-solid fa-feather me-1"></i> TripAdvisor
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endif

<!-- Toast Notification -->
<div class="position-fixed top-0 end-0 p-3" style="z-index: 1090;">
    <div id="bambooToast" class="toast align-items-center text-bg-dark border-warning border-2" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="bambooToastMsg">Notification</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script>
    const BAMBOO_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const IS_QR_MODE = {{ $isQrMode ? 'true' : 'false' }};
    const ACTIVE_TABLE_ID = {{ $isQrMode ? (int)$activeTable->id : 'null' }};
    let bambooCart = JSON.parse(localStorage.getItem('bamboo_cart_v1') || '[]');
    // Default language is English ('en'), with Vietnamese ('vi') and tourist languages ('ru', 'ko', 'zh', 'fr') as secondary
    let currentLang = localStorage.getItem('bamboo_lang_v2') || 'en';
    let currentDetailDish = null;

    const BAMBOO_I18N = {"ru":{"lang_name":"Русский","lang_flag":"🇷🇺","lang_code":"RU","nav_menu":"Меню","nav_gallery":"Фото ресторана","nav_spaces":"Зоны отдыха","nav_book":"Бронь стола","nav_map":"Карта и маршрут","nav_directions":"Маршрут Google Maps","btn_book_nav":"Забронировать","lbl_seated_at":"Вы за столом:","hero_badge":"ДИНЬ БА, ПЛЯЖ ОНГ ЛАНГ • ОСТРОВ ФУКУОК","hero_title":"Морепродукты на углях Фукуока и уютная атмосфера под мягким светом фонариков","hero_subtitle":"Насладитесь свежими морепродуктами на гриле, традиционными вьетнамскими блюдами и тропическими напитками в бамбуковом зале или на пляжном песке.","hero_btn_book":"Забронировать стол (Бесплатно)","hero_btn_menu":"Смотреть меню","hero_btn_photos":"Реальные фото","hero_card_official":"ОФИЦИАЛЬНЫЙ BAMBOO ОНГ ЛАНГ","hero_story_content":"Расположенный прямо у дороги к живописному пляжу Онг Ланг, Bamboo Restaurant предлагает теплую и аутентичную атмосферу острова с традиционной бамбуковой архитектурой, мягким светом фонариков и свежайшими морепродуктами дневного улова Фукуока.","lbl_open_hours":"Часы работы:","lbl_open_hours_val":"10:00 - 23:00 (Ежедневно)","lbl_30_tables":"30 столов: 10 в уютном бамбуковом зале и 20 на песчаном пляже на закате","btn_reserve_now":"Забронировать сейчас","cat_all":"Все блюда","menu_search_ph":"Поиск блюд или ингредиентов (напр. рыба, креветки, кальмары...)","menu_tip_title":"Совет по меню:","menu_tip_desc":"Нажмите на карточку любого блюда, чтобы посмотреть большое фото, ингредиенты, размер порции и время приготовления.","menu_tip_cta":"Хотите забронировать стол? Нажмите здесь","btn_details":"Подробнее","btn_add":"В заказ","lbl_market_price":"По сезону","station_kitchen":"Горячая кухня на углях","station_bar":"Бар и напитки","gal_badge":"РЕАЛЬНЫЕ ФОТО РЕСТОРАНА • ОФИЦИАЛЬНЫЕ","gal_title":"Реальная атмосфера Bamboo Restaurant (Онг Ланг)","gal_subtitle":"Посмотрите на наш фасад из натурального бамбука, уютный зал с фонариками и пляжную зону в Динь Ба (Онг Ланг), чтобы легко найти именно Bamboo Restaurant.","gal_map_btn":"Точная точка на Google Maps","lbl_zoom":"Увеличить","spaces_badge":"🎋 ПЛЯЖ ОНГ ЛАНГ • ОСТРОВ ФУКУОК","spaces_title":"Две фирменные зоны в Bamboo Phu Quoc (30 столов)","indoor_pill":"🏠 БАМБУКОВЫЙ ЗАЛ (СТОЛЫ 01 – 10)","indoor_sub":"10 столов • Бамбуковые фонари","indoor_title":"Уютный крытый зал из бамбука с фонарями","indoor_desc":"Просторный зал под бамбуковой крышей, теплое освещение фонарей и свежий морской воздух. Идеально для семейных обедов и комфортного отдыха в любую погоду.","btn_book_indoor":"Забронировать столик в зале","beach_pill":"🏖️ ПЕСЧАНЫЙ ПЛЯЖ (СТОЛЫ 11 – 30)","beach_sub":"20 столов • Морской бриз","beach_title":"Столики на песчаном берегу с видом на закат","beach_desc":"Столы прямо на мягком песке под гирляндами огней под шум прибоя. Лучшее место на острове для коктейлей на закате и морепродуктов на дровах.","btn_book_beach":"Забронировать столик на песке","res_badge":"БРОНИРОВАНИЕ СТОЛА","res_heading":"Забронируйте столик заранее","res_sub":"Бронирование стола на 100% бесплатно (без предоплаты и депозита). Мы держим стол до 30 минут от выбранного времени.","res_benefits_title":"Преимущества раннего бронирования:","res_benefit_1":"Приоритет выбора лучших мест: на пляже на закате или в уютном бамбуковом зале.","res_benefit_2":"Без депозитов и онлайн-оплат — достаточно указать имя и телефон.","res_benefit_3":"За столом просто отсканируйте QR-код для мгновенного заказа блюд на кухню.","res_large_group":"Большая группа или праздник? Звоните/WhatsApp:","res_form_title":"Форма бронирования стола","lbl_full_name":"Ваше имя *","lbl_phone":"Телефон / WhatsApp / Zalo *","lbl_date":"Дата *","lbl_time":"Время прибытия *","lbl_guests":"Количество гостей *","lbl_zone":"Желаемая зона","opt_beach":"🏖️ Песчаный пляж (Столы 11 – 30)","opt_indoor":"🏠 Бамбуковый зал (Столы 01 – 10)","opt_any":"✨ Любая зона (Лучший свободный стол)","lbl_email":"Эл. почта (Необязательно для подтверждения)","lbl_special_requests":"Особые пожелания (детский стульчик, стол ближе к морю...)","btn_confirm_res":"Подтвердить бронирование","res_ph_name":"Например: Иван Смирнов","res_ph_phone":"Например: +7 999 123 45 67","res_ph_requests":"Например: детский стульчик, стол у самой воды, день рождения...","modal_success_title":"Бронирование стола подтверждено!","modal_success_sub":"Морепродукты на углях и ужин на закате на пляже Онг Ланг","modal_code_label":"Код бронирования","modal_status_badge":"ПОДТВЕРЖДЕНО И ЗАБРОНИРОВАНО","modal_lbl_guest":"👤 Имя гостя:","modal_lbl_phone":"📞 Телефон:","modal_lbl_date":"📅 Дата визита:","modal_lbl_time":"⏰ Время прибытия:","modal_lbl_party":"👥 Количество гостей:","modal_lbl_zone":"🌴 Зона стола:","modal_lbl_notes":"📝 Пожелания:","modal_notes_none":"Нет особых пожеланий","modal_notice_title":"Важная информация для визита:","modal_notice_text":"Ваш забронированный стол удерживается в приоритете в течение <strong>15–20 минут</strong> от времени брони. Закат на пляже Онг Ланг особенно красив с <strong>17:15 до 18:30</strong>.","modal_email_sent":"Подробное подтверждение бронирования отправлено на почту: ","modal_btn_done":"Готово","modal_footer_text":"Bamboo Restaurant • Пляж Онг Ланг, Остров Фукуок","map_badge":"ОФИЦИАЛЬНАЯ ТОЧКА НА GOOGLE MAPS","map_title":"Карта и маршрут проезда","map_landmark":"Расположен на дороге Динь Ба, пляж Онг Ланг, Куазыонг, Фукуок. Удобный подъезд на такси, авто и скутере, просторная парковка.","lbl_address_title":"Адрес","lbl_hotline_title":"Горячая линия / WhatsApp / Zalo","lbl_hours_title":"Часы работы","btn_open_gmaps":"Открыть маршрут в Google Maps","footer_tagline":"Морепродукты на углях и ужин под фонариками на пляже Онг Ланг","lbl_prep_time":"Время:","lbl_serving":"Порция:","lbl_flavor_prep":"Вкус и приготовление","lbl_key_ingredients":"Основные ингредиенты","lbl_mins":"мин.","btn_book_to_enjoy":"Забронировать стол, чтобы попробовать","lbl_order_by_qr":"Заказывайте прямо за столом по QR-коду","qr_btn_waiter":"Позвать официанта","qr_btn_ice":"Лёд / Приборы","qr_btn_bill":"Счёт, пожалуйста","qr_drawer_title":"Ваш заказ за столом","qr_round_total":"Итого за раунд:","qr_send_order":"ОТПРАВИТЬ ЗАКАЗ","qr_empty_cart":"Корзина пуста","qr_item_note_ph":"Пожелание (менее остро, лед отдельно...)","qr_kitchen_note_ph":"Заметка для кухни/бара (напр. менее остро, пиво сразу...)","msg_processing":"Обработка...","msg_fill_required":"Пожалуйста, укажите ваше имя, номер телефона и дату бронирования!","market_price":"По сезонной цене","zones_badge":"ЗОНЫ ОТДЫХА И ВМЕСТИМОСТЬ","zones_title":"Две фирменные зоны в Bamboo Phu Quoc (30 столов)","indoor_badge":"🏠 КРЫТЫЙ БАМБУКОВЫЙ ЗАЛ (СТОЛЫ 01 – 10)","beach_badge":"🏖️ ЗОНА НА ПЛЯЖНОМ ПЕСКЕ (СТОЛЫ 11 – 30)","res_subtitle":"Бесплатная бронь без предоплаты — приходите без ожидания","res_free_badge":"БЕСПЛАТНАЯ БРОНЬ — БЕЗ ПРЕДОПЛАТЫ","res_group_call":"Для больших групп и мероприятий звоните / WhatsApp:","res_lbl_name":"ФИО гостя *","res_lbl_phone":"Телефон / WhatsApp / Telegram *","res_lbl_date":"Дата визита *","res_lbl_time":"Время прибытия *","res_lbl_guests":"Количество гостей *","res_lbl_zone":"Желаемая зона размещения","res_zone_beach":"🏖️ Зона на песке (20 столов — идеальный закат)","res_zone_indoor":"🏠 Бамбуковый зал (10 столов — уют и комфорт)","res_table_capacity_hint":"Всего 30 столов: 10 в бамбуковом зале, 20 на песчаном пляже","res_lbl_email":"Электронная почта (по желанию)","res_ph_email":"Укажите e-mail для получения подтверждения брони","res_lbl_requests":"Особые пожелания (по желанию)","res_modal_title":"Бронирование успешно оформлено!","res_modal_subtitle":"Морепродукты на дровах и закат на пляже Онг Ланг","res_modal_code_lbl":"Номер бронирования","res_modal_status":"ПОДТВЕРЖДЕНО И ЗАБРОНИРОВАНО","res_modal_guest":"Гость:","res_modal_phone":"Телефон:","res_modal_date":"Дата:","res_modal_time":"Время:","res_modal_party":"Гостей:","res_modal_party_unit":"чел.","res_modal_zone":"Зона:","res_modal_notes":"Пожелания:","res_modal_notes_none":"Нет","res_modal_notice_title":"Важная информация для гостей:","res_modal_notice_text":"Ресторан держит приоритетную бронь стола в течение <strong>15 – 20 минут</strong> от указанного времени. Самый красивый закат на пляже Онг Ланг с <strong>17:15 до 18:30</strong>.","res_modal_email_sent":"Подробное подтверждение отправлено на e-mail: ","res_modal_btn_zalo":"Чат Zalo","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"Google Карты","res_modal_btn_done":"Готово","map_addr_title":"Адрес","map_phone_title":"Горячая линия / WhatsApp / Zalo","map_hours_title":"Часы работы","footer_brand_sub":"Морепродукты на дровах и вечерние фонари на пляже Онг Ланг","footer_rights":"Все права защищены.","modal_prep_lbl":"Приготовление:","modal_prep_unit":"мин","modal_serving_lbl":"Порция:","modal_desc_lbl":"Вкус и способ приготовления","modal_ing_lbl":"Основные ингредиенты","modal_btn_book_enjoy":"Забронировать стол, чтобы попробовать","modal_btn_add_table":"Добавить к заказу","modal_btn_close":"Закрыть","qr_ordering_title":"ЗАКАЗ ЧЕРЕЗ QR-КОД ЗА СТОЛОМ","qr_ordering_desc":"Нажмите на блюдо для подробностей или «+ Добавить», чтобы отправить заказ на кухню и в бар.","qr_table_lbl":"Текущий стол:","res_zone_any":"✨ Любая зона (лучший свободный стол)","address_val":"Динь Ба, пляж Онг Ланг, остров Фукуок, Кьензянг, Вьетнам","open_daily_hours":"10:00 – 23:00 (Ежедневно)","hero_official_badge":"ОФИЦИАЛЬНЫЙ РЕСТОРАН BAMBOO","res_notice_free":"Бронирование стола на 100% бесплатно (без предоплаты и депозита). Мы держим бронь до 20 минут от выбранного времени.","lbl_hotline":"Горячая линия"},"de":{"lang_name":"Deutsch","lang_flag":"🇩🇪","lang_code":"DE","nav_menu":"Speisekarte","nav_gallery":"Restaurant-Fotos","nav_spaces":"Bereiche","nav_book":"Tisch reservieren","nav_map":"Standort & Anfahrt","nav_directions":"Wegbeschreibung Google Maps","btn_book_nav":"Reservieren","lbl_seated_at":"Platz genommen an:","hero_badge":"DINH BA, ONG LANG STRAND • INSEL PHU QUOC","hero_title":"Authentische Meeresfrüchte vom Holzfeuer & Gemütliches Speisen unter Lampions","hero_subtitle":"Genießen Sie frische Meeresfrüchte vom Holzfeuergrill, traditionelle vietnamesische Spezialitäten und tropische Getränke in unserem Bambussaal oder direkt am Sandstrand.","hero_btn_book":"Tisch im Voraus reservieren (Kostenlos)","hero_btn_menu":"Speisekarte ansehen","hero_btn_photos":"Echte Fotos","hero_card_official":"OFFIZIELLES BAMBOO ONG LANG","hero_story_content":"Direkt am malerischen Weg zum Strand von Ong Lang gelegen, bietet das Bamboo Restaurant ein herzliches, authentisches Inselerlebnis mit traditioneller Bambusarchitektur, stimmungsvollem Laternenlicht und tagesfrischen Meeresfrüchten aus Phu Quoc.","lbl_open_hours":"Öffnungszeiten:","lbl_open_hours_val":"10:00 - 23:00 (Täglich)","lbl_30_tables":"30 Tische: 10 im Bambussaal & 20 am Sandstrand mit Sonnenuntergangsblick","btn_reserve_now":"Jetzt Tisch reservieren","cat_all":"Alle Gerichte","menu_search_ph":"Gerichte oder Zutaten suchen (z.B. Schnapper, Garnelen, Tintenfisch...)","menu_tip_title":"Menü-Tipp:","menu_tip_desc":"Tippen Sie auf ein Gericht für großes Foto, Zutaten, Portionsgröße und Zubereitungszeit.","menu_tip_cta":"Tisch reservieren? Hier klicken","btn_details":"Details","btn_add":"Auswählen","lbl_market_price":"Tagespreis","station_kitchen":"Holzfeuer-Küche","station_bar":"Bar & Getränke","gal_badge":"OFFIZIELLE RESTAURANT-FOTOS • ZUR ORIENTIERUNG","gal_title":"Echte Eindrücke & Atmosphäre im Bamboo Restaurant (Ong Lang)","gal_subtitle":"Sehen Sie sich unsere Bambusfassade, den stimmungsvollen Lampionsaal und den Strandbereich in Dinh Ba, Ong Lang an, um das Bamboo Restaurant direkt zu erkennen.","gal_map_btn":"Genaue Position auf Google Maps","lbl_zoom":"Vergrößern","spaces_badge":"🎋 ONG LANG STRAND • INSEL PHU QUOC","spaces_title":"Zwei charakteristische Bereiche im Bamboo Phu Quoc (30 Tische)","indoor_pill":"🏠 BAMBUSAAL INNEN (TISCHE 01 – 10)","indoor_sub":"10 Tische • Bambus-Laternen","indoor_title":"Gemütlicher Bambussaal mit traditionellen Laternen","indoor_desc":"Geräumiger Speisesaal unter natürlichem Bambusdach mit warmer Laternenbeleuchtung und tropischer Brise. Ideal für Familien und entspannte Abende.","btn_book_indoor":"Tisch im Innenbereich reservieren","beach_pill":"🏖️ STRANDBEREICH IM SAND (TISCHE 11 – 30)","beach_sub":"20 Tische • Meeresbrise","beach_title":"Strandtische im Sand mit Sonnenuntergangsblick","beach_desc":"Tische direkt im weichen Sand unter romantischen Lichterketten und Meeresrauschen. Der perfekte Ort für Sundowner-Cocktails und Meeresfrüchte vom Holzfeuer.","btn_book_beach":"Tisch am Strand reservieren","res_badge":"TISCHRESERVIERUNG","res_heading":"Reservieren Sie Ihren Tisch im Voraus","res_sub":"Die Tischreservierung ist 100% kostenlos (keine Vorauszahlung nötig). Wir halten Ihren Tisch bis zu 30 Minuten ab Reservierungszeit frei.","res_benefits_title":"Ihre Vorteile bei einer Vorab-Reservierung:","res_benefit_1":"Bevorzugte Platzwahl im Strandbereich zum Sonnenuntergang oder im Bambussaal.","res_benefit_2":"Keine Anzahlung nötig — Name und Telefonnummer genügen.","res_benefit_3":"Am Tisch einfach den QR-Code scannen und direkt frisch bestellen.","res_large_group":"Große Gruppe oder Feier? Anruf/WhatsApp:","res_form_title":"Reservierungsformular","lbl_full_name":"Vollständiger Name *","lbl_phone":"Telefon / WhatsApp / Zalo *","lbl_date":"Datum *","lbl_time":"Ankunftszeit *","lbl_guests":"Anzahl der Gäste *","lbl_zone":"Bevorzugter Bereich","opt_beach":"🏖️ Strandbereich im Sand (Tische 11 – 30)","opt_indoor":"🏠 Bambussaal Innen (Tische 01 – 10)","opt_any":"✨ Beliebiger Bereich (Bester freier Tisch)","lbl_email":"E-Mail (Optional für Bestätigung)","lbl_special_requests":"Besondere Wünsche (Kinderstuhl, Tisch am Meer, Allergien...)","btn_confirm_res":"Tischreservierung bestätigen","res_ph_name":"z. B. Michael Müller","res_ph_phone":"z. B. +49 170 1234567","res_ph_requests":"z. B. Kinderstuhl, Tisch direkt am Meer, Geburtstag...","modal_success_title":"Tischreservierung erfolgreich bestätigt!","modal_success_sub":"Meeresfrüchte vom Holzfeuer & Dinner bei Sonnenuntergang am Strand Ong Lang","modal_code_label":"Reservierungscode","modal_status_badge":"BESTÄTIGT & RESERVIERT","modal_lbl_guest":"👤 Gast:","modal_lbl_phone":"📞 Telefon:","modal_lbl_date":"📅 Datum:","modal_lbl_time":"⏰ Ankunftszeit:","modal_lbl_party":"👥 Personenanzahl:","modal_lbl_zone":"🌴 Sitzbereich:","modal_lbl_notes":"📝 Besondere Wünsche:","modal_notes_none":"Keine besonderen Wünsche","modal_notice_title":"Wichtige Hinweise für Ihren Besuch:","modal_notice_text":"Ihr reservierter Tisch wird für <strong>15 – 20 Minuten</strong> nach Reservierungszeit freigehalten. Der schönste Sonnenuntergang am Strand ist zwischen <strong>17:15 und 18:30 Uhr</strong>.","modal_email_sent":"Eine detaillierte Reservierungsbestätigung wurde gesendet an: ","modal_btn_done":"Fertig","modal_footer_text":"Bamboo Restaurant • Strand Ong Lang, Insel Phu Quoc","map_badge":"OFFIZIELLER STANDORT BEI GOOGLE MAPS","map_title":"Standort & Wegbeschreibung","map_landmark":"An der Dinh Ba Straße, Ong Lang Beach, Cua Duong, Phu Quoc. Bequem mit Taxi, Pkw oder Roller erreichbar, mit großem Parkplatz.","lbl_address_title":"Adresse","lbl_hotline_title":"Hotline / WhatsApp / Zalo","lbl_hours_title":"Öffnungszeiten","btn_open_gmaps":"Wegbeschreibung in Google Maps öffnen","footer_tagline":"Holzfeuer-Meeresfrüchte & Lampion-Dining am Strand von Ong Lang","lbl_prep_time":"Zubereitung:","lbl_serving":"Portion:","lbl_flavor_prep":"Geschmack & Zubereitung","lbl_key_ingredients":"Hauptzutaten","lbl_mins":"Min.","btn_book_to_enjoy":"Tisch reservieren & genießen","lbl_order_by_qr":"Direkt am Tisch per QR-Code bestellen","qr_btn_waiter":"Kellner rufen","qr_btn_ice":"Eis / Besteck","qr_btn_bill":"Rechnung bitte","qr_drawer_title":"Ihre Tischbestellung","qr_round_total":"Gesamtbetrag:","qr_send_order":"BESTELLUNG ABSENDEN","qr_empty_cart":"Warenkorb ist leer","qr_item_note_ph":"Hinweis (weniger scharf, Eis extra...)","qr_kitchen_note_ph":"Hinweis für Küche/Bar (z.B. mild, Bier zuerst...)","msg_processing":"Wird verarbeitet...","msg_fill_required":"Bitte geben Sie Ihren vollständigen Namen, Telefonnummer und das Datum an!","market_price":"Tagespreis","zones_badge":"BEREICHE & KAPAZITÄT","zones_title":"Zwei exklusive Bereiche im Bamboo Phu Quoc (30 Tische)","indoor_badge":"🏠 ÜBERDACHTER BAMBUSAAL (TISCHE 01 – 10)","beach_badge":"🏖️ STRAND- & SANDBEREICH (TISCHE 11 – 30)","res_subtitle":"Kostenlose Reservierung ohne Vorauszahlung — stressfrei ankommen","res_free_badge":"KOSTENLOSE RESERVIERUNG — KEINE VORAUSZAHLUNG","res_group_call":"Für größere Gruppen und Events anrufen / WhatsApp:","res_lbl_name":"Vollständiger Name *","res_lbl_phone":"Telefon / WhatsApp *","res_lbl_date":"Datum *","res_lbl_time":"Uhrzeit *","res_lbl_guests":"Personenzahl *","res_lbl_zone":"Bevorzugter Bereich","res_zone_beach":"🏖️ Strandbereich im Sand (20 Tische — bester Sonnenuntergang)","res_zone_indoor":"🏠 Bambussaal (10 Tische — gemütlich & geschützt)","res_table_capacity_hint":"Gesamtkapazität: 30 Tische (10 im Bambussaal, 20 direkt am Strand)","res_lbl_email":"E-Mail (optional)","res_ph_email":"E-Mail eingeben für Reservierungsbestätigung","res_lbl_requests":"Besondere Wünsche (optional)","res_modal_title":"Reservierung erfolgreich bestätigt!","res_modal_subtitle":"Holzfeuer-Meeresfrüchte & Sonnenuntergang am Ong Lang Beach","res_modal_code_lbl":"Buchungscode","res_modal_status":"BESTÄTIGT & RESERVIERT","res_modal_guest":"Gast:","res_modal_phone":"Telefon:","res_modal_date":"Datum:","res_modal_time":"Uhrzeit:","res_modal_party":"Personen:","res_modal_party_unit":"Gäste","res_modal_zone":"Bereich:","res_modal_notes":"Wünsche:","res_modal_notes_none":"Keine","res_modal_notice_title":"Wichtige Hinweise für Ihren Besuch:","res_modal_notice_text":"Ihr Tisch wird <strong>15 – 20 Minuten</strong> ab der vereinbarten Zeit für Sie freigehalten. Der schönste Sonnenuntergang am Ong Lang Beach ist zwischen <strong>17:15 und 18:30 Uhr</strong>.","res_modal_email_sent":"Eine detaillierte Bestätigung wurde gesendet an: ","res_modal_btn_zalo":"Zalo Chat","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"Google Maps","res_modal_btn_done":"Fertig","map_addr_title":"Adresse","map_phone_title":"Hotline / WhatsApp / Zalo","map_hours_title":"Öffnungszeiten","footer_brand_sub":"Holzfeuer-Meeresfrüchte & Laternenzauber am Ong Lang Beach","footer_rights":"Alle Rechte vorbehalten.","modal_prep_lbl":"Zubereitung:","modal_prep_unit":"Min.","modal_serving_lbl":"Portion:","modal_desc_lbl":"Geschmack & Zubereitung","modal_ing_lbl":"Hauptzutaten","modal_btn_book_enjoy":"Tisch reservieren & genießen","modal_btn_add_table":"Zur Bestellung hinzufügen","modal_btn_close":"Schließen","qr_ordering_title":"TISCH-BESTELLUNG PER QR-CODE","qr_ordering_desc":"Tippen Sie auf ein Gericht für Details oder auf „+ Hinzufügen“, um direkt an Küche & Bar zu senden.","qr_table_lbl":"Aktueller Tisch:","res_zone_any":"✨ Beliebiger Bereich (bester verfügbarer Tisch)","address_val":"Dinh Ba, Ong Lang Beach, Insel Phu Quoc, Kien Giang, Vietnam","open_daily_hours":"10:00 – 23:00 Uhr (Täglich geöffnet)","hero_official_badge":"OFFIZIELLES BAMBOO RESTAURANT","res_notice_free":"Tischreservierung ist 100% kostenlos (keine Vorauszahlung oder Kaution erforderlich). Wir halten Ihren Tisch bis zu 20 Minuten ab der gewählten Zeit frei.","lbl_hotline":"Hotline"},"ja":{"lang_name":"日本語","lang_flag":"🇯🇵","lang_code":"JA","nav_menu":"メニュー","nav_gallery":"店内写真","nav_spaces":"お席・エリア","nav_book":"テーブル予約","nav_map":"地図・アクセス","nav_directions":"Googleマップ案内","btn_book_nav":"予約する","lbl_seated_at":"ご着席中のテーブル:","hero_badge":"ディンバ、オンランビーチ • フーコック島","hero_title":"本格フーコック炭火焼き海鮮と温もりあるランタンの空間","hero_subtitle":"新鮮な島獲れ炭火焼き海鮮、伝統的なベトナム料理、トロピカルドリンクを、屋内竹ランタンホールと海辺の砂浜席でお楽しみいただけます。","hero_btn_book":"テーブルを事前予約（無料）","hero_btn_menu":"メニューを見る","hero_btn_photos":"実際の写真","hero_card_official":"公式 BAMBOO オンラン","hero_story_content":"風光明媚なオンランビーチへの小道沿いに佇むバンブーレストランは、伝統的な竹建築と温かなランタンの灯り、そしてフーコック島でその日に獲れた新鮮な海の幸による心温まる本格的な島料理をご提供します。","lbl_open_hours":"営業時間:","lbl_open_hours_val":"10:00 - 23:00（毎日営業）","lbl_30_tables":"全30席：屋内竹ランタン席10卓 ＆ 夕日を望む砂浜ビーチ席20卓","btn_reserve_now":"今すぐテーブル予約","cat_all":"すべての料理","menu_search_ph":"料理や食材を検索（例：フエダイ、エビ、イカ...）","menu_tip_title":"メニューのヒント:","menu_tip_desc":"料理カードをタップすると写真、食材、ポーション、調理時間が確認できます。","menu_tip_cta":"テーブルをご予約ですか？こちらをクリック","btn_details":"詳細","btn_add":"追加","lbl_market_price":"時価","station_kitchen":"炭火・温かいお料理","station_bar":"バー＆ドリンク","gal_badge":"公式レストラン写真 • お店のお間違いにご注意ください","gal_title":"バンブーレストラン（オンラン）の実際の空間と雰囲気","gal_subtitle":"ディンバ・オンランビーチにある竹のファサード、ランタンが灯る屋内ホール、ビーチサイド席の写真をご確認いただき、ご来店時にお間違いのないようお越しください。","gal_map_btn":"Googleマップで正確な位置を見る","lbl_zoom":"拡大表示","spaces_badge":"🎋 オンランビーチ • フーコック島","spaces_title":"バンブー・フーコックの2つの特徴的なエリア（全30席）","indoor_pill":"🏠 屋内竹ランタンホール（テーブル 01 – 10）","indoor_sub":"10テーブル • 提灯の温もり","indoor_title":"竹造り建築と情緒ある提灯の屋内ダイニング","indoor_desc":"伝統的な竹葺き屋根と温かい提灯の灯り、涼やかな海風が通る心地よい空間。ご家族のディナーや雨天時にも安心してお寛ぎいただけます。","btn_book_indoor":"屋内テーブルを予約する","beach_pill":"🏖️ 海辺の砂浜エリア（テーブル 11 – 30）","beach_sub":"20テーブル • 潮風香るテラス","beach_title":"夕日を望むオンランビーチの砂浜ダイニング","beach_desc":"柔らかな砂浜に直接並ぶテーブル席。波の音とライトアップ、美しいサンセットと共に味わうカクテルや炭火焼きシーフードは格別です。","btn_book_beach":"砂浜ビーチ席を予約する","res_badge":"お席のご予約","res_heading":"事前のお席ご予約","res_sub":"テーブル予約は完全無料です（事前決済やデポジットは一切不要）。ご予約時間から最大30分間お席を確保いたします。","res_benefits_title":"事前予約のメリット:","res_benefit_1":"サンセット砂浜席や落ち着いた屋内席など、特等席を優先確保。","res_benefit_2":"事前決済やデポジットは不要 — お名前とお電話番号のみで完了。","res_benefit_3":"着席後はテーブルのQRコードから直接出来立て料理をご注文いただけます。","res_large_group":"団体様・特別なお集まりですか？お電話・WhatsApp：","res_form_title":"お席のご予約フォーム","lbl_full_name":"お名前 *","lbl_phone":"お電話番号 / WhatsApp / Zalo *","lbl_date":"ご来店日 *","lbl_time":"ご来店時間 *","lbl_guests":"ご利用人数 *","lbl_zone":"ご希望のエリア","opt_beach":"🏖️ 海辺の砂浜エリア（テーブル 11 – 30）","opt_indoor":"🏠 屋内竹ランタンホール（テーブル 01 – 10）","opt_any":"✨ おまかせ（空いている最適なお席）","lbl_email":"メールアドレス（予約確認用・任意）","lbl_special_requests":"ご要望（ベビーチェア、海に近い席、アレルギー等）","btn_confirm_res":"ご予約を確定する","res_ph_name":"例: 田中 太郎","res_ph_phone":"例: +81 90 1234 5678","res_ph_requests":"例: ベビーチェア希望、海に近い席、記念日のお祝いなど...","modal_success_title":"テーブルの予約が完了しました！","modal_success_sub":"オンランビーチの炭火焼き海鮮＆サンセットダイニング","modal_code_label":"ご予約番号","modal_status_badge":"予約受付完了・お席確保","modal_lbl_guest":"👤 お客様名:","modal_lbl_phone":"📞 お電話番号:","modal_lbl_date":"📅 ご来店日:","modal_lbl_time":"⏰ ご来店時間:","modal_lbl_party":"👥 ご利用人数:","modal_lbl_zone":"🌴 お席のエリア:","modal_lbl_notes":"📝 ご要望:","modal_notes_none":"特になし","modal_notice_title":"ご来店時のお願い：","modal_notice_text":"ご予約のお席は予定時間から<strong>15〜20分間</strong>優先確保いたします。オンランビーチの美しい夕日は<strong>17:15〜18:30</strong>が見頃です。","modal_email_sent":"ご予約詳細確認メールを送信いたしました: ","modal_btn_done":"完了","modal_footer_text":"Bamboo Restaurant • フーコック島オンランビーチ","map_badge":"GOOGLE MAPS 公式マップ情報","map_title":"地図とアクセス案内","map_landmark":"フーコック島クアドゥオン、オンランビーチ・ディンバ通り沿い。タクシー・車・バイクで直接お越しいただけ、広い駐車場もございます。","lbl_address_title":"住所","lbl_hotline_title":"ホットライン / WhatsApp / Zalo","lbl_hours_title":"営業時間","btn_open_gmaps":"Google マップでルート案内を開く","footer_tagline":"オンランビーチの薪火海鮮＆竹ランタンダイニング","lbl_prep_time":"調理時間:","lbl_serving":"人数目安:","lbl_flavor_prep":"風味・調理法","lbl_key_ingredients":"主な原材料・食材","lbl_mins":"分","btn_book_to_enjoy":"席を予約して味わう","lbl_order_by_qr":"卓上のQRコードをスキャンして直接注文","qr_btn_waiter":"店員を呼ぶ","qr_btn_ice":"氷・取り皿","qr_btn_bill":"お会計","qr_drawer_title":"ご注文内容","qr_round_total":"合計金額:","qr_send_order":"注文を送信","qr_empty_cart":"カートは空です","qr_item_note_ph":"要望（辛さ控えめ、氷別盛りなど...）","qr_kitchen_note_ph":"厨房・バーへの連絡（例：辛さ控えめ、ビールを先に...）","msg_processing":"処理中...","msg_fill_required":"お名前、お電話番号、ご来店日をすべて入力してください。","market_price":"時価","zones_badge":"客席エリア＆収容人数","zones_title":"Bambooフーコックの2大ダイニングエリア（全30席）","indoor_badge":"🏠 屋内バンブーホール（テーブル01～10）","beach_badge":"🏖️ ビーチサイド砂浜エリア（テーブル11～30）","res_subtitle":"事前予約は完全無料 — 待たずにスムーズにご案内いたします","res_free_badge":"無料席キープ — 前払い・デポジット不要","res_group_call":"団体様・貸切等のご相談はお電話 / WhatsAppへ:","res_lbl_name":"お名前 *","res_lbl_phone":"電話番号 / WhatsApp *","res_lbl_date":"ご来店日 *","res_lbl_time":"ご来店時間 *","res_lbl_guests":"ご利用人数 *","res_lbl_zone":"ご希望のエリア","res_zone_beach":"🏖️ ビーチ砂浜席（20席 — サンセット観賞に最適）","res_zone_indoor":"🏠 屋内バンブー席（10席 — 落ち着いた竹の空間）","res_table_capacity_hint":"全30テーブル完備（屋内10席・海辺砂浜20席）","res_lbl_email":"メールアドレス（任意）","res_ph_email":"予約確認票を受信する場合はご入力ください","res_lbl_requests":"特別なご要望（任意）","res_modal_title":"お席のご予約が完了しました！","res_modal_subtitle":"オンランビーチの薪火シーフード＆サンセットダイニング","res_modal_code_lbl":"予約受付コード","res_modal_status":"受付完了・お席確保済み","res_modal_guest":"お客様名:","res_modal_phone":"電話番号:","res_modal_date":"ご来店日:","res_modal_time":"ご来店時間:","res_modal_party":"ご利用人数:","res_modal_party_unit":"名様","res_modal_zone":"客席エリア:","res_modal_notes":"特別なご要望:","res_modal_notes_none":"なし","res_modal_notice_title":"ご来店に関する大切なご案内:","res_modal_notice_text":"ご予約時間より<strong>15～20分間</strong>優先的にお席を確保いたします。オンランビーチの最も美しい日没時間は<strong>17:15～18:30</strong>です。","res_modal_email_sent":"詳細な予約確認メールを送信いたしました: ","res_modal_btn_zalo":"Zaloチャット","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"Google マップ","res_modal_btn_done":"完了","map_addr_title":"住所","map_phone_title":"お問い合わせ / WhatsApp / Zalo","map_hours_title":"営業時間","footer_brand_sub":"オンランビーチの薪火シーフード＆提灯ダイニング","footer_rights":"無断転載を禁じます。","modal_prep_lbl":"調理時間:","modal_prep_unit":"分","modal_serving_lbl":"目安量:","modal_desc_lbl":"風味と調理法","modal_ing_lbl":"主な原材料","modal_btn_book_enjoy":"席を予約して味わう","modal_btn_add_table":"注文に追加する","modal_btn_close":"閉じる","qr_ordering_title":"テーブルQRモバイルオーダー","qr_ordering_desc":"料理をタップして詳細を確認、または「+ 追加」を押してキッチン＆バーへ注文を送信できます。","qr_table_lbl":"ご利用テーブル:","res_zone_any":"✨ エリア指定なし（最も良いお席をご用意）","address_val":"ベトナム・キエンザン省フーコック島オンランビーチ・ディンバ通り","open_daily_hours":"10:00 – 23:00（毎日営業）","hero_official_badge":"公式 BAMBOO レストラン","res_notice_free":"お席の予約は完全無料です（前払い・デポジット不要）。ご予約時間から20分間優先的にお席を確保いたします。","lbl_hotline":"ホットライン"},"ko":{"lang_name":"한국어","lang_flag":"🇰🇷","lang_code":"KO","nav_menu":"메뉴","nav_gallery":"실제 매장 사진","nav_spaces":"다이닝 공간","nav_book":"테이블 예약","nav_map":"오시는 길 (지도)","nav_directions":"구글 맵 길찾기","btn_book_nav":"무료 예약","lbl_seated_at":"현재 착석 테이블:","hero_badge":"딘바, 옹랑 해변 • 푸꾸옥 섬","hero_title":"푸꾸옥 정통 장작구이 해산물 & 따뜻한 대나무 갓등 다이닝","hero_subtitle":"실내 대나무 갓등 홀과 옹랑 해변 모래사장에서 당일 직송 장작구이 해산물, 정통 베트남 요리, 시원한 음료를 즐겨보세요.","hero_btn_book":"사전 테이블 무료 예약","hero_btn_menu":"전체 메뉴 보기","hero_btn_photos":"매장 실제 사진","hero_card_official":"공식 밤부 옹랑 레스토랑","hero_story_content":"아름다운 옹랑 해변 길목에 위치한 밤부 레스토랑은 전통 대나무 건축, 따뜻한 갓등 불빛, 그리고 푸꾸옥 당일 어획 신선한 해산물로 정통 섬 다이닝을 선사합니다.","lbl_open_hours":"영업 시간:","lbl_open_hours_val":"10:00 - 23:00 (연중무휴)","lbl_30_tables":"30개 테이블: 실내 대나무 갓등 홀 10석 & 석양 비치 모래사장 20석","btn_reserve_now":"지금 예약하기","cat_all":"전체 요리","menu_search_ph":"요리 또는 재료 검색 (예: 도미, 새우, 오징어...)","menu_tip_title":"메뉴 안내:","menu_tip_desc":"요리 카드를 터치하면 사진, 상세 재료, 인분 및 조리 시간을 확인할 수 있습니다.","menu_tip_cta":"테이블 예약을 원하시나요? 여기를 누르세요","btn_details":"상세보기","btn_add":"담기","lbl_market_price":"시가","station_kitchen":"주방 & 장작구이","station_bar":"바 & 음료","gal_badge":"밤부 레스토랑 공식 실제 사진 • 혼동 방지","gal_title":"밤부 레스토랑 옹랑 실제 매장 전경 및 분위기","gal_subtitle":"딘바 옹랑 해변의 대나무 외관, 갓등 실내 홀, 모래사장 비치 다이닝 공간 사진을 확인하시고 방문 시 매장을 찾아오세요.","gal_map_btn":"구글 맵에서 정확한 위치 보기","lbl_zoom":"사진 확대","spaces_badge":"🎋 옹랑 비치 • 푸꾸옥 섬","spaces_title":"밤부 푸꾸옥의 두 가지 시그니처 다이닝 존 (30개 테이블)","indoor_pill":"🏠 실내 대나무 갓등 홀 (테이블 01 – 10)","indoor_sub":"10개 테이블 • 대나무 랜턴","indoor_title":"아늑한 대나무 건축 & 랜턴 실내 다이닝 홀","indoor_desc":"전통 대나무 지붕과 은은한 랜턴 조명, 시원한 바닷바람이 통하는 쾌적한 실내 홀입니다. 가족 모임이나 날씨에 구애받지 않는 편안한 식사에 제격입니다.","btn_book_indoor":"실내 테이블 예약하기","beach_pill":"🏖️ 비치 모래사장 공간 (테이블 11 – 30)","beach_sub":"20개 테이블 • 오션 브리즈","beach_title":"옹랑 비치 노을을 감상하는 해변 모래사장 야외석","beach_desc":"고운 모래사장 위 로맨틱한 조명과 파도 소리를 즐길 수 있는 야외 테이블. 푸꾸옥 환상적인 선셋과 함께 즐기는 칵테일과 참나무 바비큐를 추천합니다.","btn_book_beach":"해변 모래사장석 예약하기","res_badge":"사전 테이블 예약","res_heading":"뱀부 레스토랑 사전 예약","res_sub":"테이블 예약은 100% 무료입니다 (선결제 및 예약금 없음). 예약 시간으로부터 최대 30분간 좌석이 유지됩니다.","res_benefits_title":"사전 예약 시 제공되는 혜택:","res_benefit_1":"노을 감상 명당 해변석 및 아늑한 대나무 실내석 우선 배정.","res_benefit_2":"선결제나 보증금 불필요 — 성함과 연락처만으로 간편 예약.","res_benefit_3":"착석 후 테이블 QR코드를 통해 주방으로 즉시 주문 가능.","res_large_group":"단체 모임이나 특별한 행사이신가요? 전화/WhatsApp:","res_form_title":"테이블 예약 신청서","lbl_full_name":"성함 *","lbl_phone":"연락처 (전화 / WhatsApp / 카톡) *","lbl_date":"방문 날짜 *","lbl_time":"방문 시간 *","lbl_guests":"방문 인원 *","lbl_zone":"희망 좌석 구역","opt_beach":"🏖️ 비치 모래사장 (테이블 11 – 30)","opt_indoor":"🏠 실내 대나무 홀 (테이블 01 – 10)","opt_any":"✨ 상관없음 (가장 좋은 빈 좌석)","lbl_email":"이메일 (확인 메일 수신용, 선택)","lbl_special_requests":"특별 요청 사항 (아기 의자, 바다 가까운 자리, 알레르기 등)","btn_confirm_res":"테이블 예약 확정하기","res_ph_name":"예: 김민수","res_ph_phone":"예: +82 10 1234 5678","res_ph_requests":"예: 아기 의자, 바다와 가장 가까운 테이블, 기념일 축하...","modal_success_title":"테이블 예약이 확정되었습니다!","modal_success_sub":"옹랑 해변 숯불 해산물 & 일몰 다이닝","modal_code_label":"예약 확인 번호","modal_status_badge":"접수 완료 및 좌석 확보","modal_lbl_guest":"👤 고객 성함:","modal_lbl_phone":"📞 연락처:","modal_lbl_date":"📅 방문 날짜:","modal_lbl_time":"⏰ 방문 시간:","modal_lbl_party":"👥 방문 인원:","modal_lbl_zone":"🌴 좌석 구역:","modal_lbl_notes":"📝 요청 사항:","modal_notes_none":"요청 사항 없음","modal_notice_title":"방문 시 유의 사항 안내:","modal_notice_text":"예약하신 좌석은 방문 예정 시간으로부터 <strong>15~20분간</strong> 우선 유지됩니다. 옹랑 해변의 가장 아름다운 석양 시간은 <strong>17:15~18:30</strong>입니다.","modal_email_sent":"예약 확인 이메일이 발송되었습니다: ","modal_btn_done":"확인 완료","modal_footer_text":"밤부 레스토랑 • 푸꾸옥 섬 옹랑 비치","map_badge":"구글 지도 공식 등록 위치","map_title":"위치 안내 및 길찾기","map_landmark":"푸꾸옥 쿠아즈엉, 옹랑 비치 딘바(Dinh Ba) 길목에 위치해 있습니다. 택시, 승용차, 오토바이로 바로 진입 가능하며 전용 주차장이 완비되어 있습니다.","lbl_address_title":"주소","lbl_hotline_title":"고객센터 / WhatsApp / Zalo","lbl_hours_title":"영업 시간","btn_open_gmaps":"구글 지도에서 길찾기 열기","footer_tagline":"옹랑 비치 숯불 해산물 & 대나무 갓등 다이닝","lbl_prep_time":"조리 시간:","lbl_serving":"제공 인분:","lbl_flavor_prep":"맛과 조리 방식","lbl_key_ingredients":"주요 식재료","lbl_mins":"분","btn_book_to_enjoy":"테이블 예약하고 즐기기","lbl_order_by_qr":"테이블의 QR 코드를 스캔하여 바로 주문","qr_btn_waiter":"직원 호출","qr_btn_ice":"얼음 / 식기 추가","qr_btn_bill":"계산 요청","qr_drawer_title":"테이블 주문 내역","qr_round_total":"총 주문 금액:","qr_send_order":"주문 전송하기","qr_empty_cart":"장바구니가 비어 있습니다","qr_item_note_ph":"요청 사항 (덜 맵게, 얼음 따로...)","qr_kitchen_note_ph":"주방/바 요청 사항 (예: 덜 맵게, 조미료 없이, 맥주 먼저...)","msg_processing":"처리 중...","msg_fill_required":"성함, 연락처, 예약 날짜를 모두 입력해 주세요!","market_price":"시가","zones_badge":"좌석 공간 및 수용 인원","zones_title":"뱀부 푸꾸옥 2대 다이닝 존 (총 30석)","indoor_badge":"🏠 실내 대나무 홀 (테이블 01 – 10)","beach_badge":"🏖️ 비치사이드 모래사장 존 (테이블 11 – 30)","res_subtitle":"무료 좌석 확보 — 대기 없이 바로 입장하세요","res_free_badge":"무료 예약 보장 — 사전 결제 및 예약금 없음","res_group_call":"단체 예약 및 행사 문의 전화 / WhatsApp:","res_lbl_name":"고객 성함 *","res_lbl_phone":"연락처 / WhatsApp *","res_lbl_date":"방문 일자 *","res_lbl_time":"도착 예정 시간 *","res_lbl_guests":"방문 인원수 *","res_lbl_zone":"희망 좌석 구역","res_zone_beach":"🏖️ 해변 모래사장 구역 (20테이블 — 환상적인 선셋 뷰)","res_zone_indoor":"🏠 실내 대나무 홀 (10테이블 — 아늑하고 시원한 공간)","res_table_capacity_hint":"총 30개 테이블 완비 (실내 10석, 해변 야외 20석)","res_lbl_email":"이메일 (선택 사항)","res_ph_email":"예약 확인 바우처를 받으실 이메일 주소 입력","res_lbl_requests":"특별 요청 사항 (선택 사항)","res_modal_title":"테이블 예약이 성공적으로 접수되었습니다!","res_modal_subtitle":"옹랑 비치 참나무 장작 해산물 & 선셋 다이닝","res_modal_code_lbl":"예약 접수 코드","res_modal_status":"접수 완료 및 좌석 배정 완료","res_modal_guest":"예약자명:","res_modal_phone":"연락처:","res_modal_date":"방문일:","res_modal_time":"예약시간:","res_modal_party":"인원:","res_modal_party_unit":"명","res_modal_zone":"좌석구역:","res_modal_notes":"요청사항:","res_modal_notes_none":"없음","res_modal_notice_title":"방문 고객을 위한 안내 사항:","res_modal_notice_text":"예약 시간 기준 <strong>15 – 20분</strong> 동안 우선적으로 좌석이 유지됩니다. 옹랑 비치의 가장 아름다운 일몰 시간은 <strong>17:15 – 18:30</strong> 사이입니다.","res_modal_email_sent":"상세 확인 메일이 다음 주소로 발송되었습니다: ","res_modal_btn_zalo":"Zalo 상담","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"구글 지도","res_modal_btn_done":"확인","map_addr_title":"주소","map_phone_title":"예약 및 길안내 문의","map_hours_title":"영업 시간","footer_brand_sub":"옹랑 비치 참나무 해산물 구이 & 감성 랜턴 다이닝","footer_rights":"모든 권리 보유.","modal_prep_lbl":"조리 시간:","modal_prep_unit":"분","modal_serving_lbl":"권장 인원:","modal_desc_lbl":"맛과 조리 특징","modal_ing_lbl":"주요 식재료","modal_btn_book_enjoy":"테이블 예약하고 맛보기","modal_btn_add_table":"주문에 담기","modal_btn_close":"닫기","qr_ordering_title":"테이블 QR 바로 주문","qr_ordering_desc":"메뉴를 터치해 상세 설명을 확인하거나 \"+ 추가\"를 눌러 주방과 바에 즉시 주문하세요.","qr_table_lbl":"현재 테이블:","res_zone_any":"✨ 구역 무관 (가장 좋은 추천 좌석)","address_val":"베트남 끼엔장성 푸꾸옥섬 옹랑 비치 딘바","open_daily_hours":"10:00 – 23:00 (연중무휴 매일 영업)","hero_official_badge":"공식 뱀부 레스토랑","res_notice_free":"테이블 예약은 100% 무료입니다 (사전 결제나 예약금 없음). 예약 시간 기준 최대 20분 동안 우선적으로 좌석이 확보됩니다.","lbl_hotline":"직통 전화"},"fr":{"lang_name":"Français","lang_flag":"🇫🇷","lang_code":"FR","nav_menu":"Menu","nav_gallery":"Photos du restaurant","nav_spaces":"Espaces","nav_book":"Réserver","nav_map":"Carte & Accès","nav_directions":"Itinéraire Google Maps","btn_book_nav":"Réserver","lbl_seated_at":"Installé à la table :","hero_badge":"DINH BA, PLAGE D’ONG LANG • ÎLE DE PHU QUOC","hero_title":"Fruits de Mer au Feu de Bois & Ambiance Chaleureuse aux Lanternes","hero_subtitle":"Savourez des fruits de mer frais grillés au feu de bois, des spécialités vietnamiennes traditionnelles et des boissons tropicales dans notre salle en bambou et sur la plage.","hero_btn_book":"Réserver une table (Gratuit)","hero_btn_menu":"Voir le menu complet","hero_btn_photos":"Photos du lieu","hero_card_official":"OFFICIEL BAMBOO ONG LANG","hero_story_content":"Niché le long du chemin pittoresque menant à la plage d’Ong Lang, Bamboo Restaurant vous propose une expérience culinaire insulaire authentique avec son architecture traditionnelle en bambou, ses lanternes chaleureuses et ses fruits de mer pêchés du jour à Phu Quoc.","lbl_open_hours":"Horaires d’ouverture :","lbl_open_hours_val":"10h00 - 23h00 (Tous les jours)","lbl_30_tables":"30 tables : 10 dans la salle en bambou et 20 sur le sable face au coucher du soleil","btn_reserve_now":"Réserver Maintenant","cat_all":"Tous les plats","menu_search_ph":"Rechercher des plats ou ingrédients (ex. vivaneau, crevettes, calmar...)","menu_tip_title":"Conseil Menu :","menu_tip_desc":"Touchez un plat pour voir la photo, les ingrédients, la portion et le temps de préparation.","menu_tip_cta":"Vous souhaitez réserver une table ? Cliquez ici","btn_details":"Détails","btn_add":"Ajouter","lbl_market_price":"Prix du Marché","station_kitchen":"Cuisine au Feu de Bois","station_bar":"Bar & Boissons","gal_badge":"PHOTOS OFFICIELLES DU RESTAURANT • POUR VOUS REPÉRER","gal_title":"Ambiance et Espaces Réels de Bamboo Restaurant (Ong Lang)","gal_subtitle":"Découvrez notre façade en bambou naturel, notre salle aux lanternes et notre espace plage à Dinh Ba, Ong Lang pour repérer facilement notre restaurant dès votre arrivée.","gal_map_btn":"Voir sur Google Maps","lbl_zoom":"Agrandir","spaces_badge":"🎋 PLAGE D’ONG LANG • ÎLE DE PHU QUOC","spaces_title":"Deux Espaces de Restauration Distincts (30 Tables)","indoor_pill":"🏠 SALLE INTÉRIEURE EN BAMBOU (TABLES 01 – 10)","indoor_sub":"10 Tables • Lanternes en bambou","indoor_title":"Salle chaleureuse en bambou et lanternes traditionnelles","indoor_desc":"Vaste salle sous toiture en bambou naturel avec lumières douces de lanternes et brise marine. Parfait pour les dîners en famille ou en tête-à-tête à l’abri du soleil ou de la pluie.","btn_book_indoor":"Réserver en salle intérieure","beach_pill":"🏖️ ESPACE PLAGE SUR LE SABLE (TABLES 11 – 30)","beach_sub":"20 Tables • Brise océane","beach_title":"Tables sur le sable face au coucher du soleil d’Ong Lang","beach_desc":"Installez-vous les pieds dans le sable sous des guirlandes lumineuses, au son des vagues. L’endroit idéal pour déguster des cocktails au coucher du soleil et des fruits de mer au feu de bois.","btn_book_beach":"Réserver sur le sable de la plage","res_badge":"RÉSERVATION DE TABLE","res_heading":"Réservez votre table à l’avance","res_sub":"La réservation est 100% gratuite (aucun prépaiement ni acompte). Votre table est gardée jusqu’à 30 minutes après l’heure convenue.","res_benefits_title":"Avantages de la réservation à l’avance :","res_benefit_1":"Placement prioritaire sur la plage face au coucher de soleil ou dans la salle en bambou.","res_benefit_2":"Aucun prépaiement ni acompte requis — indiquez simplement votre nom et téléphone.","res_benefit_3":"Une fois assis, scannez le QR code de table pour commander vos plats tout chauds.","res_large_group":"Grand groupe ou événement privé ? Appelez/WhatsApp :","res_form_title":"Formulaire de réservation","lbl_full_name":"Nom complet *","lbl_phone":"Téléphone / WhatsApp / Zalo *","lbl_date":"Date *","lbl_time":"Heure d’arrivée *","lbl_guests":"Nombre de personnes *","lbl_zone":"Zone souhaitée","opt_beach":"🏖️ Plage sur le sable (Tables 11 – 30)","opt_indoor":"🏠 Salle intérieure en bambou (Tables 01 – 10)","opt_any":"✨ N’importe où (Meilleure table disponible)","lbl_email":"E-mail (Facultatif pour confirmation)","lbl_special_requests":"Demandes spéciales (chaise bébé, table proche mer...)","btn_confirm_res":"Confirmer ma réservation","res_ph_name":"ex. Pierre Dubois","res_ph_phone":"ex. +33 6 12 34 56 78","res_ph_requests":"ex. Chaise haute enfant, table au plus près de la mer, anniversaire...","modal_success_title":"Réservation de Table Confirmée !","modal_success_sub":"Fruits de Mer au Feu de Bois & Coucher de Soleil à Ong Lang","modal_code_label":"Code de Réservation","modal_status_badge":"CONFIRMÉ ET RÉSERVÉ","modal_lbl_guest":"👤 Nom du Client :","modal_lbl_phone":"📞 Téléphone :","modal_lbl_date":"📅 Date du Repas :","modal_lbl_time":"⏰ Heure d’Arrivée :","modal_lbl_party":"👥 Nombre de Couverts :","modal_lbl_zone":"🌴 Espace Choisi :","modal_lbl_notes":"📝 Remarques :","modal_notes_none":"Aucune remarque particulière","modal_notice_title":"Remarques Importantes pour Votre Visite :","modal_notice_text":"Votre table est gardée en priorité pendant <strong>15 à 20 minutes</strong>. Le coucher du soleil à la plage d’Ong Lang est idéal entre <strong>17h15 et 18h30</strong>.","modal_email_sent":"Un e-mail de confirmation détaillé a été envoyé à : ","modal_btn_done":"Terminé","modal_footer_text":"Bamboo Restaurant • Plage d’Ong Lang, Île de Phu Quoc","map_badge":"LOCALISATION OFFICIELLE SUR GOOGLE MAPS","map_title":"Plan d’accès et itinéraire","map_landmark":"Situé sur la route Dinh Ba, plage d’Ong Lang, Cua Duong, Phu Quoc. Accès direct en taxi, voiture et scooter avec grand parking disponible.","lbl_address_title":"Adresse","lbl_hotline_title":"Hotline / WhatsApp / Zalo","lbl_hours_title":"Horaires","btn_open_gmaps":"Ouvrir l’itinéraire dans Google Maps","footer_tagline":"Fruits de mer au feu de bois & lanternes à la plage d’Ong Lang","lbl_prep_time":"Préparation :","lbl_serving":"Portion :","lbl_flavor_prep":"Saveurs & Préparation","lbl_key_ingredients":"Ingrédients Principaux","lbl_mins":"min","btn_book_to_enjoy":"Réserver une Table pour Déguster","lbl_order_by_qr":"Commandez directement en scannant le QR code à table","qr_btn_waiter":"Appeler le Serveur","qr_btn_ice":"Glaçons / Couverts","qr_btn_bill":"Demander l’Addition","qr_drawer_title":"Votre Commande","qr_round_total":"Total de la tournée :","qr_send_order":"ENVOYER LA COMMANDE","qr_empty_cart":"Votre panier est vide","qr_item_note_ph":"Note (moins épicé, glaçons à part...)","qr_kitchen_note_ph":"Note cuisine/bar (ex. peu épicé, bière d’abord...)","msg_processing":"Traitement...","msg_fill_required":"Veuillez renseigner votre nom complet, numéro de téléphone et date de réservation !","market_price":"Prix selon arrivage","zones_badge":"ESPACES & CAPACITÉ","zones_title":"Deux espaces signatures au Bamboo Phu Quoc (30 Tables)","indoor_badge":"🏠 SALLE INTÉRIEURE EN BAMBOU (TABLES 01 – 10)","beach_badge":"🏖️ ESPACE PLAGE & SABLE (TABLES 11 – 30)","res_subtitle":"Réservation gratuite sans paiement préalable — arrivez en toute sérénité","res_free_badge":"RÉSERVATION GRATUITE — SANS ACOMPTE","res_group_call":"Grands groupes et événements spéciaux ? Contactez-nous par tél / WhatsApp :","res_lbl_name":"Nom et prénom *","res_lbl_phone":"Téléphone / WhatsApp *","res_lbl_date":"Date du repas *","res_lbl_time":"Heure d’arrivée *","res_lbl_guests":"Nombre de convives *","res_lbl_zone":"Espace préféré","res_zone_beach":"🏖️ Espace sable de plage (20 tables — coucher de soleil féerique)","res_zone_indoor":"🏠 Salle intérieure en bambou (10 tables — intimiste & abrité)","res_table_capacity_hint":"Capacité totale : 30 tables (10 en intérieur, 20 sur la plage)","res_lbl_email":"Adresse e-mail (facultatif)","res_ph_email":"Entrez votre e-mail pour recevoir le reçu de confirmation","res_lbl_requests":"Demandes particulières (facultatif)","res_modal_title":"Réservation confirmée avec succès !","res_modal_subtitle":"Fruits de mer au feu de bois & coucher de soleil à la plage d’Ong Lang","res_modal_code_lbl":"Code de réservation","res_modal_status":"CONFIRMÉE & TABLE ATTRIBUÉE","res_modal_guest":"Client :","res_modal_phone":"Téléphone :","res_modal_date":"Date :","res_modal_time":"Heure :","res_modal_party":"Convives :","res_modal_party_unit":"personnes","res_modal_zone":"Espace :","res_modal_notes":"Demandes :","res_modal_notes_none":"Aucune","res_modal_notice_title":"Informations importantes pour votre visite :","res_modal_notice_text":"Votre table est gardée en priorité pendant <strong>15 à 20 minutes</strong> à compter de l’heure prévue. Le meilleur moment du coucher de soleil sur la plage d’Ong Lang se situe entre <strong>17h15 et 18h30</strong>.","res_modal_email_sent":"Un e-mail de confirmation détaillée a été envoyé à : ","res_modal_btn_zalo":"Chat Zalo","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"Google Maps","res_modal_btn_done":"Terminer","map_addr_title":"Adresse","map_phone_title":"Hotline / WhatsApp / Zalo","map_hours_title":"Horaires d’ouverture","footer_brand_sub":"Fruits de mer au feu de bois & lanternes à la plage d’Ong Lang","footer_rights":"Tous droits réservés.","modal_prep_lbl":"Temps de préparation :","modal_prep_unit":"min","modal_serving_lbl":"Portion :","modal_desc_lbl":"Saveurs et préparation","modal_ing_lbl":"Ingrédients principaux","modal_btn_book_enjoy":"Réserver une table pour déguster","modal_btn_add_table":"Ajouter à la commande","modal_btn_close":"Fermer","qr_ordering_title":"COMMANDE DIRECTE À TABLE PAR QR CODE","qr_ordering_desc":"Touchez un plat pour voir les détails ou appuyez sur « + Ajouter » pour envoyer directement votre commande en cuisine et au bar.","qr_table_lbl":"Table active :","res_zone_any":"✨ N’importe quelle zone (meilleure table disponible)","address_val":"Dinh Ba, plage d'Ong Lang, île de Phu Quoc, Kien Giang, Vietnam","open_daily_hours":"10h00 – 23h00 (Ouvert tous les jours)","hero_official_badge":"RESTAURANT OFFICIEL BAMBOO","res_notice_free":"La réservation de table est 100% gratuite (aucun prépaiement ni acompte requis). Nous gardons votre table en priorité jusqu'à 20 minutes après l'heure choisie.","lbl_hotline":"Ligne directe"},"zh":{"lang_name":"中文","lang_flag":"🇨🇳","lang_code":"ZH","nav_menu":"精选菜单","nav_gallery":"餐厅实景照片","nav_spaces":"用餐区域","nav_book":"免费订座","nav_map":"地图与导航","nav_directions":"Google 地图导航","btn_book_nav":"免费预订","lbl_seated_at":"当前就座桌号：","hero_badge":"富国岛 • 翁郎海滩 • 丁婆街","hero_title":"富国岛柴火炭烤海鲜与温馨竹林灯笼用餐体验","hero_subtitle":"在温馨的室内竹林灯笼大厅或翁郎沙滩日落区，尽情享用每日现捕柴火烤海鲜、传统越南料理与清爽热带饮品。","hero_btn_book":"提前免费预订餐桌","hero_btn_menu":"浏览完整菜单","hero_btn_photos":"餐厅实景","hero_card_official":"官方 BAMBOO 餐厅 (翁郎)","hero_story_content":"坐落于通往风景如画的翁郎海滩的必经之路上，Bamboo 餐厅以传统天然竹林建筑、温暖灯笼光影与富国岛当日捕捞的新鲜海鲜，为您带来原汁原味的海岛美食体验。","lbl_open_hours":"营业时间：","lbl_open_hours_val":"10:00 - 23:00 (每日营业)","lbl_30_tables":"30 张餐桌：10 张室内竹林灯笼厅 & 20 张海滩沙滩日落区","btn_reserve_now":"立即预订餐桌","cat_all":"全部菜品","menu_search_ph":"搜索菜品或食材（如：红鲷鱼、烤虾、鱿鱼...）","menu_tip_title":"点餐提示：","menu_tip_desc":"点击任意菜品卡片即可查看大图、食材配方、份量以及烹饪时间。","menu_tip_cta":"想要提前订座？点击这里","btn_details":"详情","btn_add":"点餐","lbl_market_price":"时价","station_kitchen":"柴火热菜厨房","station_bar":"吧台与饮品","gal_badge":"餐厅官方实景照片 • 避免找错店","gal_title":"富国岛 Bamboo 餐厅真实环境照片 (翁郎)","gal_subtitle":"查看我们位于丁婆街的天然竹子门面、灯笼室内大厅和海滩沙滩区实景照片，方便您到达时准确识别。","gal_map_btn":"在 Google 地图查看准确位置","lbl_zoom":"放大查看","spaces_badge":"🎋 富国岛 • 翁郎海滩","spaces_title":"Bamboo 餐厅两大特色用餐区域（共 30 桌）","indoor_pill":"🏠 室内竹林灯笼大厅（01 – 10 号桌）","indoor_sub":"10 张餐桌 • 竹灯笼夜色","indoor_title":"温馨惬意的室内传统竹质与灯笼大厅","indoor_desc":"天然竹质屋顶挑高通风，伴随暖意融融的灯笼光影与阵阵海风。非常适合家庭聚餐、朋友小聚及风雨天舒适用餐。","btn_book_indoor":"预订室内竹屋餐桌","beach_pill":"🏖️ 户外海滩沙滩区（11 – 30 号桌）","beach_sub":"20 张餐桌 • 日落海风","beach_title":"翁浪海滩沙滩日落露天用餐区","beach_desc":"餐桌直接摆设在细腻沙滩上，头顶星光串灯，脚踏细浪涛声。一边欣赏富国岛落日余晖，一边品尝柴火烤海鲜与冰爽特调。","btn_book_beach":"预订沙滩海边餐桌","res_badge":"在线提前订座","res_heading":"提前预订 Bamboo 席位","res_sub":"预订餐桌 100% 免费（无需支付押金或预付款）。我们将为您保留座位至预订时间后 30 分钟。","res_benefits_title":"提前订座尊享礼遇：","res_benefit_1":"优先保留沙滩日落景观位或室内竹艺灯笼雅座。","res_benefit_2":"零定金零线上支付 — 仅需留下姓名与联系电话即可。","res_benefit_3":"入座后手机扫描桌上专属二维码，直接现点热菜传达后厨。","res_large_group":"大型团队聚餐或包场？致电/WhatsApp：","res_form_title":"餐桌预订登记表","lbl_full_name":"客人姓名 *","lbl_phone":"联系电话 / WhatsApp / 微信 *","lbl_date":"用餐日期 *","lbl_time":"到店时间 *","lbl_guests":"用餐人数 *","lbl_zone":"期望用餐区域","opt_beach":"🏖️ 沙滩日落区（11 – 30 号桌）","opt_indoor":"🏠 室内竹林灯笼厅（01 – 10 号桌）","opt_any":"✨ 任意区域（由餐厅安排最佳空位）","lbl_email":"电子邮箱（选填，用于接收确认函）","lbl_special_requests":"特殊要求（儿童椅、靠海位置、忌口等）","btn_confirm_res":"确认提交订座","res_ph_name":"例如：张伟","res_ph_phone":"例如：+86 138 0000 0000","res_ph_requests":"例如：婴儿椅、靠近海边座位、生日庆祝等...","modal_success_title":"餐桌预订成功确认！","modal_success_sub":"翁郎海滩柴火海鲜与日落用餐体验","modal_code_label":"订座代码","modal_status_badge":"已成功受理并保留座位","modal_lbl_guest":"👤 客人姓名：","modal_lbl_phone":"📞 联系电话：","modal_lbl_date":"📅 用餐日期：","modal_lbl_time":"⏰ 到店时间：","modal_lbl_party":"👥 用餐人数：","modal_lbl_zone":"🌴 用餐区域：","modal_lbl_notes":"📝 特殊备注：","modal_notes_none":"无特殊要求","modal_notice_title":"到店温馨提示：","modal_notice_text":"餐厅将为您优先保留座位 <strong>15 – 20 分钟</strong>。翁郎海滩日落最美时间为 <strong>17:15 至 18:30</strong>。","modal_email_sent":"详细确认邮件已发送至：","modal_btn_done":"完成","modal_footer_text":"Bamboo Restaurant • 富国岛翁郎海滩","map_badge":"GOOGLE MAPS 官方定位","map_title":"餐厅位置与导航指引","map_landmark":"位于富国岛 Cua Duong 翁浪海滩 Dinh Ba 路段。出租车、自驾汽车及摩托车均可直达门前，附设专属宽敞停车场。","lbl_address_title":"地址","lbl_hotline_title":"客服热线 / WhatsApp / 微信","lbl_hours_title":"营业时间","btn_open_gmaps":"在 Google Maps 中打开实时导航","footer_tagline":"翁郎海滩柴火海鲜与浪漫灯笼晚宴","lbl_prep_time":"烹饪时间：","lbl_serving":"份量：","lbl_flavor_prep":"风味与烹饪方式","lbl_key_ingredients":"主要食材","lbl_mins":"分钟","btn_book_to_enjoy":"预订餐桌品尝美食","lbl_order_by_qr":"就座后扫描桌上二维码直接点餐","qr_btn_waiter":"呼叫服务员","qr_btn_ice":"加冰 / 碗筷","qr_btn_bill":"结账买单","qr_drawer_title":"当前点单明细","qr_round_total":"本轮总计：","qr_send_order":"发送下单至厨房","qr_empty_cart":"购物车为空","qr_item_note_ph":"单品备注（微辣、冰块另放等）","qr_kitchen_note_ph":"整单备注（如：少辣、不放味精、先上海鲜...）","msg_processing":"处理中...","msg_fill_required":"请填写完整姓名、联系电话和预订日期！","market_price":"时价","zones_badge":"用餐区域与接待容量","zones_title":"Bamboo 富国岛两大特色用餐区域（共 30 桌）","indoor_badge":"🏠 室内竹艺大厅（桌号 01 – 10）","beach_badge":"🏖️ 沙滩户外海风区（桌号 11 – 30）","res_subtitle":"免费优先留座 — 到店免排队，轻松入座","res_free_badge":"免费预约 — 无需提前支付任何订金","res_group_call":"团队聚餐或包场咨询电话 / WhatsApp：","res_lbl_name":"贵宾姓名 *","res_lbl_phone":"联系电话 / 微信 / WhatsApp *","res_lbl_date":"用餐日期 *","res_lbl_time":"预计到达时间 *","res_lbl_guests":"用餐人数 *","res_lbl_zone":"期望用餐区域","res_zone_beach":"🏖️ 沙滩海风区（20 桌 — 绝佳日落观赏位）","res_zone_indoor":"🏠 室内竹屋区（10 桌 — 避风凉爽温馨）","res_table_capacity_hint":"全场共 30 桌：室内 10 桌，海滩沙滩 20 桌","res_lbl_email":"电子邮箱（选填）","res_ph_email":"填写邮箱以便接收订座确认凭证","res_lbl_requests":"特殊需求备注（选填）","res_modal_title":"订座成功，席位已为您保留！","res_modal_subtitle":"翁浪海滩原木柴火海鲜与绝美日落盛宴","res_modal_code_lbl":"预订留座编号","res_modal_status":"已成功受理并为您保留席位","res_modal_guest":"预订贵宾：","res_modal_phone":"联系电话：","res_modal_date":"用餐日期：","res_modal_time":"到达时间：","res_modal_party":"用餐人数：","res_modal_party_unit":"位","res_modal_zone":"用餐区域：","res_modal_notes":"特殊需求：","res_modal_notes_none":"无","res_modal_notice_title":"贵宾到店温馨提醒：","res_modal_notice_text":"餐厅将自预订时间起为您优先保留座位 <strong>15 至 20 分钟</strong>。富国岛翁浪海滩最佳落日时段为 <strong>17:15 至 18:30</strong>。","res_modal_email_sent":"详细预订凭证已发送至您的电子邮箱：","res_modal_btn_zalo":"Zalo 在线咨询","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"谷歌地图导航","res_modal_btn_done":"完成","map_addr_title":"餐厅地址","map_phone_title":"订座与导航热线 / WhatsApp / Zalo","map_hours_title":"营业时间","footer_brand_sub":"富国岛翁浪海滩柴火海鲜与传统竹艺灯笼餐厅","footer_rights":"版权所有，翻印必究。","modal_prep_lbl":"烹饪时间：","modal_prep_unit":"分钟","modal_serving_lbl":"建议份量：","modal_desc_lbl":"风味口感与烹饪特色","modal_ing_lbl":"主要食材与配料","modal_btn_book_enjoy":"预订餐桌品尝美味","modal_btn_add_table":"加入点单","modal_btn_close":"关闭","qr_ordering_title":"餐桌扫码自助点单","qr_ordering_desc":"轻触菜品可查看详细配料，点击「+ 添加」可直接传单至后厨与吧台。","qr_table_lbl":"当前就餐桌号：","res_zone_any":"✨ 任意区域（由餐厅安排最佳空闲席位）","address_val":"越南坚江省富国岛翁浪海滩 Dinh Ba 街","open_daily_hours":"10:00 – 23:00（每日营业）","hero_official_badge":"官方 BAMBOO 餐厅","res_notice_free":"在线订座 100% 免费（无需支付任何订金或预付款）。餐厅将为您优先保留座位至预订时间后 20 分钟。","lbl_hotline":"服务热线"},"en":{"lang_name":"English","lang_flag":"🇬🇧","lang_code":"EN","nav_menu":"Menu","nav_gallery":"Restaurant Photos","nav_spaces":"Dining Zones","nav_book":"Book a Table","nav_map":"Location & Map","nav_directions":"Google Maps Directions","btn_book_nav":"Book a Table","lbl_seated_at":"Seated at:","hero_badge":"DINH BA, ONG LANG BEACH • PHU QUOC ISLAND","hero_title":"FRESH SEAFOOD WOODFIRE & SUNSET BEACH DINING","hero_subtitle":"Savor daily island seafood grilled over natural woodfire, craft cocktails & cold beers with glowing lanterns and gentle ocean breezes at Ong Lang Beach.","hero_btn_book":"Reserve a Table (Free)","hero_btn_menu":"Explore Full Menu","hero_btn_photos":"Restaurant Photos","hero_card_official":"OFFICIAL BAMBOO RESTAURANT AT DINH BA","hero_story_content":"Located on the scenic pathway leading down to Ong Lang Beach, Bamboo Restaurant welcomes you with authentic bamboo architecture, cozy lantern lights, daily fresh catch seafood, and open-air seating for both beach sunset lovers and family gatherings.","lbl_open_hours":"Opening Hours:","lbl_open_hours_val":"10:00 – 23:00 Daily","lbl_30_tables":"30 Tables: 10 Indoor Bamboo Lantern Hall & 20 Beachside Sunset Area","btn_reserve_now":"Book a Table Now","cat_all":"All","menu_search_ph":"Search dishes or ingredients (e.g. snapper, prawns, squid...)","menu_tip_title":"Woodfire Grill & Daily Catch","menu_tip_desc":"All seafood is caught fresh daily and grilled over aromatic natural woodfire to lock in juicy ocean sweetness.","menu_tip_cta":"Order directly or reserve your table in advance","btn_details":"Details","btn_add":"+ Add","market_price":"Market Price","station_bar":"Bar & Drinks","station_kitchen":"Woodfire & Kitchen","gal_badge":"REAL PHOTOS OF BAMBOO PHU QUOC","gal_title":"Authentic Ambiance & Woodfire Seafood Experience","gal_subtitle":"Take a look at our authentic bamboo architecture, lantern-lit dining hall, beachside sunset tables, and signature charcoal-grilled seafood dishes.","gal_map_btn":"Google Maps Directions to Bamboo","lbl_zoom":"Click to enlarge photo","zones_badge":"DINING SPACES & CAPACITY","zones_title":"Two Signature Dining Zones at Bamboo Phu Quoc (30 Tables)","indoor_badge":"🏠 INDOOR BAMBOO HALL (TABLES 01 – 10)","indoor_sub":"10 Tables • Bamboo Lanterns","indoor_title":"Indoor Bamboo Architecture & Lantern Hall","indoor_desc":"Spacious dining hall with traditional bamboo roof, warm ambient lanterns, and cool tropical airflow. Perfect for intimate dinners, family reunions, and rainy-day comfort.","btn_book_indoor":"Book Indoor Table","beach_badge":"🏖️ BEACHSIDE SAND AREA (TABLES 11 – 30)","beach_sub":"20 Tables • Ocean Breeze","beach_title":"Sunset Beachside & Sand Dining Area","beach_desc":"Tables set directly by the sandy shoreline under glowing fairy lights, kissed by refreshing ocean breezes. The ideal spot for sunset cocktails, cold beers, and woodfire barbecue.","btn_book_beach":"Book Beach Sand Table","res_badge":"RESERVATION & TABLE HOLD","res_heading":"Book Your Table in Advance","res_subtitle":"Complimentary reservation hold — arrive relaxed without waiting","res_free_badge":"FREE TABLE HOLD — NO PREPAYMENT REQUIRED","res_benefits_title":"Benefits of reserving in advance:","res_benefit_1":"Priority seating at our Sunset Beach Sand Area or Indoor Bamboo Lantern Hall.","res_benefit_2":"No deposit or online payment needed — simply leave your name and phone number.","res_benefit_3":"Once seated, scan the table QR code to order fresh dishes directly to your table.","res_group_call":"Large group or special event? Call/WhatsApp:","res_form_title":"Table Reservation Form","res_lbl_name":"Full Name *","res_ph_name":"e.g. Alex Johnson","res_lbl_phone":"Phone / WhatsApp / Zalo *","res_ph_phone":"e.g. +84 989 259 626","res_lbl_date":"Date *","res_lbl_time":"Arrival Time *","res_lbl_guests":"Number of Guests *","res_lbl_zone":"Preferred Seating Zone","res_zone_beach":"🏖️ Beach Sand Area (20 Tables — Best for Sunset)","res_zone_indoor":"🏠 Indoor Bamboo Hall (10 Tables — Cozy & Sheltered)","res_table_capacity_hint":"Total capacity: 30 tables (10 indoor tables, 20 beachside tables)","res_lbl_email":"Email (Optional)","res_ph_email":"Enter email to receive booking confirmation voucher","res_lbl_requests":"Special Requests (Optional)","res_ph_requests":"e.g. High chair for baby, quiet table, anniversary celebration...","btn_confirm_res":"Confirm Table Reservation","res_modal_title":"Table Reservation Confirmed!","res_modal_subtitle":"Woodfire Seafood & Sunset Dining at Ong Lang Beach","res_modal_code_lbl":"Reservation Booking Code","res_modal_status":"CONFIRMED & RESERVED","res_modal_guest":"Guest Name:","res_modal_phone":"Phone Number:","res_modal_date":"Dining Date:","res_modal_time":"Arrival Time:","res_modal_party":"Party Size:","res_modal_party_unit":"guests","res_modal_zone":"Seating Area:","res_modal_notes":"Special Requests:","res_modal_notes_none":"None","res_modal_notice_title":"Important Notes for Your Visit:","res_modal_notice_text":"Your reserved table will be held with priority for <strong>15 – 20 minutes</strong> from arrival time. Ong Lang Beach sunset is best between <strong>17:15 and 18:30</strong>.","res_modal_email_sent":"A detailed confirmation email has been sent to: ","res_modal_btn_zalo":"Chat Zalo","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"Google Maps","res_modal_btn_done":"Done","map_badge":"OFFICIAL GOOGLE MAPS LOCATION","map_title":"Location & Turn-by-Turn Directions","map_landmark":"Located on Dinh Ba road, Ong Lang Beach, Cua Duong, Phu Quoc. Directly accessible by car, taxi, and scooter with ample parking space.","map_addr_title":"Address","map_phone_title":"Hotline / WhatsApp / Zalo","map_hours_title":"Opening Hours","btn_open_gmaps":"Open Google Maps Directions","footer_brand_sub":"Woodfire Seafood & Lantern Dining at Ong Lang Beach","footer_rights":"All Rights Reserved.","modal_prep_lbl":"Prep time:","modal_prep_unit":"mins","modal_serving_lbl":"Serving:","modal_desc_lbl":"Flavor & Preparation","modal_ing_lbl":"Key Ingredients","modal_btn_book_enjoy":"Book a Table to Enjoy","modal_btn_add_table":"Add to Order","modal_btn_close":"Close","qr_ordering_title":"TABLE QR ORDERING","qr_ordering_desc":"Tap any dish to view ingredients, or tap \"+ Add\" to send your order directly to our Kitchen & Bar.","qr_btn_waiter":"Call Waiter","qr_btn_ice":"More Ice / Utensils","qr_btn_bill":"Request Bill","qr_drawer_title":"Your Table Order","qr_table_lbl":"Active Table:","qr_round_total":"Round Total:","qr_send_order":"SEND ORDER TO KITCHEN","qr_empty_cart":"Your cart is empty","qr_item_note_ph":"Item note (e.g. less spicy, ice separately...)","qr_kitchen_note_ph":"General note for Kitchen & Bar...","msg_processing":"Processing...","msg_fill_required":"Please fill in your name, phone number, and reservation date!","res_zone_any":"✨ Any Zone (Best Available Table)","address_val":"Dinh Ba, Ong Lang Beach, Phu Quoc Island, Kien Giang, Vietnam","open_daily_hours":"10:00 AM – 11:00 PM (Open Daily)","hero_official_badge":"OFFICIAL BAMBOO RESTAURANT","res_notice_free":"Table reservation is 100% free (no prepayment or deposit required). We hold your table with priority for up to 20 minutes from your selected time.","lbl_hotline":"Hotline"},"vi":{"lang_name":"Tiếng Việt","lang_flag":"🇻🇳","lang_code":"VI","nav_menu":"Thực Đơn","nav_gallery":"Ảnh Nhà Hàng","nav_spaces":"Không Gian","nav_book":"Đặt Bàn","nav_map":"Vị Trí & Bản Đồ","nav_directions":"Chỉ Đường Google Maps","btn_book_nav":"Đặt Bàn Trước","lbl_seated_at":"Bàn đang phục vụ:","hero_badge":"DINH BÀ, BÃI BIỂN ÔNG LANG • ĐẢO PHÚ QUỐC","hero_title":"HẢI SẢN NƯỚNG CỦI & NGẮM HOÀNG HÔN BÃI BIỂN ÔNG LANG","hero_subtitle":"Thưởng thức hải sản tươi sống đánh bắt trong ngày nướng than củi tự nhiên, cocktail nhiệt đới & bia mát lạnh dưới dàn đèn lồng tre và gió biển lộng mát.","hero_btn_book":"Đặt Giữ Chỗ Trước (Miễn Phí)","hero_btn_menu":"Xem Toàn Bộ Menu","hero_btn_photos":"Ảnh Thật Nhà Hàng","hero_card_official":"NHÀ HÀNG BAMBOO CHÍNH THỨC TẠI DINH BÀ","hero_story_content":"Tọa lạc ngay lối xuống bãi biển Ông Lang tuyệt đẹp, Bamboo Restaurant gây ấn tượng với kiến trúc tre mộc mạc, dàn đèn lồng ấm cúng, nguồn hải sản tươi ngon đánh bắt mỗi ngày cùng 30 bàn phục vụ cả không gian bãi cát biển và trong nhà.","lbl_open_hours":"Giờ mở cửa:","lbl_open_hours_val":"10:00 – 23:00 Hàng ngày","lbl_30_tables":"Không gian 30 bàn: 10 bàn Trong Nhà Đèn Lồng & 20 bàn Bãi Cát Ngắm Hoàng Hôn","btn_reserve_now":"Đặt Bàn Giữ Chỗ Ngay","cat_all":"Tất cả","menu_search_ph":"Tìm món hoặc nguyên liệu (VD: tôm nướng, cá hồng, mực...)","menu_tip_title":"Bếp Nướng Củi & Hải Sản Tươi Sống Đảo Ngọc","menu_tip_desc":"Tất cả hải sản được đánh bắt và tuyển chọn tươi sống mỗi ngày, nướng trực tiếp trên than củi tự nhiên giữ trọn vị ngọt biển khơi.","menu_tip_cta":"Gọi món trực tiếp tại bàn hoặc đặt chỗ trước để chọn bàn đẹp","btn_details":"Chi tiết","btn_add":"+ Thêm","market_price":"Theo Thời Giá","station_bar":"Quầy Bar","station_kitchen":"Bếp Nóng","gal_badge":"HÌNH ẢNH THỰC TẾ BAMBOO PHÚ QUỐC","gal_title":"Không Gian Tre & Ẩm Thực Hải Sản Nướng Củi Độc Đáo","gal_subtitle":"Mời quý khách chiêm ngưỡng kiến trúc tre mộc mạc, khu nhà đèn lồng, bàn tiệc bãi cát biển hoàng hôn cùng những món hải sản nướng củi thơm lừng.","gal_map_btn":"Mở Google Maps chỉ đường tới Bamboo","lbl_zoom":"Nhấn vào ảnh để xem phóng to","zones_badge":"KHÔNG GIAN & SỨC CHỨA","zones_title":"2 Khu Vực Trải Nghiệm Tại Bamboo Phú Quốc (30 Bàn)","indoor_badge":"🏠 KHU VỰC TRONG NHÀ (BÀN 01 – 10)","indoor_sub":"10 Bàn • Đèn Lồng Tre","indoor_title":"Khu Nhà Tre & Đèn Lồng Ấm Cúng","indoor_desc":"Không gian trong nhà thoáng mát với mái tre truyền thống, ánh đèn lồng ấm cúng và làn gió biển mát lành. Lựa chọn lý tưởng cho bữa tối gia đình, nhóm bạn và những ngày trời mưa.","btn_book_indoor":"Đặt Bàn Khu Trong Nhà","beach_badge":"🏖️ KHU VỰC BÃI CÁT (BÀN 11 – 30)","beach_sub":"20 Bàn • Gió Biển Ông Lang","beach_title":"Khu Bàn Ăn Bãi Cát Hoàng Hôn Biển Ông Lang","beach_desc":"Các bàn tiệc đặt trực tiếp trên bãi cát mềm dưới ánh đèn dây lung linh và gió biển du dương. Không gian tuyệt vời nhất để ngắm hoàng hôn rực rỡ, thưởng thức cocktail và hải sản nướng củi.","btn_book_beach":"Đặt Bàn Khu Bãi Cát Biển","res_badge":"ĐẶT BÀN & GIỮ CHỖ ƯU TIÊN","res_heading":"Đặt Bàn Giữ Chỗ Trước Tại Bamboo","res_subtitle":"Giữ chỗ hoàn toàn miễn phí — đến là có bàn ngay không lo chờ đợi","res_free_badge":"MIỄN PHÍ GIỮ CHỖ — KHÔNG CẦN THANH TOÁN TRƯỚC","res_benefits_title":"Quyền lợi khi đặt bàn trước:","res_benefit_1":"Ưu tiên chọn vị trí đẹp tại Khu Bãi Cát ngắm hoàng hôn Ông Lang hoặc Khu Nhà Tre Đèn Lồng.","res_benefit_2":"Không cần đặt cọc hay thanh toán online — chỉ cần để lại tên và số điện thoại.","res_benefit_3":"Khi đến bàn, quý khách quét mã QR ngay trên bàn để gọi món nóng hổi.","res_group_call":"Cần hỗ trợ đoàn đông người? Gọi ngay:","res_form_title":"Phiếu Đăng Ký Đặt Bàn","res_lbl_name":"Họ và tên quý khách *","res_ph_name":"VD: Nguyễn Văn A","res_lbl_phone":"Số điện thoại liên hệ *","res_ph_phone":"VD: 0989 259 626","res_lbl_date":"Ngày đến *","res_lbl_time":"Giờ dự kiến *","res_lbl_guests":"Số lượng khách *","res_lbl_zone":"Khu vực muốn ngồi","res_zone_beach":"🏖️ Khu Bãi Cát (20 Bàn — Ngắm Hoàng Hôn Tuyệt Đẹp)","res_zone_indoor":"🏠 Khu Nhà Tre (10 Bàn — Thoáng Mát & Ấm Cúng)","res_table_capacity_hint":"Hệ thống 30 bàn: 10 bàn trong nhà, 20 bàn bãi cát biển","res_lbl_email":"Email (Tùy chọn)","res_ph_email":"Nhập email để nhận phiếu xác nhận đặt bàn","res_lbl_requests":"Ghi chú yêu cầu đặc biệt (Tùy chọn)","res_ph_requests":"VD: Ghế trẻ em, bàn sát biển, trang trí sinh nhật...","btn_confirm_res":"Xác Nhận Đặt Bàn Ngay","res_modal_title":"Xác Nhận Đặt Bàn Thành Công!","res_modal_subtitle":"Ẩm thực Hải Sản Nướng Củi & Ngắm Hoàng Hôn Bãi Biển Ông Lang","res_modal_code_lbl":"Mã phiếu giữ chỗ","res_modal_status":"ĐÃ TIẾP NHẬN & GIỮ CHỖ THÀNH CÔNG","res_modal_guest":"Khách hàng:","res_modal_phone":"Số điện thoại:","res_modal_date":"Ngày dùng bữa:","res_modal_time":"Giờ hẹn đến:","res_modal_party":"Số khách:","res_modal_party_unit":"khách","res_modal_zone":"Khu vực bàn:","res_modal_notes":"Yêu cầu đặc biệt:","res_modal_notes_none":"Không có","res_modal_notice_title":"Lưu ý dành cho Quý khách:","res_modal_notice_text":"Nhà hàng sẽ giữ bàn ưu tiên cho Quý khách trong vòng <strong>15 – 20 phút</strong> so với giờ hẹn. Khung giờ ngắm hoàng hôn đẹp nhất tại bãi biển Ông Lang từ <strong>17:15 đến 18:30</strong>.","res_modal_email_sent":"Thư xác nhận chi tiết đã được gửi tới hộp thư: ","res_modal_btn_zalo":"Chat Zalo","res_modal_btn_whatsapp":"WhatsApp","res_modal_btn_maps":"Google Maps","res_modal_btn_done":"Hoàn tất","map_badge":"CHỈ ĐƯỜNG ĐẾN NHÀ HÀNG","map_title":"Bản Đồ & Hướng Dẫn Đường Đi","map_landmark":"Tọa lạc tại khu vực Dinh Bà, bãi biển Ông Lang, Cửa Dương, Phú Quốc. Xe taxi, ô tô và xe máy đi thẳng tới tận cổng, bãi đỗ xe rộng rãi.","map_addr_title":"Địa chỉ","map_phone_title":"Điện thoại hỗ trợ chỉ đường & đặt bàn","map_hours_title":"Giờ mở cửa","btn_open_gmaps":"Mở bản đồ Google Maps chỉ đường","footer_brand_sub":"Ẩm thực Hải Sản Nướng Củi & Đèn Lồng Ông Lang","footer_rights":"Bảo lưu mọi quyền.","modal_prep_lbl":"Chế biến:","modal_prep_unit":"phút","modal_serving_lbl":"Khẩu phần:","modal_desc_lbl":"Hương vị & Cách chế biến","modal_ing_lbl":"Thành phần & Nguyên liệu chính","modal_btn_book_enjoy":"Đặt Bàn Trước Để Thưởng Thức","modal_btn_add_table":"Thêm vào gọi món","modal_btn_close":"Đóng","qr_ordering_title":"ĐẶT MÓN TRỰC TIẾP TẠI BÀN","qr_ordering_desc":"Chạm vào món để xem chi tiết hoặc nhấn \"+ Thêm\" để gửi món trực tiếp xuống Bếp & Quầy Bar.","qr_btn_waiter":"Gọi nhân viên","qr_btn_ice":"Thêm đá / Chén đũa","qr_btn_bill":"Gọi thanh toán","qr_drawer_title":"Đơn Gọi Món Tại Bàn","qr_table_lbl":"Vị trí bàn đang phục vụ:","qr_round_total":"Tổng cộng lượt gọi này:","qr_send_order":"GỬI ĐƠN VÀO BẾP & BAR","qr_empty_cart":"Chưa có món nào được chọn","qr_item_note_ph":"Ghi chú món (ít cay, đá riêng...)","qr_kitchen_note_ph":"Ghi chú chung gửi Bếp & Bar...","msg_processing":"Đang xử lý...","msg_fill_required":"Vui lòng nhập đầy đủ họ tên, số điện thoại và ngày đến!","res_zone_any":"✨ Khu vực bất kỳ (Ưu tiên bàn đẹp nhất)","address_val":"Dinh Bà, Bãi biển Ông Lang, Đảo Phú Quốc, Kiên Giang, Việt Nam","open_daily_hours":"10:00 – 23:00 (Mở cửa hàng ngày)","hero_official_badge":"NHÀ HÀNG BAMBOO CHÍNH THỨC","res_notice_free":"Đặt bàn hoàn toàn miễn phí (không cần đặt cọc hay thanh toán trước). Nhà hàng giữ bàn ưu tiên cho quý khách trong 20 phút so với giờ hẹn.","lbl_hotline":"Hotline"}};

    const BAMBOO_CATS_I18N = {"1":{"ru":"Закуски и Мясо","de":"Vorspeisen & Fleisch","ja":"前菜・肉料理","ko":"에피타이저 & 육류","fr":"Entrées & Viandes","zh":"开胃菜与肉类"},"2":{"ru":"Морепродукты Фукуока","de":"Meeresfrüchte Phu Quoc","ja":"フーコック新鮮海鮮","ko":"푸꾸옥 신선 해산물","fr":"Fruits de Mer de Phu Quoc","zh":"富国岛特色海鲜"},"3":{"ru":"Рис и Лапша","de":"Reis & Gebratene Nudeln","ja":"ご飯・焼きそば","ko":"볶음밥 & 볶음면","fr":"Riz & Nouilles Sautées","zh":"炒饭与炒面"},"4":{"ru":"Овощи и Салаты","de":"Gemüse & Salate","ja":"野菜・特製サラダ","ko":"야채 요리 & 샐러드","fr":"Légumes & Salades","zh":"时蔬与沙拉"},"5":{"ru":"Кофе и Завтрак","de":"Kaffee & Frühstück","ja":"ベトナムコーヒー","ko":"베트남 커피","fr":"Cafés & Petit-Déjeuner","zh":"越南咖啡"},"6":{"ru":"Тропические Смузи","de":"Tropische Smoothies","ja":"トロピカルスムージー","ko":"열대 과일 스무디","fr":"Smoothies Tropicaux","zh":"热带果昔"},"7":{"ru":"Свежие Соки и Чай","de":"Frische Säfte & Tee","ja":"フレッシュジュース・お茶","ko":"생과일 주스 & 차","fr":"Jus Frais & Thés","zh":"鲜榨果汁与茶"},"8":{"ru":"Пиво и Напитки","de":"Bier & Kühle Getränke","ja":"ビール・ソフトドリンク","ko":"맥주 & 음료","fr":"Bières & Boissons Fraîches","zh":"啤酒与软饮"},"9":{"ru":"Коктейли","de":"Cocktails","ja":"特製カクテル","ko":"시그니처 칵테일","fr":"Cocktails Signature","zh":"特调鸡尾酒"},"10":{"ru":"Винная Карта","de":"Weinauswahl","ja":"厳選ワイン","ko":"와인 셀렉션","fr":"Sélection de Vins","zh":"精选葡萄酒"}};

    const BAMBOO_CAT_DESCS_I18N = {"1":{"vi":"Các món khai vị giòn rụm và thịt nướng than hoa thơm lừng","en":"Delicious starters and charcoal grilled meats","ru":"Аппетитные хрустящие закуски и ароматное мясо на древесных углях","de":"Köstliche Vorspeisen und aromatisches Fleisch über Holzkohle gegrillt","ja":"サクサク香ばしい前菜と炭火で焼き上げた特製肉料理","ko":"바삭하고 맛있는 에피타이저와 숯불 향 가득한 고기 요리","fr":"Délicieuses entrées croustillantes et viandes savoureuses grillées au charbon","zh":"酥脆开胃前菜与炭木香烤肉类料理"},"2":{"vi":"Hải sản tươi sống đánh bắt trong ngày tại vùng biển Phú Quốc","en":"Phu Quoc fresh seafood caught daily","ru":"Свежайшие морепродукты, выловленные за день в водах Фукуока","de":"Täglich frisch gefangene Meeresfrüchte aus den Gewässern von Phu Quoc","ja":"フーコックの海で当日に獲れた鮮度抜群の海の幸","ko":"푸꾸옥 청정 바다에서 당일 어획한 신선한 해산물 요리","fr":"Fruits de mer frais pêchés le jour même dans les eaux de Phu Quoc","zh":"精选富国岛纯净海域当日捕捞鲜活海鲜"},"3":{"vi":"Cơm chiên hải sản, mì xào và miến thơm ngon đậm đà","en":"Rice and stir-fried noodles","ru":"Ароматный жареный рис с морепродуктами, жареная лапша и стеклянная лапша вок","de":"Gebratener Reis mit Meeresfrüchten, Wok-Nudeln und Glasnudeln","ja":"海鮮チャーハンや香ばしい焼きそば、春雨炒め","ko":"해산물 볶음밥과 입맛을 돋우는 볶음면 요리","fr":"Riz sauté aux fruits de mer, nouilles et vermicelles parfumés au wok","zh":"香气扑鼻的海鲜炒饭、爽滑炒面与粉丝"},"4":{"vi":"Rau muống xào tỏi, rau củ nhiệt đới và các món salad tươi mát","en":"Vegetables and fresh salads","ru":"Водяной шпинат с чесноком, тропические овощи и освежающие салаты","de":"Wasserspinat mit Knoblauch, tropisches Gemüse und knackige Salate","ja":"空心菜のニンニク炒めや熱帯野菜、さわやかなサラダ","ko":"모닝글로리 마늘 볶음, 열대 채소와 상큼한 샐러드","fr":"Liserons d'eau sautés à l'ail, légumes tropicaux et salades fraîches","zh":"蒜香空心菜、热带田园时蔬与清爽沙拉"},"5":{"vi":"Cà phê phin truyền thống, bạc xỉu và trà trái cây thanh mát","en":"Vietnamese coffee and tea","ru":"Традиционный вьетнамский капельный кофе, кофе со сгущенкой и чай","de":"Traditioneller vietnamesischer Tropfkaffee, Milchkaffee und Tee","ja":"伝統のベトナムドリップコーヒー、練乳ミルクコーヒー、お茶","ko":"전통 베트남 핀 드립 커피, 달콤한 연유 라떼와 차","fr":"Café filtre traditionnel vietnamien, café au lait concentré et thés","zh":"地道传统越式滴漏咖啡、浓香白咖啡与清凉果茶"},"6":{"vi":"Sinh tố xoài, bơ, dừa và trái cây nhiệt đới tươi mát ngọt lành","en":"Tropical fruit smoothies","ru":"Смузи из манго, авокадо, кокоса и свежих тропических фруктов","de":"Smoothies aus Mango, Avocado, Kokosnuss und tropischen Früchten","ja":"マンゴー、アボカド、ココナッツなど南国フルーツのスムージー","ko":"망고, 아보카도, 코코넛 등 신선한 열대 과일 스무디","fr":"Smoothies frais à la mangue, avocat, noix de coco et fruits tropicaux","zh":"现打芒果、牛油果、椰香等热带纯鲜果昔"},"7":{"vi":"Nước dừa xiêm tươi ướp lạnh và nước ép trái cây nguyên chất","en":"Fresh juice and natural coconut","ru":"Охлажденный свежий кокос и 100% натуральные фруктовые соки","de":"Gekühltes frisches Kokoswasser und 100% natürliche Fruchtsäfte","ja":"冷やしヤシの実ジュースと果汁100％の搾りたてジュース","ko":"시원한 생코코넛 워터와 100% 착즙 천연 과일 주스","fr":"Eau de coco fraîche réfrigérée et jus de fruits 100% naturels","zh":"冰爽清甜原颗椰青与纯天然鲜榨果汁"},"8":{"vi":"Bia lạnh giải nhiệt biển đảo, nước suối và nước giải khát","en":"Cold beers and soft drinks","ru":"Ледяное пиво для пляжного отдыха, минеральная вода и напитки","de":"Kühles Bier gegen die Inselfrische, Mineralwasser und Erfrischungsgetränke","ja":"潮風にぴったりの冷たいビール、ミネラルウォーター、ソフトドリンク","ko":"바닷바람과 어울리는 시원한 맥주, 생수 및 청량음료","fr":"Bières glacées pour la brise marine, eau minérale et sodas","zh":"海岛消暑冰镇啤酒、纯净矿泉水与汽水"},"9":{"vi":"Cocktail ngắm hoàng hôn bãi biển Ông Lang pha chế điêu luyện","en":"Handcrafted sunset cocktails","ru":"Авторские коктейли для встречи заката на пляже Онг Ланг","de":"Meisterhaft gemixte Cocktails zum Sonnenuntergang am Ong Lang Strand","ja":"オンランビーチの夕日を眺めながら楽しむ特製カクテル","ko":"옹랑 해변의 환상적인 노을과 함께 즐기는 수제 칵테일","fr":"Cocktails raffinés pour admirer le coucher du soleil à la plage d'Ong Lang","zh":"专为翁浪海滩夕阳调制的经典海岛鸡尾酒"},"10":{"vi":"Rượu vang đỏ, vang trắng kết hợp hoàn hảo cùng hải sản nướng","en":"Selected red and white wines","ru":"Изысканные красные и белые вина, идеально сочетающиеся с морепродуктами","de":"Ausgewählte Rot- und Weißweine, perfekt abgestimmt auf gegrillte Meeresfrüchte","ja":"炭火焼きシーフードと絶妙に調和する厳選赤・白ワイン","ko":"장작불 해산물 구이와 훌륭한 조화를 이루는 엄선된 레드 및 화이트 와인","fr":"Vins rouges et blancs sélectionnés, parfaits avec les fruits de mer grillés","zh":"与原木柴火烤海鲜相得益彰的严选干红与干白葡萄酒"}};

    const BAMBOO_DISHES_I18N = {"1":{"ru":{"name":"Хрустящие ханойские блинчики нэм","desc":"Традиционные ханойские блинчики со свининой и морепродуктами, жаренные до золотистой корочки."},"de":{"name":"Knusprige Frühlingsrollen Hanoi","desc":"Traditionelle Hanoi-Frühlingsrollen mit feinem Fleisch und Kräutern, goldbraun gebacken."},"ja":{"name":"ハノイ風揚げ春巻き（ネムザン）","desc":"ハノイ伝統のサクサク揚げ春巻き。新鮮な生野菜と特製ヌクマムダレでお召し上がりください。"},"ko":{"name":"하노이식 튀김 스프링롤 (넴란)","desc":"겉은 바삭하고 속은 촉촉한 하노이 전통 수제 튀김 춘권 요리."},"fr":{"name":"Nems Croustillants de Hanoï","desc":"Rouleaux de printemps croustillants traditionnels de Hanoï servis avec herbes fraîches et sauce."}},"2":{"ru":{"name":"Свиная грудинка на углях","desc":"Сочные ломтики свиной грудинки, маринованные с лемонграссом и запеченные на древесных углях."},"de":{"name":"Gegrillter Schweinebauch","desc":"Würziger Schweinebauch über Holzkohle gegrillt, aromatisch mariniert mit Zitronengras."},"ja":{"name":"豚バラ肉の炭火焼き","desc":"レモングラス香る特製ダレに漬け込み、炭火で香ばしくジューシーに焼き上げた豚バラ肉。"},"ko":{"name":"양념 삼겹살 숯불구이","desc":"특제 양념에 재워 숯불의 불향을 가득 머금은 고소한 삼겹살 구이."},"fr":{"name":"Poitrine de Porc Grillée au Feu de Bois","desc":"Tranches de poitrine de porc marinées aux aromates et grillées au charbon de bois."}},"3":{"ru":{"name":"Куриная грудка в сливочном масле","desc":"Нежное филе куриной грудки, обжаренное в ароматном масле с золотистым чесноком."},"de":{"name":"Hähnchenbrust in Butter gebraten","desc":"Zarte Hähnchenbrustfilets in feiner Butter und aromatischem Knoblauch gebraten."},"ja":{"name":"鶏むね肉のバターソテー","desc":"柔らかな鶏むね肉を芳醇なバターと香ばしいガーリックでソテーした逸品。"},"ko":{"name":"버터 갈릭 닭가슴살 구이","desc":"고급 버터의 부드러움과 마늘의 풍미가 촉촉한 닭가슴살에 스며든 요리."},"fr":{"name":"Blanc de Poulet Poêlé au Beurre","desc":"Filet de poulet tendre sauté au beurre doux et éclats d’ail doré."}},"4":{"ru":{"name":"Морские гребешки на гриле","desc":"Свежие морские гребешки на углях с зеленым луком и жареным дробленым арахисом."},"de":{"name":"Gegrillte Fächer-Jakobsmuscheln","desc":"Frische Jakobsmuscheln am Grill mit Frühlingszwiebelöl und Röst-Erdnüssen."},"ja":{"name":"ホタテ貝のネギ油炭火焼き","desc":"獲れたてのホタテ貝にネギ油と香ばしいピーナッツを乗せて香ばしく炭火焼き。"},"ko":{"name":"파기름 땅콩 가리비 숯불구이","desc":"통통한 가리비 위에 고소한 파기름과 바삭한 땅콩을 듬뿍 얹어 구워낸 시그니처."},"fr":{"name":"Coquilles Saint-Jacques Grillées","desc":"Pétoncles frais grillés à la braise, huile parfumée à la ciboule et cacahuètes concassées."}},"5":{"ru":{"name":"Картофель фри","desc":"Золотистый хрустящий картофель фри со специями."},"de":{"name":"Pommes Frites","desc":"Goldgelb und knusprig frittierte Kartoffelstäbchen."},"ja":{"name":"フライドポテト","desc":"カリッと香ばしく揚げた定番のフライドポテト。"},"ko":{"name":"프렌치 프라이 (감자튀김)","desc":"황금빛으로 바삭하게 튀겨낸 남녀노소 인기 감자튀김."},"fr":{"name":"Frites Croustillantes","desc":"Frites dorées et croustillantes servies bien chaudes."}},"6":{"ru":{"name":"Хрустящая сладкая кукуруза в масле","desc":"Сладкие зерна кукурузы в легкой хрустящей панировке с маслом."},"de":{"name":"Gebratener Buttermais","desc":"Knusprig goldene Maiskörner mit zartem Buttergeschmack."},"ja":{"name":"コーンのバターフライ","desc":"甘みたっぷりの粒コーンをサクサクの衣とバターで揚げたスナック。"},"ko":{"name":"버터 콘 튀김","desc":"달콤한 스위트콘을 고소한 버터 옷으로 튀겨낸 바삭한 핑거푸드."},"fr":{"name":"Maïs Croustillant au Beurre","desc":"Grains de maïs doux dorés au beurre fin, craquants et sucrés."}},"7":{"ru":{"name":"Куриные крылышки в рыбном соусе","desc":"Хрустящие крылышки в пикантной карамели из традиционного рыбного соуса Фукуока."},"de":{"name":"Hähnchenflügel in Fischsauce glasiert","desc":"Knusprige Flügel karamellisiert mit berühmter Phu Quoc Fischsauce und Knoblauch."},"ja":{"name":"手羽先のヌクマム甘辛揚げ","desc":"名産フーコック魚醤とガーリックの甘辛ダレが絡む絶品手羽先揚げ。"},"ko":{"name":"푸꾸옥 피시소스 치킨 윙","desc":"푸꾸옥 명품 피시소스와 마늘로 매콤달콤하게 조려낸 인기 치킨 윙."},"fr":{"name":"Ailes de Poulet Glacées au Nuoc-Mâm","desc":"Ailes croustillantes enrobées de sauce nuoc-mâm artisanale de Phu Quoc."}},"8":{"ru":{"name":"Хрустящие куриные крылышки фри","desc":"Крылышки во фритюре с золотистой хрустящей корочкой."},"de":{"name":"Knusprige Hähnchenflügel frittiert","desc":"Extra knusprig frittierte Chicken Wings mit pikanter Dipsauce."},"ja":{"name":"手羽先のクリスピーフライ","desc":"高温でサクッと揚げたジューシーなフライドチキン手羽先。"},"ko":{"name":"크리스피 치킨 윙","desc":"바삭한 튀김옷과 육즙 가득한 속살의 조화가 뛰어난 치킨 윙."},"fr":{"name":"Ailes de Poulet Dorées Croustillantes","desc":"Ailes de poulet panées frites minute, croustillantes et juteuses."}},"9":{"ru":{"name":"Кальмар на углях с солью и чили","desc":"Свежий кальмар дневного улова на углях со смесью соли и лесного перца чили."},"de":{"name":"Gegrillter Tintenfisch mit Chili-Salz","desc":"Fangfrischer Tintenfisch vom Holzkohlegrill mit Meersalz und Pfeffer-Chili."},"ja":{"name":"イカの唐辛子塩炭火焼き","desc":"獲れたてのプリプリ真イカをピリ辛の唐辛子塩で香ばしく炭火焼き。"},"ko":{"name":"칠리 소금 통오징어 숯불구이","desc":"푸꾸옥 신선한 통오징어를 매콤한 고추 소금과 함께 숯불에 구워낸 요리."},"fr":{"name":"Calamar Grillé au Sel et Piment Sauvage","desc":"Calamar de pêche locale grillé à la braise avec sel marin et piment rouge."}},"10":{"ru":{"name":"Кальмар на пару с имбирем","desc":"Свежий кальмар на пару с ломтиками корня имбиря и стеблями зеленого лука."},"de":{"name":"Gedämpfter Tintenfisch mit Ingwer","desc":"Zarter frischer Tintenfisch schonend gedämpft mit Ingwer und Frühlingszwiebeln."},"ja":{"name":"イカの生姜ネギ蒸し","desc":"新鮮なイカ本来の甘みを生姜の風味とともにさっぱり蒸し上げた逸品。"},"ko":{"name":"생강 대파 오징어 찜","desc":"신선한 오징어를 생강과 대파로 담백하게 쪄내 쫄깃한 식감을 살린 숙회."},"fr":{"name":"Calamar Cuit à la Vapeur de Gingembre","desc":"Calamar frais cuit délicatement à la vapeur avec julienne de gingembre frais."}},"11":{"ru":{"name":"Кальмар в чесночно-сливочном масле","desc":"Кольца свежего кальмара, быстро обжаренные в сливочном масле с чесноком."},"de":{"name":"Tintenfisch in Knoblauchbutter gebraten","desc":"Calamari-Ringe kurz gebraten in cremiger Butter und goldbraunem Knoblauch."},"ja":{"name":"イカのガーリックバター炒め","desc":"香ばしいバターとニンニクの風味が染みわたるジューシーなイカ炒め。"},"ko":{"name":"갈릭 버터 오징어 볶음","desc":"고소한 버터와 마늘의 환상적인 조합으로 볶아낸 오징어 요리."},"fr":{"name":"Calamar Sauté au Beurre et à l’Ail","desc":"Anneaux de calamar tendre poêlés minute au beurre doux et ail doré."}},"12":{"ru":{"name":"Кальмар жареный с тропическими овощами","desc":"Кальмар в воке со свежим ананасом, сельдереем, луком и специями."},"de":{"name":"Tintenfisch süß-sauer mit Wok-Gemüse","desc":"Tintenfisch gebraten mit tropischer Ananas, Tomaten, Zwiebeln und Sellerie."},"ja":{"name":"イカとパイナップルの彩り炒め","desc":"パイナップル、セロリ、玉ねぎと炒め合わせた爽やかな酸味の炒め物。"},"ko":{"name":"모듬 야채 오징어 볶음","desc":"파인애플, 토마토 등 신선한 채소와 새콤달콤하게 어우러진 오징어 볶음."},"fr":{"name":"Calamar Sauté aux Légumes et Ananas","desc":"Calamar sauté au wok avec ananas frais, céleri, oignons et tomates."}},"13":{"ru":{"name":"Морские креветки на пару с лемонграссом","desc":"Сладкие океанические креветки на пару со свежим лемонграссом."},"de":{"name":"Gedämpfte Meeresgarnelen mit Zitronengras","desc":"Süße, knackige Garnelen schonend gegart über frischem Zitronengras."},"ja":{"name":"海老のレモングラス蒸し","desc":"フーコック産の新鮮な海老をレモングラスと香り高く蒸し上げました。"},"ko":{"name":"레몬글라스 통새우 찜","desc":"바다 직송 생새우를 향긋한 레몬글라스로 쪄내 달큰하고 쫄깃한 맛."},"fr":{"name":"Crevettes Vapeur à la Citronnelle Fraîche","desc":"Crevettes de mer charnues cuites à la vapeur de bâtons de citronnelle."}},"14":{"ru":{"name":"Креветки в соке молодого кокоса","desc":"Креветки, сваренные в натуральной сладкой воде зеленого кокоса."},"de":{"name":"Garnelen in jungem Kokoswasser pochiert","desc":"Frische Meeresgarnelen gegart in frischem Kokoswasser direkt von der Insel."},"ja":{"name":"海老のココナッツ果汁蒸し","desc":"新鮮なヤシの実の天然果汁で贅沢に蒸した海老の甘みが際立つ一品。"},"ko":{"name":"생 코코넛 워터 새우 찜","desc":"천연 코코넛 워터로 익혀내어 새우 본연의 단맛을 극대화한 요리."},"fr":{"name":"Crevettes Pochées à l’Eau de Coco","desc":"Crevettes fraîches pochées dans l’eau douce d’une noix de coco verte."}},"15":{"ru":{"name":"Креветки на углях с чесночным маслом","desc":"Крупные креветки на углях, смазанные сливочным маслом с чесноком."},"de":{"name":"Gegrillte Garnelen mit Knoblauchbutter","desc":"Große Garnelen über Holzfeuer gegrillt und mit Knoblauchbutter glasiert."},"ja":{"name":"海老のガーリックバター炭火焼き","desc":"大ぶりな海老を香ばしいガーリックバターとともに炭火で焼き上げた人気メニュー。"},"ko":{"name":"갈릭 버터 새우 숯불구이","desc":"큼직한 새우에 고소한 갈릭 버터를 듬뿍 발라 숯불에 구워낸 인기 요리."},"fr":{"name":"Crevettes Grillées au Beurre d’Ail","desc":"Grosses crevettes grillées à la braise et nappées d’un beurre persillé à l’ail."}},"16":{"ru":{"name":"Красный снеппер на углях (фирменное)","desc":"Целый свежий красный снеппер, запеченный на углях со специями Фукуока."},"de":{"name":"Roter Schnapper vom Holzkohlegrill","desc":"Ganzer roter Schnapper frisch vom Grill mit knuspriger Haut und saftigem Fleisch."},"ja":{"name":"フエダイの炭火一本焼き（看板名物）","desc":"丸ごと一匹の新鮮なフエダイを炭火で香ばしく焼き上げた当店自慢のスペシャリテ。"},"ko":{"name":"통 붉은 돔(스내퍼) 숯불구이","desc":"신선한 통 도미를 숯불에 장시간 정성스레 구워내 겉은 바삭하고 속은 부드러운 대표 메뉴."},"fr":{"name":"Vivaneau Rouge Grillé aux Braises (Spécialité)","desc":"Poisson entier frais grillé au feu de bois avec peau croustillante et chair fondante."}},"17":{"ru":{"name":"Татаки из тунца","desc":"Свежайший тунец с легкой обжаркой, кунжутом и цитрусово-соевым соусом."},"de":{"name":"Thunfisch Tataki","desc":"Zart angebratener Insel-Thunfisch mit geröstetem Sesam und Zitrus-Sojasauce."},"ja":{"name":"マグロのたたき（ツナ・タタキ）","desc":"極上マグロの表面をサッと炙り、香ばしい胡麻と特製ポン酢風ダレで。"},"ko":{"name":"참치 타타키","desc":"신선한 참치 겉면을 살짝 직화로 익혀 고소한 참깨와 특제 소스를 곁들인 요리."},"fr":{"name":"Tataki de Thon Frais","desc":"Thon rouge mi-cuit saisi à la flamme, graines de sésame et réduction d’agrumes."}},"18":{"ru":{"name":"Омар (лобстер) Фукуока","desc":"Живой морской лобстер: на гриле с маслом/сыром или на пару (по весу)."},"de":{"name":"Phu Quoc Hummer (nach Tagespreis)","desc":"Lebender Hummer frisch zubereitet: gegrillt mit Knoblauchbutter, überbacken oder gedämpft."},"ja":{"name":"活ロブスター（時価・炭火焼きまたは蒸し）","desc":"水槽の新鮮なロブスターをお好みの調理法（ガーリック焼き・チーズ焼き・蒸し）で。"},"ko":{"name":"푸꾸옥 활 랍스터 (싯가)","desc":"수족관에서 바로 잡은 싱싱한 바닷가재를 버터구이, 치즈구이 또는 찜으로 조리."},"fr":{"name":"Homard Frais de Phu Quoc (Au Cours)","desc":"Homard vivant au choix : grillé au beurre d’ail, gratiné au fromage ou vapeur."}},"19":{"ru":{"name":"Жареный рис с морепродуктами","desc":"Ароматный рис вок с креветками, кальмарами, яйцом и зеленым луком."},"de":{"name":"Gebratener Reis mit Meeresfrüchten","desc":"Wok-Reis mit saftigen Garnelen, Tintenfisch und Frühlingszwiebeln."},"ja":{"name":"海鮮チャーハン","desc":"プリプリの海老とイカをたっぷり使用したパラパラ仕立ての王道海鮮炒飯。"},"ko":{"name":"푸꾸옥 해산물 볶음밥","desc":"싱싱한 해산물과 고소한 계란이 어우러진 베트남식 인기 볶음밥."},"fr":{"name":"Riz Sauté aux Fruits de Mer","desc":"Riz parfumé sauté au wok avec crevettes, calamars, œuf et ciboule."}},"20":{"ru":{"name":"Жареный рис с курицей","desc":"Рис вок с нежными кусочками курицы, яйцом и овощами."},"de":{"name":"Gebratener Reis mit Hähnchen","desc":"Wok-gebratener Duftreis mit zartem Hühnerfleisch und Ei."},"ja":{"name":"チキンチャーハン","desc":"柔らかい鶏肉の旨味とふんわり卵が香る優しい味わいのチャーハン。"},"ko":{"name":"닭고기 볶음밥","desc":"부드러운 닭고기살과 채소를 듬뿍 넣어 담백하게 볶아낸 밥 요리."},"fr":{"name":"Riz Sauté au Poulet","desc":"Riz sauté savoureux aux dés de poulet doré et légumes croquants."}},"21":{"ru":{"name":"Ассорти жареный рис","desc":"Сытный жареный рис с креветками, мясом, яйцом и свежими овощами."},"de":{"name":"Gemischter gebratener Reis","desc":"Kombinierter Wok-Reis mit Garnelen, Fleisch und knackigem Gemüse."},"ja":{"name":"五目ミックスチャーハン","desc":"海鮮とお肉、野菜をバランスよく贅沢に合わせた満足感たっぷりの炒飯。"},"ko":{"name":"모듬 콤보 볶음밥","desc":"해산물과 고기, 신선한 야채가 골고루 들어간 푸짐한 모듬 볶음밥."},"fr":{"name":"Riz Sauté Spécial Façon Maison","desc":"Riz sauté complet réunissant crevettes, viandes tendres et légumes du marché."}},"22":{"ru":{"name":"Жареный рис с яйцом и чесноком","desc":"Ароматный жареный рис с яйцом и хрустящим чесноком."},"de":{"name":"Gebratener Eierreis mit Röstknoblauch","desc":"Wok-Reis mit Ei, goldbraunem Röstknoblauch und feinen Frühlingszwiebeln."},"ja":{"name":"ガーリック卵チャーハン","desc":"香ばしいガーリックの風味と優しい卵の組み合わせが絶妙な一皿。"},"ko":{"name":"마늘 계란 볶음밥","desc":"노릇하게 볶은 마늘과 부드러운 달걀로 고소함을 극대화한 볶음밥."},"fr":{"name":"Riz Sauté aux Œufs et à l’Ail Doré","desc":"Riz sauté simple et parfumé à l’ail croustillant et aux œufs brouillés."}},"23":{"ru":{"name":"Белый рис на пару","desc":"Горячий ароматный белый жасминовый рис."},"de":{"name":"Gedämpfter Jasminreis","desc":"Frisch gekochter, duftender weißer Jasminreis."},"ja":{"name":"白ご飯（ジャスミンライス）","desc":"どんなおかずにも相性抜群の炊きたてジャスミンライス。"},"ko":{"name":"공깃밥","desc":"갓 지어내어 밥알이 살아있는 향긋한 흰 쌀밥."},"fr":{"name":"Bol de Riz Jasmin Blanc","desc":"Riz jasmin blanc parfumé cuit à la vapeur."}},"24":{"ru":{"name":"Жареная лапша с овощами","desc":"Яичная лапша вок со свежими хрустящими овощами."},"de":{"name":"Gebratene Nudeln mit Gartengemüse","desc":"Eiernudeln aus dem Wok mit frischem, knackigem Gartengemüse."},"ja":{"name":"野菜たっぷり焼きそば","desc":"キャベツ、ニンジン、青菜など旬の野菜と炒めたヘルシー焼きそば。"},"ko":{"name":"야채 볶음면","desc":"신선한 계절 채소와 함께 센 불에 볶아낸 담백하고 깔끔한 볶음국수."},"fr":{"name":"Nouilles Sautées aux Légumes Croquants","desc":"Nouilles poêlées avec un assortiment de légumes de saison."}},"25":{"ru":{"name":"Жареная лапша с говядиной","desc":"Яичная лапша вок с нежными полосками говядины и зеленью."},"de":{"name":"Gebratene Nudeln mit Rindfleisch","desc":"Wok-Nudeln mit zarten Streifen vom Rindfleisch und Pak Choi."},"ja":{"name":"牛肉焼きそば","desc":"柔らかい牛肉とオイスターソースの旨みが麺に絡むボリューム満点麺料理。"},"ko":{"name":"소고기 볶음면","desc":"육즙 가득한 소고기와 야채를 특제 소스로 볶아낸 든든한 면 요리."},"fr":{"name":"Nouilles Sautées au Bœuf Tendre","desc":"Nouilles aux œufs sautées avec émincé de bœuf et légumes croquants."}},"26":{"ru":{"name":"Жареная лапша с курицей","desc":"Яичная лапша вок с кусочками куриного филе и овощами."},"de":{"name":"Gebratene Nudeln mit Hähnchen","desc":"Eiernudeln geschwenkt mit Hähnchenfilet und frischem Gemüse."},"ja":{"name":"チキン焼きそば","desc":"柔らかい鶏肉とシャキシャキ野菜がたっぷり入った人気の焼きそば。"},"ko":{"name":"치킨 볶음면","desc":"부드러운 닭가슴살과 신선한 야채가 어우러진 담백한 볶음면."},"fr":{"name":"Nouilles Sautées au Poulet","desc":"Nouilles au wok garnies de lamelles de poulet et légumes parfumés."}},"27":{"ru":{"name":"Жареная лапша с морепродуктами","desc":"Яичная лапша вок с креветками, кальмарами и свежей зеленью."},"de":{"name":"Gebratene Nudeln mit Meeresfrüchten","desc":"Wok-Nudeln mit Garnelen, Tintenfisch und knackigem Gemüse."},"ja":{"name":"海鮮焼きそば","desc":"新鮮なエビとイカの旨みが凝縮された当店自慢の看板焼きそば。"},"ko":{"name":"해산물 볶음면","desc":"새우와 오징어를 듬뿍 넣어 바다 향 가득하게 볶아낸 해산물 볶음국수."},"fr":{"name":"Nouilles Sautées aux Fruits de Mer","desc":"Nouilles sautées minute avec crevettes, calmars et ciboule."}},"28":{"ru":{"name":"Брокколи с чесноком в воке","desc":"Свежая капуста брокколи, обжаренная с хрустящим чесноком."},"de":{"name":"Brokkoli gebraten mit Knoblauch","desc":"Knackige Brokkoliröschen im Wok geschwenkt mit reichlich Röstknoblauch."},"ja":{"name":"ブロッコリーのガーリック炒め","desc":"シャキッと食感を残したブロッコリーを香ばしいニンニクとともに。"},"ko":{"name":"브로콜리 마늘 볶음","desc":"아삭한 브로콜리를 다진 마늘과 함께 고온에서 빠르게 볶아낸 건강 요리."},"fr":{"name":"Brocoli Sauté à l’Ail Croustillant","desc":"Fleurettes de brocoli croquantes sautées au wok avec éclats d’ail doré."}},"29":{"ru":{"name":"Капуста бок-чой с чесноком","desc":"Свежая капуста бок-чой, быстро обжаренная в воке с чесноком."},"de":{"name":"Pak Choi gebraten mit Knoblauch","desc":"Frischer Pak Choi kurz gebraten im heißen Wok mit aromatischem Knoblauch."},"ja":{"name":"青梗菜（チンゲンサイ）のにんにく炒め","desc":"新鮮なチンゲン菜のみずみずしさとニンニクの香ばしさがマッチ。"},"ko":{"name":"청경채 마늘 볶음","desc":"싱싱한 청경채 본연의 아삭함과 마늘 향이 일품인 채소 볶음."},"fr":{"name":"Pak Choï Poêlé à l’Ail","desc":"Jeunes pousses de pak choï saisies au wok à l’ail parfumé."}},"30":{"ru":{"name":"Водяной шпинат с чесноком (Рау Муонг)","desc":"Знаменитый вьетнамский водяной шпинат вок с чесноком."},"de":{"name":"Wasserspinat mit Knoblauch (Rau Muong)","desc":"Der vietnamesische Klassiker: Knackiger Wasserspinat heiß mit Knoblauch gebraten."},"ja":{"name":"空心菜のにんにく炒め（ラウムオン）","desc":"ベトナム定番中の定番！シャキシャキの空心菜にニンニクが香る必須メニュー。"},"ko":{"name":"모닝글로리(공심채) 마늘 볶음","desc":"베트남 여행 필수 주문 메뉴! 아삭한 모닝글로리와 마늘의 감칠맛."},"fr":{"name":"Liserons d’Eau Sautés à l’Ail (Rau Muống)","desc":"Le légume incontournable du Vietnam, croquant et généreusement aillé."}},"31":{"ru":{"name":"Отварной водяной шпинат","desc":"Свежий водяной шпинат на пару, подается с соусом на выбор."},"de":{"name":"Gekochter Wasserspinat","desc":"Leicht gekochter zarter Wasserspinat, serviert mit traditionellem Dip."},"ja":{"name":"茹で空心菜","desc":"さっと茹で上げた空心菜を特製ダレにつけて味わうヘルシーな一品。"},"ko":{"name":"데친 모닝글로리 (공심채 숙채)","desc":"부드럽게 데쳐내어 담백하고 깔끔하게 즐기는 웰빙 채소 요리."},"fr":{"name":"Liserons d’Eau Bouillis","desc":"Liserons d’eau tendres juste blanchis, servis avec sauce d’accompagnement."}},"32":{"ru":{"name":"Отварное овощное ассорти","desc":"Морковь, брокколи, кабачки на пару со свежим вкусом."},"de":{"name":"Gemischtes gedämpftes Gemüse","desc":"Bunte Auswahl an saisonalem Gemüse frisch gedämpft."},"ja":{"name":"季節の温野菜盛り合わせ","desc":"ニンジン、ブロッコリーなど彩り豊かな蒸し野菜のヘルシープレート。"},"ko":{"name":"모듬 데친 야채","desc":"브로콜리, 당근 등 다양한 제철 채소를 신선하게 데쳐낸 모듬 플레이트."},"fr":{"name":"Panier de Légumes Vapeur Croquants","desc":"Sélection de légumes du marché cuits doucement à la vapeur."}},"33":{"ru":{"name":"Свежий зеленый салат","desc":"Огурцы, помидоры, листья салата с легкой заправкой."},"de":{"name":"Frischer gemischter Salat","desc":"Knackiger Salat mit Gurken, Tomaten und Limetten-Vinaigrette."},"ja":{"name":"フレッシュミックスサラダ","desc":"新鮮なトマト、キュウリ、レタスを爽やかなドレッシングで。"},"ko":{"name":"신선한 그린 샐러드","desc":"아삭한 토마토, 오이, 잎채소에 상큼한 드레싱을 곁들인 샐러드."},"fr":{"name":"Salade Fraîche Composée","desc":"Tomates fraîches, concombres et jeunes pousses à la vinaigrette légère."}},"34":{"ru":{"name":"Горячий вьетнамский кофе","desc":"Крепкий традиционный кофе капельного заваривания."},"de":{"name":"Heißer vietnamesischer Kaffee","desc":"Kräftiger schwarzer Filterkaffee frisch gebrüht."},"ja":{"name":"ホットベトナムコーヒー","desc":"フィルターから丁寧にドリップした香りとコクが深いホットコーヒー。"},"ko":{"name":"따뜻한 베트남 커피","desc":"베트남 전통 핀 필터로 진하게 우려낸 따뜻한 블랙커피."},"fr":{"name":"Café Chaud Traditionnel Vietnamien","desc":"Café noir corsé servi chaud, extrait lentement au filtre traditionnel phin."}},"35":{"ru":{"name":"Горячий кофе со сгущенным молоком","desc":"Ароматный кофе со сладкой сгущенкой."},"de":{"name":"Heißer Kaffee mit Kondensmilch","desc":"Klassischer vietnamesischer Heißkaffee mit süßer Kondensmilch."},"ja":{"name":"ホット練乳コーヒー","desc":"濃厚なコーヒーと甘い練乳が溶け合う心温まるホットドリンク。"},"ko":{"name":"따뜻한 연유 커피","desc":"달콤한 연유와 진한 커피가 어우러져 부드러운 따뜻한 커피."},"fr":{"name":"Café Chaud au Lait Concentré","desc":"Café noir chaud marié à la douceur du lait concentré sucré."}},"36":{"ru":{"name":"Черный кофе со льдом","desc":"Освежающий крепкий черный кофе со льдом."},"de":{"name":"Schwarzer Eiskaffee","desc":"Kräftiger vietnamesischer Eiskaffee auf Eiswürfeln serviert."},"ja":{"name":"アイスブラックコーヒー","desc":"氷でキリッと冷やした深煎りブラックコーヒー。"},"ko":{"name":"아이스 블랙 커피 (카페덴다)","desc":"시원한 얼음과 함께 즐기는 진하고 깔끔한 블랙커피."},"fr":{"name":"Café Noir Glacé","desc":"Café noir intense servi sur lit de glaçons."}},"37":{"ru":{"name":"Кофе со сгущенным молоком и льдом (Ка-фе суа да)","desc":"Легендарный вьетнамский холодный кофе со сгущенным молоком."},"de":{"name":"Vietnamesischer Eiskaffee mit Kondensmilch (Ca Phe Sua Da)","desc":"Der berühmte Ca Phe Sua Da – kräftig, cremig und eiskalt."},"ja":{"name":"アイス練乳コーヒー（カフェスアダー）","desc":"ベトナム名物！深い苦味と練乳の甘さが絶妙にマッチした人気No.1ドリンク。"},"ko":{"name":"베트남 연유 아이스커피 (카페스어다)","desc":"베트남 여행에서 반드시 맛봐야 할 달콤 쌉싸름한 시그니처 아이스커피."},"fr":{"name":"Café Glacé au Lait Concentré (Cà Phê Sữa Đá)","desc":"Le mythique café glacé vietnamien crémeux et parfumé."}},"38":{"ru":{"name":"Кокосовый кофе со льдом","desc":"Холодный кофе с кремовым кокосовым смузи."},"de":{"name":"Geeister Kokosnuss-Kaffee","desc":"Starker Espresso serviert auf cremigem Kokosnusseis."},"ja":{"name":"ココナッツアイスコーヒー","desc":"シャリシャリの冷たいココナッツフラッペとエスプレッソの贅沢な出会い。"},"ko":{"name":"코코넛 커피 스무디","desc":"고소한 코코넛 슬러시에 진한 에스프레소를 더한 인기 음료."},"fr":{"name":"Café Glacé à la Crème de Coco","desc":"Café vietnamien versé sur une crème de coco glacée veloutée."}},"39":{"ru":{"name":"Манговый смузи","desc":"Свежий смузи из спелого желтого манго."},"de":{"name":"Mango Smoothie","desc":"Frisch gemixter Smoothie aus süßer, sonnengereifter Mango."},"ja":{"name":"マンゴースムージー","desc":"完熟マンゴーの果肉を贅沢に使用した濃厚でトロピカルなスムージー。"},"ko":{"name":"생 망고 스무디","desc":"달콤한 망고를 듬뿍 넣어 부드럽고 시원하게 갈아낸 리얼 과일 스무디."},"fr":{"name":"Smoothie à la Mangue","desc":"Mangues fraîches locales mixées avec glace, onctueux et parfumé."}},"40":{"ru":{"name":"Смузи из маракуйи","desc":"Освежающий смузи из свежей сочной маракуйи."},"de":{"name":"Passionsfrucht Smoothie","desc":"Spritzig-fruchtiger Smoothie aus frischer Maracuja."},"ja":{"name":"パッションフルーツスムージー","desc":"南国らしい華やかな香りとすっきり爽快な酸味が楽しめるスムージー。"},"ko":{"name":"패션후르츠 스무디","desc":"상큼하고 톡 쏘는 열대 패션후르츠를 갈아 만든 비타민 가득 스무디."},"fr":{"name":"Smoothie Fruit de la Passion","desc":"Smoothie acidulé et rafraîchissant au vrai fruit de la passion."}},"41":{"ru":{"name":"Банановый смузи","desc":"Густой сливочный смузи из спелых бананов."},"de":{"name":"Bananen Smoothie","desc":"Cremiger Smoothie aus süßen Insel-Bananen."},"ja":{"name":"バナナスムージー","desc":"自然な甘みたっぷりの完熟バナナで作る濃厚でまろやかなスムージー。"},"ko":{"name":"바나나 스무디","desc":"달콤하고 부드러운 바나나를 갈아 만든 든든한 쉐이크."},"fr":{"name":"Smoothie Banane","desc":"Smoothie doux et nourrissant à la banane fraîche."}},"42":{"ru":{"name":"Кокосовый смузи","desc":"Нежный смузи из мякоти и молока молодого кокоса."},"de":{"name":"Kokosnuss Smoothie","desc":"Erfrischend cremiger Smoothie aus frischem Kokosnussfleisch."},"ja":{"name":"ココナッツスムージー","desc":"採れたてヤシの実の果肉とミルクをブレンドした優しい甘さのスムージー。"},"ko":{"name":"코코넛 스무디","desc":"신선한 코코넛 과육과 밀크를 블렌딩하여 고소하고 시원한 스무디."},"fr":{"name":"Smoothie à la Noix de Coco","desc":"Crémeux et rafraîchissant, préparé à partir de chair de coco fraîche."}},"43":{"ru":{"name":"Арбузный сок","desc":"Свежевыжатый сок из спелого арбуза."},"de":{"name":"Frischer Wassermelonensaft","desc":"100% frisch gepresster Saft aus süßer Wassermelone."},"ja":{"name":"スイカ生搾りジュース","desc":"完熟スイカをその場で搾った果汁100%の爽快ジュース。"},"ko":{"name":"생 수박 주스","desc":"달콤하고 시원한 수박을 그대로 착즙한 갈증 해소 주스."},"fr":{"name":"Jus de Pastèque Frais","desc":"Pur jus de pastèque pressé à la minute, très désaltérant."}},"44":{"ru":{"name":"Морковный сок","desc":"Свежевыжатый полезный сок из моркови."},"de":{"name":"Frischer Karottensaft","desc":"Vitalisierender, frisch gepresster Karottensaft."},"ja":{"name":"人参生搾りジュース","desc":"新鮮なニンジンの自然な甘みを生かした健康フレッシュジュース。"},"ko":{"name":"생 당근 주스","desc":"신선한 당근을 착즙하여 달콤하고 건강한 생과채 주스."},"fr":{"name":"Jus de Carotte Pressé","desc":"Jus de carottes fraîches pressées minute, riche en vitamines."}},"45":{"ru":{"name":"Лимонный сок со льдом","desc":"Освежающий сок свежего лайма со льдом."},"de":{"name":"Frischer Limettensaft","desc":"Kühle Limonade aus frisch gepressten Limetten."},"ja":{"name":"フレッシュレモンジュース","desc":"生搾りレモン（ライム）のフレッシュな酸味が心地よい冷たいジュース。"},"ko":{"name":"생 레몬(라임) 주스","desc":"신선한 생 라임을 짜 넣어 상큼하고 시원한 에이드."},"fr":{"name":"Citronnade Fraîche Maison","desc":"Jus de citron vert pressé avec glace et touche de sucre."}},"46":{"ru":{"name":"Чай с кумкватом (каламанси)","desc":"Освежающий чай с соком цитрусового кумквата."},"de":{"name":"Kumquat-Eistee (Calamansi)","desc":"Erfrischender Tee mit spritzigem Calamansi-Zitrusfruchtsaft."},"ja":{"name":"カラマンシーアイスティー（金柑茶）","desc":"柑橘カラマンシーの甘酸っぱい香りが広がるさっぱりアイスティー。"},"ko":{"name":"칼라만시(금귤) 아이스티","desc":"비타민C가 풍부한 칼라만시 원액을 블렌딩한 상큼한 티 음료."},"fr":{"name":"Thé Glacé au Calamansi (Kumquat)","desc":"Thé glacé parfumé au jus de calamansi acidulé et désaltérant."}},"47":{"ru":{"name":"Свежий зеленый кокос","desc":"Целый охлажденный кокос с трубочкой."},"de":{"name":"Frische junge Kokosnuss","desc":"Ganze gekühlte Trinkkokosnuss mit natürlichem Wasser."},"ja":{"name":"まるごと生ココナッツ","desc":"ヤシの実を丸ごと冷やした、天然の甘さとミネラルたっぷりのドリンク。"},"ko":{"name":"통 생 코코넛","desc":"푸꾸옥에서 갓 딴 시원한 천연 코코넛을 통째로 즐기는 순수 자연 주스."},"fr":{"name":"Noix de Coco Verte Entière","desc":"Noix de coco fraîche servie entière avec sa paille."}},"48":{"ru":{"name":"Апельсиновый сок","desc":"Свежевыжатый сок из спелых апельсинов."},"de":{"name":"Frischer Orangensaft","desc":"100% frisch gepresster Saft aus sonnigen Orangen."},"ja":{"name":"生搾りオレンジジュース","desc":"もぎたてオレンジを贅沢に搾ったフレッシュ果汁100%ジュース。"},"ko":{"name":"생 오렌지 주스","desc":"과육이 살아있는 신선한 오렌지를 그대로 갓 짠 생과일주스."},"fr":{"name":"Jus d’Orange Fraîchement Pressé","desc":"Pur jus d’oranges fraîches pressées à la commande."}},"49":{"ru":{"name":"Ананасовый сок","desc":"Свежевыжатый сок из фукуокского ананаса."},"de":{"name":"Frischer Ananassaft","desc":"Fruchtig-süßer Saft aus frischer Insel-Ananas."},"ja":{"name":"生搾りパイナップルジュース","desc":"ジューシーなパイナップルを丸ごと搾った南国らしさ満点のジュース。"},"ko":{"name":"생 파인애플 주스","desc":"당도 높은 파인애플을 착즙하여 달콤하고 청량한 열대 과일 주스."},"fr":{"name":"Jus d’Ananas Pressé","desc":"Jus d’ananas frais de l’île, doux et acidulé."}},"50":{"ru":{"name":"Пиво Сайгон Премиум (Красное)","desc":"Бутылочное светлое вьетнамское пиво Saigon Export."},"de":{"name":"Bier Saigon Premium (Rot)","desc":"Klassisches vietnamesisches Lagerbier in der Flasche."},"ja":{"name":"サイゴンプレミアムビール（赤ラベル）","desc":"ベトナムの伝統的なキレ味鋭い本格ラガービール。"},"ko":{"name":"사이공 프리미엄 맥주 (레드)","desc":"풍부한 바디감과 시원한 탄산이 매력적인 베트남 클래식 맥주."},"fr":{"name":"Bière Saigon Premium (Rouge)","desc":"Bière blonde vietnamienne traditionnelle servie fraîche."}},"51":{"ru":{"name":"Пиво Сайгон Спешл (Зеленое)","desc":"Охлажденное пиво из 100% солода Saigon Special."},"de":{"name":"Bier Saigon Special (Grün)","desc":"Premium-Lager aus 100% Gerstenmalz, extra erfrischend."},"ja":{"name":"サイゴンスペシャルビール（緑ラベル）","desc":"100%麦芽モルトで醸造された上質なプレミアムラガー。"},"ko":{"name":"사이공 스페셜 맥주 (그린)","desc":"100% 보리 맥아로 빚어 깊고 깔끔한 풍미의 대표 맥주."},"fr":{"name":"Bière Saigon Special (Verte)","desc":"Bière de malt pur à la robe dorée et amertume fine."}},"52":{"ru":{"name":"Пиво Бивина (местное пиво Фукуока)","desc":"Легкое местное островное пиво Bivina, идеально для пляжа."},"de":{"name":"Bivina Bier (Inselbier Phu Quoc)","desc":"Das typische Inselbier von Phu Quoc – leicht und süffig am Strand."},"ja":{"name":"ビビナビール（フーコック地ビール）","desc":"フーコック島民に愛される海辺にぴったりなすっきりライトビール。"},"ko":{"name":"비비나 맥주 (푸꾸옥 로컬 맥주)","desc":"푸꾸옥 섬을 대표하는 시원하고 가벼운 목넘김의 로컬 맥주."},"fr":{"name":"Bière Bivina (Bière Locale de Phu Quoc)","desc":"Bière insulaire emblématique de Phu Quoc, idéale en bord de mer."}},"53":{"ru":{"name":"Кока-Кола","desc":"Охлажденная банка Coca-Cola со льдом."},"de":{"name":"Coca Cola","desc":"Eiskalte Coca-Cola serviert mit Eis."},"ja":{"name":"コカ・コーラ","desc":"氷入りの冷たいコカ・コーラ。"},"ko":{"name":"코카콜라","desc":"얼음과 함께 서빙되는 시원한 코카콜라 캔."},"fr":{"name":"Coca-Cola","desc":"Canette servie avec verre à glaçons."}},"54":{"ru":{"name":"7Up","desc":"Охлажденный газированный напиток 7Up со льдом."},"de":{"name":"7Up","desc":"Erfrischende Zitronen-Limonade 7Up."},"ja":{"name":"セブンアップ（7Up）","desc":"柑橘フレーバーの爽快ソーダ。"},"ko":{"name":"세븐업 (7Up)","desc":"레몬라임 향의 청량한 탄산음료."},"fr":{"name":"7Up","desc":"Boisson gazeuse citron-lime servie sur glace."}},"55":{"ru":{"name":"Содовая (Schweppes)","desc":"Охлажденная газированная содовая Schweppes со льдом."},"de":{"name":"Soda Wasser (Schweppes)","desc":"Prickelndes Sodawasser auf Eis."},"ja":{"name":"シュウェップス・ソーダ","desc":"キリッとした強炭酸プレーンソーダ。"},"ko":{"name":"슈웹스 소다","desc":"깔끔하고 톡 쏘는 플레인 탄산수."},"fr":{"name":"Eau de Seltz (Soda Schweppes)","desc":"Eau pétillante pure sur glace."}},"56":{"ru":{"name":"Тоник (Schweppes)","desc":"Тонизирующая вода Schweppes с легкой горчинкой."},"de":{"name":"Tonic Water (Schweppes)","desc":"Klassisches Tonic Water mit feiner Bitternote."},"ja":{"name":"シュウェップス・トニック","desc":"心地よい苦味と爽快感のトニックウォーター。"},"ko":{"name":"슈웹스 토닉워터","desc":"은은한 쌉싸름함이 매력적인 프리미엄 토닉."},"fr":{"name":"Tonic Water Schweppes","desc":"Tonic rafraîchissant aux notes douces et amères."}},"57":{"ru":{"name":"Питьевая вода в бутылке","desc":"Очищенная бутилированная вода 500мл."},"de":{"name":"Stilles Wasser Flasche","desc":"Gekühltes stilles Trinkwasser 500ml."},"ja":{"name":"ボトルミネラルウォーター","desc":"冷えた安心のボトル入りピュアウォーター。"},"ko":{"name":"생수 (미네랄 워터)","desc":"시원하게 냉장된 500ml 생수 한 병."},"fr":{"name":"Bouteille d’Eau Minérale","desc":"Bouteille d’eau pure servie fraîche."}},"58":{"ru":{"name":"Коктейль Мохито","desc":"Классический освежающий коктейль с белым ромом, мятой, лаймом и содовой."},"de":{"name":"Mojito Cocktail","desc":"Klassiker mit weißem Rum, frischer Minze, Limette, Rohrzucker und Soda."},"ja":{"name":"モヒート（カクテル）","desc":"ホワイトラムに摘みたてミントとライムが弾ける爽快クラシックカクテル。"},"ko":{"name":"모히또 칵테일","desc":"화이트 럼과 생 민트잎, 라임 과즙이 상쾌하게 어우러진 클래식 칵테일."},"fr":{"name":"Cocktail Mojito Classique","desc":"Rhum blanc, menthe fraîche froissée, jus de lime et eau gazeuse."}},"59":{"ru":{"name":"Коктейль Маргарита","desc":"Текила, апельсиновый ликер, свежий сок лайма и морская соль по краю бокала."},"de":{"name":"Margarita Cocktail","desc":"Feine Tequila, Cointreau, frischer Limettensaft mit feinem Meersalzrand."},"ja":{"name":"マルガリータ（カクテル）","desc":"テキーラとライム果汁に塩のスノースタイルが美しい伝統カクテル。"},"ko":{"name":"마가리타 칵테일","desc":"데킬라와 오렌지 리큐어, 라임의 조화에 글라스 테두리 소금이 어우러진 칵테일."},"fr":{"name":"Cocktail Margarita","desc":"Tequila, triple sec, jus de lime frais et bord du verre givré au sel de mer."}},"60":{"ru":{"name":"Коктейль Пина Колада","desc":"Тропический коктейль с белым ромом, кокосовыми сливками и свежим ананасом."},"de":{"name":"Piña Colada Cocktail","desc":"Weißer Rum cremig gemixt mit Kokosmilch und süßem Ananassaft."},"ja":{"name":"ピニャコラーダ（カクテル）","desc":"ラム酒に濃厚なココナッツミルクとパイナップルをシェイクした南国カクテル。"},"ko":{"name":"피나콜라다 칵테일","desc":"화이트 럼에 달콤한 파인애플과 고소한 코코넛 크림이 어우러진 휴양지 칵테일."},"fr":{"name":"Cocktail Piña Colada","desc":"Rhum blanc, crème de coco onctueuse et jus d’ananas frais glacé."}},"61":{"ru":{"name":"Джин-тоник","desc":"Лондонский сухой джин с тоником Schweppes и ломтиком свежего лайма."},"de":{"name":"Gin Tonic","desc":"London Dry Gin mit gekühltem Schweppes Tonic und frischer Limettenscheibe."},"ja":{"name":"ジントニック","desc":"ボタニカル香るジンと冷たいトニックウォーター、生ライムの洗練された一杯。"},"ko":{"name":"진 토닉","desc":"향긋한 진과 시원한 토닉워터에 라임 슬라이스를 띄운 깔끔한 칵테일."},"fr":{"name":"Gin & Tonic Frais","desc":"London Dry Gin de qualité, tonic frais et rondelle de citron vert."}},"62":{"ru":{"name":"Кокос с ромом (фирменный)","desc":"Целый свежий кокос с порцией рома — лучший напиток для заката на пляже."},"de":{"name":"Kokosnuss mit Rum (Signature)","desc":"Ganze frische Insel-Kokosnuss verfeinert mit feinem Schuss Rum."},"ja":{"name":"生ココナッツ・ラム（名物カクテル）","desc":"まるごとヤシの実に上質なラム酒を注いだサンセットタイムの名物ドリンク。"},"ko":{"name":"통 코코넛 럼 칵테일 (시그니처)","desc":"신선한 생 코코넛에 프리미엄 럼을 부어 바닷가 노을을 보며 마시는 시그니처."},"fr":{"name":"Noix de Coco au Rhum (Signature)","desc":"Noix de coco entière fraîche servie avec une dose de rhum ambré au coucher du soleil."}},"63":{"ru":{"name":"Виски с кокосом и кофе","desc":"Авторский коктейль: шотландский виски, традиционный кофе и нежные кокосовые сливки."},"de":{"name":"Whisky Kokos-Kaffee Kreation","desc":"Kreativer Cocktail aus edlem Whisky, Tropfkaffee und geeister Kokoscreme."},"ja":{"name":"ウイスキー・ココナッツ・コーヒー","desc":"芳醇なウイスキーとベトナム珈琲、まろやかなココナッツミルクの独創的カクテル。"},"ko":{"name":"위스키 코코넛 커피 칵테일","desc":"위스키의 깊은 향과 진한 베트남 커피, 달콤한 코코넛 크림의 완벽한 하모니."},"fr":{"name":"Création Whisky Coco & Café","desc":"Cocktail signature mariant whisky de caractère, café vietnamien et crème de coco."}},"64":{"ru":{"name":"Вино Далат (бокал)","desc":"Бокал традиционного вьетнамского вина Далат (красное или белое на выбор)."},"de":{"name":"Dalat Wein (Glas)","desc":"Ein Glas vietnamesischer Qualitätswein aus Da Lat (Rot oder Weiß)."},"ja":{"name":"ダラットワイン（グラス）","desc":"ベトナム高冷地ダラット産ワイン（赤または白）をグラスで。"},"ko":{"name":"달랏 와인 (글라스)","desc":"베트남 고원도시 달랏의 특산 와인 (레드 또는 화이트 선택 잔 와인)."},"fr":{"name":"Vin de Da Lat (Au Verre)","desc":"Verre de vin des hauts plateaux de Da Lat (au choix rouge ou blanc)."}},"65":{"ru":{"name":"Вино Далат (бутылка 750мл)","desc":"Бутылка вина Далат (красное или белое) в ведерке со льдом."},"de":{"name":"Dalat Wein (Flasche 750ml)","desc":"Flasche Dalat Wein (Rot oder Weiß) serviert im eleganten Eiskühler."},"ja":{"name":"ダラットワイン（ボトル 750ml）","desc":"ダラット産ワインのフルボトル（赤または白）をワインクーラーでご提供。"},"ko":{"name":"달랏 와인 (보틀 750ml)","desc":"달랏 와인 1병 (레드 또는 화이트)을 아이스 버킷과 함께 서빙."},"fr":{"name":"Bouteille de Vin de Da Lat (750ml)","desc":"Bouteille entière de vin de Da Lat servie au seau à glace."}},"66":{"ru":{"name":"Чилийское вино G7 Reserva (бокал)","desc":"Бокал импортного чилийского вина G7 с нотами спелых ягод и дуба."},"de":{"name":"G7 Chile Wein (Glas)","desc":"Ein Glas chilenischer Premiumwein G7 Reserva mit Beeren- und Eichennoten."},"ja":{"name":"チリ産 G7 ワイン（グラス）","desc":"熟した果実味と樽香が心地よいチリ産高品質ワインをグラスで。"},"ko":{"name":"칠레산 G7 리제르바 와인 (글라스)","desc":"풍부한 과일 향과 오크 풍미가 일품인 칠레산 고급 와인 글라스."},"fr":{"name":"Vin Chilien G7 Reserva (Au Verre)","desc":"Verre de vin chilien réputé G7 Reserva aux arômes de fruits mûrs."}},"67":{"ru":{"name":"Чилийское вино G7 Reserva (бутылка 750мл)","desc":"Бутылка премиального чилийского вина G7 в ведерке со льдом."},"de":{"name":"G7 Chile Wein (Flasche 750ml)","desc":"Flasche chilenischer G7 Wein serviert im professionellen Weinkühler."},"ja":{"name":"チリ産 G7 ワイン（ボトル 750ml）","desc":"チリ産厳選ワインG7フルボトルをアイスバケットとともに。"},"ko":{"name":"칠레산 G7 리제르바 와인 (보틀 750ml)","desc":"칠레산 고급 와인 G7 1병을 전용 쿨러에 정갈하게 서빙."},"fr":{"name":"Bouteille de Vin Chilien G7 (750ml)","desc":"Bouteille entière de G7 chilien servie dans un seau à glace."}}};

    const BAMBOO_GALLERY_I18N = {"gal-1":{"vi":{"tag":"🎋 Mặt Tiền & Kiến Trúc Tre Bamboo","title":"Mặt tiền & Không gian kiến trúc tre đặc trưng tại Dinh Bà, Ông Lang","desc":"Nhận diện đúng nhà hàng Bamboo với mái tre tự nhiên và dàn đèn lồng ấm áp ngay đường xuống biển Dinh Bà – Ông Lang."},"en":{"tag":"🎋 Bamboo Architecture & Facade","title":"Official Bamboo Restaurant Facade at Dinh Ba, Ong Lang","desc":"Look for our warm natural bamboo architecture and glowing lanterns on Dinh Ba – Ong Lang Beach road."},"ru":{"tag":"🎋 Архитектура из бамбука и фасад","title":"Фасад ресторана Bamboo в Динь Ба, пляж Онг Ланг","desc":"Найдите наш уютный ресторан из натурального бамбука с теплыми фонарями на дороге к пляжу Онг Ланг."},"de":{"tag":"🎋 Bambus-Architektur & Fassade","title":"Bamboo Restaurant Fassade in Dinh Ba, Ong Lang Beach","desc":"Erkennen Sie unser Restaurant an der natürlichen Bambusarchitektur und den warmen Laternen am Weg zum Ong Lang Strand."},"ja":{"tag":"🎋 竹の建築美＆レストラン外観","title":"オンランビーチ・ディンバ通りのBambooレストラン外観","desc":"オンランビーチへ続く道沿い、温もりある自然な竹の屋根と提灯の灯りが目印です。"},"ko":{"tag":"🎋 대나무 건축 & 레스토랑 외관","title":"옹랑 비치 딘바 로드의 Bamboo 레스토랑 정면 외관","desc":"옹랑 비치 해변 길목에서 따뜻한 대나무 지붕과 감성적인 랜턴 불빛을 찾아오세요."},"fr":{"tag":"🎋 Architecture en bambou & Façade","title":"Façade officielle du restaurant Bamboo à Dinh Ba, plage d’Ong Lang","desc":"Repérez notre architecture chaleureuse en bambou naturel et nos lanternes sur la route de la plage d’Ong Lang."},"zh":{"tag":"🎋 竹艺建筑美学与餐厅门头","title":"富国岛翁浪海滩 Dinh Ba 官方 Bamboo 餐厅门头","desc":"沿着通往翁浪海滩的小路，即可看到标志性的天然竹檐与温馨灯笼。"}},"gal-2":{"vi":{"tag":"🏮 Khu Nhà Tre & Đèn Lồng (Bàn 01 – 10)","title":"Không gian Nhà Tre & Đèn Lồng ấm cúng (Bàn 01 – 10)","desc":"Không gian trong nhà thoáng mát dưới mái tre truyền thống, phù hợp cho gia đình và những bữa tối thân mật."},"en":{"tag":"🏮 Indoor Bamboo & Lantern Hall","title":"Cozy Indoor Bamboo Dining Hall (Tables 01 – 10)","desc":"Spacious, airy bamboo-roofed dining room with warm lantern lighting—ideal for families and groups."},"ru":{"tag":"🏮 Крытый бамбуковый зал с фонарями (Столы 01 – 10)","title":"Уютный крытый бамбуковый зал (Столы 01 – 10)","desc":"Просторный зал под бамбуковой крышей с теплым светом фонарей — идеально для семей и дружных компаний."},"de":{"tag":"🏮 Überdachte Bambus- & Laternensaal (Tische 01 – 10)","title":"Gemütlicher Bambus-Speisesaal (Tische 01 – 10)","desc":"Luftiger Raum mit traditionellem Bambusdach und stimmungsvoller Laternenbeleuchtung – perfekt für Familien und Paare."},"ja":{"tag":"🏮 竹と提灯の屋内ダイニングホール（テーブル01～10）","title":"温もり溢れる屋内竹造りホール（テーブル01～10）","desc":"風通しの良い竹葺き屋根と情緒ある提灯の灯り。ご家族やグループでのディナーに最適です。"},"ko":{"tag":"🏮 실내 대나무 & 랜턴 홀 (테이블 01 – 10)","title":"아늑한 실내 대나무 다이닝 홀 (테이블 01 – 10)","desc":"자연 대나무 지붕과 은은한 랜턴 조명이 어우러진 넓고 쾌적한 실내 공간으로, 가족 및 단체 식사에 이상적입니다."},"fr":{"tag":"🏮 Salle intérieure en bambou & lanternes (Tables 01 – 10)","title":"Salle de restaurant chaleureuse en bambou (Tables 01 – 10)","desc":"Espace aéré sous toit en bambou traditionnel éclairé par des lanternes, parfait pour les familles et dîners intimes."},"zh":{"tag":"🏮 室内竹艺与灯笼大厅（桌号 01 – 10）","title":"温馨惬意的室内竹屋用餐区（桌号 01 – 10）","desc":"宽敞通风的天然竹质屋顶搭配暖色灯笼，非常适合家庭聚餐与亲密晚宴。"}},"gal-3":{"vi":{"tag":"🏖️ Khu Bãi Cát Ngoài Trời (Bàn 11 – 30)","title":"Khu bàn ăn ngoài trời bên gió biển Ông Lang (Bàn 11 – 30)","desc":"Thưởng thức hải sản nướng củi và bia lạnh dưới ánh đèn dây lung linh cùng gió biển Ông Lang."},"en":{"tag":"🏖️ Beachside Sand Dining Area","title":"Open-Air Ong Lang Beachside Area (Tables 11 – 30)","desc":"Enjoy sunset cocktails, ice-cold beer, and woodfire grilled seafood under string lights in the ocean breeze."},"ru":{"tag":"🏖️ Столы на пляжном песке (Столы 11 – 30)","title":"Зона на открытом воздухе у пляжа Онг Ланг (Столы 11 – 30)","desc":"Коктейли на закате, ледяное пиво и морепродукты на дровах под гирляндами огней и морским бризом."},"de":{"tag":"🏖️ Strand- & Sandbereich (Tische 11 – 30)","title":"Open-Air Strandbereich am Ong Lang Beach (Tische 11 – 30)","desc":"Genießen Sie Cocktails zum Sonnenuntergang, kühles Bier und gegrillte Meeresfrüchte im sanften Meereswind."},"ja":{"tag":"🏖️ ビーチサイド砂浜エリア（テーブル11～30）","title":"オンランビーチの潮風香る屋外オープンエア席（テーブル11～30）","desc":"美しい夕日、イルミネーション、心地よい潮風を感じながら、炭火焼き海鮮と冷たいビールをお楽しみください。"},"ko":{"tag":"🏖️ 비치사이드 모래사장 야외석 (테이블 11 – 30)","title":"옹랑 비치 야외 오션브리즈 다이닝 (테이블 11 – 30)","desc":"선셋 칵테일, 시원한 맥주, 장작불 해산물 구이를 바닷바람과 로맨틱한 스트링 조명 아래서 만끽하세요."},"fr":{"tag":"🏖️ Espace plage & sable en plein air (Tables 11 – 30)","title":"Terrasse les pieds dans le sable à Ong Lang (Tables 11 – 30)","desc":"Savourez vos cocktails au coucher du soleil, bières fraîches et fruits de mer au feu de bois sous les guirlandes et la brise marine."},"zh":{"tag":"🏖️ 沙滩户外日落海风区（桌号 11 – 30）","title":"翁浪海滩露天用餐区（桌号 11 – 30）","desc":"在浪漫彩灯与轻柔海风中，一边欣赏富国岛日落，一边享用柴火烤海鲜与冰镇啤酒。"}},"gal-4":{"vi":{"tag":"🔥 Bếp Nướng Củi Hải Sản Tươi Sống","title":"Cá Hồng Biển Phú Quốc Nướng Củi Thơm Lừng","desc":"Cá hồng đánh bắt trong ngày tại vùng biển Phú Quốc, nướng trực tiếp trên bếp củi giữ trọn vị ngọt tự nhiên."},"en":{"tag":"🔥 Woodfire Seafood Grill","title":"Signature Woodfire Grilled Red Snapper","desc":"Fresh daily-caught Phu Quoc sea snapper grilled over natural woodfire for smoky, juicy perfection."},"ru":{"tag":"🔥 Гриль из морепродуктов на дровах","title":"Фирменный красный люциан на дровах","desc":"Свежайший улов с острова Фукуок, приготовленный на открытом огне с сочным ароматом дымка."},"de":{"tag":"🔥 Holzfeuer-Meeresfrüchte-Grill","title":"Phu Quoc Roter Schnapper vom Holzfeuer","desc":"Fangfrischer Schnapper, über natürlichem Holzfeuer saftig und zart gegrillt."},"ja":{"tag":"🔥 薪火・炭火シーフードグリル","title":"名物 フーコック産フエダイの薪火グリル","desc":"フーコックの海で獲れた新鮮なフエダイを天然の薪火で香ばしくジューシーに焼き上げます。"},"ko":{"tag":"🔥 참나무 장작 해산물 그릴","title":"시그니처 푸꾸옥 붉은 돔 장작구이","desc":"푸꾸옥 바다에서 당일 어획한 신선한 도미를 참나무 숯불에 구워 불향과 육즙이 일품입니다."},"fr":{"tag":"🔥 Grillade de fruits de mer au feu de bois","title":"Vivaneau rouge grillé au feu de bois","desc":"Vivaneau fraîchement pêché à Phu Quoc, grillé au feu de bois naturel pour une chair tendre et parfumée."},"zh":{"tag":"🔥 原木柴火现烤海鲜","title":"招牌富国岛野生红鲷鱼柴火烤","desc":"精选富国岛当日捕捞新鲜红鲷鱼，原木柴火慢烤，锁住鲜甜肉汁与炭木清香。"}},"gal-5":{"vi":{"tag":"🦞 Hải Sản Đảo Ngọc Tuyển Chọn","title":"Tôm Sú Biển Nướng Bơ Tỏi & Muối Tiêu Chanh","desc":"Tôm sú biển tươi chắc thịt nướng bơ tỏi thơm ngậy, chấm muối ớt xanh Phú Quốc."},"en":{"tag":"🦞 Daily Island Catch","title":"Phu Quoc Sea Prawns Grilled with Garlic Butter","desc":"Jumbo island prawns grilled with aromatic garlic herb butter, served with Phu Quoc green chili salt."},"ru":{"tag":"🦞 Свежий улов острова","title":"Креветки с острова Фукуок на гриле с чесночным маслом","desc":"Крупные морские креветки, запеченные с пряным чесночным маслом и фирменной солью с зеленым перцем."},"de":{"tag":"🦞 Frischer Inselfang","title":"Gegrillte Riesengarnelen mit Knoblauchbutter","desc":"Knackige Meeresgarnelen mit feiner Kräuter-Knoblauchbutter, serviert mit Phu Quoc Chili-Salz."},"ja":{"tag":"🦞 島獲れ新鮮シーフード","title":"フーコック産天然ブラックタイガーのガーリックバター焼き","desc":"肉厚でプリプリの大エビを芳醇なガーリックバターで焼き上げ、特製ライム塩コショウで。"},"ko":{"tag":"🦞 푸꾸옥 당일 산지 직송 해산물","title":"푸꾸옥 바다 왕새우 갈릭버터 구이","desc":"통통하고 쫄깃한 바다 새우에 고소한 갈릭 버터를 입혀 구워내어 특제 청양고추 소금과 함께 제공됩니다."},"fr":{"tag":"🦞 Pêche fraîche de l’île","title":"Grosses crevettes de Phu Quoc au beurre d’ail","desc":"Crevettes géantes de l’île grillées au beurre persillé à l’ail, accompagnées du sel au piment vert de Phu Quoc."},"zh":{"tag":"🦞 海岛严选鲜活海鲜","title":"富国岛大黑虎虾蒜蓉黄油烤","desc":"大只海虾紧实饱满，蒜香黄油炭烤至香气四溢，搭配富国岛特色青椒柠檬盐。"}},"gal-6":{"vi":{"tag":"🥢 Hương Vị Việt Truyền Thống","title":"Mực Tươi Phú Quốc Xào Chua Ngọt Đậm Đà","desc":"Mực ống đánh bắt đêm tươi giòn, xào cùng dứa, cà chua và sốt chua ngọt chuẩn vị Việt."},"en":{"tag":"🥢 Authentic Vietnamese Kitchen","title":"Wok-Tossed Sweet & Sour Phu Quoc Squid","desc":"Tender local squid wok-fried with fresh pineapple, tomatoes, and balanced Vietnamese sweet & sour sauce."},"ru":{"tag":"🥢 Традиционная вьетнамская кухня","title":"Кальмар по-вьетнамски в кисло-сладком соусе","desc":"Свежайший хрустящий кальмар вок с ананасом, томатами и гармоничным кисло-сладким соусом."},"de":{"tag":"🥢 Authentische vietnamesische Küche","title":"Phu Quoc Tintenfisch süß-sauer aus dem Wok","desc":"Zarter Inselfang-Tintenfisch im Wok geschwenkt mit Ananas, Tomaten und traditioneller Sauce."},"ja":{"tag":"🥢 本場ベトナム家庭料理の真髄","title":"フーコック産ヤリイカとパイナップルの甘酢炒め","desc":"夜釣り獲れたての新鮮で歯ごたえの良いイカを、完熟パインやトマトと甘酸っぱく炒めました。"},"ko":{"tag":"🥢 정통 베트남 요리","title":"푸꾸옥 신선한 오징어 새콤달콤 볶음","desc":"당일 밤잡이 싱싱한 한치를 파인애플, 토마토와 함께 웍에서 빠르게 볶아낸 베트남식 별미."},"fr":{"tag":"🥢 Cuisine vietnamienne authentique","title":"Calamars de Phu Quoc sautés aigre-doux","desc":"Calmars locaux tendres et croustillants sautés au wok avec ananas frais et sauce aigre-douce équilibrée."},"zh":{"tag":"🥢 地道越南风味炒菜","title":"富国岛鲜鱿鱼酸甜菠萝小炒","desc":"夜钓鲜脆鱿鱼筒搭配热带凤梨与番茄快火爆炒，酸甜开胃，地道越式风味。"}}};

    const BAMBOO_TAGS_I18N = {"⭐ Classic Starter":{"vi":"⭐ Khai vị truyền thống","en":"⭐ Classic Starter","ru":"⭐ Традиционная закуска","de":"⭐ Traditionelle Vorspeise","ja":"⭐ 伝統の前菜","ko":"⭐ 전통 에피타이저","fr":"⭐ Entrée traditionnelle","zh":"⭐ 经典传统开胃菜"},"🔥 Charcoal Grilled":{"vi":"🔥 Nướng than hoa","en":"🔥 Charcoal Grilled","ru":"🔥 На углях","de":"🔥 Über Holzkohle gegrillt","ja":"🔥 炭火焼き","ko":"🔥 숯불 직화구이","fr":"🔥 Grillé au charbon","zh":"🔥 炭火现烤"},"🧈 Butter Glazed":{"vi":"🧈 Thơm ngậy bơ tỏi","en":"🧈 Butter Glazed","ru":"🧈 С чесночным маслом","de":"🧈 In Knoblauchbutter","ja":"🧈 ガーリックバター風味","ko":"🧈 고소한 갈릭버터","fr":"🧈 Au beurre d’ail","zh":"🧈 浓香蒜蓉黄油"},"🐚 Island Scallops":{"vi":"🐚 Đặc sản biển đảo","en":"🐚 Island Scallops","ru":"🐚 Морские гребешки острова","de":"🐚 Frische Insel-Jakobsmuscheln","ja":"🐚 フーコック島産ホタテ貝","ko":"🐚 푸꾸옥 섬 가리비","fr":"🐚 Coquilles Saint-Jacques de l'île","zh":"🐚 海岛鲜活扇贝"},"🍟 Crispy Snack":{"vi":"🍟 Ăn chơi khai vị","en":"🍟 Crispy Snack","ru":"🍟 Хрустящая закуска","de":"🍟 Knuspriger Snack","ja":"🍟 サクサクおつまみ","ko":"🍟 바삭한 스낵","fr":"🍟 En-cas croustillant","zh":"🍟 酥脆开胃小食"},"🌽 Sweet & Buttery":{"vi":"🌽 Thơm ngọt bùi","en":"🌽 Sweet & Buttery","ru":"🌽 Сладкая с маслом","de":"🌽 Süß & buttrig","ja":"🌽 甘みとバターのコク","ko":"🌽 달콤 고소한 버터","fr":"🌽 Doux et beurré","zh":"🌽 香甜黄油爆炒"},"🔥 Fish Sauce Glazed":{"vi":"🔥 Sốt mắm Phú Quốc","en":"🔥 Fish Sauce Glazed","ru":"🔥 В соусе с рыбным соусом","de":"🔥 Mit Phu Quoc Fischsauce glasiert","ja":"🔥 フーコック特製魚醤ソース","ko":"🔥 푸꾸옥 피시소스 글레이즈","fr":"🔥 Nappé de sauce nuoc-mam","zh":"🔥 富国岛特级鱼露酱香"},"🍗 Extra Crispy":{"vi":"🍗 Giòn tan nóng hổi","en":"🍗 Extra Crispy","ru":"🍗 Экстра хрустящие","de":"🍗 Extra knusprig","ja":"🍗 熱々サクサク","ko":"🍗 겉바속촉 바삭함","fr":"🍗 Extra croustillant","zh":"🍗 酥脆多汁"},"🔥 Spicy Grilled":{"vi":"🔥 Hải sản bãi biển","en":"🔥 Spicy Grilled","ru":"🔥 Острый гриль","de":"🔥 Würzig gegrillt","ja":"🔥 ピリ辛炭火焼き","ko":"🔥 매콤한 숯불구이","fr":"🔥 Grillé et épicé","zh":"🔥 香辣炭火烤"},"🥢 Steamed Fresh":{"vi":"🥢 Giòn ngọt tự nhiên","en":"🥢 Steamed Fresh","ru":"🥢 На пару свежий","de":"🥢 Frisch gedämpft","ja":"🥢 鮮度抜群の蒸し物","ko":"🥢 담백하고 신선한 찜","fr":"🥢 Cuit vapeur fraîcheur","zh":"🥢 原汁原味清蒸"},"🧈 Garlic Butter":{"vi":"🧈 Thơm ngậy bơ tỏi","en":"🧈 Garlic Butter","ru":"🧈 Чесночное масло","de":"🧈 Knoblauchbutter","ja":"🧈 香ばしいガーリックバター","ko":"🧈 갈릭 버터 풍미","fr":"🧈 Beurre d'ail fondant","zh":"🧈 浓郁蒜蓉黄油"},"🥗 Sweet & Sour Veggies":{"vi":"🥗 Đậm đà rau củ","en":"🥗 Sweet & Sour Veggies","ru":"🥗 Кисло-сладкие овощи","de":"🥗 Süß-sauer geschmortes Gemüse","ja":"🥗 野菜の甘酢炒め","ko":"🥗 새콤달콤 야채 볶음","fr":"🥗 Légumes aigre-doux","zh":"🥗 酸甜热带时蔬"},"🦐 Steamed Prawns":{"vi":"🦐 Tươi sống chắc thịt","en":"🦐 Steamed Prawns","ru":"🦐 Свежие креветки на пару","de":"🦐 Gedämpfte Riesengarnelen","ja":"🦐 プリプリ蒸しエビ","ko":"🦐 통통한 새우 찜","fr":"🦐 Crevettes fraîches à la vapeur","zh":"🦐 鲜甜活虾清蒸"},"🥥 Coconut Steamed":{"vi":"🥥 Ngọt thanh tự nhiên","en":"🥥 Coconut Steamed","ru":"🥥 На кокосовой воде","de":"🥥 In frischem Kokoswasser gedämpft","ja":"🥥 ココナッツジュース蒸し","ko":"🥥 코코넛 워터 스팀","fr":"🥥 Cuit à l'eau de coco","zh":"🥥 椰子水清甜蒸"},"⭐ Best Seller":{"vi":"⭐ Món bán chạy nhất","en":"⭐ Best Seller","ru":"⭐ Хит продаж","de":"⭐ Bestseller","ja":"⭐ 一番人気","ko":"⭐ 베스트셀러","fr":"⭐ Meilleure vente","zh":"⭐ 镇店热销必点"},"👑 Chef Woodfire Signature":{"vi":"👑 Đặc sản Nướng Củi Bamboo","en":"👑 Chef Woodfire Signature","ru":"👑 Фирменное на дровах от шефа","de":"👑 Chefkoch Holzfeuer-Spezialität","ja":"👑 シェフ特製薪火名物","ko":"👑 셰프 시그니처 장작구이","fr":"👑 Signature du chef au feu de bois","zh":"👑 主厨招牌原木柴火烤"},"🐟 Seared Tuna Slices":{"vi":"🐟 Cá ngừ áp chảo tái","en":"🐟 Seared Tuna Slices","ru":"🐟 Обжаренный тунец","de":"🐟 Kurz gebratene Thunfisch-Tranchen","ja":"🐟 マグロのタタキ風","ko":"🐟 참치 타다키 슬라이스","fr":"🐟 Tranches de thon mi-cuit","zh":"🐟 香煎金枪鱼生鱼片"},"🦞 Live Lobster - Market Price":{"vi":"🦞 Hải sản cao cấp - Theo thời giá","en":"🦞 Live Lobster - Market Price","ru":"🦞 Живой лобстер - По сезонной цене","de":"🦞 Lebender Hummer - Tagespreis","ja":"🦞 活ロブスター（時価）","ko":"🦞 활 랍스터 - 시가","fr":"🦞 Homard vivant - Prix du jour","zh":"🦞 鲜活龙虾（时价）"},"⭐ Chef Favorite":{"vi":"⭐ Cơm rang đắt khách","en":"⭐ Chef Favorite","ru":"⭐ Выбор шеф-повара","de":"⭐ Favorit des Küchenchefs","ja":"⭐ 料理長おすすめ","ko":"⭐ 셰프 추천 메뉴","fr":"⭐ Coup de cœur du chef","zh":"⭐ 大厨精选推荐"},"🍗 Shredded Chicken":{"vi":"🍗 Thịt gà xé đậm vị","en":"🍗 Shredded Chicken","ru":"🍗 Нежная курица","de":"🍗 Zartes Hühnerfleisch","ja":"🍗 ほぐし鶏肉","ko":"🍗 부드러운 닭고기","fr":"🍗 Poulet émincé savoureux","zh":"🍗 鲜嫩手撕鸡肉"},"🍛 Classic Mixed":{"vi":"🍛 Hương vị truyền thống","en":"🍛 Classic Mixed","ru":"🍛 Классическое ассорти","de":"🍛 Klassisch gemischt","ja":"🍛 伝統の五目ミックス","ko":"🍛 정통 믹스","fr":"🍛 Mélange classique","zh":"🍛 经典什锦荟萃"},"🧄 Garlic & Egg":{"vi":"🧄 Thơm giòn tỏi phi","en":"🧄 Garlic & Egg","ru":"🧄 Чеснок и яйцо","de":"🧄 Knoblauch & Ei","ja":"🧄 香ばしガーリック＆卵","ko":"🧄 마늘 & 계란 볶음","fr":"🧄 Ail & œuf doré","zh":"🧄 黄金蒜蓉炒蛋"},"🍚 Steamed Jasmine":{"vi":"🍚 Gạo thơm dẻo","en":"🍚 Steamed Jasmine","ru":"🍚 Ароматный жасминовый рис","de":"🍚 Gedämpfter Jasminreis","ja":"🍚 芳醇ジャスミンライス","ko":"🍚 자스민 쌀밥","fr":"🍚 Riz jasmin parfumé à la vapeur","zh":"🍚 香糯茉莉香米饭"},"🥦 Vegetarian Friendly":{"vi":"🥦 Thanh đạm dễ ăn","en":"🥦 Vegetarian Friendly","ru":"🥦 Вегетарианское","de":"🥦 Vegetarierfreundlich","ja":"🥦 ベジタリアン向け","ko":"🥦 채식 맞춤 요리","fr":"🥦 Adapté aux végétariens","zh":"🥦 清爽素食之选"},"🥩 Tender Beef":{"vi":"🥩 Thịt bò mềm ngọt","en":"🥩 Tender Beef","ru":"🥩 Нежная говядина","de":"🥩 Zartes Rindfleisch","ja":"🥩 柔らか牛肉","ko":"🥩 부드러운 소고기","fr":"🥩 Bœuf tendre","zh":"🥩 鲜嫩多汁牛肉"},"🍗 Tender Chicken":{"vi":"🍗 Thịt gà thơm ngọt","en":"🍗 Tender Chicken","ru":"🍗 Сочная курица","de":"🍗 Zartes Hähnchen","ja":"🍗 ジューシーチキン","ko":"🍗 담백한 치킨","fr":"🍗 Poulet tendre","zh":"🍗 香甜嫩滑鸡肉"},"🦐 Ocean Seafood":{"vi":"🦐 Hải sản tôm mực tươi","en":"🦐 Ocean Seafood","ru":"🦐 Свежие морепродукты","de":"🦐 Meeresfrüchte aus dem Ozean","ja":"🦐 新鮮海の幸","ko":"🦐 바다 해산물","fr":"🦐 Fruits de mer de l'océan","zh":"🦐 鲜捕海洋海鲜"},"🥦 Fresh Broccoli":{"vi":"🥦 Giòn ngọt thanh mát","en":"🥦 Fresh Broccoli","ru":"🥦 Свежая брокколи","de":"🥦 Frischer Brokkoli","ja":"🥦 採れたてブロッコリー","ko":"🥦 싱싱한 브로콜리","fr":"🥦 Brocoli frais","zh":"🥦 鲜脆青兰花"},"🥬 Bok Choy Garlic":{"vi":"🥬 Xanh mướt ngọt dịu","en":"🥬 Bok Choy Garlic","ru":"🥬 Бок-чой с чесноком","de":"🥬 Bok Choy mit Knoblauch","ja":"🥬 チンゲン菜のニンニク炒め","ko":"🥬 청경채 마늘 볶음","fr":"🥬 Bok choy à l'ail","zh":"🥬 蒜香青翠白菜"},"⭐ Classic Morning Glory":{"vi":"⭐ Món rau quốc dân","en":"⭐ Classic Morning Glory","ru":"⭐ Знаменитый водяной шпинат","de":"⭐ Klassischer Wasserspinat","ja":"⭐ 定番の空心菜炒め","ko":"⭐ 베트남 국민 모닝글로리","fr":"⭐ Liseron d'eau classique","zh":"⭐ 招牌蒜蓉空心菜"},"🍋 Boiled with Broth":{"vi":"🍋 Kèm nước canh chanh dầm","en":"🍋 Boiled with Broth","ru":"🍋 Отварной с бульоном","de":"🍋 Gekocht mit Zitrone & Brühe","ja":"🍋 ライムスープ添え","ko":"🍋 시원한 라임 육수 곁들임","fr":"🍋 Bouilli avec son bouillon citronné","zh":"🍋 原汤白灼带酸柠蘸料"},"🥕 Steamed Garden Veggies":{"vi":"🥕 Thập cẩm thanh mát","en":"🥕 Steamed Garden Veggies","ru":"🥕 Овощи на пару","de":"🥕 Gedämpftes Gartengemüse","ja":"🥕 季節の温野菜蒸し","ko":"🥕 신선한 모둠 야채찜","fr":"🥕 Légumes du potager à la vapeur","zh":"🥕 清甜温热蒸时蔬"},"🥗 Fresh Garden Salad":{"vi":"🥗 Dầu giấm thanh tao","en":"🥗 Fresh Garden Salad","ru":"🥗 Свежий салат с заправкой","de":"🥗 Frischer Gartensalat","ja":"🥗 シャキシャキ生野菜サラダ","ko":"🥗 상큼한 가든 샐러드","fr":"🥗 Salade fraîche du jardin","zh":"🥗 爽口田园鲜沙拉"},"☕ Traditional Hot Black":{"vi":"☕ Phin đen đậm đà","en":"☕ Traditional Hot Black","ru":"☕ Традиционный горячий черный","de":"☕ Traditioneller heißer Schwarzkaffee","ja":"☕ 本格ホットブラックコーヒー","ko":"☕ 진한 정통 핫 블랙 커피","fr":"☕ Café noir chaud traditionnel","zh":"☕ 传统越式热黑咖啡"},"☕ Hot Milk Coffee":{"vi":"☕ Thơm béo sữa đặc","en":"☕ Hot Milk Coffee","ru":"☕ Горячий кофе со сгущенкой","de":"☕ Heißer Milchkaffee mit Kondensmilch","ja":"☕ ホット練乳ミルクコーヒー","ko":"☕ 달콤한 핫 연유 라떼","fr":"☕ Café chaud au lait concentré","zh":"☕ 浓香热炼乳咖啡"},"🧊 Iced Black Coffee":{"vi":"🧊 Đen đá sảng khoái","en":"🧊 Iced Black Coffee","ru":"🧊 Черный кофе со льдом","de":"🧊 Eiskaffee schwarz","ja":"🧊 アイスブラックコーヒー","ko":"🧊 시원한 아이스 블랙 커피","fr":"🧊 Café noir glacé","zh":"🧊 冰爽越式黑咖啡"},"⭐ Famous Iced Milk Coffee":{"vi":"⭐ Nổi tiếng Việt Nam","en":"⭐ Famous Iced Milk Coffee","ru":"⭐ Знаменитый вьетнамский кофе со льдом","de":"⭐ Berühmter vietnamesischer Eiskaffee","ja":"⭐ ベトナム名物アイスミルクコーヒー","ko":"⭐ 유명한 베트남 아이스 연유 커피 (카페쓰어다)","fr":"⭐ Fameux café glacé au lait vietnamien","zh":"⭐ 闻名遐迩越式冰奶咖啡"},"🥥 Coconut Frost Coffee":{"vi":"🥥 Cốt dừa đá tuyết","en":"🥥 Coconut Frost Coffee","ru":"🥥 Кофе с кокосовым мороженым","de":"🥥 Kokos-Eiskaffee gefroren","ja":"🥥 ココナッツフローズンコーヒー","ko":"🥥 코코넛 스무디 커피","fr":"🥥 Café glacé à la crème de coco","zh":"🥥 椰浆冰沙咖啡"},"🥭 Ripe Mango":{"vi":"🥭 Xoài cát chín thơm","en":"🥭 Ripe Mango","ru":"🥭 Спелое манго","de":"🥭 Reife Mango","ja":"🥭 完熟マンゴー","ko":"🥭 달콤한 완숙 망고","fr":"🥭 Mangue mûre","zh":"🥭 浓郁熟芒甜润"},"🍋 Zesty Passion Fruit":{"vi":"🍋 Chua ngọt sảng khoái","en":"🍋 Zesty Passion Fruit","ru":"🍋 Освежающая маракуйя","de":"🍋 Erfrischende Passionsfrucht","ja":"🍋 甘酸っぱいパッションフルーツ","ko":"🍋 상큼한 백향과 (패션후르츠)","fr":"🍋 Fruit de la passion acidulé","zh":"🍋 酸甜解腻百香果"},"🍌 Creamy Banana":{"vi":"🍌 Bổ dưỡng năng lượng","en":"🍌 Creamy Banana","ru":"🍌 Нежный банан","de":"🍌 Cremige Banane","ja":"🍌 濃厚クリーミーバナナ","ko":"🍌 부드러운 바나나","fr":"🍌 Banane onctueuse","zh":"🍌 醇滑香蕉活力"},"🥥 Fresh Coconut Cream":{"vi":"🥥 Cơm dừa béo thơm","en":"🥥 Fresh Coconut Cream","ru":"🥥 Свежий кокосовый крем","de":"🥥 Frische Kokoscreme","ja":"🥥 濃厚ココナッツクリーム","ko":"🥥 고소한 생코코넛 크림","fr":"🥥 Crème de coco fraîche","zh":"🥥 鲜浓椰奶椰肉"},"🍉 Fresh Watermelon":{"vi":"🍉 100% nguyên chất","en":"🍉 Fresh Watermelon","ru":"🍉 Свежий арбуз","de":"🍉 Frische Wassermelone","ja":"🍉 スイカ生搾り","ko":"🍉 시원한 생수박 주스","fr":"🍉 Pastèque fraîche","zh":"🍉 鲜榨纯西瓜汁"},"🥕 Fresh Carrot":{"vi":"🥕 Giàu vitamin A","en":"🥕 Fresh Carrot","ru":"🥕 Свежая морковь","de":"🥕 Frische Karotte","ja":"🥕 にんじん生搾り","ko":"🥕 생당근 착즙 주스","fr":"🥕 Carotte fraîche","zh":"🥕 鲜榨胡萝卜汁"},"🍋 Fresh Lemonade":{"vi":"🍋 Chua ngọt đã khát","en":"🍋 Fresh Lemonade","ru":"🍋 Свежий лимонад","de":"🍋 Frische Limonade","ja":"🍋 特製生レモネード","ko":"🍋 생 레모네이드","fr":"🍋 Limonade fraîche","zh":"🍋 冰鲜纯柠檬水"},"🍊 Chilled Kumquat Tea":{"vi":"🍊 Trà tắc thơm mát","en":"🍊 Chilled Kumquat Tea","ru":"🍊 Освежающий чай с кумкватом","de":"🍊 Gekühlter Kumquat-Tee","ja":"🍊 冷製金柑アイスティー","ko":"🍊 시원한 금귤 아이스티","fr":"🍊 Thé glacé au kumquat","zh":"🍊 冰爽金桔果茶"},"🥥 Whole Fresh Coconut":{"vi":"🥥 Dừa xiêm ướp lạnh","en":"🥥 Whole Fresh Coconut","ru":"🥥 Свежий кокос целиком","de":"🥥 Ganze frische Kokosnuss","ja":"🥥 まるごと冷やしヤシの実","ko":"🥥 시원한 통 생코코넛","fr":"🥥 Noix de coco entière fraîche","zh":"🥥 冰镇整颗纯椰青"},"🍊 Fresh Orange":{"vi":"🍊 Cam vắt 100%","en":"🍊 Fresh Orange","ru":"🍊 Свежевыжатый апельсин","de":"🍊 Frisch gepresste Orange","ja":"🍊 搾りたて生オレンジ","ko":"🍊 100% 생오렌지 착즙","fr":"🍊 Orange pressée","zh":"🍊 100%鲜榨甜橙汁"},"🍍 Tropical Pineapple":{"vi":"🍍 Dứa mật thơm lừng","en":"🍍 Tropical Pineapple","ru":"🍍 Тропический ананас","de":"🍍 Tropische Ananas","ja":"🍍 トロピカル生パイナップル","ko":"🍍 열대 파인애플 주스","fr":"🍍 Ananas tropical","zh":"🍍 热带纯甜凤梨汁"},"🍺 Saigon Export Can":{"vi":"🍺 Sài Gòn Export","en":"🍺 Saigon Export Can","ru":"🍺 Пиво Saigon Export","de":"🍺 Saigon Export Dose","ja":"🍺 サイゴン・エクスポート缶","ko":"🍺 사이공 엑스포트 캔맥주","fr":"🍺 Bière Saigon Export en canette","zh":"🍺 西贡特酿 Export 听装"},"🍺 100% Malt Beer":{"vi":"🍺 100% lúa mạch","en":"🍺 100% Malt Beer","ru":"🍺 100% солодовое пиво","de":"🍺 100% Malzbier","ja":"🍺 100％麦芽ビール","ko":"🍺 100% 맥아 프리미엄 맥주","fr":"🍺 Bière 100% pur malt","zh":"🍺 100%纯麦芽酿造啤酒"},"🍺 Island Special Beer":{"vi":"🍺 Đặc sản biển đảo","en":"🍺 Island Special Beer","ru":"🍺 Островное фирменное пиво","de":"🍺 Insel-Spezialbier","ja":"🍺 島限定特製ビール","ko":"🍺 푸꾸옥 섬 스페셜 맥주","fr":"🍺 Bière spéciale de l'île","zh":"🍺 富国海岛特色特调啤酒"},"🥤 Coca-Cola":{"vi":"🥤 Nước ngọt có gas","en":"🥤 Coca-Cola","ru":"🥤 Кока-Кола","de":"🥤 Coca-Cola","ja":"🥤 コカ・コーラ","ko":"🥤 코카콜라","fr":"🥤 Coca-Cola","zh":"🥤 可口可乐汽水"},"🥤 7-Up Lemon":{"vi":"🥤 Hương chanh sảng khoái","en":"🥤 7-Up Lemon","ru":"🥤 Севен Ап Лимон","de":"🥤 7-Up Zitrone","ja":"🥤 セブンアップ レモン","ko":"🥤 세븐업 레몬","fr":"🥤 7-Up Citron","zh":"🥤 七喜柠檬味汽水"},"🥤 Club Soda":{"vi":"🥤 Soda Schweppes","en":"🥤 Club Soda","ru":"🥤 Клубная содовая","de":"🥤 Club Soda","ja":"🥤 クラブソーダ","ko":"🥤 클럽 탄산수","fr":"🥤 Club Soda","zh":"🥤 怡泉清爽苏打水"},"🥤 Tonic Water":{"vi":"🥤 Tonic Schweppes","en":"🥤 Tonic Water","ru":"🥤 Тоник","de":"🥤 Tonic Water","ja":"🥤 トニックウォーター","ko":"🥤 토닉워터","fr":"🥤 Tonic Water","zh":"🥤 怡泉经典汤力水"},"💧 Pure Mineral Water":{"vi":"💧 Nước suối tinh khiết","en":"💧 Pure Mineral Water","ru":"💧 Чистая минеральная вода","de":"💧 Reines Mineralwasser","ja":"💧 天然ミネラルウォーター","ko":"💧 천연 미네랄 생수","fr":"💧 Eau minérale pure","zh":"💧 天然纯净矿泉水"},"🍸 Classic Mojito":{"vi":"🍸 Cocktail kinh điển","en":"🍸 Classic Mojito","ru":"🍸 Классический Мохито","de":"🍸 Klassischer Mojito","ja":"🍸 伝統のモヒート","ko":"🍸 클래식 모히또","fr":"🍸 Mojito classique","zh":"🍸 经典薄荷莫吉托"},"🍸 Classic Margarita":{"vi":"🍸 Tequila & Cam Chanh","en":"🍸 Classic Margarita","ru":"🍸 Классическая Маргарита","de":"🍸 Klassische Margarita","ja":"🍸 クラシック・マルガリータ","ko":"🍸 정통 마가리타","fr":"🍸 Margarita classique","zh":"🍸 经典龙舌兰玛格丽特"},"🥥 Tropical Colada":{"vi":"🥥 Dừa Dứa Nhiệt Đới","en":"🥥 Tropical Colada","ru":"🥥 Тропическая Пина Колада","de":"🥥 Tropische Colada","ja":"🥥 トロピカル・ピニャコラーダ","ko":"🥥 트로피컬 피나콜라다","fr":"🥥 Colada tropicale","zh":"🥥 热带凤梨椰风柯达"},"🍸 Gin & Tonic":{"vi":"🍸 Thanh lịch sảng khoái","en":"🍸 Gin & Tonic","ru":"🍸 Джин-тоник","de":"🍸 Gin & Tonic","ja":"🍸 ジントニック","ko":"🍸 진토닉","fr":"🍸 Gin & Tonic","zh":"🍸 优雅清爽金汤力"},"🥥 Rum in Coconut":{"vi":"🥥 Dừa tươi pha Rum bãi biển","en":"🥥 Rum in Coconut","ru":"🥥 Ром в свежем кокосе","de":"🥥 Rum in frischer Kokosnuss","ja":"🥥 ココナッツ丸ごとラムカクテル","ko":"🥥 생코코넛 럼 칵테일","fr":"🥥 Rhum dans sa noix de coco","zh":"🥥 现剖椰青朗姆海风特调"},"🥃 Bamboo Signature":{"vi":"🥃 Đặc sản Bamboo Bar","en":"🥃 Bamboo Signature","ru":"🥃 Фирменный коктейль Bamboo","de":"🥃 Bamboo Signatur-Cocktail","ja":"🥃 Bamboo特製シグネチャー","ko":"🥃 뱀부 시그니처 칵테일","fr":"🥃 Cocktail Signature Bamboo","zh":"🥃 Bamboo 特调招牌鸡尾酒"},"🍷 Dalat Wine by Glass":{"vi":"🍷 Vang Việt Nam theo ly","en":"🍷 Dalat Wine by Glass","ru":"🍷 Вино Далат (бокал)","de":"🍷 Dalat-Wein im Glas","ja":"🍷 ダラットワイン（グラス）","ko":"🍷 달랏 와인 (글라스)","fr":"🍷 Vin de Dalat au verre","zh":"🍷 大叻红酒（单杯）"},"🍾 Dalat Wine Bottle":{"vi":"🍾 Vang Việt Nam nguyên chai","en":"🍾 Dalat Wine Bottle","ru":"🍾 Вино Далат (бутылка)","de":"🍷 Dalat-Wein Flasche","ja":"🍾 ダラットワイン（ボトル）","ko":"🍾 달랏 와인 (보틀)","fr":"🍾 Bouteille de vin de Dalat","zh":"🍾 大叻红酒（整瓶）"},"🍷 G7 Chile by Glass":{"vi":"🍷 Vang Chile hảo hạng","en":"🍷 G7 Chile by Glass","ru":"🍷 Чили G7 (бокал)","de":"🍷 G7 Chile im Glas","ja":"🍷 チリ産G7ワイン（グラス）","ko":"🍷 칠레산 G7 와인 (글라스)","fr":"🍷 Vin chilien G7 au verre","zh":"🍷 智利 G7 葡萄酒（单杯）"},"🍾 G7 Chile Bottle":{"vi":"🍾 Vang nhập khẩu nguyên chai","en":"🍾 G7 Chile Bottle","ru":"🍾 Чили G7 (бутылка)","de":"🍾 G7 Chile Flasche","ja":"🍾 チリ産G7ワイン（ボトル）","ko":"🍾 칠레산 G7 와인 (보틀)","fr":"🍾 Bouteille de vin chilien G7","zh":"🍾 智利 G7 葡萄酒（整瓶）"}};

    function formatVnd(amount) {
        if (!amount || amount <= 0) {
            return (BAMBOO_I18N[currentLang] && BAMBOO_I18N[currentLang].market_price)
                ? BAMBOO_I18N[currentLang].market_price
                : (currentLang === 'vi' ? 'Theo Thời Giá' : 'Market Price');
        }
        return new Intl.NumberFormat('vi-VN').format(Math.round(amount)) + ' ₫';
    }

    function showBambooToast(msg) {
        const el = document.getElementById('bambooToast');
        if (!el) return;
        const msgEl = document.getElementById('bambooToastMsg');
        if (msgEl) msgEl.innerText = msg;
        try {
            new bootstrap.Toast(el, { delay: 4000 }).show();
        } catch (e) {}
    }

    const BAMBOO_CMS = @json($cms ?? []);

    // Extend BAMBOO_I18N with Sunset Happy Hour translations (Dynamically driven by Admin CMS settings)
    const HH_I18N_ADDITIONS = {
        vi: {
            hh_badge: "🌅 PHÚ QUỐC SUNSET SPECIAL • KHUNG GIỜ VÀNG HOÀNG HÔN",
            hh_title: "Giờ Vàng Hoàng Hôn Biển Ông Lang — Giảm Ngay {{ $hhRate }}%",
            hh_desc: "Thưởng thức khoảnh khắc hoàng hôn rực rỡ nhất Phú Quốc trên bờ cát mềm. Giảm ngay {{ $hhRate }}% toàn bộ cocktail, bia ướp lạnh và đồ uống ngắm biển.",
            hh_hours_tag: "{{ $hhStart }} – {{ $hhEnd }} Hàng Ngày",
            hh_live_badge: "ĐANG DIỄN RA • ÁP DỤNG NGAY",
            hh_daily_badge: "ƯU ĐÃI MỖI NGÀY",
            hh_cta_drinks: "Xem Menu Đồ Uống & Bar",
            hh_cta_reserve: "Đặt Bàn Bãi Cát Ngay",
            cat_pill_hh: "Giờ Vàng (-{{ $hhRate }}%)"
        },
        en: {
            hh_badge: "🌅 PHU QUOC SUNSET SPECIAL • GOLDEN HAPPY HOUR",
            hh_title: "Ong Lang Beach Sunset Happy Hour — {{ $hhRate }}% OFF",
            hh_desc: "Celebrate the most breathtaking Phu Quoc sunset on the soft sand. Enjoy {{ $hhRate }}% OFF all handcrafted cocktails, cold beers, and seaside drinks.",
            hh_hours_tag: "Daily {{ $hhStart }} – {{ $hhEnd }}",
            hh_live_badge: "HAPPENING NOW • ACTIVE",
            hh_daily_badge: "DAILY SUNSET SPECIAL",
            hh_cta_drinks: "View Drinks & Bar Menu",
            hh_cta_reserve: "Reserve Beach Table",
            cat_pill_hh: "Sunset Happy Hour (-{{ $hhRate }}%)"
        },
        ru: {
            hh_badge: "🌅 ЗОЛОТОЙ ЧАС НА ЗАКАТЕ • СКИДКА {{ $hhRate }}% НА НАПИТКИ",
            hh_title: "Счастливые часы на пляже Онг Ланг — Скидка {{ $hhRate }}%",
            hh_desc: "Встречайте самый красивый закат на Фукуоке на теплом песке. Скидка {{ $hhRate }}% на все авторские коктейли, холодное пиво и напитки.",
            hh_hours_tag: "Ежедневно {{ $hhStart }} – {{ $hhEnd }}",
            hh_live_badge: "ДЕЙСТВУЕТ СЕЙЧАС",
            hh_daily_badge: "ЕЖЕДНЕВНОЕ СПЕЦПРЕДЛОЖЕНИЕ",
            hh_cta_drinks: "Меню напитков и бара",
            hh_cta_reserve: "Забронировать столик на песке",
            cat_pill_hh: "Счастливые часы (-{{ $hhRate }}%)"
        },
        de: {
            hh_badge: "🌅 SUNSET HAPPY HOUR • {{ $hhRate }}% RABATT AUF GETRÄNKE",
            hh_title: "Sunset Happy Hour am Ong Lang Strand — {{ $hhRate }}% Rabatt",
            hh_desc: "Erleben Sie den schönsten Sonnenuntergang von Phu Quoc am weichen Sandstrand. {{ $hhRate }}% Rabatt auf Cocktails, kühles Bier und Drinks.",
            hh_hours_tag: "Täglich {{ $hhStart }} – {{ $hhEnd }}",
            hh_live_badge: "JETZT AKTIV",
            hh_daily_badge: "TÄGLICHES SPECIAL",
            hh_cta_drinks: "Getränke- & Barkarte ansehen",
            hh_cta_reserve: "Strandtisch reservieren",
            cat_pill_hh: "Happy Hour (-{{ $hhRate }}%)"
        },
        ja: {
            hh_badge: "🌅 サンセット・ハッピーアワー • ドリンク全品{{ $hhRate }}%OFF",
            hh_title: "オンランビーチの夕日ハッピーアワー — {{ $hhRate }}%割引",
            hh_desc: "やわらかな砂浜でフーコック島最高の夕日を。特製カクテル、冷えたビール、リゾートドリンクが全品{{ $hhRate }}%OFF。",
            hh_hours_tag: "毎日 {{ $hhStart }} – {{ $hhEnd }}",
            hh_live_badge: "現在開催中",
            hh_daily_badge: "毎日のサンセット特典",
            hh_cta_drinks: "ドリンク＆バーメニューを見る",
            hh_cta_reserve: "砂浜の席を予約する",
            cat_pill_hh: "夕日ハッピーアワー (-{{ $hhRate }}%)"
        },
        ko: {
            hh_badge: "🌅 선셋 해피아워 • 음료 & 칵테일 {{ $hhRate }}% 할인",
            hh_title: "옹랑 비치 노을 해피아워 — 전 음료 {{ $hhRate }}% 할인",
            hh_desc: "고운 모래사장 위에서 푸꾸옥 최고의 붉은 노을을 감상하세요. 모든 수제 칵테일, 시원한 맥주 및 음료 {{ $hhRate }}% 할인.",
            hh_hours_tag: "매일 {{ $hhStart }} – {{ $hhEnd }}",
            hh_live_badge: "지금 진행 중",
            hh_daily_badge: "매일 진행되는 선셋 특가",
            hh_cta_drinks: "음료 & 바 메뉴 보기",
            hh_cta_reserve: "해변 모래사장 좌석 예약",
            cat_pill_hh: "선셋 해피아워 (-{{ $hhRate }}%)"
        },
        fr: {
            hh_badge: "🌅 SUNSET HAPPY HOUR • -{{ $hhRate }}% SUR LES BOISSONS",
            hh_title: "Happy Hour Coucher de Soleil d'Ong Lang — {{ $hhRate }}% de Réduction",
            hh_desc: "Admirez le plus beau coucher de soleil de Phu Quoc les pieds dans le sable. -{{ $hhRate }}% sur tous les cocktails, bières fraîches et boissons.",
            hh_hours_tag: "Tous les jours {{ $hhStart }} – {{ $hhEnd }}",
            hh_live_badge: "EN CE MOMENT",
            hh_daily_badge: "OFFRE QUOTIDIENNE",
            hh_cta_drinks: "Voir la carte des boissons",
            hh_cta_reserve: "Réserver une table sur le sable",
            cat_pill_hh: "Happy Hour (-{{ $hhRate }}%)"
        },
        zh: {
            hh_badge: "🌅 日落黄金时光 • 全场特调与酒水立减{{ $hhRate }}%",
            hh_title: "翁浪海滩日落黄金时刻 — 特享{{ $hhRate }}%立减",
            hh_desc: "在细腻柔细的沙滩上饱览富国岛最壮美日落，全场特调鸡尾酒、冰镇啤酒与清凉饮品享{{ $hhRate }}%立减。",
            hh_hours_tag: "每日 {{ $hhStart }} – {{ $hhEnd }}",
            hh_live_badge: "活动进行中",
            hh_daily_badge: "每日专属礼遇",
            hh_cta_drinks: "查看酒水特饮菜单",
            hh_cta_reserve: "立即预订海滩日落席位",
            cat_pill_hh: "日落特惠 (-{{ $hhRate }}%)"
        }
    };
    for (const [l, trans] of Object.entries(HH_I18N_ADDITIONS)) {
        if (BAMBOO_I18N[l]) {
            Object.assign(BAMBOO_I18N[l], trans);
        }
    }

    // MULTILINGUAL TRANSLATIONS FOR DEDICATED SUNSET HAPPY HOUR MODAL (7+ LANGUAGES)
    const SUNSET_MODAL_I18N = {
        vi: {
            sunset_modal_badge: "🌅 PHÚ QUỐC SUNSET BEACH VIP • ĐẶT BÀN GIỜ VÀNG HOÀNG HÔN",
            sunset_modal_title: "Đặt Bàn Bãi Cát Ven Biển — Ngắm Hoàng Hôn & Ưu Đãi Giờ Vàng",
            sunset_modal_hours_sub: "Khung Giờ Vàng {{ $hhStart }} – {{ $hhEnd }} Hàng Ngày • Giảm Ngay {{ $hhRate }}% Đồ Uống & Cocktail",
            sunset_reason_title: "Vì sao khung giờ Hoàng Hôn Bãi Biển cần đặt cọc giữ chỗ?",
            sunset_reason_1: "🌊 <strong>Vị trí ngắm hoàng hôn đắc địa có hạn:</strong> Khu vực bàn tiệc đặt trực tiếp trên bãi cát mềm sát mép sóng biển Ông Lang chỉ có duy nhất <strong>20 bàn</strong> view trực diện biển, trong khi khung giờ chiều tà {{ $hhStart }} – 19:30 là thời điểm cao điểm và đông khách nhất đảo Phú Quốc.",
            sunset_reason_2: "🛡️ <strong>Cam kết chắc chắn 100% có bàn đẹp:</strong> Khoản đặt cọc giữ chỗ <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / bàn</strong> nhằm đảm bảo nhà hàng chuẩn bị sẵn sàng vị trí bàn đẹp nhất cho quý khách đúng giờ hẹn, tránh tình trạng đặt chỗ ảo khiến thực khách đến trực tiếp không có bàn ngồi.",
            sunset_reason_deduct: "CẤN TRỪ 100% VÀO HÓA ĐƠN: Toàn bộ số tiền cọc {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ sẽ được hoàn trừ trực tiếp vào hóa đơn khi Quý khách dùng bữa tại nhà hàng!",
            sunset_reason_free_note: "* Lưu ý: Khách đặt bàn vào các khung giờ khác hoặc dùng bữa tại Khu Nhà Tre Đèn Lồng trong nhà vẫn hoàn toàn miễn phí không yêu cầu đặt cọc.",
            lbl_sunset_name: "Họ và tên Quý khách *",
            lbl_sunset_phone: "Số điện thoại liên hệ (Zalo / WhatsApp) *",
            lbl_sunset_date: "Ngày dùng bữa *",
            lbl_sunset_time: "Giờ đón hoàng hôn *",
            lbl_sunset_guests: "Số lượng khách *",
            lbl_sunset_zone: "Khu vực bàn đặt",
            lbl_sunset_zone_val: "🏖️ Khu Bàn Bãi Cát Ven Biển (Ngắm Hoàng Hôn)",
            lbl_sunset_email: "Email nhận hóa đơn cọc & vé bàn",
            lbl_sunset_notes: "Ghi chú yêu cầu đặc biệt",
            lbl_sunset_deposit_label: "Khoản đặt cọc giữ chỗ:",
            lbl_sunset_deposit_sub: "/ bàn (Cấn trừ vào hóa đơn dùng bữa)",
            lbl_sunset_qr_hint: "Quét VietQR cọc sau khi xác nhận",
            btn_sunset_submit: "XÁC NHẬN ĐẶT BÀN HOÀNG HÔN & NHẬN MÃ CHUYỂN CỌC",
            sunset_name_ph: "VD: Anh Minh / Sarah Johnson",
            sunset_phone_ph: "VD: 0989 259 626 / +84...",
            sunset_email_ph: "email@gmail.com (tùy chọn)",
            sunset_notes_ph: "VD: Bàn sát mép biển, setup kỷ niệm ngày cưới, ghế trẻ em...",
            sunset_t_1630: "16:30 (Bắt đầu Giờ Vàng)",
            sunset_t_1700: "17:00 (Nắng dịu đẹp)",
            sunset_t_1730: "17:30 (🌅 Hoàng Hôn Đẹp Nhất)",
            sunset_t_1800: "18:00 (Chạng vạng lãng mạn)",
            sunset_t_1830: "18:30 (Đèn lồng lung linh)",
            sunset_t_1900: "19:00 (Gió biển ban tối)",
            sunset_t_1930: "19:30 (Bữa tối bãi cát)"
        },
        en: {
            sunset_modal_badge: "🌅 PHU QUOC SUNSET BEACH VIP • GOLDEN HOUR RESERVATION",
            sunset_modal_title: "Beachside Sunset Table Booking — Golden Hour Special",
            sunset_modal_hours_sub: "Daily Golden Hour {{ $hhStart }} – {{ $hhEnd }} • {{ $hhRate }}% OFF All Drinks & Cocktails",
            sunset_reason_title: "Why is a table deposit required for Beachside Sunset hours?",
            sunset_reason_1: "🌊 <strong>Limited prime beachfront tables:</strong> There are only <strong>20 beachfront tables</strong> placed directly on the soft sand facing the ocean waves at Ong Lang, while {{ $hhStart }} – 19:30 is the peak sunset demand in Phu Quoc.",
            sunset_reason_2: "🛡️ <strong>100% guaranteed premium seating:</strong> The reservation deposit of <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / table</strong> guarantees our team holds the best sunset table prepared for your arrival on time, preventing no-shows and ensuring real guests are welcomed.",
            sunset_reason_deduct: "100% DEDUCTED FROM DINING BILL: Your entire deposit of {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ will be directly credited to your meal bill when dining with us!",
            sunset_reason_free_note: "* Note: Reservations for indoor bamboo lantern dining or other hours of the day remain 100% free with no deposit required.",
            lbl_sunset_name: "Full Name *",
            lbl_sunset_phone: "Contact Phone (WhatsApp / Tel) *",
            lbl_sunset_date: "Dining Date *",
            lbl_sunset_time: "Sunset Arrival Time *",
            lbl_sunset_guests: "Party Size (Guests) *",
            lbl_sunset_zone: "Seating Area",
            lbl_sunset_zone_val: "🏖️ Beachfront Sand Table (Sunset View)",
            lbl_sunset_email: "Email for Deposit Receipt & Voucher",
            lbl_sunset_notes: "Special Requests",
            lbl_sunset_deposit_label: "Reservation Table Deposit:",
            lbl_sunset_deposit_sub: "/ table (100% credited to meal bill)",
            lbl_sunset_qr_hint: "Scan VietQR to deposit after confirming",
            btn_sunset_submit: "CONFIRM SUNSET RESERVATION & GET DEPOSIT QR",
            sunset_name_ph: "e.g. Sarah Johnson / Michael Brown",
            sunset_phone_ph: "e.g. +84 989 259 626 / +1...",
            sunset_email_ph: "your.email@gmail.com (optional)",
            sunset_notes_ph: "e.g. Front row sea view, anniversary setup, baby high chair...",
            sunset_t_1630: "16:30 (Golden Hour Starts)",
            sunset_t_1700: "17:00 (Golden Sunshine)",
            sunset_t_1730: "17:30 (🌅 Peak Sunset View)",
            sunset_t_1800: "18:00 (Romantic Twilight)",
            sunset_t_1830: "18:30 (Lantern Dining Glow)",
            sunset_t_1900: "19:00 (Night Ocean Breeze)",
            sunset_t_1930: "19:30 (Beach Sand Dinner)"
        },
        ru: {
            sunset_modal_badge: "🌅 VIP СТОЛ НА ЗАКАТЕ ФУКУОК • БРОНЬ СЧАСТЛИВЫЕ ЧАСЫ",
            sunset_modal_title: "Бронь столика на пляже — Закат и Счастливые часы",
            sunset_modal_hours_sub: "Ежедневно {{ $hhStart }} – {{ $hhEnd }} • Скидка {{ $hhRate }}% на напитки и коктейли",
            sunset_reason_title: "Почему требуется предоплата за столик на пляже на закате?",
            sunset_reason_1: "🌊 <strong>Ограниченное число столиков у воды:</strong> На песке прямо у моря в Онг Ланг всего <strong>20 столиков</strong> с прямым видом на закат, а время с {{ $hhStart }} до 19:30 — самый пиковый спрос на Фукуоке.",
            sunset_reason_2: "🛡️ <strong>100% гарантия лучшего столика:</strong> Депозит <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / стол</strong> гарантирует, что лучший столик будет подготовлен к вашему приходу, исключая ложные бронирования.",
            sunset_reason_deduct: "100% ЗАЧИТЫВАЕТСЯ В СЧЕТ: Вся сумма депозита {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ вычитается из вашего чека за ужин в ресторане!",
            sunset_reason_free_note: "* Примечание: Бронь столиков в бамбуковом зале или в другие часы дня бесплатна и не требует депозита.",
            lbl_sunset_name: "Ваше имя *",
            lbl_sunset_phone: "Номер телефона (WhatsApp) *",
            lbl_sunset_date: "Дата ужина *",
            lbl_sunset_time: "Время прихода на закат *",
            lbl_sunset_guests: "Количество гостей *",
            lbl_sunset_zone: "Зона посадки",
            lbl_sunset_zone_val: "🏖️ Столик на пляже у моря (Закат)",
            lbl_sunset_email: "Email для подтверждения и квитанции",
            lbl_sunset_notes: "Особые пожелания",
            lbl_sunset_deposit_label: "Сумма депозита за стол:",
            lbl_sunset_deposit_sub: "/ стол (вычитается из счета за ужин)",
            lbl_sunset_qr_hint: "Оплата по VietQR после подтверждения",
            btn_sunset_submit: "ПОДТВЕРДИТЬ БРОНЬ И ПОЛУЧИТЬ QR НА ОПЛАТУ",
            sunset_name_ph: "Например: Александр / Анна",
            sunset_phone_ph: "Например: +7... / +84...",
            sunset_email_ph: "your.email@gmail.com (необязательно)",
            sunset_notes_ph: "Например: Ближе к морю, годовщина, детский стульчик...",
            sunset_t_1630: "16:30 (Начало скидок)",
            sunset_t_1700: "17:00 (Мягкое солнце)",
            sunset_t_1730: "17:30 (🌅 Лучший вид на закат)",
            sunset_t_1800: "18:00 (Романтические сумерки)",
            sunset_t_1830: "18:30 (Уютные фонарики)",
            sunset_t_1900: "19:00 (Морской бриз)",
            sunset_t_1930: "19:30 (Ужин на песке)"
        },
        de: {
            sunset_modal_badge: "🌅 PHU QUOC SUNSET BEACH VIP • GOLDEN HOUR RESERVIERUNG",
            sunset_modal_title: "Strandtisch zum Sonnenuntergang — Golden Hour Special",
            sunset_modal_hours_sub: "Täglich {{ $hhStart }} – {{ $hhEnd }} • {{ $hhRate }}% Rabatt auf Drinks & Cocktails",
            sunset_reason_title: "Warum ist für Strandtische zum Sonnenuntergang eine Anzahlung nötig?",
            sunset_reason_1: "🌊 <strong>Begrenzte Strandtische in erster Reihe:</strong> Direkt am weichen Sandstrand von Ong Lang stehen nur <strong>20 Tische</strong> zur Verfügung, während {{ $hhStart }} – 19:30 die begehrteste Sonnenuntergangszeit auf Phu Quoc ist.",
            sunset_reason_2: "🛡️ <strong>100% Tischgarantie für den besten Platz:</strong> Die Anzahlung von <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / Tisch</strong> stellt sicher, dass Ihr bester Tisch pünktlich bereitsteht und Scheinstornierungen vermieden werden.",
            sunset_reason_deduct: "100% VERRECHNUNG AUF DER RECHNUNG: Die volle Anzahlung von {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ wird direkt mit Ihrer Restaurantrechnung verrechnet!",
            sunset_reason_free_note: "* Hinweis: Reservierungen für den überdachten Bambussaal oder zu anderen Uhrzeiten sind 100% kostenfrei ohne Anzahlung.",
            lbl_sunset_name: "Vollständiger Name *",
            lbl_sunset_phone: "Telefonnummer (WhatsApp) *",
            lbl_sunset_date: "Datum *",
            lbl_sunset_time: "Uhrzeit zum Sonnenuntergang *",
            lbl_sunset_guests: "Gästeanzahl *",
            lbl_sunset_zone: "Bereich",
            lbl_sunset_zone_val: "🏖️ Strandtisch am Meer (Sonnenuntergang)",
            lbl_sunset_email: "E-Mail für Bestätigung",
            lbl_sunset_notes: "Besondere Wünsche",
            lbl_sunset_deposit_label: "Tisch-Anzahlung:",
            lbl_sunset_deposit_sub: "/ Tisch (wird mit Rechnung verrechnet)",
            lbl_sunset_qr_hint: "VietQR nach Bestätigung scannen",
            btn_sunset_submit: "RESERVIERUNG BESTÄTIGEN & ANZAHLUNGS-QR ERHALTEN",
            sunset_name_ph: "z.B. Thomas Müller",
            sunset_phone_ph: "z.B. +49... / +84...",
            sunset_email_ph: "ihre.email@example.com",
            sunset_notes_ph: "z.B. Erste Reihe am Meer, Jahrestag, Kinderstuhl...",
            sunset_t_1630: "16:30 (Start Happy Hour)",
            sunset_t_1700: "17:00 (Sanftes Licht)",
            sunset_t_1730: "17:30 (🌅 Schönster Sonnenuntergang)",
            sunset_t_1800: "18:00 (Romantische Dämmerung)",
            sunset_t_1830: "18:30 (Laternenlicht)",
            sunset_t_1900: "19:00 (Abendliche Meeresbrise)",
            sunset_t_1930: "19:30 (Strand-Dinner)"
        },
        ja: {
            sunset_modal_badge: "🌅 フーコック サンセット ビーチVIP • ゴールデンアワー予約",
            sunset_modal_title: "ビーチサイド サンセット席の予約 — ゴールデンアワー特典",
            sunset_modal_hours_sub: "毎日 {{ $hhStart }} – {{ $hhEnd }} • ドリンク＆カクテル {{ $hhRate }}% オフ",
            sunset_reason_title: "なぜサンセット時のビーチ席にはデポジット（予約金）が必要なのですか？",
            sunset_reason_1: "🌊 <strong>特等席の数は限定20席:</strong> オンランビーチの波打ち際の砂浜席はわずか<strong>20席限定</strong>です。{{ $hhStart }}〜19:30はフーコック島で最も予約が集中する夕暮れ時です。",
            sunset_reason_2: "🛡️ <strong>100% 確実な良席確保:</strong> <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / 卓</strong>のデポジットにより、ご来店時に最前列の素晴らしいお席を確実にご用意いたします（ノーショー防止のため）。",
            sunset_reason_deduct: "お会計時に100%全額相殺: お預かりしたデポジット {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫は、ご飲食代金から全額そのまま差し引かれます！",
            sunset_reason_free_note: "※ 屋内の竹細工・ランタン席やその他の時間帯のご予約は、デポジット不要（完全無料）です。",
            lbl_sunset_name: "お名前 *",
            lbl_sunset_phone: "ご連絡先電話番号（WhatsApp可） *",
            lbl_sunset_date: "ご来店日 *",
            lbl_sunset_time: "ご来店時間 *",
            lbl_sunset_guests: "人数 *",
            lbl_sunset_zone: "席タイプ",
            lbl_sunset_zone_val: "🏖️ ビーチサイド砂浜席（サンセット眺望）",
            lbl_sunset_email: "確認メール受信アドレス",
            lbl_sunset_notes: "特別なご要望",
            lbl_sunset_deposit_label: "予約デポジット（手付金）:",
            lbl_sunset_deposit_sub: "/ 卓（お会計時に全額相殺）",
            lbl_sunset_qr_hint: "送信後にVietQRコードで決済",
            btn_sunset_submit: "サンセット席を予約して送金QRを取得",
            sunset_name_ph: "例: 山田 太郎",
            sunset_phone_ph: "例: +81... / +84...",
            sunset_email_ph: "your.email@gmail.com",
            sunset_notes_ph: "例: 最前列の海側希望、記念日、子供用椅子...",
            sunset_t_1630: "16:30（ハッピーアワー開始）",
            sunset_t_1700: "17:00（やわらかな夕暮れ）",
            sunset_t_1730: "17:30（🌅 最高の夕日鑑賞）",
            sunset_t_1800: "18:00（ロマンチックな薄暮）",
            sunset_t_1830: "18:30（提灯の灯るディナー）",
            sunset_t_1900: "19:00（心地よい夜風）",
            sunset_t_1930: "19:30（ビーチディナー）"
        },
        ko: {
            sunset_modal_badge: "🌅 푸꾸옥 선셋 비치 VIP • 골든아워 일몰 예약",
            sunset_modal_title: "해변 모래사장 선셋 테이블 예약 — 골든아워 혜택",
            sunset_modal_hours_sub: "매일 {{ $hhStart }} – {{ $hhEnd }} • 모든 음료 및 칵테일 {{ $hhRate }}% 할인",
            sunset_reason_title: "왜 일몰 시간대 해변 테이블은 예약 보증금이 필요한가요?",
            sunset_reason_1: "🌊 <strong>한정된 20개 비치프론트 명당:</strong> 옹랑 해변 파도 앞 모래사장 테이블은 단 <strong>20개</strong>뿐이며, {{ $hhStart }} – 19:30 시간대는 푸꾸옥에서 가장 인기가 많은 일몰 피크 타임입니다.",
            sunset_reason_2: "🛡️ <strong>100% 확실한 명당 예약 보장:</strong> 테이블당 <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫</strong>의 예약 보증금으로 제시간에 맞춰 가장 멋진 자리를 완벽히 준비해 드립니다 (노쇼 방지).",
            sunset_reason_deduct: "식사 결제 시 100% 전액 차감: 입금하신 예약금 {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ 전액은 매장 식사 계산서에서 그대로 차감됩니다!",
            sunset_reason_free_note: "* 참고: 실내 대나무 랜턴 홀 또는 다른 시간대 예약은 보증금 없이 100% 무료 예약이 가능합니다.",
            lbl_sunset_name: "성함 *",
            lbl_sunset_phone: "연락처 (WhatsApp 가능) *",
            lbl_sunset_date: "방문 날짜 *",
            lbl_sunset_time: "방문 시간 *",
            lbl_sunset_guests: "인원수 *",
            lbl_sunset_zone: "좌석 구역",
            lbl_sunset_zone_val: "🏖️ 해변 모래사장 선셋 테이블",
            lbl_sunset_email: "예약 확인 이메일",
            lbl_sunset_notes: "특별 요청사항",
            lbl_sunset_deposit_label: "예약 보증금:",
            lbl_sunset_deposit_sub: "/ 테이블 (식사 결제 시 전액 차감)",
            lbl_sunset_qr_hint: "확인 후 VietQR 송금 코드 제공",
            btn_sunset_submit: "선셋 예약 확인 및 입금 QR 받기",
            sunset_name_ph: "예: 김민수 / Sarah",
            sunset_phone_ph: "예: +82... / +84...",
            sunset_email_ph: "your.email@gmail.com",
            sunset_notes_ph: "예: 바다 맨 앞자리, 기념일 세팅, 유아용 의자...",
            sunset_t_1630: "16:30 (골든아워 시작)",
            sunset_t_1700: "17:00 (은은한 햇살)",
            sunset_t_1730: "17:30 (🌅 가장 아름다운 일몰)",
            sunset_t_1800: "18:00 (로맨틱한 황혼)",
            sunset_t_1830: "18:30 (대나무 갓등 디너)",
            sunset_t_1900: "19:00 (시원한 밤바람)",
            sunset_t_1930: "19:30 (해변 디너)"
        },
        fr: {
            sunset_modal_badge: "🌅 PHU QUOC SUNSET BEACH VIP • RÉSERVATION HEURE DORÉE",
            sunset_modal_title: "Table Plage Coucher de Soleil — Offre Heure Dorée",
            sunset_modal_hours_sub: "Tous les jours {{ $hhStart }} – {{ $hhEnd }} • -{{ $hhRate }}% sur boissons & cocktails",
            sunset_reason_title: "Pourquoi un acompte est-il requis pour le coucher de soleil sur la plage ?",
            sunset_reason_1: "🌊 <strong>Nombre de tables en bord de mer limité :</strong> Il n'y a que <strong>20 tables</strong> directement sur le sable face aux vagues d'Ong Lang, et {{ $hhStart }} – 19h30 est le moment le plus prisé de Phu Quoc.",
            sunset_reason_2: "🛡️ <strong>Garantie à 100% de la meilleure table :</strong> L'acompte de <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / table</strong> garantit que la plus belle table vous attendra à l'heure, évitant ainsi les faux désistements.",
            sunset_reason_deduct: "DÉDUIT À 100% DE L'ADDITION : La totalité de votre acompte de {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ sera directement déduite de votre note de repas !",
            sunset_reason_free_note: "* Remarque : Les réservations en salle bambou ou à d'autres heures de la journée sont 100% gratuites sans acompte.",
            lbl_sunset_name: "Nom complet *",
            lbl_sunset_phone: "Numéro de téléphone (WhatsApp) *",
            lbl_sunset_date: "Date *",
            lbl_sunset_time: "Heure au coucher de soleil *",
            lbl_sunset_guests: "Nombre de personnes *",
            lbl_sunset_zone: "Zone de table",
            lbl_sunset_zone_val: "🏖️ Table sur la plage face au coucher de soleil",
            lbl_sunset_email: "Email pour confirmation",
            lbl_sunset_notes: "Demandes particulières",
            lbl_sunset_deposit_label: "Acompte de réservation :",
            lbl_sunset_deposit_sub: "/ table (déduit de l'addition)",
            lbl_sunset_qr_hint: "Scannez le VietQR après confirmation",
            btn_sunset_submit: "CONFIRMER LA RÉSERVATION & OBTENIR LE QR",
            sunset_name_ph: "ex : Jean Dupont",
            sunset_phone_ph: "ex : +33... / +84...",
            sunset_email_ph: "votre.email@gmail.com",
            sunset_notes_ph: "ex : Première rangée face mer, anniversaire, chaise bébé...",
            sunset_t_1630: "16h30 (Début Heure Dorée)",
            sunset_t_1700: "17h00 (Lumière dorée)",
            sunset_t_1730: "17h30 (🌅 Coucher de soleil magique)",
            sunset_t_1800: "18h00 (Crépuscule romantique)",
            sunset_t_1830: "18h30 (Lampions scintillants)",
            sunset_t_1900: "19h00 (Brise marine)",
            sunset_t_1930: "19h30 (Dîner sur le sable)"
        },
        zh: {
            sunset_modal_badge: "🌅 富国岛海滩日落 VIP • 黄金时段日落订座",
            sunset_modal_title: "海滨沙滩日落预订 — 享黄金时段礼遇",
            sunset_modal_hours_sub: "每日 {{ $hhStart }} – {{ $hhEnd }} • 全场饮品与特调立减{{ $hhRate }}%",
            sunset_reason_title: "为什么海滩日落时段需要支付订金？",
            sunset_reason_1: "🌊 <strong>一线海景席位极为有限：</strong> 位于翁浪海滩细腻柔沙上、直面海浪与日落的海滩席位<strong>仅有20桌</strong>，而傍晚 {{ $hhStart }} – 19:30 是富国岛客流量最大的一线日落黄金时段。",
            sunset_reason_2: "🛡️ <strong>100% 确保预留黄金观景席：</strong> 支付 <strong>{{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ / 桌</strong> 的订金可确保餐厅团队准时为您布置并保留最佳日落观景席，杜绝虚假预订。",
            sunset_reason_deduct: "用餐结账时100%全额抵扣：您支付的 {{ number_format((float)($cms['deposit_amount'] ?? 200000), 0, ',', '.') }} ₫ 订金将直接全额抵扣当餐消费账单！",
            sunset_reason_free_note: "* 说明：预订其他时段或室内竹艺灯笼大堂席位完全免费，无需支付任何订金。",
            lbl_sunset_name: "贵宾姓名 *",
            lbl_sunset_phone: "联系电话（支持 WhatsApp / 微信） *",
            lbl_sunset_date: "用餐日期 *",
            lbl_sunset_time: "抵达日落时间 *",
            lbl_sunset_guests: "用餐人数 *",
            lbl_sunset_zone: "预订区域",
            lbl_sunset_zone_val: "🏖️ 海滩沙滩席位（绝美日落景观）",
            lbl_sunset_email: "接收凭据与确认邮件",
            lbl_sunset_notes: "特殊要求备注",
            lbl_sunset_deposit_label: "预订定金：",
            lbl_sunset_deposit_sub: "/ 桌（结账时全额抵扣用餐费用）",
            lbl_sunset_qr_hint: "确认后即刻显示专属 VietQR 转账码",
            btn_sunset_submit: "确认日落订座并获取转账二维码",
            sunset_name_ph: "例如：张先生 / Sarah",
            sunset_phone_ph: "例如：+86... / +84...",
            sunset_email_ph: "your.email@gmail.com",
            sunset_notes_ph: "例如：最前排靠海、结婚纪念日布置、儿童座椅...",
            sunset_t_1630: "16:30（黄金时段开始）",
            sunset_t_1700: "17:00（柔和日落光芒）",
            sunset_t_1730: "17:30（🌅 最佳日落观赏时刻）",
            sunset_t_1800: "18:00（浪漫海滨黄昏）",
            sunset_t_1830: "18:30（竹艺灯笼晚餐）",
            sunset_t_1900: "19:00（舒适清凉海风）",
            sunset_t_1930: "19:30（沙滩浪漫晚餐）"
        }
    };
    for (const [l, trans] of Object.entries(SUNSET_MODAL_I18N)) {
        if (BAMBOO_I18N[l]) {
            Object.assign(BAMBOO_I18N[l], trans);
        }
    }

    function scrollToHappyHourCard() {
        const el = document.getElementById('bambooHappyHourCard');
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.style.transform = 'scale(1.02)';
            setTimeout(() => { el.style.transform = ''; }, 600);
        }
    }

    function scrollToDrinkCategories() {
        const drinkPill = document.querySelector('[data-cat="cat-9"]') || document.querySelector('[data-cat="cat-8"]');
        if (drinkPill) {
            drinkPill.click();
            drinkPill.scrollIntoView({ behavior: 'smooth', inline: 'center' });
        } else {
            scrollToHappyHourCard();
        }
    }

    function setBambooLang(lang) {
        currentLang = lang || 'en';
        localStorage.setItem('bamboo_lang_v2', currentLang);
        document.documentElement.lang = currentLang;

        const langFlags = {
            en: '🇬🇧', vi: '🇻🇳', ru: '🇷🇺', de: '🇩🇪', ja: '🇯🇵', ko: '🇰🇷', fr: '🇫🇷', zh: '🇨🇳'
        };
        const langCodes = {
            en: 'EN', vi: 'VI', ru: 'RU', de: 'DE', ja: 'JA', ko: 'KO', fr: 'FR', zh: 'ZH'
        };

        const flagEl = document.getElementById('activeLangFlag');
        if (flagEl) flagEl.innerText = langFlags[currentLang] || '🇬🇧';
        const codeEl = document.getElementById('activeLangCode');
        if (codeEl) codeEl.innerText = langCodes[currentLang] || 'EN';

        // Refresh dynamic reservation time slots according to selected language & current time
        refreshReservationTimeSlots();
        refreshSunsetTimeSlots();

        // Highlight active dropdown item
        document.querySelectorAll('#bambooLangDropdownWrap .dropdown-item').forEach(item => {
            const isMatch = item.getAttribute('onclick')?.includes("'" + currentLang + "'");
            item.classList.toggle('active', !!isMatch);
            item.classList.toggle('fw-bold', !!isMatch);
            item.style.backgroundColor = isMatch ? '#2D6A3E' : '';
        });

        const dict = BAMBOO_I18N[currentLang] || BAMBOO_I18N['en'] || {};

        // Dynamic CMS Content hydration for the active language
        if (typeof BAMBOO_CMS !== 'undefined' && BAMBOO_CMS) {
            const cmsMap = {
                hero_badge: 'hero_badge_',
                hero_title: 'hero_title_',
                hero_subtitle: 'hero_subtitle_',
                hero_story_content: 'story_content_',
                story_content: 'story_content_',
                story_title: 'story_title_',
                indoor_title: 'zone_indoor_title_',
                indoor_desc: 'zone_indoor_desc_',
                beach_title: 'zone_beach_title_',
                beach_desc: 'zone_beach_desc_',
                address_val: 'restaurant_address_',
                map_landmark: 'landmark_directions_',
                res_notice_free: 'reservation_note_',
                open_daily_hours: 'open_hours_',
                sunset_modal_badge: 'sunset_modal_badge_',
                sunset_modal_title: 'sunset_modal_title_',
                sunset_reason_title: 'sunset_reason_title_',
                sunset_reason_1: 'sunset_reason_1_',
                sunset_reason_2: 'sunset_reason_2_',
                sunset_reason_deduct: 'sunset_reason_deduct_',
                sunset_reason_free_note: 'sunset_reason_free_note_',
                btn_sunset_submit: 'sunset_btn_submit_'
            };
            for (const [dictKey, prefix] of Object.entries(cmsMap)) {
                const localizedVal = BAMBOO_CMS[prefix + currentLang]
                    || (currentLang !== 'en' ? BAMBOO_CMS[prefix + 'en'] : '')
                    || BAMBOO_CMS[prefix + 'vi'];
                if (localizedVal) {
                    dict[dictKey] = localizedVal;
                }
            }
        }

        // 1. All elements tagged with data-i18n
        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (dict[key]) {
                if (dict[key].includes('<') && dict[key].includes('>')) {
                    el.innerHTML = dict[key];
                } else {
                    el.innerText = dict[key];
                }
            }
        });

        // 1b. Elements tagged with data-i18n-ph (placeholders)
        document.querySelectorAll('[data-i18n-ph]').forEach(el => {
            const key = el.getAttribute('data-i18n-ph');
            if (dict[key]) {
                el.placeholder = dict[key];
            }
        });

        // 1c. Elements tagged with data-i18n-val (input values)
        document.querySelectorAll('[data-i18n-val]').forEach(el => {
            const key = el.getAttribute('data-i18n-val');
            if (dict[key]) {
                el.value = dict[key];
            }
        });

        // 2. Elements with data-en / data-vi fallback
        const baseLang = (currentLang === 'vi') ? 'vi' : 'en';
        document.querySelectorAll('[data-en], [data-vi]').forEach(el => {
            if (el.hasAttribute('data-i18n') || el.classList.contains('cat-pill-text') || el.classList.contains('cat-heading-title') || el.classList.contains('cat-desc-text') || el.classList.contains('dish-highlight-badge') || el.closest('.dish-name-heading') || el.closest('.dish-desc-text') || el.classList.contains('gallery-item-tag') || el.classList.contains('gallery-item-title') || el.classList.contains('gallery-item-desc')) {
                return;
            }
            const text = el.getAttribute('data-' + baseLang) || el.getAttribute('data-en');
            if (text) el.innerText = text;
        });

        // 3. Category 'All' button
        const pillAll = document.getElementById('catPillAllText');
        if (pillAll) {
            const countMatch = pillAll.innerText.match(/\((\d+)\)/);
            const count = countMatch ? countMatch[1] : '67';
            const allLabel = dict.cat_all || (currentLang === 'vi' ? 'Tất cả' : 'All');
            pillAll.innerText = allLabel + ' (' + count + ')';
        }

        // 4. Category pills
        document.querySelectorAll('.cat-pill-text').forEach(el => {
            const catId = el.getAttribute('data-cat-id');
            const count = el.getAttribute('data-count') || '';
            let name = '';
            if (currentLang === 'vi') {
                name = el.getAttribute('data-vi') || el.getAttribute('data-en');
            } else if (currentLang === 'en') {
                name = el.getAttribute('data-en') || el.getAttribute('data-vi');
            } else if (BAMBOO_CATS_I18N[catId] && BAMBOO_CATS_I18N[catId][currentLang]) {
                name = BAMBOO_CATS_I18N[catId][currentLang];
            } else {
                name = el.getAttribute('data-en') || el.getAttribute('data-vi');
            }
            el.innerText = count ? `${name} (${count})` : name;
        });

        // 5. Category section headings & descriptions
        document.querySelectorAll('.cat-heading-title').forEach(el => {
            const catId = el.getAttribute('data-cat-id');
            let name = '';
            if (currentLang === 'vi') {
                name = el.getAttribute('data-vi') || el.getAttribute('data-en');
            } else if (currentLang === 'en') {
                name = el.getAttribute('data-en') || el.getAttribute('data-vi');
            } else if (BAMBOO_CATS_I18N[catId] && BAMBOO_CATS_I18N[catId][currentLang]) {
                name = BAMBOO_CATS_I18N[catId][currentLang];
            } else {
                name = el.getAttribute('data-en') || el.getAttribute('data-vi');
            }
            el.innerText = name;
        });

        document.querySelectorAll('.cat-heading-sub').forEach(el => {
            if (currentLang === 'vi') {
                const catId = el.getAttribute('data-cat-id');
                const titleEl = document.querySelector(`.cat-heading-title[data-cat-id="${catId}"]`);
                const en = titleEl ? titleEl.getAttribute('data-en') : '';
                el.innerText = en ? `/ ${en}` : '';
                el.style.display = en ? 'inline' : 'none';
            } else {
                el.innerText = '';
                el.style.display = 'none';
            }
        });

        document.querySelectorAll('.cat-desc-text').forEach(el => {
            const catId = el.getAttribute('data-cat-id');
            if (BAMBOO_CAT_DESCS_I18N[catId] && BAMBOO_CAT_DESCS_I18N[catId][currentLang]) {
                el.innerText = BAMBOO_CAT_DESCS_I18N[catId][currentLang];
            } else if (currentLang === 'vi') {
                el.innerText = el.getAttribute('data-vi') || el.getAttribute('data-en') || '';
            } else {
                el.innerText = el.getAttribute('data-en') || el.getAttribute('data-vi') || '';
            }
        });

        // 6. Station tags in category headings
        document.querySelectorAll('.station-tag-label').forEach(el => {
            const st = el.getAttribute('data-station');
            if (st === 'bar') {
                el.innerText = dict.station_bar || (currentLang === 'vi' ? 'Quầy Bar' : 'Bar & Drinks');
            } else {
                el.innerText = dict.station_kitchen || (currentLang === 'vi' ? 'Bếp Nóng' : 'Woodfire & Kitchen');
            }
        });

        // 7. Dish cards (Titles, Subnames, Descriptions, Highlight Badges)
        document.querySelectorAll('.dish-name-heading').forEach(el => {
            const id = el.getAttribute('data-dish-id');
            const span = el.querySelector('span') || el;
            if (currentLang === 'vi') {
                span.innerText = span.getAttribute('data-vi') || span.getAttribute('data-en');
            } else if (currentLang === 'en') {
                span.innerText = span.getAttribute('data-en') || span.getAttribute('data-vi');
            } else if (BAMBOO_DISHES_I18N[id] && BAMBOO_DISHES_I18N[id][currentLang]) {
                span.innerText = BAMBOO_DISHES_I18N[id][currentLang].name;
            } else {
                span.innerText = span.getAttribute('data-en') || span.getAttribute('data-vi');
            }
        });

        document.querySelectorAll('.dish-subname-heading').forEach(el => {
            if (currentLang === 'vi') {
                const id = el.getAttribute('data-dish-id');
                const heading = document.querySelector(`.dish-name-heading[data-dish-id="${id}"] span`);
                const en = heading ? (heading.getAttribute('data-en') || '') : '';
                el.innerText = en;
                el.style.display = en ? 'block' : 'none';
            } else {
                el.innerText = '';
                el.style.display = 'none';
            }
        });

        document.querySelectorAll('.dish-desc-text').forEach(el => {
            const id = el.getAttribute('data-dish-id');
            const span = el.querySelector('span') || el;
            if (currentLang === 'vi') {
                span.innerText = span.getAttribute('data-vi') || span.getAttribute('data-en');
            } else if (currentLang === 'en') {
                span.innerText = span.getAttribute('data-en') || span.getAttribute('data-vi');
            } else if (BAMBOO_DISHES_I18N[id] && BAMBOO_DISHES_I18N[id][currentLang]) {
                span.innerText = BAMBOO_DISHES_I18N[id][currentLang].desc;
            } else {
                span.innerText = span.getAttribute('data-en') || span.getAttribute('data-vi');
            }
        });

        document.querySelectorAll('.dish-highlight-badge').forEach(el => {
            const rawEn = el.getAttribute('data-en') || el.getAttribute('data-tag-en') || el.innerText.trim();
            const rawVi = el.getAttribute('data-vi') || el.getAttribute('data-tag-vi') || '';
            if (BAMBOO_TAGS_I18N[rawEn] && BAMBOO_TAGS_I18N[rawEn][currentLang]) {
                el.innerText = BAMBOO_TAGS_I18N[rawEn][currentLang];
            } else if (currentLang === 'vi') {
                el.innerText = rawVi || rawEn;
            } else {
                el.innerText = rawEn || rawVi;
            }
        });

        // 8. Gallery cards on page
        document.querySelectorAll('.gallery-item-tag').forEach(el => {
            const id = el.getAttribute('data-gal-id');
            if (BAMBOO_GALLERY_I18N[id] && BAMBOO_GALLERY_I18N[id][currentLang]) {
                el.innerText = BAMBOO_GALLERY_I18N[id][currentLang].tag;
            }
        });

        document.querySelectorAll('.gallery-item-title').forEach(el => {
            const id = el.getAttribute('data-gal-id');
            if (BAMBOO_GALLERY_I18N[id] && BAMBOO_GALLERY_I18N[id][currentLang]) {
                el.innerText = BAMBOO_GALLERY_I18N[id][currentLang].title;
            }
        });

        document.querySelectorAll('.gallery-item-desc').forEach(el => {
            const id = el.getAttribute('data-gal-id');
            if (BAMBOO_GALLERY_I18N[id] && BAMBOO_GALLERY_I18N[id][currentLang]) {
                el.innerText = BAMBOO_GALLERY_I18N[id][currentLang].desc;
            }
        });

        // 9. Search input placeholder
        const searchInput = document.getElementById('menuSearchInput');
        if (searchInput && dict.menu_search_ph) {
            searchInput.placeholder = dict.menu_search_ph;
        }

        // 10. Reservation zone options
        const optBeach = document.getElementById('optResZoneBeach');
        if (optBeach && dict.res_zone_beach) optBeach.innerText = dict.res_zone_beach;
        const optIndoor = document.getElementById('optResZoneIndoor');
        if (optIndoor && dict.res_zone_indoor) optIndoor.innerText = dict.res_zone_indoor;
        const optAny = document.getElementById('optResZoneAny');
        if (optAny && dict.res_zone_any) optAny.innerText = dict.res_zone_any;

        // 11. Reservation form placeholders
        const nameInp = document.getElementById('resCustomerName');
        if (nameInp && dict.res_ph_name) nameInp.placeholder = dict.res_ph_name;
        const phoneInp = document.getElementById('resCustomerPhone');
        if (phoneInp && dict.res_ph_phone) phoneInp.placeholder = dict.res_ph_phone;
        const emailInp = document.getElementById('resEmail');
        if (emailInp && dict.res_ph_email) emailInp.placeholder = dict.res_ph_email;
        const reqInp = document.getElementById('resSpecialRequest');
        if (reqInp && dict.res_ph_requests) reqInp.placeholder = dict.res_ph_requests;

        // 12. QR Cart rendering if active
        if (IS_QR_MODE && typeof renderBambooCart === 'function') {
            renderBambooCart();
        }
    }

    function openGalleryLightbox(item) {
        const id = item.id;
        let tag = item.tag_en || item.tag_vi;
        let title = item.title_en || item.title_vi;
        let desc = item.desc_en || item.desc_vi;

        if (currentLang === 'vi') {
            tag = item.tag_vi || item.tag_en;
            title = item.title_vi || item.title_en;
            desc = item.desc_vi || item.desc_en;
        } else if (currentLang === 'en') {
            tag = item.tag_en || item.tag_vi;
            title = item.title_en || item.title_vi;
            desc = item.desc_en || item.desc_vi;
        } else if (BAMBOO_GALLERY_I18N[id] && BAMBOO_GALLERY_I18N[id][currentLang]) {
            tag = BAMBOO_GALLERY_I18N[id][currentLang].tag || tag;
            title = BAMBOO_GALLERY_I18N[id][currentLang].title || title;
            desc = BAMBOO_GALLERY_I18N[id][currentLang].desc || desc;
        }

        document.getElementById('lightboxImg').src = item.image_url || '/images/bamboo/hero-bg.jpg';
        document.getElementById('lightboxTag').innerText = tag;
        document.getElementById('lightboxTitle').innerText = title;
        document.getElementById('lightboxDesc').innerText = desc;
        new bootstrap.Modal(document.getElementById('galleryLightboxModal')).show();
    }

    function openDishDetailModal(dish) {
        currentDetailDish = dish;
        const dishId = dish.menu_id || dish.id;
        const dict = BAMBOO_I18N[currentLang] || BAMBOO_I18N['en'] || {};

        let localizedName = dish.name_en || dish.name_vi;
        let localizedDesc = dish.desc_en || dish.desc_vi;
        if (currentLang === 'vi') {
            localizedName = dish.name_vi || dish.name_en;
            localizedDesc = dish.desc_vi || dish.desc_en;
        } else if (currentLang === 'en') {
            localizedName = dish.name_en || dish.name_vi;
            localizedDesc = dish.desc_en || dish.desc_vi;
        } else if (BAMBOO_DISHES_I18N[dishId] && BAMBOO_DISHES_I18N[dishId][currentLang]) {
            localizedName = BAMBOO_DISHES_I18N[dishId][currentLang].name || dish.name_en;
            localizedDesc = BAMBOO_DISHES_I18N[dishId][currentLang].desc || dish.desc_en;
        }

        const isVi = currentLang === 'vi';
        document.getElementById('detailDishImg').src = dish.image_url || '/images/bamboo/bamboo-logo.png';

        const rawTagEn = dish.tag_en || '';
        let localizedTag = isVi ? (dish.tag_vi || dish.tag_en) : (dish.tag_en || dish.tag_vi);
        if (BAMBOO_TAGS_I18N[rawTagEn] && BAMBOO_TAGS_I18N[rawTagEn][currentLang]) {
            localizedTag = BAMBOO_TAGS_I18N[rawTagEn][currentLang];
        }
        document.getElementById('detailDishTag').innerText = localizedTag;

        const stationLabel = dish.station === 'bar' ? (dict.station_bar || 'Bar & Drinks') : (dict.station_kitchen || 'Woodfire & Kitchen');
        const catName = (BAMBOO_CATS_I18N[dish.category_id] && BAMBOO_CATS_I18N[dish.category_id][currentLang])
            ? BAMBOO_CATS_I18N[dish.category_id][currentLang]
            : (isVi ? dish.cat_vi : dish.cat_en);
        document.getElementById('detailDishCat').innerText = (catName || '') + ' • ' + stationLabel;

        document.getElementById('detailDishTitleVi').innerText = localizedName;
        document.getElementById('detailDishTitleEn').innerText = isVi ? (dish.name_en || dish.name_vi) : (dish.name_vi || dish.name_en);
        document.getElementById('detailDishPrice').innerText = formatVnd(dish.price);
        document.getElementById('detailDishPrep').innerText = dish.prep_time + ' ' + (dict.modal_prep_unit || (isVi ? 'phút' : 'mins'));
        document.getElementById('detailDishServing').innerText = isVi ? dish.serving_vi : dish.serving_en;
        document.getElementById('detailDishDesc').innerText = localizedDesc;

        const rawIng = (isVi ? dish.ingredients_vi : dish.ingredients_en) || '';
        const parts = rawIng.split(',').map(s => s.trim()).filter(Boolean);
        if (parts.length > 1) {
            document.getElementById('detailDishIngredients').innerHTML = parts.map(p =>
                `<span class="badge bg-white text-dark border me-1 mb-1 px-2 py-1 fw-normal">${p}</span>`
            ).join('');
        } else {
            document.getElementById('detailDishIngredients').innerText = rawIng;
        }

        const qtyInput = document.getElementById('detailDishQty');
        if (qtyInput) qtyInput.value = 1;

        const addBtn = document.getElementById('btnDetailAddToCart');
        if (addBtn) {
            if (dish.is_sold_out) {
                addBtn.disabled = true;
                addBtn.classList.add('disabled', 'btn-secondary');
                addBtn.classList.remove('btn-warning');
                addBtn.innerHTML = `<i class="fa-solid fa-ban me-1"></i> ${isVi ? 'ĐÃ BÁN HẾT HÔM NAY' : 'SOLD OUT TODAY'}`;
            } else {
                addBtn.disabled = false;
                addBtn.classList.remove('disabled', 'btn-secondary');
                addBtn.classList.add('btn-warning');
                addBtn.innerHTML = `<i class="fa-solid fa-plus me-1"></i> <span data-i18n="modal_btn_add_table">${isVi ? 'Thêm vào gọi món' : 'Add to Order'}</span>`;
                addBtn.onclick = function () {
                    const qty = parseInt(document.getElementById('detailDishQty')?.value || '1') || 1;
                    for (let i = 0; i < qty; i++) {
                        addToBambooCart(dish.menu_id, dish.name_vi, dish.name_en, dish.price, dish.station, dish.image_url, true);
                    }
                    saveAndRefreshCart();
                    showBambooToast((isVi ? `Đã thêm ${qty}x ` : `Added ${qty}x `) + (isVi ? dish.name_vi : dish.name_en));
                    bootstrap.Modal.getInstance(document.getElementById('dishDetailModal'))?.hide();
                };
            }
        }

        // PHƯƠNG ÁN 3: Render AI Food & Drink Pairing inside Dish Detail Modal
        if (typeof renderDetailAiPairing === 'function') {
            renderDetailAiPairing(dish);
        }

        new bootstrap.Modal(document.getElementById('dishDetailModal')).show();
    }

    function adjustDetailQty(delta) {
        const el = document.getElementById('detailDishQty');
        if (!el) return;
        const next = Math.max(1, (parseInt(el.value) || 1) + delta);
        el.value = next;
    }

    function selectPreferredZone(zoneCode) {
        const sel = document.getElementById('resZone');
        if (sel) sel.value = zoneCode;
    }

    async function submitTableReservation(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitReservation');
        const alertBox = document.getElementById('reservationSuccessAlert');
        const isVi = (currentLang === 'vi');
        const dict = BAMBOO_I18N[currentLang] || BAMBOO_I18N['en'] || {};

        const name = document.getElementById('resCustomerName').value.trim();
        const phone = document.getElementById('resCustomerPhone').value.trim();
        const email = document.getElementById('resEmail').value.trim();
        const date = document.getElementById('resDate').value;
        const time = document.getElementById('resTime').value;
        const guests = parseInt(document.getElementById('resGuests').value) || 2;
        const zone = document.getElementById('resZone').value;
        const notes = document.getElementById('resSpecialRequest').value.trim();

        if (!name || !phone || !date) {
            alert(dict.msg_fill_required || (isVi ? 'Vui lòng nhập đầy đủ Họ tên, Số điện thoại và Ngày đặt bàn!' : 'Please enter your full name, phone number, and reservation date!'));
            return;
        }

        const originalBtnHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-1"></i> ${dict.msg_processing || 'Processing...'}`;

        const payload = {
            customer_name: name,
            customer_phone: phone,
            customer_email: email,
            reservation_date: date,
            reservation_time: time,
            guest_count: guests,
            preferred_zone: zone,
            special_request: notes,
            locale: currentLang || 'en'
        };

        try {
            const res = await fetch('/bamboo/api/reservation/book', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': BAMBOO_CSRF
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.ok) {
                const r = data.reservation || {};

                // 1. Populate Pop-up Modal with reservation details & requested language
                document.getElementById('resModalTitle').innerText = dict.res_modal_title || 'Table Reservation Confirmed!';
                document.getElementById('resModalSubtitle').innerText = dict.res_modal_subtitle || 'Woodfire Seafood & Sunset Dining at Ong Lang Beach';
                document.getElementById('resModalCodeLabel').innerText = dict.res_modal_code_lbl || 'Reservation Booking Code';
                document.getElementById('resModalCode').innerText = '#' + (r.reservation_code || data.reservation_code);
                document.getElementById('resModalStatusBadge').innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> ' + (dict.res_modal_status || 'CONFIRMED & RESERVED');

                document.getElementById('resLblGuest').innerText = '👤 ' + (dict.res_modal_guest || 'Guest Name:');
                document.getElementById('resValName').innerText = r.customer_name || name;

                document.getElementById('resLblPhone').innerText = '📞 ' + (dict.res_modal_phone || 'Phone Number:');
                document.getElementById('resValPhone').innerText = r.customer_phone || phone;

                document.getElementById('resLblDate').innerText = '📅 ' + (dict.res_modal_date || 'Dining Date:');
                document.getElementById('resValDate').innerText = r.reservation_date || date;

                document.getElementById('resLblTime').innerText = '⏰ ' + (dict.res_modal_time || 'Arrival Time:');
                document.getElementById('resValTime').innerText = r.reservation_time || time;

                document.getElementById('resLblParty').innerText = '👥 ' + (dict.res_modal_party || 'Party Size:');
                document.getElementById('resValParty').innerText = (r.guest_count || guests) + ' ' + (dict.res_modal_party_unit || 'guests');

                document.getElementById('resLblZone').innerText = '🌴 ' + (dict.res_modal_zone || 'Seating Area:');
                let displayZone = r.preferred_zone_label;
                if (!displayZone) {
                    displayZone = (zone === 'beach') ? dict.res_zone_beach : ((zone === 'indoor') ? dict.res_zone_indoor : dict.res_zone_any);
                }
                document.getElementById('resValZone').innerText = displayZone || zone;

                document.getElementById('resLblNotes').innerText = '📝 ' + (dict.res_modal_notes || 'Special Requests:');
                document.getElementById('resValNotes').innerText = r.special_request || notes || (dict.res_modal_notes_none || 'None');

                document.getElementById('resModalNoticeTitle').innerText = dict.res_modal_notice_title || 'Important Notes for Your Visit:';
                document.getElementById('resModalNoticeText').innerHTML = dict.res_modal_notice_text || 'Your reserved table will be held with priority for 15 – 20 minutes...';

                const emailNoticeEl = document.getElementById('resModalEmailNotice');
                if (email) {
                    emailNoticeEl.innerHTML = '<i class="fa-solid fa-envelope-circle-check me-1"></i> ' + (dict.res_modal_email_sent || 'A confirmation email has been sent to: ') + '<strong>' + email + '</strong>';
                    emailNoticeEl.classList.remove('d-none');
                } else {
                    emailNoticeEl.classList.add('d-none');
                }

                if (document.getElementById('resModalBtnZalo')) {
                    document.getElementById('resModalBtnZalo').innerText = dict.res_modal_btn_zalo || 'Chat Zalo';
                }
                if (document.getElementById('resModalBtnWhatsapp')) {
                    document.getElementById('resModalBtnWhatsapp').innerText = dict.res_modal_btn_whatsapp || 'WhatsApp';
                }
                if (document.getElementById('resModalBtnMaps')) {
                    document.getElementById('resModalBtnMaps').innerText = dict.res_modal_btn_maps || 'Google Maps';
                }
                if (document.getElementById('resModalBtnDone')) {
                    document.getElementById('resModalBtnDone').innerText = dict.res_modal_btn_done || 'Done';
                }
                if (document.getElementById('resModalFooterText')) {
                    document.getElementById('resModalFooterText').innerText = 'Bamboo Restaurant • ' + (dict.footer_brand_sub || 'Ong Lang Beach, Phu Quoc');
                }

                if (data.contact_channels) {
                    const ch = data.contact_channels;
                    const aZalo = document.getElementById('resModalBtnZalo')?.closest('a');
                    if (aZalo && ch.zalo_url) aZalo.href = ch.zalo_url;
                    const aWa = document.getElementById('resModalBtnWhatsapp')?.closest('a');
                    if (aWa && ch.whatsapp_url) aWa.href = ch.whatsapp_url;
                }

                // Hạng mục 2: Xử lý hiển thị thông tin Đặt Cọc Hoàng Hôn (nếu có yêu cầu)
                const depBox = document.getElementById('resModalDepositBox');
                if (data.deposit && data.deposit.required && data.deposit.vietqr_url) {
                    depBox.classList.remove('d-none');
                    document.getElementById('resModalDepositQr').src = data.deposit.vietqr_url;
                    document.getElementById('resModalDepositAmount').innerText = (Number(data.deposit.amount) || 200000).toLocaleString('vi-VN') + ' ₫';
                    document.getElementById('resModalDepositBank').innerText = data.deposit.bank_short_name || 'ICB';
                    document.getElementById('resModalDepositAcc').innerText = data.deposit.bank_account || '106877259008';
                    document.getElementById('resModalDepositHolder').innerText = data.deposit.bank_holder || 'TA NGOC THU';
                    document.getElementById('resModalDepositMemo').innerText = data.deposit.memo || ('BAMBOO COC ' + (r.reservation_code || data.reservation_code));
                } else if (depBox) {
                    depBox.classList.add('d-none');
                }

                // 2. Trigger the Pop-up Modal
                const successModal = new bootstrap.Modal(document.getElementById('reservationSuccessModal'));
                successModal.show();

                // 3. Update persistent inline alert & toast
                alertBox.classList.remove('d-none');
                alertBox.innerHTML = `
                    <div class="fw-bold fs-6 mb-1"><i class="fa-solid fa-circle-check me-1"></i> ${data.message}</div>
                    <div class="small">${isVi ? 'Mã phiếu giữ bàn:' : 'Booking Code:'} <strong>${r.reservation_code || data.reservation_code}</strong> • ${isVi ? 'Khu vực:' : 'Area:'} <strong>${r.preferred_zone_label || zone}</strong> • ${isVi ? 'Thời gian:' : 'Time:'} <strong>${r.reservation_time || time} ${r.reservation_date || date}</strong> (${r.guest_count || guests} ${dict.res_modal_party_unit || 'guests'}).</div>
                `;
                showBambooToast('🎉 ' + data.message);

                // 4. Reset form inputs
                document.getElementById('resSpecialRequest').value = '';
            } else {
                alert(data.message || (isVi ? 'Không thể đặt bàn, vui lòng thử lại!' : 'Reservation failed, please try again!'));
            }
        } catch (err) {
            alert(isVi ? ('Không thể kết nối máy chủ, vui lòng gọi Hotline ' + @json($phoneDisplay)) : ('Could not connect to server, please call Hotline ' + @json($phoneDisplay)));
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalBtnHtml;
        }
    }

    // ==========================================
    // SUNSET BEACH VIP RESERVATION MODAL (POPUP FORM WITH DEPOSIT)
    // ==========================================
    function openSunsetReservationModal() {
        setBambooLang(currentLang || 'en');
        const modalEl = document.getElementById('modalSunsetReservation');
        if (modalEl) {
            new bootstrap.Modal(modalEl).show();
        }
    }

    async function submitSunsetReservation(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitSunsetRes');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Đang khởi tạo mã giữ bàn & VietQR...';

        const name = document.getElementById('sunsetCustomerName')?.value || '';
        const phone = document.getElementById('sunsetCustomerPhone')?.value || '';
        const date = document.getElementById('sunsetDate')?.value || '';
        const time = document.getElementById('sunsetTime')?.value || '17:30';
        const guests = document.getElementById('sunsetGuests')?.value || '2';
        const email = document.getElementById('sunsetEmail')?.value || '';
        const notes = document.getElementById('sunsetSpecialRequest')?.value || '';

        try {
            const res = await fetch('/bamboo/api/reservation/book', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': BAMBOO_CSRF
                },
                body: JSON.stringify({
                    customer_name: name,
                    customer_phone: phone,
                    reservation_date: date,
                    reservation_time: time,
                    guest_count: guests,
                    preferred_zone: 'beach',
                    is_sunset_deposit: 1,
                    customer_email: email,
                    special_request: notes,
                    locale: currentLang || 'vi'
                })
            });

            const data = await res.json();
            if (data.ok) {
                // Hide Sunset Modal
                bootstrap.Modal.getInstance(document.getElementById('modalSunsetReservation'))?.hide();

                // Open Success Modal with Deposit VietQR
                const r = data.reservation || {};
                document.getElementById('resValName').innerText = r.customer_name || name;
                document.getElementById('resValPhone').innerText = r.customer_phone || phone;
                document.getElementById('resValDate').innerText = r.reservation_date || date;
                document.getElementById('resValTime').innerText = r.reservation_time || time;
                document.getElementById('resValParty').innerText = (r.guest_count || guests) + ' khách';
                document.getElementById('resValZone').innerText = '🏖️ Khu Bãi Cát Ven Biển (Ngắm Hoàng Hôn)';
                document.getElementById('resValNotes').innerText = notes || 'Không có';
                document.getElementById('resModalCode').innerText = '#' + (r.reservation_code || data.reservation_code);

                const depBox = document.getElementById('resModalDepositBox');
                const dep = data.deposit || {};
                if (depBox && (dep.required || r.deposit_required)) {
                    depBox.classList.remove('d-none');
                    document.getElementById('resModalDepositAmount').innerText = formatVnd(dep.amount || r.deposit_amount || 200000);
                    document.getElementById('resModalDepositBank').innerText = dep.bank_short_name || 'ICB (VietinBank)';
                    document.getElementById('resModalDepositAcc').innerText = dep.bank_account || '106877259008';
                    document.getElementById('resModalDepositHolder').innerText = dep.bank_holder || 'TA NGOC THU';
                    document.getElementById('resModalDepositMemo').innerText = dep.memo || ('BAMBOO COC ' + (r.reservation_code || ''));
                    if (dep.vietqr_url) {
                        document.getElementById('resModalDepositQr').src = dep.vietqr_url;
                    }
                }

                if (data.contact_channels) {
                    const ch = data.contact_channels;
                    const aZalo = document.getElementById('resModalBtnZalo')?.closest('a');
                    if (aZalo && ch.zalo_url) aZalo.href = ch.zalo_url;
                    const aWa = document.getElementById('resModalBtnWhatsapp')?.closest('a');
                    if (aWa && ch.whatsapp_url) aWa.href = ch.whatsapp_url;
                }

                new bootstrap.Modal(document.getElementById('reservationSuccessModal')).show();
                showBambooToast('🎉 Đặt bàn hoàng hôn thành công! Vui lòng chuyển cọc để hoàn tất giữ chỗ.');
            } else {
                alert(data.message || 'Lỗi khi gửi yêu cầu đặt bàn');
            }
        } catch (err) {
            alert('Lỗi kết nối máy chủ');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    function filterBambooCategory(catKey, btn) {
        document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');

        document.querySelectorAll('.bamboo-category-block').forEach(sec => {
            if (catKey === 'all' || sec.getAttribute('data-cat-group') === catKey) {
                sec.classList.remove('d-none');
            } else {
                sec.classList.add('d-none');
            }
        });
    }

    function stripVi(str) {
        return (str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase();
    }

    function filterBambooSearch(query) {
        const q = stripVi(query.trim());
        document.querySelectorAll('.bamboo-dish-col').forEach(col => {
            const hay = stripVi(col.getAttribute('data-search') || '');
            col.classList.toggle('d-none', q.length > 0 && !hay.includes(q));
        });
    }

    function addToBambooCart(menuId, nameVi, nameEn, price, station, imageUrl, silent = false) {
        if (!IS_QR_MODE) return;
        const existing = bambooCart.find(i => i.menu_id === menuId);
        if (existing) {
            existing.qty += 1;
        } else {
            bambooCart.push({
                menu_id: menuId,
                name_vi: nameVi,
                name_en: nameEn,
                price: price,
                qty: 1,
                note: '',
                printer_station: station,
                image_url: imageUrl
            });
        }
        if (!silent) {
            saveAndRefreshCart();
            showBambooToast((currentLang === 'vi' ? 'Đã thêm: ' : 'Added: ') + (currentLang === 'vi' ? nameVi : nameEn));
        }
    }

    function updateCartQty(menuId, delta) {
        const idx = bambooCart.findIndex(i => i.menu_id === menuId);
        if (idx === -1) return;
        bambooCart[idx].qty += delta;
        if (bambooCart[idx].qty <= 0) {
            bambooCart.splice(idx, 1);
        }
        saveAndRefreshCart();
    }

    function updateCartItemNote(menuId, note) {
        const item = bambooCart.find(i => i.menu_id === menuId);
        if (item) {
            item.note = note;
            localStorage.setItem('bamboo_cart_v1', JSON.stringify(bambooCart));
        }
    }

    function saveAndRefreshCart() {
        localStorage.setItem('bamboo_cart_v1', JSON.stringify(bambooCart));
        renderBambooCart();
    }

    function renderBambooCart() {
        if (!IS_QR_MODE) return;
        const totalQty = bambooCart.reduce((s, i) => s + i.qty, 0);
        const totalAmount = bambooCart.reduce((s, i) => s + (i.qty * i.price), 0);

        const bar = document.getElementById('floatingCartBar');
        if (bar) {
            bar.classList.toggle('d-none', totalQty === 0);
            document.getElementById('floatingCartCount').innerText = totalQty;
            document.getElementById('floatingCartTotal').innerText = formatVnd(totalAmount);
        }
        const drawerTotal = document.getElementById('drawerCartTotal');
        if (drawerTotal) drawerTotal.innerText = formatVnd(totalAmount);

        const listEl = document.getElementById('bambooCartItemsList');
        if (!listEl) return;

        if (bambooCart.length === 0) {
            listEl.innerHTML = `<div class="text-center text-muted py-5">${currentLang === 'vi' ? 'Chưa có món nào trong giỏ' : 'Your order cart is empty'}</div>`;
            return;
        }

        listEl.innerHTML = bambooCart.map(item => `
            <div class="border rounded-3 p-2 mb-2 bg-white shadow-sm">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-bold small">${currentLang === 'vi' ? item.name_vi : item.name_en}</div>
                        <div class="text-danger fw-semibold small">${formatVnd(item.price * item.qty)}</div>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" onclick="updateCartQty(${item.menu_id}, -1)">-</button>
                        <span class="btn btn-light disabled fw-bold text-dark">${item.qty}</span>
                        <button type="button" class="btn btn-outline-danger" onclick="updateCartQty(${item.menu_id}, 1)">+</button>
                    </div>
                </div>
                <input type="text" class="form-control form-control-sm mt-1" style="font-size:0.76rem;"
                    placeholder="${currentLang === 'vi' ? 'Ghi chú món (ít cay, không hành, đá riêng...)' : 'Item note (less spicy, ice on side...)'}"
                    value="${item.note || ''}"
                    onchange="updateCartItemNote(${item.menu_id}, this.value)">
            </div>
        `).join('');

        if (typeof renderCartAiUpsell === 'function') {
            renderCartAiUpsell();
        }
    }

    // =========================================================================
    // PHƯƠNG ÁN 3: AI GỢI Ý BÁN KÈM & GHÉP ĐÔI MÓN ĂN - ĐỒ UỐNG (SMART PAIRING)
    // =========================================================================
    @php
        $bambooAllDishesData = $menus->map(function($d) {
            return [
                'menu_id' => intval($d->menu_id),
                'name_vi' => $d->menu_name_vi ?: $d->menu_name,
                'name_en' => $d->menu_name,
                'price' => floatval($d->menu_price),
                'station' => $d->printer_station ?: 'kitchen',
                'category_id' => intval($d->category_id ?? 0),
                'image_url' => $d->image_url ?: '/images/bamboo/bamboo-logo.png',
                'is_sold_out' => !empty($d->is_sold_out),
            ];
        })->values();
    @endphp
    const BAMBOO_ALL_DISHES = @json($bambooAllDishesData);

    function getSmartPairingsForDish(dish) {
        if (!BAMBOO_ALL_DISHES || BAMBOO_ALL_DISHES.length === 0) return [];
        const available = BAMBOO_ALL_DISHES.filter(d => !d.is_sold_out && Number(d.menu_id) !== Number(dish.menu_id));
        const isVi = (currentLang === 'vi');
        const results = [];

        if (dish.station === 'bar') {
            // Viewing a drink -> suggest signature grilled seafood & crispy starters
            const food = available.filter(d => d.station !== 'bar');
            const pick1 = food.find(d => (d.name_vi || '').toLowerCase().includes('nem')) || food[0];
            const pick2 = food.find(d => (d.name_vi || '').toLowerCase().includes('cá') || (d.name_vi || '').toLowerCase().includes('tôm')) || food[1];
            const pick3 = food.find(d => (d.name_vi || '').toLowerCase().includes('mực') || (d.name_vi || '').toLowerCase().includes('khoai')) || food[2];
            [pick1, pick2, pick3].forEach(p => {
                if (p && !results.some(r => r.menu_id === p.menu_id)) {
                    results.push({
                        ...p,
                        reason: isVi ? '🔥 Món nhắm chuẩn vị cùng đồ uống mát lạnh' : '🔥 Perfect food pairing with chilled drinks'
                    });
                }
            });
        } else {
            // Viewing a food dish -> suggest refreshing tropical drink / beer + 1 side dish / starter
            const drinks = available.filter(d => d.station === 'bar');
            const foods = available.filter(d => d.station !== 'bar');
            const coconut = drinks.find(d => (d.name_vi || '').toLowerCase().includes('dừa') || (d.name_en || '').toLowerCase().includes('coconut')) || drinks[0];
            const beer = drinks.find(d => (d.name_vi || '').toLowerCase().includes('bia') || (d.name_en || '').toLowerCase().includes('beer')) || drinks[1];
            const side = foods.find(d => (d.name_vi || '').toLowerCase().includes('cơm') || (d.name_vi || '').toLowerCase().includes('nem') || (d.name_vi || '').toLowerCase().includes('khoai')) || foods[0];

            if (coconut) {
                results.push({
                    ...coconut,
                    reason: isVi ? '🥥 Thanh mát giải nhiệt, cân bằng vị nướng củi' : '🥥 Refreshing island coconut balances woodfire flavors'
                });
            }
            if (beer && (!coconut || beer.menu_id !== coconut.menu_id)) {
                results.push({
                    ...beer,
                    reason: isVi ? '🍺 Bia ướp lạnh cực hợp với hải sản nướng' : '🍺 Ice-cold beer pairs best with grilled seafood'
                });
            }
            if (side) {
                results.push({
                    ...side,
                    reason: isVi ? '🍽️ Món ăn kèm được 85% thực khách gọi thêm' : '🍽️ Most popular side dish ordered together'
                });
            }
        }
        return results.slice(0, 3);
    }

    function renderDetailAiPairing(dish) {
        const box = document.getElementById('detailDishAiPairingBox');
        const list = document.getElementById('detailAiPairingList');
        const titleEl = document.getElementById('detailAiPairingTitle');
        if (!box || !list) return;

        const pairings = getSmartPairingsForDish(dish);
        if (pairings.length === 0) {
            box.classList.add('d-none');
            return;
        }

        const isVi = (currentLang === 'vi');
        if (titleEl) {
            titleEl.innerText = isVi
                ? 'Có thể bạn quan tâm:'
                : "Chef's Pairing — Best Enjoyed With:";
        }

        box.classList.remove('d-none');
        list.innerHTML = pairings.map(p => {
            const pName = isVi ? p.name_vi : p.name_en;
            const safeVi = (p.name_vi || '').replace(/'/g, "\\'");
            const safeEn = (p.name_en || '').replace(/'/g, "\\'");
            const safeImg = (p.image_url || '/images/bamboo/bamboo-logo.png').replace(/'/g, "\\'");
            return `
                <div class="d-flex justify-content-between align-items-center bg-white rounded-3 p-2 border shadow-xs">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <img src="${p.image_url}" alt="${pName}" style="width: 38px; height: 38px; object-fit: cover; border-radius: 8px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                        <div class="min-w-0">
                            <div class="fw-bold small text-dark text-truncate">${pName}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">${p.reason}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
                        <span class="fw-bold text-danger small">${formatVnd(p.price)}</span>
                        ${IS_QR_MODE ? `
                            <button type="button" class="btn btn-sm btn-warning fw-bold text-dark py-1 px-2" style="font-size: 0.72rem;"
                                onclick="addToBambooCart(${p.menu_id}, '${safeVi}', '${safeEn}', ${p.price}, '${p.station}', '${safeImg}')">
                                <i class="fa-solid fa-plus"></i> ${isVi ? 'Thêm' : 'Add'}
                            </button>
                        ` : `<span class="badge bg-success-subtle text-success border border-success" style="font-size: 0.65rem;">${isVi ? 'Đề xuất' : 'Recommended'}</span>`}
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderCartAiUpsell() {
        const box = document.getElementById('bambooCartAiUpsellBox');
        const list = document.getElementById('bambooCartAiUpsellList');
        const titleEl = document.getElementById('cartAiUpsellTitle');
        if (!box || !list) return;

        if (!bambooCart || bambooCart.length === 0) {
            box.classList.add('d-none');
            return;
        }

        const inCartIds = new Set(bambooCart.map(i => Number(i.menu_id)));
        const hasDrink = bambooCart.some(i => i.printer_station === 'bar');
        const isVi = (currentLang === 'vi');

        const available = (BAMBOO_ALL_DISHES || []).filter(d => !d.is_sold_out && !inCartIds.has(Number(d.menu_id)));
        let suggestions = [];

        if (!hasDrink) {
            // Cart has food but no drinks -> prioritize drinks + 1 starter
            const drinks = available.filter(d => d.station === 'bar');
            const foods = available.filter(d => d.station !== 'bar');
            suggestions = [...drinks.slice(0, 3), ...foods.slice(0, 1)];
            if (titleEl) {
                titleEl.innerText = isVi
                    ? '🍹 Bạn chưa chọn đồ uống! Có thể bạn quan tâm:'
                    : '🍹 Complete your meal with refreshing island drinks:';
            }
        } else {
            // Mix of best-selling sides & drinks
            const foods = available.filter(d => d.station !== 'bar');
            const drinks = available.filter(d => d.station === 'bar');
            suggestions = [...foods.slice(0, 2), ...drinks.slice(0, 2)];
            if (titleEl) {
                titleEl.innerText = isVi
                    ? 'Có thể bạn quan tâm:'
                    : 'Smart Suggestions — Popular Additions:';
            }
        }

        if (suggestions.length === 0) {
            box.classList.add('d-none');
            return;
        }

        box.classList.remove('d-none');
        list.innerHTML = suggestions.slice(0, 4).map(s => {
            const sName = isVi ? s.name_vi : s.name_en;
            const safeVi = (s.name_vi || '').replace(/'/g, "\\'");
            const safeEn = (s.name_en || '').replace(/'/g, "\\'");
            const safeImg = (s.image_url || '/images/bamboo/bamboo-logo.png').replace(/'/g, "\\'");
            return `
                <div class="bg-white rounded-3 p-2 border shadow-xs d-flex flex-column justify-content-between" style="min-width: 155px; max-width: 165px; flex-shrink: 0;">
                    <div>
                        <div class="d-flex align-items-center gap-1 mb-1">
                            <img src="${s.image_url}" style="width: 28px; height: 28px; object-fit: cover; border-radius: 6px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.74rem;" title="${sName}">${sName}</div>
                        </div>
                        <div class="text-danger fw-bold" style="font-size: 0.72rem;">${formatVnd(s.price)}</div>
                    </div>
                    <button type="button" class="btn btn-xs btn-warning text-dark fw-bold w-100 mt-1 py-1" style="font-size: 0.7rem;"
                        onclick="addToBambooCart(${s.menu_id}, '${safeVi}', '${safeEn}', ${s.price}, '${s.station}', '${safeImg}')">
                        <i class="fa-solid fa-plus me-1"></i>${isVi ? 'Thêm ngay' : 'Add'}
                    </button>
                </div>
            `;
        }).join('');
    }

    async function submitBambooOrder() {
        if (!IS_QR_MODE || bambooCart.length === 0 || !ACTIVE_TABLE_ID) return;

        const payload = {
            order_type: 'dinein',
            order_source: 'qr',
            table_id: ACTIVE_TABLE_ID,
            order_note: document.getElementById('bambooOrderNote')?.value || '',
            items: bambooCart
        };

        const btn = document.getElementById('btnSubmitBambooOrder');
        btn.disabled = true;

        try {
            const res = await fetch('/bamboo/api/order/place', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': BAMBOO_CSRF
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.ok) {
                bambooCart = [];
                saveAndRefreshCart();
                document.getElementById('bambooOrderNote').value = '';
                bootstrap.Offcanvas.getInstance(document.getElementById('bambooCartDrawer'))?.hide();
                showBambooToast('🎉 ' + data.message);
                setTimeout(() => window.location.reload(), 1400);
            } else {
                alert(data.message || 'Có lỗi xảy ra');
            }
        } catch (err) {
            const offlineQueue = JSON.parse(localStorage.getItem('bamboo_offline_orders') || '[]');
            offlineQueue.push({ ...payload, queued_at: new Date().toISOString() });
            localStorage.setItem('bamboo_offline_orders', JSON.stringify(offlineQueue));
            bambooCart = [];
            saveAndRefreshCart();
            showBambooToast('📶 Mạng yếu: Đơn đã lưu vào hàng đợi Offline và sẽ tự gửi ngay khi có mạng!');
        } finally {
            btn.disabled = false;
        }
    }

    async function triggerTableServiceCall(callType) {
        if (!IS_QR_MODE || !ACTIVE_TABLE_ID) return;
        try {
            const res = await fetch('/bamboo/api/table/call', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': BAMBOO_CSRF
                },
                body: JSON.stringify({ table_id: ACTIVE_TABLE_ID, call_type: callType })
            });
            const data = await res.json();
            showBambooToast('🔔 ' + (data.message || 'Đã gửi yêu cầu hỗ trợ!'));
        } catch (e) {
            showBambooToast('Đã ghi nhận yêu cầu!');
        }
    }

    const BAMBOO_RESERVATION_TIME_SLOTS = [
        { value: '11:00', labelEn: '11:00 AM (Lunch)', labelVi: '11:00 Trưa (Bữa trưa)' },
        { value: '11:30', labelEn: '11:30 AM (Lunch)', labelVi: '11:30 Trưa (Bữa trưa)' },
        { value: '12:00', labelEn: '12:00 PM (Lunch)', labelVi: '12:00 Trưa (Bữa trưa)' },
        { value: '12:30', labelEn: '12:30 PM (Lunch)', labelVi: '12:30 Trưa (Bữa trưa)' },
        { value: '13:00', labelEn: '01:00 PM (Lunch)', labelVi: '13:00 Chiều (Bữa trưa)' },
        { value: '13:30', labelEn: '01:30 PM (Lunch)', labelVi: '13:30 Chiều (Bữa trưa)' },
        { value: '14:00', labelEn: '02:00 PM (Lunch)', labelVi: '14:00 Chiều (Bữa trưa)' },
        { value: '17:00', labelEn: '05:00 PM (Sunset)', labelVi: '17:00 Chiều (Hoàng hôn)' },
        { value: '17:30', labelEn: '05:30 PM (Sunset)', labelVi: '17:30 Chiều (Hoàng hôn)' },
        { value: '18:00', labelEn: '06:00 PM (Sunset)', labelVi: '18:00 Tối (Hoàng hôn)' },
        { value: '18:30', labelEn: '06:30 PM (Dinner)', labelVi: '18:30 Tối (Bữa tối)' },
        { value: '19:00', labelEn: '07:00 PM (Dinner)', labelVi: '19:00 Tối (Bữa tối)' },
        { value: '19:30', labelEn: '07:30 PM (Dinner)', labelVi: '19:30 Tối (Bữa tối)' },
        { value: '20:00', labelEn: '08:00 PM (Dinner)', labelVi: '20:00 Tối (Bữa tối)' },
        { value: '20:30', labelEn: '08:30 PM (Dinner)', labelVi: '20:30 Tối (Bữa tối)' },
        { value: '21:00', labelEn: '09:00 PM (Dinner)', labelVi: '21:00 Tối (Bữa tối)' },
    ];

    const BAMBOO_SUNSET_TIME_SLOTS = [
        { value: '16:30', labelEn: '04:30 PM (Golden Hour)', labelVi: '16:30 (Bắt đầu Giờ Vàng)' },
        { value: '17:00', labelEn: '05:00 PM (Soft Sun)', labelVi: '17:00 (Nắng dịu đẹp)' },
        { value: '17:30', labelEn: '05:30 PM (🌅 Peak Sunset)', labelVi: '17:30 (🌅 Hoàng Hôn Đẹp Nhất)' },
        { value: '18:00', labelEn: '06:00 PM (Romantic Dusk)', labelVi: '18:00 (Chạng vạng lãng mạn)' },
        { value: '18:30', labelEn: '06:30 PM (Lantern Glow)', labelVi: '18:30 (Đèn lồng lung linh)' },
        { value: '19:00', labelEn: '07:00 PM (Evening Breeze)', labelVi: '19:00 (Gió biển ban tối)' },
        { value: '19:30', labelEn: '07:30 PM (Beachside Dinner)', labelVi: '19:30 (Bữa tối bãi cát)' },
    ];

    function refreshReservationTimeSlots() {
        const dateInput = document.getElementById('resDate');
        const timeSelect = document.getElementById('resTime');
        if (!dateInput || !timeSelect) return;

        const selectedDate = dateInput.value;
        const now = new Date();
        const todayStr = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Ho_Chi_Minh' }).format(now);

        const vnFormatter = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Ho_Chi_Minh', hour: '2-digit', minute: '2-digit', hour12: false });
        const parts = vnFormatter.format(now).split(':');
        // Buffer 15 minutes ahead of current time
        const currentVnMinutes = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) + 15;

        const isToday = (selectedDate === todayStr);
        const isVi = (currentLang === 'vi');

        const prevVal = timeSelect.value;
        timeSelect.innerHTML = '';
        let validCount = 0;
        let defaultVal = null;

        BAMBOO_RESERVATION_TIME_SLOTS.forEach(slot => {
            const sp = slot.value.split(':');
            const slotMin = parseInt(sp[0], 10) * 60 + parseInt(sp[1], 10);

            if (isToday && slotMin < currentVnMinutes) {
                return;
            }

            const opt = document.createElement('option');
            opt.value = slot.value;
            opt.textContent = isVi ? slot.labelVi : slot.labelEn;
            if (!defaultVal) defaultVal = slot.value;
            if (slot.value === '18:30' || (!defaultVal && slot.value >= '17:30')) {
                opt.selected = true;
            }
            timeSelect.appendChild(opt);
            validCount++;
        });

        if (validCount === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.disabled = true;
            opt.selected = true;
            opt.textContent = isVi ? '⚠️ Đã qua giờ nhận bàn hôm nay (Vui lòng chọn ngày mai)' : '⚠️ Past operating hours for today (Please choose tomorrow)';
            timeSelect.appendChild(opt);
        } else if (prevVal && timeSelect.querySelector(`option[value="${prevVal}"]`)) {
            timeSelect.value = prevVal;
        } else if (defaultVal && !timeSelect.value) {
            timeSelect.value = defaultVal;
        }
    }

    function refreshSunsetTimeSlots() {
        const dateInput = document.getElementById('sunsetDate');
        const timeSelect = document.getElementById('sunsetTime');
        if (!dateInput || !timeSelect) return;

        const selectedDate = dateInput.value;
        const now = new Date();
        const todayStr = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Ho_Chi_Minh' }).format(now);

        const vnFormatter = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Ho_Chi_Minh', hour: '2-digit', minute: '2-digit', hour12: false });
        const parts = vnFormatter.format(now).split(':');
        const currentVnMinutes = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) + 15;

        const isToday = (selectedDate === todayStr);
        const isVi = (currentLang === 'vi');

        const prevVal = timeSelect.value;
        timeSelect.innerHTML = '';
        let validCount = 0;
        let defaultVal = null;

        BAMBOO_SUNSET_TIME_SLOTS.forEach(slot => {
            const sp = slot.value.split(':');
            const slotMin = parseInt(sp[0], 10) * 60 + parseInt(sp[1], 10);

            if (isToday && slotMin < currentVnMinutes) {
                return;
            }

            const opt = document.createElement('option');
            opt.value = slot.value;
            opt.textContent = isVi ? slot.labelVi : slot.labelEn;
            if (!defaultVal) defaultVal = slot.value;
            if (slot.value === '17:30') opt.selected = true;
            timeSelect.appendChild(opt);
            validCount++;
        });

        if (validCount === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.disabled = true;
            opt.selected = true;
            opt.textContent = isVi ? '⚠️ Đã qua giờ đón hoàng hôn hôm nay (Vui lòng chọn ngày mai)' : '⚠️ Past sunset hours for today (Please choose tomorrow)';
            timeSelect.appendChild(opt);
        } else if (prevVal && timeSelect.querySelector(`option[value="${prevVal}"]`)) {
            timeSelect.value = prevVal;
        } else if (defaultVal && !timeSelect.value) {
            timeSelect.value = defaultVal;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        setBambooLang(currentLang);
        refreshReservationTimeSlots();
        refreshSunsetTimeSlots();
        if (IS_QR_MODE) renderBambooCart();
    });
</script>
