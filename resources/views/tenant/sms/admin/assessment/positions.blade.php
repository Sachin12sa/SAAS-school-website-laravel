@extends('tenant.sms.layouts.app')

{{--
    Positions — the list a school posts on the noticeboard.

    V2 has always ranked inside the calculation; what was missing was somewhere
    to READ the order. Unranked students stay on the list rather than being
    dropped: a child excluded from the order is exactly who a teacher comes
    here looking for.
--}}

@section('style')
<style>
    .ps-meta   { font-size:.72rem; color:var(--as-muted); }
    .ps-table  { font-size:.86rem; }
    .ps-table thead th { background:var(--as-sunken); font-size:.7rem; text-transform:uppercase;
                         letter-spacing:.03em; color:var(--as-sub); }
    .ps-rank   { font-weight:800; font-size:1rem; width:70px; }
    .ps-top1   { color:var(--as-warn); }
    .ps-top2   { color:var(--as-sub); }
    .ps-top3   { color:var(--as-warn); }
    .ps-none   { color:var(--as-faint); font-style:italic; font-weight:400; font-size:.78rem; }
    tr.ps-unranked td { background:var(--as-sunken); }
    @media print { .no-print { display:none !important; } }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2 no-print">
        <div>
            <h5 class="mb-0 fw-bold">Positions</h5>
            <div class="ps-meta">
                Class rank for an exam
                @if ($rule)
                    &middot; ranked by {{ $rule->populationLabel() }}, on {{ $rule->metric }}
                @endif
            </div>
        </div>
        @if ($assessment)
            <div class="d-flex gap-2">
                <a href="{{ route('admin.assessment.positions.export', ['assessment' => $assessment->id, 'class' => $classId, 'section' => $sectionId]) }}"
                   class="btn btn-sm btn-outline-success">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print</button>
                @if ($canRank)
                    <form method="POST" action="{{ route('admin.assessment.positions.regenerate', $assessment->id) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-arrow-repeat me-1"></i>Re-run ranking
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if (session('success')) <div class="alert alert-success py-2 no-print">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2 no-print">{{ session('error') }}</div>   @endif

    <div class="no-print">
        <x-exam.selector
            :action="route('admin.assessment.positions')"
            :assessments="$assessments"
            :assessment="$assessment"
            :classes="$classes"
            :class-id="$classId"
            :section-id="$sectionId"
            title="Positions"
            load-text="Show Positions" />
    </div>

    @if (! $assessment)
        <div class="card"><div class="card-body text-center text-muted py-4 small">
            Choose an exam to see its positions.
        </div></div>
    @else
        <div class="card">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <span class="fw-semibold small">{{ $assessment->name }}</span>
                <span class="ps-meta">{{ $rows->count() }} student(s)</span>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle ps-table mb-0">
                    <thead>
                        <tr>
                            <th class="ps-rank">Position</th>
                            <th>Roll</th>
                            <th>Student</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">%</th>
                            <th>Grade</th>
                            <th class="text-end">GPA</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr class="{{ $r->rank === null ? 'ps-unranked' : '' }}">
                            <td class="ps-rank
                                {{ $r->rank === 1 ? 'ps-top1' : ($r->rank === 2 ? 'ps-top2' : ($r->rank === 3 ? 'ps-top3' : '')) }}">
                                @if ($r->rank !== null)
                                    {{ $r->rank }}
                                @else
                                    {{-- Said, not hidden. A child left out of the
                                         order is who a teacher comes here to find. --}}
                                    <span class="ps-none">not ranked</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $r->student->roll_number ?? '—' }}</td>
                            <td>
                                {{ trim(($r->student->name ?? 'Student').' '.($r->student->last_name ?? '')) }}
                                <div class="ps-meta">{{ $r->student->admission_number ?? '' }}</div>
                            </td>
                            <td class="text-end">
                                {{ rtrim(rtrim(number_format((float) $r->total_obtained, 2), '0'), '.') }}
                                <span class="ps-meta">/ {{ rtrim(rtrim(number_format((float) $r->total_full_marks, 2), '0'), '.') }}</span>
                            </td>
                            <td class="text-end">
                                {{ $r->percentage === null ? '—' : rtrim(rtrim(number_format((float) $r->percentage, 2), '0'), '.').'%' }}
                            </td>
                            <td>{{ $r->grade ?? '—' }}</td>
                            <td class="text-end">{{ $r->gpa === null ? '—' : number_format((float) $r->gpa, 2) }}</td>
                            <td>
                                {{-- Null means no pass rule was configured. It must
                                     never print as FAIL on a public list. --}}
                                @if ($r->is_pass === null)
                                    <span class="ps-meta">recorded</span>
                                @elseif ($r->is_pass)
                                    <span class="text-success fw-semibold">PASS</span>
                                @else
                                    <span class="text-danger fw-semibold">FAIL</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4 small">
                            No results yet — calculate this assessment first.
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
