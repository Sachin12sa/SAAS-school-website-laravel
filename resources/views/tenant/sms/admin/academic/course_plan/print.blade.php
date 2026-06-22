<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Course Plan — {{ $coursePlan->title }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        *,*::before,*::after { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Inter',sans-serif; font-size:10pt; color:#1a1a1a; background:#fff; }
        @page { size:A4 portrait; margin:1.2cm; }
        @media print { .no-print{ display:none !important; } body{ padding-top:0; } }

        .bar { position:fixed; top:0; left:0; right:0; background:#1e293b; color:#fff; padding:10px 24px; display:flex; justify-content:space-between; align-items:center; z-index:9; }
        .bar button { border:none; border-radius:8px; padding:8px 18px; font-weight:600; cursor:pointer; }
        .bar .print { background:#3b82f6; color:#fff; }
        .bar .back { background:transparent; color:#94a3b8; border:1px solid #334155; }
        body { padding-top:54px; }

        .sheet { max-width:794px; margin:0 auto; }
        .head { display:flex; align-items:center; gap:16px; border-bottom:2px solid #0f172a; padding-bottom:12px; }
        .head img { height:64px; width:64px; object-fit:contain; }
        .head h1 { font-size:18pt; }
        .head .meta { font-size:9pt; color:#475569; }
        .doc-title { text-align:center; font-size:13pt; font-weight:700; margin:14px 0 4px; text-transform:uppercase; letter-spacing:.03em; }
        .doc-sub { text-align:center; color:#475569; font-size:9.5pt; margin-bottom:14px; }

        table { width:100%; border-collapse:collapse; margin-top:8px; }
        th,td { border:1px solid #cbd5e1; padding:6px 8px; font-size:9pt; text-align:left; vertical-align:top; }
        th { background:#f1f5f9; font-weight:700; }
        .profile td { border:1px solid #cbd5e1; }
        .profile th { width:130px; }

        .clo { margin-top:14px; }
        .clo h3, .units h3 { font-size:11pt; margin-bottom:4px; border-left:3px solid #0d9488; padding-left:8px; }
        .clo ol { padding-left:20px; }
        .badge { display:inline-block; font-size:8pt; padding:1px 6px; border:1px solid #cbd5e1; border-radius:4px; background:#f8fafc; }
        .sig { display:flex; justify-content:space-between; gap:16px; margin-top:48px; }
        .sig > div { width:30%; border-top:1px solid #0f172a; padding-top:6px; text-align:center; font-size:9pt; }
        .foot { margin-top:10px; font-size:8.5pt; color:#64748b; text-align:right; }
    </style>
</head>
<body>
@php
    $isHe = $coursePlan->isHigherEd();
    $trackLabel = ['preschool'=>'Pre-School','primary'=>'Primary','academic'=>'Secondary+','higher_ed'=>'University'][$coursePlan->level_track] ?? $coursePlan->level_track;
    $fmt = fn($n) => rtrim(rtrim(number_format((float)$n,2),'0'),'.');
@endphp

<div class="bar no-print">
    <span>Course Plan — {{ $school['name'] }}</span>
    <div>
        <button class="back" onclick="history.back()">← Back</button>
        <button class="print" onclick="window.print()">🖨 Print / Save PDF</button>
    </div>
</div>

<div class="sheet">
    <div class="head">
        @if($school['logo'])<img src="{{ $school['logo'] }}" alt="">@endif
        <div>
            <h1>{{ $school['name'] }}</h1>
            <div class="meta">{{ $school['address'] }}@if($school['phone']) · {{ $school['phone'] }}@endif@if($school['email']) · {{ $school['email'] }}@endif</div>
        </div>
    </div>

    <div class="doc-title">Course Plan</div>
    <div class="doc-sub">{{ $coursePlan->title }}</div>

    <table class="profile">
        <tr>
            <th>{{ $isHe ? 'Program / Semester' : 'Class' }}</th><td>{{ $coursePlan->contextLabel() }}</td>
            <th>{{ $isHe ? 'Course' : 'Subject' }}</th><td>{{ $coursePlan->subject?->name ?? '—' }}</td>
        </tr>
        <tr>
            <th>Teacher</th><td>{{ $coursePlan->teacher?->name ?? '—' }}</td>
            <th>Session</th><td>{{ $coursePlan->academicSession?->name ?? $coursePlan->academic_year_label }}</td>
        </tr>
        <tr>
            <th>Track</th><td>{{ $trackLabel }}</td>
            <th>{{ $isHe ? 'Credit Hours' : 'Total Periods' }}</th>
            <td>{{ $isHe ? ($coursePlan->credit_hours ? $fmt($coursePlan->credit_hours).' cr' : '—') : $coursePlan->total_planned_periods }}</td>
        </tr>
        <tr>
            <th>Status</th><td>{{ ucwords(str_replace('_',' ',$coursePlan->status)) }}</td>
            <th>Overall Progress</th><td>{{ $progress['overall_pct'] }}%</td>
        </tr>
        @if($coursePlan->description)
        <tr><th>Overview</th><td colspan="3">{{ $coursePlan->description }}</td></tr>
        @endif
    </table>

    @if(!empty($coursePlan->course_outcomes))
    <div class="clo">
        <h3>Course Learning Outcomes</h3>
        <ol>
            @foreach($coursePlan->course_outcomes as $clo)
                <li><strong>{{ $clo['code'] ?? '' }}.</strong> {{ $clo['description'] ?? '' }}</li>
            @endforeach
        </ol>
    </div>
    @endif

    <div class="units">
        <h3 style="margin-top:16px;">{{ $isHe ? 'Modules / Units' : ($coursePlan->isPreschool() || $coursePlan->isPrimary() ? 'Themes / Units' : 'Chapters / Units') }}</h3>
        <table>
            <thead>
                <tr>
                    <th style="width:26px;">#</th>
                    <th>Title</th>
                    <th>{{ $isHe ? 'Outcome / Ref' : 'Reference' }}</th>
                    <th style="width:60px;">Periods</th>
                    <th style="width:54px;">Marks</th>
                    <th style="width:90px;">Target</th>
                    <th style="width:80px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($coursePlan->units as $i => $unit)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $unit->title }}</strong>
                        @if($unit->description)<div style="color:#64748b;">{{ \Illuminate\Support\Str::limit($unit->description, 120) }}</div>@endif
                    </td>
                    <td style="font-size:8pt;">{{ $unit->board_competency_code ?: ($unit->theme ?: ($unit->textbook_reference ?: '—')) }}</td>
                    <td>{{ $unit->actual_periods_executed }}/{{ $unit->estimated_teaching_periods }}</td>
                    <td>{{ $unit->exam_weightage_marks ?: '—' }}</td>
                    <td style="font-size:8pt;">{{ $unit->targetTerm?->name ?? optional($unit->target_completion_date)->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge">{{ ucwords(str_replace('_',' ',$unit->completion_status)) }}</span></td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:#94a3b8;">No units added.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="sig">
        <div>Prepared By (Teacher)</div>
        <div>Reviewed By (Coordinator)</div>
        <div>Head of Institution</div>
    </div>
    <div class="foot">Printed: {{ now()->format('d M Y, h:i A') }}</div>
</div>

<script>window.addEventListener('load', () => { if (new URLSearchParams(location.search).get('auto') === '1') window.print(); });</script>
</body>
</html>
