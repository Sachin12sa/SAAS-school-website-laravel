<?php

namespace Tests\Feature\Website;

use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The Page Sections builder renders all layout types on BOTH templates (the
 * catalog is shared by design), but the manual "Section Style" controls are
 * only honored by Template 1 — Template 2 (Aurora) styles sections itself.
 * So the builder shows those controls on T1 and an explanatory note on T2.
 */
class PageSectionTemplateTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    /** @return array{0:Tenant,1:User} */
    private function makeTenant(string $sub, string $template): array
    {
        $tenant = $this->createTenant($sub);
        $tenant->forceFill(['website_template' => $template])->save();

        tenancy()->initialize($tenant);
        $admin = $this->createTenantUser($tenant, ['user_type' => 1]);
        TenantFeature::create(['tenant_id' => $tenant->id, 'feature' => 'website', 'expires_at' => null]);
        tenancy()->end();

        return [$tenant, $admin];
    }

    public function test_template_1_builder_shows_section_style_controls(): void
    {
        [$tenant, $admin] = $this->makeTenant('ps1', 'template_1');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, '/admin/frontend/page-section'));

        $res->assertOk();
        $res->assertSee('Template 1 — Editorial', false);
        $res->assertSee('form-control js-bg-select', false); // Background control present
        $res->assertDontSee('styles sections automatically');
    }

    public function test_template_2_builder_hides_style_controls_with_aurora_note(): void
    {
        [$tenant, $admin] = $this->makeTenant('ps2', 'template_2');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, '/admin/frontend/page-section'));

        $res->assertOk();
        $res->assertSee('Template 2 — Aurora', false);
        $res->assertSee('styles sections automatically');    // Aurora note
        $res->assertDontSee('form-control js-bg-select', false); // Background control hidden
    }
}
