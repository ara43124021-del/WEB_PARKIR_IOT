<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071424">
    <title>@yield('title', 'Dashboard') — SmartPark Admin</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/admin.css">
    @stack('styles')
</head>
<body class="page-admin @yield('body-class')">
    <div class="admin-shell">
        <aside class="sidebar">
            <a href="/" class="brand side-brand">
                <span class="brand-mark">P</span>
                <span class="brand-text"><strong>SmartPark</strong><small>Admin Panel</small></span>
            </a>

            <nav class="side-nav">
                <span class="side-label">MENU UTAMA</span>
                <a href="/admin" class="side-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><span>◫</span> Dashboard</a>
                <a href="/admin/tiket" class="side-link {{ request()->routeIs('admin.tickets') ? 'active' : '' }}"><span>▤</span> Riwayat Tiket</a>
                <a href="/admin/pengaturan" class="side-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}"><span>⚙</span> Pengaturan</a>

                <span class="side-label">HALAMAN LAIN</span>
                <a href="/kios" class="side-link"><span>▦</span> Kios Masuk</a>
                <a href="/keluar" class="side-link"><span>◎</span> Gerbang Keluar</a>
                <a href="/" class="side-link"><span>⌂</span> Beranda</a>
            </nav>

            <div class="side-user">
                <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></div>
            </div>
            <form action="/logout" method="POST" class="side-logout">
                @csrf
                <button type="submit" class="side-link logout-link"><span>↪</span> Keluar</button>
            </form>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div>
                    <span class="eyebrow">@yield('page-eyebrow', 'PENGELOLAAN PARKIR')</span>
                    <h1>@yield('page-title', 'Dashboard')</h1>
                </div>
                <div class="admin-topbar-right">
                    <span class="live-pill"><span class="live-dot"></span> <span id="device-pill">Perangkat: —</span></span>
                    <span class="clock" id="app-clock">--:--:--</span>
                </div>
            </header>

            <main class="admin-content">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="toast-stack" id="toast-stack" aria-live="polite"></div>

    <script src="/js/utils.js"></script>
    <script src="/js/api.js"></script>
    <script>
        (async function () {
            try {
                const res = await api.get('/api/device/status');
                const el = document.getElementById('device-pill');
                if (el) el.textContent = res.online ? 'Perangkat: Online' : 'Perangkat: Offline';
            } catch (e) { /* biarkan default */ }
        })();
    </script>
    @stack('scripts')
</body>
</html>
