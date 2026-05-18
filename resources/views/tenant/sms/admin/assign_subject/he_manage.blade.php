@extends('tenant.sms.layouts.app')

@section('content')
<main class="app-main">

    {{-- Page Header --}}
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;background:rgba(139,92,246,.1);color:#8b5cf6;font-size:1.4rem;">
                        <i class="bi bi-journal-bookmark-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Assign Subjects</h4>
                        @if($currentLevel)
                            <span class="text-muted small">
                                Program: <strong>{{ $programs->firstWhere('id', request('program_id'))?->name ?? '—' }}</strong>
                                &nbsp;|&nbsp; Level: <strong>{{ $currentLevel->label }}</strong>
                            </span>
                        @else
                            <span class="text-muted small">Select a program and level to manage subject assignments</span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('admin.assign-subjects.index', ['tab' => 'he']) }}"
                   class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to List
                </a>
            </div>

            {{-- K-12 / HE Tab Switch --}}
            <ul class="nav nav-tabs border-0 mb-0" style="gap:.25rem">
                <li class="nav-item">
                    <a href="{{ route('admin.assign-subjects.create') }}"
                       class="nav-link fw-semibold px-4"
                       style="color:#6c757d">
                        <i class="bi bi-building me-1"></i>K-12 Classes
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.assign-subjects.he-manage') }}"
                       class="nav-link fw-semibold px-4 active"
                       style="background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#8b5cf6">
                        <i class="bi bi-mortarboard me-1"></i>Higher Education
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            {{-- Filter Card --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                    <i class="bi bi-funnel-fill text-primary"></i>
                    <h6 class="mb-0 fw-semibold">Select Program &amp; Level</h6>
                </div>
                <div class="card-body bg-light bg-opacity-50">
                    <form method="GET" action="{{ route('admin.assign-subjects.he-manage') }}" id="heFilterForm">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-mortarboard me-1"></i>Program <span class="text-danger">*</span>
                                </label>
                                <select name="program_id" id="he_program_id" class="form-select" required>
                                    <option value="">— Select Program —</option>
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog->id }}" {{ request('program_id') == $prog->id ? 'selected' : '' }}>
                                            {{ $prog->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-layers me-1"></i>Level / Semester <span class="text-danger">*</span>
                                </label>
                                <select name="level_id" id="he_level_id" class="form-select" required {{ $levels->isEmpty() ? 'disabled' : '' }}>
                                    <option value="">— Select Level —</option>
                                    @foreach($levels as $level)
                                        <option value="{{ $level->id }}" {{ request('level_id') == $level->id ? 'selected' : '' }}>
                                            {{ $level->label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-fill fw-semibold">
                                    <i class="bi bi-search me-1"></i>Load Subjects
                                </button>
                                <a href="{{ route('admin.assign-subjects.he-manage') }}"
                                   class="btn btn-outline-secondary flex-fill">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Subject Assignment Form (shown when program + level are selected) --}}
            @if(request()->filled('program_id') && request()->filled('level_id'))

                @if($assigned->isEmpty() && $unassigned->isEmpty() && $otherLevels->isEmpty())
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-journal-x text-muted" style="font-size:2.5rem;opacity:.4"></i>
                            <p class="text-muted mt-3 mb-1 fw-semibold">No subjects found for this program yet.</p>
                            <p class="text-muted small mb-3">Go to Higher Education &rarr; HE Subjects to add subjects first.</p>
                            <a href="{{ route('admin.higher-ed.subjects.index', ['program_id' => request('program_id')]) }}"
                               class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-plus-circle me-1"></i>Add HE Subjects
                            </a>
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.assign-subjects.he-save') }}">
                        @csrf
                        <input type="hidden" name="program_id" value="{{ request('program_id') }}">
                        <input type="hidden" name="level_id" value="{{ request('level_id') }}">

                        <div class="row g-4">

                            {{-- Assigned Subjects --}}
                            <div class="col-12">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <h6 class="mb-0 fw-semibold">
                                            Assigned to This Level
                                            <span class="badge bg-success bg-opacity-15 text-success ms-2" style="font-size:.72rem">
                                                {{ $assigned->count() }}
                                            </span>
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        @if($assigned->isEmpty())
                                            <p class="text-muted small mb-0">No subjects currently assigned to this level.</p>
                                        @else
                                            <div class="row g-2">
                                                @foreach($assigned as $subject)
                                                <div class="col-md-4 col-lg-3">
                                                    <label class="d-flex align-items-center gap-2 p-2 rounded-2 border border-success border-opacity-25 bg-success bg-opacity-10 cursor-pointer"
                                                           style="cursor:pointer;">
                                                        <input type="checkbox"
                                                               name="subject_ids[]"
                                                               value="{{ $subject->id }}"
                                                               checked
                                                               class="form-check-input mt-0 flex-shrink-0">
                                                        <div class="flex-grow-1 min-width-0">
                                                            <div class="small fw-semibold text-dark text-truncate">{{ $subject->name }}</div>
                                                            @if($subject->code)
                                                                <div class="text-muted" style="font-size:.7rem">{{ $subject->code }}</div>
                                                            @endif
                                                            @if($subject->credit_hour)
                                                                <span class="badge bg-success bg-opacity-15 text-success" style="font-size:.65rem">
                                                                    {{ $subject->credit_hour }} cr
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </label>
                                                </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Unassigned Subjects (available to add) --}}
                            @if($unassigned->isNotEmpty())
                            <div class="col-12">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                                        <i class="bi bi-plus-circle text-primary"></i>
                                        <h6 class="mb-0 fw-semibold">
                                            Available to Assign
                                            <span class="badge bg-primary bg-opacity-10 text-primary ms-2" style="font-size:.72rem">
                                                {{ $unassigned->count() }}
                                            </span>
                                        </h6>
                                        <div class="ms-auto d-flex gap-2">
                                            <button type="button" class="btn btn-xs btn-outline-primary" id="selectAllAvailable" style="font-size:.75rem;padding:2px 8px">
                                                <i class="bi bi-check2-all me-1"></i>Select All
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-secondary" id="deselectAllAvailable" style="font-size:.75rem;padding:2px 8px">
                                                <i class="bi bi-x-lg me-1"></i>Deselect All
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-2" id="availableSubjects">
                                            @foreach($unassigned as $subject)
                                            <div class="col-md-4 col-lg-3">
                                                <label class="d-flex align-items-center gap-2 p-2 rounded-2 border bg-white available-subject-label"
                                                       style="cursor:pointer;transition:background .15s,border-color .15s;">
                                                    <input type="checkbox"
                                                           name="subject_ids[]"
                                                           value="{{ $subject->id }}"
                                                           class="form-check-input mt-0 flex-shrink-0 available-checkbox">
                                                    <div class="flex-grow-1 min-width-0">
                                                        <div class="small fw-semibold text-dark text-truncate">{{ $subject->name }}</div>
                                                        @if($subject->code)
                                                            <div class="text-muted" style="font-size:.7rem">{{ $subject->code }}</div>
                                                        @endif
                                                        @if($subject->credit_hour)
                                                            <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size:.65rem">
                                                                {{ $subject->credit_hour }} cr
                                                            </span>
                                                        @endif
                                                    </div>
                                                </label>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            {{-- Subjects in Other Levels (info only, cannot check) --}}
                            @if($otherLevels->isNotEmpty())
                            <div class="col-12">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                                        <i class="bi bi-info-circle text-warning"></i>
                                        <h6 class="mb-0 fw-semibold">
                                            Assigned to Other Levels
                                            <span class="badge bg-warning bg-opacity-15 text-warning ms-2" style="font-size:.72rem">
                                                {{ $otherLevels->count() }}
                                            </span>
                                        </h6>
                                        <span class="text-muted small ms-auto">These subjects are already in another level. To move them here, remove them from the other level first.</span>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-2">
                                            @foreach($otherLevels as $subject)
                                            <div class="col-md-4 col-lg-3">
                                                <div class="d-flex align-items-center gap-2 p-2 rounded-2 border border-warning border-opacity-25 bg-warning bg-opacity-10"
                                                     style="opacity:.8;">
                                                    <i class="bi bi-lock-fill text-warning flex-shrink-0" style="font-size:.85rem"></i>
                                                    <div class="flex-grow-1 min-width-0">
                                                        <div class="small fw-semibold text-dark text-truncate">{{ $subject->name }}</div>
                                                        <div class="text-muted" style="font-size:.7rem">
                                                            In: {{ $subject->programLevel?->label ?? '—' }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                        </div>{{-- /row --}}

                        <div class="d-flex justify-content-end gap-3 mt-4">
                            <a href="{{ route('admin.assign-subjects.index', ['tab' => 'he']) }}"
                               class="btn btn-outline-secondary px-4">
                                <i class="bi bi-x-lg me-1"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-5 fw-semibold">
                                <i class="bi bi-check-circle-fill me-2"></i>Save Assignments
                            </button>
                        </div>
                    </form>
                @endif

            @endif

        </div>
    </div>

</main>
@endsection

@section('script')
<script>
$(document).ready(function () {

    // Load levels when program changes
    $('#he_program_id').on('change', function () {
        const programId = $(this).val();
        const $level = $('#he_level_id');

        $level.html('<option value="">Loading…</option>').prop('disabled', true);

        if (!programId) {
            $level.html('<option value="">— Select Level —</option>').prop('disabled', true);
            return;
        }

        $.get('{{ route('admin.assign-subjects.he-levels') }}', { program_id: programId }, function (rows) {
            let html = '<option value="">— Select Level —</option>';
            rows.forEach(row => html += `<option value="${row.id}">${row.label}</option>`);
            $level.html(html).prop('disabled', false);
        }).fail(function () {
            $level.html('<option value="">Failed to load levels</option>').prop('disabled', false);
        });
    });

    // Highlight available subjects on check
    $(document).on('change', '.available-checkbox', function () {
        const $label = $(this).closest('label');
        if ($(this).is(':checked')) {
            $label.addClass('border-primary bg-primary bg-opacity-10');
        } else {
            $label.removeClass('border-primary bg-primary bg-opacity-10');
        }
    });

    // Select all available
    $('#selectAllAvailable').on('click', function () {
        $('#availableSubjects .available-checkbox').each(function () {
            $(this).prop('checked', true).trigger('change');
        });
    });

    // Deselect all available
    $('#deselectAllAvailable').on('click', function () {
        $('#availableSubjects .available-checkbox').each(function () {
            $(this).prop('checked', false).trigger('change');
        });
    });

});
</script>
@endsection
