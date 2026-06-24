<?php

namespace Tests\Feature\Builders;

use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Builder Studio is the single, plan-aware hub for every "builder". It must now
 * include Document Builder + Admit Card Builder (previously only in the flat nav),
 * and only surface builders whose plan feature is enabled.
 */
class BuilderStudioTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function grant(string $feature): void
    {
        TenantFeature::create([
            'tenant_id'  => $this->tenant->id,
            'feature'    => $feature,
            'expires_at' => null,
        ]);
    }

    public function test_studio_surfaces_document_and_admit_card_builders_when_features_enabled(): void
    {
        $this->grant('certificate');   // Document Builder
        $this->grant('examination');   // Admit Card + Report Card + Exam builders
        tenancy()->end();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/builders'))
            ->assertOk()
            ->assertSee('Builder Studio')
            ->assertSee('Document Builder')
            ->assertSee('Admit Card Builder');
    }

    public function test_studio_still_renders_when_no_optional_features_are_enabled(): void
    {
        // No feature grants — gated builders drop to the locked section; the page
        // must still load (no crash), proving the gating is graceful.
        tenancy()->end();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/builders'))
            ->assertOk()
            ->assertSee('Builder Studio');
    }

    public function test_document_builder_appears_for_id_cards_only_schools(): void
    {
        $this->grant('id_cards'); // ID Cards enabled, Certificates NOT
        tenancy()->end();

        // Widened gate (certificate OR id_cards) — it must still surface, and its
        // primary "Open" points at the id-card route the school can actually reach.
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/builders'))
            ->assertOk()
            ->assertSee('Document Builder')
            ->assertSee('id_card/list');
    }
}
