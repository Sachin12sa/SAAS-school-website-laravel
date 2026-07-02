<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\KhaltiService;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BillingController extends Controller
{
    public function __construct(
        private readonly StripeService $stripe,
        private readonly KhaltiService $khalti,
    ) {}

    // ── Plans page ────────────────────────────────────────────────
    public function plans()
    {
        $plans = Plan::where('is_active', true)->get();
        $billingCycles = \App\Support\BillingCycles::enabled();
        return view('central.billing.plans', compact('plans', 'billingCycles'));
    }

    // ── Stripe: initiate checkout ─────────────────────────────────
    public function stripeCheckout(Request $request, Plan $plan)
    {
        $request->validate([
            'tenant_id' => ['required', 'string', 'exists:tenants,id'],
        ]);

        $tenant = Tenant::findOrFail($request->tenant_id);

        if (empty($plan->stripe_price_id)) {
            return back()->with('error', 'This plan is not configured for Stripe payments.');
        }

        $result = $this->stripe->createCheckoutSession(
            stripePriceId: $plan->stripe_price_id,
            tenantId:      $tenant->id,
            planId:        $plan->id,
            successUrl:    route('billing.success'),
            cancelUrl:     route('billing.plans'),
            trialDays:     14,
        );

        if ($result['ok']) {
            return redirect($result['url']);
        }

        return back()->with('error', 'Could not initiate Stripe payment. Please try again.');
    }

    /**
     * Stripe redirects here after successful checkout.
     * We retrieve the session from Stripe to confirm payment
     * and activate the subscription.
     *
     * NOTE: This is the backup activation path for cases when the webhook
     *       fires before the browser redirect. The webhook is the primary path.
     *       Using firstOrCreate in activateSubscription() keeps it idempotent.
     */
    public function stripeSuccess(Request $request)
    {
        $sessionId = $request->input('session_id');

        if (! $sessionId) {
            return view('central.billing.success', ['activated' => false]);
        }

        $result = $this->stripe->retrieveSession($sessionId);

        if (! $result['ok']) {
            Log::warning('[Billing] stripeSuccess: could not retrieve session', ['session_id' => $sessionId]);
            return view('central.billing.success', ['activated' => false]);
        }

        $session = $result['data'];

        // Only activate for paid or trialing subscriptions
        if (! in_array($session['payment_status'] ?? '', ['paid', 'no_payment_required'])) {
            return view('central.billing.success', ['activated' => false]);
        }

        $tenantId = $session['metadata']['tenant_id'] ?? null;
        $planId   = $session['metadata']['plan_id']   ?? null;

        if (! $tenantId || ! $planId) {
            Log::error('[Billing] stripeSuccess: missing metadata', ['session' => $session]);
            return view('central.billing.success', ['activated' => false]);
        }

        $tenant = Tenant::find($tenantId);
        $plan   = Plan::find($planId);

        if (! $tenant || ! $plan) {
            Log::error('[Billing] stripeSuccess: tenant or plan not found', ['tenant_id' => $tenantId, 'plan_id' => $planId]);
            return view('central.billing.success', ['activated' => false]);
        }

        $tenant->activateSubscription(
            plan:        $plan,
            method:      'stripe',
            amount:      ($session['amount_total'] ?? 0) / 100,
            referenceNo: $sessionId,
        );

        return view('central.billing.success', ['activated' => true, 'plan' => $plan, 'tenant' => $tenant]);
    }

    // ── Khalti: initiate payment ──────────────────────────────────
    public function khaltiInitiate(Request $request, Plan $plan)
    {
        $request->validate([
            'tenant_id' => ['required', 'string', 'exists:tenants,id'],
            'billing_cycle' => ['nullable', 'string', 'in:monthly,quarterly,yearly'],
        ]);

        $tenant = Tenant::findOrFail($request->tenant_id);

        // Resolve against the cycles the super admin currently offers —
        // a disabled cycle silently falls back to monthly, so nobody can
        // craft a discounted charge that is no longer on sale.
        $cycle  = \App\Support\BillingCycles::resolve($request->input('billing_cycle'));
        $charge = \App\Support\BillingCycles::charge($plan, $cycle);

        $result = $this->khalti->initiatePayment(
            tenantId:    $tenant->id,
            planId:      $plan->id,
            planName:    $plan->name,
            priceNpr:    (float) $charge['total'],
            returnUrl:   route('billing.khalti.verify'),
            tenantName:  $tenant->name  ?? '',
            tenantEmail: $tenant->email ?? '',
            cycle:       $cycle,
        );

        if ($result['ok']) {
            return redirect($result['payment_url']);
        }

        return back()->with('error', 'Could not initiate Khalti payment. Please try again.');
    }

    /**
     * Khalti redirects here after payment.
     * We look up the payment to confirm completion and activate.
     */
    public function khaltiVerify(Request $request)
    {
        $pidx = $request->input('pidx');

        if (! $pidx) {
            return redirect()->route('billing.plans')->with('error', 'Invalid payment reference.');
        }

        $result = $this->khalti->verifyPayment($pidx);

        if (! $result['ok'] || ! $result['completed']) {
            Log::warning('[Billing] Khalti payment not completed', ['pidx' => $pidx, 'error' => $result['error']]);
            return redirect()->route('billing.plans')->with('error', 'Payment verification failed: ' . $result['error']);
        }

        $tenant = Tenant::find($result['tenant_id']);
        $plan   = Plan::find($result['plan_id']);

        if (! $tenant || ! $plan) {
            Log::error('[Billing] khaltiVerify: tenant or plan not found', $result);
            return redirect()->route('billing.plans')->with('error', 'Could not find your school account. Please contact support.');
        }

        $tenant->activateSubscription(
            plan:        $plan,
            method:      'khalti',
            amount:      $result['amount_npr'],
            referenceNo: $pidx,
            cycle:       $result['cycle'] ?? 'monthly',
        );

        return view('central.billing.success', ['activated' => true, 'plan' => $plan, 'tenant' => $tenant]);
    }
}
