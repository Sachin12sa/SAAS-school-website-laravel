@php
    $block = $block ?? null;
    $settingsJson = old('settings_json', $settingsJson ?? '{}');
    $extraJson = old('extra_json', $extraJson ?? '{}');
    $layoutGuides = $layoutGuides ?? [];
    $layoutExamples = $layoutExamples ?? [];
@endphp
<div class="add-grid">
    <div>
        <label class="form-label">Layout <span class="req">*</span></label>
        <select class="form-control js-layout-select" name="type" required>
            @foreach($layouts as $key => $label)
                <option value="{{ $key }}" @selected(old('type', $block?->type ?? 'image_text') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <small class="text-muted js-layout-guide">{{ $layoutGuides[old('type', $block?->type ?? 'image_left')] ?? 'Choose the section layout.' }}</small>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
            <button type="button" class="btn btn-outline btn-sm js-use-preset"><i class="bi bi-magic"></i> Use setup form</button>
            <button type="button" class="btn btn-outline btn-sm js-clear-json"><i class="bi bi-eraser"></i> Clear items</button>
        </div>
    </div>
    <div>
        <label class="form-label">Order</label>
        <input class="form-control" type="number" min="0" name="order" value="{{ old('order', $block?->display_order ?? 1) }}">
    </div>
    <div>
        <label class="form-label">Title</label>
        <input class="form-control" name="title" value="{{ old('title', $block?->title) }}" placeholder="Section heading">
    </div>
    <div>
        <label class="form-label">Subtitle / Badge</label>
        <input class="form-control" name="subtitle" value="{{ old('subtitle', $block?->subtitle) }}" placeholder="Short subtitle or badge">
    </div>
    <div style="grid-column:1/-1">
        <label class="form-label">Content</label>
        <textarea class="form-control" rows="6" name="content" placeholder="Main section content. HTML is allowed.">{{ old('content', $block?->content) }}</textarea>
    </div>
    <div>
        <label class="form-label">Section Image</label>
        <input class="form-control" type="file" name="image_path" accept="image/*">
        @if($block?->image_url)<img src="{{ $block->image_url }}" alt="" style="max-height:74px;margin-top:8px;border-radius:8px;">@endif
    </div>
    <div>
        <label class="form-label">Published</label>
        <div class="toggle-wrap">
            <label class="toggle"><input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $block?->is_visible ?? true))><span class="toggle-slider"></span></label>
            <span class="text-muted">Show on website</span>
        </div>
    </div>
    <div>
        <label class="form-label">Button Text</label>
        <input class="form-control" name="button_text" value="{{ old('button_text', $block?->button_text) }}" placeholder="Learn More">
    </div>
    <div>
        <label class="form-label">Button URL</label>
        <input class="form-control" name="button_url" value="{{ old('button_url', $block?->button_url) }}" placeholder="/admissions">
    </div>
    <div style="grid-column:1/-1">
        <label class="form-label">Structured Items JSON</label>
        <textarea class="form-control json-area js-extra-json" name="extra_json">{{ $extraJson }}</textarea>
        <small class="text-muted">Auto-filled by layout presets. Use it for cards, stats, steps, routes, tabs, limits, and data-source options.</small>
    </div>
    <div style="grid-column:1/-1">
        <label class="form-label">Section Settings JSON</label>
        <textarea class="form-control json-area js-settings-json" name="settings_json">{{ $settingsJson }}</textarea>
        <small class="text-muted">Common options: background, accent, text_color, card_color, layout, image_alt.</small>
    </div>
</div>
<div class="save-row">
    <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> {{ $submitLabel ?? 'Save Section' }}</button>
</div>

@once
@push('scripts')
<script>
window.pageBuilderLayoutExamples = @json($layoutExamples);
window.pageBuilderLayoutGuides = @json($layoutGuides);

function prettyJson(value) {
    if (!value || (Array.isArray(value) && value.length === 0)) return '{}';
    return JSON.stringify(value, null, 4);
}

function setupSectionPresetForms() {
    document.querySelectorAll('form').forEach(function(form) {
        const select = form.querySelector('.js-layout-select');
        const guide = form.querySelector('.js-layout-guide');
        const extra = form.querySelector('.js-extra-json');
        const settings = form.querySelector('.js-settings-json');
        const preset = form.querySelector('.js-use-preset');
        const clear = form.querySelector('.js-clear-json');
        if (!select || select.dataset.ready === '1') return;
        select.dataset.ready = '1';

        function refreshGuide() {
            if (guide) guide.textContent = window.pageBuilderLayoutGuides[select.value] || 'Choose the section layout.';
        }

        function applyPreset(force) {
            const example = window.pageBuilderLayoutExamples[select.value] || {};
            if (extra && (force || extra.value.trim() === '' || extra.value.trim() === '{}' || extra.value.includes('"items": []'))) {
                extra.value = prettyJson(example.extra || {});
            }
            if (settings && (force || settings.value.trim() === '' || settings.value.trim() === '{}')) {
                settings.value = prettyJson(example.settings || {});
            }
            refreshGuide();
        }

        select.addEventListener('change', function(){ applyPreset(false); });
        if (preset) preset.addEventListener('click', function(){ applyPreset(true); });
        if (clear) clear.addEventListener('click', function(){ if (extra) extra.value = '{}'; });
        refreshGuide();
    });
}

document.addEventListener('DOMContentLoaded', setupSectionPresetForms);
</script>
@endpush
@endonce
