<?php

namespace Tests\Feature\Website;

use App\Models\CmsSlider;
use App\Models\Page;
use App\Models\PageHero;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The public Academics / Programs landing (/academics and /programs) is driven by
 * the editable "programs" Page Hero — and renders its slide carousel when it has slides.
 */
class AcademicsHeroTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function liveTenant(string $sub): Tenant
    {
        $tenant = $this->createTenant($sub);
        tenancy()->initialize($tenant);
        TenantFeature::create(['tenant_id' => $tenant->id, 'feature' => 'website', 'expires_at' => null]);
        SiteSetting::set('cms_frontend', 'enabled'); // publish the public site
        tenancy()->end();

        return $tenant;
    }

    public function test_academics_hero_uses_editable_programs_page_hero(): void
    {
        $tenant = $this->liveTenant('ac1');
        tenancy()->initialize($tenant);
        PageHero::create([
            'tenant_id' => $tenant->id, 'page_slug' => 'programs', 'page_label' => 'Programs Hero',
            'heading' => 'Our Custom Academics', 'subheading' => 'A custom academics tagline',
            'badge_text' => 'Learn With Us', 'is_active' => true,
        ]);
        tenancy()->end();

        $res = $this->get($this->tenantUrl($tenant, '/academics'));
        $res->assertOk();
        $res->assertSee('Our Custom Academics');
        $res->assertSee('A custom academics tagline');
        $res->assertSee('Learn With Us');
    }

    public function test_programs_url_renders_the_same_editable_hero(): void
    {
        $tenant = $this->liveTenant('ac2');
        tenancy()->initialize($tenant);
        PageHero::create(['tenant_id' => $tenant->id, 'page_slug' => 'programs', 'page_label' => 'Programs Hero', 'heading' => 'Programs Hub', 'is_active' => true]);
        tenancy()->end();

        $this->get($this->tenantUrl($tenant, '/programs'))->assertOk()->assertSee('Programs Hub');
    }

    public function test_empty_slide_does_not_blank_the_hero(): void
    {
        $tenant = $this->liveTenant('ac4');
        tenancy()->initialize($tenant);
        PageHero::create([
            'tenant_id' => $tenant->id, 'page_slug' => 'programs', 'page_label' => 'Programs Hero',
            'heading' => 'Academics At Saint', 'is_active' => true,
        ]);
        // An unfinished slide (no heading) must be ignored, not override the main hero.
        CmsSlider::create([
            'tenant_id' => $tenant->id, 'page_slug' => 'programs', 'title' => '',
            'position' => 'left', 'is_active' => true, 'sort_order' => 1,
        ]);
        tenancy()->end();

        $res = $this->get($this->tenantUrl($tenant, '/academics'));
        $res->assertOk();
        $res->assertSee('Academics At Saint');          // the main hero still shows
        $res->assertDontSee('id="hero-slider"', false); // no carousel from an empty slide
    }

    public function test_academics_is_dark_on_template_2(): void
    {
        $tenant = $this->liveTenant('ac5');
        $tenant->forceFill(['website_template' => 'template_2'])->save();

        $res = $this->get($this->tenantUrl($tenant, '/academics'));
        $res->assertOk();
        $res->assertSee('#0a0e1a', false);          // dark Aurora academics background
        $res->assertDontSee('--white: #fff', false); // not the light editorial palette
    }

    public function test_academics_shows_carousel_when_programs_hero_has_slides(): void
    {
        $tenant = $this->liveTenant('ac3');
        tenancy()->initialize($tenant);
        foreach (['Slide One', 'Slide Two'] as $i => $t) {
            CmsSlider::create([
                'tenant_id' => $tenant->id, 'page_slug' => 'programs', 'title' => $t,
                'position' => 'left', 'is_active' => true, 'sort_order' => $i + 1,
            ]);
        }
        tenancy()->end();

        $res = $this->get($this->tenantUrl($tenant, '/academics'));
        $res->assertOk();
        $res->assertSee('Slide One');
        $res->assertSee('Slide Two');
        $res->assertSee('hero-slider', false);       // the slider carousel container
        $res->assertSee('id="slider-track"', false); // track present
        $res->assertSee('startAuto', false);         // the carousel JS is actually emitted
    }

    public function test_page_body_renders_on_template_1(): void
    {
        // Bug: page.blade.php read $page->body (no such column) instead of $page->content,
        // so content pages showed "This page is being updated".
        $tenant = $this->liveTenant('ac7');
        tenancy()->initialize($tenant);
        Page::create([
            'tenant_id' => $tenant->id, 'slug' => 'about', 'title' => 'About', 'is_visible' => true,
            'content' => '<h2>Our Story</h2><p>Founded in 2000 with a clear mission.</p>',
        ]);
        tenancy()->end();

        $res = $this->get($this->tenantUrl($tenant, '/about'));
        $res->assertOk();
        $res->assertSee('Our Story');
        $res->assertSee('Founded in 2000');
        $res->assertDontSee('This page is being updated');
    }

    public function test_sub_page_carousel_works_through_the_hero_partial(): void
    {
        // /about renders via PageController -> page.blade.php -> page-hero partial.
        // This is the path the user saw "not working" — verify the carousel + JS render.
        $tenant = $this->liveTenant('ac6');
        tenancy()->initialize($tenant);
        Page::create(['tenant_id' => $tenant->id, 'slug' => 'about', 'title' => 'About', 'is_visible' => true]);
        PageHero::create([
            'tenant_id' => $tenant->id, 'page_slug' => 'about', 'page_label' => 'About Hero',
            'heading' => 'About Our School', 'is_active' => true,
        ]);
        foreach (['First Slide', 'Second Slide'] as $i => $t) {
            CmsSlider::create([
                'tenant_id' => $tenant->id, 'page_slug' => 'about', 'title' => $t,
                'position' => 'left', 'is_active' => true, 'sort_order' => $i + 1,
            ]);
        }
        // A slide with only a photo/description (no heading) must still show now.
        CmsSlider::create([
            'tenant_id' => $tenant->id, 'page_slug' => 'about', 'description' => 'Caption only slide',
            'position' => 'left', 'is_active' => true, 'sort_order' => 3,
        ]);
        tenancy()->end();

        $res = $this->get($this->tenantUrl($tenant, '/about'));
        $res->assertOk();
        $res->assertSee('About Our School');         // main hero = Slide 1
        $res->assertSee('First Slide');
        $res->assertSee('Second Slide');
        $res->assertSee('Caption only slide');       // photo/description-only slide shows
        $res->assertSee('id="slider-track"', false);
        $res->assertSee('startAuto', false);         // carousel JS emitted on the partial path
    }
}
