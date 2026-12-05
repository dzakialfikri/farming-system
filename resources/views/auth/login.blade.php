<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Farming System</title>
    <link rel="stylesheet" href="{{ asset('css/midnight.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="brand">
            <span class="brand-mark">&#9790;</span>
            <h1>Farming System</h1>
            <p>Sistem Informasi Manajemen Aktivitas Farming</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <label for="username">Username</label>
            <input id="username" name="username" type="text"
                   value="{{ old('username') }}" autofocus required>
            @error('username')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>

            <label class="check">
                <input type="checkbox" name="remember" value="1"> Ingat saya
            </label>

            <button type="submit" class="btn-gold">Masuk</button>
        </form>
    </main>
</body>
</html>