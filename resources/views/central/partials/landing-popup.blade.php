{{-- Landing popup banner — rendered when Super Admin has an active popup.
     Image mode (photo does the talking) or text card (heading + body + CTA).
     Respects the per-visitor frequency via localStorage; ?preview_popup=ID
     bypasses that so admins can always check the look. --}}
@php
    $ppImage = $landingPopup->imageUrl();
    $ppUrl = $landingPopup->cta_url;
@endphp
<style>
    .shk-pop-overlay{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(8,14,10,.62);backdrop-filter:blur(3px)}
    .shk-pop-overlay.show{display:flex;animation:shkPopFade .25s ease}
    .shk-pop{position:relative;max-width:min(520px,94vw);max-height:88vh;animation:shkPopIn .32s cubic-bezier(.21,1.02,.55,1.01)}
    .shk-pop-close{position:absolute;top:-14px;right:-14px;z-index:3;width:36px;height:36px;border-radius:50%;border:0;cursor:pointer;background:#fff;color:#1E2521;font-size:16px;display:grid;place-items:center;box-shadow:0 8px 24px rgba(0,0,0,.35)}
    .shk-pop-close:hover{transform:scale(1.08)}
    .shk-pop-img{display:block;border-radius:14px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.4)}
    .shk-pop-img img{display:block;width:100%;max-height:78vh;object-fit:contain;background:#fff}
    .shk-pop-card{background:var(--warm,#FFF8EE);border-radius:16px;padding:34px 30px 30px;text-align:center;box-shadow:0 30px 80px rgba(0,0,0,.4);border-top:6px solid var(--orange,#F5A623)}
    .shk-pop-card h3{font-size:clamp(21px,4vw,27px);line-height:1.15;letter-spacing:-.02em;color:var(--navy,#2D6A4F);margin:0 0 12px;font-weight:900}
    .shk-pop-card p{font-size:15px;line-height:1.7;color:var(--muted,#66705F);margin:0 0 20px;white-space:pre-line}
    .shk-pop-cta{display:inline-flex;align-items:center;gap:8px;background:var(--navy,#2D6A4F);color:#fff;font-weight:800;font-size:14.5px;border-radius:999px;padding:12px 26px;text-decoration:none}
    .shk-pop-cta:hover{opacity:.92;color:#fff}
    .shk-pop-img-cta{position:absolute;left:50%;bottom:16px;transform:translateX(-50%);z-index:2;white-space:nowrap;box-shadow:0 10px 30px rgba(0,0,0,.3)}
    @keyframes shkPopFade{from{opacity:0}}
    @keyframes shkPopIn{from{opacity:0;transform:translateY(22px) scale(.96)}}
    @media(max-width:480px){.shk-pop-close{top:8px;right:8px}}
</style>
<div class="shk-pop-overlay" id="shkPopOverlay" role="dialog" aria-modal="true" aria-label="{{ $landingPopup->heading ?: 'Announcement' }}"
     data-key="{{ $landingPopup->dismissKey() }}" data-hours="{{ $landingPopup->frequency_hours }}"
     data-preview="{{ request('preview_popup') ? 1 : 0 }}">
    <div class="shk-pop">
        <button type="button" class="shk-pop-close" id="shkPopClose" aria-label="Close popup"><i class="bi bi-x-lg"></i></button>
        @if($ppImage)
            @if($ppUrl)<a href="{{ $ppUrl }}" class="shk-pop-img">@else<div class="shk-pop-img">@endif
                <img src="{{ $ppImage }}" alt="{{ $landingPopup->heading ?: $landingPopup->name }}">
            @if($ppUrl)</a>@else</div>@endif
            @if($ppUrl && $landingPopup->cta_label)
                <a href="{{ $ppUrl }}" class="shk-pop-cta shk-pop-img-cta">{{ $landingPopup->cta_label }} <i class="bi bi-arrow-right"></i></a>
            @endif
        @else
            <div class="shk-pop-card">
                @if($landingPopup->heading)<h3>{{ $landingPopup->heading }}</h3>@endif
                @if($landingPopup->body)<p>{{ $landingPopup->body }}</p>@endif
                @if($ppUrl && $landingPopup->cta_label)
                    <a href="{{ $ppUrl }}" class="shk-pop-cta">{{ $landingPopup->cta_label }} <i class="bi bi-arrow-right"></i></a>
                @endif
            </div>
        @endif
    </div>
</div>
<script>
(function () {
    const overlay = document.getElementById('shkPopOverlay');
    if (!overlay) return;
    const key = overlay.dataset.key;
    const hours = parseFloat(overlay.dataset.hours) || 0;
    const preview = overlay.dataset.preview === '1';

    // Respect the per-visitor frequency unless previewing from Super Admin.
    if (!preview && hours > 0) {
        try {
            const last = parseInt(localStorage.getItem(key), 10);
            if (last && (Date.now() - last) < hours * 3600 * 1000) return;
        } catch (e) { /* private mode — just show it */ }
    }

    function close() {
        overlay.classList.remove('show');
        try { localStorage.setItem(key, String(Date.now())); } catch (e) {}
        document.removeEventListener('keydown', onKey);
    }
    function onKey(e) { if (e.key === 'Escape') close(); }

    setTimeout(() => {
        overlay.classList.add('show');
        document.addEventListener('keydown', onKey);
    }, preview ? 300 : 1400);

    document.getElementById('shkPopClose').addEventListener('click', close);
    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
    // Following the offer link also counts as "seen"
    overlay.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
        try { localStorage.setItem(key, String(Date.now())); } catch (e) {}
    }));
})();
</script>
