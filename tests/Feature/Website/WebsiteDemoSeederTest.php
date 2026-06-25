<?php

namespace Tests\Feature\Website;

use App\Models\Faq;
use App\Models\Page;
use App\Models\PageHero;
use App\Models\Testimonial;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\Website\WebsiteDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * "Load Demo Website" — fills the public school site with editable demo content
 * for every page/section, idempotently.
 */
class WebsiteDemoSeederTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->createTenantUser($this->tenant, ['user_type' => 1]); // news author
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_seeds_every_section_with_demo_content(): void
    {
        $r = (new WebsiteDemoSeeder())->seed($this->tenant->id);

        $this->assertSame(11, $r['page_heroes']);
        $this->assertSame(6, $r['pages']);
        $this->assertGreaterThan(0, $r['page_blocks']);
        $this->assertSame(4, $r['teachers']);
        $this->assertSame(6, $r['features']);
        $this->assertSame(6, $r['services']);
        $this->assertSame(3, $r['sliders']);
        $this->assertSame(6, $r['faqs']);
        $this->assertSame(3, $r['testimonials']);
        $this->assertSame(3, $r['news']);
        $this->assertSame(3, $r['events']);
        $this->assertSame(4, $r['galleries']);
        $this->assertGreaterThan(0, $r['home_blocks']);
        $this->assertGreaterThan(0, $r['programs']);

        // Content actually landed and uses the generic demo identity.
        $this->assertSame('Greenfield International School', PageHero::where('page_slug', 'home')->first()->heading);
        $this->assertStringContainsString('Our Mission', Page::where('slug', 'about')->first()->content);
        $this->assertTrue(Page::where('slug', 'contact')->exists());
        $this->assertSame(6, Faq::count());
        $this->assertSame(3, Testimonial::count());
    }

    public function test_seeds_public_nav_with_demo_pages(): void
    {
        // Run twice — the nav must include the demo pages and never duplicate them.
        (new WebsiteDemoSeeder())->seed($this->tenant->id);
        (new WebsiteDemoSeeder())->seed($this->tenant->id);

        $menu = \App\Models\Menu::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->id)->where('location', 'header')->first();
        $this->assertNotNull($menu, 'A header menu (the nav source) should exist.');

        $urls = \App\Models\MenuItem::withoutGlobalScopes()->where('menu_id', $menu->id)->pluck('url');

        foreach (['/programs', '/campus-life', '/boarding', '/transportation', '/admissions'] as $url) {
            $this->assertContains($url, $urls->all(), "The public nav should link to {$url}.");
            $this->assertSame(1, $urls->filter(fn ($u) => $u === $url)->count(), "{$url} must not be duplicated.");
        }
    }

    public function test_is_idempotent(): void
    {
        (new WebsiteDemoSeeder())->seed($this->tenant->id);
        $second = (new WebsiteDemoSeeder())->seed($this->tenant->id);

        $this->assertSame(0, $second['page_heroes']);
        $this->assertSame(0, $second['pages']);
        $this->assertSame(0, $second['features']);
        $this->assertSame(0, $second['services']);
        $this->assertSame(0, $second['sliders']);
        $this->assertSame(0, $second['faqs']);
        $this->assertSame(0, $second['testimonials']);
        $this->assertSame(0, $second['news']);
        $this->assertSame(0, $second['events']);
        $this->assertSame(0, $second['galleries']);
        $this->assertSame(0, $second['home_blocks']);
        $this->assertSame(0, $second['page_blocks']);
        $this->assertSame(0, $second['teachers']);

        // No duplication.
        $this->assertSame(11, PageHero::count());
        $this->assertSame(6, Faq::count());
    }

    public function test_load_demo_button_seeds_over_http(): void
    {
        $admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        TenantFeature::create(['tenant_id' => $this->tenant->id, 'feature' => 'website', 'expires_at' => null]);
        tenancy()->end();

        $this->actingAs($admin)
            ->post($this->tenantUrl($this->tenant, '/admin/frontend/load-demo'))
            ->assertRedirect();

        $this->assertSame(11, PageHero::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count());
    }
}
