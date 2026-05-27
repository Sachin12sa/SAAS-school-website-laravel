@extends('tenant.sms.layouts.app')
@php $header_title = $config['title']; @endphp

@section('style')
<style>
    [x-cloak] { display: none !important; }

    /* ── AI badge chip ──────────────────────────────────────────────────── */
    .ai-badge {
        display: inline-flex; align-items: center; gap: .35rem;
        background: linear-gradient(135deg,#6366f1,#8b5cf6);
        color: #fff; border-radius: 999px;
        padding: .22rem .75rem; font-size: .75rem; font-weight: 700;
        letter-spacing: .04em;
    }

    /* ── Generate button ────────────────────────────────────────────────── */
    .btn-ai-generate {
        background: linear-gradient(135deg,#6366f1,#8b5cf6);
        color: #fff; border: none; font-weight: 700;
        transition: opacity .2s, transform .1s;
    }
    .btn-ai-generate:hover:not(:disabled) { opacity:.9; transform:translateY(-1px); color:#fff; }
    .btn-ai-generate:disabled { opacity:.65; cursor:not-allowed; }

    /* ── Insight card ───────────────────────────────────────────────────── */
    .insight-card {
        border: 2px solid #c7d2fe; border-radius: 16px;
        background: linear-gradient(135deg,#f5f3ff 0%,#eef2ff 100%);
        padding: 0;
        animation: insightIn .35s ease;
        overflow: hidden;
    }
    @keyframes insightIn {
        from { opacity:0; transform:translateY(12px); }
        to   { opacity:1; transform:translateY(0); }
    }

    /* ── Section block ──────────────────────────────────────────────────── */
    .insight-section {
        padding: 1.25rem 1.75rem;
        border-bottom: 1px solid #e0e7ff;
    }
    .insight-section:last-child { border-bottom: none; }
    .insight-section-header {
        font-size: 1rem; font-weight: 700; color: #4338ca;
        margin-bottom: .6rem; display: flex; align-items: center; gap: .5rem;
    }
    .insight-section-body {
        font-size: .92rem; color: #374151; line-height: 1.65;
        white-space: pre-line;
    }

    /* ── Cost pill ──────────────────────────────────────────────────────── */
    .ai-cost-pill {
        display: inline-flex; align-items: center; gap: .3rem;
        background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;
        border-radius: 999px; padding: .18rem .65rem;
        font-size: .75rem; font-weight: 600;
    }

    /* ── Stale badge ────────────────────────────────────────────────────── */
    .stale-badge {
        display: inline-flex; align-items: center; gap: .3rem;
        background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;
        border-radius: 999px; padding: .18rem .65rem; font-size: .75rem; font-weight: 600;
    }

    /* ── Insight header bar ─────────────────────────────────────────────── */
    .insight-meta-bar {
        background: #4338ca; color: #e0e7ff;
        padding: 1rem 1.75rem;
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: .5rem;
    }
    .insight-meta-bar .meta-title { font-weight: 700; font-size: 1rem; color: #fff; }
    .insight-meta-bar .meta-sub { font-size: .8rem; color: #c7d2fe; }

    /* ── Empty state ────────────────────────────────────────────────────── */
    .insight-empty {
        text-align: center; padding: 3rem 2rem;
        border: 2px dashed #e0e7ff; border-radius: 16px;
        background: #fafbff;
    }

    /* Dark mode ────────────────────────────────────────────────────────── */
    html.dark .insight-card { background: linear-gradient(135deg,#1e1b4b,#1a1830); border-color: #4338ca; }
    html.dark .insight-section { border-color: #312e81; }
    html.dark .insight-section-header { color: #a5b4fc; }
    html.dark .insight-section-body { color: #d1d5db; }
    html.dark .insight-meta-bar { background: #312e81; }
    html.dark .insight-empty { background: #1e1b4b; border-color: #312e81; }
</style>
@endsection

@section('content')
<div class="container-fluid py-3">

    {{-- ── Page header ────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <h4 class="mb-0 d-flex align-items-center gap-2">
                <i class="bi {{ $config['icon'] }} text-primary"></i>
                {{ $config['title'] }}
                <span class="ai-badge"><i class="bi bi-stars"></i> AI</span>
            </h4>
            <p class="text-muted small mb-0 mt-1">{{ $config['subtitle'] }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if($insight)
            <form method="POST" action="{{ route($config['discard_route']) }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm"
                    onclick="return confirm('Clear this insight?')">
                    <i class="bi bi-x-circle me-1"></i>Clear
                </button>
            </form>
            @endif
            @if(\Illuminate\Support\Facades\Route::has($config['back_route']))
                <a href="{{ route($config['back_route']) }}" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>{{ $config['back_label'] }}
                </a>
            @endif
        </div>
    </div>

    {{-- ── Flash messages ─────────────────────────────────────────────── --}}
    @if (session('ai_success'))
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-check-circle-fill"></i> {{ session('ai_success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
        </div>
    @endif
    @if (session('info'))
        <div class="alert alert-info d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-info-circle-fill"></i> {{ session('info') }}
        </div>
    @endif

    {{-- ── Generate / Refresh button panel ───────────────────────────── --}}
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <p class="mb-0 fw-semibold">
                    @if($insight)
                        @if($isStale)
                            <span class="stale-badge me-2"><i class="bi bi-clock"></i> Stale</span>
                            Analysis is over {{ \App\Http\Controllers\Tenant\SMS\Admin\AiInsightController::CACHE_HOURS ?? 6 }} hours old.
                            Refresh to get the latest insights.
                        @else
                            <span class="badge bg-success me-2">✓ Fresh</span>
                            Last analysed {{ $insight->created_at->diffForHumans() }}.
                            @if($insight->usageLog)
                                <span class="ai-cost-pill ms-1">
                                    <i class="bi bi-coin"></i>
                                    {{ $insight->usageLog->formattedCost() }}
                                    &nbsp;·&nbsp; {{ number_format($insight->usageLog->total_tokens) }} tokens
                                </span>
                            @endif
                        @endif
                    @else
                        No analysis yet. Click <strong>Analyse Now</strong> to generate your first insight.
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route($config['generate_route']) }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf
                <button type="submit" class="btn btn-ai-generate px-4 py-2" :disabled="loading">
                    <span x-show="!loading" class="d-flex align-items-center gap-2">
                        <i class="bi bi-stars"></i>
                        {{ $insight ? 'Refresh Analysis' : 'Analyse Now' }}
                    </span>
                    <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                        <span class="spinner-border spinner-border-sm"></span> Analysing…
                    </span>
                </button>
            </form>
        </div>
    </div>

    {{-- ── Insight result ──────────────────────────────────────────────── --}}
    @if ($insight && ! empty($sections))
        <div class="insight-card" id="insight-result">
            {{-- Meta bar --}}
            <div class="insight-meta-bar">
                <div>
                    <div class="meta-title">
                        <i class="bi bi-stars me-1"></i> AI Analysis — {{ $config['title'] }}
                    </div>
                    <div class="meta-sub">Generated {{ $insight->created_at->format('d M Y, H:i') }}</div>
                </div>
                @if($isStale)
                    <span class="stale-badge"><i class="bi bi-clock"></i> Stale — click Refresh</span>
                @else
                    <span class="badge" style="background:#4ade80;color:#14532d;">✓ Up to date</span>
                @endif
            </div>

            {{-- Sections --}}
            @foreach ($sections as $header => $body)
            <div class="insight-section">
                <div class="insight-section-header">{{ $header }}</div>
                <div class="insight-section-body">{{ $body }}</div>
            </div>
            @endforeach
        </div>

    @elseif ($insight)
        {{-- Insight exists but sections failed to parse — show raw --}}
        <div class="insight-card" id="insight-result">
            <div class="insight-meta-bar">
                <div class="meta-title"><i class="bi bi-stars me-1"></i> AI Analysis</div>
                <div class="meta-sub">Generated {{ $insight->created_at->format('d M Y, H:i') }}</div>
            </div>
            <div class="insight-section">
                <div class="insight-section-body">{{ $insight->generated_content }}</div>
            </div>
        </div>

    @else
        {{-- Empty state --}}
        <div class="insight-empty">
            <i class="bi {{ $config['icon'] }}" style="font-size:3rem;color:#c7d2fe;"></i>
            <p class="mt-3 mb-1 fw-bold" style="color:#6366f1;font-size:1.1rem;">
                No analysis yet
            </p>
            <p class="text-muted small mb-0">
                Click <strong>Analyse Now</strong> above and AI will pull your latest data,
                identify trends, and surface actionable recommendations in about 10 seconds.
            </p>
        </div>
    @endif

</div>
@endsection

@push('scripts')
@if(session('ai_success') && $insight)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('insight-result');
    if (el) setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 200);
});
</script>
@endif
@endpush
