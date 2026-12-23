@extends('layouts.app')
@section('title', 'Penghuni')

@section('content')
<div class="flex flex-wrap gap-3 justify-between items-end">
    <form class="flex flex-wrap gap-2">
        <input class="input w-56" name="q" value="{{ request('q') }}" placeholder="Cari nama / no. HP">
        <select class="input w-40" name="status">
            <option value="">Semua</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Penghuni aktif</option>
            <option value="alumni" @selected(request('status') === 'alumni')>Tidak aktif</option>
        </select>
        <button class="btn btn-secondary">Filter</button>
    </form>
    <a href="{{ route('tenants.create') }}" class="btn btn-primary">+ Tambah Penghuni</a>
</div>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Nama</th><th>No. HP</th><th>Pekerjaan</th><th>Kamar</th><th></th></tr></thead>
        <tbody>
        @forelse ($tenants as $tenant)
            <tr>
                <td class="font-medium"><a class="text-teal-700" href="{{ route('tenants.show', $tenant) }}">{{ $tenant->name }}</a>@if ($tenant->user_id) <span class="badge badge-green">Punya akun</span>@endif</td>
                <td>{{ $tenant->phone }}</td>
                <td>{{ $tenant->occupation }}</td>
                <td>@if ($tenant->activeLease)<span class="badge badge-blue">{{ $tenant->activeLease->room->code }}</span>@else<span class="badge badge-gray">Tidak aktif</span>@endif</td>
                <td><div class="flex flex-wrap justify-end gap-1">
                    @unless ($tenant->activeLease)<a class="btn btn-secondary btn-sm" href="{{ route('leases.create', ['tenant_id' => $tenant->id]) }}">Check-in</a>@endunless
                    <a class="btn btn-secondary btn-sm" href="{{ route('tenants.edit', $tenant) }}">Ubah</a>
                    @include('partials.delete', [
                        'action' => route('tenants.destroy', $tenant),
                        'confirm' => 'Hapus data '.$tenant->name.($tenant->user_id ? ' beserta akun loginnya' : '').'? Tindakan ini tidak bisa dibatalkan.',
                    ])
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-gray-500">Belum ada penghuni.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $tenants->links() }}
@endsection
