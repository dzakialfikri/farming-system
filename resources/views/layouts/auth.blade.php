<!DOCTYPE html>
<html lang="id" data-fx="full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070816">
    <title>@yield('title') | Farming System</title>

    <script>
        (function () {
            try {
                var fx = localStorage.getItem('fs.fx');
                var kurang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                document.documentElement.dataset.fx = fx || (kurang ? 'lite' : 'full');
            } catch (e) {}
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="{{ asset('js/auth.js') }}" defer></script>
</head>
<body class="auth-body">
    <div class="bg-fx" aria-hidden="true"><span class="orb o1"></span><span class="orb o2"></span><span class="grid"></span></div>
    <div class="rgb-strip" aria-hidden="true"></div>

    <div class="auth-shell">
        <section class="auth-hero">
            <div class="hero-inner">
                <span class="hero-tag"><x-icon name="zap" :size="14" /> Sistem Informasi Manajemen Farming</span>
                <h1 class="hero-title">FARMING<br><span>SYSTEM</span></h1>
                <p class="hero-sub">Pantau aktivitas, verifikasi hasil, dan ukur produktivitas tim farming game Anda dalam satu pusat kendali.</p>

                <ul class="hero-feats">
                    <li><span class="icon-wrap"><x-icon name="activity" :size="18" /></span>Aktivitas farmer terpantau</li>
                    <li><span class="icon-wrap"><x-icon name="check-circle" :size="18" /></span>Hasil diverifikasi dengan bukti</li>
                    <li><span class="icon-wrap"><x-icon name="award" :size="18" /></span>Skor, peringkat, dan bonus otomatis</li>
                    <li><span class="icon-wrap"><x-icon name="dollar-sign" :size="18" /></span>Saldo dan penjualan gold terkendali</li>
                </ul>
            </div>
            <div class="floor" aria-hidden="true"></div>
        </section>

        <section class="auth-panel">
            <div class="auth-card-wrap">
                <div class="auth-card">
                    @yield('content')
                </div>
            </div>
        </section>
    </div>
</body>
</html>