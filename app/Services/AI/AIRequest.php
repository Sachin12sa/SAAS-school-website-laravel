<?php

namespace App\Services\AI;

/**
 * Immutable value object representing what is sent TO the AI provider.
 *
 * Created by AIService from a PromptInterface implementation.
 * Passed to AIProviderInterface::generate() — providers read only this object.
 *
 * Using readonly so no property can be mutated after construction.
 */
readonly class AIRequest
{
    public function __construct(
        /** The AI's role, rules, language and tone. */
        public string $systemPrompt,

        /** The actual user-facing request built from context. */
        public string $userPrompt,

        /** Provider model identifier e.g. 'claude-sonnet-4-6', 'gpt-4o'. */
        public string $model,

        /** Max tokens the AI may return. Prompt classes set this per feature. */
        public int $maxTokens = 1000,

        /**
         * Controls randomness. 0.0 = deterministic, 1.0 = very creative.
         * Use lower values for structured outputs (remarks, summaries).
         * Use higher values for creative content (notices, SMS drafts).
         */
        public float $temperature = 0.7,
    ) {}
}
