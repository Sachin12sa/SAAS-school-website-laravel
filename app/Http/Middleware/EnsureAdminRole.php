<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (! Auth::check() || ! Auth::user()->isEditor()) {
            abort(403, 'Insufficient permissions.');
        }

        return $next($request);
    }
}