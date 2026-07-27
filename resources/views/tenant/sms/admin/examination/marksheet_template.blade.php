@extends('tenant.sms.layouts.app')

@section('style')
    <style>
        .marksheet-tabs .nav-link {
            border: 0;
            color: #6b7280;
            font-weight: 700;
            padding: .85rem 1rem;
        }

        .marksheet-tabs .nav-link.active {
            background: transparent;
            border-bottom: 2px solid #dc3545;
            color: #dc3545;
        }

        .template-token {
            border: 1px solid rgba(148, 163, 184, .55);
            border-radius: 4px;
            background: rgba(255, 255, 255, .55);
            color: #374151;
            cursor: pointer;
            display: inline-flex;
            font-size: .73rem;
            font-weight: 700;
            line-height: 1;
            margin: 0 .25rem .35rem 0;
            padding: .38rem .5rem;
        }

        html.dark .template-token {
            background: rgba(255, 255, 255, .08);
            color: rgba(255, 255, 255, .78);
        }

        .template-editor {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            min-height: 190px;
        }

        .built-template-grid {
            display: grid;
            gap: 2rem;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        }

        .built-template-card {
            background: #f8fafc;
            border: 1px solid rgba(148, 163, 184, .35);
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, .08);
            padding: 1rem;
        }

        .built-template-thumb {
            align-items: center;
            background: #f1f5f9;
            border: 1px solid #d8dee8;
            display: flex;
            height: 300px;
            justify-content: center;
            margin: 0 auto .9rem;
            padding: 18px;
            width: 205px;
        }

        .built-template-paper {
            background:
                linear-gradient(#eef2f7 1px, transparent 1px),
                linear-gradient(90deg, #eef2f7 1px, transparent 1px),
                #fff;
            background-size: 9px 9px;
            border: 2px solid #111827;
            color: #111827;
            height: 260px;
            overflow: hidden;
            padding: 8px;
            width: 172px;
        }

        .preview-school {
            color: #0f172a;
            font-size: 10px;
            font-weight: 900;
            line-height: 1.1;
            text-align: center;
        }

        .preview-sub {
            color: #334155;
            font-size: 5px;
            font-weight: 700;
            line-height: 1.15;
            text-align: center;
        }

        .preview-title {
            background: #0f3a70;
            color: #fff;
            font-size: 8px;
            font-weight: 900;
            margin: 5px -8px 5px;
            padding: 2px;
            text-align: center;
            text-transform: uppercase;
        }

        .preview-student-lines {
            color: #001489;
            display: grid;
            font-size: 5px;
            gap: 2px;
            grid-template-columns: repeat(3, 1fr);
            margin-bottom: 6px;
        }

        .preview-result-table,
        .preview-small-table {
            border-collapse: collapse;
            width: 100%;
        }

        .preview-result-table th,
        .preview-result-table td,
        .preview-small-table th,
        .preview-small-table td {
            border: 1px solid #d7dce4;
            font-size: 5px;
            line-height: 1.1;
            padding: 2px;
            text-align: center;
        }

        .preview-result-table th {
            background: #e8f1ff;
            font-weight: 900;
        }

        .preview-blue .preview-result-table td,
        .preview-blue .preview-result-table th {
            background: #e8f1ff;
        }

        .preview-note {
            color: #001489;
            font-size: 5px;
            font-weight: 800;
            line-height: 1.25;
        }

        .preview-bottom-grid {
            align-items: start;
            display: grid;
            gap: 8px;
            grid-template-columns: 1fr 1.45fr;
            margin-top: 12px;
        }

        .preview-signatures {
            display: flex;
            font-size: 5px;
            font-weight: 800;
            justify-content: space-between;
            margin-top: 12px;
            text-align: center;
        }

        .preview-signatures span {
            border-top: 1px dashed #111827;
            display: inline-block;
            min-width: 42px;
            padding-top: 2px;
        }

        .builder-shell {
            background: #fff;
            display: grid;
            grid-template-columns: 260px minmax(360px, 1fr) 280px;
            min-height: 820px;
        }

        .builder-side,
        .builder-settings {
            background: #f4f6f9;
            border-right: 1px solid #d9dee7;
            padding: 14px;
        }

        .builder-guide {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            color: #1e3a8a;
            font-size: 12px;
            line-height: 1.55;
            margin-bottom: 12px;
            padding: 10px;
        }

        .quick-layout-grid {
            display: grid;
            gap: 7px;
            margin-bottom: 14px;
        }

        .builder-outline {
            display: grid;
            gap: 8px;
            margin-bottom: 14px;
        }

        .builder-outline-item {
            align-items: center;
            background: #fff;
            border: 1px solid #d8dee8;
            border-radius: 8px;
            display: flex;
            gap: 6px;
            justify-content: space-between;
            padding: 7px 8px;
        }

        .builder-outline-item span {
            font-size: 11px;
            font-weight: 700;
        }

        .builder-outline-actions {
            display: flex;
            gap: 4px;
        }

        .builder-settings {
            border-left: 1px solid #d9dee7;
            border-right: 0;
        }

        .component-group {
            background: #e9edf3;
            border-radius: 6px;
            margin-bottom: 12px;
            padding: 10px;
        }

        .component-group h6 {
            color: #0f3a70;
            font-size: 12px;
            font-weight: 900;
            margin-bottom: 8px;
        }

        .component-pill {
            align-items: center;
            background: #fff;
            border: 1px solid #d8dee8;
            border-radius: 4px;
            color: #111827;
            display: flex;
            font-size: 11px;
            font-weight: 700;
            justify-content: space-between;
            margin-bottom: 6px;
            padding: 7px;
        }

        .builder-canvas-wrap {
            overflow: auto;
            padding: 18px 28px 38px;
        }

        .builder-toolbar {
            align-items: center;
            border: 1px solid #d8dee8;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            margin: 0 auto 14px;
            max-width: 640px;
            padding: 8px 10px;
        }

        .builder-paper {
            background:
                linear-gradient(#edf2f7 1px, transparent 1px),
                linear-gradient(90deg, #edf2f7 1px, transparent 1px),
                #fff;
            background-size: 13px 13px;
            border: 3px solid #0f3a70;
            box-shadow: 0 10px 24px rgba(15, 23, 42, .12);
            color: #111827;
            margin: 0 auto;
            min-height: 900px;
            padding: 18px;
            width: 620px;
        }

        .builder-paper .preview-school {
            color: #0f3a70;
            font-size: 24px;
        }

        .builder-paper .preview-sub {
            font-size: 11px;
        }

        .builder-paper .preview-title {
            font-size: 19px;
            margin-left: -18px;
            margin-right: -18px;
        }

        .builder-paper .preview-student-lines {
            font-size: 11px;
            margin-bottom: 14px;
        }

        .builder-paper .preview-result-table th,
        .builder-paper .preview-result-table td,
        .builder-paper .preview-small-table th,
        .builder-paper .preview-small-table td {
            font-size: 10px;
            padding: 6px 5px;
        }

        .builder-paper .preview-note,
        .builder-paper .preview-signatures {
            font-size: 11px;
        }

        .builder-paper table {
            border-collapse: collapse;
            margin: 14px 0;
            width: 100%;
        }

        .builder-paper th,
        .builder-paper td {
            border: 1px solid #d7dce4;
            font-size: 10px;
            padding: 6px;
        }

        .builder-paper .school-line,
        .builder-paper .signature-row {
            align-items: center;
            display: flex;
            gap: 16px;
            justify-content: space-between;
        }

        .builder-paper .school-logo {
            border: 1px solid #d1d5db;
            height: 58px;
            object-fit: contain;
            width: 58px;
        }

        .builder-paper h1,
        .builder-paper h2,
        .builder-paper p {
            margin: 0 0 8px;
            text-align: center;
        }

        .builder-paper h1 {
            color: #0f3a70;
            font-size: 22px;
        }

        .builder-paper h2 {
            font-size: 16px;
        }

        .builder-paper .signature-row {
            margin-top: 24px;
        }

        .builder-paper .signature-row div {
            border-top: 1px solid #111827;
            padding-top: 5px;
            text-align: center;
            width: 30%;
        }

        .builder-shell .btn-primary,
        .builder-shell .component-pill .btn-primary {
            background: #0ea5a4;
            border-color: #0ea5a4;
        }

        @media (max-width: 1180px) {
            .builder-shell {
                grid-template-columns: 1fr;
            }

            .builder-side,
            .builder-settings {
                border: 0;
            }
        }

        .built-template-category {
            border-top: 1px solid rgba(148, 163, 184, .35);
            margin-top: 2rem;
            padding-top: 2rem;
        }

        .built-template-category:first-child {
            border-top: 0;
            margin-top: 0;
            padding-top: 0;
        }

        .preview-paper {
            background: #fff;
            color: #111827;
            margin: 0 auto;
            max-width: 900px;
            min-height: auto;
            padding: 20px;
        }

        .preview-paper table {
            border-collapse: collapse;
            width: 100%;
        }

        .preview-paper th,
        .preview-paper td {
            border: 1px solid #2f343b;
            font-size: 12px;
            padding: 6px 8px;
        }

        .preview-paper .school-line,
        .preview-paper .signature-row {
            align-items: center;
            display: flex;
            gap: 16px;
            justify-content: space-between;
        }

        .preview-paper .school-logo {
            border: 1px solid #d1d5db;
            height: 58px;
            object-fit: contain;
            width: 58px;
        }

        .preview-paper h1,
        .preview-paper h2,
        .preview-paper p {
            margin: 0;
            text-align: center;
        }

        .preview-paper h1 {
            font-size: 24px;
            text-transform: uppercase;
        }

        .preview-paper h2 {
            font-size: 17px;
            margin-top: 10px;
        }

        .preview-paper .exam-title,
        .preview-paper .print-date {
            font-size: 12px;
            margin: 4px 0 12px;
        }

        .preview-paper .student-profile,
        .preview-paper .marks-grid,
        .preview-paper .nep-summary,
        .preview-paper .grading-scale {
            margin-top: 14px;
        }

        .preview-paper .photo-cell {
            text-align: center;
            width: 108px;
        }

        .preview-paper .signature-row {
            margin-top: 28px;
        }

        .preview-paper .signature-row div {
            border-top: 1px solid #111827;
            font-size: 12px;
            padding-top: 6px;
            text-align: center;
            width: 30%;
        }

        .exact-sheet {
            background: #fff;
            color: #222;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            letter-spacing: .015em;
            line-height: 1.3;
            margin: 0 auto;
            min-height: 1120px;
            padding: 18px;
            width: min(840px, 100%);
        }

        .exact-sheet * {
            box-sizing: border-box;
        }

        .exact-frame {
            border: 4px solid #000;
            min-height: 1080px;
            padding: 24px 28px;
            position: relative;
        }

        .exact-head {
            position: relative;
            text-align: center;
        }

        .exact-head h1,
        .exact-head h2,
        .exact-head h3,
        .exact-head p {
            margin: 0;
        }

        .exact-head h1 {
            font-size: 25px;
            font-weight: 800;
        }

        .exact-head h2 {
            font-size: 23px;
            font-weight: 800;
        }

        .exact-head h3 {
            font-size: 15px;
            margin-top: 10px;
        }

        .brand-logo {
            align-items: center;
            color: #1f2b52;
            display: flex;
            flex-direction: column;
            font-size: 16px;
            font-weight: 800;
            gap: 5px;
            line-height: 1;
            max-width: 110px;
            text-align: center;
        }

        .brand-logo img {
            height: 52px;
            max-width: 100px;
            object-fit: contain;
        }

        .brand-logo .mark {
            align-items: center;
            border: 2px solid #0f3a70;
            border-radius: 50%;
            color: #0f3a70;
            display: flex;
            font-size: 13px;
            height: 46px;
            justify-content: center;
            width: 46px;
        }

        .exact-logo-left {
            left: 20px;
            position: absolute;
            top: 6px;
        }

        .exact-blue {
            color: #00068d;
        }

        .exact-green {
            color: #0b8a3b;
        }

        .exact-dotted {
            border-bottom: 2px dotted #444;
            color: #333;
            display: inline-block;
            font-weight: 700;
            min-width: 130px;
            text-align: center;
        }

        .exact-student-lines {
            color: #00068d;
            font-size: 14px;
            line-height: 1.55;
            margin: 34px 0 46px;
            text-transform: uppercase;
        }

        .exact-student-lines.compact {
            margin: 18px 0 18px;
            text-transform: none;
        }

        .exact-table {
            border-collapse: collapse;
            width: 100%;
        }

        .exact-table th,
        .exact-table td {
            border: 2px solid #dfdfdf;
            font-size: 11px;
            letter-spacing: .02em;
            padding: 5px 7px;
            text-align: center;
            vertical-align: middle;
        }

        .exact-table th {
            font-weight: 800;
            line-height: 1.05;
            text-transform: uppercase;
        }

        .exact-table.left td,
        .exact-table.left th {
            text-align: left;
        }

        .exact-gpa-box {
            border: 1px solid #111;
            color: #00068d;
            font-size: 14px;
            margin-top: 105px;
            padding: 4px;
            text-align: center;
        }

        .exact-attendance {
            align-items: center;
            border-bottom: 1px solid #111;
            color: #00068d;
            display: flex;
            gap: 24px;
            margin: 18px 8px 8px;
            padding-bottom: 8px;
        }

        .exact-note {
            border-bottom: 2px solid #005aff;
            color: #0b8a3b;
            font-size: 13px;
            font-weight: 800;
            padding-bottom: 8px;
            text-align: center;
        }

        .exact-two-cols {
            display: grid;
            align-items: start;
            gap: 42px;
            grid-template-columns: 230px 1fr;
            margin-top: 16px;
        }

        .exact-signs {
            align-items: end;
            color: #00068d;
            display: grid;
            font-size: 14px;
            font-weight: 600;
            grid-template-columns: repeat(3, 1fr);
            left: 32px;
            position: absolute;
            right: 32px;
            text-align: center;
        }

        .exact-signs.bottom {
            bottom: 10px;
        }

        .exact-signs .line {
            border-top: 2px dashed #111;
            display: inline-block;
            min-width: 112px;
            padding-top: 4px;
        }

        .exact-v2 {
            font-family: Georgia, "Times New Roman", serif;
        }

        .exact-v2 .exact-frame {
            border-width: 1px;
            min-height: 1080px;
            padding: 22px 16px;
        }

        .exact-v2 .exact-head h1 {
            font-size: 28px;
        }

        .exact-v2 .exact-student-lines {
            color: #222;
            font-size: 14px;
            line-height: 1.6;
            margin: 28px 0 18px;
            text-transform: uppercase;
        }

        .exact-v2 .exact-footer-note {
            border-top: 1px solid #111;
            bottom: 0;
            font-size: 12px;
            left: 0;
            line-height: 1.28;
            padding: 6px 10px;
            position: absolute;
            right: 0;
        }

        .exact-neb3 .exact-frame {
            border: 1px solid #e5e7eb;
            box-shadow: 0 0 4px rgba(15, 23, 42, .1);
        }

        .exact-neb3 .exact-head h2 {
            font-size: 19px;
            font-weight: 500;
        }

        .exact-neb3 .exact-head p {
            font-size: 17px;
            line-height: 1.05;
        }

        .exact-blue-table th,
        .exact-blue-table td {
            background: #e7f1ff;
        }

        .exact-neb3 .exact-student-lines {
            color: #111;
            font-size: 16px;
            line-height: 1.45;
            margin-left: 42px;
            text-transform: uppercase;
        }

        .exact-grade2 .exact-frame {
            padding: 0 22px 18px;
        }

        .exact-grade2 .exact-head {
            border-bottom: 1px solid #111;
            margin: 0 -22px 0;
            padding: 0 22px 10px;
        }

        .exact-grade2 .exact-head h1 {
            font-size: 25px;
        }

        .exact-grade2 .info-grid {
            color: #00068d;
            display: grid;
            font-size: 14px;
            gap: 20px;
            grid-template-columns: repeat(3, 1fr);
            margin: 0 0 24px;
            padding-top: 0;
        }

        .exact-box-row {
            display: grid;
            gap: 42px;
            grid-template-columns: 1fr 1.25fr;
            margin-top: 86px;
        }

        .builder-code-editor {
            border-top: 1px solid #d9dee7;
        }

        .builder-help {
            color: #64748b;
            font-size: 11px;
        }

        .component-pill.filtered-out {
            display: none;
        }

        .builder-live-empty {
            border: 1px dashed #94a3b8;
            color: #64748b;
            margin: 12px 0;
            padding: 12px;
            text-align: center;
        }

        .report-preset {
            border: 2px solid #111827;
            letter-spacing: .02em;
            padding: 18px;
        }

        .report-preset .school-line > div {
            flex: 1;
        }

        .report-preset h1 {
            letter-spacing: .03em;
        }

        .report-preset .preset-student-line {
            color: #001489;
            font-weight: 700;
            margin-top: 18px;
            text-transform: uppercase;
        }

        .report-neb-two {
            font-family: Georgia, "Times New Roman", serif;
        }

        .report-neb-three .marks-grid th,
        .report-neb-three .marks-grid td {
            background: #e8f1ff;
        }

        .report-grade-two {
            border-width: 3px;
        }

        .exact-mini-box {
            border: 1px solid #111;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .exact-mini-box > div {
            min-height: 104px;
            padding: 10px 14px;
        }

        .exact-mini-box > div:first-child {
            border-right: 1px solid #111;
        }
    </style>
@endsection

@section('content')
    @php
        $sections = $templateSections ?? [];
        $enabled = old('enabled_sections', $editRecord->enabled_sections ?? ['attendance_percentage', 'grading_scale', 'position', 'cumulative_average', 'remark', 'result']);
        $headerContent = old('header_content', $editRecord->header_content ?? $defaultHeaderContent);
        $footerContent = old('footer_content', $editRecord->footer_content ?? $defaultFooterContent);
        $isEditing = (bool) $editRecord;
        $routeBase = $routeBase ?? 'admin.report-card.templates';
        $storeRoute = $storeRoute ?? $routeBase . '.store';
        $deleteRoute = $deleteRoute ?? $routeBase . '.delete';
        $activeTab = request('tab', $isEditing ? 'template-form' : ($getRecord->isNotEmpty() ? 'template-list' : 'template-gallery'));
        $builtInGroups = collect($builtInTemplates ?? [])->groupBy('category');
        $schoolName = \App\Models\SiteSetting::get('school_name', tenant('name') ?? 'Your School Name');
        $schoolAddress = \App\Models\SiteSetting::get('school_address', 'School Address');
        $schoolPhone = \App\Models\SiteSetting::get('school_phone', '');
        $schoolEmail = \App\Models\SiteSetting::get('school_email', '');
        $schoolLogo = \App\Models\SiteSetting::get('logo');
        $formName = old('name', $editRecord->name ?? 'New Result Card Template');
        $templateCount = $getRecord->count();
        $withBackgroundCount = $getRecord->filter(fn ($template) => filled($template->background_image))->count();
        $withLogoCount = $getRecord->filter(fn ($template) => filled($template->logo_image))->count();
        $builderComponents = [
            'School Information' => ['School Name', 'School Logo', 'School Address', 'School Motto', 'School Phone', 'Established Year'],
            'Student Information' => ['Student Name', 'Id', 'Class', 'Section', 'Roll No', 'Father Name', 'Mother Name', 'DOB (BS)', 'DOB (AD)'],
            'Exam Information' => ['Exam Name', 'Symbol No', 'Current Date BS', 'Issue Date BS', 'HSEB Symbol Number'],
            'Table Information' => ['Marks & Grade Table', 'Grade Table', 'Marks Table', 'NEB V2 Table', 'Secondary Default Table', 'Attendance Table'],
            'Signature Information' => ['Principal Sign', 'Teacher Name', 'Teacher Signature', 'Prepared By Sign'],
            'Footer Information' => ['Grading Format Table', 'Present Percentage', 'Absent Percentage', 'Notes'],
        ];
    @endphp

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                    <h4 class="mb-0 fw-semibold text-dark">
                        <i class="bi bi-file-earmark-richtext text-danger me-2"></i>Report Card Builder
                    </h4>
                    <div class="d-flex gap-2 flex-wrap">
                        {{-- NEW: Print report cards using a saved template --}}
                        <a href="{{ route('admin.report-card.print') }}"
                            class="btn btn-sm btn-success fw-semibold">
                            <i class="bi bi-printer-fill me-1"></i>Print Report Cards
                        </a>
                        @canFeature('ai_report_remarks')
                        <a href="{{ route('admin.report_remarks.ai.create') }}"
                            class="btn btn-sm fw-semibold"
                            style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;">
                            <i class="bi bi-stars me-1"></i>AI Report Remarks
                        </a>
                        @endcanFeature
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="text-muted small">Saved templates</div>
                                <div class="fs-4 fw-bold">{{ $templateCount }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="text-muted small">With school logo</div>
                                <div class="fs-4 fw-bold">{{ $withLogoCount }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="text-muted small">With background asset</div>
                                <div class="fs-4 fw-bold">{{ $withBackgroundCount }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body pb-0">
                        <ul class="nav marksheet-tabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'template-list' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#template-list" type="button" role="tab">
                                    <i class="bi bi-list-ul me-1"></i>My Templates
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'template-gallery' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#template-gallery" type="button" role="tab">
                                    <i class="bi bi-grid-3x3-gap-fill me-1"></i>Explore Templates
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'template-form' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#template-form" type="button" role="tab">
                                    <i class="bi bi-pencil-square me-1"></i>{{ $isEditing ? 'Edit Template' : 'Create Template' }}
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane fade {{ $activeTab === 'template-list' ? 'show active' : '' }}" id="template-list" role="tabpanel">
                            <div class="card-body pt-3">
                                <div class="d-flex justify-content-end mb-3">
                                    <button class="btn btn-danger" data-bs-toggle="tab" data-bs-target="#template-form" type="button">
                                        <i class="bi bi-plus-circle-fill me-1"></i>Create Template
                                    </button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0" id="marksheet-template-table">
                                        <thead>
                                            <tr class="table-light">
                                                <th style="width:70px;">Sl</th>
                                                <th>Template Name</th>
                                                <th>Page Layout</th>
                                                <th>Background Image</th>
                                                <th>Created At</th>
                                                <th style="width:150px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($getRecord as $row)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td class="fw-semibold">{{ $row->name }}</td>
                                                    <td>{{ strtoupper(str_replace('_', ' ', $row->page_layout)) }}</td>
                                                    <td>
                                                        @if ($row->background_image)
                                                            <img src="{{ url(Storage::url($row->background_image)) }}" alt="Background" style="width:34px;height:44px;object-fit:cover;border:1px solid #d1d5db;">
                                                        @else
                                                            <span class="text-muted small">Not set</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ bs_date($row->created_at, 'd M Y') }}</td>
                                                    <td>
                                                        <script type="application/json" id="template-preview-{{ $row->id }}">
                                                            {!! json_encode([
                                                                'header' => $row->header_content ?: $defaultHeaderContent,
                                                                'footer' => $row->footer_content ?: $defaultFooterContent,
                                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
                                                        </script>
                                                        <button class="btn btn-sm btn-outline-secondary preview-template-btn" type="button" data-template-id="{{ $row->id }}">
                                                            <i class="bi bi-list"></i>
                                                        </button>
                                                        <a class="btn btn-sm btn-outline-primary" href="{{ route($routeBase, ['edit' => $row->id, 'tab' => 'template-form']) }}">
                                                            <i class="bi bi-pencil-fill"></i>
                                                        </a>
                                                        <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this template?')" href="{{ route($deleteRoute, ['id' => $row->id, '_redirect_route' => $routeBase]) }}">
                                                            <i class="bi bi-trash3-fill"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td class="text-center text-muted py-4">—</td>
                                                    <td class="text-center text-muted py-4">No templates yet</td>
                                                    <td class="text-center text-muted py-4">—</td>
                                                    <td class="text-center text-muted py-4">—</td>
                                                    <td class="text-center text-muted py-4">—</td>
                                                    <td class="text-center text-muted py-4">Create one to begin</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade {{ $activeTab === 'template-gallery' ? 'show active' : '' }}" id="template-gallery" role="tabpanel">
                            <div class="card-body pt-3">
                                <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
                                    <div>
                                        <h6 class="fw-bold mb-1">Built-in Report Card Templates</h6>
                                        <p class="text-muted small mb-0">Schools can add a template to their account and customize it anytime.</p>
                                    </div>
                                    <button class="btn btn-danger" data-bs-toggle="tab" data-bs-target="#template-form" type="button">
                                        <i class="bi bi-plus-circle-fill me-1"></i>Create Template
                                    </button>
                                </div>

                                @foreach ($builtInGroups as $category => $templates)
                                    <section class="built-template-category">
                                        <h6 class="text-center fw-bold text-uppercase mb-4">{{ $category }}</h6>
                                        <div class="built-template-grid">
                                            @foreach ($templates as $template)
                                                <article class="built-template-card">
                                                    <div class="built-template-thumb">
                                                        <div class="built-template-paper preview-{{ $template['preview'] ?? 'default' }} {{ in_array($template['preview'] ?? '', ['neb-v2', 'neb-3', 'grade-2'], true) ? 'preview-blue' : '' }}">
                                                            <div class="preview-school">{{ $schoolName }}</div>
                                                            <div class="preview-sub">{{ $schoolAddress }}<br>{{ $schoolPhone }}</div>
                                                            <div class="preview-title">Grade Sheet</div>
                                                            <div class="preview-student-lines">
                                                                <span>Name: John Doe</span>
                                                                <span>Roll No: 10</span>
                                                                <span>Grade: 1</span>
                                                            </div>
                                                            <table class="preview-result-table">
                                                                <thead>
                                                                    <tr><th>Code</th><th>Subjects</th><th>CH</th><th>GP</th><th>Grade</th><th>FG</th></tr>
                                                                </thead>
                                                                <tbody>
                                                                    <tr><td>0001</td><td>Subject 1</td><td>3</td><td>3.6</td><td>A</td><td>A</td></tr>
                                                                    <tr><td>0002</td><td>Subject 1 PR</td><td>1</td><td>3.6</td><td>A</td><td></td></tr>
                                                                    <tr><td>0003</td><td>Subject 2</td><td>3</td><td>4</td><td>A+</td><td>A+</td></tr>
                                                                    <tr><td>0004</td><td>Subject 3</td><td>4</td><td>4</td><td>A+</td><td>A+</td></tr>
                                                                </tbody>
                                                            </table>
                                                            <div class="preview-bottom-grid">
                                                                <div class="preview-note">Attendance<br>Present Days: 80<br>Absent Days: 10</div>
                                                                <table class="preview-small-table">
                                                                    <tr><th colspan="3">Grading / GPA System</th></tr>
                                                                    <tr><td>A+</td><td>4.0</td><td>Outstanding</td></tr>
                                                                    <tr><td>A</td><td>3.6</td><td>Excellent</td></tr>
                                                                    <tr><td>B+</td><td>3.2</td><td>Very Good</td></tr>
                                                                </table>
                                                            </div>
                                                            <div class="preview-signatures">
                                                                <span>Class Teacher</span>
                                                                <span>Principal</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <h6 class="fw-bold mb-1">{{ $template['name'] }}</h6>
                                                    <p class="small text-muted mb-3">{{ $template['description'] }}</p>
                                                    <script type="application/json" class="built-template-json">
                                                        {!! json_encode([
                                                            'title' => $template['name'] . ' Preview',
                                                            'preview' => $template['preview'] ?? null,
                                                            'header' => $template['header_content'],
                                                            'footer' => $template['footer_content'],
                                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
                                                    </script>
                                                    <button class="btn btn-sm btn-outline-secondary w-100 mb-2 preview-built-template" type="button">
                                                        <i class="bi bi-eye-fill me-1"></i>Preview
                                                    </button>
                                                    <form method="POST" action="{{ route($storeRoute) }}">
                                                        @csrf
                                                        <input type="hidden" name="_redirect_route" value="{{ $routeBase }}">
                                                        <input type="hidden" name="open_editor" value="1">
                                                        <input type="hidden" name="name" value="{{ $template['name'] }}">
                                                        <input type="hidden" name="page_layout" value="{{ $template['page_layout'] }}">
                                                        <input type="hidden" name="photo_style" value="{{ $template['photo_style'] }}">
                                                        <input type="hidden" name="photo_size" value="{{ $template['photo_size'] }}">
                                                        <input type="hidden" name="top_space" value="20">
                                                        <input type="hidden" name="bottom_space" value="20">
                                                        <input type="hidden" name="left_space" value="20">
                                                        <input type="hidden" name="right_space" value="20">
                                                        <textarea class="d-none" name="header_content">{{ $template['header_content'] }}</textarea>
                                                        <textarea class="d-none" name="footer_content">{{ $template['footer_content'] }}</textarea>
                                                        @foreach ($template['enabled_sections'] as $section)
                                                            <input type="hidden" name="enabled_sections[]" value="{{ $section }}">
                                                        @endforeach
                                                        <button class="btn btn-sm btn-outline-primary w-100">
                                                            <i class="bi bi-plus-circle me-1"></i>Add and Customize
                                                        </button>
                                                    </form>
                                                </article>
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach
                            </div>
                        </div>

                        <div class="tab-pane fade {{ $activeTab === 'template-form' ? 'show active' : '' }}" id="template-form" role="tabpanel">
                            <form method="POST" action="{{ route($storeRoute) }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="id" value="{{ $editRecord->id ?? '' }}">
                                <input type="hidden" name="_redirect_route" value="{{ $routeBase }}">

                                <div class="builder-shell">
                                    <aside class="builder-side">
                                        <div class="fw-bold text-center mb-2">Components</div>
                                        <div class="builder-guide">
                                            <strong>Easy path:</strong> choose a quick layout, add components, then use the outline on the right to reorder or remove sections.
                                        </div>
                                        <div class="small fw-bold mb-2">Quick layouts</div>
                                        <div class="quick-layout-grid">
                                            <button class="btn btn-sm btn-outline-primary quick-layout" data-layout="school_header" type="button">School Header</button>
                                            <button class="btn btn-sm btn-outline-primary quick-layout" data-layout="student_summary" type="button">Student Summary</button>
                                            <button class="btn btn-sm btn-outline-primary quick-layout" data-layout="result_footer" type="button">Result Footer</button>
                                            <button class="btn btn-sm btn-outline-danger quick-layout" data-layout="clear_all" type="button">Start Blank</button>
                                        </div>
                                        <input class="form-control form-control-sm mb-3" id="component-search" type="search" placeholder="Search components">
                                        <button class="btn btn-sm btn-primary w-100 mb-2 add-builder-component" data-component="temporary_table" type="button">Add Temporary Table</button>
                                        <p class="builder-help mb-3">Click Add to place a live field into the report. Every added field is saved with this template.</p>
                                        @foreach($builderComponents as $group => $items)
                                            <div class="component-group">
                                                <h6>{{ $group }} <i class="bi bi-chevron-down float-end"></i></h6>
                                                @foreach($items as $item)
                                                    <div class="component-pill">
                                                        <span>{{ $item }}</span>
                                                        <button class="btn btn-sm btn-primary py-0 px-2 add-builder-component" data-component="{{ \Illuminate\Support\Str::slug($item, '_') }}" type="button">Add</button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </aside>

                                    <section class="builder-canvas-wrap">
                                        <div class="builder-toolbar">
                                            <a href="{{ route($routeBase) }}" class="btn btn-sm btn-link text-decoration-none"><i class="bi bi-chevron-left"></i> Back</a>
                                            <input class="form-control form-control-sm text-center fw-bold text-primary border-0" style="max-width:320px;" value="{{ $formName }}" data-sync-target="input[name=name]">
                                            <button class="btn btn-sm btn-primary"><i class="bi bi-cloud-arrow-up-fill me-1"></i>{{ $isEditing ? 'Update' : 'Save' }}</button>
                                        </div>
                                        <div class="builder-paper" id="builder-live-paper"></div>
                                    </section>

                                    <aside class="builder-settings">
                                        <div class="fw-bold mb-2">Paper Settings:</div>
                                        <label class="form-label small fw-semibold mb-1">Size</label>
                                        <select class="form-select form-select-sm mb-3" data-sync-target="select[name=page_layout]">
                                            <option value="a4_portrait">A4</option>
                                        </select>
                                        <label class="form-label small fw-semibold mb-1">Orientation</label>
                                        <div class="d-flex gap-3 small mb-3">
                                            <label><input class="builder-layout-radio" type="radio" value="a4_portrait" @checked(old('page_layout', $editRecord->page_layout ?? 'a4_portrait') === 'a4_portrait')> Portrait</label>
                                            <label><input class="builder-layout-radio" type="radio" value="a4_landscape" @checked(old('page_layout', $editRecord->page_layout ?? '') === 'a4_landscape')> Landscape</label>
                                        </div>
                                        <label class="form-label small fw-semibold mb-1">Manual (mm)</label>
                                        <div class="d-flex gap-2 mb-3">
                                            <input class="form-control form-control-sm" value="204">
                                            <input class="form-control form-control-sm" value="297">
                                        </div>
                                        <label class="form-label small fw-semibold mb-1">Background Color</label>
                                        <input class="form-control form-control-sm mb-3" type="color" value="#ffffff">
                                        <label class="form-label small fw-semibold mb-1">Add Image</label>
                                        <input class="form-control form-control-sm mb-2" type="file" name="background_image" accept="image/*">
                                        <label class="small"><input type="checkbox"> Remove Background Image</label>
                                        <hr>
                                        <label class="form-label small fw-semibold mb-1">Insert Area</label>
                                        <div class="d-flex gap-3 small mb-3">
                                            <label><input type="radio" name="builder_target" value="header" checked> Header</label>
                                            <label><input type="radio" name="builder_target" value="footer"> Footer</label>
                                        </div>
                                        <label class="form-label small fw-semibold mb-1">Custom Text</label>
                                        <div class="input-group input-group-sm mb-3">
                                            <input class="form-control" id="builder-custom-text" placeholder="Type text">
                                            <button class="btn btn-primary" id="add-custom-text" type="button">Add</button>
                                        </div>
                                        <button class="btn btn-sm btn-outline-secondary w-100" data-bs-toggle="collapse" data-bs-target="#advanced-template-fields" type="button">
                                            Edit HTML / Advanced Fields
                                        </button>
                                        <hr>
                                        <div class="fw-bold mb-2">Structure Outline</div>
                                        <div class="small text-muted mb-2">Move or remove blocks without touching code.</div>
                                        <div class="small fw-semibold mb-1">Header</div>
                                        <div id="header-outline" class="builder-outline"></div>
                                        <div class="small fw-semibold mb-1">Footer</div>
                                        <div id="footer-outline" class="builder-outline"></div>
                                    </aside>
                                </div>

                                <div class="card-body builder-code-editor collapse" id="advanced-template-fields">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">Template Name <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <input class="form-control" name="name" value="{{ $formName }}" required>
                                        </div>

                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">Page Layout <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <select class="form-select" name="page_layout" required>
                                                <option value="a4_portrait" @selected(old('page_layout', $editRecord->page_layout ?? 'a4_portrait') === 'a4_portrait')>A4 Portrait</option>
                                                <option value="a4_landscape" @selected(old('page_layout', $editRecord->page_layout ?? '') === 'a4_landscape')>A4 Landscape</option>
                                            </select>
                                        </div>

                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">User Photo Style <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-5">
                                            <select class="form-select" name="photo_style" required>
                                                <option value="square" @selected(old('photo_style', $editRecord->photo_style ?? 'square') === 'square')>Square</option>
                                                <option value="rounded" @selected(old('photo_style', $editRecord->photo_style ?? '') === 'rounded')>Rounded</option>
                                                <option value="circle" @selected(old('photo_style', $editRecord->photo_style ?? '') === 'circle')>Circle</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <input class="form-control" type="number" name="photo_size" value="{{ old('photo_size', $editRecord->photo_size ?? 120) }}" min="40" max="240" required>
                                        </div>

                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">Layout Spacing <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row g-2">
                                                <div class="col-md-6"><input class="form-control" type="number" name="top_space" placeholder="Top Space (px)" value="{{ old('top_space', $editRecord->top_space ?? 20) }}" min="0" max="200" required></div>
                                                <div class="col-md-6"><input class="form-control" type="number" name="bottom_space" placeholder="Bottom Space (px)" value="{{ old('bottom_space', $editRecord->bottom_space ?? 20) }}" min="0" max="200" required></div>
                                                <div class="col-md-6"><input class="form-control" type="number" name="right_space" placeholder="Right Space (px)" value="{{ old('right_space', $editRecord->right_space ?? 20) }}" min="0" max="200" required></div>
                                                <div class="col-md-6"><input class="form-control" type="number" name="left_space" placeholder="Left Space (px)" value="{{ old('left_space', $editRecord->left_space ?? 20) }}" min="0" max="200" required></div>
                                            </div>
                                        </div>

                                        @foreach (['left_signature' => 'Left Signature', 'middle_signature' => 'Middle Signature', 'right_signature' => 'Right Signature', 'logo_image' => 'Logo Image'] as $field => $label)
                                            <div class="col-md-3 text-md-end">
                                                <label class="form-label small fw-semibold text-secondary mb-0">{{ $label }}</label>
                                            </div>
                                            <div class="col-md-9">
                                                <input class="form-control" type="file" name="{{ $field }}" accept="image/*">
                                                @if (!empty($editRecord?->{$field}))
                                                    <div class="small mt-1">
                                                        <a href="{{ url(Storage::url($editRecord->{$field})) }}" target="_blank">Current file</a>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach

                                        <div class="col-md-3 text-md-end align-self-start">
                                            <label class="form-label small fw-semibold text-secondary">Header Content <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <textarea class="form-control template-editor" rows="10" id="header_content" name="header_content">{{ $headerContent }}</textarea>
                                            <div class="mt-2 token-bank" data-target="#header_content">
                                                @foreach ($templateVariables as $variable)
                                                    <span class="template-token" data-token="{ {{ $variable }} }">{{ '{' . $variable . '}' }}</span>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="col-md-3 text-md-end align-self-start">
                                            <label class="form-label small fw-semibold text-secondary">Footer Content <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <textarea class="form-control template-editor" rows="10" id="footer_content" name="footer_content">{{ $footerContent }}</textarea>
                                            <div class="mt-2 token-bank" data-target="#footer_content">
                                                @foreach ($templateVariables as $variable)
                                                    <span class="template-token" data-token="{ {{ $variable }} }">{{ '{' . $variable . '}' }}</span>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="col-md-3"></div>
                                        <div class="col-md-9">
                                            <div class="row g-2">
                                                @foreach ($sections as $key => $label)
                                                    <div class="col-md-3">
                                                        <label class="form-check small fw-semibold">
                                                            <input class="form-check-input" type="checkbox" name="enabled_sections[]" value="{{ $key }}" @checked(in_array($key, $enabled, true))>
                                                            {{ $label }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-footer d-flex justify-content-end gap-2">
                                    <button type="button" class="btn btn-outline-secondary px-4" id="preview-current-template">
                                        <i class="bi bi-eye-fill me-1"></i>Preview
                                    </button>
                                    <button class="btn btn-danger px-5">
                                        <i class="bi bi-plus-circle-fill me-1"></i>Save
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <div class="modal fade" id="templatePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title" id="template-preview-title"><i class="bi bi-list me-1"></i>Template View</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-secondary bg-opacity-25">
                    <div class="preview-paper" id="template-preview-paper"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    {{-- DataTables loaded here (only this page uses it) instead of globally on
         every admin page. Renders after jQuery in the layout, before the init. --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(function() {
            const schoolProfile = {
                name: @json($schoolName),
                address: @json($schoolAddress),
                phone: @json($schoolPhone),
                email: @json($schoolEmail),
                logo: @json($schoolLogo ? url(Storage::url($schoolLogo)) : null),
            };

            const marksheetTable = $('#marksheet-template-table');
            if (marksheetTable.find('tbody tr').length > 0) {
                marksheetTable.DataTable({
                    pageLength: 25,
                    order: [[0, 'asc']],
                    columnDefs: [{ orderable: false, targets: [3, 5] }],
                    language: {
                        search: 'Search templates:',
                        emptyTable: 'No report card templates created yet.'
                    }
                });
            }

            $('.template-token').on('click', function() {
                const target = $(this).closest('.token-bank').data('target');
                const token = $(this).text();
                const input = document.querySelector(target);
                const start = input.selectionStart || input.value.length;
                const end = input.selectionEnd || input.value.length;
                input.value = input.value.substring(0, start) + token + input.value.substring(end);
                input.focus();
                input.selectionStart = input.selectionEnd = start + token.length;
            });

            $('[data-sync-target]').on('input change', function() {
                const target = $(this).data('sync-target');
                $(target).val($(this).val());
            });

            function escapeHtml(value) {
                return $('<div>').text(value || '').html();
            }

            function schoolLogoMarkup() {
                if (schoolProfile.logo) {
                    return `<div class="brand-logo"><img src="${escapeHtml(schoolProfile.logo)}" alt="School logo"></div>`;
                }

                const initials = (schoolProfile.name || 'School')
                    .split(/\s+/)
                    .filter(Boolean)
                    .slice(0, 3)
                    .map(part => part.charAt(0))
                    .join('')
                    .toUpperCase();

                return `<div class="brand-logo"><span class="mark">${escapeHtml(initials)}</span><strong>${escapeHtml(schoolProfile.name)}</strong></div>`;
            }

            function sampleContent(html) {
                const replacements = {
                    // {logo} is a URL — templates wrap it in <img src="{logo}">. (Emitting an
                    // <img> here would nest inside that tag and break the markup.)
                    '{logo}': schoolProfile.logo ? escapeHtml(schoolProfile.logo) : '',
                    '{student_photo}': '<span style="display:inline-block;width:84px;height:96px;border:1px solid #9ca3af;line-height:96px;text-align:center;">Photo</span>',
                    '{institute_name}': escapeHtml(schoolProfile.name),
                    '{institute_address}': escapeHtml(schoolProfile.address),
                    '{institute_mobile_no}': escapeHtml(schoolProfile.phone),
                    '{institute_email}': escapeHtml(schoolProfile.email),
                    '{exam_name}': 'First Terminal Assessment',
                    '{academic_session}': '2082',
                    '{name}': 'Sample Student',
                    '{register_no}': 'REG-001',
                    '{father_name}': 'Father Name',
                    '{mother_name}': 'Mother Name',
                    '{roll}': '12',
                    '{birthday}': '2088-01-01',
                    '{class}': 'Six',
                    '{section}': 'A',
                    '{gender}': 'Male',
                    '{cumulative_average}': '3.20',
                    '{result}': 'Graded',
                    '{attendance_percentage}': '92%',
                    '{position}': '2nd',
                    '{class_average}': '3.10',
                    '{subject_position}': '1st',
                    '{principal_comments}': 'Good progress with steady participation.',
                    '{teacher_comments}': 'Keep improving theory and internal work.',
                    '{left_signature}': '',
                    '{middle_signature}': '',
                    '{right_signature}': '',
                    '{print_date}': '{{ bs_date(now()) }}'
                };

                Object.keys(replacements).forEach(key => {
                    html = html.split(key).join(replacements[key]);
                });

                return html;
            }

            const componentSnippets = {
                school_name: { label:'School Name', target: 'header', html: '<h1>{institute_name}</h1>' },
                school_logo: { label:'School Logo', target: 'header', html: '<div class="school-line">{logo}</div>' },
                school_address: { label:'School Address', target: 'header', html: '<p>{institute_address}</p>' },
                school_motto: { label:'School Motto', target: 'header', html: '<p>School Motto</p>' },
                school_phone: { label:'School Phone', target: 'header', html: '<p>{institute_mobile_no}</p>' },
                established_year: { label:'Established Year', target: 'header', html: '<p>Established Year</p>' },
                student_name: { label:'Student Name', target: 'header', html: '<p><strong>Student Name:</strong> {name}</p>' },
                id: { label:'Student ID', target: 'header', html: '<p><strong>ID:</strong> {register_no}</p>' },
                class: { label:'Class', target: 'header', html: '<p><strong>Class:</strong> {class}</p>' },
                section: { label:'Section', target: 'header', html: '<p><strong>Section:</strong> {section}</p>' },
                roll_no: { label:'Roll Number', target: 'header', html: '<p><strong>Roll No:</strong> {roll}</p>' },
                father_name: { label:'Father Name', target: 'header', html: '<p><strong>Father Name:</strong> {father_name}</p>' },
                mother_name: { label:'Mother Name', target: 'header', html: '<p><strong>Mother Name:</strong> {mother_name}</p>' },
                dob_bs: { label:'DOB BS', target: 'header', html: '<p><strong>DOB (BS):</strong> {birthday}</p>' },
                dob_ad: { label:'DOB AD', target: 'header', html: '<p><strong>DOB (AD):</strong> {birthday}</p>' },
                exam_name: { label:'Exam Name', target: 'header', html: '<p class="exam-title">{exam_name}</p>' },
                symbol_no: { target: 'header', html: '<p><strong>Symbol No:</strong> {register_no}</p>' },
                current_date_bs: { label:'Current Date', target: 'footer', html: '<p><strong>Current Date:</strong> {print_date}</p>' },
                issue_date_bs: { target: 'footer', html: '<p><strong>Issue Date:</strong> {print_date}</p>' },
                hseb_symbol_number: { target: 'header', html: '<p><strong>HSEB Symbol:</strong> {register_no}</p>' },
                marks_grade_table: { target: 'footer', html: '<p><strong>Marks & Grade table is included automatically in every report card.</strong></p>' },
                grade_table: { target: 'footer', html: '<table class="grading-scale"><tr><th>Grade</th><th>Range</th><th>Grade Point</th></tr><tr><td>A+</td><td>90-100</td><td>4.0</td></tr></table>' },
                marks_table: { target: 'footer', html: '<p><strong>Marks table is included automatically in every report card.</strong></p>' },
                neb_v2_table: { target: 'footer', html: '<table class="nep-summary"><tr><th>GPA</th><td>{cumulative_average}</td><th>Result</th><td>{result}</td></tr></table>' },
                secondary_default_table: { target: 'footer', html: '<table class="nep-summary"><tr><th>Attendance</th><td>{attendance_percentage}</td><th>Position</th><td>{position}</td></tr></table>' },
                attendance_table: { target: 'footer', html: '<table class="nep-summary"><tr><th>Attendance</th><td>{attendance_percentage}</td><th>Result</th><td>{result}</td></tr></table>' },
                principal_sign: { target: 'footer', html: '<div class="signature-row"><div>{right_signature}<span>Principal</span></div></div>' },
                teacher_name: { target: 'footer', html: '<p><strong>Teacher:</strong> Class Teacher</p>' },
                teacher_signature: { target: 'footer', html: '<div class="signature-row"><div>{middle_signature}<span>Class Teacher</span></div></div>' },
                prepared_by_sign: { target: 'footer', html: '<div class="signature-row"><div>{left_signature}<span>Prepared By</span></div></div>' },
                grading_format_table: { target: 'footer', html: '<table class="grading-scale"><tr><th>Grade</th><th>Range</th><th>Grade Point</th><th>Remark</th></tr><tr><td>A+</td><td>90-100</td><td>4.0</td><td>Outstanding</td></tr></table>' },
                present_percentage: { target: 'footer', html: '<p><strong>Present:</strong> {attendance_percentage}</p>' },
                absent_percentage: { target: 'footer', html: '<p><strong>Absent:</strong> 0%</p>' },
                notes: { label:'Notes', target: 'footer', html: '<p class="print-date">Note: One credit hour equals to 32 working hours.</p>' },
                temporary_table: { label:'Temporary Table', target: 'footer', html: '<table><tr><th>Title</th><th>Value</th></tr><tr><td>Custom row</td><td>Custom value</td></tr></table>' },
            };

            const quickLayouts = {
                school_header: {
                    target:'header',
                    blocks:['school_logo','school_name','school_address','school_phone','exam_name']
                },
                student_summary: {
                    target:'header',
                    blocks:['student_name','roll_no','class','section','father_name']
                },
                result_footer: {
                    target:'footer',
                    blocks:['neb_v2_table','grading_format_table','principal_sign','notes']
                }
            };

            function splitBlocks(value) {
                return (value || '').split(/\n{2,}/).map(item => item.trim()).filter(Boolean);
            }

            function joinBlocks(blocks) {
                return blocks.join("\n\n");
            }

            function blockLabel(html, index) {
                const match = Object.values(componentSnippets).find(component => component.html === html);
                if (match?.label) return match.label;
                if (html.includes('<table')) return 'Table Block';
                if (html.includes('signature-row')) return 'Signature Block';
                if (html.includes('<h1')) return 'Heading Block';
                return 'Custom Block ' + (index + 1);
            }

            function renderOutline() {
                [['header', '#header_content', '#header-outline'], ['footer', '#footer_content', '#footer-outline']].forEach(([area, source, target]) => {
                    const blocks = splitBlocks($(source).val());
                    const $target = $(target).empty();
                    blocks.forEach((html, index) => {
                        $target.append(`
                            <div class="builder-outline-item">
                                <span>${escapeHtml(blockLabel(html, index))}</span>
                                <div class="builder-outline-actions">
                                    <button type="button" class="btn btn-sm btn-light outline-move" data-area="${area}" data-index="${index}" data-dir="-1">↑</button>
                                    <button type="button" class="btn btn-sm btn-light outline-move" data-area="${area}" data-index="${index}" data-dir="1">↓</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger outline-remove" data-area="${area}" data-index="${index}">×</button>
                                </div>
                            </div>
                        `);
                    });
                    if (!blocks.length) $target.html('<div class="small text-muted">No blocks yet.</div>');
                });
            }

            function appendBuilderContent(componentKey, customHtml = null) {
                const component = componentSnippets[componentKey] || {};
                const chosenTarget = $('input[name=builder_target]:checked').val();
                const targetName = customHtml ? chosenTarget : (component.target || chosenTarget || 'footer');
                const $target = targetName === 'header' ? $('#header_content') : $('#footer_content');
                const html = customHtml || component.html;

                if (!html) {
                    return;
                }

                const spacer = $target.val().trim() ? "\n\n" : '';
                $target.val($target.val() + spacer + html);
                renderBuilderPreview();
                renderOutline();
            }

            function sampleMarksTable() {
                return `
                    <table class="marks-grid">
                        <tr><th>Subject Code</th><th>Subjects</th><th>Credit Hour</th><th>Grade Point</th><th>Grade</th><th>Final Grade</th><th>Remarks</th></tr>
                        <tr><td>0001</td><td>Subject 1 (TH)</td><td>3</td><td>3.6</td><td>A</td><td>A</td><td></td></tr>
                        <tr><td>0002</td><td>Subject 1 (PR)</td><td>1</td><td>3.6</td><td>A</td><td></td><td></td></tr>
                        <tr><td>0003</td><td>Subject 2 (TH)</td><td>3</td><td>4.0</td><td>A+</td><td>A+</td><td></td></tr>
                        <tr><td>0004</td><td>Subject 2 (PR)</td><td>1</td><td>4.0</td><td>A+</td><td></td><td></td></tr>
                        <tr><td>0005</td><td>Subject 3</td><td>4</td><td>4.0</td><td>A+</td><td>A+</td><td></td></tr>
                    </table>`;
            }

            function renderBuilderPreview() {
                const header = $('#header_content').val();
                const footer = $('#footer_content').val();
                const content = `${sampleContent(header)}${sampleMarksTable()}${sampleContent(footer)}`;
                $('#builder-live-paper').html(content || '<div class="builder-live-empty">Add a component to start building.</div>');
            }

            $('.add-builder-component').on('click', function() {
                appendBuilderContent($(this).data('component'));
            });

            $('#add-custom-text').on('click', function() {
                const text = $('#builder-custom-text').val().trim();
                if (!text) {
                    return;
                }

                appendBuilderContent(null, `<p>${escapeHtml(text)}</p>`);
                $('#builder-custom-text').val('');
            });

            $('.quick-layout').on('click', function() {
                const layout = $(this).data('layout');
                if (layout === 'clear_all') {
                    if (!confirm('Start from a blank template?')) return;
                    $('#header_content, #footer_content').val('');
                    renderBuilderPreview();
                    renderOutline();
                    return;
                }
                const preset = quickLayouts[layout];
                if (!preset) return;
                preset.blocks.forEach(block => appendBuilderContent(block));
            });

            $('#component-search').on('input', function() {
                const query = $(this).val().trim().toLowerCase();
                $('.component-pill').each(function() {
                    $(this).toggleClass('filtered-out', query !== '' && !$(this).text().toLowerCase().includes(query));
                });
            });

            $('#header_content, #footer_content').on('input', function() {
                renderBuilderPreview();
                renderOutline();
            });

            $(document).on('click', '.outline-remove', function() {
                const area = $(this).data('area');
                const source = area === 'header' ? '#header_content' : '#footer_content';
                const blocks = splitBlocks($(source).val());
                blocks.splice($(this).data('index'), 1);
                $(source).val(joinBlocks(blocks));
                renderBuilderPreview();
                renderOutline();
            });

            $(document).on('click', '.outline-move', function() {
                const area = $(this).data('area');
                const source = area === 'header' ? '#header_content' : '#footer_content';
                const blocks = splitBlocks($(source).val());
                const index = Number($(this).data('index'));
                const next = index + Number($(this).data('dir'));
                if (next < 0 || next >= blocks.length) return;
                [blocks[index], blocks[next]] = [blocks[next], blocks[index]];
                $(source).val(joinBlocks(blocks));
                renderBuilderPreview();
                renderOutline();
            });

            $('.builder-layout-radio').on('change', function() {
                $('select[name=page_layout]').val($(this).val());
            });

            function exactMarksTable(extraClass = '') {
                return `
                    <table class="exact-table ${extraClass}">
                        <thead>
                            <tr>
                                <th>Subject<br>Code</th>
                                <th>Subjects</th>
                                <th>Credit<br>Hour<br>(CH)</th>
                                <th>Grade<br>Point<br>(GP)</th>
                                <th>Grade</th>
                                <th>Final<br>Grade<br>(FG)</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>0001</td><td>SUBJECT 1 ( TH )</td><td>3</td><td>3.6</td><td>A</td><td>A</td><td></td></tr>
                            <tr><td>0002</td><td>SUBJECT 1 ( PR )</td><td>1</td><td>3.6</td><td>A</td><td></td><td></td></tr>
                            <tr><td>0003</td><td>SUBJECT 2 ( TH )</td><td>3</td><td>4</td><td>A+</td><td>A+</td><td></td></tr>
                            <tr><td>0004</td><td>SUBJECT 2 ( PR )</td><td>1</td><td>4</td><td>A+</td><td></td><td></td></tr>
                            <tr><td>0005</td><td>SUBJECT 3</td><td>4</td><td>4</td><td>A+</td><td>A+</td><td></td></tr>
                        </tbody>
                    </table>`;
            }

            function exactGradingTable() {
                return `
                    <table class="exact-table">
                        <tr><th colspan="4">Grading / GPA System</th></tr>
                        <tr><th>Interval</th><th>Grade Point</th><th>Grade</th><th>Remarks</th></tr>
                        <tr><td>90% to 100%</td><td>4.0</td><td>A+</td><td>Outstanding</td></tr>
                        <tr><td>80% to Below 90%</td><td>3.6</td><td>A+</td><td>Excellent</td></tr>
                        <tr><td>70% to Below 80%</td><td>3.2</td><td>B+</td><td>Very Good</td></tr>
                        <tr><td>60% to Below 70%</td><td>2.8</td><td>B</td><td>Good</td></tr>
                        <tr><td>50% to Below 60%</td><td>2.4</td><td>C+</td><td>Satisfactory</td></tr>
                        <tr><td>40% to Below 50%</td><td>2.0</td><td>C</td><td>Acceptable</td></tr>
                        <tr><td>30% to Below 40%</td><td>1.6</td><td>D+</td><td>Partially Acceptable</td></tr>
                        <tr><td>20% to Below 30%</td><td>1.2</td><td>D</td><td>Insufficient</td></tr>
                        <tr><td>0 to Below 20%</td><td>0.8</td><td>E</td><td>Very Insufficient</td></tr>
                    </table>`;
            }

            function exactExtraTable() {
                return `
                    <table class="exact-table">
                        <tr><th colspan="2">Extra Activities</th></tr>
                        <tr><td>Handwriting</td><td>A+</td></tr>
                        <tr><td>Play</td><td>B</td></tr>
                    </table>`;
            }

            function exactTemplate(preview) {
                if (preview === 'neb-v2') {
                    return `
                        <div class="exact-sheet exact-v2">
                            <div class="exact-frame">
                                <div class="exact-logo-left">${schoolLogoMarkup()}</div>
                                <div class="exact-head">
                                    <h1>${escapeHtml(schoolProfile.name)}</h1>
                                    <p style="font-size:17px;">${escapeHtml(schoolProfile.address)}</p>
                                    <p style="font-size:15px;">${escapeHtml(schoolProfile.phone)}</p>
                                    <h3>GRADE - SHEET</h3>
                                </div>
                                <div class="exact-student-lines">
                                    THE GRADE(S) SECURED <u>BY:</u><span class="exact-dotted" style="min-width:500px;">John Doe</span><br>
                                    DATE OF BIRTH :<span class="exact-dotted" style="min-width:240px;">2080-01-01</span> B.S. (
                                    <span class="exact-dotted" style="min-width:240px;">2023-01-01</span> A.D.)<br>
                                    REGISTRATION NO:<span class="exact-dotted">SCHOOL123</span> SYMBOL NO : <span class="exact-dotted">SYMBOL</span>
                                    GRADE:<span class="exact-dotted" style="min-width:130px;">1</span><br>
                                    IN THE ANNUAL EXAMINATION CONDUCTED IN <span class="exact-dotted">2080</span> B.S. (
                                    <span class="exact-dotted">2023</span> A.D.)<br>ARE GIVEN BELOW.
                                </div>
                                ${exactMarksTable()}
                                <div style="height:40px;"></div>
                                ${exactExtraTable()}
                                <div style="display:grid;grid-template-columns:1fr 250px;gap:80px;margin-top:88px;align-items:start;">
                                    <div style="font-size:16px;line-height:2;">
                                        PREPARED BY: ..............................<br>
                                        CHECKED BY: ..............................<br>
                                        DATE OF ISSUE:...........................
                                    </div>
                                    <div style="text-align:center;font-size:16px;">
                                        <div style="font-family:cursive;font-size:54px;">Signature</div>
                                        <div style="border-top:2px dotted #111;">HEAD TEACHER/CAMPUS CHIEF</div>
                                    </div>
                                </div>
                                <div class="exact-footer-note">
                                    NOTE : ONE CREDIT HOUR EQUALS TO 32 WORKING HOURS.<br>
                                    INTERNAL (IN) :THIS COVERS THE PARTICIPATION, PRACTICAL/PROJECT WORKS, COMMUNITY WORKS,<br>
                                    INTERNSHIP, PRESENTATIONS, TERMINAL EXAMINATIONS<br>
                                    THEORY (TH) : THIS COVERS WRITTEN EXTERNAL EXAMINATION<br>
                                    ABS= ABSENT <span style="margin-left:260px;">W= WITHHELD</span>
                                </div>
                            </div>
                        </div>`;
                }

                if (preview === 'neb-3') {
                    return `
                        <div class="exact-sheet exact-neb3">
                            <div class="exact-frame">
                                <div class="exact-logo-left" style="top:70px;left:100px;"><div style="border:4px solid #20a38b;border-radius:50%;height:44px;width:44px;"></div></div>
                                <div class="exact-head">
                                    <h2>${escapeHtml(schoolProfile.name)}</h2>
                                    <p>${escapeHtml(schoolProfile.address)}</p>
                                    <p>Estd Year</p>
                                    <p>GRADE-SHEET</p>
                                    <p>SECOND TERMINAL EXAMINATION</p>
                                </div>
                                <div class="exact-student-lines">
                                    THE GRADE(S) BY<strong>John Doe</strong><br>
                                    DATE OF BIRTH:2080-01-01<br>
                                    REGISTRATION NOSCHOOL123 &nbsp;&nbsp;&nbsp; SYMBOL NOSYMBOL &nbsp;&nbsp; GRADE:1<br>
                                    FATHER'S / MOTHER'S NAME<strong>Father Name</strong><br>
                                    IN THE Exam Name &nbsp;&nbsp;&nbsp;&nbsp; CONDUCTED IN:2080 &nbsp;&nbsp;&nbsp; ARE GIVEN BELOW.
                                </div>
                                ${exactMarksTable('exact-blue-table')}
                                <div style="display:grid;grid-template-columns:1fr 390px;gap:55px;margin:95px 30px 0;align-items:start;">
                                    <div class="exact-blue" style="font-size:16px;line-height:1.35;">
                                        1. One credit hour equals to 32 Clock Hours.<br>
                                        2. IN: Internal Assessment<br>
                                        3. TH: External Assessment<br>
                                        4. Ab*: Absent
                                    </div>
                                    ${exactGradingTable()}
                                </div>
                                <div class="exact-signs bottom">
                                    <div><span class="line">Date of Issue</span></div>
                                    <div><span class="line">Class Teacher</span></div>
                                    <div><span style="font-family:cursive;font-size:26px;color:#111;">Signature</span><br><span class="line">Principal</span></div>
                                </div>
                            </div>
                        </div>`;
                }

                if (preview === 'grade-2') {
                    return `
                        <div class="exact-sheet exact-grade2">
                            <div class="exact-frame">
                                <div class="exact-head">
                                    <h1>${escapeHtml(schoolProfile.name)}</h1>
                                    <p style="font-size:15px;margin-top:24px;">${escapeHtml(schoolProfile.address)}</p>
                                    <p style="font-size:19px;margin-top:16px;">Exam Name</p>
                                </div>
                                <div class="info-grid">
                                    <div>Name: <span style="color:#444;margin-left:26px;">JOHN DOE</span></div>
                                    <div></div><div></div>
                                    <div>Class: <span style="color:#444;margin-left:26px;">1</span></div>
                                    <div>Roll No: <span style="color:#444;margin-left:8px;">10</span></div>
                                    <div>Section: <span style="color:#444;margin-left:8px;">A</span></div>
                                </div>
                                ${exactMarksTable('exact-blue-table')}
                                <div class="exact-box-row">
                                    <div class="exact-mini-box exact-blue">
                                        <div>
                                            <div style="font-size:18px;text-align:center;margin-bottom:12px;">Attendance</div>
                                            <strong>School Days:</strong> <span style="color:#444;margin-left:10px;">O.D</span><br>
                                            <strong>Present Days:</strong> <span style="color:#444;margin-left:8px;">P.D</span><br>
                                            <strong>Absent Days:</strong> <span style="color:#444;margin-left:20px;">10</span>
                                        </div>
                                        <div>
                                            <div style="font-size:18px;text-align:center;margin-bottom:12px;">Physical Status</div>
                                            <strong>Height:</strong><br><br>
                                            <strong>Weight:</strong>
                                        </div>
                                    </div>
                                    ${exactExtraTable()}
                                </div>
                                <div style="margin-top:20px;">${exactGradingTable()}</div>
                                <div class="exact-signs bottom">
                                    <div><span class="line">Issued Date</span></div>
                                    <div><span class="line">Class Teacher</span></div>
                                    <div><span class="line">Principal</span></div>
                                </div>
                            </div>
                        </div>`;
                }

                return `
                    <div class="exact-sheet exact-neb1">
                        <div class="exact-frame">
                            <div class="exact-logo-left">${schoolLogoMarkup()}</div>
                            <div class="exact-head">
                                <h2>${escapeHtml(schoolProfile.name)}</h2>
                                <p style="font-size:14px;">${escapeHtml(schoolProfile.address)}</p>
                                <p style="font-size:13px;">${escapeHtml(schoolProfile.phone)}</p>
                                <h3>GRADE-SHEET</h3>
                            </div>
                            <div class="exact-student-lines">
                                THE FOLLOWING ARE THE GRADE(S) OBTAINED BY: <span class="exact-dotted" style="min-width:370px;">John Doe</span><br>
                                DATE OF BIRTH <span class="exact-dotted">2080-01-01</span> &nbsp; ROLL NO. <span class="exact-dotted" style="min-width:80px;">10</span>
                                &nbsp; GRADE: <span class="exact-dotted" style="min-width:145px;">1</span><br>
                                IN THE ANNUAL EXAMINATION CONDUCTED IN <span class="exact-dotted" style="min-width:120px;">2080</span> B.S. &nbsp; ARE GIVEN BELOW.
                            </div>
                            ${exactMarksTable()}
                            <div class="exact-gpa-box">GRADE POINT AVERAGE (GPA): <span style="color:#333;margin-left:48px;">GPA</span></div>
                            <div class="exact-attendance">
                                <strong>Attendance:</strong><span style="color:#333;">Attendance</span><strong>Out of</strong><span style="border-bottom:2px dotted #333;min-width:130px;">&nbsp;</span>
                                <strong>Rank:</strong><span style="border-bottom:2px dotted #333;color:#333;min-width:100px;text-align:center;">1</span>
                            </div>
                            <div class="exact-note">NOTE: ONE CREDIT HOUR EQUALS TO 32 WORKING HOURS</div>
                            <div class="exact-two-cols">
                                ${exactExtraTable()}
                                ${exactGradingTable()}
                            </div>
                            <div class="exact-signs bottom">
                                <div><span class="line">PREPARED BY</span></div>
                                <div><span class="line">CLASS TEACHER</span></div>
                                <div><span style="font-family:cursive;font-size:24px;color:#111;">Signature</span><br><span class="line">HEAD TEACHER</span></div>
                            </div>
                        </div>
                    </div>`;
            }

            function showPreview(header, footer, title = 'Template View') {
                $('#template-preview-title').html('<i class="bi bi-list me-1"></i>' + title);
                $('#template-preview-paper').html(sampleContent(header) + sampleMarksTable() + sampleContent(footer));
                new bootstrap.Modal(document.getElementById('templatePreviewModal')).show();
            }

            $('#preview-current-template').on('click', function() {
                showPreview($('#header_content').val(), $('#footer_content').val());
            });

            $('.preview-template-btn').on('click', function() {
                const data = JSON.parse(document.getElementById('template-preview-' + $(this).data('template-id')).textContent);
                showPreview(data.header, data.footer, 'Template View');
            });

            $('.preview-built-template').on('click', function() {
                const data = JSON.parse($(this).siblings('.built-template-json').text());
                if (data.preview) {
                    $('#template-preview-title').html('<i class="bi bi-list me-1"></i>' + (data.title || 'Template Preview'));
                    $('#template-preview-paper').html(exactTemplate(data.preview));
                    new bootstrap.Modal(document.getElementById('templatePreviewModal')).show();
                    return;
                }
                showPreview(data.header, data.footer, data.title || 'Template Preview');
            });

            renderBuilderPreview();
            renderOutline();
        });
    </script>
@endsection
