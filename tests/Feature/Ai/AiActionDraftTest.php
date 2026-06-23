<?php

namespace Tests\Feature\Ai;

use App\Models\AiActionDraft;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\AgentRunner;
use App\Services\AI\Tools\AiToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase 3: AI WRITE actions are gated by human approval. A write tool is never
 * executed inline — it files an AiActionDraft that an admin approves (then it
 * runs through the audited registry) or rejects.
 */
class AiActionDraftTest extends TestCase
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

    private function registry(): AiToolRegistry
    {
        return app(AiToolRegistry::class);
    }

    private function noticeArgs(): array
    {
        return ['title' => 'Holiday Notice', 'message' => 'School is closed on Friday.'];
    }

    public function test_propose_files_a_pending_draft_without_executing(): void
    {
        $out = $this->registry()->propose('post_notice', $this->noticeArgs(), $this->admin);

        $this->assertTrue($out['ok']);
        $this->assertArrayHasKey('draft_id', $out);

        $this->assertDatabaseHas('ai_action_drafts', [
            'tenant_id'    => $this->tenant->id,
            'tool'         => 'post_notice',
            'status'       => 'pending',
            'requested_by' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('ai_action_logs', ['tool' => 'post_notice', 'status' => 'proposed']);
        // Nothing was posted — it only proposed.
        $this->assertDatabaseMissing('notice_boards', ['title' => 'Holiday Notice']);
    }

    public function test_approving_a_draft_executes_and_audits(): void
    {
        $draftId = $this->registry()->propose('post_notice', $this->noticeArgs(), $this->admin)['draft_id'];
        $draft   = AiActionDraft::findOrFail($draftId);

        $out = $this->registry()->approveDraft($draft, $this->admin);

        $this->assertTrue($out['ok']);
        $this->assertTrue($out['result']['posted']);
        $this->assertSame('approved', $draft->fresh()->status);

        $this->assertDatabaseHas('notice_boards', [
            'tenant_id' => $this->tenant->id,
            'title'     => 'Holiday Notice',
        ]);
        $this->assertDatabaseHas('ai_action_logs', ['tool' => 'post_notice', 'status' => 'success']);
    }

    public function test_rejecting_a_draft_does_not_execute(): void
    {
        $draftId = $this->registry()->propose('post_notice', $this->noticeArgs(), $this->admin)['draft_id'];
        $draft   = AiActionDraft::findOrFail($draftId);

        $this->registry()->rejectDraft($draft, $this->admin);

        $this->assertSame('rejected', $draft->fresh()->status);
        $this->assertDatabaseMissing('notice_boards', ['title' => 'Holiday Notice']);
    }

    public function test_non_admin_cannot_propose_a_write(): void
    {
        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $out = $this->registry()->propose('post_notice', $this->noticeArgs(), $teacher);

        $this->assertFalse($out['ok']);
        $this->assertDatabaseMissing('ai_action_drafts', ['tool' => 'post_notice']);
        $this->assertDatabaseHas('ai_action_logs', ['tool' => 'post_notice', 'status' => 'denied']);
    }

    public function test_agent_files_a_draft_for_a_write_tool_instead_of_executing(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::sequence()
                ->push([
                    'model'   => 'llama-test',
                    'choices' => [['finish_reason' => 'tool_calls', 'message' => [
                        'role'       => 'assistant',
                        'content'    => null,
                        'tool_calls' => [[
                            'id'       => 'call_1',
                            'type'     => 'function',
                            'function' => [
                                'name'      => 'post_notice',
                                'arguments' => '{"title":"Sports Day","message":"Sports day is next Friday."}',
                            ],
                        ]],
                    ]]],
                    'usage' => ['prompt_tokens' => 80, 'completion_tokens' => 15],
                ], 200)
                ->push([
                    'model'   => 'llama-test',
                    'choices' => [['finish_reason' => 'stop', 'message' => [
                        'role' => 'assistant', 'content' => "I've queued that notice for your approval.",
                    ]]],
                    'usage' => ['prompt_tokens' => 90, 'completion_tokens' => 12],
                ], 200),
        ]);

        $messages = [
            ['role' => 'system', 'content' => 'You are a school admin assistant.'],
            ['role' => 'user',   'content' => 'Post a notice about sports day next Friday.'],
        ];

        $result = app(AgentRunner::class)->run($messages, $this->admin, 'llama-test', 500, 0.5, allowWrites: true);

        $this->assertTrue($result['success']);
        // Filed as a draft, NOT posted.
        $this->assertDatabaseHas('ai_action_drafts', ['tool' => 'post_notice', 'status' => 'pending']);
        $this->assertDatabaseMissing('notice_boards', ['title' => 'Sports Day']);
    }

    public function test_admin_can_open_the_approvals_inbox(): void
    {
        tenancy()->end(); // let the HTTP request initialize its own tenant context

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/ai/action-drafts'))
            ->assertOk();
    }

    public function test_admin_can_approve_a_draft_over_http(): void
    {
        $draftId = $this->registry()->propose('post_notice', $this->noticeArgs(), $this->admin)['draft_id'];
        tenancy()->end();

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, "/admin/ai/action-drafts/{$draftId}/approve"))
            ->assertRedirect();

        $this->assertDatabaseHas('ai_action_drafts', ['id' => $draftId, 'status' => 'approved']);
        $this->assertDatabaseHas('notice_boards', ['tenant_id' => $this->tenant->id, 'title' => 'Holiday Notice']);
    }
}
