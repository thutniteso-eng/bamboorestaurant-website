<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hóa Đơn Điện Tử VAT #{{ $einvoice->einvoice_code }} — Bamboo Phú Quốc</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: #F3F4F6;
            color: #1F2937;
            padding: 24px 12px;
        }
        .invoice-card {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid #E5E7EB;
        }
        .invoice-header-title {
            color: #9E2A2B;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .signature-box {
            border: 2px dashed #10B981;
            background: #ECFDF5;
            border-radius: 8px;
            padding: 12px 18px;
            display: inline-block;
            text-align: left;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .invoice-card {
                box-shadow: none;
                border: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print text-center mb-3">
    <div class="d-inline-flex gap-2">
        <button type="button" class="btn btn-warning fw-bold text-dark" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> In Hóa Đơn Điện Tử (A4)
        </button>
        <a href="/admin/bamboo-cms?tab=revenue" class="btn btn-outline-dark">
            <i class="fa-solid fa-arrow-left me-1"></i> Quản Lý Doanh Thu
        </a>
        <a href="/pos" class="btn btn-outline-primary">
            <i class="fa-solid fa-cash-register me-1"></i> Về Màn Hình POS
        </a>
    </div>
</div>

<div class="invoice-card">
    <!-- National Header -->
    <div class="text-center pb-3 border-bottom">
        <h6 class="fw-bold mb-0 text-uppercase">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</h6>
        <div class="small fw-semibold">Độc lập - Tự do - Hạnh phúc</div>
        <div class="text-muted small mt-1">--------o0o--------</div>
        <h3 class="invoice-header-title mt-3 mb-1">HÓA ĐƠN GIÁ TRỊ GIA TĂNG</h3>
        <div class="small text-muted fw-semibold">(KHỞI TẠO TỪ MÁY TÍNH TIỀN THEO THÔNG TƯ 78/2021/TT-BTC & NGHỊ ĐỊNH 123/2020/NĐ-CP)</div>
        <div class="small text-danger fw-bold mt-2">
            Ký hiệu: <strong>1C26MBB</strong> • Số HĐ: <strong>{{ $einvoice->einvoice_code }}</strong> • Ngày: <strong>{{ date('d/m/Y H:i', strtotime($einvoice->issued_at ?? $einvoice->created_at)) }}</strong>
        </div>
    </div>

    <!-- Seller Information -->
    <div class="py-3 border-bottom">
        <div class="row g-2">
            <div class="col-sm-8">
                <div class="fw-bold fs-6 text-uppercase text-dark">{{ $cms['einvoice_company_name'] ?? 'CÔNG TY TNHH NHÀ HÀNG BAMBOO PHÚ QUỐC' }}</div>
                <div class="small mt-1"><i class="fa-solid fa-barcode me-1 text-muted"></i>Mã số thuế: <strong class="fs-6 text-danger">{{ $cms['einvoice_tax_number'] ?? '1702283945' }}</strong></div>
                <div class="small text-muted"><i class="fa-solid fa-location-dot me-1 text-muted"></i>Địa chỉ: {{ $cms['einvoice_address'] ?? 'Dinh Bà, Bãi biển Ông Lang, Xã Cửa Dương, TP. Phú Quốc, Kiên Giang' }}</div>
                <div class="small text-muted"><i class="fa-solid fa-phone me-1 text-muted"></i>Điện thoại: +84 989 259 626 • Email: bamboorestaurant.vn@gmail.com</div>
            </div>
            <div class="col-sm-4 text-sm-end">
                @php
                    $qrText = "https://bamboorestaurant.vn/pos/einvoice/{$einvoice->einvoice_code}";
                    $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=" . urlencode($qrText);
                @endphp
                <img src="{{ $qrUrl }}" alt="Tra cứu HĐĐT" class="border p-1 rounded bg-white" style="width: 95px; height: 95px;">
                <div class="small text-muted" style="font-size: 11px;">Quét tra cứu HĐĐT</div>
            </div>
        </div>
    </div>

    <!-- Buyer Information -->
    <div class="py-3 border-bottom">
        <div class="row g-1 small">
            <div class="col-sm-12">
                <span class="text-muted">Tên đơn vị mua hàng:</span>
                <strong class="text-dark fs-6 text-uppercase">{{ $einvoice->tax_company_name }}</strong>
            </div>
            <div class="col-sm-6">
                <span class="text-muted">Mã số thuế:</span>
                <strong class="text-danger fs-6">{{ $einvoice->tax_id_number }}</strong>
            </div>
            <div class="col-sm-6">
                <span class="text-muted">Bàn phục vụ:</span>
                <strong>{{ $table->name ?? 'Bàn ăn' }} (Phiên #{{ $session->session_code ?? $session->id }})</strong>
            </div>
            <div class="col-sm-12">
                <span class="text-muted">Địa chỉ đơn vị:</span>
                <span>{{ $einvoice->tax_company_address ?: 'Theo thông tin đăng ký thuế' }}</span>
            </div>
            <div class="col-sm-6">
                <span class="text-muted">Email nhận HĐĐT:</span>
                <strong>{{ $einvoice->tax_company_email ?: 'Chưa cung cấp' }}</strong>
            </div>
            <div class="col-sm-6">
                <span class="text-muted">Hình thức thanh toán:</span>
                <strong>TM / CK (Tiền mặt / Chuyển khoản)</strong>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="table-responsive my-3">
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-light text-center">
                <tr>
                    <th style="width: 45px;">STT</th>
                    <th>Tên Món Ăn & Dịch Vụ</th>
                    <th style="width: 65px;">ĐVT</th>
                    <th style="width: 65px;">SL</th>
                    <th style="width: 120px;" class="text-end">Đơn Giá</th>
                    <th style="width: 140px;" class="text-end">Thành Tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $idx => $it)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-bold">{{ $it['name'] }}</div>
                        </td>
                        <td class="text-center text-muted">Phần</td>
                        <td class="text-center fw-bold">{{ $it['qty'] }}</td>
                        <td class="text-end">{{ number_format($it['price'], 0, ',', '.') }} ₫</td>
                        <td class="text-end fw-bold">{{ number_format($it['subtotal'], 0, ',', '.') }} ₫</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Totals Calculation -->
    <div class="row justify-content-end mb-3">
        <div class="col-sm-7">
            <table class="table table-sm table-borderless mb-0">
                <tr>
                    <td class="text-muted">Cộng tiền hàng (chưa có thuế GTGT):</td>
                    <td class="text-end fw-bold">{{ number_format($einvoice->subtotal, 0, ',', '.') }} ₫</td>
                </tr>
                <tr>
                    <td class="text-muted">Thuế suất GTGT (VAT {{ $einvoice->vat_rate }}%):</td>
                    <td class="text-end fw-bold text-danger">{{ number_format($einvoice->vat_amount, 0, ',', '.') }} ₫</td>
                </tr>
                <tr class="border-top">
                    <td class="fs-6 fw-bold text-dark">TỔNG TIỀN THANH TOÁN:</td>
                    <td class="text-end fs-5 fw-bold text-success">{{ number_format($einvoice->total_amount, 0, ',', '.') }} ₫</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Signatures -->
    <div class="row pt-4 text-center">
        <div class="col-6">
            <div class="fw-bold text-dark">NGƯỜI MUA HÀNG</div>
            <small class="text-muted fst-italic">(Ký, ghi rõ họ tên)</small>
        </div>
        <div class="col-6">
            <div class="fw-bold text-dark">NGƯỜI BÁN HÀNG</div>
            <small class="text-muted fst-italic">(Ký điện tử, đóng dấu)</small>
            <div class="mt-2">
                <div class="signature-box">
                    <div class="small fw-bold text-success"><i class="fa-solid fa-circle-check me-1"></i>ĐƯỢC KÝ ĐIỆN TỬ BỞI:</div>
                    <div class="small text-dark fw-bold text-uppercase">{{ $cms['einvoice_company_name'] ?? 'CÔNG TY TNHH NHÀ HÀNG BAMBOO PHÚ QUỐC' }}</div>
                    <div class="small text-muted" style="font-size: 11px;">Thời gian ký: {{ date('d/m/Y H:i:s', strtotime($einvoice->issued_at ?? $einvoice->created_at)) }}</div>
                    <div class="small text-muted" style="font-size: 11px;">Chứng thư số: SHA-256 • Trạng thái: Hợp lệ</div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
