{{-- ============================================================
     HEADER & SIDEBAR — Shikshara School Management System
     Glassmorphism Design System v2
     ============================================================ --}}

@php
    $__u = Auth::user();
    $__type = $__u->user_type ?? 1;

    $__roleLabel = match ($__type) {
        1 => 'Administrator',
        2 => 'Employee',
        3 => 'Student',
        4 => 'Parent',
        5 => 'Accountant',
        6 => 'Librarian',
        default => 'User',
    };

    $__designationName = null;
    $__departmentName = null;
    $__permissionCount = null;

    if ($__type == 2) {
        $__designationName = $__u->designationModel()?->name ?: 'Employee';
        $__departmentName = $__u->department?->name ?: ($__u->department_id ? optional($__u->department()->first())->name : null);
        $__permissionCount = count($__u->effectivePermissions());
        $__roleLabel = $__designationName;
    }

    // Student class & section — shown under the name in the sidebar/profile.
    $__className = null;
    $__sectionName = null;
    if ($__type == 3) {
        $__className = $__u->myClass?->name;
        $__sectionName = $__u->section?->name;
    }

    $__roleShort = match ($__type) {
        1 => 'Admin',
        2 => $__designationName ?: 'Employee',
        3 => 'Student',
        4 => 'Parent',
        5 => 'Accountant',
        6 => 'Librarian',
        default => 'User',
    };
    $__roleColor = match ($__type) {
        1 => '#ef4444',
        2 => '#22c55e',
        3 => '#f59e0b',
        4 => '#06b6d4',
        5 => '#0d9488',
        6 => '#7c3aed',
        default => '#6b7280',
    };
    $__roleBg = match ($__type) {
        1 => 'rgba(239,68,68,.18)',
        2 => 'rgba(34,197,94,.18)',
        3 => 'rgba(245,158,11,.18)',
        4 => 'rgba(6,182,212,.18)',
        5 => 'rgba(13,148,136,.18)',
        6 => 'rgba(124,58,237,.18)',
        default => 'rgba(107,114,128,.18)',
    };
    $__prefix = match ($__type) {
        1 => 'admin',
        2 => 'admin', // employees share admin portal, gated by AccessRole permissions
        3 => 'student',
        4 => 'parent',
        default => 'admin',
    };
    $__dashboardUrl = $__prefix . '/dashboard';

    $__bsToday = \App\Helpers\NepaliCalendar::today();
    $__dayEn = \Carbon\Carbon::now()->format('l');

    $__workspaceKey = 'school';
    foreach (config('workspaces', []) as $__key => $__workspace) {
        foreach ($__workspace['match'] ?? [] as $__pattern) {
            if (request()->is($__pattern)) {
                $__workspaceKey = $__key;
                break 2;
            }
        }
    }

    $__hexToRgb = static function (string $hex): string {
        $hex = ltrim($hex, '#');
        if (! preg_match('/^[0-9A-Fa-f]{6}$/', $hex)) {
            return '24, 95, 165';
        }

        return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
    };

    $__adminTheme = [
        'light_primary' => \App\Models\PlatformSetting::get('admin_theme_light_primary', '#185FA5'),
        'light_accent' => \App\Models\PlatformSetting::get('admin_theme_light_accent', '#534AB7'),
        'light_success' => \App\Models\PlatformSetting::get('admin_theme_light_success', '#1D9E75'),
        'light_sidebar' => \App\Models\PlatformSetting::get('admin_theme_light_sidebar', '#0C447C'),
        'light_bg' => \App\Models\PlatformSetting::get('admin_theme_light_bg', '#F1EFE8'),
        'dark_primary' => \App\Models\PlatformSetting::get('admin_theme_dark_primary', '#185FA5'),
        'dark_accent' => \App\Models\PlatformSetting::get('admin_theme_dark_accent', '#534AB7'),
        'dark_success' => \App\Models\PlatformSetting::get('admin_theme_dark_success', '#1D9E75'),
        'dark_sidebar' => \App\Models\PlatformSetting::get('admin_theme_dark_sidebar', '#1D1D1B'),
        'dark_bg' => \App\Models\PlatformSetting::get('admin_theme_dark_bg', '#1D1D1B'),
    ];
@endphp

{{-- ════════════════════════════════════════════════════════════════════
     DARK MODE SCRIPT — must run before first paint to avoid flash
     ════════════════════════════════════════════════════════════════════ --}}
