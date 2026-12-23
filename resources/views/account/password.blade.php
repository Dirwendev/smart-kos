<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ubah Password · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-700 to-gray-900 flex items-center justify-center p-4">
<div class="w-full max-w-sm">
    <div class="text-center text-white mb-6">
        <div class="text-4xl">🔐</div>
        <h1 class="text-2xl font-bold mt-2">Ubah password</h1>
        <p class="text-teal-100 text-sm">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
    </div>
    <form method="POST" action="{{ route('account.password.update') }}" class="card space-y-4 shadow-xl">
        @csrf @method('PUT')
        @if ($forced)
            <div class="rounded-lg bg-yellow-50 border border-yellow-200 text-yellow-800 px-3 py-2 text-sm">
                Demi keamanan, ganti password sementara Anda dengan password baru sebelum melanjutkan.
            </div>
        @endif
        <div>
            <label class="label" for="current_password">Password saat ini</label>
            <input class="input" type="password" id="current_password" name="current_password" required autofocus>
            @error('current_password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="password">Password baru (minimal 8 karakter)</label>
            <input class="input" type="password" id="password" name="password" minlength="8" required>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi password baru</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </div>
        <button class="btn btn-primary w-full justify-center">Simpan password</button>
        @unless ($forced)
            <p class="text-sm text-center"><a class="text-teal-700 font-medium" href="{{ route(auth()->user()->isTenant() ? 'portal' : 'dashboard') }}">Batal</a></p>
        @endunless
    </form>
    @if ($forced)
        <form method="POST" action="{{ route('logout') }}" class="text-center mt-4">@csrf <button class="text-sm text-teal-100 underline">Keluar</button></form>
    @endif
</div>
</body>
</html>
