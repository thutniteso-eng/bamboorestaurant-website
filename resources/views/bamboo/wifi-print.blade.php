<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thẻ Để Bàn Quét Mã QR Wi-Fi Tự Động — Bamboo Restaurant Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Be Vietnam Pro', system-ui, sans-serif;
            background: #EFECE6;
            margin: 0;
            padding: 24px 0;
            color: #1A1614;
        }
        .no-print-toolbar {
            max-width: 920px;
            margin: 0 auto 20px;
            background: #1A1614;
            color: #fff;
            padding: 12px 20px;
            border-radius: 14px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.18);
        }
        .wifi-cards-container {
            max-width: 980px;
            margin: 0 auto;
            padding: 0 15px;
        }
        .wifi-standee-card {
            background: #FFFDF9;
            border: 3.5px solid #D4A359;
            border-radius: 26px;
            padding: 28px 24px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(26, 22, 20, 0.08);
            position: relative;
            overflow: hidden;
            break-inside: avoid;
            page-break-inside: avoid;
            margin-bottom: 24px;
        }
        .wifi-standee-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 10px;
            background: linear-gradient(90deg, #2D5A27 0%, #D4A359 50%, #2D5A27 100%);
        }
        .brand-header {
            margin-bottom: 12px;
        }
        .brand-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.85rem;
            font-weight: 900;
            color: #2D5A27;
            letter-spacing: 2px;
            margin-bottom: 2px;
        }
        .brand-sub {
            font-size: 0.8rem;
            font-weight: 700;
            color: #D4A359;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }
        .wifi-badge-location {
            display: inline-block;
            background: #2D5A27;
            color: #fff;
            padding: 5px 16px;
            border-radius: 99px;
            font-size: 0.86rem;
            font-weight: 700;
            margin-bottom: 14px;
            box-shadow: 0 2px 6px rgba(45, 90, 39, 0.25);
        }
        .scan-instruction-title {
            font-size: 1.35rem;
            font-weight: 900;
            color: #2D5A27;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .scan-instruction-sub {
            font-size: 0.88rem;
            font-weight: 600;
            color: #555;
            margin-bottom: 14px;
        }
        /* Completely clean, unobstructed QR Box - NO Center Icon covering modules */
        .qr-box-wrapper {
            background: #fff;
            border: 3px solid #D4A359;
            border-radius: 20px;
            display: inline-block;
            padding: 14px;
            margin: 0 auto 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.06);
            line-height: 0;
        }
        .qr-box-wrapper img {
            width: 250px;
            height: 250px;
            display: block;
            object-fit: contain;
            border-radius: 8px;
        }
        /* Confidential Auto-Connect Badge: NO plain text SSID/Pass printed */
        .auto-connect-badge {
            background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
            border: 1.5px solid #10B981;
            border-radius: 14px;
            padding: 10px 16px;
            margin: 0 auto;
            max-width: 360px;
            color: #065F46;
        }
        .auto-connect-badge .badge-headline {
            font-weight: 800;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-bottom: 2px;
        }
        .auto-connect-badge .badge-sub {
            font-size: 0.78rem;
            font-weight: 600;
            color: #047857;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 0.76rem;
            color: #888;
        }
        @media print {
            body {
                background: #fff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .wifi-cards-container {
                max-width: 100% !important;
                padding: 0 !important;
            }
            .wifi-print-col {
                width: 50% !important;
                float: left !important;
                padding: 8px !important;
            }
            .wifi-standee-card {
                box-shadow: none !important;
                border: 2.5px solid #2D5A27 !important;
                margin-bottom: 12px !important;
                padding: 20px 16px !important;
            }
            .qr-box-wrapper img {
                width: 210px !important;
                height: 210px !important;
            }
        }
    </style>
