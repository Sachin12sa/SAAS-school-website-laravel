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
                    // Forced first-login password reset (P2.2). Runs after tenancy
                    // is initialized and route defaults are set, so the user
                    // resolves under tenant scope and route('*.password') builds the
                    // correct subdomain URL.
                    \App\Http\Middleware\EnsurePasswordChanged::class,
                    // These read tenant-scoped School Settings (session_timeout_minutes,
                    // require_2fa_admin), so they MUST run after tenancy is initialized —
                    // not in the 'web' group, which executes before InitializeTenancyByDomain.
                    \App\Http\Middleware\EnforceSessionTimeout::class,
                    \App\Http\Middleware\EnsureTwoFactorWhenRequired::class,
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
                    // Strips the {subdomain} route parameter after tenancy init.
                    // Without this, subdomain is passed as the FIRST argument to
                    // every controller method, so show(int $id) receives "saint".
                    \App\Http\Middleware\SetTenantRouteDefaults::class,
                ])
                ->group(base_path('routes/api.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->redirectGuestsTo(function (Illuminate\Http\Request $request) {
            // Decide by host, not tenant(): the guest-redirect closure can run
            // after tenancy context has been torn down, so tenant() may be null
            // even on a school subdomain. Any non-central host is a tenant.
            $host = $request->getHost();
            $isCentral = in_array($host, config('tenancy.central_domains', []), true);

            if ($isCentral) {
                return route('login');
            }

            // Stay on the current school subdomain. The named tenant login
            // route needs a {subdomain} parameter that is not always bound at
            // redirect time, so build the path against the current host.
            // /login is the canonical tenant login (older /admin/login 301s to it).
            return $request->getSchemeAndHttpHost().'/login';
        });

        // Audit C3 FIX: Security headers on every response
        // X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy
        // CSP applied to public pages only (admin uses inline scripts)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // NOTE: EnforceSessionTimeout + EnsureTwoFactorWhenRequired live on the tenant
        // route group (see withRouting above), NOT here — they read tenant-scoped
        // School Settings and must run after InitializeTenancyByDomain.

        $middleware->alias([
            'auth'           => \Illuminate\Auth\Middleware\Authenticate::class,
            'guest'          => \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
            'superadmin'     => \App\Http\Middleware\EnsureSuperAdmin::class,
            'superadmin.full' => \App\Http\Middleware\EnsureSuperAdminFull::class,
            'central_only'   => \App\Http\Middleware\EnsureCentralDomain::class,
            'admin.role'     => \App\Http\Middleware\EnsureAdminRole::class,
            'user_type'      => \App\Http\Middleware\CheckUserType::class,
            'check_feature'     => \App\Http\Middleware\CheckPlanFeature::class,
            'can_access'        => \App\Http\Middleware\CheckEmployeePermission::class,
            'admin_access'      => \App\Http\Middleware\EnforceAdminRoutePermissions::class,
            'website.published' => \App\Http\Middleware\EnsureWebsitePublished::class,
            // Prevents cross-tenant session hijack via shared *.yoursaas.test cookie
            'tenant_auth'    => \App\Http\Middleware\EnsureUserBelongsToTenant::class,
            // API counterpart — rejects a Sanctum token used on another school's subdomain
            'api_tenant'     => \App\Http\Middleware\EnsureApiTenantAccess::class,
            // AI consent gate — school must opt-in before any generation route is hit
            'ai.consent'     => \App\Http\Middleware\CheckAIConsent::class,
            'tenant_addon'    => \App\Http\Middleware\EnsureTenantAddonEnabled::class,
            'audit'           => \App\Http\Middleware\AuditActivity::class,
            // First-login setup wizard redirect (dashboard route only)
            'onboarding.check' => \App\Http\Middleware\RedirectIfNeedsOnboarding::class,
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
        \App\Console\Commands\ProactiveScanCommand::class,
        \App\Console\Commands\EmbedKnowledgeCommand::class,
        \App\Console\Commands\ApplyLateFeesCommand::class,
        \App\Console\Commands\SeedQuizDemoData::class,
        \App\Console\Commands\PrepareQuizQuestionBankFolders::class,
        \App\Console\Commands\GenerateClassOneQuestionBank::class,
        \App\Console\Commands\GenerateUpperQuizQuestionBank::class,
        \App\Console\Commands\AuditQuizQuestionBank::class,
        \App\Console\Commands\ImportQuizQuestionBank::class,
        \App\Console\Commands\CleanQuizQuestionText::class,
    ])
    ->withExceptions(function (Exceptions $exceptions) {
        // Sentry error monitoring — inert until SENTRY_LARAVEL_DSN is set in .env.
        \Sentry\Laravel\Integration::handles($exceptions);

        // Unknown / unprovisioned school subdomain → clean 404, never a 500.
        // stancl throws this at InitializeTenancyByDomain before any controller
        // runs, so converting it here keeps unresolved subdomains from leaking
        // stack traces (web) and gives the mobile app a predictable JSON 404.
        $exceptions->render(function (
            \Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException $e,
            \Illuminate\Http\Request $request
        ) {
            if ($request->expectsJson() || $request->is('*/api/*', 'api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'School not found.',
                ], 404);
            }

            return response('School not found.', 404);
        });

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
