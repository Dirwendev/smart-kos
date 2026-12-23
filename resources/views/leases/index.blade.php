@extends('layouts.app')
@section('title', 'Sewa / Check-in')

@section('content')
<div class="flex flex-wrap gap-3 justify-between">
    <form class="flex gap-2">
        <select class="input w-44" name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="ended" @selected(request('status') === 'ended')>Selesai</option>
        </select>
    </form>
    <a href="{{ route('leases.create') }}" class="btn btn-primary">+ Check-in Baru</a>
</div>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Kamar</th><th>Penghuni</th><th>Mulai</th><th>Berakhir</th><th class="num">Sewa</th><th class="num">Deposit</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($leases as $lease)
            <tr>
                <td class="font-semibold">{{ $lease->room->code }}</td>
                <td><a class="text-teal-700" href="{{ route('tenants.show', $lease->tenant) }}">{{ $lease->tenant->name }}</a></td>
                <td>{{ $lease->start_date->format('d/m/Y') }}</td>
                <td>{{ $lease->end_date?->format('d/m/Y') ?? '-' }}</td>
                <td class="num">{{ rupiah($lease->monthly_rent) }}</td>
                <td class="num">{{ rupiah($lease->deposit) }} @if ($lease->deposit_returned)<span class="badge badge-gray">kembali</span>@endif</td>
                <td><span class="badge {{ $lease->status === 'active' ? 'badge-green' : 'badge-gray' }}">{{ $lease->status === 'active' ? 'Aktif' : 'Selesai' }}</span></td>
                <td class="text-right"><a class="btn btn-secondary btn-sm" href="{{ route('leases.edit', $lease) }}">Ubah</a> @if ($lease->status === 'active')<a class="btn btn-secondary btn-sm" href="{{ route('rooms.show', $lease->room) }}#checkout">Check-out</a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-gray-500">Belum ada data sewa.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $leases->links() }}
@endsection
