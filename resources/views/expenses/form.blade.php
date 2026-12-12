@extends('layouts.app')
@section('title', $expense->exists ? 'Ubah Pengeluaran' : 'Catat Pengeluaran')

@section('content')
<form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}" class="card max-w-2xl space-y-4">
    @csrf @if ($expense->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Tanggal</label><input class="input" type="date" name="date" value="{{ old('date', $expense->date?->toDateString()) }}" required></div>
        <div><label class="label">Kategori</label>
            <select class="input" name="category">@foreach (config('kos.expense_categories') as $k => $v)<option value="{{ $k }}" @selected(old('category', $expense->category) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label class="label">Keterangan</label><input class="input" name="description" value="{{ old('description', $expense->description) }}" required></div>
        <div><label class="label">Nominal (Rp)</label><input class="input" type="number" name="amount" value="{{ old('amount', $expense->amount) }}" required></div>
        <div><label class="label">Terkait kamar (opsional)</label>
            <select class="input" name="room_id"><option value="">— umum / seluruh bangunan —</option>@foreach ($rooms as $r)<option value="{{ $r->id }}" @selected(old('room_id', $expense->room_id) == $r->id)>{{ $r->code }} — {{ $r->name }}</option>@endforeach</select></div>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('expenses.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@endsection
