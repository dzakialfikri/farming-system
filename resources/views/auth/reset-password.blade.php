@extends('layouts.auth')

@section('title', 'Atur Ulang Password')

@section('content')
    <div class="auth-head">
        <span class="brand-mark big"><x-icon name="shield" :size="26" /></span>
        <h2 class="auth-title">Atur ulang password</h2>
        <p class="auth-sub">Buat password baru untuk akun Anda (minimal 8 karakter).</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" data-loading>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">Email</label>
        <div class="field">
            <x-icon name="mail" :size="18" />
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
        </div>
        @error('email')
            <p class="field-error">{{ $message }}</p>
        @enderror

        <label for="password">Password baru</label>
        <div class="field">
            <x-icon name="lock" :size="18" />
            <input id="password" name="password" type="password" autocomplete="new-password" autofocus required>
            <button type="button" class="field-toggle" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan password">
                <x-icon name="eye" :size="18" />
            </button>
        </div>
        @error('password')
            <p class="field-error">{{ $message }}</p>
        @enderror

        <label for="password_confirmation">Ulangi password baru</label>
        <div class="field">
            <x-icon name="lock" :size="18" />
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <button type="button" class="field-toggle" data-toggle-password="password_confirmation" aria-label="Tampilkan atau sembunyikan password">
                <x-icon name="eye" :size="18" />
            </button>
        </div>

        <button type="submit" class="btn-gold">Simpan password baru</button>
    </form>

    <p class="auth-link"><a href="{{ route('login') }}">&larr; Kembali ke login</a></p>
@endsection