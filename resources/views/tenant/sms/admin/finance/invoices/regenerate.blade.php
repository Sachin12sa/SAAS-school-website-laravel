@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-arrow-repeat me-2 text-danger"></i>Regenerate / Void Invoices</h4><small class="text-muted">Void draft invoices and optionally regenerate from fee structure</small></div>
        <div class="col-auto"><a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Invoices</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')

        {{-- Stats for current session --}}
        @if($currentSession && $stats->isNotEmpty())
        <div class="row g-2 mb-3">
            @foreach($stats as $status => $row)
            <div class="col-auto"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 px-3 text-center">
                <small class="text-muted d-block">{{ ucfirst($status) }}</small>
                <div class="fw-bold">{{ $row->cnt }} invoices</div>
                <small class="text-muted">Rs. {{ number_format($row->total, 0) }}</small>
            </div></div></div>
            @endforeach
        </div>
        @endif

        <div class="row"><div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-danger bg-opacity-10 border-0">
                    <h6 class="mb-0 fw-semibold text-danger">Void / Regenerate</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.invoices.regenerate.execute') }}" method="POST" onsubmit="return confirm('This will permanently delete selected draft invoices. Continue?')">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Academic Year <span class="text-danger">*</span></label>
                                <select name="session_id" class="form-select" required>
                                    @foreach($sessions as $s)<option value="{{ $s->id }}" @selected($s->id==$currentSession?->id)>{{ $s->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Grade (optional)</label>
                                <select name="class_id" class="form-select">
                                    <option value="">All Grades</option>
                                    @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Action <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="border rounded-2 p-3">
                                        <div class="form-check">
                                            <input type="radio" name="action" value="void_drafts" class="form-check-input" id="act1" checked>
                                            <label class="form-check-label" for="act1">
                                                <strong>Void Drafts Only</strong>
                                                <small class="text-muted d-block">Delete all draft invoices matching the filters. Published/paid invoices are never touched.</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="border rounded-2 p-3" style="border-color:#fca5a5!important">
                                        <div class="form-check">
                                            <input type="radio" name="action" value="void_and_regenerate" class="form-check-input" id="act2">
                                            <label class="form-check-label" for="act2">
                                                <strong>Void & Regenerate</strong>
                                                <small class="text-muted d-block">Delete drafts and create fresh invoices from the current fee structure matrix.</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-danger small mb-3">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>Only draft invoices are affected.</strong> Published, partial, and paid invoices are permanently protected.
                        </div>

                        <button type="submit" class="btn btn-danger w-100 fw-bold">
                            <i class="bi bi-arrow-repeat me-1"></i>Execute
                        </button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
