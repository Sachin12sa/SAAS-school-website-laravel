{{-- Landing popup banner — rendered when Super Admin has an active popup.
     Image mode (photo, optional caption bar with heading + CTA) or text
     card (spark medallion + badge + heading + body + CTA). Respects the
     per-visitor frequency via localStorage; ?preview_popup=ID bypasses. --}}
@php
    $ppImage = $landingPopup->imageUrl();
    $ppUrl = $landingPopup->cta_url;
    $ppHasFooter = $ppImage && ($landingPopup->heading || ($ppUrl && $landingPopup->cta_label));
@endphp
<style>
    .shk-pop-overlay{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:22px;background:rgba(8,14,10,.64);backdrop-filter:blur(4px)}
    .shk-pop-overlay.show{display:flex;animation:shkPopFade .25s ease}
    .shk-pop{position:relative;max-width:min(520px,94vw);max-height:88vh;animation:shkPopIn .38s cubic-bezier(.21,1.02,.55,1.01)}
    .shk-pop-close{position:absolute;top:-15px;right:-15px;z-index:5;width:38px;height:38px;border-radius:50%;border:0;cursor:pointer;background:#fff;color:#1E2521;font-size:16px;display:grid;place-items:center;box-shadow:0 8px 24px rgba(0,0,0,.35);transition:transform .15s}
    .shk-pop-close:hover{transform:scale(1.1) rotate(90deg)}
    /* ── image mode ── */
    .shk-pop-imgwrap{border-radius:16px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.42);background:#fff}
    .shk-pop-imgwrap a.img,.shk-pop-imgwrap div.img{display:block}
    .shk-pop-imgwrap img{display:block;width:100%;max-height:66vh;object-fit:contain;background:#fff}
    .shk-pop-imgfoot{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:14px 18px;background:var(--warm,#FFF8EE);border-top:4px solid var(--orange,#F5A623)}
    .shk-pop-imgfoot b{font-size:15.5px;color:var(--navy,#2D6A4F);line-height:1.3}
    /* ── text card mode ── */
    .shk-pop-card{position:relative;background:var(--warm,#FFF8EE);border-radius:20px;padding:46px 32px 30px;text-align:center;box-shadow:0 30px 80px rgba(0,0,0,.42);overflow:hidden}
    .shk-pop-card::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.5;background:radial-gradient(circle at 12% 22%,color-mix(in srgb,var(--orange,#F5A623) 38%,transparent) 0 4px,transparent 5px),radial-gradient(circle at 88% 16%,color-mix(in srgb,var(--navy,#2D6A4F) 30%,transparent) 0 5px,transparent 6px),radial-gradient(circle at 7% 82%,color-mix(in srgb,var(--navy,#2D6A4F) 26%,transparent) 0 4px,transparent 5px),radial-gradient(circle at 93% 78%,color-mix(in srgb,var(--orange,#F5A623) 34%,transparent) 0 6px,transparent 7px)}
    .shk-pop-card::after{content:'';position:absolute;left:0;right:0;top:0;height:7px;background:linear-gradient(90deg,var(--navy,#2D6A4F),var(--orange,#F5A623))}
    .shk-pop-card>*{position:relative;z-index:2}
    .shk-pop-spark{position:absolute;top:-1px;left:50%;transform:translateX(-50%);z-index:4;width:58px;height:58px;border-radius:0 0 999px 999px;background:linear-gradient(150deg,var(--orange,#F5A623),color-mix(in srgb,var(--orange,#F5A623) 60%,#c47a00));display:grid;place-items:center;color:#fff;font-size:24px;box-shadow:0 10px 26px -8px color-mix(in srgb,var(--orange,#F5A623) 70%,transparent)}
    .shk-pop-badge{display:inline-block;font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--navy,#2D6A4F);background:color-mix(in srgb,var(--orange,#F5A623) 18%,transparent);border:1px dashed color-mix(in srgb,var(--navy,#2D6A4F) 35%,transparent);border-radius:999px;padding:6px 15px;margin:14px 0 14px}
    .shk-pop-card h3{font-size:clamp(23px,4.4vw,30px);line-height:1.12;letter-spacing:-.02em;color:var(--navy,#2D6A4F);margin:0 0 12px;font-weight:900}
    .shk-pop-card p{font-size:15px;line-height:1.7;color:var(--muted,#66705F);margin:0 auto 22px;max-width:40ch;white-space:pre-line}
    .shk-pop-cta{display:inline-flex;align-items:center;gap:9px;background:var(--navy,#2D6A4F);color:#fff;font-weight:800;font-size:14.5px;border-radius:999px;padding:13px 30px;text-decoration:none;box-shadow:0 12px 28px -10px color-mix(in srgb,var(--navy,#2D6A4F) 75%,transparent);transition:transform .15s}
    .shk-pop-cta:hover{transform:translateY(-2px);color:#fff}
    .shk-pop-cta.sm{padding:10px 20px;font-size:13px;flex:0 0 auto}
    .shk-pop-later{display:block;margin:14px auto 0;background:none;border:0;cursor:pointer;font:inherit;font-size:12.5px;font-weight:700;color:var(--muted,#66705F);text-decoration:underline;text-underline-offset:3px}
    .shk-pop-later:hover{color:var(--navy,#2D6A4F)}
    @keyframes shkPopFade{from{opacity:0}}
    @keyframes shkPopIn{from{opacity:0;transform:translateY(26px) scale(.95)}}
    @media(max-width:480px){.shk-pop-close{top:-12px;right:2px}.shk-pop-card{padding:44px 20px 24px}.shk-pop-imgfoot{flex-direction:column;text-align:center}}
</style>
<div class="shk-pop-overlay" id="shkPopOverlay" role="dialog" aria-modal="true" aria-label="{{ $landingPopup->heading ?: 'Announcement' }}"
     data-key="{{ $landingPopup->dismissKey() }}" data-hours="{{ $landingPopup->frequency_hours }}"
     data-preview="{{ request('preview_popup') ? 1 : 0 }}">
    <div class="shk-pop">
        <button type="button" class="shk-pop-close" id="shkPopClose" aria-label="Close popup"><i class="bi bi-x-lg"></i></button>
        @if($ppImage)
            <div class="shk-pop-imgwrap">
                @if($ppUrl)<a href="{{ $ppUrl }}" class="img">@else<div class="img">@endif
                    <img src="{{ $ppImage }}" alt="{{ $landingPopup->heading ?: $landingPopup->name }}">
                @if($ppUrl)</a>@else</div>@endif
                @if($ppHasFooter)
                    <div class="shk-pop-imgfoot">
                        <b>{{ $landingPopup->heading ?: $landingPopup->badge }}</b>
                        @if($ppUrl && $landingPopup->cta_label)
                            <a href="{{ $ppUrl }}" class="shk-pop-cta sm">{{ $landingPopup->cta_label }} <i class="bi bi-arrow-right"></i></a>
                        @endif
                    </div>
                @endif
            </div>
        @else
            <div class="shk-pop-card">
                <span class="shk-pop-spark"><i class="bi bi-stars"></i></span>
                @if($landingPopup->badge)<span class="shk-pop-badge">{{ $landingPopup->badge }}</span>@else<div style="height:16px"></div>@endif
                @if($landingPopup->heading)<h3>{{ $landingPopup->heading }}</h3>@endif
                @if($landingPopup->body)<p>{{ $landingPopup->body }}</p>@endif
                @if($ppUrl && $landingPopup->cta_label)
                    <a href="{{ $ppUrl }}" class="shk-pop-cta">{{ $landingPopup->cta_label }} <i class="bi bi-arrow-right"></i></a>
                @endif
                <button type="button" class="shk-pop-later" data-pop-later>No thanks, maybe later</button>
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
    overlay.querySelector('[data-pop-later]')?.addEventListener('click', close);
    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
    // Following the offer link also counts as "seen"
    overlay.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
        try { localStorage.setItem(key, String(Date.now())); } catch (e) {}
    }));
})();
</script>
