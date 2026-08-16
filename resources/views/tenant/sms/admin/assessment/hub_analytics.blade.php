@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .hb-card { border:1px solid var(--as-border); border-radius:10px; background:var(--as-card); }
    .hb-head { padding:.55rem .9rem; border-bottom:1px solid var(--as-border-soft); font-size:.78rem;
               font-weight:700; letter-spacing:.02em; text-transform:uppercase; color:var(--as-sub); }
    .hb-row  { font-size:.83rem; padding:.5rem .9rem; border-bottom:1px solid var(--as-sunken); }
    .hb-row:last-child { border-bottom:0; }
    .hb-meta { font-size:.7rem; color:var(--as-muted); }
    .hb-empty { font-size:.8rem; color:var(--as-muted); padding:1.5rem; text-align:center; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold vs-page-title">Analytics</h4>
                            <span class="text-muted small">The three ledgers. Drafts are excluded — marks still being typed are not findings</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div class="hb-meta">Drafts are excluded — marks still being typed are not findings</div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.assessment.ledger.comparative') }}" class="btn btn-sm btn-outline-secondary">Comparative ledger</a>
            @if ($hasAiInsight)
                <a href="{{ route('admin.examination.ai-insight') }}" class="btn btn-sm btn-outline-secondary">AI Exam Insight</a>
            @endif
        </div>
    </div>

    <div class="hb-card">
        <div class="hb-head">Choose an assessment</div>
        @forelse ($assessments as $a)
            <div class="hb-row d-flex justify-content-between align-items-center gap-2">
                <div>
                    <a href="{{ route('admin.assessment.show', $a->id) }}" class="text-decoration-none">{{ $a->name }}</a>
                    <div class="hb-meta">
                        {{ $a->typeLabel() }} &middot; {{ $a->status->label() }}
                        &middot; {{ (int) ($students[$a->id] ?? 0) }} result(s)
                    </div>
                </div>
                <div class="d-flex gap-1">
                    <a href="{{ route('admin.assessment.ledger', $a->id) }}" class="btn btn-sm btn-outline-primary py-0">Detail</a>
                    <a href="{{ route('admin.assessment.ledger.analysis', $a->id) }}" class="btn btn-sm btn-outline-primary py-0">Analysis</a>
                </div>
            </div>
        @empty
            <div class="hb-empty">Nothing to analyse yet — calculate an assessment's results first.</div>
        @endforelse
    </div>

        </div>
    </div>
</main>
@endsection
