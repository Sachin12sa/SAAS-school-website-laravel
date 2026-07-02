<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KhaltiService
{
    private string $secretKey;
    private string $baseUrl = 'https://a.khalti.com/api/v2';

    public function __construct()
    {
        // ?? '' (not the config default): the key exists but is null when
        // KHALTI_SECRET_KEY is unset, and null cannot be assigned to a
        // string property — otherwise the service 500s on construction.
        $this->secretKey = config('services.khalti.secret_key') ?? '';
    }

    /**
     * Initiate a Khalti ePay payment.
     *
     * @param  string  $tenantId         Tenant ULID
     * @param  int     $planId           Plan DB ID
     * @param  string  $planName         Human-readable plan name
     * @param  float   $priceNpr         Price in NPR (will be converted to paisa)
     * @param  string  $returnUrl        URL Khalti redirects to after payment
     * @param  string  $tenantName       School name (customer info)
     * @param  string  $tenantEmail      School email (customer info)
     * @return array{ok: bool, payment_url: string|null, pidx: string|null, error: string|null}
     */
    public function initiatePayment(
        string $tenantId,
        int    $planId,
        string $planName,
        float  $priceNpr,
        string $returnUrl,
        string $tenantName  = '',
        string $tenantEmail = '',
        string $cycle       = 'monthly',
    ): array {
        // Cycle rides inside the order id so verifyPayment() can recover it.
        // (Placed BEFORE the tenant segment — tenant ids are matched greedily.)
        $months    = \App\Support\BillingCycles::months($cycle);
        $cycleName = $months > 1 ? ' — ' . ucfirst($cycle) . " ({$months} months)" : '';

        $response = Http::withHeaders([
            'Authorization' => "Key {$this->secretKey}",
        ])->post("{$this->baseUrl}/epayment/initiate/", [
            'return_url'           => $returnUrl,
            'website_url'          => config('app.url'),
            'amount'               => (int) round($priceNpr * 100), // paisa
            'purchase_order_id'    => "PLAN-{$planId}-CYCLE-{$cycle}-TENANT-{$tenantId}",
            'purchase_order_name'  => "{$planName} Plan{$cycleName}",
            'customer_info'        => [
                'name'  => $tenantName  ?: 'School',
                'email' => $tenantEmail ?: 'school@example.com',
            ],
        ]);

        if ($response->successful()) {
            return [
                'ok'          => true,
                'payment_url' => $response->json('payment_url'),
                'pidx'        => $response->json('pidx'),
                'error'       => null,
            ];
        }

        $error = $response->json('detail', $response->json('error', 'Unknown Khalti error'));
        Log::error('[KhaltiService] initiatePayment failed', [
            'tenant_id' => $tenantId,
            'plan_id'   => $planId,
            'error'     => $error,
            'status'    => $response->status(),
        ]);

        return ['ok' => false, 'payment_url' => null, 'pidx' => null, 'error' => $error];
    }

    /**
     * Look up a payment by pidx and verify it completed.
     *
     * @param  string  $pidx  The pidx returned by Khalti on redirect
     * @return array{ok: bool, completed: bool, tenant_id: string|null, plan_id: int|null, amount_npr: float, error: string|null}
     */
    public function verifyPayment(string $pidx): array
    {
        $response = Http::withHeaders([
            'Authorization' => "Key {$this->secretKey}",
        ])->post("{$this->baseUrl}/epayment/lookup/", ['pidx' => $pidx]);

        if (! $response->successful()) {
            return [
                'ok' => false, 'completed' => false,
                'tenant_id' => null, 'plan_id' => null,
                'amount_npr' => 0, 'cycle' => 'monthly',
                'error' => 'Khalti lookup request failed.',
            ];
        }

        $data      = $response->json();
        $completed = ($data['status'] ?? '') === 'Completed';

        // Order ID formats:
        //   current: PLAN-{planId}-CYCLE-{cycle}-TENANT-{tenantId}
        //   legacy:  PLAN-{planId}-TENANT-{tenantId}          (monthly)
        $orderId   = $data['purchase_order_id'] ?? '';
        $tenantId  = null;
        $planId    = null;
        $cycle     = 'monthly';

        if (preg_match('/PLAN-(\d+)-CYCLE-([a-z]+)-TENANT-(.+)/', $orderId, $m)) {
            $planId   = (int) $m[1];
            $cycle    = $m[2];
            $tenantId = $m[3];
        } elseif (preg_match('/PLAN-(\d+)-TENANT-(.+)/', $orderId, $m)) {
            $planId   = (int) $m[1];
            $tenantId = $m[2];
        }

        $amountNpr = ($data['total_amount'] ?? 0) / 100; // paisa → NPR

        if (! $completed) {
            return [
                'ok' => true, 'completed' => false,
                'tenant_id' => $tenantId, 'plan_id' => $planId,
                'amount_npr' => $amountNpr, 'cycle' => $cycle,
                'error' => "Payment status: " . ($data['status'] ?? 'unknown'),
            ];
        }

        return [
            'ok'         => true,
            'completed'  => true,
            'tenant_id'  => $tenantId,
            'plan_id'    => $planId,
            'amount_npr' => $amountNpr,
            'cycle'      => $cycle,
            'error'      => null,
        ];
    }
}
