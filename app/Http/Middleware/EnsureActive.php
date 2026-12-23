<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActive
{
    /**
     * Dicek di setiap request (bukan hanya saat login):
     * - akun yang dinonaktifkan langsung dikeluarkan dari sesi yang sedang berjalan
     * - akun yang wajib ganti password diarahkan ke halaman ganti password
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi pemilik kos.']);
        }

        if ($user?->must_change_password && ! $request->routeIs('account.password.*', 'logout')) {
            return redirect()->route('account.password.edit');
        }

        if ($user?->needsEmailVerification() && ! $request->routeIs('verification.*', 'logout')) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
