@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-building-fill me-2 text-info"></i>Hostel Finance</h4><small class="text-muted">Hostel fee collections for students with active allotments</small></div>
        <div class="col-auto"><a href="{{ route('admin.fee.other') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Other Collections</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
        @if(session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

        {{-- Summary --}}
        <div class="row g-2 mb-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Pending</small><div class="fw-bold text-danger">Rs. {{ number_format($summary['pending'], 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Collected</small><div class="fw-bold text-success">Rs. {{ number_format($summary['paid'], 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Partial</small><div class="fw-bold text-warning">Rs. {{ number_format($summary['partial'], 2) }}</div></div></div></div>
        </div>

        {{-- Filters --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="d-flex gap-2 align-items-end flex-wrap">
                <select name="status" class="form-select form-select-sm" style="max-width:130px">
                    <option value="">All Status</option>
                    <option value="pending" @selected(request('status')==='pending')>Pending</option>
                    <option value="partial" @selected(request('status')==='partial')>Partial</option>
                    <option value="paid" @selected(request('status')==='paid')>Paid</option>
                    <option value="waived" @selected(request('status')==='waived')>Waived</option>
                </select>
                <select name="hostel_id" class="form-select form-select-sm" style="max-width:160px">
                    <option value="">All Hostels</option>
                    @foreach($hostels as $h)<option value="{{ $h->id }}" @selected(request('hostel_id')==$h->id)>{{ $h->name }}</option>@endforeach
                </select>
                <input type="text" name="search" class="form-control form-control-sm" style="max-width:180px" placeholder="Search student..." value="{{ request('search') }}">
                <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('admin.fee.other.hostel') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            </form>
        </div></div>

        {{-- Table --}}
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header border-0 py-2 px-3 d-flex justify-content-between align-items-center" style="background:#f8fafc;border-bottom:1px solid #e2e8f0!important">
                <span class="small fw-semibold text-muted">{{ $records->total() }} record(s)</span>
                <small class="text-muted"><i class="bi bi-info-circle me-1"></i>These are legacy hostel collections. New hostel fees via <a href="{{ route('admin.finance.invoices.index') }}" class="text-primary">Invoices →</a></small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:.86rem">
                    <thead class="table-light">
                        <tr><th>Student</th><th>Class</th><th>Hostel</th><th>Month</th><th class="text-end">Amount</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($records as $r)
                        <tr>
                            <td class="fw-semibold">{{ $r->student?->name }}<small class="text-muted d-block">{{ $r->student?->admission_number }}</small></td>
                            <td><small>{{ $r->student?->myClass?->name }}</small></td>
                            <td><small>{{ $r->hostel?->name }}</small></td>
                            <td><small>{{ $r->billing_month ? \Carbon\Carbon::parse($r->billing_month)->format('M Y') : '—' }}</small></td>
                            <td class="text-end">Rs. {{ number_format($r->amount, 2) }}</td>
                            <td class="text-end text-success">Rs. {{ number_format($r->paid_amount, 2) }}</td>
                            <td class="text-end {{ $r->status !== 'paid' ? 'text-danger fw-semibold' : 'text-muted' }}">Rs. {{ number_format(max(0,$r->amount - $r->paid_amount), 2) }}</td>
                            <td><span class="badge bg-{{ match($r->status){ 'paid'=>'success','partial'=>'warning','waived'=>'secondary',default=>'danger' } }}">{{ ucfirst($r->status) }}</span></td>
                            <td>
                                @if($r->status !== 'paid' && $r->status !== 'waived')
                                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#collectModal{{ $r->id }}">
                                    <i class="bi bi-cash-coin me-1"></i>Collect
                                </button>
                                {{-- Collect Modal --}}
                                <div class="modal fade" id="collectModal{{ $r->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-sm">
                                        <form action="{{ route('admin.fee.other.hostel.collect', $r->id) }}" method="POST">
                                            @csrf
                                            <div class="modal-content">
                                                <div class="modal-header py-2"><h6 class="modal-title">Collect Hostel Fee</h6><button type="button" class="btn-close btn-sm" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body">
                                                    <div class="mb-2"><label class="form-label small fw-semibold">Amount</label><input type="number" name="paid_amount" class="form-control form-control-sm" value="{{ max(0,$r->amount-$r->paid_amount) }}" step="0.01" min="0.01" required></div>
                                                    <div class="mb-2"><label class="form-label small fw-semibold">Method</label><select name="payment_method" class="form-select form-select-sm" required><option value="cash">Cash</option><option value="bank">Bank</option><option value="online">Online</option></select></div>
                                                    <div class="mb-0"><label class="form-label small fw-semibold">Date</label><input type="date" name="payment_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required></div>
                                                </div>
                                                <div class="modal-footer py-2"><button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Collect</button></div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No hostel fee collections found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($records->hasPages())<div class="p-3 border-top">{{ $records->links() }}</div>@endif
        </div>
    </div></div>
</main>
@endsection
