@extends('tenant.sms.layouts.app')
@php $header_title = 'HE Bulk Level Promotion'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h4 class="mb-1 fw-bold"><i class="bi bi-mortarboard-fill text-primary me-2"></i>HE Bulk Level Promotion</h4>
            <p class="text-muted small mb-0">Advance all students in a semester/level to the next level, or mark them as back/failed.</p>
        </div>
        <a href="{{ route('admin.sms.academic.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Academic Hub
        </a>
    </div>

    <x-alert />

    {{-- ── Filter ── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header border-bottom py-3 fw-semibold">Step 1 — Select Program & Level</div>
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Program</label>
                    <select name="program_id" class="form-select" onchange="this.form.submit()">
                        <option value="">— Select Program —</option>
                        @foreach($programs as $prog)
                            <option value="{{ $prog->id }}" {{ $programId == $prog->id ? 'selected' : '' }}>{{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if($programId)
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Level / Semester</label>
                    <select name="level_id" class="form-select">
                        <option value="">— Select Level —</option>
                        @foreach($levels as $level)
                            <option value="{{ $level->id }}" {{ $levelId == $level->id ? 'selected' : '' }}>
                                {{ $level->name }} (Semester {{ $level->level_number }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Terminal Exam (for auto GPA)</label>
                    <select name="exam_id" class="form-select">
                        <option value="">— None (manual decisions) —</option>
                        @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" {{ $examId == $exam->id ? 'selected' : '' }}>{{ $exam->name }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="program_id" value="{{ $programId }}">
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel-fill me-1"></i>Load Students
                    </button>
                </div>
                @endif
            </form>
        </div>
    </div>

    @if($levelId && $students->isNotEmpty())
    {{-- ── Student table with decisions ── --}}
    <form method="POST" action="{{ route('admin.academic.he-promotion.run') }}">
        @csrf
        <input type="hidden" name="level_id" value="{{ $levelId }}">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between">
                <div class="fw-semibold d-flex align-items-center gap-2">
                    <i class="bi bi-people-fill text-primary"></i>
                    Level: {{ $currentLevel?->name }}
                    <span class="badge bg-primary-subtle text-primary">{{ $students->count() }} students</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" onclick="setAll('promote')" class="btn btn-sm btn-outline-success">✅ All Promote</button>
                    <button type="button" onclick="setAll('failed')" class="btn btn-sm btn-outline-danger">🔴 All Failed</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Student</th>
                                <th>Program / Batch</th>
                                <th class="text-center">Current Status</th>
                                @if($examId)<th class="text-center">Marks Summary</th>@endif
                                <th class="text-center">Decision</th>
                                <th>Back Subjects (if back exam)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $le)
                            @php
                                $student = $le->programEnrollment?->student;
                                $marks   = $marksByStudent->get($student?->id);
                                $totalObtained  = $marks ? $marks->sum(fn($m) => $m->theory_obtained + $m->practical_obtained) : null;
                                $totalFull      = $marks ? $marks->sum(fn($m) => $m->theory_full_marks + $m->practical_full_marks) : null;
                                $pct            = ($totalFull > 0) ? round($totalObtained / $totalFull * 100, 1) : null;
                                $defaultDecision = $le->status === 'back' ? 'back' : ($pct !== null && $pct < 40 ? 'failed' : 'promote');
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $student?->name }} {{ $student?->last_name }}</div>
                                    <div class="text-muted small">{{ $student?->admission_number }}</div>
                                </td>
                                <td class="small text-muted">
                                    {{ $le->programEnrollment?->program?->name ?? '—' }}<br>
                                    {{ $le->programEnrollment?->batch?->name ?? '—' }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $le->status === 'enrolled' ? 'success' : ($le->status === 'back' ? 'warning text-dark' : 'danger') }}">
                                        {{ ucfirst($le->status) }}
                                    </span>
                                </td>
                                @if($examId)
                                <td class="text-center small">
                                    @if($pct !== null)
                                        <span class="fw-bold text-{{ $pct >= 40 ? 'success' : 'danger' }}">{{ $pct }}%</span>
                                        <div class="text-muted">{{ $totalObtained }} / {{ $totalFull }}</div>
                                    @else
                                        <span class="text-muted">No marks</span>
                                    @endif
                                </td>
                                @endif
                                <td class="text-center">
                                    <select name="decisions[{{ $le->id }}]" class="form-select form-select-sm decision-sel" style="min-width:160px;">
                                        <option value="promote"  {{ $defaultDecision === 'promote'  ? 'selected' : '' }}>✅ Promote to next level</option>
                                        <option value="back"     {{ $defaultDecision === 'back'     ? 'selected' : '' }}>⚠️ Back exam (re-sit)</option>
                                        <option value="failed"   {{ $defaultDecision === 'failed'   ? 'selected' : '' }}>🔴 Failed (repeat level)</option>
                                        <option value="skip"                                                             >— Skip (no change) —</option>
                                    </select>
                                </td>
                                <td>
                                    {{-- Subject multi-select, only shown when decision = back --}}
                                    <div class="back-subjects-wrap {{ $defaultDecision !== 'back' ? 'd-none' : '' }}">
                                        @if($le->subjectEnrollments)
                                        @foreach($le->subjectEnrollments as $sub)
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox"
                                                    name="back_subjects[{{ $le->id }}][]"
                                                    value="{{ $sub->subject_id }}"
                                                    {{ $sub->enrollment_type === 'back' ? 'checked' : '' }}>
                                                <label class="form-check-label small">{{ $sub->subject?->name ?? 'Sub #'.$sub->subject_id }}</label>
                                            </div>
                                        @endforeach
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="text-muted small">
                    <i class="bi bi-info-circle me-1"></i>
                    "Promote" advances student to the next level. If it's the final level, they graduate.
                    "Back exam" keeps the student at this level but creates re-sit subject enrollments.
                    "Failed" repeats the entire level.
                </div>
                <button type="submit" class="btn btn-primary px-5 fw-semibold"
                    onclick="return confirm('Run bulk level promotion for {{ $students->count() }} students?')">
                    <i class="bi bi-arrow-up-circle-fill me-2"></i>Run Promotion
                </button>
            </div>
        </div>
    </form>

    @elseif($levelId)
    <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No enrolled students found for this level.</div>
    @elseif($programId)
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Select a Level above to continue.</div>
    @endif

</div>
@endsection

@push('scripts')
<script>
function setAll(val) {
    document.querySelectorAll('.decision-sel').forEach(sel => {
        sel.value = val;
        sel.dispatchEvent(new Event('change'));
    });
}

document.addEventListener('change', function(e) {
    if (e.target.matches('.decision-sel')) {
        const row  = e.target.closest('tr');
        const wrap = row?.querySelector('.back-subjects-wrap');
        if (wrap) wrap.classList.toggle('d-none', e.target.value !== 'back');
    }
});
</script>
@endpush
