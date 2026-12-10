@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="dash-hero">
        <div>
            <h1 class="greeting">Halo, {{ auth()->user()->name }}</h1>
            <p class="muted">{{ now()->locale('id')->translatedFormat('l, d F Y') }} &middot; {{ ucfirst($peran) }}</p>
        </div>
        <span class="hero-chip"><x-icon name="zap" :size="14" /> Pusat kendali</span>
    </div>

    @include('dashboard.' . $peran)

    <script type="application/json" id="dash-data">@json($grafik)</script>
    <script src="{{ asset('js/chart.umd.js') }}"></script>
    <script src="{{ asset('js/dashboard.js') }}"></script>
@endsection