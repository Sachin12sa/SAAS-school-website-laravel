<?php

namespace App\Services\AI\Providers;

use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;

/**
 * Contract every AI provider must satisfy.
 *
 * AIService depends on this interface — never on a concrete provider class.
 * This means you can swap Claude for OpenAI (or add Gemini later) by changing
 * one SiteSetting key without touching AIService or any controller.
 *
 * Implementing classes:
 *   - GroqProvider     (free-tier default)
 *   - ClaudeProvider   (paid — higher quality)
 *   - OpenAIProvider   (paid — alternative)
 */
interface AIProviderInterface
{
    /**
     * Send a single-turn request to the AI provider.
     *
     * Must NEVER throw — catch all exceptions internally and return
     * AIResponse::failure(...) instead. AIService trusts $response->success.
     */
    public function generate(AIRequest $request): AIResponse;

    /**
     * Send a multi-turn conversation (messages array) to the AI provider.
     *
     * $messages is the full conversation array:
     *   [['role' => 'system', 'content' => '...'],
     *    ['role' => 'user',   'content' => '...'],
     *    ['role' => 'assistant', 'content' => '...'],
     *    ...]
     *
     * Used by the AI Copilot to maintain conversation context across turns.
     * Must NEVER throw — return AIResponse::failure() on any error.
     */
    public function chat(array $messages, string $model, int $maxTokens, float $temperature): AIResponse;

    /**
     * Provider slug — 'groq', 'claude', or 'openai'.
     * Written to ai_usage_logs.provider on every call.
     */
    public function name(): string;
}
