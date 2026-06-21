<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Two-factor login challenge (P2.3) end-to-end on the tenant portal.
 */
class TwoFactorLoginTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private TwoFactorService $totp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        $this->totp   = new TwoFactorService();
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function makeTwoFactorAdmin(string $email): array
    {
        $secret = $this->totp->generateSecret();
        $admin = $this->createTenantUser($this->tenant, [
            'email'                   => $email,
            'password'                => 'StrongPass-2024',
            'two_factor_secret'       => $secret,
            'two_factor_confirmed_at' => now(),
        ]);

        return [$admin, $secret];
    }

    public function test_correct_password_defers_to_challenge_then_code_completes_login(): void
    {
        [$admin, $secret] = $this->makeTwoFactorAdmin('admin2fa@alpha.test');

        // Correct password — but login is NOT completed; user is sent to the challenge.
        $login = $this->post($this->tenantUrl($this->tenant, '/login'), [
            'email'    => 'admin2fa@alpha.test',
            'password' => 'StrongPass-2024',
        ]);
        $login->assertRedirect();
        $this->assertStringContainsString('two-factor-challenge', (string) $login->headers->get('Location'));
        $this->assertGuest();

        // A valid TOTP code completes the login.
        $verify = $this->post($this->tenantUrl($this->tenant, '/two-factor-challenge'), [
            'code' => $this->totp->codeAt($secret),
        ]);
        $verify->assertRedirect();
        $this->assertStringContainsString('/admin/dashboard', (string) $verify->headers->get('Location'));
        $this->assertAuthenticatedAs($admin->fresh());
    }

    public function test_wrong_code_keeps_user_out(): void
    {
        $this->makeTwoFactorAdmin('admin2fa2@alpha.test');

        $this->post($this->tenantUrl($this->tenant, '/login'), [
            'email'    => 'admin2fa2@alpha.test',
            'password' => 'StrongPass-2024',
        ]);

        $this->post($this->tenantUrl($this->tenant, '/two-factor-challenge'), ['code' => '000000']);

        $this->assertGuest();
    }

    public function test_recovery_code_completes_login_and_is_consumed(): void
    {
        $secret = $this->totp->generateSecret();
        $recovery = $this->totp->generateRecoveryCodes();
        $admin = $this->createTenantUser($this->tenant, [
            'email'                     => 'rec2fa@alpha.test',
            'password'                  => 'StrongPass-2024',
            'two_factor_secret'         => $secret,
            'two_factor_recovery_codes' => $recovery,
            'two_factor_confirmed_at'   => now(),
        ]);

        $this->post($this->tenantUrl($this->tenant, '/login'), [
            'email'    => 'rec2fa@alpha.test',
            'password' => 'StrongPass-2024',
        ]);

        $verify = $this->post($this->tenantUrl($this->tenant, '/two-factor-challenge'), [
            'recovery_code' => $recovery[0],
        ]);
        $verify->assertRedirect();
        $this->assertAuthenticatedAs($admin->fresh());

        // The used recovery code must be consumed.
        $this->assertNotContains($recovery[0], $admin->fresh()->two_factor_recovery_codes ?? []);
    }
}
