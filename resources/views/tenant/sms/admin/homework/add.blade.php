@extends('tenant.sms.layouts.app')

@section('style')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    <style>
        .section-checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 6px;
        }

        .section-check-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border: 2px solid #e5e7eb;
            border-radius: 20px;
            cursor: pointer;
            font-size: .8rem;
            font-weight: 600;
            color: #374151;
            background: #fff;
            transition: all .15s;
            user-select: none;
        }

        .section-check-pill:hover {
            border-color: #6366f1;
            background: #eef2ff;
            color: #4338ca;
        }

        .section-check-pill input[type="checkbox"] {
            display: none;
        }

        .section-check-pill.checked {
            border-color: #6366f1;
            background: #eef2ff;
            color: #4338ca;
        }

        .section-check-pill.all-pill.checked {
            border-color: #f59e0b;
            background: #fef3c7;
            color: #92400e;
        }

        #section-loading,
        #subject-loading-msg {
            display: none;
            font-size: .78rem;
            color: #6b7280;
        }
    </style>
@endsection

@section('content')
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center mb-4">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-secondary bg-opacity-10 text-secondary d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;">
                                <i class="bi bi-journal-plus"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-semibold text-dark">Add New Homework</h4>
                                <span class="text-muted small">
                                    <i class="bi bi-arrow-left me-1"></i>
                                    <a href="{{ url('admin/homework/homework') }}"
                                        class="text-muted text-decoration-none">Back to Homework List</a>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 text-end">
                        @canFeature('ai_homework')
                        <a href="{{ route('admin.homework.ai.create') }}"
                            class="btn btn-sm fw-semibold"
                            style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;">
                            <i class="bi bi-stars me-1"></i>Generate with AI
                        </a>
                        @endcanFeature
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                {{-- AI pre-fill banner --}}
                @if(session('ai_homework_content'))
                <div class="d-flex align-items-start gap-3 mb-4 p-3 rounded-3"
                     style="background:linear-gradient(135deg,#f5f3ff,#eef2ff);border:1.5px solid #c7d2fe;">
                    <div style="background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:50%;width:32px;height:32px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-stars text-white" style="font-size:.8rem;"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="color:#4338ca;">AI-Generated Content Loaded</div>
                        <div class="small text-muted">The description field below has been pre-filled with your AI draft. Fill in the class, subject, and dates, then save.</div>
                    </div>
                </div>
                @endif

                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                        <i class="bi bi-journal-plus text-secondary"></i>
                        <h6 class="mb-0 fw-semibold">Homework Details</h6>
                    </div>

                    <form method="POST" action="{{ url('admin/homework/homework/add') }}" enctype="multipart/form-data"
                        id="homework-form">
                        @csrf

                        {{-- Hidden field to carry selected section_ids as JSON --}}
                        <input type="hidden" name="section_ids" id="f-section-ids" value="">

                        <div class="card-body">
                            <div class="row g-4">

                                {{-- ── Step 1: Class / Program (K-12 or Higher Ed) ── --}}
                                <div class="col-12">
                                    @include('tenant.sms.admin._partials.he_filter', [
                                        'heClasses'  => $getClass,
                                        'hePrograms' => $programs ?? collect(),
                                        'heBatches'  => collect(),
                                    ])
                                    <script>
                                    function heOnClassChange(classId) {
                                        if (typeof loadSections === 'function') loadSections(classId);
                                    }
                                    // When HE program changes, load levels
                                    document.addEventListener('DOMContentLoaded', function() {
                                        const progSel = document.getElementById('he_program_id');
                                        if (progSel) {
                                            progSel.addEventListener('change', function() {
                                                heLoadLevels(this.value);
                                            });
                                        }
                                    });
                                    function heLoadLevels(programId) {
                                        const sel = document.getElementById('he-level-id');
                                        if (!sel) return;
                                        sel.innerHTML = '<option value="">Loading…</option>';
                                        document.getElementById('sel-subject').innerHTML = '<option value="">— Select level first —</option>';
                                        if (!programId) { sel.innerHTML = '<option value="">— Select level —</option>'; return; }
                                        fetch(`{{ route('admin.higher-ed.api.levels', ':p') }}`.replace(':p', programId))
                                            .then(r => r.json())
                                            .then(data => {
                                                sel.innerHTML = '<option value="">— Select level —</option>';
                                                (Array.isArray(data) ? data : (data.levels || [])).forEach(l => {
                                                    sel.innerHTML += `<option value="${l.id}">${l.label}</option>`;
                                                });
                                            })
                                            .catch(() => { sel.innerHTML = '<option value="">Error</option>'; });
                                    }
                                    function heLoadSubjectsForLevel(levelId) {
                                        const subSel = document.getElementById('sel-subject');
                                        if (!levelId) { subSel.innerHTML = '<option value="">— Select level first —</option>'; return; }
                                        subSel.innerHTML = '<option value="">Loading…</option>';
                                        fetch(`{{ url('admin/higher-ed/subjects/by-level') }}?level_id=${levelId}`)
                                            .then(r => r.json())
                                            .then(data => {
                                                subSel.innerHTML = '<option value="">— Select subject —</option>';
                                                (data.subjects || []).forEach(s => {
                                                    subSel.innerHTML += `<option value="${s.id}">${s.name}</option>`;
                                                });
                                            })
                                            .catch(() => { subSel.innerHTML = '<option value="">Error loading</option>'; });
                                    }
                                    </script>
                                    @error('class_id')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- ── Step 2a: Section pills (K-12 only) ── --}}
                                <div class="col-md-4 he-k12-field">
                                    <label class="form-label fw-semibold small text-secondary">
                                        Section
                                        <span class="text-muted" style="font-size:.7rem;">(select one or All)</span>
                                    </label>
                                    <div id="section-loading">
                                        <span class="spinner-border spinner-border-sm text-secondary me-1"></span>
                                        Loading sections…
                                    </div>
                                    <div class="section-checkbox-group" id="section-pills">
                                        <span class="text-muted small">Select a class first</span>
                                    </div>
                                </div>

                                {{-- ── Step 2b: Level selector (HE only) ── --}}
                                @if(($programs ?? collect())->isNotEmpty())
                                <div class="col-md-4 he-higher-field d-none">
                                    <label class="form-label fw-semibold small text-secondary">
                                        Semester / Year <span class="text-danger">*</span>
                                    </label>
                                    <select name="level_id" id="he-level-id" class="form-select"
                                            onchange="heLoadSubjectsForLevel(this.value)">
                                        <option value="">— Select level —</option>
                                    </select>
                                </div>
                                @endif

                                {{-- ── Step 3: Subject ── --}}
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">
                                        Subject <span class="text-danger">*</span>
                                    </label>

                                    <div id="subject-loading-msg">
                                        <span class="spinner-border spinner-border-sm text-secondary me-1"></span>
                                        Loading subjects…
                                    </div>

                                    <select name="subject_id" id="sel-subject"
                                        class="form-select @error('subject_id') is-invalid @enderror" required>
                                        <option value="">— Select class first —</option>
                                    </select>
                                    @error('subject_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Homework Date --}}
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">
                                        Homework Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" name="homework_date"
                                        class="form-control @error('homework_date') is-invalid @enderror"
                                        value="{{ old('homework_date', date('Y-m-d')) }}" required>
                                    @error('homework_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Submission Date --}}
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">
                                        Submission Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" name="submission_date"
                                        class="form-control @error('submission_date') is-invalid @enderror"
                                        value="{{ old('submission_date') }}" required>
                                    @error('submission_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Document Upload --}}
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">
                                        Attach Document <span class="text-muted">(optional)</span>
                                    </label>
                                    <input type="file" name="document_file"
                                        class="form-control @error('document_file') is-invalid @enderror"
                                        accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
                                    <div class="text-muted mt-1" style="font-size:.72rem;">
                                        Accepted: PDF, DOC, DOCX, PNG, JPG
                                    </div>
                                    @error('document_file')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Description --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small text-secondary">
                                        Description / Instructions <span class="text-danger">*</span>
                                        @if(session('ai_homework_content') && !old('message'))
                                            <span class="badge ms-2" style="background:#e0e7ff;color:#4338ca;font-size:.7rem;">
                                                <i class="bi bi-stars me-1"></i>AI Generated
                                            </span>
                                        @endif
                                    </label>
                                    <textarea name="message" id="compose_textarea" class="form-control @error('message') is-invalid @enderror" required>{{ old('message', session('ai_homework_content', '')) }}</textarea>
                                    @error('message')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                            </div>
                        </div>

                        <div class="card-footer border-top d-flex justify-content-between align-items-center py-3">
                            <span class="text-muted small">
                                <i class="bi bi-info-circle me-1"></i>Fields marked
                                <span class="text-danger">*</span> are required.
                            </span>
                            <div class="d-flex gap-2">
                                <a href="{{ url('admin/homework/homework') }}" class="btn btn-outline-secondary px-4">
                                    <i class="bi bi-x-circle me-1"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-secondary px-4 fw-semibold">
                                    <i class="bi bi-journal-plus me-2"></i>Assign Homework
                                </button>
                            </div>
                        </div>

                    </form>
                </div>

            </div>
        </div>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
    <script>
        $(document).ready(function() {

            // ── Summernote ───────────────────────────────────────────────
            $('#compose_textarea').summernote({
                height: 200,
                toolbar: [
                    ['style', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol']],
                    ['insert', ['link']],
                    ['view', ['fullscreen', 'codeview']]
                ]
            });

            // ── Before submit — encode checked sections into hidden field ─
            $('#homework-form').on('submit', function() {
                var checked = [];
                $('#section-pills input[type="checkbox"]:checked').each(function() {
                    checked.push($(this).val());
                });
                $('#f-section-ids').val(JSON.stringify(checked));
            });

            // ── STEP 1: Class changes ────────────────────────────────────
            $('#sel-class').on('change', function() {
                var classId = $(this).val();

                // Reset section pills and subject
                $('#section-pills').html('<span class="text-muted small">Loading…</span>');
                $('#sel-subject').html('<option value="">— Select class first —</option>').prop('disabled',
                    true);

                if (!classId) {
                    $('#section-pills').html('<span class="text-muted small">Select a class first</span>');
                    return;
                }

                // Load sections
                $('#section-loading').show();
                $.post('{{ url('admin/class_timetable/get_sections') }}', {
                    _token: '{{ csrf_token() }}',
                    class_id: classId
                }, function(res) {
                    $('#section-loading').hide();
                    buildSectionPills(res.sections || []);
                    // Load subjects immediately after sections load
                    loadSubjects(classId);
                });
            });

            // ── Build section pill checkboxes ────────────────────────────
            function buildSectionPills(sections) {
                var $container = $('#section-pills');
                $container.html('');

                if (sections.length === 0) {
                    // No sections — show "No Section" info, nothing to select
                    $container.html(
                        '<span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2">' +
                        '<i class="bi bi-info-circle me-1"></i>No sections for this class</span>'
                    );
                    return;
                }

                // Individual section pills
                sections.forEach(function(sec) {
                    var $pill = $(
                        '<label class="section-check-pill">' +
                        '<input type="checkbox" value="' + sec.id + '"> ' +
                        'Section ' + sec.name +
                        '</label>'
                    );
                    $container.append($pill);
                });

                // ── Pill toggle logic ────────────────────────────────────
                // Inside buildSectionPills — update the click handler
                $container.off('click', '.section-check-pill').on('click', '.section-check-pill', function(e) {
                    e.preventDefault();
                    var $pill = $(this);
                    var $checkbox = $pill.find('input[type="checkbox"]');
                    var isAll = $pill.hasClass('all-pill');

                    if (isAll) {
                        var willCheck = !$checkbox.prop('checked');
                        $checkbox.prop('checked', willCheck);
                        $pill.toggleClass('checked', willCheck);

                        if (willCheck) {
                            $container.find('.section-check-pill:not(.all-pill)').each(function() {
                                $(this).find('input').prop('checked', false);
                                $(this).removeClass('checked');
                            });
                        }
                    } else {
                        var willCheck = !$checkbox.prop('checked');
                        $checkbox.prop('checked', willCheck);
                        $pill.toggleClass('checked', willCheck);

                        $container.find('.all-pill input').prop('checked', false);
                        $container.find('.all-pill').removeClass('checked');

                        var anyChecked = $container.find('.section-check-pill:not(.all-pill) input:checked')
                            .length > 0;
                        if (!anyChecked) {
                            $container.find('.all-pill input').prop('checked', true);
                            $container.find('.all-pill').addClass('checked');
                        }
                    }

                    // ── Reload subjects based on new section selection ──
                    var classId = $('#sel-class').val();
                    if (classId) {
                        loadSubjects(classId, null); // null = auto-detect from checked pills
                    }
                });
            }

            // ── Load subjects ────────────────────────────────────────────
            // ── Load subjects based on class + selected section ──────────
            function loadSubjects(classId, sectionId) {
                $('#subject-loading-msg').show();
                $('#sel-subject').hide();

                // Determine which section to send
                var sendSection = '';
                if (sectionId && sectionId !== 'all') {
                    sendSection = sectionId;
                } else {
                    // Check if any individual pill is checked
                    var checkedIndividual = [];
                    $('#section-pills .section-check-pill:not(.all-pill) input:checked').each(function() {
                        checkedIndividual.push($(this).val());
                    });
                    // If exactly one individual section checked, filter by it
                    // If multiple or All, send empty (get all subjects)
                    if (checkedIndividual.length === 1) {
                        sendSection = checkedIndividual[0];
                    }
                }

                $.post('{{ url('admin/homework/ajax_get_subject') }}', {
                    _token: '{{ csrf_token() }}',
                    class_id: classId,
                    section_id: sendSection
                }, function(res) {
                    $('#subject-loading-msg').hide();
                    $('#sel-subject')
                        .show()
                        .prop('disabled', false)
                        .html(res.subject_html);
                }).fail(function() {
                    $('#subject-loading-msg').hide();
                    $('#sel-subject')
                        .show()
                        .prop('disabled', false)
                        .html('<option value="">Failed to load subjects</option>');
                });
            }

        });
    </script>
@endsection
