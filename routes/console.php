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

Schedule::command('kos:generate-invoices')->monthlyOn((int) config('kos.billing.generate_on_day', 1), '06:00');
Schedule::command('kos:apply-late-fees')->dailyAt('07:00');
Schedule::command('kos:cctv-check')->everyFiveMinutes()->when(fn () => config('kos.cctv.enabled') && config('kos.cctv.health_check'));
