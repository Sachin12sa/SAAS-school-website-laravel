@extends('tenant.sms.layouts.app')
@php $header_title = 'My Salary'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-wallet2 me-2 text-success"></i>My Salary & Contract</h4>
            <p class="text-muted small mb-0">Your salary structure and latest payslip. For HR enquiries contact admin.</p>
        </div>
        <a href="{{ route('sms.employee.my.payslips') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-receipt-cutoff me-1"></i>View All Payslips
        </a>
    </div>

    <x-alert />

    <div class="row g-4">

        {{-- Contract / Salary Structure --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header border-bottom py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Salary Structure</h6>
                </div>
                <div class="card-body">
                    @if($contract && $contract->template)
                        <div class="mb-4 pb-3 border-bottom">
                            <div class="row g-2 small">
                                <div class="col-6">
                                    <span class="text-muted d-block">Basic Salary</span>
                                    <span class="fw-bold fs-5">Rs. {{ number_format($contract->template->basic_salary ?? 0, 0) }}</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block">Effective From</span>
                                    <span class="fw-semibold">{{ $contract->effective_from ? \Carbon\Carbon::parse($contract->effective_from)->format('d M Y') : '—' }}</span>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-semibold text-success mb-3 small text-uppercase">Earnings</h6>
                        @foreach($contract->template->items->where('type', 'earning') as $item)
                        <div class="d-flex justify-content-between py-2 border-bottom small">
                            <span>{{ $item->label }}</span>
                            <span class="fw-semibold text-success">Rs. {{ number_format($item->amount, 2) }}</span>
                        </div>
                        @endforeach

                        <h6 class="fw-semibold text-danger mb-3 mt-4 small text-uppercase">Deductions</h6>
                        @foreach($contract->template->items->where('type', 'deduction') as $item)
                        <div class="d-flex justify-content-between py-2 border-bottom small">
                            <span>{{ $item->label }}</span>
                            <span class="fw-semibold text-danger">Rs. {{ number_format($item->amount, 2) }}</span>
                        </div>
                        @endforeach
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark fs-2 d-block mb-2"></i>
                            No active salary contract found. Contact HR.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Last payslip + trend --}}
        <div class="col-lg-6">
            {{-- Last payslip summary --}}
            @if($lastPayslip)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-receipt-cutoff me-2 text-info"></i>Last Payslip</h6>
                    <small class="text-muted">{{ bs_date(\Carbon\Carbon::createFromDate($lastPayslip->salary_year, $lastPayslip->salary_month, 1), 'F Y') }}</small>
                </div>
                <div class="card-body">
                    <div class="row g-3 text-center">
                        <div class="col-4">
                            <div class="text-muted small">Earnings</div>
                            <div class="fw-bold text-success">Rs. {{ number_format($lastPayslip->total_earnings, 0) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Deductions</div>
                            <div class="fw-bold text-danger">Rs. {{ number_format($lastPayslip->total_deductions, 0) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Net Pay</div>
                            <div class="fw-bold text-primary fs-5">Rs. {{ number_format($lastPayslip->net_salary, 0) }}</div>
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <a href="{{ route('sms.employee.my.payslip.show', $lastPayslip->id) }}"
                           class="btn btn-sm btn-outline-primary">
                            View Full Payslip
                        </a>
                    </div>
                </div>
            </div>
            @endif

            {{-- 6-month earning trend --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-fill me-2 text-warning"></i>6-Month Net Pay Trend</h6>
                </div>
                <div class="card-body">
                    @php $maxEarning = collect($earningHistory)->max('net') ?: 1; @endphp
                    @foreach($earningHistory as $month)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $month['label'] }}</span>
                            <span class="text-muted">{{ $month['net'] > 0 ? 'Rs. ' . number_format($month['net'], 0) : '—' }}</span>
                        </div>
                        <div class="progress" style="height:8px;border-radius:4px">
                            <div class="progress-bar bg-primary"
                                 style="width:{{ $month['net'] > 0 ? round($month['net'] / $maxEarning * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
