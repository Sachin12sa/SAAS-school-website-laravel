<?php

namespace App\Services\AI\Providers;

use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Groq provider — fast, FREE tier, no credit card required.
 *
 * API docs: https://console.groq.com/docs/openai
 * Free tier: 14,400 requests/day · 6,000 tokens/min (most models)
 * Free models: llama-3.3-70b-versatile, llama-3.1-8b-instant, gemma2-9b-it
 *
 * Groq's API is fully OpenAI-compatible — we send the same request shape.
 *
 * Cost is effectively $0 on the free tier.
 * This provider reports cost as 0.0 in usage logs (no per-token billing on free).
 */
class GroqProvider implements AIProviderInterface, SupportsToolCalling
{
    private const API_URL       = 'https://api.groq.com/openai/v1/chat/completions';
    private const TIMEOUT_SECS  = 30;   // Groq is very fast — 30 s is generous

    // ── AIProviderInterface ───────────────────────────────────────────────────

    public function generate(AIRequest $request): AIResponse
    {
        // hrtime(true) gives nanoseconds from an arbitrary but monotonic clock.
        // This avoids Carbon timezone/clock-drift quirks that produce negative ms.
        $startNs = hrtime(true);

        try {
            $payload = [
                'model'       => $request->model,
                'max_tokens'  => $request->maxTokens,
                'temperature' => $request->temperature,
                'messages'    => [
                    ['role' => 'system', 'content' => $request->systemPrompt],
                    ['role' => 'user',   'content' => $request->userPrompt],
                ],
            ];

            $response = Http::timeout(self::TIMEOUT_SECS)
                ->withToken(config('services.groq.key'))
                ->post(self::API_URL, $payload);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            // ── HTTP-level failure ───────────────────────────────────────────
            if ($response->failed()) {
                $errorBody = $response->json('error.message', 'HTTP ' . $response->status());

                Log::warning('GroqProvider: HTTP failure', [
                    'status' => $response->status(),
                    'error'  => $errorBody,
                    'model'  => $request->model,
                ]);

                return AIResponse::failure(
                    error:      'Groq API error: ' . $errorBody,
                    provider:   $this->name(),
                    model:      $request->model,
                    durationMs: $durationMs,
                );
            }

            // ── Parse OpenAI-format response ──────────────────────────────────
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
                costUsd:          0.0,  // Free tier — no per-token billing
                durationMs:       $durationMs,
            );

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('GroqProvider: connection timeout', [
                'message' => $e->getMessage(),
                'model'   => $request->model,
            ]);

            return AIResponse::failure(
                error:      'Groq API connection timeout. Please try again.',
                provider:   $this->name(),
                model:      $request->model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );

        } catch (\Throwable $e) {
            Log::error('GroqProvider: unexpected error', [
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
     * Multi-turn conversation — passes the messages array directly to Groq.
     * Groq is OpenAI-compatible so the messages format is identical.
     */
    public function chat(array $messages, string $model, int $maxTokens, float $temperature): AIResponse
    {
        $startNs = hrtime(true);

        try {
            $response = Http::timeout(self::TIMEOUT_SECS)
                ->withToken(config('services.groq.key'))
                ->post(self::API_URL, [
                    'model'       => $model,
                    'max_tokens'  => $maxTokens,
                    'temperature' => $temperature,
                    'messages'    => $messages,
                ]);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            if ($response->failed()) {
                $errorBody = $response->json('error.message', 'HTTP ' . $response->status());
                Log::warning('GroqProvider::chat HTTP failure', ['status' => $response->status(), 'error' => $errorBody]);

                return AIResponse::failure(
                    error:      'Groq API error: ' . $errorBody,
                    provider:   $this->name(),
                    model:      $model,
                    durationMs: $durationMs,
                );
            }

            $data = $response->json();

            return new AIResponse(
                success:          true,
                content:          $data['choices'][0]['message']['content'] ?? '',
                promptTokens:     $data['usage']['prompt_tokens']     ?? 0,
                completionTokens: $data['usage']['completion_tokens'] ?? 0,
                provider:         $this->name(),
                model:            $data['model'] ?? $model,
                costUsd:          0.0,
                durationMs:       $durationMs,
            );

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return AIResponse::failure(
                error:      'Groq API connection timeout. Please try again.',
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        } catch (\Throwable $e) {
            Log::error('GroqProvider::chat unexpected error', ['message' => $e->getMessage()]);
            return AIResponse::failure(
                error:      'Unexpected error: ' . $e->getMessage(),
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        }
    }

    /**
     * Tool-calling turn (Phase 2 agentic loop). Sends the OpenAI-style `tools`
     * schema and returns the RAW assistant message so the caller can detect
     * `tool_calls`, run them through AiToolRegistry, and continue the loop.
     *
     * @param  array  $tools  OpenAI function-tool schemas (empty = plain chat)
     * @return array{ok: bool, message?: array, finish_reason?: ?string,
     *               promptTokens?: int, completionTokens?: int, model?: string,
     *               durationMs: int, error?: string}
     */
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

            $response = Http::timeout(self::TIMEOUT_SECS)
                ->withToken(config('services.groq.key'))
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
            Log::warning('GroqProvider::chatWithTools error', ['message' => $e->getMessage()]);
            return [
                'ok'         => false,
                'error'      => 'Groq error: ' . $e->getMessage(),
                'durationMs' => (int) ((hrtime(true) - $startNs) / 1_000_000),
            ];
        }
    }

    public function name(): string
    {
        return 'groq';
    }
}
