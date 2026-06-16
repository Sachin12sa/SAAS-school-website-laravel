@extends('tenant.sms.layouts.app')

@section('style')
    @parent
    <style>
        .student-detail-shell {
            --detail-bg: #f8fafc;
            --detail-card: #fff;
            --detail-border: #e4e7ec;
            --detail-soft: #f2f4f7;
            --detail-text: #202939;
            --detail-muted: #697586;
            --detail-blue: #1677ff;
            padding: 14px 18px 24px;
            background: var(--detail-bg);
        }
        html.dark .student-detail-shell {
            --detail-bg: #0f172a;
            --detail-card: rgba(15, 23, 42, .92);
            --detail-border: rgba(255, 255, 255, .12);
            --detail-soft: rgba(255, 255, 255, .07);
            --detail-text: #f8fafc;
            --detail-muted: rgba(255, 255, 255, .68);
        }
        .detail-window {
            background: var(--detail-card);
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            min-height: calc(100vh - 130px);
            box-shadow: 0 14px 35px rgba(15, 23, 42, .08);
            overflow: hidden;
        }
        .detail-titlebar {
            height: 42px;
            border-bottom: 1px solid var(--detail-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 14px;
            color: var(--detail-text);
            font-size: 14px;
        }
        .detail-body {
            display: grid;
            grid-template-columns: 300px minmax(0, 1fr);
            gap: 18px;
            padding: 18px;
        }
        .student-id-card {
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            padding: 14px;
            background: var(--detail-card);
        }
        .student-id-top {
            display: grid;
            grid-template-columns: 1fr 86px;
            align-items: start;
            gap: 10px;
            min-height: 92px;
        }
        .student-avatar {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            object-fit: cover;
            background: #d9ecff;
            color: var(--detail-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            margin: 0 auto 12px;
        }
        .qr-stub {
            width: 72px;
            height: 72px;
            object-fit: contain;
            background: #fff;
            border: 4px solid #fff;
        }
        .student-name {
            color: var(--detail-text);
            font-weight: 800;
            font-size: 13px;
            line-height: 1.25;
            margin-bottom: 4px;
        }
        .student-admission {
            color: var(--detail-blue);
            font-weight: 700;
            font-size: 12px;
        }
        .student-line {
            color: var(--detail-text);
            font-size: 12px;
            margin-top: 4px;
        }
        .student-chip-row {
            border-top: 1px solid var(--detail-soft);
            margin-top: 18px;
            padding-top: 14px;
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .student-chip {
            border: 1px solid #c8f1dc;
            color: #12a66a;
            background: #fbfffd;
            border-radius: 5px;
            padding: 4px 20px;
            font-size: 11px;
            line-height: 1;
        }
        .barcode-stub {
            height: 42px;
            margin-top: 16px;
            width: 100%;
            object-fit: fill;
            background: #fff;
        }
        .record-nav {
            margin-top: 18px;
            max-height: 390px;
            overflow-y: auto;
            padding-right: 4px;
        }
        .record-nav-title {
            color: var(--detail-muted);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            margin: 16px 2px 7px;
        }
        .record-link {
            border: 0;
            background: transparent;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 8px 10px;
            border-radius: 4px;
            color: var(--detail-muted);
            font-size: 12px;
            text-decoration: none;
            text-align: left;
        }
        .record-link.active {
            background: #cfe4ff;
            color: #006cdf;
        }
        .detail-main {
            min-width: 0;
        }
        .detail-basic {
            border: 1px solid var(--detail-border);
            border-radius: 5px;
            padding: 12px;
            margin-bottom: 22px;
            display: grid;
            grid-template-columns: repeat(8, minmax(0, 1fr));
            gap: 12px;
        }
        .detail-section-title {
            color: var(--detail-text);
            font-weight: 800;
            font-size: 13px;
            margin-bottom: 7px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(210px, 1fr));
            gap: 20px;
        }
        .detail-panel {
            min-height: 160px;
        }
        .detail-box {
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            background: var(--detail-card);
            padding: 10px 12px;
            min-height: 150px;
        }
        .address-subhead {
            background: var(--detail-soft);
            color: #475467;
            border-radius: 4px;
            padding: 5px 10px;
            font-weight: 800;
            margin: 0 0 8px;
            font-size: 12px;
        }
        html.dark .address-subhead {
            color: var(--detail-text);
        }
        .detail-row {
            display: grid;
            grid-template-columns: 96px minmax(0, 1fr);
            gap: 8px;
            min-height: 26px;
            align-items: start;
            font-size: 12px;
        }
        .detail-label {
            color: var(--detail-muted);
        }
        .detail-value {
            color: var(--detail-text);
            font-weight: 650;
            overflow-wrap: anywhere;
        }
        .detail-muted-value {
            color: var(--detail-muted);
            font-weight: 650;
        }
        .history-card {
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            padding: 12px 14px;
            margin-bottom: 18px;
        }
        .history-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--detail-soft);
            padding-bottom: 10px;
            margin-bottom: 10px;
            font-size: 12px;
            color: var(--detail-muted);
        }
        .mini-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 10px;
        }
        .mini-table th {
            background: var(--detail-soft);
            color: var(--detail-text);
            padding: 6px;
            text-align: left;
        }
        .mini-table td {
            border-bottom: 1px solid var(--detail-border);
            padding: 7px 6px;
            color: var(--detail-text);
        }
        .history-facts {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 4px 26px;
        }
        .detail-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 14px;
        }
        .operation-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .operation-card {
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            background: var(--detail-card);
            padding: 14px;
            min-height: 130px;
        }
        .operation-card h6 {
            color: var(--detail-text);
            font-size: 13px;
            font-weight: 800;
            margin-bottom: 6px;
        }
        .operation-card p {
            color: var(--detail-muted);
            font-size: 12px;
            margin-bottom: 12px;
        }
        .family-list {
            display: grid;
            gap: 10px;
        }
        .family-item {
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            padding: 10px;
            background: var(--detail-card);
        }
        .family-item-title {
            color: var(--detail-text);
            font-weight: 800;
            font-size: 13px;
        }
        .family-item-sub {
            color: var(--detail-muted);
            font-size: 12px;
            margin-top: 2px;
        }
        .detail-section-page {
            display: none;
        }
        .detail-section-page.active {
            display: block;
        }
        .stat-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .mini-stat {
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            padding: 12px;
            background: var(--detail-card);
        }
        .mini-stat span {
            display: block;
            color: var(--detail-muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .mini-stat strong {
            display: block;
            color: var(--detail-text);
            font-size: 18px;
            margin-top: 4px;
        }
        .section-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            background: var(--detail-card);
            border: 1px solid var(--detail-border);
            border-radius: 6px;
            overflow: hidden;
        }
        .section-table th {
            background: var(--detail-soft);
            color: var(--detail-text);
            font-weight: 800;
            padding: 8px 10px;
            text-align: left;
        }
        .section-table td {
            border-top: 1px solid var(--detail-border);
            color: var(--detail-text);
            padding: 9px 10px;
            vertical-align: top;
        }
        .empty-state {
            border: 1px dashed var(--detail-border);
            border-radius: 6px;
            color: var(--detail-muted);
            font-size: 12px;
            padding: 18px;
            text-align: center;
            background: var(--detail-card);
        }
        @media (max-width: 1300px) {
            .detail-grid { grid-template-columns: repeat(3, minmax(210px, 1fr)); }
            .detail-basic { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (max-width: 900px) {
            .detail-body { grid-template-columns: 1fr; }
            .detail-grid { grid-template-columns: 1fr; }
            .detail-basic { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .history-facts { grid-template-columns: 1fr; }
            .stat-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .operation-grid { grid-template-columns: 1fr; }
        }
    </style>
@endsection

@section('content')
    @php
        $pageUser = auth()->user();
        $canEditStudent = $pageUser?->canAccess('student_add_update') ?? false;
        $canViewStudentLogin = ($pageUser?->canAccess('student_password_view') ?? false)
            || ($pageUser?->canAccess('student_reset_password') ?? false)
            || ($pageUser?->canAccess('student_add_update') ?? false);
        $canCreateIdCard = ($pageUser?->canAccess('card_print') ?? false)
            || ($pageUser?->canAccess('students_id_card_builder') ?? false);
        $canCreateCertificate = $pageUser?->canAccess('certificate_print') ?? false;
        $dash = fn ($value) => filled($value) ? $value : '-';
        $headline = fn ($value) => filled($value) ? \Illuminate\Support\Str::headline($value) : null;
        $fullName = trim(collect([$student->name, $student->middle_name, $student->last_name])->filter()->implode(' '));
        $initials = strtoupper(substr($student->name ?? 'S', 0, 1).substr($student->last_name ?? '', 0, 1));
        $primaryParent = $student->parents->first();
        $father = $student->parents->first(fn ($parent) => $parent->gender === 'Male') ?? $primaryParent;
        $mother = $student->parents->first(fn ($parent) => $parent->gender === 'Female');
        $guardian = $student->parents->first(fn ($parent) => $father?->id !== $parent->id && $mother?->id !== $parent->id);
        $studentAddress = collect([$student->temp_municipality, $student->temp_district])->filter()->implode(', ');
        $permanentAddress = collect([$student->perm_address, $student->perm_municipality])->filter()->implode(', ');
        $temporaryAddress = collect([$student->temp_address, $student->temp_municipality])->filter()->implode(', ');
        $lastUpdated = bs_datetime($student->updated_at);
        $money = fn ($amount) => number_format((float) $amount, 2);
        $attendanceTotal = collect($attendanceSummary)->sum();
        $pendingHomework = $homeworkItems->whereNotIn('id', $submittedTaskIds)->count();
        $pendingAssignments = $assignmentItems->whereNotIn('id', $submittedTaskIds)->count();
        $activeLibraryIssues = $libraryIssues->whereIn('status', ['issued', 'overdue'])->count();
        $defaultIdCardTemplate = ($idCardTemplates ?? collect())->first();
        $defaultCertificateTemplate = ($certificateTemplates ?? collect())->first();

        // ── Higher-Ed display values (used wherever K-12 class/section would show) ──
        $isHE          = $isHE ?? false;
        $heProgram     = $heEnrollment?->program?->name;
        $heBatch       = $heEnrollment?->batch?->name;
        $heSectionName = $heEnrollment?->heSection?->name;
        $heLevelName   = $heCurrentLevel?->level?->name;
        $heSymbolNo    = $heCurrentLevel?->symbol_number;
        $heEnrollNo    = $heEnrollment?->enrollment_number;
        $heStatusLabel = $heEnrollment?->status ? ucfirst($heEnrollment->status) : null;

        $basicFields = [
            'Full Name' => $fullName,
            'Gender' => $student->gender,
            'Date of birth' => bs_date($student->date_of_birth),
            'Phone' => $student->mobile_number,
            'Email' => $student->email,
            'Blood Group' => $student->blood_group,
            'Category' => $categoryName,
            'Status' => ($student->status ?? 1) ? 'Enabled' : 'Disabled',
        ];

        $panels = [
            [
                'title' => $isHE ? 'Programme Information' : 'Academic Information',
                'icon' => 'bi-mortarboard-fill',
                'fields' => $isHE ? [
                    'Session' => $student->academicSession?->name,
                    'Programme' => $heProgram,
                    'Batch' => $heBatch,
                    'Semester / Level' => $heLevelName,
                    'Section' => $heSectionName,
                    'Enrollment No.' => $heEnrollNo,
                    'Symbol No.' => $heSymbolNo,
                    'Enrollment Status' => $heStatusLabel,
                ] : [
                    'Session' => $student->academicSession?->name,
                    'Class' => $className,
                    'Section' => $sectionName,
                    'Admission No.' => $student->admission_number,
                    'Roll No.' => $student->roll_number,
                    'Enrollment' => $headline($student->accommodation_type),
                    'Transport' => $headline($student->transport_mode),
                    'Category' => $categoryName,
                ],
            ],
            [
                'title' => 'Identifiers',
                'icon' => 'bi-person-badge-fill',
                'fields' => $isHE ? [
                    'Student ID' => $student->username,
                    'Enrollment No.' => $heEnrollNo,
                    'Symbol No.' => $heSymbolNo,
                    'System ID' => $student->id,
                    'Tenant' => $student->tenant?->name,
                ] : [
                    'Student ID' => $student->username,
                    'Admission No.' => $student->admission_number,
                    'Class Roll No' => $student->roll_number,
                    'System ID' => $student->id,
                    'Tenant' => $student->tenant?->name,
                ],
            ],
            [
                'title' => 'Admission & Timeline',
                'icon' => 'bi-people-fill',
                'fields' => [
                    'Academic Session' => $student->academicSession?->name,
                    'Admitted Date' => bs_date($student->admission_date),
                    'Created Date' => bs_date($student->created_at),
                    'Joined Date' => bs_date($student->date_of_joining),
                    'Last Updated' => $lastUpdated,
                ],
            ],
            [
                'title' => "Father's Info",
                'icon' => 'bi-briefcase-fill',
                'fields' => [
                    'Name' => $father ? trim($father->name.' '.$father->middle_name.' '.$father->last_name) : null,
                    'Occupation' => $father?->occupation,
                    'Cell No.' => $father?->mobile_number,
                    'Email' => $father?->email,
                    'Address' => $father?->current_address,
                ],
            ],
            [
                'title' => "Mother's Info",
                'icon' => 'bi-briefcase-fill',
                'fields' => [
                    'Name' => $mother ? trim($mother->name.' '.$mother->middle_name.' '.$mother->last_name) : null,
                    'Occupation' => $mother?->occupation,
                    'Cell No.' => $mother?->mobile_number,
                    'Email' => $mother?->email,
                    'Address' => $mother?->current_address,
                ],
            ],
            [
                'title' => "Guardian's Info",
                'icon' => 'bi-person-hearts',
                'fields' => [
                    'Name' => $guardian ? trim($guardian->name.' '.$guardian->middle_name.' '.$guardian->last_name) : null,
                    'Relation' => $guardian?->gender ? $guardian->gender.' parent/guardian' : null,
                    'Cell No.' => $guardian?->mobile_number,
                    'Occupation' => $guardian?->occupation,
                    'Email' => $guardian?->email,
                ],
            ],
            [
                'title' => 'Facilities & Transport',
                'icon' => 'bi-bus-front-fill',
                'fields' => [
                    'Transportation' => $headline($student->transport_mode),
                    'Bus' => $activeBusAllotment?->bus?->bus_number,
                    'Route' => $activeBusAllotment?->route?->route_name,
                    'Stop' => $activeBusAllotment?->stop?->stop_name,
                    'Allotment Type' => $headline($activeBusAllotment?->allotment_type),
                    'Accommodation' => $headline($student->accommodation_type),
                    'Hostel' => $activeHostelAllotment?->hostel?->name,
                    'Room' => $activeHostelAllotment?->room?->room_no,
                    'Coaching Center' => $headline($student->coaching_center),
                    'Canteen Enrolled' => $student->canteen_enrolled ? '✅ Yes' : '—',
                ],
            ],
            [
                'title' => 'Health & Other',
                'icon' => 'bi-hospital-fill',
                'fields' => [
                    'Blood Group' => $student->blood_group,
                    'Height' => $student->height ? $student->height.' cm' : null,
                    'Weight' => $student->weight ? $student->weight.' kg' : null,
                    'Religion' => $student->religion,
                    'Mobile' => $student->mobile_number,
                    'Promotion Status' => $headline($student->promotion_status),
                ],
            ],
        ];

        // Show remarks panel if there's a note
        if ($student->remarks) {
            $panels[] = [
                'title' => 'Admin Remarks',
                'icon'  => 'bi-chat-left-text-fill',
                'fields' => [
                    'Notes' => $student->remarks,
                ],
            ];
        }

        if ($canViewStudentLogin) {
            $panels[] = [
                'title' => 'Login Details',
                'icon' => 'bi-shield-lock-fill',
                'fields' => [
                    'Username' => $student->username,
                    'Email Login' => $student->email,
                    'User Type' => 'Student',
                    'Status' => ($student->status ?? 1) ? 'Enabled' : 'Disabled',
                ],
            ];
        }
    @endphp

    <div class="app-content student-detail-shell">
        <div class="container-fluid">
            <x-alert />
            <div class="detail-window">
                <div class="detail-titlebar">
                    <span>Detail</span>
                    <a href="{{ route('admin.students.index') }}" class="text-muted text-decoration-none" aria-label="Close">&times;</a>
                </div>

                <div class="detail-body">
                    <aside>
                        <div class="student-id-card">
                            <div class="student-id-top">
                                <div>
                                    @if($student->profile_pic)
                                        <img src="{{ url(Storage::url($student->profile_pic)) }}" class="student-avatar" alt="{{ $fullName }}">
                                    @else
                                        <div class="student-avatar">{{ $initials }}</div>
                                    @endif
                                </div>
                                <img src="{{ route('admin.students.identity.qr', $student->id) }}" class="qr-stub" alt="Student QR code">
                            </div>
                            <div class="student-name">{{ $fullName }}</div>
                            <div class="student-admission">{{ $dash($student->admission_number) }}</div>
                            @if($isHE)
                                <div class="student-line">{{ $dash($heProgram) }}{{ $heBatch ? ' · '.$heBatch : '' }}{{ $heSectionName ? ' · Sec '.$heSectionName : '' }}</div>
                                <div class="student-line">Enroll no: {{ $dash($heEnrollNo) }} <span class="badge text-bg-info ms-1">{{ $dash($heLevelName ?: 'Higher Ed') }}</span></div>
                            @else
                                <div class="student-line">{{ $dash($className) }}{{ $sectionName ? ' - '.$sectionName : '' }}</div>
                                <div class="student-line">Roll no: {{ $dash($student->roll_number) }} <span class="badge text-bg-warning ms-1">{{ $dash($headline($student->accommodation_type) ?: 'Student') }}</span></div>
                            @endif

                            <div class="student-chip-row">
                                <span class="student-chip">{{ ($student->status ?? 1) ? 'Enabled' : 'Disabled' }}</span>
                                <span class="student-chip">Result Enabled</span>
                            </div>
                            <img src="{{ route('admin.students.identity.barcode', $student->id) }}" class="barcode-stub" alt="Student barcode">
                            <div class="text-center text-muted small mt-2">Last Updated {{ $dash($lastUpdated) }}</div>
                        </div>

                        <nav class="record-nav">
                            <div class="record-nav-title">Profile & Records</div>
                            <button class="record-link active" type="button" data-detail-target="personal"><i class="bi bi-person-vcard-fill"></i> Personal Information</button>
                            <button class="record-link" type="button" data-detail-target="family"><i class="bi bi-people-fill"></i> Parent, Siblings & Fees</button>
                            <button class="record-link" type="button" data-detail-target="receipts"><i class="bi bi-receipt"></i> Payment Receipts</button>
                            <button class="record-link" type="button" data-detail-target="operations"><i class="bi bi-magic"></i> ID Card & Certificate</button>
                            <button class="record-link" type="button" data-detail-target="documents"><i class="bi bi-file-earmark-fill"></i> Documents</button>
                            <button class="record-link" type="button" data-detail-target="previous"><i class="bi bi-clock-history"></i> Previous Year Information</button>
                            <button class="record-link" type="button" data-detail-target="records"><i class="bi bi-list-ul"></i> Records</button>
                            <div class="record-nav-title">Academics & Resources</div>
                            <button class="record-link" type="button" data-detail-target="homework"><i class="bi bi-check2"></i> Homework</button>
                            <button class="record-link" type="button" data-detail-target="assignments"><i class="bi bi-pencil-square"></i> Assignments</button>
                            <button class="record-link" type="button" data-detail-target="attendance"><i class="bi bi-grid-3x3-gap-fill"></i> Attendance</button>
                            <button class="record-link" type="button" data-detail-target="library"><i class="bi bi-book-fill"></i> Library</button>
                            <div class="record-nav-title">Communication</div>
                            <button class="record-link" type="button" data-detail-target="notifications"><i class="bi bi-bell-fill"></i> Notifications</button>
                            <button class="record-link" type="button" data-detail-target="remarks"><i class="bi bi-chat-dots-fill"></i> Remarks</button>
                        </nav>

                        <div class="detail-actions">
                            <a href="{{ route('admin.students.index') }}" class="btn btn-sm btn-outline-secondary flex-fill"><i class="bi bi-box-arrow-left me-1"></i>Close Record</a>
                            @if($canEditStudent)
                                <a href="{{ route('admin.students.edit', $student->id) }}" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-pencil-fill me-1"></i>Edit</a>
                            @endif
                        </div>
                    </aside>

                    <main class="detail-main">
                        <section class="detail-section-page active" data-detail-section="personal">
                        <div class="detail-section-title"><i class="bi bi-file-earmark-text-fill"></i>Basic Details</div>
                        <section class="detail-basic">
                            @foreach($basicFields as $label => $value)
                                <div>
                                    <div class="detail-label">{{ $label }}</div>
                                    <div class="detail-value">{{ $dash($value) }}</div>
                                </div>
                            @endforeach
                        </section>

                        <section class="history-card">
                            <div class="history-head">
                                <div>Academic Year <strong class="text-primary">{{ $dash($student->academicSession?->name) }}</strong></div>
                                <div><span class="text-uppercase fw-bold">Last Updated (B.S.)</span> <strong>{{ bs_date($student->updated_at, 'd/m/Y') }}</strong> <span class="badge text-bg-primary ms-2">Current</span></div>
                            </div>
                            @if($isHE)
                                <div class="detail-section-title"><i class="bi bi-mortarboard"></i>Programme Placement</div>
                                <table class="mini-table">
                                    <thead>
                                        <tr>
                                            <th>Programme</th>
                                            <th>Batch</th>
                                            <th>Semester / Level</th>
                                            <th>Section</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>{{ $dash($heProgram) }}</td>
                                            <td>{{ $dash($heBatch) }}</td>
                                            <td>{{ $dash($heLevelName) }}</td>
                                            <td>{{ $dash($heSectionName) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div class="history-facts">
                                    <div class="detail-row"><span class="detail-label">Enrollment No</span><span class="detail-value">{{ $dash($heEnrollNo) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Symbol No</span><span class="detail-value">{{ $dash($heSymbolNo) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Code</span><span class="detail-value">{{ $dash($student->username) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Enrollment Status</span><span class="detail-value">{{ $dash($heStatusLabel) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Transport</span><span class="detail-value">{{ $dash($headline($student->transport_mode)) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Address</span><span class="detail-value">{{ $dash($studentAddress) }}</span></div>
                                </div>
                            @else
                                <div class="detail-section-title"><i class="bi bi-arrow-counterclockwise"></i>Class & Section History</div>
                                <table class="mini-table">
                                    <thead>
                                        <tr>
                                            <th>Class</th>
                                            <th>Section</th>
                                            <th>Updated Date/Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>{{ $dash($className) }}</td>
                                            <td>{{ $dash($sectionName) }}</td>
                                            <td>{{ $dash($lastUpdated) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div class="history-facts">
                                    <div class="detail-row"><span class="detail-label">Roll No</span><span class="detail-value">{{ $dash($student->roll_number) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Code</span><span class="detail-value">{{ $dash($student->username) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Admission No</span><span class="detail-value">{{ $dash($student->admission_number) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Enrollment</span><span class="detail-value">{{ $dash($headline($student->accommodation_type)) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Transport</span><span class="detail-value">{{ $dash($headline($student->transport_mode)) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Coaching</span><span class="detail-value">{{ $dash($headline($student->coaching_center)) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Canteen</span><span class="detail-value">{{ $student->canteen_enrolled ? 'Enrolled' : '—' }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Address</span><span class="detail-value">{{ $dash($studentAddress) }}</span></div>
                                </div>
                            @endif
                        </section>

                        <section class="detail-grid">
                            @foreach($panels as $panel)
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi {{ $panel['icon'] }}"></i>{{ $panel['title'] }}</div>
                                    <div class="detail-box">
                                        @foreach($panel['fields'] as $label => $value)
                                            <div class="detail-row">
                                                <span class="detail-label">{{ $label }}</span>
                                                <span class="{{ filled($value) ? 'detail-value' : 'detail-muted-value' }}">{{ $dash($value) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div class="detail-panel">
                                <div class="detail-section-title"><i class="bi bi-geo-alt-fill"></i>Address</div>
                                <div class="detail-box">
                                    <div class="address-subhead">Permanent Address</div>
                                    <div class="detail-row"><span class="detail-label">Address</span><span class="detail-value">{{ $dash($permanentAddress) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Province</span><span class="detail-value">{{ $dash($student->perm_province) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">District</span><span class="detail-value">{{ $dash($student->perm_district) }}</span></div>
                                    <div class="address-subhead mt-2">Temporary Address</div>
                                    <div class="detail-row"><span class="detail-label">Address</span><span class="detail-value">{{ $dash($temporaryAddress) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">Province</span><span class="detail-value">{{ $dash($student->temp_province) }}</span></div>
                                    <div class="detail-row"><span class="detail-label">District</span><span class="detail-value">{{ $dash($student->temp_district) }}</span></div>
                                </div>
                            </div>
                        </section>
                        </section>

                        <section class="detail-section-page" data-detail-section="family">
                            <div class="detail-section-title"><i class="bi bi-people-fill"></i>Parent, Siblings & Fees</div>
                            <div class="stat-strip">
                                <div class="mini-stat"><span>Parents / Guardians</span><strong>{{ $student->parents->count() }}</strong></div>
                                <div class="mini-stat"><span>Siblings</span><strong>{{ $siblings->count() }}</strong></div>
                                <div class="mini-stat"><span>Fee Balance</span><strong>{{ $money($feeSummary['pending']) }}</strong></div>
                                <div class="mini-stat"><span>Overdue Fees</span><strong>{{ $feeSummary['overdue'] ?? 0 }}</strong></div>
                            </div>

                            <div class="detail-grid">
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-person-hearts"></i>Linked Parent Accounts</div>
                                    <div class="detail-box">
                                        @forelse($student->parents as $parent)
                                            @php $parentName = trim(collect([$parent->name, $parent->middle_name, $parent->last_name])->filter()->implode(' ')); @endphp
                                            <div class="family-item mb-2">
                                                <div class="family-item-title">{{ $dash($parentName) }}</div>
                                                <div class="family-item-sub">{{ $dash($parent->mobile_number) }}{{ $parent->email ? ' / '.$parent->email : '' }}</div>
                                                <div class="family-item-sub">{{ $dash($parent->occupation) }}{{ $parent->current_address ? ' / '.$parent->current_address : '' }}</div>
                                            </div>
                                        @empty
                                            <div class="empty-state">No parent account is linked to this student yet.</div>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-diagram-3-fill"></i>Sibling Information</div>
                                    <div class="detail-box">
                                        @forelse($siblings as $sibling)
                                            @php
                                                $siblingName = trim(collect([$sibling->name, $sibling->middle_name, $sibling->last_name])->filter()->implode(' '));
                                                $siblingClass = $siblingClassNames[$sibling->class_id] ?? null;
                                            @endphp
                                            <div class="family-item mb-2">
                                                <div class="family-item-title">{{ $dash($siblingName) }}</div>
                                                <div class="family-item-sub">Admission: {{ $dash($sibling->admission_number) }} / Roll: {{ $dash($sibling->roll_number) }}</div>
                                                <div class="family-item-sub">{{ $dash($siblingClass) }}{{ $sibling->section?->name ? ' - '.$sibling->section->name : '' }}</div>
                                            </div>
                                        @empty
                                            <div class="empty-state">No sibling record is linked through this student's parents.</div>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-cash-coin"></i>Fee Summary</div>
                                    <div class="detail-box">
                                        <div class="detail-row"><span class="detail-label">Total Assigned</span><span class="detail-value">{{ $money($feeSummary['total']) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Paid</span><span class="detail-value">{{ $money($feeSummary['paid']) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Balance</span><span class="detail-value">{{ $money($feeSummary['pending']) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Overdue</span><span class="detail-value">{{ $feeSummary['overdue'] ?? 0 }}</span></div>
                                        <div class="mt-3 d-flex gap-2 flex-wrap">
                                            <a href="{{ route('admin.fee.student', $student->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-receipt me-1"></i>Ledger</a>
                                            <a href="{{ route('admin.fee.collect', $student->id) }}" class="btn btn-sm btn-primary"><i class="bi bi-cash-stack me-1"></i>Collect</a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="detail-section-title mt-3"><i class="bi bi-receipt-cutoff"></i>Recent Fee Records</div>
                            @if($feeRecords->isNotEmpty())
                                <table class="section-table">
                                    <thead><tr><th>Fee Type</th><th>Due Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
                                    <tbody>
                                        @foreach($feeRecords as $fee)
                                            <tr>
                                                <td>{{ $dash($fee->feeType?->name) }}</td>
                                                <td>{{ bs_date($fee->due_date) }}</td>
                                                <td>{{ $money($fee->final_amount) }}</td>
                                                <td>{{ $money($fee->paid_amount) }}</td>
                                                <td>{{ $money(max(0, (float) $fee->final_amount - (float) $fee->paid_amount)) }}</td>
                                                <td>{{ $dash($headline($fee->status)) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="empty-state">No fee records are assigned to this student yet.</div>
                            @endif
                        </section>

                        <section class="detail-section-page" data-detail-section="receipts">
                            <div class="detail-section-title"><i class="bi bi-receipt"></i>Payment Receipts</div>
                            @if($payments->isNotEmpty())
                                <table class="section-table">
                                    <thead><tr><th>Receipt #</th><th>Date</th><th>Fee Type</th><th>Amount</th><th>Method</th><th>Collected By</th><th class="text-end">Receipt</th></tr></thead>
                                    <tbody>
                                        @foreach($payments as $payment)
                                            <tr>
                                                <td>{{ $dash($payment->receipt_no) }}</td>
                                                <td>{{ bs_date($payment->payment_date) }}</td>
                                                <td>{{ $dash($payment->studentFee?->feeType?->name) }}</td>
                                                <td>{{ $money($payment->amount) }}</td>
                                                <td>{{ $dash($headline($payment->payment_method)) }}</td>
                                                <td>{{ $dash($payment->collector?->name) }}</td>
                                                <td class="text-end" style="white-space:nowrap">
                                                    <a href="{{ route('admin.finance.payments.receipt', $payment->id) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="View receipt"><i class="bi bi-eye"></i></a>
                                                    <a href="{{ route('admin.finance.payments.receipt.print', $payment->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print receipt"><i class="bi bi-printer"></i></a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="empty-state">No payments have been collected from this student yet. Once a fee is collected, its receipt will appear here.</div>
                            @endif
                        </section>

                        <section class="detail-section-page" data-detail-section="operations">
                            <div class="detail-section-title"><i class="bi bi-magic"></i>ID Card & Certificate Creation</div>
                            <div class="operation-grid">
                                <div class="operation-card">
                                    <h6><i class="bi bi-person-vcard me-1"></i>Student ID Card</h6>
                                    <p>Create an ID card from the selected student ID template using this student's real profile, {{ $isHE ? 'programme, batch' : 'class, section' }}, QR, and barcode.</p>
                                    @if($canCreateIdCard && $defaultIdCardTemplate)
                                        <form method="POST" action="{{ route('admin.id-card.print') }}" target="_blank">
                                            @csrf
                                            <input type="hidden" name="template_id" value="{{ $defaultIdCardTemplate->id }}">
                                            <input type="hidden" name="user_ids[]" value="{{ $student->id }}">
                                            <input type="hidden" name="print_date" value="{{ now()->toDateString() }}">
                                            <input type="hidden" name="expiry_date" value="{{ now()->addYear()->toDateString() }}">
                                            <button class="btn btn-sm btn-primary w-100"><i class="bi bi-printer-fill me-1"></i>Print ID Card</button>
                                        </form>
                                    @elseif(! $isHE)
                                        <a href="{{ route('admin.id-card.student-generate', ['class_id' => $student->class_id, 'section_id' => $student->section_id]) }}" class="btn btn-sm btn-outline-primary w-100">Open ID Card Builder</a>
                                    @else
                                        <a href="{{ route('admin.id-card.student-generate') }}" class="btn btn-sm btn-outline-primary w-100">Open ID Card Builder</a>
                                    @endif
                                </div>

                                <div class="operation-card">
                                    <h6><i class="bi bi-patch-check-fill me-1"></i>Student Certificate</h6>
                                    <p>Generate a certificate from the active student certificate template with the student's real academic and parent details.</p>
                                    @if($canCreateCertificate && $defaultCertificateTemplate)
                                        <form method="POST" action="{{ route('admin.certificate.student-print') }}" target="_blank">
                                            @csrf
                                            <input type="hidden" name="template_id" value="{{ $defaultCertificateTemplate->id }}">
                                            <input type="hidden" name="student_ids[]" value="{{ $student->id }}">
                                            <input type="hidden" name="print_date" value="{{ now()->toDateString() }}">
                                            <button class="btn btn-sm btn-success w-100"><i class="bi bi-printer-fill me-1"></i>Print Certificate</button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.certificate.student-generate') }}" class="btn btn-sm btn-outline-success w-100">Open Certificate Builder</a>
                                    @endif
                                </div>

                                <div class="operation-card">
                                    <h6><i class="bi bi-file-earmark-richtext-fill me-1"></i>Report Card</h6>
                                    <p>Open the Operations report card templates so the school can choose a built-in result format or create its own.</p>
                                    <a href="{{ route('admin.report-card.templates') }}" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-grid-3x3-gap-fill me-1"></i>Report Card Templates</a>
                                </div>
                            </div>

                            <div class="detail-grid">
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-qr-code"></i>Generated Student QR</div>
                                    <div class="detail-box text-center">
                                        <img src="{{ route('admin.students.identity.qr', $student->id) }}" alt="Student QR code" style="width:160px;height:160px;object-fit:contain;background:#fff">
                                    </div>
                                </div>
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-upc-scan"></i>Generated Barcode</div>
                                    <div class="detail-box">
                                        <img src="{{ route('admin.students.identity.barcode', $student->id) }}" alt="Student barcode" style="width:100%;height:72px;object-fit:fill;background:#fff">
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="detail-section-page" data-detail-section="documents">
                            <div class="detail-section-title"><i class="bi bi-file-earmark-fill"></i>Documents</div>
                            <div class="stat-strip">
                                <div class="mini-stat"><span>Profile Image</span><strong>{{ $student->profile_pic ? 'Available' : 'Missing' }}</strong></div>
                                <div class="mini-stat"><span>ID QR</span><strong>Generated</strong></div>
                                <div class="mini-stat"><span>Barcode</span><strong>Generated</strong></div>
                                <div class="mini-stat"><span>Login</span><strong>{{ $student->username ? 'Ready' : 'No Code' }}</strong></div>
                            </div>
                            <div class="detail-grid">
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-qr-code"></i>Student QR</div>
                                    <div class="detail-box text-center">
                                        <img src="{{ route('admin.students.identity.qr', $student->id) }}" alt="Student QR code" style="width:160px;height:160px;object-fit:contain;background:#fff">
                                    </div>
                                </div>
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-upc-scan"></i>Student Barcode</div>
                                    <div class="detail-box">
                                        <img src="{{ route('admin.students.identity.barcode', $student->id) }}" alt="Student barcode" style="width:100%;height:72px;object-fit:fill;background:#fff">
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="detail-section-page" data-detail-section="previous">
                            <div class="detail-section-title"><i class="bi bi-clock-history"></i>Previous Year Information</div>
                            @if($promotionRecords->isNotEmpty())
                                <table class="section-table">
                                    <thead><tr><th>From</th><th>To</th><th>Result</th><th>Remarks</th></tr></thead>
                                    <tbody>
                                        @foreach($promotionRecords as $promotion)
                                            <tr>
                                                <td>{{ $dash($promotion->fromSession?->name) }} / {{ $dash($promotion->fromClass?->name) }}</td>
                                                <td>{{ $dash($promotion->toSession?->name) }} / {{ $dash($promotion->toClass?->name) }}</td>
                                                <td>{{ $dash($headline($promotion->result)) }}</td>
                                                <td>{{ $dash($promotion->remarks) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="empty-state">No previous year promotion records are available for this student yet.</div>
                            @endif
                        </section>

                        <section class="detail-section-page" data-detail-section="records">
                            <div class="detail-section-title"><i class="bi bi-list-ul"></i>Records</div>
                            <div class="stat-strip">
                                <div class="mini-stat"><span>Total Fees</span><strong>{{ $money($feeSummary['total']) }}</strong></div>
                                <div class="mini-stat"><span>Paid Fees</span><strong>{{ $money($feeSummary['paid']) }}</strong></div>
                                <div class="mini-stat"><span>Pending Fees</span><strong>{{ $money(max(0, $feeSummary['total'] - $feeSummary['paid'])) }}</strong></div>
                                <div class="mini-stat"><span>Record Status</span><strong>{{ ($student->status ?? 1) ? 'Enabled' : 'Disabled' }}</strong></div>
                            </div>
                            <div class="detail-grid">
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-person-badge-fill"></i>System Record</div>
                                    <div class="detail-box">
                                        <div class="detail-row"><span class="detail-label">Student ID</span><span class="detail-value">{{ $dash($student->id) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Admission</span><span class="detail-value">{{ $dash($student->admission_number) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Username</span><span class="detail-value">{{ $dash($student->username) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Created</span><span class="detail-value">{{ bs_datetime($student->created_at) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Updated</span><span class="detail-value">{{ $dash($lastUpdated) }}</span></div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="detail-section-page" data-detail-section="homework">
                            <div class="detail-section-title"><i class="bi bi-check2"></i>Homework</div>
                            @include('tenant.sms.admin.students.partials._task_table', ['tasks' => $homeworkItems, 'submittedTaskIds' => $submittedTaskIds, 'dash' => $dash, 'empty' => 'No homework is assigned to this student yet.'])
                        </section>

                        <section class="detail-section-page" data-detail-section="assignments">
                            <div class="detail-section-title"><i class="bi bi-pencil-square"></i>Assignments</div>
                            @include('tenant.sms.admin.students.partials._task_table', ['tasks' => $assignmentItems, 'submittedTaskIds' => $submittedTaskIds, 'dash' => $dash, 'empty' => 'No assignments are assigned to this student yet.'])
                        </section>

                        <section class="detail-section-page" data-detail-section="attendance">
                            <div class="detail-section-title"><i class="bi bi-grid-3x3-gap-fill"></i>Attendance</div>
                            <div class="stat-strip">
                                <div class="mini-stat"><span>Total Records</span><strong>{{ $attendanceTotal }}</strong></div>
                                @foreach(\App\Models\StudentAttendanceModel::TYPES as $typeId => $meta)
                                    <div class="mini-stat"><span>{{ $meta['label'] }}</span><strong>{{ (int) ($attendanceSummary[$typeId] ?? 0) }}</strong></div>
                                @endforeach
                            </div>
                            @if($recentAttendance->isNotEmpty())
                                <table class="section-table">
                                    <thead><tr><th>Date</th><th>Status</th><th>{{ $isHE ? 'Programme' : 'Class' }}</th></tr></thead>
                                    <tbody>
                                        @foreach($recentAttendance as $attendance)
                                            @php $meta = \App\Models\StudentAttendanceModel::typeMeta($attendance->attendance_type); @endphp
                                            <tr>
                                                <td>{{ bs_date($attendance->attendance_date) }}</td>
                                                <td><span class="badge text-bg-{{ $meta['color'] }}">{{ $meta['label'] }}</span></td>
                                                <td>{{ $dash($isHE ? $heProgram : $className) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="empty-state">No attendance records are available for this student yet.</div>
                            @endif
                        </section>

                        <section class="detail-section-page" data-detail-section="library">
                            <div class="detail-section-title"><i class="bi bi-book-fill"></i>Library</div>
                            <div class="stat-strip">
                                <div class="mini-stat"><span>Recent Issues</span><strong>{{ $libraryIssues->count() }}</strong></div>
                                <div class="mini-stat"><span>Active</span><strong>{{ $activeLibraryIssues }}</strong></div>
                                <div class="mini-stat"><span>Overdue</span><strong>{{ $libraryIssues->where('status', 'overdue')->count() }}</strong></div>
                                <div class="mini-stat"><span>Returned</span><strong>{{ $libraryIssues->where('status', 'returned')->count() }}</strong></div>
                            </div>
                            @if($libraryIssues->isNotEmpty())
                                <table class="section-table">
                                    <thead><tr><th>Book</th><th>Issue Date</th><th>Due Date</th><th>Status</th></tr></thead>
                                    <tbody>
                                        @foreach($libraryIssues as $issue)
                                            <tr>
                                                <td>{{ $dash($issue->book?->title) }}</td>
                                                <td>{{ bs_date($issue->issue_date) }}</td>
                                                <td>{{ bs_date($issue->due_date) }}</td>
                                                <td>{{ $dash($headline($issue->status)) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="empty-state">No library issue records are available for this student yet.</div>
                            @endif
                        </section>

                        <section class="detail-section-page" data-detail-section="notifications">
                            <div class="detail-section-title"><i class="bi bi-bell-fill"></i>Notifications</div>
                            @if($notifications->isNotEmpty())
                                <table class="section-table">
                                    <thead><tr><th>Message</th><th>Status</th><th>Date</th></tr></thead>
                                    <tbody>
                                        @foreach($notifications as $notification)
                                            <tr>
                                                <td>{{ $dash($notification->data['message'] ?? $notification->data['title'] ?? class_basename($notification->type)) }}</td>
                                                <td>{{ $notification->read_at ? 'Read' : 'Unread' }}</td>
                                                <td>{{ bs_datetime($notification->created_at) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="empty-state">No notifications are available for this student yet.</div>
                            @endif
                        </section>

                        <section class="detail-section-page" data-detail-section="remarks">
                            <div class="detail-section-title"><i class="bi bi-chat-dots-fill"></i>Remarks</div>
                            <div class="detail-grid">
                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-info-circle-fill"></i>Student Remarks</div>
                                    <div class="detail-box">
                                        <div class="detail-row"><span class="detail-label">Promotion</span><span class="detail-value">{{ $dash($headline($student->promotion_status)) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Health</span><span class="detail-value">{{ $dash(collect([$student->blood_group, $student->height ? $student->height.' cm' : null, $student->weight ? $student->weight.' kg' : null])->filter()->implode(' / ')) }}</span></div>
                                        <div class="detail-row"><span class="detail-label">Address</span><span class="detail-value">{{ $dash($studentAddress ?: $permanentAddress) }}</span></div>
                                    </div>
                                </div>

                                <div class="detail-panel">
                                    <div class="detail-section-title"><i class="bi bi-chat-left-text-fill"></i>Remarks Log ({{ ($remarks ?? collect())->count() }})</div>
                                    @forelse(($remarks ?? collect()) as $remark)
                                        <div class="detail-box mb-2">
                                            <div class="d-flex align-items-start justify-content-between gap-2">
                                                <div>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary text-capitalize">{{ $remark->category ?: 'general' }}</span>
                                                    <div class="mt-1" style="white-space:pre-wrap;">{{ $remark->remark }}</div>
                                                    <div class="text-muted small mt-1">
                                                        <i class="bi bi-person me-1"></i>{{ $remark->author?->name ? trim($remark->author->name.' '.($remark->author->last_name ?? '')) : 'System' }}
                                                        · <i class="bi bi-calendar3 me-1"></i>{{ bs_datetime($remark->created_at) }}
                                                    </div>
                                                </div>
                                                @if($canEditStudent)
                                                    <x-confirm-modal :action="route('admin.people.remarks.destroy', $remark->id)" message="Delete this remark? This cannot be undone." method="DELETE">
                                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete remark"><i class="bi bi-trash3"></i></button>
                                                    </x-confirm-modal>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="empty-state">No remarks recorded yet. Select this student in the list and use <strong>Records → Remarks</strong> to add one.</div>
                                    @endforelse
                                </div>
                            </div>
                        </section>
                    </main>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const links = document.querySelectorAll('[data-detail-target]');
            const sections = document.querySelectorAll('[data-detail-section]');

            function showSection(target) {
                sections.forEach(section => section.classList.toggle('active', section.dataset.detailSection === target));
                links.forEach(link => link.classList.toggle('active', link.dataset.detailTarget === target));
            }

            links.forEach(link => {
                link.addEventListener('click', () => showSection(link.dataset.detailTarget));
            });
        });
    </script>
@endsection
