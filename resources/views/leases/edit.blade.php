@extends('layouts.app')
@section('title', 'Ubah Sewa '.$lease->room->code.' — '.$lease->tenant->name)

@section('content')
<form method="POST" action="{{ route('leases.update', $lease) }}" class="card max-w-2xl space-y-4">
    @csrf @method('PUT')
    <p class="text-sm text-gray-600">Mulai {{ $lease->start_date->format('d/m/Y') }}. Perubahan harga sewa berlaku untuk tagihan yang dibuat berikutnya.</p>
    <div class="grid sm:grid-cols-3 gap-4">
        <div><label class="label">Sewa per bulan (Rp)</label><input class="input" type="number" name="monthly_rent" value="{{ old('monthly_rent', $lease->monthly_rent) }}" required></div>
        <div><label class="label">Deposit (Rp)</label><input class="input" type="number" name="deposit" value="{{ old('deposit', $lease->deposit) }}" required></div>
        <div><label class="label">Tanggal berakhir</label><input class="input" type="date" name="end_date" value="{{ old('end_date', $lease->end_date?->toDateString()) }}"></div>
    </div>
    <div><label class="label">Catatan</label><textarea class="input" name="notes" rows="2">{{ old('notes', $lease->notes) }}</textarea></div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('leases.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@endsection
