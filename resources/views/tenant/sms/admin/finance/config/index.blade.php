@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-toggles me-2 text-secondary"></i>Fee System Configuration</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.setup.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Setup
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <form action="{{ route('admin.finance.config.update') }}" method="POST">
                @csrf

                {{-- Billing Rules --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-primary bg-opacity-10 border-0">
                        <h6 class="mb-0 fw-semibold text-primary">Billing Rules</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" name="enforce_invoice_first" value="1" class="form-check-input" id="cfgInvoiceFirst"
                                @checked(($configs['enforce_invoice_first'] ?? 'true') === 'true')>
                            <label class="form-check-label" for="cfgInvoiceFirst">
                                <strong>Enforce Invoice-First Payments</strong>
                                <small class="text-muted d-block">Payments can only be collected against a published invoice. Prevents untracked collections.</small>
                            </label>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" name="lock_paid_invoices" value="1" class="form-check-input" id="cfgLockPaid"
                                @checked(($configs['lock_paid_invoices'] ?? 'true') === 'true')>
                            <label class="form-check-label" for="cfgLockPaid">
                                <strong>Lock Paid Invoices</strong>
                                <small class="text-muted d-block">Prevents modifications to invoices once a payment has been recorded against them.</small>
                            </label>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" name="auto_apply_partial_to_oldest" value="1" class="form-check-input" id="cfgAutoPartial"
                                @checked(($configs['auto_apply_partial_to_oldest'] ?? 'true') === 'true')>
                            <label class="form-check-label" for="cfgAutoPartial">
                                <strong>Auto-Apply Partial Payments to Oldest First</strong>
                                <small class="text-muted d-block">If a parent pays less than the full amount, automatically distribute to the oldest unpaid invoice.</small>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Advance & Deposit Rules --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-success bg-opacity-10 border-0">
                        <h6 class="mb-0 fw-semibold text-success">Advance & Deposit Rules</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" name="auto_apply_advance_deposits" value="1" class="form-check-input" id="cfgAutoAdvance"
                                @checked(($configs['auto_apply_advance_deposits'] ?? 'true') === 'true')>
                            <label class="form-check-label" for="cfgAutoAdvance">
                                <strong>Auto-Apply Advance Deposits</strong>
                                <small class="text-muted d-block">When a new invoice is published, automatically deduct from the student's advance deposit balance.</small>
                            </label>
                        </div>

                        <div class="form-check form-switch mb-0">
                            <input type="checkbox" name="allow_advance_overdraft" value="1" class="form-check-input" id="cfgOverdraft"
                                @checked(($configs['allow_advance_overdraft'] ?? 'false') === 'true')>
                            <label class="form-check-label" for="cfgOverdraft">
                                <strong>Allow Advance Overdraft</strong>
                                <small class="text-muted d-block">Allow a student's advance deposit to go negative (not recommended for most schools).</small>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Document Numbering --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-info bg-opacity-10 border-0">
                        <h6 class="mb-0 fw-semibold text-info">Document Number Prefixes</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Invoice Prefix</label>
                                <input type="text" name="invoice_prefix" class="form-control" value="{{ $configs['invoice_prefix'] ?? 'INV' }}" maxlength="10">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Receipt Prefix</label>
                                <input type="text" name="receipt_prefix" class="form-control" value="{{ $configs['receipt_prefix'] ?? 'RCPT' }}" maxlength="10">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Credit Note Prefix</label>
                                <input type="text" name="credit_note_prefix" class="form-control" value="{{ $configs['credit_note_prefix'] ?? 'CN' }}" maxlength="10">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Debit Note Prefix</label>
                                <input type="text" name="debit_note_prefix" class="form-control" value="{{ $configs['debit_note_prefix'] ?? 'DN' }}" maxlength="10">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Save Configuration
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection
