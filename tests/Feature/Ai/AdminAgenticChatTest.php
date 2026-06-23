<?php

namespace Tests\Feature\Ai;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\Tools\AiToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase 5: admins can interactively direct the AI to propose actions through the
 * unified Shikshara chat (writes become approval drafts, never inline mutations),
 * and the read toolset is widened (fee status).
 */
class AdminAgenticChatTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant  = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin   = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->student = $this->createTenantUser($this->tenant, ['user_type' => 3]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_admin_can_propose_a_write_action_through_chat(): void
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
                                'arguments' => '{"title":"Exam Notice","message":"Exams start Monday."}',
                            ],
                        ]],
                    ]]],
                    'usage' => ['prompt_tokens' => 70, 'completion_tokens' => 10],
                ], 200)
                ->push([
                    'model'   => 'llama-test',
                    'choices' => [['finish_reason' => 'stop', 'message' => [
                        'role' => 'assistant', 'content' => "I've queued that notice for your approval.",
                    ]]],
                    'usage' => ['prompt_tokens' => 80, 'completion_tokens' => 12],
                ], 200),
        ]);

        tenancy()->end(); // the HTTP request initializes its own tenant context

        $this->actingAs($this->admin)
            ->postJson($this->tenantUrl($this->tenant, '/ai/shikshara/ask'), [
                'message' => 'Post a notice that exams start Monday.',
            ])
            ->assertOk();

        // Filed as an approval draft — NOT posted.
        $this->assertDatabaseHas('ai_action_drafts', ['tool' => 'post_notice', 'status' => 'pending']);
        $this->assertDatabaseMissing('notice_boards', ['title' => 'Exam Notice']);
    }

    public function test_fee_status_tool_reports_outstanding_dues(): void
    {
        $now = now();
        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '5', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $feeTypeId = DB::table('fee_types')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Tuition', 'amount' => 1000,
            'frequency' => 'monthly', 'status' => 1, 'is_delete' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('student_fees')->insert([
            'tenant_id' => $this->tenant->id, 'student_id' => $this->student->id,
            'class_id' => $classId, 'fee_type_id' => $feeTypeId,
            'amount' => 1000, 'final_amount' => 1000, 'paid_amount' => 200,
            'status' => 'partial', 'due_date' => $now->copy()->subDays(3)->toDateString(),
            'is_delete' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Student querying their own fee status.
        $out = app(AiToolRegistry::class)->run('get_student_fee_status', [], $this->student);

        $this->assertTrue($out['ok']);
        $this->assertSame(800.0, $out['result']['outstanding']);
        $this->assertSame('has_dues', $out['result']['status']);
    }
}
