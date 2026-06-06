@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-file-plus me-2 text-warning"></i>New Debit Note</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.debit-notes.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row justify-content-center"><div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    @if($invoice)<div class="alert alert-light border mb-3"><strong>Invoice:</strong> {{ $invoice->invoice_no }} &bull; <strong>Student:</strong> {{ $invoice->student?->name }}</div>@endif
                    <form action="{{ route('admin.finance.debit-notes.store') }}" method="POST">
                        @csrf
                        @if(!$invoice)
                        <div class="mb-3"><label class="form-label fw-semibold">Invoice ID <span class="text-danger">*</span></label><input type="number" name="fee_invoice_id" class="form-control" required></div>
                        @else
                        <input type="hidden" name="fee_invoice_id" value="{{ $invoice->id }}">
                        @endif
                        <div class="row mb-3">
                            <div class="col-6"><label class="form-label fw-semibold">Amount (Rs.) <span class="text-danger">*</span></label><input type="number" name="amount" class="form-control" step="0.01" min="0.01" required></div>
                            <div class="col-6"><label class="form-label">Fee Type (optional)</label><select name="fee_type_id" class="form-select"><option value="">— Custom —</option>@foreach($feeTypes as $ft)<option value="{{ $ft->id }}">{{ $ft->name }}</option>@endforeach</select></div>
                        </div>
                        <div class="mb-3"><label class="form-label fw-semibold">Description <span class="text-danger">*</span></label><input type="text" name="description" class="form-control" placeholder="e.g. Late submission fine" required></div>
                        <div class="mb-4"><label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
                        <div class="alert alert-info small mb-3"><i class="bi bi-info-circle me-1"></i>Debit notes add to the invoice balance. Requires approval before being applied.</div>
                        <button type="submit" class="btn btn-warning text-dark w-100"><i class="bi bi-check-circle me-1"></i>Create Debit Note</button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
