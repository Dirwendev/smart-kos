<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Penyewa · {{ kos('name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="bg-gray-100 text-gray-800">
@php
    $wa = preg_replace('/\D/', '', (string) kos('phone'));
    $wa = str_starts_with($wa, '0') ? '62'.substr($wa, 1) : $wa;
    $lease = $tenant?->activeLease;
@endphp
<header class="bg-gray-900 text-white px-4 lg:px-8 py-3 flex items-center gap-3">
    <div class="text-lg font-bold flex-1 truncate">🏠 {{ kos('name') }}</div>
    <div class="text-sm hidden sm:block">{{ auth()->user()->name }}</div>
    <a href="{{ route('account.password.edit') }}" class="btn btn-secondary btn-sm" title="Ubah password">🔐</a>
    <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-secondary btn-sm">Keluar</button></form>
</header>

<main class="max-w-4xl mx-auto p-4 lg:p-8 space-y-6">
    @include('partials.flash')

    @if ($lease)
        <section class="card">
            <h2 class="font-semibold mb-2">Sewa Anda</h2>
            <p>Kamar <strong>{{ $lease->room->code }}</strong> · {{ rupiah($lease->monthly_rent) }} per bulan · sejak {{ $lease->start_date->translatedFormat('d F Y') }}</p>
        </section>
    @endif

    @php
        $due = $invoices->filter(fn ($i) => in_array($i->status, ['unpaid', 'partial'], true)
            && $reminders->daysToDue($i) <= config('kos.reminders.before_days'));
    @endphp
    @foreach ($due as $invoice)
        <div class="rounded-lg border px-4 py-3 text-sm {{ $reminders->daysToDue($invoice) < 0 ? 'border-red-300 bg-red-50 text-red-800' : 'border-amber-300 bg-amber-50 text-amber-800' }}">
            🔔 {{ $reminders->message($invoice) }}
        </div>
    @endforeach

    @if ($invoices->isNotEmpty())
        <section class="card p-0 overflow-x-auto">
            <h2 class="font-semibold px-4 pt-4 pb-2">Tagihan Anda</h2>
            <table class="table">
                <thead><tr><th>Periode</th><th>Jatuh tempo</th><th>Total</th><th>Dibayar</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td>{{ period_label($invoice->period) }}</td>
                        <td>{{ $invoice->due_date->translatedFormat('d M Y') }}</td>
                        <td>{{ rupiah($invoice->total) }}</td>
                        <td>{{ rupiah($invoice->paid_amount) }}</td>
                        <td>@include('partials.invoice-badge', ['invoice' => $invoice])</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @unless ($lease)
        <section class="space-y-3">
            <h2 class="font-semibold">Kamar tersedia</h2>
            <p class="text-sm text-gray-600">Akun Anda sudah terdaftar di {{ kos('name') }}. Pilih kamar, lalu hubungi pemilik untuk check-in.</p>
            <div class="grid gap-4 md:grid-cols-2">
                @forelse ($rooms as $room)
                    <article class="card space-y-1">
                        <h3 class="font-semibold">{{ $room->code }} · {{ $room->name }}</h3>
                        <div class="text-teal-700 font-bold">{{ rupiah($room->monthly_rent) }} <span class="text-sm font-normal text-gray-500">/ bulan</span></div>
                        <div class="text-sm text-gray-500">Lantai {{ $room->floor }}@if ($room->size) · {{ $room->size }}@endif</div>
                        @if ($room->facilities)<div class="text-sm">{{ $room->facilities }}</div>@endif
                        @if (strlen($wa) >= 9)
                            <a class="btn btn-primary btn-sm mt-2" target="_blank" rel="noopener"
                               href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo, saya '.auth()->user()->name.', berminat menyewa kamar '.$room->code.'.') }}">Tanya via WhatsApp</a>
                        @endif
                    </article>
                @empty
                    <div class="card md:col-span-2">Belum ada kamar kosong saat ini.</div>
                @endforelse
            </div>
        </section>
    @endunless

    <p class="text-sm text-gray-500">{{ kos('address') }} · {{ kos('phone') }}</p>
</main>
</body>
</html>
