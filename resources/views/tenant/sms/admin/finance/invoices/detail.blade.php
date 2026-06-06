@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-file-earmark-check me-2 text-primary"></i>Invoice {{ $invoice->invoice_no }}</h4>
                </div>
                <div class="col-sm-6 text-sm-end d-flex gap-1 justify-content-end">
                    @if($invoice->isPayable())
                        <a href="{{ route('admin.finance.payments.collect', $invoice) }}" class="btn btn-success btn-sm"><i class="bi bi-cash-coin me-1"></i>Collect Payment</a>
                    @endif
                    <a href="{{ route('admin.finance.invoices.print', $invoice) }}" class="btn btn-outline-dark btn-sm" target="_blank"><i class="bi bi-printer me-1"></i>Print</a>
                    @if(!$invoice->isCancelled() && !$invoice->isPaid())
                        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-x-circle me-1"></i>Cancel</button>
                    @endif
                    <a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <div class="row g-3">
                <div class="col-lg-8">
                    {{-- Invoice Lines --}}
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center border-0 bg-white py-3">
                            <div>
                                <h6 class="mb-0 fw-bold">{{ $invoice->invoice_no }}</h6>
                                <small class="text-muted">{{ $invoice->academicSession?->name }} · {{ $invoice->paymentPeriod?->name }}</small>
                            </div>
                            <div>{!! $invoice->status_badge !!}</div>
                        </div>
                        <div class="card-body p-0">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr><th>Description</th><th>Type</th><th class="text-end">Amount</th><th class="text-end">Discount</th><th class="text-end">Net</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->lines as $line)
                                    <tr>
                                        <td>{{ $line->description }}</td>
                                        <td><span class="badge bg-light text-dark border small">{{ ucfirst($line->line_type) }}</span></td>
                                        <td class="text-end">Rs. {{ number_format($line->unit_amount, 2) }}</td>
                                        <td class="text-end text-danger">@if($line->discount_amount > 0)−Rs. {{ number_format($line->discount_amount, 2) }}@else—@endif</td>
                                        <td class="text-end fw-semibold">Rs. {{ number_format($line->net_amount, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr><td colspan="4" class="text-end fw-semibold">Total Payable:</td><td class="text-end fw-bold text-success">Rs. {{ number_format($invoice->net_amount, 2) }}</td></tr>
                                    <tr><td colspan="4" class="text-end text-success">Amount Paid:</td><td class="text-end text-success">Rs. {{ number_format($invoice->paid_amount, 2) }}</td></tr>
                                    @if($invoice->balance > 0)
                                    <tr><td colspan="4" class="text-end text-danger fw-semibold">Balance Due:</td><td class="text-end fw-bold text-danger">Rs. {{ number_format($invoice->balance, 2) }}</td></tr>
                                    @endif
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Payment History --}}
                    @if($invoice->payments->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-success bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-success">Payment History</h6></div>
                        <div class="card-body p-0">
                            <table class="table mb-0">
                                <thead class="table-light"><tr><th>Receipt #</th><th>Date</th><th>Method</th><th class="text-end">Amount</th><th>Collected By</th><th></th></tr></thead>
                                <tbody>
                                    @foreach($invoice->payments as $p)
                                    <tr>
                                        <td><code>{{ $p->receipt_no }}</code></td>
                                        <td>{{ $p->payment_date->format('Y-m-d') }}</td>
                                        <td>{{ $p->method_label }}</td>
                                        <td class="text-end text-success fw-semibold">Rs. {{ number_format($p->amount, 2) }}</td>
                                        <td>{{ $p->collector?->name ?? '—' }}</td>
                                        <td><a href="{{ route('admin.finance.payments.receipt', $p) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-receipt"></i></a></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Right panel: Student & invoice info --}}
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header bg-primary bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-primary">Student</h6></div>
                        <div class="card-body">
                            <p class="fw-bold mb-1">{{ $invoice->student?->name }}</p>
                            <small class="text-muted d-block">{{ $invoice->student?->admission_number }}</small>
                            <small class="text-muted d-block">{{ $invoice->classModel?->name }}</small>
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-info bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-info">Invoice Info</h6></div>
                        <div class="card-body">
                            <dl class="row mb-0 small">
                                <dt class="col-5 text-muted">Issued</dt><dd class="col-7">{{ $invoice->published_at?->format('Y-m-d') ?? $invoice->created_at->format('Y-m-d') }}</dd>
                                <dt class="col-5 text-muted">Due Date</dt><dd class="col-7 {{ $invoice->is_overdue ? 'text-danger fw-bold' : '' }}">{{ $invoice->due_date?->format('Y-m-d') ?? '—' }}</dd>
                                <dt class="col-5 text-muted">Status</dt><dd class="col-7">{!! $invoice->status_badge !!}</dd>
                                @if($invoice->cancellation_reason)
                                <dt class="col-5 text-muted">Reason</dt><dd class="col-7 text-danger">{{ $invoice->cancellation_reason }}</dd>
                                @endif
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

{{-- Cancel Modal --}}
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.invoices.cancel', $invoice) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title text-danger">Cancel Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p class="text-muted">This will create a reversing journal entry. The invoice will be permanently marked as cancelled.</p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="2" required placeholder="Reason for cancellation..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Back</button>
                    <button type="submit" class="btn btn-danger">Confirm Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
