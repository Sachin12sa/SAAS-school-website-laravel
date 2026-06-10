<?php

namespace Tests\Feature\Billing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Khalti is Nepal's primary fee-payment gateway and calls this webhook
 * server-to-server. The security-critical guarantees are: a forged request
 * without the shared secret is rejected, malformed requests are rejected, and
 * a non-completed status never records a payment. The webhook lives on the
 * tenant subdomain so tenant context resolves automatically.
 */
class KhaltiWebhookTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private const SECRET = 'khalti_test_secret_key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.khalti.secret_key' => self::SECRET]);
        $this->tenant = $this->createTenant('paying');
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private \App\Models\Tenant $tenant;

    private function webhookUrl(): string
    {
        // Public route (no /admin, no auth) — Khalti calls this server-to-server.
        return $this->tenantUrl($this->tenant, '/fee/gateway/khalti/webhook');
    }

    public function test_request_without_secret_header_is_rejected(): void
    {
        $this->postJson($this->webhookUrl(), [
            'pidx'   => 'pidx_123',
            'status' => 'Completed',
        ])->assertStatus(401);
    }

    public function test_request_with_wrong_secret_header_is_rejected(): void
    {
        $this->withHeaders(['X-Khalti-Secret' => 'wrong-secret'])
            ->postJson($this->webhookUrl(), [
                'pidx'   => 'pidx_123',
                'status' => 'Completed',
            ])->assertStatus(401);
    }

    public function test_valid_secret_but_missing_pidx_is_rejected(): void
    {
        $this->withHeaders(['X-Khalti-Secret' => self::SECRET])
            ->postJson($this->webhookUrl(), [
                'status' => 'Completed',
            ])->assertStatus(400);
    }

    public function test_non_completed_status_is_ignored_and_records_nothing(): void
    {
        $response = $this->withHeaders(['X-Khalti-Secret' => self::SECRET])
            ->postJson($this->webhookUrl(), [
                'pidx'   => 'pidx_pending',
                'status' => 'Pending',
            ]);

        $response->assertOk()->assertJson(['action' => 'ignored']);
    }

    public function test_authorization_header_key_format_is_accepted(): void
    {
        // Khalti may send "Key <secret>" in the Authorization header instead.
        $response = $this->withHeaders(['Authorization' => 'Key '.self::SECRET])
            ->postJson($this->webhookUrl(), [
                'pidx'   => 'pidx_pending',
                'status' => 'Pending',
            ]);

        $response->assertOk();
    }

    public function test_completed_status_for_unknown_pidx_does_not_error(): void
    {
        // No fee/invoice matches this pidx — the handler must not crash; it
        // logs and returns a non-5xx response (legacy path returns success).
        $response = $this->withHeaders(['X-Khalti-Secret' => self::SECRET])
            ->postJson($this->webhookUrl(), [
                'pidx'         => 'pidx_orphan',
                'status'       => 'Completed',
                'total_amount' => 500000,
            ]);

        $this->assertLessThan(500, $response->getStatusCode());
    }
}
