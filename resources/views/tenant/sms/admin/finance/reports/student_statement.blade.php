@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-person-lines-fill me-2 text-warning"></i>Student Statement</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label mb-0 small fw-semibold">Student</label>
                    <select name="student_id" class="form-select form-select-sm" required>
                        <option value="">— Search Student —</option>
                        @foreach(\App\Models\User::where('user_type',3)->where('is_delete',0)->orderBy('name')->get() as $s)
                            <option value="{{ $s->id }}" @selected($studentId == $s->id)>{{ $s->name }} {{ $s->admission_number ? '('.$s->admission_number.')' : '' }}</option>
                        @endforeach
                    </select></div>
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}"></div>
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-warning text-dark"><i class="bi bi-search me-1"></i>Generate</button></div>
            </form>
        </div></div>

        @if($student && $data)
        <div class="row g-2 mb-3">
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Total Billed</small><div class="fw-bold text-primary">Rs. {{ number_format($data['totalBilled'], 2) }}</div></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Total Paid</small><div class="fw-bold text-success">Rs. {{ number_format($data['totalPaid'], 2) }}</div></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Outstanding</small><div class="fw-bold text-danger">Rs. {{ number_format($data['totalOutstanding'], 2) }}</div></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Advance Balance</small><div class="fw-bold text-info">Rs. {{ number_format($data['advanceBalance'], 2) }}</div></div></div></div>
        </div>

        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Invoice #</th><th>Period</th><th>Net Amount</th><th>Paid</th><th>Balance</th><th>Status</th><th>Payments</th></tr></thead>
                <tbody>
                    @forelse($data['invoices'] as $inv)
                    <tr class="{{ $inv->is_overdue ? 'table-warning' : '' }}">
                        <td><code>{{ $inv->invoice_no }}</code></td>
                        <td><small>{{ $inv->paymentPeriod?->name ?? $inv->academicSession?->name ?? '—' }}</small></td>
                        <td>Rs. {{ number_format($inv->net_amount, 2) }}</td>
                        <td class="text-success">Rs. {{ number_format($inv->paid_amount, 2) }}</td>
                        <td class="{{ $inv->balance > 0 ? 'text-danger fw-semibold' : '' }}">Rs. {{ number_format($inv->balance, 2) }}</td>
                        <td>{!! $inv->status_badge !!}</td>
                        <td class="small text-muted">{{ $inv->payments->count() }} payment(s)</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div>
        @else
        <div class="alert alert-info mt-3"><i class="bi bi-info-circle me-2"></i>Select a student and click Generate to view their complete fee statement.</div>
        @endif
    </div></div>
</main>
@endsection
