@extends('tenant.sms.layouts.app')
@section('content')
<div class="app-content-header">
    <div class="container-fluid">

        <div class="row align-items-center mb-4">
            <div class="col-sm-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(13,148,136,.1);color:#0d9488;">
                        <i class="bi bi-speedometer2"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Coordinator Dashboard</h4>
                        <span class="text-muted small">Planned vs actual progress &amp; approval queue</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-4 text-end">
                <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-journal-bookmark me-1"></i>All Course Plans</a>
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        {{-- Filters --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body bg-light bg-opacity-50">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Academic Session</label>
                    <select name="session_id" class="form-select form-select-sm">
                        @foreach($sessions as $s)<option value="{{ $s->id }}" {{ $sessionId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Drill into Class</label>
                    <select name="class_id" class="form-select form-select-sm">
                        <option value="0">— Select a class —</option>
                        @foreach($classes as $c)<option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-sm btn-secondary w-100"><i class="bi bi-funnel me-1"></i>Apply</button></div>
            </form>
        </div></div>

        <div class="row g-4">
            {{-- Subject-wise progress --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-bar-chart-line me-2 text-secondary"></i>Subject Progress {{ $classId ? '' : '(select a class)' }}</h6></div>
                    <div class="card-body">
                        @if($overview->isNotEmpty())
                            @foreach($overview as $row)
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div>
                                            <a href="{{ route('admin.academic.course-plans.show', $row['plan_id']) }}" class="fw-semibold text-decoration-none">{{ $row['subject'] }}</a>
                                            <span class="text-muted small ms-2">{{ $row['teacher'] }}</span>
                                            @if($row['alert'])<span class="badge bg-danger ms-1">Red Alert</span>@endif
                                            @if($row['behind'])<span class="badge bg-warning ms-1">{{ $row['behind'] }} behind</span>@endif
                                        </div>
                                        <span class="small fw-semibold">{{ $row['percentage'] }}%</span>
                                    </div>
                                    <div class="progress" style="height:10px;">
                                        <div class="progress-bar bg-{{ $row['alert'] ? 'danger' : ($row['percentage'] >= 60 ? 'success' : 'warning') }}" style="width: {{ min(100, $row['percentage']) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        @elseif($classId)
                            <p class="text-muted text-center py-4 mb-0">No course plans for this class in the selected session.</p>
                        @else
                            <p class="text-muted text-center py-4 mb-0"><i class="bi bi-arrow-up me-1"></i>Pick a class above to see subject-wise progress.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Approval queue --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-inbox me-2 text-secondary"></i>Pending Approvals</h6>
                        <span class="badge bg-warning text-dark">{{ $pending['course_plans']->count() + $pending['lesson_plans']->count() }}</span>
                    </div>
                    <div class="card-body">
                        @if($pending['course_plans']->isNotEmpty())
                            <div class="small text-uppercase text-muted fw-semibold mb-2">Course Plans</div>
                            @foreach($pending['course_plans'] as $cp)
                                <a href="{{ route('admin.academic.course-plans.show', $cp) }}" class="d-flex justify-content-between align-items-center border-bottom py-2 text-decoration-none">
                                    <div><span class="fw-semibold">{{ $cp->subject?->name }}</span><div class="small text-muted">{{ $cp->classModel?->name }} · {{ $cp->teacher?->name }}</div></div>
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </a>
                            @endforeach
                        @endif
                        @if($pending['lesson_plans']->isNotEmpty())
                            <div class="small text-uppercase text-muted fw-semibold mb-2 mt-3">Lesson Plans</div>
                            @foreach($pending['lesson_plans'] as $lp)
                                <a href="{{ route('admin.academic.lesson-plans.show', $lp) }}" class="d-flex justify-content-between align-items-center border-bottom py-2 text-decoration-none">
                                    <div><span class="fw-semibold">{{ $lp->unit?->title ?? 'Lesson' }}</span><div class="small text-muted">{{ $lp->coursePlan?->subject?->name }} · {{ $lp->teacher?->name }}</div></div>
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </a>
                            @endforeach
                        @endif
                        @if($pending['course_plans']->isEmpty() && $pending['lesson_plans']->isEmpty())
                            <div class="text-center text-success py-4"><i class="bi bi-check-circle fs-1 d-block mb-2"></i>Nothing awaiting review. 🎉</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
