<!DOCTYPE html>
<html lang="id" data-fx="full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070816">
    <title>@yield('code') | Farming System</title>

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
    <link rel="stylesheet" href="{{ asset('css/error.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>
<body class="err-body">
    <div class="bg-fx" aria-hidden="true"><span class="orb o1"></span><span class="orb o2"></span><span class="grid"></span></div>
    <div class="rgb-strip" aria-hidden="true"></div>

    <main class="err-wrap">
        <div class="err-code" data-text="@yield('code')">@yield('code')</div>
        <h1 class="err-title">@yield('title')</h1>
        <p class="err-text">@yield('message')</p>

        <div class="err-actions">
            <a href="{{ url('/') }}" class="btn-gold btn-inline">Ke beranda</a>
            <a href="javascript:history.back()" class="btn-outline btn-inline">Kembali</a>
        </div>
    </main>
</body>
</html>