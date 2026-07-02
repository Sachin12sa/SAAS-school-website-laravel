@php
    /* Shared public navbar — keeps links identical on every landing page.
       Pass ['navActive' => 'features'|'modules'|'ai'|'pricing'|'docs'|'how'|'contact'] to highlight one. */
    $brandName = $brandName ?? ($landingSettings['landing_brand_name'] ?? 'Shikshara');
    $brandAccent = $brandAccent ?? ($landingSettings['landing_brand_accent'] ?? 'ra');
    $navActive = $navActive ?? null;
    $navTheme = \App\Support\LandingTheme::fromSettings($landingSettings ?? []);
    $brandLogo = asset('brand/shikshara-logo.svg');
    $home = route('landing');
    $navLinks = [
        ['label' => 'Features',     'url' => route('landing.features'), 'key' => 'features'],
        ['label' => 'Modules',      'url' => route('landing.modules'),  'key' => 'modules'],
        ['label' => 'AI',           'url' => route('landing.ai'),       'key' => 'ai',     'icon' => 'bi-stars'],
        ['label' => 'Pricing',      'url' => route('landing.plans'),    'key' => 'pricing'],
        ['label' => 'Docs',         'url' => route('landing.docs'),     'key' => 'docs'],
        ['label' => 'How It Works', 'url' => route('landing.how'),      'key' => 'how'],
        ['label' => 'Contact',      'url' => route('landing.contact'),  'key' => 'contact'],
    ];
