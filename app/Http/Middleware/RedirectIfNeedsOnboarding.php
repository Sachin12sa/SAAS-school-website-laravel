<?php

namespace App\Http\Middleware;

use App\Services\OnboardingService;
use Closure;
use Illuminate\Http\Request;

/**
 * Sends a school admin from the dashboard into the setup wizard until the
 * school has its basics (current academic session + classes), or the admin
 * explicitly skips. Applied to the dashboard route only — every other admin
 * page stays reachable so the wizard never traps anyone.
 */
class RedirectIfNeedsOnboarding
{
    public function __construct(private readonly OnboardingService $onboarding) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if ($user && (int) $user->user_type === 1 && $this->onboarding->needsOnboarding()) {
            return redirect()->route('admin.onboarding.show');
        }

        return $next($request);
    }
}
