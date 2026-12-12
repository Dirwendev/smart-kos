@extends('layouts.app')
@section('title', 'Tagihan '.$invoice->number)

@section('content')
<div class="flex flex-wrap gap-2">
    <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-secondary">🖨️ Cetak / PDF</a>
    @if ($invoice->tenant->whatsapp_number && $invoice->balance > 0)
        @php
            $msg = "Halo {$invoice->tenant->name}, tagihan kos ".kos('name')." kamar {$invoice->room->code} periode ".period_label($invoice->period)
                .' sebesar '.rupiah($invoice->balance).' jatuh tempo '.$invoice->due_date->format('d/m/Y').'. Terima kasih 🙏';
        @endphp
        <a target="_blank" class="btn btn-secondary" href="https://wa.me/{{ $invoice->tenant->whatsapp_number }}?text={{ rawurlencode($msg) }}">💬 Kirim pengingat WA</a>
    @endif
    @if ($invoice->status !== 'void' && $invoice->payments->isEmpty())
        <form method="POST" action="{{ route('invoices.void', $invoice) }}" onsubmit="return confirm('Batalkan tagihan ini?')">@csrf<button class="btn btn-warning">Batalkan tagihan</button></form>
        @include('partials.delete', ['action' => route('invoices.destroy', $invoice), 'label' => 'Hapus tagihan'])
    @endif
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="card lg:col-span-2">
        <div class="card-title">{{ $invoice->number }} <span>@include('partials.invoice-badge')</span></div>
        <div class="grid sm:grid-cols-3 gap-4 text-sm mb-4">
            <div><div class="text-gray-500">Penghuni</div><a class="text-teal-700 font-medium" href="{{ route('tenants.show', $invoice->tenant) }}">{{ $invoice->tenant->name }}</a></div>
            <div><div class="text-gray-500">Kamar</div>{{ $invoice->room->code }} — {{ $invoice->room->name }}</div>
            <div><div class="text-gray-500">Periode / Jatuh tempo</div>{{ period_label($invoice->period) }} / {{ $invoice->due_date->format('d/m/Y') }}</div>
        </div>

        <form method="POST" action="{{ route('invoices.update', $invoice) }}">
            @csrf @method('PUT')
            <table class="table">
                <tr><td>Sewa kamar</td><td class="w-52"><input class="input num" type="number" name="rent_amount" value="{{ $invoice->rent_amount }}"></td></tr>
                <tr><td>Bagian listrik & air bangunan <div class="hint">Mode: {{ kos('utilities.allocation') === 'split_equal' ? 'dibagi rata (otomatis)' : 'ditanggung pemilik' }}</div></td><td><input class="input num" type="number" name="utility_amount" value="{{ $invoice->utility_amount }}"></td></tr>
                <tr><td>Denda keterlambatan</td><td><input class="input num" type="number" name="late_fee" value="{{ $invoice->late_fee }}"></td></tr>
                <tr><td>Biaya lain <input class="input mt-1" name="other_description" value="{{ $invoice->other_description }}" placeholder="Keterangan (mis. laundry, parkir mobil)"></td><td><input class="input num" type="number" name="other_amount" value="{{ $invoice->other_amount }}"></td></tr>
                <tr><td>Diskon</td><td><input class="input num" type="number" name="discount" value="{{ $invoice->discount }}"></td></tr>
                <tr class="font-semibold text-base"><td>Total</td><td class="num">{{ rupiah($invoice->total) }}</td></tr>
                <tr><td>Sudah dibayar</td><td class="num">{{ rupiah($invoice->paid_amount) }}</td></tr>
                <tr class="font-semibold"><td>Sisa tagihan</td><td class="num {{ $invoice->balance ? 'text-red-600' : 'text-green-700' }}">{{ rupiah($invoice->balance) }}</td></tr>
            </table>
            <div class="grid sm:grid-cols-2 gap-4 mt-3">
                <div><label class="label">Jatuh tempo</label><input class="input" type="date" name="due_date" value="{{ $invoice->due_date->toDateString() }}"></div>
                <div><label class="label">Catatan</label><input class="input" name="notes" value="{{ $invoice->notes }}"></div>
            </div>
            @if ($invoice->status !== 'void')<button class="btn btn-secondary mt-3">Simpan perubahan tagihan</button>@endif
        </form>
    </div>

    <div class="space-y-6">
        @if (in_array($invoice->status, ['unpaid', 'partial']))
        <form method="POST" action="{{ route('payments.store', $invoice) }}" class="card space-y-3">
            @csrf
            <div class="card-title">Catat Pembayaran</div>
            <div><label class="label">Tanggal bayar</label><input class="input" type="date" name="paid_at" value="{{ now()->toDateString() }}" required></div>
            <div><label class="label">Nominal (Rp)</label><input class="input" type="number" name="amount" value="{{ $invoice->balance }}" max="{{ $invoice->balance }}" required></div>
            <div><label class="label">Metode</label>
                <select class="input" name="method">@foreach (config('kos.payment_methods') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label class="label">No. referensi</label><input class="input" name="reference" placeholder="opsional"></div>
            <button class="btn btn-primary w-full justify-center">Simpan Pembayaran</button>
        </form>
        @endif

        <div class="card">
            <div class="card-title">Riwayat Pembayaran</div>
            <ul class="divide-y text-sm">
                @forelse ($invoice->payments as $payment)
                    <li class="py-2 flex justify-between items-center gap-2">
                        <div>
                            <div class="font-medium">{{ rupiah($payment->amount) }}</div>
                            <div class="text-xs text-gray-500">{{ $payment->paid_at->format('d/m/Y') }} · {{ config("kos.payment_methods.{$payment->method}") }} {{ $payment->reference ? '· '.$payment->reference : '' }} · {{ $payment->receiver?->name }}</div>
                        </div>
                        @include('partials.delete', ['action' => route('payments.destroy', $payment), 'label' => '✕', 'confirm' => 'Hapus pembayaran ini?'])
                    </li>
                @empty
                    <li class="py-2 text-gray-500">Belum ada pembayaran.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
