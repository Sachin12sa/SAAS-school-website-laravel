@extends('tenant.sms.layouts.app')

@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .hb-shell { padding: 20px; }
    .hb-top { align-items:center; display:flex; justify-content:space-between; gap:12px; margin-bottom:14px; }
    .hb-top h3 { color:var(--fe-text); font-size:20px; font-weight:800; margin:0; }
    .hb-top p { color:var(--fe-text-m); margin:4px 0 0; }
    .hb-actions { display:flex; flex-wrap:wrap; gap:8px; }
    .hb-list { display:grid; gap:12px; }
    .hb-card { background:var(--fe-card); border:1px solid var(--fe-border); border-radius:8px; box-shadow:var(--fe-shadow-s); overflow:hidden; }
    .hb-head { align-items:center; display:grid; gap:12px; grid-template-columns:44px 1fr auto auto; padding:14px 16px; }
    .hb-icon { align-items:center; background:var(--fe-primary-s); border-radius:8px; color:var(--fe-primary); display:flex; height:38px; justify-content:center; width:38px; }
    .hb-name { color:var(--fe-text); font-weight:800; }
    .hb-note { color:var(--fe-text-m); font-size:12px; margin-top:2px; }
    .hb-pill { border-radius:99px; color:#0f5132; background:#dcfce7; font-size:11px; font-weight:700; padding:4px 9px; }
    .hb-pill.off { background:#fee2e2; color:#991b1b; }
    .hb-toggle { background:none; border:0; color:var(--fe-text-m); cursor:pointer; font-size:18px; padding:4px; }
    .hb-body { border-top:1px solid var(--fe-border); display:none; padding:18px; }
    .hb-card.open .hb-body { display:block; }
    .hb-grid { display:grid; gap:14px; grid-template-columns:repeat(2,minmax(0,1fr)); }
    .hb-grid.full { grid-template-columns:1fr; }
    .hb-guide { background:var(--fe-warning-s); border:1px solid rgba(217,119,6,.22); border-radius:8px; color:var(--fe-text); margin-bottom:14px; padding:12px 14px; }
    .hb-json { font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace; min-height:150px; }
    .hb-preview { background:linear-gradient(135deg,#07172e,#1b2558); border-radius:8px; color:white; padding:20px; }
    .hb-preview small { color:#d9b43b; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
    .hb-preview h4 { color:white; font-size:24px; font-weight:800; margin:10px 0 6px; }
    .hb-preview p { color:rgba(255,255,255,.76); margin:0; }
    .hb-add { margin:16px 0; }
    .hb-layout-help { color:var(--fe-text-m); font-size:12px; line-height:1.55; margin-top:6px; }
    .hb-friendly { grid-column:1/-1; border:1px solid var(--fe-border); border-radius:10px; padding:14px; background:var(--fe-input-bg); }
    .hb-friendly-head { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:12px; color:var(--fe-text); }
    .hb-item { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)) 32px; gap:10px; align-items:end; border-top:1px solid var(--fe-border); padding-top:12px; margin-top:12px; }
    .hb-item span { display:block; font-size:11px; color:var(--fe-text-m); margin-bottom:4px; }
    .hb-item-remove { width:32px;height:32px;border:0;border-radius:8px;background:var(--fe-danger-s);color:var(--fe-danger);font-size:20px; }
    .hb-style-grid { grid-column:1/-1; display:grid; grid-template-columns:repeat(3,1fr); gap:12px; border:1px solid var(--fe-border); border-radius:10px; padding:14px; }
    .hb-advanced { grid-column:1/-1; display:none; }.hb-advanced.open { display:grid; gap:12px; }
    .hb-muted { color:var(--fe-text-m); margin:0; font-size:12px; }
    .hb-preview-meta { margin-top:10px; color:rgba(255,255,255,.55); font-size:12px; }
    @media(max-width:900px){ .hb-head{grid-template-columns:38px 1fr auto;} .hb-head .hb-order{display:none;} .hb-grid{grid-template-columns:1fr;} }
</style>
@endsection


@push('scripts')
<script>
window.homepageLayoutExamples = @json($layoutExamples);
window.homepageLayoutGuides = @json($layoutGuides);
</script>
@endpush

@section('content')
<div class="hb-shell">
    <div class="hb-top">
        <div>
            <h3>{{ $templateLabel }} Homepage Blocks</h3>
            <p>Control the homepage section order, visibility, content, images, colors, and structured cards for this school.</p>
        </div>
        <div class="hb-actions">
            <a href="{{ route('tenant.home') }}" target="_blank" class="btn btn-outline"><i class="bi bi-box-arrow-up-right"></i> Preview Site</a>
            <form action="{{ route('admin.frontend.homepage-blocks.seed') }}" method="POST">
                @csrf
                <button class="btn btn-primary" type="submit"><i class="bi bi-magic"></i> Add Missing Defaults</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($template === 'template_2')
        <div class="hb-guide">
            <strong>Template 2 mode:</strong> these blocks are separate from Template 1 and are designed for the Aurora homepage: story, program cards, journey timeline, gallery moments, values orbit, and CTA.
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    {{-- ── Hero Slides — the very top of the homepage ──────────────────────── --}}
    <div class="hb-card open" style="margin-bottom:14px;">
        <div class="hb-head">
            <div class="hb-icon" style="background:rgba(200,146,42,.14);color:#c8922a;"><i class="bi bi-images"></i></div>
            <div>
                <div class="hb-name">Hero Slides</div>
                <div class="hb-note">
                    @if($template === 'template_2')
                        Template 2 opens with a single immersive hero — manage it in the Hero editor.
                    @else
                        The top of your homepage. Add 1–5 slides; with 2 or more they auto-rotate as a carousel. Only slides you add appear.
                    @endif
                </div>
            </div>
            <span class="hb-pill">{{ $template === 'template_2' ? 'Single hero' : $sliders->count().' slide'.($sliders->count() === 1 ? '' : 's') }}</span>
            <button class="hb-toggle" type="button" onclick="this.closest('.hb-card').classList.toggle('open')"><i class="bi bi-chevron-down"></i></button>
        </div>
        <div class="hb-body">
            @if($template === 'template_2')
                <p class="hb-muted" style="margin-bottom:12px;">Template 2’s homepage opens with one cinematic Aurora hero rather than a slider. Edit its heading, scene, and motion in the Hero editor.</p>
                <a href="{{ route('admin.frontend.heroes.index') }}" class="btn btn-primary"><i class="bi bi-badge-hd"></i> Open Hero Editor</a>
            @else
                @forelse($sliders as $slide)
                    <form method="POST" action="{{ route('admin.frontend.sliders.update', $slide) }}" enctype="multipart/form-data" style="border:1px solid var(--fe-border);border-radius:10px;padding:14px;margin-bottom:10px;">
                        @csrf @method('PUT')
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                            <strong style="color:var(--fe-text);">Slide {{ $loop->iteration }}</strong>
                            <span class="hb-muted">order {{ $slide->sort_order }}</span>
                        </div>
                        <div class="hb-grid">
                            <div style="grid-column:1/-1"><label class="form-label">Heading</label><input class="form-control" name="title" value="{{ $slide->title }}" placeholder="Welcome to our school"></div>
                            <div style="grid-column:1/-1"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2" placeholder="Short supporting line">{{ $slide->description }}</textarea></div>
                            <div><label class="form-label">Button 1 Text</label><input class="form-control" name="btn_text_1" value="{{ $slide->btn_text_1 }}" placeholder="Apply Now"></div>
                            <div><label class="form-label">Button 1 URL</label><input class="form-control" name="btn_url_1" value="{{ $slide->btn_url_1 }}" placeholder="/admissions"></div>
                            <div><label class="form-label">Button 2 Text</label><input class="form-control" name="btn_text_2" value="{{ $slide->btn_text_2 }}" placeholder="Learn More"></div>
                            <div><label class="form-label">Button 2 URL</label><input class="form-control" name="btn_url_2" value="{{ $slide->btn_url_2 }}" placeholder="/about"></div>
                            <div><label class="form-label">Text Position</label><select class="form-control" name="position"><option value="left" @selected($slide->position === 'left')>Left</option><option value="right" @selected($slide->position === 'right')>Right</option></select></div>
                            <div><label class="form-label">Background Photo (optional)</label><input class="form-control" type="file" name="photo" accept="image/*" data-optimize-image>
                                @if($slide->photo)<div class="mt-1"><img src="{{ url('storage/'.$slide->photo) }}" style="max-height:46px;border-radius:5px;"></div>@endif
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;margin-top:12px;align-items:center;">
                            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2"></i> Save Slide</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.frontend.sliders.destroy', $slide) }}" onsubmit="return confirm('Delete this hero slide?')" style="margin:-4px 0 16px;">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline btn-sm" type="submit"><i class="bi bi-trash"></i> Delete Slide</button>
                    </form>
                @empty
                    <p class="hb-muted" style="margin-bottom:12px;">No hero slides yet. Add your first slide below — it becomes the top of your homepage.</p>
                @endforelse

                <div style="border:1px dashed var(--fe-border);border-radius:10px;padding:14px;">
                    <strong style="color:var(--fe-text);display:block;margin-bottom:10px;"><i class="bi bi-plus-circle"></i> Add a hero slide</strong>
                    <form method="POST" action="{{ route('admin.frontend.sliders.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="hb-grid">
                            <div style="grid-column:1/-1"><label class="form-label">Heading</label><input class="form-control" name="title" placeholder="Admissions open for the new year"></div>
                            <div style="grid-column:1/-1"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2" placeholder="Short supporting line"></textarea></div>
                            <div><label class="form-label">Button 1 Text</label><input class="form-control" name="btn_text_1" placeholder="Apply Now"></div>
                            <div><label class="form-label">Button 1 URL</label><input class="form-control" name="btn_url_1" placeholder="/admissions"></div>
                            <div><label class="form-label">Button 2 Text</label><input class="form-control" name="btn_text_2" placeholder="Learn More"></div>
                            <div><label class="form-label">Button 2 URL</label><input class="form-control" name="btn_url_2" placeholder="/about"></div>
                            <div><label class="form-label">Text Position</label><select class="form-control" name="position"><option value="left">Left</option><option value="right">Right</option></select></div>
                            <div><label class="form-label">Background Photo (optional)</label><input class="form-control" type="file" name="photo" accept="image/*" data-optimize-image></div>
                        </div>
                        <div style="margin-top:12px;"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-plus-circle"></i> Add Slide</button></div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <div class="hb-card hb-add open">
        <div class="hb-head">
            <div class="hb-icon"><i class="bi bi-plus-circle"></i></div>
            <div>
                <div class="hb-name">Add Homepage Section</div>
                <div class="hb-note">Choose from page-builder layouts, then customize content, image, cards, colors, and motion.</div>
            </div>
            <span class="hb-pill">Builder</span>
            <button class="hb-toggle" type="button" onclick="this.closest('.hb-card').classList.toggle('open')"><i class="bi bi-chevron-down"></i></button>
        </div>
        <div class="hb-body">
            <form method="POST" action="{{ route('admin.frontend.homepage-blocks.store') }}" enctype="multipart/form-data" class="js-homepage-builder-form js-homepage-form">
                @csrf
                <div class="hb-grid">
                    <div>
                        <label class="form-label">Layout</label>
                        <select class="form-control js-hb-layout" name="type" required>
                            @foreach($layouts as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                        </select>
                        <div class="hb-layout-help js-hb-guide">{{ $layoutGuides[array_key_first($layouts)] ?? 'Choose a layout.' }}</div>
                    </div>
                    <div><label class="form-label">Order</label><input class="form-control" type="number" min="0" name="order" value="{{ ($blocks->max('order') ?? 0) + 1 }}"></div>
                    <div><label class="form-label">Title</label><input class="form-control" name="title" placeholder="Section heading"></div>
                    <div><label class="form-label">Subtitle / Badge</label><input class="form-control" name="subtitle" placeholder="Short supporting text"></div>
                    <div style="grid-column:1/-1"><label class="form-label">Content</label><textarea class="form-control" name="content" rows="4" placeholder="Main section content. HTML is allowed."></textarea></div>
                    <div><label class="form-label">Button Text</label><input class="form-control" name="button_text" placeholder="Learn More"></div>
                    <div><label class="form-label">Button URL</label><input class="form-control" name="button_url" placeholder="/admissions"></div>
                    <div><label class="form-label">Image</label><input class="form-control" type="file" name="image_path" accept="image/*" data-optimize-image></div>
                    <div><label class="form-label">Visibility</label><div class="toggle-wrap"><label class="toggle"><input type="checkbox" name="is_visible" value="1" checked><span class="toggle-slider"></span></label><span class="text-muted">Show on homepage</span></div></div>
                    <div class="hb-friendly"><div class="js-friendly-wrap"></div></div>
                    <div class="hb-style-grid">
                        <div><label class="form-label">Background</label><select class="form-control" data-setting="background"><option value="white">White</option><option value="cream">Cream</option><option value="navy">Navy / Dark</option><option value="aurora">Aurora</option></select></div>
                        <div><label class="form-label">Accent Color</label><input class="form-control" data-setting="accent" type="color" value="#C9A227"></div>
                        <div><label class="form-label">Animation</label><select class="form-control" data-setting="animation"><option value="reveal">Reveal</option><option value="float">Float</option><option value="drift">Drift</option><option value="pulse">Pulse</option><option value="zoom">Zoom</option><option value="shimmer">Shimmer</option><option value="still">Still</option></select></div>
                    </div>
                    <div style="grid-column:1/-1"><button class="btn btn-outline btn-sm js-toggle-advanced" type="button">Advanced JSON</button></div>
                    <div class="hb-advanced js-advanced"><div><label class="form-label">Structured Items JSON</label><textarea class="form-control hb-json js-hb-extra" name="extra_json">{}</textarea></div><div><label class="form-label">Section Settings JSON</label><textarea class="form-control hb-json js-hb-settings" name="settings_json">{}</textarea></div></div>
                    <div class="hb-preview" style="grid-column:1/-1"><small>Live Preview</small><h4 class="js-preview-title">Section Title</h4><p class="js-preview-subtitle">Short supporting text</p><div class="hb-preview-meta js-preview-count">content section</div></div>
                </div>
                <div class="save-row"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-circle"></i> Add Section</button><button class="btn btn-outline js-hb-preset" type="button"><i class="bi bi-magic"></i> Fill Layout Example</button></div>
            </form>
        </div>
    </div>

    <div class="hb-list" id="homepageBlocks">
        @forelse($blocks as $block)
            @php
                $meta = $blockMeta[$block->type] ?? ['icon' => 'bi-square', 'guide' => 'Edit the content and display settings for this section.'];
                $extraJson = json_encode($block->extra ?? new stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                $settingsJson = json_encode($block->settings ?? new stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            @endphp
            <div class="hb-card" data-id="{{ $block->id }}">
                <div class="hb-head">
                    <div class="hb-icon"><i class="bi {{ $meta['icon'] }}"></i></div>
                    <div>
                        <div class="hb-name">{{ $block->title ?: Str::headline($block->type) }}</div>
                        <div class="hb-note">{{ Str::headline($block->type) }} · order {{ $block->display_order }}</div>
                    </div>
                    <span class="hb-pill {{ $block->is_visible ? '' : 'off' }}">{{ $block->is_visible ? 'Visible' : 'Hidden' }}</span>
                    <button class="hb-toggle" type="button" onclick="this.closest('.hb-card').classList.toggle('open')"><i class="bi bi-chevron-down"></i></button>
                </div>
                <div class="hb-body">
                    <div class="hb-guide"><strong>Section setup guide:</strong> {{ $meta['guide'] }}</div>
                    <form method="POST" action="{{ route('admin.frontend.homepage-blocks.update', $block) }}" enctype="multipart/form-data" class="js-homepage-form" data-layout="{{ $block->type }}">
                        @csrf
                        @method('PUT')
                        <div class="hb-grid">
                            <div>
                                <label class="form-label">Layout</label>
                                <select class="form-control" name="type">
                                    @foreach($layouts as $key => $label)<option value="{{ $key }}" @selected($block->type === $key)>{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Title</label>
                                <input class="form-control" name="title" value="{{ old('title', $block->title) }}" placeholder="Section heading">
                            </div>
                            <div>
                                <label class="form-label">Subtitle</label>
                                <input class="form-control" name="subtitle" value="{{ old('subtitle', $block->subtitle) }}" placeholder="Short supporting text">
                            </div>
                            <div class="hb-grid full" style="grid-column:1/-1">
                                <label class="form-label">Content</label>
                                <textarea class="form-control" name="content" rows="5" placeholder="Main content. HTML is allowed.">{{ old('content', $block->content) }}</textarea>
                            </div>
                            <div>
                                <label class="form-label">Button Text</label>
                                <input class="form-control" name="button_text" value="{{ old('button_text', $block->button_text) }}" placeholder="e.g. Learn More">
                            </div>
                            <div>
                                <label class="form-label">Button URL</label>
                                <input class="form-control" name="button_url" value="{{ old('button_url', $block->button_url) }}" placeholder="/admissions or https://...">
                            </div>
                            <div>
                                <label class="form-label">Order</label>
                                <input class="form-control" type="number" min="0" name="order" value="{{ old('order', $block->display_order) }}">
                            </div>
                            <div>
                                <label class="form-label">Image</label>
                                <input class="form-control" type="file" name="image_path" accept="image/*" data-optimize-image>
                                @if($block->image_url)
                                    <div class="mt-2"><img src="{{ $block->image_url }}" alt="" style="max-height:70px;border-radius:6px;"></div>
                                @endif
                            </div>
                            <div>
                                <label class="form-label">Visibility</label>
                                <div class="toggle-wrap">
                                    <label class="toggle"><input type="checkbox" name="is_visible" value="1" @checked($block->is_visible)><span class="toggle-slider"></span></label>
                                    <span class="text-muted">Show on homepage</span>
                                </div>
                            </div>
                            <div class="hb-friendly"><div class="js-friendly-wrap"></div></div>
                            <div class="hb-style-grid">
                                <div><label class="form-label">Background</label><select class="form-control" data-setting="background"><option value="white">White</option><option value="cream">Cream</option><option value="navy">Navy / Dark</option><option value="aurora">Aurora</option></select></div>
                                <div><label class="form-label">Accent Color</label><input class="form-control" data-setting="accent" type="color" value="#C9A227"></div>
                                <div><label class="form-label">Animation</label><select class="form-control" data-setting="animation"><option value="reveal">Reveal</option><option value="float">Float</option><option value="drift">Drift</option><option value="pulse">Pulse</option><option value="zoom">Zoom</option><option value="shimmer">Shimmer</option><option value="still">Still</option></select></div>
                            </div>
                            <div style="grid-column:1/-1"><button class="btn btn-outline btn-sm js-toggle-advanced" type="button">Advanced JSON</button></div>
                            <div class="hb-advanced js-advanced">
                                <div><label class="form-label">Structured Items JSON</label><textarea class="form-control hb-json" name="extra_json">{{ old('extra_json', $extraJson) }}</textarea></div>
                                <div><label class="form-label">Section Settings JSON</label><textarea class="form-control hb-json" name="settings_json">{{ old('settings_json', $settingsJson) }}</textarea></div>
                            </div>
                            <div class="hb-preview" style="grid-column:1/-1"><small>{{ Str::headline($block->type) }}</small><h4 class="js-preview-title">{{ $block->title ?: 'Section Title' }}</h4><p class="js-preview-subtitle">{{ $block->subtitle ?: 'Live-style preview updates after saving this block.' }}</p><div class="hb-preview-meta js-preview-count">content section</div></div>
                        </div>
                        <div class="save-row">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save Block</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.frontend.homepage-blocks.destroy', $block) }}" onsubmit="return confirm('Delete this homepage section?')" style="margin-top:10px;">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline" type="submit"><i class="bi bi-trash"></i> Delete Section</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="fe-card">
                <div class="fe-card-body text-center">
                    <p class="mb-3">No {{ $templateLabel }} homepage blocks exist yet for this tenant.</p>
                    <form action="{{ route('admin.frontend.homepage-blocks.seed') }}" method="POST">
                        @csrf
                        <button class="btn btn-primary" type="submit"><i class="bi bi-magic"></i> Create {{ $templateLabel }} Blocks</button>
                    </form>
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
