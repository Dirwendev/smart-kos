<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di Vercel semua request lewat proxy; percayai header-nya agar HTTPS dan IP pengunjung benar
        if (getenv('VERCEL')) {
            $middleware->trustProxies(at: '*');
        }
        $middleware->alias([
            'owner' => \App\Http\Middleware\EnsureOwner::class,
            'staff' => \App\Http\Middleware\EnsureStaff::class,
            'nostore' => \App\Http\Middleware\NoStore::class,
            'active' => \App\Http\Middleware\EnsureActive::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
