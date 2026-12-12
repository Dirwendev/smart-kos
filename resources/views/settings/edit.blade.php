@extends('layouts.app')
@section('title', 'Pengaturan Kos')

@section('content')
<form method="POST" action="{{ route('settings.update') }}" class="space-y-6 max-w-4xl">
    @csrf @method('PUT')
    <div class="card space-y-4">
        <div class="card-title">Identitas Kos</div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="label">Nama kos</label><input class="input" name="name" value="{{ old('name', kos('name')) }}" required></div>
            <div><label class="label">Nama pemilik</label><input class="input" name="owner_name" value="{{ old('owner_name', kos('owner_name')) }}"></div>
            <div><label class="label">Alamat</label><input class="input" name="address" value="{{ old('address', kos('address')) }}"></div>
            <div><label class="label">Telepon</label><input class="input" name="phone" value="{{ old('phone', kos('phone')) }}"></div>
        </div>
    </div>
    <div class="card space-y-4">
        <div class="card-title">Tagihan & Denda</div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="label">Harga sewa default (Rp)</label><input class="input" type="number" name="default_rent" value="{{ old('default_rent', kos('default_rent')) }}"></div>
            <div><label class="label">Deposit default (Rp)</label><input class="input" type="number" name="default_deposit" value="{{ old('default_deposit', kos('default_deposit')) }}"></div>
            <div><label class="label">Tanggal jatuh tempo (1–28)</label><input class="input" type="number" name="due_day" min="1" max="28" value="{{ old('due_day', kos('billing.due_day')) }}"></div>
            <div><label class="label">Toleransi keterlambatan (hari)</label><input class="input" type="number" name="grace_days" value="{{ old('grace_days', kos('billing.grace_days')) }}"></div>
            <div><label class="label">Denda keterlambatan (Rp)</label><input class="input" type="number" name="late_fee" value="{{ old('late_fee', kos('billing.late_fee')) }}"><div class="hint">0 = tanpa denda</div></div>
        </div>
    </div>
    <div class="card space-y-4">
        <div class="card-title">Listrik & Air (satu meter untuk seluruh bangunan)</div>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="border rounded-lg p-3 flex gap-3 cursor-pointer">
                <input type="radio" name="allocation" value="included" @checked(old('allocation', kos('utilities.allocation')) === 'included')>
                <span><b>Ditanggung pemilik</b><br><span class="hint">Harga sewa sudah termasuk listrik & air. Tagihan PLN/PDAM hanya dicatat sebagai pengeluaran.</span></span>
            </label>
            <label class="border rounded-lg p-3 flex gap-3 cursor-pointer">
                <input type="radio" name="allocation" value="split_equal" @checked(old('allocation', kos('utilities.allocation')) === 'split_equal')>
                <span><b>Dibagi rata ke penghuni</b><br><span class="hint">Total tagihan dibagi rata ke kamar yang terisi lalu ditambahkan ke tagihan bulanan penghuni.</span></span>
            </label>
            <div><label class="label">Dibebankan ke tagihan … bulan setelah pemakaian</label>
                <select class="input" name="charge_lag_months">@for ($i = 0; $i <= 3; $i++)<option value="{{ $i }}" @selected(old('charge_lag_months', kos('utilities.charge_lag_months')) == $i)>{{ $i }} bulan</option>@endfor</select>
                <div class="hint">Default 1: pemakaian Januari ditagihkan pada tagihan Februari.</div></div>
        </div>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan Pengaturan</button></div>
</form>
<form method="POST" action="{{ route('settings.reset') }}" onsubmit="return confirm('Kembalikan semua pengaturan ke nilai .env?')">@csrf<button class="btn btn-secondary btn-sm">Reset ke nilai .env</button></form>

<div class="card max-w-4xl text-sm">
    <div class="card-title">Konfigurasi Programmer (.env / config/kos.php)</div>
    <table class="table">
        <tr><td>Jumlah kamar awal (seeder) / maksimum</td><td><code>KOS_ROOM_COUNT</code> = {{ config('kos.room_count') }}, <code>KOS_MAX_ROOMS</code> = {{ config('kos.max_rooms') }}</td></tr>
        <tr><td>Generate tagihan otomatis</td><td>tanggal <code>KOS_GENERATE_DAY</code> = {{ config('kos.billing.generate_on_day') }}</td></tr>
        <tr><td>CCTV</td><td><code>CCTV_ENABLED</code> = {{ config('kos.cctv.enabled') ? 'true' : 'false' }}, health check = {{ config('kos.cctv.health_check') ? 'aktif' : 'nonaktif' }}, token webhook {{ config('kos.cctv.webhook_token') ? 'diatur' : 'BELUM diatur' }}</td></tr>
        <tr><td>Notifikasi Telegram</td><td>{{ app(\App\Services\TelegramNotifier::class)->enabled() ? 'aktif' : 'nonaktif (isi TELEGRAM_BOT_TOKEN & TELEGRAM_CHAT_ID)' }}</td></tr>
        <tr><td>Database</td><td>{{ config('database.default') }}</td></tr>
    </table>
</div>
@endsection
