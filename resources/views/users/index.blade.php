@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<div class="flex justify-end"><a href="{{ route('users.create') }}" class="btn btn-primary">+ Tambah Pengguna</a></div>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr>
                <td class="font-medium">{{ $u->name }} @if ($u->is(auth()->user()))<span class="badge badge-blue">Anda</span>@endif</td>
                <td>{{ $u->email }}</td>
                <td>{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</td>
                <td><span class="badge {{ $u->is_active ? 'badge-green' : 'badge-gray' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="text-right space-x-1"><a class="btn btn-secondary btn-sm" href="{{ route('users.edit', $u) }}">Ubah</a>@unless ($u->is(auth()->user()))@include('partials.delete', ['action' => route('users.destroy', $u)])@endunless</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="hint">Pemilik: akses penuh termasuk pengaturan, kamera & pengguna. Admin: operasional harian (kamar, penghuni, tagihan, pembayaran, pengeluaran, laporan, monitor CCTV).</p>
@endsection
