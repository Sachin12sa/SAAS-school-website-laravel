@extends('tenant.sms.layouts.app')
@section('page-title', 'Builder Studio')
@section('style')
<style>
.builder-studio{--bs-card:rgba(255,255,255,.72);--bs-soft:rgba(255,255,255,.42);--bs-border:rgba(15,23,42,.1);--bs-text:#0f172a;--bs-muted:#64748b;min-height:calc(100vh - 60px);padding:24px}
html.dark .builder-studio{--bs-card:rgba(15,23,42,.74);--bs-soft:rgba(255,255,255,.06);--bs-border:rgba(255,255,255,.12);--bs-text:#f8fafc;--bs-muted:rgba(226,232,240,.68)}
.bs-hero,.bs-card,.bs-locked,.bs-note{background:var(--bs-card);border:1px solid var(--bs-border);box-shadow:var(--vs-glass-shadow);backdrop-filter:blur(22px) saturate(180%);-webkit-backdrop-filter:blur(22px) saturate(180%)}
.bs-hero{border-radius:22px;padding:24px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:18px;align-items:center;margin-bottom:18px;background:radial-gradient(circle at top right,rgba(139,92,246,.18),transparent 30%),radial-gradient(circle at bottom left,rgba(236,72,153,.14),transparent 28%),var(--bs-card)}
.bs-kicker{color:#8b5cf6;font-weight:800;letter-spacing:.12em;text-transform:uppercase;font-size:.74rem}.bs-hero h1{color:var(--bs-text);margin:6px 0 4px;font-size:clamp(1.5rem,2vw,2.15rem);font-weight:850}.bs-hero p{color:var(--bs-muted);margin:0;max-width:720px}.bs-count{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;min-width:250px}.bs-pill{border-radius:16px;padding:14px;background:var(--bs-soft);border:1px solid var(--bs-border)}.bs-pill strong{display:block;color:var(--bs-text);font-size:1.4rem}.bs-pill span{color:var(--bs-muted);font-weight:700;font-size:.78rem}
.bs-note{border-radius:18px;padding:16px 18px;color:var(--bs-muted);margin-bottom:18px;display:flex;gap:12px;align-items:flex-start}.bs-note i{color:#8b5cf6;font-size:1.1rem}.bs-section{margin-top:18px}.bs-section h2{color:var(--bs-text);font-size:1rem;font-weight:850;margin:0 0 12px}.bs-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.bs-card{border-radius:18px;padding:18px;display:grid;gap:16px}.bs-top{display:flex;gap:12px;align-items:flex-start}.bs-icon{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;flex:0 0 48px}.tone-emerald .bs-icon{color:#059669;background:#d1fae5}.tone-rose .bs-icon{color:#e11d48;background:#ffe4e6}.tone-violet .bs-icon{color:#7c3aed;background:#ede9fe}.tone-sky .bs-icon{color:#0284c7;background:#e0f2fe}.bs-card h3{color:var(--bs-text);margin:0;font-size:1.04rem;font-weight:800}.bs-card p{color:var(--bs-muted);margin:5px 0 0;line-height:1.55}.bs-actions{display:flex;flex-wrap:wrap;gap:8px}.bs-action{min-height:38px;padding:0 12px;border-radius:999px;display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:var(--bs-text);background:var(--bs-soft);border:1px solid var(--bs-border);font-weight:750}.bs-action.primary{color:#fff;background:linear-gradient(135deg,#8b5cf6,#ec4899);border-color:transparent}.bs-locked{border-radius:18px;padding:18px;display:flex;gap:12px;opacity:.74}.bs-locked h3{color:var(--bs-text);margin:0}.bs-locked p{color:var(--bs-muted);margin:4px 0 0}
@media(max-width:900px){.bs-hero{grid-template-columns:1fr}.bs-count,.bs-grid{grid-template-columns:1fr}}
@media(max-width:767px){.builder-studio{padding:16px}}
</style>
@endsection
@section('content')
<section class="builder-studio">
<div class="bs-hero"><div><div class="bs-kicker">Creation Workspace</div><h1>Builder Studio</h1><p>Design the systems that shape the school experience: public website composition and academic output structures.</p></div><div class="bs-count"><div class="bs-pill"><strong>{{ $availableBuilders->count() }}</strong><span>Ready builders</span></div><div class="bs-pill"><strong>{{ $lockedBuilders->count() }}</strong><span>Locked builders</span></div></div></div>
<div class="bs-note"><i class="bi bi-compass-fill"></i><div><strong>Clear boundary:</strong> certificates and ID cards stay in Documents, where they belong. Builder Studio is now reserved for reusable structures schools actively design and evolve.</div></div>
@forelse($groups as $group => $items)
<div class="bs-section"><h2>{{ $group }}</h2><div class="bs-grid">
@foreach($items as $builder)
<article class="bs-card tone-{{ $builder['tone'] }}"><div class="bs-top"><span class="bs-icon"><i class="bi {{ $builder['icon'] }}"></i></span><div><h3>{{ $builder['title'] }}</h3><p>{{ $builder['description'] }}</p></div></div><div class="bs-actions"><a class="bs-action primary" href="{{ $builder['url'] }}">Open Builder <i class="bi bi-arrow-up-right"></i></a>@foreach($builder['actions'] as $action)<a class="bs-action" href="{{ $action['url'] }}">{{ $action['label'] }}</a>@endforeach</div></article>
@endforeach
</div></div>
@empty
<div class="bs-locked">No builders are currently available for this plan or role.</div>
@endforelse
@if($lockedBuilders->isNotEmpty())<div class="bs-section"><h2>Currently unavailable</h2><div class="bs-grid">@foreach($lockedBuilders as $builder)<div class="bs-locked"><span class="bs-icon"><i class="bi bi-lock-fill"></i></span><div><h3>{{ $builder['title'] }}</h3><p>{{ $builder['locked_reason'] }}</p></div></div>@endforeach</div></div>@endif
</section>
@endsection
