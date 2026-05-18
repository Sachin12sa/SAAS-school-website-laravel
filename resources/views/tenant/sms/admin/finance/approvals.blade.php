@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-shield-check me-2 text-primary"></i>Finance Approval Center</h4>
            <p class="text-muted small mb-0">One queue for inventory purchases, transport maintenance, loans, awards, and waivers before money moves.</p>
        </div>
    </div>

    <x-alert />

    <div class="row g-3 mb-4">
        @foreach(['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'] as $status => $color)
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center py-3">
                    <div class="fs-2 fw-bold text-{{ $color }}">{{ $summary[$status] ?? 0 }}</div>
                    <div class="text-muted small">{{ ucfirst($status) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['pending', 'approved', 'rejected'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Type</label>
                    <select name="request_type" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="inventory_purchase_request" @selected(request('request_type') === 'inventory_purchase_request')>Inventory Purchase Request</option>
                        <option value="inventory_purchase" @selected(request('request_type') === 'inventory_purchase')>Legacy Inventory Purchase</option>
                        <option value="staff_loan" @selected(request('request_type') === 'staff_loan')>Staff Loan</option>
                        <option value="cash_award" @selected(request('request_type') === 'cash_award')>Cash Award</option>
                        <option value="transport_maintenance" @selected(request('request_type') === 'transport_maintenance')>Transport Maintenance</option>
                        <option value="hostel_maintenance" @selected(request('request_type') === 'hostel_maintenance')>Hostel Maintenance</option>
                        <option value="advance_salary" @selected(request('request_type') === 'advance_salary')>Advance Salary</option>
                        <option value="library_fine_waiver" @selected(request('request_type') === 'library_fine_waiver')>Library Fine Waiver</option>
                        <option value="hostel_fine_waiver" @selected(request('request_type') === 'hostel_fine_waiver')>Hostel Fine Waiver</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
                    <a href="{{ route('admin.finance.approvals.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @forelse($requests as $approval)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="row g-3 align-items-start">
                    <div class="col-lg-7">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <span class="badge bg-primary">{{ ucwords(str_replace('_', ' ', $approval->request_type)) }}</span>
                            <span class="badge bg-{{ ['pending'=>'warning text-dark','approved'=>'success','rejected'=>'danger'][$approval->status] }}">
                                {{ ucfirst($approval->status) }}
                            </span>
                            <span class="text-muted small ms-auto">{{ $approval->created_at?->format('d M Y, h:i A') }}</span>
                        </div>
                        <h6 class="fw-bold mb-1">{{ $approval->title }}</h6>
                        <div class="small text-muted">
                            Requested by <strong>{{ $approval->requester?->name ?? 'Unknown' }}</strong>
                            · Amount <strong>Rs. {{ number_format($approval->amount, 2) }}</strong>
                        </div>
                        @if($approval->request_type === 'inventory_purchase_request' && $approval->source instanceof \App\Models\InventoryPurchaseRequest)
                            <div class="small mt-2">
                                Needed by <strong>{{ $approval->source->needed_by?->format('d M Y') }}</strong>
                                · Estimate <strong>Rs. {{ number_format($approval->source->estimated_amount, 2) }}</strong>
                                · {{ ucfirst($approval->source->urgency) }}
                            </div>
                        @elseif($approval->request_type === 'inventory_purchase' && $approval->source instanceof \App\Models\InventoryPurchase)
                            <div class="small mt-2">
                                Supplier <strong>{{ $approval->source->supplier?->name ?? '—' }}</strong>
                                · Bill <strong>{{ $approval->source->bill_no }}</strong>
                                · Requested stock status <strong>{{ ucfirst($approval->metadata['purchase_status'] ?? 'ordered') }}</strong>
                            </div>
                        @elseif($approval->request_type === 'transport_maintenance' && $approval->source instanceof \App\Models\BusMaintenance)
                            <div class="small mt-2">
                                Bus <strong>{{ $approval->source->bus?->bus_number ?? '—' }}</strong>
                                · Type <strong>{{ ucfirst($approval->source->type) }}</strong>
                            </div>
                        @elseif($approval->request_type === 'hostel_maintenance' && $approval->source instanceof \App\Models\HostelMaintenance)
                            <div class="small mt-2">
                                Hostel <strong>{{ $approval->source->hostel?->name ?? '—' }}</strong>
                                · Area <strong>{{ $approval->source->room?->room_no ? 'Room '.$approval->source->room->room_no : 'Common area' }}</strong>
                                · Type <strong>{{ ucfirst($approval->source->type) }}</strong>
                            </div>
                        @endif
                        @if($approval->status === 'approved')
                            <div class="small text-success mt-2">
                                Approved by {{ $approval->reviewer?->name ?? 'Finance' }} on {{ $approval->reviewed_at?->format('d M Y') }}
                            </div>
                        @elseif($approval->status === 'rejected')
                            <div class="small text-danger mt-2">
                                Rejected by {{ $approval->reviewer?->name ?? 'Finance' }} — {{ $approval->rejection_reason }}
                            </div>
                        @endif
                    </div>

                    <div class="col-lg-5">
                        @if($approval->status === 'pending' && in_array($approval->request_type, ['inventory_purchase_request', 'inventory_purchase'], true))
                            <form method="POST" action="{{ route('admin.finance.approvals.approve', $approval) }}" class="border rounded-3 p-3 mb-2">
                                @csrf
                                <p class="small text-muted mb-2">Approve the budget here. The expense is posted only after Inventory records the real bill and receives goods.</p>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Approved Amount</label>
                                    <input name="inventory_approved_amount" type="number" step="0.01" min="0" class="form-control form-control-sm" value="{{ $approval->amount }}" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Payment Method</label>
                                    <select name="inventory_payment_method" class="form-select form-select-sm" required>
                                        <option value="">Choose</option>
                                        @foreach(['Cash', 'Cheque', 'Bank Transfer', 'Card', 'Online Wallet'] as $method)
                                            <option value="{{ $method }}">{{ $method }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Office Account</label>
                                    <select name="office_account_id" class="form-select form-select-sm" required>
                                        <option value="">Select account</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}">{{ $account->account_name }} — Rs. {{ number_format($account->current_balance, 2) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Finance Note</label>
                                    <input name="notes" class="form-control form-control-sm" placeholder="Optional note">
                                </div>
                                <button class="btn btn-sm btn-success w-100"><i class="bi bi-check-lg me-1"></i>Approve Purchase</button>
                            </form>
                        @elseif($approval->status === 'pending' && $approval->request_type === 'transport_maintenance')
                            <form method="POST" action="{{ route('admin.finance.approvals.approve', $approval) }}" class="border rounded-3 p-3 mb-2">
                                @csrf
                                <p class="small text-muted mb-2">Approve maintenance here in Finance — no module handoff needed.</p>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Approved Cost</label>
                                        <input name="maintenance_cost" type="number" step="0.01" min="0" class="form-control form-control-sm" value="{{ $approval->amount ?: '' }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Payment Method</label>
                                        <select name="maintenance_payment_method" class="form-select form-select-sm" required>
                                            <option value="">Choose</option>
                                            <option value="cash">Cash</option>
                                            <option value="bank_transfer">Bank transfer</option>
                                            <option value="cheque">Cheque</option>
                                            <option value="online">Online</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Invoice No.</label>
                                        <input name="maintenance_invoice_number" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Done By</label>
                                        <input name="maintenance_done_by" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Office Account</label>
                                        <select name="office_account_id" class="form-select form-select-sm" required>
                                            <option value="">Select account</option>
                                            @foreach($accounts as $account)
                                                <option value="{{ $account->id }}">{{ $account->account_name }} — Rs. {{ number_format($account->current_balance, 2) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Finance Note</label>
                                        <input name="notes" class="form-control form-control-sm" placeholder="Optional note">
                                    </div>
                                </div>
                                <button class="btn btn-sm btn-success w-100 mt-2"><i class="bi bi-check-lg me-1"></i>Approve Maintenance</button>
                            </form>
                        @elseif($approval->status === 'pending' && $approval->request_type === 'hostel_maintenance')
                            <form method="POST" action="{{ route('admin.finance.approvals.approve', $approval) }}" class="border rounded-3 p-3 mb-2">
                                @csrf
                                <p class="small text-muted mb-2">Approve hostel maintenance budget here; the expense posts immediately to Office Accounting.</p>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Approved Cost</label>
                                        <input name="hostel_maintenance_cost" type="number" step="0.01" min="0" class="form-control form-control-sm" value="{{ $approval->amount ?: '' }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Payment Method</label>
                                        <select name="hostel_maintenance_payment_method" class="form-select form-select-sm" required>
                                            <option value="">Choose</option>
                                            @foreach(['Cash','Bank Transfer','Cheque','Online'] as $method)<option value="{{ $method }}">{{ $method }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Invoice No.</label>
                                        <input name="hostel_maintenance_invoice_number" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Office Account</label>
                                        <select name="office_account_id" class="form-select form-select-sm" required>
                                            <option value="">Select account</option>
                                            @foreach($accounts as $account)
                                                <option value="{{ $account->id }}">{{ $account->account_name }} — Rs. {{ number_format($account->current_balance, 2) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Finance Note</label>
                                        <input name="notes" class="form-control form-control-sm">
                                    </div>
                                </div>
                                <button class="btn btn-sm btn-success w-100 mt-2"><i class="bi bi-check-lg me-1"></i>Approve Hostel Maintenance</button>
                            </form>
                        @elseif($approval->status === 'pending')
                            <form method="POST" action="{{ route('admin.finance.approvals.approve', $approval) }}" class="border rounded-3 p-3 mb-2">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Office Account</label>
                                    <select name="office_account_id" class="form-select form-select-sm">
                                        <option value="">No payment yet / operational approval only</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}">{{ $account->account_name }} — Rs. {{ number_format($account->current_balance, 2) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Finance Note</label>
                                    <input name="notes" class="form-control form-control-sm" placeholder="Optional note">
                                </div>
                                <button class="btn btn-sm btn-success w-100"><i class="bi bi-check-lg me-1"></i>Approve</button>
                            </form>

                            <form method="POST" action="{{ route('admin.finance.approvals.reject', $approval) }}" class="border rounded-3 p-3">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Reject Reason</label>
                                    <input name="rejection_reason" class="form-control form-control-sm" required>
                                </div>
                                <button class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-x-lg me-1"></i>Reject</button>
                            </form>
                        @else
                            <div class="text-muted small text-end">No action required.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">No finance requests found.</div></div>
    @endforelse

    <div class="mt-3">{{ $requests->links() }}</div>
</div>
@endsection
