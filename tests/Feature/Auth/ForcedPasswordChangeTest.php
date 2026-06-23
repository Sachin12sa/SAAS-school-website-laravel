<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Forced first-login password reset (P2.2).
 *
 * A user flagged must_change_password is bounced to their change-password page
 * until they set a new password — crucially WITHOUT a redirect loop, and without
 * being able to reach any other route. The change-password page itself must stay
 * reachable, otherwise the user is locked out.
 */
class ForcedPasswordChangeTest extends TestCase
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

    public function test_flagged_user_is_redirected_to_change_password(): void
    {
        $admin = $this->createTenantUser($this->tenant, ['must_change_password' => true]);

        $response = $this->actingAs($admin)
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('change_password', $location);
        // Must be our gate, not an auth/tenant failure bouncing to login.
        $this->assertStringNotContainsString('/login', $location);
    }

    public function test_change_password_page_itself_is_reachable_no_loop(): void
    {
        $admin = $this->createTenantUser($this->tenant, ['must_change_password' => true]);

        $response = $this->actingAs($admin)
            ->get($this->tenantUrl($this->tenant, '/admin/profile/change_password'));

        // The allow-list must let the change-password page through: it renders
        // (2xx) or, if it redirects, it must NOT redirect back to change_password
        // (which would be the lock-out loop we are guarding against).
        if ($response->isRedirection()) {
            $this->assertStringNotContainsString(
                'change_password',
                (string) $response->headers->get('Location'),
                'change-password page redirected to itself — forced-reset loop.'
            );
        } else {
            $response->assertSuccessful();
        }
    }

    public function test_unflagged_user_is_not_forced(): void
    {
        // must_change_password defaults to false.
        $admin = $this->createTenantUser($this->tenant);

        $response = $this->actingAs($admin)
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        if ($response->isRedirection()) {
            $this->assertStringNotContainsString(
                'change_password',
                (string) $response->headers->get('Location'),
                'A user without the flag was forced to change password.'
            );
        } else {
            $response->assertSuccessful();
        }
    }
}
