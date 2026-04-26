<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Middleware: can_access
 *
 * Usage on a route:  ->middleware('can_access:students.view')
 *
 * School admin (user_type = 1) always passes.
 * All other users (employees / teachers / etc.) must have the named
 * permission key present in their AccessRole's permissions JSON array.
 */
class CheckEmployeePermission
{
    public function handle(Request $request, Closure $next, string $permission): mixed
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('tenant.admin.login');
        }

        // Admin bypasses all permission checks
        if ($user->user_type == 1) {
            return $next($request);
        }

        // Check permission via User model helper
        if ($user->canAccess($permission)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['error' => 'Forbidden — insufficient permissions.'], 403);
        }

        abort(403, 'You do not have permission to perform this action.');
    }
}
