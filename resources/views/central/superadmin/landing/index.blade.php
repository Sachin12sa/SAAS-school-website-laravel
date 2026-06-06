@extends('central.superadmin.layouts.app')
@section('heading', 'Landing Page CMS')
@section('subheading', 'Edit the public Shikshara website without touching code')
@section('content')
@php
    $landingTheme = \App\Support\LandingTheme::fromSettings($settings);
@endphp
<style>
.lp-card{background:#262723;border:1px solid rgba(241,239,232,.10);border-radius:12px;padding:20px}.lp-input,.lp-select,.lp-text{width:100%;background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8;border-radius:8px;padding:10px 12px}.lp-text{min-height:90px;font-family:'JetBrains Mono',monospace;font-size:12px}.lp-label{display:block;font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.12em;color:#A7A59D;margin-bottom:7px}.lp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.lp-list{display:grid;gap:14px}.lp-actions{display:flex;gap:8px;flex-wrap:wrap}.lp-btn{padding:9px 14px;border-radius:8px;font-size:12px;font-weight:700}.lp-save{background:#1D9E75;color:#F1EFE8}.lp-danger{background:rgba(248,113,113,.12);color:#f87171}.lp-muted{background:rgba(230,241,251,.08);color:#E6F1FB}.lp-help{font-size:12px;color:#A7A59D;line-height:1.6}.lp-badge{font-size:10px;padding:4px 8px;border-radius:999px;background:rgba(24,95,165,.18);color:#E6F1FB}.lp-section{padding:0;overflow:hidden;scroll-margin-top:110px}.lp-section-head{display:grid;grid-template-columns:44px 1fr auto;gap:14px;align-items:center;padding:16px 18px;border-bottom:1px solid rgba(241,239,232,.08);background:rgba(255,255,255,.02)}.lp-order{width:34px;height:34px;border-radius:8px;background:#1D1D1B;border:1px solid rgba(241,239,232,.10);display:flex;align-items:center;justify-content:center;color:#A7A59D;font-weight:800}.lp-section-body{padding:18px}.lp-color-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}.lp-color{height:40px;padding:4px;background:#1D1D1B;border:1px solid rgba(241,239,232,.14);border-radius:8px}.lp-preview{height:92px;border-radius:10px;border:1px solid rgba(241,239,232,.10);padding:16px;background:var(--bg);color:var(--text)}.lp-preview strong{color:var(--primary)}.lp-preview span{color:var(--accent)}.lp-tabs{display:flex;gap:10px;overflow-x:auto;padding:10px;margin-bottom:16px;background:#1D1D1B;border:1px solid rgba(241,239,232,.10);border-radius:12px;position:sticky;top:74px;z-index:20}.lp-tab{display:flex;align-items:center;gap:10px;white-space:nowrap;padding:10px 13px;border-radius:8px;color:#E6F1FB;text-decoration:none;background:rgba(255,255,255,.035);border:1px solid rgba(255,255,255,.06)}.lp-tab:hover{background:rgba(230,241,251,.10)}.lp-tab small{color:#A7A59D}.lp-plan-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.lp-plan-option{display:block;border:1px solid rgba(241,239,232,.12);border-radius:10px;padding:12px;background:#1D1D1B}.lp-plan-option input{margin-right:8px}.lp-plan-price{display:block;font-size:12px;color:#A7A59D;margin-top:4px}.lp-toggle{display:flex;align-items:center;gap:8px;padding:12px;border:1px solid rgba(241,239,232,.12);border-radius:10px;background:#1D1D1B}@media(max-width:1000px){.lp-grid,.lp-color-grid,.lp-plan-grid{grid-template-columns:1fr}.lp-tabs{position:static}}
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
            <div style="grid-column:1/-1">
                <label class="lp-label">Global Landing Palette</label>
                <p class="lp-help mb-3">This palette drives the public landing page, feature pages, modules, pricing, and contact pages. Section colors below can still override it for one section.</p>
                <div class="lp-color-grid">
                    @foreach([
                        'page_bg' => 'Page BG',
                        'surface' => 'Cards',
                        'text' => 'Text',
                        'muted' => 'Muted',
                        'primary' => 'Primary',
                        'primary_dark' => 'Dark Primary',
                        'accent' => 'Accent',
                        'accent_soft' => 'Soft Accent',
                        'border' => 'Border',
                        'info' => 'Info',
                        'success' => 'Success',
                        'danger' => 'Danger',
                    ] as $key => $label)
                        <div>
                            <label class="lp-label">{{ $label }}</label>
                            <input class="lp-color" type="color" name="landing_color_{{ $key }}" value="{{ old('landing_color_'.$key, $settings['landing_color_'.$key] ?? $landingTheme[$key]) }}">
                        </div>
                    @endforeach
                </div>
            </div>
            <div style="grid-column:1/-1"><button class="lp-btn lp-save">Save Brand Settings</button></div>
        </form>
    </section>

    <section class="lp-card">
        <div class="flex justify-between items-center gap-3 mb-4"><div><h2 class="text-lg font-semibold">Landing Sections</h2><p class="lp-help">Each public landing section is editable separately. Colors save into that section's settings and render live on the public page.</p></div><form method="POST" action="{{ route('superadmin.landing.seed') }}">@csrf<button class="lp-btn lp-muted" onclick="return confirm('Restore the default landing content?')">Restore Defaults</button></form></div>
        <nav class="lp-tabs lp-card">
            @foreach($sections as $section)
                <a class="lp-tab" href="#section-{{ $section->id }}"><span>{{ $section->title ?: $section->key }}</span><small>{{ $section->type }}</small></a>
            @endforeach
        </nav>
        <div id="landingSections" class="lp-list">
            @foreach($sections as $section)
            @php
                $colors = $section->settings['colors'] ?? [];
                $defaults = [
                    'background' => in_array($section->type, ['stats','footer'], true) ? $landingTheme['primary_dark'] : ($section->type === 'register' ? $landingTheme['accent_soft'] : $landingTheme['page_bg']),
                    'surface' => $landingTheme['surface'],
                    'text' => in_array($section->type, ['stats','footer'], true) ? '#FFFFFF' : $landingTheme['text'],
                    'muted' => in_array($section->type, ['stats','footer'], true) ? '#C8D4CB' : $landingTheme['muted'],
                    'accent' => $landingTheme['accent'],
                    'primary' => $landingTheme['primary'],
                ];
                $palette = array_merge($defaults, $colors);
                $settingsForJson = $section->settings ?? [];
                $selectedPlanIds = collect($section->settings['plan_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
                $showPricingPrices = array_key_exists('show_prices', $section->settings ?? []) ? (bool) $section->settings['show_prices'] : true;
                unset($settingsForJson['colors'], $settingsForJson['plan_ids'], $settingsForJson['show_prices']);
            @endphp
            <article class="lp-card lp-section" id="section-{{ $section->id }}" data-id="{{ $section->id }}">
                <form method="POST" action="{{ route('superadmin.landing.update',$section) }}">@csrf @method('PUT')
                    <div class="lp-section-head">
                        <span class="lp-order">{{ $loop->iteration }}</span>
                        <div><div class="flex items-center gap-3"><strong>{{ $section->title ?: $section->key }}</strong><span class="lp-badge">{{ $section->type }}</span></div><p class="lp-help mb-0">Key: {{ $section->key }}</p></div>
                        <label class="text-xs"><input type="checkbox" name="is_visible" value="1" @checked($section->is_visible)> Visible</label>
                    </div>
                    <div class="lp-section-body">
                    <div class="lp-grid">
                        <div><label class="lp-label">Key</label><input class="lp-input" name="key" value="{{ $section->key }}"></div>
                        <div><label class="lp-label">Type</label><select class="lp-select" name="type">@foreach(['hero','stats','features','steps','modules','pricing','feature_details','plan_details','demo','register','footer'] as $type)<option @selected($section->type===$type)>{{ $type }}</option>@endforeach</select></div>
                        <div><label class="lp-label">Eyebrow</label><input class="lp-input" name="eyebrow" value="{{ $section->eyebrow }}"></div>
                        <div><label class="lp-label">Title</label><input class="lp-input" name="title" value="{{ $section->title }}"></div>
                        <div style="grid-column:1/-1"><label class="lp-label">Subtitle</label><textarea class="lp-text" name="subtitle">{{ $section->subtitle }}</textarea></div>
                        <div style="grid-column:1/-1"><label class="lp-label">Content</label><textarea class="lp-text" name="content">{{ $section->content }}</textarea></div>
                        <div><label class="lp-label">Items JSON</label><textarea class="lp-text" name="items_json">{{ json_encode($section->items, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</textarea></div>
                        <div><label class="lp-label">Settings JSON</label><textarea class="lp-text" name="settings_json">{{ json_encode($settingsForJson, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</textarea></div>
                        @if(in_array($section->type, ['pricing', 'plan_details'], true))
                        <div style="grid-column:1/-1">
                            <label class="lp-label">Pricing Plans From Actual Plan Table</label>
                            <div class="lp-plan-grid">
                                @foreach($plans as $plan)
                                <label class="lp-plan-option">
                                    <input type="checkbox" name="pricing_plan_ids[]" value="{{ $plan->id }}"
                                           @checked(empty($selectedPlanIds) || in_array($plan->id, $selectedPlanIds, true))>
                                    <strong>{{ $plan->name }}</strong>
                                    <span class="lp-plan-price">{{ $plan->currency ?? 'NPR' }} {{ number_format((float) $plan->price) }} / {{ $plan->interval ?? 'month' }}</span>
                                </label>
                                @endforeach
                            </div>
                            <label class="lp-toggle mt-3">
                                <input type="checkbox" name="pricing_show_prices" value="1" @checked($showPricingPrices)>
                                Show actual plan prices on landing page
                            </label>
                        </div>
                        @endif
                        <div style="grid-column:1/-1">
                            <label class="lp-label">Section Colors</label>
                            <div class="lp-color-grid">
                                @foreach(['background'=>'Background','surface'=>'Cards','text'=>'Text','muted'=>'Muted','accent'=>'Accent','primary'=>'Primary'] as $colorKey => $label)
                                    <div><label class="lp-label">{{ $label }}</label><input class="lp-color" type="color" name="colors[{{ $colorKey }}]" value="{{ $palette[$colorKey] }}"></div>
                                @endforeach
                            </div>
                        </div>
                        <div class="lp-preview" style="grid-column:1/-1;--bg:{{ $palette['background'] }};--surface:{{ $palette['surface'] }};--text:{{ $palette['text'] }};--muted:{{ $palette['muted'] }};--accent:{{ $palette['accent'] }};--primary:{{ $palette['primary'] }};">
                            <strong>{{ $section->title ?: 'Section title' }}</strong>
                            <p style="color:var(--muted);margin:4px 0 0;">{{ \Illuminate\Support\Str::limit($section->subtitle ?: 'Section preview colors appear here.', 120) }}</p>
                            <span>{{ $section->eyebrow ?: 'Accent label' }}</span>
                        </div>
                    </div>
                    <div class="lp-actions mt-4"><button class="lp-btn lp-save">Save Section</button></div>
                    </div>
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
            <div><label class="lp-label">Type</label><select class="lp-select" name="type">@foreach(['hero','stats','features','steps','modules','pricing','feature_details','plan_details','demo','register','footer'] as $type)<option>{{ $type }}</option>@endforeach</select></div>
            <div><label class="lp-label">Eyebrow</label><input class="lp-input" name="eyebrow"></div>
            <div><label class="lp-label">Title</label><input class="lp-input" name="title"></div>
            <div style="grid-column:1/-1"><label class="lp-label">Subtitle</label><textarea class="lp-text" name="subtitle"></textarea></div>
            <div><label class="lp-label">Items JSON</label><textarea class="lp-text" name="items_json">[]</textarea></div>
            <div><label class="lp-label">Settings JSON</label><textarea class="lp-text" name="settings_json">{}</textarea></div>
            <div style="grid-column:1/-1">
                <label class="lp-label">Section Colors</label>
                <div class="lp-color-grid">
                    @foreach(['background'=>$landingTheme['page_bg'],'surface'=>$landingTheme['surface'],'text'=>$landingTheme['text'],'muted'=>$landingTheme['muted'],'accent'=>$landingTheme['accent'],'primary'=>$landingTheme['primary']] as $colorKey => $value)
                        <div><label class="lp-label">{{ ucwords($colorKey) }}</label><input class="lp-color" type="color" name="colors[{{ $colorKey }}]" value="{{ $value }}"></div>
                    @endforeach
                </div>
            </div>
            <div style="grid-column:1/-1"><label><input type="checkbox" name="is_visible" value="1" checked> Visible</label></div>
            <div style="grid-column:1/-1"><button class="lp-btn lp-save">Create Section</button></div>
        </form>
    </section>
</div>
@endsection
