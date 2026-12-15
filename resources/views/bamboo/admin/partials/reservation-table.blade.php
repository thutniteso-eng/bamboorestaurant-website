@php
    $todayVn = $todayVn ?? now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
    $emptyText = $emptyText ?? 'Không có phiếu đặt bàn nào trong mục này.';
@endphp
<div id="res-action-banner" class="d-none mb-3"></div>
<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle small mb-0">
        <thead class="table-dark">
            <tr>
                <th style="width: 17%;">Mã & Khách Hàng</th>
                <th style="width: 14%;">Ngày & Giờ Hẹn</th>
                <th style="width: 21%;">Ghi Chú & Trạng Thái Email</th>
                <th style="width: 19%;">Xếp Bàn & Trạng Thái</th>
                <th style="width: 13%;">Tiền Cọc</th>
                <th style="width: 16%;">Thao Tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                @php
                    $resDateStr = (string) ($r->reservation_date ?? '');
                    $isToday = ($resDateStr === $todayVn);
                    $isUpcoming = ($resDateStr > $todayVn);
                    $daysDiff = ($resDateStr !== '') ? (int) round((strtotime($resDateStr) - strtotime($todayVn)) / 86400) : 0;
                @endphp
                <tr class="reservation-row-{{ $r->id }} {{ $isToday ? 'table-warning bg-opacity-25' : '' }}" data-reservation-code="{{ $r->reservation_code }}">
                    <td>
                        <span class="badge bg-danger-subtle text-danger border border-danger fw-bold mb-1">{{ $r->reservation_code }}</span>
                        @if($isToday)
                            <span class="badge bg-success ms-1">Hôm nay</span>
                        @elseif($isUpcoming)
                            <span class="badge bg-primary ms-1">Còn {{ $daysDiff }} ngày</span>
                        @endif
                        <div class="fw-bold text-dark">{{ $r->customer_name }}</div>
                        <div class="mt-1">
                            <a href="javascript:void(0)" onclick='openCustomerContactModal("{{ addslashes($r->customer_name) }}", "{{ $r->customer_phone }}", @json($r))' class="btn btn-xs btn-outline-primary fw-bold text-decoration-none py-0 px-2" title="Bấm để chọn gửi tin nhắn Zalo hoặc WhatsApp">
                                <i class="fa-solid fa-phone me-1"></i>{{ $r->customer_phone }}
                            </a>
                        </div>
                        @if($r->customer_email)
                            <div class="text-muted mt-1" style="font-size: 11px; word-break: break-all;">{{ $r->customer_email }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="fw-bold fs-6 text-primary">{{ $r->reservation_time }}</div>
                        <div class="fw-semibold {{ $isToday ? 'text-success' : ($isUpcoming ? 'text-dark' : 'text-muted') }} mb-1">
                            {{ $resDateStr ? date('d/m/Y', strtotime($resDateStr)) : '--' }}
                        </div>
                        <span class="badge bg-dark">{{ $r->guest_count }} người</span>
                        <span class="badge {{ $r->preferred_zone === 'beach' ? 'bg-warning text-dark' : 'bg-success' }}">
                            {{ $r->preferred_zone === 'beach' ? '🏖️ Bãi Cát' : ($r->preferred_zone === 'indoor' ? '🏠 Trong Nhà' : 'Bất kỳ') }}
                        </span>
                    </td>
                    <td>
                        <div class="text-dark">{{ $r->special_request ?: '—' }}</div>
                        <div id="res-email-box-{{ $r->id }}" class="mt-1">
                            @if(!empty($r->email_notified_to) || !empty($r->email_status))
                                <div class="p-1 rounded bg-info-subtle text-dark border" style="font-size: 11px; line-height: 1.3; word-break: break-word;">
                                    <i class="fa-solid fa-envelope-circle-check text-success me-1"></i>{{ $r->email_notified_to ? $r->email_notified_to . ' (' . ($r->email_status ?? 'sent') . ')' : $r->email_status }}
                                </div>
                            @endif
                        </div>
                        <div id="res-wa-badge-{{ $r->id }}" class="mt-1 {{ empty($r->whatsapp_opened_label) ? 'd-none' : '' }}">
                            <span class="badge bg-success-subtle text-success border border-success" style="font-size: 11px;">
                                <i class="fa-brands fa-whatsapp me-1"></i><span class="wa-opened-text">{{ $r->whatsapp_opened_label ?? '' }}</span>
                            </span>
                        </div>
                    </td>
                    <td>
                        <select id="res-table-{{ $r->id }}" class="form-select form-select-sm mb-1">
                            <option value="">-- Chưa gán bàn --</option>
                            <optgroup label="🏠 Khu Trong Nhà (Bàn 01-10)">
                                @foreach($tables->where('zone_code', 'indoor') as $t)
                                    <option value="{{ $t->id }}" {{ $r->assigned_table_id == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="🏖️ Khu Bãi Cát (Bàn 11-30)">
                                @foreach($tables->where('zone_code', 'beach') as $t)
                                    <option value="{{ $t->id }}" {{ $r->assigned_table_id == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        <select id="res-status-{{ $r->id }}" class="form-select form-select-sm fw-bold">
                            <option value="pending" {{ $r->status === 'pending' ? 'selected' : '' }}>⏳ Chờ xác nhận</option>
                            <option value="confirmed" {{ $r->status === 'confirmed' ? 'selected' : '' }}>✅ Đã giữ bàn</option>
                            <option value="seated" {{ $r->status === 'seated' ? 'selected' : '' }}>🍽️ Khách đã vào bàn</option>
                            <option value="completed" {{ $r->status === 'completed' ? 'selected' : '' }}>🌟 Đã dùng bữa xong</option>
                            <option value="cancelled" {{ $r->status === 'cancelled' ? 'selected' : '' }}>❌ Đã hủy</option>
                        </select>
                        @if(!empty($r->thank_you_sent_at))
                            <div class="mt-1">
                                <span class="badge bg-success-subtle text-success border border-success" title="Đã gửi thư cảm ơn lúc {{ $r->thank_you_sent_at }}">
                                    <i class="fa-solid fa-envelope-circle-check me-1"></i>Đã cảm ơn ({{ strtoupper($r->locale ?? 'VI') }})
                                </span>
                            </div>
                        @endif
                    </td>
                    <td class="reservation-deposit-cell-{{ $r->id }}">
                        @if(!empty($r->deposit_required))
                            @if(($r->deposit_status ?? '') === 'paid')
                                <span class="badge bg-success-subtle text-success border border-success fw-bold p-1 d-block mb-1">
                                    <i class="fa-solid fa-check-circle me-1"></i> Đã Cọc {{ number_format((float)$r->deposit_amount, 0, ',', '.') }} ₫
                                </span>
                                <small class="text-muted" style="font-size: 10px;">{{ $r->deposit_paid_at ? date('H:i d/m', strtotime((string)$r->deposit_paid_at)) : 'Đã thanh toán' }}</small>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning fw-bold p-1 d-block mb-1">
                                    <i class="fa-solid fa-clock me-1"></i> Chờ Cọc {{ number_format((float)$r->deposit_amount, 0, ',', '.') }} ₫
                                </span>
                                <button type="button" class="btn btn-sm btn-success py-1 px-2 fw-bold w-100 btn-confirm-deposit-{{ $r->id }}" style="font-size: 11px;" onclick="confirmReservationDeposit({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                    <i class="fa-solid fa-check me-1"></i> Xác Nhận Cọc
                                </button>
                            @endif
                        @else
                            <span class="badge bg-light text-muted border">Miễn cọc</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $wa = is_array($r->whatsapp ?? null) ? $r->whatsapp : ['valid' => false, 'url' => null, 'error' => 'Số điện thoại không hợp lệ cho WhatsApp'];
                        @endphp
                        <div class="d-flex flex-wrap gap-1 align-items-center">
                            <button type="button" class="btn btn-sm btn-success fw-bold py-1 px-2" style="min-height: 44px;" onclick="updateReservationRow({{ $r->id }})" title="Lưu trạng thái và bàn">
                                <i class="fa-solid fa-floppy-disk me-1"></i>Lưu
                            </button>
                            <span id="res-wa-btn-wrap-{{ $r->id }}" class="d-inline-flex align-items-center">
                                @if(!empty($wa['valid']) && !empty($wa['url']))
                                    <a href="{{ $wa['url'] }}" target="_blank" rel="noopener" onclick="openWhatsAppConfirm({{ $r->id }})" class="btn btn-success fw-bold d-inline-flex align-items-center px-3" style="min-height: 44px; background:#25D366; border-color:#1EBE5D;" title="Mở WhatsApp với tin xác nhận soạn sẵn theo ngôn ngữ khách">
                                        <i class="fa-brands fa-whatsapp me-1 fs-5"></i>Gửi xác nhận qua WhatsApp
                                    </a>
                                @else
                                    <span class="badge bg-light text-danger border border-danger py-2 px-2">Số điện thoại không hợp lệ cho WhatsApp</span>
                                @endif
                            </span>
                            @if(!empty($r->customer_email))
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold py-1 px-2" style="min-height: 44px;" title="Gửi lại email xác nhận đặt bàn tới {{ $r->customer_email }}" onclick="sendConfirmationEmailRow({{ $r->id }})">
                                    <i class="fa-solid fa-envelope-circle-check me-1"></i>Gửi lại email xác nhận
                                </button>
                            @endif
                            <button type="button" class="btn btn-sm btn-info text-white fw-bold py-1 px-2" onclick='openCustomerContactModal({{ json_encode($r->customer_name) }}, "{{ $r->customer_phone }}", @json($r))' title="Gửi tin nhắn Zalo / WhatsApp tự động">
                                <i class="fa-solid fa-comment-dots me-1"></i>Nhắn
                            </button>
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold py-1 px-2" onclick='openThankYouModal(@json($r))' title="Gửi thư cảm ơn khách hàng bằng ngôn ngữ của họ">
                                <i class="fa-solid fa-heart text-danger me-1"></i>Cảm ơn
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" title="Gửi lại Email thông báo ban đầu cho phiếu này" onclick="resendReservationEmail({{ $r->id }})">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" title="Xóa vĩnh viễn phiếu đặt bàn này" onclick="deleteReservationRow({{ $r->id }}, {{ json_encode($r->customer_name) }}, '{{ $r->reservation_code }}')">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">{{ $emptyText }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
