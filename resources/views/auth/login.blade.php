<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-700 to-gray-900 flex items-center justify-center p-4">
<div class="w-full max-w-sm">
    <div class="text-center text-white mb-6">
        <div class="text-4xl">🏠</div>
        <h1 class="text-2xl font-bold mt-2">{{ kos('name') }}</h1>
        <p class="text-teal-100 text-sm">Sistem Informasi Manajemen Kos</p>
    </div>
    <form method="POST" action="{{ route('login.attempt') }}" class="card space-y-4 shadow-xl">
        @csrf
        @if (session('status'))
            <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 px-3 py-2 text-sm">{{ session('status') }}</div>
        @endif
        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input class="input" type="password" id="password" name="password" required>
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="remember"> Ingat saya</label>
            <a class="text-teal-700" href="{{ route('password.request') }}">Lupa password?</a>
        </div>
        <button class="btn btn-primary w-full justify-center">Masuk</button>
        <p class="text-sm text-center">Ingin menyewa kamar? <a class="text-teal-700 font-medium" href="{{ route('register') }}">Buat akun</a></p>
    </form>
</div>
</body>
</html>
