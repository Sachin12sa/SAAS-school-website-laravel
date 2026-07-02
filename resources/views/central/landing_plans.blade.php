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
        'seoTitle' => ($section?->title ?: 'Compare Plans in Detail') . ' | ' . $brandName,
        'seoDescription' => $section?->subtitle ?: 'Compare Shikshara plans, modules, AI tools, automation, analytics and support for schools.',
        'seoUrl' => route('landing.plans'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.6;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}.container{max-width:1200px;margin:0 auto;padding:0 24px}/* navbar styles now in central/partials/landing-nav.blade.php */.btn-outline{font-size:14px;font-weight:700;color:var(--page-primary);text-decoration:none;padding:10px 18px;border:1.5px solid var(--page-primary);border-radius:8px;background:#fff}.page-hero{position:relative;overflow:hidden;padding:96px 0 76px;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}.page-hero::before,.plans-section::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.48;background:radial-gradient(circle at 11% 24%,color-mix(in srgb,var(--page-accent) 56%,transparent) 0 4px,transparent 4.8px),radial-gradient(circle at 82% 18%,color-mix(in srgb,var(--page-primary) 48%,transparent) 0 7px,transparent 7.8px),linear-gradient(45deg,color-mix(in srgb,var(--page-primary) 34%,transparent),color-mix(in srgb,var(--page-accent) 24%,transparent)) 72% 68%/18px 18px no-repeat,conic-gradient(from 30deg,transparent 0 33%,color-mix(in srgb,var(--page-accent) 42%,transparent) 33% 66%,transparent 66%) 91% 50%/32px 32px no-repeat;animation:shapeDrift 12s ease-in-out infinite}.page-hero .container,.plans-section .container,.matrix-section .container{position:relative;z-index:2}.eyebrow{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);margin-bottom:14px}.page-hero h1{font-size:clamp(42px,6vw,72px);line-height:.98;letter-spacing:-.04em;color:var(--page-primary);font-weight:900;margin-bottom:22px;max-width:760px}.page-hero p{font-size:20px;color:var(--page-muted);max-width:720px}.plan-summary{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:36px;max-width:820px}.summary-card{background:rgba(255,255,255,.76);border:1px solid color-mix(in srgb,var(--navy) 12%,transparent);border-radius:12px;padding:18px;box-shadow:0 14px 34px rgba(31,111,91,.06)}.summary-card strong{display:block;color:var(--page-primary);font-size:24px;line-height:1}.summary-card span{color:var(--page-muted);font-size:13px;font-weight:700}.plans-section{position:relative;padding:76px 0;border-bottom:1px solid color-mix(in srgb,var(--navy) 8%,transparent);overflow:hidden}.plan-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:22px}.plan-card{position:relative;background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;padding:28px;box-shadow:0 16px 46px rgba(31,111,91,.06);display:flex;flex-direction:column;min-height:430px}.plan-card.recommended{border:2px solid var(--page-primary);box-shadow:0 22px 64px rgba(31,111,91,.16)}.badge{position:absolute;top:-16px;left:50%;transform:translateX(-50%);background:var(--page-accent);color:#fff;border-radius:999px;padding:7px 18px;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.plan-card h2{font-size:26px;color:var(--page-primary);margin-bottom:7px}.desc{color:var(--page-muted);min-height:50px}.price{font-size:40px;line-height:1;font-weight:900;color:var(--page-primary);margin:22px 0}.price small{font-size:15px;color:var(--page-muted);font-weight:700}.meter{height:8px;border-radius:999px;background:var(--orange-lt);overflow:hidden;margin:-6px 0 18px}.meter span{display:block;height:100%;background:linear-gradient(90deg,var(--page-primary),var(--page-accent));border-radius:999px}.plan-meta{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}.plan-meta span{font-size:12px;font-weight:800;color:var(--page-primary);background:var(--orange-lt);border-radius:999px;padding:6px 10px}.mini-list{list-style:none;display:grid;gap:10px;margin:0 0 28px}.mini-list li{display:flex;gap:9px;align-items:flex-start;color:var(--text);font-weight:600}.mini-list li::before{content:'';width:16px;height:16px;border-radius:50%;background:var(--green);margin-top:4px;box-shadow:inset 0 0 0 5px #fff;border:2px solid var(--green);flex:0 0 auto}.plan-card .btn-solid,.plan-card .btn-outline{margin-top:auto;text-align:center}.matrix-section{padding:76px 0 90px}.section-head{margin-bottom:24px}.section-head h2{font-size:38px;line-height:1.1;color:var(--page-primary);letter-spacing:-.03em}.section-head p{color:var(--page-muted);font-size:17px;margin-top:8px}.table-wrap{overflow-x:auto;background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;box-shadow:0 16px 46px rgba(31,111,91,.06)}table{width:100%;border-collapse:collapse;min-width:840px}th,td{padding:18px;border-bottom:1px solid var(--border);text-align:center}th{background:var(--orange-lt);color:var(--page-primary);font-weight:800;position:sticky;top:64px;z-index:3}.feature-col{text-align:left;width:38%;font-weight:700}.group-row td{background:var(--page-primary);color:#fff;text-align:left;font-weight:800;letter-spacing:.08em;text-transform:uppercase;font-size:12px}.check{width:28px;height:28px;display:inline-grid;place-items:center;border:2px solid var(--green);color:var(--green);border-radius:50%;font-weight:900}.minus{color:#94A3B8;font-size:26px;font-weight:900}.cta-row td{background:#F8FAFC}.footer{background:var(--navy);padding:64px 0 32px;color:rgba(255,255,255,.75)}.ft-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:52px}.ft-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.025em;margin-bottom:10px}.ft-brand em{color:var(--orange);font-style:normal}.ft-tagline{font-size:14px;color:rgba(255,255,255,.5);line-height:1.65;margin-bottom:20px;max-width:270px}.ft-socials{display:flex;gap:8px}.ft-soc{width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,.1);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.65);text-decoration:none;font-size:15px}.ft-col-ttl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.9);margin-bottom:16px}.ft-links{list-style:none}.ft-links li{margin-bottom:10px}.ft-links a{font-size:14px;color:rgba(255,255,255,.55);text-decoration:none}.ft-links a:hover{color:#fff}.ft-divider{border:none;border-top:1px solid rgba(255,255,255,.1);margin-bottom:24px}.ft-bottom{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:rgba(255,255,255,.35)}@keyframes shapeDrift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(26px,-22px,0)}}@media(max-width:1024px){.ft-grid{grid-template-columns:1fr 1fr}.plan-summary{grid-template-columns:1fr}}@media(max-width:640px){.util-bar .container{display:block}.nav-links{display:none}.nav-btns .btn-ghost{display:none}.page-hero{padding:64px 0}.page-hero h1{font-size:38px}.plan-grid,.ft-grid{grid-template-columns:1fr}.ft-bottom{flex-direction:column;gap:6px;text-align:center}}
        /* ── Billing-cycle switcher — same behaviour as home #pricing ── */
        .cycle-toggle-wrap{display:flex;justify-content:center;margin:0 0 34px}
        .cycle-toggle{display:inline-flex;gap:4px;background:color-mix(in srgb,var(--navy) 8%,#fff);border:1px solid color-mix(in srgb,var(--navy) 14%,transparent);border-radius:999px;padding:5px}
        .cycle-btn{border:0;background:transparent;cursor:pointer;font-family:inherit;font-size:14px;font-weight:800;color:var(--page-muted);border-radius:999px;padding:10px 20px;display:inline-flex;align-items:center;gap:8px;transition:color .15s,background .15s,box-shadow .15s}
        .cycle-btn:hover{color:var(--page-primary)}
        .cycle-btn.on{background:#fff;color:var(--page-primary);box-shadow:0 6px 18px rgba(31,111,91,.16)}
        .cycle-btn:focus-visible{outline:2px solid var(--page-primary);outline-offset:2px}
        .cycle-save{font-size:11px;font-weight:800;background:var(--page-accent);color:#fff;border-radius:999px;padding:2px 8px;letter-spacing:.02em}
        .price .js-cycle-suffix{font-size:15px;color:var(--page-muted);font-weight:700}
        .price-billed{font-size:13.5px;font-weight:700;color:var(--page-muted);margin:-16px 0 18px;min-height:18px}
        @media(max-width:640px){.cycle-btn{padding:9px 14px;font-size:13px}}
        .hero-grid{display:grid;grid-template-columns:1fr .9fr;gap:64px;align-items:center}.pricing-visual{position:relative;min-height:340px;background:linear-gradient(140deg,var(--page-primary),var(--page-accent));border-radius:14px;padding:26px;box-shadow:0 28px 72px rgba(0,0,0,.18);overflow:hidden}.pricing-visual::before{content:'';position:absolute;inset:-35%;background:radial-gradient(circle,rgba(255,255,255,.18) 0 3px,transparent 4px);background-size:50px 50px;animation:priceDrift 13s linear infinite}.price-float{position:relative;z-index:2;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.18);border-radius:14px;padding:18px;color:#fff;margin-bottom:14px;backdrop-filter:blur(10px);animation:priceFloat 5.5s ease-in-out infinite}.price-float:nth-child(2){margin-left:48px;animation-delay:-1.4s}.price-float:nth-child(3){margin-left:18px;animation-delay:-2.8s}.price-float strong{display:flex;justify-content:space-between;font-size:16px}.price-float span{display:block;color:rgba(255,255,255,.72);font-size:12px;font-weight:700;margin-top:4px}.bar{height:7px;background:rgba(255,255,255,.20);border-radius:99px;margin-top:12px;overflow:hidden}.bar i{display:block;height:100%;border-radius:99px;background:#fff}@keyframes priceDrift{to{transform:translate3d(50px,50px,0)}}@keyframes priceFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}@media(max-width:1024px){.hero-grid{grid-template-columns:1fr}.pricing-visual{min-height:300px}}
	    </style>
    <style>
        @media(max-width:768px){
            body{overflow-x:hidden}.container{padding:0 18px}.page-hero{padding:58px 0 46px}.page-hero h1{font-size:clamp(34px,10vw,44px)}.page-hero p{font-size:16px}.pricing-visual{min-height:auto;padding:20px}.price-float,.price-float:nth-child(2),.price-float:nth-child(3){margin-left:0}.plans-section,.matrix-section{padding:54px 0}.plan-card{min-height:0;padding:24px}.section-head h2{font-size:30px}th,td{padding:14px 12px}
        }
        @media(max-width:420px){
            .pricing-visual{display:none}.price{font-size:34px}.table-wrap{border-radius:10px}
        }
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'pricing'])

    <main>
        <header class="page-hero">
            <div class="container hero-grid">
                <div>
                    <div class="eyebrow">{{ $section?->eyebrow ?: 'PLAN COMPARISON' }}</div>
                    <h1>{{ $section?->title ?: 'Compare Plans in Detail' }}</h1>
                    <p>{{ $section?->subtitle ?: 'Choose the plan that matches your school and compare modules, support, automation and AI tools in one place.' }}</p>
                    <div class="plan-summary">
                        <div class="summary-card"><strong>{{ $displayPlans->count() }}</strong><span>Active plans shown</span></div>
                        <div class="summary-card"><strong>{{ collect($featureGroups)->flatten(1)->count() }}</strong><span>Tracked feature rows</span></div>
                        <div class="summary-card"><strong>{{ $showPrices ? 'Live' : 'Hidden' }}</strong><span>Public price display</span></div>
                    </div>
                </div>
                <aside class="pricing-visual">
                    <div class="price-float"><strong>Free <em>NPR 0</em></strong><span>Starter access</span><div class="bar"><i style="width:35%"></i></div></div>
                    <div class="price-float"><strong>Growth <em>Popular</em></strong><span>Most school workflows</span><div class="bar"><i style="width:72%"></i></div></div>
                    <div class="price-float"><strong>AI Copilot <em>Ready</em></strong><span>Messages, remarks and insights</span><div class="bar"><i style="width:94%"></i></div></div>
                </aside>
            </div>
        </header>

        @php $showCycleToggle = $showPrices && count($billingCycles) > 1; @endphp
        <section class="plans-section" id="plans">
            @if($showCycleToggle)
            <div class="container">
                <div class="cycle-toggle-wrap">
                    <div class="cycle-toggle" role="group" aria-label="Billing period">
                        @foreach($billingCycles as $cKey => $cycle)
                        <button type="button" class="cycle-btn {{ $loop->first ? 'on' : '' }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                data-cycle="{{ $cKey }}" data-months="{{ $cycle['months'] }}" data-discount="{{ $cycle['discount'] }}">
                            {{ $cycle['label'] }}@if($cycle['discount'] > 0) <span class="cycle-save">Save {{ rtrim(rtrim(number_format($cycle['discount'], 1), '0'), '.') }}%</span>@endif
                        </button>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
            <div class="container plan-grid">
                @foreach($displayPlans as $plan)
                    @php
                        $features = array_values($plan->features ?? []);
                        $sampleFeatures = array_slice($features, 0, 7);
                    @endphp
                    <article class="plan-card @if($plan->is_recommended) recommended @endif">
                        @if($plan->is_recommended)<span class="badge">Most Popular</span>@endif
                        <h2>{{ $plan->name }}</h2>
                        <p class="desc">{{ $plan->description ?? 'A focused package for growing schools.' }}</p>
                        @if($showPrices)
                            @if($showCycleToggle)
                                <div class="price js-cycle-price" data-base="{{ (float) $plan->price }}" data-currency="{{ $plan->currency ?? 'NPR' }}">{{ $plan->currency ?? 'NPR' }} <span data-amt>{{ number_format((float) $plan->price) }}</span> <small data-suffix>/mo</small></div>
                                <div class="price-billed" data-billed>&nbsp;</div>
                            @else
                                <div class="price">{{ $plan->currency ?? 'NPR' }} {{ number_format((float) $plan->price) }} <small>/{{ $plan->interval ?? 'month' }}</small></div>
                            @endif
                        @else
                            <div class="price">Custom <small>pricing</small></div>
                        @endif
                        @php($featureCount = count($features))
                        <div class="meter"><span style="width:{{ min(100, max(16, $featureCount * 4)) }}%"></span></div>
                        <div class="plan-meta">
                            <span>{{ $featureCount }} modules</span>
                            <span>{{ $plan->is_recommended ? 'Recommended' : 'Flexible' }}</span>
                        </div>
                        <ul class="mini-list">
                            @forelse($sampleFeatures as $featureKey)
                                @php($meta = \App\Support\PlanFeatureCatalog::meta($featureKey))
                                <li>{{ $meta[0] }}</li>
                            @empty
                                <li>Contact us for plan details</li>
                            @endforelse
                        </ul>
                        <a class="js-select-plan {{ $plan->is_recommended ? 'btn-solid' : 'btn-outline' }}" href="{{ route('landing') }}#register">Select Plan</a>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="matrix-section">
            <div class="container">
                <div class="section-head">
                    <h2>Full Feature Comparison</h2>
                    <p>This table is generated from the same feature permissions configured inside your Super Admin plan editor.</p>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th class="feature-col">Features</th>
                                @foreach($displayPlans as $plan)
                                    <th>{{ $plan->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($featureGroups as $groupName => $features)
                                <tr class="group-row"><td colspan="{{ $displayPlans->count() + 1 }}">{{ $groupName }}</td></tr>
                                @foreach($features as $featureKey => $feature)
                                    <tr>
                                        <td class="feature-col">{{ $feature[0] }}</td>
                                        @foreach($displayPlans as $plan)
                                            @php($hasFeature = in_array($featureKey, $plan->features ?? [], true))
                                            <td>{!! $hasFeature ? '<span class="check">&check;</span>' : '<span class="minus">&minus;</span>' !!}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                            <tr class="cta-row">
                                <td class="feature-col">Select the plan that fits you</td>
                                @foreach($displayPlans as $plan)
                                    <td><a class="js-select-plan btn-outline" href="{{ route('landing') }}#register">Select Plan</a></td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    @if($footer)
    @include('central.partials.landing-footer')
    @endif
    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });

        // ── Billing-cycle switcher — mirrors home #pricing exactly ──────
        // Same math as App\Support\BillingCycles::charge():
        //   per-month = round(base × (1 − discount%)), total = per-month × months.
        // The chosen cycle is carried into every "Select Plan" link so the
        // home page (and its registration form) opens on the same period.
        (function () {
            const sec = document.getElementById('plans');
            if (!sec) return;
            const btns = Array.from(sec.querySelectorAll('.cycle-btn'));
            if (!btns.length) return;
            const fmt = n => Math.round(n).toLocaleString('en-US');
            const homeRegister = @json(route('landing'));

            function apply(btn) {
                const months = parseInt(btn.dataset.months, 10) || 1;
                const disc = parseFloat(btn.dataset.discount) || 0;
                const cycle = btn.dataset.cycle || 'monthly';
                btns.forEach(b => {
                    b.classList.toggle('on', b === btn);
                    b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                });
                document.querySelectorAll('.js-cycle-price').forEach(amtEl => {
                    const base = parseFloat(amtEl.dataset.base) || 0;
                    const cur = amtEl.dataset.currency || 'NPR';
                    const perMo = Math.round(base * (1 - disc / 100));
                    const total = perMo * months;
                    const amt = amtEl.querySelector('[data-amt]');
                    const suf = amtEl.querySelector('[data-suffix]');
                    if (amt) amt.textContent = fmt(months === 1 ? base : total);
                    if (suf) suf.textContent = months === 1 ? '/mo' : (months === 12 ? '/year' : '/quarter');
                    const billed = amtEl.parentElement.querySelector('[data-billed]');
                    if (billed) {
                        billed.innerHTML = (base <= 0 || months === 1)
                            ? '&nbsp;'
                            : cur + ' ' + fmt(perMo) + ' per month';
                    }
                });
                document.querySelectorAll('.js-select-plan').forEach(a => {
                    a.href = homeRegister + (cycle === 'monthly' ? '' : '?billing=' + cycle) + '#register';
                });
            }

            btns.forEach(b => b.addEventListener('click', () => apply(b)));

            // Arriving with ?billing=… (e.g. from the home pricing section):
            // open on the same cycle both pages advertise.
            const wanted = new URLSearchParams(location.search).get('billing');
            if (wanted) {
                const match = btns.find(b => b.dataset.cycle === wanted);
                if (match && !match.classList.contains('on')) apply(match);
            }
        })();
    </script>
</body>
</html>
