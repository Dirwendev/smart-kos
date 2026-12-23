<?php

use App\Services\CctvService;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Perintah Smart Kos. Jalankan scheduler dengan:
|   php artisan schedule:work            (development)
|   * * * * * php artisan schedule:run   (cron di server)
*/

Artisan::command('kos:generate-invoices {period? : Periode YYYY-MM, default bulan ini}', function (InvoiceService $service) {
    $period = $this->argument('period') ?: now()->format('Y-m');
    $result = $service->generateForPeriod($period);
    $this->info("Tagihan {$period}: {$result['created']} dibuat, {$result['skipped']} sudah ada.");
})->purpose('Buat tagihan bulanan untuk semua kamar terisi (idempoten)');

Artisan::command('kos:apply-late-fees', function (InvoiceService $service) {
    $count = $service->applyLateFees();
    $this->info("Denda dikenakan pada {$count} tagihan.");
})->purpose('Kenakan denda pada tagihan yang melewati jatuh tempo + toleransi');

Artisan::command('kos:sync-utilities {period : Periode invoice YYYY-MM}', function (InvoiceService $service) {
    $service->syncUtilityCharges($this->argument('period'));
    $this->info('Pembagian listrik & air diperbarui untuk tagihan '.$this->argument('period').' (jika mode split_equal).');
})->purpose('Hitung ulang pembagian listrik & air bangunan ke tagihan kamar');

Artisan::command('kos:cctv-check', function (CctvService $cctv) {
    foreach ($cctv->healthCheck() as $code => $status) {
        $this->line("{$code}: {$status}");
    }
})->purpose('Cek status online/offline kamera CCTV');

Artisan::command('kos:purge-unverified {days=7 : Umur minimal pendaftaran (hari)}', function () {
    if (! \App\Models\User::verificationRequired()) {
        $this->info('Verifikasi email tidak diwajibkan, tidak ada yang dihapus.');

        return;
    }
    $users = \App\Models\User::where('role', 'tenant')->whereNull('email_verified_at')
        ->where('created_at', '<', now()->subDays((int) $this->argument('days')))->get();
    $removed = 0;
    foreach ($users as $user) {
        if ($user->tenant && $user->tenant->leases()->exists()) {
            continue; // pernah menyewa: jangan dihapus
        }
        $user->tenant?->delete();
        $user->delete();
        $removed++;
    }
    $this->info("{$removed} pendaftaran yang tidak diverifikasi dihapus.");
})->purpose('Hapus akun penyewa yang tidak memverifikasi email dalam beberapa hari');

Artisan::command('kos:backup', function (\App\Services\BackupService $backups) {
    $this->info('Backup dibuat: '.$backups->create());
})->purpose('Buat backup database (disimpan di storage/app/private/backups)');

Artisan::command('kos:send-reminders', function (\App\Services\ReminderService $reminders) {
    $result = $reminders->run();
    $this->info("Pengingat: {$result['emailed']} email terkirim, {$result['no_email']} tanpa email, dari {$result['total']} tagihan yang perlu diingatkan.");
})->purpose('Kirim pengingat tagihan (email + ringkasan Telegram) untuk tagihan mendekati/lewat jatuh tempo');

Schedule::command('kos:send-reminders')->dailyAt(config('kos.reminders.time', '08:00'))
    ->when(fn () => (bool) config('kos.reminders.enabled'));
Schedule::command('kos:backup')->dailyAt('02:00');
Schedule::command('kos:purge-unverified')->dailyAt('03:00');
Schedule::command('kos:generate-invoices')->monthlyOn((int) config('kos.billing.generate_on_day', 1), '06:00');
Schedule::command('kos:apply-late-fees')->dailyAt('07:00');
Schedule::command('kos:cctv-check')->everyFiveMinutes()->when(fn () => config('kos.cctv.enabled') && config('kos.cctv.health_check'));
