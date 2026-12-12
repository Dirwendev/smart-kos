<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
    @stack('head')
</head>
<body class="bg-gray-100 text-gray-800">
@php
    $nav = [
        ['Utama', null],
        ['Dashboard', 'dashboard', '📊', 'dashboard'],
        ['Kamar', 'rooms.index', '🛏️', 'rooms.*'],
        ['Penghuni', 'tenants.index', '👤', 'tenants.*'],
        ['Sewa / Check-in', 'leases.index', '🔑', 'leases.*'],
        ['Keuangan', null],
        ['Tagihan', 'invoices.index', '🧾', 'invoices.*'],
        ['Pembayaran', 'payments.index', '💵', 'payments.*'],
        ['Listrik & Air', 'utilities.index', '⚡', 'utilities.*'],
        ['Pengeluaran', 'expenses.index', '📤', 'expenses.*'],
        ['Laporan Laba', 'reports.index', '📈', 'reports.*'],
        ['Keamanan', null],
        ['Monitor CCTV', 'cctv.index', '📹', 'cctv.index'],
        ['Log Kejadian', 'cctv.events', '🚨', 'cctv.events'],
    ];
    if (auth()->user()->isOwner()) {
        $nav = array_merge($nav, [
            ['Pengaturan', null],
            ['Kamera CCTV', 'cameras.index', '🎥', 'cameras.*'],
            ['Pengaturan Kos', 'settings.edit', '⚙️', 'settings.*'],
            ['Pengguna', 'users.index', '👥', 'users.*'],
        ]);
    }
    $unackCount = \App\Models\SecurityEvent::unacknowledged()->count();
@endphp
<div class="min-h-screen lg:flex">
    <aside id="sidebar" class="no-print hidden lg:block lg:w-64 bg-gray-900 text-white lg:min-h-screen lg:fixed lg:inset-y-0 overflow-y-auto z-30">
        <div class="px-5 py-5 border-b border-gray-800">
            <div class="text-lg font-bold">🏠 {{ kos('name') }}</div>
            <div class="text-xs text-gray-400 mt-0.5">Sistem Informasi Manajemen Kos</div>
        </div>
        <nav class="p-3 space-y-0.5">
            @foreach ($nav as $item)
                @if ($item[1] === null)
                    <div class="nav-section">{{ $item[0] }}</div>
                @else
                    <a href="{{ route($item[1]) }}" class="nav-link {{ request()->routeIs($item[3]) ? 'active' : '' }}">
                        <span>{{ $item[2] }}</span><span class="flex-1">{{ $item[0] }}</span>
                        @if ($item[1] === 'cctv.events' && $unackCount)
                            <span class="badge badge-red">{{ $unackCount }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>
    </aside>

    <div class="flex-1 lg:ml-64 min-w-0">
        <header class="no-print bg-white border-b border-gray-200 px-4 lg:px-8 py-3 flex items-center gap-3 sticky top-0 z-20">
            <button class="lg:hidden btn btn-secondary btn-sm" onclick="document.getElementById('sidebar').classList.toggle('hidden')">☰</button>
            <h1 class="text-lg font-semibold flex-1 truncate">@yield('title', 'Dashboard')</h1>
            <div class="text-sm text-right hidden sm:block">
                <div class="font-medium">{{ auth()->user()->name }}</div>
                <div class="text-xs text-gray-500">{{ \App\Models\User::ROLES[auth()->user()->role] ?? auth()->user()->role }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-secondary btn-sm">Keluar</button></form>
        </header>

        <main class="p-4 lg:p-8 space-y-6">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
