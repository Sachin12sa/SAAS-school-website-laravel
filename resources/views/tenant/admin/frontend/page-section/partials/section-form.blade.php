@php
    $block = $block ?? null;
    $settingsJson = old('settings_json', $settingsJson ?? '{}');
    $extraJson    = old('extra_json',    $extraJson    ?? '{}');
    $layoutGuides = $layoutGuides ?? [];
    $layoutExamples = $layoutExamples ?? [];
    $brandColors  = $brandColors ?? ['accent' => '#C9A227', 'primary' => '#0D1B2E', 'surface' => '#F8F5F0'];
    $currentType  = old('type', $block?->type ?? 'text');
    // Template 2 (Aurora) styles sections automatically and ignores the manual
    // background/colour settings — only Template 1 honours them.
    $sfTemplate = tenant('website_template') ?: 'template_1';

    $layoutIcons = [
        'text'          => 'bi-file-text',
        'image_left'    => 'bi-layout-text-sidebar',
        'image_right'   => 'bi-layout-text-sidebar-reverse',
        'image_overlay' => 'bi-image',
        'cards'         => 'bi-grid',
        'bullet_list'   => 'bi-list-ul',
        'stats'         => 'bi-bar-chart',
        'timeline'      => 'bi-clock-history',
        'tabs'          => 'bi-folder-symlink',
        'steps'         => 'bi-123',
        'routes'        => 'bi-map',
        'comparison'    => 'bi-table',
        'download_list' => 'bi-cloud-download',
        'fee_table'     => 'bi-currency-dollar',
        'quote'         => 'bi-chat-quote',
        'media'         => 'bi-play-circle',
        'cta'           => 'bi-megaphone',
        'notice_strip'  => 'bi-bell',
        'custom'        => 'bi-code-slash',
    ];

    $layoutGroups = [
        'Text & Image'   => ['text', 'image_left', 'image_right', 'image_overlay'],
        'Lists & Data'   => ['cards', 'bullet_list', 'stats', 'timeline'],
        'Process & Nav'  => ['tabs', 'steps', 'routes', 'comparison'],
        'Docs & Pricing' => ['download_list', 'fee_table', 'quote', 'media'],
        'Extras'         => ['cta', 'notice_strip', 'custom'],
    ];
@endphp

