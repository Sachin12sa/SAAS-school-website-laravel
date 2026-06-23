<?php

namespace Tests\Feature\Ai;

use App\Models\AiModelPolicy;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase 5a: AIService::chatWithTools() — the governed agentic path used by the
 * admin Copilot. It must (1) keep the full guard chain (consent/plan/limits/
 * credits) and (2) when permitted, drive the tool-calling loop and log usage.
 */
class GovernedAgenticChatTest extends TestCase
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
        $this->admin  = $this->createTenantUser($this->tenant, ['user_type' => 1]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function service(): AIService
    {
        return app(AIService::class);
    }

    private function groqAnswer(string $text): array
    {
        return [
            'model'   => 'llama-test',
            'choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => $text]]],
            'usage'   => ['prompt_tokens' => 50, 'completion_tokens' => 10],
        ];
    }

    public function test_guard_chain_blocks_when_consent_is_off(): void
    {
        // No consent set — the governed path must refuse before any provider call.
        Http::fake(['api.groq.com/*' => Http::response($this->groqAnswer('should not run'), 200)]);

        $out = $this->service()->chatWithTools(
            AIFeatures::COPILOT,
            [['role' => 'user', 'content' => 'hello']],
            $this->admin,
            true,
        );

        $this->assertFalse($out['success']);
        $this->assertStringContainsString('consent', strtolower($out['error']));
        Http::assertNothingSent();
    }

    public function test_runs_the_agentic_loop_and_logs_when_permitted(): void
    {
        SiteSetting::set('ai_consent_given', 'true');
        // Grant the Copilot feature (super-admin override path) so plan + limit
        // guards pass deterministically regardless of the seeded plan.
        TenantFeature::create([
            'tenant_id' => $this->tenant->id,
            'feature'   => AIFeatures::COPILOT,
            'expires_at' => null,
        ]);

        Http::fake(['api.groq.com/*' => Http::response($this->groqAnswer('The library closes at 5 PM.'), 200)]);

        $out = $this->service()->chatWithTools(
            AIFeatures::COPILOT,
            [['role' => 'user', 'content' => 'When does the library close?']],
            $this->admin,
            true,
        );

        $this->assertTrue($out['success']);
        $this->assertSame('The library closes at 5 PM.', $out['content']);
        $this->assertDatabaseHas('ai_usage_logs', [
            'feature_key' => 'ai_copilot',
            'status'      => 'success',
        ]);
    }

    public function test_smart_tier_routes_to_a_tool_capable_provider(): void
    {
        SiteSetting::set('ai_consent_given', 'true');
        TenantFeature::create([
            'tenant_id' => $this->tenant->id, 'feature' => AIFeatures::COPILOT, 'expires_at' => null,
        ]);
        // Make the 'standard' tier resolve to Claude (tool-capable). Policies are
        // pre-seeded with a unique provider, so steer the tier onto the existing
        // Claude row and disable the others for this tier.
        AiModelPolicy::query()->update(['enabled' => false]);
        AiModelPolicy::where('provider', 'claude')->update([
            'quality_tier' => 'standard', 'enabled' => true, 'priority' => 0, 'model_key' => 'claude-test',
        ]);
        Cache::flush(); // bestForTier() reads a cached policy list

        Http::fake(['api.anthropic.com/*' => Http::response([
            'model'       => 'claude-test',
            'stop_reason' => 'end_turn',
            'content'     => [['type' => 'text', 'text' => 'Smart answer.']],
            'usage'       => ['input_tokens' => 30, 'output_tokens' => 8],
        ], 200)]);

        $out = $this->service()->chatWithTools(
            AIFeatures::COPILOT,
            [['role' => 'user', 'content' => 'hello']],
            $this->admin,
            false,
            900,
            0.4,
            'standard', // quality tier → routes to Claude
        );

        $this->assertTrue($out['success']);
        $this->assertSame('Smart answer.', $out['content']);
        // Logged against the provider actually used (Claude), not the Groq default.
        $this->assertDatabaseHas('ai_usage_logs', [
            'feature_key' => 'ai_copilot',
            'provider'    => 'claude',
            'status'      => 'success',
        ]);
    }
}
