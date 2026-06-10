@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $docsEyebrow = ($section ?? null)?->eyebrow ?: 'Getting Started';
    $docsTitle = ($section ?? null)?->title ?: 'Set up your school in an afternoon.';
    $docsSub = ($section ?? null)?->subtitle ?: 'A step-by-step guide from creating your account to going live with attendance, fees, exams and AI. Follow it top to bottom — each step takes a few minutes.';
    // Chapters come from the CMS 'docs' section → Items. Mapped to [id, icon, title, summary, steps[], shot].
    $chapters = collect(($section ?? null)?->items ?: [])->map(fn ($c) => [
        $c['id'] ?? \Illuminate\Support\Str::slug($c['title'] ?? 'step'),
        $c['icon'] ?? 'bi-dot',
        $c['title'] ?? '',
        $c['summary'] ?? '',
        $c['steps'] ?? [],
        $c['shot'] ?? '',
    ])->all();
    if (empty($chapters)) {
        $chapters = [['create-school','bi-rocket-takeoff','Create your school','Register and get your subdomain in minutes.',
            ['Open Register Free and enter your details.','Pick a subdomain.','Verify your email — your admin account is ready.'],'Screenshot: registration form']];
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => 'Getting Started | ' . $brandName,
        'seoDescription' => $section?->subtitle ?: 'Learn how to set up Shikshara school management software, configure modules and turn on AI tools.',
        'seoUrl' => route('landing.docs'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}
        body{font-family:Inter,system-ui,sans-serif;background:var(--warm);color:var(--text);line-height:1.6}
        .container{max-width:1200px;margin:0 auto;padding:0 24px}
        /* navbar styles now in central/partials/landing-nav.blade.php *//* Hero */
        .docs-hero{background:#fff;border-bottom:1px solid var(--border);padding:54px 0 40px;position:relative;overflow:hidden}
        .docs-hero::after{content:'';position:absolute;right:-6%;top:-60%;width:46%;height:200%;background:linear-gradient(150deg,var(--navy),var(--orange));opacity:.10;border-bottom-left-radius:60% 50%}
        .docs-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:var(--orange);background:var(--orange-lt);padding:6px 12px;border-radius:999px}
        .docs-hero h1{font-size:clamp(34px,5vw,52px);line-height:1.04;letter-spacing:-.035em;color:var(--navy);margin:16px 0 10px}
        .docs-hero p{font-size:18px;color:var(--muted);max-width:640px}

        /* Layout */
        .docs-shell{display:grid;grid-template-columns:264px 1fr;gap:48px;align-items:start;padding:48px 0 90px}
        .docs-side{position:sticky;top:88px}
        .docs-side .side-ttl{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:#9aa0aa;margin-bottom:14px}
        .docs-side a{display:flex;align-items:center;gap:11px;padding:9px 12px;border-radius:10px;color:var(--text);text-decoration:none;font-size:14px;font-weight:600;transition:background .15s,color .15s;border-left:2px solid transparent}
        .docs-side a i{font-size:16px;color:var(--muted);transition:color .15s}
        .docs-side a:hover{background:var(--orange-lt);color:var(--navy)}
        .docs-side a.active{background:var(--orange-lt);color:var(--navy);border-left-color:var(--orange)}
        .docs-side a.active i{color:var(--orange)}
        .docs-progress{margin-top:22px;padding:16px;border:1px solid var(--border);border-radius:14px;background:#fff}
        .docs-progress b{font-size:14px;color:var(--navy)}.docs-progress p{font-size:12.5px;color:var(--muted);margin-top:4px}
        .docs-progress a{display:inline-block;margin-top:12px;font-size:13px;font-weight:700;color:#fff;background:var(--navy);padding:8px 14px;border-radius:8px;text-decoration:none}

        /* Content */
        .doc-chapter{scroll-margin-top:84px;padding-bottom:56px;border-bottom:1px solid var(--border);margin-bottom:56px}
        .doc-chapter:last-child{border-bottom:none}
        .doc-num{display:inline-flex;align-items:center;gap:9px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--orange)}
        .doc-num .nbox{width:26px;height:26px;border-radius:8px;background:var(--orange);color:#fff;display:grid;place-items:center;font-size:13px}
        .doc-chapter h2{font-size:28px;letter-spacing:-.025em;color:var(--navy);margin:14px 0 8px}
        .doc-chapter .lead{font-size:16.5px;color:var(--muted);max-width:62ch}
        .doc-steps{list-style:none;counter-reset:s;margin:22px 0 4px;display:grid;gap:12px}
        .doc-steps li{counter-increment:s;position:relative;padding:14px 16px 14px 52px;background:#fff;border:1px solid var(--border);border-radius:12px;font-size:15px}
        .doc-steps li::before{content:counter(s);position:absolute;left:14px;top:13px;width:24px;height:24px;border-radius:7px;background:var(--navy);color:#fff;font-size:12px;font-weight:800;display:grid;place-items:center}
        /* Video + screenshot slots */
        .doc-video{margin-top:24px;position:relative;aspect-ratio:16/9;border-radius:16px;overflow:hidden;background:linear-gradient(150deg,#1e2a4a,#0f1830);display:grid;place-items:center;border:1px solid var(--border)}
        .doc-video .play{width:72px;height:72px;border-radius:50%;background:rgba(255,255,255,.14);backdrop-filter:blur(4px);display:grid;place-items:center;color:#fff;font-size:30px;border:1px solid rgba(255,255,255,.25)}
        .doc-video .vhint{position:absolute;bottom:14px;left:0;right:0;text-align:center;color:rgba(255,255,255,.6);font-size:12.5px;font-weight:600}
        .doc-video iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
        .doc-shot{margin-top:18px;aspect-ratio:16/8;border-radius:14px;border:2px dashed color-mix(in srgb,var(--navy) 22%,transparent);background:repeating-linear-gradient(45deg,transparent 0 14px,color-mix(in srgb,var(--navy) 4%,transparent) 14px 28px);display:grid;place-items:center;text-align:center;color:var(--muted)}
        .doc-shot i{font-size:26px;color:color-mix(in srgb,var(--navy) 45%,transparent)}
        .doc-shot span{display:block;font-size:13px;font-weight:600;margin-top:6px}
        .doc-shot img{width:100%;height:100%;object-fit:cover;border-radius:12px}
        .doc-note{margin-top:20px;display:flex;gap:12px;padding:15px 17px;border-radius:12px;background:var(--orange-lt);border:1px solid color-mix(in srgb,var(--orange) 30%,transparent)}
        .doc-note i{color:var(--orange);font-size:18px;margin-top:1px}.doc-note p{font-size:14px;color:var(--navy)}

        @media(max-width:920px){.docs-shell{grid-template-columns:1fr}.docs-side{position:static;display:flex;gap:8px;overflow-x:auto;padding-bottom:8px}.docs-side .side-ttl,.docs-progress{display:none}.docs-side a{white-space:nowrap}.nav-links{display:none}}
        @media(max-width:640px){body{overflow-x:hidden}.container{padding:0 18px}.docs-hero{padding:44px 0 32px}.docs-hero h1{font-size:clamp(32px,10vw,40px)}.docs-hero p{font-size:16px}.docs-shell{padding:32px 0 64px}.docs-side{margin:0 -18px;padding:0 18px 10px}.doc-chapter{padding-bottom:42px;margin-bottom:42px}.doc-chapter h2{font-size:24px}.doc-steps li{padding:14px 14px 14px 48px}.doc-video,.doc-shot{border-radius:12px}.doc-video .play{width:58px;height:58px;font-size:24px}.doc-note{display:block}.doc-note i{display:block;margin-bottom:8px}}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'docs'])

    <header class="docs-hero">
        <div class="container">
            <span class="docs-eyebrow"><i class="bi bi-compass"></i>{{ $docsEyebrow }}</span>
            <h1>{{ $docsTitle }}</h1>
            <p>{{ $docsSub }}</p>
        </div>
    </header>

    <div class="container">
        <div class="docs-shell">
            {{-- Sidebar --}}
            <aside class="docs-side">
                <div class="side-ttl">On this page</div>
                <nav id="docsNav">
                    @foreach($chapters as $c)
                        <a href="#{{ $c[0] }}" data-target="{{ $c[0] }}"><i class="bi {{ $c[1] }}"></i>{{ $c[2] }}</a>
                    @endforeach
                </nav>
                <div class="docs-progress">
                    <b>Ready to start?</b>
                    <p>Create your school account — it's free and takes under 2 minutes.</p>
                    <a href="{{ route('landing') }}#register">Register Free</a>
                </div>
            </aside>

            {{-- Content --}}
            <main>
                @foreach($chapters as $idx => $c)
                    <section class="doc-chapter" id="{{ $c[0] }}">
                        <span class="doc-num"><span class="nbox">{{ $idx + 1 }}</span>Step {{ $idx + 1 }} of {{ count($chapters) }}</span>
                        <h2>{{ $c[2] }}</h2>
                        <p class="lead">{{ $c[3] }}</p>

                        <ol class="doc-steps">
                            @foreach($c[4] as $step)<li>{{ $step }}</li>@endforeach
                        </ol>

                        {{-- Video slot — replace the play box with an <iframe> embed when ready --}}
                        <div class="doc-video">
                            {{-- Example: <iframe src="https://www.youtube.com/embed/VIDEO_ID" allowfullscreen></iframe> --}}
                            <div class="play"><i class="bi bi-play-fill"></i></div>
                            <span class="vhint">Add a short walkthrough video here</span>
                        </div>

                        {{-- Screenshot slot — drop an <img> in to replace the placeholder --}}
                        <div class="doc-shot">
                            {{-- Example: <img src="/path/to/screenshot.png" alt="{{ $c[5] }}"> --}}
                            <div><i class="bi bi-image"></i><span>{{ $c[5] }}</span></div>
                        </div>

                        @if($c[0] === 'ai')
                            <div class="doc-note"><i class="bi bi-stars"></i><p>AI is {{ $brandName }}'s biggest advantage — once enabled, the Copilot and generators appear across notices, SMS, homework, report cards, attendance, fees and exams.</p></div>
                        @endif
                    </section>
                @endforeach
            </main>
        </div>
    </div>

    @include('central.partials.landing-footer')

    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });
        // Scrollspy — highlight the active chapter in the sidebar
        (function () {
            const links = Array.from(document.querySelectorAll('#docsNav a'));
            const map = {}; links.forEach(a => map[a.dataset.target] = a);
            const io = new IntersectionObserver((ents) => {
                ents.forEach(e => {
                    if (e.isIntersecting) {
                        links.forEach(l => l.classList.remove('active'));
                        map[e.target.id]?.classList.add('active');
                    }
                });
            }, { rootMargin: '-20% 0px -70% 0px', threshold: 0 });
            document.querySelectorAll('.doc-chapter').forEach(s => io.observe(s));
        })();
    </script>
</body>
</html>
