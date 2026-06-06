@extends('tenant.sms.layouts.app')
@section('page-title', 'Builder Studio')

@section('style')
<style>
.builder-page { padding: 24px; }

/* ── Page header ── */
.builder-header {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 24px; gap: 16px; flex-wrap: wrap;
}
.builder-header-text h1 { font-size: 1.25rem; font-weight: 700; margin: 0 0 2px; color: var(--vs-text, #0f172a); }
.builder-header-text p  { font-size: .86rem; color: var(--vs-muted, #64748b); margin: 0; }
html.dark .builder-header-text h1 { color: #f1f5f9; }
html.dark .builder-header-text p  { color: #94a3b8; }

.builder-stats { display: flex; gap: 16px; }
.builder-stat {
    text-align: center; padding: 8px 16px;
    border: 1px solid var(--vs-border, #e2e8f0); border-radius: 8px;
    background: var(--vs-card-bg, #fff);
}
.builder-stat strong { display: block; font-size: 1.4rem; font-weight: 700; color: var(--vs-text, #0f172a); }
.builder-stat span   { font-size: .72rem; color: var(--vs-muted, #64748b); font-weight: 600; }
html.dark .builder-stat { background: #1e293b; border-color: #334155; }
html.dark .builder-stat strong { color: #f1f5f9; }

/* ── Section labels ── */
.builder-section { margin-bottom: 28px; }
.builder-section-title {
    font-size: .7rem; font-weight: 700; letter-spacing: .08em;
    text-transform: uppercase; color: var(--vs-muted, #64748b);
    margin-bottom: 12px; padding-bottom: 8px;
    border-bottom: 1px solid var(--vs-border, #e2e8f0);
}
html.dark .builder-section-title { border-color: #334155; color: #94a3b8; }

/* ── Builder grid ── */
.builder-grid {
    display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;
}
@media (max-width: 900px) { .builder-grid { grid-template-columns: 1fr; } }

/* ── Builder card ── */
.builder-card {
    border: 1px solid var(--vs-border, #e2e8f0);
    border-radius: 10px; padding: 16px;
    background: var(--vs-card-bg, #fff);
    display: flex; flex-direction: column; gap: 12px;
}
html.dark .builder-card { background: #1e293b; border-color: #334155; }
.builder-card:hover { border-color: #94a3b8; }

.builder-card-top { display: flex; align-items: flex-start; gap: 12px; }
.builder-card-icon {
    width: 40px; height: 40px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; flex-shrink: 0;
    background: #f1f5f9; color: #475569;
}
html.dark .builder-card-icon { background: #334155; color: #94a3b8; }

.builder-card-info h3 { font-size: .92rem; font-weight: 700; margin: 0 0 3px; color: var(--vs-text, #0f172a); }
.builder-card-info p  { font-size: .8rem; color: var(--vs-muted, #64748b); margin: 0; line-height: 1.5; }
html.dark .builder-card-info h3 { color: #f1f5f9; }
html.dark .builder-card-info p  { color: #94a3b8; }

.builder-card-actions { display: flex; flex-wrap: wrap; gap: 6px; }

/* Primary action — solid, not gradient */
.btn-builder-primary {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 14px; border-radius: 6px; font-size: .82rem; font-weight: 600;
    background: #0f172a; color: #fff; text-decoration: none;
    border: 1px solid #0f172a;
    transition: background .15s;
}
.btn-builder-primary:hover { background: #1e293b; }
html.dark .btn-builder-primary { background: #f1f5f9; color: #0f172a; border-color: #f1f5f9; }
html.dark .btn-builder-primary:hover { background: #e2e8f0; }

/* Secondary action — outline */
.btn-builder-sec {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 12px; border-radius: 6px; font-size: .8rem; font-weight: 500;
    border: 1px solid var(--vs-border, #e2e8f0);
    color: var(--vs-text, #374151); background: transparent; text-decoration: none;
}
.btn-builder-sec:hover { background: #f8fafc; color: #0f172a; }
html.dark .btn-builder-sec { border-color: #334155; color: #e2e8f0; }
html.dark .btn-builder-sec:hover { background: #334155; }

/* ── Locked card ── */
.builder-locked {
    border: 1px dashed var(--vs-border, #e2e8f0);
    border-radius: 10px; padding: 14px 16px;
    display: flex; align-items: center; gap: 12px;
    opacity: .6; background: transparent;
}
.builder-locked-icon {
    width: 36px; height: 36px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    background: #f1f5f9; color: #94a3b8; flex-shrink: 0;
}
.builder-locked h3 { font-size: .88rem; font-weight: 600; margin: 0 0 2px; color: var(--vs-text, #0f172a); }
.builder-locked p  { font-size: .76rem; color: var(--vs-muted, #64748b); margin: 0; }
</style>
@endsection

@section('content')
<div class="container-fluid builder-page">

    <div class="builder-header">
        <div class="builder-header-text">
            <h1><i class="bi bi-tools me-2 text-secondary"></i>Builder Studio</h1>
            <p>Create and manage reusable structures: forms, timetables, report cards, workflows, and more.</p>
        </div>
        <div class="builder-stats">
            <div class="builder-stat">
                <strong>{{ $availableBuilders->count() }}</strong>
                <span>Available</span>
            </div>
            @if($lockedBuilders->isNotEmpty())
            <div class="builder-stat">
                <strong>{{ $lockedBuilders->count() }}</strong>
                <span>Locked</span>
            </div>
            @endif
        </div>
    </div>

    <x-alert />

    @forelse($groups as $group => $items)
    <div class="builder-section">
        <div class="builder-section-title">{{ $group }}</div>
        <div class="builder-grid">
            @foreach($items as $builder)
            <div class="builder-card">
                <div class="builder-card-top">
                    <div class="builder-card-icon">
                        <i class="bi {{ $builder['icon'] }}"></i>
                    </div>
                    <div class="builder-card-info">
                        <h3>{{ $builder['title'] }}</h3>
                        <p>{{ $builder['description'] }}</p>
                    </div>
                </div>
                <div class="builder-card-actions">
                    <a href="{{ $builder['url'] }}" class="btn-builder-primary">
                        Open <i class="bi bi-arrow-right"></i>
                    </a>
                    @foreach($builder['actions'] as $action)
                    <a href="{{ $action['url'] }}" class="btn-builder-sec">
                        {{ $action['label'] }}
                    </a>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @empty
    <div class="text-center py-5 text-muted">
        <i class="bi bi-tools fs-2 d-block mb-2"></i>
        No builders are available for your current plan or role.
    </div>
    @endforelse

    @if($lockedBuilders->isNotEmpty())
    <div class="builder-section">
        <div class="builder-section-title">Locked — upgrade to unlock</div>
        <div class="builder-grid">
            @foreach($lockedBuilders as $builder)
            <div class="builder-locked">
                <div class="builder-locked-icon"><i class="bi bi-lock-fill"></i></div>
                <div>
                    <h3>{{ $builder['title'] }}</h3>
                    <p>{{ $builder['locked_reason'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
