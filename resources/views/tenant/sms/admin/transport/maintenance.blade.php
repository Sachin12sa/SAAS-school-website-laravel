@extends('tenant.sms.layouts.app')
@php $header_title = 'Maintenance Log'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-tools me-2 text-primary"></i>Vehicle Maintenance Log</h4>
            <p class="text-muted small mb-0">Submit maintenance requests — Finance approves and records payment</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#requestMaintenanceModal">
            <i class="bi bi-plus-lg me-1"></i>Request Maintenance
        </button>
    </div>

    <x-alert />

    {{-- Stats Row --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-hourglass-split text-warning fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-warning">{{ $pendingCount }}</div>
                        <div class="text-muted small">Pending Approval</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-clipboard-data text-primary fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-primary">{{ $records->total() }}</div>
                        <div class="text-muted small">Total Requests</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-cash-coin text-success fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-success">Rs. {{ number_format($totalCost, 0) }}</div>
                        <div class="text-muted small">Approved Spend</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-info bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-calendar-event text-info fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-info">{{ $upcoming->count() }}</div>
                        <div class="text-muted small">Upcoming (30 days)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending approval alert --}}
    @if($pendingCount > 0)
    <div class="alert alert-warning border-0 shadow-sm mb-4 d-flex align-items-center gap-3">
        <i class="bi bi-hourglass-split fs-4 flex-shrink-0"></i>
        <div>
            <strong>{{ $pendingCount }} request{{ $pendingCount > 1 ? 's' : '' }} awaiting finance approval.</strong>
            The Finance team can approve and record payment from the
            <a class="alert-link" href="{{ route('admin.finance.approvals.index', ['request_type' => 'transport_maintenance', 'status' => 'pending']) }}">
                Finance workspace → Approval Center
            </a>.
        </div>
    </div>
    @endif

    {{-- Upcoming Due --}}
    @if($upcoming->isNotEmpty())
    <div class="alert alert-info border-0 shadow-sm mb-4">
        <h6 class="fw-bold mb-2"><i class="bi bi-calendar-check me-2"></i>Upcoming Service Due (next 30 days)</h6>
        <div class="row g-2">
            @foreach($upcoming as $item)
            <div class="col-md-4">
                <div class="d-flex justify-content-between align-items-center bg-white rounded-2 px-3 py-2 shadow-sm">
                    <div>
                        <span class="fw-semibold">{{ $item->bus->bus_number ?? '—' }}</span>
                        <span class="badge bg-secondary ms-1 text-capitalize">{{ $item->type }}</span>
                    </div>
                    <span class="text-muted small">{{ bs_date($item->next_due_date, 'd M Y') }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.transport.maintenance') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Bus</label>
                    <select name="bus_id" class="form-select form-select-sm">
                        <option value="">All Buses</option>
                        @foreach($buses as $bus)
                            <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>{{ $bus->bus_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(['service','repair','fuel','inspection','tyre','other'] as $t)
                            <option value="{{ $t }}" {{ request('type') == $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Approval Status</label>
                    <select name="approval_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="pending"  {{ request('approval_status') === 'pending'  ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('approval_status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('approval_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
                    <a href="{{ route('admin.transport.maintenance') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Main Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Bus</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Requested By</th>
                            <th>Cost</th>
                            <th>Approval</th>
                            <th>Next Due</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                        @php
                            $typeColors = ['service'=>'primary','repair'=>'danger','fuel'=>'success','inspection'=>'purple','tyre'=>'orange','other'=>'secondary'];
                            $isOverdue  = $record->next_due_date && $record->next_due_date->isPast() && $record->isApproved();
                        @endphp
                        <tr>
                            <td class="text-nowrap small">{{ bs_date($record->date, 'd M Y') }}</td>
                            <td><span class="badge bg-primary">{{ $record->bus->bus_number ?? '—' }}</span></td>
                            <td>
                                @if(in_array($record->type, ['inspection','tyre']))
                                    <span class="badge" style="background-color:{{ $record->type==='inspection'?'#7c3aed':'#ea580c' }}">{{ ucfirst($record->type) }}</span>
                                @else
                                    <span class="badge bg-{{ $typeColors[$record->type] ?? 'secondary' }}">{{ ucfirst($record->type) }}</span>
                                @endif
                            </td>
                            <td class="small">{{ $record->description ?: '—' }}</td>
                            <td class="small text-muted">{{ $record->requester?->name ?? '—' }}</td>
                            <td class="fw-semibold">
                                @if($record->isApproved())
                                    Rs. {{ number_format($record->cost, 0) }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $record->approvalStatusColor() }}">
                                    {{ ucfirst($record->approval_status) }}
                                </span>
                                @if($record->isRejected() && $record->rejection_reason)
                                    <i class="bi bi-info-circle ms-1 text-danger"
                                       data-bs-toggle="tooltip"
                                       title="{{ $record->rejection_reason }}"></i>
                                @endif
                                @if($record->isApproved() && $record->approver)
                                    <div class="text-muted" style="font-size:.7rem">by {{ $record->approver->name }}</div>
                                @endif
                            </td>
                            <td class="{{ $isOverdue ? 'text-danger fw-semibold' : '' }} small">
                                @if($record->next_due_date)
                                    {{ bs_date($record->next_due_date, 'd M Y') }}
                                    @if($isOverdue)<i class="bi bi-exclamation-circle-fill ms-1"></i>@endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($record->isPending())
                                    <form method="POST" action="{{ route('admin.transport.maintenance.destroy', $record) }}"
                                          onsubmit="return confirm('Cancel this request?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-secondary" title="Cancel request">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-tools fs-2 d-block mb-2 opacity-25"></i>
                                No maintenance records yet. Click "Request Maintenance" to submit one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($records->hasPages())
        <div class="card-footer bg-white border-0">{{ $records->withQueryString()->links() }}</div>
        @endif
    </div>

</div>

{{-- Request Maintenance Modal --}}
<div class="modal fade" id="requestMaintenanceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.transport.maintenance.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-tools me-2 text-primary"></i>Request Maintenance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info border-0 py-2 small mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Your request will be sent to Finance for cost approval before work is authorized.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Bus <span class="text-danger">*</span></label>
                            <select name="bus_id" class="form-select" required>
                                <option value="">Select Bus</option>
                                @foreach($buses as $bus)
                                    <option value="{{ $bus->id }}">{{ $bus->bus_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Maintenance Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                @foreach(['service'=>'Service','repair'=>'Repair','fuel'=>'Fuel','inspection'=>'Inspection','tyre'=>'Tyre','other'=>'Other'] as $val=>$label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Date Needed <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Next Service Due</label>
                            <input type="date" name="next_due_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Estimated Cost <span class="text-danger">*</span></label>
                            <input type="number" name="estimated_cost" class="form-control" min="0" step="0.01" placeholder="Expected amount for Finance review" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Current Mileage (km)</label>
                            <input type="number" name="mileage" class="form-control" min="0" placeholder="Odometer reading">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Description / Reason <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="3"
                                      placeholder="Describe what needs to be done, symptoms, urgency..." required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Preferred Service Provider</label>
                            <input type="text" name="done_by" class="form-control" placeholder="Garage / mechanic name (optional)">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Submit Request</button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// Enable tooltips
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el);
});
</script>
@endpush
@endsection
