@php
    $brandName = $brandName ?? ($landingSettings['landing_brand_name'] ?? 'Shikshara');
    $brandAccent = $brandAccent ?? ($landingSettings['landing_brand_accent'] ?? 'ra');
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings ?? []);
    $footerLogo = asset('brand/shikshara-logo-light.svg');
    $footerLinks = $footer?->items ?? [
        ['group' => 'Product', 'links' => [
            ['label' => 'Features', 'url' => route('landing.features')],
            ['label' => 'AI Suite', 'url' => route('landing.ai')],
            ['label' => 'How It Works', 'url' => route('landing.how')],
            ['label' => 'Modules', 'url' => route('landing.modules')],
            ['label' => 'Pricing', 'url' => route('landing.plans')],
            ['label' => 'Getting Started', 'url' => route('landing.docs')],
            ['label' => 'Documentation', 'url' => route('landing.docs.hub')],
        ]],
        ['group' => 'Company', 'links' => [
            ['label' => 'FAQs', 'url' => route('landing.faqs')],
            ['label' => 'Request Demo', 'url' => route('landing').'#demo'],
            ['label' => 'Contact', 'url' => route('landing.contact')],
            ['label' => 'School Login', 'url' => url('/login')],
        ]],
    ];

    // The Legal group is NOT CMS-editable: privacy/terms links are legally
    // required and must always point at the real pages, even if old CMS
    // content still stores '#' placeholders. Strip any CMS Legal group and
    // append the canonical one.
    // SEO solution pages — linked site-wide from the footer so Google discovers
    // and ranks them, and visitors can browse by need. Merged into the Product
    // group to keep the footer at three tidy columns.
    $solutionLinks = collect(\App\Support\SolutionPages::index())
        ->map(fn ($s) => ['label' => $s['keyword'], 'url' => route('landing.solution', $s['slug'])])
        ->all();

    $footerLinks = collect($footerLinks)
        ->reject(fn ($group) => strtolower($group['group'] ?? '') === 'legal')
        ->map(function ($group) use ($solutionLinks) {
            if (strtolower($group['group'] ?? '') === 'product') {
                $group['links'] = array_merge($group['links'] ?? [], $solutionLinks);
            }
            return $group;
        })
        ->push(['group' => 'Legal', 'links' => [
            ['label' => 'Privacy Policy', 'url' => route('landing.privacy')],
            ['label' => 'Terms of Service', 'url' => route('landing.terms')],
        ]])
        ->values()
        ->all();
