<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#00b8d2">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="MotoBook">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/motobook-app-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/motobook-app-192.png') }}">
    <title>@yield('title', 'MotoBook Admin')</title>
    @if (($pageCss ?? '') === 'admin-merchants')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endif
    @vite(['resources/css/app.css', 'resources/css/pages/' . ($pageCss ?? 'admin-dashboard') . '.css'])
    <script src="{{ asset('js/pwa-install.js') }}" defer></script>
</head>
<body class="admin-shell">
    <aside class="admin-rail" aria-label="Super admin navigation">
        <a href="{{ auth()->user()->role === 'support' ? route('admin.support.index') : route('admin.dashboard') }}" class="admin-rail-brand"><img src="{{ asset('images/825310998_1610647237377200_4391978218746131377_n.png') }}" alt=""><span><strong>MotoBook</strong><small>{{ str_replace('_', ' ', ucfirst(auth()->user()->role)) }}</small></span></a>
        <nav class="admin-rail-nav">
            <div class="admin-nav-label">Workspace</div>
            @if (auth()->user()->role !== 'support')
                <a href="{{ route('admin.dashboard') }}" class="admin-rail-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('admin.remittance.index') }}" class="admin-rail-link {{ request()->routeIs('admin.remittance.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h2m4 0h2m-8 4h2m4 0h2"/></svg>
                    Remittance
                </a>
                <a href="{{ route('admin.orders.index') }}" class="admin-rail-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="M7 3h10l4 4v14H3V3z"/><path d="M7 3v5h10V3M7 13h10m-10 4h7"/></svg>
                    Orders
                </a>
            @endif
            @if (auth()->user()->isAdmin())
                <div class="admin-nav-label">Administration</div>
            <a href="{{ route('admin.riders.index') }}" class="admin-rail-link {{ request()->routeIs('admin.riders.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><circle cx="6" cy="18" r="3"/><circle cx="18" cy="18" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 18h6l3-9h-4l-2 4H8L6 9"/></svg>
                Riders
            </a>
            <a href="{{ route('admin.staff.index') }}" class="admin-rail-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m2-12a4 4 0 108 0 4 4 0 00-8 0m11 3a4 4 0 014 4v2m-1-13a4 4 0 010 8"/></svg>
                Management (Staff)
            </a>
            <a href="{{ route('admin.merchants.index') }}" class="admin-rail-link {{ request()->routeIs('admin.merchants.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9v10a1 1 0 001 1h16a1 1 0 001-1V9M3 9h18M9 21v-6h6v6"/></svg>
                Partnership Stores
            </a>
            <a href="{{ route('admin.settings.index') }}" class="admin-rail-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.9l.1.1-1.7 1.7-.1-.1a1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.5v.2h-2.4v-.2a1.7 1.7 0 00-1-1.5 1.7 1.7 0 00-1.9.3l-.1.1L8 17l.1-.1a1.7 1.7 0 00.3-1.9 1.7 1.7 0 00-1.5-1H6.7v-2.4h.2a1.7 1.7 0 001.5-1 1.7 1.7 0 00-.3-1.9L8 8.6 9.7 7l.1.1a1.7 1.7 0 001.9.3 1.7 1.7 0 001-1.5v-.2h2.4v.2a1.7 1.7 0 001 1.5 1.7 1.7 0 001.9-.3L18.1 7l1.7 1.7-.1.1a1.7 1.7 0 00-.3 1.9 1.7 1.7 0 001.5 1h.2v2.4h-.2a1.7 1.7 0 00-1.5 1z"/></svg>
                Global Settings
            </a>
            <div class="admin-nav-label">More tools</div>
            <a href="{{ route('admin.security-top-ups.index') }}" class="admin-rail-link {{ request()->routeIs('admin.security-top-ups.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16v13H4zM4 7l2-3h12l2 3M8 12h8m-4-4v8"/></svg>
                Security Top-ups
            </a>
            <a href="{{ route('admin.cash-outs.index') }}" class="admin-rail-link {{ request()->routeIs('admin.cash-outs.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                Rider Cash-outs
            </a>
            <a href="{{ route('admin.customers.index') }}" class="admin-rail-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><circle cx="9" cy="8" r="3.5"/><path stroke-linecap="round" d="M3 20c0-3.5 3-6 6-6s6 2.5 6 6M16 8a3 3 0 110-6M17 14c2.5 0 4.5 2 4.5 4.5"/></svg>
                Customers
            </a>
                <a href="{{ route('admin.promotions.index') }}" class="admin-rail-link {{ request()->routeIs('admin.promotions.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13l-7 7-10-10V3h7l10 10z"/><circle cx="7.5" cy="7.5" r="1"/></svg>
                Promotions
                </a>
            @endif
            @if (in_array(auth()->user()->role, ['support', 'admin', 'super_admin'], true))
                <a href="{{ route('admin.support.index') }}" class="admin-rail-link {{ request()->routeIs('admin.support.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="M4 4h16v12H7l-3 3V4z"/><path d="M8 8h8M8 12h5" stroke-linecap="round"/></svg>
                    Support Tickets
                </a>
            @endif
        </nav>
        <div class="admin-rail-footer"><small>API v1 · <span>Shared sign in</span></small></div>
    </aside>

    <div class="admin-main">
        <div class="admin-topbar">
            <div><div class="admin-page-title">@yield('page-title', 'Dashboard')</div><p class="admin-page-subtitle">MotoBook {{ str_replace('_', ' ', auth()->user()->role) }} workspace</p></div>
            <div class="admin-topbar-user"><div><strong>{{ auth()->user()->name }}</strong><small>{{ str_replace('_', ' ', ucfirst(auth()->user()->role)) }}</small></div><span class="admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="admin-signout">Sign Out</button></form></div>
        </div>
        <div class="admin-content">
            @if (session('status'))
                <div class="mb-5 text-[13px] text-ok">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
        <footer class="admin-footer">© {{ date('Y') }} MotoBook Super Admin. All rights reserved.</footer>
    </div>

</body>
</html>
