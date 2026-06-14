@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Enroll Student in Program" subtitle="Back to Enrollments"
        :back-url="route('admin.higher-ed.enrollments.index')"
        :action="route('admin.higher-ed.enrollments.store')"
        method="POST"
        icon="bi-person-plus-fill"
        icon-color="primary"
        submit-text="Enroll Student"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-primary">

        {{-- ── Enrollment Details ─────────────────────────────────────── --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-plus-fill text-primary" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Enrollment Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">

                    {{-- Student --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1">
                            Student <span class="text-danger">*</span>
                        </label>
                        <select name="student_id" class="form-select shadow-sm @error('student_id') is-invalid @enderror" required>
                            <option value="">— Select Student —</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                                    {{ $student->name }} {{ $student->last_name }}
                                    @if($student->admission_number)
                                        (Adm: {{ $student->admission_number }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('student_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if($students->isEmpty())
                            <div class="form-text text-warning">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                No HE students found. <a href="{{ route('admin.students.create') }}">Add a student</a> without assigning a K-12 class, or remove the class assignment from an existing student.
                            </div>
                        @else
                            <div class="form-text text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Showing {{ $students->count() }} student(s) not assigned to any K-12 class.
                            </div>
                        @endif
                    </div>

                    {{-- Program --}}
                    <div class="col-md-6">
                        <x-form-select name="program_id" label="Program" :required="true" :selected="old('program_id')"
                            :options="$programs->map(fn($p) => ['id' => $p->id, 'name' => $p->name . ' (' . $p->affiliation . ')'])->prepend(['id' => '', 'name' => '— Select Program —'])->toArray()" />
                    </div>

                    {{-- Batch --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1">Batch <span class="text-danger">*</span></label>
                        <select name="batch_id" id="batch-select" class="form-select shadow-sm @error('batch_id') is-invalid @enderror" required disabled>
                            <option value="">— Select Program first —</option>
                        </select>
                        @error('batch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Section --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1">
                            Section
                            <span class="text-muted fw-normal" style="font-size:.72rem">(optional)</span>
                        </label>
                        <select name="he_section_id" id="section-select" class="form-select shadow-sm" disabled>
                            <option value="">— Select Batch first —</option>
                        </select>
                        <div class="form-text text-muted" id="section-hint">
                            Section is loaded after selecting Program &amp; Batch.
                        </div>
                    </div>

                    {{-- Enrollment Number --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1">
                            Enrollment / Roll Number
                        </label>
                        <input type="text" name="enrollment_number"
                               class="form-control shadow-sm @error('enrollment_number') is-invalid @enderror"
                               value="{{ old('enrollment_number') }}"
                               placeholder="e.g. 12001 (leave blank to assign later)">
                        @error('enrollment_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text text-muted">
                            Internal college roll number assigned when the student joins.
                        </div>
                    </div>

                    {{-- Symbol Number --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1 d-flex align-items-center gap-1">
                            Symbol Number
                            <span class="text-muted fw-normal" style="font-size:.72rem">(optional)</span>
                            <span tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top"
                                  title="Symbol Number is the exam roll number issued by the affiliated university (TU/PU/KU) for board examinations. Different from the internal Enrollment Number.">
                                <i class="bi bi-question-circle text-primary" style="font-size:.85rem;cursor:help"></i>
                            </span>
                        </label>
                        <input type="text" name="symbol_number"
                               class="form-control shadow-sm @error('symbol_number') is-invalid @enderror"
                               value="{{ old('symbol_number') }}"
                               placeholder="e.g. 15-2-0012 (university exam roll)">
                        @error('symbol_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text text-muted">
                            Issued by the affiliated university for board exams (e.g. TU exam form).
                        </div>
                    </div>

                    {{-- Enrollment Date --}}
                    <div class="col-md-6">
                        <x-form-input name="enrollment_date" type="date" label="Enrollment Date"
                            :value="old('enrollment_date', now()->toDateString())" />
                    </div>

                    {{-- Status --}}
                    <div class="col-md-6">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', 'active')"
                            :options="[
                                ['id' => 'active',       'name' => 'Active'],
                                ['id' => 'transferred',  'name' => 'Transferred'],
                                ['id' => 'dropped',      'name' => 'Dropped'],
                            ]" />
                    </div>

                </div>
            </div>
        </div>

        {{-- ── Admission vs Symbol Number — Info Box ─────────────────── --}}
        <div class="card border-0 shadow-sm mb-4" style="border-left:3px solid #8b5cf6 !important">
            <div class="card-body py-3">
                <h6 class="fw-semibold mb-2" style="color:#8b5cf6">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Admission Number vs Symbol Number — What's the difference?
                </h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex gap-2">
                            <i class="bi bi-building text-primary mt-1 flex-shrink-0"></i>
                            <div>
                                <div class="fw-semibold small">Admission Number (Internal)</div>
                                <div class="text-muted small">Assigned by your college when the student is admitted. Used for internal records, fee receipts, and marksheets. Example: <em>BBS-2081-001</em></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex gap-2">
                            <i class="bi bi-patch-check-fill mt-1 flex-shrink-0" style="color:#8b5cf6"></i>
                            <div>
                                <div class="fw-semibold small">Symbol Number (University Exam Roll)</div>
                                <div class="text-muted small">Assigned by the affiliated university (TU, PU, KU) for board examinations. Printed on the exam admit card and official transcripts. Example: <em>15-2-0012</em></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Auto-enroll notice ──────────────────────────────────────── --}}
        <div class="alert alert-info d-flex align-items-center gap-2 border-0 shadow-sm">
            <i class="bi bi-info-circle-fill flex-shrink-0"></i>
            <span>The student will automatically be enrolled in the <strong>first level</strong> of the selected program. The Symbol Number (if provided) will be saved to that first-level record.</span>
        </div>

    </x-form-page>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // x-form-select renders the <select> id from its name, so the program select's id is "program_id".
    const programSelect = document.getElementById('program_id');
    const batchSelect   = document.getElementById('batch-select');
    const sectionSelect = document.getElementById('section-select');
    const sectionHint   = document.getElementById('section-hint');

    // Values to re-select if the form bounced back after a validation error.
    const preBatch   = @json((string) old('batch_id', ''));
    const preSection = @json((string) old('he_section_id', ''));

    function loadBatches(programId, selectId) {
        sectionSelect.innerHTML = '<option value="">— Select Batch first —</option>';
        sectionSelect.disabled  = true;
        sectionHint.textContent = 'Section is loaded after selecting Program & Batch.';
        batchSelect.innerHTML   = '<option value="">— Select Program first —</option>';
        batchSelect.disabled    = true;
        if (!programId) return;

        batchSelect.innerHTML = '<option value="">Loading…</option>';
        return fetch(`{{ url('admin/higher-ed/api/batches-for-program') }}/${programId}`)
            .then(r => r.json())
            .then(batches => {
                batchSelect.innerHTML = '<option value="">— Select Batch —</option>';
                if (batches.length === 0) {
                    batchSelect.innerHTML = '<option value="">No batches found — create one first</option>';
                    return;
                }
                batches.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    if (selectId && String(selectId) === String(b.id)) opt.selected = true;
                    batchSelect.appendChild(opt);
                });
                batchSelect.disabled = false;
                if (selectId && batchSelect.value) loadSections(programId, batchSelect.value, preSection);
            })
            .catch(() => { batchSelect.innerHTML = '<option value="">Error loading batches</option>'; });
    }

    function loadSections(programId, batchId, selectId) {
        sectionSelect.innerHTML = '<option value="">Loading sections…</option>';
        sectionSelect.disabled  = true;
        sectionHint.textContent = '';

        if (!batchId || !programId) {
            sectionSelect.innerHTML = '<option value="">— Select Batch first —</option>';
            sectionSelect.disabled  = true;
            sectionHint.textContent = 'Section is loaded after selecting Program & Batch.';
            return;
        }

        fetch(`{{ url('admin/higher-ed/api/sections-for-batch') }}?program_id=${programId}&batch_id=${batchId}`)
            .then(r => r.json())
            .then(sections => {
                sectionSelect.innerHTML = '<option value="">— No Section / General —</option>';
                if (sections.length === 0) {
                    sectionHint.textContent = 'No sections set up for this level yet. You can add them in HE Sections.';
                } else {
                    sections.forEach(s => {
                        const opt = document.createElement('option');
                        opt.value = s.id;
                        opt.textContent = s.name + (s.capacity ? ` (max ${s.capacity})` : '');
                        if (selectId && String(selectId) === String(s.id)) opt.selected = true;
                        sectionSelect.appendChild(opt);
                    });
                    sectionHint.textContent = `${sections.length} section(s) available for the first level.`;
                }
                sectionSelect.disabled = false;
            })
            .catch(() => {
                sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
                sectionSelect.disabled  = false;
            });
    }

    programSelect?.addEventListener('change', function () { loadBatches(this.value, null); });
    batchSelect.addEventListener('change', function () { loadSections(programSelect?.value, this.value, null); });

    // On load: if a program is already chosen (e.g. the form bounced back after a
    // validation error), reload its batches and re-select the previous batch/section.
    if (programSelect && programSelect.value) {
        loadBatches(programSelect.value, preBatch);
    }

    // ── Tooltips ─────────────────────────────────────────────────────
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el);
    });
});
</script>
@endpush
