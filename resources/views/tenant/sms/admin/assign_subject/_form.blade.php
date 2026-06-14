@php
    $selectedSubjectIds = collect(old('subject_id', $selectedSubjectIds ?? []))->map(fn ($id) => (int) $id)->all();
@endphp

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom py-3">
        <h6 class="mb-0 fw-semibold">
            <i class="bi bi-diagram-3-fill me-2 text-info"></i>Class and Section
        </h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <x-form-select
                    name="class_id"
                    label="Class"
                    :options="$getClass"
                    :selected="old('class_id', $assignment?->class_id)"
                    placeholder="Select class"
                    required
                />
            </div>
            <div class="col-md-4">
                <x-form-select
                    name="section_id"
                    label="Section"
                    :options="$sections"
                    :selected="old('section_id', $assignment?->section_id)"
                    placeholder="General / all sections"
                />
                <div id="section-scope-hint" class="form-text text-info mt-1" style="display:none;"></div>
            </div>
            <div class="col-md-4">
                <x-form-select
                    name="status"
                    label="Status"
                    :options="[0 => 'Active', 1 => 'Inactive']"
                    :selected="old('status', $assignment?->status ?? 0)"
                    placeholder="Select status"
                    required
                />
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-semibold">
            <i class="bi bi-journal-bookmark-fill me-2 text-info"></i>Subjects
        </h6>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-info" id="select-all-subjects">
                <i class="bi bi-check2-square me-1"></i>All
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="clear-subjects">
                <i class="bi bi-square me-1"></i>Clear
            </button>
        </div>
    </div>
    <div class="card-body">
        <input type="search" id="subject-search" class="form-control mb-3" placeholder="Search subjects by name or code">

        <div class="row g-2" id="subject-grid">
            @foreach($getSubject as $subject)
                <div class="col-md-4 subject-card-wrap" data-search="{{ strtolower($subject->name . ' ' . $subject->code) }}">
                    <label class="border rounded-3 p-3 h-100 d-flex gap-2 align-items-start subject-card" style="cursor:pointer;">
                        <input type="checkbox"
                               class="form-check-input mt-1 subject-check"
                               name="subject_id[]"
                               value="{{ $subject->id }}"
                               {{ in_array((int) $subject->id, $selectedSubjectIds, true) ? 'checked' : '' }}>
                        <span>
                            <span class="fw-semibold text-dark d-block">{{ $subject->name }}</span>
                            <span class="text-muted small">
                                {{ $subject->code ?: 'No code' }} · {{ $subject->type == 0 ? 'Theory' : 'Practical' }}
                            </span>
                        </span>
                    </label>
                </div>
            @endforeach
        </div>

        @error('subject_id')
            <div class="text-danger small mt-2"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
        @enderror
    </div>
</div>

@section('script')
    <script>
        var SECTIONS_URL = '{{ route('admin.assign-subjects.sections') }}';
        var SCOPE_URL    = '{{ route('admin.assign-subjects.class-scope') }}';
        var IS_EDIT      = @json($assignment !== null);
        // Section to re-select after load (preserves the choice when a validation
        // error bounces us back, and on the edit page).
        var preselectSection = @json((string) old('section_id', $assignment?->section_id ?? ''));

        function loadSections(classId, selectId, done) {
            var $section = $('#section_id');
            if (!classId) {
                $section.html('<option value="">General / all sections</option>');
                if (done) done();
                return;
            }
            $section.html('<option value="">Loading sections...</option>');
            $.get(SECTIONS_URL, { class_id: classId }, function(rows) {
                var html = '<option value="">General / all sections</option>';
                rows.forEach(function(row) {
                    var sel = (selectId && String(selectId) === String(row.id)) ? ' selected' : '';
                    html += '<option value="' + row.id + '"' + sel + '>Section ' + row.name + '</option>';
                });
                $section.html(html);
                if (done) done();
            });
        }

        // Lock the Section field to match the class's existing scope so the user
        // never reaches the backend conflict guard. Only on the create form.
        function applyClassScope(classId) {
            if (IS_EDIT) return;
            var $section = $('#section_id');
            var $hint = $('#section-scope-hint');
            $section.prop('disabled', false);
            $section.find('option[value=""]').prop('disabled', false);
            $hint.hide().text('');
            if (!classId) return;

            $.get(SCOPE_URL, { class_id: classId }, function(res) {
                if (res.scope === 'general') {
                    // Class uses one set for all sections → force "all sections".
                    $section.val('').prop('disabled', true);
                    $hint.text('This class assigns subjects to all sections — saving updates that shared set.').show();
                } else if (res.scope === 'section') {
                    // Class is per-section → block the "all sections" option.
                    $section.find('option[value=""]').prop('disabled', true);
                    $hint.text('This class assigns subjects per section — choose a specific section.').show();
                }
            });
        }

        $('#class_id').on('change', function() {
            var classId = $(this).val();
            loadSections(classId, null, function() { applyClassScope(classId); });
        });

        // On load: if a class is already chosen (after an error, or on edit), fetch
        // its sections (when not already server-rendered), keep the previously
        // selected section, then apply the scope lock.
        $(function () {
            var classId = $('#class_id').val();
            if (!classId) return;
            if ($('#section_id option').length <= 1) {
                loadSections(classId, preselectSection, function() { applyClassScope(classId); });
            } else {
                applyClassScope(classId);
            }
        });

        $('#subject-search').on('input', function() {
            var term = $(this).val().toLowerCase();
            $('.subject-card-wrap').each(function() {
                $(this).toggle($(this).data('search').indexOf(term) !== -1);
            });
        });

        $('#select-all-subjects').on('click', function() {
            $('.subject-card-wrap:visible .subject-check').prop('checked', true);
        });

        $('#clear-subjects').on('click', function() {
            $('.subject-check').prop('checked', false);
        });
    </script>
@endsection
