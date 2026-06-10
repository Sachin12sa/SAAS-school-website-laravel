<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StripeService
{
    private string $secret;
    private string $baseUrl = 'https://api.stripe.com/v1';

    public function __construct()
    {
        // ?? '' (not the config default): the key exists but is null when
        // STRIPE_SECRET is unset, and null cannot be assigned to a string
        // property. Without this the whole webhook/billing path 500s on
        // construction instead of degrading gracefully.
        $this->secret = config('services.stripe.secret') ?? '';
    }

    /**
     * Create a Stripe Checkout Session for a subscription plan.
     *
     * @param  string  $stripePriceId   The plan's Stripe Price ID (price_xxx)
     * @param  string  $tenantId        Tenant ULID — stored in session metadata
     * @param  int     $planId          Plan DB ID — stored in session metadata
     * @param  string  $successUrl      Full URL Stripe redirects to on success
     * @param  string  $cancelUrl       Full URL Stripe redirects to on cancel
     * @param  int     $trialDays       Free trial days (0 = no trial)
     * @return array{ok: bool, url: string|null, session_id: string|null, error: string|null}
     */
    public function createCheckoutSession(
        string $stripePriceId,
        string $tenantId,
        int    $planId,
        string $successUrl,
        string $cancelUrl,
        int    $trialDays = 14,
    ): array {
        $payload = [
            'mode'                    => 'subscription',
            'line_items[0][price]'    => $stripePriceId,
            'line_items[0][quantity]' => 1,
            'success_url'             => $successUrl . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'              => $cancelUrl,
            'metadata[tenant_id]'     => $tenantId,
            'metadata[plan_id]'       => $planId,
            'client_reference_id'     => $tenantId,
        ];

        if ($trialDays > 0) {
            $payload['subscription_data[trial_period_days]'] = $trialDays;
        }

        $response = Http::withBasicAuth($this->secret, '')
            ->asForm()
            ->post("{$this->baseUrl}/checkout/sessions", $payload);

        if ($response->successful()) {
            return [
                'ok'         => true,
                'url'        => $response->json('url'),
                'session_id' => $response->json('id'),
                'error'      => null,
            ];
        }

        $error = $response->json('error.message', 'Unknown Stripe error');
        Log::error('[StripeService] createCheckoutSession failed', [
            'tenant_id' => $tenantId,
            'plan_id'   => $planId,
            'error'     => $error,
            'status'    => $response->status(),
        ]);

        return ['ok' => false, 'url' => null, 'session_id' => null, 'error' => $error];
    }

    /**
     * Retrieve a Checkout Session by ID (used in stripeSuccess handler).
     *
     * @return array{ok: bool, data: array|null, error: string|null}
     */
    public function retrieveSession(string $sessionId): array
    {
        $response = Http::withBasicAuth($this->secret, '')
            ->get("{$this->baseUrl}/checkout/sessions/{$sessionId}", [
                'expand[]' => 'subscription',
            ]);

        if ($response->successful()) {
            return ['ok' => true, 'data' => $response->json(), 'error' => null];
        }

        $error = $response->json('error.message', 'Unknown Stripe error');
        Log::error('[StripeService] retrieveSession failed', [
            'session_id' => $sessionId,
            'error'      => $error,
        ]);

        return ['ok' => false, 'data' => null, 'error' => $error];
    }

    /**
     * Verify a Stripe webhook signature.
     * Returns the decoded event payload or null on failure.
     *
     * @return array|null  The decoded JSON payload if valid, null if invalid
     */
    public function verifyWebhook(string $payload, string $signature): ?array
    {
        $secret = config('services.stripe.webhook_secret') ?? '';

        if (empty($secret)) {
            Log::warning('[StripeService] STRIPE_WEBHOOK_SECRET is not set.');
            return null;
        }

        // A missing / empty signature header is an invalid request, not a 500.
        if (trim($signature) === '') {
            return null;
        }

        // Stripe signature format: t=timestamp,v1=hash,...
        // Skip malformed segments rather than letting list() warn (→ 500).
        $parts = [];
        foreach (explode(',', $signature) as $part) {
            if (! str_contains($part, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $part, 2);
            $parts[$k][] = $v;
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];

        if (! $timestamp || empty($signatures)) {
            return null;
        }

        // Reject events older than 5 minutes to prevent replay attacks
        if (abs(time() - (int) $timestamp) > 300) {
            Log::warning('[StripeService] Webhook timestamp too old.', ['ts' => $timestamp]);
            return null;
        }

        $signed  = "{$timestamp}.{$payload}";
        $expected = hash_hmac('sha256', $signed, $secret);

        $valid = collect($signatures)->contains(
            fn ($v) => hash_equals($expected, $v)
        );

        if (! $valid) {
            Log::warning('[StripeService] Webhook signature mismatch.');
            return null;
        }

        return json_decode($payload, true);
    }
}
