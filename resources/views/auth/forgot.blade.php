<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-700 to-gray-900 flex items-center justify-center p-4">
<div class="w-full max-w-sm">
    <div class="text-center text-white mb-6">
        <div class="text-4xl">🏠</div>
        <h1 class="text-2xl font-bold mt-2">{{ kos('name') }}</h1>
        <p class="text-teal-100 text-sm">Lupa password</p>
    </div>
    <form method="POST" action="{{ route('password.email') }}" class="card space-y-4 shadow-xl">
        @csrf
        @if (session('status'))
            <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 px-3 py-2 text-sm">{{ session('status') }}</div>
        @endif
        <p class="text-sm text-gray-600">Masukkan email akun Anda. Kami kirim tautan untuk membuat password baru.</p>
        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary w-full justify-center">Kirim tautan</button>
        <p class="text-sm text-center"><a class="text-teal-700 font-medium" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </form>
</div>
</body>
</html>