<style>
.sf-section { margin-bottom:18px; }
.sf-panel { background:var(--fe-input-bg,#f8fafc); border:1px solid var(--fe-border,#e2e8f0); border-radius:8px; overflow:hidden; }
.sf-panel-head { align-items:center; background:var(--fe-card,#fff); border-bottom:1px solid var(--fe-border,#e2e8f0); cursor:pointer; display:flex; gap:10px; justify-content:space-between; padding:12px 16px; user-select:none; }
.sf-panel-head .sf-ph-title { color:var(--fe-text,#1e293b); font-size:13px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
.sf-panel-body { padding:16px; }
.sf-panel-body.closed { display:none; }
.sf-row { display:grid; gap:10px; grid-template-columns:repeat(2,1fr); margin-bottom:10px; }
.sf-row.cols-3 { grid-template-columns:repeat(3,1fr); }
.sf-row.full { grid-template-columns:1fr; }
.sf-field label { color:var(--fe-text-m,#64748b); display:block; font-size:12px; font-weight:600; margin-bottom:4px; text-transform:uppercase; }
.sf-color-wrap { align-items:center; display:flex; gap:6px; }
.sf-color-wrap input[type="color"] { border:1px solid var(--fe-border,#e2e8f0); border-radius:4px; cursor:pointer; height:36px; padding:2px; width:40px; }
.sf-color-wrap input[type="text"] { flex:1; }
.sf-custom-bg-row { display:none; }
.sf-custom-bg-row.show { display:grid; }

/* Layout grid */
.layout-grid { display:grid; gap:8px; grid-template-columns:repeat(4,1fr); }
@media(max-width:900px){ .layout-grid{grid-template-columns:repeat(2,1fr);} }
.layout-card { align-items:flex-start; background:var(--fe-card,#fff); border:2px solid var(--fe-border,#e2e8f0); border-radius:8px; cursor:pointer; display:flex; flex-direction:column; gap:4px; padding:10px 12px; transition:border-color .15s,background .15s; }
.layout-card:hover { border-color:var(--fe-primary,#3b82f6); }
.layout-card.active { background:var(--fe-primary-s,#eff6ff); border-color:var(--fe-primary,#3b82f6); }
.layout-card i { color:var(--fe-primary,#3b82f6); font-size:16px; }
.layout-card .lc-name { color:var(--fe-text,#1e293b); font-size:12px; font-weight:700; line-height:1.2; }
.layout-card .lc-desc { color:var(--fe-text-m,#64748b); font-size:11px; line-height:1.3; }
.layout-group-label { color:var(--fe-text-d,#94a3b8); font-size:11px; font-weight:700; grid-column:1/-1; letter-spacing:.06em; margin-top:6px; text-transform:uppercase; }

/* Items editor */
.js-friendly-wrap { margin-top:4px; }
.hb-friendly-head { align-items:center; display:flex; justify-content:space-between; margin-bottom:8px; }
.hb-friendly-head strong { color:var(--fe-text,#1e293b); font-size:13px; }
.hb-item { background:var(--fe-card,#fff); border:1px solid var(--fe-border,#e2e8f0); border-radius:6px; display:flex; flex-wrap:wrap; gap:8px; margin-bottom:8px; padding:10px 12px; position:relative; }
.hb-item label { display:flex; flex-direction:column; flex:1 1 120px; font-size:12px; font-weight:600; color:var(--fe-text-m,#64748b); gap:3px; }
.hb-item-remove { background:none; border:0; color:#ef4444; cursor:pointer; font-size:18px; line-height:1; padding:2px 6px; position:absolute; right:6px; top:6px; }
.hb-muted { color:var(--fe-text-d,#94a3b8); font-size:13px; padding:6px 0; }

/* Advanced JSON */
details.sf-advanced summary { color:var(--fe-text-m,#64748b); cursor:pointer; font-size:12px; font-weight:600; padding:6px 0; user-select:none; }
details.sf-advanced summary::-webkit-details-marker { display:none; }
details.sf-advanced summary::before { content:'▶ '; font-size:10px; }
details.sf-advanced[open] summary::before { content:'▼ '; }
.json-area { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:12px; min-height:100px; }
</style>

{{-- Hidden type field driven by layout grid --}}
<input type="hidden" name="type" class="js-layout-type" value="{{ $currentType }}">

{{-- ── LAYOUT SELECTOR ─────────────────────────────────────────────── --}}
<div class="sf-section">
    <div class="sf-panel">
        <div class="sf-panel-head" onclick="sfToggle(this)">
            <span class="sf-ph-title"><i class="bi bi-layout-three-columns me-1"></i> Layout</span>
            <i class="bi bi-chevron-down sf-chevron"></i>
        </div>
        <div class="sf-panel-body">
            <div class="layout-grid js-layout-grid">
                @foreach($layoutGroups as $groupLabel => $groupKeys)
                    <div class="layout-group-label">{{ $groupLabel }}</div>
                    @foreach($groupKeys as $key)
                        @if(isset($layouts[$key]))
                        <div class="layout-card {{ $currentType === $key ? 'active' : '' }}" data-layout="{{ $key }}">
                            <i class="bi {{ $layoutIcons[$key] ?? 'bi-square' }}"></i>
                            <span class="lc-name">{{ $layouts[$key] }}</span>
                            <span class="lc-desc">{{ Str::limit($layoutGuides[$key] ?? '', 55) }}</span>
                        </div>
                        @endif
                    @endforeach
                @endforeach
            </div>
            <div id="sf-layout-guide" class="mt-2" style="color:var(--fe-text-m);font-size:12px;padding:4px 0;">
                {{ $layoutGuides[$currentType] ?? 'Choose the section layout.' }}
            </div>
        </div>
    </div>
</div>

{{-- ── CONTENT ──────────────────────────────────────────────────────── --}}
<div class="sf-section">
    <div class="sf-panel">
        <div class="sf-panel-head" onclick="sfToggle(this)">
            <span class="sf-ph-title"><i class="bi bi-pencil me-1"></i> Content</span>
            <i class="bi bi-chevron-down sf-chevron"></i>
        </div>
        <div class="sf-panel-body">
            <div class="sf-row full">
                <div class="sf-field">
                    <label>Title</label>
                    <input class="form-control" name="title" value="{{ old('title', $block?->title) }}" placeholder="Section heading">
                </div>
            </div>
            <div class="sf-row full">
                <div class="sf-field">
                    <label>Content <small style="font-weight:400;text-transform:none;">(HTML allowed)</small></label>
                    <textarea class="form-control" rows="5" name="content" placeholder="Main section content…">{{ old('content', $block?->content) }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── ITEMS EDITOR (layout-specific) ─────────────────────────────── --}}
<div class="sf-section">
    <div class="sf-panel">
        <div class="sf-panel-head" onclick="sfToggle(this)">
            <span class="sf-ph-title"><i class="bi bi-collection me-1"></i> Items <span class="js-preview-count" style="font-weight:400;font-size:11px;margin-left:6px;color:var(--fe-text-d)"></span></span>
            <i class="bi bi-chevron-down sf-chevron"></i>
        </div>
        <div class="sf-panel-body">
            <div class="js-friendly-wrap"></div>
        </div>
    </div>
</div>

{{-- ── SECTION STYLE ────────────────────────────────────────────────── --}}
<div class="sf-section">
    <div class="sf-panel">
        <div class="sf-panel-head" onclick="sfToggle(this)">
            <span class="sf-ph-title"><i class="bi bi-palette me-1"></i> Section Style</span>
            <i class="bi bi-chevron-down sf-chevron"></i>
        </div>
        <div class="sf-panel-body">
            @if($sfTemplate === 'template_1')
            <div class="sf-row">
                <div class="sf-field">
                    <label>Background</label>
                    <select class="form-control js-bg-select" data-setting="background">
                        @foreach(['white'=>'White','cream'=>'Cream','navy'=>'Navy','dark'=>'Dark','gold'=>'Gold','custom'=>'Custom color'] as $val => $lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sf-field">
                    <label>Spacing</label>
                    <select class="form-control" data-setting="spacing">
                        <option value="">Default</option>
                        <option value="compact">Compact</option>
                        <option value="generous">Generous</option>
                    </select>
                </div>
            </div>
            <div class="sf-row full sf-custom-bg-row js-custom-bg-row">
                <div class="sf-field">
                    <label>Custom Background Color</label>
                    <div class="sf-color-wrap">
                        <input type="color" class="js-color-sync" data-target="custom_bg_hex">
                        <input type="text" class="form-control" id="custom_bg_hex" data-setting="custom_bg" placeholder="#ffffff" maxlength="9">
                    </div>
                </div>
            </div>
            <div class="sf-row cols-3">
                <div class="sf-field">
                    <label>Heading Color</label>
                    <div class="sf-color-wrap">
                        <input type="color" class="js-color-sync" data-target="heading_color_hex">
                        <input type="text" class="form-control" id="heading_color_hex" data-setting="heading_color" placeholder="#000000" maxlength="9">
                    </div>
                </div>
                <div class="sf-field">
                    <label>Text Color</label>
                    <div class="sf-color-wrap">
                        <input type="color" class="js-color-sync" data-target="text_color_hex">
                        <input type="text" class="form-control" id="text_color_hex" data-setting="text_color" placeholder="#333333" maxlength="9">
                    </div>
                </div>
                <div class="sf-field">
                    <label>Accent Color</label>
                    <div class="sf-color-wrap">
                        <input type="color" class="js-color-sync" data-target="accent_hex" value="{{ $brandColors['accent'] }}">
                        <input type="text" class="form-control" id="accent_hex" data-setting="accent" placeholder="{{ $brandColors['accent'] }}" maxlength="9" value="{{ $brandColors['accent'] }}">
                    </div>
                </div>
            </div>
            <div class="sf-row">
                <div class="sf-field">
                    <label>Text Style</label>
                    <select class="form-control" data-setting="text_style">
                        <option value="">Automatic</option>
                        <option value="serif">Serif</option>
                        <option value="sans">Sans-serif</option>
                    </select>
                </div>
            </div>
            @else
            <div style="display:flex;gap:10px;align-items:flex-start;padding:14px 16px;border:1px solid var(--fe-border);border-radius:8px;background:rgba(34,211,238,.06);">
                <i class="bi bi-stars" style="color:#22d3ee;font-size:16px;margin-top:1px;"></i>
                <div style="font-size:12px;color:var(--fe-text-m);line-height:1.6;">
                    <strong style="color:var(--fe-text);">Template 2 styles sections automatically.</strong>
                    Your Aurora theme controls section backgrounds, colours, glass effects, and spacing, so manual colour settings aren’t needed here. Adjust your palette in <em>Website Settings &rarr; Aurora Style</em>.
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- ── BADGE & IMAGE ────────────────────────────────────────────────── --}}
<div class="sf-section">
    <div class="sf-panel">
        <div class="sf-panel-head" onclick="sfToggle(this)">
            <span class="sf-ph-title"><i class="bi bi-image me-1"></i> Badge & Image</span>
            <i class="bi bi-chevron-down sf-chevron"></i>
        </div>
        <div class="sf-panel-body">
            <div class="sf-row">
                <div class="sf-field">
                    <label>Badge Text</label>
                    <input class="form-control" name="subtitle" value="{{ old('subtitle', $block?->subtitle) }}" placeholder="e.g. Why We Exist">
                </div>
                <div class="sf-field">
                    <label>Badge Color</label>
                    <div class="sf-color-wrap">
                        <input type="color" class="js-color-sync" data-target="badge_color_hex" value="{{ $brandColors['accent'] }}">
                        <input type="text" class="form-control" id="badge_color_hex" data-setting="badge_color" placeholder="{{ $brandColors['accent'] }}" maxlength="9">
                    </div>
                </div>
            </div>
            <div class="sf-row full">
                <div class="sf-field">
                    <label>Section Image <small style="font-weight:400;text-transform:none;">Recommended: 1200×600px, max 50MB.</small></label>
                    <input class="form-control" type="file" name="image_path" accept="image/*">
                    @if($block?->image_url)
                        <img src="{{ $block->image_url }}" alt="" style="max-height:80px;margin-top:8px;border-radius:6px;">
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── CALL-TO-ACTION & SETTINGS ────────────────────────────────────── --}}
<div class="sf-section">
    <div class="sf-panel">
        <div class="sf-panel-head" onclick="sfToggle(this)">
            <span class="sf-ph-title"><i class="bi bi-cursor me-1"></i> Call-to-Action & Settings</span>
            <i class="bi bi-chevron-down sf-chevron"></i>
        </div>
        <div class="sf-panel-body">
            <div class="sf-row">
                <div class="sf-field">
                    <label>Button Text</label>
                    <input class="form-control" name="button_text" value="{{ old('button_text', $block?->button_text) }}" placeholder="e.g. Learn More">
                </div>
                <div class="sf-field">
                    <label>Button URL</label>
                    <input class="form-control" name="button_url" value="{{ old('button_url', $block?->button_url) }}" placeholder="e.g. /admissions or https://...">
                </div>
            </div>
            <div class="sf-row">
                <div class="sf-field">
                    <label>Published</label>
                    <div class="toggle-wrap" style="margin-top:6px;">
                        <label class="toggle">
                            <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $block?->is_visible ?? true))>
                            <span class="toggle-slider"></span>
                        </label>
                        <span class="text-muted" style="margin-left:8px;">Show on website</span>
                    </div>
                </div>
                <div class="sf-field">
                    <label>Order</label>
                    <input class="form-control" type="number" min="0" name="order" value="{{ old('order', $block?->display_order ?? 0) }}">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── ADVANCED JSON (hidden by default) ───────────────────────────── --}}
<div class="sf-section">
    <details class="sf-advanced">
        <summary>Advanced JSON</summary>
        <div style="margin-top:8px;display:grid;gap:10px;">
            <div>
                <label class="form-label" style="font-size:12px;color:var(--fe-text-m);">Structured Items JSON</label>
                <textarea class="form-control json-area js-extra-json" name="extra_json">{{ $extraJson }}</textarea>
                <small class="text-muted">Auto-synced by the items editor above. Edit manually for advanced use.</small>
            </div>
            <div>
                <label class="form-label" style="font-size:12px;color:var(--fe-text-m);">Section Settings JSON</label>
                <textarea class="form-control json-area js-settings-json" name="settings_json">{{ $settingsJson }}</textarea>
                <small class="text-muted">Auto-synced by the style panels above. Common keys: background, accent, text_color, heading_color, spacing.</small>
            </div>
        </div>
    </details>
</div>

<div class="save-row" style="margin-top:4px;">
    <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> {{ $submitLabel ?? 'Save Section' }}</button>
</div>

@once
@push('scripts')
<script>
window.pageBuilderLayoutExamples = @json($layoutExamples);
window.pageBuilderLayoutGuides   = @json($layoutGuides);
window.schoolBrandColors         = @json($brandColors);

// Panel toggle
function sfToggle(head) {
    const body = head.nextElementSibling;
    const icon = head.querySelector('.sf-chevron');
    const open = !body.classList.contains('closed');
    body.classList.toggle('closed', open);
    if (icon) icon.style.transform = open ? 'rotate(-90deg)' : '';
}

// Color swatch <-> hex text sync
document.addEventListener('input', function(e) {
    if (e.target.matches('.js-color-sync')) {
        const targetId = e.target.dataset.target;
        const hex = document.getElementById(targetId);
        if (hex) { hex.value = e.target.value; hex.dispatchEvent(new Event('input', {bubbles:true})); }
    } else if (e.target.matches('.sf-color-wrap input[type="text"]')) {
        const wrap = e.target.closest('.sf-color-wrap');
        const swatch = wrap?.querySelector('input[type="color"]');
        if (swatch && /^#[0-9a-fA-F]{3,6}$/.test(e.target.value)) swatch.value = e.target.value;
    }
});

// Custom bg row visibility
document.addEventListener('change', function(e) {
    if (e.target.matches('.js-bg-select')) {
        const row = e.target.closest('form')?.querySelector('.js-custom-bg-row');
        if (row) row.classList.toggle('show', e.target.value === 'custom');
    }
});

// Layout card selection
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.js-layout-grid').forEach(function(grid) {
        const form = grid.closest('form');
        const typeInput = form?.querySelector('.js-layout-type');
        const guide = document.getElementById('sf-layout-guide');
        grid.querySelectorAll('.layout-card').forEach(function(card) {
            card.addEventListener('click', function() {
                grid.querySelectorAll('.layout-card').forEach(c => c.classList.remove('active'));
                card.classList.add('active');
                const layout = card.dataset.layout;
                if (typeInput) typeInput.value = layout;
                if (guide) guide.textContent = window.pageBuilderLayoutGuides[layout] || 'Choose the section layout.';
                // Trigger homepage-builder re-render if present
                const typeSelect = form?.querySelector('[name="type"]');
                if (typeSelect && typeSelect !== typeInput) {
                    typeSelect.value = layout;
                    typeSelect.dispatchEvent(new Event('change'));
                }
                // Re-render items editor via homepage-builder.js
                if (typeof window.__sfRenderItems === 'function') window.__sfRenderItems(form, layout);
            });
        });
    });
});
</script>
@endpush
@endonce
