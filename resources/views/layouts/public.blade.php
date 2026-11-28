<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8f6f2">
    <meta name="description" content="SmartPark — sistem parkir otomatis berbasis IoT dengan pemilihan slot, panduan rute, dan tiket QR.">
    <title>@yield('title', 'SmartPark') — Smart Parking IoT</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
    @stack('styles')
    <link rel="stylesheet" href="/css/public-theme.css">
</head>
<body class="public-site @yield('body-class')">
    <div class="bg-orbs" aria-hidden="true"><span></span><span></span><span></span></div>

    <header class="topbar">
        <a href="/" class="brand">
            <span class="brand-mark">P</span>
            <span class="brand-text">
                <strong>SmartPark</strong>
                <small>Parkir lebih praktis</small>
            </span>
        </a>

        <nav class="topnav">
            <a href="/" class="nav-link {{ request()->is('/') ? 'active' : '' }}">Beranda</a>
            <a href="/kios" class="nav-link {{ request()->is('kios') ? 'active' : '' }}">Cari Parkir</a>
            <a href="/keluar" class="nav-link {{ request()->is('keluar') ? 'active' : '' }}">Tiket Keluar</a>
            @auth
                <a href="/admin" class="nav-link {{ request()->is('admin*') ? 'active' : '' }}">Dashboard</a>
            @endauth
        </nav>

    </header>

    <main class="page">
        @yield('content')
    </main>

    <footer class="footer">
        <span>SmartPark · Parkir praktis</span>
    </footer>

    <div class="toast-stack" id="toast-stack" aria-live="polite"></div>

    <script src="/js/utils.js"></script>
    <script src="/js/api.js"></script>
    @stack('scripts')
</body>
</html>
