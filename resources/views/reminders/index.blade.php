@extends('layouts.app')
@section('title', 'Pengingat Tagihan')

@section('content')
<div class="flex flex-wrap items-center gap-3">
    <form method="POST" action="{{ route('reminders.send') }}" data-confirm="Kirim email pengingat ke semua penghuni yang sudah waktunya diingatkan?">
        @csrf
        <button class="btn btn-primary">📧 Kirim pengingat email sekarang</button>
    </form>
    <p class="hint">
        @if (config('kos.reminders.enabled'))
            Otomatis tiap hari pukul {{ config('kos.reminders.time') }}: mulai {{ config('kos.reminders.before_days') }} hari sebelum jatuh tempo, diulang tiap {{ config('kos.reminders.repeat_days') }} hari, maksimal {{ config('kos.reminders.max_count') }} kali per tagihan.
        @else
            Pengingat otomatis dimatikan (<code>KOS_REMINDERS=false</code>). Tombol di samping tetap bisa dipakai manual.
        @endif
    </p>
</div>

<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Jatuh tempo</th><th class="text-right">Sisa</th><th>Pengingat terakhir</th><th></th></tr></thead>
        <tbody>
        @forelse ($invoices as $invoice)
            @php
                $days = $reminders->daysToDue($invoice);
                $email = $reminders->email($invoice);
            @endphp
            <tr>
                <td><a class="text-teal-700 font-medium" href="{{ route('tenants.show', $invoice->tenant) }}">{{ $invoice->tenant->name }}</a>
                    <div class="text-xs text-gray-400">{{ $email ?? 'tanpa email' }}</div></td>
                <td>{{ $invoice->room->code }}</td>
                <td><a class="text-teal-700" href="{{ route('invoices.show', $invoice) }}">{{ period_label($invoice->period) }}</a></td>
                <td class="whitespace-nowrap">{{ $invoice->due_date->format('d/m/Y') }}
                    @if ($days < 0)<span class="badge badge-red">terlambat {{ abs($days) }} hari</span>
                    @elseif ($days === 0)<span class="badge badge-yellow">hari ini</span>
                    @else<span class="badge badge-blue">{{ $days }} hari lagi</span>@endif
                </td>
                <td class="text-right num">{{ rupiah($invoice->balance) }}</td>
                <td class="text-sm text-gray-600">
                    @if ($invoice->last_reminded_at)
                        {{ $invoice->last_reminded_at->format('d/m/Y') }} ({{ $invoice->reminder_count }}×)
                    @else
                        belum pernah
                    @endif
                </td>
                <td class="text-right">
                    @if ($invoice->tenant->whatsapp_number)
                        <a target="_blank" rel="noopener" class="btn btn-secondary btn-sm"
                           href="https://wa.me/{{ $invoice->tenant->whatsapp_number }}?text={{ rawurlencode($reminders->whatsappText($invoice)) }}">💬 WhatsApp</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-gray-500">Tidak ada tagihan yang mendekati atau melewati jatuh tempo. 🎉</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="hint">Email dikirim ke email penghuni (atau email akun login). Jika kosong, kirim lewat tombol WhatsApp: pesan sudah terisi otomatis. Ringkasan harian juga dikirim ke Telegram pemilik bila Telegram diaktifkan.</p>
@endsection
