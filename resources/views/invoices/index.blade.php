@extends('layouts.app')
@section('title', 'Tagihan')

@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <form method="POST" action="{{ route('invoices.generate') }}" class="card space-y-2">
        @csrf
        <div class="font-semibold">Buat Tagihan Bulanan</div>
        <p class="hint">Membuat tagihan untuk semua kamar terisi. Aman dijalankan berulang (tidak dobel). Otomatis via scheduler tiap tanggal {{ config('kos.billing.generate_on_day') }}.</p>
        <div class="flex gap-2">
            <input class="input" type="month" name="period" value="{{ now()->format('Y-m') }}" required>
            <button class="btn btn-primary">Buat</button>
        </div>
    </form>
    <form class="card lg:col-span-2 flex flex-wrap gap-3 items-end">
        <div><label class="label">Periode</label>
            <select class="input w-48" name="period">
                <option value="">Semua periode</option>
                @foreach ($periods as $p)<option value="{{ $p }}" @selected($period === $p)>{{ period_label($p) }}</option>@endforeach
            </select></div>
        <div><label class="label">Status</label>
            <select class="input w-48" name="status">
                <option value="">Semua status</option>
                <option value="overdue" @selected(request('status') === 'overdue')>Lewat jatuh tempo</option>
                @foreach (\App\Models\Invoice::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <button class="btn btn-secondary">Filter</button>
    </form>
</div>

<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>No. Tagihan</th><th>Periode</th><th>Kamar</th><th>Penghuni</th><th>Jatuh tempo</th><th class="num">Sewa</th><th class="num">Listrik/Air</th><th class="num">Denda</th><th class="num">Total</th><th class="num">Sisa</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($invoices as $invoice)
            <tr>
                <td><a class="text-teal-700 font-medium" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                <td>{{ period_label($invoice->period) }}</td>
                <td>{{ $invoice->room->code }}</td>
                <td>{{ $invoice->tenant->name }}</td>
                <td>{{ $invoice->due_date->format('d/m/Y') }}</td>
                <td class="num">{{ rupiah($invoice->rent_amount, false) }}</td>
                <td class="num">{{ rupiah($invoice->utility_amount, false) }}</td>
                <td class="num">{{ rupiah($invoice->late_fee, false) }}</td>
                <td class="num font-semibold">{{ rupiah($invoice->total) }}</td>
                <td class="num {{ $invoice->balance ? 'text-red-600' : '' }}">{{ rupiah($invoice->balance) }}</td>
                <td>@include('partials.invoice-badge')</td>
            </tr>
        @empty
            <tr><td colspan="11" class="text-gray-500">Belum ada tagihan. Gunakan form "Buat Tagihan Bulanan".</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $invoices->links() }}
@endsection
