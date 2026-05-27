<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;

/**
 * Guard every AI route behind the school's consent flag.
 *
 * Schools must explicitly opt in to AI features before any generation
 * request reaches a controller or AIService. This satisfies two concerns:
 *   1. Legal / data-privacy — school admin has acknowledged that content
 *      may be sent to a third-party AI API (Anthropic / OpenAI).
 *   2. Billing awareness — school admin understands tokens cost money.
 *
 * How to apply to a route:
 *
 *   Route::post('notices/generate', [NoticeController::class, 'generate'])
 *       ->middleware(['auth', 'ai.consent']);
 *
 * The consent flag is set in School Settings → AI tab (Step 12).
 * SiteSetting key: 'ai_consent_given'  value: 'true' (string) | 'false' (default)
 *
 * AIService performs the same check as a second line of defence for
 * queued/programmatic calls that bypass HTTP middleware entirely.
 */
class CheckAIConsent
{
    public function handle(Request $request, Closure $next): mixed
    {
        // No tenant context (e.g. central domain) — let it pass.
        if (! tenant()) {
            return $next($request);
        }

        if (SiteSetting::get('ai_consent_given', 'false') !== 'true') {
            // ── API / JSON clients (mobile app, AJAX) ────────────────────────
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI features have not been enabled for this school. '
                               . 'A school administrator must enable AI in School Settings → AI.',
                ], 403);
            }

            // ── Browser requests ─────────────────────────────────────────────
            // Redirect back (or to the most appropriate fallback) with an error.
            // The referer is preferred because it's already in the right portal.
            // Fallback differs by portal: employee routes → employee leaves page,
            // all others → admin dashboard.
            $isEmployeeRoute = str_contains($request->path(), '/employee/');
            $fallback = $isEmployeeRoute
                ? route('sms.employee.leaves')
                : route('admin.dashboard');

            return redirect($request->headers->get('referer', $fallback))
                ->with('error', 'AI features are not enabled for your school. '
                              . 'A school administrator must go to School Settings → AI to turn them on.');
        }

        return $next($request);
    }
}
