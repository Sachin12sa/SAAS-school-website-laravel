<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web:      __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health:   '/up',
        then: function () {
            $centralDomain = config('tenancy.central_domains')[0];

            Route::domain('{subdomain}.' . $centralDomain)
                ->middleware([
                    'web',
                    \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
                    \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
                    \App\Http\Middleware\SetTenantRouteDefaults::class,
                ])
                ->group(base_path('routes/tenant.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->redirectGuestsTo(function () {
            if (function_exists('tenant') && tenant()) {
                return route('tenant.admin.login');
            }

            return route('login');
        });

        $middleware->alias([
            'auth'          => \Illuminate\Auth\Middleware\Authenticate::class,
            'guest'         => \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
            'superadmin'    => \App\Http\Middleware\EnsureSuperAdmin::class,
            'central_only'  => \App\Http\Middleware\EnsureCentralDomain::class,
            'admin.role'    => \App\Http\Middleware\EnsureAdminRole::class,
            'user_type'     => \App\Http\Middleware\CheckUserType::class,
            'check_feature' => \App\Http\Middleware\CheckPlanFeature::class,
            'can_access'    => \App\Http\Middleware\CheckEmployeePermission::class,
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