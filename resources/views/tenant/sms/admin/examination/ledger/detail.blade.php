@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .lg-table { min-width: 900px; border-collapse: separate; border-spacing: 0; }
    .lg-table thead th { position: sticky; top: 0; z-index: 5; background: #f8fafc; font-size: .68rem; text-transform: uppercase; letter-spacing: .02em; vertical-align: bottom; }
    .lg-table th.stick, .lg-table td.stick { position: sticky; left: 0; z-index: 4; background: #fff; box-shadow: 1px 0 0 rgba(0,0,0,.06); min-width: 170px; }
    .lg-table thead th.stick { z-index: 6; background: #f8fafc; }
    .lg-sub th { font-size: .62rem; }
    .lg-fm { display: block; font-weight: 600; color: #94a3b8; text-transform: none; }
    .lg-cell { text-align: center; font-variant-numeric: tabular-nums; }
    .lg-cell .m { font-weight: 700; display: block; }
    .lg-cell .g { font-size: .64rem; font-weight: 800; }
    .lg-cell.fail .m, .lg-cell.fail .g { color: #dc2626; }
    .lg-cell.abs .m { color: #d97706; font-weight: 800; }
    .lg-rank { font-weight: 800; font-size: .9rem; }
    .lg-rank.r1 { color: #d97706; } .lg-rank.r2 { color: #64748b; } .lg-rank.r3 { color: #b45309; }
    .lg-status { font-size: .62rem; font-weight: 800; border-radius: 999px; padding: .14rem .5rem; }
    .lg-status.pass { background: rgba(22,163,74,.13); color: #16a34a; }
    .lg-status.fail { background: rgba(220,38,38,.13); color: #dc2626; }
    .lg-status.incomplete { background: rgba(217,119,6,.13); color: #d97706; }
    .lg-status.absent { background: #f1f5f9; color: #64748b; }
    .lg-stats { display: flex; flex-wrap: wrap; gap: .6rem; }
    .lg-stat { flex: 1; min-width: 110px; background: #f8fafc; border: 1px solid #eef2f7; border-radius: 10px; padding: .5rem .7rem; }
    .lg-stat .k { font-size: .6rem; text-transform: uppercase; letter-spacing: .04em; color: #94a3b8; font-weight: 700; }
    .lg-stat .v { font-size: 1.1rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    @media print {
        .no-print, .app-sidebar, .app-header, .app-content-header { display: none !important; }
        .lg-table { min-width: 0; } .lg-table th, .lg-table td { font-size: 10px !important; padding: 3px 5px !important; }
        .card { border: 0 !important; box-shadow: none !important; }
        .lg-print-head { display: block !important; }
    }
    .lg-print-head { display: none; text-align: center; margin-bottom: 10px; }
    html.dark .lg-table thead th, html.dark .lg-table thead th.stick { background: #16263b; color: rgba(255,255,255,.78); }
    html.dark .lg-table td.stick { background: #0f1c2e; box-shadow: 1px 0 0 rgba(255,255,255,.06); }
    html.dark .lg-stat { background: rgba(255,255,255,.04); border-color: rgba(255,255,255,.08); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-journal-bookmark-fill text-danger me-2"></i>Detail Ledger</h4>
        <p class="text-muted small mb-3 mt-1">The complete class result sheet — every student, every subject, totals, GPA, and rank. Print-ready.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        @include('tenant.sms.admin.examination.ledger._filters')

        @if($matrix && count($matrix['rows']))
            @php $stats = $matrix['stats']; @endphp
            <div class="card border-0 shadow-sm mb-3 no-print"><div class="card-body py-3">
                <div class="lg-stats">
                    <div class="lg-stat"><div class="k">Students</div><div class="v">{{ $stats['students'] }}</div></div>
                    <div class="lg-stat"><div class="k">Appeared</div><div class="v">{{ $stats['appeared'] }}</div></div>
                    <div class="lg-stat"><div class="k">Passed</div><div class="v text-success">{{ $stats['passed'] }}</div></div>
                    <div class="lg-stat"><div class="k">Failed</div><div class="v text-danger">{{ $stats['failed'] }}</div></div>
                    <div class="lg-stat"><div class="k">Pass Rate</div><div class="v">{{ $stats['pass_rate'] }}%</div></div>
                    <div class="lg-stat"><div class="k">Class Avg</div><div class="v">{{ $stats['avg_pct'] }}%</div></div>
                    <div class="lg-stat"><div class="k">Top GPA</div><div class="v">{{ number_format($stats['top_gpa'], 2) }}</div></div>
                </div>
            </div></div>

            <div class="card border-0 shadow-sm">
                <div class="lg-print-head">
                    <h4 style="margin:0">{{ \App\Models\SiteSetting::get('school_name') ?: (tenant('name') ?? '') }}</h4>
                    <div><strong>{{ $matrix['exam']->name }}</strong> — {{ $getClass->firstWhere('id', $classId)?->name }} · Detail Ledger</div>
                </div>
                <div class="table-responsive" style="max-height: 72vh">
                    <table class="table table-hover align-middle mb-0 lg-table">
                        <thead>
                            <tr>
                                <th class="stick ps-3">Student</th>
                                @foreach($matrix['subjects'] as $subject)
                                    @php
                                        $scheme = $matrix['exam']->markScheme();
                                        $fm = (float) ($scheme['theory_full'] ?? 75) + (float) ($scheme['practical_full'] ?? 25);
                                        $pm = ceil((float) ($scheme['theory_pass'] ?? 26.25) + (float) ($scheme['practical_pass'] ?? 10));
                                    @endphp
                                    <th class="text-center">{{ \Illuminate\Support\Str::limit($subject->subject_name, 14) }}
                                        <span class="lg-fm">FM {{ rtrim(rtrim(number_format($fm,1),'0'),'.') }} · PM {{ $pm }}</span>
                                    </th>
                                @endforeach
                                <th class="text-center">Total</th>
                                <th class="text-center">%</th>
                                <th class="text-center">GPA</th>
                                <th class="text-center">Grade</th>
                                <th class="text-center">Result</th>
                                <th class="text-center pe-3">Rank</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($matrix['rows'] as $row)
                            <tr>
                                <td class="stick ps-3">
                                    <div class="fw-semibold small">{{ trim($row['student']->name . ' ' . ($row['student']->last_name ?? '')) }}</div>
                                    <div class="text-muted" style="font-size:.66rem">Roll {{ $row['student']->roll_number ?? '—' }}</div>
                                </td>
                                @foreach($row['cells'] as $cell)
                                    <td class="lg-cell {{ $cell['absent'] ? 'abs' : (! $cell['passed'] && ($cell['has_mark'] ?? false) ? 'fail' : '') }}">
                                        @if($cell['absent'])
                                            <span class="m">AB</span>
                                        @elseif($cell['has_mark'])
                                            <span class="m">{{ rtrim(rtrim(number_format($cell['total'], 1), '0'), '.') }}</span>
                                            <span class="g">{{ $cell['grade'] }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center fw-bold">{{ $row['entered'] ? rtrim(rtrim(number_format($row['obtained'], 1), '0'), '.') : '—' }}</td>
                                <td class="text-center fw-bold">{{ $row['entered'] ? $row['pct'] . '%' : '—' }}</td>
                                <td class="text-center fw-bold">{{ $row['entered'] && $row['gpa']['status'] !== 'NG' ? number_format($row['gpa']['gpa'], 2) : '—' }}</td>
                                <td class="text-center fw-bold">{{ $row['grade'] ?? '—' }}</td>
                                <td class="text-center">
                                    <span class="lg-status {{ $row['status'] }}">{{ strtoupper($row['status']) }}</span>
                                </td>
                                <td class="text-center pe-3">
                                    @if($row['rank'])
                                        <span class="lg-rank r{{ min($row['rank'], 4) }}">{{ $row['rank'] }}{{ ['1' => 'st', '2' => 'nd', '3' => 'rd'][(string) $row['rank']] ?? 'th' }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif($examId && $classId)
            <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>No exam schedule / marks found for this exam and class. Set the <a href="{{ url('admin/examination/exam_schedule') }}?exam_id={{ $examId }}&class_id={{ $classId }}">exam schedule</a> and enter marks first.</div>
        @else
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Pick an exam and a class to build the ledger.</div>
        @endif
    </div></div>
</main>
@endsection
