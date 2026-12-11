<?php

use App\Providers\EventServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\AuditMiddleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // web: __DIR__.'/../routes/web.php',
        // api: __DIR__.'/../routes/api.php',
        // commands: __DIR__.'/../routes/console.php',
        // health: '/up',

        web: base_path('routes/web.php'),
        commands: base_path('routes/console.php'),
        channels: base_path('routes/channels.php'),
        health: '/up',

        then: function () {
            Route::middleware('api')->prefix('ocpi')
                ->group(base_path('routes/ocpi.php'));

            // Load the default api.php and automatically prefix it with /api
            Route::middleware('api')
                ->prefix('api')
                ->name('api.')
                ->group(base_path('routes/api.php'));

            // Load admin api file and prefix it with /api/admin
            Route::middleware('api')
                ->prefix('api/admin')
                ->name('api.admin.')
                ->group(base_path('routes/api_admin.php'));

            // Load mobile api file and prefix it with /api/mobile
            Route::middleware('api')
                ->prefix('api/mobile')
                ->name('api.mobile.')
                ->group(base_path('routes/api_mobile.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.active' => EnsureAdminIsActive::class,
            'audit' => AuditMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withProviders([
        EventServiceProvider::class,
    ])
    ->create();
