<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#10281A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.json">
    <title>Quản Trị Chi Phí Giọng Nói & Món Bán Chạy — Bamboo Restaurant</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --bamboo-dark: #10281A;
            --bamboo-green: #1B432C;
            --bamboo-emerald: #2D6A3E;
            --bamboo-gold: #D4A359;
            --bamboo-red: #9E2A2B;
            --bamboo-bg: #F3F7F4;
        }
        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            background-color: var(--bamboo-bg);
            color: #18291E;
            padding-bottom: 84px;
        }
        .portal-header {
            background: linear-gradient(135deg, #10281A 0%, #1B432C 60%, #13301F 100%);
            border-bottom: 3px solid var(--bamboo-gold);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1030;
        }
        .portal-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid rgba(16, 40, 26, 0.08);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04);
        }
        .kpi-box {
            background: #fff;
            border-radius: 16px;
            padding: 1rem;
            border: 1px solid rgba(212, 163, 89, 0.35);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            height: 100%;
        }
        /* Nút Micro lớn Mobile-first */
        .voice-hero-box {
            background: linear-gradient(145deg, #10281A 0%, #1D452D 100%);
            border-radius: 22px;
            border: 2px solid var(--bamboo-gold);
            color: #fff;
            padding: 1.5rem 1.25rem;
            position: relative;
            overflow: hidden;
        }
        .mic-giant-btn {
            width: 112px;
            height: 112px;
            border-radius: 50%;
            border: 4px solid #FDE68A;
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            color: #fff;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 28px rgba(220, 38, 38, 0.45);
            transition: all 0.2s ease;
            cursor: pointer;
            user-select: none;
        }
        .mic-giant-btn:hover, .mic-giant-btn:active {
            transform: scale(1.04);
        }
        .mic-giant-btn.listening {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            border-color: #fff;
            animation: micPulse 1.3s infinite;
        }
        .mic-giant-btn.processing {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }
        @keyframes micPulse {
            0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.75); }
            70% { box-shadow: 0 0 0 24px rgba(245, 158, 11, 0); }
            100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }
        .preview-item-card {
            border-radius: 14px;
            border: 1.5px solid #CBD5E1;
            background: #fff;
            padding: 0.9rem;
            transition: all 0.15s;
        }
        .preview-item-card.needs-review {
            border-color: #F59E0B;
            background: #FFFBEB;
        }
        .preview-item-card.verified {
            border-left: 5px solid #16A34A;
        }
        /* Thanh điều hướng đáy cho điện thoại (Mobile Bottom Bar) */
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #10281A;
            border-top: 2px solid var(--bamboo-gold);
            display: flex;
            justify-content: space-around;
            padding: 6px 4px;
            z-index: 1040;
            box-shadow: 0 -4px 18px rgba(0,0,0,0.18);
        }
        .mobile-bottom-nav button {
            background: transparent;
            border: none;
            color: rgba(255,255,255,0.68);
            font-size: 11px;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            padding: 6px 8px;
            border-radius: 10px;
            flex: 1;
        }
        .mobile-bottom-nav button i {
            font-size: 17px;
        }
        .mobile-bottom-nav button.active {
            color: #10281A;
            background: var(--bamboo-gold);
            font-weight: 700;
        }
        .desktop-nav-pills .nav-link {
            color: #1B432C;
            font-weight: 600;
            border-radius: 12px;
            padding: 0.6rem 1rem;
            border: 1px solid rgba(27, 67, 44, 0.12);
            background: #fff;
        }
        .desktop-nav-pills .nav-link.active {
            background: linear-gradient(135deg, #2D6A3E 0%, #1B432C 100%);
            color: #fff;
            border-color: var(--bamboo-gold);
            box-shadow: 0 5px 14px rgba(27, 67, 44, 0.25);
        }
        .dish-avatar {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
        }
        .rank-badge {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13px;
        }
        .rank-1 { background: linear-gradient(135deg, #F59E0B, #B45309); color: #fff; }
        .rank-2 { background: linear-gradient(135deg, #94A3B8, #475569); color: #fff; }
        .rank-3 { background: linear-gradient(135deg, #D97706, #78350F); color: #fff; }
        .rank-other { background: #E2E8F0; color: #334155; }
    </style>
</head>
<body>

@if(!request()->boolean('embed'))
<!-- Header -->
<header class="portal-header py-2 px-3">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <img src="/images/bamboo/bamboo-logo-white.png" alt="Bamboo" style="height: 36px;" onerror="this.src='/images/bamboo/bamboo-logo.png'">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0 fw-bold text-warning" style="font-family: 'Playfair Display', serif;">BAMBOO QUẢN TRỊ CHI PHÍ & DOANH THU MÓN</h6>
                    <span class="badge bg-success d-none d-sm-inline-block">Mobile-First AI</span>
                </div>
                <small class="text-white-50 d-block" style="font-size: 11px;">
                    👤 {{ $staff->name ?? 'Quản lý Bamboo' }} • Nhật ký chi phí giọng nói & Thống kê món bán chạy
                </small>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-1">
            <span id="offlineOutboxBadge" class="badge bg-warning text-dark d-none" style="cursor:pointer;" onclick="syncOfflineExpenseOutbox()">
                <i class="fa-solid fa-cloud-arrow-up me-1"></i> <span id="offlineOutboxCount">0</span> đơn chờ mạng
            </span>
            <a href="/admin/bamboo-cms" class="btn btn-sm btn-outline-warning fw-semibold">
                <i class="fa-solid fa-sliders me-1"></i> <span class="d-none d-md-inline">Bamboo</span> CMS
            </a>
            <a href="/pos" class="btn btn-sm btn-warning fw-bold text-dark">
                <i class="fa-solid fa-cash-register me-1"></i> POS
            </a>
        </div>
    </div>
</header>
@endif

<div class="container-fluid py-3 px-2 px-md-4">

    <!-- Desktop Navigation Tabs -->
    <ul class="nav nav-pills desktop-nav-pills gap-2 mb-3 d-none d-md-flex" id="portalMainTabs">
        <li class="nav-item">
            <button type="button" class="nav-link {{ $activeTab === 'voice-expense' ? 'active' : '' }}" onclick="switchPortalTab('voice-expense')">
                <i class="fa-solid fa-microphone-lines text-warning me-1"></i> 1. Nhập Chi Phí Giọng Nói (Mobile)
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link {{ $activeTab === 'daily-report' ? 'active' : '' }}" onclick="switchPortalTab('daily-report')">
                <i class="fa-solid fa-calendar-day text-info me-1"></i> 2. Báo Cáo Chi Phí Ngày
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link {{ $activeTab === 'monthly-report' ? 'active' : '' }}" onclick="switchPortalTab('monthly-report')">
                <i class="fa-solid fa-chart-pie text-warning me-1"></i> 3. Báo Cáo Tháng & Gộp Trùng Lặp
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link {{ $activeTab === 'best-selling' ? 'active' : '' }}" onclick="switchPortalTab('best-selling')">
                <i class="fa-solid fa-fire text-danger me-1"></i> 4. Món Ăn Bán Chạy (Best-Selling)
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link {{ $activeTab === 'catalog' ? 'active' : '' }}" onclick="switchPortalTab('catalog')">
                <i class="fa-solid fa-layer-group me-1"></i> 5. Danh Mục, Gộp Mặt Hàng & Lịch Sử Sửa
            </button>
        </li>
    </ul>

    <!-- =====================================================================
         TAB 1: NHẬP CHI PHÍ HÀNG NGÀY BẰNG GIỌNG NÓI (MOBILE-FIRST PRIORITY)
    ====================================================================== -->
    <div id="pane-voice-expense" class="portal-pane {{ $activeTab === 'voice-expense' ? '' : 'd-none' }}">
        <div class="row g-3">
            <!-- Cột Trái: Nút Micro lớn & Ô nhập giọng nói -->
            <div class="col-lg-5">
                <div class="voice-hero-box text-center shadow mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-warning text-dark fw-bold px-2 py-1">
                            <i class="fa-solid fa-bolt me-1"></i>NHẬP CHI PHÍ BẰNG GIỌNG NÓI AI
                        </span>
                        <div class="d-flex align-items-center gap-1">
                            <label class="small text-white-50 me-1">Ngày chi:</label>
                            <input type="date" id="voiceExpenseDateInput" class="form-control form-control-sm fw-bold bg-dark text-warning border-warning" style="width: 138px;" value="{{ $today }}">
                        </div>
                    </div>

                    <!-- Nút Micro khổng lồ -->
                    <div class="my-3">
                        <button type="button" id="btnGiantMic" class="mic-giant-btn" onclick="toggleContinuousVoiceExpense()">
                            <i class="fa-solid fa-microphone fa-2x mb-1" id="iconGiantMic"></i>
                            <span style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px;" id="labelGiantMic">BẤM ĐỂ NÓI</span>
                        </button>
                    </div>

                    <!-- Trạng thái nhận diện (Đang nghe / Đang xử lý / Hoàn tất) -->
                    <div id="voiceStatusBanner" class="py-2 px-3 rounded-3 mb-3 fw-semibold small" style="background: rgba(255,255,255,0.12); color: #FDE68A;">
                        🎙️ Chạm nút Micro lớn ở trên rồi đọc liên tục các khoản chi trong ngày!
                    </div>

                    <!-- Ô hiển thị & chỉnh sửa văn bản giọng nói + Dự phòng bàn phím / đọc chính tả điện thoại -->
                    <div class="text-start">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="small fw-semibold text-warning">
                                <i class="fa-solid fa-comment-dots me-1"></i>Nội dung giọng nói / Nhập văn bản:
                            </label>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-xs btn-outline-light py-0 px-2" style="font-size: 11px;" onclick="focusNativePhoneDictation()" title="Dùng chức năng đọc chính tả có sẵn trên bàn phím iPhone/Android">
                                    <i class="fa-solid fa-keyboard me-1"></i>Đọc chính tả ĐT
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-warning py-0 px-2" style="font-size: 11px;" onclick="clearVoiceTranscript()">
                                    <i class="fa-solid fa-eraser me-1"></i>Xóa
                                </button>
                            </div>
                        </div>
                        <textarea id="voiceTranscriptTextarea" rows="3" class="form-control fw-semibold" style="font-size: 15px; border-radius: 12px;" placeholder='Ví dụ: "Hôm nay nhập 3 thùng bia Tiger hết 1 triệu 50 nghìn, mua đá 100 nghìn, mua rau 250 nghìn, nhập 5 kg tôm hết 900 nghìn"'></textarea>

                        <div class="d-grid gap-2 mt-2">
                            <button type="button" class="btn btn-warning fw-bold text-dark py-2 rounded-3 shadow-sm" onclick="analyzeVoiceExpenseTranscript()">
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> TÁCH KHOẢN CHI & TỰ ĐỘNG PHÂN LOẠI
                            </button>
                        </div>
                    </div>

                    <!-- Phương án dự phòng Ghi âm (nếu trình duyệt tắt Web Speech API) -->
                    <div id="audioRecorderFallbackBox" class="mt-3 pt-2 border-top border-secondary d-none">
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-white-50"><i class="fa-solid fa-circle-info me-1 text-info"></i>Dự phòng ghi âm giọng nói:</span>
                            <button type="button" id="btnFallbackRecordAudio" class="btn btn-xs btn-outline-info py-1 px-2" onclick="toggleAudioFallbackRecording()">
                                <i class="fa-solid fa-record-vinyl me-1"></i>Ghi âm lưu nháp
                            </button>
                        </div>
                        <audio id="fallbackAudioPlayer" controls class="w-100 mt-2 d-none" style="height: 32px;"></audio>
                    </div>
                </div>

                <!-- Mẫu câu thử nhanh 1 chạm & Gợi ý mặt hàng đã nhớ -->
                <div class="portal-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-dark"><i class="fa-solid fa-lightbulb text-warning me-1"></i>Mẫu câu nói thực tế (Bấm để thử ngay):</span>
                        <button type="button" class="btn btn-xs btn-outline-success fw-bold py-1 px-2" style="font-size: 11px;" onclick="addBlankExpensePreviewRow()">
                            <i class="fa-solid fa-plus me-1"></i>Nhập tay 1 khoản
                        </button>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <button type="button" class="btn btn-sm btn-light border border-success text-start py-2 px-3 rounded-3" id="btnSamplePauseVoice" onclick="fillAndAnalyzeSample('Sài gòn đỏ năm trăm hai mươi nghìn - dừng - Bia sài gòn xanh 1 triệu hai trăm ngàn - dừng - Tiền điện 2 triệu 500 ngàn - dừng - Tiền máy in 350 nghìn')">
                            <div class="fw-bold text-success small">🎙️ Mẫu 1 (Ngắt nhịp dừng lại giữa các món & Tự động thêm mới khoản chi chưa có tên):</div>
                            <div class="text-muted" style="font-size: 12px;">"Sài gòn đỏ năm trăm hai mươi nghìn - dừng - Bia sài gòn xanh 1 triệu hai trăm ngàn - dừng - Tiền điện 2 triệu 500 ngàn - dừng - Tiền máy in 350 nghìn"</div>
                        </button>
                        <button type="button" class="btn btn-sm btn-light border text-start py-2 px-3 rounded-3" onclick="fillAndAnalyzeSample('Hôm nay nhập 3 thùng bia Tiger hết 1 triệu 50 nghìn, mua đá 100 nghìn, mua rau 250 nghìn, nhập 5 kg tôm hết 900 nghìn.')">
                            <div class="fw-bold text-dark small">🎙️ Mẫu 2 (Nhiều khoản chi liên tục trong 1 câu nói):</div>
                            <div class="text-muted" style="font-size: 12px;">"Hôm nay nhập 3 thùng bia Tiger hết 1 triệu 50 nghìn, mua đá 100 nghìn, mua rau 250 nghìn, nhập 5 kg tôm hết 900 nghìn."</div>
                        </button>
                        <button type="button" class="btn btn-sm btn-light border text-start py-2 px-3 rounded-3" onclick="fillAndAnalyzeSample('Nhập 2 thùng Heineken hết 890 nghìn, 3 thùng Larue 810 nghìn, đổi 1 bình gas 450 nghìn, mua 4 kg mực tươi hết 880 nghìn.')">
                            <div class="fw-bold text-primary small">🎙️ Mẫu 3 (Phân biệt Tiger / Heineken / Larue + Gas + Hải sản):</div>
                            <div class="text-muted" style="font-size: 12px;">"Nhập 2 thùng Heineken hết 890 nghìn, 3 thùng Larue 810 nghìn, đổi 1 bình gas 450 nghìn, mua 4 kg mực tươi hết 880 nghìn."</div>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Cột Phải: Danh sách các bản ghi đã tách để kiểm tra / chỉnh sửa trước khi Lưu -->
            <div class="col-lg-7">
                <div class="portal-card p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="fa-solid fa-list-check text-success me-1"></i>Kết Quả Nhận Diện & Phân Loại (<span id="previewItemsCountBadge">0</span> khoản)
                            </h6>
                            <small class="text-muted">Bạn có thể sửa lại tên hàng, số lượng, đơn vị, số tiền hoặc danh mục trước khi bấm Lưu.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="addBlankExpensePreviewRow()">
                                <i class="fa-solid fa-plus me-1"></i>Thêm dòng
                            </button>
                            <button type="button" id="btnSaveBatchExpenses" class="btn btn-sm btn-success fw-bold px-3 shadow-sm" onclick="submitVerifiedExpensesBatch()" disabled>
                                <i class="fa-solid fa-floppy-disk me-1"></i> LƯU NHẬT KÝ (<span id="previewTotalSumText">0 ₫</span>)
                            </button>
                        </div>
                    </div>

                    <!-- Vùng hiển thị các thẻ khoản chi nháp -->
                    <div id="expensePreviewCardsContainer">
                        <div class="text-center py-4 text-muted">
                            <i class="fa-solid fa-microphone-lines fs-1 text-secondary opacity-50 mb-2 d-block"></i>
                            Hãy bấm nút <strong>BẤM ĐỂ NÓI</strong> hoặc chọn một mẫu câu để hệ thống tự động tách thành từng bản ghi chi phí tại đây.
                        </div>
                    </div>
                </div>

                <!-- Tóm tắt nhanh các khoản vừa nhập trong ngày hôm nay -->
                <div class="portal-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="fa-solid fa-clock-rotate-left text-warning me-1"></i>Nhật Ký Đã Ghi Nhận Hôm Nay (<span id="quickTodayDateLabel">{{ date('d/m/Y', strtotime($today)) }}</span>)
                            </h6>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-danger fs-6" id="quickTodayTotalBadge">{{ $initialDailyReport['summary']['total_spent_formatted'] ?? '0 VNĐ' }}</span>
                            <button type="button" class="btn btn-xs btn-outline-dark" onclick="switchPortalTab('daily-report')">
                                Xem đầy đủ <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                    <div id="quickTodayTransactionsList" class="table-responsive"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- =====================================================================
         TAB 2: BÁO CÁO CHI PHÍ HÀNG NGÀY (DAILY EXPENSE REPORT)
    ====================================================================== -->
    <div id="pane-daily-report" class="portal-pane {{ $activeTab === 'daily-report' ? '' : 'd-none' }}">
        <div class="portal-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-calendar-day text-primary me-2"></i>Báo Cáo Chi Tiêu Hàng Ngày</h5>
                    <small class="text-muted">Tổng hợp chi tiết theo danh mục, mặt hàng, khoản chi lớn và từng giao dịch trong ngày</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light fw-semibold">Ngày:</span>
                        <input type="date" id="dailyReportDateFilter" class="form-control fw-bold" value="{{ $today }}" onchange="loadDailyExpenseReport(this.value)">
                        <button type="button" class="btn btn-primary fw-bold" onclick="loadDailyExpenseReport(document.getElementById('dailyReportDateFilter').value)">
                            <i class="fa-solid fa-rotate"></i>
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="exportExpenseReportFile('daily', 'xls')">
                        <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Ngày
                    </button>
                </div>
            </div>

            <!-- Chọn nhanh các ngày gần đây có phát sinh chi phí -->
            <div id="recentExpenseDaysChips" class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top"></div>
        </div>

        <!-- KPI Ngày -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-danger">
                    <div class="text-muted small fw-semibold">TỔNG TIỀN CHI TRONG NGÀY</div>
                    <div class="fs-4 fw-bold text-danger mt-1" id="dailyKpiTotalSpent">0 VNĐ</div>
                    <small class="text-muted" id="dailyKpiDateSub">{{ date('d/m/Y', strtotime($today)) }}</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-primary">
                    <div class="text-muted small fw-semibold">SỐ LƯỢNG GIAO DỊCH</div>
                    <div class="fs-4 fw-bold text-primary mt-1" id="dailyKpiTxCount">0 khoản</div>
                    <small class="text-muted" id="dailyKpiSourceSub">🎙️ 0 giọng nói • ⌨️ 0 bàn phím</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-success">
                    <div class="text-muted small fw-semibold">NHÓM DANH MỤC & MẶT HÀNG</div>
                    <div class="fs-4 fw-bold text-success mt-1" id="dailyKpiCatItemCount">0 danh mục</div>
                    <small class="text-muted" id="dailyKpiDistinctItemsSub">0 mặt hàng</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-warning">
                    <div class="text-muted small fw-semibold">PHƯƠNG THỨC THANH TOÁN</div>
                    <div class="fw-bold text-dark mt-1" id="dailyKpiCashAmount">💵 Tiền mặt: 0 ₫</div>
                    <small class="text-primary fw-semibold" id="dailyKpiBankAmount">🏦 Chuyển khoản: 0 ₫</small>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <!-- Chi phí theo Danh mục trong ngày -->
            <div class="col-lg-4">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-tags text-success me-1"></i>Chi Phí Theo Danh Mục</h6>
                    <div id="dailyByCategoryContainer"></div>
                </div>
            </div>
            <!-- Chi phí theo Mặt hàng trong ngày -->
            <div class="col-lg-4">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-box text-primary me-1"></i>Chi Phí Theo Mặt Hàng</h6>
                    <div id="dailyByItemContainer"></div>
                </div>
            </div>
            <!-- Các khoản chi lớn trong ngày -->
            <div class="col-lg-4">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-ranking-star text-danger me-1"></i>Các Khoản Chi Lớn Trong Ngày</h6>
                    <div id="dailyMajorExpensesContainer"></div>
                </div>
            </div>
        </div>

        <!-- Bảng chi tiết từng giao dịch trong ngày -->
        <div class="portal-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-table-list text-warning me-1"></i>Chi Tiết Từng Giao Dịch Chi Tiêu</h6>
                <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="switchPortalTab('voice-expense')">
                    <i class="fa-solid fa-microphone me-1"></i> + Nhập Thêm Khoản Chi
                </button>
            </div>
            <div class="table-responsive" id="dailyTransactionsTableWrapper"></div>
        </div>
    </div>

    <!-- =====================================================================
         TAB 3: BÁO CÁO THÁNG & GỘP KHOẢN CHI TRÙNG LẶP (MONTHLY REPORT)
    ====================================================================== -->
    <div id="pane-monthly-report" class="portal-pane {{ $activeTab === 'monthly-report' ? '' : 'd-none' }}">
        <div class="portal-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-chart-pie text-warning me-2"></i>Báo Cáo Tổng Hợp Chi Phí Tháng & Nhận Diện Trùng Lặp</h5>
                    <small class="text-muted">Tự động gộp các mặt hàng nhập nhiều lần trong tháng (Số lần nhập, Tổng SL, Giá nhập TB, Lịch sử nhập) & So sánh tháng trước</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light fw-semibold">Tháng:</span>
                        <input type="month" id="monthlyReportMonthFilter" class="form-control fw-bold" value="{{ $currentMonth }}" onchange="loadMonthlyExpenseReport()">
                    </div>
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light">Hoặc từ:</span>
                        <input type="date" id="monthlyCustomStart" class="form-control">
                        <span class="input-group-text bg-light">đến</span>
                        <input type="date" id="monthlyCustomEnd" class="form-control">
                        <button type="button" class="btn btn-outline-primary fw-semibold" onclick="loadMonthlyExpenseReport(true)">Lọc</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="exportExpenseReportFile('monthly', 'xls')">
                        <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Tháng (.xls)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="exportExpenseReportFile('monthly', 'csv')">
                        CSV
                    </button>
                </div>
            </div>
        </div>

        <!-- KPI Tháng & So sánh tháng trước -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-danger">
                    <div class="text-muted small fw-semibold" id="monthlyKpiPeriodLabel">TỔNG CHI PHÍ THÁNG</div>
                    <div class="fs-4 fw-bold text-danger mt-1" id="monthlyKpiTotalSpent">0 VNĐ</div>
                    <small class="text-success fw-semibold" id="monthlyKpiReconcileBadge"><i class="fa-solid fa-check-double me-1"></i>Khớp 100% giao dịch gốc</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-info">
                    <div class="text-muted small fw-semibold">SO VỚI KỲ TRƯỚC</div>
                    <div class="fs-5 fw-bold mt-1" id="monthlyKpiDiffText">--</div>
                    <small class="text-muted" id="monthlyKpiPrevTotalSub">Kỳ trước: 0 VNĐ</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-primary">
                    <div class="text-muted small fw-semibold">TỔNG SỐ LẦN NHẬP & MẶT HÀNG</div>
                    <div class="fs-4 fw-bold text-primary mt-1" id="monthlyKpiTxCount">0 giao dịch</div>
                    <small class="text-muted" id="monthlyKpiItemsSub">0 mặt hàng chuẩn hóa</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-warning">
                    <div class="text-muted small fw-semibold">CẢNH BÁO TĂNG BẤT THƯỜNG</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1" id="monthlyKpiAnomaliesCount">0 cảnh báo</div>
                    <small class="text-muted" id="monthlyKpiAvgDaySub">TB: 0 ₫/ngày</small>
                </div>
            </div>
        </div>

        <!-- Danh sách Khoản chi tăng bất thường (Nếu có) -->
        <div id="monthlyAnomaliesBanner" class="mb-3 d-none"></div>

        <!-- BẢNG TRỌNG TÂM MỤC 4.5 & 4.7: TỔNG HỢP THEO MẶT HÀNG CHUẨN HÓA (GỘP CÁC LẦN NHẬP TRÙNG LẶP) -->
        <div class="portal-card p-3 mb-3 border border-2 border-success border-opacity-25">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-success">
                        <i class="fa-solid fa-boxes-stacked me-2"></i>Tổng Hợp Khoản Chi Theo Mặt Hàng Chuẩn Hóa (Đã Gộp Trùng Lặp)
                    </h5>
                    <small class="text-muted">
                        Ví dụ: Nhập Bia Tiger 5 lần trong tháng sẽ tự động cộng tổng số thùng, tổng chi phí, tính giá nhập trung bình/thùng và xem lại lịch sử 5 lần nhập. Không gộp nhầm Tiger với Heineken hay Larue.
                    </small>
                </div>
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" id="monthlyItemSearchInput" class="form-control" placeholder="Tìm tên mặt hàng (Tiger, Tôm, Đá...)" oninput="filterMonthlyItemsTable()">
                </div>
            </div>
            <div class="table-responsive" id="monthlyAggregatedItemsTableWrapper"></div>
        </div>

        <!-- Biểu đồ & Tổng hợp Danh mục tháng -->
        <div class="row g-3 mb-3">
            <div class="col-lg-5">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-layer-group text-primary me-1"></i>Tổng Chi Theo Từng Danh Mục</h6>
                    <div id="monthlyByCategoryTableWrapper"></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="portal-card p-3 h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-chart-column text-success me-1"></i>Biểu Đồ Chi Phí Theo Ngày Trong Tháng</h6>
                    <div style="height: 290px;">
                        <canvas id="monthlyDailyExpenseChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lịch sử giao dịch chi tiết trong tháng -->
        <div class="portal-card p-3">
            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-list-ol text-secondary me-1"></i>Lịch Sử Giao Dịch Gốc Chi Tiết Trong Kỳ (Đối Chiếu Kế Toán)</h6>
            <div class="table-responsive" id="monthlyTransactionsTableWrapper"></div>
        </div>
    </div>

    <!-- =====================================================================
         TAB 4: MODULE A — THỐNG KÊ MÓN ĂN & ĐỒ UỐNG BÁN CHẠY (BEST-SELLING DISHES)
    ====================================================================== -->
    <div id="pane-best-selling" class="portal-pane {{ $activeTab === 'best-selling' ? '' : 'd-none' }}">
        <div class="portal-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-fire text-danger me-2"></i>Thống Kê Xếp Hạng Đồ Ăn & Đồ Uống Bán Chạy Nhất (Tách Riêng 2 Mục)
                    </h5>
                    <small class="text-muted">
                        Tách biệt hoàn toàn <strong>Mục 1: Đồ Ăn (≥ 33 món)</strong> và <strong>Mục 2: Đồ Uống (≥ 34 loại)</strong> • Dữ liệu đơn hàng hoàn tất thực tế, loại trừ đơn hủy & món hủy.
                    </small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark border align-self-center py-2 px-3" id="bsPeriodLabelBadge">--</span>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="exportBestSellingFile('xls')">
                        <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel 2 Mục (.xls)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="exportBestSellingFile('csv')">
                        CSV
                    </button>
                </div>
            </div>

            <!-- Bộ lọc 7 mốc thời gian + Top 35/50/All + Danh mục -->
            <div class="row g-2 align-items-end bg-light p-2 rounded-3 border">
                <div class="col-12 col-lg-5">
                    <label class="small fw-bold text-muted mb-1 d-block">Khoảng thời gian thống kê:</label>
                    <div class="d-flex flex-wrap gap-1" id="bestSellingPresetBtns">
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="today" onclick="selectBestSellingPreset('today')">Hôm nay</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="yesterday" onclick="selectBestSellingPreset('yesterday')">Hôm qua</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="last_7_days" onclick="selectBestSellingPreset('last_7_days')">7 ngày gần nhất</button>
                        <button type="button" class="btn btn-xs btn-dark active py-1 px-2" data-preset="this_month" onclick="selectBestSellingPreset('this_month')">Tháng hiện tại</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="last_month" onclick="selectBestSellingPreset('last_month')">Tháng trước</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="this_year" onclick="selectBestSellingPreset('this_year')">Năm hiện tại</button>
                        <button type="button" class="btn btn-xs btn-outline-dark py-1 px-2" data-preset="all_time" onclick="selectBestSellingPreset('all_time')">Toàn bộ</button>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="small fw-bold text-muted mb-1">Từ ngày:</label>
                    <input type="date" id="bsStartDate" class="form-control form-control-sm" onchange="selectBestSellingPreset('custom')">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="small fw-bold text-muted mb-1">Đến ngày:</label>
                    <input type="date" id="bsEndDate" class="form-control form-control-sm" onchange="selectBestSellingPreset('custom')">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="small fw-bold text-muted mb-1">Số loại mỗi mục:</label>
                    <select id="bsLimitSelect" class="form-select form-select-sm fw-bold" onchange="loadBestSellingReport()">
                        <option value="35" selected>Top 35 mỗi mục (≥ 30 loại)</option>
                        <option value="50">Top 50 mỗi mục</option>
                        <option value="0">Toàn bộ danh mục</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-1">
                    <label class="small fw-bold text-muted mb-1">Nhóm:</label>
                    <select id="bsCategorySelect" class="form-select form-select-sm" onchange="loadBestSellingReport()">
                        <option value="">Tất cả</option>
                        @foreach($menuCategories as $mc)
                            <option value="{{ $mc->category_id }}">{{ $mc->name_vi ?: $mc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- KPI Tổng quan chung -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-success">
                    <div class="text-muted small fw-semibold">TỔNG SỐ LƯỢNG BÁN (ĐỒ ĂN + UỐNG)</div>
                    <div class="fs-4 fw-bold text-success mt-1" id="bsKpiTotalQty">0 phần</div>
                    <small class="text-muted" id="bsKpiOrdersCount">Trên 0 đơn hoàn tất</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-primary">
                    <div class="text-muted small fw-semibold">TỔNG DOANH THU MÓN (NIÊM YẾT)</div>
                    <div class="fs-4 fw-bold text-primary mt-1" id="bsKpiGrossRevenue">0 VNĐ</div>
                    <small class="text-muted" id="bsKpiNetRevenueSub">Thực thu sau KM: <strong id="bsKpiNetRevenue">0 VNĐ</strong> (<span id="bsKpiDiscountSub">0 ₫</span>)</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-danger">
                    <div class="text-muted small fw-semibold">🍲 QUÁN QUÂN ĐỒ ĂN (#1 FOOD)</div>
                    <div class="fs-6 fw-bold text-danger mt-1 text-truncate" id="bsKpiTop1FoodName">--</div>
                    <small class="text-muted" id="bsKpiTop1FoodSub">0 phần • 0 VNĐ</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-box border-start border-4 border-info">
                    <div class="text-muted small fw-semibold">🍹 QUÁN QUÂN ĐỒ UỐNG (#1 DRINK)</div>
                    <div class="fs-6 fw-bold text-primary mt-1 text-truncate" id="bsKpiTop1DrinkName">--</div>
                    <small class="text-muted" id="bsKpiTop1DrinkSub">0 phần • 0 VNĐ</small>
                </div>
            </div>
        </div>

        <!-- Biểu đồ trực quan: Tách riêng Biểu đồ Đồ Ăn & Biểu đồ Đồ Uống -->
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="portal-card p-3 h-100 border-top border-3 border-success">
                    <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-bowl-food me-1"></i>Biểu Đồ Top 15 Đồ Ăn Bán Chạy Nhất (Số Lượng Bán)</h6>
                    <div style="height: 280px;">
                        <canvas id="bestSellingFoodBarChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="portal-card p-3 h-100 border-top border-3 border-primary">
                    <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-martini-glass-citrus me-1"></i>Biểu Đồ Top 15 Đồ Uống Bán Chạy Nhất (Số Lượng Bán)</h6>
                    <div style="height: 280px;">
                        <canvas id="bestSellingDrinkBarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             MỤC 1: BẢNG XẾP HẠNG ĐỒ ĂN BÁN CHẠY NHẤT (FOOD SECTION — ≥ 30 LOẠI)
        ========================================================================== -->
        <div class="portal-card p-3 mb-4 border border-2 border-success border-opacity-50" id="bsFoodSectionCard">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                <div>
                    <h5 class="fw-bold mb-0 text-success">
                        <i class="fa-solid fa-utensils me-2"></i>MỤC 1: BẢNG XẾP HẠNG ĐỒ ĂN BÁN CHẠY NHẤT (<span id="bsFoodCountBadge">33</span> MÓN)
                    </h5>
                    <small class="text-muted">Bao gồm Khai vị, Món chính, Lẩu & Nướng, Tráng miệng (Không gộp lẫn Đồ uống) • Bấm <strong>"Lịch sử bán"</strong> để xem chi tiết từng hóa đơn.</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fs-6">
                        Tổng SL Đồ Ăn: <strong id="bsFoodSummaryQty">0</strong> phần
                    </span>
                    <span class="badge bg-warning-subtle text-dark border border-warning px-3 py-2 fs-6">
                        Doanh thu Đồ Ăn: <strong id="bsFoodSummaryRev">0 VNĐ</strong>
                    </span>
                </div>
            </div>
            <div class="table-responsive" id="bestSellingFoodTableWrapper"></div>
        </div>

        <!-- =========================================================================
             MỤC 2: BẢNG XẾP HẠNG ĐỒ UỐNG BÁN CHẠY NHẤT (DRINK SECTION — ≥ 30 LOẠI)
        ========================================================================== -->
        <div class="portal-card p-3 border border-2 border-primary border-opacity-50" id="bsDrinkSectionCard">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                <div>
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-beer-mug-empty me-2"></i>MỤC 2: BẢNG XẾP HẠNG ĐỒ UỐNG BÁN CHẠY NHẤT (<span id="bsDrinkCountBadge">34</span> LOẠI)
                    </h5>
                    <small class="text-muted">Bao gồm Bia, Rượu, Cocktail, Sinh tố, Nước ép, Nước ngọt, Cà phê, Trà (Tách riêng khỏi Đồ ăn) • Bấm <strong>"Lịch sử bán"</strong> để xem chi tiết từng hóa đơn.</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary px-3 py-2 fs-6">
                        Tổng SL Đồ Uống: <strong id="bsDrinkSummaryQty">0</strong> phần
                    </span>
                    <span class="badge bg-info-subtle text-dark border border-info px-3 py-2 fs-6">
                        Doanh thu Đồ Uống: <strong id="bsDrinkSummaryRev">0 VNĐ</strong>
                    </span>
                </div>
            </div>
            <div class="table-responsive" id="bestSellingDrinkTableWrapper"></div>
        </div>
    </div>

    <!-- =====================================================================
         TAB 5: QUẢN LÝ DANH MỤC, GỘP MẶT HÀNG & LỊCH SỬ THAY ĐỔI (CATALOG & LOGS)
    ====================================================================== -->
    <div id="pane-catalog" class="portal-pane {{ $activeTab === 'catalog' ? '' : 'd-none' }}">
        <div class="row g-3">
            <!-- Quản lý 12+ Danh mục chi phí -->
            <div class="col-lg-6">
                <div class="portal-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-tags text-success me-1"></i>Hệ Thống Danh Mục Chi Phí</h6>
                            <small class="text-muted">Thêm, sửa từ khóa tự động phân loại, hoặc gộp danh mục</small>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-outline-primary fw-semibold" onclick="openMergeCategoryModal()">
                                <i class="fa-solid fa-code-merge me-1"></i>Gộp danh mục
                            </button>
                            <button type="button" class="btn btn-xs btn-success fw-bold" onclick="openEditCategoryModal()">
                                <i class="fa-solid fa-plus me-1"></i>Thêm danh mục
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive" id="categoriesCatalogTableWrapper"></div>
                </div>
            </div>

            <!-- Quản lý Mặt hàng chuẩn hóa & Gộp mặt hàng -->
            <div class="col-lg-6">
                <div class="portal-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-boxes-packing text-primary me-1"></i>Từ Điển Mặt Hàng Chuẩn Hóa (Đã Học)</h6>
                            <small class="text-muted">Phân biệt thương hiệu (Tiger, Heineken, Larue...) & gộp các tên viết khác nhau</small>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-outline-warning text-dark fw-bold" onclick="openMergeCanonicalItemModal()">
                                <i class="fa-solid fa-object-group me-1"></i>Gộp 2 mặt hàng
                            </button>
                            <button type="button" class="btn btn-xs btn-primary fw-bold" onclick="openEditCanonicalItemModal()">
                                <i class="fa-solid fa-plus me-1"></i>Thêm mặt hàng
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive" id="canonicalItemsCatalogTableWrapper"></div>
                </div>
            </div>

            <!-- Nhật ký Kiểm toán Lịch sử Sửa / Xóa -->
            <div class="col-12">
                <div class="portal-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-shield-halved text-danger me-1"></i>Lịch Sử Thay Đổi & Kiểm Toán Chi Phí (Audit Logs)</h6>
                            <small class="text-muted">Mọi thao tác tạo mới, chỉnh sửa, xóa hoặc gộp mặt hàng đều được lưu vết để kiểm tra khi cần.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadExpenseAuditLogs()">
                            <i class="fa-solid fa-rotate me-1"></i> Tải lại lịch sử
                        </button>
                    </div>
                    <div class="table-responsive" id="expenseAuditLogsTableWrapper"></div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Thanh Điều Hướng Đáy Mobile (Chỉ hiển thị trên màn hình điện thoại < 768px) -->
<nav class="mobile-bottom-nav d-md-none" id="mobileBottomNav">
    <button type="button" data-tab="voice-expense" class="{{ $activeTab === 'voice-expense' ? 'active' : '' }}" onclick="switchPortalTab('voice-expense')">
        <i class="fa-solid fa-microphone-lines"></i>
        <span>Nói Chi Phí</span>
    </button>
    <button type="button" data-tab="daily-report" class="{{ $activeTab === 'daily-report' ? 'active' : '' }}" onclick="switchPortalTab('daily-report')">
        <i class="fa-solid fa-calendar-day"></i>
        <span>BC Ngày</span>
    </button>
    <button type="button" data-tab="monthly-report" class="{{ $activeTab === 'monthly-report' ? 'active' : '' }}" onclick="switchPortalTab('monthly-report')">
        <i class="fa-solid fa-chart-pie"></i>
        <span>BC Tháng</span>
    </button>
    <button type="button" data-tab="best-selling" class="{{ $activeTab === 'best-selling' ? 'active' : '' }}" onclick="switchPortalTab('best-selling')">
        <i class="fa-solid fa-fire"></i>
        <span>Món Hot</span>
    </button>
    <button type="button" data-tab="catalog" class="{{ $activeTab === 'catalog' ? 'active' : '' }}" onclick="switchPortalTab('catalog')">
        <i class="fa-solid fa-layer-group"></i>
        <span>Danh Mục</span>
    </button>
</nav>

<!-- MODAL 1: CHỈNH SỬA KHOẢN CHI ĐÃ LƯU -->
<div class="modal fade" id="editSavedExpenseModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #1B432C;">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>Chỉnh Sửa Khoản Chi Phí</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editExpId">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="small fw-bold">Ngày chi:</label>
                        <input type="date" id="editExpDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold">Danh mục chi phí:</label>
                        <select id="editExpCategory" class="form-select form-select-sm"></select>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold">Tên hàng hóa / dịch vụ:</label>
                        <input type="text" id="editExpItemName" class="form-control form-control-sm fw-bold">
                    </div>
                    <div class="col-4">
                        <label class="small fw-bold">Số lượng:</label>
                        <input type="number" step="0.01" id="editExpQty" class="form-control form-control-sm" oninput="recalcEditModalAmounts('qty')">
                    </div>
                    <div class="col-4">
                        <label class="small fw-bold">Đơn vị tính:</label>
                        <input type="text" id="editExpUnit" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="small fw-bold">Đơn giá (VNĐ):</label>
                        <input type="number" step="100" id="editExpUnitPrice" class="form-control form-control-sm" oninput="recalcEditModalAmounts('unit_price')">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold text-danger">Tổng tiền (VNĐ):</label>
                        <input type="number" step="100" id="editExpTotalAmount" class="form-control form-control-sm fw-bold text-danger" oninput="recalcEditModalAmounts('total')">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold">Thanh toán:</label>
                        <select id="editExpPaymentMethod" class="form-select form-select-sm">
                            <option value="cash">💵 Tiền mặt</option>
                            <option value="bank_transfer">🏦 Chuyển khoản</option>
                            <option value="card">💳 Quẹt thẻ</option>
                            <option value="debt">📒 Công nợ / Ghi sổ</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold">Nhà cung cấp / Người nhận tiền:</label>
                        <input type="text" id="editExpVendor" class="form-control form-control-sm" placeholder="VD: Đại lý bia Hùng, Vựa hải sản Ông Lang...">
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold">Ghi chú & Lý do chỉnh sửa:</label>
                        <input type="text" id="editExpNotes" class="form-control form-control-sm" placeholder="Ghi chú thêm...">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="saveEditedExpense()">
                    <i class="fa-solid fa-check me-1"></i> Lưu Thay Đổi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: XEM CHI TIẾT LỊCH SỬ NHẬP CỦA 1 MẶT HÀNG TRONG THÁNG (MỤC 4.5) -->
<div class="modal fade" id="itemMonthlyHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #10281A;">
                <h6 class="modal-title fw-bold text-warning" id="itemHistoryModalTitle">Lịch Sử Nhập Hàng Trong Tháng</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="itemHistoryModalBody"></div>
        </div>
    </div>
</div>

<!-- MODAL 3: XEM CHI TIẾT LỊCH SỬ BÁN CỦA TỪNG MÓN ĂN (MODULE A - MỤC 3.6) -->
<div class="modal fade" id="dishSalesHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #1B432C;">
                <h6 class="modal-title fw-bold text-warning" id="dishSalesHistoryModalTitle">Chi Tiết Lịch Sử Bán Món Ăn</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="dishSalesHistoryModalBody"></div>
        </div>
    </div>
</div>

<!-- MODAL 4: THÊM / SỬA DANH MỤC CHI PHÍ -->
<div class="modal fade" id="categoryEditModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #1B432C;">
                <h6 class="modal-title fw-bold">Quản Lý Danh Mục Chi Phí</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="catModalId" value="0">
                <div class="mb-2">
                    <label class="small fw-bold">Tên danh mục:</label>
                    <input type="text" id="catModalName" class="form-control form-control-sm fw-bold" placeholder="VD: Hải sản, Bia và nước giải khát...">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="small fw-bold">Màu sắc hiển thị:</label>
                        <input type="color" id="catModalColor" class="form-control form-control-sm form-control-color w-100" value="#2D6A3E">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold">Thứ tự ưu tiên:</label>
                        <input type="number" id="catModalSort" class="form-control form-control-sm" value="10">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="small fw-bold">Từ khóa nhận diện tự động (cách nhau dấu phẩy):</label>
                    <textarea id="catModalKeywords" rows="3" class="form-control form-control-sm" placeholder="VD: tôm, mực, cá, ghẹ, ốc, hàu..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-sm btn-success fw-bold" onclick="submitCategoryModal()">Lưu Danh Mục</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 5: GỘP 2 DANH MỤC CHI PHÍ -->
<div class="modal fade" id="mergeCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #10281A;">
                <h6 class="modal-title fw-bold text-warning">Gộp Danh Mục Chi Phí</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Toàn bộ các khoản chi thuộc danh mục nguồn sẽ được chuyển sang danh mục đích.</p>
                <div class="mb-2">
                    <label class="small fw-bold">Chuyển từ danh mục (Nguồn):</label>
                    <select id="mergeCatSource" class="form-select form-select-sm"></select>
                </div>
                <div class="mb-2">
                    <label class="small fw-bold">Gộp vào danh mục (Đích):</label>
                    <select id="mergeCatTarget" class="form-select form-select-sm"></select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="submitMergeCategories()">Xác Nhận Gộp</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 6: THÊM / SỬA / GỘP MẶT HÀNG CHUẨN HÓA -->
<div class="modal fade" id="canonicalItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #1B432C;">
                <h6 class="modal-title fw-bold">Mặt Hàng Chuẩn Hóa</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="canonModalId" value="0">
                <div class="mb-2">
                    <label class="small fw-bold">Tên mặt hàng chuẩn hóa (Canonical Name):</label>
                    <input type="text" id="canonModalName" class="form-control form-control-sm fw-bold" placeholder="VD: Bia Tiger, Bia Heineken, Tôm sú...">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="small fw-bold">Danh mục mặc định:</label>
                        <select id="canonModalCat" class="form-select form-select-sm"></select>
                    </div>
                    <div class="col-5">
                        <label class="small fw-bold">Đơn vị tính chuẩn:</label>
                        <input type="text" id="canonModalUnit" class="form-control form-control-sm" value="thùng">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="small fw-bold">Các tên gọi khác / từ đồng nghĩa (cách nhau dấu phẩy):</label>
                    <input type="text" id="canonModalAliases" class="form-control form-control-sm" placeholder="VD: tiger, bia tiger, thùng tiger">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-sm btn-primary fw-bold" onclick="submitCanonicalItemModal()">Lưu Mặt Hàng</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="mergeCanonicalItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header text-white" style="background: #10281A;">
                <h6 class="modal-title fw-bold text-warning">Gộp 2 Mặt Hàng Trùng Lặp Thành Một</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Dùng khi một sản phẩm bị ghi bằng 2 cách viết khác nhau. Hệ thống sẽ chặn nếu gộp nhầm 2 thương hiệu khác nhau (như Tiger và Heineken).</p>
                <div class="mb-2">
                    <label class="small fw-bold">Mặt hàng cần gộp (Nguồn):</label>
                    <select id="mergeItemSource" class="form-select form-select-sm"></select>
                </div>
                <div class="mb-2">
                    <label class="small fw-bold">Gộp vào mặt hàng chuẩn (Đích):</label>
                    <select id="mergeItemTarget" class="form-select form-select-sm"></select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" onclick="submitMergeCanonicalItems()">Xác Nhận Gộp Mặt Hàng</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast thông báo -->
<div class="position-fixed top-0 end-0 p-3" style="z-index: 1099;">
    <div id="portalToast" class="toast align-items-center text-bg-dark border-0 rounded-3 shadow" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="portalToastMsg">Thông báo</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const STAFF_TOKEN = @json($staffToken ?? '');
    let EXPENSE_CATEGORIES = @json($expenseCategories ?? []);
    let CANONICAL_ITEMS = @json($canonicalItems ?? []);
    let CURRENT_DAILY_REPORT = @json($initialDailyReport ?? []);
    let CURRENT_MONTHLY_REPORT = @json($initialMonthlyReport ?? []);
    let CURRENT_BEST_SELLING = @json($initialBestSelling ?? []);

    let previewExpenseItems = [];
    let currentBestSellingPreset = 'this_month';

    // Biến phục vụ nhận diện giọng nói liên tục (Continuous Web Speech API + Phát hiện dừng nghỉ nhịp)
    let speechRecognizer = null;
    let isListeningContinuous = false;
    let manualStopRequested = false;
    let committedSpeechText = '';
    let speechPauseTimer = null;

    // Biến dự phòng ghi âm MediaRecorder
    let mediaRecorder = null;
    let recordedChunks = [];
    let isRecordingAudioFallback = false;

    // Biểu đồ Chart.js instances
    let chartMonthlyDaily = null;
    let chartBestSellingFoodBar = null;
    let chartBestSellingDrinkBar = null;

    const OFFLINE_OUTBOX_KEY = 'bamboo_expense_offline_outbox_v1';
    const DRAFT_TRANSCRIPT_KEY = 'bamboo_expense_draft_transcript_v1';

    function apiHeaders(isJson = true) {
        const h = {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        };
        if (isJson) h['Content-Type'] = 'application/json';
        if (STAFF_TOKEN) {
            h['Authorization'] = 'Bearer ' + STAFF_TOKEN;
            h['X-Bamboo-Token'] = STAFF_TOKEN;
        }
        return h;
    }

    function formatVnd(amount) {
        return Number(amount || 0).toLocaleString('vi-VN') + ' VNĐ';
    }

    function formatShortVnd(amount) {
        return Number(amount || 0).toLocaleString('vi-VN') + ' ₫';
    }

    function showPortalToast(msg, type = 'success') {
        const el = document.getElementById('portalToast');
        const body = document.getElementById('portalToastMsg');
        if (!el || !body) return;
        el.className = `toast align-items-center border-0 rounded-3 shadow text-bg-${type === 'error' ? 'danger' : (type === 'warning' ? 'warning' : 'success')}`;
        body.innerText = msg;
        new bootstrap.Toast(el, { delay: 3500 }).show();
    }

    // Chuyển đổi giữa các Tab
    function switchPortalTab(tabId) {
        document.querySelectorAll('.portal-pane').forEach(el => el.classList.add('d-none'));
        const target = document.getElementById('pane-' + tabId);
        if (target) target.classList.remove('d-none');

        document.querySelectorAll('#portalMainTabs .nav-link').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('onclick')?.includes(tabId));
        });
        document.querySelectorAll('#mobileBottomNav button').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tabId);
        });

        if (tabId === 'daily-report') {
            renderDailyReportUI(CURRENT_DAILY_REPORT);
        } else if (tabId === 'monthly-report') {
            renderMonthlyReportUI(CURRENT_MONTHLY_REPORT);
        } else if (tabId === 'best-selling') {
            renderBestSellingUI(CURRENT_BEST_SELLING);
        } else if (tabId === 'catalog') {
            renderCatalogTables();
            loadExpenseAuditLogs();
        }
    }

    // =========================================================================
    // 1. CÔNG NGHỆ NHẬN DIỆN GIỌNG NÓI TIẾNG VIỆT ĐA TẦNG & DỰ PHÒNG
    // =========================================================================
    function initVoiceCapabilitiesCheck() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        const fallbackBox = document.getElementById('audioRecorderFallbackBox');
        if (!SpeechRecognition && fallbackBox) {
            fallbackBox.classList.remove('d-none');
        }

        // Khôi phục bản nháp nếu trước đó đang nhập dở
        const savedDraft = localStorage.getItem(DRAFT_TRANSCRIPT_KEY);
        const inp = document.getElementById('voiceTranscriptTextarea');
        if (savedDraft && inp && !inp.value) {
            inp.value = savedDraft;
        }
        if (inp) {
            inp.addEventListener('input', () => {
                localStorage.setItem(DRAFT_TRANSCRIPT_KEY, inp.value);
            });
        }

        updateOfflineOutboxBadge();
        window.addEventListener('online', () => {
            showPortalToast('🌐 Đã có kết nối mạng trở lại! Đang kiểm tra đồng bộ...', 'success');
            syncOfflineExpenseOutbox();
        });
    }

    function toggleContinuousVoiceExpense() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        const btn = document.getElementById('btnGiantMic');
        const icon = document.getElementById('iconGiantMic');
        const label = document.getElementById('labelGiantMic');
        const banner = document.getElementById('voiceStatusBanner');
        const textarea = document.getElementById('voiceTranscriptTextarea');

        if (!SpeechRecognition) {
            // Tự động chuyển sang chế độ Đọc chính tả gốc của bàn phím điện thoại (iOS/Android)
            focusNativePhoneDictation();
            return;
        }

        if (isListeningContinuous && speechRecognizer) {
            manualStopRequested = true;
            isListeningContinuous = false;
            speechRecognizer.stop();
            return;
        }

        manualStopRequested = false;
        committedSpeechText = textarea.value.trim();
        if (committedSpeechText !== '' && !committedSpeechText.endsWith('|') && !committedSpeechText.endsWith(',')) {
            committedSpeechText += ' | ';
        }

        speechRecognizer = new SpeechRecognition();
        speechRecognizer.lang = 'vi-VN';
        speechRecognizer.continuous = true;
        speechRecognizer.interimResults = true;

        speechRecognizer.onstart = () => {
            isListeningContinuous = true;
            btn.classList.add('listening');
            icon.className = 'fa-solid fa-waveform-lines fa-fade fa-2x mb-1';
            label.innerText = 'ĐANG NGHE...';
            banner.innerHTML = '🟢 <strong>Đang lắng nghe tiếng Việt...</strong> Hãy nói từng khoản chi và <strong>dừng nghỉ nhịp ngắn (~1 giây)</strong> để hệ thống tự động tách thành sản phẩm riêng biệt!';
        };

        speechRecognizer.onresult = (event) => {
            let interim = '';
            let hasNewFinalSegment = false;
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const seg = event.results[i][0].transcript;
                if (event.results[i].isFinal) {
                    // Khi người dùng dừng lại 1 nhịp, trình duyệt chốt isFinal -> chèn dấu ngắt câu " | " để phân biệt sản phẩm!
                    committedSpeechText += seg.trim() + ' | ';
                    hasNewFinalSegment = true;
                } else {
                    interim += seg;
                }
            }
            textarea.value = (committedSpeechText + interim).replace(/\|\s*\|/g, ' | ').trim();
            localStorage.setItem(DRAFT_TRANSCRIPT_KEY, textarea.value);

            // Tự động phát hiện người dùng dừng lại (pause ~850ms) để tách sản phẩm tức thì ngay khi đang mở Micro
            if (speechPauseTimer) clearTimeout(speechPauseTimer);
            speechPauseTimer = setTimeout(() => {
                if (interim.trim() !== '') {
                    committedSpeechText += interim.trim() + ' | ';
                    interim = '';
                    textarea.value = committedSpeechText.replace(/\|\s*\|/g, ' | ').trim();
                }
                const liveText = textarea.value.replace(/[\|\s,]+$/, '').trim();
                if (liveText.length >= 4) {
                    analyzeVoiceExpenseTranscript(liveText, true);
                }
            }, hasNewFinalSegment ? 300 : 900);
        };

        speechRecognizer.onerror = (event) => {
            if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                manualStopRequested = true;
                isListeningContinuous = false;
                btn.classList.remove('listening');
                icon.className = 'fa-solid fa-microphone fa-2x mb-1';
                label.innerText = 'BẤM ĐỂ NÓI';
                banner.innerHTML = '⚠️ Trình duyệt chặn quyền Micro hoặc chưa bật HTTPS. Đã chuyển sang <strong>Chế độ Đọc chính tả Bàn phím Điện thoại</strong>!';
                document.getElementById('audioRecorderFallbackBox')?.classList.remove('d-none');
                focusNativePhoneDictation();
            }
        };

        speechRecognizer.onend = () => {
            // Nếu người dùng chỉ nghỉ lấy hơi ngắn mà chưa bấm dừng -> tự nối phiên nghe (trên Android/iOS)
            if (!manualStopRequested && isListeningContinuous) {
                try {
                    if (committedSpeechText !== '' && !committedSpeechText.trim().endsWith('|')) {
                        committedSpeechText = committedSpeechText.trim() + ' | ';
                    }
                    speechRecognizer.start();
                    return;
                } catch (e) {}
            }

            if (speechPauseTimer) clearTimeout(speechPauseTimer);
            isListeningContinuous = false;
            btn.classList.remove('listening');
            icon.className = 'fa-solid fa-microphone fa-2x mb-1';
            label.innerText = 'BẤM ĐỂ NÓI';

            const finalTxt = textarea.value.replace(/[\|\s,]+$/, '').trim();
            textarea.value = finalTxt;
            if (finalTxt !== '') {
                analyzeVoiceExpenseTranscript(finalTxt, false);
            } else {
                banner.innerHTML = '🎙️ Chạm nút Micro lớn ở trên rồi đọc liên tục các khoản chi trong ngày!';
            }
        };

        try {
            speechRecognizer.start();
        } catch (err) {
            focusNativePhoneDictation();
        }
    }

    function focusNativePhoneDictation() {
        const textarea = document.getElementById('voiceTranscriptTextarea');
        const banner = document.getElementById('voiceStatusBanner');
        if (textarea) {
            textarea.focus();
        }
        if (banner) {
            banner.innerHTML = '📲 <strong>Chế độ Đọc chính tả Điện thoại:</strong> Hãy bấm biểu tượng <strong>🎙️ Micro ở góc bàn phím điện thoại (iPhone/Android)</strong> để đọc liên tục rồi bấm nút Vàng bên dưới!';
        }
    }

    async function toggleAudioFallbackRecording() {
        const btn = document.getElementById('btnFallbackRecordAudio');
        const player = document.getElementById('fallbackAudioPlayer');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showPortalToast('Thiết bị không hỗ trợ ghi âm trực tiếp, vui lòng dùng bàn phím đọc chính tả!', 'warning');
            focusNativePhoneDictation();
            return;
        }

        if (isRecordingAudioFallback && mediaRecorder) {
            mediaRecorder.stop();
            isRecordingAudioFallback = false;
            btn.innerHTML = '<i class="fa-solid fa-record-vinyl me-1"></i>Ghi âm lưu nháp';
            btn.classList.replace('btn-danger', 'btn-outline-info');
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            recordedChunks = [];
            mediaRecorder = new MediaRecorder(stream);
            mediaRecorder.ondataavailable = e => { if (e.data.size > 0) recordedChunks.push(e.data); };
            mediaRecorder.onstop = () => {
                const blob = new Blob(recordedChunks, { type: 'audio/webm' });
                const url = URL.createObjectURL(blob);
                if (player) {
                    player.src = url;
                    player.classList.remove('d-none');
                }
                stream.getTracks().forEach(t => t.stop());
                showPortalToast('Đã lưu đoạn ghi âm dự phòng! Bạn có thể nghe lại và nhập vào ô văn bản.', 'success');
            };
            mediaRecorder.start();
            isRecordingAudioFallback = true;
            btn.innerHTML = '<i class="fa-solid fa-stop me-1"></i>Dừng ghi âm';
            btn.classList.replace('btn-outline-info', 'btn-danger');
        } catch (e) {
            focusNativePhoneDictation();
        }
    }

    function clearVoiceTranscript() {
        const textarea = document.getElementById('voiceTranscriptTextarea');
        if (textarea) textarea.value = '';
        committedSpeechText = '';
        localStorage.removeItem(DRAFT_TRANSCRIPT_KEY);
    }

    function fillAndAnalyzeSample(sampleText) {
        const textarea = document.getElementById('voiceTranscriptTextarea');
        if (textarea) textarea.value = sampleText;
        analyzeVoiceExpenseTranscript(sampleText);
    }

    // =========================================================================
    // 2. GỌI API PHÂN TÍCH CÂU NÓI & HIỂN THỊ THẺ CHỈNH SỬA TRƯỚC KHI LƯU
    // =========================================================================
    async function analyzeVoiceExpenseTranscript(customText = null, isSilentLive = false) {
        const textarea = document.getElementById('voiceTranscriptTextarea');
        const transcript = (customText !== null ? customText : (textarea ? textarea.value : '')).trim();
        const dateVal = document.getElementById('voiceExpenseDateInput')?.value || '{{ $today }}';
        const banner = document.getElementById('voiceStatusBanner');
        const btn = document.getElementById('btnGiantMic');

        if (!transcript) {
            if (!isSilentLive) {
                showPortalToast('Vui lòng nói hoặc nhập câu chi phí trước khi phân tích!', 'warning');
            }
            return;
        }

        if (btn && !isListeningContinuous) btn.classList.add('processing');
        if (banner && !isListeningContinuous) {
            banner.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> <strong>Đang xử lý ngôn ngữ tự nhiên...</strong> Hệ thống đang tách khoản chi theo nhịp dừng và tự động thêm sản phẩm mới vào kho...';
        }

        try {
            const res = await fetch('/bamboo/api/expenses/voice-parse', {
                method: 'POST',
                headers: apiHeaders(true),
                body: JSON.stringify({
                    transcript: transcript,
                    expense_date: dateVal
                })
            });
            const data = await res.json();
            if (btn && !isListeningContinuous) btn.classList.remove('processing');

            if (data.canonical_items && Array.isArray(data.canonical_items)) {
                CANONICAL_ITEMS = data.canonical_items;
                renderCatalogTables();
            }

            if (data.ok && Array.isArray(data.items) && data.items.length > 0) {
                if (data.expense_date) {
                    const dateInput = document.getElementById('voiceExpenseDateInput');
                    if (dateInput) dateInput.value = data.expense_date;
                }

                previewExpenseItems = data.items.map(it => ({
                    ...it,
                    client_expense_uuid: 'EXP-' + Date.now() + '-' + Math.random().toString(36).substring(2, 9),
                    input_source: 'voice',
                    raw_transcript: transcript,
                    receipt_image_url: ''
                }));

                if (banner) {
                    banner.innerHTML = isListeningContinuous
                        ? `🟢 <strong>Đang nghe & tách trực tiếp (${data.items.length} sản phẩm):</strong> Nói tiếp hoặc bấm nút tròn để kết thúc!`
                        : `✅ <strong>Hoàn tất nhận diện:</strong> ${data.message}`;
                }
                renderExpensePreviewCards();
            } else if (!isSilentLive) {
                if (banner) {
                    banner.innerHTML = `⚠️ ${data.message || 'Chưa nhận diện được khoản chi rõ ràng. Bạn có thể bấm Thêm dòng để nhập!'}`;
                }
                showPortalToast(data.message || 'Chưa tách được khoản chi', 'warning');
            }
        } catch (err) {
            if (btn && !isListeningContinuous) btn.classList.remove('processing');
            if (banner && !isSilentLive) {
                banner.innerHTML = '⚠️ Mất kết nối tới máy chủ. Bạn vẫn có thể thêm dòng thủ công và lưu vào hàng đợi Offline!';
            }
        }
    }

    function addBlankExpensePreviewRow() {
        const dateVal = document.getElementById('voiceExpenseDateInput')?.value || '{{ $today }}';
        const defaultCat = EXPENSE_CATEGORIES[0] || { id: 1, name: 'Hải sản' };
        previewExpenseItems.push({
            expense_date: dateVal,
            raw_item_name: '',
            item_name: '',
            category_id: defaultCat.id,
            category_name: defaultCat.name,
            quantity: 1,
            unit: 'khoản',
            unit_price: 0,
            total_amount: 0,
            payment_method: 'cash',
            vendor_name: '',
            notes: '',
            receipt_image_url: '',
            input_source: 'keyboard',
            confidence_status: 'needs_review',
            warnings: ['Vui lòng nhập Tên hàng hóa và Số tiền'],
            client_expense_uuid: 'EXP-KB-' + Date.now() + '-' + Math.random().toString(36).substring(2, 9)
        });
        renderExpensePreviewCards();
    }

    function renderExpensePreviewCards() {
        const container = document.getElementById('expensePreviewCardsContainer');
        const countBadge = document.getElementById('previewItemsCountBadge');
        const sumText = document.getElementById('previewTotalSumText');
        const btnSave = document.getElementById('btnSaveBatchExpenses');

        if (!container) return;
        countBadge.innerText = previewExpenseItems.length;

        if (previewExpenseItems.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="fa-solid fa-microphone-lines fs-1 text-secondary opacity-50 mb-2 d-block"></i>
                    Chưa có khoản chi nào trong danh sách chờ lưu.
                </div>`;
            sumText.innerText = '0 ₫';
            btnSave.disabled = true;
            return;
        }

        let grandSum = 0;
        let hasInvalid = false;

        const catOptions = (selectedCatId) => EXPENSE_CATEGORIES.map(c =>
            `<option value="${c.id}" ${Number(c.id) === Number(selectedCatId) ? 'selected' : ''}>${c.name}</option>`
        ).join('');

        container.innerHTML = previewExpenseItems.map((it, idx) => {
            const total = Number(it.total_amount || 0);
            grandSum += total;
            const isNeedsReview = !it.item_name || String(it.item_name).trim() === '' || total <= 0;
            if (isNeedsReview) hasInvalid = true;

            const warningsHtml = (it.warnings && it.warnings.length > 0)
                ? `<div class="alert alert-warning py-1 px-2 mb-2 small"><i class="fa-solid fa-triangle-exclamation me-1"></i>${it.warnings.join(' | ')}</div>`
                : '';

            const newlyCreatedBadge = it.is_newly_created_item
                ? `<span class="badge bg-info text-dark fw-bold"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>🆕 Tự động thêm mới vào kho</span>`
                : (it.canonical_item_id ? `<span class="badge bg-light text-secondary border">Mã kho #${it.canonical_item_id}</span>` : '');

            return `
                <div class="preview-item-card mb-2 ${isNeedsReview ? 'needs-review' : 'verified'}">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge ${isNeedsReview ? 'bg-warning text-dark' : 'bg-success'}">#${idx + 1}</span>
                            <strong class="text-dark" id="previewCardTitle_${idx}">${it.item_name || 'Khoản chi mới'} — ${ Number(it.quantity || 1) } ${it.unit || 'khoản'} — <span class="text-danger">${formatVnd(total)}</span></strong>
                            ${newlyCreatedBadge}
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="removePreviewExpenseRow(${idx})" title="Xóa dòng này">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                    ${warningsHtml}
                    <div class="row g-2 align-items-center">
                        <div class="col-7 col-md-4">
                            <label class="text-muted" style="font-size: 11px;">Tên hàng hóa / dịch vụ *</label>
                            <input type="text" class="form-control form-control-sm fw-bold" value="${it.item_name || ''}"
                                placeholder="VD: Bia Tiger, Đá, Rau, Tôm..."
                                oninput="updatePreviewField(${idx}, 'item_name', this.value)">
                        </div>
                        <div class="col-5 col-md-3">
                            <label class="text-muted" style="font-size: 11px;">Danh mục chi phí</label>
                            <select class="form-select form-select-sm fw-semibold" onchange="updatePreviewField(${idx}, 'category_id', this.value)">
                                ${catOptions(it.category_id)}
                            </select>
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="text-muted" style="font-size: 11px;">Số lượng</label>
                            <input type="number" step="0.1" class="form-control form-control-sm text-center fw-bold" value="${it.quantity ?? 1}"
                                oninput="updatePreviewField(${idx}, 'quantity', this.value)">
                        </div>
                        <div class="col-4 col-md-1">
                            <label class="text-muted" style="font-size: 11px;">Đơn vị</label>
                            <input type="text" class="form-control form-control-sm text-center" value="${it.unit || 'khoản'}"
                                oninput="updatePreviewField(${idx}, 'unit', this.value)">
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="text-muted" style="font-size: 11px;">Tổng tiền (VNĐ) *</label>
                            <input type="number" step="1000" class="form-control form-control-sm fw-bold text-danger" value="${it.total_amount || ''}"
                                placeholder="Số tiền"
                                oninput="updatePreviewField(${idx}, 'total_amount', this.value)">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="text" class="form-control form-control-sm" value="${it.vendor_name || ''}"
                                placeholder="Nhà cung cấp (nếu có)"
                                oninput="updatePreviewField(${idx}, 'vendor_name', this.value)">
                        </div>
                        <div class="col-6 col-md-3">
                            <select class="form-select form-select-sm" onchange="updatePreviewField(${idx}, 'payment_method', this.value)">
                                <option value="cash" ${it.payment_method === 'cash' ? 'selected' : ''}>💵 Tiền mặt</option>
                                <option value="bank_transfer" ${it.payment_method === 'bank_transfer' ? 'selected' : ''}>🏦 Chuyển khoản</option>
                                <option value="debt" ${it.payment_method === 'debt' ? 'selected' : ''}>📒 Công nợ</option>
                            </select>
                        </div>
                        <div class="col-8 col-md-4">
                            <input type="text" class="form-control form-control-sm" value="${it.notes || ''}"
                                placeholder="Ghi chú thêm..."
                                oninput="updatePreviewField(${idx}, 'notes', this.value)">
                        </div>
                        <div class="col-4 col-md-2 text-end">
                            <label class="btn btn-xs btn-outline-secondary w-100 py-1 mb-0" title="Chụp/Tải ảnh hóa đơn">
                                <i class="fa-solid fa-camera me-1"></i>${it.receipt_image_url ? 'Đã đính kèm' : 'Hóa đơn'}
                                <input type="file" accept="image/*" capture="environment" class="d-none" onchange="uploadPreviewReceiptImage(${idx}, this)">
                            </label>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        sumText.innerText = formatShortVnd(grandSum);
        btnSave.disabled = hasInvalid;
    }

    function updatePreviewField(idx, field, val) {
        const item = previewExpenseItems[idx];
        if (!item) return;

        if (field === 'quantity') {
            item.quantity = Math.max(0.01, parseFloat(val) || 1);
            if (item.total_amount > 0) {
                item.unit_price = Math.round(item.total_amount / item.quantity);
            }
        } else if (field === 'total_amount') {
            item.total_amount = Math.max(0, parseFloat(val) || 0);
            item.unit_price = item.quantity > 0 ? Math.round(item.total_amount / item.quantity) : item.total_amount;
        } else if (field === 'category_id') {
            item.category_id = parseInt(val, 10);
        } else {
            item[field] = val;
        }

        if (item.item_name && String(item.item_name).trim() !== '' && item.total_amount > 0) {
            item.confidence_status = 'verified';
            item.warnings = [];
        }

        const titleEl = document.getElementById(`previewCardTitle_${idx}`);
        if (titleEl) {
            titleEl.innerHTML = `${item.item_name || 'Khoản chi mới'} — ${item.quantity} ${item.unit || 'khoản'} — <span class="text-danger">${formatVnd(item.total_amount)}</span>`;
        }

        const grandSum = previewExpenseItems.reduce((acc, r) => acc + Number(r.total_amount || 0), 0);
        const hasInvalid = previewExpenseItems.some(r => !r.item_name || String(r.item_name).trim() === '' || Number(r.total_amount || 0) <= 0);
        document.getElementById('previewTotalSumText').innerText = formatShortVnd(grandSum);
        document.getElementById('btnSaveBatchExpenses').disabled = hasInvalid;
    }

    function removePreviewExpenseRow(idx) {
        previewExpenseItems.splice(idx, 1);
        renderExpensePreviewCards();
    }

    async function uploadPreviewReceiptImage(idx, fileInput) {
        if (!fileInput.files || !fileInput.files[0]) return;
        const file = fileInput.files[0];
        const formData = new FormData();
        formData.append('receipt', file);

        try {
            const headers = apiHeaders(false);
            const res = await fetch('/bamboo/api/expenses/upload-receipt', {
                method: 'POST',
                headers: headers,
                body: formData
            });
            const data = await res.json();
            if (data.ok && previewExpenseItems[idx]) {
                previewExpenseItems[idx].receipt_image_url = data.receipt_image_url;
                showPortalToast('📸 Đã đính kèm ảnh hóa đơn chứng từ!');
                renderExpensePreviewCards();
            } else {
                showPortalToast(data.message || 'Lỗi tải ảnh hóa đơn', 'error');
            }
        } catch (e) {
            showPortalToast('Lỗi kết nối khi tải ảnh hóa đơn', 'error');
        }
    }

    // =========================================================================
    // 3. LƯU KHOẢN CHI & HÀNG ĐỢI OFFLINE CHỐNG TRÙNG LẶP KHI MẤT MẠNG
    // =========================================================================
    async function submitVerifiedExpensesBatch() {
        if (previewExpenseItems.length === 0) return;

        const dateVal = document.getElementById('voiceExpenseDateInput')?.value || '{{ $today }}';
        const payloadItems = previewExpenseItems.map(it => ({
            ...it,
            expense_date: dateVal
        }));

        const btnSave = document.getElementById('btnSaveBatchExpenses');
        if (btnSave) btnSave.disabled = true;

        try {
            const res = await fetch('/bamboo/api/expenses/batch-store', {
                method: 'POST',
                headers: apiHeaders(true),
                body: JSON.stringify({ items: payloadItems })
            });
            const data = await res.json();
            if (data.ok) {
                showPortalToast(data.message || 'Đã lưu chi phí thành công!', 'success');
                previewExpenseItems = [];
                clearVoiceTranscript();
                renderExpensePreviewCards();

                if (data.canonical_items) {
                    CANONICAL_ITEMS = data.canonical_items;
                }
                if (data.daily_report) {
                    CURRENT_DAILY_REPORT = data.daily_report;
                    renderQuickTodaySummary(CURRENT_DAILY_REPORT);
                }
                loadMonthlyExpenseReport();
            } else {
                if (btnSave) btnSave.disabled = false;
                showPortalToast(data.message || 'Không thể lưu chi phí', 'error');
            }
        } catch (networkErr) {
            // Mất mạng -> Cất vào Hàng đợi Offline (localStorage) để không mất dữ liệu của người dùng!
            saveToOfflineExpenseOutbox(payloadItems);
            previewExpenseItems = [];
            clearVoiceTranscript();
            renderExpensePreviewCards();
            showPortalToast('⚠️ Điện thoại đang mất mạng! Đã lưu an toàn vào Hàng đợi Offline, sẽ tự động gửi khi có mạng lại.', 'warning');
        }
    }

    function saveToOfflineExpenseOutbox(items) {
        let outbox = [];
        try {
            outbox = JSON.parse(localStorage.getItem(OFFLINE_OUTBOX_KEY) || '[]');
        } catch (e) { outbox = []; }
        outbox.push(...items);
        localStorage.setItem(OFFLINE_OUTBOX_KEY, JSON.stringify(outbox));
        updateOfflineOutboxBadge();
    }

    function updateOfflineOutboxBadge() {
        let outbox = [];
        try {
            outbox = JSON.parse(localStorage.getItem(OFFLINE_OUTBOX_KEY) || '[]');
        } catch (e) { outbox = []; }
        const badge = document.getElementById('offlineOutboxBadge');
        const cntEl = document.getElementById('offlineOutboxCount');
        if (!badge || !cntEl) return;
        if (outbox.length > 0) {
            cntEl.innerText = outbox.length;
            badge.classList.remove('d-none');
        } else {
            badge.classList.add('d-none');
        }
    }

    async function syncOfflineExpenseOutbox() {
        let outbox = [];
        try {
            outbox = JSON.parse(localStorage.getItem(OFFLINE_OUTBOX_KEY) || '[]');
        } catch (e) { outbox = []; }
        if (outbox.length === 0) return;

        try {
            const res = await fetch('/bamboo/api/expenses/batch-store', {
                method: 'POST',
                headers: apiHeaders(true),
                body: JSON.stringify({ items: outbox })
            });
            const data = await res.json();
            if (data.ok) {
                localStorage.removeItem(OFFLINE_OUTBOX_KEY);
                updateOfflineOutboxBadge();
                showPortalToast(`☁️ Đã đồng bộ thành công ${outbox.length} khoản chi từ hàng đợi Offline!`, 'success');
                if (data.daily_report) {
                    CURRENT_DAILY_REPORT = data.daily_report;
                    renderQuickTodaySummary(CURRENT_DAILY_REPORT);
                }
            }
        } catch (e) {
            showPortalToast('Chưa có kết nối mạng ổn định để đồng bộ.', 'warning');
        }
    }

    // =========================================================================
    // 4. HIỂN THỊ BÁO CÁO CHI PHÍ HÀNG NGÀY (DAILY REPORT)
    // =========================================================================
    function renderQuickTodaySummary(rep) {
        if (!rep || !rep.summary) return;
        document.getElementById('quickTodayDateLabel').innerText = rep.date_display || '';
        document.getElementById('quickTodayTotalBadge').innerText = rep.summary.total_spent_formatted || '0 VNĐ';

        const box = document.getElementById('quickTodayTransactionsList');
        if (!box) return;
        const txs = rep.transactions || [];
        if (txs.length === 0) {
            box.innerHTML = '<div class="text-center text-muted small py-3">Chưa có khoản chi nào được ghi nhận trong ngày này.</div>';
            return;
        }

        box.innerHTML = `
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Hàng hóa</th>
                        <th>Danh mục</th>
                        <th class="text-center">SL</th>
                        <th class="text-end">Tổng tiền</th>
                        <th class="text-end">Sửa/Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    ${txs.slice(0, 8).map(t => `
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">${t.item_name}</div>
                                <small class="text-muted">${t.expense_time || ''} • ${t.input_source_label}</small>
                            </td>
                            <td><span class="badge" style="background:${t.category_color}">${t.category_name}</span></td>
                            <td class="text-center fw-semibold">${t.quantity_formatted} ${t.unit}</td>
                            <td class="text-end fw-bold text-danger">${t.total_amount_formatted}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1" onclick="openEditExpenseModal(${escAttr(JSON.stringify(t))})"><i class="fa-solid fa-pen"></i></button>
                                <button type="button" class="btn btn-xs btn-outline-danger py-0 px-1" data-exp-id="${Number(t.id)}" data-exp-name="${escAttr(t.item_name)}" onclick="confirmDeleteExpense(this.dataset.expId, this.dataset.expName)"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    }

    async function loadDailyExpenseReport(dateStr) {
        try {
            const res = await fetch(`/bamboo/api/expenses/daily-report?date=${encodeURIComponent(dateStr || '')}`, {
                headers: apiHeaders(false)
            });
            const data = await res.json();
            if (data.ok) {
                CURRENT_DAILY_REPORT = data;
                renderDailyReportUI(data);
                renderQuickTodaySummary(data);
            }
        } catch (e) {
            showPortalToast('Không thể tải báo cáo ngày', 'error');
        }
    }

    function renderDailyReportUI(rep) {
        if (!rep || !rep.summary) return;
        document.getElementById('dailyReportDateFilter').value = rep.date;
        document.getElementById('dailyKpiTotalSpent').innerText = rep.summary.total_spent_formatted;
        document.getElementById('dailyKpiDateSub').innerText = 'Ngày ' + rep.date_display;
        document.getElementById('dailyKpiTxCount').innerText = rep.summary.transactions_count + ' giao dịch';
        document.getElementById('dailyKpiSourceSub').innerText = `🎙️ ${rep.summary.voice_count} giọng nói • ⌨️ ${rep.summary.keyboard_count} bàn phím`;
        document.getElementById('dailyKpiCatItemCount').innerText = rep.summary.categories_count + ' danh mục';
        document.getElementById('dailyKpiDistinctItemsSub').innerText = rep.summary.items_count + ' mặt hàng';
        document.getElementById('dailyKpiCashAmount').innerText = '💵 Tiền mặt: ' + formatShortVnd(rep.summary.cash_total);
        document.getElementById('dailyKpiBankAmount').innerText = '🏦 Chuyển khoản: ' + formatShortVnd(rep.summary.bank_total);

        // Chips các ngày gần đây
        const chipsBox = document.getElementById('recentExpenseDaysChips');
        if (chipsBox) {
            const recent = rep.recent_days || [];
            chipsBox.innerHTML = recent.length > 0
                ? `<span class="small text-muted align-self-center me-1">Xem nhanh ngày có chi:</span>` + recent.map(d => `
                    <button type="button" class="btn btn-xs ${d.date === rep.date ? 'btn-dark' : 'btn-outline-secondary'} py-0 px-2" style="font-size:11px;" onclick="loadDailyExpenseReport('${d.date}')">
                        ${d.date_display} (${d.day_total_formatted})
                    </button>
                `).join('')
                : '<span class="small text-muted">Chọn ngày bất kỳ ở trên để xem lại nhật ký chi tiêu.</span>';
        }

        // Theo danh mục
        const catBox = document.getElementById('dailyByCategoryContainer');
        if (catBox) {
            const cats = rep.by_category || [];
            catBox.innerHTML = cats.length === 0
                ? '<div class="text-muted small text-center py-3">Chưa có dữ liệu</div>'
                : cats.map(c => `
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                            <span><span class="badge me-1" style="background:${c.category_color}"><i class="fa-solid ${c.category_icon}"></i></span>${c.category_name} (${c.transactions_count})</span>
                            <span class="text-dark fw-bold">${c.total_amount_formatted} (${c.share_percent}%)</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar" style="width:${c.share_percent}%; background:${c.category_color};"></div>
                        </div>
                    </div>
                `).join('');
        }

        // Theo mặt hàng
        const itemBox = document.getElementById('dailyByItemContainer');
        if (itemBox) {
            const items = rep.by_item || [];
            itemBox.innerHTML = items.length === 0
                ? '<div class="text-muted small text-center py-3">Chưa có dữ liệu</div>'
                : items.map(it => `
                    <div class="d-flex justify-content-between align-items-center border-bottom py-1 small">
                        <div>
                            <div class="fw-bold text-dark">${it.item_name}</div>
                            <small class="text-muted">${it.total_quantity_formatted} • ${it.category_name}</small>
                        </div>
                        <div class="text-end fw-bold text-danger">${it.total_amount_formatted}</div>
                    </div>
                `).join('');
        }

        // Khoản chi lớn
        const majorBox = document.getElementById('dailyMajorExpensesContainer');
        if (majorBox) {
            const majors = rep.major_expenses || [];
            majorBox.innerHTML = majors.length === 0
                ? '<div class="text-muted small text-center py-3">Chưa có dữ liệu</div>'
                : majors.map((m, idx) => `
                    <div class="d-flex justify-content-between align-items-center border-bottom py-1 small">
                        <div>
                            <span class="badge bg-danger me-1">#${idx + 1}</span>
                            <strong class="text-dark">${m.item_name}</strong>
                            <small class="text-muted d-block">${m.quantity_formatted} ${m.unit} × ${m.unit_price_formatted}</small>
                        </div>
                        <div class="fw-bold text-danger">${m.total_amount_formatted}</div>
                    </div>
                `).join('');
        }

        // Bảng giao dịch chi tiết
        const txWrapper = document.getElementById('dailyTransactionsTableWrapper');
        if (txWrapper) {
            const txs = rep.transactions || [];
            if (txs.length === 0) {
                txWrapper.innerHTML = '<div class="text-center text-muted py-4">Chưa có giao dịch chi phí nào trong ngày này.</div>';
                return;
            }
            txWrapper.innerHTML = `
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th>Mã phiếu / Giờ</th>
                            <th>Tên hàng hóa</th>
                            <th>Danh mục</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Tổng tiền</th>
                            <th>Thanh toán & Nguồn</th>
                            <th>Ghi chú / HĐ</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${txs.map(t => `
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark">${t.expense_code}</div>
                                    <small class="text-muted">${t.expense_time}</small>
                                </td>
                                <td class="fw-bold text-dark">${t.item_name}</td>
                                <td><span class="badge" style="background:${t.category_color}">${t.category_name}</span></td>
                                <td class="text-center fw-bold">${t.quantity_formatted} ${t.unit}</td>
                                <td class="text-end">${t.unit_price_formatted}</td>
                                <td class="text-end fw-bold text-danger fs-6">${t.total_amount_formatted}</td>
                                <td>
                                    <div>${t.payment_method_label}</div>
                                    <small class="text-muted">${t.input_source_label} • ${t.created_by_name}</small>
                                </td>
                                <td>
                                    <small class="text-muted d-block">${t.vendor_name ? 'NCC: ' + t.vendor_name : ''} ${t.notes || ''}</small>
                                    ${t.receipt_image_url ? `<a href="${t.receipt_image_url}" target="_blank" class="badge bg-info text-dark text-decoration-none"><i class="fa-solid fa-image me-1"></i>Xem ảnh HĐ</a>` : ''}
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary" onclick="openEditExpenseModal(${escAttr(JSON.stringify(t))})" title="Chỉnh sửa"><i class="fa-solid fa-pen"></i></button>
                                        <button type="button" class="btn btn-outline-danger" data-exp-id="${Number(t.id)}" data-exp-name="${escAttr(t.item_name)}" onclick="confirmDeleteExpense(this.dataset.expId, this.dataset.expName)" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }
    }

    // =========================================================================
    // 5. BÁO CÁO THÁNG & GỘP KHOẢN CHI TRÙNG LẶP (MONTHLY REPORT)
    // =========================================================================
    async function loadMonthlyExpenseReport(useCustomRange = false) {
        const monthVal = document.getElementById('monthlyReportMonthFilter')?.value || '{{ $currentMonth }}';
        const startVal = useCustomRange ? (document.getElementById('monthlyCustomStart')?.value || '') : '';
        const endVal = useCustomRange ? (document.getElementById('monthlyCustomEnd')?.value || '') : '';

        const params = new URLSearchParams({ month: monthVal });
        if (startVal && endVal) {
            params.set('start_date', startVal);
            params.set('end_date', endVal);
        }

        try {
            const res = await fetch('/bamboo/api/expenses/monthly-report?' + params.toString(), {
                headers: apiHeaders(false)
            });
            const data = await res.json();
            if (data.ok) {
                CURRENT_MONTHLY_REPORT = data;
                renderMonthlyReportUI(data);
            }
        } catch (e) {
            showPortalToast('Lỗi tải báo cáo tháng', 'error');
        }
    }

    function renderMonthlyReportUI(rep) {
        if (!rep || !rep.summary) return;
        const s = rep.summary;

        document.getElementById('monthlyKpiPeriodLabel').innerText = 'TỔNG CHI (' + (rep.period_label || '').toUpperCase() + ')';
        document.getElementById('monthlyKpiTotalSpent').innerText = s.total_spent_formatted;

        const diffEl = document.getElementById('monthlyKpiDiffText');
        if (diffEl) {
            const sign = s.diff_amount >= 0 ? '▲ +' : '▼ ';
            diffEl.className = 'fs-5 fw-bold mt-1 ' + (s.diff_amount > 0 ? 'text-danger' : 'text-success');
            diffEl.innerText = `${sign}${s.diff_percent}% (${s.diff_amount_formatted})`;
        }
        document.getElementById('monthlyKpiPrevTotalSub').innerText = `${rep.prev_period_label}: ${s.prev_total_spent_formatted}`;
        document.getElementById('monthlyKpiTxCount').innerText = `${s.transactions_count} lần nhập`;
        document.getElementById('monthlyKpiItemsSub').innerText = `${s.distinct_items_count} mặt hàng chuẩn hóa`;
        document.getElementById('monthlyKpiAnomaliesCount').innerText = `${s.anomalies_count} cảnh báo`;
        document.getElementById('monthlyKpiAvgDaySub').innerText = `TB ngày có chi: ${formatShortVnd(s.avg_per_active_day)}`;

        // Cảnh báo tăng bất thường
        const anomBox = document.getElementById('monthlyAnomaliesBanner');
        if (anomBox) {
            const anoms = rep.anomalies || [];
            if (anoms.length === 0) {
                anomBox.classList.add('d-none');
            } else {
                anomBox.classList.remove('d-none');
                anomBox.innerHTML = `
                    <div class="alert alert-warning border-warning rounded-4 mb-0 shadow-sm">
                        <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-triangle-exclamation text-danger me-1"></i>Phát hiện ${anoms.length} khoản chi / đơn giá tăng bất thường cần lưu ý:</div>
                        <ul class="mb-0 small">
                            ${anoms.map(a => `<li><strong>${a.title}:</strong> ${a.description}</li>`).join('')}
                        </ul>
                    </div>
                `;
            }
        }

        // Bảng Tổng hợp Mặt hàng chuẩn hóa (Gộp các khoản chi trùng lặp trong tháng)
        const itemWrapper = document.getElementById('monthlyAggregatedItemsTableWrapper');
        if (itemWrapper) {
            const items = rep.by_item || [];
            if (items.length === 0) {
                itemWrapper.innerHTML = '<div class="text-center text-muted py-4">Chưa có dữ liệu chi phí trong kỳ này.</div>';
            } else {
                itemWrapper.innerHTML = `
                    <table class="table table-hover align-middle mb-0" id="monthlyItemsAggTable">
                        <thead class="table-dark small">
                            <tr>
                                <th>#</th>
                                <th>Mặt Hàng Chuẩn Hóa</th>
                                <th>Danh Mục</th>
                                <th class="text-center">Số Lần Nhập</th>
                                <th class="text-center">Tổng Số Lượng</th>
                                <th class="text-end">Giá Nhập Trung Bình</th>
                                <th class="text-end">Tổng Chi Phí Tháng</th>
                                <th class="text-end">Tỷ Trọng</th>
                                <th class="text-center">Lịch Sử Nhập</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            ${items.map((it, idx) => `
                                <tr class="monthly-agg-item-row" data-search="${(it.item_name + ' ' + it.category_name).toLowerCase()}">
                                    <td class="fw-bold text-muted">${idx + 1}</td>
                                    <td>
                                        <div class="fw-bold text-dark fs-6">${it.item_name}</div>
                                        <small class="text-success fw-semibold">${it.summary_sentence}</small>
                                    </td>
                                    <td><span class="badge" style="background:${it.category_color}">${it.category_name}</span></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary border border-primary px-2 py-1 fw-bold">${it.purchase_count} lần</span>
                                    </td>
                                    <td class="text-center fw-bold text-dark fs-6">${it.total_quantity_formatted}</td>
                                    <td class="text-end fw-semibold text-dark">${it.avg_unit_price_formatted}</td>
                                    <td class="text-end fw-bold text-danger fs-6">${it.total_amount_formatted}</td>
                                    <td class="text-end">
                                        <div class="fw-semibold">${it.share_percent}%</div>
                                        <div class="progress" style="height: 5px; width: 65px; margin-left: auto;">
                                            <div class="progress-bar bg-success" style="width:${it.share_percent}%"></div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-success fw-bold py-1 px-2" onclick="openItemMonthlyHistoryModal(${idx})">
                                            <i class="fa-solid fa-clock-rotate-left me-1"></i>Xem ${it.purchase_count} lần
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                        <tfoot class="table-warning fw-bold">
                            <tr>
                                <td colspan="3">TỔNG CỘNG ĐỐI CHIẾU TOÀN THÁNG</td>
                                <td class="text-center">${s.transactions_count} lần</td>
                                <td class="text-center">${s.distinct_items_count} mặt hàng</td>
                                <td></td>
                                <td class="text-end text-danger fs-6">${s.total_spent_formatted}</td>
                                <td class="text-end">100%</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                `;
            }
        }

        // Bảng theo Danh mục
        const catWrapper = document.getElementById('monthlyByCategoryTableWrapper');
        if (catWrapper) {
            const cats = rep.by_category || [];
            catWrapper.innerHTML = cats.length === 0
                ? '<div class="text-muted text-center py-4 small">Chưa có dữ liệu</div>'
                : `<table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Danh mục</th><th class="text-center">Số GD</th><th class="text-end">Tổng chi</th><th class="text-end">So kỳ trước</th></tr>
                    </thead>
                    <tbody>
                        ${cats.map(c => `
                            <tr>
                                <td><span class="badge me-1" style="background:${c.category_color}"><i class="fa-solid ${c.category_icon}"></i></span><strong>${c.category_name}</strong></td>
                                <td class="text-center">${c.transactions_count}</td>
                                <td class="text-end fw-bold text-dark">${c.total_amount_formatted}</td>
                                <td class="text-end ${c.diff_amount > 0 ? 'text-danger' : 'text-success'}">${c.diff_amount >= 0 ? '+' : ''}${c.diff_percent}%</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>`;
        }

        // Biểu đồ chi phí theo ngày trong tháng
        renderMonthlyDailyChart(rep.by_day || []);

        // Bảng giao dịch gốc trong tháng
        const txWrapper = document.getElementById('monthlyTransactionsTableWrapper');
        if (txWrapper) {
            const txs = rep.transactions || [];
            txWrapper.innerHTML = txs.length === 0
                ? '<div class="text-center text-muted py-3 small">Chưa có giao dịch gốc trong kỳ.</div>'
                : `<table class="table table-sm table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Ngày</th><th>Mã phiếu</th><th>Mặt hàng</th><th>Danh mục</th><th class="text-center">SL</th><th class="text-end">Đơn giá</th><th class="text-end">Tổng tiền</th><th>Nguồn</th></tr>
                    </thead>
                    <tbody>
                        ${txs.slice(0, 100).map(t => `
                            <tr>
                                <td class="fw-semibold">${t.expense_date_display} <small class="text-muted">${t.expense_time}</small></td>
                                <td><code>${t.expense_code}</code></td>
                                <td class="fw-bold">${t.item_name}</td>
                                <td><span class="badge" style="background:${t.category_color}">${t.category_name}</span></td>
                                <td class="text-center">${t.quantity_formatted} ${t.unit}</td>
                                <td class="text-end">${t.unit_price_formatted}</td>
                                <td class="text-end fw-bold text-danger">${t.total_amount_formatted}</td>
                                <td>${t.input_source_label}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>`;
        }
    }

    function openItemMonthlyHistoryModal(itemIdx) {
        const items = CURRENT_MONTHLY_REPORT?.by_item || [];
        const it = items[itemIdx];
        if (!it) return;

        document.getElementById('itemHistoryModalTitle').innerText = `📦 Tổng Hợp & Lịch Sử Nhập: ${it.item_name.toUpperCase()}`;
        const body = document.getElementById('itemHistoryModalBody');
        const history = it.history || [];

        body.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3 bg-light border text-center">
                        <div class="small text-muted">Số lần nhập</div>
                        <div class="fs-5 fw-bold text-primary">${it.purchase_count} lần</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3 bg-light border text-center">
                        <div class="small text-muted">Tổng số lượng</div>
                        <div class="fs-5 fw-bold text-dark">${it.total_quantity_formatted}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3 bg-light border text-center">
                        <div class="small text-muted">Tổng chi phí</div>
                        <div class="fs-5 fw-bold text-danger">${it.total_amount_formatted}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3 bg-light border text-center">
                        <div class="small text-muted">Giá nhập trung bình</div>
                        <div class="fs-6 fw-bold text-success">${it.avg_unit_price_formatted}</div>
                    </div>
                </div>
            </div>
            <h6 class="fw-bold small text-dark mb-2">Chi tiết ${history.length} lần nhập theo ngày:</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th>Lần</th>
                            <th>Ngày nhập</th>
                            <th>Tên ghi nhận</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-end">Đơn giá nhập</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${history.map((h, i) => `
                            <tr>
                                <td class="text-center fw-bold">#${i + 1}</td>
                                <td class="fw-semibold">${h.day_of_month} (${h.expense_date_display})</td>
                                <td>${h.item_name}</td>
                                <td class="text-center fw-bold">${h.quantity_formatted}</td>
                                <td class="text-end">${h.unit_price_formatted}</td>
                                <td class="text-end fw-bold text-danger">${h.total_amount_formatted}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
        new bootstrap.Modal(document.getElementById('itemMonthlyHistoryModal')).show();
    }

    function filterMonthlyItemsTable() {
        const q = (document.getElementById('monthlyItemSearchInput')?.value || '').toLowerCase().trim();
        document.querySelectorAll('.monthly-agg-item-row').forEach(tr => {
            const match = !q || (tr.dataset.search || '').includes(q);
            tr.style.display = match ? '' : 'none';
        });
    }

    function renderMonthlyDailyChart(byDay) {
        const ctx = document.getElementById('monthlyDailyExpenseChart');
        if (!ctx || typeof Chart === 'undefined') return;
        if (chartMonthlyDaily) chartMonthlyDaily.destroy();

        chartMonthlyDaily = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: byDay.map(d => d.day_short),
                datasets: [{
                    label: 'Chi phí trong ngày (VNĐ)',
                    data: byDay.map(d => d.total_amount),
                    backgroundColor: '#2D6A3E',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    // =========================================================================
    // 6. MODULE A: THỐNG KÊ MÓN ĂN BÁN CHẠY (BEST-SELLING DISHES)
    // =========================================================================
    function selectBestSellingPreset(preset) {
        currentBestSellingPreset = preset;
        document.querySelectorAll('#bestSellingPresetBtns button').forEach(b => {
            if (b.dataset.preset === preset) {
                b.classList.replace('btn-outline-dark', 'btn-dark');
                b.classList.add('active');
            } else {
                b.classList.replace('btn-dark', 'btn-outline-dark');
                b.classList.remove('active');
            }
        });
        loadBestSellingReport();
    }

    async function loadBestSellingReport() {
        const startDate = document.getElementById('bsStartDate')?.value || '';
        const endDate = document.getElementById('bsEndDate')?.value || '';
        const limit = document.getElementById('bsLimitSelect')?.value || '35';
        const categoryId = document.getElementById('bsCategorySelect')?.value || '';

        const params = new URLSearchParams({
            preset: currentBestSellingPreset,
            limit: limit,
            category_id: categoryId
        });
        if (currentBestSellingPreset === 'custom') {
            params.set('start_date', startDate);
            params.set('end_date', endDate);
        }

        try {
            const res = await fetch('/bamboo/api/reports/best-selling?' + params.toString(), {
                headers: apiHeaders(false)
            });
            const data = await res.json();
            if (data.ok) {
                CURRENT_BEST_SELLING = data;
                renderBestSellingUI(data);
            }
        } catch (e) {
            showPortalToast('Lỗi tải thống kê món bán chạy', 'error');
        }
    }

    function renderBestSellingSectionTableHtml(items, sectionType) {
        if (!Array.isArray(items) || items.length === 0) {
            return '<div class="text-center text-muted py-4">Chưa có dữ liệu trong khoảng thời gian này.</div>';
        }
        const headerBg = sectionType === 'food' ? 'background:#1B432C;color:#fff;' : 'background:#0F172A;color:#fff;';
        const itemLabel = sectionType === 'food' ? 'Món Ăn (Food)' : 'Đồ Uống (Drinks)';
        const badgeColor = sectionType === 'food' ? 'bg-success' : 'bg-primary';
        const barColor = sectionType === 'food' ? 'bg-success' : 'bg-primary';

        return `
            <table class="table table-hover align-middle mb-0">
                <thead class="small" style="${headerBg}">
                    <tr>
                        <th class="text-center" style="width: 60px;">Hạng</th>
                        <th>${itemLabel}</th>
                        <th>Danh Mục</th>
                        <th class="text-end">Giá Bán</th>
                        <th class="text-center">Tổng SL Bán</th>
                        <th class="text-end">Tổng Doanh Thu</th>
                        <th class="text-end">Tỷ Trọng Trong Mục</th>
                        <th class="text-center">Chi Tiết</th>
                    </tr>
                </thead>
                <tbody class="small">
                    ${items.map(it => {
                        const rClass = it.rank === 1 ? 'rank-1' : (it.rank === 2 ? 'rank-2' : (it.rank === 3 ? 'rank-3' : 'rank-other'));
                        const statusBadge = it.dish_status !== 'active'
                            ? `<span class="badge bg-warning text-dark ms-1">${it.dish_status_label}</span>`
                            : '';
                        const sharePct = it.section_revenue_share_percent !== undefined ? it.section_revenue_share_percent : it.revenue_share_percent;
                        return `
                            <tr>
                                <td class="text-center"><span class="rank-badge ${rClass}">${it.rank}</span></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="${it.image_url}" class="dish-avatar" onerror="this.src='/images/bamboo/bamboo-logo.png'">
                                        <div>
                                            <div class="fw-bold text-dark fs-6">${it.dish_name} ${statusBadge}</div>
                                            <small class="text-muted">${it.dish_name_en || ''} • ${it.orders_count} đơn gọi</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border">${it.category_name}</span></td>
                                <td class="text-end fw-semibold">
                                    ${it.current_price_formatted}
                                    ${it.price_changed ? `<small class="d-block text-muted">TB: ${it.avg_selling_price_formatted}</small>` : ''}
                                </td>
                                <td class="text-center">
                                    <span class="badge ${it.total_qty > 0 ? badgeColor : 'bg-secondary'} px-3 py-2 fs-6 fw-bold">${it.total_qty}</span>
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold ${it.gross_revenue > 0 ? 'text-success' : 'text-muted'} fs-6">${it.gross_revenue_formatted}</div>
                                    ${it.discount_allocated > 0 ? `<small class="text-muted">Thực thu: ${it.net_revenue_formatted}</small>` : ''}
                                </td>
                                <td class="text-end" style="min-width: 140px;">
                                    <div class="fw-bold text-dark">${sharePct}%</div>
                                    <div class="progress mt-1" style="height: 6px;">
                                        <div class="progress-bar ${barColor}" style="width:${Math.min(100, sharePct)}%"></div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-outline-primary fw-bold py-1 px-2" onclick="openDishSalesHistory('${it.dish_key}', '${String(it.dish_name || '').replace(/'/g, "\\'")}')">
                                        <i class="fa-solid fa-clock-rotate-left me-1"></i>Lịch sử bán
                                    </button>
                                </td>
                            </tr>
                        `;
                    }).join('')}
                </tbody>
            </table>
        `;
    }

    function renderBestSellingUI(rep) {
        if (!rep || !rep.summary) return;
        const s = rep.summary;
        const foodSec = rep.food_section || { items: [], summary: {} };
        const drinkSec = rep.drink_section || { items: [], summary: {} };

        document.getElementById('bsStartDate').value = rep.filter?.start_date || '';
        document.getElementById('bsEndDate').value = rep.filter?.end_date || '';
        document.getElementById('bsPeriodLabelBadge').innerText = rep.filter?.label || '';

        document.getElementById('bsKpiTotalQty').innerText = s.total_quantity_sold + ' phần';
        document.getElementById('bsKpiOrdersCount').innerText = `Trên ${s.total_orders_count} đơn bán thành công`;
        document.getElementById('bsKpiGrossRevenue').innerText = s.gross_revenue_formatted;
        document.getElementById('bsKpiNetRevenue').innerText = s.net_revenue_formatted;
        document.getElementById('bsKpiDiscountSub').innerText = `KM: -${s.total_discount_formatted}`;

        // Quán quân Đồ Ăn (#1 Food)
        const topFood = foodSec.summary?.top_1_item || s.top_1_food;
        if (topFood) {
            document.getElementById('bsKpiTop1FoodName').innerText = '🏆 ' + topFood.dish_name;
            document.getElementById('bsKpiTop1FoodSub').innerText = `${topFood.total_qty} phần • ${topFood.gross_revenue_formatted}`;
        } else {
            document.getElementById('bsKpiTop1FoodName').innerText = 'Chưa có dữ liệu';
            document.getElementById('bsKpiTop1FoodSub').innerText = '0 phần';
        }

        // Quán quân Đồ Uống (#1 Drink)
        const topDrink = drinkSec.summary?.top_1_item || s.top_1_drink;
        if (topDrink) {
            document.getElementById('bsKpiTop1DrinkName').innerText = '🏆 ' + topDrink.dish_name;
            document.getElementById('bsKpiTop1DrinkSub').innerText = `${topDrink.total_qty} phần • ${topDrink.gross_revenue_formatted}`;
        } else {
            document.getElementById('bsKpiTop1DrinkName').innerText = 'Chưa có dữ liệu';
            document.getElementById('bsKpiTop1DrinkSub').innerText = '0 phần';
        }

        // Cập nhật huy hiệu tổng hợp từng mục
        const foodItems = foodSec.items || [];
        const drinkItems = drinkSec.items || [];
        document.getElementById('bsFoodCountBadge').innerText = foodItems.length;
        document.getElementById('bsFoodSummaryQty').innerText = foodSec.summary?.total_qty ?? foodSec.summary?.total_quantity_sold ?? 0;
        document.getElementById('bsFoodSummaryRev').innerText = foodSec.summary?.gross_revenue_formatted ?? '0 VNĐ';

        document.getElementById('bsDrinkCountBadge').innerText = drinkItems.length;
        document.getElementById('bsDrinkSummaryQty').innerText = drinkSec.summary?.total_qty ?? drinkSec.summary?.total_quantity_sold ?? 0;
        document.getElementById('bsDrinkSummaryRev').innerText = drinkSec.summary?.gross_revenue_formatted ?? '0 VNĐ';

        // Render 2 Biểu đồ riêng biệt: Đồ Ăn & Đồ Uống
        const cData = rep.chart_data || {};
        const foodBarCtx = document.getElementById('bestSellingFoodBarChart');
        if (foodBarCtx && typeof Chart !== 'undefined') {
            if (chartBestSellingFoodBar) chartBestSellingFoodBar.destroy();
            chartBestSellingFoodBar = new Chart(foodBarCtx, {
                type: 'bar',
                data: {
                    labels: cData.food_top_labels || [],
                    datasets: [{
                        label: 'SL Đồ ăn bán (phần)',
                        data: cData.food_top_quantities || [],
                        backgroundColor: '#2D6A3E',
                        borderColor: '#1B432C',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });
        }

        const drinkBarCtx = document.getElementById('bestSellingDrinkBarChart');
        if (drinkBarCtx && typeof Chart !== 'undefined') {
            if (chartBestSellingDrinkBar) chartBestSellingDrinkBar.destroy();
            chartBestSellingDrinkBar = new Chart(drinkBarCtx, {
                type: 'bar',
                data: {
                    labels: cData.drink_top_labels || [],
                    datasets: [{
                        label: 'SL Đồ uống bán (phần/lon)',
                        data: cData.drink_top_quantities || [],
                        backgroundColor: '#2563EB',
                        borderColor: '#1E40AF',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });
        }

        // Render Bảng Mục 1: Đồ Ăn (≥ 33 món) & Bảng Mục 2: Đồ Uống (≥ 34 loại)
        const foodWrapper = document.getElementById('bestSellingFoodTableWrapper');
        if (foodWrapper) {
            foodWrapper.innerHTML = renderBestSellingSectionTableHtml(foodItems, 'food');
        }
        const drinkWrapper = document.getElementById('bestSellingDrinkTableWrapper');
        if (drinkWrapper) {
            drinkWrapper.innerHTML = renderBestSellingSectionTableHtml(drinkItems, 'drink');
        }
    }

    async function openDishSalesHistory(dishKey, dishName) {
        const params = new URLSearchParams({
            dish_key: dishKey,
            dish_name: dishName,
            preset: currentBestSellingPreset,
            start_date: document.getElementById('bsStartDate')?.value || '',
            end_date: document.getElementById('bsEndDate')?.value || ''
        });

        try {
            const res = await fetch('/bamboo/api/reports/best-selling/history?' + params.toString(), {
                headers: apiHeaders(false)
            });
            const data = await res.json();
            if (!data.ok) return;

            document.getElementById('dishSalesHistoryModalTitle').innerText = `🍽️ Lịch Sử Bán Món: ${data.dish_name} (${data.period_label})`;
            const body = document.getElementById('dishSalesHistoryModalBody');
            const rows = data.history || [];

            body.innerHTML = `
                <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded-3 border mb-3 small">
                    <span>Tổng số lượng bán: <strong class="text-success fs-6">${data.total_qty} phần</strong></span>
                    <span>Tổng doanh thu món: <strong class="text-danger fs-6">${data.total_revenue_formatted}</strong></span>
                </div>
                <div class="table-responsive" style="max-height: 380px;">
                    <table class="table table-sm table-striped align-middle mb-0 small">
                        <thead class="table-dark">
                            <tr>
                                <th>Thời gian</th>
                                <th>Mã HĐ / Đơn</th>
                                <th>Bàn / Khu vực</th>
                                <th class="text-center">SL</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-end">Thành tiền</th>
                                <th>Phục vụ</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rows.map(r => `
                                <tr>
                                    <td>${r.sale_datetime}</td>
                                    <td><code>${r.session_code}</code></td>
                                    <td class="fw-bold">${r.table_name} <small class="text-muted">${r.zone_name}</small></td>
                                    <td class="text-center fw-bold">${r.quantity}</td>
                                    <td class="text-end">${r.unit_price_formatted}</td>
                                    <td class="text-end fw-bold text-success">${r.subtotal_formatted}</td>
                                    <td>${r.staff_name}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            new bootstrap.Modal(document.getElementById('dishSalesHistoryModal')).show();
        } catch (e) {
            showPortalToast('Lỗi tải lịch sử bán món', 'error');
        }
    }

    // =========================================================================
    // 7. SỬA / XÓA KHOẢN CHI, QUẢN LÝ DANH MỤC, GỘP MẶT HÀNG & XUẤT EXCEL
    // =========================================================================
    function openEditExpenseModal(tx) {
        document.getElementById('editExpId').value = tx.id;
        document.getElementById('editExpDate').value = tx.expense_date;
        document.getElementById('editExpItemName').value = tx.item_name;
        document.getElementById('editExpQty').value = tx.quantity;
        document.getElementById('editExpUnit').value = tx.unit;
        document.getElementById('editExpUnitPrice').value = tx.unit_price;
        document.getElementById('editExpTotalAmount').value = tx.total_amount;
        document.getElementById('editExpPaymentMethod').value = tx.payment_method || 'cash';
        document.getElementById('editExpVendor').value = tx.vendor_name || '';
        document.getElementById('editExpNotes').value = tx.notes || '';

        const catSel = document.getElementById('editExpCategory');
        catSel.innerHTML = EXPENSE_CATEGORIES.map(c => `<option value="${c.id}" ${Number(c.id) === Number(tx.category_id) ? 'selected' : ''}>${c.name}</option>`).join('');

        new bootstrap.Modal(document.getElementById('editSavedExpenseModal')).show();
    }

    function recalcEditModalAmounts(changedField) {
        const qty = Math.max(0.01, parseFloat(document.getElementById('editExpQty').value) || 1);
        const uPrice = Math.max(0, parseFloat(document.getElementById('editExpUnitPrice').value) || 0);
        const tot = Math.max(0, parseFloat(document.getElementById('editExpTotalAmount').value) || 0);

        if (changedField === 'qty' || changedField === 'unit_price') {
            document.getElementById('editExpTotalAmount').value = Math.round(qty * uPrice);
        } else if (changedField === 'total' && qty > 0) {
            document.getElementById('editExpUnitPrice').value = Math.round(tot / qty);
        }
    }

    async function saveEditedExpense() {
        const id = document.getElementById('editExpId').value;
        const payload = {
            expense_date: document.getElementById('editExpDate').value,
            category_id: document.getElementById('editExpCategory').value,
            item_name: document.getElementById('editExpItemName').value,
            quantity: document.getElementById('editExpQty').value,
            unit: document.getElementById('editExpUnit').value,
            unit_price: document.getElementById('editExpUnitPrice').value,
            total_amount: document.getElementById('editExpTotalAmount').value,
            payment_method: document.getElementById('editExpPaymentMethod').value,
            vendor_name: document.getElementById('editExpVendor').value,
            notes: document.getElementById('editExpNotes').value
        };

        const res = await fetch(`/bamboo/api/expenses/${id}/update`, {
            method: 'POST',
            headers: apiHeaders(true),
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.ok) {
            bootstrap.Modal.getInstance(document.getElementById('editSavedExpenseModal'))?.hide();
            showPortalToast(data.message);
            loadDailyExpenseReport(payload.expense_date);
            loadMonthlyExpenseReport();
        } else {
            showPortalToast(data.message || 'Lỗi cập nhật', 'error');
        }
    }

    // Escapes text before it goes into HTML or an attribute
    function escAttr(value) {
        return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    async function confirmDeleteExpense(id, itemName) {
        const reason = (prompt(`Nhập lý do xóa khoản chi "${itemName}" (bắt buộc):`, '') || '').trim();
        if (!reason) return;

        const res = await fetch(`/bamboo/api/expenses/${id}/delete`, {
            method: 'POST',
            headers: apiHeaders(true),
            body: JSON.stringify({ reason: reason })
        });
        const data = await res.json();
        if (data.ok) {
            showPortalToast(data.message);
            loadDailyExpenseReport(document.getElementById('dailyReportDateFilter')?.value);
            loadMonthlyExpenseReport();
        } else {
            showPortalToast(data.message || 'Không thể xóa', 'error');
        }
    }

    function renderCatalogTables() {
        const catWrap = document.getElementById('categoriesCatalogTableWrapper');
        if (catWrap) {
            catWrap.innerHTML = `
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Danh mục</th><th>Từ khóa nhận diện</th><th class="text-end">Thao tác</th></tr>
                    </thead>
                    <tbody>
                        ${EXPENSE_CATEGORIES.map(c => `
                            <tr>
                                <td><span class="badge me-1" style="background:${c.color}"><i class="fa-solid ${c.icon}"></i></span><strong>${c.name}</strong></td>
                                <td class="text-muted text-truncate" style="max-width: 220px;" title="${c.keywords_hint || ''}">${c.keywords_hint || ''}</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick='openEditCategoryModal(${JSON.stringify(c)})'><i class="fa-solid fa-pen"></i></button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        const itemWrap = document.getElementById('canonicalItemsCatalogTableWrapper');
        if (itemWrap) {
            itemWrap.innerHTML = `
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Tên chuẩn hóa</th><th>Danh mục</th><th>Đơn vị</th><th class="text-end">Giá TB</th><th class="text-end">Sửa</th></tr>
                    </thead>
                    <tbody>
                        ${CANONICAL_ITEMS.map(it => `
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark">${it.canonical_name}</div>
                                    <small class="text-muted">${(it.aliases || []).join(', ')}</small>
                                </td>
                                <td>${it.category_name || ''}</td>
                                <td>${it.default_unit}</td>
                                <td class="text-end fw-semibold">${formatShortVnd(it.avg_unit_price)}</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" onclick='openEditCanonicalItemModal(${JSON.stringify(it)})'><i class="fa-solid fa-pen"></i></button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }
    }

    function openEditCategoryModal(cat = null) {
        document.getElementById('catModalId').value = cat ? cat.id : 0;
        document.getElementById('catModalName').value = cat ? cat.name : '';
        document.getElementById('catModalColor').value = cat ? cat.color : '#2D6A3E';
        document.getElementById('catModalSort').value = cat ? cat.sort_order : 15;
        document.getElementById('catModalKeywords').value = cat ? (cat.keywords_hint || '') : '';
        new bootstrap.Modal(document.getElementById('categoryEditModal')).show();
    }

    async function submitCategoryModal() {
        const payload = {
            action: 'save',
            id: document.getElementById('catModalId').value,
            name: document.getElementById('catModalName').value,
            color: document.getElementById('catModalColor').value,
            sort_order: document.getElementById('catModalSort').value,
            keywords_hint: document.getElementById('catModalKeywords').value
        };
        const res = await fetch('/bamboo/api/expenses/categories/action', {
            method: 'POST',
            headers: apiHeaders(true),
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.ok) {
            EXPENSE_CATEGORIES = data.categories || EXPENSE_CATEGORIES;
            bootstrap.Modal.getInstance(document.getElementById('categoryEditModal'))?.hide();
            showPortalToast(data.message);
            renderCatalogTables();
        } else {
            showPortalToast(data.message, 'error');
        }
    }

    function openMergeCategoryModal() {
        const opts = EXPENSE_CATEGORIES.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
        document.getElementById('mergeCatSource').innerHTML = opts;
        document.getElementById('mergeCatTarget').innerHTML = opts;
        new bootstrap.Modal(document.getElementById('mergeCategoryModal')).show();
    }

    async function submitMergeCategories() {
        const res = await fetch('/bamboo/api/expenses/categories/action', {
            method: 'POST',
            headers: apiHeaders(true),
            body: JSON.stringify({
                action: 'merge',
                source_category_id: document.getElementById('mergeCatSource').value,
                target_category_id: document.getElementById('mergeCatTarget').value
            })
        });
        const data = await res.json();
        if (data.ok) {
            EXPENSE_CATEGORIES = data.categories || EXPENSE_CATEGORIES;
            bootstrap.Modal.getInstance(document.getElementById('mergeCategoryModal'))?.hide();
            showPortalToast(data.message);
            renderCatalogTables();
        } else {
            showPortalToast(data.message, 'error');
        }
    }

    function openEditCanonicalItemModal(item = null) {
        document.getElementById('canonModalId').value = item ? item.id : 0;
        document.getElementById('canonModalName').value = item ? item.canonical_name : '';
        document.getElementById('canonModalUnit').value = item ? item.default_unit : 'thùng';
        document.getElementById('canonModalAliases').value = item ? (item.aliases || []).join(', ') : '';
        document.getElementById('canonModalCat').innerHTML = EXPENSE_CATEGORIES.map(c =>
            `<option value="${c.id}" ${item && Number(c.id) === Number(item.default_category_id) ? 'selected' : ''}>${c.name}</option>`
        ).join('');
        new bootstrap.Modal(document.getElementById('canonicalItemModal')).show();
    }

    async function submitCanonicalItemModal() {
        const res = await fetch('/bamboo/api/expenses/items/action', {
            method: 'POST',
            headers: apiHeaders(true),
            body: JSON.stringify({
                action: 'save',
                id: document.getElementById('canonModalId').value,
                canonical_name: document.getElementById('canonModalName').value,
                default_category_id: document.getElementById('canonModalCat').value,
                default_unit: document.getElementById('canonModalUnit').value,
                aliases: document.getElementById('canonModalAliases').value,
                sync_existing_expenses: true
            })
        });
        const data = await res.json();
        if (data.ok) {
            CANONICAL_ITEMS = data.items || CANONICAL_ITEMS;
            bootstrap.Modal.getInstance(document.getElementById('canonicalItemModal'))?.hide();
            showPortalToast(data.message);
            renderCatalogTables();
        } else {
            showPortalToast(data.message, 'error');
        }
    }

    function openMergeCanonicalItemModal() {
        const opts = CANONICAL_ITEMS.map(it => `<option value="${it.id}">${it.canonical_name} (${it.default_unit})</option>`).join('');
        document.getElementById('mergeItemSource').innerHTML = opts;
        document.getElementById('mergeItemTarget').innerHTML = opts;
        new bootstrap.Modal(document.getElementById('mergeCanonicalItemModal')).show();
    }

    async function submitMergeCanonicalItems() {
        const res = await fetch('/bamboo/api/expenses/items/action', {
            method: 'POST',
            headers: apiHeaders(true),
            body: JSON.stringify({
                action: 'merge',
                source_item_id: document.getElementById('mergeItemSource').value,
                target_item_id: document.getElementById('mergeItemTarget').value
            })
        });
        const data = await res.json();
        if (data.ok) {
            CANONICAL_ITEMS = data.items || CANONICAL_ITEMS;
            bootstrap.Modal.getInstance(document.getElementById('mergeCanonicalItemModal'))?.hide();
            showPortalToast(data.message);
            renderCatalogTables();
            loadMonthlyExpenseReport();
        } else {
            showPortalToast(data.message, 'error');
        }
    }

    async function loadExpenseAuditLogs() {
        const wrap = document.getElementById('expenseAuditLogsTableWrapper');
        if (!wrap) return;
        const res = await fetch('/bamboo/api/expenses/logs', { headers: apiHeaders(false) });
        const data = await res.json();
        const logs = data.logs || [];
        if (logs.length === 0) {
            wrap.innerHTML = '<div class="text-center text-muted py-3 small">Chưa có lịch sử chỉnh sửa nào.</div>';
            return;
        }
        wrap.innerHTML = `
            <table class="table table-sm table-striped align-middle mb-0 small">
                <thead class="table-dark">
                    <tr><th>Thời gian</th><th>Hành động</th><th>Người thực hiện</th><th>Chi tiết / Lý do</th></tr>
                </thead>
                <tbody>
                    ${logs.map(l => `
                        <tr>
                            <td>${l.created_at}</td>
                            <td><span class="badge bg-secondary">${l.action}</span></td>
                            <td class="fw-semibold">${l.performed_by_name || 'Quản lý'}</td>
                            <td>${l.reason || ''}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    }

    function exportExpenseReportFile(type, format) {
        if (type === 'daily') {
            const d = document.getElementById('dailyReportDateFilter')?.value || '{{ $today }}';
            window.open(`/bamboo/api/expenses/export?type=daily&format=${format}&date=${encodeURIComponent(d)}`, '_blank');
        } else {
            const m = document.getElementById('monthlyReportMonthFilter')?.value || '{{ $currentMonth }}';
            window.open(`/bamboo/api/expenses/export?type=monthly&format=${format}&month=${encodeURIComponent(m)}`, '_blank');
        }
    }

    function exportBestSellingFile(format) {
        const params = new URLSearchParams({
            format: format,
            preset: currentBestSellingPreset,
            start_date: document.getElementById('bsStartDate')?.value || '',
            end_date: document.getElementById('bsEndDate')?.value || '',
            category_id: document.getElementById('bsCategorySelect')?.value || ''
        });
        window.open(`/bamboo/api/reports/best-selling/export?` + params.toString(), '_blank');
    }

    document.addEventListener('DOMContentLoaded', () => {
        initVoiceCapabilitiesCheck();
        renderQuickTodaySummary(CURRENT_DAILY_REPORT);
        renderDailyReportUI(CURRENT_DAILY_REPORT);
        renderMonthlyReportUI(CURRENT_MONTHLY_REPORT);
        renderBestSellingUI(CURRENT_BEST_SELLING);
        renderCatalogTables();
    });
</script>
</body>
</html>
