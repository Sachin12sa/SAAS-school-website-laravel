<?php

namespace App\Http\Middleware;

use App\Models\TenantAddon;
use Closure;
use Illuminate\Http\Request;

class EnsureTenantAddonEnabled
{
    public function handle(Request $request, Closure $next, string $addonSlug): mixed
    {
        $tenant = tenant();

        if (! $tenant) {
            return $next($request);
        }

        $enabled = TenantAddon::forTenant((string) $tenant->id)
            ->where('addon_slug', $addonSlug)
            ->active()
            ->exists();

        if (! $enabled) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'This school does not have access to the requested add-on.',
                    'addon' => $addonSlug,
                ], 403);
            }

            return response()->view('tenant.errors.feature-locked', [
                'feature' => str_replace('_', ' ', $addonSlug),
                'tenant' => $tenant,
            ], 403);
        }

        return $next($request);
    }
}
