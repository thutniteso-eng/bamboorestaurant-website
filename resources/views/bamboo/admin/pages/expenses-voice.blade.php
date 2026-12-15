@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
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

@endsection

@section('modals')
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


@endsection

@section('scripts')
    @include('bamboo.admin.partials.portal-scripts')
@endsection
