<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPlanFeature
{
    /**
     * Gate routes behind a plan feature.
     *
     * Two distinct failure states:
     *  1. No active plan → "no-plan" wall (contact super admin)
     *  2. Plan exists but feature not included → "feature-locked" upgrade wall
     *
     * Access granted only when feature is explicitly listed in plan's features JSON.
     */
    public function handle(Request $request, Closure $next, string $feature): mixed
    {
        $tenant = tenant();

        if (! $tenant) {
            return $next($request);
        }

        // ── No plan at all ────────────────────────────────────────────
        if (! $tenant->hasPlan()) {
            return response()->view(
                'tenant.errors.no-plan',
                ['feature' => $feature, 'tenant' => $tenant],
                403
            );
        }

        // ── Plan exists but feature not included ──────────────────────
        if (! $tenant->hasFeature($feature)) {
            return response()->view(
                'tenant.errors.feature-locked',
                ['feature' => $feature, 'tenant' => $tenant],
                403
            );
        }

        return $next($request);
    }
}