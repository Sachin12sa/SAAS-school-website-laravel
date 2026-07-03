@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $palette = [
        'background' => $landingTheme['page_bg'], 'surface' => $landingTheme['surface'],
        'text' => $landingTheme['text'], 'muted' => $landingTheme['muted'],
        'accent' => $landingTheme['accent'], 'primary' => $landingTheme['primary'],
    ];
    $planNames = collect($plans ?? [])->pluck('name')->filter()->implode(', ') ?: 'Free, Lite, Pro and Max';

    /* ── Researched, sales/onboarding FAQ. Grounded in the real product:
       multi-tenant SaaS, Khalti + Stripe, Bikram Sambat, AI on Pro/Max,
       add-ons, Higher Education, built-in website, tenant data isolation. ── */
    $faqGroups = [
        ['id' => 'getting-started', 'label' => 'Getting Started', 'icon' => 'bi-rocket-takeoff-fill', 'items' => [
            ['What exactly is '.$brandName.'?', $brandName.' is a complete, cloud-based school management platform built for schools in Nepal — with AI woven into daily work. From admissions, attendance and exams to fees, payroll, communication and a public school website, every part runs from one connected system instead of separate registers and spreadsheets.'],
            ['Is it a good fit for my school?', 'Yes for most setups: pre-school through Grade 12 schools, and colleges/campuses through the Higher Education mode (programs, semesters, batches and GPA). Whether you have 80 students or several thousand, the same system scales with you — you switch on only the modules you need.'],
            ['How long does it take to get started?', 'The core setup — school profile, academic session, classes, subjects and grading — takes about 15 to 30 minutes. Import your student list from a spreadsheet, invite your staff, and you can be running attendance and fees the same afternoon. A step-by-step Getting Started guide walks you through it.'],
            ['Do I need any technical skills or an IT person?', 'No. Everything is done through simple forms in your admin panel — no installation, no servers to manage, no coding. If you can use email and a spreadsheet, you can run '.$brandName.'.'],
            ['Can I try it before paying?', 'Yes. Start on the <b>Free plan</b> with no card required, and every paid plan comes with a <b>14-day free trial</b>. Register your school, explore with your own data, and upgrade only when you are ready.'],
        ]],
        ['id' => 'plans-pricing', 'label' => 'Plans & Pricing', 'icon' => 'bi-tags-fill', 'items' => [
            ['What plans are available?', 'There are four plans — '.$planNames.'. Free covers the essentials to get going; Lite, Pro and Max progressively unlock more modules, automation and AI. The full breakdown is on the <a href="'.route('landing.plans').'">Pricing page</a>, where you can compare every feature side by side.'],
            ['How much does it cost?', 'Pricing is shown in Nepali Rupees on the <a href="'.route('landing.plans').'">Pricing page</a>, with monthly, quarterly and yearly billing (longer cycles are discounted). The Free plan is genuinely free. Add-ons like Hostel, Health, Inventory and the Quiz Competition system are priced separately.'],
            ['Can I upgrade or downgrade later?', 'Anytime. Upgrading unlocks the new modules and AI features immediately — no reinstall, they simply appear. If your needs change, you can move down a plan too. Your data always stays intact.'],
            ['What payment methods do you accept?', 'For schools in Nepal, payment is through <b>Khalti</b>. International schools can pay by card through <b>Stripe</b>. You can pay monthly, quarterly or yearly.'],
            ['What happens if I stop paying?', 'Your school\'s portal access is paused until the subscription is renewed — but <b>your data is retained</b>, not deleted. Resume payment and everything is exactly where you left it.'],
            ['Are there any setup or hidden fees?', 'No setup fee and no hidden charges. You pay your plan (and any add-ons you choose). Onboarding help and support are included.'],
        ]],
        ['id' => 'nepal', 'label' => 'Built for Nepal', 'icon' => 'bi-geo-alt-fill', 'items' => [
            ['Does it support the Bikram Sambat calendar?', 'Yes. '.$brandName.' supports the <b>Bikram Sambat</b> calendar across the whole system — sessions, attendance, fees, exams and the academic calendar all display B.S. dates the way your school expects. You choose your calendar system in settings.'],
            ['Is it designed around Nepal\'s school system?', 'It is built for Nepal first. That means Khalti payments, Bikram Sambat dates, a curriculum-aligned Quiz question bank for Grades 1–10, Higher Education mode for +2 and campuses, and workflows that match how Nepali schools actually run — with international support as a secondary option.'],
            ['Can we use it in Nepali?', 'Yes — the AI can draft notices, SMS and messages in Nepali or English, and content you enter (notices, names, pages) is shown exactly as you write it, in either language.'],
        ]],
        ['id' => 'features', 'label' => 'Features & Modules', 'icon' => 'bi-grid-1x2-fill', 'items' => [
            ['What can '.$brandName.' actually do?', 'Core school management (students, attendance, exams, fees, timetable, communication), plus finance and office accounting, staff HR and payroll, a public school website, and operational modules like library, transport, hostel, health and inventory. On top sits the AI Suite. Browse everything on the <a href="'.route('landing.modules').'">Modules</a> and <a href="'.route('landing.features').'">Features</a> pages.'],
            ['Do we get a school website too?', 'Yes — a real public website comes built in, running on your '.$brandName.' subdomain: a homepage of editable blocks, news, events, photo galleries, teacher profiles, an FAQ and an admission-enquiry form that lands in your Reception inbox. On the Max plan you can point your own domain at it. Click "Load Demo Website" to start from sample content.'],
            ['Can it run a college or +2, not just a school?', 'Yes. <b>Higher Education mode</b> organises students into faculties, programs, semesters and batches, takes subject-wise attendance, and computes credit-weighted GPA and CGPA. School classes and college programs can even coexist in the same institution.'],
            ['What are add-ons?', 'Some specialised modules — <b>Hostel, Health, Inventory</b> and the <b>Quiz Competition system</b> — are optional add-ons you enable separately from your plan, so you only pay for what your school actually uses.'],
            ['Is there a mobile app?', $brandName.' is designed mobile-first: every portal — admin, teacher, student and parent — works cleanly on a phone browser, and the platform is API-first so families get a fast, app-like experience. QR-based attendance and instant fee/notice alerts are part of that mobile experience.'],
        ]],
        ['id' => 'ai', 'label' => 'AI Suite', 'icon' => 'bi-stars', 'items' => [
            ['What does the AI actually do?', 'It drafts the writing a school office does all day — notices, SMS, homework, per-student report remarks and website copy — all from your real data. It answers questions about your school in plain language (the Copilot), spots students at risk early, and quietly prepares caring messages when things like absences or overdue fees come up.'],
            ['Will the AI send messages to parents on its own?', '<b>No — never.</b> The one rule of the '.$brandName.' AI is: the AI drafts, a human approves. Every AI-prepared message, notice or web page waits in your AI Inbox until a person reviews and clicks send. Nothing goes out automatically.'],
            ['Is my school\'s data safe with the AI?', 'Yes. The AI only ever reads <b>your own school\'s data</b>, inside your own space — one school\'s information is never used to answer another\'s. Every AI action is logged with who approved it, and the AI respects the same role permissions your staff already have.'],
            ['Which plans include AI?', 'AI drafting, insights and Smart Triggers are part of the <b>Pro</b> plan and above; the full Copilot, student risk analysis, AI Knowledge Base and WhatsApp bot are on <b>Max</b>. See the <a href="'.route('landing.ai').'">AI page</a> for the complete picture.'],
        ]],
        ['id' => 'data-security', 'label' => 'Data, Security & Privacy', 'icon' => 'bi-shield-lock-fill', 'items' => [
            ['Where is our data stored, and who can see it?', 'Every school runs in its own isolated space on its own subdomain, in the cloud. Your records are never mixed with another school\'s, and within your school, role-based access means each person — admin, teacher, student, parent — sees only what belongs to them.'],
            ['Is our data backed up?', 'Yes. Data is hosted on managed cloud infrastructure with regular backups, so your records are protected against loss.'],
            ['Can '.$brandName.' staff access our data?', 'Only with your consent. If you raise a support request, an agent can enter your panel to help — but that access is <b>time-limited and fully logged</b>, and you can see and control it. No one browses your data quietly, and passwords are never shared.'],
            ['Can we export our data?', 'Your data is yours. Records and reports can be exported (most lists have an Export option), and financial statements, marksheets and reports can be generated and printed whenever you need them.'],
        ]],
        ['id' => 'setup-support', 'label' => 'Setup, Migration & Support', 'icon' => 'bi-life-preserver', 'items' => [
            ['We already use another system — can we bring our data in?', 'Yes. The <b>AI Import Hub</b> takes a spreadsheet (CSV) of your existing students, staff, classes or fees and maps the columns for you — the fastest way to move a whole school over. You can also enter records manually, or mix both.'],
            ['Do you help with onboarding and training?', 'Yes. Alongside the online Getting Started guide and full documentation, our team helps with setup, and — with your consent — can step into your panel to get you going. Response times scale with your plan.'],
            ['How do we get help when we need it?', 'Raise an in-app support request from Settings, or reach us through the <a href="'.route('landing.contact').'">Contact page</a>. For self-service, the <a href="'.route('landing.docs.hub').'">documentation hub</a> has step-by-step guides for every module.'],
            ['Is there documentation?', 'Plenty — a full online <a href="'.route('landing.docs.hub').'">documentation hub</a> with guides for setup, fees, payroll, timetable, AI, notifications and every module, all readable in your browser.'],
        ]],
    ];
    $faqTotal = collect($faqGroups)->sum(fn ($g) => count($g['items']));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => 'Frequently Asked Questions | ' . $brandName,
        'seoDescription' => 'Answers about ' . $brandName . ' — plans and pricing, the free trial, Khalti payments, Bikram Sambat, AI, data security, mobile access, migration and support for schools in Nepal.',
        'seoUrl' => route('landing.faqs'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faqGroups)->flatMap(fn ($g) => collect($g['items'])->map(fn ($i) => [
            '@type' => 'Question',
            'name' => strip_tags($i[0]),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($i[1])],
        ]))->values()->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}
        body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.65;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}
        .container{max-width:1000px;margin:0 auto;padding:0 24px}
        .page-hero{position:relative;overflow:hidden;padding:80px 0 56px;text-align:center;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}
        .page-hero::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.42;background:radial-gradient(circle at 12% 26%,color-mix(in srgb,var(--page-accent) 55%,transparent) 0 4px,transparent 5px),radial-gradient(circle at 86% 18%,color-mix(in srgb,var(--page-primary) 46%,transparent) 0 6px,transparent 7px),radial-gradient(circle at 78% 82%,color-mix(in srgb,var(--page-accent) 42%,transparent) 0 5px,transparent 6px);animation:drift 13s ease-in-out infinite}
        .page-hero .container{position:relative;z-index:2}
        .eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);background:color-mix(in srgb,var(--page-accent) 14%,transparent);border-radius:999px;padding:7px 15px;margin-bottom:16px}
        .page-hero h1{font-size:clamp(36px,5.4vw,58px);line-height:1.02;letter-spacing:-.035em;color:var(--page-primary);font-weight:900;margin-bottom:14px}
        .page-hero p{font-size:18px;color:var(--page-muted);max-width:600px;margin:0 auto}
        .faq-search{margin:26px auto 0;max-width:520px;position:relative}
        .faq-search i{position:absolute;left:16px;top:50%;transform:translateY(-50%);color:var(--page-muted);font-size:17px}
        .faq-search input{width:100%;font:inherit;font-size:15px;font-weight:600;color:var(--page-primary);background:var(--page-surface);border:1.5px solid color-mix(in srgb,var(--navy) 14%,transparent);border-radius:12px;padding:14px 16px 14px 44px;outline:none;box-shadow:0 12px 32px rgba(31,111,91,.07)}
        .faq-search input:focus{border-color:var(--page-primary)}
        .faq-body{padding:44px 0 84px}
        /* category chips */
        .cat-bar{display:flex;flex-wrap:wrap;gap:9px;justify-content:center;margin-bottom:34px}
        .cat-chip{display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:800;color:var(--page-muted);background:var(--page-surface);border:1.5px solid color-mix(in srgb,var(--navy) 12%,transparent);border-radius:999px;padding:9px 15px;cursor:pointer;text-decoration:none;transition:color .15s,border-color .15s,background .15s}
        .cat-chip:hover{color:var(--page-primary);border-color:color-mix(in srgb,var(--navy) 32%,transparent)}
        .cat-chip.on{color:#fff;background:var(--page-primary);border-color:var(--page-primary)}
        .cat-chip i{font-size:15px}
        /* groups + accordion */
        .faq-group{margin-bottom:34px}
        .faq-group-head{display:flex;align-items:center;gap:12px;margin-bottom:14px}
        .faq-group-ic{width:40px;height:40px;border-radius:11px;background:var(--orange-lt);display:grid;place-items:center;color:var(--page-primary);font-size:18px;flex:0 0 auto}
        .faq-group-head h2{font-size:21px;letter-spacing:-.02em;color:var(--page-primary)}
        .faq-item{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 11%,transparent);border-radius:12px;margin-bottom:10px;overflow:hidden;transition:border-color .18s,box-shadow .18s}
        .faq-item.open{border-color:color-mix(in srgb,var(--page-primary) 40%,transparent);box-shadow:0 14px 38px rgba(31,111,91,.08)}
        .faq-q{width:100%;text-align:left;background:none;border:0;cursor:pointer;font:inherit;font-size:16px;font-weight:700;color:var(--page-primary);padding:18px 20px;display:flex;align-items:center;gap:14px;line-height:1.4}
        .faq-q .qmark{margin-left:auto;flex:0 0 auto;width:26px;height:26px;border-radius:50%;background:color-mix(in srgb,var(--page-accent) 18%,transparent);color:var(--page-primary);display:grid;place-items:center;font-size:14px;transition:transform .25s,background .2s}
        .faq-item.open .qmark{transform:rotate(45deg);background:var(--page-primary);color:#fff}
        .faq-a{max-height:0;overflow:hidden;transition:max-height .3s ease}
        .faq-a-inner{padding:0 20px 20px;font-size:15px;line-height:1.75;color:var(--page-muted)}
        .faq-a-inner a{color:var(--page-primary);font-weight:700;text-decoration:underline;text-underline-offset:2px}
        .faq-a-inner b{color:var(--page-text)}
        .no-results{display:none;text-align:center;color:var(--page-muted);padding:36px 0;font-weight:600}
        /* CTA */
        .faq-cta{margin-top:20px;background:linear-gradient(135deg,var(--page-primary),color-mix(in srgb,var(--page-primary) 70%,#06281d));border-radius:18px;padding:clamp(28px,4vw,44px);text-align:center;color:#fff}
        .faq-cta h3{font-size:clamp(22px,3vw,30px);letter-spacing:-.02em;margin-bottom:8px}
        .faq-cta p{color:rgba(255,255,255,.8);max-width:520px;margin:0 auto 22px}
        .faq-cta-btns{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
        .faq-btn{display:inline-flex;align-items:center;gap:8px;font-weight:800;font-size:14.5px;border-radius:999px;padding:12px 26px;text-decoration:none}
        .faq-btn.solid{background:#fff;color:var(--page-primary)}
        .faq-btn.line{border:1.5px solid rgba(255,255,255,.5);color:#fff}
        @keyframes drift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(24px,-20px,0)}}
        @media(max-width:640px){body{overflow-x:hidden}.container{padding:0 18px}.page-hero{padding:52px 0 40px}.page-hero h1{font-size:clamp(30px,9vw,40px)}.page-hero p{font-size:16px}.faq-q{font-size:15px;padding:16px}}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'faqs'])

    <header class="page-hero">
        <div class="container">
            <span class="eyebrow"><i class="bi bi-patch-question-fill"></i> Frequently Asked Questions</span>
            <h1>Questions? We have answers.</h1>
            <p>Everything schools ask before choosing {{ $brandName }} — plans, payments, AI, data safety, setup and support.</p>
            <div class="faq-search">
                <i class="bi bi-search"></i>
                <input type="search" id="faqSearch" placeholder="Search questions — Khalti, trial, AI, data…" autocomplete="off">
            </div>
        </div>
    </header>

    <main class="faq-body">
        <div class="container">
            <div class="cat-bar" id="catBar">
                <button type="button" class="cat-chip on" data-cat="all"><i class="bi bi-grid-fill"></i> All</button>
                @foreach($faqGroups as $g)
                    <button type="button" class="cat-chip" data-cat="{{ $g['id'] }}"><i class="bi {{ $g['icon'] }}"></i> {{ $g['label'] }}</button>
                @endforeach
            </div>

            @foreach($faqGroups as $g)
                <section class="faq-group" data-group="{{ $g['id'] }}">
                    <div class="faq-group-head">
                        <div class="faq-group-ic"><i class="bi {{ $g['icon'] }}"></i></div>
                        <h2>{{ $g['label'] }}</h2>
                    </div>
                    @foreach($g['items'] as $item)
                        <div class="faq-item" data-q="{{ strtolower(strip_tags($item[0].' '.$item[1])) }}">
                            <button type="button" class="faq-q">
                                <span>{!! $item[0] !!}</span>
                                <span class="qmark" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                            </button>
                            <div class="faq-a"><div class="faq-a-inner">{!! $item[1] !!}</div></div>
                        </div>
                    @endforeach
                </section>
            @endforeach

            <p class="no-results" id="noResults">No questions match that — try a different word, or <a href="{{ route('landing.contact') }}">ask us directly</a>.</p>

            <div class="faq-cta">
                <h3>Still have a question?</h3>
                <p>Our team is happy to help with anything — pricing, onboarding, migration or a live walkthrough.</p>
                <div class="faq-cta-btns">
                    <a class="faq-btn solid" href="{{ route('landing.contact') }}">Contact us <i class="bi bi-arrow-right"></i></a>
                    <a class="faq-btn line" href="{{ route('landing') }}#register">Register Free</a>
                </div>
            </div>
        </div>
    </main>

    @include('central.partials.landing-footer')

    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });

        // Accordion — one-touch open/close
        document.querySelectorAll('.faq-q').forEach(q => q.addEventListener('click', () => {
            const item = q.closest('.faq-item');
            const ans = item.querySelector('.faq-a');
            const open = item.classList.toggle('open');
            ans.style.maxHeight = open ? ans.scrollHeight + 'px' : null;
        }));

        // Category chips
        const chips = document.querySelectorAll('.cat-chip');
        const groups = document.querySelectorAll('.faq-group');
        chips.forEach(c => c.addEventListener('click', () => {
            chips.forEach(x => x.classList.remove('on'));
            c.classList.add('on');
            const cat = c.dataset.cat;
            groups.forEach(g => g.style.display = (cat === 'all' || g.dataset.group === cat) ? '' : 'none');
            document.getElementById('faqSearch').value = '';
            document.querySelectorAll('.faq-item').forEach(i => i.style.display = '');
            document.getElementById('noResults').style.display = 'none';
        }));

        // Live search across all questions + answers
        const input = document.getElementById('faqSearch');
        const items = Array.from(document.querySelectorAll('.faq-item'));
        const empty = document.getElementById('noResults');
        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            if (term) { chips.forEach(x => x.classList.remove('on')); chips[0].classList.add('on'); }
            let any = false;
            items.forEach(i => {
                const hit = !term || i.dataset.q.includes(term);
                i.style.display = hit ? '' : 'none';
                if (hit) any = true;
            });
            groups.forEach(g => {
                g.style.display = '';
                const visible = Array.from(g.querySelectorAll('.faq-item')).some(i => i.style.display !== 'none');
                g.style.display = visible ? '' : 'none';
            });
            empty.style.display = any ? 'none' : 'block';
        });
    </script>
</body>
</html>
