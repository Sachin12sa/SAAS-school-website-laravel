@php
    $isEnabled = ($settings['popup_enabled'] ?? 'disabled') === 'enabled';
    $title = trim((string)($settings['popup_title'] ?? ''));
    $highlight = trim((string)($settings['popup_highlight'] ?? ''));
    $style = $settings['popup_style'] ?? ((tenant('website_template') ?? 'template_1') === 'template_2' ? 'aurora' : 'school');
    $frequency = $settings['popup_frequency'] ?? 'once';
    $delay = max(0, min(30, (int)($settings['popup_delay'] ?? 1)));
    $features = collect(explode('|', $settings['popup_features'] ?? ''))
        ->map(fn ($item) => trim($item))
        ->filter()
        ->values();
@endphp

@if($isEnabled && ($title || $highlight))
<div class="site-popup site-popup-{{ $style }}" data-site-popup data-popup-frequency="{{ $frequency }}" data-popup-delay="{{ $delay }}" hidden>
    <div class="site-popup-backdrop" data-site-popup-close></div>
    <section class="site-popup-card" role="dialog" aria-modal="true" aria-labelledby="site-popup-title">
        <button type="button" class="site-popup-close" data-site-popup-close aria-label="Close popup">x</button>

        <div class="site-popup-head">
            <div class="site-popup-school">
                @if(!empty($settings['logo']))
                    <img src="{{ url('storage/'.$settings['logo']) }}" alt="{{ $settings['cms_title'] ?? tenant('name') }}">
                @else
                    <span>{{ strtoupper(substr($settings['cms_title'] ?? tenant('name'), 0, 1)) }}</span>
                @endif
                <strong>{{ $settings['cms_title'] ?? tenant('name') }}</strong>
            </div>
            @if(!empty($settings['popup_badge']))
                <span class="site-popup-badge">{{ $settings['popup_badge'] }}</span>
            @endif
        </div>

        <h2 id="site-popup-title">
            {{ $title }}
            @if($highlight)
                <span>{{ $highlight }}</span>
            @endif
        </h2>

        @if(!empty($settings['popup_description']))
            <p class="site-popup-copy">{{ $settings['popup_description'] }}</p>
        @endif

        @if($features->isNotEmpty())
            <div class="site-popup-chips">
                @foreach($features as $feature)
                    <span>{{ $feature }}</span>
                @endforeach
            </div>
        @endif

        @if(!empty($settings['popup_notice_label']) || !empty($settings['popup_notice_text']))
            <div class="site-popup-notice">
                @if(!empty($settings['popup_notice_label']))
                    <small>{{ $settings['popup_notice_label'] }}</small>
                @endif
                @if(!empty($settings['popup_notice_text']))
                    <strong>{{ $settings['popup_notice_text'] }}</strong>
                @endif
            </div>
        @endif

        <div class="site-popup-actions">
            @if(!empty($settings['popup_primary_text']))
                <a class="site-popup-primary" href="{{ $settings['popup_primary_url'] ?? '/admissions' }}">{{ $settings['popup_primary_text'] }}</a>
            @endif
            @if(!empty($settings['popup_secondary_text']))
                <a class="site-popup-secondary" href="{{ $settings['popup_secondary_url'] ?? '/' }}">{{ $settings['popup_secondary_text'] }}</a>
            @endif
        </div>
    </section>
</div>

