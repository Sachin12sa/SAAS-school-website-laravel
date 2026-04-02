<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Laravel\Cashier\Exceptions\IncompletePayment;

class BillingController extends Controller
{
    public function plans()
    {
        $plans = Plan::where('is_active', true)->get();
        return view('central.billing.plans', compact('plans'));
    }

    // ── Stripe checkout ───────────────────────────────────────────
    public function stripeCheckout(Request $request, Plan $plan)
    {
        $tenant = Tenant::find($request->tenant_id);

        try {
            $checkout = $tenant->newSubscription('default', $plan->stripe_price_id)
                               ->trialDays(14)
                               ->checkout([
                                   'success_url' => route('billing.success') . '?session_id={CHECKOUT_SESSION_ID}',
                                   'cancel_url'  => route('billing.plans'),
                               ]);

            return redirect($checkout->url);
        } catch (IncompletePayment $e) {
            return redirect()->route('cashier.payment', [$e->payment->id, 'redirect' => route('billing.plans')]);
        }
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