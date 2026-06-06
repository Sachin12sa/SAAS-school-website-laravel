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

            // ── Web / Blade routes for tenant subdomains ───────────────
            Route::domain('{subdomain}.' . $centralDomain)
                ->middleware([
                    'web',
                    \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
                    \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
                    \App\Http\Middleware\SetTenantRouteDefaults::class,
                ])
                ->group(base_path('routes/tenant.php'));

            // ── Mobile API routes for tenant subdomains ────────────────
            // Stateless — uses 'api' middleware group (throttle, no sessions).
            // Sanctum token auth is applied per-route inside routes/api.php.
            // Tenant context is initialized by InitializeTenancyByDomain so
            // all Eloquent queries are automatically scoped to the school.
            // HandleCors is prepended so CORS headers appear on every response
            // including 401/403/422 errors (Flutter web needs them on all responses).
            Route::domain('{subdomain}.' . $centralDomain)
                ->prefix('api')
                ->middleware([
                    \Illuminate\Http\Middleware\HandleCors::class,
                    'api',
                    \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
                    \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
                ])
                ->group(base_path('routes/api.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->redirectGuestsTo(function () {
            if (function_exists('tenant') && tenant()) {
                return route('tenant.admin.login');
            }

            return route('login');
        });

        // Audit C3 FIX: Security headers on every response
        // X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy
        // CSP applied to public pages only (admin uses inline scripts)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'auth'           => \Illuminate\Auth\Middleware\Authenticate::class,
            'guest'          => \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
            'superadmin'     => \App\Http\Middleware\EnsureSuperAdmin::class,
            'central_only'   => \App\Http\Middleware\EnsureCentralDomain::class,
            'admin.role'     => \App\Http\Middleware\EnsureAdminRole::class,
            'user_type'      => \App\Http\Middleware\CheckUserType::class,
            'check_feature'     => \App\Http\Middleware\CheckPlanFeature::class,
            'can_access'        => \App\Http\Middleware\CheckEmployeePermission::class,
            'admin_access'      => \App\Http\Middleware\EnforceAdminRoutePermissions::class,
            'website.published' => \App\Http\Middleware\EnsureWebsitePublished::class,
            // Prevents cross-tenant session hijack via shared *.yoursaas.test cookie
            'tenant_auth'    => \App\Http\Middleware\EnsureUserBelongsToTenant::class,
            // AI consent gate — school must opt-in before any generation route is hit
            'ai.consent'     => \App\Http\Middleware\CheckAIConsent::class,
            'tenant_addon'    => \App\Http\Middleware\EnsureTenantAddonEnabled::class,
            'audit'           => \App\Http\Middleware\AuditActivity::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'admin/live-classes/zoom/webhook',
            'webhooks/stripe',
            '*/fee/gateway/khalti/webhook',  // Khalti server-to-server webhook
            '*/fee/gateway/esewa/webhook',   // eSewa webhook (future)
        ]);

        // Removed prependToPriorityList — not needed, TenancyServiceProvider handles routing

    })
    ->withCommands([
        \App\Console\Commands\ClearAll::class,
        \App\Console\Commands\TenantSetup::class,
        \App\Console\Commands\GenerateRecurringBilling::class,
        \App\Console\Commands\SendFeeReminders::class,
        \App\Console\Commands\SeedQuizDemoData::class,
        \App\Console\Commands\PrepareQuizQuestionBankFolders::class,
        \App\Console\Commands\GenerateClassOneQuestionBank::class,
        \App\Console\Commands\GenerateUpperQuizQuestionBank::class,
        \App\Console\Commands\AuditQuizQuestionBank::class,
        \App\Console\Commands\ImportQuizQuestionBank::class,
        \App\Console\Commands\CleanQuizQuestionText::class,
    ])
    ->withExceptions(function (Exceptions $exceptions) {
        // Audit Q2: On production, never expose stack traces or .env values to users.
        // APP_DEBUG=true is dangerous on live servers:
        //   - Full exception traces are shown (reveals file paths, DB structure)
        //   - .env values can leak in some error views
        //   - Internal logic is exposed to attackers
        //
        // DEPLOYMENT CHECKLIST:
        //   1. Set APP_DEBUG=false in production .env
        //   2. Set APP_ENV=production
        //   3. Run: php artisan config:cache
        //   4. Verify: curl your-domain.com/intentional-error → shows generic 500, not trace
    })->create();
