<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Frontend') — {{ $settings['school_name'] ?? tenant('name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg-body:    #2b2b2b;
            --bg-sidebar: #1e1e1e;
            --bg-card:    #333333;
            --bg-input:   #3d3d3d;
            --bg-topbar:  #252525;
            --border:     #444444;
            --border-light: #555555;
            --text:       #e0e0e0;
            --text-muted: #999999;
            --text-dim:   #777777;
            --red:        #e53935;
            --red-dark:   #c62828;
            --red-light:  #ef5350;
            --orange:     #ff6b35;
            --toggle-on:  #e53935;
            --toggle-off: #555555;
        }
        html, body { height: 100%; font-family: 'Inter', sans-serif; background: var(--bg-body); color: var(--text); font-size: 13px; }
        a { text-decoration: none; color: inherit; }

        /* ── Layout ── */
        .layout          { display: flex; height: 100vh; overflow: hidden; }
        .sidebar         { width: 200px; min-width: 200px; background: var(--bg-sidebar); display: flex; flex-direction: column; overflow-y: auto; border-right: 1px solid var(--border); }
        .main-wrap       { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        /* ── Topbar — 12-col grid ── */
        .topbar          { height: 48px; background: var(--bg-topbar); border-bottom: 1px solid var(--border);
                           display: grid; grid-template-columns: repeat(12,1fr); align-items: center;
                           padding: 0 14px; flex-shrink: 0; }
        .topbar-left     { grid-column: 1/7; display: flex; align-items: center; gap: 8px; }
        .topbar-right    { grid-column: 7/13; display: flex; align-items: center; justify-content: flex-end; gap: 2px; }
        .topbar-title    { font-size: 13px; font-weight: 600; color: var(--text); }
        .topbar-sep      { width: 1px; height: 16px; background: var(--border); margin: 0 6px; }
        .topbar-breadcrumb{ font-size: 10.5px; color: var(--text-dim); }
        .topbar-breadcrumb a { color: var(--text-muted); }
        .topbar-breadcrumb a:hover { color: var(--red-light); }
        /* sidebar toggle */
        .sidebar-toggle  { background: none; border: none; color: var(--text-muted); cursor: pointer;
                           padding: 5px 7px; border-radius: 3px; font-size: 14px; transition: color .15s,background .15s; flex-shrink:0; }
        .sidebar-toggle:hover { color:var(--text); background:rgba(255,255,255,.06); }
        /* topbar icon buttons */
        .topbar-btn      { position: relative; background: none; border: none; color: var(--text-muted);
                           cursor: pointer; padding: 6px 8px; border-radius: 4px; font-size: 13px;
                           transition: color .15s,background .15s; }
        .topbar-btn:hover{ color:var(--text); background:rgba(255,255,255,.07); }
        .topbar-badge    { position: absolute; top: 2px; right: 2px; min-width: 14px; height: 14px;
                           background: var(--red); border-radius: 7px; font-size: 9px; font-weight: 700;
                           color: #fff; display: flex; align-items: center; justify-content: center;
                           padding: 0 3px; pointer-events: none; }
        /* avatar */
        .topbar-avatar   { width: 30px; height: 30px; border-radius: 50%; background: var(--red);
                           display: flex; align-items: center; justify-content: center;
                           font-size: 12px; font-weight: 700; color: #fff; cursor: pointer;
                           border: 2px solid var(--border); transition: border-color .15s; flex-shrink:0;
                           margin-left: 4px; }
        .topbar-avatar:hover { border-color: var(--red-light); }
        /* dropdown */
        .tb-dd-wrap      { position: relative; }
        .tb-dropdown     { position: absolute; top: 40px; right: 0; min-width: 170px;
                           background: #2a2a2a; border: 1px solid var(--border); border-radius: 4px;
                           box-shadow: 0 8px 24px rgba(0,0,0,.55); z-index: 999; display: none; }
        .tb-dropdown.open{ display: block; }
        .tb-dd-item      { display: flex; align-items: center; gap: 8px; padding: 9px 14px;
                           font-size: 12px; color: var(--text-muted); cursor: pointer;
                           transition: background .15s, color .15s; text-decoration:none; }
        .tb-dd-item:hover{ background:rgba(255,255,255,.05); color:var(--text); }
        .tb-dd-sep       { border:none; border-top:1px solid var(--border); margin:3px 0; }
        .content-area    { flex: 1; overflow-y: auto; }

        /* ── Sidebar Logo ── */
        .sidebar-logo    { padding: 12px 14px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .sidebar-logo-icon { width: 28px; height: 28px; background: var(--red); border-radius: 4px; display: flex; align-items: center; justify-content: center; color: white; font-size: 14px; font-weight: 700; flex-shrink: 0; }
        .sidebar-logo-text { font-size: 11px; font-weight: 600; color: var(--text); line-height: 1.3; }
        .sidebar-logo-sub  { font-size: 9px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }

        /* ── Sidebar Nav ── */
        .sidebar-section-label { padding: 10px 14px 4px; font-size: 9px; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.8px; }
        .nav-item        { display: flex; align-items: center; gap: 8px; padding: 7px 14px; font-size: 12px; color: var(--text-muted); cursor: pointer; transition: background 0.15s, color 0.15s; border-left: 2px solid transparent; }
        .nav-item:hover  { background: rgba(255,255,255,0.05); color: var(--text); }
        .nav-item.active { background: rgba(229,57,53,0.12); color: var(--red-light); border-left-color: var(--red); font-weight: 500; }
        .nav-item .nav-icon { width: 14px; text-align: center; color: inherit; font-size: 11px; flex-shrink: 0; }
        .nav-group       { border-bottom: 1px solid var(--border); margin-bottom: 4px; padding-bottom: 4px; }
        .nav-group-header { display: flex; align-items: center; justify-content: space-between; padding: 8px 14px; font-size: 11px; font-weight: 600; color: var(--text-muted); cursor: pointer; user-select: none; }
        .nav-group-header:hover { background: rgba(255,255,255,0.03); }
        .nav-group-header.open  { color: var(--red-light); }
        .nav-group-icon  { font-size: 12px; }
        .nav-sub         { display: none; }
        .nav-sub.open    { display: block; }
        .nav-sub-item    { display: flex; align-items: center; padding: 6px 14px 6px 28px; font-size: 11.5px; color: var(--text-muted); cursor: pointer; transition: background 0.15s, color 0.15s; border-left: 2px solid transparent; }
        .nav-sub-item:hover  { background: rgba(255,255,255,0.04); color: var(--text); }
        .nav-sub-item.active { color: var(--red-light); font-weight: 500; border-left-color: var(--red); background: rgba(229,57,53,0.08); }
        .nav-sub-item::before { content: '▶'; font-size: 7px; margin-right: 6px; opacity: 0.5; }

        /* ── Select Ground ── */
        .select-ground   { background: var(--bg-card); border-bottom: 2px solid var(--red); padding: 10px 20px; }
        .select-ground-title { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; }
        .ground-row      { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }

        /* ── Form Basics ── */
        .form-label      { font-size: 11px; color: var(--text-muted); margin-bottom: 4px; display: block; }
        .form-label .req { color: var(--red); margin-left: 2px; }
        .form-control    { width: 100%; background: var(--bg-input); border: 1px solid var(--border); border-radius: 3px; padding: 6px 10px; color: var(--text); font-size: 12px; outline: none; transition: border 0.15s; font-family: inherit; }
        .form-control:focus { border-color: var(--red); }
        select.form-control { cursor: pointer; }
        textarea.form-control { resize: vertical; min-height: 70px; }
        .form-select-wrap { position: relative; }
        .form-select-wrap::after { content: '▼'; font-size: 8px; position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: var(--text-dim); pointer-events: none; }
        .form-select-wrap select { appearance: none; padding-right: 28px; }
        .form-row        { display: grid; gap: 14px; }
        .form-row-2      { grid-template-columns: 1fr 1fr; }
        .form-row-3      { grid-template-columns: 1fr 1fr 1fr; }
        .form-row-label  { display: grid; grid-template-columns: 220px 1fr; align-items: start; gap: 10px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.04); }
        .form-row-label label { font-size: 11.5px; color: var(--text-muted); padding-top: 7px; }
        .form-row-label label .req { color: var(--red); }

        /* ── Radio Inline ── */
        .radio-group     { display: flex; align-items: center; gap: 16px; padding-top: 7px; }
        .radio-item      { display: flex; align-items: center; gap: 5px; cursor: pointer; }
        .radio-item input[type=radio] { accent-color: var(--red); width: 13px; height: 13px; cursor: pointer; }
        .radio-item label { font-size: 12px; color: var(--text); cursor: pointer; }
        .radio-dot       { display: inline-block; width: 8px; height: 8px; background: var(--red); border-radius: 50%; margin-right: 4px; }

        /* ── Toggle Switch ── */
        .toggle-wrap     { display: flex; align-items: center; gap: 8px; padding-top: 6px; }
        .toggle          { position: relative; width: 36px; height: 20px; cursor: pointer; flex-shrink: 0; }
        .toggle input    { opacity: 0; width: 0; height: 0; }
        .toggle-slider   { position: absolute; inset: 0; background: var(--toggle-off); border-radius: 20px; transition: background 0.2s; }
        .toggle-slider::before { content: ''; position: absolute; width: 14px; height: 14px; left: 3px; top: 3px; background: white; border-radius: 50%; transition: transform 0.2s; }
        .toggle input:checked + .toggle-slider { background: var(--toggle-on); }
        .toggle input:checked + .toggle-slider::before { transform: translateX(16px); }

        /* ── Color Input ── */
        .color-input-group { display: flex; align-items: center; gap: 6px; }
        .color-input-group input[type=text] { flex: 1; }
        .color-input-group input[type=color] { width: 28px; height: 28px; padding: 2px; border: 1px solid var(--border); border-radius: 3px; background: var(--bg-input); cursor: pointer; }

        /* ── Image Upload ── */
        .img-upload-box  { background: var(--bg-input); border: 1px dashed var(--border-light); border-radius: 4px; padding: 14px; text-align: center; min-height: 80px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; cursor: pointer; transition: border 0.15s; }
        .img-upload-box:hover { border-color: var(--red); }
        .img-upload-box img  { max-height: 60px; max-width: 160px; object-fit: contain; border-radius: 2px; }
        .img-upload-box .upload-icon { font-size: 22px; color: var(--text-dim); }
        .img-upload-box .upload-text { font-size: 11px; color: var(--text-dim); }
        .img-upload-box input[type=file] { display: none; }

        /* ── Buttons ── */
        .btn             { display: inline-flex; align-items: center; gap: 6px; padding: 7px 18px; border-radius: 3px; font-size: 12px; font-weight: 500; cursor: pointer; border: none; transition: opacity 0.15s, background 0.15s; font-family: inherit; }
        .btn-primary     { background: var(--red); color: white; }
        .btn-primary:hover { background: var(--red-dark); }
        .btn-outline     { background: transparent; border: 1px solid var(--border-light); color: var(--text-muted); }
        .btn-outline:hover { color: var(--text); border-color: var(--text-muted); }
        .btn-save        { background: var(--bg-input); border: 1px solid var(--border-light); color: var(--text); min-width: 120px; justify-content: center; }
        .btn-save:hover  { background: #484848; }
        .btn-save .btn-icon { color: var(--red); }
        .save-row        { padding: 14px 0 4px; display: flex; justify-content: center; }

        /* ── Card / Section ── */
        .card            { background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px; }
        .card-header     { padding: 10px 16px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 8px; }
        .card-title      { font-size: 12px; font-weight: 600; color: var(--text); }
        .card-body       { padding: 16px; }

        /* ── DataTable-style ── */
        .table-wrap      { background: var(--bg-card); border-radius: 4px; overflow: hidden; }
        .data-table      { width: 100%; border-collapse: collapse; }
        .data-table th   { background: rgba(0,0,0,0.25); padding: 9px 12px; text-align: left; font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border); white-space: nowrap; }
        .data-table td   { padding: 8px 12px; font-size: 12px; border-bottom: 1px solid rgba(255,255,255,0.04); vertical-align: middle; color: var(--text); }
        .data-table tr:last-child td { border-bottom: none; }
        .data-table tr:hover td { background: rgba(255,255,255,0.03); }
        .badge           { display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 10px; font-size: 10px; font-weight: 500; }
        .badge-system    { background: rgba(33,150,243,0.15); color: #64b5f6; }
        .badge-custom    { background: rgba(76,175,80,0.15); color: #81c784; }

        /* ── Filter Row ── */
        .filter-row      { display: flex; align-items: center; justify-content: flex-end; padding: 10px 20px; }
        .filter-btn      { display: flex; align-items: center; gap: 5px; padding: 5px 14px; background: var(--bg-input); border: 1px solid var(--border); border-radius: 3px; font-size: 11.5px; color: var(--text-muted); cursor: pointer; }
        .filter-btn:hover { color: var(--text); border-color: var(--border-light); }

        /* ── Tabs ── */
        .tabs            { display: flex; gap: 0; border-bottom: 2px solid var(--border); padding: 0 16px; background: var(--bg-card); }
        .tab-item        { padding: 10px 16px; font-size: 12px; font-weight: 500; color: var(--text-muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: color 0.15s, border 0.15s; }
        .tab-item:hover  { color: var(--text); }
        .tab-item.active { color: var(--red-light); border-bottom-color: var(--red); }
        .tab-content     { display: none; }
        .tab-content.active { display: block; }

        /* ── Alert ── */
        .alert           { padding: 10px 16px; border-radius: 3px; font-size: 12px; margin-bottom: 12px; }
        .alert-success   { background: rgba(76,175,80,0.15); border: 1px solid rgba(76,175,80,0.3); color: #a5d6a7; }
        .alert-danger    { background: rgba(229,57,53,0.15); border: 1px solid rgba(229,57,53,0.3); color: #ef9a9a; }

        /* ── Search box ── */
        .search-input    { background: var(--bg-input); border: 1px solid var(--border); border-radius: 3px; padding: 5px 10px; color: var(--text); font-size: 12px; outline: none; }
        .search-input:focus { border-color: var(--red); }

        /* ── Rows per page ── */
        .rpp-wrap        { display: flex; align-items: center; gap: 6px; font-size: 11.5px; color: var(--text-muted); }
        .rpp-wrap select { background: var(--bg-input); border: 1px solid var(--border); color: var(--text); padding: 3px 6px; border-radius: 2px; font-size: 11px; }

        /* ── Action icon ── */
        .action-btn      { background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 3px 5px; border-radius: 3px; transition: color 0.15s, background 0.15s; }
        .action-btn:hover { color: var(--text); background: rgba(255,255,255,0.07); }
        .action-btn.danger:hover { color: var(--red-light); }

        /* ── Page section layout ── */
        .ps-layout       { display: flex; height: calc(100vh - 42px - 60px); overflow: hidden; }
        .ps-sidebar      { width: 200px; min-width: 200px; background: var(--bg-card); border-right: 1px solid var(--border); overflow-y: auto; flex-shrink: 0; }
        .ps-main         { flex: 1; overflow-y: auto; }
        .ps-page-item    { display: flex; align-items: center; gap: 8px; padding: 9px 14px; font-size: 12px; color: var(--text-muted); cursor: pointer; border-left: 2px solid transparent; transition: all 0.15s; }
        .ps-page-item:hover  { background: rgba(255,255,255,0.04); color: var(--text); }
        .ps-page-item.active { color: var(--red-light); border-left-color: var(--red); background: rgba(229,57,53,0.08); font-weight: 500; }
        .ps-page-item .ps-icon { font-size: 10px; color: inherit; }

        /* ── Theme section ── */
        .theme-box       { background: var(--bg-input); border: 1px solid var(--border); border-radius: 4px; padding: 14px; }
        .theme-title     { font-size: 11px; font-weight: 600; color: var(--text-muted); margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 6px; }

        /* ── Widget box ── */
        .widget-box      { border: 1px solid var(--border); border-radius: 3px; padding: 10px 14px; margin-bottom: 10px; }
        .widget-header   { display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 600; color: var(--red-light); margin-bottom: 10px; }

        /* ── Sidebar collapse ── */
        .layout.sidebar-collapsed .sidebar { width: 0; min-width: 0; overflow: hidden; }
        .layout.sidebar-collapsed .sidebar * { opacity: 0; pointer-events: none; }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar        { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track  { background: transparent; }
        ::-webkit-scrollbar-thumb  { background: #555; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #666; }

        /* ── Pagination ── */
        .pagination      { display: flex; align-items: center; gap: 3px; }
        .page-btn        { padding: 4px 9px; background: var(--bg-input); border: 1px solid var(--border); border-radius: 2px; font-size: 11.5px; color: var(--text-muted); cursor: pointer; }
        .page-btn.active { background: var(--red); border-color: var(--red); color: white; }
        .page-btn:hover:not(.active) { color: var(--text); }

        /* ── Responsive field rows ── */
        @media(max-width:900px) { .form-row-label { grid-template-columns: 1fr; } }

        /* ── Page wrap / header ── */
        .page-wrap        { padding: 20px; }
        .page-header      { display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; }
        .page-title       { font-size: 14px; font-weight: 600; color: var(--text); }

        /* ── Action buttons in tables ── */
        .action-btns      { display: flex; align-items: center; gap: 5px; }
        .btn-icon-sm      { width: 28px; height: 28px; border: none; border-radius: 3px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; transition: opacity 0.15s; }
        .btn-icon-sm:hover { opacity: 0.8; }
        .btn-edit         { background: rgba(229,57,53,0.15); color: var(--red-light); }
        .btn-del          { background: rgba(239,83,80,0.15); color: #ff6b6b; }

        /* ── Table toolbar / search ── */
        .table-toolbar    { padding: 10px 12px; display: flex; align-items: center; justify-content: flex-end; border-bottom: 1px solid var(--border); }
        .tbl-search       { background: var(--bg-input); border: 1px solid var(--border); color: var(--text); padding: 5px 10px; border-radius: 3px; font-size: 12px; outline: none; min-width: 200px; }
        .tbl-search:focus { border-color: var(--red); }

        /* ── Toggle switch ── */
        .toggle-switch    { position: relative; display: inline-block; width: 36px; height: 20px; flex-shrink: 0; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .toggle-slider    { position: absolute; cursor: pointer; inset: 0; background: var(--toggle-off); border-radius: 20px; transition: background 0.2s; }
        .toggle-slider::before { content: ''; position: absolute; width: 14px; height: 14px; background: white; border-radius: 50%; left: 3px; top: 3px; transition: transform 0.2s; }
        .toggle-switch input:checked + .toggle-slider { background: var(--toggle-on); }
        .toggle-switch input:checked + .toggle-slider::before { transform: translateX(16px); }

        /* ── Alert (used in page-wrap) ── */
        .alert-success    { background: rgba(76,175,80,0.15); border: 1px solid rgba(76,175,80,0.3); color: #a5d6a7; padding: 10px 16px; border-radius: 3px; font-size: 12px; margin-bottom: 14px; }
    </style>
    @stack('styles')
</head>
<body>

@php
    $settings = $settings ?? \App\Models\SiteSetting::pluck('value','key')->toArray();
    $schoolInitial = strtoupper(substr($settings['school_name'] ?? $settings['cms_title'] ?? 'S', 0, 1));
@endphp

<div class="layout">

    {{-- ── SIDEBAR ──────────────────────────────────────────── --}}
    <aside class="sidebar">

        {{-- Logo --}}
        <div class="sidebar-logo">
            <div class="sidebar-logo-icon">{{ $schoolInitial }}</div>
            <div>
                <div class="sidebar-logo-text">{{ Str::limit($settings['school_name'] ?? tenant('name'), 20) }}</div>
                <div class="sidebar-logo-sub">Admin Panel</div>
            </div>
        </div>

        {{-- Main section --}}
        <div class="sidebar-section-label">Main</div>

        <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-home"></i></span> Dashboard
        </a>

        {{-- School Subscription --}}
        <a href="#" class="nav-item">
            <span class="nav-icon"><i class="fas fa-school"></i></span> School Subscription
        </a>

        {{-- 2FA Security --}}
        <a href="#" class="nav-item">
            <span class="nav-icon"><i class="fas fa-shield-halved"></i></span> 2FA Security
        </a>

        {{-- Frontend collapsible --}}
        <div class="nav-group">
            <div class="nav-group-header open" onclick="toggleNav('frontend-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-globe"></i></span>
                    Frontend
                </span>
                <span id="frontend-nav-arrow">−</span>
            </div>
            <div id="frontend-nav" class="nav-sub open">
                <a href="{{ route('admin.frontend.setting.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.setting.*') ? 'active' : '' }}">Setting</a>
                <a href="{{ route('admin.frontend.menus.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.menus.*') ? 'active' : '' }}">Menu</a>
                <a href="{{ route('admin.frontend.page-section.index', 'home') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.page-section.*') ? 'active' : '' }}">Page Section</a>
                <a href="{{ route('admin.frontend.manage-page.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.manage-page.*') ? 'active' : '' }}">Manage Page</a>
                <a href="{{ route('admin.frontend.sliders.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.sliders.*') ? 'active' : '' }}">Slider</a>
                <a href="{{ route('admin.frontend.features.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.features.*') ? 'active' : '' }}">Features</a>
                <a href="{{ route('admin.frontend.testimonials.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.testimonials.*') ? 'active' : '' }}">Testimonial</a>
                <a href="{{ route('admin.frontend.services.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.services.*') ? 'active' : '' }}">Service</a>
                <a href="{{ route('admin.frontend.faqs.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.faqs.*') ? 'active' : '' }}">Faq</a>
                <a href="{{ route('admin.frontend.gallery-categories.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.gallery-categories.*') ? 'active' : '' }}">Gallery Category</a>
                <a href="{{ route('admin.frontend.galleries.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.galleries.*') ? 'active' : '' }}">Gallery</a>
                <a href="{{ route('admin.frontend.news.index') }}"
                   class="nav-sub-item {{ request()->routeIs('admin.frontend.news.*') ? 'active' : '' }}">News</a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════
             SMS — SCHOOL MANAGEMENT SYSTEM
             ═══════════════════════════════════════════════ --}}
        <div class="sidebar-section-label" style="padding-top:14px">School Management</div>

        {{-- People group --}}
        <div class="nav-group">
            @php $peopleActive = request()->routeIs(['admin.admins.*','admin.teachers.*','admin.students.*','admin.parents.*','admin.accountants.*','admin.librarians.*']); @endphp
            <div class="nav-group-header {{ $peopleActive ? 'open' : '' }}" onclick="toggleNav('sms-people-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-users"></i></span> People
                </span>
                <span id="sms-people-nav-arrow">{{ $peopleActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-people-nav" class="nav-sub {{ $peopleActive ? 'open' : '' }}">
                <a href="{{ route('admin.admins.index') }}"        class="nav-sub-item {{ request()->routeIs('admin.admins.*')      ? 'active' : '' }}">Admins</a>
                <a href="{{ route('admin.teachers.index') }}"      class="nav-sub-item {{ request()->routeIs('admin.teachers.*')    ? 'active' : '' }}">Teachers</a>
                <a href="{{ route('admin.students.index') }}"      class="nav-sub-item {{ request()->routeIs('admin.students.*')    ? 'active' : '' }}">Students</a>
                <a href="{{ route('admin.parents.index') }}"       class="nav-sub-item {{ request()->routeIs('admin.parents.*')     ? 'active' : '' }}">Parents</a>
                <a href="{{ route('admin.accountants.index') }}"   class="nav-sub-item {{ request()->routeIs('admin.accountants.*') ? 'active' : '' }}">Accountants</a>
                <a href="{{ route('admin.librarians.index') }}"    class="nav-sub-item {{ request()->routeIs('admin.librarians.*')  ? 'active' : '' }}">Librarians</a>
            </div>
        </div>

        {{-- Academic group --}}
        <div class="nav-group">
            @php $acaActive = request()->routeIs(['admin.sms.classes.*','admin.sms.sections.*','admin.sms.academic-sessions.*']); @endphp
            <div class="nav-group-header {{ $acaActive ? 'open' : '' }}" onclick="toggleNav('sms-aca-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-graduation-cap"></i></span> Academic
                </span>
                <span id="sms-aca-nav-arrow">{{ $acaActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-aca-nav" class="nav-sub {{ $acaActive ? 'open' : '' }}">
                <a href="{{ route('admin.sms.classes.index') }}"           class="nav-sub-item {{ request()->routeIs('admin.sms.classes.*')           ? 'active' : '' }}">Classes</a>
                <a href="{{ route('admin.sms.sections.index') }}"          class="nav-sub-item {{ request()->routeIs('admin.sms.sections.*')          ? 'active' : '' }}">Sections</a>
                <a href="{{ route('admin.sms.academic-sessions.index') }}" class="nav-sub-item {{ request()->routeIs('admin.sms.academic-sessions.*') ? 'active' : '' }}">Academic Sessions</a>
            </div>
        </div>

        {{-- Attendance group --}}
        <div class="nav-group">
            @php $attActive = request()->is(['admin/attendance*']); @endphp
            <div class="nav-group-header {{ $attActive ? 'open' : '' }}" onclick="toggleNav('sms-att-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-calendar-check"></i></span> Attendance
                </span>
                <span id="sms-att-nav-arrow">{{ $attActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-att-nav" class="nav-sub {{ $attActive ? 'open' : '' }}">
                <a href="{{ url('admin/attendance/student_attendance') }}"       class="nav-sub-item {{ request()->is('admin/attendance/student_attendance*')       ? 'active' : '' }}">Student Attendance</a>
                <a href="{{ url('admin/attendance/attendance_report') }}"        class="nav-sub-item {{ request()->is('admin/attendance/attendance_report*')        ? 'active' : '' }}">Student Report</a>
                <a href="{{ url('admin/attendance/teacher_attendance') }}"       class="nav-sub-item {{ request()->is('admin/attendance/teacher_attendance') ? 'active' : '' }}">Teacher Attendance</a>
                <a href="{{ url('admin/attendance/teacher_attendance_report') }}" class="nav-sub-item {{ request()->is('admin/attendance/teacher_attendance_report*') ? 'active' : '' }}">Teacher Report</a>
            </div>
        </div>

        {{-- Fee Management group --}}
        <div class="nav-group">
            @php $feeActive = request()->is(['admin/fee*','admin/fee_type*','admin/fee_group*']); @endphp
            <div class="nav-group-header {{ $feeActive ? 'open' : '' }}" onclick="toggleNav('sms-fee-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-money-bill-wave"></i></span> Fee Management
                </span>
                <span id="sms-fee-nav-arrow">{{ $feeActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-fee-nav" class="nav-sub {{ $feeActive ? 'open' : '' }}">
                <a href="{{ url('admin/fee_type/list') }}"      class="nav-sub-item {{ request()->is('admin/fee_type*')      ? 'active' : '' }}">Fee Types</a>
                <a href="{{ url('admin/fee_group/list') }}"     class="nav-sub-item {{ request()->is('admin/fee_group*')     ? 'active' : '' }}">Fee Groups</a>
                <a href="{{ url('admin/fee_group/allocate') }}" class="nav-sub-item {{ request()->is('admin/fee_group/allocate*') ? 'active' : '' }}">Fees Allocation</a>
                <a href="{{ url('admin/fee/list') }}"           class="nav-sub-item {{ request()->is('admin/fee/list*')      ? 'active' : '' }}">Student Fees</a>
                <a href="{{ url('admin/fee/payment_report') }}" class="nav-sub-item {{ request()->is('admin/fee/payment_report*') ? 'active' : '' }}">Payment Report</a>
            </div>
        </div>

        {{-- Examination group --}}
        <div class="nav-group">
            @php $exActive = request()->is(['admin/examination*']); @endphp
            <div class="nav-group-header {{ $exActive ? 'open' : '' }}" onclick="toggleNav('sms-ex-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-clipboard-list"></i></span> Examinations
                </span>
                <span id="sms-ex-nav-arrow">{{ $exActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-ex-nav" class="nav-sub {{ $exActive ? 'open' : '' }}">
                <a href="{{ url('admin/examination/exam/list') }}"         class="nav-sub-item {{ request()->is('admin/examination/exam/list*')        ? 'active' : '' }}">Exam List</a>
                <a href="{{ url('admin/examination/exam_schedule') }}"     class="nav-sub-item {{ request()->is('admin/examination/exam_schedule*')    ? 'active' : '' }}">Schedule</a>
                <a href="{{ url('admin/examination/marks_register') }}"    class="nav-sub-item {{ request()->is('admin/examination/marks_register*')   ? 'active' : '' }}">Marks Register</a>
                <a href="{{ url('admin/examination/marks_grade/list') }}"  class="nav-sub-item {{ request()->is('admin/examination/marks_grade*')      ? 'active' : '' }}">Marks Grade</a>
            </div>
        </div>

        {{-- Library group --}}
        <div class="nav-group">
            @php $libActive = request()->is(['admin/library*']); @endphp
            <div class="nav-group-header {{ $libActive ? 'open' : '' }}" onclick="toggleNav('sms-lib-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-book-open"></i></span> Library
                </span>
                <span id="sms-lib-nav-arrow">{{ $libActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-lib-nav" class="nav-sub {{ $libActive ? 'open' : '' }}">
                <a href="{{ url('admin/library/book/list') }}"         class="nav-sub-item {{ request()->is('admin/library/book*')   ? 'active' : '' }}">Books</a>
                <a href="{{ url('admin/library/issue/list') }}"        class="nav-sub-item {{ request()->is('admin/library/issue*')  ? 'active' : '' }}">Issue / Return</a>
                <a href="{{ url('admin/library/fine/list') }}"         class="nav-sub-item {{ request()->is('admin/library/fine*')   ? 'active' : '' }}">Fines</a>
                <a href="{{ url('admin/library/return_policy') }}"     class="nav-sub-item {{ request()->is('admin/library/return_policy*') ? 'active' : '' }}">Return Policy</a>
            </div>
        </div>

        {{-- Homework group --}}
        <div class="nav-group">
            @php $hwActive = request()->is(['admin/homework*']); @endphp
            <div class="nav-group-header {{ $hwActive ? 'open' : '' }}" onclick="toggleNav('sms-hw-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-pencil"></i></span> Homework
                </span>
                <span id="sms-hw-nav-arrow">{{ $hwActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-hw-nav" class="nav-sub {{ $hwActive ? 'open' : '' }}">
                <a href="{{ url('admin/homework/homework') }}"        class="nav-sub-item {{ request()->is('admin/homework/homework') ? 'active' : '' }}">Homework</a>
                <a href="{{ url('admin/homework/homework_report') }}" class="nav-sub-item {{ request()->is('admin/homework/homework_report*') ? 'active' : '' }}">Report</a>
            </div>
        </div>

        {{-- Certificates & ID Cards group --}}
        <div class="nav-group">
            @php $certActive = request()->is(['admin/certificate*','admin/id_card*']); @endphp
            <div class="nav-group-header {{ $certActive ? 'open' : '' }}" onclick="toggleNav('sms-cert-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-id-card"></i></span> Certificates &amp; IDs
                </span>
                <span id="sms-cert-nav-arrow">{{ $certActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-cert-nav" class="nav-sub {{ $certActive ? 'open' : '' }}">
                <a href="{{ url('admin/certificate/list') }}"            class="nav-sub-item {{ request()->is('admin/certificate/list*')           ? 'active' : '' }}">Cert. Templates</a>
                <a href="{{ url('admin/certificate/student-generate') }}" class="nav-sub-item {{ request()->is('admin/certificate/student*')       ? 'active' : '' }}">Student Cert.</a>
                <a href="{{ url('admin/certificate/employee-generate') }}" class="nav-sub-item {{ request()->is('admin/certificate/employee*')     ? 'active' : '' }}">Employee Cert.</a>
                <a href="{{ url('admin/id_card/list') }}"                class="nav-sub-item {{ request()->is('admin/id_card/list*')               ? 'active' : '' }}">ID Templates</a>
                <a href="{{ url('admin/id_card/student_generate') }}"    class="nav-sub-item {{ request()->is('admin/id_card/student_generate*')   ? 'active' : '' }}">Student IDs</a>
                <a href="{{ url('admin/id_card/staff_generate') }}"      class="nav-sub-item {{ request()->is('admin/id_card/staff_generate*')     ? 'active' : '' }}">Staff IDs</a>
            </div>
        </div>

        {{-- Communicate group --}}
        <div class="nav-group">
            @php $comActive = request()->is(['admin/communicate*']); @endphp
            <div class="nav-group-header {{ $comActive ? 'open' : '' }}" onclick="toggleNav('sms-com-nav', this)">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span class="nav-group-icon"><i class="fas fa-bullhorn"></i></span> Communicate
                </span>
                <span id="sms-com-nav-arrow">{{ $comActive ? '−' : '+' }}</span>
            </div>
            <div id="sms-com-nav" class="nav-sub {{ $comActive ? 'open' : '' }}">
                <a href="{{ url('admin/communicate/notice_board') }}" class="nav-sub-item {{ request()->is('admin/communicate/notice_board*') ? 'active' : '' }}">Notice Board</a>
                <a href="{{ url('admin/communicate/send_email') }}"   class="nav-sub-item {{ request()->is('admin/communicate/send_email*')   ? 'active' : '' }}">Send Email</a>
            </div>
        </div>

        {{-- Messages & Account --}}
        <div class="sidebar-section-label" style="padding-top:8px">Account</div>
        <a href="{{ url('admin/chat') }}"             class="nav-item {{ request()->is('admin/chat*')    ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-comments"></i></span> Messages
        </a>
        <a href="{{ url('admin/account') }}"          class="nav-item {{ request()->is('admin/account*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-circle-user"></i></span> My Account
        </a>

    </aside>

    {{-- ── MAIN AREA ─────────────────────────────────────────── --}}
    <div class="main-wrap">

        {{-- ── TOPBAR — 12-column grid ──────────────────────────────── --}}
        <div class="topbar">

            {{-- LEFT (cols 1-6): toggle + title + breadcrumb --}}
            <div class="topbar-left">
                <button class="sidebar-toggle" onclick="document.querySelector('.layout').classList.toggle('sidebar-collapsed')" title="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="topbar-title">@yield('page-title', 'Frontend')</span>
                @hasSection('breadcrumb')
                    <div class="topbar-sep"></div>
                    <div class="topbar-breadcrumb">@yield('breadcrumb')</div>
                @endif
            </div>

            {{-- RIGHT (cols 7-12): action icons --}}
            <div class="topbar-right">

                {{-- Language --}}
                <button class="topbar-btn" title="Language">
                    <i class="fas fa-globe"></i>
                </button>

                {{-- Calendar --}}
                <button class="topbar-btn" title="Calendar">
                    <i class="fas fa-calendar-days"></i>
                </button>

                {{-- Messages --}}
                <button class="topbar-btn" title="Messages">
                    <i class="fas fa-comment-dots"></i>
                    <span class="topbar-badge">3</span>
                </button>

                {{-- Notifications --}}
                <button class="topbar-btn" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="topbar-badge">5</span>
                </button>

                {{-- Profile dropdown --}}
                <div class="tb-dd-wrap">
                    <div class="topbar-avatar" onclick="toggleDrop('profile-drop')" title="Profile">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="tb-dropdown" id="profile-drop">
                        <a href="#" class="tb-dd-item"><i class="fas fa-user" style="width:14px;"></i> My Profile</a>
                        <a href="#" class="tb-dd-item"><i class="fas fa-lock" style="width:14px;"></i> Change Password</a>
                        <hr class="tb-dd-sep">
                        <a href="{{ route('admin.logout') }}" class="tb-dd-item"
                           onclick="event.preventDefault();document.getElementById('logout-form').submit()">
                            <i class="fas fa-right-from-bracket" style="width:14px;color:var(--red-light);"></i>
                            <span style="color:var(--red-light);">Logout</span>
                        </a>
                        <form id="logout-form" action="{{ route('admin.logout') }}" method="POST" style="display:none">@csrf</form>
                    </div>
                </div>

            </div>
        </div>
        {{-- ────────────────────────────────────────────────────────── --}}

        {{-- Flash messages --}}
        <div style="padding:0 20px;">
            @if(session('success'))
                <div class="alert alert-success" style="margin-top:12px;">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger" style="margin-top:12px;">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" style="margin-top:12px;">
                    @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
                </div>
            @endif
        </div>

        {{-- Select Ground --}}
        <div class="select-ground">
            <div class="select-ground-title">Select Ground</div>
            <div class="ground-row">
                <div style="flex:1;max-width:500px;">
                    <label class="form-label">Branch <span class="req">*</span></label>
                    <div class="form-select-wrap">
                        <select class="form-control" style="max-width:500px;" id="branch-select">
                            <option value="{{ tenant('id') }}">{{ $settings['school_name'] ?? tenant('name') }}</option>
                        </select>
                    </div>
                </div>
                <div style="margin-left:auto;margin-top:18px;">
                    <button class="filter-btn" type="button">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
            </div>
        </div>

        {{-- Page Content --}}
        @yield('content')

    </div>
</div>

<script>
// Profile / notification dropdowns
function toggleDrop(id) {
    const el = document.getElementById(id);
    const wasOpen = el.classList.contains('open');
    // close all first
    document.querySelectorAll('.tb-dropdown').forEach(d => d.classList.remove('open'));
    if (!wasOpen) el.classList.add('open');
}
document.addEventListener('click', e => {
    if (!e.target.closest('.tb-dd-wrap') && !e.target.closest('.topbar-btn')) {
        document.querySelectorAll('.tb-dropdown').forEach(d => d.classList.remove('open'));
    }
});

function toggleNav(id, header) {
    const nav   = document.getElementById(id);
    const arrow = document.getElementById(id + '-arrow');
    if (nav.classList.contains('open')) {
        nav.classList.remove('open');
        if(arrow) arrow.textContent = '+';
        header.classList.remove('open');
    } else {
        nav.classList.add('open');
        if(arrow) arrow.textContent = '−';
        header.classList.add('open');
    }
}

// Tabs
function showTab(groupId, tabKey) {
    const group = document.getElementById(groupId);
    if (!group) return;
    group.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
    group.querySelectorAll('.tab-content').forEach(c => { c.style.display = 'none'; c.classList.remove('active'); });
    const tabBtn = group.querySelector('[data-tab="' + tabKey + '"]');
    const tabContent = group.querySelector('#tab-' + tabKey);
    if (tabBtn) tabBtn.classList.add('active');
    if (tabContent) { tabContent.style.display = 'block'; tabContent.classList.add('active'); }
}

// Table search/filter
function filterTable(tableId, query) {
    const tbl  = document.getElementById(tableId);
    if (!tbl) return;
    const rows = tbl.querySelectorAll('tbody tr');
    const q    = query.toLowerCase();
    rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

// Toggle publish via AJAX
function togglePublish(id, el) {
    fetch('{{ url('/admin/frontend/menus') }}/' + id + '/toggle', {
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }
    }).then(r => r.json()).then(data => {
        const slider = el.querySelector('.toggle-slider');
        // The input checkbox state is updated server-side; reflect it
    });
}

// Color picker sync
document.querySelectorAll('input[type=color]').forEach(cp => {
    const txtId = cp.dataset.textId;
    const txt   = txtId ? document.getElementById(txtId) : null;
    if (txt) {
        cp.addEventListener('input', () => { txt.value = cp.value; });
        txt.addEventListener('input', () => { cp.value = txt.value; });
    }
});
</script>
@stack('scripts')
</body>
</html>
