@extends('central.superadmin.layouts.app')
@section('heading', 'Landing Page CMS')
@section('subheading', 'Edit the public Shikshara website without touching code')
@section('content')
<style>
.lp-card{background:#262723;border:1px solid rgba(241,239,232,.10);border-radius:12px;padding:20px}.lp-input,.lp-select,.lp-text{width:100%;background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8;border-radius:8px;padding:10px 12px}.lp-text{min-height:90px}.lp-label{display:block;font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.12em;color:#A7A59D;margin-bottom:7px}.lp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.lp-list{display:grid;gap:14px}.lp-actions{display:flex;gap:8px;flex-wrap:wrap}.lp-btn{padding:9px 14px;border-radius:8px;font-size:12px;font-weight:700}.lp-save{background:#1D9E75;color:#F1EFE8}.lp-danger{background:rgba(248,113,113,.12);color:#f87171}.lp-muted{background:rgba(230,241,251,.08);color:#E6F1FB}.lp-handle{cursor:grab;color:#A7A59D;font-family:monospace}.lp-help{font-size:12px;color:#A7A59D;line-height:1.6}.lp-badge{font-size:10px;padding:4px 8px;border-radius:999px;background:rgba(24,95,165,.18);color:#E6F1FB}
</style>
@if(session('success'))<div class="mb-4 p-3 rounded-xl" style="background:rgba(29,158,117,.12);color:#1D9E75">{{ session('success') }}</div>@endif
<div class="grid gap-5">
    <section class="lp-card">
        <h2 class="text-lg font-semibold mb-4">Brand & SEO</h2>
        <form method="POST" action="{{ route('superadmin.landing.brand') }}" class="lp-grid">@csrf
            @foreach([
                ['landing_brand_name','Brand Name','Shikshara'],['landing_brand_accent','Accent Text','ra'],['landing_topbar_text','Top Bar Text','Shikshara — Where schools find their flow.'],['landing_sales_label','Sales Link Label','Contact Sales'],['landing_sales_url','Sales Link URL','#'],['landing_meta_title','Meta Title','Shikshara — The Complete School Management Platform'],
            ] as [$key,$label,$ph])
            <div><label class="lp-label">{{ $label }}</label><input class="lp-input" name="{{ $key }}" value="{{ old($key,$settings[$key] ?? $ph) }}"></div>
            @endforeach
            <div style="grid-column:1/-1"><label class="lp-label">Meta Description</label><textarea class="lp-text" name="landing_meta_description">{{ old('landing_meta_description',$settings['landing_meta_description'] ?? "Shikshara is a structured, trustworthy school management SaaS for modern schools.") }}</textarea></div>
            <div style="grid-column:1/-1"><button class="lp-btn lp-save">Save Brand Settings</button></div>
        </form>
    </section>

    <section class="lp-card">
        <div class="flex justify-between items-center gap-3 mb-4"><div><h2 class="text-lg font-semibold">Sections</h2><p class="lp-help">Drag order later via the numbered fields, or restore defaults if the page needs a clean reset.</p></div><form method="POST" action="{{ route('superadmin.landing.seed') }}">@csrf<button class="lp-btn lp-muted" onclick="return confirm('Restore the default landing content?')">Restore Defaults</button></form></div>
        <div id="landingSections" class="lp-list">
            @foreach($sections as $section)
            <article class="lp-card" data-id="{{ $section->id }}">
                <form method="POST" action="{{ route('superadmin.landing.update',$section) }}">@csrf @method('PUT')
                    <div class="flex justify-between gap-3 mb-4"><div class="flex items-center gap-3"><span class="lp-handle">↕</span><strong>{{ $section->title ?: $section->key }}</strong><span class="lp-badge">{{ $section->type }}</span></div><label class="text-xs"><input type="checkbox" name="is_visible" value="1" @checked($section->is_visible)> Visible</label></div>
                    <div class="lp-grid">
                        <div><label class="lp-label">Key</label><input class="lp-input" name="key" value="{{ $section->key }}"></div>
                        <div><label class="lp-label">Type</label><select class="lp-select" name="type">@foreach(['hero','stats','features','steps','modules','pricing','demo','register','footer'] as $type)<option @selected($section->type===$type)>{{ $type }}</option>@endforeach</select></div>
                        <div><label class="lp-label">Eyebrow</label><input class="lp-input" name="eyebrow" value="{{ $section->eyebrow }}"></div>
                        <div><label class="lp-label">Title</label><input class="lp-input" name="title" value="{{ $section->title }}"></div>
                        <div style="grid-column:1/-1"><label class="lp-label">Subtitle</label><textarea class="lp-text" name="subtitle">{{ $section->subtitle }}</textarea></div>
                        <div style="grid-column:1/-1"><label class="lp-label">Content</label><textarea class="lp-text" name="content">{{ $section->content }}</textarea></div>
                        <div><label class="lp-label">Items JSON</label><textarea class="lp-text" name="items_json">{{ json_encode($section->items, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</textarea></div>
                        <div><label class="lp-label">Settings JSON</label><textarea class="lp-text" name="settings_json">{{ json_encode($section->settings, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</textarea></div>
                    </div>
                    <div class="lp-actions mt-4"><button class="lp-btn lp-save">Save Section</button></div>
                </form>
                <form method="POST" action="{{ route('superadmin.landing.destroy',$section) }}" class="mt-2">@csrf @method('DELETE')<button class="lp-btn lp-danger" onclick="return confirm('Delete this section?')">Delete</button></form>
            </article>
            @endforeach
        </div>
    </section>

    <section class="lp-card">
        <h2 class="text-lg font-semibold mb-4">Add Section</h2>
        <form method="POST" action="{{ route('superadmin.landing.store') }}" class="lp-grid">@csrf
            <div><label class="lp-label">Key</label><input class="lp-input" name="key" placeholder="custom-section"></div>
            <div><label class="lp-label">Type</label><select class="lp-select" name="type">@foreach(['hero','stats','features','steps','modules','pricing','demo','register','footer'] as $type)<option>{{ $type }}</option>@endforeach</select></div>
            <div><label class="lp-label">Eyebrow</label><input class="lp-input" name="eyebrow"></div>
            <div><label class="lp-label">Title</label><input class="lp-input" name="title"></div>
            <div style="grid-column:1/-1"><label class="lp-label">Subtitle</label><textarea class="lp-text" name="subtitle"></textarea></div>
            <div><label class="lp-label">Items JSON</label><textarea class="lp-text" name="items_json">[]</textarea></div>
            <div><label class="lp-label">Settings JSON</label><textarea class="lp-text" name="settings_json">{}</textarea></div>
            <div style="grid-column:1/-1"><label><input type="checkbox" name="is_visible" value="1" checked> Visible</label></div>
            <div style="grid-column:1/-1"><button class="lp-btn lp-save">Create Section</button></div>
        </form>
    </section>
</div>
@endsection
