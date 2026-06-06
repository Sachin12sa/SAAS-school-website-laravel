@extends('tenant.sms.layouts.app')
@php $header_title = 'AI Insights Hub'; @endphp

@section('style')
<style>
/* ═══════════════════════════════════════════════════════════════
   AI INSIGHTS HUB
   ═══════════════════════════════════════════════════════════════ */

/* ── Period tabs ──────────────────────────────────────────────── */
.hub-period-bar {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 1.5rem;
}
.hub-period-btn {
    padding: 7px 18px;
    border-radius: 999px;
    font-size: .8rem;
    font-weight: 600;
    border: 1.5px solid rgba(99,102,241,.25);
    background: transparent;
    color: #6b7280;
    cursor: pointer;
    transition: all .18s;
    text-decoration: none;
    display: inline-block;
}
.hub-period-btn:hover { border-color: #818cf8; color: #4f46e5; background: rgba(99,102,241,.06); }
.hub-period-btn.active {
    background: linear-gradient(135deg,#4f46e5,#7c3aed);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 4px 14px rgba(79,70,229,.3);
}
html.dark .hub-period-btn { color: #9ca3af; border-color: rgba(255,255,255,.12); }
html.dark .hub-period-btn:hover { color: #a5b4fc; border-color: #818cf8; background: rgba(99,102,241,.1); }

/* ── Generate All button ──────────────────────────────────────── */
.btn-gen-all {
    background: linear-gradient(135deg,#4f46e5,#7c3aed);
    color: #fff; border: none; border-radius: 12px;
    padding: 10px 22px; font-size: .85rem; font-weight: 700;
    cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
    transition: opacity .18s, transform .12s;
    box-shadow: 0 4px 16px rgba(79,70,229,.35);
    text-decoration: none;
}
.btn-gen-all:hover:not(:disabled) { opacity:.9; transform:translateY(-1px); color:#fff; }
.btn-gen-all:disabled { opacity:.55; cursor:not-allowed; transform:none; }

/* ── Insight cards grid ───────────────────────────────────────── */
.hub-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
    gap: 1.25rem;
}
/* School Health spans full width */
.hub-card-full { grid-column: 1 / -1; }

/* ── Card base ────────────────────────────────────────────────── */
.hub-card {
    border-radius: 18px;
    overflow: hidden;
    background: var(--vs-glass-bg, rgba(241,245,249,.54));
    backdrop-filter: blur(16px);
    border: 1px solid var(--vs-glass-border, rgba(255,255,255,.65));
    box-shadow: 0 4px 20px rgba(0,0,0,.07);
    display: flex;
    flex-direction: column;
    transition: box-shadow .2s, transform .15s;
}
.hub-card:hover { box-shadow: 0 8px 32px rgba(0,0,0,.1); transform: translateY(-1px); }
html.dark .hub-card { background: rgba(15,20,40,.7); border-color: rgba(255,255,255,.1); }

/* ── Card header ──────────────────────────────────────────────── */
.hub-card-hdr {
    padding: 14px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid rgba(0,0,0,.06);
    flex-wrap: wrap;
    gap: 8px;
}
html.dark .hub-card-hdr { border-color: rgba(255,255,255,.07); }
.hub-card-title {
    display: flex; align-items: center; gap: 10px;
    font-weight: 700; font-size: .92rem;
}
.hub-card-icon {
    width: 36px; height: 36px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; flex-shrink: 0;
}

/* ── Card meta bar ────────────────────────────────────────────── */
.hub-card-meta {
    padding: 10px 18px;
    font-size: .75rem;
    display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    border-bottom: 1px solid rgba(0,0,0,.05);
    background: rgba(0,0,0,.018);
}
html.dark .hub-card-meta { background: rgba(255,255,255,.025); border-color: rgba(255,255,255,.05); }
.hub-badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 10px; border-radius: 999px;
    font-size: .72rem; font-weight: 600;
}
.hub-badge-fresh { background: #ecfdf5; color: #059669; }
.hub-badge-stale { background: #fef3c7; color: #92400e; }
.hub-badge-none  { background: #f3f4f6; color: #9ca3af; }
html.dark .hub-badge-fresh { background: rgba(5,150,105,.15); color: #34d399; }
html.dark .hub-badge-stale { background: rgba(217,119,6,.15);  color: #fbbf24; }
html.dark .hub-badge-none  { background: rgba(255,255,255,.07); color: #6b7280; }

/* ── Sections ─────────────────────────────────────────────────── */
.hub-sections { padding: 16px 18px; flex: 1; }
.hub-section { margin-bottom: 14px; }
.hub-section:last-child { margin-bottom: 0; }
.hub-section-title {
    font-weight: 700; font-size: .82rem; margin-bottom: 5px;
    display: flex; align-items: center; gap: 6px;
}
.hub-section-body {
    font-size: .82rem; color: #4b5563; line-height: 1.65; white-space: pre-line;
}
html.dark .hub-section-body { color: #d1d5db; }

/* ── Empty state ──────────────────────────────────────────────── */
.hub-empty {
    padding: 2.5rem 1.5rem;
    text-align: center;
    flex: 1;
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .75rem;
}
.hub-empty-icon { font-size: 2.5rem; opacity: .35; }
.hub-empty-text { font-size: .85rem; color: #9ca3af; max-width: 220px; line-height: 1.5; }

/* ── Card footer ──────────────────────────────────────────────── */
.hub-card-foot {
    padding: 10px 18px;
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    border-top: 1px solid rgba(0,0,0,.05);
    background: rgba(0,0,0,.018);
}
html.dark .hub-card-foot { background: rgba(255,255,255,.02); border-color: rgba(255,255,255,.05); }
.btn-gen {
    background: linear-gradient(135deg,#4f46e5,#7c3aed);
    color: #fff; border: none; border-radius: 9px;
    padding: 7px 16px; font-size: .78rem; font-weight: 700;
    cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
    transition: opacity .15s, transform .1s;
}
.btn-gen:hover:not(:disabled) { opacity:.88; transform:translateY(-1px); color:#fff; }
.btn-gen:disabled { opacity:.5; cursor:not-allowed; transform:none; }
.btn-discard {
    background: transparent; border: 1px solid rgba(0,0,0,.12); border-radius: 9px;
    padding: 6px 14px; font-size: .75rem; font-weight: 600; color: #9ca3af;
    cursor: pointer; transition: all .15s;
}
.btn-discard:hover { background: rgba(239,68,68,.08); border-color: #fca5a5; color: #ef4444; }
html.dark .btn-discard { border-color: rgba(255,255,255,.1); }

/* ── Generating spinner ───────────────────────────────────────── */
.hub-spinner {
    width: 16px; height: 16px; border-radius: 50%;
    border: 2px solid rgba(255,255,255,.35);
    border-top-color: #fff;
    animation: hubSpin .7s linear infinite;
    display: none;
}
@keyframes hubSpin { to { transform: rotate(360deg); } }

/* ── Alert toast ──────────────────────────────────────────────── */
.hub-toast {
    border-radius: 12px; padding: 12px 18px;
    font-size: .85rem; font-weight: 500; margin-bottom: 1rem;
    display: flex; align-items: center; gap: 10px;
    animation: hubToastIn .25s ease;
}
@keyframes hubToastIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:none} }
.hub-toast-ok  { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
.hub-toast-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
.hub-toast-inf { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
html.dark .hub-toast-ok  { background: rgba(5,150,105,.12); border-color: rgba(52,211,153,.2); color: #34d399; }
html.dark .hub-toast-err { background: rgba(239,68,68,.1);  border-color: rgba(252,165,165,.2); color: #f87171; }
html.dark .hub-toast-inf { background: rgba(96,165,250,.1); border-color: rgba(147,197,253,.2); color: #93c5fd; }

/* Dark mode heading */
html.dark .hub-card-title { color: #e5e7eb; }
html.dark .hub-section-title { color: #a5b4fc; }

/* ── Mobile ───────────────────────────────────────────────────── */
@media (max-width: 640px) {
    .hub-grid { grid-template-columns: 1fr; }
    .hub-card-full { grid-column: auto; }
    .btn-gen-all { width: 100%; justify-content: center; }
}
</style>
@endsection

@section('content')
<div class="container-fluid py-3">

    {{-- ── Toasts ───────────────────────────────────────────────────────────── --}}
    @if(session('ai_success'))
        <div class="hub-toast hub-toast-ok">
            <i class="bi bi-check-circle-fill"></i> {{ session('ai_success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="hub-toast hub-toast-err">
            <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
        </div>
    @endif
    @if(session('info'))
        <div class="hub-toast hub-toast-inf">
            <i class="bi bi-info-circle-fill"></i> {{ session('info') }}
        </div>
    @endif

    {{-- ── Page header ─────────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color:var(--vs-text-primary)">
                <i class="bi bi-stars me-2" style="color:#818cf8"></i>AI Insights Hub
            </h1>
            <p class="mb-0" style="color:var(--vs-text-secondary);font-size:.85rem;">
                AI-generated school health reports · select a period below to refresh the analysis
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap align-items-center">
            {{-- Generate All button --}}
            <form method="POST" action="{{ route('admin.ai.insights-hub.generate-all') }}"
                  id="form-gen-all" class="d-inline">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <button type="submit" class="btn-gen-all" id="btn-gen-all"
                        onclick="this.disabled=true;this.querySelector('.hub-spinner').style.display='block';this.querySelector('.lbl').textContent='Generating…';this.closest('form').submit();">
                    <i class="bi bi-lightning-charge-fill"></i>
                    <span class="lbl">Generate All ({{ ucfirst($period) }})</span>
                    <span class="hub-spinner"></span>
                </button>
            </form>
        </div>
    </div>

    {{-- ── Period selector ──────────────────────────────────────────────────── --}}
    <div class="hub-period-bar">
        @foreach([
            'today'   => 'Today',
            'week'    => 'This Week',
            'month'   => 'This Month',
            '6months' => 'Last 6 Months',
            'year'    => 'This Year',
        ] as $slug => $label)
            <a href="{{ route('admin.ai.insights-hub', ['period' => $slug]) }}"
               class="hub-period-btn {{ $period === $slug ? 'active' : '' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- ── Period summary chips ─────────────────────────────────────────────── --}}
    <div class="d-flex gap-3 flex-wrap mb-4" style="font-size:.8rem;">
        @php
            $generated = collect($insights)->filter()->count();
            $total     = count($cards);
        @endphp
        <span class="hub-badge {{ $generated === $total ? 'hub-badge-fresh' : ($generated > 0 ? 'hub-badge-stale' : 'hub-badge-none') }}">
            <i class="bi bi-check-circle"></i>
            {{ $generated }} / {{ $total }} insights generated for
            <strong>{{ ['today'=>'Today','week'=>'This Week','month'=>'This Month','6months'=>'Last 6 Months','year'=>'This Year'][$period] }}</strong>
        </span>
        <span style="color:var(--vs-text-muted)">
            <i class="bi bi-calendar3 me-1"></i>
            {{ now()->subDays($days)->format('d M Y') }} – {{ now()->format('d M Y') }}
        </span>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         INSIGHT CARDS GRID
         ══════════════════════════════════════════════════════════════════════ --}}
    <div class="hub-grid">

        @foreach($cards as $type => $card)
        @php
            $draft    = $insights[$type] ?? null;
            $sections = $parsed[$type]   ?? [];
            $isStale  = $draft && $draft->created_at->diffInHours(now()) >= 6;
            $hasDraft = $draft !== null;
            $isFull   = $type === 'school_health';
        @endphp

        <div class="hub-card {{ $isFull ? 'hub-card-full' : '' }}">

            {{-- Card header --}}
            <div class="hub-card-hdr">
                <div class="hub-card-title">
                    <div class="hub-card-icon"
                         style="background: {{ $card['color'] }}18; color: {{ $card['color'] }}">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </div>
                    <div>
                        <div style="color:var(--vs-text-primary)">{{ $card['title'] }}</div>
                        @if($isFull)
                            <div style="font-size:.72rem;font-weight:400;color:var(--vs-text-muted)">
                                Combines all modules · school-wide health snapshot
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Status badge --}}
                @if($hasDraft)
                    <span class="hub-badge {{ $isStale ? 'hub-badge-stale' : 'hub-badge-fresh' }}">
                        <i class="bi {{ $isStale ? 'bi-clock-history' : 'bi-check-circle' }}"></i>
                        {{ $isStale ? 'Stale · ' : '' }}{{ $draft->created_at->diffForHumans() }}
                    </span>
                @else
                    <span class="hub-badge hub-badge-none">
                        <i class="bi bi-dash-circle"></i> Not generated
                    </span>
                @endif
            </div>

            {{-- Content --}}
            @if($hasDraft && ! empty($sections))
                {{-- Sections --}}
                @if($isFull)
                    {{-- Full report — show all sections in a 2-col grid --}}
                    <div class="hub-sections" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1rem;">
                        @foreach($sections as $header => $body)
                            <div class="hub-section">
                                <div class="hub-section-title" style="color:{{ $card['color'] }}">
                                    {{ $header }}
                                </div>
                                <div class="hub-section-body">{{ $body ?: 'No data available.' }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    {{-- Individual cards — accordion-style collapsible --}}
                    @php $collapseId = 'collapse-' . $type; @endphp
                    <div class="hub-sections">
                        @foreach($sections as $i => [$header, $body])
                            @php [$header, $body] = [$header, $sections[$header] ?? '']; @endphp
                        @endforeach

                        @foreach($sections as $header => $body)
                            <div class="hub-section">
                                <div class="hub-section-title" style="color:{{ $card['color'] }}">
                                    {{ $header }}
                                </div>
                                <div class="hub-section-body">{{ $body ?: 'No data available.' }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Meta bar --}}
                <div class="hub-card-meta">
                    <i class="bi bi-robot" style="color:#818cf8"></i>
                    <span style="color:var(--vs-text-muted)">Generated {{ $draft->created_at->format('d M Y, H:i') }}</span>
                    @if($isStale)
                        <span class="hub-badge hub-badge-stale" style="font-size:.68rem;">
                            <i class="bi bi-exclamation-triangle"></i> Older than 6 hrs — consider refreshing
                        </span>
                    @endif
                </div>

            @else
                {{-- Empty state --}}
                <div class="hub-empty">
                    <div class="hub-empty-icon"><i class="bi {{ $card['icon'] }}"></i></div>
                    <div class="hub-empty-text">
                        No {{ strtolower($card['title']) }} generated yet for
                        <strong>{{ ['today'=>'today','week'=>'this week','month'=>'this month','6months'=>'the last 6 months','year'=>'this year'][$period] }}</strong>.
                        Click Generate below.
                    </div>
                </div>
            @endif

            {{-- Footer actions --}}
            <div class="hub-card-foot">
                <form method="POST" action="{{ route('admin.ai.insights-hub.generate') }}"
                      class="d-inline" onsubmit="shkHubSpinner(this)">
                    @csrf
                    <input type="hidden" name="type"   value="{{ $type }}">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <button type="submit" class="btn-gen">
                        <i class="bi bi-arrow-clockwise btn-gen-icon"></i>
                        <span class="hub-spinner" style="width:14px;height:14px;"></span>
                        <span class="btn-gen-lbl">{{ $hasDraft ? 'Refresh' : 'Generate' }}</span>
                    </button>
                </form>

                @if($hasDraft)
                    <form method="POST" action="{{ route('admin.ai.insights-hub.discard') }}"
                          class="d-inline"
                          onsubmit="return confirm('Clear this insight?')">
                        @csrf
                        <input type="hidden" name="type"   value="{{ $type }}">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <button type="submit" class="btn-discard">
                            <i class="bi bi-trash3 me-1"></i>Clear
                        </button>
                    </form>
                @endif

                {{-- Link to dedicated insight page if it exists --}}
                @php
                    $dedicatedRoute = [
                        'attendance'   => 'admin.attendance.ai-insight',
                        'fee'          => 'admin.fee.ai-insight',
                        'exam'         => 'admin.examination.ai-insight',
                        'risk'         => 'admin.ai.risk-analysis',
                        'school_health'=> null,
                    ][$type] ?? null;
                @endphp
                @if($dedicatedRoute)
                    <a href="{{ route($dedicatedRoute) }}"
                       class="ms-auto d-inline-flex align-items-center gap-1"
                       style="font-size:.75rem;color:var(--vs-text-muted);text-decoration:none;"
                       title="Open dedicated page">
                        <i class="bi bi-box-arrow-up-right"></i>
                        Full page
                    </a>
                @endif
            </div>

        </div>{{-- /.hub-card --}}
        @endforeach

    </div>{{-- /.hub-grid --}}

    {{-- ── How It Works info strip ─────────────────────────────────────────── --}}
    <div class="mt-4 rounded-3 p-4" style="background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.15);">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="d-flex gap-2 align-items-start">
                    <i class="bi bi-database mt-1" style="color:#818cf8;font-size:1.1rem;"></i>
                    <div>
                        <div class="fw-700 mb-1" style="font-size:.82rem;color:var(--vs-text-primary)">Real data</div>
                        <div style="font-size:.77rem;color:var(--vs-text-secondary);line-height:1.5">
                            Each report is generated from live school records — attendance logs, fee payments, exam marks, and more.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex gap-2 align-items-start">
                    <i class="bi bi-clock-history mt-1" style="color:#34d399;font-size:1.1rem;"></i>
                    <div>
                        <div class="fw-700 mb-1" style="font-size:.82rem;color:var(--vs-text-primary)">Cached 6 hours</div>
                        <div style="font-size:.77rem;color:var(--vs-text-secondary);line-height:1.5">
                            Reports are cached for 6 hours. A stale badge appears when data may have changed — click Refresh to update.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex gap-2 align-items-start">
                    <i class="bi bi-calendar-range mt-1" style="color:#f59e0b;font-size:1.1rem;"></i>
                    <div>
                        <div class="fw-700 mb-1" style="font-size:.82rem;color:var(--vs-text-primary)">Period-aware</div>
                        <div style="font-size:.77rem;color:var(--vs-text-secondary);line-height:1.5">
                            Each period tab generates a separate analysis. Switch between Today, Week, Month, 6 Months, or Year independently.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('script')
<script>
function shkHubSpinner(form) {
    var btn  = form.querySelector('.btn-gen');
    var icon = btn.querySelector('.btn-gen-icon');
    var spin = btn.querySelector('.hub-spinner');
    var lbl  = btn.querySelector('.btn-gen-lbl');
    if (btn) { btn.disabled = true; }
    if (icon) icon.style.display = 'none';
    if (spin) spin.style.display = 'block';
    if (lbl)  lbl.textContent    = 'Generating…';
}
</script>
@endsection
