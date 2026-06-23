@extends('tenant.sms.layouts.app')
@php $header_title = 'Add New Exam'; @endphp

@section('style')
@include('tenant.sms.admin.examination.exam._exam_builder_css')
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:46px;height:46px;font-size:1.4rem;background:rgba(111,66,193,.1);color:#6f42c1;">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold">Create New Exam</h4>
                        <a href="{{ url('admin/examination/exam/list') }}" class="text-muted small text-decoration-none">
                            <i class="bi bi-arrow-left me-1"></i>Back to Exam List
                        </a>
                    </div>
                </div>
                <span class="badge bg-purple bg-opacity-10 text-purple px-3 py-2"
                    style="background:rgba(111,66,193,.12);color:#6f42c1;">
                    Advanced Exam Builder
                </span>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            <form method="POST" action="{{ url('admin/examination/exam/add') }}" id="examForm">
                @csrf

                {{-- Hidden fields driven by JS ─────────────────────────────── --}}
                <input type="hidden" name="exam_category"  id="hiddenCategory"  value="{{ old('exam_category','terminal') }}">
                <input type="hidden" name="grading_system" id="hiddenGrading"   value="{{ old('grading_system', \App\Models\ExamModel::defaultGradingSystem()) }}">
                <input type="hidden" name="scope_type"     id="hiddenScope"     value="{{ old('scope_type','k12') }}">

                @if ($errors->any())
                    <div class="alert alert-danger d-flex gap-2 align-items-start">
                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                        <div>
                            <div class="fw-semibold mb-1">The exam couldn't be saved — please fix:</div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li class="small">{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <div class="row g-3">
                    {{-- LEFT column ─────────────────────────────────────────── --}}
                    <div class="col-xl-8">

                        {{-- ① Exam Type ─────────────────────────────────────── --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-grid-3x3-gap-fill"></i> Exam Type
                            </div>
                            <div class="exam-type-grid" id="typeGrid">
                                @php
                                $types = [
                                    ['terminal',            'bi-clipboard-check-fill', 'Terminal / Period',      'First Term, Mid-Term, Final'],
                                    ['combined',            'bi-diagram-3-fill',       'Combined (Weighted)',     'Weighted average of other exams'],
                                    ['semester',            'bi-calendar2-week-fill',  'Semester Final',          'University semester end exam'],
                                    ['practical',           'bi-eyedropper',           'Practical / Lab',         'Lab, field or skill assessment'],
                                    ['internal_assessment', 'bi-journal-check',        'Internal Assessment',     'IA, assignments, projects'],
                                    ['evaluation',          'bi-bar-chart-steps',      'General Evaluation',      'Surprise tests, class quizzes'],
                                    ['selective',           'bi-funnel-fill',          'Selective / Entrance',    'Entrance & selection exams'],
                                    ['back',                'bi-arrow-counterclockwise','Back Exam (Re-sit)',      'HE supplementary / back exam'],
                                ];
                                $selCat = old('exam_category', 'terminal');
                                @endphp
                                @foreach($types as [$val,$icon,$label,$desc])
                                <div class="exam-type-card {{ $selCat === $val ? 'selected' : '' }}"
                                     data-val="{{ $val }}" onclick="selectType('{{ $val }}')">
                                    <i class="bi {{ $icon }} exam-type-icon"></i>
                                    <span class="exam-type-label">{{ $label }}</span>
                                    <span class="exam-type-desc">{{ $desc }}</span>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- ② Grading System ──────────────────────────────── --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-award-fill"></i> Grading System
                            </div>
                            <div class="grading-pills" id="gradingPills">
                                @php
                                $gradingSystems = [
                                    ['neb_marks_grade', 'bi-patch-check-fill',  'NEB Marks + Grade',   '#6f42c1'],
                                    ['neb_marks',       'bi-123',               'NEB Marks Only',      '#0d6efd'],
                                    ['neb_gpa',         'bi-graph-up-arrow',    'NEB GPA',             '#198754'],
                                    ['percentage',      'bi-percent',           'Percentage',          '#fd7e14'],
                                    ['gpa',             'bi-star-fill',         'University GPA (4.0)','#dc3545'],
                                    ['custom',          'bi-sliders',           'Custom / Manual',     '#6c757d'],
                                ];
                                $selGs = old('grading_system', \App\Models\ExamModel::defaultGradingSystem());
                                @endphp
                                @foreach($gradingSystems as [$val,$icon,$label,$color])
                                <div class="grading-pill {{ $selGs === $val ? 'selected' : '' }}"
                                     data-val="{{ $val }}" onclick="selectGrading('{{ $val }}')">
                                    <i class="bi {{ $icon }}" style="color:{{ $color }}"></i>
                                    {{ $label }}
                                </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- ③ Scope ───────────────────────────────────────── --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-buildings-fill"></i> Applicable To
                            </div>
                            <div class="scope-pills" id="scopePills">
                                @php $selScope = old('scope_type','k12'); @endphp
                                <div class="scope-pill {{ $selScope==='k12' ? 'selected' : '' }}" data-val="k12" onclick="selectScope('k12')">
                                    <i class="bi bi-building me-1"></i> K-12 School
                                </div>
                                <div class="scope-pill {{ $selScope==='higher_ed' ? 'selected' : '' }}" data-val="higher_ed" onclick="selectScope('higher_ed')">
                                    <i class="bi bi-mortarboard-fill me-1"></i> Higher Education
                                </div>
                                <div class="scope-pill {{ $selScope==='both' ? 'selected' : '' }}" data-val="both" onclick="selectScope('both')">
                                    <i class="bi bi-layers-fill me-1"></i> Both
                                </div>
                            </div>
                        </div>

                        {{-- ④ Combined Exam Weightage Builder ────────────── --}}
                        <div class="exam-section" id="combinedSection" style="{{ old('exam_category') === 'combined' ? '' : 'display:none;' }}">
                            <div class="exam-section-title">
                                <i class="bi bi-diagram-3-fill"></i> Weightage Configuration
                                <span class="text-muted fw-normal ms-auto" style="font-size:.7rem;text-transform:none;letter-spacing:0;">
                                    Percentages must total 100%
                                </span>
                            </div>
                            <div class="weightage-builder visible" id="weightageBuilder">
                                <div id="weightageRows">
                                    {{-- dynamic rows --}}
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary mt-1" onclick="addWeightageRow()">
                                    <i class="bi bi-plus-circle me-1"></i>Add Component Exam
                                </button>
                                <div class="wt-total" id="wtTotal">Total: <span id="wtSum">0</span>%</div>
                            </div>
                        </div>

                    </div>

                    {{-- RIGHT column ─────────────────────────────────────── --}}
                    <div class="col-xl-4">

                        {{-- Basic Info ──────────────────────────────────── --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-info-circle-fill"></i> Basic Information
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Exam Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name') }}" required
                                    placeholder="e.g. First Terminal 2082, BBS Sem 1 Final…"
                                    class="form-control @error('name') is-invalid @enderror">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Term</label>
                                <select name="exam_term_id" class="form-select">
                                    <option value="">— None —</option>
                                    @foreach($terms as $term)
                                        <option value="{{ $term->id }}" @selected(old('exam_term_id') == $term->id)>{{ $term->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Mark Distribution
                                    <span class="text-muted fw-normal">— applies to every subject in this exam</span>
                                </label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small mb-1" style="color:#2563eb;"><i class="bi bi-book me-1"></i>Theory · Full</label>
                                        <input type="number" min="0" max="500" step="1" name="theory_full_marks" class="form-control"
                                            value="{{ old('theory_full_marks', 75) }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small mb-1" style="color:#2563eb;">Theory · Pass</label>
                                        <input type="number" min="0" max="500" step="0.01" name="theory_pass_marks" class="form-control"
                                            value="{{ old('theory_pass_marks', 26.25) }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small mb-1" style="color:#d97706;"><i class="bi bi-eyedropper me-1"></i>Internal / Practical · Full</label>
                                        <input type="number" min="0" max="500" step="1" name="practical_full_marks" class="form-control"
                                            value="{{ old('practical_full_marks', 25) }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small mb-1" style="color:#d97706;">Internal / Practical · Pass</label>
                                        <input type="number" min="0" max="500" step="0.01" name="practical_pass_marks" class="form-control"
                                            value="{{ old('practical_pass_marks', 10) }}">
                                    </div>
                                </div>
                                <div class="form-text">
                                    This Theory / Internal split drives the <strong>Marks Register</strong> &amp;
                                    <strong>Grade Sheet</strong> for <strong>every subject</strong> in this exam.
                                    Default is Theory 75 / Internal 25.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Grade Scale</label>
                                <select name="grade_scale_id" class="form-select">
                                    <option value="">— Use tenant default scale —</option>
                                    @foreach (($gradeScales ?? collect()) as $gs)
                                        <option value="{{ $gs->id }}" @selected((string) old('grade_scale_id') === (string) $gs->id)>
                                            {{ $gs->name }}@if($gs->is_default) (default)@endif
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">
                                    Which letter-grade scale this exam uses. Manage scales under
                                    <a href="{{ url('admin/examination/marks_grade/list') }}">Marks Grades</a>.
                                </div>
                            </div>

                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch"
                                    name="is_publish" value="1" id="switchPublish" @checked(old('is_publish'))>
                                <label class="form-check-label fw-semibold small" for="switchPublish">
                                    Publish immediately
                                </label>
                            </div>
                        </div>

                        {{-- Dates ──────────────────────────────────────── --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-calendar3-fill"></i> Exam Dates
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Exam Start Date</label>
                                <input type="date" name="start_date" value="{{ old('start_date') }}" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Exam End Date</label>
                                <input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control">
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold small">Result Publish Date</label>
                                <input type="date" name="result_date" value="{{ old('result_date') }}" class="form-control">
                            </div>
                        </div>

                        {{-- Notes ──────────────────────────────────────── --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-chat-text-fill"></i> Additional Details
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Description / Instructions</label>
                                <textarea name="description" rows="3"
                                    placeholder="Describe this exam, special instructions, rules…"
                                    class="form-control">{{ old('description') }}</textarea>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold small">Internal Note</label>
                                <textarea name="note" rows="2"
                                    placeholder="Admin-only note (not shown to students)"
                                    class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                                @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        {{-- Actions ─────────────────────────────────────── --}}
                        <div class="d-flex gap-2">
                            <a href="{{ url('admin/examination/exam/list') }}" class="btn btn-outline-secondary flex-fill">
                                <i class="bi bi-x-circle me-1"></i>Cancel
                            </a>
                            <button type="submit" class="btn flex-fill fw-semibold text-white" style="background:#6f42c1;">
                                <i class="bi bi-plus-circle-fill me-2"></i>Create Exam
                            </button>
                        </div>

                    </div>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection

@section('script')
<script>
// ── Exam type options for combined picker ─────────────────────────────────
const ALL_EXAMS = @json($allExams->map(fn($e) => ['id' => $e->id, 'name' => $e->name, 'cat' => $e->exam_category]));

// ── Type selection ─────────────────────────────────────────────────────────
function selectType(val) {
    document.querySelectorAll('.exam-type-card').forEach(c => c.classList.remove('selected'));
    document.querySelector(`.exam-type-card[data-val="${val}"]`).classList.add('selected');
    document.getElementById('hiddenCategory').value = val;

    const combinedSec = document.getElementById('combinedSection');
    if (val === 'combined') {
        combinedSec.style.display = '';
        if (document.querySelectorAll('#weightageRows .wt-row').length === 0) {
            addWeightageRow();
        }
    } else {
        combinedSec.style.display = 'none';
    }
}

// ── Grading selection ──────────────────────────────────────────────────────
function selectGrading(val) {
    document.querySelectorAll('.grading-pill').forEach(p => p.classList.remove('selected'));
    document.querySelector(`.grading-pill[data-val="${val}"]`).classList.add('selected');
    document.getElementById('hiddenGrading').value = val;
}

// ── Scope selection ───────────────────────────────────────────────────────
function selectScope(val) {
    document.querySelectorAll('.scope-pill').forEach(p => p.classList.remove('selected'));
    document.querySelector(`.scope-pill[data-val="${val}"]`).classList.add('selected');
    document.getElementById('hiddenScope').value = val;
}

// ── Combined exam weightage builder ───────────────────────────────────────
function addWeightageRow(componentId = '', weightage = '') {
    const container = document.getElementById('weightageRows');
    const idx = container.children.length;

    const opts = ALL_EXAMS.map(e =>
        `<option value="${e.id}" ${String(e.id) === String(componentId) ? 'selected' : ''}>${e.name}</option>`
    ).join('');

    const row = document.createElement('div');
    row.className = 'wt-row';
    row.innerHTML = `
        <select name="component_ids[]" class="form-select form-select-sm wt-exam-sel" onchange="recalcTotal()">
            <option value="">— Pick exam —</option>
            ${opts}
        </select>
        <div class="input-group input-group-sm">
            <input type="number" name="weightages[]" class="form-control wt-input"
                   value="${weightage}" min="0" max="100" step="0.1" placeholder="%" oninput="recalcTotal()">
            <span class="input-group-text">%</span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="this.closest('.wt-row').remove(); recalcTotal();">
            <i class="bi bi-trash3"></i>
        </button>
    `;
    container.appendChild(row);
    recalcTotal();
}

function recalcTotal() {
    const inputs = document.querySelectorAll('.wt-input');
    let total = 0;
    inputs.forEach(i => total += parseFloat(i.value || 0));
    const el = document.getElementById('wtSum');
    const label = document.getElementById('wtTotal');
    el.textContent = Math.round(total * 10) / 10;
    label.className = 'wt-total ' + (Math.abs(total - 100) < 0.1 ? 'ok' : 'warn');
}

// ── On submit: validate combined total ────────────────────────────────────
document.getElementById('examForm').addEventListener('submit', function(e) {
    const cat = document.getElementById('hiddenCategory').value;
    if (cat !== 'combined') return;
    const inputs = document.querySelectorAll('.wt-input');
    if (inputs.length === 0) return;
    let total = 0;
    inputs.forEach(i => total += parseFloat(i.value || 0));
    if (Math.abs(total - 100) > 0.5) {
        e.preventDefault();
        alert(`Weightages must total 100%. Currently: ${Math.round(total * 10) / 10}%`);
    }
});

// ── Init: restore pre-selected state on old() ─────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    // If page loaded with old('exam_category') === 'combined', load existing rows
    @if(old('exam_category') === 'combined')
        @if(old('component_ids'))
            @foreach(old('component_ids', []) as $ci => $cid)
                addWeightageRow({{ (int)$cid }}, {{ (float)(old('weightages')[$ci] ?? 0) }});
            @endforeach
        @else
            addWeightageRow();
        @endif
    @endif
});
</script>
@endsection
