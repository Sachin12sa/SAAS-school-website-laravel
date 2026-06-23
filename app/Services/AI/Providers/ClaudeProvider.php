<?php

namespace App\Services\AI\Providers;

use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Anthropic Claude provider — the default AI backend for Shikshara.
 *
 * API docs: https://docs.anthropic.com/en/api/messages
 * Pricing:  https://www.anthropic.com/pricing (update constants when pricing changes)
 *
 * This class must NEVER throw. All exceptions are caught and returned
 * as AIResponse::failure() so AIService always gets a predictable value object.
 */
class ClaudeProvider implements AIProviderInterface, SupportsToolCalling
{
    /**
     * claude-3-5-haiku-20241022 pricing in USD per token.
     * Haiku: $0.80 input / $4.00 output per 1M tokens.
     * Update these if Anthropic changes pricing.
     */
    private const INPUT_COST_PER_TOKEN  = 0.0000008;   // $0.80 per 1M input tokens
    private const OUTPUT_COST_PER_TOKEN = 0.000004;    // $4.00 per 1M output tokens

    /** HTTP timeout in seconds — generous enough for large completions. */
    private const TIMEOUT_SECONDS = 60;

    private const API_URL = 'https://api.anthropic.com/v1/messages';

    // ── AIProviderInterface ───────────────────────────────────────────────────