<style>
    .site-popup[hidden]{display:none!important}.site-popup{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;padding:22px}.site-popup-backdrop{position:absolute;inset:0;background:rgba(5,10,20,.72);backdrop-filter:blur(10px)}.site-popup-card{position:relative;width:min(680px,100%);border-radius:26px;overflow:hidden;background:#fff;color:#101b2d;box-shadow:0 40px 120px rgba(0,0,0,.35);padding:34px}.site-popup-close{position:absolute;top:18px;right:18px;width:42px;height:42px;border-radius:999px;border:1px solid rgba(255,255,255,.22);background:rgba(13,27,46,.85);color:#fff;font-size:18px;font-weight:800;cursor:pointer}.site-popup-head{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:24px}.site-popup-school{display:inline-flex;align-items:center;gap:12px;border:1px solid rgba(13,27,46,.12);border-radius:999px;padding:8px 13px;background:rgba(13,27,46,.04)}.site-popup-school img,.site-popup-school span{width:34px;height:34px;border-radius:999px;object-fit:cover;display:grid;place-items:center;background:#d8a91e;color:#0d1b2e;font-weight:900}.site-popup-badge{display:inline-flex;align-items:center;border-radius:999px;background:#d8a91e;color:#0d1b2e;padding:8px 14px;font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.14em}.site-popup h2{font:700 clamp(32px,5vw,48px)/1.04 Georgia,serif;margin:0 0 16px;color:#0d1b2e}.site-popup h2 span{display:block;color:#d8a91e}.site-popup-copy{margin:0;color:#64748b;font-size:17px;line-height:1.7}.site-popup-chips{display:flex;gap:10px;flex-wrap:wrap;margin:24px 0}.site-popup-chips span{border:1px solid #dfe6f0;background:#f5f7fb;border-radius:999px;padding:9px 13px;font-size:13px;font-weight:800;color:#24304a}.site-popup-notice{border-left:4px solid #d8a91e;border-radius:12px;background:linear-gradient(90deg,rgba(216,169,30,.13),rgba(216,169,30,.03));padding:16px 18px;margin:18px 0}.site-popup-notice small{display:block;text-transform:uppercase;letter-spacing:.16em;color:#b68a12;font-size:11px;font-weight:900;margin-bottom:6px}.site-popup-notice strong{display:block;color:#1c2940;font-size:16px}.site-popup-actions{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:24px}.site-popup-actions a{display:inline-flex;justify-content:center;align-items:center;border-radius:14px;padding:15px 20px;text-decoration:none;font-weight:900}.site-popup-primary{background:#d8a91e;color:#0d1b2e;box-shadow:0 18px 34px rgba(216,169,30,.25)}.site-popup-secondary{background:#fff;color:#0d1b2e;border:1px solid #dfe6f0}.site-popup-aurora .site-popup-card{background:linear-gradient(145deg,hsl(var(--plus-violet,270 70% 45%)/.28),hsl(var(--plus-indigo,245 60% 12%)/.94),hsl(var(--plus-abyss,240 50% 4%)));border:1px solid hsl(var(--plus-cyan,190 95% 55%)/.28);color:hsl(var(--plus-mist,250 40% 85%));box-shadow:0 0 90px hsl(var(--plus-cyan,190 95% 55%)/.22),0 42px 120px rgba(0,0,0,.55)}.site-popup-aurora .site-popup-school{background:hsl(var(--plus-indigo,245 60% 12%)/.58);border-color:hsl(var(--plus-cyan,190 95% 55%)/.22)}.site-popup-aurora .site-popup-badge,.site-popup-aurora .site-popup-primary{background:linear-gradient(90deg,hsl(var(--plus-cyan,190 95% 55%)),hsl(var(--plus-emerald,160 75% 50%)));color:hsl(var(--plus-abyss,240 50% 4%))}.site-popup-aurora h2{color:hsl(var(--plus-mist,250 40% 85%));font-family:var(--font-display,Georgia,serif);font-weight:300}.site-popup-aurora h2 span{background:linear-gradient(90deg,hsl(var(--plus-cyan,190 95% 55%)),hsl(var(--plus-emerald,160 75% 50%)),hsl(var(--plus-violet-glow,280 90% 65%)));-webkit-background-clip:text;background-clip:text;color:transparent}.site-popup-aurora .site-popup-copy{color:hsl(var(--plus-mist,250 40% 85%)/.65)}.site-popup-aurora .site-popup-chips span{background:hsl(var(--plus-indigo,245 60% 12%)/.6);border-color:hsl(var(--plus-cyan,190 95% 55%)/.18);color:hsl(var(--plus-mist,250 40% 85%)/.86)}.site-popup-aurora .site-popup-notice{background:hsl(var(--plus-cyan,190 95% 55%)/.08);border-left-color:hsl(var(--plus-cyan,190 95% 55%))}.site-popup-aurora .site-popup-notice small{color:hsl(var(--plus-cyan,190 95% 55%))}.site-popup-aurora .site-popup-notice strong{color:hsl(var(--plus-mist,250 40% 85%))}.site-popup-aurora .site-popup-secondary{background:hsl(var(--plus-indigo,245 60% 12%)/.38);border-color:hsl(var(--plus-mist,250 40% 85%)/.16);color:hsl(var(--plus-mist,250 40% 85%))}.site-popup-compact .site-popup-card{max-width:520px;padding:30px}.site-popup-compact .site-popup-chips,.site-popup-compact .site-popup-notice{display:none}@media(max-width:620px){.site-popup-card{padding:28px 20px;border-radius:22px}.site-popup-head{align-items:flex-start;flex-direction:column}.site-popup-actions{grid-template-columns:1fr}.site-popup-close{top:12px;right:12px}}
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const popup = document.querySelector('[data-site-popup]');
        if (!popup) return;

        const frequency = popup.dataset.popupFrequency || 'once';
        const delay = Number(popup.dataset.popupDelay || 1) * 1000;
        const key = 'site-popup-dismissed-{{ tenant('id') }}';

        if (frequency === 'once' && localStorage.getItem(key)) return;
        if (frequency === 'session' && sessionStorage.getItem(key)) return;

        const close = function () {
            popup.hidden = true;
            if (frequency === 'once') localStorage.setItem(key, '1');
            if (frequency === 'session') sessionStorage.setItem(key, '1');
        };

        setTimeout(function () { popup.hidden = false; }, delay);
        popup.querySelectorAll('[data-site-popup-close]').forEach(function (el) {
            el.addEventListener('click', close);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !popup.hidden) close();
        });
    });
</script>
@endif
