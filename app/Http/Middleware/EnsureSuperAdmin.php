<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        if (! Auth::guard('admin')->user()->isSuperAdmin()) {
            Auth::guard('admin')->logout();
            abort(403, 'Super admin access required.');
        }

        return $next($request);
    }
}