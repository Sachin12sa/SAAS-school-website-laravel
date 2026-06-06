@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-lightning-fill me-2 text-warning"></i>Quick Invoice</h4><small class="text-muted">Generate an invoice for one student instantly</small></div>
        <div class="col-auto"><a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Invoices</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')

        <div class="row justify-content-center"><div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-warning bg-opacity-10 border-0">
                    <h6 class="mb-0 fw-semibold text-warning">Create Invoice</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.invoices.quick.generate') }}" method="POST">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-7">
                                <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                                <select name="student_id" class="form-select" required>
                                    <option value="">— Search Student —</option>
                                    @foreach(\App\Models\User::where('user_type',3)->where('is_delete',0)->orderBy('name')->get() as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }} {{ $s->admission_number ? "({$s->admission_number})" : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Academic Session</label>
                                <select name="session_id" class="form-select">
                                    @foreach($sessions as $s)<option value="{{ $s->id }}" @selected($s->id==$sessionId)>{{ $s->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Fee Types <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                @foreach($feeTypes as $ft)
                                <div class="col-md-6">
                                    <div class="border rounded-2 p-2 d-flex align-items-center gap-2">
                                        <input type="checkbox" name="fee_type_ids[]" value="{{ $ft->id }}" class="form-check-input fee-cb" data-id="{{ $ft->id }}" data-amt="{{ $ft->amount }}">
                                        <label class="form-check-label flex-grow-1 small fw-semibold">{{ $ft->name }}</label>
                                        <input type="number" name="amounts[{{ $ft->id }}]" class="form-control form-control-sm amt-input" style="width:90px;text-align:right" value="{{ $ft->amount }}" step="0.01" min="0" placeholder="{{ $ft->amount }}">
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Due Date</label>
                            <input type="date" name="due_date" class="form-control">
                        </div>

                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="publish_now" value="1" class="form-check-input" id="publishNow">
                                <label class="form-check-label" for="publishNow">
                                    <strong>Publish immediately</strong>
                                    <small class="text-muted d-block">Skip draft — publish and enable payment collection right away</small>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning text-dark w-100 fw-bold">
                            <i class="bi bi-lightning-fill me-1"></i>Generate Invoice
                        </button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
