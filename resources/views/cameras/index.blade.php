@extends('layouts.app')
@section('title', 'Kamera CCTV')

@section('content')
<div class="flex justify-between items-center">
    <p class="text-sm text-gray-600">URL & kredensial kamera disimpan terenkripsi di database.</p>
    <a href="{{ route('cameras.create') }}" class="btn btn-primary">+ Tambah Kamera</a>
</div>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>#</th><th>Nama</th><th>Kode webhook</th><th>Lokasi</th><th>Tipe</th><th>Status</th><th>Terakhir online</th><th class="num">Kejadian</th><th></th></tr></thead>
        <tbody>
        @forelse ($cameras as $c)
            <tr>
                <td>{{ $c->sort_order }}</td>
                <td class="font-medium">{{ $c->name }}</td>
                <td><code class="text-xs bg-gray-100 px-1 rounded">{{ $c->code }}</code></td>
                <td>{{ $c->location }}</td>
                <td>{{ strtoupper($c->stream_type) }}</td>
                <td><span class="badge {{ $c->is_active ? 'badge-green' : 'badge-gray' }}">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</span> @if ($c->last_status)<span class="badge {{ $c->last_status === 'online' ? 'badge-blue' : 'badge-red' }}">{{ $c->last_status }}</span>@endif</td>
                <td>{{ $c->last_seen_at?->diffForHumans() ?? '-' }}</td>
                <td class="num">{{ $c->events_count }}</td>
                <td class="text-right"><a class="btn btn-secondary btn-sm" href="{{ route('cameras.edit', $c) }}">Ubah</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-gray-500">Belum ada kamera.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card text-sm space-y-2">
    <div class="card-title">Integrasi Webhook NVR / Deteksi Gerak</div>
    <p>Kirim kejadian dari NVR, Frigate, Home Assistant, atau skrip ke endpoint berikut:</p>
    <pre class="bg-gray-900 text-green-300 rounded p-3 text-xs overflow-x-auto">curl -X POST {{ url('/api/cctv/events') }} \
  -H "X-Kos-Token: &lt;CCTV_WEBHOOK_TOKEN&gt;" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"camera":"pintu-depan","type":"motion","message":"Gerakan terdeteksi"}'</pre>
    <p>Jenis (<code>type</code>) yang diterima: {{ implode(', ', array_keys(config('kos.cctv.event_types'))) }}.
        Token: {!! config('kos.cctv.webhook_token') ? '<span class="badge badge-green">sudah diatur</span>' : '<span class="badge badge-red">belum diatur — isi CCTV_WEBHOOK_TOKEN di .env</span>' !!}</p>
</div>
@endsection
