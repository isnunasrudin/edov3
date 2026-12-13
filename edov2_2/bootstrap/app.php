<?php

use App\Http\Middleware\EnsureDashboardMode;
use App\Http\Middleware\EnsureOrganizationalContext;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Env;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Keduanya butuh sesi, jadi harus berjalan di grup `web` (setelah
        // StartSession), bukan pada stack global.
        $middleware->web(append: [
            EnsureOrganizationalContext::class,
            EnsureDashboardMode::class,
            HandleInertiaRequests::class,
        ]);

        // Di balik cloudflared, request datang sebagai http dari 127.0.0.1 dengan
        // X-Forwarded-Proto: https. Hanya percayai proxy di local.
        if (Env::get('APP_ENV', 'production') === 'local') {
            $middleware->trustProxies(at: '*');
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
