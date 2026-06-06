@php
    $question = $question ?? null;
@endphp

<div class="mt-4 rounded-xl p-4" style="background:#0b0b10;border:1px solid rgba(255,255,255,.06)">
    <div class="mb-3">
        <div class="text-sm font-semibold" style="color:#e8e8f0">Question Image</div>
        <div class="text-xs mt-1" style="color:#6b6b80">Upload an image or paste an external image URL. Uploaded image takes priority.</div>
    </div>

    @if($question?->question_image_src)
        <div class="mb-4">
            <img src="{{ $question->question_image_src }}" alt="{{ $question->question_image_alt ?: 'Question image' }}"
                class="rounded-lg max-w-full" style="max-height:220px;border:1px solid rgba(255,255,255,.08)">
            <label class="mt-3 flex items-center gap-2 text-xs" style="color:#ff8a8a">
                <input type="checkbox" name="remove_question_image" value="1">
                Remove current image
            </label>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Upload Image</span>
            <input type="file" name="question_image" accept="image/jpeg,image/png,image/webp,image/gif"
                class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Image URL</span>
            <input name="question_image_url" value="{{ old('question_image_url', $question?->question_image_url) }}" placeholder="https://..."
                class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
    </div>

    <label class="block mt-4">
        <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Image Alt Text</span>
        <input name="question_image_alt" value="{{ old('question_image_alt', $question?->question_image_alt) }}" placeholder="Short description for accessibility"
            class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    </label>
</div>
