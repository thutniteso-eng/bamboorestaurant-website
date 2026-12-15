@extends('bamboo.admin.layouts.master')

@section('content')
<div class="dedicated-screen-section">
            <div class="cms-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-crown text-warning me-2"></i>Câu Lạc Bộ Khách Hàng VIP & Điểm Thưởng (Loyalty Club)
                        </h4>
                        <div class="text-muted small">
                            Tự động nhận diện khách quen khi nhập Số Điện Thoại trên POS, tích lũy điểm thưởng và tự động áp dụng chiết khấu VIP (5% - 15%).
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-warning fw-bold text-dark" onclick="openCustomerModal()">
                            <i class="fa-solid fa-user-plus me-1"></i> + Thêm Thành Viên VIP
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="reloadCurrentCmsTab('customers')">
                            <i class="fa-solid fa-rotate me-1"></i> Tải Lại
                        </button>
                    </div>
                </div>

                <!-- VIP KPI Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-light border h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-muted">TỔNG THÀNH VIÊN VIP</span>
                                <span class="badge bg-dark">{{ count($customers ?? []) }} Khách</span>
                            </div>
                            <div class="fs-3 fw-bold text-dark mt-2">{{ count($customers ?? []) }}</div>
                            <small class="text-muted"><i class="fa-solid fa-users me-1"></i>Hồ sơ khách quen</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-primary bg-opacity-10 border border-primary h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-primary">💎 KIM CƯƠNG (DIAMOND)</span>
                                <span class="badge bg-primary">Giảm 15%</span>
                            </div>
                            <div class="fs-3 fw-bold text-primary mt-2">{{ $customers->where('tier', 'diamond')->count() }}</div>
                            <small class="text-muted">Chi tiêu > 30.000.000 ₫</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-warning bg-opacity-10 border border-warning h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-dark">🥇 HẠNG VÀNG (GOLD)</span>
                                <span class="badge bg-warning text-dark">Giảm 10%</span>
                            </div>
                            <div class="fs-3 fw-bold text-warning-emphasis mt-2">{{ $customers->where('tier', 'gold')->count() }}</div>
                            <small class="text-muted">Chi tiêu > 15.000.000 ₫</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 bg-secondary bg-opacity-10 border border-secondary h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold text-secondary">🥈 HẠNG BẠC (SILVER)</span>
                                <span class="badge bg-secondary">Giảm 5%</span>
                            </div>
                            <div class="fs-3 fw-bold text-secondary mt-2">{{ $customers->where('tier', 'silver')->count() }}</div>
                            <small class="text-muted">Chi tiêu > 5.000.000 ₫</small>
                        </div>
                    </div>
                </div>

                <!-- Customer Search Filter -->
                <div class="bg-light p-3 rounded-4 border mb-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <select id="filterCustomerTier" class="form-select form-select-sm" onchange="filterCustomersTable()">
                                <option value="all">Tất cả hạng thành viên</option>
                                <option value="diamond">💎 Kim Cương (Giảm 15%)</option>
                                <option value="gold">🥇 Vàng (Giảm 10%)</option>
                                <option value="silver">🥈 Bạc (Giảm 5%)</option>
                                <option value="bronze">🥉 Đồng (0%)</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" id="searchCustomerInput" class="form-control" placeholder="Tìm theo số điện thoại, tên khách hàng, email, ghi chú..." oninput="filterCustomersTable()">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customers Table -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 border" id="customersTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Thành Viên</th>
                                <th>Số Điện Thoại</th>
                                <th class="text-center">Hạng Thẻ VIP</th>
                                <th class="text-center">Chiết Khấu</th>
                                <th class="text-center">Điểm Thưởng</th>
                                <th class="text-end">Tổng Chi Tiêu</th>
                                <th class="text-center">Số Lần Đến</th>
                                <th>Ghi Chú Khẩu Vị</th>
                                <th class="text-end" style="width: 120px;">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($customers as $c)
                                @php
                                    $tierBadge = 'bg-secondary';
                                    $tierName = 'Bạc (Silver)';
                                    if ($c->tier === 'diamond') {
                                        $tierBadge = 'bg-primary';
                                        $tierName = '💎 Kim Cương';
                                    } elseif ($c->tier === 'gold') {
                                        $tierBadge = 'bg-warning text-dark';
                                        $tierName = '🥇 Hạng Vàng';
                                    } elseif ($c->tier === 'bronze') {
                                        $tierBadge = 'bg-dark';
                                        $tierName = '🥉 Hạng Đồng';
                                    }
                                @endphp
                                <tr class="customer-row" id="customer-row-{{ $c->id }}"
                                    data-tier="{{ $c->tier }}"
                                    data-search="{{ strtolower(($c->name ?? '') . ' ' . ($c->phone ?? '') . ' ' . ($c->email ?? '') . ' ' . ($c->notes ?? '')) }}">
                                    <td>
                                        <div class="fw-bold text-dark">{{ $c->name }}</div>
                                        <small class="text-muted">{{ $c->email ?: 'Chưa cập nhật email' }}</small>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-primary font-monospace">{{ $c->phone }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $tierBadge }} px-2 py-1">{{ $tierName }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success fw-bold px-2 py-1">
                                            -{{ $c->discount_rate }}%
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold text-warning-emphasis">
                                        <i class="fa-solid fa-coins me-1 text-warning"></i>{{ number_format($c->points) }}
                                    </td>
                                    <td class="text-end fw-bold text-success">
                                        {{ number_format($c->total_spent, 0, ',', '.') }} ₫
                                    </td>
                                    <td class="text-center fw-semibold">
                                        {{ $c->visits_count }} lần
                                    </td>
                                    <td>
                                        <small class="text-secondary fst-italic">{{ $c->notes ?: 'Khách quen nhà hàng' }}</small>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary" onclick="editCustomer({{ json_encode($c) }})" title="Sửa thông tin">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" onclick="deleteCustomer({{ $c->id }}, '{{ addslashes($c->name) }}')" title="Xóa khách hàng">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-crown fs-1 d-block mb-3 text-warning opacity-50"></i>
                                        Chưa có thành viên VIP nào. Bấm nút "+ Thêm Thành Viên VIP" để bắt đầu!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


@endsection

@section('modals')
<!-- CUSTOMER EDIT MODAL -->
<div class="modal fade" id="customerEditModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-warning" id="customerEditModalTitle">
                    <i class="fa-solid fa-crown me-2"></i>Thành Viên Khách Hàng VIP
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="custModalId" value="0">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Số Điện Thoại *</label>
                        <input type="text" id="custModalPhone" class="form-control" placeholder="VD: 0901234567" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Họ Và Tên *</label>
                        <input type="text" id="custModalName" class="form-control" placeholder="VD: Nguyễn Văn Tuấn" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Địa Chỉ Email</label>
                    <input type="email" id="custModalEmail" class="form-control" placeholder="VD: tuan.nguyen@gmail.com">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Hạng Thẻ VIP</label>
                        <select id="custModalTier" class="form-select" onchange="autoFillTierDiscount(this.value)">
                            <option value="silver">🥈 Hạng Bạc (Silver - Giảm 5%)</option>
                            <option value="gold">🥇 Hạng Vàng (Gold - Giảm 10%)</option>
                            <option value="diamond">💎 Kim Cương (Diamond - Giảm 15%)</option>
                            <option value="bronze">🥉 Hạng Đồng (Bronze - 0%)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tỷ Lệ Giảm Giá VIP (%)</label>
                        <input type="number" id="custModalDiscountRate" class="form-control" min="0" max="50" value="5">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Điểm Tích Lũy</label>
                        <input type="number" id="custModalPoints" class="form-control" min="0" value="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tổng Chi Tiêu Ban Đầu (VNĐ)</label>
                        <input type="number" id="custModalTotalSpent" class="form-control" min="0" step="100000" value="0">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Ghi Chú Khẩu Vị / Sở Thích</label>
                    <textarea id="custModalNotes" class="form-control" rows="2" placeholder="VD: Thích ngồi bàn 15 bãi biển, uống vang trắng..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-warning fw-bold text-dark" onclick="submitCustomerModal()">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thông Tin VIP
                </button>
            </div>
        </div>
    </div>
</div>


@endsection

@section('scripts')
    @include('bamboo.admin.partials.cms-scripts')
@endsection
