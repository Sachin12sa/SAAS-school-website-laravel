@extends('tenant.sms.layouts.app')

@php
    // Declared once, above every use: the page header reads it before the
    // form does, and a default set beside the form comes too late.
    $editing = $editing ?? false;
@endphp
@php $header_title = 'Create Assessment'; @endphp

@section('style')
    {{-- V1's exam-builder styles, reused unchanged. They are already dark-mode
         aware and the school knows this screen; rebuilding the look would have
         been change for its own sake. --}}
    @include('tenant.sms.admin.examination.exam._exam_builder_css')
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi bi-clipboard2-check-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold">{{ $editing ? 'Save changes' : 'Create Assessment' }}</h4>
                        <span class="text-muted small">Examination, CAS, evaluation, practical or a combined result</span>
                    </div>
                </div>
                <a href="{{ route('admin.assessment.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            @if ($errors->any())
                <div class="alert alert-danger py-2">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            {{-- One form, two jobs. A separate edit blade would be a near
                 copy of this one, and the two would drift the first time
                 either was touched. --}}
            <form method="POST" id="assessmentForm"
                  action="{{ $editing
                        ? route('admin.assessment.update', $assessment->id)
                        : route('admin.assessment.store') }}">
                @if ($editing) @method('PUT') @endif
                @csrf

                {{-- The pickers below are visual; these carry the actual values. --}}
                <input type="hidden" name="type"              id="hiddenType"    value="{{ old('type', $assessment->type?->value ?? 'examination') }}">
                <input type="hidden" name="grading_system_id" id="hiddenGrading"  value="{{ old('grading_system_id', $assessment->grading_system_id) }}">
                <input type="hidden" name="scope_mode"        id="hiddenScope"    value="{{ old('scope_mode', 'k12') }}">

                <div class="row g-3">
                    {{-- LEFT ─────────────────────────────────────────────── --}}
                    <div class="col-xl-8">

                        {{-- ① Type --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-grid-3x3-gap-fill"></i> Assessment Type
                            </div>
                            <div class="exam-type-grid" id="typeGrid">
                                @php
                                    // Same eight the school already recognises from V1, mapped to
                                    // V2 types. A type is a driver here, not a label: picking one
                                    // changes which configuration below applies.
                                    $typeCards = [
                                        ['examination',         'bi-clipboard-check-fill',  'Terminal / Period',   'First Term, Mid-Term, Final'],
                                        ['combined',            'bi-diagram-3-fill',        'Combined (Weighted)', 'Weighted average of other assessments'],
                                        ['semester',            'bi-calendar2-week-fill',   'Semester Final',      'University semester end exam'],
                                        ['practical',           'bi-eyedropper',            'Practical / Lab',     'Lab, field or skill assessment'],
                                        ['assignment',          'bi-journal-check',         'Internal Assessment', 'IA, assignments, projects'],
                                        ['evaluation',          'bi-bar-chart-steps',       'General Evaluation',  'Surprise tests, class quizzes'],
                                        ['entrance',            'bi-funnel-fill',           'Selective / Entrance','Entrance & selection exams'],
                                        ['cas',                 'bi-ui-checks-grid',        'CAS',                 'Continuous assessment (CDC)'],
                                    ];
                                    $selType = old('type', 'examination');
                                @endphp
                                @foreach ($typeCards as [$val, $icon, $label, $desc])
                                    <div class="exam-type-card {{ $selType === $val ? 'selected' : '' }}"
                                         data-val="{{ $val }}" onclick="selectType('{{ $val }}')">
                                        <i class="bi {{ $icon }} exam-type-icon"></i>
                                        <span class="exam-type-label">{{ $label }}</span>
                                        <span class="exam-type-desc">{{ $desc }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- ② Grading --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-award-fill"></i> Grading System
                            </div>
                            <div class="grading-pills" id="gradingPills">
                                <div class="grading-pill {{ old('grading_system_id') ? '' : 'selected' }}"
                                     data-val="" onclick="selectGrading('')">
                                    <i class="bi bi-shuffle" style="color:#6c757d"></i> School default
                                </div>
                                @foreach ($gradingSystems as $scale)
                                    <div class="grading-pill {{ (string) old('grading_system_id') === (string) $scale->id ? 'selected' : '' }}"
                                         data-val="{{ $scale->id }}" onclick="selectGrading('{{ $scale->id }}')">
                                        <i class="bi bi-patch-check-fill" style="color:#6f42c1"></i>
                                        {{ $scale->name }}
                                        @if ($scale->is_default) <span class="text-muted" style="font-size:.66rem">(default)</span> @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- ③ Applicable to --}}
                        <div class="exam-section">
                            <div class="exam-section-title">
                                <i class="bi bi-buildings-fill"></i> Applicable To
                            </div>
                            <div class="scope-pills mb-3" id="scopePills">
                                @php $selScope = old('scope_mode', 'k12'); @endphp
                                @foreach ([
                                    ['k12',        'bi-building',        'K-12 School'],
                                    ['higher_ed',  'bi-mortarboard-fill','Higher Education'],
                                    ['both',       'bi-layers-fill',     'Both'],
                                    ['custom',     'bi-ui-checks',       'Choose classes'],
                                ] as [$val, $icon, $label])
                                    <div class="scope-pill {{ $selScope === $val ? 'selected' : '' }}"
                                         data-val="{{ $val }}" onclick="selectScope('{{ $val }}')">
                                        <i class="bi {{ $icon }} me-1"></i>{{ $label }}
                                    </div>
                                @endforeach
                            </div>

                            {{-- Individual classes. Shown for "Choose classes", and always
                                 available underneath so a school can start from a group and
                                 then adjust rather than being locked into it. --}}
                            <div id="classPicker" style="{{ $selScope === 'custom' ? '' : 'display:none;' }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-semibold text-muted">Classes</span>
                                    <button type="button" class="btn btn-sm btn-link p-0" style="font-size:.75rem"
                                            onclick="toggleAllClasses()">Select / clear all</button>
                                </div>
                                <div class="row g-2">
                                    @forelse ($classes as $class)
                                        <div class="col-6 col-md-4 col-lg-3">
                                            <label class="d-flex align-items-center gap-2 border rounded px-2 py-1"
                                                   style="cursor:pointer;font-size:.82rem">
                                                <input type="checkbox" name="class_ids[]" value="{{ $class->id }}"
                                                       class="form-check-input mt-0 cls-check"
                                                       @checked(in_array($class->id, old('class_ids', [])))>
                                                {{ $class->name }}
                                            </label>
                                        </div>
                                    @empty
                                        <div class="col-12 text-muted small">No classes yet.</div>
                                    @endforelse
                                </div>
                                <div class="text-muted mt-2" style="font-size:.72rem">
                                    Leave every class unticked to decide later — classes can be added
                                    on the assessment page at any time before results are verified.
                                </div>
                            </div>

                            <div id="scopeHint" class="text-muted mt-2" style="font-size:.72rem;{{ $selScope === 'custom' ? 'display:none;' : '' }}">
                                Every class in the chosen group is included. Switch to
                                <strong>Choose classes</strong> to pick individually.
                            </div>
                        </div>

                        {{-- ④ Combined weightage — only for the combined type --}}
                        <div class="exam-section" id="combinedSection"
                             style="{{ $selType === 'combined' ? '' : 'display:none;' }}">
                            <div class="exam-section-title">
                                <i class="bi bi-diagram-3-fill"></i> Weightage Configuration
                                <span class="text-muted fw-normal ms-auto"
                                      style="font-size:.7rem;text-transform:none;letter-spacing:0;">
                                    Percentages must total 100%
                                </span>
                            </div>
                            <div class="weightage-builder visible">
                                <div id="weightageRows"></div>
                                <button type="button" class="btn btn-sm btn-outline-primary mt-1" onclick="addWeightageRow()">
                                    <i class="bi bi-plus-circle me-1"></i>Add source assessment
                                </button>
                                <div class="wt-total" id="wtTotal">Total: <span id="wtSum">0</span>%</div>
                                <div class="text-muted mt-1" style="font-size:.72rem">
                                    A combined assessment holds no marks of its own — it folds these
                                    together. Sources keep their own results.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT ────────────────────────────────────────────── --}}
                    <div class="col-xl-4">

                        <div class="exam-section">
                            <div class="exam-section-title"><i class="bi bi-info-circle-fill"></i> Basic Info</div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name', $assessment->name) }}" required
                                       class="form-control" placeholder="e.g. First Terminal 2082">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Term</label>
                                <select name="exam_term_id" class="form-select">
                                    <option value="">— None —</option>
                                    @foreach ($terms as $term)
                                        <option value="{{ $term->id }}" @selected(old('exam_term_id') == $term->id)>{{ $term->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Description</label>
                                <textarea name="description" rows="2" class="form-control"
                                          placeholder="What this assessment covers.">{{ old('description', $assessment->description) }}</textarea>
                            </div>
                        </div>

                        <div class="exam-section">
                            <div class="exam-section-title"><i class="bi bi-calendar-event-fill"></i> Dates</div>
                            {{-- Bikram Sambat, like every date in the system. --}}
                            <x-bs-date-input name="start_date"  label="Starts"      :value="old('start_date', $assessment->start_date)" />
                            <x-bs-date-input name="end_date"    label="Ends"        :value="old('end_date', $assessment->end_date)" />
                            <x-bs-date-input name="result_date" label="Result date" :value="old('result_date')" />
                        </div>

                        {{-- Mark scheme — hidden for types that are not marked out of a total. --}}
                        <div class="exam-section" id="markSchemeSection">
                            <div class="exam-section-title">
                                <i class="bi bi-percent"></i> Default Mark Scheme
                                <span class="text-muted fw-normal ms-auto" style="font-size:.68rem;text-transform:none;letter-spacing:0;">
                                    optional
                                </span>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small mb-1">Theory full</label>
                                    <input type="number" step="0.01" min="0" name="default_theory_full"
                                           value="{{ old('default_theory_full', $assessment->default_theory_full) }}" class="form-control form-control-sm" placeholder="75">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Theory pass</label>
                                    <input type="number" step="0.01" min="0" name="default_theory_pass"
                                           value="{{ old('default_theory_pass', $assessment->default_theory_pass) }}" class="form-control form-control-sm" placeholder="35%">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Practical full</label>
                                    <input type="number" step="0.01" min="0" name="default_practical_full"
                                           value="{{ old('default_practical_full', $assessment->default_practical_full) }}" class="form-control form-control-sm" placeholder="25">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Practical pass</label>
                                    <input type="number" step="0.01" min="0" name="default_practical_pass"
                                           value="{{ old('default_practical_pass', $assessment->default_practical_pass) }}" class="form-control form-control-sm" placeholder="40%">
                                </div>
                            </div>
                            <div class="text-muted mt-2" style="font-size:.72rem">
                                Applies to every subject. Leave blank and each subject keeps its own
                                marks from the subject list.
                            </div>
                        </div>

                        {{-- Result rules — collapsed, because most schools set these once
                             in Setup and never touch them per assessment. --}}
                        <div class="exam-section">
                            <details>
                                <summary class="exam-section-title mb-0" style="cursor:pointer">
                                    <i class="bi bi-sliders"></i> Result Rules
                                </summary>
                                <div class="mt-3" id="resultRules">
                                    @foreach ([
                                        ['pass_rule_id',           'Pass rule',        $passRules,    'None — marks only'],
                                        ['gpa_rule_id',            'GPA rule',         $gpaRules,     'No GPA'],
                                        ['ranking_rule_id',        'Ranking rule',     $rankingRules, 'No ranking'],
                                        ['remark_rule_id',         'Remark rule',      $remarkRules,  'No remarks'],
                                        ['calculation_profile_id', 'Calculation',      $profiles,     'Default'],
                                    ] as [$field, $label, $options, $none])
                                        <div class="mb-2">
                                            <label class="form-label small mb-1">{{ $label }}</label>
                                            <select name="{{ $field }}" class="form-select form-select-sm">
                                                <option value="">— {{ $none }} —</option>
                                                @foreach ($options as $option)
                                                    <option value="{{ $option->id }}" @selected(old($field) == $option->id)>{{ $option->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mb-4">
                            <i class="bi bi-check2-circle me-1"></i>Create assessment
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection

@section('script')
<script>
// Which types are marked out of a total, and which are rated against outcomes.
// Picking a type changes what the form asks for — that is what "type is a
// driver, not a label" means in practice.
const INDICATOR_TYPES = ['cas', 'evaluation', 'internal_curriculum'];

function selectType(val) {
    document.getElementById('hiddenType').value = val;
    document.querySelectorAll('.exam-type-card').forEach(c => c.classList.remove('selected'));
    document.querySelector(`.exam-type-card[data-val="${val}"]`)?.classList.add('selected');

    // Combined folds other assessments, so it asks what to combine — and it
    // has no mark scheme of its own.
    const combined = document.getElementById('combinedSection');
    combined.style.display = val === 'combined' ? '' : 'none';
    if (val === 'combined' && document.querySelectorAll('#weightageRows .wt-row').length === 0) {
        addWeightageRow();
    }

    // An indicator type is rated against learning outcomes, so a theory/
    // practical total means nothing to it.
    const scheme = document.getElementById('markSchemeSection');
    scheme.style.display = (INDICATOR_TYPES.includes(val) || val === 'combined') ? 'none' : '';
}

function selectGrading(val) {
    document.getElementById('hiddenGrading').value = val;
    document.querySelectorAll('.grading-pill').forEach(p => p.classList.remove('selected'));
    document.querySelector(`.grading-pill[data-val="${val}"]`)?.classList.add('selected');
}

function selectScope(val) {
    document.getElementById('hiddenScope').value = val;
    document.querySelectorAll('.scope-pill').forEach(p => p.classList.remove('selected'));
    document.querySelector(`.scope-pill[data-val="${val}"]`)?.classList.add('selected');

    const picker = document.getElementById('classPicker');
    const hint   = document.getElementById('scopeHint');
    picker.style.display = val === 'custom' ? '' : 'none';
    hint.style.display   = val === 'custom' ? 'none' : '';
}

function toggleAllClasses() {
    const boxes = document.querySelectorAll('.cls-check');
    const anyUnchecked = Array.from(boxes).some(b => !b.checked);
    boxes.forEach(b => b.checked = anyUnchecked);
}

// ── Combined weightage builder ────────────────────────────────────────────
const SOURCE_OPTIONS = @json($sourceOptions ?? []);

function addWeightageRow(assessmentId = '', weight = '') {
    const rows = document.getElementById('weightageRows');
    const row = document.createElement('div');
    row.className = 'wt-row';
    row.innerHTML = `
        <select name="sources[][assessment_id]" class="form-select form-select-sm">
            <option value="">— choose an assessment —</option>
            ${SOURCE_OPTIONS.map(o =>
                `<option value="${o.id}" ${String(o.id) === String(assessmentId) ? 'selected' : ''}>${o.name}</option>`
            ).join('')}
        </select>
        <input type="number" name="sources[][weight]" class="form-select form-select-sm" min="0" max="100"
               step="0.01" placeholder="%" value="${weight}" oninput="recalcWeights()">
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.parentElement.remove();recalcWeights()">
            <i class="bi bi-x-lg"></i>
        </button>`;
    rows.appendChild(row);
    recalcWeights();
}

function recalcWeights() {
    let sum = 0;
    document.querySelectorAll('#weightageRows input[type=number]').forEach(i => sum += parseFloat(i.value || 0));
    document.getElementById('wtSum').textContent = sum.toFixed(2).replace(/\.00$/, '');
    const total = document.getElementById('wtTotal');
    total.classList.toggle('ok', Math.abs(sum - 100) < 0.01);
}

// Restore the panels on validation failure, so a rejected form comes back
// looking the way the user left it.
document.addEventListener('DOMContentLoaded', () => {
    selectType(document.getElementById('hiddenType').value || 'examination');
    selectScope(document.getElementById('hiddenScope').value || 'k12');
});
</script>
@endsection
