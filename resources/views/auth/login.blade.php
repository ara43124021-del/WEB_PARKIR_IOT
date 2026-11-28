<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin — SmartPark</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/receipt.css">
</head>
<body class="page-login">
    <div class="bg-orbs" aria-hidden="true"><span></span><span></span><span></span></div>
    <main class="login-wrap">
        <div class="login-card">
            <a href="/" class="brand">
                <span class="brand-mark">P</span>
                <span class="brand-text"><strong>SmartPark</strong><small>Admin Panel</small></span>
            </a>
            <span class="eyebrow">AKSES PENGELOLA</span>
            <h1>Masuk Dashboard</h1>
            <p class="muted">Kelola slot, tiket, pembayaran, dan tarif parkir.</p>

            @if($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="/login" method="POST" class="settings-form">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" name="email" type="email" class="form-control" value="{{ old('email', 'admin@smartpark.test') }}" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" class="form-control" required>
                </div>
                <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                <button type="submit" class="btn btn-primary btn-block">Masuk →</button>
            </form>

            <div class="login-hint">
                <strong>Akun demo:</strong>
                <code>admin@smartpark.test</code> / <code>smartpark2026</code>
            </div>
        </div>
        <a href="/" class="back-home">← Kembali ke beranda</a>
    </main>
</body>
</html>
