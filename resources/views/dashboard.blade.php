@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card">
        <div class="stat-label">Laba Bersih {{ period_label($period) }}</div>
        <div class="stat-value {{ $month['profit'] < 0 ? 'text-red-600' : 'text-teal-700' }}">{{ rupiah($month['profit']) }}</div>
        <div class="hint">Pemasukan {{ rupiah($month['income_total']) }} · Pengeluaran {{ rupiah($month['expense_total']) }}</div>
    </div>
    <div class="card">
        <div class="stat-label">Laba Tahun {{ now()->year }} (s/d bulan ini)</div>
        <div class="stat-value {{ $year['profit'] < 0 ? 'text-red-600' : '' }}">{{ rupiah($year['profit']) }}</div>
        <div class="hint">Margin {{ $year['margin'] }}%</div>
    </div>
    <div class="card">
        <div class="stat-label">Okupansi Kamar</div>
        <div class="stat-value">{{ $occupancy['occupied'] }}/{{ $occupancy['total'] }} <span class="text-base text-gray-500">({{ $occupancy['rate'] }}%)</span></div>
        <div class="w-full bg-gray-200 rounded-full h-2 mt-2"><div class="bg-teal-600 h-2 rounded-full" style="width: {{ $occupancy['rate'] }}%"></div></div>
    </div>
    <div class="card">
        <div class="stat-label">Tunggakan</div>
        <div class="stat-value {{ $outstanding['amount'] > 0 ? 'text-red-600' : '' }}">{{ rupiah($outstanding['amount']) }}</div>
        <div class="hint">{{ $outstanding['count'] }} tagihan belum lunas · {{ $outstanding['overdue_count'] }} lewat jatuh tempo</div>
    </div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2">
        <div class="card-title">Pemasukan, Pengeluaran & Laba — 12 Bulan Terakhir <a href="{{ route('reports.index') }}" class="text-sm text-teal-700 font-normal">Laporan lengkap →</a></div>
        <div class="h-72"><canvas id="profitChart"></canvas></div>
    </div>
    <div class="card">
        <div class="card-title">Rincian Bulan Ini</div>
        <table class="table">
            <tr><td>Sewa kamar</td><td class="num">{{ rupiah($month['income']['rent']) }}</td></tr>
            <tr><td>Penggantian listrik & air</td><td class="num">{{ rupiah($month['income']['utility']) }}</td></tr>
            <tr><td>Denda</td><td class="num">{{ rupiah($month['income']['late_fee'] + $month['income']['other']) }}</td></tr>
            <tr class="font-semibold"><td>Total pemasukan</td><td class="num text-teal-700">{{ rupiah($month['income_total']) }}</td></tr>
            @foreach ($month['utility_by_type'] as $type => $amount)
                <tr><td>{{ config("kos.utilities.types.$type.label") }} (bangunan)</td><td class="num">−{{ rupiah($amount) }}</td></tr>
            @endforeach
            <tr><td>Operasional</td><td class="num">−{{ rupiah($month['operational_total']) }}</td></tr>
            <tr class="font-semibold"><td>Laba bersih</td><td class="num {{ $month['profit'] < 0 ? 'text-red-600' : 'text-teal-700' }}">{{ rupiah($month['profit']) }}</td></tr>
        </table>
        <p class="hint mt-2">Mode listrik & air: <b>{{ kos('utilities.allocation') === 'split_equal' ? 'dibagi rata ke penghuni' : 'ditanggung pemilik' }}</b>. Tagihan listrik/air dihitung pada bulan pemakaiannya.</p>
    </div>
</div>

