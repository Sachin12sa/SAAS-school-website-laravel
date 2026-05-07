<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BillingController extends Controller
{
    public function plans()
    {
        $plans = Plan::where('is_active', true)->get();
        return view('central.billing.plans', compact('plans'));
    }

    // ── Stripe Checkout Session (no laravel/cashier dependency) ───
    public function stripeCheckout(Request $request, Plan $plan)
    {
        $request->validate([
            'tenant_id' => ['required', 'string', 'exists:tenants,id'],
        ]);

        $tenant = Tenant::findOrFail($request->tenant_id);

        if (empty($plan->stripe_price_id)) {
            return back()->with('error', 'This plan is not configured for Stripe payments.');
        }

        $response = Http::withBasicAuth(config('services.stripe.secret'), '')
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode'                                 => 'subscription',
                'line_items[0][price]'                 => $plan->stripe_price_id,
                'line_items[0][quantity]'              => 1,
                'success_url'                          => route('billing.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'                           => route('billing.plans'),
                'metadata[tenant_id]'                  => $tenant->id,
                'metadata[plan_id]'                    => $plan->id,
                'subscription_data[trial_period_days]' => 14,
                'client_reference_id'                  => $tenant->id,
            ]);

        if ($response->successful()) {
            return redirect($response->json('url'));
        }

        Log::error('Stripe checkout failed', [
            'tenant_id' => $tenant->id,
            'plan_id'   => $plan->id,
            'error'     => $response->json('error.message'),
        ]);

        return back()->with('error', 'Could not initiate Stripe payment. Please try again.');
    }

    public function stripeSuccess(Request $request)
    {
        return view('central.billing.success');
    }

    // ── Khalti initiate ───────────────────────────────────────────
    public function khaltiInitiate(Request $request, Plan $plan)
    {
        $tenant = Tenant::findOrFail($request->tenant_id);

        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => 'Key ' . config('services.khalti.secret_key'),
        ])->post('https://a.khalti.com/api/v2/epayment/initiate/', [
            'return_url'        => route('billing.khalti.verify'),
            'website_url'       => config('app.url'),
            'amount'            => $plan->price * 100, // paisa
            'purchase_order_id' => 'PLAN-' . $plan->id . '-TENANT-' . $tenant->id,
            'purchase_order_name'=> $plan->name . ' Plan',
            'customer_info'     => [
                'name'  => $tenant->name,
                'email' => $tenant->email,
            ],
        ]);

        if ($response->successful()) {
            return redirect($response->json('payment_url'));
        }

        return back()->with('error', 'Could not initiate Khalti payment. Please try again.');
    }

    // ── Khalti verify callback ────────────────────────────────────
    public function khaltiVerify(Request $request)
    {
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => 'Key ' . config('services.khalti.secret_key'),
        ])->post('https://a.khalti.com/api/v2/epayment/lookup/', [
            'pidx' => $request->pidx,
        ]);

        if ($response->successful() && $response->json('status') === 'Completed') {
            // Parse tenant and plan from purchase_order_id
            preg_match('/PLAN-(\d+)-TENANT-(.+)/', $response->json('transaction_id'), $m);
            if (isset($m[2])) {
                Tenant::find($m[2])?->update(['plan' => 'active']);
            }
            return view('central.billing.success');
        }

        return redirect()->route('billing.plans')->with('error', 'Payment verification failed.');
    }
}