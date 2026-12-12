@extends('layouts.app')
@section('title', 'Kamar')

@section('content')
<div class="flex justify-between items-center">
    <p class="text-sm text-gray-600">{{ $rooms->count() }} dari maksimum {{ kos('max_rooms') }} kamar. Listrik & air memakai meter bangunan bersama.</p>
    @if ($rooms->count() < kos('max_rooms'))<a href="{{ route('rooms.create') }}" class="btn btn-primary">+ Tambah Kamar</a>@endif
</div>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Kode</th><th>Nama</th><th>Lantai</th><th>Ukuran</th><th class="num">Sewa/bulan</th><th>Status</th><th>Penghuni</th><th></th></tr></thead>
        <tbody>
        @foreach ($rooms as $room)
            <tr>
                <td class="font-semibold">{{ $room->code }}</td>
                <td>{{ $room->name }}</td>
                <td>{{ $room->floor }}</td>
                <td>{{ $room->size }}</td>
                <td class="num">{{ rupiah($room->monthly_rent) }}</td>
                <td>@include('partials.room-badge')</td>
                <td>{{ $room->activeLease?->tenant?->name ?? '-' }}</td>
                <td class="text-right space-x-1">
                    <a href="{{ route('rooms.show', $room) }}" class="btn btn-secondary btn-sm">Detail</a>
                    <a href="{{ route('rooms.edit', $room) }}" class="btn btn-secondary btn-sm">Ubah</a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
