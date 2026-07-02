@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $guideCount = collect($grouped)->sum(fn ($g) => count($g));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => 'Documentation | ' . $brandName,
        'seoDescription' => $brandName . ' documentation — setup guides, the administrator manual, fees, payroll, timetable, AI Suite, notifications and every module, readable online.',
        'seoUrl' => route('landing.docs.hub'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}
        body{font-family:Inter,system-ui,sans-serif;background:var(--warm);color:var(--text);line-height:1.6;-webkit-font-smoothing:antialiased}
        .container{max-width:1200px;margin:0 auto;padding:0 24px}
        .docs-hero{background:#fff;border-bottom:1px solid var(--border);padding:56px 0 46px;position:relative;overflow:hidden}
        .docs-hero::after{content:'';position:absolute;right:-6%;top:-60%;width:46%;height:200%;background:linear-gradient(150deg,var(--navy),var(--orange));opacity:.10;border-bottom-left-radius:60% 50%}
        .docs-hero .container{position:relative;z-index:2}
        .docs-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:var(--orange);background:var(--orange-lt);padding:6px 12px;border-radius:999px}
        .docs-hero h1{font-size:clamp(34px,5vw,52px);line-height:1.04;letter-spacing:-.035em;color:var(--navy);margin:16px 0 10px}
        .docs-hero p{font-size:18px;color:var(--muted);max-width:640px}
        .doc-search{margin-top:26px;max-width:560px;position:relative}
        .doc-search i{position:absolute;left:16px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:17px}
        .doc-search input{width:100%;font:inherit;font-size:15px;font-weight:600;color:var(--navy);background:#fff;border:1.5px solid var(--border);border-radius:12px;padding:14px 16px 14px 44px;outline:none;box-shadow:0 10px 30px rgba(31,111,91,.06);transition:border-color .15s}
        .doc-search input:focus{border-color:var(--navy)}
        .doc-search .kbd{position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:11px;font-weight:800;color:var(--muted);border:1px solid var(--border);border-radius:6px;padding:2px 7px;background:var(--warm)}
        .hub-body{padding:44px 0 90px}
        .start-strip{display:grid;grid-template-columns:1fr auto;gap:18px;align-items:center;background:linear-gradient(135deg,var(--navy),color-mix(in srgb,var(--navy) 70%,#06281d));border-radius:16px;padding:24px 28px;color:#fff;margin-bottom:40px}
        .start-strip b{font-size:18px;display:block;margin-bottom:3px}
        .start-strip span{color:rgba(255,255,255,.75);font-size:14px}
        .start-strip a{display:inline-flex;align-items:center;gap:8px;background:#fff;color:var(--navy);font-weight:800;font-size:14px;border-radius:999px;padding:11px 20px;text-decoration:none;white-space:nowrap}
        .cat-block{margin-bottom:40px}
        .cat-head{display:flex;align-items:center;gap:13px;margin-bottom:6px}
        .cat-ico{width:42px;height:42px;border-radius:12px;background:var(--orange-lt);display:grid;place-items:center;color:var(--navy);font-size:19px;flex:0 0 auto}
        .cat-head h2{font-size:23px;letter-spacing:-.02em;color:var(--navy)}
        .cat-desc{font-size:14.5px;color:var(--muted);margin:0 0 18px 55px;max-width:680px}
        .guide-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
        .guide-card{position:relative;display:block;background:#fff;border:1px solid var(--border);border-radius:14px;padding:20px;text-decoration:none;color:var(--text);transition:transform .15s,box-shadow .15s,border-color .15s}
        .guide-card:hover{transform:translateY(-3px);box-shadow:0 16px 42px rgba(31,111,91,.12);border-color:color-mix(in srgb,var(--navy) 30%,transparent)}
        .guide-top{display:flex;align-items:center;gap:11px;margin-bottom:10px}
        .guide-top i{width:38px;height:38px;border-radius:10px;background:var(--orange-lt);display:grid;place-items:center;color:var(--navy);font-size:17px;flex:0 0 auto}
        .guide-top h3{font-size:16.5px;color:var(--navy);letter-spacing:-.01em;line-height:1.25}
        .guide-card p{font-size:13.5px;color:var(--muted);line-height:1.6;margin-bottom:12px}
        .guide-meta{display:flex;align-items:center;justify-content:space-between}
        .guide-min{font-size:12px;font-weight:700;color:var(--muted)}
        .guide-read{font-size:13px;font-weight:800;color:var(--navy);display:inline-flex;align-items:center;gap:6px}
        .guide-card:hover .guide-read{color:var(--orange)}
        .no-results{display:none;text-align:center;color:var(--muted);padding:40px 0;font-weight:600}
        @media(max-width:960px){.guide-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:640px){body{overflow-x:hidden}.container{padding:0 18px}.docs-hero{padding:44px 0 34px}.docs-hero h1{font-size:clamp(30px,9vw,38px)}.docs-hero p{font-size:15.5px}.guide-grid{grid-template-columns:1fr}.start-strip{grid-template-columns:1fr}.cat-desc{margin-left:0}}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'docs'])

    <header class="docs-hero">
        <div class="container">
            <span class="docs-eyebrow"><i class="bi bi-journals"></i>Documentation</span>
            <h1>Everything, explained.</h1>
            <p>{{ $guideCount }} guides covering every part of {{ $brandName }} — from first login to payroll runs and AI. Written for school staff, readable online, no downloads needed.</p>
            <div class="doc-search">
                <i class="bi bi-search"></i>
                <input type="search" id="docSearch" placeholder="Search guides — fees, timetable, AI, hostel…" autocomplete="off">
                <span class="kbd">/</span>
            </div>
        </div>
    </header>

    <main class="hub-body">
        <div class="container">
            <div class="start-strip">
                <div>
                    <b>New school? Start with the interactive walkthrough.</b>
                    <span>The step-by-step Getting Started page takes you from registration to go-live, top to bottom.</span>
                </div>
                <a href="{{ route('landing.docs') }}">Open Getting Started <i class="bi bi-arrow-right"></i></a>
            </div>

            @foreach($categories as $catKey => $cat)
                @continue(empty($grouped[$catKey]))
                <section class="cat-block" data-cat>
                    <div class="cat-head">
                        <div class="cat-ico"><i class="bi {{ $cat['icon'] }}"></i></div>
                        <h2>{{ $cat['label'] }}</h2>
                    </div>
                    <p class="cat-desc">{{ $cat['description'] }}</p>
                    <div class="guide-grid">
                        @foreach($grouped[$catKey] as $slug => $g)
                            <a class="guide-card" href="{{ route('landing.docs.show', $slug) }}"
                               data-guide data-search="{{ strtolower($g['title'].' '.$g['blurb'].' '.$cat['label']) }}">
                                <div class="guide-top">
                                    <i class="bi {{ $g['icon'] }}"></i>
                                    <h3>{{ $g['title'] }}</h3>
                                </div>
                                <p>{{ $g['blurb'] }}</p>
                                <div class="guide-meta">
                                    <span class="guide-min"><i class="bi bi-clock"></i> {{ $g['minutes'] }} min read</span>
                                    <span class="guide-read">Read guide <i class="bi bi-arrow-right"></i></span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <p class="no-results" id="noResults">No guides match that — try a different word, or <a href="{{ route('landing.contact') }}">ask us directly</a>.</p>
        </div>
    </main>

    @include('central.partials.landing-footer')

    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });

        // Live search — filters guide cards; hides emptied categories.
        (function () {
            const input = document.getElementById('docSearch');
            const cards = Array.from(document.querySelectorAll('[data-guide]'));
            const cats = Array.from(document.querySelectorAll('[data-cat]'));
            const empty = document.getElementById('noResults');

            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                let any = false;
                cards.forEach(c => {
                    const hit = !q || c.dataset.search.includes(q);
                    c.style.display = hit ? '' : 'none';
                    if (hit) any = true;
                });
                cats.forEach(cat => {
                    const visible = Array.from(cat.querySelectorAll('[data-guide]')).some(c => c.style.display !== 'none');
                    cat.style.display = visible ? '' : 'none';
                });
                empty.style.display = any ? 'none' : 'block';
            });

            // "/" focuses search from anywhere on the page
            document.addEventListener('keydown', e => {
                if (e.key === '/' && document.activeElement !== input) { e.preventDefault(); input.focus(); }
            });
        })();
    </script>
</body>
</html>
