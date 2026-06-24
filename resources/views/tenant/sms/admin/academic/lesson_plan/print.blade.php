<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lesson Plan — {{ bs_date(optional($lessonPlan->planned_date), 'd M Y') }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        *,*::before,*::after { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Inter',sans-serif; font-size:10pt; color:#1a1a1a; background:#fff; padding-top:54px; }
        @page { size:A4 portrait; margin:1.2cm; }
        @media print { .no-print{ display:none !important; } body{ padding-top:0; } }
        .bar { position:fixed; top:0; left:0; right:0; background:#1e293b; color:#fff; padding:10px 24px; display:flex; justify-content:space-between; align-items:center; z-index:9; }
        .bar button { border:none; border-radius:8px; padding:8px 18px; font-weight:600; cursor:pointer; }
        .bar .print { background:#3b82f6; color:#fff; } .bar .back { background:transparent; color:#94a3b8; border:1px solid #334155; }
        .sheet { max-width:794px; margin:0 auto; }
        .head { display:flex; align-items:center; gap:16px; border-bottom:2px solid #0f172a; padding-bottom:12px; }
        .head img { height:60px; width:60px; object-fit:contain; }
        .head h1 { font-size:17pt; } .head .meta { font-size:9pt; color:#475569; }
        .doc-title { text-align:center; font-size:13pt; font-weight:700; margin:14px 0 12px; text-transform:uppercase; letter-spacing:.03em; }
        table { width:100%; border-collapse:collapse; }
        th,td { border:1px solid #cbd5e1; padding:6px 8px; font-size:9pt; text-align:left; vertical-align:top; }
        th { background:#f1f5f9; font-weight:700; }
        .profile th { width:120px; }
        .sec { margin-top:16px; } .sec h3 { font-size:11pt; margin-bottom:4px; border-left:3px solid #2563eb; padding-left:8px; }
        ul,ol { padding-left:20px; }
        .sig { display:flex; justify-content:space-between; gap:16px; margin-top:48px; }
        .sig > div { width:30%; border-top:1px solid #0f172a; padding-top:6px; text-align:center; font-size:9pt; }
        .foot { margin-top:10px; font-size:8.5pt; color:#64748b; text-align:right; }
    </style>
</head>
<body>
@php
    $cp = $lessonPlan->unit?->coursePlan;
    $isHe = $cp?->isHigherEd();
    $ctx = $cp?->contextLabel() ?? '—';
@endphp
<div class="bar no-print">
    <span>Lesson Plan — {{ $school['name'] }}</span>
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
            <div class="meta">{{ $school['address'] }}@if($school['phone']) · {{ $school['phone'] }}@endif</div>
        </div>
    </div>
    <div class="doc-title">Lesson Plan</div>

    <table class="profile">
        <tr>
            <th>{{ $isHe ? 'Program / Semester' : 'Class' }}</th><td>{{ $ctx }}</td>
            <th>Subject</th><td>{{ $cp?->subject?->name ?? '—' }}</td>
        </tr>
        <tr>
            <th>Unit</th><td>{{ $lessonPlan->unit?->title ?? '—' }}</td>
            <th>Teacher</th><td>{{ $lessonPlan->teacher?->name ?? '—' }}</td>
        </tr>
        <tr>
            <th>Date</th><td>{{ bs_date(optional($lessonPlan->planned_date), 'd M Y') }}</td>
            <th>Period / Duration</th><td>P{{ $lessonPlan->period_number }} · {{ $lessonPlan->duration_minutes }} min</td>
        </tr>
    </table>

    @if(!empty($lessonPlan->learning_objectives))
    <div class="sec"><h3>Learning Objectives</h3>
        <ul>
            @foreach($lessonPlan->learning_objectives as $o)
                <li>@if(!empty($o['verb']))<strong>[{{ ucfirst($o['verb']) }}]</strong> @endif{{ $o['objective'] ?? '' }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if(!empty($lessonPlan->instructional_materials))
    <div class="sec"><h3>Instructional Materials</h3>
        <ul>@foreach($lessonPlan->instructional_materials as $m)<li>{{ is_array($m) ? ($m['label'] ?? ($m['type'] ?? '')) : $m }}</li>@endforeach</ul>
    </div>
    @endif

    @if($lessonPlan->hook_activity)
    <div class="sec"><h3>Hook / Minds-On ({{ $lessonPlan->hook_duration_minutes }} min)</h3><p>{{ $lessonPlan->hook_activity }}</p></div>
    @endif

    @if(!empty($lessonPlan->teaching_steps))
    <div class="sec"><h3>Teaching Methodology</h3>
        <table>
            <thead><tr><th style="width:30px;">#</th><th style="width:110px;">Method</th><th>Activity</th><th style="width:60px;">Min</th></tr></thead>
            <tbody>
                @foreach($lessonPlan->teaching_steps as $s)
                <tr><td>{{ $s['step'] ?? $loop->iteration }}</td><td>{{ $s['method'] ?? '' }}</td><td>{{ $s['description'] ?? '' }}</td><td>{{ $s['duration'] ?? '' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($lessonPlan->assessment_description)
    <div class="sec"><h3>Assessment / Exit ({{ $lessonPlan->assessment_duration_minutes }} min · {{ ucfirst($lessonPlan->assessment_type) }})</h3><p>{{ $lessonPlan->assessment_description }}</p></div>
    @endif

    @if($lessonPlan->homework)
    <div class="sec"><h3>Homework</h3><p><strong>{{ $lessonPlan->homework->title }}</strong> — {{ $lessonPlan->homework->description }}</p></div>
    @endif

    <div class="sig">
        <div>Teacher</div>
        <div>Coordinator</div>
        <div>Principal</div>
    </div>
    <div class="foot">Printed: {{ now()->format('d M Y, h:i A') }}</div>
</div>
<script>window.addEventListener('load', () => { if (new URLSearchParams(location.search).get('auto') === '1') window.print(); });</script>
</body>
</html>
