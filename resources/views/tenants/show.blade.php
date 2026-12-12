@extends('layouts.app')
@section('title', $tenant->name)

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card">
        <div class="card-title">Data Penghuni <a href="{{ route('tenants.edit', $tenant) }}" class="btn btn-secondary btn-sm">Ubah</a></div>
        <dl class="text-sm space-y-2">
            @foreach (['NIK' => $tenant->nik, 'No. HP' => $tenant->phone, 'Email' => $tenant->email, 'Pekerjaan' => $tenant->occupation, 'Plat kendaraan' => $tenant->vehicle_plate, 'Alamat asal' => $tenant->address, 'Kontak darurat' => trim($tenant->emergency_contact_name.' '.$tenant->emergency_contact_phone), 'Catatan' => $tenant->notes] as $k => $v)
                <div class="flex justify-between gap-4"><dt class="text-gray-500">{{ $k }}</dt><dd class="text-right">{{ $v ?: '-' }}</dd></div>
            @endforeach
        </dl>
        @if ($tenant->whatsapp_number)<a target="_blank" class="btn btn-secondary btn-sm mt-4" href="https://wa.me/{{ $tenant->whatsapp_number }}">💬 WhatsApp</a>@endif
    </div>
    <div class="card lg:col-span-2 p-0 overflow-x-auto">
        <div class="card-title px-5 pt-4">Riwayat Sewa
            @unless ($tenant->leases->where('status', 'active')->count())<a class="btn btn-primary btn-sm" href="{{ route('leases.create', ['tenant_id' => $tenant->id]) }}">+ Check-in</a>@endunless
        </div>
        <table class="table">
            <thead><tr><th>Kamar</th><th>Mulai</th><th>Selesai</th><th class="num">Sewa</th><th class="num">Deposit</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($tenant->leases->sortByDesc('start_date') as $lease)
                <tr><td><a class="text-teal-700" href="{{ route('rooms.show', $lease->room) }}">{{ $lease->room->code }}</a></td><td>{{ $lease->start_date->format('d/m/Y') }}</td><td>{{ $lease->end_date?->format('d/m/Y') ?? '-' }}</td><td class="num">{{ rupiah($lease->monthly_rent) }}</td><td class="num">{{ rupiah($lease->deposit) }}</td><td><span class="badge {{ $lease->status === 'active' ? 'badge-green' : 'badge-gray' }}">{{ $lease->status === 'active' ? 'Aktif' : 'Selesai' }}</span></td></tr>
            @empty
                <tr><td colspan="6" class="text-gray-500">Belum pernah menyewa.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card p-0 overflow-x-auto">
    <div class="card-title px-5 pt-4">Tagihan</div>
    <table class="table">
        <thead><tr><th>No.</th><th>Periode</th><th>Kamar</th><th class="num">Total</th><th class="num">Dibayar</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($tenant->invoices as $invoice)
            <tr><td><a class="text-teal-700" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td><td>{{ period_label($invoice->period) }}</td><td>{{ $invoice->room->code }}</td><td class="num">{{ rupiah($invoice->total) }}</td><td class="num">{{ rupiah($invoice->paid_amount) }}</td><td>@include('partials.invoice-badge')</td></tr>
        @empty
            <tr><td colspan="6" class="text-gray-500">Belum ada tagihan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
