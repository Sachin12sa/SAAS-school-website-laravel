<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Mobile API isolation. Sanctum tokens are stored centrally, so the same
 * Bearer token can be presented to any school's subdomain — the tenancy
 * scope on User must make token resolution fail outside the issuing school.
 */
class ApiCrossTenantAccessTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $userA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = $this->createTenant('alpha');
        $this->tenantB = $this->createTenant('beta');

        $this->userA = $this->createTenantUser($this->tenantA, [
            'email'    => 'admin@alpha-school.test',
            'password' => bcrypt('secret-password'),
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function loginAndGetToken(Tenant $tenant, string $email, string $password): ?string
    {
        $response = $this->postJson($this->tenantUrl($tenant, '/api/v1/auth/login'), [
            'login'       => $email,
            'password'    => $password,
            'device_name' => 'phpunit-device',
        ]);

        return $response->json('data.token');
    }

    public function test_login_succeeds_on_the_users_own_school_subdomain(): void
    {
        $token = $this->loginAndGetToken($this->tenantA, 'admin@alpha-school.test', 'secret-password');

        $this->assertNotNull($token, 'API login on the user\'s own school must issue a token.');
    }

    public function test_login_fails_on_another_schools_subdomain_with_valid_credentials(): void
    {
        // Same credentials, wrong school: the scoped User lookup must not
        // find the account, so no token may ever be issued.
        $response = $this->postJson($this->tenantUrl($this->tenantB, '/api/v1/auth/login'), [
            'login'       => 'admin@alpha-school.test',
            'password'    => 'secret-password',
            'device_name' => 'phpunit-device',
        ]);

        $response->assertStatus(401);
    }

    public function test_token_works_on_the_issuing_school(): void
    {
        $token = $this->loginAndGetToken($this->tenantA, 'admin@alpha-school.test', 'secret-password');

        $response = $this->withToken($token)
            ->getJson($this->tenantUrl($this->tenantA, '/api/v1/me'));

        $response->assertOk();
        $this->assertSame('admin@alpha-school.test', $response->json('data.email'));
    }

    public function test_token_from_tenant_a_is_rejected_on_tenant_b(): void
    {
        $token = $this->loginAndGetToken($this->tenantA, 'admin@alpha-school.test', 'secret-password');

        $response = $this->withToken($token)
            ->getJson($this->tenantUrl($this->tenantB, '/api/v1/me'));

        $response->assertStatus(401);
    }

    public function test_token_from_tenant_a_cannot_list_tenant_b_students(): void
    {
        $studentB = $this->createTenantUser($this->tenantB, [
            'user_type' => 3,
            'name'      => 'Beta Student',
        ]);

        $token = $this->loginAndGetToken($this->tenantA, 'admin@alpha-school.test', 'secret-password');

        $response = $this->withToken($token)
            ->getJson($this->tenantUrl($this->tenantB, '/api/v1/students'));

        $response->assertStatus(401);
        $this->assertStringNotContainsString('Beta Student', $response->getContent());
    }

    public function test_api_requests_without_token_are_rejected(): void
    {
        $this->getJson($this->tenantUrl($this->tenantA, '/api/v1/me'))
            ->assertStatus(401);

        $this->getJson($this->tenantUrl($this->tenantA, '/api/v1/students'))
            ->assertStatus(401);
    }
}