    public function generate(AIRequest $request): AIResponse
    {
        $startNs = hrtime(true);

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'x-api-key'         => config('services.claude.key'),
                    'anthropic-version' => config('services.claude.version', '2023-06-01'),
                    'Content-Type'      => 'application/json',
                ])
                ->post(self::API_URL, [
                    'model'      => $request->model,
                    'max_tokens' => $request->maxTokens,
                    'temperature' => $request->temperature,
                    'system'     => $request->systemPrompt,
                    'messages'   => [
                        ['role' => 'user', 'content' => $request->userPrompt],
                    ],
                ]);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            // ── HTTP-level failure (4xx / 5xx) ───────────────────────────────
            if ($response->failed()) {
                $errorBody = $response->json('error.message', 'HTTP ' . $response->status());

                Log::warning('ClaudeProvider: HTTP failure', [
                    'status'  => $response->status(),
                    'error'   => $errorBody,
                    'model'   => $request->model,
                ]);

                return AIResponse::failure(
                    error:      'Claude API error: ' . $errorBody,
                    provider:   $this->name(),
                    model:      $request->model,
                    durationMs: $durationMs,
                );
            }

            // ── Parse successful response ─────────────────────────────────────
            $data             = $response->json();
            $inputTokens      = $data['usage']['input_tokens']  ?? 0;
            $outputTokens     = $data['usage']['output_tokens'] ?? 0;
            $generatedContent = $data['content'][0]['text']     ?? '';

            return new AIResponse(
                success:          true,
                content:          $generatedContent,
                promptTokens:     $inputTokens,
                completionTokens: $outputTokens,
                provider:         $this->name(),
                model:            $data['model'] ?? $request->model,
                costUsd:          $this->calculateCost($inputTokens, $outputTokens),
                durationMs:       $durationMs,
            );

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('ClaudeProvider: connection timeout', [
                'message' => $e->getMessage(),
                'model'   => $request->model,
            ]);

            return AIResponse::failure(
                error:      'Claude API connection timeout. Please try again.',
                provider:   $this->name(),
                model:      $request->model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );

        } catch (\Throwable $e) {
            Log::error('ClaudeProvider: unexpected error', [
                'message' => $e->getMessage(),
                'class'   => get_class($e),
                'model'   => $request->model,
            ]);

            return AIResponse::failure(
                error:      'Unexpected error: ' . $e->getMessage(),
                provider:   $this->name(),
                model:      $request->model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        }
    }

    /**
     * Multi-turn conversation for Claude.
     *
     * Claude's API requires the system prompt as a top-level `system` field —
     * it does NOT support role:system inside the messages array.
     * We extract the first system message and pass the rest as messages[].
     */
    public function chat(array $messages, string $model, int $maxTokens, float $temperature): AIResponse
    {
        $startNs = hrtime(true);

        try {
            // Extract system message (first message with role=system).
            $systemContent = '';
            $chatMessages  = [];

            foreach ($messages as $msg) {
                if (($msg['role'] ?? '') === 'system' && $systemContent === '') {
                    $systemContent = $msg['content'] ?? '';
                } else {
                    $chatMessages[] = $msg;
                }
            }

            $payload = [
                'model'      => $model,
                'max_tokens' => $maxTokens,
                'temperature' => $temperature,
                'messages'   => $chatMessages,
            ];

            if ($systemContent !== '') {
                $payload['system'] = $systemContent;
            }

            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'x-api-key'         => config('services.claude.key'),
                    'anthropic-version' => config('services.claude.version', '2023-06-01'),
                    'Content-Type'      => 'application/json',
                ])
                ->post(self::API_URL, $payload);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            if ($response->failed()) {
                $errorBody = $response->json('error.message', 'HTTP ' . $response->status());
                Log::warning('ClaudeProvider::chat HTTP failure', ['status' => $response->status(), 'error' => $errorBody]);

                return AIResponse::failure(
                    error:      'Claude API error: ' . $errorBody,
                    provider:   $this->name(),
                    model:      $model,
                    durationMs: $durationMs,
                );
            }

            $data         = $response->json();
            $inputTokens  = $data['usage']['input_tokens']  ?? 0;
            $outputTokens = $data['usage']['output_tokens'] ?? 0;

            return new AIResponse(
                success:          true,
                content:          $data['content'][0]['text'] ?? '',
                promptTokens:     $inputTokens,
                completionTokens: $outputTokens,
                provider:         $this->name(),
                model:            $data['model'] ?? $model,
                costUsd:          $this->calculateCost($inputTokens, $outputTokens),
                durationMs:       $durationMs,
            );

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return AIResponse::failure(
                error:      'Claude API connection timeout. Please try again.',
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        } catch (\Throwable $e) {
            Log::error('ClaudeProvider::chat unexpected error', ['message' => $e->getMessage()]);
            return AIResponse::failure(
                error:      'Unexpected error: ' . $e->getMessage(),
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        }
    }

    /**
     * Tool-calling turn for Claude. Accepts/returns the OpenAI shape so
     * AgentRunner stays provider-agnostic — it translates the messages + tools
     * to Anthropic's format and the response (content blocks / tool_use) back.
     */
    public function chatWithTools(array $messages, string $model, int $maxTokens, float $temperature, array $tools = []): array
    {
        $startNs = hrtime(true);

        try {
            [$system, $claudeMessages] = $this->toClaudeMessages($messages);

            $payload = [
                'model'       => $model,
                'max_tokens'  => $maxTokens,
                'temperature' => $temperature,
                'messages'    => $claudeMessages,
            ];
            if ($system !== '') {
                $payload['system'] = $system;
            }
            if (! empty($tools)) {
                $payload['tools'] = array_map(fn ($t) => [
                    'name'         => $t['function']['name'] ?? '',
                    'description'  => $t['function']['description'] ?? '',
                    'input_schema' => $t['function']['parameters'] ?? ['type' => 'object', 'properties' => new \stdClass()],
                ], $tools);
            }

            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'x-api-key'         => config('services.claude.key'),
                    'anthropic-version' => config('services.claude.version', '2023-06-01'),
                    'Content-Type'      => 'application/json',
                ])
                ->post(self::API_URL, $payload);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            if ($response->failed()) {
                return [
                    'ok'         => false,
                    'error'      => $response->json('error.message', 'HTTP ' . $response->status()),
                    'durationMs' => $durationMs,
                ];
            }

            $data = $response->json();

            // Translate Claude content blocks → OpenAI-shaped assistant message.
            $text = '';
            $toolCalls = [];
            foreach (($data['content'] ?? []) as $block) {
                $type = $block['type'] ?? '';
                if ($type === 'text') {
                    $text .= $block['text'] ?? '';
                } elseif ($type === 'tool_use') {
                    $toolCalls[] = [
                        'id'       => $block['id'] ?? '',
                        'type'     => 'function',
                        'function' => [
                            'name'      => $block['name'] ?? '',
                            'arguments' => json_encode($block['input'] ?? new \stdClass()),
                        ],
                    ];
                }
            }

            $message = ['role' => 'assistant', 'content' => $text];
            if (! empty($toolCalls)) {
                $message['tool_calls'] = $toolCalls;
            }

            return [
                'ok'               => true,
                'message'          => $message,
                'finish_reason'    => $data['stop_reason'] ?? null,
                'promptTokens'     => $data['usage']['input_tokens']  ?? 0,
                'completionTokens' => $data['usage']['output_tokens'] ?? 0,
                'model'            => $data['model'] ?? $model,
                'durationMs'       => $durationMs,
            ];
        } catch (\Throwable $e) {
            Log::warning('ClaudeProvider::chatWithTools error', ['message' => $e->getMessage()]);
            return [
                'ok'         => false,
                'error'      => 'Claude error: ' . $e->getMessage(),
                'durationMs' => (int) ((hrtime(true) - $startNs) / 1_000_000),
            ];
        }
    }

    /**
     * OpenAI-shape messages → [system, claudeMessages]. Consecutive 'tool'
     * results are merged into one Claude user message (Anthropic wants all
     * tool_result blocks for a turn together), and an assistant turn with
     * tool_calls becomes text + tool_use content blocks.
     *
     * @return array{0: string, 1: array}
     */
    private function toClaudeMessages(array $messages): array
    {
        $system = '';
        $out = [];
        $pendingToolResults = [];

        $flush = function () use (&$out, &$pendingToolResults) {
            if (! empty($pendingToolResults)) {
                $out[] = ['role' => 'user', 'content' => $pendingToolResults];
                $pendingToolResults = [];
            }
        };

        foreach ($messages as $m) {
            $role = $m['role'] ?? 'user';

            if ($role === 'system') {
                if ($system === '') {
                    $system = (string) ($m['content'] ?? '');
                }
                continue;
            }

            if ($role === 'tool') {
                $pendingToolResults[] = [
                    'type'        => 'tool_result',
                    'tool_use_id' => $m['tool_call_id'] ?? '',
                    'content'     => (string) ($m['content'] ?? ''),
                ];
                continue;
            }

            $flush(); // buffered tool results belong before the next non-tool turn

            if ($role === 'assistant' && ! empty($m['tool_calls'])) {
                $blocks = [];
                $text = (string) ($m['content'] ?? '');
                if ($text !== '') {
                    $blocks[] = ['type' => 'text', 'text' => $text];
                }
                foreach ($m['tool_calls'] as $tc) {
                    $input = json_decode($tc['function']['arguments'] ?? '{}', true);
                    $blocks[] = [
                        'type'  => 'tool_use',
                        'id'    => $tc['id'] ?? '',
                        'name'  => $tc['function']['name'] ?? '',
                        'input' => (is_array($input) && ! empty($input)) ? $input : new \stdClass(),
                    ];
                }
                $out[] = ['role' => 'assistant', 'content' => $blocks];
            } else {
                $out[] = [
                    'role'    => $role === 'assistant' ? 'assistant' : 'user',
                    'content' => (string) ($m['content'] ?? ''),
                ];
            }
        }

        $flush();

        return [$system, $out];
    }

    public function name(): string
    {
        return 'claude';
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function calculateCost(int $inputTokens, int $outputTokens): float
    {
        return ($inputTokens  * self::INPUT_COST_PER_TOKEN)
             + ($outputTokens * self::OUTPUT_COST_PER_TOKEN);
    }
}
