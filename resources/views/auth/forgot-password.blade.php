@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
    <div class="auth-head">
        <span class="brand-mark big"><x-icon name="lock" :size="26" /></span>
        <h2 class="auth-title">Lupa password?</h2>
        <p class="auth-sub">Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-loading>
        @csrf

        <label for="email">Email</label>
        <div class="field">
            <x-icon name="mail" :size="18" />
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autofocus required>
        </div>
        @error('email')
            <p class="field-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn-gold">Kirim tautan reset</button>
    </form>

    <p class="auth-link"><a href="{{ route('login') }}">&larr; Kembali ke login</a></p>
@endsection