<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Receives webhook events from Stripe.
 *
 * Setup in Stripe Dashboard → Developers → Webhooks:
 *   Endpoint URL : https://yourdomain.com/webhooks/stripe
 *   Events to send : checkout.session.completed
 *                    customer.subscription.deleted
 *                    customer.subscription.updated
 *
 * Set STRIPE_WEBHOOK_SECRET in .env from the webhook's signing secret.
 *
 * This route MUST be excluded from CSRF verification.
 * Add it to App\Http\Middleware\VerifyCsrfToken::$except:
 *   'webhooks/stripe'
 */
class StripeWebhookController extends Controller
{
    public function __construct(private readonly StripeService $stripe) {}

    public function handle(Request $request): Response
    {
        $payload   = $request->getContent();
        $signature = $request->header('Stripe-Signature', '');

        // Verify the signature — returns null if invalid
        $event = $this->stripe->verifyWebhook($payload, $signature);

        if ($event === null) {
            Log::warning('[StripeWebhook] Signature verification failed.');
            return response('Signature invalid.', 400);
        }

        $type = $event['type'] ?? '';

        Log::info("[StripeWebhook] Received event: {$type}");

        return match ($type) {
            'checkout.session.completed'   => $this->handleCheckoutCompleted($event['data']['object']),
            'customer.subscription.deleted' => $this->handleSubscriptionDeleted($event['data']['object']),
            'customer.subscription.updated' => $this->handleSubscriptionUpdated($event['data']['object']),
            default => response('Event not handled.', 200),
        };
    }

    // ── checkout.session.completed ────────────────────────────────
    /**
     * Primary payment activation path.
     * Fires server-side immediately after Stripe confirms payment —
     * even if the user closes the browser before the redirect.
     */
    private function handleCheckoutCompleted(array $session): Response
    {
        // Only activate for paid or free-trial sessions
        if (! in_array($session['payment_status'] ?? '', ['paid', 'no_payment_required'])) {
            return response('Not a paid session.', 200);
        }

        $tenantId = $session['metadata']['tenant_id'] ?? null;
        $planId   = $session['metadata']['plan_id']   ?? null;

        if (! $tenantId || ! $planId) {
            Log::error('[StripeWebhook] checkout.session.completed missing metadata', ['session_id' => $session['id']]);
            return response('Missing metadata.', 400);
        }

        $tenant = Tenant::find($tenantId);
        $plan   = Plan::find($planId);

        if (! $tenant || ! $plan) {
            Log::error('[StripeWebhook] Tenant or Plan not found', [
                'tenant_id' => $tenantId,
                'plan_id'   => $planId,
            ]);
            return response('Tenant or plan not found.', 404);
        }

        // activateSubscription() uses firstOrCreate — safe to call twice
        // (browser redirect also calls it — whoever arrives first wins)
        $tenant->activateSubscription(
            plan:        $plan,
            method:      'stripe',
            amount:      ($session['amount_total'] ?? 0) / 100,
            referenceNo: $session['id'],
        );

        return response('Subscription activated.', 200);
    }

    // ── customer.subscription.deleted ────────────────────────────
    /**
     * Fires when a Stripe subscription is cancelled or expires.
     * Marks the tenant as unpaid so access is restricted on next login.
     */
    private function handleSubscriptionDeleted(array $subscription): Response
    {
        $tenantId = $subscription['metadata']['tenant_id']
                 ?? $subscription['client_reference_id']
                 ?? null;

        if (! $tenantId) {
            // Try to find by stripe_customer_id if you store it
            Log::warning('[StripeWebhook] subscription.deleted: no tenant_id in metadata', [
                'subscription_id' => $subscription['id'],
            ]);
            return response('No tenant mapping found.', 200);
        }

        $tenant = Tenant::find($tenantId);

        if ($tenant) {
            $tenant->update(['payment_status' => 'unpaid']);
            Log::info('[StripeWebhook] Subscription cancelled, tenant marked unpaid', [
                'tenant_id' => $tenantId,
            ]);
        }

        return response('Handled.', 200);
    }

    // ── customer.subscription.updated ────────────────────────────
    /**
     * Fires when a subscription changes (e.g. plan upgrade, trial ends).
     * Currently just logs — extend as needed.
     */
    private function handleSubscriptionUpdated(array $subscription): Response
    {
        Log::info('[StripeWebhook] subscription.updated', [
            'subscription_id' => $subscription['id'],
            'status'          => $subscription['status'] ?? 'unknown',
        ]);

        return response('Handled.', 200);
    }
}
