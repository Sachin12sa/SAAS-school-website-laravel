<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * HTTP-level isolation for the web (Blade) portal.
 *
 * SESSION_DOMAIN is shared across subdomains, so a session authenticated
 * on school A's subdomain is also presented to school B's subdomain.
 * EnsureUserBelongsToTenant must reject it there.
 */
class WebCrossTenantAccessTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = $this->createTenant('alpha');
        $this->tenantB = $this->createTenant('beta');
        $this->adminA  = $this->createTenantUser($this->tenantA);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_user_session_from_tenant_a_is_rejected_on_tenant_b_subdomain(): void
    {
        $response = $this->actingAs($this->adminA)
            ->get($this->tenantUrl($this->tenantB, '/admin/dashboard'));

        // EnsureUserBelongsToTenant logs the attempt, kills the session and
        // bounces to that school's login page.
        $response->assertRedirect();
        $this->assertStringContainsString('/admin/login', $response->headers->get('Location'));
        $this->assertGuest();
    }

    public function test_user_session_works_on_their_own_tenant_subdomain(): void
    {
        $response = $this->actingAs($this->adminA)
            ->get($this->tenantUrl($this->tenantA, '/admin/dashboard'));

        // The positive control: the same request that tenant B rejected must
        // pass the auth + tenant_auth middleware on the user's own school.
        if ($response->isRedirection()) {
            $this->assertStringNotContainsString(
                '/admin/login',
                $response->headers->get('Location'),
                'A tenant admin was bounced to login on their OWN subdomain.'
            );
        } else {
            $response->assertSuccessful();
        }
    }

    public function test_guest_is_redirected_to_login_not_served_tenant_data(): void
    {
        $response = $this->get($this->tenantUrl($this->tenantA, '/admin/dashboard'));

        // Guest must be bounced to a login page on the tenant subdomain,
        // never served the dashboard.
        $response->assertRedirect();
        $this->assertStringContainsString('/login', $response->headers->get('Location'));
        $this->assertFalse($response->isSuccessful());
    }

    public function test_tenant_routes_are_not_reachable_from_the_central_domain(): void
    {
        // PreventAccessFromCentralDomains aborts requests that hit tenant
        // routes via the central domain.
        $response = $this->actingAs($this->adminA)
            ->get('http://'.$this->centralDomain().'/admin/dashboard');

        $this->assertGreaterThanOrEqual(400, $response->getStatusCode());
    }

    public function test_authenticated_user_on_unknown_subdomain_is_rejected_not_served_data(): void
    {
        // An authenticated user (shared *.domain cookie) hitting a subdomain
        // that resolves to no tenant must be hard-rejected, never run through
        // a controller with no tenant scope.
        $response = $this->actingAs($this->adminA)
            ->get('http://ghost.'.$this->centralDomain().'/admin/dashboard');

        $response->assertNotFound();
    }

    public function test_unknown_subdomain_never_serves_a_successful_response(): void
    {
        $response = $this->get('http://ghost.'.$this->centralDomain().'/admin/dashboard');

        $this->assertFalse(
            $response->isSuccessful(),
            'A request to a non-existent school subdomain must never return 2xx.'
        );
    }

    public function test_suspended_tenant_admin_session_from_other_school_still_blocked(): void
    {
        // Belt-and-braces: cross-tenant rejection applies regardless of the
        // target school's status.
        $this->tenantB->update(['status' => 'suspended']);

        $response = $this->actingAs($this->adminA)
            ->get($this->tenantUrl($this->tenantB, '/admin/dashboard'));

        $this->assertTrue(
            $response->isRedirection() || $response->getStatusCode() >= 400,
            'Cross-tenant request to a suspended school must not return content.'
        );
    }
}
