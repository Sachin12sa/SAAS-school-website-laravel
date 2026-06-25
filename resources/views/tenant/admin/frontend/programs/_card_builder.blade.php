{{--
    Reusable repeatable image-card builder for a program content list
    (subjects, co-curricular, sports, music). Each card = title + description + image.

    Props: field (request name), label, singular, placeholder, hint, items
--}}
@php
    $singular    = $singular ?? 'Item';
    $placeholder = $placeholder ?? '';
    $hint        = $hint ?? '(each is a card with its own image — add, edit, or remove)';
    $cardItems   = collect($items ?? [])
        ->map(fn ($a) => is_array($a) ? $a : ['title' => $a, 'description' => '', 'image' => null])
        ->values();
@endphp
<div class="form-row-label">
    <label>{{ $label }} <span style="color:var(--fe-text-d);font-weight:400;">{{ $hint }}</span></label>
    <div id="{{ $field }}-builder">
        @foreach($cardItems as $index => $item)
            <div class="section-row" data-card-row>
                <div class="section-row-head">
                    <span class="section-row-title">{{ $singular }} {{ $index + 1 }}</span>
                    <button type="button" class="section-remove" data-remove-card><i class="fas fa-trash"></i> Remove</button>
                </div>
                <div class="prog-grid">
                    <div class="form-row-label"><label>Title</label><input type="text" name="{{ $field }}[{{ $index }}][title]" class="form-control" value="{{ $item['title'] ?? '' }}" placeholder="{{ $placeholder }}"></div>
                    <div class="form-row-label"><label>Short Description</label><input type="text" name="{{ $field }}[{{ $index }}][description]" class="form-control" value="{{ $item['description'] ?? '' }}" placeholder="Optional one-line description"></div>
                </div>
                <div class="form-row-label">
                    <label>Image</label>
                    <input type="hidden" name="{{ $field }}[{{ $index }}][existing_image]" value="{{ $item['image'] ?? '' }}">
                    <input type="file" name="{{ $field }}[{{ $index }}][image]" class="form-control" accept="image/*" data-optimize-image>
                    @if(!empty($item['image']))<img src="{{ url('storage/'.$item['image']) }}" class="cover-prev" style="margin-top:8px;" alt="{{ $item['title'] ?? '' }}">@endif
                </div>
            </div>
        @endforeach
    </div>
    <button type="button" class="section-add" data-add-card="{{ $field }}" style="margin-top:10px;"><i class="fas fa-plus"></i> Add {{ $singular }}</button>
    <template id="{{ $field }}-template">
        <div class="section-row" data-card-row>
            <div class="section-row-head">
                <span class="section-row-title">New {{ $singular }}</span>
                <button type="button" class="section-remove" data-remove-card><i class="fas fa-trash"></i> Remove</button>
            </div>
            <div class="prog-grid">
                <div class="form-row-label"><label>Title</label><input type="text" name="{{ $field }}[__INDEX__][title]" class="form-control" placeholder="{{ $placeholder }}"></div>
                <div class="form-row-label"><label>Short Description</label><input type="text" name="{{ $field }}[__INDEX__][description]" class="form-control" placeholder="Optional one-line description"></div>
            </div>
            <div class="form-row-label">
                <label>Image</label>
                <input type="hidden" name="{{ $field }}[__INDEX__][existing_image]" value="">
                <input type="file" name="{{ $field }}[__INDEX__][image]" class="form-control" accept="image/*" data-optimize-image>
            </div>
        </div>
    </template>
</div>
