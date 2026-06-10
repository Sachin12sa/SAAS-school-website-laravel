<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Two-tier central RBAC:
 *   - 'superadmin'      → any authenticated central admin (super_admin + support)
 *   - 'superadmin.full' → super_admin only (writes, billing, plans, admin mgmt)
 *
 * The 403 assertions are the security guarantee and are deterministic:
 * EnsureSuperAdminFull aborts before any controller runs.
 */
class SuperAdminRbacTest extends TestCase
{
    use RefreshDatabase;

    private function centralUrl(string $path): string
    {
        $central = config('tenancy.central_domains')[0];

        return 'http://'.$central.'/'.ltrim($path, '/');
    }

    private function superAdmin(): Admin
    {
        return Admin::create([
            'name'     => 'Full Super Admin',
            'email'    => 'super@platform.test',
            'password' => bcrypt('secret'),
            'role'     => 'super_admin',
        ]);
    }

    private function supportAdmin(): Admin
    {
        return Admin::create([
            'name'     => 'Support Agent',
            'email'    => 'support@platform.test',
            'password' => bcrypt('secret'),
            'role'     => 'support',
        ]);
    }

    /** Routes both roles may open (read-only platform panel). */
    public static function readOnlyRoutes(): array
    {
        return [
            'dashboard'           => ['superadmin/dashboard'],
            'schools index'       => ['superadmin/schools'],
            'subscriptions'       => ['superadmin/subscriptions'],
            'custom domains'      => ['superadmin/custom-domains'],
            'registrations'       => ['superadmin/registrations'],
            'system health'       => ['superadmin/health'],
            'support requests'    => ['superadmin/support-requests'],
        ];
    }

    /** Routes only super_admin may open (writes / billing / config). */
    public static function fullOnlyRoutes(): array
    {
        return [
            'plans'         => ['superadmin/plans'],
            'settings'      => ['superadmin/settings'],
            'admin mgmt'    => ['superadmin/admins'],
            'landing CMS'   => ['superadmin/landing-page'],
            'add-ons'       => ['superadmin/addons'],
            'ai policies'   => ['superadmin/ai-policies'],
        ];
    }

    public function test_guest_cannot_reach_the_platform_panel(): void
    {
        $response = $this->get($this->centralUrl('superadmin/dashboard'));

        $this->assertFalse($response->isSuccessful());
        $response->assertRedirect();
    }

    #[DataProvider('fullOnlyRoutes')]
    public function test_support_role_gets_403_on_full_access_routes(string $path): void
    {
        $response = $this->actingAs($this->supportAdmin(), 'admin')
            ->get($this->centralUrl($path));

        $response->assertForbidden();
    }

    #[DataProvider('fullOnlyRoutes')]
    public function test_super_admin_is_not_forbidden_on_full_access_routes(string $path): void
    {
        $response = $this->actingAs($this->superAdmin(), 'admin')
            ->get($this->centralUrl($path));

        $this->assertNotSame(403, $response->getStatusCode(), "super_admin was forbidden on {$path}");
        $this->assertNotSame(401, $response->getStatusCode());
    }

    #[DataProvider('readOnlyRoutes')]
    public function test_support_role_is_not_forbidden_on_read_only_routes(string $path): void
    {
        $response = $this->actingAs($this->supportAdmin(), 'admin')
            ->get($this->centralUrl($path));

        $this->assertNotSame(403, $response->getStatusCode(), "support was forbidden on read-only {$path}");
        $this->assertNotSame(401, $response->getStatusCode());
    }

    #[DataProvider('readOnlyRoutes')]
    public function test_super_admin_can_open_read_only_routes(string $path): void
    {
        $response = $this->actingAs($this->superAdmin(), 'admin')
            ->get($this->centralUrl($path));

        $this->assertNotSame(403, $response->getStatusCode());
        $this->assertNotSame(401, $response->getStatusCode());
    }
}
