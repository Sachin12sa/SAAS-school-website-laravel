<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SchoolSaaS — Professional School Websites</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#0d2545',
                            mid: '#173566',
                            light: '#1e4080'
                        },
                        gold: {
                            DEFAULT: '#c8922a',
                            light: '#e0a93a',
                            pale: '#fdf3e0'
                        },
                    },
                    fontFamily: {
                        display: ['"Playfair Display"', 'serif'],
                        sans: ['"DM Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
        }
    </style>
</head>

<body class="bg-white text-gray-900 antialiased">

    {{-- NAVBAR --}}
    <nav class="bg-navy border-b-[3px] border-gold">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div
                    class="w-9 h-9 rounded-lg bg-gold flex items-center justify-center font-display font-bold text-navy text-base">
                    S</div>
                <span class="text-white font-display font-semibold text-lg">SchoolSaaS</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('billing.plans') }}"
                    class="text-white/70 hover:text-white text-sm font-medium transition-colors">
                    Pricing
                </a>
                {{-- THE LOGIN BUTTON --}}
                <a href="{{ route('login') }}"
                    class="px-5 py-2.5 rounded-lg bg-gold hover:bg-gold-light text-navy text-sm font-semibold
                  transition-all hover:-translate-y-0.5">
                    Sign in →
                </a>
            </div>
        </div>
    </nav>

    {{-- HERO --}}
    <section class="bg-navy min-h-[520px] flex items-center relative overflow-hidden">
        <div class="absolute inset-0 opacity-[0.03]"
            style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),
                repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
        </div>
        <div class="relative max-w-6xl mx-auto px-6 py-20 text-center">
            <p class="text-gold text-xs font-semibold uppercase tracking-[.15em] mb-4">
                {{ $schoolCount }} schools already on the platform
            </p>
            <h1 class="font-display text-5xl lg:text-6xl font-bold text-white leading-[1.15] mb-6">
                Beautiful school websites<br>
                <em class="italic text-gold-light">without the complexity</em>
            </h1>
            <p class="text-white/55 text-lg max-w-xl mx-auto mb-10 leading-relaxed">
                Launch your school's professional website in minutes. Manage news, events, admissions and more — all
                from a simple dashboard.
            </p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="{{ route('login') }}"
                    class="px-8 py-4 rounded-xl bg-gold hover:bg-gold-light text-navy font-semibold text-base
                  transition-all hover:-translate-y-0.5 hover:shadow-[0_8px_24px_rgba(200,146,42,.4)]">
                    Sign in to your panel →
                </a>
                <a href="{{ route('billing.plans') }}"
                    class="px-8 py-4 rounded-xl border border-white/25 text-white text-base font-medium
                  hover:bg-white/10 transition-all">
                    View pricing
                </a>
            </div>
        </div>
    </section>

    {{-- FEATURES --}}
    <section class="py-20 px-6 bg-gray-50">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-14">
                <h2 class="font-display text-4xl font-bold text-navy mb-3">Everything your school needs</h2>
                <p class="text-gray-500 text-base max-w-lg mx-auto">One platform, your own subdomain, full control.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ([['Own subdomain', 'yourschool.yoursaas.com — your brand, your identity.', 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9'], ['CMS & pages', 'Manage news, events, gallery, teachers and more.', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'], ['Online admissions', 'Receive and manage admission applications online.', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2']] as [$title, $desc, $icon])
                    <div class="bg-white rounded-2xl border border-gray-100 p-6 hover:shadow-lg transition-shadow">
                        <div class="w-11 h-11 rounded-xl bg-navy/5 flex items-center justify-center mb-4">
                            <svg class="w-5 h-5 text-navy" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                            </svg>
                        </div>
                        <h3 class="font-display font-semibold text-navy text-lg mb-2">{{ $title }}</h3>
                        <p class="text-gray-500 text-sm leading-relaxed">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="bg-gold py-16 px-6 text-center">
        <h2 class="font-display text-4xl font-bold text-navy mb-3">Already have an account?</h2>
        <p class="text-navy/60 text-base mb-8">Sign in and go straight to your dashboard.</p>
        <a href="{{ route('login') }}"
            class="inline-flex items-center gap-2 px-8 py-4 bg-navy text-white rounded-xl font-semibold text-base
              hover:bg-navy-mid transition-all hover:-translate-y-0.5 hover:shadow-xl">
            Sign in →
        </a>
    </section>

    {{-- FOOTER --}}
    <footer class="bg-navy py-8 px-6">
        <div class="max-w-6xl mx-auto flex items-center justify-between">
            <p class="text-white/30 text-xs">© {{ date('Y') }} SchoolSaaS. All rights reserved.</p>
            <p class="text-white/30 text-xs">Built for Nepal's schools.</p>
        </div>
    </footer>

</body>

</html>
