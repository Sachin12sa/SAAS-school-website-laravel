@extends('tenant.sms.layouts.app')

@section('style')
@include('tenant.sms.admin.payroll._styles')
<style>
@media print {
    .print-hide, .app-header, .app-sidebar, .app-footer { display: none !important; }
    .app-main, .app-content, .container-fluid { margin: 0 !important; padding: 0 !important; }
    .payslip-sheet { box-shadow: none !important; border: 0 !important; }
}
</style>
@endsection

@section('content')
@php
    $statusClass = ['draft' => 'secondary', 'generated' => 'primary', 'paid' => 'success', 'cancelled' => 'danger'];
@endphp

<div class="app-content-header print-hide">
    <div class="container-fluid">
        <div class="row align-items-center mb-4">
            <div class="col-sm-6">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Payslip {{ $payslip->payslip_no }}</h4>
                        <a href="{{ route('admin.staff-payslips.index') }}" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to payslips</a>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 text-end">
                <button onclick="window.print()" class="btn btn-outline-secondary px-3"><i class="bi bi-printer me-1"></i>Print</button>
                @if ($payslip->status !== 'paid')
                    <a href="{{ route('admin.staff-payslips.edit', $payslip->id) }}" class="btn btn-warning px-3"><i class="bi bi-pencil me-1"></i>Edit</a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />
        <div class="row justify-content-center">
            <div class="col-xl-9">
                <div class="card border-0 shadow-sm payslip-sheet">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
                            <div>
                                <h3 class="fw-bold mb-1">{{ tenant('name') ?? 'School' }}</h3>
                                <div class="text-muted small">Staff Salary Payslip</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold">{{ $payslip->payslip_no }}</div>
                                <span class="badge bg-{{ $statusClass[$payslip->status] ?? 'secondary' }}">{{ ucfirst($payslip->status) }}</span>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="text-muted small text-uppercase fw-semibold mb-2">Employee</div>
                                <h5 class="fw-semibold mb-1">{{ $payslip->employee?->name }} {{ $payslip->employee?->last_name }}</h5>
                                <div class="small text-muted">{{ $payslip->employee?->email ?? 'No email' }}</div>
                                <div class="small text-muted">{{ $payslip->employee?->mobile_number ?? 'No phone' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted small text-uppercase fw-semibold mb-2">Pay Details</div>
                                <div class="row small">
                                    <div class="col-5 text-muted">Period</div><div class="col-7 fw-semibold">{{ $payslip->month_name }}</div>
                                    <div class="col-5 text-muted">Salary Dates</div><div class="col-7">{{ optional($payslip->salary_from)->format('d M Y') }} - {{ optional($payslip->salary_to)->format('d M Y') }}</div>
                                    <div class="col-5 text-muted">Designation</div><div class="col-7">{{ $payslip->employee?->designationModel()?->name ?? '-' }}</div>
                                    <div class="col-5 text-muted">Department</div><div class="col-7">{{ $payslip->employee?->department?->name ?? '-' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Earnings</th>
                                        <th class="text-end">Amount</th>
                                        <th>Deductions</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $maxRows = max($payslip->earnings->count() + 1, $payslip->deductions->count()); @endphp
                                    @for ($i = 0; $i < $maxRows; $i++)
                                        <tr>
                                            <td>{{ $i === 0 ? 'Basic Salary' : ($payslip->earnings[$i - 1]->title ?? '') }}</td>
                                            <td class="text-end">{{ $i === 0 ? 'Rs. '.number_format($payslip->basic_salary, 2) : (isset($payslip->earnings[$i - 1]) ? 'Rs. '.number_format($payslip->earnings[$i - 1]->amount, 2) : '') }}</td>
                                            <td>{{ $payslip->deductions[$i]->title ?? '' }}</td>
                                            <td class="text-end">{{ isset($payslip->deductions[$i]) ? 'Rs. '.number_format($payslip->deductions[$i]->amount, 2) : '' }}</td>
                                        </tr>
                                    @endfor
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th>Total Earnings</th>
                                        <th class="text-end">Rs. {{ number_format($payslip->total_earnings, 2) }}</th>
                                        <th>Total Deductions</th>
                                        <th class="text-end">Rs. {{ number_format($payslip->total_deductions, 2) }}</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="row g-4 align-items-stretch">
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="text-muted small text-uppercase fw-semibold mb-2">Payment</div>
                                    <div class="small">Date: <strong>{{ optional($payslip->payment_date)->format('d M Y') ?? '-' }}</strong></div>
                                    <div class="small">Method: <strong>{{ $payslip->payment_method ? ucfirst($payslip->payment_method) : '-' }}</strong></div>
                                    <div class="small">Reference: <strong>{{ $payslip->transaction_id ?? '-' }}</strong></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="rounded-3 bg-primary bg-opacity-10 p-3 h-100 text-end">
                                    <div class="text-primary fw-semibold">Net Salary</div>
                                    <div class="display-6 fw-bold text-primary">Rs. {{ number_format($payslip->net_salary, 2) }}</div>
                                    @if(($payslip->overtime_amount ?? 0) > 0 || ($payslip->advance_deduction ?? 0) > 0)
                                        <div class="small text-muted mt-1">
                                            Overtime Rs. {{ number_format($payslip->overtime_amount ?? 0, 2) }} /
                                            Advance Rs. {{ number_format($payslip->advance_deduction ?? 0, 2) }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($payslip->remarks)
                            <div class="mt-4 small text-muted"><strong>Remarks:</strong> {{ $payslip->remarks }}</div>
                        @endif

                        <div class="row mt-5 pt-4">
                            <div class="col-6 text-center">
                                <div class="border-top pt-2 small text-muted">Prepared By</div>
                            </div>
                            <div class="col-6 text-center">
                                <div class="border-top pt-2 small text-muted">Received By</div>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($payslip->status !== 'paid')
                    <div class="card border-0 shadow-sm mt-4 print-hide">
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.staff-payslips.mark-paid', $payslip->id) }}" class="row g-3 align-items-end">
                                @csrf
                                @method('PATCH')
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Payment Date</label>
                                    <input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Pay From (Cash/Bank)</label>
                                    <select name="office_account_id" class="form-select">
                                        <option value="">— GL only (no cash book) —</option>
                                        @foreach($officeAccounts ?? [] as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->account_name }} (Rs. {{ number_format($acc->current_balance, 0) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label fw-semibold small">Method</label>
                                    <select name="payment_method" class="form-select">
                                        <option value="cash">Cash</option>
                                        <option value="bank">Bank Transfer</option>
                                        <option value="cheque">Cheque</option>
                                        <option value="online">Online</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label fw-semibold small">Reference</label>
                                    <input type="text" name="transaction_id" class="form-control">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i>Mark Paid</button>
                                </div>
                                <div class="col-12">
                                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Choosing a cash/bank account decrements its balance and writes the office cash-book entry. Either way the salary posts to the General Ledger.</small>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
