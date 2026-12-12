<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->number }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="{{ asset('css/smartkos.css') }}">
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-2xl mx-auto bg-white p-8 rounded-lg shadow print:shadow-none">
    <div class="flex justify-between items-start border-b pb-4">
        <div>
            <div class="text-2xl font-bold">{{ kos('name') }}</div>
            <div class="text-sm text-gray-600">{{ kos('address') }}<br>{{ kos('phone') }}</div>
        </div>
        <div class="text-right">
            <div class="text-xl font-semibold">{{ $invoice->status === 'paid' ? 'KWITANSI' : 'TAGIHAN' }}</div>
            <div class="text-sm">{{ $invoice->number }}</div>
            <div class="mt-1">@include('partials.invoice-badge')</div>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-4 text-sm py-4">
        <div><div class="text-gray-500">Kepada</div><div class="font-semibold">{{ $invoice->tenant->name }}</div><div>Kamar {{ $invoice->room->code }} — {{ $invoice->room->name }}</div></div>
        <div class="text-right"><div class="text-gray-500">Periode</div><div class="font-semibold">{{ period_label($invoice->period) }}</div><div>Jatuh tempo: {{ $invoice->due_date->format('d/m/Y') }}</div></div>
    </div>
    <table class="table">
        <tr><td>Sewa kamar</td><td class="num">{{ rupiah($invoice->rent_amount) }}</td></tr>
        @if ($invoice->utility_amount)<tr><td>Bagian listrik & air</td><td class="num">{{ rupiah($invoice->utility_amount) }}</td></tr>@endif
        @if ($invoice->late_fee)<tr><td>Denda keterlambatan</td><td class="num">{{ rupiah($invoice->late_fee) }}</td></tr>@endif
        @if ($invoice->other_amount)<tr><td>{{ $invoice->other_description ?: 'Biaya lain' }}</td><td class="num">{{ rupiah($invoice->other_amount) }}</td></tr>@endif
        @if ($invoice->discount)<tr><td>Diskon</td><td class="num">−{{ rupiah($invoice->discount) }}</td></tr>@endif
        <tr class="font-bold"><td>Total</td><td class="num">{{ rupiah($invoice->total) }}</td></tr>
        @foreach ($invoice->payments as $p)
            <tr class="text-gray-600"><td>Dibayar {{ $p->paid_at->format('d/m/Y') }} ({{ config("kos.payment_methods.{$p->method}") }})</td><td class="num">−{{ rupiah($p->amount) }}</td></tr>
        @endforeach
        <tr class="font-bold"><td>Sisa</td><td class="num">{{ rupiah($invoice->balance) }}</td></tr>
    </table>
    <div class="flex justify-between mt-10 text-sm">
        <div class="text-gray-500">Dicetak {{ now()->format('d/m/Y H:i') }}</div>
        <div class="text-center">Hormat kami,<br><br><br><b>{{ kos('owner_name') }}</b></div>
    </div>
    <div class="no-print text-center mt-6"><button onclick="window.print()" class="btn btn-primary">Cetak</button></div>
</div>
</body>
</html>
