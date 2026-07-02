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

    /* ── Everything the AI Suite actually does, grouped by who it helps ── */
    $aiDrafting = [
        ['icon' => 'bi-megaphone-fill', 'title' => 'AI Notices', 'description' => 'Give it the topic and audience — it drafts a polished notice in your school\'s tone, ready for the notice board, SMS or website.'],
        ['icon' => 'bi-chat-left-text-fill', 'title' => 'AI SMS & Messages', 'description' => 'Fee reminders, absence follow-ups and parent updates drafted in seconds — you edit, approve and send.'],
        ['icon' => 'bi-pencil-square', 'title' => 'AI Homework', 'description' => 'Assignment drafts generated from the topic and class level, so teachers start from a draft instead of a blank page.'],
        ['icon' => 'bi-card-checklist', 'title' => 'AI Report Remarks', 'description' => 'Per-student report card remarks written from real marks and attendance — personal, not copy-pasted.'],
        ['icon' => 'bi-globe2', 'title' => 'AI Website Content', 'description' => 'Draft pages, news posts and announcements for your public school website without hiring a writer.'],
        ['icon' => 'bi-file-earmark-text', 'title' => 'AI Leave Applications', 'description' => 'Staff leave requests drafted and summarised so approvals are quick and records stay clean.'],
    ];
    $aiInsights = [
        ['icon' => 'bi-activity', 'title' => 'Daily Attendance, Fee & Exam Insights', 'description' => 'Every day the AI scans attendance, fee collection and exam results, and surfaces the patterns a busy office would miss.'],
        ['icon' => 'bi-shield-exclamation', 'title' => 'Student Risk Analysis', 'description' => 'Falling attendance plus dropping marks plus overdue fees — the AI connects the signals and flags students who need attention before it grows.'],
        ['icon' => 'bi-graph-up-arrow', 'title' => 'Fee Defaulter Prediction', 'description' => 'Learns from payment history to flag families likely to pay late, so reminders go out early and politely.'],
        ['icon' => 'bi-journal-bookmark-fill', 'title' => 'AI Knowledge Base', 'description' => 'Upload your school handbook and policies — staff and the Copilot can answer questions from them by semantic search.'],
    ];
    $aiAutomation = [
        ['icon' => 'bi-lightning-charge-fill', 'title' => 'Smart Triggers', 'description' => 'Birthdays, absences, upcoming exams and fee due dates are detected automatically — each one drafts the right message on its own.'],
        ['icon' => 'bi-inbox-fill', 'title' => 'AI Inbox', 'description' => 'Every AI-drafted message lands in one inbox where a human reviews, edits and approves. Nothing is ever auto-sent.'],
        ['icon' => 'bi-cloud-arrow-up-fill', 'title' => 'AI Import Hub', 'description' => 'Moving from another system or Excel? Upload any CSV — the AI maps columns to students, staff, fees and classes for you.'],
        ['icon' => 'bi-whatsapp', 'title' => 'WhatsApp Bot', 'description' => 'Parents ask about fees, attendance or notices right inside WhatsApp and get answers from the school\'s own data.'],
    ];
    $aiTrust = [
        ['icon' => 'bi-person-check-fill', 'title' => 'Human approval on everything', 'description' => 'No message, notice or website change reaches a parent or the public without a human clicking approve. The AI drafts; your staff decide.'],
        ['icon' => 'bi-clipboard2-data-fill', 'title' => 'Every AI action is logged', 'description' => 'Each AI-assisted action is recorded with who authorised it and what it did, so there is always an audit trail.'],
        ['icon' => 'bi-lock-fill', 'title' => 'Your data stays yours', 'description' => 'The AI only reads your own school\'s records inside your tenant. One school\'s data is never used to answer another school\'s questions.'],
        ['icon' => 'bi-sliders', 'title' => 'Usage under control', 'description' => 'AI usage is metered per school with sensible plan budgets — no surprise costs, no runaway automation.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => 'AI Suite — Built-in, Human-Approved | ' . $brandName,
        'seoDescription' => $brandName . ' AI Suite: a Copilot over your live school data, AI-drafted notices, SMS, homework and report remarks, daily insights, risk analysis and Smart Triggers — every message approved by a human.',
        'seoUrl' => route('landing.ai'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.6;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}.container{max-width:1200px;margin:0 auto;padding:0 24px}
        .page-hero{position:relative;overflow:hidden;padding:96px 0 82px;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}
        .page-hero::before,.feature-section::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.42;background:radial-gradient(circle at 11% 24%,color-mix(in srgb,var(--page-accent) 56%,transparent) 0 4px,transparent 4.8px),radial-gradient(circle at 82% 18%,color-mix(in srgb,var(--page-primary) 48%,transparent) 0 7px,transparent 7.8px);animation:shapeDrift 12s ease-in-out infinite}
        .page-hero .container,.feature-section .container{position:relative;z-index:2}
        .hero-grid{display:grid;grid-template-columns:1fr .9fr;gap:64px;align-items:center}
        .eyebrow{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);margin-bottom:14px}
        .page-hero h1{font-size:clamp(42px,6vw,68px);line-height:.98;letter-spacing:-.04em;color:var(--page-primary);font-weight:900;margin-bottom:22px}
        .page-hero h1 em{font-style:normal;color:var(--page-accent)}
        .page-hero p{font-size:19px;color:var(--page-muted);max-width:660px}
        .hero-rule{display:flex;gap:10px;align-items:center;margin-top:24px;background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 12%,transparent);border-radius:12px;padding:14px 18px;max-width:560px;box-shadow:0 14px 40px rgba(31,111,91,.08)}
        .hero-rule i{font-size:22px;color:var(--page-accent)}
        .hero-rule b{color:var(--page-primary)}
        .hero-rule span{font-size:14px;color:var(--page-muted)}
        /* chat mock */
        .ai-chat{background:linear-gradient(150deg,var(--page-primary),color-mix(in srgb,var(--page-primary) 62%,#06281d));border-radius:16px;padding:24px;color:#fff;box-shadow:0 28px 72px rgba(0,0,0,.2)}
        .ai-chat-hd{display:flex;gap:11px;align-items:center;margin-bottom:16px}
        .ai-ava{width:38px;height:38px;border-radius:11px;background:rgba(255,255,255,.15);display:grid;place-items:center;font-size:18px}
        .ai-chat-hd small{color:#7CE3B1;font-weight:700}
        .ai-bubble{border-radius:12px;padding:12px 14px;font-size:14px;line-height:1.55;margin-bottom:10px;max-width:92%}
        .ai-bubble.user{background:rgba(255,255,255,.14);margin-left:auto;font-weight:600}
        .ai-bubble.bot{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.1)}
        .ai-risk{display:flex;gap:8px;align-items:center;background:rgba(0,0,0,.18);border-radius:9px;padding:8px 10px;margin-top:8px;font-size:12.5px;font-weight:600}
        .pill{margin-left:auto;font-size:10px;font-weight:800;border-radius:99px;padding:2px 8px;text-transform:uppercase;letter-spacing:.04em}
        .pill.hi{background:#ffb4a2;color:#7f1d1d}.pill.md{background:#ffe8a3;color:#713f12}
        /* sections */
        .feature-section{position:relative;padding:72px 0;border-bottom:1px solid color-mix(in srgb,var(--navy) 8%,transparent);overflow:hidden}
        .section-head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:14px}
        .section-head h2{font-size:36px;line-height:1.1;color:var(--page-primary);letter-spacing:-.03em}
        .count{color:var(--page-muted);font-weight:700;white-space:nowrap}
        .section-intro{font-size:15.5px;color:var(--page-muted);max-width:800px;margin-bottom:28px;line-height:1.75}
        .feature-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
        .feature-card{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:12px;padding:24px;display:grid;grid-template-columns:58px 1fr;gap:18px;box-shadow:0 16px 46px rgba(31,111,91,.06)}
        .feature-icon{width:58px;height:58px;border-radius:14px;background:var(--orange-lt);display:grid;place-items:center;color:var(--page-primary)}
        .feature-icon i{font-size:25px}
        .feature-card h3{font-size:19px;color:var(--page-primary);margin-bottom:7px}
        .feature-card p{color:var(--page-muted);font-size:14.5px}
        /* copilot two-col */
        .split{display:grid;grid-template-columns:1fr 1fr;gap:clamp(28px,4vw,56px);align-items:center}
        .split h3{font-size:26px;color:var(--page-primary);letter-spacing:-.02em;margin-bottom:12px}
        .split p{color:var(--page-muted);font-size:15px;line-height:1.75;margin-bottom:14px}
        .pts{list-style:none;display:grid;gap:10px}
        .pts li{display:flex;gap:10px;align-items:flex-start;font-weight:600;font-size:14.5px}
        .pts i{color:var(--page-accent);margin-top:2px}
        /* plan strip + cta */
        .plan-strip{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-top:26px}
        .plan-note{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 12%,transparent);border-left:5px solid var(--page-accent);border-radius:12px;padding:18px 20px}
        .plan-note b{color:var(--page-primary);display:block;margin-bottom:4px}
        .plan-note span{font-size:14px;color:var(--page-muted)}
        .cta-band{background:linear-gradient(135deg,var(--page-primary),color-mix(in srgb,var(--page-primary) 70%,#06281d));border-radius:18px;padding:clamp(30px,4vw,52px);text-align:center;color:#fff}
        .cta-band h2{font-size:clamp(26px,3.4vw,38px);letter-spacing:-.02em;margin-bottom:10px}
        .cta-band p{color:rgba(255,255,255,.78);max-width:620px;margin:0 auto 24px}
        .cta-btns{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
        .cta-btn{display:inline-flex;align-items:center;gap:9px;font-weight:800;font-size:15px;border-radius:999px;padding:13px 26px;text-decoration:none}
        .cta-btn.solid{background:#fff;color:var(--page-primary)}
        .cta-btn.line{border:1.5px solid rgba(255,255,255,.5);color:#fff}
        @keyframes shapeDrift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(26px,-22px,0)}}
        @media(max-width:1024px){.hero-grid,.split{grid-template-columns:1fr}.feature-grid,.plan-strip{grid-template-columns:1fr}}
        @media(max-width:768px){body{overflow-x:hidden}.container{padding:0 18px}.page-hero{padding:58px 0 46px}.page-hero h1{font-size:clamp(34px,10vw,44px)}.page-hero p{font-size:16px}.feature-section{padding:52px 0}.section-head{display:block}.section-head h2{font-size:29px}.feature-card{grid-template-columns:48px 1fr;gap:14px;padding:18px}.feature-icon{width:48px;height:48px;border-radius:12px}.feature-card h3{font-size:17px}}
        @media(max-width:420px){.feature-card{grid-template-columns:1fr}.ai-chat{display:none}}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'ai'])

    <main>
        <section class="page-hero">
            <div class="container hero-grid">
                <div>
                    <div class="eyebrow"><i class="bi bi-stars"></i> AI Suite · Pro &amp; Max plans</div>
                    <h1>AI in <em>every corner</em> of your school.</h1>
                    <p>Most school software just stores your data. {{ $brandName }} works with it — drafting messages, writing report remarks, spotting risks, and answering questions across the entire platform.</p>
                    <div class="hero-rule">
                        <i class="bi bi-person-check-fill"></i>
                        <div><b>The one rule:</b> <span>the AI drafts, a human approves. Nothing reaches a parent or your website without a human click.</span></div>
                    </div>
                </div>
                <aside class="ai-chat" aria-hidden="true">
                    <div class="ai-chat-hd">
                        <div class="ai-ava"><i class="bi bi-stars"></i></div>
                        <div><b>{{ $brandName }} Copilot</b><br><small>● online</small></div>
                    </div>
                    <div class="ai-bubble user">Which students are at risk of dropping out this term?</div>
                    <div class="ai-bubble bot">Three students are showing warning signs this month:
                        <div class="ai-risk"><i class="bi bi-person-fill"></i> Aarav Sharma — attendance 61%, fees overdue <span class="pill hi">High</span></div>
                        <div class="ai-risk"><i class="bi bi-person-fill"></i> Sneha Karki — marks down 23% this exam <span class="pill md">Watch</span></div>
                    </div>
                    <div class="ai-bubble bot">Want me to draft a counsellor note to their parents?</div>
                </aside>
            </div>
        </section>

        <section class="feature-section" id="copilot">
            <div class="container split">
                <div>
                    <div class="eyebrow">The Copilot</div>
                    <h3>Ask in plain language. Act in one click.</h3>
                    <p>The Copilot understands your school's live data — attendance, fees, exams, students and staff — and turns a question into an answer plus a ready-to-send action. No reports to dig through, no exports to Excel.</p>
                    <ul class="pts">
                        <li><i class="bi bi-check-circle-fill"></i> Answers from your own records, scoped to your school only</li>
                        <li><i class="bi bi-check-circle-fill"></i> Works in Nepali or English</li>
                        <li><i class="bi bi-check-circle-fill"></i> Trained on your uploaded policies and handbook (Knowledge Base)</li>
                        <li><i class="bi bi-check-circle-fill"></i> Turns answers into actions — draft the note, schedule the reminder</li>
                    </ul>
                </div>
                <div>
                    <div class="eyebrow">Questions schools actually ask</div>
                    <ul class="pts">
                        <li><i class="bi bi-chat-quote-fill"></i> "Which class had the worst attendance this week?"</li>
                        <li><i class="bi bi-chat-quote-fill"></i> "How much fee is still outstanding for Grade 8?"</li>
                        <li><i class="bi bi-chat-quote-fill"></i> "Who improved the most between the two terminal exams?"</li>
                        <li><i class="bi bi-chat-quote-fill"></i> "Draft an SMS to parents of students absent today."</li>
                        <li><i class="bi bi-chat-quote-fill"></i> "What does our handbook say about re-admission?"</li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="feature-section" id="drafting">
            <div class="container">
                <div class="section-head">
                    <h2>Writing, Handled</h2>
                    <span class="count">6 drafting tools</span>
                </div>
                <p class="section-intro">A school office writes constantly — notices, reminders, remarks, website updates. Every one of these starts as an AI draft grounded in your real records, and ends with a human clicking approve.</p>
                <div class="feature-grid">
                    @foreach($aiDrafting as $f)
                        <article class="feature-card">
                            <div class="feature-icon"><i class="bi {{ $f['icon'] }}"></i></div>
                            <div><h3>{{ $f['title'] }}</h3><p>{{ $f['description'] }}</p></div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section" id="insights">
            <div class="container">
                <div class="section-head">
                    <h2>Insights Before Problems</h2>
                    <span class="count">Runs daily, automatically</span>
                </div>
                <p class="section-intro">The AI reads the same records your office keeps every day — and connects the dots across attendance, fees and exams so warning signs surface while there is still time to act.</p>
                <div class="feature-grid">
                    @foreach($aiInsights as $f)
                        <article class="feature-card">
                            <div class="feature-icon"><i class="bi {{ $f['icon'] }}"></i></div>
                            <div><h3>{{ $f['title'] }}</h3><p>{{ $f['description'] }}</p></div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section" id="automation">
            <div class="container">
                <div class="section-head">
                    <h2>Automation With a Human Gate</h2>
                    <span class="count">Smart Triggers → AI Inbox</span>
                </div>
                <p class="section-intro">Routine communication shouldn't depend on someone remembering. Smart Triggers watch for events and draft the right message — but every draft waits in the AI Inbox for a person to review and send.</p>
                <div class="feature-grid">
                    @foreach($aiAutomation as $f)
                        <article class="feature-card">
                            <div class="feature-icon"><i class="bi {{ $f['icon'] }}"></i></div>
                            <div><h3>{{ $f['title'] }}</h3><p>{{ $f['description'] }}</p></div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="feature-section" id="trust">
            <div class="container">
                <div class="section-head">
                    <h2>Built to Be Trusted</h2>
                    <span class="count">Guardrails, not gimmicks</span>
                </div>
                <div class="feature-grid">
                    @foreach($aiTrust as $f)
                        <article class="feature-card">
                            <div class="feature-icon"><i class="bi {{ $f['icon'] }}"></i></div>
                            <div><h3>{{ $f['title'] }}</h3><p>{{ $f['description'] }}</p></div>
                        </article>
                    @endforeach
                </div>
                <div class="plan-strip">
                    <div class="plan-note">
                        <b>Available on Pro &amp; Max</b>
                        <span>AI drafting tools, insights, Smart Triggers and the AI Inbox are included on the Pro plan and above.</span>
                    </div>
                    <div class="plan-note">
                        <b>Max unlocks the full suite</b>
                        <span>The Copilot, student risk analysis, AI Knowledge Base and WhatsApp Bot are part of the Max plan.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="feature-section" style="border-bottom:0">
            <div class="container">
                <div class="cta-band">
                    <h2>See the AI Suite on your own school's data.</h2>
                    <p>Register free and try it, or ask for a walkthrough — we'll show the Copilot, Smart Triggers and the AI Inbox live.</p>
                    <div class="cta-btns">
                        <a class="cta-btn solid" href="{{ route('landing') }}#register">Register Free <i class="bi bi-arrow-right"></i></a>
                        <a class="cta-btn line" href="{{ route('landing.plans') }}">Compare Plans</a>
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
