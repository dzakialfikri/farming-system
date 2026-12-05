@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="greeting">Halo, {{ auth()->user()->name }}</h1>
    <p class="muted">Ringkasan aktivitas Anda hari ini.</p>

    <div class="cards">
        @foreach ($stats as $label => $nilai)
            <div class="card">
                <p class="card-label">{{ $label }}</p>
                <p class="card-value">{{ $nilai }}</p>
            </div>
        @endforeach
    </div>
@endsection