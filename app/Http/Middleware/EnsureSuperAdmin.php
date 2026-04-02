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
            // Unauthenticated — send to unified login
            return redirect()->route('login')
                ->with('info', 'Please sign in to access the platform panel.');
        }

        if (! Auth::guard('admin')->user()->isSuperAdmin()) {
            Auth::guard('admin')->logout();
            abort(403, 'Super admin access required.');
        }

        return $next($request);
    }
}