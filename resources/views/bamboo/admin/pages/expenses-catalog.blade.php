@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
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

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof renderCatalogTables === 'function') renderCatalogTables();
        if (typeof loadExpenseAuditLogs === 'function') loadExpenseAuditLogs();
    });
</script>
@endsection

@section('modals')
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

@endsection

@section('scripts')
    @include('bamboo.admin.partials.portal-scripts')
@endsection
