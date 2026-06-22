@extends('tenant.sms.layouts.app')
@section('content')
<div class="app-content-header">
    <div class="container-fluid">

        <div class="row align-items-center mb-4">
            <div class="col-sm-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(13,148,136,.1);color:#0d9488;">
                        <i class="bi bi-journal-plus"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">New Course Plan</h4>
                        <span class="text-muted small">Pick the class/course, then add units on the next step</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-4 text-end">
                <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        <form method="POST" action="{{ route('admin.academic.course-plans.store') }}">
            @csrf
            <input type="hidden" name="he_mode" id="he_mode" value="{{ old('he_mode', 'k12') }}">
            @if($fromTemplate ?? null)
                <input type="hidden" name="from_template" value="{{ $fromTemplate->id }}">
                <div class="alert alert-info d-flex align-items-center gap-2">
                    <i class="bi bi-files"></i>
                    <span>Seeding units from template <strong>“{{ $fromTemplate->title }}”</strong> ({{ $fromTemplate->units()->count() }} unit(s)). Pick where to apply it below.</span>
                </div>
            @endif

            @if($heEnabled)
                {{-- Mode toggle ─────────────────────────────────────────────── --}}
                <div class="btn-group mb-3" role="group" aria-label="Plan type">
                    <button type="button" class="btn btn-outline-primary" data-mode="k12" id="modeK12Btn">
                        <i class="bi bi-mortarboard me-1"></i>K-12 School
                    </button>
                    <button type="button" class="btn btn-outline-primary" data-mode="higher_ed" id="modeHeBtn">
                        <i class="bi bi-bank me-1"></i>Higher Education
                    </button>
                </div>
            @endif

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2 text-secondary"></i>Plan Details</h6></div>
                <div class="card-body">
                    <div class="row g-3">

                        {{-- ── K-12 anchor ──────────────────────────────────── --}}
                        <div class="col-md-6 cp-k12">
                            <label class="form-label small fw-semibold">Class &amp; Subject <span class="text-danger">*</span></label>
                            <select name="class_subject_id" class="form-select cp-k12-input" required>
                                <option value="">Select Class — Subject</option>
                                @foreach($classSubjects as $cs)
                                    <option value="{{ $cs->id }}" {{ old('class_subject_id') == $cs->id ? 'selected' : '' }}>
                                        {{ $cs->classModel?->name }} — {{ $cs->subject?->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Level track (Pre-School / Primary / Secondary) is auto-detected from the class.</small>
                        </div>

                        {{-- ── Higher-Ed anchor (Program → Semester → Course) ── --}}
                        <div class="col-md-4 cp-he d-none">
                            <label class="form-label small fw-semibold">Program <span class="text-danger">*</span></label>
                            <select name="program_id" id="he_program" class="form-select cp-he-input" disabled>
                                <option value="">Select Program</option>
                                @foreach($hePrograms as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}{{ $p->code ? ' ('.$p->code.')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 cp-he d-none">
                            <label class="form-label small fw-semibold">Semester / Level <span class="text-danger">*</span></label>
                            <select name="program_level_id" id="he_level" class="form-select cp-he-input" disabled>
                                <option value="">Select program first</option>
                            </select>
                        </div>
                        <div class="col-md-4 cp-he d-none">
                            <label class="form-label small fw-semibold">Course (Subject) <span class="text-danger">*</span></label>
                            <select name="subject_id" id="he_subject" class="form-select cp-he-input" disabled>
                                <option value="">Select semester first</option>
                            </select>
                        </div>
                        <div class="col-md-6 cp-he d-none">
                            <label class="form-label small fw-semibold">Batch <span class="text-muted">(optional)</span></label>
                            <select name="batch_id" id="he_batch" class="form-select cp-he-input" disabled>
                                <option value="">All batches of this semester</option>
                            </select>
                        </div>

                        {{-- ── Shared: session ──────────────────────────────── --}}
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Academic Session <span class="text-danger">*</span></label>
                            <select name="academic_session_id" class="form-select" required>
                                @foreach($sessions as $s)
                                    <option value="{{ $s->id }}" {{ old('academic_session_id', $currentSession?->id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Plan Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="cp_title" class="form-control" value="{{ old('title', $fromTemplate?->title) }}" placeholder="e.g. Compulsory Mathematics — Class 10 (2083)" required>
                        </div>

                        {{-- K-12-only planning fields --}}
                        <div class="col-md-6 cp-k12">
                            <label class="form-label small fw-semibold">Total Planned Periods</label>
                            <input type="number" min="1" name="total_planned_periods" class="form-control cp-k12-input" value="{{ old('total_planned_periods') }}" placeholder="auto-summed from units later">
                        </div>
                        <div class="col-md-6 cp-k12">
                            <label class="form-label small fw-semibold">Total Weightage (marks)</label>
                            <input type="number" min="0" max="100" name="total_weightage_marks" class="form-control cp-k12-input" value="{{ old('total_weightage_marks') }}">
                        </div>

                        {{-- HE-only: Course Learning Outcomes --}}
                        <div class="col-12 cp-he d-none">
                            <label class="form-label small fw-semibold">Course Learning Outcomes (CLOs) <span class="text-muted">— one per line, optional</span></label>
                            <textarea name="course_outcomes_raw" class="form-control cp-he-input" rows="4" disabled
                                placeholder="On completion of this course, students will be able to:&#10;Apply core concepts to solve real problems&#10;Analyse and evaluate case studies&#10;…">{{ old('course_outcomes_raw') }}</textarea>
                            <small class="text-muted">Each line becomes CLO1, CLO2, … shown on the course plan.</small>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Description / Overview</label>
                            <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-secondary px-5 fw-semibold"><i class="bi bi-arrow-right me-2"></i>Create &amp; Add Units</button>
            </div>
        </form>

    </div>
</div>
@endsection

@section('script')
<script>
    const HE_PROGRAMS = @json($hePrograms ?? []);

    document.addEventListener('DOMContentLoaded', function () {
        const modeInput = document.getElementById('he_mode');
        const k12Blocks = document.querySelectorAll('.cp-k12');
        const heBlocks  = document.querySelectorAll('.cp-he');
        const k12Inputs = document.querySelectorAll('.cp-k12-input');
        const heInputs  = document.querySelectorAll('.cp-he-input');
        const k12Btn = document.getElementById('modeK12Btn');
        const heBtn  = document.getElementById('modeHeBtn');

        function setMode(mode) {
            const isHe = mode === 'higher_ed';
            modeInput.value = mode;
            k12Blocks.forEach(el => el.classList.toggle('d-none', isHe));
            heBlocks.forEach(el => el.classList.toggle('d-none', ! isHe));
            // Disabled inputs aren't submitted or validated — only the active mode's fields apply.
            k12Inputs.forEach(el => el.disabled = isHe);
            heInputs.forEach(el => el.disabled = ! isHe);
            if (k12Btn && heBtn) {
                k12Btn.classList.toggle('active', ! isHe);
                heBtn.classList.toggle('active', isHe);
            }
        }

        if (k12Btn) k12Btn.addEventListener('click', () => setMode('k12'));
        if (heBtn)  heBtn.addEventListener('click', () => setMode('higher_ed'));

        // ── Higher-Ed cascading selects ──────────────────────────────────────
        const progSel = document.getElementById('he_program');
        const lvlSel   = document.getElementById('he_level');
        const subjSel  = document.getElementById('he_subject');
        const batchSel = document.getElementById('he_batch');
        const titleEl  = document.getElementById('cp_title');

        function findProgram(id) { return (HE_PROGRAMS || []).find(p => String(p.id) === String(id)); }

        if (progSel) {
            progSel.addEventListener('change', function () {
                const prog = findProgram(this.value);
                lvlSel.innerHTML = '<option value="">Select semester</option>';
                subjSel.innerHTML = '<option value="">Select semester first</option>';
                batchSel.innerHTML = '<option value="">All batches of this semester</option>';
                if (prog) {
                    (prog.levels || []).forEach(l => lvlSel.innerHTML += `<option value="${l.id}">${l.label || ('Level ' + l.level_number)}</option>`);
                    (prog.batches || []).forEach(b => batchSel.innerHTML += `<option value="${b.id}">${b.name}</option>`);
                }
            });
        }
        if (lvlSel) {
            lvlSel.addEventListener('change', function () {
                const prog = findProgram(progSel.value);
                const lvl = prog ? (prog.levels || []).find(l => String(l.id) === String(this.value)) : null;
                subjSel.innerHTML = '<option value="">Select course</option>';
                if (lvl) {
                    (lvl.subjects || []).forEach(s => {
                        const ch = s.credit_hour ? ` (${s.credit_hour} cr)` : '';
                        subjSel.innerHTML += `<option value="${s.id}" data-name="${s.name}">${s.name}${ch}</option>`;
                    });
                }
            });
        }
        if (subjSel) {
            subjSel.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                const prog = findProgram(progSel.value);
                const lvlLabel = lvlSel.options[lvlSel.selectedIndex]?.textContent || '';
                if (opt && opt.value && titleEl && ! titleEl.value.trim()) {
                    titleEl.value = `${opt.dataset.name} — ${prog?.name || ''} ${lvlLabel}`.trim();
                }
            });
        }

        // Restore mode on validation error / initial load.
        setMode(modeInput.value || 'k12');
    });
</script>
@endsection
