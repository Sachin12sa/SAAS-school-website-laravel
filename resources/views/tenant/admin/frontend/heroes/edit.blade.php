@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
.hero-section-title {
    font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;
    color:var(--fe-text-d);margin:22px 0 10px;display:flex;align-items:center;gap:6px;
}
.hero-section-title i { color:var(--fe-accent); font-size:12px; }
.hero-two-col { display:grid;grid-template-columns:1fr 1fr;gap:12px; }
@media(max-width:600px){ .hero-two-col{ grid-template-columns:1fr; } }

.range-wrap { position:relative; }
.range-wrap input[type=range] {
    -webkit-appearance:none;width:100%;height:5px;border-radius:3px;
    background:var(--fe-border);outline:none;cursor:pointer;
}
.range-wrap input[type=range]::-webkit-slider-thumb {
    -webkit-appearance:none;width:18px;height:18px;border-radius:50%;
    background:var(--fe-accent);cursor:pointer;border:2px solid var(--fe-card);
    box-shadow:0 1px 4px rgba(0,0,0,.3);
}
.range-label {
    font-size:12px;font-weight:700;color:var(--fe-accent);
    text-align:right;margin-bottom:4px;
}

.radio-group { display:flex;gap:8px;flex-wrap:wrap;margin-top:4px; }
.radio-pill input[type=radio] { display:none; }
.radio-pill label {
    display:flex;align-items:center;gap:5px;padding:6px 13px;
    border-radius:20px;border:1px solid var(--fe-border);
    font-size:12px;font-weight:600;color:var(--fe-text-d);
    cursor:pointer;transition:all .15s;
}
.radio-pill input[type=radio]:checked + label {
    background:var(--fe-accent);color:#fff;border-color:var(--fe-accent);
}

.stat-row {
    display:grid;grid-template-columns:100px 1fr 32px;gap:8px;
    align-items:center;margin-bottom:8px;
}
.stat-row input { padding:7px 10px;border-radius:7px; }
.stat-del {
    width:32px;height:32px;border-radius:7px;border:none;
    background:rgba(239,68,68,.12);color:#ef4444;
    cursor:pointer;display:flex;align-items:center;justify-content:center;
    font-size:13px;transition:background .15s;
}
.stat-del:hover { background:rgba(239,68,68,.25); }

.img-preview-box {
    display:flex;align-items:center;gap:12px;padding:10px 12px;
    border:1px solid var(--fe-border);border-radius:8px;
    background:var(--fe-input-bg);margin-bottom:10px;
}
.img-preview-box img { width:80px;height:52px;object-fit:cover;border-radius:5px; }

.tip-box {
    background:rgba(255,184,0,.07);border:1px solid rgba(255,184,0,.2);
    border-radius:8px;padding:12px;font-size:11px;color:var(--fe-text-d);
    line-height:1.7;
}
.tip-box strong { color:var(--fe-accent); }

/* Breadcrumb */
.hero-breadcrumb {
    font-size:12px;color:var(--fe-text-d);margin-bottom:14px;display:flex;gap:6px;align-items:center;
}
.hero-breadcrumb a { color:var(--fe-accent);text-decoration:none; }
.hero-breadcrumb a:hover { text-decoration:underline; }

/* ── Live hero preview ───────────────────────────────────────── */
.hpv-wrap { margin-bottom:18px; }
.hpv-head { display:flex;align-items:center;justify-content:space-between;margin-bottom:8px; }
.hpv-head .hpv-title { font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--fe-text-d);display:flex;align-items:center;gap:6px; }
.hpv-head .hpv-title i { color:var(--fe-accent); }
.hpv-replay { font-size:11px;font-weight:600;color:var(--fe-accent);background:none;border:1px solid var(--fe-border);border-radius:16px;padding:4px 12px;cursor:pointer;display:inline-flex;align-items:center;gap:5px; }
.hpv { position:relative;overflow:hidden;border-radius:12px;border:1px solid var(--fe-border);min-height:230px;display:flex;align-items:center;padding:30px 28px; }
.hpv-inner { position:relative;z-index:3;max-width:560px;width:100%; }
.hpv[data-align="center"] { justify-content:center;text-align:center; }
.hpv[data-align="center"] .hpv-inner { margin:0 auto; }
.hpv-badge { display:inline-flex;align-items:center;gap:6px;font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:5px 12px;border-radius:20px;margin-bottom:12px; }
.hpv-h1 { font-size:30px;line-height:1.12;font-weight:800;margin:0 0 10px; }
.hpv-sub { font-size:13px;line-height:1.6;margin:0 0 16px;opacity:.82; }
.hpv-actions { display:flex;gap:10px;flex-wrap:wrap; }
.hpv[data-align="center"] .hpv-actions { justify-content:center; }
.hpv-btn { font-size:12px;font-weight:700;padding:9px 16px;border-radius:9px;text-decoration:none;display:inline-flex;align-items:center;gap:5px;cursor:default; }
.hpv-btn-2 { font-size:12px;font-weight:600;padding:9px 16px;border-radius:9px;border:1px solid;text-decoration:none;cursor:default; }
.hpv-stats { display:flex;gap:22px;margin-top:16px;padding-top:14px;border-top:1px solid rgba(255,255,255,.12); }
.hpv[data-align="center"] .hpv-stats { justify-content:center; }
.hpv-stats .v { display:block;font-size:18px;font-weight:800; }
.hpv-stats .l { display:block;font-size:9px;text-transform:uppercase;letter-spacing:.08em;opacity:.5;margin-top:2px; }
.hpv-bg { position:absolute;inset:0;z-index:0;background-size:cover;background-position:center; }

