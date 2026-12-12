@extends('layouts.app')
@section('title', 'Check-in Penghuni')

@section('content')
@if ($rooms->isEmpty())
    <div class="card">Semua kamar sedang terisi atau dalam perbaikan.</div>
@else
<form method="POST" action="{{ route('leases.store') }}" class="card max-w-3xl space-y-4">
    @csrf
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="label">Kamar</label>
            <select class="input" name="room_id" id="room_id" required>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" data-rent="{{ $room->monthly_rent }}" @selected(old('room_id', $selectedRoom) == $room->id)>{{ $room->code }} — {{ $room->name }} ({{ rupiah($room->monthly_rent) }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Penghuni</label>
            <select class="input" name="tenant_id" required>
                <option value="">— pilih penghuni —</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected(old('tenant_id', $selectedTenant) == $tenant->id)>{{ $tenant->name }} · {{ $tenant->phone }}</option>
                @endforeach
            </select>
            <div class="hint">Belum terdaftar? <a class="text-teal-700" href="{{ route('tenants.create') }}">Tambah penghuni baru</a></div>
        </div>
        <div><label class="label">Tanggal masuk</label><input class="input" type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required></div>
        <div><label class="label">Tanggal berakhir (opsional)</label><input class="input" type="date" name="end_date" value="{{ old('end_date') }}"></div>
        <div><label class="label">Sewa per bulan (Rp)</label><input class="input" type="number" name="monthly_rent" id="monthly_rent" value="{{ old('monthly_rent') }}"><div class="hint">Kosongkan untuk memakai harga kamar.</div></div>
        <div><label class="label">Deposit (Rp)</label><input class="input" type="number" name="deposit" value="{{ old('deposit', kos('default_deposit')) }}"></div>
    </div>
    <div><label class="label">Catatan</label><textarea class="input" name="notes" rows="2">{{ old('notes') }}</textarea></div>
    <div class="flex gap-2"><button class="btn btn-primary">Proses Check-in</button><a href="{{ route('leases.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@endif
@endsection

@push('scripts')
<script>
    const sel = document.getElementById('room_id'), rent = document.getElementById('monthly_rent');
    if (sel && rent) {
        const fill = () => rent.placeholder = sel.selectedOptions[0]?.dataset.rent ?? '';
        sel.addEventListener('change', fill); fill();
    }
</script>
@endpush
