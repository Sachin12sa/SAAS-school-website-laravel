<?php

namespace Tests\Feature\Api;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Pins the /api/v1/staff response shape (StaffResource). A breaking change to
 * the mobile contract should fail this test.
 */
class StaffApiResourceTest extends TestCase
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

    public function test_staff_endpoint_returns_the_resource_shape(): void
    {
        $this->createTenantUser($this->tenant, [
            'email'    => 'admin@alpha.test',
            'password' => bcrypt('secret-password'),
        ]);
        $this->createTenantUser($this->tenant, [
            'user_type'     => 2,
            'name'          => 'Jane',
            'last_name'     => 'Doe',
            'staff_role'    => 'principal',
            'mobile_number' => '9800000000',
        ]);

        $token = $this->postJson($this->tenantUrl($this->tenant, '/api/v1/auth/login'), [
            'login'       => 'admin@alpha.test',
            'password'    => 'secret-password',
            'device_name' => 'phpunit',
        ])->json('data.token');

        $response = $this->withToken($token)
            ->getJson($this->tenantUrl($this->tenant, '/api/v1/staff'));

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'staff' => [
                    ['id', 'name', 'email', 'phone', 'designation', 'join_date', 'is_active', 'avatar'],
                ],
                'total',
                'current_page',
                'last_page',
            ],
        ]);
        $response->assertJsonPath('data.staff.0.name', 'Jane Doe');
        // staff_role is surfaced under the 'designation' key (renamed column).
        $response->assertJsonPath('data.staff.0.designation', 'principal');
    }
}
