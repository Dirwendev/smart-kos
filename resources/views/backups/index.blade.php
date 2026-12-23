@extends('layouts.app')
@section('title', 'Backup Data')

@section('content')
<div class="flex justify-end">
    <form method="POST" action="{{ route('backups.store') }}">@csrf <button class="btn btn-primary">💾 Buat backup sekarang</button></form>
</div>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>File</th><th>Dibuat</th><th class="num">Ukuran</th><th></th></tr></thead>
        <tbody>
        @forelse ($backups as $b)
            <tr>
                <td class="font-medium">{{ $b['name'] }}</td>
                <td>{{ $b['modified']->format('d/m/Y H:i') }}</td>
                <td class="num">{{ number_format($b['size'] / 1024, 0, ',', '.') }} KB</td>
                <td class="text-right"><a class="btn btn-secondary btn-sm" href="{{ route('backups.download', $b['name']) }}">Unduh</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-gray-500">Belum ada backup.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="card text-sm space-y-2">
    <p>Backup otomatis dibuat setiap hari pukul 02.00 (perlu scheduler berjalan) dan disimpan {{ $keep }} file terbaru.</p>
    <p class="text-red-700"><strong>Penting:</strong> backup ini tersimpan di server yang sama. Unduh dan simpan salinannya di tempat lain secara rutin (flashdisk / Google Drive). File berisi data pribadi penghuni, jadi simpan dengan aman.</p>
    <p><strong>Memulihkan data:</strong> hentikan aplikasi, ganti file <code>database/database.sqlite</code> dengan file backup berekstensi <code>.sqlite</code> (ubah namanya), lalu jalankan aplikasi lagi. Untuk file <code>.sql</code> (MySQL), impor lewat phpMyAdmin. Simpan juga <code>APP_KEY</code> di <code>.env</code>, karena data kamera CCTV terenkripsi dengannya.</p>
</div>
@endsection
