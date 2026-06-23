<?php

namespace App\Services\AI\Providers;

use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * OpenAI provider — alternative AI backend for Shikshara.
 *
 * API docs: https://platform.openai.com/docs/api-reference/chat
 * Pricing:  https://openai.com/pricing (update constants when pricing changes)
 *
 * Switch the active provider via SiteSetting 'ai_provider' = 'openai'.
 * This class must NEVER throw — all exceptions return AIResponse::failure().
 */
class OpenAIProvider implements AIProviderInterface, SupportsToolCalling
{
    /**
     * gpt-4o-mini pricing in USD per token.
     * gpt-4o-mini: $0.15 input / $0.60 output per 1M tokens.
     * Update if OpenAI changes pricing.
     */
    private const INPUT_COST_PER_TOKEN  = 0.00000015;  // $0.15 per 1M input tokens
    private const OUTPUT_COST_PER_TOKEN = 0.0000006;   // $0.60 per 1M output tokens

    /** HTTP timeout in seconds. */
    private const TIMEOUT_SECONDS = 60;

    private const API_URL = 'https://api.openai.com/v1/chat/completions';

    // ── AIProviderInterface ───────────────────────────────────────────────────

    public function generate(AIRequest $request): AIResponse
    {
        $startNs = hrtime(true);

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . config('services.openai.key'),
                    'Content-Type'  => 'application/json',
                ])
                ->post(self::API_URL, [
                    'model'       => $request->model,
                    'max_tokens'  => $request->maxTokens,
                    'temperature' => $request->temperature,
                    'messages'    => [
                        ['role' => 'system', 'content' => $request->systemPrompt],
                        ['role' => 'user',   'content' => $request->userPrompt],
                    ],
                ]);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            // ── HTTP-level failure (4xx / 5xx) ───────────────────────────────
            if ($response->failed()) {
                $errorBody = $response->json('error.message', 'HTTP ' . $response->status());

                Log::warning('OpenAIProvider: HTTP failure', [
                    'status' => $response->status(),
                    'error'  => $errorBody,
                    'model'  => $request->model,
                ]);

                return AIResponse::failure(
                    error:      'OpenAI API error: ' . $errorBody,
                    provider:   $this->name(),
                    model:      $request->model,
                    durationMs: $durationMs,
                );
            }

            // ── Parse successful response ─────────────────────────────────────
            $data             = $response->json();
            $inputTokens      = $data['usage']['prompt_tokens']     ?? 0;
            $outputTokens     = $data['usage']['completion_tokens'] ?? 0;
            $generatedContent = $data['choices'][0]['message']['content'] ?? '';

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
            Log::error('OpenAIProvider: connection timeout', [
                'message' => $e->getMessage(),
                'model'   => $request->model,
            ]);

            return AIResponse::failure(
                error:      'OpenAI API connection timeout. Please try again.',
                provider:   $this->name(),
                model:      $request->model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );

        } catch (\Throwable $e) {
            Log::error('OpenAIProvider: unexpected error', [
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
     * Multi-turn conversation — passes the messages array directly to OpenAI.
     * OpenAI natively supports role:system in the messages array.
     */
    public function chat(array $messages, string $model, int $maxTokens, float $temperature): AIResponse
    {
        $startNs = hrtime(true);

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . config('services.openai.key'),
                    'Content-Type'  => 'application/json',
                ])
                ->post(self::API_URL, [
                    'model'       => $model,
                    'max_tokens'  => $maxTokens,
                    'temperature' => $temperature,
                    'messages'    => $messages,
                ]);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            if ($response->failed()) {
                $errorBody = $response->json('error.message', 'HTTP ' . $response->status());
                Log::warning('OpenAIProvider::chat HTTP failure', ['status' => $response->status(), 'error' => $errorBody]);

                return AIResponse::failure(
                    error:      'OpenAI API error: ' . $errorBody,
                    provider:   $this->name(),
                    model:      $model,
                    durationMs: $durationMs,
                );
            }

            $data = $response->json();
            $inputTokens  = $data['usage']['prompt_tokens']     ?? 0;
            $outputTokens = $data['usage']['completion_tokens'] ?? 0;

            return new AIResponse(
                success:          true,
                content:          $data['choices'][0]['message']['content'] ?? '',
                promptTokens:     $inputTokens,
                completionTokens: $outputTokens,
                provider:         $this->name(),
                model:            $data['model'] ?? $model,
                costUsd:          $this->calculateCost($inputTokens, $outputTokens),
                durationMs:       $durationMs,
            );

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return AIResponse::failure(
                error:      'OpenAI API connection timeout. Please try again.',
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        } catch (\Throwable $e) {
            Log::error('OpenAIProvider::chat unexpected error', ['message' => $e->getMessage()]);
            return AIResponse::failure(
                error:      'Unexpected error: ' . $e->getMessage(),
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        }
    }

    /** Tool-calling turn (OpenAI-native format). Mirrors GroqProvider::chatWithTools. */
    public function chatWithTools(array $messages, string $model, int $maxTokens, float $temperature, array $tools = []): array
    {
        $startNs = hrtime(true);

        try {
            $payload = [
                'model'       => $model,
                'max_tokens'  => $maxTokens,
                'temperature' => $temperature,
                'messages'    => $messages,
            ];
            if (! empty($tools)) {
                $payload['tools']       = $tools;
                $payload['tool_choice'] = 'auto';
            }

            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . config('services.openai.key'),
                    'Content-Type'  => 'application/json',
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

            return [
                'ok'               => true,
                'message'          => $data['choices'][0]['message'] ?? ['role' => 'assistant', 'content' => ''],
                'finish_reason'    => $data['choices'][0]['finish_reason'] ?? null,
                'promptTokens'     => $data['usage']['prompt_tokens']     ?? 0,
                'completionTokens' => $data['usage']['completion_tokens'] ?? 0,
                'model'            => $data['model'] ?? $model,
                'durationMs'       => $durationMs,
            ];
        } catch (\Throwable $e) {
            Log::warning('OpenAIProvider::chatWithTools error', ['message' => $e->getMessage()]);
            return [
                'ok'         => false,
                'error'      => 'OpenAI error: ' . $e->getMessage(),
                'durationMs' => (int) ((hrtime(true) - $startNs) / 1_000_000),
            ];
        }
    }

    public function name(): string
    {
        return 'openai';
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function calculateCost(int $inputTokens, int $outputTokens): float
    {
        return ($inputTokens  * self::INPUT_COST_PER_TOKEN)
             + ($outputTokens * self::OUTPUT_COST_PER_TOKEN);
    }
}
