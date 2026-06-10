<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The core data-security guarantee: HasTenantScope must make it impossible
 * for any query executed inside tenant A's context to read or write
 * tenant B's rows.
 */
class TenantScopeModelTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $userA;
    private User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = $this->createTenant('alpha');
        $this->tenantB = $this->createTenant('beta');

        $this->userA = $this->createTenantUser($this->tenantA, ['name' => 'Alpha Admin']);
        $this->userB = $this->createTenantUser($this->tenantB, ['name' => 'Beta Admin']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_creating_a_model_inside_tenant_context_auto_assigns_tenant_id(): void
    {
        tenancy()->initialize($this->tenantA);

        $user = User::create([
            'name'      => 'Created Without Tenant Id',
            'email'     => 'auto-scope@example.com',
            'password'  => bcrypt('secret'),
            'user_type' => 3,
            'status'    => 1,
        ]);

        $this->assertSame($this->tenantA->id, $user->tenant_id);
    }

    public function test_queries_only_return_rows_belonging_to_the_initialized_tenant(): void
    {
        tenancy()->initialize($this->tenantA);

        $emails = User::pluck('email');

        $this->assertTrue($emails->contains($this->userA->email));
        $this->assertFalse($emails->contains($this->userB->email));
    }

    public function test_find_by_id_cannot_fetch_another_tenants_row(): void
    {
        tenancy()->initialize($this->tenantA);

        $this->assertNull(User::find($this->userB->id));
        $this->assertNotNull(User::find($this->userA->id));
    }

    public function test_mass_update_cannot_touch_another_tenants_rows(): void
    {
        tenancy()->initialize($this->tenantA);
        User::query()->update(['name' => 'Hacked By Tenant A']);
        tenancy()->end();

        $this->assertSame('Hacked By Tenant A', $this->userA->fresh()->name);
        $this->assertSame('Beta Admin', $this->userB->fresh()->name);
    }

    public function test_mass_delete_cannot_touch_another_tenants_rows(): void
    {
        tenancy()->initialize($this->tenantA);
        User::query()->delete();
        tenancy()->end();

        $this->assertDatabaseMissing('users', ['id' => $this->userA->id]);
        $this->assertDatabaseHas('users', ['id' => $this->userB->id]);
    }

    public function test_switching_tenants_switches_the_visible_rows(): void
    {
        tenancy()->initialize($this->tenantA);
        $this->assertNotNull(User::find($this->userA->id));
        tenancy()->end();

        tenancy()->initialize($this->tenantB);
        $this->assertNull(User::find($this->userA->id));
        $this->assertNotNull(User::find($this->userB->id));
    }

    public function test_central_context_sees_all_tenants_rows(): void
    {
        // Documented behavior: with no tenancy initialized (super admin panel),
        // the global scope is inactive so cross-tenant aggregation works.
        $this->assertNotNull(User::find($this->userA->id));
        $this->assertNotNull(User::find($this->userB->id));
    }

    public function test_all_tenants_escape_hatch_bypasses_the_scope_explicitly(): void
    {
        tenancy()->initialize($this->tenantA);

        $emails = User::allTenants()->pluck('email');

        $this->assertTrue($emails->contains($this->userA->email));
        $this->assertTrue($emails->contains($this->userB->email));
    }
}
