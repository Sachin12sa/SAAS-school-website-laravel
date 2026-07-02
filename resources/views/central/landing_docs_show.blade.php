@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $tones = [
        'info' => ['bi-info-circle-fill', '#1d4ed8', '#eff6ff'],
        'warning' => ['bi-exclamation-triangle-fill', '#b45309', '#fffbeb'],
        'success' => ['bi-check-circle-fill', '#15803d', '#f0fdf4'],
        'danger' => ['bi-x-octagon-fill', '#b91c1c', '#fef2f2'],
        'tip' => ['bi-lightbulb-fill', '#7c3aed', '#f5f3ff'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => $guide['title'] . ' — Documentation | ' . $brandName,
        'seoDescription' => $guide['blurb'],
        'seoUrl' => route('landing.docs.show', $guide['slug']),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!}}
        *{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth}
        body{font-family:Inter,system-ui,sans-serif;background:var(--warm);color:var(--text);line-height:1.65;-webkit-font-smoothing:antialiased}
        .container{max-width:1240px;margin:0 auto;padding:0 24px}
        .crumb{padding:18px 0 0;font-size:13.5px;font-weight:700}
        .crumb a{color:var(--muted);text-decoration:none}.crumb a:hover{color:var(--navy)}
        .crumb i{font-size:11px;color:var(--muted);margin:0 6px}
        .crumb span{color:var(--navy)}
        .doc-shell{display:grid;grid-template-columns:270px minmax(0,1fr);gap:44px;align-items:start;padding:22px 0 90px}
        /* sidebar */
        .side{position:sticky;top:86px;max-height:calc(100vh - 110px);overflow-y:auto;padding-right:6px}
        .side-group{margin-bottom:18px}
        .side-cat{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:#9aa0aa;margin-bottom:8px;display:flex;align-items:center;gap:7px}
        .side a{display:block;padding:7px 11px;border-radius:9px;color:var(--text);text-decoration:none;font-size:13.5px;font-weight:600;border-left:2px solid transparent}
        .side a:hover{background:var(--orange-lt);color:var(--navy)}
        .side a.current{background:var(--orange-lt);color:var(--navy);border-left-color:var(--orange);font-weight:800}
        .side-toc{margin:6px 0 4px 12px;border-left:1.5px solid var(--border);padding-left:10px}
        .side-toc a{padding:5px 9px;font-size:12.5px;color:var(--muted);border-left:0;border-radius:7px}
        .side-toc a.active{color:var(--navy);background:var(--orange-lt);font-weight:800}
        /* article */
        .doc-head{background:#fff;border:1px solid var(--border);border-radius:16px;padding:clamp(24px,3vw,38px);margin-bottom:30px;position:relative;overflow:hidden}
        .doc-head::after{content:'';position:absolute;right:-60px;top:-60px;width:190px;height:190px;border-radius:50%;background:radial-gradient(circle,color-mix(in srgb,var(--orange) 20%,transparent),transparent 70%)}
        .doc-badge{display:inline-flex;align-items:center;gap:8px;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.09em;color:var(--orange);background:var(--orange-lt);padding:6px 12px;border-radius:999px;margin-bottom:14px}
        .doc-head h1{font-size:clamp(28px,3.6vw,40px);line-height:1.08;letter-spacing:-.03em;color:var(--navy);margin-bottom:10px}
        .doc-head .lead{font-size:16.5px;color:var(--muted);max-width:70ch}
        .doc-head .meta{display:flex;gap:16px;margin-top:16px;font-size:13px;font-weight:700;color:var(--muted)}
        .doc-sec{scroll-margin-top:86px;background:#fff;border:1px solid var(--border);border-radius:16px;padding:clamp(22px,3vw,34px);margin-bottom:22px}
        .sec-num{display:inline-flex;align-items:center;gap:9px;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--orange);margin-bottom:10px}
        .sec-num .nbox{width:25px;height:25px;border-radius:7px;background:var(--orange);color:#fff;display:grid;place-items:center;font-size:12.5px}
        .doc-sec h2{font-size:24px;letter-spacing:-.02em;color:var(--navy);margin-bottom:14px}
        .doc-sec p{font-size:15px;color:var(--text);margin-bottom:14px;max-width:76ch}
        .doc-sec p b{color:var(--navy)}
        .doc-sec ul.b{list-style:none;display:grid;gap:9px;margin:0 0 16px}
        .doc-sec ul.b li{position:relative;padding-left:24px;font-size:14.5px}
        .doc-sec ul.b li::before{content:'';position:absolute;left:4px;top:9px;width:8px;height:8px;border-radius:99px;background:var(--orange)}
        .doc-sec ol.s{list-style:none;counter-reset:st;display:grid;gap:10px;margin:0 0 16px}
        .doc-sec ol.s li{counter-increment:st;position:relative;padding:12px 14px 12px 48px;background:var(--warm);border:1px solid var(--border);border-radius:11px;font-size:14.5px}
        .doc-sec ol.s li::before{content:counter(st);position:absolute;left:12px;top:11px;width:24px;height:24px;border-radius:7px;background:var(--navy);color:#fff;font-size:12px;font-weight:800;display:grid;place-items:center}
        .tbl-wrap{overflow-x:auto;border:1px solid var(--border);border-radius:12px;margin:0 0 16px}
        table.d{width:100%;border-collapse:collapse;font-size:13.5px;min-width:460px}
        table.d th{background:var(--orange-lt);color:var(--navy);font-weight:800;text-align:left;padding:11px 14px;border-bottom:1.5px solid var(--border);white-space:nowrap}
        table.d td{padding:10px 14px;border-bottom:1px solid var(--border);vertical-align:top}
        table.d tr:last-child td{border-bottom:0}
        table.d td b{color:var(--navy)}
        .note{display:flex;gap:11px;border-radius:12px;padding:14px 16px;margin:0 0 16px;font-size:14px;border:1px solid}
        .note i{font-size:17px;margin-top:2px;flex:0 0 auto}
        .note p{margin:0 !important;font-size:14px !important}
        /* prev / next */
        .pager{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:8px}
        .pager a{display:block;background:#fff;border:1px solid var(--border);border-radius:14px;padding:18px 20px;text-decoration:none;transition:border-color .15s,box-shadow .15s}
        .pager a:hover{border-color:var(--navy);box-shadow:0 12px 32px rgba(31,111,91,.10)}
        .pager .dir{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);display:flex;align-items:center;gap:6px}
        .pager .ttl{font-size:15.5px;font-weight:800;color:var(--navy);margin-top:5px}
        .pager a.next{text-align:right}.pager a.next .dir{justify-content:flex-end}
        @media(max-width:960px){.doc-shell{grid-template-columns:1fr}.side{position:static;max-height:none;display:none}.side.open{display:block}
            .side-toggle{display:flex !important}}
        .side-toggle{display:none;align-items:center;gap:9px;width:100%;background:#fff;border:1.5px solid var(--border);border-radius:12px;padding:12px 16px;font:inherit;font-weight:800;font-size:14px;color:var(--navy);cursor:pointer;margin-bottom:14px}
        @media(max-width:640px){body{overflow-x:hidden}.container{padding:0 18px}.doc-shell{padding-bottom:64px}.pager{grid-template-columns:1fr}.pager a.next{text-align:left}.pager a.next .dir{justify-content:flex-start}}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'docs'])

    <div class="container">
        <nav class="crumb">
            <a href="{{ route('landing.docs.hub') }}">Docs</a><i class="bi bi-chevron-right"></i><a href="{{ route('landing.docs.hub') }}">{{ $categories[$guide['category']]['label'] }}</a><i class="bi bi-chevron-right"></i><span>{{ $guide['title'] }}</span>
        </nav>
        <div class="doc-shell">
            {{-- ── Sidebar: all guides, current expanded with its section TOC ── --}}
            <aside class="side" id="docSide">
                @foreach($categories as $catKey => $cat)
                    @continue(empty($grouped[$catKey]))
                    <div class="side-group">
                        <div class="side-cat"><i class="bi {{ $cat['icon'] }}"></i>{{ $cat['label'] }}</div>
                        @foreach($grouped[$catKey] as $slug => $g)
                            <a href="{{ route('landing.docs.show', $slug) }}" class="{{ $slug === $guide['slug'] ? 'current' : '' }}">{{ $g['title'] }}</a>
                            @if($slug === $guide['slug'])
                                <div class="side-toc" id="secToc">
                                    @foreach($guide['sections'] as $sec)
                                        <a href="#{{ $sec['id'] }}" data-target="{{ $sec['id'] }}">{{ $sec['title'] }}</a>
                                    @endforeach
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </aside>

            {{-- ── Article ── --}}
            <main>
                <button type="button" class="side-toggle" id="sideToggle"><i class="bi bi-list-ul"></i>All guides &amp; sections</button>
                <header class="doc-head">
                    <span class="doc-badge"><i class="bi {{ $guide['icon'] }}"></i>{{ $categories[$guide['category']]['label'] }}</span>
                    <h1>{{ $guide['title'] }}</h1>
                    <p class="lead">{!! $guide['intro'] !!}</p>
                    <div class="meta">
                        <span><i class="bi bi-clock"></i> {{ $guide['minutes'] }} min read</span>
                        <span><i class="bi bi-list-ol"></i> {{ count($guide['sections']) }} sections</span>
                    </div>
                </header>

                @foreach($guide['sections'] as $si => $sec)
                    <section class="doc-sec" id="{{ $sec['id'] }}">
                        <div class="sec-num"><span class="nbox">{{ $si + 1 }}</span>Section {{ $si + 1 }} of {{ count($guide['sections']) }}</div>
                        <h2>{{ $sec['title'] }}</h2>
                        @foreach($sec['blocks'] as $b)
                            @switch($b[0])
                                @case('p')
                                    <p>{!! $b[1] !!}</p>
                                    @break
                                @case('bullets')
                                    <ul class="b">@foreach($b[1] as $li)<li>{!! $li !!}</li>@endforeach</ul>
                                    @break
                                @case('steps')
                                    <ol class="s">@foreach($b[1] as $li)<li>{!! $li !!}</li>@endforeach</ol>
                                    @break
                                @case('table')
                                    <div class="tbl-wrap"><table class="d">
                                        <thead><tr>@foreach($b[1] as $h)<th>{!! $h !!}</th>@endforeach</tr></thead>
                                        <tbody>@foreach($b[2] as $row)<tr>@foreach($row as $cell)<td>{!! $cell !!}</td>@endforeach</tr>@endforeach</tbody>
                                    </table></div>
                                    @break
                                @case('note')
                                    @php [$nIcon, $nCol, $nBg] = $tones[$b[1]] ?? $tones['info']; @endphp
                                    <div class="note" style="border-color:{{ $nCol }}33;background:{{ $nBg }}">
                                        <i class="bi {{ $nIcon }}" style="color:{{ $nCol }}"></i>
                                        <p>{!! $b[2] !!}</p>
                                    </div>
                                    @break
                            @endswitch
                        @endforeach
                    </section>
                @endforeach

                <nav class="pager">
                    @if($prev)
                        <a href="{{ route('landing.docs.show', $prev['slug']) }}">
                            <span class="dir"><i class="bi bi-arrow-left"></i>Previous</span>
                            <span class="ttl">{{ $prev['title'] }}</span>
                        </a>
                    @else
                        <span></span>
                    @endif
                    @if($next)
                        <a href="{{ route('landing.docs.show', $next['slug']) }}" class="next">
                            <span class="dir">Next<i class="bi bi-arrow-right"></i></span>
                            <span class="ttl">{{ $next['title'] }}</span>
                        </a>
                    @endif
                </nav>
            </main>
        </div>
    </div>

    @include('central.partials.landing-footer')

    <script>
        window.addEventListener('scroll', () => document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20), { passive: true });

        // Scrollspy — highlight the current section in the sidebar TOC
        (function () {
            const links = Array.from(document.querySelectorAll('#secToc a'));
            if (!links.length) return;
            const map = {}; links.forEach(a => map[a.dataset.target] = a);
            const io = new IntersectionObserver(ents => {
                ents.forEach(e => {
                    if (e.isIntersecting) {
                        links.forEach(l => l.classList.remove('active'));
                        map[e.target.id]?.classList.add('active');
                    }
                });
            }, { rootMargin: '-15% 0px -75% 0px', threshold: 0 });
            document.querySelectorAll('.doc-sec').forEach(s => io.observe(s));
        })();

        // Mobile: toggle the guide/section sidebar
        document.getElementById('sideToggle')?.addEventListener('click', () => {
            document.getElementById('docSide').classList.toggle('open');
        });
    </script>
</body>
</html>
