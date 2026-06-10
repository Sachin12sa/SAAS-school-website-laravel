<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Gate access to the central "platform panel" (/superadmin/...) to any
 * authenticated central Admin — regardless of role.
 *
 * Both 'super_admin' and 'support' roles pass this check, since the panel
 * has read-only routes that support staff need (dashboard, support
 * requests, registrations, system health, AI usage, etc.).
 *
 * Routes that perform writes/destructive actions or expose billing,
 * plans, custom domains, or admin management must ALSO apply the
 * 'superadmin.full' middleware (EnsureSuperAdminFull), which restricts
 * access to the 'super_admin' role only.
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (! Auth::guard('admin')->check()) {
            // Unauthenticated — redirect to the CENTRAL domain login, not a relative URL.
            // This matters when the user ends up on a tenant subdomain somehow.
            $centralDomain = config('tenancy.central_domains')[0] ?? null;
            $loginUrl = $centralDomain
                ? $request->getScheme() . '://' . $centralDomain . '/login'
                : route('login');

            return redirect($loginUrl)
                ->with('info', 'Please sign in to access the platform panel.');
        }

        return $next($request);
    }
}