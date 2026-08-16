<!doctype html>
{{-- ═══════════════════════════════════════════════════════════════════
     Shikshara — School Management System
     Global Layout with Glassmorphism Design System
     Dark mode toggled via html.dark class (persisted in localStorage)
     ═══════════════════════════════════════════════════════════════════ --}}
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', (!empty($header_title) ? $header_title . ' — ' : '') . (tenant('name') ?? 'Shikshara'))</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="theme-color" content="#0D9488">

    {{-- ── Anti-flash dark mode script — MUST be first in <head> ──────── --}}
    <script>
        (function() {
            var saved = localStorage.getItem('vs_theme');
            var schoolDefault = @json(\App\Models\SiteSetting::get('default_theme', 'system'));
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && schoolDefault === 'dark') || (!saved && schoolDefault === 'system' && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    {{-- ── Fonts ──────────────────────────────────────────────────────────
         Clean, simple system font (Segoe UI / San Francisco / Arial). No
         external font download — renders instantly and works on any host,
         including shared hosting where Google Fonts may be blocked. --}}

    {{-- All fonts, icons, CSS and JS are now self-hosted from this domain —
         no external CDN calls, ideal for shared hosting behind Cloudflare. --}}

    {{-- ── Third-party CSS ──────────────────────────────────────────────────
         Only AdminLTE core stays render-blocking (it lays out the whole panel).
         Everything else — icon fonts + widget styles — loads NON-blocking
         (media=print → onload swap), so the page paints immediately instead of
         waiting on 7 external stylesheets. <noscript> keeps them for no-JS. --}}
    <link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}" />

    @php
        // apexcharts + jsvectormap CSS removed — confirmed unused across the app.
        // All CSS now self-hosted from public/vendor — ZERO external CDN loads.
        $deferredCss = [
            asset('vendor/css/overlayscrollbars.min.css'),
            asset('vendor/fontawesome/css/all.min.css'),
            asset('vendor/bootstrap-icons/bootstrap-icons.min.css'),
            asset('vendor/nepali-datepicker/nepali.datepicker.v5.0.6.min.css'),
            asset('vendor/css/select2.min.css'),
            // DataTables CSS removed — loaded per-page (only marksheet_template uses it).
        ];
    @endphp
    @foreach ($deferredCss as $css)
        <link rel="stylesheet" href="{{ $css }}" media="print" onload="this.media='all'" crossorigin="anonymous">
    @endforeach
    <noscript>
        @foreach ($deferredCss as $css)
            <link rel="stylesheet" href="{{ $css }}" crossorigin="anonymous">
        @endforeach
    </noscript>

    {{-- ════════════════════════════════════════════════════════════════
         GLOBAL GLASSMORPHISM DESIGN SYSTEM
         Covers entire page: body, cards, tables, inputs, modals, etc.
         Light mode: vibrant gradient bg + white-glass cards
         Dark mode : deep gradient bg + dark-glass cards
         ════════════════════════════════════════════════════════════════ --}}
    <style>
        /* ── Base font ─────────────────────────────────────────────────── */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body,
        html {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif !important;
        }

        /* ── CSS Custom Properties ─────────────────────────────────────── */
        :root {
            /* Fallback gradients — overridden by --admin-bg from superadmin theme settings */
            --vs-bg-light: linear-gradient(135deg, #f0d3bc 0%, #276862be 55%, #bfe2ea 100%);
            --vs-bg-dark: linear-gradient(135deg, #0f0c29 0%, #0d1b2a 45%, #0a2e2e 100%);
            /* ── Milky cool-grey glass — opaque enough to read text on ── */
            --vs-glass-bg: rgba(241, 245, 249, 0.54);
            --vs-glass-border: rgba(255, 255, 255, 0.65);
            --vs-glass-shadow: 0 20px 50px rgba(0, 0, 0, 0.28), 0 4px 14px rgba(0, 0, 0, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.72);
            /* ── Light-mode text defaults (dark text on light gradient bg) ── */
            --vs-text-primary: #1e293b;
            --vs-text-secondary: #475569;
            --vs-text-muted: #94a3b8;
            /* ── Inputs ── */
            --vs-input-bg: rgba(255, 255, 255, 0.75);
            --vs-input-border: rgba(148, 163, 184, 0.55);
            --vs-input-focus: rgba(6, 182, 212, 0.50);
            --vs-teal: #0D9488;
            --vs-cyan: #06B6D4;
            --vs-indigo: #3730A3;
        }

        html.dark {
            /* ── Dark-mode text overrides (white text on dark gradient bg) ── */
            --vs-text-primary: #e2e8f0;
            --vs-text-secondary: rgba(255, 255, 255, 0.75);
            --vs-text-muted: rgba(255, 255, 255, 0.50);
            --vs-input-bg: rgba(255, 255, 255, 0.09);
            --vs-input-border: rgba(255, 255, 255, 0.17);
            --vs-glass-bg: rgba(15, 20, 40, 0.68);
            --vs-glass-border: rgba(255, 255, 255, 0.11);
            --vs-glass-shadow: 0 20px 50px rgba(0, 0, 0, 0.55), 0 4px 14px rgba(0, 0, 0, 0.30), inset 0 1px 0 rgba(255, 255, 255, 0.07);
        }

        /* ── BODY: background — uses superadmin theme setting, falls back to gradient ── */
        body.layout-fixed,
        body {
            background: var(--admin-bg, var(--vs-bg-light)) !important;
            background-attachment: fixed !important;
            min-height: 100vh;
        }

        html.dark body.layout-fixed,
        html.dark body {
            background: var(--admin-bg, var(--vs-bg-dark)) !important;
            background-attachment: fixed !important;
        }

        /* ── App wrapper / content areas — transparent ─────────────────── */
        .app-main,
        .app-content,
        .content-wrapper,
        .app-content-header {
            background: transparent !important;
        }

        /* ── Global glass card — milky cool-grey surface ──────────────── */
        .card {
            background: var(--vs-glass-bg) !important;
            backdrop-filter: blur(22px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(22px) saturate(180%) !important;
            border: 1px solid var(--vs-glass-border) !important;
            box-shadow: var(--vs-glass-shadow) !important;
            border-radius: 16px !important;
            color: #1e293b !important;
            transition: box-shadow 0.3s ease, transform 0.2s ease;
        }

        html.dark .card {
            color: #e2e8f0 !important;
        }

        .card:hover {
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.32), 0 6px 18px rgba(0, 0, 0, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.70) !important;
            transform: translateY(-1px);
        }

        /* ── Card-scoped dark text — all content inside cards reads dark ── */
        .card h1, .card h2, .card h3, .card h4, .card h5, .card h6 {
            color: #0f172a !important;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.45);
        }

        html.dark .card h1, html.dark .card h2, html.dark .card h3,
        html.dark .card h4, html.dark .card h5, html.dark .card h6 {
            color: #f1f5f9 !important;
            text-shadow: none;
        }

        .card .form-label {
            color: #374151 !important;
            font-weight: 600 !important;
        }

        html.dark .card .form-label {
            color: rgba(255, 255, 255, 0.80) !important;
        }

        .card label,
        .card .small,
        .card small {
            color: #4b5563 !important;
        }

        html.dark .card label,
        html.dark .card .small,
        html.dark .card small {
            color: rgba(255, 255, 255, 0.65) !important;
        }

        .card .text-muted {
            color: #6b7280 !important;
        }

        html.dark .card .text-muted {
            color: rgba(255, 255, 255, 0.48) !important;
        }

        .card .text-dark,
        .card .fw-semibold {
            color: #111827 !important;
        }

        html.dark .card .text-dark,
        html.dark .card .fw-semibold {
            color: #f8fafc !important;
        }

        .card .text-secondary {
            color: #64748b !important;
        }

        html.dark .card .text-secondary {
            color: rgba(255, 255, 255, 0.55) !important;
        }

        .card-header {
            background: rgba(255, 255, 255, 0.40) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.55) !important;
            color: #0f172a !important;
            font-weight: 600;
            padding: 14px 18px !important;
            border-radius: 15px 15px 0 0 !important;
        }

        html.dark .card-header {
            background: rgba(255, 255, 255, 0.05) !important;
            color: #fff !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.09) !important;
        }

        .card-body {
            color: #1e293b !important;
        }

        html.dark .card-body {
            color: #e2e8f0 !important;
        }

        .card-footer {
            background: rgba(255, 255, 255, 0.32) !important;
            border-top: 1px solid rgba(255, 255, 255, 0.50) !important;
            color: #475569 !important;
            border-radius: 0 0 15px 15px !important;
        }

        html.dark .card-footer {
            background: rgba(255, 255, 255, 0.04) !important;
            color: rgba(255, 255, 255, 0.55) !important;
            border-top: 1px solid rgba(255, 255, 255, 0.09) !important;
        }

        .card-title,
        .card-text {
            color: #0f172a !important;
        }

        html.dark .card-title,
        html.dark .card-text {
            color: #f1f5f9 !important;
        }

        /* ── Bootstrap surfaces that hardcode a white/light background ──────
              In dark mode these stayed white while their text went light, so
              content showed as blank white blocks (list groups, "latest"
              panels, stepper pills, light wells). Make the surfaces follow the
              theme so the glass/dark background shows through and text reads. */
        html.dark .list-group,
        html.dark .list-group-item {
            background-color: transparent !important;
            border-color: rgba(255, 255, 255, 0.09) !important;
            color: var(--vs-text-secondary) !important;
        }
        html.dark .list-group-item-action:hover,
        html.dark .list-group-item-action:focus {
            background-color: rgba(255, 255, 255, 0.06) !important;
            color: #fff !important;
        }
        html.dark .bg-white   { background-color: rgba(255, 255, 255, 0.06) !important; }
        html.dark .bg-light   { background-color: rgba(255, 255, 255, 0.05) !important; }
        html.dark .border-light { border-color: rgba(255, 255, 255, 0.12) !important; }
        /* dropdowns / popovers also default to opaque white */
        html.dark .dropdown-menu {
            background-color: #16203a !important;
            border-color: rgba(255, 255, 255, 0.10) !important;
            color: var(--vs-text-primary) !important;
        }
        html.dark .dropdown-item { color: var(--vs-text-secondary) !important; }
        html.dark .dropdown-item:hover,
        html.dark .dropdown-item:focus {
            background-color: rgba(255, 255, 255, 0.07) !important;
            color: #fff !important;
        }

        /* ── Tables (default: white text on dark glass) ───────────────── */
        .table {
            color: var(--vs-text-primary) !important;
            border-color: rgba(255, 255, 255, 0.10) !important;
        }

        .table th,
        .table thead th {
            color: var(--vs-text-secondary) !important;
            background: rgba(255, 255, 255, 0.08) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
            font-size: .75rem !important;
            font-weight: 700 !important;
            letter-spacing: .06em !important;
            text-transform: uppercase !important;
            padding: 10px 14px !important;
            white-space: nowrap;
        }

        html.dark .table thead th {
            background: rgba(0, 0, 0, 0.20) !important;
        }

        .table td {
            border-color: rgba(255, 255, 255, 0.07) !important;
            vertical-align: middle;
            padding: 10px 14px !important;
            font-size: .84rem !important;
        }

        .table tbody tr { transition: background 0.15s; }

        .table tbody tr:hover td {
            background: rgba(255, 255, 255, 0.07) !important;
        }

        .table-striped>tbody>tr:nth-of-type(odd)>* {
            background: rgba(255, 255, 255, 0.04) !important;
            color: var(--vs-text-primary) !important;
        }

        .table-bordered {
            border-color: rgba(255, 255, 255, 0.10) !important;
        }

        /* ── Tables inside milky cards — switch to dark text ───────────── */
        .card .table {
            color: #1e293b !important;
            border-color: rgba(0, 0, 0, 0.07) !important;
        }

        .card .table th,
        .card .table thead th {
            color: #475569 !important;
            background: rgba(241, 245, 249, 0.60) !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08) !important;
        }

        .card .table td {
            color: #1e293b !important;
            border-color: rgba(0, 0, 0, 0.05) !important;
        }

        .card .table tbody tr:hover td {
            background: rgba(6, 182, 212, 0.07) !important;
        }

        .card .table-light,
        .card .table-light th {
            background: rgba(241, 245, 249, 0.70) !important;
            color: #475569 !important;
        }

        /* ── vs-table-head: custom thead row class (replaces table-light to avoid Bootstrap color conflicts) ── */
        .vs-table-head th {
            font-size: .75rem !important;
            font-weight: 700 !important;
            letter-spacing: .06em !important;
            text-transform: uppercase !important;
            padding: 10px 14px !important;
            white-space: nowrap;
            color: #475569 !important;
            background: rgba(241, 245, 249, 0.70) !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08) !important;
        }

        html.dark .vs-table-head th {
            color: rgba(255,255,255,0.60) !important;
            background: rgba(0,0,0,0.22) !important;
            border-bottom: 1px solid rgba(255,255,255,0.08) !important;
        }

        /* ── vs-page-title: dark-mode-safe page title ── */
        .vs-page-title { color: #0f172a; }
        html.dark .vs-page-title { color: #f1f5f9 !important; }

        /* ── Global text-dark fix for dark mode (Bootstrap overrides) ── */
        html.dark .text-dark { color: #f1f5f9 !important; }

        /* ═══════════════════════════════════════════════════════════════
           DARK MODE — comprehensive table fix
           Bootstrap 5 uses CSS custom properties (--bs-table-color,
           --bs-table-bg, etc.) that are set on the .table element and
           trickle down to every <td>/<th> via calc/inherit. We must
           override those vars at the .table level, THEN also hit the
           concrete property on every cell via Bootstrap's own selector.
           ═══════════════════════════════════════════════════════════════ */

        /* 1. Reset Bootstrap CSS variables on the table itself */
        html.dark .card .table {
            --bs-table-bg:            transparent;
            --bs-table-color:         #e2e8f0;
            --bs-table-striped-bg:    rgba(255,255,255,0.035);
            --bs-table-striped-color: #e2e8f0;
            --bs-table-hover-bg:      rgba(255,255,255,0.06);
            --bs-table-hover-color:   #e2e8f0;
            --bs-table-active-bg:     rgba(255,255,255,0.08);
            --bs-table-active-color:  #e2e8f0;
            --bs-table-border-color:  rgba(255,255,255,0.08);
            color: #e2e8f0 !important;
        }

        /* 2. Bootstrap 5's own cell selector — beat it with !important */
        html.dark .card .table > :not(caption) > * > * {
            color:            #e2e8f0 !important;
            background-color: transparent !important;
            border-color:     rgba(255,255,255,0.08) !important;
            box-shadow:       none !important;   /* kills Bootstrap's accent-bg inset shadow */
        }

        /* 3. thead */
        html.dark .card .table th,
        html.dark .card .table thead th,
        html.dark .card .table > thead > * > * {
            color:      rgba(255,255,255,0.65) !important;
            background: rgba(0,0,0,0.22) !important;
        }

        /* 4. Hover row */
        html.dark .card .table tbody tr:hover > * {
            color:            #f1f5f9 !important;
            background-color: rgba(255,255,255,0.06) !important;
        }

        /* 5. Child elements inside cells inherit the light color */
        html.dark .card .table td *              { color: inherit !important; }
        html.dark .card .table td .text-muted    { color: rgba(255,255,255,0.48) !important; }
        html.dark .card .table td .text-secondary{ color: rgba(255,255,255,0.50) !important; }
        html.dark .card .table td small,
        html.dark .card .table td .small         { color: rgba(255,255,255,0.58) !important; }
        html.dark .card .table td .badge         { color: initial !important; }
        html.dark .card .table td a:not(.btn)    { color: #67e8f9 !important; }

        /* 6. table-light thead / any leftover Bootstrap light variants */
        html.dark .card .table-light,
        html.dark .card .table-light th,
        html.dark .card thead.table-light,
        html.dark .card thead.table-light th     { background: rgba(0,0,0,0.22) !important; color: rgba(255,255,255,0.60) !important; border-color: rgba(255,255,255,0.08) !important; }

        /* ── Light mode: also lock down Bootstrap vars so they stay dark-text ── */
        .card .table {
            --bs-table-bg:            transparent;
            --bs-table-color:         #1e293b;
            --bs-table-striped-color: #1e293b;
            --bs-table-hover-color:   #1e293b;
            --bs-table-border-color:  rgba(0,0,0,0.06);
        }

        .card .table > :not(caption) > * > * {
            color:            #1e293b !important;
            background-color: transparent !important;
        }

        /* ── Reusable theme-aware surface panel ─────────────────────── */
        .ui-panel {
            --ui-panel-surface: rgba(255, 255, 255, .78);
            --ui-panel-head: rgba(255, 255, 255, .42);
            --ui-panel-border: rgba(255, 255, 255, .62);
            --ui-panel-text: #0f172a;
            --ui-panel-muted: #64748b;
            --ui-panel-input: rgba(255, 255, 255, .80);
            --ui-panel-hover: rgba(6, 182, 212, .08);
            background: var(--ui-panel-surface);
            border: 1px solid var(--ui-panel-border);
            border-radius: 16px;
            box-shadow: var(--vs-glass-shadow);
            backdrop-filter: blur(22px) saturate(180%);
            -webkit-backdrop-filter: blur(22px) saturate(180%);
            color: var(--ui-panel-text);
            overflow: hidden;
        }

        html.dark .ui-panel {
            --ui-panel-surface: rgba(15, 20, 40, .74);
            --ui-panel-head: rgba(255, 255, 255, .05);
            --ui-panel-border: rgba(255, 255, 255, .11);
            --ui-panel-text: #e2e8f0;
            --ui-panel-muted: rgba(226, 232, 240, .62);
            --ui-panel-input: rgba(255, 255, 255, .08);
            --ui-panel-hover: rgba(255, 255, 255, .06);
        }

        .ui-panel__header {
            min-height: 54px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: var(--ui-panel-head);
            border-bottom: 1px solid var(--ui-panel-border);
        }

        .ui-panel__title,
        .ui-panel__actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .ui-panel__title {
            color: var(--ui-panel-text);
            font-size: .98rem;
            font-weight: 700;
        }

        .ui-panel__body {
            color: var(--ui-panel-text);
        }

        .ui-panel .text-muted,
        .ui-panel .small.text-muted {
            color: var(--ui-panel-muted) !important;
        }

        .ui-panel .form-label,
        .ui-panel label,
        .ui-panel .form-check-label {
            color: var(--ui-panel-text) !important;
        }

        .ui-panel .form-control,
        .ui-panel .form-select,
        .ui-panel .input-group-text {
            background: var(--ui-panel-input) !important;
            border-color: rgba(148, 163, 184, .34) !important;
            color: var(--ui-panel-text) !important;
            box-shadow: none !important;
        }

        .ui-panel .form-control::placeholder {
            color: var(--ui-panel-muted) !important;
        }

        .ui-panel .form-select option,
        .ui-panel select option {
            background: #ffffff;
            color: #0f172a;
        }

        html.dark .ui-panel .form-select option,
        html.dark .ui-panel select option {
            background: #0f172a;
            color: #e2e8f0;
        }

        .ui-panel .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--ui-panel-text);
            --bs-table-striped-color: var(--ui-panel-text);
            --bs-table-hover-color: var(--ui-panel-text);
            --bs-table-border-color: rgba(15, 23, 42, .08);
            color: var(--ui-panel-text) !important;
            border-color: rgba(15, 23, 42, .08) !important;
        }

        html.dark .ui-panel .table {
            --bs-table-border-color: rgba(255, 255, 255, .08);
            border-color: rgba(255, 255, 255, .08) !important;
        }

        .ui-panel .table > :not(caption) > * > * {
            color: var(--ui-panel-text) !important;
            background-color: transparent !important;
            border-color: rgba(15, 23, 42, .08) !important;
            box-shadow: none !important;
        }

        html.dark .ui-panel .table > :not(caption) > * > * {
            border-color: rgba(255, 255, 255, .08) !important;
        }

        .ui-panel .table thead th,
        .ui-panel .table-light,
        .ui-panel .table-light th,
        .ui-panel thead.table-light,
        .ui-panel thead.table-light th {
            background: var(--ui-panel-head) !important;
            color: var(--ui-panel-muted) !important;
            border-color: rgba(15, 23, 42, .08) !important;
        }

        html.dark .ui-panel .table thead th,
        html.dark .ui-panel .table-light,
        html.dark .ui-panel .table-light th,
        html.dark .ui-panel thead.table-light,
        html.dark .ui-panel thead.table-light th {
            border-color: rgba(255, 255, 255, .08) !important;
        }

        .ui-panel .table tbody tr:hover > * {
            background: var(--ui-panel-hover) !important;
        }

        .ui-panel .table td .text-muted,
        .ui-panel .table td .small.text-muted {
            color: var(--ui-panel-muted) !important;
        }

        /* ── Dark mode: form inputs ──────────────────────────────────── */
        html.dark .card .form-control,
        html.dark .card .form-select,
        html.dark .card .input-group-text {
            background: rgba(255,255,255,0.08) !important;
            border-color: rgba(255,255,255,0.16) !important;
            color: #e2e8f0 !important;
        }
        html.dark .card .form-control::placeholder { color: rgba(255,255,255,0.35) !important; }
        html.dark .card .form-control:focus,
        html.dark .card .form-select:focus {
            background: rgba(255,255,255,0.12) !important;
            border-color: rgba(6,182,212,0.55) !important;
            box-shadow: 0 0 0 3px rgba(6,182,212,0.18) !important;
            color: #f1f5f9 !important;
        }
        html.dark .card .form-select option { background: #1e293b; color: #e2e8f0; }
        html.dark .card select option        { background: #1e293b; color: #e2e8f0; }

        /* ── Dark mode: buttons inside cards ────────────────────────── */
        html.dark .card .btn-outline-secondary {
            color: rgba(255,255,255,0.70) !important;
            border-color: rgba(255,255,255,0.25) !important;
        }
        html.dark .card .btn-outline-secondary:hover {
            background: rgba(255,255,255,0.10) !important;
            color: #fff !important;
        }
        html.dark .card .btn-outline-danger {
            color: #f87171 !important;
            border-color: rgba(248,113,113,0.45) !important;
        }
        html.dark .card .btn-outline-danger:hover {
            background: rgba(248,113,113,0.15) !important;
        }

        /* ── Other dark fixes ────────────────────────────────────────── */
        html.dark .card .alert-warning,
        html.dark .card .alert[style*='FFFBEA'],
        html.dark .card .alert[style*='FFF3CD'] { background: rgba(245,158,11,0.12) !important; color: #fcd34d !important; border-color: rgba(245,158,11,0.20) !important; }
        html.dark .card .input-group-text.bg-white { background: rgba(255,255,255,0.07) !important; border-color: rgba(255,255,255,0.12) !important; color: rgba(255,255,255,0.55) !important; }

        /* DataTables specific */
        .dataTables_wrapper .dataTables_length label,
        .dataTables_wrapper .dataTables_filter label,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            color: var(--vs-text-secondary) !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: linear-gradient(135deg, #0D9488, #06B6D4) !important;
            border-color: transparent !important;
            color: #fff !important;
            border-radius: 8px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
            color: #fff !important;
            border-radius: 8px;
        }

        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            background: var(--vs-input-bg) !important;
            border: 1px solid var(--vs-input-border) !important;
            color: #fff !important;
            border-radius: 8px !important;
            padding: 4px 10px !important;
        }

        .dataTables_wrapper .dataTables_filter input::placeholder {
            color: rgba(255, 255, 255, 0.40);
        }

        table.dataTable>tbody>tr.odd>* {
            box-shadow: none !important;
            background: rgba(255, 255, 255, 0.03) !important;
        }

        table.dataTable>tbody>tr.even>* {
            box-shadow: none !important;
        }

        table.dataTable.no-footer {
            border-bottom: 1px solid rgba(255, 255, 255, 0.10) !important;
        }

        /* ── Form inputs (default: white text — on dark/gradient surfaces) */
        .form-control,
        .form-select {
            background: var(--vs-input-bg) !important;
            border: 1px solid var(--vs-input-border) !important;
            color: #fff !important;
            border-radius: 10px !important;
            transition: border-color .2s, box-shadow .2s !important;
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(255, 255, 255, 0.22) !important;
            border-color: var(--vs-cyan) !important;
            box-shadow: 0 0 0 3px rgba(6, 182, 212, 0.20) !important;
            color: #fff !important;
        }

        .form-control::placeholder { color: rgba(255, 255, 255, 0.40) !important; }

        .form-control option,
        .form-select option {
            background: #1e293b !important;
            color: #fff !important;
        }

        .input-group-text {
            background: rgba(255, 255, 255, 0.10) !important;
            border: 1px solid var(--vs-input-border) !important;
            color: rgba(255, 255, 255, 0.65) !important;
        }

        .form-label {
            color: var(--vs-text-secondary) !important;
            font-size: .82rem !important;
            font-weight: 500 !important;
            margin-bottom: 4px !important;
        }

        /* ── Form inputs inside milky cards — dark text ────────────────── */
        .card .form-control,
        .card .form-select {
            background: rgba(255, 255, 255, 0.72) !important;
            border: 1px solid rgba(148, 163, 184, 0.45) !important;
            color: #1e293b !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.07) inset;
        }

        .card .form-control:focus,
        .card .form-select:focus {
            background: rgba(255, 255, 255, 0.90) !important;
            border-color: var(--vs-teal) !important;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.18) !important;
            color: #0f172a !important;
        }

        .card .form-control::placeholder { color: #94a3b8 !important; }

        .card .input-group-text {
            background: rgba(241, 245, 249, 0.80) !important;
            border: 1px solid rgba(148, 163, 184, 0.45) !important;
            color: #64748b !important;
        }

        /* Dark mode: keep dark input inside dark card */
        html.dark .card .form-control,
        html.dark .card .form-select {
            background: rgba(255, 255, 255, 0.09) !important;
            border: 1px solid rgba(255, 255, 255, 0.17) !important;
            color: #fff !important;
        }

        html.dark .card .form-control::placeholder { color: rgba(255,255,255,0.38) !important; }

        .form-check-input {
            background-color: rgba(255, 255, 255, 0.15) !important;
            border-color: rgba(255, 255, 255, 0.30) !important;
        }

        .form-check-input:checked {
            background-color: var(--vs-teal) !important;
            border-color: var(--vs-teal) !important;
        }

        .form-check-label {
            color: var(--vs-text-secondary) !important;
        }

        /* ── Select2 ───────────────────────────────────────────────────── */
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            background: var(--vs-input-bg) !important;
            border: 1px solid var(--vs-input-border) !important;
            border-radius: 10px !important;
            color: #fff !important;
            height: auto !important;
            padding: 5px 10px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #fff !important;
            padding-left: 0 !important;
            line-height: 1.6 !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            top: 6px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow b {
            border-top-color: rgba(255, 255, 255, 0.60) !important;
        }

        .select2-dropdown {
            background: rgba(15, 20, 50, 0.95) !important;
            backdrop-filter: blur(16px) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            border-radius: 10px !important;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.40) !important;
            color: #fff !important;
        }

        .select2-container--default .select2-results__option {
            color: rgba(255, 255, 255, 0.80) !important;
            padding: 7px 12px !important;
            font-size: .84rem !important;
        }

        .select2-container--default .select2-results__option--highlighted {
            background: linear-gradient(90deg, rgba(13, 148, 136, .45), rgba(6, 182, 212, .45)) !important;
            color: #fff !important;
        }

        .select2-container--default .select2-results__option--selected {
            background: rgba(13, 148, 136, 0.25) !important;
        }

        .select2-search--dropdown .select2-search__field {
            background: rgba(255, 255, 255, 0.10) !important;
            border: 1px solid rgba(255, 255, 255, 0.20) !important;
            color: #fff !important;
            border-radius: 7px !important;
        }

        /* ── Buttons ───────────────────────────────────────────────────── */
        .btn-primary {
            background: linear-gradient(135deg, #0D9488, #06B6D4) !important;
            border-color: transparent !important;
            color: #fff !important;
            font-weight: 600 !important;
            border-radius: 10px !important;
            transition: all .2s !important;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #0F766E, #0891B2) !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(6, 182, 212, .40) !important;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.15) !important;
            border: 1px solid rgba(255, 255, 255, 0.20) !important;
            color: #fff !important;
            border-radius: 10px !important;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.22) !important;
            color: #fff !important;
        }

        .btn-danger {
            background: rgba(239, 68, 68, 0.75) !important;
            border-color: transparent !important;
            color: #fff !important;
            border-radius: 10px !important;
        }

        .btn-danger:hover {
            background: rgb(220, 38, 38) !important;
            transform: translateY(-1px) !important;
        }

        .btn-success {
            background: rgba(34, 197, 94, 0.75) !important;
            border-color: transparent !important;
            color: #fff !important;
            border-radius: 10px !important;
        }

        .btn-warning {
            background: rgba(245, 158, 11, 0.80) !important;
            border-color: transparent !important;
            color: #fff !important;
            border-radius: 10px !important;
        }

        .btn-info {
            background: rgba(6, 182, 212, 0.70) !important;
            border-color: transparent !important;
            color: #fff !important;
            border-radius: 10px !important;
        }

        .btn-light {
            background: rgba(255, 255, 255, 0.18) !important;
            border: 1px solid rgba(255, 255, 255, 0.22) !important;
            color: #fff !important;
            border-radius: 10px !important;
        }

        .btn-outline-primary {
            border-color: var(--vs-teal) !important;
            color: var(--vs-teal) !important;
        }

        .btn-outline-primary:hover {
            background: var(--vs-teal) !important;
            color: #fff !important;
        }

        /* ── btn-secondary on dark bg: glass white ─────────────────────── */
        .btn-outline-secondary {
            border-color: rgba(255, 255, 255, 0.40) !important;
            color: rgba(255, 255, 255, 0.80) !important;
        }

        .btn-outline-secondary:hover {
            background: rgba(255, 255, 255, 0.15) !important;
            color: #fff !important;
        }

        /* ── Inside milky cards: outline buttons use proper dark colours ── */
        .card .btn-secondary {
            background: rgba(100, 116, 139, 0.12) !important;
            border: 1px solid rgba(100, 116, 139, 0.35) !important;
            color: #475569 !important;
        }

        .card .btn-secondary:hover {
            background: rgba(100, 116, 139, 0.22) !important;
            color: #1e293b !important;
        }

        .card .btn-outline-secondary {
            border-color: rgba(100, 116, 139, 0.50) !important;
            color: #475569 !important;
        }

        .card .btn-outline-secondary:hover {
            background: rgba(100, 116, 139, 0.12) !important;
            color: #1e293b !important;
            border-color: #64748b !important;
        }

        .card .btn-outline-success {
            border-color: #16a34a !important;
            color: #16a34a !important;
        }

        .card .btn-outline-success:hover {
            background: #16a34a !important;
            color: #fff !important;
        }

        .card .btn-outline-danger {
            border-color: #dc2626 !important;
            color: #dc2626 !important;
        }

        .card .btn-outline-danger:hover {
            background: #dc2626 !important;
            color: #fff !important;
        }

        .card .btn-light {
            background: rgba(241, 245, 249, 0.80) !important;
            border: 1px solid rgba(148, 163, 184, 0.40) !important;
            color: #475569 !important;
        }

        .btn:focus {
            box-shadow: 0 0 0 3px rgba(6, 182, 212, .25) !important;
        }

        /* ── Badges ────────────────────────────────────────────────────── */
        .badge {
            font-weight: 600 !important;
            font-size: .70rem !important;
            border-radius: 20px !important;
            padding: 3px 9px !important;
        }

        .badge.bg-primary {
            background: linear-gradient(135deg, #0D9488, #06B6D4) !important;
        }

        .badge.bg-success {
            background: rgba(34, 197, 94, .75) !important;
        }

        .badge.bg-danger {
            background: rgba(239, 68, 68, .75) !important;
        }

        .badge.bg-warning {
            background: rgba(245, 158, 11, .75) !important;
            color: #fff !important;
        }

        .badge.bg-info {
            background: rgba(6, 182, 212, .75) !important;
        }

        .badge.bg-secondary {
            background: rgba(255, 255, 255, .20) !important;
        }

        /* ── Alerts ────────────────────────────────────────────────────── */
        .alert {
            backdrop-filter: blur(12px) !important;
            border-radius: 12px !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.18) !important;
            border-color: rgba(34, 197, 94, 0.30) !important;
            color: #86efac !important;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.18) !important;
            border-color: rgba(239, 68, 68, 0.30) !important;
            color: #fca5a5 !important;
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.18) !important;
            border-color: rgba(245, 158, 11, 0.30) !important;
            color: #fcd34d !important;
        }

        .alert-info {
            background: rgba(6, 182, 212, 0.15) !important;
            border-color: rgba(6, 182, 212, 0.30) !important;
            color: #7dd3fc !important;
        }

        /* ── Pagination ────────────────────────────────────────────────── */
        /* Base: constrain size first, then theme */
        .pagination { margin-bottom: 0; gap: 2px; }
        .pagination svg {
            width: 16px !important;
            height: 16px !important;
            max-width: 16px !important;
            max-height: 16px !important;
        }
        .page-link {
            min-width: 34px;
            height: 34px;
            padding: 0 10px !important;
            font-size: .82rem !important;
            line-height: 34px !important;
            text-align: center;
            border-radius: 8px !important;
            margin: 0 1px;
            transition: all .15s;
            background: rgba(255, 255, 255, 0.10) !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
            color: #fff !important;
        }

        .page-link:hover {
            background: rgba(255, 255, 255, 0.18) !important;
            color: #fff !important;
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, #0D9488, #06B6D4) !important;
            border-color: transparent !important;
        }

        .page-item.disabled .page-link {
            background: rgba(255, 255, 255, 0.05) !important;
            color: rgba(255, 255, 255, 0.30) !important;
        }

        /* Pagination inside milky cards — dark text ─────────────────── */
        .card .pagination { gap: 2px; }
        .card .page-link {
            min-width: 34px;
            height: 34px;
            padding: 0 10px !important;
            font-size: .82rem !important;
            line-height: 34px !important;
            text-align: center;
            background: rgba(255, 255, 255, 0.65) !important;
            border-color: rgba(148, 163, 184, 0.35) !important;
            color: #475569 !important;
        }

        .card .page-link:hover {
            background: rgba(255, 255, 255, 0.90) !important;
            color: #0f172a !important;
        }

        .card .page-item.active .page-link {
            background: linear-gradient(135deg, #0D9488, #06B6D4) !important;
            border-color: transparent !important;
            color: #fff !important;
        }

        .card .page-item.disabled .page-link {
            background: rgba(241, 245, 249, 0.50) !important;
            color: #94a3b8 !important;
        }

        html.dark .card .page-link {
            background: rgba(255,255,255,0.08) !important;
            border-color: rgba(255,255,255,0.12) !important;
            color: rgba(255,255,255,0.65) !important;
        }
        html.dark .card .page-link:hover      { background: rgba(255,255,255,0.15) !important; color: #fff !important; }
        html.dark .card .page-item.active .page-link { background: linear-gradient(135deg,#0D9488,#06B6D4) !important; border-color: transparent !important; color: #fff !important; }
        html.dark .card .page-item.disabled .page-link { background: rgba(255,255,255,0.04) !important; color: rgba(255,255,255,0.25) !important; }

        /* ── Modals ────────────────────────────────────────────────────── */
        .modal-content {
            background: rgba(15, 20, 50, 0.90) !important;
            backdrop-filter: blur(24px) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 18px !important;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.50) !important;
            color: #fff !important;
        }

        html:not(.dark) .modal-content {
            background: rgba(255, 255, 255, 0.85) !important;
            color: #1e293b !important;
        }

        .modal-header {
            border-bottom: 1px solid rgba(0, 0, 0, 0.10) !important;
            background: rgba(255, 255, 255, 0.30) !important;
            border-radius: 17px 17px 0 0 !important;
        }

        html.dark .modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.10) !important;
            background: rgba(255, 255, 255, 0.06) !important;
        }

        .modal-footer {
            border-top: 1px solid rgba(0, 0, 0, 0.10) !important;
        }

        html.dark .modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.10) !important;
        }

        .modal-title {
            color: #fff !important;
            font-weight: 700 !important;
        }

        html:not(.dark) .modal-title {
            color: #1e293b !important;
        }

        .btn-close {
            filter: invert(1) !important;
        }

        html:not(.dark) .btn-close {
            filter: none !important;
        }

        .modal-backdrop {
            backdrop-filter: blur(4px);
        }

        /* ── Breadcrumbs ───────────────────────────────────────────────── */
        .breadcrumb {
            background: transparent !important;
        }

        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.70) !important;
            text-decoration: none;
        }

        .breadcrumb-item a:hover {
            color: var(--vs-cyan) !important;
        }

        .breadcrumb-item.active {
            color: rgba(255, 255, 255, 0.50) !important;
        }

        .breadcrumb-item+.breadcrumb-item::before {
            color: rgba(255, 255, 255, 0.35) !important;
        }

        /* ── Dropdowns ─────────────────────────────────────────────────── */
        .dropdown-menu {
            background: rgba(15, 20, 50, 0.92) !important;
            backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.35) !important;
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.80) !important;
            font-size: .83rem !important;
            border-radius: 7px;
            margin: 1px 4px;
        }

        .dropdown-item:hover,
        .dropdown-item:focus {
            background: rgba(255, 255, 255, 0.10) !important;
            color: #fff !important;
        }

        .dropdown-divider {
            border-color: rgba(255, 255, 255, 0.10) !important;
        }

        /* ── Nav tabs ──────────────────────────────────────────────────── */
        .nav-tabs {
            border-bottom: 1px solid rgba(255, 255, 255, 0.15) !important;
        }

        .nav-tabs .nav-link {
            color: rgba(255, 255, 255, 0.60) !important;
            border: 1px solid transparent !important;
            border-radius: 10px 10px 0 0 !important;
            font-weight: 500;
            transition: all .15s;
        }

        .nav-tabs .nav-link:hover {
            color: rgba(255, 255, 255, 0.90) !important;
            background: rgba(255, 255, 255, 0.08) !important;
        }

        .nav-tabs .nav-link.active {
            background: rgba(255, 255, 255, 0.14) !important;
            border-color: rgba(255, 255, 255, 0.18) rgba(255, 255, 255, 0.18) transparent !important;
            color: #fff !important;
            font-weight: 600;
        }

        /* ── Nav pills ─────────────────────────────────────────────────── */
        .nav-pills .nav-link {
            color: rgba(255, 255, 255, 0.65) !important;
            border-radius: 10px !important;
        }

        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #0D9488, #06B6D4) !important;
            color: #fff !important;
        }

        /* ── Content header / page titles ──────────────────────────────── */
        .app-content-header h3,
        .app-content-header .breadcrumb-item,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            color: var(--vs-text-primary) !important;
        }

        /* ── Small labels & text ────────────────────────────────────────── */
        label,
        .small,
        small {
            color: var(--vs-text-secondary) !important;
        }

        p {
            color: var(--vs-text-secondary) !important;
        }

        a {
            color: var(--vs-cyan) !important;
        }

        a:hover {
            color: #67e8f9 !important;
        }

        /* ── Text utility overrides ────────────────────────────────────── */
        .text-muted {
            color: var(--vs-text-muted) !important;
        }

        .text-body {
            color: var(--vs-text-primary) !important;
        }

        .text-dark {
            color: var(--vs-text-primary) !important;
        }

        .text-secondary {
            color: var(--vs-text-secondary) !important;
        }

        /* ── App content padding ───────────────────────────────────────── */
        .app-content {
            padding: 20px 16px !important;
        }

        /* ── Nepali datepicker ─────────────────────────────────────────── */
        .nepali-datepicker-widget {
            z-index: 99999 !important;
        }

        .nepali-datepicker-widget table td.active {
            background: var(--vs-teal) !important;
        }

        .nepali-datepicker-widget table td:hover {
            background: rgba(13, 148, 136, .25) !important;
        }

        /* ── Section title headings (page-header pattern) ─────────────── */
        .vs-page-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--vs-text-primary);
            text-shadow: 0 1px 8px rgba(0, 0, 0, .15);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        html.dark .vs-page-title {
            color: #f1f5f9 !important;
            text-shadow: 0 1px 8px rgba(0, 0, 0, .35);
        }

        .vs-page-sub {
            font-size: .83rem;
            color: var(--vs-text-secondary);
            margin-top: 2px;
        }

        /* ── Split-pane layout (form left + list right) ─────────────────── */
        .vs-split-pane {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
            align-items: start;
        }

        @media (max-width: 992px) {
            .vs-split-pane {
                grid-template-columns: 1fr;
            }
        }

        /* ── Glass section header (red bar style matching screenshots) ─── */
        .vs-section-header {
            background: linear-gradient(90deg, rgba(239, 68, 68, .70), rgba(220, 38, 38, .40));
            border-left: 3px solid #ef4444;
            padding: 8px 14px;
            border-radius: 0 8px 8px 0;
            font-size: .80rem;
            font-weight: 700;
            letter-spacing: .04em;
            color: #fff;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ── Inline edit input for lists ───────────────────────────────── */
        .vs-inline-input {
            background: var(--vs-input-bg) !important;
            border: 1px solid var(--vs-input-border) !important;
            color: #fff !important;
            border-radius: 8px !important;
            padding: 4px 10px !important;
            font-size: .82rem !important;
        }

        .vs-inline-input:focus {
            border-color: var(--vs-cyan) !important;
            box-shadow: 0 0 0 2px rgba(6, 182, 212, .20) !important;
            outline: none;
        }

        /* ── Scrollbar global ───────────────────────────────────────────── */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, .20);
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, .35);
        }

        /* ── Fix AdminLTE specifics ────────────────────────────────────── */
        .bg-body-tertiary {
            background: transparent !important;
        }

        .main-header {
            background: transparent !important;
        }

        /* ══════════════════════════════════════════════════════════════════
           LIGHT MODE OVERRIDES
           Everything below runs only when html does NOT have class="dark".
           Purpose: fix every element that hard-coded a white/rgba-white
           colour — those were designed for dark backgrounds and look
           invisible on the milky light gradient.
           ══════════════════════════════════════════════════════════════════ */

        /* ── Global form inputs ─────────────────────────────────────────── */
        html:not(.dark) .form-control,
        html:not(.dark) .form-select {
            background: rgba(255, 255, 255, 0.80) !important;
            border: 1px solid rgba(148, 163, 184, 0.50) !important;
            color: #1e293b !important;
        }

        /* Select option items — must be white bg/dark text in light mode
           otherwise the native dropdown renders invisible (white text on white bg) */
        html:not(.dark) .form-control option,
        html:not(.dark) .form-select option,
        html:not(.dark) select option {
            background: #ffffff !important;
            color: #1e293b !important;
        }

        html:not(.dark) .form-control option:checked,
        html:not(.dark) .form-select option:checked,
        html:not(.dark) select option:checked {
            background: rgba(13, 148, 136, 0.15) !important;
            color: #0f172a !important;
        }

        html:not(.dark) .form-control:focus,
        html:not(.dark) .form-select:focus {
            background: rgba(255, 255, 255, 0.96) !important;
            border-color: var(--vs-teal) !important;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.18) !important;
            color: #0f172a !important;
        }

        html:not(.dark) .form-control::placeholder {
            color: #94a3b8 !important;
        }

        html:not(.dark) .input-group-text {
            background: rgba(241, 245, 249, 0.85) !important;
            border: 1px solid rgba(148, 163, 184, 0.50) !important;
            color: #64748b !important;
        }

        html:not(.dark) .form-check-input {
            background-color: rgba(255, 255, 255, 0.85) !important;
            border-color: rgba(148, 163, 184, 0.55) !important;
        }

        /* ── Light mode: checked state must beat the white override above so the
              white check / radio dot is visible (otherwise it's white-on-white).
              Covers every Bootstrap checkbox AND radio across the whole system. ── */
        html:not(.dark) .form-check-input:checked {
            background-color: var(--vs-teal) !important;
            border-color: var(--vs-teal) !important;
        }
        /* Belt-and-suspenders: force the white tick image on checkboxes (not radios). */
        html:not(.dark) input[type="checkbox"].form-check-input:checked {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m6 10 3 3 6-6'/%3e%3c/svg%3e") !important;
        }

        /* ── Page titles & sub-titles ───────────────────────────────────── */
        html:not(.dark) .vs-page-title {
            color: #0f172a !important;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.12) !important;
        }

        html:not(.dark) .vs-page-sub {
            color: #475569 !important;
        }

        /* ── Breadcrumbs ────────────────────────────────────────────────── */
        html:not(.dark) .breadcrumb-item a {
            color: #0f172a !important;
        }

        html:not(.dark) .breadcrumb-item a:hover {
            color: var(--vs-teal) !important;
        }

        html:not(.dark) .breadcrumb-item.active {
            color: #64748b !important;
        }

        html:not(.dark) .breadcrumb-item+.breadcrumb-item::before {
            color: #94a3b8 !important;
        }

        /* ── Pagination (outside cards) ─────────────────────────────────── */
        html:not(.dark) .page-link {
            background: rgba(255, 255, 255, 0.75) !important;
            border-color: rgba(148, 163, 184, 0.40) !important;
            color: #475569 !important;
        }

        html:not(.dark) .page-link:hover {
            background: rgba(255, 255, 255, 0.96) !important;
            color: #0f172a !important;
        }

        html:not(.dark) .page-item.active .page-link {
            background: linear-gradient(135deg, #0D9488, #06B6D4) !important;
            border-color: transparent !important;
            color: #fff !important;
        }

        html:not(.dark) .page-item.disabled .page-link {
            background: rgba(241, 245, 249, 0.60) !important;
            color: #94a3b8 !important;
        }

        /* ── Nav tabs (outside cards) ───────────────────────────────────── */
        html:not(.dark) .nav-tabs {
            border-bottom: 1px solid rgba(0, 0, 0, 0.12) !important;
        }

        html:not(.dark) .nav-tabs .nav-link {
            color: #475569 !important;
        }

        html:not(.dark) .nav-tabs .nav-link:hover {
            color: #0f172a !important;
            background: rgba(255, 255, 255, 0.45) !important;
        }

        html:not(.dark) .nav-tabs .nav-link.active {
            background: rgba(255, 255, 255, 0.75) !important;
            border-color: rgba(148, 163, 184, 0.35) rgba(148, 163, 184, 0.35) transparent !important;
            color: #0f172a !important;
        }

        /* ── Nav pills (outside cards) ──────────────────────────────────── */
        html:not(.dark) .nav-pills .nav-link {
            color: #475569 !important;
        }

        /* ── Inline edit input ──────────────────────────────────────────── */
        html:not(.dark) .vs-inline-input {
            background: rgba(255, 255, 255, 0.80) !important;
            border: 1px solid rgba(148, 163, 184, 0.50) !important;
            color: #1e293b !important;
        }

        /* ── DataTables (outside cards) ─────────────────────────────────── */
        html:not(.dark) .dataTables_wrapper .dataTables_length label,
        html:not(.dark) .dataTables_wrapper .dataTables_filter label,
        html:not(.dark) .dataTables_wrapper .dataTables_info,
        html:not(.dark) .dataTables_wrapper .dataTables_paginate .paginate_button {
            color: #475569 !important;
        }

        html:not(.dark) .dataTables_wrapper .dataTables_filter input,
        html:not(.dark) .dataTables_wrapper .dataTables_length select {
            background: rgba(255, 255, 255, 0.80) !important;
            border: 1px solid rgba(148, 163, 184, 0.45) !important;
            color: #1e293b !important;
        }

        html:not(.dark) .dataTables_wrapper .dataTables_filter input::placeholder {
            color: #94a3b8 !important;
        }

        html:not(.dark) .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: rgba(255, 255, 255, 0.70) !important;
            border-color: rgba(148, 163, 184, 0.40) !important;
            color: #0f172a !important;
        }

        html:not(.dark) table.dataTable > tbody > tr.odd > * {
            background: rgba(241, 245, 249, 0.40) !important;
        }

        html:not(.dark) table.dataTable.no-footer {
            border-bottom: 1px solid rgba(0, 0, 0, 0.08) !important;
        }

        /* ── Standalone tables (outside cards) ──────────────────────────── */
        html:not(.dark) .table {
            color: #1e293b !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
        }

        html:not(.dark) .table th,
        html:not(.dark) .table thead th {
            color: #475569 !important;
            background: rgba(241, 245, 249, 0.70) !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08) !important;
        }

        html:not(.dark) .table td {
            color: #1e293b !important;
            border-color: rgba(0, 0, 0, 0.06) !important;
        }

        html:not(.dark) .table tbody tr:hover td {
            background: rgba(6, 182, 212, 0.07) !important;
        }

        html:not(.dark) .table-striped > tbody > tr:nth-of-type(odd) > * {
            background: rgba(241, 245, 249, 0.45) !important;
            color: #1e293b !important;
        }

        /* ── Alerts inside cards (light mode — readable on milky surface) ── */
        html:not(.dark) .card .alert-success {
            background: rgba(34, 197, 94, 0.12) !important;
            border-color: rgba(34, 197, 94, 0.30) !important;
            color: #166534 !important;
        }

        html:not(.dark) .card .alert-danger {
            background: rgba(239, 68, 68, 0.10) !important;
            border-color: rgba(239, 68, 68, 0.28) !important;
            color: #991b1b !important;
        }

        html:not(.dark) .card .alert-warning {
            background: rgba(245, 158, 11, 0.12) !important;
            border-color: rgba(245, 158, 11, 0.30) !important;
            color: #92400e !important;
        }

        html:not(.dark) .card .alert-info {
            background: rgba(6, 182, 212, 0.10) !important;
            border-color: rgba(6, 182, 212, 0.28) !important;
            color: #164e63 !important;
        }

        /* ── Standalone alerts (outside cards, light mode) ──────────────── */
        html:not(.dark) .alert-success {
            background: rgba(34, 197, 94, 0.12) !important;
            color: #166534 !important;
        }

        html:not(.dark) .alert-danger {
            background: rgba(239, 68, 68, 0.10) !important;
            color: #991b1b !important;
        }

        html:not(.dark) .alert-warning {
            background: rgba(245, 158, 11, 0.12) !important;
            color: #92400e !important;
        }

        html:not(.dark) .alert-info {
            background: rgba(6, 182, 212, 0.10) !important;
            color: #164e63 !important;
        }

        /* ── Modal: form inputs inside modals (light mode) ──────────────── */
        html:not(.dark) .modal-content .form-control,
        html:not(.dark) .modal-content .form-select {
            background: rgba(241, 245, 249, 0.80) !important;
            border: 1px solid rgba(148, 163, 184, 0.45) !important;
            color: #1e293b !important;
        }

        html:not(.dark) .modal-content .form-label,
        html:not(.dark) .modal-content label {
            color: #374151 !important;
        }

        html:not(.dark) .modal-content .form-control::placeholder {
            color: #94a3b8 !important;
        }

        html:not(.dark) .modal-content .input-group-text {
            background: rgba(241, 245, 249, 0.90) !important;
            border-color: rgba(148, 163, 184, 0.45) !important;
            color: #64748b !important;
        }

        html:not(.dark) .modal-content .text-muted {
            color: #64748b !important;
        }

        html:not(.dark) .modal-content .text-secondary {
            color: #64748b !important;
        }

        /* ── btn-secondary / outline-secondary on light gradient bg ─────── */
        html:not(.dark) .btn-secondary {
            background: rgba(255, 255, 255, 0.65) !important;
            border: 1px solid rgba(148, 163, 184, 0.45) !important;
            color: #475569 !important;
        }

        html:not(.dark) .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.90) !important;
            color: #1e293b !important;
        }

        html:not(.dark) .btn-outline-secondary {
            border-color: rgba(100, 116, 139, 0.55) !important;
            color: #475569 !important;
        }

        html:not(.dark) .btn-outline-secondary:hover {
            background: rgba(100, 116, 139, 0.10) !important;
            color: #1e293b !important;
        }

        html:not(.dark) .btn-light {
            background: rgba(255, 255, 255, 0.75) !important;
            border: 1px solid rgba(148, 163, 184, 0.40) !important;
            color: #475569 !important;
        }

        /* ── Badge secondary — visible on both light and dark ───────────── */
        html:not(.dark) .badge.bg-secondary {
            background: rgba(100, 116, 139, 0.18) !important;
            color: #475569 !important;
        }

        /* ── Scrollbar: dark track in light mode ────────────────────────── */
        html:not(.dark) ::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.30) !important;
        }

        html:not(.dark) ::-webkit-scrollbar-thumb:hover {
            background: rgba(100, 116, 139, 0.50) !important;
        }

        /* ── Select2 — light mode ───────────────────────────────────────── */
        html:not(.dark) .select2-container--default .select2-selection--single,
        html:not(.dark) .select2-container--default .select2-selection--multiple {
            background: rgba(255, 255, 255, 0.80) !important;
            border: 1px solid rgba(148, 163, 184, 0.50) !important;
            color: #1e293b !important;
        }

        html:not(.dark) .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #1e293b !important;
        }

        html:not(.dark) .select2-container--default .select2-selection--single .select2-selection__arrow b {
            border-top-color: #64748b !important;
        }

        html:not(.dark) .select2-dropdown {
            background: rgba(255, 255, 255, 0.97) !important;
            border: 1px solid rgba(148, 163, 184, 0.40) !important;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15) !important;
            color: #1e293b !important;
        }

        html:not(.dark) .select2-container--default .select2-results__option {
            color: #374151 !important;
        }

        html:not(.dark) .select2-container--default .select2-results__option--highlighted {
            background: linear-gradient(90deg, rgba(13, 148, 136, .15), rgba(6, 182, 212, .15)) !important;
            color: #0f172a !important;
        }

        html:not(.dark) .select2-container--default .select2-results__option--selected {
            background: rgba(13, 148, 136, 0.12) !important;
        }

        html:not(.dark) .select2-search--dropdown .select2-search__field {
            background: rgba(241, 245, 249, 0.90) !important;
            border: 1px solid rgba(148, 163, 184, 0.40) !important;
            color: #1e293b !important;
        }

        /* ── Dropdown menus — light mode ────────────────────────────────── */
        html:not(.dark) .dropdown-menu {
            background: rgba(255, 255, 255, 0.97) !important;
            border: 1px solid rgba(148, 163, 184, 0.30) !important;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.12) !important;
        }

        html:not(.dark) .dropdown-item {
            color: #374151 !important;
        }

        html:not(.dark) .dropdown-item:hover,
        html:not(.dark) .dropdown-item:focus {
            background: rgba(13, 148, 136, 0.08) !important;
            color: #0f172a !important;
        }

        html:not(.dark) .dropdown-divider {
            border-color: rgba(0, 0, 0, 0.08) !important;
        }

        /* ════════════════════════════════════════════════════════════════
           CLEAN SIDEBAR — the left menu stays text-only (calmer, easier to
           scan). Icons are kept everywhere else: page headers, navbar, cards,
           and buttons — the "main places" where an icon actually helps.
           ════════════════════════════════════════════════════════════════ */
        .app-sidebar .nav-icon { display: none !important; }
    </style>

    {{-- Per-page styles injected after global CSS so they can override ── --}}
    {{-- The examination module's palette. Tokens only, so pages that do not
         use them are unaffected; loaded here rather than per-screen because a
         per-screen include is one more thing to forget on screen twenty-five. --}}
    @include('tenant.sms.partials.assessment_theme')

    @yield('style')

    {{-- ── Print Styles: show only clean table content ── --}}
    <style media="print">
        /* ── Hide everything except the table ── */
        .app-sidebar, .app-header, .sidebar-overlay,
        .impersonation-banner, .people-tabs, .people-action-row,
        .people-actions, .people-filters, .people-search,
        .export-actions-wrap, .people-row-actions,
        nav, footer, .btn, button,
        [data-lte-toggle], .breadcrumb-wrapper,
        .pagination, .dataTables_paginate, .page-link, .page-item,
        /* chatbot / floating widgets */
        [class*="chatbot"], [class*="chat-bot"], [id*="chatbot"],
        [class*="floating"], [style*="position:fixed"],
        .fixed-bottom, .fixed-top,
        /* password eye / reset icons */
        .people-login-mask .bi-eye, .people-login-mask .bi-arrow-clockwise,
        /* last column: actions */
        .people-table th:last-child, .people-table td:last-child,
        /* first column: checkboxes */
        .people-table th:first-child, .people-table td:first-child
        { display: none !important; }

        /* ── Layout reset ── */
        *, body { background: #fff !important; color: #000 !important; box-shadow: none !important; }
        .app-main, .app-content, .container-fluid,
        .people-shell, .people-panel { margin: 0 !important; padding: 0 !important; width: 100% !important; max-width: 100% !important; }

        /* ── Table styles ── */
        .people-table { width: 100%; border-collapse: collapse; font-size: 10pt; }
        .people-table th { background: #f0f0f0 !important; border: 1px solid #999; padding: 6px 10px; font-weight: bold; font-size: 9pt; text-transform: uppercase; }
        .people-table td { border: 1px solid #ccc; padding: 5px 8px; vertical-align: top; }

        /* ── Row visibility for selective print ── */
        .people-table tbody tr.print-hide { display: none !important; }

        /* ── Links print as plain black text — kill Chrome's "(url)" append & chip styling ── */
        .people-shell a { color: #000 !important; text-decoration: none !important; background: none !important; border: 0 !important; padding: 0 !important; }
        .people-shell a::after { content: "" !important; }

        /* ── Print header — title follows the page (Students / Parents / Employees) ── */
        .people-shell::before {
            content: "{{ tenant('name') ?? 'School' }} — " attr(data-print-title) " — " attr(data-print-date);
            display: block; font-size: 12pt; font-weight: bold;
            border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px;
        }

        /* ── Hide any floating assistant / chatbot widget in print ── */
        #chatbot-widget, .chatbot-launcher, .ai-assistant-widget,
        iframe[id*="chat"], iframe[title*="chat" i] { display: none !important; }

        /* ── Page setup ── */
        @page { size: A4 landscape; margin: 1.2cm; }
    </style>
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">

    {{-- ── IMPERSONATION BANNER ─────────────────────────────────────── --}}
    @if (session('impersonating'))
        @php $imp = session('impersonating'); @endphp
        <div id="impersonation-banner"
            style="position:fixed;top:0;left:0;right:0;z-index:99999;background:linear-gradient(90deg,#7c3aed,#5b21b6);padding:8px 20px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 2px 12px rgba(124,58,237,.4)">
            <div style="display:flex;align-items:center;gap:10px">
                <svg style="width:16px;height:16px;color:#e9d5ff;flex-shrink:0" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span
                    style="font-family:'JetBrains Mono',monospace;font-size:11px;color:#e9d5ff;font-weight:600">IMPERSONATING:</span>
                <span
                    style="font-family:'JetBrains Mono',monospace;font-size:11px;color:#fff;font-weight:700">{{ $imp['tenant_name'] }}</span>
                <span style="font-family:'JetBrains Mono',monospace;font-size:10px;color:rgba(233,213,255,.6)">· Changes
                    affect this school's real data</span>
            </div>
            <form method="POST" action="{{ route('impersonate.exit') }}">
                @csrf
                <button type="submit"
                    style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;padding:5px 14px;border-radius:6px;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);cursor:pointer;">
                    ← Exit impersonation
                </button>
            </form>
        </div>
        <style>
            body.layout-fixed .app-wrapper {
                margin-top: 37px !important;
            }
        </style>
    @endif

    {{-- ── GLOBAL BROADCAST BANNER ─────────────────────────────────── --}}
    @php $globalBroadcast = \App\Models\GlobalBroadcast::getActiveBanner(); @endphp
    @if ($globalBroadcast && !session('impersonating'))
        @php
            $bcColors = $globalBroadcast->severityColors();
            $bcStyle = match ($globalBroadcast->severity) {
                'warning' => 'background:#7c3a00;border-bottom:1px solid #f5a623',
                'danger' => 'background:#5a0000;border-bottom:1px solid #ff4d4d',
                default => 'background:#003d2e;border-bottom:1px solid #00d4a0',
            };
        @endphp
        <div id="global-broadcast-banner"
            style="position:fixed;top:0;left:0;right:0;z-index:99998;{{ $bcStyle }};padding:7px 20px;display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:10px">
                <strong
                    style="font-family:monospace;font-size:11px;color:{{ $bcColors['text'] }}">{{ $globalBroadcast->title }}:</strong>
                <span
                    style="font-family:monospace;font-size:11px;color:{{ $bcColors['text'] }};opacity:.85">{{ $globalBroadcast->message }}</span>
            </div>
            <button onclick="document.getElementById('global-broadcast-banner').style.display='none'"
                style="font-family:monospace;font-size:10px;padding:3px 10px;border-radius:4px;background:transparent;color:{{ $bcColors['text'] }};border:1px solid {{ $bcColors['border'] }};cursor:pointer;opacity:.7">
                Dismiss
            </button>
        </div>
        <style>
            body.layout-fixed .app-wrapper {
                margin-top: 37px !important;
            }
        </style>
    @endif

    {{-- ── MAIN APP WRAPPER ────────────────────────────────────────── --}}
    <div class="app-wrapper">
        @include('tenant.sms.layouts.header')
        <main class="app-main">
            @php $maintenanceNotice = trim((string) \App\Models\SiteSetting::get('maintenance_notice', '')); @endphp
            @if ($maintenanceNotice !== '')
                <div class="alert alert-warning border-0 rounded-0 mb-0 d-flex align-items-center gap-2 px-4 py-2">
                    <i class="bi bi-megaphone-fill"></i>
                    <span>{{ $maintenanceNotice }}</span>
                </div>
            @endif
            @yield('content')
        </main>
        @include('tenant.sms.layouts.footer')
    </div>

    {{-- ── SCRIPTS ─────────────────────────────────────────────────── --}}
    <script src="{{ asset('vendor/js/overlayscrollbars.min.js') }}"
        crossorigin="anonymous"></script>
    <script src="{{ asset('vendor/js/popper.min.js') }}" crossorigin="anonymous">
    </script>
    <script src="{{ asset('vendor/js/bootstrap.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('dist/js/adminlte.min.js') }}"></script>

    <script>
        /* ── OverlayScrollbars, and a sidebar that stays where you left it ──
         *
         * Every page load reset the sidebar to the top. On a menu this long
         * that means a click near the bottom — Examination, Finance, Library —
         * throws you back to the top and you scroll down again to reach the
         * next item. It is the single most repeated piece of pointless work in
         * the whole product.
         *
         * The position is kept in sessionStorage rather than localStorage: it
         * belongs to this browsing session, and a new tab tomorrow should start
         * at the top rather than somewhere you left off last week.
         *
         * Restoring is fiddly for one reason worth writing down: once
         * OverlayScrollbars is initialised it moves the scrolling to its OWN
         * viewport element, so setting scrollTop on .sidebar-wrapper silently
         * does nothing. We restore through the instance when there is one and
         * fall back to the raw element on mobile, where OS is never started.
         */
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarWrapper = document.querySelector('.sidebar-wrapper');
            if (!sidebarWrapper) { return; }

            const KEY = 'shk.sidebarScroll';
            const isMobile = window.innerWidth <= 992;
            let osInstance = null;

            if (!isMobile && OverlayScrollbarsGlobal?.OverlayScrollbars) {
                osInstance = OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                    scrollbars: {
                        theme: 'os-theme-light',
                        autoHide: 'leave',
                        clickScroll: true
                    },
                });
            }

            // The element that actually scrolls, whichever mode we are in.
            const scroller = osInstance
                ? (osInstance.elements().viewport || sidebarWrapper)
                : sidebarWrapper;

            const saved = parseInt(sessionStorage.getItem(KEY) || '0', 10);
            if (saved > 0) {
                // After paint: the treeview that is open on this page changes
                // the menu's height, and restoring before that lands short.
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () { scroller.scrollTop = saved; });
                });
            }

            // Save on the way out rather than on every scroll event — a menu
            // being scrolled fires hundreds of those, and only the last one
            // ever mattered.
            const remember = function () {
                try { sessionStorage.setItem(KEY, String(scroller.scrollTop)); } catch (e) { /* private mode */ }
            };

            window.addEventListener('beforeunload', remember);
            // beforeunload is unreliable on mobile Safari; a link click is the
            // moment that actually matters, so catch that too.
            sidebarWrapper.addEventListener('click', remember);
        });
    </script>

    {{-- Optional chart libraries (only load on pages that need them) --}}
    <script src="{{ asset('vendor/js/sortable.min.js') }}" crossorigin="anonymous"></script>
    <script>
        /* ── Sortable — only if the target element exists ─────────────── */
        document.addEventListener('DOMContentLoaded', function() {
            var sortEl = document.querySelector('.connectedSortable');
            if (sortEl) {
                new Sortable(sortEl, {
                    group: 'shared',
                    handle: '.card-header'
                });
                sortEl.querySelectorAll('.card-header').forEach(function(h) {
                    h.style.cursor = 'move';
                });
            }
        });
    </script>

    {{-- ApexCharts + jsVectorMap (+ world map, ~650KB total) removed — they were
         loaded on every page but no page in the app uses them any more. If a
         future page needs charts, load the library on THAT page via
         @push('scripts'), never globally. --}}

    {{-- ── jQuery (required by Select2, Nepali Datepicker, DataTables) ─ --}}
    <script src="{{ asset('vendor/js/jquery.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('vendor/js/select2.min.js') }}"></script>
    {{-- Nepali datepicker — self-hosted (was loaded from a personal domain that
         could go down or be blocked on shared hosting). Files in public/vendor. --}}
    <script src="{{ asset('vendor/nepali-datepicker/nepali.datepicker.v5.0.6.min.js') }}"></script>
    {{-- DataTables removed from global — loaded per-page in marksheet_template
         (the only admin page that uses it), saving ~110KB on every other page. --}}

    {{-- Nepal address data — available globally on every page ──────── --}}
    <script src="{{ asset('js/nepal-address.js') }}"></script>
    <script src="{{ asset('js/frontend-image-optimizer.js') }}"></script>
    <script src="{{ asset('js/homepage-builder.js') }}"></script>

    {{-- Per-page scripts ─────────────────────────────────────────────── --}}
    @yield('script')
    @stack('scripts')

    {{-- ── Web Push / Service Worker registration ─────────────────────── --}}
    @php
        $vapidPublic = config('services.webpush.public_key');
    @endphp
    @if($vapidPublic && auth()->check())
    <script>
    (function () {
        'use strict';

        // Only run in secure contexts (HTTPS or localhost)
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;

        const VAPID_PUBLIC_KEY = @json($vapidPublic);

        /** Convert a base64url string to a Uint8Array (required by subscribe()) */
        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64  = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const raw     = atob(base64);
            return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
        }

        /** POST a push subscription (or deletion) to the server */
        function syncSubscription(endpoint, keys, action) {
            const body = action === 'subscribe'
                ? JSON.stringify({ endpoint, keys })
                : JSON.stringify({ endpoint });

            fetch('/admin/push/' + action, {
                method:  'POST',
                headers: {
                    'Content-Type':  'application/json',
                    'X-CSRF-TOKEN':  document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'Accept':        'application/json',
                },
                credentials: 'same-origin',
                body,
            }).catch(err => console.warn('[WebPush] sync failed:', err));
        }

        async function registerPush() {
            try {
                const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });

                // Wait for the SW to be ready before accessing pushManager
                await navigator.serviceWorker.ready;

                // Check existing subscription
                let sub = await reg.pushManager.getSubscription();

                if (sub) {
                    // Already subscribed — keep the server in sync (no-op if unchanged)
                    const json = sub.toJSON();
                    syncSubscription(json.endpoint, json.keys, 'subscribe');
                    return;
                }

                // Ask for permission only if not already denied
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') return;

                // Subscribe
                sub = await reg.pushManager.subscribe({
                    userVisibleOnly:      true,
                    applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
                });

                const json = sub.toJSON();
                syncSubscription(json.endpoint, json.keys, 'subscribe');

            } catch (err) {
                console.warn('[WebPush] registration error:', err);
            }
        }

        // Run after the page has loaded to avoid blocking paint
        if (document.readyState === 'complete') {
            registerPush();
        } else {
            window.addEventListener('load', registerPush);
        }

        // Unsubscribe hook — call window.webPushUnsubscribe() on logout if needed
        window.webPushUnsubscribe = async function () {
            try {
                const reg = await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.getSubscription();
                if (!sub) return;
                const endpoint = sub.endpoint;
                await sub.unsubscribe();
                syncSubscription(endpoint, null, 'unsubscribe');
            } catch (err) {
                console.warn('[WebPush] unsubscribe error:', err);
            }
        };
    })();
    </script>
    @endif

    {{-- ── Shikshara Bot — floating AI assistant for all roles ── --}}
    @auth
        @include('tenant.sms.components.shikshara-bot')
    @endauth

</body>

</html>
