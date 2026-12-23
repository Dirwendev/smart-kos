<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Email · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-700 to-gray-900 flex items-center justify-center p-4">
<div class="w-full max-w-sm">
    <div class="text-center text-white mb-6">
        <div class="text-4xl">✉️</div>
        <h1 class="text-2xl font-bold mt-2">Verifikasi email</h1>
    </div>
    <div class="card space-y-4 shadow-xl">
        @if (session('status'))
            <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 px-3 py-2 text-sm">{{ session('status') }}</div>
        @endif
        <p class="text-sm text-gray-700">Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Klik tautan itu untuk mengaktifkan akun Anda.</p>
        <form method="POST" action="{{ route('verification.send') }}">@csrf
            <button class="btn btn-primary w-full justify-center">Kirim ulang tautan</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="text-center">@csrf
            <button class="text-sm text-teal-700 underline">Keluar</button>
        </form>
    </div>
</div>
</body>
</html>
