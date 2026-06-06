@extends('tenant.sms.layouts.app')
@section('content')
@php
    $statusBadge = [
        'draft' => 'secondary', 'pending_review' => 'warning', 'approved' => 'success',
        'revision_required' => 'danger', 'executed' => 'info',
    ];
@endphp
<div class="app-content-header">
    <div class="container-fluid">

        <div class="row align-items-center mb-4">
            <div class="col-sm-7">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(99,102,241,.1);color:#6366f1;">
                        <i class="bi bi-easel2-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Lesson Plans</h4>
                        <span class="text-muted small">Daily classroom execution plans</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-5 text-end">
                <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-journal-bookmark me-1"></i>Add via a Course Plan unit
                </a>
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        {{-- Proxy / substitute plans for today --}}
        @if($proxyPlans->isNotEmpty())
            <div class="card border-0 shadow-sm mb-4" style="border-left:4px solid #06b6d4!important;">
                <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-person-badge me-2" style="color:#0e7490;"></i>You're covering these classes today (read-only)</h6></div>
                <div class="card-body">
                    @foreach($proxyPlans as $pp)
                        <a href="{{ route('admin.academic.lesson-plans.show', $pp) }}" class="d-flex justify-content-between align-items-center border-bottom py-2 text-decoration-none">
                            <div>
                                <span class="fw-semibold">{{ $pp->unit?->title ?? 'Lesson' }}</span>
                                <span class="text-muted small ms-2">{{ $pp->coursePlan?->subject?->name }} · original teacher: {{ $pp->teacher?->name }}</span>
                            </div>
                            <span class="badge bg-info">P{{ $pp->period_number }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Filters --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body bg-light bg-opacity-50">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Date</label>
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ request('date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['draft','pending_review','approved','revision_required','executed'] as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-sm btn-secondary w-100"><i class="bi bi-funnel me-1"></i>Filter</button></div>
                <div class="col-md-2"><a href="{{ route('admin.academic.lesson-plans.index') }}" class="btn btn-sm btn-outline-secondary w-100">Reset</a></div>
            </form>
        </div></div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Unit</th><th>Subject / Class</th><th class="text-center">Period</th><th>Status</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            @forelse($plans as $lp)
                                <tr>
                                    <td class="fw-semibold">{{ $lp->planned_date?->format('M d, Y') }}</td>
                                    <td><a href="{{ route('admin.academic.lesson-plans.show', $lp) }}" class="fw-semibold text-decoration-none">{{ $lp->unit?->title ?? '—' }}</a></td>
                                    <td class="small">{{ $lp->coursePlan?->subject?->name }}<br><span class="text-muted">{{ $lp->coursePlan?->classModel?->name }}</span></td>
                                    <td class="text-center">{{ $lp->period_number ? 'P'.$lp->period_number : '—' }}</td>
                                    <td><span class="badge bg-{{ $statusBadge[$lp->status] ?? 'secondary' }}">{{ ucwords(str_replace('_',' ',$lp->status)) }}</span></td>
                                    <td class="text-end"><a href="{{ route('admin.academic.lesson-plans.show', $lp) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-easel2 fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No lesson plans yet. Open an approved course plan and add lesson plans to its units.
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($plans->hasPages())
                <div class="card-footer bg-transparent border-top d-flex justify-content-center">{{ $plans->withQueryString()->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
