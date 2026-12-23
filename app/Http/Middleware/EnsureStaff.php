<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaff
{
    /** Hanya pemilik dan admin. Peran lain (penyewa) ditolak. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isStaff()) {
            return $next($request);
        }

        if ($user?->isTenant() && $request->routeIs('dashboard')) {
            return redirect()->route('portal');
        }

        abort(403, 'Halaman ini khusus pengelola kos.');
    }
}
