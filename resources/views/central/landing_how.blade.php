@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $palette = [
        'background' => $landingTheme['page_bg'],
        'surface' => $landingTheme['surface'],
        'text' => $landingTheme['text'],
        'muted' => $landingTheme['muted'],
        'accent' => $landingTheme['accent'],
        'primary' => $landingTheme['primary'],
    ];

    /* ── The onboarding journey — what actually happens, in order ── */
    $journey = [
        ['icon' => 'bi-rocket-takeoff-fill', 'title' => 'Register your school',
         'description' => 'Fill one short form and your school gets its own private space with its own web address — like yourschool.shikshara.com. Your data lives in your own tenant, fully separated from every other school. You can start on the Free plan with no card.'],
        ['icon' => 'bi-calendar3', 'title' => 'Set up the academic frame',
         'description' => 'Create your academic session on the Bikram Sambat calendar, then add classes, sections and subjects. This frame is what every other module builds on — attendance, exams, fees and timetables all hang off it.'],
        ['icon' => 'bi-cloud-arrow-up-fill', 'title' => 'Bring your existing data in',
         'description' => 'Coming from Excel or another system? The AI Import Hub takes any CSV and maps the columns to students, staff, classes and fees for you. Or enter records manually — both work, and you can mix them.'],
        ['icon' => 'bi-people-fill', 'title' => 'Invite your people',
         'description' => 'Add staff with the right role — admin, teacher, accountant or librarian — and each person sees only what their role needs. Students and parents get portal access, with students able to log in using their Student ID.'],
        ['icon' => 'bi-sun-fill', 'title' => 'Run the school day',
         'description' => 'Morning attendance (including QR check-in), timetabled periods, homework, fee invoicing and receipts, notices and messages — the daily work flows through one system instead of five notebooks.'],
        ['icon' => 'bi-graph-up-arrow', 'title' => 'Grow when you\'re ready',
         'description' => 'Upgrade from Free to Lite, Pro or Max as your needs grow, and switch on add-ons like Hostel, Quiz Competitions, Health or Inventory. Pay by Khalti or card, monthly, quarterly or yearly.'],
    ];

    /* ── A school day on the platform ── */
    $day = [
        ['time' => 'Morning', 'icon' => 'bi-qr-code-scan', 'title' => 'Attendance in minutes',
         'description' => 'Teachers mark class attendance, or students scan a QR code on the way in. Absences can trigger an AI-drafted message to parents — sent only after a human approves it.'],
        ['time' => 'School hours', 'icon' => 'bi-calendar2-week-fill', 'title' => 'The timetable runs the day',
         'description' => 'Every teacher and room follows the clash-free timetable. A teacher off sick? The substitution finder lists who is genuinely free that period.'],
        ['time' => 'Afternoon', 'icon' => 'bi-cash-coin', 'title' => 'The office keeps moving',
         'description' => 'Fees are invoiced and receipted, online payments reconcile automatically, enquiries and visitors are logged at reception, and homework goes out to student portals.'],
        ['time' => 'Any time', 'icon' => 'bi-phone-fill', 'title' => 'Parents stay in the loop',
         'description' => 'Parents check attendance, fees, results and notices from their portal — and get notices by SMS, email or app notification, whichever the school uses.'],
    ];

    /* ── Who sees what ── */
    $roles = [
        ['icon' => 'bi-person-gear', 'title' => 'School Admin', 'description' => 'Full control of the school: students, staff, academics, finance, settings and every module the plan includes.'],
        ['icon' => 'bi-easel2-fill', 'title' => 'Teacher', 'description' => 'Their classes, attendance, homework, marks entry, lesson plans and timetable — no finance, no settings.'],
        ['icon' => 'bi-mortarboard-fill', 'title' => 'Student', 'description' => 'A personal portal: timetable, homework, attendance, exam results, notices and fee status. Logs in with Student ID.'],
        ['icon' => 'bi-house-heart-fill', 'title' => 'Parent / Guardian', 'description' => 'View-only window onto their children — attendance, results, fees due and school notices.'],
        ['icon' => 'bi-calculator-fill', 'title' => 'Accountant', 'description' => 'Fee structures, invoicing, receipts, vouchers, ledgers and financial reports — the money side, cleanly separated.'],
        ['icon' => 'bi-book-fill', 'title' => 'Librarian', 'description' => 'The library module: catalogue, issue and return, renewals and fines.'],
    ];

    /* ── Under the hood ── */
    $foundation = [
        ['icon' => 'bi-shield-lock-fill', 'title' => 'One school, one tenant', 'description' => 'Every school runs in its own isolated tenant on its own subdomain. Your records are never mixed with another school\'s.'],
        ['icon' => 'bi-diagram-3-fill', 'title' => 'Enter data once', 'description' => 'A student record entered once powers attendance, fees, exams, transport, library and the parent portal. No re-typing between modules.'],
        ['icon' => 'bi-phone-vibrate-fill', 'title' => 'Web today, mobile ready', 'description' => 'The same system serves the web portal and a mobile-ready API, so school data is available wherever your people are.'],
        ['icon' => 'bi-wallet2', 'title' => 'Pay how Nepal pays', 'description' => 'Subscriptions are billed in NPR through Khalti, or by card through Stripe for international schools — monthly, quarterly or yearly.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => 'How It Works — From Sign-Up to a Running School | ' . $brandName,
        'seoDescription' => 'How ' . $brandName . ' works: register your school, set up sessions and classes, import your data with AI, invite staff and parents, and run the whole school day from one system.',
        'seoUrl' => route('landing.how'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.6;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}.container{max-width:1200px;margin:0 auto;padding:0 24px}
        .page-hero{position:relative;overflow:hidden;padding:96px 0 82px;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}
        .page-hero::before,.feature-section::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.42;background:radial-gradient(circle at 11% 24%,color-mix(in srgb,var(--page-accent) 56%,transparent) 0 4px,transparent 4.8px),radial-gradient(circle at 82% 18%,color-mix(in srgb,var(--page-primary) 48%,transparent) 0 7px,transparent 7.8px);animation:shapeDrift 12s ease-in-out infinite}
        .page-hero .container,.feature-section .container{position:relative;z-index:2}
        .hero-grid{display:grid;grid-template-columns:1fr .85fr;gap:64px;align-items:center}
        .eyebrow{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);margin-bottom:14px}
        .page-hero h1{font-size:clamp(42px,6vw,66px);line-height:.98;letter-spacing:-.04em;color:var(--page-primary);font-weight:900;margin-bottom:22px}
        .page-hero h1 em{font-style:normal;color:var(--page-accent)}
        .page-hero p{font-size:19px;color:var(--page-muted);max-width:640px}
        .hero-panel{background:linear-gradient(140deg,var(--page-primary),var(--page-accent));border-radius:14px;color:#fff;padding:30px;box-shadow:0 28px 72px rgba(0,0,0,.18);position:relative;overflow:hidden}
        .hero-panel::before{content:'';position:absolute;inset:-40%;background:radial-gradient(circle,rgba(255,255,255,.16) 0 3px,transparent 4px);background-size:52px 52px;animation:panelDrift 12s linear infinite}
        .hero-panel>*{position:relative;z-index:2}
        .flow-card{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.18);border-radius:12px;padding:13px 14px;margin-bottom:12px;backdrop-filter:blur(10px)}
        .flow-dot{width:34px;height:34px;border-radius:10px;background:#fff;color:var(--page-primary);display:grid;place-items:center;font-weight:900;flex:0 0 auto}
        .flow-card strong{display:block;color:#fff;font-size:15px}
        .flow-card span{color:rgba(255,255,255,.75);font-size:12px;font-weight:600}
        /* sections */
        .feature-section{position:relative;padding:72px 0;border-bottom:1px solid color-mix(in srgb,var(--navy) 8%,transparent);overflow:hidden}
        .section-head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:14px}
        .section-head h2{font-size:36px;line-height:1.1;color:var(--page-primary);letter-spacing:-.03em}
        .count{color:var(--page-muted);font-weight:700;white-space:nowrap}
        .section-intro{font-size:15.5px;color:var(--page-muted);max-width:800px;margin-bottom:30px;line-height:1.75}
        /* journey timeline */
        .journey{position:relative;display:grid;gap:0}
        .j-step{position:relative;display:grid;grid-template-columns:72px 1fr;gap:20px;padding:22px 0}
        .j-step:not(:last-child)::before{content:'';position:absolute;left:35px;top:80px;bottom:-10px;width:2.5px;background:color-mix(in srgb,var(--page-accent) 45%,transparent);border-radius:99px}
        .j-badge{width:72px;height:72px;border-radius:18px;background:var(--page-surface);border:1.5px solid color-mix(in srgb,var(--navy) 14%,transparent);display:grid;place-items:center;position:relative;z-index:2;box-shadow:0 12px 32px rgba(31,111,91,.1)}
        .j-badge i{font-size:28px;color:var(--page-primary)}
        .j-num{position:absolute;top:-9px;right:-9px;width:26px;height:26px;border-radius:99px;background:var(--page-accent);color:#fff;font-size:12.5px;font-weight:900;display:grid;place-items:center}
        .j-step h3{font-size:21px;color:var(--page-primary);margin-bottom:6px;letter-spacing:-.01em}
        .j-step p{color:var(--page-muted);font-size:15px;line-height:1.75;max-width:760px}
        /* day cards */
        .day-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
        .day-card{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:14px;padding:24px;box-shadow:0 16px 46px rgba(31,111,91,.06)}
        .day-time{display:inline-flex;align-items:center;gap:7px;font-size:11.5px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:var(--page-accent);background:color-mix(in srgb,var(--page-accent) 12%,transparent);border-radius:999px;padding:5px 12px;margin-bottom:14px}
        .day-card h3{display:flex;align-items:center;gap:10px;font-size:19px;color:var(--page-primary);margin-bottom:8px}
        .day-card h3 i{font-size:21px}
        .day-card p{color:var(--page-muted);font-size:14.5px;line-height:1.7}
        /* roles + foundation reuse feature cards */
        .feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
        .feature-grid.two{grid-template-columns:repeat(2,minmax(0,1fr))}
        .feature-card{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;padding:22px;box-shadow:0 16px 46px rgba(31,111,91,.06)}
        .feature-icon{width:50px;height:50px;border-radius:13px;background:var(--orange-lt);display:grid;place-items:center;color:var(--page-primary);margin-bottom:14px}
        .feature-icon i{font-size:22px}
        .feature-card h3{font-size:18px;color:var(--page-primary);margin-bottom:6px}
        .feature-card p{color:var(--page-muted);font-size:14px;line-height:1.65}
        /* cta */
        .cta-band{background:linear-gradient(135deg,var(--page-primary),color-mix(in srgb,var(--page-primary) 70%,#06281d));border-radius:18px;padding:clamp(30px,4vw,52px);text-align:center;color:#fff}
        .cta-band h2{font-size:clamp(26px,3.4vw,38px);letter-spacing:-.02em;margin-bottom:10px}
        .cta-band p{color:rgba(255,255,255,.78);max-width:620px;margin:0 auto 24px}
        .cta-btns{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
        .cta-btn{display:inline-flex;align-items:center;gap:9px;font-weight:800;font-size:15px;border-radius:999px;padding:13px 26px;text-decoration:none}
        .cta-btn.solid{background:#fff;color:var(--page-primary)}
        .cta-btn.line{border:1.5px solid rgba(255,255,255,.5);color:#fff}
        @keyframes shapeDrift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(26px,-22px,0)}}
        @keyframes panelDrift{to{transform:translate3d(52px,52px,0)}}
        @media(max-width:1024px){.hero-grid{grid-template-columns:1fr}.feature-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:768px){body{overflow-x:hidden}.container{padding:0 18px}.page-hero{padding:58px 0 46px}.page-hero h1{font-size:clamp(34px,10vw,44px)}.page-hero p{font-size:16px}.feature-section{padding:52px 0}.section-head{display:block}.section-head h2{font-size:29px}.day-grid,.feature-grid,.feature-grid.two{grid-template-columns:1fr}.j-step{grid-template-columns:56px 1fr;gap:14px}.j-badge{width:56px;height:56px;border-radius:14px}.j-badge i{font-size:22px}.j-step:not(:last-child)::before{left:27px;top:64px}}
        @media(max-width:420px){.hero-panel{display:none}}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'how'])

    <main>
        <section class="page-hero">
            <div class="container hero-grid">
                <div>
                    <div class="eyebrow">How It Works</div>
                    <h1>From sign-up to a <em>running school</em> — in days, not months.</h1>
                    <p>{{ $brandName }} is built around how a school actually operates: one setup, one set of records, and every module working from the same data. Here is the whole journey, start to finish.</p>
                </div>
                <aside class="hero-panel" aria-hidden="true">
                    <div class="flow-card"><div class="flow-dot">1</div><div><strong>Register</strong><span>Your own school subdomain, free to start</span></div></div>
                    <div class="flow-card"><div class="flow-dot">2</div><div><strong>Set up &amp; import</strong><span>Sessions, classes and your old data via AI</span></div></div>
                    <div class="flow-card"><div class="flow-dot">3</div><div><strong>Invite people</strong><span>Staff roles, student &amp; parent portals</span></div></div>
                    <div class="flow-card"><div class="flow-dot">4</div><div><strong>Run daily</strong><span>Attendance, timetable, fees, messages</span></div></div>
                </aside>
            </div>
        </section>

        <section class="feature-section" id="journey">
            <div class="container">
                <div class="section-head">
                    <h2>The Journey, Step by Step</h2>
                    <span class="count">6 steps · no technical skills needed</span>
                </div>
                <p class="section-intro">Nothing here requires an IT department. Each step is a form or an upload — and by the end, your whole school runs from one place.</p>
                <div class="journey">
                    @foreach($journey as $i => $step)
                        <div class="j-step">
                            <div class="j-badge"><i class="bi {{ $step['icon'] }}"></i><span class="j-num">{{ $i + 1 }}</span></div>
                            <div>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['description'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section" id="school-day">
            <div class="container">
                <div class="section-head">
                    <h2>A School Day on {{ $brandName }}</h2>
                    <span class="count">The daily rhythm</span>
                </div>
                <p class="section-intro">Once set up, the platform follows your school's day — from the morning bell to the evening fee report.</p>
                <div class="day-grid">
                    @foreach($day as $d)
                        <article class="day-card">
                            <span class="day-time"><i class="bi bi-clock-fill"></i>{{ $d['time'] }}</span>
                            <h3><i class="bi {{ $d['icon'] }}"></i>{{ $d['title'] }}</h3>
                            <p>{{ $d['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section" id="roles">
            <div class="container">
                <div class="section-head">
                    <h2>Everyone Gets Their Own View</h2>
                    <span class="count">Role-based access</span>
                </div>
                <p class="section-intro">One system, six experiences. Each role logs into the same school but sees only what belongs to them — so teachers aren't lost in finance screens and parents can't wander into settings.</p>
                <div class="feature-grid">
                    @foreach($roles as $r)
                        <article class="feature-card">
                            <div class="feature-icon"><i class="bi {{ $r['icon'] }}"></i></div>
                            <h3>{{ $r['title'] }}</h3>
                            <p>{{ $r['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section" id="foundation">
            <div class="container">
                <div class="section-head">
                    <h2>What Makes It Work</h2>
                    <span class="count">Under the hood</span>
                </div>
                <div class="feature-grid two">
                    @foreach($foundation as $f)
                        <article class="feature-card">
                            <div class="feature-icon"><i class="bi {{ $f['icon'] }}"></i></div>
                            <h3>{{ $f['title'] }}</h3>
                            <p>{{ $f['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section" style="border-bottom:0">
            <div class="container">
                <div class="cta-band">
                    <h2>Start with step one — it takes two minutes.</h2>
                    <p>Register free, get your school's own address, and see the whole flow with your own data. Upgrade only when you're ready.</p>
                    <div class="cta-btns">
                        <a class="cta-btn solid" href="{{ route('landing') }}#register">Register Free <i class="bi bi-arrow-right"></i></a>
                        <a class="cta-btn line" href="{{ route('landing.docs') }}">Read the Getting Started Guide</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('central.partials.landing-footer')
    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });
    </script>
</body>
</html>
