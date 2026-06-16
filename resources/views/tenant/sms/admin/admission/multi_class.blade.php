@extends('tenant.sms.layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-pencil-square text-primary"></i> Students By Class — Mass Edit
        </h4>
        <div class="text-muted small">Filter by class, select students, and edit shared fields for all of them at once</div>
    </div>
</div>

<x-alert />

@php
    // Students load from either a K-12 class OR a Higher-Ed program.
    $hasFilter = request()->filled('class_id') || request()->filled('program_id');
    // Which placement editor to show in the modal — match the loaded student type.
    $editMode  = request()->filled('program_id') ? 'he' : 'k12';
@endphp

{{-- ── Filter / Select Ground ──────────────────────────────────── --}}
<div class="card mb-4">
    <div class="card-header d-flex align-items-center gap-2"
         style="border-left: 4px solid #3b82f6;">
        <i class="bi bi-funnel-fill text-primary"></i>
        <span class="fw-semibold">Select Ground</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.admission.multi-class') }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Class <span class="text-muted small">(K-12)</span></label>
                    <select name="class_id" id="class-select" class="form-select">
                        <option value="">— Select Class —</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}"
                                {{ request('class_id') == $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Section</label>
                    <select name="section_id" id="section-select" class="form-select">
                        <option value="">— All Sections —</option>
                        @foreach($sections as $sec)
                            <option value="{{ $sec->id }}"
                                {{ request('section_id') == $sec->id ? 'selected' : '' }}>
                                {{ $sec->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($heEnabled && $programs->isNotEmpty())
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Higher-Ed Program</label>
                    <select name="program_id" id="he-program-select" class="form-select">
                        <option value="">— Select Program —</option>
                        @foreach($programs as $p)
                            <option value="{{ $p->id }}" {{ request('program_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Batch</label>
                    <select name="batch_id" id="he-batch-select" class="form-select" data-selected="{{ request('batch_id') }}">
                        <option value="">— All Batches —</option>
                    </select>
                </div>
                @endif

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold flex-fill">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                    <a href="{{ route('admin.admission.multi-class') }}"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
            @if($heEnabled && $programs->isNotEmpty())
                <div class="form-text mt-2"><i class="bi bi-info-circle me-1"></i>Pick a <strong>Class</strong> (K-12) or a <strong>Higher-Ed Program</strong> to load students, then select and mass-edit.</div>
            @endif
        </form>
    </div>
</div>

{{-- ── Student Table ────────────────────────────────────────────── --}}
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2"
         style="border-left: 4px solid #10b981;">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-table text-success"></i>
            <span class="fw-semibold">Student List</span>
            @if($hasFilter)
                <span class="badge bg-success bg-opacity-10 text-success">
                    {{ $students->count() }} student(s)
                </span>
            @endif
        </div>
        @if($hasFilter && $students->count())
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary bg-opacity-10 text-primary" id="mass-sel-badge" style="display:none;">
                    <span id="mass-sel-count">0</span> selected
                </span>
                <button type="button" class="btn btn-sm btn-primary fw-semibold" id="mass-edit-btn"
                        data-bs-toggle="modal" data-bs-target="#massEditModal" disabled>
                    <i class="bi bi-pencil-square me-1"></i>Mass Edit
                </button>
            </div>
        @endif
    </div>
    <div class="card-body p-0">
        @if(!$hasFilter)
            <div class="text-center py-5 text-muted">
                <i class="bi bi-arrow-up-circle d-block mb-2" style="font-size:2.5rem;opacity:.3;"></i>
                <div class="fw-semibold small">Select a class or Higher-Ed program above to view students</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="mass-table">
                    <thead>
                        <tr>
                            <th class="ps-4" width="44">
                                <input type="checkbox" class="form-check-input" id="mass-master-check">
                            </th>
                            <th width="50">#</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Class</th>
                            <th>Register No</th>
                            <th>Mobile No</th>
                            <th>Guardian</th>
                            <th class="text-center pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $key => $student)
                            <tr>
                                <td class="ps-4">
                                    <input type="checkbox" class="form-check-input mass-row-check" value="{{ $student->id }}">
                                </td>
                                <td class="text-muted small">{{ $key + 1 }}</td>

                                {{-- Photo --}}
                                <td>
                                    @if(!empty($student->profile_pic))
                                        <img src="{{ url(Storage::url($student->profile_pic)) }}"
                                             class="rounded-circle shadow-sm"
                                             style="width:36px;height:36px;object-fit:cover;"
                                             alt="{{ $student->name }}">
                                    @else
                                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm"
                                             style="width:36px;height:36px;font-size:.8rem;background:rgba(16,185,129,.1);color:#10b981;">
                                            {{ strtoupper(substr($student->name, 0, 1)) }}{{ strtoupper(substr($student->last_name ?? '', 0, 1)) }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Name --}}
                                <td>
                                    <div class="fw-semibold small">{{ $student->name }} {{ $student->last_name }}</div>
                                    <div class="text-muted" style="font-size:.72rem;">{{ $student->gender ?? '—' }}</div>
                                </td>

                                {{-- Class --}}
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary small">
                                        {{ $student->class_name ?? '—' }}
                                    </span>
                                    @if($student->section_name ?? null)
                                        <div class="text-muted mt-1" style="font-size:.72rem;">
                                            {{ $student->section_name }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Register No --}}
                                <td class="small text-muted">
                                    {{ $student->admission_number ?? '—' }}
                                </td>

                                {{-- Mobile --}}
                                <td class="small">
                                    {{ $student->mobile_number ?? '—' }}
                                </td>

                                {{-- Guardian --}}
                                <td class="small text-muted">
                                    @php
                                        $guardian = $student->parents->first();
                                    @endphp
                                    {{ $guardian ? $guardian->name . ' ' . $guardian->last_name : '—' }}
                                </td>

                                {{-- Action --}}
                                <td class="text-center pe-4">
                                    <a href="{{ route('admin.students.edit', $student->id) }}"
                                       class="btn btn-sm btn-outline-primary border p-1 px-2"
                                       style="border-radius:6px;"
                                       title="Edit Student">
                                        <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-people d-block mb-2" style="font-size:2.5rem;opacity:.3;"></i>
                                    <div class="small fw-semibold">No students found for the selected filter</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- ── Mass Edit Modal ──────────────────────────────────────────── --}}
<div class="modal fade" id="massEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('admin.admission.multi-class.mass-update') }}" id="mass-edit-form">
            @csrf
            <div class="modal-header">
                <div>
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2 text-primary"></i>Mass Edit Students</h5>
                    <div class="text-muted small">Applies to <strong><span id="mass-modal-count">0</span></strong> selected student(s). Tick a field to change it — untouched fields stay as they are.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{-- ids[] injected here by JS --}}
                <div id="mass-ids-holder"></div>

                @if($editMode === 'k12')
                {{-- Move to Class & Section (K-12) --}}
                <div class="d-flex align-items-start gap-3 py-2 border-bottom">
                    <div class="form-check mt-2">
                        <input class="form-check-input mass-apply" type="checkbox" name="apply_class" value="1" id="apply_class" data-targets="m_class_id,m_section_id">
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label fw-semibold mb-1" for="apply_class">Move to Class / Section</label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <select name="class_id" id="m_class_id" class="form-select form-select-sm" disabled>
                                    <option value="">— Select Class —</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <select name="section_id" id="m_section_id" class="form-select form-select-sm" disabled>
                                    <option value="">— No / clear section —</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-text">Leaving section blank clears it (a section from the old class won't carry over).</div>
                    </div>
                </div>
                @else
                {{-- Move to Program / Batch / Section (Higher-Ed) --}}
                <div class="d-flex align-items-start gap-3 py-2 border-bottom">
                    <div class="form-check mt-2">
                        <input class="form-check-input mass-apply" type="checkbox" name="apply_he_placement" value="1" id="apply_he_placement" data-targets="m_he_program_id,m_he_batch_id,m_he_section_id">
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label fw-semibold mb-1" for="apply_he_placement">Move to Program / Batch / Section</label>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <select name="he_program_id" id="m_he_program_id" class="form-select form-select-sm" disabled>
                                    <option value="">— Select Program —</option>
                                    @foreach($programs as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="he_batch_id" id="m_he_batch_id" class="form-select form-select-sm" disabled>
                                    <option value="">— Select Batch —</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="he_section_id" id="m_he_section_id" class="form-select form-select-sm" disabled>
                                    <option value="">— No / clear section —</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-text">Updates each selected student's active enrollment. Program &amp; batch are required; section optional (blank clears it).</div>
                    </div>
                </div>
                @endif

                {{-- Academic Session --}}
                <div class="d-flex align-items-start gap-3 py-2 border-bottom">
                    <div class="form-check mt-2">
                        <input class="form-check-input mass-apply" type="checkbox" name="apply_session" value="1" id="apply_session" data-targets="m_session_id">
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label fw-semibold mb-1" for="apply_session">Academic Session</label>
                        <select name="session_id" id="m_session_id" class="form-select form-select-sm" disabled>
                            <option value="">— Select Session —</option>
                            @foreach($sessions as $session)
                                <option value="{{ $session->id }}">{{ $session->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Category --}}
                <div class="d-flex align-items-start gap-3 py-2 border-bottom">
                    <div class="form-check mt-2">
                        <input class="form-check-input mass-apply" type="checkbox" name="apply_category" value="1" id="apply_category" data-targets="m_category_id">
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label fw-semibold mb-1" for="apply_category">Student Category</label>
                        <select name="category_id" id="m_category_id" class="form-select form-select-sm" disabled>
                            <option value="">— Select Category —</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Status --}}
                <div class="d-flex align-items-start gap-3 py-2 border-bottom">
                    <div class="form-check mt-2">
                        <input class="form-check-input mass-apply" type="checkbox" name="apply_status" value="1" id="apply_status" data-targets="m_status">
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label fw-semibold mb-1" for="apply_status">Account Status</label>
                        <select name="status" id="m_status" class="form-select form-select-sm" disabled>
                            <option value="1">Enabled</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                </div>

                {{-- Result --}}
                <div class="d-flex align-items-start gap-3 py-2">
                    <div class="form-check mt-2">
                        <input class="form-check-input mass-apply" type="checkbox" name="apply_result" value="1" id="apply_result" data-targets="m_result_status">
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label fw-semibold mb-1" for="apply_result">Result Visibility</label>
                        <select name="result_status" id="m_result_status" class="form-select form-select-sm" disabled>
                            <option value="1">Enabled</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Apply to Selected</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const SECTIONS_URL = '{{ route('admin.students.sections') }}';

// ── Filter: load sections for the chosen class ──────────────────────────────
document.getElementById('class-select')?.addEventListener('change', function () {
    const sectionSelect = document.getElementById('section-select');
    sectionSelect.innerHTML = '<option value="">— All Sections —</option>';
    if (!this.value) return;
    fetch(SECTIONS_URL + '?class_id=' + this.value)
        .then(r => r.json())
        .then(data => data.forEach(sec => {
            const opt = document.createElement('option');
            opt.value = sec.id; opt.textContent = sec.name;
            sectionSelect.appendChild(opt);
        }));
});

// ── Filter: load Higher-Ed batches for the chosen program ───────────────────
(function () {
    const programSel = document.getElementById('he-program-select');
    const batchSel   = document.getElementById('he-batch-select');
    if (!programSel || !batchSel) return;

    const BATCHES_URL = '{{ route('admin.higher-ed.api.batches', ':p') }}';

    function loadBatches(programId, selectId) {
        batchSel.innerHTML = '<option value="">— All Batches —</option>';
        if (!programId) return;
        fetch(BATCHES_URL.replace(':p', programId))
            .then(r => r.json())
            .then(rows => rows.forEach(b => {
                const opt = document.createElement('option');
                opt.value = b.id; opt.textContent = b.name;
                if (selectId && String(selectId) === String(b.id)) opt.selected = true;
                batchSel.appendChild(opt);
            }));
    }

    programSel.addEventListener('change', function () { loadBatches(this.value, null); });
    // Restore the batch list/selection after a page reload (when a program is set).
    if (programSel.value) loadBatches(programSel.value, batchSel.dataset.selected || '');
})();

// ── Mass edit selection + modal wiring ──────────────────────────────────────
(function () {
    const master   = document.getElementById('mass-master-check');
    const rowBoxes = () => [...document.querySelectorAll('.mass-row-check')];
    const btn      = document.getElementById('mass-edit-btn');
    const badge    = document.getElementById('mass-sel-badge');
    const countEl  = document.getElementById('mass-sel-count');
    const modalCnt = document.getElementById('mass-modal-count');
    if (!btn) return;

    const selectedIds = () => rowBoxes().filter(b => b.checked).map(b => b.value);

    function sync() {
        const ids = selectedIds();
        const n = ids.length;
        btn.disabled = n === 0;
        if (countEl) countEl.textContent = n;
        if (modalCnt) modalCnt.textContent = n;
        if (badge) badge.style.display = n ? 'inline-block' : 'none';
        if (master) {
            const all = rowBoxes().length;
            master.checked = n > 0 && n === all;
            master.indeterminate = n > 0 && n < all;
        }
    }

    master?.addEventListener('change', e => {
        rowBoxes().forEach(b => b.checked = e.target.checked);
        sync();
    });
    document.getElementById('mass-table')?.addEventListener('change', e => {
        if (e.target.classList.contains('mass-row-check')) sync();
    });

    // Apply-toggle: a field's inputs are only enabled (and thus submitted) when ticked.
    document.querySelectorAll('.mass-apply').forEach(chk => {
        chk.addEventListener('change', () => {
            (chk.dataset.targets || '').split(',').forEach(id => {
                const el = document.getElementById(id.trim());
                if (el) { el.disabled = !chk.checked; if (!chk.checked) el.value = ''; }
            });
        });
    });

    // Modal class → load its sections (K-12)
    document.getElementById('m_class_id')?.addEventListener('change', function () {
        const sec = document.getElementById('m_section_id');
        sec.innerHTML = '<option value="">— No / clear section —</option>';
        if (!this.value) return;
        fetch(SECTIONS_URL + '?class_id=' + this.value)
            .then(r => r.json())
            .then(data => data.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id; opt.textContent = s.name;
                sec.appendChild(opt);
            }));
    });

    // Modal Higher-Ed: program → batches → sections
    const HE_BATCHES_URL  = '{{ route('admin.higher-ed.api.batches', ':p') }}';
    const HE_SECTIONS_URL = '{{ route('admin.higher-ed.api.sections-for-batch') }}';
    const mHeProgram = document.getElementById('m_he_program_id');
    const mHeBatch   = document.getElementById('m_he_batch_id');
    const mHeSection = document.getElementById('m_he_section_id');
    const resetSel = (el, ph) => { if (el) el.innerHTML = '<option value="">' + ph + '</option>'; };

    mHeProgram?.addEventListener('change', function () {
        resetSel(mHeBatch, '— Select Batch —');
        resetSel(mHeSection, '— No / clear section —');
        if (!this.value) return;
        fetch(HE_BATCHES_URL.replace(':p', this.value))
            .then(r => r.json())
            .then(rows => (Array.isArray(rows) ? rows : (rows.batches || [])).forEach(b => {
                const o = document.createElement('option');
                o.value = b.id; o.textContent = b.name;
                mHeBatch.appendChild(o);
            }));
    });

    mHeBatch?.addEventListener('change', function () {
        resetSel(mHeSection, '— No / clear section —');
        const pid = mHeProgram?.value;
        if (!pid || !this.value) return;
        fetch(HE_SECTIONS_URL + '?program_id=' + pid + '&batch_id=' + this.value)
            .then(r => r.json())
            .then(rows => (rows || []).forEach(s => {
                const o = document.createElement('option');
                o.value = s.id; o.textContent = s.name;
                mHeSection.appendChild(o);
            }));
    });

    // On submit: inject the selected ids and require at least one field
    document.getElementById('mass-edit-form')?.addEventListener('submit', function (e) {
        const ids = selectedIds();
        if (!ids.length) { e.preventDefault(); alert('Select at least one student first.'); return; }
        if (![...document.querySelectorAll('.mass-apply')].some(c => c.checked)) {
            e.preventDefault(); alert('Tick at least one field to change.'); return;
        }
        const holder = document.getElementById('mass-ids-holder');
        holder.innerHTML = '';
        ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'ids[]'; input.value = id;
            holder.appendChild(input);
        });
    });

    sync();
})();
</script>
@endpush
@endsection
