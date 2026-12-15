@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-0"><i class="fa-solid fa-images text-success me-2"></i>Quản Lý Hình Ảnh Thực Tế Nhà Hàng (Tránh Khách Hàng Nhầm Lẫn)</h4>
                        <small class="text-muted">Đăng tải hình ảnh thực tế Mặt tiền Bamboo, Khu Nhà Tre Đèn Lồng, Khu Bãi Cát Ông Lang & Bếp Nướng Củi lên trang chủ (`/`).</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <label class="btn btn-outline-success fw-bold mb-0" style="cursor: pointer;">
                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Tải Ảnh Từ Máy Tính / Điện Thoại
                            <input type="file" id="galleryUploadFileInput" accept="image/*" class="d-none" onchange="handleNewGalleryFileUpload(this)">
                        </label>
                        <button type="button" class="btn btn-outline-dark fw-bold" onclick="addEmptyGalleryCard()">
                            <i class="fa-solid fa-plus me-1"></i> Thêm Khung Ảnh Bằng Link
                        </button>
                        <button type="button" class="btn btn-success fw-bold" onclick="saveGalleryItems()">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thư Viện Ảnh
                        </button>
                    </div>
                </div>

                <div class="row g-3" id="cmsGalleryGrid">
                    @foreach($galleryItems ?? [] as $idx => $gItem)
                        <div class="col-md-6 col-xl-4 cms-gallery-item-col">
                            <div class="border rounded-4 p-3 bg-light-subtle h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="position-relative rounded-3 overflow-hidden mb-2 bg-dark" style="height: 185px;">
                                        <img src="{{ $gItem['image_url'] ?? '/images/bamboo/hero-bg.jpg' }}" class="w-100 h-100 gallery-preview-img" style="object-fit: cover;" onerror="this.src='/images/bamboo/hero-bg.jpg'">
                                        <label class="badge bg-dark bg-opacity-75 text-warning position-absolute bottom-0 end-0 m-2 px-2 py-1" style="cursor: pointer;">
                                            <i class="fa-solid fa-camera me-1"></i> Đổi ảnh
                                            <input type="file" accept="image/*" class="d-none" onchange="uploadPhotoForCard(this)">
                                        </label>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Đường dẫn ảnh (`image_url`)</label>
                                        <input type="text" class="form-control form-control-sm gal-input-url" value="{{ $gItem['image_url'] ?? '' }}" oninput="this.closest('.cms-gallery-item-col').querySelector('.gallery-preview-img').src = this.value">
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Anh - Mặc định)</label>
                                            <input type="text" class="form-control form-control-sm gal-input-tag-en" value="{{ $gItem['tag_en'] ?? '🎋 Bamboo Space' }}">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-bold mb-1">Nhãn Khu Vực (Tiếng Việt)</label>
                                            <input type="text" class="form-control form-control-sm gal-input-tag-vi" value="{{ $gItem['tag_vi'] ?? '🎋 Không gian Bamboo' }}">
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Anh - Mặc định)</label>
                                        <input type="text" class="form-control form-control-sm gal-input-title-en" value="{{ $gItem['title_en'] ?? '' }}">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Tiêu đề ảnh (Tiếng Việt)</label>
                                        <input type="text" class="form-control form-control-sm gal-input-title-vi" value="{{ $gItem['title_vi'] ?? '' }}">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Anh)</label>
                                        <textarea class="form-control form-control-sm gal-input-desc-en" rows="2">{{ $gItem['desc_en'] ?? '' }}</textarea>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (Tiếng Việt)</label>
                                        <textarea class="form-control form-control-sm gal-input-desc-vi" rows="2">{{ $gItem['desc_vi'] ?? '' }}</textarea>
                                    </div>
                                </div>
                                <div class="text-end pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.cms-gallery-item-col').remove()">
                                        <i class="fa-solid fa-trash me-1"></i> Xóa ảnh này
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="text-end mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-success btn-lg fw-bold" onclick="saveGalleryItems()">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Lưu Toàn Bộ Hình Ảnh Không Gian Nhà Hàng
                    </button>
                </div>
            </div>
        </div>


@endsection

@section('modals')

@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
