<?php

namespace Tests\Feature\Auth;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Enforcement of School Settings → Security → require_2fa_admin
 * (the EnsureTwoFactorWhenRequired middleware + the disable() guard).
 *
 * Opt-in enrolment and the login challenge are covered by TwoFactorLoginTest;
 * here we assert the *forcing* behaviour: admins without TOTP are parked on the
 * setup page when (and only when) their school turns the toggle on, the setup
 * page never traps itself, non-admins are left alone, and a mandated admin
 * cannot switch 2FA back off.
 */
class TwoFactorRequiredTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function require2fa(bool $on): void
    {
        // SiteSetting::set() keys the row on tenant('id'), so it needs tenant
        // context. End it afterwards so the test's HTTP request initializes
        // tenancy itself (just like a real request).
        tenancy()->initialize($this->tenant);
        SiteSetting::set('require_2fa_admin', $on ? 'true' : 'false');
        tenancy()->end();
    }

    private function admin(array $overrides = []): User
    {
        return $this->createTenantUser($this->tenant, array_merge([
            'password' => 'StrongPass-2024',
        ], $overrides));
    }

    private function enrolledAdmin(array $overrides = []): User
    {
        return $this->admin(array_merge([
            'two_factor_secret'       => (new TwoFactorService())->generateSecret(),
            'two_factor_confirmed_at' => now(),
        ], $overrides));
    }

    private function locationOf($response): string
    {
        return (string) $response->headers->get('Location');
    }

    public function test_admin_without_2fa_is_forced_to_setup_when_required(): void
    {
        $this->require2fa(true);

        $response = $this->actingAs($this->admin())
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        $response->assertRedirect();
        $this->assertStringContainsString('security/two-factor', $this->locationOf($response));
    }

    public function test_admin_with_2fa_is_not_forced(): void
    {
        $this->require2fa(true);

        $response = $this->actingAs($this->enrolledAdmin())
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        $this->assertStringNotContainsString('security/two-factor', $this->locationOf($response));
    }

    public function test_admin_without_2fa_is_not_forced_when_setting_off(): void
    {
        $this->require2fa(false);

        $response = $this->actingAs($this->admin())
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        $this->assertStringNotContainsString('security/two-factor', $this->locationOf($response));
    }

    public function test_setup_page_is_reachable_while_forced(): void
    {
        $this->require2fa(true);

        $response = $this->actingAs($this->admin())
            ->get($this->tenantUrl($this->tenant, '/security/two-factor'));

        $response->assertOk();
    }

    public function test_non_admin_is_not_forced(): void
    {
        $this->require2fa(true);

        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $response = $this->actingAs($teacher)
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        $this->assertStringNotContainsString('security/two-factor', $this->locationOf($response));
    }

    public function test_admin_cannot_disable_2fa_while_required(): void
    {
        $this->require2fa(true);
        $admin = $this->enrolledAdmin();

        $this->actingAs($admin)->post(
            $this->tenantUrl($this->tenant, '/security/two-factor/disable'),
            ['password' => 'StrongPass-2024']
        );

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_admin_can_disable_2fa_when_not_required(): void
    {
        $this->require2fa(false);
        $admin = $this->enrolledAdmin();

        $this->actingAs($admin)->post(
            $this->tenantUrl($this->tenant, '/security/two-factor/disable'),
            ['password' => 'StrongPass-2024']
        );

        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());
    }
}
