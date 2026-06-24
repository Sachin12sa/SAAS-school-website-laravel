<?php

namespace Tests\Feature\Payroll;

use App\Models\StaffLeaveCategory;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Staff leave categories: admins can create GENERAL (all-staff) categories and
 * load a recommended starter set — so the employee leave form's dropdown is no
 * longer empty. (Previously a designation was required, blocking general ones.)
 */
class LeaveCategoryDefaultsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function grant(): void
    {
        TenantFeature::create([
            'tenant_id' => $this->tenant->id, 'feature' => 'human_resource', 'expires_at' => null,
        ]);
    }

    public function test_create_defaults_seeds_general_all_staff_categories(): void
    {
        $count = StaffLeaveCategory::createDefaults((string) $this->tenant->id);

        $this->assertSame(7, $count);
        $this->assertSame(7, StaffLeaveCategory::whereNull('designation_id')->count());

        $sick = StaffLeaveCategory::where('name', 'Sick Leave')->first();
        $this->assertNull($sick->designation_id);
        $this->assertSame('All Staff', $sick->role);
        $this->assertEquals(12, $sick->days);
    }

    public function test_create_defaults_is_idempotent(): void
    {
        StaffLeaveCategory::createDefaults((string) $this->tenant->id);
        $second = StaffLeaveCategory::createDefaults((string) $this->tenant->id);

        $this->assertSame(0, $second);
        $this->assertSame(7, StaffLeaveCategory::count());
    }

    public function test_admin_can_create_a_general_category_without_a_designation(): void
    {
        $this->grant();
        tenancy()->end();

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/payroll/leave-categories'), [
                'name' => 'Study Leave',
                'days' => 10,
                // no designation_id — general, all-staff
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('staff_leave_categories', [
            'tenant_id'      => $this->tenant->id,
            'name'           => 'Study Leave',
            'designation_id' => null,
            'role'           => 'All Staff',
        ]);
    }

    public function test_load_recommended_button_seeds_over_http(): void
    {
        $this->grant();
        tenancy()->end();

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/payroll/leave-categories/load-defaults'))
            ->assertRedirect();

        $this->assertSame(7, DB::table('staff_leave_categories')
            ->where('tenant_id', $this->tenant->id)->whereNull('designation_id')->count());
    }
}
