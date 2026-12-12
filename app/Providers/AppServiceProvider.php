<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Kompatibel dengan MySQL < 5.7.7 / MariaDB < 10.2 (mis. XAMPP lama) yang
        // membatasi panjang index 767 byte: 191 karakter x 4 byte (utf8mb4) = 764.
        Schema::defaultStringLength(191);
    }
}
