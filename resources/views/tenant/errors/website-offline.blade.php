@php
    use App\Models\SiteSetting;
    /* Blank-but-set settings must still fall back to the friendly defaults (?:) */
    $name     = ($schoolName ?? null) ?: (SiteSetting::get('school_name') ?: (tenant('name') ?? 'Our School'));
    $tagline  = SiteSetting::get('landing_tagline') ?: 'Excellence in Education';
    $intro    = SiteSetting::get('landing_intro') ?: "Welcome to {$name}. We're nurturing curious minds and building a brighter future, one student at a time.";
    $logo     = SiteSetting::get('school_logo');
    $brand    = SiteSetting::get('primary_color') ?: '#1F6F5B';
    $email    = SiteSetting::get('school_email');
    $phone    = SiteSetting::get('school_phone');
    $address  = SiteSetting::get('school_address');
    $showContact = SiteSetting::get('landing_show_contact', 'enabled') !== 'disabled';
    $comingSoon  = SiteSetting::get('landing_coming_soon', 'disabled') === 'enabled';
    $admissionOpen = SiteSetting::get('admission_open', 'false') === 'true';
    // Logo URL → absolute, else build initials
    $logoUrl = $logo ? (str_starts_with($logo, 'http') ? $logo : url('storage/' . ltrim($logo, '/'))) : null;
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

    /* Live school numbers — shown only when they're worth showing.
       rescue(): this public page must never 500 over a stats query. */
    $students = rescue(fn () => \App\Models\User::where('user_type', 3)->count(), 0, false);
    $teachers = rescue(fn () => \App\Models\User::where('user_type', 2)->count(), 0, false);
    $classes  = rescue(fn () => \App\Models\ClassModel::count(), 0, false);
    $showStats = $students >= 10 && $teachers >= 2;

    $mapUrl = $address ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($name . ' ' . $address) : null;

    /* What families get in the portal — true for every school on the platform */
    $portalFeatures = [
        ['bi-calendar2-check-fill', 'Daily Attendance', 'See your child\'s attendance the same day it is taken — no more waiting for report day.'],
        ['bi-journal-text', 'Homework & Assignments', 'Every assignment, its due date and submissions — visible from home.'],
        ['bi-award-fill', 'Exam Results', 'Marks and report cards published straight to your portal the moment we release them.'],
        ['bi-cash-coin', 'Fees & Receipts', 'Check dues, view every receipt, and pay online — no queue at the office counter.'],
        ['bi-megaphone-fill', 'School Notices', 'Announcements, events and circulars reach you instantly, wherever you are.'],
        ['bi-calendar2-week-fill', 'Class Timetable', 'The live class schedule for every student, always up to date.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- This placeholder answers HTTP 200, so without noindex every unpublished
         school subdomain would be indexable as thin, near-duplicate content. --}}
    <meta name="robots" content="noindex, follow">
    <title>{{ $name }} — {{ $tagline }}</title>
    <meta name="description" content="{{ $name }} — {{ $tagline }}. Student & parent portal, admissions and contact information.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{
            --brand: {{ $brand }};
            --brand-dk: color-mix(in srgb, var(--brand) 72%, #000);
            --brand-soft: color-mix(in srgb, var(--brand) 9%, #fff);
            --ink:#0f172a; --text:#334155; --muted:#64748b; --line:#e8ecf2;
        }
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        html{scroll-behavior:smooth}
        body{font-family:'Outfit',system-ui,-apple-system,sans-serif;color:var(--text);background:#f8fafc;-webkit-font-smoothing:antialiased;line-height:1.6}
        .container{max-width:1120px;margin:0 auto;padding:0 22px}
        .ribbon{background:var(--brand-dk);color:#fff;text-align:center;font-size:13px;font-weight:600;padding:8px 14px;letter-spacing:.02em}

        /* ── top bar ── */
        .topbar{position:sticky;top:0;z-index:50;background:rgba(248,250,252,.86);backdrop-filter:blur(14px);border-bottom:1px solid var(--line)}
        .topbar-in{display:flex;align-items:center;gap:12px;height:64px}
        .tb-logo{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;overflow:hidden;flex:0 0 auto;
            background:linear-gradient(140deg,var(--brand),var(--brand-dk));color:#fff;font-weight:800;font-size:16px}
        .tb-logo img{width:100%;height:100%;object-fit:cover}
        .tb-name{font-weight:800;font-size:16.5px;color:var(--ink);letter-spacing:-.01em}
        .tb-cta{margin-left:auto;display:inline-flex;align-items:center;gap:8px;background:var(--brand);color:#fff;text-decoration:none;
            font-size:13.5px;font-weight:700;padding:10px 18px;border-radius:11px;transition:transform .18s,box-shadow .18s;
            box-shadow:0 10px 22px -10px color-mix(in srgb,var(--brand) 75%,transparent)}
        .tb-cta:hover{transform:translateY(-1px)}

        /* ── hero ── */
        .hero{position:relative;overflow:hidden;padding:clamp(56px,8vw,96px) 0 clamp(48px,7vw,84px);
            background:
                radial-gradient(1100px 560px at 85% -12%, color-mix(in srgb,var(--brand) 16%,transparent), transparent 60%),
                radial-gradient(800px 460px at -6% 108%, color-mix(in srgb,var(--brand) 10%,transparent), transparent 55%),
                #f8fafc}
        .hero-grid{display:grid;grid-template-columns:1.06fr .94fr;gap:clamp(36px,5vw,72px);align-items:center}
        .badge-open{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;
            color:var(--brand-dk);background:color-mix(in srgb,var(--brand) 12%,#fff);border:1px dashed color-mix(in srgb,var(--brand) 45%,transparent);
            border-radius:999px;padding:8px 16px;margin-bottom:18px}
        .badge-open .dot{width:8px;height:8px;border-radius:50%;background:var(--brand);box-shadow:0 0 0 4px color-mix(in srgb,var(--brand) 22%,transparent);animation:pulse 2.2s ease-in-out infinite}
        @keyframes pulse{50%{box-shadow:0 0 0 7px color-mix(in srgb,var(--brand) 10%,transparent)}}
        .hero h1{font-size:clamp(36px,5.4vw,58px);font-weight:900;letter-spacing:-.035em;line-height:1.04;color:var(--ink);margin-bottom:12px}
        .hero .tagline{font-size:13.5px;font-weight:800;text-transform:uppercase;letter-spacing:.16em;color:var(--brand);margin-bottom:16px}
        .hero .intro{font-size:17.5px;line-height:1.75;color:var(--muted);max-width:52ch;margin-bottom:30px}
        .cta{display:inline-flex;align-items:center;gap:9px;background:var(--brand);color:#fff;text-decoration:none;
            font-size:15px;font-weight:700;padding:15px 30px;border-radius:14px;transition:transform .2s cubic-bezier(.16,1,.3,1),box-shadow .2s;
            box-shadow:0 16px 34px -14px color-mix(in srgb,var(--brand) 75%,transparent)}
        .cta:hover{transform:translateY(-2px)}
        .cta:active{transform:scale(.98)}
        .cta-ghost{background:#fff;color:var(--brand-dk);border:1.5px solid color-mix(in srgb,var(--brand) 30%,transparent);box-shadow:none}
        .cta-ghost:hover{background:var(--brand-soft)}
        .cta-row{display:flex;gap:12px;flex-wrap:wrap}
        .hero-mini{display:flex;gap:8px 22px;flex-wrap:wrap;margin-top:26px}
        .hero-mini span{display:inline-flex;align-items:center;gap:7px;font-size:13.5px;font-weight:600;color:var(--muted)}
        .hero-mini i{color:var(--brand)}

        /* hero right — a friendly preview of what the portal feels like */
        .panel{position:relative;border-radius:22px;padding:26px;min-height:360px;
            background:linear-gradient(150deg,var(--brand),var(--brand-dk));
            box-shadow:0 44px 90px -38px color-mix(in srgb,var(--brand) 80%,#000);overflow:visible}
        .panel::before{content:'';position:absolute;inset:0;border-radius:22px;overflow:hidden;
            background:radial-gradient(circle at 20% 15%,rgba(255,255,255,.16) 0 3px,transparent 4px),
                       radial-gradient(circle at 80% 70%,rgba(255,255,255,.12) 0 3px,transparent 4px);
            background-size:64px 64px;pointer-events:none}
        .pcard{position:relative;z-index:2;display:flex;align-items:center;gap:13px;background:rgba(255,255,255,.13);
            border:1px solid rgba(255,255,255,.2);border-radius:14px;padding:14px 16px;margin-bottom:13px;
            backdrop-filter:blur(10px);animation:float 5.5s ease-in-out infinite}
        .pcard:nth-child(2){margin-left:34px;animation-delay:-1.5s}
        .pcard:nth-child(3){margin-left:10px;animation-delay:-3s}
        .pcard:nth-child(4){margin-left:44px;animation-delay:-4.2s}
        @keyframes float{50%{transform:translateY(-9px)}}
        .pcard .ic{width:40px;height:40px;border-radius:11px;background:#fff;color:var(--brand-dk);display:grid;place-items:center;font-size:18px;flex:0 0 auto}
        .pcard b{display:block;color:#fff;font-size:14.5px;letter-spacing:-.01em}
        .pcard span{display:block;color:rgba(255,255,255,.75);font-size:12px;font-weight:600}
        .panel-tag{position:absolute;right:-12px;top:-14px;z-index:3;font-size:10.5px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;
            background:#fff;color:var(--brand-dk);border-radius:999px;padding:7px 14px;transform:rotate(3deg);
            box-shadow:0 10px 26px -8px rgba(15,23,42,.35)}

        /* ── stats ── */
        .stats{margin-top:-34px;position:relative;z-index:5}
        .stats-in{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;background:#fff;border:1px solid var(--line);
            border-radius:18px;padding:24px 26px;box-shadow:0 24px 60px -30px rgba(15,23,42,.22)}
        .stat b{display:block;font-size:clamp(26px,3.4vw,36px);font-weight:900;letter-spacing:-.03em;color:var(--brand-dk);line-height:1.05}
        .stat span{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--muted)}

        /* ── sections ── */
        section{padding:clamp(52px,7vw,84px) 0}
        .sec-label{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.14em;color:var(--brand);margin-bottom:10px}
        .sec-title{font-size:clamp(26px,3.6vw,38px);font-weight:900;letter-spacing:-.03em;color:var(--ink);line-height:1.12;margin-bottom:12px}
        .sec-sub{font-size:16px;color:var(--muted);max-width:60ch}

        .feat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:36px}
        .feat{background:#fff;border:1px solid var(--line);border-radius:16px;padding:24px;transition:transform .22s cubic-bezier(.16,1,.3,1),box-shadow .22s}
        .feat:hover{transform:translateY(-4px);box-shadow:0 22px 48px -26px color-mix(in srgb,var(--brand) 45%,transparent)}
        .feat .ic{width:46px;height:46px;border-radius:13px;background:var(--brand-soft);color:var(--brand-dk);display:grid;place-items:center;font-size:20px;margin-bottom:16px}
        .feat h3{font-size:17px;font-weight:800;letter-spacing:-.01em;color:var(--ink);margin-bottom:6px}
        .feat p{font-size:14px;line-height:1.65;color:var(--muted)}

        /* ── contact ── */
        .contact-sec{background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
        .c-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:34px}
        .c-card{display:block;background:#f8fafc;border:1px solid var(--line);border-radius:16px;padding:24px;text-decoration:none;transition:transform .2s,border-color .2s}
        .c-card:hover{transform:translateY(-3px);border-color:color-mix(in srgb,var(--brand) 40%,transparent)}
        .c-card .ic{width:44px;height:44px;border-radius:12px;background:linear-gradient(140deg,var(--brand),var(--brand-dk));color:#fff;display:grid;place-items:center;font-size:19px;margin-bottom:14px}
        .c-card b{display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:4px}
        .c-card span{font-size:15.5px;font-weight:700;color:var(--ink);word-break:break-word}
        .c-card small{display:block;font-size:12.5px;color:var(--brand);font-weight:700;margin-top:8px}

        /* ── enquiry band ── */
        .band{position:relative;overflow:hidden;border-radius:22px;padding:clamp(34px,5vw,56px);text-align:center;color:#fff;
            background:linear-gradient(140deg,var(--brand),var(--brand-dk))}
        .band::before{content:'';position:absolute;inset:-30%;background:radial-gradient(circle,rgba(255,255,255,.14) 0 3px,transparent 4px);background-size:56px 56px;animation:drift 14s linear infinite;pointer-events:none}
        @keyframes drift{to{transform:translate3d(56px,56px,0)}}
        .band>*{position:relative;z-index:2}
        .band h2{font-size:clamp(24px,3.4vw,34px);font-weight:900;letter-spacing:-.02em;margin-bottom:10px}
        .band p{color:rgba(255,255,255,.82);max-width:52ch;margin:0 auto 26px;font-size:15.5px}
        .band .cta{background:#fff;color:var(--brand-dk);box-shadow:0 16px 40px -14px rgba(0,0,0,.4)}
        .band .cta-ghost{background:transparent;color:#fff;border-color:rgba(255,255,255,.45)}
        .band .cta-ghost:hover{background:rgba(255,255,255,.1)}
        .band .cta-row{justify-content:center}

        footer{text-align:center;padding:30px 22px;font-size:13px;color:#94a3b8}
        footer a{color:var(--brand-dk);text-decoration:none;font-weight:700}

        /* reveal on scroll */
        .rv{opacity:0;transform:translateY(18px);transition:opacity .6s ease,transform .6s cubic-bezier(.16,1,.3,1)}
        .rv.in{opacity:1;transform:none}

        @media(max-width:900px){
            .hero-grid{grid-template-columns:1fr;gap:40px}
            .panel{min-height:0}
            .feat-grid,.c-grid{grid-template-columns:1fr 1fr}
        }
        @media(max-width:600px){
            .feat-grid,.c-grid,.stats-in{grid-template-columns:1fr}
            .stats-in{gap:20px;text-align:center}
            .tb-name{font-size:14.5px}
            .hero .intro{font-size:15.5px}
            .cta{width:100%;justify-content:center}
            .panel-tag{right:8px}
        }
    </style>
</head>
<body>
    @if($comingSoon)
        <div class="ribbon"><i class="bi bi-cone-striped"></i> Our full website is coming soon — explore the portal in the meantime.</div>
    @endif

    {{-- ── Top bar ── --}}
    <div class="topbar">
        <div class="container topbar-in">
            <div class="tb-logo">@if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $name }}">@else{{ $initials ?: 'S' }}@endif</div>
            <div class="tb-name">{{ $name }}</div>
            <a href="{{ route('tenant.login') }}" class="tb-cta"><i class="bi bi-box-arrow-in-right"></i> Portal Login</a>
        </div>
    </div>

    {{-- ── Hero ── --}}
    <header class="hero">
        <div class="container hero-grid">
            <div>
                @if($admissionOpen)
                    <span class="badge-open"><span class="dot"></span> Admissions Open</span>
                @endif
                <div class="tagline">{{ $tagline }}</div>
                <h1>{{ $name }}</h1>
                <p class="intro">{{ $intro }}</p>
                <div class="cta-row">
                    <a href="{{ route('tenant.login') }}" class="cta"><i class="bi bi-box-arrow-in-right"></i> Portal Login</a>
                    @if($email)<a href="#contact" class="cta cta-ghost"><i class="bi bi-envelope"></i> Enquire Now</a>@endif
                </div>
                <div class="hero-mini">
                    <span><i class="bi bi-shield-check"></i> Secure student &amp; parent portal</span>
                    <span><i class="bi bi-phone"></i> Works on any device</span>
                </div>
            </div>

            {{-- portal preview panel --}}
            <div class="panel" aria-hidden="true">
                <span class="panel-tag">Parent &amp; Student Portal</span>
                <div class="pcard"><span class="ic"><i class="bi bi-calendar2-check-fill"></i></span><div><b>Attendance marked</b><span>Today · on time</span></div></div>
                <div class="pcard"><span class="ic"><i class="bi bi-award-fill"></i></span><div><b>Report card published</b><span>Results are live in your portal</span></div></div>
                <div class="pcard"><span class="ic"><i class="bi bi-cash-coin"></i></span><div><b>Fee receipt ready</b><span>Paid online · no queue</span></div></div>
                <div class="pcard"><span class="ic"><i class="bi bi-megaphone-fill"></i></span><div><b>New school notice</b><span>Delivered instantly to families</span></div></div>
            </div>
        </div>
    </header>

    {{-- ── Live numbers (only when they're worth showing) ── --}}
    @if($showStats)
        <div class="container stats rv">
            <div class="stats-in">
                <div class="stat"><b>{{ number_format($students) }}+</b><span>Students</span></div>
                <div class="stat"><b>{{ number_format($teachers) }}+</b><span>Teachers</span></div>
                <div class="stat"><b>{{ number_format(max($classes, 1)) }}</b><span>Classes</span></div>
            </div>
        </div>
    @endif

    {{-- ── What the portal offers ── --}}
    <section>
        <div class="container">
            <div class="rv">
                <div class="sec-label">For Students &amp; Parents</div>
                <h2 class="sec-title">Everything about school,<br>in one portal.</h2>
                <p class="sec-sub">{{ $name }} runs on a modern school platform — families stay connected to what matters every single day, from anywhere.</p>
            </div>
            <div class="feat-grid">
                @foreach($portalFeatures as $i => [$icon, $title, $desc])
                    <div class="feat rv" style="transition-delay:{{ $i * 60 }}ms">
                        <div class="ic"><i class="bi {{ $icon }}"></i></div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ── Contact ── --}}
    @if($showContact && ($phone || $email || $address))
        <section class="contact-sec" id="contact">
            <div class="container">
                <div class="rv">
                    <div class="sec-label">Get In Touch</div>
                    <h2 class="sec-title">Visit us, call us, or write to us.</h2>
                    <p class="sec-sub">For admissions, fees or anything else — we're happy to help.</p>
                </div>
                <div class="c-grid">
                    @if($phone)
                        <a href="tel:{{ $phone }}" class="c-card rv">
                            <span class="ic"><i class="bi bi-telephone-fill"></i></span>
                            <b>Phone</b><span>{{ $phone }}</span>
                            <small>Tap to call →</small>
                        </a>
                    @endif
                    @if($email)
                        <a href="mailto:{{ $email }}" class="c-card rv" style="transition-delay:70ms">
                            <span class="ic"><i class="bi bi-envelope-fill"></i></span>
                            <b>Email</b><span>{{ $email }}</span>
                            <small>Send an email →</small>
                        </a>
                    @endif
                    @if($address)
                        <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="c-card rv" style="transition-delay:140ms">
                            <span class="ic"><i class="bi bi-geo-alt-fill"></i></span>
                            <b>Location</b><span>{{ $address }}</span>
                            <small>Open in Maps →</small>
                        </a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ── Enquiry band ── --}}
    <section>
        <div class="container">
            <div class="band rv">
                <h2>{{ $admissionOpen ? 'Admissions are open — come join us.' : 'Want to know more about ' . $name . '?' }}</h2>
                <p>Reach out and our office will guide you through everything — admissions, fees, and how the parent portal keeps you close to your child's progress.</p>
                <div class="cta-row">
                    @if($email)<a href="mailto:{{ $email }}?subject={{ rawurlencode('Admission enquiry — ' . $name) }}" class="cta"><i class="bi bi-envelope-fill"></i> Enquire by Email</a>@endif
                    @if($phone)<a href="tel:{{ $phone }}" class="cta cta-ghost"><i class="bi bi-telephone-fill"></i> Call {{ $phone }}</a>@endif
                    @if(!$email && !$phone)<a href="{{ route('tenant.login') }}" class="cta"><i class="bi bi-box-arrow-in-right"></i> Portal Login</a>@endif
                </div>
            </div>
        </div>
    </section>

    <footer>© {{ date('Y') }} {{ $name }} · {{ $tagline }} &nbsp;·&nbsp; Students &amp; parents — use the <a href="{{ route('tenant.login') }}">portal login</a>.</footer>

    <script>
        // reveal-on-scroll (progressive enhancement — content visible without JS)
        const io = new IntersectionObserver(es => es.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
        }), { rootMargin: '0px 0px -8% 0px' });
        document.querySelectorAll('.rv').forEach(el => io.observe(el));
    </script>
    <noscript><style>.rv{opacity:1;transform:none}</style></noscript>
</body>
</html>
