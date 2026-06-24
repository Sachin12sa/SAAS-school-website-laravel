<?php

namespace Tests\Feature\Ai;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\AgentRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase 2 agentic loop end to end. Groq is faked to (1) ask for a tool call,
 * then (2) produce a final answer — proving AgentRunner runs the tool through
 * the audited registry and feeds the result back to the model.
 */
class AgentRunnerTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant  = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->student = $this->createTenantUser($this->tenant, ['user_type' => 3, 'name' => 'Aarav']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function groqMessage(array $message, string $finish): array
    {
        return [
            'model'   => 'llama-test',
            'choices' => [['message' => $message, 'finish_reason' => $finish]],
            'usage'   => ['prompt_tokens' => 100, 'completion_tokens' => 20],
        ];
    }

    public function test_agent_runs_tool_then_returns_final_answer(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::sequence()
                // Turn 1: the model asks to call the attendance tool.
                ->push($this->groqMessage([
                    'role'       => 'assistant',
                    'content'    => null,
                    'tool_calls' => [[
                        'id'       => 'call_1',
                        'type'     => 'function',
                        'function' => ['name' => 'get_student_attendance_summary', 'arguments' => '{}'],
                    ]],
                ], 'tool_calls'), 200)
                // Turn 2: with the tool result in context, the model answers.
                ->push($this->groqMessage([
                    'role'    => 'assistant',
                    'content' => 'Your attendance looks good this month.',
                ], 'stop'), 200),
        ]);

        $messages = [
            ['role' => 'system', 'content' => 'You are a school assistant.'],
            ['role' => 'user',   'content' => 'What is my attendance this month?'],
        ];

        $result = app(AgentRunner::class)->run($messages, $this->student, 'llama-test', 500);

        $this->assertTrue($result['success']);
        $this->assertSame('Your attendance looks good this month.', $result['content']);
        $this->assertContains('get_student_attendance_summary', $result['toolsUsed']);

        // The tool actually executed through the audited chokepoint.
        $this->assertDatabaseHas('ai_action_logs', [
            'tenant_id' => $this->tenant->id,
            'user_id'   => $this->student->id,
            'tool'      => 'get_student_attendance_summary',
            'status'    => 'success',
        ]);
    }

    public function test_agent_answers_directly_when_no_tool_is_needed(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response($this->groqMessage([
                'role'    => 'assistant',
                'content' => 'The library closes at 5 PM.',
            ], 'stop'), 200),
        ]);

        $messages = [
            ['role' => 'system', 'content' => 'You are a school assistant.'],
            ['role' => 'user',   'content' => 'When does the library close?'],
        ];

        $result = app(AgentRunner::class)->run($messages, $this->student, 'llama-test', 500);

        $this->assertTrue($result['success']);
        $this->assertSame('The library closes at 5 PM.', $result['content']);
        $this->assertSame([], $result['toolsUsed']);
    }

    /**
     * If the provider REJECTS the tool-enabled turn (e.g. Groq's strict validator
     * refuses the model's tool arguments), the user must still get a normal answer
     * — not a raw "tool call validation failed" error. AgentRunner retries once
     * without tools.
     */
    public function test_agent_recovers_with_a_plain_answer_when_a_tool_call_is_rejected(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::sequence()
                // Turn 1 (tools advertised): provider rejects the model's tool call.
                ->push([
                    'error' => ['message' => 'tool call validation failed: parameters for tool '
                        . 'get_student_attendance_summary did not match schema: errors: '
                        . '[`/student_id`: expected integer, but got string]'],
                ], 400)
                // Retry WITHOUT tools: a normal friendly answer comes back.
                ->push($this->groqMessage([
                    'role'    => 'assistant',
                    'content' => 'Hi! How can I help you today?',
                ], 'stop'), 200),
        ]);

        $messages = [
            ['role' => 'system', 'content' => 'You are a school assistant.'],
            ['role' => 'user',   'content' => 'hey'],
        ];

        $result = app(AgentRunner::class)->run($messages, $this->student, 'llama-test', 500);

        $this->assertTrue($result['success']);
        $this->assertSame('Hi! How can I help you today?', $result['content']);
        $this->assertSame(2, Http::recorded()->count()); // rejected turn + no-tools retry
    }

    /** Id params accept string OR integer so strict validators don't reject the model. */
    public function test_id_params_accept_string_or_integer(): void
    {
        $this->assertSame(['integer', 'string'],
            (new \App\Services\AI\Tools\GetStudentAttendanceSummaryTool())->parameters()['properties']['student_id']['type']);
        $this->assertSame(['integer', 'string'],
            (new \App\Services\AI\Tools\GetStudentFeeStatusTool())->parameters()['properties']['student_id']['type']);
        $this->assertSame(['integer', 'string'],
            (new \App\Services\AI\Tools\GetClassTimetableTool())->parameters()['properties']['class_id']['type']);
    }
}
