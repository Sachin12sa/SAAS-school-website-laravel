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
        // Section to re-select after load (preserves the choice when a validation
        // error bounces us back, and on the edit page).
        var preselectSection = @json((string) old('section_id', $assignment?->section_id ?? ''));

        function loadSections(classId, selectId) {
            var $section = $('#section_id');
            if (!classId) {
                $section.html('<option value="">General / all sections</option>');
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
            });
        }

        $('#class_id').on('change', function() {
            loadSections($(this).val(), null);
        });

        // On load: if a class is already chosen (after an error, or on edit) and the
        // section list isn't already populated server-side, fetch it and keep the
        // previously selected section.
        $(function () {
            var classId = $('#class_id').val();
            if (classId && $('#section_id option').length <= 1) {
                loadSections(classId, preselectSection);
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
