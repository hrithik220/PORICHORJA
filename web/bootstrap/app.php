<?php

use App\Console\Commands\ShowDeviceKey;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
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
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind Render / Nginx the client IP arrives in a forwarded header.
        // Trusting the proxy chain keeps Request::ip() — and therefore the
        // audit log — pointing at the real client.
        //
        // env() is used rather than config() because this callback runs
        // while the application is being configured, before the config
        // repository is bound.
        $trustedProxies = env('TRUSTED_PROXIES');

        if (! empty($trustedProxies)) {
            $middleware->trustProxies(
                $trustedProxies === '*'
                    ? '*'
                    : array_map('trim', explode(',', (string) $trustedProxies)),
            );
        }

        $middleware->web(append: [
            HandleInertiaRequests::class,
            SetLocale::class,
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withCommands([
        ShowDeviceKey::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
