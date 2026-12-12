@extends('layouts.app')
@section('title', $bill->exists ? 'Ubah Tagihan Listrik/Air' : 'Catat Tagihan Listrik/Air')

@section('content')
<form method="POST" action="{{ $bill->exists ? route('utilities.update', $bill) : route('utilities.store') }}" class="card max-w-2xl space-y-4">
    @csrf @if ($bill->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Jenis</label>
            <select class="input" name="type">@foreach (config('kos.utilities.types') as $k => $t)<option value="{{ $k }}" @selected(old('type', $bill->type) === $k)>{{ $t['label'] }}</option>@endforeach</select></div>
        <div><label class="label">Periode pemakaian</label><input class="input" type="month" name="period" value="{{ old('period', $bill->period) }}" required></div>
        <div><label class="label">Angka meter awal</label><input class="input" type="number" step="0.01" name="meter_start" value="{{ old('meter_start', $bill->meter_start) }}"></div>
        <div><label class="label">Angka meter akhir</label><input class="input" type="number" step="0.01" name="meter_end" value="{{ old('meter_end', $bill->meter_end) }}"></div>
        <div><label class="label">Nominal tagihan (Rp)</label><input class="input" type="number" name="amount" value="{{ old('amount', $bill->amount) }}" required><div class="hint">Untuk listrik prabayar (token), isi total pembelian token bulan itu.</div></div>
        <div><label class="label">Tanggal dibayar</label><input class="input" type="date" name="paid_at" value="{{ old('paid_at', $bill->paid_at?->toDateString()) }}"></div>
    </div>
    <div><label class="label">Catatan</label><textarea class="input" name="notes" rows="2">{{ old('notes', $bill->notes) }}</textarea></div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('utilities.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@endsection
