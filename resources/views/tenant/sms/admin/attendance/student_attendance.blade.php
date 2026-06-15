@extends('tenant.sms.layouts.app')
@section('content')
    <x-attendance.styles />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div class="attendance-page">
        <div class="app-content-header">
            <div class="container-fluid">

                <div class="row align-items-center mb-4">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;">
                                <i class="bi bi-person-check-fill"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-semibold text-dark">Student Attendance</h4>
                                <span class="text-muted small">Select a class and date to mark attendance</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 d-flex justify-content-sm-end mt-3 mt-sm-0">
                        <x-export-actions :export-url="route('admin.attendance.student.export')" />
                    </div>
                </div>

                {{-- Filter --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                        <i class="bi bi-funnel-fill text-success"></i>
                        <h6 class="mb-0 fw-semibold">Select Class &amp; Date</h6>
                    </div>
                    <div class="card-body bg-light bg-opacity-50">
                        <form method="GET" action="{{ route('admin.attendance.student') }}">
                            <div class="row g-3 align-items-end">

                                {{-- K-12 Class / Higher Ed Program filter --}}
                                <div class="col-md-4" style="padding-bottom:25px">
                                    @include('tenant.sms.admin._partials.he_filter', [
                                        'heClasses'  => $getClass,
                                        'hePrograms' => $programs ?? collect(),
                                        'heBatches'  => $heBatches ?? collect(),
                                    ])
                                    <script>
                                    function heOnClassChange(classId) {
                                        const wrap = document.getElementById('att-section-wrap');
                                        const sec  = document.getElementById('getSection');
                                        if (!wrap || !sec) return;
                                        if (!classId) { wrap.style.display = 'none'; sec.innerHTML = '<option value="">— Select Section —</option>'; return; }
                                        fetch(`{{ route('admin.examination.ajax.sections') }}?class_id=${classId}`)
                                            .then(r => r.json())
                                            .then(data => {
                                                sec.innerHTML = '<option value="">— Select Section —</option>';
                                                (data || []).forEach(s => sec.innerHTML += `<option value="${s.id}">${s.name}</option>`);
                                                wrap.style.display = data.length ? '' : 'none';
                                            });
                                    }
                                    </script>
                                </div>

                                <div class="col-md-3 he-k12-field {{ request('he_mode') === 'higher_ed' ? 'd-none' : '' }}"
                                     id="att-section-wrap"
                                     style="{{ $classHasSections ? '' : 'display:none' }}">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-diagram-3 me-1"></i>Section <span class="text-danger">*</span>
                                    </label>
                                    <select name="section_id" id="getSection" class="form-select">
                                        <option value="">— Select Section —</option>
                                        @foreach (($selectedClass?->activeSections ?? collect()) as $section)
                                            <option value="{{ $section->id }}" {{ request('section_id') == $section->id ? 'selected' : '' }}>
                                                {{ $section->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-calendar3 me-1"></i>Attendance Date <span class="text-danger">*</span>
                                    </label>
                                    <x-bs-date-input name="attendance_date" id="attendance_date" required
                                        value="{{ request('attendance_date') }}" class="form-control" />
                                </div>

                                <div class="col-md-2 d-flex gap-2" style="padding-bottom:25px">
                                    <button type="submit" class="btn btn-success flex-fill fw-semibold">
                                        <i class="bi bi-search me-1"></i>Load Students
                                    </button>
                                    <a href="{{ route('admin.attendance.student') }}"
                                        class="btn btn-outline-secondary flex-fill">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                    </a>
                                </div>

                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        {{-- AJAX message banner --}}
        <div id="ajax-response-message" class="alert mx-3" style="display:none;"></div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                @if ((!empty(request('class_id')) && !empty(request('attendance_date')) && (! $classHasSections || request('section_id'))) || ($isHE && !empty(request('program_id')) && !empty(request('attendance_date'))))
                    <x-attendance.summary-cards :summary="$summary" :types="$attendanceTypes" />

                    <div class="card border-0 shadow-sm">
                        <div
                            class="card-header border-bottom d-flex align-items-center justify-content-between py-3">
                            <h6 class="mb-0 fw-semibold">
                                <i class="bi bi-person-check-fill me-2 text-success"></i>Mark Attendance
                            </h6>
                            <div class="d-flex align-items-center gap-2">
                                @if (request('class_id'))
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-3">
                                        <i class="bi bi-building me-1"></i>
                                        {{ $getClass->firstWhere('id', request('class_id'))->name ?? '' }}
                                    </span>
                                @endif
                                @if (request('section_id'))
                                    <span class="badge bg-info bg-opacity-10 text-info px-3">
                                        <i class="bi bi-diagram-3 me-1"></i>
                                        {{ $selectedClass?->activeSections?->firstWhere('id', (int) request('section_id'))?->name ?? 'Section' }}
                                    </span>
                                @endif
                                <span class="badge bg-success bg-opacity-10 text-success px-3">
                                    <i class="bi bi-calendar3 me-1"></i>
                                    {{ bs_date(request('attendance_date'), 'd M Y') }}
                                </span>
                            </div>
                        </div>

                        {{-- Quick-mark all buttons --}}
                        <div class="px-4 py-2 border-bottom bg-light d-flex align-items-center gap-3 flex-wrap">
                            <span class="text-muted small fw-semibold">Mark All:</span>
                            <button type="button" class="btn btn-sm btn-outline-success mark-all-btn" data-val="1">
                                <i class="bi bi-check-all me-1"></i>Present
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger mark-all-btn" data-val="2">
                                <i class="bi bi-x-circle me-1"></i>Absent
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning mark-all-btn" data-val="3">
                                <i class="bi bi-clock me-1"></i>Late
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info mark-all-btn" data-val="4">
                                <i class="bi bi-calendar2-half me-1"></i>Half Day
                            </button>
                            <button type="button" class="btn btn-sm btn-success ms-auto" id="saveAllAttendance">
                                <i class="bi bi-save me-1"></i>Save All
                            </button>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr class="table-light text-uppercase text-secondary"
                                            style="font-size:.72rem;letter-spacing:.05em;">
                                            <th class="ps-4" width="60">#</th>
                                            <th>Student</th>
                                            <th>Mark Attendance</th>
                                            <th style="width:220px;">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if (!empty($getStudent) && $getStudent->count() > 0)
                                            @foreach ($getStudent as $value)
                                                @php
                                                    $attendance_type = '';
                                                    $attendance_remarks = '';
                                                    $getAttendance = $value->getAttendance(
                                                        $value->id,
                                                        request()->filled('class_id') ? (int) request('class_id') : null,
                                                        request('attendance_date'),
                                                    );
                                                    if (!empty($getAttendance->attendance_type)) {
                                                        $attendance_type = $getAttendance->attendance_type;
                                                        $attendance_remarks = $getAttendance->remarks ?? '';
                                                    }
                                                @endphp
                                                <tr id="row-{{ $value->id }}">
                                                    <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>

                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            @if (!empty($value->profile_pic))
                                                                <img src="{{ url('storage/' . $value->profile_pic) }}"
                                                                    class="rounded-circle flex-shrink-0"
                                                                    style="width:34px;height:34px;object-fit:cover;">
                                                            @else
                                                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                                                    style="width:34px;height:34px;font-size:.78rem;">
                                                                    {{ strtoupper(substr($value->name, 0, 1)) }}{{ strtoupper(substr($value->last_name ?? '', 0, 1)) }}
                                                                </div>
                                                            @endif
                                                            <div>
                                                                <div class="fw-semibold small text-dark">
                                                                    {{ $value->name }} {{ $value->last_name }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>

                                                    <td>
                                                        @php $options = $attendanceTypes; @endphp
                                                        <div class="d-flex flex-wrap gap-2">
                                                            @foreach ($options as $val => $opt)
                                                                <label
                                                                    class="att-label d-flex align-items-center gap-1 px-3 py-1 rounded-pill border"
                                                                    style="cursor:pointer;font-size:.8rem;transition:all .15s ease;"
                                                                    data-color="{{ $opt['color'] }}">
                                                                    <input type="radio" class="SaveAttendance d-none"
                                                                        name="attendance{{ $value->id }}"
                                                                        value="{{ $val }}"
                                                                        data-student-id="{{ $value->id }}"
                                                                        {{ $attendance_type == $val ? 'checked' : '' }}>
                                                                    <i class="bi bi-circle-fill"
                                                                        style="font-size:.45rem;"></i>
                                                                    {{ $opt['label'] }}
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </td>

                                                    <td>
                                                        <input type="text"
                                                               class="form-control form-control-sm att-remark"
                                                               data-student-id="{{ $value->id }}"
                                                               value="{{ $attendance_remarks }}"
                                                               placeholder="Optional note…"
                                                               maxlength="500">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="4" class="text-center py-5">
                                                    <i class="bi bi-people d-block mb-2 text-muted"
                                                        style="font-size:2.5rem;opacity:.3;"></i>
                                                    <div class="fw-semibold small text-muted">No students found in this
                                                        class</div>
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                @endif
                @if (!empty(request('class_id')) && !empty(request('attendance_date')) && $classHasSections && !request('section_id'))
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-diagram-3 d-block mb-2 text-muted" style="font-size:2.5rem;opacity:.35;"></i>
                            <div class="fw-semibold small text-muted">Please select a section for this class.</div>
                            <div class="text-muted" style="font-size:.78rem;">This class has sections, so attendance is marked section-wise.</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        .att-label {
            background: #f8f9fa;
            color: #555;
            user-select: none;
        }

        .att-label:hover {
            filter: brightness(.95);
        }

        .att-label.active-success {
            background: rgba(25, 135, 84, .12) !important;
            border-color: rgba(25, 135, 84, .5) !important;
            color: #198754 !important;
            font-weight: 600;
        }

        .att-label.active-danger {
            background: rgba(220, 53, 69, .12) !important;
            border-color: rgba(220, 53, 69, .5) !important;
            color: #dc3545 !important;
            font-weight: 600;
        }

        .att-label.active-warning {
            background: rgba(255, 193, 7, .18) !important;
            border-color: rgba(255, 193, 7, .6) !important;
            color: #856404 !important;
            font-weight: 600;
        }

        .att-label.active-info {
            background: rgba(13, 202, 240, .12) !important;
            border-color: rgba(13, 202, 240, .5) !important;
            color: #087990 !important;
            font-weight: 600;
        }
    </style>

@endsection

@section('script')
    <script>
        function showAjaxMessage(message, type) {
            const $msg = $('#ajax-response-message');
            $msg.removeClass('alert-success alert-danger')
                .addClass('alert alert-' + type)
                .html(message).stop(true, true).hide().fadeIn();
            setTimeout(() => $msg.fadeOut(), 4000);
        }

        const colorMap = {
            1: 'success',
            2: 'danger',
            3: 'warning',
            4: 'info'
        };
        const classSections = @json($getClass->mapWithKeys(fn($class) => [$class->id => $class->activeSections->map(fn($section) => ['id' => $section->id, 'name' => $section->name])->values()]));
        const selectedSectionId = '{{ request('section_id') }}';

        function syncSectionFilter() {
            const classId = $('#getClass').val();
            const sections = classSections[classId] || [];
            const $wrap = $('#sectionFilterWrap');
            const $section = $('#getSection');

            $section.empty().append('<option value="">— Select Section —</option>');
            sections.forEach((section) => {
                const selected = String(section.id) === String(selectedSectionId) ? 'selected' : '';
                $section.append(`<option value="${section.id}" ${selected}>${section.name}</option>`);
            });

            if (sections.length) {
                $wrap.show();
                $section.attr('required', 'required');
            } else {
                $wrap.hide();
                $section.removeAttr('required').val('');
            }
        }

        function applyLabel($radio) {
            const $allLabels = $radio.closest('td').find('.att-label');
            $allLabels.removeClass('active-success active-danger active-warning active-info');
            $radio.closest('.att-label').addClass('active-' + colorMap[$radio.val()]);
        }

        // Apply active state on page load for pre-checked radios
        $(document).ready(function() {
            syncSectionFilter();
            $('.SaveAttendance:checked').each(function() {
                applyLabel($(this));
            });
        });

        $(document).on('change', '#getClass', function() {
            $('#getSection').val('');
            syncSectionFilter();
        });

        // Mark-all buttons → set every radio, then ONE bulk save (no per-student spam)
        $(document).on('click', '.mark-all-btn', function() {
            const val = $(this).data('val');
            $('.SaveAttendance[value="' + val + '"]').each(function() {
                $(this).prop('checked', true);
                applyLabel($(this));
            });
            saveBulkAttendance();
        });

        // Explicit "Save All" button (after manual per-row edits)
        $(document).on('click', '#saveAllAttendance', function() {
            saveBulkAttendance();
        });

        // Collect every selected row and save in ONE request.
        function saveBulkAttendance() {
            const he_mode = $('input[name="he_mode"]:checked').val() || 'k12';
            if (he_mode === 'higher_ed') {
                // HE uses its own subject-wise flow; fall back to per-student here.
                $('.SaveAttendance:checked').each(function() {
                    saveAttendance($(this), $(this).closest('tr').find('.att-remark').val());
                });
                return;
            }

            const class_id        = $('#he_class_id').val() || $('select[name="class_id"]').val();
            const section_id      = $('#getSection').val();
            const attendance_date = $('input[name="attendance_date"]').val();

            if (!class_id || !attendance_date) {
                showAjaxMessage('Please select class and date first.', 'danger');
                return;
            }

            const entries = [];
            $('.SaveAttendance:checked').each(function() {
                entries.push({
                    student_id: $(this).data('student-id'),
                    attendance_type: $(this).val(),
                    remarks: $(this).closest('tr').find('.att-remark').val() || ''
                });
            });
            if (!entries.length) {
                showAjaxMessage('No students marked yet.', 'danger');
                return;
            }

            $.ajax({
                type: 'POST',
                url: '{{ route('admin.attendance.student.save-bulk') }}',
                data: { _token: '{{ csrf_token() }}', class_id, section_id, attendance_date, entries },
                dataType: 'json',
                success: function(data) {
                    showAjaxMessage(data.message, 'success');
                    if (data.notice) showAjaxMessage(data.notice, 'warning');
                    if (data.summary) updateSummaryCards(data.summary);
                },
                error: function(xhr) {
                    const msg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) || 'A server error occurred.';
                    showAjaxMessage(msg, 'danger');
                }
            });
        }

        // Individual change
        $(document).on('change', '.SaveAttendance', function() {
            applyLabel($(this));
            const remarkVal = $(this).closest('tr').find('.att-remark').val();
            saveAttendance($(this), remarkVal);
        });

        // Remarks blur — save only if type is already picked
        $(document).on('blur', '.att-remark', function() {
            const studentId = $(this).data('student-id');
            const $radio = $('.SaveAttendance[data-student-id="'+studentId+'"]:checked');
            if (!$radio.length) return;
            saveAttendance($radio, $(this).val());
        });

        function saveAttendance($radio, remarks) {
            const student_id      = $radio.data('student-id');
            const attendance_type = $radio.val();
            const attendance_date = $('input[name="attendance_date"]').val();
            const he_mode         = $('input[name="he_mode"]:checked').val() || 'k12';
            const isHE            = he_mode === 'higher_ed';
            const class_id        = isHE ? null : ($('#he_class_id').val() || $('select[name="class_id"]').val());
            const section_id      = isHE ? null : $('#getSection').val();
            const program_id      = isHE ? $('#he_program_id').val() : null;

            if (!isHE && !class_id) {
                showAjaxMessage('Please select class and date first.', 'danger');
                return;
            }
            if (isHE && !program_id) {
                showAjaxMessage('Please select a program and date first.', 'danger');
                return;
            }
            if (!attendance_date) {
                showAjaxMessage('Please select an attendance date.', 'danger');
                return;
            }

            $.ajax({
                type: 'POST',
                url: '{{ route('admin.attendance.student.save') }}',
                data: {
                    _token: '{{ csrf_token() }}',
                    student_id: student_id,
                    attendance_type: attendance_type,
                    remarks: remarks || '',
                    class_id: class_id || 0,
                    section_id: section_id,
                    program_id: program_id,
                    he_mode: he_mode,
                    attendance_date: attendance_date
                },
                dataType: 'json',
                success: function(data) {
                    showAjaxMessage(data.message, 'success');
                    if (data.summary) updateSummaryCards(data.summary);
                },
                error: function(xhr) {
                    const msg = (xhr.status === 422 && xhr.responseJSON) ?
                        xhr.responseJSON.message :
                        'A server error occurred. Please try again.';
                    showAjaxMessage(msg, 'danger');
                }
            });
        }

        function updateSummaryCards(summary) {
            const labels = {
                Marked: summary.marked || 0,
                Unmarked: summary.unmarked || 0,
                Present: summary.types?.[1] || 0,
                Absent: summary.types?.[2] || 0,
                Late: summary.types?.[3] || 0,
                'Half Day': summary.types?.[4] || 0
            };

            Object.entries(labels).forEach(([label, value]) => {
                const el = document.querySelector(`[data-summary-label="${label}"]`);
                if (el) el.textContent = value;
            });
        }
    </script>
@endsection
