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
                    ],
                    'School Subscription' => [
                        [
                            'route' => 'superadmin.subscriptions.index',
                            'label' => 'Subscriptions',
                            'icon' =>
                                'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                        ],
                        [
                            'route' => 'superadmin.subscriptions.transactions',
                            'label' => 'Pending Requests',
                            'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                        [
                            'route' => 'superadmin.custom-domains.index',
                            'label' => 'Custom Domains',
                            'icon' =>
                                'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                        [
                            'route' => 'superadmin.plans.index',
                            'label' => 'Plans',
                            'icon' =>
                                'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                        ],
                        [
                            'route' => 'superadmin.settings.index',
                            'label' => 'Settings',
                            'icon' =>
                                'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                        ],
                    ],
                    'Management' => [
                        [
                            'route' => 'superadmin.schools.index',
                            'label' => 'All Schools',
                            'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
                        ],
                        [
                            'route' => 'superadmin.admins.index',
                            'label' => 'Admin Users',
                            'icon' =>
                                'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                        ],
                        [
                            'route' => 'superadmin.schools.create',
                            'label' => '+ New School',
                            'icon' => 'M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                    ],
                    'System' => [
                        [
                            'route' => 'superadmin.broadcasts.index',
                            'label' => 'Broadcasts',
                            'icon' =>
                                'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z',
                        ],
                        [
                            'route' => 'superadmin.health',
                            'label' => 'System Health',
                            'icon' =>
                                'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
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

            {{-- ── School Access / Impersonation ───────────────────── --}}
            <div class="px-2 mt-3 mb-1">
                <p class="px-1 pb-1.5 font-mono" style="font-size:9px;text-transform:uppercase;letter-spacing:.1em;color:#6b6b80">School Access</p>

                {{-- Only active schools — suspended schools are excluded --}}
                @php
                    $saSchools = \App\Models\Tenant::select('id','name','subdomain')
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->get();
                @endphp

                {{-- ── Searchable school picker ── --}}
                <div style="position:relative" id="sa-picker-wrap">

                    {{-- Search input --}}
                    <div style="position:relative">
                        <svg style="position:absolute;left:8px;top:50%;transform:translateY(-50%);width:10px;height:10px;color:#6b6b80;pointer-events:none;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                        </svg>
                        <input type="text" id="sa-search" autocomplete="off"
                            placeholder="Search active schools…"
                            onfocus="saOpenDropdown()"
                            oninput="saFilterSchools(this.value)"
                            onkeydown="saSearchKey(event)"
                            style="width:100%;background:#16161f;border:1px solid rgba(255,255,255,.1);border-radius:6px;padding:5px 8px 5px 24px;font-size:10px;color:#e8e8f0;outline:none;font-family:'DM Sans',sans-serif;box-sizing:border-box;">
                    </div>

                    {{-- Selected school display (shown after pick) --}}
                    <div id="sa-selected-display" style="display:none;margin-top:4px;padding:5px 8px;background:rgba(0,212,160,.06);border:1px solid rgba(0,212,160,.2);border-radius:6px;display:none;align-items:center;justify-content:space-between;gap:6px">
                        <span id="sa-selected-name" style="font-size:10px;color:#00d4a0;font-weight:600;font-family:'DM Sans',sans-serif;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"></span>
                        <button type="button" onclick="saClearPick()" style="background:none;border:none;color:#6b6b80;cursor:pointer;padding:0;font-size:11px;flex-shrink:0;line-height:1" title="Clear selection">✕</button>
                    </div>

                    {{-- Dropdown list --}}
                    <div id="sa-dropdown" style="display:none;position:absolute;top:calc(100% + 3px);left:0;right:0;background:#16161f;border:1px solid rgba(255,255,255,.12);border-radius:6px;max-height:180px;overflow-y:auto;z-index:999;box-shadow:0 8px 24px rgba(0,0,0,.5)">
                        @foreach($saSchools as $st)
                        <div class="sa-option" data-id="{{ $st->id }}" data-name="{{ $st->name }}"
                            onclick="saPickSchool('{{ $st->id }}', '{{ addslashes($st->name) }}')"
                            style="padding:7px 10px;font-size:10px;color:#e8e8f0;cursor:pointer;font-family:'DM Sans',sans-serif;border-bottom:1px solid rgba(255,255,255,.04);transition:background .1s"
                            onmouseover="this.style.background='rgba(0,212,160,.08)';this.style.color='#00d4a0'"
                            onmouseout="this.style.background='';this.style.color='#e8e8f0'">
                            <span style="display:block;font-weight:500">{{ $st->name }}</span>
                            <span style="font-size:9px;color:#6b6b80;font-family:'JetBrains Mono',monospace">{{ $st->subdomain }}</span>
                        </div>
                        @endforeach
                        <div id="sa-no-results" style="display:none;padding:10px;font-size:10px;color:#6b6b80;text-align:center;font-family:'DM Sans',sans-serif">
                            No active schools match
                        </div>
                    </div>
                </div>

                {{-- Hidden school id used by the form --}}
                <input type="hidden" id="sa-school-picker" value="">

                {{-- Reason + button — shown only when a school is picked --}}
                <div id="sa-launch-btn" style="display:none;margin-top:8px">
                    <textarea id="sa-reason" placeholder="Why are you entering? (required, min 10 chars)" rows="2"
                        oninput="saCheckReason()"
                        style="width:100%;background:#16161f;border:1px solid rgba(255,255,255,.1);border-radius:6px;padding:6px 8px;font-size:10px;color:#e8e8f0;outline:none;resize:none;font-family:'DM Sans',sans-serif;line-height:1.4;box-sizing:border-box;"></textarea>
                    <p style="font-size:9px;color:#6b6b80;margin:2px 0 5px;font-family:'JetBrains Mono',monospace">
                        e.g. "Troubleshooting fee report for principal"
                    </p>

                    <button type="button" id="sa-imp-btn" onclick="saImpersonate()" disabled
                        style="width:100%;padding:6px 10px;border-radius:6px;font-size:10px;font-weight:600;cursor:not-allowed;background:rgba(245,166,35,.06);border:1px solid rgba(245,166,35,.15);color:rgba(245,166,35,.4);font-family:'DM Sans',sans-serif;transition:all .15s">
                        <span style="display:flex;align-items:center;justify-content:center;gap:5px">
                            <svg style="width:11px;height:11px" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            Enter School
                        </span>
                    </button>
                    <p style="font-size:9px;color:#6b6b80;text-align:center;margin-top:3px;font-family:'JetBrains Mono',monospace">Session is logged &amp; auditable</p>
                </div>
            </div>

            {{-- Audit Log link --}}
            <a href="{{ route('superadmin.impersonation-logs') }}"
                class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all mt-1 mx-2
                {{ request()->routeIs('superadmin.impersonation-logs') ? 'nav-active' : '' }}"
                style="{{ request()->routeIs('superadmin.impersonation-logs') ? '' : 'color:#6b6b80' }}"
                onmouseover="if(!this.classList.contains('nav-active'))this.style.background='rgba(255,255,255,.04)',this.style.color='#e8e8f0'"
                onmouseout="if(!this.classList.contains('nav-active'))this.style.background='',this.style.color='#6b6b80'">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                Audit Log
            </a>

            {{-- Support Requests link (with live pending badge) --}}
            @php $__pendingCount = \App\Models\ImpersonationRequest::pending()->count(); @endphp
            <a href="{{ route('superadmin.support-requests') }}"
                class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all mt-1 mx-2
                {{ request()->routeIs('superadmin.support-requests') ? 'nav-active' : '' }}"
                style="{{ request()->routeIs('superadmin.support-requests') ? '' : 'color:#6b6b80' }}"
                onmouseover="if(!this.classList.contains('nav-active'))this.style.background='rgba(255,255,255,.04)',this.style.color='#e8e8f0'"
                onmouseout="if(!this.classList.contains('nav-active'))this.style.background='',this.style.color='#6b6b80'">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                Support Requests
                @if($__pendingCount > 0)
                <span class="ml-auto font-mono font-bold flex-shrink-0"
                    style="font-size:9px;padding:1px 6px;border-radius:20px;background:rgba(245,166,35,.2);color:#f5a623;border:1px solid rgba(245,166,35,.35);animation:pulse 2s infinite">
                    {{ $__pendingCount }}
                </span>
                @endif
            </a>

            {{-- Hidden impersonation form (reason injected by JS) --}}
            <form id="sa-imp-form" method="POST" action="" style="display:none">
                @csrf
                <input type="hidden" id="sa-reason-input" name="reason">
            </form>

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
<script>
/* ── Super Admin — Searchable School Picker & Impersonation ── */

// Open the dropdown
function saOpenDropdown() {
    document.getElementById('sa-dropdown').style.display = 'block';
    saFilterSchools(document.getElementById('sa-search').value);
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const wrap = document.getElementById('sa-picker-wrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('sa-dropdown').style.display = 'none';
    }
});

// Filter the option list as the user types
function saFilterSchools(query) {
    const q = query.toLowerCase().trim();
    const opts = document.querySelectorAll('.sa-option');
    let visible = 0;
    opts.forEach(function(opt) {
        const name = (opt.dataset.name || '').toLowerCase();
        const matches = !q || name.includes(q);
        opt.style.display = matches ? 'block' : 'none';
        if (matches) visible++;
    });
    document.getElementById('sa-no-results').style.display = visible === 0 ? 'block' : 'none';
    document.getElementById('sa-dropdown').style.display = 'block';
}

// Keyboard nav: Escape closes, Enter picks first visible
function saSearchKey(e) {
    if (e.key === 'Escape') {
        document.getElementById('sa-dropdown').style.display = 'none';
    }
    if (e.key === 'Enter') {
        const first = document.querySelector('.sa-option[style*="block"], .sa-option:not([style*="none"])');
        if (first && first.style.display !== 'none') first.click();
    }
}

// Called when user clicks a school in the dropdown
function saPickSchool(id, name) {
    // Store the id in the hidden input (used by saImpersonate)
    document.getElementById('sa-school-picker').value = id;

    // Show selected display, hide search input
    document.getElementById('sa-search').value = '';
    document.getElementById('sa-search').style.display = 'none';
    const disp = document.getElementById('sa-selected-display');
    disp.style.display = 'flex';
    document.getElementById('sa-selected-name').textContent = name;

    // Close dropdown
    document.getElementById('sa-dropdown').style.display = 'none';

    // Show reason + button panel
    const wrap = document.getElementById('sa-launch-btn');
    if (wrap) wrap.style.display = 'block';

    // Reset reason & button
    const ta  = document.getElementById('sa-reason');
    const btn = document.getElementById('sa-imp-btn');
    if (ta)  ta.value = '';
    if (btn) saSetBtnState(btn, false);
    if (ta)  ta.focus();
}

// Clear the selection and go back to search
function saClearPick() {
    document.getElementById('sa-school-picker').value = '';
    document.getElementById('sa-selected-display').style.display = 'none';
    document.getElementById('sa-search').style.display = 'block';
    document.getElementById('sa-search').value = '';
    document.getElementById('sa-search').focus();
    document.getElementById('sa-launch-btn').style.display = 'none';
    // Reset all options to visible
    document.querySelectorAll('.sa-option').forEach(o => o.style.display = 'block');
    document.getElementById('sa-no-results').style.display = 'none';
}

// Check reason length and toggle button
function saCheckReason() {
    const ta  = document.getElementById('sa-reason');
    const btn = document.getElementById('sa-imp-btn');
    if (!ta || !btn) return;
    saSetBtnState(btn, ta.value.trim().length >= 10);
}

function saSetBtnState(btn, enabled) {
    btn.disabled = !enabled;
    if (enabled) {
        btn.style.cursor      = 'pointer';
        btn.style.background  = 'rgba(245,166,35,.14)';
        btn.style.borderColor = 'rgba(245,166,35,.4)';
        btn.style.color       = '#f5a623';
    } else {
        btn.style.cursor      = 'not-allowed';
        btn.style.background  = 'rgba(245,166,35,.06)';
        btn.style.borderColor = 'rgba(245,166,35,.15)';
        btn.style.color       = 'rgba(245,166,35,.4)';
    }
}

// Submit the impersonation form
function saImpersonate() {
    const schoolId = document.getElementById('sa-school-picker')?.value;
    const reason   = document.getElementById('sa-reason')?.value?.trim();
    if (!schoolId || !reason || reason.length < 10) return;

    document.getElementById('sa-reason-input').value = reason;

    const form = document.getElementById('sa-imp-form');
    form.action = '/superadmin/schools/' + schoolId + '/impersonate';
    form.submit();
}
</script>
</body>

</html>
