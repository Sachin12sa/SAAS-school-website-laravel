@props([
    'title',
    'rows',
    'mode' => 'student',
    'searchUrl' => null,
    'exportUrl' => null,
    'createUrl' => null,
    'createText' => 'Add',
    'accent' => 'primary',
    'idCardTemplates' => collect(),
    'certificateTemplates' => collect(),
    'certificatePrintUrl' => null,
    'certificateIdsName' => 'student_ids',
    'createPermission' => null,
    'exportPermission' => null,
    'emptyMsg' => 'No records found.',
    // Teacher isolation: when true, hides ALL tabs and exports
    // Pass true from the view when the logged-in user is a teacher (user_type=2)
    'teacherMode' => false,
    'assignedClassNames' => '',  // e.g. "Grade 1A, Grade 2B" — shown in banner
])

@php
    $uid = 'people_' . \Illuminate\Support\Str::random(8);
    $total = $rows && method_exists($rows, 'total') ? $rows->total() : (is_countable($rows) ? count($rows) : 0);
    $peopleUser = auth()->user();
    $peopleLabel = match ($mode) {
        'student' => 'Student',
        'parent' => 'Parent',
        default => 'Employee',
    };
    $peopleSearchPlaceholder = match ($mode) {
        'student' => 'Search students by name, roll number, admission number, or phone',
        'parent' => 'Search parents by name, email, or phone',
        default => 'Search employees by name, email, username, or phone',
    };
    $emailGroup = match ($mode) {
        'employee' => 2,
        'student' => 3,
        'parent' => 4,
        default => null,
    };
    $peopleCanAny = fn ($permissions): bool => ! $permissions
        || ($peopleUser?->user_type == 1)
        || ($peopleUser?->canAccessAny((array) $permissions) ?? false);
    $canExportPeople = $peopleCanAny($exportPermission);
    $canCreatePeople = $peopleCanAny($createPermission);
    $canSendSms = $peopleCanAny('send_sms');
    $canNotify = $peopleCanAny('notification');
    $canCredentials = match ($mode) {
        'student' => $peopleCanAny(['student_password_view', 'student_reset_password', 'student_add_update']),
        'employee' => $peopleCanAny(['staff_password_view', 'create_user']),
        default => false,
    };
    $canIdCardPrint = match ($mode) {
        'student' => $peopleCanAny(['card_print', 'students_id_card_builder']),
        'employee' => $peopleCanAny(['card_print', 'staff_id_card_builder']),
        default => false,
    };
    $canCertificatePrint = $peopleCanAny('certificate_print');
    $canExamPrint = $peopleCanAny('exams');
    $canResultPrint = $peopleCanAny('result');
    $canDocumentUpload = $peopleCanAny('document_upload');
    $canRemarks = $peopleCanAny(['merit', 'student_record_report', 'staff_view_only']);
    $canLeaveNote = $peopleCanAny(['staff_assigned', 'all_staffs']);
    $canManageStudents = $peopleCanAny(['student_add_update', 'left_pass_out_students']);
    $canManageEmployees = $peopleCanAny('create_user');

    // ── Teacher isolation rule ────────────────────────────────────────────────
    // user_type=2 (teacher/employee) in student mode: block ALL exports, ALL tabs.
    // Only view details of assigned students allowed.
    // This is a HARD UI rule — cannot be overridden by individual permissions.
    $isTeacherMode = $teacherMode
        || ((int) ($peopleUser?->user_type) === 2 && $mode === 'student');

    // If teacher mode: force all action capabilities to false
    if ($isTeacherMode) {
        $canExportPeople    = false;
        $canCreatePeople    = false;
        $canSendSms         = false;
        $canCredentials     = false;
        $canNotify          = false;
        $canIdCardPrint     = false;
        $canCertificatePrint= false;
        $canExamPrint       = false;
        $canResultPrint     = false;
        $canDocumentUpload  = false;
        $canRemarks         = false;
        $canLeaveNote       = false;
        $canManageStudents  = false;
        $canManageEmployees = false;
    }
@endphp

