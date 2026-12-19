@php
    $isSuperPanel = request()->routeIs('superadmin.*');
    $panelPrefix = $isSuperPanel ? 'superadmin' : 'admin';
    $isProgramFormPage = request()->routeIs(
        'admin.programs.create',
        'admin.programs.cooperation.form',
        'admin.programs.show',
        'admin.programs.phase2',
        'superadmin.programs.show'
    );
    $isAssistanceFormPage = request()->routeIs(
        'admin.assistance.create',
        'admin.assistance.show',
        'admin.assistance.phase2',
        'superadmin.assistance.show'
    );
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dashboard Admin' }} — LENSA TJSL INKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(request()->routeIs('admin.programs.create', 'admin.programs.cooperation.form', 'admin.programs.show', 'admin.programs.phase2', 'admin.assistance.create', 'admin.assistance.show', 'admin.assistance.phase2', 'superadmin.programs.show', 'superadmin.assistance.show'))
        @include('admin.partials.form-styles')
    @endif
    <style>
        /* Critical shell: keeps the admin layout correct even before Vite rebuilds. */
        .admin-shell{min-height:100vh;background:#f5f5f5;font-family:Poppins,sans-serif;color:#0f172a}
        .admin-header{position:fixed;top:0;left:0;right:0;z-index:50;height:64px;display:flex;align-items:center;justify-content:space-between;padding:0 24px;background:#fff;border-bottom:1px solid #e5e7eb}
        .admin-navbar-logo{display:block;height:36px;width:auto;max-width:180px;object-fit:contain}
        .admin-header>div{display:flex;align-items:center;gap:16px}.admin-header svg{display:block;width:24px;height:24px}.admin-header a[aria-label="Profil"] svg{width:32px;height:32px}
        .admin-greeting{display:inline-block;border:1px solid #0f172a;border-radius:999px;padding:6px 16px;font-size:14px;color:#0f172a;white-space:nowrap}
        .admin-sidebar{position:fixed;top:64px;left:0;bottom:0;z-index:40;width:256px;overflow-x:hidden;overflow-y:auto;background:#fff;border-right:1px solid #e5e7eb}
        .admin-sidebar nav{padding:16px}.admin-sidebar a,.admin-sidebar summary{box-sizing:border-box;text-decoration:none;color:#0f172a}.admin-sidebar svg{display:block;width:24px;height:24px;flex:none}
        .admin-sidebar button[data-sidebar-toggle]{display:flex;width:100%;align-items:center;justify-content:space-between;border:0;background:transparent;font:inherit;text-align:left;cursor:pointer}        .admin-sidebar button[data-sidebar-toggle]>span:first-child{display:flex;align-items:center;gap:8px}.admin-sidebar #program-menu,.admin-sidebar #pumk-internal-menu,.admin-sidebar #pumk-bri-menu{padding-left:32px}.admin-sidebar #program-menu a,.admin-sidebar #pumk-internal-menu a,.admin-sidebar #pumk-bri-menu a{display:block;padding:8px 12px}.admin-sidebar .hidden{display:none}
        .admin-main{min-height:100vh;margin-left:256px;padding:96px 32px 32px}
        .admin-mobile-toggle,.admin-overlay{display:none}.collapsed-nav-icon{display:none}
        .admin-shell,.admin-sidebar,.admin-main{transition:width .2s,margin-left .2s}.sidebar-collapsed .admin-sidebar{width:74px}.sidebar-collapsed .admin-main{margin-left:74px}        .sidebar-collapsed .admin-sidebar nav{padding:16px 7px}.sidebar-collapsed .admin-title-text,.sidebar-collapsed .nav-label{display:none!important}.sidebar-collapsed .sidebar-title{height:42px;margin-bottom:7px;justify-content:center}.sidebar-collapsed .sidebar-title button{display:grid;width:58px;height:42px;place-items:center}.sidebar-collapsed .sidebar-title svg{width:30px;height:30px;stroke-width:1.8}.sidebar-collapsed .admin-sidebar button[data-sidebar-toggle]{display:grid!important;width:58px;height:52px;margin:0 auto 1px;place-items:center;padding:0!important;border-radius:0}.sidebar-collapsed .admin-sidebar button[data-sidebar-toggle]>span:first-child{display:grid;place-items:center}.sidebar-collapsed .admin-sidebar button[data-sidebar-toggle] [data-chevron]{display:none}.sidebar-collapsed .admin-sidebar button[data-sidebar-toggle] .text-xl{display:block;width:31px;height:31px;font-size:0;background-position:center;background-repeat:no-repeat;background-size:31px}.sidebar-collapsed .admin-sidebar nav>div:nth-of-type(2) .text-xl{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M4.5 5.25h4.75A2.75 2.75 0 0 1 12 8v11a2.75 2.75 0 0 0-2.75-2.75H4.5v-11Zm15 0h-4.75A2.75 2.75 0 0 0 12 8v11a2.75 2.75 0 0 1 2.75-2.75h4.75v-11Z'/%3E%3Cpath d='M7 8h2M7 11h2M15 8h2M15 11h2'/%3E%3C/svg%3E")}.sidebar-collapsed .admin-sidebar nav>div:nth-of-type(3) .text-xl{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m4 7 8-4 8 4-8 4-8-4Zm0 0v10l8 4 8-4V7m-8 4v10'/%3E%3C/svg%3E")}.sidebar-collapsed #program-menu{display:block!important;padding-left:0}.sidebar-collapsed .admin-sidebar a{display:grid!important;width:58px;height:52px;margin:0 auto 1px;place-items:center;padding:0!important;border-radius:0;font-size:0}.sidebar-collapsed .admin-sidebar a>svg{display:none}.sidebar-collapsed .admin-sidebar a>.collapsed-nav-icon{display:block;width:31px;height:31px;stroke:#050505;stroke-width:1.8}.sidebar-collapsed .admin-sidebar .home-link>svg{display:block;width:31px;height:31px;stroke-width:1.8}.sidebar-collapsed .admin-sidebar a.is-active{background:#eeeeee}.sidebar-collapsed .logout-form{display:none}
        .sidebar-collapsed #teras-menu,.sidebar-collapsed #pumk-internal-menu,.sidebar-collapsed #pumk-bri-menu{display:block!important;padding-left:0}
        @media(max-width:1023px){.admin-sidebar{transform:translateX(-100%);transition:transform .2s}.admin-sidebar:not(.-translate-x-full){transform:translateX(0)}.admin-main{margin-left:0;padding:96px 20px 32px}.admin-mobile-toggle{display:block;position:fixed;top:76px;left:16px;z-index:45;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:8px}.admin-overlay:not(.hidden){display:block;position:fixed;inset:0;z-index:30;background:rgba(0,0,0,.3)}}
        .sidebar-collapsed .admin-sidebar button[data-sidebar-toggle]{background:#eeeeee}
        .sidebar-collapsed #program-menu a:nth-child(1) .collapsed-nav-icon{stroke:transparent;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 3.75h12v16.5H6zM9 3.75v6l3-2 3 2v-6M8.5 17h7'/%3E%3C/svg%3E") center/31px no-repeat}
        .notification-link{position:relative}.notification-badge{position:absolute;right:-5px;top:-5px;display:grid;min-width:18px;height:18px;place-items:center;border-radius:999px;background:#ff0009;color:#fff;font-size:10px;font-weight:700}.notification-badge.hidden{display:none}
        .super-panel .super-menu-link,.super-panel .super-menu-button{box-sizing:border-box;display:flex;width:100%;min-height:43px;align-items:center;gap:10px;border:0;border-radius:8px;background:transparent;padding:9px 12px;color:#0f172a;font:inherit;text-align:left;text-decoration:none;cursor:pointer}.super-panel .super-menu-link:hover,.super-panel .super-menu-button:hover,.super-panel .super-menu-link.is-active{background:#f1f1f1}.super-panel .super-menu-link>svg,.super-panel .super-menu-button>span>svg{display:block;width:25px;height:25px;flex:0 0 25px;stroke-width:1.8}.super-panel .super-menu-button{justify-content:space-between}.super-panel .super-menu-button>span{display:flex;align-items:center;gap:10px}.super-panel .menu-chevron{width:16px;height:16px;transition:transform .2s}.super-panel .super-submenu{padding-left:35px}.super-panel .super-submenu a{display:block;border-radius:7px;padding:8px 10px;color:#0f172a;text-decoration:none}.super-panel .super-submenu a:hover{background:#f1f1f1}.sidebar-collapsed.super-panel .super-submenu{display:none!important}.sidebar-collapsed.super-panel .super-menu-link,.sidebar-collapsed.super-panel .super-menu-button{display:grid!important;width:58px;height:52px;margin:0 auto 3px;place-items:center;padding:0}.sidebar-collapsed.super-panel .super-menu-link>svg,.sidebar-collapsed.super-panel .super-menu-button>span>svg{display:block!important;width:31px;height:31px}.sidebar-collapsed.super-panel .super-menu-button>span{display:grid;place-items:center}.sidebar-collapsed.super-panel .super-menu-button>.menu-chevron{display:none}.sidebar-collapsed.super-panel .super-menu-link::before{content:none!important}
        .super-panel .admin-header{height:70px;padding:0 40px}.super-panel .admin-sidebar{top:70px;width:300px}.super-panel .admin-main{margin-left:300px;padding:88px 20px 40px}.super-panel .admin-sidebar nav{padding:16px 20px}.sidebar-collapsed.super-panel .admin-sidebar{width:63px}.sidebar-collapsed.super-panel .admin-main{margin-left:63px}.sidebar-collapsed.super-panel .admin-sidebar nav{padding:16px 2px}.sidebar-collapsed.super-panel .super-menu-link,.sidebar-collapsed.super-panel .super-menu-button{width:58px}        .super-panel .admin-navbar-logo{height:36px;max-width:160px}
        .sidebar-collapsed .admin-sidebar .monitoring-nav-link>svg{display:block;width:31px;height:31px}
        @media(max-width:1023px){.super-panel .admin-main{margin-left:0;padding:96px 20px 32px}.super-panel .admin-sidebar{width:300px}}
        .admin-sidebar{width:288px}
        .admin-main{margin-left:288px}
        .admin-sidebar svg{width:20px;height:20px;flex:0 0 20px;stroke-width:1.75}
        .admin-sidebar button[data-sidebar-toggle]{min-height:44px}
        .admin-sidebar button[data-sidebar-toggle]>span:first-child{min-width:0;gap:12px}
        .admin-sidebar button[data-sidebar-toggle] [data-chevron]{width:16px;height:16px;flex:0 0 16px;transition:transform .2s}
        .admin-sidebar button[aria-expanded=true] [data-chevron]{transform:rotate(180deg)}
        .admin-sidebar .nav-label,.admin-sidebar .sidebar-submenu-link span{min-width:0;white-space:nowrap}
        .admin-sidebar .sidebar-nav-link,.admin-sidebar .sidebar-menu-button{min-height:44px}
        .admin-sidebar #program-menu,.admin-sidebar #pumk-internal-menu,.admin-sidebar #pumk-bri-menu,.admin-sidebar #teras-menu{margin-left:20px!important;border-left:1px solid #e2e8f0!important;padding:4px 0 4px 8px!important}
        .admin-sidebar #program-menu a,.admin-sidebar #pumk-internal-menu a,.admin-sidebar #pumk-bri-menu a,.admin-sidebar #teras-menu a{display:flex;min-height:38px;align-items:center;gap:12px;border-radius:12px;padding:8px 12px;color:#334155;font-size:13px;line-height:1.25;transition:background-color .2s,color .2s}
        .admin-sidebar .sidebar-submenu-link:hover,.admin-sidebar .sidebar-nav-link:hover,.admin-sidebar .sidebar-menu-button:hover{background:#f8fafc}
        .admin-sidebar a.is-active,.admin-sidebar button.is-active{background:#eff6ff;color:#1d4ed8;font-weight:600}
        .admin-sidebar .sidebar-submenu-link svg{width:16px;height:16px;flex:0 0 16px}
        .super-panel .super-menu-link,.super-panel .super-menu-button{min-height:44px;gap:12px;border-radius:12px}
        .super-panel .super-menu-link>svg,.super-panel .super-menu-button>span>svg{width:20px;height:20px;flex:0 0 20px;stroke-width:1.75}
        .super-panel .super-menu-button>span{min-width:0;gap:12px}
        .super-panel .super-menu-button .menu-chevron{width:16px;height:16px;flex:0 0 16px;transition:transform .2s}
        .super-panel .super-menu-button[aria-expanded=true] .menu-chevron{transform:rotate(180deg)}
        .super-panel .super-submenu{margin:4px 0 4px 20px;border-left:1px solid #e2e8f0;padding:4px 0 4px 8px}
        .super-panel .super-submenu a{display:flex;min-height:38px;align-items:center;gap:12px;border-radius:12px;padding:8px 12px;color:#334155;font-size:13px;line-height:1.25;white-space:nowrap;transition:background-color .2s,color .2s}
        .super-panel .super-submenu a>svg{width:16px;height:16px;flex:0 0 16px;stroke-width:1.75}
        .super-panel .super-submenu a.is-active,.super-panel .super-menu-link.is-active{background:#eff6ff;color:#1d4ed8;font-weight:600}
        .sidebar-collapsed .admin-sidebar a{display:flex!important;width:58px;height:52px;justify-content:center;margin:0 auto 1px;padding:0!important;border-radius:12px;font-size:0}
        .sidebar-collapsed .admin-sidebar a>svg,.sidebar-collapsed .admin-sidebar .home-link>svg{display:block!important;width:22px;height:22px;flex:0 0 22px}
        .sidebar-collapsed .admin-sidebar a>span{display:none!important}
        .sidebar-collapsed .admin-sidebar button[data-sidebar-toggle]>span:first-child{display:flex;justify-content:center}
        .sidebar-collapsed .admin-sidebar .nav-submenu.hidden{display:none!important}
        .sidebar-collapsed .admin-sidebar .nav-submenu:not(.hidden){display:block!important;width:58px;margin:0 auto!important;padding:4px 0!important;border-left:0!important}
        .sidebar-collapsed .admin-sidebar .nav-submenu a{display:flex!important;width:52px;height:44px;justify-content:center;margin:0 auto;padding:0!important;font-size:0}
        .sidebar-collapsed .admin-sidebar .nav-submenu a>svg{display:block!important;width:20px;height:20px;flex:0 0 20px}
        .sidebar-collapsed .admin-sidebar .nav-submenu a>span{display:none!important}
        .sidebar-collapsed .admin-sidebar #program-menu,.sidebar-collapsed .admin-sidebar #pumk-internal-menu,.sidebar-collapsed .admin-sidebar #pumk-bri-menu,.sidebar-collapsed .admin-sidebar #teras-menu,.sidebar-collapsed.super-panel .super-submenu{display:none!important;margin:0!important;padding:0!important;border:0!important}
        .sidebar-collapsed .admin-sidebar .nav-label,.sidebar-collapsed .admin-sidebar .admin-title-text{display:none!important}
        .sidebar-collapsed .admin-sidebar [data-chevron],.sidebar-collapsed.super-panel .menu-chevron{display:none!important}
        .sidebar-collapsed .admin-sidebar .sidebar-nav-link,.sidebar-collapsed .admin-sidebar .sidebar-menu-button,.sidebar-collapsed.super-panel .super-menu-link,.sidebar-collapsed.super-panel .super-menu-button{justify-content:center!important;justify-items:center;padding-left:0!important;padding-right:0!important}
        .sidebar-collapsed .admin-sidebar .sidebar-nav-link>svg,.sidebar-collapsed .admin-sidebar .sidebar-menu-button>span>svg,.sidebar-collapsed.super-panel .super-menu-link>svg,.sidebar-collapsed.super-panel .super-menu-button>span>svg{width:20px!important;height:20px!important;flex:0 0 20px!important}
        @media(max-width:1023px){.admin-main,.super-panel .admin-main{margin-left:0!important}.admin-sidebar{width:288px}}
    </style>
</head>
<body @class([
    'program-form-page' => $isProgramFormPage,
    'assistance-form-page' => $isAssistanceFormPage,
])>
<div
    @class([
        'admin-shell min-h-screen bg-[#f5f5f5]',
        'super-panel' => $isSuperPanel,
    ])
    data-admin-shell
>
    <header class="admin-header fixed left-0 right-0 top-0 z-50 flex h-16 items-center justify-between border-b bg-white px-6">
        <a href="{{ route($panelPrefix.'.home') }}" class="flex items-center gap-2" aria-label="Dashboard {{ $isSuperPanel?'Super Admin':'Admin' }}">
            <img src="{{ asset('images/LOGO TJSL.png') }}" class="admin-navbar-logo h-9 w-auto object-contain" alt="TJSL INKA">
        </a>
        <div class="flex items-center gap-4">
            <span class="admin-greeting">Hi, {{ $isSuperPanel ? 'Super Admin' : (auth()->user()->nama_depan ? auth()->user()->nama_depan.' User' : 'Admin User') }}</span>
            <a href="{{ route($panelPrefix.'.notifications') }}" aria-label="Notifikasi" class="notification-link rounded-full p-1 hover:bg-slate-100"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.86 17.08a24.8 24.8 0 0 0 5.45-1.31A8.97 8.97 0 0 1 18 9.75V9a6 6 0 0 0-12 0v.75a8.97 8.97 0 0 1-2.31 6.02c1.77.58 3.59 1.02 5.45 1.31m5.72 0a24.25 24.25 0 0 1-5.72 0m5.72 0a3 3 0 1 1-5.72 0"/></svg><span data-notification-badge class="notification-badge hidden">0</span></a>
            <a href="{{ route($panelPrefix.'.profile') }}" aria-label="Profil" class="rounded-full p-1 hover:bg-slate-100"><svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.12a7.5 7.5 0 0 1 15 0"/></svg></a>
        </div>
    </header>

    <button class="admin-mobile-toggle" data-admin-menu-button aria-label="Buka navigasi"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>

    <aside class="admin-sidebar fixed bottom-0 left-0 top-16 z-40 w-72 overflow-x-hidden overflow-y-auto border-r bg-white -translate-x-full lg:translate-x-0" data-admin-sidebar>
        <nav class="space-y-1 p-4 text-[15px] font-medium">
            @if($isSuperPanel)
            @include('superadmin.partials.sidebar')
            @else
            <div class="sidebar-title mb-4 flex items-center justify-between text-xl font-bold"><span class="admin-title-text">Admin</span><button type="button" data-sidebar-collapse aria-label="Perkecil sidebar"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button></div>
            <a href="{{ route('admin.home') }}" title="Home" class="home-link sidebar-nav-link flex items-center gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.home')?'is-active':'' }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10.75 9-7.5 9 7.5M5.25 9.5v10.75h5.25v-6h3v6h5.25V9.5"/></svg><span class="nav-label">Home</span>
            </a>
            <div>
                <button type="button" title="Program TJSL" data-sidebar-toggle="program-menu" aria-expanded="{{ request()->routeIs('admin.programs.*', 'admin.report-program', 'admin.tpb-rka.*') ? 'true' : 'false' }}" class="sidebar-menu-button flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.programs.*', 'admin.report-program', 'admin.tpb-rka.*') ? 'is-active' : '' }}">
                    <span class="flex min-w-0 items-center gap-3"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.25h6l2 2h8.5v10.5H3.75zM3.75 8.25V5.5h6l2 2h8.5"/></svg><span class="nav-label">Program TJSL</span></span>
                    <svg data-chevron class="h-4 w-4 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="program-menu" class="nav-submenu ml-5 space-y-1 border-l border-slate-200 pl-2 {{ request()->routeIs('admin.programs.*', 'admin.report-program', 'admin.tpb-rka.*') ? '' : 'hidden' }}">
                    <a href="{{ route('admin.programs.index') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.programs.index','admin.programs.show','admin.programs.phase2')?'is-active':'' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="4" y="4.5" width="16" height="15" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16 9"/></svg><span>Status Program</span></a>
                    <a href="{{ route('admin.programs.create') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.programs.create','admin.programs.cooperation.form')?'is-active':'' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 3.75H6a2 2 0 0 0-2 2v12.5a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.5zM13 4v6h6m-7 3v6m-3-3h6"/></svg><span>Buat Program Baru</span></a>
                    <a href="{{ route('admin.report-program') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.report-program') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25h16M6.5 16V10m5 6V5m5 11v-4"/></svg><span>Report Program</span></a>
                    <a href="{{ route('admin.programs.import-lampau') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.programs.import-lampau*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 3.75H6a2 2 0 0 0-2 2v12.5a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.5zM13 4v6h6M8 14h1.5v3H8zm3.25-1h1.5v4h-1.5zm3.25 1.5H16v2h-1.5z"/></svg><span>Input Program Lampau</span></a>
                    <a href="{{ route('admin.tpb-rka.index') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.tpb-rka.*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8M8 11h2m4 0h2m-8 4h2m4 0h2m-8 3h8"/></svg><span>Program Kerja &amp; RKA</span></a>
                </div>
            </div>
            <div>
                <button type="button" title="UMKM Binaan" data-sidebar-toggle="pumk-internal-menu" aria-expanded="{{ request()->routeIs('pumk-admin.umkm-binaan.*', 'pumk-admin.mitra.*') ? 'true' : 'false' }}" class="sidebar-menu-button flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50 {{ request()->routeIs('pumk-admin.umkm-binaan.*', 'pumk-admin.mitra.*') ? 'is-active' : '' }}">
                    <span class="flex min-w-0 items-center gap-3"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 10.25 12 5l8.25 5.25v9a1.5 1.5 0 0 1-1.5 1.5h-13a1.5 1.5 0 0 1-1.5-1.5zM3.75 10.25h16.5M9 20.75v-6h6v6"/></svg><span class="nav-label">UMKM Binaan</span></span><svg data-chevron class="h-4 w-4 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="pumk-internal-menu" class="nav-submenu ml-5 space-y-1 border-l border-slate-200 pl-2 {{ request()->routeIs('pumk-admin.umkm-binaan.*', 'pumk-admin.mitra.*') ? '' : 'hidden' }}">
                    <a href="{{ route('pumk-admin.umkm-binaan.report-outstanding') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('pumk-admin.umkm-binaan.report-outstanding') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5h16v13H4zM7 9h4m-4 3h7m-7 3h5m5-7.5v5m-2.5-2.5h5"/></svg><span>Report Outstanding</span></a>
                    <a href="{{ route('pumk-admin.umkm-binaan.index') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('pumk-admin.umkm-binaan.index', 'pumk-admin.umkm-binaan.show', 'pumk-admin.mitra.*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20M10 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.5 1a3 3 0 0 0 0-6M19 20v-1.5a4 4 0 0 0-2.5-3.7"/></svg><span>Daftar Mitra Binaan</span></a>
                </div>
            </div>
            <div>
                <button type="button" title="UMKM Binaan Via BRI" data-sidebar-toggle="pumk-bri-menu" aria-expanded="{{ request()->routeIs('pumk-admin.umkm-binaan-bri.*', 'pumk-admin.bri-planning.*') ? 'true' : 'false' }}" class="sidebar-menu-button flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50 {{ request()->routeIs('pumk-admin.umkm-binaan-bri.*', 'pumk-admin.bri-planning.*') ? 'is-active' : '' }}">
                    <span class="flex min-w-0 items-center gap-3"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 9.25 12 4l8.5 5.25-8.5 5.25zM6.25 11v7.5L12 21l5.75-2.5V11M8.5 12.75v3.5m3.5-1.5v3m3.5-5v3.5"/></svg><span class="nav-label">UMKM Binaan Via BRI</span></span><svg data-chevron class="h-4 w-4 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="pumk-bri-menu" class="nav-submenu ml-5 space-y-1 border-l border-slate-200 pl-2 {{ request()->routeIs('pumk-admin.umkm-binaan-bri.*', 'pumk-admin.bri-planning.*') ? '' : 'hidden' }}">
                    <a href="{{ route('pumk-admin.umkm-binaan-bri.pumk-bri.index') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('pumk-admin.umkm-binaan-bri.pumk-bri.*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3.5" y="6" width="17" height="12" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 10h17M7 14h3m8-3v6"/></svg><span>PUMK BRI</span></a>
                    <a href="{{ route('pumk-admin.umkm-binaan-bri.report-outstanding') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('pumk-admin.umkm-binaan-bri.report-outstanding') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 18.5h16M6 15l4-4 3 3 5-6m-3 0h3v3"/></svg><span>Report Outstanding</span></a>
                    <a href="{{ route('pumk-admin.umkm-binaan-bri.index') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('pumk-admin.umkm-binaan-bri.index', 'pumk-admin.umkm-binaan-bri.show', 'pumk-admin.umkm-binaan-bri.edit', 'pumk-admin.umkm-binaan-bri.card', 'pumk-admin.umkm-binaan-bri.snapshot.show') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 5V3.5h8V5m-9 5h10m-10 4h6"/></svg><span>Daftar UMKM Binaan</span></a>
                </div>
            </div>
            <a href="{{ route('admin.external-proposals.index') }}" title="Proposal Eksternal" class="sidebar-nav-link flex items-center gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.external-proposals.*') ? 'is-active' : '' }}"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5h16v13H4zM4 7l8 6 8-6m-12-2v-1h8v1"/></svg><span class="nav-label">Proposal Eksternal</span></a>
            <div>
                <button type="button" title="Teras TJSL" data-sidebar-toggle="teras-menu" aria-expanded="{{ request()->routeIs('admin.teras.*') ? 'true' : 'false' }}" class="sidebar-menu-button flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.teras.*') ? 'is-active' : '' }}">
                    <span class="flex min-w-0 items-center gap-3"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14l1.5 12H3.5L5 8Zm3 0a4 4 0 0 1 8 0M9 13h.01M15 13h.01"/></svg><span class="nav-label">Teras TJSL</span></span>
                    <svg data-chevron class="h-4 w-4 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="teras-menu" class="nav-submenu ml-5 space-y-1 border-l border-slate-200 pl-2 {{ request()->routeIs('admin.teras.*') ? '' : 'hidden' }}">
                    <a href="{{ route('admin.teras.products.index') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.teras.products.*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="8.5" cy="9" r="1.25"/><path stroke-linecap="round" stroke-linejoin="round" d="m4 16 5-5 3.5 3.5 2-2 5 5"/></svg><span>Produk</span></a>
                    <a href="{{ route('admin.teras.packages.index') }}" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.teras.packages.*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8-4 8 4-8 4-8-4Zm0 0v10l8 4 8-4V7m-8 4v10"/></svg><span>Paket</span></a>
                </div>
            </div>
            @endif
            @unless(auth()->user()->must_change_password)
            <a href="{{ route('monitoring.tjsl') }}" title="Monitoring" class="monitoring-nav-link {{ $isSuperPanel ? 'super-menu-link' : 'sidebar-nav-link flex items-center gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50' }}" aria-label="Monitoring"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 1 1 2.35 5.65M4 16v-4h4m4-4v4l3 2"/></svg><span class="nav-label">Monitoring</span></a>
            @endunless
            @unless($isSuperPanel)
            <a href="{{ route('admin.news.index') }}" title="Berita TJSL INKA" class="sidebar-nav-link flex items-center gap-3 rounded-xl px-3 py-2 transition-colors hover:bg-slate-50 {{ request()->routeIs('admin.news.*') ? 'is-active' : '' }}"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5h16v13H4zM7 9h10M7 12h10m-10 3h6M7 3.5h10"/></svg><span class="nav-label">Berita TJSL INKA</span></a>
            @endunless
            <form method="POST" action="{{ route($panelPrefix.'.logout') }}" class="logout-form pt-4">@csrf<button class="w-full rounded-lg px-3 py-2 text-left text-red-600 hover:bg-red-50">Keluar</button></form>
        </nav>
    </aside>
    <div class="admin-overlay hidden" data-admin-overlay></div>
    <main class="admin-main ml-72 min-h-screen p-8 pt-24">{{ $slot }}</main>
</div>
@if(session('approval_completed'))
    <x-approval-success-modal :approval="session('approval_completed')" />
@endif
<template
    id="admin-shell-config"
    data-is-super-panel="{{ $isSuperPanel ? 'true' : 'false' }}"
    data-sidebar-storage-key="{{ $isSuperPanel ? 'superadminSidebarCollapsedV2' : 'adminSidebarCollapsed' }}"
    data-notification-endpoint="{{ route($panelPrefix.'.notifications.unread') }}"
></template>
<script>
var adminConfig=document.getElementById('admin-shell-config');
var isSuperPanel=adminConfig?.dataset.isSuperPanel==='true';
var adminShell=document.querySelector('[data-admin-shell]');
var sidebarCollapseButton=document.querySelector('[data-sidebar-collapse]');
var desktopSidebarQuery=window.matchMedia('(min-width: 1024px)');
var sidebarStorageKey=adminConfig?.dataset.sidebarStorageKey||'adminSidebarCollapsed';

function setSidebarCollapsed(collapsed){
    if(!adminShell||!sidebarCollapseButton)return;
    adminShell.classList.toggle('sidebar-collapsed',collapsed);
    sidebarCollapseButton.setAttribute('aria-expanded',collapsed?'false':'true');
    sidebarCollapseButton.setAttribute('aria-label',collapsed?'Perbesar sidebar':'Perkecil sidebar');
}

if(adminShell&&sidebarCollapseButton){
    var storedSidebarState=localStorage.getItem(sidebarStorageKey);
    var savedSidebarState=true?false:(storedSidebarState===null?false:storedSidebarState==='true');
    if(!isSuperPanel){
        savedSidebarState=storedSidebarState===null?false:storedSidebarState==='true';
    }
    setSidebarCollapsed(desktopSidebarQuery.matches&&savedSidebarState);

    sidebarCollapseButton.addEventListener('click',function(){
        if(!desktopSidebarQuery.matches)return;
        var collapsed=!adminShell.classList.contains('sidebar-collapsed');
        setSidebarCollapsed(collapsed);
        if(!isSuperPanel)localStorage.setItem(sidebarStorageKey,String(collapsed));
    });

    desktopSidebarQuery.addEventListener('change',function(event){
        setSidebarCollapsed(event.matches&&!isSuperPanel&&localStorage.getItem(sidebarStorageKey)==='true');
    });
}

document.querySelectorAll('[data-sidebar-toggle]').forEach(function(button){
    button.addEventListener('click',function(){
        var menu=document.getElementById(button.dataset.sidebarToggle);
        if(menu){
            if(adminShell&&adminShell.classList.contains('sidebar-collapsed')){
                setSidebarCollapsed(false);
                if(!isSuperPanel)localStorage.setItem(sidebarStorageKey,'false');
                button.setAttribute('aria-expanded','true');
                menu.classList.remove('hidden');
                return;
            }
            var expanded=button.getAttribute('aria-expanded')==='true';
            button.setAttribute('aria-expanded',expanded?'false':'true');
            menu.classList.toggle('hidden',expanded);
        }
    });
});
var notificationEndpoint=adminConfig?.dataset.notificationEndpoint||'';
function refreshNotificationCount(){if(!notificationEndpoint)return;fetch(notificationEndpoint,{headers:{Accept:'application/json'}}).then(function(response){return response.json()}).then(function(data){var badge=document.querySelector('[data-notification-badge]');if(!badge)return;badge.textContent=data.count>99?'99+':data.count;badge.classList.toggle('hidden',!data.count)}).catch(function(){});}
refreshNotificationCount();setInterval(refreshNotificationCount,18000);
</script>
</body>
</html>
