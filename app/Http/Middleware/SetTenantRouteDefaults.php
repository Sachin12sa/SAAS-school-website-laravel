<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\URL;

class SetTenantRouteDefaults
{
    public function handle($request, Closure $next)
    {
        if ($request->route('subdomain')) {
            URL::defaults([
                'subdomain' => $request->route('subdomain'),
            ]);
        }

        return $next($request);
    }
}