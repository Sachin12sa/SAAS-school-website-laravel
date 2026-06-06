@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-plus-square-fill me-2 text-info"></i>Miscellaneous Fee</h4><small class="text-muted">Add a one-off fee to all students in selected grades</small></div>
        <div class="col-auto"><a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Invoices</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row"><div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-info bg-opacity-10 border-0 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-info">Create Miscellaneous Fee</h6>
                    <a href="{{ route('admin.finance.reports.receipt-ledger') }}" class="btn btn-outline-info btn-sm">View Report</a>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.invoices.miscellaneous.create') }}" method="POST">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Academic Year</label>
                                <select name="session_id" class="form-select">
                                    @foreach($sessions as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Grades <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                @foreach($classes as $c)
                                <div class="col-md-3 col-6">
                                    <div class="form-check border rounded-2 p-2">
                                        <input type="checkbox" name="class_ids[]" value="{{ $c->id }}" class="form-check-input" id="cls{{ $c->id }}">
                                        <label class="form-check-label fw-semibold small" for="cls{{ $c->id }}">{{ $c->name }}</label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="mt-1">
                                <button type="button" onclick="document.querySelectorAll('[name=\'class_ids[]\']').forEach(c=>c.checked=true)" class="btn btn-link btn-sm p-0">Select All</button> &nbsp;
                                <button type="button" onclick="document.querySelectorAll('[name=\'class_ids[]\']').forEach(c=>c.checked=false)" class="btn btn-link btn-sm p-0 text-secondary">Clear</button>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                                <input type="text" name="description" class="form-control" placeholder="e.g. Annual Sports Day Fee, Science Fair" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Link to Fee Type (optional)</label>
                                <select name="fee_type_id" class="form-select">
                                    <option value="">— None (custom) —</option>
                                    @foreach($feeTypes as $ft)<option value="{{ $ft->id }}">{{ $ft->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Due Date</label>
                                <input type="date" name="due_date" class="form-control">
                            </div>
                        </div>

                        <div class="alert alert-light border small mb-3">
                            <i class="bi bi-info-circle me-1 text-primary"></i>
                            This fee will be added to each student's <strong>existing draft invoice</strong> (or a new draft is created). Go to Invoices to review and publish.
                        </div>

                        <button type="submit" class="btn btn-info text-white w-100 fw-bold">
                            <i class="bi bi-plus-circle me-1"></i>Create Miscellaneous Fee
                        </button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
