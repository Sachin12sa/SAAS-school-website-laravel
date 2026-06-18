@extends('tenant.sms.layouts.app')

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
@endphp

@section('style')
    <style>
        .gs-wrap { --gs-theory:#2563eb; --gs-internal:#d97706; --gs-pass:#16a34a; --gs-fail:#dc2626; }

        .gs-table { min-width: 960px; border-collapse:separate; border-spacing:0; }
        .gs-table thead th { position:sticky; top:0; z-index:5; background:#f8fafc; vertical-align:top; }
        .gs-table th.gs-stick, .gs-table td.gs-stick {
            position:sticky; left:0; z-index:4; background:#fff; box-shadow:1px 0 0 rgba(0,0,0,.06);
        }
        .gs-table thead th.gs-stick { z-index:6; background:#f8fafc; }
        .gs-table td, .gs-table th { vertical-align:middle; }

        .gs-subhead { display:flex; gap:.3rem; justify-content:center; flex-wrap:wrap; margin-top:.35rem; }
        .gs-chip { display:inline-flex; align-items:center; gap:.25rem; font-size:.6rem; font-weight:700; padding:.12rem .4rem; border-radius:999px; line-height:1.4; }
        .gs-chip small { font-weight:600; opacity:.85; }
        .gs-chip-theory   { background:rgba(37,99,235,.12); color:var(--gs-theory); }
        .gs-chip-internal { background:rgba(217,119,6,.14); color:var(--gs-internal); }

        .gs-marks { display:flex; align-items:center; justify-content:center; gap:.25rem; font-weight:700; font-variant-numeric:tabular-nums; font-size:.82rem; }
        .gs-marks .sep { color:#cbd5e1; font-weight:400; }
        .gs-m-pass { color:var(--gs-pass); }
        .gs-m-fail { color:var(--gs-fail); }
        .gs-m-idle { color:#94a3b8; }
        .gs-celltotal { font-size:.64rem; color:#94a3b8; margin-top:.05rem; }

        .gs-gradepill { display:inline-block; margin-top:.2rem; font-size:.64rem; font-weight:800; padding:.1rem .45rem; border-radius:999px; }
        .gs-gradepill.g-pass { background:rgba(22,163,74,.14); color:var(--gs-pass); }
        .gs-gradepill.g-fail { background:rgba(220,38,38,.14); color:var(--gs-fail); }
        .gs-gradepill.g-idle { background:#eef2f7; color:#94a3b8; }

        .gs-resultbadge { display:inline-flex; align-items:center; gap:.3rem; font-weight:800; font-size:.7rem; padding:.25rem .7rem; border-radius:999px; }
        .gs-resultbadge.r-pass { background:rgba(22,163,74,.14); color:var(--gs-pass); }
        .gs-resultbadge.r-fail { background:rgba(220,38,38,.14); color:var(--gs-fail); }
        .gs-resultbadge.r-warn { background:rgba(217,119,6,.14); color:var(--gs-internal); }
        .gs-resultbadge.r-idle { background:#eef2f7; color:#94a3b8; }

        .gs-gpa { font-weight:800; font-variant-numeric:tabular-nums; }

        /* Stats strip */
        .gs-stats { display:flex; flex-wrap:wrap; gap:.6rem; }
        .gs-stat { flex:1; min-width:120px; background:#f8fafc; border:1px solid #eef2f7; border-radius:10px; padding:.55rem .7rem; }
        .gs-stat .k { font-size:.62rem; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; font-weight:700; }
        .gs-stat .v { font-size:1.15rem; font-weight:800; font-variant-numeric:tabular-nums; }

        /* Dark mode */
        html.dark .gs-table thead th, html.dark .gs-table thead th.gs-stick { background:#16263b; color:rgba(255,255,255,.78); }
        html.dark .gs-table td.gs-stick { background:#0f1c2e; box-shadow:1px 0 0 rgba(255,255,255,.06); }
        html.dark .gs-gradepill.g-idle, html.dark .gs-resultbadge.r-idle { background:rgba(255,255,255,.06); color:rgba(255,255,255,.5); }
        html.dark .gs-stat { background:rgba(255,255,255,.04); border-color:rgba(255,255,255,.08); }
        html.dark .gs-marks .sep { color:rgba(255,255,255,.25); }

        /* Print */
        @media print {
            .gs-noprint { display:none !important; }
            .gs-stat, .gs-chip, .gs-gradepill, .gs-resultbadge { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .gs-table thead th, .gs-table td.gs-stick, .gs-table th.gs-stick { position:static; }
        }
    </style>
@endsection

@section('content')
    <main class="app-main gs-wrap">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-file-earmark-spreadsheet"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold text-dark">SEE-Style Grade Sheet</h4>
                            <span class="text-muted small">{{ $exam->name ?? 'Exam' }} · {{ $class->name ?? 'Class' }}</span>
                        </div>
                    </div>
                    <div class="d-flex gap-2 gs-noprint">
                        <a href="{{ url('admin/examination/marks_register', ['exam_id' => $exam->id ?? '', 'class_id' => $class->id ?? '']) }}"
                            class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-pencil-square me-1"></i>Marks Register
                        </a>
                        <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-printer me-1"></i>Print
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                {{-- Class stats strip --}}
                <div class="gs-stats mb-3 gs-noprint">
                    <div class="gs-stat">
                        <div class="k"><i class="bi bi-people me-1"></i>Students</div>
                        <div class="v">{{ $stats['students'] }}</div>
                    </div>
                    <div class="gs-stat">
                        <div class="k"><i class="bi bi-check-circle me-1 text-success"></i>Passed</div>
                        <div class="v text-success">{{ $stats['passed'] }}</div>
                    </div>
                    <div class="gs-stat">
                        <div class="k"><i class="bi bi-x-circle me-1 text-danger"></i>Not graded</div>
                        <div class="v text-danger">{{ $stats['failed'] }}</div>
                    </div>
                    <div class="gs-stat">
                        <div class="k"><i class="bi bi-graph-up me-1"></i>Class average</div>
                        <div class="v">{{ $stats['avg'] }}%</div>
                    </div>
                    <div class="gs-stat">
                        <div class="k"><i class="bi bi-trophy me-1 text-warning"></i>Top GPA</div>
                        <div class="v">{{ $stats['top_gpa'] > 0 ? number_format($stats['top_gpa'], 2) : '—' }}</div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered gs-table mb-0">
                                <thead>
                                    <tr class="text-uppercase text-secondary" style="font-size:.7rem;letter-spacing:.05em;">
                                        <th class="ps-3 gs-stick" style="min-width:170px;">Student</th>
                                        @foreach ($subjectMeta as $sm)
                                            <th class="text-center" style="min-width:150px;">
                                                <div class="fw-semibold text-dark small">{{ $sm['name'] }}</div>
                                                <div class="gs-subhead">
                                                    @if ($sm['theory_full'] > 0)
                                                        <span class="gs-chip gs-chip-theory"><i class="bi bi-book"></i>T {{ $fmt($sm['theory_full']) }} <small>pass {{ $fmt($sm['theory_pass']) }}</small></span>
                                                    @endif
                                                    @if ($sm['practical_full'] > 0)
                                                        <span class="gs-chip gs-chip-internal"><i class="bi bi-eyedropper"></i>I {{ $fmt($sm['practical_full']) }} <small>pass {{ $fmt($sm['practical_pass']) }}</small></span>
                                                    @endif
                                                </div>
                                            </th>
                                        @endforeach
                                        <th class="text-center" style="min-width:90px;">Obtained</th>
                                        <th class="text-center" style="min-width:60px;">%</th>
                                        <th class="text-center" style="min-width:70px;">GPA</th>
                                        <th class="text-center" style="min-width:120px;">Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $row)
                                        <tr>
                                            <td class="ps-3 gs-stick">
                                                <div class="fw-semibold small text-dark">{{ $row['student']->name }} {{ $row['student']->last_name }}</div>
                                                @if (!empty($row['student']->admission_number))
                                                    <div class="text-muted" style="font-size:.66rem;">{{ $row['student']->admission_number }}</div>
                                                @endif
                                            </td>

                                            @foreach ($row['cells'] as $cell)
                                                <td class="text-center">
                                                    @if (!$cell['has_mark'] && !$cell['absent'])
                                                        <div class="gs-marks gs-m-idle">—</div>
                                                        <span class="gs-gradepill g-idle">—</span>
                                                    @elseif ($cell['absent'])
                                                        <div class="gs-marks gs-m-idle">Abs</div>
                                                        <span class="gs-gradepill g-fail">Abs</span>
                                                    @else
                                                        <div class="gs-marks">
                                                            @if ($cell['theory_full'] > 0)
                                                                <span class="{{ $cell['theory_ok'] ? 'gs-m-pass' : 'gs-m-fail' }}">{{ $fmt($cell['theory']) }}</span>
                                                            @endif
                                                            @if ($cell['theory_full'] > 0 && $cell['practical_full'] > 0)
                                                                <span class="sep">/</span>
                                                            @endif
                                                            @if ($cell['practical_full'] > 0)
                                                                <span class="{{ $cell['practical_ok'] ? 'gs-m-pass' : 'gs-m-fail' }}">{{ $fmt($cell['practical']) }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="gs-celltotal">{{ $fmt($cell['total']) }}/{{ $fmt($cell['theory_full'] + $cell['practical_full']) }}</div>
                                                        <span class="gs-gradepill {{ $cell['passed'] ? 'g-pass' : 'g-fail' }}">{{ $cell['grade'] }}</span>
                                                    @endif
                                                </td>
                                            @endforeach

                                            <td class="text-center fw-bold">{{ $fmt($row['obtained']) }}<span class="text-muted fw-normal">/{{ $fmt($row['full']) }}</span></td>
                                            <td class="text-center fw-bold">{{ $row['pct'] }}%</td>
                                            <td class="text-center gs-gpa">
                                                @if ($row['status'] === 'empty')
                                                    —
                                                @elseif ($row['gpa']['status'] === 'NG')
                                                    NG{{ $row['all_entered'] ? '' : '*' }}
                                                @else
                                                    {{ number_format($row['gpa']['gpa'], 2) }}{{ $row['all_entered'] ? '' : '*' }}
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @switch($row['status'])
                                                    @case('empty')
                                                        <span class="gs-resultbadge r-idle"><i class="bi bi-dash-circle"></i> No marks</span>
                                                        @break
                                                    @case('incomplete')
                                                        <span class="gs-resultbadge r-warn"><i class="bi bi-hourglass-split"></i> {{ $row['entered_count'] }}/{{ $subjectCount }} entered</span>
                                                        @break
                                                    @case('pass')
                                                        <span class="gs-resultbadge r-pass"><i class="bi bi-check-circle"></i> Passed</span>
                                                        @break
                                                    @default
                                                        <span class="gs-resultbadge r-fail"><i class="bi bi-x-circle"></i> Not Graded</span>
                                                @endswitch
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ $subjectCount + 5 }}" class="text-center text-muted py-5">
                                                <i class="bi bi-people display-6 d-block mb-2 opacity-50"></i>
                                                No students found for this class / section.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-top small text-muted d-flex flex-wrap gap-3 align-items-center gs-noprint">
                        <span class="fw-semibold">Legend:</span>
                        <span><span class="gs-m-pass fw-bold">26</span> component at/above pass</span>
                        <span><span class="gs-m-fail fw-bold">18</span> below pass</span>
                        <span><span class="gs-gradepill g-pass">A</span> subject passed</span>
                        <span><span class="gs-gradepill g-fail">NG</span> not graded</span>
                        <span><code>*</code> provisional (some subjects not yet entered)</span>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
