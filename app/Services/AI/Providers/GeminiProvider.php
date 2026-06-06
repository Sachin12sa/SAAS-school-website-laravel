<?php

namespace App\Services\AI\Providers;

use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google Gemini provider for Shikshara.
 *
 * Uses the native Gemini REST API (NOT the OpenAI-compat endpoint — that has
 * 0 free-tier quota on gen-lang-client projects).
 *
 * API docs:  https://ai.google.dev/gemini-api/docs/text-generation
 * Key:       https://aistudio.google.com/app/apikey (free tier: 1500 req/day)
 *
 * Native endpoint: POST .../models/{model}:generateContent?key={KEY}
 * Auth:            key in URL query string (not Bearer header)
 *
 * Key differences from OpenAI format:
 *   - Role names: 'user' / 'model'  (NOT 'user' / 'assistant')
 *   - System message: top-level 'systemInstruction' field (not in messages array)
 *   - Content format: [{text: '...'}] parts array (not plain string)
 *   - Response path: candidates[0].content.parts[0].text
 *   - Token counts: usageMetadata.promptTokenCount / candidatesTokenCount
 *
 * Free tier limits (gemini-2.5-flash):
 *   500 RPD · 10 RPM · 250K tokens/min
 */
class GeminiProvider implements AIProviderInterface
{
    private const BASE_URL     = 'https://generativelanguage.googleapis.com/v1beta/models';
    private const TIMEOUT_SECS = 45;

    // ── AIProviderInterface ───────────────────────────────────────────────────

    public function generate(AIRequest $request): AIResponse
    {
        return $this->callApi(
            model:          $request->model,
            maxTokens:      $request->maxTokens,
            temperature:    $request->temperature,
            system:         $request->systemPrompt,
            geminiMessages: [
                ['role' => 'user', 'parts' => [['text' => $request->userPrompt]]],
            ],
        );
    }

    /**
     * Multi-turn conversation.
     *
     * Converts the standard [role/content] messages array to Gemini's format:
     *   - Extracts the 'system' role message → systemInstruction
     *   - Maps 'assistant' → 'model'
     *   - Wraps content strings in parts: [{text: '...'}]
     */
    public function chat(array $messages, string $model, int $maxTokens, float $temperature): AIResponse
    {
        $system         = '';
        $geminiMessages = [];

        foreach ($messages as $msg) {
            $role    = $msg['role']    ?? 'user';
            $content = $msg['content'] ?? '';

            if ($role === 'system') {
                $system = $content;   // extract — goes to systemInstruction
                continue;
            }

            // Map OpenAI role names → Gemini role names
            $geminiMessages[] = [
                'role'  => $role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $content]],
            ];
        }

        return $this->callApi(
            model:          $model,
            maxTokens:      $maxTokens,
            temperature:    $temperature,
            system:         $system,
            geminiMessages: $geminiMessages,
        );
    }

    public function name(): string
    {
        return 'gemini';
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Minimum buffer factor for thinking models (gemini-2.5-*).
     *
     * Gemini 2.5-flash is a "thinking model" — it spends tokens on internal
     * chain-of-thought reasoning before producing the final response.
     * These thinking tokens count toward maxOutputTokens.
     *
     * To guarantee the caller's requested output fits, we send at least
     * max($requested * 3, 1024) as the actual limit. Thinking typically uses
     * 200–600 tokens; the rest is available for the actual response.
     */
    private const MIN_OUTPUT_TOKENS = 1024;
    private const THINKING_MULTIPLIER = 3;   // 3x requested to absorb thinking overhead

    private function callApi(
        string $model,
        int    $maxTokens,
        float  $temperature,
        string $system,
        array  $geminiMessages,
    ): AIResponse {
        $startNs = hrtime(true);
        $apiKey  = config('services.gemini.key');
        $url     = self::BASE_URL . "/{$model}:generateContent?key={$apiKey}";

        // Gemini 2.5-flash is a thinking model — reserve extra tokens so
        // the reasoning phase doesn't crowd out the actual response.
        $effectiveMaxTokens = max($maxTokens * self::THINKING_MULTIPLIER, self::MIN_OUTPUT_TOKENS);

        try {
            $payload = [
                'contents'         => $geminiMessages,
                'generationConfig' => [
                    'maxOutputTokens' => $effectiveMaxTokens,
                    'temperature'     => min($temperature, 1.0),   // Gemini clamps to [0.0, 2.0] but 1.0 is safe
                ],
            ];

            // System instruction is a separate top-level field in Gemini's API.
            if ($system !== '') {
                $payload['systemInstruction'] = [
                    'parts' => [['text' => $system]],
                ];
            }

            $response = Http::timeout(self::TIMEOUT_SECS)
                ->post($url, $payload);

            $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

            // ── HTTP-level failure ───────────────────────────────────────────
            if ($response->failed()) {
                $errorBody = $response->json('error.message', 'HTTP ' . $response->status());

                Log::warning('GeminiProvider: HTTP failure', [
                    'status' => $response->status(),
                    'error'  => $errorBody,
                    'model'  => $model,
                ]);

                return AIResponse::failure(
                    error:      'Gemini API error: ' . $errorBody,
                    provider:   $this->name(),
                    model:      $model,
                    durationMs: $durationMs,
                );
            }

            // ── Parse Gemini-format response ──────────────────────────────────
            $data         = $response->json();
            $content      = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $inputTokens  = $data['usageMetadata']['promptTokenCount']     ?? 0;
            $outputTokens = $data['usageMetadata']['candidatesTokenCount'] ?? 0;

            return new AIResponse(
                success:          true,
                content:          $content,
                promptTokens:     $inputTokens,
                completionTokens: $outputTokens,
                provider:         $this->name(),
                model:            $model,
                costUsd:          0.0,   // Free tier — no per-call billing
                durationMs:       $durationMs,
            );

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('GeminiProvider: connection timeout', [
                'message' => $e->getMessage(),
                'model'   => $model,
            ]);

            return AIResponse::failure(
                error:      'Gemini API connection timeout. Please try again.',
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );

        } catch (\Throwable $e) {
            Log::error('GeminiProvider: unexpected error', [
                'message' => $e->getMessage(),
                'class'   => get_class($e),
                'model'   => $model,
            ]);

            return AIResponse::failure(
                error:      'Unexpected error: ' . $e->getMessage(),
                provider:   $this->name(),
                model:      $model,
                durationMs: (int) ((hrtime(true) - $startNs) / 1_000_000),
            );
        }
    }
}
