@extends('tenant.sms.layouts.app')
@section('content')
@php
    use App\Models\Academic\CoursePlan;
    $statusBadge = fn($s) => [
        CoursePlan::STATUS_DRAFT => 'secondary',
        CoursePlan::STATUS_PENDING_REVIEW => 'warning',
        CoursePlan::STATUS_APPROVED => 'success',
        CoursePlan::STATUS_REVISION => 'danger',
    ][$s] ?? 'secondary';
    $trackLabel = fn($t) => ['preschool' => 'Pre-School', 'primary' => 'Primary', 'academic' => 'Secondary+', 'higher_ed' => 'University'][$t] ?? ucfirst($t);
@endphp

<div class="app-content-header">
    <div class="container-fluid">

        <div class="row align-items-center mb-4">
            <div class="col-sm-6">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-teal bg-opacity-10 text-teal d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(13,148,136,.1)!important;color:#0d9488;">
                        <i class="bi bi-journal-bookmark-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Course Plans</h4>
                        <span class="text-muted small">Yearly syllabus roadmaps by class &amp; subject</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 text-end d-flex justify-content-end gap-2 flex-wrap">
                @if($showTemplates ?? false)
                    <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Back to Plans
                    </a>
                @else
                    <a href="{{ route('admin.academic.course-plans.coordinator') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-speedometer2 me-1"></i>Coordinator Dashboard
                    </a>
                    <a href="{{ route('admin.academic.course-plans.index', ['templates' => 1]) }}" class="btn btn-outline-warning">
                        <i class="bi bi-star me-1"></i>Templates @if(($templateCount ?? 0) > 0)<span class="badge bg-warning text-dark">{{ $templateCount }}</span>@endif
                    </a>
                    <a href="{{ route('admin.academic.course-plans.create') }}" class="btn btn-secondary px-4 shadow-sm fw-semibold">
                        <i class="bi bi-plus-circle-fill me-2"></i>New Course Plan
                    </a>
                @endif
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body bg-light bg-opacity-50">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Academic Session</label>
                        <select name="session_id" class="form-select form-select-sm">
                            @foreach($sessions as $s)
                                <option value="{{ $s->id }}" {{ $sessionId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Class</label>
                        <select name="class_id" class="form-select form-select-sm">
                            <option value="">All Classes</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-sm btn-secondary w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Track</th>
                                <th>Teacher</th>
                                <th class="text-center">Progress</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($plans as $plan)
                                <tr>
                                    <td>{{ $plan->id }}</td>
                                    <td>
                                        <a href="{{ route('admin.academic.course-plans.show', $plan) }}" class="fw-semibold text-decoration-none">
                                            {{ $plan->title }}
                                        </a>
                                    </td>
                                    <td>{{ $plan->contextLabel() }}</td>
                                    <td>{{ $plan->subject?->name ?? '—' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $trackLabel($plan->level_track) }}</span></td>
                                    <td class="small">{{ $plan->teacher?->name ?? '—' }}</td>
                                    <td style="min-width:120px;">
                                        @php $pct = $plan->executionPercentage(); @endphp
                                        <div class="progress" style="height:6px;">
                                            <div class="progress-bar bg-{{ $pct >= 75 ? 'success' : ($pct > 0 ? 'info' : 'secondary') }}" style="width: {{ min(100, $pct) }}%"></div>
                                        </div>
                                        <small class="text-muted">{{ $pct }}%</small>
                                    </td>
                                    <td><span class="badge bg-{{ $statusBadge($plan->status) }}">{{ ucwords(str_replace('_', ' ', $plan->status)) }}</span></td>
                                    <td class="text-end">
                                        @if($showTemplates ?? false)
                                            <a href="{{ route('admin.academic.course-plans.create', ['from_template' => $plan->id]) }}" class="btn btn-sm btn-outline-primary" title="Build a new plan from this template"><i class="bi bi-files me-1"></i>Use</a>
                                        @endif
                                        <a href="{{ route('admin.academic.course-plans.show', $plan) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        <i class="bi bi-journal-bookmark fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                        @if($showTemplates ?? false)
                                            No department templates yet. Open any plan and click <strong>Save as Template</strong> to share it.
                                        @else
                                            No course plans for this session. <a href="{{ route('admin.academic.course-plans.create') }}">Create one</a>.
                                        @endif
                                    </td>
                                </tr>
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
