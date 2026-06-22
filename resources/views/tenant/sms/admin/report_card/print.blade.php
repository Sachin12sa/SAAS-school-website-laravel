<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report Card — {{ $exam->name }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Noto+Serif:wght@400;700&display=swap');

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            font-size: 10pt;
            color: #1a1a1a;
            background: #fff;
        }

        /* ── Page setup ── */
        @page { size: A4 portrait; margin: 1.2cm; }
        @media print {
            body { background: #fff; }
            .no-print, .print-controls { display: none !important; }
            .report-card { page-break-after: always; }
            .report-card:last-child { page-break-after: avoid; }
        }

        /* ── Print controls bar ── */
        .print-controls {
            position: fixed; top: 0; left: 0; right: 0; z-index: 999;
            background: #1e293b; color: #fff;
            padding: 10px 24px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .print-controls .info { font-size: .84rem; opacity: .8; }
        .print-controls .btn-print {
            background: #3b82f6; color: #fff; border: none;
            border-radius: 8px; padding: 8px 20px; font-weight: 600; cursor: pointer;
        }
        .print-controls .btn-back {
            background: transparent; color: #94a3b8; border: 1px solid #334155;
            border-radius: 8px; padding: 7px 16px; cursor: pointer; font-size: .82rem;
        }
        body { padding-top: 56px; }
        @media print { body { padding-top: 0; } }

        /* ── Report card wrapper ── */
        .report-card {
            width: 100%;
            max-width: 794px;
            margin: 0 auto 32px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0,0,0,.06);
        }

        /* ── Template header / footer (injected HTML) ── */
        .rc-header { width: 100%; }
        .rc-footer { width: 100%; margin-top: 16px; }

        /* Style the injected template HTML to match the Report Card Builder preview. */
        .rc-header h1, .rc-footer h1 { font-size: 20pt; text-transform: uppercase; text-align: center; margin: 0; letter-spacing: .02em; }
        .rc-header h2, .rc-footer h2 { font-size: 13pt; text-align: center; margin: 6px 0 0; }
        .rc-header h3, .rc-footer h3 { font-size: 11pt; text-align: center; margin: 4px 0 0; }
        .rc-header p, .rc-footer p { text-align: center; margin: 0; line-height: 1.35; }
        .rc-header .school-line { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .rc-header .school-line > div { flex: 1; }
        .rc-header .school-logo { height: 64px; width: 64px; object-fit: contain; }
        .rc-header .exam-title, .rc-footer .print-date { font-size: 10pt; text-align: center; margin: 4px 0 10px; }
        .rc-header .preset-student-line { text-align: center; font-weight: 700; text-transform: uppercase; margin-top: 14px; color: #1e3a8a; }
        .rc-header table, .rc-footer table { border-collapse: collapse; width: 100%; margin-top: 12px; }
        .rc-header th, .rc-header td,
        .rc-footer th, .rc-footer td { border: 1px solid #cbd5e1; font-size: 9.5pt; padding: 5px 9px; text-align: left; vertical-align: middle; }
        .rc-header th, .rc-footer th { background: #f1f5f9; font-weight: 700; }
        .rc-header .photo-cell { text-align: center; width: 96px; }
        .rc-header .photo-cell img { width: 80px; height: 96px; object-fit: cover; }
        .rc-footer .grading-scale th, .rc-footer .grading-scale td { text-align: center; }
        .rc-footer .signature-row { display: flex; justify-content: space-between; gap: 16px; margin-top: 36px; }
        .rc-footer .signature-row > div { border-top: 1px solid #111827; padding-top: 6px; text-align: center; width: 30%; font-size: 9.5pt; }
        .rc-footer .signature-row > div img { display: block; margin: 0 auto 4px; }
        .rc-footer .signature-row span { display: block; }
        /* The preset div opens in the header and closes in the footer (split across two
           containers here), so neutralise its border — the .report-card frame is the visible edge. */
        .rc-header .report-preset, .rc-footer .report-preset { border: none; padding: 0; }
        .report-neb-two { font-family: 'Noto Serif', Georgia, serif; }

        /* ── Marks table ── */
        .marks-section { padding: 12px 20px; }
        .marks-section h6 {
            font-size: 9pt; font-weight: 700; text-transform: uppercase;
            letter-spacing: .06em; color: #475569; margin-bottom: 8px;
        }
        .marks-table {
            width: 100%; border-collapse: collapse; font-size: 9pt;
        }
        .marks-table th {
            background: #f1f5f9; font-weight: 700; padding: 6px 8px;
            text-align: center; border: 1px solid #cbd5e1;
            font-size: 8pt; text-transform: uppercase; letter-spacing: .04em;
        }
        .marks-table td {
            padding: 5px 8px; border: 1px solid #e2e8f0;
            text-align: center; font-size: 9pt;
        }
        .marks-table td:first-child { text-align: left; font-weight: 500; }
        .marks-table tr:nth-child(even) td { background: #f8fafc; }
        .marks-table .fail-cell { color: #dc2626; font-weight: 700; }
        .marks-table .absent-cell { color: #6b7280; font-style: italic; }
        .marks-table tfoot td {
            font-weight: 700; background: #f1f5f9; border-top: 2px solid #94a3b8;
        }

        /* ── Summary strip ── */
        .rc-summary {
            display: flex; gap: 0;
            border-top: 2px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 9pt;
        }
        .rc-summary-item {
            flex: 1; padding: 8px 12px; text-align: center;
            border-right: 1px solid #e2e8f0;
        }
        .rc-summary-item:last-child { border-right: none; }
        .rc-summary-item .label { font-size: 7.5pt; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
        .rc-summary-item .value { font-size: 11pt; font-weight: 800; margin-top: 2px; }
        .value.pass { color: #16a34a; }
        .value.fail { color: #dc2626; }

        /* ── Grading scale (NEB) ── */
        .grade-scale {
            display: flex; flex-wrap: wrap; gap: 4px;
            padding: 10px 20px; font-size: 7.5pt; color: #475569;
        }
        .grade-scale span { padding: 2px 8px; border-radius: 4px; background: #f1f5f9; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>

{{-- Print controls (hidden on print) --}}
<div class="print-controls">
    <div class="info">
        {{ count($reportCards) }} report card(s) — {{ $exam->name }} — {{ $schoolInfo['institute_name'] }}
    </div>
    <div class="d-flex gap-2">
        <button class="btn-back" onclick="history.back()">← Back</button>
        <button class="btn-print" onclick="window.print()">🖨 Print / Save PDF</button>
    </div>
</div>

@foreach($reportCards as $rc)
@php
    $student   = $rc['student'];
    $result    = $rc['marksResult'];
    $isPass    = $result['is_pass'];
    $gradeSystem = $exam->grading_system ?? 'neb_marks_grade';
@endphp

<div class="report-card">

    {{-- Template Header --}}
    <div class="rc-header">
        {!! $rc['headerHtml'] !!}
    </div>

    {{-- Marks Table --}}
    <div class="marks-section">
        <h6><i>Marks / Grade Sheet — {{ $exam->name }}</i></h6>
        <table class="marks-table">
            <thead>
                <tr>
                    <th style="width:30%;text-align:left">Subject</th>
                    <th>Theory ({{ $subjects->first()?->theory_full_marks ?? 75 }})</th>
                    <th>Practical ({{ $subjects->first()?->practical_full_marks ?? 25 }})</th>
                    <th>Total</th>
                    <th>Grade</th>
                    <th>GP</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($result['subject_results'] as $sr)
                <tr>
                    <td>{{ $sr['subject_name'] }}</td>
                    @if($sr['absent'])
                        <td colspan="5" class="absent-cell">Absent</td>
                    @else
                        <td class="{{ ! $sr['pass'] && $sr['theory'] < ($sr['full_marks'] * 0.35) ? 'fail-cell' : '' }}">
                            {{ $sr['theory'] }}
                        </td>
                        <td class="{{ ! $sr['pass'] && $sr['practical'] < ($sr['full_marks'] * 0.15) ? 'fail-cell' : '' }}">
                            {{ $sr['practical'] > 0 ? $sr['practical'] : '—' }}
                        </td>
                        <td>{{ $sr['theory'] + $sr['practical'] }}</td>
                        <td class="{{ ! $sr['pass'] ? 'fail-cell' : '' }}">{{ $sr['grade'] }}</td>
                        <td>{{ $sr['grade_point'] }}</td>
                        <td class="{{ $sr['pass'] ? '' : 'fail-cell' }}">{{ $sr['pass'] ? '✓' : 'NG' }}</td>
                    @endif
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td style="text-align:left">Total</td>
                    <td colspan="2">—</td>
                    <td>{{ number_format($result['total_obtained'], 1) }} / {{ number_format($result['total_full'], 0) }}</td>
                    <td colspan="2">GPA: {{ $result['gpa'] ? number_format($result['gpa'], 2) : '—' }}</td>
                    <td class="{{ $isPass ? '' : 'fail-cell' }}">{{ $isPass ? 'PASS' : 'FAIL' }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- Summary strip --}}
    <div class="rc-summary">
        <div class="rc-summary-item">
            <div class="label">Percentage</div>
            <div class="value">{{ number_format($result['percentage'], 1) }}%</div>
        </div>
        <div class="rc-summary-item">
            <div class="label">GPA</div>
            <div class="value">{{ $result['gpa'] ? number_format($result['gpa'], 2) : '—' }}</div>
        </div>
        <div class="rc-summary-item">
            <div class="label">Subjects Failed</div>
            <div class="value {{ $result['fail_count'] > 0 ? 'fail' : 'pass' }}">{{ $result['fail_count'] }}</div>
        </div>
        <div class="rc-summary-item">
            <div class="label">Result</div>
            <div class="value {{ $isPass ? 'pass' : 'fail' }}">{{ $isPass ? 'PASS' : 'FAIL' }}</div>
        </div>
    </div>

    @if(in_array('grading_scale', $template->enabled_sections ?? []))
    {{-- NEB Grading Scale reference --}}
    <div class="grade-scale">
        <strong style="margin-right:4px">Grade Scale:</strong>
        <span>A+ (90–100) = 4.0</span><span>A (80–89) = 3.6</span><span>B+ (70–79) = 3.2</span>
        <span>B (60–69) = 2.8</span><span>C+ (50–59) = 2.4</span><span>C (40–49) = 2.0</span>
        <span>D (35–39) = 1.6</span><span>NG (&lt;35) = Not Graded</span>
    </div>
    @endif

    {{-- Template Footer --}}
    <div class="rc-footer">
        {!! $rc['footerHtml'] !!}
    </div>

</div>
@endforeach

</body>
</html>
