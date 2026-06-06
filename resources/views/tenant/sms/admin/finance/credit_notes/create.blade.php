@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-file-minus me-2 text-danger"></i>New Credit Note</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.credit-notes.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row justify-content-center"><div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    @if($invoice)
                    <div class="alert alert-light border mb-3">
                        <strong>Invoice:</strong> {{ $invoice->invoice_no }} &bull;
                        <strong>Student:</strong> {{ $invoice->student?->name }} &bull;
                        <strong>Balance:</strong> Rs. {{ number_format($invoice->balance, 2) }}
                    </div>
                    @endif
                    <form action="{{ route('admin.finance.credit-notes.store') }}" method="POST">
                        @csrf
                        @if(!$invoice)
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Invoice <span class="text-danger">*</span></label>
                            <input type="text" name="fee_invoice_id" class="form-control" placeholder="Invoice ID" required>
                        </div>
                        @else
                        <input type="hidden" name="fee_invoice_id" value="{{ $invoice->id }}">
                        @endif

                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                                <select name="type" class="form-select" required>
                                    <option value="overbilling">Overbilling</option>
                                    <option value="waiver">Waiver</option>
                                    <option value="correction" selected>Correction</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        @if($invoice && $invoice->lines->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label">Apply to Specific Line (optional)</label>
                            <select name="fee_invoice_line_id" class="form-select">
                                <option value="">— Whole Invoice —</option>
                                @foreach($invoice->lines as $l)<option value="{{ $l->id }}">{{ $l->description }} (Rs. {{ number_format($l->net_amount,2) }})</option>@endforeach
                            </select>
                        </div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="alert alert-warning small mb-3"><i class="bi bi-exclamation-triangle me-1"></i>Credit notes are immutable once approved. They require a separate approval step.</div>
                        <button type="submit" class="btn btn-danger w-100"><i class="bi bi-check-circle me-1"></i>Create Credit Note</button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
