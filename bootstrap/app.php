<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai proxy Railway agar Laravel membuat URL https (asset CSS/JS tidak diblokir mixed content).
        $middleware->trustProxies(at: '*');
        // append (bukan prepend) agar berjalan setelah TrustProxies; kalau tidak, isSecure() selalu false dan terjadi redirect loop.
        $middleware->append(\App\Http\Middleware\ForceHttps::class);

        // Daftarkan alias middleware role sesuai kesepakatan tim untuk pembatasan akses per role.
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