@section('style')
@parent
<style>
    .people-shell {
        --people-surface:#fff;
        --people-surface-2:#f6f8fb;
        --people-border:#dfe5ee;
        --people-soft-border:#e7ecf3;
        --people-text:#2b2f36;
        --people-muted:#667085;
        --people-subtle:#858b95;
        --people-hover:#f8fbff;
        padding:20px 24px 26px;
    }
    html.dark .people-shell {
        --people-surface:rgba(15,23,42,.78);
        --people-surface-2:rgba(255,255,255,.06);
        --people-border:rgba(255,255,255,.13);
        --people-soft-border:rgba(255,255,255,.09);
        --people-text:#f8fafc;
        --people-muted:rgba(255,255,255,.74);
        --people-subtle:rgba(255,255,255,.58);
        --people-hover:rgba(14,165,233,.09);
    }
    .people-panel { background:var(--people-surface); border:1px solid var(--people-border); border-radius:8px; box-shadow:0 8px 24px rgba(15,23,42,.08); overflow:hidden; color:var(--people-text); }
    .people-actions { padding:14px; border-bottom:1px solid var(--people-soft-border); }
    .people-tabs { display:inline-flex; gap:6px; padding:7px; background:var(--people-surface-2); border-radius:8px; }
    .people-tab { border:0; background:transparent; color:var(--people-muted); min-height:38px; padding:0 18px; border-radius:7px; font-weight:700; display:inline-flex; align-items:center; gap:8px; }
    .people-tab.active { background:var(--people-surface); color:#2774ff; box-shadow:inset 0 0 0 2px #1372df, 0 2px 7px rgba(19,114,223,.14); }
    .people-action-row { display:none; align-items:center; flex-wrap:wrap; gap:10px; padding:16px 12px 4px; }
    .people-action-row.active { display:flex; }
    .people-action-label { color:var(--people-subtle); font-size:1rem; font-weight:600; margin-right:8px; }
    /* ── Cross-page selection bar ── */
    .people-selectionbar { display:none; align-items:center; flex-wrap:wrap; gap:12px; margin-top:14px; padding:10px 14px; border-radius:9px;
        background:rgba(39,116,255,.08); border:1px solid rgba(39,116,255,.28); color:var(--people-text); font-weight:650; }
    .people-selectionbar.show { display:flex; }
    .people-selectionbar .bi { color:#2774ff; }
    .people-selectionbar .people-sel-count { font-weight:800; color:#2774ff; }
    .people-selectionbar .people-sel-hint { color:var(--people-subtle); font-weight:600; font-size:.84rem; }
    .people-sel-clear { margin-left:auto; border:1px solid var(--people-border); background:var(--people-surface); color:var(--people-muted);
        height:32px; padding:0 14px; border-radius:7px; font-weight:700; cursor:pointer; }
    .people-sel-clear:hover { border-color:#e0483d; color:#e0483d; }
    html.dark .people-selectionbar { background:rgba(39,116,255,.14); border-color:rgba(96,165,250,.4); }
    .people-pill, .people-action-row select, .people-action-row input[type="date"] { height:36px; border:1px solid var(--people-border) !important; background:var(--people-surface) !important; color:var(--people-muted) !important; border-radius:8px; padding:0 12px; font-weight:650; }
    .people-action-row select option { background:var(--people-surface); color:var(--people-text); }
    .people-pill { display:inline-flex; align-items:center; gap:7px; text-decoration:none; }
    .people-pill.primary { background:#4d7cff; color:#fff; border-color:#4d7cff; }
    .people-filters { padding:16px 0 0; }
    /* ── Filter form: selects, inputs and reset button inside the filter bar ── */
    .people-filters select,
    .people-filters .form-select,
    .people-filters .form-control,
    .people-filters input:not([type="submit"]) {
        height: 42px !important;
        border: 1px solid var(--people-border) !important;
        background: var(--people-surface) !important;
        color: var(--people-text) !important;
        border-radius: 8px !important;
        padding: 0 12px !important;
    }
    .people-filters select option,
    .people-filters .form-select option {
        background: var(--people-surface);
        color: var(--people-text);
    }
    .people-filters select::placeholder,
    .people-filters .form-control::placeholder { color: var(--people-muted) !important; }
    .people-filters select:focus,
    .people-filters .form-select:focus,
    .people-filters .form-control:focus {
        border-color: #0d9488 !important;
        box-shadow: 0 0 0 3px rgba(13,148,136,.18) !important;
        outline: none;
    }
    .people-search { position:relative; }
    .people-search .bi-search { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:#98a2b3; }
    .people-search input { height:42px; padding-left:44px; border-radius:8px; border:1px solid var(--people-border) !important; background:var(--people-surface) !important; color:var(--people-text) !important; }
    .people-table { width:100%; min-width:1120px; }
    .people-table thead th { padding:11px 14px; border-bottom:1px solid var(--people-soft-border); color:var(--people-muted); font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; background:var(--people-surface); white-space:nowrap; }
    .people-table tbody td { padding:12px 14px; border-bottom:1px solid var(--people-soft-border); vertical-align:middle; color:var(--people-text); }
    .people-table tbody tr:hover { background:var(--people-hover); }
    /* ── Custom checkbox — beats Bootstrap specificity ── */
    .people-shell input[type="checkbox"].people-check,
    .people-shell input[type="checkbox"].form-check-input.people-check {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        width: 20px !important;
        height: 20px !important;
        min-width: 20px !important;
        padding: 0 !important;
        border: 2.5px solid #374151 !important;   /* dark grey — visible on white */
        border-radius: 5px !important;
        background-color: #fff !important;
        background-image: none !important;
        cursor: pointer !important;
        position: relative !important;
        transition: background .15s, border-color .15s !important;
        vertical-align: middle !important;
        flex-shrink: 0 !important;
    }
    .people-shell input[type="checkbox"].people-check:hover {
        border-color: #2563eb !important;
        background-color: #eff6ff !important;
    }
    .people-shell input[type="checkbox"].people-check:checked {
        background-color: #2563eb !important;
        border-color: #2563eb !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='none' stroke='%23fff' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round' d='M4 10l4 4 8-8'/%3E%3C/svg%3E") !important;
        background-size: 13px !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
    }
    .people-shell input[type="checkbox"].people-check:indeterminate {
        background-color: #2563eb !important;
        border-color: #2563eb !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='none' stroke='%23fff' stroke-width='2.5' stroke-linecap='round' d='M4 10h12'/%3E%3C/svg%3E") !important;
        background-size: 13px !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
    }
    /* Dark mode overrides */
    html.dark .people-shell input[type="checkbox"].people-check {
        background-color: #1e293b !important;
        border-color: #94a3b8 !important;
    }
    html.dark .people-shell input[type="checkbox"].people-check:hover {
        border-color: #60a5fa !important;
        background-color: #1e3a5f !important;
    }
    html.dark .people-shell input[type="checkbox"].people-check:checked,
    html.dark .people-shell input[type="checkbox"].people-check:indeterminate {
        background-color: #3b82f6 !important;
        border-color: #3b82f6 !important;
    }
    /* Column width */
    .people-table th:first-child,
    .people-table td:first-child { width: 48px; text-align: center; padding-left: 14px !important; }
    .people-avatar { width:54px; height:54px; object-fit:cover; border-radius:50%; background:#f2f4f7; }
    .people-avatar-fallback { width:54px; height:54px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:800; color:#0d9488; background:#ddf7f2; }
    .people-name { font-weight:800; color:var(--people-text); }
    .people-muted { color:var(--people-subtle); font-size:.82rem; font-weight:600; }
    .people-chip { display:inline-flex; align-items:center; min-height:28px; padding:0 12px; border-radius:7px; font-size:.78rem; font-weight:800; background:#eef4ff; color:#2774ff; }
    .people-chip.green { background:#eefdf6; color:#12b76a; border:1px solid #c9f2dd; }
    .people-chip.orange { background:#fff0da; color:#fb7d24; }
    .people-chip.red { background:#fef3f2; color:#e0483d; border:1px solid #fbd5d0; }
    button.people-chip { cursor:pointer; transition:filter .12s, opacity .12s; font-family:inherit; }
    button.people-chip:hover { filter:brightness(.97); }
    button.people-chip.is-busy { opacity:.55; pointer-events:none; }
    .people-login-mask { display:inline-flex; align-items:center; justify-content:space-between; min-width:180px; gap:12px; padding:6px 10px; background:var(--people-surface-2); border-radius:7px; }
    .people-row-actions { display:flex; flex-direction:column; gap:7px; align-items:flex-start; }
    .people-mini-btn { min-width:92px; height:32px; border-radius:7px; padding:0 12px; display:inline-flex; align-items:center; justify-content:center; gap:6px; font-weight:800; font-size:.82rem; }
    @media (max-width: 768px) {
        .people-shell { padding: 14px; }
        .people-tabs { width:100%; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); }
        .people-tab { justify-content:center; padding:0 10px; }
    }
    /* Teacher mode: hide master checkbox column and export area */
    .people-shell.teacher-mode .people-master-check,
    .people-shell.teacher-mode .people-row-check { display: none !important; }
    .people-shell.teacher-mode th:first-child,
    .people-shell.teacher-mode td:first-child { width: 0 !important; padding: 0 !important; overflow: hidden !important; }
</style>
@endsection

<div class="app-content people-shell {{ $isTeacherMode ? 'teacher-mode' : '' }}" id="{{ $uid }}"
     data-print-title="{{ $title }}" data-print-date="{{ bs_date(now()) }}">
    <div class="container-fluid">
        <x-alert />

        <div class="people-panel">
            <div class="people-actions">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h4 class="mb-1 fw-bold">{{ $title }}</h4>
                        <div class="people-muted">Total {{ \Illuminate\Support\Str::plural($peopleLabel, $total) }}: <span class="text-primary fw-bold">{{ $total }}</span></div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if($exportUrl && $canExportPeople)
                            <x-export-actions :export-url="$exportUrl" />
                        @endif
                        @if($createUrl && $canCreatePeople)
                            <a href="{{ $createUrl }}" class="btn btn-{{ $accent }} px-4">
                                <i class="bi bi-plus-circle me-1"></i>{{ $createText }}
                            </a>
                        @endif
                    </div>
                </div>

                @if($isTeacherMode)
                {{-- ── TEACHER VIEW NOTICE ─────────────────────────────────────────────
                     Teachers see ONLY students from their assigned classes.
                     Communication, Print, Records and Manage are HIDDEN.
                ──────────────────────────────────────────────────────────────────────── --}}
                <div class="mt-3 px-1">
                    <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3"
                         style="background:rgba(234,179,8,.1);border:1px solid rgba(234,179,8,.3)">
                        <i class="bi bi-shield-lock-fill text-warning"></i>
                        <div class="small text-warning fw-semibold">
                            <strong>Restricted View</strong> —
                            You can only see students from your assigned classes.
                            @if($assignedClassNames)
                                <span class="text-muted fw-normal">({{ $assignedClassNames }})</span>
                            @endif
                            Download, communication and management actions are available to administrators only.
                        </div>
                    </div>
                </div>
                @else
                <div class="mt-3">
                    <div class="people-tabs" role="tablist">
                        <button type="button" class="people-tab active" data-people-tab="communication"><i class="bi bi-chat-left"></i>Communication</button>
                        <button type="button" class="people-tab" data-people-tab="print"><i class="bi bi-person-vcard"></i>Print</button>
                        <button type="button" class="people-tab" data-people-tab="records"><i class="bi bi-card-checklist"></i>Records</button>
                        <button type="button" class="people-tab" data-people-tab="manage"><i class="bi bi-signpost-split"></i>Manage</button>
                    </div>
                </div>
                @endif

                {{-- ── Action-row panels (hidden completely in teacher mode) ────────── --}}
                @if(! $isTeacherMode)

                {{-- Cross-page selection summary — actions below apply to ALL of these,
                     even rows picked on other pagination pages. --}}
                <div class="people-selectionbar" data-selection-bar>
                    <i class="bi bi-check2-square"></i>
                    <span><span class="people-sel-count" data-selection-count>0</span> {{ strtolower($peopleLabel) }}(s) selected</span>
                    <span class="people-sel-hint">— every action below applies to all selected, across all pages</span>
                    <button type="button" class="people-sel-clear" data-selection-clear><i class="bi bi-x-lg me-1"></i>Clear selection</button>
                </div>

                <div class="people-action-row active" data-people-panel="communication">
                    <span class="people-action-label">Communication Actions:</span>
                    @if($canSendSms)
                        <button type="button" class="people-pill" data-bulk-modal-target="#{{ $uid }}_sms_modal"><i class="bi bi-chat-dots"></i>SMS</button>
                    @endif
                    @if($emailGroup)
                        <button type="button" class="people-pill" data-bulk-modal-target="#{{ $uid }}_email_modal"><i class="bi bi-envelope"></i>Email</button>
                    @endif
                    @if($canCredentials)<button type="button" class="people-pill" data-needs-selection>Credentials SMS</button>@endif
                    @if($canNotify)<button type="button" class="people-pill" data-needs-selection>Notification</button>@endif
                    @unless($canSendSms || $emailGroup || $canCredentials || $canNotify)
                        <span class="people-muted">No communication permission.</span>
                    @endunless
                </div>

                <div class="people-action-row" data-people-panel="print">
                    <span class="people-action-label">Print Actions:</span>
                    @if($canIdCardPrint)
                    <form method="POST" action="{{ url('admin/id_card/print') }}" target="_blank" data-bulk-form data-bulk-name="user_ids[]">
                        @csrf
                        <select name="template_id" required>
                            <option value="">ID Card Template</option>
                            @foreach($idCardTemplates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                            @endforeach
                        </select>
                        <input type="date" name="print_date" value="{{ now()->toDateString() }}">
                        <input type="date" name="expiry_date" value="{{ now()->addYear()->toDateString() }}">
                        <button class="people-pill primary" type="submit"><i class="bi bi-printer"></i>ID Card</button>
                    </form>
                    @endif
                    @if($certificatePrintUrl && $canCertificatePrint)
                        <form method="POST" action="{{ $certificatePrintUrl }}" target="_blank" data-bulk-form data-bulk-name="{{ $certificateIdsName }}[]">
                            @csrf
                            <select name="template_id" required>
                                <option value="">Certificate Template</option>
                                @foreach($certificateTemplates as $tpl)
                                    <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                                @endforeach
                            </select>
                            <input type="date" name="print_date" value="{{ now()->toDateString() }}">
                            <button class="people-pill" type="submit"><i class="bi bi-patch-check"></i>Certificate</button>
                        </form>
                    @endif
                    @if($mode === 'student' && $canExamPrint)
                        <a class="people-pill" href="{{ url('admin/examination/schedule_list') }}"><i class="bi bi-file-earmark-text"></i>Admit Card</a>
                    @endif
                    @if($mode === 'student' && $canResultPrint)
                        <a class="people-pill" href="{{ url('admin/examination/marks_register') }}"><i class="bi bi-award"></i>Result</a>
                    @endif
                    @unless($canIdCardPrint || $canCertificatePrint || ($mode === 'student' && ($canExamPrint || $canResultPrint)))
                        <span class="people-muted">No print permission.</span>
                    @endunless
                </div>

                <div class="people-action-row" data-people-panel="records">
                    <span class="people-action-label">Records Actions:</span>
                    @if($canRemarks)<button type="button" class="people-pill" data-needs-selection>Add Records</button>@endif
                    @if($canDocumentUpload)<button type="button" class="people-pill" data-needs-selection>Upload Files</button>@endif
                    @if($canRemarks)<button type="button" class="people-pill" data-bulk-modal-target="#{{ $uid }}_remarks_modal"><i class="bi bi-chat-left-text"></i>Remarks</button>@endif
                    @if($mode === 'employee' && $canLeaveNote)<button type="button" class="people-pill" data-needs-selection>Leave Note</button>@endif
                    @if($mode === 'student' && $peopleCanAny('student_download_image'))<button type="button" class="people-pill" data-needs-selection>Download Image</button>@endif
                    @unless($canRemarks || $canDocumentUpload || ($mode === 'employee' && $canLeaveNote) || ($mode === 'student' && $peopleCanAny('student_download_image')))
                        <span class="people-muted">No records permission.</span>
                    @endunless
                </div>

                <div class="people-action-row" data-people-panel="manage">
                    <span class="people-action-label">Manage Actions:</span>
                    @if($mode === 'student')
                        {{-- Promotion is a session-rollover wizard with its own per-class
                             student selection — it does NOT consume the directory selection. --}}
                        @if($canManageStudents)<a class="people-pill" href="{{ url('admin/academic/setup') }}">New Session Upgrade</a>@endif
                        @if($canManageStudents)<a class="people-pill" href="{{ url('admin/academic/setup') }}">Mid Session Upgrade</a>@endif
                        @if($peopleCanAny('student_add_update'))<a class="people-pill" href="{{ url('admin/students/services') }}" data-selection-link>Service Allocation</a>@endif
                        @unless($canManageStudents || $peopleCanAny('student_add_update'))
                            <span class="people-muted">No manage permission.</span>
                        @endunless
                    @elseif($mode === 'employee')
                        @if($canManageEmployees)<a class="people-pill" href="{{ url('admin/employees/department') }}">Departments</a>@endif
                        @if($canManageEmployees)<a class="people-pill" href="{{ url('admin/employees/designation') }}">Designations</a>@endif
                        @if($canManageEmployees)<a class="people-pill" href="{{ url('admin/employees/permissions') }}">Permissions</a>@endif
                        @unless($canManageEmployees)
                            <span class="people-muted">No manage permission.</span>
                        @endunless
                    @else
                        @if($exportUrl && $canExportPeople)
                            <a class="people-pill" href="{{ $exportUrl }}"><i class="bi bi-file-earmark-spreadsheet"></i>Parent Report</a>
                        @else
                            <span class="people-muted">No manage actions available.</span>
                        @endif
                    @endif
                </div>

                @endif {{-- end @if(!$isTeacherMode) — action row panels --}}

                @if($searchUrl)
                    <form method="GET" action="{{ $searchUrl }}" class="people-filters">
                        {{ $filters ?? '' }}
                        <div class="people-search mt-3">
                            <i class="bi bi-search"></i>
                            <input name="name" value="{{ request('name') }}" class="form-control" placeholder="{{ $peopleSearchPlaceholder }}">
                            <button class="btn btn-primary position-absolute end-0 top-0 h-100 px-4" type="submit" style="border-radius:0 8px 8px 0;">Search</button>
                        </div>
                    </form>
                @endif
            </div>

            <div class="table-responsive">
                <table class="people-table">
                    <thead>{{ $head }}</thead>
                    <tbody>
                        {{ $slot }}
                        @if($total === 0)
                            <tr><td colspan="8" class="text-center py-5 text-muted">{{ $emptyMsg }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>

            @if($rows && method_exists($rows, 'links'))
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <span class="people-muted">
                        Showing {{ $rows->firstItem() ?? 0 }}-{{ $rows->lastItem() ?? 0 }} of {{ $rows->total() }}
                    </span>
                    {{ $rows->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<div class="modal fade" id="{{ $uid }}_email_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="{{ route('admin.communicate.bulk_email') }}" data-bulk-form data-bulk-name="user_ids[]">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Send Bulk Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Subject</label>
                    <input name="subject" class="form-control" required maxlength="255">
                </div>
                <div>
                    <label class="form-label">Message</label>
                    <textarea name="message" class="form-control" rows="7" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Send Email</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="{{ $uid }}_sms_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.communicate.bulk_sms') }}" data-bulk-form data-bulk-name="user_ids[]">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Send Bulk SMS</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Message</label>
                <textarea name="message" class="form-control" rows="6" maxlength="1000" required></textarea>
                <div class="form-text">Only selected users with a mobile number will receive the SMS.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Send SMS</button>
            </div>
        </form>
    </div>
</div>

@if(! $isTeacherMode && $canRemarks)
<div class="modal fade" id="{{ $uid }}_remarks_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.people.remarks.store') }}" data-bulk-form data-bulk-name="user_ids[]">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Add Remark</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="general">General</option>
                        <option value="behaviour">Behaviour</option>
                        <option value="academic">Academic</option>
                        <option value="attendance">Attendance</option>
                        <option value="discipline">Discipline</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Remark</label>
                    <textarea name="remark" class="form-control" rows="5" maxlength="2000" required placeholder="This note will be added to every selected {{ $mode }}."></textarea>
                </div>
                <div class="form-text">The same remark is recorded against each selected {{ $mode }}, with the date and your name.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-chat-left-text me-1"></i>Save Remark</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById(@json($uid));
    if (!root) return;

    const MODE = @json($mode);
    // Selection survives pagination: persisted per-mode for this browser tab.
    const STORE_KEY = 'peopleSel:' + MODE;
    const loadSel = () => {
        try { return new Set((JSON.parse(sessionStorage.getItem(STORE_KEY) || '[]') || []).map(String)); }
        catch (e) { return new Set(); }
    };
    const saveSel = () => sessionStorage.setItem(STORE_KEY, JSON.stringify([...selected]));
    let selected = loadSel();

    const rowChecks = () => [...root.querySelectorAll('.people-row-check')];
    const selectedIds = () => [...selected];
    const bar = root.querySelector('[data-selection-bar]');
    const countEl = root.querySelector('[data-selection-count]');

    const refreshUi = () => {
        // Reflect the persisted set onto whatever rows are on THIS page.
        rowChecks().forEach(cb => { cb.checked = selected.has(String(cb.value)); });
        const checks = rowChecks();
        const master = root.querySelector('.people-master-check');
        if (master && checks.length) {
            const onPage = checks.filter(cb => cb.checked).length;
            master.checked = onPage === checks.length;
            master.indeterminate = onPage > 0 && onPage < checks.length;
        }
        if (countEl) countEl.textContent = selected.size;
        if (bar) bar.classList.toggle('show', selected.size > 0);
    };

    // Restore selection made on other pages.
    refreshUi();

    root.querySelectorAll('[data-people-tab]').forEach(tab => {
        tab.addEventListener('click', () => {
            root.querySelectorAll('[data-people-tab]').forEach(item => item.classList.remove('active'));
            root.querySelectorAll('[data-people-panel]').forEach(item => item.classList.remove('active'));
            tab.classList.add('active');
            root.querySelector(`[data-people-panel="${tab.dataset.peopleTab}"]`)?.classList.add('active');
        });
    });

    // Row checkbox → add/remove from the persisted set.
    root.addEventListener('change', event => {
        const cb = event.target;
        if (!cb.classList || !cb.classList.contains('people-row-check')) return;
        if (cb.checked) selected.add(String(cb.value)); else selected.delete(String(cb.value));
        saveSel();
        refreshUi();
    });

    // Master checkbox → toggles every row on the CURRENT page (selection on other pages is kept).
    root.querySelector('.people-master-check')?.addEventListener('change', event => {
        rowChecks().forEach(cb => {
            if (event.target.checked) selected.add(String(cb.value)); else selected.delete(String(cb.value));
        });
        saveSel();
        refreshUi();
    });

    // Clear the whole cross-page selection.
    root.querySelector('[data-selection-clear]')?.addEventListener('click', () => {
        selected.clear();
        saveSel();
        refreshUi();
    });

    const requireSelection = () => {
        if (selected.size) return true;
        alert('Please select at least one ' + MODE + ' first.');
        return false;
    };

    // Bulk forms (SMS, Email, ID Card, Certificate) — submit the FULL cross-page selection.
    document.querySelectorAll(
        `#${root.id} [data-bulk-form], #{{ $uid }}_email_modal [data-bulk-form], #{{ $uid }}_sms_modal [data-bulk-form], #{{ $uid }}_remarks_modal [data-bulk-form]`
    ).forEach(form => {
        form.addEventListener('submit', event => {
            form.querySelectorAll('input[data-generated-id]').forEach(input => input.remove());
            if (!selected.size) {
                event.preventDefault();
                alert('Please select at least one ' + MODE + ' first.');
                return;
            }
            selectedIds().forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = form.dataset.bulkName;
                input.value = id;
                input.dataset.generatedId = '1';
                form.appendChild(input);
            });
        });
    });

    root.querySelectorAll('[data-needs-selection]').forEach(button => {
        button.addEventListener('click', () => { requireSelection(); });
    });

    root.querySelectorAll('[data-bulk-modal-target]').forEach(button => {
        button.addEventListener('click', () => {
            if (!requireSelection()) return;
            bootstrap.Modal.getOrCreateInstance(document.querySelector(button.dataset.bulkModalTarget)).show();
        });
    });

    // Redirect-style Manage actions — carry the selected ids to the destination page.
    root.querySelectorAll('[data-selection-link]').forEach(link => {
        const base = link.getAttribute('href');
        link.addEventListener('click', event => {
            if (!requireSelection()) { event.preventDefault(); return; }
            const url = new URL(base, window.location.origin);
            url.searchParams.set('ids', selectedIds().join(','));
            link.setAttribute('href', url.toString());
        });
    });
});
</script>
@endpush
