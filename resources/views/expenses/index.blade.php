@extends('layouts.app')
@section('title', 'Pengeluaran Operasional')

@section('content')
<form class="card flex flex-wrap gap-3 items-end">
    <div><label class="label">Dari</label><input class="input" type="date" name="from" value="{{ $from->toDateString() }}"></div>
    <div><label class="label">Sampai</label><input class="input" type="date" name="to" value="{{ $to->toDateString() }}"></div>
    <div><label class="label">Kategori</label>
        <select class="input w-52" name="category"><option value="">Semua</option>@foreach (config('kos.expense_categories') as $k => $v)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $v }}</option>@endforeach</select></div>
    <button class="btn btn-secondary">Tampilkan</button>
    <div class="ml-auto flex items-end gap-4">
        <div class="text-right"><div class="stat-label">Total</div><div class="stat-value text-orange-600">{{ rupiah($total) }}</div></div>
        <a href="{{ route('expenses.create') }}" class="btn btn-primary">+ Catat Pengeluaran</a>
    </div>
</form>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Kamar</th><th class="num">Nominal</th><th></th></tr></thead>
        <tbody>
        @forelse ($expenses as $e)
            <tr>
                <td>{{ $e->date->format('d/m/Y') }}</td>
                <td><span class="badge badge-gray">{{ $e->category_label }}</span></td>
                <td>{{ $e->description }}</td>
                <td>{{ $e->room?->code ?? '-' }}</td>
                <td class="num font-medium">{{ rupiah($e->amount) }}</td>
                <td class="text-right space-x-1"><a class="btn btn-secondary btn-sm" href="{{ route('expenses.edit', $e) }}">Ubah</a>@include('partials.delete', ['action' => route('expenses.destroy', $e)])</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-gray-500">Tidak ada pengeluaran pada rentang ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $expenses->links() }}
<p class="hint">Tagihan listrik & air bangunan dicatat terpisah di menu <a class="text-teal-700" href="{{ route('utilities.index') }}">Listrik & Air</a>.</p>
@endsection
