<?php

namespace Tests\Feature\Website;

use App\Models\PageHero;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The Hero editor must show only the controls the ACTIVE website template
 * actually honors:
 *   - Template 1 (editorial): badge style, overlay, stats strip, decorative rings.
 *   - Template 2 (Aurora):    hero scene + hero animation.
 * Hidden controls must never wipe a school's saved values on save.
 */
class HeroEditorTemplateTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    /** @return array{0:Tenant,1:User,2:PageHero} */
    private function makeTenant(string $sub, string $template): array
    {
        $tenant = $this->createTenant($sub);
        $tenant->forceFill(['website_template' => $template])->save();

        tenancy()->initialize($tenant);
        $admin = $this->createTenantUser($tenant, ['user_type' => 1]);
        TenantFeature::create(['tenant_id' => $tenant->id, 'feature' => 'website', 'expires_at' => null]);

        $hero = PageHero::create([
            'tenant_id'        => $tenant->id,
            'page_slug'        => 'home',
            'page_label'       => 'Home Hero',
            'heading'          => 'Welcome',
            'badge_style'      => 'white',
            'bg_overlay_style' => 'dark',
            'min_height'       => '68vh',
            'text_align'       => 'center',
            'bg_image_opacity' => 0.22,
            'template_style'   => 'aurora',
            'animation_style'  => 'reveal',
            'stats'            => [['value' => '500+', 'label' => 'Students']],
            'is_active'        => true,
        ]);
        tenancy()->end();

        return [$tenant, $admin, $hero];
    }

    public function test_template_1_editor_shows_only_template_1_controls(): void
    {
        [$tenant, $admin, $hero] = $this->makeTenant('t1school', 'template_1');

        $res = $this->actingAs($admin)
            ->get($this->tenantUrl($tenant, "/admin/frontend/heroes/{$hero->id}/edit"));

        $res->assertOk();
        $res->assertSee('Stats Strip');
        $res->assertSee('Show decorative rings');
        $res->assertSee('name="badge_style"', false);
        // Live preview renders the editorial (Template 1) skin.
        $res->assertSee('id="heroPreview"', false);
        $res->assertSee('hpv-t1', false);
        // Template 1 has its OWN hero animation set (editorial), e.g. Underline.
        $res->assertSee('name="animation_style"', false);
        $res->assertSee('value="underline"', false);
        // The Aurora scene picker and Aurora-only motions belong to Template 2.
        $res->assertDontSee('name="template_style"', false);
        $res->assertDontSee('value="orbit"', false);
    }

    public function test_template_2_editor_shows_only_template_2_controls(): void
    {
        [$tenant, $admin, $hero] = $this->makeTenant('t2school', 'template_2');

        $res = $this->actingAs($admin)
            ->get($this->tenantUrl($tenant, "/admin/frontend/heroes/{$hero->id}/edit"));

        $res->assertOk();
        $res->assertSee('name="template_style"', false);  // Hero Scene
        $res->assertSee('name="animation_style"', false); // Hero Animation
        $res->assertSee('value="orbit"', false);          // Aurora-only motion
        // Live preview renders the Aurora (Template 2) skin + scene.
        $res->assertSee('hpv-t2', false);
        $res->assertSee('hpv-scene-aurora', false);
        // Template 1 controls (incl. its editorial-only motions) are hidden on Template 2.
        $res->assertDontSee('value="underline"', false);
        $res->assertDontSee('name="stats[', false);
        $res->assertDontSee('Show decorative rings');
        $res->assertDontSee('name="badge_style"', false);
    }

    public function test_template_2_save_succeeds_and_keeps_template_1_values(): void
    {
        [$tenant, $admin, $hero] = $this->makeTenant('t2save', 'template_2');

        // A Template 2 save posts no badge_style / bg_overlay_style / stats.
        $this->actingAs($admin)
            ->put($this->tenantUrl($tenant, "/admin/frontend/heroes/{$hero->id}"), [
                'heading'          => 'Updated Heading',
                'bg_image_opacity' => 0.3,
                'min_height'       => '80vh',
                'text_align'       => 'center',
                'template_style'   => 'orbital',
                'animation_style'  => 'orbit',
                'is_active'        => 1,
            ])
            ->assertRedirect();

        $hero->refresh();
        $this->assertSame('Updated Heading', $hero->heading);
        $this->assertSame('orbital', $hero->template_style);
        $this->assertSame('orbit', $hero->animation_style);
        // Saved-but-hidden Template 1 values survive a Template 2 save.
        $this->assertSame('white', $hero->badge_style);
        $this->assertSame('dark', $hero->bg_overlay_style);
        $this->assertNotNull($hero->stats);
        $this->assertSame('500+', $hero->stats[0]['value']);
    }
}
