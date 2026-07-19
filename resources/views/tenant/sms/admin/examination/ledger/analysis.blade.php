@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .ra-stat { background: #f8fafc; border: 1px solid #eef2f7; border-radius: 12px; padding: .7rem .9rem; }
    .ra-stat .k { font-size: .62rem; text-transform: uppercase; letter-spacing: .04em; color: #94a3b8; font-weight: 700; }
    .ra-stat .v { font-size: 1.35rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .ra-bar { display: flex; align-items: center; gap: .6rem; margin-bottom: .45rem; }
    .ra-bar .lbl { width: 2.6rem; font-weight: 800; font-size: .78rem; text-align: right; }
    .ra-bar .track { flex: 1; height: 16px; background: #f1f5f9; border-radius: 999px; overflow: hidden; }
    .ra-bar .fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #2563eb, #16a34a); min-width: 2px; }
    .ra-bar .n { width: 2.2rem; font-weight: 700; font-size: .74rem; color: #64748b; }
    .ra-rank { font-weight: 800; }
    .ra-medal { font-size: 1rem; }
    .ra-failed-subj { display: inline-block; font-size: .66rem; font-weight: 700; background: rgba(220,38,38,.1); color: #dc2626; border-radius: 6px; padding: .1rem .4rem; margin: .06rem; }
    @media print { .no-print, .app-sidebar, .app-header, .app-content-header { display: none !important; } .card { border: 0 !important; box-shadow: none !important; } }
    html.dark .ra-stat { background: rgba(255,255,255,.04); border-color: rgba(255,255,255,.08); }
    html.dark .ra-bar .track { background: rgba(255,255,255,.08); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-bar-chart-line-fill text-danger me-2"></i>Result Analysis</h4>
        <p class="text-muted small mb-3 mt-1">Pass rates, grade distribution, subject performance, toppers, and the failure list — one page per exam.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        @include('tenant.sms.admin.examination.ledger._filters')

        @if($matrix && count($matrix['rows']))
            @php $stats = $matrix['stats']; @endphp

            {{-- Headline stats --}}
            <div class="row g-2 mb-4">
                @foreach([
                    ['Students', $stats['students'], ''],
                    ['Appeared', $stats['appeared'], ''],
                    ['Passed', $stats['passed'], 'text-success'],
                    ['Failed', $stats['failed'], 'text-danger'],
                    ['Absent', $stats['absent'], 'text-warning'],
                    ['Pass Rate', $stats['pass_rate'] . '%', $stats['pass_rate'] >= 80 ? 'text-success' : ($stats['pass_rate'] < 50 ? 'text-danger' : '')],
                    ['Class Average', $stats['avg_pct'] . '%', ''],
                    ['Top Score', $stats['top_pct'] . '%', ''],
                ] as [$k, $v, $cls])
                    <div class="col-6 col-md-3 col-xl"><div class="ra-stat"><div class="k">{{ $k }}</div><div class="v {{ $cls }}">{{ $v }}</div></div></div>
                @endforeach
            </div>

            <div class="row g-4">
                {{-- Grade distribution --}}
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-pie-chart me-1"></i>Grade Distribution</strong> <span class="text-muted small">(complete results only)</span></div>
                        <div class="card-body">
                            @php $maxCount = max($stats['grade_dist']->max() ?? 0, 1); @endphp
                            @forelse($stats['grade_dist'] as $grade => $count)
                                <div class="ra-bar">
                                    <span class="lbl">{{ $grade ?: '—' }}</span>
                                    <div class="track"><div class="fill" style="width: {{ round($count * 100 / $maxCount) }}%"></div></div>
                                    <span class="n">{{ $count }}</span>
                                </div>
                            @empty
                                <div class="text-muted small">No complete results yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Subject-wise performance --}}
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-book-half me-1"></i>Subject Performance</strong></div>
                        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                            <thead><tr class="table-light text-uppercase text-secondary small">
                                <th class="ps-4">Subject</th><th class="text-center">Entered</th><th class="text-center">Average</th>
                                <th class="text-center">Highest</th><th class="text-center">Pass Rate</th><th class="text-center pe-4">Failing</th>
                            </tr></thead>
                            <tbody>
                            @foreach($stats['subject_stats'] as $s)
                                <tr>
                                    <td class="ps-4 fw-semibold small">{{ $s['name'] }}</td>
                                    <td class="text-center small">{{ $s['entered'] }}</td>
                                    <td class="text-center fw-bold">{{ $s['avg'] ?? '—' }}</td>
                                    <td class="text-center">{{ $s['highest'] !== null ? rtrim(rtrim(number_format($s['highest'],1),'0'),'.') : '—' }}</td>
                                    <td class="text-center">
                                        @if($s['pass_rate'] !== null)
                                            <span class="fw-bold {{ $s['pass_rate'] >= 80 ? 'text-success' : ($s['pass_rate'] < 50 ? 'text-danger' : '') }}">{{ $s['pass_rate'] }}%</span>
                                        @else — @endif
                                    </td>
                                    <td class="text-center pe-4">{{ $s['failed'] ?: '' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table></div>
                    </div>
                </div>

                {{-- Top 10 --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-trophy me-1"></i>Top 10</strong></div>
                        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                            <thead><tr class="table-light text-uppercase text-secondary small">
                                <th class="ps-4">Rank</th><th>Student</th><th class="text-center">%</th><th class="text-center">GPA</th><th class="text-center pe-4">Grade</th>
                            </tr></thead>
                            <tbody>
                            @forelse($top as $row)
                                <tr>
                                    <td class="ps-4 ra-rank">
                                        @if($row['rank'] <= 3)<span class="ra-medal">{{ ['🥇','🥈','🥉'][$row['rank'] - 1] }}</span>@endif
                                        {{ $row['rank'] }}
                                    </td>
                                    <td><span class="fw-semibold small">{{ trim($row['student']->name . ' ' . ($row['student']->last_name ?? '')) }}</span>
                                        <span class="text-muted" style="font-size:.66rem"> · Roll {{ $row['student']->roll_number ?? '—' }}</span></td>
                                    <td class="text-center fw-bold">{{ $row['pct'] }}%</td>
                                    <td class="text-center">{{ $row['gpa']['status'] !== 'NG' ? number_format($row['gpa']['gpa'], 2) : '—' }}</td>
                                    <td class="text-center pe-4 fw-bold">{{ $row['grade'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No ranked students yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table></div>
                    </div>
                </div>

                {{-- Failure list --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-exclamation-octagon me-1"></i>Failure List</strong> <span class="text-muted small">{{ $failures->count() }} student(s)</span></div>
                        <div class="table-responsive" style="max-height: 420px"><table class="table table-hover align-middle mb-0">
                            <thead><tr class="table-light text-uppercase text-secondary small">
                                <th class="ps-4">Student</th><th>Failed Subjects</th><th class="text-center pe-4">%</th>
                            </tr></thead>
                            <tbody>
                            @forelse($failures as $row)
                                <tr>
                                    <td class="ps-4"><span class="fw-semibold small">{{ trim($row['student']->name . ' ' . ($row['student']->last_name ?? '')) }}</span>
                                        <div class="text-muted" style="font-size:.66rem">Roll {{ $row['student']->roll_number ?? '—' }}</div></td>
                                    <td>
                                        @if($row['is_absent'])
                                            <span class="ra-failed-subj">Absent (all subjects)</span>
                                        @else
                                            @foreach($row['failed_subjects'] as $f)
                                                <span class="ra-failed-subj" title="Got {{ $f['obtained'] }}, needed {{ $f['needed'] }}">{{ $f['name'] }}{{ $f['absent'] ? ' (AB)' : ' ' . rtrim(rtrim(number_format($f['obtained'],1),'0'),'.') . '/' . $f['needed'] }}</span>
                                            @endforeach
                                        @endif
                                    </td>
                                    <td class="text-center pe-4 fw-bold">{{ $row['entered'] ? $row['pct'] . '%' : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4"><i class="bi bi-emoji-smile me-1"></i>Nobody failing — great result!</td></tr>
                            @endforelse
                            </tbody>
                        </table></div>
                    </div>
                </div>
            </div>
        @elseif($examId && $classId)
            <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>No schedule / marks found for this exam and class yet.</div>
        @else
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Pick an exam and a class to analyse results.</div>
        @endif
    </div></div>
</main>
@endsection
