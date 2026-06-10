<?php

namespace Tests\Feature\Billing;

use App\Models\Plan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Stripe webhook is the authoritative payment-activation path (fires even
 * if the buyer closes the browser). Its only authentication is the signature,
 * so signature verification + replay protection + idempotency are the money
 * guarantees: no forged activation, no double-charge bookkeeping.
 */
class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test_secret';

    private Tenant $tenant;
    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.webhook_secret' => self::SECRET]);

        $this->tenant = Tenant::create([
            'name'      => 'Paying School',
            'email'     => 'admin@paying.test',
            'subdomain' => 'paying',
            'plan'      => 'free',
            'status'    => 'active',
        ]);

        // Plans are seeded by migration (Shikshara Free/Lite/Pro/Max), so reuse
        // the seeded 'pro' plan rather than inserting a colliding slug.
        $this->plan = Plan::firstOrCreate(
            ['slug' => 'pro'],
            [
                'name'         => 'Shikshara Pro',
                'price'        => 4999,
                'currency'     => 'NPR',
                'period_type'  => 'months',
                'period_value' => 1,
                'is_active'    => true,
                'features'     => ['fee_management'],
            ]
        );
    }

    /** @return array{0:string,1:string} [rawPayload, signatureHeader] */
    private function sign(array $event, ?int $timestamp = null, ?string $secret = null): array
    {
        $payload   = json_encode($event);
        $timestamp = $timestamp ?? time();
        $hash      = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret ?? self::SECRET);

        return [$payload, "t={$timestamp},v1={$hash}"];
    }

    private function postWebhook(string $payload, ?string $signature): \Illuminate\Testing\TestResponse
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($signature !== null) {
            $server['HTTP_STRIPE_SIGNATURE'] = $signature;
        }

        return $this->call('POST', 'http://'.config('tenancy.central_domains')[0].'/webhooks/stripe', [], [], [], $server, $payload);
    }

    private function checkoutEvent(?string $sessionId = null): array
    {
        return [
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id'             => $sessionId ?? 'cs_test_'.uniqid(),
                'payment_status' => 'paid',
                'amount_total'   => 499900,
                'metadata'       => [
                    'tenant_id' => $this->tenant->id,
                    'plan_id'   => $this->plan->id,
                ],
            ]],
        ];
    }

    public function test_request_without_signature_is_rejected(): void
    {
        [$payload] = $this->sign($this->checkoutEvent());

        $this->postWebhook($payload, null)->assertStatus(400);

        $this->assertSame('free', $this->tenant->fresh()->plan);
    }

    public function test_request_with_invalid_signature_is_rejected(): void
    {
        [$payload] = $this->sign($this->checkoutEvent());

        $this->postWebhook($payload, 't='.time().',v1=deadbeef')->assertStatus(400);

        $this->assertSame('free', $this->tenant->fresh()->plan);
        $this->assertDatabaseCount('subscription_transactions', 0);
    }

    public function test_request_signed_with_wrong_secret_is_rejected(): void
    {
        [$payload, $sig] = $this->sign($this->checkoutEvent(), secret: 'whsec_attacker');

        $this->postWebhook($payload, $sig)->assertStatus(400);

        $this->assertSame('free', $this->tenant->fresh()->plan);
    }

    public function test_stale_timestamp_is_rejected_as_replay(): void
    {
        // 10 minutes old — beyond the 5-minute replay window.
        [$payload, $sig] = $this->sign($this->checkoutEvent(), timestamp: time() - 600);

        $this->postWebhook($payload, $sig)->assertStatus(400);

        $this->assertSame('free', $this->tenant->fresh()->plan);
    }

    public function test_valid_checkout_completed_activates_the_subscription(): void
    {
        [$payload, $sig] = $this->sign($this->checkoutEvent('cs_test_activate'));

        $this->postWebhook($payload, $sig)->assertOk();

        $tenant = $this->tenant->fresh();
        $this->assertSame('pro', $tenant->plan);
        $this->assertSame('paid', $tenant->payment_status);

        $this->assertDatabaseHas('subscription_transactions', [
            'reference_no'   => 'cs_test_activate',
            'tenant_id'      => $this->tenant->id,
            'payment_method' => 'stripe',
            'status'         => 'approved',
        ]);
    }

    public function test_duplicate_webhook_does_not_double_record_the_payment(): void
    {
        [$payload, $sig] = $this->sign($this->checkoutEvent('cs_test_dupe'));

        // Stripe retries deliver the same event id more than once.
        $this->postWebhook($payload, $sig)->assertOk();
        [$payload2, $sig2] = $this->sign($this->checkoutEvent('cs_test_dupe'));
        $this->postWebhook($payload2, $sig2)->assertOk();

        $this->assertSame(
            1,
            SubscriptionTransaction::where('reference_no', 'cs_test_dupe')->count(),
            'A retried Stripe event must not create a second transaction.'
        );
    }

    public function test_unpaid_session_does_not_activate(): void
    {
        $event = $this->checkoutEvent();
        $event['data']['object']['payment_status'] = 'unpaid';
        [$payload, $sig] = $this->sign($event);

        $this->postWebhook($payload, $sig)->assertOk();

        $this->assertSame('free', $this->tenant->fresh()->plan);
        $this->assertDatabaseCount('subscription_transactions', 0);
    }

    public function test_missing_metadata_is_rejected(): void
    {
        $event = $this->checkoutEvent();
        $event['data']['object']['metadata'] = [];
        [$payload, $sig] = $this->sign($event);

        $this->postWebhook($payload, $sig)->assertStatus(400);
    }
}
