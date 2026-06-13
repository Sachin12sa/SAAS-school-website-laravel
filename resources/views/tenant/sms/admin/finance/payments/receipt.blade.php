@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-receipt me-2 text-success"></i>Receipt {{ $payment->receipt_no }}</h4>
                </div>
                <div class="col-sm-6 text-sm-end d-flex gap-1 justify-content-end">
                    <a href="{{ route('admin.finance.payments.receipt.print', $payment) }}" class="btn btn-success btn-sm" target="_blank"><i class="bi bi-printer me-1"></i>Print Receipt</a>
                    <a href="{{ route('admin.finance.invoices.show', $invoice) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-text me-1"></i>View Invoice</a>
                    <a href="{{ route('admin.finance.payments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>All Payments</a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body p-4">
                            {{-- School Header --}}
                            <div class="text-center mb-4">
                                <h4 class="fw-bold text-primary mb-0">{{ $school_name }}</h4>
                                @if($school_address)<p class="text-muted small mb-0">{{ $school_address }}</p>@endif
                                <p class="text-muted small">OFFICIAL PAYMENT RECEIPT</p>
                            </div>

                            <hr class="border-primary border-2">

                            <div class="row mb-3">
                                <div class="col-6">
                                    <small class="text-muted d-block">Receipt No.</small>
                                    <code class="fw-bold fs-6">{{ $payment->receipt_no }}</code>
                                </div>
                                <div class="col-6 text-end">
                                    <small class="text-muted d-block">Date</small>
                                    <strong>{{ bs_date($payment->payment_date, 'd M Y') }}</strong>
                                </div>
                            </div>

                            <div class="bg-light rounded-2 p-3 mb-3">
                                <div class="row">
                                    <div class="col-7">
                                        <small class="text-muted d-block">Received From</small>
                                        <strong>{{ $student->name }}</strong>
                                        @if($student->admission_number)<small class="text-muted d-block">Adm: {{ $student->admission_number }}</small>@endif
                                    </div>
                                    <div class="col-5 text-end">
                                        <small class="text-muted d-block">Invoice Ref.</small>
                                        <code>{{ $invoice->invoice_no }}</code>
                                    </div>
                                </div>
                            </div>

                            {{-- Allocation Lines --}}
                            <table class="table table-sm mb-3">
                                <thead class="table-light"><tr><th>Fee Description</th><th class="text-end">Paid</th></tr></thead>
                                <tbody>
                                    @foreach($allocations as $alloc)
                                    <tr>
                                        <td>{{ $alloc->invoiceLine?->description ?? 'Fee' }}</td>
                                        <td class="text-end">Rs. {{ number_format($alloc->allocated_amount, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold"><td>Total Amount Received</td><td class="text-end text-success">Rs. {{ number_format($payment->amount, 2) }}</td></tr>
                                </tfoot>
                            </table>

                            <div class="row mb-3">
                                <div class="col-6">
                                    <small class="text-muted">Payment Method</small>
                                    <div class="fw-semibold">{{ $payment->method_label }}</div>
                                    @if($payment->transaction_reference)<small class="text-muted">Ref: {{ $payment->transaction_reference }}</small>@endif
                                </div>
                                <div class="col-6 text-end">
                                    <small class="text-muted">Invoice Balance After</small>
                                    <div class="fw-semibold {{ $invoice->balance > 0 ? 'text-danger' : 'text-success' }}">
                                        Rs. {{ number_format($invoice->balance, 2) }}
                                        @if($invoice->isPaid()) <span class="badge bg-success">PAID IN FULL</span>@endif
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between align-items-end mt-3">
                                <small class="text-muted">Collected by: {{ $payment->collector?->name ?? 'System' }}</small>
                                <div class="text-end">
                                    <small class="text-muted d-block">Authorised Signature</small>
                                    <div style="border-top: 1px solid #ccc; width: 140px; margin-top: 40px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
