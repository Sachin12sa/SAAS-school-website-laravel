@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-upload me-2 text-info"></i>Import Opening Balances from CSV</h4></div>
                <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.opening-balances.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
            </div>
        </div>
    </div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row justify-content-center"><div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-info bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-info">Upload CSV</h6></div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.opening-balances.import-csv') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Academic Session <span class="text-danger">*</span></label>
                            <select name="academic_session_id" class="form-select" required>
                                <option value="">— Select Session —</option>
                                @foreach($sessions as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">CSV File <span class="text-danger">*</span></label>
                            <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                        </div>
                        <button type="submit" class="btn btn-info text-white w-100"><i class="bi bi-cloud-upload me-1"></i>Import</button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-light border-0"><h6 class="mb-0 fw-semibold">CSV Format Guide</h6></div>
                <div class="card-body">
                    <p class="text-muted small mb-2">The CSV file must have these columns in order:</p>
                    <table class="table table-sm table-bordered mb-3">
                        <thead class="table-light"><tr><th>#</th><th>Column</th><th>Required</th><th>Example</th></tr></thead>
                        <tbody>
                            <tr><td>1</td><td>student_id</td><td><span class="badge bg-danger">Yes</span></td><td>42</td></tr>
                            <tr><td>2</td><td>opening_debit</td><td><span class="badge bg-danger">Yes</span></td><td>5000.00</td></tr>
                            <tr><td>3</td><td>opening_credit</td><td><span class="badge bg-secondary">Optional</span></td><td>0</td></tr>
                            <tr><td>4</td><td>description</td><td><span class="badge bg-secondary">Optional</span></td><td>Carried from 2081-82</td></tr>
                        </tbody>
                    </table>
                    <div class="alert alert-warning small mb-0">
                        <strong>First row is treated as header and skipped.</strong>
                        Use student IDs from your student list. Leave credit as 0 if not applicable.
                    </div>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
