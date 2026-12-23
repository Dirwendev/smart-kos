<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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

        // Situs yang dipasang di https:// selalu membuat tautan (reset password, verifikasi) ber-https
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Pendaftaran: 5 per menit dan 20 per hari untuk setiap alamat IP
        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(5)->by('menit|'.$request->ip()),
            Limit::perDay(20)->by('hari|'.$request->ip()),
        ]);

        VerifyEmail::toMailUsing(fn ($notifiable, string $url) => (new MailMessage)
            ->subject('Verifikasi email '.kos('name'))
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Klik tombol di bawah untuk memverifikasi email dan mengaktifkan akun Anda.')
            ->action('Verifikasi email', $url)
            ->line('Jika Anda tidak merasa mendaftar, abaikan email ini.'));

        // Email atur ulang password berbahasa Indonesia
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Atur ulang password '.kos('name'))
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun Anda.')
                ->action('Atur ulang password', $url)
                ->line("Tautan ini berlaku {$minutes} menit. Jika bukan Anda yang meminta, abaikan email ini.");
        });
    }
}
