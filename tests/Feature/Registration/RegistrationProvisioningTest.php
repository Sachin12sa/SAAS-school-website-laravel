<?php

namespace Tests\Feature\Registration;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Regression coverage for the school-registration / provisioning rules:
 *  1. school-admin emails are unique system-wide (landing-page login routing),
 *     but non-admin users (parents/students) may share an email across schools;
 *  2. provisioning is atomic — a failure leaves no orphan tenant;
 *  3. the unified landing login routes to the correct school by password;
 *  4. a failed registration submit returns to the #register form.
 */
class RegistrationProvisioningTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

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

    // ── Admin emails are unique system-wide ──────────────────────────────

    public function test_two_schools_cannot_share_an_admin_email(): void
    {
        $service = app(TenantProvisioningService::class);

        $service->provision($this->provisionData([
            'subdomain' => 'prov-one', 'email' => 'school-one@example.com',
        ]));

        $before = Tenant::count();

        try {
            $service->provision($this->provisionData([
                'subdomain' => 'prov-two', 'email' => 'school-two@example.com',
            ]));
            $this->fail('A second school with the same admin email should be refused.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('already exists', $e->getMessage());
        }

        $this->assertSame($before, Tenant::count(), 'The refused school must not be created.');
    }

    // ── Non-admins (parents/students) may share an email ─────────────────

    public function test_two_schools_can_share_a_non_admin_email(): void
    {
        $service = app(TenantProvisioningService::class);

        $a = $service->provision($this->provisionData([
            'subdomain' => 'pa', 'email' => 'school-a@example.com', 'admin_email' => 'admin-a@example.com',
        ]));
        $b = $service->provision($this->provisionData([
            'subdomain' => 'pb', 'email' => 'school-b@example.com', 'admin_email' => 'admin-b@example.com',
        ]));

        foreach ([$a, $b] as $tenant) {
            User::create([
                'tenant_id' => $tenant->id, 'user_type' => 4,
                'name' => 'Parent', 'email' => 'parent@example.com',
                'username' => 'par-'.$tenant->id, 'password' => Hash::make('secret'),
                'status' => 1, 'is_delete' => 0,
            ]);
        }

        $this->assertSame(2, User::withoutGlobalScope('tenant')
            ->where('user_type', 4)->where('email', 'parent@example.com')->count());
    }

    // ── Unified landing login routes to the right school by password ─────

    public function test_unified_login_routes_to_the_school_whose_password_matches(): void
    {
        $a = $this->createTenant('route-a');
        $b = $this->createTenant('route-b');

        foreach ([[$a, 'passwordA1'], [$b, 'passwordB2']] as [$tenant, $pw]) {
            User::create([
                'tenant_id' => $tenant->id, 'user_type' => 1,
                'name' => 'Admin', 'email' => 'dup@example.com',
                'username' => 'adm-'.$tenant->id, 'password' => Hash::make($pw),
                'status' => 1, 'is_delete' => 0,
            ]);
        }

        $response = $this->post($this->centralUrl('/login'), [
            'email' => 'dup@example.com', 'password' => 'passwordB2',
        ]);

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('route-b', $location);
        $this->assertStringNotContainsString('route-a', $location);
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
