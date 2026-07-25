@extends('tenant.sms.layouts.app')
@php $header_title = 'Ad-hoc Lectures'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-calendar-plus me-2 text-primary"></i>Ad-hoc Lectures</h4>
            <p class="text-muted small mb-0">Schedule one-off, make-up, or combined lectures outside the regular timetable</p>
        </div>
        <a href="{{ route('admin.higher-ed.timetable.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Timetable
        </a>
    </div>

    <x-alert />

    <div class="row g-4">

        {{-- LEFT: Form --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header py-2">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-calendar2-plus me-2 text-success"></i>Schedule Ad-hoc Lecture</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.higher-ed.adhoc.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control"
                                   value="{{ old('date', date('Y-m-d')) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Teacher <span class="text-danger">*</span></label>
                            <select name="teacher_id" class="form-select" required>
                                <option value="">— Select Teacher —</option>
                                @foreach($teachers as $t)
                                    <option value="{{ $t->id }}" {{ old('teacher_id') == $t->id ? 'selected' : '' }}>
                                        {{ $t->name }} {{ $t->last_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Program / Batch — filter the Subject & Section lists below --}}
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Program</label>
                                <select id="adhocProgram" class="form-select">
                                    <option value="">— Select Program —</option>
                                    @foreach($programs as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Batch</label>
                                <select id="adhocBatch" class="form-select" disabled>
                                    <option value="">— All Batches —</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="form-text text-muted"><i class="bi bi-info-circle me-1"></i>Pick a program (and batch) to narrow the subjects and sections below.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Subject <span class="text-danger">*</span></label>
                            <select name="subject_id" id="adhocSubject" class="form-select" required>
                                <option value="">— Select Subject —</option>
                                @foreach($subjects as $sub)
                                    <option value="{{ $sub->id }}" data-program="{{ $sub->program_id }}" {{ old('subject_id') == $sub->id ? 'selected' : '' }}>
                                        {{ $sub->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Start Time <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" class="form-control"
                                       value="{{ old('start_time') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small">End Time <span class="text-danger">*</span></label>
                                <input type="time" name="end_time" class="form-control"
                                       value="{{ old('end_time') }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Room / Venue</label>
                            <input type="text" name="room" class="form-control"
                                   value="{{ old('room') }}" placeholder="e.g. Room 301, Seminar Hall">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Session Type</label>
                            <select name="lecture_type" class="form-select">
                                <option value="lecture" {{ old('lecture_type') === 'lecture' ? 'selected' : '' }}>Lecture</option>
                                <option value="tutorial" {{ old('lecture_type') === 'tutorial' ? 'selected' : '' }}>Tutorial</option>
                                <option value="lab" {{ old('lecture_type') === 'lab' ? 'selected' : '' }}>Lab</option>
                                <option value="practical" {{ old('lecture_type') === 'practical' ? 'selected' : '' }}>Practical</option>
                                <option value="seminar" {{ old('lecture_type') === 'seminar' ? 'selected' : '' }}>Seminar</option>
                                <option value="combined" {{ old('lecture_type') === 'combined' ? 'selected' : '' }}>Combined</option>
                                <option value="substitution" {{ old('lecture_type') === 'substitution' ? 'selected' : '' }}>Substitution</option>
                                <option value="extra" {{ old('lecture_type') === 'extra' ? 'selected' : '' }}>Extra</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Reason <span class="text-danger">*</span></label>
                            <select name="reason" class="form-select" required>
                                <option value="">— Select Reason —</option>
                                <option value="extra_class" {{ old('reason') === 'extra_class' ? 'selected' : '' }}>Extra Class</option>
                                <option value="makeup_class" {{ old('reason') === 'makeup_class' ? 'selected' : '' }}>Make-up Class</option>
                                <option value="combined_sections" {{ old('reason') === 'combined_sections' ? 'selected' : '' }}>Combined Sections</option>
                                <option value="teacher_substitution" {{ old('reason') === 'teacher_substitution' ? 'selected' : '' }}>Teacher Substitution</option>
                                <option value="special_event" {{ old('reason') === 'special_event' ? 'selected' : '' }}>Special Event / Guest Lecture</option>
                                <option value="lab_session" {{ old('reason') === 'lab_session' ? 'selected' : '' }}>Lab Session (All Sections)</option>
                                <option value="other" {{ old('reason') === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Sections <span class="text-danger">*</span></label>
            {{-- Options are built by JS (see bottom of page) from the selected
                                 Program / Batch, so same-named sections stay distinguishable. --}}
                            <select name="section_ids[]" class="form-select" multiple size="5" required
                                    id="adhocSections" onchange="onSectionChange()">
                                <option disabled>Pick a program to list its sections</option>
                            </select>
                            <div class="form-text text-muted">
                                <i class="bi bi-info-circle me-1"></i>Select 2+ sections for a combined class
                            </div>
                        </div>

                        <div class="mb-3 d-none" id="combineLabelWrapper">
                            <label class="form-label fw-semibold small">
                                <i class="bi bi-people-fill me-1" style="color:#7c3aed"></i>Combine Label
                            </label>
                            <input type="text" name="combine_label" id="combineLabel" class="form-control"
                                   value="{{ old('combine_label') }}" placeholder="e.g. All BBS Sem 1 Sections">
                            <div class="form-text text-muted">Auto-suggested — you can edit it</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"
                                      placeholder="Optional notes about this lecture…">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-calendar-check me-2"></i>Schedule Lecture
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- RIGHT: Lecture list --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold">
                        <i class="bi bi-list-ul me-2 text-primary"></i>Scheduled &amp; Conducted Lectures
                    </h6>
                    <span class="badge bg-primary rounded-pill">{{ $lectures->total() }}</span>
                </div>
                <div class="card-body p-0">
                    @forelse($lectures->items() as $lecture)
                    @php
                        $statusMap = [
                            'scheduled'  => ['bg-warning',  'text-dark',  'bi-clock-history',      'Scheduled'],
                            'conducted'  => ['bg-success',  'text-white', 'bi-check-circle-fill',  'Conducted'],
                            'cancelled'  => ['bg-secondary','text-white', 'bi-x-circle-fill',      'Cancelled'],
                        ];
                        $st = $statusMap[$lecture->status] ?? ['bg-secondary','text-white','bi-question-circle','Unknown'];

                        $typeColors = [
                            'lecture'      => 'primary',
                            'tutorial'     => 'info',
                            'lab'          => 'warning',
                            'practical'    => 'danger',
                            'seminar'      => 'secondary',
                            'combined'     => 'dark',
                            'substitution' => 'orange',
                            'extra'        => 'success',
                        ];
                        $typeColor = $typeColors[$lecture->lecture_type] ?? 'secondary';

                        $reasonLabels = [
                            'extra_class'          => 'Extra Class',
                            'makeup_class'         => 'Make-up Class',
                            'combined_sections'    => 'Combined Sections',
                            'teacher_substitution' => 'Teacher Substitution',
                            'special_event'        => 'Special Event / Guest Lecture',
                            'lab_session'          => 'Lab Session (All Sections)',
                            'other'                => 'Other',
                        ];
                    @endphp
                    <div class="border-bottom p-3">
                        {{-- Row 1: Date, time, status, type --}}
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="fw-bold small">
                                <i class="bi bi-calendar3 me-1 text-primary"></i>
                                {{ bs_date($lecture->date, 'd M Y') }}
                                <span class="text-muted fw-normal">({{ \Carbon\Carbon::parse($lecture->date)->format('l') }})</span>
                            </span>
                            <span class="text-muted small">
                                <i class="bi bi-clock me-1"></i>
                                {{ substr($lecture->start_time, 0, 5) }}–{{ substr($lecture->end_time, 0, 5) }}
                            </span>
                            <span class="badge {{ $st[0] }} {{ $st[1] }}">
                                <i class="bi {{ $st[2] }} me-1"></i>{{ $st[3] }}
                            </span>
                            <span class="badge bg-{{ $typeColor }} bg-opacity-15 text-{{ $typeColor }} border border-{{ $typeColor }}" style="font-size:.68rem">
                                {{ ucfirst($lecture->lecture_type) }}
                            </span>
                            @if($lecture->is_combined ?? false)
                                <span class="badge" style="background:#7c3aed;font-size:.68rem">
                                    <i class="bi bi-people-fill me-1"></i>Combined
                                </span>
                                @if($lecture->combine_label)
                                    <span class="text-muted" style="font-size:.72rem">{{ $lecture->combine_label }}</span>
                                @endif
                            @endif
                        </div>

                        {{-- Row 2: Subject + teacher --}}
                        <div class="d-flex align-items-center gap-3 mb-1">
                            <span class="fw-semibold small">
                                <i class="bi bi-book me-1 text-secondary"></i>{{ $lecture->subject->name ?? '—' }}
                            </span>
                            <span class="text-muted small">
                                <i class="bi bi-person-video3 me-1"></i>{{ $lecture->teacher->name ?? '' }} {{ $lecture->teacher->last_name ?? '' }}
                            </span>
                            @if($lecture->room)
                                <span class="text-muted small">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $lecture->room }}
                                </span>
                            @endif
                        </div>

                        {{-- Row 3: Sections --}}
                        <div class="mb-1 small text-muted">
                            <i class="bi bi-diagram-3 me-1"></i>
                            <span class="fw-semibold text-dark">Sections:</span>
                            {{ $lecture->sections->pluck('name')->implode(' · ') }}
                        </div>

                        {{-- Row 4: Reason + notes --}}
                        <div class="small text-muted mb-2">
                            @if($lecture->reason)
                                <i class="bi bi-tag me-1"></i>{{ $reasonLabels[$lecture->reason] ?? ucfirst(str_replace('_',' ',$lecture->reason)) }}
                            @endif
                            @if($lecture->notes)
                                · <i class="bi bi-chat-left-text me-1"></i>{{ $lecture->notes }}
                            @endif
                        </div>

                        {{-- Row 5: Actions --}}
                        <div class="d-flex flex-wrap gap-2">
                            @if($lecture->status === 'scheduled')
                                <form action="{{ route('admin.higher-ed.adhoc.conducted', $lecture->id) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-check-circle me-1"></i>Mark Conducted
                                    </button>
                                </form>
                                <form action="{{ route('admin.higher-ed.adhoc.cancel', $lecture->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Cancel this lecture?')">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-warning text-dark">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </button>
                                </form>

                            @elseif($lecture->status === 'conducted')
                                <span class="badge bg-success fs-6 fw-normal px-3 py-2">
                                    <i class="bi bi-check-circle-fill me-1"></i>Conducted
                                </span>
                                @if($lecture->payroll_processed ?? false)
                                    <span class="badge bg-primary fs-6 fw-normal px-3 py-2">
                                        <i class="bi bi-cash-coin me-1"></i>Payroll Processed
                                    </span>
                                @else
                                    <span class="badge bg-warning text-dark fs-6 fw-normal px-3 py-2">
                                        <i class="bi bi-hourglass-split me-1"></i>Payroll Pending
                                    </span>
                                @endif

                            @elseif($lecture->status === 'cancelled')
                                <span class="badge bg-secondary fs-6 fw-normal px-3 py-2">
                                    <i class="bi bi-x-circle-fill me-1"></i>Cancelled
                                </span>
                            @endif
                        </div>
                    </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x d-block mb-2" style="font-size:2.5rem;opacity:.3"></i>
                            <p class="mb-0">No ad-hoc lectures scheduled yet.</p>
                            <p class="small">Use the form on the left to schedule one.</p>
                        </div>
                    @endforelse
                </div>
                @if($lectures->hasPages())
                    <div class="card-footer bg-transparent border-top-0 pt-0">
                        {{ $lectures->links() }}
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function onSectionChange() {
    const sel    = document.getElementById('adhocSections');
    const wrapper = document.getElementById('combineLabelWrapper');
    const label   = document.getElementById('combineLabel');
    const selected = Array.from(sel.selectedOptions);

    if (selected.length >= 2) {
        wrapper.classList.remove('d-none');
        if (!label.value) {
            label.value = selected.map(o => o.text).join(' + ');
        }
    } else {
        wrapper.classList.add('d-none');
        label.value = '';
    }
}

// ── Program / Batch → filter Subject & Section lists ────────────────────────
// The Sections field is a multi-select listbox; `option.hidden` is NOT honored
// inside a sized listbox by most browsers, so we REBUILD its options on every
// change instead of trying to hide them. Each option is labelled with its
// batch/level so same-named sections (e.g. two "C"s) are distinguishable.
@php
    // Pre-compute the sections payload for the script below. Building it here (a
    // plain variable) instead of inline in @json(...) avoids a Blade directive
    // parser limit: @json() with a multi-line closure + array literal gets its
    // argument truncated at compile time, producing broken PHP.
    $adhocSectionsPayload = $sections->map(fn ($s) => [
        'id'         => $s->id,
        'name'       => $s->name,
        'program_id' => $s->program_id,
        'batch_id'   => $s->batch_id,
        'level'      => $s->programLevel->name ?? null,
        'batch'      => $s->batch->name ?? null,
    ])->values();
@endphp
(function () {
    const ALL_SECTIONS = @json($adhocSectionsPayload);
    const OLD_SELECTED = @json(array_map('strval', old('section_ids', [])));
    const BATCHES   = @json($batches);
    const programEl = document.getElementById('adhocProgram');
    const batchEl   = document.getElementById('adhocBatch');
    const subjectEl = document.getElementById('adhocSubject');
    const sectionEl = document.getElementById('adhocSections');
    if (!programEl || !sectionEl) return;

    const selectedIds = new Set(OLD_SELECTED.map(String));

    function rememberSelection() {
        [...sectionEl.options].forEach(o => {
            if (!o.value) return;
            if (o.selected) selectedIds.add(String(o.value));
            else selectedIds.delete(String(o.value));
        });
    }

    function sectionLabel(s, showBatch) {
        const bits = [];
        if (showBatch && s.batch) bits.push(s.batch);
        if (s.level) bits.push(s.level);
        bits.push(s.name);
        return bits.join(' · ');
    }

    function renderSections() {
        const pid = programEl.value, bid = batchEl.value;
        const showBatch = !bid; // only show the batch name in the label when not already filtered to one
        const matches = ALL_SECTIONS.filter(s => {
            if (pid && String(s.program_id) !== String(pid)) return false;
            if (bid && String(s.batch_id)   !== String(bid)) return false;
            return true;
        });

        sectionEl.innerHTML = '';

        if (!matches.length) {
            const o = document.createElement('option');
            o.disabled = true;
            o.textContent = pid ? 'No sections for this program / batch' : 'Pick a program to list its sections';
            sectionEl.appendChild(o);
        } else {
            matches.forEach(s => {
                const o = document.createElement('option');
                o.value = s.id;
                o.textContent = sectionLabel(s, showBatch);
                if (selectedIds.has(String(s.id))) o.selected = true;
                sectionEl.appendChild(o);
            });
        }

        onSectionChange();
    }

    function applyProgram() {
        rememberSelection();
        const pid = programEl.value;

        // Rebuild the batch list for this program.
        batchEl.innerHTML = '<option value="">— All Batches —</option>';
        BATCHES.filter(b => String(b.program_id) === String(pid)).forEach(b => {
            const o = document.createElement('option');
            o.value = b.id; o.textContent = b.name;
            batchEl.appendChild(o);
        });
        batchEl.disabled = !pid;
        batchEl.value = '';

        // Subject is a single-select dropdown — hiding options works there.
        [...subjectEl.options].forEach(opt => {
            if (!opt.value) return;
            const show = !pid || String(opt.dataset.program) === String(pid);
            opt.hidden = !show;
            opt.disabled = !show;
        });
        if (subjectEl.selectedOptions[0] && subjectEl.selectedOptions[0].hidden) subjectEl.value = '';

        renderSections();
    }

    function applyBatch() {
        rememberSelection();
        renderSections();
    }

    programEl.addEventListener('change', applyProgram);
    batchEl.addEventListener('change', applyBatch);
    sectionEl.addEventListener('change', rememberSelection);

    renderSections(); // initial build (honors old input after a validation error)
})();
</script>
@endpush
