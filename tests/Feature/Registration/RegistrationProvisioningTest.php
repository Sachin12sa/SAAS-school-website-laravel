<?php

namespace Tests\Feature\Registration;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regression coverage for two school-registration bugs:
 *  1. a global unique index on users.email blocked two schools from sharing
 *     an admin/parent email and left half-provisioned (orphan) tenants;
 *  2. a failed registration submit bounced the user to the hero instead of
 *     back to the #register form.
 */
class RegistrationProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private function centralUrl(string $path): string
    {
        return 'http://'.config('tenancy.central_domains')[0].'/'.ltrim($path, '/');
    }

    private function plan(): Plan
    {
        return Plan::where('is_active', true)->first()
            ?? Plan::firstOrCreate(
                ['slug' => 'pro'],
                ['name' => 'Pro', 'price' => 1, 'currency' => 'NPR', 'period_type' => 'months',
                 'period_value' => 1, 'is_active' => true, 'features' => []]
            );
    }

    private function provisionData(array $overrides = []): array
    {
        return array_merge([
            'name'           => 'Provision School',
            'email'          => 'shared.admin@example.com',
            'subdomain'      => 'prov-one',
            'plan'           => $this->plan()->slug,
            'mobile_no'      => '9800000000',
            'city'           => 'Kathmandu',
            'admin_name'     => 'Head Admin',
            'admin_email'    => 'shared.admin@example.com',
            'admin_password' => Hash::make('secret-password'),
        ], $overrides);
    }

    // ── Fix 1: two schools may share an admin email ──────────────────────

    public function test_two_schools_can_share_an_admin_email(): void
    {
        $service = app(TenantProvisioningService::class);

        // Distinct schools (own subdomain + own contact email) but the SAME
        // person as admin — this is what the dropped global users.email index
        // was wrongly blocking.
        $a = $service->provision($this->provisionData([
            'subdomain' => 'prov-one', 'email' => 'school-one@example.com',
        ]));
        $b = $service->provision($this->provisionData([
            'subdomain' => 'prov-two', 'email' => 'school-two@example.com',
        ]));

        $this->assertNotSame($a->id, $b->id);

        $sharedAdmins = User::withoutGlobalScope('tenant')
            ->where('email', 'shared.admin@example.com')
            ->where('user_type', 1)
            ->count();

        $this->assertSame(2, $sharedAdmins, 'Both schools should get their own admin with the same email.');
    }

    // ── Fix 2: provisioning is atomic (no orphan tenant on failure) ──────

    public function test_failed_provisioning_leaves_no_orphan_tenant(): void
    {
        $service = app(TenantProvisioningService::class);

        // First school provisions fine.
        $service->provision($this->provisionData(['subdomain' => 'atomic-ok']));
        $before = Tenant::count();

        // Force a failure AFTER the tenant row is created: an over-length
        // admin email passes the (tenant_id, email) check but blows the
        // varchar(255) limit under strict mode while seeding the admin user.
        try {
            $service->provision($this->provisionData([
                'subdomain'   => 'atomic-fail',
                'admin_email' => str_repeat('a', 300).'@example.com',
            ]));
            $this->fail('Expected provisioning to throw while seeding the admin user.');
        } catch (\Throwable) {
            // expected
        }

        $this->assertSame($before, Tenant::count(), 'A failed provision must not add a tenant.');
        $this->assertSame(0, Tenant::where('subdomain', 'atomic-fail')->count(), 'The orphan tenant must be rolled back.');
    }

    // ── Fix 3: a validation failure returns to the #register form ────────

    public function test_invalid_registration_redirects_back_to_register_section(): void
    {
        $response = $this->from($this->centralUrl('/'))
            ->post($this->centralUrl('/register-school'), [
                'school_name' => 'No Phone School',
                'subdomain'   => 'no-phone',
                'admin_name'  => 'Admin',
                'admin_email' => 'admin@no-phone.example.com',
                // admin_phone missing → validation fails
                'school_type' => 'secondary',
                'plan_slug'   => $this->plan()->slug,
                'password'    => 'secret-password',
                'password_confirmation' => 'secret-password',
                'agree_terms' => '1',
            ]);

        $response->assertSessionHasErrors('admin_phone');
        $this->assertStringEndsWith('#register', (string) $response->headers->get('Location'));
    }
}
