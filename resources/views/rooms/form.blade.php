@extends('layouts.app')
@section('title', $room->exists ? 'Ubah Kamar '.$room->code : 'Tambah Kamar')

@section('content')
<form method="POST" action="{{ $room->exists ? route('rooms.update', $room) : route('rooms.store') }}" class="card max-w-3xl space-y-4">
    @csrf @if ($room->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-3 gap-4">
        <div><label class="label">Kode Kamar</label><input class="input" name="code" value="{{ old('code', $room->code) }}" required placeholder="K-01"></div>
        <div class="sm:col-span-2"><label class="label">Nama</label><input class="input" name="name" value="{{ old('name', $room->name) }}" required></div>
        <div><label class="label">Lantai</label><input class="input" type="number" name="floor" value="{{ old('floor', $room->floor) }}" required></div>
        <div><label class="label">Ukuran</label><input class="input" name="size" value="{{ old('size', $room->size) }}" placeholder="3x4 m"></div>
        <div><label class="label">Sewa per bulan (Rp)</label><input class="input" type="number" name="monthly_rent" value="{{ old('monthly_rent', $room->monthly_rent) }}" required></div>
    </div>
    <div><label class="label">Fasilitas</label><textarea class="input" name="facilities" rows="2">{{ old('facilities', $room->facilities) }}</textarea></div>
    <div><label class="label">Catatan</label><textarea class="input" name="notes" rows="2">{{ old('notes', $room->notes) }}</textarea></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="under_maintenance" value="1" @checked(old('under_maintenance', $room->under_maintenance))> Kamar sedang dalam perbaikan (tidak bisa disewakan)</label>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('rooms.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@if ($room->exists)
    <div class="mt-4">@include('partials.delete', ['action' => route('rooms.destroy', $room), 'label' => 'Hapus kamar'])</div>
@endif
@endsection
