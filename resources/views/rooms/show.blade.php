@extends('layouts.app')
@section('title', 'Kamar '.$room->code)

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card">
        <div class="card-title">{{ $room->name }} @include('partials.room-badge')</div>
        <dl class="text-sm space-y-2">
            <div class="flex justify-between"><dt class="text-gray-500">Kode</dt><dd>{{ $room->code }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Lantai</dt><dd>{{ $room->floor }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Ukuran</dt><dd>{{ $room->size ?? '-' }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Sewa</dt><dd>{{ rupiah($room->monthly_rent) }}/bulan</dd></div>
            <div><dt class="text-gray-500">Fasilitas</dt><dd>{{ $room->facilities ?? '-' }}</dd></div>
            @if ($room->notes)<div><dt class="text-gray-500">Catatan</dt><dd>{{ $room->notes }}</dd></div>@endif
        </dl>
        <a href="{{ route('rooms.edit', $room) }}" class="btn btn-secondary btn-sm mt-4">Ubah kamar</a>
    </div>

    <div class="card lg:col-span-2">
        <div class="card-title">Penghuni Saat Ini</div>
        @if ($lease = $room->activeLease)
            <div class="grid sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="text-lg font-semibold"><a class="text-teal-700" href="{{ route('tenants.show', $lease->tenant) }}">{{ $lease->tenant->name }}</a></div>
                    <div class="text-gray-500">{{ $lease->tenant->phone }} · {{ $lease->tenant->occupation }}</div>
                    <div class="mt-2">Mulai: {{ $lease->start_date->format('d/m/Y') }} · Berakhir: {{ $lease->end_date?->format('d/m/Y') ?? 'tidak ditentukan' }}</div>
                    <div>Sewa disepakati: <b>{{ rupiah($lease->monthly_rent) }}</b> · Deposit: {{ rupiah($lease->deposit) }}</div>
                    @if ($lease->tenant->whatsapp_number)
                        <a target="_blank" class="btn btn-secondary btn-sm mt-3" href="https://wa.me/{{ $lease->tenant->whatsapp_number }}">💬 WhatsApp</a>
                    @endif
                </div>
                <form method="POST" action="{{ route('leases.checkout', $lease) }}" id="checkout" class="rounded-lg border border-red-200 bg-red-50 p-3 space-y-2 scroll-mt-20" data-confirm="Proses check-out penghuni ini?">
                    @csrf
                    <div class="font-semibold text-red-800">Check-out</div>
                    <div><label class="label">Tanggal keluar</label><input class="input" type="date" name="end_date" value="{{ now()->toDateString() }}" required></div>
                    <label class="flex items-center gap-2"><input type="checkbox" name="deposit_returned" value="1"> Deposit sudah dikembalikan</label>
                    <button class="btn btn-danger btn-sm">Proses check-out</button>
                </form>
            </div>
        @elseif ($room->under_maintenance)
            <p class="text-sm text-gray-600">Kamar sedang dalam perbaikan.</p>
        @else
            <p class="text-sm text-gray-600 mb-3">Kamar kosong dan siap disewakan.</p>
            <a href="{{ route('leases.create', ['room_id' => $room->id]) }}" class="btn btn-primary">+ Check-in penghuni</a>
        @endif
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="card p-0 overflow-x-auto">
        <div class="card-title px-5 pt-4">Riwayat Tagihan</div>
        <table class="table">
            <thead><tr><th>Periode</th><th>Penghuni</th><th class="num">Total</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($room->invoices as $invoice)
                <tr><td><a class="text-teal-700" href="{{ route('invoices.show', $invoice) }}">{{ period_label($invoice->period) }}</a></td><td>{{ $invoice->tenant?->name }}</td><td class="num">{{ rupiah($invoice->total) }}</td><td>@include('partials.invoice-badge')</td></tr>
            @empty
                <tr><td colspan="4" class="text-gray-500">Belum ada tagihan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card p-0 overflow-x-auto">
        <div class="card-title px-5 pt-4">Riwayat Penghuni</div>
        <table class="table">
            <thead><tr><th>Penghuni</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($room->leases->sortByDesc('start_date') as $l)
                <tr><td>{{ $l->tenant->name }}</td><td>{{ $l->start_date->format('d/m/Y') }}</td><td>{{ $l->end_date?->format('d/m/Y') ?? '-' }}</td><td><span class="badge {{ $l->status === 'active' ? 'badge-green' : 'badge-gray' }}">{{ $l->status === 'active' ? 'Aktif' : 'Selesai' }}</span></td></tr>
            @empty
                <tr><td colspan="4" class="text-gray-500">Belum ada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
