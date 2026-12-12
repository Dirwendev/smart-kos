@extends('layouts.app')
@section('title', 'Listrik & Air Bangunan')

@section('content')
<div class="rounded-lg bg-blue-50 border border-blue-200 text-blue-900 text-sm px-4 py-3">
    Listrik dan air memakai <b>satu meter untuk seluruh bangunan</b> (tidak per kamar). Catat tagihan bulanan di sini; nilainya otomatis masuk
    pengeluaran pada laporan laba. Mode saat ini:
    <b>{{ kos('utilities.allocation') === 'split_equal' ? 'dibagi rata ke kamar terisi dan ditagihkan '.kos('utilities.charge_lag_months').' bulan kemudian' : 'ditanggung pemilik (termasuk harga sewa)' }}</b>.
    @if (auth()->user()->isOwner())<a class="underline" href="{{ route('settings.edit') }}">Ubah</a>@endif
</div>
<div class="flex flex-wrap justify-between gap-3">
    <form class="flex gap-2">
        <select class="input w-32" name="year" onchange="this.form.submit()">
            @for ($y = now()->year; $y >= now()->year - 5; $y--)<option @selected($year == $y)>{{ $y }}</option>@endfor
        </select>
    </form>
    <a href="{{ route('utilities.create') }}" class="btn btn-primary">+ Catat Tagihan</a>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="card"><div class="card-title">Tren {{ $year }}</div><div class="h-64"><canvas id="utilChart"></canvas></div></div>
    <div class="card p-0 overflow-x-auto">
        <div class="card-title px-5 pt-4">Rekap per Bulan</div>
        <table class="table">
            <thead><tr><th>Periode</th><th class="num">Listrik</th><th class="num">Air</th><th class="num">Total</th></tr></thead>
            <tbody>
            @forelse ($recap as $period => $r)
                <tr><td>{{ period_label($period) }}</td><td class="num">{{ rupiah($r['listrik']) }}</td><td class="num">{{ rupiah($r['air']) }}</td><td class="num font-semibold">{{ rupiah($r['total']) }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-gray-500">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Periode</th><th>Jenis</th><th class="num">Meter awal</th><th class="num">Meter akhir</th><th class="num">Pemakaian</th><th class="num">Nominal</th><th>Dibayar</th><th></th></tr></thead>
        <tbody>
        @forelse ($bills as $bill)
            <tr>
                <td>{{ period_label($bill->period) }}</td>
                <td>{{ $bill->type === 'listrik' ? '⚡' : '💧' }} {{ $bill->type_label }}</td>
                <td class="num">{{ $bill->meter_start !== null ? number_format($bill->meter_start, 0, ',', '.') : '-' }}</td>
                <td class="num">{{ $bill->meter_end !== null ? number_format($bill->meter_end, 0, ',', '.') : '-' }}</td>
                <td class="num">{{ $bill->usage !== null ? number_format($bill->usage, 0, ',', '.').' '.$bill->unit : '-' }}</td>
                <td class="num font-medium">{{ rupiah($bill->amount) }}</td>
                <td>{{ $bill->paid_at?->format('d/m/Y') ?? '-' }}</td>
                <td class="text-right space-x-1"><a class="btn btn-secondary btn-sm" href="{{ route('utilities.edit', $bill) }}">Ubah</a>@include('partials.delete', ['action' => route('utilities.destroy', $bill)])</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-gray-500">Belum ada tagihan listrik/air untuk {{ $year }}.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    const recap = @json($recap->sortKeys());
    const keys = Object.keys(recap);
    new Chart(document.getElementById('utilChart'), {
        type: 'bar',
        data: { labels: keys, datasets: [
            { label: 'Listrik', data: keys.map(k => recap[k].listrik), backgroundColor: '#facc15', stack: 's' },
            { label: 'Air', data: keys.map(k => recap[k].air), backgroundColor: '#38bdf8', stack: 's' },
        ] },
        options: { maintainAspectRatio: false, scales: { y: { ticks: { callback: v => (v / 1000).toLocaleString('id-ID') + ' rb' } } } },
    });
</script>
@endpush
