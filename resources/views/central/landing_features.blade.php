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
    /* ── Flagship deep-dives — moved from the home page, expanded with full detail ── */
    $flagships = [
        [
            'id' => 'ai-suite', 'icon' => 'bi-stars', 'kicker' => 'Built-in, human-approved', 'title' => 'AI Suite', 'tag' => 'Pro & Max',
            'lead' => 'AI woven into daily school work — it drafts, you approve. Nothing reaches a parent or your website without a human click.',
            'body' => 'The AI Suite is not a chatbot bolted onto the side. It runs on your school\'s own live records — students, attendance, fees, exams, staff — so every answer and every draft is grounded in real data. Admins ask the Copilot questions in plain language, teachers get report remarks and homework drafts written from actual performance, and the office gets notices and SMS prepared in seconds. Smart Triggers watch for events like absences, birthdays and upcoming exams, then quietly draft the right message into your AI Inbox where a human reviews and sends it.',
            'points' => [
                'Copilot answers questions from your live school data — attendance, fees, exams, staff',
                'AI-drafted notices, SMS, homework and per-student report remarks',
                'Daily attendance, fee and exam insights with student risk analysis',
                'Smart Triggers draft caring messages into your AI Inbox for approval',
                'AI Import Hub maps old data from any CSV into the system',
                'Website content and leave applications drafted on request',
            ],
            'steps' => [
                ['Ask or trigger', 'Type a question to the Copilot, or let a Smart Trigger detect an event worth acting on.'],
                ['AI drafts', 'The AI works from your real records and drafts an answer, message or document.'],
                ['You approve', 'Every outgoing message waits in the AI Inbox until a human clicks send.'],
            ],
            'link' => ['label' => 'Explore the full AI page', 'route' => 'landing.ai'],
        ],
        [
            'id' => 'quiz', 'icon' => 'bi-trophy-fill', 'kicker' => 'Grades 1–10 · Nepal curriculum', 'title' => 'Quiz Competition System', 'tag' => 'Add-on',
            'lead' => 'A curated, curriculum-aligned question bank with practice and school competitions — zero authoring work for your teachers.',
            'body' => 'The question bank is built around the Nepal school curriculum for grades 1–10, with picture-based questions for the youngest classes so early readers can play too. Students practise at their own pace in practice mode, then the school runs timed competitions where whole classes compete. Leaderboards update per class and school-wide, and the anti-cheat review plus readiness checks help teachers verify a competition is fair before results are published.',
            'points' => [
                'Ready-made question bank aligned to the Nepal curriculum, grades 1–10',
                'Picture-based questions for lower grades — accessible before fluent reading',
                'Practice mode for self-paced revision, any time',
                'Timed school competitions with fixed windows',
                'Class and school-wide leaderboards',
                'Anti-cheat review and competition readiness checks',
            ],
            'steps' => [
                ['Pick the scope', 'Choose classes, subjects and the question set — the bank is already filled.'],
                ['Run it', 'Students practise or compete in timed sessions from their own accounts.'],
                ['Review & rank', 'Anti-cheat review runs, then leaderboards celebrate the winners.'],
            ],
            'link' => ['label' => 'See modules & add-ons', 'route' => 'landing.modules'],
        ],
        [
            'id' => 'payroll', 'icon' => 'bi-cash-stack', 'kicker' => 'Templates → runs → payslips', 'title' => 'Staff Payroll', 'tag' => 'Pro & Max',
            'lead' => 'Set salary structures once, then run payroll in one click — tax, leave, advances and awards included, posted straight to your ledger.',
            'body' => 'Payroll starts with salary templates: define each staff member\'s earnings and deductions once, and every month builds itself from there. Tax slabs are configured to your rules, approved leave and attendance flow in automatically, and advances and awards adjust the run without spreadsheets. When you confirm a payroll run, payslips are generated for every staff member and the whole run posts to the school\'s office accounting ledger in one click — so finance reports always match what was actually paid.',
            'points' => [
                'Salary templates with reusable earnings and deduction lines',
                'Configurable tax slabs applied automatically each run',
                'Approved leave, advances and awards folded into the calculation',
                'Attendance and timetable data synced into pay',
                'Payslips generated per staff member, every run',
                'One-click posting into the office accounting ledger',
            ],
            'steps' => [
                ['Set up once', 'Create salary templates and tax configuration for your staff.'],
                ['Run monthly', 'Start a payroll run — leave, advances and attendance are pulled in automatically.'],
                ['Pay & post', 'Confirm to generate payslips and post the run to your ledger.'],
            ],
            'link' => ['label' => 'Compare plans', 'route' => 'landing.plans'],
        ],
        [
            'id' => 'timetable', 'icon' => 'bi-calendar2-week-fill', 'kicker' => 'Clash-free scheduling', 'title' => 'Smart Timetable', 'tag' => 'Pro & Max',
            'lead' => 'Build schedules fast — double-booked teachers and rooms are caught before you can even save, with clear fix-it messages.',
            'body' => 'Start from period templates and operating days, assign rooms and teachers, and build a class\'s week in minutes. The conflict engine checks every assignment as you make it: a teacher already teaching elsewhere, a room already occupied, an availability window that says no, or a daily load cap about to be exceeded — each conflict is blocked before saving, with a message that tells you exactly which class, day and period caused it. When a teacher is absent, the substitution finder lists only teachers who are genuinely free in that slot, and the workload view helps you keep every teacher\'s week balanced.',
            'points' => [
                'Period templates, rooms and operating days as reusable building blocks',
                'Teacher and room conflict detection before anything saves',
                'Clear, located error messages — which class, which day, which period',
                'Availability windows and daily load caps per teacher',
                'Substitutions that only suggest genuinely free teachers',
                'Period exchanges and a school-wide workload view',
            ],
            'steps' => [
                ['Define the frame', 'Set period templates, rooms and the days your school runs.'],
                ['Build the week', 'Assign subjects and teachers — conflicts are flagged the moment they appear.'],
                ['Adapt daily', 'Handle absences with substitutions and exchanges, keeping workloads visible.'],
            ],
            'link' => ['label' => 'See modules in detail', 'route' => 'landing.modules'],
        ],
        [
            'id' => 'website', 'icon' => 'bi-globe2', 'kicker' => 'Your public site, built in', 'title' => 'School Website (CMS)', 'tag' => 'Lite, Pro & Max',
            'lead' => 'Every school gets a real public website out of the box — pages, news, events and galleries you manage yourself, powered by the same data you already keep.',
            'body' => 'The website is not a separate product you have to build and host — it comes with Shikshara and runs on your school\'s subdomain from day one. A homepage made of reorderable blocks, editable hero banners, a news feed, an events calendar, photo galleries, teacher profiles, testimonials, an FAQ and custom pages are all managed from your admin panel, no web designer needed. Prospective parents read your notices and browse your gallery, then submit an admission enquiry that lands straight in your Reception inbox. Click "Load Demo Website" to fill it with realistic sample content and edit from there, let the AI draft news posts and page copy for you, and — on Max — point your own domain at it so it lives at your school\'s real web address.',
            'points' => [
                'Homepage of reorderable blocks + editable hero banners — no coding',
                'News posts, events calendar and photo galleries you publish yourself',
                'Teacher profiles, testimonials, FAQ and unlimited custom pages',
                'Admission enquiry form flows straight into your Reception inbox',
                'One-click "Load Demo Website" to start from realistic content',
                'AI drafts news and page copy; connect your own domain on Max',
            ],
            'steps' => [
                ['Turn it on', 'Enable the website — or click Load Demo to start from a full sample site.'],
                ['Make it yours', 'Edit hero, blocks, pages, news and galleries from the admin panel; let AI draft the words.'],
                ['Go live', 'Publish on your Shikshara subdomain, or point your own custom domain at it (Max).'],
            ],
            'link' => ['label' => 'See where it\'s included', 'route' => 'landing.plans'],
        ],
    ];
    $featureHighlights = [
        ['icon' => 'bi-diagram-3-fill', 'title' => 'One Connected School Flow', 'description' => 'Admissions, academics, attendance, billing, communication, reports and AI insights stay connected instead of living in separate tools.'],
        ['icon' => 'bi-speedometer2', 'title' => 'Faster Daily Administration', 'description' => 'Admins can move from student records to fees, notices, results and reports with fewer repeated entries and AI-assisted drafts.'],
        ['icon' => 'bi-shield-check', 'title' => 'Role-Based Access', 'description' => 'Super admin, school admin, teacher, student and parent experiences are separated so each user sees only what matters.'],
        ['icon' => 'bi-phone-fill', 'title' => 'Parent and Student Access', 'description' => 'Families can see important updates while schools use AI to prepare clearer notices, reminders and academic messages.'],
        ['icon' => 'bi-stars', 'title' => 'AI Built Into Daily Work', 'description' => 'Generate notices, SMS, report remarks, homework ideas and plain-language insights without leaving the school system.'],
        ['icon' => 'bi-bar-chart-fill', 'title' => 'Clear Operational Visibility', 'description' => 'School leaders get structured data and AI signals across academics, finance and operations so decisions are based on real records.'],
        ['icon' => 'bi-puzzle-fill', 'title' => 'Expandable Modules', 'description' => 'The platform can grow from core school management to AI, higher education, hostel, transport, accounting and future add-ons.'],
    ];
    $featureFlows = [
        ['step' => '01', 'title' => 'Collect the data once', 'description' => 'Student, staff, class and finance records become the base for every module and AI insight.'],
        ['step' => '02', 'title' => 'Run daily workflows', 'description' => 'Attendance, homework, timetable, fees, notices and reports work from the same records with AI helping draft and explain.'],
        ['step' => '03', 'title' => 'Share the right updates', 'description' => 'Parents, students, teachers and admins receive clearer information, with AI helping prepare the message faster.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => ($section?->title ?: 'Explore Every Module') . ' | ' . $brandName,
        'seoDescription' => $section?->subtitle ?: 'Explore Shikshara features for school operations, AI-assisted communication, analytics, finance, attendance, exams, hostel and transport.',
        'seoUrl' => route('landing.features'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.6;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}.container{max-width:1200px;margin:0 auto;padding:0 24px}/* navbar styles now in central/partials/landing-nav.blade.php */.page-hero{position:relative;overflow:hidden;padding:96px 0 82px;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}.page-hero::before,.feature-section::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.48;background:radial-gradient(circle at 11% 24%,color-mix(in srgb,var(--page-accent) 56%,transparent) 0 4px,transparent 4.8px),radial-gradient(circle at 82% 18%,color-mix(in srgb,var(--page-primary) 48%,transparent) 0 7px,transparent 7.8px),linear-gradient(45deg,color-mix(in srgb,var(--page-primary) 34%,transparent),color-mix(in srgb,var(--page-accent) 24%,transparent)) 72% 68%/18px 18px no-repeat,conic-gradient(from 30deg,transparent 0 33%,color-mix(in srgb,var(--page-accent) 42%,transparent) 33% 66%,transparent 66%) 91% 50%/32px 32px no-repeat;animation:shapeDrift 12s ease-in-out infinite}.page-hero .container,.feature-section .container{position:relative;z-index:2}.hero-grid{display:grid;grid-template-columns:1fr .9fr;gap:64px;align-items:center}.eyebrow{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);margin-bottom:14px}.page-hero h1{font-size:clamp(42px,6vw,72px);line-height:.98;letter-spacing:-.04em;color:var(--page-primary);font-weight:900;margin-bottom:22px}.page-hero p{font-size:20px;color:var(--page-muted);max-width:690px}.hero-panel{background:linear-gradient(140deg,var(--page-primary),var(--page-accent));border-radius:14px;color:#fff;padding:34px;box-shadow:0 28px 72px rgba(0,0,0,.18)}.hero-panel h2{font-size:30px;line-height:1.15;margin-bottom:16px}.hero-panel ul{display:grid;gap:13px;list-style:none}.hero-panel li{display:flex;gap:10px;color:rgba(255,255,255,.88);font-weight:600}.hero-panel li::before{content:'';width:8px;height:8px;border-radius:99px;background:#fff;margin-top:9px;box-shadow:0 0 0 7px rgba(255,255,255,.14);flex:0 0 auto}.feature-section{position:relative;padding:76px 0;border-bottom:1px solid color-mix(in srgb,var(--navy) 8%,transparent);overflow:hidden}.section-head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:28px}.section-head h2{font-size:38px;line-height:1.1;color:var(--page-primary);letter-spacing:-.03em}.count{color:var(--page-muted);font-weight:700}.feature-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.feature-card{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;padding:24px;display:grid;grid-template-columns:58px 1fr;gap:18px;min-height:154px;box-shadow:0 16px 46px rgba(31,111,91,.06)}.feature-icon{width:58px;height:58px;border-radius:14px;background:var(--orange-lt);display:grid;place-items:center;color:var(--page-primary)}.feature-icon svg{width:28px;height:28px}.feature-icon i{font-size:25px}.feature-card h3{font-size:20px;color:var(--page-primary);margin-bottom:7px}.feature-card p{color:var(--page-muted)}.footer{background:var(--navy);padding:64px 0 32px;color:rgba(255,255,255,.75)}.ft-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:52px}.ft-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.025em;margin-bottom:10px}.ft-brand em{color:var(--orange);font-style:normal}.ft-tagline{font-size:14px;color:rgba(255,255,255,.5);line-height:1.65;margin-bottom:20px;max-width:270px}.ft-socials{display:flex;gap:8px}.ft-soc{width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,.1);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.65);text-decoration:none;font-size:15px}.ft-col-ttl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.9);margin-bottom:16px}.ft-links{list-style:none}.ft-links li{margin-bottom:10px}.ft-links a{font-size:14px;color:rgba(255,255,255,.55);text-decoration:none}.ft-links a:hover{color:#fff}.ft-divider{border:none;border-top:1px solid rgba(255,255,255,.1);margin-bottom:24px}.ft-bottom{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:rgba(255,255,255,.35)}@keyframes shapeDrift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(26px,-22px,0)}}@media(max-width:1024px){.hero-grid,.feature-grid{grid-template-columns:1fr}.ft-grid{grid-template-columns:1fr 1fr}}@media(max-width:640px){.util-bar .container{display:block}.nav-links{display:none}.nav-btns .btn-ghost{display:none}.page-hero{padding:64px 0}.page-hero h1{font-size:38px}.section-head{display:block}.feature-grid,.ft-grid{grid-template-columns:1fr}.ft-bottom{flex-direction:column;gap:6px;text-align:center}}
        /* ── Flagship deep-dives ── */
        .deep-card{position:relative;background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 12%,transparent);border-radius:16px;padding:clamp(26px,3.4vw,44px);margin-bottom:26px;box-shadow:0 18px 52px rgba(31,111,91,.07);overflow:hidden}
        .deep-card::after{content:'';position:absolute;top:-70px;right:-70px;width:210px;height:210px;border-radius:50%;background:radial-gradient(circle,color-mix(in srgb,var(--page-accent) 22%,transparent),transparent 70%);pointer-events:none}
        .deep-head{display:flex;align-items:center;gap:16px;margin-bottom:16px;padding-right:110px;position:relative;z-index:2}
        .deep-ico{width:56px;height:56px;border-radius:14px;flex:0 0 auto;display:grid;place-items:center;font-size:26px;background:var(--orange-lt);color:var(--page-primary);border:1px solid color-mix(in srgb,var(--navy) 14%,transparent)}
        .deep-kicker{font-size:11.5px;font-weight:800;letter-spacing:.11em;text-transform:uppercase;color:var(--page-muted)}
        .deep-ttl{font-size:clamp(24px,2.6vw,32px);font-weight:900;letter-spacing:-.02em;color:var(--page-primary);line-height:1.1}
        .deep-tag{position:absolute;top:24px;right:24px;z-index:3;font-size:11px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;background:var(--page-primary);color:#fff;border-radius:999px;padding:5px 13px}
        .deep-lead{font-size:17.5px;font-weight:700;color:var(--page-text);margin-bottom:12px;max-width:820px;position:relative;z-index:2}
        .deep-body{font-size:15px;line-height:1.75;color:var(--page-muted);max-width:860px;margin-bottom:22px;position:relative;z-index:2}
        .deep-cols{display:grid;grid-template-columns:1.15fr .85fr;gap:clamp(20px,3vw,40px);align-items:start;position:relative;z-index:2}
        .deep-sub{font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--page-accent);margin-bottom:12px}
        .deep-ul{list-style:none;display:grid;gap:10px}
        .deep-ul li{display:flex;gap:10px;align-items:flex-start;font-size:14.5px;font-weight:600;color:var(--page-text);line-height:1.5}
        .deep-ul i{color:var(--page-accent);margin-top:2px;flex:0 0 auto}
        .deep-steps{display:grid;gap:12px}
        .deep-step{display:flex;gap:13px;align-items:flex-start;background:color-mix(in srgb,var(--page-accent) 7%,var(--page-surface));border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;padding:14px 16px}
        .deep-step-n{width:32px;height:32px;border-radius:9px;flex:0 0 auto;display:grid;place-items:center;font-weight:900;font-size:14px;background:var(--page-primary);color:#fff}
        .deep-step strong{display:block;font-size:14.5px;color:var(--page-primary);margin-bottom:2px}
        .deep-step span{font-size:13px;color:var(--page-muted);line-height:1.55}
        .deep-link{display:inline-flex;align-items:center;gap:8px;margin-top:18px;font-size:14px;font-weight:800;color:var(--page-primary);text-decoration:none;position:relative;z-index:2}
        .deep-link:hover{color:var(--page-accent)}
        @media(max-width:900px){.deep-cols{grid-template-columns:1fr}.deep-head{padding-right:0}.deep-tag{position:static;display:inline-block;margin-bottom:12px}}
        .hero-panel{position:relative;min-height:330px;overflow:hidden}.hero-panel::before{content:'';position:absolute;inset:-40%;background:radial-gradient(circle,rgba(255,255,255,.18) 0 3px,transparent 4px);background-size:52px 52px;animation:panelDrift 12s linear infinite}.hero-panel>*{position:relative;z-index:2}.flow-line{position:absolute;left:62px;top:88px;bottom:68px;width:3px;background:rgba(255,255,255,.22);border-radius:99px}.flow-card{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);border-radius:12px;padding:13px 14px;margin-bottom:14px;backdrop-filter:blur(10px);animation:floatPanel 5s ease-in-out infinite}.flow-card:nth-child(3){margin-left:42px;animation-delay:-1.4s}.flow-card:nth-child(4){margin-left:18px;animation-delay:-2.8s}.flow-dot{width:34px;height:34px;border-radius:10px;background:#fff;color:var(--page-primary);display:grid;place-items:center;font-weight:900;box-shadow:0 8px 22px rgba(0,0,0,.12);flex:0 0 auto}.flow-card strong{display:block;color:#fff;font-size:15px}.flow-card span{color:rgba(255,255,255,.72);font-size:12px;font-weight:600}@keyframes panelDrift{to{transform:translate3d(52px,52px,0)}}@keyframes floatPanel{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
	    </style>
    <style>
        @media(max-width:768px){
            body{overflow-x:hidden}.container{padding:0 18px}.page-hero{padding:58px 0 46px}.page-hero h1{font-size:clamp(34px,10vw,44px)}.page-hero p{font-size:16px}.hero-panel{min-height:auto;padding:22px}.flow-line{display:none}.flow-card,.flow-card:nth-child(3),.flow-card:nth-child(4){margin-left:0}.feature-section{padding:54px 0}.section-head h2{font-size:30px}.feature-card{grid-template-columns:48px 1fr;gap:14px;padding:18px;min-height:0}.feature-icon{width:48px;height:48px;border-radius:12px}.feature-card h3{font-size:18px}
        }
        @media(max-width:420px){
            .feature-card{grid-template-columns:1fr}.feature-icon{margin-bottom:2px}.hero-panel{display:none}
        }
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'features'])

    <main>
        <section class="page-hero">
            <div class="container hero-grid">
                <div>
                    <div class="eyebrow">{{ $section?->eyebrow ?: 'PLATFORM FEATURES' }}</div>
                    <h1>Built to Run the Whole School</h1>
                    <p>Shikshara is designed around daily school workflows, not just isolated modules. It connects people, records, AI assistance and decisions in one clean system.</p>
                </div>
                <aside class="hero-panel">
                    <div class="flow-line"></div>
                    <div class="flow-card"><div class="flow-dot">1</div><div><strong>Collect records</strong><span>Students, staff, classes and fees</span></div></div>
                    <div class="flow-card"><div class="flow-dot">2</div><div><strong>Run workflows</strong><span>Attendance, timetable, homework and billing</span></div></div>
                    <div class="flow-card"><div class="flow-dot">3</div><div><strong>Share updates</strong><span>Parents, students, teachers and admins</span></div></div>
                </aside>
            </div>
        </section>

        <section class="feature-section" id="flagships">
            <div class="container">
                <div class="section-head">
                    <h2>Flagship Features, In Depth</h2>
                    <span class="count">The systems schools ask about most</span>
                </div>
                @foreach($flagships as $fs)
                    <article class="deep-card" id="{{ $fs['id'] }}">
                        <div class="deep-tag">{{ $fs['tag'] }}</div>
                        <div class="deep-head">
                            <div class="deep-ico"><i class="bi {{ $fs['icon'] }}"></i></div>
                            <div>
                                <div class="deep-kicker">{{ $fs['kicker'] }}</div>
                                <div class="deep-ttl">{{ $fs['title'] }}</div>
                            </div>
                        </div>
                        <p class="deep-lead">{{ $fs['lead'] }}</p>
                        <p class="deep-body">{{ $fs['body'] }}</p>
                        <div class="deep-cols">
                            <div>
                                <div class="deep-sub">What you get</div>
                                <ul class="deep-ul">
                                    @foreach($fs['points'] as $pt)
                                        <li><i class="bi bi-check-circle-fill"></i>{{ $pt }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <div>
                                <div class="deep-sub">How it works</div>
                                <div class="deep-steps">
                                    @foreach($fs['steps'] as $i => $step)
                                        <div class="deep-step">
                                            <div class="deep-step-n">{{ $i + 1 }}</div>
                                            <div>
                                                <strong>{{ $step[0] }}</strong>
                                                <span>{{ $step[1] }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <a class="deep-link" href="{{ route($fs['link']['route']) }}">{{ $fs['link']['label'] }} <i class="bi bi-arrow-right"></i></a>
                    </article>
                @endforeach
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

    @include('central.partials.landing-footer')
    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });
    </script>
</body>
</html>
