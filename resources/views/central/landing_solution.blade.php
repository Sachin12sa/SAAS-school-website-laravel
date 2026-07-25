@php
    $brandName    = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $palette = [
        'background' => $landingTheme['page_bg'], 'surface' => $landingTheme['surface'],
        'text' => $landingTheme['text'], 'muted' => $landingTheme['muted'],
        'accent' => $landingTheme['accent'], 'primary' => $landingTheme['primary'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle'       => $page['title'],
        'seoDescription' => $page['meta'],
        'seoUrl'         => route('landing.solution', $page['slug']),
    ])

    {{-- Fonts + icons non-render-blocking (fast first paint; swap in after). --}}
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="stylesheet" media="print" onload="this.media='all'" href="https://fonts.bunny.net/css?family=inter:400,600,700,800,900">
    <link rel="stylesheet" media="print" onload="this.media='all'" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <noscript>
        <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,600,700,800,900">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    </noscript>

    {{-- Structured data: this is a product/solution article + FAQ, so Google can
         show rich results and understand the page's topic. --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type'    => 'FAQPage',
        'mainEntity' => collect($page['faqs'])->map(fn ($f) => [
            '@type' => 'Question',
            'name'  => $f[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
        ])->values()->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type'    => 'SoftwareApplication',
        'name'     => $brandName,
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem'     => 'Web, Android, iOS',
        'description'         => $page['meta'],
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'NPR', 'availability' => 'https://schema.org/InStock'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Nepal'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};--page-bg:{{ $palette['background'] }};--page-surface:{{ $palette['surface'] }};--page-text:{{ $palette['text'] }};--page-muted:{{ $palette['muted'] }};--page-accent:{{ $palette['accent'] }};--page-primary:{{ $palette['primary'] }}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}
        body{font-family:Inter,system-ui,-apple-system,'Segoe UI',sans-serif;font-size:16px;line-height:1.7;color:var(--page-text);background:var(--page-bg);-webkit-font-smoothing:antialiased}
        .container{max-width:960px;margin:0 auto;padding:0 24px}
        a{color:inherit}

        .sol-hero{position:relative;overflow:hidden;padding:72px 0 44px;text-align:center;border-bottom:1px solid color-mix(in srgb,var(--navy) 10%,transparent)}
        .eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.12em;color:var(--page-accent);background:color-mix(in srgb,var(--page-accent) 14%,transparent);border-radius:999px;padding:7px 15px;margin-bottom:18px}
        .sol-hero h1{font-size:clamp(28px,5vw,44px);font-weight:900;line-height:1.12;letter-spacing:-.02em;margin-bottom:16px}
        .sol-hero p.lead{font-size:clamp(16px,2.4vw,19px);color:var(--page-muted);max-width:720px;margin:0 auto 26px}
        .cta-row{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
        .btn{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:15px;border-radius:12px;padding:13px 24px;text-decoration:none;border:1.5px solid transparent;transition:transform .12s,box-shadow .12s}
        .btn.solid{background:var(--page-primary);color:#fff;box-shadow:0 10px 24px color-mix(in srgb,var(--page-primary) 30%,transparent)}
        .btn.solid:hover{transform:translateY(-2px)}
        .btn.line{border-color:color-mix(in srgb,var(--page-text) 20%,transparent);color:var(--page-text)}
        .btn.line:hover{border-color:var(--page-primary);color:var(--page-primary)}

        section{padding:44px 0}
        .benefits{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:8px}
        .benefit{display:flex;align-items:center;gap:10px;background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 9%,transparent);border-radius:12px;padding:13px 15px;font-weight:600;font-size:14.5px}
        .benefit i{color:var(--page-primary);font-size:18px;flex-shrink:0}

        .sol-block{margin-bottom:26px}
        .sol-block h2{font-size:clamp(20px,3vw,26px);font-weight:800;letter-spacing:-.01em;margin-bottom:8px}
        .sol-block p{color:var(--page-muted);font-size:16.5px}

        .faq{background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 9%,transparent);border-radius:14px;padding:18px 20px;margin-bottom:12px}
        .faq h3{font-size:17px;font-weight:800;margin-bottom:6px}
        .faq p{color:var(--page-muted);font-size:15.5px}

        .related{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px}
        .related a{display:block;background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 9%,transparent);border-radius:12px;padding:16px 18px;font-weight:700;text-decoration:none;color:var(--page-text)}
        .related a:hover{border-color:var(--page-primary);color:var(--page-primary)}
        .related a span{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--page-accent);margin-bottom:4px}

        .sol-cta{text-align:center;background:var(--page-surface);border:1px solid color-mix(in srgb,var(--navy) 10%,transparent);border-radius:18px;padding:40px 24px;margin:20px 0}
        .sol-cta h2{font-size:clamp(22px,3.4vw,30px);font-weight:900;margin-bottom:10px}
        .sol-cta p{color:var(--page-muted);margin-bottom:22px}
        .section-head{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:var(--page-accent);margin-bottom:14px}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'solutions'])

    {{-- Hero --}}
    <div class="sol-hero">
        <div class="container">
            <span class="eyebrow"><i class="bi bi-geo-alt-fill"></i> For schools in Nepal</span>
            <h1>{{ $page['h1'] }}</h1>
            <p class="lead">{{ $page['intro'] }}</p>
            <div class="cta-row">
                <a class="btn solid" href="{{ route('landing') }}#register">Register your school free <i class="bi bi-arrow-right"></i></a>
                <a class="btn line" href="{{ route('landing.contact') }}">Request a demo</a>
            </div>
        </div>
    </div>

    {{-- Benefits --}}
    <section>
        <div class="container">
            <div class="section-head">What you get</div>
            <div class="benefits">
                @foreach($page['benefits'] as $b)
                    <div class="benefit"><i class="bi bi-check-circle-fill"></i> {{ $b }}</div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Content sections --}}
    <section style="padding-top:0">
        <div class="container">
            @foreach($page['sections'] as [$heading, $body])
                <div class="sol-block">
                    <h2>{{ $heading }}</h2>
                    <p>{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- FAQ --}}
    <section style="padding-top:0">
        <div class="container">
            <div class="section-head">Frequently asked</div>
            @foreach($page['faqs'] as $f)
                <div class="faq">
                    <h3>{{ $f[0] }}</h3>
                    <p>{{ $f[1] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- CTA --}}
    <section style="padding-top:0">
        <div class="container">
            <div class="sol-cta">
                <h2>Run your school the smart way</h2>
                <p>{{ $brandName }} brings {{ \Illuminate\Support\Str::lower($page['keyword']) }} and everything else your school needs into one connected system.</p>
                <div class="cta-row">
                    <a class="btn solid" href="{{ route('landing') }}#register">Get started free <i class="bi bi-arrow-right"></i></a>
                    <a class="btn line" href="{{ route('landing.features') }}">See all features</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Related solutions — internal links help Google crawl + rank --}}
    @if($related->isNotEmpty())
    <section style="padding-top:0">
        <div class="container">
            <div class="section-head">Explore more</div>
            <div class="related">
                @foreach($related as $r)
                    <a href="{{ route('landing.solution', $r['slug']) }}">
                        <span>Solution</span>{{ $r['keyword'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @include('central.partials.landing-footer')
</body>
</html>
