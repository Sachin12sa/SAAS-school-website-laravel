<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Cross-Tenant Session Hijack Prevention
 * ───────────────────────────────────────
 * Problem: SESSION_DOMAIN=.yoursaas.test means a session cookie issued on
 * sss.yoursaas.test is also sent on xxx.yoursaas.test. Laravel's `auth`
 * middleware only verifies the user is logged in — not WHICH tenant they
 * belong to. A malicious user authenticated on Tenant A can therefore visit
 * Tenant B's /admin/* routes and read/write Tenant B's data via HasTenantScope
 * (which scopes by the current tenant() context, not the user's tenant_id).
 *
 * Fix: After `auth` passes, verify the authenticated user's tenant_id matches
 * the currently initialised tenant. If it does not, destroy the session on
 * this subdomain and redirect to that subdomain's login page.
 *
 * Impersonation compatibility: ImpersonationEntryController::enter() calls
 * Auth::login($adminUser) where $adminUser->tenant_id === tenant('id'), so
 * impersonated sessions always pass this check.
 */
class EnsureUserBelongsToTenant
{
    public function handle(Request $request, Closure $next): mixed
    {
        // This middleware only guards tenant-subdomain routes. If tenancy is
        // not initialised here, the subdomain failed to resolve to a tenant
        // (unknown / unprovisioned school). Such a request must not reach a
        // tenant controller — which would run queries with no tenant scope —
        // so hard-fail with 404 rather than proceed. Central-domain hosts are
        // exempt (they never carry tenant_auth in practice, but stay safe).
        if (! function_exists('tenant') || ! tenant()) {
            $host = $request->getHost();
            $isCentral = in_array($host, config('tenancy.central_domains', []), true);

            abort_unless($isCentral, 404);

            return $next($request);
        }

        $user = Auth::user();

        // Not authenticated — let the auth middleware handle the redirect.
        if (! $user) {
            return $next($request);
        }

        // ── Core check ────────────────────────────────────────────────────────
        if ((string) $user->tenant_id !== (string) tenant('id')) {
            // Log the cross-tenant attempt for audit purposes.
            Log::warning('Cross-tenant session attempt blocked', [
                'user_id'        => $user->id,
                'user_tenant_id' => $user->tenant_id,
                'current_tenant' => tenant('id'),
                'ip'             => $request->ip(),
                'url'            => $request->fullUrl(),
                'user_agent'     => $request->userAgent(),
            ]);

            // Invalidate the session on this subdomain so the attacker
            // cannot keep trying without re-authenticating.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('tenant.admin.login')
                ->withErrors(['email' => 'You are not authorised to access this school portal.']);
        }

        return $next($request);
    }
}
