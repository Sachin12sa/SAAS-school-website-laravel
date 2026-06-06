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
    $featureHighlights = [
        ['icon' => 'bi-diagram-3-fill', 'title' => 'One Connected School Flow', 'description' => 'Admissions, academics, attendance, billing, communication and reports stay connected instead of living in separate tools.'],
        ['icon' => 'bi-speedometer2', 'title' => 'Faster Daily Administration', 'description' => 'Admins can move from student records to fees, notices, results and reports with fewer repeated entries.'],
        ['icon' => 'bi-shield-check', 'title' => 'Role-Based Access', 'description' => 'Super admin, school admin, teacher, student and parent experiences are separated so each user sees only what matters.'],
        ['icon' => 'bi-phone-fill', 'title' => 'Parent and Student Access', 'description' => 'Families can see important school updates, homework, attendance, fees, notices and academic information from their portal.'],
        ['icon' => 'bi-bar-chart-fill', 'title' => 'Clear Operational Visibility', 'description' => 'School leaders get structured data across academic, finance and operations so decisions are based on real records.'],
        ['icon' => 'bi-puzzle-fill', 'title' => 'Expandable Modules', 'description' => 'The platform can grow from core school management to higher education, hostel, transport, accounting and future add-ons.'],
    ];
    $featureFlows = [
        ['step' => '01', 'title' => 'Collect the data once', 'description' => 'Student, staff, class and finance records become the base for every module.'],
        ['step' => '02', 'title' => 'Run daily workflows', 'description' => 'Attendance, homework, timetable, fees, notices and reports work from the same records.'],
        ['step' => '03', 'title' => 'Share the right updates', 'description' => 'Parents, students, teachers and admins receive the information meant for them.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $section?->title ?: 'Explore Every Module' }} | {{ $brandName }}</title>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.6;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}.container{max-width:1200px;margin:0 auto;padding:0 24px}.util-bar{background:var(--warm);border-bottom:1px solid var(--border);padding:7px 0;font-size:13px;color:var(--muted)}.util-bar .container{display:flex;justify-content:space-between;align-items:center}.util-bar a{color:var(--navy);text-decoration:none;font-weight:600}.util-sep{margin:0 10px;color:var(--border)}.navbar{background:rgba(241,239,232,.96);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:999}.navbar.stuck{box-shadow:0 2px 20px rgba(0,0,0,.07);border-bottom-color:transparent}.nav-wrap{max-width:1200px;margin:0 auto;padding:0 24px;height:64px;display:flex;align-items:center;justify-content:space-between}.nav-logo{display:flex;align-items:center;gap:10px;text-decoration:none}.nav-logo-box{width:38px;height:38px;background:var(--navy);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;position:relative}.nav-logo-box::before{content:'';width:22px;height:22px;border-radius:999px;background:radial-gradient(circle at 50% 50%,#fff 0 5px,transparent 5px),radial-gradient(circle at 50% 6%,#fff 0 3px,transparent 3px),radial-gradient(circle at 86% 30%,#fff 0 3px,transparent 3px),radial-gradient(circle at 86% 70%,#fff 0 3px,transparent 3px),radial-gradient(circle at 50% 94%,#fff 0 3px,transparent 3px),radial-gradient(circle at 14% 70%,#fff 0 3px,transparent 3px),radial-gradient(circle at 14% 30%,#fff 0 3px,transparent 3px);border:1.5px solid rgba(255,255,255,.95)}.nav-logo-box i{display:none}.nav-logo-name{font-size:21px;font-weight:800;color:var(--navy);letter-spacing:-.03em}.nav-logo-name em{color:var(--orange);font-style:normal}.nav-links{display:flex;list-style:none;gap:26px}.nav-links a{font-size:14px;font-weight:600;color:var(--text);text-decoration:none}.nav-links a:hover,.nav-links a.active{color:var(--navy)}.nav-btns{display:flex;gap:8px;align-items:center}.btn-ghost{font-size:14px;font-weight:600;color:var(--navy);text-decoration:none;padding:8px 16px;border:1.5px solid var(--border);border-radius:8px}.btn-solid{font-size:14px;font-weight:600;color:#fff;background:var(--navy);text-decoration:none;padding:8px 20px;border-radius:8px}.btn-solid:hover{background:var(--navy-dk);color:#fff}.page-hero{position:relative;overflow:hidden;padding:96px 0 82px;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}.page-hero::before,.feature-section::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.35;background:radial-gradient(circle at 11% 24%,color-mix(in srgb,var(--page-accent) 56%,transparent) 0 4px,transparent 4.8px),radial-gradient(circle at 82% 18%,color-mix(in srgb,var(--page-primary) 48%,transparent) 0 7px,transparent 7.8px),linear-gradient(45deg,color-mix(in srgb,var(--page-primary) 34%,transparent),color-mix(in srgb,var(--page-accent) 24%,transparent)) 72% 68%/18px 18px no-repeat,conic-gradient(from 30deg,transparent 0 33%,color-mix(in srgb,var(--page-accent) 42%,transparent) 33% 66%,transparent 66%) 91% 50%/32px 32px no-repeat;animation:shapeDrift 12s ease-in-out infinite}.page-hero .container,.feature-section .container{position:relative;z-index:2}.hero-grid{display:grid;grid-template-columns:1fr .9fr;gap:64px;align-items:center}.eyebrow{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);margin-bottom:14px}.page-hero h1{font-size:clamp(42px,6vw,72px);line-height:.98;letter-spacing:-.04em;color:var(--page-primary);font-weight:900;margin-bottom:22px}.page-hero p{font-size:20px;color:var(--page-muted);max-width:690px}.hero-panel{background:linear-gradient(140deg,var(--page-primary),var(--page-accent));border-radius:14px;color:#fff;padding:34px;box-shadow:0 28px 72px rgba(0,0,0,.18)}.hero-panel h2{font-size:30px;line-height:1.15;margin-bottom:16px}.hero-panel ul{display:grid;gap:13px;list-style:none}.hero-panel li{display:flex;gap:10px;color:rgba(255,255,255,.88);font-weight:600}.hero-panel li::before{content:'';width:8px;height:8px;border-radius:99px;background:#fff;margin-top:9px;box-shadow:0 0 0 7px rgba(255,255,255,.14);flex:0 0 auto}.feature-section{position:relative;padding:76px 0;border-bottom:1px solid color-mix(in srgb,var(--navy) 8%,transparent);overflow:hidden}.section-head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:28px}.section-head h2{font-size:38px;line-height:1.1;color:var(--page-primary);letter-spacing:-.03em}.count{color:var(--page-muted);font-weight:700}.feature-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.feature-card{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;padding:24px;display:grid;grid-template-columns:58px 1fr;gap:18px;min-height:154px;box-shadow:0 16px 46px rgba(31,111,91,.06)}.feature-icon{width:58px;height:58px;border-radius:14px;background:var(--orange-lt);display:grid;place-items:center;color:var(--page-primary)}.feature-icon svg{width:28px;height:28px}.feature-icon i{font-size:25px}.feature-card h3{font-size:20px;color:var(--page-primary);margin-bottom:7px}.feature-card p{color:var(--page-muted)}.footer{background:var(--navy);padding:64px 0 32px;color:rgba(255,255,255,.75)}.ft-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:52px}.ft-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.025em;margin-bottom:10px}.ft-brand em{color:var(--orange);font-style:normal}.ft-tagline{font-size:14px;color:rgba(255,255,255,.5);line-height:1.65;margin-bottom:20px;max-width:270px}.ft-socials{display:flex;gap:8px}.ft-soc{width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,.1);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.65);text-decoration:none;font-size:15px}.ft-col-ttl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.9);margin-bottom:16px}.ft-links{list-style:none}.ft-links li{margin-bottom:10px}.ft-links a{font-size:14px;color:rgba(255,255,255,.55);text-decoration:none}.ft-links a:hover{color:#fff}.ft-divider{border:none;border-top:1px solid rgba(255,255,255,.1);margin-bottom:24px}.ft-bottom{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:rgba(255,255,255,.35)}@keyframes shapeDrift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(26px,-22px,0)}}@media(max-width:1024px){.hero-grid,.feature-grid{grid-template-columns:1fr}.ft-grid{grid-template-columns:1fr 1fr}}@media(max-width:640px){.util-bar .container{display:block}.nav-links{display:none}.nav-btns .btn-ghost{display:none}.page-hero{padding:64px 0}.page-hero h1{font-size:38px}.section-head{display:block}.feature-grid,.ft-grid{grid-template-columns:1fr}.ft-bottom{flex-direction:column;gap:6px;text-align:center}}
        .hero-panel{position:relative;min-height:330px;overflow:hidden}.hero-panel::before{content:'';position:absolute;inset:-40%;background:radial-gradient(circle,rgba(255,255,255,.18) 0 3px,transparent 4px);background-size:52px 52px;animation:panelDrift 12s linear infinite}.hero-panel>*{position:relative;z-index:2}.flow-line{position:absolute;left:62px;top:88px;bottom:68px;width:3px;background:rgba(255,255,255,.22);border-radius:99px}.flow-card{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);border-radius:12px;padding:13px 14px;margin-bottom:14px;backdrop-filter:blur(10px);animation:floatPanel 5s ease-in-out infinite}.flow-card:nth-child(3){margin-left:42px;animation-delay:-1.4s}.flow-card:nth-child(4){margin-left:18px;animation-delay:-2.8s}.flow-dot{width:34px;height:34px;border-radius:10px;background:#fff;color:var(--page-primary);display:grid;place-items:center;font-weight:900;box-shadow:0 8px 22px rgba(0,0,0,.12);flex:0 0 auto}.flow-card strong{display:block;color:#fff;font-size:15px}.flow-card span{color:rgba(255,255,255,.72);font-size:12px;font-weight:600}@keyframes panelDrift{to{transform:translate3d(52px,52px,0)}}@keyframes floatPanel{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
    </style>
</head>
<body>
    <div class="util-bar">
        <div class="container">
            <span>{{ $landingSettings['landing_topbar_text'] ?? 'Shikshara — Where schools find their flow.' }}</span>
            <div>
                <a href="{{ route('landing') }}#demo">Request a Demo</a><span class="util-sep">|</span>
                <a href="{{ $landingSettings['landing_sales_url'] ?? '#' }}">{{ $landingSettings['landing_sales_label'] ?? 'Contact Sales' }}</a><span class="util-sep">|</span>
                <a href="{{ url('/superadmin/login') }}">Super Admin</a>
            </div>
        </div>
    </div>

    <nav class="navbar" id="mainNav">
        <div class="nav-wrap">
            <a href="{{ route('landing') }}" class="nav-logo">
                <div class="nav-logo-box"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="nav-logo-name">{{ str_replace($brandAccent, '', $brandName) }}<em>{{ $brandAccent }}</em></span>
            </a>
            <ul class="nav-links">
                <li><a class="active" href="{{ route('landing.features') }}">Features</a></li>
                <li><a href="{{ route('landing.modules') }}">Modules</a></li>
                <li><a href="{{ route('landing.plans') }}">Pricing</a></li>
                <li><a href="{{ route('landing') }}#how-it-works">How It Works</a></li>
                <li><a href="{{ route('landing.contact') }}">Contact</a></li>
            </ul>
            <div class="nav-btns">
                <a href="{{ url('/login') }}" class="btn-ghost">School Login</a>
                <a href="{{ route('landing') }}#register" class="btn-solid">Register Free</a>
            </div>
        </div>
    </nav>

    <main>
        <section class="page-hero">
            <div class="container hero-grid">
                <div>
                    <div class="eyebrow">{{ $section?->eyebrow ?: 'PLATFORM FEATURES' }}</div>
                    <h1>Built to Run the Whole School</h1>
                    <p>Shikshara is designed around daily school workflows, not just isolated modules. It connects people, records and decisions in one clean system.</p>
                </div>
                <aside class="hero-panel">
                    <div class="flow-line"></div>
                    <div class="flow-card"><div class="flow-dot">1</div><div><strong>Collect records</strong><span>Students, staff, classes and fees</span></div></div>
                    <div class="flow-card"><div class="flow-dot">2</div><div><strong>Run workflows</strong><span>Attendance, timetable, homework and billing</span></div></div>
                    <div class="flow-card"><div class="flow-dot">3</div><div><strong>Share updates</strong><span>Parents, students, teachers and admins</span></div></div>
                </aside>
            </div>
        </section>

        <section class="feature-section">
            <div class="container">
                <div class="section-head">
                    <h2>Feature Experience</h2>
                    <span class="count">Built for daily use</span>
                </div>
                <div class="feature-grid">
                    @foreach($featureHighlights as $feature)
                        <article class="feature-card">
                            <div class="feature-icon"><i class="bi {{ $feature['icon'] }}"></i></div>
                            <div>
                                <h3>{{ $feature['title'] }}</h3>
                                <p>{{ $feature['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section">
            <div class="container">
                <div class="section-head">
                    <h2>How the System Flows</h2>
                    <span class="count">Simple operating rhythm</span>
                </div>
                <div class="feature-grid">
                    @foreach($featureFlows as $flow)
                        <article class="feature-card">
                            <div class="feature-icon" style="font-weight:900;font-size:20px">{{ $flow['step'] }}</div>
                            <div>
                                <h3>{{ $flow['title'] }}</h3>
                                <p>{{ $flow['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    @if($footer)
    <footer class="footer">
        <div class="container">
            <div class="ft-grid">
                <div>
                    <div class="ft-brand">{{ str_replace($brandAccent, '', $brandName) }}<em>{{ $brandAccent }}</em></div>
                    <div class="ft-tagline">{{ $footer?->subtitle ?? '' }}</div>
                    <div class="ft-socials">
                        @foreach(['facebook','twitter-x','linkedin','youtube'] as $s)
                            <a href="#" class="ft-soc"><i class="bi bi-{{ $s }}"></i></a>
                        @endforeach
                    </div>
                </div>
                @foreach($footer?->items ?? [] as $group)
                    <div>
                        <div class="ft-col-ttl">{{ $group['group'] ?? '' }}</div>
                        <ul class="ft-links">
                            @foreach($group['links'] ?? [] as $link)
                                <li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <hr class="ft-divider">
            <div class="ft-bottom">
                <span>© {{ date('Y') }} {{ $brandName }}. All rights reserved. Built in Nepal.</span>
                <span>Where schools find their flow.</span>
            </div>
        </div>
    </footer>
    @endif
    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });
    </script>
</body>
</html>
