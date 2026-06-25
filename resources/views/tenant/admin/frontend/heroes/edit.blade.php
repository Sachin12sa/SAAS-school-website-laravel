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

    <form method="POST"
          action="{{ route('admin.frontend.heroes.update', $hero) }}"
          enctype="multipart/form-data"
          id="heroForm">
        @csrf @method('PUT')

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
                                    'rise' => 'Staggered Rise — elements rise in sequence',
                                    'kenburns' => 'Ken Burns — slow background image zoom',
                                    'sheen' => 'Gold Sheen — light sweep across the hero',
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
</script>
@endsection
