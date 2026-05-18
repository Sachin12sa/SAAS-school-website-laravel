@extends('tenant.sms.layouts.app')

@section('page-title', 'Reports Center')

@section('style')
<style>
    .reports-center {
        --rc-card: rgba(255,255,255,.72);
        --rc-soft: rgba(255,255,255,.42);
        --rc-border: rgba(15,23,42,.10);
        --rc-text: #0f172a;
        --rc-muted: #64748b;
        min-height: calc(100vh - 60px);
        padding: 24px;
    }
    html.dark .reports-center {
        --rc-card: rgba(15,23,42,.74);
        --rc-soft: rgba(255,255,255,.06);
        --rc-border: rgba(255,255,255,.12);
        --rc-text: #f8fafc;
        --rc-muted: rgba(226,232,240,.68);
    }
    .rc-hero,.rc-card,.rc-locked {
        background: var(--rc-card);
        border: 1px solid var(--rc-border);
        box-shadow: var(--vs-glass-shadow);
        backdrop-filter: blur(22px) saturate(180%);
        -webkit-backdrop-filter: blur(22px) saturate(180%);
    }
    .rc-hero {
        border-radius: 22px;
        padding: 24px;
        display: grid;
        grid-template-columns: minmax(0,1fr) auto;
        gap: 18px;
        align-items: center;
        margin-bottom: 18px;
        background:
            radial-gradient(circle at top right, rgba(14,165,233,.18), transparent 28%),
            radial-gradient(circle at bottom left, rgba(16,185,129,.16), transparent 26%),
            var(--rc-card);
    }
    .rc-kicker { color:#0ea5e9; font-weight:800; letter-spacing:.12em; text-transform:uppercase; font-size:.74rem; }
    .rc-hero h1 { color:var(--rc-text); margin:6px 0 4px; font-size:clamp(1.5rem,2vw,2.15rem); font-weight:850; }
    .rc-hero p { color:var(--rc-muted); margin:0; max-width:720px; }
    .rc-count { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; min-width:250px; }
    .rc-pill { border-radius:16px; padding:14px; background:var(--rc-soft); border:1px solid var(--rc-border); }
    .rc-pill strong { display:block; color:var(--rc-text); font-size:1.4rem; }
    .rc-pill span { color:var(--rc-muted); font-weight:700; font-size:.78rem; }
    .rc-toolbar { display:flex; gap:12px; align-items:center; justify-content:space-between; margin-bottom:18px; }
    .rc-search { flex:1; max-width:520px; position:relative; }
    .rc-search i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--rc-muted); }
    .rc-search input { width:100%; min-height:48px; border-radius:16px; border:1px solid var(--rc-border); background:var(--rc-card); color:var(--rc-text); padding:0 16px 0 42px; }
    .rc-coverage { display:flex; flex-wrap:wrap; gap:10px; }
    .rc-chip { border-radius:999px; padding:9px 12px; background:var(--rc-soft); border:1px solid var(--rc-border); color:var(--rc-text); font-size:.82rem; font-weight:750; }
    .rc-section { margin-top:18px; }
    .rc-section h2 { color:var(--rc-text); font-size:1rem; font-weight:850; margin:0 0 12px; }
    .rc-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; }
    .rc-card { border-radius:18px; padding:18px; text-decoration:none; display:grid; gap:14px; transition:transform .16s ease,border-color .16s ease; }
    .rc-card:hover { transform:translateY(-2px); border-color:rgba(14,165,233,.34); }
    .rc-top { display:flex; gap:12px; align-items:flex-start; }
    .rc-icon { width:44px; height:44px; border-radius:14px; display:grid; place-items:center; flex:0 0 44px; }
    .tone-blue .rc-icon{color:#2563eb;background:#dbeafe}.tone-teal .rc-icon{color:#0f766e;background:#ccfbf1}.tone-cyan .rc-icon{color:#0891b2;background:#cffafe}.tone-violet .rc-icon{color:#7c3aed;background:#ede9fe}.tone-indigo .rc-icon{color:#4f46e5;background:#e0e7ff}.tone-amber .rc-icon{color:#d97706;background:#fef3c7}.tone-green .rc-icon{color:#16a34a;background:#dcfce7}.tone-rose .rc-icon{color:#e11d48;background:#ffe4e6}.tone-sky .rc-icon{color:#0284c7;background:#e0f2fe}.tone-purple .rc-icon{color:#9333ea;background:#f3e8ff}
    .rc-card h3 { color:var(--rc-text); margin:0; font-size:1rem; font-weight:800; }
    .rc-card p { color:var(--rc-muted); margin:5px 0 0; font-size:.88rem; line-height:1.55; }
    .rc-open { display:flex; justify-content:space-between; align-items:center; color:#0ea5e9; font-weight:800; font-size:.82rem; }
    .rc-locked { border-radius:18px; padding:18px; display:flex; gap:12px; align-items:flex-start; opacity:.74; }
    .rc-locked h3 { color:var(--rc-text); margin:0; font-size:.95rem; }
    .rc-locked p { color:var(--rc-muted); margin:4px 0 0; font-size:.85rem; }
    .rc-empty { color:var(--rc-muted); padding:18px; border:1px dashed var(--rc-border); border-radius:18px; }
    @media(max-width:1100px){.rc-grid{grid-template-columns:repeat(2,1fr)}.rc-hero{grid-template-columns:1fr}.rc-count{min-width:0}}
    @media(max-width:767px){.reports-center{padding:16px}.rc-toolbar{flex-direction:column;align-items:stretch}.rc-grid{grid-template-columns:1fr}.rc-count{grid-template-columns:1fr}}
</style>
@endsection

@section('content')
<section class="reports-center">
    <div class="rc-hero">
        <div>
            <div class="rc-kicker">Reports Workspace</div>
            <h1>Reports Center</h1>
            <p>Every major report already in the system, gathered into one navigable surface instead of being hidden inside separate modules.</p>
        </div>
        <div class="rc-count">
            <div class="rc-pill"><strong>{{ $availableReports->count() }}</strong><span>Ready reports</span></div>
            <div class="rc-pill"><strong>{{ $lockedReports->count() }}</strong><span>Locked by plan / access</span></div>
        </div>
    </div>

    <div class="rc-toolbar">
        <label class="rc-search">
            <i class="bi bi-search"></i>
            <input id="reportSearch" type="search" placeholder="Search reports by name or purpose...">
        </label>
        <div class="rc-coverage">
            @foreach($coverage as $area)
                <span class="rc-chip"><i class="bi {{ $area['icon'] }} me-1"></i>{{ $area['label'] }} {{ $area['available'] }}/{{ $area['count'] }}</span>
            @endforeach
        </div>
    </div>

    @forelse($groups as $group => $items)
        <div class="rc-section report-group">
            <h2>{{ $group }}</h2>
            <div class="rc-grid">
                @foreach($items as $report)
                    <a class="rc-card tone-{{ $report['tone'] }} report-card" href="{{ $report['url'] }}" data-search="{{ Str::lower($report['title'].' '.$report['description'].' '.$group) }}">
                        <div class="rc-top">
                            <span class="rc-icon"><i class="bi {{ $report['icon'] }}"></i></span>
                            <div>
                                <h3>{{ $report['title'] }}</h3>
                                <p>{{ $report['description'] }}</p>
                            </div>
                        </div>
                        <div class="rc-open"><span>Open report</span><i class="bi bi-arrow-up-right"></i></div>
                    </a>
                @endforeach
            </div>
        </div>
    @empty
        <div class="rc-empty">No reports are currently available for this plan or role.</div>
    @endforelse

    @if($lockedReports->isNotEmpty())
        <div class="rc-section">
            <h2>Currently unavailable</h2>
            <div class="rc-grid">
                @foreach($lockedReports as $report)
                    <div class="rc-locked report-card" data-search="{{ Str::lower($report['title'].' '.$report['description'].' '.$report['group']) }}">
                        <span class="rc-icon"><i class="bi bi-lock-fill"></i></span>
                        <div>
                            <h3>{{ $report['title'] }}</h3>
                            <p>{{ $report['locked_reason'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.getElementById('reportSearch')?.addEventListener('input', function () {
    const query = this.value.trim().toLowerCase();
    document.querySelectorAll('.report-card').forEach(card => {
        card.style.display = card.dataset.search.includes(query) ? '' : 'none';
    });
    document.querySelectorAll('.report-group').forEach(group => {
        group.style.display = group.querySelector('.report-card:not([style*="display: none"])') ? '' : 'none';
    });
});
</script>
@endpush
