<?php

namespace App\Services\AI;

use App\Models\User;
use App\Services\AI\Providers\AIProviderInterface;
use App\Services\AI\Providers\GroqProvider;
use App\Services\AI\Providers\SupportsToolCalling;
use App\Services\AI\Tools\AiToolRegistry;

/**
 * Phase 2 agentic loop: LLM ↔ tools.
 *
 * Advertises the registry's READ-ONLY tools to the model, and when the model
 * asks to call one, runs it through AiToolRegistry::run() (authorize → execute →
 * audit), feeds the result back, and repeats until the model produces a final
 * answer or the step budget is hit.
 *
 * Only read-only tools are exposed here — this runs the all-roles chatbot, which
 * must never mutate data. Write tools belong behind the approval pipeline
 * (Phase 3), not in a student-facing loop. Authorization is enforced per call by
 * the registry from the SESSION user, so a prompt-injected tool call still can't
 * exceed that user's own permissions.
 */
class AgentRunner
{
    /** Max LLM↔tool round-trips before we force a final answer. */
    private const MAX_STEPS = 3;

    public function __construct(private readonly AiToolRegistry $registry) {}

    /**
     * @param  array  $messages  OpenAI-style messages (system + history + user)
     * @return array{success: bool, content?: string, error?: string,
     *               promptTokens: int, completionTokens: int, model: string,
     *               toolsUsed: array<int,string>}
     */
    public function run(array $messages, User $user, string $model, int $maxTokens, float $temperature = 0.5, bool $allowWrites = false, ?AIProviderInterface $provider = null): array
    {
        $provider = $provider ?? new GroqProvider();

        // Provider can't do tools → fall back to a single plain answer (graceful).
        if (! $provider instanceof SupportsToolCalling) {
            $resp = $provider->chat($messages, $model, $maxTokens, $temperature);
            return [
                'success'          => $resp->success,
                'content'          => $resp->content,
                'error'            => $resp->error,
                'promptTokens'     => $resp->promptTokens,
                'completionTokens' => $resp->completionTokens,
                'model'            => $resp->model,
                'toolsUsed'        => [],
            ];
        }

        $tools = $this->toolSchemas($allowWrites);

        $promptTokens = 0;
        $completionTokens = 0;
        $usedModel = $model;
        $toolsUsed = [];

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $resp = $provider->chatWithTools($messages, $model, $maxTokens, $temperature, $tools);

            if (! ($resp['ok'] ?? false)) {
                // The provider rejected the tool-enabled turn — most often because the
                // model emitted tool arguments its schema validator refused (e.g. a
                // string where an integer was declared, or a malformed call on a plain
                // greeting). Never surface that to the user: retry once WITHOUT tools so
                // they still get a normal answer.
                if (! empty($tools)) {
                    $plain = $provider->chatWithTools($messages, $model, $maxTokens, $temperature, []);
                    if ($plain['ok'] ?? false) {
                        return [
                            'success'          => true,
                            'content'          => (string) ($plain['message']['content'] ?? ''),
                            'promptTokens'     => $promptTokens + (int) ($plain['promptTokens'] ?? 0),
                            'completionTokens' => $completionTokens + (int) ($plain['completionTokens'] ?? 0),
                            'model'            => $plain['model'] ?? $usedModel,
                            'toolsUsed'        => $toolsUsed,
                        ];
                    }
                }

                return $this->fail($resp['error'] ?? 'AI request failed', $promptTokens, $completionTokens, $usedModel, $toolsUsed);
            }

            $promptTokens     += (int) ($resp['promptTokens'] ?? 0);
            $completionTokens += (int) ($resp['completionTokens'] ?? 0);
            $usedModel         = $resp['model'] ?? $usedModel;

            $message    = $resp['message'] ?? ['role' => 'assistant', 'content' => ''];
            $messages[] = $message;                  // keep the assistant turn in context
            $toolCalls  = $message['tool_calls'] ?? [];

            // No tool calls → this is the final answer.
            if (empty($toolCalls)) {
                return [
                    'success'          => true,
                    'content'          => (string) ($message['content'] ?? ''),
                    'promptTokens'     => $promptTokens,
                    'completionTokens' => $completionTokens,
                    'model'            => $usedModel,
                    'toolsUsed'        => $toolsUsed,
                ];
            }

            // Execute each requested tool through the audited chokepoint.
            foreach ($toolCalls as $call) {
                $name = $call['function']['name'] ?? '';
                $args = json_decode($call['function']['arguments'] ?? '{}', true);
                $args = is_array($args) ? $args : [];
                $toolsUsed[] = $name;

                $tool = $this->registry->get($name);

                if ($tool && $tool->isWrite()) {
                    // Writes never execute inline: with approvals on they become a
                    // draft, otherwise they are refused (defense in depth — the
                    // read-only bot also never advertises them).
                    $outcome = $allowWrites
                        ? $this->registry->propose($name, $args, $user, $args['title'] ?? null)
                        : ['ok' => false, 'error' => 'Write actions are not permitted here.'];
                } else {
                    $outcome = $this->registry->run($name, $args, $user);
                }

                $content = $outcome['ok']
                    ? ($outcome['result'] ?? ['status' => $outcome['message'] ?? 'done'])
                    : ['error' => $outcome['error']];

                $messages[] = [
                    'role'         => 'tool',
                    'tool_call_id' => $call['id'] ?? $name,
                    'content'      => json_encode($content),
                ];
            }
        }

        // Step budget exhausted — one final pass WITHOUT tools to force an answer.
        $final = $provider->chatWithTools($messages, $model, $maxTokens, $temperature, []);
        if (! ($final['ok'] ?? false)) {
            return $this->fail($final['error'] ?? 'AI request failed', $promptTokens, $completionTokens, $usedModel, $toolsUsed);
        }

        return [
            'success'          => true,
            'content'          => (string) ($final['message']['content'] ?? ''),
            'promptTokens'     => $promptTokens + (int) ($final['promptTokens'] ?? 0),
            'completionTokens' => $completionTokens + (int) ($final['completionTokens'] ?? 0),
            'model'            => $final['model'] ?? $usedModel,
            'toolsUsed'        => $toolsUsed,
        ];
    }

    /**
     * OpenAI function-tool schemas. Write tools are advertised only when approvals
     * are enabled — so a write becomes a draft, never a direct mutation.
     */
    private function toolSchemas(bool $allowWrites): array
    {
        $schemas = [];
        foreach ($this->registry->all() as $tool) {
            if ($tool->isWrite() && ! $allowWrites) {
                continue;
            }
            $schemas[] = [
                'type'     => 'function',
                'function' => [
                    'name'        => $tool->name(),
                    'description' => $tool->description(),
                    'parameters'  => $tool->parameters(),
                ],
            ];
        }

        return $schemas;
    }

    private function fail(string $error, int $pt, int $ct, string $model, array $toolsUsed): array
    {
        return [
            'success'          => false,
            'error'            => $error,
            'promptTokens'     => $pt,
            'completionTokens' => $ct,
            'model'            => $model,
            'toolsUsed'        => $toolsUsed,
        ];
    }
}
