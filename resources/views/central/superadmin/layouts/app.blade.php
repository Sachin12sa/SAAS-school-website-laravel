<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SchoolSaaS Super Admin</title>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Syne:wght@500;600;700&family=DM+Sans:wght@300;400;500&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sa: {
                            bg: '#0a0a0f',
                            bg2: '#111118',
                            bg3: '#16161f',
                            border: 'rgba(255,255,255,0.07)',
                            border2: 'rgba(255,255,255,0.12)',
                            teal: '#00d4a0',
                            amber: '#f5a623',
                            red: '#ff4d4d',
                            text: '#e8e8f0',
                            muted: '#6b6b80',
                            faint: '#2a2a38',
                        }
                    },
                    fontFamily: {
                        sans: ['"DM Sans"', 'sans-serif'],
                        head: ['"Syne"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
            background: #0a0a0f;
            color: #e8e8f0;
        }

        .nav-active {
            background: rgba(0, 212, 160, 0.12) !important;
            color: #00d4a0 !important;
        }

        .nav-active svg {
            color: #00d4a0 !important;
        }

        ::-webkit-scrollbar {
            width: 4px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, .1);
            border-radius: 2px;
        }
    </style>
    @stack('styles')
</head>

<body class="flex h-screen overflow-hidden">

    {{-- ── SIDEBAR ───────────────────────────────────────────────────── --}}
    <aside class="w-56 flex-shrink-0 flex flex-col"
        style="background:#111118;border-right:1px solid rgba(255,255,255,.07)">

        {{-- Logo --}}
        <div class="flex items-center gap-3 px-5 h-14 flex-shrink-0"
            style="border-bottom:1px solid rgba(255,255,255,.07)">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center text-sa-bg font-head font-bold text-sm"
                style="background:#00d4a0">S</div>
            <div>
                <p class="text-sa-text font-head font-semibold text-sm leading-tight">SchoolSaaS</p>
                <p class="font-mono text-sa-muted" style="font-size:10px">super_admin</p>
            </div>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-0.5">
            @php
                $nav = [
                    'Platform' => [
                        [
                            'route' => 'superadmin.dashboard',
                            'label' => 'Dashboard',
                            'icon' =>
                                'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                        ],
                        [
                            'route' => 'superadmin.schools.index',
                            'label' => 'All schools',
                            'icon' =>
                                'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                        ],
                        [
                            'route' => 'superadmin.plans.index',
                            'label' => 'Plans',
                            'icon' =>
                                'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                        ],
                    ],
                    'Management' => [
                        [
                            'route' => 'superadmin.admins.index',
                            'label' => 'Admin users',
                            'icon' =>
                                'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                        ],
                        [
                            'route' => 'superadmin.schools.create',
                            'label' => '+ New school',
                            'icon' => 'M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                    ],
                ];
            @endphp

            @foreach ($nav as $section => $items)
                <p class="px-3 pt-4 pb-1 font-mono text-sa-muted"
                    style="font-size:9px;text-transform:uppercase;letter-spacing:.1em;color:#6b6b80">{{ $section }}
                </p>
                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all
                  {{ request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route'])) ? 'nav-active' : '' }}"
                        style="{{ request()->routeIs($item['route']) ? '' : 'color:#6b6b80' }}"
                        onmouseover="if(!this.classList.contains('nav-active'))this.style.background='rgba(255,255,255,.04)',this.style.color='#e8e8f0'"
                        onmouseout="if(!this.classList.contains('nav-active'))this.style.background='',this.style.color='#6b6b80'">
                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            @endforeach
        </nav>

        {{-- User --}}
        <div class="px-3 pb-3" style="border-top:1px solid rgba(255,255,255,.07);padding-top:12px">
            <div class="flex items-center gap-2.5 px-2 py-2 rounded-lg" style="background:rgba(255,255,255,.03)">
                <div class="w-7 h-7 rounded-full flex items-center justify-center font-mono font-bold flex-shrink-0"
                    style="background:rgba(0,212,160,.12);border:1px solid rgba(0,212,160,.25);color:#00d4a0;font-size:10px">
                    {{ strtoupper(substr(auth('admin')->user()?->name ?? 'SA', 0, 2)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-medium truncate" style="color:#e8e8f0">{{ auth('admin')->user()?->name }}</p>
                    <p class="font-mono truncate" style="font-size:9px;color:#6b6b80">{{ auth('admin')->user()?->role }}
                    </p>
                </div>
                <form method="POST" action="{{ route('superadmin.logout') }}">
                    @csrf
                    <button type="submit" title="Logout" style="color:#6b6b80" onmouseover="this.style.color='#e8e8f0'"
                        onmouseout="this.style.color='#6b6b80'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ── MAIN ────────────────────────────────────────────────────── --}}
    <div class="flex-1 flex flex-col min-h-screen overflow-hidden">

        {{-- Topbar --}}
        <header class="h-14 flex items-center justify-between px-7 flex-shrink-0 sticky top-0 z-20"
            style="background:#111118;border-bottom:1px solid rgba(255,255,255,.07)">
            <div>
                <h1 class="font-head text-sm font-semibold" style="color:#e8e8f0">@yield('heading', 'Dashboard')</h1>
                <p class="font-mono mt-0.5" style="font-size:10px;color:#6b6b80">@yield('subheading', 'yoursaas.com platform control')</p>
            </div>
            <div class="flex items-center gap-3">
                @yield('actions')
                <a href="{{ url('/') }}" target="_blank"
                    class="font-mono flex items-center gap-1.5 transition-colors" style="font-size:10px;color:#6b6b80"
                    onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                    view site
                </a>
            </div>
        </header>

        {{-- Flash --}}
        @if (session('success'))
            <div class="mx-7 mt-4 px-4 py-2.5 rounded-lg text-xs font-medium flex items-center gap-2"
                style="background:rgba(0,212,160,.1);border:1px solid rgba(0,212,160,.2);color:#00d4a0">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd" />
                </svg>
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mx-7 mt-4 px-4 py-2.5 rounded-lg text-xs font-medium"
                style="background:rgba(255,77,77,.1);border:1px solid rgba(255,77,77,.2);color:#ff4d4d">
                {{ session('error') }}
            </div>
        @endif

        {{-- Content --}}
        <main class="flex-1 overflow-y-auto p-7">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>

</html>
