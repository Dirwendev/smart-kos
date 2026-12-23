@extends('layouts.app')
@section('title', $camera->exists ? 'Ubah Kamera' : 'Tambah Kamera')

@section('content')
<form method="POST" action="{{ $camera->exists ? route('cameras.update', $camera) : route('cameras.store') }}" class="card max-w-3xl space-y-4">
    @csrf @if ($camera->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Nama kamera</label><input class="input" name="name" value="{{ old('name', $camera->name) }}" required></div>
        <div><label class="label">Kode (untuk webhook)</label><input class="input" name="code" value="{{ old('code', $camera->code) }}" placeholder="otomatis dari nama"><div class="hint">Huruf kecil & tanda minus, mis. <code>pintu-depan</code>.</div></div>
        <div><label class="label">Lokasi</label><input class="input" name="location" value="{{ old('location', $camera->location) }}"></div>
        <div><label class="label">Urutan tampil</label><input class="input" type="number" name="sort_order" value="{{ old('sort_order', $camera->sort_order) }}"></div>
        <div class="sm:col-span-2"><label class="label">Tipe tampilan</label>
            <select class="input" name="stream_type">@foreach (\App\Models\Camera::STREAM_TYPES as $k => $v)<option value="{{ $k }}" @selected(old('stream_type', $camera->stream_type) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label class="label">URL stream (HLS / MJPEG / halaman NVR)</label><input class="input" name="stream_url" value="{{ old('stream_url', $camera->stream_url) }}" placeholder="http://192.168.1.10:1984/api/stream.m3u8?src=pintu_depan">
            <div class="hint">Kamera RTSP? Jalankan <b>go2rtc</b> atau <b>MediaMTX</b> untuk mengubah RTSP menjadi HLS, lalu isi URL .m3u8 di sini. Lihat README.<br><b class="text-red-700">URL ini terlihat oleh pengguna yang login — jangan sertakan username/password di URL.</b> Simpan login RTSP di go2rtc/MediaMTX.</div></div>
        <div class="sm:col-span-2"><label class="label">URL snapshot JPEG</label><input class="input" name="snapshot_url" value="{{ old('snapshot_url', $camera->snapshot_url) }}" placeholder="http://192.168.1.64/ISAPI/Streaming/channels/101/picture">
            <div class="hint">Diambil oleh server (proxy) sehingga IP & password kamera tidak terlihat di browser.</div></div>
        <div><label class="label">Username kamera</label><input class="input" name="username" value="{{ old('username', $camera->username) }}" autocomplete="off"></div>
        <div><label class="label">Password kamera</label><input class="input" type="password" name="password" autocomplete="new-password" placeholder="{{ $camera->exists && $camera->password ? '•••••• (kosongkan jika tidak diubah)' : '' }}"></div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $camera->is_active))> Aktif (tampil di monitor)</label>
    <div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="insecure_tls" value="1" @checked(old('insecure_tls', $camera->insecure_tls))> Percayai sertifikat HTTPS kamera ini (self-signed)</label>
        <div class="hint">Aktifkan hanya jika snapshot gagal karena sertifikat HTTPS bawaan kamera. Berlaku <b>hanya</b> untuk alamat jaringan lokal (192.168.x.x, 10.x.x.x, .local); alamat internet publik tetap selalu diverifikasi.</div>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('cameras.index') }}" class="btn btn-secondary">Batal</a></div>
</form>
@if ($camera->exists)
    <div class="mt-4">@include('partials.delete', ['action' => route('cameras.destroy', $camera), 'label' => 'Hapus kamera'])</div>
@endif
@endsection
