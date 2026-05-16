@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('admin.payroll.loans.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h4 class="fw-semibold mb-0"><i class="bi bi-cash-coin text-danger me-2"></i>Loan — {{ $loan->employee->name ?? '—' }}</h4>
            <p class="text-muted small mb-0">Disbursed {{ $loan->disbursed_date->format('d M Y') }}</p>
        </div>
    </div>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Loan Amount</div><div class="fw-bold">Rs. {{ number_format($loan->loan_amount, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Total (with interest)</div><div class="fw-bold">Rs. {{ number_format($loan->total_amount, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Monthly EMI</div><div class="fw-bold">Rs. {{ number_format($loan->emi_amount, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Total Paid</div><div class="fw-bold text-success">Rs. {{ number_format($loan->total_paid, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Remaining</div><div class="fw-bold text-danger">Rs. {{ number_format($loan->remaining_balance, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Status</div>
        <span class="badge bg-{{ match($loan->status) { 'active' => 'success', 'closed' => 'secondary', 'paused' => 'warning', default => 'secondary' } }} mt-1">{{ ucfirst($loan->status) }}</span>
    </div></div>
</div>

@if($loan->purpose)<div class="alert alert-light small"><strong>Purpose:</strong> {{ $loan->purpose }}</div>@endif

<div class="hr-panel">
    <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ol me-1"></i>Repayment History ({{ $loan->repayments->count() }} EMIs)</h6></div>
    <div class="panel-body p-0"><div class="table-responsive"><table class="table mini-table mb-0">
        <thead><tr><th class="ps-3">#</th><th>Period</th><th>EMI Deducted</th><th>Balance After</th><th>Payslip</th></tr></thead>
        <tbody>
        @forelse($loan->repayments as $i => $r)
        <tr>
            <td class="ps-3">{{ $i + 1 }}</td>
            <td class="fw-semibold">{{ $r->payroll_period }}</td>
            <td class="text-success">Rs. {{ number_format($r->deduction_amount, 2) }}</td>
            <td>Rs. {{ number_format($r->remaining_balance_after, 2) }}</td>
            <td class="text-muted small">{{ $r->payslip?->payslip_no ?? '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center py-3 text-muted">No repayments recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</div>
</div></div>
@endsection
