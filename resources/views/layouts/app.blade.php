<!DOCTYPE html>
<html lang="id" data-fx="full" data-sidebar="open">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#070816">
    <title>@yield('title', 'Dashboard') | Farming System</title>

    <script>
        (function () {
            try {
                var fx = localStorage.getItem('fs.fx');
                var kurang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                document.documentElement.dataset.fx = fx || (kurang ? 'lite' : 'full');
                document.documentElement.dataset.sidebar = localStorage.getItem('fs.sidebar') || 'open';
            } catch (e) {}
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polish.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="{{ asset('js/polish.js') }}" defer></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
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

    $ikon = [
        'Karyawan' => 'users', 'Game' => 'gamepad', 'Karakter' => 'user', 'Material' => 'package',
        'Tugas dan Target' => 'target', 'Kriteria Penilaian' => 'sliders', 'Aturan Bonus' => 'award',
        'Laporan Produktivitas' => 'bar-chart-2', 'Peringkat' => 'trending-up', 'Rekomendasi Bonus' => 'star', 'Performa Supervisor' => 'shield',
        'Laporan Penjualan Gold' => 'file-text', 'Pengumuman' => 'message-square', 'Rate Gold' => 'tag',
        'Tim Farmer' => 'users', 'Bagi Tugas' => 'clipboard', 'Aktivitas Farmer' => 'activity', 'Verifikasi Hasil' => 'check-circle',
        'Produktivitas Farmer' => 'trending-up', 'Setoran Gold' => 'layers', 'Penjualan Gold' => 'dollar-sign',
        'Tugas Saya' => 'target', 'Catat Aktivitas' => 'clock', 'Lapor Hasil' => 'upload', 'Riwayat Saya' => 'list',
    ];

    $bawah = match ($role) {
        'owner' => [
            ['Dashboard', 'dashboard', 'home'],
            ['Peringkat', 'ranking.index', 'award'],
            ['Laporan', 'productivityreport.index', 'bar-chart-2'],
            ['Penjualan', 'reports.sales', 'dollar-sign'],
        ],
        'supervisor' => [
            ['Dashboard', 'dashboard', 'home'],
            ['Verifikasi', 'verifications.index', 'check-circle'],
            ['Bagi Tugas', 'assignments.index', 'clipboard'],
            ['Penjualan', 'sales.index', 'dollar-sign'],
        ],
        default => [
            ['Dashboard', 'dashboard', 'home'],
            ['Tugas', 'mytasks.index', 'target'],
            ['Aktivitas', 'activities.index', 'activity'],
            ['Lapor', 'results.index', 'upload'],
        ],
    };

    $aktif = fn ($rute) => $rute === 'dashboard'
        ? request()->routeIs('dashboard')
        : request()->routeIs(explode('.', $rute)[0] . '.*');

    $itemPencarian = [['label' => 'Dashboard', 'group' => 'Utama', 'url' => route('dashboard')]];
    foreach ($menus as $judul => $items) {
        foreach ($items as $label => $namaRute) {
            if ($namaRute) {
                $itemPencarian[] = ['label' => $label, 'group' => $judul, 'url' => route($namaRute)];
            }
        }
    }
@endphp

<div class="bg-fx" aria-hidden="true"><span class="orb o1"></span><span class="orb o2"></span><span class="grid"></span></div>

<div class="shell">
    <aside class="sidebar" id="sidebar">
        <div class="side-head">
            <a href="{{ route('dashboard') }}" class="brand" title="Farming System">
                <span class="brand-mark"><x-icon name="zap" :size="22" /></span>
                <span class="brand-text">FARMING<small>SYSTEM</small></span>
            </a>
            <button type="button" class="icon-btn side-collapse" id="sidebar-toggle" title="Kecilkan atau besarkan menu" aria-label="Kecilkan atau besarkan menu">
                <x-icon name="chevron-left" :size="18" />
            </button>
        </div>

        <nav class="nav">
            <a href="{{ route('dashboard') }}" class="nav-link {{ $aktif('dashboard') ? 'active' : '' }}" title="Dashboard">
                <x-icon name="home" /><span class="nav-text">Dashboard</span>
            </a>

            @foreach ($menus as $judul => $items)
                <details class="nav-group" open>
                    <summary class="nav-title"><span>{{ $judul }}</span><x-icon name="chevron-down" :size="14" /></summary>
                    @foreach ($items as $label => $namaRute)
                        @if ($namaRute)
                            <a href="{{ route($namaRute) }}" class="nav-link {{ $aktif($namaRute) ? 'active' : '' }}" title="{{ $label }}">
                                <x-icon :name="$ikon[$label] ?? 'star'" /><span class="nav-text">{{ $label }}</span>
                            </a>
                        @else
                            <span class="nav-link disabled" title="Segera hadir">
                                <x-icon :name="$ikon[$label] ?? 'star'" /><span class="nav-text">{{ $label }}</span>
                            </span>
                        @endif
                    @endforeach
                </details>
            @endforeach
        </nav>

        <div class="user-box">
            <span class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <div class="user-info">
                <strong>{{ auth()->user()->name }}</strong>
                <span>{{ ucfirst($role) }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="icon-btn" title="Keluar" aria-label="Keluar"><x-icon name="log-out" :size="18" /></button>
            </form>
        </div>
    </aside>

    <div class="scrim" id="scrim"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-title">
                <span class="crumb">Farming System</span>
                <h2 class="page-title">@yield('title', 'Dashboard')</h2>
            </div>
            <div class="topbar-actions">
                <button type="button" class="search-trigger" id="palette-open" aria-label="Cari fitur">
                    <x-icon name="search" :size="16" /><span>Cari fitur</span><kbd>Ctrl K</kbd>
                </button>
                <button type="button" class="fx-toggle" id="fx-toggle" aria-pressed="true">
                    <x-icon name="zap" :size="16" /><span class="fx-label">Efek: Penuh</span>
                </button>
                <span class="role-badge">{{ ucfirst($role) }}</span>
            </div>
        </header>

        <main class="content" id="content">
            @yield('content')
        </main>
    </div>
</div>

<nav class="bottom-nav" aria-label="Navigasi cepat">
    @foreach ($bawah as [$labelBawah, $ruteBawah, $ikonBawah])
        <a href="{{ route($ruteBawah) }}" class="bn-item {{ $aktif($ruteBawah) ? 'active' : '' }}">
            <x-icon :name="$ikonBawah" :size="22" /><span>{{ $labelBawah }}</span>
        </a>
    @endforeach
    <button type="button" class="bn-item" data-drawer-toggle aria-label="Buka semua menu">
        <x-icon name="menu" :size="22" /><span>Menu</span>
    </button>
</nav>

<div class="palette" id="palette" hidden>
    <div class="palette-box">
        <input type="text" id="palette-input" class="palette-input" placeholder="Ketik nama fitur, mis. setoran, verifikasi, peringkat..." autocomplete="off">
        <div class="palette-list" id="palette-list"></div>
        <div class="palette-hint">Gunakan panah atas dan bawah, Enter untuk membuka, Esc untuk menutup.</div>
    </div>
</div>
<script type="application/json" id="palette-data">@json($itemPencarian)</script>

<div class="toasts" id="toasts" data-success="{{ session('success') }}" data-error="{{ session('error') }}"></div>
</body>
</html>