<script>
    (function() {
        var saved = localStorage.getItem('vs_theme');
        var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (saved === 'dark' || (!saved && prefersDark)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();
</script>

<style>
    /* ═══════════════════════════════════════════════════
       0. CSS CUSTOM PROPERTIES
       ═══════════════════════════════════════════════════ */
    :root {
        --glass-light: rgba(255, 255, 255, 0.15);
        --glass-medium: rgba(255, 255, 255, 0.25);
        --glass-border: rgba(255, 255, 255, 0.18);
        --admin-primary: {{ $__adminTheme['light_primary'] }};
        --admin-accent: {{ $__adminTheme['light_accent'] }};
        --admin-success: {{ $__adminTheme['light_success'] }};
        --admin-sidebar: {{ $__adminTheme['light_sidebar'] }};
        --admin-bg: {{ $__adminTheme['light_bg'] }};
        --admin-primary-rgb: {{ $__hexToRgb($__adminTheme['light_primary']) }};
        --admin-accent-rgb: {{ $__hexToRgb($__adminTheme['light_accent']) }};
        --admin-success-rgb: {{ $__hexToRgb($__adminTheme['light_success']) }};
        --admin-sidebar-rgb: {{ $__hexToRgb($__adminTheme['light_sidebar']) }};
        --sidebar-bg: rgba(var(--admin-sidebar-rgb), 0.88);
        --sidebar-width: 265px;
        --navbar-height: 60px;
        --brand-indigo: var(--admin-primary);
        --brand-teal: var(--admin-success);
        --brand-cyan: var(--admin-accent);
    }

    html.dark {
        --admin-primary: {{ $__adminTheme['dark_primary'] }};
        --admin-accent: {{ $__adminTheme['dark_accent'] }};
        --admin-success: {{ $__adminTheme['dark_success'] }};
        --admin-sidebar: {{ $__adminTheme['dark_sidebar'] }};
        --admin-primary-rgb: {{ $__hexToRgb($__adminTheme['dark_primary']) }};
        --admin-accent-rgb: {{ $__hexToRgb($__adminTheme['dark_accent']) }};
        --admin-success-rgb: {{ $__hexToRgb($__adminTheme['dark_success']) }};
        --admin-sidebar-rgb: {{ $__hexToRgb($__adminTheme['dark_sidebar']) }};
        --admin-bg: {{ $__adminTheme['dark_bg'] }};
        --glass-light: rgba(0, 0, 0, 0.30);
        --glass-medium: rgba(0, 0, 0, 0.45);
        --glass-border: rgba(255, 255, 255, 0.08);
        --sidebar-bg: rgba(var(--admin-sidebar-rgb), 0.92);
    }

    /* ═══════════════════════════════════════════════════
       1. GLASSMORPHISM NAVBAR
       ═══════════════════════════════════════════════════ */
    .app-header {
        background: rgba(255, 255, 255, 0.75) !important;
        backdrop-filter: blur(20px) saturate(180%) !important;
        -webkit-backdrop-filter: blur(20px) saturate(180%) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.30) !important;
        box-shadow: 0 1px 0 rgba(0, 0, 0, .05), 0 4px 24px rgba(var(--admin-primary-rgb), .08) !important;
        height: var(--navbar-height);
        transition: background 0.3s ease, box-shadow 0.3s ease;
    }

    html.dark .app-header {
        background: rgba(6, 8, 30, 0.80) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07) !important;
        box-shadow: 0 1px 0 rgba(0, 0, 0, .20), 0 4px 24px rgba(0, 0, 0, .30) !important;
    }

    /* DateTime pill */
    .nav-datetime {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 5px 13px;
        background: rgba(55, 48, 163, .07);
        border: 1px solid rgba(55, 48, 163, .15);
        border-radius: 20px;
        font-size: .78rem;
        font-weight: 500;
        color: #374151;
        white-space: nowrap;
    }

    html.dark .nav-datetime {
        background: rgba(255, 255, 255, .06);
        border-color: rgba(255, 255, 255, .10);
        color: rgba(255, 255, 255, .75);
    }

    .nav-datetime .dot-sep {
        width: 3px;
        height: 3px;
        border-radius: 50%;
        background: #cbd5e1;
        flex-shrink: 0;
    }

    .global-search-wrap { position: relative; }
    .global-search-input {
        width: min(320px, 34vw);
        min-height: 38px;
        border-radius: 14px;
        border: 1px solid rgba(55, 48, 163, .15);
        background: rgba(255,255,255,.72);
        color: #172033;
        padding: 0 14px 0 38px;
        font-size: .82rem;
        box-shadow: 0 1px 0 rgba(255,255,255,.55), 0 8px 22px rgba(15,23,42,.06);
    }
    .global-search-wrap > i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#64748b; }
    .global-search-panel {
        position:absolute; top:46px; right:0; width:min(430px, calc(100vw - 24px)); z-index:1055;
        display:none; border-radius:18px; overflow:hidden; border:1px solid rgba(15,23,42,.10);
        background:rgba(255,255,255,.94); box-shadow:0 18px 48px rgba(15,23,42,.18); backdrop-filter:blur(20px);
    }
    .global-search-panel.show { display:block; }
    .global-search-group { padding:10px 0; border-bottom:1px solid rgba(15,23,42,.08); }
    .global-search-group:last-child { border-bottom:0; }
    .global-search-label { padding:0 14px 7px; color:#64748b; font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
    .global-search-item { display:flex; gap:10px; align-items:flex-start; padding:9px 14px; color:#172033; text-decoration:none; }
    .global-search-item:hover { background:rgba(13,148,136,.08); color:#0f172a; }
    .global-search-item i { width:18px; color:#0d9488; margin-top:2px; }
    .global-search-item strong { display:block; font-size:.86rem; }
    .global-search-item span { display:block; color:#64748b; font-size:.75rem; }
    .global-search-empty { padding:16px; color:#64748b; font-size:.82rem; }
    html.dark .global-search-input { background:rgba(255,255,255,.06); border-color:rgba(255,255,255,.12); color:#fff; box-shadow:none; }
    html.dark .global-search-panel { background:rgba(15,23,42,.96); border-color:rgba(255,255,255,.12); }
    html.dark .global-search-group { border-bottom-color:rgba(255,255,255,.08); }
    html.dark .global-search-item { color:rgba(255,255,255,.88); }
    html.dark .global-search-item:hover { background:rgba(255,255,255,.08); color:#fff; }
    html.dark .global-search-item span, html.dark .global-search-label, html.dark .global-search-empty { color:rgba(226,232,240,.62); }
    @media(max-width:900px){ .global-search-input{width:180px;} }
    @media(max-width:767px){ .global-search-wrap{display:none;} }

    /* Icon buttons */
    .nav-icon-btn {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(15, 23, 42, .04);
        color: #475569;
        border: 1px solid rgba(15, 23, 42, .06);
        transition: background .18s, color .18s, border-color .18s, transform .12s, box-shadow .18s;
        position: relative;
        cursor: pointer;
    }

    .nav-icon-btn:hover {
        background: rgba(55, 48, 163, .12);
        color: #3730a3;
        border-color: rgba(55, 48, 163, .22);
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(55, 48, 163, .16);
    }

    .nav-icon-btn:active { transform: translateY(0); }

    html.dark .nav-icon-btn {
        background: rgba(255, 255, 255, .05);
        border-color: rgba(255, 255, 255, .08);
        color: rgba(255, 255, 255, .70);
    }

    html.dark .nav-icon-btn:hover {
        background: rgba(6, 182, 212, .16);
        border-color: rgba(6, 182, 212, .30);
        color: #fff;
        box-shadow: 0 6px 16px rgba(6, 182, 212, .18);
    }

    /* Dark Mode Toggle special */
    #darkModeBtn {
        background: rgba(55, 48, 163, .08);
        border: 1px solid rgba(55, 48, 163, .15);
    }

    #darkModeBtn:hover {
        background: rgba(55, 48, 163, .18);
    }

    html.dark #darkModeBtn {
        background: rgba(6, 182, 212, .12);
        border-color: rgba(6, 182, 212, .20);
    }

    html.dark #darkModeBtn:hover {
        background: rgba(6, 182, 212, .22);
    }

    /* Badge */
    .nav-badge {
        position: absolute;
        top: 2px;
        right: 2px;
        min-width: 16px;
        height: 16px;
        border-radius: 8px;
        font-size: .6rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid transparent;
        line-height: 1;
        padding: 0 3px;
    }

    html.dark .nav-badge {
        border-color: #0a0e2a;
    }

    /* Dropdown panel */
    .nav-dropdown-panel {
        border: 1px solid rgba(255, 255, 255, .25) !important;
        border-radius: 16px !important;
        box-shadow: 0 16px 48px rgba(0, 0, 0, .18), 0 2px 8px rgba(0, 0, 0, .08) !important;
        background: rgba(255, 255, 255, .85) !important;
        backdrop-filter: blur(24px) !important;
        -webkit-backdrop-filter: blur(24px) !important;
        overflow: hidden;
        padding: 0 !important;
        animation: panelIn .18s cubic-bezier(.16, 1, .3, 1);
    }

    html.dark .nav-dropdown-panel {
        background: rgba(12, 15, 40, .90) !important;
        border-color: rgba(255, 255, 255, .10) !important;
        box-shadow: 0 16px 48px rgba(0, 0, 0, .55) !important;
    }

    @keyframes panelIn {
        from {
            opacity: 0;
            transform: translateY(8px) scale(.97);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .nav-panel-header {
        padding: 12px 16px;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        border-bottom: 1px solid rgba(0, 0, 0, .06);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    html.dark .nav-panel-header {
        border-bottom-color: rgba(255, 255, 255, .07);
    }

    .drop-view-all {
        display: block;
        text-align: center;
        padding: 10px 16px;
        font-size: .73rem;
        font-weight: 600;
        border-top: 1px solid rgba(0, 0, 0, .06);
        text-decoration: none;
        transition: background .12s;
    }

    html.dark .drop-view-all {
        border-top-color: rgba(255, 255, 255, .07);
        color: #22d3ee !important;
    }

    .drop-view-all:hover {
        background: rgba(0, 0, 0, .04);
    }

    html.dark .drop-view-all:hover {
        background: rgba(255, 255, 255, .05);
    }

    /* Profile trigger */
    .profile-dropdown-header {
        padding: 16px;
        background: linear-gradient(135deg, #3730a3 0%, #0d9488 100%);
        position: relative;
        overflow: hidden;
    }

    .profile-dropdown-header::before {
        content: '';
        position: absolute;
        top: -20px;
        right: -20px;
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .08);
    }

    .profile-avatar-ring {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        border: 2px solid rgba(255, 255, 255, .25);
        object-fit: cover;
        flex-shrink: 0;
    }

    .profile-menu-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 14px;
        font-size: .82rem;
        color: #374151;
        text-decoration: none;
        transition: background .12s;
    }

    html.dark .profile-menu-item {
        color: rgba(255, 255, 255, .80);
    }

    .profile-menu-item:hover {
        background: rgba(55, 48, 163, .06);
        color: #3730a3;
    }

    html.dark .profile-menu-item:hover {
        background: rgba(255, 255, 255, .07);
        color: #fff;
    }

    .profile-menu-item .pm-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .84rem;
        flex-shrink: 0;
    }

    .profile-trigger {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 8px 4px 4px;
        border-radius: 30px;
        border: 1px solid rgba(55, 48, 163, .15);
        background: rgba(55, 48, 163, .05);
        cursor: pointer;
        transition: background .15s, box-shadow .15s;
        text-decoration: none;
    }

    .profile-trigger:hover {
        background: rgba(55, 48, 163, .10);
        box-shadow: 0 2px 10px rgba(55, 48, 163, .15);
    }

    html.dark .profile-trigger {
        border-color: rgba(255, 255, 255, .12);
        background: rgba(255, 255, 255, .06);
    }

    html.dark .profile-trigger:hover {
        background: rgba(255, 255, 255, .12);
    }

    .profile-trigger img {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        object-fit: cover;
    }

    /* Dropdown scroll */
    .nav-dropdown-scroll {
        max-height: 340px;
        overflow-y: auto;
    }

    .nav-dropdown-scroll::-webkit-scrollbar {
        width: 4px;
    }

    .nav-dropdown-scroll::-webkit-scrollbar-thumb {
        background: #d1d9e0;
        border-radius: 4px;
    }

    html.dark .nav-dropdown-scroll::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, .15);
    }

    .school-notification-list {
        padding: 6px;
    }

    .school-notification-card {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 10px;
        border-radius: 10px;
        color: #1f2937;
        text-decoration: none;
        transition: background .14s ease, border-color .14s ease;
        border: 1px solid transparent;
    }

    .school-notification-card:hover {
        background: rgba(13, 148, 136, .08);
        border-color: rgba(13, 148, 136, .12);
        color: #111827;
    }

    html.dark .school-notification-card {
        color: rgba(255, 255, 255, .82);
    }

    html.dark .school-notification-card:hover {
        background: rgba(255, 255, 255, .07);
        border-color: rgba(255, 255, 255, .08);
        color: #fff;
    }

    .school-notification-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        background: rgba(14, 165, 233, .12);
        color: #0284c7;
        font-size: .95rem;
    }

    .notif-tone-success .school-notification-icon {
        background: rgba(34, 197, 94, .13);
        color: #16a34a;
    }

    .notif-tone-warning .school-notification-icon {
        background: rgba(245, 158, 11, .16);
        color: #d97706;
    }

    .notif-tone-danger .school-notification-icon {
        background: rgba(239, 68, 68, .14);
        color: #dc2626;
    }

    .notif-tone-fee .school-notification-icon {
        background: rgba(13, 148, 136, .13);
        color: #0d9488;
    }

    .school-notification-body {
        min-width: 0;
        flex: 1;
        display: block;
    }

    .school-notification-title {
        display: block;
        font-size: .84rem;
        font-weight: 600;
        line-height: 1.2;
        color: inherit;
    }

    .school-notification-text {
        display: block;
        margin-top: 3px;
        font-size: .76rem;
        line-height: 1.35;
        color: #64748b;
    }

    html.dark .school-notification-text {
        color: rgba(255, 255, 255, .58);
    }

    .school-notification-time {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 5px;
        font-size: .68rem;
        color: #94a3b8;
    }

    .school-notification-dot {
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background: #0ea5e9;
        flex: 0 0 auto;
        margin-top: 6px;
    }

    .school-notification-card.is-read {
        opacity: .72;
    }

    .school-notification-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 28px 16px;
        color: #64748b;
        font-size: .82rem;
    }

    html.dark .school-notification-empty {
        color: rgba(255, 255, 255, .58);
    }

    .school-notification-empty-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(34, 197, 94, .12);
        color: #16a34a;
        font-size: 1rem;
    }

    /* Badge pulse */
    @keyframes badgePulse {

        0%,
        100% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, .4);
        }

        50% {
            box-shadow: 0 0 0 5px rgba(239, 68, 68, 0);
        }
    }

    .badge-pulse {
        animation: badgePulse 2s ease-in-out infinite;
    }

    /* Academic year pill */
    .academic-year-pill {
        background: rgba(255, 255, 255, .70) !important;
        border-color: rgba(55, 48, 163, .15) !important;
        backdrop-filter: blur(10px);
        transition: background .3s;
    }

    html.dark .academic-year-pill {
        background: rgba(255, 255, 255, .07) !important;
        border-color: rgba(255, 255, 255, .10) !important;
    }

    html.dark .academic-year-pill .text-secondary {
        color: rgba(255, 255, 255, .50) !important;
    }

    html.dark .academic-year-pill .text-dark {
        color: rgba(255, 255, 255, .90) !important;
    }

    /* ═══════════════════════════════════════════════════
       2. GLASSMORPHISM SIDEBAR
       ═══════════════════════════════════════════════════ */
    .app-sidebar {
        background: var(--sidebar-bg) !important;
        backdrop-filter: blur(24px) saturate(160%) !important;
        -webkit-backdrop-filter: blur(24px) saturate(160%) !important;
        border-right: 1px solid rgba(255, 255, 255, .07) !important;
        box-shadow: 4px 0 32px rgba(0, 0, 0, .25) !important;
    }

    /* Brand area */
    .sidebar-brand {
        position: relative;
        overflow: hidden;
        border-bottom: 1px solid rgba(255, 255, 255, .08);
    }

    .sidebar-brand::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(var(--admin-primary-rgb), .6) 0%, rgba(var(--admin-success-rgb), .4) 100%);
        opacity: .4;
    }

    .sidebar-brand .brand-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 18px !important;
        text-decoration: none;
        position: relative;
        z-index: 1;
    }

    .brand-bg {
        position: absolute;
        width: 140px;
        height: 140px;
        background: radial-gradient(circle, rgba(var(--admin-accent-rgb), .5), transparent 70%);
        top: -30px;
        left: -20px;
        filter: blur(28px);
        z-index: 0;
    }

    .logo-wrapper {
        background: rgba(255, 255, 255, .12);
        padding: 8px;
        border-radius: 13px;
        flex-shrink: 0;
        transition: transform .25s;
        border: 1px solid rgba(255, 255, 255, .15);
        box-shadow: 0 4px 12px rgba(0, 0, 0, .20), inset 0 1px 0 rgba(255, 255, 255, .15);
    }

    .logo-wrapper:hover {
        transform: scale(1.08) rotate(4deg);
    }

    .brand-image {
        width: 34px;
        height: 34px;
        object-fit: contain;
    }

    .sb-school-name {
        font-size: .9rem;
        font-weight: 700;
        color: #f0f6ff;
        letter-spacing: .01em;
        transition: color .2s;
        text-shadow: 0 1px 4px rgba(0, 0, 0, .3);
    }

    .sb-school-sub {
        font-size: .66rem;
        color: rgba(148, 215, 255, .7);
        margin-top: 1px;
        letter-spacing: .04em;
    }

    .brand-link:hover .sb-school-name {
        color: #7dd3fc;
    }

    /* User panel */
    .user-panel {
        margin: 10px 12px !important;
        padding: 11px 12px !important;
        border-radius: 13px !important;
        background: rgba(255, 255, 255, .07) !important;
        border: 1px solid rgba(255, 255, 255, .11) !important;
        border-bottom: 1px solid rgba(255, 255, 255, .11) !important;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(8px);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .08);
    }

    .user-bg {
        position: absolute;
        width: 120px;
        height: 120px;
        background: radial-gradient(circle, rgba(6, 182, 212, .25), transparent 70%);
        top: -40px;
        left: -20px;
        filter: blur(25px);
        z-index: 0;
    }

    .avatar-wrapper {
        z-index: 1;
        padding: 2px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .10);
        transition: transform .25s;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .25);
    }

    .avatar-wrapper:hover {
        transform: scale(1.07);
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        object-fit: cover;
        border-radius: 10px;
        display: block;
    }

    .online-dot {
        position: absolute;
        bottom: -1px;
        right: -1px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #22c55e;
        border: 2px solid #0a0e1a;
        box-shadow: 0 0 8px rgba(34, 197, 94, .6);
    }

    .user-name {
        font-size: .82rem !important;
        font-weight: 600;
        color: #e8f0fe !important;
        text-decoration: none;
        display: block;
        z-index: 1;
        transition: color .2s;
    }

    .user-panel:hover .user-name {
        color: #7dd3fc !important;
    }

    .user-role-badge {
        font-size: .66rem;
        padding: 2px 9px;
        border-radius: 20px;
        font-weight: 600;
        letter-spacing: .03em;
        display: inline-block;
        z-index: 1;
        border: 1px solid currentColor;
        opacity: .85;
    }

    .user-meta-line {
        margin-top: 5px;
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        position: relative;
        z-index: 1;
    }

    .user-meta-chip {
        max-width: 116px;
        padding: 2px 7px;
        border-radius: 999px;
        background: rgba(148, 163, 184, .12);
        border: 1px solid rgba(148, 163, 184, .16);
        color: rgba(226, 232, 240, .76);
        font-size: .6rem;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Nav section headers */
    .nav-header {
        font-size: .62rem !important;
        font-weight: 700 !important;
        letter-spacing: .12em !important;
        text-transform: uppercase !important;
        color: rgba(6, 182, 212, .60) !important;
        padding: 14px 20px 4px !important;
    }

    /* Nav links */
    .sidebar-menu .nav-link {
        padding: 8px 12px 8px 16px !important;
        border-radius: 10px !important;
        margin: 1px 8px !important;
        color: rgba(255, 255, 255, .75) !important;
        font-size: .83rem !important;
        font-weight: 500;
        display: flex;
        align-items: center;
        transition: background .15s, color .15s, transform .1s !important;
        position: relative;
    }

    .sidebar-menu .nav-link:hover {
        background: rgba(255, 255, 255, .09) !important;
        color: #fff !important;
        transform: translateX(3px);
    }

    .sidebar-menu .nav-link.active {
        background: linear-gradient(135deg, rgba(55, 48, 163, .45) 0%, rgba(13, 148, 136, .35) 100%) !important;
        color: #fff !important;
        font-weight: 600;
        box-shadow: 0 2px 12px rgba(55, 48, 163, .25), inset 0 1px 0 rgba(255, 255, 255, .08);
    }

    .sidebar-menu .nav-link.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 20%;
        height: 60%;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: linear-gradient(180deg, var(--brand-teal), var(--brand-cyan));
    }

    .nav-icon {
        width: 20px;
        text-align: center;
        font-size: .9rem !important;
        opacity: .8;
        margin-right: 9px !important;
        flex-shrink: 0;
    }

    .sidebar-menu .nav-link.active .nav-icon,
    .sidebar-menu .nav-link:hover .nav-icon {
        opacity: 1;
    }

    /* Treeview (submenu) */
    .nav-treeview {
        background: rgba(0, 0, 0, .22) !important;
        border-radius: 10px;
        margin: 2px 8px !important;
        padding: 4px 0 !important;
        border: 1px solid rgba(255, 255, 255, .05);
    }

    .nav-treeview .nav-link {
        margin: 0 4px !important;
        padding: 7px 12px 7px 34px !important;
        font-size: .79rem !important;
        color: rgba(255, 255, 255, .86) !important;
        border-radius: 7px !important;
    }

    .nav-treeview .nav-link .nav-icon {
        color: rgba(255, 255, 255, .7) !important;
    }

    .nav-treeview .nav-link::before {
        display: none !important;
    }

    .nav-treeview .nav-link:hover {
        color: #fff !important;
        background: rgba(255, 255, 255, .08) !important;
    }

    .nav-treeview .nav-link.active {
        color: #fff !important;
        background: rgba(13, 148, 136, .25) !important;
        box-shadow: none !important;
    }

    /* Nested treeview (grandchild submenu) */
    .nav-treeview .nav-treeview {
        background: rgba(0, 0, 0, .25) !important;
        margin: 2px 6px !important;
    }

    .nav-treeview .nav-treeview .nav-link {
        padding: 6px 12px 6px 46px !important;
        font-size: .76rem !important;
    }

    .nav-treeview .nav-item>.nav-link .nav-arrow {
        margin-left: auto;
        font-size: .65rem;
        opacity: .6;
        transition: transform .25s ease;
    }

    .nav-treeview .nav-item.menu-open>.nav-link .nav-arrow {
        transform: rotate(90deg);
    }

    /* Section-level master dropdown header look */
    .sidebar-menu>li.nav-section>.nav-link {
        font-size: .68rem !important;
        text-transform: uppercase;
        letter-spacing: .08em;
        color: rgba(125, 211, 252, .85) !important;
        font-weight: 700 !important;
        padding: 10px 16px !important;
        margin: 8px 8px 2px !important;
    }

    .sidebar-menu>li.nav-section>.nav-link:hover {
        color: #fff !important;
        background: rgba(255, 255, 255, .04) !important;
    }

    .sidebar-menu>li.nav-section>.nav-link.active {
        color: #7dd3fc !important;
        background: transparent !important;
        box-shadow: none !important;
    }

    .sidebar-menu>li.nav-section>.nav-link.active::before {
        display: none !important;
    }

    .sidebar-menu>li.nav-section>.nav-link .nav-icon {
        font-size: .95rem !important;
        opacity: .95;
        width: 28px !important;
        height: 28px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 8px !important;
        background: linear-gradient(135deg, rgba(13, 148, 136, .18), rgba(55, 48, 163, .14));
        border: 1px solid rgba(13, 148, 136, .25);
        margin-right: 10px !important;
    }

    .sidebar-menu>li.nav-section>.nav-link.active .nav-icon {
        background: linear-gradient(135deg, rgba(13, 148, 136, .45), rgba(6, 182, 212, .35));
        border-color: rgba(94, 234, 212, .55);
        color: #fff !important;
        box-shadow: 0 4px 14px -2px rgba(13, 148, 136, .45);
    }

    /* Master section: title + subtitle stack */
    .sidebar-menu>li.nav-section>.nav-link {
        display: flex !important;
        align-items: center !important;
        gap: 0 !important;
        padding: 11px 14px !important;
        margin: 4px 8px !important;
        border-radius: 10px !important;
    }

    .sidebar-menu>li.nav-section>.nav-link p {
        line-height: 1.15 !important;
        flex: 1;
        margin: 0 !important;
        display: block;
        font-size: .82rem !important;
        text-transform: none !important;
        letter-spacing: 0 !important;
        color: #f1f5f9 !important;
    }

    .sidebar-menu>li.nav-section>.nav-link.active p,
    .sidebar-menu>li.nav-section.menu-open>.nav-link p {
        color: #fff !important;
    }

    .nav-sec-title {
        font-size: .82rem;
        font-weight: 500;
        letter-spacing: 0;
    }

    .nav-sec-sub {
        display: none !important;
    }

    /* Item count pill: hidden by design. Navigation should describe sections, not count them. */
    .nav-count-pill {
        display: none !important;
        align-items: center;
        justify-content: center;
        min-width: 22px;
        height: 19px;
        padding: 0 7px;
        margin-left: 8px;
        font-size: .63rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        border-radius: 10px;
        background: rgba(13, 148, 136, .18);
        color: #5eead4;
        border: 1px solid rgba(13, 148, 136, .30);
        flex-shrink: 0;
    }

    .sidebar-menu>li.nav-section.menu-open>.nav-link .nav-count-pill,
    .sidebar-menu>li.nav-section>.nav-link.active .nav-count-pill {
        background: rgba(94, 234, 212, .25);
        color: #fff;
        border-color: rgba(94, 234, 212, .5);
    }

    /* Human-made sidebar pass: calmer spacing, flatter hierarchy, fewer effects. */
    .sidebar-menu>li.nav-section>.nav-link {
        min-height: 56px !important;
        padding: 10px 14px !important;
        border: 1px solid transparent !important;
        box-shadow: none !important;
        background: transparent !important;
    }

    .sidebar-menu>li.nav-section>.nav-link:hover,
    .sidebar-menu>li.nav-section.menu-open>.nav-link,
    .sidebar-menu>li.nav-section>.nav-link.active {
        background: rgba(20, 184, 166, .10) !important;
        border-color: rgba(94, 234, 212, .18) !important;
        box-shadow: none !important;
    }

    .sidebar-menu>li.nav-section>.nav-link .nav-icon {
        width: 36px !important;
        height: 36px !important;
        border-radius: 10px !important;
        box-shadow: none !important;
        background: rgba(20, 184, 166, .10) !important;
        border-color: rgba(94, 234, 212, .18) !important;
    }

    .nav-sec-title {
        font-size: .92rem !important;
        font-weight: 500 !important;
    }

    .nav-sec-sub {
        font-size: .70rem !important;
        color: rgba(226, 232, 240, .56) !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nav-group-header {
        margin: 18px 18px 8px !important;
        padding: 0 !important;
        font-size: .68rem !important;
        letter-spacing: .11em !important;
        color: rgba(125, 211, 252, .78) !important;
    }

    .sidebar-menu .nav-treeview {
        margin: 4px 12px 10px 48px !important;
        padding: 6px !important;
        border-radius: 12px !important;
        background: rgba(15, 23, 42, .24) !important;
        border: 1px solid rgba(148, 163, 184, .08) !important;
    }

    .sidebar-menu .nav-treeview .nav-link {
        min-height: 36px !important;
        padding: 8px 10px !important;
        border-radius: 9px !important;
    }

    /* Master arrow */
    .sidebar-menu>li.nav-section>.nav-link .nav-arrow {
        font-size: .7rem;
        margin-left: 6px;
        opacity: .55;
        transition: transform .25s ease, opacity .2s ease;
        flex-shrink: 0;
    }

    .sidebar-menu>li.nav-section.menu-open>.nav-link .nav-arrow {
        transform: rotate(90deg);
        opacity: .95;
    }

    /* Group header decoration (visual divider over master groups) */
    .nav-group-header {
        padding: 14px 20px 6px !important;
        margin-top: 8px !important;
        font-size: .6rem !important;
        text-transform: uppercase !important;
        letter-spacing: .15em !important;
        color: rgba(125, 211, 252, .65) !important;
        font-weight: 700 !important;
        pointer-events: none;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
    }

    .nav-group-header::after {
        content: '';
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, rgba(125, 211, 252, .22), rgba(125, 211, 252, 0));
    }

    .nav-group-header i {
        font-size: .75rem;
        color: rgba(94, 234, 212, .7);
    }

    .sidebar-search-wrap {
        padding: 0 14px 14px;
    }
    .sidebar-search-box {
        position: relative;
    }
    .sidebar-search-box i {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: rgba(226,232,240,.52);
        font-size: .85rem;
    }
    .sidebar-search-box input {
        width: 100%;
        min-height: 40px;
        border-radius: 12px;
        border: 1px solid rgba(148,163,184,.14);
        background: rgba(15,23,42,.34);
        color: rgba(255,255,255,.92);
        padding: 0 12px 0 38px;
        font-size: .82rem;
        outline: none;
    }
    .sidebar-search-box input::placeholder {
        color: rgba(226,232,240,.44);
    }
    .sidebar-search-box input:focus {
        border-color: rgba(94,234,212,.34);
        background: rgba(15,23,42,.48);
    }
    .sidebar-menu .sidebar-filter-hidden {
        display: none !important;
    }

    /* Scrollbar */
    .sidebar-wrapper::-webkit-scrollbar {
        width: 3px;
    }

    .sidebar-wrapper::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-wrapper::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, .15);
        border-radius: 3px;
    }

    /* Logout */
    .logout-item .nav-link {
        color: rgba(252, 165, 165, .85) !important;
    }

    .logout-item .nav-link:hover {
        background: rgba(239, 68, 68, .12) !important;
        color: #fca5a5 !important;
    }

    /* Nav arrow */
    .nav-arrow {
        transition: transform .2s;
    }

    .menu-open>.nav-link .nav-arrow {
        transform: rotate(90deg);
    }

    /* Sidebar readability refinement: simpler font, lighter weight, readable nested menus. */
    .app-sidebar,
    .app-sidebar .nav-link,
    .app-sidebar .nav-header,
    .app-sidebar .user-panel,
    .app-sidebar .brand-link,
    .app-header,
    .app-header .nav-link,
    .app-header button {
        font-family: 'Source Sans 3', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important;
        letter-spacing: 0 !important;
    }

    .app-header,
    .app-header .nav-link,
    .app-header button,
    .nav-datetime,
    .academic-year-pill,
    .profile-trigger {
        font-weight: 500 !important;
    }

    .sidebar-menu .nav-link {
        min-height: 38px !important;
        padding: 8px 12px !important;
        margin: 2px 10px !important;
        font-size: .86rem !important;
        font-weight: 500 !important;
        line-height: 1.25 !important;
        transform: none !important;
    }

    .sidebar-menu .nav-link:hover {
        transform: none !important;
    }

    .sidebar-menu .nav-link.active {
        font-weight: 600 !important;
    }

    .sidebar-menu .nav-link p {
        min-width: 0 !important;
        margin: 0 !important;
        overflow: visible !important;
        white-space: normal !important;
        text-overflow: clip !important;
        line-height: 1.25 !important;
    }

    .nav-header,
    .nav-group-header {
        font-size: .68rem !important;
        font-weight: 700 !important;
        letter-spacing: .09em !important;
        margin: 18px 18px 8px !important;
        padding: 0 !important;
    }

    .sidebar-menu>li.nav-section>.nav-link {
        min-height: 50px !important;
        margin: 3px 8px !important;
        padding: 9px 12px !important;
    }

    .sidebar-menu>li.nav-section>.nav-link .nav-icon {
        width: 30px !important;
        height: 30px !important;
        border-radius: 9px !important;
        margin-right: 11px !important;
    }

    .nav-sec-title {
        font-size: .95rem !important;
        font-weight: 500 !important;
        line-height: 1.15 !important;
    }

    .nav-sec-sub {
        display: none !important;
    }

    .sidebar-menu .nav-treeview {
        width: auto !important;
        min-width: 0 !important;
        margin: 4px 10px 10px 24px !important;
        padding: 5px 6px !important;
        border-radius: 10px !important;
    }

    .sidebar-menu .nav-treeview .nav-link {
        min-height: 34px !important;
        margin: 1px 0 !important;
        padding: 7px 10px !important;
        font-size: .82rem !important;
        font-weight: 500 !important;
    }

    .sidebar-menu .nav-treeview .nav-link .nav-icon {
        width: 18px !important;
        min-width: 18px !important;
        margin-right: 9px !important;
        font-size: .86rem !important;
    }

    .sidebar-menu .nav-treeview .nav-treeview {
        width: auto !important;
        margin: 3px 0 6px 18px !important;
        padding: 4px !important;
        border-radius: 9px !important;
    }

    .sidebar-menu .nav-treeview .nav-treeview .nav-link {
        padding: 7px 9px !important;
        font-size: .80rem !important;
    }

    .sidebar-menu .nav-treeview .nav-treeview .nav-link p {
        max-width: none !important;
    }

    /* ══════════════════════════════════════════════════════════
       COMPACT SIDEBAR — one-frame fit refinement
       Reduces all vertical sizes so all collapsed sections
       are visible without scrolling on 1080p screens.
       ══════════════════════════════════════════════════════════ */

    /* Brand: slimmer */
    .sidebar-brand .brand-link { padding: 9px 14px !important; }
    .brand-image { width: 28px !important; height: 28px !important; }
    .sb-school-name { font-size: .80rem !important; }
    .sb-school-sub { font-size: .60rem !important; margin-top: 0 !important; }

    /* User panel: slimmer */
    .user-panel {
        margin: 5px 10px !important;
        padding: 7px 10px !important;
        border-radius: 10px !important;
    }
    .user-avatar { width: 30px !important; height: 30px !important; border-radius: 8px !important; }
    .user-name { font-size: .76rem !important; }
    .user-role-badge { font-size: .58rem !important; padding: 1px 6px !important; }
    .user-meta-chip { font-size: .58rem !important; padding: 1px 6px !important; }
    .user-meta-line { margin-top: 3px !important; gap: 3px !important; }

    /* Search box: slimmer */
    .sidebar-search-wrap { padding: 0 12px 8px !important; }
    .sidebar-search-box input {
        min-height: 32px !important;
        font-size: .76rem !important;
        border-radius: 9px !important;
        padding: 0 10px 0 34px !important;
    }
    .sidebar-search-box i { font-size: .78rem !important; left: 11px !important; }

    /* Group / section headers: minimal */
    .nav-header,
    .nav-group-header {
        font-size: .58rem !important;
        font-weight: 800 !important;
        letter-spacing: .10em !important;
        margin: 8px 14px 2px !important;
        padding: 0 !important;
    }
    .nav-group-header { margin: 10px 14px 3px !important; }
    .nav-group-header::after { height: 1px !important; }
    .nav-group-header i { font-size: .68rem !important; }

    /* Flat nav items (Dashboard, Sign Out) */
    .sidebar-menu .nav-link {
        min-height: 36px !important;
        padding: 6px 12px !important;
        margin: 1px 8px !important;
        font-size: .82rem !important;
        font-weight: 500 !important;
        line-height: 1.2 !important;
        border-radius: 10px !important;
    }

    /* Accordion (nav-section) non-master items: compact */
    .sidebar-menu > li.nav-section:not(.master-section) > .nav-link {
        min-height: 36px !important;
        margin: 1px 8px !important;
        padding: 6px 12px !important;
        border-radius: 10px !important;
    }
    .sidebar-menu > li.nav-section:not(.master-section) > .nav-link .nav-icon {
        width: 24px !important;
        height: 24px !important;
        border-radius: 7px !important;
        margin-right: 9px !important;
        font-size: .82rem !important;
    }
    .nav-sec-title {
        font-size: .82rem !important;
        font-weight: 500 !important;
        line-height: 1.2 !important;
    }
    .sidebar-menu > li.nav-section:not(.master-section) > .nav-link p { font-size: .82rem !important; }
    .sidebar-menu > li.nav-section:not(.master-section) > .nav-link .nav-arrow { font-size: .64rem !important; }

    /* Treeview sub-items (inside non-master nav-sections) */
    .sidebar-menu .nav-treeview {
        margin: 2px 8px 4px 20px !important;
        padding: 2px 3px !important;
        border-radius: 9px !important;
    }
    .sidebar-menu .nav-treeview .nav-link {
        min-height: 30px !important;
        margin: 0 !important;
        padding: 4px 8px !important;
        font-size: .78rem !important;
        font-weight: 400 !important;
        border-radius: 7px !important;
    }
    .sidebar-menu .nav-treeview .nav-link .nav-icon {
        width: 16px !important;
        min-width: 16px !important;
        margin-right: 7px !important;
        font-size: .76rem !important;
    }
    .sidebar-menu .nav-treeview .nav-treeview {
        margin: 1px 0 3px 12px !important;
        padding: 2px !important;
    }
    .sidebar-menu .nav-treeview .nav-treeview .nav-link {
        padding: 3px 6px !important;
        font-size: .75rem !important;
    }
    .nav-icon { margin-right: 7px !important; font-size: .86rem !important; }

    /* ─── Category divider labels between master groups ─── */
    .nav-cat-label {
        list-style: none !important;
        font-size: .55rem !important;
        font-weight: 800 !important;
        letter-spacing: .13em !important;
        text-transform: uppercase !important;
        color: rgba(255,255,255,.32) !important;
        padding: 0 16px !important;
        margin: 10px 0 3px !important;
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
    }
    .nav-cat-label::after {
        content: '' !important;
        flex: 1 !important;
        height: 1px !important;
        background: rgba(255,255,255,.08) !important;
    }

    /* ─── Master Group Sections — chunky category cards ─── */
    .sidebar-menu > li.master-section > .nav-link {
        min-height: 44px !important;
        margin: 2px 8px !important;
        padding: 8px 12px !important;
        background: rgba(255,255,255,.06) !important;
        border: 1px solid rgba(255,255,255,.10) !important;
        border-radius: 12px !important;
        transition: background .18s, border-color .18s !important;
    }
    .sidebar-menu > li.master-section > .nav-link .nav-icon {
        width: 30px !important;
        height: 30px !important;
        border-radius: 9px !important;
        margin-right: 10px !important;
        background: rgba(var(--admin-primary-rgb), .20) !important;
        border: 1px solid rgba(var(--admin-primary-rgb), .28) !important;
        font-size: .92rem !important;
        flex-shrink: 0 !important;
    }
    .sidebar-menu > li.master-section > .nav-link .nav-sec-title {
        font-size: .86rem !important;
        font-weight: 600 !important;
        color: rgba(255,255,255,.92) !important;
        letter-spacing: 0 !important;
    }
    .sidebar-menu > li.master-section > .nav-link .nav-arrow {
        font-size: .65rem !important;
        color: rgba(255,255,255,.42) !important;
    }
    .sidebar-menu > li.master-section > .nav-link:hover {
        background: rgba(var(--admin-primary-rgb), .14) !important;
        border-color: rgba(var(--admin-primary-rgb), .26) !important;
    }
    .sidebar-menu > li.master-section.menu-open > .nav-link {
        background: rgba(var(--admin-primary-rgb), .18) !important;
        border-color: rgba(var(--admin-primary-rgb), .28) !important;
        border-radius: 12px 12px 0 0 !important;
    }
    .sidebar-menu > li.master-section > .nav-link.active,
    .sidebar-menu > li.master-section.menu-open > .nav-link.active {
        background: linear-gradient(135deg, rgba(var(--admin-primary-rgb),.26), rgba(var(--admin-accent-rgb),.14)) !important;
        border-color: rgba(var(--admin-primary-rgb), .36) !important;
    }
    .sidebar-menu > li.master-section > .nav-link.active .nav-icon {
        background: rgba(var(--admin-primary-rgb), .32) !important;
        border-color: rgba(var(--admin-primary-rgb), .42) !important;
    }

    /* Master treeview container */
    .master-section > .nav-treeview {
        margin: 0 8px 6px 8px !important;
        padding: 5px !important;
        background: rgba(0,0,0,.18) !important;
        border: 1px solid rgba(255,255,255,.06) !important;
        border-top: none !important;
        border-radius: 0 0 12px 12px !important;
    }
    /* Sub-sections within master */
    .master-section .nav-treeview > li.nav-section > .nav-link {
        min-height: 32px !important;
        padding: 4px 9px !important;
        margin: 1px 2px !important;
        border-radius: 8px !important;
    }
    .master-section .nav-treeview > li.nav-section > .nav-link .nav-icon {
        width: 22px !important;
        height: 22px !important;
        border-radius: 6px !important;
        margin-right: 8px !important;
        font-size: .78rem !important;
    }
    .master-section .nav-treeview > li.nav-section > .nav-link .nav-sec-title {
        font-size: .80rem !important;
        font-weight: 500 !important;
    }
    /* Flat items within master treeview */
    .master-section .nav-treeview > li:not(.nav-section) > .nav-link {
        min-height: 30px !important;
        padding: 4px 9px !important;
        margin: 1px 2px !important;
        font-size: .80rem !important;
    }
    /* Sub-treeview inside master treeview */
    .master-section > .nav-treeview .nav-treeview {
        margin: 2px 2px 4px 14px !important;
        padding: 2px !important;
        border-radius: 8px !important;
    }