@endphp
<style>
/* ════════ Shared landing navbar — single source of truth (pixel-identical on every page) ════════ */
.util-bar{background:var(--warm,#F1EFE8);border-bottom:1px solid var(--border,#DDDAD1);padding:7px 0;font-size:13px;color:var(--muted,#6F766D)}
.util-bar .container{display:flex;justify-content:space-between;align-items:center;max-width:none;width:100%;padding:0 28px}
.util-bar a{color:var(--navy,#1F6F5B);text-decoration:none;font-weight:600;transition:color .15s}
.util-bar a:hover{color:var(--orange,#B8872D)}
.util-sep{margin:0 10px;color:var(--border,#D1C4B8)}
.navbar{background:color-mix(in srgb,var(--warm,#F1EFE8) 96%,#fff);border-bottom:1px solid var(--border,#DDDAD1);position:sticky;top:0;z-index:999;transition:box-shadow .2s,border-color .2s}
.navbar.stuck{box-shadow:0 2px 20px rgba(0,0,0,.07);border-bottom-color:transparent}
.nav-wrap{width:100%;max-width:none;margin:0;padding:0 28px;height:64px;display:flex;align-items:center;justify-content:space-between;gap:18px}
.nav-logo{display:flex;align-items:center;text-decoration:none;flex-shrink:0}
.nav-logo-img{display:block;width:auto;height:42px;max-width:190px}
.nav-links{display:flex;list-style:none;gap:26px;margin:0;padding:0}
.nav-links a{font-size:14px;font-weight:600;color:var(--text,#1E2521);text-decoration:none;transition:color .15s;white-space:nowrap}
.nav-links a:hover,.nav-links a.active{color:var(--navy,#1F6F5B)}
.nav-btns{display:flex;gap:8px;align-items:center;flex-shrink:0}
.nav-toggle{display:none;width:42px;height:42px;border:1.5px solid var(--border,#DDDAD1);border-radius:10px;background:#fff;color:var(--navy,#1F6F5B);align-items:center;justify-content:center;font-size:22px;line-height:1;cursor:pointer}
.btn-ghost{font-size:14px;font-weight:600;color:var(--navy,#1F6F5B);text-decoration:none;padding:8px 16px;border:1.5px solid var(--border,#DDDAD1);border-radius:8px;transition:all .15s;white-space:nowrap}
.btn-ghost:hover{border-color:var(--navy,#1F6F5B);background:var(--orange-lt,#FBF3E6)}
.btn-solid{font-size:14px;font-weight:600;color:#fff;background:var(--navy,#1F6F5B);text-decoration:none;padding:8px 20px;border-radius:8px;transition:transform .15s,opacity .15s;white-space:nowrap;border:0;cursor:pointer}
.btn-solid:hover{opacity:.92;color:#fff}
.btn-solid:active,.btn-ghost:active{transform:scale(.97)}
.mobile-menu{display:none;border-top:1px solid var(--border,#DDDAD1);background:color-mix(in srgb,var(--warm,#F1EFE8) 98%,#fff);padding:14px 18px 18px}
.mobile-menu.open{display:block}
.mobile-menu a{display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--text,#1E2521);font-weight:700;padding:12px 4px;border-bottom:1px solid color-mix(in srgb,var(--border,#DDDAD1) 68%,transparent)}
.mobile-menu a.active{color:var(--navy,#1F6F5B)}
.mobile-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px}
.mobile-actions a{justify-content:center;border:0;padding:12px 10px;border-radius:10px}
.mobile-actions .btn-solid{color:#fff;background:var(--navy,#1F6F5B)}
.mobile-actions .btn-ghost{background:#fff;border:1.5px solid var(--border,#DDDAD1);color:var(--navy,#1F6F5B)}
@media(max-width:1100px){.nav-links{gap:16px}.nav-links a{font-size:13px}.btn-ghost,.btn-solid{padding:8px 13px}}
@media(max-width:980px){.nav-links,.nav-btns{display:none}.nav-toggle{display:flex}.util-bar .container{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;text-align:center}.util-bar span{flex-basis:100%;font-size:12px}.nav-wrap{height:62px;padding:0 18px}.nav-logo-img{height:38px;max-width:176px}}
@media(max-width:420px){.nav-wrap{padding:0 14px}.nav-logo-img{height:36px;max-width:156px}.mobile-actions{grid-template-columns:1fr}.util-sep{margin:0 6px}}
</style>
<div class="util-bar">
    <div class="container">
        <span>{{ $landingSettings['landing_topbar_text'] ?? 'Shikshara — Where schools find their flow.' }}</span>
        <div>
            <a href="{{ $home }}#demo">Request a Demo</a>
            <span class="util-sep">|</span>
            <a href="{{ $landingSettings['landing_sales_url'] ?? route('landing.contact') }}">{{ $landingSettings['landing_sales_label'] ?? 'Contact Sales' }}</a>
            <span class="util-sep">|</span>
            <a href="{{ url('/superadmin/login') }}">Super Admin</a>
        </div>
    </div>
</div>
<nav class="navbar" id="mainNav">
    <div class="nav-wrap">
        <a href="{{ $home }}" class="nav-logo">
            <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="nav-logo-img">
        </a>
        <ul class="nav-links">
            @foreach($navLinks as $l)
                <li>
                    <a href="{{ $l['url'] }}"
                       class="{{ $navActive === $l['key'] ? 'active' : '' }}"
                       @if(($l['key'] ?? '') === 'ai') style="display:inline-flex;align-items:center;gap:5px;color:{{ $navTheme['accent'] }};font-weight:700" @endif>
                        @if(!empty($l['icon']))<i class="bi {{ $l['icon'] }}"></i>@endif{{ $l['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="nav-btns">
            <a href="{{ url('/login') }}" class="btn-ghost">School Login</a>
            <a href="{{ $home }}#register" class="btn-solid">Register Free</a>
        </div>
        <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="landingMobileMenu">
            <i class="bi bi-list"></i>
        </button>
    </div>
    <div class="mobile-menu" id="landingMobileMenu">
        @foreach($navLinks as $l)
            <a href="{{ $l['url'] }}" class="{{ $navActive === $l['key'] ? 'active' : '' }}">
                @if(!empty($l['icon']))<i class="bi {{ $l['icon'] }}"></i>@endif{{ $l['label'] }}
            </a>
        @endforeach
        <div class="mobile-actions">
            <a href="{{ url('/login') }}" class="btn-ghost">School Login</a>
            <a href="{{ $home }}#register" class="btn-solid">Register Free</a>
        </div>
    </div>
</nav>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.nav-toggle');
    const menu = document.getElementById('landingMobileMenu');
    if (!toggle || !menu) return;
    toggle.addEventListener('click', function () {
        const open = menu.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        const icon = toggle.querySelector('i');
        if (icon) icon.className = open ? 'bi bi-x-lg' : 'bi bi-list';
    });
    menu.querySelectorAll('a').forEach(link => link.addEventListener('click', function () {
        menu.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        const icon = toggle.querySelector('i');
        if (icon) icon.className = 'bi bi-list';
    }));
});
</script>
@include('central.partials.security-cookie-consent')
