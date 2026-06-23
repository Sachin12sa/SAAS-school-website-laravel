<?php

namespace Tests\Feature\Ai;

use App\Services\AI\Providers\ClaudeProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ClaudeProvider::chatWithTools translates between the OpenAI tool shape (used by
 * AgentRunner) and Anthropic's native format — both directions.
 */
class ClaudeProviderToolsTest extends TestCase
{
    public function test_translates_tool_use_response_to_openai_shape(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'model'       => 'claude-test',
            'stop_reason' => 'tool_use',
            'content'     => [
                ['type' => 'text', 'text' => 'Let me check.'],
                ['type' => 'tool_use', 'id' => 'tu_1', 'name' => 'get_upcoming_exams', 'input' => ['days' => 30]],
            ],
            'usage'       => ['input_tokens' => 50, 'output_tokens' => 10],
        ], 200)]);

        $messages = [
            ['role' => 'system', 'content' => 'You are an assistant.'],
            ['role' => 'user',   'content' => 'Any exams coming up?'],
        ];
        $tools = [[
            'type'     => 'function',
            'function' => ['name' => 'get_upcoming_exams', 'description' => 'exams', 'parameters' => ['type' => 'object', 'properties' => []]],
        ]];

        $out = (new ClaudeProvider())->chatWithTools($messages, 'claude-test', 500, 0.5, $tools);

        $this->assertTrue($out['ok']);
        $this->assertSame('Let me check.', $out['message']['content']);
        $this->assertSame('get_upcoming_exams', $out['message']['tool_calls'][0]['function']['name']);
        $this->assertSame('{"days":30}', $out['message']['tool_calls'][0]['function']['arguments']);
        $this->assertSame(50, $out['promptTokens']);

        // Outbound request was translated to Anthropic format.
        Http::assertSent(function ($request) {
            $body = $request->data();
            return ($body['system'] ?? null) === 'You are an assistant.'
                && ($body['tools'][0]['name'] ?? null) === 'get_upcoming_exams'
                && isset($body['tools'][0]['input_schema'])
                && collect($body['messages'])->every(fn ($m) => ($m['role'] ?? '') !== 'system');
        });
    }

    public function test_translates_plain_text_response(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'model'       => 'claude-test',
            'stop_reason' => 'end_turn',
            'content'     => [['type' => 'text', 'text' => 'Hello there.']],
            'usage'       => ['input_tokens' => 20, 'output_tokens' => 5],
        ], 200)]);

        $out = (new ClaudeProvider())->chatWithTools([['role' => 'user', 'content' => 'hi']], 'claude-test', 200, 0.5, []);

        $this->assertTrue($out['ok']);
        $this->assertSame('Hello there.', $out['message']['content']);
        $this->assertArrayNotHasKey('tool_calls', $out['message']);
    }

    public function test_tool_result_messages_become_a_claude_user_message(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'model'       => 'claude-test',
            'stop_reason' => 'end_turn',
            'content'     => [['type' => 'text', 'text' => 'Done.']],
            'usage'       => ['input_tokens' => 10, 'output_tokens' => 2],
        ], 200)]);

        $messages = [
            ['role' => 'user', 'content' => 'check exams'],
            ['role' => 'assistant', 'content' => null, 'tool_calls' => [[
                'id' => 'tu_1', 'type' => 'function', 'function' => ['name' => 'get_upcoming_exams', 'arguments' => '{}'],
            ]]],
            ['role' => 'tool', 'tool_call_id' => 'tu_1', 'content' => '{"count":2}'],
        ];

        (new ClaudeProvider())->chatWithTools($messages, 'claude-test', 200, 0.5, []);

        Http::assertSent(function ($request) {
            $msgs = $request->data()['messages'];

            $assistant  = collect($msgs)->firstWhere('role', 'assistant');
            $hasToolUse = collect($assistant['content'] ?? [])->contains(fn ($b) => ($b['type'] ?? '') === 'tool_use');

            $userWithResult = collect($msgs)->contains(function ($m) {
                return ($m['role'] ?? '') === 'user'
                    && is_array($m['content'] ?? null)
                    && collect($m['content'])->contains(fn ($b) => ($b['type'] ?? '') === 'tool_result' && ($b['tool_use_id'] ?? '') === 'tu_1');
            });

            return $hasToolUse && $userWithResult;
        });
    }
}
