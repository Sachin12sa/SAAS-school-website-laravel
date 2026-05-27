@php
    $cookieEnabled  = \App\Models\SiteSetting::get('cookie_consent_enabled', 'disabled');
    if ($cookieEnabled !== 'enabled') return;

    $position    = \App\Models\SiteSetting::get('cookie_consent_position', 'bottom');
    $style       = \App\Models\SiteSetting::get('cookie_consent_style', 'banner');
    $title       = \App\Models\SiteSetting::get('cookie_consent_title', 'We use cookies');
    $text        = \App\Models\SiteSetting::get('cookie_consent_text', 'We use cookies to improve your experience on our website. By accepting, you agree to our use of cookies.');
    $acceptText  = \App\Models\SiteSetting::get('cookie_consent_accept_text', 'Accept All');
    $showReject  = \App\Models\SiteSetting::get('cookie_consent_show_reject', 'enabled');
    $rejectText  = \App\Models\SiteSetting::get('cookie_consent_reject_text', 'Reject Non-Essential');
    $privacyUrl  = \App\Models\SiteSetting::get('privacy_policy_url', '');
    $termsUrl    = \App\Models\SiteSetting::get('terms_url', '');
@endphp

<div id="cc-banner"
     class="cc-banner cc-style--{{ $style }} cc-pos--{{ $position }}"
     role="dialog"
     aria-label="Cookie consent"
     aria-live="polite"
     style="display:none;">
    @if($style === 'modal')
    <div class="cc-modal-overlay" id="cc-overlay"></div>
    <div class="cc-modal-box">
    @endif

    <div class="cc-inner">
        <div class="cc-body">
            @if($title)
                <p class="cc-title">{{ $title }}</p>
            @endif
            <p class="cc-text">
                {!! nl2br(e($text)) !!}
                @if($privacyUrl || $termsUrl)
                    <span class="cc-links">
                        @if($privacyUrl) <a href="{{ $privacyUrl }}" target="_blank" rel="noopener">Privacy Policy</a>@endif
                        @if($privacyUrl && $termsUrl) &middot; @endif
                        @if($termsUrl) <a href="{{ $termsUrl }}" target="_blank" rel="noopener">Terms</a>@endif
                    </span>
                @endif
            </p>
        </div>
        <div class="cc-actions">
            <button type="button" class="cc-btn cc-accept" id="cc-accept">{{ $acceptText }}</button>
            @if($showReject === 'enabled')
                <button type="button" class="cc-btn cc-reject" id="cc-reject">{{ $rejectText }}</button>
            @endif
        </div>
    </div>

    @if($style === 'modal')
    </div>
    @endif
</div>

<style>
#cc-banner { box-sizing:border-box; font-family:inherit; z-index:99999; }

/* ── Banner (full-width) ──────────────────────────────────── */
.cc-style--banner {
    background:#1e293b;
    bottom:0; left:0; right:0;
    position:fixed;
    padding:14px 24px;
}
.cc-style--banner.cc-pos--top { bottom:auto; top:0; }
.cc-style--banner .cc-inner {
    align-items:center;
    display:flex;
    flex-wrap:wrap;
    gap:14px;
    justify-content:space-between;
    max-width:1200px;
    margin:0 auto;
}
.cc-style--banner .cc-body { flex:1 1 300px; }
.cc-style--banner .cc-actions { display:flex; gap:10px; flex-shrink:0; }

/* ── Compact (corner) ────────────────────────────────────── */
.cc-style--compact {
    background:#1e293b;
    border-radius:12px;
    bottom:18px; right:18px;
    box-shadow:0 8px 32px rgba(0,0,0,.35);
    max-width:340px;
    position:fixed;
    padding:18px;
}
.cc-style--compact.cc-pos--top { bottom:auto; top:18px; }
.cc-style--compact .cc-inner { display:block; }
.cc-style--compact .cc-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }

/* ── Modal (centered) ────────────────────────────────────── */
.cc-style--modal { position:fixed; inset:0; display:flex; align-items:center; justify-content:center; }
.cc-modal-overlay { background:rgba(0,0,0,.5); inset:0; position:fixed; }
.cc-modal-box {
    background:#fff;
    border-radius:14px;
    box-shadow:0 20px 60px rgba(0,0,0,.25);
    max-width:480px;
    padding:28px;
    position:relative;
    width:90%;
    z-index:1;
}
.cc-style--modal .cc-inner { display:block; }
.cc-style--modal .cc-title { color:#0f172a; }
.cc-style--modal .cc-text { color:#475569; }
.cc-style--modal .cc-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:16px; }

/* ── Shared text ─────────────────────────────────────────── */
.cc-title { color:#f1f5f9; font-size:14px; font-weight:700; margin:0 0 4px; }
.cc-text  { color:#94a3b8; font-size:13px; line-height:1.5; margin:0; }
.cc-links { display:block; margin-top:4px; }
.cc-links a { color:#60a5fa; font-size:12px; text-decoration:underline; }

/* ── Buttons ─────────────────────────────────────────────── */
.cc-btn {
    border:0;
    border-radius:6px;
    cursor:pointer;
    font-size:13px;
    font-weight:700;
    padding:9px 18px;
    transition:opacity .15s;
    white-space:nowrap;
}
.cc-btn:hover { opacity:.85; }
.cc-accept { background:#3b82f6; color:#fff; }
.cc-reject { background:rgba(255,255,255,.1); color:#94a3b8; }
.cc-style--modal .cc-accept { background:#1d4ed8; }
.cc-style--modal .cc-reject { background:#f1f5f9; color:#475569; }

@media(max-width:600px){
    .cc-style--banner .cc-inner { flex-direction:column; align-items:flex-start; }
    .cc-style--compact { right:10px; left:10px; max-width:none; }
}
</style>

<script>
(function(){
    var KEY = 'cc_consent';
    var banner = document.getElementById('cc-banner');
    if (!banner) return;

    var stored = null;
    try { stored = JSON.parse(localStorage.getItem(KEY)); } catch(e){}

    // Hide if already answered within 365 days
    if (stored && stored.ts && (Date.now() - stored.ts < 365 * 24 * 3600 * 1000)) return;

    banner.style.display = '';

    function dismiss(accepted) {
        try { localStorage.setItem(KEY, JSON.stringify({accepted: accepted, ts: Date.now()})); } catch(e){}
        banner.style.transition = 'opacity .3s';
        banner.style.opacity = '0';
        setTimeout(function(){ banner.style.display = 'none'; }, 320);
    }

    var btnAccept = document.getElementById('cc-accept');
    var btnReject = document.getElementById('cc-reject');
    var overlay   = document.getElementById('cc-overlay');

    if (btnAccept) btnAccept.addEventListener('click', function(){ dismiss(true); });
    if (btnReject) btnReject.addEventListener('click', function(){ dismiss(false); });
    if (overlay)   overlay.addEventListener('click', function(){ dismiss(false); });
})();
</script>
