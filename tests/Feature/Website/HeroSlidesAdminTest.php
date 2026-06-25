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
 * The homepage hero slider (Template 1's auto-rotating carousel) is managed from
 * the Page Heroes admin — the home of all hero content. Template 2 uses a single
 * immersive hero, so the panel points to the Home hero row instead.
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

    public function test_template_1_page_heroes_shows_hero_slides_manager(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs1', 'template_1');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, '/admin/frontend/heroes'));

        $res->assertOk();
        $res->assertSee('Hero Slides');
        $res->assertSee('Add a hero slide');
        $res->assertSee('name="btn_text_1"', false);     // per-slide editing inline
    }

    public function test_template_2_page_heroes_shows_single_hero_note(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs2', 'template_2');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, '/admin/frontend/heroes'));

        $res->assertOk();
        $res->assertSee('Single hero');
        $res->assertSee('single immersive hero');
        $res->assertDontSee('Add a hero slide');
    }

    public function test_hero_slides_panel_is_gone_from_homepage_blocks(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs4', 'template_1');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, '/admin/frontend/homepage-blocks'));

        $res->assertOk();
        $res->assertDontSee('Add a hero slide');           // moved to Page Heroes
    }

    public function test_can_add_a_hero_slide_from_page_heroes(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs3', 'template_1');

        $this->actingAs($admin)
            ->from($this->tenantUrl($tenant, '/admin/frontend/heroes'))
            ->post($this->tenantUrl($tenant, '/admin/frontend/sliders'), [
                'title'       => 'Admissions Open',
                'description' => 'Join our community of learners.',
                'btn_text_1'  => 'Apply Now',
                'btn_url_1'   => '/admissions',
                'position'    => 'left',
            ])
            ->assertRedirect($this->tenantUrl($tenant, '/admin/frontend/heroes')); // back() to Page Heroes

        $this->assertSame(
            1,
            CmsSlider::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('title', 'Admissions Open')->count()
        );
    }
}