</head>
<body>

    <!-- Non-printable top action bar -->
    <div class="no-print-toolbar no-print">
        <div class="d-flex align-items-center gap-2">
            <span class="fs-4 text-warning"><i class="fa-solid fa-wifi"></i></span>
            <div>
                <strong class="d-block" style="font-size: 1rem;">THẺ STANDEE MÃ QR WI-FI INTERNET TỰ ĐỘNG</strong>
                <small class="text-white-50">Khách chỉ cần dùng Camera điện thoại quét mã là tự động kết nối Wi-Fi ngay (Bảo mật - Không in mật khẩu)</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="/admin/bamboo-cms?tab=wifi" class="btn btn-sm btn-outline-warning">
                <i class="fa-solid fa-arrow-left me-1"></i> Về Quản Trị CMS
            </a>
            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> IN THẺ STANDEE (A5 / TENT CARD)
            </button>
        </div>
    </div>

    <!-- Standee Cards Grid -->
    <div class="wifi-cards-container">
        <div class="row g-3 justify-content-center">
            @forelse($networks as $net)
                @php
                    $ssid = $net->ssid;
                    $password = $net->password ?? '';
                    $sec = strtoupper($net->security_type ?: 'WPA');
                    if (!in_array($sec, ['WPA', 'WEP', 'NOPASS'], true)) {
                        $sec = 'WPA';
                    }

                    // 100% Strict ZXing Wi-Fi QR Format: WIFI:T:<sec>;S:<escaped_ssid>;P:<escaped_pass>;;
                    $cleanSsid = addcslashes($ssid, "\\;,:\"");
                    if ($sec === 'NOPASS' || empty($password)) {
                        $wifiPayload = "WIFI:T:nopass;S:{$cleanSsid};;";
                    } else {
                        $cleanPass = addcslashes($password, "\\;,:\"");
                        $wifiPayload = "WIFI:T:{$sec};S:{$cleanSsid};P:{$cleanPass};;";
                    }

                    // Generate crystal-clear QR image with Medium error correction (ecc=M) and NO center obstructions
                    $qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&ecc=M&margin=1&data=' . rawurlencode($wifiPayload);
                @endphp
                <div class="col-md-6 col-lg-6 wifi-print-col">
                    <div class="wifi-standee-card">
                        <div class="brand-header">
                            <div class="brand-title">BAMBOO RESTAURANT</div>
                            <div class="brand-sub">DINH BÀ • BÃI BIỂN ÔNG LANG • PHÚ QUỐC</div>
                        </div>

                        <div class="wifi-badge-location">
                            <i class="fa-solid fa-location-dot me-1"></i> {{ $net->name }}
                        </div>

                        <div class="scan-instruction-title">
                            <i class="fa-solid fa-wifi me-1"></i> TRUY CẬP WI-FI INTERNET
                        </div>
                        <div class="scan-instruction-sub">
                            Mở ứng dụng <strong>Camera</strong> trên điện thoại quét mã QR bên dưới
                        </div>

                        <!-- 100% Unobstructed Clean QR Code - Decodes instantly on all iOS & Android -->
                        <div class="qr-box-wrapper">
                            <img src="{{ $qrImgUrl }}" alt="Mã QR Wi-Fi {{ $net->name }}">
                        </div>

                        <!-- Confidential Auto-Connect Notification (No Plain-Text SSID/Pass displayed) -->
                        <div class="auto-connect-badge">
                            <div class="badge-headline">
                                <i class="fa-solid fa-circle-check text-success"></i> Tự Động Kết Nối Ngay Tức Thì
                            </div>
                            <div class="badge-sub">
                                Không cần nhập mật khẩu • Auto Connect Without Password
                            </div>
                        </div>

                        <div class="footer-note">
                            Bamboo Restaurant Phú Quốc • Hotline: 0989 259 626 • bamboorestaurant.vn
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center py-5">
                    <h5>Chưa có mạng Wi-Fi nào trong hệ thống!</h5>
                    <p class="text-muted">Vui lòng vào <a href="/admin/bamboo-cms?tab=wifi">Admin CMS</a> để thêm modem Wi-Fi mới.</p>
                </div>
            @endforelse
        </div>
    </div>

</body>
</html>