/* T1 editorial skin */
.hpv-t1 { background:linear-gradient(135deg,#060e1c 0%,#0d2545 55%,rgba(200,146,42,.10) 100%);color:#fff; }
.hpv-t1 .hpv-h1 { color:#fff;font-family:Georgia,'Times New Roman',serif; }
.hpv-t1 .hpv-sub { color:rgba(255,255,255,.7); }
.hpv-t1 .hpv-btn { background:#c8922a;color:#0d2545; }
.hpv-t1 .hpv-btn-2 { border-color:rgba(255,255,255,.3);color:#fff; }
.hpv-t1 .hpv-badge.bw { background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.18);color:#fff; }
.hpv-t1 .hpv-badge.bg { background:rgba(200,146,42,.16);border:1px solid rgba(200,146,42,.4);color:#e8c765; }
.hpv-rings { position:absolute;top:-60px;right:-60px;width:200px;height:200px;border-radius:50%;border:46px solid rgba(200,146,42,.06);pointer-events:none;z-index:1; }
.hpv-rings.off { display:none; }
@keyframes hpv-fade { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:none} }
@keyframes hpv-rise { from{opacity:0;transform:translateY(22px)} to{opacity:1;transform:none} }
@keyframes hpv-zoom { from{transform:scale(1.1)} to{transform:scale(1)} }
@keyframes hpv-underline { from{transform:scaleX(0)} to{transform:scaleX(1)} }
.hpv-anim-fade .hpv-inner { animation:hpv-fade .8s cubic-bezier(.22,.61,.36,1) both; }
.hpv-anim-rise .hpv-inner > * { opacity:0;animation:hpv-rise .7s cubic-bezier(.22,.61,.36,1) both; }
.hpv-anim-rise .hpv-inner > *:nth-child(1){animation-delay:.05s}
.hpv-anim-rise .hpv-inner > *:nth-child(2){animation-delay:.16s}
.hpv-anim-rise .hpv-inner > *:nth-child(3){animation-delay:.27s}
.hpv-anim-rise .hpv-inner > *:nth-child(4){animation-delay:.38s}
.hpv-anim-rise .hpv-inner > *:nth-child(5){animation-delay:.49s}
.hpv-anim-zoom .hpv-inner { animation:hpv-fade .8s ease both; }
.hpv-anim-zoom .hpv-bg { animation:hpv-zoom 12s ease-out both; }
.hpv-anim-underline .hpv-inner { animation:hpv-fade .8s ease both; }
.hpv-anim-underline .hpv-h1 { position:relative;display:inline-block; }
.hpv-anim-underline .hpv-h1::after { content:"";position:absolute;left:0;right:0;bottom:-6px;height:2px;background:rgba(200,146,42,.95);transform:scaleX(0);transform-origin:left;animation:hpv-underline .8s .5s cubic-bezier(.22,.61,.36,1) forwards; }

/* T2 Aurora skin */
.hpv-t2 { background:radial-gradient(circle at 50% 40%, #141a33, #090b16 70%);color:#eef; }
.hpv-t2 .hpv-h1 { color:#f7f3ff;font-family:Georgia,'Times New Roman',serif; }
.hpv-t2 .hpv-sub { color:rgba(231,232,255,.72); }
.hpv-t2 .hpv-badge { background:rgba(34,211,238,.12);border:1px solid rgba(34,211,238,.3);color:#7df0ff; }
.hpv-t2 .hpv-btn { background:linear-gradient(90deg,#22d3ee,#a855f7);color:#06121f; }
.hpv-t2 .hpv-btn-2 { border-color:rgba(231,232,255,.28);color:#e9e8ff; }
.hpv-scene { position:absolute;inset:0;z-index:0; }
.hpv-scene-aurora .hpv-scene { background:radial-gradient(60% 60% at 50% 35%, rgba(34,211,238,.22), transparent 70%), radial-gradient(50% 50% at 70% 62%, rgba(168,85,247,.18), transparent 70%); }
.hpv-scene-stellar .hpv-scene { background-image:radial-gradient(1.5px 1.5px at 20% 30%,#22d3ee,transparent),radial-gradient(1px 1px at 72% 22%,#fff,transparent),radial-gradient(1.5px 1.5px at 64% 68%,#34d399,transparent);background-size:240px 240px,300px 300px,260px 260px; }
.hpv-scene-image .hpv-scene { background:linear-gradient(135deg,rgba(9,11,22,.6),rgba(40,40,90,.35),rgba(9,11,22,.75)); }
.hpv-scene-glass .hpv-inner { border:1px solid rgba(34,211,238,.24);border-radius:18px;background:linear-gradient(145deg,rgba(40,30,90,.5),rgba(34,211,238,.05));padding:22px; }
.hpv-orbits { position:absolute;inset:0;z-index:1;pointer-events:none;display:none; }
.hpv-orbits.on { display:block; }
.hpv-orbits span { position:absolute;top:50%;left:50%;border-radius:50%;transform:translate(-50%,-50%);border:1px solid rgba(34,211,238,.18); }
.hpv-orbits span:nth-child(1){width:140px;height:140px}
.hpv-orbits span:nth-child(2){width:240px;height:240px;border-color:rgba(168,85,247,.14)}
.hpv-orbits span:nth-child(3){width:340px;height:340px;border-color:rgba(34,211,238,.08)}
@keyframes hpv-float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-8px)} }
@keyframes hpv-pulse { 0%,100%{opacity:1} 50%{opacity:.55} }
@keyframes hpv-spin { to{transform:translate(-50%,-50%) rotate(360deg)} }
@keyframes hpv-zoom { from{transform:scale(1)} to{transform:scale(1.12)} }
.hpv-mot-reveal .hpv-inner { animation:hpv-fade .8s ease both; }
.hpv-mot-float .hpv-inner { animation:hpv-float 6s ease-in-out infinite; }
.hpv-mot-pulse .hpv-badge,.hpv-mot-pulse .hpv-btn { animation:hpv-pulse 2.6s ease-in-out infinite; }
.hpv-mot-zoom .hpv-scene,.hpv-mot-zoom .hpv-bg { animation:hpv-zoom 10s ease-in-out infinite alternate; }
.hpv-mot-orbit .hpv-orbits span { animation:hpv-spin 16s linear infinite; }
.hpv-mot-drift .hpv-scene { animation:hpv-float 12s ease-in-out infinite; }
.hpv-mot-still .hpv-inner,.hpv-mot-still .hpv-scene,.hpv-mot-still .hpv-orbits span { animation:none; }
@media (prefers-reduced-motion: reduce) { .hpv *,.hpv::after { animation:none !important; } }
</style>
@endsection
@section('title', 'Edit Hero — ' . $hero->page_label)

@section('content')
<div class="page-wrap">

    {{-- Breadcrumb --}}
    <div class="hero-breadcrumb">
        <a href="{{ route('admin.frontend.heroes.index') }}">Heroes</a>
        <i class="fas fa-chevron-right" style="font-size:9px;"></i>
        <span>{{ $hero->page_label }}</span>
    </div>

    <div class="page-header">
        <span class="page-title">{{ $hero->page_label }}</span>
        <div style="font-size:11px;color:var(--fe-text-d);margin-top:3px;">
            page_slug: <code style="background:var(--fe-input-bg);padding:1px 6px;border-radius:4px;">{{ $hero->page_slug }}</code>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <p style="font-size:12px;color:var(--fe-text-d);margin:0 0 12px;">
        <i class="fas fa-layer-group" style="color:var(--fe-warning);"></i>
        This hero is a slider. <strong>Slide 1</strong> is the main hero below; add more slides under it to make it a rotating carousel.
    </p>

    {{-- The main hero (Slide 1) renders first via order:-1; "More slides" sit under it. --}}
    <div style="display:flex;flex-direction:column;gap:14px;">

    {{-- ── More slides (Slide 2, 3, …) — Template 1 carousel (T2 uses a single hero) ── --}}
    @if($template === 'template_1')
    @php $hsGrid = 'display:grid;grid-template-columns:1fr 1fr;gap:12px;'; @endphp
    <div class="card" style="margin-bottom:14px;">
        <div class="card-body">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:8px;">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:800;color:var(--fe-text);"><i class="fas fa-images" style="color:var(--fe-warning);margin-right:6px;"></i>More Slides</h3>
                    <p style="margin:4px 0 0;font-size:12px;color:var(--fe-text-d);max-width:640px;">
                        Your main hero (the form above) is <strong>Slide 1</strong>. Add slides here to make it a rotating carousel. Empty slides are ignored, and a single slide shows no arrows.
                    </p>
                </div>
                <span style="padding:4px 11px;border-radius:20px;font-size:11px;font-weight:700;background:var(--fe-warning-s);color:var(--fe-warning);">{{ $slides->count() }} slide{{ $slides->count() === 1 ? '' : 's' }}</span>
            </div>

            @forelse($slides as $slide)
                <form method="POST" action="{{ route('admin.frontend.sliders.update', $slide) }}" enctype="multipart/form-data" style="border:1px solid var(--fe-border);border-radius:10px;padding:14px;margin-bottom:10px;">
                    @csrf @method('PUT')
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <strong style="color:var(--fe-text);">Slide {{ $loop->iteration + 1 }}
                            @unless($slide->hasContent())
                                <span style="font-size:11px;font-weight:700;color:var(--fe-warning);margin-left:8px;"><i class="fas fa-triangle-exclamation"></i> Empty — add a heading or photo or it won't show</span>
                            @endunless
                        </strong>
                        <span style="font-size:12px;color:var(--fe-text-d);">order {{ $slide->sort_order }}</span>
                    </div>
                    <div class="form-row-label"><label>Heading</label><input class="form-control" name="title" value="{{ $slide->title }}" placeholder="Welcome to our school"></div>
                    <div class="form-row-label"><label>Description</label><textarea class="form-control" name="description" rows="2">{{ $slide->description }}</textarea></div>
                    <div style="{{ $hsGrid }}">
                        <div class="form-row-label"><label>Button 1 Text</label><input class="form-control" name="btn_text_1" value="{{ $slide->btn_text_1 }}" placeholder="Apply Now"></div>
                        <div class="form-row-label"><label>Button 1 URL</label><input class="form-control" name="btn_url_1" value="{{ $slide->btn_url_1 }}" placeholder="/admissions"></div>
                        <div class="form-row-label"><label>Button 2 Text</label><input class="form-control" name="btn_text_2" value="{{ $slide->btn_text_2 }}" placeholder="Learn More"></div>
                        <div class="form-row-label"><label>Button 2 URL</label><input class="form-control" name="btn_url_2" value="{{ $slide->btn_url_2 }}" placeholder="/about"></div>
                        <div class="form-row-label"><label>Text Position</label><select class="form-control" name="position"><option value="left" @selected($slide->position === 'left')>Left</option><option value="right" @selected($slide->position === 'right')>Right</option></select></div>
                        <div class="form-row-label"><label>Background Photo (optional)</label><input class="form-control" type="file" name="photo" accept="image/*" data-optimize-image>
                            @if($slide->photo)<div style="margin-top:6px;"><img src="{{ url('storage/'.$slide->photo) }}" style="max-height:46px;border-radius:5px;"></div>@endif
                        </div>
                    </div>
                    <button class="btn btn-save" type="submit" style="margin-top:6px;"><i class="fas fa-circle-check btn-icon"></i> Save Slide</button>
                </form>
                <form method="POST" action="{{ route('admin.frontend.sliders.destroy', $slide) }}" onsubmit="return confirm('Delete this slide?')" style="margin:-4px 0 16px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline" type="submit"><i class="fas fa-trash"></i> Delete Slide</button>
                </form>
            @empty
                <p style="font-size:12px;color:var(--fe-text-d);margin-bottom:12px;">No extra slides yet — this page shows just the main hero. Add a slide to turn it into a carousel (the main hero stays as Slide 1).</p>
            @endforelse

            <div style="border:1px dashed var(--fe-border);border-radius:10px;padding:14px;">
                <strong style="color:var(--fe-text);display:block;margin-bottom:10px;"><i class="fas fa-plus-circle"></i> Add a slide to this page</strong>
                <form method="POST" action="{{ route('admin.frontend.sliders.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="page_slug" value="{{ $hero->page_slug }}">
                    <div class="form-row-label"><label>Heading</label><input class="form-control" name="title" placeholder="Welcome to our school"></div>
                    <div class="form-row-label"><label>Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                    <div style="{{ $hsGrid }}">
                        <div class="form-row-label"><label>Button 1 Text</label><input class="form-control" name="btn_text_1" placeholder="Apply Now"></div>
                        <div class="form-row-label"><label>Button 1 URL</label><input class="form-control" name="btn_url_1" placeholder="/admissions"></div>
                        <div class="form-row-label"><label>Button 2 Text</label><input class="form-control" name="btn_text_2" placeholder="Learn More"></div>
                        <div class="form-row-label"><label>Button 2 URL</label><input class="form-control" name="btn_url_2" placeholder="/about"></div>
                        <div class="form-row-label"><label>Text Position</label><select class="form-control" name="position"><option value="left">Left</option><option value="right">Right</option></select></div>
                        <div class="form-row-label"><label>Background Photo (optional)</label><input class="form-control" type="file" name="photo" accept="image/*" data-optimize-image></div>
                    </div>
                    <button class="btn btn-save" type="submit" style="margin-top:6px;"><i class="fas fa-plus-circle btn-icon"></i> Add Slide</button>
                </form>
            </div>
        </div>
    </div>
    @else
    <div class="card" style="margin-bottom:14px;"><div class="card-body">
        <h3 style="margin:0;font-size:16px;font-weight:800;color:var(--fe-text);"><i class="fas fa-images" style="color:var(--fe-warning);margin-right:6px;"></i>Hero Slides</h3>
        <p style="margin:6px 0 0;font-size:12px;color:var(--fe-text-d);">Template 2 uses a single immersive hero per page (no slider carousel). Edit the single hero below; multi-slide heroes are a Template 1 feature.</p>
    </div></div>
    @endif

    <form method="POST"
          action="{{ route('admin.frontend.heroes.update', $hero) }}"
          enctype="multipart/form-data"
          id="heroForm" style="order:-1;">
        @csrf @method('PUT')

        {{-- ── Live preview (updates as you type; matches the active template) ── --}}
        @php
            $pvAlign  = $hero->text_align ?: 'center';
            $pvBgUrl  = $hero->bg_image_path ? url('storage/'.$hero->bg_image_path) : '';
            $pvBgStyle = $pvBgUrl ? "background-image:url('".$pvBgUrl."');opacity:".$hero->safe_opacity : 'display:none';
            $t1set = ['none','fade','rise','zoom','underline'];
            $t2set = ['reveal','float','drift','pulse','zoom','shimmer','parallax','orbit','still'];
            $pvAnim   = in_array($hero->animation_style, $t1set, true) ? $hero->animation_style : 'fade';
            $pvScene  = $hero->template_style ?: 'aurora';
            $pvMotion = in_array($hero->animation_style, $t2set, true) ? $hero->animation_style : 'reveal';
        @endphp
        <div class="hpv-wrap">
            <div class="hpv-head">
                <span class="hpv-title"><i class="fas fa-eye"></i> Live Preview — {{ $templateLabel }}</span>
                <button type="button" class="hpv-replay" id="hpvReplay"><i class="fas fa-rotate"></i> Replay animation</button>
            </div>
            @if($template === 'template_1')
                <div class="hpv hpv-t1 hpv-anim-{{ $pvAnim }}" id="heroPreview" data-align="{{ $pvAlign }}">
                    <div class="hpv-bg" id="hpvBg" style="{{ $pvBgStyle }}"></div>
                    <div class="hpv-rings {{ $hero->show_rings ? '' : 'off' }}" id="hpvRings"></div>
                    <div class="hpv-inner">
                        <span class="hpv-badge {{ ($hero->badge_style ?: 'white') === 'gold' ? 'bg' : 'bw' }}" id="hpvBadge" style="{{ $hero->badge_text ? '' : 'display:none' }}">{{ $hero->badge_text }}</span>
                        <h2 class="hpv-h1" id="hpvHeading">{{ $hero->heading ?: 'Your school heading' }}</h2>
                        <p class="hpv-sub" id="hpvSub" style="{{ $hero->subheading ? '' : 'display:none' }}">{{ $hero->subheading }}</p>
                        <div class="hpv-actions">
                            <a class="hpv-btn" id="hpvBtnP" style="{{ $hero->primary_button_text ? '' : 'display:none' }}">{{ $hero->primary_button_text }} <span>&rarr;</span></a>
                            <a class="hpv-btn-2" id="hpvBtnS" style="{{ $hero->secondary_button_text ? '' : 'display:none' }}">{{ $hero->secondary_button_text }}</a>
                        </div>
                        <div class="hpv-stats" id="hpvStats" style="{{ !empty($hero->stats) ? '' : 'display:none' }}">
                            @foreach(($hero->stats ?? []) as $s)
                                <div><span class="v">{{ $s['value'] ?? '' }}</span><span class="l">{{ $s['label'] ?? '' }}</span></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <div class="hpv hpv-t2 hpv-scene-{{ $pvScene }} hpv-mot-{{ $pvMotion }}" id="heroPreview" data-align="{{ $pvAlign }}">
                    <div class="hpv-scene"></div>
                    <div class="hpv-bg" id="hpvBg" style="{{ $pvBgStyle }}"></div>
                    <div class="hpv-orbits {{ in_array($hero->template_style, ['orbital','stellar'], true) ? 'on' : '' }}" id="hpvOrbits"><span></span><span></span><span></span></div>
                    <div class="hpv-inner">
                        <span class="hpv-badge" id="hpvBadge" style="{{ $hero->badge_text ? '' : 'display:none' }}">{{ $hero->badge_text }}</span>
                        <h2 class="hpv-h1" id="hpvHeading">{{ $hero->heading ?: 'Where wisdom awakens' }}</h2>
                        <p class="hpv-sub" id="hpvSub" style="{{ $hero->subheading ? '' : 'display:none' }}">{{ $hero->subheading }}</p>
                        <div class="hpv-actions">
                            <a class="hpv-btn" id="hpvBtnP" style="{{ $hero->primary_button_text ? '' : 'display:none' }}">{{ $hero->primary_button_text }} <span>&rarr;</span></a>
                            <a class="hpv-btn-2" id="hpvBtnS" style="{{ $hero->secondary_button_text ? '' : 'display:none' }}">{{ $hero->secondary_button_text }}</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div style="display:grid;grid-template-columns:1fr 340px;gap:18px;align-items:start;">

            {{-- ── LEFT COLUMN ──────────────────────────────────────── --}}
            <div>

                {{-- Content --}}
                <div class="card">
                    <div class="card-body">
                        <div class="hero-section-title"><i class="fas fa-pen-to-square"></i> Content</div>

                        <div class="form-row-label">
                            <label>Badge Text <span style="font-size:11px;color:var(--fe-text-d);">(small pill shown above heading — leave blank to hide)</span></label>
                            <input type="text" name="badge_text" class="form-control"
                                   value="{{ old('badge_text', $hero->badge_text) }}"
                                   placeholder="e.g. Transforming Lives Since 1995">
                        </div>

                        <div class="form-row-label">
                            <label>Heading <span class="req">*</span></label>
                            <input type="text" name="heading" class="form-control" required
                                   value="{{ old('heading', $hero->heading) }}"
                                   placeholder="Main H1 heading…">
                        </div>

                        <div class="form-row-label">
                            <label>Subheading</label>
                            <textarea name="subheading" class="form-control" rows="3"
                                      placeholder="Supporting text below heading…">{{ old('subheading', $hero->subheading) }}</textarea>
                        </div>

                        {{-- CTA Buttons --}}
                        <div class="hero-section-title"><i class="fas fa-bolt"></i> Call-to-Action Buttons</div>
                        <div class="hero-two-col">
                            <div class="form-row-label">
                                <label>Primary Button Text</label>
                                <input type="text" name="primary_button_text" class="form-control"
                                       value="{{ old('primary_button_text', $hero->primary_button_text) }}"
                                       placeholder="Apply Now">
                            </div>
                            <div class="form-row-label">
                                <label>Primary Button URL</label>
                                <input type="text" name="primary_button_url" class="form-control"
                                       value="{{ old('primary_button_url', $hero->primary_button_url) }}"
                                       placeholder="/admissions or #form">
                            </div>
                        </div>
                        <div class="hero-two-col">
                            <div class="form-row-label">
                                <label>Secondary Button Text</label>
                                <input type="text" name="secondary_button_text" class="form-control"
                                       value="{{ old('secondary_button_text', $hero->secondary_button_text) }}"
                                       placeholder="Learn More">
                            </div>
                            <div class="form-row-label">
                                <label>Secondary Button URL</label>
                                <input type="text" name="secondary_button_url" class="form-control"
                                       value="{{ old('secondary_button_url', $hero->secondary_button_url) }}"
                                       placeholder="/about">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Background Image --}}
                <div class="card" style="margin-top:14px;">
                    <div class="card-body">
                        <div class="hero-section-title"><i class="fas fa-image"></i> Background Image</div>

                        @if($hero->bg_image_path)
                            <div class="img-preview-box">
                                <img src="{{ url('storage/' . $hero->bg_image_path) }}" alt="Current background">
                                <div style="flex:1;">
                                    <div style="font-size:12px;font-weight:600;color:var(--fe-text);">Current background image</div>
                                    <div style="font-size:11px;color:var(--fe-text-d);margin-top:2px;">Upload a new image below to replace it</div>
                                </div>
                                <a href="{{ route('admin.frontend.heroes.remove-image', $hero) }}"
                                   onclick="return confirm('Remove background image?')"
                                   style="padding:6px 12px;border-radius:6px;background:rgba(239,68,68,.1);
                                          color:#ef4444;font-size:12px;font-weight:600;text-decoration:none;">
                                    Remove
                                </a>
                            </div>
                        @endif

                        <div class="form-row-label">
                            <label>Upload New Background <span style="font-size:11px;color:var(--fe-text-d);">(JPG/PNG/WebP, max 4MB)</span></label>
                            <label class="img-upload-box" style="cursor:pointer;max-width:100%;height:100px;"
                                   onclick="this.querySelector('input').click()">
                                <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                <span class="upload-text">Click to upload background image</span>
                                <span style="font-size:11px;color:var(--fe-text-d);margin-top:2px;">Recommended: 1920×1080px or wider</span>
                                <input type="file" name="bg_image" accept="image/jpeg,image/png,image/webp" data-optimize-image data-optimize-max-dimension="2200"
                                       onchange="previewBgImage(this)">
                            </label>
                            <img id="bgPreview" src="" alt="" style="max-height:80px;margin-top:8px;border-radius:6px;display:none;">
                            <small data-image-opt-note class="text-muted" style="display:block;margin-top:6px;">Large images are automatically resized and compressed before upload.</small>
                        </div>

                        {{-- Opacity --}}
                        <div class="form-row-label">
                            <label>Image Opacity: <strong id="opacityDisplay" style="color:var(--fe-accent);">{{ round($hero->safe_opacity * 100) }}%</strong></label>
                            <div class="range-wrap">
                                <input type="range" id="opacityRange" name="bg_image_opacity"
                                       min="0" max="1" step="0.01"
                                       value="{{ $hero->safe_opacity }}"
                                       oninput="document.getElementById('opacityDisplay').textContent=Math.round(this.value*100)+'%'">
                            </div>
                            <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--fe-text-d);margin-top:3px;">
                                <span>Hidden (0)</span>
                                <span>Full (1)</span>
                            </div>
                            <div style="font-size:11px;color:var(--fe-text-d);margin-top:4px;">
                                How visible the image is beneath the overlay. 0.20–0.35 gives the best dark hero look.
                            </div>
                        </div>

                        {{-- Overlay Style — Template 1 only (Template 2 derives its overlay from the scene) --}}
                        @if($template === 'template_1')
                        <div class="form-row-label">
                            <label>Overlay Style</label>
                            <div class="radio-group">
                                @foreach(['dark' => '🌑 Dark (default)', 'light' => '☀️ Light', 'gold' => '✨ Gold tint'] as $val => $lbl)
                                    <div class="radio-pill">
                                        <input type="radio" name="bg_overlay_style" id="ov_{{ $val }}"
                                               value="{{ $val }}" {{ old('bg_overlay_style', $hero->bg_overlay_style) === $val ? 'checked' : '' }}>
                                        <label for="ov_{{ $val }}">{{ $lbl }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Stats Strip — Template 1 only (Template 2's hero has no stats strip) --}}
                @if($template === 'template_1')
                <div class="card" style="margin-top:14px;">
                    <div class="card-body">
                        <div class="hero-section-title"><i class="fas fa-chart-bar"></i> Stats Strip
                            <span style="font-size:10px;font-weight:400;text-transform:none;">Shown below hero CTAs (optional)</span>
                        </div>

                        <div id="statsContainer">
                            @php $stats = old('stats', $hero->stats ?? []); @endphp
                            @forelse($stats as $s)
                                <div class="stat-row">
                                    <input type="text" name="stats[{{ $loop->index }}][value]"
                                           class="form-control" placeholder="1,200+" value="{{ $s['value'] ?? '' }}">
                                    <input type="text" name="stats[{{ $loop->index }}][label]"
                                           class="form-control" placeholder="Students" value="{{ $s['label'] ?? '' }}">
                                    <button type="button" class="stat-del" onclick="this.closest('.stat-row').remove();reindexStats()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            @empty
                                <div style="text-align:center;color:var(--fe-text-d);font-size:12px;padding:16px 0;">
                                    No stats yet — add one below
                                </div>
                            @endforelse
                        </div>

                        <button type="button" onclick="addStat()" id="addStatBtn"
                                style="margin-top:8px;padding:7px 14px;border-radius:8px;
                                       border:1px dashed var(--fe-border);background:none;
                                       color:var(--fe-accent);font-size:12px;font-weight:600;
                                       cursor:pointer;display:flex;align-items:center;gap:5px;">
                            <i class="fas fa-plus"></i> Add stat
                            <span style="color:var(--fe-text-d);font-weight:400;" id="statCount">
                                ({{ count($stats) }}/6)
                            </span>
                        </button>
                    </div>
                </div>
                @endif

                {{-- SEO --}}
                <div class="card" style="margin-top:14px;">
                    <div class="card-body">
                        <div class="hero-section-title"><i class="fas fa-magnifying-glass"></i> SEO</div>
                        <div class="form-row-label">
                            <label>Meta Title</label>
                            <input type="text" name="meta_title" class="form-control"
                                   value="{{ old('meta_title', $hero->meta_title) }}"
                                   placeholder="{{ $hero->page_label }} — School Name">
                        </div>
                        <div class="form-row-label">
                            <label>Meta Description</label>
                            <textarea name="meta_description" class="form-control" rows="2"
                                      placeholder="Short description for search engines…">{{ old('meta_description', $hero->meta_description) }}</textarea>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ── RIGHT COLUMN ─────────────────────────────────────── --}}
            <div>

                {{-- Save --}}
                <div class="card">
                    <div class="card-body">
                        <div class="form-row-label" style="margin-bottom:0;">
                            <label class="toggle-switch" style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1"
                                       style="display:none;" id="isActiveChk"
                                       {{ old('is_active', $hero->is_active) ? 'checked' : '' }}
                                       onchange="document.getElementById('activeLabel').textContent=this.checked?'Active / Visible on website':'Hidden'">
                                <span class="toggle-slider"></span>
                                <span id="activeLabel" style="font-size:12px;font-weight:600;color:var(--fe-text);">
                                    {{ $hero->is_active ? 'Active / Visible on website' : 'Hidden' }}
                                </span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-save" style="width:100%;margin-top:14px;">
                            <i class="fas fa-circle-check btn-icon"></i> Save Hero
                        </button>
                        <a href="{{ route('admin.frontend.heroes.index') }}"
                           class="btn btn-outline" style="width:100%;margin-top:8px;text-align:center;display:block;">
                            Cancel
                        </a>
                    </div>
                </div>

                {{-- Appearance --}}
                <div class="card" style="margin-top:12px;">
                    <div class="card-body">
                        <div class="hero-section-title" style="margin-top:0;"><i class="fas fa-palette"></i> Appearance</div>
                        <div style="display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:700;padding:5px 11px;border-radius:20px;margin-bottom:10px;
                                    background:{{ $template === 'template_2' ? 'rgba(34,211,238,.12)' : 'rgba(200,146,42,.14)' }};
                                    color:{{ $template === 'template_2' ? '#22d3ee' : 'var(--fe-accent)' }};">
                            <i class="fas {{ $template === 'template_2' ? 'fa-wand-magic-sparkles' : 'fa-graduation-cap' }}"></i>
                            {{ $templateLabel }}
                        </div>
                        <p style="font-size:12px;color:var(--fe-text-m);line-height:1.65;margin:0 0 16px;">
                            @if($template === 'template_2')
                                These controls match <strong>Template 2</strong>’s cinematic Aurora hero — choose a scene and motion and they render live. Stats, decorative rings, and badge styles belong to Template 1, so they’re hidden here.
                            @else
                                These controls match <strong>Template 1</strong>’s editorial hero — badge style, overlay, stats, and decorative rings. The animated scene and motion options belong to Template 2, so they’re hidden here.
                            @endif
                        </p>

                        @if($template === 'template_1')
                        <div class="form-row-label">
                            <label>Badge Style</label>
                            <div class="radio-group">
                                @foreach(['white' => '⚪ White', 'gold' => '🟡 Gold'] as $val => $lbl)
                                    <div class="radio-pill">
                                        <input type="radio" name="badge_style" id="bs_{{ $val }}"
                                               value="{{ $val }}" {{ old('badge_style', $hero->badge_style) === $val ? 'checked' : '' }}>
                                        <label for="bs_{{ $val }}">{{ $lbl }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        @if($template === 'template_1')
                        <div class="form-row-label">
                            <label>Hero Animation</label>
                            <select name="animation_style" class="form-control">
                                @foreach([
                                    'fade' => 'Soft Fade — gentle fade-up (default)',
                                    'rise' => 'Staggered Rise — lines rise in sequence',
                                    'zoom' => 'Slow Zoom — calm cinematic on the photo',
                                    'underline' => 'Underline — accent rule under the heading',
                                    'none' => 'Static — no motion',
                                ] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('animation_style', $hero->animation_style ?: 'fade') === $val ? 'selected' : '' }}>
                                        {{ $lbl }}
                                    </option>
                                @endforeach
                            </select>
                            <div style="font-size:11px;color:var(--fe-text-d);margin-top:4px;">
                                The editorial entrance motion for this page’s hero.
                            </div>
                        </div>
                        @endif

                        @if($template === 'template_2')
                        <div class="form-row-label">
                            <label>Hero Scene</label>
                            <select name="template_style" class="form-control">
                                @foreach([
                                    'aurora' => 'Aurora Glow — soft premium gradient',
                                    'glass' => 'Glass Panel — framed and elegant',
                                    'orbital' => 'Orbital Rings — moving circles',
                                    'stellar' => 'Stellar Field — stars and light',
                                    'image' => 'Image Focus — stronger background photo',
                                ] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('template_style', $hero->template_style ?? 'aurora') === $val ? 'selected' : '' }}>
                                        {{ $lbl }}
                                    </option>
                                @endforeach
                            </select>
                            <div style="font-size:11px;color:var(--fe-text-d);margin-top:4px;">
                                The animated background style for this page’s hero.
                            </div>
                        </div>

                        <div class="form-row-label">
                            <label>Hero Animation</label>
                            <select name="animation_style" class="form-control">
                                @foreach([
                                    'reveal' => 'Reveal Up — calm entrance',
                                    'float' => 'Floating — gentle motion',
                                    'drift' => 'Cosmic Drift — slow background movement',
                                    'pulse' => 'Pulse Glow — stronger premium glow',
                                    'zoom' => 'Slow Zoom — cinematic image movement',
                                    'shimmer' => 'Shimmer — glowing light sweep',
                                    'parallax' => 'Parallax — layered depth feel',
                                    'orbit' => 'Orbit — stronger ring movement',
                                    'still' => 'Still — no motion',
                                ] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('animation_style', $hero->animation_style ?? 'reveal') === $val ? 'selected' : '' }}>
                                        {{ $lbl }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        <div class="form-row-label">
                            <label>Text Alignment</label>
                            <div class="radio-group">
                                @foreach(['center' => '⊞ Center', 'left' => '⊟ Left'] as $val => $lbl)
                                    <div class="radio-pill">
                                        <input type="radio" name="text_align" id="ta_{{ $val }}"
                                               value="{{ $val }}" {{ old('text_align', $hero->text_align) === $val ? 'checked' : '' }}>
                                        <label for="ta_{{ $val }}">{{ $lbl }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="form-row-label">
                            <label>Min Height</label>
                            <select name="min_height" class="form-control">
                                @foreach(['48vh' => '48vh — Compact', '60vh' => '60vh — Medium', '68vh' => '68vh — Standard', '80vh' => '80vh — Tall', '100vh' => '100vh — Full Screen'] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('min_height', $hero->min_height) === $val ? 'selected' : '' }}>
                                        {{ $lbl }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if($template === 'template_1')
                        <div class="form-row-label" style="margin-bottom:0;">
                            <label class="toggle-switch" style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="hidden" name="show_rings" value="0">
                                <input type="checkbox" name="show_rings" value="1"
                                       style="display:none;"
                                       {{ old('show_rings', $hero->show_rings) ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                                <span style="font-size:12px;font-weight:600;color:var(--fe-text);">Show decorative rings</span>
                            </label>
                            <div style="font-size:11px;color:var(--fe-text-d);margin-top:4px;">
                                Subtle circle decorations in the top-right corner of the hero
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Tips --}}
                <div class="card" style="margin-top:12px;">
                    <div class="card-body">
                        <div class="tip-box">
                            <div style="font-weight:700;margin-bottom:6px;">💡 Tips</div>
                            <div>• Opacity <strong>0.20–0.35</strong> looks best for dark hero backgrounds</div>
                            <div>• Leave badge blank to hide the pill entirely</div>
                            @if($template === 'template_2')
                                <div>• <strong>Scene</strong> sets the animated background; <strong>animation</strong> sets the motion</div>
                                <div>• <strong>Orbital</strong> and <strong>Stellar</strong> scenes show moving rings</div>
                            @else
                                <div>• Stats only show if at least one is added with a value</div>
                            @endif
                            <div>• Visit your public website after saving to see changes</div>
                        </div>
                    </div>
                </div>

            </div>{{-- /right col --}}

        </div>{{-- /grid --}}
    </form>

    </div>{{-- /hero-slider wrapper (Slide 1 + more slides) --}}
</div>
@endsection

@section('script')
<script>
// Bg image preview
function previewBgImage(input) {
    var f = input.files[0];
    if (!f) return;
    var prev = document.getElementById('bgPreview');
    prev.src = URL.createObjectURL(f);
    prev.style.display = 'block';
}

@if($template === 'template_1')
// Stats (Template 1 only)
var statIndex = {{ count($stats) }};
var maxStats  = 6;

function addStat() {
    if (statIndex >= maxStats) return;
    var c = document.getElementById('statsContainer');
    // Remove "no stats" placeholder if present
    var placeholder = c.querySelector('div[style*="text-align"]');
    if (placeholder) placeholder.remove();

    var row = document.createElement('div');
    row.className = 'stat-row';
    row.innerHTML = `
        <input type="text" name="stats[${statIndex}][value]" class="form-control" placeholder="1,200+">
        <input type="text" name="stats[${statIndex}][label]" class="form-control" placeholder="Students">
        <button type="button" class="stat-del" onclick="this.closest('.stat-row').remove();reindexStats()">
            <i class="fas fa-times"></i>
        </button>`;
    c.appendChild(row);
    statIndex++;
    updateStatCount();
}

function reindexStats() {
    var rows = document.querySelectorAll('#statsContainer .stat-row');
    rows.forEach(function(row, i) {
        row.querySelectorAll('input').forEach(function(inp) {
            inp.name = inp.name.replace(/stats\[\d+\]/, 'stats[' + i + ']');
        });
    });
    statIndex = rows.length;
    updateStatCount();
}

function updateStatCount() {
    var rows = document.querySelectorAll('#statsContainer .stat-row').length;
    var btn = document.getElementById('addStatBtn');
    document.getElementById('statCount').textContent = '(' + rows + '/' + maxStats + ')';
    btn.style.display = rows >= maxStats ? 'none' : 'flex';
}
@endif

// Toggle fix: the real checkbox is type=checkbox but display:none, driven by toggle-switch visual
// For is_active, we already wired it above via onchange.
// For show_rings, sync the display toggle to the hidden checkbox
document.querySelectorAll('.toggle-switch').forEach(function(sw) {
    var chk = sw.querySelector('input[type=checkbox]');
    var slider = sw.querySelector('.toggle-slider');
    if (!chk || !slider) return;
    // Sync initial visual state
    if (chk.checked) sw.classList.add('checked');
    sw.addEventListener('click', function() {
        chk.checked = !chk.checked;
        chk.dispatchEvent(new Event('change'));
    });
});

// ── Live hero preview ────────────────────────────────────────
(function () {
    var pv = document.getElementById('heroPreview');
    if (!pv) return;

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function setText(id, text, placeholder) {
        var el = document.getElementById(id);
        if (!el) return;
        var t = (text || '').trim();
        if (id === 'hpvBtnP') {
            el.textContent = t + ' ';
            var s = document.createElement('span'); s.innerHTML = '&rarr;'; el.appendChild(s);
        } else {
            el.textContent = t || placeholder || '';
        }
        if (id !== 'hpvHeading') el.style.display = t ? '' : 'none';
    }

    function bind(name, fn) {
        var el = document.querySelector('[name="' + name + '"]');
        if (el) el.addEventListener('input', function () { fn(el.value); });
    }

    bind('heading', function (v) { setText('hpvHeading', v, pv.classList.contains('hpv-t2') ? 'Where wisdom awakens' : 'Your school heading'); });
    bind('subheading', function (v) { setText('hpvSub', v); });
    bind('badge_text', function (v) { setText('hpvBadge', v); });
    bind('primary_button_text', function (v) { setText('hpvBtnP', v); });
    bind('secondary_button_text', function (v) { setText('hpvBtnS', v); });

    document.querySelectorAll('[name="text_align"]').forEach(function (r) {
        r.addEventListener('change', function () { if (r.checked) pv.setAttribute('data-align', r.value); });
    });

    var opR = document.getElementById('opacityRange');
    if (opR) opR.addEventListener('input', function () { var bg = document.getElementById('hpvBg'); if (bg && bg.style.display !== 'none') bg.style.opacity = opR.value; });

    var fileIn = document.querySelector('input[name="bg_image"]');
    if (fileIn) fileIn.addEventListener('change', function () {
        var f = fileIn.files && fileIn.files[0]; if (!f) return;
        var bg = document.getElementById('hpvBg'); if (!bg) return;
        bg.style.display = ''; bg.style.backgroundImage = "url('" + URL.createObjectURL(f) + "')";
        bg.style.opacity = opR ? opR.value : 0.3;
    });

    function swapClass(prefix, value) {
        pv.className = pv.className.split(' ').filter(function (c) { return c.indexOf(prefix) !== 0; }).join(' ');
        pv.classList.add(prefix + value);
    }
    function replay() {
        var anims = Array.prototype.filter.call(pv.classList, function (c) { return c.indexOf('hpv-anim-') === 0 || c.indexOf('hpv-mot-') === 0; });
        anims.forEach(function (c) { pv.classList.remove(c); });
        void pv.offsetWidth;
        anims.forEach(function (c) { pv.classList.add(c); });
    }

    @if($template === 'template_1')
        document.querySelectorAll('[name="badge_style"]').forEach(function (r) {
            r.addEventListener('change', function () {
                if (!r.checked) return;
                var b = document.getElementById('hpvBadge');
                if (b) { b.classList.toggle('bg', r.value === 'gold'); b.classList.toggle('bw', r.value !== 'gold'); }
            });
        });
        var ringChk = document.querySelector('input[name="show_rings"][type="checkbox"]');
        if (ringChk) ringChk.addEventListener('change', function () { var rg = document.getElementById('hpvRings'); if (rg) rg.classList.toggle('off', !ringChk.checked); });

        var animSel = document.querySelector('select[name="animation_style"]');
        if (animSel) animSel.addEventListener('change', function () { swapClass('hpv-anim-', animSel.value); replay(); });

        function syncStats() {
            var box = document.getElementById('hpvStats'); if (!box) return;
            box.innerHTML = ''; var any = false;
            document.querySelectorAll('#statsContainer .stat-row').forEach(function (row) {
                var v = row.querySelector('input[name*="[value]"]'), l = row.querySelector('input[name*="[label]"]');
                if (v && v.value.trim()) { any = true; var d = document.createElement('div'); d.innerHTML = '<span class="v">' + esc(v.value) + '</span><span class="l">' + esc(l ? l.value : '') + '</span>'; box.appendChild(d); }
            });
            box.style.display = any ? '' : 'none';
        }
        document.addEventListener('input', function (e) { if (e.target && e.target.name && e.target.name.indexOf('stats[') === 0) syncStats(); });
        var sc = document.getElementById('statsContainer');
        if (sc && window.MutationObserver) new MutationObserver(syncStats).observe(sc, { childList: true });
    @else
        var sceneSel = document.querySelector('select[name="template_style"]');
        if (sceneSel) sceneSel.addEventListener('change', function () {
            swapClass('hpv-scene-', sceneSel.value);
            var orb = document.getElementById('hpvOrbits'); if (orb) orb.classList.toggle('on', sceneSel.value === 'orbital' || sceneSel.value === 'stellar');
            replay();
        });
        var motSel = document.querySelector('select[name="animation_style"]');
        if (motSel) motSel.addEventListener('change', function () { swapClass('hpv-mot-', motSel.value); replay(); });
    @endif

    var rb = document.getElementById('hpvReplay');
    if (rb) rb.addEventListener('click', replay);
})();
</script>
@endsection
