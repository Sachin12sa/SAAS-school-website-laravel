<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ $settings['school_name'] ?? tenant('name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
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
                        sans: ['"DM Sans"', 'sans-serif']
                    },
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
        }

        .nav-link-active {
            background: rgba(200, 146, 42, 0.12);
            color: #e0a93a;
        }

        .nav-link-active svg {
            color: #e0a93a;
        }
    </style>
    @stack('styles')
</head>

<body class="h-full bg-gray-50 text-gray-900 antialiased">

    <div class="flex h-full min-h-screen">

        {{-- ── SIDEBAR ─────────────────────────────────────────────── --}}
        <aside class="w-64 bg-navy flex-shrink-0 flex flex-col fixed inset-y-0 left-0 z-40">

            {{-- Logo --}}
            <div class="h-16 flex items-center px-5 border-b border-white/10 flex-shrink-0">
                <div
                    class="w-8 h-8 rounded-md bg-gold flex items-center justify-center font-bold text-navy text-sm mr-3">
                    {{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <p class="text-white text-sm font-semibold leading-tight truncate">
                        {{ $settings['school_name'] ?? tenant('name') }}</p>
                    <p class="text-white/35 text-[10px] uppercase tracking-wider">Admin Panel</p>
                </div>
            </div>

            {{-- Nav --}}
            <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-0.5">

                @php
                    $navItems = [
                        [
                            'route' => 'admin.dashboard',
                            'icon' =>
                                'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                            'label' => 'Dashboard',
                        ],
                        [
                            'route' => 'admin.settings',
                            'icon' =>
                                'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                            'label' => 'Site Settings',
                        ],
                        [
                            'route' => 'admin.pages.index',
                            'icon' =>
                                'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                            'label' => 'Pages',
                        ],
                        [
                            'route' => 'admin.news.index',
                            'icon' =>
                                'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z',
                            'label' => 'News',
                        ],
                        [
                            'route' => 'admin.events.index',
                            'icon' =>
                                'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                            'label' => 'Events',
                        ],
                        [
                            'route' => 'admin.teachers.index',
                            'icon' =>
                                'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0',
                            'label' => 'Teachers',
                        ],
                        [
                            'route' => 'admin.galleries.index',
                            'icon' =>
                                'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                            'label' => 'Gallery',
                        ],
                        [
                            'route' => 'admin.faqs.index',
                            'icon' =>
                                'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                            'label' => 'FAQs',
                        ],
                        [
                            'route' => 'admin.testimonials.index',
                            'icon' =>
                                'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
                            'label' => 'Testimonials',
                        ],
                        ['route' => 'admin.menus.index', 'icon' => 'M4 6h16M4 12h16M4 18h7', 'label' => 'Menus'],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-white/55
                  hover:text-white hover:bg-white/8 transition-all group
                  {{ request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route'])) ? 'nav-link-active' : '' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-white/40 group-hover:text-white/80 transition-colors"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach

                {{-- Divider --}}
                <div class="my-3 border-t border-white/10"></div>

                {{-- Inbox --}}
                <a href="{{ route('admin.contacts.index') }}"
                    class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-white/55 hover:text-white hover:bg-white/8 transition-all
                {{ request()->routeIs('admin.contacts.*') ? 'nav-link-active' : '' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Messages
                    </span>
                    @php $unread = \App\Models\Contact::unread()->count(); @endphp
                    @if ($unread > 0)
                        <span
                            class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-gold text-navy">{{ $unread }}</span>
                    @endif
                </a>

                <a href="{{ route('admin.admissions.index') }}"
                    class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-white/55 hover:text-white hover:bg-white/8 transition-all
                {{ request()->routeIs('admin.admissions.*') ? 'nav-link-active' : '' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        Admissions
                    </span>
                    @php $pending = \App\Models\Admission::pending()->count(); @endphp
                    @if ($pending > 0)
                        <span
                            class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-gold text-navy">{{ $pending }}</span>
                    @endif
                </a>
            </nav>

            {{-- User --}}
            <div class="p-3 border-t border-white/10">
                <div class="flex items-center gap-3 px-2 py-2 rounded-lg hover:bg-white/5 transition-all">
                    <div
                        class="w-8 h-8 rounded-full bg-gold/20 border border-gold/30 flex items-center justify-center text-xs font-bold text-gold-light flex-shrink-0">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 2)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-xs font-medium truncate">{{ auth()->user()?->name }}</p>
                        <p class="text-white/35 text-[10px] truncate">{{ ucfirst(auth()->user()?->role) }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" title="Logout"
                            class="text-white/30 hover:text-white/70 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="1.8">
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
            <header
                class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 flex-shrink-0 sticky top-0 z-30">
                <div>
                    <h1 class="text-[15px] font-semibold text-gray-900">@yield('heading', 'Dashboard')</h1>
                    <p class="text-xs text-gray-400 mt-0.5">@yield('subheading', '')</p>
                </div>
                <div class="flex items-center gap-4">
                    {{-- Build site URL from tenant subdomain — no route() needed --}}
                    @php
                        // Build site URL from current request — works with both Herd and artisan serve
                        $host = request()->getHost(); // e.g. adityaschool.yoursaas.test
                        $scheme = request()->getScheme(); // http or https
                        $siteUrl = $scheme . '://' . $host;
                    @endphp
                    <a href="{{ $siteUrl }}" target="_blank"
                        class="flex items-center gap-1.5 text-xs text-gray-500 hover:text-navy transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                        View site
                    </a>
                    @yield('actions')
                </div>
            </header>

            {{-- Flash messages --}}
            @if (session('success'))
                <div
                    class="mx-8 mt-4 px-4 py-3 bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg flex items-center gap-2">
                    <svg class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd" />
                    </svg>
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mx-8 mt-4 px-4 py-3 bg-red-50 border border-red-200 text-red-800 text-sm rounded-lg">
                    {{ session('error') }}</div>
            @endif

            {{-- Page content --}}
            <main class="flex-1 p-8">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
