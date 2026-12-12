@extends('layouts.app')
@section('title', 'Laporan Laba Rugi')

@section('content')
<form class="card flex flex-wrap gap-3 items-end">
    <div><label class="label">Dari</label><input class="input" type="date" name="from" value="{{ $from->toDateString() }}"></div>
    <div><label class="label">Sampai</label><input class="input" type="date" name="to" value="{{ $to->toDateString() }}"></div>
    <button class="btn btn-primary">Tampilkan</button>
    <a class="btn btn-secondary" href="{{ route('reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">⬇️ Export CSV (Excel)</a>
    <button type="button" class="btn btn-secondary" onclick="window.print()">🖨️ Cetak</button>
    <div class="flex gap-1 ml-auto text-sm">
        <a class="btn btn-secondary btn-sm" href="?from={{ now()->startOfMonth()->toDateString() }}&to={{ now()->endOfMonth()->toDateString() }}">Bulan ini</a>
        <a class="btn btn-secondary btn-sm" href="?from={{ now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString() }}&to={{ now()->endOfMonth()->toDateString() }}">3 bulan</a>
        <a class="btn btn-secondary btn-sm" href="?from={{ now()->startOfYear()->toDateString() }}&to={{ now()->endOfYear()->toDateString() }}">Tahun ini</a>
    </div>
</form>

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card"><div class="stat-label">Total Pemasukan</div><div class="stat-value text-teal-700">{{ rupiah($summary['income_total']) }}</div><div class="hint">Tagihan diterbitkan {{ rupiah($summary['billed']) }}</div></div>
    <div class="card"><div class="stat-label">Total Pengeluaran</div><div class="stat-value text-orange-600">{{ rupiah($summary['expense_total']) }}</div><div class="hint">Listrik & air {{ rupiah($summary['utility_total']) }}</div></div>
    <div class="card"><div class="stat-label">Laba Bersih</div><div class="stat-value {{ $summary['profit'] < 0 ? 'text-red-600' : 'text-blue-900' }}">{{ rupiah($summary['profit']) }}</div><div class="hint">Margin {{ $summary['margin'] }}%</div></div>
    <div class="card"><div class="stat-label">Okupansi / Tunggakan</div><div class="stat-value">{{ $occupancy['rate'] }}%</div><div class="hint">Tunggakan {{ rupiah($outstanding['amount']) }}</div></div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2"><div class="card-title">Tren Bulanan</div><div class="h-72"><canvas id="trend"></canvas></div></div>
    <div class="card"><div class="card-title">Komposisi Pengeluaran</div><div class="h-72"><canvas id="pie"></canvas></div></div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="card">
        <div class="card-title">Laporan Laba Rugi ({{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }})</div>
        <table class="table">
            <tr class="bg-gray-50 font-semibold"><td colspan="2">PEMASUKAN</td></tr>
            <tr><td class="pl-6">Sewa kamar</td><td class="num">{{ rupiah($summary['income']['rent']) }}</td></tr>
            <tr><td class="pl-6">Penggantian listrik & air dari penghuni</td><td class="num">{{ rupiah($summary['income']['utility']) }}</td></tr>
            <tr><td class="pl-6">Denda keterlambatan</td><td class="num">{{ rupiah($summary['income']['late_fee']) }}</td></tr>
            <tr><td class="pl-6">Pendapatan lain</td><td class="num">{{ rupiah($summary['income']['other']) }}</td></tr>
            <tr class="font-semibold"><td>Total pemasukan</td><td class="num">{{ rupiah($summary['income_total']) }}</td></tr>
            <tr class="bg-gray-50 font-semibold"><td colspan="2">PENGELUARAN</td></tr>
            @foreach ($summary['utility_by_type'] as $type => $amount)
                <tr><td class="pl-6">{{ config("kos.utilities.types.$type.label") }} — bangunan</td><td class="num">{{ rupiah($amount) }}</td></tr>
            @endforeach
            @foreach ($summary['expense_by_category'] as $cat => $amount)
                <tr><td class="pl-6">{{ config("kos.expense_categories.$cat", $cat) }}</td><td class="num">{{ rupiah($amount) }}</td></tr>
            @endforeach
            <tr class="font-semibold"><td>Total pengeluaran</td><td class="num">{{ rupiah($summary['expense_total']) }}</td></tr>
            <tr class="font-bold text-base"><td>LABA BERSIH</td><td class="num {{ $summary['profit'] < 0 ? 'text-red-600' : 'text-teal-700' }}">{{ rupiah($summary['profit']) }}</td></tr>
        </table>
        <p class="hint mt-2">Basis kas: pemasukan dihitung dari pembayaran yang diterima; listrik & air dihitung pada periode pemakaian.
            Biaya bersih listrik & air untuk pemilik: <b>{{ rupiah($summary['utility_net_cost']) }}</b>.</p>
    </div>
    <div class="card p-0 overflow-x-auto">
        <div class="card-title px-5 pt-4">Per Bulan</div>
        <table class="table">
            <thead><tr><th>Bulan</th><th class="num">Pemasukan</th><th class="num">Listrik/Air</th><th class="num">Operasional</th><th class="num">Laba</th></tr></thead>
            <tbody>
            @foreach ($monthly as $r)
                <tr><td>{{ $r['label'] }}</td><td class="num">{{ rupiah($r['income'], false) }}</td><td class="num">{{ rupiah($r['utility'], false) }}</td><td class="num">{{ rupiah($r['operational'], false) }}</td><td class="num font-semibold {{ $r['profit'] < 0 ? 'text-red-600' : '' }}">{{ rupiah($r['profit'], false) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr class="font-bold"><td>Total</td><td class="num">{{ rupiah(collect($monthly)->sum('income'), false) }}</td><td class="num">{{ rupiah(collect($monthly)->sum('utility'), false) }}</td><td class="num">{{ rupiah(collect($monthly)->sum('operational'), false) }}</td><td class="num">{{ rupiah(collect($monthly)->sum('profit'), false) }}</td></tr></tfoot>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    const rows = @json($monthly);
    const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
    new Chart(document.getElementById('trend'), {
        data: { labels: rows.map(r => r.label), datasets: [
            { type: 'bar', label: 'Pemasukan', data: rows.map(r => r.income), backgroundColor: '#14b8a6' },
            { type: 'bar', label: 'Listrik & Air', data: rows.map(r => r.utility), backgroundColor: '#facc15', stack: 'e' },
            { type: 'bar', label: 'Operasional', data: rows.map(r => r.operational), backgroundColor: '#f97316', stack: 'e' },
            { type: 'line', label: 'Laba', data: rows.map(r => r.profit), borderColor: '#1e3a8a', tension: .3 },
        ] },
        options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + rp(c.parsed.y) } } },
            scales: { y: { ticks: { callback: v => (v / 1e6).toLocaleString('id-ID') + ' jt' } } } },
    });
    const pie = @json($pie);
    new Chart(document.getElementById('pie'), {
        type: 'doughnut',
        data: { labels: Object.keys(pie), datasets: [{ data: Object.values(pie), backgroundColor: ['#facc15', '#38bdf8', '#f97316', '#a78bfa', '#f472b6', '#34d399', '#94a3b8', '#fb7185', '#60a5fa', '#fbbf24'] }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.label + ': ' + rp(c.parsed) } } } },
    });
</script>
@endpush
