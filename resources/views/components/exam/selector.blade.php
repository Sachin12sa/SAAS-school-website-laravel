@props([
    // Where the Load button submits to.
    'action',
    // Assessments to choose from. Pass an empty collection to hide the picker
    // when the screen is already inside one assessment.
    'assessments' => null,
    'assessment'  => null,
    'classes'     => null,
    'sections'    => null,
    'classId'     => null,
    'sectionId'   => null,
    'title'       => 'Select',
    'loadText'    => 'Load',
    'color'       => 'primary',
    // Extra query params to carry through the form (e.g. all=1).
    'hidden'      => [],
])

{{--
    Exam → Class → Section → Load.

    Every screen in this school that works on one class does it this way —
    attendance, the V1 marks register, the V1 exam schedule. Examination's
    screens each invented their own entry point, which is why moving between
    them felt like moving between different products.

    The cascade uses the school's existing ajax/sections endpoint rather than a
    new one, so a section list can only ever contain that class's sections.
--}}
@php
    $uid = 'sel_'.substr(md5(uniqid()), 0, 6);
@endphp

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
        <i class="bi bi-funnel-fill text-{{ $color }}"></i>
        <h6 class="mb-0 fw-semibold">{{ $title }}</h6>
    </div>
    <div class="card-body bg-light bg-opacity-50">
        <form method="GET" action="{{ $action }}" class="row g-3 align-items-end">
            @foreach ($hidden as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach

            @if ($assessments !== null && $assessments->isNotEmpty())
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary">
                        <i class="bi bi-mortarboard me-1"></i>Exam <span class="text-danger">*</span>
                    </label>
                    <select name="assessment" class="form-select" required>
                        <option value="">— Select Exam —</option>
                        @foreach ($assessments as $option)
                            <option value="{{ $option->id }}" @selected($assessment && (int) $assessment->id === (int) $option->id)>
                                {{ $option->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="col-md-3">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-building me-1"></i>Class
                </label>
                <select name="class" id="{{ $uid }}_class" class="form-select"
                        onchange="{{ $uid }}LoadSections(this.value)">
                    <option value="">— All Classes —</option>
                    @foreach ($classes ?? [] as $class)
                        <option value="{{ $class->id }}" @selected((int) $classId === (int) $class->id)>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-diagram-3 me-1" style="color:#7c3aed;"></i>Section
                    <span class="text-muted" style="font-size:.7rem;">(optional)</span>
                </label>
                <select name="section" id="{{ $uid }}_section" class="form-select" {{ $classId ? '' : 'disabled' }}>
                    <option value="">— All Sections —</option>
                    @foreach ($sections ?? [] as $section)
                        <option value="{{ $section->id }}" @selected((int) $sectionId === (int) $section->id)>
                            Section {{ $section->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-{{ $color }} flex-fill fw-semibold">
                    <i class="bi bi-search me-1"></i>{{ $loadText }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Cascade through the school's own endpoint, so a section list can never
// contain another class's sections.
function {{ $uid }}LoadSections(classId) {
    const sec = document.getElementById('{{ $uid }}_section');
    if (!sec) { return; }

    if (!classId) {
        sec.innerHTML = '<option value="">— All Sections —</option>';
        sec.disabled = true;
        return;
    }

    sec.disabled = true;
    sec.innerHTML = '<option value="">Loading…</option>';

    fetch(`{{ route('admin.examination.ajax.sections') }}?class_id=${classId}`)
        .then(r => r.json())
        .then(data => {
            sec.innerHTML = '<option value="">— All Sections —</option>';
            (data || []).forEach(s => {
                sec.innerHTML += `<option value="${s.id}">Section ${s.name}</option>`;
            });
            // A class with no sections leaves the control disabled rather than
            // showing an empty dropdown that looks broken.
            sec.disabled = (data || []).length === 0;
        })
        .catch(() => {
            sec.innerHTML = '<option value="">— All Sections —</option>';
            sec.disabled = false;
        });
}
</script>
