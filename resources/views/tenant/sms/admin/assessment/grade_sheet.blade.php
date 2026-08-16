@extends('tenant.sms.layouts.app')

{{--
    Grade sheet, in the shape Nepal's SEE uses.

    A GRADES document, not a marks one: a letter and a grade point per subject,
    a GPA per student, and the raw marks deliberately absent because that is not
    what a certificate reports. The Detail Ledger is where marks live.
--}}

@section('style')
<style>
    .gs-meta  { font-size:.72rem; color:#94a3b8; }
    .gs-table { min-width:760px; border-collapse:separate; border-spacing:0; font-size:.85rem; }
    .gs-table thead th { position:sticky; top:0; z-index:5; background:#f8fafc; vertical-align:top;
                         font-size:.7rem; letter-spacing:.03em; color:#475569; }
    .gs-table th.gs-stick, .gs-table td.gs-stick { position:sticky; left:0; z-index:4; background:#fff;
                                                   box-shadow:1px 0 0 rgba(0,0,0,.06); }
    .gs-table thead th.gs-stick { z-index:6; background:#f8fafc; }
    .gs-table td, .gs-table th { padding:.4rem .55rem; }

    .gs-grade { font-weight:800; font-variant-numeric:tabular-nums; }
    .gs-gp    { font-size:.66rem; color:#94a3b8; display:block; }
    .gs-none  { color:#cbd5e1; }
    .gs-gpa   { font-weight:800; font-variant-numeric:tabular-nums; }

    .gs-badge { font-size:.62rem; font-weight:800; padding:.12rem .45rem; border-radius:5px; }
    .gs-badge.b-final { background:rgba(22,163,74,.14); color:#16a34a; }
    .gs-badge.b-prov  { background:rgba(217,119,6,.16); color:#92400e; }

    html.dark .gs-table thead th, html.dark .gs-table thead th.gs-stick { background:#16263b; color:rgba(255,255,255,.78); }
    html.dark .gs-table td.gs-stick { background:#0f1c2e; box-shadow:1px 0 0 rgba(255,255,255,.06); }

    @media (max-width: 767.98px) {
        .gs-table th.gs-stick, .gs-table td.gs-stick { min-width:150px !important; }
        .gs-table td, .gs-table th { padding:.3rem .4rem; }
    }
    @media print { .no-print { display:none !important; } }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2 no-print">
        <div>
            <h5 class="mb-0 fw-bold">Grade Sheet</h5>
            <div class="gs-meta">Letters and grade points, in the SEE format — marks live on the ledger</div>
        </div>
        @if ($assessment && $sheet['rows'])
            <div class="d-flex gap-2">
                <a href="{{ route('admin.assessment.grade-sheet.export', ['assessment' => $assessment->id, 'class' => $classId]) }}"
                   class="btn btn-sm btn-outline-success">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print</button>
            </div>
        @endif
    </div>

    <div class="no-print">
        <x-exam.selector
            :action="route('admin.assessment.grade-sheet')"
            :assessments="$assessments"
            :assessment="$assessment"
            :classes="$classes"
            :class-id="$classId"
            title="Grade sheet"
            load-text="Show grades" />
    </div>

    @if (! $assessment)
        <div class="card"><div class="card-body text-center text-muted py-4 small">
            Choose an exam. Only calculated exams have grades to show.
        </div></div>
    @elseif (empty($sheet['rows']))
        <div class="card"><div class="card-body text-center text-muted py-4 small">
            No results for this exam yet — calculate it first.
        </div></div>
    @else
        <div class="card">
            <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-semibold small">{{ $assessment->name }}</span>
                    <span class="gs-meta ms-1">{{ count($sheet['rows']) }} student(s)</span>
                </div>
                {{-- Which document this is. A provisional grade sheet that looks
                     identical to an issued one is how a draft ends up in a
                     parent's hands. --}}
                @if ($sheet['final'])
                    <span class="gs-badge b-final">FINAL &middot; version {{ $sheet['version'] }}</span>
                @else
                    <span class="gs-badge b-prov">PROVISIONAL &middot; not published</span>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle gs-table mb-0">
                    <thead>
                        <tr>
                            <th class="gs-stick" style="min-width:190px;">Student</th>
                            @foreach ($sheet['subjects'] as $subject)
                                <th class="text-center" style="min-width:90px;">{{ $subject }}</th>
                            @endforeach
                            <th class="text-center">GPA</th>
                            <th class="text-center">Grade</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sheet['rows'] as $row)
                            <tr>
                                <td class="gs-stick">
                                    <div class="fw-semibold small">
                                        {{ trim(($row['student']->name ?? 'Student').' '.($row['student']->last_name ?? '')) }}
                                    </div>
                                    <div class="gs-meta">
                                        @if ($row['student']->roll_number) Roll {{ $row['student']->roll_number }} &middot; @endif
                                        {{ $row['student']->admission_number }}
                                    </div>
                                </td>

                                @foreach ($sheet['subjects'] as $subject)
                                    @php $cell = $row['cells'][$subject] ?? null; @endphp
                                    <td class="text-center">
                                        @if ($cell && $cell['grade'])
                                            <span class="gs-grade">{{ $cell['grade'] }}</span>
                                            @if ($cell['gp'] !== null)
                                                <span class="gs-gp">{{ number_format((float) $cell['gp'], 2) }}</span>
                                            @endif
                                        @else
                                            {{-- Not sat is not an F. On a document
                                                 shaped like a certificate that
                                                 distinction matters most. --}}
                                            <span class="gs-none">—</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="text-center gs-gpa">
                                    {{ $row['gpa'] === null ? '—' : number_format((float) $row['gpa'], 2) }}
                                </td>
                                <td class="text-center gs-grade">{{ $row['grade'] ?? '—' }}</td>
                                <td>
                                    @if ($row['is_pass'] === null)
                                        <span class="gs-meta">recorded</span>
                                    @elseif ($row['is_pass'])
                                        <span class="text-success fw-semibold">PASS</span>
                                    @else
                                        <span class="text-danger fw-semibold">FAIL</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
