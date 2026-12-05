<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | Farming System</title>
    <link rel="stylesheet" href="{{ asset('css/midnight.css') }}">
</head>
<body>
<button type="button" class="burger" id="burger" aria-label="Buka menu">&#9776;</button>
@php
    $role = auth()->user()->role;

    $menus = match ($role) {
        'owner' => [
            'Data Master' => ['Karyawan' => 'employees.index', 'Game' => 'games.index', 'Karakter' => 'characters.index', 'Material' => 'materials.index'],
            'Operasional' => ['Tugas dan Target' => 'tasks.index', 'Kriteria Penilaian' => 'criteria.index', 'Aturan Bonus' => 'bonusrules.index'],
            'Monitoring' => ['Laporan Produktivitas' => 'productivityreport.index', 'Peringkat' => 'ranking.index', 'Rekomendasi Bonus' => 'recommendations.index', 'Performa Supervisor' => 'performance.index'],
            'Gold dan Informasi' => ['Laporan Penjualan Gold' => 'reports.sales', 'Pengumuman' => 'announcements.manage', 'Rate Gold' => 'rates.index'],
        ],
        'supervisor' => [
            'Tim dan Tugas' => ['Tim Farmer' => 'team.index', 'Bagi Tugas' => 'assignments.index'],
            'Pemantauan' => ['Aktivitas Farmer' => 'monitor.activities', 'Verifikasi Hasil' => 'verifications.index', 'Produktivitas Farmer' => 'teamscore.index'],
            'Gold dan Informasi' => ['Setoran Gold' => 'deposits.index', 'Penjualan Gold' => 'sales.index', 'Laporan Penjualan Gold' => 'reports.sales', 'Pengumuman' => 'announcements.manage', 'Rate Gold' => 'rates.index'],
            'Pekerjaan Saya' => ['Tugas Saya' => 'mytasks.index', 'Catat Aktivitas' => 'activities.index', 'Lapor Hasil' => 'results.index', 'Riwayat Saya' => 'history.index'],
        ],
        default => [
            'Pekerjaan Saya' => ['Tugas Saya' => 'mytasks.index', 'Catat Aktivitas' => 'activities.index', 'Lapor Hasil' => 'results.index', 'Riwayat Saya' => 'history.index', 'Pengumuman' => 'announcements.index'],
        ],
    };
@endphp

<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <span class="brand-mark">&#9790;</span>
            <h1>Farming System</h1>
        </div>

        <nav class="nav">
            <a href="{{ route('dashboard') }}"
               class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>

            @foreach ($menus as $judul => $items)
                <p class="nav-title">{{ $judul }}</p>
                @foreach ($items as $label => $namaRoute)
                    @if ($namaRoute)
                        <a href="{{ route($namaRoute) }}"
                           class="nav-link {{ request()->routeIs(explode('.', $namaRoute)[0] . '.*') ? 'active' : '' }}">{{ $label }}</a>
                    @else
                        <span class="nav-link disabled">{{ $label }}</span>
                    @endif
                @endforeach
            @endforeach
        </nav>

        <div class="user-box">
            <p>{{ auth()->user()->name }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-outline">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <h2 class="page-title">@yield('title', 'Dashboard')</h2>
            <span class="role-badge">{{ ucfirst($role) }}</span>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    const body = document.body;
    const burger = document.getElementById('burger');

    function setMenu(buka) {
        body.classList.toggle('menu-open', buka);
        burger.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
    }

    burger.addEventListener('click', () => setMenu(!body.classList.contains('menu-open')));
    document.getElementById('overlay').addEventListener('click', () => setMenu(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setMenu(false); });
</script>
</body>
</html>