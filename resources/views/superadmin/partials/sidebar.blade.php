<div class="sidebar-title mb-4 flex items-center justify-between text-xl font-bold">
    <span class="admin-title-text">SuperAdmin</span>
    <button type="button" data-sidebar-collapse aria-label="Perkecil sidebar"><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
</div>

<a href="{{ route('superadmin.home') }}" title="Home" class="super-menu-link home-link {{ request()->routeIs('superadmin.home')?'is-active':'' }}">
    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10.75 9-7.5 9 7.5M5.25 9.5v10.75h5.25v-6h3v6h5.25V9.5"/></svg><span class="nav-label">Home</span>
</a>

<div class="super-menu-group">
    <button type="button" title="Program TJSL" data-sidebar-toggle="program-menu" aria-expanded="{{ request()->routeIs('superadmin.programs.*', 'superadmin.report-program') ? 'true' : 'false' }}" class="super-menu-button">
        <span><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.25h6l2 2h8.5v10.5H3.75zM3.75 8.25V5.5h6l2 2h8.5"/></svg><span class="nav-label">Program TJSL</span></span>
        <svg data-chevron class="menu-chevron h-4 w-4 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
    </button>
    <div id="program-menu" class="super-submenu {{ request()->routeIs('superadmin.programs.*', 'superadmin.report-program')?'':'hidden' }}">
        <a href="{{ route('superadmin.programs.index') }}" class="super-submenu-link {{ request()->routeIs('superadmin.programs.index', 'superadmin.programs.show') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="4" y="4.5" width="16" height="15" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16 9"/></svg><span>Status Program</span></a>
        <a href="{{ route('superadmin.report-program') }}" class="super-submenu-link {{ request()->routeIs('superadmin.report-program') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25h16M6.5 16V10m5 6V5m5 11v-4"/></svg><span>Report Program</span></a>
        <a href="{{ route('superadmin.programs.import-lampau') }}" class="super-submenu-link {{ request()->routeIs('superadmin.programs.import-lampau*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 3.75H6a2 2 0 0 0-2 2v12.5a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.5zM13 4v6h6m-7 3v6m-3-3h6"/></svg><span>Input Program Lampau</span></a>
    </div>
</div>

<a href="{{ route('superadmin.users.index') }}" title="User" class="super-menu-link {{ request()->routeIs('superadmin.users.*')?'is-active':'' }}">
    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20M10 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.5 1a3 3 0 0 0 0-6M19 20v-1.5a4 4 0 0 0-2.5-3.7"/></svg><span class="nav-label">User</span>
</a>

<div class="super-menu-group">
    <button type="button" title="UMKM Binaan" data-sidebar-toggle="superadmin-umkm-menu" aria-expanded="{{ request()->routeIs('superadmin.umkm-binaan.*', 'superadmin.pumk.mitra', 'superadmin.pumk.kartu*', 'superadmin.pumk.dokumen.*', 'superadmin.pumk.angsuran.*') ? 'true' : 'false' }}" class="super-menu-button">
        <span><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20v-1.5a4.5 4.5 0 0 1 4.5-4.5h3a4.5 4.5 0 0 1 4.5 4.5V20M10 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.5 1a3 3 0 0 0 0-6M18 20v-1.5a4 4 0 0 0-2.5-3.7"/></svg><span class="nav-label">UMKM Binaan</span></span>
        <svg data-chevron class="menu-chevron h-4 w-4 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
    </button>
    <div id="superadmin-umkm-menu" class="super-submenu {{ request()->routeIs('superadmin.umkm-binaan.*', 'superadmin.pumk.mitra', 'superadmin.pumk.kartu*', 'superadmin.pumk.dokumen.*', 'superadmin.pumk.angsuran.*') ? '' : 'hidden' }}">
        <a href="{{ route('superadmin.umkm-binaan.report-outstanding') }}" class="super-submenu-link {{ request()->routeIs('superadmin.umkm-binaan.report-outstanding') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 18.5h16M6 15l4-4 3 3 5-6m-3 0h3v3"/></svg><span>Report Outstanding</span></a>
        <a href="{{ route('superadmin.umkm-binaan.index') }}" class="super-submenu-link {{ request()->routeIs('superadmin.umkm-binaan.index', 'superadmin.pumk.mitra', 'superadmin.pumk.kartu*', 'superadmin.pumk.dokumen.*', 'superadmin.pumk.angsuran.*') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20M10 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.5 1a3 3 0 0 0 0-6M19 20v-1.5a4 4 0 0 0-2.5-3.7"/></svg><span>Daftar Mitra Binaan</span></a>
    </div>
</div>

<div class="super-menu-group">
    <button type="button" title="UMKM Binaan Via BRI" data-sidebar-toggle="superadmin-umkm-bri-menu" aria-expanded="{{ request()->routeIs('superadmin.umkm-binaan-bri.*') ? 'true' : 'false' }}" class="super-menu-button">
        <span><svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 9.25 12 4l8.5 5.25-8.5 5.25zM6.25 11v7.5L12 21l5.75-2.5V11M8.5 12.75v3.5m3.5-1.5v3m3.5-5v3.5"/></svg><span class="nav-label">UMKM Binaan Via BRI</span></span>
        <svg data-chevron class="menu-chevron h-4 w-4 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
    </button>
    <div id="superadmin-umkm-bri-menu" class="super-submenu {{ request()->routeIs('superadmin.umkm-binaan-bri.*') ? '' : 'hidden' }}">
        <a href="{{ route('superadmin.umkm-binaan-bri.report-outstanding') }}" class="super-submenu-link {{ request()->routeIs('superadmin.umkm-binaan-bri.report-outstanding') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 18.5h16M6 15l4-4 3 3 5-6m-3 0h3v3"/></svg><span>Report Outstanding</span></a>
        <a href="{{ route('superadmin.umkm-binaan-bri.index') }}" class="super-submenu-link {{ request()->routeIs('superadmin.umkm-binaan-bri.index', 'superadmin.umkm-binaan-bri.snapshot.show') ? 'is-active' : '' }}"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 5V3.5h8V5m-9 5h10m-10 4h6"/></svg><span>Daftar UMKM Binaan</span></a>
    </div>
</div>
