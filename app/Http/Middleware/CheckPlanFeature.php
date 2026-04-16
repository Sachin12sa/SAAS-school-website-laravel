<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPlanFeature
{
    public function handle(Request $request, Closure $next, string $feature): mixed
    {
        $tenant = tenant(); // stancl/tenancy global helper

        if (! $tenant?->hasFeature($feature)) {
            // Return upgrade wall view — we'll build this on Day 5
            return response()->view(
                'tenant.errors.feature-locked',
                ['feature' => $feature, 'tenant' => $tenant],
                403
            );
        }

        return $next($request);
    }
}