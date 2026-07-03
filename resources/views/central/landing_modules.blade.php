@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $colors = $section?->settings['colors'] ?? [];
    $palette = array_merge([
        'background' => $landingTheme['page_bg'],
        'surface' => $landingTheme['surface'],
        'text' => $landingTheme['text'],
        'muted' => $landingTheme['muted'],
        'accent' => $landingTheme['accent'],
        'primary' => $landingTheme['primary'],
    ], $colors);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => ($section?->title ?: 'Complete Module Library') . ' | ' . $brandName,
        'seoDescription' => $section?->subtitle ?: 'Browse Shikshara school ERP modules, including AI Copilot, AI notices, student management, fees, exams, attendance, hostel, transport and analytics.',
        'seoUrl' => route('landing.modules'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.6;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}.container{max-width:1200px;margin:0 auto;padding:0 24px}/* navbar styles now in central/partials/landing-nav.blade.php */.page-hero{position:relative;overflow:hidden;padding:96px 0 82px;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}.page-hero::before,.feature-section::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.48;background:radial-gradient(circle at 11% 24%,color-mix(in srgb,var(--page-accent) 56%,transparent) 0 4px,transparent 4.8px),radial-gradient(circle at 82% 18%,color-mix(in srgb,var(--page-primary) 48%,transparent) 0 7px,transparent 7.8px),linear-gradient(45deg,color-mix(in srgb,var(--page-primary) 34%,transparent),color-mix(in srgb,var(--page-accent) 24%,transparent)) 72% 68%/18px 18px no-repeat,conic-gradient(from 30deg,transparent 0 33%,color-mix(in srgb,var(--page-accent) 42%,transparent) 33% 66%,transparent 66%) 91% 50%/32px 32px no-repeat;animation:shapeDrift 12s ease-in-out infinite}.page-hero .container,.feature-section .container{position:relative;z-index:2}.hero-grid{display:grid;grid-template-columns:1fr .9fr;gap:64px;align-items:center}.eyebrow{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);margin-bottom:14px}.page-hero h1{font-size:clamp(42px,6vw,72px);line-height:.98;letter-spacing:-.04em;color:var(--page-primary);font-weight:900;margin-bottom:22px}.page-hero p{font-size:20px;color:var(--page-muted);max-width:690px}.hero-panel{background:linear-gradient(140deg,var(--page-primary),var(--page-accent));border-radius:14px;color:#fff;padding:34px;box-shadow:0 28px 72px rgba(0,0,0,.18)}.hero-panel h2{font-size:30px;line-height:1.15;margin-bottom:16px}.hero-panel ul{display:grid;gap:13px;list-style:none}.hero-panel li{display:flex;gap:10px;color:rgba(255,255,255,.88);font-weight:600}.hero-panel li::before{content:'';width:8px;height:8px;border-radius:99px;background:#fff;margin-top:9px;box-shadow:0 0 0 7px rgba(255,255,255,.14);flex:0 0 auto}.feature-section{position:relative;padding:76px 0;border-bottom:1px solid color-mix(in srgb,var(--navy) 8%,transparent);overflow:hidden}.section-head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:28px}.section-head h2{font-size:38px;line-height:1.1;color:var(--page-primary);letter-spacing:-.03em}.count{color:var(--page-muted);font-weight:700}.feature-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.feature-card{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;padding:24px;display:grid;grid-template-columns:58px 1fr;gap:18px;min-height:154px;box-shadow:0 16px 46px rgba(31,111,91,.06)}.feature-icon{width:58px;height:58px;border-radius:14px;background:var(--orange-lt);display:grid;place-items:center;color:var(--page-primary)}.feature-icon svg{width:28px;height:28px}.feature-card h3{font-size:20px;color:var(--page-primary);margin-bottom:7px}.feature-card p{color:var(--page-muted)}.footer{background:var(--navy);padding:64px 0 32px;color:rgba(255,255,255,.75)}.ft-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:52px}.ft-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.025em;margin-bottom:10px}.ft-brand em{color:var(--orange);font-style:normal}.ft-tagline{font-size:14px;color:rgba(255,255,255,.5);line-height:1.65;margin-bottom:20px;max-width:270px}.ft-socials{display:flex;gap:8px}.ft-soc{width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,.1);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.65);text-decoration:none;font-size:15px}.ft-col-ttl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.9);margin-bottom:16px}.ft-links{list-style:none}.ft-links li{margin-bottom:10px}.ft-links a{font-size:14px;color:rgba(255,255,255,.55);text-decoration:none}.ft-links a:hover{color:#fff}.ft-divider{border:none;border-top:1px solid rgba(255,255,255,.1);margin-bottom:24px}.ft-bottom{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:rgba(255,255,255,.35)}@keyframes shapeDrift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(26px,-22px,0)}}@media(max-width:1024px){.hero-grid,.feature-grid{grid-template-columns:1fr}.ft-grid{grid-template-columns:1fr 1fr}}@media(max-width:640px){.util-bar .container{display:block}.nav-links{display:none}.nav-btns .btn-ghost{display:none}.page-hero{padding:64px 0}.page-hero h1{font-size:38px}.section-head{display:block}.feature-grid,.ft-grid{grid-template-columns:1fr}.ft-bottom{flex-direction:column;gap:6px;text-align:center}}
        .hero-panel{position:relative;min-height:330px;overflow:hidden}.hero-panel::before{content:'';position:absolute;inset:-35%;background:radial-gradient(circle,rgba(255,255,255,.18) 0 3px,transparent 4px);background-size:54px 54px;animation:panelDrift 13s linear infinite}.hero-panel>*{position:relative;z-index:2}.module-orbit{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}.module-chip{min-height:84px;border-radius:14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);display:flex;align-items:center;gap:12px;padding:14px;backdrop-filter:blur(10px);animation:floatPanel 5.5s ease-in-out infinite}.module-chip:nth-child(2){animation-delay:-1.1s}.module-chip:nth-child(3){animation-delay:-2.2s}.module-chip:nth-child(4){animation-delay:-3.3s}.module-chip i{width:36px;height:36px;border-radius:10px;background:#fff;color:var(--page-primary);display:grid;place-items:center;font-size:18px;flex:0 0 auto}.module-chip strong{display:block;color:#fff;font-size:15px}.module-chip span{font-size:12px;color:rgba(255,255,255,.72);font-weight:600}@keyframes panelDrift{to{transform:translate3d(54px,54px,0)}}@keyframes floatPanel{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
	    </style>
    <style>
        @media(max-width:768px){
            body{overflow-x:hidden}.container{padding:0 18px}.page-hero{padding:58px 0 46px}.page-hero h1{font-size:clamp(34px,10vw,44px)}.page-hero p{font-size:16px}.hero-panel{min-height:auto;padding:22px}.module-orbit{grid-template-columns:1fr}.module-chip{min-height:70px}.feature-section{padding:54px 0}.section-head h2{font-size:30px}.feature-card{grid-template-columns:48px 1fr;gap:14px;padding:18px;min-height:0}.feature-icon{width:48px;height:48px;border-radius:12px}.feature-card h3{font-size:18px}.mod-dialog{padding:26px 22px;border-radius:18px}
        }
        @media(max-width:420px){
            .hero-panel{display:none}.feature-card{grid-template-columns:1fr}.feature-more{opacity:1}.mod-overlay{align-items:flex-end;padding:10px}.mod-dialog{width:100%;max-height:88vh;border-radius:18px 18px 12px 12px}
        }
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'modules'])

    <main>
        <section class="page-hero">
            <div class="container hero-grid">
                <div>
                    <div class="eyebrow">COMPLETE MODULE LIBRARY</div>
                    <h1>{{ $section?->title ?: 'Complete School Coverage' }}</h1>
                    <p>{{ $section?->subtitle ?: 'Explore every module in Shikshara, including AI tools that help draft messages, explain reports, and surface the records that need attention.' }}</p>
                </div>
                <aside class="hero-panel">
                    <div class="module-orbit">
                        <div class="module-chip"><i class="bi bi-people-fill"></i><div><strong>Students</strong><span>Records and portals</span></div></div>
                        <div class="module-chip"><i class="bi bi-stars"></i><div><strong>AI Copilot</strong><span>Ask and act faster</span></div></div>
                        <div class="module-chip"><i class="bi bi-megaphone-fill"></i><div><strong>AI Notices</strong><span>Draft messages</span></div></div>
                        <div class="module-chip"><i class="bi bi-bar-chart-fill"></i><div><strong>AI Insights</strong><span>Find risks early</span></div></div>
                    </div>
                </aside>
            </div>
        </section>

        @foreach($featureGroups as $groupName => $features)
            <section class="feature-section">
                <div class="container">
                    <div class="section-head">
                        <h2>{{ $groupName }}</h2>
                        <span class="count">{{ count($features) }} features</span>
                    </div>
                    <div class="feature-grid">
                        @foreach($features as $fKey => $feature)
                            <article class="feature-card js-modCard" role="button" tabindex="0"
                                data-mtitle="{{ $feature[0] }}"
                                data-mdesc="{{ \App\Support\PlanFeatureCatalog::detail($fKey) ?? $feature[1] }}"
                                data-micon="{{ $feature[2] }}"
                                data-mgroup="{{ $groupName }}"
                                data-mplans="{{ implode('|', $planMatrix[$fKey] ?? []) }}">
                                <div class="feature-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $feature[2] }}"></path></svg>
                                </div>
                                <div>
                                    <h3>{{ $feature[0] }}</h3>
                                    <p>{{ $feature[1] }}</p>
                                </div>
                                <span class="feature-more" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
    </main>

    {{-- ── Module detail popup ─────────────────────────── --}}
    <style>
        .feature-card{position:relative;cursor:pointer;transition:transform .35s cubic-bezier(.16,1,.3,1),box-shadow .35s,border-color .25s}
        .feature-card:hover{transform:translateY(-4px);box-shadow:0 18px 42px -22px color-mix(in srgb,var(--page-primary) 34%,transparent)}
        .feature-card:focus-visible{outline:2px solid var(--page-primary);outline-offset:3px}
        .feature-more{position:absolute;top:14px;right:14px;width:27px;height:27px;border-radius:8px;display:grid;place-items:center;color:var(--muted,#6b7280);background:rgba(0,0,0,.04);opacity:0;transform:translateY(-3px);transition:opacity .25s,transform .25s,background .2s,color .2s}
        .feature-card:hover .feature-more{opacity:1;transform:none;background:var(--page-primary);color:#fff}
        .mod-overlay{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;padding:20px;background:color-mix(in srgb,var(--page-primary) 58%, #23291F 42%);backdrop-filter:blur(5px);opacity:0;visibility:hidden;transition:opacity .3s,visibility .3s}
        .mod-overlay.open{opacity:1;visibility:visible}
        .mod-dialog{position:relative;width:min(520px,100%);background:#fff;border-radius:22px;padding:34px;box-shadow:0 44px 110px -34px rgba(0,0,0,.55);transform:translateY(18px) scale(.96);transition:transform .42s cubic-bezier(.16,1,.3,1);max-height:90vh;overflow:auto}
        .mod-overlay.open .mod-dialog{transform:none}
        .mod-x{position:absolute;top:18px;right:18px;width:34px;height:34px;border:none;border-radius:10px;background:rgba(0,0,0,.05);color:var(--page-muted);cursor:pointer;display:grid;place-items:center;transition:background .2s}
        .mod-x:hover{background:rgba(0,0,0,.1)}
        .mod-icon{width:60px;height:60px;border-radius:16px;background:linear-gradient(135deg,var(--page-primary),var(--page-accent));color:#fff;display:grid;place-items:center;margin-bottom:18px}
        .mod-icon svg{width:30px;height:30px}
        .mod-group{font-size:11.5px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--page-primary);margin-bottom:7px}
        .mod-title{font-size:24px;font-weight:900;letter-spacing:-.02em;color:var(--page-primary);margin-bottom:10px}
        .mod-desc{font-size:15px;line-height:1.7;color:var(--page-muted)}
        .mod-plans-lbl{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:color-mix(in srgb,var(--page-muted) 72%, var(--page-primary) 28%);margin:24px 0 10px}
        .mod-plans{display:flex;flex-wrap:wrap;gap:8px}
        .mod-plan{font-size:12.5px;font-weight:700;padding:6px 13px;border-radius:999px;background:color-mix(in srgb,var(--page-accent) 22%, #fff);color:var(--page-primary);border:1px solid color-mix(in srgb,var(--page-primary) 22%, transparent)}
        .mod-plan.none{background:rgba(0,0,0,.04);color:#94a3b8;border-color:rgba(0,0,0,.06)}
        .mod-cta{display:inline-flex;align-items:center;gap:7px;margin-top:26px;background:var(--page-primary);color:#fff;text-decoration:none;font-weight:700;font-size:14px;padding:11px 20px;border-radius:10px;transition:background .2s}
        .mod-cta:hover{background:var(--navy-dk,#1B5E3F);color:#fff}
    </style>
    <div class="mod-overlay" id="modModal" aria-hidden="true">
        <div class="mod-dialog" role="dialog" aria-modal="true" aria-labelledby="modTitle">
            <button class="mod-x" id="modClose" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            <div class="mod-icon"><svg id="modIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d=""></path></svg></div>
            <div class="mod-group" id="modGroup"></div>
            <h3 class="mod-title" id="modTitle"></h3>
            <p class="mod-desc" id="modDesc"></p>
            <div class="mod-plans-lbl">Available in</div>
            <div class="mod-plans" id="modPlans"></div>
            <a href="{{ route('landing.plans') }}" class="mod-cta">Compare plans <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>

    @if($footer)
    @include('central.partials.landing-footer')
    @endif
    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });

        // ── Module detail popup ──
        (function () {
            const overlay = document.getElementById('modModal');
            if (!overlay) return;
            const iconPath = overlay.querySelector('#modIcon path');
            const gEl = document.getElementById('modGroup'), tEl = document.getElementById('modTitle');
            const dEl = document.getElementById('modDesc'), pEl = document.getElementById('modPlans');
            const open = (card) => {
                iconPath.setAttribute('d', card.dataset.micon || '');
                gEl.textContent = card.dataset.mgroup || '';
                tEl.textContent = card.dataset.mtitle || '';
                dEl.textContent = card.dataset.mdesc || '';
                const plans = (card.dataset.mplans || '').split('|').filter(Boolean);
                if (plans.length) {
                    pEl.innerHTML = plans.map(p => `<span class="mod-plan">${p}</span>`).join('');
                } else {
                    const upcoming = (card.dataset.mgroup || '').toLowerCase().includes('upcoming');
                    pEl.innerHTML = `<span class="mod-plan none">${upcoming ? 'Coming soon' : 'Add-on / per-school'}</span>`;
                }
                overlay.classList.add('open');
                document.body.style.overflow = 'hidden';
            };
            const close = () => { overlay.classList.remove('open'); document.body.style.overflow = ''; };
            document.querySelectorAll('.js-modCard').forEach(c => {
                c.addEventListener('click', () => open(c));
                c.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(c); } });
            });
            document.getElementById('modClose').addEventListener('click', close);
            overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
            document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        })();
    </script>
</body>
</html>
