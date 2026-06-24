@extends('tenant.sms.layouts.app')
@php
    $header_title = 'Payslip — ' . \Carbon\Carbon::createFromDate($payslip->salary_year, $payslip->salary_month, 1)->format('F Y');
@endphp

@push('styles')
<style>
@media print {
    nav, #scroll-top, .no-print, footer, .sidebar, .main-sidebar, .main-header { display:none!important; }
    .content-wrapper { margin:0!important; }
    body { background:white!important; }
    .payslip-card { box-shadow:none!important; border:1px solid #ddd!important; }
}
</style>
@endpush

@section('content')
<div class="container py-3" style="max-width:820px">

    <div class="d-flex align-items-center gap-3 mb-4 no-print">
        <a href="{{ route('sms.employee.my.payslips') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div class="flex-grow-1">
            <h4 class="fw-bold mb-0">Payslip</h4>
            <p class="text-muted small mb-0">{{ bs_date(\Carbon\Carbon::createFromDate($payslip->salary_year, $payslip->salary_month, 1), 'F Y') }}</p>
        </div>
        <button onclick="window.print()" class="btn btn-sm btn-primary no-print">
            <i class="bi bi-printer me-1"></i>Print
        </button>
    </div>

    <div class="card border-0 shadow-sm payslip-card">
        {{-- Header --}}
        <div class="card-header border-bottom py-4 d-flex align-items-center justify-content-between"
             style="background:linear-gradient(135deg,#1e3a5f,#2563eb);color:#fff">
            <div>
                <h5 class="mb-0 fw-bold">{{ $settings['school_name'] ?? tenant('name') }}</h5>
                <small class="opacity-75">{{ $settings['school_address'] ?? '' }}</small>
            </div>
            <div class="text-end">
                <div class="fw-bold">PAYSLIP</div>
                <small class="opacity-75">{{ $payslip->payslip_no }}</small>
            </div>
        </div>

        <div class="card-body p-4">
            {{-- Employee info --}}
            <div class="row g-3 mb-4 pb-4 border-bottom">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0 small">
                        <tr><td class="text-muted fw-semibold" width="40%">Employee</td>
                            <td class="fw-bold">{{ trim($payslip->employee?->name . ' ' . $payslip->employee?->last_name) }}</td></tr>
                        <tr><td class="text-muted fw-semibold">Designation</td>
                            <td>{{ optional($payslip->employee?->designation())->first()?->name ?? '—' }}</td></tr>
                        <tr><td class="text-muted fw-semibold">Pay Period</td>
                            <td>{{ bs_date(optional($payslip->salary_from), 'd M') }} — {{ bs_date(optional($payslip->salary_to), 'd M Y') }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0 small">
                        <tr><td class="text-muted fw-semibold" width="40%">Payment Date</td>
                            <td>{{ $payslip->payment_date ? \Carbon\Carbon::parse($payslip->payment_date)->format('d M Y') : '—' }}</td></tr>
                        <tr><td class="text-muted fw-semibold">Method</td>
                            <td>{{ ucfirst($payslip->payment_method ?? '—') }}</td></tr>
                        <tr><td class="text-muted fw-semibold">Status</td>
                            <td><span class="badge bg-{{ $payslip->status === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($payslip->status) }}</span></td></tr>
                    </table>
                </div>
            </div>

            {{-- Earnings + Deductions --}}
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <h6 class="fw-bold text-success mb-3"><i class="bi bi-plus-circle-fill me-1"></i>Earnings</h6>
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Item</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @foreach($payslip->earnings as $item)
                            <tr>
                                <td class="small">{{ $item->label }}</td>
                                <td class="text-end small">Rs. {{ number_format($item->amount, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td>Total Earnings</td>
                                <td class="text-end text-success">Rs. {{ number_format($payslip->total_earnings, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold text-danger mb-3"><i class="bi bi-dash-circle-fill me-1"></i>Deductions</h6>
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Item</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @foreach($payslip->deductions as $item)
                            <tr>
                                <td class="small">{{ $item->label }}</td>
                                <td class="text-end small">Rs. {{ number_format($item->amount, 2) }}</td>
                            </tr>
                            @endforeach
                            @if($payslip->advance_deduction > 0)
                            <tr>
                                <td class="small">Advance Deduction</td>
                                <td class="text-end small">Rs. {{ number_format($payslip->advance_deduction, 2) }}</td>
                            </tr>
                            @endif
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td>Total Deductions</td>
                                <td class="text-end text-danger">Rs. {{ number_format($payslip->total_deductions + $payslip->advance_deduction, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Net Pay --}}
            <div class="p-4 rounded-3 text-center" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7)">
                <div class="text-success small fw-semibold text-uppercase tracking-wide">Net Pay</div>
                <div class="fw-bold fs-2 text-success">Rs. {{ number_format($payslip->net_salary, 2) }}</div>
                <div class="text-muted small mt-1">{{ $payslip->payment_method ? 'Paid via ' . ucfirst($payslip->payment_method) : '' }}</div>
            </div>

            @if($payslip->remarks)
            <div class="mt-4 p-3 bg-light rounded-2 small text-muted">
                <i class="bi bi-info-circle me-1"></i><strong>Remarks:</strong> {{ $payslip->remarks }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
