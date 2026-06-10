<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Restricts a route to admins with the 'super_admin' role.
 *
 * Apply this ON TOP OF the 'superadmin' middleware (which already
 * guarantees the request is from an authenticated central Admin) for
 * any route that:
 *  - writes or deletes data (create/update/destroy school, plans, etc.)
 *  - approves/rejects billing or custom domain requests
 *  - manages admin user accounts
 *  - exposes platform settings, the landing page CMS, or add-on catalog
 *
 * Admins with the 'support' role get a 403 — they have read-only access
 * to the platform panel via the 'superadmin' middleware alone.
 */
class EnsureSuperAdminFull
{
    public function handle(Request $request, Closure $next): mixed
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin || ! $admin->isSuperAdmin()) {
            abort(403, 'This action requires full super admin access.');
        }

        return $next($request);
    }
}
