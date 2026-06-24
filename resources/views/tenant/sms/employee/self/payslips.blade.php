@extends('tenant.sms.layouts.app')
@php $header_title = 'My Payslips'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>My Payslips</h4>
            <p class="text-muted small mb-0">Your salary disbursement history. Read-only — contact HR for corrections.</p>
        </div>
        <a href="{{ route('sms.employee.my.salary') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-text me-1"></i>My Salary Structure
        </a>
    </div>

    <x-alert />

    @if($payslips->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-6">
                <i class="bi bi-receipt fs-1 text-muted d-block mb-3"></i>
                <p class="text-muted">No payslips found yet. Contact HR if you believe this is an error.</p>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($payslips as $ps)
            @php
                $monthName = \Carbon\Carbon::createFromDate($ps->salary_year, $ps->salary_month, 1)->format('F Y');
                $statusClass = $ps->status === 'paid' ? 'success' : ($ps->status === 'processed' ? 'info' : 'warning');
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-0">{{ $monthName }}</h6>
                                <small class="text-muted">{{ $ps->payslip_no }}</small>
                            </div>
                            <span class="badge bg-{{ $statusClass }}">{{ ucfirst($ps->status) }}</span>
                        </div>
                        <div class="row g-2 text-center mb-3">
                            <div class="col-4">
                                <div class="text-muted small">Earnings</div>
                                <div class="fw-bold text-success small">Rs. {{ number_format($ps->total_earnings, 0) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Deductions</div>
                                <div class="fw-bold text-danger small">Rs. {{ number_format($ps->total_deductions, 0) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Net Pay</div>
                                <div class="fw-bold text-primary small">Rs. {{ number_format($ps->net_salary, 0) }}</div>
                            </div>
                        </div>
                        @if($ps->payment_date)
                            <p class="text-muted small mb-3">
                                <i class="bi bi-calendar-check me-1"></i>
                                Paid: {{ bs_date(\Carbon\Carbon::parse($ps->payment_date), 'd M Y') }}
                            </p>
                        @endif
                        <a href="{{ route('sms.employee.my.payslip.show', $ps->id) }}"
                           class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-eye me-1"></i>View Details
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $payslips->links() }}
        </div>
    @endif
</div>
@endsection
