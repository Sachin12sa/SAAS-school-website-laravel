@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostel Maintenance'; @endphp
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-tools me-2 text-primary"></i>Hostel Maintenance Log</h4>
            <p class="text-muted small mb-0">Request repairs, get Finance approval, then close the work after completion.</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#requestHostelMaintenanceModal"><i class="bi bi-plus-lg me-1"></i>Request Maintenance</button>
    </div>
    <x-alert />

    <div class="row g-3 mb-4">
        @foreach([['Pending', $summary['pending'], 'warning'], ['Approved', $summary['approved'], 'success'], ['Completed', $summary['completed'], 'primary'], ['Approved Spend', 'Rs. '.number_format($summary['approvedSpend'], 0), 'info']] as [$label,$value,$color])
            <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="fs-3 fw-bold text-{{ $color }}">{{ $value }}</div><div class="text-muted small">{{ $label }}</div></div></div></div>
        @endforeach
    </div>

    @if($summary['pending'] > 0)
        <div class="alert alert-warning border-0 shadow-sm mb-4">
            <strong>{{ $summary['pending'] }} request{{ $summary['pending'] > 1 ? 's' : '' }} awaiting finance approval.</strong>
            Review them in <a class="alert-link" href="{{ route('admin.finance.approvals.index', ['request_type' => 'hostel_maintenance', 'status' => 'pending']) }}">Finance → Approval Center</a>.
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small fw-semibold">Hostel</label><select name="hostel_id" class="form-select form-select-sm"><option value="">All Hostels</option>@foreach($hostels as $hostel)<option value="{{ $hostel->id }}" @selected(request('hostel_id') == $hostel->id)>{{ $hostel->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Type</label><select name="type" class="form-select form-select-sm"><option value="">All Types</option>@foreach(['plumbing','electrical','furniture','cleaning','safety','appliance','other'] as $type)<option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Approval</label><select name="approval_status" class="form-select form-select-sm"><option value="">All</option>@foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected(request('approval_status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-3"><button class="btn btn-sm btn-primary">Filter</button> <a href="{{ route('admin.hostel.maintenance') }}" class="btn btn-sm btn-outline-secondary">Reset</a></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Date</th><th>Hostel / Room</th><th>Type</th><th>Description</th><th>Estimate</th><th>Approved</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($records as $record)
        <tr>
            <td>{{ $record->requested_date?->format('d M Y') }}</td>
            <td><strong>{{ $record->hostel?->name }}</strong><div class="small text-muted">{{ $record->room?->room_no ? 'Room '.$record->room->room_no : 'Common area' }}</div></td>
            <td>{{ ucfirst($record->type) }}<div class="small text-muted">{{ ucfirst($record->priority) }}</div></td>
            <td>{{ $record->description }}</td>
            <td>Rs. {{ number_format($record->estimated_cost, 2) }}</td>
            <td>{{ $record->approval_status === 'approved' ? 'Rs. '.number_format($record->cost, 2) : '—' }}</td>
            <td><span class="badge bg-{{ ['pending'=>'warning text-dark','approved'=>'success','rejected'=>'danger'][$record->approval_status] ?? 'secondary' }}">{{ ucfirst($record->approval_status) }}</span><div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $record->status)) }}</div></td>
            <td class="text-end">
                @if($record->approval_status === 'approved' && $record->status !== 'completed')
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#completeModal{{ $record->id }}">Complete</button>
                @endif
            </td>
        </tr>
        <div class="modal fade" id="completeModal{{ $record->id }}" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('admin.hostel.maintenance.complete', $record) }}">@csrf<div class="modal-content"><div class="modal-header"><h5 class="modal-title">Complete Maintenance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label">Vendor / Worker</label><input name="vendor_name" class="form-control"></div><div class="mb-3"><label class="form-label">Completed Date *</label><input name="completed_at" type="date" value="{{ date('Y-m-d') }}" class="form-control" required></div><div class="mb-3"><label class="form-label">Completion Note *</label><textarea name="completion_note" class="form-control" required></textarea></div></div><div class="modal-footer"><button class="btn btn-success">Mark Completed</button></div></div></form></div></div>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-5">No hostel maintenance requests yet.</td></tr>
    @endforelse
    </tbody></table></div><div class="card-footer bg-white">{{ $records->withQueryString()->links() }}</div></div>
</div>

<div class="modal fade" id="requestHostelMaintenanceModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="POST" action="{{ route('admin.hostel.maintenance.store') }}">@csrf<div class="modal-content"><div class="modal-header"><h5 class="modal-title fw-bold">Request Hostel Maintenance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="alert alert-info border-0 small">The request goes to Finance for approval before paid work is authorized.</div><div class="row g-3"><div class="col-md-6"><label class="form-label">Hostel *</label><select name="hostel_id" class="form-select" required><option value="">Select hostel</option>@foreach($hostels as $hostel)<option value="{{ $hostel->id }}">{{ $hostel->name }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Room / Area</label><select name="hostel_room_id" class="form-select"><option value="">Common area</option>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->hostel?->name }} — Room {{ $room->room_no }}</option>@endforeach</select></div><div class="col-md-4"><label class="form-label">Type *</label><select name="type" class="form-select" required>@foreach(['plumbing','electrical','furniture','cleaning','safety','appliance','other'] as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></div><div class="col-md-4"><label class="form-label">Priority *</label><select name="priority" class="form-select" required><option value="normal">Normal</option><option value="urgent">Urgent</option><option value="low">Low</option></select></div><div class="col-md-4"><label class="form-label">Requested Date *</label><input name="requested_date" type="date" value="{{ date('Y-m-d') }}" class="form-control" required></div><div class="col-md-4"><label class="form-label">Estimated Cost *</label><input name="estimated_cost" type="number" step="0.01" min="0" class="form-control" required></div><div class="col-md-8"><label class="form-label">Description *</label><textarea name="description" class="form-control" rows="2" required placeholder="What is broken, where, and why it matters"></textarea></div></div></div><div class="modal-footer"><button class="btn btn-primary">Submit Request</button></div></div></form></div></div>
@endsection