</style>

{{-- ════════════════════════════════════════════════════════════════════
     TOP NAVBAR
     ════════════════════════════════════════════════════════════════════ --}}
<nav class="app-header navbar navbar-expand">
    <div class="container-fluid px-3">

        {{-- Left: Sidebar toggle + page title + date --}}
        <ul class="navbar-nav align-items-center gap-2">
            <li class="nav-item">
                <a class="nav-icon-btn" data-lte-toggle="sidebar" href="#" role="button" title="Toggle Sidebar">
                    <i class="bi bi-layout-sidebar fs-5"></i>
                </a>
            </li>
            @hasSection('page-title')
                <li class="nav-item d-none d-md-flex align-items-center" style="gap:6px">
                    <span style="width:1px;height:18px;background:rgba(0,0,0,.12);display:inline-block;"></span>
                    <span style="font-size:13px;font-weight:600;color:#1e293b;" class="dark:text-white/90">
                        @yield('page-title')
                    </span>
                </li>
            @endif
            <li class="nav-item d-none d-lg-flex">
                <div class="nav-datetime">
                    <i class="bi bi-calendar3" style="color:var(--brand-teal);font-size:.8rem;"></i>
                    <span>{{ $__dayEn }}</span>
                    <span class="dot-sep"></span>
                    <strong>{{ $__bsToday['day'] }} {{ $__bsToday['month_name'] }} {{ $__bsToday['year'] }}</strong>
                    <span style="font-size:.7rem;opacity:.6;">B.S.</span>
                    <span class="dot-sep"></span>
                    <i class="bi bi-clock" style="color:var(--brand-teal);font-size:.75rem;"></i>
                    <span id="hdr-clock" style="font-variant-numeric:tabular-nums;"></span>
                </div>
            </li>
            <li class="nav-item d-none d-lg-flex">
                @php $getCurrentSession = \App\Models\AcademicSessionModel::getCurrent(); @endphp
                <div class="academic-year-pill d-inline-flex align-items-center border rounded-pill px-3 py-1 shadow-sm">
                    <i class="bi bi-mortarboard-fill me-2" style="color:var(--brand-teal);"></i>
                    <span class="text-secondary small fw-medium me-1">Session:</span>
                    <span class="fw-bold text-dark small">{{ $getCurrentSession->name ?? 'None' }}</span>
                    <span class="ms-2 d-inline-block rounded-circle bg-success"
                        style="width:6px;height:6px;box-shadow:0 0 4px #22c55e;"></span>
                </div>
            </li>
        </ul>

        {{-- Right: Actions --}}
        <ul class="navbar-nav ms-auto align-items-center gap-1">

            <li class="nav-item global-search-wrap">
                <i class="bi bi-search"></i>
                <input id="globalSearchInput" class="global-search-input" type="search" placeholder="Search students, fees, books...">
                <div id="globalSearchPanel" class="global-search-panel"></div>
            </li>

            {{-- ── Workspace Switcher ───────────────────────────── --}}
            @if (in_array($__type, [1, 2, 5, 6], true))
                <x-workspace.launcher />
            @endif

            {{-- ── Dark Mode Toggle ─────────────────────────────── --}}
            <li class="nav-item">
                <button id="darkModeBtn" class="nav-icon-btn" title="Toggle Dark Mode" onclick="vsToggleDark()">
                    {{-- Sun (shown in dark mode) --}}
                    <svg id="darkIcon-sun" class="hidden" style="width:17px;height:17px;display:none;" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <circle cx="12" cy="12" r="5" />
                        <path
                            d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" />
                    </svg>
                    {{-- Moon (shown in light mode) --}}
                    <svg id="darkIcon-moon" style="width:16px;height:16px;" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" stroke-width="2">
                        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                </button>
            </li>

            {{-- ── Messages ───────────────────────────────────────── --}}
            <li class="nav-item dropdown">
                <button class="nav-icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Messages"
                    id="msgDropBtn">
                    <i class="bi bi-chat-square-text" style="font-size:1rem;"></i>
                    <span class="nav-badge bg-danger text-white badge-pulse" id="header_msg_badge"
                        style="display:none;">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end nav-dropdown-panel" style="width:340px;">
                    <div class="nav-panel-header"
                        style="background:linear-gradient(135deg,#3730a3,#0d9488);color:#fff;">
                        <span><i class="bi bi-chat-square-text me-2"></i>Messages</span>
                        <span id="header_msg_count_text"
                            style="font-size:.7rem;font-weight:500;opacity:.85;text-transform:none;letter-spacing:0;">0
                            unread</span>
                    </div>
                    <div class="nav-dropdown-scroll" id="header_msg_list">
                        <div class="text-center py-4" style="color:#9ca3af;">
                            <i class="bi bi-hourglass-split"
                                style="font-size:1.5rem;opacity:.5;display:block;margin-bottom:8px;"></i>
                            <div style="font-size:.78rem;">Loading…</div>
                        </div>
                    </div>
                    <a href="{{ url('admin/chat') }}" class="drop-view-all" style="color:#3730a3;">
                        View all messages <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </li>

            {{-- ── Notifications ──────────────────────────────────── --}}
            <li class="nav-item dropdown">
                <button class="nav-icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                    title="Notifications" id="notifDropBtn">
                    <i class="bi bi-bell" style="font-size:1rem;"></i>
                    <span class="nav-badge bg-warning text-dark badge-pulse" id="header_notif_badge"
                        style="display:none;">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end nav-dropdown-panel" style="width:330px;">
                    <div class="nav-panel-header"
                        style="background:linear-gradient(135deg,#0d9488,#06b6d4);color:#fff;">
                        <span><i class="bi bi-bell me-2"></i>Notifications</span>
                        <button onclick="markAllNotifsRead()"
                            style="font-size:.7rem;color:rgba(255,255,255,.85);background:none;border:none;cursor:pointer;padding:0;font-weight:500;">
                            Mark all read
                        </button>
                    </div>
                    <div class="nav-dropdown-scroll" id="header_notif_list">
                        <div class="text-center py-4" style="color:#9ca3af;">
                            <i class="bi bi-hourglass-split"
                                style="font-size:1.5rem;opacity:.5;display:block;margin-bottom:8px;"></i>
                            <div style="font-size:.78rem;">Loading…</div>
                        </div>
                    </div>
                    <a href="{{ route('admin.notifications.index') }}" class="drop-view-all" style="color:#0d9488;">
                        See all notifications <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </li>

            <li class="nav-item d-none d-md-flex align-items-center" style="height:20px;padding:0 4px;">
                <div style="width:1px;height:100%;background:rgba(0,0,0,.10);"></div>
            </li>

            {{-- ── Profile ─────────────────────────────────────────── --}}
            <li class="nav-item dropdown">
                <a href="#" class="profile-trigger nav-link" data-bs-toggle="dropdown" role="button">
                    <img src="{{ $__u->profileUrl() }}" alt="{{ $__u->name }}"
                        style="border:2px solid {{ $__roleColor }};">
                    <div class="d-none d-md-block" style="line-height:1.3;">
                        <div style="font-size:.78rem;font-weight:600;color:#111827;max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                            class="html.dark:text-white/90">
                            {{ $__u->name }}
                        </div>
                        <div style="font-size:.67rem;color:#6b7280;max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $__roleLabel }}</div>
                    </div>
                    <i class="bi bi-chevron-down d-none d-md-block" style="font-size:.6rem;color:#9ca3af;"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end nav-dropdown-panel" style="width:248px;">
                    <div class="profile-dropdown-header">
                        <div class="d-flex align-items-center gap-3 position-relative" style="z-index:1;">
                            <img src="{{ $__u->profileUrl() }}" alt="{{ $__u->name }}"
                                class="profile-avatar-ring" style="border-color:{{ $__roleColor }}!important;">
                            <div>
                                <div style="font-size:.85rem;font-weight:700;color:#f1f5f9;line-height:1.2;">
                                    {{ $__u->name }} {{ $__u->last_name }}
                                </div>
                                <div class="mt-1">
                                    <span class="user-role-badge"
                                        style="background:{{ $__roleBg }};color:{{ $__roleColor }};">
                                        {{ $__roleShort }}
                                    </span>
                                </div>
                                @if ($__type == 2 && ($__departmentName || $__permissionCount !== null))
                                    <div class="user-meta-line" style="margin-top:7px;">
                                        @if ($__departmentName)
                                            <span class="user-meta-chip"><i class="bi bi-building me-1"></i>{{ $__departmentName }}</span>
                                        @endif
                                        <span class="user-meta-chip"><i class="bi bi-shield-check me-1"></i>{{ $__permissionCount }} access</span>
                                    </div>
                                @endif
                                @if ($__type == 3 && ($__className || $__sectionName))
                                    <div class="user-meta-line" style="margin-top:7px;">
                                        @if ($__className)
                                            <span class="user-meta-chip"><i class="bi bi-mortarboard-fill me-1"></i>{{ $__className }}</span>
                                        @endif
                                        @if ($__sectionName)
                                            <span class="user-meta-chip"><i class="bi bi-diagram-3-fill me-1"></i>{{ $__sectionName }}</span>
                                        @endif
                                    </div>
                                @endif
                                @if ($__u->email)
                                    <div
                                        style="font-size:.67rem;color:rgba(255,255,255,.7);margin-top:5px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                        <i class="bi bi-envelope me-1"></i>{{ $__u->email }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="py-1">
                        <a href="{{ url($__prefix . '/account') }}" class="profile-menu-item">
                            <span class="pm-icon" style="background:rgba(55,48,163,.12);color:#3730a3;">
                                <i class="bi bi-person"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;">My Profile</div>
                                <div style="font-size:.7rem;color:#9ca3af;">View & edit account</div>
                            </div>
                        </a>
                        <a href="{{ url($__prefix . '/profile/change_password') }}" class="profile-menu-item">
                            <span class="pm-icon" style="background:rgba(13,148,136,.12);color:#0d9488;">
                                <i class="bi bi-shield-lock"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;">Change Password</div>
                                <div style="font-size:.7rem;color:#9ca3af;">Security settings</div>
                            </div>
                        </a>
                        <a href="{{ url($__dashboardUrl) }}" class="profile-menu-item">
                            <span class="pm-icon" style="background:rgba(6,182,212,.12);color:#06b6d4;">
                                <i class="bi bi-speedometer2"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;">Dashboard</div>
                                <div style="font-size:.7rem;color:#9ca3af;">Back to home</div>
                            </div>
                        </a>
                        {{-- Dark mode toggle (also in profile menu for visibility) --}}
                        <div style="height:1px;background:rgba(0,0,0,.07);margin:4px 0;"></div>
                        <button class="profile-menu-item w-100 text-start" onclick="vsToggleDark()"
                            style="border:none;cursor:pointer;background:transparent;">
                            <span class="pm-icon" style="background:rgba(55,48,163,.12);color:#3730a3;"
                                id="profileDarkIcon">
                                <i class="bi bi-moon-fill"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;" id="profileDarkLabel">Dark Mode</div>
                                <div style="font-size:.7rem;color:#9ca3af;" id="profileDarkSub">Switch appearance
                                </div>
                            </div>
                        </button>
                        <div style="height:1px;background:rgba(0,0,0,.07);margin:4px 0;"></div>
                        <a href="{{ route('tenant.logout', ['subdomain' => tenant('subdomain')]) }}"
                            class="profile-menu-item" style="color:#ef4444!important;"
                            onclick="event.preventDefault();document.getElementById('nav-logout-form').submit();">
                            <span class="pm-icon" style="background:rgba(239,68,68,.1);color:#ef4444;">
                                <i class="bi bi-box-arrow-right"></i>
                            </span>
                            <div>
                                <div style="font-weight:600;">Sign Out</div>
                                <div style="font-size:.7rem;color:#9ca3af;">End your session</div>
                            </div>
                        </a>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</nav>

