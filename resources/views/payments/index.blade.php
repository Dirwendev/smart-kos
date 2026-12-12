@extends('layouts.app')
@section('title', 'Pembayaran')

@section('content')
<form class="card flex flex-wrap gap-3 items-end">
    <div><label class="label">Dari</label><input class="input" type="date" name="from" value="{{ $from->toDateString() }}"></div>
    <div><label class="label">Sampai</label><input class="input" type="date" name="to" value="{{ $to->toDateString() }}"></div>
    <button class="btn btn-secondary">Tampilkan</button>
    <div class="ml-auto text-right"><div class="stat-label">Total diterima</div><div class="stat-value text-teal-700">{{ rupiah($total) }}</div></div>
</form>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Tanggal</th><th>Tagihan</th><th>Penghuni</th><th>Kamar</th><th>Metode</th><th>Referensi</th><th>Diterima oleh</th><th class="num">Nominal</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr>
                <td>{{ $p->paid_at->format('d/m/Y') }}</td>
                <td><a class="text-teal-700" href="{{ route('invoices.show', $p->invoice) }}">{{ $p->invoice->number }}</a></td>
                <td>{{ $p->invoice->tenant->name }}</td>
                <td>{{ $p->invoice->room->code }}</td>
                <td>{{ config("kos.payment_methods.{$p->method}") }}</td>
                <td>{{ $p->reference ?? '-' }}</td>
                <td>{{ $p->receiver?->name ?? '-' }}</td>
                <td class="num font-medium">{{ rupiah($p->amount) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-gray-500">Tidak ada pembayaran pada rentang ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $payments->links() }}
@endsection
