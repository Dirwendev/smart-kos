@extends('layouts.app')
@section('title', 'Monitor CCTV')

@section('content')
@if (! config('kos.cctv.enabled'))
    <div class="card">Modul CCTV dinonaktifkan (CCTV_ENABLED=false di .env).</div>
@else
<div class="flex flex-wrap justify-between items-center gap-3">
    <div class="text-sm text-gray-600"><span class="live-dot"></span> {{ $cameras->count() }} kamera aktif · snapshot diperbarui tiap {{ config('kos.cctv.snapshot_refresh') }} detik</div>
    <div class="flex gap-2">
        <a href="{{ route('cctv.events') }}" class="btn btn-secondary">🚨 Log kejadian @if ($unack)<span class="badge badge-red">{{ $unack }}</span>@endif</a>
        @if (auth()->user()->isOwner())<a href="{{ route('cameras.index') }}" class="btn btn-secondary">⚙️ Kelola kamera</a>@endif
    </div>
</div>

<div class="grid md:grid-cols-2 2xl:grid-cols-3 gap-4">
    @forelse ($cameras as $camera)
        <div class="card p-3">
            <div class="flex justify-between items-center mb-2">
                <div><div class="font-semibold">{{ $camera->name }}</div><div class="text-xs text-gray-500">{{ $camera->location }}</div></div>
                <span class="badge badge-gray">{{ strtoupper($camera->stream_type) }}</span>
            </div>
            <div class="cam-frame">
                @if ($camera->stream_type === 'hls' && $camera->stream_url)
                    <video class="hls-player" data-src="{{ route('cctv.stream', $camera) }}" muted autoplay playsinline controls></video>
                @elseif ($camera->stream_type === 'mjpeg' && $camera->stream_url)
                    <img src="{{ route('cctv.stream', $camera) }}" alt="{{ $camera->name }}">
                @elseif ($camera->stream_type === 'iframe' && $camera->stream_url)
                    <iframe src="{{ route('cctv.stream', $camera) }}" allow="autoplay; fullscreen"></iframe>
                @elseif ($camera->stream_type === 'snapshot' && $camera->hasSnapshot())
                    <img class="snapshot" data-src="{{ route('cctv.snapshot', $camera) }}" src="{{ route('cctv.snapshot', $camera) }}" alt="{{ $camera->name }}">
                @else
                    <div class="absolute inset-0 flex items-center justify-center text-gray-400 text-sm text-center p-4">Sumber video belum dikonfigurasi.<br>Atur URL di menu Kamera CCTV.</div>
                @endif
                <div class="absolute top-2 left-2 text-xs text-white bg-black/50 rounded px-2 py-0.5"><span class="live-dot"></span> LIVE</div>
            </div>
            @if ($camera->hasSnapshot() && $camera->stream_type !== 'snapshot')
                <a class="text-xs text-teal-700 mt-2 inline-block" target="_blank" href="{{ route('cctv.snapshot', $camera) }}">📸 Ambil snapshot</a>
            @endif
        </div>
    @empty
        <div class="card md:col-span-2">Belum ada kamera aktif. @if (auth()->user()->isOwner())<a class="text-teal-700" href="{{ route('cameras.create') }}">Tambah kamera</a>@endif</div>
    @endforelse
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="card lg:col-span-2 p-0 overflow-x-auto">
        <div class="card-title px-5 pt-4">Kejadian Terbaru</div>
        @include('cctv._events_table', ['events' => $events])
    </div>
    <form method="POST" action="{{ route('cctv.events.store') }}" class="card space-y-3">
        @csrf
        <div class="card-title">Catat Kejadian Manual</div>
        <div><label class="label">Kamera</label><select class="input" name="camera_id"><option value="">— tidak spesifik —</option>@foreach ($cameras as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="label">Jenis</label><select class="input" name="type">@foreach (config('kos.cctv.event_types') as $k => $v)<option value="{{ $k }}" @selected($k === 'manual')>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label">Keterangan</label><input class="input" name="message" required placeholder="mis. Tamu menginap di K-02"></div>
        <button class="btn btn-primary">Simpan</button>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/hls.js@1"></script>
<script>
    document.querySelectorAll('video.hls-player').forEach(v => {
        const src = v.dataset.src;
        if (v.canPlayType('application/vnd.apple.mpegurl')) { v.src = src; }
        else if (window.Hls && Hls.isSupported()) { const h = new Hls({ liveDurationInfinity: true }); h.loadSource(src); h.attachMedia(v); }
    });
    const refresh = {{ max(1, (int) config('kos.cctv.snapshot_refresh', 5)) }} * 1000;
    setInterval(() => document.querySelectorAll('img.snapshot').forEach(img => {
        const next = new Image();
        next.onload = () => img.src = next.src;
        next.src = img.dataset.src + '?t=' + Date.now();
    }), refresh);
</script>
@endpush