<form id="nav-logout-form" action="{{ route('logout', ['subdomain' => tenant('subdomain')]) }}" method="POST"
    class="d-none">@csrf</form>

{{-- ════════════════════════════════════════════════════════════════════
     SIDEBAR
     ════════════════════════════════════════════════════════════════════ --}}
<aside class="app-sidebar" data-bs-theme="dark" style="--role-color:{{ $__roleColor }};">

    {{-- Brand --}}
    <div class="sidebar-brand">
        <a href="{{ url($__dashboardUrl) }}" class="brand-link">
            <div class="brand-bg"></div>
            <div class="logo-wrapper">
                <img src="{{ asset('dist/assets/img/school.png') }}" class="brand-image" alt="Shikshara">
            </div>
            <div style="z-index:1;">
                <div class="sb-school-name">{{ \App\Models\SiteSetting::get('school_name', 'Shikshara') }}</div>
                <div class="sb-school-sub">Bridge of Education</div>
            </div>
        </a>
    </div>

    {{-- User panel --}}
    <div class="user-panel d-flex align-items-center gap-3">
        <div class="user-bg"></div>
        <div class="position-relative avatar-wrapper">
            <img src="{{ $__u->profileUrl() }}" alt="{{ $__u->name }}" class="user-avatar"
                style="border:2px solid {{ $__roleColor }};">
            <span class="online-dot"></span>
        </div>
        <div class="overflow-hidden" style="z-index:1;">
            <a href="{{ url($__prefix . '/account') }}" class="user-name">{{ $__u->name }}
                {{ $__u->last_name }}</a>
            <div class="mt-1">
                <span class="user-role-badge"
                    style="background:{{ $__roleBg }};color:{{ $__roleColor }};">{{ $__roleShort }}</span>
            </div>
            @if ($__type == 2 && ($__departmentName || $__permissionCount !== null))
                <div class="user-meta-line">
                    @if ($__departmentName)
                        <span class="user-meta-chip"><i class="bi bi-building me-1"></i>{{ $__departmentName }}</span>
                    @endif
                    <span class="user-meta-chip"><i class="bi bi-shield-check me-1"></i>{{ $__permissionCount }}</span>
                </div>
            @endif
            @if ($__type == 3 && ($__className || $__sectionName))
                <div class="user-meta-line">
                    @if ($__className)
                        <span class="user-meta-chip"><i class="bi bi-mortarboard-fill me-1"></i>{{ $__className }}</span>
                    @endif
                    @if ($__sectionName)
                        <span class="user-meta-chip"><i class="bi bi-diagram-3-fill me-1"></i>{{ $__sectionName }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Navigation --}}
    <div class="sidebar-wrapper">
        <div class="sidebar-search-wrap">
            <label class="sidebar-search-box">
                <i class="bi bi-search"></i>
                <input id="sidebarMenuSearch" type="search" placeholder="Search menu...">
            </label>
        </div>
        <nav class="mt-1 pb-4">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview"
                style="--role-color:{{ $__roleColor }};">

                @php
                    // ── Helper: is any URL in array active?
                    // function_exists guard: this view can render more than once per
                    // PHP process (tests, queue-rendered mails, Octane) and a bare
                    // function declaration would fatal with "cannot redeclare".
                    if (! function_exists('vsActive')) {
                        function vsActive(array $patterns): bool
                        {
                            foreach ($patterns as $p) {
                                if (request()->is($p)) {
                                    return true;
                                }
                            }
                            return false;
                        }
                    }
                @endphp

                @if (in_array($__type, [1, 2, 5, 6], true) && $__workspaceKey !== 'school')
                    @include('tenant.sms.layouts.partials.workspace-sidebar', ['workspaceKey' => $__workspaceKey])
                @else

                {{-- ══════════════════════════════════════════════════════
                     ADMIN (user_type = 1)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 1)

                    @php
                        // ── Master section active flags (one dropdown per section) ──
                        $secAdmissions = request()->is([
                            'admin/students*',
                            'admin/admission*',
                            'admin/parents*',
                            'admin/employees*',
                        ]);
                        // $secAcademics split into: $grpTimetable, $grpAttendance, $grpExams (defined inline)
                        $secFinance = request()->is([
                            'admin/payroll*',
                            'admin/staff-payslips*',
                            'admin/office-accounting*',
                            'admin/finance-report*',
                            'admin/finance/setup*',
                            'admin/finance/chart-of-accounts*',
                            'admin/finance/fiscal-years*',
                            'admin/finance/payment-periods*',
                            'admin/finance/payment-methods*',
                            'admin/finance/bank-profiles*',
                            'admin/finance/config*',
                            'admin/finance/fee-types*',
                            'admin/finance/fee-structure*',
                            'admin/finance/discounts*',
                            'admin/finance/invoices*',
                            'admin/finance/payments*',
                            'admin/finance/templates*',
                        ]);
                        $secBuilders = request()->is([
                            'admin/certificate*',
                            'admin/id_card*',
                            'admin/report-card*',
                            'admin/form-builder*',
                            'admin/timetable-patterns*',
                            'admin/workflows*',
                        ]);
                        $secLibrary = request()->is('admin/library*');
                        $secInventory = request()->is('admin/inventory*');
                        $secNotifications = request()->is('admin/notifications*');
                        $secCalendar = request()->routeIs('admin.calendar.*');
                        $secCommunication = request()->is([
                            'admin/communicate/notice_board*',
                            'admin/communicate/send_email*',
                            'admin/communicate/send-sms*',
                            'admin/communicate/sms*',
                        ]);
                        $secWebsite = request()->routeIs('admin.frontend.*');
                        $secAI = request()->routeIs('admin.ai.*')
                              || request()->routeIs('admin.attendance.ai-insight*')
                              || request()->routeIs('admin.fee.ai-insight*')
                              || request()->routeIs('admin.examination.ai-insight*')
                              || request()->routeIs('admin.ai.insights-hub*');
                        $secSupport = request()->routeIs('admin.support-access.*');
                        $secSettings = request()->routeIs('admin.settings*') || request()->routeIs('admin.user-login-logs.*');
                        $secAccount = request()->is(['admin/account*', 'admin/profile*', 'admin/change_password*']);
                        $showWorkspaceModulesInSms = false;
                    @endphp

                    {{-- ── Dashboard (flat) ── --}}
                    <li class="nav-header">School Hub</li>
                    <li class="nav-item">
                        <a href="{{ url('admin/dashboard') }}"
                            class="nav-link {{ request()->is('admin/dashboard') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    @canFeature('website')
                    <li class="nav-item">
                        <a href="{{ route('admin.custom-domain.index') }}"
                            class="nav-link {{ request()->routeIs('admin.custom-domain.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-hdd-network"></i>
                            <p>Custom Domain</p>
                        </a>
                    </li>
                    @endcanFeature

                    {{-- ── School Hub Tools ── --}}
                    @php $secSchoolHubTools = $secNotifications || $secCalendar || request()->routeIs('admin.reports.*') || request()->routeIs('admin.actions.*') || request()->routeIs('admin.builders.*'); @endphp
                    <li class="nav-item nav-section {{ $secSchoolHubTools ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $secSchoolHubTools ? 'active' : '' }}">
                            <i class="nav-icon bi bi-grid-1x2-fill"></i>
                            <p><span class="nav-sec-title">School Hub Tools</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([
                                ['admin.notifications.index', 'bi-bell-fill', 'Notifications'],
                                ['admin.calendar.index', 'bi-calendar3-week-fill', 'Calendar'],
                                ['admin.actions.index', 'bi-lightning-charge-fill', 'Action Center'],
                                ['admin.reports.index', 'bi-bar-chart-line-fill', 'Reports Center'],
                                ['admin.builders.index', 'bi-stars', 'Builder Studio'],
                            ] as [$routeName, $icon, $label])
                                @if (Route::has($routeName))
                                <li class="nav-item">
                                    <a href="{{ route($routeName) }}" class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $icon }}"></i>
                                        <p>{{ $label }}</p>
                                    </a>
                                </li>
                                @endif
                            @endforeach
                        </ul>
                    </li>
                    @if ($showWorkspaceModulesInSms)
                        <li class="nav-item {{ $secInventory ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $secInventory ? 'active' : '' }}">
                                <i class="nav-icon bi bi-box-seam-fill"></i>
                                <p>Inventory <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/inventory','bi-speedometer2','Dashboard'],['admin/inventory/product','bi-box-seam','Products'],['admin/inventory/category','bi-tags-fill','Categories'],['admin/inventory/store','bi-shop','Stores'],['admin/inventory/supplier','bi-truck','Suppliers'],['admin/inventory/unit','bi-rulers','Units'],['admin/inventory/purchase','bi-cart-plus','Purchases'],['admin/inventory/sales','bi-receipt','Sales'],['admin/inventory/issue','bi-box-arrow-up-right','Issue']] as [$u,$i,$l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- ── Category: Core ── --}}
                    <li class="nav-cat-label">Core School</li>

                    {{-- ══ MASTER: School & People ══ --}}
                    @php $grpPeople = $secAdmissions; @endphp
                    <li class="nav-item nav-section master-section {{ $grpPeople ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpPeople ? 'active' : '' }}">
                            <i class="nav-icon bi bi-people-fill"></i>
                            <p><span class="nav-sec-title">School & People</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            @php $admActive = request()->is(['admin/students/create','admin/admission*']); @endphp
                            <li class="nav-item nav-section {{ $admActive ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $admActive ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-pen-fill"></i>
                                    <p><span class="nav-sec-title">Admission</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/students/create','bi-person-plus-fill','Create Admission'],['admin/admission/online','bi-globe2','Online Admission'],['admin/admission/multi-class','bi-diagram-3-fill','Multi Class'],['admin/admission/import','bi-upload','Multiple Import'],['admin/admission/category','bi-tags-fill','Category']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            @php $stuActive = request()->is(['admin/students*']) && !request()->is(['admin/students/create']); @endphp
                            <li class="nav-item nav-section {{ $stuActive ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $stuActive ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-mortarboard-fill"></i>
                                    <p><span class="nav-sec-title">Students</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/students','bi-list-ul','Student List'],['admin/students/services','bi-diagram-3-fill','Student Services'],['admin/students/login-deactivate','bi-person-x-fill','Login Deactivate']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            @php $parActive = request()->is('admin/parents*'); @endphp
                            <li class="nav-item nav-section {{ $parActive ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $parActive ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-house-heart-fill"></i>
                                    <p><span class="nav-sec-title">Parents</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/parents','bi-people-fill','Parents List'],['admin/parents/create','bi-person-plus-fill','Add Parent'],['admin/parents/login-deactivate','bi-person-x-fill','Login Deactivate']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            @php $empActive = request()->is(['admin/employees*']); @endphp
                            <li class="nav-item nav-section {{ $empActive ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $empActive ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-badge-fill"></i>
                                    <p><span class="nav-sec-title">Staff</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/employees','bi-card-list','Employee List'],['admin/employees/department','bi-building','Departments'],['admin/employees/designation','bi-award-fill','Designations'],['admin/employees/permissions','bi-shield-check-fill','Permissions'],['admin/employees/create','bi-person-plus-fill','Add Employee'],['admin/employees/login-deactivate','bi-person-x-fill','Login Deactivate']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                        </ul>
                    </li>{{-- / School & People master --}}

                    {{-- ══ MASTER: Classes & Timetable ══ --}}
                    @php
                        $grpTimetable = request()->is([
                            'admin/classes*','admin/section*','admin/subject*',
                            'admin/assign_class_teacher*','admin/assign_subject*',
                            'admin/class_timetable*','admin/class_timetables*',
                            'admin/smart-timetable*','admin/higher-ed*',
                            'admin/live-classes*',
                        ]);
                    @endphp
                    <li class="nav-item nav-section master-section {{ $grpTimetable ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpTimetable ? 'active' : '' }}">
                            <i class="nav-icon bi bi-calendar2-week-fill"></i>
                            <p><span class="nav-sec-title">Classes & Timetable</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            {{-- Classes & Subjects --}}
                            @php $acaA = request()->is(['admin/classes*','admin/section*','admin/subject*','admin/assign_class_teacher*','admin/assign_subject*','admin/class_timetable*','admin/class_timetables*']); @endphp
                            <li class="nav-item nav-section {{ $acaA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $acaA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-journal-bookmark-fill"></i>
                                    <p><span class="nav-sec-title">Classes & Subjects</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/classes','bi-building','Classes'],['admin/sections','bi-grid','Sections'],['admin/subjects','bi-journal-bookmark-fill','Subjects'],['admin/assign_subjects','bi-pencil-square','Assign Subject'],['admin/assign_class_teacher/list','bi-person-check-fill','Class Teacher'],['admin/class_timetables','bi-calendar3-week','Class Timetable'],['admin/class_timetables/teacher','bi-person-video3','Teacher Timetable']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            {{-- Higher Education (gated) --}}
                            @if(tenant()->hasFeature('higher_education'))
                            @php $heA = request()->is('admin/higher-ed*'); @endphp
                            <li class="nav-item nav-section {{ $heA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $heA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-mortarboard-fill"></i>
                                    <p><span class="nav-sec-title">Higher Education</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/higher-ed/faculties','bi-diagram-3-fill','Faculties'],['admin/higher-ed/programs','bi-mortarboard','Programs'],['admin/higher-ed/batches','bi-collection-fill','Batches'],['admin/higher-ed/sections','bi-grid-3x3-gap-fill','HE Sections'],['admin/higher-ed/enrollments','bi-person-plus-fill','Enrollments'],['admin/higher-ed/subjects','bi-journal-bookmark-fill','HE Subjects'],['admin/higher-ed/timetable','bi-calendar3-week','HE Timetable'],['admin/higher-ed/adhoc-lectures','bi-calendar-plus-fill','Ad-hoc Lectures'],['admin/higher-ed/workload','bi-speedometer','Workload & Payroll'],['admin/higher-ed/reports/gpa','bi-bar-chart-fill','GPA Report']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            @endif
                            {{-- Smart Timetable --}}
                            @php $stA = request()->is('admin/smart-timetable*'); @endphp
                            <li class="nav-item nav-section {{ $stA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $stA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-calendar2-week-fill"></i>
                                    <p><span class="nav-sec-title">Smart Timetable</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/smart-timetable/setup','bi-gear-fill','Setup & Rooms'],['admin/smart-timetable/substitutions','bi-person-fill-gear','Substitutions'],['admin/smart-timetable/exchanges','bi-arrow-left-right','Period Exchange'],['admin/smart-timetable/workload','bi-bar-chart-fill','Workload Report']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            {{-- Live Class Rooms --}}
                            @php $lcA = request()->is('admin/live-classes*'); @endphp
                            <li class="nav-item nav-section {{ $lcA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $lcA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-camera-video-fill"></i>
                                    <p><span class="nav-sec-title">Live Class Rooms</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/live-classes','bi-list-ul','Live Class List'],['admin/live-classes/create','bi-plus-square','Add Live Class'],['admin/live-classes/settings','bi-shield-lock','Providers']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                        </ul>
                    </li>{{-- / Classes & Timetable master --}}

                    {{-- ══ MASTER: Attendance ══ --}}
                    @php $grpAttendance = request()->is('admin/attendance*'); @endphp
                    <li class="nav-item nav-section master-section {{ $grpAttendance ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpAttendance ? 'active' : '' }}">
                            <i class="nav-icon bi bi-person-check-fill"></i>
                            <p><span class="nav-sec-title">Attendance</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([
                                ['admin/attendance/dashboard',              'bi-bar-chart-fill',           'Dashboard'],
                                ['admin/attendance/student_attendance',     'bi-calendar-check',           'Student Attendance'],
                                ['admin/attendance/attendance_report',      'bi-bar-chart-line-fill',      'Student Report'],
                                ['admin/attendance/at-risk',                'bi-exclamation-triangle-fill','At-Risk Alerts'],
                                ['admin/attendance/teacher_attendance',     'bi-pencil-square',            'Employee Attendance'],
                                ['admin/attendance/teacher_attendance_report','bi-bar-chart-fill',         'Employee Report'],
                                ['admin/attendance/student-portal',         'bi-calendar3',                'Attendance Portal'],
                            ] as [$u,$i,$l])
                                <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                            @endforeach
                            {{-- HE Subject Attendance — Higher Education plans only --}}
                            @if(tenant()->hasFeature('higher_education'))
                                <li class="nav-item"><a href="{{ url('admin/attendance/he-subject') }}" class="nav-link {{ request()->is('admin/attendance/he-subject*') ? 'active' : '' }}"><i class="nav-icon bi bi-mortarboard-fill"></i><p>HE Subject Attendance</p></a></li>
                            @endif
                        </ul>
                    </li>{{-- / Attendance master --}}

                    {{-- ══ MASTER: Exams & Homework ══ --}}
                    @php
                        $grpExams = request()->is(['admin/examination*','admin/cas*','admin/assessment*','admin/homework*','admin/assignments*']);
                        $exMasterA   = request()->is(['admin/examination/exam*','admin/examination/exam_term*','admin/examination/exam_hall*','admin/examination/mark_distribution*']);
                        $exScheduleA = request()->is(['admin/examination/schedule_list*','admin/examination/exam_schedule*','admin/examination/he_exam_schedule*']);
                        $exMarksA    = request()->is(['admin/examination/marks_register*','admin/examination/generate_position*','admin/examination/marks_grade*']);
                        $exLedgerA   = request()->is(['admin/examination/ledger*','admin/examination/grading-system*']);
                        $casA        = request()->is('admin/cas*');
                        $hwA         = request()->is('admin/homework*') || request()->is('admin/assignments*');
                    @endphp
                    <li class="nav-item nav-section master-section {{ $grpExams ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpExams ? 'active' : '' }}">
                            <i class="nav-icon bi bi-clipboard2-check-fill"></i>
                            <p><span class="nav-sec-title">Exams & Homework</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            {{-- ── Examination (V2 engine) ──────────────────────────────────
                                 Seven items, ordered by how often they are used: daily work at
                                 the top, yearly setup at the bottom.

                                 Two rules keep it at seven:
                                   1. A new assessment type NEVER adds an item — Practical, Viva,
                                      Project and Entrance all appear inside Assessments as types.
                                   2. Ordered by frequency of use, not by data model.

                                 V1 is deliberately still present below as "Legacy" — nothing has
                                 been retired, because CAS, the report templates and the tenant
                                 web portal still run on it. --}}
                            @php
                                $v2A = request()->is('admin/assessment*');

                                // Which of the seven a URL belongs to. Every per-assessment
                                // screen (/assessment/12/entry, /12/ledger, /12/retake…) must
                                // still light up the item its work belongs to, so this maps the
                                // path rather than matching each item's own URL.
                                $v2Seg = request()->segment(3);
                                $v2Key = match (true) {
                                    $v2Seg === 'dashboard'                       => 'dashboard',
                                    $v2Seg === 'marks'                           => 'marks',
                                    $v2Seg === 'schedule'                        => 'schedule',
                                    $v2Seg === 'results'                         => 'results',
                                    in_array($v2Seg, ['reports', 'transcript'])   => 'reports',
                                    in_array($v2Seg, ['analytics', 'ledger'])     => 'analytics',
                                    str_starts_with((string) $v2Seg, 'setup')     => 'setup',
                                    // No third segment, /create, or a numeric id — all of these
                                    // are "an assessment".
                                    default                                      => 'index',
                                };
                            @endphp
                            <li class="nav-item nav-section {{ $v2A ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $v2A ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-clipboard2-check-fill"></i>
                                    <p><span class="nav-sec-title">Examination</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([
                                        ['dashboard', 'admin.assessment.dashboard', 'bi-speedometer2',      'Dashboard'],
                                        ['index',     'admin.assessment.index',     'bi-clipboard2-check',  'Assessments'],
                                        ['marks',     'admin.assessment.marks',     'bi-pencil-fill',       'Marks & Evaluation'],
                                    ['schedule',  'admin.assessment.schedule.hub','bi-calendar-week',    'Schedule'],
                                        ['schedule',  'admin.assessment.schedule.hub','bi-calendar-week',    'Schedule'],
                                        ['results',   'admin.assessment.results',   'bi-patch-check-fill',  'Results'],
                                        ['reports',   'admin.assessment.reports',   'bi-file-earmark-text', 'Reports'],
                                        ['analytics', 'admin.assessment.analytics', 'bi-graph-up-arrow',    'Analytics'],
                                    ] as [$k,$r,$i,$l])
                                        <li class="nav-item">
                                            <a href="{{ route($r) }}" class="nav-link {{ $v2A && $v2Key === $k ? 'active' : '' }}">
                                                <i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p>
                                            </a>
                                        </li>
                                    @endforeach
                                    {{-- Setup is visited a few times a year and changes school-wide
                                         academic policy, so it sits last and is admin-gated by the
                                         same gate the controller enforces. --}}
                                    @can('manage-assessment-configuration')
                                        <li class="nav-item">
                                            <a href="{{ route('admin.assessment.setup') }}" class="nav-link {{ $v2A && $v2Key === 'setup' ? 'active' : '' }}">
                                                <i class="nav-icon bi bi-sliders"></i><p>Setup</p>
                                            </a>
                                        </li>
                                    @endcan
                                </ul>
                            </li>

                            {{-- ── Legacy exam screens (V1) ──────────────────────────────────
                                 Still live and still linked. CAS, report templates and the family
                                 portal have not migrated yet, so retiring these would take away
                                 working screens with no replacement. --}}
                            @php $exLegacyA = request()->is('admin/examination*') || request()->is('admin/cas*'); @endphp
                            <li class="nav-item nav-section {{ $exLegacyA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $exLegacyA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-archive"></i>
                                    <p><span class="nav-sec-title">Exam Master (Legacy)</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item {{ $exMasterA ? 'menu-open' : '' }}">
                                        <a href="#" class="nav-link {{ $exMasterA ? 'active' : '' }}"><i class="nav-icon bi bi-flask-fill"></i><p>Exam Setup <i class="nav-arrow bi bi-chevron-right"></i></p></a>
                                        <ul class="nav nav-treeview">
                                            @foreach ([['admin/examination/exam_term','Exam Term'],['admin/examination/exam_hall','Exam Hall'],['admin/examination/mark_distribution','Distribution'],['admin/examination/exam/list','Exam Setup']] as [$u,$l])
                                                <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>
                                            @endforeach
                                        </ul>
                                    </li>
                                    <li class="nav-item {{ $exScheduleA ? 'menu-open' : '' }}">
                                        <a href="#" class="nav-link {{ $exScheduleA ? 'active' : '' }}"><i class="nav-icon bi bi-hourglass-split"></i><p>Schedule <i class="nav-arrow bi bi-chevron-right"></i></p></a>
                                        <ul class="nav nav-treeview">
                                            @foreach ([['admin/examination/schedule_list','Schedule'],['admin/examination/exam_schedule','Add Schedule']] as [$u,$l])
                                                <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>
                                            @endforeach
                                        </ul>
                                    </li>
                                    <li class="nav-item {{ $exMarksA ? 'menu-open' : '' }}">
                                        <a href="#" class="nav-link {{ $exMarksA ? 'active' : '' }}"><i class="nav-icon bi bi-pencil-fill"></i><p>Marks <i class="nav-arrow bi bi-chevron-right"></i></p></a>
                                        <ul class="nav nav-treeview">
                                            @foreach ([['admin/examination/marks_register','Mark Entries'],['admin/examination/generate_position','Generate Position'],['admin/examination/grading-system','Grading System'],['admin/report-card/print','Report Cards']] as [$u,$l])
                                                <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>
                                            @endforeach
                                        </ul>
                                    </li>
                                    <li class="nav-item {{ $exLedgerA ? 'menu-open' : '' }}">
                                        <a href="#" class="nav-link {{ $exLedgerA ? 'active' : '' }}"><i class="nav-icon bi bi-journal-bookmark-fill"></i><p>Ledgers <i class="nav-arrow bi bi-chevron-right"></i></p></a>
                                        <ul class="nav nav-treeview">
                                            @foreach ([['admin/examination/ledger','Detail Ledger'],['admin/examination/ledger/analysis','Result Analysis'],['admin/examination/ledger/comparative','Comparative']] as [$u,$l])
                                                <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u) ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>
                                            @endforeach
                                        </ul>
                                    </li>
                                    {{-- CAS — निरन्तर मूल्याङ्कन (CDC मार्गदर्शन २०८३).
                                         Folds into Examination as an assessment type once its
                                         screens are rebuilt; until then it stays where it works. --}}
                                    <li class="nav-item {{ $casA ? 'menu-open' : '' }}">
                                        <a href="#" class="nav-link {{ $casA ? 'active' : '' }}"><i class="nav-icon bi bi-ui-checks-grid"></i><p>CAS Assessment <i class="nav-arrow bi bi-chevron-right"></i></p></a>
                                        <ul class="nav nav-treeview">
                                            @foreach ([['admin/cas/curriculum','Curriculum'],['admin/cas/assess','Assessment Entry'],['admin/cas/remedial','Remedial Worklist'],['admin/cas/report/unit-sheet','Unit Records'],['admin/cas/report/progress','Progress Reports'],['admin/cas/settings','CAS Settings']] as [$u,$l])
                                                <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>
                                            @endforeach
                                        </ul>
                                    </li>
                                </ul>
                            </li>
                            {{-- Homework & Assignments --}}
                            <li class="nav-item nav-section {{ $hwA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $hwA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-journal-text"></i>
                                    <p><span class="nav-sec-title">Homework & Tasks</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/homework/homework','bi-pencil-fill','Homework'],['admin/assignments','bi-clipboard2-data-fill','Assignments'],['admin/homework/homework_report','bi-file-earmark-bar-graph-fill','Homework Report'],['admin/assignments-report','bi-graph-up-arrow','Assignment Report']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                        </ul>
                    </li>{{-- / Exams & Homework master --}}

                    {{-- ══ MASTER: Course Planning ══ --}}
                    @if(tenant()->hasFeature('course_planning'))
                    @php $grpCoursePlan = request()->is('admin/academic/course-plans*') || request()->is('admin/academic/lesson-plans*'); @endphp
                    <li class="nav-item nav-section master-section {{ $grpCoursePlan ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpCoursePlan ? 'active' : '' }}">
                            <i class="nav-icon bi bi-journal-bookmark-fill"></i>
                            <p><span class="nav-sec-title">Course Planning</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('admin.academic.course-plans.index') }}"
                                    class="nav-link {{ request()->is('admin/academic/course-plans') || request()->is('admin/academic/course-plans/create') || (request()->is('admin/academic/course-plans/*') && ! request()->is('admin/academic/course-plans/coordinator')) ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-journal-text"></i>
                                    <p>Course Plans</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.academic.lesson-plans.index') }}"
                                    class="nav-link {{ request()->is('admin/academic/lesson-plans*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-easel2-fill"></i>
                                    <p>Lesson Plans</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.academic.course-plans.coordinator') }}"
                                    class="nav-link {{ request()->is('admin/academic/course-plans/coordinator') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-speedometer2"></i>
                                    <p>Coordinator Dashboard</p>
                                </a>
                            </li>
                        </ul>
                    </li>{{-- / Course Planning master --}}
                    @endif

                    {{-- ══ MASTER: Academic Upgrade ══ --}}
                    @php $grpUpgrade = request()->is('admin/academic*') || request()->is('admin/academic-sessions*'); @endphp
                    <li class="nav-item nav-section master-section {{ $grpUpgrade ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpUpgrade ? 'active' : '' }}">
                            <i class="nav-icon bi bi-arrow-up-circle-fill"></i>
                            <p><span class="nav-sec-title">Academic Upgrade</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="{{ route('admin.sms.academic.index') }}" class="nav-link {{ request()->routeIs('admin.sms.academic.index') ? 'active' : '' }}"><i class="nav-icon bi bi-mortarboard-fill"></i><p>Control Center</p></a></li>
                            <li class="nav-item"><a href="{{ route('admin.sms.academic-sessions.index') }}" class="nav-link {{ request()->routeIs('admin.sms.academic-sessions.*') ? 'active' : '' }}"><i class="nav-icon bi bi-calendar3-range"></i><p>Manage Sessions</p></a></li>
                            <li class="nav-item"><a href="{{ route('admin.sms.academic-sessions.create') }}" class="nav-link {{ request()->routeIs('admin.sms.academic-sessions.create') ? 'active' : '' }}"><i class="nav-icon bi bi-plus-circle-fill"></i><p>Add New Session</p></a></li>
                            <li class="nav-item"><a href="{{ route('admin.academic.setup') }}" class="nav-link {{ request()->routeIs('admin.academic.*') ? 'active' : '' }}"><i class="nav-icon bi bi-sliders"></i><p>Upgrade Students</p></a></li>
                            @if(tenant()->hasFeature('higher_education'))
                            <li class="nav-item"><a href="{{ route('admin.academic.he-promotion') }}" class="nav-link {{ request()->routeIs('admin.academic.he-promotion*') ? 'active' : '' }}"><i class="nav-icon bi bi-collection-fill"></i><p>HE Level Promotion</p></a></li>
                            @endif
                        </ul>
                    </li>{{-- / Academic Upgrade master --}}

                    {{-- ── Category: Management & Resources ── --}}
                    <li class="nav-cat-label">Management</li>

                    {{-- ══ MASTER: Finance (workspace mode only) ══ --}}
                    @if ($showWorkspaceModulesInSms)
                    <li class="nav-item nav-section master-section {{ $secFinance ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $secFinance ? 'active' : '' }}">
                            <i class="nav-icon bi bi-cash-stack"></i>
                            <p><span class="nav-sec-title">Finance & Accounting</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            @php $payA = request()->is('admin/staff-payslips*') || request()->is('admin/payroll*'); @endphp
                            <li class="nav-item nav-section {{ $payA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $payA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-receipt-cutoff"></i>
                                    <p><span class="nav-sec-title">Payroll</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/payroll/templates','bi-diagram-3-fill','Salary Template'],['admin/payroll/assignments','bi-person-lines-fill','Salary Assign'],['admin/payroll/payments','bi-cash-stack','Salary Payment'],['admin/staff-payslips','bi-receipt-cutoff','Payslips'],['admin/payroll/advances','bi-cash-coin','Advance Salary'],['admin/payroll/leave-categories','bi-tags-fill','Leave Category'],['admin/payroll/leaves','bi-calendar2-check','Leave Applications'],['admin/payroll/awards','bi-award-fill','Award']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            @php
                                $feA = request()->is(['admin/fee_type*','admin/fee*','admin/fee_group*']);
                                $feV2A = request()->is(['admin/finance/fee-types*','admin/finance/fee-structure*','admin/finance/discounts*','admin/finance/setup*','admin/finance/chart-of-accounts*','admin/finance/fiscal-years*','admin/finance/payment-periods*','admin/finance/payment-methods*','admin/finance/bank-profiles*','admin/finance/config*']);
                            @endphp

                            {{-- Fee Management v2 (new enterprise system) --}}
                            <li class="nav-item nav-section {{ $feV2A ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $feV2A ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-bank2"></i>
                                    <p><span class="nav-sec-title">Fee Management</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item"><a href="{{ route('admin.finance.invoices.index') }}" class="nav-link {{ request()->routeIs('admin.finance.invoices*') ? 'active' : '' }}"><i class="nav-icon bi bi-file-earmark-text-fill"></i><p>Invoices</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.finance.payments.index') }}" class="nav-link {{ request()->routeIs('admin.finance.payments*') ? 'active' : '' }}"><i class="nav-icon bi bi-cash-coin"></i><p>Payments</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.finance.fee-types.index') }}" class="nav-link {{ request()->routeIs('admin.finance.fee-types*') ? 'active' : '' }}"><i class="nav-icon bi bi-tags-fill"></i><p>Fee Types</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.finance.fee-structure.index') }}" class="nav-link {{ request()->routeIs('admin.finance.fee-structure*') ? 'active' : '' }}"><i class="nav-icon bi bi-grid-3x3"></i><p>Structure Matrix</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.finance.discounts.index') }}" class="nav-link {{ request()->routeIs('admin.finance.discounts*') ? 'active' : '' }}"><i class="nav-icon bi bi-percent"></i><p>Scholarships & Waivers</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.finance.setup.index') }}" class="nav-link {{ request()->routeIs('admin.finance.setup*') || request()->routeIs('admin.finance.chart-of-accounts*') || request()->routeIs('admin.finance.fiscal-years*') || request()->routeIs('admin.finance.payment-periods*') || request()->routeIs('admin.finance.payment-methods*') || request()->routeIs('admin.finance.bank-profiles*') || request()->routeIs('admin.finance.config*') ? 'active' : '' }}"><i class="nav-icon bi bi-gear-wide-connected"></i><p>Setup & Config</p></a></li>
                                </ul>
                            </li>

                            {{-- Legacy Fee Management removed — all fee management is now in the Finance workspace --}}
                            @php $oaA = request()->is('admin/office-accounting*'); @endphp
                            <li class="nav-item nav-section {{ $oaA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $oaA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-wallet2"></i>
                                    <p><span class="nav-sec-title">Office Accounting</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/office-accounting/accounts','bi-bank','Account'],['admin/office-accounting/deposits','bi-arrow-down-circle','New Deposit'],['admin/office-accounting/expenses','bi-arrow-up-circle','New Expense'],['admin/office-accounting/transactions','bi-list-ol','All Transactions'],['admin/office-accounting/voucher-heads','bi-tags-fill','Voucher Head']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u.'*') ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            <li class="nav-item"><a href="{{ route('admin.finance-report.index') }}" class="nav-link {{ request()->routeIs('admin.finance-report.*') || request()->is('admin/office-accounting/advanced-report*') ? 'active' : '' }}"><i class="nav-icon bi bi-graph-up-arrow"></i><p>Advanced Report</p></a></li>
                        </ul>
                    </li>{{-- / Finance master --}}
                    @endif

                    {{-- ══ MASTER: Resources & Tools ══ --}}
                    @php $grpResources = $secLibrary || $secBuilders; @endphp
                    <li class="nav-item nav-section master-section {{ $grpResources ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpResources ? 'active' : '' }}">
                            <i class="nav-icon bi bi-stack"></i>
                            <p><span class="nav-sec-title">Resources & Tools</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            @php $lbA = request()->is('admin/library*'); @endphp
                            <li class="nav-item nav-section {{ $lbA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $lbA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-book-fill"></i>
                                    <p><span class="nav-sec-title">Library</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/library','bi-speedometer2','Dashboard'],['admin/library/book/list','bi-journals','Books'],['admin/library/issue/list','bi-journal-arrow-up','Issue / Return'],['admin/library/member/history','bi-clock-history','Member History'],['admin/library/fine/list','bi-cash-coin','Fines'],['admin/library/return_policy','bi-journal-text','Return Policy']] as [$u,$i,$l])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u) || ($u !== 'admin/library' && request()->is($u.'*')) ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                            {{-- Builder Studio — a dropdown of the builders. Each item is feature-gated
                                 (@canFeature), so nothing shows that the school's plan can't open. The
                                 Timetable Builder points at the canonical Smart Timetable (time slots);
                                 the old Timetable Pattern Builder is merged into it. --}}
                            <li class="nav-item nav-section {{ $secBuilders || request()->routeIs('admin.builders.*') ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $secBuilders || request()->routeIs('admin.builders.*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-tools"></i>
                                    <p><span class="nav-sec-title">Builder Studio</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item"><a href="{{ route('admin.builders.index') }}" class="nav-link {{ request()->routeIs('admin.builders.*') ? 'active' : '' }}"><i class="nav-icon bi bi-stars"></i><p>All Builders</p></a></li>
                                    @canFeature('smart_timetable')
                                    <li class="nav-item"><a href="{{ route('admin.smart-timetable.setup') }}" class="nav-link {{ request()->routeIs('admin.smart-timetable.*') ? 'active' : '' }}"><i class="nav-icon bi bi-clock-history"></i><p>Timetable Builder</p></a></li>
                                    @endcanFeature
                                    @canFeature('examination')
                                    <li class="nav-item"><a href="{{ route('admin.examination.exam.list') }}" class="nav-link {{ request()->routeIs('admin.examination.exam.*') ? 'active' : '' }}"><i class="nav-icon bi bi-ui-checks-grid"></i><p>Exam Builder</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.report-card.templates') }}" class="nav-link {{ request()->routeIs('admin.report-card.templates*') ? 'active' : '' }}"><i class="nav-icon bi bi-file-earmark-richtext-fill"></i><p>Report Card Builder</p></a></li>
                                    @endcanFeature
                                    @canFeature('certificate')
                                    <li class="nav-item"><a href="{{ route('admin.certificate.list') }}" class="nav-link {{ request()->routeIs('admin.certificate.*') || request()->routeIs('admin.id-card.*') ? 'active' : '' }}"><i class="nav-icon bi bi-grid-1x2-fill"></i><p>Document Builder</p></a></li>
                                    @endcanFeature
                                    @canFeature('website')
                                    <li class="nav-item"><a href="{{ route('admin.frontend.page-section.index') }}" class="nav-link {{ request()->routeIs('admin.frontend.page-section.*') ? 'active' : '' }}"><i class="nav-icon bi bi-layout-text-window-reverse"></i><p>Website Studio</p></a></li>
                                    @endcanFeature
                                    <li class="nav-item"><a href="{{ route('admin.form-builder.index') }}" class="nav-link {{ request()->routeIs('admin.form-builder.*') ? 'active' : '' }}"><i class="nav-icon bi bi-ui-checks"></i><p>Form Builder</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.workflows.index') }}" class="nav-link {{ request()->routeIs('admin.workflows.*') ? 'active' : '' }}"><i class="nav-icon bi bi-diagram-3-fill"></i><p>Workflow Builder</p></a></li>
                                </ul>
                            </li>
                        </ul>
                    </li>{{-- / Resources master --}}

                    {{-- ── Category: Features ── --}}
                    <li class="nav-cat-label">Features</li>

                    {{-- ══ MASTER: Communication & AI ══ --}}
                    @php
                        $hasAnyAI = auth()->user()?->user_type === 1 && (
                            tenant()?->hasFeature('ai_notices') || tenant()?->hasFeature('ai_attendance_insight')
                            || tenant()?->hasFeature('ai_fee_insight') || tenant()?->hasFeature('ai_exam_insight')
                            || tenant()?->hasFeature('ai_copilot') || tenant()?->hasFeature('ai_risk_analysis')
                            || tenant()?->hasFeature('ai_knowledge_base')
                        );
                        $hasComm = tenant()?->hasFeature('chat') || tenant()?->hasFeature('communication')
                            || $hasAnyAI || tenant()?->hasFeature('smart_triggers') || tenant()?->hasFeature('whatsapp_bot');
                        $grpComm = $secCommunication || $secAI || request()->is('admin/chat*')
                            || request()->routeIs('admin.smart-triggers.*') || request()->routeIs('admin.whatsapp-bot*');
                        try { $smartTriggerPendingCount = \App\Models\SmartTriggerInbox::where('status','pending')->count(); } catch (\Throwable $e) { $smartTriggerPendingCount = 0; }
                    @endphp
                    @if($hasComm)
                    <li class="nav-item nav-section master-section {{ $grpComm ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpComm ? 'active' : '' }}">
                            <i class="nav-icon bi bi-broadcast"></i>
                            <p><span class="nav-sec-title">Communication & AI</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            @canFeature('chat')
                            <li class="nav-item"><a href="{{ url('admin/chat') }}" class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i class="nav-icon bi bi-chat-dots-fill"></i><p>Messages</p></a></li>
                            @endcanFeature
                            @canFeature('communication')
                            @php $bcA = $secCommunication; @endphp
                            <li class="nav-item nav-section {{ $bcA ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $bcA ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-megaphone-fill"></i>
                                    <p><span class="nav-sec-title">Broadcasts</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item"><a href="{{ url('admin/communicate/notice_board') }}" class="nav-link {{ request()->is('admin/communicate/notice_board*') ? 'active' : '' }}"><i class="nav-icon bi bi-pin-angle-fill"></i><p>Notice Board</p></a></li>
                                    <li class="nav-item"><a href="{{ url('admin/communicate/send_email') }}" class="nav-link {{ request()->is('admin/communicate/send_email*') ? 'active' : '' }}"><i class="nav-icon bi bi-envelope-fill"></i><p>Email</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.communicate.send_sms') }}" class="nav-link {{ request()->is('admin/communicate/send-sms*') ? 'active' : '' }}"><i class="nav-icon bi bi-chat-dots-fill"></i><p>Bulk SMS @canFeature('ai_sms')<span class="badge ms-1" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;font-size:.6rem;padding:.15rem .4rem;border-radius:999px;">AI</span>@endcanFeature</p></a></li>
                                </ul>
                            </li>
                            @endcanFeature
                            @if($showWorkspaceModulesInSms)
                            @php $__feActive = request()->routeIs('admin.frontend.*'); @endphp
                            <li class="nav-item nav-section {{ $secWebsite ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $secWebsite ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-globe2"></i>
                                    <p><span class="nav-sec-title">Website</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item {{ $__feActive ? 'menu-open' : '' }}">
                                        <a href="#" class="nav-link {{ $__feActive ? 'active' : '' }}"><i class="nav-icon bi bi-globe2"></i><p>CMS / Frontend <i class="nav-arrow bi bi-chevron-right"></i></p></a>
                                        <ul class="nav nav-treeview">
                                            @foreach ([['admin.frontend.setting.index','bi-gear-fill','Settings'],['admin.frontend.menus.index','bi-list-ul','Menu'],['admin.frontend.page-section.index','bi-layout-split','Page Builder'],['admin.frontend.manage-page.index','bi-file-earmark-text-fill','Manage Pages'],['admin.frontend.testimonials.index','bi-chat-quote-fill','Testimonials'],['admin.frontend.faqs.index','bi-question-circle-fill','FAQs'],['admin.frontend.gallery-categories.index','bi-folder2-open','Gallery Categories'],['admin.frontend.galleries.index','bi-grid-3x3-gap-fill','Gallery'],['admin.frontend.news.index','bi-newspaper','News'],['admin.frontend.events.index','bi-calendar-event','Events']] as [$rn,$i,$l])
                                                <li class="nav-item"><a href="{{ route($rn, $rn==='admin.frontend.page-section.index' ? 'about' : []) }}" class="nav-link {{ request()->routeIs(str_replace('.index','.*',$rn)) ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                            @endforeach
                                        </ul>
                                    </li>
                                </ul>
                            </li>
                            @endif
                            @if($hasAnyAI)
                            <li class="nav-item nav-section {{ $secAI ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $secAI ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-robot"></i>
                                    <p><span class="nav-sec-title">AI Features</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @canFeature('ai_notices')<li class="nav-item"><a href="{{ route('admin.communicate.notice_board.ai.create') }}" class="nav-link {{ request()->routeIs('admin.communicate.notice_board.ai.*') ? 'active' : '' }}"><i class="nav-icon bi bi-megaphone"></i><p>Notice Generator</p></a></li>@endcanFeature
                                    @canFeature('ai_sms')<li class="nav-item"><a href="{{ route('admin.communicate.sms.ai.create') }}" class="nav-link {{ request()->routeIs('admin.communicate.sms.ai.*') ? 'active' : '' }}"><i class="nav-icon bi bi-chat-dots"></i><p>SMS Generator</p></a></li>@endcanFeature
                                    @canFeature('ai_homework')<li class="nav-item"><a href="{{ route('admin.homework.ai.create') }}" class="nav-link {{ request()->routeIs('admin.homework.ai.*') ? 'active' : '' }}"><i class="nav-icon bi bi-pencil-square"></i><p>Homework Generator</p></a></li>@endcanFeature
                                    @canFeature('ai_website_content')<li class="nav-item"><a href="{{ route('admin.frontend.ai.website-content.create') }}" class="nav-link {{ request()->routeIs('admin.frontend.ai.website-content.*') ? 'active' : '' }}"><i class="nav-icon bi bi-globe2"></i><p>Website Copy</p></a></li>@endcanFeature
                                    @if(tenant()?->hasFeature('ai_attendance_insight') || tenant()?->hasFeature('ai_fee_insight') || tenant()?->hasFeature('ai_exam_insight') || tenant()?->hasFeature('ai_risk_analysis'))
                                    <li class="nav-item"><a href="{{ route('admin.ai.insights-hub') }}" class="nav-link {{ request()->routeIs('admin.ai.insights-hub*') ? 'active' : '' }}"><i class="nav-icon bi bi-stars"></i><p>Insights Hub</p></a></li>
                                    @endif
                                    @canFeature('ai_attendance_insight')<li class="nav-item"><a href="{{ route('admin.attendance.ai-insight') }}" class="nav-link {{ request()->routeIs('admin.attendance.ai-insight*') ? 'active' : '' }}"><i class="nav-icon bi bi-calendar-check"></i><p>Attendance Insight</p></a></li>@endcanFeature
                                    @canFeature('ai_fee_insight')<li class="nav-item"><a href="{{ route('admin.fee.ai-insight') }}" class="nav-link {{ request()->routeIs('admin.fee.ai-insight*') ? 'active' : '' }}"><i class="nav-icon bi bi-cash-coin"></i><p>Fee Insight</p></a></li>@endcanFeature
                                    @canFeature('ai_exam_insight')<li class="nav-item"><a href="{{ route('admin.examination.ai-insight') }}" class="nav-link {{ request()->routeIs('admin.examination.ai-insight*') ? 'active' : '' }}"><i class="nav-icon bi bi-mortarboard"></i><p>Exam Insight</p></a></li>@endcanFeature
                                    @canFeature('ai_risk_analysis')<li class="nav-item"><a href="{{ route('admin.ai.risk-analysis') }}" class="nav-link {{ request()->routeIs('admin.ai.risk-analysis*') ? 'active' : '' }}"><i class="nav-icon bi bi-shield-exclamation"></i><p>Risk Analysis</p></a></li>@endcanFeature
                                    @canFeature('ai_copilot')<li class="nav-item"><a href="{{ route('admin.ai.copilot') }}" class="nav-link {{ request()->routeIs('admin.ai.copilot*') ? 'active' : '' }}"><i class="nav-icon bi bi-robot"></i><p>Shikshara Copilot</p></a></li>@endcanFeature
                                    @canFeature('ai_knowledge_base')<li class="nav-item"><a href="{{ route('admin.ai.knowledge-base') }}" class="nav-link {{ request()->routeIs('admin.ai.knowledge-base*') ? 'active' : '' }}"><i class="nav-icon bi bi-journal-bookmark"></i><p>Knowledge Base</p></a></li>@endcanFeature
                                </ul>
                            </li>
                            @endif
                            @canFeature('smart_triggers')
                            @php $secSmartTriggers = request()->routeIs('admin.smart-triggers.*'); @endphp
                            <li class="nav-item nav-section {{ $secSmartTriggers ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $secSmartTriggers ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-lightning-charge-fill"></i>
                                    <p><span class="nav-sec-title">Smart Triggers</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item"><a href="{{ route('admin.smart-triggers.index') }}" class="nav-link {{ request()->routeIs('admin.smart-triggers.index') || request()->routeIs('admin.smart-triggers.create') || request()->routeIs('admin.smart-triggers.edit') ? 'active' : '' }}"><i class="nav-icon bi bi-sliders"></i><p>Manage Rules</p></a></li>
                                    <li class="nav-item"><a href="{{ route('admin.smart-triggers.inbox.index') }}" class="nav-link {{ request()->routeIs('admin.smart-triggers.inbox.*') ? 'active' : '' }}"><i class="nav-icon bi bi-inbox-fill"></i><p>AI Inbox @if(($smartTriggerPendingCount??0)>0)<span class="badge badge-warning right" style="font-size:9px;padding:2px 6px;border-radius:10px;background:#d97706;color:#fff;margin-left:4px;">{{ $smartTriggerPendingCount }}</span>@endif</p></a></li>
                                </ul>
                            </li>
                            @endcanFeature
                            @canFeature('whatsapp_bot')
                            <li class="nav-item"><a href="{{ route('admin.whatsapp-bot.index') }}" class="nav-link {{ request()->routeIs('admin.whatsapp-bot*') ? 'active' : '' }}"><i class="nav-icon bi bi-whatsapp"></i><p>WhatsApp Bot</p></a></li>
                            @endcanFeature
                        </ul>
                    </li>{{-- / Communication & AI master --}}
                    @endif

                    {{-- ══ MASTER: Quiz Competition (second-to-last, addon gated) ══ --}}
                    @php
                        $adminQuizAddonActive = \App\Models\TenantAddon::forTenant((string) tenant('id'))
                            ->where('addon_slug', 'quiz_competition')->active()->exists();
                        $grpQuiz = request()->routeIs('admin.quiz.*');
                    @endphp
                    @if($adminQuizAddonActive)
                    <li class="nav-item nav-section master-section {{ $grpQuiz ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpQuiz ? 'active' : '' }}">
                            <i class="nav-icon bi bi-trophy-fill"></i>
                            <p><span class="nav-sec-title">Quiz Competition</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([
                                ['admin.quiz.settings.index',      'bi-gear-fill',          'Settings'],
                                ['admin.quiz.subjects.index',      'bi-list-check',         'Subjects'],
                                ['admin.quiz.competitions.index',  'bi-trophy-fill',        'Competitions'],
                                ['admin.quiz.leaderboards.index',  'bi-bar-chart-fill',     'Leaderboards'],
                                ['admin.quiz.attempts.index',      'bi-flag-fill',          'Attempts'],
                                ['admin.quiz.anti-cheat.index',    'bi-shield-exclamation', 'Anti-Cheat'],
                                ['admin.quiz.analytics.index',     'bi-graph-up-arrow',     'Analytics'],
                                ['admin.quiz.readiness.index',     'bi-check2-circle',      'Readiness'],
                            ] as [$rn,$ic,$lb])
                                <li class="nav-item"><a href="{{ route($rn) }}" class="nav-link {{ request()->routeIs(str_replace('.index','.*',$rn)) ? 'active' : '' }}"><i class="nav-icon bi {{ $ic }}"></i><p>{{ $lb }}</p></a></li>
                            @endforeach
                        </ul>
                    </li>{{-- / Quiz master --}}
                    @endif

                    {{-- ── Category: System ── --}}
                    <li class="nav-cat-label">System</li>

                    {{-- ══ MASTER: Settings & Account ══ --}}
                    @php $grpSettings = $secSupport || $secSettings || $secAccount; @endphp
                    <li class="nav-item nav-section master-section {{ $grpSettings ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $grpSettings ? 'active' : '' }}">
                            <i class="nav-icon bi bi-gear-fill"></i>
                            <p><span class="nav-sec-title">Settings & Account</span></p>
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="{{ route('admin.settings') }}" class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}"><i class="nav-icon bi bi-sliders"></i><p>School Settings</p></a></li>
                            @if(auth()->user()?->user_type === 1)
                                <li class="nav-item"><a href="{{ route('admin.import-hub.index') }}" class="nav-link {{ request()->routeIs('admin.import-hub.*') ? 'active' : '' }}"><i class="nav-icon bi bi-cloud-arrow-up-fill"></i><p>Import Hub <span style="font-size:9px;padding:2px 6px;border-radius:10px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;margin-left:4px;">AI</span></p></a></li>
                            @endif
                            <li class="nav-item"><a href="{{ route('admin.user-login-logs.index') }}" class="nav-link {{ request()->routeIs('admin.user-login-logs.*') ? 'active' : '' }}"><i class="nav-icon bi bi-clock-history"></i><p>User Login Log</p></a></li>
                            <li class="nav-item"><a href="{{ route('admin.activity-logs.index') }}" class="nav-link {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}"><i class="nav-icon bi bi-shield-check-fill"></i><p>Activity Audit Log</p></a></li>
                            <li class="nav-item nav-section {{ $secSupport ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $secSupport ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-life-preserver"></i>
                                    <p><span class="nav-sec-title">Support</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @php
                                        $__hasPendingReq = \App\Models\ImpersonationRequest::where('tenant_id', auth()->user()->tenant_id ?? '')
                                            ->where('status', 'pending')->where('expires_at', '>', now())->exists();
                                    @endphp
                                    <li class="nav-item"><a href="{{ route('admin.support-access.index') }}" class="nav-link {{ request()->routeIs('admin.support-access.*') ? 'active' : '' }}"><i class="nav-icon bi bi-headset"></i><p>Request Support @if($__hasPendingReq)<span class="badge badge-warning right" style="font-size:9px;padding:2px 6px;border-radius:10px;background:#d97706;color:#fff;margin-left:4px;">Pending</span>@endif</p></a></li>
                                </ul>
                            </li>
                            <li class="nav-item nav-section {{ $secAccount ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $secAccount ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-circle"></i>
                                    <p><span class="nav-sec-title">Account</span></p>
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach ([['admin/account','bi-person-circle','My Account','admin/account*'],['admin/profile/change_password','bi-shield-lock-fill','Change Password','admin/profile/change_password*']] as [$u,$i,$l,$m])
                                        <li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                    @endforeach
                                </ul>
                            </li>
                        </ul>
                    </li>{{-- / Settings & Account master --}}

                @endif {{-- /admin --}}

                {{-- ══════════════════════════════════════════════════════
                     EMPLOYEE (user_type = 2)
                     Single dashboard, items gated by AccessRole permissions.
                     School admin (type=1) never enters this block.
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 2)
                    {{-- Dashboard — always visible --}}
                    <li class="nav-header">School Hub</li>
                    <li class="nav-item">
                        <a href="{{ url('admin/dashboard') }}"
                            class="nav-link {{ request()->is('admin/dashboard') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    {{-- Students --}}
                    @if ($__u->canAccess('students_records') || $__u->canAccess('student_add_update'))
                        <li class="nav-header">Students</li>
                        @if ($__u->canAccess('student_add_update'))
                            @php $admE = request()->is(['admin/students/create','admin/admission*']); @endphp
                            <li class="nav-item {{ $admE ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $admE ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-pen-fill"></i>
                                    <p>Admission <i class="nav-arrow bi bi-chevron-right"></i></p>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item">
                                        <a href="{{ url('admin/students/create') }}"
                                            class="nav-link {{ request()->is('admin/students/create') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-person-plus-fill"></i>
                                            <p>Create Admission</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/admission/multi-class') }}"
                                            class="nav-link {{ request()->is('admin/admission/multi-class*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-diagram-3-fill"></i>
                                            <p>Multi Class</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/admission/import') }}"
                                            class="nav-link {{ request()->is('admin/admission/import*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-upload"></i>
                                            <p>Import Students</p>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                        @if ($__u->canAccess('students_records'))
                            <li class="nav-item">
                                <a href="{{ url('admin/students') }}"
                                    class="nav-link {{ request()->is('admin/students') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-mortarboard-fill"></i>
                                    <p>Student List</p>
                                </a>
                            </li>
                        @endif
                    @endif

                    {{-- Staff --}}
                    @if ($__u->canAccess('all_staffs') || $__u->canAccess('staff_assigned'))
                        <li class="nav-item">
                            <a href="{{ url('admin/employees') }}"
                                class="nav-link {{ request()->is('admin/employees') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-people-fill"></i>
                                <p>Staff List</p>
                            </a>
                        </li>
                    @endif

                    {{-- Academics --}}
                    @if ($__u->canAccess('section') || $__u->canAccess('subjects') || $__u->canAccess('routine'))
                        <li class="nav-header">Academics</li>
                        @php $acaE = request()->is(['admin/classes*','admin/section*','admin/subject*','admin/class_timetable*']); @endphp
                        <li class="nav-item {{ $acaE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $acaE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-journal-bookmark-fill"></i>
                                <p>Classes & Subjects <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @if ($__u->canAccess('section'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/classes') }}"
                                            class="nav-link {{ request()->is('admin/classes*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-building"></i>
                                            <p>Classes</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/sections') }}"
                                            class="nav-link {{ request()->is('admin/sections*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-grid"></i>
                                            <p>Sections</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('subjects'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/subjects') }}"
                                            class="nav-link {{ request()->is('admin/subjects*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-journal-bookmark-fill"></i>
                                            <p>Subjects</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('routine'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/class_timetables') }}"
                                            class="nav-link {{ request()->is('admin/class_timetables*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-calendar3-week"></i>
                                            <p>Timetable</p>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    {{-- ── Examination (V2 engine) — the same seven items staff see ──── --}}
                    @if ($__u->canAccessAny(['exams', 'result']))
                        @php
                            $v2E   = request()->is('admin/assessment*');
                            $v2SegE = request()->segment(3);
                            $v2KeyE = match (true) {
                                $v2SegE === 'dashboard'                      => 'dashboard',
                                $v2SegE === 'marks'                          => 'marks',
                                $v2SegE === 'schedule'                       => 'schedule',
                                $v2SegE === 'results'                        => 'results',
                                in_array($v2SegE, ['reports', 'transcript'])  => 'reports',
                                in_array($v2SegE, ['analytics', 'ledger'])    => 'analytics',
                                str_starts_with((string) $v2SegE, 'setup')    => 'setup',
                                default                                      => 'index',
                            };
                        @endphp
                        <li class="nav-item {{ $v2E ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $v2E ? 'active' : '' }}">
                                <i class="nav-icon bi bi-clipboard2-check-fill"></i>
                                <p>Examination <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([
                                    ['dashboard', 'admin.assessment.dashboard', 'bi-speedometer2',      'Dashboard'],
                                    ['index',     'admin.assessment.index',     'bi-clipboard2-check',  'Assessments'],
                                    ['marks',     'admin.assessment.marks',     'bi-pencil-fill',       'Marks & Evaluation'],
                                    ['results',   'admin.assessment.results',   'bi-patch-check-fill',  'Results'],
                                    ['reports',   'admin.assessment.reports',   'bi-file-earmark-text', 'Reports'],
                                    ['analytics', 'admin.assessment.analytics', 'bi-graph-up-arrow',    'Analytics'],
                                ] as [$k,$r,$i,$l])
                                    <li class="nav-item"><a href="{{ route($r) }}" class="nav-link {{ $v2E && $v2KeyE === $k ? 'active' : '' }}"><i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p></a></li>
                                @endforeach
                                @can('manage-assessment-configuration')
                                    <li class="nav-item"><a href="{{ route('admin.assessment.setup') }}" class="nav-link {{ $v2E && $v2KeyE === 'setup' ? 'active' : '' }}"><i class="nav-icon bi bi-sliders"></i><p>Setup</p></a></li>
                                @endcan
                            </ul>
                        </li>
                    @endif

                    {{-- Exam Master (Legacy V1) — still live; CAS, report templates and the
                         family portal have not migrated, so nothing is retired here. --}}
                    @if ($__u->canAccess('result'))
                        @php
                            $exE = request()->is('admin/examination*') || request()->is('admin/cas*');
                            $exMasterE = request()->is(['admin/examination/exam*', 'admin/examination/exam_term*', 'admin/examination/exam_hall*', 'admin/examination/mark_distribution*']);
                            $exScheduleE = request()->is(['admin/examination/schedule_list*', 'admin/examination/exam_schedule*', 'admin/examination/he_exam_schedule*']);
                            $exMarksE = request()->is(['admin/examination/marks_register*', 'admin/examination/generate_position*', 'admin/examination/marks_grade*']);
                        @endphp
                        <li class="nav-item {{ $exE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $exE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-archive"></i>
                                <p>Exam Master (Legacy) <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item {{ $exMasterE ? 'menu-open' : '' }}"><a href="#" class="nav-link {{ $exMasterE ? 'active' : '' }}"><i class="nav-icon bi bi-flask-fill"></i><p>Exam <i class="nav-arrow bi bi-chevron-right"></i></p></a><ul class="nav nav-treeview">@foreach ([['admin/examination/exam_term', 'Exam Term'], ['admin/examination/exam_hall', 'Exam Hall'], ['admin/examination/mark_distribution', 'Distribution'], ['admin/examination/exam/list', 'Exam Setup']] as [$u, $l])<li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>@endforeach</ul></li>
                                <li class="nav-item {{ $exScheduleE ? 'menu-open' : '' }}"><a href="#" class="nav-link {{ $exScheduleE ? 'active' : '' }}"><i class="nav-icon bi bi-hourglass-split"></i><p>Exam Schedule <i class="nav-arrow bi bi-chevron-right"></i></p></a><ul class="nav nav-treeview">@foreach ([['admin/examination/schedule_list', 'Schedule'], ['admin/examination/exam_schedule', 'Add Schedule']] as [$u, $l])<li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>@endforeach</ul></li>
                                <li class="nav-item {{ $exMarksE ? 'menu-open' : '' }}"><a href="#" class="nav-link {{ $exMarksE ? 'active' : '' }}"><i class="nav-icon bi bi-pencil-fill"></i><p>Marks <i class="nav-arrow bi bi-chevron-right"></i></p></a><ul class="nav nav-treeview">@foreach ([['admin/examination/marks_register', 'Mark Entries'], ['admin/examination/generate_position', 'Generate Position'], ['admin/examination/grading-system', 'Grading System'], ['admin/examination/ledger', 'Detail Ledger'], ['admin/examination/ledger/analysis', 'Result Analysis'], ['admin/examination/ledger/comparative', 'Comparative'], ['admin/report-card/print', 'Report Cards']] as [$u, $l])<li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>@endforeach</ul></li>
                                @php $casE = request()->is('admin/cas*'); @endphp
                                <li class="nav-item {{ $casE ? 'menu-open' : '' }}"><a href="#" class="nav-link {{ $casE ? 'active' : '' }}"><i class="nav-icon bi bi-ui-checks-grid"></i><p>CAS Assessment <i class="nav-arrow bi bi-chevron-right"></i></p></a><ul class="nav nav-treeview">@foreach ([['admin/cas/curriculum', 'Curriculum'], ['admin/cas/assess', 'Assessment Entry'], ['admin/cas/remedial', 'Remedial Worklist'], ['admin/cas/report/unit-sheet', 'Unit Records'], ['admin/cas/report/progress', 'Progress Reports'], ['admin/cas/settings', 'CAS Settings']] as [$u, $l])<li class="nav-item"><a href="{{ url($u) }}" class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}"><i class="nav-icon bi bi-dot"></i><p>{{ $l }}</p></a></li>@endforeach</ul></li>
                            </ul>
                        </li>
                    @endif

                    {{-- Homework / Assignments --}}
                    @if ($__u->canAccess('homework'))
                        @php $hwE = request()->is('admin/homework*') || request()->is('admin/assignments*'); @endphp
                        <li class="nav-item {{ $hwE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $hwE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-journal-text"></i>
                                <p>Tasks <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/homework/homework', 'bi-pencil-fill', 'Homework'], ['admin/assignments', 'bi-clipboard2-data-fill', 'Assignments'], ['admin/homework/homework_report', 'bi-bar-chart-line-fill', 'HW Report'], ['admin/assignments-report', 'bi-graph-up-arrow', 'Assignment Report']] as [$u, $i, $l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}"
                                            class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i>
                                            <p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- Attendance --}}
                    @if ($__u->canAccess('daily_attendance') || $__u->canAccess('group_attendance'))
                        @php $atE = request()->is('admin/attendance*'); @endphp
                        <li class="nav-item {{ $atE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $atE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-person-check"></i>
                                <p>Attendance <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/attendance/student_attendance', 'bi-calendar-check', 'Student Attendance'], ['admin/attendance/attendance_report', 'bi-bar-chart-line-fill', 'Report']] as [$u, $i, $l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}"
                                            class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i>
                                            <p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- Fee Management --}}
                    @if ($__u->canAccess('fee_collection') || $__u->canAccess('fee_report'))
                        <li class="nav-header">Finance</li>
                        @php $feE = request()->is(['admin/fee*','admin/fee_type*','admin/fee_group*']); @endphp
                        <li class="nav-item {{ $feE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $feE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-cash-coin"></i>
                                <p>Fee Management <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @if ($__u->canAccess('fee_collection'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee/list') }}"
                                            class="nav-link {{ request()->is('admin/fee/list*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-receipt-cutoff"></i>
                                            <p>Student Fees</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee/add') }}"
                                            class="nav-link {{ request()->is('admin/fee/add*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-plus-circle-fill"></i>
                                            <p>Assign Fee</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('fee_report'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee/report') }}"
                                            class="nav-link {{ request()->is('admin/fee/report*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-bar-chart-line-fill"></i>
                                            <p>Payment Report</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('fee_type_manage'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee_type/list') }}"
                                            class="nav-link {{ request()->is('admin/fee_type*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-tags-fill"></i>
                                            <p>Fee Types</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('fee_group_manage'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee_group/list') }}"
                                            class="nav-link {{ request()->is('admin/fee_group*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-collection-fill"></i>
                                            <p>Fee Groups</p>
                                        </a>
                                    </li>
                                @endif
                                {{-- Other Collections hub (Hostel / Transport / Coaching / Canteen) --}}
                                <li class="nav-item">
                                    <a href="{{ route('admin.fee.other') }}"
                                        class="nav-link {{ request()->routeIs('admin.fee.other*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-grid-1x2-fill"></i>
                                        <p>Other Collections</p>
                                    </a>
                                </li>
                                {{-- Recurring Billing --}}
                                <li class="nav-item">
                                    <a href="{{ route('admin.fee.recurring') }}"
                                        class="nav-link {{ request()->routeIs('admin.fee.recurring*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-arrow-repeat"></i>
                                        <p>Recurring Billing</p>
                                    </a>
                                </li>
                                {{-- Invoices --}}
                                <li class="nav-item">
                                    <a href="{{ route('admin.fee.invoices') }}"
                                        class="nav-link {{ request()->routeIs('admin.fee.invoices') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-file-earmark-text-fill"></i>
                                        <p>Invoices</p>
                                    </a>
                                </li>
                                {{-- Scholarships --}}
                                <li class="nav-item">
                                    <a href="{{ route('admin.scholarship.index') }}"
                                        class="nav-link {{ request()->routeIs('admin.scholarship.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-award-fill"></i>
                                        <p>Scholarships</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    {{-- Library --}}
                    @if ($__u->canAccess('library'))
                        <li class="nav-header">Operations</li>
                        @php $lbE = request()->is('admin/library*'); @endphp
                        <li class="nav-item {{ $lbE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $lbE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-book-fill"></i>
                                <p>Library <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/library', 'bi-speedometer2', 'Dashboard'], ['admin/library/book/list', 'bi-journals', 'Books'], ['admin/library/issue/list', 'bi-journal-arrow-up', 'Issue / Return'], ['admin/library/member/history', 'bi-clock-history', 'Member History'], ['admin/library/fine/list', 'bi-cash-coin', 'Fines']] as [$u, $i, $l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}"
                                            class="nav-link {{ request()->is($u) || ($u !== 'admin/library' && request()->is($u . '*')) ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i>
                                            <p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- Communication (gated: chat + communication features) --}}
                    @if (($__u->canAccess('notice_board') || $__u->canAccess('notification') || $__u->canAccess('send_sms')) && (tenant()->hasFeature('chat') || tenant()->hasFeature('communication')))
                        <li class="nav-header">Communication</li>
                        @if(tenant()->hasFeature('chat'))
                        <li class="nav-item">
                            <a href="{{ url('admin/chat') }}"
                                class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-chat-dots-fill"></i>
                                <p>Messages</p>
                            </a>
                        </li>
                        @endif
                        @if ($__u->canAccess('notice_board') && tenant()->hasFeature('communication'))
                            <li class="nav-item">
                                <a href="{{ url('admin/communicate/notice_board') }}"
                                    class="nav-link {{ request()->is('admin/communicate/notice_board*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-pin-angle-fill"></i>
                                    <p>Notice Board</p>
                                </a>
                            </li>
                        @endif
                    @endif

                    {{-- Reports --}}
                    @if ($__u->canAccess('daily_report') || $__u->canAccess('analytics'))
                        <li class="nav-header">Reports</li>
                        @if ($__u->canAccess('daily_report'))
                            <li class="nav-item">
                                <a href="{{ url('admin/report/daily') }}"
                                    class="nav-link {{ request()->is('admin/report/daily*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-file-earmark-bar-graph-fill"></i>
                                    <p>Daily Report</p>
                                </a>
                            </li>
                        @endif
                        @if ($__u->canAccess('analytics'))
                            <li class="nav-item">
                                <a href="{{ url('admin/analytics') }}"
                                    class="nav-link {{ request()->is('admin/analytics*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-graph-up-arrow"></i>
                                    <p>Analytics</p>
                                </a>
                            </li>
                        @endif
                    @endif
                    @php
                        $teacherQuizAddonActive = (int) ($__u->user_type ?? 0) === 2
                            && \App\Models\TenantAddon::forTenant((string) tenant('id'))
                                ->where('addon_slug', 'quiz_competition')
                                ->active()
                                ->exists();
                    @endphp
                    @if($teacherQuizAddonActive)
                        <li class="nav-header">Quiz</li>
                        <li class="nav-item">
                            <a href="{{ route('sms.teacher.quiz.analytics.index') }}"
                                class="nav-link {{ request()->routeIs('sms.teacher.quiz.analytics.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-graph-up-arrow"></i>
                                <p>Quiz Analytics</p>
                            </a>
                        </li>
                    @endif

                    {{-- Account — always visible --}}
                    <li class="nav-header">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('sms.employee.leaves') }}"
                            class="nav-link {{ request()->routeIs('sms.employee.leaves*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-calendar2-check-fill"></i>
                            <p>My Leave Request</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('sms.employee.account') }}"
                            class="nav-link {{ request()->routeIs('sms.employee.account*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-person-circle"></i>
                            <p>My Account</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('sms.employee.password') }}"
                            class="nav-link {{ request()->routeIs('sms.employee.password*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-shield-lock-fill"></i>
                            <p>Change Password</p>
                        </a>
                    </li>
                @endif

                {{-- ══════════════════════════════════════════════════════
                     STUDENT (3)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 3)
                    <li class="nav-header">Main</li>
                    @foreach ([
        ['sms/student/dashboard', 'bi-speedometer2', 'Dashboard', 'sms/student/dashboard'],
        ['sms/student/my_subject', 'bi-journal-bookmark-fill', 'My Subjects', 'sms/student/my_subject*'],
        ['sms/student/my_timetable', 'bi-calendar3-week', 'My Timetable', 'sms/student/my_timetable*'],
        ['sms/student/my_exam_timetable', 'bi-calendar-event-fill', 'Exam Timetable', 'sms/student/my_exam_timetable*'],
        ['sms/student/my_exam_result', 'bi-award-fill', 'Exam Results', 'sms/student/my_exam_result*'],
        ['sms/student/my_attendance', 'bi-calendar-check', 'My Attendance', 'sms/student/my_attendance*'],
        ['sms/student/my_notice_board', 'bi-pin-angle-fill', 'Notice Board', 'sms/student/my_notice_board*'],
        ['student/my_homework', 'bi-pencil-square', 'My Homework', 'student/my_homework*'],
        ['student/my_submitted_homework', 'bi-check2-square', 'Submitted HW', 'student/my_submitted_homework*'],
        ['student/my_assignments', 'bi-clipboard2-data-fill', 'My Assignments', 'student/my_assignments*'],
        ['student/my_submitted_assignments', 'bi-clipboard2-check-fill', 'Submitted Assignments', 'student/my_submitted_assignments*'],
        ['sms/student/my_fees', 'bi-cash-coin', 'My Fees', 'sms/student/my_fees*'],
        ['sms/student/my_calender', 'bi-calendar3', 'My Calendar', 'sms/student/my_calender*'],
    ] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    @php
                        $quizAddonActive = \App\Models\TenantAddon::forTenant((string) tenant('id'))
                            ->where('addon_slug', 'quiz_competition')
                            ->active()
                            ->exists();
                        // Quiz is a Grade 1-10 product — hidden for pre-primary, higher-ed and
                        // unassigned students, and for grades/classes the admin disabled in Quiz Settings.
                        $quizGradeEligible = $quizAddonActive
                            && app(\App\Services\Quiz\QuizAccessService::class)->studentEligible(auth()->user());
                    @endphp
                    @if($quizGradeEligible)
                        @php $grpStudentQuiz = request()->routeIs('sms.student.quiz.*'); @endphp
                        <li class="nav-item nav-section {{ $grpStudentQuiz ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $grpStudentQuiz ? 'active' : '' }}">
                                <i class="nav-icon bi bi-trophy-fill"></i>
                                <p><span class="nav-sec-title">Quiz</span></p>
                                <i class="nav-arrow bi bi-chevron-right"></i>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([
                                    ['sms.student.quiz.practice.index',     'sms.student.quiz.practice.*',     'bi-lightning-charge-fill', 'Practice'],
                                    ['sms.student.quiz.competitions.index', 'sms.student.quiz.competitions.*', 'bi-trophy-fill',           'Competitions'],
                                    ['sms.student.quiz.leaderboards.index', 'sms.student.quiz.leaderboards.*', 'bi-bar-chart-fill',        'Leaderboard'],
                                    ['sms.student.quiz.analytics.index',    'sms.student.quiz.analytics.*',    'bi-graph-up-arrow',        'Analytics'],
                                ] as [$rn, $pat, $ic, $lb])
                                    <li class="nav-item"><a href="{{ route($rn) }}" class="nav-link {{ request()->routeIs($pat) ? 'active' : '' }}"><i class="nav-icon bi {{ $ic }}"></i><p>{{ $lb }}</p></a></li>
                                @endforeach
                            </ul>
                        </li>
                    @endif
                    <li class="nav-header">Library</li>
                    @foreach ([['sms/student/library/my_books', 'bi-book-fill', 'My Books', 'sms/student/library/my_books*'], ['sms/student/library/my_fines', 'bi-cash-coin', 'Library Fines', 'sms/student/library/my_fines*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    @php
                        // Transport / Hostel / Health appear only when the admin has
                        // actually assigned this student — keeps the student menu minimal.
                        $__stuId = $__u->id;
                        $__hasTransport = tenant()->hasFeature('transport')
                            && \App\Models\BusAllotment::where('student_id', $__stuId)->where('status', 1)->exists();
                        $__hasHostel = tenant()->hasFeature('hostel')
                            && \App\Models\HostelAllotment::where('student_id', $__stuId)->where('status', 'Active')->exists();
                        $__hasHealth = tenant()->hasFeature('health')
                            && \App\Models\StudentHealthRecord::where('student_id', $__stuId)->exists();
                    @endphp
                    @if($__hasTransport)
                    <li class="nav-header">Transport</li>
                    <li class="nav-item"><a href="{{ url('sms/student/my_transport') }}" class="nav-link {{ request()->is('sms/student/my_transport*') ? 'active' : '' }}"><i class="nav-icon bi bi-bus-front-fill"></i><p>My Transport</p></a></li>
                    @endif
                    @if($__hasHostel)
                    <li class="nav-header">Hostel</li>
                    <li class="nav-item"><a href="{{ url('sms/student/my_hostel') }}" class="nav-link {{ request()->is('sms/student/my_hostel*') ? 'active' : '' }}"><i class="nav-icon bi bi-house-fill"></i><p>My Hostel</p></a></li>
                    @endif
                    @if($__hasHealth)
                    <li class="nav-header">Health</li>
                    <li class="nav-item"><a href="{{ url('sms/student/my_health') }}" class="nav-link {{ request()->is('sms/student/my_health*') ? 'active' : '' }}"><i class="nav-icon bi bi-heart-pulse-fill"></i><p>My Health</p></a></li>
                    @endif
                    @if(tenant()->hasFeature('chat'))
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    @endif
                    <li class="nav-item"><a href="{{ route('admin.notifications.index') }}"
                            class="nav-link {{ request()->routeIs('admin.notifications*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-bell-fill"></i>
                            <p>Notifications</p>
                        </a></li>
                    <li class="nav-header">Account</li>
                    @foreach ([['sms/student/account', 'bi-person-circle', 'My Account', 'sms/student/account*'], ['sms/student/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'sms/student/profile/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                {{-- ══════════════════════════════════════════════════════
                     PARENT (4)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 4)
                    <li class="nav-header">Main</li>
                    @foreach ([['sms/parent/dashboard', 'bi-speedometer2', 'Dashboard', 'sms/parent/dashboard'], ['sms/parent/my_student', 'bi-people-fill', 'My Children', 'sms/parent/my_student*'], ['sms/parent/my_notice_board', 'bi-pin-angle-fill', 'Notice Board', 'sms/parent/my_notice_board*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    @if(tenant()->hasFeature('transport') || tenant()->hasFeature('hostel') || tenant()->hasFeature('health'))
                    <li class="nav-header">Services</li>
                    @if(tenant()->hasFeature('transport'))
                    <li class="nav-item"><a href="{{ url('sms/parent/my_student') }}" class="nav-link {{ request()->is('sms/parent/my_student/transport*') ? 'active' : '' }}"><i class="nav-icon bi bi-bus-front-fill"></i><p>Transport</p></a></li>
                    @endif
                    @if(tenant()->hasFeature('hostel'))
                    <li class="nav-item"><a href="{{ url('sms/parent/my_student') }}" class="nav-link {{ request()->is('sms/parent/my_student/hostel*') ? 'active' : '' }}"><i class="nav-icon bi bi-house-fill"></i><p>Hostel</p></a></li>
                    @endif
                    @if(tenant()->hasFeature('health'))
                    <li class="nav-item"><a href="{{ url('sms/parent/my_student') }}" class="nav-link {{ request()->is('sms/parent/my_student/health*') ? 'active' : '' }}"><i class="nav-icon bi bi-heart-pulse-fill"></i><p>Health</p></a></li>
                    @endif
                    @endif
                    @if(tenant()->hasFeature('chat'))
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    @endif
                    <li class="nav-item"><a href="{{ route('admin.notifications.index') }}"
                            class="nav-link {{ request()->routeIs('admin.notifications*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-bell-fill"></i>
                            <p>Notifications</p>
                        </a></li>
                    <li class="nav-header">Account</li>
                    @foreach ([['sms/parent/account', 'bi-person-circle', 'My Account', 'sms/parent/account*'], ['sms/parent/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'sms/parent/profile/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                {{-- ══════════════════════════════════════════════════════
                     ACCOUNTANT (5)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 5)
                    <li class="nav-header">Main</li>
                    <li class="nav-item"><a href="{{ url('accountant/dashboard') }}"
                            class="nav-link {{ request()->is('accountant/dashboard*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a></li>
                    <li class="nav-header">Fee Management</li>
                    @foreach ([['accountant/fee/list', 'bi-cash-coin', 'Fee Collection', 'accountant/fee*'], ['accountant/fee/report', 'bi-bar-chart-line-fill', 'Payment Report', 'accountant/fee/report*'], ['admin/library/fine/list', 'bi-book-half', 'Library Fines', 'admin/library/fine*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    @if(tenant()->hasFeature('chat'))
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    @endif
                    <li class="nav-header">Account</li>
                    @foreach ([['sms/employee/account', 'bi-person-circle', 'My Account', 'sms/employee/account*'], ['sms/employee/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'sms/employee/profile/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                {{-- ══════════════════════════════════════════════════════
                     LIBRARIAN (6)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 6)
                    <li class="nav-header">Main</li>
                    <li class="nav-item"><a href="{{ url('librarian/dashboard') }}"
                            class="nav-link {{ request()->is('librarian/dashboard*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a></li>
                    <li class="nav-header">Book Management</li>
                    @php $lbBA=request()->is('admin/library*'); @endphp
                    <li class="nav-item {{ $lbBA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $lbBA ? 'active' : '' }}"><i
                                class="nav-icon bi bi-book-fill"></i>
                            <p>Library <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/library', 'bi-speedometer2', 'Dashboard'], ['admin/library/book/list', 'bi-journals', 'Books'], ['admin/library/issue/list', 'bi-journal-arrow-up', 'Issue / Return'], ['admin/library/member/history', 'bi-clock-history', 'Member History'], ['admin/library/fine/list', 'bi-cash-coin', 'Fines'], ['admin/library/return_policy', 'bi-journal-text', 'Return Policy']] as [$u, $i, $l])
                                <li class="nav-item"><a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u) || ($u !== 'admin/library' && request()->is($u . '*')) ? 'active' : '' }}"><i
                                            class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a></li>
                            @endforeach
                        </ul>
                    </li>
                    @if(tenant()->hasFeature('chat'))
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    @endif
                    <li class="nav-header">Account</li>
                    @foreach ([['sms/employee/account', 'bi-person-circle', 'My Account', 'sms/employee/account*'], ['sms/employee/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'sms/employee/profile/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                @endif

                {{-- Sign Out --}}
                <li class="nav-item logout-item"
                    style="margin-top:10px;border-top:1px solid rgba(255,255,255,.07);padding-top:6px;">
                    <a href="{{ route('logout', ['subdomain' => tenant('subdomain')]) }}" class="nav-link"
                        onclick="event.preventDefault();document.getElementById('sidebar-logout-form').submit();">
                        <i class="nav-icon bi bi-box-arrow-right"></i>
                        <p>Sign Out</p>
                    </a>
                </li>

            </ul>
        </nav>
    </div>
</aside>

<form id="sidebar-logout-form" action="{{ route('logout', ['subdomain' => tenant('subdomain')]) }}" method="POST"
    class="d-none">@csrf</form>

{{-- ════════════════════════════════════════════════════════════════════
     SCRIPTS
     ════════════════════════════════════════════════════════════════════ --}}
<script>
    (function() {

        /* ── Clock ─────────────────────────────────────────────────────── */
        function tick() {
            var el = document.getElementById('hdr-clock');
            if (el) el.textContent = new Date().toLocaleTimeString('en-US', {
                timeZone: 'Asia/Kathmandu',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
        }
        tick();
        setInterval(tick, 1000);

        /* ── Dark Mode ─────────────────────────────────────────────────── */
        window.vsToggleDark = function() {
            var html = document.documentElement;
            var isDark = html.classList.toggle('dark');
            localStorage.setItem('vs_theme', isDark ? 'dark' : 'light');
            updateDarkIcons(isDark);
        };

        function updateDarkIcons(isDark) {
            var sun = document.getElementById('darkIcon-sun');
            var moon = document.getElementById('darkIcon-moon');
            if (sun && moon) {
                sun.style.display = isDark ? 'block' : 'none';
                moon.style.display = isDark ? 'none' : 'block';
            }
            var pIcon = document.getElementById('profileDarkIcon');
            var pLabel = document.getElementById('profileDarkLabel');
            var pSub = document.getElementById('profileDarkSub');
            if (pIcon) pIcon.innerHTML = isDark ? '<i class="bi bi-sun-fill"></i>' :
                '<i class="bi bi-moon-fill"></i>';
            if (pLabel) pLabel.textContent = isDark ? 'Light Mode' : 'Dark Mode';
            if (pSub) pSub.textContent = isDark ? 'Switch to light' : 'Switch appearance';
        }

        // Sync icons with current state on load
        document.addEventListener('DOMContentLoaded', function() {
            var isDark = document.documentElement.classList.contains('dark');
            updateDarkIcons(isDark);
        });

        /* ── Unread messages ───────────────────────────────────────────── */
        function fetchUnreadMessages() {
            fetch('{{ url('admin/chat/global-unread') }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(r => r.json())
                .then(res => {
                    var badge = document.getElementById('header_msg_badge');
                    var text = document.getElementById('header_msg_count_text');
                    var list = document.getElementById('header_msg_list');
                    if (!badge) return;
                    if (res.count > 0) {
                        badge.textContent = res.count > 99 ? '99+' : res.count;
                        badge.style.display = 'flex';
                        text.textContent = res.count + ' unread';
                    } else {
                        badge.style.display = 'none';
                        text.textContent = '0 unread';
                    }
                    list.innerHTML = res.html;
                }).catch(() => {});
        }

        /* ── Notifications ─────────────────────────────────────────────── */
        function fetchNotifications() {
            fetch('{{ route('admin.notifications.global') }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(r => r.json())
                .then(res => {
                    var badge = document.getElementById('header_notif_badge');
                    var list = document.getElementById('header_notif_list');
                    if (!badge) return;
                    if (res.count > 0) {
                        badge.textContent = res.count > 99 ? '99+' : res.count;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                    list.innerHTML = res.html;
                }).catch(() => {});
        }

        window.markAllNotifsRead = function() {
            fetch('{{ route('admin.notifications.mark_read') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            }).then(() => fetchNotifications()).catch(() => {});
        };

        document.addEventListener('DOMContentLoaded', function() {
            fetchUnreadMessages();
            fetchNotifications();
            setInterval(fetchUnreadMessages, 10000);
            setInterval(fetchNotifications, 30000);
            var msgBtn = document.getElementById('msgDropBtn');
            var notifBtn = document.getElementById('notifDropBtn');
            if (msgBtn) msgBtn.addEventListener('click', fetchUnreadMessages);
            if (notifBtn) notifBtn.addEventListener('click', fetchNotifications);
        });

    })();
</script>

<script>
(() => {
    const input = document.getElementById('globalSearchInput');
    const panel = document.getElementById('globalSearchPanel');
    if (!input || !panel) return;
    let timer;
    const escapeHtml = value => String(value ?? '').replace(/[&<>"]/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[ch]));
    const render = groups => {
        if (!groups.length) {
            panel.innerHTML = '<div class="global-search-empty">No matching records found.</div>';
            panel.classList.add('show');
            return;
        }
        panel.innerHTML = groups.map(group => `
            <div class="global-search-group">
                <div class="global-search-label">${escapeHtml(group.label)}</div>
                ${group.items.map(item => `
                    <a class="global-search-item" href="${escapeHtml(item.url)}">
                        <i class="bi ${escapeHtml(group.icon)}"></i>
                        <span><strong>${escapeHtml(item.title)}</strong><span>${escapeHtml(item.subtitle)}</span></span>
                    </a>
                `).join('')}
            </div>
        `).join('');
        panel.classList.add('show');
    };
    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { panel.classList.remove('show'); panel.innerHTML = ''; return; }
        timer = setTimeout(async () => {
            const response = await fetch(`{{ route('admin.global-search') }}?q=${encodeURIComponent(q)}`);
            const data = await response.json();
            render(data.groups || []);
        }, 180);
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('.global-search-wrap')) panel.classList.remove('show');
    });
})();
</script>

<script>
(() => {
    const input = document.getElementById('sidebarMenuSearch');
    const menu = document.querySelector('.sidebar-menu');
    if (!input || !menu) return;

    const norm = value => (value || '').toLowerCase().trim();
    input.addEventListener('input', () => {
        const query = norm(input.value);
        const topItems = [...menu.children].filter(el => el.matches('li'));

        if (!query) {
            topItems.forEach(item => {
                item.classList.remove('sidebar-filter-hidden');
                item.classList.remove('menu-open');
                item.querySelectorAll('.nav-treeview .nav-item').forEach(child => child.classList.remove('sidebar-filter-hidden'));
            });
            return;
        }

        topItems.forEach(item => {
            const ownText = norm(item.textContent);
            const children = [...item.querySelectorAll('.nav-treeview .nav-item')];
            let childMatched = false;

            children.forEach(child => {
                const matched = norm(child.textContent).includes(query);
                child.classList.toggle('sidebar-filter-hidden', !matched);
                if (matched) childMatched = true;
            });

            const matched = ownText.includes(query) || childMatched;
            item.classList.toggle('sidebar-filter-hidden', !matched);
            if (children.length) item.classList.toggle('menu-open', matched);
        });
    });
})();
</script>
