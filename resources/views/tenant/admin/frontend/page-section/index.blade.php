@extends('tenant.sms.layouts.app')

@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .builder { display:grid; grid-template-columns:280px 1fr; min-height:calc(100vh - 70px); }
    .builder-sidebar { background:var(--fe-card); border-right:1px solid var(--fe-border); padding:14px 0; }
    .builder-page { align-items:center; color:var(--fe-text); display:flex; gap:12px; padding:12px 18px; text-decoration:none; transition:background .15s,color .15s; }
    .builder-page:hover, .builder-page.active { background:var(--fe-primary-s); color:var(--fe-primary); }
    .builder-dot { align-items:center; border:2px solid currentColor; border-radius:999px; display:flex; height:14px; justify-content:center; width:14px; }
    .builder-main { padding:22px; }
    .builder-top { align-items:center; display:flex; justify-content:space-between; gap:14px; margin-bottom:18px; }
    .builder-kicker { color:var(--fe-text-d); font-size:13px; margin-bottom:2px; }
    .builder-title { color:var(--fe-text); font-size:22px; font-weight:800; margin:0; }
    .builder-live { color:var(--fe-text-m); margin-top:4px; }
    .section-list { display:grid; gap:14px; }
    .section-card { align-items:center; background:var(--fe-card); border:1px solid var(--fe-border); border-radius:8px; box-shadow:var(--fe-shadow-s); display:grid; gap:16px; grid-template-columns:26px 96px 1fr auto; padding:18px; }
    .section-drag { color:var(--fe-text-d); font-size:20px; letter-spacing:2px; }
    .section-thumb { align-items:center; background:var(--fe-input-bg); border-radius:8px; color:var(--fe-text-d); display:flex; height:74px; justify-content:center; overflow:hidden; width:96px; }
    .section-thumb img { height:100%; object-fit:cover; width:100%; }
    .section-name { color:var(--fe-text); font-size:17px; font-weight:800; }
    .section-badges { display:flex; flex-wrap:wrap; gap:8px; margin-top:7px; }
    .builder-badge { background:#eef2f7; border-radius:6px; color:#64748b; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:12px; padding:4px 8px; }
    .builder-badge.ok { background:#d1fae5; color:#047857; font-family:inherit; font-weight:700; }
    .builder-badge.off { background:#fee2e2; color:#991b1b; font-family:inherit; font-weight:700; }
    .section-actions { display:flex; gap:12px; }
    .section-actions a, .section-actions button { background:none; border:0; color:#8aa0bd; cursor:pointer; font-size:17px; padding:4px; }
    .section-actions .view { color:#10b981; }
    .add-panel { background:var(--fe-card); border:1px solid var(--fe-border); border-radius:8px; box-shadow:var(--fe-shadow-s); margin-top:18px; padding:18px; }
    .add-grid { display:grid; gap:12px; grid-template-columns:repeat(2,minmax(0,1fr)); }
    .json-area { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; min-height:120px; }
    @media(max-width:900px){ .builder{grid-template-columns:1fr}.builder-sidebar{border-right:0;border-bottom:1px solid var(--fe-border)}.section-card{grid-template-columns:1fr}.add-grid{grid-template-columns:1fr} }
</style>
@endsection

@section('page-title', 'Website Page')
@section('title', 'Page Builder')

@section('content')
<div class="builder">
    <aside class="builder-sidebar">
        @foreach($pages as $builderPage)
            <a href="{{ route('admin.frontend.page-section.index', $builderPage->slug) }}"
               class="builder-page {{ $page->slug === $builderPage->slug ? 'active' : '' }}">
                @if($builderPage->slug === 'home')
                    <i class="bi bi-house-fill" style="font-size:13px;"></i>
                @else
                    <span class="builder-dot"></span>
                @endif
                <span>{{ $builderPage->title }}</span>
            </a>
        @endforeach
    </aside>

    <main class="builder-main">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

        <div class="builder-top">
            <div>
                <div class="builder-kicker">Dynamic Page Content</div>
                <h2 class="builder-title">{{ $page->title }}</h2>
                <div class="builder-live">Changes appear live on <strong style="color:var(--fe-warning);">/{{ $page->slug === 'home' ? '' : $page->slug }}</strong></div>
                @php $psTemplate = tenant('website_template') ?: 'template_1'; @endphp
                <div style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:11px;font-weight:700;padding:5px 11px;border-radius:20px;
                            background:{{ $psTemplate === 'template_2' ? 'rgba(34,211,238,.12)' : 'rgba(200,146,42,.14)' }};
                            color:{{ $psTemplate === 'template_2' ? '#22d3ee' : 'var(--fe-warning)' }};">
                    <i class="bi {{ $psTemplate === 'template_2' ? 'bi-stars' : 'bi-mortarboard-fill' }}"></i>
                    {{ $psTemplate === 'template_2' ? 'Template 2 — Aurora' : 'Template 1 — Editorial' }} · sections render in this style
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="{{ route('admin.frontend.heroes.edit', $hero) }}" class="btn btn-outline"><i class="bi bi-badge-hd"></i> Edit Hero</a>
                <button type="button" class="btn btn-primary" onclick="document.getElementById('addSection').scrollIntoView({behavior:'smooth'})"><i class="bi bi-plus-lg"></i> Add Section</button>
            </div>
        </div>

        <div class="section-list">
            @forelse($page->blocks as $block)
                <div class="section-card">
                    <div class="section-drag">⠿</div>
                    <div class="section-thumb">
                        @if($block->image_url)
                            <img src="{{ $block->image_url }}" alt="">
                        @else
                            <i class="bi bi-image" style="font-size:26px;"></i>
                        @endif
                    </div>
                    <div>
                        <div class="section-name">{{ $block->title ?: '(No title)' }}
                            @if($block->subtitle)<span class="builder-badge" style="background:#d7a91f;color:white;font-family:inherit;">{{ Str::limit($block->subtitle, 32) }}</span>@endif
                        </div>
                        <div class="section-badges">
                            <span class="builder-badge">layout: {{ $block->type }}</span>
                            <span class="builder-badge {{ $block->is_visible ? 'ok' : 'off' }}">{{ $block->is_visible ? 'Published' : 'Hidden' }}</span>
                            <span class="builder-badge">order: {{ $block->display_order }}</span>
                        </div>
                    </div>
                    <div class="section-actions">
                        <a class="view" href="{{ ($page->slug === 'home' ? route('tenant.home') : route('page.show', $page->slug)) }}#section-{{ $block->id }}" target="_blank" title="Preview"><i class="bi bi-eye-fill"></i></a>
                        <a href="{{ route('admin.frontend.page-section.sections.edit', [$page->slug, $block]) }}" title="Edit"><i class="bi bi-pencil-square"></i></a>
                        <form method="POST" action="{{ route('admin.frontend.page-section.sections.destroy', [$page->slug, $block]) }}" onsubmit="return confirm('Delete this section?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Delete"><i class="bi bi-trash3-fill"></i></button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="section-card" style="grid-template-columns:1fr;text-align:center;color:var(--fe-text-m);">
                    No sections yet. Add the first section for {{ $page->title }}.
                </div>
            @endforelse
        </div>

        <section class="add-panel" id="addSection">
            <h3 class="builder-title" style="font-size:18px;margin-bottom:14px;">Add New Section</h3>
            <form method="POST" action="{{ route('admin.frontend.page-section.sections.store', $page->slug) }}" enctype="multipart/form-data" class="js-homepage-form">
                @csrf
                @include('tenant.admin.frontend.page-section.partials.section-form', [
                    'block' => null,
                    'layouts' => $layouts,
                    'layoutGuides' => $layoutGuides,
                    'layoutExamples' => $layoutExamples,
                    'brandColors' => $brandColors,
                    'extraJson' => "{\n    \"items\": []\n}",
                    'settingsJson' => json_encode(['background' => 'white', 'accent' => $brandColors['accent']], JSON_PRETTY_PRINT),
                    'submitLabel' => 'Add Section',
                ])
            </form>
        </section>

        <div style="text-align:center;margin:28px 0 8px;">
            <a href="{{ $page->slug === 'home' ? route('tenant.home') : route('page.show', $page->slug) }}" target="_blank" class="btn btn-outline"><i class="bi bi-box-arrow-up-right"></i> Preview {{ $page->title }} page</a>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/homepage-builder.js') }}"></script>
@endpush
