@extends('layouts.app')
@section('title', $tenant->exists ? 'Ubah Penghuni' : 'Tambah Penghuni')

@section('content')
<form method="POST" action="{{ $tenant->exists ? route('tenants.update', $tenant) : route('tenants.store') }}" class="card max-w-3xl space-y-4">
    @csrf @if ($tenant->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Nama lengkap</label><input class="input" name="name" value="{{ old('name', $tenant->name) }}" required></div>
        <div><label class="label">NIK / No. KTP</label><input class="input" name="nik" value="{{ old('nik', $tenant->nik) }}"></div>
        <div><label class="label">No. HP / WhatsApp</label><input class="input" name="phone" value="{{ old('phone', $tenant->phone) }}"></div>
        <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email', $tenant->email) }}"></div>
        <div><label class="label">Pekerjaan / Kampus</label><input class="input" name="occupation" value="{{ old('occupation', $tenant->occupation) }}"></div>
        <div><label class="label">Plat kendaraan</label><input class="input" name="vehicle_plate" value="{{ old('vehicle_plate', $tenant->vehicle_plate) }}"></div>
        <div><label class="label">Kontak darurat (nama)</label><input class="input" name="emergency_contact_name" value="{{ old('emergency_contact_name', $tenant->emergency_contact_name) }}"></div>
        <div><label class="label">Kontak darurat (no. HP)</label><input class="input" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $tenant->emergency_contact_phone) }}"></div>
    </div>
    <div><label class="label">Alamat asal</label><textarea class="input" name="address" rows="2">{{ old('address', $tenant->address) }}</textarea></div>
    <div><label class="label">Catatan</label><textarea class="input" name="notes" rows="2">{{ old('notes', $tenant->notes) }}</textarea></div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('tenants.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@if ($tenant->exists)
    <div class="mt-4">@include('partials.delete', ['action' => route('tenants.destroy', $tenant), 'label' => 'Hapus penghuni'])</div>
@endif
@endsection
