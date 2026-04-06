<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web:      __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health:   '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->redirectGuestsTo(fn () => route('login'));

        $middleware->alias([
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'admin.role' => \App\Http\Middleware\EnsureAdminRole::class,
        ]);

        // Removed prependToPriorityList — not needed, TenancyServiceProvider handles routing

    })
    ->withCommands([
        \App\Console\Commands\ClearAll::class,
        \App\Console\Commands\TenantSetup::class,
    ])
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();