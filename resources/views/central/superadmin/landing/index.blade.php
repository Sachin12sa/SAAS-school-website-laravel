@extends('central.superadmin.layouts.app')
@section('heading', 'Landing Page CMS')
@section('subheading', 'Edit the public website section by section — no code')
@section('content')
@php
    $landingTheme = \App\Support\LandingTheme::fromSettings($settings);
    $typeIcon = [
        'hero' => 'bi-stars', 'stats' => 'bi-bar-chart-fill', 'features' => 'bi-grid-1x2-fill',
        'steps' => 'bi-list-ol', 'modules' => 'bi-boxes', 'pricing' => 'bi-tags-fill',
        'feature_details' => 'bi-card-list', 'plan_details' => 'bi-receipt', 'demo' => 'bi-play-circle-fill',
        'register' => 'bi-pencil-square', 'footer' => 'bi-layout-text-window-reverse',
        'ai' => 'bi-robot', 'docs' => 'bi-book-half',
    ];
    $allTypes = ['hero','stats','features','steps','modules','pricing','feature_details','plan_details','demo','register','footer','ai','docs'];
@endphp
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
/* ── base controls ── */
.lp-input,.lp-select,.lp-text{width:100%;background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8;border-radius:8px;padding:10px 12px;font-size:13px}
.lp-text{min-height:90px;font-family:'JetBrains Mono',monospace;font-size:12px}
.lp-label{display:block;font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.12em;color:#A7A59D;margin-bottom:7px}
.lp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.lp-help{font-size:12px;color:#A7A59D;line-height:1.6}
.lp-badge{font-size:9px;padding:3px 7px;border-radius:999px;background:rgba(24,95,165,.18);color:#E6F1FB;text-transform:uppercase;letter-spacing:.06em}
.lp-btn{padding:9px 15px;border-radius:8px;font-size:12px;font-weight:700;border:0;cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.lp-save{background:#1D9E75;color:#F1EFE8}.lp-save:hover{background:#188a66}
.lp-danger{background:rgba(248,113,113,.12);color:#f87171}.lp-danger:hover{background:rgba(248,113,113,.2)}
.lp-muted{background:rgba(230,241,251,.08);color:#E6F1FB}.lp-muted:hover{background:rgba(230,241,251,.14)}
.lp-color-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}
.lp-color{height:40px;padding:4px;background:#1D1D1B;border:1px solid rgba(241,239,232,.14);border-radius:8px;width:100%}
.lp-preview{height:96px;border-radius:10px;border:1px solid rgba(241,239,232,.10);padding:16px;background:var(--bg);color:var(--text)}
.lp-preview strong{color:var(--primary)}.lp-preview span{color:var(--accent)}
.lp-plan-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.lp-plan-option{display:block;border:1px solid rgba(241,239,232,.12);border-radius:10px;padding:12px;background:#1D1D1B;cursor:pointer}
.lp-plan-price{display:block;font-size:12px;color:#A7A59D;margin-top:4px}
.lp-toggle{display:flex;align-items:center;gap:8px;padding:12px;border:1px solid rgba(241,239,232,.12);border-radius:10px;background:#1D1D1B;cursor:pointer}

/* ── two-pane shell ── */
.lp-shell{display:grid;grid-template-columns:288px 1fr;gap:20px;align-items:start}
.lp-rail{position:sticky;top:74px;background:#262723;border:1px solid rgba(241,239,232,.10);border-radius:14px;padding:12px;display:flex;flex-direction:column;gap:3px;max-height:calc(100vh - 96px);overflow:auto}
.lp-rail-head{font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.14em;color:#A7A59D;display:flex;align-items:center;justify-content:space-between;padding:10px 10px 8px}
.lp-rail-head span{background:rgba(255,255,255,.06);border-radius:999px;padding:2px 8px}
.lp-nav{display:flex;align-items:center;gap:10px;width:100%;text-align:left;padding:11px 12px;border-radius:10px;background:transparent;border:1px solid transparent;color:#E6F1FB;cursor:pointer;transition:background .14s,border-color .14s;font:inherit}
.lp-nav:hover{background:rgba(255,255,255,.045)}
.lp-nav.active{background:rgba(29,158,117,.15);border-color:rgba(29,158,117,.4)}
.lp-nav .ico{width:30px;height:30px;border-radius:8px;background:#1D1D1B;display:grid;place-items:center;color:#A7A59D;flex-shrink:0;font-size:15px}
.lp-nav.active .ico{background:rgba(29,158,117,.25);color:#5fe3b0}
.lp-nav .meta{flex:1;min-width:0}
.lp-nav .ttl{display:block;font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#F1EFE8}
.lp-nav .sub{display:block;font-size:10px;color:#A7A59D;text-transform:uppercase;letter-spacing:.06em;margin-top:1px}
.lp-nav .dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.lp-dot-on{background:#1D9E75;box-shadow:0 0 0 3px rgba(29,158,117,.18)}
.lp-dot-off{background:#5b5b56}
.lp-handle{color:#5b5b56;cursor:grab;font-size:13px;flex-shrink:0}
.lp-rail-sep{height:1px;background:rgba(241,239,232,.08);margin:8px 4px}
.lp-nav.add{color:#5fe3b0}.lp-nav.add .ico{background:rgba(29,158,117,.16);color:#5fe3b0}

.lp-panel{display:none;animation:lpFade .25s ease}
.lp-panel.active{display:block}
@keyframes lpFade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.lp-pcard{background:#262723;border:1px solid rgba(241,239,232,.10);border-radius:14px;padding:22px}
.lp-phead{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid rgba(241,239,232,.08)}
.lp-phead .pt{display:flex;align-items:center;gap:12px}
.lp-phead .pic{width:40px;height:40px;border-radius:11px;background:rgba(29,158,117,.16);color:#5fe3b0;display:grid;place-items:center;font-size:19px}
.lp-phead h2{font-size:17px;font-weight:700;color:#F1EFE8;margin:0}
.lp-phead .pk{font-size:11px;color:#A7A59D;font-family:'JetBrains Mono',monospace}
.lp-sticky-actions{position:sticky;bottom:0;margin:18px -22px -22px;padding:14px 22px;background:linear-gradient(0deg,#262723 70%,transparent);display:flex;justify-content:space-between;align-items:center;gap:10px;border-top:1px solid rgba(241,239,232,.08)}
.lp-collapse-h{display:flex;align-items:center;gap:8px;font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.12em;color:#A7A59D;margin:20px 0 12px;cursor:default}
.lp-vis{display:inline-flex;align-items:center;gap:7px;font-size:12px;color:#E6F1FB;background:#1D1D1B;border:1px solid rgba(241,239,232,.12);padding:8px 12px;border-radius:9px;cursor:pointer}

@media(max-width:1000px){
    .lp-shell{grid-template-columns:1fr}
    .lp-rail{position:static;flex-direction:row;overflow-x:auto;max-height:none}
    .lp-rail-head,.lp-rail-sep{display:none}
    .lp-nav{flex-direction:column;min-width:120px;text-align:center}
    .lp-grid,.lp-color-grid,.lp-plan-grid{grid-template-columns:1fr}
}
</style>

@if(session('success'))<div class="mb-4 p-3 rounded-xl" style="background:rgba(29,158,117,.12);color:#1D9E75"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>@endif
@if($errors->any())<div class="mb-4 p-3 rounded-xl" style="background:rgba(248,113,113,.12);color:#f87171"><i class="bi bi-exclamation-triangle-fill"></i> {{ $errors->first() }}</div>@endif

<div class="flex items-center justify-between gap-3 mb-4">
    <p class="lp-help" style="margin:0">Pick a section on the left to edit it. Changes save per section and render live on the public site.</p>
    <div class="flex gap-2">
        <a href="{{ route('landing') }}" target="_blank" class="lp-btn lp-muted"><i class="bi bi-box-arrow-up-right"></i> View Live Site</a>
        <form method="POST" action="{{ route('superadmin.landing.seed') }}" onsubmit="return confirm('Restore the default landing content? Custom edits to default sections may be overwritten.')">@csrf<button class="lp-btn lp-muted"><i class="bi bi-arrow-counterclockwise"></i> Restore Defaults</button></form>
    </div>
</div>

<div class="lp-shell">
    {{-- ─── Left rail: section switcher ─── --}}
    <aside class="lp-rail">
        <button type="button" class="lp-nav" data-panel="brand">
            <span class="ico"><i class="bi bi-palette-fill"></i></span>
            <span class="meta"><span class="ttl">Brand &amp; SEO</span><span class="sub">Global theme</span></span>
        </button>
        <div class="lp-rail-sep"></div>
        <div class="lp-rail-head">Sections <span>{{ count($sections) }}</span></div>
        <div id="lpRail" style="display:flex;flex-direction:column;gap:3px">
            @foreach($sections as $section)
                <button type="button" class="lp-nav" data-panel="sec-{{ $section->id }}" data-id="{{ $section->id }}">
                    <span class="lp-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                    <span class="ico"><i class="bi {{ $typeIcon[$section->type] ?? 'bi-window' }}"></i></span>
                    <span class="meta"><span class="ttl">{{ $section->title ?: $section->key }}</span><span class="sub">{{ $section->type }}</span></span>
                    <span class="dot {{ $section->is_visible ? 'lp-dot-on' : 'lp-dot-off' }}" title="{{ $section->is_visible ? 'Visible' : 'Hidden' }}"></span>
                </button>
            @endforeach
        </div>
        <div class="lp-rail-sep"></div>
        <button type="button" class="lp-nav add" data-panel="add">
            <span class="ico"><i class="bi bi-plus-lg"></i></span>
            <span class="meta"><span class="ttl">Add Section</span><span class="sub">New block</span></span>
        </button>
    </aside>

    {{-- ─── Right: panels ─── --}}
    <div class="lp-panels">

        {{-- Brand & SEO panel --}}
        <div class="lp-panel" id="panel-brand">
            <form method="POST" action="{{ route('superadmin.landing.brand') }}" class="lp-pcard">@csrf
                <div class="lp-phead"><div class="pt"><span class="pic"><i class="bi bi-palette-fill"></i></span><div><h2>Brand &amp; SEO</h2><div class="pk">Applies to every public page</div></div></div></div>
                <div class="lp-grid">
                    @foreach([
                        ['landing_brand_name','Brand Name','Shikshara'],['landing_brand_accent','Accent Text','ra'],['landing_topbar_text','Top Bar Text','Shikshara — Where schools find their flow.'],['landing_sales_label','Sales Link Label','Contact Sales'],['landing_sales_url','Sales Link URL','#'],['landing_meta_title','Meta Title','Shikshara — The Complete School Management Platform'],
                    ] as [$key,$label,$ph])
                    <div><label class="lp-label">{{ $label }}</label><input class="lp-input" name="{{ $key }}" value="{{ old($key,$settings[$key] ?? $ph) }}"></div>
                    @endforeach
                    <div style="grid-column:1/-1"><label class="lp-label">Meta Description</label><textarea class="lp-text" name="landing_meta_description">{{ old('landing_meta_description',$settings['landing_meta_description'] ?? 'Shikshara is a structured, trustworthy school management SaaS for modern schools.') }}</textarea></div>
                </div>
                <div class="lp-collapse-h"><i class="bi bi-droplet-half"></i> Global Palette</div>
                <p class="lp-help mb-3">Drives the whole public site. Per-section colors below can override one section.</p>
                <div class="lp-color-grid">
                    @foreach(['page_bg'=>'Page BG','surface'=>'Cards','text'=>'Text','muted'=>'Muted','primary'=>'Primary','primary_dark'=>'Dark Primary','accent'=>'Accent','accent_soft'=>'Soft Accent','border'=>'Border','info'=>'Info','success'=>'Success','danger'=>'Danger'] as $key => $label)
                        <div><label class="lp-label">{{ $label }}</label><input class="lp-color" type="color" name="landing_color_{{ $key }}" value="{{ old('landing_color_'.$key, $settings['landing_color_'.$key] ?? $landingTheme[$key]) }}"></div>
                    @endforeach
                </div>
                <div class="lp-sticky-actions"><span class="lp-help">Saved globally</span><button class="lp-btn lp-save"><i class="bi bi-check-lg"></i> Save Brand Settings</button></div>
            </form>
        </div>

        {{-- Section panels --}}
        @foreach($sections as $section)
        @php
            $colors = $section->settings['colors'] ?? [];
            $defaults = [
                'background' => in_array($section->type, ['stats','footer'], true) ? $landingTheme['primary_dark'] : $landingTheme['page_bg'],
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
            $bcEnabled = (bool) ($section->settings['billing_cycles_enabled'] ?? false);
            $bcQOn  = (bool) ($section->settings['quarterly_enabled'] ?? false);
            $bcQPct = $section->settings['quarterly_discount'] ?? 10;
            $bcYOn  = (bool) ($section->settings['yearly_enabled'] ?? false);
            $bcYPct = $section->settings['yearly_discount'] ?? 20;
            unset($settingsForJson['colors'], $settingsForJson['plan_ids'], $settingsForJson['show_prices'],
                  $settingsForJson['billing_cycles_enabled'],
                  $settingsForJson['quarterly_enabled'], $settingsForJson['quarterly_discount'],
                  $settingsForJson['yearly_enabled'], $settingsForJson['yearly_discount']);
        @endphp
        <div class="lp-panel" id="panel-sec-{{ $section->id }}">
            <form method="POST" action="{{ route('superadmin.landing.update',$section) }}" class="lp-pcard">@csrf @method('PUT')
                <div class="lp-phead">
                    <div class="pt"><span class="pic"><i class="bi {{ $typeIcon[$section->type] ?? 'bi-window' }}"></i></span><div><h2>{{ $section->title ?: $section->key }}</h2><div class="pk">{{ $section->key }} · <span class="lp-badge">{{ $section->type }}</span></div></div></div>
                    <label class="lp-vis"><input type="checkbox" name="is_visible" value="1" @checked($section->is_visible)> <i class="bi bi-eye"></i> Visible on site</label>
                </div>
                <div class="lp-grid">
                    <div><label class="lp-label">Key</label><input class="lp-input" name="key" value="{{ $section->key }}"></div>
                    <div><label class="lp-label">Type</label><select class="lp-select" name="type">@foreach($allTypes as $type)<option @selected($section->type===$type)>{{ $type }}</option>@endforeach</select></div>
                    <div><label class="lp-label">Eyebrow</label><input class="lp-input" name="eyebrow" value="{{ $section->eyebrow }}"></div>
                    <div><label class="lp-label">Title</label><input class="lp-input" name="title" value="{{ $section->title }}"></div>
                    <div style="grid-column:1/-1"><label class="lp-label">Subtitle</label><textarea class="lp-text" style="min-height:70px" name="subtitle">{{ $section->subtitle }}</textarea></div>
                    <div style="grid-column:1/-1"><label class="lp-label">Content</label><textarea class="lp-text" style="min-height:70px" name="content">{{ $section->content }}</textarea></div>

                    @if(in_array($section->type, ['pricing', 'plan_details'], true))
                    <div style="grid-column:1/-1">
                        <label class="lp-label">Pricing Plans (from your live Plan table)</label>
                        <div class="lp-plan-grid">
                            @foreach($plans as $plan)
                            <label class="lp-plan-option">
                                <input type="checkbox" name="pricing_plan_ids[]" value="{{ $plan->id }}" @checked(empty($selectedPlanIds) || in_array($plan->id, $selectedPlanIds, true))>
                                <strong>{{ $plan->name }}</strong>
                                <span class="lp-plan-price">{{ $plan->currency ?? 'NPR' }} {{ number_format((float) $plan->price) }} / {{ $plan->interval ?? 'month' }}</span>
                            </label>
                            @endforeach
                        </div>
                        <label class="lp-toggle mt-3"><input type="checkbox" name="pricing_show_prices" value="1" @checked($showPricingPrices)> Show actual plan prices on the landing page</label>
                        <p class="lp-help mt-2">Tip: leave all plans checked to keep pricing fully dynamic — new plans appear automatically.</p>

                        @if($section->type === 'pricing')
                        <div class="mt-3" style="border-top:1px dashed rgba(0,0,0,.15);padding-top:14px;">
                            <label class="lp-label">Billing Cycles &amp; Discounts</label>
                            <label class="lp-toggle"><input type="checkbox" name="pricing_billing_cycles" value="1" @checked($bcEnabled)> Enable the Monthly / Quarterly / Yearly switcher on the pricing section</label>
                            <div style="display:flex;align-items:center;gap:10px;margin-top:10px;flex-wrap:wrap;">
                                <label class="lp-toggle" style="margin:0"><input type="checkbox" name="pricing_quarterly_enabled" value="1" @checked($bcQOn)> Quarterly plan</label>
                                <span style="font-size:12.5px;color:#6b6b66;">discount</span>
                                <input class="lp-input" type="number" name="pricing_quarterly_discount" value="{{ $bcQPct }}" min="0" max="90" step="0.5" style="width:90px;"> <span style="font-size:12.5px;color:#6b6b66;">%</span>
                            </div>
                            <div style="display:flex;align-items:center;gap:10px;margin-top:8px;flex-wrap:wrap;">
                                <label class="lp-toggle" style="margin:0"><input type="checkbox" name="pricing_yearly_enabled" value="1" @checked($bcYOn)> Yearly plan</label>
                                <span style="font-size:12.5px;color:#6b6b66;">discount</span>
                                <input class="lp-input" type="number" name="pricing_yearly_discount" value="{{ $bcYPct }}" min="0" max="90" step="0.5" style="width:90px;"> <span style="font-size:12.5px;color:#6b6b66;">%</span>
                            </div>
                            <p class="lp-help mt-2">Visitors see the discounted per-month price plus a “Billed NPR … every 3 months / per year” note. Turn the master toggle off (or untick both cycles) to go back to monthly-only pricing.</p>
                        </div>
                        @endif
                    </div>
                    @endif

                    <div style="grid-column:1/-1">
                        <label class="lp-label">Section Colors <span style="text-transform:none;letter-spacing:0;color:#6b6b66">— optional overrides</span></label>
                        <div class="lp-color-grid">
                            @foreach(['background'=>'Background','surface'=>'Cards','text'=>'Text','muted'=>'Muted','accent'=>'Accent','primary'=>'Primary'] as $colorKey => $label)
                                <div><label class="lp-label">{{ $label }}</label><input class="lp-color" type="color" name="colors[{{ $colorKey }}]" value="{{ $palette[$colorKey] }}"></div>
                            @endforeach
                        </div>
                    </div>
                    <div class="lp-preview" style="grid-column:1/-1;--bg:{{ $palette['background'] }};--surface:{{ $palette['surface'] }};--text:{{ $palette['text'] }};--muted:{{ $palette['muted'] }};--accent:{{ $palette['accent'] }};--primary:{{ $palette['primary'] }};">
                        <span>{{ $section->eyebrow ?: 'Accent label' }}</span>
                        <strong style="display:block;margin:4px 0">{{ $section->title ?: 'Section title' }}</strong>
                        <p style="color:var(--muted);margin:0;">{{ \Illuminate\Support\Str::limit($section->subtitle ?: 'Section preview colors appear here.', 110) }}</p>
                    </div>

                    {{-- Advanced JSON (collapsed by default) --}}
                    <details style="grid-column:1/-1">
                        <summary class="lp-collapse-h" style="cursor:pointer"><i class="bi bi-braces"></i> Advanced — Items &amp; Settings JSON</summary>
                        <div class="lp-grid" style="margin-top:12px">
                            <div><label class="lp-label">Items JSON <span style="text-transform:none;letter-spacing:0;color:#6b6b66">(cards, links, list rows)</span></label><textarea class="lp-text" name="items_json">{{ json_encode($section->items, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</textarea></div>
                            <div><label class="lp-label">Settings JSON <span style="text-transform:none;letter-spacing:0;color:#6b6b66">(extra options)</span></label><textarea class="lp-text" name="settings_json">{{ json_encode($settingsForJson, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</textarea></div>
                        </div>
                    </details>
                </div>
                <div class="lp-sticky-actions">
                    <button type="button" class="lp-btn lp-danger" onclick="document.getElementById('del-{{ $section->id }}').submit()"><i class="bi bi-trash"></i> Delete Section</button>
                    <button class="lp-btn lp-save"><i class="bi bi-check-lg"></i> Save Section</button>
                </div>
            </form>
            <form method="POST" action="{{ route('superadmin.landing.destroy',$section) }}" id="del-{{ $section->id }}" onsubmit="return confirm('Delete the “{{ $section->title ?: $section->key }}” section? This cannot be undone.')">@csrf @method('DELETE')</form>
        </div>
        @endforeach

        {{-- Add Section panel --}}
        <div class="lp-panel" id="panel-add">
            <form method="POST" action="{{ route('superadmin.landing.store') }}" class="lp-pcard">@csrf
                <div class="lp-phead"><div class="pt"><span class="pic"><i class="bi bi-plus-lg"></i></span><div><h2>Add a New Section</h2><div class="pk">It will appear at the bottom — reorder by dragging in the rail</div></div></div></div>
                <div class="lp-grid">
                    <div><label class="lp-label">Key</label><input class="lp-input" name="key" placeholder="custom-section"></div>
                    <div><label class="lp-label">Type</label><select class="lp-select" name="type">@foreach($allTypes as $type)<option>{{ $type }}</option>@endforeach</select></div>
                    <div><label class="lp-label">Eyebrow</label><input class="lp-input" name="eyebrow"></div>
                    <div><label class="lp-label">Title</label><input class="lp-input" name="title"></div>
                    <div style="grid-column:1/-1"><label class="lp-label">Subtitle</label><textarea class="lp-text" style="min-height:70px" name="subtitle"></textarea></div>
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
                    <label class="lp-vis" style="grid-column:1/-1;width:max-content"><input type="checkbox" name="is_visible" value="1" checked> <i class="bi bi-eye"></i> Visible on site</label>
                </div>
                <div class="lp-sticky-actions"><span class="lp-help">New block</span><button class="lp-btn lp-save"><i class="bi bi-plus-lg"></i> Create Section</button></div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
(function () {
    const navs = Array.from(document.querySelectorAll('.lp-nav'));
    const panels = Array.from(document.querySelectorAll('.lp-panel'));
    const KEY = 'lp_active_panel';

    function activate(id, save = true) {
        if (!document.getElementById('panel-' + id)) id = 'brand';
        navs.forEach(n => n.classList.toggle('active', n.dataset.panel === id));
        panels.forEach(p => p.classList.toggle('active', p.id === 'panel-' + id));
        if (save) { try { localStorage.setItem(KEY, id); } catch (e) {} }
    }
    navs.forEach(n => n.addEventListener('click', () => activate(n.dataset.panel)));

    // Restore last-open panel (so a save returns you to the same section)
    let initial = 'brand';
    try { initial = localStorage.getItem(KEY) || 'brand'; } catch (e) {}
    activate(initial, false);

    // Drag-to-reorder sections in the rail
    const rail = document.getElementById('lpRail');
    if (rail && window.Sortable) {
        new Sortable(rail, {
            handle: '.lp-handle', animation: 160,
            onEnd: function () {
                const order = Array.from(rail.querySelectorAll('.lp-nav')).map(n => n.dataset.id).filter(Boolean);
                fetch('{{ route('superadmin.landing.reorder') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ order })
                });
            }
        });
    }
})();
</script>
@endsection
