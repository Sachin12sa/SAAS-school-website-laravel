@extends('tenant.sms.layouts.app')

{{--
    Marks Check.

    Everything on this screen is a QUESTION. Every finding can legitimately be
    the truth — a genuinely uniform class, a genuinely hard paper — so nothing
    is blocked and nothing is auto-corrected. The wording asks rather than
    accuses, and each row says why it is worth a look.
--}}

@section('style')
<style>
    .qa-meta   { font-size:.72rem; color:#94a3b8; }
    .qa-card   { border:1px solid #e2e8f0; border-radius:10px; background:#fff; margin-bottom:.6rem; }
    .qa-high   { border-left:3px solid #dc2626; }
    .qa-medium { border-left:3px solid #f59e0b; }
    .qa-low    { border-left:3px solid #94a3b8; }
    .qa-pill   { font-size:.62rem; font-weight:800; letter-spacing:.03em; padding:.12rem .45rem; border-radius:5px; }
    .qa-pill.p-high   { background:rgba(220,38,38,.13); color:#b91c1c; }
    .qa-pill.p-medium { background:rgba(245,158,11,.16); color:#92400e; }
    .qa-pill.p-low    { background:#f1f5f9; color:#64748b; }
    .qa-why    { font-size:.78rem; color:#64748b; }
    .qa-clean  { font-size:.85rem; color:#16a34a; }
    .qa-stat   { flex:1; min-width:130px; background:#f8fafc; border:1px solid #eef2f7;
                 border-radius:10px; padding:.55rem .7rem; }
    .qa-stat .k { font-size:.62rem; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; font-weight:700; }
    .qa-stat .v { font-size:1.15rem; font-weight:800; font-variant-numeric:tabular-nums; }

    html.dark .qa-card { background:rgba(255,255,255,.03); border-color:rgba(255,255,255,.08); }
    html.dark .qa-stat { background:rgba(255,255,255,.04); border-color:rgba(255,255,255,.08); }
    html.dark .qa-pill.p-low { background:rgba(255,255,255,.06); color:rgba(255,255,255,.6); }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Marks Check</h5>
            <div class="qa-meta">
                Things worth a second look before results go out
            </div>
        </div>
        @if ($assessment)
            <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">
                Back to assessment
            </a>
        @endif
    </div>

    <x-exam.selector
        :action="route('admin.assessment.quality')"
        :assessments="$assessments"
        :assessment="$assessment"
        :classes="collect()"
        title="Check an exam"
        load-text="Run the check" />

    @if (! $assessment)
        <div class="qa-card"><div class="card-body text-center text-muted py-4 small">
            Choose an exam. Nothing is changed by checking it.
        </div></div>
    @else
        <div class="d-flex flex-wrap gap-2 mb-3">
            <div class="qa-stat">
                <div class="k">Marks entered</div>
                <div class="v">
                    {{ $report['entered'] }}<span class="text-muted fs-6 fw-normal">/{{ $report['expected'] }}</span>
                </div>
            </div>
            <div class="qa-stat">
                <div class="k">Things to look at</div>
                <div class="v {{ $report['worst'] === 'high' ? 'text-danger' : ($report['checks']->isEmpty() ? 'text-success' : 'text-warning') }}">
                    {{ $report['checks']->count() }}
                </div>
            </div>
            <div class="qa-stat d-flex align-items-center">
                <div class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    None of these are errors. Each one can be perfectly correct — they are just
                    the things worth confirming while a fix still costs one number.
                </div>
            </div>
        </div>

        @forelse ($report['checks'] as $check)
            <div class="qa-card qa-{{ $check['severity'] }}">
                <div class="card-body py-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="qa-pill p-{{ $check['severity'] }}">
                            {{ strtoupper($check['severity'] === 'high' ? 'look' : ($check['severity'] === 'medium' ? 'check' : 'maybe')) }}
                        </span>
                        <span class="fw-semibold">{{ $check['subject'] }}</span>
                        @if ($check['student_id'] && isset($students[$check['student_id']]))
                            @php $st = $students[$check['student_id']]; @endphp
                            <span class="qa-meta">
                                {{ trim($st->name.' '.($st->last_name ?? '')) }}
                                @if ($st->roll_number) &middot; roll {{ $st->roll_number }} @endif
                            </span>
                        @endif
                    </div>
                    <div class="small mt-1">{{ $check['detail'] }}</div>
                    {{-- Why it is worth a look, in the same breath. A warning
                         with no reason gets dismissed the second time. --}}
                    <div class="qa-why mt-1">{{ $check['why'] }}</div>
                </div>
            </div>
        @empty
            <div class="qa-card">
                <div class="card-body text-center py-4">
                    <div class="qa-clean"><i class="bi bi-check2-circle me-1"></i>Nothing stands out.</div>
                    <div class="qa-meta mt-1">
                        No identical columns, no piles of zeros, no subject whose parts disagree with its total.
                        That is not a guarantee the marks are right — only that nothing looks odd from here.
                    </div>
                </div>
            </div>
        @endforelse
    @endif
</div>
@endsection
