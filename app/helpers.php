<?php

use App\Support\KosSettings;
use Carbon\Carbon;

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $amount, bool $withPrefix = true): string
    {
        $formatted = number_format((int) round($amount ?? 0), 0, ',', '.');

        return $withPrefix ? 'Rp '.$formatted : $formatted;
    }
}

if (! function_exists('kos')) {
    /** Ambil pengaturan kos (database > config/kos.php). */
    function kos(string $key, mixed $default = null): mixed
    {
        return app(KosSettings::class)->get($key, $default);
    }
}

if (! function_exists('period_label')) {
    /** 2026-01 => "Januari 2026" */
    function period_label(?string $period): string
    {
        if (! $period) {
            return '-';
        }

        return Carbon::createFromFormat('Y-m-d', $period.'-01')->locale('id')->translatedFormat('F Y');
    }
}
