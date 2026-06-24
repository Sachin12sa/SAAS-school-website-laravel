<?php

namespace Tests\Feature\Ai;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Regression: two admin pages used to 500.
 *  1. Smart Triggers create form crashed on the condition-less "birthday" type
 *     (Undefined array key "condition_min").
 *  2. AI Website Content generator had no view (View [...ai-generate] not found).
 */
class AiAdminPagesRenderTest extends TestCase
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

    public function test_smart_trigger_create_form_renders_including_the_condition_less_type(): void
    {
        $this->grant('smart_triggers');
        tenancy()->end();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/smart-triggers/create'))
            ->assertOk()
            ->assertSee('Birthday Wish'); // the type that used to crash the form
    }

    public function test_a_condition_less_trigger_can_be_stored_without_a_value(): void
    {
        $this->grant('smart_triggers');
        tenancy()->end();

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/smart-triggers'), [
                'name'            => 'Birthday Greetings',
                'trigger_type'    => 'birthday',
                'message_channel' => 'sms',
                'message_tone'    => 'gentle',
                // no condition_value — birthday fires automatically
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('smart_triggers', [
            'tenant_id'    => $this->tenant->id,
            'trigger_type' => 'birthday',
            'name'         => 'Birthday Greetings',
        ]);
    }

    public function test_a_conditional_trigger_still_requires_a_value(): void
    {
        $this->grant('smart_triggers');
        tenancy()->end();

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/smart-triggers'), [
                'name'            => 'Absence Alert',
                'trigger_type'    => 'absence_streak', // has a condition
                'message_channel' => 'sms',
                'message_tone'    => 'gentle',
                // condition_value omitted on purpose
            ])
            ->assertSessionHasErrors('condition_value');
    }

    public function test_website_content_generator_page_renders(): void
    {
        SiteSetting::set('ai_consent_given', 'true'); // ai.consent middleware
        $this->grant('website');           // frontend group gate (check_feature:website)
        $this->grant('ai_website_content'); // the AI feature itself
        tenancy()->end();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/frontend/ai/website-content'))
            ->assertOk()
            ->assertSee('Generate Content');
    }
}
