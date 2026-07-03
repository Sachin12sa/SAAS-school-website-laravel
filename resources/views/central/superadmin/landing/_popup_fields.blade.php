{{-- Shared create/edit fields for a landing popup. $popup is null on create. --}}
<div class="pp-grid">
    <div>
        <label class="pp-label">Internal name (only you see this)</label>
        <input type="text" name="name" class="pp-input" required maxlength="120"
               value="{{ old('name', $popup?->name) }}" placeholder="e.g. Dashain Offer 2082">
    </div>
    <div>
        <label class="pp-label">Popup image (optional — makes it an image popup)</label>
        <input type="file" name="image" class="pp-file" accept="image/*">
        @if($popup?->image_path)
            <label style="display:flex;align-items:center;gap:7px;margin-top:8px;font-size:12px;color:#A7A59D;cursor:pointer">
                <input type="checkbox" name="remove_image" value="1"> Remove current image (switch to text card)
            </label>
        @else
            <div class="pp-help" style="margin-top:6px">Recommended around 900×600px, under 4&nbsp;MB.</div>
        @endif
    </div>
    <div>
        <label class="pp-label">Badge (small label above the heading, optional)</label>
        <input type="text" name="badge" class="pp-input" maxlength="80"
               value="{{ old('badge', $popup?->badge) }}" placeholder="e.g. Limited Offer · Notice · New">
    </div>
    <div>
        <label class="pp-label">Heading (text card)</label>
        <input type="text" name="heading" class="pp-input" maxlength="255"
               value="{{ old('heading', $popup?->heading) }}" placeholder="e.g. 20% off yearly plans this Dashain!">
    </div>
    <div>
        <label class="pp-label">Message (text card)</label>
        <textarea name="body" class="pp-text" maxlength="2000"
                  placeholder="Short message shown under the heading…">{{ old('body', $popup?->body) }}</textarea>
    </div>
    <div>
        <label class="pp-label">Button label (optional)</label>
        <input type="text" name="cta_label" class="pp-input" maxlength="80"
               value="{{ old('cta_label', $popup?->cta_label) }}" placeholder="e.g. Claim the offer">
    </div>
    <div>
        <label class="pp-label">Button / image link (optional)</label>
        <input type="text" name="cta_url" class="pp-input" maxlength="255"
               value="{{ old('cta_url', $popup?->cta_url) }}" placeholder="e.g. /plans or https://…">
        <div class="pp-help" style="margin-top:6px">On an image popup, clicking the image opens this link.</div>
    </div>
    <div>
        <label class="pp-label">Show from (optional)</label>
        <input type="datetime-local" name="starts_at" class="pp-input"
               value="{{ old('starts_at', $popup?->starts_at?->format('Y-m-d\TH:i')) }}">
    </div>
    <div>
        <label class="pp-label">Show until (optional)</label>
        <input type="datetime-local" name="ends_at" class="pp-input"
               value="{{ old('ends_at', $popup?->ends_at?->format('Y-m-d\TH:i')) }}">
        <div class="pp-help" style="margin-top:6px">Leave both empty to run until you disable it.</div>
    </div>
    <div>
        <label class="pp-label">Show again after (hours per visitor)</label>
        <input type="number" name="frequency_hours" class="pp-input" min="0" max="720" required
               value="{{ old('frequency_hours', $popup?->frequency_hours ?? 24) }}">
        <div class="pp-help" style="margin-top:6px">Once a visitor closes it, wait this many hours before showing it to them again. 0 = every visit.</div>
    </div>
    <div>
        <label class="pp-label">Status</label>
        <label class="pp-check">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $popup?->is_active) ? 'checked' : '' }}>
            Active — show on the landing page (turns any other active popup off)
        </label>
    </div>

    {{-- ── Live preview — mirrors the real landing popup, updates as you type ── --}}
    <div style="grid-column:1/-1" data-ppv data-image="{{ $popup?->imageUrl() ?? '' }}">
        <label class="pp-label">Live preview — updates as you type</label>
        <div class="ppv-stage">
            <div class="ppv-pop">
                <span class="ppv-close"><i class="bi bi-x-lg"></i></span>
                <div class="ppv-imgwrap" hidden>
                    <img class="ppv-img" src="" alt="">
                    <div class="ppv-imgfoot" hidden>
                        <b data-ppv-imghead></b>
                        <span class="ppv-cta sm" data-ppv-imgcta hidden></span>
                    </div>
                </div>
                <div class="ppv-card">
                    <span class="ppv-spark"><i class="bi bi-stars"></i></span>
                    <span class="ppv-badge" data-ppv-badge hidden></span>
                    <h3 data-ppv-heading>Your heading appears here</h3>
                    <p data-ppv-body hidden></p>
                    <span class="ppv-cta" data-ppv-cta hidden></span>
                    <span class="ppv-later">No thanks, maybe later</span>
                </div>
            </div>
        </div>
    </div>
</div>
