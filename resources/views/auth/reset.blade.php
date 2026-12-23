<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Password Baru · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-700 to-gray-900 flex items-center justify-center p-4">
<div class="w-full max-w-sm">
    <div class="text-center text-white mb-6">
        <div class="text-4xl">🏠</div>
        <h1 class="text-2xl font-bold mt-2">{{ kos('name') }}</h1>
        <p class="text-teal-100 text-sm">Buat password baru</p>
    </div>
    <form method="POST" action="{{ route('password.store') }}" class="card space-y-4 shadow-xl">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="password">Password baru (minimal 8 karakter)</label>
            <input class="input" type="password" id="password" name="password" minlength="8" required autofocus>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi password baru</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </div>
        <button class="btn btn-primary w-full justify-center">Simpan password</button>
    </form>
</div>
</body>
</html>