<div class="grid xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2">
        <div class="card-title">Status Kamar <a href="{{ route('leases.create') }}" class="btn btn-primary btn-sm">+ Check-in</a></div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
            @foreach ($rooms as $room)
                <a href="{{ route('rooms.show', $room) }}" class="block rounded-lg border p-3 hover:shadow {{ $room->status === 'terisi' ? 'border-blue-200 bg-blue-50' : ($room->status === 'perbaikan' ? 'border-yellow-200 bg-yellow-50' : 'border-green-200 bg-green-50') }}">
                    <div class="flex justify-between items-center"><span class="font-bold">{{ $room->code }}</span>@include('partials.room-badge')</div>
                    <div class="text-sm mt-2 truncate">{{ $room->activeLease?->tenant?->name ?? '— kosong —' }}</div>
                    <div class="text-xs text-gray-500">{{ rupiah($room->activeLease?->monthly_rent ?? $room->monthly_rent) }}/bln</div>
                </a>
            @endforeach
        </div>
    </div>
    <div class="card">
        <div class="card-title">Keamanan CCTV <a href="{{ route('cctv.index') }}" class="text-sm text-teal-700 font-normal">Monitor →</a></div>
        @if ($unackEvents)<div class="mb-2"><span class="badge badge-red">{{ $unackEvents }} kejadian belum ditinjau</span></div>@endif
        <ul class="divide-y text-sm">
            @forelse ($events as $event)
                <li class="py-2 flex gap-2">
                    <span>{{ $event->acknowledged_at ? '⚪' : '🔴' }}</span>
                    <div class="min-w-0">
                        <div class="font-medium truncate">{{ $event->type_label }} — {{ $event->camera?->name ?? 'Tanpa kamera' }}</div>
                        <div class="text-xs text-gray-500">{{ $event->occurred_at->diffForHumans() }} · {{ $event->message }}</div>
                    </div>
                </li>
            @empty
                <li class="py-2 text-gray-500">Belum ada kejadian.</li>
            @endforelse
        </ul>
    </div>
</div>

<div class="grid xl:grid-cols-2 gap-6">
    <div class="card">
        <div class="card-title">Tagihan Lewat Jatuh Tempo <a href="{{ route('invoices.index', ['status' => 'overdue']) }}" class="text-sm text-teal-700 font-normal">Semua →</a></div>
        <table class="table">
            <thead><tr><th>Penghuni</th><th>Periode</th><th>Jatuh tempo</th><th class="num">Sisa</th><th></th></tr></thead>
            <tbody>
            @forelse ($overdueInvoices as $inv)
                <tr>
                    <td>{{ $inv->tenant->name }} <span class="text-xs text-gray-500">({{ $inv->room->code }})</span></td>
                    <td>{{ period_label($inv->period) }}</td>
                    <td>{{ $inv->due_date->format('d/m/Y') }}</td>
                    <td class="num text-red-600">{{ rupiah($inv->balance) }}</td>
                    <td><a class="btn btn-secondary btn-sm" href="{{ route('invoices.show', $inv) }}">Buka</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-gray-500">Tidak ada tunggakan 🎉</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card">
        <div class="card-title">Kontrak Berakhir ≤ 30 Hari</div>
        <table class="table">
            <thead><tr><th>Penghuni</th><th>Kamar</th><th>Berakhir</th></tr></thead>
            <tbody>
            @forelse ($endingLeases as $lease)
                <tr><td>{{ $lease->tenant->name }}</td><td>{{ $lease->room->code }}</td><td>{{ $lease->end_date->format('d/m/Y') }} <span class="text-xs text-gray-500">({{ $lease->end_date->diffForHumans() }})</span></td></tr>
            @empty
                <tr><td colspan="3" class="text-gray-500">Tidak ada kontrak yang segera berakhir.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    const rows = @json($chart);
    const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
    new Chart(document.getElementById('profitChart'), {
        data: {
            labels: rows.map(r => r.label),
            datasets: [
                { type: 'bar', label: 'Pemasukan', data: rows.map(r => r.income), backgroundColor: '#14b8a6', borderRadius: 4 },
                { type: 'bar', label: 'Pengeluaran', data: rows.map(r => r.expense), backgroundColor: '#f97316', borderRadius: 4 },
                { type: 'line', label: 'Laba bersih', data: rows.map(r => r.profit), borderColor: '#1e3a8a', backgroundColor: '#1e3a8a', tension: .3 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: { y: { ticks: { callback: v => (v / 1e6).toLocaleString('id-ID') + ' jt' } } },
            plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + rp(c.parsed.y) } } },
        },
    });
</script>
@endpush
