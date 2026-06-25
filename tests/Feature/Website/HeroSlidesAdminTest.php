<?php

namespace Tests\Feature\Website;

use App\Models\CmsSlider;
use App\Models\PageHero;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Any page hero (Template 1) can be a multi-slide carousel. Slides are managed
 * per page on that hero's edit page and scoped by page_slug, so one page's slides
 * never leak into another. Template 2 uses a single immersive hero (no carousel).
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

    private function aHero(Tenant $tenant, string $slug): PageHero
    {
        tenancy()->initialize($tenant);
        PageHero::ensureDefaults();
        $hero = PageHero::where('page_slug', $slug)->firstOrFail();
        tenancy()->end();

        return $hero;
    }

    public function test_template_1_hero_edit_has_per_page_slide_manager(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs1', 'template_1');
        $hero = $this->aHero($tenant, 'about');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, "/admin/frontend/heroes/{$hero->id}/edit"));

        $res->assertOk();
        $res->assertSee('More Slides');
        $res->assertSee('Add a slide to this page');
        $res->assertSee('name="page_slug" value="about"', false); // slides are scoped to THIS page
    }

    public function test_template_2_hero_edit_shows_single_hero_note(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs2', 'template_2');
        $hero = $this->aHero($tenant, 'about');

        $res = $this->actingAs($admin)->get($this->tenantUrl($tenant, "/admin/frontend/heroes/{$hero->id}/edit"));

        $res->assertOk();
        $res->assertSee('single immersive hero');
        $res->assertDontSee('Add a slide to this page');
    }

    public function test_slides_are_scoped_per_page(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs3', 'template_1');

        $this->actingAs($admin)
            ->post($this->tenantUrl($tenant, '/admin/frontend/sliders'), [
                'page_slug' => 'about', 'title' => 'About Slide', 'position' => 'left',
            ])
            ->assertRedirect();

        tenancy()->initialize($tenant);
        $this->assertSame(1, CmsSlider::forPage('about')->count(), 'Slide should attach to the about page.');
        $this->assertSame(0, CmsSlider::forPage('programs')->count(), 'It must not leak to other pages.');
        $this->assertSame(0, CmsSlider::forPage('home')->count(), 'It must not leak to home.');
        tenancy()->end();
    }

    public function test_hero_slides_are_gone_from_homepage_blocks(): void
    {
        [$tenant, $admin] = $this->makeTenant('hs4', 'template_1');

        $this->actingAs($admin)
            ->get($this->tenantUrl($tenant, '/admin/frontend/homepage-blocks'))
            ->assertOk()
            ->assertDontSee('Add a slide to this page');
    }
}
