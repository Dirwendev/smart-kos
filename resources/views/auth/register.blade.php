<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-700 to-gray-900 flex items-center justify-center p-4">
<div class="w-full max-w-sm">
    <div class="text-center text-white mb-6">
        <div class="text-4xl">🏠</div>
        <h1 class="text-2xl font-bold mt-2">{{ kos('name') }}</h1>
        <p class="text-teal-100 text-sm">Buat akun penyewa</p>
    </div>
    <form method="POST" action="{{ route('register.store') }}" class="card space-y-4 shadow-xl">
        @csrf
        <input type="hidden" name="form_token" value="{{ $formToken }}">
        {{-- Kolom jebakan untuk bot: manusia tidak melihatnya --}}
        <div style="position:absolute;left:-9999px" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div>
            <label class="label" for="name">Nama lengkap</label>
            <input class="input" type="text" id="name" name="name" value="{{ old('name') }}" maxlength="100" required autofocus>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" maxlength="100" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="phone">No. HP / WhatsApp</label>
            <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" required>
            @error('phone')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="password">Password (minimal 8 karakter)</label>
            <input class="input" type="password" id="password" name="password" minlength="8" required>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi password</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </div>
        <button class="btn btn-primary w-full justify-center">Daftar</button>
        <p class="text-sm text-center">Sudah punya akun? <a class="text-teal-700 font-medium" href="{{ route('login') }}">Masuk</a></p>
    </form>
</div>
</body>
</html>
