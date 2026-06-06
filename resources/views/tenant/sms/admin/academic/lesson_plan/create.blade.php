@extends('tenant.sms.layouts.app')
@section('content')
@php use App\Models\Academic\LessonPlan; @endphp
<div class="app-content-header">
    <div class="container-fluid">

        <div class="row align-items-center mb-4">
            <div class="col-sm-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(99,102,241,.1);color:#6366f1;">
                        <i class="bi bi-easel2"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">New Lesson Plan</h4>
                        <span class="text-muted small">Unit: <strong>{{ $unit->title }}</strong> · {{ $unit->coursePlan?->subject?->name }} · {{ $unit->coursePlan?->classModel?->name }}</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-4 text-end">
                <a href="{{ route('admin.academic.course-plans.show', $unit->coursePlan) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Plan</a>
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        <form method="POST" action="{{ route('admin.academic.lesson-plans.store', $unit) }}" id="lessonForm">
            @csrf

            {{-- Schedule --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-calendar3 me-2 text-secondary"></i>Schedule</h6></div>
                <div class="card-body"><div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Planned Date <span class="text-danger">*</span></label>
                        <input type="date" name="planned_date" class="form-control" value="{{ old('planned_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Period Number</label>
                        <input type="number" min="1" max="12" name="period_number" class="form-control" value="{{ old('period_number', 1) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Duration (min)</label>
                        <input type="number" min="20" max="180" name="duration_minutes" class="form-control" value="{{ old('duration_minutes', 45) }}">
                    </div>
                </div></div>
            </div>

            {{-- 5E Model --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-list-check me-2 text-secondary"></i>5E Lesson Structure</h6></div>
                <div class="card-body">

                    {{-- 1. Objectives --}}
                    <label class="form-label small fw-semibold"><span class="badge bg-primary me-1">1</span>Learning Objectives <span class="text-muted">(Bloom's verb + objective)</span></label>
                    <div id="objRows">
                        @for($i = 0; $i < 3; $i++)
                            <div class="row g-2 mb-2 obj-row">
                                <div class="col-md-3">
                                    <select name="learning_objectives[{{ $i }}][verb]" class="form-select form-select-sm">
                                        <option value="">— verb —</option>
                                        @foreach(LessonPlan::BLOOMS_VERBS as $level => $verbs)
                                            <optgroup label="{{ ucfirst($level) }}">
                                                @foreach($verbs as $v)<option value="{{ $v }}">{{ ucfirst($v) }}</option>@endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-9">
                                    <input type="text" name="learning_objectives[{{ $i }}][objective]" class="form-control form-control-sm" placeholder="Students will be able to…">
                                </div>
                            </div>
                        @endfor
                    </div>

                    {{-- 2. Materials --}}
                    <div class="mt-3">
                        <label class="form-label small fw-semibold"><span class="badge bg-secondary me-1">2</span>Instructional Materials <small class="text-muted">(comma-separated)</small></label>
                        <input type="text" data-array="instructional_materials" class="form-control form-control-sm" placeholder="flashcards, projector slides, lab tools">
                    </div>

                    {{-- 3. Hook --}}
                    <div class="row g-2 mt-3">
                        <div class="col-md-9">
                            <label class="form-label small fw-semibold"><span class="badge bg-info me-1">3</span>Hook / Minds-On</label>
                            <textarea name="hook_activity" class="form-control" rows="2" placeholder="Opening question or activity to grab attention">{{ old('hook_activity') }}</textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Minutes</label>
                            <input type="number" min="1" max="20" name="hook_duration_minutes" class="form-control" value="5">
                        </div>
                    </div>

                    {{-- 4. Teaching steps --}}
                    <div class="mt-3">
                        <label class="form-label small fw-semibold"><span class="badge bg-warning me-1">4</span>Teaching Methodology <span class="text-muted">(step-by-step)</span></label>
                        <div id="stepRows">
                            @for($i = 0; $i < 3; $i++)
                                <div class="row g-2 mb-2 step-row">
                                    <input type="hidden" name="teaching_steps[{{ $i }}][step]" value="{{ $i + 1 }}">
                                    <div class="col-md-3">
                                        <select name="teaching_steps[{{ $i }}][method]" class="form-select form-select-sm">
                                            <option value="">— method —</option>
                                            @foreach(['lecture','group discussion','demonstration','experiment','practice','q&a'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-7">
                                        <input type="text" name="teaching_steps[{{ $i }}][description]" class="form-control form-control-sm" placeholder="What the teacher does in this step">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" min="1" name="teaching_steps[{{ $i }}][duration]" class="form-control form-control-sm" placeholder="min">
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    {{-- 5. Assessment --}}
                    <div class="row g-2 mt-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><span class="badge bg-success me-1">5</span>Assessment / Exit Ticket</label>
                            <textarea name="assessment_description" class="form-control" rows="2" placeholder="Quick quiz, question or classwork to verify understanding">{{ old('assessment_description') }}</textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Type</label>
                            <select name="assessment_type" class="form-select">
                                @foreach(['classwork','quiz','oral','practical','worksheet'] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Minutes</label>
                            <input type="number" min="1" max="30" name="assessment_duration_minutes" class="form-control" value="10">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="{{ route('admin.academic.course-plans.show', $unit->coursePlan) }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-secondary px-5 fw-semibold"><i class="bi bi-save me-2"></i>Save Lesson Plan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('lessonForm')?.addEventListener('submit', function () {
    // comma fields → field[]
    this.querySelectorAll('[data-array]').forEach(function (input) {
        var field = input.getAttribute('data-array');
        input.removeAttribute('name');
        (input.value || '').split(',').map(s => s.trim()).filter(Boolean).forEach(function (val) {
            var h = document.createElement('input');
            h.type = 'hidden'; h.name = field + '[]'; h.value = val;
            input.parentNode.appendChild(h);
        });
    });
    // strip empty objective / step rows
    this.querySelectorAll('.obj-row').forEach(function (row) {
        var obj = row.querySelector('input[type=text]');
        if (!obj || !obj.value.trim()) row.querySelectorAll('select,input').forEach(el => el.removeAttribute('name'));
    });
    this.querySelectorAll('.step-row').forEach(function (row) {
        var desc = row.querySelector('input[type=text]');
        if (!desc || !desc.value.trim()) row.querySelectorAll('select,input').forEach(el => el.removeAttribute('name'));
    });
});
</script>
@endsection