@endphp
<style>
    .sv-footer{position:relative;overflow:hidden;background:{{ $landingTheme['primary_dark'] }};color:rgba(255,255,255,.72);padding:118px 0 34px}.sv-footer::before{content:'';position:absolute;left:-8%;right:-8%;top:-126px;height:220px;background:{{ $landingTheme['page_bg'] }};border-bottom-left-radius:42% 70%;border-bottom-right-radius:58% 64%;z-index:1}.sv-footer::after{content:'';position:absolute;right:-110px;bottom:-150px;width:390px;height:330px;background:radial-gradient(circle at 28% 68%,{{ $landingTheme['primary'] }} 0 42%,{{ $landingTheme['accent'] }} 43% 70%,transparent 71%);border-radius:48% 52% 0 0;opacity:.7}.sv-footer-inner{position:relative;z-index:2;max-width:1200px;margin:0 auto;padding:0 24px}.sv-footer-top{display:grid;grid-template-columns:1.25fr 2fr .95fr;gap:56px;align-items:start}.sv-brand-logo{display:block;width:210px;max-width:100%;height:auto;margin-bottom:14px}.sv-tag{max-width:310px;color:rgba(255,255,255,.58);font-size:15px;line-height:1.8}.sv-chip-row{display:flex;gap:10px;flex-wrap:wrap;margin-top:24px}.sv-chip{border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);border-radius:999px;padding:8px 12px;font-size:12px;font-weight:800;color:rgba(255,255,255,.82)}.sv-link-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:34px}.sv-title{font-size:17px;font-weight:800;color:#fff;margin-bottom:18px}.sv-links{list-style:none;margin:0;padding:0;display:grid;gap:12px}.sv-links a{color:rgba(255,255,255,.52);text-decoration:none;font-size:15px;transition:color .16s,transform .16s;display:inline-block}.sv-links a:hover{color:#fff;transform:translateX(3px)}.sv-contact{border:1px solid rgba(255,255,255,.12);background:linear-gradient(180deg,rgba(255,255,255,.08),rgba(255,255,255,.04));border-radius:18px;padding:22px;box-shadow:0 24px 70px rgba(0,0,0,.18)}.sv-contact strong{display:block;color:#fff;font-size:18px;margin-bottom:8px}.sv-contact p{font-size:14px;line-height:1.8;color:rgba(255,255,255,.58)}.sv-contact a{color:#fff;text-decoration:none;font-weight:800}.sv-bottom{position:relative;z-index:2;margin-top:70px;padding-top:26px;border-top:1px solid rgba(255,255,255,.10);display:flex;align-items:center;justify-content:space-between;gap:24px;color:rgba(255,255,255,.42);font-size:13px}.sv-socials{display:flex;gap:10px}.sv-socials a{width:38px;height:38px;border-radius:12px;background:rgba(255,255,255,.07);color:rgba(255,255,255,.65);display:grid;place-items:center;text-decoration:none;transition:background .16s,color .16s,transform .16s}.sv-socials a:hover{background:rgba(255,255,255,.14);color:#fff;transform:translateY(-2px)}.sv-shape{position:absolute;z-index:1;pointer-events:none;opacity:.8;animation:svFloat 10s ease-in-out infinite}.sv-dot{width:12px;height:12px;border-radius:50%;background:{{ $landingTheme['accent'] }};left:15%;top:34%}.sv-ring{width:72px;height:72px;border:2px solid rgba(255,255,255,.14);border-radius:50%;left:-24px;top:50%}.sv-tri{width:0;height:0;border-left:16px solid transparent;border-right:16px solid transparent;border-bottom:28px solid {{ $landingTheme['accent'] }};right:9%;top:46%;transform:rotate(22deg)}.sv-dots{position:absolute;top:18px;left:18%;width:92px;height:92px;opacity:.18;background:radial-gradient(circle,#fff 0 3px,transparent 4px);background-size:18px 18px;z-index:2}.sv-dots.two{left:auto;right:42%;top:10px}@keyframes svFloat{50%{transform:translate3d(18px,-22px,0) rotate(28deg)}}@media(max-width:980px){.sv-footer-top{grid-template-columns:1fr}.sv-link-grid{grid-template-columns:repeat(3,1fr)}}@media(max-width:640px){.sv-footer{padding-top:60px}.sv-footer::before{height:130px;top:-64px}.sv-footer-top{gap:32px}.sv-link-grid{grid-template-columns:1fr;gap:24px}.sv-title{font-size:15px;margin-bottom:12px}.sv-links{gap:10px}.sv-links a{font-size:14px}.sv-tag{font-size:14px}.sv-bottom{display:block;text-align:center;margin-top:44px}.sv-socials{justify-content:center;margin-top:18px}.sv-footer::after{width:220px;height:180px;right:-80px;bottom:-96px}}
</style>
<footer class="sv-footer">
    <span class="sv-dots"></span><span class="sv-dots two"></span>
    <span class="sv-shape sv-dot"></span><span class="sv-shape sv-ring"></span><span class="sv-shape sv-tri"></span>
    <div class="sv-footer-inner">
        <div class="sv-footer-top">
            <div>
                <img src="{{ $footerLogo }}" alt="{{ $brandName }}" class="sv-brand-logo">
                <p class="sv-tag">{{ $footer?->subtitle ?? 'Where schools find their flow.' }}</p>
                <div class="sv-chip-row">
                    <span class="sv-chip">School SaaS</span>
                    <span class="sv-chip">Built in Nepal</span>
                    <span class="sv-chip">Cloud Ready</span>
                </div>
            </div>
            <div class="sv-link-grid">
                @foreach($footerLinks as $group)
                    <div>
                        <div class="sv-title">{{ $group['group'] ?? '' }}</div>
                        <ul class="sv-links">
                            @foreach($group['links'] ?? [] as $link)
                                <li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <div class="sv-contact">
                <strong>Need help choosing?</strong>
                <p>Talk with us about plans, onboarding, school setup, data migration, or support.</p>
                <p><a href="{{ route('landing.contact') }}">Contact the team</a></p>
            </div>
        </div>
        <div class="sv-bottom">
            <span>© {{ date('Y') }} {{ $brandName }}. All rights reserved.</span>
            <div class="sv-socials">
                @foreach(['facebook','twitter-x','linkedin','youtube'] as $s)
                    <a href="#" aria-label="{{ $s }}"><i class="bi bi-{{ $s }}"></i></a>
                @endforeach
            </div>
        </div>
    </div>
</footer>
