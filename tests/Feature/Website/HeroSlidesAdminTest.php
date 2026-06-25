<?php

namespace Tests\Feature\Website;

use App\Models\CmsSlider;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The homepage hero slider (Template 1's auto-rotating carousel) is managed
 * directly from the homepage section admin. Template 2 uses a single immersive
 * hero, so the homepage admin links to the Hero editor instead.
 */
class HeroSlidesAdminTest extends TestCase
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

    public function test_template_1_homepage_admin_shows_hero_slides_manager(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs1', 'template_1');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, '/admin/frontend/homepage-blocks'));

        $res->assertOk();
        $res->assertSee('Hero Slides');
        $res->assertSee('Add a hero slide');
        $res->assertSee('name="btn_text_1"', false);     // per-slide editing inline
        $res->assertDontSee('Open Hero Editor');
    }

    public function test_template_2_homepage_admin_links_to_hero_editor(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs2', 'template_2');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, '/admin/frontend/homepage-blocks'));

        $res->assertOk();
        $res->assertSee('Open Hero Editor');
        $res->assertSee('single immersive hero');
        $res->assertDontSee('Add a hero slide');
    }

    public function test_can_add_a_hero_slide_from_the_homepage_admin(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs3', 'template_1');

        $this->actingAs($admin)
            ->from($this->tenantUrl($tenant, '/admin/frontend/homepage-blocks'))
            ->post($this->tenantUrl($tenant, '/admin/frontend/sliders'), [
                'title'       => 'Admissions Open',
                'description' => 'Join our community of learners.',
                'btn_text_1'  => 'Apply Now',
                'btn_url_1'   => '/admissions',
                'position'    => 'left',
            ])
            ->assertRedirect($this->tenantUrl($tenant, '/admin/frontend/homepage-blocks')); // back() to the homepage admin

        $this->assertSame(
            1,
            CmsSlider::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('title', 'Admissions Open')->count()
        );
    }
}
