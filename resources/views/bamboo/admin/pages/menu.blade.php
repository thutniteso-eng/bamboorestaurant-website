@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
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
                                <tr class="cms-menu-row" id="dish-row-{{ $m->menu_id }}" data-sold-out="{{ !empty($m->is_sold_out) ? '1' : '0' }}" data-search="{{ mb_strtolower(($m->menu_name_vi ?? '') . ' ' . $m->menu_name . ' ' . ($m->ingredients_vi ?? '') . ' ' . ($m->shorthand_aliases ?? ''), 'UTF-8') }}">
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
                                        @php $stVal = $m->printer_station ?: ($catObj->printer_station ?? 'kitchen'); @endphp
                                        @if($stVal === 'none')
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">🏖️ Dịch vụ (Không in Bếp/Bar)</span>
                                        @elseif($stVal === 'bar')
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


@endsection

@section('modals')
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
                            <option value="none">🏖️ Dịch vụ / Không chế biến (Không in Bếp/Bar)</option>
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


@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
