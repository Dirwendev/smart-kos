@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card max-w-xl space-y-4">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div><label class="label">Nama</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
    <div><label class="label">Peran</label><select class="input" name="role">@foreach ($user->isTenant() ? ['tenant' => 'Penyewa'] : \App\Models\User::STAFF_ROLES as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label><input class="input" type="password" name="password" autocomplete="new-password" @required(! $user->exists)></div>
        <div><label class="label">Ulangi password</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    @if ($user->exists)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Akun aktif</label>@endif
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('users.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@endsection
