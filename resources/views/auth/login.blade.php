@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="auth-head">
        <span class="brand-mark big"><x-icon name="zap" :size="26" /></span>
        <h2 class="auth-title">Selamat datang kembali</h2>
        <p class="auth-sub">Masuk untuk mengelola aktivitas farming.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" data-loading>
        @csrf

        <label for="username">Username</label>
        <div class="field">
            <x-icon name="user" :size="18" />
            <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autofocus required>
        </div>
        @error('username')
            <p class="field-error">{{ $message }}</p>
        @enderror

        <label for="password">Password</label>
        <div class="field">
            <x-icon name="lock" :size="18" />
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="button" class="field-toggle" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan password">
                <x-icon name="eye" :size="18" />
            </button>
        </div>

        <div class="auth-row">
            <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <a href="{{ route('password.request') }}">Lupa password?</a>
        </div>

        <button type="submit" class="btn-gold">Masuk</button>
    </form>

    <p class="auth-foot">Farming System &middot; Tugas Akhir MBKM</p>
@endsection