@extends('tenant.sms.layouts.app')
@php $header_title = 'Maintenance Approvals'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-tools me-2 text-warning"></i>Maintenance Approvals</h4>
            <p class="text-muted small mb-0">Review vehicle maintenance requests from the transport team — approve with cost or reject</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if($pendingCount > 0)
                <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                    <i class="bi bi-hourglass-split me-1"></i>{{ $pendingCount }} Pending
                </span>
            @endif
        </div>
    </div>

    <x-alert />

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="fs-2 fw-bold text-warning">{{ $pendingCount }}</div>
                <div class="text-muted small">Pending</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="fs-2 fw-bold text-success">{{ $approvedCount }}</div>
                <div class="text-muted small">Approved</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="fs-2 fw-bold text-danger">{{ $rejectedCount }}</div>
                <div class="text-muted small">Rejected</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="fs-2 fw-bold text-primary">Rs. {{ number_format($totalApproved, 0) }}</div>
                <div class="text-muted small">Total Approved Spend</div>
            </div>
        </div>
    </div>

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Filter by Status</label>
                    <select name="approval_status" class="form-select form-select-sm">
                        <option value="">All Requests</option>
                        <option value="pending"  {{ request('approval_status') === 'pending'  ? 'selected' : '' }}>Pending Only</option>
                        <option value="approved" {{ request('approval_status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('approval_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Bus</label>
                    <select name="bus_id" class="form-select form-select-sm">
                        <option value="">All Buses</option>
                        @foreach($buses as $bus)
                            <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>{{ $bus->bus_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
                    <a href="{{ route('admin.transport.maintenance.approvals') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Requests List --}}
    @forelse($requests as $record)
    @php
        $typeColors = ['service'=>'primary','repair'=>'danger','fuel'=>'success','inspection'=>'secondary','tyre'=>'warning','other'=>'secondary'];
    @endphp
    <div class="card border-0 shadow-sm mb-3 {{ $record->isPending() ? 'border-start border-4 border-warning' : '' }}">
        <div class="card-body">
            <div class="row align-items-start g-3">
                {{-- Left: Request info --}}
                <div class="col-md-7">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary">{{ $record->bus->bus_number ?? '—' }}</span>
                        <span class="badge bg-{{ $typeColors[$record->type] ?? 'secondary' }}">{{ ucfirst($record->type) }}</span>
                        <span class="badge bg-{{ $record->approvalStatusColor() }}">{{ ucfirst($record->approval_status) }}</span>
                        <span class="text-muted small ms-auto">{{ $record->date->format('d M Y') }}</span>
                    </div>
                    <p class="mb-1 fw-semibold">{{ $record->description ?: 'No description provided.' }}</p>
                    <div class="text-muted small d-flex flex-wrap gap-3">
                        <span><i class="bi bi-person me-1"></i>Requested by: <strong>{{ $record->requester?->name ?? 'Unknown' }}</strong></span>
                        @if($record->mileage)
                            <span><i class="bi bi-speedometer2 me-1"></i>Mileage: {{ number_format($record->mileage) }} km</span>
                        @endif
                        @if($record->done_by)
                            <span><i class="bi bi-shop me-1"></i>Preferred: {{ $record->done_by }}</span>
                        @endif
                        @if($record->next_due_date)
                            <span><i class="bi bi-calendar-check me-1"></i>Next due: {{ $record->next_due_date->format('d M Y') }}</span>
                        @endif
                    </div>

                    @if($record->isApproved())
                    <div class="mt-2 p-2 bg-success bg-opacity-10 rounded-2 small">
                        <i class="bi bi-check-circle-fill text-success me-1"></i>
                        <strong>Approved</strong> by {{ $record->approver?->name }} on {{ $record->approved_at?->format('d M Y') }}
                        · Rs. {{ number_format($record->cost, 0) }}
                        · {{ str_replace('_', ' ', ucfirst($record->payment_method ?? '')) }}
                        @if($record->invoice_number)
                            · Invoice: <strong>{{ $record->invoice_number }}</strong>
                        @endif
                    </div>
                    @endif

                    @if($record->isRejected())
                    <div class="mt-2 p-2 bg-danger bg-opacity-10 rounded-2 small">
                        <i class="bi bi-x-circle-fill text-danger me-1"></i>
                        <strong>Rejected</strong> by {{ $record->approver?->name }} on {{ $record->approved_at?->format('d M Y') }}
                        @if($record->rejection_reason)
                            — {{ $record->rejection_reason }}
                        @endif
                    </div>
                    @endif
                </div>

                {{-- Right: Approve / Reject actions (pending only) --}}
                @if($record->isPending())
                <div class="col-md-5">
                    <div class="card border-success border-opacity-25">
                        <div class="card-header py-2 bg-success bg-opacity-10">
                            <span class="fw-semibold small text-success"><i class="bi bi-check-circle me-1"></i>Approve & Record Payment</span>
                        </div>
                        <div class="card-body py-3">
                            <form method="POST" action="{{ route('admin.transport.maintenance.approve', $record) }}">
                                @csrf
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Actual Cost (Rs.) <span class="text-danger">*</span></label>
                                        <input type="number" name="cost" class="form-control form-control-sm" min="0" step="0.01" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Payment Method <span class="text-danger">*</span></label>
                                        <select name="payment_method" class="form-select form-select-sm" required>
                                            <option value="cash">Cash</option>
                                            <option value="bank_transfer">Bank Transfer</option>
                                            <option value="cheque">Cheque</option>
                                            <option value="online">Online</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Invoice / Voucher #</label>
                                        <input type="text" name="invoice_number" class="form-control form-control-sm" placeholder="Optional">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Vendor / Done By</label>
                                        <input type="text" name="done_by" class="form-control form-control-sm"
                                               value="{{ $record->done_by }}" placeholder="Garage name">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success btn-sm w-100">
                                    <i class="bi bi-check-lg me-1"></i>Approve & Record
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Reject --}}
                    <details class="mt-2">
                        <summary class="text-danger small fw-semibold cursor-pointer" style="cursor:pointer">
                            <i class="bi bi-x-circle me-1"></i>Reject this request
                        </summary>
                        <form method="POST" action="{{ route('admin.transport.maintenance.reject', $record) }}" class="mt-2">
                            @csrf
                            <textarea name="rejection_reason" class="form-control form-control-sm mb-2" rows="2"
                                      placeholder="Reason for rejection (required)..." required></textarea>
                            <button type="submit" class="btn btn-danger btn-sm w-100"
                                    onclick="return confirm('Reject this maintenance request?')">
                                <i class="bi bi-x-lg me-1"></i>Reject Request
                            </button>
                        </form>
                    </details>
                </div>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="text-center py-5 text-muted">
        <i class="bi bi-tools fs-1 d-block mb-3 opacity-25"></i>
        <h6 class="fw-semibold">No maintenance requests found</h6>
        <p class="small">Requests submitted from the Transport section will appear here for approval.</p>
    </div>
    @endforelse

    @if($requests->hasPages())
    <div class="mt-3">{{ $requests->withQueryString()->links() }}</div>
    @endif

</div>
@endsection
