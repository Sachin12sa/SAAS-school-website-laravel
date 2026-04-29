<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ $settings['school_name'] ?? tenant('name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">
    <script>
        // Dark mode — run before Tailwind loads to prevent FOUC
        (function () {
            var saved = localStorage.getItem('cms-theme');
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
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
                        sans: ['"DM Sans"', 'sans-serif']
                    },
                }
            }
        }
    </script>
    <style>
        body { font-family: 'DM Sans', sans-serif; }

        /* ── Active nav link ─────────────────────────────── */
        .nav-link-active {
            background: rgba(200, 146, 42, 0.15);
            color: #e0a93a;
        }
        .nav-link-active svg { color: #e0a93a; }

        /* ── Dark mode scrollbar ─────────────────────────── */
        .dark ::-webkit-scrollbar { width: 6px; }
        .dark ::-webkit-scrollbar-track { background: #0f172a; }
        .dark ::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }
        .dark ::-webkit-scrollbar-thumb:hover { background: #475569; }

        /* ── Theme toggle animation ──────────────────────── */
        #theme-toggle svg { transition: transform 200ms ease, opacity 200ms ease; }
        #theme-toggle:active svg { transform: rotate(20deg) scale(0.9); }

        /* ── Flash message auto-hide ─────────────────────── */
        .flash-msg {
            transition: opacity 400ms ease, transform 400ms ease, max-height 400ms ease;
            max-height: 100px;
            overflow: hidden;
        }
        .flash-msg.hiding {
            opacity: 0;
            transform: translateY(-6px);
            max-height: 0;
        }

        /* ── Sidebar nav hover ───────────────────────────── */
        .sidebar-link { transition: background 150ms ease, color 150ms ease; }
        .sidebar-link:hover { background: rgba(255,255,255,0.07); }

        /* ── Tooltip for locked links ────────────────────── */
        .locked-link { position: relative; }
        .locked-link:hover .locked-tooltip { opacity: 1; transform: translateX(0); }
        .locked-tooltip {
            opacity: 0;
            transform: translateX(-4px);
            transition: opacity 150ms ease, transform 150ms ease;
            pointer-events: none;
            white-space: nowrap;
        }
    </style>
    @stack('styles')
</head>

<body class="h-full bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100 antialiased transition-colors duration-200">

    <div class="flex h-full min-h-screen">

        {{-- ── SIDEBAR ─────────────────────────────────────────────── --}}
        {{-- Sidebar stays navy in both modes — dark sidebar is a universal admin pattern --}}
        <aside class="w-64 bg-navy flex-shrink-0 flex flex-col fixed inset-y-0 left-0 z-40">

            {{-- Logo --}}
            <div class="h-16 flex items-center px-5 border-b border-white/10 flex-shrink-0">
                <div class="w-8 h-8 rounded-lg bg-gold flex items-center justify-center font-bold text-navy text-sm mr-3 flex-shrink-0">
                    {{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <p class="text-white text-sm font-semibold leading-tight truncate">
                        {{ $settings['school_name'] ?? tenant('name') }}</p>
                    <p class="text-white/35 text-[10px] uppercase tracking-widest">CMS Admin</p>
                </div>
            </div>

            {{-- Nav --}}
            <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-0.5" aria-label="Sidebar navigation">

                @php
                    $navItems = [
                        [
                            'route' => 'admin.dashboard',
                            'icon'  => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                            'label' => 'Dashboard',
                        ],
                        [
                            'route' => 'admin.settings',
                            'icon'  => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                            'label' => 'Site Settings',
                        ],
                        [
                            'route' => 'admin.pages.index',
                            'icon'  => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                            'label' => 'Pages',
                        ],
                        [
                            'route' => 'admin.news.index',
                            'icon'  => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z',
                            'label' => 'News & Blog',
                        ],
                        [
                            'route' => 'admin.events.index',
                            'icon'  => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                            'label' => 'Events',
                        ],
                        [
                            'route' => 'admin.teachers.index',
                            'icon'  => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0',
                            'label' => 'Teachers',
                        ],
                        [
                            'route' => 'admin.galleries.index',
                            'icon'  => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                            'label' => 'Gallery',
                        ],
                        [
                            'route' => 'admin.faqs.index',
                            'icon'  => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                            'label' => 'FAQs',
                        ],
                        [
                            'route' => 'admin.testimonials.index',
                            'icon'  => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
                            'label' => 'Testimonials',
                        ],
                        [
                            'route' => 'admin.menus.index',
                            'icon'  => 'M4 6h16M4 12h16M4 18h7',
                            'label' => 'Navigation Menus',
                        ],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    @php
                        $isActive = request()->routeIs($item['route'])
                            || request()->routeIs(str_replace('.index', '.*', $item['route']));
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium
                              text-white/55 hover:text-white group
                              {{ $isActive ? 'nav-link-active' : '' }}"
                       {{ $isActive ? 'aria-current="page"' : '' }}>
                        <svg class="w-4 h-4 flex-shrink-0 {{ $isActive ? 'text-gold-light' : 'text-white/35 group-hover:text-white/70' }} transition-colors"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach

                {{-- Divider --}}
                <div class="my-3 border-t border-white/[0.08]"></div>

                {{-- Messages --}}
                <a href="{{ route('admin.contacts.index') }}"
                   class="sidebar-link flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium
                          text-white/55 hover:text-white transition-all
                          {{ request()->routeIs('admin.contacts.*') ? 'nav-link-active' : '' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.contacts.*') ? 'text-gold-light' : 'text-white/35' }}"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Messages
                    </span>
                    @php $unread = \App\Models\Contact::unread()->count(); @endphp
                    @if ($unread > 0)
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-gold text-navy leading-none">
                            {{ $unread > 99 ? '99+' : $unread }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('admin.admissions.index') }}"
                   class="sidebar-link flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium
                          text-white/55 hover:text-white transition-all
                          {{ request()->routeIs('admin.admissions.*') ? 'nav-link-active' : '' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.admissions.*') ? 'text-gold-light' : 'text-white/35' }}"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        Admissions
                    </span>
                    @php $pending = \App\Models\Admission::pending()->count(); @endphp
                    @if ($pending > 0)
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-gold text-navy leading-none">
                            {{ $pending > 99 ? '99+' : $pending }}
                        </span>
                    @endif
                </a>
            </nav>

            {{-- User profile --}}
            <div class="p-3 border-t border-white/[0.08]">
                <div class="flex items-center gap-3 px-2 py-2 rounded-lg hover:bg-white/5 transition-all">
                    <div class="w-8 h-8 rounded-full bg-gold/20 border border-gold/30
                                flex items-center justify-center text-xs font-bold text-gold-light flex-shrink-0">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 2)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-xs font-semibold truncate">{{ auth()->user()?->name }}</p>
                        <p class="text-white/35 text-[10px] truncate">{{ ucfirst(auth()->user()?->role ?? 'Admin') }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" title="Sign out"
                                class="text-white/30 hover:text-white/70 transition-colors p-1 rounded hover:bg-white/10">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- ── MAIN CONTENT ─────────────────────────────────────────── --}}
        <div class="flex-1 ml-64 flex flex-col min-h-screen">

            {{-- Top bar --}}
            <header class="h-16 bg-white dark:bg-gray-900
                           border-b border-gray-200 dark:border-gray-800
                           flex items-center justify-between px-8 flex-shrink-0 sticky top-0 z-30
                           transition-colors duration-200">
                <div>
                    <h1 class="text-[15px] font-semibold text-gray-900 dark:text-gray-100">
                        @yield('heading', 'Dashboard')
                    </h1>
                    @if(trim($__env->yieldContent('subheading')))
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">
                            @yield('subheading')
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-3">

                    {{-- ── View Website (plan-gated) ───────────────── --}}
                    @php
                        $host    = request()->getHost();
                        $scheme  = request()->getScheme();
                        $siteUrl = $scheme . '://' . $host;

                        // Check if this tenant's subscription plan includes website/cms access
                        $hasWebsitePlan = false;
                        try {
                            $planFeatures = json_decode(
                                tenant()?->subscription?->plan?->features ?? '[]', true
                            ) ?? [];
                            $hasWebsitePlan = collect($planFeatures)
                                ->contains(fn($f) => in_array(strtolower($f), ['website', 'cms', 'website_plan', 'cms_plan']));
                        } catch (\Throwable $e) {
                            $hasWebsitePlan = false;
                        }
                    @endphp

                    @if ($hasWebsitePlan)
                        <a href="{{ $siteUrl }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 text-xs font-medium
                                  text-gray-500 dark:text-gray-400
                                  hover:text-navy dark:hover:text-sky-400
                                  border border-gray-200 dark:border-gray-700
                                  hover:border-navy dark:hover:border-sky-500/50
                                  bg-transparent hover:bg-navy/5 dark:hover:bg-sky-500/10
                                  px-3 py-1.5 rounded-lg transition-all duration-150">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            View site
                        </a>
                    @else
                        {{-- Locked — show with tooltip explaining upgrade needed --}}
                        <div class="locked-link inline-flex items-center gap-1.5 relative">
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium
                                         text-gray-300 dark:text-gray-600
                                         border border-gray-200 dark:border-gray-800
                                         px-3 py-1.5 rounded-lg cursor-not-allowed select-none">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                View site
                            </span>
                            <div class="locked-tooltip absolute right-0 top-full mt-2 z-50">
                                <div class="bg-gray-900 dark:bg-gray-700 text-white text-[11px] font-medium
                                            px-3 py-2 rounded-lg shadow-xl flex items-center gap-2">
                                    <svg class="w-3 h-3 text-gold flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                    Upgrade to Website plan to access
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- ── Dark mode toggle ────────────────────────── --}}
                    <button id="theme-toggle"
                            aria-label="Toggle dark mode"
                            class="w-8 h-8 flex items-center justify-center rounded-lg
                                   text-gray-400 dark:text-gray-500
                                   hover:text-gray-700 dark:hover:text-gray-300
                                   hover:bg-gray-100 dark:hover:bg-gray-800
                                   border border-transparent hover:border-gray-200 dark:hover:border-gray-700
                                   transition-all duration-150">
                        {{-- Sun icon (shown in dark mode — click to go light) --}}
                        <svg id="icon-sun" class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="5"/>
                            <line x1="12" y1="1" x2="12" y2="3"/>
                            <line x1="12" y1="21" x2="12" y2="23"/>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
                            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                            <line x1="1" y1="12" x2="3" y2="12"/>
                            <line x1="21" y1="12" x2="23" y2="12"/>
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
                            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                        </svg>
                        {{-- Moon icon (shown in light mode — click to go dark) --}}
                        <svg id="icon-moon" class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                        </svg>
                    </button>

                    {{-- Page-level action slot (Save button, etc.) --}}
                    @yield('actions')
                </div>
            </header>

            {{-- ── Flash messages ──────────────────────────────────── --}}
            @if (session('success'))
                <div class="flash-msg mx-8 mt-4 px-4 py-3 rounded-xl flex items-center gap-3
                            bg-green-50 dark:bg-green-900/20
                            border border-green-200 dark:border-green-800
                            text-green-800 dark:text-green-300 text-sm">
                    <svg class="w-4 h-4 text-green-500 dark:text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="flex-1">{{ session('success') }}</span>
                    <button onclick="this.closest('.flash-msg').classList.add('hiding')"
                            class="text-green-400 dark:text-green-600 hover:text-green-700 dark:hover:text-green-400 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div class="flash-msg mx-8 mt-4 px-4 py-3 rounded-xl flex items-center gap-3
                            bg-red-50 dark:bg-red-900/20
                            border border-red-200 dark:border-red-800
                            text-red-800 dark:text-red-300 text-sm">
                    <svg class="w-4 h-4 text-red-500 dark:text-red-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span class="flex-1">{{ session('error') }}</span>
                    <button onclick="this.closest('.flash-msg').classList.add('hiding')"
                            class="text-red-400 dark:text-red-600 hover:text-red-700 dark:hover:text-red-400 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            @if (session('info'))
                <div class="flash-msg mx-8 mt-4 px-4 py-3 rounded-xl flex items-center gap-3
                            bg-blue-50 dark:bg-blue-900/20
                            border border-blue-200 dark:border-blue-800
                            text-blue-800 dark:text-blue-300 text-sm">
                    <svg class="w-4 h-4 text-blue-500 dark:text-blue-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="flex-1">{{ session('info') }}</span>
                    <button onclick="this.closest('.flash-msg').classList.add('hiding')"
                            class="text-blue-400 hover:text-blue-700 dark:hover:text-blue-400 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            {{-- ── Page content ─────────────────────────────────── --}}
            <main class="flex-1 p-8">
                @yield('content')
            </main>

            {{-- Footer --}}
            <footer class="px-8 py-4 border-t border-gray-100 dark:border-gray-800
                           flex items-center justify-between transition-colors duration-200">
                <p class="text-xs text-gray-400 dark:text-gray-600">
                    {{ $settings['school_name'] ?? tenant('name') }} &mdash; CMS Admin
                </p>
                <p class="text-xs text-gray-300 dark:text-gray-700">
                    Powered by <span class="text-navy dark:text-sky-600 font-medium">VidyaSetu</span>
                </p>
            </footer>
        </div>
    </div>

    {{-- ── Dark mode toggle JS ──────────────────────────────────── --}}
    <script>
        (function () {
            var btn = document.getElementById('theme-toggle');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var html = document.documentElement;
                if (html.classList.contains('dark')) {
                    html.classList.remove('dark');
                    localStorage.setItem('cms-theme', 'light');
                } else {
                    html.classList.add('dark');
                    localStorage.setItem('cms-theme', 'dark');
                }
            });
        })();

        // Auto-dismiss flash messages after 5s
        (function () {
            document.querySelectorAll('.flash-msg').forEach(function (el) {
                setTimeout(function () { el.classList.add('hiding'); }, 5000);
            });
        })();
    </script>

    @stack('scripts')
</body>

</html>
